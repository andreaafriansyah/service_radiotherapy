<?php
/****************************************************
  @author  RHX
  2023
****************************************************/

loadClass('dateparse');
class report_perjanjian extends report
{
  function report_perjanjian(&$base,$submenu="")/*{{{*/
  {
      if (!defined("BASE_LOADED")) die("report_perjanjian: base class not loaded");
    $this->modules();
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_perjanjian: no submenu '$submenu' function");
    return $this;
  }

  function sub_report_cancel_perjanjian($base)
  {
    // $base->db->debug=true;

		$xls = $this->get_var('xls', '', 'txt');
      if ($xls == 'yes') {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=Laporan_Batal_Perjanjian.xls');
					$tpl = $base->_get_tpl('report_cancel_perjanjian_excel.html');
					$filename 	= $base->kcfg['basedir']."/images/style.css";
					$fd 		= fopen ($filename, "r");
					$css 		= fread ($fd, filesize ($filename));
					fclose ($fd);

					$tpl->assign('STYLE.CSS'	, $css);
      } else {
				 $tpl=$base->_get_tpl('report_cancel_perjanjian.html');
			}


    $this->info_rs($base, $tpl);
    $tgl1  = $this->get_var('tgl1',date('d-m-Y'));   
    $tgl2  = $this->get_var('tgl2',date('d-m-Y')); 
    $cancel_from  = $this->get_var('cancel_from');  
    $asal_booking = $this->get_var('asal_booking'); 
    $did  = $this->get_var('did');  
    $sqld = "SELECT name_formal, did FROM department WHERE is_dept_list = '2' ORDER BY name_formal";
    $rsd = $base->dbQuery($sqld);

    $tpl->assign(array(
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'CBDEPT'  => $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
        'cancel1' => $cancel_from == 'teramedik' ? 'selected' : '',
        'cancel2' => $cancel_from == 'mobile' ? 'selected' : '',
        'asal_booking1' => $asal_booking == 'teramedik' ? 'selected' : '',
        'asal_booking2' => $asal_booking == 'mobile' ? 'selected' : '',
        'asal_booking3' => $asal_booking == 'kiosk' ? 'selected' : '',
    )); 

		$tpl->defineDynamicBlock(array('row', 'search'));
    $dp = new dateparse;

    $addsql = '';
    if ($did) {
      $addsql .= " AND a.did = ".$did;
    }

    if ($asal_booking) {
      if ($asal_booking == 'teramedik') {
        $addsql.= " AND (a.asal_booking = '".$asal_booking."' OR a.asal_booking = '' OR a.asal_booking is null)";
      }else{
        $addsql.= " AND a.asal_booking = '".$asal_booking."'";
      }
    }

    if ($cancel_from != '') {
      if ($cancel_from == 'teramedik') {
        $addsql .= " AND (a.cancel_from is null OR a.cancel_from = 'teramedik' OR a.cancel_from = '')";
      }elseif ($cancel_from == 'mobile') {
        $addsql .= " AND a.cancel_from = 'mobile'";
      }
    }

    $rs = $base->dbQuery("SELECT a.pid,a.nama,a.tgl_janji,a.delete_time as tgl_batal,c.name_short as dept,b.name_real as dokter,a.alasan,(CASE WHEN a.pid = 0 THEN a.nama ELSE d.name_real END) as user,a.delete_note as alasan,COALESCE(a.kode_booking_jkn,a.kode_booking) as kode_booking
                          FROM perjanjian_for_backup a
                          LEFT JOIN person b ON b.pid = a.doctor_id
                          LEFT JOIN department c ON c.did = a.did
                          LEFT JOIN person d ON d.pid = a.delete_id
                          WHERE (a.regpid is null or a.regpid = '0') and date(a.delete_time) between date('".$tgl1."') and date('".$tgl2."') ".$addsql);
    if($rs->EOF) $tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
    else {
      $i = 1;
      while(!$rs->EOF) 
      {
        $mrn = $this->get_medical_record_id($rs->fields['pid']);
        $tpl->assignDynamic('row', array(
          'VNO'      =>  $i++,
          'NORM'     =>  $mrn,
          'NAMA'      =>  $rs->fields['nama'],
          'TGL_JANJI' =>  date('d-m-Y',strtotime($rs->fields['tgl_janji'])),
          'TGL_BATAL' =>  date('d-m-Y',strtotime($rs->fields['tgl_batal'])),
          'DEPT'      =>  $rs->fields['dept'],
          'DOCTOR'      =>  $rs->fields['dokter'],
          'ALASAN'      =>  $rs->fields['alasan'],
          'USER'      =>  $rs->fields['user'],
	  'VC_BOOKING' => $rs->fields['kode_booking'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    }

    $this->tpl=$tpl;
  }
}
