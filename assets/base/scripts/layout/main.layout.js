var outerLayout, middleLayout; 
$(document).ready(function () {
	outerLayout = $('body').layout({ 
		
			applyDefaultStyles: 	false
		,	north__paneSelector:	".header" 
		,	center__paneSelector:	".center" 
		,	north__size:			54 
		,	north__showOverflowOnHover: false 
		,	north__spacing_open:	0
		,	center__onresize:		"middleLayout.resizeAll" 
		,	west__paneSelector:		".sidepanel" 
		,	west__size:				220 
		,	west__spacing_open:		0
		,	west__spacing_closed:	0
		, 	west__initClosed:		true
	});
	
	middleLayout = $('div.center').layout({ 
			center__paneSelector:	".content" 
		,	south__paneSelector:	".footer" 
		,	south__size:			42
		,	south__spacing_open:	0
		,	south__showOverflowOnHover: true 
	}); 
	
	$('.head-wrap').load('index.php?mod=appheader');
	$('.sidepanel').load('index.php?mod=mainmenu');
		
});

var scrl = " .: teraMedik : Healthcare Information System :. ";
	function scrlsts() {
	scrl = scrl.substring(1, scrl.length) + scrl.substring(0, 1);
	document.title = scrl;
	setTimeout("scrlsts()", 300);
}