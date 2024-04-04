var outerLayout, middleLayout; 
$(document).ready(function () {
	$('body').layout({ 
		
			applyDefaultStyles: 	false
		,	center__paneSelector:	".center" 
		,	center__onresize:		"middleLayout.resizeAll" 
		,	north__paneSelector:	".header" 
		,	north__size:			50 
		,	north__showOverflowOnHover: false 
		,	north__spacing_open:	0
		,	south__paneSelector:	".footer" 
		,	south__size:			26
		,	south__spacing_open:	0
	});
	
	middleLayout = $('div.center').layout({ 
			center__paneSelector:	".content" 
	}); 
	
	$('.header').load('templates/default/header.html');	
	$('.footer').load('index.php?mod=mainmenu');
		
});
