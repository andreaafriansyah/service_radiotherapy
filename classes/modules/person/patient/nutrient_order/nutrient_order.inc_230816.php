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
class nutrient_order extends patient
{
    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Nutrient Order';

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
    function nutrient_order_jalan(&$base, $submenu="")
    {
        if (!defined("BASE_LOADED")) die("Nutrient Order : base class not loaded");

        //run parent's constructor
        parent::Modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            htmldie("nutrient_order: no submenu '$submenu' function");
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
            return $this->sub_list_nutrient_order($base);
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
		$sr = 	'SELECT jmid, tgl_order, tester_id, diagnosa,hsl_diagnosa, is_finished, ' .
                    	'(SELECT nama FROM list_dokter_perawat ' .
                    	'WHERE pid = jangmed_order.tester_id) AS name_doctor ' .
               		'FROM jangmed_order'.
               		"WHERE regpid=$regpid ".
               		'ORDER BY tgl_order';
               		
        	$rr = $base->dbQuery($sr);
		if($rr->EOF){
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
			$diag_lines = nl2br(str_replace(" ","&nbsp;",$rr->fields['diagnosa']));		
			$jmid=$rr->fields['jmid'];			
			if($rr->fields['is_finished']=='t') 
				$diag_akhir = nl2br($rr->fields['hsl_pemeriksaan']);
           		else 
				$diag_akhir="<font color=red><i>(".$base->getLang('Belum ada jawaban / jawaban belum selesai').")</i></font>";
		
			$string_tgl = $d->dbtstamp2string($rr->fields['tgl_order']) . '<br>';
			$string_tgl.= $rr->userTimeStamp($rr->fields['tgl_order'],'H:i');
		
			$string_diag = $rr->fields['name_doctor'] . '<br>';
			$string_diag.= $diag_lines . '<br>';
			$string_diag.=  "<br>
                                  <b><u>".$base->getLang('JAWABAN KONSUL')." ( ".$res->fields['name_doctor']." )</u> :</b><br>".$diag_akhir;		
			/*
				$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=laboratorium_list_order_delete&c_vr=1&locid='.$locid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'600\',\'400\',\'yes\');">';
			
				 <input type="button" name="btnsht3" value="{Konsultasi}" class="buttons" style="display : {VDISP2}" onClick="NewWindow('?mod=nutrient_order&regpid={regp_id}&c_vr=1&pid={p_id}&{SID}','select_formula',1024,850,'yes');" />
			
				$fungsi = '&nbsp;<input type="button" value="Balas" class="Buttons" onclick="NewWindow('?mod=answer_diagnosa&okid=$okid&SID='.MYSID.'');" />';	
			
			*/		
			$hasil_konsul=$rr->fields['is_finished'];
			if($hasil_konsul=='t')
				$none='none';
			else
				$none='';				
			$fungsi = '&nbsp;<input type="button" value="Balas" class="Buttons" style="display:'.$none.'" onclick="NewWindow(\'?mod=nutrient_order&cmd=fill_diagnosa&pid='.$pid.'&regpid='.$regpid.'&c_vr=1&jmid='.$jmid.'&SID='.MYSID.'\',\'balas\',900,600,\'yes\');" />';	
			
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
	
	
    	function sub_list_nutrient_order(&$base)
    	{
			//die();
        	$tpl        = $base->_get_tpl('nutrient_order_list.html');        
		    $diagnosa_s = $this->get_var('diagnosa_s');
    		$diagnosa_o = $this->get_var('diagnosa_o');
    		$diagnosa_a = $this->get_var('diagnosa_a');
    		$diagnosa_p = $this->get_var('diagnosa_p');
    		$weight     = $this->get_var('weight');
    		$height_2   = $this->get_var('height_2');
    		$bmi        = $this->get_var('bmi');
    		$bp         = $this->get_var('bp');
    		$pr         = $this->get_var('pr');
    		$textarea_2 = $this->get_var('textarea_2');
    		$regpid     = (int) $this->get_var('regpid');
        	$pid        = (int) $this->get_var('pid');
    		$c_vr       = $this->get_var('c_vr',0);
    		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
    		if($regpid==0 || $regpid=='')
            {
                die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
            }
	        
            //Disable form
            if($this->is_orderable($base,$regpid)==false)
            {
              $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
              $tpl->assign('VDISPLAY1',' style="display:none"');
              $tpl->assign('VDISPLAY2','');
            }
            else
            {
              $tpl->assign('VMSG','');
              $tpl->assign('VDISPLAY1','');
              $tpl->assign('VDISPLAY2',' style="display:none"');
            }

    		//digunakan untuk menampilkan headernya atau tidak
    		$head_nutrient=$this->get_var('head_nutrient','t');
    		if ($head_nutrient == 'f' )
    		{
                $tpl->defineDynamicBlock('head_nutrient');
                $tpl->assign('head_nutrient','');
    		}
			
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
			'Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu'=>$base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu')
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
    		if ($day) 
    			$m=$this->get_var('m');
    		if (!$day) 
    			$day=date("d");
    		if ($m) 
    			$y=$this->get_var('y');
    		if (!$m) 
    			$m=date("m");
    		if ($y) 
    			$tgl_reg=$y.'-'.$m.'-'.$day;
    		if (!$y) 
    			$y=date("Y");
                
    		$tstamp = mktime(date('G'),0,0,$m,$day,$y);
    		$tgl_key = date('Y-m-d',$tstamp);
    		$dates = getdate($tstamp);
		
    		if (!$numday) 
    			$numday = $dates['wday'];
    		$tgls .= "<select name=\"d\" class=\"textbox\" onChange=\"window.location.replace('?mod=nutrient_order&regpid=".$regpid."&pid=".$pid."&d=' + GetObjectByName('d').value + '&m=' + GetObjectByName('m').value + '&y=' + GetObjectByName('y').value + '&did=' + GetObjectByName('did').value + '&dsid=' + GetObjectByName('dsid').value + '&diag_awal=' + GetObjectByName('diag_awal').value + '&".MYSID."');\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
    		$tgls .= "<select name=\"m\" class=\"textbox\" >\r\n".dateparse::get_combo_option_month($m)."</select>&nbsp;-&nbsp;\r\n";
    		$tgls .= "<select name=\"y\" class=\"textbox\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    	
    		$tpl->assign(array(
    			'TGL'			=> $tgls,
    		));

    		if($stat=="finish"){
      			$msg="<br><h3><i><font color=red>".$base->getLang('Data Anda sudah masuk kedalam sistem')." ....</i></h3><b>".$base->getLang('Anda bisa menutup kembali halaman formulir ini dengan menekan tombol')." \"".$base->getLang('Tutup')."\", ".$base->getLang('Terima kasih')."</b><br />&nbsp;<br /><br></font>";
      			$disable="disabled";
    	  		$add_btn = '<input type="button" value="'.$base->getLang('tambah').'" class="buttons" onclick="document.location=\'?mod=nutrient_order&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';">';
    		}else{
      			$msg="";
      			$disable="";
    		} 

		// Departemen combo box.
		//$sql = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal, 0 as did) ".
       		//	'UNION SELECT name_formal,did '.
       		//	'FROM department '.
       		//'WHERE did NOT IN(17,5,15) '.
		//   	'WHERE dept_type = 0 AND did=61 '.		   	
       		//	'ORDER BY name_formal DESC';//echo $sql."<br>";
		//$res = $base->dbQuery($sql);

		// dibwh ini onclick lama/deprecated.
		//$onclick = "onChange=\"window.location.replace('?mod=nutrient_order&did='+did.options[did.selectedIndex].value+'&".
		//           "to_doctor_id='+to_doctor_id.options[to_doctor_id.selectedIndex].value+'&".
		//           "regpid=$regpid&pid=$pid&addnew=t&diag_awal='+ document.all('diag_awal',0).value +'&".MYSID."');\" $disable";
		//$onclick = "onchange=\"change_dept();\"";
		//$tpl->assign('LS_DEPT', $res->getMenu2('did',$did,false,false,0,"class=\"textbox\" $onclick"));
		//$base->db->debug = true;
		$sql = "SELECT a.*,c.name_real,c.name_marga, 
       			(SELECT nama FROM list_dokter_perawat e 
       				WHERE e.pid=a.doctor_id) AS nama_dokter 
       			FROM regpatient a,person c 
       			WHERE a.regpid='{$regpid}' AND a.pid=c.pid";
		$res = $base->dbQuery($sql);
		
		// cek effectif hcid -- kelas bayi atau titipan atau tidak
		$hcid = $this->get_patient_default_hcid($base,$regpid);		
		$sql_cb = "select class_name,hcid from hotel_class order by urutan,hcid";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbkelas = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'class="textbox"');
		
		$sql_ada = "SELECT COUNT(1) FROM jangmed_order WHERE regpid = '$regpid'";
		$count_ada = $base->dbgetOne($sql_ada);
				
		if($count_ada > 0){
			$vdisp = ($this->get_var('addnew','t')=='t')?'':'none';
			$add_btn = ($this->get_var('addnew')=='t')?'':'<input type="button" value="'.$base->getLang('FORMULIR ISIAN KONSUL').'" class="buttons" onclick="document.location=\'?mod=nutrient_order&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&diagnosa_a='.$diagnosa_a.'&regpid='.$regpid.'&pid='.$pid.'&addnew=t&'.MYSID.'\';">';
		}
        
		$tpl->assign(array(
        'TITLE'          => $base->getLang('Formulir Rujukan Konsul'),
        'MESSAGE'        => $msg,
        'VDISP'		 =>  $vdisp,
        'DISABLE'        => $disable,
        'ADDNEW'	 => $add_btn,
        'TEXT_DAWAL'	 => $this->get_var('diag_awal'),            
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
		'VCMBKELAS'		 => $cmbkelas,
        'DID' 		 => $res->fields['current_dept_nr'],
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
		//COMBO DOKTER		
		$sql = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b 
			WHERE a.empid = b.empid AND b.did = 61 AND a.is_discharged = 'f' 
			 ORDER BY nama";		
		$res = $base->dbQuery($sql);
		//$tpl->assign('LS_DOCTOR',$res->getMenu2('dsid',$dsid,true,false,0,'class="textbox" onChange="window.location.replace(\'?mod=nutrient_order&regpid='.$regpid.'&pid='.$pid.'&d=\' + GetObjectByName(\'d\').value + \'&m=\' + GetObjectByName(\'m\').value + \'&y=\' + GetObjectByName(\'y\').value + \'&did=\' + GetObjectByName(\'did\').value + \'&dsid=\' + GetObjectByName(\'dsid\').value + \'&diag_awal=\' + GetObjectByName(\'diag_awal\').value + \'&'.MYSID.'\');"'));
		$tpl->assign('LS_DOCTOR',$res->getMenu2('to_doctor_id',$dsid,true,false,0,'class="textbox" '));
	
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
			while($next_time < $finish_time){
				$next_time = mktime($shour,$minute+$add_minute,0,$m,$day,$y);
				$jamToPrint = date('H:i',$next_time);				
				$add_minute += $per_duration;
				$pasien = $this->check_slot_time($base,$doctor_id,$did,$next_time,$until_time,$rs->fields['dsid']);
				$sqc = "select regpid from regpatient where urutan = " . $no;
				$rc = $base->dbQuery($sqc);					
				if(!$rc->EOF) 
					$combo_urut .= '';
				else 
					$combo_urut .= '<option value="'.$no.'">'.$jamToPrint.'</option>';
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
    	//$base->db->debug = true;
        $tpl->defineDynamicBlock('row');
        //$tpl->defineDynamicBlock('row_del');
        
        $sql = "SELECT jmid, tgl_order, 
        	diagnosa,
        	hsl_pemeriksaan, 
        	tgl_selesai,
        	is_finished,
                   (SELECT nama FROM list_dokter_perawat 
                   WHERE pid = jangmed_order.tester_id) AS name_doctor 
               FROM jangmed_order
               WHERE  did=(SELECT did FROM department WHERE dept_code='gizi') AND regpid=$regpid 
               ORDER BY tgl_order";
        $res = $base->dbQuery($sql);

        if ($res->EOF) {
            	$tpl->assign('row');
        }
        $dateparse = new DateParse;
        // Show/hide delete button.
        /*$sql_notfinished = 'SELECT COUNT(1) FROM jangmed_order '.
                           "WHERE regpid = $regpid AND is_finished='f'";
        $count_notfinished = $base->dbgetOne($sql_notfinished);
        if ($count_notfinished == 0) {
            	$tpl->assign('row_del', '');
        } else {
            	$tpl->assignDynamic('row_del', array(
                	'HAPUS' => $base->getLang('Hapus')
            	));
        }*/

        while (!$res->EOF) {
            // Reformat diagnosa text.
           $diagnosa = nl2br(str_replace(" ","&nbsp;",$res->fields['diagnosa']));
           //echo "IS FINISHED = ".$res->fields['is_finished']."<br>";
           if($res->fields['is_finished']=='t') 
           	$hsl_pemeriksaan = nl2br($res->fields['hsl_pemeriksaan']);
           else 
           	$hsl_pemeriksaan="<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";
			
            // Show/hide delete check box and set for row bgcolor.
            $bgcolor = '#FFCC99';
            $chk_del = '';
            if ($res->fields['is_finished'] != 't') 
						{
                $chk_del = sprintf('<input name="del[]" type="checkbox" value="%d">',
                                   $res->fields['jmid']);
                $bgcolor = '#DEE0E0';
            }

            $tpl->assignDynamic('row', array(
            'BGCOLOR'    => $bgcolor,
            'VDATE'      => $dateparse->dbtstamp2string($res->fields['tgl_order']),
            'VTIME'      => $res->userTimeStamp($res->fields['konsul_date'],'H:i'),
            'VTO_DOKTER' => $res->fields['name_doctor'],
            'VDIAGNOSA'  => $diagnosa,
            'VDIAG_AKHIR'  => "<br>
            <br><b><u>".$base->getLang('JAWABAN KONSUL')." ( ".$res->fields['name_doctor']." )</u> :</b><br><br>".$hsl_pemeriksaan,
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
	
    function sub_set_diagnosa(&$base)  /* Edit By Zuly */
    {
				#$base->db->debug = true;
        	$from_doctor_id = $this->get_var('from_doctor_id');
        	
        	$konsul_day = $this->get_var('konsul_day');
        	$konsul_time = $this->get_var('konsul_time');
        	$diag_awal = $this->get_var('diag_awal');
        	$regpid = $this->get_var('regpid');
        	$hcid = $this->get_var('hcid',0);
        	$create_id = $_SESSION['userdata']->pid;
        	
        	$to_doctor_id = $this->get_var('to_doctor_id');
		//echo"TO DOKTOR = $to_doctor_id ";
		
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
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        	//$pid = (int) $this->get_var('pid');
        	$pid = $this->get_var('pid');
        	//print($pid);
		$no_urut = $this->get_var('no_urut');
		$dsid = $this->get_var('dsid',0);
		//$to_doctor_id = $base->dbGetOne('select pid from doctor_schedule where dsid='.$dsid);
		//$to_doctor_id = $pid;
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
        	$exp_day = explode('-', $konsul_day);
        	if (count($exp_date) != 3) {
            		$exp_day = explode('-', date('d-m-Y'));
        	}
        	$konsul_day = $exp_day[2] .'-'. $exp_day[1] .'-'. $exp_day[0] . ' ';

        	$exp_time = explode(':', $konsul_time);
        	if (count($exp_time) != 2) {
            		$exp_time = explode(':', date('H:i'));
        	}
		//$base->db->debug = true;
		/*$sql = "SELECT 	b.* 
			FROM 	person a, doctor_schedule b 
			WHERE 	a.pid=b.pid 
			AND b.pid=".$pid." 
			AND b.did=".$did." 
			AND b.weekday=".$numday."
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
					$konsul_time = $jamToPrint.':00';
					break;
				}
				$no++;
			}			
		}*/

        //$konsul_time = $exp_time[0] .':'. $exp_time[1] . ':00';
		//if($VJamAntrian!='') $konsul_time = $VJamAntrian;
        $konsul_date = $konsul_day . $konsul_time;		
	//	$base->db->debug = true;				
        $sql = "INSERT INTO jangmed_order(tester_id, diagnosa, regpid, create_id, hcid, did,from_doctor_id )
		VALUES($to_doctor_id, '$diag_awal', $regpid, $create_id, $hcid, $did, $from_doctor_id)";
		
        $base->dbQuery($sql);
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('D.E.B.U.G.');
		}
				
		$base->kcfg['soft_error'] = false;
		
        //die();
        //echo "<meta http-equiv='refresh' content='0; url=?mod=nutrient_order&c_vr={$c_vr}&regpid={$regpid}&stat=finish&diagnosa_s={$diagnosa_s}&diagnosa_o={$diagnosa_o}&diagnosa_a={$diagnosa_a}&diagnosa_p={$diagnosa_p}&bmi={$bmi}&height_2={$height_2}&weight={$weight}&bp={$bp}&pr={$pr}&textarea_2={$textarea_2}set=t&{$SID}'>";
        echo "<meta http-equiv='refresh' content='0; url=?mod=nutrient_order&regpid={$regpid}&{$SID}'>";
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
	 
	function sub_cek_tarif_tdk_gizi($base)
	{
		$regpid=$this->get_var('regpid');
		$tdk_sel = $this->get_var('tdk_name');
		
        $jmid = $this->get_var('jmid');
		$hcid = $base->dbgetone('SELECT hcid FROM jangmed_order WHERE jmid = '.$jmid);
		
		$sql = $base->dbGetOne("SELECT (tarif_tdk)::INT as tarif FROM poly_tdk_tarif 
						WHERE ptiid={$tdk_sel} AND hcid={$hcid}");
		
		die($sql);
	}
	 
    function sub_answer_diagnosa(&$base)
    {
		#$base->db->debug = true;
		//die();
        $tpl = &$base->_get_tpl('nutrient_order_answer_new.html');
        $tpl->defineDynamicBlock('row_submit');
        $tpl->defineDynamicBlock('row_edit');
        $jmid = $this->get_var('jmid');
		$tester_id = $this->get_var('tester_id');
        $mode = $this->get_var('mode', null);
		$tdk_sel = $this->get_var('tdk_name');
		$nasi_pagi = $this->get_var('nasi_pagi');
		$nasi_siang = $this->get_var('nasi_siang');
		$nasi_malam = $this->get_var('nasi_malam');
        $telur_pagi = $this->get_var('telur_pagi');
		$telur_siang = $this->get_var('telur_siang');
		$telur_malam = $this->get_var('telur_malam');
		$sayuran_pagi = $this->get_var('sayuran_pagi');
		$sayuran_siang = $this->get_var('sayuran_siang');
		$sayuran_malam = $this->get_var('sayuran_malam');
        $minyak_pagi = $this->get_var('minyak_pagi');
		$minyak_siang = $this->get_var('minyak_siang');
		$minyak_malam = $this->get_var('minyak_malam');
		$gula_pagi = $this->get_var('gula_pagi');
		$pepaya_siang = $this->get_var('pepaya_siang');
		$pisang_malam = $this->get_var('pisang_malam');
        $pukul10 = $this->get_var('pukul10');
		$pukul16 = $this->get_var('pukul16');
		$gizi_idd = $this->get_var('gizi_idd');
		
		
		$c_vr=$this->get_var('c_vr',0);
		$regpid=$base->dbGetOne("SELECT regpid FROM jangmed_order WHERE jmid={$jmid}");
		$pid=$this->get_var('pid',-1);
		
				$tpl->assign(array(
					'c_vr'=>$c_vr,
					'regpid'=>$regpid,
					'JMID'=>$jmid,
					'pid'=>$pid
				));	
				
				//die();				

		// ambil hcid dari hcid yang sudah dipilid di orderan
		$hcid = $base->dbGetOne("SELECT hcid FROM jangmed_order WHERE jmid={$jmid}");
		
        if ($this->get_var('a', null) !== null) 
        {				
            	$finished_day = $this->get_var('finished_day');
            	$finished_time = $this->get_var('finished_time');
				$tester_id = $this->get_var('tester_id');
            	$exp_date = explode('-', $finished_day);
            	if (count($exp_date) != 3) {
                	$exp_date = explode('-', date('d-m-Y'));
            	}
            	$finished_day = $exp_date[2] .'-'. $exp_date[1] .'-'. $exp_date[0] . ' ';

            	$exp_time = explode(':', $finished_time);
            	if (count($exp_time) != 2) {
                	$exp_time = explode(':', date('H:i'));
            	}

            	$finished_time = $exp_time[0] .':'. $exp_time[1] . ':00';
            	$finished_date = $finished_day . $finished_time;
            	
            	$diag_akhir = ($this->get_var('diag_akhir'));
            	$is_finished = $this->get_var('is_finished');
            	$modify_id = $_SESSION['userdata']->pid;
				
            	$sql = sprintf('UPDATE jangmed_order '.
                                "SET hsl_pemeriksaan ='%s', 
								is_finished = '".$is_finished."', ".
                                "tgl_selesai='%s', modify_id = %d, tester_id = '".$tester_id."'".'WHERE jmid ='.$jmid,
                           $diag_akhir, $finished_date, $modify_id,$modify_id, $jmid);
					//	   echo "$sql";
				//die();
            	$ok = $base->dbQuery($sql);
				
				$doc_id = $base->dbGetOne("SELECT tester_id FROM jangmed_order WHERE jmid={$jmid}");				
						
				$fgid = $base->dbgetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = ".$regpid);		
				if($fgid < 1) $fgid = 1;		
				$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$doc_id);
				
				
				if($tdk_sel != '') 
				{
					$pttid = $base->dbGetOne("SELECT pttid FROM poly_tdk_tarif 
											  WHERE ptiid={$tdk_sel} AND 
											  		fgid = ".$fgid." AND 
													hcid = ".$hcid." AND 
													ttid = ".$ttid);				
				}
				
				$regpid_v = $base->dbGetOne("SELECT regpid FROM jangmed_order WHERE jmid={$jmid}");
			if ($gizi_idd ==''){
				if (($nasi_pagi!='') ||	($nasi_siang !='') || ($nasi_malam !='') || ($telur_pagi !='') || ($telur_siang !='') || ($telur_malam !='') ||
					 ($sayuran_pagi !='') || ($sayuran_siang !='') || ($sayuran_malam !='') || ($minyak_pagi !='') || ($minyak_siang !='') || ($minyak_malam !='') ||
					 ($gula_pagi !='') || ($pepaya_siang !='') || ($pisang_malam !='') || ($pukul10 !='') || ($pukul16 !='')) {
					 $gizi_id = @intval($base->dbgetone('SELECT MAX(gizi_id) FROM gizi')) + 1;
					 $sql_gizi = "INSERT INTO gizi (gizi_id,jmid,nasi_pagi,telur_pagi,sayuran_pagi,minyak_pagi,tambahan_pagi,nasi_siang,telur_siang,sayuran_siang,minyak_siang,tambahan_siang,nasi_malam,telur_malam,sayuran_malam,minyak_malam,tambahan_malam,pukul_10,pukul_16,create_time,create_id,modify_id,modify_time) VALUES ({$gizi_id},{$jmid},'{$nasi_pagi}','{$telur_pagi}','{$sayuran_pagi}','{$minyak_pagi}','{$gula_pagi}','{$nasi_siang}','{$telur_siang}','{$sayuran_siang}','{$minyak_siang}','{$pepaya_siang}','{$nasi_malam}','{$telur_malam}','{$sayuran_malam}','{$minyak_malam}','{$pisang_malam}','{$pukul10}','{$pukul16}',now(),{$modify_id},{$modify_id},now())";
					// die($sql_gizi);
					$ok = $base->dbQuery($sql_gizi);
					 
					 }
				}else {
					$sql_gizi = "UPDATE gizi SET nasi_pagi='{$nasi_pagi}',telur_pagi='{$telur_pagi}',sayuran_pagi='{$sayuran_pagi}',minyak_pagi='{$minyak_pagi}',
					tambahan_pagi='{$gula_pagi}',nasi_siang='{$nasi_siang}',telur_siang='{$telur_siang}',sayuran_siang='{$sayuran_siang}',minyak_siang='{$minyak_siang}',
					tambahan_siang='{$pepaya_siang}',nasi_malam='{$nasi_malam}',telur_malam='{$telur_malam}',sayuran_malam='{$sayuran_malam}',minyak_malam='{$minyak_malam}',
					tambahan_malam='{$pisang_malam}',pukul_10='{$pukul10}',pukul_16='{$pukul16}',modify_id='{$modify_id}',modify_time=now() WHERE gizi_id = {$gizi_idd}";
					//die($sql_gizi);
					$ok = $base->dbQuery($sql_gizi);
				}
			
				if(($tdk_sel != '') && ($is_finished=='t'))
				{
					$sql_tdk ="INSERT INTO patient_tindakan (regpid,tgl_tindakan,doctor_id,ptiid,diagnosa,modify_id,modify_time,create_id,create_time,pttid,jumlah,jmid,paket_id)
					VALUES ({$regpid_v},now(),{$doc_id},{$tdk_sel},'{$diag_akhir}',{$modify_id},now(),{$modify_id},now(),{$pttid},1,{$jmid},0)";
					$ok = $base->dbQuery($sql_tdk);
				}
				//$sql = "";
			//die();			
		if($ok){
			/*die('<script language="javascript">
			window.opener.location.replace(\'?mod=nutrient_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
			window.close();
			</script>');*/
			die('<script language="javascript">
			window.close();
			</script>');
		}
			
        }
	//$base->db->debug = true;
        $sql = "SELECT  a.berat_badan,a.tinggi_badan,a.tgl_order, 
						a.diagnosa, 
						a.hsl_pemeriksaan, 
                    	a.is_finished, 
                    	a.regpid, 
                    	a.tgl_selesai, 
                    	b.name_real,
                    	b.name_marga, 
                    	c.pid,a.did,
                    	(SELECT name_real FROM person d WHERE d.pid=a.modify_id) AS entry_by,
                    	(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.from_doctor_id) AS from_doctor,
                    	(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.tester_id) AS to_doctor
						,a.tester_id,b.addr_str1,AGE(b.date_birth) AS age
               	FROM jangmed_order a, person b, regpatient c
               	WHERE c.regpid = a.regpid AND b.pid = c.pid AND a.jmid=$jmid ";
        $res = $base->dbQuery($sql);
        #echo"<pre>";
	#print_r($res->fields);
	#echo"</pre>";
			//	echo ("<pre>  $sql </pre> " );
		$tdk_or = $base->dbGetOne("SELECT a.ptiid FROM patient_tindakan a,jangmed_order b WHERE a.jmid=b.jmid AND a.regpid=b.regpid AND a.regpid={$res->fields['regpid']} AND b.did={$res->fields['did']}");
		
		//Status bayar
		$status_byr='';
		if($tdk_or!='')
		{
			$status_byr = $base->dbGetOne("SELECT a.bpid FROM bill_patient_row a,patient_tindakan b,jangmed_order c WHERE a.regpid=b.regpid AND a.regpid=c.regpid AND a.bill_id=b.ptid AND a.regpid={$res->fields['regpid']} AND c.did={$res->fields['did']} AND a.base_id = b.ptiid AND b.jmid=c.jmid AND a.base_id={$tdk_or}");
		}
		
		if($status_byr == '') 
		{
			$dis = "";
			$bayar = '';
		}
		else
		{
			$dis = "disabled";
			$bayar = $base->getLang('Sudah Dibayar');
		}
		
		$sql_tdk = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a,poly_tdk_list_sub b,poly_tdk_sub c WHERE b.ptiid = a.ptiid AND c.ptsid = b.ptsid AND c.did={$res->fields['did']}";
        $rs_tdk = $base->dbQuery($sql_tdk);
		$tdk_drop  = $rs_tdk->getMenu2('tdk_name',$tdk_or,true,false,0,'class=textbox style="width:225" '.$dis.' ');
		$dateparse = new DateParse;
		//buat nampilin menu di table gizi
		$sql_gizi = "SELECT * FROM gizi WHERE jmid =$jmid";
		$ress =$base->dbQuery($sql_gizi);
        //echo "IS FINIH =". $res->fields['is_finished'];
				
        if ($res->fields['is_finished'] == 'f' || $res->fields['is_finished'] == "" || $mode == 'edit') 
				{
        	//echo"kesisni 1";
            	$diag_akhir =  $res->fields['hsl_pemeriksaan'] ;
            	#echo $diag_akhir;
            	if ($res->fields['is_finished'] == 't') {
              		$tpl->assign(array(
                    		'EDIT'=> '<input type="button" value="' . $base->getLang('Batal') . '" onclick="edit_cancel();" class="buttons"',
												'PRINT'=> '<input type="button" value="' . $base->getLang('Print') . '" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$jmid.'&'.MYSID.'\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();" class="buttons"',
				//'EDIT_ACT'       => 'edit_cancel();',
                    		'VDISP2'		=> 'none',
                	));
					} 
        	else 
					{
								$tpl->assign(array(
                      		'row_edit' => '',
                      		'EDIT'           => '',	
													'PRINT'		=>	'',
                      		'VDISP2'	=> '',
                      		'VDISP'		=> 'none',
                      		'VDISP3'	=> '',
                	));
					}
                
        	$tpl->assign(array(
                  	'VFINISHED_DAY'  => '<input name="finished_day" type="text" '.'class="textbox" id="finished_day" '.
                  	'value="'. date('d-m-Y') .'" size="10">',
                  	'VFINISHED_TIME' => '<input name="finished_time" value="'.date('H:i'). '" '.
                  	'type="text" class="textbox" size="5">',
                  	'VDIAG_AKHIR'    =>'<textarea name="diag_akhir" cols="85" rows="10" '.' id="diag_akhir"' .">".$diag_akhir."</textarea>",
										'VFINISHYES'	=> ($res->fields['is_finished']=='t') ? ' checked="checked" ':'' ,
										'VFINISHNO'	=> ($res->fields['is_finished']!='t') ? ' checked="checked" ':'' ,
                  ));
        } 
        else {
        	//echo"kesisni 2";
          	$diag_lines = nl2br(str_replace(" ","&nbsp;",$res->fields['hsl_diagnosa']));
          	$tpl->assign(array(
                	'EDIT'     => '<input type="button" value="' . $base->getLang('Edit') . '" onclick="edit();" class="buttons">',
									'PRINT'=> '<input type="button" value="' . $base->getLang('Print') . '" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$jmid.'&'.MYSID.'\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();" class="buttons"',
			// EDIT_ACT'       => 'edit();',
                	'VDIAG_AKHIR'    => $diag_lines,
                	//'VDIAG_AKHIR'    => nl2br($res->fields['diag_akhir']),
                	'VFINISHED_DAY'  => $dateparse->dbtstamp2string($res->fields['tgl_selesai']),
                	'row_submit' =>
                    	'<strong><font color="red">'.
                    	'***KONSULTASI TELAH SELESAI***'.
                    	'</font></strong><br /><br />',
                	'VFINISHED_TIME' =>$res->userTimeStamp($res->fields['tgl_selesai'],'H:i'),
                	'VDISP2'	=> 'none',
                	'VDISP3'	=> 'none',
                	'VDISP'		=> '',
                	'VDIAG_AKHIR'    =>'<textarea name="diag_akhir" cols="85" rows="10" '.'id="diag_akhir"' .">".$diag_akhir."</textarea>",
									'VFINISHYES'	=> ($res->fields['is_finished']=='t') ? ' checked="checked" ':'' ,
									'VFINISHNO'	=> ($res->fields['is_finished']!='t') ? ' checked="checked" ':'' ,
		));
        }

        $diag_lines = (str_replace(" ","&nbsp;",$res->fields['diagnosa']));
        $tpl->assign(array(
				
              'TITLE'          => $base->getLang('Diagnosa Konsultasi Pasien'),
              'NO_REG'         => $base->getLang('No. Registrasi'),
              'NAME_PATIENT'   => $base->getLang('Nama Pasien'),
              'ENTRY_BY'      => $res->fields['entry_by'],
              'NAME_REAL'      => $res->fields['name_real'],
              'NAME_FAMILY'    => $res->fields['name_marga'],
              'NO_RM'          => $base->getLang('No. Rekam Medis'),
              'VNOREG'         => $this->get_medical_record_id($res->fields['pid']),
              'NOREG'          => $this->get_admit_id($res->fields['regpid']),
              'FROM_DOCTOR'    => $res->fields['from_doctor'],
              'TO_DOCTOR'      => $res->fields['to_doctor'],
			  'VALAMAT'		   => $res->fields['addr_str1'],
			  'VUMUR'		   => $res->fields['age'],
			  'VNASI_PAGI'     => $ress->fields['nasi_pagi'],
              'VNASI_SIANG'    => $ress->fields['nasi_siang'],
			  'VNASI_MALAM'    => $ress->fields['nasi_malam'],
			  'VTELUR_PAGI'    => $ress->fields['telur_pagi'],
			  'VTELUR_SIANG'   => $ress->fields['telur_siang'],
			  'VTELUR_MALAM'   => $ress->fields['telur_malam'],
              'VSAYURAN_PAGI'  => $ress->fields['sayuran_pagi'],
			  'VSAYURAN_SIANG' => $ress->fields['sayuran_siang'],
			  'VSAYURAN_MALAM' => $ress->fields['sayuran_malam'],
			  'VMINYAK_PAGI'   => $ress->fields['minyak_pagi'],
			  'VMINYAK_SIANG'  => $ress->fields['minyak_siang'],
			  'VMINYAK_MALAM'  => $ress->fields['minyak_malam'],
              'VGULA_PAGI'     => $ress->fields['tambahan_pagi'],
			  'VPEPAYA_SIANG'  => $ress->fields['tambahan_siang'],
			  'VPISANG_MALAM'  => $ress->fields['tambahan_malam'],
			  'VPUKUL10'	   => $ress->fields['pukul_10'],
			  'VPUKUL16'	   => $ress->fields['pukul_16'],
			  'GIZI_ID'		   => $ress->fields['gizi_id'],
			  'VBERAT_BADAN'   => ($res->fields['berat_badan']=='')?'0':$res->fields['berat_badan'],
			  'VTINGGI_BADAN'  => ($res->fields['berat_tinggi']=='')?'0':$res->fields['tinggi_badan'],
              'OKID'           => $jmid,
              'Dari'           => $res->fields['entry_by'],
              'SID'            => MYSID,
              'TANGGAL'        => $base->getLang('Tanggal'),
              'WAKTU'          => $base->getLang('Waktu'),
              'KONSUL_DAY'     => $dateparse->dbtstamp2string($res->fields['tgl_order']),
              'KONSUL_TIME'    => $res->userTimeStamp($res->fields['tgl_order'],'H:i'),
              'DOCTOR'         => $base->getLang('Dokter'),
              'DIAGNOSA'       => $base->getLang('Diagnosa'),
              'VDIAG_AWAL'     => $diag_lines,
			  'UMUR'		   => $base->getLang('Umur'),
              'SAVE'           => $base->getLang('Simpan'),
			  'TINGGI_BADAN'   => $base->getLang('Tinggi Badan'),
			  'BERAT_BADAN'     => $base->getLang('Berat Badan'),
			  'ALAMAT'         => $base->getLang('Alamat'),
              'TUTUP'          => $base->getLang('Tutup'),
			  'PAGI'           => $base->getLang('Pagi'),
			  'SIANG'		   => $base->getLang('Siang'),
			  'MALAM'		   => $base->getLang('Malam'),
			  'PUKUL10'        => $base->getLang('Pukul 10'),
              'PUKUL16'        => $base->getLang('Pukul 16'),
			  'NASI_PAGI'      => $base->getLang('Nasi'),
			  'NASI_SIANG'	   => $base->getLang('Nasi'),
			  'NASI_MALAM'     => $base->getLang('Nasi'),
			  'TELUR_PAGI'     => $base->getLang('Telur'),
              'TELUR_SIANG'    => $base->getLang('Telur'),
			  'TELUR_MALAM'    => $base->getLang('Telur'),
			  'SAYURAN_PAGI'   => $base->getLang('Sayuran'),
			  'SAYURAN_SIANG'  => $base->getLang('Sayuran'),
			  'SAYURAN_MALAM'  => $base->getLang('Sayuran'),
              'GULA_PAGI'      => $base->getLang('Gula Pasir'),
			  'PEPAYA_SIANG'   => $base->getLang('Pepaya'),
			  'PISANG_MALAM'   => $base->getLang('Pisang'),
			  'MINYAK_PAGI'    => $base->getLang('Minyak'),
			  'MINYAK_SIANG'   => $base->getLang('Minyak'),
			  'MINYAK_MALAM'   => $base->getLang('Minyak'),
              'PUKUL16'        => $base->getLang('Pukul 16'),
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
			  'Batal'			=> $base->getLang('Batal'),
			  'DOCID'		=>	$res->fields['tester_id'],
			  'HCID'		=> $hcid,
			  'ID'			=>	$jmid,
			  'TDK_LIST'			=> $base->getLang('Tindakan'),
			  'VTDK_LIST'		=> $tdk_drop,
			  'STAT_BYR'			=> $bayar,
			  'tester_id'			=> $tester_id,
              ));
              $this->tpl = &$tpl;
              
    }

     /**
     * Fill diagnosa from sender.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @since 2007/11/02 10:36:08
     */
    function sub_fill_diagnosa(&$base)
    {
        $tpl = &$base->_get_tpl('nutrient_order_fill.html');
        $tpl->defineDynamicBlock('row_submit');
        $tpl->defineDynamicBlock('row_edit');
        $jmid = $this->get_var('jmid');
		$tester_id = $this->get_var('tester_id');
        $mode = $this->get_var('mode', null);
		$c_vr=$this->get_var('c_vr',0);
		$regpid=$this->get_var('regpid',-1);
		//echo "$regpid<br>";
		
		$pid=$this->get_var('pid',-1);
		$tdk_sel = $this->get_var('tdk_name');
		
		
		$tpl->assign(array(
			'c_vr'=>$c_vr,
			'regpid'=>$regpid,
			'JMID'=>$jmid,
			'pid'=>$pid
		));		
		$submit = $this->get_var('submit1');
					

        if ($this->get_var('submit', null) !== null) 
        {	
				$submit = $this->get_var('submit');
				$finished_day = $this->get_var('finished_day');
            	$finished_time = $this->get_var('finished_time');
            	$exp_date = explode('-', $finished_day);
            	if (count($exp_date) != 3) {
                	$exp_date = explode('-', date('d-m-Y'));
            	}
            	$finished_day = $exp_date[2] .'-'. $exp_date[1] .'-'. $exp_date[0] . ' ';

            	$exp_time = explode(':', $finished_time);
            	if (count($exp_time) != 2) {
                	$exp_time = explode(':', date('H:i'));
            	}

            	$finished_time = $exp_time[0] .':'. $exp_time[1] . ':00';
            	$finished_date = $finished_day . $finished_time;
            	
            	$diag_akhir = ($this->get_var('diag_akhir'));
            	$diag_awal = ($this->get_var('diag_awal'));
            	$is_finished = $this->get_var('is_finished');
            	$referrer_name = $this->get_var('referrer_name');
            	$modify_id = $_SESSION['userdata']->pid;
													
				
            	$sql = sprintf('UPDATE jangmed_order '.
                                "SET hsl_pemeriksaan ='%s', 
								diagnosa = '%s',is_finished = '".$is_finished."', ".
                                "tgl_selesai='%s', modify_id = %d, tester_id = '".$tester_id."'".
                           'WHERE jmid ='.$jmid,
                           $diag_akhir, $diag_awal, $finished_date, $modify_id,$modify_id, $jmid);
					//die($sql);
            	$base->dbQuery($sql);
	
							//cek no regpid 
				$sql_regpid = "SELECT regpid FROM jangmed_order WHERE jmid = " . $jmid;
							//	die($sql_regpid);
 						$rs_regpid = $base->dbQuery($sql_regpid);
				if($tdk_sel != '') $pttid = $base->dbGetOne("SELECT pttid FROM poly_tdk_tarif WHERE ptiid={$tdk_sel}");
				$doc_id = $base->dbGetOne("SELECT tester_id FROM jangmed_order WHERE jmid={$jmid}");
				$regpid_v = $base->dbGetOne("SELECT regpid FROM jangmed_order WHERE jmid={$jmid}");
				if(($tdk_sel != '') && ($is_finished=='t'))
				{	//die(stop);
					$sql_tdk ="INSERT INTO patient_tindakan (regpid,tgl_tindakan,doctor_id,ptiid,diagnosa,modify_id,modify_time,create_id,create_time,pttid,jumlah,jmid,paket_id)
					VALUES ({$regpid_v},now(),{$doc_id},{$tdk_sel},'{$diag_akhir}',{$modify_id},now(),{$modify_id},now(),{$pttid},1,{$jmid},0)";
					$base->dbQuery($sql_tdk);
					
				}
						 

            	$sql2 = sprintf('UPDATE regpatient '."SET referrer_name ='%s', 
										modify_id = %d ".'WHERE regpid = %d',
                $referrer_name, $modify_id, $regpid_v);
							
							//die($sql2);
            	$base->dbQuery($sql2);
						
		if($c_vr==1){
			die('<script language="javascript">
			window.opener.location.replace(\'?mod=nutrient_soap&regpid='.$regpid_v.'&pid='.$pid.'&'.MYSID.'\');
			window.close();
			</script>');
		}
			
        }
	//$base->db->debug = true;
        $sql = "SELECT  a.tgl_order,c.no_reg,
        		a.diagnosa, 
        		a.hsl_pemeriksaan, 
						a.is_finished, 
						a.regpid, 
						a.tgl_selesai, 
						b.name_real,
						b.name_marga, 
						c.pid,a.did,
						(SELECT name_real FROM person d WHERE d.pid=a.modify_id) AS entry_by,
						(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.from_doctor_id) AS from_doctor,
						(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.tester_id) AS to_doctor,
						c.referrer_name,
						a.tester_id
               	FROM jangmed_order a, person b, regpatient c
               	WHERE (c.regpid = a.regpid AND b.pid = c.pid) AND a.jmid=$jmid ";
        $res = $base->dbQuery($sql);
        //echo"<pre>";	print_r($res->fields); echo"</pre>";
        //echo"<pre> $sql </pre>";
		$tdk_or = $base->dbGetOne("SELECT a.ptiid FROM patient_tindakan a,jangmed_order b WHERE a.jmid=b.jmid AND a.regpid=b.regpid AND a.regpid={$res->fields['regpid']} AND b.did={$res->fields['did']}");
		
		//Status bayar
		$status_byr='';
		if($tdk_or!='')
		{
			$status_byr = $base->dbGetOne("SELECT a.bpid FROM bill_patient_row a,patient_tindakan b,jangmed_order c WHERE a.regpid=b.regpid AND a.regpid=c.regpid AND a.bill_id=b.ptid AND a.regpid={$res->fields['regpid']} AND c.did={$res->fields['did']} AND a.base_id = b.ptiid AND b.jmid=c.jmid AND a.base_id={$tdk_or}");
		}
		
		if($status_byr == '') 
		{
			$dis = "";
			$bayar = '';
		}
		else
		{
			$dis = "disabled";
			$bayar = $base->getLang('Sudah Dibayar');
		}
		$sql_tdk = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did={$res->fields['did']}";
       	$rs_tdk = $base->dbQuery($sql_tdk);
		$tdk_drop  = $rs_tdk->getMenu2('tdk_name',$tdk_or,true,false,0,'class=textbox style="width:225" '.$dis.' ');
        $dateparse = new DateParse;
        if ($res->fields['is_finished'] == 'f' || $res->fields['is_finished'] == "" || $mode == 'edit') 
				{
            	$diag_akhir =  $res->fields['hsl_pemeriksaan'] ;
            	$diag_awal =  $res->fields['diagnosa'] ;
            	if ($res->fields['is_finished'] == 't') {
              		$tpl->assign(array(
                    		'EDIT'=> '<input type="button" value="' . $base->getLang('Batal') . '" onclick="edit_cancel();" class="buttons"',
												'PRINT'=> '<input type="button" value="' . $base->getLang('Print') . '" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$jmid.'&'.MYSID.'\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();" class="buttons"',
                    		'VDISP2'		=> 'none',
                	));
				} 
        else 
				{
						$tpl->assign(array(
                      		'row_edit' => '',
                      		'EDIT'           => '',	
													'PRINT'		=>	'',
                      		'VDISP2'	=> '',
                      		'VDISP'		=> 'none',
                      		'VDISP3'	=> '',
             ));
				}
                
				$tpl->assign(array(
									'VFINISHED_DAY'  => '<input name="finished_day" type="text" '.'class="textbox" id="finished_day" '.
									'value="'. date('d-m-Y') .'" size="10">',
									'VFINISHED_TIME' => '<input name="finished_time" value="'.date('H:i'). '" '.
									'type="text" class="textbox" size="5">',
									'VDIAG_AKHIR'    =>'<textarea name="diag_akhir" cols="85" rows="10" '.' id="diag_akhir"' .">".$diag_akhir."</textarea>",
									'VDIAG_AWAL'    =>'<textarea name="diag_awal" cols="85" rows="10" '.' id="diag_awal"' .">".$diag_awal."</textarea>",
									'VDOCTOR'		=>  '<input name="referrer_name" value="'.$res->fields['referrer_name']. '" '.
									'type="text" class="textbox">', 
								));
        } 
        else 
				{
          	$diag_lines = nl2br(str_replace(" ","&nbsp;",$res->fields['hsl_diagnosa']));
          	$tpl->assign(array(
                	'EDIT'     => '<input type="button" value="' . $base->getLang('Edit') . '" onclick="edit();" class="buttons">',
									'PRINT'=> '<input type="button" value="' . $base->getLang('Print') . '" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$jmid.'&'.MYSID.'\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();" class="buttons"',
                	'VFINISHED_DAY'  => $dateparse->dbtstamp2string($res->fields['tgl_selesai']),
									'VDOCTOR'		=> "<strong>{$res->fields['referrer_name']}</strong>",
                	'row_submit' =>
                    	'<strong><font color="red">'.
                    	'***KONSULTASI TELAH SELESAI***'.
                    	'</font></strong><br /><br />',
                	'VFINISHED_TIME' =>$res->userTimeStamp($res->fields['tgl_selesai'],'H:i'),
                	'VDISP2'	=> 'none',
                	'VDISP3'	=> 'none',
                	'VDISP'		=> '',
                	'VDIAG_AKHIR'    =>'<textarea name="diag_akhir" cols="85" rows="10" '.'id="diag_akhir"' .">".$diag_akhir."</textarea>",
                	'VDIAG_AWAL'    =>'<textarea name="diag_awal" cols="85" rows="10" '.'id="diag_awal"' .">".$diag_awal."</textarea>",
						));
        }
		

        $diag_lines = $res->fields['hsl_diagnosa'];//nl2br(str_replace(" ","&nbsp;",$res->fields['diagnosa']));
        $tpl->assign(array(
              'TITLE'          => $base->getLang('Diagnosa Konsultasi Pasien'),
              'NO_REG'         => $base->getLang('No. Registrasi'), 
              'NAME_PATIENT'   => $base->getLang('Nama Pasien'),
              'Dirujuk Oleh'   => $base->getLang('Dirujuk Oleh'),
              'ENTRY_BY'       => $res->fields['entry_by'],
              'NAME_REAL'      => $res->fields['name_real'],
			  'NAME_FAMILY'    => $res->fields['name_marga'],
              'NO_RM'          => $base->getLang('No. Rekam Medis'),
              'VNOREG'         => $this->get_medical_record_id($res->fields['pid']),
              'NOREG'          => str_pad($res->fields['no_reg'], 6, '0', STR_PAD_LEFT),
              'FROM_DOCTOR'    => $res->fields['referrer_name'],
              'TO_DOCTOR'      => $res->fields['to_doctor'],
              'OKID'           => $jmid,
              'Dari'           => $res->fields['entry_by'],
              'SID'            => MYSID,
              'TANGGAL'        => $base->getLang('Tanggal'),
              'WAKTU'          => $base->getLang('Waktu'),
              'KONSUL_DAY'     => $dateparse->dbtstamp2string($res->fields['tgl_order']),
              'KONSUL_TIME'    => $res->userTimeStamp($res->fields['tgl_order'],'H:i'),
              'DOCTOR'         => $base->getLang('Dokter'),
              'DIAGNOSA'       => $base->getLang('Diagnosa'),
//              'VDIAG_AWAL'     => $diag_lines,
              'SAVE'           => $base->getLang('Simpan'),
              'TUTUP'          => $base->getLang('Tutup'),
			  'Apakah konsultasi ini akan dinyatakan selesai'	=> $base->getLang('Apakah konsultasi ini akan dinyatakan selesai'),
			  'Diagnosa Pengantar Konsul'	=> $base->getLang('Diagnosa Pengantar Konsul'),
			  'Diagnosa Awal'	=> $base->getLang('Diagnosa Awal'),
			  'Ke'				=> $base->getLang('Ke'),
			  'Dari'			=> $base->getLang('Dari'),
			  'FORM KONSUL'	=> $base->getLang('FORM KONSUL'),
			  'Tanggal Konsultasi'	=> $base->getLang('Tanggal Konsultasi'),
			  'Dokter Konsultan'	=> $base->getLang('Dokter Konsultan'),
			  'Diagnosa Hasil Konsultasi'	=> $base->getLang('Diagnosa Hasil Konsultasi'),
			  'Selesai'			=> $base->getLang('Selesai'),
			  'Belum Selesai'	=> $base->getLang('Belum Selesai'),
			  'batal'			=> $base->getLang('batal'),
			  'TDK_LIST'			=> $base->getLang('Tindakan'),
			  'DOCID'		=>	$res->fields['tester_id'],
			  'VTDK_LIST'		=> $tdk_drop,
			  'STAT_BYR'		=> $bayar,
			  'JMID'		=> $jmid,
			  'tester_id'		=> $tester_id,
			  'ID'			=>	$jmid,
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
				//$base->db->debug = true;
        $ls_okid = $this->get_var('del', array());
        settype($ls_okid, 'array');

				//print_r($ls_okid);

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
				$textarea_2=$this->get_var('textarea_2');
				$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		

        foreach ($ls_okid as $jmid) {
            $sql = sprintf('DELETE FROM jangmed_order WHERE jmid = %d', $jmid);
            $base->dbQuery($sql);
        }
				//die();
        echo "<meta http-equiv='refresh' content='0; url=?mod=nutrient_order&regpid={$regpid}&{$SID}'>";
        //$this->sub_list_konsultasi($base);
    }
	
	
	function check_slot_time($base,$doc_id,$did,$next_time,$until_time,$dsid)
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		$max_no_urut = $this->get_max_no_urut($base,$dsid);
		
		//$base->db->debug = false;
		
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
		
		//$base->db->debug = false;
		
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
	
	function sub_print_hasil($base)
	{
		//update info: 
		//ditambah informasi mengenai general informasi, data rujukan sebelumnua
		//by yadhilho!
		
		$tpl = $base->_get_tpl('hasil_konsul_gizi_print2.html');
		$jmid = $this->get_var('jmid');
		$dp = new dateparse;
		
				$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
				$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
				$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
				$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
				$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
				$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
				$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

        $tpl->assign(array(
						'VLOGO' => $vlogo,
						'VCOMPANY' => $vcompanyname,
						'VADDRESS' => $vcompanyaddress,
						'VPHONE' => $vcompanyphone,
						'VFAX' => $vcompanyfax,
						'VCITY' => $vcompanycity,
						'VPROV' => $vcompanyprovinsi,
				));
				
		
		//ambid data untuk print
		$sql = "SELECT  a.tgl_order, 
        		a.diagnosa, 
        		a.hsl_pemeriksaan, 
                    	a.is_finished, 
                    	a.regpid, 
                    	a.tgl_selesai, 
                    	b.name_real,
                    	b.name_nick, 
                    	c.pid, age(b.date_birth) as usia, b.sex, 
                    	(SELECT name_real FROM person d WHERE d.pid=a.modify_id) AS entry_by,
                    	(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.from_doctor_id) AS from_doctor,
                    	(SELECT nama FROM list_dokter_perawat d WHERE d.pid=a.tester_id) AS to_doctor,
											(SELECT name_real FROM person d WHERE d.pid=a.modify_id) AS ttd_by,
											c.referrer_name
						,a.tester_id
						, (select f.ifirm_name from insurance_firm f where f.ifirm_id=c.ifirm_id) as penjamin
						 , (select g.name_formal from department g where g.did=c.current_dept_nr) as ruangan,d.*
               	FROM jangmed_order a LEFT JOIN gizi d ON (a.jmid=d.jmid), person b, regpatient c
               	WHERE (c.regpid = a.regpid AND b.pid = c.pid) AND a.jmid=$jmid ";
    $rs = $base->dbQuery($sql);
	
		//mengambil data general info
		$sql2="SELECT A.* FROM general A WHERE A.regpid='".$rs->fields['regpid']."'";
		$rs2=$base->dbquery($sql2);
		
		$tdk_or = $base->dbGetOne("SELECT c.tdkname FROM patient_tindakan a,jangmed_order b,poly_tdk_list c WHERE a.ptiid=c.ptiid AND a.jmid=b.jmid AND a.jmid={$jmid} AND a.regpid=b.regpid AND a.regpid={$rs->fields['regpid']}");
		//dynamic
		$tpl->assign(array(
			'NOREG'				=>	$this->get_admit_id($rs->fields['regpid']),
			'NORM'				=>	$this->get_medical_record_id($rs->fields['pid']),
			'Bagus Rinaldi'=>	$rs->fields['name_real'],
			'USIA'				=>	str_replace('years','thn', str_replace('mons','bln', str_replace('days','hr',$rs->fields['usia']))),
			'SEX'					=>	($rs->fields['sex']=='m')?$base->getLang('Laki-laki'):$base->getLang('Perempuan'),
			'TGL'					=>	$dp->dbtstamp2string($rs->fields['tgl_order']),
			'R'						=>	$rs->fields['ruangan'],
			'P'						=>	($rs->fields['penjamin']=='')?'-':$rs->fields['penjamin'],
			'FROM'				=>	$rs->fields['from_doctor'] == '' ? ( $rs->fields['referrer_name'] == '' ? '-' : $rs->fields['referrer_name'] ): $rs->fields['from_doctor'],	
			'FROM_DOCTOR'	=>	$rs->fields['from_doctor'],	
			'VDIAG_AWAL'	=>	nl2br(str_replace(" ","&nbsp;",$rs->fields['diagnosa'])),	
			'TO'					=>	$rs->fields['to_doctor'] != '' ? $rs->fields['to_doctor']  : $rs->fields['ttd_by'],	
			'DESC'				=>	nl2br($rs->fields['hsl_pemeriksaan']),	
			'Tutup'				=>	$base->getLang('Tutup'),
			'VNASI_PAGI'     => $rs->fields['nasi_pagi'],
            'VNASI_SIANG'    => $rs->fields['nasi_siang'],
			'VNASI_MALAM'    => $rs->fields['nasi_malam'],
			'VTELUR_PAGI'    => $rs->fields['telur_pagi'],
			'VTELUR_SIANG'   => $rs->fields['telur_siang'],
			'VTELUR_MALAM'   => $rs->fields['telur_malam'],
            'VSAYURAN_PAGI'  => $rs->fields['sayuran_pagi'],
			'VSAYURAN_SIANG' => $rs->fields['sayuran_siang'],
			'VSAYURAN_MALAM' => $rs->fields['sayuran_malam'],
			'VMINYAK_PAGI'   => $rs->fields['minyak_pagi'],
			'VMINYAK_SIANG'  => $rs->fields['minyak_siang'],
			'VMINYAK_MALAM'  => $rs->fields['minyak_malam'],
            'VGULA_PAGI'     => $rs->fields['tambahan_pagi'],
			'VPEPAYA_SIANG'  => $rs->fields['tambahan_siang'],
			'VPISANG_MALAM'  => $rs->fields['tambahan_malam'],
			'VPUKUL10'	   => $rs->fields['pukul_10'],
			'VPUKUL16'	   => $rs->fields['pukul_16'],
			'alergi1'=>($rs2->fields['alergi']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'weight1'=>$rs2->fields['weight'],
			'height_21'=>$rs2->fields['height'],
			'bmi1'=>$rs2->fields['bmi'],
			'bp1'=>$rs2->fields['bp'],
			'pr1'=>$rs2->fields['pr'],
			'rr1'=>$rs2->fields['rr'],
			'temperature1'=>$rs2->fields['temperatur'],
			'obat_alergi1'=>$rs2->fields['obt_alergi'],

			'Berat_Badan'=>$base->getLang('Berat Badan'),
			'Tinggi_Badan'=>$base->getLang('Tinggi Badan'),
			'BMI'=>$base->getLang('BMI'),
			'B/P'=>$base->getLang('B/P'),
			'PR/Min'=>$base->getLang('PR/Min'),
			'RR'=>$base->getLang('RR'),
			'Temperatur'=>$base->getLang('Temperatur'),
			'Alergi'=>$base->getLang('Alergi'),
			'Obat_Alergi'=>$base->getLang('Obat_Alergi'),
			'General_Info'=>$base->getLang('General Info'),
			'Obat_Alergi'=>$base->getLang('Obat Alergi'),
			'dari'=>$base->getLang('Dari'),
			'diagnosa'=>$base->getLang('Diagnosa Awal'),
			'Diagnosa Rujukan'=>$base->getLang('Diagnosa Rujukan'),
			'VTINDAKAN'		=> $tdk_or,
		));
		
		// static
		$tpl->assign(array(
			'No Registrasi'		=>	$base->getLang('no.reg'),
			'No.RM'						=>	$base->getLang('No. RM'),
			'Nama Pasien'			=>	$base->getLang('Nama'),
			'Umur'						=>	$base->getLang('Umur'),
			'Jenis Kelamin'		=>	$base->getLang('Jenis Kelamin'),
			'Tanggal'					=>	$base->getLang('Tanggal'),
			'Ruangan'					=>	$base->getLang('Ruangan'),
			'Penjamin'				=>	$base->getLang('Penjamin'),
			'Dokter Pengirim'	=>	$base->getLang('Dokter Pengirim'),
			'DATE'						=>	$dp->dbtstamp2string(date('Y-m-d')),		
			'TUTUP'						=>	$base->getLang('Tutup'),
			'PAGI'           => $base->getLang('Pagi'),
			'SIANG'		   => $base->getLang('Siang'),
			'MALAM'		   => $base->getLang('Malam'),
			'PUKUL10'        => $base->getLang('Pukul 10'),
            'PUKUL16'        => $base->getLang('Pukul 16'),
			'NASI_PAGI'      => $base->getLang('Nasi'),
			'NASI_SIANG'	   => $base->getLang('Nasi'),
			'NASI_MALAM'     => $base->getLang('Nasi'),
			'TELUR_PAGI'     => $base->getLang('Telur'),
            'TELUR_SIANG'    => $base->getLang('Telur'),
			'TELUR_MALAM'    => $base->getLang('Telur'),
			'SAYURAN_PAGI'   => $base->getLang('Sayuran'),
			'SAYURAN_SIANG'  => $base->getLang('Sayuran'),
			'SAYURAN_MALAM'  => $base->getLang('Sayuran'),
            'GULA_PAGI'      => $base->getLang('Gula Pasir'),
			'PEPAYA_SIANG'   => $base->getLang('Pepaya'),
			'PISANG_MALAM'   => $base->getLang('Pisang'),
			'MINYAK_PAGI'    => $base->getLang('Minyak'),
			'MINYAK_SIANG'   => $base->getLang('Minyak'),
			'MINYAK_MALAM'   => $base->getLang('Minyak'),
            'PUKUL16'        => $base->getLang('Pukul 16'),
			'HASIL'			 => $base->getLang('HASIL'),
			'TINDAKAN'		 => $base->getLang('TINDAKAN'),
		));
		
		$this->tpl = $tpl;		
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
