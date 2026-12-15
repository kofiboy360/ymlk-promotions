/* YMLK Promotions – campaign screen: image picker and colour picker. */
jQuery(function ($) {
	$('.ymlkp-color').wpColorPicker();

	var frame;
	$('.ymlkp-image__pick').on('click', function (e) {
		e.preventDefault();
		var box = $(this).closest('.ymlkp-image');
		frame = wp.media({ title: 'Choose the hero image', button: { text: 'Use this image' }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
			box.find('.ymlkp-image__id').val(a.id);
			box.find('.ymlkp-image__preview').html('<img src="' + url + '" alt="">');
			box.find('.ymlkp-image__remove').show();
		});
		frame.open();
	});
	$('.ymlkp-image__remove').on('click', function (e) {
		e.preventDefault();
		var box = $(this).closest('.ymlkp-image');
		box.find('.ymlkp-image__id').val('0');
		box.find('.ymlkp-image__preview').html('<span>No image</span>');
		$(this).hide();
	});
});
