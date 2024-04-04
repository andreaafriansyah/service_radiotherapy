<?php
/*
-----------------------------------------------
handle specific / not SQL standard sql queries
-----------------------------------------------
*/

//mysql
$kcfg['catalog']['sql1'] = "SELECT no,id,judul,author,email,last,deskripsi,katagori,hits FROM %s WHERE ( (deskripsi REGEXP '%s' OR judul REGEXP '%s') ";
?>
