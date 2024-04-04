<?php
/*
-------------------------------------------------
Desc.  : Modified version of adodb-session.php
Version: 1.0, 2002-06-07
Author : Luki R. <luki@karet.org>
-------------------------------------------------

 Installation
 ============
 1. Create a new table in Postgresql like so:

 create table sessions (
        sesskey varchar(32) NOT NULL,
        expiry numeric(11) NOT NULL,
        data text NOT NULL,
        constraint "pk_sessions" primary key ("sesskey")
 );

 2. All global vars must be defined first !!
 
 Example
 =======
 
 	GLOBAL $_SESSION;
	include('adodb.inc.php');
	include('terasession.inc.php');
	
	(... define all global vars. needed by session functions ...)
	
	//session_start();           //already done in config.inc.php
	//session_unregister('eid'); //if $eid is not needed, coz it already done in config.inc.php
	session_register('AVAR');
	$_SESSION['AVAR'] += 1;
	print "<p>\$_SESSION['AVAR']={$_SESSION['AVAR']}</p>";


adodb-session.php license:
--------------------------
V1.90 5 April 2002 (c) 2000-2002 John Lim (jlim@natsoft.com.my). All rights reserved.
  Released under both BSD license and Lesser GPL library license. 
  Whenever there is any discrepancy between the two licenses, 
  the BSD license will take precedence.
	Made table name configurable - by David Johnson djohnson@inpro.net

  Set tabs to 4 for best viewing.
  
  Latest version of ADODB is available at http://php.weblogs.com/adodb
  ======================================================================
  
 This file provides PHP4 session management using the ADODB database
wrapper library.
 
*/

if (!defined('_ADODB_LAYER')) {
	die("terasession: adodb layer not loaded");
}

if (!defined('TERA_SESSION')) {

 define('TERA_SESSION',1);
 
GLOBAL 	$ADODB_SESSION_CONNECT, 
	$ADODB_SESSION_DRIVER,
	$ADODB_SESSION_USER,
	$ADODB_SESSION_PWD,
	$ADODB_SESSION_DB,
	$ADODB_SESS_CONN,
	$ADODB_SESS_LIFE,
	$ADODB_SESS_DEBUG,
	$ADODB_SESS_INSERT; 


function reset_session_config()
{
	GLOBAL 	$_SESSION, $ADODB_SESSION_CONNECT, $ADODB_SESSION_DRIVER, $ADODB_SESSION_USER, $ADODB_SESSION_PWD,
			$ADODB_SESSION_DB, $ADODB_SESS_CONN, $ADODB_SESS_LIFE, $ADODB_SESS_DEBUG, $ADODB_SESS_INSERT;

	unset($_SESSION);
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
}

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
		//session_id(create_sessionkey($kcfg['sess_secretkey']));
		session_set_cookie_params($ADODB_SESS_LIFE);
}

function set_session_expiry()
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
}

function create_sessionkey($seckey)
{
	return md5($seckey . session_id());
}

function adodb_sess_open($save_path, $session_name,$persist=true) 
{
GLOBAL $ADODB_SESS_CONN;
	//if( $persist) print "PERSIST ";
	if (isset($ADODB_SESS_CONN)) return true;
	
GLOBAL 	$ADODB_SESSION_CONNECT, 
	$ADODB_SESSION_DRIVER,
	$ADODB_SESSION_USER,
	$ADODB_SESSION_PWD,
	$ADODB_SESSION_DB,
	$ADODB_SESS_DEBUG;
	
	$ADODB_SESS_CONN = ADONewConnection($ADODB_SESSION_DRIVER);
	if (!empty($ADODB_SESS_DEBUG)) {
		$ADODB_SESS_CONN->debug = true;
		print" conn=$ADODB_SESSION_CONNECT user=$ADODB_SESSION_USER pwd=$ADODB_SESSION_PWD db=$ADODB_SESSION_DB ";
	}
	if ($persist) $ADODB_SESS_CONN->PConnect($ADODB_SESSION_CONNECT,
			$ADODB_SESSION_USER,$ADODB_SESSION_PWD,$ADODB_SESSION_DB);
	else $ADODB_SESS_CONN->Connect($ADODB_SESSION_CONNECT,
			$ADODB_SESSION_USER,$ADODB_SESSION_PWD,$ADODB_SESSION_DB);
	
}

function adodb_sess_close() 
{
global $ADODB_SESS_CONN;

	if ($ADODB_SESS_CONN) $ADODB_SESS_CONN->Close();
	return true;
}

function adodb_sess_read($key) 
{
global $ADODB_SESS_CONN,$ADODB_SESS_INSERT,$ADODB_SESSION_TBL;
	$ADODB_SESS_INSERT = false;
	$rs = $ADODB_SESS_CONN->Execute("SELECT data FROM $ADODB_SESSION_TBL WHERE sesskey = '$key' AND expiry >= " . time());
	if ($rs) {
		if ($rs->EOF) {
			$ADODB_SESS_INSERT = true;
			$v = '';
		} else 
			$v = rawurldecode(reset($rs->fields));
			
		$rs->Close();
		return $v;
	}
	else $ADODB_SESS_INSERT = true;
	
	return false;
}

function adodb_sess_write($key, $val) 
{
	global $ADODB_SESS_INSERT,$ADODB_SESS_CONN, $ADODB_SESS_LIFE, $ADODB_SESSION_TBL;

	$expiry = time() + $ADODB_SESS_LIFE;
	
	$val = rawurlencode($val);
	/*
	$fsql = "SELECT * FROM $ADODB_SESSION_TBL WHERE sesskey='$key'";
	$rs = $ADODB_SESS_CONN->Execute($fsql);
	if ($rs->fields['sesskey'] == "")
	{
		$qry = "INSERT INTO $ADODB_SESSION_TBL (sesskey,expiry,data) VALUES ('$key',$expiry,'$val')";
		$rs = $ADODB_SESS_CONN->Execute($qry);
		if ($rs) $rs->Close();
		else echo "<p>Session Insert1: ".$ADODB_SESS_CONN->ErrorMsg()." $qry</p>";
	}
	*/
	$qry = "UPDATE $ADODB_SESSION_TBL SET expiry=$expiry,data='$val' WHERE sesskey='$key'";
	$rs = $ADODB_SESS_CONN->Execute($qry);
	if ($rs) $rs->Close();
	else 
	{
		print '<p>Session Update:  '. $ADODB_SESS_CONN->ErrorMsg().'</p>';
	}	
	
	if ($ADODB_SESS_INSERT || $rs === false) {
		$qry = "DELETE FROM $ADODB_SESSION_TBL WHERE sesskey='$key'";
		$rs = $ADODB_SESS_CONN->Execute($qry);
		$qry = "INSERT INTO $ADODB_SESSION_TBL (sesskey,expiry,data) VALUES ('$key',$expiry,'$val')";
		$rs = $ADODB_SESS_CONN->Execute($qry);
		if ($rs) $rs->Close();
		else print '<p>Session Insert: '.$ADODB_SESS_CONN->ErrorMsg().'</p>';
	}
	// bug in access driver (could be odbc?) means that info is not commited
	// properly unless select statement executed in Win2000
	if ($ADODB_SESS_CONN->databaseType == 'access') $rs = $ADODB_SESS_CONN->Execute("select sesskey from $ADODB_SESSION_TBL WHERE sesskey='$key'");

	return isset($rs);
}

function adodb_sess_destroy($key) 
{
	global $ADODB_SESS_CONN, $ADODB_SESSION_TBL;

	$qry = "DELETE FROM $ADODB_SESSION_TBL WHERE sesskey = '$key'";
	$rs = $ADODB_SESS_CONN->Execute($qry);
	if ($rs) $rs->Close();
	return $rs;
}

function adodb_sess_gc($maxlifetime) {
	global $ADODB_SESS_CONN, $ADODB_SESSION_TBL,$ADODB_SESSION_DRIVER;

	$qry = "DELETE FROM $ADODB_SESSION_TBL WHERE expiry < " . time();
	$rs = $ADODB_SESS_CONN->Execute($qry);
	if ($rs) $rs->Close();
	
	// suggested by Cameron, "GaM3R" <gamr@outworld.cx>
	if (defined('ADODB_SESSION_OPTIMIZE'))
	{
		switch( $ADODB_SESSION_DRIVER ) {
			case 'mysql':
			case 'mysqlt':
				$opt_qry = 'OPTIMIZE TABLE '.$ADODB_SESSION_TBL;
				break;
			case 'postgresql':
			case 'postgresql7':
				$opt_qry = 'VACUUM '.$ADODB_SESSION_TBL;	
				break;
		}
	}
	
	return true;
}

session_module_name('user'); 
session_set_save_handler(
	"adodb_sess_open",
	"adodb_sess_close",
	"adodb_sess_read",
	"adodb_sess_write",
	"adodb_sess_destroy",
	"adodb_sess_gc");
	
/* UNSET THE FOLLOWING PARAMETERS, too much risks */
reset_session_config();

} //if (!defined ("TERA_SESSION"))

?>
