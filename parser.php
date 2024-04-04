<?php
	$x = $_SERVER['REQUEST_URI'];
	$p = explode('__', $x);
	echo "<pre>";
	var_dump($p); die;
?>