(function($){
    $(function(){
        // Initialize color pickers
        if ($.fn.wpColorPicker) {
            $('.devnbb-color-field').wpColorPicker();
        }

        // Simple tab handling: uses query string so no extra client-side needed

        // Client-side validation example for numeric fields
        $('form').on('submit', function(e){
            var valid = true;
            var minItems = $('#global_min_items');
            if ( minItems.length ) {
                var v = parseInt(minItems.val(),10);
                if ( isNaN(v) || v < 0 ) {
                    alert('Minimum Items must be a positive integer');
                    minItems.focus();
                    valid = false;
                }
            }
            if ( ! valid ) {
                e.preventDefault();
            }
        });
    });
})(jQuery);
