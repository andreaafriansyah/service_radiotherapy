var outerLayout, middleLayout; 
$(document).ready(function () {
	$('body').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".header" 
		,	south__paneSelector:	".footer" 
		,	center__paneSelector:	".center" 
		,	north__size:			70 
		,	north__showOverflowOnHover: true 
		,	south__size:			50
		,	north__spacing_open:	0
		,	south__spacing_open:	0
		,	center__onresize:		"middleLayout.resizeAll" 
		
	});
	
	middleLayout = $('div.center').layout({ 
			center__paneSelector:		".content" 
		,	spacing_open:				0
		,	spacing_closed:				0 
	}); 
	
	//$('.header').load('plasma.php?mod=plasma_antrian&cmd=plasma_header&{SID}');	
	$('.footer').load('plasma.php?mod=plasma_antrian&cmd=plasma_footer&{SID}');
	
	$(function($) {
		 var options = {
			utc: true,
			utc_offset: -5,
		  };
		$('.clock').jclock(options);
	});
	
});
