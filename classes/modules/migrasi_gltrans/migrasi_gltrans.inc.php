<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App migrasi_gltrans
 *
*/

class migrasi_gltrans extends modules
{
  var $tpl = "";
  var $modname = "migrasi_gltrans";
  var $pesan = "";

	var $msg = '';
  var $migrasi_tgl = '2007-10-31';

  //parameter 'base' is a caller class that extends base class
    function migrasi_gltrans(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("migrasi_gltrans: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("migrasi_gltrans: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_migrasi_gltrans_menu($base)/*{{{*/
  {
    $menus = array(
      //$base->getLang('Work Order') => '?mod=migrasi_gltrans&cmd=list_wo&' . MYSID,
    );

    //urutan harus sama dengan menu di atas
    $submenus = array();
    $submenus[0] = array(
      //$base->getLang(' Search ') => "?mod=migrasi_gltrans&cmd=search_po_ss&".MYSID,
    );

    $this->generate_module_menu($base,$menus,$submenus);

  }/*}}}*/

  function sub_do_migrate ($base)/*{{{*/
  {
    $base->db->debug=true;
    loadclass('dateparse');
    $dp = new dateparse;
    set_time_limit(0);
    $mode = $this->get_var('mode');
    $files = $base->get_uploaded_files('file',array('csv'),false,true);
    //print_r($files);
    $fp = @fopen($files[0]['tmp_name'],'r');
    if (!$fp)
    {
      return $this->sub_error_migration($base,'Can not open '.htmlentities($files[0]['tmp_name']));
      //htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
    }

    $base->kcfg['soft_error'] = true;
    //$base->db->debug = true;


    //!!!!!!!!!!!!!!!!!!!!!STATIC PARAMS!!!!!!!!!!!!!!!!!!!!!!
    if ($mode =='')
    {
      $gltid = 20;
      $desc = $this->migrasi_title .' Non Sub Ledger';
      $tgl = $this->migrasi_tgl;
      $addesc = '';
    }
    elseif ($mode == 'ob') //opening balance //braw
    {
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $desc = $this->migrasi_title . ' Opening Balance';
      //$tgl = '2007-10-31';
      $tgl = $this->migrasi_tgl;
      $addesc = '(Opening Balance) ';
    }
    elseif ($mode == 'umk') //Uang Muka Karyawan
    {
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $desc = $this->migrasi_title . ' Uang Muka Karyawan';
      $tgl = $this->migrasi_tgl;
      $addesc = 'UM Karyawan ';
    }
    elseif ($mode == 'dps') //Uang Muka Pembelian
    {
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $desc = $this->migrasi_title . ' Uang Muka Pembelian';
      $tgl = $this->migrasi_tgl;
      $addesc = 'UM Pembelian ';
    }
    elseif ($mode == 'htunbilled')
    {
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $desc = $this->migrasi_title . ' Hutang UnBilled';
      $tgl = $this->migrasi_tgl;
      $addesc = 'Hutang Unbilled ';
    }
    elseif ($mode == 'pk') //Piutang Karyawan
    {
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
      $desc = $this->migrasi_title . ' Piutang Karyawan';
      $tgl = $this->migrasi_tgl;
      $addesc = 'Piutang Karyawan ';
    }


    $coaid_migrasi_asset = 4786;
    $coaid_migrasi_liab = 4787;
    $coaid_migrasi_pl = 4788;
    
    $base->db->BeginTrans();
    

    if ($mode != '') //bukan non subledger
    {
      $sql = "INSERT INTO gl_trans (create_id,modify_id,gttid,trans_date,gcid,curr_rate,description,glstatus,gltid) VALUES (1,1,1,'$tgl',0,1,'$desc',4,$gltid)";
      $ok = $base->db->Execute($sql);
      if (!$ok)
      {
        $msg = nl2br($base->db->ErrorMsg());
        $base->db->RollbackTrans();
        return $this->sub_error_migration($base,$msg);
      }
    }
    else //non subledger
    {
      $ok = true;
    }


    loadclass('bs_csvutil');
    $bs = new bs_csvutil();
    $i = 0;
    $coaids = $debs = $cres = $joids = array();
    $sep = ',';

    while (!feof($fp))
    {
      $str = rtrim(fgets($fp,16384));
      $csv = $bs->csvArrayToArray(array($str),$sep);
      if ($i == 0) //check for separator first and other rewuirement
      {
        if (count($csv[0]) < 7)
        {
          $old_csv = $csv;
          $sep = ';';
          $csv = $bs->csvArrayToArray(array($str),$sep);
          //check again
          if (count($csv[0]) < 7)
          {
            //print_r($old_csv);
            //print_r($csv);
            return $this->sub_error_migration($base,"CSV Tidak valid. Harus ada kolom a/c_no  a/c_name  date  form_no description debet credit  balance wo_no  sub_gl");
          }
        }
        if (strtolower($csv[0][0]) != 'a/c_no') return $this->sub_error_migration($base,"Kolom ke 1 harus: a/c_no");
        if (strtolower($csv[0][5]) != 'debet') return $this->sub_error_migration($base,"Kolom ke 6 ({$csv[0][5]}) harus: debet");
        if (strtolower($csv[0][6]) != 'credit') return $this->sub_error_migration($base,"Kolom ke 7 harus: credit");
        //skip header
        $i++;
        continue;
      }
      
      if ($csv[0][0]=='') 
      {
        $i++;
        continue;
      }

      //untuk acc mig ...
      //$csv[0][5] = round($csv[0][5]);
      //$csv[0][6] = round($csv[0][6]);

      //bila sama2 nol lewat
      /*
      if ($csv[0][5] == 0 && $csv[0][6] == 0)
      {
        $i++;
        continue;
      }
      */
      
      $gltype = intval(substr($csv[0][0],0,1));
      if ($gltype==1)
      {
        $debs['asset'] += $csv[0][5];
        $cres['asset'] += $csv[0][6];
      }
      elseif ($gltype==2)
      {
        $debs['liab'] += $csv[0][5];
        $cres['liab'] += $csv[0][6];
      }
      elseif ($gltype>=3)
      {
        $debs['pl'] += $csv[0][5];
        $cres['pl'] += $csv[0][6];
      }
      else
      {
        $base->db->RollbackTrans();
        return $this->sub_error_migration($base,"Tidak boleh ada migrasi account header '3'");
      }

      $wocode = ereg_replace("'","''",$csv[0][8]);
      $desc = $addesc . ereg_replace("'","''",$csv[0][4]);

      //find coaid
      if ($coaids[$csv[0][0]] == '')
      {
        $sql = "SELECT setup_link FROM global_setup a where a.setup_group='accounting_coa_mapping' AND a.setup_name='{$csv[0][0]}'";
        $coaids[$csv[0][0]] = $base->dbGetOne($sql);
      }
      $coaid = $coaids[$csv[0][0]];

      //find joid (if existed)
      $joid = 'NULL';
      if ($csv[0][8]!= '' && (substr($csv[0][8],-4) != '0000') && $joids[$csv[0][8]] == '')
      {
        $sql = "SELECT joid FROM job_order WHERE poid IS NOT NULL AND lower(jocode)='".strtolower($csv[0][8]."'");
        $joids[$csv[0][8]] = $base->dbGetOne($sql);
        $joid = $joids[$csv[0][8]];
        if ($joid == '') $joid = 'NULL';
      }

      //$base->db->debug = true;
      $reff_id = 'NULL';
      $tgl = 'NOW()';
      //find pid if piutang karyawan
      if (($mode != 'ob') && (rtrim($csv[0][0])=='112310'))
      {
        $sql = "SELECT pid FROM person WHERE code='{$csv[0][9]}'";
        $reff_id = $base->dbGetOne($sql);
        if ($reff_id == '') 
        {
          //create
          $names = explode('-',$csv[0][4]);
          if (count($names)<2)
          {
            $names = explode(',',$csv[0][4]);
            if (count($names)<2)
            {
              $nama = $csv[0][4];
            }
            else
            {
              $nama = $names[0];
            }
          }
          else
          {
            $nama = $names[0];
          }
          $nama = str_replace("'","''",$nama);
          //echo "TESTAH NAME:$nama {$csv[0][4]}<br>";$ok = false;
          $sql = "INSERT INTO person (create_id,modify_id,code,name_real,sex) VALUES (1,1,'{$csv[0][9]}','$nama','l')";
          if ($ok) $ok = $base->dbquery($sql);
          if ($ok) $reff_id = $base->dbGetOne("SELECT CURRVAL('person_pid_seq')");
        }
      }
      elseif (($mode != 'ob') && (rtrim($csv[0][0])=='112630')) //um karyawan
      {
        $sql = "SELECT pid FROM person WHERE code='{$csv[0][9]}'";
        $reff_id = $base->dbGetOne($sql);
        if ($reff_id == '') 
        {
          //create
          $nama = $csv[0][10];
          $nama = str_replace("'","''",$nama);
          $sql = "INSERT INTO person (create_id,modify_id,code,name_real,sex) VALUES (1,1,'{$csv[0][9]}','$nama','l')";
          if ($ok) $ok = $base->dbquery($sql);
          if ($ok) $reff_id = $base->dbGetOne("SELECT CURRVAL('person_pid_seq')");
        }
        $tgl = "'".$dp->iddate2isodate(str_replace('/','-',$csv[0][2]))."'";
      }
      elseif (($mode != 'ob') && (rtrim($csv[0][0])=='112610')) //um pembelian
      {
        $sql = "SELECT coid FROM company WHERE cocode='{$csv[0][9]}'";
        $reff_id = $base->dbGetOne($sql);
        if ($reff_id == '') 
        {
          //create
          $nama = $csv[0][4];
          $nama = str_replace("'","''",$nama);
          $sql = "INSERT INTO company (create_id,modify_id,is_supplier,cocode,coname) VALUES (1,1,'t','{$csv[0][9]}','$nama')";
          if ($ok) $ok = $base->dbquery($sql);
          if ($ok) $reff_id = $base->dbGetOne("SELECT CURRVAL('company_coid_seq')");
        }
        $tgl = "'".$dp->iddate2isodate(str_replace('/','-',$csv[0][2]))."'";
      }
      elseif (($mode != 'ob') && (rtrim($csv[0][0])=='221010')) //ht unbilled
      {
        $sql = "SELECT coid FROM company WHERE cocode='{$csv[0][9]}'";
        $reff_id = $base->dbGetOne($sql);
        if ($reff_id == '') 
        {
          //create
          $names = explode('-',$csv[0][4]);
          if (count($names)<2)
          {
            $nama = '(added from hutang unbilled) '.$csv[0][4];
          }
          else
          {
            $namess = explode(' ',$names[1]);
            if (count($namess)<2) $nama = rtrim($names[1]);
            else $nama = rtrim($namess[1]);
          }
          $nama = str_replace("'","''",$nama);

          $sql = "INSERT INTO company (create_id,modify_id,is_supplier,cocode,coname) VALUES (1,1,'t','{$csv[0][9]}','$nama')";
          if ($ok) $ok = $base->dbquery($sql);
          if ($ok) $reff_id = $base->dbGetOne("SELECT CURRVAL('company_coid_seq')");
        }
        $tgl = "'".$dp->iddate2isodate(str_replace('/','-',$csv[0][2]))."'";
      }


      if ($wocode != '') $wocode = "[[$wocode]]";
      //pau: untuk uk karyawan
      //$sql = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote,joid,reff_id,create_time) VALUES (1,1,1,$gltid,$coaid,{$csv[0][5]},{$csv[0][6]},'(Migrasi 2007) $wocode {$csv[0][3]} {$csv[0][2]} [Acc. {$csv[0][0]}] {$csv[0][4]} $desc',$joid,$reff_id,$tgl)";

      //pau
      if ($mode != '')
      {
        $sql = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote,joid,reff_id,create_time) VALUES (1,1,1,$gltid,$coaid,{$csv[0][5]},{$csv[0][6]},'(Migrasi 2007) $wocode {$csv[0][3]} {$csv[0][2]} [Acc. {$csv[0][0]}] $desc',$joid,$reff_id,$tgl)";
        //$sql = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote,joid,reff_id,create_time) VALUES (1,1,1,$gltid,$coaid,{$csv[0][5]},{$csv[0][6]},'{$csv[0][3]} {$csv[0][2]} $desc',$joid,$reff_id,$tgl)";

        if ($ok) $ok = $base->db->Execute($sql);
        else
        {
          $msg = nl2br($base->db->ErrorMsg());
          $base->db->RollbackTrans();
          return $this->sub_error_migration($base,$msg);
        }
      }
      else //non subledger input debet credit
      {
        $sql = "INSERT INTO gl_trans (create_id,modify_id,gttid,trans_date,gcid,curr_rate,description,glstatus) VALUES (1,1,10,'{$csv[0][2]}',0,1,'(Migrasi 2007) Non S/L : {$csv[0][3]}',4)";

        if ($ok) $ok = $base->db->Execute($sql);
        else
        {
          $msg = nl2br($base->db->ErrorMsg()). "<br>\r\n$sql<br>";
          $base->db->RollbackTrans();
          return $this->sub_error_migration($base,$msg);
        }

        $sql = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote,joid,reff_id,create_time) VALUES (1,1,1,CURRVAL('gl_trans_gltid_seq'),$coaid,{$csv[0][5]},{$csv[0][6]},'(Migrasi 2007) $wocode {$csv[0][3]} {$csv[0][2]} [Acc. {$csv[0][0]}] $desc',$joid,$reff_id,'{$csv[0][2]}')";
        if ($ok) $ok = $base->db->Execute($sql);
        else
        {
          $msg = nl2br($base->db->ErrorMsg()). "<br>\r\n$sql<br>";
          $base->db->RollbackTrans();
          return $this->sub_error_migration($base,$msg);
        }

        $old_sql = $sql;

        //migrasi
        if ($gltype==1)
        {
          $coaid = $coaid_migrasi_asset;
        }
        elseif ($gltype==2)
        {
          $coaid = $coaid_migrasi_liab;
        }
        elseif ($gltype>3)
        {
          $coaid = $coaid_migrasi_pl;
        }


        $sql = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote,joid,reff_id,create_time) VALUES (1,1,1,CURRVAL('gl_trans_gltid_seq'),$coaid,{$csv[0][6]},{$csv[0][5]},'(Migrasi 2007) $wocode {$csv[0][3]} {$csv[0][2]} [balance to Acc. {$csv[0][0]}] $desc',$joid,$reff_id,'{$csv[0][2]}')";

        if ($ok) $ok = $base->db->Execute($sql);
        else
        {
          $msg = nl2br($base->db->ErrorMsg()). "<br>\r\n $old_sql <br>";
          $base->db->RollbackTrans();
          return $this->sub_error_migration($base,$msg);
        }

        echo "Non S/L: $i<br>\r\n";
      }

      $i++;
      //if ($i > 250) $ok = false;
    }


    //pau
    if ($mode == '') //non subledger
    {
      if ($ok)
      {
        $base->db->CommitTrans();
        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE',"<h2>OK</h2>");
        $this->tpl = $tpl;
        return;
      }
      else
      {
        $msg = $base->db->ErrorMsg();
        echo "TEST... $msg";
        $base->db->RollbackTrans();
        echo "TEST...";
        EXIT;
        return $this->sub_error_migration($base,$msg);
      }
    }
    
    //migrasi asset
    $val = $debs['asset'] - $cres['asset'];
    if ($val>0) { $debet = 0;     $credit = $val; }
    else        { $debet = abs($val);  $credit = 0; }
    
    $sql_asset = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote) VALUES (1,1,1,$gltid,$coaid_migrasi_asset,$debet,$credit,'(Migrasi 2007)  Acc. 999901 Migrasi Asset')";
    if ($ok && (round($debet+$credit)!=0)) $ok = $base->db->Execute($sql_asset);
    
    //migrasi liabilities
    $val = $cres['liab'] - $debs['liab'];
    if ($val>0) { $debet = $val;  $credit = 0; }
    else        { $debet = 0;     $credit = abs($val); }
    
    //echo "ok=$ok";
    $sql_liab = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote) VALUES (1,1,1,$gltid,$coaid_migrasi_liab,$debet,$credit,'(Migrasi 2007)   Acc. 999902 Migrasi Liabilities')";
    if ($ok && (round($debet+$credit)!=0)) $ok = $base->db->Execute($sql_liab);
    //echo "ok=$ok";

    //migrasi p/l
    $val = $cres['pl'] - $debs['pl'];
    if ($val>0) { $debet = $val;  $credit = 0; }
    else        { $debet = 0;     $credit = abs($val); }
    
    $sql_pl = "INSERT INTO gl_transdetail (create_id,modify_id,curr_rate,gltid,coaid,debet,credit,detailnote) VALUES (1,1,1,$gltid,$coaid_migrasi_pl,$debet,$credit,'(Migrasi 2007)  Acc. 999903 Migrasi P/L')";
    if ($ok && (round($debet+$credit)!=0)) $ok = $base->db->Execute($sql_pl);

    //echo "\r\n<br>$sql_asset <br>$sql_liab<br>$sql_pl<br>";


    if ($ok)
    {
      $base->db->CommitTrans();
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE',"<h2>OK</h2>");
      $this->tpl = $tpl;
    }
    else
    {
      $msg = $base->db->ErrorMsg();
      echo "TEST... $msg";
      $base->db->RollbackTrans();
      echo "TEST...";
      EXIT;
      return $this->sub_error_migration($base,$msg);
    }
    
  }/*}}}*/
 
  function sub_error_migration ($base,$errmsg)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',"<font color=red><h3>ERROR: $errmsg</h3><br>".$base->kcfg['backh']);
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_do_nilai_rbo ($base)/*{{{*/
  {
    set_time_limit(0);
    $files = $base->get_uploaded_files('file',array('csv'),false,true);
    //print_r($files);
    $fp = @fopen($files[0]['tmp_name'],'r');
    if (!$fp)
    {
      return $this->sub_error_migration($base,'Can not open '.htmlentities($files[0]['tmp_name']));
      //htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
    }

    //!!!!!!!!!!!!!!!!!!!!!STATIC PARAMS!!!!!!!!!!!!!!!!!!!!!!
    //no static params ....


    loadclass('bs_csvutil');
    $bs = new bs_csvutil();
    $i = 0;
    $ok = true;
    $joids = array();
    $sep = ',';
    while (!feof($fp))
    {
      $str = rtrim(fgets($fp,16384));
      $csv = $bs->csvArrayToArray(array($str),$sep);
      if ($i == 0) //check for separator first and other rewuirement
      {
        if (count($csv[0]) < 2)
        {
          $sep = ',';
          $csv = $bs->csvArrayToArray(array($str),$sep);
          //check again
          if (count($csv[0]) < 2)
          {
            return $this->sub_error_migration($base,"CSV Tidak valid. Harus ada kolom a/c_no  a/c_name  date  form_no description debet credit  balance wo_no  sub_gl");
          }
        }
        $csv[0][1] = trim(rtrim($csv[0][1]));
        if (strtolower($csv[0][0]) != 'wo') return $this->sub_error_migration($base,"Kolom ke 1 harus: WO");
        if (strtolower($csv[0][1]) != 'p_ttxp') return $this->sub_error_migration($base,"Kolom ke 2 harus: P_TTXP (:{$csv[0][1]}:)");
        //skip header
        $i++;
        continue;
      }
      
      if ($csv[0][0]=='') 
      {
        $i++;
        continue;
      }

      //find joid (if existed)
      $joid = '';
      if ($csv[0][0]!= '' && (substr($csv[0][0],-4) != '0000') && $joids[$csv[0][0]] == '')
      {
        $sql = "SELECT joid FROM job_order WHERE poid IS NOT NULL AND lower(jocode)='".strtolower($csv[0][0]."'");
        $joids[$csv[0][0]] = $base->dbGetOne($sql);
        $joid = $joids[$csv[0][0]];
        if ($joid != '')
        {
          $sql = "UPDATE job_order SET rbo_amount_migration=coalesce(rbo_amount_migration,0)+{$csv[0][1]} WHERE joid=$joid";
          //echo $sql.'<br>';
          //print_r($csv);
          //$base->db->debug = true;
          if ($ok) $ok = $base->db->Execute($sql);
          else
          {
            $msg = nl2br($base->db->ErrorMsg());
            $base->db->RollbackTrans();
            return $this->sub_error_migration($base,$msg);
          }
        }
      }
      $i++;
    }
    
    if ($ok)
    {
      $base->db->CommitTrans();
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE',"<h2>OK</h2>");
      $this->tpl = $tpl;
    }
    else
    {
      $msg = $base->db->ErrorMsg();
      $base->db->RollbackTrans();
      return $this->sub_error_migration($base,$msg);
    }
    
  }/*}}}*/

  function sub_do_migrate_sales($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();

    /************* STATIC VARS *************/
    $tipes = array(
      'tt2' => 3045,//fabrikasi
      'ac4' => 3045,//fabrikasi
      'ac5' => 3045,//fabrikasi
      'ac2' => 3045,//fabrikasi
      'ts2' => 3045,//fabrikasi
      'tw2' => 3045,
      'tt5' => 3046, //sipil
      '8tt' => 3049,//transport
      'ac1' => 3047,//ducting
      'im3' => 3047,//ducting
      'd01' => 3046,
      'tt3' => 3046,//cme
      'tw3' => 3046,//cme
      'tw4' => 3046,
      'tw5' => 3046,//cme
      'tt7' => 3046,
      'tt8' => 3049,//transport
      'tt1' => 3046,//cme
      'ot5' => 3046,//cme
      'ot8' => 3049,//transport
      'ws' => 3045,//fabrikasi
      'ss2' => 3046,//cme
      'n01' => 3046,//cme
      'xxx' => 3284,//migrasi
    );
      
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";

      //$tgl = $this->migrasi_tgl;
      $tgl = '2006-12-31';

      // Insert gl_trans
      //$sql = "select * from gl_trans where description='{$this->migrasi_title} SALES'";
      //$rs = $base->dbQuery($sql);
      //if ($rs->EOF)
      if (1==1)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'{$this->migrasi_title} SALES',1,1,'{$tgl}')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_HUF  = 3045; // Temporary point to Hasil Usaha Fabrikasi
      
      /*$base->dbGetOne("Select setup_link from global_setup 
      where setup_group='accounting_coa_mapping' and setup_value='Harga Pokok Material'");
       */

      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='gl_transdetail')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              $data[$test[0][1]]['joid'] = $joid_misc;              
            }            

            //cari coaid
            $mycoaid = 0;
            foreach ($tipes as $k=>$v)
            {
              if (eregi($k,$data[$test[0][1]]['code']))
              {
                $mycoaid = $v;
                break;
              }
            }
            $data[$test[0][1]]['coaid'] = $mycoaid;
            // Cek COAID
            //$data[$test[0][1]]['coaid'] = $coaid_HUF; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Account Default Pendapatan {$data[$test[0][1]]['code']} tidak ditemukan";
              $ok  = false;
            }
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),
              'credit'     => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi SALES WO : '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
          }
        }
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi P/L'"),              
          'debet'      => $jml_kredit,
          'credit'     => $jml_debet,                            
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data SALES',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
    }
    else 
    {
      $ok  = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/

  function sub_do_migrate_wip($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";

      // Insert gl_trans
      //$sql = "select * from gl_trans where description='{$this->migrasi_title} WIP'";
      //$rs = $base->dbQuery($sql);
      //if ($rs->EOF)
      if (1==1)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'{$this->migrasi_title} WIP',1,1,'2007-08-31')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_WIP  = 2897; // Temporary point to WIP
      
      /*$base->dbGetOne("Select setup_link from global_setup 
      where setup_group='accounting_coa_mapping' and setup_value='Harga Pokok Material'");
       */

      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='gl_transdetail')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              $data[$test[0][1]]['joid'] = $joid_misc;              
            }            

            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_WIP; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default WIP Fabrikasi tidak ada";
              $ok  = false;
            }
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),
              'credit'     => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi WIP WO : '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
          }
        }
      }      
      fclose($fp);                        
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi Asset'"),              
          'debet'      => $jml_kredit,              
          'credit'     => $jml_debet,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data WIP',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
    }
    else 
    {
      $ok  = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/

  function sub_do_migrate_joamount_rbo($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();
    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames

    if((count($files) > 0) )
		{
      $file_csv = $files[0]['tmp_name'];      
    }

    if ($fp = @fopen($file_csv, 'r'))
    {
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      $msg ="";
/*
      // Insert gl_trans
      $sql = "select * from gl_trans where description='Migrasi SALES April 2007'";
      $rs = $base->dbQuery($sql);
      if ($rs->EOF)
      {
        $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') ");
        $sql = "Insert into gl_trans (gltid,gttid,description,modify_id,create_id,trans_date) 
        values ({$gltid},1,'Migrasi SALES April 2007',1,1,'2007-04-30')";
        $ok  = $base->dbQuery($sql);
      }
      else
      {
        $gltid = $rs->fields['gltid'];
      }
      
      $jml_debet  = 0;
      $jml_kredit = 0;
      $coaid_HUF  = 3045; // Temporary point to Hasil Usaha Fabrikasi
  */    
      /*$base->dbGetOne("Select setup_link from global_setup 
      where setup_group='accounting_coa_mapping' and setup_value='Harga Pokok Material'");
       */

      /*
       * Block cos not all JO where uploaded
      $rs = $base->dbQuery("Select * from job_order where upper(jodesc) like upper('%XXX5TT707%') and jotype=1");
      if (!$rs->EOF)
        $joid_misc = $rs->fields['joid'];
      else
      {
        $msg = "JO Misclenous Tidak ada :";
        $ok  = false;
      }
       */
      $joid_misc = "NULL";
      while ((!feof($fp)) && ($ok) ) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        $test     = $csv->csvStringToArray($contents,',','none',false,true,false);
        // Direct TO DB
        $data = array();

        if ($test[0][0]=="field")
        {
          // Field
          for ($i=2;$i<count($test[0]);$i++)
          {
            if ($test[0][$i])
              $field[$test[0][1]][] = $test[0][$i];
          }          
        }
        elseif ($test[0][0]=="data")
        {
          // Data         
          for ($i=0;$i<count($field[$test[0][1]]);$i++)
          {
            if ($test[0][$i+2])
              $data[$test[0][1]][$field[$test[0][1]][$i]] = $test[0][$i+2];
          }
          
          $data[$test[0][1]]['create_id'] = $_SESSION['userdata']->pid;
          $data[$test[0][1]]['modify_id'] = $_SESSION['userdata']->pid;

          if ($test[0][1]=='rbojoamount')
          {
            // Cek JO
            //$base->db->debug=true;
            $rs = $base->dbQuery("Select * from job_order 
              where upper(jocode) = upper('{$data[$test[0][1]]['code']}') 
              and jotype=1");
            
            //$base->db->debug=false;

            if (!$rs->EOF)
              $data[$test[0][1]]['joid'] = $rs->fields['joid'];
            else
            {
              //$data[$test[0][1]]['joid'] = $joid_misc;  
              $msg = "JO ".$data[$test[0][1]]['code']." Tidak ada :";
              $ok  = false;
            }
            
            if ($ok)
            {
              $sql = "update job_order set joamount=".floatval($data[$test[0][1]]['joamount']).
                ",rbo_amount_migration=".floatval($data[$test[0][1]]['rbo'])." where joid=".$data[$test[0][1]]['joid'];
              $ok  = $base->dbQuery($sql);
            }

/*
            // Cek COAID
            $data[$test[0][1]]['coaid'] = $coaid_HUF; 
            if ($data[$test[0][1]]['coaid']==0)
            {
              $msg .= "<br>Default PEndapatan TOWER Fabrikasi tidak ada";
              $ok  = false;
            }
            */
            
         }

/*          
          if (($ok)&&($data[$test[0][1]]['myamount']<0))
          {
            // Insert gl_ap_ar
            $temp = $data[$test[0][1]]['myamount'];
            $data[$test[0][1]]['myamount_curr'] = $data[$test[0][1]]['myamount_curr'] * -1;
            $data[$test[0][1]]['myamount']      = $data[$test[0][1]]['myamount'] * -1;

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$data[$test[0][1]]);
            $ok  = $base->dbQuery($sql);
            
            $data[$test[0][1]]['myamount_curr'] = $temp;
            $data[$test[0][1]]['myamount']      = $temp;
          }
 */        
          /*
          if (($ok)&&($data[$test[0][1]]['joid']!="NULL")&&($data[$test[0][1]]['myamount']!=0))
          {
            // Insert gl_trans_detail
            $gl_det = array(
              'gltid'      => $gltid,
              'coaid'      => $data[$test[0][1]]['coaid'],              
              'joid'       => $data[$test[0][1]]['joid'],              
              'debet'      => ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0),
              'credit'     => ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']),
              'create_id'  => $data[$test[0][1]]['create_id'],              
              'modify_id'  => $data[$test[0][1]]['modify_id'],              
              'detailnote' => 'Migrasi SALES WO : '.$data[$test[0][1]]['wocode'].", Code :".$data[$test[0][1]]['code'],
            );

            $sql = "select * from gl_transdetail where 1=2";
            $rs  = $base->dbQuery($sql);
            $sql = $base->db->getInsertSql($rs,$gl_det);
            $ok  = $base->dbQuery($sql);
            
            $jml_debet  += ($data[$test[0][1]]['myamount']<0?(-1 * $data[$test[0][1]]['myamount']):0);
            $jml_kredit += ($data[$test[0][1]]['myamount']<0?0:$data[$test[0][1]]['myamount']);
          }
          */
        }
      }      
      fclose($fp);       
      /*
      // Insert gl_trans_detail Migrasi P/L
      if ($ok) 
      {
        $gl_det = array(
          'gltid'      => $gltid,
          'coaid'      => $base->dbGetOne("select setup_link from global_setup 
          where setup_group='accounting_coa_mapping' and setup_value='Migrasi P/L'"),              
          'debet'      => $jml_debet,              
          'credit'     => $jml_kredit,              
          'create_id'  => $_SESSION['userdata']->pid,              
          'modify_id'  => $_SESSION['userdata']->pid,              
          'detailnote' => 'Migrasi Data SALES',
        );
        $sql = "select * from gl_transdetail where 1=2";
        $rs  = $base->dbQuery($sql);
        $sql = $base->db->getInsertSql($rs,$gl_det);
        $ok  = $base->dbQuery($sql);
      }
      */
    }
    else 
    {
      $ok  = false;
      $msg = 'Failed while saving file.';      
    }

    if((!$ok)||($msg!=''))
    {
      $msg .= $base->db->ErrorMsg();
      $base->db->rollbacktrans();
      return $this->sub_error_migration($base,$msg);
    }
    else 
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/

}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
