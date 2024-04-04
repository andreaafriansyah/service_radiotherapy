<?php
/*
---------------------------------------------
Author : Luki R <luki@karet.org>
Version: 1.1 , Mon May 13 23:06:40 JAVT 2002
Desc.  : Base class for all other classes
License: LGPL
---------------------------------------------
*/

define("BASE_LOADED",TRUE);

class Base
{
	var $kcfg; //all config params
	var $db;   //db connection
  var $db2;

	//fungsi ini harus dijalankan pertama kali
	function init($kcfg,$tplname="")/*{{{*/
	{
    global $_SESSION;
		if (!defined("KCFG_LOADED")) htmldie("init: config must loaded at startup");
		if (!defined("KCFG_TPLDIR")) htmldie("init: config must loaded at startup");
    if (!is_array($kcfg)) htmldie("init: config params not loaded");

		if ($tplname == "") $tplname = $kcfg['template'];
		else $kcfg['template'] = $tplname;

		//static define
		define ("KCFG_TPL", KCFG_TPLDIR . "$tplname/");
		define("KCFG_TPLURL", $kcfg['url'] ."templates/$tplname/");
		define("KCFG_TPLIMG", $kcfg['url'] ."templates/$tplname/images/");

		//db connection
    $this->db = &ADONewConnection($kcfg['dbtype']);
    if ($kcfg['dbport']=='')
    {
      $this->db->Connect($kcfg['dbhost'], $kcfg['dbuser'], $kcfg['dbpass'], $kcfg['dbname']);
    }
    else //special port ...
    {
      $this->db->Connect('host='.$kcfg['dbhost'].' port='.$kcfg['dbport'].' dbname='.$kcfg['dbname'].' user='.$kcfg['dbuser'].' password='.$kcfg['dbpass']);
    }

    if($kcfg['is_mirroring']=='yes')
    {
      $this->db2 = &ADONewConnection($kcfg['dbtype']);
      if ($kcfg['dbport']=='')
      {
        $this->db2->Connect($kcfg['dbhost2'], $kcfg['dbuser2'], $kcfg['dbpass2'], $kcfg['dbname2']);
      }
      else //special port ...
      {
        $this->db2->Connect('host='.$kcfg['dbhost2'].' port='.$kcfg['dbport2'].' dbname='.$kcfg['dbname2'].' user='.$kcfg['dbuser2'].' password='.$kcfg['dbpass2']);
      }
    }

    //=========SET DATESTYLE
    $this->db->Execute("set datestyle='iso, dmy'");

    //====SET TIMEOUT QUERY in miliseconds
    $timeout = intval($kcfg['statement_timeout']);
    $this->db->Execute("set statement_timeout=$timeout");


    //language
    $lang = "";
      $f = KCFG_LANGDIR . basename(strtolower($_SESSION['language'])) . ".inc.php";
    if ($_SESSION['language'] != '')
    {
      if (file_exists($f))
      {
        require_once($f);
      }
      //$kcfg['lang'] = $lang;
      if (is_array($lang))
      foreach ($lang as $kl=>$vl)
      {
        $kcfg['lang'][strtoupper($kl)] = $vl;
      }
      $lang = null;
    }

		//save config
    $this->kcfg = $kcfg;
    $GLOBALS['base'] =& $this;
		unset($kcfg);
	}/*}}}*/

	//mempermudah include file yang berisi class dan otomatis akan
	//meng include parent class beserta sql include nya
	function LoadClass($classname)/*{{{*/
	{
		if (!defined("KCFG_CLASSDIR")) htmldie("LoadClass: config must loaded at startup");

		$classname = ereg_replace("[/,\\\]","",strtolower($classname));

		//load parent class if $classname extends another
		$jj = KCFG_CLASSDIR;
		$hh = explode(".", $classname);
    $l = count($hh);
    $clname = $hh[$l-1];
		for ($i=0; $i < $l; $i++)
		{
			$jj .= $hh[$i] . "/";
			$ff  = $jj . $hh[$i] . ".inc.php";
			$gg  = $jj . "sql.inc.php";
      //new V5
			$ii  = $jj . $hh[$i] . ".api.inc.php";
			if (file_exists($gg)) require_once($gg);
			if (file_exists($ii)) require_once($ii);
			if (file_exists($ff)) require_once($ff);
			else htmldie("LoadClass: failed load class {$hh[$i]} : {$classname}");
		}
    return $clname;
	}/*}}}*/

	function htmldie($msg)/*{{{*/
	{
		//bisa di tambah dengan fungsi lain, log misalnya.
		die($msg);
	}/*}}}*/

	//return isi file hasil upload
	function ReadFile($filename)/*{{{*/
	{
		if (!$this->_is_uploaded_file($filename)) htmldie("ReadFile: upload error, not an uploaded file ?");
		$fp = @fopen($filename,"rb") or htmldie("ReadFile: file $filename tidak bisa dibuka");
		$str = fread($fp,filesize($filename));
		@fclose($fp);
		return $str;
	}/*}}}*/

	//wrapper query ke db
  function dbquery($sql,&$errmsg="sql error")/*{{{*/
  {
    $rs = $this->db->Execute($sql);
    if (($rs == FALSE) && ($sql != ''))
		{
			if ($this->kcfg['debug_level'] == 1) $errmsg .= " : " . $this->db->errormsg();
      elseif ($this->kcfg['debug_level'] == 2) $errmsg .= " : " . $this->db->errormsg() . " SQL: $sql";

      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }
      
      if ($this->S['userdata']->pid == 1) {
  		  $this->htmldie($errmsg);   
      }else{
        // die('ERROR 403 : Forbidden Access.');
          $this->htmldie($errmsg);
      }
		}
    return $rs;
  }/*}}}*/

  function dbquery2($sql,$errmsg="sql error")/*{{{*/
  {
    $rs = $this->db2->Execute($sql);
    if (($rs == FALSE) && ($sql != ''))
                {
                        if ($this->kcfg['debug_level'] == 1) $errmsg .= " : " . $this->db2->errormsg();
      elseif ($this->kcfg['debug_level'] == 2) $errmsg .= " : " . $this->db2->errormsg() . " SQL: $sql";

      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

                $this->htmldie($errmsg);
                }
    return $rs;
  }/*}}}*/


	//wrapper query ke db untuk prevnext
  function dbpagequery($sql,$maxrow,$curr_page,$errmsg="sql error")/*{{{*/
  {
    $rs = $this->db->PageExecute($sql,$maxrow,$curr_page);
    if ($rs == FALSE)
		{
			if ($this->kcfg['debug_level'] == 1) $errmsg .= " : " . $this->db->errormsg();
      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

			$this->htmldie($errmsg);
		}
    return $rs;
  }/*}}}*/

	//wrapper query ke db
  function dbSelectLimit($sql,$numrows=-1,$offset=-1,$errmsg="sql error")/*{{{*/
  {
    $rs = $this->db->SelectLimit($sql,$numrows,$offset);
    if ($rs == FALSE)
		{
			if ($this->kcfg['debug_level'] == 1) $errmsg .= " : $sql : " . $this->db->errormsg();
      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

			$this->htmldie($errmsg);
		}
    return $rs;
  }/*}}}*/

  function dbSelectLimit2($sql,$numrows=-1,$offset=-1,$errmsg="sql error")/*{{{*/
  {
    $rs = $this->db2->SelectLimit($sql,$numrows,$offset);
    if ($rs == FALSE)
                {
                        if ($this->kcfg['debug_level'] == 1) $errmsg .= " : $sql : " . $this->db2->errormsg();
      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

                        $this->htmldie($errmsg);
                }
    return $rs;
  }/*}}}*/


	//wrapper query ke db
	function dbgetOne($sql,$errmsg="sql get one error")/*{{{*/
	{
		$this->dbsetMode(ADODB_FETCH_NUM);
		$rs = $this->dbquery($sql,$errmsg);
    if ($rs == FALSE)
		{
			if ($this->kcfg['debug_level'] == 1) $errmsg .= " : " . $this->db->errormsg();
      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

			$this->htmldie($errmsg);
		}
		$re = $rs->fields[0];
		$this->dbsetMode(ADODB_FETCH_ARRAY);
		return $re;
	}/*}}}*/

  function dbgetOne2($sql,$errmsg="sql get one error")/*{{{*/
  {
    $this->dbsetMode(ADODB_FETCH_NUM);
    $rs = $this->dbquery2($sql,$errmsg);
    if ($rs == FALSE)
    {
      if ($this->kcfg['debug_level'] == 1) $errmsg .= " : " . $this->db2->errormsg();
      if ($this->kcfg['soft_error'] == true)
      {
        return $rs;
      }

      $this->htmldie($errmsg);
    }
    $re = $rs->fields[0];
    $this->dbsetMode(ADODB_FETCH_ARRAY);
    return $re;
  }/*}}}*/


	function dbsetMode($dbmode)/*{{{*/
	{
		global $ADODB_FETCH_MODE;
		$ADODB_FETCH_MODE = $dbmode;
    //$base->db->SetFetchMode($dbmode);
	}/*}}}*/

  //eksekusi array of sql berikut commit/rollback trans, bila ret='' maka ok
  function array_trans_execute($sqls,$is_debug=false)/*{{{*/
  {
    $ret = '';
	if($is_debug)$this->db->debug = true;
    $ok = true;
    $this->db->BeginTrans();
    if (is_array($sqls)) foreach ($sqls as $k=>$v)
    {
      $ok = $this->db->Execute($v);
      if (!$ok)
      {
        $ret = ' ' . $this->db->ErrorMsg();
        if ($this->kcfg['debug_level'] != 0) $ret .= ' SQL:'.$v;
        break;
      }
    }
    
    if($is_debug)
    {
        $this->db->RollbackTrans();
        die("DEBUG");
    }
    
    if ($ok && $is_debug==false) $this->db->CommitTrans();
    else $this->db->RollbackTrans();

	if($is_debug)
	{
		$ret = "DEBUG is on, transaction will be discarded";
	}
    return $ret;
  }/*}}}*/

  //eksekusi array of sql tanpa trans, bila $ret='' maka ok
  function array_execute($sqls)/*{{{*/
  {
    $ret = '';
    $ok = true;
    if (is_array($sqls)) foreach ($sqls as $k=>$v)
    {
      $ok = $this->db->Execute($v);
      if (!$ok)
      {
        $ret = 'array_execute() ERROR. ' . $this->db->ErrorMsg();
        if ($this->kcfg['debug_level'] != 0) $ret .= ' SQL:'.$v;
        break;
      }
    }

    return $ret;
  }/*}}}*/

  /**
  * get inserted id on table just after last insert operation
  * @param fldname field with auto increment / serial type
  */
  function get_insert_id($dbconn,$tblname,$fldname,$seqname='')/*{{{*/
  {
    //todo: for other rdbms ...
    if (!eregi ('postgres',$dbconn->databaseType))
    {
      @$dbconn->rollbackTrans();
      die("Base: get_insert_id() only support postgres RDBMS, current is ".$dbconn->databaseType);
    }

    if (eregi ('postgres',$dbconn->databaseType))
    {
      if ($seqname == '') //auto increment
      {
        //default pgsql seq. name
        //todo if table+fldname is too long for seqname ?
        $seqname = $tblname.'_'.$fldname.'_seq';
      }
      $sql = "SELECT currval('$seqname')";
      return $dbconn->getOne($sql);
    }
      @$dbconn->rollbackTrans();
      die("Base: get_insert_id() only support postgres RDBMS");
  }/*}}}*/

  
	//get module URL, param is module's name
	function get_module_URL($modname)/*{{{*/
	{
		$modulename = strtolower($modname);
		return $this->kcfg['url'] ."modules/$modulename/";
	}/*}}}*/

	//get url dir. relative to file called
	function get_url_dir()/*{{{*/
	{
		global $PHP_SELF;
		return ereg_replace(strrchr($PHP_SELF,"/") . "\$", "", $PHP_SELF) . "/";
	}/*}}}*/

	/** get template contain one message */
	function getMessagePage($msg)/*{{{*/
	{
		$tpl = $this->_get_tpl('one_var.html');
		$tpl->assign('ONE',$msg);
		return $tpl;
	}/*}}}*/

  function get_message_page($msg)
  {
    return $this->getMessagePage($msg);
  }
  
  function getlang($msg)
  {
    if ($this->kcfg['lang'][strtoupper($msg)] == '') return $msg;
    else return $this->kcfg['lang'][strtoupper($msg)];
  }

	/** get & check file type hasil upload
		* @param $varname nama variabel file di form input
		* @param $arrtypes array daru type file yg diperbolehkan
		* @return array dari file hasil upload
	*/
	function get_uploaded_files($varname,$arrtypes,$base64=false, $return_filename_only=false)/*{{{*/
	{
		global $_FILES;
		$img = array();

		if ($_FILES[$varname]['tmp_name'] == '') return $img;
		
		$imgtypes = '';
		for ($i=0; $i < count($arrtypes); $i++)
		{
			if ($i > 0)	$imgtypes .= "|";
			
			$imgtypes .= "\.{$arrtypes[$i]}\$";
		}
		
		if (is_array($_FILES[$varname]['tmp_name']))
		{
	    for ($i=0; $i < count($_FILES[$varname]['tmp_name']);$i++)
  	  {
	      if (!eregi($imgtypes,$_FILES[$varname]['name'][$i]))
  	    {
    	    htmldie("Please use file type: $imgtypes");
      	}

        $img[$i]['tmp_name'] = $_FILES[$varname]['tmp_name'][$i];
    	  $img[$i]['name'] = $_FILES[$varname]['name'][$i];

        if ($return_filename_only===false)
        {
          $filecontent = Base::ReadFile($_FILES[$varname]['tmp_name'][$i]);
          if ($base64)
            $img[$i]['content'] = @base64_encode($filecontent);
          else
            $img[$i]['content'] = $filecontent;
        }
	    }
		}
		else //not an array
		{
	      if (!eregi($imgtypes,$_FILES[$varname]['name']))
  	    {
    	    htmldie("Please use file type: $imgtypes");
      	}

    	  $img[0]['name'] = $_FILES[$varname]['name'];
        $img[0]['tmp_name'] = $_FILES[$varname]['tmp_name'];


        if ($return_filename_only===false)
        {
  				$filecontent = Base::ReadFile($_FILES[$varname]['tmp_name']);
				
	  			if ($base64)
		  			$img[0]['content'] = @base64_encode($filecontent);
			  	else
				  	$img[0]['content'] = $filecontent;
        }
		}
	
  	return $img;
	}/*}}}*/
	
	/*----[ PRIVATE FUNCTIONS ]----*/

  //used to empty unassigned key used by loudtemplate
  function _clearkey(&$tpl,$var="",$tipe="static",$dynblock="",$arrval="-")/*{{{*/
  {
    if (is_array($var))
    {
      foreach ($var as $key=>$val)
        $this->_cleartipe($tpl,$val,$tipe,$dynblock,$arrval);
    }
    else
    {
      $this->_cleartipe($tpl,$var,$tipe,$dynblock,$arrval);
    }
    if (($tipe == "dynamic") && ($dynblock != ""))
      $tpl->parseConcatDynamic($dynblock);
  }
  function _cleartipe(&$tpl,$key,$tipe="static",$dynblock="",$arrval)
  {
		if (!is_object($tpl))
		{
			return;
		}
    if ($tipe == "static")
      $tpl->assign($key, $arrval, "literal");
    else
      $tpl->assignDynamic($dynblock,array($key=> $arrval));
  }/*}}}*/

	// Userland test for uploaded file
	function _is_uploaded_file($filename) /*{{{*/
	{
		if (!$tmp_file = get_cfg_var('upload_tmp_dir')) 
		{
			$tmp_file = dirname(tempnam('', ''));
		}
		$tmp_file .= '/' . basename($filename);
		/* User might have trailing slash in php.ini... */
		return (ereg_replace('/+', '/', $tmp_file) == $filename);
	}/*}}}*/

  //page next-prev shortcuts
  function _get_currpage($arr)/*{{{*/
  {
		if (!is_array($arr))
		{
			parse_str($arr, $tmp);
			$arr = $tmp;
		}
    if (isset($arr[next_page]))
      $curr_page = $arr[next_page];
    if (empty($arr[curr_page])) $curr_page = 1; ## at first page
    if ($curr_page < 1) $curr_page = 1;
    return $curr_page;
  }/*}}}*/

  //return tpl class
  function _get_tpl($tname)/*{{{*/
  {
    $f = KCFG_TPL . $tname;
    if (!file_exists($f) || !is_file($f)) htmldie("_get_tpl: tpl page '$tname' not found");

    //$t = new TemplateObject($f);
    $t = new TeraTemplate($f);
    
    //update cv 19-11-14
    //luki 2014: global getlang()
    $txt = $t->template();
    $ada = preg_match_all('/{{(.*)}}/',$txt,$arr);
    if ($ada > 0)
    {
      $replaces = array();
      foreach ($arr[1] as $k=>$v)
      {
        $replaces[$k] = $this->getlang($v);
      }
      $t->setTemplate(str_replace($arr[0], $replaces,$txt),'literal');
    }
    unset($replaces);unset($arr);unset($txt);

    return $t;
  }/*}}}*/


	/** return string to refresh page */
	function get_refresh_page($url)/*{{{*/
	{
		return "<meta http-equiv='refresh' content='0; url=$url'>";
	}/*}}}*/

 ################## date formatter ####################
function _tstamp2text ($tgl,$tipe="short")/*{{{*/
        {
        if ($tgl == "") return " ";
        $tahun=substr($tgl,0,4);
        $bulan=substr($tgl,4,2);
        $hari=substr($tgl,6,2);
        $m[0]=substr($tgl,8,2);
        $m[1]=substr($tgl,10,2);
        $m[2]=substr($tgl,12,2);
        if ($tipe == "long")
                return date("d M Y",$this->_date2unix("$tahun-$bulan-$hari")) . " . $m[0]:$m[1]:$m[2]";
        elseif ($tipe == "vshort")
                return date( "M Y", $this->_date2unix("$tahun-$bulan"));
        else
                return date("d M Y",$this->_date2unix("$tahun-$bulan-$hari"));

        }/*}}}*/

        function _date2unix($tgl)/*{{{*/
        {
                $tmu = explode("-",$tgl);
                if (count($tmu) < 3) die("_date2unix: wrong date");
                return mktime(0,0,0,$tmu[1],$tmu[2],$tmu[0]);
        }/*}}}*/

  /* ===== currency rate pada tgl tertentu ===== */
  function getCurrency($date, $gcid)/*{{{*/
  {
    // return -1 kalo ga ada, return id gcrid kalo ada
    if ($gcid==0) return 0; // kalo rupiah balikin lagi 0;

    if (eregi("([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})", $date, $regs)) 
      $mydate = $regs[1]."-".$regs[2]."-".$regs[3];
    elseif (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $date, $regs)) 
      $mydate = $regs[3]."-".$regs[2]."-".$regs[1];
    else
      return -1;

    $sql  = "SELECT gcrid FROM gl_curr_rate WHERE gcid={$gcid} AND '{$mydate}' BETWEEN DATE(from_date) AND DATE(until_date)";
    $rs   = $this->dbQuery($sql);

    if ($rs->EOF) return -1;
    return $rs->fields['gcrid'];
  }/*}}}*/
  
  function money2string($num, $lang) /* {{{ */
  {
  	#$num = round($num,-2);
  	if($lang == 'en')
	{
  		loadclass('numbers2words');
		$n2w = new numbers2words;
		$hasil = $n2w->toWords($num);
	}
	else // default bhs indonesia
	{
		loadclass('nominal');
		$n2w = new nominal;
		$hasil = $n2w->money2string($num);
	}

  if ($num == 1)
    $hasil = 'SATU';

	return strtoupper($hasil);	
  } /* }}} */

	function money2stringuc($num, $lang) /* {{{ */
  {
    #$num = round($num,-2);
    if($lang == 'en')
  {
      loadclass('numbers2words');
    $n2w = new numbers2words;
    $hasil = $n2w->toWords($num);
  }
  else // default bhs indonesia
  {
    loadclass('nominal');
    $n2w = new nominal;
    $hasil = $n2w->money2string($num);
  }

  if ($num == 1)
    $hasil = 'SATU';

  return ucwords($hasil);
  } /* }}} */
  
}

/*====[ shortcuts ]====*/
function LoadClass($classname) { return Base::LoadClass($classname); }
function htmldie($msg)         { return Base::htmldie($msg); }


?>
