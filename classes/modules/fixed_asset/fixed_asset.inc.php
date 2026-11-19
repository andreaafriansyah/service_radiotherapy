<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App fixed_asset
 *
*/

loadClass('dateparse');

class fixed_asset extends modules
{
  var $tpl = "";
  var $modname = "Accounting";
  var $pesan = "";

  var $msg = '';
  // Range for migration Fixed Assets
  var $migration_date_cumul   = "1/1/2007";
  var $migration_date_detail  = "7/31/2007";
  var $is_real_depre_enable   = true;
  var $transdate_gl = 0;
  var $limit_atas   = "";
  var $limit_bawah  = "";

  var $day_limit = 32; //bila tgl beli < tgl ini maka disusutkan pd bln tsb.

  var $allsql = array();


  //parameter 'base' is a caller class that extends base class
  function fixed_asset(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("fixed_asset: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("fixed_asset: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else 
      return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_fixed_asset_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu_report_keuangan.html");
    $tpl->Assign('SUBMODULENAME','Fixed Asset');
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      $base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&' 
      . MYSID,
      $base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&' 
      . MYSID,
      $base->getLang('Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&' 
      . MYSID,
      $base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&' 
      . MYSID,

      );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_update_fa ($base)/*{{{*/
  {  
    #$base->db->debug = true;
    $tpl = $base->_get_tpl('fixed_asset_update_fa.html');
    $sql = "SELECT /*format_facode(a.gfaid,a.fatid,a.original_startdate) */
              -- format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY'))
              COALESCE(a.gfacode_seq, '') ||' '||a.gfacode||' '||a.gfaname, a.gfaid
            FROM gl_fixed_asset a 
            LEFT JOIN mst_perusahaan_fixed_asset c ON (CASE WHEN COALESCE(a.kode_supp_asset,'')='' THEN '0' ELSE a.kode_supp_asset END)::integer = c.mpfaid
            JOIN fixed_asset_type b ON a.fatid=b.fatid
            WHERE  a.gfastatus=4
            ORDER BY --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY'))
              gfacode_seq, a.gfacode";
    $rs = $base->dbquery($sql);
		$sql2 = "SELECT fatname,fatid FROM fixed_asset_type ORDER BY fatname";
		$rs2 = $base->dbQuery($sql2);
    $data = array(
      'depreon' => $this->get_var('depreon',date('m-Y')),
      'MSG'     => '<font color=red>'.$this->pesan.'</font>',
      'ECHO'    => "",
      'facode' => $this->get_var('facode'),
      'CBFACODE' => $rs->getMenu2('gfaid',$this->get_var('gfaid'),true,false,0),
			'CB_KATEGORI' => $rs2->getMenu2('fatid',$this->get_var('fatid'),true,false,0),
      'MOD'           => 'fixed_asset',
      'SUB'           => $this->get_var('__submenu'),      
      'SID'           => MYSID,
      );
    $tpl->assign($data);
    //$tpl->Assign('ECHO',$this->_update_fa ($base,$tpl));
    $this->tpl = $tpl;  
  }/*}}}*/

  function sub_update_fa_act ($base)/*{{{*/
  {  
    if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

    //pau: lock dulu ah ...
    $base->db->beginTrans();
    $sql = "SELECT * FROM gl_fixed_asset FOR UPDATE";

    $facode = $this->get_var('facode');
		$fatid = $this->get_var('fatid');
    //die("INI: $facode");

    $tpl      = $base->_get_tpl('fixed_asset_update_fa.html');    
    //print('<pre>');  
    if ($this->get_var('radiobutton','true')=='true')
    {      
      $this->is_real_depre_enable = true;
      //echo("HHHHHHH");
    }
    else
    {
      $this->is_real_depre_enable = false;      
      //echo("XXXXXXX");
    }
    //print('</pre>');
    //die();


    $depreon  = $this->get_var('depreon');
    $temp = array();    
    $temp = explode('-',$depreon);

    if (count($temp)!=2)
    {
      $this->pesan = "Invalid Date";
      return $this->sub_update_fa($base);
    }

    // Cek Bulan
    if (($temp[0]>12) || ($temp[0]<1))
    {
      $this->pesan = "Invalid MONTH";
      return $this->sub_update_fa($base);
    }
    
    // Cek Bulan
    if ($temp[1] < 1907) 
    {
      $this->pesan = "Invalid YEAR";
      return $this->sub_update_fa($base);
    }

    // Cek Bulan & Tahun dengan tanggal sekarang
    //if (($temp[0] > date('n')) && ($temp[1] > date('Y')))    
    if (strtotime("{$temp[0]}/1/$temp[1]") > mktime())
    {
      $this->pesan = "Bulan dan tahun anda pilih melewati tanggal hari ini : ".(date('F, j Y'));
      return $this->sub_update_fa($base);
    }
    elseif (($temp[0] == date('n')) && ($temp[1] == date('Y')))
    {
      $dayendofMonth      = date('t',mktime(0,0,0,($temp[0])+1,0,$temp[1]));              
      if(date('j')!=$dayendofMonth)
      {        
        $this->pesan = "Belum memasuki masa penyusutan pada ".(date('F, j Y',strtotime("{$temp[0]}/$dayendofMonth/$temp[1]")));
        return $this->sub_update_fa($base);
      }
    }

    if ($this->is_real_depre_enable)
    {
     //echo 1;
      $dayendofMonth      = date('t',mktime(0,0,0,($temp[0])+1,0,$temp[1]));
      $this->limit_atas   = "{$temp[0]}/$dayendofMonth/$temp[1]";
      //$base->db->debug=true;

      $sql  = "select to_char(date(max(a.regdate)),'MM/DD/YYYY') AS limit_bawah,MAX(DATE(a.regdate)) AS maxdate from gl_fixed_asset_reg a";
      if ($facode != '')
      {
        $sql .= " ,gl_fixed_asset b
                  LEFT JOIN mst_perusahaan_fixed_asset d ON b.kode_supp_asset::integer = d.mpfaid, fixed_asset_type c WHERE a.gfaid=b.gfaid AND b.fatid = c.fatid AND /*format_facode(b.gfaid,b.fatid,b.original_startdate)*/
                  --format_facode(d.kode_perusahaan,b.fatid,split_part(b.location,'-',1),split_part(b.location,'-',2),TO_CHAR(b.startdate,'MM'),TO_CHAR(b.startdate,'YY'))
                  gfacode_seq
          ='$facode'";
      }
      $rsc = $base->dbquery($sql);
      $this->limit_bawah  = $rsc->fields['limit_bawah'];
      $maxdate = $rsc->fields['maxdate'];

      //$this->limit_bawah  = '01/01/1970';
  
      $echo  = "";
      $echo .= '<pre>';
      $echo .= 'Batas Bawah :'.$this->limit_bawah;
      $echo .= '<br>Batas Atas  :'.$this->limit_atas;
      $echo .= '</pre>';
      if ((strtotime($this->limit_atas)) < (strtotime($this->limit_bawah)) AND false)
      {
        if ($facode == '')
        {
          //$base->db->debug = true;
          //list mana saja yg harus manual
          $sql = "SELECT --format_facode(d.kode_perusahaan,b.fatid,split_part(b.location,'-',1),split_part(b.location,'-',2),TO_CHAR(b.startdate,'MM'),TO_CHAR(b.startdate,'YY')) AS facode
                    gfacode_seq, MAX(a.regdate),b.gfaname
          FROM gl_fixed_asset b 
          INNER JOIN fixed_asset_type c ON (b.fatid = c.fatid)
          LEFT JOIN mst_perusahaan_fixed_asset d ON (b.kode_supp_asset::integer = d.mpfaid)
          LEFT JOIN gl_fixed_asset_reg a ON (a.gfaid=b.gfaid)
          WHERE b.gfastatus=4 AND DATE(b.startdate) <= DATE('{$temp[1]}-{$temp[0]}-$dayendofMonth')
          GROUP BY --format_facode(d.kode_perusahaan,b.fatid,split_part(b.location,'-',1),split_part(b.location,'-',2),TO_CHAR(b.startdate,'MM'),TO_CHAR(b.startdate,'YY'))
            gfacode_seq, b.gfaname
          HAVING MAX(COALESCE(a.regdate,'1994-01-01')) < DATE('{$temp[1]}-{$temp[0]}-$dayendofMonth')
          limit 8 ";
          $rs = $base->dbquery($sql);
          $facodes = '';
          while (!$rs->EOF)
          {
            if ($facodes != '') $facodes .= '<br>';
            $facodes .= $rs->fields['facode'] .' :: '. $rs->fields['gfaname'];
            $rs->moveNext();
          }
          if ($facodes != '') $myfacode = "<br>Berikut sebagian F/A yang harus di depresiasi satu persatu per bulan yang dimaksud: <br>$facodes";
          else $myfacode = "<br>Semua item F/A sudah ter depresiasi.";
        }
        else
        {
          $myfacode = "";
        }

        $this->pesan = "Penyusutan terakhir adalah ".(date('F, j Y',strtotime($this->limit_bawah))).". Tidak bisa Back Dated" . $echo . $myfacode;
        return $this->sub_update_fa($base);
      }
      
      // bila lolos kondisi diatas limit bawah diganti dengan tanggal awal penyusutan
      //$this->limit_bawah = "{$temp[0]}/1/$temp[1]";
    }
    else
    {
      $dayendofMonth                = date('t',mktime(0,0,0,($temp[0])+1,0,$temp[1]));
      $this->migration_date_detail  = "{$temp[0]}/$dayendofMonth/$temp[1]";      
    }

    
    $data = array(
      'depreon' => $depreon,
      'MSG'     => '<font color=red>'.$this->pesan.'</font>',
      
      'MOD'           => 'fixed_asset',
      'facode'           => $this->get_var('facode'),
      'SUB'           => $this->get_var('__submenu'),      
      'SID'           => MYSID,
      //'ECHO'          => $echo      
      );
    $tpl->assign($data);
    /* */
    $this->transdate_gl = date('Y-m-d',strtotime($this->limit_atas));

 
    if ($facode == '' && $fatid == '')
      $tpl->Assign('ECHO',$this->_update_fa ($base,$tpl));
    else if($fatid != '')
		{
			$this->tpl = $tpl;
      $tpl->Assign('ECHO',$this->_update_fa ($base,$tpl,'',$fatid));
		}
		else
    {
      $gfaid = $base->dbGetOne("SELECT a.gfaid FROM gl_fixed_asset a LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::integer = c.mpfaid, fixed_asset_type b WHERE /*format_facode(gfaid,fatid, original_startdate)*/
                  a.fatid=b.fatid
                 and --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) 
                    gfacode_seq = '$facode'");
      $this->tpl = $tpl;
      $tpl->Assign('ECHO',$this->_update_fa ($base,$tpl,$gfaid));
    }
    
    if ($this->pesan != "")
    {     
      //print('<pre>');
      //print("AAAAAAAAAAAAAAAAAAAAAAAAAAAAAa".$this->pesan);
      //print('</pre>');
      return $this->sub_update_fa($base);
    }

    $this->tpl = $tpl;  
  }/*}}}*/


  function _update_fa ($base,$tpl,$gfaid='',$fatid='')/*{{{*/
  { 
    $facode = $this->get_var('facode');
		$fatid = $this->get_var('fatid');
         // add by man
    $harcode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'last_data_wo'");
      $cekWriteOff = $base->dbGetOne("
SELECT count(*) AS total_data
FROM (
  SELECT
    CASE
      WHEN a.gfastatus = 5
       AND DATE(a.startdate) < DATE('$harcode')
      THEN 1
      ELSE COALESCE(h.jml_status1, 0)
    END AS jml_approvall_write_off_1,
    COALESCE(h.jml_status2, 0) AS jml_approvall_write_off_2
  FROM gl_fixed_asset a
  LEFT JOIN (
      SELECT
        al.ref_id AS gfaid2,
        SUM(CASE WHEN al.alstatus = 1 THEN 1 ELSE 0 END) AS jml_status1,
        SUM(CASE WHEN al.alstatus = 2 THEN 1 ELSE 0 END) AS jml_status2
      FROM approval_log al
      WHERE al.altype = 31
      GROUP BY al.ref_id
  ) h ON a.gfaid = h.gfaid2
  WHERE a.gfastatus = 5
) x
WHERE jml_approvall_write_off_1 = 0 AND jml_approvall_write_off_2 = 0;
      ");

      // add by man
      if($facode == '' && $fatid == '' && $cekWriteOff > 0){
          die("<script>alert('Masih ada $cekWriteOff Status Write Off yang belum di eksekusi Approve'); window.history.back();</script>");
      }

    // query pengecekkan khusus write off

    $sql_cek1 = "SELECT a.gfacode_seq AS facode, a.gfaid, a.gltid, a.gfacode,
        CASE
      WHEN a.gfastatus = 5
       AND DATE(a.startdate) < DATE('$harcode')
      THEN 1
      ELSE COALESCE(h.jml_status1, 0)
    END AS jml_approvall_write_off_1,
    COALESCE(h.jml_status2, 0) AS jml_approvall_write_off_2,
    gfastatus
    FROM gl_fixed_asset a
    LEFT JOIN (
        SELECT al.ref_id AS gfaid2,
              SUM(CASE WHEN al.alstatus = 1 THEN 1 ELSE 0 END) AS jml_status1,
              SUM(CASE WHEN al.alstatus = 2 THEN 1 ELSE 0 END) AS jml_status2
        FROM approval_log al
        WHERE al.altype = 31
        GROUP BY al.ref_id
    ) h
    ON a.gfaid = h.gfaid2
    WHERE 1=1";

    if(!empty($facode)){
      $sql_cek1 .= " AND LOWER(COALESCE(a.gfacode, '') || COALESCE(a.gfacode_seq, '')) = LOWER('$facode')";
    }

    if ($gfaid != '')
    {
      $sql_cek1 .= " AND a.gfaid=$gfaid";
    }
		
		if($fatid != ''){
			$sql_cek1 .= " AND a.fatid=$fatid";
    }
		
    $rs_cek1 = $base->dbQuery($sql_cek1);

    if (!$rs_cek1 || $rs_cek1->EOF) {
        die("<script>alert('Data aset tidak ditemukan atau terjadi kesalahan saat mengambil data.'); window.history.back();</script>");
    }

    $kode_assets_not_approved = [];

    while (!$rs_cek1->EOF) {
        $gfastatus = $rs_cek1->fields['gfastatus'];
        $jml1 = $rs_cek1->fields['jml_approvall_write_off_1'];
        $jml2 = $rs_cek1->fields['jml_approvall_write_off_2'];
        $kode_asset = trim($rs_cek1->fields['gfacode']) . trim($rs_cek1->fields['facode']);

        if ($gfastatus == 5 && $jml1 == 0 && $jml2 == 0) {
            $kode_assets_not_approved[] = $kode_asset;
        }

        $rs_cek1->MoveNext();
    }

    if (!empty($kode_assets_not_approved)) {
        $list_assets = implode(", ", $kode_assets_not_approved);
        die("<script>alert('Status Write Off untuk aset berikut belum diapprove: $list_assets'); window.history.back();</script>");
    }

    $sqla = "select coalesce(b.numbdepre,0) as numbdepre,coalesce(b.numbdepre,0) as numbdepreciation,
              a.*, extract(month from a.startdate) as startmonth,
              extract(year from a.startdate) as startyear,
              extract(day from a.startdate) as startday
              ,to_char(coalesce(b.maxdate, a.startdate),'MM/DD/YYYY') AS maxdate
              from gl_fixed_asset a 
              left join (
                  select b.gfaid,count(b.gfarid) as numbdepre
                  ,MAX(b.regdate) AS maxdate
              from gl_fixed_asset_reg b, gl_fixed_asset a
              where a.gfaid=b.gfaid AND DATE(b.regdate) >= DATE(a.startdate)
              group by b.gfaid) b on b.gfaid=a.gfaid
              LEFT JOIN (
                  SELECT al.ref_id AS gfaid2,
                        SUM(CASE WHEN al.alstatus = 1 THEN 1 ELSE 0 END) AS jml_status1,
                        SUM(CASE WHEN al.alstatus = 2 THEN 1 ELSE 0 END) AS jml_status2
                  FROM approval_log al
                  WHERE al.altype = 31
                  GROUP BY al.ref_id
              ) h ON a.gfaid = h.gfaid2
              INNER JOIN fixed_asset_category c ON a.fatid = c.fatid AND c.is_not_penyusutan IS NOT TRUE -- add ihsan
              where coalesce(b.numbdepre,0) < a.age_month 
              AND (
                a.gfastatus = 4
                OR (a.gfastatus = 5 AND COALESCE(h.jml_status2,0) > 0)
              ) 
    ";

    if(!empty($facode)){
      $sqla .= " AND LOWER(COALESCE(a.gfacode, '') || COALESCE(a.gfacode_seq, '')) = LOWER('$facode')";

    }

    if ($gfaid != '')
    {
      $sqla .= " AND a.gfaid=$gfaid";
    }
		
		if($fatid != ''){
			$sqla .= " AND a.fatid=$fatid";
		}

    //$base->db->debug=true;
    $rs = $base->dbQuery($sqla);    
    //$base->db->debug=false;
    $echo="";
    $dpre_acc = array();    
    $i=0;
    if (!$rs->EOF && ($this->pesan == ""))
    {
      //die('aaaa');
    }
    $n = 0;
    while ((!$rs->EOF) && ($this->pesan==""))
    {    
      //hack: limit bawah tergantung id fa
      $this->limit_bawah = $rs->fields['maxdate'];
      $n++;
      if ($n > 20000) die('too much depr..');
      $must ="";
      $sqlt = array();      
      $sqlt = $this->_shouldDepreceate_fa($base,$rs->fields['gfaid'],$rs->fields['minimum_value'],$rs->fields['original_amount'],
        $rs->fields['startday'],$rs->fields['startmonth'],
        $rs->fields['startyear'],$rs->fields['age_month'],
        $rs->fields['numbdepreciation'],($rs->fields['is_monthly']=='t'?1:0), $must);
      $echo.=++$i.")";      
      $echo.="<br>F/A: ".$rs->fields['gfaname'];
      //$echo.="<br> Start      : ".$rs->fields['startmonth']."/".$rs->fields['startday']."/".$rs->fields['startyear'];
      //$echo.="<br> Numb Depre : ".$rs->fields['numbdepre'];      
      $echo.=$must."<br>";

      //echo $must;
      //myprint_r($sqlt);
      //die ("hehehe");

      // Return dari _shouldDepreceate_fa adalah akumulasi penyusutan pada (<1/1/2007) => 'Before'
      // dan akumulasi penyusutan pada (1/1/2007 s/d 1/5/2007) 'After'
      if ((!$this->is_real_depre_enable) && (($sqlt['before']!=0) || ($sqlt['after']!=0)))
      {
        $dpre_acc[$rs->fields['fatid']][$rs->fields['dccid']]['before']  += $sqlt['before'];
        $dpre_acc[$rs->fields['fatid']][$rs->fields['dccid']]['after']   += $sqlt['after'];      
      }
      //print('<pre>');
      //print_r($sqlt);
      //print('</pre>');

      $rs->moveNext();
    }    

        //echo 'YES';
    if ((!$this->is_real_depre_enable) && (count($dpre_acc)>0))
    {
      $sqli = array();        
      
      foreach ($dpre_acc as $fatid => $val_bydccid)
      {        
        foreach ($val_bydccid as $dccid => $value)
        {
          $sqlt   = array();
          $sqlt   = $this->_act_depre_gl_migrasi($base,$fatid,$dccid,$value['before'],$value['after']);
          foreach ($sqlt as $i => $sql)
          {
            $sqli[] = $sql;
          }
        }
      }
      
    }

    $echo = "<script language='javascript'>alert('Update OK');</script>\n\n<!-- DEBUG:\n\n".str_replace("<br>","\n",$echo)."\n\n-->";
    
    if (count($this->allsql)>1)
    {
      //print('<pre>');
      //print_r($this->allsql);
      //print('</pre>');
      //die('<h1>END</h1>');

      $errmsg = '';
      //$errmsg = $base->array_trans_execute($sqli);  
      $errmsg = $base->array_trans_execute($this->allsql, false);
      if ($errmsg != '')
      {
        $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
        $echo = $this->tpl->parsedPage();
      }
    }
    return $echo;
  }/*}}}*/

  function _shouldDepreceate_fa ($base,$gfaid,$minval,$orgamount,$startday,$startmonth,$startyear,$age_month,$numbdepreciation,$tipe, &$must, $n=0)/*{{{*/
  {
    if ($n > 1400) die('too much loops ? ');
    //echo "DEBUG: gfaid=$gfaid ::{$this->limit_atas}::{$this->limit_bawah}<br>";

    $today= date('n/j/Y');
    $accumulated_depre = array();
    $accumulated_depre['before']  = 0;
    $accumulated_depre['after']   = 0;
    if ($tipe==1) // bulanan
    {            
      $dateEndOfMonth = date('t',date('n')."/0/$startyear");
      $monEndOfMonth  = date('n',($startmonth+$numbdepreciation)."/0/$startyear");      
      // this for using real time mode
      //$xx             = mktime(0,0,0,date('n'),date('j'),date('Y'))-mktime(0,0,0,$startmonth,$startday,$startyear);
      
      // this is for using parameterized Depreciation
      if ($this->is_real_depre_enable)
      {
        //$xx             = strtotime($this->limit_atas)-mktime(0,0,0,$startmonth,1,$startyear);
        $yy = (date('Y',strtotime($this->limit_atas))) - $startyear;
        //$must .= "(date('Y',strtotime({$this->limit_atas}))) - {$startyear} yy=$yy <br>";
        $mm = (date('n',strtotime($this->limit_atas))) - $startmonth;
        $xx = ($yy * 12) + ($mm);
        $today = (date('n/j/Y',strtotime($this->limit_atas)));
      }
      else // Migrasi
      {
        //$xx             = strtotime($this->migration_date_detail)-mktime(0,0,0,$startmonth,1,$startyear);
        $yy = (date('Y',strtotime($this->migration_date_detail))) - $startyear;
        $mm = (date('n',strtotime($this->migration_date_detail))) - $startmonth;
        $xx = ($yy * 12) + ($mm);
        $today = (date('n/j/Y',strtotime($this->migration_date_detail)));        
      }
      //echo '$yy : '.$yy.' $mm : '.$mm.' $xx :'.$xx;
      // this for using real time mode
      //$numbMustDepre  = date('n', $xx) ;
      //$numbMustDepre += 12 * (date('Y', $xx)-1970);      
      //$must.='<br> ---$XXXX-------:'.$numbMustDepre;

      //$must .= "xx=$xx startday=$startday > {$this->day_limit} <br>";
      
      // this is for using parameterized Depreciation
      $numbMustDepre  = $xx + ($startday > $this->day_limit?0:1);//+ ($numbdepreciation==0?1:0);
      //$must.='<br> ---$XXXX-------:'.$numbMustDepre; 

      //
      //echo "$numbMustDepre  = $xx + ($startday &gt; {$this->day_limit}?0:1);";
      
      //$numbMustDepre--;

      //$must.='<br> ---DEPRECIATION-------:'.$today; 
      //$must.='<br> ---AGE  -------:'.$numbMustDepre; 
      //$must.='<br> ---NUMB DEPRE :'.$numbdepreciation;
      //$must.="($numbMustDepre ". "-" ." $numbdepreciation ". "+" ." (".date('j')."==".date('t')."?0:-1));";

      // this for using real time mode
      //$numbMustDepre = ($numbMustDepre - $numbdepreciation + (date('j')==date('t')?0:-1));

      // this is for using parameterized Depreciation
      $today = ($this->is_real_depre_enable? strtotime($this->limit_atas):strtotime($this->migration_date_detail));
      //$numbMustDepre = ($numbMustDepre - ($numbdepreciation + ($startday > $this->day_limit?0:1)) + (date('j',$today)==date('t',$today)?0:-1));
      //
      //echo "INI: ($numbMustDepre - $numbdepreciation ".($numbMustDepre - $numbdepreciation  + (date('j',$today))) . "==" . date('t',$today). "?0:-1))";

      //
      $numbMustDepre = ($numbMustDepre - $numbdepreciation  + (date('j',$today)==date('t',$today)?0:-1));

      //echo "::ITU:$numbMustDepre $age_month  <br>";

      if ($age_month < $numbMustDepre) 
        $numbMustDepre = $age_month ;
      if ($age_month==$numbdepreciation)
        $numbMustDepre = 0;

      
      // pengecekan awal penyusutan 
      // bila tanggal kurang dari $this->day_limit maka disusutkan 
      // bila lebih dari $this->day_limit tidak disusutkan dan jumlah yang harus 
      // disusutkan ditambah 1x (untuk akhir penyusutannya)
      if ($startday>$this->day_limit)
      {        
        if ($numbdepreciation==0)
        {
          //if(date('j',$today)==date('t',$today))
          //  $numbMustDepre++;
          $numbdepreciation++;          
          $age_plus = 1;
        }
        else 
        {
          $numbdepreciation++;            
          $age_plus = 1;
        }
      }
      else 
        $age_plus=0;
      
      //$temp = (($this->is_real_depre_enable && ($numbdepreciation==0))? $numbMustDepre:($age_month - $numbdepreciation));
      $must.="<br> * Jml hrs depresiasi:".$numbMustDepre;
      
      // doing depre
      if ($numbMustDepre>0)
      {
        //PAU: kalo pake cara ini, maka ngga support perubahan nilai FA
        $piecesval = ($orgamount-$minval)/$age_month;
        //2013-03-04 bila calculated_amount ada nilainya, lsg gunakan, ini dr migrasi yg salah akumulasinya ...
        $test_sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=$gfaid";
        $test_rs = $base->dbquery($test_sql);
        if (floatval($test_rs->fields['calculated_amount']) > 0)
        {
          $piecesval = $test_rs->fields['calculated_amount'];
        }

        //harusnya dinamis:
        //$sql = "SELECT SUM(regamount) FROM gl_fixed_asset_reg 
          //WHERE gfaid=$gfaid AND DATE(regdate) < ";

        $total_depreval = 0;
        $sqli   = array();       

        $must.='<br> * Depresiasi:';
       
        for ($i=$numbdepreciation;$i<$numbMustDepre+$numbdepreciation;$i++)
        {
          $day_depreOfMonth   = date('t',mktime(0,0,0,($startmonth + $i + 1),0,$startyear));
          $mon_depreOfMonth   = date('n',mktime(0,0,0,($startmonth + $i + 1),0,$startyear));
          $year_depreOfMonth  = (date('Y',mktime(0,0,0,($startmonth + $i + 1),0,$startyear)));          
          
          //$must.="<br> *** MONTH :".date('n/j/Y',mktime(0,0,0,($startmonth + $i + 1),$day_depreOfMonth,$startyear));

          
          $depreval = 0;
          if ($i==0)
          {                     
            //$depreval = (($day_depreOfMonth-$startday)/$day_depreOfMonth) * $piecesval ;
            if ($startday > $this->day_limit)
              continue;
            else
              $depreval = $piecesval ;
          }
          elseif ($i<($age_month + $age_plus))
          {
            $depreval = $piecesval ;            
          }                    
          
          // Checking if depreciation is in range of selected Month & Year
          $is_ok = false;
          if ($this->is_real_depre_enable)
          {
            $depre_date = mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth);
           
            if (($depre_date <= strtotime($this->limit_atas)) and ($depre_date >= strtotime($this->limit_bawah)))
              $is_ok = true;
            elseif ($depre_date < strtotime($this->limit_bawah)) 
            {
              /**
              $this->pesan = "Ada Penyusutan yang back DATED ".$base->dbGetOne("select gfaname from gl_fixed_asset where gfaid=$gfaid").
                " pada ".date('F, j Y',$depre_date) . " limit={$this->limit_bawah}";
              break;
              **/
         //$sqlt = $this->_shouldDepreceate_fa($base,$rs->fields['gfaid'],$rs->fields['minimum_value'],$rs->fields['original_amount'],
        //$rs->fields['startday'],$rs->fields['startmonth'],
        //$rs->fields['startyear'],$rs->fields['age_month'],
        //$rs->fields['numbdepreciation'],($rs->fields['is_monthly']=='t'?1:0), $must);
              //$this->_shouldDepreceate_fa ($base,$gfaid,$minval,$orgamount,$startday,$startmonth,$startyear,$age_month,$numbdepreciation,$tipe, $must);
              //susutkan satu persatu sampai bulan ini
              //die($this->limit_atas . ':' . " pada ".date('F, j Y',$depre_date) . " limit={$this->limit_bawah}");

              //berapa kali harus di susutkan ?
              $skr = $this->limit_atas;
              $skr2 = $this->limit_bawah;
              $tesbln = intval(date('m',$depre_date));
              $testhn = intval(date('Y',$depre_date));
              $blnnow = intval(date('m',strtotime($this->limit_bawah)));
              $beda = 0;
              $tes = intval(date('Y',strtotime($this->limit_bawah))) - $testhn - 1;
              if ($tes > 0)
              {
                $beda = ($tes * 12) + (12 - $tesbln);
              }
              elseif ($tes == 0)
              {
                $beda = (12 - $tesbln);
              }

              $beda += ($blnnow - $tesbln - 1);
              for ($b=0; $b<$beda; $b++)
              {
                if ($tesbln == 12) 
                {
                  $testhn++;
                  $tesbln = 1;
                }
                else $tesbln++;

                $this->limit_atas = "$tesbln/28/$testhn";
                $this->limit_bawah = "$tesbln/1/$testhn";
                $n++;
                echo "$skr:: ({$this->limit_atas},{$this->limit_bawah}) $b :: beda=$beda this _shouldDepreceate_fa ( $gfaid,$minval,$orgamount,$startday,$startmonth,$startyear,$age_month,$numbdepreciation,$tipe, $must,$n); <br>\n";
                $this->_shouldDepreceate_fa ($base,$gfaid,$minval,$orgamount,$startday,$startmonth,$startyear,$age_month,$numbdepreciation,$tipe, $must,$n);
               //$sqlt = $this->_shouldDepreceate_fa($base,$rs->fields['gfaid'],$rs->fields['minimum_value'],$rs->fields['original_amount'],
              //$rs->fields['startday'],$rs->fields['startmonth'],
              //$rs->fields['startyear'],$rs->fields['age_month'],
              //$rs->fields['numbdepreciation'],($rs->fields['is_monthly']=='t'?1:0), $must);
              //$this->_shouldDepreceate_fa ($base,$gfaid,$minval,$orgamount,$startday,$startmonth,$startyear,$age_month,$numbdepreciation,$tipe, $must);

              }
              //reset
              $this->limit_atas = $skr;
              $this->limit_bawah = $skr2;
              //die(" pada ".date('F, j Y',$depre_date) . " limit={$this->limit_bawah} {$this->limit_atas}" . " INI:  $beda");

            }
          }
          else // batas penyusutan untuk data migrasi
          {
            $depre_date = mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth);            
            if ($depre_date <= strtotime($this->migration_date_detail)) 
            {
              $is_ok = true;
            }
          }

          if ($depreval>0)
          {          
            $must.="<br> ** Depresiasi ke :".($i + ($startday > $this->day_limit?0:1))."-------:";          
            $must.='<br> ** Tanggal :'.date('n/j/Y',mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth));
            $must.='<br> ** Nilai :'.$this->format_money($base,$depreval);
            $must.='<br>';
          }          

    $cek_origin_amount = $base->dbGetOne("SELECT original_amount FROM gl_fixed_asset WHERE gfaid = ".$gfaid);
          // inserting depre
          if (($is_ok)&&($depreval>0))
          {            
            
            //$sqli[] = $this->_act_depre ($base,$gfaid,$depreval,mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth)); 
            $sqli[] = $this->_act_depre ($base,$gfaid,$depreval,$this->transdate_gl); 
            //$this->transdate_gl = mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth);
            $total_depreval += $depreval;          
          }
          #elseif($depreval<=0)
    elseif ($depreval <= 0 && $cek_origin_amount <> 0)
          {
            $this->pesan = "Ada Penyusutan yang NOL ".$base->dbGetOne("select gfaname from gl_fixed_asset where gfaid=$gfaid").
              " pada ".date('F, j Y',$depre_date);
            break;
          }

          // for migration data
          if ((!$this->is_real_depre_enable)&&($is_ok))
          {
            $depre_date = mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth);              
            if ($depre_date < strtotime($this->migration_date_cumul))
              $accumulated_depre['before']  += $depreval;
            elseif (($depre_date >= strtotime($this->migration_date_cumul)) and ($depre_date <= strtotime($this->migration_date_detail)))
              $accumulated_depre['after']   += $depreval;
          }
        }
        // inserting gl
               
        if (($this->is_real_depre_enable) && ($total_depreval>0))
        {                    
          $sqlt   = array();
          $sqlt   = $this->_act_depre_gl ($base,$gfaid,$total_depreval,$this->transdate_gl);
          //print('<pre>');
          //print_r($this->transdate_gl);
          //print_r($sqlt);
          //print('</pre>');
          //die();
          
          foreach ($sqlt as $i => $sql)
          {
            $sqli[] = $sql;
          }
        }             
      } 
    }
    else // tahunan
    {
      $dateEndOfMonth = date('t',date('n')."/0/$startyear");
      $monEndOfMonth  = date('n',($startmonth+$numbdepreciation)."/0/$startyear");      
      $numbMustDepre  = date('y', mktime(0,0,0,date('n'),date('j'),date('Y'))) - date('y', mktime(0,0,0,$startmonth,$startday,$startyear)) ;

      $must.='<br> ---TODAY-------:'.$today;      
      $must.='<br> ---NUMB DEPRE :'.$numbdepreciation;
      $numbMustDepre = $numbMustDepre - $numbdepreciation;
      $must.='<br> ---NUMB MUST DEPRE :'.$numbMustDepre ;      

      // doing depre
      if ($numbMustDepre>0)
      {
        $piecesval = ($orgamount-$minval)/$age_month;
        //2013-03-04 bila calculated_amount ada nilainya, lsg gunakan, ini dr migrasi yg salah akumulasinya ...
        $test_sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=$gfaid";
        $test_rs = $base->dbquery($test_sql);
        if (floatval($test_rs->fields['calculated_amount']) > 0)
        {
          $piecesval = $test_rs->fields['calculated_amount'];
        }

        $total_depreval = 0;
        $sqli   = array();        

        $must.='<br><br> *** MUST DOING DEPRE-------';
        for ($i=$numbdepreciation;$i<$numbMustDepre+$numbdepreciation;$i++)
        {
          //$day_depreOfMonth = date('t',mktime(0,0,0,12,31,$startyear));
          //$mon_depreOfMonth = date('n',mktime(0,0,0,12,31,$startyear));
          
          $must.="<br> *** DEPRE No :".($i + 1)."-------:";          
          $must.='<br> *** DEPRE On :'.date('n/j/Y',mktime(0,0,0,12,31, $startyear + $i  ));
          $depreval = 0;
          if ($i==0)
          {                        
            $depreval = ((12-$startmonth+1)/12) * $piecesval ;
          }
          elseif ($i==$age_month)
          {
            $depreval = (($startmonth)/12) * $piecesval ;
          }
          elseif($i<$age_month)
          {
            $depreval = $piecesval ;            
          }          
          $must.='<br> *** DEPRE value :'.$this->format_money($base,$depreval);
          

          //$must.='<br> ---NEXT DEPRE :'.date('n/j/Y',mktime(0,0,0,12,31,$startyear+$numbMustDepre+1));          
          $must.='<br>';

          // Checking if depreciation is in range of selected Month & Year
          $is_ok = false;
          if ($this->is_real_depre_enable)
          {
		$depre_date = mktime(0,0,0,12,31, $startyear + $i );
            if ($depre_date >= strtotime($this->limit_bawah) && $depre_date <= strtotime($this->limit_atas))
              $is_ok = true;
            elseif ($depre_date < strtotime($this->limit_bawah)) 
            {
              $this->pesan = "Ada Penyusutan yang back DATED ".$base->dbGetOne("select gfaname from gl_fixed_asset where gfaid=$gfaid");
              break;              
	    }

          }
          else // batas penyusutan untuk data migrasi
          {
            if ($depre_date <= strtotime($this->migration_date_detail)) 
            {
              $is_ok = true;
            }
          }

          // inserting depre 
          if ($is_ok)
          {
		$depre_yearly = date('Y', strtotime($this->limit_atas));  
            //$sqli[] = $this->_act_depre ($base,$gfaid,$depreval,mktime(0,0,0,12,31, $startyear + $i ));
            $sqli[] = $this->_act_depre ($base,$gfaid,$depreval,mktime(0,0,0,12,31, $depre_yearly));
            $total_depreval += $depreval;
            //$this->transdate_gl = mktime(0,0,0,12,31, $startyear + $i );            
          }

          // for migration data
          if ((!$this->is_real_depre_enable)&&($is_ok))
          {
            $depre_date = mktime(0,0,0,12,31, $startyear + $i);              
            if ($depre_date < strtotime($this->migration_date_cumul))
              $accumulated_depre['before']  += $depreval;
            elseif (($depre_date >= strtotime($this->migration_date_cumul)) and ($depre_date <= strtotime($this->migration_date_detail)))
              $accumulated_depre['after']   += $depreval;
          }
        }
        // inserting gl
        ///* 
        if (($this->is_real_depre_enable)&& ($total_depreval>0))
        {
          $sqlt   = array();
          $sqlt   = $this->_act_depre_gl ($base,$gfaid,$total_depreval,$this->transdate_gl);
          foreach ($sqlt as $i => $sql)
          {
            $sqli[] = $sql;
          }
        }
        //*/
      }
    }

    if ((is_array($sqli))&&($this->pesan=="") && (count($sqli)>0))
    {
      /*
      print('<pre>');
      print('test<br>');
      print_r($sqli);
      print('</pre>');
      die();

      $errmsg = '';
      $errmsg = $base->array_trans_execute($sqli);  
      if ($errmsg != '')
        $this->pesan = 'Error DB:'.$errmsg.'<br>'.$base->kcfg['backh'];
      */
      foreach ($sqli as $k=>$v)
      {
        $this->allsql[] = $v;
      }
    }
    return $accumulated_depre;
  }/*}}}*/

  function _act_depre ($base,$gfaid,$depreval,$depredate)/*{{{*/
  {        
    $sql="select * from gl_fixed_asset where gfaid=$gfaid";
    $rs = $base->dbQuery($sql);
    

    $reg = array(
      'gfaid'       => $gfaid,
      'regamount'   => $depreval,
      'original_amount'   => $rs->fields['original_amount'],
      'regdate'     => $depredate,
      'create_id'   => $_SESSION['userdata']->pid,
      'modify_id'   => $_SESSION['userdata']->pid,
    );

    $rsins  = $base->dbQuery("select * from gl_fixed_asset_reg where 1=2");

    $sql   = $base->db->getInsertSql($rsins,$reg);
    return $sql;
  }/*}}}*/
  
  function _act_depre_gl ($base,$gfaid,$depreval,$depredate)/*{{{*/
  {    
    $sql="select * from gl_fixed_asset where gfaid=$gfaid";
    $rs = $base->dbQuery($sql);
    $sqli   = array();

    // GL TRANS
    $gltrans = array(
      'gltid'       => $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')"),
      'gttid'       => 14,
      'reff_id'       => $gfaid,
      'trans_date'  => $this->transdate_gl,
      //'dccid'       => $rs->fields['dccid'],      
      'description' => 'Akumulasi Penyusutan Fixed Asset'.$rs->fields['gfacode_seq'],
      'create_id'   => $_SESSION['userdata']->pid,
      'modify_id'   => $_SESSION['userdata']->pid,
    );
    $rsins  = $base->dbQuery("select * from gl_trans where 1=2");
    $sqli[] = $base->db->getInsertSql($rsins,$gltrans);       
  
    //masukkan ke GL trans  
    $sqla       = "select * from gl_transdetail where 1=2";
    $rst        = $base->dbQuery($sqla);
    $create_id  = $_SESSION['userdata']->pid;
    // debet
    $data=array(
        'gltid'       => $gltrans['gltid'],
        'reff_id'       => $gfaid,
        'coaid'       => $rs->fields['coaid_depreciation'],
        'dccid'       => $rs->fields['dccid'],              
        'debet'       => $depreval,
        'credit'      => 0,
        'detailnote'  => "Beban Penyusutan ".$rs->fields['gfacode_seq']." - ".$rs->fields['gfaname'],
        'modify_id'   => $create_id,
        'create_id'   => $create_id
      );
    $sqli[] = $base->db->getInsertSQL($rst,$data);

    // credit
    $data=array(
        'gltid'       => $gltrans['gltid'],
        'reff_id'       => $gfaid,
        'coaid'       => $rs->fields['coaid_accumulated'],
        'dccid'       => $rs->fields['dccid'],              
        'debet'       => 0,
        'credit'      => $depreval,
        'detailnote'  => "Akumulasi Penyusutan ".$rs->fields['gfacode_seq']." - ".$rs->fields['gfaname'],
        'modify_id'   => $create_id,
        'create_id'   => $create_id
      );
    $sqli[] = $base->db->getInsertSQL($rst,$data);
    
    // add by UQ 4 autoposted GL
    
    $sqqq     = "select a.setup_value from global_setup a
      where a.setup_group='accounting' and a.setup_name='auto_posting'";
    $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
    if ($autopost)
    {
      $sqqq   = "update gl_trans set is_posted=true where gttid=14 and gltid={$gltrans['gltid']}";
      $sqli[] = $sqqq;
    }
   
    return $sqli;
  }/*}}}*/

  function _act_depre_gl_migrasi ($base,$fatid,$dccid,$before_val,$after_val)/*{{{*/
  {    
    $sql="select * from global_setup where setup_link=$fatid and setup_group='map_fa'";
    $rs = $base->dbQuery($sql);
    // Setup COA from global setup
    $array_coa = array();
    
    $array_coa['migrasi'] = $base->dbGetOne("select setup_link from global_setup 
      where setup_group='accounting_coa_mapping' and setup_value='Migrasi Asset'");
    while(!$rs->EOF)
    {
      if ($rs->fields['setup_name']=='coa fa')
        $array_coa['coa fa'] = $rs->fields['setup_value'];
      elseif ($rs->fields['setup_name']=='coa acc fa')
        $array_coa['coa acc fa'] = $rs->fields['setup_value'];
      elseif ($rs->fields['setup_name']=='coa beban fa')
        $array_coa['coa beban fa'] = $rs->fields['setup_value'];
      $rs->moveNext();
    }

    $fatname = $base->dbGetOne("select fatname from fixed_asset_type where fatid=$fatid");
    $sqli   = array();
    // GL TRANS
    $gltrans = array(
      'gltid'       => $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')"),
      'gttid'       => 10,
      //'dccid'       => $rs->fields['dccid'],     
      'trans_date'  => '2007-07-31',

      'description' => 'Migrasi Akumulasi Penyusutan Fixed Asset '.$fatname,
      'create_id'   => $_SESSION['userdata']->pid,
      'modify_id'   => $_SESSION['userdata']->pid,
    );
    $rsins  = $base->dbQuery("select * from gl_trans where 1=2");
    $sqli[] = $base->db->getInsertSql($rsins,$gltrans);       
  
    //masukkan ke GL trans  
    $sqla       = "select * from gl_transdetail where 1=2";
    $rst        = $base->dbQuery($sqla);
    $create_id  = $_SESSION['userdata']->pid;
    
    // Debet
    // Migrasi Asset
    $data=array(
        'gltid'       => $gltrans['gltid'],
        'coaid'       => $array_coa['migrasi'],                

        'debet'       => $before_val,
        'credit'      => 0,
        'detailnote'  => "Migrasi Akumulasi penyusutan {$fatname}, sebelum 2007",
        'modify_id'   => $create_id,
        'create_id'   => $create_id
      );
    if ($before_val!=0)
    $sqli[] = $base->db->getInsertSQL($rst,$data);

    // Debet
    // Beban Penyusutan
    $data=array(
        'gltid'       => $gltrans['gltid'],
        'coaid'       => $array_coa['coa beban fa'],
        'dccid'       => $rs->fields['dccid'],

        'debet'       => $after_val,
        'credit'      => 0,
        'detailnote'  => "Migrasi Akumulasi penyusutan {$fatname}, setelah 2007",
        'modify_id'   => $create_id,
        'create_id'   => $create_id
      );
    if ($after_val!=0)      
    $sqli[] = $base->db->getInsertSQL($rst,$data);

    // credit Akumulasi
    $data=array(
        'gltid'       => $gltrans['gltid'],
        'coaid'       => $array_coa['coa acc fa'],
        'dccid'       => $rs->fields['dccid'],

        'debet'       => 0,
        'credit'      => $before_val + $after_val,
        'detailnote'  => "Akumulasi Penyusutan {$fatname} s/d ".(date('F, j Y',strtotime($this->migration_date_detail))),
        'modify_id'   => $create_id,
        'create_id'   => $create_id
      );
    $sqli[] = $base->db->getInsertSQL($rst,$data);
    
    
    //add by UQ 4 autoposted GL
    $sqqq     = "select a.setup_value from global_setup a
      where a.setup_group='accounting' and a.setup_name='auto_posting'";
    $autopost = ($base->dbGetOne($sqqq))=='t'?true:false;
    if ($autopost)
    {
      $sqqq   = "update gl_trans set is_posted=true where gttid=14 and gltid={$gltrans['gltid']}";
      $sqli[] = $sqqq;
    }    

    return $sqli;
  }/*}}}*/

  function sub_approval_fa ($base)/*{{{*/
  {
   // $base->db->debug = true;
    $gfaid= $this->get_var('gfaid',0);
    $gfaname= $this->get_var('gfaname','');
    $gfacode= $this->get_var('gfacode','');
    $original_amount= $this->get_var('original_amount',0);
    $minimum_value= $this->get_var('minimum_value',0);
    $gfadesc= $this->get_var('gfadesc','');
    $startdate= $this->get_var('startdate',date('d-m-Y'));
    $is_monthly= $this->get_var('is_monthly','t');
    $age_month_year = $this->get_var('age_month_year',0);
    $age_month_month = $this->get_var('age_month_month',0);
    $gfastatus= $this->get_var('gfastatus',2);
    $coaid= $this->get_var('coaid',0);
    $coaid_cashbank= $this->get_var('coaid_cashbank',0);
    $coaid_accumulated= $this->get_var('coaid_accumulated',0);
    $coaid_depreciation= $this->get_var('coaid_depreciation',0);
    $fatid= $this->get_var('fatid',0);
    $age_month = ($age_month_year * 12) + $age_month_month;
  
    $alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');
    $create_id = $_SESSION['userdata']->pid;

    if ($gfaid == '' || $alstatus == '')
    {
     htmldie('INPUT ERROR: No ID.s'.$gfaid.' a'.$alstatus);
    }
    $sql=array();
    //insert ke log
    $sql[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
      VALUES (16,{$gfaid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.");";

    if ($alstatus == 1) //aprove
    {
     // update fixed asset
     $sql[] ="update gl_fixed_asset set gfaname='$gfaname',gfacode='$gfacode',original_amount=$original_amount,
       minimum_value=$minimum_value,gfadesc='$gfadesc',startdate='$startdate',is_monthly='$is_monthly',
       gfastatus=4,coaid=$coaid,fatid=$fatid,age_month=$age_month,modify_id=$create_id,modify_time= now()
       ,coaid_cashbank= $coaid_cashbank,coaid_accumulated= $coaid_accumulated,coaid_depreciation= $coaid_depreciation 
       where gfaid=$gfaid";
      
      	$use_hamster = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='use_hamster'");

      if($use_hamster == 't'){
        LoadClass('modules.api.api_hamster');
        $hamster = new api_hamster($base);
        $create_assets = $hamster->sub_create_assets($base, $gfaid);
        $returnHamster = json_decode($create_assets, true);

        // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] START
        // hanya status 'error' yang dianggap gagal; response sukses dari hamster tidak boleh
        // lagi memunculkan notif gagal hanya karena bentuk responsenya tidak persis seperti dugaan
        $status = (is_array($returnHamster) && isset($returnHamster['status'])) ? $returnHamster['status'] : '';

        if (!is_array($returnHamster))
        {
          $status = 'error';
          $returnHamster = array('msg' => 'Response dari Hamster tidak dapat dibaca');
        }

        if ($status === 'error')
        {
          $errMsg = isset($returnHamster['msg']) ? $returnHamster['msg'] : 'Response tidak valid';
          if (isset($returnHamster['code']) && (int) $returnHamster['code'] > 0)
          {
            $errMsg .= ' [HTTP ' . (int) $returnHamster['code'] . ']';
          }
          // json_encode dipakai supaya string JS tetap valid walau pesan error memuat kutip/baris baru
          $errMsgJs = str_replace(array('<', '>'), array('\u003C', '\u003E'), json_encode('Gagal Kirim Data Ke Hamster!!' . "\n\n" . $errMsg));
          die('<script language="javascript">
                alert(' . $errMsgJs . ');
                if (window.opener) window.opener.location.reload();
            </script>');
        }
        // FT-243992-TC104127-Penyesuaian_handling_response_error_hamster[AI] END

	      // lanjut proses sukses di sini, mis. ambil id:
	      $assetId = isset($returnHamster['data']['id']) ? $returnHamster['data']['id'] : null; 
      }
    }
    else //reject aprove
    {
     $sql[] ="update gl_fixed_asset set gfastatus=2 where gfaid=$gfaid";
    }

    //NEW CODE!!!
    $errmsg = $base->array_trans_execute($sql);
    if ($errmsg != '')
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    else
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=fixed_asset&cmd=list_fa&__submenu=3&'.MYSID.'\');</script>\')');  
  }/*}}}*/
  
  function sub_add_fa_act ($base)/*{{{*/
  {
    //if($this->S['userdata']->pid == 1) $base->db->debug=true;
    $gfaid= $this->get_var('gfaid',0);  
    $gfaname= $this->get_var('gfaname','');
    $gfacode= $this->get_var('gfacode','');

    #add rezon

    $lokasi_gedung = $this->get_var('lokasi_gedung');
    $lokasi_lantai = $this->get_var('lokasi_lantai');
    $lokasi_lokasi = $this->get_var('lokasi_lokasi');
    $kode_perusahaan = $this->get_var('kode_perusahaan');
    $kode_supp = $this->get_var('kode_supp');
    ## end rezon

    $original_amount= $this->get_var('original_amount',0);
    $minimum_value= $this->get_var('minimum_value',0);
    $gfadesc= $this->get_var('gfadesc','');
    $startdate= $this->get_var('startdate',date('d-m-Y'));
    $is_monthly= $this->get_var('is_monthly','t');
    //$is_yearly= $this->get_var('is_yearly','f');
    $age_month_year = $this->get_var('age_month_year',0);
    $age_month_month = $this->get_var('age_month_month',0);
    $gfastatus= $this->get_var('gfastatus',2);
    $coaid= $this->get_var('coaid',0);
    $coaid_cashbank= $this->get_var('coaid_cashbank',0);
    $coaid_accumulated= $this->get_var('coaid_accumulated',0);
    $coaid_depreciation= $this->get_var('coaid_depreciation',0);
    $fatid= $this->get_var('fatid',0);
    $dccid= $this->get_var('dccid_label',0);
    $gfacode_seq= $this->get_var('gfacode_seq');
    $tipe_fixed_asset= $this->get_var('tipe_fixed_asset');
    $serial_number= $this->get_var('serial_number');
    $nama_alias= $this->get_var('nama_alias');
    $kode_spbgb= $this->get_var('kode_spbgb');
    // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
    $tgl_po = $this->get_var('tgl_po', '', 'txt');
    // asset dari PO: tanggal PO selalu mengikuti data PO, isian manual hanya dipakai bila PO tidak ditemukan
    if (trim($kode_spbgb) != '')
    {
      $tgl_po_spbgb = $base->dbGetOne("SELECT to_char(tgl_spbgb,'DD-MM-YYYY') FROM spb_gudang_besar
        WHERE kode_spbgb = REPLACE('".trim($kode_spbgb)."','PO#','')");
      if ($tgl_po_spbgb != '') $tgl_po = $tgl_po_spbgb;
    }
    $val_tgl_po = ($tgl_po != '') ? "'".$tgl_po."'" : 'NULL';
    // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
    $relasi_aset = trim($this->get_var('relasi_aset', '', 'txt'));
    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END
    $location = $lokasi_gedung.'-'.$lokasi_lantai.'-'.$lokasi_lokasi;//$this->get_var('location');

    $age_month = ($age_month_year * 12) + $age_month_month;

    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
    if (trim($serial_number) == '' || trim($nama_alias) == '')
    {
      $this->tpl = $base->getMessagePage('Serial Number dan Nama Alias wajib diisi.<br>'.$base->kcfg['backh']);
      return;
    }
    // relasi asset hanya boleh kode asset yang sudah terdaftar, dan bukan asset ini sendiri
    if ($relasi_aset != '')
    {
      $gfaid_relasi = $base->dbGetOne("SELECT gfaid FROM gl_fixed_asset
        WHERE gfacode_seq = '$relasi_aset' AND gfaid <> ".(int)$gfaid." LIMIT 1");
      if ($gfaid_relasi == '' || $relasi_aset == trim($gfacode_seq))
      {
        $this->tpl = $base->getMessagePage('Relasi Asset '.htmlspecialchars(stripslashes($relasi_aset)).' tidak valid, pilih dari daftar asset yang sudah terdaftar.<br>'.$base->kcfg['backh']);
        return;
      }
    }
    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END

    $base->db->begintrans();
    $pid=$_SESSION['userdata']->pid;
    // BG-250644-kode_asset_doubel[AI] START
    // cek cek_kode di form bisa lolos bila 2 user simpan berdekatan, jadi simpan diantrekan dengan lock lalu kode dicek ulang di server
    if (trim($gfacode_seq) != '')
    {
      $base->dbquery("SELECT pg_advisory_xact_lock(hashtext('gl_fixed_asset.gfacode_seq'))");
      $gfaid_pemakai_kode = $base->dbGetOne("SELECT gfaid FROM gl_fixed_asset
        WHERE gfacode_seq = '".trim($gfacode_seq)."' AND gfaid <> ".(int)$gfaid." LIMIT 1");
      if ($gfaid_pemakai_kode != '')
      {
        $base->db->rollbacktrans();
        $this->tpl = $base->getMessagePage('Kode Asset '.$gfacode_seq.' sudah dipakai aset lain, silakan kembali lalu klik Generate Kode ulang.<br>'.$base->kcfg['backh']);
        return;
      }
    }
    // BG-250644-kode_asset_doubel[AI] END
    if ($gfaid==0)
    {
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
      $sql = "INSERT into gl_fixed_asset
      (coaid_depreciation,coaid_accumulated,coaid_cashbank,gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location,kode_supp_asset,gfacode_seq,serial_number,nama_alias,tipe_fixed_asset, kode_spbgb, relasi_aset, code_supp, tgl_po) values
      ($coaid_depreciation,$coaid_accumulated,$coaid_cashbank,'$gfaname','$gfacode',$original_amount,$minimum_value,'$gfadesc','$startdate','$is_monthly',$gfastatus,$coaid,$fatid,$age_month,$pid,$pid,$dccid,'$startdate','$location','".$kode_perusahaan."','$gfacode_seq','".$serial_number."','".$nama_alias."','".$tipe_fixed_asset."', '$kode_spbgb','$relasi_aset', '$kode_supp', $val_tgl_po) ";
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
    }
    else
    {
      $sql= "update gl_fixed_asset set gfaname='$gfaname',gfacode='$gfacode',original_amount=$original_amount,
      minimum_value=$minimum_value,gfadesc='$gfadesc',startdate='$startdate',is_monthly='$is_monthly',
      gfastatus=$gfastatus,coaid=$coaid,fatid=$fatid,age_month=$age_month,modify_id=$pid,modify_time= now(), 
      coaid_cashbank= $coaid_cashbank,coaid_accumulated= $coaid_accumulated,coaid_depreciation= $coaid_depreciation, kode_supp_asset = '".$kode_perusahaan."',
      dccid =$dccid ,
      gfacode_seq = '$gfacode_seq',
      serial_number = '$serial_number',
      nama_alias = '$nama_alias',
      tipe_fixed_asset = '$tipe_fixed_asset',
      location = '$location',
      kode_spbgb = '$kode_spbgb',
      code_supp = '$kode_supp',
      -- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
      tgl_po = $val_tgl_po,
      -- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
			relasi_aset = '$relasi_aset'
      where gfaid=$gfaid";
    }
    //$base->db->debug=true;
    $ok = $base->dbquery($sql,$errmsg='');
    //$errmsg = $base->array_trans_execute($sql);
      if (!$ok)
    { 
      $base->db->rollbacktrans();
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);   
    }
      else
    {
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=fixed_asset&cmd=list_fa&__submenu=3&'.MYSID.'\');</script>\')');
    }
  }/*}}}*/
  
  function sub_add_fa ($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid=='1') $base->db->debug =true;

    $tpl    = $base->_get_tpl('fixed_asset_add.html');
    $gfaid  = $this->get_var('gfaid',0);
    $gfaname= $this->get_var('gfaname','');
    $gfacode= $this->get_var('gfacode','');
    $original_amount= $this->get_var('original_amount',0);
    $minimum_value  = $this->get_var('minimum_value',0);
    $gfadesc    = $this->get_var('gfadesc','');
    //$startdate  = $this->get_var('startdate',date('d-m-Y'));
    $is_monthly = $this->get_var('is_monthly','t');
    $age_month_year   = $this->get_var('age_month_year',0);
    $age_month_month  = $this->get_var('age_month_month',0);
    $gfastatus  = $this->get_var('gfastatus',2);
    $coaid      = $this->get_var('coaid',5646);
    $coaid_cashbank     = $this->get_var('coaid_cashbank',0);
    $coaid_accumulated  = $this->get_var('coaid_accumulated',0);
    $coaid_depreciation = $this->get_var('coaid_depreciation',0);
    $fatid  = $this->get_var('fatid',0);
    $dccid  = $this->get_var('dccid',0);
    $location = $this->get_var('location');
    $serial_number = $this->get_var('serial_number');
    $kode_per = $this->get_var('kode_perusahaan');
    // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
    $tgl_po           = $this->get_var('tgl_po', '', 'txt');
    $d_tgl_po         = '';
    $disp_cal_tgl_po  = '';
    // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
    $display_gfaid = '';
    $code_supp = '';
    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
    $relasi_aset_option = '';
    // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END

    $age_month = ($age_month_year * 12) + $age_month_month;
    if ($gfaid==0)
    {   
      $gfastatus=2;
    }
    else
    {
      $sql  = "SELECT a.*,
		    b.*,
		    c.*, 
		    d.kode_spbgb,
		    COALESCE(a.code_supp, e.kode_supp) as kode_supp,
		    to_char(a.original_startdate,'DD-MM-YYYY') as original_startdate,
		    to_char(a.startdate,'DD-MM-YYYY') as startdate,
		    -- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
		    to_char(a.tgl_po,'DD-MM-YYYY') as tgl_po_manual,
		    to_char(d.tgl_spbgb,'DD-MM-YYYY') as tgl_po_spbgb,
		    -- FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
		    gfacode_seq as facode
		FROM gl_fixed_asset a
		JOIN fixed_asset_type b 
		    ON a.fatid = b.fatid
		LEFT JOIN mst_perusahaan_fixed_asset c 
		    ON (
		        CASE 
		            WHEN a.kode_supp_asset = '' THEN '0'
		            ELSE COALESCE(a.kode_supp_asset,'0')
		        END
		    )::integer = c.mpfaid
		LEFT JOIN spb_gudang_besar d 
		    ON REPLACE(a.kode_spbgb, 'PO#', '') = d.kode_spbgb
		left join mst_supplier e on d.kode_supp = e.kode_supp
		WHERE a.gfaid =$gfaid";
      $rs   = $base->dbquery($sql);
      
      $facode  = $rs->fields['facode'];

 //    echo "<pre>".$sql."</pre>";
      $gfaname  = $rs->fields['gfaname'];
      $gfacode  = $rs->fields['gfacode'];
      $original_amount  = round($rs->fields['original_amount']);
      $minimum_value    = $rs->fields['minimum_value'];
      $gfadesc    = $rs->fields['gfadesc'];
      $startdate  = $rs->fields['startdate'];
      $is_monthly = $rs->fields['is_monthly'];
      $age_month  = $rs->fields['age_month'];
      //$age_month_year = $rs->fields['age_month_year'];
      //$age_month_month = $rs->fields['age_month_month'];
      $gfastatus  = $rs->fields['gfastatus'];
      $coaid      = $rs->fields['coaid'];
      $coaid_cashbank     = $rs->fields['coaid_cashbank'];
      $coaid_accumulated  = $rs->fields['coaid_accumulated'];
      $coaid_depreciation = $rs->fields['coaid_depreciation'];
      $fatid  = $rs->fields['fatid'];
      $dccid  = $rs->fields['dccid'];
      $original_startdate = $rs->fields['original_startdate'];
      $location = explode('-',$rs->fields['location']);
      $kode_per = $rs->fields['kode_supp_asset'];
      $gfacode_seq = $rs->fields['gfacode_seq'];
      $gedung_lo = $location[0];
      $lantai_lo = $location[1];
      $lokasi_lo = $location[2];
      $serial_number  = $rs->fields['serial_number'];
      $nama_alias  = $rs->fields['nama_alias'];
      $tipe_fixed_asset  = $rs->fields['tipe_fixed_asset'];
      $kode_spbgb = $rs->fields['kode_spbgb'];
	$relasi_aset = $rs->fields['relasi_aset'];
      // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
      // option terpilih untuk Select2 Relasi Asset (kode - nama asset)
      if (trim($relasi_aset) != '')
      {
        $nama_relasi_aset = $base->dbGetOne("SELECT gfaname FROM gl_fixed_asset
          WHERE gfacode_seq = '".pg_escape_string(trim($relasi_aset))."' LIMIT 1");
        $label_relasi_aset = ($nama_relasi_aset != '') ? trim($relasi_aset).' - '.$nama_relasi_aset : trim($relasi_aset);
        $relasi_aset_option = '<option value="'.htmlspecialchars(trim($relasi_aset)).'" selected>'.htmlspecialchars($label_relasi_aset).'</option>';
      }
      // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END
      $gltid = $rs->fields['gltid'];
      $code_supp = $rs->fields['kode_supp'];
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
      // asset yang berasal dari PO: tanggal PO mengikuti data PO, tidak bisa diubah manual
      if ($rs->fields['tgl_po_spbgb'] != '')
      {
        $tgl_po           = $rs->fields['tgl_po_spbgb'];
        $d_tgl_po         = 'readonly';
        $disp_cal_tgl_po  = 'none';
      }
      else
      {
        $tgl_po = $rs->fields['tgl_po_manual'];
      }
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
      if ($gfacode_seq != '') $display_gfaid = 'none';


      //$tpl->defineDynamicBlock('row');
      //$tpl->Assign('row','');
    }

    $sql_supp = "SELECT a.nama_supp,a.kode_supp
                    FROM mst_supplier a,gl_coa b
                    WHERE b.coaid = a.coaid_ap AND COALESCE(a.is_aktif,'f') = 't'
                    ORDER BY nama_supp";
    $rs_supp  = $base->dbquery($sql_supp);

    $vsupp = $rs_supp->getMenu2('kode_supp', $code_supp,true,false,0,'class="textbox" id="kode_supp"');

    $fxStatus = "<img src='images/mark".$gfastatus.".gif' width='16' height='16' align='left'>&nbsp;&nbsp;";
    if ($gfastatus==1)
    {
      $fxStatus = $fxStatus."Rejected";
    }
    else if ($gfastatus==2)
    {
      $fxStatus = $fxStatus."Not Processeed";
      $tpl->defineDynamicBlock('showhide');
      $tpl->Assign('showhide','');
      $tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval',''); 
      $tpl->defineDynamicBlock('approval2');
      $tpl->Assign('approval2','');
    }
    else if ($gfastatus==3)
    {   
      $fxStatus = $fxStatus."Wait For Approval";
      $tpl->defineDynamicBlock('showhide');
      $tpl->Assign('showhide','');
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $tpl->defineDynamicBlock('approval2');
      $tpl->Assign('approval2','');
    }
    else if ($gfastatus==4)
    {
      $fxStatus = $fxStatus."Approve";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval','');
      $tpl->defineDynamicBlock('approval2');
      $tpl->Assign('approval2','');
    }
    else if ($gfastatus==5)
    {
      $fxStatus = $fxStatus."Write Off";
      $tpl->defineDynamicBlock('showhide_save');
      $tpl->Assign('showhide_save','');
      $tpl->defineDynamicBlock('approval');
      $tpl->Assign('approval','');


      
      $sql_cek_gl_trans = "
            SELECT gltid, is_posted, TO_CHAR(trans_date, 'DD-Mon-YYYY') as trans_date  
            FROM gl_trans
            WHERE reff_id = '{$gfaid}' AND gttid = 36
        ";

        $rs2 = $base->dbquery($sql_cek_gl_trans);

        if (!$rs2->EOF) {
          
            if(!$this->show_hide_approve_btn($base)){
             
                $tpl->defineDynamicBlock('approval2');
                $tpl->Assign('approval2','');
            }
            $ref_id = $rs2->fields['gltid'];
            $tpl->defineDynamicBlock("row_gltid");
            $tpl->Assign('row_gltid',$rs2->fields['gltid']);
        
            if($rs2->fields['is_posted'] == 't'){
              $tpl->defineDynamicBlock('approval2');
              $tpl->Assign('approval2','');
              // approval log write off approve
              $tpl->defineDynamicBlock('log_write_off');
              $sql_log_write  = "
                  SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
                  al.alnote, al.alstatus, p.name_real
                  FROM approval_log al, person p
                  WHERE al.alby=p.pid AND al.altype=31 AND ref_id={$gfaid} ";
              $rs_log_write   = $base->dbQuery($sql_log_write);
              if ($rs_log_write->EOF) $tpl->assign('log_write_off', '');
              while(!$rs_log_write->EOF)
              {
                $tpl->assignDynamic('log_write_off', array(
                 'TGL_DOKUMEN_NEW' =>  $rs2->fields['trans_date'],
                'log_date'  => $rs_log_write->fields['aldate'],
                'log_note'  => $rs_log_write->fields['alnote'],
                'log_by'    => $rs_log_write->fields['name_real'],
                'log_app'   => $rs_log_write->fields['alstatus']==1 ? 'Approved' : 'Rejected'
                ));

               
                $tpl->parseConcatDynamic('log_write_off');
                $rs_log_write->moveNext();
              }
            }

        }else{
              $tpl->defineDynamicBlock('approval2');
              $tpl->Assign('approval2','');
              // approval log write off approve
              $tpl->defineDynamicBlock('log_write_off');
              $sql_log_write  = "
                  SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
                  al.alnote, al.alstatus, p.name_real
                  FROM approval_log al, person p
                  WHERE al.alby=p.pid AND al.altype=31 AND ref_id={$gfaid} ";
              $rs_log_write   = $base->dbQuery($sql_log_write);
              if ($rs_log_write->EOF) $tpl->assign('log_write_off', '');
              while(!$rs_log_write->EOF)
              {
                $tpl->assignDynamic('log_write_off', array(
                 'TGL_DOKUMEN_NEW' =>  $rs2->fields['trans_date'],
                'log_date'  => $rs_log_write->fields['aldate'],
                'log_note'  => $rs_log_write->fields['alnote'],
                'log_by'    => $rs_log_write->fields['name_real'],
                'log_app'   => $rs_log_write->fields['alstatus']==1 ? 'Approved' : 'Rejected'
                ));

               
                $tpl->parseConcatDynamic('log_write_off');
                $rs_log_write->moveNext();
              }
            $tpl->defineDynamicBlock('approval2');
            $tpl->Assign('approval2','');
        }
    }
   
    /*$sql = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
	    where is_valid ='t' and allow_post='t' and coatid=1";*/
    $sql = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
      where is_valid ='t' and allow_post='t' and coatid=1 and a.coaid = b.coaid_fa";
    $rs     = $base->dbquery($sql);
    $coaid  = $rs->getMenu2('coaid',$coaid,false,false,0,"class='box'");
    
    $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
      where is_valid ='t' and allow_post='t' and coatid=1 and default_account='B_ASSET_ACCT'";
    $rs     = $base->dbquery($sql);
    $coaid_cashbank = $rs->getMenu2('coaid_cashbank',$coaid_cashbank,false,false,0,"class='box'");
    
/*    $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
	where is_valid ='t' and allow_post='t' and coatid=1";*/
    $sql = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
      where is_valid ='t' and allow_post='t' and coatid=1 and a.coaid = b.coaid_accumulated";
    $rs     = $base->dbquery($sql);
    $rs     = $base->dbquery($sql);
    $coaid_accumulated = $rs->getMenu2('coaid_accumulated',$coaid_accumulated,false,false,0,"class='box'");
    
/*    $sql = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
	where is_valid ='t' and allow_post='t' and coatid=5";*/
    $sql_dep = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
      where is_valid ='t' and allow_post='t' and coatid=5 and a.coaid = b.coaid_depreciation
	UNION ALL
	SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a
	WHERE coatid = 5 AND coaid IN (6130)";
    $rs_dep = $base->dbquery($sql_dep);
    $coaid_depreciation = $rs_dep->getMenu2('coaid_depreciation',$coaid_depreciation,false,false,0,"class='box'");
    
    $sql    = " SELECT fatname,fatid FROM fixed_asset_type WHERE kode is not null 
                ";
    $rs     = $base->dbquery($sql);
    $cb_fatid  = $rs->getMenu2('fatid',$fatid,false,false,0,"class='box' id='fatid' onchange='changeCoa();'");
    
    $sql    = " SELECT dcccode||'-'||dccname,dccid FROM dept_cost_center ORDER BY dccname";
    $rs     = $base->dbquery($sql);
    $dccid_val = $dccid;
    $dccid  = $rs->getMenu2('dccid_label',$dccid,false,false,0,"class='texbox' id='dccid_label' stlye='pointer-events: none;'");

  if($facode!='')
  {
    $btnlabel = '&nbsp;&nbsp;&nbsp;&nbsp;<input class="btn btn-default" type="button" name="btnlabel" value="Print Label"  onClick="NewWindow(\'cetak.php?mod=fixed_asset_noheader&cmd=print_label_fa&gfaid='.$gfaid.'\',\'label asset\',\'500\',\'500\',\'yes\');return false;">';
  }

    ## add rezon

//    $lok = $this->_get_combo_lokasi($base,strtolower($location),'location');

    ## end

    ## add rezon lokasi ambil dari master gedung dan lantai 

    $sql_gedung = "SELECT nama_gedung,id_gedung FROM gedung_fixed_asset order by id_gedung asc";
    $rd         = $base->dbquery($sql_gedung);
    $combo_gedung = $rd->getMenu2('lokasi_gedung',$location[0],true,false,0,"class='textboxt' id='lokasi_gedung'");

    $sql_lantai = "SELECT nama_lantai,id_lantai FROM lantai_fixed_asset order by id_lantai asc";
    $rl         = $base->dbquery($sql_lantai);
    $combo_lantai = $rl->getMenu2('lokasi_lantai',$location[1],true,false,0,"class='textboxt' id='lokasi_lantai'");

    $sql_lokasi = "SELECT nama_lokasi, id_lokasi, dccid FROM lokasi_fixed_asset order by id_lokasi asc";
    $rd         = $base->dbquery($sql_lokasi);
    $rd_json    = base64_encode(json_encode($rd->GetAssoc()));
    $rd->moveFirst();
    $combo_lokasi = $rd->getMenu2('lokasi_lokasi',$location[2],true,false,0,"class='textboxt' id='lokasi_lokasi' data-list='$rd_json' onchange='changeLokasiHandler(this);'");

    $sql_tipe_fixed_asset = "SELECT 'Logistik' as name, 'logistik' as id UNION ALL SELECT 'Farmasi' as name , 'farmasi' as id order by id asc";
		// PF-227526-TC92758-Rename_Subkategori_Asset[AI] START
    		$add_fatid = ($fatid) ? " AND fatid = $fatid" : '';
		$sql_tipe_fixed_asset = "SELECT fascname as name, fascid as id FROM fixed_asset_sub_category WHERE is_active = 't' $add_fatid ORDER BY fascid";
		// PF-227526-TC92758-Rename_Subkategori_Asset[AI] END
    $rd         = $base->dbquery($sql_tipe_fixed_asset);
    $combo_tipe_fixed_asset = $rd->getMenu2('tipe_fixed_asset',$tipe_fixed_asset,true,false,0,"class='textboxt' id='tipe_fixed_asset'");

    ## end add rezon

  //  $kd_usaha_konfig = $base->dbGetOne("SELECT TRIM(data) AS data FROM configs_rs WHERE confname = 'omni_pt_site'");
    //$kode_per = $kode_per == '' ? $base->dbGetOne("SELECT mpfaid FROM mst_perusahaan_fixed_asset WHERE kode_perusahaan = '$kd_usaha_konfig'") : $kode_per;

    $addSQL_firm_fa = "";
    //if ($kd_usaha_konfig != '') $addSQL_firm_fa = "WHERE kode_perusahaan = '$kd_usaha_konfig'";

    ## add rezon combo supp
    $sql_supp = "SELECT UPPER(nama_perusahaan) AS perusahaan, mpfaid FROM mst_perusahaan_fixed_asset $addSQL_firm_fa ORDER BY nama_perusahaan";
    $rp = $base->dbQuery($sql_supp);
    $combo_supp = $rp->GetMenu2('kode_perusahaan', $kode_per, true, false, 0, "class='textbox' id='kode_perusahaan'");
    ## end rezon

    $tpl->Assign(array(
      'TITLE' => strtoupper($base->getLang('Pendaftaran Aktiva Tetap (Manual)')), // add Andri Faj
      'TITLE_2' => $base->getLang('Rekam Jejak Persetujuan'),
      'TITLE_3' => $base->getLang('Rekam Jejak Persetujuan Write OFF'),
      'VCOMBO_GEDUNG'=> $combo_gedung,
      'VCOMBO_LOKASI'=> $combo_lokasi,
      'VCB_KATEGORI_ASSET'=> $combo_tipe_fixed_asset,
      'VCOMBO_LANTAI'=> $combo_lantai,
      'COMBO_SUPP'=> $combo_supp,
  'MOD'   => "fixed_asset",
      'SID'   => MYSID,
    'KODE'  => ($facode!='') ? '<em>['.$facode.']</em>' : '', 
    'BTNLABEL'  => $btnlabel,
      'GFAID' => $gfaid,
      'GFANAME' => $gfaname,
      'GFACODE' => $gfacode,
      'vserial_number' => $serial_number,
      'vnama_alias' => $nama_alias,
      'ORIGINAL_AMOUNT' => $original_amount,
      'MINIMUM_VALUE'   => $minimum_value,
      'GFADESC'     => $gfadesc,
      'STARTDATE'   => $startdate,
      'IS_MONTHLY'  => ($is_monthly=='t')?'checked':'',
      'IS_YEARLY'   => ($is_monthly!='t')?'checked':'',
      'AGE_MONTH_YEAR'  => floor($age_month / 12),
      'AGE_MONTH_MONTH' => $age_month %12,
      'FXSTATUS'  => $fxStatus,
      'GFASTATUS' => $gfastatus,
      'COAID'     => $coaid ,
      'coaid_cashbank'      =>$coaid_cashbank,
      'coaid_accumulated'   => $coaid_accumulated,
      'coaid_depreciation'  => $coaid_depreciation,
      'FATID' => $cb_fatid ,
      'dccid' => $dccid ,
      'dccid_val' => $dccid_val ,
      'original_startdate' => $original_startdate,
      'VSUPP'             => $vsupp, 
      'LOCATION' => $location,
      'VCOMBO_LOK'=> $lok,
      'VDISP_GFAID'=> $display_gfaid,
      'gfacode_seq'=> $gfacode_seq,
      'KODE_SPBGB'=> $kode_spbgb,
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
      'TGL_PO'            => $tgl_po,
      'D_TGL_PO'          => $d_tgl_po,
      'VDISP_CAL_TGL_PO'  => $disp_cal_tgl_po,
      // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
			'RELASI_ASET' => $relasi_aset,
      // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
      'RELASI_ASET_OPTION' => $relasi_aset_option,
      // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END
      'D_KODE_SPBGB'=> empty($gltid) ? '' : 'readonly',

      'VDISP_EDIT_LOC' => $gfastatus == '4' ? '' : 'none',
    ));

    $sql = "select *,to_char(regdate,'DD-Mon-YYYY') as regdate
      from gl_fixed_asset_reg a
      where gfaid=$gfaid
      order by a.regdate, gfarid";
    $rs  = $base->dbQuery($sql);
    $tpl->defineDynamicBlock('row');
    if ($rs->EOF) $tpl->Assign('row','');

    $i      = 0;
    //$val    = $original_amount;
    $val = $rs->fields['original_amount'];
    $minval = $minimum_value;
    $subtot = 0;
    $old_amount = 0;
    while(!$rs->EOF)
    {
      if (($old_amount != 0) && ($old_amount != $rs->fields['original_amount']))
      {
        $diffs = $rs->fields['original_amount'] - $val;
        $tpl->assignDynamic('row', array(
          'regdate'      => $rs->fields['regdate'],
          'ke'           => '*** Revaluasi Asset ***',
          'reg_amount'   => '-',//'(*)'.$this->format_money($base,$diffs),
          'harta_amount' => '-',$this->format_money($base,$val),
          'nilai_amount' => $this->format_money($base,($val + $diffs <0) ? 0 : $val+$diffs),
        ));
        $val = $rs->fields['original_amount'];
        $subtot = 0;
        $tpl->parseConcatDynamic('row');
      }
      $old_amount = $rs->fields['original_amount'];
      $txt = 'Penyusutan ke-';
      $i++;
      $subtot += $rs->fields['regamount'];
      $tpl->assignDynamic('row', array(
        'regdate'      => $rs->fields['regdate'],
        'ke'           => $txt . $i,
        'reg_amount'   => $this->format_money($base,$subtot),      
        'harta_amount' => $this->format_money($base,$rs->fields['original_amount']),
        'nilai_amount' => $this->format_money($base,($rs->fields['original_amount'] - $subtot <0)?0:$rs->fields['original_amount'] - ($subtot)),
      ));
      $val -= $rs->fields['regamount'];

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    // approval log
    $tpl->defineDynamicBlock('log');
    $sql  = "
        SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
        al.alnote, al.alstatus, p.name_real
        FROM approval_log al, person p
        WHERE al.alby=p.pid AND al.altype=16 AND ref_id={$gfaid} ";
    $rs   = $base->dbQuery($sql);

    if ($rs->EOF) $tpl->assign('log', '');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('log', array(
      'log_date'  => $rs->fields['aldate'],
      'log_note'  => $rs->fields['alnote'],
      'log_by'    => $rs->fields['name_real'],
      'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected'
      ));
      $tpl->parseConcatDynamic('log');
      $rs->moveNext();
    }

    if ($this->get_var('gfaid')!=0 && $gfastatus<>5)
    {   
      $gfaid = $this->get_var('gfaid');
      $urlreval = '';
      if ($gfastatus == 4)
      {
        $txt = "WRITE OFF";
        $urlreval = '<input class="btn btn-default" type=button value="REVALUATE ASSET" onClick="NewWindow(\'?mod=fixed_asset_noheader&cmd=revaluate&gfaid='.$gfaid.'&'.MYSID.'\',\'revaluate\',1500,500,true)">';
      }
      else
      {
        $txt = "DELETE";
      }
      //$tpl->Assign('WRITEOFF','<form id=tmp><input type=button value="'.$txt.' THIS ASSET" onClick="if (confirm(\'Are you sure to delete this asset ?\')) window.location.replace(\'?mod=fixed_asset&cmd=write_off&gfaid='.$gfaid.'\');"> &nbsp;&nbsp;&nbsp; '.$urlreval.'</form>');
      $tpl->Assign('WRITEOFF','<form id=tmp><input class="btn btn-default" type=button value="'.$txt.' THIS ASSET" onClick="NewWindow(\'?mod=fixed_asset_noheader&cmd=write_off&gfaid='.$gfaid.'\',\'Write Off\',1500,500,true);"> &nbsp;&nbsp;&nbsp; '.$urlreval.'</form>');
    }
    else
    {
      $tpl->Assign('WRITEOFF','');
    }
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_label_fa ($base) /*{{{*/
  {
    //if($this->S['userdata']->pid == 1)$base->db->debug = true;
    $tpl = $base->_get_tpl('fixed_asset_print_label.html');
    $tpl->defineDynamicBlock('row');
    $gfaid = $this->get_var('gfaid');
    $this->info_rs($base,$tpl);
    $sql = "SELECT a.*, gfacode_seq AS facode, b.coacode, b.coaname
              -- format_facode(gfaid, a.fatid, a.original_startdate) AS facode,
              -- format_facode(d.kode_perusahaan, a.fatid, split_part(a.location, '-', 1),
              -- split_part(a.location, '-', 2), TO_CHAR(startdate, 'MM'), TO_CHAR(startdate, 'YY')) AS facode
            FROM gl_fixed_asset a
            LEFT JOIN mst_perusahaan_fixed_asset d ON a.kode_supp_asset::INTEGER = d.mpfaid, gl_coa b, fixed_asset_type c
            WHERE a.gfastatus <> 5 AND b.coaid = a.coaid AND c.fatid = a.fatid AND a.kode_supp_asset IS NOT NULL AND a.kode_supp_asset <> '' AND a.gfaid IN (".$gfaid.") ";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF) die('Asset not found ...');

    srand(time());
    $rnd = rand(0, 1000);

    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        "FACODE"    => $rs->fields['facode'].(($rs->fields['gfacode'] == '') ? '' : ' / '.$rs->fields['gfacode']),
        'RND'       => $rnd,
        "FANAME"    => $rs->fields['gfaname'],
        // 'FALOKASI'  => $base->getLang('Lokasi').' : <strong>'.$rs->fields['location'].'</strong>',
        'FALOKASI'  => $rs->fields['location'].'</strong>',
	'SID'       => MYSID,
	'LABEL_DATE' => date("m/Y", strtotime($rs->fields['startdate'])),
	'VSERIAL_NUMBER' => ($rs->fields['serial_number'] == '')? 'Serial' : $rs->fields['serial_number'],
	'VNAMA_ALIAS' => ($rs->fields['nama_alias'] == '')? 'Alias' : $rs->fields['nama_alias']
      ));

      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }


    $this->tpl = $tpl;
  } /*}}}*/

  function sub_change_location_fa($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('fixed_asset_history_lokasi.html');
  
  $tpl->defineDynamicBlock('row');
  
  $dp = new dateparse;

    $gfaid = intval($this->get_var('gfaid'));

    if($gfaid > 0){


    $sql = "SELECT a.*,--format_facode(gfaid, a.fatid, a.original_startdate) AS facode,
              gfacode_seq AS facode, b.coacode,b.coaname 
            FROM gl_fixed_asset a,gl_coa b 
            WHERE a.gfaid=$gfaid AND a.gfastatus<>5 AND a.coaid=b.coaid";
    $rs = $base->dbquery($sql);
  
    if ($rs->EOF)
    {
      die('Asset not found ...');
    }

    }
  
  $act = $this->get_var('act');
  
  if($act =='change')
  {
    $new_dccid = $this->get_var('new_dccid');
    $new_lokasi_lokasi = $this->get_var('lokasi_lokasi','0');
    $new_lokasi_gedung = $this->get_var('lokasi_gedung','0');
    $new_lokasi_lantai = $this->get_var('lokasi_lantai','0');
     
   // kalo sama ngga perlu di edit
    $location_old = explode("-",$rs->fields['location']);
    $old_lokasi_gedung = $location_old[0];
    $old_lokasi_lantai = $location_old[1];
    $old_lokasi_lokasi = $location_old[2];
    if($new_dccid != $rs->fields['dccid'] || $new_lokasi_lokasi != $old_lokasi_lokasi || $new_lokasi_gedung != $old_lokasi_gedung || $new_lokasi_lantai != $old_lokasi_lantai)
    {
      $base->db->beginTrans();
      $new_lokasi = $new_lokasi_gedung."-".$new_lokasi_lantai."-".$new_lokasi_lokasi;
      $sql = "UPDATE gl_fixed_asset 
            SET dccid = ".$new_dccid.",
            location = '".$new_lokasi."',
            modify_id = ".$_SESSION['userdata']->pid.",
            modify_time = now()
          WHERE gfaid = ".$gfaid;
      $ok = $base->dbquery($sql);
      
      if($ok)
      {
        $dccid_hist = ($rs->fields['dccid'] == '') ? 'NULL' : $rs->fields['dccid'];
        $sql= "INSERT INTO gl_fixed_asset_location_history 
                      (gfaid, dccid, location,loc_gedung,loc_lantai, to_dccid, to_location, to_loc_gedung, to_loc_lantai, create_id, create_time, modify_id)
             VALUES(".$gfaid.",".$dccid_hist.",'".$old_lokasi_lokasi."','".$old_lokasi_gedung."','".$old_lokasi_lantai."', ".$new_dccid.",'".$new_lokasi_lokasi."','".$new_lokasi_gedung."','".$new_lokasi_lantai."',".$rs->fields['modify_id'].",'".$rs->fields['modify_time']."',".$_SESSION['userdata']->pid.")";
        $ok = $base->dbquery($sql);
      }
                
      /*-----------------DEBUG-----------------*/
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
      /*-----------------DEBUG-----------------*/
      
      if($ok)
      {
        $base->db->CommitTrans(); 
        // load new data
        $sql = "SELECT a.*,--format_facode(gfaid, a.fatid, a.original_startdate) AS facode
                  a.gfacode_seq AS facode,b.coacode,b.coaname 
                FROM gl_fixed_asset a,gl_coa b 
                WHERE a.gfaid=$gfaid AND a.gfastatus<>5 AND a.coaid=b.coaid";
        $rs = $base->dbquery($sql); 
        
        echo "<script>window.opener.location.replace('?mod=fixed_asset&cmd=add_fa&gfaid=".$gfaid."')</script>";
      }
      else
      {
        $base->db->rollBackTrans();
        echo '<script>alert("Data gagal disimpan.");</script>';
      }
    }
  }
    
    $sql    = " SELECT dcccode||'-'||dccname,dccid FROM dept_cost_center";
    $rsdccid     = $base->dbquery($sql);
    $dccid = $rs->fields['dccid'];
    $cb_dccid  = $rsdccid->getMenu2('new_dccid_label',$rs->fields['dccid'], true, false, 0, 'class="textbox" id="new_dccid_label" disabled');

    //$lok = $this->_get_combo_lokasi($base,strtolower($rs->fields['location']),'new_lokasi',true);
    $location = explode("-",$rs->fields['location']);
    $sql_gedung = "SELECT nama_gedung,id_gedung FROM gedung_fixed_asset order by nama_gedung asc";
    $rd         = $base->dbquery($sql_gedung);
    $combo_gedung = $rd->getMenu2('lokasi_gedung',$location[0],true,false,0, 'class="textbox" id="lokasi_gedung"');

    $sql_lantai = "SELECT nama_lantai,id_lantai FROM lantai_fixed_asset order by nama_lantai asc";
    $rl         = $base->dbquery($sql_lantai);
    $combo_lantai = $rl->getMenu2('lokasi_lantai',$location[1],true,false,0, 'class="textbox" id="lokasi_lantai"');

    $sql_lokasi = "SELECT nama_lokasi, id_lokasi, dccid FROM lokasi_fixed_asset order by nama_lokasi asc";
    $rd         = $base->dbquery($sql_lokasi);
    $rd_json    = base64_encode(json_encode($rd->GetAssoc()));
    $rd->moveFirst();
    $combo_lokasi = $rd->getMenu2('lokasi_lokasi',$location[2],true,false,0,"class='textbox' id='lokasi_lokasi' data-list='$rd_json' onchange='changeLokasiHandler(this);'");

    $tpl->Assign(array(
    'GFAID'   => $rs->fields['gfaid'],
    "FACODE"    => $rs->fields['facode'].(($rs->fields['gfacode']=='') ? '' : ' / '.$rs->fields['gfacode']),
    "FANAME"    => $rs->fields['gfaname'],
    'FALOKASI'  => $rs->fields['location'],
    'VCOMBO_LOK'=> $combo_lokasi,
    'VCOMBO_GED'=> $combo_gedung,
    'VCOMBO_LAN'=> $combo_lantai,
    'CMBDCCID'  => $cb_dccid,
    'DCCID'     => $dccid,
    'HISTORI'   => $base->getlang('Riwayat Perubahan Lokasi'),
    'SID'     => MYSID,
    ));

  // load hitory
  $sql = "SELECT a.* , 
           b.dcccode||'-'||b.dccname as dari_costcenter,
           c.dcccode||'-'||c.dccname as ke_costcenter

      ,d.nama_gedung as gedung_old
      ,e.nama_lantai as lantai_old
      ,f.nama_lokasi as lokasi_old

      ,g.nama_gedung as gedung_new
      ,h.nama_lantai as lantai_new
      ,i.nama_lokasi as lokasi_new
      ,(SELECT x.name_real FROM person x WHERE x.pid = a.modify_id) as user_edit
      FROM gl_fixed_asset_location_history a
      JOIN dept_cost_center b ON  b.dccid = a.dccid
      JOIN dept_cost_center c ON c.dccid = a.to_dccid
      LEFT JOIN gedung_fixed_asset d ON (d.id_gedung = a.loc_gedung)
      LEFT JOIN lantai_fixed_asset e ON (e.id_lantai = a.loc_lantai)
      LEFT JOIN lokasi_fixed_asset f ON (f.id_lokasi= a.location)

      LEFT JOIN gedung_fixed_asset g ON (g.id_gedung = a.to_loc_gedung)
      LEFT JOIN lantai_fixed_asset h ON (h.id_lantai = a.to_loc_lantai)
      LEFT JOIN lokasi_fixed_asset i ON (i.id_lokasi = a.to_location)
      WHERE a.gfaid = ".$gfaid."
      ORDER BY a.tanggal";
  $rshis = $base->dbquery($sql);

  if($rshis->EOF)
    $tpl->assign('row','');

  $no = 1;

  while(!$rshis->EOF)
  {


    $tpl->assignDynamic('row',array(
      'VNo'       => $no++,
      'VTanggal'    => "<b>".$dp->dbtstamp2stringlong($rshis->fields['tanggal']).'<br>- '.$rshis->fields['user_edit']."</b>",
      'VCostCenter'   => $rshis->fields['dari_costcenter'],
      'VLokasi'     => $rshis->fields['lokasi_old'],
      'VLokGedung'     => $rshis->fields['gedung_old'],
      'VLokLantai'     => $rshis->fields['lantai_old'],
      'VtoCostCenter'   => $rshis->fields['ke_costcenter'],
      'VtoLokasi'     => $rshis->fields['lokasi_new'],
      'VtoLokGedung'  => $rshis->fields['gedung_new'],
      'VtoLokLantai'  => $rshis->fields['lantai_new'],
    ));
    $tpl->parseConcatDynamic('row');
    $rshis->movenext();
  }
  
    $this->tpl = $tpl;
  }/*}}}*/ 

  function sub_list_fa ($base)/*{{{*/
  {
//start dikdik edit by zuly
	  $dp = new dateparse;
      $is_excel		 = $this->get_var('is_excel','f');
      if ($is_excel == 't') 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=daftar_aktiva_tetap_excel.'.xls);
		$tpl=$base->_get_tpl('list_fixed_asset_new_excel.html');
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('list_fixed_asset_new.html');
      //$tpl = $base->_get_tpl('list_fixed_asset_new.html');
      $tpl->defineDynamicBlock(array('row'));     
    //sql cari f/a yg terlama umurnya
    $sql = "SELECT to_char(MIN(startdate),'DD/MM/YYYY') AS tgl FROM gl_fixed_asset";
    $startdate = $this->get_var('startdate',$base->dbGetOne($sql));
    $enddate = $this->get_var('enddate',date('d-m-Y'));
    if ($startdate == '') $startdate = $enddate;
     //if($_SESSION['userdata']->pid == '1') $base->db->debug = true;

    $kode     = trim($this->get_var('kode'));
    $nfa      = $this->get_var('nfa', '', 'txt');
    $kategori   = $this->get_var('kategori', '', 'int');
    $deskripsi    = $this->get_var('deskripsi', '', 'txt');
    $lokasi     = $this->get_var('lokasi', '', 'txt');
    $status     = $this->get_var('status', '', 'int');
    $gedung = $this->get_var('gedung', '', 'txt');
    $lantai = $this->get_var('lantai', '', 'txt'); 
    
    $sid      = MYSID;

    $harcode_data_wo = $base->dbGetOne("SELECT data FROM configs_rs a WHERE a.confname = 'last_data_wo'");

    $addSql = '';

    if ($kode !=""){
      $addSql   .= "AND LOWER(COALESCE(a.gfacode, '') || COALESCE(a.gfacode_seq, '')) LIKE '%".strtolower($kode)."%'";
    }
    
    if($nfa !=""){
      $addSql   .= "AND lower(gfaname) LIKE '%".strtolower($nfa)."%'";   
    }
    

    if($kategori !=""){
      $addSql   .= "AND b.fatid = $kategori";
    }

    if($status !=""){
	    if($status == 5){
		    $addSql .= "AND a.gfastatus = '5' 
		      AND (
    CASE
      WHEN a.gfastatus = 5
       AND COALESCE(
          substring(a.gfadesc FROM '([0-9]{4}-[0-9]{2}-[0-9]{2})')::date,
          a.startdate::date
         ) < DATE '$harcode_data_wo'
      THEN 1
      ELSE COALESCE(h.jml_status1, 0)
    END
  ) = 1
			";
	    
	    }else if($status == 6){
		$addSql .= "AND a.gfastatus = '5' 
  AND (
      CASE 
          WHEN a.gfastatus = 5
               AND COALESCE(
                      substring(a.gfadesc FROM '([0-9]{4}-[0-9]{2}-[0-9]{2})')::date,
                      a.startdate::date
                  ) < DATE '$harcode_data_wo'
          THEN 1
          ELSE COALESCE(h.jml_status1, 0)
      END
  ) = 0
  AND COALESCE(h.jml_status2, 0) = 0";
	    } else{
	    	$addSql   .= "AND a.gfastatus = $status";
	    }
      //$addSql   .= "AND a.gfastatus = $status";
    }

    if($deskripsi !=""){
      $addSql  .= "AND lower(a.gfadesc) like '%".strtolower($deskripsi)."%'";
    }
    
    $addSql .= "AND DATE(startdate) BETWEEN DATE('$startdate') AND DATE('$enddate')";

    if($gedung != ""){
	    $addSql .=  "AND lower(split_part(a.location, '-', 1)) ='".$gedung."'";
    }

    if($lantai != ""){
	    $addSql .= "AND lower(split_part(a.location, '-', 2)) ='".$lantai."'";
    }

    if($lokasi !=""){
     	           $addSql .= "AND lower(split_part(a.location, '-', 3)) ='".$lokasi."'"; 
    }

    
    $sql    = "SELECT a.location,b.fatname,--format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YYYY')) as facode
                 a.gfacode_seq as facode
                 ,gfaname,age_month/12 AS myage,
                 original_amount AS orig_value,
                 DATE(startdate) AS startdate,
                 a.gfadesc, a.gfaid,
                 a.gltid,
                 a.gfacode,
                 get_list_status('list_fa',
                 gfastatus,
                 '?mod=fixed_asset&cmd=add_fa&__submenu=3&gfastat='||gfastatus||'&gfaid='||gfaid||'&TMV3=$sid') as stat , has_revaluate
                 , a.kode_spbgb
								 , d.nama_gedung, e.nama_lantai, f.nama_lokasi, g.dcccode||'-'||g.dccname AS dccname,
CASE 
    WHEN a.gfastatus = 5
         AND COALESCE(substring(a.gfadesc FROM '([0-9]{4}-[0-9]{2}-[0-9]{2})')::date, a.startdate::date)
             < DATE '$harcode_data_wo'
    THEN 1
    ELSE COALESCE(h.jml_status1, 0)
END AS jml_approvall_write_off_1,
		COALESCE(h.jml_status2, 0) AS jml_approvall_write_off_2,
                gfastatus              
            FROM gl_fixed_asset a
            INNER JOIN fixed_asset_type b ON a.fatid = b.fatid
            LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::text = c.mpfaid::text
						LEFT JOIN gedung_fixed_asset d ON (d.id_gedung = split_part(location, '-', 1))
						LEFT JOIN lantai_fixed_asset e ON (e.id_lantai = split_part(location, '-', 2))
						LEFT JOIN lokasi_fixed_asset f ON (f.id_lokasi = split_part(location, '-', 3))
						LEFT JOIN dept_cost_center g ON (g.dccid = a.dccid)
            LEFT JOIN (
                SELECT al.ref_id as gfaid2,     
                SUM(CASE WHEN al.alstatus = 1 THEN 1 ELSE 0 END) AS jml_status1,
                SUM(CASE WHEN al.alstatus = 2 THEN 1 ELSE 0 END) AS jml_status2
                FROM approval_log al 
                WHERE al.altype = 31 
                GROUP BY al.ref_id
            ) h ON a.gfaid = h.gfaid2
             WHERE
                 a.fatid=b.fatid
                $addperioda
		            $addSql
             ORDER BY a.gfacode_seq, gfastatus, -- stat,gfaname, 
                  gltid asc";

    //  echo "<pre>".$sql."</pre>";
    $sql_kat="SELECT fatname,fatid FROM fixed_asset_type";
    $rs_kat = $base->dbQuery($sql_kat);
    $drop_kategori = $rs_kat->getMenu2('kategori',$kategori, true, false, 0,' class="textbox" id="kategori"');
    
    $sql_status="SELECT 'Not Processed', 2 
          UNION ALL 
          SELECT 'To Be Approved', 3
          UNION ALL 
          SELECT 'Approved', 4
          UNION ALL
          SELECT 'Write Off - Approve', 5
          UNION ALL
          SELECT 'Write Off - Not Approve', 6 
    ";
    $rs_status = $base->dbQuery($sql_status);
    $drop_status = $rs_status->getMenu2('status',$status, true, false, 0,' class="textbox" id="status"');

    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_fa";
    }
    $link .= $add_link;
  
    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($is_excel == 't')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,50,50);
    }
    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
      $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
  
    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*50;//$base->kcfg['maxnum'];
    
       while (!$rs->EOF)
      {
                $desc = $rs->fields['gfadesc'];
               if($rs->fields['gfastatus'] == 5){
          		if($rs->fields['jml_approvall_write_off_1'] > 0  && $rs->fields['jml_approvall_write_off_2'] == 0){
            			$btn = $rs->fields['stat'];
            			$btn .= '<br><img border="0" src="images/mark4.gif" title="Done Approve Write Off">';
          	}else if($rs->fields['jml_approvall_write_off_1'] == 0  && $rs->fields['jml_approvall_write_off_2'] == 0){
            		$btn = $rs->fields['stat'];
           		$btn .= '<br><img border="0" src="images/mark2.gif" title="Waiting Approve Write Off">';
          	}else if($rs->fields['jml_approvall_write_off_2'] > 0 && $rs->fields['jml_approvall_write_off_2'] == 0){
            		$btn .= '<a href="?mod=fixed_asset&cmd=add_fa&__submenu=3&gfastat='.$rs->fields['gfastatus'].'&gfaid='.$rs->fields['gfaid'].'"><img border="0" src="images/mark4.gif" title="Approved"></a>';

              		// cari posisi ( dan )
              		$start = strpos($desc, '(');
              		$end = strrpos($desc, ')');

              		if ($start !== false && $end !== false && $end > $start) {
                  		$desc = substr_replace($desc, '', $start, $end - $start + 1);
              		}

              		$desc = preg_replace('/\s+/', ' ', trim($desc));
		}else if($rs->fields['jml_approvall_write_off_2'] == 1 && $rs->fields['jml_approvall_write_off_1'] == 1 && $rs->fields['gfastatus'] == 5){
            		$btn .= '<a href="?mod=fixed_asset&cmd=add_fa&__submenu=3&gfastat='.$rs->fields['gfastatus'].'&gfaid='.$rs->fields['gfaid'].'"><img border="0" src="images/mark4.gif" title="Approved"></a>';

              		// cari posisi ( dan )
              		$start = strpos($desc, '(');
              		$end = strrpos($desc, ')');

              		if ($start !== false && $end !== false && $end > $start) {
                  		$desc = substr_replace($desc, '', $start, $end - $start + 1);
              		}

              		$desc = preg_replace('/\s+/', ' ', trim($desc));			
		}
        }else {
          $btn = $rs->fields['stat'];
        }

        $tpl->assignDynamic('row',array(
            'VNO'               => ++$no,
            'VGFAID'     => $rs->fields['gfaid'],
            'VKAT'              => $rs->fields['fatname'],
            'VKOD'              => $rs->fields['facode'],
            'VKODMANUAL'        => $rs->fields['gfacode'],
            'VNFA'              => $rs->fields['gfaname'],
            'VTAKSIR'             => $rs->fields['myage'],
            'VNILAIAWAL'          => ($is_excel == 't') ? $rs->fields['orig_value'] :  $this->format_money($base,$rs->fields['orig_value']),
            'VEFEKTIF'            => $dp->iddate2isodate($rs->fields['startdate']),
            'VDESK'               => $desc,
            'VSTAT'               => $btn,
            'VLOK'              => $rs->fields['location'],
            'VREVALUATE'              => ($rs->fields['has_revaluate'] == 't' ) ? 'Sudah' : 'Belum',
            'VKODE_SPBGB'       => $rs->fields['kode_spbgb'],

            'VLOKASI'             => $rs->fields['nama_lokasi'],
            'VGEDUNG'             => $rs->fields['nama_gedung'],
            'VLANTAI'             => $rs->fields['nama_lantai'],

						'VNAMA_GEDUNG' => $rs->fields['nama_gedung'],
						'VNAMA_LANTAI' => $rs->fields['nama_lantai'],
						'VNAMA_LOKASI' => $rs->fields['nama_lokasi'],
						'VDCCNAME' => $rs->fields['dccname'],

        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    

    $sql_gd = "SELECT nama_gedung, id_gedung FROM gedung_fixed_asset ORDER BY id_gedung ASC";
  	$rs_gd = $base->dbQuery($sql_gd);
    $gd = $rs_gd->getMenu2('gedung',$gedung, true, false, 0,' class="textbox" id="gedung"');

    $sql_lt = "SELECT nama_lantai, id_lantai FROM lantai_fixed_asset ORDER BY id_lantai ASC";
    $rs_lt = $base->dbQuery($sql_lt);
    $lt = $rs_lt->getMenu2('lantai', $lantai, true, false, 0 ,' class="textbox" id="lantai"');

    $sql_lok = "SELECT nama_lokasi, id_lokasi FROM lokasi_fixed_asset order by id_lokasi asc";
    $rs_lok = $base->dbQuery($sql_lok);
    $lok = $rs_lok->getMenu2('lokasi',$lokasi, true, false, 0,' class="textbox" id="lokasi"');
    
    
    $tpl->assign(array(
        'TITLE'       => $base->getLang('Daftar Aktiva Tetap'),
        'kode'          => $base->getLang('Kode'),
        'nama fixed asset'  => $base->getLang('Nama Fixed Asset'),
        # add rezon
        'vcombo_lok'  => $lok, 
        # end
        'vcombo_ged' => $gd,
        'vcombo_lt'  => $lt,  
        # end
        'Tipe_Fixed_Asset'  => $base->getLang('Tipe Fixed Asset'),
        'status'  => $base->getLang('Status'),
        'deskripsi'     => $base->getLang('Deskripsi'),
        'perioda'       => $base->getLang('Periode'),
        'Tampil'        => $base->getLang('Tampil'),
        'no'          => $base->getLang('No'),
        'taksiran umur (thn)' => $base->getLang('Taksiran Umur (Thn)'),
        'nilai awal'      => $base->getLang('Nilai Awal'),
        'efektif mulai'   => $base->getLang('Efektif Mulai'),
        'status'        => $base->getLang('Status'),
        'Lokasi'        => $base->getLang('Lokasi'),
	'ACTION'        => '?mod=fixed_asset&cmd=list_fa&'.MYSID,
	'ACTIONEXCEL'        => 'fixed_asset_noheader',
        'TGLS'        => $startdate,
        'TGLE'        => $enddate,
        'DR_KATEGORI'     => $drop_kategori,
        'DR_STATUS'     => $drop_status,
        'VKODE'       => $kode,
        'VFA'         => $nfa,
        'VDES'        => $deskripsi,
        'VLOKASI'       => $lokasi,
    ));

      $this->tpl = $tpl;

//end dikdik

  
  }/*}}}*/

  function sub_list_fa__ ($base)/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=fixed_asset&cmd=add_fa&__submenu=3";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
    $key = strtolower($this->get_var('key'));
    $sql = "SELECT b.fatname,format_facode(gfaid,a.fatid,original_startdate) as facode,gfaname,age_month/12 AS myage,
      format_money(original_amount) AS orig_value,DATE(startdate) AS startdate,
      a.gfadesc,
      get_list_status('list_fa',gfastatus,'{$urladd}&gfastat='||gfastatus||'&gfaid='||gfaid||'&".MYSID."') as stat 
      FROM gl_fixed_asset a, fixed_asset_type b
      where a.fatid=b.fatid {OWHERE} ORDER BY stat,gfaname ";
   
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['gridHeader'] = "f[]=Category&f[]=Kode&f[]=Nama Asset&f[]=Taksiran Umur (thn)&f[]=Nilai Awal&f[]=Efektif Mulai&f[]=Deskripsi&f[]=Status";
    $ag->modval['list']['orderby'] = "f[stat]=y&f[fatname]=y";
    $ag->modval['list']['title'] = "List Fixed Asset";
    $ag->modval['list']['search_fields'] = "f[format_facode(gfaid,a.fatid,original_startdate)]=Kode&f[gfaname]=Nama Fixed Asset&f[startdate]=Periode (yyyy/mm/dd-yyyy/mm/dd)&f[b.fatname]=kategori&f[a.gfadesc]=Deskripsi";
    $ag->modval['list']['search_date_range'] = "f[startdate]=y";
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark5.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Write Off&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    //$tpl->assign('ONE','</div>');$tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_report_fa($base)/*{{{*/
  {
  // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
  
  if ($this->get_var('xls') == 'yes')
  {
    $tpl = $base->_get_tpl('report_fixed_asset_xls.html');
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=report_fixed_asset.xls');
  }
  else
  {
    $tpl = $base->_get_tpl('report_fixed_asset.html');
    
  }
  $dp=new dateparse;
  $tpl->defineDynamicBlock('row');
  
  $me=$this->get_var('me',date('m'));
  $ye=$this->get_var('ye',date('Y'));
  $ass_no=$this->get_var('asset_no');
  $or_code=trim($this->get_var('or_code'));
  $asset_name=$this->get_var('asset_name');
  $kategori=$this->get_var('kategori');
  $lokasi =$this->get_var('lokasi');
  $awal0 = $ye."-".$me."-1";
  $awal = $base->dbGetOne("select DATE(DATE('$awal0')+'1 month'::interval-'1 day'::interval)");
  $sql_kat="SELECT fatname,fatid FROM fixed_asset_type";
  $rs_kat = $base->dbQuery($sql_kat);
  $drop_kategori = $rs_kat->getMenu2('kategori',$kategori, true, false, 0,' class="textbox" id="kategori"');
    
  
  $rs = $base->dbQuery("select to_char(date(max(a.regdate)),'Month') as month, 
                            date_part('month',date(max(a.regdate))) as month_int,      
                            date_part('year',date(max(a.regdate))) as year
                            from gl_fixed_asset_reg a
                            WHERE date_trunc('month',a.regdate) < '$awal'
                          ");

 
    $last_month = ($rs->fields['month_int'])?$rs->fields['month_int']:date('n');
    $last_months= ($rs->fields['month'])?$rs->fields['month']:date('F');
    $last_year  = ($rs->fields['year'])?$rs->fields['year']:date('Y');      
  
  if($ass_no !='')
  {
    // $addsql = " AND LOWER(format_facode(a.gfaid,a.fatid,original_startdate)) LIKE LOWER('%{$ass_no}%')";
    $addsql = " AND LOWER(a.gfacode_seq) LIKE LOWER('%{$ass_no}%')";
  }
  
  if($or_code != '')
  {
    $addsql .= " AND LOWER(gfacode) LIKE LOWER('%{$or_code}%') ";
# $addsql .= "AND LOWER(a.gfacode || a.gfacode_seq) LIKE LOWER('%$or_code%')";
  }
  
  if($asset_name != '')
  {
    $addsql .= " AND LOWER(gfaname) LIKE LOWER('%{$asset_name}%') ";
  }
  $hide_jum='';
  if($kategori != '')
  {
    $hide_jum='';
    $addsql .= " AND a.fatid = {$kategori} ";
  }
  
  if($lokasi != '')
    $addlokasi = " AND LOWER(o.id_lokasi)='".strtolower($lokasi)."' ";
  
  $akhir_tanggal = date('Y-m-t',strtotime($last_year.'-'.str_pad($last_month,2,'0',STR_PAD_LEFT).'-01'));
  $sql="SELECT --format_facode(a.gfaid,a.fatid,original_startdate) as facode,
                -- format_facode(j.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) as facode,
                a.gfacode_seq as facode,
                a.gfacode,
                original_startdate,
                DATE(startdate) AS startdate,gfaname,
                a.age_month,coalesce(jml_ad,0)+ coalesce(jml_yad,0) as prevdcc,
                coalesce(NULLIF(c.original_amount,0), a.original_amount) AS orig_value,
                (coalesce(c.ad,0)+coalesce(c.yad,0)) AS ad,
                coalesce(c.yad,0) AS yad,
                coalesce(c.mad,0) AS mad,
                (coalesce(a.original_amount,0) - coalesce(a.minimum_value,0) - coalesce(c.ad,0) - coalesce(c.yad,0)) as nil_a,
                f.coacode||' - '||f.coaname as coa_asset,
                g.coacode||' - '||g.coaname as coa_accumulated,
                h.coacode||' - '||h.coaname as coa_depreciation, a.location,
		a.gfaid,i.fatname as kategori, a.has_revaluate, a.reason_revaluate,
		d.nama_gedung, e.nama_lantai, o.nama_lokasi, gl.trans_date,
		a.kode_spbgb, a.relasi_aset, supp.nama_supp, b.dcccode||'-'||b.dccname as cost_center,to_char(a.tgl_po, 'DD-MM-YYYY') as tgl_po
            FROM gl_fixed_asset a
                left join dept_cost_center b on a.dccid=b.dccid
                left join (
                  select b.gfaid,

                  SUM(CASE WHEN (date_part('year',b.regdate) < $last_year) THEN round(b.regamount,2) ELSE 0 END) AS ad,
                  SUM(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) <= $last_month) THEN round(b.regamount,2) ELSE 0 END) AS yad,
                  SUM(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) = $last_month) THEN round(b.regamount,2) ELSE 0 END) AS mad,
                  --MAX(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) <= $last_month) THEN b.original_amount ELSE 0 END) AS original_amount, 
									MAX(b.original_amount) AS original_amount,
                  COUNT(CASE WHEN (date_part('year',b.regdate) < $last_year) THEN b.gfaid END) AS jml_ad,
                  COUNT(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) <= $last_month) THEN b.gfaid END) AS jml_yad

                  from gl_fixed_asset_reg b , gl_fixed_asset a
                  where a.gfaid=b.gfaid AND DATE(b.regdate) >= DATE(a.startdate)

      AND DATE(b.regdate) <= DATE('$akhir_tanggal')
                  group by b.gfaid
                ) c on c.gfaid = a.gfaid
        
                  left join gl_coa f on f.coaid=a.coaid
                  left join gl_coa g on g.coaid=a.coaid_accumulated
                  left join gl_coa h on h.coaid=a.coaid_depreciation
                  left join fixed_asset_type i on i.fatid=a.fatid
		  left join mst_perusahaan_fixed_asset j on (a.kode_supp_asset::varchar = j.mpfaid::varchar)
		                    LEFT JOIN gedung_fixed_asset d ON (d.id_gedung = split_part(location, '-', 1))
				  LEFT JOIN lantai_fixed_asset e ON (e.id_lantai = split_part(location, '-', 2))
				  LEFT JOIN lokasi_fixed_asset o ON (o.id_lokasi = split_part(location, '-', 3))
		LEFT JOIN (
					    SELECT DISTINCT ON (gt.reff_id) gt.reff_id, gt.trans_date
					    FROM gl_trans gt
					    WHERE gt.gttid = 36
					    ORDER BY gt.reff_id, gt.trans_date DESC
					) gl ON gl.reff_id = a.gfaid
		LEFT JOIN spb_gudang_besar spbgb ON REPLACE(a.kode_spbgb, 'PO#', '') = spbgb.kode_spbgb
		LEFT JOIN mst_supplier supp ON spbgb.kode_supp = supp.kode_supp
            WHERE
             -- DATE(a.startdate) <='$awal' AND CASE WHEN a.date_of_wr ISNULL THEN TRUE ELSE DATE(a.date_of_wr) >='$awal' END
	     DATE(a.startdate) <= ('$awal'::date + INTERVAL '1 day') AND (a.date_of_wr IS NULL OR DATE(gl.trans_date) >= ('$awal'::date + INTERVAL '1 day'))
              $addsql $addlokasi
                  and gfastatus IN(4,5) ORDER BY a.startdate";
                 
  //echo '<pre>'.$sql.'</pre>'; 
                
  $rs=$base->dbQuery($sql);
  $tosql = "select sum(x.orig_value) as total1,sum(x.ad) as total2,sum(x.yad) as total3 , sum(x.mad) as total4 , sum(x.nil_a) as total5  from
    ($sql) x";
  $rsto = $base->dbQuery($tosql);
  
  $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;"; 
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
  $no = 1 + ($this->get_var('row',0)*$base->kcfg['maxnum']);
  if($rs->EOF)
  {
    $tpl->assignDynamic('row',array(
      'VNO' => '',
      'VASSET_NO' => '',
      'VOR_CODE' => '',
      'VOR_AC_DATE' => '',
      'VAC_DATE' => '',
      'VASSET_NAME' => '',
      'VAGE' => '',
      'VDPR_COUNT' => '',
      'VPUR_VAL' => '',
      'VACC_DEP' => '',
      'VDEP_YEAR' => '',
      'VDEP_MOUNT' => '',
      'VBOOK_VAL' => '',
      'VREVALUATE' => '',
      'VREASON' => '',
      'VCOA_ASSET' => '',
      'VCOA_ACCU' => '',
      'VCOA_DEPRE' =>'',
      'VLOCATION'=> '',
      'VGL_ACCUM'=> '',
      'VGL_ACCUM_SELISIH'=> '',
      'VTipe_Fixed_Asset'=> '',
       'VGEDUNG'=> '',
      'VLANTAI'=> '',
      'VNAMALOKASI' => '',
      'VNAMA_SUPPLIER' => '',
      'VKODE_PO' => '',
      'VRELASI_ASSET' => '',
      'VTGL_PO' => ''
    ));
    $tpl->parseConcatDynamic('row');
  }
  $tot1 = 0;
  $tot2 = 0;
  $tot3 = 0;
  while(!$rs->EOF)
  {
    $tpl->assignDynamic('row',array(
      'VNO' => $no,
      'VASSET_NO' => $rs->fields['facode'],
      'VOR_CODE' => $rs->fields['gfacode'],
      'VOR_AC_DATE' => $rs->fields['original_startdate'],
      'VAC_DATE' => $rs->fields['startdate'],
      'VASSET_NAME' => $rs->fields['gfaname'],
      'VAGE' => $rs->fields['age_month'],
      'VDPR_COUNT' => $rs->fields['prevdcc'],
      'VPUR_VAL' => ($this->get_var('xls') == 'yes') ? number_format($rs->fields['orig_value'],2, '.', ',') : $this->format_money($base,$rs->fields['orig_value']),
      'VACC_DEP' => ($this->get_var('xls') == 'yes') ? number_format($rs->fields['ad'],2, '.', ',') : $this->format_money($base,$rs->fields['ad']),
      'VDEP_YEAR' => ($this->get_var('xls') == 'yes') ? number_format($rs->fields['yad'],2, '.', ',') : $this->format_money($base,$rs->fields['yad']),
      'VDEP_MOUNT' => ($this->get_var('xls') == 'yes') ? number_format($rs->fields['mad'],2, '.', ',') : $this->format_money($base,$rs->fields['mad']),
      'VBOOK_VAL' => ($this->get_var('xls') == 'yes') ? number_format($rs->fields['nil_a'],2, '.', ',') : $this->format_money($base,$rs->fields['nil_a']), 
      'VCOA_ASSET' => $rs->fields['coa_asset'],
      'VCOA_ACCU' => $rs->fields['coa_accumulated'],
      'VCOA_DEPRE' => $rs->fields['coa_depreciation'],
      'VLOCATION'=> $rs->fields['location'],
      'VTipe_Fixed_Asset'=> $rs->fields['kategori'],
      'VGL_ACCUM'=> $rs->fields['ad_jurnal'],
      'VGL_ACCUM_SELISIH'=> $rs->fields['ad_jurnal_selisih'],
      'VREVALUATE'              => ($rs->fields['has_revaluate'] == 't' ) ? 'Sudah' : 'Belum',
      'VREASON'=> $rs->fields['reason_revaluate'],
      'VGEDUNG'=> $rs->fields['nama_gedung'],
      'VLANTAI'=> $rs->fields['nama_lantai'],
      'VNAMALOKASI' => $rs->fields['nama_lokasi'],
      'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
      'VKODE_PO' => $rs->fields['kode_spbgb'],
      'VRELASI_ASSET' => $rs->fields['relasi_aset'],
      'VCOST_CENTER' => $rs->fields['cost_center'],
      'VTGL_PO'      => $rs->fields['tgl_po']
    ));
    $tpl->parseConcatDynamic('row');
    $tot1+=$rs->fields['orig_value'];
    $tot2+=$rs->fields['ad'];
    $tot3+=$rs->fields['yad'];
    $tot4+=$rs->fields['mad'];
    $tot5+=$rs->fields['nil_a'];
    $rs->moveNext();
    $no++;
  }


  //$lok = $this->_get_combo_lokasi($base,$lokasi,'lokasi');

  $sql_lok = "SELECT nama_lokasi, id_lokasi FROM lokasi_fixed_asset order by id_lokasi asc";
  $rs_lok = $base->dbQuery($sql_lok);
  $lok = $rs_lok->getMenu2('lokasi',$lokasi, true, false, 0,' class="textbox" id="lokasi"');

  // PF-224760-TC91946-excel_laporan_aktiva_tetap[AI] START
  $rs_name_raw  = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
  $header_excel = '<span style="font-family:\'Tw Cen MT\',sans-serif;font-size:15pt;font-weight:bold;">' . $rs_name_raw . '</span>';
  $bulan_nama   = date('F', mktime(0, 0, 0, $me, 1, $ye));
  // PF-224760-TC91946-excel_laporan_aktiva_tetap[AI] END

  $tpl-> assign(array(
    'NO'  => $base->getLang('NO'),
    'ASSET_NO' => $base->getLang('No. Aktiva'),
    'OR_CODE' => $base->getLang('Kode Aktiva'),
    'OR_AC_DATE' => $base->getLang('TGL. PENERIMAAN'),
    'AC_DATE' => $base->getLang('TGL. HITUNG'),
    'ASSET_NAME' => $base->getLang('Nama Aktiva'),
    'AGE' => $base->getLang('Umur'),
    'DPR_COUNT' => $base->getLang('Jumlah Penyusutan'),
    'PUR_VAL' => $base->getLang('Nominal Pembelian'),
    'ACC_DEP' => $base->getLang('AKUMULASI DEPRESIASI'),
    'DEP_YEAR' => $base->getLang('PENYUSUTAN (TH. '.$last_year.')'),
    'DEP_MOUNT' => $base->getLang('PENYUSUTAN ('.$last_month.' BULAN)'),
    'BOOK_VAL' => $base->getLang('NILAI BUKU'),
    'COA_ASSET' => $base->getLang('COA ASSET'),
    'COA_ACCU' => $base->getLang('COA AKUMULASI'),
    'COA_DEPRE' => $base->getLang('COA PENYUSUTAN'),
    
    'ACC_LEDGER' => $base->getLang('AKUMULASI BUKU BESAR'),
    'Lokasi'=> $base->getLang('Lokasi'),
    'LOCATION'=> $base->getLang('LOKASI'),
    'Tipe_Fixed_Asset'=> $base->getLang('Tipe Fixed Asset'),
    'Periode' => $base->getLang('Periode Bulan Dan Tahun'),
    'FIXED_ASSET_REPORT'  => $base->getLang('LAPORAN AKTIVA TETAP'),
    'VEM'=> $dp->get_combo_option_month($me),
    'VEY'=> $dp->get_combo_option_year($ye,date('Y')-2,date('Y')+2),
    'SID' => MYSID,
    'ASSNO'=>$ass_no,
    'ORCODE'=>$or_code,
    'ASSNAME'=>$asset_name,
    'DR_KATEGORI'=>$drop_kategori,
    'VLOKASI'=>$lokasi,
    'BULAN'=>$me,
    'YEAR'=>$ye,
    'VKATEGORI' => $kategori,
    'VLOKASI' => $lokasi,
    'ASKATNO' => $hide_jum,
    'TOTAL'   => $base->getLang('Total'),
    'VTOT1'=>$tot1,
    'VTOT2'=>$tot2,
    'VTOT3'=>$tot3,
    'VTOT4'=>$tot4,
    'VTOT5'=>$tot5,
    'NAMA_SUPPLIER' => $base->getLang('Nama Supplier'),
    'KODE_PO' => $base->getLang('No. PO'),
    'RELASI_ASSET' => $base->getLang('Relasi Aktiva'),
    'VCOMBO_LOK'=> $lok,
    'VTOTALL1'  => ($this->get_var('xls') == 'yes')? round(str_replace('.', '', $rs->fields['total1'])) :$this->format_money($base,$rsto->fields['total1']),
    'VTOTALL2'      => ($this->get_var('xls') == 'yes')? round(str_replace('.', '', $rs->fields['total2'])) :$this->format_money($base,$rsto->fields['total2']),
    'VTOTALL3'      => ($this->get_var('xls') == 'yes')? round(str_replace('.', '', $rs->fields['total3'])) :$this->format_money($base,$rsto->fields['total3']),
    'VTOTALL4'      => ($this->get_var('xls') == 'yes')? round(str_replace('.', '', $rs->fields['total4'])) :$this->format_money($base,$rsto->fields['total4']),
    'VTOTALL5'      => ($this->get_var('xls') == 'yes')? round(str_replace('.', '', $rs->fields['total5'])) :$this->format_money($base,$rsto->fields['total5']),
    // PF-224760-TC91946-excel_laporan_aktiva_tetap[AI] START
    'header_excel'    => ($this->get_var('xls') == 'yes') ? $header_excel : '',
    'VPERIODE_LABEL'  => ($this->get_var('xls') == 'yes') ? "Periode : sampai dengan " . $bulan_nama . " " . $ye : '',
    // PF-224760-TC91946-excel_laporan_aktiva_tetap[AI] END
    ));
  $this->tpl=$tpl;
  }/*}}}*/

  // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
  function sub_report_bridging_hamster($base)/*{{{*/
  {
    //if($this->S['userdata']->pid == 1) $base->db->debug = true;
    $is_excel = $this->get_var('xls', '', 'string');

    if ($is_excel == 'yes')
    {
      $tpl = $base->_get_tpl('report_bridging_hamster_xls.html');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_bridging_hamster.xls');
    }
    else
    {
      $tpl = $base->_get_tpl('report_bridging_hamster.html');
    }
    $tpl->defineDynamicBlock('row');

    $mydate1 = $this->get_var('mydate1', date('d-m-Y'), 'string');
    $mydate2 = $this->get_var('mydate2', date('d-m-Y'), 'string');

    $mytgl1 = explode("-",$mydate1);
    $mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];

    $mytgl2 = explode("-",$mydate2);
    $mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];
    $ass_no = trim($this->get_var('ass_no', '', 'string'));
    $cari   = $this->get_var('cari', '', 'string');

    $addsql = '';
    if ($cari == '' && $is_excel != 'yes')
    {
      $addsql .= " AND 1=2";
    }
    else
    {
      // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
      // Sesuai deskripsi task: Tanggal Approved Teramedik = saat approved pertama (MIN),
      // Tanggal Terima Hamster = saat berhasil (kalau retry berhasil, ikut update ke tanggal itu).
      // Jadi laporannya 1 baris per aset (diagregasi), bukan 1 baris per log.
      if ($mytgl1 != '' && $mytgl2 != '')
      {
        $addsql .= " AND DATE(h.tgl_approved_teramedik) BETWEEN '$mytgl1' AND '$mytgl2'";
      }
      // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

      if ($ass_no != '')
      {
        $addsql .= " AND LOWER(a.gfacode_seq) LIKE LOWER('%".strtolower($ass_no)."%')";
      }
    }

    $sql = "SELECT a.gfaid,
                   a.gfacode_seq AS asset_no,
                   a.relasi_aset,
                   a.gfacode,
                   to_char(a.original_startdate,'DD-MM-YYYY') AS original_startdate,
                   a.gfaname,
                   a.age_month,
                   a.original_amount,
                   a.kode_spbgb,
                   i.fatname AS tipe_fixed_asset,
                   d.nama_gedung, e.nama_lantai, f.nama_lokasi,
                   g.dcccode||'-'||g.dccname AS cost_center,
                   supp.nama_supp,
                   coalesce(reg.total_penyusutan,0) AS total_penyusutan,
                   to_char(h.tgl_approved_teramedik,'DD-MM-YYYY HH24:MI') AS tgl_approved_teramedik,
                   to_char(h.tgl_terima_hamster,'DD-MM-YYYY HH24:MI') AS tgl_terima_hamster,
                   CASE
                     WHEN h.status_terakhir = '1' THEN '".$base->getLang('Berhasil')."'
                     WHEN h.status_terakhir = '0' THEN '".$base->getLang('Tidak Berhasil')."'
                     ELSE ''
                   END AS status_hamster,
                   CASE
                     WHEN h.status_terakhir = '0' THEN (h.log_response_terakhir::jsonb->>'message')
                     ELSE ''
		   END AS alasan_hamster
		   ,to_char(a.tgl_po, 'DD-MM-YYYY') as tgl_po
            FROM gl_fixed_asset a
            LEFT JOIN fixed_asset_type i ON i.fatid = a.fatid
            LEFT JOIN gedung_fixed_asset d ON d.id_gedung = split_part(a.location, '-', 1)
            LEFT JOIN lantai_fixed_asset e ON e.id_lantai = split_part(a.location, '-', 2)
            LEFT JOIN lokasi_fixed_asset f ON f.id_lokasi = split_part(a.location, '-', 3)
            LEFT JOIN dept_cost_center g ON g.dccid = a.dccid
            LEFT JOIN spb_gudang_besar spbgb ON REPLACE(a.kode_spbgb, 'PO#', '') = spbgb.kode_spbgb
            LEFT JOIN mst_supplier supp ON spbgb.kode_supp = supp.kode_supp
            LEFT JOIN (
              SELECT gfaid, SUM(regamount) AS total_penyusutan
              FROM gl_fixed_asset_reg
              GROUP BY gfaid
            ) reg ON reg.gfaid = a.gfaid
            -- FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
            -- Approved pertama = MIN(created_at); Terima Hamster = tanggal percobaan terakhir yang berhasil (retry meng-update tanggal ini)
            LEFT JOIN (
              SELECT
                x.gfaid,
                MIN(x.created_at) AS tgl_approved_teramedik,
                MAX(CASE WHEN x.status = '1' THEN x.created_at END) AS tgl_terima_hamster,
                (array_agg(x.status ORDER BY x.created_at DESC))[1] AS status_terakhir,
                (array_agg(x.log_response ORDER BY x.created_at DESC))[1] AS log_response_terakhir
              FROM api_hamster_log x
              WHERE x.gfaid IS NOT NULL
              GROUP BY x.gfaid
            ) h ON h.gfaid = a.gfaid
            -- FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END
            WHERE a.gfastatus IN (2, 3, 4,5)
            $addsql
            ORDER BY h.tgl_approved_teramedik, a.gfaid";

    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($is_excel == 'yes')
    {
      $rs = $base->dbquery($sql);
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    $l = "";
    $links = $p->getlinks("all","on");
    if (count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }

    if ($cari == '' && $is_excel != 'yes')
    {
      $tpl->assign('row',"<tr align='center'><td colspan='21' bgcolor=\"#EEEEEE\">Silahkan klik Cari terlebih dahulu</td></tr>"); 
    }else{
    $no = 1 + ($this->get_var('row',0,'int')*$base->kcfg['maxnum']);
    if($rs->EOF){
      $tpl->assign('row',"<tr align='center'><td colspan='21' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('row',array(
          'VNO'                  => $no,
          'VASSET_NO'            => $rs->fields['asset_no'],
          'VRELASI_ASSET'        => $rs->fields['relasi_aset'],
          'VOR_CODE'             => $rs->fields['gfacode'],
          'VOR_AC_DATE'          => $rs->fields['original_startdate'],
          'VASSET_NAME'          => $rs->fields['gfaname'],
          'VQTY'                 => 1,
          'VTIPE_FIXED_ASSET'    => $rs->fields['tipe_fixed_asset'],
          'VAGE'                 => $rs->fields['age_month'],
          'VDPR_COUNT'           => ($is_excel == 'yes') ? number_format($rs->fields['total_penyusutan'],2,'.',',') : $this->format_money($base,$rs->fields['total_penyusutan']),
          'VPUR_VAL'             => ($is_excel == 'yes') ? number_format($rs->fields['original_amount'],2,'.',',') : $this->format_money($base,$rs->fields['original_amount']),
          'VKODE_PO'             => $rs->fields['kode_spbgb'],
          'VNAMA_SUPPLIER'       => $rs->fields['nama_supp'],
          'VNAMA_LOKASI'         => $rs->fields['nama_lokasi'],
          'VNAMA_GEDUNG'         => $rs->fields['nama_gedung'],
          'VNAMA_LANTAI'         => $rs->fields['nama_lantai'],
          'VCOST_CENTER'         => $rs->fields['cost_center'],
          'VTGL_APPROVED'        => $rs->fields['tgl_approved_teramedik'],
          'VTGL_TERIMA_HAMSTER'  => $rs->fields['tgl_terima_hamster'],
          'VSTATUS_HAMSTER'      => $rs->fields['status_hamster'],
	  'VALASAN_HAMSTER'      => $rs->fields['alasan_hamster'],
	  'VTGL_PO'		 => $rs->fields['tgl_po']
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $no++;
      }
    } 
    }

    $rs_name_raw  = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
    $header_excel = '<span style="font-family:\'Tw Cen MT\',sans-serif;font-size:15pt;font-weight:bold;">' . $rs_name_raw . '</span>';
    $periode_label = ($mydate1 != '' && $mydate2 != '') ? "Periode : " . $mydate1 . " s/d " . $mydate2 : '';

    $tpl->assign(array(
      'NO'                => $base->getLang('NO'),
      'ASSET_NO'          => $base->getLang('No. Aktiva'),
      'RELASI_ASSET'      => $base->getLang('Relasi Aktiva'),
      'OR_CODE'           => $base->getLang('Kode Aktiva'),
      'OR_AC_DATE'        => $base->getLang('TGL. PENERIMAAN'),
      'ASSET_NAME'        => $base->getLang('Nama Aktiva'),
      'QTY'               => $base->getLang('Qty'),
      'TIPE_FIXED_ASSET'  => $base->getLang('Tipe Fixed Asset'),
      'AGE'               => $base->getLang('Umur'),
      'DPR_COUNT'         => $base->getLang('Jumlah Penyusutan'),
      'PUR_VAL'           => $base->getLang('Nominal Pembelian'),
      'KODE_PO'           => $base->getLang('No. PO'),
      'NAMA_SUPPLIER'     => $base->getLang('Nama Supplier'),
      'NAMA_LOKASI'       => $base->getLang('Nama Lokasi'),
      'NAMA_GEDUNG'       => $base->getLang('Nama Gedung'),
      'NAMA_LANTAI'       => $base->getLang('Nama Lantai'),
      'COST_CENTER'       => $base->getLang('Cost Center'),
      'TGL_APPROVED'      => $base->getLang('Tanggal Approved Teramedik'),
      'TGL_TERIMA_HAMSTER'=> $base->getLang('Tanggal Terima Hamster'),
      'STATUS_HAMSTER'    => $base->getLang('Status'),
      'ALASAN_HAMSTER'    => $base->getLang('Alasan'),
      'TGL_PO'		  => $base->getLang('Tanggal PO'),
      'FIXED_ASSET_BRIDGING_REPORT' => $base->getLang('LAPORAN BRIDGING AKTIVA TETAP TERAMEDIK VS HAMSTER'),
      'SID'               => MYSID,
      'ASSNO'             => $ass_no,
      'MYDATE1'             => $mydate1,
      'MYDATE2'             => $mydate2,
      'header_excel'      => ($is_excel == 'yes') ? $header_excel : '',
      'VPERIODE_LABEL'    => ($is_excel == 'yes') ? $periode_label : '',
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  // FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END

  function sub_report_fa_old_comment_by_zuly ($base)/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=fixed_asset&cmd=add_fa&__submenu=3";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
    $key = strtolower($this->get_var('key'));
    $fld = $this->get_var('_search_fld');
    
    $awal = date('Y')."-".date('m')."-1";
    $skey = $this->get_var('_searchkey');
    if ($fld == 'startdate' && $skey != '')
    {
      $arr = explode("/", $skey);
      if (@count($arr)<2)
        $arr = explode("-", $skey);
              
      $year   = is_numeric($arr[0])?$arr[0]:date('Y');
      $month  = is_numeric($arr[1])?$arr[1]:date('n');
      $awal = "$year-$month-1";
      
      $kunci_tahun = $year . $month;
      //echo $kunci_tahun;
                                  
      $rs = $base->dbQuery("select to_char(date(max(a.regdate)),'Month') as month, 
                            date_part('month',date(max(a.regdate))) as month_int,      
                            date_part('year',date(max(a.regdate))) as year
                            from gl_fixed_asset_reg a
                            WHERE date_trunc('month',a.regdate) < '$awal'
                          ");
    } 
    else 
    {
      $rs = $base->dbQuery("select to_char(date(max(a.regdate)),'Month') as month, 
          date_part('month',date(max(a.regdate))) as month_int,      
          date_part('year',date(max(a.regdate))) as year
          from gl_fixed_asset_reg a");
    }

    $xls = ($this->get_var('_export_xls',false)!=""?true:false);        

    $last_month = ($rs->fields['month_int'])?$rs->fields['month_int']:date('n');
    $last_months= ($rs->fields['month'])?$rs->fields['month']:date('F');
    $last_year  = ($rs->fields['year'])?$rs->fields['year']:date('Y');      

    //print('<pre>');
    //print(" $last_month - $last_months - $last_year");
    //print('</pre>');

   /* if ($xls)
    {
      header('content-type: application/vnd.ms-excel');
      header("Content-Disposition: attachment; filename=FA{$last_months}{$last_year}.xls");
    }
*/
    $sql = "SELECT format_facode(a.gfaid,fatid,original_startdate) as facode,a.gfacode,
                original_startdate,
                DATE(startdate) AS startdate,gfaname,
                a.age_month,coalesce(jml_ad,0)+ coalesce(jml_yad,0) as prevdcc,
                original_amount AS orig_value,
                (coalesce(c.ad,0)+coalesce(c.yad,0)) AS ad,
                coalesce(c.yad,0) AS yad,
                coalesce(c.mad,0) AS mad,
                (coalesce(a.original_amount,0) - coalesce(a.minimum_value,0) - coalesce(c.ad,0) - coalesce(c.yad,0)),
                f.coaid||' - '||f.coaname as coa_asset,
                g.coaid||' - '||g.coaname as coa_accumulated,
                h.coaid||' - '||h.coaname as coa_depreciation, a.location,
                a.gfaid
            FROM gl_fixed_asset a
                left join dept_cost_center b on a.dccid=b.dccid
                left join (
                  select b.gfaid,

                  SUM(CASE WHEN (date_part('year',b.regdate) < $last_year) THEN round(b.regamount) ELSE 0 END) AS ad,
                  SUM(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) <= $last_month) THEN round(b.regamount) ELSE 0 END) AS yad,
                  SUM(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) = $last_month) THEN round(b.regamount) ELSE 0 END) AS mad,
                  
                  COUNT(CASE WHEN (date_part('year',b.regdate) < $last_year) THEN b.gfaid END) AS jml_ad,
                  COUNT(CASE WHEN ((date_part('year',b.regdate) = $last_year) and date_part('month',b.regdate) <= $last_month) THEN b.gfaid END) AS jml_yad

                  from gl_fixed_asset_reg b , gl_fixed_asset a
                  where a.gfaid=b.gfaid AND DATE(b.regdate) > DATE(a.startdate)
                  AND date_part('year',b.regdate) <= $last_year 
                  and date_part('month',b.regdate) <= $last_month       
                  group by b.gfaid
                ) c on c.gfaid = a.gfaid
                /*
                left join (
                  select b.gfaid,sum(round(b.regamount)) as yad,count(b.gfaid) AS jml_yad
                  from gl_fixed_asset_reg b
                  where date_part('year',b.regdate) = $last_year
                  and date_part('month',b.regdate) <= $last_month       
                  group by b.gfaid
                ) d on d.gfaid=a.gfaid
                left join (
                  select b.gfaid,sum(round(b.regamount)) as mad
                  from gl_fixed_asset_reg b
                  where date_part('year',b.regdate) = $last_year
                  and date_part('month',b.regdate) = $last_month
                  group by b.gfaid
                ) e on e.gfaid=a.gfaid
                */
                  left join gl_coa f on f.coaid=a.coaid
                  left join gl_coa g on g.coaid=a.coaid_accumulated
                  left join gl_coa h on h.coaid=a.coaid_depreciation
            WHERE date_trunc('month',a.startdate) <= '$awal' 
                  and gfastatus=4 {OWHERE} ORDER BY a.startdate ";
            
            //echo $sql;
      
    //hack: set global values for autogen
    //$base->db->debug=true;

    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //print_r("<pre> $sql </pre>");
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    if (!$xls)     
    { 
    $ag->modval['list']['title'] = "Report Fixed Assets ".$last_months.", ".$last_year;
      $ag->modval['list']['search_fields'] = "f[format_facode(a.gfaid,fatid,original_startdate)]=Asset No&f[gfacode]=orig. Code&f[gfaname]=Nama Fixed Asset&f[startdate]=Periode bulan (yyyy/mm)";  
      $ag->modval['list']['search_date_range'] = "f[startdate]=y";
      
      $ag->modval['list']['format_money_cols'] = "f[7]=y&f[8]=y&f[9]=y&f[10]=y&f[11]=y";
      $ag->modval['list']['export_xls'] = 'y';

    }
    else
    {
      $ag->modval['list']['search_fields'] = "";
      $ag->modval['list']['orderby'] = "";      
      $ag->modval['list']['rows'] = 320000;
      //$ag->modval['list']['subtotal_cols']     = "f[6]=y&f[7]=y&f[8]=y&f[9]=y&f[10]=y";      
      //$ag->modval['list']['format_money_cols'] = "f[6]=y&f[7]=y&f[8]=y&f[9]=y&f[5]=y";
      //$ag->modval['list']['subtotal_titles']   = "Total";           
      
    }
    
      $ag->modval['list']['gridHeader'] = "f[]=Asset NO&f[]=Orig. Code&f[]=Original Acquisition Date&f[]=Acquisition Date
      &f[]=Asset Name&f[]=Age&f[]=Depr. Count&f[]=Purchase Value
      &f[]=Accumulated Depreciation&f[]=Depreciation (Year $last_year)&f[]=Depreciation (Month $last_months)&f[]=Book Value
      &f[]=COA Asset&f[]=COA Accumulated&f[]=COA Depreciation&f[]=Location";
      

    $filter  = $this->get_var('_search_fld',"");
    $key     = $this->get_var('_searchkey',"");
    $filter  = ($key==""?"":($filter."=".$key));

    //$tpl->assign('ONE',"<div><input type='button' name='toxls' value='To XLS' class='buttons' onclick=\"window.location.href='print.php?mod=fixed_asset_noheader&xls=true&__submenu=".$this->get_var('__submenu')."&cmd=report_fa&".MYSID."&".$filter."'\"></div>");$tpl->parseConcat();

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();        
  /*  if ($xls)
    {
      $tpl->EchoparsedPage();
      exit;
    }*/
    //$tpl->assign('ONE','</div>');$tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_write_off ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('fixed_asset_write_off.html');

    $gfaid = intval($this->get_var('gfaid'));
    $sql = "SELECT a.*,
              --format_facode(gfaid, a.fatid, a.original_startdate) AS facode,
              -- format_facode(d.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(a.startdate,'MM'),TO_CHAR(a.startdate,'YY')) as facode,
              a.gfacode_seq as facode, b.coacode, b.coaname
            FROM gl_fixed_asset a
            LEFT JOIN mst_perusahaan_fixed_asset d ON a.kode_supp_asset::integer = d.mpfaid, gl_coa b, fixed_asset_type c
            WHERE a.fatid=c.fatid AND a.gfaid=$gfaid AND a.gfastatus<>5 AND a.coaid=b.coaid";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      die('Asset not found ...');
    }

    if ($rs->fields['gfastatus'] != 4)
    {
      return $this->sub_act_write_off($base);
    }

    //$base->db->debug = true;
    //cari total depreciated
    $sqlc = "SELECT SUM(regamount) FROM gl_fixed_asset_reg WHERE gfaid=$gfaid";
    $total_depr = floatval($base->dbGetOne($sqlc));
    $sisa_nilai = $rs->fields['original_amount'] - $total_depr;

   // config coa
    $sql = "SELECT data FROM configs_rs WHERE confname = 'setting_coaid_write_off'";
    $rs4 = $base->dbGetOne($sql);
    $coaid_array = explode(',', $rs4);
    $coaid_array = array_filter($coaid_array); // buang elemen kosong
    $coaid_list = implode(',', $coaid_array);

       $sql = "SELECT a.coacode||' '||a.coaname,a.coaid
      FROM gl_coa a WHERE ((a.allow_post='t' AND a.coatid>4
      AND a.is_valid='t' ) or (a.coaid=4592)) ORDER BY a.coacode";
    $rs2 = $base->dbquery($sql);
    $sql = "SELECT DISTINCT ON (a.coacode) a.coacode||' '||a.coaname,a.coaid
      FROM gl_coa a, company0 b WHERE ((a.allow_post='t' AND a.coatid=1
      AND a.is_valid='t' AND a.coaid=b.reffid
      AND (b.is_bank='t' OR b.is_kas='t')) or (a.coaid=4592))
      ORDER BY a.coacode";
    $rs3 = $base->dbquery($sql);

    // config coa    $sql = "SELECT data FROM configs_rs WHERE confname = 'setting_coaid_write_off'";    $rs4 = $base->dbGetOne($sql);
    $coaid_array = explode(',', $rs4);
$coaid_array = array_filter($coaid_array); // buang elemen kosong
$coaid_list = implode(',', $coaid_array);

    $sql = "SELECT a.coacode||' '||a.coaname,a.coaid
      FROM gl_coa a WHERE ((a.allow_post='t' AND a.coatid>4
      AND a.is_valid='t' ) AND a.coaid IN ('$coaid_list')) ORDER BY a.coacode";
    $rs2 = $base->dbquery($sql);

    $tpl->Assign(array(
      "NAME" => $rs->fields['gfaname'],
      "CODE" => $rs->fields['facode'],
      "GFAID" => $rs->fields['gfaid'],
      "CURCOA" => $rs->fields['coacode'].' '.$rs->fields['coaname'],
      "WCOA" => $rs2->getMenu2('wcoaid','',false,false),
      "SCOA" => $rs3->getMenu2('scoaid','',true,false),
      "ORIAMOUNT" => $this->format_money($base,$rs->fields['original_amount']),
      "SISA"  => $this->format_money($base,$sisa_nilai),
      "REALSISA"  => $sisa_nilai,
      "SID" => MYSID,
      "TRANS_DATE" => date('d-m-Y')
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_write_off ($base)/*{{{*/
  {
    //$base->db->debug=true;
    $tpl = $base->_get_tpl('one_var.html');

    $sql = array();
    $gfaid = intval($this->get_var('gfaid'));
    $val['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
    $trans_date = dateparse::iddate2isodate($val['trans_date']);

    $sqli = "SELECT a.*, gfacode_seq AS facode
              -- format_facode(gfaid, a.fatid, a.original_startdate) AS facode
              -- format_facode(c.kode_perusahaan, a.fatid, split_part(a.location, '-', 1),
              -- split_part(a.location, '-', 2), TO_CHAR(startdate, 'MM'), TO_CHAR(startdate, 'YY')) AS facode
            FROM gl_fixed_asset a
            INNER JOIN fixed_asset_type b ON b.fatid = a.fatid
            LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::INTEGER = c.mpfaid
            WHERE a.gfastatus <> 5 AND a.gfaid = $gfaid FOR UPDATE OF a";
    $rs = $base->dbQuery($sqli);

    if ($rs->EOF)
    {
      die('Asset not found ...');
    }

    if ($rs->fields['gfastatus'] != 4)
    {
      //langsung hapus tanpa jurnal
      //$sql[] = "UPDATE gl_fixed_asset SET gfastatus=5 WHERE gfaid=$gfaid";
      $sql[] = "DELETE FROM gl_fixed_asset WHERE gfaid=$gfaid";
    }
    else
    {
      if ($this->P['wcoaid'] == '')
      {
        die("Please set COA");
      }

      if ($this->get_var('tipe') == 'jual')
      {
        if ($this->get_var('scoaid') == '')
        {
          die('CANCELLED. Bila Penjualan Asset maka COA Kas/Bank harus diisi..');
        }
      }

      $wnote = $this->get_var('wnote');

      //cari total depreciated
      $sqlc = "SELECT SUM(regamount) FROM gl_fixed_asset_reg WHERE gfaid=$gfaid";
      $total_depr = floatval($base->dbGetOne($sqlc));
      $sisa_nilai = $rs->fields['original_amount'] - $total_depr;
      $tipe =$this->get_var('tipe');
      $nilai_jual = $this->get_var('nilai_jual',0);
      $scoaid = $this->get_var('scoaid');
      $separator_nj = number_format($nilai_jual, 0, '.', ',');
      if ($tipe == 'jual')
      {
        $gain_loss = $nilai_jual - $sisa_nilai;
        $txtadd = "(Dijual senilai $separator_nj)";
      }
      else
      {
        $gain_loss = $sisa_nilai * -1;
      }

      $gl_cre = $gl_deb = 0;
      if ($gain_loss > 0) //untung
      {
        $gl_cre = $gain_loss;
      }
      else
      {
        $gl_deb = abs($gain_loss) ;
      }

      $oleh = $base->dbGetOne("SELECT name_real FROM person WHERE pid={$_SESSION['userdata']->pid}");
      
      // query get pengecekkan 
      $sql_cek = "
        SELECT a.start_open, a.end_open 
        FROM gl_coagroup a
        JOIN gl_coa b ON a.coagid = b.coagid
        WHERE b.coaid = {$rs->fields['coaid']}
      ";
      $rs_cek = $base->dbQuery($sql_cek);
      if (!$rs_cek->EOF) {
          $trans_date2 = date('Y-m-d', strtotime($trans_date));
          $start = date('Y-m-d', strtotime($rs_cek->fields['start_open']));
          $end = date('Y-m-d', strtotime($rs_cek->fields['end_open']));

          if ($trans_date2 < $start || $trans_date2 > $end) {
              echo "<script>alert('Tanggal dokumen di luar range periode COA!'); history.back();</script>";
              return;
          }
      }

        // COA untuk PPN 
        $ppn_coaid = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='coaid_ppn_wo'");
        $nilai_jual2 = floatval($nilai_jual);

        // Hitung untuk PPN
        $ppn_config = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='ppn_wo'");
        $ppn_rate = $ppn_config/100;
        //$ppn = round(floatval($nilai_jual2) * $ppn_rate);
        //$net_sale = round($nilai_jual2 - $ppn, 2);

        //Perhitungan DPP
        $dpp = round($nilai_jual2 / (1 + $ppn_rate), 2);
        
        //Perhitungan Laba/Rugi
        $ppn = round($nilai_jual2 - $dpp, 2);
        $ppnfinal = abs($ppn);

        //Perhitungan untuk laba rugi
        $selisih = round($dpp - $sisa_nilai, 2);
        $nominal_lr = abs($selisih);


      //update gl_fixed_asset
      $sql[] = "UPDATE gl_fixed_asset SET gfastatus=5, gfadesc = '(WRITE OFF TGL. '||'{$trans_date}'||' $txtadd oleh $oleh : {$this->P['wnote']} ) '||COALESCE(gfadesc,''), coaid_cashbank={$this->P['wcoaid']}, date_of_wr='".date('d-m-Y')."' 
        WHERE gfaid=$gfaid";

      //update gl_trans
      $desc = "F/A Write Off ($tipe) Name:{$rs->fields['gfaname']} Code:{$rs->fields['facode']}";
      $sql[] = "insert into gl_trans (gttid,description,trans_date,reff_id,create_id,modify_id) 
        VALUES
        (36,'$desc','$trans_date',$gfaid,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";

      //credit asset, selalu full sesuai nilai awal
      $sql[] = "INSERT INTO 
        gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id)
        VALUES
        (CURRVAL('gl_trans_gltid_seq'),{$rs->fields['coaid']},0,{$rs->fields['original_amount']},'$desc',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";

      //debet /credit gainloss

      if($tipe == 'jual') {
	   $cost_center = $base->dbGetOne("SELECT dccid FROM gl_fixed_asset WHERE gfaid=$gfaid");
          if ($dpp > $sisa_nilai) {
              $sql[] = "INSERT INTO 
                  gl_transdetail (gltid,coaid,debet,credit,detailnote,dccid,create_id,modify_id)
                  VALUES
                  (CURRVAL('gl_trans_gltid_seq'),{$this->P['wcoaid']},0,$nominal_lr,'$desc',$cost_center,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
          } else if ($dpp < $sisa_nilai) {
              $sql[] = "INSERT INTO 
                  gl_transdetail (gltid,coaid,debet,credit,detailnote,dccid,create_id,modify_id)
                  VALUES
                  (CURRVAL('gl_trans_gltid_seq'),{$this->P['wcoaid']},$nominal_lr,0,'$desc',$cost_center,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
          }
      } else {
        $sql[] = "INSERT INTO 
          gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id)
          VALUES
          (CURRVAL('gl_trans_gltid_seq'),{$this->P['wcoaid']},$gl_deb,$gl_cre,'$desc',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
      }

      //debet akumulasi F/A
      if ($total_depr <> 0)
      {
      $sql[] = "INSERT INTO 
        gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id)
        VALUES
        (CURRVAL('gl_trans_gltid_seq'),{$rs->fields['coaid_accumulated']},{$total_depr},0,'$desc',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
      }

      if ($tipe == 'jual')
      {
        // 1) debet kas/bank
        $sql[] = "INSERT INTO 
          gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id)
          VALUES
          (CURRVAL('gl_trans_gltid_seq'),{$scoaid},{$nilai_jual2},0,'$desc',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";

        // 2) jurnal PPN 
            $sql[] = "INSERT INTO 
              gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id)
              VALUES
              (CURRVAL('gl_trans_gltid_seq'),{$ppn_coaid},0,{$ppnfinal},'$desc - PPN',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
      }

    }

    //echo "<pre>";print_r($sql);exit;

    $ret = $base->array_trans_execute($sql);
    if ($ret == '')
    {
      $tpl->Assign("ONE","<Script>alert('Write Off Process OK.');window.opener.location.replace('?mod=fixed_asset&cmd=list_fa&__submenu=3');window.close();</script>");
    }
    else
    {
      $tpl->Assign("ONE","ERROR: ".$ret);
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_approval_fa_posting_write_off ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $gfaid= $this->get_var('gfaid',0);
  
    $alstatus = $this->get_var('alstatus');
    $alnote = $this->get_var('alnote');
    $create_id = $_SESSION['userdata']->pid;
    $gltid = $this->get_var('gltid');

    if ($gfaid == '' || $alstatus == '')
    {
     htmldie('INPUT ERROR: No ID.s'.$gfaid.' a'.$alstatus);
    }
    $sql=array();
  

    //insert ke log
    $sql[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
      VALUES (31,{$gfaid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.");";

     if($alstatus == 2){
      $sql[] = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE reff_id=$gfaid";
      $get_detail = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE reff_id = $gfaid AND gttid = 36");
      $sql[] = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$get_detail";
      //delete
      $sql[] = "DELETE FROM gl_transdetail WHERE gltid=$get_detail";
      $sql[] = "DELETE FROM gl_trans WHERE gltid=$get_detail";
      $sql[] = "UPDATE gl_fixed_asset SET gfastatus = 4, date_of_wr = null where gfaid = $gfaid";
     }else{
       $sql[] = "UPDATE gl_trans SET is_posted = 't' WHERE reff_id=$gfaid";
      // $sql[] = "UPDATE gl_transdetail SET is_posted = 't' WHERE reff_id=$gltid";
     }
  
    //NEW CODE!!!
    $errmsg = $base->array_trans_execute($sql);
    if ($errmsg != '')
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    else
      // exit;
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">location.replace(\'?mod=fixed_asset&cmd=list_fa&__submenu=3&'.MYSID.'\');</script>\')');  
  }/*}}}*/

  function sub_revaluate ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');

    // $tpl->Assign('ONE',"
    //     <div class='tableTitle'>ASSET REVALUATION</div>
    //     <form action=\"?mod=fixed_asset_noheader&cmd=revaluate_act&gfaid=".$this->get_var('gfaid')."&".MYSID." \" id=frm method=post onsubmit=\"restoreMoneyValue2(MWJ_findObj('original_amount'))\">
    //     <table width=100%>
    //     <tr><td class='label'>Tanggal Efektif Baru  </td><td><input type=\"text\" name=\"startdate\" id=\"startdate\" value='{STARTDATE}' style='width: 75px; text-align:center' readonly > 
    //       <img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onClick=\"return showCalendar('startdate', 'dd-mm-y')\"></td></tr>
    //     <tr><td class='label'>Umur  </td><td>         <table >
    //         <tr> 
    //           <td><input type=\"text\" name=\"age_month_year\" value=\"{AGE_MONTH_YEAR}\" maxlength=\"4\" style='width: 50px; text-align:center' onkeypress=\"return isNumberKey(event);\" >
    //             Tahun</td>
    //         </tr>
    //         <tr> 
    //           <td><input type=\"text\" name=\"age_month_month\" value=\"{AGE_MONTH_MONTH}\" maxlength=\"2\" style='width: 50px; text-align:center' onkeypress=\"return isNumberKey(event);\" >
    //             Bulan</td>
    //         </tr>
    //       </table>
    //     </td></tr>
    //     <tr><td class='label'>Cost Center  </td><td>{VCOST_CENTER}</td></tr>
    //     <tr><td class='label'>Nilai Original Asset Sebelumnya  </td><td>{ORIGINAL_BEFORE}</td></tr>
    //     <tr><td class='label'>Nilai Buku Asset Sebelumnya  </td><td>{BOOK_VALUE}</td></tr>
    //     <tr><td class='label'>Nilai Asset Baru  </td><td><input name=\"original_amount\" id=\"original_amount\" type=\"text\" value=\"{ORIGINAL_AMOUNT}\" onkeyup=\"return entryFormatMoney(this);\" onkeypress=\"return isNumberKey(event);\" maxlength=\"15\"></td></tr>
    //     <tr><td><input type=\"submit\" name=\"button12\" value=\" Save \"> </td></tr>
    //     </table>
    //     </form>
        
    //     ");
    $tpl->Assign('ONE',"
      <div class=\"general-container\">
    <form action=\"?mod=fixed_asset_noheader&cmd=revaluate_act&gfaid=".$this->get_var('gfaid')."&".MYSID." \" id=frm method=post onsubmit=\"restoreMoneyValue2(MWJ_findObj('original_amount'))\" class=\"forms\">
       <header>ASSET REVALUATION</header>
       <div class=\"padding-10 form-bg\">
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Tanggal Efektif Baru</label>
                <input class=\"float\" style=\"width: 75%; text-align: center;\" type=\"text\" name=\"startdate\" id=\"startdate\" value=\"{STARTDATE}\">
                <span class=\"float fas fa-calendar-alt append\" onclick=\"return showCalendar('startdate', 'dd-mm-y')\"></span> 
            </div>
        </fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Cost Center</label>
                {VCOST_CENTER}
            </div>
        </fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Umur</label>
                <input class=\"float\" type=\"text\" name=\"age_month_year\" value=\"{AGE_MONTH_YEAR}\" maxlength=\"4\" style='width: 50px; text-align:center' onkeypress=\"return isNumberKey(event);\" ><label>&nbsp;&nbsp;Tahun</label>
                <input class=\"float\" type=\"text\" name=\"age_month_month\" value=\"{AGE_MONTH_MONTH}\" maxlength=\"2\" style='width: 50px; margin-left:60px; margin-top:-20px; text-align:center' onkeypress=\"return isNumberKey(event);\" > <label style=\"margin-left:160px;margin-top:-21px;\">&nbsp;&nbsp;Bulan</label>
            </div>
        </fieldset>
        <fieldset class=\"fixed\">&nbsp;</fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Nilai Original Asset Sebelumnya</label>
                {ORIGINAL_BEFORE}
            </div>
        </fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Nilai Buku Asset Sebelumnya</label>
                {BOOK_VALUE}
            </div>
        </fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\">Nilai Asset Baru</label>
                <input name=\"original_amount\" id=\"original_amount\" type=\"text\" value=\"{ORIGINAL_AMOUNT}\" onkeyup=\"return entryFormatMoney(this);\" onkeypress=\"return isNumberKey(event);\" maxlength=\"15\">
            </div>
        </fieldset>
        <fieldset>
        	<div>
        		<label class=\"float-fix\">Alasan</label>
        		<textarea name=\"reason_revaluate\" required></textarea>
        	</div>
        </fieldset>
       </div> 
       <footer>
           <input type=\"submit\" name=\"button12\" value=\" Save \" class=\"btn btn-primary\">
       </footer>
    </form>
</div>
        ");
        
    $nilai_buku = $base->dbGetOne("
          SELECT b.original_amount - sum(a.regamount) as book_amount FROM gl_fixed_asset_reg a, gl_fixed_asset b
      WHERE a.gfaid=b.gfaid AND b.gfaid=".$this->get_var('gfaid')." AND a.regdate >= b.startdate
      GROUP BY b.original_amount
    ");
    
    $sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=".$this->get_var('gfaid')."";
    $rs = $base->dbQuery($sql);
    $tgl_efektif = $rs->fields['startdate'];
    $dccid = $base->dbGetOne("SELECT dccid FROM gl_fixed_asset WHERE gfaid=".$this->get_var('gfaid')."");
    $sql    = " SELECT dcccode||'-'||dccname,dccid FROM dept_cost_center";
    $rs     = $base->dbquery($sql);
    $cb_dccid  = $rs->getMenu2('dccid',$dccid,false,0,"class='box'");
    
    $tpl->assign(array(
      'STARTDATE' => date('d-m-Y',strtotime($tgl_efektif)),
      'AGE_MONTH_YEAR'  => floor($rs->fields['age_month'] / 12),
      'AGE_MONTH_MONTH' => $rs->fields['age_month'] %12,
      'ORIGINAL_BEFORE' => number_format($rs->fields['original_amount'], 0, '.', ','),
      'BOOK_VALUE'      => number_format($nilai_buku, 0, '.', ','),
      'ORIGINAL_AMOUNT' => number_format($rs->fields['original_amount'], 0, '.', ',') ,
      'VCOST_CENTER'    => $cb_dccid,
    ));

    $this->tpl = $tpl;

  }/*}}}*/
  
  function sub_revaluate_act($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->assign('ONE', 'Please wait.');
    $gfaid = $this->get_var('gfaid');
    $dccid = $this->get_var('dccid');
    $original_amount = $this->get_var('original_amount',0);
    $startdate = $this->get_var('startdate');
    $age_month_year = $this->get_var('age_month_year');
    $age_month_month = $this->get_var('age_month_month');
    $reason_revaluate = $this->get_var('reason_revaluate');
    
    $sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=".$gfaid."";
    $rs = $base->dbQuery($sql);
    
    $age_month = ($age_month_year * 12) + $age_month_month;
    
    $rec = array(
      'original_amount' => $original_amount,
      'startdate' => $startdate,
      'age_month'  => $age_month,
      'dccid' => $dccid,
      'has_revaluate' => 't',
      'reason_revaluate' => $reason_revaluate,
      'calculated_amount' => null,
    );
    
    $sqlu = $base->db->getUpdateSql($rs, $rec);
    $ret = $base->array_trans_execute(array($sqlu));
    
    if($ret =='')
    {
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...<script language="javascript">window.opener.location.reload(); window.close();</script>\')');
    }
    else
    {
      $this->tpl = $base->getMessagePage('Error DB:'.$ret.'<br>'.$base->kcfg['backh']); 
    }

    
  }/*}}}*/

  function sub_update_batch ($base)/*{{{*/
  {
    loadclass('dateparse');
    $dp = new dateparse;
    $tpl = $base->_get_tpl('one_var.html');
    if ($this->pesan != '')
    {
      $tpl->Assign('ONE',$this->pesan);
      $tpl->parseConcat();
    }
    $sql = "SELECT --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) ||' '||a.gfacode||' '||a.gfaname, a.gfaid
              COALESCE(a.gfacode_seq, '') ||' '||a.gfacode||' '||a.gfaname, a.gfaid
            FROM gl_fixed_asset a
            LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::integer = c.mpfaid, fixed_asset_type b
            WHERE a.fatid=b.fatid
                 a.gfastatus=4
            ORDER BY --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY'))
                gfacode_seq,gfacode";
    $rs = $base->dbquery($sql);

    $gfaid = $this->get_var('gfaid');
    if ($gfaid != '')
    {
      $sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=$gfaid";
      $rss = $base->dbquery($sql);
      $desc = "Tanggal Efektif: " . $dp->dbtstamp2europedate($rss->fields['startdate']);
      $desc .= "<br>Acquisition Amount: ".$rss->fields['original_amount'];
    }

    $tpl->Assign('ONE',"
        <div class='tableTitle'>Batch Update Fixed Asset</div>
        <form action=\"?mod=fixed_asset&cmd=update_batch&".MYSID."\" id=frm method=post name=frm>
        <table width=60%>
        <tr><td class='label'>Proses Batch Sampai Periode  </td><td><input type=\"text\" name=\"startdate\" id=\"startdate\" value='".$this->get_var('startdate',date('m-Y'))."' > 
          <img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onClick=\"return showCalendar('startdate', 'mm-y')\"></td></tr>
        <tr><td class='label'>Fixed Asset  </td><td>".$rs->getMenu2('gfaid',$this->get_var('gfaid'),true,false,0,'onChange="frm.submit();"')."</td></tr>
        <tr><td class='label'>Asset Description  </td><td>$desc</td></tr>
        <tr><td><input type=\"button\" name=\"button12\" value=\" Proses \"  onClick=\"if (confirm('Proses Batch Update ?')) {frm.action ='?mod=fixed_asset&cmd=update_batch_act&".MYSID."';frm.submit();}\"> </td></tr>
        </table>
        </form>
        
        ");

    $tpl->parseConcat();

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_update_batch_act ($base)/*{{{*/
  {
    $gfaid = $this->get_var('gfaid');
    $startdate = $this->get_var('startdate');

    $sql = "SELECT * FROM gl_fixed_asset WHERE gfaid=$gfaid";
    $rs = $base->dbquery($sql);

    $depreon  = $startdate;
    $temp = array();    
    $temp = explode('-',$depreon);

    if (count($temp)!=2)
    {
      $this->pesan = "Invalid Date";
      return $this->sub_update_batch($base);
    }

    // Cek Bulan
    if (($temp[0]>12) || ($temp[0]<1))
    {
      $this->pesan = "Invalid MONTH";
      return $this->sub_update_batch($base);
    }
    
    // Cek Bulan
    if ($temp[1] < 1907) 
    {
      $this->pesan = "Invalid YEAR";
      return $this->sub_update_batch($base);
    }

    // Cek Bulan & Tahun dengan tanggal sekarang
    if (strtotime("{$temp[0]}/1/$temp[1]") > mktime())
    {
      $this->pesan = "Bulan dan tahun anda pilih melewati tanggal hari ini : ".(date('F, j Y'));
      return $this->sub_update_batch($base);
    }
    elseif (($temp[0] == date('n')) && ($temp[1] == date('Y')))
    {
      $dayendofMonth      = date('t',mktime(0,0,0,($temp[0])+1,0,$temp[1]));              
      if(date('j')!=$dayendofMonth)
      {        
        $this->pesan = "Belum memasuki masa penyusutan pada ".(date('F, j Y',strtotime("{$temp[0]}/$dayendofMonth/$temp[1]")));
        return $this->sub_update_batch($base);
      }
    }
    $dayendofMonth      = date('t',mktime(0,0,0,($temp[0])+1,0,$temp[1]));              
    $this->limit_atas = "{$temp[0]}/{$dayendofMonth}/{$temp[1]}";
    //echo "INI: {$this->limit_atas}";

    $tpl = $base->_get_tpl('one_var.html');
    // BG-250644-kode_asset_doubel[AI] START
    // debug dimatikan; hasil proses (alert Update OK / error) ditampilkan seperti sub_update_fa_act
    $this->tpl = $tpl;
    $tpl->Assign('ONE', $this->_update_fa($base,$tpl,$gfaid));
    // BG-250644-kode_asset_doubel[AI] END




  }/*}}}*/

  function sub_cancel_fa ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $step = $this->get_var('step');
    $facode = $this->get_var('facode');

    if ($step == '')  
    {
      $tpl->Assign('ONE',"
    <font color=red><b>Proses ini akan mengubah nilai dan umur F/A menjadi 0 <br>kemudian menghapus SEMUA jurnal dan penyusutan yang pernah terjadi</b></font>
    <form action='' method='get' name='frm'>
    <input type='hidden' name='mod' value='fixed_asset'>
    <input type='hidden' name='cmd' value='cancel_fa'>
    <input type='hidden' name='step' value='1'>
    Kode F/A: 
    <input type='text' name='facode' value='FA--'><br>
    <input type='button' name='real' value='Lanjutkan' onClick=\"frm.submit()\">

    </form>
        ");
    }   
    elseif ($step == 1)
    {
      //$sql = "SELECT format_facode(gfaid,fatid,original_startdate) as facode,* FROM gl_fixed_asset WHERE format_facode(gfaid,fatid,original_startdate)='$facode'";
      $sql = "SELECT --format_facode(gfaid,fatid,original_startdate) as facode,
                -- format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) as facode
                gfacode_seq as facode, *
              FROM gl_fixed_asset a
              LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::integer = c.mpfaid, fixed_asset_type b
              WHERE a.fatid=b.fatid AND 
                 --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) ='$facode'
                 gfacode_seq ='$facode'
                 ";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('Data F/A tidak ditemukan');
      }

      $tpl->Assign('ONE',"
    <b>Data F/A <br>
    Kode: {$rs->fields['facode']} <br>
    Kode Lain: {$rs->fields['gfacode']} <br>
    Nama: {$rs->fields['gfaname']} <br>
    <font color=red>
    Proses ini akan mengubah nilai dan umur F/A menjadi 0 <br>kemudian menghapus SEMUA jurnal dan penyusutan yang pernah terjadi</b></font>
    <form action='' method='get' name='frm'>
    <input type='hidden' name='mod' value='fixed_asset'>
    <input type='hidden' name='cmd' value='cancel_fa'>
    <input type='hidden' name='step' value='2'>
    <input type='hidden' name='facode' value='$facode'><br>
    <input type='button' name='real' value='LANJUTKAN' onClick=\"if (confirm('Proses ini akan mengubah nilai dan umur F/A menjadi 0\\nkemudian menghapus semua jurnal dan penyusutan yang pernah terjadi\\nAnda Yakin ?')) {if (confirm('Proses ini tidak bisa di balik.\\n Lanjutkan ??')){frm.submit();}}\">

    </form>
        ");

    }
    elseif ($step == 2)
    {
      $sql = "SELECT --format_facode(gfaid,fatid,original_startdate) as facode,
              -- format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) as facode,
              gfacode_seq as facode,
              * FROM gl_fixed_asset a
              LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::integer = c.mpfaid, fixed_asset_type b
             WHERE a.fatid=b.fatid AND --format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) ='$facode'
              gfacode_seq ='$facode'";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('Data F/A tidak ditemukan');
      }

      $txt = "Fixed Asset yang di nolkan: $facode {$rs->fields['gfaname']} ({$rs->fields['gfacode']}) <br>";
      $sqls = array();
      //step 1: revaluate f/a
      $sqls[] = "UPDATE gl_fixed_asset SET original_amount=0, age_month=0 WHERE gfaid={$rs->fields['gfaid']}";
      //step 2: hapus jurnal
      //cari jumlah reg. penyusutan
      $sql = "SELECT * FROM gl_fixed_asset_reg WHERE gfaid={$rs->fields['gfaid']} ORDER BY regdate";
      $rs2 = $base->dbquery($sql);
      $jml_reg = $rs2->recordCount();
      //car jumlah yg sama di gl_trans
      $sql = "SELECT distinct on (DATE(a.trans_date))  DATE(a.trans_date) AS tgl,* FROM gl_trans a, gl_transdetail b
        WHERE a.gttid=14 AND a.gltid=b.gltid AND round(b.debet,2)=round({$rs2->fields['regamount']},2)
        AND b.coaid={$rs->fields['coaid_depreciation']} AND b.detailnote LIKE '%{$rs->fields['gfaname']}'";
      $rs3 = $base->dbquery($sql);
      $jml_gl = $rs3->recordCount();
      if ($jml_reg != $jml_gl)
      {
        die("<b>Tidak bisa dilakukan !.</b><br>Query jumlah register penyusutan F/A tidak sama dengan hasil jurnal.");
      }
      $txt .= "Jurnal yang dihapus:<br>";
      while (!$rs3->EOF)
      {
        $txt .= "GLTID: {$rs3->fields['gltid']} TGL: {$rs3->fields['tgl']} DESC: {$rs3->fields['detailnote']} <br>";
        $sqls[] = "SELECT reverse_journal_by_gltid({$rs3->fields['gltid']})";
        $rs3->moveNext();
      }

      //step 3: hapus penyusutan
      $sqls[] = "DELETE FROM gl_fixed_asset_reg WHERE gfaid={$rs->fields['gfaid']}";
      $txt .= "<br><b>PROSES SELESAI</b>";
      //print_r($sqls);
      $ret = $base->array_trans_execute($sqls);
      if ($ret == '')
        $tpl->Assign('ONE', $txt);
      else
        $tpl->Assign('ONE', $ret);
    }


    $this->tpl = $tpl;
  }/*}}}*/


#----------------------------- Migrasi DATA -------------------------------------------
  function sub_do_migrate($base)/*{{{*/
  {
    //$tpl = $base->_get_tpl("one_var.html");
    
    loadclass('Bs_CsvUtil');    
    $csv = new Bs_CsvUtil();

    
    $class = $this->get_var('gsid');
    
    $path  = $base->kcfg['basedir']."images/migrasi";

    //$files = $base->get_uploaded_files('file',array('csv'), $base64=false);
    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames
    //print('<pre>');
    //print_r($files);
    //print('</pre>');

    if((count($files) > 0) )
    {
      //$file     = $files[0]['tmp_name'];
      //$file_csv = $path.'/'.$file;
      $file_csv = $files[0]['tmp_name'];      
    }
    //$test = $csv->csvFileToArray($file_csv,',');      

    if ($fp = @fopen($file_csv, 'r'))
    {
      //$ok = @fread($fp, $files[0]['content']);      
      $test = array();        
      
      $field= array();      
      
      $ok = true;
      $base->db->begintrans();            
      
      $array_val   = array();
      $migrasi_coa = $base->dbGetOne("select setup_link from global_setup 
        where setup_group='accounting_coa_mapping' and setup_value='Migrasi Asset'");
      
      $base->db->begintrans();      
      $is_ok = false;
      $sep = ',';
      while ((!feof($fp)) && ($ok)) 
      {
        //$contents .= @fread($fp, 8192);
        $contents = @fgets($fp);
        
        if (feof($fp))
          break;
        if (!$is_ok)
        {
          $test = $csv->csvStringToArray($contents,$sep,'none',false,true,false);

          if ($test[0][1]!="gl_fixed_asset")
          {
            $sep = ';';
            $is_ok  = false;
          }
          else
            $is_ok = true;
        }        
        
        $test     = $csv->csvStringToArray($contents,$sep,'none',false,true,false);
        if ($test[0][1]!="gl_fixed_asset")
        {            
          $is_ok  = false;
          $errmsg = "Not a Valid CSV";          
        }
        else
        {
          $is_ok = true;
        }
        
        //print('<pre>');
        //print_r();
        //print('</pre>');

        if (!$is_ok) break;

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
              $data[$test[0][1]][$field[$test[0][1]][$i]] = str_replace("'","''",$test[0][$i+2]);
          }

          $insert = true;
          if ($test[0][1]=="fixed_asset_type")
          {
            $rs = $base->dbuery("select * from fixed_asset_type where fatname='{$test[0][3]}'");
            if (!$rs->EOF)
              $insert = false;
          }          
          
          if ($test[0][1]=="gl_fixed_asset")
          {
            // cek FAT (Fixed Asset Type)/*{{{*/
            $rs = $base->dbQuery("select * from fixed_asset_type where fatname='{$test[0][7]}'");
            if ($rs->EOF)
            {
              $rec_fat = array(
                'fatid'   => $base->dbGetOne("select NEXTVAL('fixed_asset_type_fatid_seq')"),                
                'fatname' => $test[0][7],
              );
              $sql = $base->db->getInsertSql($rs,$rec_fat);       
              $ok  = $base->dbQuery($sql);
              $data[$test[0][1]]['fatid'] = $rec_fat['fatid'];
            }
            else
            {
              $data[$test[0][1]]['fatid'] = $rs->fields['fatid'];
            }/*}}}*/

            
            // cek dccocde (Cost Center)/*{{{*/
            $rs = $base->dbQuery("select * from dept_cost_center where dcccode='{$test[0][9]}'");
            if ($rs->EOF)
            {
              // bila tidak kosong maka akan memasukkan Cost Center baru
              // bila kosong  akan menggunakan dccid dari cvs
              if ($test[0][9]!="")
              {
                $rec_fat = array(
                  'dccid'   => $base->dbGetOne("select NEXTVAL('dept_cost_center_dccid_seq')"),                
                  'dcccode' => $test[0][9],
                  'dccname' => "",
                  'create_id' => 1,
                  'modify_id' => 1,                  
                );
                $sql = $base->db->getInsertSql($rs,$rec_fat);       
                $ok  = $base->dbQuery($sql);
                $data[$test[0][1]]['dccid'] = $rec_fat['dccid'];
              }
            }
            else
            {
              $data[$test[0][1]]['dccid'] = $rs->fields['dccid'];
            }

            /*
            if (($data[$test[0][1]]['dccid'] < 0) || ($data[$test[0][1]]['dccid']==""))
            {
              $ok      = false;
              $errmsg .= "belum set Cost Center".$data[$test[0][1]]['gfaname'];
              break;
            }*/
            /*}}}*/            
          }
          
          // inserting /*{{{*/
          if ($ok)
          {                                                
            if ($test[0][1]=="gl_fixed_asset")
            {              
              $fatid = $data[$test[0][1]]['fatid'];
              $sql="select * from global_setup where setup_link=$fatid and setup_group='map_fa'";
              $rs = $base->dbQuery($sql);

              // Setup COA from global setup
              //$array_coa = array();
              while(!$rs->EOF)
              {
                if ($rs->fields['setup_name']=='coa fa')
                  $data[$test[0][1]]['coaid'] = $rs->fields['setup_value'];
                elseif ($rs->fields['setup_name']=='coa acc fa')
                {
                  if ($rs->fields['setup_value'] > 0)
                    $data[$test[0][1]]['coaid_accumulated']   = $rs->fields['setup_value'];
                  else
                    unset($data[$test[0][1]]['coaid_accumulated']);                  
                }
                elseif ($rs->fields['setup_name']=='coa beban fa')
                {
                  if ($rs->fields['setup_value'] > 0)
                    $data[$test[0][1]]['coaid_depreciation']  = $rs->fields['setup_value'];
                  else
                    unset($data[$test[0][1]]['coaid_depreciation']);
                }

                $rs->moveNext();
              }

              // ISI Asset hanya untuk Outstanding agustus
              $startdate = $base->dbGetOne("select date('".$data[$test[0][1]]['startdate']."')");
              //mktime(0,0,0,$mon_depreOfMonth,$day_depreOfMonth,$year_depreOfMonth);              
              if (strtotime($startdate) > strtotime($this->migration_date_detail))
              {              
                $dccid = $data[$test[0][1]]['dccid'];              
                $array_val[$dccid][$fatid]['value'] += $data[$test[0][1]]['original_amount'];
              }
            }

            //print('<pre>');
            //print_r($data[$test[0][1]]);
            //print('</pre>');

            $sql = "select * from {$test[0][1]} where 1=2";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getinsertsql($rs,$data[$test[0][1]]);
            
            $ok  = $base->dbquery($sql);
          }/*}}}*/
        }
      }      
      fclose($fp);                         
    }
    else 
    {
      $ok = false;
      $errmsg = 'Failed while saving file.';      
    }

    // Inserting GL/*{{{*/    
    if ((count($array_val)>0)&&($ok))
    {
      $sqli = array();      
      foreach ($array_val as $dccid => $fat_val)
      {
        foreach ($fat_val as $fatid => $val)
        {
          // Setup COA from global setup                    
          $sql="select setup_value from global_setup 
            where setup_link={$fatid} and setup_group='map_fa' and setup_name='coa fa'";
          $coa_fa = $base->dbGetOne($sql);                  
          $coa_fa = ($coa_fa)?$coa_fa:0;

          if ($coa_fa>0)
          {
            // GL TRANS
            $fatname    = $base->dbGetOne("select fatname from fixed_asset_type where fatid=$fatid");
            $dccname    = $base->dbGetOne("select dccname from dept_cost_center where dccid=$dccid");

            $gltrans = array(
              'gltid'       => $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')"),
              'gttid'       => 10,
              //'dccid'       => $rs->fields['dccid'],      
              'trans_date'  => '2007-08-28',
              'description' => 'Migrasi Fixed Asset '.$fatname.", untuk ".$dccname,
              'create_id'   => $_SESSION['userdata']->pid,
              'modify_id'   => $_SESSION['userdata']->pid,
            );
            $rsins  = $base->dbQuery("select * from gl_trans where 1=2");
            $sqli[] = $base->db->getInsertSql($rsins,$gltrans);       
            
            //masukkan ke GL trans  
            $sqla       = "select * from gl_transdetail where 1=2";
            $rst        = $base->dbQuery($sqla);
            $create_id  = $_SESSION['userdata']->pid;
            
            // debet
            $data=array(
              'gltid'       => $gltrans['gltid'],
              'coaid'       => $coa_fa,
              'dccid'       => $dccid,
              'debet'       => $val['value'],
              'credit'      => 0,
              'detailnote'  => "Migrasi FA ".$fatname,
              'modify_id'   => $create_id,
              'create_id'   => $create_id
            );
            $sqli[] = $base->db->getInsertSQL($rst,$data);
            
            // credit
            $data=array(
              'gltid'       => $gltrans['gltid'],
              'coaid'       => $migrasi_coa,
              'dccid'       => $dccid,              
              'debet'       => 0,
              'credit'      => $val['value'],
              'detailnote'  => "Migrasi FA ".$fatname,
              'modify_id'   => $create_id,
              'create_id'   => $create_id
            );
            $sqli[] = $base->db->getInsertSQL($rst,$data);
          }
          else
          {            
            $ok = false;
            $errmsg .= "ADA COA FA yang belum di set di global setup";            
            break;
          }
        }
      }

      if ($ok)      
      {
        foreach ($sqli as $sql)
        {
          $ok  = $base->dbQuery($sql);
          if (!$ok)              
          {
            $errmsg .= "ERROR";                
            break;
          }
        }
      }
    }
    /*}}}*/

    if(!$ok) 
    {
      $base->db->rollbacktrans();
      $this->tpl = $base->getMessagePage('Error DB:'.$errmsg.'<br>'.$base->kcfg['backh']);
    
    }
    else 
    {      
      $base->db->committrans();
      $this->tpl = $base->getMessagePage('Update OK. Please wait ...
        <script language="javascript">location.replace(\'?mod=migrasi&cmd=migrasi_add&__submenu=4&'.MYSID.'\');</script>\')');
    }
    /*        
    $echo  .= "Class Name :".$class;     
    $echo  .= "<br> File Name :".$path.'/'.$file; 
    
    loadclass('modules.'.$class);
    $app = new $class($base,'migrasi_data');
     
    $tpl -> assign(array(
      'ONE' => $echo,
      ));
    */
    //$this->tpl = $tpl;
  }/*}}}*/
  
  
//update dikdik 04/01/12
  function sub_fa_category_list($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('fa_category_list.html');
    
    $tpl->defineDynamicBlock('row');
    
    $tpl->assign(array(
          'TITLE' => $base->getLang('Kategori Aktiva Tetap'),
          'VKAT'  => $this->get_var('kategori')
    ));
    
    if($this->get_var('kategori')!='') $addSQL = " AND lower(kel_brg) LIKE lower('%".$this->get_var('kategori')."%')";
    
    $sql = "SELECT a.facid, a.kel_brg,a.taksir_umur_tahun, a.taksir_umur_bulan, b.coacode||'-'||b.coaname as coaid_fa,
                   c.coacode||'-'||c.coaname as coaid_accumulated, d.coacode||'-'||d.coaname as coaid_depreciation,
                   e.dcccode||'-'||e.dccname AS dccid, f.fatname AS fatid,
                   CASE WHEN a.is_monthly='t' THEN 'Bulan' ELSE 'Tahun' END AS periode_type
            FROM fixed_asset_category a 
            INNER JOIN gl_coa b ON(b.coaid=a.coaid_fa AND b.is_valid ='t' AND b.allow_post='t' AND b.coatid=1)
            INNER JOIN gl_coa c ON(c.coaid=a.coaid_accumulated AND c.is_valid ='t' AND c.allow_post='t' AND c.coatid=1)
            INNER JOIN gl_coa d ON(d.coaid=a.coaid_depreciation AND d.is_valid ='t' AND d.allow_post='t' AND d.coatid=5)
            INNER JOIN dept_cost_center e ON(a.dccid=e.dccid)
            INNER JOIN fixed_asset_type f ON(a.fatid=f.fatid)
            WHERE 1=1 {$addSQL}
      ORDER BY a.kel_brg";
    
    $rs = $base->dbQuery($sql);
    
    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
        'FACID'   => $rs->fields['facid'],
              'VKATEGORI' => $rs->fields['kel_brg'],
              'VCOA_FA'   => $rs->fields['coaid_fa'],
              'VCOA_DEPRESIASI' => $rs->fields['coaid_accumulated'],
              'VCOA_BEBAN'      => $rs->fields['coaid_depreciation'],
              'VCOST_CENTER'    => $rs->fields['dccid'],
              'VTYPE'           => $rs->fields['fatid'],
              'VPERIODE'        => $rs->fields['periode_type'],
              'VBULAN'          => $rs->fields['taksir_umur_bulan'],
              'VTAHUN'          => $rs->fields['taksir_umur_tahun'],
        'MYSID'     => MYSID,
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $this->tpl = $tpl;
    
  }/*}}}*/
  
  function sub_fa_category_add($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('fa_category_save.html');
      
      $kel_brg = $this->get_var('kel_brg');
            
      $facid = $this->get_var('facid');
    
    if($facid!='')
    {
        $rs_kel = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE facid='$facid'");
      $kel_brg = $rs_kel->fields['kel_brg'];
    }
    else
          $rs_kel = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='$kel_brg'");
      
      if($rs_kel->EOF)
          $tpl->assign('VMODE','insert');
      else
          $tpl->assign('VMODE','update');
          
      if($facid!='')
        $kel_brg = '<input type="text" name="kel_brg" id="kel_brg" value="'.$kel_brg.'" readonly="readonly" style="width:50%" >';
    else
    {
      $sql    = "SELECT kel_brg, kel_brg FROM mst_kel_brg WHERE is_fixed_asset='t' ORDER BY kel_brg";
      $rs     = $base->dbquery($sql);
      $kel_brg= $rs->getMenu2('kel_brg',$kel_brg,true,false,0,'id="kel_brg" onchange="document.getElementById(\'frm_input\').submit();" readonly ');
    }
    
      $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
                 where is_valid ='t' and allow_post='t' and coatid=1";
      $rs     = $base->dbquery($sql);
      $coaid  = $rs->getMenu2('coaid',$rs_kel->fields['coaid_fa'],true,false,0,"class='box' id='coaid'");
         
      $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
                 where is_valid ='t' and allow_post='t' and coatid=1 and default_account='B_ASSET_ACCT'";
      $rs     = $base->dbquery($sql);
      $coaid_cashbank = $rs->getMenu2('coaid_cashbank',$rs_kel->fields['kel_brg'],true,false,0,"class='box' id='coaid_cashbank'");
        
      $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
                 where is_valid ='t' and allow_post='t' and coatid=1";
      $rs     = $base->dbquery($sql);
      $coaid_accumulated = $rs->getMenu2('coaid_accumulated',$rs_kel->fields['coaid_accumulated'],true,false,0,"class='box' id='coaid_accumulated'");
        
      $sql    = "SELECT coacode||'-'||coaname as coaconame, coaid FROM gl_coa 
                 where is_valid ='t' and allow_post='t' and coatid=5";
      $rs     = $base->dbquery($sql);
      $coaid_depreciation = $rs->getMenu2('coaid_depreciation',$rs_kel->fields['coaid_depreciation'],true,false,0,"class='box' id='coaid_depreciation'");
        
      $sql    = " SELECT fatname,fatid FROM fixed_asset_type;";
      $rs     = $base->dbquery($sql);
      $fatid  = $rs->getMenu2('fatid',$rs_kel->fields['fatid'],true,false,0,"class='box' id='fatid'");
        
      $sql    = " SELECT dcccode||'-'||dccname,dccid FROM dept_cost_center";
      $rs     = $base->dbquery($sql);
      $dccid  = $rs->getMenu2('dccid',$rs_kel->fields['dccid'],true,false,0,"class='box' id='dccid'");
      
      if($rs_kel->fields['periode']=='f')
      {
        $tpl->assign('S2','checked="checked"');
        $tpl->assign('S1','');
      }
      else
      {
        $tpl->assign('S1','checked="checked"');
        $tpl->assign('S2','');
      }
      
      $tpl->assign(array(
            'TITLE'          => $base->getLang('Setup Kategori Fixxed Asset'),
            'Category'       => $base->getLang('Category'),
            'CB_KAT'         => $kel_brg,
            'CB_COAID_FA'    => $coaid,
            'CB_DEPRESIASI'  => $coaid_accumulated,
            'CB_BEBAN'       => $coaid_depreciation,
            'CB_COST_CENTER' => $dccid,
            'CB_TIPE_ASSET'  => $fatid,
            'VUMUR_TAHUN'    => ($rs_kel->fields['taksir_umur_tahun']=='')?'0':$rs_kel->fields['taksir_umur_tahun'],
            'VUMUR_BULAN'    => ($rs_kel->fields['taksir_umur_bulan']=='')?'0':$rs_kel->fields['taksir_umur_bulan'],
            'IS_NOT_PENYUSUTAN_T'=> $rs_kel->fields['is_not_penyusutan'] != 't' ? 'checked' : '',
            'IS_NOT_PENYUSUTAN_F'=> $rs_kel->fields['is_not_penyusutan'] == 't' ? 'checked' : '',
      ));
      
      $this->tpl = $tpl;  
  }/*}}}*/ 
  
  function sub_act_category_fixed_asset($base)/*{{{*/
  {
    $kel_brg            = $this->get_var('kel_brg');
    $coaid              = $this->get_var('coaid');
    $coaid_accumulated  = $this->get_var('coaid_accumulated');
    $coaid_depreciation = $this->get_var('coaid_depreciation');
    $dccid              = $this->get_var('dccid');
    $fatid              = $this->get_var('fatid');
    $periode            = $this->get_var('periode');
    $umur_tahun         = $this->get_var('umur_tahun');
    $umur_bulan         = $this->get_var('umur_bulan');
    $mode               = $this->get_var('mode');
    $is_not_penyusutan= $this->get_var('is_not_penyusutan', 'f');
    
    if($mode=='insert')
    {
        $sql = "INSERT INTO fixed_asset_category (kel_brg, is_monthly, coaid_fa, coaid_accumulated,coaid_depreciation,fatid,dccid,taksir_umur_tahun,taksir_umur_bulan, is_not_penyusutan) 
                VALUES('{$kel_brg}','$periode',$coaid,$coaid_accumulated,$coaid_depreciation,$fatid,$dccid,$umur_tahun,$umur_bulan, '$is_not_penyusutan')";
        $ok = $base->dbQuery($sql);
    }
    else
    {
        $sql ="UPDATE fixed_asset_category SET is_monthly='$periode', coaid_fa=$coaid,coaid_accumulated=$coaid_accumulated,
                      coaid_depreciation=$coaid_depreciation,fatid=$fatid,dccid=$dccid, taksir_umur_tahun=$umur_tahun, taksir_umur_bulan=$umur_bulan, is_not_penyusutan = '$is_not_penyusutan'
               WHERE kel_brg='$kel_brg'";
        $ok = $base->dbQuery($sql);
    }
   
    if($ok)
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data berhasil !');
                        location.replace('?mod=fixed_asset&cmd=fa_category_list'); 
                </script>";
    }
    else
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data GAGAL !');
                        location.replace('?mod=fixed_asset&cmd=fa_category_list'); 
                </script>";
    }
  }/*}}}*/


//end update dikdik 04/01/12


  function sub_edit_kode_manual_fa ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('edit_kode_manual_fa.html');

    $gfaid = $this->get_var('gfaid', 0);
    $act = $this->get_var('act');
    $userid = $_SESSION['userdata']->pid;

    if ($gfaid == 0)
      die('<script language="javascript">alert("Data Tidak Ada !"); window.close();</script>');

    if ($act) {
      $base->db->BeginTrans();

      $gfacode_old = $base->dbGetOne("SELECT gfacode FROM gl_fixed_asset WHERE gfaid = ".$gfaid);
      $gfacode = $this->get_var('gfacode');
      $notes = $this->get_var('notes');

      $sqli[] = "INSERT INTO history_edit_kode_manual_fa (gfaid, gfacode_old, gfacode, notes, create_id, modify_id)
                VALUES ($gfaid, '$gfacode_old', '$gfacode', '$notes', $userid, $userid)";

      if ($gfacode <> $gfacode_old)
        $sqli[] = "UPDATE gl_fixed_asset SET gfacode = '$gfacode', modify_id = $userid, modify_time = NOW() WHERE gfaid = ".$gfaid;

      $ret = $base->array_trans_execute($sqli);

      if ($base->db->debug) {
          $base->db->RollBackTrans();
          die('DEBUG SYSTEM');
      }

      if ($ret == '') {
        $base->db->CommitTrans();
        die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
      } else {
        $base->db->RollBackTrans();
        die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
      }
    }

    $sql = "SELECT a.gfaid,-- format_facode(a.gfaid, a.fatid, a.original_startdate) AS facode, 
              -- format_facode(c.kode_perusahaan,a.fatid,split_part(a.location,'-',1),split_part(a.location,'-',2),TO_CHAR(startdate,'MM'),TO_CHAR(startdate,'YY')) as facode,
              gfacode_seq as facode, a.gfacode
            FROM gl_fixed_asset a
            LEFT JOIN mst_perusahaan_fixed_asset c ON a.kode_supp_asset::integer = c.mpfaid, fixed_asset_type b
            WHERE a.fatid=b.fatid AND a.gfaid = ".$gfaid;
    $rs = $base->dbQuery($sql);

    if (!$rs->EOF) {
      $kode_fa = $rs->fields['facode'];
      $kode_manual_fa = $rs->fields['gfacode'];
    }

    $tpl->assign(array(
      'TITLE'         => $base->getLang('Edit Kode Manual'),
      'VGFAID'        => $gfaid,
      'VKOD'          => $kode_fa,
      'VKOD_MAN_OLD'  => $kode_manual_fa,
      'VKOD_MAN_NEW'  => $kode_manual_fa,
      'SID'           => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_get_facode ($base) /*{{{*/
  {
//   if($this->S['userdata']->pid==1)$base->db->debug=true;
    $startdate = $this->get_var('startdate');
    $mpfaid = $this->get_var('kode_perusahaan');
    $lokasi_gedung = $this->get_var('lokasi_gedung');
    $lokasi_lantai = $this->get_var('lokasi_lantai');
    $fatid = $this->get_var('fatid');
		$fascid = $this->get_var('fascid');

    /*$sql = "SELECT format_facode( $fatid, '$lokasi_gedung', '$lokasi_lantai', '$startdate') AS code
            FROM mst_perusahaan_fixed_asset a
            WHERE a.mpfaid = ".$mpfaid;
	*/
    $sql = "SELECT format_facode(a.kode_perusahaan, $fatid, '$startdate',$fascid) AS code
            FROM mst_perusahaan_fixed_asset a
            WHERE a.mpfaid = ".$mpfaid;
    $get_code = $base->dbGetOne($sql);

    die($get_code);
  } /*}}}*/

  function sub_get_combo_coa ($base) /*{{{*/
    {
        $fatid = $this->get_var('fatid');
        if($fatid){
            $coaid = $base->dbGetOne("SELECT coaid_fa from fixed_asset_category where fatid=".$fatid);
        }
        else{
            $coaid = $this->get_var('coaid');
        }

        $addSQL = "";
        // if ($did)
        //     $addSQL = "WHERE pid IN (SELECT b.pid FROM doctor_dept a, emp b WHERE b.empid = a.empid AND a.did = $did)";

        $sql = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
                where is_valid ='t' and allow_post='t' and coatid=1 and a.coaid = b.coaid_fa";
        $rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
            $combo = $rs->getMenu2('coaid', $coaid, false, false, 0, 'class="textbox"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_get_combo_coa_beban ($base) /*{{{*/
    {
        $fatid = $this->get_var('fatid');
        if($fatid){
            $coaid_depreciation = $base->dbGetOne("SELECT coaid_depreciation from fixed_asset_category where fatid=".$fatid);
        }
        else{
            $coaid_depreciation = $this->get_var('coaid_depreciation');
        }

        $addSQL = "";

        $sql = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
		where is_valid ='t' and allow_post='t' and coatid=5 and a.coaid = b.coaid_depreciation
		UNION ALL
        	SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a
        	WHERE coatid = 5 AND coaid IN (6130)";
        $rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
            $combo = $rs->getMenu2('coaid_depreciation', $coaid_depreciation, false, false, 0, 'class="textbox"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_get_combo_coa_accumulated ($base) /*{{{*/
    {
        $fatid = $this->get_var('fatid');
        if($fatid){
            $coaid_accumulated = $base->dbGetOne("SELECT coaid_accumulated from fixed_asset_category where fatid=".$fatid);
        }
        else{
            $coaid_accumulated = $this->get_var('coaid_accumulated');
        }

        $addSQL = "";

        $sql = "SELECT a.coacode||'-'||a.coaname as coaconame, a.coaid FROM gl_coa a ,fixed_asset_category b
                where is_valid ='t' and allow_post='t' and coatid=1 and a.coaid = b.coaid_accumulated";
        $rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
            $combo = $rs->getMenu2('coaid_accumulated', $coaid_accumulated, false, false, 0, 'class="textbox"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

		function sub_get_combo_sub_category ($base) /*{{{*/
    {
        $fatid = $this->get_var('fatid');
        $addSQL = "";

        // PF-227526-TC92758-Rename_Subkategori_Asset[AI] START
        $sql = "SELECT fascname, fascid FROM fixed_asset_sub_category WHERE fatid = $fatid AND is_active = 't' UNION ALL SELECT ' ' as header_name ,-1 as fascid";
        // PF-227526-TC92758-Rename_Subkategori_Asset[AI] END
        $rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
            $combo = $rs->getMenu2('tipe_fixed_asset', $fascid, false, false, 0, 'class="textbox" id="tipe_fixed_asset"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_get_taksiran_umur ($base) /*{{{*/
    {
        $fatid = $this->get_var('fatid');
        if($fatid){
            $taksiran_umur = $base->dbquery("SELECT taksir_umur_tahun,taksir_umur_bulan from fixed_asset_category where fatid=".$fatid);
        }
        $data = $taksiran_umur->fields['taksir_umur_tahun'].'-'.$taksiran_umur->fields['taksir_umur_bulan'];
        die($data);
    } /*}}}*/

    function sub_fa_settings($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('fa_settings.html');

    $tpl->defineDynamicBlock('row');

    $tpl->assign(array(
          'TITLE' => $base->getLang('Master Gedung'),
          'VNAMA_GEDUNG'  => $this->get_var('nama_gedung')
    ));

    if($this->get_var('nama_gedung')!='') $addSQL = "WHERE lower(nama_gedung) LIKE lower('%".$this->get_var('nama_gedung')."%')";

    $sql = "SELECT * FROM gedung_fixed_asset {$addSQL} order by id_gedung asc";

    $rs = $base->dbQuery($sql);

    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    $no =1;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
        'GDFID'   => $rs->fields['gdfid'],
        'VNO' => $no++,
        'NAMA_GEDUNG' => $rs->fields['nama_gedung'],
        'MYSID'     => MYSID,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_fa_settings_add($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('fa_settings_save.html');

      $gdfid = $this->get_var('gdfid');

    if($gdfid!='')
    {
        $rs_gedung = $base->dbQuery("SELECT * FROM gedung_fixed_asset WHERE gdfid='$gdfid'");
        $nama_gedung = $rs_gedung->fields['nama_gedung'];
        $tpl->assign('VMODE','update');
        $tpl->assign('VNAMA_GEDUNG',$nama_gedung);
    }
    else{
        $tpl->assign('VMODE','insert');
        $tpl->assign('VNAMA_GEDUNG','');
    }

      $tpl->assign(array(
            'TITLE'          => $base->getLang('Tambah Gedung'),
            'gdfid'          => $gdfid,
      ));

      $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_settings_fixed_asset($base)/*{{{*/
  {
    $nama_gedung        = $this->get_var('nama_gedung');
    $gdfid              = $this->get_var('gdfid');
    $mode               = $this->get_var('mode');

    if($mode=='insert')
    {
        $id_gedung = $base->dbGetOne("SELECT max(id_gedung) FROM gedung_fixed_asset") + 10;
        $sql = "INSERT INTO gedung_fixed_asset (id_gedung, nama_gedung)VALUES('$id_gedung','$nama_gedung')";
        $ok = $base->dbQuery($sql);
    }
    else
    {
        $sql ="UPDATE gedung_fixed_asset SET nama_gedung='$nama_gedung' WHERE gdfid='$gdfid'";
        $ok = $base->dbQuery($sql);
    }

    if($ok)
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data berhasil !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings');
                </script>";
    }
    else
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data GAGAL !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings');
                </script>";
    }
  }/*}}}*/

  function sub_fa_settings_lokasi($base) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('fa_settings_lokasi.html');

   // $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock(array('row','search'));

    $xls = $this->get_var('xls');
    if ($xls == 'yes')
    {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=lokasi.xls');
        $tpl->assign('search','');
    }

    $tpl->assign(array(
          'TITLE' => $base->getLang('Master lokasi'),
          'VLANTAI'  => $this->get_var('nama_lokasi')
    ));

    if($this->get_var('nama_lokasi')!='') $addSQL = "WHERE lower(a.nama_lokasi) LIKE lower('%".$this->get_var('nama_lokasi')."%')";

    $sql = "SELECT a.*, dcccode||'-'||dccname as dept_cost FROM lokasi_fixed_asset a
   	   LEFT JOIN dept_cost_center b ON a.dccid = b.dccid 
   	    {$addSQL} order by a.id_lokasi asc";

    $rs = $base->dbQuery($sql);

    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    $no =1;
    while(!$rs->EOF)
    {

        $tpl->assignDynamic('row',array(
        'LFID'   => $rs->fields['lfaid'],
        'VNO' => $no++,
        'NAMA_LANTAI' => $rs->fields['nama_lokasi'],
        'MYSID'     => MYSID,
        'COST_CENTER' => $rs->fields['dept_cost'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_fa_settings_lokasi_add($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('fa_settings_lokasi_save.html');

    $lfaid = $this->get_var('lfaid');

    if($lfaid!='')
    {
        $rs_lokasi = $base->dbQuery("SELECT * FROM lokasi_fixed_asset WHERE lfaid='$lfaid'");
        $id_lokasi = $rs_lokasi->fields['id_lokasi'];
        $nama_lokasi = $rs_lokasi->fields['nama_lokasi'];
        $dccid = $rs_lokasi->fields['dccid'];
        $tpl->assign('VMODE','update');
        $tpl->assign('VNAMA_LANTAI',$nama_lokasi);

				$is_used = $base->dbGetOne("SELECT TRUE FROM gl_fixed_asset gfa WHERE split_part(location, '-', 3) = '{$id_lokasi}' LIMIT 1");
				$is_used = $is_used == 't' ? 'disabled' : '';
		}
    else{
        $tpl->assign('VMODE','insert');
        $tpl->assign('VNAMA_LANTAI','');
    }

    $sql    = " SELECT dcccode||'-'||dccname,dccid FROM dept_cost_center ORDER BY dccname";
    $rs     = $base->dbquery($sql);
    $dccid  = $rs->getMenu2('dccid',$dccid,false,false,0,"class='textbox' id='dccid' {$is_used}");

		$tpl->assign(array(
			'TITLE'          => $base->getLang('Tambah Lokasi'),
			'lfaid'          => $lfaid,
			'dccid'          => $dccid,
		));

		$this->tpl = $tpl;
  }/*}}}*/

  function sub_act_lokasi_fixed_asset($base)/*{{{*/
  {
   //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	 $nama_lokasi        = $this->get_var('nama_lokasi');
    $lfaid              = $this->get_var('lfaid');
    $mode               = $this->get_var('mode');
    $dccid              = $this->get_var('dccid');

    if($mode=='insert')
    {
        $id_gedung = $base->dbGetOne("SELECT max(id_lokasi::INTEGER) FROM lokasi_fixed_asset") + 10;
        $sql = "INSERT INTO lokasi_fixed_asset (id_lokasi, nama_lokasi, dccid)VALUES('$id_gedung','$nama_lokasi', $dccid)";
        $ok = $base->dbQuery($sql);
    }
    else
    {
				$add_dccid = (!empty($dccid)) ? ", dccid={$dccid}" : "";
        $sql ="UPDATE lokasi_fixed_asset SET nama_lokasi='$nama_lokasi' {$add_dccid} WHERE lfaid='$lfaid'";
        $ok = $base->dbQuery($sql);
    }

    if($ok)
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data berhasil !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_lokasi');
                </script>";
    }
    else
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data GAGAL !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_lokasi');
                </script>";
    }
  }/*}}}*/


  function sub_fa_settings_lantai($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('fa_settings_lantai.html');

    $tpl->defineDynamicBlock('row');

    $tpl->assign(array(
          'TITLE' => $base->getLang('Master lantai'),
          'VLANTAI'  => $this->get_var('nama_lantai')
    ));

    if($this->get_var('nama_lantai')!='') $addSQL = "WHERE lower(nama_lantai) LIKE lower('%".$this->get_var('nama_lantai')."%')";

    $sql = "SELECT * FROM lantai_fixed_asset {$addSQL} order by id_lantai asc";

    $rs = $base->dbQuery($sql);

    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    $no =1;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
        'LFID'   => $rs->fields['lfaid'],
        'VNO' => $no++,
        'NAMA_LANTAI' => $rs->fields['nama_lantai'],
        'MYSID'     => MYSID,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_fa_settings_lantai_add($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('fa_settings_lantai_save.html');

      $lfaid = $this->get_var('lfaid');

    if($lfaid!='')
    {
        $rs_lantai = $base->dbQuery("SELECT * FROM lantai_fixed_asset WHERE lfaid='$lfaid'");
        $nama_lantai = $rs_lantai->fields['nama_lantai'];
        $tpl->assign('VMODE','update');
        $tpl->assign('VNAMA_LANTAI',$nama_lantai);
    }
    else{
        $tpl->assign('VMODE','insert');
        $tpl->assign('VNAMA_LANTAI','');
    }

      $tpl->assign(array(
            'TITLE'          => $base->getLang('Tambah Lantai'),
            'lfaid'          => $lfaid,
      ));

      $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_lantai_fixed_asset($base)/*{{{*/
  {
    $nama_lantai        = $this->get_var('nama_lantai');
    $lfaid              = $this->get_var('lfaid');
    $mode               = $this->get_var('mode');

    if($mode=='insert')
    {
        $id_gedung = $base->dbGetOne("SELECT MAX(id_lantai::integer) FROM lantai_fixed_asset") + 10;
        $sql = "INSERT INTO lantai_fixed_asset (id_lantai, nama_lantai)VALUES('$id_gedung','$nama_lantai')";
        $ok = $base->dbQuery($sql);
    }
    else
    {
        $sql ="UPDATE lantai_fixed_asset SET nama_lantai='$nama_lantai' WHERE lfaid='$lfaid'";
        $ok = $base->dbQuery($sql);
    }

    if($ok)
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data berhasil !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_lantai');
                </script>";
    }
    else
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data GAGAL !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_lantai');
                </script>";
    }
  }/*}}}*/

  function sub_fa_settings_perusahaan($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('fa_settings_perusahaan.html');

    $tpl->defineDynamicBlock('row');

    $tpl->assign(array(
          'TITLE' => $base->getLang('Master Rumah Sakit'),
          'VPERUSAHAAN'  => $this->get_var('nama_perusahaan')
    ));

    if($this->get_var('nama_perusahaan')!='') $addSQL = "WHERE lower(nama_perusahaan) LIKE lower('%".$this->get_var('nama_perusahaan')."%')";

    $sql = "SELECT * FROM mst_perusahaan_fixed_asset {$addSQL} order by nama_perusahaan asc";

    $rs = $base->dbQuery($sql);

    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    $no =1;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
        'MPFAID'   => $rs->fields['mpfaid'],
        'VNO' => $no++,
        'NAMA_PERUSAHAAN' => $rs->fields['nama_perusahaan'],
        'MYSID'     => MYSID,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_fa_settings_perusahaan_add($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('fa_settings_perusahaan_save.html');

      $mpfaid = $this->get_var('mpfaid');

    if($mpfaid!='')
    {
        $rs_perusahaan = $base->dbQuery("SELECT * FROM mst_perusahaan_fixed_asset WHERE mpfaid='$mpfaid'");
        $nama_perusahaan = $rs_perusahaan->fields['nama_perusahaan'];
        $tpl->assign('VMODE','update');
        $tpl->assign('VNAMA_PERUSAHAAN',$nama_perusahaan);
    }
    else{
        $tpl->assign('VMODE','insert');
        $tpl->assign('VNAMA_PERUSAHAAN','');
    }

      $tpl->assign(array(
            'TITLE'          => $base->getLang('Tambah Perusahaan'),
            'mpfaid'          => $mpfaid,
      ));

      $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_perusahaan_fixed_asset($base)/*{{{*/
  {
    $nama_perusahaan        = $this->get_var('nama_perusahaan');
    $mpfaid              = $this->get_var('mpfaid');
    $mode               = $this->get_var('mode');

    if($mode=='insert')
    {
        $kode_perusahaan = $base->dbGetOne("SELECT max(kode_perusahaan) FROM mst_perusahaan_fixed_asset GROUP by mpfaid ORDER BY mpfaid DESC") + 1;
        $sql = "INSERT INTO mst_perusahaan_fixed_asset (kode_perusahaan, nama_perusahaan)VALUES('$kode_perusahaan','$nama_perusahaan')";
        $ok = $base->dbQuery($sql);
    }
    else
    {
        $sql ="UPDATE mst_perusahaan_fixed_asset SET nama_perusahaan='$nama_perusahaan' WHERE mpfaid='$mpfaid'";
        $ok = $base->dbQuery($sql);
    }

    if($ok)
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data berhasil !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_perusahaan');
                </script>";
    }
    else
    {
        echo "<script language='javascript'>
                        window.alert('Proses simpan data GAGAL !');
                        location.replace('?mod=fixed_asset&cmd=fa_settings_perusahaan');
                </script>";
    }
  }/*}}}*/

  function sub_cek_kode($base){
    $kode = $this->get_var('kode');
    $seq = $this->get_var('seq');
    $gfaid = $this->get_var('gfaid');
    if ($seq) {
      $cek = $base->dbGetOne("SELECT COUNT(gfaid) FROM gl_fixed_asset WHERE  gfacode_seq = '".trim($kode)."' AND gfaid <> {$gfaid}");
    }else{
      $cek = $base->dbGetOne("SELECT COUNT(gfaid) FROM gl_fixed_asset WHERE  gfacode = '".trim($kode)."' AND gfaid <> {$gfaid}");
    }
    if ($cek>0) {
      $data = 't';
    }else{
      $data = 'f';
    }
    die(json_encode($data));
  }

  // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] START
  // sumber data Select2 Relasi Asset: semua asset yang punya kode, selain asset yang sedang diisi (per halaman, scroll untuk lanjut)
  public function sub_search_relasi_aset($base)
  {
    $q     = trim($this->get_var('q', '', 'txt'));
    $gfaid = (int)$this->get_var('gfaid', 0, 'int');
    $kode  = trim($this->get_var('kode', '', 'txt'));
    $page  = max(1, (int)$this->get_var('page', 1, 'int'));
    $per_page = 50;
    $offset   = ($page - 1) * $per_page;

    $where = "WHERE COALESCE(gfacode_seq,'') <> '' AND gfaid <> $gfaid";
    if ($kode != '') $where .= " AND gfacode_seq <> '$kode'";
    if ($q != '') $where .= " AND (gfacode_seq ILIKE '%$q%' OR gfaname ILIKE '%$q%')";

    // ambil 1 baris lebih untuk tahu masih ada halaman berikutnya
    $rs = $base->dbquery("SELECT gfacode_seq, gfaname FROM gl_fixed_asset $where
      ORDER BY gfacode_seq LIMIT ".($per_page + 1)." OFFSET $offset");

    $results = array();
    while ($rs && !$rs->EOF && count($results) < $per_page)
    {
      $results[] = array(
        'id'   => $rs->fields['gfacode_seq'],
        'text' => $rs->fields['gfacode_seq'].' - '.$rs->fields['gfaname'],
      );
      $rs->moveNext();
    }
    $ada_halaman_berikut = ($rs && !$rs->EOF);

    header('Content-Type: application/json');
    exit(json_encode(array(
      'results'    => $results,
      'pagination' => array('more' => $ada_halaman_berikut),
    )));
  }
  // FT-254060-TC112564-Penyesuaian_Daftar_Aktiva_-_Asset[AI] END
}
// vim: sw = 2 ts = 2 foldmethod = marker cindent
