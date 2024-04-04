$(document).ready(function () {
	pageLayout = $('#container').layout({
			north__paneSelector:	".header" 
		,	center__paneSelector:	".content" 
		,	north__size:			36 
		,	north__spacing_open:	0
	});
	
	contentLayout = $('.content').layout({
			center__paneSelector:	".center" 
		,	west__paneSelector:		".sidebar" 
		,	west__onresize:			function () { $(".sidemenu").accordion(); }
		,	west__size:				200 
		,	west__spacing_open:		8
		,	west__spacing_closed:	8
		,	west__closable:			true
		,	west__resizable:		false
	});
	
	$('.sidebar').load('dash.php?mod=dash_&cmd=leftmenu&drleft=t');
});
