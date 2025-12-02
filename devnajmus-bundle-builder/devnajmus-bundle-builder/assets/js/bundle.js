(function($){
    'use strict';

    class BundleBuilder {
        constructor(selector) {
            this.selector = selector || 'body';
            this.items = []; // array of bundle items: { key, id, variation_id, title, image, price, regular, quantity, max_qty }
            this.settings = window.devnbb || {};
            this.minItems = parseInt(this.settings.min_items || 0, 10) || 0;
            this.maxItems = parseInt(this.settings.max_items || 0, 10) || 0; // 0 means no limit
            this.$root = $(this.selector);
            this.$summaryList = this.$root.find('.devnbb-selected-list');
            if ( ! this.$summaryList || this.$summaryList.length === 0 ) {
                this.$summaryList = $('.devnbb-selected-list');
            }
            this.$regularTotal = this.$root.find('.devnbb-regular-total');
            if ( ! this.$regularTotal || this.$regularTotal.length === 0 ) {
                this.$regularTotal = $('.devnbb-regular-total');
            }
            this.$bundleTotal = this.$root.find('.devnbb-bundle-total');
            if ( ! this.$bundleTotal || this.$bundleTotal.length === 0 ) {
                this.$bundleTotal = $('.devnbb-bundle-total');
            }
            this.$savingsTotal = this.$root.find('.devnbb-savings-total');
            if ( ! this.$savingsTotal || this.$savingsTotal.length === 0 ) {
                this.$savingsTotal = $('.devnbb-savings-total');
            }
            this.$addBundleBtn = this.$root.find('.devnbb-add-bundle-to-cart');
            if ( ! this.$addBundleBtn || this.$addBundleBtn.length === 0 ) {
                this.$addBundleBtn = $('.devnbb-add-bundle-to-cart');
            }
            this.$progress = this.$root.find('.devnbb-progress');
            if ( ! this.$progress || this.$progress.length === 0 ) {
                this.$progress = $('.devnbb-progress');
            }
            this.init();
        }

        init() {
            this.bindEvents();
            this.updateSummary();
            this._applyAvailabilityState();
        }

        bindEvents() {
            const self = this;

            // Add to bundle buttons on product cards
            $(document).on('click', '.devnbb-add', function(e){
                e.preventDefault();
                const $btn = $(this);
                const $card = $btn.closest('.devnbb-card');
                const productData = self._collectProductData($card);

                // If product has variations, open modal
                if ( productData.is_variable ) {
                    self.openVariationModal(productData);
                    return;
                }

                self.addToBundle(productData);
                // try animated add; fall back to simple pulse
                if ( typeof self._animateAdd === 'function' ) {
                    self._animateAdd(productData, $card);
                } else {
                    self._playAddAnimation($card);
                }
            });

            // Remove item from summary
            $(document).on('click', '.devnbb-summary-remove', function(e){
                e.preventDefault();
                const $row = $(this).closest('[data-item-key]');
                const key = $row.data('item-key');
                // animate removal then remove
                self.removeFromBundle(key, { animate: true, $row: $row });
            });

            // Quantity controls
            $(document).on('click', '.devnbb-qty-plus, .devnbb-qty-minus', function(e){
                e.preventDefault();
                const $btn = $(this);
                const $row = $btn.closest('[data-item-key]');
                const key = $row.data('item-key');
                const inc = $btn.hasClass('devnbb-qty-plus') ? 1 : -1;
                self._changeQuantity(key, inc);
            });

            // Add bundle to cart
            $(document).on('click', '.devnbb-add-bundle-to-cart', function(e){
                e.preventDefault();
                // ensure no other handlers run before validation
                if ( e && typeof e.stopImmediatePropagation === 'function' ) e.stopImmediatePropagation();
                const validation = self.validateBundle();
                if ( ! validation.valid ) {
                    self._showValidationMessage(validation.message);
                    return false;
                }
                self.addToCart();
                return false;
            });

            // Modal close handlers (delegated)
            $(document).on('click', '.devnbb-modal-close, .devnbb-modal-backdrop', function(e){
                e.preventDefault();
                self.closeVariationModal();
            });

            // Prevent clicks inside modal content from closing
            $(document).on('click', '.devnbb-modal .devnbb-modal-content', function(e){
                e.stopPropagation();
            });
        }

        _collectProductData($card) {
            // Try to read data attributes first, then fall back to DOM
            const id = parseInt($card.data('product-id') || $card.find('.devnbb-add').data('product-id') || 0, 10);
            const title = ($card.find('.devnbb-title').text() || $card.data('product-title') || '').trim();
            const img = $card.find('img').attr('src') || $card.data('product-image') || '';
            // Attempt to read sale/ins price (WooCommerce: <ins>) then fall back to offer/price elements
            const saleText = $card.find('.price ins .amount').text() || $card.find('.devnbb-offer ins .amount').text() || $card.find('.devnbb-offer').text() || $card.find('.devnbb-price ins .amount').text();
            const priceText = $card.find('.devnbb-offer').text() || $card.find('.devnbb-price').text() || '';
            const price = this._parsePrice(priceText) || parseFloat($card.data('product-price')) || 0;
            const regularText = $card.find('.price del .amount').text() || $card.find('.devnbb-regular del').text() || $card.data('product-regular') || '';
            const regular = this._parsePrice(regularText) || price;
            const sale = this._parsePrice(saleText) || parseFloat($card.data('product-sale')) || 0;
            const active = parseFloat($card.data('active-price')) || sale || price || regular;
            const bundleOfferType = $card.data('bundle-offer-type') || $card.data('bundle_offer_type') || '';
            const bundleOfferAmount = parseFloat( $card.data('bundle-offer-amount') || $card.data('bundle_offer_amount') || 0 ) || 0;
            let variations = $card.data('variations') || null;
            if ( variations && typeof variations === 'string' ) {
                try { variations = JSON.parse( variations ); } catch(e) { variations = null; }
            }
            const is_variable = $card.data('is-variable') || $card.hasClass('devnbb-has-variations') || !!$card.data('variations');

            return {
                id: id,
                title: title,
                image: img,
                price: parseFloat(price),
                regular: parseFloat(regular),
                sale: parseFloat(sale) || null,
                active: parseFloat(active) || null,
                bundle_offer_type: bundleOfferType,
                bundle_offer_amount: bundleOfferAmount,
                quantity: 1,
                is_variable: !!is_variable,
                variations: variations
            };
        }

        /* Apply availability state on page load: disable add buttons for unavailable items */
        _applyAvailabilityState() {
            const allowOOS = !!(this.settings && this.settings.allow_oos_items);
            const allowBackorders = !!(this.settings && this.settings.allow_backorders);
            const self = this;
            $('.devnbb-card').each(function(){
                const $card = $(this);
                const $btn = $card.find('.devnbb-add');
                if ( $card.data('is-variable') ) {
                    // if any variation is available, keep enabled
                    let any = false;
                    let vars = $card.data('variations');
                    if ( vars && typeof vars === 'string' ) {
                        try { vars = JSON.parse(vars); } catch(e) { vars = null; }
                    }
                    if ( Array.isArray(vars) ) {
                        for ( let v of vars ) {
                            const inStock = !!v.is_in_stock;
                            const backorders = !!v.backorders_allowed;
                            if ( inStock || (backorders && allowBackorders) ) { any = true; break; }
                        }
                    }
                    if ( ! any && ! allowOOS ) {
                        $btn.prop('disabled', true).addClass('disabled');
                        $card.addClass('devnbb-card-unavailable');
                        if ( !$card.find('.devnbb-badge-availability').length ) {
                            $card.find('.devnbb-info').prepend('<div class="devnbb-badge-availability">' + (allowBackorders ? 'Available on backorder' : 'Out of stock') + '</div>');
                        }
                    }
                } else {
                    const inStock = !!$card.data('in-stock');
                    const stockQ = parseInt($card.data('stock-quantity') || 0, 10) || 0;
                    const backorders = !!$card.data('backorders-allowed');
                    if ( ! inStock && !(backorders && allowBackorders) && ! allowOOS ) {
                        $btn.prop('disabled', true).addClass('disabled');
                        $card.addClass('devnbb-card-unavailable');
                        if ( !$card.find('.devnbb-badge-availability').length ) {
                            $card.find('.devnbb-info').prepend('<div class="devnbb-badge-availability">' + (backorders ? 'Available on backorder' : 'Out of stock') + '</div>');
                        }
                    }
                }
            });
        }

        _parsePrice(text) {
            if ( ! text ) return 0;
            const num = parseFloat( String(text).replace(/[^0-9\.-]+/g, '') );
            return isNaN(num) ? 0 : num;
        }

        addToBundle(productData) {
            // Build unique key: productID[:variationID]
            const variation_id = productData.variation_id || 0;
            const key = productData.id + ':' + variation_id;

            // Check if exists
            const existing = this.items.find(item => item.key === key);
            if ( existing ) {
                // update quantity within limits
                const newQty = existing.quantity + (productData.quantity || 1);
                existing.quantity = this._clampQuantity(newQty, existing);
            } else {
                // enforce maxItems
                if ( this.maxItems > 0 && this.items.length >= this.maxItems ) {
                    this._showValidationMessage( (this.settings.max_message) ? this.settings.max_message : 'You have reached the maximum number of bundle items.' );
                    return false;
                }

                // compute active price (sale price if present) and bundle single price
                const activePrice = parseFloat(productData.active || productData.sale || productData.price || productData.regular || 0);
                let bundleSingle = activePrice;
                const offerType = productData.bundle_offer_type || '';
                const offerAmount = parseFloat(productData.bundle_offer_amount || 0) || 0;
                if ( offerAmount ) {
                    if ( offerType === 'percentage' ) {
                        bundleSingle = activePrice * (1 - (offerAmount / 100));
                    } else {
                        bundleSingle = Math.max(0, activePrice - offerAmount);
                    }
                }

                const item = {
                    key: key,
                    id: productData.id,
                    variation_id: variation_id,
                    title: productData.title,
                    image: productData.image,
                    price: parseFloat(productData.price || 0),
                    regular: parseFloat(productData.regular || productData.price || 0),
                    active: activePrice,
                    bundle_single: parseFloat(bundleSingle),
                    quantity: parseInt(productData.quantity || 1, 10),
                    max_qty: parseInt(productData.max_qty || 0, 10) || 0,
                    bundle_offer_type: offerType,
                    bundle_offer_amount: offerAmount
                };
                this.items.push(item);
            }

            this.updateSummary();
            return true;
        }

        removeFromBundle(key, opts = {}) {
            const idx = this.items.findIndex(i => i.key === key);
            if ( idx === -1 ) return false;
            const animate = opts && opts.animate;
            const $row = opts && opts.$row ? opts.$row : this.$summaryList.find('[data-item-key="' + key + '"]');
            if ( animate && $row && $row.length ) {
                $row.addClass('removing');
                // animate totals change
                this._animateTotalsChange();
                setTimeout(() => {
                    this.items.splice(idx,1);
                    this.updateSummary();
                }, 350);
                return true;
            }

            const removed = this.items.splice(idx,1);
            this.updateSummary();
            return true;
        }

        _changeQuantity(key, delta) {
            const item = this.items.find(i => i.key === key);
            if ( ! item ) return;
            let qty = parseInt(item.quantity || 1, 10);
            qty += delta;
            qty = this._clampQuantity(qty, item);
            if ( qty < 1 ) qty = 1;
            item.quantity = qty;
            this.updateSummary();
        }

        _clampQuantity(qty, item) {
            let max = item.max_qty || 0;
            if ( max > 0 && qty > max ) return max;
            return qty;
        }

        updateSummary() {
            // Update DOM summary list and totals
            const $list = this.$summaryList;
            if ( $list.length === 0 ) return;
            $list.empty();

            let regularTotal = 0;
            let bundleTotal = 0;
            let count = 0;

            // find the empty placeholder ("No items selected.") and fallback globally if not found
            let $emptyPlaceholder = this.$root.find('.devnbb-empty');
            if ( ! $emptyPlaceholder || $emptyPlaceholder.length === 0 ) {
                $emptyPlaceholder = $('.devnbb-empty');
            }

            this.items.forEach(item => {
                const qty = parseInt(item.quantity || 1, 10);
                const active = (typeof item.active !== 'undefined' && item.active !== null) ? parseFloat(item.active) : ((item.sale && item.sale > 0) ? item.sale : (item.price || item.regular || 0));
                const bundleSingle = (typeof item.bundle_single !== 'undefined' && item.bundle_single !== null) ? parseFloat(item.bundle_single) : active;
                const lineRegular = active * qty;
                const lineBundle = bundleSingle * qty;
                regularTotal += lineRegular;
                bundleTotal += lineBundle;
                count += qty;

                const $row = $('<li/>', { 'class': 'devnbb-summary-item', 'data-item-key': item.key });
                const $thumb = $('<div/>', { 'class': 'devnbb-summary-thumb' }).append( $('<img/>', { src: item.image, alt: item.title }) );
                const $meta = $('<div/>', { 'class': 'devnbb-summary-meta' });
                $meta.append( $('<div/>', { 'class': 'devnbb-summary-title', text: item.title }) );
                if ( item.variation_label ) {
                    $meta.append( $('<div/>', { 'class': 'devnbb-summary-variation', text: item.variation_label }) );
                }
                const $qty = $('<div/>', { 'class': 'devnbb-summary-qty' });
                $qty.append( $('<button/>', { 'class': 'devnbb-qty-minus', text: '-' }) );
                $qty.append( $('<span/>', { 'class': 'devnbb-qty-value', text: item.quantity }) );
                $qty.append( $('<button/>', { 'class': 'devnbb-qty-plus', text: '+' }) );

                const $price = $('<div/>', { 'class': 'devnbb-summary-price', html: this._formatPrice(lineBundle) });
                const $remove = $('<button/>', { 'class': 'devnbb-summary-remove', text: 'Remove', 'aria-label': 'Remove ' + item.title });

                $row.append($thumb).append($meta).append($qty).append($price).append($remove);
                $list.append($row);
            });

            // Toggle the empty placeholder visibility based on whether items exist
            if ( this.items.length > 0 ) {
                if ( $emptyPlaceholder && $emptyPlaceholder.length ) {
                    $emptyPlaceholder.hide();
                }
            } else {
                if ( $emptyPlaceholder && $emptyPlaceholder.length ) {
                    $emptyPlaceholder.show();
                }
            }

            // Totals
            if ( regularTotal ) {
                this.$regularTotal.html( '<del>' + this._formatPrice(regularTotal) + '</del>' );
            } else {
                this.$regularTotal.html( '<del>-</del>' );
            }
            this.$bundleTotal.html( bundleTotal ? this._formatPrice(bundleTotal) : '-' );
            this.$savingsTotal.html( (regularTotal && bundleTotal) ? this._formatPrice(regularTotal - bundleTotal) : '-' );

            // Update Add to Cart button state
            const validation = this.validateBundle();
            // Re-query Add button in case DOM was rendered after JS init
            const $addBtn = this.$root.find('.devnbb-add-bundle-to-cart');
            if ( $addBtn.length ) {
                $addBtn.prop('disabled', ! validation.valid );
            }
            // Show or clear validation notice in the summary UI
            if ( ! validation.valid ) {
                this._showValidationMessage( validation.message );
            } else {
                this._clearValidationMessage();
            }

            // Update progress bar
            this._updateProgress(count);
        }

        _formatPrice(amount) {
            if ( typeof this.settings.format_price === 'function' ) return this.settings.format_price(amount);
            if ( typeof wc_price_format !== 'undefined' ) {
                try { return wc_price_format(amount); } catch (e) {}
            }
            // fallback: simple formatting
            return '$' + Number(amount).toFixed(2);
        }

        validateBundle() {
            const count = this.items.reduce((sum, i) => sum + (i.quantity || 0), 0);
            // Note: count is total quantity; the requirement counts selected products (unique items)
            const uniqueCount = this.items.length;
            if ( this.minItems > 0 && uniqueCount < this.minItems ) {
                return { valid: false, message: (this.settings.min_message) ? this.settings.min_message : ('Please select at least ' + this.minItems + ' products to apply the bundle offer.') };
            }
            if ( this.maxItems > 0 && uniqueCount > this.maxItems ) {
                return { valid: false, message: (this.settings.max_message) ? this.settings.max_message : ('You can add a maximum of ' + this.maxItems + ' products to this bundle.') };
            }

            // stock checks: if item has max_qty and qty > max, invalid
            for ( let item of this.items ) {
                if ( item.max_qty > 0 && item.quantity > item.max_qty ) {
                    return { valid: false, message: (this.settings.stock_message) ? this.settings.stock_message : ('Not enough stock for ' + item.title) };
                }
            }

            return { valid: true, message: '' };
        }

        _showValidationMessage(msg) {
            this._clearValidationMessage();
            const $notice = $('<div/>', { 'class': 'woocommerce-error devnbb-notice', html: '<ul class=""><li>' + msg + '</li></ul>' });
            const $container = this.$summaryList.closest('.devnbb-summary-inner');
            if ( $container.length ) {
                $container.prepend($notice);
            } else {
                $('body').prepend($notice);
            }
        }

        _clearValidationMessage() {
            $('.devnbb-notice').remove();
        }

        addToCart() {
                // Re-validate before building payload and sending AJAX
                const validation = this.validateBundle();
                if ( ! validation.valid ) {
                    this._showValidationMessage( validation.message );
                    return;
                }
                // Build payload and a bundle UUID
                const bundleId = this._generateUUID();
                const payload = this.items.map(i => ({ id: i.id, variation_id: i.variation_id || 0, quantity: i.quantity || 1 }));
                const data = {
                    action: 'add_bundle_to_cart',
                    bundle: JSON.stringify(payload),
                    bundle_id: bundleId,
                    nonce: (this.settings && this.settings.nonce) ? this.settings.nonce : ''
                };

            const $btn = this.$addBundleBtn;
            $btn.prop('disabled', true).addClass('loading');

            $.post( (this.settings && this.settings.ajax_url) ? this.settings.ajax_url : '/?wc-ajax=add_bundle_to_cart', data, (resp) => {
                $btn.prop('disabled', false).removeClass('loading');
                if ( resp && resp.success ) {
                    // clear bundle
                    this.items = [];
                    this.updateSummary();
                    try { $(document.body).trigger('wc_fragment_refresh'); } catch (e) {}
                    // redirect to cart if provided
                    if ( resp.data && resp.data.redirect_to ) {
                        window.location = resp.data.redirect_to;
                        return;
                    }
                } else {
                    const msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Could not add bundle to cart.';
                    this._showValidationMessage(msg);
                }
            }, 'json').fail(() => {
                $btn.prop('disabled', false).removeClass('loading');
                this._showValidationMessage('AJAX error — please try again.');
            });
        }

        _generateUUID() {
            // RFC4122 version 4 UUID
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                const r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        }

        /* ---------------- Variation modal ---------------- */
        openVariationModal(productData) {
            // Render modal from productData. If productData.variations exists (from template), use it.
            this._renderVariationModal(productData);
            $('.devnbb-modal').fadeIn(150);
            $('body').addClass('devnbb-modal-open');
        }

        closeVariationModal() {
            $('.devnbb-modal').fadeOut(120, function(){ $(this).remove(); });
            $('body').removeClass('devnbb-modal-open');
        }

        _renderVariationModal(productData) {
            // create backdrop + modal
            this.closeVariationModal();
            const $backdrop = $('<div/>', { 'class': 'devnbb-modal devnbb-modal-open' });
            const $content = $('<div/>', { 'class': 'devnbb-modal-content' });

            const $close = $('<button/>', { 'class': 'devnbb-modal-close', text: '×', 'aria-label': 'Close' });
            const $title = $('<h2/>', { text: productData.title });
            const $img = $('<img/>', { src: productData.image, alt: productData.title, 'class': 'devnbb-modal-image' });
            const $price = $('<div/>', { 'class': 'devnbb-modal-price', html: this._formatPrice(productData.price) });
            const $attrs = $('<div/>', { 'class': 'devnbb-modal-attributes' });

            // If productData.variations is present and structured, build a variation list
            let $add;
            if ( productData.variations && Array.isArray(productData.variations) && productData.variations.length ) {
                // Determine selection mode: allow multiple selections based on settings (default: true)
                const allowMultiple = (typeof this.settings.variation_multi !== 'undefined') ? !!this.settings.variation_multi : true;
                const $list = $('<ul/>', { 'class': 'devnbb-variation-list' });

                productData.variations.forEach(v => {
                    const attrs = v.attributes || {};
                    const attrText = Object.keys(attrs).map(k => String(attrs[k])).filter(Boolean).join(' / ');
                    const displayPrice = (v.sale_price && v.sale_price !== '') ? v.sale_price : (v.price || v.regular_price || 0);
                    const inStock = !!v.is_in_stock;
                    const backorder = !!v.backorders_allowed;

                    const $li = $('<li/>', { 'class': 'devnbb-variation-row' });
                    const $input = $('<input/>', {
                        type: allowMultiple ? 'checkbox' : 'radio',
                        name: 'devnbb_variation_select_' + productData.id,
                        'data-var-id': v.id,
                        'data-price': v.price || 0,
                        'data-regular': v.regular_price || 0,
                        'data-sale': v.sale_price || '',
                        'data-bundle-offer-type': v.bundle_offer_type || productData.bundle_offer_type || '',
                        'data-bundle-offer-amount': v.bundle_offer_amount || productData.bundle_offer_amount || 0,
                        'data-image': v.image || productData.image || '',
                        disabled: (!inStock && !backorder) ? 'disabled' : false
                    });

                    const $thumb = $('<div/>', { 'class': 'devnbb-variation-thumb' }).append( $('<img/>', { src: v.image || productData.image || '', alt: productData.title }) );
                    const $meta = $('<div/>', { 'class': 'devnbb-variation-meta' });
                    $meta.append( $('<div/>', { 'class': 'devnbb-variation-attrs', text: attrText || '' }) );
                    $meta.append( $('<div/>', { 'class': 'devnbb-variation-price', html: this._formatPrice(displayPrice) }) );
                    const $stock = $('<div/>', { 'class': 'devnbb-variation-stock', text: inStock ? 'In stock' : (backorder ? 'Backorders allowed' : 'Out of stock') });

                    // Quantity control per variation
                    const maxQty = (typeof v.stock_quantity !== 'undefined' && v.stock_quantity !== null) ? parseInt(v.stock_quantity,10) : 0;
                    const $qtyWrap = $('<div/>', { 'class': 'devnbb-variation-qty-wrap' });
                    const $qtyInput = $('<input/>', {
                        type: 'number',
                        'class': 'devnbb-variation-qty',
                        min: 1,
                        value: 1,
                        step: 1
                    });
                    if ( maxQty > 0 ) {
                        $qtyInput.attr('max', maxQty);
                    }
                    if ( ! inStock && ! backorder ) {
                        $qtyInput.prop('disabled', true);
                    }
                    $qtyWrap.append( $('<label/>', { text: 'Qty' }) ).append($qtyInput);

                    const $rowInner = $('<label/>', { 'class': 'devnbb-variation-label' });
                    $rowInner.append($input).append($thumb).append($meta).append($stock).append($qtyWrap);
                    $li.append($rowInner);
                    $list.append($li);
                });

                $attrs.append($list);
                $add = $('<button/>', { 'class': 'devnbb-modal-add devnbb-modal-add-selected', text: 'Add selected' });
                $content.append($close, $img, $title, $price, $attrs, $add);
            } else {
                $add = $('<button/>', { 'class': 'devnbb-modal-add', text: 'Add to bundle' });
                $content.append($close, $img, $title, $price, $attrs, $add);
            }
            $backdrop.append($content);
            $('body').append($backdrop);

            const self = this;

            // Click on variation row toggles input
            $backdrop.on('click', '.devnbb-variation-label', function(e){
                const $inp = $(this).find('input');
                if ( $inp.prop('disabled') ) return;
                if ( $inp.attr('type') === 'radio' ) {
                    $inp.prop('checked', true);
                } else {
                    $inp.prop('checked', !$inp.prop('checked'));
                }
            });

            // Add selected handler (for variation list) or single add
            $backdrop.on('click', '.devnbb-modal-add, .devnbb-modal-add-selected', function(e){
                e.preventDefault();
                const $btn = $(this);
                // If variation list exists, gather selected
                const $selectedInputs = $backdrop.find('.devnbb-variation-list input:checked');
                if ( $selectedInputs.length ) {
                    $selectedInputs.each(function(){
                        const $i = $(this);
                        const $row = $i.closest('.devnbb-variation-row');
                        const vid = parseInt($i.data('var-id') || 0, 10);
                        const vPrice = parseFloat($i.data('price') || 0) || 0;
                        const vRegular = parseFloat($i.data('regular') || 0) || 0;
                        const vSale = parseFloat($i.data('sale') || 0) || null;
                        const vBundleType = $i.data('bundle-offer-type') || productData.bundle_offer_type || '';
                        const vBundleAmount = parseFloat($i.data('bundle-offer-amount') || productData.bundle_offer_amount || 0) || 0;
                        const vImage = $i.data('image') || productData.image || '';
                        const qtyVal = parseInt( $row.find('.devnbb-variation-qty').val() || 1, 10 ) || 1;
                        const stockQ = parseInt( $row.find('.devnbb-variation-qty').attr('max') || 0, 10 ) || 0;
                        // enforce stock if present and no backorders
                        if ( stockQ > 0 && qtyVal > stockQ ) {
                            // clamp
                            qtyVal = stockQ;
                        }

                        const pd = $.extend({}, productData, {
                            variation_id: vid,
                            price: vPrice,
                            regular: vRegular,
                            sale: vSale,
                            active: (vSale && vSale > 0) ? vSale : vPrice || vRegular,
                            bundle_offer_type: vBundleType,
                            bundle_offer_amount: vBundleAmount,
                            image: vImage,
                            quantity: qtyVal
                        });
                        self.addToBundle(pd);
                    });
                    if ( typeof self._animateAdd === 'function' ) { self._animateAdd(productData, null); } else { self._playAddAnimation(null); }
                    self.closeVariationModal();
                    return;
                }

                // Fallback: single-add button (no variations list)
                const variation_id = $backdrop.find('.devnbb-modal-add').data('variation') || 0;
                const qty = parseInt($backdrop.find('.devnbb-modal-qty').val() || 1, 10) || 1;
                const pd = $.extend({}, productData, { variation_id: variation_id, quantity: qty });
                self.addToBundle(pd);
                if ( typeof self._animateAdd === 'function' ) {
                    self._animateAdd(pd, null);
                } else {
                    self._playAddAnimation(null);
                }
                self.closeVariationModal();
            });
        }

        /* ---------------- Utilities & UI helpers ---------------- */

        _playAddAnimation($card) {
            if ( $card && $card.length ) {
                $card.addClass('devnbb-added');
                setTimeout(() => { $card.removeClass('devnbb-added'); }, 700);
            }
        }

        _animateAdd(productData, $card) {
            const anim = (this.settings && (this.settings.animation_type || this.settings.animationType)) ? (this.settings.animation_type || this.settings.animationType) : 'fly';
            const duration = (this.settings && (this.settings.animation_duration || this.settings.animationDuration)) ? parseInt(this.settings.animation_duration || this.settings.animationDuration,10) : 700;
            const enabled = (this.settings && typeof this.settings.animation_enabled !== 'undefined') ? this.settings.animation_enabled : (this.settings.animation !== false);
            if ( ! enabled ) return;

            if ( anim === 'fly' && $card && $card.length ) {
                const $img = $card.find('img').first();
                if ( !$img.length ) return;
                const imgOffset = $img.offset();
                const imgWidth = $img.outerWidth();
                const imgHeight = $img.outerHeight();

                const $clone = $img.clone().addClass('devnbb-fly-clone').css({
                    position: 'absolute',
                    left: imgOffset.left,
                    top: imgOffset.top,
                    width: imgWidth,
                    height: imgHeight,
                    transition: 'transform ' + (duration/1000) + 's ease, opacity ' + (duration/1000) + 's ease',
                    zIndex: 9999,
                    pointerEvents: 'none'
                }).appendTo('body');

                const $summary = this.$summaryList.closest('.devnbb-summary-inner');
                let targetX = $summary.length ? ($summary.offset().left + ($summary.outerWidth()/2) - (imgWidth/8)) : ($(window).width() - 120);
                let targetY = $summary.length ? ($summary.offset().top + 60) : 80;

                const dx = targetX - imgOffset.left;
                const dy = targetY - imgOffset.top;

                requestAnimationFrame(() => {
                    $clone.css({ transform: 'translate(' + dx + 'px,' + dy + 'px) scale(0.25)', opacity: 0.0 });
                });

                setTimeout(() => {
                    $clone.remove();
                    const $summaryBox = this.$summaryList.closest('.devnbb-summary-inner');
                    $summaryBox.addClass('devnbb-summary-pulse');
                    setTimeout(() => { $summaryBox.removeClass('devnbb-summary-pulse'); }, 350);
                    this._animateTotalsChange();
                }, duration + 30);
                return;
            }

            if ( anim === 'pop' ) {
                const $summaryBox = this.$summaryList.closest('.devnbb-summary-inner');
                $summaryBox.addClass('devnbb-pop');
                setTimeout(() => { $summaryBox.removeClass('devnbb-pop'); }, duration);
                this._animateTotalsChange();
                return;
            }

            if ( anim === 'slide' ) {
                const $row = $('<li/>', { 'class': 'devnbb-summary-item incoming devnbb-slide-in' });
                $row.html('<div class="devnbb-summary-thumb"><img src="' + (productData.image || '') + '"/></div><div class="devnbb-summary-meta"><div class="devnbb-summary-title">' + (productData.title || '') + '</div></div>');
                this.$summaryList.prepend($row);
                requestAnimationFrame(() => { $row.removeClass('incoming'); });
                setTimeout(() => { $row.remove(); this._animateTotalsChange(); }, duration + 80);
                return;
            }

            // fallback
            this._playAddAnimation($card);
            this._animateTotalsChange();
        }

        _animateTotalsChange() {
            const $totals = this.$bundleTotal.closest('.devnbb-breakdown');
            if ( !$totals.length ) return;
            $totals.addClass('devnbb-totals-update');
            setTimeout(() => { $totals.removeClass('devnbb-totals-update'); }, 500);
        }

        _updateProgress(count) {
            if ( this.$progress.length === 0 ) return;
            const max = (this.maxItems > 0) ? this.maxItems : Math.max(this.minItems, 1);
            const pct = Math.min(100, Math.round((count / max) * 100));
            this.$progress.find('.devnbb-progress-bar').css({ width: pct + '%' });
            this.$progress.find('.devnbb-progress-label').text(count + ' of ' + max + ' items');
            if ( count >= this.minItems ) this.$progress.addClass('met-min'); else this.$progress.removeClass('met-min');
        }
    }

    // Initialize on DOM ready and attach to window for debugging
    $(function(){
        window.devnbbBundle = new BundleBuilder('body');
    });

})(jQuery);
