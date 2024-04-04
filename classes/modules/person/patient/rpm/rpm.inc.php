<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * TODO:
 * - Riwayat Pasien Meninggal
 * Update Shandy Rizal on 29 Januari 2004
*/

class rpm extends patient
{
	var $tpl = "";
	var $modname = "Patient";
	
	function sub_riwayat_pasienmeninggal($base)/*{{{*/
	{
		$dt = new dateParse();
		$pid = $this->get_var('pid');
		$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE pid=$pid AND reg_status='dead'");
		$tpl = $base->_get_tpl('rpm.html');
		$this->_fill_dynamic_pasienmeninggal($base,$tpl,$regpid);
	  $d=$this->get_var('d');
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);
    //untk tgl search
    $tgls = "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    /*$tpl->Assign('KONFERENSI_TGL',$tgls);
		//utk pemeriksaan
		$str_pemeriksaan = '';
		$sql = "SELECT a.*,e.lpname,c.result FROM lab_order_chem a,regpatient b,lab_order_chem_detail c,lab_test_param d,lab_param e WHERE b.regpid=$regpid AND b.regpid=a.regpid AND a.locid=c.locid AND c.ltpid=d.ltpid AND d.lpid=e.lpid AND c.result<>''";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)	$str_pemeriksaan = 'Pemeriksaan Laboratorium :'.chr(13);
		while (!$rs->EOF)
		{
			$str_pemeriksaan.=$rs->fields['lpname'].' = '.$rs->fields['result'].''.chr(13);
			$rs->MoveNext();
		}		
		//utk radiologi  
		$sql = "SELECT a.diagnosa,b.jenis_periksa FROM radiologi_order a,radiologi_setup b WHERE a.regpid=$regpid AND a.rsid=b.rsid AND a.diagnosa<>''";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)	$str_pemeriksaan.='Pemeriksaan Radiologi :'.chr(13);
		while (!$rs->EOF)
		{
			$str_pemeriksaan.=$rs->fields['jenis_periksa'].' = '.$rs->fields['diagnosa'].''.chr(13);
			$rs->MoveNext();
		}
		//utk pemakaian alat
		$sql = "SELECT a.diagnosa,b.shortname FROM patient_alat a,equipment b WHERE a.regpid=$regpid AND a.eqid=b.eqid AND a.diagnosa<>''";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)	$str_pemeriksaan.='Pemakaian Alat :'.chr(13);
		while (!$rs->EOF)
		{
			$str_pemeriksaan.=$rs->fields['shortname'].' = '.$rs->fields['diagnosa'].''.chr(13);
			$rs->MoveNext();
		}		
		$tpl->assign('VPEMERIKSAAN',$str_pemeriksaan);

		*/
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_print_rpm($base)/*{{{*/
	{
		$dt = new dateParse();
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('print_rpm.html');
		$this->_fill_dynamic_pasienmeninggal($base,$tpl,$regpid);
		//$tgl_konferensi = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d');
		
		$keluhan_masuk = $this->get_var('keluhan_msk');
		//$pemeriksaan = $this->get_var('pemeriksaan');
		$diagnosa = $this->get_var('diagnosa');
		$therapy = $this->get_var('therapy');
		$tindakan = $this->get_var('tindakan');
		$upaya = $this->get_var('tindakan_klinis');
		$sebab_mati = $this->get_var('sebab_kematian');
		$cat_konferensi = $this->get_var('cat_kon');
		//$sebab_utama = $this->get_var('kematian_utama');
		//$sebab_sekunder = $this->get_var('kematian_sekunder');
		//$cat_konferensi = $this->get_var('cat_konferensi');
		$cm_id = $_SESSION['userdata']->pid;
		$act=$this->get_var('act');
		//fill static

		$sqldead = "SELECT a.*,AGE(cast(cast(a.date_birth as text) as timestamp)) as umurp,b.*,d.dept_code,d.name_short FROM person a,department d,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid AND b.current_dept_nr=d.did";
		$rsdead = $base->dbquery($sqldead);

		$doc_id = $rsdead->fields['doctor_id'] ;
		$tgl_dead = $rsdead->fields['discharge_date'];
		
		if($act=='ps')
		{
			$sql="INSERT INTO rpm(pid,dead_date,keluhan_masuk,diagnosa,therapy,tindakan,upaya,sebab_mati,cat_konferensi,doctor_id,modify_id,create_id) VALUES('{$pid}','{$tgl_dead}','{$keluhan_masuk}','{$diagnosa}','{$therapy}','{$tindakan}','{$upaya}','{$sebab_mati}','{$cat_konferensi}','{$doc_id}','{$cm_id}','{$cm_id}')";
			$rs = $base->dbquery($sql);	
		}
		$sql="SELECT * FROM rpm WHERE pid=$pid";
		$rs = $base->dbquery($sql);	

		$tpl->assign(array(
					'VKELUHAN'	=>	nl2br($rs->fields['keluhan_masuk']),
					//'VPEMERIKSAAN'	=>	nl2br($rs->fields['pemeriksaan']),
					'VDIAG'	=>	nl2br($rs->fields['diagnosa']),
					'VTHERAPHY'	=>	nl2br($rs->fields['therapy']),
					'VTINDAKAN'	=>	nl2br($rs->fields['tindakan']),
					'VTINDK_KLINIS'	=>	nl2br($rs->fields['upaya']),
					'VSEBAB_MATI'=>nl2br($rs->fields['sebab_mati']),
					//'VMTUTAMA'	=>	nl2br($rs->fields['sebab_utama']),
					//'VMTSEKUNDER'	=>	nl2br($rs->fields['sebab_sekunder']),
					'VCAT_KONF'	=>	nl2br($rs->fields['cat_konferensi']),
					//'KONFERENSI_TGL'	=>	$dt->dbtstamp2string($rs->fields['tgl_konferensi']),
					'DOKTER_YGMERAWAT'	=>	$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
					));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_open_page_rpm($base)/*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');

		$sql="SELECT rpmid,pid FROM rpm WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		$rpmid=$rs->fields['rpmid'];

		if($rpmid)
		{
			$this->sub_print_rpm($base);
		}
		else
		{
			$this->sub_riwayat_pasienmeninggal($base);
		}
		//$this->sub_riwayat_pasienmeninggal($base);
	}/*}}}*/

	//---------------Private Function-------------------//
	function _fill_dynamic_pasienmeninggal($base,&$tpl,$regpid)/*{{{*/
	{
		$d = new dateParse();
		$pid = $this->get_var('pid');
		$sql = "SELECT a.*,AGE(cast(cast(date(b.discharge_date) as text) as timestamp),cast(cast(a.date_birth as text) as timestamp)) as umurp,b.*,d.dept_code,d.name_short FROM person a,department d,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid AND b.current_dept_nr=d.did";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));
		$tpl->assign(array(
					'NMLENGKAP'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
					'UMUR'	=>	$umur,
					'SEX'	=>	 ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'NORM'	=>	$this->get_medical_record_id($this->get_var('pid')),
					'AGAMA'	=>	ucwords($rs->fields['religion']),
					'PENGIRIM'	=>	($rs->fields['is_inpatient']=='f')?$rs->fields['referrer_dr']:$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
					'ALMT'	=>	ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].' '.$rs->fields['addr_zip']),
					'RUANG'	=>	($rs->fields['is_inpatient']=='f')?ucwords($rs->fields['name_short']):$base->dbGetOne("SELECT a.room_prefix||' '||a.room_nr FROM hotel_room a,hotel_bed b WHERE a.hrid=b.hrid AND b.hbid='{$rs->fields['current_bed_nr']}'"),
					'TGL_MSK'	=>	$d->dbtstamp2string($rs->fields['reg_date']),
					'JAM_MSK'	=>	substr($rs->fields['reg_date'],11,5),
					'TGL_MATI'	=>	$d->dbtstamp2string($rs->fields['discharge_date']),
					'JAM_MATI'	=>	substr($rs->fields['discharge_date'],11,5),
					'DEPT'	=>	ucwords($rs->fields['name_short']),
					'DOKTER_YGMERAWAT'	=>	$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
					'KEWARGA'	=>	ucwords($rs->fields['citizenship']),
					'PID'	=>	$pid,
					'REGPID'	=>	$regpid,
					'VNOW'	=>	$d->dbtstamp2string(date("Y-m-d")),
					'PRINT'	=>	$base->getLang('Print')
					));
	}/*}}}*/
}

