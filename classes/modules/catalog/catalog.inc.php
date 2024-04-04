<?php
/*
==================================================================================
Name   : Catalog Class
Purpose: Handle any activity related to catalog module
Author : Luki R. <luki@karet.org>
Version: 2002-07-01
==================================================================================
*/

LoadClass("dateparse");
LoadClass("treemenu");

class Catalog extends Modules
{
	var $tpl;

	function Catalog(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Catalog: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block("menu");

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Catalog: no submenu function");

		return $this;
	}/*}}}*/

	//get menuing layout
	function sub_menu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("menu_katalog.html");
		$tpl->defineDynamicBlock(array("db_link_katalog"));

		//for parent
		$tplp = $base->_get_tpl("menu_katalog_parent.html");
		//for child
		$tplc = $base->_get_tpl("menu_katalog_child.html");

		//select parent category
		$sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE parent_id='0' ORDER BY kid";
		$rs = $base->dbquery($sql,"Catalog sub_menu: sql error ");

		while (!$rs->EOF)
		{
			if ($rs->fields['parent_id'] == "0") //parent
			{
				$tplp->assign(array(
					"AHREF_MENU_KATALOG" => "href='list.php?mode=katalog&type={$rs->fields['kid']}'",
					"LINK_MENU_KATALOG"  => "{$rs->fields['kname']}"));
				$tpl->assignDynamic("db_link_katalog", "menu_content", $tplp, "template");
			}
			else //child
			{
				$tplc->assign(array(
					"AHREF_MENU_KATALOG_CHILD" => "list.php?mode=katalog&type={$rs->fields['kid']}",
					"LINK_MENU_KATALOG_CHILD"  => "{$rs->fields['kname']}"));
				$tpl->assignDynamic("db_link_katalog", "menu_content", $tplc, "template");
			}
			$tpl->parseConcatDynamic("db_link_katalog");

			//get child of this category
			$this->_get_menu_child($base,$rs->fields['kid'], $tpl, $tplc);

			$rs->MoveNext();
		}

		$this->tpl =& $tpl;
	}/*}}}*/

	//select list to show
	function sub_get_catalog(&$base)/*{{{*/
	{
		global $QUERY_STRING, $_POST;

		if (!isset($_POST['mode']))
		{
			parse_str($QUERY_STRING, $arr);
		}
		else
		{
			$arr = $_POST;
		}

		switch ($arr['mode'])
		{
			case "katalog":
				return $this->list_catalog($base, $arr['type'], $arr['page']);
			case "search":
				return $this->search_doc($base, $arr, $arr['page']);
			case "snews":
				return $this->search_doc($base, $arr, $arr['page']);
			default:
				return $this->list_catalog($base, $arr['type'], $arr['page']);
		}
	}/*}}}*/

	//list catalog per categori
	function list_catalog($base, $ctype=1, $page=1)/*{{{*/
	{
		$tpl = $base->_get_tpl("list.html");
		$tpl->defineDynamicBlock(array("list","numpage"));

		$d = new dateparse;

		//catalog type ID
		if (strlen($ctype) < 2) $tipe = "0" . $ctype;
		else $tipe = $ctype;

		$sql = "SELECT kname FROM {$base->kcfg['table']['catalog']} WHERE kid='$ctype'";
		$rs  = $base->dbquery($sql, "list_catalog: error ");
		$tpl->assign("TITLE", $rs->fields['kname'], "literal");

		//katagori format like 1:2:22
		//each 'katagori' fields content will be mapped to artikel_katalog to get categories
		$sql = "SELECT no,id,judul,author,email,last,deskripsi,katagori,hits,b.kid FROM {$base->kcfg['table']['article']} a, {$base->kcfg['table']['article_catalog']} b WHERE a.no=b.aid AND b.kid='$ctype' AND level='0' AND jenis='artikel' ORDER BY no DESC";
		$rs = $base->dbquery($sql, "list_catalog: error ");
		$numrow = $rs->recordCount();

		if ($rs->fields['no'] == "")
		{
			$base->_clearkey($tpl, array("ID","JUDUL","TANGGAL","EMAIL","OLEH","ISI","NUMKOMENTAR","NUMHITS"),"dynamic","list","");
		}

		//get current page
		$max_page = $numrow < $base->kcfg['list_result_maxnum'] ? 1 : intval($numrow / $base->kcfg['list_result_maxnum'])+1;
		if (!$page || $page < 0) $page = 1;
		$pawal = (($page - 1) * $base->kcfg['list_result_maxnum']) + 1;
		$pakhir = ($pawal + $base->kcfg['list_result_maxnum']) - 1;

		$found = 0;
		$i = 0;
		while (!$rs->EOF)
		{
			$i++;
			if ($i > $pakhir) break;
			if ($i >= $pawal)
			{
				$found = 1;
				//get num. of posted comment
				$sql = "SELECT COUNT(msgid) AS numcom FROM {$base->kcfg['table']['comment']} WHERE rootid='{$rs->fields['id']}'";
				$numcom  = $base->dbgetOne($sql, "list_catalog: error ");

				$tpl->assignDynamic("list", array(
							"ID"         => $rs->fields['no'],
							"JUDUL"      => $rs->fields['judul'],
							"TANGGAL"    => $d->isodate2string($rs->fields['last']),
							"EMAIL"      => $rs->fields['email'],
							"OLEH"       => $rs->fields['author'],
							"ISI"        => $rs->fields['deskripsi'],
							"NUMKOMENTAR"=> $numcom,
							"NUMHITS"    => $rs->fields['hits']));

				$tpl->parseConcatDynamic("list");
			}
			$rs->MoveNext();
		}

		if ($found == 0)
		{
			$base->_clearkey($tpl, array("ID","JUDUL","TANGGAL","EMAIL","OLEH","ISI","NUMKOMENTAR","NUMHITS"),"dynamic","list","");
		}
		//generate prev
		if (($max_page >1) && ($page > 1))
		{
			$prev = $page-1;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$prev&mode=katalog&type=$ctype",
				"PAGENUM" => "&lt;&lt;prev"));
			$tpl->parseConcatDynamic("numpage");
		}

		//generate page number
		for ($j = 1; $j <= $max_page; $j++)
		{
			if ($j == $page) $pn = "<b><font color=black>$j</font></b>";
			else $pn = $j;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$j&mode=katalog&type=$ctype",
				"PAGENUM" => $pn));
			$tpl->parseConcatDynamic("numpage");
		}
		
		//generate next link
		if ($page < $max_page)
		{
			$next = $page + 1;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$next&mode=katalog&type=$ctype",
				"PAGENUM" => " next>>"));
			$tpl->parseConcatDynamic("numpage");
		}
		$this->tpl = $tpl;
	}/*}}}*/

	//search article / news (WEEK)
	function search_doc(&$base, $arr, $page=1)/*{{{*/
	{
		$tpl = $base->_get_tpl("list.html");
		$tpl->defineDynamicBlock(array("list","numpage"));

		$arr['type'] =  preg_replace('(\W)', " ",$arr['type']);
		$ctype =  $arr['type'];

		$d = new dateparse;

		if ($this->P['mode'] == "snews") //search news
		{
			$tpl->assign("TITLE", "Arsip Berita ", "literal");
			$sql = $this->_do_sql_news($base);
		}
		else
		{
			$tpl->assign("TITLE", "Search Result ", "literal");
			$sql = $this->_do_sql_article($base,$ctype,$arr);
		}

		$rs = $base->dbquery($sql, "search_doc: error");
		$numrow = $rs->recordCount();


		//get current page
		$max_page = $numrow < $base->kcfg['list_result_maxnum'] ? 1 : intval($numrow / $base->kcfg['list_result_maxnum'])+1;
		if (!$page || $page < 0) $page = 1;
		$pawal = (($page - 1) * $base->kcfg['list_result_maxnum']) + 1;
		$pakhir = ($pawal + $base->kcfg['list_result_maxnum']) - 1;
		$i = 0;
		
		$found = 0;
		//if ($rs->fields['no'] == "")
		//{
			//$base->_clearkey($tpl, array("ID","JUDUL","TANGGAL","EMAIL","OLEH","ISI","NUMKOMENTAR","NUMHITS"),"dynamic","list","");
		//}
		//else
		while (!$rs->EOF)
		{
			$i++;
			if ($i > $pakhir) break;
			if ($i >= $pawal)
			{
				$found = 1;
				//get num. of posted comment
				$sql = "SELECT COUNT(msgid) AS numcom FROM {$base->kcfg['table']['comment']} WHERE rootid='{$rs->fields['id']}'";
				$numcom  = $base->dbgetOne($sql, "search_article: error ");

				$tpl->assignDynamic("list", array(
							"ID"         => $rs->fields['no'],
							"JUDUL"      => $rs->fields['judul'],
							"TANGGAL"    => $d->isodate2string($rs->fields['last']),
							"EMAIL"      => $rs->fields['email'],
							"OLEH"       => $rs->fields['author'],
							"ISI"        => $rs->fields['deskripsi'],
							"NUMKOMENTAR"=> $numcom,
							"NUMHITS"    => $rs->fields['hits']));

				$tpl->parseConcatDynamic("list");
			}
			$rs->MoveNext();
		}
		
		if ($found == 0)
		{
			$base->_clearkey($tpl, array("ID","JUDUL","TANGGAL","EMAIL","OLEH","ISI","NUMKOMENTAR","NUMHITS"),"dynamic","list","");
		}

		$to_search=rawurlencode($arr['type']);
		$by_what=rawurlencode($arr['by_what']);
		//generate prev
		if (($max_page >1) && ($page > 1))
		{
			$prev = $page - 1;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$prev&mode=search&type=$to_search&by_what=$by_what",
				"PAGENUM" => "&lt;&lt;prev"));
			$tpl->parseConcatDynamic("numpage");
		}

		//generate page number
		for ($j = 1; $j <= $max_page; $j++)
		{
			if ($j == $page) $pn = "<b><font color=black>$j</font></b>";
			else $pn = $j;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$j&mode=search&type=$to_search&by_what=$by_what",
				"PAGENUM" => $pn));
			$tpl->parseConcatDynamic("numpage");
		}
		
		//generate next link
		if ($page < $max_page)
		{
			$next = $page + 1;
			$tpl->assignDynamic("numpage", array(
				"PHREF"   => "list.php?page=$next&mode=search&type=$to_search&by_what=$by_what",
				"PAGENUM" => " next>>"));
			$tpl->parseConcatDynamic("numpage");
		}
		$this->tpl = $tpl;
	}/*}}}*/

/*----------[ADMIN]---------------*/

  function sub_menu_admin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("menu_admin.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
    $this->_register_admin_link($tpl, "catalog", array(
        "list_admin" => "List Catalog"
        ));
    $this->tpl = $tpl;
    //return $tpl;
  }/*}}}*/

  //function must be registered
  function sub_list_admin($base)/*{{{*/
  {
		global $PHP_SELF;
		$this->tpl = $base->_get_tpl("one_var.html");
		$str = array();
		$str[0] = array(1,"Category","","",0,"[add new child]","$PHP_SELF?mod=catalog&sub=add_admin&kid=0");
		$level = 1;
		$this->_generate_child_catalog($base,$str,$level,0);
		$level++;
		//print_r($str);exit;
		$this->tpl->assign("ONE","<b>Catalog Lists</b><br>","literal");
		$this->tpl->parseConcat("ONE");
		$this->tpl->assign("ONE",TreeGenerateMenu($level,$str,"$PHP_SELF?mod=catalog&sub=list_admin","","x",$this->Q['x']),"literal");
		$this->tpl->parseConcat("ONE");
  }/*}}}*/

	/** edit form */
  function sub_edit_admin($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/catalog/catalog.xml.php");
    $this->tpl = $x->_doedit("edit",FALSE);

  }/*}}}*/

	/** act edit */
  function sub_act_edit($base)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . "modules/catalog/catalog.xml.php");
    $this->tpl = $x->_dosave("saveedit",FALSE);
  }/*}}}*/

	/** add */
  function sub_add_admin($base)/*{{{*/
  {
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));

    $tpe->assign(array(
          "PAGETITLE"   => "Add new Catalog",
          "MODN"        => "catalog",
          "ACT"         => "act_add_admin",
          "SCMD"        => "",
          "THDR"        => "Add Catalog"));
		if (!isset($this->Q['kid'])) htmldie("No parent ID");
		$pkat="";
		if ($this->Q['kid'] != 0)
		{
			$sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE kid='{$this->Q['kid']}'";
			$rs = $base->dbQuery($sql);
			$pkat = $rs->fields['kname'];
			if ($pkat == "") htmldie("No parent with that ID");
		}
		
    $this->_add_form_field($base,$tpe,"tr1","td","Parent Catalog: ","$pkat");
    $this->_add_form_field($base,$tpe,"tr1","td","Name: ","<input type=text name=kname><input type=hidden name=kid value='{$this->Q['kid']}'>");
    $this->tpl = $tpe;
  }/*}}}*/

	/** act add */
  function sub_act_add_admin($base)/*{{{*/
  {
		if (!isset($this->P['kid'])) htmldie("No parent ID");
		if ($this->P['kid'] != 0)
		{
			$sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE kid='{$this->P['kid']}'";
			$rs = $base->dbQuery($sql);
			$pkat = $rs->fields['kname'];
			if ($pkat == "") htmldie("No parent with that ID");
		}

    $sql = "INSERT INTO {$base->kcfg['table']['catalog']} (kname,parent_id) VALUES ('{$this->P['kname']}','{$this->P['kid']}')";
    $base->dbquery($sql);
    $this->tpl = $base->_get_tpl("one_var.html");
    $this->tpl->assign("ONE","Catalog Added","literal");
  }/*}}}*/

  /** delete confirmation */
  function sub_delete_admin($base)/*{{{*/
  {
		$aid = $this->_check_delete_artikel($base,$this->Q['kid']);
		if ($aid == 0) //save to delete
		{
			$msg = "";
		}
		{
			$msg = "<br><b>Warning ! there are other documents that will be deleted</b><br>".
						 "because those documents does not have any other catalog linked";
		}
    $tpe = $base->_get_tpl("autoweb_edit.html");
    $td = $base->_get_tpl("autoweb_td_edit.html");
    $tpe->defineDynamicBlock(array("tr1"));
    $tpe->assign(array(
          "PAGETITLE"   => "Delete Catalog Confirmation",
          "MODN"        => "catalog",
          "ACT"         => "act_del_admin",
          "SCMD"        => "",
          "THDR"        => "Are you sure to delete catalog ? $msg"));
    $this->_add_form_field($base,$tpe,"tr1","td","Option: <input type=hidden name=kid value={$this->Q['kid']}>","<input type=checkbox name=confirm>Set this to delete");
    $this->tpl = $tpe;
  }/*}}}*/

  /** act delete */
  function sub_act_del_admin($base)/*{{{*/
  {
    $str = "";
    $this->tpl = $base->_get_tpl("one_var.html");
    $sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE kid='{$this->P['kid']}'";
    $rs = $base->dbquery($sql);
    if ($rs->fields['kid'] == "") $base->htmldie("No data");
    if (isset($this->P['confirm']))
    {
      $sql = "DELETE FROM {$base->kcfg['table']['catalog']} WHERE kid='{$rs->fields['kid']}'";
      $base->dbquery($sql);
      $sql = "DELETE FROM {$base->kcfg['table']['article_catalog']} WHERE kid='{$rs->fields['kid']}'";
      $base->dbquery($sql);
      $this->tpl->assign("ONE","Delete succeed! $str","literal");
    }
    else
    {
      $this->tpl->assign("ONE","Delete canceled.","literal");
    }
  }/*}}}*/
	
/*---------------[PRIVATE]------------------*/

	/** generate child lists */
	function _generate_child_catalog($base,&$var,&$level,$parentid=0)/*{{{*/
	{
		global $PHP_SELF;
		$sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE parent_id='$parentid'";
		$rs = $base->dbquery($sql);
		if (!is_array($var)) $var = array();

		if ($rs->fields['kid'] != "") $level++;
		while (!$rs->EOF)
		{
			$var[]=array($level,$rs->fields['kname'],"$PHP_SELF?mod=catalog&sub=edit_admin&kid={$rs->fields['kid']}","","0","( [delete]","$PHP_SELF?mod=catalog&sub=delete_admin&kid={$rs->fields['kid']}","[add new child] )","$PHP_SELF?mod=catalog&sub=add_admin&kid={$rs->fields['kid']}");
			$olevel = $level;
			$this->_generate_child_catalog($base,$var,$level,$rs->fields['kid']);
			$level = $olevel;
			$rs->MoveNext();
		}
	}/*}}}*/
	
	function _get_menu_child($base, $pid, &$tpl, &$tplc)/*{{{*/
	{
		$sql = "SELECT * FROM {$base->kcfg['table']['catalog']} WHERE parent_id='$pid'";
		$rs = $base->dbquery($sql, "_get_menu_child: error ");

		while (!$rs->EOF)
		{
			$tplc->assign(array(
				"AHREF_MENU_KATALOG_CHILD" => "list.php?mode=katalog&type={$rs->fields['kid']}",
				"LINK_MENU_KATALOG_CHILD"  => "{$rs->fields['kname']}"));
			$tpl->assignDynamic("db_link_katalog", "menu_content", $tplc, "template");

			$tpl->parseConcatDynamic("db_link_katalog");
			$rs->MoveNext();
		}
	}/*}}}*/

	//return sql query for article
	function _do_sql_article(&$base, &$ctype, &$arr)/*{{{*/
	{
		if ($arr['by_what'] == 0) //by deskripsi
		{
			$kondisi="deskripsi";
			$txtcari="";
			$kesatu=0;
			$nom=0;
			$cobaspasi=explode(" ",$ctype);
			for ($z=0; $z<count($cobaspasi); $z++)
			{
				if ($cobaspasi[$z] == "") unset($cobaspasi[$z]);
			}
			
			if (is_array($cobaspasi)) // support buat search dua atau lebih kata
			{
				$banyak_str=count($cobaspasi);
				foreach ($cobaspasi as $k=>$v)
				{
					if ($v == "") continue;
					if ($kesatu==0)
					{
						$txtcari="SELECT * FROM {$base->kcfg['table']['article']} WHERE ( (deskripsi REGEXP '$v' OR judul REGEXP '$v') ";
					}
					else
					{
						$txtcari=$txtcari."AND (deskripsi REGEXP '$v' OR judul REGEXP '$v') ";
					}

					$kesatu++;
				}
				if ($txtcari == "") //bogus
					$txtcari = "SELECT * FROM {$base->kcfg['table']['article']} WHERE ((1=2)";
				$sql = $txtcari.") AND level='0' AND jenis='artikel' ORDER BY no DESC";
			}
			else
			{
				$sql = "SELECT * FROM {$base->kcfg['table']['article']} WHERE ($kondisi REGEXP '{$arr['type']}' OR judul REGEXP '{$arr['type']}') AND level='0' AND jenis='artikel' ORDER BY no DESC";
			}
		}
		else //by author
		{
			if ($arr['type'] == "") $arr['type'] ="@@";
			$kondisi="author";
			$sql = "SELECT * FROM {$base->kcfg['table']['article']} WHERE $kondisi REGEXP '{$arr['type']}' AND level='0' AND jenis='artikel' ORDER BY no DESC";
		}
		return $sql;
	}/*}}}*/

	//return sql query for news
	function _do_sql_news(&$base)/*{{{*/
	{
		if (($this->P['cariweek'] != "") && ($this->P['cariweek'] < 4) && ($this->P['cariweek'] >= 0))//week news search
		{
			$arrdate = dateparse::start_end_wdate($this->P['cariweek'] * -1);
			return "SELECT * FROM {$base->kcfg['table']['article']} WHERE level='0' AND jenis='berita' AND last>= '$arrdate[0]' AND last <= '$arrdate[1]' ORDER BY no DESC";

		}
		else
		{
			return "SELECT * FROM {$base->kcfg['table']['article']} WHERE level='0' AND jenis='berita' ORDER BY last DESC";
		}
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

	/** check if artikel related to this catalog does not have other catalog
		* so we may have to delete that artikel.
		* @return artikel id if artikel found, 0 otherwise
	*/
	function _check_delete_artikel($base,$kid)/*{{{*/
	{
		$sql = "SELECT * FROM {$base->kcfg['table']['article_catalog']} WHERE kid='$kid'";
		$rs = $base->dbQuery($sql);
		if ($rs->fields['aid'] == "") return 0; //it's save to delete catalog
		$aid = $rs->fields['aid'];
		$sql = "SELECT * FROM {$base->kcfg['table']['article_catalog']} WHERE aid='{$rs->fields['aid']}' AND kid != '{$rs->fields['kid']}'";
		$rs = $base->dbQuery($sql);
		if ($rs->fields['aid'] != "") return 0; //it's save to delete catalog
		else return $aid;
	}/*}}}*/

}
?>
