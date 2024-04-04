$(document).ready(function() {
	
	$('#particles').particleground({
		dotColor: '#FF431A',
		lineColor: '#FF431A'
	});

	$('.intro').css({
		'margin-top': -($('.intro').height() / 2)
	});

	$(".animsition").animsition({

		inClass               :   'fade-in-right-sm',
		outClass              :   'fade-out-right-sm',
		inDuration            :    1500,
		outDuration           :    800,
		linkElement           :   '.animsition-link',
		loading               :    false,
		loadingParentElement  :   'body', //animsition wrapper element
		loadingClass          :   'animsition-loading',
		unSupportCss          : [ 'animation-duration',
		                          '-webkit-animation-duration',
		                          '-o-animation-duration'
		                        ],
		overlay               :   false,
		overlayClass          :   'animsition-overlay-slide',
		overlayParentElement  :   'body'
	});

	// jQuery(function($){
	//    //$("#date").mask("9999/99/99",{placeholder:"yyyy/mm/dd"});
	//    //$("#mrn").mask("99-99-9999");
	// });

});