<?php

class Forum extends Modules
{
	var $tpl;

	function Forum($base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("News: base class not loaded");

		//run parent's constructor
		$this->Modules();
		$this->register_block(array("menu","latest"));
		//filter qery string
		foreach($this->Q as $k=>$v) $this->Q[$k] = htmlentities($this->Q[$k]);

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("News: no submenu function");
		
		return $this;
	}/*}}}*/

	function sub_menu(&$base)/*{{{*/
	{
		global $PHP_SELF;
		$tpl = $base->_get_tpl("forum_diskusi.htm");
		$tpl->defineDynamicBlock(array("fcat"));

		$tpl->assign("URL", $base->get_url_dir(),"literal");

		$sql = "SELECT * FROM {$base->kcfg['table']['forum_cat']} WHERE enabled=1";
		$rs = $base->dbquery($sql, "Forum sub_menu: error ");
		
		while (!$rs->EOF)
		{
			$tpl->assignDynamic("fcat", array(
						"BASEURL"=> $base->kcfg['url'],
						"URL"    => $base->get_module_URL("forum"),
						"CID"    => $rs->fields['type'],
						"FNAME"  => $rs->fields['cat']));
			$tpl->parseConcatDynamic("fcat");
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_latest(&$base)/*{{{*/
	{
		$tpl = $base->_get_tpl("forum_latest_post.htm");
		$tpl->defineDynamicBlock(array("db_forum_latest_post"));

		$sql = "SELECT a.msgid,title,rootid,levelid,type FROM {$base->kcfg['table']['tab_forum']} a,{$base->kcfg['table']['forum_idx']} b WHERE a.rootid=b.msgid ORDER BY a.date DESC";
		$rs = $base->dbSelectLimit($sql, $base->kcfg['latest_forum_maxnum'],0,"Forum sub_latest: error");

		while (!$rs->EOF)
		{
			$title = htmlentities($rs->fields['title']);
			if (strlen($title) > 28) $title = substr($title,0,24) . " ...";

			$tpl->assignDynamic("db_forum_latest_post", array(
						"AHREF_FORUM_LATEST_POST" => "modules/forum/display.php?msgid={$rs->fields['msgid']}&rid={$rs->fields['rootid']}&type={$rs->fields['type']}",
						"LINK_FORUM_LATEST_POST" => $title));

			$tpl->parseConcatDynamic("db_forum_latest_post");
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	//posting message comments
	function sub_dopost($base)/*{{{*/
	{
		if ($this->_check_login($base) == FALSE) htmldie("<meta http-equiv='refresh' content='0; url=login.php?type={$this->Q['type']}'>");
		if ($this->P['type'] == "")  htmldie("Please Select Forum Category first");
		$sql = "SELECT type FROM {$base->kcfg['table']['forum_cat']} WHERE type='{$this->P['type']}'";
		if ($base->dbgetOne($sql) == "") htmldie("Please Select the right Forum Category first");
		$sql = "SELECT MAX(msgid) AS maxnum FROM {$base->kcfg['table']['tab_forum']}";
		$lastid = $base->dbgetOne($sql);
	}/*}}}*/

	//process / act login
	function sub_actlogin(&$base)/*{{{*/
	{
		global $_SESSION;
		if ($this->P['Kirim'])
		{
			$sql = "select * from {$base->kcfg['table']['forum_users']} where username='{$this->P['user']}' and password='{$this->P['pass']}'";
			$rs = $base->dbquery($sql, "Actlogin: error");
			if ($rs->fields['username'] == "")
			{
				@session_destroy();
				htmldie("wrong user/password");
			}
			session_register("karet_id");
			$_SESSION['karet_id'] = $rs->fields['username'];
			session_register("user_id");
			$_SESSION['user_id'] = md5($rs->fields['username'] . $rs->fields['password']);
			
			echo "<meta http-equiv='refresh' content='0; url=main.php?type={$this->P['type']}'>";
		}
		else htmldie("no data");
	}/*}}}*/

	//process / act reply
	function sub_actreply(&$base)/*{{{*/
	{
		if ($this->_check_login($base) == FALSE) htmldie("<meta http-equiv='refresh' content='0; url=login.php?type={$this->Q['type']}'>");
		$this->_check_postdata($base);

		if ($this->P['rid'] && $_SESSION['karet_id'])
		{
			$sql = "SELECT MAX(msgid) AS msgid FROM {$base->kcfg['table']['tab_forum']}";
			$rs = $base->dbquery($sql, "Actreply: error");
			$maxnum = $rs->fields['msgid'] + 1;
			$sql = "INSERT INTO {$base->kcfg['table']['tab_forum']} (msgid, title, date, memid, content, replyid, rootid, levelid) VALUES ('$maxnum','{$this->P['title']}','".date("Y-m-d H:i:s")."','{$_SESSION['karet_id']}','{$this->P['content']}','{$this->P['mid']}','{$this->P['rid']}','{$this->p['lid']}')";
			$base->db->BeginTrans();
			$rs = $base->db->Execute($sql);
			if ($rs == TRUE)
			{
				$sql = "UPDATE {$base->kcfg['table']['forum_idx']} SET totreply=totreply+1, date='".date("Y-m-d H:i:s")."', lastmsgid='$maxnum' WHERE msgid='{$this->P['rid']}'";
				$rs2 = $base->db->Execute($sql);
				if ($rs2 ==TRUE) $base->db->CommitTrans();
				else $base->db->RollbackTrans();
			}
			else htmldie("No data to insert");
			
			echo "<meta http-equiv='refresh' content='0; url=main.php?type={$this->P['type']}'>";
		}
		elseif ($_SESSION['karet_id']) // new topic
		{
			$sql = "SELECT MAX(msgid) AS msgid FROM {$base->kcfg['table']['tab_forum']}";
			$rs = $base->dbquery($sql, "Actreply: error");
			$maxnum = $rs->fields['msgid'] + 1;
			$sql = "INSERT INTO {$base->kcfg['table']['tab_forum']} (msgid, title, date, memid, content, replyid, rootid, levelid) VALUES ('$maxnum','{$this->P['title']}','".date("Y-m-d H:i:s")."','{$_SESSION['karet_id']}','{$this->P['content']}','{$maxnum}','{$maxnum}','1')";
			$base->db->BeginTrans();
			$rs = $base->db->Execute($sql);
			if ($rs == TRUE)
			{
				$sql = "INSERT INTO {$base->kcfg['table']['forum_idx']} (msgid, date, totreply, views, lastmsgid, type) VALUES ('$maxnum','".date("Y-m-d H:i:s")."','0','0','$maxnum','{$this->P['type']}')";
				$rs2 = $base->db->Execute($sql);
				if ($rs2 ==TRUE) $base->db->CommitTrans();
				else $base->db->RollbackTrans();
			}
			else htmldie("No data to insert");
			
			echo "<meta http-equiv='refresh' content='0; url=main.php?type={$this->P['type']}'>";

		}
		else htmldie("No messages to post");
	}/*}}}*/
	
	//view latest forum based on category
	function sub_fkategori(&$base)/*{{{*/
	{
		$curr_page = $base->_get_currpage($this->Q);
    $pprev="";
    $pnext="";
    $pblank="";
	
		$tpl = $base->_get_tpl("forum_main_index.html");
		$tpl->defineDynamicBlock(array("flist"));
		
		$tpl2 = $this->_forum_header($base);

		$tpl->assign("forum_header",$tpl2,"template");

		$sql = "SELECT a.msgid,a.title,b.date,a.memid,b.totreply, b.lastmsgid, b.views, a.rootid FROM {$base->kcfg['table']['tab_forum']} a, {$base->kcfg['table']['forum_idx']} b WHERE a.msgid=a.rootid AND a.msgid=b.msgid AND b.type='{$this->Q['type']}' ORDER BY a.msgid DESC";
		$rs = $base->dbpagequery($sql, $base->kcfg['forum_maxnum'],$curr_page,"Forum sub_fkategori: error");

		//generate page prev-next
		if ((!$rs->EOF) && (!$rs->AtFirstPage() || !$rs->AtLastPage()))
		{
      if (!$rs->AtFirstPage())
      {
          $pprev = "<a href=main.php?type={$this->Q['type']}&curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() - 1).">". "Previous Page</a>";
          $pblank = " &nbsp;&nbsp;&nbsp; ";
      }
      if (!$rs->AtLastPage())
      {
          $pnext = "<a href=main.php?type={$this->Q['type']}&curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() + 1).">". "Next Page</a>";
      }
		}
    $tpl->assign(array(
      "PREV"=>$pprev,
      "BLANK"=>$pblank,
      "NEXT"=>$pnext));

		//list forum based on choosed type
		$x = 0;
		while (!$rs->EOF)
		{
			$x++;
			if($x%2==0) $bgcolor="#F1F5F4";
			else $bgcolor="#D8E3E1";
			$title = htmlentities($rs->fields['title']);
			if (strlen($title) > 28) $title = substr($title,0,24) . " ...";

			$tpl->assignDynamic("flist", array(
						"BGCOL" => $bgcolor,
						"MSGID" => $rs->fields['msgid'],
						"RID"   => $rs->fields['rootid'],
						"TYPE"  => $this->Q['type'],
						"FTITLE"=> $title,
						"BY"    => $rs->fields['memid'],
						"REPLY" => $rs->fields['totreply'],
						"HITS"  => $rs->fields['views'],
						"TGL"   => $rs->fields['date'])
					);

			$tpl->parseConcatDynamic("flist");
			$rs->MoveNext();
		}

		$tpl3 = $this->_select_category($base);
		$tpl->assign("forum_select_category",$tpl3,"template");

		$this->tpl = $tpl;
	}/*}}}*/

	//view all forum category list
	function sub_flist(&$base)/*{{{*/
	{
		global $QUERY_STRING;
		parse_str($QUERY_STRING, $arr);
		$curr_page = $base->_get_currpage($arr);
    $pprev="";
    $pnext="";
    $pblank="";

		$tpl = $base->_get_tpl("forum_index.html");
		$tpl->defineDynamicBlock(array("fjud"));
		
		//number of messages
		$sql = "SELECT COUNT(msgid) FROM {$base->kcfg['table']['tab_forum']}";
		$nmsg = $base->dbgetOne($sql, "sub_flist error: ");
		if ($nmsg == "") $nmsg == "0";

		//number of users
		$sql = "SELECT COUNT(id) FROM {$base->kcfg['table']['forum_users']}";
		$nusr = $base->dbgetOne($sql, "sub_flist error: ");
		if ($nusr == "") $nusr == "0";

		$tpl->assign(array(
					"TOTMSG" => $nmsg,
					"TOTUSER" => $nusr));

		//list forum category
    $sql = "SELECT k.type,k.cat,k.deskripsi,COUNT(f.msgid) AS CM,MAX(r.date) AS MD FROM {$base->kcfg['table']['forum_cat']} k LEFT JOIN {$base->kcfg['table']['forum_idx']} r ON r.type=k.type LEFT JOIN {$base->kcfg['table']['tab_forum']} f ON f.rootid=r.msgid GROUP BY k.cat ORDER BY k.type";
		//$sql = "SELECT k.type,k.cat,k.deskripsi,COUNT(f.msgid) AS CM,MAX(r.date) AS MD FROM {$base->kcfg['table']['forum_cat']} k, {$base->kcfg['table']['forum_idx']} r, {$base->kcfg['table']['tab_forum']} f WHERE r.type=k.type AND f.rootid=r.msgid GROUP BY k.cat ORDER BY k.type";
		$rs = $base->dbpagequery($sql, $base->kcfg['forum_maxnum'],$curr_page,"Forum sub_flist: error");
		$sql2 = "SELECT k.type,COUNT(r.msgid) AS CR  FROM {$base->kcfg['table']['forum_cat']} k LEFT JOIN {$base->kcfg['table']['forum_idx']} r ON r.type=k.type GROUP BY k.cat ORDER BY k.type";
		$rs2 = $base->dbpagequery($sql2, $base->kcfg['forum_maxnum'],$curr_page,"Forum sub_flist: error");

		//generate page prev-next
		if ((!$rs->EOF) && (!$rs2->EOF) && (!$rs->AtFirstPage() || !$rs->AtLastPage()))
		{
      if (!$rs->AtFirstPage())
      {
          $pprev = "<a href=index.php?curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() - 1).">". "Previous Page</a>";
          $pblank = " &nbsp;&nbsp;&nbsp; ";
      }
      if (!$rs->AtLastPage())
      {
          $pnext = "<a href=index.php?curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() + 1).">". "Next Page</a>";
      }
		}
    $tpl->assign(array(
      "PREV"=>$pprev,
      "BLANK"=>$pblank,
      "NEXT"=>$pnext));

		if ($rs->fields['type'] == "")
		{
			$base->_clearkey($tpl,array("TYPE","JUDUL","DESC","NMSG","NTPK","LPOST"),"dynamic","fjud");
		}

		//fill list
		while ((!$rs->EOF) && (!$rs2->EOF))
		{

			$tpl->assignDynamic("fjud", array(
						"TYPE" => $rs->fields['type'],
						"JUDUL" => $rs->fields['cat'],
						"DESC"  => $rs->fields['deskripsi'],
						"NMSG"  => $rs->fields['CM'],
						"NTPK"  => $rs2->fields['CR'],
						"LPOST" => $rs->fields['MD'])
					);

			$tpl->parseConcatDynamic("fjud");
			$rs->MoveNext();
			$rs2->MoveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	//display forum header reply
	function sub_fhead(&$base,$tiped="one",&$DispArr=array(),$bnum=0)/*{{{*/
	{
		if ($tiped == "one")
		{
			$tpl = $base->_get_tpl("forum_display.html");
			if ($this->_check_login($base) == TRUE)
			{
				$tpl->assign(array(
							"AHREF"   => "reply.php?msgid={$this->Q['msgid']}&type={$this->Q['type']}",
							"ONKLIK"  => ""));
			}
			else
			{
				$tpl->assign(array(
							"AHREF"   => "#",
							"ONKLIK"  => "onclick='return panggil();'"));
			}
		}
		else
		{
			$tpl = $base->_get_tpl("forum_detail.html");
		}

		$tpl->assign("forum_header",$this->_forum_header($base),"template");

		$sql = "SELECT msgid, title, date, memid, replyid, content,levelid FROM {$base->kcfg['table']['tab_forum']} WHERE rootid='{$this->Q['rid']}' ORDER BY date";
		if ($tiped == "one")
			$rs = $base->dbQuery($sql, "Forum sub_fhead: error");
			//$rs = $base->dbSelectLimit($sql, $base->kcfg['latest_forum_maxnum'],0,"Forum sub_fhead: error");
		else
			$rs = $base->dbQuery($sql, "Forum sub_fhead: error");

		$i = 0;
		$numlevel = "";
		while (!$rs->EOF)
		{
			$i++;
	    $msid[$i] = $rs->fields['msgid'];
  	  $title[$i] = htmlentities($rs->fields['title']);
	    $date[$i] = $rs->fields['date'];
  	  $id[$i] = htmlentities($rs->fields['memid']);
    	$rpid[$i] = $rs->fields['replyid'];
			$conn[$i] = htmlentities($rs->fields['content']);
			$lid[$i] = $rs->fields['levelid'];
			$numlevel = $rs->fields['levelid'];
			$rs->MoveNext();
		}

		if ($i <= 1) //no reply
		{
			$tpl->assign("rdisplay","","literal");
		}
		else
		{
			$tpd = $base->_get_tpl("forum_reply_list.html");
			$tpd->defineDynamicBlock(array("reply"));

			if ($msid[1] == $this->Q['msgid']) $judul = $title[1];
			else $judul = "<a href=\"display.php?msgid=$msid[1]&rid={$this->Q['rid']}&type={$this->Q['type']}\" class='green-isi' title=\"".$title[1]."\">$title[1]</a>";
			
			$tpd->assign(array(
						"JUDUL"   => $judul,
						"OLEH"    => $id[1],
						"TANGGAL" => $date[1]));

			$col = "#D8E3E1";
			$this->_forum_display($tpd,$this->Q['type'],$col,$msid, $rpid, $msid[1], $i, 1, $totalMsgLevel, $msgLevel, $title, $id, $date, $msid[1], $msgid,$tiped,$DispArr,$bnum);
		}


		if ($tiped != "one") $this->_view_all_messages($base,$tpl,$DispArr,$lid,$msid,$title,$id,$date,$conn,$numlevel);

		$tpl->assign("rdisplay",$tpd,"template");
		return $tpl;
	}/*}}}*/
	
	//display forum message
	function sub_fdisplay(&$base)/*{{{*/
	{
		$tpl =& $this->sub_fhead($base);
		//Tampilan msg-detail dibawah
		$sql = "SELECT title, date, memid, content, levelid,msgid FROM {$base->kcfg['table']['tab_forum']} WHERE msgid='{$this->Q['msgid']}'";
		$rs = $base->dbQuery($sql);
		if ($rs->fields['msgid'] != "")
		{
			$tpl->assign(array(
						"JUDUL"     => htmlentities($rs->fields['title']),
						"OLEH"     => htmlentities($rs->fields['memid']),
						"TANGGAL"  => htmlentities($rs->fields['date']),
						"ISI"      => $this->parseMsg(htmlentities($rs->fields['content']))));
			//update hits
			$this->_update_hits($base);
		}
		else
		{
			$base->_clearkey($tpl,array("JUDUL","OLEH","TANGGAL","ISI"));
		}

		//link tampilkan semua pesan
		$sql = "SELECT totreply FROM {$base->kcfg['table']['forum_idx']} WHERE msgid='{$this->Q['msgid']}'";
		$rs = $base->dbQuery($sql);
		if ($rs->fields['totreply'] != "")
		{
			$tpl->assign("SEMUAMSG","<img src=../../images/icon-comment.gif><a href=\"detail.php?rid={$this->Q['rid']}&type={$this->Q['type']}\" class='green-isi'>Tampilkan semua pesan</a>","literal");
		}
		else
		{
			$base->_clearkey($tpl,array("SEMUAMSG"));
		}

		$tpl->assign("forum_select_category",$this->_select_category($base),"template");

		$this->tpl = $tpl;
	}/*}}}*/

	//display forum all message
	function sub_fdetail(&$base)/*{{{*/
	{
		$DispArr = array();
		$bnum = 1;
		$tpl =& $this->sub_fhead($base,"all",$DispArr,$bnum);
		//Tampilan msg-detail dibawah
		$sql = "SELECT title, date, memid, content, levelid,msgid FROM {$base->kcfg['table']['tab_forum']} WHERE msgid='{$this->Q['msgid']}'";
		$rs = $base->dbQuery($sql);
		if ($rs->fields['msgid'] != "")
		{
			$tpl->assign(array(
						"JUDUL"     => htmlentities($rs->fields['title']),
						"OLEH"     => htmlentities($rs->fields['memid']),
						"TANGGAL"  => htmlentities($rs->fields['date']),
						"ISI"      => $this->parseMsg(htmlentities($rs->fields['content']))));
		}
		else
		{
			$base->_clearkey($tpl,array("JUDUL","OLEH","TANGGAL","ISI"));
		}

		//link tampilkan semua pesan
		$base->_clearkey($tpl,array("SEMUAMSG"));

		$tpl->assign("forum_select_category",$this->_select_category($base),"template");

		$this->tpl = $tpl;
	}/*}}}*/

	//forum login
	function sub_flogin($base)/*{{{*/
	{
		$tpl =& $base->_get_tpl("forum_login_form.html");
		$tpl->assign("TYPE",$this->Q['type'],"literal");
		$this->tpl = $tpl;
	}/*}}}*/

	//reply form
	function sub_reply_form($base)/*{{{*/
	{
		if ($this->_check_login($base) == FALSE) htmldie("<meta http-equiv='refresh' content='0; url=login.php?type={$this->Q['type']}'>");
		$tpl =& $base->_get_tpl("forum_reply_form.html");
		$sql = "SELECT rootid, levelid, title, content, msgid FROM {$base->kcfg['table']['tab_forum']} WHERE msgid='{$this->Q['msgid']}'";
		$rs = $base->dbquery($sql, "sub_reply_form error");
		if ($rs->fields['msgid'] == "") htmldie("No message to reply");
		$reply=htmlspecialchars(ereg_replace ("RE", " ", $rs->fields['title']));
		$tpl->assign(array(
				"PURL"          => "doreply.php",
				"PTYPE"         => "Reply",
				"JUDUL"         => $reply,
				"ISI"           => $this->parseMsg($rs->fields['content']),
				"RE"            => "Re: ". $reply,
				"MID"           => $rs->fields['msgid'],
				"TYPE"          => $this->Q['type'],
				"RID"           => $rs->fields['rootid'],
				"ID"            => $rs->fields['levelid'] + 1));
		$this->tpl = $tpl;
	}/*}}}*/

	//view header / login status
	function sub_forum_header($base)/*{{{*/
	{
		$this->tpl =& $this->_forum_header($base);
	}/*}}}*/

	//form post new topic
	function sub_forum_postnew($base)/*{{{*/
	{
		if ($this->_check_login($base) == FALSE) htmldie("<meta http-equiv='refresh' content='0; url=login.php?type={$this->Q['type']}'>");
		$tpl =& $base->_get_tpl("forum_reply_form.html");
		$tpl->assign(array(
				"PURL"          => "dopost.php",
				"PTYPE"         => "Kirim Topik Baru",
				"JUDUL"         => $reply,
				"ISI"           => $this->parseMsg($rs->fields['content']),
				"RE"            => "",
				"MID"           => "",
				"TYPE"          => $this->Q['type'],
				"RID"           => "",
				"ID"            => ""));
		$this->tpl = $tpl;

	}/*}}}*/

	//form register new user
	function sub_fregister($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("forum_register_form.html");
		$tpl->assign("VTYPE",$this->Q['type'],"literal");

		$this->tpl = $tpl;
	}/*}}}*/

	//act registration
	function sub_act_registration($base)/*{{{*/
	{
		if (($this->P['user'] == "") || ($this->P['email'] == "") || ($this->P['pass'] == ""))
			htmldie("required data not found");

		$sql = "SELECT * FROM {$base->kcfg['table']['forum_users']} WHERE username='{$this->P['user']}'";
		$rs = $base->dbquery($sql);

		if ($rs->fields['username'] != "")
			htmldie("<center>Username has been taken already</center>");

		$sql = "INSERT INTO {$base->kcfg['table']['forum_users']} (username,password,email) VALUES ('{$this->P['user']}','{$this->P['pass']}','{$this->P['email']}')";
		$base->dbquery($sql);

		$this->P['Kirim'] = "yes";
		$this->sub_actlogin($base);
	}/*}}}*/

/*----------[ADMIN]---------------*/

  function sub_menu_admin($base)
  {
    $tpl = $base->_get_tpl("menu_admin.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
    $this->_register_admin_link($tpl, "forum", array(
        "list_category_admin" => "List Category",
        "add_category_admin" => "Add Category",
        "list_user_admin" => "List User"
        ));
		$strselect = $this->_generate_forum_select($base);
		$this->_register_admin_special_menu($tpl, "forum",$strselect);
    $this->tpl = $tpl;
    //return $tpl;
  }


  /** list forum;s category */
  function sub_list_category_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doview("view_category",FALSE,"mod=forum&sub=edit_admin_category");
  }/*}}}*/

	/** edit forum category */
  function sub_edit_admin_category($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doedit("edit_category",FALSE);
  }/*}}}*/

	/** act edit user */
  function sub_act_edit_category($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_dosave("saveedit_category",FALSE);
  }/*}}}*/

	/** add forum's category */
  function sub_add_category_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doplus("plus_category",FALSE);

  }/*}}}*/

  function sub_act_add_category($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doadd_("add_save_category",FALSE);
  }/*}}}*/

  function sub_delete_admin_category($base)/*{{{*/
  {
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete Forum's Category Confirmation",
          "MODN"        => "forum",
          "ACT"         => "act_del_admin_category",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete category <br>and *all* related children ?"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=type value={$this->Q['no']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

  /** act delete forum category */
  function sub_act_del_admin_category($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['forum_cat']} WHERE type='{$this->P['type']}'";
    $rs = $base->dbquery($sql);
    if ($rs->fields['type'] == "") $base->htmldie("No data");
    if (isset($this->P['confirm']))
    {
      $sql = "SELECT * FROM {$base->kcfg['table']['forum_idx']} WHERE type='{$rs->fields['type']}'";
      $rp = $base->dbquery($sql);
			while (!$rp->EOF)
			{
      	$sql = "DELETE FROM {$base->kcfg['table']['tab_forum']} WHERE rootid='{$rp->fields['msgid']}'";
	      $base->dbquery($sql);
				$rp->moveNext();
			}
      $sql = "DELETE FROM {$base->kcfg['table']['forum_cat']} WHERE type='{$rs->fields['type']}'";
      $base->dbquery($sql);
      $sql = "DELETE FROM {$base->kcfg['table']['forum_idx']} WHERE type='{$rs->fields['type']}'";
      $base->dbquery($sql);
      $this->tpl->assign("ONE","Delete succeed!","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
  }/*}}}*/
	
	/** List forum users */
  function sub_list_user_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doview("view",FALSE,"mod=forum&sub=edit_user_admin");
  }/*}}}*/

	/** edit forum user */
  function sub_edit_user_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_doedit("edit",FALSE);
  }/*}}}*/

	/** act edit user */
  function sub_act_edit_user($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
    $this->tpl = $x->_dosave("saveedit",FALSE);
  }/*}}}*/

	/** delete user */
  function sub_delete_user_admin($base)/*{{{*/
  {
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete Forum User Confirmation",
          "MODN"        => "forum",
          "ACT"         => "act_del_user_admin",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete forum's user ?"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=id value={$this->Q['no']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

  //act delete
  function sub_act_del_user_admin($base)/*{{{*/
  {
    $str = "";
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['forum_users']} WHERE id='{$this->P['id']}'";
    $rs = $base->dbquery($sql);
    if ($rs->fields['id'] == "") $base->htmldie("No data");
    if (isset($this->P['confirm']))
    {
      $sql = "DELETE FROM {$base->kcfg['table']['forum_users']} WHERE id='{$rs->fields['id']}'";
      $base->dbquery($sql);
      $this->tpl->assign("ONE","Delete succeed! $str","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
  }/*}}}*/

	/** list root forum for specified category */
	function sub_list_admin_forum($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
		if (isset($this->P['ftype'])) $xadd = array("ftype"=>$this->P['ftype']);
		else $xadd = array("ftype"=>$this->Q['ftype']);
    $this->tpl = $x->_doview("view_forum_root",FALSE,"mod=forum&sub=list_admin_child_forum", $xadd);
		
  }/*}}}*/
	
	/** delete child forum */
  function sub_delete_admin_child_forum($base)/*{{{*/
  {
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete Forum's Confirmation",
          "MODN"        => "forum",
          "ACT"         => "act_del_root_forum",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete this subject <br>and *all* related children ?"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=msgid value={$this->Q['no']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

  /** act delete forum */
  function sub_act_del_root_forum($base)/*{{{*/
  {
    $str = "";
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['tab_forum']} WHERE msgid='{$this->P['msgid']}'";
    $rs = $base->dbquery($sql,"act_del_root_forum: ($sql)");
    if ($rs->fields['msgid'] == "")
		{
      $this->tpl->assign("ONE","Delete canceled, no sufficient data","literal");
			return;
		}
    if (isset($this->P['confirm']))
    {
      $sql = "DELETE FROM {$base->kcfg['table']['tab_forum']} WHERE msgid='{$rs->fields['msgid']}' OR rootid='{$rs->fields['msgid']}'";
      $base->dbquery($sql,"act_del_root_forum: ($sql)");
      $sql = "DELETE FROM {$base->kcfg['table']['forum_idx']} WHERE msgid='{$rs->fields['msgid']}'";
      $base->dbquery($sql,"act_del_root_forum: ($sql)");
      $this->tpl->assign("ONE","Delete succeed! $str","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
  }/*}}}*/

	/** child forum list */
	function sub_list_admin_child_forum($base)/*{{{*/
	{
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/forum/forum.xml.php");
		$x->pnlink = FALSE;
    $this->tpl = $x->_doview("view_forum_child",FALSE,"mod=forum&sub=list_admin_child_forum");
    //$this->tpl = $x->_doview("view_forum_child",FALSE,"mod=forum",array("msgid"=>$this->P['msgid']));
		
  }/*}}}*/

/*---------[PRIVATE]-------------*/

	//insert message
	function _insert_message($base, $mid, $rid, $lid)/*{{{*/
	{
			$sql = "SELECT MAX(msgid) AS msgid FROM {$base->kcfg['table']['tab_forum']}";
			$rs = $base->dbquery($sql, "Actreply: error");
			$maxnum = $rs->fields['msgid'] + 1;
			$sql = "INSERT INTO {$base->kcfg['table']['tab_forum']} (msgid, title, date, memid, content, replyid, rootid, levelid) VALUES ('$maxnum','{$this->P['title']}','".date("Y-m-d H:i:s")."','{$_SESSION['karet_id']}','{$this->P['content']}','{$this->P['mid']}','{$this->P['rid']}','{$this->p['lid']}')";
			$base->db->BeginTrans();
			$rs = $base->db->Execute($sql);
			if ($rs == TRUE)
			{
				$sql = "UPDATE {$base->kcfg['table']['forum_idx']} SET totreply=totreply+1, date='".date("Y-m-d H:i:s")."', lastmsgid='$maxnum' WHERE msgid='{$this->P['rid']}'";
				$rs2 = $base->db->Execute($sql);
				if ($rs2 ==TRUE) $base->db->CommitTrans();
				else $base->db->RollbackTrans();
			}
			else htmldie("No data to insert");
			
			echo "<meta http-equiv='refresh' content='0; url=main.php?type={$this->P['type']}'>";
			exit;
	}/*}}}*/
	
	//view header / login status
	function _forum_header($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("forum_header.html");

		$sql = "SELECT cat,type FROM {$base->kcfg['table']['forum_cat']} WHERE type='{$this->Q['type']}'";
		$kat = $base->dbgetOne($sql, "_forum_header error: ");

		if ($kat == "")
		{
			$sql = "SELECT type,cat FROM {$base->kcfg['table']['forum_cat']}";
			$rs = $base->dbquery($sql, "sub_fkategori error: ");
			if ($rs->fields['type'] == "") htmldie ("_forum_header: Forum Category is Empty");
			$kat = $rs->fields['cat'];
			$this->Q['type'] = $rs->fields['type'];
		}

		$tpl->assign("KAT",htmlentities($kat),"literal");

		if ($this->_check_login($base) == FALSE)
			$tpd = $base->_get_tpl("forum_login_menu_not_authorized.html");
		else
		{
			$tpd = $base->_get_tpl("forum_login_menu_authorized.html");
			$tpd->assign(array("TYPE" => htmlentities($this->Q['type'])));
		}

		$tpl->assign("login", $tpd,"template");

		return $tpl;
	}/*}}}*/

	//view select category form
	function _select_category($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("forum_select_category.html");
		$tpl->defineDynamicBlock(array("klist"));

		$sql = "SELECT cat,type FROM {$base->kcfg['table']['forum_cat']}";
		$rs = $base->dbquery($sql);
		if ($rs->fields['type'] == "") $base->_clear_key($tpl,"ISIO","dynamic","klist");
		else
		{
			while (!$rs->EOF)
			{
				$tpl->assignDynamic("klist","ISIO",
						"<option value=main.php?type={$rs->fields['type']} target=_blank>".htmlentities($rs->fields['cat'])."\n","literal");
				$tpl->parseConcatDynamic("klist");
				$rs->moveNext();
			}
		}
		return $tpl;
	}/*}}}*/

	//display forum's replies
  function _forum_display(&$tpl,$type,&$col,$msgid, $msgreplyfromid, $rootmsgid, $totalmsg, $pathke, $totalMsgLevel, $msgLevel, $title, $id, $date, $rid, $curid,$tiped = "one",&$DispArr="",&$bnum=0)/*{{{*/
  {
		 //color
		 $brsDsp =& $col;
     $totalMsgInThisStage = 0;
     for ($count=2; $count<=$totalmsg; $count++)
     {
       if ($msgreplyfromid[$count] == $rootmsgid)
       {
         $totalMsgInThisStage +=1;
       }
     }
     $totalMsgLevel[$pathke] = $totalMsgInThisStage;
     $msgLevel[$pathke] = 0;
     for ($count=2; $count<=$totalmsg; $count++)
     {
       if ($msgreplyfromid[$count] == $rootmsgid)
       {
				  $bnum++;
          $msgLevel[$pathke] += 1;
          //print("<tr valign=middle><td bgcolor=\"$brsDsp\">");
          //print("<table cellspacing=0 cellpadding=0 border=0 bgcolor=\"$brsDsp\"><tr><td>");
					$tpl->assignDynamic("reply","BGCOL",$brsDsp,"literal");

					$img = "";
          for ($count2=1; $count2<=$pathke; $count2++)
          {
              if ($count2 != $pathke)
              {
                if ($msgLevel[$count2] == $totalMsgLevel[$count2])
                {
                  //print("<img src=\"images/5.gif\" height=21 width=11 border=0>");
                  $img .= "<img src=\"images/5.gif\" height=21 width=11 border=0>";
                } 
								else
                {
                  //print("<img src=\"images/2.gif\" height=21 width=11 border=0>");
                  $img .= "<img src=\"images/2.gif\" height=21 width=11 border=0>";
                }
              } 
							else
              {
                if ($msgLevel[$count2] == $totalMsgLevel[$count2])
                {
                  //print("<img src=\"images/1.gif\" height=21 width=11 border=0>");
                  $img .= "<img src=\"images/1.gif\" height=21 width=11 border=0>";
                } 
								else
                {
                  //print("<img src=\"images/3.gif\" height=21 width=11 border=0>");
                  $img .= "<img src=\"images/3.gif\" height=21 width=11 border=0>";
                }
              }

          } //end for


          $findChild = false;$i=2;
          while (($i<=$totalmsg) && ($findChild == false))
          {
            if ($msgreplyfromid[$i] == $msgid[$count])
            {
              $findChild = true;
            }
            $i++;
          }
          if ($findChild == true)
          {
            //print("<img src=\"images/6.gif\"  height=21 width=11 border=0>");
            $img .= "<img src=\"images/6.gif\"  height=21 width=11 border=0>";
          } 
					else
          {
            //print("<img src=\"images/4.gif\"  height=21 width=11 border=0>");
            $img .= "<img src=\"images/4.gif\"  height=21 width=11 border=0>";
          }
					
					$tpl->assignDynamic("reply","IMG",$img, "literal");

          //print("</td><td><font face=\"Lucida, Helvetica,arial\" size=\"2\" color=#666666>");
          if ($msgid[$count] == $curid)
          {
						$tpl->assignDynamic("reply","RJUDUL",$title[$count],"literal");
            //print($title[$count]);
          } else
          {
            //print("<a href=\"display.php?msgid=$msgid[$count]&rid=$rid&type=$type\" class=\"green-isi\" title=\"".$title[$count]."\">");
            //print($title[$count]);
            //print("</a>");
						$lnk = "";
						if ($tiped == "one") //from display.php
	            $lnk .= "<a href=\"display.php?msgid=$msgid[$count]&rid=$rid&type=$type\" class=\"green-isi\" title=\"".$title[$count]."\">";
						else
	            $lnk .= "<a href=\"#$msgid[$count]\" class=\"green-isi\" title=\"".$title[$count]."\">";
            //$lnk .= "<a href=\"display.php?msgid=$msgid[$count]&rid=$rid&type=$type\" class=\"green-isi\" title=\"".$title[$count]."\">";
            $lnk .= $title[$count];
            $lnk .= "</a>";
						if (($tiped == "one") && ($msgid[$count] == $this->Q['msgid'])) $lnk = $title[$count];
						$tpl->assignDynamic("reply","RJUDUL",$lnk,"literal");
          }
          //print("</font></td></tr></table></td>");
          //print("<td bgcolor=\"$brsDsp\"><font face=\"Lucida, Helvetica, arial\" size=\"2\" color=#666666>");
          //print("&nbsp;&nbsp;$id[$count]");
          $tpl->assignDynamic("reply","ROLEH",$id[$count],"literal");
          //print("</font></td>");
          //print("<td bgcolor=\"$brsDsp\"><font face=\"Lucida, Helvetica, arial\" size=\"2\" color=#666666>");
          //  print("&nbsp;&nbsp;$date[$count]");
					$tpl->assignDynamic("reply","RTANGGAL",$date[$count],"literal");
          //print("</font></td>");
          //print("</tr>");
					
					$DispArr[$bnum] = $msgid[$count];
					
          if ($brsDsp == "#D8E3E1")
          {
            $brsDsp = "#F1F5F4";
          } else
          {
            $brsDsp = "#D8E3E1";
          } //end if
					$tpl->parseConcatDynamic("reply");
          $this->_forum_display($tpl,$type,$brsDsp,$msgid, $msgreplyfromid, $msgid[$count], $totalmsg, $pathke +1, $totalMsgLevel, $msgLevel, $title, $id, $date, $rid, $curid,$tiped,$DispArr,$bnum);
       } //end if
     } //end for
  } //end function/*}}}*/

	//parse message contents
  function parseMsg($Message)/*{{{*/
  {
    $Message = stripslashes($Message);
    $Message = htmlspecialchars($Message);
    $Message = nl2br($Message);
    $Message = str_replace("[quote]","<blockquote><font size=1>quote:</font><hr>",$Message);
    $Message = str_replace("[/quote]","<hr></blockquote>",$Message);
    $Message = str_replace("</blockquote>\r","</blockquote>",$Message);
    $UBBs[1] = "[b]"; $HTMLs[1] = "<b>";
    $UBBs[2] = "[/b]"; $HTMLs[2] = "</b>";
    $UBBs[3] = "[i]"; $HTMLs[3] = "<i>";
    $UBBs[4] = "[/i]"; $HTMLs[4] = "</i>";
    $UBBs[5] = "[u]"; $HTMLs[5] = "<u>";
    $UBBs[6] = "[/u]"; $HTMLs[6] = "</u>";
    // $UBBs[7] = "[img]"; $HTMLs[7] = "<img border=0 src=\"";
    // $UBBs[8] = "[/img]"; $HTMLs[8] = "\">";
    for ($i=1; $i<=count($UBBs); $i++)
    $Message = str_replace($UBBs[$i],$HTMLs[$i],$Message);
    $Message = eregi_replace("[^http://](www\.(([A-Za-z0-9~&=;\?_./\-])*)([a-zA-Z0-9/]))", "=http://\\1",$Message);
    $Message = eregi_replace("(\[url=)([A-Za-z0-9@_~&=;\?:./\-]+[A-Za-z0-9/])(\])", "<a href=\"\\2\" target=_blank>",$Message);
    $Message = eregi_replace("(\[/url\])", "</a>",$Message);

    return $Message;
  }/*}}}*/

	//for detail.php
  function searchMsgId($msid, $cari, $jmlmsid)/*{{{*/
  {
    $ketemu = false;
    $i = 1;
    while (($i<=$jmlmsid) && ($ketemu == false))
    {
      if ($msid[$i] == $cari)
      {
        $ketemu = true;
      } else
      {
        $i++;
      }
    }
    return $i;
  }/*}}}*/

	//all messages view
	function _view_all_messages($base,&$tpl,$DispArr,$lid,$msid,$title,$id,$date,$conn,$numlevel)/*{{{*/
	{
		$tpd = $base->_get_tpl("forum_detail_reply.html");
		$tpd->defineDynamicBlock(array("dreply"));
		$DispArr[1] = $msid[1];
		
		for ($i=1; $i<=count($DispArr); $i++)
		{
			$tindex = $this->searchMsgId($msid, $DispArr[$i], count($msid));
			$img = "";
			if ($i > 1)
			{
				$img = "<img src=\"images/blank01.gif\" border=\"0\" width=\"". (($lid[$tindex] - 1) * 25) . "\" height=\"1\">";
			}

			if ($lid[$tindex] < 10)
			{
				$ahref = "<a href=\"reply.php?msgid=$msid[$tindex]&type={$this->Q['type']}\" class='green-isi'>Reply Pesan ini</a>";
			}
			else
			{
				$ahref = "<font face=\"Lucida , Helvetica, Arial \" size=\"2\"> Pesan ini sudah tingkat ke $numlevel shg tidak dapat direply lagi.. buat topik baru,atau anda bisa reply pesan yang diatasnya. </font>";
			}

			$tpd->assignDynamic("dreply", array(
						"IMGR"     => $img,
						"JUDULR"   => $title[$tindex],
						"RID"      => $msid[$tindex],
						"OLEHR"    => $id[$tindex],
						"TANGGALR" => $date[$tindex],
						"AHREFR"   => $ahref,
						"ISIR"     => $this->parseMsg($conn[$tindex])));
			$tpd->parseConcatDynamic("dreply");

		}

		$tpl->assign("forum_detail_reply",$tpd,"template");
	}/*}}}*/

	//check user login, return TRUE if user is already logged in
	function _check_login(&$base)/*{{{*/
	{
		global $_SESSION;
		if ($_SESSION['karet_id'])
		{
			$sql = "select * from {$base->kcfg['table']['forum_users']} where username='{$_SESSION['karet_id']}'";
			$rs = $base->dbquery($sql, "Actlogin: error");
			if (($rs->fields['username'] != "") && ($_SESSION['user_id'] == md5($rs->fields['username'].$rs->fields['password'])))
			{
				return TRUE;
			}
		}
		@session_destroy();
		return FALSE;
	}/*}}}*/

	//check post data
	function _check_postdata($base)/*{{{*/
	{
		if (($this->P['type'] == "") && ($this->P['title'] == "")) htmldie("_check_postdata: required data missing");
		$sql = "SELECT * FROM {$base->kcfg['table']['forum_cat']} WHERE type='{$this->P['type']}'";
		$rs = $base->dbquery($sql);
		if ($rs->fields['type'] == "") htmldie("_check_postdata: forum type not found");
	}/*}}}*/

	//update total hits
	function _update_hits($base)/*{{{*/
	{
		if ($this->Q['msgid'] != $this->Q['rid']) return;
		$sql = "UPDATE {$base->kcfg['table']['forum_idx']} SET views = views+1 WHERE msgid='{$this->Q['msgid']}'";
		$base->dbquery($sql);
	}/*}}}*/

  function _add_form_field($base,&$tpl,$dname,$param,$value1,$value2)/*{{{*/
  {
    $tp = $base->_get_tpl("autoweb_td_edit.html");
    $tp->assign(array(
          "TBDY_Q"  => $value1,
          "TBDY_A"  => $value2));
    $tpl->assignDynamic($dname,$param,$tp,"template");
    $tpl->parseConcatDynamic($dname);
  }/*}}}*/

	function _generate_forum_select($base)/*{{{*/
	{
		global $PHP_SELF;
		$str = "
			<form method=post action=$PHP_SELF?adm=admin&mod=forum&sub=list_admin_forum enctype=multipart/form-data>List Forum:<br>
			";
		$sql = "SELECT cat,type FROM {$base->kcfg['table']['forum_cat']}";
		$rs = $base->dbquery($sql);
		$str .= $rs->getMenu2("ftype",$rs->fields['cat'],false);
		$str .= "
			<input type=submit value=GO>
			</form>";
		return $str;
	}/*}}}*/
}
?>
