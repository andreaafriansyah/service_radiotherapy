<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @Last edited by Luki R (luki@terakorp.com) [Fri Feb 27 11:01:38 WIT 2004]
 * TODO:
 * - Previvew R2K
*/

class rrk extends patient
{
	var $tpl = "";
	var $modname = "RRK";
	
	function sub_rrk_preview($base)/*{{{*/
	{
		
		$pid = $this->get_var('pid');
		// chek first wheater is admitted
	    $sql_cek = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid FROM person a WHERE a.pid='$pid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		$rs_cek = $base->dbQuery($sql_cek);
		if($rs_cek->fields['is_admitted']=='f')
		{
die(''.$base->getLang('Maaf, R2K belum bisa di preview karena pasien belum punya catatan medis. Silahkan Registrasi Pelayanan').'');
		}
		// end of cek		

		$dt = new DateParse;
		$regpid = '';

			if($base->dbGetOne("SELECT COUNT(regpid) FROM regpatient WHERE pid=$pid AND is_discharged='f'")=='')
					die("<SCRIPT LANGUAGE=\"JavaScript\">window.alert(\"".$base->getLang('Harap Melakukan Registrasi Terlebih Dahulu')."\");window.close();</SCRIPT>");
		$tpl = $base->_get_tpl('r2k.html');
		$this->_fill_dynamicr2k($base,$tpl,$pid,$dt,$regpid);	
		
		// $sql = "SELECT * FROM rrk WHERE regpid=$regpid";
		$sql = "SELECT 1=2";
		$rs = $base->dbquery($sql);
    
    $tpl->assign(array(
					'RP_SEKARANG' => $rs->fields['rp_sekarang'],
					'RP_DAHULU'		=> $rs->fields['rp_dahulu'],
					'P_FISIK'			=> $rs->fields['p_fisik'],
					'P_PENUNJANG' => $rs->fields['p_penunjang'],
					'DIAG_KERJA'	=> $rs->fields['diag_kerja'],
					'THERAPI'			=> $rs->fields['therapi'],
					'R_PENYULUHAN' => $rs->fields['r_penyuluhan'],
					'TDK_LANJUT'	=> $rs->fields['tdk_lanjut'],					
					'PID'					=>	$pid,
					'IDENTIFIKASI_PASIEN'=>$base->getLang('IDENTIFIKASI PASIEN'),
					'RINGKASAN_RIWAYAT_KLINIK'=>$base->getLang('RINGKASAN RIWAYAT KLINIK'),
					'Nama'=>$base->getLang('Nama'),
					'No.Registrasi' =>$base->getLang('No.Registrasi'),
					'No.RM' =>$base->getLang('No.RM'),
					'Tgl.Registrasi' =>$base->getLang('Tgl.Registrasi'),
					'Tgl.Cetak' =>$base->getLang('Tgl Cetak'),
					'Dokter' =>$base->getLang('Dokter'),
					'Tempat_Lahir' =>$base->getLang('Tempat Lahir'),
					'Tgl. Lahir' =>$base->getLang('Tgl. Lahir'),
					'Jenis_Kelamin' =>$base->getLang('Jenis Kelamin'),
					'No.KTP' =>$base->getLang('No KTP'),
					'Kebangsaan' =>$base->getLang('Kebangsaan'),
					'Suku' =>$base->getLang('Suku'),
					'Agama'=>$base->getLang('Agama'),
					'Umur' =>$base->getLang('Umur'),
					'Pemberitahuan' =>$base->getLang('Pemberitahuan'),
					'Hub' =>$base->getLang('Hubungan'),
					'Telp' =>$base->getLang('Telepon'),
					'Alamat' =>$base->getLang('Alamat'),
					'Pendidikan_Pasien' =>$base->getLang('Pendidikan terakhir'),
					'Pekerjaan' =>$base->getLang('Pekerjaan'),
					'Alamat_Kantor' =>$base->getLang('Alamat Kantor'),
					'Dokter_Pengirim' =>$base->getLang('Dokter Pengirim'),
					'Gol.Darah' =>$base->getLang('Golongan Darah'),
					'Diet'=>$base->getLang('diet'),
					'Alergi' =>$base->getLang('Alergi'),
					'DATA_DASAR_MEDIS'=>$base->getLang('DATA DASAR MEDIS'),
					'Tgl' =>$base->getLang('Tgl'),
					'hal'=>$base->getLang('halaman'),
					'simpan'=>$base->getLang('Simpan'),
					'tutup'=>$base->getLang('tutup'),
					'REGPID'			=>	$regpid,
					));
    
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_r2k_act($base)/*{{{*/
	{
		switch (trim($this->get_var('cmd')))
		{
      case 'print1':
			case 'print hal.1' :				
				$dt = new DateParse;
				$pid = $this->get_var('pid');
				$regpid = '';
        if ($this->get_var('printable') == 'yes')
        {
				  $tpl = $base->_get_tpl('r2k_prev1_printable.html');
        }
        else
        {
				  $tpl = $base->_get_tpl('r2k_prev1.html');
        }
				$this->_fill_dynamicr2k($base,$tpl,$pid,$dt,$regpid);	
				
				$sql = "SELECT * FROM rrk WHERE regpid=$regpid";
				$rs = $base->dbquery($sql);
				$tpl->assign(array(
							'RP_SEKARANG' => ($this->get_var('rp_sekarang')!='')?nl2br($this->get_var('rp_sekarang')):nl2br($rs->fields['rp_sekarang']),
							//'RP_SEKARANG0' => nl2br($rs->fields['rp_sekarang']),
							'RP_DAHULU' => ($this->get_var('rp_dahulu')!='')?nl2br($this->get_var('rp_dahulu')):nl2br($rs->fields['rp_dahulu']),
							'P_FISIK' => ($this->get_var('p_fisik')!='')?nl2br($this->get_var('p_fisik')):nl2br($rs->fields['p_fisik']),
							'PID'	=>	$pid,
							'REGPID'	=>	$regpid
							));
				$this->_save_r2k($base);
				$this->tpl = $tpl;
				break;
      case 'print2':
			case 'print hal.2' :
				$dt = new DateParse;
				$pid = $this->get_var('pid');
				$regpid = $this->get_var('regpid');
        if ($this->get_var('printable') == 'yes')
        {
				  $tpl = $base->_get_tpl('r2k_prev2_printable.html');
        }
        else
        {
				  $tpl = $base->_get_tpl('r2k_prev2.html');
        }
				
				$sql = "SELECT * FROM rrk WHERE regpid=$regpid";				
				$rs = $base->dbquery($sql);
				$dokter = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id']):'';
				if ($rs->fields['doctor_id']!='')
				{
					$nohp = ($base->dbGetOne("SELECT mobile_nr FROM person WHERE pid=".intval($rs->fields['doctor_id']))!='')?$base->dbGetOne("SELECT mobile_nr FROM person WHERE pid=".intval($rs->fields['doctor_id'])):'.................... ';
				}
				else $nohp='.................... ';
				$tpl->assign(array(
							'P_PENUNJANG' => ($this->get_var('p_penunjang')!='')?nl2br($this->get_var('p_penunjang')):nl2br($rs->fields['p_penunjang']),
							'DIAG_KERJA' => ($this->get_var('diag_kerja')!='')?nl2br($this->get_var('diag_kerja')):nl2br($rs->fields['diag_kerja']),
							'THERAPI' => ($this->get_var('therapi')!='')?nl2br($this->get_var('therapi')):nl2br($rs->fields['therapi']),
							'R_PENYULUHAN' => ($this->get_var('r_penyuluhan')!='')?nl2br($this->get_var('r_penyuluhan')):nl2br($rs->fields['r_penyuluhan']),
							'TDK_LANJUT' => ($this->get_var('tdk_lanjut')!='')?nl2br($this->get_var('tdk_lanjut')):nl2br($rs->fields['tdk_lanjut']),
							'TGL_PRINT'	=>	$dt->dbtstamp2string(date('Y-m-d')),
							'JAM_PRINT' => date("H:i"),
							'NAMA_DOKTER' => $dokter,
							'NOHP_DOC' => $nohp,
							'NOPAGER_DOC' => '....................',
							'SID'	=>	MYSID,
							'PID'	=>	$pid,
							'BACK' => $base->getLang('kembali'),
							'REGPID'	=>	$regpid
							));
				$this->_save_r2k($base);
				$this->tpl = $tpl;
				break;
			case 'simpan' :
				$this->_save_r2k($base);
				$this->sub_rrk_preview($base);
				break;
		}
	}/*}}}*/

	//------private function-------
	function _fill_dynamicr2k($base,&$tpl,$pid,$dt,&$regpid)/*{{{*/
	{
    //COMPANY
    	$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");		

    $tpl->assign(array(
          'VCOMPANY'	=> $base->getLang($company),
          'VADDRESS'	=> $base->getLang($address),
          'PHONEFAX'	=> $base->getLang('Phone/Fax'),
          'VPHONE'	=> $phone,
          'VCITY'	=> $city,
          'VPROV'	=> $base->getLang($provinsi),
          ));


		//sql select data pasien
		$sql = "SELECT *,AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		
		$umur = str_replace('mon','Bulan',str_replace('days','Hari',str_replace('years','Tahun',str_replace('17:00','',$rs->fields['umurp']))));
		if ($rs->fields['ph_nr'])
		{
			$hp = ($rs->fields['mobile_nr']!='')?'/'.$rs->fields['mobile_nr']:'';
			$telp_contact=$rs->fields['ph_code'].'-'.$rs->fields['ph_nr'].$hp;
		}
	 	if ($rs->fields['office_ph_nr'])
		{
			$telp_kantor=$rs->fields['office_ph_code'].'-'.$rs->fields['office_ph_nr'];
		}
		$pid = $rs->fields['pid'];
		//sql patient yg sedang dirawat
		$sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.rdid,a.reg_date,a.referrer_name,a.referrer_address FROM regpatient a WHERE a.pid=$pid ORDER BY regpid DESC LIMIT 1";

		$rs_doc = $base->dbquery($sql);
		if (!$rs_doc->EOF)
		{
			$regpid = $rs_doc->fields['regpid'];
			$diagnosa = $rs_doc->fields['referrer_diagnosis'];
			$dokter = $rs_doc->fields['doctor'];
			if ($rs_doc->fields['referrer_dr']=='Dokter BMC')
			{
				$nmpengirim=$dokter;
				$alamat_pengirim= "&nbsp;".$base->dbGetOne('select data from configs where confname=\'company_address\'');
				$telp_pengirim='<b>Phone/Fax : </b>'.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
			}
			elseif ($rs_doc->fields['referrer_dr']=='Dari Luar')
			{
				
				$nmpengirim=$rs_doc->fields['referrer_name'];
				$alamat_pengirim= ucwords($rs_doc->fields['referrer_address']);
				$telp_pengirim='';
			}	
				else
			{
				$nmpengirim=$rs_doc->fields['referrer_dr'];
				$alamat_pengirim='';
				$telp_pengirim='';
			}
		}
    $sql="SELECT * FROM regpatient WHERE regpid='{$regpid}'";
    $rs_reg=$base->dbquery($sql);
		$tpl->assign(array(
					'NORM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NREG'	=>	$this->get_admit_id($rs_doc->fields['regpid']),
					'TGL'	=>	$dt->dbtstamp2string($rs_doc->fields['reg_date']),
					'JAM'	=>	substr($rs_doc->fields['reg_date'],11,5),
					'NM_LENGKAP'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),					
					'TPT_TGLLHR'	=>	ucwords($rs->fields['birth_place']),
					'TGL_LAHIR'	=>	$dt->dbtstamp2string($rs->fields['date_birth']),
					'BGS'	=>	strtoupper($rs->fields['citizenship']),
					'NOKTP'	=>	$rs->fields['nat_id_nr'],
					'UMUR'	=>	$umur,
					//'ALMT_TETAP'	=>	ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].' '.$rs->fields['addr_zip']),
					'ALMT_TETAP'=> ucwords($rs->fields['addr_str'].", ".$rs->fields['kelurahan'].", ".$rs->fields['kecamatan']).",".ucwords($rs->fields['kabupaten']." ".$rs->fields['addr_city']." ".$rs->fields['addr_province']." ".$rs->fields['addr_zip']),
					'SEX'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'STATUS'	=>	$rs->fields['status'],
					'SUKU'	=>	$rs->fields['ethnic_orig'],
					'AGAMA'	=>	ucwords($rs->fields['religion']),
					'ALMT_LOKAL'	=>	'',
					'NMCONTACT'	=>	ucwords($rs->fields['contact_person']),
					'ALMT_CONTACT'	=>	ucwords($rs->fields['contact_addr'].' '.$rs->fields['contact_city'].' '.$rs->fields['contact_zip']),
					'HUB'	=>	ucwords($rs->fields['contact_relation']),
					'TELP'	=>	$telp_contact,
					'PENDIDIKAN'	=>	ucwords($rs->fields['last_education']),
					'DOKTER'	=>	$dokter,
					'PEKERJAAN'	=>	ucwords($rs->fields['job']),
					'KANTOR'	=>	ucwords($rs->fields['workplace']),
					'ALMT_KANTOR'	=>		ucwords($rs->fields['office_addr']),
					'TELP_KANTOR'	=>	$telp_kantor,
					'NM_PENGIRIM'	=>	$nmpengirim,
					'ALMT_P'	=>	($alamat_pengirim!='')?'Alamat :':'',
					'TELP_P'	=>	($telp_pengirim!='')?'Telp : ':'',
					'ALMT_PENGIRIM'	=>	$alamat_pengirim,
					'TELP_PENGIRIM'	=>	$telp_pengirim,
					'GOLDARAH'	=>	strtoupper($rs->fields['blood_group']),
					'DIET'	=>	'',
          'REG_PRO'=>ucwords($rs_reg->fields['reg_procedure']),
          'PENJAMIN'=>($rs_reg->fields['ifirm_id']!='')?$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='{$rs_reg->fields['ifirm_id']}'"):'',
          'NOPOL'=>$rs_reg->fields['nopeg'],
					'ALERGI'	=>	ucwords($rs->fields['alergy']),
					'DIAGNOSA_MSK'	=>	$diagnosa,
					'ICDX'	=>	$icdx,
					'TGL_PRINT'	=>	$dt->dbtstamp2string(date('Y-m-d')),
					'JAM_PRINT' => date("H:i"),
					'NAMA_DOKTER' => $dokter,
					'NOHP_DOC' => ($base->dbGetOne("SELECT mobile_nr FROM person WHERE pid=".intval($rs_doc->fields['doctor_id']))!='')?$base->dbGetOne("SELECT mobile_nr FROM person WHERE pid=".intval($rs_doc->fields['doctor_id'])):'.................... ',
					'NOPAGER_DOC' => '....................',
					'DOCTOR_ID'	=> $rs_doc->fields['doctor_id'],
					'SID'	=>	SID,
					'PID'	=>	$pid,
					'BACK' => $base->getLang('kembali')
				));
	}/*}}}*/

	function _save_r2k($base)/*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		if (($regpid)&&($this->get_var('doctor_id')))
		{
			$record['regpid'] = $regpid;
			$record['rp_sekarang'] = $this->get_var('rp_sekarang');
			$record['rp_dahulu'] = $this->get_var('rp_dahulu');
			$record['p_fisik'] = $this->get_var('p_fisik');
			$record['p_penunjang'] = $this->get_var('p_penunjang');
			$record['diag_kerja'] = $this->get_var('diag_kerja');
			$record['therapi'] = $this->get_var('therapi');
			$record['r_penyuluhan'] = $this->get_var('r_penyuluhan');
			$record['tdk_lanjut'] = $this->get_var('tdk_lanjut');
			$record['r_penyuluhan'] = $this->get_var('r_penyuluhan');
			$record['tdk_lanjut'] = $this->get_var('tdk_lanjut');
			$record['doctor_id'] = $this->get_var('doctor_id');
					
			//check data rrk yg sudah ada
			$check = $base->dbGetOne("SELECT rrkid FROM rrk WHERE regpid=$regpid");
			$sql = "SELECT * FROM rrk WHERE regpid=$regpid";
			$rs  = $base->dbquery($sql);
			if ($check!='') $sql=$base->db->getUpdateSQL($rs,$record,false,true);
			else 	$sql=$base->db->getInsertSQL($rs,$record,false,true);
			$ok = $base->dbquery($sql);
		}
	}/*}}}*/
}

?>
