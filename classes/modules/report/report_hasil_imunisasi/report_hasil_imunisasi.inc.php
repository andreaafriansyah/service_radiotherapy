<?php
/** 
  * @author Andy Agustian
  * April 2014
*/
loadClass('dateparse');
class report_hasil_imunisasi extends report
{

	var $tpl = "";
	var $modname = "Report Hasil Imunisasi";
	var $errormsg ="";
	
	function report_hasil_imunisasi(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_hasil_imunisasi: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_hasil_imunisasi($base);
	}/*}}}*/

  function sub_report_hasil_imunisasi($base)/*{{{*/
  {
    //$base->db->debug=true;
    $is_inp = $this->get_var('is_inp', 't');
    $is_excel = $this->get_var('is_excel');
    
    if ($is_excel == 1) 
    {
      $tpl=$base->_get_tpl('report_hasil_imunisasi_excel.html');
    }
    else
    {
      $tpl=$base->_get_tpl('report_hasil_imunisasi.html');
    }
    $this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;
    $start  = $this->get_var('tgl1',date('d-m-Y'));   
    $end  = $this->get_var('tgl2',date('d-m-Y')); 
    $kelurahan = $this->get_var('kelurahan','');

    $tpl->assign(array(
          'tgl1' => $start,
          'tgl2' => $end,
      )); 
    
    /*
      note : query data disimpan dalam function, dan dibutuhkan composite type
             pastikan 3 komponen dibawah tersedia.
      req  : - fn_report_hasil_imunisasi(startdate,enddate);
             - fn_get_tgl_tindakan(iStartDate,iEndDate,iPID,iCodeTindakan,iRow);
             - composite type : type_report_hasil_imunisasi

    */
      //$sql ="SELECT * FROM fn_report_hasil_imunisasi('".$start."','".$end."') ";

	//B: cv 19-11-14
    if($kelurahan!='')
        $addSQL = "WHERE upper(pmom.kelurahan) LIKE upper('%".$kelurahan."%') OR upper(child.kelurahan) LIKE upper('%".$kelurahan."%')";
    $sql = "SELECT a.* , child.kelurahan as kelurahan_bayi, pmom.kelurahan as kelurahan_ibu, COALESCE(child.kelurahan,pmom.kelurahan)as kelurahan
            FROM fn_report_hasil_imunisasi('$start','$end') a
            LEFT JOIN mom_child  mc ON(a.pid=mc.childpid)
            LEFT JOIN person pmom on mc.mompid=pmom.pid
            LEFT JOIN person child on mc.childpid=child.pid
            ".$addSQL."
            ";
   //E:cv
   

    if ($is_excel == 1) 
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_hasil_imunisasi.xls');
      //$tpl=$base->_get_tpl('report_soap_op_excel.html');
      
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      
      $tpl->assign('STYLE.CSS'  , $css);
      $tpl->assign('PREVNEXT',"");
      $tpl->defineDynamicBlock('row');
      $rs = $base->dbQuery($sql);
    }
    else
    {
      #$rs = $base->dbQuery($sql);
      
      /* TERA NAVBAR */
      foreach($this->P as $k => $v){
          $add_link .= "&".$k."=".$v;
      }  
      $link .= $add_link;

      global $QUERY_STRING;
      $QUERY_STRING = $link; 
      
      $p = new TeraNavbar($base,'baris');

      $maxnum = 40;
      $rs = $p->Execute($sql,$maxnum,$maxnum);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=1;
      if($this->get_var('baris')!=0){    
      	$i=@intval($this->get_var('baris') * $maxnum)+1;
      }
    }

    if($rs->EOF) 
    {
        $tpl->assign('PREVNEXT',"");
        $tpl->assign('row','<tr><td colspan=22>'.$base->getLang('Data Tidak Ada').'</td></tr>');
    }
    $vtotal = 0;
    //$i = 1;
    while(!$rs->EOF) 
    {

      $tpl->assignDynamic('row', array(
              'VNO'         =>  $i++,
              'VNAMA_BAYI'  =>  $rs->fields['nama_bayi'],
              'VJK_L'       =>  $rs->fields['jk_l'],
              'VJK_P'       =>  $rs->fields['jk_p'],
              'VTGL_LAHIR'  =>  $rs->fields['tgl_lahir'],
              'VBAPAK'      =>  $rs->fields['bapak'],
              'VIBU'        =>  $rs->fields['ibu'],
              'VALAMAT'     =>  $rs->fields['alamat'],
              'VBCG'        =>  ($rs->fields['bcg']=='')?'-':$rs->fields['bcg'],
              'VPOLIO1'        =>  ($rs->fields['polio_1']=='')?'-':$rs->fields['polio_1'],
              'VPOLIO2'        =>  ($rs->fields['polio_2']=='')?'-':$rs->fields['polio_2'],
              'VPOLIO3'        =>  ($rs->fields['polio_3']=='')?'-':$rs->fields['polio_3'],
              'VPOLIO4'        =>  ($rs->fields['polio_4']=='')?'-':$rs->fields['polio_4'],
              'VCAMPAK'        =>  ($rs->fields['Campak']=='')?'-':$rs->fields['Campak'],
              'VHBO'           =>  ($rs->fields['hbo']=='')?'-':$rs->fields['hbo'],
              'VDPTHB_1'       =>  ($rs->fields['dpt_hb_1']=='')?'-':$rs->fields['dpt_hb_1'],
              'VDPTHB_2'       =>  ($rs->fields['dpt_hb_2']=='')?'-':$rs->fields['dpt_hb_2'],
              'VDPTHB_3'       =>  ($rs->fields['dpt_hb_3']=='')?'-':$rs->fields['dpt_hb_3'],
              'VSEKOLAH_DT'     => ($rs->fields['sekolah_dt']=='')?'-':$rs->fields['sekolah_dt'],
              'VSEKOLAH_CAMPAK'     =>  ($rs->fields['sekolah_campak']=='')?'-':$rs->fields['sekolah_campak'],
              'VSEKOLAH_TT_KLS2'    => ($rs->fields['sekolah_tt_kls2']=='')?'-':$rs->fields['sekolah_tt_kls2'],
              'VSEKOLAH_TT_KLS3'    =>  ($rs->fields['sekolah_tt_kls3']=='')?'-':$rs->fields['sekolah_tt_kls3'],
             
            ));
      $tpl->parseConcatDynamic('row');
          $rs->moveNext();

    }


    $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_hasil_imunisasi&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&kelurahan='.$kelurahan.'&'.MYSID.'\');"  class="buttons">';
    $tpl->assign(array(
            'JUDUL'       =>  $base->getLang('Laporan Hasil Imunisasi'),
            'PERIODA'   =>  $base->getLang('Perioda'),
            'Tampil'    =>  $base->getLang('Tampil'),
            'Tutup'     =>  $base->getLang('Tutup'),  
            'SAVE_TO_EXCEL' =>  $save_to_excel,
	    'VKELURAHAN' => $kelurahan, //add cv
    ));
    
    $this->tpl=$tpl;
  }/*}}}*/

}

?>
