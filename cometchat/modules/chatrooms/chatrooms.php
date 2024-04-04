<?php

include dirname(dirname(dirname(__FILE__))).DIRECTORY_SEPARATOR."modules.php";

function sendmessage() {
	global $userid;
	global $db;
	
	if (($_POST['message'] != '') && ($_POST['currentroom'] != '')) {
		$to = $_POST['currentroom'];
		$message = $_POST['message'];

		if ($userid != '') {
			$sql = ("update cometchat_chatrooms set lastactivity = '".getTimeStamp()."' where id = '".pg_escape_string($to)."'");
			$query = pg_query($sql);

			$sql = ("insert into cometchat_chatroommessages (userid,chatroomid,message,sent) values ('".pg_escape_string($userid)."', '".pg_escape_string($to)."','".pg_escape_string(sanitize($message))."','".getTimeStamp()."')");
			$query = pg_query($sql);
			//echo mysql_insert_id();
			exit(0);
		}

	}
}

function heartbeat() {
	$response = array();
	$messages = array();

	global $userid;
	global $db;
	global $cometchat_setting;

	$usertable = DB_USERTABLE;
	$usertable_username = DB_USERTABLE_NAME;
	$usertable_userid = DB_USERTABLE_USERID;

	$time = getTimeStamp();
	$chatroomList = array();

	if ((empty($_SESSION['cometchat_chatroomslist'])) || (!empty($_SESSION['cometchat_chatroomslist']) && ($time-$_SESSION['cometchat_chatroomslist'] > REFRESH_BUDDYLIST))) {
//print_r($_POST);
		if (!empty($_POST['currentroom']) && $_POST['currentroom'] != 0) {
			$sql = "SELECT DISTINCT '1'
							FROM cometchat_chatrooms_users
							WHERE userid='".pg_escape_string($userid)."' AND chatroomid='".pg_escape_string($_POST['currentroom'])."'";
			$query = pg_query($sql);
			$ada = pg_fetch_array($query);
			if($ada[0] != '')
			{
				$sql = "UPDATE cometchat_chatrooms_users SET lastactivity = '".pg_escape_string($time)."'
								WHERE userid='".pg_escape_string($userid)."' AND chatroomid='".pg_escape_string($_POST['currentroom'])."'";
			}
			else
			{
				$sql = ("insert into cometchat_chatrooms_users (userid,chatroomid,lastactivity) values ('".pg_escape_string($userid)."','".pg_escape_string($_POST['currentroom'])."','".pg_escape_string($time)."')");	
			}
			$query = pg_query($sql);
		}

		$sql = ("select cometchat_chatrooms.id, cometchat_chatrooms.name, cometchat_chatrooms.lastactivity, cometchat_chatrooms.createdby, (SELECT count(userid) as online FROM cometchat_chatrooms_users where cometchat_chatrooms_users.chatroomid = cometchat_chatrooms.id and  '$time'-lastactivity<120) as online  from cometchat_chatrooms where (createdby = 0 OR (createdby <> 0 AND ('".pg_escape_string($time)."'-lastactivity < 600))) order by name asc");
 
		$query = pg_query($sql);
 //echo $sql;

		while ($chatroom = pg_fetch_array($query)) {
			$chatroomList[] = array('id' => $chatroom['id'], 'name' => $chatroom['name'], 'online' => $chatroom['online']);
		}

		$response['chatrooms'] = $chatroomList;
		$_SESSION['cometchat_chatroomslist'] = $time;

	}

	if (!empty($_POST['currentroom']) && $_POST['currentroom'] != 0) {
		$reverse = 1;
		$sql = ("select cometchat_chatroommessages.id, cometchat_chatroommessages.message, cometchat_chatroommessages.sent, m.$usertable_username as \"from\", cometchat_chatroommessages.userid as fromid, m.$usertable_userid as userid 
						FROM cometchat_chatroommessages, $usertable m where cometchat_chatroommessages.chatroomid = '".pg_escape_string($_POST['currentroom'])."' and m.$usertable_userid = cometchat_chatroommessages.userid order by cometchat_chatroommessages.id desc limit 10");

		if ($_POST['timestamp'] != 0) {
			$sql = ("select cometchat_chatroommessages.id, cometchat_chatroommessages.message, cometchat_chatroommessages.sent, m.$usertable_username as \"from\", cometchat_chatroommessages.userid as fromid, m.$usertable_userid as userid 
							FROM cometchat_chatroommessages, $usertable m where cometchat_chatroommessages.chatroomid = '".pg_escape_string($_POST['currentroom'])."' and m.$usertable_userid = cometchat_chatroommessages.userid and cometchat_chatroommessages.id > '".pg_escape_string($_POST['timestamp'])."' order by cometchat_chatroommessages.id desc");
			$reverse = 0;
		}
//echo $sql;
		$query = pg_query($sql);
//echo $sql;
		while ($chat = pg_fetch_array($query)) {
			if ($userid == $chat['userid']) {
				$chat['from'] = $cometchat_setting[10];
				$chat['fromid'] = 0;
			}

			array_unshift($messages,array('id' => $chat['id'], 'from' => $chat['from'], 'fromid' => $chat['fromid'], 'message' => $chat['message'], 'sent' => ($chat['sent']+$_SESSION['timedifference'])));
		}

		if (($messages != '')) {
			$response['messages'] = $messages;
		}

	}

	/*if(!empty($_POST))
		$response['post'] = $_POST;*/
	header('Content-type: application/json; charset=utf-8');
	echo json_encode($response);
	exit;
}

function createchatroom() {
	global $userid;
	$name = $_POST['name'];
	
		if ($userid != '') {
			$time = getTimeStamp();
			
			$insert_query = pg_query("SELECT nextval('cometchat_chatrooms_id_seq'::text);");
			$insert_row = pg_fetch_row($insert_query);
			$insert_id = $insert_row[0];

			$sql = ("insert into cometchat_chatrooms (id,name,createdby,lastactivity) values (".$insert_id.",'".pg_escape_string(sanitize($name))."', '".pg_escape_string($userid)."','".getTimeStamp()."')");
			//echo $sql;
			$query = pg_query($sql);
			//$insert_id = $insert_row[0];
			$currentroom = $insert_id;//mysql_insert_id();
			
			$sql = "SELECT DISTINCT '1'
							FROM cometchat_chatrooms_users
							WHERE userid='".pg_escape_string($userid)."' AND chatroomid='".pg_escape_string($currentroom)."'";
			$query = pg_query($sql);
			$ada = pg_fetch_array($query);
			if($ada[0] != '')
			{
				$sql = "UPDATE cometchat_chatrooms_users SET lastactivity = '".pg_escape_string($time)."'
								WHERE userid='".pg_escape_string($userid)."' AND chatroomid='".pg_escape_string($currentroom)."'";
			}
			else
			{
				$sql = ("insert into cometchat_chatrooms_users (userid,chatroomid,lastactivity) values ('".pg_escape_string($userid)."','".pg_escape_string($currentroom)."','".pg_escape_string($time)."')");	
			}
			
			$query = pg_query($sql);
			
			echo $currentroom;
			exit(0);
		}
}

if (($_GET['action'] != '') && function_exists($_GET['action'])) {
	call_user_func($_GET['action']);
}

?>