
$(document).ready(function () {
							
	$('#wrapper').layout({
			center__paneSelector		:	"#paper" 
		,	north__paneSelector			:	"#header" 
		,	north__size					: 	40
		,	north__spacing_open			:	0
	});

	$('#paper').layout({
			center__paneSelector		:	"#mainframe" 
		,	east__paneSelector			:	"#eastframe" 
		,	east__size					: 	450
		,	east__closable				: 	false 
		,	east__resizable				: 	false 
		,	east__initClosed			:   false
	});
	
	$('#mainframe').layout({
			north__paneSelector			:	"#bignumtop" 
		,	center__paneSelector		:	"#bignumbot" 
		,	north__size					: 	"50%"
		,	north__closable				: 	false 
		,	north__resizable			: 	false 
		,	north__initClosed			:   false
	});
	
	$('#bignumtop').layout({
			north__paneSelector			:	".numtitle" 
		,	center__paneSelector		:	".bignumber" 
		,	north__size					: 	55
	});
	
	$('#bignumbot').layout({
			north__paneSelector			:	".numtitle" 
		,	center__paneSelector		:	".bignumber" 
		,	north__size					: 	55
	});
	
	$('#eastframe').layout({
			north__paneSelector			:	"#quetitle" 
		,	center__paneSelector		:	"#quelist" 
		,	south__paneSelector			:	"#quesum" 
		,	north__size					: 	55
		,	north__closable				: 	false 
		,	north__resizable			: 	false 
		,	north__initClosed			:   false
		,	south__size					: 	240
	});
	
});
