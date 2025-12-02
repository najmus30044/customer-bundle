(function($){
    $(function(){
        // Initialize color picker for existing and variation fields
        function initColorPickers() {
            $('.devnbb-color-field').each(function(){
                var $el = $(this);
                // Avoid double-init: wpColorPicker creates a sibling .wp-picker-container
                if ( $el.next('.wp-picker-container').length === 0 ) {
                    if ( typeof $.fn.wpColorPicker === 'function' ) {
                        $el.wpColorPicker();
                    }
                }
            });
        }
        initColorPickers();

        // Toggle fields when enabling (product-level)
        $('#devnbb_enabled').on('change', function(){
            if ( $(this).is(':checked') ) {
                $('.devnbb-fields').slideDown();
            } else {
                $('.devnbb-fields').slideUp();
            }
        });

        // Delegated toggle for variation-level enable checkboxes
        $(document).on('change', '.variable_devnbb_enabled', function(){
            var $container = $(this).closest('.devnbb-variation-fields');
            if ( $(this).is(':checked') ) {
                $container.find('.variable_devnbb_fields').slideDown();
            } else {
                $container.find('.variable_devnbb_fields').slideUp();
            }
        });

        // If offer type is percentage, put placeholder (product-level)
        $('#devnbb_offer_type').on('change', function(){
            var val = $(this).val();
            var $amt = $('#devnbb_offer_amount');
            if ( 'percentage' === val ) {
                $amt.attr('placeholder', '0-100');
            } else {
                $amt.attr('placeholder', '0.00');
            }
        }).trigger('change');

        // Delegated handler for variation-level offer type selects
        $(document).on('change', 'select[name^="variable_bundle_offer_type"]', function(){
            var val = $(this).val();
            var $row = $(this).closest('.devnbb-variation-fields');
            var $amt = $row.find('input[name^="variable_bundle_offer_amount"]');
            if ( 'percentage' === val ) {
                $amt.attr('placeholder', '0-100');
            } else {
                $amt.attr('placeholder', '0.00');
            }
        });

        // Re-init color pickers when WooCommerce clones/loads variations
        $(document).on('woocommerce_variations_loaded added_variation', function(){
            initColorPickers();
        });
    });
})(jQuery);
