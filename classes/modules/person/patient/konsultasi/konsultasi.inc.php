<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker: */

/**
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/11 15:31:19
 *
 * @author Firman Wandayandi <firman@php.net>
 * @version CVS: $Id: konsultasi.php,v 1.1 2004/09/15 09:32:23 firman Exp $
 */

/**
 * Load DateParse class, for parsing date.
 */
Base::loadClass('dateparse');

/**
 * Class for handling konsultasi procedures.
 *
 * @author Ary Andriansyah
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 */
class konsultasi extends patient
{
    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Konsultasi';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu sub function name (without "sub_").
     *
     * @access public
     */
    function konsultasi(&$base, $submenu="")
    {
        if (!defined("BASE_LOADED")) die("Konsultasi : base class not loaded");

        //run parent's constructor
        parent::Modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            htmldie("konsultasi: no submenu '$submenu' function");
        }
        return $this;

    }
  
    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command dari module ini dari param 'cmd',
     * dibuat spy file xml tdk terlalu banyak.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_list_konsultasi($base);
        }
    }

    // }}}
    // {{{ sub_list_konsultasi()

    /**
     * Show list of konsultasi and form for add new konsultasi.
     * @param object $base An instance of Base object.
     * @access public
     * @since 2004/09/09 10:31:06
     * Edited by rio@karet.org <Thu Sep 30 09:49:44 WIT 2004> : Add $stat condition
     */
	 
	function sub_konsultasi_soap($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('konsultasi_order_entry_soap.html'); // SELASA 14 AGUSTUS
		$tpl->defineDynamicBlock('row');
		
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		
		//$base->db->debug=true;
		
		$d = new dateparse;
		$sr = 'SELECT okid, konsul_date, to_doctor_id, diag_awal,diag_akhir, is_finished, ' .
                    '(SELECT nama FROM list_dokter_perawat ' .
                    'WHERE pid = order_konsul.to_doctor_id) AS name_doctor ' .
               'FROM order_konsul '.
               "WHERE regpid=$regpid ".
               'ORDER BY konsul_date';
        $rr = $base->dbQuery($sr);
		if($rr->EOF)
		{
			$tpl->assign(array(
			'row'=>'',
			'KET'=>$base->getlang('Data Masih Kosong'),
			
			));
		}
		else
			$tpl->assign('KET','');
		
		$nu=1;
		while(!$rr->EOF)
		{
			$diag_lines = nl2br(str_replace(" ","&nbsp;",$rr->fields['diag_awal']));
		
			$okid=$rr->fields['okid'];
			
			if($rr->fields['is_finished']=='t') 
				$diag_akhir = nl2br($rr->fields['diag_akhir']);
           	else 
				$diag_akhir="<font color=red><i>(".$base->getLang('Belum ada jawaban / jawaban belum selesai').")</i></font>";
		
			$string_tgl = $d->dbtstamp2string($rr->fields['konsul_date']) . '<br>';
			$string_tgl.= $rr->userTimeStamp($rr->fields['konsul_date'],'H:i');
		
			$string_diag = $rr->fields['name_doctor'] . '<br>';
			$string_diag.= $diag_lines . '<br>';
			$string_diag.=  "<br>
                                  <b><u>".$base->getLang('JAWABAN KONSUL')." ( ".$res->fields['name_doctor']." )</u> :</b><br>".$diag_akhir;
		
			/*
				$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=laboratorium_list_order_delete&c_vr=1&locid='.$locid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'600\',\'400\',\'yes\');">';
			
				 <input type="button" name="btnsht3" value="{Konsultasi}" class="buttons" style="display : {VDISP2}" onClick="NewWindow('?mod=konsultasi&regpid={regp_id}&c_vr=1&pid={p_id}&{SID}','select_formula',1024,850,'yes');" />
			
				$fungsi = '&nbsp;<input type="button" value="Balas" class="Buttons" onclick="NewWindow('?mod=answer_diagnosa&okid=$okid&SID='.MYSID.'');" />';	
			
			*/
		
			$hasil_konsul=$rr->fields['is_finished'];
			if($hasil_konsul=='t')
				$none='none';
			else
				$none='';
		
		
			$fungsi = '&nbsp;<input type="button" value="Balas" class="Buttons" style="display:'.$none.'" onclick="NewWindow(\'?mod=konsultasi&cmd=answer_diagnosa&pid='.$pid.'&regpid='.$regpid.'&c_vr=1&okid='.$okid.'&SID='.MYSID.'\',\'balas\',900,600,\'yes\');" />';	
			
			 $tpl->assignDynamic('row', array(
                'no'=>$nu,
				'tgl'=>$string_tgl,
				'diag'=>$string_diag,
				'fungsi'=>$fungsi,
				
            ));

            $tpl->parseConcatDynamic('row');
			
			
			$nu+=1;
			$rr->MoveNext();
		}
	
	
		$tpl->assign(array(
			'Diagnosa Pengantar Konsul'=>$base->getlang('Diagnosa Pengantar Konsul'),
			'Tanggal'=>$base->getlang('Tanggal'),
			));
	
		$this->tpl=$tpl;
	}/*}}}*/
	
	
	function sub_list_konsultasi_soap_outpatient(&$base)
    {
        $tpl = $base->_get_tpl('konsultasi_order_entry_soap_rajal.html');
       
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$c_vr=$this->get_var('c_vr',0);
		
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'c_vr'=>$c_vr,
			));
		
		if($c_vr==0)
			$tpl->assign('VAR_O','window.close();');
		else
		{
			$tpl->assign('VAR_O',"window.opener['frm_konsultasi'].location.replace('?mod=konsultasi_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
		}	
		
			
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
        $did = (int) $this->get_var('did', 0);
        $stat = $this->get_var('stat');
		$dsid = $this->get_var('dsid', 0);
		$numday = @intval($this->get_var('numday'));		
		
		$d = new dateparse;    
		
		$day=$this->get_var('d');
		if ($day) $m=$this->get_var('m');
		if (!$day) $day=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$day;
		if (!$y) $y=date("Y");
		$tstamp = mktime(date('G'),0,0,$m,$day,$y);
		$tgl_key = date('Y-m-d',$tstamp);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		/*
		$tgls .= "<select name=\"d\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_month($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		*/
		
		$tgls .= "<select name=\"d\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_month($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->assign(array(
			'TGL'			=> $tgls,
		));

        if($stat=="finish")
        {
          $msg="<br><h3><i><font color=red>".$base->getLang('Data Anda sudah masuk kedalam sistem')." ....</i></h3><b>".$base->getLang('Anda bisa menutup kembali halaman formulir ini dengan menekan tombol')." \"".$base->getLang('Tutup')."\", ".$base->getLang('Terima kasih')."</b><br />&nbsp;<br /><br></font>";
          $disable="disabled";
		  $add_btn = '<input type="button" value="'.$base->getLang('tambah').'" class="buttons" onclick="document.location=\'?mod=konsultasi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';">';
        }
        else
        {
          $msg="";
          $disable="";
        } 

        // Departemen combo box.
        $sql = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal, 0 as did) ".
               'UNION SELECT name_formal,did '.
               'FROM department '.
               //'WHERE did NOT IN(17,5,15) '.
			   'WHERE dept_type = 0 '.
               'ORDER BY name_formal DESC';//echo $sql."<br>";
        $res = $base->dbQuery($sql);

		
		$onclick = "onchange=\"change_dept();\"";
        $tpl->assign('LS_DEPT', $res->getMenu2('did',$did,false,false,0,"class=\"textbox\" $onclick"));

        $sql = 'SELECT a.*,c.name_real,c.name_marga, '.
               '(SELECT nama FROM list_dokter_perawat e WHERE e.pid=a.doctor_id) AS nama_dokter '.
               'FROM regpatient a,person c '.
               "WHERE a.regpid='{$regpid}' AND a.pid=c.pid";
        $res = $base->dbQuery($sql);

		$sql_ada = "SELECT COUNT(1) FROM order_konsul WHERE regpid = '$regpid'";
        $count_ada = $base->dbgetOne($sql_ada);
		if($count_ada > 0)
		{
			$vdisp = ($this->get_var('addnew')=='t')?'':'none';
			$add_btn = ($this->get_var('addnew')=='t')?'':'<input type="button" value="'.$base->getLang('FORMULIR ISIAN KONSUL').'" class="buttons" onclick="document.location=\'?mod=konsultasi_soap_outpatient&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&diagnosa_a='.$diagnosa_a.'&regpid='.$regpid.'&pid='.$pid.'&addnew=t&'.MYSID.'\';">';			
		}
		
        $tpl->assign(array(
              'TITLE'          => $base->getLang('Formulir Rujukan Konsul'),
              'MESSAGE'        => $msg,
              'VDISP'			     => $vdisp,
              'DISABLE'        => $disable,
              'ADDNEW'			   => $add_btn,
              'TEXT_DAWAL'		 => $this->get_var('diag_awal'),            
              'NO_REG'         => $base->getLang('No Registrasi'),              
              'NAME_PATIENT'   => $base->getLang('Nama Pasien'),
              'NAME_REAL'      => $res->fields['name_real'],
              'NAME_FAMILY'    => $res->fields['name_marga'],
              'NO_RM'          => $base->getLang('No. Rekam Medis'),
              'VNOREG'         => $this->get_medical_record_id($pid),
              'NOREG'          => str_pad($regpid, 6, '0', STR_PAD_LEFT),
              'WAKTU'          => $base->getLang('Waktu'),
              'FROM_DOCTOR'    => $base->getLang('Dokter Perujuk'),
              'NAME_DOCTOR'    => $res->fields['nama_dokter'],
              'FROM_DOCTOR_ID' => $res->fields['doctor_id'],
              'REGPID'         => $regpid,
              'PID'            => $pid,
              'SID'            => MYSID,
              'TANGGAL'        => $base->getLang('Tanggal'),
              'DAYNOW'         => date('d-m-Y'),
              'TIMENOW'        => date('H:i'),
			  'SCETIME'			=>	$jstr . $strs,
              'TO_DOCTOR'      => $base->getLang('Dokter Tujuan Konsul'),
              'DEPT'           => $base->getLang('Departemen'),
              'DOCT'           => $base->getLang('Dokter Tujuan'),
              'DIAGNOSA'       => $base->getLang('Diagnosa Pengantar Konsul'),
              'HAPUS'          => $base->getLang('Hapus'),
              'SAVE'           => $base->getLang('Simpan'),
              'TUTUP'          => $base->getLang('Tutup'),	
			  'Anda yakin akan menghapus entri'=>$base->getLang('Anda yakin akan menghapus entri'),
			  'FORMULIR_ISIAN_KONSUL'=>$base->getLang('FORMULIR ISIAN KONSUL'),
			  'PETUNJUK PENGISIAN'	=>$base->getLang('PETUNJUK PENGISIAN'),
			  'Pilih terlebih dahulu departemen / poliklinik dokter tujuan konsul'=>$base->getLang('Pilih terlebih dahulu departemen / poliklinik dokter tujuan konsul'),
			  'Pilih nama dokter tujuan konsul'=>$base->getLang('Pilih nama dokter tujuan konsul'),
			  'Masukan diagnosa pengantar untuk dokter tujuan konsul'=>$base->getLang('Masukan diagnosa pengantar untuk dokter tujuan konsul'),
			  'Tekan tombol &quot;Simpan&quot;'=>$base->getLang('Tekan tombol Simpan'),
			  'KETERANGAN'		=>'Note',
			  'Warna'			=>$base->getLang('Warna'),
			  'menunjukan konsultasi telah dijawab oleh dokter tujuan konsul'=>$base->getLang('menunjukan konsultasi telah dijawab oleh dokter tujuan konsul'),
              ));

        $this->_assign_row_list_konsultasi($base, $tpl, $regpid);

        // Dokter combo box. old
        $sql = 'SELECT a.nama, a.pid '.
               'FROM list_dokter a, doctor_dept b '.
               "WHERE a.empid = b.empid AND b.did = $did AND ".
               "a.is_discharged = 'f' ".
               'AND a.pid != ' . $res->fields['doctor_id'] . ' ' .
               'ORDER BY nama';
		// Dokter combo box. old 
		
		$sql = "SELECT 	a.name_real, c.dsid
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
						AND c.weekday=".$numday."
						";		
		$sql .= " AND d.did=".$did;		
		$sql .= " ORDER BY LOWER(a.name_real), c.start_hour";		
        $res = $base->dbQuery($sql);
        /*
		$tpl->assign('LS_DOCTOR',$res->getMenu2('dsid',$dsid,true,false,0,'class="textbox" onChange="window.location.replace(\'?mod=konsultasi_soap_outpatient&regpid='.$regpid.'&pid='.$pid.'&d=\' + GetObjectByName(\'d\').value + \'&m=\' + GetObjectByName(\'m\').value + \'&y=\' + GetObjectByName(\'y\').value + \'&did=\' + GetObjectByName(\'did\').value + \'&dsid=\' + GetObjectByName(\'dsid\').value + \'&diag_awal=\' + GetObjectByName(\'diag_awal\').value + \'&'.MYSID.'\');"'));
		*/
		$tpl->assign('LS_DOCTOR',$res->getMenu2('dsid',$dsid,true,false,0,'class="textbox" onChange="window.location.replace(\'?mod=konsultasi_soap_outpatient&regpid='.$regpid.'&pid='.$pid.'&d=\' + GetObjectByName(\'d\').value + \'&m=\' + GetObjectByName(\'m\').value + \'&y=\' + GetObjectByName(\'y\').value + \'&did=\' + GetObjectByName(\'did\').value + \'&dsid=\' + GetObjectByName(\'dsid\').value + \'&'.MYSID.'\');"'));
		
		if($dsid==0) {
			$doctor_id = 0;
		} else {
			$sqd = "select a.pid from person a inner join doctor_schedule b on (b.pid=a.pid and b.dsid=".$dsid.")";			
			$doctor_id = $base->dbGetOne($sqd);
		}
		
		$sql = "SELECT 	b.* 
				FROM 	person a, doctor_schedule b 
				WHERE 	a.pid=b.pid 
						AND b.pid=".$doctor_id." AND b.did=".$did." AND b.weekday=".$numday."
						AND b.dsid=".$dsid;
		$rs  = $base->dbQuery($sql);		
		
		if($rs->EOF) {
			$tpl->assign('SCETIME','');
		} else {
			$per_duration = $rs->fields['spare_time'];
			$shour = $rs->fields['start_hour'];
			#$ehour = $rs->fields['end_hour'];
			$ehour = $rs->fields['end_hour']+round($this->toleransi_jadwal);
			$sminu = $rs->fields['start_minute'];
			$eminu = $rs->fields['end_minute'];
			$start_time = mktime($shour,$sminu,0,$m,$day,$y);
			$finish_time = mktime($ehour,$eminu,0,$m,$day,$y);
			
			$minute = $sminu;
			$add_minute = 0;
			$next_time = 0;
			$no = 1;			
			$combo_urut = '<select name="no_urut" id="no_urut">';
			while($next_time < $finish_time)
			{					
				$next_time = mktime($shour,$minute+$add_minute,0,$m,$day,$y);
				$jamToPrint = date('H:i',$next_time);				
				$add_minute += $per_duration;
				#$pasien = $this->check_slot_time($base,$doctor_id,$did,$next_time,$until_time,$rs->fields['dsid']);
				$sqc = "SELECT regpid FROM regpatient_sequence WHERE dsid=$dsid AND date(reg_date)=date(now()) AND urutan = " . $no;
				$rc = $base->dbQuery($sqc);					
				if(!$rc->EOF || ($jamToPrint < date('H:i'))) $combo_urut .= '';
				else $combo_urut .= '<option value="'.$no.'">'.$jamToPrint.'</option>';
				$no++;
			}
			$combo_urut .= '</select>';
			
			$tpl->assign('SCETIME', $combo_urut);
		}
		
        $this->tpl = &$tpl;
    }
	
	
	
	
    function sub_list_konsultasi(&$base)
    {
        $tpl = $base->_get_tpl('konsultasi_order_entry.html');
        
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$c_vr=$this->get_var('c_vr',0);
		
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'c_vr'=>$c_vr,
			));
		
		if($c_vr==0)
			$tpl->assign('VAR_O','window.close();');
		else
		{
			$tpl->assign('VAR_O',"window.opener['frm_konsultasi'].location.replace('?mod=konsultasi_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
			/*
			$tpl->assign('VAR_O',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&{SID}');window.close();");
			*/
		}	
		
			
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
        $did = (int) $this->get_var('did', 0);
        $stat = $this->get_var('stat');
		$dsid = $this->get_var('dsid', 0);
		$numday = @intval($this->get_var('numday'));		
		
		$d = new dateparse;    
		
		$day=$this->get_var('d');
		if ($day) $m=$this->get_var('m');
		if (!$day) $day=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$day;
		if (!$y) $y=date("Y");
		$tstamp = mktime(date('G'),0,0,$m,$day,$y);
		$tgl_key = date('Y-m-d',$tstamp);
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
		
		$tgls .= "<select name=\"d\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_month($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\" onChange=\"window.location.replace('?mod=konsultasi&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->assign(array(
			'TGL'			=> $tgls,
		));

        if($stat=="finish")
        {
          $msg="<br><h3><i><font color=red>".$base->getLang('Data Anda sudah masuk kedalam sistem')." ....</i></h3><b>".$base->getLang('Anda bisa menutup kembali halaman formulir ini dengan menekan tombol')." \"".$base->getLang('Tutup')."\", ".$base->getLang('Terima kasih')."</b><br />&nbsp;<br /><br></font>";
          $disable="disabled";
		  $add_btn = '<input type="button" value="'.$base->getLang('tambah').'" class="buttons" onclick="document.location=\'?mod=konsultasi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';">';
        }
        else
        {
          $msg="";
          $disable="";
        } 

        // Departemen combo box.
        $sql = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal, 0 as did) ".
               'UNION SELECT name_formal,did '.
               'FROM department '.
               //'WHERE did NOT IN(17,5,15) '.
			   'WHERE dept_type = 0 '.
               'ORDER BY name_formal DESC';//echo $sql."<br>";
        $res = $base->dbQuery($sql);

		// dibwh ini onclick lama/deprecated.
        //$onclick = "onChange=\"window.location.replace('?mod=konsultasi&did='+did.options[did.selectedIndex].value+'&".
        //           "to_doctor_id='+to_doctor_id.options[to_doctor_id.selectedIndex].value+'&".
        //           "regpid=$regpid&pid=$pid&addnew=t&diag_awal='+ document.all('diag_awal',0).value +'&".MYSID."');\" $disable";
		$onclick = "onchange=\"change_dept();\"";
        $tpl->assign('LS_DEPT', $res->getMenu2('did',$did,false,false,0,"class=\"textbox\" $onclick"));

        $sql = 'SELECT a.*,c.name_real,c.name_marga, '.
               '(SELECT nama FROM list_dokter_perawat e WHERE e.pid=a.doctor_id) AS nama_dokter '.
               'FROM regpatient a,person c '.
               "WHERE a.regpid='{$regpid}' AND a.pid=c.pid";
        $res = $base->dbQuery($sql);

		$sql_ada = "SELECT COUNT(1) FROM order_konsul WHERE regpid = '$regpid'";
        $count_ada = $base->dbgetOne($sql_ada);
		if($count_ada > 0)
		{
			$vdisp = ($this->get_var('addnew')=='t')?'':'none';
			$add_btn = ($this->get_var('addnew')=='t')?'':'<input type="button" value="'.$base->getLang('FORMULIR ISIAN KONSUL').'" class="buttons" onclick="document.location=\'?mod=konsultasi&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&diagnosa_a='.$diagnosa_a.'&regpid='.$regpid.'&pid='.$pid.'&addnew=t&'.MYSID.'\';">';			
		}
		
		
		
        $tpl->assign(array(
              'TITLE'          => $base->getLang('Formulir Rujukan Konsul'),
              'MESSAGE'        => $msg,
              'VDISP'			     => $vdisp,
              'DISABLE'        => $disable,
              'ADDNEW'			   => $add_btn,
              'TEXT_DAWAL'		 => $this->get_var('diag_awal'),            
              'NO_REG'         => $base->getLang('No Registrasi'),              
              'NAME_PATIENT'   => $base->getLang('Nama Pasien'),
              'NAME_REAL'      => $res->fields['name_real'],
              'NAME_FAMILY'    => $res->fields['name_marga'],
              'NO_RM'          => $base->getLang('No. Rekam Medis'),
              'VNOREG'         => $this->get_medical_record_id($pid),
              'NOREG'          => str_pad($regpid, 6, '0', STR_PAD_LEFT),
              'WAKTU'          => $base->getLang('Waktu'),
              'FROM_DOCTOR'    => $base->getLang('Dokter Perujuk'),
              'NAME_DOCTOR'    => $res->fields['nama_dokter'],
              'FROM_DOCTOR_ID' => $res->fields['doctor_id'],
              'REGPID'         => $regpid,
              'PID'            => $pid,
              'SID'            => MYSID,
              'TANGGAL'        => $base->getLang('Tanggal'),
              'DAYNOW'         => date('d-m-Y'),
              'TIMENOW'        => date('H:i'),
			  'SCETIME'			=>	$jstr . $strs,
              'TO_DOCTOR'      => $base->getLang('Dokter Tujuan Konsul'),
              'DEPT'           => $base->getLang('Departemen'),
              'DOCT'           => $base->getLang('Dokter Tujuan'),
              'DIAGNOSA'       => $base->getLang('Diagnosa Pengantar Konsul'),
              'HAPUS'          => $base->getLang('Hapus'),
              'SAVE'           => $base->getLang('Simpan'),
              'TUTUP'          => $base->getLang('Tutup'),	
			  'Anda yakin akan menghapus entri'=>$base->getLang('Anda yakin akan menghapus entri'),
			  'FORMULIR_ISIAN_KONSUL'=>$base->getLang('FORMULIR ISIAN KONSUL'),
			  'PETUNJUK PENGISIAN'	=>$base->getLang('PETUNJUK PENGISIAN'),
			  'Pilih terlebih dahulu departemen / poliklinik dokter tujuan konsul'=>$base->getLang('Pilih terlebih dahulu departemen / poliklinik dokter tujuan konsul'),
			  'Pilih nama dokter tujuan konsul'=>$base->getLang('Pilih nama dokter tujuan konsul'),
			  'Masukan diagnosa pengantar untuk dokter tujuan konsul'=>$base->getLang('Masukan diagnosa pengantar untuk dokter tujuan konsul'),
			  'Tekan tombol &quot;Simpan&quot;'=>$base->getLang('Tekan tombol Simpan'),
			  'KETERANGAN'		=>'Note',
			  'Warna'			=>$base->getLang('Warna'),
			  'menunjukan konsultasi telah dijawab oleh dokter tujuan konsul'=>$base->getLang('menunjukan konsultasi telah dijawab oleh dokter tujuan konsul'),
              ));

        $this->_assign_row_list_konsultasi($base, $tpl, $regpid);

        // Dokter combo box. old
        $sql = 'SELECT a.nama, a.pid '.
               'FROM list_dokter a, doctor_dept b '.
               "WHERE a.empid = b.empid AND b.did = $did AND ".
               "a.is_discharged = 'f' ".
               'AND a.pid != ' . $res->fields['doctor_id'] . ' ' .
               'ORDER BY nama';
		// Dokter combo box. old 
		
		$sql = "SELECT 	a.name_real, c.dsid
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
						AND c.weekday=".$numday."
						";		
		$sql .= " AND d.did=".$did;		
		$sql .= " ORDER BY LOWER(a.name_real), c.start_hour";		
        $res = $base->dbQuery($sql);
        $tpl->assign('LS_DOCTOR',$res->getMenu2('dsid',$dsid,true,false,0,'class="textbox" onChange="window.location.replace(\'?mod=konsultasi&regpid='.$regpid.'&pid='.$pid.'&d=\' + GetObjectByName(\'d\').value + \'&m=\' + GetObjectByName(\'m\').value + \'&y=\' + GetObjectByName(\'y\').value + \'&did=\' + GetObjectByName(\'did\').value + \'&dsid=\' + GetObjectByName(\'dsid\').value + \'&diag_awal=\' + GetObjectByName(\'diag_awal\').value + \'&'.MYSID.'\');"'));
		
		if($dsid==0) {
			$doctor_id = 0;
		} else {
			$sqd = "select a.pid from person a inner join doctor_schedule b on (b.pid=a.pid and b.dsid=".$dsid.")";			
			$doctor_id = $base->dbGetOne($sqd);
		}
		
		$sql = "SELECT 	b.* 
				FROM 	person a, doctor_schedule b 
				WHERE 	a.pid=b.pid 
						AND b.pid=".$doctor_id." AND b.did=".$did." AND b.weekday=".$numday."
						AND b.dsid=".$dsid;
		$rs  = $base->dbQuery($sql);
		if($rs->EOF) {
			$tpl->assign('SCETIME','');
		} else {
			$per_duration = $rs->fields['spare_time'];
			$shour = $rs->fields['start_hour'];
			$ehour = $rs->fields['end_hour'];
			$sminu = $rs->fields['start_minute'];
			$eminu = $rs->fields['end_minute'];
			$start_time = mktime($shour,$sminu,0,$m,$day,$y);
			$finish_time = mktime($ehour,$eminu,0,$m,$day,$y);
			
			$minute = $sminu;
			$add_minute = 0;
			$next_time = 0;
			$no = 1;			
			$combo_urut = '<select name="no_urut" id="no_urut">';
			while($next_time < $finish_time)
			{				
				$next_time = mktime($shour,$minute+$add_minute,0,$m,$day,$y);
				$until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$m,$day,$y);
				$jamToPrint = date('H:i',$next_time);				
				$add_minute += $per_duration;
				$pasien = $this->check_slot_time($base,$doctor_id,$did,$next_time,$until_time,$rs->fields['dsid']);				
				#$sqc = "select regpid from regpatient where urutan = " . $no;
				$sqc = "
									SELECT * FROM (
									SELECT a.reg_date, a.dsid, a.urutan
									FROM regpatient_sequence a
										 INNER JOIN regpatient b ON b.regpid=a.regpid
															   AND b.is_inpatient='f'
															   AND b.is_discharged='f'
															   AND a.is_perjanjian='f'
															   AND b.dsid IS NOT NULL
									UNION ALL
									SELECT a.reg_date, a.dsid, a.urutan
									FROM regpatient_sequence a
										 INNER JOIN perjanjian b ON b.peid=a.regpid
															   AND a.is_perjanjian='t'
										 ) x
									WHERE x.dsid=$dsid AND DATE(x.reg_date)=DATE(now())
										  AND x.urutan=$no";
				$rc = $base->dbQuery($sqc);					
				
				if((!$rc->EOF) || ($pasien['func']=='')) $combo_urut .= '';
				else $combo_urut .= '<option value="'.$no.'"> ['.$no.'] '.$jamToPrint.'</option>';
				$no++;
			}
			$combo_urut .= '</select>';			
			$tpl->assign('SCETIME', $combo_urut);
		}
		
        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ _assign_row_list_konsultasi()

    /**
     * Assign the table's rows with the values.
     *
     * @param object $base An instance of Base object.
     * @param object $tpl An instance of TeraTemplate object.
     * @param int $doctor_in Doctor's id.
     *
     * @access private
     * @since 2004/09/09 10:34:19
     */
    function _assign_row_list_konsultasi(&$base, &$tpl, $regpid)
    {
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row_del');
        
        $sql = 'SELECT okid, konsul_date, to_doctor_id, diag_awal,diag_akhir, is_finished, ' .
                    '(SELECT nama FROM list_dokter_perawat ' .
                    'WHERE pid = order_konsul.to_doctor_id) AS name_doctor ' .
               'FROM order_konsul '.
               "WHERE regpid=$regpid ".
               'ORDER BY konsul_date';
        $res = $base->dbQuery($sql);

        if ($res->EOF) {
            $tpl->assign('row');
        }

        $dateparse = new DateParse;

        // Show/hide delete button.
        $sql_notfinished = 'SELECT COUNT(1) FROM order_konsul '.
                           "WHERE regpid = $regpid AND is_finished='f'";
        $count_notfinished = $base->dbgetOne($sql_notfinished);
        if ($count_notfinished == 0) {
            $tpl->assign('row_del', '');
        } else {
            $tpl->assignDynamic('row_del', array(
                'HAPUS' => $base->getLang('Hapus')
            ));
        }

        while (!$res->EOF) {
            // Reformat diagnosa text.
           $diag_lines = nl2br(str_replace(" ","&nbsp;",$res->fields['diag_awal']));
           if($res->fields['is_finished']=='t') $diag_akhir = nl2br($res->fields['diag_akhir']);
           else $diag_akhir="<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";
			
            // Show/hide delete check box and set for row bgcolor.
            $bgcolor = '#FFCC99';
            $chk_del = '';
            if ($res->fields['is_finished'] == 'f') {
                $chk_del = sprintf('<input name="del[]" type="checkbox" value="%d">',
                                   $res->fields['okid']);
                $bgcolor = '#DEE0E0';
            }

            $tpl->assignDynamic('row', array(
                'BGCOLOR'    => $bgcolor,
                'VDATE'      => $dateparse->dbtstamp2string($res->fields['konsul_date']),
                'VTIME'      => $res->userTimeStamp($res->fields['konsul_date'],'H:i'),
                'VTO_DOKTER' => $res->fields['name_doctor'],
                'VDIAGNOSA'  => $diag_lines,
                'VDIAG_AKHIR'  => "<br>
                                  <br><b><u>".$base->getLang('JAWABAN KONSUL')." ( ".$res->fields['name_doctor']." )</u> :</b><br><br>".$diag_akhir,
                'CHK_DEL'    => $chk_del
            ));

            $tpl->parseConcatDynamic('row');
            $res->moveNext();
        }
    }

    // }}}
    // {{{ sub_set_diagnosa()

    /**
     * Set new diagnosa.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @since 2004/09/09 10:34:05
     */
    function sub_set_diagnosa(&$base)
    {
		#echo '<pre>';		
		#print_r($this->P);
		#echo '</pre>';
		#die();
        $from_doctor_id = $this->get_var('from_doctor_id');
        #$to_doctor_id = $this->get_var('to_doctor_id');
		$to_doctor_id = $base->dbGetOne("select pid from doctor_schedule where dsid=".$this->get_var('dsid'));
        $konsul_day = $this->get_var('konsul_day');
        $konsul_time = $this->get_var('konsul_time');
        $diag_awal = $this->get_var('diag_awal');
        $regpid = $this->get_var('regpid');
        $create_id = $_SESSION['userdata']->pid;
		
		$diagnosa_s=$this->get_var('diagnosa_s');
		$tmp_soap=$this->get_var('tmp_soap',0);
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$no_urut = $this->get_var('no_urut');
		$dsid = $this->get_var('dsid',0);
		$to_doctor_id = $base->dbGetOne('select pid from doctor_schedule where dsid='.$dsid);
		$did = $this->get_var('did');
        $SID = MYSID;			
		
		$day=$this->get_var('d');
		if ($day) $m=$this->get_var('m');
		if (!$day) $day=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$day;
		if (!$y) $y=date("Y");
		$tstamp = mktime(date('G'),0,0,$m,$day,$y);
		$tgl_konsul = $y.'-'.$m.'-'.$day;
		$tgl_key = date('d-m-Y',$tstamp);
		$konsul_day = $tgl_key;
		$dates = getdate($tstamp);
		if (!$numday) $numday = $dates['wday'];
				
		if($no_urut==NULL || $no_urut=='')
		{
			die('<script language="javascript">
					alert(\'Empty Schedule Doctor\');
					window.location.replace(\'?mod=konsultasi_soap_outpatient&regpid='.$regpid.'&pid='.$pid.'&d='.$d.'&m='.$m.'&y='.$y.'&did='.$did.'&'.MYSID.'\');
				</script>');
		}		
						
        $exp_day = explode('-', $konsul_day);
        if (count($exp_date) != 3) {
            $exp_day = explode('-', date('d-m-Y'));
        }
        $konsul_day = $exp_day[2] .'-'. $exp_day[1] .'-'. $exp_day[0] . ' ';

        $exp_time = explode(':', $konsul_time);
        if (count($exp_time) != 2) {
            $exp_time = explode(':', date('H:i'));
        }
		
		$sql = "SELECT 	b.* 
				FROM 	person a, doctor_schedule b 
				WHERE 	a.pid=b.pid 
						AND b.pid=".$to_doctor_id." AND b.did=".$did." AND b.weekday=".$numday."
						AND b.dsid=".$dsid;		
		$rs  = $base->dbQuery($sql);
		if($rs->EOF) {					
		} else {
			$per_duration = $rs->fields['spare_time'];
			$shour = $rs->fields['start_hour'];
			$ehour = $rs->fields['end_hour'];
			$sminu = $rs->fields['start_minute'];
			$eminu = $rs->fields['end_minute'];
			$start_time = mktime($shour,$sminu,0,$m,$day,$y);
			$finish_time = mktime($ehour,$eminu,0,$m,$day,$y);
			
			$minute = $sminu;
			$add_minute = 0;
			$next_time = 0;
			$no = 1;			
			while($next_time < $finish_time)
			{
				$next_time = mktime($shour,$minute+$add_minute,0,$m,$day,$y);
				$jamToPrint = date('H:i',$next_time);				
				$add_minute += $per_duration;
				if($no_urut==$no) {
					if(date('H',$next_time) >= 8 && date('H',$next_time) <= 20) // pagi
						$is_malam = 'f';
					else 
						$is_malam = 't';
					$konsul_time = $jamToPrint.':00';
					break;
				}
				$no++;
			}			
		}
						
		if(mktime(0,0,0,$m,$day,$y) == mktime(0,0,0,date('m'),date('d'),date('Y')))
			$is_consul_now = 0;
		else
			$is_consul_now = 1;
			
		$sqp = "SELECT a.name_real, a.addr_str1, a.office_addr, a.office_ph_code, a.office_ph_nr
						, a.workplace, a.ph_code, a.ph_nr1, a.sex, a.date_birth, a.birth_place, a.pid  
				FROM person a RIGHT JOIN regpatient b ON b.pid=a.pid WHERE b.regpid=".@intval($regpid);
		$rp = $base->dbQuery($sqp);
			
		$record = array();
		$record['dsid'] = $this->get_var('dsid');
		$record['doctor_id'] = $to_doctor_id;
		$record['pid'] = @intval($rp->fields['pid']);
		$record['is_inpatient'] = 'f';
		$record['is_icu'] = 'f';
		$record['is_discharged'] = 'f';		
		$record['is_in_dept']  = 'f';
		$record['reg_date']    = "'". $base->db->dbtimestamp($konsul_day . $konsul_time) ."'";
		$record['create_time'] = "'". $base->db->dbtimestamp(time()) ."'";
		$record['create_id']   = $_SESSION['userdata']->pid;		
		$record['status']   = $record['urutan'] = $record['no_urut'] = $this->get_var('no_urut', 0);
		$record['waktu_periksa'] = "'". $base->db->dbtimestamp($y.'-'.$m.'-'.$day.' '.$konsul_time) ."'";
		$record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";	
		$record['is_malam']	= $is_malam;
		$record['is_phone_call'] = 'f';
		$record['is_consul_now'] = $is_consul_now;
		$record['current_dept_nr'] = $this->get_var('did');
		/*
		echo '<pre>';
		print_r($this->P);
		echo '</pre>';
		#die('Under Construction');
		*/
		$sqli = array();
/*	*/	
		$mktime_konsul = mktime(0,0,0,$m,$day,$y);
		$mktime_now = mktime(0,0,0,date('m'),date('d'),date('Y'));
		if($mktime_konsul==$mktime_now) {
			$record['is_perjanjian'] = 'f';
			$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");
			$record['regpid'] = $new_id = $newregpid;		  
			
			$sql = "SELECT * FROM regpatient WHERE regpid=-1";
		} else {			
			$record['peid'] = $base->dbGetOne("select nextval('perjanjian_peid_seq')");	
			$new_id = $record['peid'];
			
			$record['nama'] = $rp->fields['name_real'];
			$record['alamat'] = $rp->fields['addr_str1'];
			$record['telp_kantor'] = $rp->fields['office_ph_code'].' '.$rp->fields['office_ph_nr'];
			$record['nama_kantor'] = $rp->fields['workplace'];
			
			$kday = mktime(0,0,0,$m,$day,$y);
			$kday = date('Y-m-d', $kday);
				
			$record['tgl_janji'] = "'". $base->db->dbtimestamp($kday . ' ' . $konsul_time) ."'";
			$record['did'] = $record['current_dept_nr'];
			$record['telp'] = $rp->fields['ph_code'].' '.$rp->fields['ph_nr1'];						
			$record['sex'] = $record['sex'];			
			$record['date_birth'] = $rp->fields['date_birth'];
			$record['birth_place'] = $rp->fields['birth_place'];			
			$record['tipe_janji'] = 0;
			$record['is_refer'] = 't';
			$sql = "SELECT * FROM perjanjian WHERE 1=2";
		}		
		
		$rs = $base->dbquery($sql);
		$sqli[] = $base->db->getInsertSQL($rs,$record);		
		/*
		echo '<pre>';
		print_r($sqli);
		echo '</pre>';
		die('Under Construction');
		*/
		
        //$konsul_time = $exp_time[0] .':'. $exp_time[1] . ':00';
		//if($VJamAntrian!='') $konsul_time = $VJamAntrian;
        $konsul_date = $konsul_day . $konsul_time;		
		
		
		// START HAEKAL 01 Desember 2007 : teu kapake ma men
		/*
        $sqli[] = sprintf('INSERT INTO order_konsul(from_doctor_id, to_doctor_id, '. 
                       'konsul_date, diag_awal, regpid, create_id, urutan) '.
                       "VALUES(%d, %d, '%s', '%s', %d, %d, %d)",
                       $from_doctor_id, $to_doctor_id, $konsul_date, $diag_awal
					   //,$newregpid
					   //,$regpid
					   , $new_id 
					   ,$create_id, $no_urut);
		*/
		// END HAEKAL 01 Desember 2007 : teu kapake ma men
		
        #$base->dbQuery($sql);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
#$base->db->debug = true;
		foreach ($sqli as $k=>$v)
		{
		  if ($ok) $ok = $base->dbquery($v);
		  else break;		 
		}
		/*------ debug purpose ------*/
		if($base->db->debug)
		{
			$base->db->RollbackTrans();
			die('END OF DEBUG PROCESS : dadan');
		}
		/*------ debug purpose ------*/
		
		if ($ok)
		{
		  $base->db->CommitTrans();
		}
		else
		{
		  $base->kcfg['soft_error'] = false;
		  $this->errmsg = $base->getLang('Kesalahan system: ') . $base->db->errormsg() . " sql: $sql";
		  $base->db->RollbackTrans();		  
		}
			
		$base->kcfg['soft_error'] = false;
		#$base->db->RollbackTrans();
		#die();
		if($tmp_soap==0)
		{
        	echo "<meta http-equiv='refresh' content='0; url=?mod=konsultasi&c_vr={$c_vr}&regpid={$regpid}&stat=finish&diagnosa_s={$diagnosa_s}&diagnosa_o={$diagnosa_o}&diagnosa_a={$diagnosa_a}&diagnosa_p={$diagnosa_p}&bmi={$bmi}&height_2={$height_2}&weight={$weight}&bp={$bp}&pr={$pr}&textarea_2={$textarea_2}set=t&{$SID}'>";
		}
		else
		{
			echo "<meta http-equiv='refresh' content='0; url=?mod=konsultasi_soap_outpatient&c_vr={$c_vr}&regpid={$regpid}&stat=finish&diagnosa_s={$diagnosa_s}&diagnosa_o={$diagnosa_o}&diagnosa_a={$diagnosa_a}&diagnosa_p={$diagnosa_p}&bmi={$bmi}&height_2={$height_2}&weight={$weight}&bp={$bp}&pr={$pr}&textarea_2={$textarea_2}set=t&{$SID}'>";			
		
		}
        //$this->sub_list_konsultasi($base);
    }

    // }}}
    // {{{ sub_answer_diagnosa()

    /**
     * Answer diagnosa from sender.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @since 2004/09/09 10:36:08
     */
    function sub_answer_diagnosa(&$base)
    {
        $tpl = &$base->_get_tpl('konsultasi_order_entry_answer.html');
        $tpl->defineDynamicBlock('row_submit');
        $tpl->defineDynamicBlock('row_edit');
        $okid = $this->get_var('okid');
        $mode = $this->get_var('mode', null);
		$c_vr=$this->get_var('c_vr',0);
		$regpid=$this->get_var('regpid',-1);
		$pid=$this->get_var('pid',-1);
		
		$tpl->assign(array(
			'c_vr'=>$c_vr,
			'regpid'=>$regpid,
			'pid'=>$pid
			));
			
		//print 'C_VR   : ' . $c_vr . '<br>';
		//print 'REGPID : ' . $regpid . '<br>';
		//print 'PID    : ' . $pid . '<br>';

        if ($this->get_var('submit', null) !== null) 
        {
            $finished_day = $this->get_var('finished_day');
            $finished_time = $this->get_var('finished_time');
            $exp_date = explode('-', $finished_day);
            if (count($exp_date) != 3) 
            {
                $exp_date = explode('-', date('d-m-Y'));
            }
            $finished_day = $exp_date[2] .'-'. $exp_date[1] .'-'. $exp_date[0] . ' ';

            $exp_time = explode(':', $finished_time);
            if (count($exp_time) != 2) 
            {
                $exp_time = explode(':', date('H:i'));
            }

            $finished_time = $exp_time[0] .':'. $exp_time[1] . ':00';

            $finished_date = $finished_day . $finished_time;
            $diag_akhir = nl2br($this->get_var('diag_akhir'));
            $is_finished = $this->get_var('is_finished');
            $modify_id = $_SESSION['userdata']->pid;

            $sql = sprintf('UPDATE order_konsul '.
                                "SET diag_akhir ='%s', is_finished = '".$is_finished."', ".
                                "finished_date='%s', modify_id = %d ".
                           'WHERE okid = %d',
                           $diag_akhir, $finished_date, $modify_id, $okid);
            $base->dbQuery($sql);
			
			
				if($c_vr==1)
				{
					die('<script language="javascript">
					window.opener.location.replace(\'?mod=konsultasi_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
				
				}
			
        }

        $sql = 'SELECT a.konsul_date, a.diag_awal, a.diag_akhir, '.
                    'a.is_finished, a.regpid, a.finished_date, b.name_real, '.
                    'b.name_marga, c.pid, '.
                    '(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.modify_id) AS entry_by,'.
                    '(SELECT nama FROM list_dokter_perawat d '.
                    'WHERE d.pid=a.from_doctor_id) AS from_doctor, '.
                    '(SELECT nama FROM list_dokter_perawat d '.
                    'WHERE d.pid=a.to_doctor_id) AS to_doctor, a.to_doctor_id '.
               'FROM order_konsul a, person b, regpatient c '.
               "WHERE (c.regpid = a.regpid AND b.pid = c.pid) AND a.okid=$okid";
        $res = $base->dbQuery($sql);

        $dateparse = new DateParse;
        if ($res->fields['is_finished'] == 'f' || $mode == 'edit') 
        {
            $diag_akhir =  $res->fields['diag_akhir'] ;
            if ($res->fields['is_finished'] == 't') 
            {
              $tpl->assign(array(
                    'EDIT'=> '<input type="button" value="' . $base->getLang('Batal') . '" onclick="edit_cancel();" class="buttons"',
//                  'EDIT_ACT'       => 'edit_cancel();',
                    'VDISP2'		=> 'none',
                ));
            } 
            else 
            {
                $tpl->assign(array(
                      'row_edit' => '',
                      'EDIT'           => '',	
                      'VDISP2'	=> '',
                      'VDISP'		=> 'none',
                      'VDISP3'	=> '',
                      ));
            }
                
            $tpl->assign(array(
                  'VFINISHED_DAY'  =>
                  '<input name="finished_day" type="text" '.
                  'class="textbox" id="finished_day" '.
                  'value="'. date('d-m-Y') .'" size="10">',
                  'VFINISHED_TIME' => '<input name="finished_time" value="'.date('H:i'). '" '.
                  'type="text" class="textbox" size="5">',
                  'VDIAG_AKHIR'    =>
                  '<textarea name="diag_akhir" cols="85" rows="10" '.
                  'style="background-image: url(\'images/garis.gif\'); border: 0px;" id="diag_akhir"' .
                  ">".$diag_akhir."</textarea>"
                  ));
        } 
        else 
        {

          $diag_lines = nl2br(str_replace(" ","&nbsp;",$res->fields['diag_akhir']));
          $tpl->assign(array(
                'EDIT'     => '<input type="button" value="' . $base->getLang('Edit') . '" onclick="edit();" class="buttons">',
//               EDIT_ACT'       => 'edit();',
                'VDIAG_AKHIR'    => $diag_lines,
                //'VDIAG_AKHIR'    => nl2br($res->fields['diag_akhir']),
                'VFINISHED_DAY'  => $dateparse->dbtstamp2string($res->fields['finished_date']),
                'row_submit' =>
                    '<strong><font color="red">'.
                    '***KONSULTASI TELAH SELESAI***'.
                    '</font></strong><br /><br />',
                'VFINISHED_TIME' =>$res->userTimeStamp($res->fields['finished_date'],'H:i'),
                'VDISP2'	=> 'none',
                'VDISP3'	=> 'none',
                'VDISP'		=> '',
                ));
        }

        $diag_lines = nl2br(str_replace(" ","&nbsp;",$res->fields['diag_awal']));
        $tpl->assign(array(
              'TITLE'          => $base->getLang('Diagnosa Konsultasi Pasien'),
              'NO_REG'         => $base->getLang('No. Registrasi'),
              'NAME_PATIENT'   => $base->getLang('Nama Pasien'),
              'ENTRY_BY'      => $res->fields['entry_by'],
              'NAME_REAL'      => $res->fields['name_real'],
              'NAME_FAMILY'    => $res->fields['name_marga'],
              'NO_RM'          => $base->getLang('No. Rekam Medis'),
              'VNOREG'         => $this->get_medical_record_id($res->fields['pid']),
              'NOREG'          => str_pad($res->fields['regpid'], 6, '0', STR_PAD_LEFT),
              'FROM_DOCTOR'    => $res->fields['from_doctor'],
              'TO_DOCTOR'      => $res->fields['to_doctor'],
              'OKID'           => $okid,
              'SID'            => MYSID,
              'TANGGAL'        => $base->getLang('Tanggal'),
              'WAKTU'          => $base->getLang('Waktu'),
              'KONSUL_DAY'     => $dateparse->dbtstamp2string($res->fields['konsul_date']),
              'KONSUL_TIME'    => $res->userTimeStamp($res->fields['konsul_date'],'H:i'),
              'DOCTOR'         => $base->getLang('Dokter'),
              'DIAGNOSA'       => $base->getLang('Diagnosa'),
              'VDIAG_AWAL'     => $diag_lines,
              'SAVE'           => $base->getLang('Simpan'),
              'TUTUP'          => $base->getLang('Tutup'),
			  'Apakah konsultasi ini akan dinyatakan selesai'	=> $base->getLang('Apakah konsultasi ini akan dinyatakan selesai'),
			  'Diagnosa Pengantar Konsul'	=> $base->getLang('Diagnosa Pengantar Konsul'),
			  'Ke'				=> $base->getLang('Ke'),
			  'Dari'			=> $base->getLang('Dari'),
			  'Balas'			=> $base->getLang('Balas'),
			  'FORM BALASAN KONSUL'	=> $base->getLang('FORM BALASAN KONSUL'),
			  'Tanggal Konsultasi'	=> $base->getLang('Tanggal Konsultasi'),
			  'Dokter Konsultan'	=> $base->getLang('Dokter Konsultan'),
			  'Diagnosa Hasil Konsultasi'	=> $base->getLang('Diagnosa Hasil Konsultasi'),
			  'Selesai'			=> $base->getLang('Selesai'),
			  'Belum Selesai'	=> $base->getLang('Belum Selesai'),
			  'batal'			=> $base->getLang('batal'),
			  'doc_id'			=>	$res->fields['to_doctor_id'],
              ));
              $this->tpl = &$tpl;
              
    }

    // }}}
    // {{{ sub_del_konsul_entry()

    /**
     * Delete multiple konsultasi orders.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_del_konsul_entry(&$base)
    {
        $ls_okid = $this->get_var('del', array());
        settype($ls_okid, 'array');

		// BARU Y

		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$tmp_del=$this->get_var('tmp_del',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		

        foreach ($ls_okid as $okid) {
            $sql = sprintf('DELETE FROM order_konsul WHERE okid = %d', $okid);
            $base->dbQuery($sql);
        }
        //echo "<meta http-equiv='refresh' content='0; url=?mod=konsultasi&regpid={$regpid}&{$SID}'>";
        
		if($tmp_del==0)
			$this->sub_list_konsultasi($base);
    	else
			$this->sub_list_konsultasi_soap_outpatient($base);
	}
	
	
	function check_slot_time($base,$doc_id,$did,$next_time,$until_time,$dsid)
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		$max_no_urut = $this->get_max_no_urut($base,$dsid);
		
		$base->db->debug = false;
		
		$sql = "SELECT * FROM (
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
						   AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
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
						   AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				) x";
				#echo $sql."<br><br>\n\n";
		$rs  = $base->dbQuery($sql);
		
		$base->db->debug = false;
		
		$pasien['pid'] = $rs->fields['pid'];
		$pasien['nama_janji'] = $rs->fields['nama'];
		$pasien['peid'] = $rs->fields['peid'];
		$pasien['color'] = '#FFFFFF';
		
		if(!$rs->EOF) // ada pasien
		{
			$pasien['name'] = $rs->fields['nama'];
			$pasien['color'] = '#FFDDDD';
			$pasien['no_urut'] = $rs->fields['no_urut'];
		}
		else
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			#echo $next_time." - ".$now."<br>";
			if($next_time < $now) // waktunya sudah lewat
			{				
				$pasien['func'] = '';
				$pasien['color'] = '#E4E4E4';
			}
			else
			{				
				$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="buttons" onclick="{CLICK}">';
				$pasien['no_urut'] = $max_no_urut + 1;
			}
		}
		#$base->db->debug = true;
		return $pasien;
	}
	
	

    // }}}
}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
