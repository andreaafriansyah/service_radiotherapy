var outerLayout, middleLayout; 
$(document).ready(function () {

	$('#wrapper').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".header" 
		,	south__paneSelector:	".footer" 
		,	center__paneSelector:	".center" 
		,	west__paneSelector:		".sideleft" 
		,	east__paneSelector:		".sideright" 
		,	north__size:			100 
		,	north__showOverflowOnHover: true 
		,	south__size:			61
		,	west__size: 			'30%'
		,	east__size: 			'30%'
		,	north__spacing_open:	0
		,	south__spacing_open:	0
		,	west__spacing_open:		0
		,	east__spacing_open:		0
		,	center__onresize:		"middleLayout.resizeAll" 
		
	});

	$('.sideleft').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".dtitle" 
		,	center__paneSelector:	".dque" 
		,	north__size:			59 
		,	north__spacing_open:	0
		,	south__spacing_open:	0
		
	});

	$('.sideright').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".dtitle2" 
		,	center__paneSelector:	".dque2" 
		,	north__size:			59 
		,	north__spacing_open:	0
		,	south__spacing_open:	0
		
	});

	$('#doctor').vTicker({ 
		speed: 2000,
		pause: 7000,
		animation: 'fade',
		mousePause: false,
		showItems: 5
	});

	$('#doctor2').vTicker({ 
		speed: 2000,
		pause: 7000,
		animation: 'fade',
		mousePause: false,
		showItems: 5
	});
});