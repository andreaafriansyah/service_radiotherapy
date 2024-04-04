<?php

if (!defined('_ADODB_LAYER')) {
	die("websession: adodb layer not loaded");
}

if (!defined("KCFG_LOADED")) {
	die("config not loaded");
}

if (!defined('WEB_SESSION')) {

 define('WEB_SESSION',1);
 
GLOBAL 	$ADODB_SESSION_CONNECT, 
	$ADODB_SESSION_DRIVER,
	$ADODB_SESSION_USER,
	$ADODB_SESSION_PWD,
	$ADODB_SESSION_DB,
	$ADODB_SESS_CONN,
	$ADODB_SESS_LIFE,
	$ADODB_SESS_DEBUG,
	$ADODB_SESS_INSERT; 


function reset_session_config()/*{{{*/
{
	//GLOBAL 	$_SESSION, $ADODB_SESSION_CONNECT, $ADODB_SESSION_DRIVER, $ADODB_SESSION_USER, $ADODB_SESSION_PWD,
	GLOBAL 	$ADODB_SESSION_CONNECT, $ADODB_SESSION_DRIVER, $ADODB_SESSION_USER, $ADODB_SESSION_PWD,
			$ADODB_SESSION_DB, $ADODB_SESS_CONN, $ADODB_SESS_LIFE, $ADODB_SESS_DEBUG, $ADODB_SESS_INSERT;

	//unset($_SESSION);
	unset($ADODB_SESSION_CONNECT);
	unset($ADODB_SESSION_DRIVER);
	unset($ADODB_SESSION_USER);
	unset($ADODB_SESSION_PWD);
	unset($ADODB_SESSION_DB);
	unset($ADODB_SESS_CONN);
	unset($ADODB_SESS_LIFE);
	unset($ADODB_SESS_DEBUG);
	unset($ADODB_SESS_INSERT);
	unset($ADODB_SESSION_TBL);
}/*}}}*/

function setup_session_config($kcfg)
{
		GLOBAL 	$ADODB_SESSION_CONNECT, $ADODB_SESSION_DRIVER, $ADODB_SESSION_USER, $ADODB_SESSION_PWD,
			$ADODB_SESSION_DB, $ADODB_SESSION_TBL, $ADODB_SESS_CONN, $ADODB_SESS_LIFE, $ADODB_SESS_DEBUG, $ADODB_SESS_INSERT; 
		
		if (!is_array($kcfg)) die("terasession: config is not array");
		$ADODB_SESSION_DRIVER = $kcfg['dbtype'];
		$ADODB_SESSION_CONNECT= $kcfg['dbhost'];
		$ADODB_SESSION_USER   = $kcfg['dbuser'];
		$ADODB_SESSION_PWD    = $kcfg['dbpass'];
		$ADODB_SESSION_DB     = $kcfg['dbname'];
		$ADODB_SESSION_TBL    = $kcfg['table']['TABSESSION'];
		$ADODB_SESS_LIFE      = $kcfg['sess_expiry'];
		
		if ($kcfg['sess_name'] != "") session_name($kcfg['sess_name']);
		set_session_expiry();
		session_set_cookie_params($ADODB_SESS_LIFE);
}

function set_session_expiry()/*{{{*/
{
	GLOBAL $ADODB_SESS_LIFE;
	if ($ADODB_SESS_LIFE == "")
	{
		$ADODB_SESS_LIFE = get_cfg_var('session.gc_maxlifetime');
		if ($ADODB_SESS_LIFE <= 1) 
		{
			// bug in PHP 4.0.3 pl 1  -- how about other versions?
			$ADODB_SESS_LIFE=1440;
		}
	}
}/*}}}*/


/* UNSET THE FOLLOWING PARAMETERS, too much risks */
reset_session_config();
require_once(KCFG_CLASSDIR."adodb/adodb-session.php");
} //if (!defined ("TERA_SESSION"))

?>
