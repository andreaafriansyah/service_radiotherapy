<?
/*
Class Modules
*/

class Modules
{
	var $Q = array(); //query string
	var $P = array(); //_REQUEST
	var $S = array(); //HTTP_SESION_VARS
	var $BLOCKS = array(); //blocks of layout registered
  	var $no_format_money = false;//bila true maka tdk akan ada format money
	
	var $_tipe_admit = array(
		'0' => 'Rawat Inap',
		'1' => 'Rawat Jalan',
		'2' => 'UGD',
		'3' => 'ODC',
		'4' => 'MCU'
	);

	var $_bphid_paket = array(
    // Kamar Bayi
    '7.1'  => 'Biaya Kamar (Bayi)',

		// pecahan operasi
		'10.0' 	=> 'Biaya Operasi (Operator)',
		'10.1' 	=> 'Biaya Operasi (Operator Asisten)',
		'10.2' 	=> 'Biaya Operasi (Resusitasi)',
		'10.3' 	=> 'Biaya Operasi (Asisten Instrumen)',
		'10.4' 	=> 'Biaya Operasi (Paramedis)',
		'11.0'	=> 'Biaya Operasi (Anastesi)',
		'11.1'	=> 'Biaya Operasi (Anastesi Asisten)',
		'12.0'	=> 'Biaya Operasi (Alat)',
		// pecahan persalinan
		'14.0'	=> 'Biaya Operator di kamar bersalin',
		'14.1'	=> 'Biaya Anastesi di kamar bersalin',
		'14.2'	=> 'Biaya Pediatrik di kamar bersalin',
		'14.3'	=> 'Biaya Kamar bersalin',
		'14.4'	=> 'Biaya Kamar Observasi'
	);
	
	var $_bphid_paket_ok = array(
		// pecahan operasi
		'9' 	=> 'Biaya Operasi (Kamar)',
		'10' 	=> 'Biaya Operasi (Operator)',
		'10.1' 	=> 'Biaya Operasi (Operator Asisten)',
		'10.2' 	=> 'Biaya Operasi (Resusitasi)',
		'10.3' 	=> 'Biaya Operasi (Asisten Instrumen)',
		'10.4' 	=> 'Biaya Operasi (Paramedis)',
		'11'	=> 'Biaya Operasi (Anastesi)',
		'11.1'	=> 'Biaya Operasi (Anastesi Asisten)',
		'12'	=> 'Biaya Operasi (Alat)',
	);

	var $_bphid_paket_vk = array(
		// pecahan persalinan
		'14'	=> 'Biaya Operator di kamar bersalin',
		'14.1'	=> 'Biaya Anastesi di kamar bersalin',
		'14.2'	=> 'Biaya Pediatrik di kamar bersalin',
		'14.3'	=> 'Biaya Kamar bersalin',
		'14.4'	=> 'Biaya Kamar Observasi'
	);

	//B: new_config_file
  //List confname yg masuk ke file
  var $_list_config_file = array('user_bpjs','pass_bpjs','link_bpjs','user_key_bpjs','user_jkn_bpjs', 'pass_jkn_bpjs', 'link_jkn_bpjs', 'user_key_jkn', 'ifirm_bpjs', 'kiosk_user', 'is_use_jkn_mobile', 'pengiriman_taskid_jkn', 'pengiriman_taskid_non_jkn'); // new_config_file
  var $_configfilename = ".configfile";
	var $_configfiledir = "config/";
	//E: new_config_file

	var $use_db_mirror; // use_db_mirror

	//constructor
	function Modules()/*{{{*/
	{
		//global $QUERY_STRING, $_REQUEST,$_REQUEST, $_SESSION;
		$this->Q = $_GET;
		//filter query string
		foreach($this->Q as $k=>$v)
    {
      if (!is_array($this->Q[$k]))
      {
        $this->Q[$k] = htmlentities($this->Q[$k]);
      }
      else
      {
        $this->Q[$k] = $this->Q[$k];
        /*
        $t = array();
        foreach ($this->Q[$k] as $k=>$v)
        {
          $t[$k] = htmlentities($v);
        }
        */
      }
    }
		$this->P = $_POST;
		$this->S =& $_SESSION;

    global $kcfg;
    if (!isset($kcfg['audit_trail_enabled']) || $kcfg['audit_trail_enabled']) {
      if (!class_exists('Audit_Trail_Writer')) {
        $_audit_trail_class_file = defined('KCFG_BASEDIR')
          ? rtrim(KCFG_BASEDIR, '/\\') . '/classes/audit/audit_trail.inc.php'
          : __DIR__ . '/../audit/audit_trail.inc.php';
        if (file_exists($_audit_trail_class_file)) @require_once($_audit_trail_class_file);
      }
      if (class_exists('Audit_Trail_Writer')) {
        Audit_Trail_Writer::record(get_class($this), $this->Q, $this->P, isset($_SESSION['userdata']) ? $_SESSION['userdata'] : null);
      }
    }

    //hack::about ...
    if ($this->get_var('mod') == 'about')
    {
      echo "<h1><font color=blue>teraMedik v3.1 inside!</font></h1>This application's sources is using teramedik framework <br><b>Copyrighted by: PT. Terakorp Indonesia<b><br>Mail: information@terakorp.com <br>Web: http://www.terakorp.com";
      exit;
    }
	}/*}}}*/

	/**
		* register link to admin page
		* url links will be displayed in menu
	*/
	function _register_admin_link(&$tpl, $modname, $val=array(),$dynblock="db_link")/*{{{*/
	{
		foreach ($val as $k=>$v)
		{
			$tpl->assignDynamic($dynblock,array(
				"SPECIAL"      => "",
       	"AHREF_MENU"   => "?mod=admin&submod=$modname&sub=$k",
	       "LINK_MENU"   => $v));
  	  $tpl->parseConcatDynamic("db_link");
		}
	}/*}}}*/

	/**
		* same as _register_admin_link, but
		* using special format (form. table etc)
	*/
	function _register_admin_special_menu(&$tpl, $modname, $val,$dynblock="db_link")/*{{{*/
	{
			$tpl->assignDynamic($dynblock,array(
				"SPECIAL"      => "$val",
       	"AHREF_MENU"   => "",
	       "LINK_MENU"   => ""));
  	  $tpl->parseConcatDynamic("db_link");
	}/*}}}*/

  //init autoweb, return autoweb object, xmlfile = xml location starting from rootdir
  function _init_autoweb($base,$xmlfile)/*{{{*/
  {
    LoadClass("base.autoweb");
    $x = new Autoweb;
    $x->init($base->kcfg);
    $x->getxml(KCFG_CLASSDIR . $xmlfile);
		return $x;
  }/*}}}*/

  /** text to show this module name */
  function sub_view_module_name($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_name.html');
    $tpl->Assign(array(
        'ONE'  => $this->modname,
        'SID'  => MYSID
    ));
    //$tpl = $base->_get_tpl('one_var.html');
    //$tpl->Assign('ONE','');
    $this->tpl = $tpl;
  }/*}}}*/

	/** register blockname for layout */
	function register_block($arr)/*{{{*/
	{
		if (is_array($arr))
		{
			foreach ($arr as $k=>$v)
				$this->BLOCKS[] = $v;
		}
		else
			$this->BLOCKS[] = $arr;
	}/*}}}*/

	/** dummy function to avoid auto exec :P */
	function sub__dummy()
	{
	}

	//dummy function to show menu in admin page
  function sub_menu_admin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("admin_menu.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
    $this->_register_admin_link($tpl, "dummy", array(
        "dummy" => "Dummy"
        ));
    $this->tpl = $tpl;
    //return $tpl;
  }/*}}}*/

  //CREATE TOP MENU TEXT FROM ARRAY

  function set_topmenu ($menus,$tpl)/*{{{*/
  {
    global $base;

    $username = $_SESSION['userdata']->pid ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid) : '';
    $tpl->assign('username', $username);

    $mod = $this->get_var('mod');
    $cmd = $this->get_var('cmd');
    //PAU: hack untuk autogen pages
    $realmod = $this->get_var('realmod');
    $tblname = $this->get_var('tblname');
    $page = $this->get_var('page'); 
    foreach ($menus as $k=>$v)
    {
      $current = false;
      $curmod = false;
      $sub = '';
    
      if (is_array($v[1]))
      {     
        $top = '#';   
        foreach ($v[1] as $kk=>$vv)
        {
          $cek = $vv.'&';

          $str = "mod={$mod}&";
          if ($cmd != '') $str .= "cmd={$cmd}&";
      
          //PAU: hack autogen
          if (($realmod != '') && ($mod == 'autogen'))
          {
            $str = "realmod={$realmod}&tblname={$tblname}&";
            //echo "<!-- ($cek) ($str) -->\n";
            if (stristr($cek,"mod={$mod}&") && stristr($cek,"realmod={$realmod}&") && stristr($cek,"tblname={$tblname}&"))
            {
              $curmod = true;
            }
          }
          else
          {
            if (stristr($cek,$str))
            {
              $curmod = true;
            }
          }
          //begin::for submenu

          if (is_array($vv[1]))
          {
            $haveChild2 = 1;
            $submenu = "<ul>";
            foreach($vv[1] as $kkk=>$vvv)
            {
              if(is_array($vvv[1])) $submenu .= "<li><a href=\"?mod={$mod}&cmd={$cmd}#\">{$kkk} <i class=\"fa fa-chevron-right\" style=\"color: lightgrey; float: right;\"></i></a>"; //Level 3
              else $submenu .= "<li><a href=\"{$vvv}\">{$kkk}</a>";
              //Nambah sampe level 5
              if(is_array($vvv[1])){
                $submenu .= "<ul>";
                foreach ($vvv[1] as $key_v => $value_v) {
                  if(is_array($value_v[1])) $submenu .= "<li><a href=\"?mod={$mod}&cmd={$cmd}#\">{$key_v} <i class=\"fa fa-chevron-right\" style=\"color: lightgrey; float: right;\"></i></a>"; //Level 4
                  else $submenu .= "<li><a href=\"{$value_v}\">{$key_v}</a>";
                  
                  if(is_array($value_v[1])){
                    $submenu .="<ul>";
                    foreach ($value_v[1] as $key_v2 => $value_v2) {
                      $submenu .= "<li><a href=\"{$value_v2}\">{$key_v2}</a></li>";
                    }
                    $submenu .="</ul>";
                  }
                  $submenu .="</li>";
                }
                $submenu .= "</ul>";
              }
              //END Nambah
              $submenu .="</li>";
                  
            }
            $submenu .= "</ul>";
            $vv = "#";
          }else $haveChild2 = 0;
          //end::for submenu
          if ($haveChild2 == 1) $sub .= "\n<li><a href=\"$vv\" $target>$kk <i class=\"fa fa-chevron-right\" style=\"color: lightgrey; float: right;\"></i></a>{$submenu}</li>"; //Level 2
          else {

						$target = ''; // dashboard_koneksi (tambah default)
            $title = $kk; // dashboard_koneksi (tambah default)
            if (stristr($kk, ':target') != '' || stristr($kk, ':onclick') != '') // dashboard_koneksi (tambah onclick)
						{
              //echo 'kk: ' . $kk . ' <==> ' . $vv . ' submenu: ' . $submenu . '<br>';
              $vtmp = explode(':', $kk);
              $kk = $vtmp[0];
              $target = $vtmp[1];
            }

            $sub .= "\n<li><a href=\"$vv\" $target>$kk<i></i></a>{$submenu}</li>";
          }
          $submenu = "";
        }       
      }
      else //cuma 1 menu
      {       
        #if($mod=='detail_pasop') $mod = 'list_pasien_operasi';
        
        $top = $v[1];
        if (stristr($v[1],"mod={$mod}&"))
        {
          $curmod = true;
        }
        //Tambahan RIO..
        if(!$page) $page='identity';
        if(stristr($v[1],"page={$page}&"))
        {
          $current = true;
        }
      }      

      if ($curmod == true) //debug
            $sub .= "\n<!-- {$vv}& mod={$mod}& -->\n";
      if ($sub != '') $sub = "<ul>$sub</ul>";
      $tpl->assignDynamic('lst',array(
        "IMG"   => $v[0],
        "CLS"   => $curmod == true ? "class=\"current\"":"",
        "ISI"   => $sub,
        "CURRENT"   => $current == true ? "class=\"current\"":"",
        "TITLE" => $k,
        "TOP" => $top,
      ));

      $tpl->parseConcatDynamic('lst');
    }
  }/*}}}*/


  function set_topmenu13082020 ($menus,$tpl)/*{{{*/
  {
    global $base;

    $mod = $this->get_var('mod');
    $cmd = $this->get_var('cmd');
    //PAU: hack untuk autogen pages
    $realmod = $this->get_var('realmod');
    $tblname = $this->get_var('tblname');
    $page = $this->get_var('page');	

    $username = $_SESSION['userdata']->pid ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid) : '';
    $tpl->assign('username', $username);

    foreach ($menus as $k=>$v)
    {
      $current = false;
      $curmod = false;
      $sub = '';
	  
      if (is_array($v[1]))
      {	  	
        $top = '#';		
        foreach ($v[1] as $kk=>$vv)
        {
          $cek = $vv.'&';

          $str = "mod={$mod}&";
          if ($cmd != '') $str .= "cmd={$cmd}&";
		  
          //PAU: hack autogen
          if (($realmod != '') && ($mod == 'autogen'))
          {
            $str = "realmod={$realmod}&tblname={$tblname}&";
            //echo "<!-- ($cek) ($str) -->\n";
            if (stristr($cek,"mod={$mod}&") && stristr($cek,"realmod={$realmod}&") && stristr($cek,"tblname={$tblname}&"))
            {
              $curmod = true;
            }
          }
          else
          {
            if (stristr($cek,$str))
            {
              $curmod = true;
            }
          }
          
          //begin::for submenu
          if (is_array($vv[1]))
          {
            $submenu = "<ul>";
            foreach($vv[1] as $kkk=>$vvv)
            {
              $target = '';
              $title = $kkk;
              if (stristr($kkk, ':target') != '')
              {
                $vtmp = explode(':', $kkk);
                $title = $vtmp[0];
                $target = "$vtmp[1]";
              }
                $submenu .= "<li><a href=\"{$vvv}\" $target>{$title}</a></li>";
            }
            $submenu .= "</ul>";
            $vv = "#";
          }
          //end::for submenu
              $target = '';
              $title = $kk;
              if (stristr($kk, ':target') != '')
              {
                $vtmp = explode(':', $kk);
                $title = $vtmp[0];
                $target = "$vtmp[1]";
              }

          $sub .= "\n<li><a href=\"$vv\" $target>{$title}</a>{$submenu}</li>";
          
          $submenu = "";
        }				
      }
      else //cuma 1 menu
      {				
	  		#if($mod=='detail_pasop') $mod = 'list_pasien_operasi';
				
        $top = $v[1];
        if (stristr($v[1],"mod={$mod}&"))
        {
          $curmod = true;
        }
	      //Tambahan RIO..
        if(!$page) $page='identity';
	      if(stristr($v[1],"page={$page}&"))
	      {
	        $current = true;
	      }
      }

      if ($curmod == true) //debug
            $sub .= "\n<!-- {$vv}& mod={$mod}& -->\n";

      if ($sub != '') $sub = "<ul>$sub</ul>";
      $tpl->assignDynamic('lst',array(
        "IMG"   => $v[0],
        "CLS"   => $curmod == true ? "class=\"current\"":"",
        "ISI"   => $sub,
        "CURRENT"   => $current == true ? "class=\"current\"":"",
        "TITLE" => $k,
        "TOP" => $top,
      ));
      $tpl->parseConcatDynamic('lst');
    }
  }/*}}}*/

	/** get user type of current user, null,'anggota','admin',etc. */
	function get_usertype($base)/*{{{*/
	{
    LoadClass('modules.user');
    $user = new User($base,'_dummy');
    $usertype = $user->sub_getusertype($base);
		return $usertype;
	}/*}}}*/

	function get_userdata($base)/*{{{*/
	{
    LoadClass('modules.user');
    $user = new User($base,'_dummy');
    $userdata = $user->sub_getuserdata($base);
		return $userdata;
	}/*}}}*/

	/** error page */
	function error_page($base,$errmsg)/*{{{*/
	{
		$tpl = $base->_get_tpl("one_var.html");
		$tpl->assign("ONE",$errmsg ."<br><br><input type=\"button\" class=\"buttons\" value=\" Back \" onCLick=\"history.go(-1);\">");
		return $tpl;
	}/*}}}*/
	
	function error_message($base,$errno)/*{{{*/
	{
		if($errno == 1)
			$errmsg=$base->getLang('Anda tidak bisa melakukan transaksi,<BR>Bill pasien sudah dibuat atau tagihan sudah dikonfirmasi oleh bagian keuangan <BR><br>Silahkan hubungi bagian keuangan');
		elseif($errno == 2)
			$errmsg=$base->getLang('Anda tidak bisa melakukan pemesanan,<BR>Bill pasien sudah dibuat atau tagihan sudah dikonfirmasi oleh bagian keuangan <BR><br>Silahkan hubungi bagian keuangan');
		elseif($errno == 3)
			$errmsg=$base->getLang('Anda tidak bisa menambahkan pemakaian alat,<BR>Bill pasien sudah dibuat atau tagihan sudah dikonfirmasi oleh bagian keuangan <BR><br>Silahkan hubungi bagian keuangan');
		elseif($errno == 4)
			$errmsg=$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list');
		elseif($errno == 5)
			$errmsg=$base->getLang('Anda tidak bisa menambahkan tindakan,<BR>Bill pasien sudah dibuat atau tagihan sudah dikonfirmasi oleh bagian keuangan <BR><br>Silahkan hubungi bagian keuangan');
		return $errmsg;
	}/*}}}*/	

  function safe_sql ($ret, $vartype, $do_safe_sql_array=false)/*{{{*/
  {
    //default
    if ($vartype=='')
    {
      return $ret;
    }

    //filter txt,int,dec/float
    if ($vartype == 'txt')
    {
      //warning: sederhana aja, mkn cuma bisa untuk postgresql/mysql saja
      if (!ini_get('magic_quotes_gpc')) {
        if (!is_array($ret))
        {
          $ret = pg_escape_string($ret);
        }
        elseif ($do_safe_sql_array == true)
        {
          //safe sql on each array values
          foreach ($ret as $k=>$v)
          {
            $ret[$k] = $this->safe_sql($v, $vartype, $do_safe_sql_array);
          }
        }
      }
      else
      {
        // undo magic quotes for "
        if (!is_array($ret))
        {
          $ret = str_replace('\\"','"',$ret);
        }
        elseif ($do_safe_sql_array == true)
        {
          //safe sql on each array values
          foreach ($ret as $k=>$v)
          {
            $ret[$k] = $this->safe_sql($v, $vartype, $do_safe_sql_array);
          }
        }

      }
    }
    elseif ($vartype == 'int')
    {
        if (!is_array($ret))
        {
          $ret = intval($ret);
        }
        elseif ($do_safe_sql_array == true)
        {
          //safe sql on each array values
          foreach ($ret as $k=>$v)
          {
            $ret[$k] = $this->safe_sql($v, $vartype, $do_safe_sql_array);
          }
        }

    }
    elseif ($vartype == 'float' || $vartype == 'dec')
    {
        if (!is_array($ret))
        {
          $ret = floatval($ret);
        }
        elseif ($do_safe_sql_array == true)
        {
          //safe sql on each array values
          foreach ($ret as $k=>$v)
          {
            $ret[$k] = $this->safe_sql($v, $vartype, $do_safe_sql_array);
          }
        }
    }

    return $ret;

  }/*}}}*/

  function safe_sql_old ($ret, $vartype)/*{{{*/
  {
    //default
		if ($vartype=='')
    {
		  return $ret;
    }

    //filter txt,int,dec/float
    if ($vartype == 'txt')
    {
      //warning: sederhana aja, mkn cuma bisa untuk postgresql/mysql saja
      if (!ini_get('magic_quotes_gpc')) {
          $ret = pg_escape_string($ret);
      }
      else
      {
        // undo magic quotes for "
        $ret = str_replace('\\"','"',$ret);
      }
    }
    elseif ($vartype == 'int')
    {
      $ret = intval($ret);
    }
    elseif ($vartype == 'float' || $vartype == 'dec')
    {
      $ret = floatval($ret);
    }

    return $ret;

  }/*}}}*/

	/** ambil variable dari user, pertama dari GET true POST */
	function get_var($key, $default_value = '', $vartype='')/*{{{*/
	{
		$ret = $this->Q[$key];
		if (($ret=='') && !is_array($ret)) $ret = $this->P[$key];
    //kalau kosong, pake default value
		if (($ret=='') && !is_array($ret))
    {
      $ret = $default_value;
		  return $ret;
    }

    $ret = $this->safe_sql($ret, $vartype);

		return $ret;
	}/*}}}*/

  /** perempuan atau laki2 ? */
  function get_sex($valfromdb, $lang = 'id')/*{{{*/
  {
    if ($lang == 'en')
    {
      $sexes = array(
        'l' => 'Male',
        'p' => 'Female',
        'm' => 'Male',
        'f' => 'Female'
      );
    }
    else
    {
      $sexes = array(
        'l' => 'Laki - Laki',
        'p' => 'Perempuan',
        'm' => 'Laki - Laki',
        'f' => 'Perempuan'
      );
    }

    return $sexes[$valfromdb];
  }/*}}}*/

	
	function get_sex_image($valfromdb)/*{{{*/
	{
    /*$sexes = array(
        'l' => 'male.gif',
        'p' => 'female.gif',
        'm' => 'male.gif',
        'f' => 'female.gif');*/

    $sexes = array(
        'l' => 'person-male.png',
        'p' => 'person-female.png',
        'm' => 'person-male.png',
        'f' => 'person-female.png',
        '' => 'icons8-gender-neutral-user.png'
      );
    return $sexes[$valfromdb];
	}/*}}}*/
	
	 function get_module_title($base,$title)/*{{{*/
  {
		if ($title != "")
		{ 
	    return '<h1>'.$title.'</h1>';
		}
		else
			return '';
  }/*}}}*/

  function reset_medical_record ($mrn) /*{{{*/
  {
    global $base;

    $rm_code = $_SESSION['prefix_rm'];

    if ($rm_code != '0' && $rm_code != '' && isset($rm_code))
      $ret = ltrim($mrn, $rm_code);
    else
      $ret = $mrn;

    $ret = str_replace('-', '', $ret);

    $ret = intval($ret);

		return $ret;
  } /*}}}*//** generate nomer medic

  al record === change THIS !!!!!! */
  function get_medical_record_id($pid)/*{{{*/
  {
  global $base;
  
    if ($pid === null) {
        $ret = 'Unregistered';
    } elseif ($pid == 0) {
        //$ret="<i>OTC</i>"; -- tolong jangan pakai tag2an, soalnya ada beberapa page yang terganggu
        $ret="OTC";
    } else {
      $str = str_pad($pid, 8, "0", STR_PAD_LEFT);
      $ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2) .'-'. substr($str,6,2);
      if (strlen($str) > 8)
      {
        $ret .= substr($str,8); 
      } 
    }
    
  # $rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
  // $rm_code = $_SESSION['prefix_rm'];
  $rm_code = '';

  if($rm_code != '0' && $rm_code != '' && isset($rm_code) )
  {
    $kode_rm = $rm_code;//.'-';
  }
  else
  {
    $kode_rm='';
  }
  
    $ret = $kode_rm.''.$ret; //khusus kedoya
  //$ret= '9000-'.$ret;
    return $ret;
  }/*}}}*/

	/** generate nomer medic
  al record === change THIS !!!!!! */
  function get_medical_record_id_sentra($pid)/*{{{*/
  {
		global $base;
  
    if ($pid === null) {
        $ret = 'Unregistered';
    } elseif ($pid == 0) {
        //$ret="<i>OTC</i>"; -- tolong jangan pakai tag2an, soalnya ada beberapa page yang terganggu
        $ret="OTC";
    } else {
      $str = str_pad($pid, 8, "0", STR_PAD_LEFT);
      $ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2) .'-'. substr($str,6,2);
      if (strlen($str) > 8)
      {
        $ret .= substr($str,8); 
      } 
    }
    
  # $rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
  $rm_code = $_SESSION['prefix_rm'];

  if($rm_code != '0' && $rm_code != '' && isset($rm_code) )
  {
    $kode_rm = $rm_code;//.'-';
  }
  else
  {
    $kode_rm='';
  }
  
    $ret = $kode_rm.''.$ret; //khusus kedoya
  //$ret= '9000-'.$ret;
    return $ret;
  }/*}}}*/
  
  /** generate text ICD-X patient */
  function get_icd_patient($base,$regpid,$is_utama)/*{{{*/
  {
  		if($regpid=='')
			return '';
			
		if($is_utama == 't')	
			$sql_utama = " AND a.is_utama = 't' ";
		elseif($is_utama == 'f')	
			$sql_utama = " AND a.is_utama = 'f' ";
		else
			$sql_utama = '';
			
		
		$sqlicd = "	SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan
					FROM patient_icd a
						 left join icd10 b on (a.icdid=b.icdid)
						 left join icd_diagnosa c on (c.icddid=b.icddid)
					WHERE a.regpid=".$regpid."
							".$sql_utama."
					ORDER BY lower(b.kode), lower(b.nama)	";
		$rsicd = $base->dbquery($sqlicd);
		while(!$rsicd->EOF)
		{
			$diag .= ' - '.$rsicd->fields['nama'];
			$rsicd->movenext();
		}
	
		return $diag;
  }/*}}}*/

	function getContents($str, $startDelimiter, $endDelimiter)
	{
		$contents = array();
		$startDelimiterLength = strlen($startDelimiter);
		$endDelimiterLength = strlen($endDelimiter);
		$startFrom = $contentStart = $contentEnd = 0;

		while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
		$contentStart += $startDelimiterLength;
		$contentEnd = strpos($str, $endDelimiter, $contentStart);
		if (false === $contentEnd) {
			break;
		}
		$contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
		$startFrom = $contentEnd + $endDelimiterLength;
		}
		
		return $contents;
	}  

    /** Function untuk crop image.**/
  #
  function cropImage($nw, $nh, $source, $stype, $dest)/*{{{*/
  {
    $size = getimagesize($source);
    $w = $size[0];
    $h = $size[1];
    switch($stype) {
        case 'gif':
        $simg = imagecreatefromgif($source);
        break;
        case 'jpg':
        $simg = imagecreatefromjpeg($source);
        break;
        case 'png':
        $simg = imagecreatefrompng($source);
        break;
    }

    $dimg = imagecreatetruecolor($nw, $nh);

    $wm = $w/$nw;
    $hm = $h/$nh;

    $h_height = $nh/2;
    $w_height = $nw/2;

    if($w> $h) {

        $adjusted_width = $w / $hm;
        $half_width = $adjusted_width / 2;
        $int_width = $half_width - $w_height;

        imagecopyresampled($dimg,$simg,-$int_width,0,0,0,$adjusted_width,$nh,$w,$h);

    } elseif(($w <$h) || ($w == $h)) {

        $adjusted_height = $h / $wm;
        $half_height = $adjusted_height / 2;
        $int_height = $half_height - $h_height;

        imagecopyresampled($dimg,$simg,0,-$int_height,0,0,$nw,$adjusted_height,$w,$h);

    } else {
        imagecopyresampled($dimg,$simg,0,0,0,0,$nw,$nh,$w,$h);
    }

    imagejpeg($dimg,$dest,100);
   }/*}}}*/

   function _show_person_photo($pid, $regpid, $sex, $photo)
  {
    if($photo=="jpg" || !$photo)
    {
      if($sex=='f')      
        $ret = "photo/female.jpg";      
      else      
        $ret = "photo/male.jpeg";      
    }
    else     
      $ret = "photo/".$pid.".".$photo;    

    return $ret;
  }
  
  /** generate untuk menampilkan photo pasien === change THIS !!!!!! */
  function show_person_photo($pid,$photo="jpg",$width="100",$height="100")/*{{{*/
  {
    if($photo=="jpg" || !$photo){
			$sex = $GLOBALS['base']->dbgetOne("SELECT sex FROM person WHERE pid={$pid}");
			if($sex=='f')
			{
							$ret = "<img src=\"photo/female.jpg\" width={$width} height={$height}>";
			}
			else
			{
							$ret = "<img src=\"photo/male.jpeg\" width={$width} height={$height}>";
			}
    }
    else {
      $ret = "<img src=\"photo/".$pid.".".$photo."\" width={$width} height={$height}>";
    }
    return $ret;
  }/*}}}*/
  
  function show_person_photo_otc($regpid,$photo="jpg",$width="100",$height="100")/*{{{*/
  {
    if($photo=="jpg" || !$photo){
			$sex = $GLOBALS['base']->dbgetOne("SELECT sex_bebas FROM regpatient WHERE regpid={$regpid}");
			if($sex=='f')
			{
							$ret = "<img src=\"photo/female.jpg\" width={$width} height={$height}>";
			}
			else
			{
							$ret = "<img src=\"photo/male.jpeg\" width={$width} height={$height}>";
			}
    }
    else {
      $ret = "<img src=\"photo/".$pid.".".$photo."\" width={$width} height={$height}>";
    }
    return $ret;
  }/*}}}*/
  
  /** generate nomer regis admission === change THIS !!!!!! */
  function get_admit_id($regpid)/*{{{*/
  {
    //echo "TESTAH";print_r($GLOBALS['kcfg']);
  	///*
  	//LoadClass("base.parsexml.mainpage");
	//$x = new MainPage;
	//$x->init(&$kcfg, 'default');
  	$sql = "select no_reg from regpatient where regpid=".$regpid;
  	$new_code = $GLOBALS['base']->dbGetOne($sql);
	//die();
  	return $new_code;
	//*/
    return str_pad($regpid, 6, "0", STR_PAD_LEFT);
    //return $regpid;
  }/*}}}*/
  
  function get_admit_key($key)
  {
  	return str_pad($key, 6, "0", STR_PAD_LEFT);
  }
  
  // by kel
  function get_reg_id($base,$no_reg="")
  {  	  	  	
  	if($no_reg=="") {
		$no_reg="";	
  	} else { 
		$sql = "select regpid from regpatient where no_reg='".$no_reg."'";		
		$no_reg = $base->dbGetOne($sql);		
	}
	
	return $no_reg;
  }

	/** cari tipe pembayaran */
	function get_patient_payment_type($pay_type)/*{{{*/
	{
		switch ($pay_type)
		{
			case '1':
				return 'Asuransi';
			case '2':
				return 'Perusahaan';
			default:
				return 'Bayar Cash';
		}
	}/*}}}*/

	/** cari tipe admitted pasien berdasar regpid
		* @return 0=rawatinap, 1=rawatjalan, 2=ugd, 3=odc, -1=*unknown*
		*/
	function get_admit_type($base,$regpid)/*{{{*/
	{
		#$base->db->debug = true;
		$sql = "SELECT 	is_inpatient,is_icu,current_dept_nr
						,(SELECT dept_code FROM department WHERE did=current_dept_nr) AS dept_code 
				FROM 	regpatient 
				WHERE 	regpid='$regpid'";
		$rs = $base->dbquery($sql);
		
		if ($rs->EOF)
		{
			return -1;
		}
		elseif ($rs->fields['is_inpatient'] == 't')
		{
			return 0;
		}
		elseif ($rs->fields['is_icu'] == 't')
		{
			return 2;
		}
		elseif ($rs->fields['dept_code'] == 'odc')
		{
			return 3;
		}
        elseif ($rs->fields['current_dept_nr'] == 27)
        {
            return 4;
        }
		else
		{
			return 1;
		}
	}/*}}}*/

	function get_admit_type_name($base,$regpid)/*{{{*/
	{
		$tipe = $this->get_admit_type($base,$regpid);
		return $this->_tipe_admit[$tipe];
	}/*}}}*/
	
	function get_admit_type_outpatient($base,$pid)/*{{{*/
	{				
		$tipe = $this->get_admit_outpatient($base,$pid);
		return $this->_tipe_admit[$tipe];
	}/*}}}*/
	
	function get_admit_type_inpatient($base,$pid)/*{{{*/
	{				
		$tipe = $this->get_admit_inpatient($base,$pid);		
		return $this->_tipe_admit[$tipe];
	}/*}}}*/
	
	function get_admit_inpatient($base,$pid)/*{{{*/
	{	//$base->db->debug = true;
		$sql = "SELECT 	is_inpatient,
				is_icu,	
				regpid,			
				current_dept_nr,
				(SELECT dept_code 
				FROM department 
				WHERE did=current_dept_nr) AS dept_code 				
			FROM regpatient 
			WHERE pid='$pid'
			AND is_inpatient = TRUE
			ORDER BY regpid DESC limit 1";
		$rs = $base->dbQuery($sql);
				
		if ($rs->EOF)
		{
			return -1;
		}
		elseif ($rs->fields['is_inpatient'] == 't')
		{
			return 0;
		}
		elseif ($rs->fields['is_icu'] == 't')
		{
			return 2;
		}
		elseif ($rs->fields['dept_code'] == 'odc')
		{
			return 3;
		}
	        elseif ($rs->fields['current_dept_nr'] == 27)
	        {
	            return 4;
	        }
		else
		{
			return 1;
		}
	}/*}}}*/
	
	function get_admit_outpatient($base,$pid)/*{{{*/
	{	
		$sql = "SELECT 	is_inpatient,
				is_icu,	
				regpid,			
				current_dept_nr,
				(SELECT dept_code 
				FROM department 
				WHERE did=current_dept_nr) AS dept_code 
			FROM regpatient 
			WHERE pid='$pid'
			AND is_inpatient = FALSE
			ORDER BY regpid DESC limit 1";
		$rs = $base->dbQuery($sql);
		
		
		if ($rs->EOF)
		{
			return -1;
		}
		elseif ($rs->fields['is_inpatient'] == 't')
		{
			return 0;
		}
		elseif ($rs->fields['is_icu'] == 't')
		{
			return 2;
		}
		elseif ($rs->fields['dept_code'] == 'odc')
		{
			return 3;
		}
	        elseif ($rs->fields['current_dept_nr'] == 27)
	        {
	            return 4;
	        }
		else
		{
			return 1;
		}
	}/*}}}*/
	/** check apakah pid person valid untuk di admit
		* @return null apabila valid, tpl object bila invalid
		* tpl object berisi message page
	*/
	function check_is_admitted($base,$upid)/*{{{*/
	{
    //$sql = "SELECT pid,is_dead,IS_PATIENT_ADMIT() as sudah FROM person  WHERE pid='$upid' ";
		$sql = "SELECT a.pid,a.is_dead,IS_PATIENT_ADMIT($upid) as sudah,MAX(b.regpid) as regpid FROM person a LEFT JOIN regpatient b ON a.pid=b.pid WHERE a.pid='$upid' group by a.pid,a.is_dead";
    $rs = $base->dbquery($sql);
    
    if ($rs->fields['pid'] == '')
    {
      return $base->getMessagePage($base->getLang('Harap memilih pasien.'));
    }
/*
    if ($rs->fields['sudah'] == 't')
    {
      return $base->getMessagePage($rs->fields['pid'].';'.$rs->fields['regpid'].';'.$base->getLang('Status Pasien Masih Menjalani Perawatan \nSilahkan Discharge Pasien Terlebih Dahulu Untuk Melakukan Registrasi Perawatan Lanjutan '));
	  return;
    }
*/
	if ($rs->fields['sudah'] == 't')
    {
		$href = "window.location.replace('?mod=patient_view_admit&pid=$upid&regpid=".$rs->fields['regpid']."');";
		$button="<input type=\"button\" name=\"back\" value=\"Kembali \" class=\"buttons\" onclick=\"".$href."\">";
		return;
		return $base->getMessagePage('<center><font color="maroon">'.$base->getLang('Status Pasien Masih Menjalani Perawatan,<br> Silahkan Discharge Pasien Terlebih Dahulu Untuk Melakukan Registrasi Perawatan Lanjutan ').'</font></center><br>'.$button);
    }

    if ($rs->fields['is_dead'] == 't')
    {
      return $base->getMessagePage($base->getLang('Pasien sudah meninggal.'));
    }
    
		return;
	}/*}}}*/


  /** get regpipd sekarang yang aktif / blm discharge */
  function get_current_regpid($base,$pid)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    if ($regpid) return $regpid;

    if ($pid == '') $pid = $this->get_var('pid');
    $sql = "SELECT GET_PATIENT_REGPID($pid)";
    return $base->dbgetOne($sql);
  }/*}}}*/

  /** get format penulisan uang */
  function format_money($base,$amount, $showcurr = false, $decnum = 0, $sep=true)/*{{{*/
  {
    if ($showcurr)
    if ($base->kcfg['currency_symbol'] == '')
    {
      $base->kcfg['currency_symbol'] = $base->dbgetOne("SELECT data FROM configs WHERE confname='currency_symbol'");
    }
    /*
    $new_amount = @floatval($amount);
    if ($new_amount < 0)
    {
    }
    */
    if (($sep) && ($this->no_format_money==false))
    {
      if ($showcurr)
        $ret = @number_format($amount,$decnum,',','.');//$ret = $base->kcfg['currency_symbol'] .' '. @number_format($amount,0,',','.');
      else
        $ret = @number_format($amount,$decnum,',','.');
    }
    else
    {
      $ret = round($amount,$decnum);
      if (stristr($ret."","e"))
      {
        $ret = modules::exp2int($ret);
      }
      //$ret = $amount;
    }

    if ($amount < 0) $ret = "".$ret."";

    return $ret;

  }/*}}}*/

  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
  /**
   * Ambil bearer access_token dari Sales Force (OAuth2 client_credentials).
   * Base URL & credential disimpan di configs_rs: salesforce_base_url, salesforce_client_id,
   * salesforce_client_secret, salesforce_grant_type (default client_credentials kalau kosong).
   */
  function get_salesforce_token($base)/*{{{*/
  {
    $base_url      = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'salesforce_base_url'"));
    $client_id     = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'salesforce_client_id'"));
    $client_secret = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'salesforce_client_secret'"));
    $grant_type    = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'salesforce_grant_type'"));
    if ($grant_type == '') $grant_type = 'client_credentials';

    if (empty($base_url) || empty($client_id) || empty($client_secret))
    {
      return array(
        'ok'  => false,
        'msg' => 'Konfigurasi Sales Force (salesforce_base_url/client_id/client_secret di configs_rs) belum diisi.',
      );
    }

    $token_url = rtrim($base_url, '/').'/services/oauth2/token'
      .'?grant_type='.urlencode($grant_type)
      .'&client_id='.urlencode($client_id)
      .'&client_secret='.urlencode($client_secret);

    $session = curl_init($token_url);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_POST, true);
    curl_setopt($session, CURLOPT_POSTFIELDS, '');
    curl_setopt($session, CURLOPT_TIMEOUT, 15);
    $response  = curl_exec($session);
    $http_code = curl_getinfo($session, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($session);
    curl_close($session);

    if ($curl_err)
    {
      return array('ok' => false, 'msg' => 'Gagal menghubungi Sales Force (token): '.$curl_err);
    }

    $decoded = json_decode($response, true);
    if ($http_code < 200 || $http_code >= 300 || empty($decoded['access_token']))
    {
      $err_desc = isset($decoded['error_description']) ? $decoded['error_description'] : ('HTTP '.$http_code);
      return array('ok' => false, 'msg' => 'Gagal mendapatkan token Sales Force: '.$err_desc);
    }

    return array(
      'ok'           => true,
      'access_token' => $decoded['access_token'],
      'instance_url' => !empty($decoded['instance_url']) ? $decoded['instance_url'] : $base_url,
    );
  }/*}}}*/

  /**
   * Catat log API Sales Force ke tabel salesforce_api_log - dipakai baik utk outbound (kita -> Sales Force)
   * maupun inbound (Sales Force -> kita, dipasang di modul lain), dibedakan lewat kolom direction.
   *
   * @param $direction     'outbound' atau 'inbound'
   * @param $api_type      label bebas tapi deskriptif, mis. 'product_sync', 'add_referrer_and_firm'
   * @param $endpoint      URL Sales Force yg dipanggil (outbound) / nama endpoint kita yg dipanggil (inbound)
   * @param $request_body  payload mentah (string)
   * @param $http_code     kode HTTP respons, null kalau tidak relevan (mis. inbound)
   * @param $is_success    hasil akhir sukses/tidak
   * @param $response_body body respons mentah (string)
   * @param $message       pesan ringkas hasil
   */
  function log_salesforce_api($base, $direction, $api_type, $endpoint, $request_body, $http_code, $is_success, $response_body, $message)/*{{{*/
  {
    $rec = array();
    $rec['direction']     = $direction;
    $rec['api_type']      = $api_type;
    $rec['endpoint']      = $endpoint;
    $rec['request_body']  = is_string($request_body) ? $request_body : json_encode($request_body);
    $rec['http_code']     = $http_code ? intval($http_code) : null;
    $rec['is_success']    = $is_success ? 't' : 'f';
    $rec['response_body'] = is_string($response_body) ? $response_body : json_encode($response_body);
    $rec['message']       = $message;
    $rec['create_id']     = !empty($_SESSION['userdata']->pid) ? intval($_SESSION['userdata']->pid) : null;

    $rs = $base->dbQuery("SELECT * FROM salesforce_api_log WHERE 1=2");
    $base->dbQuery($base->db->getInsertSQL($rs, $rec));
  }/*}}}*/

  /**
   * Generic sender ke Sales Force - reusable oleh module manapun (Paket MCU, Paket Perawatan, dst).
   * Ambil bearer token dulu (get_salesforce_token), baru POST payload ke endpoint product Sales Force.
   * Setiap pengiriman (sukses/gagal) dicatat ke salesforce_api_log lewat log_salesforce_api().
   *
   * @param $service_code kode layanan (masih hardcode di modul pemanggil, blm ada dari Sales Force)
   * @param $unit         kode unit (masih hardcode di modul pemanggil)
   * @param $data         array of assoc array, isi sesuai kontrak field "data" yang diminta Sales Force
   */
  function send_to_salesforce($base, $service_code, $unit, $data)/*{{{*/
  {
    $token_result = $this->get_salesforce_token($base);
    if (!$token_result['ok'])
    {
      return array('ok' => false, 'msg' => $token_result['msg']);
    }

    $body = array(
      'serviceCode' => $service_code,
      'unit'        => $unit,
      'data'        => $data,
    );
    $request_body = json_encode($body);

    $product_url = rtrim($token_result['instance_url'], '/').'/services/apexrest/inbound/salesforce';

    $session = curl_init($product_url);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_POST, true);
    curl_setopt($session, CURLOPT_POSTFIELDS, $request_body);
    curl_setopt($session, CURLOPT_HTTPHEADER, array(
      'Content-Type: application/json',
      'Authorization: Bearer '.$token_result['access_token'],
    ));
    curl_setopt($session, CURLOPT_TIMEOUT, 15);
    $response  = curl_exec($session);
    $http_code = curl_getinfo($session, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($session);
    curl_close($session);

    if ($curl_err)
    {
      $result = array(
        'ok'  => false,
        'msg' => 'Gagal menghubungi Sales Force: '.$curl_err,
      );
    }
    else
    {
      $decoded  = json_decode($response, true);
      $body_res = isset($decoded['body']) ? $decoded['body'] : null;

      if (isset($decoded['isSuccess']))
      {
        $msg = isset($body_res['message']) ? $body_res['message'] : ($decoded['isSuccess'] ? 'Berhasil.' : 'Gagal.');
        if (!empty($body_res['messageDetail'])) $msg .= ' - '.$body_res['messageDetail'];

        $result = array(
          'ok'       => (bool) $decoded['isSuccess'],
          'msg'      => $msg,
          'body'     => $body_res,
          'response' => $response,
        );
      }
      else
      {
        // respons tidak sesuai format yang diharapkan - fallback ke HTTP code
        $result = array(
          'ok'       => ($http_code >= 200 && $http_code < 300),
          'msg'      => 'HTTP '.$http_code,
          'response' => $response,
        );
      }
    }

    $this->log_salesforce_api($base, 'outbound', 'product_sync', $product_url, $request_body, $http_code, $result['ok'], (string) $response, $result['msg']);

    return $result;
  }/*}}}*/
  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
  function get_referrer_dept_code($base, $rdid)/*{{{*/
  {
    if (!$rdid) return null;
    return $base->dbGetOne("SELECT code FROM referrer_dept WHERE rdid = ".intval($rdid));
  }/*}}}*/

  /**
   * Sama seperti get_referrer_dept_code, tapi kalau $rdid adalah sub tipe (mis. RUMAH SAKIT/PUSKESMAS/
   * KLINIK/BIDAN di bawah FASKES) yang tidak punya code sendiri, otomatis fallback ambil code milik
   * parent-nya. Dipakai supaya kategori seperti FASKES tetap kedeteksi walau yang tersimpan/dipilih
   * sebenarnya adalah sub tipe-nya, bukan rdid FASKES itu sendiri.
   */
  function get_effective_referrer_dept_code($base, $rdid)/*{{{*/
  {
    $code = $this->get_referrer_dept_code($base, $rdid);
    if (!empty($code)) return $code;

    $parent_id = $base->dbGetOne("SELECT parent_id FROM referrer_dept WHERE rdid = ".intval($rdid));
    if ($parent_id) return $this->get_referrer_dept_code($base, $parent_id);

    return null;
  }/*}}}*/
  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

  // FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
  /**
   * Simpan mapping 1 ke 1 Corporate Insurance (mst_coorporate_insurance.mcid) <-> Perujuk (perujuk_luar.plid)
   * di perujuk_luar_perusahaan_relasi. Dipakai popup Master Corporate Insurance & API Salesforce.
   * - $plid kosong/0 = lepas mapping corporate ini
   * - corporate yang sudah punya perujuk lain -> mapping lama di-soft-delete, diganti perujuk baru
   * - perujuk yang sudah dimapping ke corporate lain -> ditolak (ok = false)
   * - pasangan (mcid, plid) yang pernah dilepas diaktifkan lagi (unique constraint mcid+plid)
   * Transaksi diatur oleh pemanggil.
   * Return: array('ok' => bool, 'message' => string)
   */
  function simpan_mapping_perujuk_corporate($base, $mcid, $plid, $user_id)/*{{{*/
  {
    $mcid = intval($mcid);
    $plid = intval($plid);

    if (!$mcid) return array('ok' => false, 'message' => 'Corporate tidak ditemukan.');

    // semua relasi (aktif / soft-delete) milik corporate ini atau perujuk terpilih
    $rs_relasi = $base->dbQuery("SELECT r.plprid, r.mcid, r.plid, r.is_del, c.coorporate_name
      FROM perujuk_luar_perusahaan_relasi r
      JOIN mst_coorporate_insurance c ON c.mcid = r.mcid
      WHERE r.mcid = {$mcid} OR r.plid = {$plid}");

    $plprid_aktif_corporate = 0;  // mapping aktif corporate ini saat ini
    $plid_aktif_corporate   = 0;
    $plprid_pasangan        = 0;  // baris pasangan (mcid, plid) yang sudah pernah ada
    $corporate_lain         = ''; // corporate lain yang sudah memakai perujuk terpilih
    while (!$rs_relasi->EOF)
    {
      $is_aktif = ($rs_relasi->fields['is_del'] != 't');

      if ($rs_relasi->fields['mcid'] == $mcid && $is_aktif)
      {
        $plprid_aktif_corporate = $rs_relasi->fields['plprid'];
        $plid_aktif_corporate   = $rs_relasi->fields['plid'];
      }
      if ($rs_relasi->fields['mcid'] == $mcid && $rs_relasi->fields['plid'] == $plid)
      {
        $plprid_pasangan = $rs_relasi->fields['plprid'];
      }
      if ($rs_relasi->fields['plid'] == $plid && $rs_relasi->fields['mcid'] != $mcid && $is_aktif)
      {
        $corporate_lain = trim($rs_relasi->fields['coorporate_name']);
      }
      $rs_relasi->moveNext();
    }

    if ($plid && $corporate_lain != '')
      return array('ok' => false, 'message' => "Perujuk ini sudah dimapping ke corporate {$corporate_lain}.");

    // tidak ada perubahan
    if ($plid && $plid_aktif_corporate == $plid) return array('ok' => true, 'message' => '');
    if (!$plid && !$plprid_aktif_corporate) return array('ok' => true, 'message' => '');

    $now_time = date('Y-m-d H:i:s');
    $ok = true;

    // lepas mapping lama milik corporate ini (soft-delete)
    if ($plprid_aktif_corporate)
    {
      $record = array();
      $record['is_del']      = 't';
      $record['modify_id']   = $user_id;
      $record['modify_time'] = $now_time;

      $rs = $base->dbQuery("SELECT * FROM perujuk_luar_perusahaan_relasi WHERE plprid = ".$plprid_aktif_corporate);
      $sqlu = $base->db->GetUpdateSQL($rs, $record);
      if ($sqlu) $ok = $base->dbQuery($sqlu);
    }

    if ($ok && $plid)
    {
      $record = array();
      $record['is_del']      = 'f';
      $record['modify_id']   = $user_id;
      $record['modify_time'] = $now_time;

      if ($plprid_pasangan)
      {
        // pasangan pernah ada lalu dilepas: aktifkan kembali, insert ulang akan melanggar unique constraint
        $rs = $base->dbQuery("SELECT * FROM perujuk_luar_perusahaan_relasi WHERE plprid = ".$plprid_pasangan);
        $sqlu = $base->db->GetUpdateSQL($rs, $record);
        if ($sqlu) $ok = $base->dbQuery($sqlu);
      }
      else
      {
        $record['mcid']        = $mcid;
        $record['plid']        = $plid;
        $record['create_id']   = $user_id;
        $record['create_time'] = $now_time;

        $rs = $base->dbQuery("SELECT * FROM perujuk_luar_perusahaan_relasi WHERE 1 = 2");
        $sqli = $base->db->GetInsertSQL($rs, $record);
        $ok = $base->dbQuery($sqli);
      }
    }

    return array('ok' => ($ok ? true : false), 'message' => ($ok ? '' : 'Gagal menyimpan mapping perujuk.'));
  }/*}}}*/
  // FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

  function exp2int($exp)
  {
    list($mantissa, $exponent) = spliti("e", $exp);
    list($int, $dec) = split("\.", $mantissa);
    bcscale ($dec);
    return bcmul($mantissa, bcpow("10", $exponent));
  }
  
  function format_money2($base,$amount)/*{{{*/
  {
    $ret = @number_format($amount,0,',','.');
		if ($amount < 0) $ret = "".$ret."";

		return $ret;
  }/*}}}*/
  
  function format_money3($base,$amount)/*{{{*/
  {
    $ret = @number_format($amount,0,',','');
		if ($amount < 0) $ret = "".$ret."";

		return $ret;
  }/*}}}*/

  function get_bill_number($base,$bpid)/*{{{*/
  {
  	if($bpid=='')
		return 'none';
		
	$rskwi = $base->dbquery("select bill_no,bill_type from bill_patient where bpid = ".$bpid);
	
	$nokwi = $rskwi->fields['bill_type'].'-'.str_pad($rskwi->fields['bill_no'], 8, "0", STR_PAD_LEFT);
	
    return $nokwi;
  }/*}}}*/

  /** generate nomer kwitansi */
  function get_kwitansi_id($bpid)/*{{{*/
  {
    return str_pad($bpid, 8, "0", STR_PAD_LEFT);
  }/*}}}*/
	
  function _get_tanggal_periode_tarif($base,$regpid, $tgl_input)/*{{{*/
  {   
    $metode_periode_tarif = $base->dbgetone("SELECT data from configs_rs where confname = 'metode_periode_tarif'");
    
    if($metode_periode_tarif==1 || $metode_periode_tarif == '') // sesuai tanggal input tindakan
      $periode_date = $tgl_input;
    else
      $periode_date = $base->dbgetone("SELECT to_char(reg_date,'YYYY-mm-dd HH24:MI:SS') FROM regpatient WHERE regpid = ".$regpid);
    
    return $periode_date;
  }/*}}}*/

	
	
	function _get_doctor_name($base,$pid)/*{{{*/
	{
		if(empty($pid)) return "";
			$sql = "select (select max(short_id) from emp where pid='$pid')as short_id,name_real,name_family,name_marga,
							(select ' '||ir_code from emp where pid='$pid' and ir_code !='')as ir_code from person where pid='$pid' ";
			
			$rs  = $base->dbquery($sql);
			if($rs->EOF)
			return '-';
			else
			return $rs->fields['short_id']." ".$rs->fields['name_real']." ".$rs->fields['name_family']." ".$rs->fields['name_marga']."    ".$rs->fields['ir_code'];
		}/*}}}*/

	function _get_doctor_name_did($base,$pid,$did)/*{{{*/
	{
		if(empty($pid)) return "--";
			$sql = "select (select max(short_id) from emp where pid='$pid')as short_id,a.name_real,a.name_family,a.name_marga,
							(select ' '||ir_code from emp where pid='$pid' and ir_code !='')as ir_code from person a,emp b,doctor_dept c 
                where a.pid=b.pid AND b.empid=c.empid AND c.did=$did AND pid='$pid' ";
			
			$rs  = $base->dbquery($sql);
			if($rs->EOF)
			return '-';
			else
			return $rs->fields['short_id']." ".$rs->fields['name_real']." ".$rs->fields['name_family']." ".$rs->fields['name_marga']."    ".$rs->fields['ir_code'];
		}/*}}}*/
  
	function _get_patient_name($base,$pid)/*{{{*/
	{
		$sql = "select name_real,name_family,name_marga from person where pid='$pid' ";
			
		$rs  = $base->dbquery($sql);
		if($rs->EOF)
		return '-';
		else
		return $rs->fields['name_real']." ".$rs->fields['name_marga'];
	}/*}}}*/
	
  function _get_patient_bebas_name($base,$regpid)/*{{{*/
	{
		$sql = "select nama_bebas from regpatient where pid='0' AND regpid='{$regpid}'";	
	  if(empty($regpid))
      return '-';
    else
      return $base->dbGetOne($sql);
	}/*}}}*/
	
	function _get_patient_bebas_addr($base,$regpid)/*{{{*/
	{
		$sql = "select alamat_bebas from regpatient where pid='0' AND regpid='{$regpid}'";	
	  if(empty($regpid))
      return '-';
    else
      return $base->dbGetOne($sql);
	}/*}}}*/


  /** format tampilan COA */
  function format_coa($coaid)/*{{{*/
  {
    $coaid = str_replace('.','',$coaid);
    return $coaid;
    //return substr($coaid,0,1).'.'.substr($coaid,1,1).'.'.substr($coaid,2,2).'.'.substr($coaid,4,2).'.'.substr($coaid,6,2).'.'.substr($coaid,8,2);
    //return substr($coaid,0,1).'.'.substr($coaid,1,2).'.'.substr($coaid,3,2).'.'.substr($coaid,5,2).'.'.substr($coaid,7,3);
    //return substr($coaid,0,1).'.'.substr($coaid,1,3).'.'.substr($coaid,4,3).'.'.substr($coaid,7,3);
  }/*}}}*/

  /** format id jurnal di GL */
  function format_gljurnal($glsrcid,$gltid)/*{{{*/
  {
    return "$glsrcid.$gltid";
  }/*}}}*/

		function _get_dept_name($base,$did,$with_bracket=false)/*{{{*/
	  {
			$did = @intval($did);
			$sql = "select name_formal from department where did='$did' ";#echo $sql;
			$rs  = $base->dbGetOne($sql);
			if(empty($rs))
				return '';
			else
			{
				if($with_bracket) 
					return '('. ucfirst($rs) .')';
				else
					return ucfirst($rs);
			}
		}/*}}}*/

		/** tpl berisi pesan bila edit bill_patient_row yg sudah di closed */
		function get_error_page_closed_bill($base)/*{{{*/
		{
			return $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
		}/*}}}*/

  // {{{ assignLegend()

  /**
  * Assign legend entry into template.
  *
  * @param object $base An instance of TeraTemplate object.
  * @param array $legend An 2D assoc array, contains keys img and desc.
  * @param string $blockname (optional) Template legend Dynamic block.
  *
  * @return bool TRUE on success, FALSE on failure.
  * @access protected
  */
  function assignLegend(&$tpl, $legend, $blockname = 'legend_entry')
  {
    if (!is_object($tpl) && !is_a($tpl, 'TeraTemplate')) {
        return false;
    }

    $tpl->defineDynamicBlock($blockname);
    foreach ($legend as $entry) {
      $tpl->assignDynamic($blockname, array(
        'LEGEND_IMG'  => '<img src="' . $entry['img'] . '" align="absmiddle" width="15">',
        'LEGEND_DESC' => $entry['desc'] . '&nbsp;&nbsp;&nbsp;'
      ));

      $tpl->parseConcatDynamic($blockname);
    }

    return true;
  }

  // }}}
  
    // {{{ _isInsuranseException()
    function _isInsuranceException(&$base, $ifirm_id, $bphid, $service_id)
    {
		// SIMPLE Query, return result more faster		
        $sql_s = "SELECT 't' FROM insurance_exception 
				WHERE 	ifirm_id = {$ifirm_id} 
						AND bphid = {$bphid} AND service_id = {$service_id}";
		// ADVANCE Query.
		$sql_a = 'SELECT (' .
                  'CASE WHEN (' .
                    "SELECT 't' FROM insurance_exception " .
                    "WHERE ifirm_id = {$ifirm_id} AND ".
                          "bphid = {$bphid} AND service_id = {$service_id} ".
                    ') IS NULL ' .
                  'THEN ('.
                    "SELECT is_bill_exception({$ifirm_id}, {$bphid}, {$service_id})) ".
                  "ELSE 't' " .
                  'END '.
                ')';		
		// check the sql to be executed
        $res = $base->dbGetOne($sql_a);
        if ($res == 't') {
            return true;
        }
        return false;
    }
    /*}}}*/
  	
	function get_ins_pay_type($base,$regpid) /*{{{*/
	{
		$ins_pay_type = $base->dbGetOne("SELECT ins_pay_type FROM regpatient WHERE regpid=".$regpid);
		return $ins_pay_type;
	} /*}}}*/




/* ----------------- UNDERCONSTRUCTION  ASKES------------------- */
	
	function harga_askes($base, $bill_id, $data=array()) /*{{{*/
	{
			$tpl = $base->_get_tpl('harga_askes.html');
			$tpl->defineDynamicBlock('row');
			
			$sql= "SELECT tasid from tarif_askes WHERE bill_id='$bill_id' AND bphid=".$data['bphid'];
			$rs = $base->dbquery($sql);
			
			if(!$rs->EOF){
				$action = 'edit' ;
			}else{
				$action = 'add'  ;
			}

			$tpl->assign(array(								
            'TITLE'				=>	$base->getLang($data['title']),
            'NAMA_CLASS'  		=>	$base->getLang('Nama Kelas'),
            'HARGA_K'       	=>	$base->getLang('Harga Kesepakatan')."  (Rp)",
			'Tutup'=>$base->getLang('tutup'),
            'HARGA_SKB'     	=>	$base->getLang('Harga SKB')." (Rp)",
			'IUR_BIAYA'     	=>	$base->getLang('IUR Biaya')." (Rp)",
            'VBILL_ID'	    	=>	$bill_id,
            'VACTION'     		=>	$action,
			'TITLE2'			=>  $data['title2'],
            'NM_ITEM'      		=>	ucfirst($data['nama_item']),
			'CMD_ADD'			=>  $data['cmd_add'],
            'SID'         		=>	MYSID,
            'ADD_BUTTON'  		=>	(!$this->get_var('set'))?'<input type="submit" class="buttons" name="add" value="Add / Edit Data" >':''
									));
		//*--------------- STANDARD ----------------
			$sql_s = "SELECT null AS hcid
							,tarif_kesepakatan,tarif_skb,iur_biaya
							,tasid 
					  FROM 	tarif_askes
					  WHERE	hcid IS NULL 
							AND bill_id='$bill_id'";
			$rs = $base->dbquery($sql_s);
		
			if($rs->fields['tarif_kesepakatan'] == '0.00' ||  $rs->fields['tarif_skb'] == '0.00' ||  $rs->fields['iur_biaya'] == '')
			{
			$tarif_kesepakatan = '';
			$tarif_skb= '';
			$iur_biaya= '';
			$delete = '';
			}
		  else
		  {
			$delete = '[<a href=?mod='.$data['cmd_act'].'&tasid='.$rs->fields['tasid'].'&bill_id='.$bill_id.'&action=delete>delete</a>]';
			$tarif_kesepakatan =(($rs->fields['tarif_kesepakatan']=='')||($rs->fields['tarif_kesepakatan']=='0.00'))?" ":$rs->fields['tarif_kesepakatan']; 
			$tarif_skb	=(($rs->fields['tarif_skb']=='')||($rs->fields['tarif_skb']=='0.00'))?" ":$rs->fields['tarif_skb']; 
			$iur_biaya	=(($rs->fields['iur_biaya']=='')||($rs->fields['iur_biaya']=='0.00'))?" ":$rs->fields['iur_biaya'];
		  }
			$tpl->assignDynamic('row',array(
												'VNAMA_CLASS'	=> 'Standar',
												'VHARGA_K'		=> $this->format_money($base,$rs->fields['tarif_kesepakatan']),
												'VHARGA_SKB'	=> $this->format_money($base,$rs->fields['tarif_skb']),
#'VIUR_BIAYA'	=> $this->format_money($base,$rs->fields['iur_biaya']),
                        'VIUR_BIAYA'  => $this->format_money($base,($rs->fields['tarif_kesepakatan'] - $rs->fields['tarif_skb'])),
												'VDELETE'		=> (!$this->get_var('set'))?$delete:''
														));
			$tpl->parseConcatDynamic('row');
		//--------------- END OF STANDARD ----------------*/


		$sql = "SELECT 	a.hcid,a.class_name,b.tarif_kesepakatan,
						b.tarif_skb,b.iur_biaya,b.iur_biaya,b.bill_id,b.tasid
        		FROM 	hotel_class a LEFT JOIN tarif_askes b 
						ON b.hcid=a.hcid AND b.bill_id='$bill_id'";

		$rs = $base->dbquery($sql);
		
		While(!$rs->EOF)
		{
			if($rs->fields['tarif_kesepakatan'] == '0.00' ||  $rs->fields['tarif_skb'] == '0.00' ||  $rs->fields['iur_biaya'] == '')
			{
			$tarif_kesepakatan = '';
			$tarif_skb= '';
			$iur_biaya= '';
			$delete = '';
			}
		  else
		  {
			$delete = '[<a href=?mod='.$data['cmd_act'].'&tasid='.$rs->fields['tasid'].'&bill_id='.$bill_id.'&action=delete>delete</a>]';
			$tarif_kesepakatan =(($rs->fields['tarif_kesepakatan']=='')||($rs->fields['tarif_kesepakatan']=='0.00'))?" ":$rs->fields['tarif_kesepakatan']; 
			$tarif_skb	=(($rs->fields['tarif_skb']=='')||($rs->fields['tarif_skb']=='0.00'))?" ":$rs->fields['tarif_skb']; 
			$iur_biaya	=(($rs->fields['iur_biaya']=='')||($rs->fields['iur_biaya']=='0.00'))?" ":$rs->fields['iur_biaya'];
		
		  }
			$tpl->assignDynamic('row',array(
											'VNAMA_CLASS'	=>	$rs->fields['class_name'],							
											'VHARGA_K'		=>	$this->format_money($base,$tarif_kesepakatan),
											'VHARGA_SKB'	=>	$this->format_money($base,$tarif_skb),
#'VIUR_BIAYA'	=>	$this->format_money($base,$iur_biaya),
                      'VIUR_BIAYA'  => $this->format_money($base,($rs->fields['tarif_kesepakatan'] - $rs->fields['tarif_skb'])),
											'VDELETE'		=>	(!$this->get_var('set'))?$delete:''
											));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		return $tpl;

	} /*}}}*/

	function harga_askes_add($base, $bill_id, $data=array())/*{{{*/
	{
		$tpl= $base->_get_tpl('harga_askes_add.html');
		$tasid =@intval($this->get_var('tasid'));
		$action = $this->get_var('action');
		$tpl->defineDynamicBlock('class');
		$tpl->assign(array(
									'TITLE_ADD'	 =>$base->getLang($data['title_add']),
							  		'NAMA_CLASS' =>$base->getLang('Nama Kelas'),
									'HARGA_K'    =>$base->getLang('Harga Kesepakatan'),
									'HARGA_SKB'  =>$base->getLang('Harga SKB'),
									'Tutup'=>$base->getLang('tutup'),
									'Simpan'	=>$base->getLang('simpan'),
									'Batal'		=>$base->getLang('batal'),
									'VTASID'	 =>$tasid,
									'VBILL_ID'	 =>$bill_id,
									'CMD_ACT'	 =>$data['cmd_act'],
									'CMD_ASK'	 =>$data['cmd_ask'],
									'BILL_ID'	 =>$base->getLang($data['bill_id']),
									'VACTION'	 =>$action
											));

		//*--------------- STANDARD ----------------
			$sql_s = "SELECT null AS hcid
							,tarif_kesepakatan,tarif_skb,iur_biaya
							,tasid 
					  FROM 	tarif_askes
					  WHERE	hcid IS NULL 
							AND bill_id='$bill_id'";
			$rs = $base->dbquery($sql_s);
			$tpl->assignDynamic('class',array(
							'VNAMA_CLASS' 	=>'Standar' ,
							'VBILL_ID' 		=>$rs2->fields['bill_id'],
							'VHCID' 		=> $rs->fields['hcid'],
							'VHARGA_K' 		=> number_format($rs->fields['tarif_kesepakatan'],0,',',''), 
							'VHARGA_SKB' 	=> number_format($rs->fields['tarif_skb'],0,',',''), 
							'VIUR_BIAYA' 	=> number_format($rs->fields['iur_biaya'],0,',','') 
							));
			$tpl->parseConcatDynamic('class');

		//---------------END OF STANDARD----------------------

		$sql_hcid = "SELECT hcid,class_name FROM hotel_class order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM tarif_askes WHERE bill_id='$bill_id' AND hcid='%d' ";

		if($rs->EOF)
		{
			$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif_kesepakatan'] == '0.00' || $rs2->EOF )? $harga_k = '' : $harga_k = $rs2->fields['tarif_kesepakatan'];
			($rs2->fields['tarif_skb'] == '0.00' || $rs2->EOF )? $harga_skb = '' : $harga_skb = $rs2->fields['tarif_skb'];
			($rs2->fields['iur_biaya'] == '0.00' || $rs2->EOF )? $iur_biaya = '' : $iur_biaya = $rs2->fields['iur_biaya'];
			$tpl->assignDynamic('class',array(
							'VNAMA_CLASS' 	=> $rs->fields['class_name'],
							'VBILL_ID' 		=>$rs2->fields['bill_id'],
							'VHCID' 		=> $rs->fields['hcid'],
							'VHARGA_K' 		=> number_format($harga_k,0,',',''), 
							'VHARGA_SKB' 	=> number_format($harga_skb,0,',',''), 
							'VIUR_BIAYA' 	=> number_format($iur_biaya,0,',','') 
							));
			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}
		
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}	else	{
				$tpl->assign('ERRORMSG', '');
			}

		return $tpl;
	}/*}}}*/

function harga_askes_act($base, $bill_id, $data=array())/*{{{*/
	{
		
		
		$tasid =@intval($this->get_var('tasid'));
		$action = $this->get_var('action');
		$record['bill_id']= $bill_id ;
		
		if($action == 'add') // data baru
		{			
			$record['create_id']= $_SESSION['userdata']->pid ;
			$record['modify_id']= $_SESSION['userdata']->pid ;
			$record['modify_time']= 'now()';
		   	$record['bphid'] =$data['bphid'];
			for($d=0;$d<count($this->P['hcid']);$d++)
			{
				
				$record['hcid']= $this->P['hcid'][$d];
				$record['tarif_kesepakatan']= $this->P['tarif_kesepakatan'][$d];
				$record['tarif_skb']= $this->P['tarif_skb'][$d];
				$record['iur_biaya']= $record['tarif_kesepakatan'] - $record['tarif_skb'];
			  
				 if($this->P['tarif_kesepakatan'][$d] != '' && $this->P['tarif_skb'][$d] !='')
				{
					$sql_tarif="SELECT * FROM tarif_askes";
					$rs = $base->dbquery($sql_tarif);
					$sql_add = $base->db->getInsertSQL($rs,$record);
					$base ->dbQuery($sql_add);
				}
			}
		}
		
		if($action == 'edit')  // edit data 
		{
			//for($d=0;$d<count($this->P['hcid']);$d++)
			foreach($this->P['hcid'] as $d => $v)
			{	
				if(empty($v))
					$sql_check = "select tasid,hcid from tarif_askes WHERE bill_id='$bill_id' and hcid IS NULL";
				else
					$sql_check = "select tasid,hcid from tarif_askes WHERE bill_id='$bill_id' and hcid ='".$this->P['hcid'][$d]."'";

				$check = $base->dbquery($sql_check);

				$record['hcid']= $this->P['hcid'][$d];
				$record['modify_id']= $_SESSION['userdata']->pid ;
				$record['modify_time']= 'now()';
				$record['bphid'] = $data['bphid'];
				if(!$check->EOF)
				{
					$record['tarif_kesepakatan']= $this->P['tarif_kesepakatan'][$d] ;
					$record['tarif_skb']= $this->P['tarif_skb'][$d] ;
					$record['iur_biaya']= $record['tarif_kesepakatan'] - $record['tarif_skb'];
					$sql ="SELECT * FROM tarif_askes WHERE tasid='".$check->fields['tasid']."'";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->GetUpdateSQL($rs,$record);
				}
				else
				{
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['tarif_kesepakatan']= $this->P['tarif_kesepakatan'][$d];
					$record['tarif_skb']= $this->P['tarif_skb'][$d];
					$record['iur_biaya']= $record['tarif_kesepakatan'] - $record['tarif_skb'];
					$sql ="SELECT * FROM tarif_askes";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->getInsertSQL($rs,$record);
				}
				#echo "<br>".$sql_edit."<br><br>";
				$base ->dbQuery($sql_edit);
			}
		}

		if($action == 'delete')  // delete data 
		{
			$sql = "DELETE FROM tarif_askes where tasid='".$tasid."'";
			$base->dbquery($sql);
		}

		 die("<script language=\"javascript\">window.location.replace('?mod=harga_khusus_askes&cmd=".$data['cmd_ask']."&".$data['bill_id']."=".$bill_id."&".MYSID."');</script>");
		

	}/*}}}*/
	
	function check_patient_is_askes($base,$regpid='')
	{
		/*if($regpid=='') return 'f';
		$sql = "SELECT a.fgid FROM insurance_firm a,regpatient b WHERE b.regpid=".$regpid." AND a.ifirm_id=b.ifirm_id";
		$is_askes = $base->dbGetOne($sql);
		
		if($is_askes==3) return 't';
		else return 'f'; */
		return 'f';
	}
	
	function check_firm_is_askes($base,$ifirm_id='')
	{
		/*if($ifirm_id=='') return 'f';
		$sql = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$ifirm_id;
		$is_askes = $base->dbGetOne($sql);
				
		if($is_askes==3) return 't';
		else return 'f'; */
		return 'f';
	}

	function get_patient_default_hcid ($base, $regpid) /*{{{*/
	{
		$sql = "SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid;
		$rs  = $base->dbQuery($sql);

		$hcid = $this->get_patient_hcid($base, $regpid);

		if ($rs->fields['is_inpatient'] == 't')
		{
			$default_hcid = $base->dbGetOne("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
		}
		else
		{
			$default_hcid = $hcid;
		}

    $default_hcid = $base->dbGetOne("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");

		return $default_hcid;
	} /*}}}*/

	function get_patient_hcid ($base, $regpid) /*{{{*/
	{
		$sql = "SELECT is_inpatient, current_bed_nr, current_dept_nr FROM regpatient WHERE regpid = ".$regpid;
		$rs  = $base->dbQuery($sql);

		if ($rs->fields['is_inpatient'] == 'f')
		{
			if ($rs->fields['current_dept_nr'] == 26)
			{
				$hcid = $base->dbGetone("SELECT data FROM configs_rs a WHERE confname = 'odc_class'");
				if ($hcid == '') $hcid = 0;
			}
			else
				$hcid = 0;
		}
		else
		{
			$sql = "SELECT hcid FROM vhotel_allbed WHERE hbid = ".$rs->fields['current_bed_nr'];
			$hcid = @intval($base->dbGetOne($sql));
		}

		return $hcid;
	} /*}}}*/

	function get_patient_fgid($base,$regpid) /*{{{*/
	{
		$sql = "SELECT b.fgid 
						FROM regpatient a 
									LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id 
						WHERE a.regpid='".$regpid."'";
		$fgid  = $base->dbgetone($sql);
		
		if($fgid == '')
			$fgid = 1;
				
		return $fgid;
	} /*}}}*/
	
	function get_firm_name($base,$ifirm_id='') /*{{{*/
	{
		if($ifirm_id=='') return '';
		$sql = "SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=".$ifirm_id;
		$firm_name = $base->dbGetOne($sql);
		return $firm_name;
	} /*}}}*/
	
	function get_firm_name_by_reg($base,$regpid='') /*{{{*/
	{
		if($regpid=='') return '';
		$sql = "SELECT 	a.ifirm_name 
				FROM 	insurance_firm a, regpatient b
				WHERE 	b.regpid=".$regpid."
						AND a.ifirm_id=b.ifirm_id
				";
		$firm_name = $base->dbGetOne($sql);
		return $firm_name;
	} /*}}}*/
	
	function get_firm_id_by_reg($base,$regpid='') /*{{{*/
	{
		if($regpid=='') return '';
		$sql = "SELECT 	a.ifirm_id 
				FROM 	insurance_firm a, regpatient b
				WHERE 	b.regpid=".$regpid."
						AND a.ifirm_id=b.ifirm_id
				";
		$firm_id = $base->dbGetOne($sql);
		return $firm_id;
	} /*}}}*/
	
	/* dadan < developer7@gmail.com >
	 * #example : 
	 * $out = $this->add_zero(57,5);
	 * echo $out;
	 * #Result will return : 00057
	 */
	function add_zero($str,$dstDigit=2)
	{
		$strLen = strlen($str);
		if($strLen >= $dstDigit) return $str;
		
		$numZero = $dstDigit - $strLen;
		$addZero = str_repeat("0", $numZero);
		$new_str = $addZero . $str;
		
		return $new_str;
	}
	
	/*
	 * Author : dadan
	 * Sample : resize_string_width("123",6,"0");
	 * Return : 000123
	 */
	function resize_string_width($str,$dstDigit=2,$replace="&nbsp;")
	{
		$strLen = strlen($str);
		if($strLen >= $dstDigit) return $str;
		
		$numZero = $dstDigit - $strLen;
		$addZero = str_repeat($replace, $numZero);
		$new_str = $addZero . $str;
		
		return $new_str;
	}
	
	// format input sample = "2006-01-22"
	function date_part_year($inp_date)
	{
		$date = explode("-",$inp_date);
		$new_date = $date[0];
		return $new_date;
	}
	
	// format input sample = "2006-01-22"
	function date_part_month($inp_date)
	{
		$date = explode("-",$inp_date);
		$new_date = $date[1];
		return $new_date;
	}
	
	// format input sample = "2006-01-22"
	function date_part_day($inp_date)
	{
		$date = explode("-",$inp_date);
		$new_date = $date[2];
		return $new_date;
	}
	
	// dadan. < developer7@gmail.com >
	function split_time($base,$dsid)
	{
		$sql = "SELECT * FROM doctor_schedule WHERE dsid=".$dsid;
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			return array();
		}
		
		$day 	= date('d');
		$month 	= date('m');
		$year 	= date('Y');
		
		$per_duration = $rs->fields['spare_time'];
		
		if($per_duration < 1)
			$per_duration = 10;
			
		$shour = $rs->fields['start_hour'];
		$ehour = $rs->fields['end_hour'];
		$sminu = $rs->fields['start_minute'];
		$eminu = $rs->fields['end_minute'];
		$start_time = mktime($shour,$sminu,0,$month,$day,$year);
		$finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
		// EXTENDED time (for overload patient)
		$extend_time = mktime(23,59,0,$month,$day,$year);
		
		$minute = $sminu;
		$add_minute = 0;
		$next_time = 0;
		//while($next_time < $finish_time)
		while($next_time < $extend_time)
		{
			$next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
			$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
			$add_minute += $per_duration;
			$time_data[] = date('H:i',$next_time);
		}
		return $time_data;
	}
	
	// dadan. < developer7@gmail.com >
	// todo : to get no urut
	// sample input = 19:20
	// sample input = 01:09 
	// just remember, input must have [2 digits]:[2 digits];
	// see function add_zero($str,$dstDigit=2) above
	function curr_slot_time($base,$dsid,$time)/*{{{*/
	{
		$time_data = $this->split_time($base,$dsid);
		foreach($time_data as $k => $v)
		{
			if($v == $time)
			{
				return $k+1;
			}
		}
		return 0;
	}/*}}}*/
	
	function get_max_no_urut($base,$dsid)/*{{{*/
	{
		//return 1;

		if(empty($dsid)) return 0;
		
		$sql = "SELECT MAX(x.no_urut) FROM (
				SELECT a.regpid, a.pid
					   ,a.doctor_id
					   ,a.waktu_periksa
					   ,c.name_real AS nama
					   ,'f' AS is_janji
					   ,a.no_urut
				FROM   regpatient a, doctor_schedule b, person c
				WHERE  a.is_discharged='f'
					   AND a.is_inpatient='f'
					   AND a.dsid=b.dsid
					   AND a.pid=c.pid
					   AND a.dsid=".$dsid."
					   AND a.waktu_periksa IS NOT NULL
					   --AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				UNION ALL
				SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
					   ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
					   ELSE a.nama
					   END) AS nama
					   ,'t' AS is_janji
					   ,a.no_urut
				FROM   perjanjian a
				LEFT JOIN person b
				ON     a.pid=b.pid
				WHERE  a.dsid=".$dsid."
					   AND a.tgl_janji IS NOT NULL
					   --AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
			) x";
		
			$sql = "SELECT MAX(x.no_urut) FROM (
						SELECT a.no_urut
						FROM   regpatient a
						WHERE  a.is_discharged='f'
							   AND a.is_inpatient='f'
							   AND a.dsid=".$dsid."
							   AND a.waktu_periksa IS NOT NULL
							   AND DATE(a.reg_date) = DATE(NOW())
						UNION ALL
						SELECT a.no_urut
						FROM   perjanjian a
						WHERE  a.dsid=".$dsid."
							   AND a.tgl_janji IS NOT NULL
							   AND DATE(a.tgl_janji) = DATE(NOW())
			) x";

			$max_no_urut = $base->dbGetOne($sql);
			if(@intval($max_no_urut)==0) $max_no_urut=2;
			return $max_no_urut;
	}/*}}}*/

  function sub_error_page ($base,$errmsg)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',"<font color=red><h3>ERROR: $errmsg</h3><br>".$base->kcfg['backh']);
    $this->tpl = $tpl;
  }/*}}}*/

  function rollback_and_error_page($base,$errmsg)/*{{{*/
  {
    $dberr = $base->db->errorMsg();
    $base->db->rollBackTrans();
    return $this->sub_error_page($base,$errmsg.':'.$dberr);
  }/*}}}*/

  function redirect($url, $msg='')/*{{{*/  // + ama dedi
  {
    if (!headers_sent() && $msg=='')
    {
      header('Location: '.$url);
      exit;
    }
    else
    {
      exit('
        <script language="javascript">'.
          ($msg=='' ? '' : 'window.alert("'.$msg.'");').'
          window.location.replace("'.$url.'");
        </script>
        ');
    }

  }/*}}}*/

  //get curr_rate
  function get_currency_rate($base,$gcid=0,$xdate='1976-03-23')/*{{{*/
  {
    $gcid = intval($gcid);
    $sql = "SELECT xrate FROM gl_curr_rate a WHERE a.gcid=$gcid AND DATE('$xdate')
      BETWEEN DATE(a.from_date) AND DATE(a.until_date)";
    $ret = $base->dbGetOne($sql);
    //if ($ret == '' || $ret <=0 ) $ret = 1;
    return $ret;
  }/*}}}*/

  /*
   * Author : dadan
   * Todo   : ambil nomer bill pasien
   * Format sample : OP-000123
   */ 
  function get_patient_bill_no($base, $bpid='-1') /*{{{*/
  {
  	$rs = $base->dbQuery("SELECT bill_type,bill_no FROM bill_patient WHERE bpid=".$bpid);
	if($rs->EOF)
		return 'empty';
		
	$bill_no = $rs->fields['bill_no'];
	$bill_type = $rs->fields['bill_type'];
	
	$real_bill_no = $bill_type."-".$this->resize_string_width($bill_no,$dstDigit=8,$replace="0");
	
	return $real_bill_no;
  } /*}}}*/
  
  /*
   * Author : dadan
   * Todo   : ngeset line sesuai dgn yg kita harapkan
   * Hint	: gunakan substr_count($string,"\n"); untuk menghitung jumlah break yg ada pd $string
   */    
  function str_parser($string, $max_char_per_line = 35, $breaker = "\n") /*{{{*/
  {
  	#echo $string."\n\n\n";	
  	$counter = 0;
	$strline = "";
  	$strlen = strlen($string);
	
	if($strlen <= $max_char_per_line)
		return $string;
	$string = str_replace("\n","*#",$string);
	for($i=0; $i<=$strlen; $i++)
	{
		$counter++;
		$curr = substr($string, $i, 1);
		$strline .= $curr;
		
		$curr2 = substr($string, $i, 2);
		#$curr3 = substr($string, $i, 6);
		if($curr2=="*#")
		{
			$counter = 0;
		}
		if($curr==' ' && $counter >= $max_char_per_line)
		{
			$strline .= $breaker;
			$counter = 0;
		}
	}
	$strline = str_replace("*#","\n",$strline);
	return $strline;
  } /*}}}*/

  /*
   *  Author : Dadan
   *  Todo   : Untuk mendapatkan max visit info pasien. based on pid
   */
  function get_patient_visit_info($base,$pid) /*{{{*/
  {
  	$sql = "SELECT (SELECT MAX(a_counter) FROM regpatient WHERE pid=".$pid.") AS a_max
       		,(SELECT MAX(v_counter) FROM regpatient WHERE pid=".$pid.") AS v_max";
	$rs  = $base->dbQuery($sql);
	
	$a   = $rs->fields['a_max'];
	$v   = $rs->fields['v_max'];
	
	if($a!='' && $v!='') $coma = ",";
	
	$result = ($a!='')?'IP'.$a:'';
	$result .= $coma;
	$result .= ($v!='')?'OP'.$v:'';
	
	return $result;
  }  /*}}}*/

  /*
   *  Author : Dadan
   *  Todo   : Untuk mendapatkan visit info pasien. based on regpid
   */
  function get_patient_visit_info_by_regpid($base,$regpid) /*{{{*/
  {
  	$sql = "SELECT (SELECT a_counter FROM regpatient WHERE regpid=".$regpid.") AS a_max
       		,(SELECT v_counter FROM regpatient WHERE regpid=".$regpid.") AS v_max";
	$rs  = $base->dbQuery($sql);
	
	$a   = $rs->fields['a_max'];
	$v   = $rs->fields['v_max'];
	
	if($a!='' && $v!='') $coma = ",";
	
	$result = ($a!='')?'A'.$a:'';
	$result .= $coma;
	$result .= ($v!='')?'V'.$v:'';
	
	return $result;
  }  /*}}}*/
  
  
  // format tanggal
  function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    
    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));
		$a=date ("z", mktime (0,0,0,$m,$d,$y));
		$b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
		//$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
		//$week = intval(strftime("%U",$diff));
		
    if($y2!=$y)
			$c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
		else
			$c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j);
  }/*}}}*/
  
  
  function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
  
	/*
   * Author : dadan
   * Todo   : untuk mengetahui apakah bill sudah dibuat
   */ 
  function is_bill_created($base,$regpid) /*{{{*/
	{
		$sql = "SELECT COUNT(bpid) FROM bill_patient WHERE regpid='".$regpid."'";
		$jum = $base->dbGetOne($sql);
		if($jum > 0)
			return true;
		else
    {
      $sql = "SELECT COUNT(bpid) FROM bill_patient_row WHERE regpid = $regpid OR old_regpid = $regpid OR from_regpid = ".$regpid;
      $jum = $base->dbGetOne($sql);

			if ($jum > 0) return true;
      else return false;
    }
	} /*}}}*/
  
	/*
   * Author : dadan
   * Todo   : untuk mengetahui apakah tindakan boleh dibuat
   */ 
  function is_orderable($base,$regpid) /*{{{*/
	{
		$sql = "SELECT current_dept_nr,is_inpatient,is_discharged,bill_status FROM regpatient WHERE regpid='".$regpid."'";
		$rs  = $base->dbQuery($sql);
		
		// POLI rehab medik
		if($rs->fields['current_dept_nr']==23 && $rs->fields['is_discharged']=='f')
		{
			return true;
		}
		
		// RAWAT inap & poli/ugd
		if($rs->fields['is_inpatient']=='t' && $rs->fields['is_discharged']=='t')
		{
			$order = false;
		}
		elseif($rs->fields['is_inpatient']=='t' && $rs->fields['bill_status']==2)
		{
			$order = false;
		}
		// elseif($rs->fields['is_inpatient']=='f' && ($rs->fields['is_discharged']=='t' || $this->is_bill_created($base,$regpid)))
    elseif($rs->fields['is_inpatient']=='f' && ($rs->fields['is_discharged']=='t'))
		{
			$order = false;
		}
		else
		{
			$order = true;
		}
		
		return $order;
		
  } /*}}}*/
	
  function _httpPush($url)/*{{{*/
  {
    $url = str_replace(array("\"","'","`"),array(" "," "," "),$url);
    system("wget --delete-after \"$url\" 2>>/dev/null 1>>/dev/null");
  }/*}}}*/
  
  function _cari_keyword($msg)/*{{{*/
  {
    $keyword=substr($msg,0,strpos($msg," "));
    return $keyword;
  }/*}}}*/  
    
  function _cari_param($msg)/*{{{*/
  {
    $param = trim(strstr($msg," "));
    return $param;
  }/*}}}*/
  
  function _explode_param($param)/*{{{*/
  {
     $p=explode(" ", urldecode($param));
     return $p;
  }/*}}}*/
  
  function _jumlah_param($param)/*{{{*/
  {
    //$param = ""   =>c=0
    //$param = "A"    =>c=1
    //$param = "A A"  =>c=2
    if($param=="")
    {
      $c=0;
    }
    else 
    {
      $pecah=explode(" ", urldecode($param));
      $c=count($pecah);
    }
  
    return $c;
  }/*}}}*/
  
  function _check_nohp($nohp)/*{{{*/
  {
    $hp_no=str_replace("-","",$nohp);
    $hp_no=str_replace(" ","",$hp_no);
    $hp_no=ereg_replace("[[:alpha:]]","",$hp_no);
    return $hp_no;
  }/*}}}*/
  
   function check_spesial_content($base)/*{{{*/
  {
    if ($_SESSION['userdata']->is_admin == 't') return true;
	$modname = $this->get_var('mod');
	//$base ->db->debug = true;
    $sql = "SELECT * FROM appsubmodule WHERE modname='{$modname}' and varname ='0'";
    $rs = $base->dbquery($sql);

    $found = true;
    if (!$rs->EOF)
    {
      while (!$rs->EOF)
      {
        //check group
        foreach ($_SESSION['userdata']->group_permission as $k=>$v)
        {
          foreach ($v as $kk=>$vv)
          {
            if ($rs->fields['asmid'] == $vv)
            {
              $found = true;
			  //echo '2222';
			}
           }
          if ($found) break;
        }
        if ($found) break;

		 //check user akses
	   if (!is_array($_SESSION['userdata']->permission)) $_SESSION['userdata']->permission = array();
        foreach ($_SESSION['userdata']->permission as $k=>$v)
        {
			foreach ($v as $kk=>$vv)
			{
				if ($vv == $rs->fields['asmid'])
				{
					$found = true;
					break(2);
				}
	
			}
        }
        if ($found) break;
        $rs->moveNext();
      }
	     if (!$found) return false;
    }
    return $found;
	//$base ->db->debug = false;
  }/*}}}*/
  
  function info_rs($base, &$tpl)/*{{{*/
  {
		//-----------------------------------------start----------------------------------
		$sql_rs="select data from configs where confname='logo_banner'";
		$logo=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='company_name_sort'";
		$rs_name=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='company_address'";
		$rs_address=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='company_phone'";
		$rs_phone=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='city'";
		$rs_city=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='provinsi'";
		$rs_provinsi=$base->dbGetOne($sql_rs);
		$sql_rs="select data from configs where confname='company_logo'";
		$rs_logo=$base->dbGetOne($sql_rs);
		$sql_code="select data from configs where confname='kode_rs'";
		$rs_code=$base->dbGetOne($sql_code);
			
		//add cv
		$rs_logo_print 	= $base->dbGetOne("select data from configs where confname='logo_print'");
		$rs_website 	  = $base->dbGetOne("select data from configs where confname='website'");	
		$rs_company_fax = $base->dbGetOne("select data from configs where confname='company_fax'");
		$rs_zip 		    = $base->dbGetOne("select data from configs where confname='company_zip'");
		$penyelenggara	= $base->dbGetOne("select data from configs where confname='nama_penyelenggara'");	
		$rs_email		    = $base->dbGetOne("select data from configs where confname='company_email'");
		$npwp		        = $base->dbGetOne("select data from configs where confname='company_npwp'");
		$rs_name_long   = $base->dbGetOne("select data from configs where confname='company_name'");
		$rs_kelurahan   = $base->dbGetOne("select data from configs where confname='company_kelurahan'");
		
		$rs_pt   = $base->dbGetOne("select data from configs_rs where confname='omni_pt_site'");
		
		$get_name_pt = $base->dbGetone("SELECT nama_perusahaan FROM mst_perusahaan_fixed_asset WHERE kode_perusahaan = '".$rs_pt."'");

		$get_pt_penerimaan   = $base->dbGetOne("select data from configs_rs where confname='pt_penerimaan'");

		$rs_logo_print_notxt = $base->dbGetOne("select data from configs where confname='logo_print_notxt'");

		$tpl->assign(array(
			'IMG_BANNER'		    =>	$logo,
			'RS NAME'			      =>	$rs_name,
			'RS_NAME_LONG'			=>	$rs_name_long,
			'RS ADDRESS'		    =>	$rs_address,
			'RS CITY'			      =>	$rs_city,
			'RS PROVINSI'		    =>	$rs_provinsi,
			'RS PHONE'			    =>	$rs_phone,
			'RS LOGO'			      =>	$rs_logo,
			'RS KODE'			      =>	$rs_code,
			'PT NAME'				  => $get_name_pt,
			'PT PENERIMAAN'                                 => $get_pt_penerimaan,
						//add cv
			'RS_LOGO_PRINT'	    =>	$rs_logo_print,
			'RS_WEBSITE'		    =>	$rs_website,
			'RS_FAX'	          =>	$rs_company_fax,
			'RS_ZIP'		        =>	$rs_zip,
			'RS_PENYELENGGARA'	=>	$penyelenggara,
			'RS_EMAIL'		      =>	$rs_email,        
			'RS_NPWP'		        =>	$npwp,       
			'RS_CITY'			      =>	ucwords(strtolower($rs_city)),
			'RS_PROVINSI'		    =>	ucwords(strtolower($rs_provinsi)),        
			'RS_KELURAHAN'		  =>	ucwords(strtolower($rs_kelurahan)),        

			'RS_LOGO_PRINT_NOTXT' => $rs_logo_print_notxt,
		));
		//-----------------------------------------end----------------------------------
		return $tpl;
  }/*}}}*/

	function _infors($base, &$tpl) { /*{{{*/
        $tpl->Assign(array(
        	'RSCODE'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'kode_rs'"),
        	'RSNAME'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'"),
        	'RSNAME_SHORT'  => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name_sort'"),
            'RSADDR'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'"),
            'RSPHONE' 		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'"),
            'RSFAX'   		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_fax'"),
            'RSCITY'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'"),
            'RSPROV'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'"),
            'RSLOGO'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'report_image'"),
            'RSNPWP'  		=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_npwp'"),
						'IMG_BANNER'  => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),

        ));
    } /*}}}*/

  //handy tool for pretty print_r/*{{{*/
  function myprint_r($obj)
  {
    echo "<pre>";
    print_r($obj);
    echo "</pre>";
  }
  function my_print_r($obj)
  {
    return modules::myprint_r($obj);
  }/*}}}*/
	
	
	function _get_nilai_hasil($tipe_hasil,$result)/*{{{*/
	{
		
			if($tipe_hasil==3 || $tipe_hasil==4)
			{
				if($result=='0' || $result=='5')
					$result = 'Normal';
				elseif($result==1)
					$result = 'Negatif';
				elseif($result==2)
					$result = 'Positif';
				elseif($result==3)
					$result = 'Reactive';
				elseif($result==4)
					$result = 'Non Reactive';		
			}
			else
			{
				$result = $result;
			}
			
			return $result;
	}/*}}}*/ 
	
	function _get_nilai_normal($base,$locid,$lpid,$tipe_hasil,$result)/*{{{*/
	{
		$sql = "SELECT a.verify_time, 
		
									 (case when b.pid = 0 then
											extract(year from age(a.verify_time,b.lahir_bebas))
										else
											extract(day from age(a.verify_time,c.date_birth))
										end) as day_age,
										
									 (case when b.pid = 0 then
											extract(year from age(a.verify_time,b.lahir_bebas))
										else
											extract(month from age(a.verify_time,c.date_birth))
										end) as month_age,
										
									 (case when b.pid = 0 then
											extract(year from age(a.verify_time,b.lahir_bebas))
										else
											extract(year from age(a.verify_time,c.date_birth))
										end) as year_age
										
						FROM laboratory_order_chem a, regpatient b, person c						
						WHERE a.regpid = b.regpid AND 
									b.pid = c.pid AND 
									a.locid = ".$locid;
		$rs = $base->dbquery($sql);
		
		$verify_time	= $rs->fields['verify_time'];
		$sex					= $rs->fields['sex'];
		$day_age			= $rs->fields['day_age'];
		$month_age		= $rs->fields['month_age'];
		$year_age			= $rs->fields['year_age'];
		
		$sql = "SELECT min, max , ref, note, nref_choise
						FROM lab_param_nreff 
						WHERE var1 < format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
									var2 > format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
									lpid = ".$lpid." AND
									(jkel = '".$sex."' OR jkel is null  OR jkel ='') and is_del is not true
						LIMIT 1"; 
						
		$rs  = $base->dbquery($sql);
				
		if($result!='')
		{
			$result= floatval($result);
			$cek_ref = "SELECT ref
									FROM lab_param_nreff 
									WHERE var1 < format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
												var2 > format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
												lpid = ".$lpid." AND
												(jkel = '".$sex."' OR jkel is null  OR jkel ='') and is_del is not true
												AND $result BETWEEN coalesce(min,0) AND coalesce(max,90000000000)
									LIMIT 1";
			$nilai_ref = $base->dbgetone($cek_ref);
		}
		
		$min = $rs->fields['min'];
		$max = $rs->fields['max'];
		$ref = $rs->fields['ref'];
		$nref_choise = $rs->fields['nref_choise'];
		$note = $rs->fields['note'];
		
		if($min == '' && $max =='')
		{
			if($nref_choise==1)
				$nreff = 'Negatif';
			elseif($nref_choise==2)
				$nreff = 'Positif';
			elseif($nref_choise==3)
				$nreff = 'Reactive';
			elseif($nref_choise==4)
				$nreff = 'Non Reactive';
			else
				$nref = '';
		}
		elseif($min =='')
			$nreff = '< '.$max;
		elseif($max =='')
			$nreff = '> '.$min;
		elseif($min != '' && $max !='')
			$nreff = $min.' - '.$max;
		
		if($ref!='')
			$nreff = $note;
						
		if($tipe_hasil==3 || $tipe_hasil==4)	
		{									
			if($result==$nref_choise)
					$flag = 'Normal';		
			else 	
					$flag = 'Abnormal';		
		}
		else
		{					
			if($result=='' || ($min=='' && $max ==''))
					$flag = '';			
			elseif($result < $min)
					$flag = 'Rendah';			
			elseif($result > $max)
					$flag = 'Tinggi';				
			else 
					$flag = 'Normal';		
					
			if($nilai_ref!='')		
					$flag = $nilai_ref;
		}	
		
		if($flag=='Tinggi' || $flag=='Rendah' || $flag=='Abnormal')
			$flag = '<font color="red">'.$base->getLang($flag).'</font>';
		else	
			$flag = $base->getLang($flag);				
			
		$nreff = $min.'::'.$max.'::'.$base->getLang($nreff).'::'.$flag;
			
		return $nreff;
	
  }/*}}}*/

  function _insert_notification($base,$formPID,$toPID,$type)/*{{{*/
  {
      //if($type==1) $title =
      $title1 ="Konfirmasi Billing";
      $desc1  ="";
      $record['date'] = 'now()';
      $record['fromPID'] = $fromPID;
      $record['toPID'] = $toPID;
      $record['title'] = ''.$title.'';
      $record['desc'] = ''.$desc.'';
      $sql = "SELECT * FROM notification";
      $rs = $base->dbquery($sql);
      $sql_add = $base->db->getInsertSQL($rs,$record);
      $base ->dbQuery($sql_add);

  }/*}}}*/

  /** reguler bed atau extra bed ? */
  function get_jenisbed($base,$valfromdb)/*{{{*/
  {
    $sexes = array(
    '1' => $base->getLang('Reguler'),
    '2' => $base->getLang('Tambahan'),
    );
    return $sexes[$valfromdb];
  }/*}}}*/
  
  /*  Status isi dengan : 
              'NW' => New, 
              'RP' => Replace/Update, 
              'CA' => Cancel
  */
function _update_soap_file($base, $regpid, $odid)/*{{{*/
	{
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$path = $kcfg['basedir'].'soap/';
		$filename = $no_reg.'_'.$_SESSION['userdata']->pid.'.soap';
		$filename_saved = $no_reg.'_'.$_SESSION['userdata']->pid.'_'.$odid.'.soap.saved'; 
		$sql = "UPDATE ops_diagnosa_file SET modify_id=".$_SESSION['userdata']->pid.", modify_time=now(), soap_file='$filename_saved', odid={$odid} 
						WHERE regpid={$regpid} AND odid IS NULL AND soap_file='$filename'";
						
		//echo "<pre>$sql</pre>";
		//die();
		$ok  = $base->dbQuery($sql);
		
		//rename($path.$filename, $path.$filename_saved);
		
    
	
	}/*}}}*/

	function _write_asuhan_gizi_file($base, $data, $regpid)/*{{{*/
	{
		$sqli = array();
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
		$dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$doctor_id");
		
		
		
		$path = $kcfg['basedir'].'asuhan_gizi/';
    	$filename = $path.'message_id_log.txt';
    	$handle = fopen($filename, "r");
    	$msg_id = fread($handle, filesize($filename));
    	fclose($handle);
    
	    $msg_id += 1;
	    $handle = fopen($filename, "w");
	    $fw = fwrite($handle, $msg_id);
	    fclose($handle);
    
		$filename = $path.$no_reg.'_'.$_SESSION['userdata']->pid.'.asuhan_gizi';
		$filename_db = $no_reg.'_'.$_SESSION['userdata']->pid.'.asuhan_gizi';
		$now = date("YmdHis");    
    
		$msg_id = 'O01';
		$str = "[MSG] RM. $pid\n";		
		$str .= "asuhan_gizi_dt=".$now."\n";
		$str .= "asuhan_gizi_dokter=".$dokter."\n";
		$str .= $data;
    
		if (!$handle = fopen($filename, 'w')) 
		   $msg = "Cannot open file ($filename)";
		else if (fwrite($handle, $str) === FALSE) 
		  $msg = "Cannot write to file ($filename)";
		else
		  $msg = "Success, write asuhan gizi file";

		fclose($handle);
		
		$cek_file = $base->dbgetOne("select COUNT(regpid) from gizi_asuhan_gizi_file where asuhan_gizi_file='$filename_db'");
		if($cek_file == 0) 
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$sqli[0] = "INSERT INTO gizi_asuhan_gizi_file (regpid, asuhan_gizi_file, create_id, create_time) VALUES({$regpid},'$filename_db',".$_SESSION['userdata']->pid.",now())";
			 
			if(!empty($sqli) && is_array($sqli)) 
				{
					foreach($sqli as $k => $v) 
					{
						$rss = $base->dbQuery($v);
						if(!$rss) 
						{
							$errmsg = $base->db->errormsg();
							$base->db->rollBackTrans();
							break;
						}
					}
				}
	#die();			
				if($rss) 
				{
					$base->db->commitTrans();	
				}
				$base->kcfg['soft_error'] = false;
		}
	
	}/*}}}*/

	function _write_konseling_gizi_file($base, $data, $regpid)/*{{{*/
	{
		$sqli = array();
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
		$dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$doctor_id");		
		
		$path = $kcfg['basedir'].'asuhan_gizi/';
    	$filename = $path.'message_id_log.txt';
    	$handle = fopen($filename, "r");
    	$msg_id = fread($handle, filesize($filename));
    	fclose($handle);
    
	    $msg_id += 1;
	    $handle = fopen($filename, "w");
	    $fw = fwrite($handle, $msg_id);
	    fclose($handle);
    
		$filename = $path.$no_reg.'_'.$_SESSION['userdata']->pid.'.konseling_gizi';
		$filename_db = $no_reg.'_'.$_SESSION['userdata']->pid.'.konseling_gizi';
		$now = date("YmdHis");    
    
		$msg_id = 'O01';
		$str = "[MSG] RM. $pid\n";		
		$str .= "konseling_gizi_dt=".$now."\n";
		$str .= "konseling_gizi_dokter=".$dokter."\n";
		$str .= $data;
    
		if (!$handle = fopen($filename, 'w')) 
		   $msg = "Cannot open file ($filename)";
		else if (fwrite($handle, $str) === FALSE) 
		  $msg = "Cannot write to file ($filename)";
		else
		  $msg = "Success, write konseling gizi file";

		fclose($handle);
		
		$cek_file = $base->dbgetOne("select COUNT(regpid) from gizi_konseling_gizi_file where konseling_gizi_file='$filename_db'");
		if($cek_file == 0) 
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$sqli[0] = "INSERT INTO gizi_konseling_gizi_file (regpid, konseling_gizi_file, create_id, create_time) VALUES({$regpid},'$filename_db',".$_SESSION['userdata']->pid.",now())";
			 
			if(!empty($sqli) && is_array($sqli)) 
				{
					foreach($sqli as $k => $v) 
					{
						$rss = $base->dbQuery($v);
						if(!$rss) 
						{
							$errmsg = $base->db->errormsg();
							$base->db->rollBackTrans();
							break;
						}
					}
				}
	#die();			
				if($rss) 
				{
					$base->db->commitTrans();	
				}
				$base->kcfg['soft_error'] = false;
		}
	
	}/*}}}*/

	function _write_recall_gizi_file($base, $data, $regpid)/*{{{*/
	{
		$sqli = array();
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
		$dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$doctor_id");		
		
		$path = $kcfg['basedir'].'asuhan_gizi/';
    	$filename = $path.'message_id_log.txt';
    	$handle = fopen($filename, "r");
    	$msg_id = fread($handle, filesize($filename));
    	fclose($handle);
    
	    $msg_id += 1;
	    $handle = fopen($filename, "w");
	    $fw = fwrite($handle, $msg_id);
	    fclose($handle);
    
		$filename = $path.$no_reg.'_'.$_SESSION['userdata']->pid.'.recall_gizi';
		$filename_db = $no_reg.'_'.$_SESSION['userdata']->pid.'.recall_gizi';
		$now = date("YmdHis");    
    
		$msg_id = 'O01';
		$str = "[MSG] RM. $pid\n";		
		$str .= "recall_gizi_dt=".$now."\n";
		$str .= "recall_gizi_dokter=".$dokter."\n";
		$str .= $data;
    
		if (!$handle = fopen($filename, 'w')) 
		   $msg = "Cannot open file ($filename)";
		else if (fwrite($handle, $str) === FALSE) 
		  $msg = "Cannot write to file ($filename)";
		else
		  $msg = "Success, write recall gizi file";

		fclose($handle);
		
		$cek_file = $base->dbgetOne("select COUNT(regpid) from gizi_recall_gizi_file where recall_gizi_file='$filename_db'");
		if($cek_file == 0) 
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$sqli[0] = "INSERT INTO gizi_recall_gizi_file (regpid, recall_gizi_file, create_id, create_time) VALUES({$regpid},'$filename_db',".$_SESSION['userdata']->pid.",now())";
			 
			if(!empty($sqli) && is_array($sqli)) 
				{
					foreach($sqli as $k => $v) 
					{
						$rss = $base->dbQuery($v);
						if(!$rss) 
						{
							$errmsg = $base->db->errormsg();
							$base->db->rollBackTrans();
							break;
						}
					}
				}
	#die();			
				if($rss) 
				{
					$base->db->commitTrans();	
				}
				$base->kcfg['soft_error'] = false;
		}
	
	}/*}}}*/

	function _write_skinning_must_gizi_file($base, $data, $regpid)/*{{{*/
	{
		$sqli = array();
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
		$dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$doctor_id");		
		
		$path = $kcfg['basedir'].'asuhan_gizi/';
    	$filename = $path.'message_id_log.txt';
    	$handle = fopen($filename, "r");
    	$msg_id = fread($handle, filesize($filename));
    	fclose($handle);
    
	    $msg_id += 1;
	    $handle = fopen($filename, "w");
	    $fw = fwrite($handle, $msg_id);
	    fclose($handle);
    
		$filename = $path.$no_reg.'_'.$_SESSION['userdata']->pid.'.skinning_must_gizi';
		$filename_db = $no_reg.'_'.$_SESSION['userdata']->pid.'.skinning_must_gizi';
		$now = date("YmdHis");    
    
		$msg_id = 'O01';
		$str = "[MSG] RM. $pid\n";		
		$str .= "skinning_must_gizi_dt=".$now."\n";
		$str .= "skinning_must_gizi_dokter=".$dokter."\n";
		$str .= $data;
    
		if (!$handle = fopen($filename, 'w')) 
		   $msg = "Cannot open file ($filename)";
		else if (fwrite($handle, $str) === FALSE) 
		  $msg = "Cannot write to file ($filename)";
		else
		  $msg = "Success, write skinning must gizi file";

		fclose($handle);
		
		$cek_file = $base->dbgetOne("select COUNT(regpid) from gizi_skinning_must_gizi_file where skinning_must_gizi_file='$filename_db'");
		if($cek_file == 0) 
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$sqli[0] = "INSERT INTO gizi_skinning_must_gizi_file (regpid, skinning_must_gizi_file, create_id, create_time) VALUES({$regpid},'$filename_db',".$_SESSION['userdata']->pid.",now())";
			 
			if(!empty($sqli) && is_array($sqli)) 
				{
					foreach($sqli as $k => $v) 
					{
						$rss = $base->dbQuery($v);
						if(!$rss) 
						{
							$errmsg = $base->db->errormsg();
							$base->db->rollBackTrans();
							break;
						}
					}
				}
	#die();			
				if($rss) 
				{
					$base->db->commitTrans();	
				}
				$base->kcfg['soft_error'] = false;
		}
	
	}/*}}}*/
	
	function _write_soap_file($base, $diagnosa, $regpid)/*{{{*/
	{
		$sqli = array();
		$no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
		$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
		$dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$doctor_id");
		
		
		
		$path = $kcfg['basedir'].'soap/';
    $filename = $path.'message_id_log.txt';
    $handle = fopen($filename, "r");
    $msg_id = fread($handle, filesize($filename));
    fclose($handle);
    
    $msg_id += 1;
    $handle = fopen($filename, "w");
    $fw = fwrite($handle, $msg_id);
    fclose($handle);
    
    $filename = $path.$no_reg.'_'.$_SESSION['userdata']->pid.'.soap';
		$filename_db = $no_reg.'_'.$_SESSION['userdata']->pid.'.soap';
    $now = date("YmdHis");
    
    //$msg_id = 'O'.str_pad($msg_id,2,'0', STR_PAD_LEFT);
    $msg_id = 'O01';
		$str = "[MSG] RM. $pid\n";
    //$str .= "message_id=".$msg_id."\n";
    $str .= "soap_dt=".$now."\n";
		$str .= "soap_dokter=".$dokter."\n";
    $str .= $diagnosa;
    
    if (!$handle = fopen($filename, 'w')) 
       $msg = "Cannot open file ($filename)";
    else if (fwrite($handle, $str) === FALSE) 
      $msg = "Cannot write to file ($filename)";
    else
      $msg = "Success, write soap file";

    fclose($handle);
		
		$cek_file = $base->dbgetOne("select COUNT(regpid) from ops_diagnosa_file where soap_file='$filename_db'");
		if($cek_file == 0) 
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$sqli[0] = "INSERT INTO ops_diagnosa_file (regpid, soap_file, create_id, create_time) VALUES({$regpid},'$filename_db',".$_SESSION['userdata']->pid.",now())";
			 
			if(!empty($sqli) && is_array($sqli)) 
				{
					foreach($sqli as $k => $v) 
					{
						$rss = $base->dbQuery($v);
						if(!$rss) 
						{
							$errmsg = $base->db->errormsg();
							$base->db->rollBackTrans();
							break;
						}
					}
				}
	#die();			
				if($rss) 
				{
					$base->db->commitTrans();	
				}
				$base->kcfg['soft_error'] = false;
		}
	
	}/*}}}*/

  function _write_sysmax_file($base, $locid, $status,$from='')/*{{{*/
  {
	 // if($this->S['userdata']->pid == 1) $base->db->debug = true;
	 $sqlOLD15082020 = "SELECT CASE WHEN b.pid=0 THEN '00' ELSE format_rm(b.pid) END as pid,
                CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END as pname,
                CASE WHEN b.pid=0 THEN b.alamat_bebas ELSE array_to_string(ARRAY[c.addr_str,c.addr_city,c.addr_zip,c.addr_province],'^') END as address,
                CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END AS ptype,
                CASE WHEN b.pid=0 THEN to_char(b.lahir_bebas, 'yyyymmdd')||'000000' ELSE to_char(c.date_birth, 'yyyymmdd')||'000000' END as birth_dt,
                  CASE WHEN (CASE WHEN b.pid=0 THEN b.sex_bebas ELSE c.sex END) = 'm' THEN 1 ELSE 2 END AS sex,
                  a.locid as ono, '' as Lno, --to_char(a.order_date, 'yyyymmddHH24MISS') as request_dt,
                  to_char(a.valid_date, 'yyyymmddHH24MISS') as request_dt,
                  CASE WHEN b.is_inpatient='f' THEN d.did||'^'||d.name_short ELSE h.hcid||'^'||h.class_name END AS source,
                CASE WHEN b.pid<>0 THEN a.doctor_id||'^'||e.name_real
                WHEN b.referrer_internal_dr<>0 THEN b.referrer_internal_dr||'^'||i.name_real
              ELSE 'DL^'||b.referrer_name END as clinician,
                  --g.room_nr as room_no,
--                  CASE WHEN b.is_inpatient = 'f' THEN 'RAJAL' ELSE g.room_prefix END AS room_no,
                                     CASE WHEN b.is_inpatient = 'f' THEN 'RAJAL' ELSE 'R'||g.hrid||'^'||g.room_prefix||g.room_nr END AS room_no,
                  CASE WHEN a.status='on' THEN 'U' ELSE 'R' END  as priority,
                                  --0 as pstatus,
                                  (SELECT CASE WHEN w.is_cito = 't' THEN 1 ELSE 0 END as is_cito FROM laboratory_order_chem_detail w LEFT JOIN laboratory_param s ON w.lpid=s.lpid where w.locid=a.locid and w.lpid_parent IS NULL and COALESCE(persentase_pengurang_tarif,-1) < 0 LIMIT 1) as pstatus,
                  '' as comment, b.no_reg as visitno,
                  ARRAY_TO_STRING(ARRAY(SELECT x.lpid FROM laboratory_order_chem_detail x LEFT JOIN laboratory_param y ON x.lpid=y.lpid where x.locid=a.locid and x.lpid_parent IS NULL  and COALESCE(persentase_pengurang_tarif,-1) < 0),'~') as order_testid
                ,c.title as title
                  ,(CASE WHEN b.pid=0 THEN b.mobile_nr_bebas ELSE c.mobile_nr END) as mobile_nr
                  ,(CASE WHEN b.pid=0 THEN b.kabupaten_bebas ELSE c.kabupaten END) as kota,a.diag_klinik as diagnosa,(CASE WHEN b.ifirm_id = 0 OR b.ifirm_id is NULL THEN 'Umum' ELSE j.ifirm_name END) as penjamin
        FROM laboratory_order_chem a
              LEFT JOIN person e ON (a.doctor_id=e.pid),
              regpatient b
              LEFT JOIN department d ON (d.did=b.current_dept_nr)
              LEFT JOIN hotel_bed f ON (f.hbid=b.current_bed_nr)
              LEFT JOIN hotel_room g ON (g.hrid=f.hrid)
                        LEFT JOIN hotel_class h ON (h.hcid=g.hcid)
              LEFT JOIN person c ON (b.pid=c.pid)
              LEFT JOIN person i ON (i.pid=b.referrer_internal_dr)
              LEFT JOIN insurance_firm j ON j.ifirm_id = b.ifirm_id
              WHERE a.regpid=b.regpid AND a.locid=".$locid."";

  	$sql = "SELECT CASE WHEN b.pid=0 THEN '00' ELSE format_rm(b.pid) END as pid, 
                CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END as pname, 
                --CASE WHEN b.pid=0 THEN b.alamat_bebas ELSE array_to_string(ARRAY[c.addr_str,c.addr_city,c.addr_zip,c.addr_province],' ') END as address,
								--CASE WHEN b.pid=0 THEN b.alamat_bebas ELSE c.addr_str1 END as address, 
								CASE WHEN b.pid=0 THEN b.alamat_bebas||'^'||(CASE WHEN b.ifirm_id = 0 OR b.ifirm_id is NULL THEN 'Umum' ELSE j.ifirm_name END)||'^'||a.locid||'^'||b.mobile_nr_bebas ELSE COALESCE(c.addr_ktp,COALESCE(c.addr_str1,c.addr_str))||'^'||(CASE WHEN b.ifirm_id = 0 OR b.ifirm_id is NULL THEN 'Umum' ELSE j.ifirm_name END)||'^'||a.locid||'^'||COALESCE(c.mobile_nr,c.mobile_nr1) END as address,
              	CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END AS ptype,
                CASE WHEN b.pid=0 THEN to_char(b.lahir_bebas, 'yyyymmdd')||'000000' ELSE to_char(c.date_birth, 'yyyymmdd')||'000000' END as birth_dt,
                  CASE WHEN (CASE WHEN b.pid=0 THEN b.sex_bebas ELSE c.sex END) = 'm' THEN 1 ELSE 2 END AS sex,
                  a.locid as ono, '' as Lno, --to_char(a.order_date, 'yyyymmddHH24MISS') as request_dt,
                  to_char(a.valid_date, 'yyyymmddHH24MISS') as request_dt,
                  CASE WHEN b.is_inpatient='f' AND d.did IN (27) THEN 'MCU'||j.ifirm_code||'^'||(CASE WHEN b.pid = 0 THEN b.subgroup ELSE COALESCE(j.ifirm_name,'Pribadi') END) 
				  -- penambahan kondisi penyesuaian kode di LIS
				  WHEN b.is_inpatient = 'f' AND d.did NOT IN (27) 
  				THEN (CASE WHEN d.did = 205 THEN 45 ELSE d.did END) || '^' || d.name_short
   				ELSE '9' || g.hrid || '^' || g.room_prefix END AS source,
				-- end penyesuaian
				  --WHEN b.is_inpatient='f' AND d.did NOT IN (27) THEN d.did||'^'||d.name_short ELSE '9'||g.hrid||'^'||g.room_prefix END AS source, 
  		--CASE WHEN b.pid<>0 THEN a.doctor_id||'^'||e.name_real 
          	--WHEN b.referrer_internal_dr<>0 THEN b.referrer_internal_dr||'^'||i.name_real
	      --ELSE 'DL^'||b.referrer_name END as clinician, 
		CASE WHEN a.doctor_id IS NULL THEN '0'||'^'||'Px Bebas' ELSE a.doctor_id||'^'||e.name_real END as clinician,
                  --g.room_nr as room_no, 
--                  CASE WHEN b.is_inpatient = 'f' THEN 'RAJAL' ELSE g.room_prefix END AS room_no,
		                     CASE WHEN b.is_inpatient = 'f' THEN 'RAJAL' ELSE 'R'||g.hrid||'^'||g.room_prefix||g.room_nr END AS room_no,
              --    CASE WHEN a.status='on' OR b.current_dept_nr = 18 THEN 'U' ELSE 'R' END  as priority, 
				  0 as pstatus,
				  --(SELECT CASE WHEN w.is_cito = 't' THEN 1 ELSE 0 END as is_cito FROM laboratory_order_chem_detail w LEFT JOIN laboratory_param s ON w.lpid=s.lpid where w.locid=a.locid and w.lpid_parent IS NULL and w.is_cito IS TRUE LIMIT 1) as pstatus,
--									  COALESCE((SELECT CASE WHEN w.is_cito = 't' THEN 'U' ELSE 'R' END as is_cito FROM laboratory_order_chem_detail w LEFT JOIN laboratory_param s ON w.lpid=s.lpid where w.locid=a.locid and w.lpid_parent IS NULL and w.is_cito IS TRUE LIMIT 1),'R') as priority,
					(CASE WHEN b.current_dept_nr = 18 THEN 'U' ELSE COALESCE((SELECT CASE WHEN w.is_cito = 't' THEN 'U' ELSE 'R' END as is_cito 
FROM laboratory_order_chem_detail w 
LEFT JOIN laboratory_param s ON w.lpid=s.lpid where w.locid=a.locid 
and w.lpid_parent IS NULL and w.is_cito IS TRUE LIMIT 1),'R') END) as priority,
                  regexp_replace(a.diag_klinik, E'[\\n\\r]+', ' ', 'g' ) as comment, b.no_reg as visitno, 
                  ARRAY_TO_STRING(ARRAY(SELECT x.lpid FROM laboratory_order_chem_detail x LEFT JOIN laboratory_param y ON x.lpid=y.lpid where x.locid=a.locid and x.lpid_parent IS NULL  and COALESCE(persentase_pengurang_tarif,-1) < 0),'~') as order_testid_tera,
							ARRAY_TO_STRING(ARRAY(SELECT y.kode_lis FROM laboratory_order_chem_detail x LEFT JOIN laboratory_param y ON x.lpid=y.lpid where x.locid=a.locid and x.lpid_parent IS NULL  and COALESCE(persentase_pengurang_tarif,-1) < 0),'~') as order_testid
		,c.title as title
                  ,(CASE WHEN b.pid=0 THEN b.mobile_nr_bebas ELSE c.mobile_nr END) as mobile_nr
                  ,(CASE WHEN b.pid=0 THEN b.kabupaten_bebas ELSE c.kabupaten END) as kota,'' as diagnosa,(CASE WHEN b.ifirm_id = 0 OR b.ifirm_id is NULL THEN 'Umum' ELSE j.ifirm_name END) as penjamin
        FROM laboratory_order_chem a
              LEFT JOIN person e ON (a.doctor_id=e.pid),
              regpatient b
              LEFT JOIN department d ON (d.did=b.current_dept_nr)
              LEFT JOIN hotel_bed f ON (f.hbid=b.current_bed_nr)
              LEFT JOIN hotel_room g ON (g.hrid=f.hrid)
  		        LEFT JOIN hotel_class h ON (h.hcid=g.hcid)
              LEFT JOIN person c ON (b.pid=c.pid)
              LEFT JOIN person i ON (i.pid=b.referrer_internal_dr)
              LEFT JOIN insurance_firm j ON j.ifirm_id = b.ifirm_id
              WHERE a.regpid=b.regpid AND a.locid=".$locid."";
  	$rs = $base->dbQuery($sql);
   	 
    $data_str = "";
    foreach($rs->fields as $k => $v)
    {
      if(!is_numeric($k))
      {
        $data_str .= $k.'='.$v."\n";
      }
    }
    $lab_order = $rs->fields['ono'];
  //  var_dump(KCFG_BASEDIR);
//    die;
		if($from == 'modul_pasien'){
      $path = '/var/www/teramedikv5/sysmex/';
    }else{
      $path = $base->kcfg['basedir'].'sysmex/';
    }
//    $path = $kcfg['basedir'].'sysmex/';
    #if($_SESSION['userdata']->pid == 2) $path = $kcfg['basedir'].'sysmex_23112010/'; 
	//$path = $kcfg['basedir'].'sysmex_tmp/';
    //get_message_id
//		myprint_r($data_str);die();
    $filename = $path.'message_id_log.log';
    $handle = fopen($filename, "r");
    $msg_id = fread($handle, filesize($filename));
    fclose($handle);
    
    $msg_id += 1;
    $handle = fopen($filename, "w");
    $fw = fwrite($handle, $msg_id);
    fclose($handle);
    
    $filename = $path.$lab_order.'.txt';
    $now = date("YmdHis");

    # kalo masih ada file NW jangan update jadi RP, NW aja biar diambil dulu sama LIS nya
    if(file_exists($filename)){
	$existing = file_get_contents($filename);
	if (preg_match('/order_control=(\w+)/', $existing, $m)) {
		if ($m[1] === 'NW') {
			$status = 'NW';
		}
	}
    }

    //$msg_id = 'O'.str_pad($msg_id,2,'0', STR_PAD_LEFT);
    $msg_id = 'O01';
	$str = "[MSH]\n";
    $str .= "message_id=".$msg_id."\n";
    $str .= "message_dt=".$now."\n";
    $str .= "version=2.3\n";
    $str .= "[OBR]\n";
    $str .= "order_control=".$status."\n";
    $str .= $data_str;
    $str .= "[END]";

    if (!$handle = fopen($filename, 'w')) 
       $msg = "Cannot open file ($filename)";
    else if (fwrite($handle, $str) === FALSE) 
      $msg = "Cannot write to file ($filename)";
    else
      $msg = "Success, write sysmax file";

 //    if($this->S['userdata']->pid == 1 ) echo $str . '<br><br>' . $msg; die();

    fclose($handle);

    /*if($from == 'modul_pasien'){
      $path1 = '/var/www/teramedikv5/sysmex/';
    }else{
    	$path1 = $base->kcfg['basedir'].'sysmex/';
    }
    //if($_SESSION['userdata']->pid == 2) $path = $kcfg['basedir'].'sysmex_23112010/';
        //$path = $kcfg['basedir'].'sysmex_tmp/';
    //get_message_id
    $filename1 = $path1.'message_id_log.log';
    $handle1 = fopen($filename1, "r");
    $msg_id1 = fread($handle1, filesize($filename1));
    fclose($handle1);
    $msg_id1 += 1;
    $handle1 = fopen($filename1, "w");
    $fw1 = fwrite($handle1, $msg_id1);
    fclose($handle1);

    $filename1 = $path1.$lab_order.'.txt';
    $now = date("YmdHis");
    //$msg_id = 'O'.str_pad($msg_id,2,'0', STR_PAD_LEFT);
		    $msg_id1 = 'O01';
        $str = "[MSH]\n";
    $str .= "message_id=".$msg_id1."\n";
    $str .= "message_dt=".$now."\n";
    $str .= "version=2.3\n";
    $str .= "[OBR]\n";
    $str .= "order_control=".$status."\n";
    $str .= $data_str;
    $str .= "[END]";
//		echo $str;
//		die($status);
    if (!$handle1 = fopen($filename1, 'w'))
       $msg = "Cannot open file ($filename1)";
    else if (fwrite($handle1, $str) === FALSE)
      $msg = "Cannot write to file ($filename1)";
    else
      $msg = "Success, write sysmax file";

    fclose($handle1);*/
    //die(); 
	return $msg;
    
  }/*}}}*/

  function _check_bill_status($base, $pid)/*{{{*/
  {
	$msg = '<div class="messages danger"> <i class="fa fa-warning"></i> Pasien masih memiliki tagihan atau pembayaran yang belum diselesaikan. Silahkan hubungi bagian kasir.</div>';

	// check unbill 
	$cek = $base->dbgetone("SELECT a.bprid 
							FROM bill_patient_row a
								 JOIN regpatient b ON a.regpid = b.regpid
							WHERE a.bpid IS NULL AND b.pid = ".$pid."
                AND b.reg_date::date < now()::date
                AND b.is_inpatient IS FALSE
							LIMIT 1");
	if($cek > 0) 
		return array('status' => 't', 'msg' => $msg);

	// cek pembayaran
	$cek = $base->dbgetone("SELECT a.bpid 
							FROM bill_patient a
								 JOIN regpatient b ON a.regpid = b.regpid
							WHERE a.is_closed IS NOT TRUE AND b.pid = ".$pid."
							LIMIT 1");
							
	if($cek > 0) 
		return array('status' => 't', 'msg' => $msg);

	return array('status' => 'f', 'msg' => '');
  }/*}}}*/

  function _get_sysmex_file($pid, $locid)/*{{{*/
  {
    $pdf_href = "";
    $path = $kcfg['basedir'].'sysmex/pdf/';
    // $prefix = ($pid == '0') ? '00_' : $this->get_medical_record_id($pid) .'_';
    $prefix = ($pid == '0') ? '00_' : $pid;
    // $filename = $prefix . $locid.'.PDF';
    $filename = $locid.'.PDF';
    if(file_exists($path.$filename))
    {
      $pdf_href = $path.$filename;
    }
    
    return $pdf_href;
    
  }/*}}}*/

  function myutime()/*{{{*/
  {
    $time = explode( " ", microtime());
    $usec = (double)$time[0];
    $sec = (double)$time[1];
    return $sec + $usec;
  }/*}}}*/

	
	function _is_perawat($base, $pid)
	{
		$sql = "SELECT COUNT(empid)
						FROM emp a,
						person b
						WHERE a.pid = b.pid AND
						b.is_nurse = true AND b.pid = $pid";
		$ada = $base->dbGetOne($sql);
		if($ada>0) return 't';		
	}
	
	function _is_doctor($base, $pid)
	{
		$sql = "SELECT COUNT(empid)
						FROM emp a,
						person b
						WHERE a.pid = b.pid AND
						b.is_doctor = true AND b.pid = $pid";
		$ada = $base->dbGetOne($sql);
		if($ada>0) return 't';		
	}
	
	function _get_nilai_normal2($base,$regpid,$lpid,$tipe_hasil,$result)/*{{{*/
	{
		$sql = "SELECT now() AS verify_time, 
		
							 (case when b.pid = 0 then
									extract(year from age(now(),b.lahir_bebas))
								else
									extract(day from age(now(),c.date_birth))
								end) as day_age,
								
							 (case when b.pid = 0 then
									extract(year from age(now(),b.lahir_bebas))
								else
									extract(month from age(now(),c.date_birth))
								end) as month_age,
								
							 (case when b.pid = 0 then
									extract(year from age(now(),b.lahir_bebas))
								else
									extract(year from age(now(),c.date_birth))
								end) as year_age, 
								
							 (case when b.pid = 0 then
									b.sex_bebas
								else
									c.sex
								end) as sex
																
								--c.sex								
				FROM regpatient b, person c						
				WHERE b.pid = c.pid AND b.regpid = ".$regpid;
                
		$rs = $base->dbquery($sql);
		
		$verify_time	= $rs->fields['verify_time'];
		$sex			= $rs->fields['sex'];
		$day_age		= $rs->fields['day_age'];
		$month_age		= $rs->fields['month_age'];
		$year_age		= $rs->fields['year_age'];
		
		if($verify_time == '' || $sex=='' || $day_age== '' || $month_age=='' || $year_age=='')
		{
			$nreff == '*';
		}
		else
		{
			$sql = "SELECT min, max , ref, note, nref_choise, nref_text
							FROM lab_param_nreff 
							WHERE (CASE WHEN format_age_to_int(".$day_age.",".$month_age.",".$year_age.") = 0  THEN 
										   var1 <= format_age_to_int(".$day_age.",".$month_age.",".$year_age.")
										ELSE 
											var1 < format_age_to_int(".$day_age.",".$month_age.",".$year_age.")
										END) 
								AND
										var2 > format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
										lpid = ".$lpid." AND
										(jkel = '".$sex."' OR jkel is null  OR jkel ='') and is_del is not true
							LIMIT 1"; 
							
			$rs  = $base->dbquery($sql);
					
			if($result!='')
			{
				$result= floatval($result);
				$cek_ref = "SELECT ref
										FROM lab_param_nreff 
										WHERE (CASE WHEN format_age_to_int(".$day_age.",".$month_age.",".$year_age.") = 0 THEN
													var1 <= format_age_to_int(".$day_age.",".$month_age.",".$year_age.")
													ELSE
													var1 < format_age_to_int(".$day_age.",".$month_age.",".$year_age.")
											  END) AND
													var2 > format_age_to_int(".$day_age.",".$month_age.",".$year_age.") AND
													lpid = ".$lpid." AND
													(jkel = '".$sex."' OR jkel is null  OR jkel ='') and is_del is not true
													AND $result BETWEEN coalesce(min,0) AND coalesce(max,90000000000)
										LIMIT 1";
				$nilai_ref = $base->dbgetone($cek_ref);
			}
			
			$min = $rs->fields['min'];
			$max = $rs->fields['max'];
			$ref = $rs->fields['ref'];
			$nref_choise = $rs->fields['nref_choise'];
			$note = $rs->fields['note'];
			$nref_text = $rs->fields['nref_text'];
			$tipe_hasil = $base->dbGetOne("select tipe_hasil from  laboratory_param  where lpid = {$lpid}");
			
			if($min == '' && $max =='')
			{
				if($nref_choise=='0' OR $nref_choise=='5')
					$nreff = 'Normal';
				elseif($nref_choise==1)
					$nreff = 'Negative';
				elseif($nref_choise==2)
					$nreff = 'Positive';
				elseif($nref_choise==3)
					$nreff = 'Reactive';
				elseif($nref_choise==4)
					$nreff = 'Non Reactive';
				else
					$nreff = '';
			}
			elseif($min =='')
				$nreff = '< '.$max;
			elseif($max =='')
				$nreff = '> '.$min;
			elseif($min != '' && $max !='')
				$nreff = $min.' - '.$max;
			
			if($ref!='')
				$nreff = $note;
							
			if($tipe_hasil==3 || $tipe_hasil==4)	
			{									
				if($result==$nref_choise)
						$flag = 'Normal';		
				else 	
						$flag = 'Abnormal';		
			}
			else if ($tipe_hasil==2) 
			{
				$nreff= $nref_text;
			}
			else
			{					
				if($result=='' || ($min=='' && $max ==''))
						$flag = '';			
				elseif($result < $min)
						$flag = 'Rendah';			
				elseif($result > $max)
						$flag = 'Tinggi';				
				else 
						$flag = 'Normal';		
						
				if($nilai_ref!='')		
						$flag = $nilai_ref;
			}	
			
			if($flag=='Tinggi' || $flag=='Rendah' || $flag=='Abnormal')
				$flag = '<font color="red">'.$base->getLang($flag).'</font>';
			else	
				$flag = $base->getLang($flag);				
				
			$nreff = $min.'::'.$max.'::'.$base->getLang($nreff).'::'.$flag.'::'.$note;
		}
		return $nreff;
	
	}/*}}}*/
  
	function _get_flagging($base,$lpid,$tipe_hasil,$nilai_normal,$result)/*{{{*/
    {	
        $flag ='';
        $nilai_normal = trim($nilai_normal);
        $result = trim($result);
		$nilai_normal = (substr($nilai_normal,0,1)=='-')?'*'.substr($nilai_normal,1):$nilai_normal;
		//echo $nilai_normal;
        //$nilai_normall = (substr($nilai_normal,3,1)=='-')?'*'.substr($nilai_normal,1):$nilai_normal;
		
		//echo $nilai_normall."<>";
		//echo substr($nilai_normal,1,1);
		//$nilai_normal = substr(
        $cek_between = strpos(trim($nilai_normal,'-'),'-');
		//echo strpos($nilai_normal,'-');
        $cek_lebih_besar = substr_count($nilai_normal,'>');
        $cek_kurang_dari = substr_count($nilai_normal,'<');
		
        
        if($tipe_hasil==1) //angka
        {	 
            #var_dump($nilai_normal,$cek_between);
            if($cek_between==true)
            {	
                $data = explode('-',$nilai_normal);
                
                $nilai_min = trim(str_replace('*','-',$data[0]));
                //var_dump($nilai_min);
                $nilai_max = trim(str_replace('*','-',$data[1])); 
                
                if(is_numeric($result) AND is_numeric($nilai_min) AND is_numeric($nilai_max) AND count($data)==2)
                {	//echo $nilai_max.'masuk<br>';
                    if($result<=$nilai_max AND $result>=$nilai_min) 
                        $flag ='';
                    else 
                        $flag ='*';
                }
                
            }
            elseif($cek_lebih_besar==true)
            {
				
                $data = explode('>',$nilai_normal);
                
                $nilai = trim($data[1]);
                
                if(is_numeric($nilai) AND count($data)==2)
                {
                    if($result>$nilai)
                        $flag ='';
                    else
                        $flag ='*';
                }
                
            }
            elseif($cek_kurang_dari==true)
            {
              
                $data = explode('<',$nilai_normal);
                
                $nilai = trim($data[1]);
                 
                if(is_numeric($nilai) AND count($data)==2)
                {	 
                    if($result<$nilai)
                        $flag ='';
					else
                        $flag ='*';
						
                }
                
            }
        }
        elseif($tipe_hasil==3)//Negative Positive
        {
            if($result[0]==$nilai_normal[0] || $result[0]=='')
                $flag = '';
            else
                $flag = '*';
        }
        elseif($tipe_hasil==4) //Reactive Non Reactive
        {
            if($result[0]==$nilai_normal[0] || $result[0]=='')
                $flag = '';
            else
                $flag = '*';
        }
       
        return $flag;
    }/*}}}*/
	
	// default untuk rawat jalan
	function _get_data_department($base, $is_del='f', $dept_type='0', $admit_outpatient=NULL)/*{{{*/
	{
		if($admit_outpatient) $addsql = " and admit_outpatient='{$admit_outpatient}'";
		$sql = "select name_formal, did from department where is_del='{$is_del}' and dept_type='{$dept_type}' {$addsql} order by upper(name_formal)";
		$rs = $base->dbQuery($sql);
		return $rs;
	}/*}}}*/

    function _lock_sql(&$base,$kode_gk)
    {
        if($kode_gk==''){ //??!!!
            $base->db->debug =true;
        }        
            $sqllock        = $base->dbGetOne("select * from mst_otoritas_d WHERE kode_otoritas_d='".$kode_gk."' FOR UPDATE");
    }

     function get_medical_record_old_rm($pid)/*{{{*/
  	{
		global $base;

		    if ($pid === null) {
		        $ret = '-';
		    } elseif ($pid == 0) {
		        $ret="-";
		    } else {
		      $str = str_pad($pid, 8, "0", STR_PAD_LEFT);
		      $ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2) .'-'. substr($str,6,2);
		      if (strlen($str) > 8)
		  {
		  $ret .= substr($str,8); 
		  } 
		    }
		    
		$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
		if($rm_code != '0')
		{
		$kode_rm = $rm_code.'-';
		}
		else
		{
		$kode_rm='';
		}

		    $ret = $kode_rm.''.$ret; //khusus kedoya
		//$ret= '9000-'.$ret;
		return $ret;
  }/*}}}*/
	
    // generate no resep untuk farmasi dan obat ruangan
    function _get_next_noresep (&$base, $regpid = 0) /*{{{*/
    {
      $no_resep = array(
        // Khusus Pasien Rawat Inap / Inpatient
        $base->getLang('RANAP') => array(
          'kode'    => 'RI',
          'length'  => 11,
        ),

        // Khusus Pasien Rawat Jalan / Outpatient
        $base->getLang('RAJAL') => array(
          'kode'    => 'RJ',
          'length'  => 11,
        ),

        // Khusus Pasien Rawat Darurat / UGD / Emergency
        $base->getLang('UGD') => array(
          'kode'    => 'RD',
          'length'  => 11,
        ),

        // Khusus Pasien OTC / Pasien Luar / Pasien Bebas
        $base->getLang('OTC') => array(
          'kode'    => 'RB',
          'length'  => 11,
        ),
      );

      $def_ugd = $base->dbGetone("SELECT did FROM department WHERE dept_code = 'ugd'");
      if ($def_ugd == '') $def_ugd = 18;

      $sql = "SELECT (CASE WHEN is_inpatient = 't' THEN 'RANAP'
                      WHEN is_inpatient = 'f' AND current_dept_nr = $def_ugd THEN 'UGD'
                      WHEN is_inpatient = 'f' AND pid = 0 THEN 'OTC'
                      ELSE 'RAJAL' END) AS kode
                    FROM regpatient
                    WHERE regpid = ".$regpid;
      $kode_reg = $base->dbGetone($sql);
      if ($kode_reg == '') $kode_reg = 'OTC';

      $kode_resep = $no_resep[$kode_reg]['kode'];
      $length_resep = $no_resep[$kode_reg]['length'];
      $strkode = $kode_resep.date('Ymd');

      $no_resep = $base->dbGetOne("SELECT MAX(SUBSTR(no_resep, $length_resep)) AS kode FROM transaksi WHERE no_resep LIKE '$strkode%'");

      if ($no_resep == '') $getKode = $strkode.'00001';
      else
      {
        $no_resep = @intval($no_resep) + 1;
        $getKode = $strkode.(str_pad($no_resep, 5, 0, STR_PAD_LEFT));
      }

      return $getKode;
    } /*}}}*/

    function _get_combo_lokasi(&$base,$lokasi,$name,$cek = false)
    {
    	# komponen lokasi 

    	if($cek == true)
    	{
    		$sq_lo = "SELECT * FROM ((SELECT distinct lower(trim(location)) as lokasi FROM gl_fixed_asset
	              where (lower(trim(location)) is not null or lower(trim(location)) <> '')
	              group by lower(trim(location))
	              order by lower(trim(location))) UNION ALL
	              	 (SELECT '-- ISI MANUAL --' as lokasi)) x";
    	}
    	else
    	{
    		
	    // $sq_lo = "SELECT distinct lower(trim(location)) as lokasi FROM gl_fixed_asset
	    //           where (lower(trim(location)) is not null or lower(trim(location)) <> '')
	    //           group by lower(trim(location))
	    //           order by lower(trim(location))";
        $sq_lo = "SELECT * FROM (
                (SELECT '' as lokasi)
                UNION ALL
                (SELECT distinct lower(trim(location)) as lokasi FROM gl_fixed_asset
                where (lower(trim(location)) is not null or lower(trim(location)) <> '')
                group by lower(trim(location))
                order by lower(trim(location)))
                   ) x";
    	}

	    $rl    = $base->dbQuery($sq_lo);
	    
	    if($cek == true)
	    {
	    $lok = "<select name='".$name."' class='textbox' id='".$name."' onChange='cek_manual(this)'>";

	    }
	    else
	    {
	    $lok = "<select name='".$name."' class='textbox' id='".$name."'>";
	    	
	    }

	    $clok = "";
	    while(!$rl->EOF)
	    {
	        if($lokasi == $rl->fields['lokasi'])
	        {
	          $clok = 'selected="selected"';
	        }
	        else
	        {
	          $clok = '';
	        }

	        $lok .= "<option value='".$rl->fields['lokasi']."' ".$clok.">".(ucwords($rl->fields['lokasi']))."</option>";

	        $rl->movenext();
	    }
	    $lok .= "</select>";

   		 # end komponen lokasi


	    return $lok;
    }

    function _get_akses_jenis_barang ($base, $jenis_barang = '', $from = '') /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$userid = $_SESSION['userdata']->pid;

		if ($userid == 1 || $_SESSION['userdata']->is_admin == 't') // Khusus Admin & is_admin Bisa Lihat Semua
		{
			$hasil = array();
			$hasil['all'] = 'all';
			$hasil['t'] = 't';
			$hasil['f'] = 'f';
		}
		else
		{
			$use_hak_akses_jenis_barang = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'use_hak_akses_jenis_barang'");
			if ($use_hak_akses_jenis_barang == 't') {
				$data_jenis_barang = $base->dbGetone("SELECT jenis_barang FROM web_users WHERE pid = ".$userid);
				$hasil = unserialize($data_jenis_barang);

				if (!is_array($hasil))
					$hasil = array();
			} else {
				$hasil = array();
				$hasil['all'] = 'all';
				$hasil['t'] = 't';
				$hasil['f'] = 'f';
			}

			if ($from != 'pharmacy_depot') {
				$hasil = array();
				$hasil['all'] = 'all';
				$hasil['t'] = 't';
				$hasil['f'] = 'f';
			}
		}

		return $hasil;
	} /*}}}*/


	
	function format_romawi($integer, $upcase = true) 
	{ 
		$table = array('M'=>1000, 'CM'=>900, 'D'=>500, 'CD'=>400, 'C'=>100, 'XC'=>90, 'L'=>50, 'XL'=>40, 'X'=>10, 'IX'=>9, 'V'=>5, 'IV'=>4, 'I'=>1); 
		$return = ''; 
		while($integer > 0) 
		{ 
			foreach($table as $rom=>$arb) 
			{ 
				if($integer >= $arb) 
				{ 
					$integer -= $arb; 
					$return .= $rom; 
					break; 
				} 
			} 
		} 

		return $return;
	}

	function _get_tpl ($tname, $language)
	{
		if ($language == '') $language = $_SESSION['language'];

		$f = KCFG_TPL.$tname;
    	if (!file_exists($f) || !is_file($f)) htmldie("_get_tpl: tpl page '$tname' not found");

	    $t = new TeraTemplate($f);
	    $txt = $t->template();
	    $ada = preg_match_all('/{{(.*)}}/', $txt, $arr);
	    if ($ada > 0)
	    {
	      	$replaces = array();
	      	foreach ($arr[1] as $k => $v)
	        	$replaces[$k] = $this->getLang($v, $language);

	      	$t->setTemplate(str_replace($arr[0], $replaces, $txt), 'literal');
	    }

	    unset($arr);
	    unset($replaces);
	    unset($txt);

    	return $t;
	}

	function getLang ($msg, $language = '')
	{
		if ($language == '') $language = $_SESSION['language'];

		$lang = "";
      	$f = KCFG_LANGDIR.basename(strtolower($language)).".inc.php";
      	if ($language != '')
      	{
      		if (file_exists($f)) require($f);

      		if (is_array($lang))
      		{
	      		foreach ($lang as $kl => $vl)
	      			$bahasa[strtoupper($kl)] = $vl;
	      	}

      		$lang = NULL;
      	}

		if ($bahasa[strtoupper($msg)] == '') return $msg;
    	else return $bahasa[strtoupper($msg)];
	}

	function _get_mou_file ($namafile) /*{{{*/
	{
		$pdf_href = "";
		$path = $kcfg['basedir'].'pdf/';
		$filename = $namafile;

		if (file_exists($path.$filename))
      		$pdf_href = $path.$filename;

    	return $pdf_href;
    } /*}}}*/


  function _quereg($base, $dsid, $d, $m, $y, $is_perj, $peid) /*{{{*/
  {
  	if($dsid > 0) 
    {
    	$sql_app = "SELECT start_hour, start_minute, end_hour, end_minute, spare_time , max_slot
        									FROM doctor_schedule WHERE dsid = {$dsid}";
      $rs_app = $base->dbQuery($sql_app);
      $start_hour = str_pad($rs_app->fields['start_hour'], 2, "0", STR_PAD_LEFT);
      $start_minute = str_pad($rs_app->fields['start_minute'], 2, "0", STR_PAD_LEFT);
      $end_hour = str_pad($rs_app->fields['end_hour'], 2, "0", STR_PAD_LEFT);
      $end_minute = str_pad($rs_app->fields['end_minute'], 2, "0", STR_PAD_LEFT);	        
      $start_work = date('Y-m-d H:i:s', mktime($rs_app->fields['start_hour'],$rs_app->fields['start_minute'],0,$m,$d,$y));
      $end_work = date('Y-m-d H:i:s', mktime($rs_app->fields['end_hour'],$rs_app->fields['end_minute'],0,$m,$d,$y));
      $reg_date = date('Y-m-d', mktime(0,0,0,$m,$d,$y));	     
      $spare_time = $rs_app->fields['spare_time'] > 0  ? $rs_app->fields['spare_time'] : 10; // default dipaksa 10, untuk mengatasi jika di masterdata jadwal dokter belum diisi untuk lama periksanya
    	$sqlque = "SELECT a.rs[1] as nourut, a.rs[2] as time_slot FROM (
    								SELECT func_que('{$start_work}', '{$end_work}', {$spare_time}, $dsid, '{$reg_date}', '{$is_perj}') as rs
    							) a";   
    	//echo "<pre>$sqlque</pre>";
    	$base->dbsetMode(ADODB_FETCH_ASSOC);
    	$rsque = $base->dbQuery($sqlque);

    	$time_slot = $rsque->fields['time_slot'];
      if ( $is_perj == 't' && $peid > 0) {
      	$quereg = $base->dbGetOne("SELECT urutan FROM perjanjian WHERE peid = $peid");
      } else {	        	
      	$quereg = $rsque->fields['nourut'];	        			        
      }     

      // waktu periksa
      $durasi = $rs_app->fields['spare_time'];
			if($durasi <=0) $durasi=10;				
			$awal_jam_kerja = $rs_app->fields['start_hour'];
			$akhir_jam_kerja = $rs_app->fields['end_hour'];
			$awal_menit_kerja = $rs_app->fields['start_minute'];
			$akhir_menit_kerja = $rs_app->fields['end_minute'];
			$waktu_awal = mktime($awal_jam_kerja,$awal_menit_kerja,0,$m,$d,$y);
			$waktu_akhir = mktime($akhir_jam_kerja,$akhir_menit_kerja,0,$m,$d,$y);				
			
			$menit = $awal_menit_kerja;
			$tambah_menit = 0;
			$waktu_berikut = 0;
			$time_slot = 0;
			$nourut = 1;
      while($waktu_berikut < $waktu_akhir)
			{
				$waktu_berikut = mktime($awal_jam_kerja,$menit+$tambah_menit,0,$m,$d,$y);

				if($nourut==$quereg) {
					$rec['waktu_periksa'] = date('Y-m-d H:i:s', $waktu_berikut);
				}

				$tambah_menit += $durasi;
				$time_slot++;
				$nourut++;
			}

      if ( intval($rs_app->fields['max_slot']) > 0 ) {
        $time_slot = intval($rs_app->fields['max_slot']);
      }

		} else {
			$quereg = 1;
			$time_slot = 'N/A';
		}

		$rec['quereg'] = $quereg;
		$rec['time_slot'] = $time_slot;
		return $rec;
  } /*}}}*/

  	function _saveDokumen ($base, $pid = '', $regpid = '', $alid = '', $data_askep = '', $adlid = '') /*{{{*/
  	{
  		$login_id = $_SESSION['userdata']->pid;

  		$data['alid']		= $alid;
		$data['regpid']		= $regpid;
		$data['pid']		= $pid;
		$data['data_askep']	= $data_askep;

		$sql = "SELECT * FROM askep_data_list WHERE adlid = ".intval($adlid);
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			if ($adlid) $data['adlid'] = $adlid;

			$data['create_id']	= $login_id;
			$data['modify_id']	= $login_id;

			$sqli = $base->db->GetInsertSQL($rs, $data);
		}
		else
		{
			$data['modify_id']		= $login_id;
			$data['modify_time']	= 'NOW()';

			$sqli = $base->db->GetUpdateSQL($rs, $data);
		}

		$ok = $base->dbQuery($sqli);

		return $ok;
  	} /*}}}*/

  	function _get_combo_language ($base, $language = '') /*{{{*/
  	{
  		if ($language == '') $language = $_SESSION['language'];

  		$sql = "SELECT 'Indonesia' AS name, 'id' AS val UNION
  				SELECT 'English' AS name, 'en' AS val
  				ORDER BY val DESC";
		$rs = $base->dbQuery($sql);
		$cb_lang = $rs->getmenu2('language', $language, false, false, 0, 'class="textbox" id="language"');

		return $cb_lang;
  	} /*}}}*/

  	function _get_combo_type_alat_penunjang ($base, $jenis = 1, $type_alat = '', $blank = true) /*{{{*/
  	{
  		$sql = "SELECT nama_type, maptid FROM mst_alat_penunjang_type WHERE is_aktif = 't' ORDER BY urutan";
		$rs = $base->dbQuery($sql);

  		if ($jenis == 1)
  		{
			$cb_type_alat = $rs->getmenu2('type_alat', $type_alat, $blank, false, 0, 'class="textbox" id="type_alat"');
			$ret = $cb_type_alat;
  		}
  		else
  		{
  			$arr_type_alat = array();

  			while (!$rs->EOF)
  			{
  				$arr_type_alat[$rs->fields['maptid']] = $rs->fields['nama_type'];

				$rs->MoveNext();
  			}

  			$ret = $arr_type_alat[$type_alat];
  		}

		return $ret;
  	} /*}}}*/

  	function _get_combo_alat_penunjang ($base, $type_alat = 1, $mapid = 0, $blank = true, $model = 1, $idx = 1, $penunjang_id = 0) /*{{{*/
  	{
  		$addSQL = "";
  		if ($penunjang_id)
  			$addSQL = " AND mapid IN (SELECT mapid FROM mst_penunjang_alat_detail WHERE maptid = $type_alat AND penunjang_id = $penunjang_id)";

  		$sql = "SELECT nomor_alat || ' - ' || nama_alat AS alat, mapid
  				FROM mst_alat_penunjang
  				WHERE is_aktif = 't' AND type_alat = $type_alat $addSQL
  				ORDER BY nama_alat";
		$rs = $base->dbQuery($sql);

		if ($model == 2)
			$cb_alat_penunjang = $rs->getmenu2('mapid[]', $mapid, $blank, false, 0, 'class="textbox" id="mapid['.$idx.']"');
		elseif ($model == 3)
			$cb_alat_penunjang = $rs->getmenu2('mapid['.$idx.']', $mapid, $blank, false, 0, 'class="textbox" id="mapid['.$idx.']"');
		elseif ($model == 4)
			$cb_alat_penunjang = $rs->getmenu2('mapid['.$idx.']', $mapid, $blank, false, 0, 'class="textbox" id="mapid['.$idx.']" disabled="true"');
		elseif ($model == 5)
		{
			$arr_alat = array();

  			while (!$rs->EOF)
  			{
  				$arr_alat[$rs->fields['mapid']] = $rs->fields['alat'];

				$rs->MoveNext();
  			}

  			$cb_alat_penunjang = $arr_alat[$mapid];
		}
		elseif ($model == 6)
			$cb_alat_penunjang = $rs->getmenu2('mapid'.$idx, $mapid, $blank, false, 0, 'class="textbox" id="mapid'.$idx.'"');
		elseif ($model == 7)
			$cb_alat_penunjang = $rs->getmenu2('mapid'.$idx, $mapid, $blank, false, 0, 'class="textbox" id="mapid'.$idx.'" disabled="true"');
		else
			$cb_alat_penunjang = $rs->getmenu2('mapid', $mapid, $blank, false, 0, 'class="textbox" id="mapid"');

		return $cb_alat_penunjang;
  	} /*}}}*/

	function _insertIcd9_Mst ($base, $code = '', $reff_id = 0, $arr_aui = array(), $bphid) /*{{{*/
	{
		$userid = $_SESSION['userdata']->pid;
  		$oldmapid = 0;
		$ok = false;

		# delete dulu semua
		$sql = "DELETE FROM icd9_for_mst WHERE bphid = $bphid AND reff_id = $reff_id";
		$ok = $base->dbQuery($sql);

		# baru insert ulang
		foreach ($arr_aui as $k => $aui){
			$data['code']	= $code[$aui];
			$data['bphid']  = $bphid;
			$data['reff_id'] = $reff_id;

  			$sql = "SELECT * FROM icd9_for_mst WHERE reff_id = $reff_id 
					AND code = '".$code[$aui]."' AND bphid = $bphid";
  			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
  			{
  				$data['create_id']	= $userid;
  				$data['modify_id']	= $userid;

  				$sql = $base->db->GetInsertSQL($rs, $data);
  			}
  			else
  			{
  				$data['modify_id']		= $userid;
  				$data['modify_time']	= 'NOW()';

  				$sql = $base->db->GetUpdateSQL($rs, $data);
  			}

			$oldcodeArr[] = "'".trim($code[$aui])."'";

  			$ok = $base->dbQuery($sql);
		}

		$oldcode = implode(',', $oldcodeArr);
	}

	function _showDetailIcd9_Mst ($base, $tpl, $reff_id = 0, $bphid = 0) /*{{{*/
  	{
  		$tpl->defineDynamicBlock('icd9_list');

  		$sqld = "SELECT b.aui, b.cui, a.code, b.str,
				(SELECT nextval('patient_icd9_picd9_seq'::regclass)) as id, b.snomedct_procedure_code
  				FROM icd9_for_mst a
  				INNER JOIN icd9_rel b ON b.code = a.code
				LEFT JOIN icd9 c ON (c.aui = b.aui)
  				WHERE a.reff_id = $reff_id AND a.bphid = $bphid
  				ORDER BY a.code";
    	$rsd = $base->dbQuery($sqld);

    	if ($rsd->EOF)
    		$tpl->assign('icd9_list', '');

    	while (!$rsd->EOF)
		{
			$tpl->assignDynamic('icd9_list', array(
				'VAUI'			=> $rsd->fields['aui'],
				'VCUI'			=> $rsd->fields['cui'],
				'VCODE'			=> $rsd->fields['code'],
				'VSTR'			=> $rsd->fields['str'],
				'VID'			=> $rsd->fields['id'],
				'VPCODE'		=> $rsd->fields['snomedct_procedure_code']
			));

			$tpl->parseConcatDynamic('icd9_list');
			$rsd->MoveNext();
		}
  	}

  	function _insertDetailAlatPenunjang ($base, $maptid = 0, $penunjang_id = 0, $arr_mapid = array()) /*{{{*/
  	{
  		$userid = $_SESSION['userdata']->pid;
  		$oldmapid = 0;
  		$ok = false;

  		$data = array();
  		$data['maptid'] 		= $maptid;
  		$data['penunjang_id']	= $penunjang_id;

  		foreach ($arr_mapid as $k => $mapid)
  		{
  			$oldmapid .= ', '.$mapid;
  			$data['mapid']	= $mapid;

  			$sql = "SELECT * FROM mst_penunjang_alat_detail WHERE maptid = $maptid AND penunjang_id = $penunjang_id AND mapid = ".$mapid;
  			$rs = $base->dbQuery($sql);

  			if ($rs->EOF)
  			{
  				$data['create_id']	= $userid;
  				$data['modify_id']	= $userid;

  				$sql = $base->db->GetInsertSQL($rs, $data);
  			}
  			else
  			{
  				$data['modify_id']		= $userid;
  				$data['modify_time']	= 'NOW()';

  				$sql = $base->db->GetUpdateSQL($rs, $data);
  			}

  			$ok = $base->dbQuery($sql);
  		}

  		$sql = "DELETE FROM mst_penunjang_alat_detail WHERE maptid = $maptid AND penunjang_id = $penunjang_id AND mapid NOT IN ($oldmapid)";
  		$ok = $base->dbQuery($sql);

		return $ok;
  	} /*}}}*/

  	function _showDetailAlatPenunjang ($base, $tpl, $maptid = 0, $penunjang_id = 0) /*{{{*/
  	{
  		$tpl->defineDynamicBlock('alat_list');

  		$sqld = "SELECT *
  				FROM mst_penunjang_alat_detail a
  				INNER JOIN mst_alat_penunjang b ON b.mapid = a.mapid
  				WHERE a.maptid = $maptid AND a.penunjang_id = $penunjang_id
  				ORDER BY a.mpadid";
    	$rsd = $base->dbQuery($sqld);

    	if ($rsd->EOF)
    		$tpl->assign('alat_list', '');

    	while (!$rsd->EOF)
		{
			$tpl->assignDynamic('alat_list', array(
				'VMAPID'		=> $rsd->fields['mapid'],
				'VKODE_ALAT'	=> $rsd->fields['kode_alat'],
				'VNAMA_ALAT'	=> $rsd->fields['nama_alat'],
				'VNOMOR_ALAT'	=> $rsd->fields['nomor_alat'],
			));

			$tpl->parseConcatDynamic('alat_list');
			$rsd->MoveNext();
		}
  	}

  	function show_dokter_photo($pid,$photo="jpg",$width="100",$height="100")/*{{{*/
    {
      if($photo=="" || !$photo){
  			$sex = ($pid)? $GLOBALS['base']->dbgetOne("SELECT sex FROM person WHERE pid={$pid}") : 'm';
  			if($sex=='f')
  			{
  							$ret = "<img id=\"photo\" src=\"photo/female.jpg\" width={$width} height={$height}>";
  			}
  			else
  			{
  							$ret = "<img id=\"photo\" src=\"photo/male.jpeg\" width={$width} height={$height}>";
  			}
      }
      else {
        $ret = "<img id=\"photo\" src=\"photo_dokter/".$pid.".".$photo."\" width={$width} height={$height}>";
      }
      return $ret;
    }/*}}}*/

    function _sendMobileOrderLab($base, $locid) /*{{{*/
    {

      $sql = "SELECT d.pid, a.locid, a.order_date, b.lpid, c.urutan, c.lpname, 
                    b.result, b.nnormal, b.no_urut, c.is_header, c.tipe_hasil, b.result_note
              FROM laboratory_order_chem a
                    INNER JOIN laboratory_order_chem_detail b ON b.locid=a.locid
                    INNER JOIN laboratory_param c ON c.lpid=b.lpid
                    INNER JOIN regpatient d ON d.regpid=a.regpid
              WHERE a.locid = {$locid} AND b.lpid_parent is null AND b.is_bill = true
              ORDER BY c.lpgid,b.no_urut";
      $rs = $base->dbquery($sql);

      $rm = $rs->fields['pid'];
      $orderid = $rs->fields['locid'];      
      $order_date = $rs->fields['order_date'];

      $i = 0;
      while(!$rs->EOF) {
        $nilai_normal  = ($rs->fields['is_header']=='t')?'':$rs->fields['nnormal'];
                    
        $result = $this->_get_nilai_hasil($rs->fields['tipe_hasil'],$rs->fields['result']);
        if($result=='Negatif') $result = "Negative";
        if($result=='Positif') $result = $rs->fields['result_note'];
        if($result=='Reactive') $result .= " (".$rs->fields['result_note'].")";
                
        $flag_rev = $this->_get_flagging($base,$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['nnormal'],$result); 
        if ($flag_rev=='*') $result = $result . ' ' . $flag_rev;

        $result_array[$i] = array(
          'lpid' => $rs->fields['lpid'], 
          'urutan' => $rs->fields['urutan'] ? $rs->fields['urutan'] : '', 
          'lpname' => $rs->fields['lpname'], 
          'result' => $result ? $result : '', 
          'rujukan' => $nilai_normal ? $nilai_normal : '', 
        );

        $sql_child = "SELECT c.lpid, c.urutan, c.lpname, b.result, b.nnormal, b.no_urut, c.is_header, c.tipe_hasil, b.result_note
                      FROM laboratory_order_chem_detail b, laboratory_param c
                      WHERE b.lpid_parent = ".$rs->fields['lpid']." and b.lpid = c.lpid and b.locid = ".$rs->fields['locid']." 
                          AND b.no_urut = ".$rs->fields['no_urut']." AND id_parent = 2
                      ORDER by b.lodid, c.lpid, c.lpname";        
        $rschild = $base->dbquery($sql_child);

        $j = 0;
        while(!$rschild->EOF) {

          $nilai_normal1  = ($rschild->fields['is_header']=='t')?'':$rschild->fields['nnormal'];
                    
          $result1 = $this->_get_nilai_hasil($rschild->fields['tipe_hasil'],$rschild->fields['result']);
          if($result1=='Negatif') $result1 = "Negative";
          if($result1=='Positif') $result1 = $rschild->fields['result_note'];
          if($result1=='Reactive') $result1 .= " (".$rschild->fields['result_note'].")";
                  
          $flag_rev1 = $this->_get_flagging($base,$rschild->fields['lpid'],$rschild->fields['tipe_hasil'],$rschild->fields['nnormal'],$result1); 
          if ($flag_rev1=='*') $result1 = $result1 . ' ' . $flag_rev1;

          $result_array[$i]['sub_result'][$j] = array(
            'lpid' => $rschild->fields['lpid'], 
            'urutan' => $rschild->fields['urutan'] ? $rschild->fields['urutan'] : '', 
            'lpname' => $rschild->fields['lpname'], 
            'result' => $result1 ? $result1 : '', 
            'rujukan' => $nilai_normal1 ? $nilai_normal1 : '', 
          );

          $sql_child2 = "SELECT c.lpid, c.urutan, c.lpname, b.result, b.nnormal, b.no_urut, c.is_header, c.tipe_hasil, b.result_note
                        FROM laboratory_order_chem_detail b, laboratory_param c
                        WHERE b.lpid_parent = ".$rschild->fields['lpid']." and b.lpid = c.lpid and b.locid = ".$rs->fields['locid']." 
                            AND b.no_urut = ".$rschild->fields['no_urut']." AND id_parent = 3
                        ORDER by b.lodid, c.lpid, c.lpname";        
          $rschild2 = $base->dbquery($sql_child2);

          $k = 0;
          while(!$rschild2->EOF) {

            $nilai_normal2  = ($rschild2->fields['is_header']=='t')?'':$rschild2->fields['nnormal'];
                    
            $result2 = $this->_get_nilai_hasil($rschild2->fields['tipe_hasil'],$rschild2->fields['result']);
            if($result2=='Negatif') $result2 = "Negative";
            if($result2=='Positif') $result2 = $rschild2->fields['result_note'];
            if($result2=='Reactive') $result2 .= " (".$rschild2->fields['result_note'].")";
                    
            $flag_rev2 = $this->_get_flagging($base,$rschild2->fields['lpid'],$rschild2->fields['tipe_hasil'],$rschild2->fields['nnormal'],$result2); 
            if ($flag_rev2=='*') $result2 = $result2 . ' ' . $flag_rev2;

            $result_array[$i]['sub_result'][$j]['sub_sub_result'][$k] = array(
              'lpid' => $rschild2->fields['lpid'], 
              'urutan' => $rschild2->fields['urutan'] ? $rschild2->fields['urutan'] : '', 
              'lpname' => $rschild2->fields['lpname'], 
              'result' => $result2 ? $result2 : '', 
              'rujukan' => $nilai_normal2 ? $nilai_normal2 : '', 
            );

            $sql_child3 = "SELECT c.lpid, c.urutan, c.lpname, b.result, b.nnormal, b.no_urut, c.is_header, c.tipe_hasil, b.result_note
                          FROM laboratory_order_chem_detail b, laboratory_param c
                          WHERE b.lpid_parent = ".$rschild2->fields['lpid']." and b.lpid = c.lpid and b.locid = ".$rs->fields['locid']." 
                              AND b.no_urut = ".$rschild2->fields['no_urut']." AND id_parent = 4
                          ORDER by b.lodid, c.lpid, c.lpname";        
            $rschild3 = $base->dbquery($sql_child3);

            $l = 0;
            while(!$rschild3->EOF) {

              $nilai_normal3  = ($rschild3->fields['is_header']=='t')?'':$rschild3->fields['nnormal'];
                    
              $result3 = $this->_get_nilai_hasil($rschild3->fields['tipe_hasil'],$rschild3->fields['result']);
              if($result3=='Negatif') $result3 = "Negative";
              if($result3=='Positif') $result3 = $rschild3->fields['result_note'];
              if($result3=='Reactive') $result3 .= " (".$rschild3->fields['result_note'].")";
                      
              $flag_rev3 = $this->_get_flagging($base,$rschild3->fields['lpid'],$rschild3->fields['tipe_hasil'],$rschild3->fields['nnormal'],$result3); 
              if ($flag_rev3=='*') $result3 = $result3 . ' ' . $flag_rev3;

              $result_array[$i]['sub_result'][$j]['sub_sub_result'][$k]['sub_sub_sub_result'][$l] = array(
                'lpid' => $rschild3->fields['lpid'], 
                'urutan' => $rschild3->fields['urutan'] ? $rschild3->fields['urutan'] : '',  
                'lpname' => $rschild3->fields['lpname'], 
                'result' => $result3 ? $result3 : '', 
                'rujukan' => $nilai_normal3 ? $nilai_normal3 : '', 
              );              

              $l++;
              $rschild3->moveNext();
            }

            $k++;
            $rschild2->moveNext();
          }

          $j++;
          $rschild->moveNext();
        }

        $i++;
        $rs->moveNext();
      }      
      
      $json_data = array(
        'token'=> '09888gtgdbjkei838ksmsbgysbx8',
        'rm'      => $rm,
        'orderid' => $orderid,
        'tanggal' => $order_date,
        'result'  => $result_array,
        'rsid'    => 1,
      );

      $json_data = json_encode($json_data);

      $sql = "SELECT * FROM configs_rs WHERE confname = 'curl_send_mobile'";
      $rs = $base->dbQuery($sql);

      if($rs->EOF) {

        $sqli = "INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES ('curl_send_mobile', 'https://teramobile.nangka.id/Push/labResult', 'Send Order Lab To Mobile App', 'varchar (url)', 't', 2, 't')";
        $ok = $base->dbQuery($sqli);

        $sql = "SELECT * FROM configs_rs WHERE confname = 'curl_send_mobile'";
        $rs = $base->dbQuery($sql);
      } 

      $url = $rs->fields['data'];

      $ch = curl_init($url);                                                                      
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($json_data))
            );
      $ret['result'] = curl_exec($ch);      

      if($ret['result'] === FALSE) {        
        $ret['ch'] = curl_error($ch);
      } /*}}}*/

      return $ret;
    } /*}}}*/

    function _sendMobileAppointment($base, $peid) /*{{{*/
    {

      $sql = "SELECT a.* FROM perjanjian a WHERE a.peid = {$peid}";
      $rs = $base->dbquery($sql);

      $json_data = array(
          'token'=> '09888gtgdbjkei838ksmsbgysbx8',
          'pid'=> $rs->fields['pid'],
          //'pid'=> 644,
          'dsid'=> $rs->fields['dsid'],
          'doctor_id'=> $rs->fields['doctor_id'],
          'did'=> $rs->fields['did'],
          'tgl_janji'=> $rs->fields['tgl_janji'],
          'place'=> $rs->fields['place'],
          'rsid'=> 1,
          'telp_kantor'=> $rs->fields['telp_kantor'],
          'nama_kantor'=> $rs->fields['nama_kantor'],
          'peid'=> $rs->fields['peid'],
          'create_id'=> $rs->fields['create_id'],
          'create_time'=> $rs->fields['create_time'],
          'hcid'=> $rs->fields['hcid'],
          'no_urut'=> $rs->fields['no_urut'],
          'hrid'=> $rs->fields['hrid'],
          'hbid'=> $rs->fields['hbid'],
          'notes'=> $rs->fields['notes'],
          'pid_call'=> $rs->fields['pid_call'],
          'time_call'=> $rs->fields['time_call'],
          'tipe_janji'=> $rs->fields['tipe_janji'],
          'regpid'=> $rs->fields['regpid'],
          'is_refer'=> $rs->fields['is_refer'],
          'doc_change'=> $rs->fields['doc_change'],
      );

      $json_data = json_encode($json_data);

      $sql = "SELECT * FROM configs_rs WHERE confname = 'curl_send_mobile_appointment'";
      $rs = $base->dbQuery($sql);

      if($rs->EOF) {

        $sqli = "INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES ('curl_send_mobile_appointment', 'https://teramobile.nangka.id/Push/doAppointment', 'Send Appointment To Mobile App', 'varchar (url)', 't', 2, 't')";
        $ok = $base->dbQuery($sqli);

        $sql = "SELECT * FROM configs_rs WHERE confname = 'curl_send_mobile_appointment'";
        $rs = $base->dbQuery($sql);
      } 

      $url = $rs->fields['data'];

      $ch = curl_init($url);                                                                      
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($json_data))
            );
      $ret['result'] = curl_exec($ch);      

      if($ret['result'] === FALSE) {        
        $ret['ch'] = curl_error($ch);
      }

      return $ret;
    } /*}}}*/

    function check_login($base, $regpid='', $is_input=false)
    {
      loadclass('modules.user');
      $app = new user($base,'_dummy');
      $app->Q['auth_input'] = $is_input;
      if ($regpid != '') $this->Q['regpid'] = $regpid;
      $app->sub_auth($base);
		}
		
		// start hendri 06-05-2019 #hak kelas bpjs
		function cek_kelas_tanggungan_bpjs($base, $pid, $kelas_tanggungan, $kelas_pilih) {
			$result = false;
			if($kelas_tanggungan == '') {
				$kelas_tanggungan = $base->dbGetOne("SELECT hak_kelas FROM person WHERE pid={$pid}");
			}

			$hak_maksimal_kelas = $kelas_tanggungan - 1;
			if($hak_maksimal_kelas == 0 && $kelas_tanggungan != $kelas_pilih ) {
				$hak_maksimal_kelas = 'VIP';
			}

			if($kelas_pilih != 'VIP') {
				if($kelas_pilih >= $hak_maksimal_kelas) {
					$result = true;
				}
			} else {
				if($hak_maksimal_kelas == 'VIP') {
					$result = true;
				}
			}

			return $result;
		}
		// end hendri 06-05-2019 #hak kelas bpjs

    function handling_date ($start_date = '', $end_date = '') /*{{{*/
    {
      if ($start_date != '' && $end_date != '')
        if (strtotime($start_date) > strtotime($end_date)) return false;

      if ($start_date != '')
      {
        $sdate = explode('-', $start_date);
        $start_date = date('Y-m-d', strtotime($start_date));
        $akhir_bulan1 = date('Y-m-t', strtotime($sdate[0].'-'.$sdate[1].'-1'));

        if (strtotime($start_date) > strtotime($akhir_bulan1)) return false;
      }

      if ($end_date != '')
      {
        $edate = explode('-', $end_date);
        $end_date = date('Y-m-d', strtotime($end_date));
        $akhir_bulan2 = date('Y-m-t', strtotime($edate[0].'-'.$edate[1].'-1'));

        if (strtotime($end_date) > strtotime($akhir_bulan2)) return false;
      }

      return true;
    } /*}}}*/

    function _new_lock_sql_gk($base,$kode_gk,$isresep='f')
    {
      if($kode_gk=='')
      {
          $base->db->debug =true;
          die("KODE GUDANG TIDAK DITEMUKAN");
      }
      $sqllock = "SELECT * FROM mst_otoritas_d_lock WHERE kode_otoritas_d = '$kode_gk' FOR UPDATE;";
           return $sqllock;
    }

    function get_no_resep_rev($base, $is_apotek,$kode_trans)
    {
      // With Reset Per Hari
      return $this->get_no_resep_rev_new($base, $is_apotek, $kode_gk);

      $kode_trans = strval($kode_trans);

      $kode_trans = (strlen($kode_trans)) < 8 ? str_pad($kode_trans,8,'0',STR_PAD_LEFT):$kode_trans;

      $kode_resep = ($is_apotek=='t')?"R":"I";

      $kode_resep = $kode_resep.$kode_trans;

      return $kode_resep;
    } 
    // With Reset Per Hari
    function get_no_resep_rev_new ($base, $is_apotek, $kode_gk)
    {
	$kode_gk_gas = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='gudang_gas_medis'");
	$kode_resep = $is_apotek == 't' ? "R" : "I";

      $kode_gk = str_pad($kode_gk, 3, '0', STR_PAD_LEFT);
      $kode_resep = $kode_resep.date('ymd').$kode_gk;
      $length_gk = strlen($kode_gk);
      $length_resep = 9 + $length_gk;

      $sqllock = "SELECT no_resep FROM transaksi WHERE no_resep LIKE '$kode_resep%' ORDER BY no_resep DESC FOR UPDATE";
      $base->dbquery($sqllock);

      $sql = "SELECT MAX(substr(no_resep, $length_resep)) AS kode FROM transaksi WHERE no_resep LIKE '$kode_resep%'";
      $rs = $base->dbQuery($sql);

      $no_urut = $rs->EOF ? '00001' : str_pad($rs->fields['kode'] + 1, 5, '0', STR_PAD_LEFT);

      return $kode_resep.$no_urut;
    }

	function get_no_resep_gas_medis ($base, $is_apotek, $kode_gk){
		$kode_resep = "G";

		$kode_gk = str_pad($kode_gk, 3, '0', STR_PAD_LEFT);
		$kode_resep = $kode_resep.date('ymd').$kode_gk;
		$length_gk = strlen($kode_gk);
		$length_resep = 9 + $length_gk;

		$sql = "SELECT MAX(substr(no_resep, $length_resep)) AS kode FROM transaksi WHERE no_resep LIKE '$kode_resep%'";
		$rs = $base->dbQuery($sql);

		$no_urut = $rs->EOF ? '00001' : str_pad($rs->fields['kode'] + 1, 5, '0', STR_PAD_LEFT);

		return $kode_resep.$no_urut;
	}

    function _cb_pos_pl($base, $name, $value){

            $rs = $base->dbQuery("SELECT pplid, kode_pl, nama_pl, is_header FROM pos_pl WHERE tipe_data=1 ORDER BY urutan");

            $cb = '<select name="'.$name.'" id="'.$name.'" class="pilih_coa"><option></option>';

            while(!$rs->EOF){
                if($rs->fields['is_header']=='t') $cb .='<optgroup label="'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'].'">';
                else{
                    if($rs->fields['pplid']==$value)
                       $cb .= '<option value="'.$rs->fields['pplid'].'" selected="selected">'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
                    else
                       $cb .= '<option value="'.$rs->fields['pplid'].'">'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
                }
                $rs->movenext();
            }

            $cb .='</select>';

            return $cb;
    }

    function _cb_pos_pl2($base, $name, $rs, $value=''){
        $cb = '<select name="'.$name.'" id="'.$name.'"><option value=""></option>';

        while(!$rs->EOF){
            if($rs->fields['is_header']=='t') $cb .='<optgroup label="'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'].'">';
            else{
                if($rs->fields['pplid']==$value)
                   $cb .= '<option value="'.$rs->fields['pplid'].'" selected="selected">'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
                else
                   $cb .= '<option value="'.$rs->fields['pplid'].'">'.$rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
            }
            $rs->movenext();
        }

        $cb .='</select>';

        return $cb;
    }

    function _cb_pos_na($base, $name, $value){

        $rs = $base->dbQuery("SELECT ppnid, kode_na, nama_na, is_header FROM pos_na ORDER BY urutan");

        $cb = '<select name="'.$name.'" id="'.$name.'"><option value=""></option>';

        while(!$rs->EOF){
            if($rs->fields['is_header']=='t') $cb .='<optgroup label="'.$rs->fields['kode_na'].' '.$rs->fields['nama_na'].'">';
            else{
                if($rs->fields['ppnid']==$value)
                   $cb .= '<option value="'.$rs->fields['ppnid'].'" selected="selected">'.$rs->fields['kode_na'].' '.$rs->fields['nama_na'];
                else
                   $cb .= '<option value="'.$rs->fields['ppnid'].'">'.$rs->fields['kode_na'].' '.$rs->fields['nama_na'];
            }
            $rs->movenext();
        }

        $cb .='</select>';

        return $cb;
    }

    function cek_selisih_backup($base){

      $rs = $base->dbgetOne2("select EXTRACT(EPOCH FROM now() - pg_last_xact_replay_timestamp())");

      return $rs;
    }

    function get_ppn_beli($base){

      $ppn = $base->dbgetOne("SELECT data::integer FROM configs WHERE confname = 'persenhargabeli'");

      return $ppn;
    }

    function set_config_mobile($base){
	  $data['cekmobile']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps_v2'");
	  $data['apimobile']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile_v2'");
	  $data['rsid']       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile_v2'");
	  $data['token'] 		= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='token_v2'");

	  return $data;
	}

	function set_config_api_upload($base){
      $data['cekmobile_v2']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps_v2'");
      $data['apimobile_v2']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile_v2'");
      $data['rsid_v2']       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile_v2'");
      $data['token_v2']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='token_v2'");

      return $data;
  	}

  	function sub_PushApi($base, $url_act, $item_act, $json_data) {
      $base       = $GLOBALS['base'];
      $config       = $this->set_config_api_upload($base);
      $user               = (!isset($this->S['userdata']->pid)) ? '1' : $this->S['userdata']->pid;

      if($item_act != ''){
        //$method;
    	$method = "POST";
        /*if($item_act == 'add'){
            $method = "POST";
        }else if($item_act == 'edit'){
            $method = "PUT";
        }else if($item_act == 'del'){
            $method = "DELETE";
        }*/

        if($config['cekmobile_v2'] == 't'){

            $url  = $config['apimobile_v2'] . $url_act;
            $ch   = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
              'Content-Type: application/json',
              'Accept : application/json',
            ));

            //LOG
            $result  = curl_exec($ch);   
            $res = json_decode($result);
            if($res->success == 1){
              $record = array();
              $record['endpoint']     = $url;
              $record['data']         = $json_data;
              $record['status']       = '1'; /* 0 = belum diproses, 1 = sudah diproses */
              $record['created_by']   = $user;

              $sql_api = "INSERT INTO api_log (endpoint, data, status, created_by, created_at,log_response) VALUES('$record[endpoint]', '$record[data]', '$record[status]', $record[created_by], 'NOW()','$result')";
              $ok    = $base->dbquery($sql_api);
            }else{
              $record = array();
              $record['endpoint']     = $url;
              $record['data']         = $json_data;
              $record['status']       = '0'; /* 0 = belum diproses, 1 = sudah diproses */
              $record['created_by']   = $user;

              $sql_api = "INSERT INTO api_log (endpoint, data, status, created_by, created_at,log_response) VALUES('$record[endpoint]', '$record[data]', '$record[status]', $record[created_by], 'NOW()','$result')";
              $ok    = $base->dbquery($sql_api);
            }
            //LOG
            curl_close($ch); 
        }
      	return $res;
      }
  	}

  	function mobileRequest($url, $data, $is_rollback){
	    $base               = $GLOBALS['base'];
	    $config             = $this->set_config_mobile($base);
	    $json_data['rsid']  = $config['rsid'];
	    $json_data['rskey'] = $config['token'];
	    $json_data['data']  = $data;
	    $json_data          = json_encode($json_data);
      $user               = (!isset($this->S['userdata']->pid)) ? '1' : $this->S['userdata']->pid;

	  	if($config['cekmobile'] == 't'){
		    $url	= $config['apimobile'].$url;
		    $ch     = curl_init($url);
		    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
		    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		      'Content-Type: application/json',
		      'Content-Length: ' . strlen($json_data)
		    ));

		    $ret['result']	= curl_exec($ch);
			$ret['result'] = json_decode($ret['result']);
		    if(!$ret['result']->success) {
		      $ret['ch'] = curl_error($ch);
		      if($is_rollback == true) $base->db->rollbackTrans();

          $record = array();
          $record['endpoint']     = $url;
          $record['data']         = $json_data;
          $record['status']       = '0'; /* 0 = belum diproses, 1 = sudah diproses */
          $record['created_by']   = $user;

          $sql_api = "INSERT INTO api_log (endpoint, data, status, created_by, created_at) VALUES('$record[endpoint]', '$record[data]', '$record[status]', $record[created_by], 'NOW()')";
          $ok    = $base->dbquery($sql_api);

		      // die('<script language="javascript">
		      //   // alert("'.$ret['result']->message.' di teramobile");
          //   alert("Terjasi kesalahan di teramobile");
		      // </script>');
		    }else{
          $record = array();
          $record['endpoint']     = $url;
          $record['data']         = $json_data;
          $record['status']       = '1'; /* 0 = belum diproses, 1 = sudah diproses */
          $record['created_by']   = $user;

          $sql_api = "INSERT INTO api_log (endpoint, data, status, created_by, created_at) VALUES('$record[endpoint]', '$record[data]', '$record[status]', $record[created_by], 'NOW()')";
          $ok    = $base->dbquery($sql_api);
        }
		  }

	  	return $ret['result'];
	}

  function get_medical_record_id_eclaim($pid)/*{{{*/
  {
    global $base;

    if ($pid === null) {
        $ret = 'Unregistered';
    } elseif ($pid == 0) {
        //$ret="<i>OTC</i>"; -- tolong jangan pakai tag2an, soalnya ada beberapa page yang terganggu
        $ret="OTC";
    } else {
      $str = str_pad($pid, 7, "0", STR_PAD_LEFT);
      $ret = substr($str,0,2) .'-'. substr($str,2,2) .'-'. substr($str,4,2) .'-'. substr($str,6,2);
      if (strlen($str) > 7)
      {
        $ret .= substr($str,7);
      }
    }

    # $rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
    $rm_code = $_SESSION['prefix_rm'];

    if($rm_code != '0' && $rm_code != '' && isset($rm_code) )
    {
      $kode_rm = $rm_code.'-';
    }
    else
    {
      $kode_rm='';
    }

      $ret = $kode_rm.''.$ret; //khusus kedoya
    //$ret= '9000-'.$ret;
    return $ret;
  }/*}}}*/

  function inventory_lock_system($base, $kode_gk, $list_barang)
  {
      $list_barang = is_array($list_barang)?implode("','",$list_barang):$list_barang;

      $base->dbQuery("select pg_advisory_xact_lock($kode_gk,mbid) from (select mbid from mst_barang where kode_brg in('".$list_barang."') order by mbid) a");
  }

  //B: new_config_file
  function _file_conf_enc($base,$data,$type){
	$cipher = "aes-256-cbc";
        $str = bin2hex("8pjsM4nt@p");
	$str2 = substr(base64_encode($base->kcfg['dbname']),-8);
        $encryption_key = $str2.$str;
	$iv = substr(base64_encode($encryption_key),0,(@intval(openssl_cipher_iv_length($cipher))));
	//$this->myprint_r($data);
	//echo "<hr>";
	//echo $encryption_key." <br>";
	//echo $iv." <hr>";
	if($type == '1'){
		$ret = openssl_encrypt($data, $cipher, $encryption_key, 0, $iv);
	}
	elseif($type == '2'){
		$ret = openssl_decrypt($data, $cipher, $encryption_key, 0, $iv);
	}
	//$this->myprint_r($ret);
	//die();
	return $ret;
  }

  function get_config_file($base)
  {
    $path = $base->kcfg['basedir'].$this->_configfiledir;
    $filename = $this->_configfilename;
    $full_path = $path.$filename;
    $code = '201';

    //default data_conf
    if(is_array($this->_list_config_file)){
      foreach ($this->_list_config_file as $key => $value) {
        $data_conf[$value] = '';
      }
    }else{
      $data_conf = array();  
    }
    
    if(file_exists($full_path)){

      if (!$handle_read = fopen($full_path, 'r')) {
        $stat = "File config tidak bisa di buka";
      }
      else {
        $stat = "ok";
      }

      $msg = $stat;

      if($stat == 'ok'){
	if(filesize($full_path) > 0)
		$data_read = fread($handle_read, filesize($full_path));
	else
		$data_read = '';

	fclose($handle_read);	
	
	//$this->myprint_r($data_read);
	$txt_conf = $this->_file_conf_enc($base,$data_read,'2');
	$arr_txt_conf = explode("\n",$txt_conf);
	//$this->myprint_r($txt_conf);
	//$this->myprint_r(explode("\n",$txt_conf));
	//die('test');
	if(is_array($arr_txt_conf)){
	        foreach($arr_txt_conf as $line => $value_per_line) {
        	  if($line > 0){
	            if(@intval(strpos($value_per_line,"~[")) > 0){
        	      $pos_akhir = @intval(strpos($value_per_line,"] = "));
	              $pos_akhir_data = @intval(strpos($value_per_line,"\n"));
        	      $list_confname[] = (preg_replace("/[^0-9a-zA-Z_]/",'',substr($value_per_line, 3, $pos_akhir - 3)));
	              $list_value[] = trim(substr($value_per_line, $pos_akhir + 3));
        	      $code = '200';
	            }
        	  }
	        }
	}else{
		if($data_read != '')
			$msg = "Data Gagal di Dekripsi, Harap lakukan Sinkronisasi";
		else
			$msg = "Data Kosong, Harap lakukan Sinkronisasi";
	}

        if($code == '200'){
          foreach ($list_confname as $key => $value) {
            $data_conf[$value] = $list_value[$key];
          }
        }

	//echo "<hr>";
	//$this->myprint_r($data_conf);
      }
    }else{
      $msg = 'Belum Ada Config File, Harap lakukan Sinkronisasi';
    }

    $ret['code'] = $code;
    $ret['msg'] = $msg;
    $ret['data'] = $data_conf;
	//$this->myprint_r($ret);
    return $ret;
  }
  //E: new_config_file

	//B: image_bodymap_soap
	function UniqueRandomNumbersWithinRange_central($min, $max, $quantity) {
		$numbers = range($min, $max);
		shuffle($numbers);
		return array_slice($numbers, 0, $quantity);
	}

	function convert_base64_to_jpeg_central($base, $data_id, $regpid, $base64_string, $nm,$tipe_file='kode_trans')
	{
		$folder_name = "gambar_".$regpid;
		$source_dir = "askep_image/";
		//$get_rand_number = UniqueRandomNumbersWithinRange_central(0,25,5);
		$get_rand_number = $this->UniqueRandomNumbersWithinRange_central(0,50,3);
		$row_rand_number = implode('',$get_rand_number);
		$dir = $base->kcfg['basedir'].$source_dir . $folder_name . '/';

		if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
		{       
			mkdir($dir,0777);
		}
		$file_name = $source_dir.$folder_name."/".$tipe_file."_".$data_id."_".$nm."_".$row_rand_number.".png";

		$ifp = fopen( $base->kcfg['basedir'].$file_name, 'wb' );
		$data = explode( ',', $base64_string ); 
		fwrite( $ifp, base64_decode( $data[ 1 ] ) );
		fclose( $ifp );

		return $file_name;
	}

	function is_base64_encoded_central($str) {
		$cek_match = "data:image/png;base64";
		if(strpos($str, $cek_match) !== false){
			return true;
		} else{
			return false;
		}
	}
	//E: image_bodymap_soap

	function show_hide_approve_btn($base) {
		// Ambil data dari configs_rs
		$akses_dicari_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'access_btn_approve'");

		// Convert "1,2,3" jadi array ['1','2','3']
		$akses_dicari = array_map('trim', explode(',', $akses_dicari_raw));

		// get pid dari session user
		$pid = $this->S['userdata']->pid;

		// Cek apakah pid valid dan termasuk dalam daftar akses
		if (!empty($pid) && in_array($pid, $akses_dicari)) {
			return true;
		} else {
			return false;
		}
	}

	//B: use_db_mirror
	function _check_use_db_mirror(&$base) /*{{{*/
	{
		if (!isset($this->use_db_mirror)) {
			$use_db_mirror = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_db_mirror'");
			$this->use_db_mirror = $use_db_mirror == 't' && $base->kcfg['is_mirroring'] == 'yes' ? 't' : 'f';
		}
		return $this->use_db_mirror;
	} /*}}}*/
	//E: use_db_mirror

	function show_hide_petty_ar($base) {
		// Ambil data dari configs_rs
		$akses_dicari_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'access_btn_petty_ar'");

		// Convert "1,2,3" jadi array ['1','2','3']
		$akses_dicari = array_map('trim', explode(',', $akses_dicari_raw));

		// get pid dari session user
		$pid = $this->S['userdata']->pid;

		// Cek apakah pid valid dan termasuk dalam daftar akses
		if (!empty($pid) && in_array($pid, $akses_dicari)) {
			return true;
		} else {
			return false;
		}
	}

	function show_btn_btl_approve($base){
                // Ambil data dari configs_rs
                $akses_dicari_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'access_btl_approve_pc'");

                // Convert "1,2,3" jadi array ['1','2','3']
                $akses_dicari = array_map('trim', explode(',', $akses_dicari_raw));

                // get pid dari session user
                $pid = $this->S['userdata']->pid;

                // Cek apakah pid valid dan termasuk dalam daftar akses
                if (!empty($pid) && in_array($pid, $akses_dicari)) {
                        return true;
                } else {
                        return false;
                }
	}

        // dibuat global supaya tidak buat berurang kali by hilman
        function temp_kop_surat($base){
                $rs_logo = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'report_image'");

                $rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");

                $rs_addr = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");

                $rs_phone = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'");

                $rs_fax = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_fax'");

                $rs_city = $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");

                $rs_prov = $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'");

                $html = '
                                <style>
                                    #lhd {    
                                                border-bottom: 3px double #000000;    
                                                clear: both;    
                                                overflow: hidden;   
                                                margin: 10px 0;                
                                                margin-top: 0px;
                                                font-size: 0.8em;
                                                padding: 0 10px;
                                        }
                                        
                                        #lhd .lgo {
                                                float: left;
                                                margin: 0; 
                                                margin-bottom: 25px;
                                        }
                                        
                                        #lhd .ttl {    
                                                float: left;    
                                                line-height: 1.2em;
                                                padding: 15px 0 10px 0;
                                                margin-left: 10px;
                                                margin-top: -5px;
                                                float: right;
                                        }

                                        #lhd .ttl span.nme {
                                                font-family: "Tw Cen MT";
                                                font-weight: bold;
                                                font-size: 1.5em;
                                                margin-bottom: 5px;
                                        }
                                        #lhd .ttl span {
                                                display: block;
                                        }
                                        .fontman {
                                                font-family: "Tw Cen MT";
                                                font-size: 1.0em;


                                        }                                       

                                </style>
                                <div id="lhd" style="margin-top: 0px;">
                                        <div class="lgo" style="margin-bottom: 25px;"><img src="'.$rs_logo.'" style="height: 65px;"></div>
                                        <div class="ttl" style="margin-left: 10px ; margin-top: -5px; float: right;">
                                                <span class="nme">'.$rs_name.'</span>
                                                <span class="fontman">'.$rs_addr.'</span>
                                                <span class="fontman">Phone : '.$rs_phone.', Fax : '.$rs_fax.'</span>
                                                <span class="fontman">'.$rs_city.' - '.$rs_prov.'</span>
                                        </div>
                                </div>';

                return $html;
        }

		function temp_kop_excel($base){
	            $rs_logo = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'report_image'");

                $rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");

                $rs_addr = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");

                $rs_phone = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'");

                $rs_fax = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_fax'");

                $rs_city = $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");

                $rs_prov = $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'");	
				
				// PF-221815-TC90153-nama_rs_di_laporan[AI] START
				return '<span style="font-family:\'Tw Cen MT\',sans-serif;font-size:15pt;font-weight:bold;">' . $rs_name . '</span>';
				// PF-221815-TC90153-nama_rs_di_laporan[AI] END
		}

	function renderForeach($text, $form_data) {
    // Tangkap pola foreach dengan atau tanpa index
    $pattern = '/@foreach\(\s*\$(\w+)\s+as\s*(?:\$(\w+)\s*=>\s*)?\$(\w+)\s*\)(.*?)@endforeach/s';

    return preg_replace_callback($pattern, function($matches) use ($form_data) {
        $arrayName = $matches[1];     // nama array di $form_data
        $indexVar  = ($matches[2]) ? $matches[2] : null; // nama index (bisa null)
        $itemVar   = $matches[3];     // nama item
        $innerHtml = $matches[4];     // isi loop

        if (!isset($form_data[$arrayName]) || !is_array($form_data[$arrayName])) {
            return '';
        }

        $result = '';
        $array = $form_data[$arrayName];

        foreach ($array as $i => $value) {
            $temp = $innerHtml;

            // Ganti {{ $item }} -> nilai
            $temp = preg_replace_callback('/\{\{\s*\$' . $itemVar . '\s*\}\}/', function() use ($value) {
                return htmlspecialchars($value, ENT_QUOTES);
            }, $temp);

            // Ganti {{ $indexVar }} jika ada
            if ($indexVar) {
                $temp = preg_replace_callback('/\{\{\s*\$' . $indexVar . '\s*\}\}/', function() use ($i) {
                    return $i;
                }, $temp);
            }

            // Ganti ekspresi seperti {{ $persiapan_kamar_bedah[$i] }}
            $temp = preg_replace_callback('/\{\{\s*\$(\w+)\s*\[\s*\$?(\w+)\s*\]\s*\}\}/', function($m) use ($form_data, $i, $indexVar) {
                $key = $m[1];
                $indexName = $m[2];
                $indexValue = ($indexName === $indexVar) ? $i : null;

                if ($indexValue !== null && isset($form_data[$key][$indexValue])) {
                    return htmlspecialchars($form_data[$key][$indexValue], ENT_QUOTES);
                }
                return '';
            }, $temp);

            $result .= $temp;
        }

        return $result;
    }, $text);
  }

  function resultset_remove_number_index($rs, $index = -1) {
    $records = $rs->GetArray();
    if ($index == -1) {
      return array_map(function($record) {
        return array_filter($record, function($key) {
          return !is_int($key);
        }, ARRAY_FILTER_USE_KEY);
      }, $records);
    } else {
      return array_filter($records[$index], function($key) {
        return !is_int($key);
      }, ARRAY_FILTER_USE_KEY);
    }
  }


}

/*====[ shortcuts ]====*/
function myprint_r($obj) { return modules::myprint_r($obj); }
function my_print_r($obj) { return modules::myprint_r($obj); }

?>
