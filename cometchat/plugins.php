<?php

include_once "cometchat_init.php";

if ($userid == '') { exit; }

function sendMessageTo($to,$message) {
	global $userid;

	if (!empty($to) && !empty($message)) {
		if ($userid != '') {
			$sql = ("insert into cometchat (\"from\",\"to\",message,sent,\"read\",direction) values ('".pg_escape_string($userid)."', '".pg_escape_string($to)."','".pg_escape_string($message)."','".getTimeStamp()."',0,1)");
			$query = pg_query($sql);
			if (defined('DEV_MODE') && DEV_MODE == '1') { echo mysql_error(); }
		}
	}
}

function sendSelfMessage($to,$message) {
	global $userid;

	if (!empty($to) && !empty($message)) {
		if ($userid != '') {
			$insert_query = pg_query("SELECT nextval('cometchat_id_seq'::text)");
			$insert_row = pg_fetch_row($insert_query);
			$insert_id = $insert_row[0];
		
			$sql = ("insert into cometchat (id, \"from\",\"to\",message,sent,\"read\", direction) values (".$insert_id.", '".pg_escape_string($userid)."', '".pg_escape_string($to)."','".pg_escape_string($message)."','".getTimeStamp()."',0,2)");
			$query = pg_query($sql);
			if (defined('DEV_MODE') && DEV_MODE == '1') { echo mysql_error(); }

			if (empty($_SESSION['cometchat_user_'.$to])) {
				$_SESSION['cometchat_user_'.$to] = array();
			}
			
			$_SESSION['cometchat_user_'.$to][] = array("id" => $insert_id, "from" => $to, "message" => sanitize($message), "self" => 1, "old" => 1, 'sent' => (getTimeStamp()+$_SESSION['timedifference']));
			
		}
	}
}

?>