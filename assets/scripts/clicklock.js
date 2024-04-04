var $a = $('a');
$a.click(function(){
		$a.removeClass('current');
		$(this).addClass('current');
});