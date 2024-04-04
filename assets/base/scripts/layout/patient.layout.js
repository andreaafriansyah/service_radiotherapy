var barLayout; 
$(document).ready(function () {
	$('body').layout({ 
		
			applyDefaultStyles: 	false
		,	center__paneSelector:	".patient-wrapper" 
		,	center__onresize:		"middleLayout.resizeAll" 

	});
	
	$('.patient-wrapper').layout({ 
			center__paneSelector:	".patient-view" 
		,	north__paneSelector:	".patient-headbar" 
		,	north__size:			43
		,	north__resizable:		false
		,	north__closable:		false
		,	north__spacing_open:	0
		,	west__paneSelector:		".patient-menu" 
		,	west__size:				250
		,	west__resizable:		false
		,	west__closable:			false
		,	west__spacing_open:		0

	}); 
	
	barLayout = $('.patient-view').layout({ 
			center__paneSelector:	".patient-content" 
		,	north__paneSelector:	".patient-header" 
		,	north__size:			110
		,	north__resizable:		false
		,	north__closable:		false
		,	north__spacing_open:	0
		,	center__spacing_open:	0
	}); 
	
});