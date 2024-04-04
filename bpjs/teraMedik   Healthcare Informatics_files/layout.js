var outerLayout, middleLayout; 
$(document).ready(function () {
	$('body').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".header" 
		,	south__paneSelector:	".footer" 
		,	center__paneSelector:	".center" 
		,	north__size:			36 
		,	north__showOverflowOnHover: true 
		,	south__size:			26
		,	north__spacing_open:	0
		,	south__spacing_open:	0
		,	center__onresize:		"middleLayout.resizeAll" 
		
	});
	
	middleLayout = $('div.center').layout({ 
		center__paneSelector:		".content" 
	}); 
	
	$('.header').load('templates/default/header.html');	
	$('.footer').load('index.php?mod=mainmenu');
		
});
