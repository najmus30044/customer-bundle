(function($){
    'use strict';

    // Populate quick edit form with row value
    $(document).on('click', '.editinline', function(){
        var $row = $(this).closest('tr');
        var id = $row.attr('id');
        if ( ! id ) return;
        // id format: post-123
        var parts = id.split('-');
        var pid = parts[1];
        var enabled = $row.find('.devnbb-bundle-flag').data('enabled');
        // set checkbox in quick edit
        var $checkbox = $('#devnbb_quick_bundle_offer');
        if ( $checkbox.length ) {
            $checkbox.prop('checked', enabled == 1 );
        }
    });

})(jQuery);