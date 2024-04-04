<?php
/**
 * @author      : Rio <rio@terakorp.com>
 * @author      : dadan <developer7@gmail.com>
 * @author      : icep <icep@terakorp.com>
 * Class Name   : upload_img_rad
 * Created Date : Thursday Jun 15:34 2012
 * Description  : Class untuk mebangun module upload image data radiologi, memfasilitasi dokumen hardcopy yang akan di attach kedalam aplikasi.
*/
loadClass('dateparse');

class rad_report extends radiologi
{
	var $tpl = "";
	var $modname = "rad_report";
	var $mst_dir = "radiologi/rad_report/";

  function upload_img_rad(&$base,$submenu="")/*{{{*/
  {
        if (!defined("BASE_LOADED")) die("radiologi.rad_report : base class not loaded");
          //run parent's constructor
          $this->Modules();

        if (method_exists($this,"sub_$submenu")){
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else htmldie("radiologi.rad_report: no submenu '$submenu' function");
        return $this;
  }/*}}}*/  

  /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else return $this->sub_detail_pemeriksaan($base);
    }/*}}}*/

	function sub_detail_pemeriksaan($base)/*{{{*/
	{
    $tpl = $base->_get_tpl('report_radiologi_detail_pemeriksaan.html');
    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
        
    if ($is_excel == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_radiologi_detail_pemeriksaan.xls');
      $tpl = $base->_get_tpl('report_radiologi_detail_pemeriksaan_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print=='yes')
      $tpl = $base->_get_tpl('report_radiologi_detail_pemeriksaan_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $rmonth = $this->get_var('rmonth', date('m'));
    $ryear = $this->get_var('ryear', date('Y'));
    $bpjsid = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $inhealthid = 7315; // sementawis upami teu acan aya id nu di master keun

    $sql = "SELECT b.rgrid, b.rad_group_name, a.jenis_periksa,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  c.ifirm_id = 0 THEN 1 ELSE 0 END) as rj_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  c.ifirm_id IN ($bpjsid)  THEN 1 ELSE 0 END) as rj_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  c.ifirm_id = ($inhealthid) THEN 1 ELSE 0 END) as rj_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 't' AND c.ifirm_id = 0 THEN 1 ELSE 0 END) as ri_reguler,
                  SUM (CASE WHEN c.is_inpatient = 't' AND c.ifirm_id IN ($bpjsid)  THEN 1 ELSE 0 END) as ri_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 't' AND c.ifirm_id = ($inhealthid) THEN 1 ELSE 0 END) as ri_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND c.ifirm_id = 0 THEN 1 ELSE 0 END) as igd_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND c.ifirm_id IN ($bpjsid)  THEN 1 ELSE 0 END) as igd_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND c.ifirm_id = ($inhealthid) THEN 1 ELSE 0 END) as igd_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND c.ifirm_id = 0 THEN 1 ELSE 0 END) as otc_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND c.ifirm_id IN ($bpjsid)  THEN 1 ELSE 0 END) as otc_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND c.ifirm_id = ($inhealthid) THEN 1 ELSE 0 END) as otc_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 27 AND c.pid <> 0 THEN 1 ELSE 0 END) as mcu 
            FROM radiologi_setup a
                JOIN radiologi_group b ON a.rgrid = b.rgrid
                LEFT JOIN (SELECT x.rsid, COALESCE(y.ifirm_id, 0) as ifirm_id, y.is_inpatient, y.current_dept_nr, y.pid FROM radiologi_order x, regpatient y 
                          WHERE x.regpid = y.regpid AND DATE_PART('MONTH', x.tgl_order)='{$rmonth}' AND DATE_PART('YEAR', x.tgl_order)='{$ryear}') c ON c.rsid = a.rsid
            WHERE 1=1 
            GROUP BY b.rgrid, b.rad_group_name, a.jenis_periksa
            ORDER BY b.rgrid, a.jenis_periksa";
    $rs = $base->dbQuery($sql);
    // echo "<pre>$sql</pre>";    
    $no = 1;
    while (!$rs->EOF) {

      if($rgrid != $rs->fields['rgrid']) {
        $rgrid = $rs->fields['rgrid'];
        $rad_group_name = '<tr><td align="center"><b>'.($no++).'</b></td><td colspan="22" class="ctitle"><b>'.$rs->fields['rad_group_name'].'</b></td></tr>';
      } else {
        $rad_group_name = '';
      }

      $stot_reguler = $rs->fields['rj_reguler']+$rs->fields['ri_reguler']+$rs->fields['igd_reguler']+$rs->fields['otc_reguler']+$rs->fields['mcu'];
      $stot_bpjs = $rs->fields['rj_bpjs']+$rs->fields['ri_bpjs']+$rs->fields['igd_bpjs']+$rs->fields['otc_bpjs'];
      $stot_inhealth = $rs->fields['rj_inhealth']+$rs->fields['ri_inhealth']+$rs->fields['igd_inhealth']+$rs->fields['otc_inhealth'];

      $stot_jml = $stot_reguler + $stot_bpjs + $stot_inhealth;

      $tpl->assignDynamic('row', array(
        'rad_group_name' => $rad_group_name,
        'jenis_periksa' => $rs->fields['jenis_periksa'],

        'rj_reguler' => $rs->fields['rj_reguler'],
        'rj_bpjs' => $rs->fields['rj_bpjs'],
        'rj_inhealth' => $rs->fields['rj_inhealth'],
        'rj_jml' => ($rs->fields['rj_reguler']+$rs->fields['rj_bpjs']+$rs->fields['rj_inhealth']),

        'ri_reguler' => $rs->fields['ri_reguler'],
        'ri_bpjs' => $rs->fields['ri_bpjs'],
        'ri_inhealth' => $rs->fields['ri_inhealth'],
        'ri_jml' => ($rs->fields['ri_reguler']+$rs->fields['ri_bpjs']+$rs->fields['ri_inhealth']),

        'igd_reguler' => $rs->fields['igd_reguler'],
        'igd_bpjs' => $rs->fields['igd_bpjs'],
        'igd_inhealth' => $rs->fields['igd_inhealth'],
        'igd_jml' => ($rs->fields['igd_reguler']+$rs->fields['igd_bpjs']+$rs->fields['igd_inhealth']),

        'otc_reguler' => $rs->fields['otc_reguler'],
        'otc_bpjs' => $rs->fields['otc_bpjs'],
        'otc_inhealth' => $rs->fields['otc_inhealth'],
        'otc_jml' => ($rs->fields['otc_reguler']+$rs->fields['otc_bpjs']+$rs->fields['otc_inhealth']),

        'mcu_jml' => $rs->fields['mcu'],

        'stot_reguler' => $stot_reguler,
        'stot_bpjs' => $stot_bpjs,
        'stot_inhealth' => $stot_inhealth,
        'stot_jml' => $stot_jml,
      ));
            
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");
    $tpl->assign(array(      
      'CBBLN'             => '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
      'VBLN'              => $monthnamelong[@intval($rmonth)],
      'CBTHN'             => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
      'VYEAR'             => $ryear,      
      'SID'               => MYSID,
    ));

    $this->tpl = $tpl;
		
	} /*}}}*/

  function sub_pemeriksaan_per_alat($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('report_radiologi_pemeriksaan_per_alat.html');
    $dp = new dateparse;
    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
        
    if ($is_excel == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_radiologi_pemeriksaan_per_alat.xls');
      $tpl = $base->_get_tpl('report_radiologi_pemeriksaan_per_alat_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print=='yes')
      $tpl = $base->_get_tpl('report_radiologi_pemeriksaan_per_alat_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock(array('rh_group'));
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_per_group');

    $rmonth = $this->get_var('rmonth', date('m'));
    $ryear = $this->get_var('ryear', date('Y'));   
    $start_date = date('Y-m-d', mktime(0,0,0,$rmonth,1,$ryear));
    $end_date = date('Y-m-d', mktime(0,0,0,$rmonth+1,0,$ryear));

    $sqh = "SELECT a.rgrid, a.rad_group_name FROM radiologi_group a WHERE a.is_aktif = 't' ORDER BY a.no_urut";
    $rh = $base->dbquery($sqh);

    $arr_header = array();
    while(!$rh->EOF)
    {
      $arr_header[$rh->fields['rgrid']] = $rh->fields['rad_group_name'];
      $tpl->assignDynamic('rh_group', array('rad_group_name' => $rh->fields['rad_group_name']));

      $tpl->parseConcatDynamic('rh_group');
      $rh->MoveNext();
    }

    $sqt = "SELECT t.tanggal FROM generate_series('$start_date'::date, '$end_date'::date, '1 day') t(tanggal)";
    $rt = $base->dbquery($sqt);

    while(!$rt->EOF) {
      $jml_pemeriksaan = 0;
      foreach($arr_header as $rgrid => $rad_group_name) {
        $sql = "SELECT COUNT(a.rsid) as jml FROM radiologi_order a, radiologi_setup b 
              WHERE a.rsid = b.rsid AND DATE(a.tgl_order) = DATE('{$rt->fields['tanggal']}') AND b.rgrid = $rgrid";
        $rs = $base->dbquery($sql);

        $tpl1->assignDynamic('row_per_group', array(
          'jml_pemeriksaan_pergroup' => $rs->fields['jml'],
        ));
        $jml_pemeriksaan += $rs->fields['jml'];
        $tpl1->parseConcatDynamic('row_per_group');
      }

      $jml_pasien = $base->dbGetOne("SELECT COUNT(x.cpid) FROM (SELECT 1 as cpid FROM radiologi_order a, radiologi_setup b, regpatient c 
                                    WHERE a.rsid = b.rsid AND a.regpid = c.regpid AND DATE(a.tgl_order) = DATE('{$rt->fields['tanggal']}') 
                                    GROUP BY c.pid) x");

      $tpl->assignDynamic('row', array(
        'tgl_order' => $dp->dbtstamp2string($rt->fields['tanggal']),
        'jml_pemeriksaan' => $jml_pemeriksaan,
        'jml_pasien' => $jml_pasien,
      ));

      $tpl->parseConcatDynamic('row');
      $tpl2->emptyparsedpage();
      $rt->MoveNext();
    }

    $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");
    $tpl->assign(array(      
      'CBBLN'             => '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
      'VBLN'              => $monthnamelong[@intval($rmonth)],
      'CBTHN'             => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
      'VYEAR'             => $ryear,      
      'SID'               => MYSID,
    ));

    $this->tpl = $tpl;
    
  } /*}}}*/

  function sub_pengirim($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('report_radiologi_pengirim.html');
    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
        
    if ($is_excel == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_radiologi_pengirim.xls');
      $tpl = $base->_get_tpl('report_radiologi_pengirim_prn.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
    } elseif ($is_print=='yes')
      $tpl = $base->_get_tpl('report_radiologi_pengirim_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('row');
    $rmonth = $this->get_var('rmonth', date('m'));
    $ryear = $this->get_var('ryear', date('Y'));
    $start_date = date('Y-m-d', mktime(0,0,0,$rmonth,1,$ryear));
    $end_date = date('Y-m-d', mktime(0,0,0,$rmonth+1,0,$ryear));
    $bpjsid = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $inhealthid = 7315; // sementawis upami teu acan aya id nu di master keun

    $sql = "SELECT DATE(a.tgl_order) as tgl_order,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  COALESCE(c.ifirm_id,0) = 0 THEN 1 ELSE 0 END) as rj_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  COALESCE(c.ifirm_id,0) IN ($bpjsid)  THEN 1 ELSE 0 END) as rj_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr <> 18 AND c.pid <> 0 AND  COALESCE(c.ifirm_id,0) = ($inhealthid) THEN 1 ELSE 0 END) as rj_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 't' AND COALESCE(c.ifirm_id,0) = 0 THEN 1 ELSE 0 END) as ri_reguler,
                  SUM (CASE WHEN c.is_inpatient = 't' AND COALESCE(c.ifirm_id,0) IN ($bpjsid)  THEN 1 ELSE 0 END) as ri_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 't' AND COALESCE(c.ifirm_id,0) = ($inhealthid) THEN 1 ELSE 0 END) as ri_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND COALESCE(c.ifirm_id,0) = 0 THEN 1 ELSE 0 END) as igd_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND COALESCE(c.ifirm_id,0) IN ($bpjsid)  THEN 1 ELSE 0 END) as igd_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 18 AND COALESCE(c.ifirm_id,0) = ($inhealthid) THEN 1 ELSE 0 END) as igd_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND COALESCE(c.ifirm_id,0) = 0 THEN 1 ELSE 0 END) as otc_reguler,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND COALESCE(c.ifirm_id,0) IN ($bpjsid)  THEN 1 ELSE 0 END) as otc_bpjs,
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.pid = 0 AND COALESCE(c.ifirm_id,0) = ($inhealthid) THEN 1 ELSE 0 END) as otc_inhealth,
                  
                  SUM (CASE WHEN c.is_inpatient = 'f' AND c.current_dept_nr = 27 AND c.pid <> 0 THEN 1 ELSE 0 END) as mcu 
            FROM radiologi_order a
                JOIN radiologi_order_mst b ON b.romid = a.romid
                JOIN regpatient c ON c.regpid = b.regpid
            WHERE COALESCE(b.perujuk_id,0) < 0 AND DATE_PART('MONTH', a.tgl_order)='{$rmonth}' AND DATE_PART('YEAR', a.tgl_order)='{$ryear}'
            GROUP BY DATE(a.tgl_order)
            ORDER BY DATE(a.tgl_order)";
    $sql = "SELECT TO_CHAR(t.tanggal, 'DD-MM-YYYY') as tanggal, x.*
            FROM generate_series('{$start_date}'::date, '{$end_date}'::date, '1 day') t(tanggal)
                LEFT JOIN ($sql) x ON DATE(x.tgl_order) = DATE(t.tanggal)";
    $rs = $base->dbQuery($sql);
    // echo "<pre>$sql</pre>";    
    $no = 1;
    while (!$rs->EOF) {

      $rj_jml = $rs->fields['rj_reguler']+$rs->fields['rj_bpjs']+$rs->fields['rj_inhealth'];
      $ri_jml = $rs->fields['ri_reguler']+$rs->fields['ri_bpjs']+$rs->fields['ri_inhealth'];
      $igd_jml = $rs->fields['igd_reguler']+$rs->fields['igd_bpjs']+$rs->fields['igd_inhealth'];
      $otc_jml = $rs->fields['otc_reguler']+$rs->fields['otc_bpjs']+$rs->fields['otc_inhealth'];

      $stot_reguler = $rs->fields['rj_reguler']+$rs->fields['ri_reguler']+$rs->fields['igd_reguler']+$rs->fields['otc_reguler']+$rs->fields['mcu'];
      $stot_bpjs = $rs->fields['rj_bpjs']+$rs->fields['ri_bpjs']+$rs->fields['igd_bpjs']+$rs->fields['otc_bpjs'];
      $stot_inhealth = $rs->fields['rj_inhealth']+$rs->fields['ri_inhealth']+$rs->fields['igd_inhealth']+$rs->fields['otc_inhealth'];

      $stot_jml = $stot_reguler + $stot_bpjs + $stot_inhealth;

      $tpl->assignDynamic('row', array(
        'tanggal' => $rs->fields['tanggal'],

        'rj_reguler' => $rs->fields['rj_reguler'] ? $rs->fields['rj_reguler'] : 0,
        'rj_bpjs' => $rs->fields['rj_bpjs'] ? $rs->fields['rj_bpjs'] : 0,
        'rj_inhealth' => $rs->fields['rj_inhealth'] ? $rs->fields['rj_inhealth'] : 0,
        'rj_jml' => $rj_jml,

        'ri_reguler' => $rs->fields['ri_reguler'] ? $rs->fields['ri_reguler'] : 0,
        'ri_bpjs' => $rs->fields['ri_bpjs'] ? $rs->fields['ri_bpjs'] : 0,
        'ri_inhealth' => $rs->fields['ri_inhealth'] ? $rs->fields['ri_inhealth'] : 0,
        'ri_jml' => $ri_jml,

        'igd_reguler' => $rs->fields['igd_reguler'] ? $rs->fields['igd_reguler'] : 0,
        'igd_bpjs' => $rs->fields['igd_bpjs'] ? $rs->fields['igd_bpjs'] : 0,
        'igd_inhealth' => $rs->fields['igd_inhealth'] ? $rs->fields['igd_inhealth'] : 0,
        'igd_jml' => $igd_jml,

        'otc_reguler' => $rs->fields['otc_reguler'] ? $rs->fields['otc_reguler'] : 0,
        'otc_bpjs' => $rs->fields['otc_bpjs'] ? $rs->fields['otc_bpjs'] : 0,
        'otc_inhealth' => $rs->fields['otc_inhealth'] ? $rs->fields['otc_inhealth'] : 0,
        'otc_jml' => $otc_jml,

        'mcu_jml' => $rs->fields['mcu'] ? $rs->fields['mcu']: 0,

        'stot_reguler' => $stot_reguler,
        'stot_bpjs' => $stot_bpjs,
        'stot_inhealth' => $stot_inhealth,
        'stot_jml' => $stot_jml,
      ));
            
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");
    $tpl->assign(array(      
      'CBBLN'             => '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
      'VBLN'              => $monthnamelong[@intval($rmonth)],
      'CBTHN'             => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
      'VYEAR'             => $ryear,      
      'SID'               => MYSID,
    ));

    $this->tpl = $tpl;
    
  } /*}}}*/
	
}
?>
