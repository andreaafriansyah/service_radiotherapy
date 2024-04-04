<?php
/**
  * @author Adit(a_d_i_t[at]yahoo[dot]com)
  * last: Mon March  8, 18:00:00 WIB 2004
  * Updated: Tue, Oct 05, 2004 14:35:10 Firman Wandayandi <firman@php.net>
*/
loadclass('dateparse');
class perjanjian extends Patient
{
  var $modname = 'Pasien Perjanjian';
  var $errmsg = '';
	
  function perjanjian(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Pasien Perjanjian: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
		      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Pasien Perjanjian: no submenu '$submenu' function");
    return $this;
	
  }
  /*}}}*/
  function sub_cari_janji($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('search_janji.html');
	$doctor_id = $this->get_var('doctor_id');
	$did = $this->get_var('did');
	$is_inpatient = $this->get_var('is_inpatient');
	
	//List Dokter
	$sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
	$rs_dok = $base->dbquery($sql_dok);
	$cb_dok = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
	
	// departemen || poly
/*	$sql 	 = "SELECT name_formal,did FROM department WHERE is_sub_dept='t' ORDER BY LOWER(name_formal)";
	$rs_dept = $base->dbQuery($sql);
	$cb_dept = $rs_dept->getMenu2('did',$did,true,false,0,'class="textbox"');
*/	
	// tanggal and jam 
	$dp = new dateparse;
	$d=$this->get_var('d',date("d"));
	$m=$this->get_var('m',date("m"));
	$y=$this->get_var('y',date("Y"));
	$dd=$this->get_var('dd',date("d"));
	$mm=$this->get_var('mm',date("m"));
	$yy=$this->get_var('yy',date("Y"));
/*	$h1=$this->get_var('h1','00');
	$i1=$this->get_var('i1','00');
	$h2=$this->get_var('h2','23');
	$i2=$this->get_var('i2','59');
*/		
	$start = $y."-".$m."-".$d;
	$end = $yy."-".$mm."-".$dd;
	// -------------------
		
    $tpl->assign(array(
          'AHREF'   => '?' . MYSID,
			'SID'	=> MYSID,
		'INPATIENT'	=> $is_inpatient,	
		'VDOCTOR'	=> $cb_dok,
		'VDEPT'		=> $cb_dept,
		'DD'		=> $dp->get_combo_option_date($d),
		'MM'		=> $dp->get_combo_option_month_long($m),
		'YY'		=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DDD'		=> $dp->get_combo_option_date($dd),
		'MMM'		=> $dp->get_combo_option_month_long($mm),
		'YYY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
/*		'H1'		=> $dp->get_combo_option_hour($h1),
		'I1'		=> $dp->get_combo_option_minute($i1),
		'H2'		=> $dp->get_combo_option_hour($h2),
		'I2'		=> $dp->get_combo_option_minute($i2),
*/		
  		'NAMA'    => $base->getLang('Nama'),
        'ALAMAT'  => $base->getLang('Alamat'),
        'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
        'HIDDEN'  => "<input type=hidden name=mod value='patient_perjanjian'>",
		
		'Pilih_Nama_Dokter'    => $base->getLang('Pilih Nama Dokter'),
        'Departemen'  => $base->getLang('Departemen'),
		'Tanggal'    => $base->getLang('Tanggal'),
        'Jam'  => $base->getLang('Jam'),
		'S/D'    => $base->getLang('S/D'),
        'Pencarian_Lebih_Lanjut'  => $base->getLang('Pencarian Lebih Lanjut'),
		
        'TITLE'   => $base->getLang('Cari Pasien Perjanjian')));

    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_menu_sub_perjanjian($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
				/*
				$base->getLang('Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian_new&is_inpatient=f&' . MYSID,
     			//$base->getLang('Pasien Perjanjian Entry Hari Ini') => '?mod=patient_perjanjian_hari_ini&' . MYSID,
     			$base->getLang('Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian_new&is_inpatient=t&' . MYSID);
				*/
          //$base->getLang('Registrasi Perjanjian') => '?mod=perjanjian&' . MYSID,
				$base->getLang('Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian&is_inpatient=f&' . MYSID,
     			$base->getLang('Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian&is_inpatient=t&' . MYSID,
     			$base->getLang('Pasien Perjanjian Entry Hari Ini') => '?mod=patient_perjanjian_hari_ini&' . MYSID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_perjanjian_list($base)/*{{{*/
  {
  		$is_inpatient = $this->get_var('is_inpatient');
  		$printable = $this->get_var('printable');
		if($printable != '')
		{
			$tpl = $base->_get_tpl('print_pasien_perjanjian.html');
		}
		else // preview
		{
			if($is_inpatient=='f') // RAwat jalan
				$tpl = $base->_get_tpl('patient_list_rawat_perjanjian.html');
			else // Rawat inap
				$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_inap.html');
				
		}
		$tpl->defineDynamicBlock(array('row'));
		$pid=@intval($this->get_var('pid'));	
		$doctor_id=@intval($this->get_var('doctor_id'));	
		$did=@intval($this->get_var('did'));	
		$nama=strtolower($this->get_var('nama'));	
		$alamat=strtolower($this->get_var('alamat'));
		
		/*-----------------Luthbro Try to help Sarkodan---------------------*/
		// tanggal and jam 
		$dp = new dateparse;
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$dd=$this->get_var('dd',date("d"));
		$mm=$this->get_var('mm',date("m"));
		$yy=$this->get_var('yy',date("Y"));
/*		$h1=$this->get_var('h1','00');
		$i1=$this->get_var('i1','00');
		$h2=$this->get_var('h2','23');
		$i2=$this->get_var('i2','59');
*/		
//		$today = date("y","m","d");								
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;		
		/*----------------------------------------------------------*/
		$addsql = "";
		if($doctor_id != '')				
			$addsql .= " 	AND a.doctor_id=".$doctor_id;
/*		if($did != '')				
			$addsql .= " 	AND a.did=".$did;
*/		if($pid != '')				
			$addsql .= " 	AND a.pid=".$pid;
		if($nama != '')				
			$addsql .= " 	AND LOWER(a.nama) LIKE '%%".$nama."%%'";
		if($alamat != '')				
			$addsql .= " 	AND LOWER(a.alamat) LIKE '%%".$alamat."%%'";
		if($is_inpatient=='f')
		{
			$addsql .= "	AND tipe_janji = 0";
			$tipe = '0';
		}
		if($is_inp=='t')
		{
			$tipe = '1';
			$addsql .= "	AND tipe_janji IN(1,2)";
		}	
		if($is_inpatient != 't') {	 			
			$tipe = '1';
			$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,date(a.time_call) as time_call,b.start_hour,b.end_hour, c.name_real  
					FROM 	perjanjian a
							LEFT JOIN person c ON (a.doctor_id=c.pid)
							,doctor_schedule b 
					WHERE 	a.dsid=b.dsid 
							AND a.hcid is NULL
							AND DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
			$sql .= " ORDER BY a.tgl_janji,b.start_hour,b.pid,a.dsid";
			
		} else {			
			$tipe = '0';
			$sql = "SELECT 	a.*,DATE(a.tgl_janji) as hari
							,b.log_operasi,b.doctor_id AS doc_id_operator
					FROM 	perjanjian a, perjanjian_ok_vk b
					WHERE 	a.peid=b.peid
							AND DATE(a.tgl_janji) BETWEEN DATE('".$start."') AND DATE('".$end."')
							".$addsql;	
			$sql .= " ORDER BY a.tgl_janji";
			$sql = "SELECT x.*,c.is_discharged FROM
					(".$sql.") x
					LEFT JOIN regpatient c ON x.regpid=c.regpid
					WHERE (c.is_discharged='f' OR c.is_discharged IS NULL)
					";
		}
			#echo $sql;
			#die();
	$rwt['f'] = 'JALAN';
	$rwt['t'] = 'INAP';
    $tpl->Assign('TITLE', $base->getLang('LIST PERJANJIAN PASIEN RAWAT '.$rwt[$is_inpatient]));

    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,50,50);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row >50)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getlang('Tidak ada pasien perjanjian')."<em></font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
		}
		
		while (!$rs->EOF)
		{
			$alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "".$base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini').",\\n".$base->getLang('Apakah Pasien akan diregistrasi untuk hari ini')." ?" :"".$base->getLang('Pasien akan diregistrasi')." ? ";
			//$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
			$bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])?"#939393" :"#F5F5F5" ;
			//$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;
			if($rs->fields['pid'] !== null)
			{
				$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				
				if($rs->fields['regpid']=='')
				{
					if($rs->fields['tipe_janji']==2) // tipe janji 2 = ODC
						$mod = "patient_admit_odc&tipe=7&cmd=admit_odc&is_perj=yes&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID;
					else
						$mod="patient_admit&tipe=".$tipe."&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
							."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."";
				}
				else
				{
					$mod="patient_select&pid=".$rs->fields['pid']."&cmd=view_detail&".MYSID;
				}
			}
			else
			{
				$tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
			
				$mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str=".rawurlencode($rs->fields['alamat'])."";
				$mod.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."";
			}
				
				$nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
				$mod .="&hcid=".$rs->fields['hcid']."&hrid=".$rs->fields['hrid']."&hbid=".$rs->fields['hbid']."";            
			$tgl_janji = explode(" ",$rs->fields['tgl_janji']);			
			if(date('Y-m-d') >= $rs->fields['tgl_janji'])
			{
				$nama = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 ';
			}
			elseif(date('Y-m-d') < substr($rs->fields['tgl_janji'],0,10))
			{
				$nama = '<a href="#" onClick="alert(\''.$base->getLang('Tidak boleh registrasi sebelum hari ini').'\'); return false;">
							<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			else
			{
				$nama = '<a href="?mod='.$mod.'&'.MYSID.'">
							<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			
			$odcrow = "";
			if($rs->fields['tipe_janji']==2)
			{
				$nama .= "[ODC]";
				$odcrow = "odc";
			}
			
			//$temp_=$rs->fields['pid_call'];
			//if($temp_=='')
				//$color="";
			//else
				//$color="punk";
		
			
			// ------------- BEGIN HISTORI KONFIRMASI CALL -------------- //
			
				$peid=$rs->fields['peid'];
				$sq_his="SELECT pid_call,TO_CHAR(create_time,'DD Mon YYYY') AS tgl,TO_CHAR(create_time,'HH24:MI') AS jam FROM histori_konf_call WHERE peid='$peid'";
				$rs_his=$base->dbquery($sq_his);
				
				$ket2="";
				
				if($rs_his->EOF)
					$color="";
				else
				{
					$color="punk";
					while(!$rs_his->EOF)
					{
						
						$pid_call=$rs_his->fields['pid_call'];
						$hari=$rs_his->fields['tgl'];
						$jam=$rs_his->fields['jam'];
						
						
						$ket2.= $pid_call . '<br>' . $hari . '<br>' . $jam . '<br><br>';
						$rs_his->MoveNext();
					}
				}			
			// ------------- END HISTORI KONFIRMASI CALL --------------- //
		
			$on_cancel = "onclick='	if(confirm(\"".$base->getLang('Pemesanan akan dihapus')." ? \"))
									window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");
									return false;'";
			if($is_inpatient=='t') $on_cancel='';
			$tpl->assignDynamic('row', array(
				'BGCOLOR'	=>$color,
				'ODCROW'	=> $odcrow,
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VALAMAT' => $rs->fields['alamat'],
				'VNOTES' => $rs->fields['notes'],
				'VTGL_JANJI'    => $dp->dbtstamp2string($tgl_janji[0]),
				'VJAM_JANJI'	=> $tgl_janji[1],
				'VDEPT'   => $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$rs->fields['did']."")." / ".$this->_get_doctor_name($base,$rs->fields['doctor_id']),
				'VDOC'		=> $rs->fields['telp'],
				#'VDOK'		=> $rs->fields['name_real'],
				'VDOK'		=> $this->_get_doctor_name($base, ($is_inpatient=='t')?$rs->fields['doc_id_operator']:$rs->fields['doctor_id']),
				'HARI'		=> $nottoday,
				'KET'		=> $ket2,//$rs->fields['pid_call'] . '  ' . $rs->fields['time_call'],
				'VPEID'		=> $rs->fields['peid'],
				'VJAM'		=> $rs->fields['start_hour'].".00 - ".$rs->fields['end_hour'].".00",
                'VNOURUT' => $rs->fields['urutan'],
				'VNAMA'   => $nama,
				'VDIAGNOSA' => $rs->fields['log_operasi'],
//				'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
				'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
				'ONCLICK_ADMIT'=>"onclick='if(confirm(\"$alert_admit  \")) window.location.replace(\"?mod=patient_perjanjian_do_admit&act=admit&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."\");return false;'",
				'ONCLICK_CANCEL'=>"onclick='if(confirm(\"".$base->getLang('Pemesanan akan dihapus')." ? \"))window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");return false;'",
				'ON_CANCEL'=> $on_cancel,
				'CREATE'   => $rs->fields['create_time'],
				));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		//$url2 = "?mod=print_patient_perjanjian&printable=yes";
		$url = "?mod=print_patient_perjanjian&printable=yes";
		if(!empty($this->P))
		{
			foreach($this->P as $k => $v)
			{
				if($k=='mod' || $k=='Submit' ) continue;
				$url .= "&".$k."=".$v;
			}
		}
		/*sarkodan*/
		$dok = $this->_get_doctor_name($base,$doctor_id);
		$tanggal_perjanjian = $y."-".$m."-".$d;
		if($did!='')
		{
			$depdok = $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$did."");
		}
		/*-----------------------------------*/
		
		
		
		
		$tpl->assign(array(
			'PRINT_URL' => $url,
			//'PRINT_URL2' => $url2,
			'VDOC'		=> $dok,
			'VTGL'		=> $dp->isodate2string($tanggal_perjanjian),
			'VDEPT'		=> $depdok,
			'VJAM1'		=> $h1.":".$i1,
			'VJAM2'		=> $h2.":".$i2,
			
			'No.Urut'		=> $base->getLang('No. Urut'),
			'No.RM'			=> $base->getLang('No. RM'),
			'Jam_Masuk'		=> $base->getLang('Jam Masuk'),
			'Tgl_Masuk'		=> $base->getLang('Tanggal Masuk'),
			'Nama'			=> $base->getLang('Nama'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Notes'			=> $base->getLang('Notes'),
			'Telepon'		=> $base->getLang('Telepon'),
			'Waktu_Perjanjian_Pasien_Sudah_Lewat'	=>	$base->getLang('Waktu Perjanjian Pasien Sudah Lewat'),
			'Dokter'		=> $base->getLang('Dokter'),	
			'Daftar Pasien Perjanjian'	=>$base->getLang('Daftar Pasien Perjanjian'),
			'Departemen'	=>$base->getLang('Departemen'),
			'Tanggal'		=>$base->getLang('Tanggal'),
			'Jam'			=>$base->getLang('Jam'),
			'Konfirmasi'	=>$base->getLang('Konfirmasi'),
			'No. RM'		=>$base->getLang('No. RM'),
			'Jam Masuk'		=>$base->getLang('Jam Masuk'),
			'Diagnosa'		=>$base->getLang('Diagnosa'),
			'Pasien Tidak dijadwalkan registrasi untuk hari ini'=> $base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini'),
			'ODC'			=>$base->getLang('ODC'),
		));
    $this->tpl = $tpl;
  }/*}}}*/
  
 
 function sub_patient_call($base)/*{{{*/
 { 
 	// 110681 rabu
  	$tpl  = $base->_get_tpl('patient_call.html');
	$pid  = $_SESSION['userdata']->pid;	
	$peid = $this->get_var('peid',0);
	
	$login_name=$base->dbGetOne("SELECT A.name_real FROM person A WHERE A.pid='$pid'");
			
		$tpl->assign(array(
			'KONFIRMASI_PASIEN'=>$base->getLang('Konfirmasi Pasien'),
			'NAMA_PENELPON'=>$base->getLang('Nama Penelpon'),
			'LOGIN_SEBAGAI'=>$base->getLang('Login Sebagai'),
			'VLOGIN'=>ucfirst($login_name),
			'Simpan'=>$base->getLang('Simpan'),
			'Batal'=>$base->getLang('Batal'),
			'VPID_LOGIN'=>$pid,
			'VPEID'=>$peid,
			));
 
 	$this->tpl=$tpl;
 
 }/*}}}*/


 function sub_patient_act($base)/*{{{*/
 {
 	$peid=$this->get_var('PEID');
	$pid=$this->get_var('PID_LOGIN');
	$kategori=$this->get_var('kategori','');
	
	if($kategori=='')
		$in_=$pid;
	else
		$in_=$kategori;
	
	
	$record=array();
	
	$record['pid_call']=$in_;
	$record['peid']=$peid;
	
	$sql	 = "SELECT * FROM histori_konf_call WHERE id_call = -1";
	$rs		 = $base->dbquery($sql);
	$sql_reg = $base->db->getInsertSql($rs,$record);

	$ok = $base->dbquery($sql_reg);
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();

	if($ok)
		$base->db->commitTrans();	
	else	
	{
		$emsg = $base->db->errormsg();
		$base->db->rollBackTrans();
	}
		
	
	die('<script language="javascript">window.opener.location.reload();window.close();</script>');	
 
 }/*}}}*/

 function sub_perjanjian_list_hari_ini($base)/*{{{*/
  {
  		$printable = $this->get_var('printable');
		if($printable != '')
		{
			$tpl = $base->_get_tpl('print_pasien_perjanjian_hari_ini.html');
		}
		else
			$tpl = $base->_get_tpl('patient_list_rawat_perjanjian_hari_ini.html');
		
		$tpl->defineDynamicBlock(array('row'));
		$pid=@intval($this->get_var('pid'));	
		$doctor_id=@intval($this->get_var('doctor_id'));	
		$did=@intval($this->get_var('did'));	
		$nama=strtolower($this->get_var('nama'));	
		$alamat=strtolower($this->get_var('alamat'));
   		
		/*-----------------Luthbro Try to help Sarkodan---------------------*/
		// tanggal and jam 
		$dp = new dateparse;
		$d=date("d");
		$m=date("m");
		$y=date("Y");
		//$h1=$this->get_var('h1','00');
		//$i1=$this->get_var('i1','00');
		//$h2=$this->get_var('h2','23');
		//$i2=$this->get_var('i2','59');
		$h1=00;
		$i1=00;
		$h2=23;
		$i2=59;
		$todayd = date ("d");
		$todaydd = date ("d");
		$todaym = date ("m");
		$todayy = date ("Y");
		$todayh = 00;
		$todayi = 00;
		$todays = 00;
		
		
		
		$start = $y."-".$m."-".$d." ".$h1.":".$i1.":00";
		$end = $y."-".$m."-".$d." ".$h2.":".$i2.":00";		
		/*----------------------------------------------------------*/
			//echo "$today"; echo "$today2"; 
		$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,b.start_hour,b.end_hour 
				FROM 	perjanjian a,doctor_schedule b 
				WHERE 	a.dsid=b.dsid AND a.hcid is NULL 
						AND a.create_time BETWEEN '$start' AND '$end'
				";
						
		if($doctor_id != '')				
			$sql .= " 	AND a.doctor_id=".$doctor_id;
		if($did != '')				
			$sql .= " 	AND a.did=".$did;
		if($pid != '')				
			$sql .= " 	AND a.pid=".$pid;
		if($nama != '')				
			$sql .= " 	AND LOWER(a.nama) LIKE '%%".$nama."%%'";
		if($alamat != '')				
			$sql .= " 	AND LOWER(a.alamat) LIKE '%%".$alamat."%%'";
		$sql .= " ORDER BY a.tgl_janji asc, a.did asc, a.doctor_id asc";
				#echo $sql;
			#die();
    $tpl->Assign('TITLE',$base->getLang('LIST PERJANJIAN PASIEN RAWAT JALAN HARI INI '.$today2));

    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getlang('Tidak ada pasien perjanjian')."<em></font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
		}
		
		while (!$rs->EOF)
		{
			$jumlah = $jumlah + 1;
			$alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "Pasien Tidak dijadwalkan registrasi untuk hari ini,\\nApakah Pasien akan diregistrasi untuk hari ini ?" :"Pasien akan diregistrasi ? ";
			//$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
			$bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])?"#939393" :"#F5F5F5" ;
			//$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;
			
			if($rs->fields['pid'] !== null)
			{
				$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				$mod="patient_admit&tipe=1&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
					."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."";
			}
			else
			{
				$tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
			
				$mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['nama']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bdmonth=".$bln."&byear=".$thn."&addr_str=".rawurlencode($rs->fields['alamat'])."";
				$mod.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&contact_phnr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."";
			}
				
				$nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
            
			$tgl_janji = explode(" ",$rs->fields['tgl_janji']);
			if(date('Y-m-d') >= $rs->fields['tgl_janji'])
			{
				$nama = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 ';
			}
			else
			{
				$nama = '<a href="?mod='.$mod.'&'.MYSID.'">
							<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle" >'.ucwords($rs->fields['nama']).'
						 </a>';
			}
			$tpl->assignDynamic('row', array(
				'BG'			=>$bg,
				'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VALAMAT' => $rs->fields['alamat'],
				'VTGL_JANJI'    => $dp->dbtstamp2string($tgl_janji[0]),
				'VJAM_JANJI'	=> $tgl_janji[1],
				'VDEPT'   => $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$rs->fields['did']."")." / ".$this->_get_doctor_name($base,$rs->fields['doctor_id']),
				'VDOC'		=> $rs->fields['telp'],
				'HARI'		=> $nottoday,
				'VJAM'		=> $rs->fields['start_hour'].".00 - ".$rs->fields['end_hour'].".00",
                'VNOURUT' => $rs->fields['urutan'],
				'VNAMA'   => $nama,
//				'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
				'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
				'ONCLICK_ADMIT'=>"onclick='if(confirm(\"$alert_admit  \")) window.location.replace(\"?mod=patient_perjanjian_do_admit&act=admit&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."\");return false;'",
				'ONCLICK_CANCEL'=>"onclick='if(confirm(\"".$base->getLang('Pemesanan tempat akan dihapus')." ? \"))window.location.replace(\"?mod=patient_perjanjian_do_admit&act=del&pid=".$rs->fields['pid']."&peid=".$rs->fields['peid']."&".MYSID."\");return false;'",
				'CREATE'   => $rs->fields['create_time'],
				'NOJUMLAH' => $jumlah,
				));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		//$url2 = "?mod=print_patient_perjanjian&printable=yes";
		$url2 = "?mod=print_patient_perjanjian&printable=yes";
		if(!empty($this->P))
		{
			foreach($this->P as $k => $v)
			{
				if($k=='mod' || $k=='Submit' ) continue;
				$url2 .= "&".$k."=".$v;
			}
		}
		/*sarkodan*/
		$dok = $this->_get_doctor_name($base,$doctor_id);
		$tanggal_perjanjian = $y."-".$m."-".$d;
		if($did!='')
		{
			$depdok = $base->dbGetOne("SELECT c.name_short FROM department c WHERE c.did=".$did."");
		}
		/*-----------------------------------*/
		$tpl->assign(array(
			'PRINT_URL2' => $url2,
			//'PRINT_URL2' => $url2,
			'VDOC'		=> $dok,
			'VTGL'		=> $dp->isodate2string($tanggal_perjanjian),
			'VDEPT'		=> $depdok,
			'VJAM1'		=> $h1.":".$i1,
			'VJAM2'		=> $h2.":".$i2,
			
			'No.Urut'		=> $base->getLang('No. Urut'),
			'No.RM'			=> $base->getLang('No. RM'),
			'Tgl_Janji'		=> $base->getLang('Tgl Janji'),
			'Nama'			=> $base->getLang('Nama'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Dokter'		=> $base->getLang('Dokter'),
			'Waktu_Perjanjian_Pasien_Sudah_Lewat'	=>	$base->getLang('Waktu Perjanjian Pasien Sudah Lewat'),
			//Tidak ada pasien perjanjian
		));
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_perjanjian_do_admit($base)/*{{{*/
	{
		$peid = @intval($this->get_var('peid'));
		$pid = @intval($this->get_var('pid'));
		$act = $this->get_var('act');
		$date_now = 'now()';

		if($act == 'admit')
		{
			die('not yet.');
			$base->dbquery("update regpatient set is_perjanjian='f',reg_date='$date_now' where regpid='$regpid'");
			die("<script language=javascript>window.location.replace('?mod=patient_view_admit&pid=$pid&regpid=$regpid&".SID."');</script>");
		}elseif($act=='del'){
			
			$base->dbquery("delete from perjanjian where peid='$peid'");
			die("<script language=javascript>window.location.replace('?mod=patient_perjanjian&".SID."');</script>");
		}

	}/*}}}*/

	function sub_cari_janji_new($base)
	{
		$tpl = $base->_get_tpl('search_janji_new.html');
		
		// tanggal and jam 
		$dp = new dateparse;
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$d2=$this->get_var('d2',date("d"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));
			
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		// -------------------
			
		$tpl->assign(array(
			'AHREF'   => '?' . MYSID,
			'SID'	=> MYSID,
			'DD'		=> $dp->get_combo_option_date($d),
			'MM'		=> $dp->get_combo_option_month_long($m),
			'YY'		=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'D2'		=> $dp->get_combo_option_date($d2),
			'M2'		=> $dp->get_combo_option_month_long($m2),
			'Y2'		=> $dp->get_combo_option_year($y2,$y2-5,$y2+5),
			'INP'		=> $this->get_var('is_inpatient','f'),
			
			'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
			'HIDDEN'  => "<input type=hidden name=mod value='patient_perjanjian_new'>",
			'TITLE'   => ($this->get_var('is_inpatient')=='f')?$base->getLang('Cari Pasien Perjanjian Rawat Jalan'):$base->getLang('Cari Pasien Perjanjian Rawat Inap')
		));
	
		$this->tpl = $tpl;
	}
	
	function sub_perjanjian_list_new($base)
	{
		$printable = $this->get_var('printable');
		$is_inpatient = $this->get_var('is_inpatient');
		$dp = new dateparse;
		if($printable != '') $tpl = $base->_get_tpl('print_pasien_perjanjian_new.html');
		else $tpl = $base->_get_tpl('patient_list_rawat_perjanjian_new.html');		
		$tpl->defineDynamicBlock(array('row'));
		
		$d=$this->get_var('d',date("d"));
		$m=$this->get_var('m',date("m"));
		$y=$this->get_var('y',date("Y"));
		$d2=$this->get_var('d2',date("d"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));
			
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		if($is_inpatient=='f') {
			$tpl->assign(array(
				'TITLE'	=>	'List Perjanjian Pasien Rawat Jalan',
				'rawat'	=>	'Jalan',
				));
		} else {
			$tpl->assign(array(
				'TITLE'	=>	'List Perjanjian Pasien Rawat Inap',
				'rawat'	=>	'Inap',
				));
		}
		$tpl->assign(array(
				'start'		=>	$dp->dbtstamp2string($start),
				'end'		=>	$dp->dbtstamp2string($end),
				'PRINT_URL'	=>	'?mod=print_patient_perjanjian_new&is_inpatient='.$is_inpatient.'&d='.$d.'&m='.$m.'&y='.$y.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&printable=yes&'.MYSID
			));
		
		$sql = "
				select a.pid,b.regpid,a.name_real,a.addr_str
					   ,a.ph_code, a.ph_nr, c.name_formal
					   , e.name_real as dokter, d.start_hour, d.end_hour
				from person a, regpatient b
							   LEFT JOIN doctor_schedule d ON (b.dsid=d.dsid)
							   LEFT JOIN person e ON (d.pid=e.pid)
					 , department c
				where a.pid=b.pid and b.is_perjanjian='t' 
					  and b.is_inpatient = '$is_inpatient' 
					  and date(b.reg_date) between '$start' and '$end' 
					  and b.current_dept_nr=c.did
				";		
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,50,50);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row >50)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF) {
			$tpl->assign('KOSONG','Tidak Ada Pasien Perjanjian Untuk Periode '.$dp->dbtstamp2string($start).' s/d '.$dp->dbtstamp2string($end));
			$tpl->assign('row','');
		}else $tpl->assign('KOSONG','');
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'BG'			=>	($no++%2==1)?"#939393" :"#F5F5F5",
				'VNOURUT'		=>	$no,
				'VNORM'   		=> 	$this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'			=>	$rs->fields['name_real'],
				'VALAMAT' 		=> 	$rs->fields['alamat'],
				'VDOC'			=>	$rs->fields['ph_code'].' '.$rs->fields['ph_nr'],
				'UNIT'			=>	$rs->fields['name_formal'],	
				'DK'			=>	$rs->fields['dokter'],
				'JP'			=>	$rs->fields['start_hour'].' - '.$rs->fields['end_hour'],
				'ONCLICK_CANCEL'=>	"?mod=patient_perjanjian_cancel&cmd=cancel_registration&act=is_perj&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}
			

}
?>
