var barLayout; 
$(document).ready(function () {

	$('body').layout({ 
		
			applyDefaultStyles: 	false
		,	center__paneSelector:	".popwrap" 
		,	center__onresize:		"middleLayout.resizeAll" 

	});

	$('.popwrap').layout({ 
		
			applyDefaultStyles: 	false
		,	center__paneSelector:	".popcontent" 
		,	center__onresize:		"middleLayout.resizeAll" 
		,	north__paneSelector:	".popheader" 
		,	north__size:			170
		,	north__resizable:		false
		,	north__closable:		false
		,	north__spacing_open:	0
		,	south__paneSelector:	".popfooter" 
		,	south__size:			45
		,	south__resizable:		false
		,	south__closable:		false
		,	south__spacing_open: 	0
	});

});