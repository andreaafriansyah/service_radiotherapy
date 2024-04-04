<?php

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* DATABASE */

define('_JEXEC',1);
define('DS',DIRECTORY_SEPARATOR);
define('JPATH_BASE',dirname(dirname(__FILE__)));
//session_start();
//require_once dirname(dirname(__FILE__))."/configuration.php";
//require_once dirname(dirname(__FILE__)).'/includes/defines.php';
//require_once dirname(dirname(__FILE__)).'/includes/framework.php';
require_once dirname(dirname(__FILE__))."/config/config.inc.php";
//print_r($_SESSION['userdata']);
//$config = new JConfig;

define('DB_SERVER', $kcfg['dbhost']);
define('DB_PORT', $kcfg['dbport']);
define('DB_USERNAME', $kcfg['dbuser']);
define('DB_PASSWORD', $kcfg['dbpass']);
define('DB_NAME', $kcfg['dbname']);
define('TABLE_PREFIX', 'cometchat_');
define('DB_USERTABLE', 'person');
define('DB_USERTABLE_NAME', 'name_real');
define('DB_USERTABLE_USERID', 'pid');
define('DB_USERTABLE_LASTACTIVITY',	'lastvisit_date');
define('PID', $HTTP_SESSION_VARS['userdata']->pid);


//$mainframe =& JFactory::getApplication('site');
//$mainframe->initialise();

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* BASE URL */

define('BASE_URL','cometchat/');

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* LANGUAGE */
$cometchat_setting = array();
$cometchat_setting[0]	=	"Options";
$cometchat_setting[1]	=	"Type your status and hit the enter key!";
$cometchat_setting[2]	=	"My Status";
$cometchat_setting[3]	=	"Available";
$cometchat_setting[4]	=	"Busy";
$cometchat_setting[5]	=	"Invisible";
$cometchat_setting[6]	=	PID == 1 ? "Tools" : "";
$cometchat_setting[7]	=	PID == 1 ? "<a href=\"./cometchat/admin/\" target=\"_blank\">Chat Admin</a>" : "";
$cometchat_setting[8]	=	"Please login to use Chat";
$cometchat_setting[9]	=	"Who\'s Online";
$cometchat_setting[10]	=	"Me";
$cometchat_setting[11]	=	"Go Offline";
$cometchat_setting[12]	=	"Who\'s Online";
$cometchat_setting[13]	=	"Disable sound notifications";
$cometchat_setting[14]	=	"You have no friends in your friend list";
$cometchat_setting[15]	=	"New Messages...";
$cometchat_setting[16]	=	$kcfg['url']; 
$cometchat_setting[17]	=	"Offline";
$status = array();
$status['available']	=	"I'm available";
$status['busy']			=	"I'm busy";
$status['offline']		=	"I'm offline";
$status['invisible']	=	"I'm offline";

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* ICONS */

//$trayicon[] = array('home.png','Teramedik','index.php?mod=mainmenu','_popup','auto','auto');
//$trayicon[] = array('chatrooms.png','Chatrooms',BASE_URL.'modules/chatrooms/index.php','_popup','500','300');
//$trayicon[] = array('themechanger.png','Change theme',BASE_URL.'modules/themechanger/index.php','_popup','200','100');

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* PLUGINS */

$plugins = array(

	'filetransfer',
	'divider',
	'clearconversation',
	'chathistory',
	'chattime'

);

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* SMILEYS */

$smileys = array( 

	':)'	=>	'smiley',
	':-)'	=>	'smiley',
	':('	=>	'smiley-sad',
	':-('	=>	'smiley-sad',
	':D'	=>	'smiley-lol',
	';-)'	=>	'smiley-wink',
	';)'	=>	'smiley-wink',
	':o'	=>	'smiley-surprise',
	':-o'	=>	'smiley-surprise',
	'8-)'	=>	'smiley-cool',
	'8)'	=>	'smiley-cool',
	':|'	=>	'smiley-neutral',
	':-|'	=>	'smiley-neutral',
	":'("	=>	'smiley-cry',
	":'-("	=>	'smiley-cry',
	":p"	=>	'smiley-razz',
	":-p"	=>	'smiley-razz',
	":s"	=>	'smiley-confuse',
	":-s"	=>	'smiley-confuse',
	":x"	=>	'smiley-mad',
	":-x"	=>	'smiley-mad',

);

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* BANNED WORDS */

$bannedWords = array(

	'asshole','fuck','bastard','bitch'

); 


/* COOKIE */

//$cookiePrefix = 'cc_';				// Modify only if you have multiple CometChat instances on the same site

$cookiePrefix = $kcfg['sess_name'].'_';

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* THEME */

$theme = 'default';					// Default theme, if no cookie preference is found

if ($_COOKIE[$cookiePrefix."theme"]) {
	$theme = $_COOKIE[$cookiePrefix."theme"];
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* MISCELLANEOUS */

$autoPopupChatbox = 0;				// Auto-open chatbox when a new message arrives
$messageBeep = 1;					// Beep on arrival of new messages (user can over-ride this setting)
$minHeartbeat = 3000;				// Minimum poll-time
$maxHeartbeat = 12000;				// Maximum poll-time
define('REFRESH_BUDDYLIST','60');	// Time in seconds after which the user's "Who's Online" list is refreshed
//define('ONLINE_TIMEOUT', $kcfg['sess_expiry']);		// Time in seconds after which a user is considered offline
define('ONLINE_TIMEOUT', '60');		// Time in seconds after which a user is considered offline
define('DISABLE_SMILEYS','0');		// Set to 1 if you want to disable smileys
define('DISABLE_LINKING','0');		// Set to 1 if you want to disable auto linking
define('DISABLE_YOUTUBE','0');		// Set to 1 if you want to disable YouTube thumbnail

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* ADVANCED */
//print_r($_SESSION);
define('DEV_MODE','1');					// Set to 1 only during development
define('ERROR_LOGGING','1');			// Set to 1 to log all errors (error.log file)
define('SET_SESSION_NAME','');			// Session name
define('DO_NOT_START_SESSION','1');		// Set to 1 if you have already started the session
define('DO_NOT_DESTROY_SESSION','1');	// Set to 1 if you do not want to destroy session on logout

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//global $pid;
/* FUNCTIONS */

function getUserID() {
	$userid = 1;
	$pid = PID;
	
	/*$my =& JFactory::getUser();

	if (!empty($my->id)) {
		$userid = $my->id;
	}*/
	if ($pid != '') {
		$userid = $pid ;
	}

	return $userid;
	
}

function getFriendsList($userid,$time) {
	$sql = ("SELECT DISTINCT ".DB_USERTABLE.".".DB_USERTABLE_USERID." as userid, ".DB_USERTABLE.".name_real as username
							, ".DB_USERTABLE.".".DB_USERTABLE_LASTACTIVITY." as lastactivity
							,CASE WHEN COALESCE(".DB_USERTABLE.".photo,'') <> '' THEN ".DB_USERTABLE.".photo
									WHEN sex='m' THEN 'male2.jpeg' ELSE 'female.jpg' END  as avatar
							, ".DB_USERTABLE.".".DB_USERTABLE_USERID." as link, cometchat_status.message, cometchat_status.status 
					FROM ".DB_USERTABLE."
					LEFT JOIN cometchat_status on ".DB_USERTABLE.".".DB_USERTABLE_USERID." = cometchat_status.userid  
					WHERE ".DB_USERTABLE.".".DB_USERTABLE_USERID." <> ".$userid."
					ORDER BY username asc");
	/*$sql = "SELECT DISTINCT a.pid as userid, b.name_real as username, a.lastvisit_date as lastactivity, b.photo as avatar,
							'?mod=nurse_detail&pid='||a.pid as link, c.message, c.status
					FROM web_users a
					JOIN person b ON (b.pid = a.pid)
					LEFT JOIN cometchat_status c ON (c.userid = a.pid)
					WHERE a.pid <> ".$userid."
					ORDER BY username ASC";*/
					
	return $sql;
}

function getUserDetails($userid) {
	$sql = ("select ".DB_USERTABLE.".".DB_USERTABLE_USERID." as userid, ".DB_USERTABLE.".".DB_USERTABLE_NAME." as username
						, ".DB_USERTABLE.".".DB_USERTABLE_LASTACTIVITY." as lastactivity,  ".DB_USERTABLE.".".DB_USERTABLE_USERID." as link
						,CASE WHEN COALESCE(".DB_USERTABLE.".photo,'') <> '' THEN ".DB_USERTABLE.".photo
									WHEN sex='m' THEN 'male2.jpeg' ELSE 'female.jpg' END  as avatar 
						, cometchat_status.message, cometchat_status.status 
					FROM ".DB_USERTABLE." 
					LEFT JOIN cometchat_status on ".DB_USERTABLE.".".DB_USERTABLE_USERID." = cometchat_status.userid  
					WHERE ".DB_USERTABLE.".".DB_USERTABLE_USERID." = '".$userid."'");
	/*$sql = "SELECT a.pid as userid, b.name_real as username, a.lastvisit_date as lastactivity, b.photo as avatar,
							'?mod=nurse_detail&pid='||a.pid as link, c.message, c.status
					FROM web_users a
					JOIN person b ON (b.pid = a.pid)
					LEFT JOIN cometchat_status c ON (c.userid = a.pid)
					WHERE a.pid = '".$userid."'
					";*/
	
	return $sql;
}

function updateLastActivity($userid) {
	//$today	=& JFactory::getDate();
	$today = date("Y-m-d H:i:s");
	$sql = ("update ".DB_USERTABLE." set ".DB_USERTABLE_LASTACTIVITY." = '".$today."' where ".DB_USERTABLE_USERID." = '".pg_escape_string($userid)."'");
	/*$sql = "UPDATE web_users SET lastvisit_date = '".$today."' 
					WHERE pid= '".pg_escape_string($userid)."'";*/
	return $sql;
}

function getUserStatus($userid) {
	$sql = (" SELECT message, status
						FROM cometchat_status
						WHERE userid = ".pg_escape_string($userid));
	return $sql;
}

function getLink($uid) {
	return '?mod=nurse_detail&pid='.$uid;
}

function getAvatar($image) {
	$path = 'photo/';
	if($image == '' || empty($image))
		$image = $path . '01.gif';
	else
		$image = $path . $image;
		
	return $image;
}

function getTimeStamp() {
	//return JFactory::getDate()->toUnix();
	return strtotime("now");
}

function processTime($time) {
	//return JFactory::getDate($time)->toUnix();
	if(empty($time))	return 0;
	else return strtotime($time);
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

/* HOOKS */

function hooks_statusupdate($userid,$statusmessage) {

}

function hooks_forcefriends() {
	
}

function hooks_activityupdate($userid,$status) {

}

function hooks_message($userid,$unsanitizedmessage) {
	
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

?>