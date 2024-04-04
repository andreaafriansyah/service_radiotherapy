 $(document).ready(function() {
 
//	jQuery.fn.fadeToggle = function(speed, easing, callback) {
//	   return this.animate({opacity: 'toggle'}, speed, easing, callback);
//	};
//	
//	$('a.srch').click(function() {
//		$('.srcwrap').fadeToggle();
//		return false;
//	});
	
	$('.srcwrap').Draggable(
		{
			handle:	'div',
			zIndex: 	1000,
			ghosting:	false,
			opacity: 	0.9,
			containment: 'document'
		}
	);	
	
	
	var triggers = $("a.srch").overlay({ 
		expose: { 
			color: '#F6F8FD', 
			loadSpeed: 300, 
			opacity: 0.9 
		}, 
		closeOnClick: false 
	});


	$("#refinesearch form").submit(function(e) { 
		triggers.eq(1).overlay().close(); 
		var input = $("input", this).val(); 
		triggers.eq(1).html(input); 
		return e.preventDefault(); 
	});

});
 
