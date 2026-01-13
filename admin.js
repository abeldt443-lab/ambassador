jQuery(document).ready(function($){
    var frame;
    $(document).on('click', '.amb-upload-floor-icon', function(e){
        e.preventDefault();
        var $btn = $(this);
        var termId = $btn.data('term-id');
        var preview = $btn.closest('.amb-floor-icon-wrap').find('.amb-floor-icon-preview');
        var hiddenInput = $('#floor_icon_id_' + termId);

        // Create new frame each time (safer in WP environments)
        frame = wp.media({
            title: ambassadorMall.uploadTitle,
            button: { text: ambassadorMall.uploadButton },
            multiple: false
        });

        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            if ( attachment ) {
                hiddenInput.val(attachment.id);
                if ( preview.length ) {
                    preview.attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url);
                    preview.show();
                }
            }
        });

        frame.open();
    });

    $(document).on('click', '.amb-remove-floor-icon', function(e){
        e.preventDefault();
        var termId = $(this).data('term-id');
        var hiddenInput = $('#floor_icon_id_' + termId);
        var preview = $(this).closest('.amb-floor-icon-wrap').find('.amb-floor-icon-preview');
        hiddenInput.val('');
        if ( preview.length ) {
            preview.hide().attr('src','');
        }
    });
});