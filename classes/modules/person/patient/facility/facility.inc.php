<?php
Base::loadClass('dateparse');
/**
 *
 * @author Erik CYo
 * @since 15 maret 2012
 */
class facility extends patient
{
    var $tpl = null;
	var $modname = "facility";
    var $page_msg = "";
	
    function facility(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('patient_facility: base class not loaded');
        }
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("patient_facility: undefined method $func");
        }
    }
	
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_admit_facility($base);
        }
    }
	
	function sub_view_flow(&$base)
    {
        $tpl =& $base->_get_tpl('patient_flow.html');
        $this->tpl =& $tpl;
    }
	
	function sub_admit_facility(&$base)
    {
		$set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

		if($set_mode == 't'){
			$tpl =& $base->_get_tpl('patient_form_admit_facility.html');
		}else{
			$tpl =& $base->_get_tpl('patient_form_admit_facility_ori.html');
		}
		$upid 	= $this->get_var('pid');		
        $regpid = $this->get_var('regpid');
        		
		$tpl->assign('ERR_MSG','');
        if ($this->page_msg != '') {
            $tpl->assign('ERR_MSG', $this->page_msg);
        }
		
		// Admit menus.
        $tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');

        // Medis menus.
        if($upid==0){ $tpl->assign('MED_MENU',''); }else{ $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template'); }
		
		$sql = "SELECT * FROM person WHERE pid='$upid'";
        $rs = $base->dbquery($sql);
        $dp = new DateParse();
        $this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);
	$this->_fill_static_patient_admit($base,$tpl);	
		$sql_f = "SELECT a.tdkname, a.ptiid 
					FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND
							b.ptsid = c.ptsid AND
							c.did = d.did AND
							lower(d.dept_code) = 'facility'
					ORDER BY LOWER(a.tdkname)";
		$rs_f = $base->dbQuery($sql_f);
		$vfasilitas = $rs_f->getMenu2('ptiid', '', true, false, 0, 'class="textbox"');
        
		$sql_dr = "select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f' ORDER BY nama ASC";
		$rs_dr 	= $base->dbQuery($sql_dr);
		$vdr 	= $rs_dr->getMenu2('doctor_id', '', true, false, 0, 'class="textbox"');
        
		$sql = 'SELECT a.nama, a.pid FROM list_dokter a';
		$rs = $base->dbquery($sql);
		$dlist = $rs->getMenu2('rujuk_id', $this->get_var('rujuk_id', ''), true, false, 0, 'class="textbox"');
		
		$tpl->assign(array(
		'NOREG'					=>	$base->getLang('No. Registrasi'),
		'TGLREG'				=>	$base->getLang('Tgl. Registrasi'),
		'NORM'					=>	$base->getLang('No. RM'),
		'BIRTH'					=>	$base->getLang('Tgl. Lahir *'),
		'NAMA_PASIEN'			=>	$base->getLang('Nama Pasien *'),
		'JK'					=>	$base->getLang('Jenis Kelamin *'),
		'ALAMAT_RUMAH'			=>	$base->getLang('Alamat Rumah *'),
		'NAMA KONTAK'			=>	$base->getLang('Contact Person'),
		'FASILITAS'				=>	$base->getLang('Fasilitas'),
		'MOBILE_NR'				=>	$base->getLang('Nomor HP *'),
		'PH_NR'					=>	$base->getLang('Nomor Telepon'),
		'VFASILITAS'			=>	$vfasilitas,
		'REGISTRASI_FASILITAS'	=>	$base->getLang('REGISTRASI FASILITAS RUMAH SAKIT'),
		'SAVE'					=>	$base->getLang('Simpan'),
		'BATAL'					=>	$base->getLang('Batal'),
		'DR'					=>	$base->getLang('Dokter Pemeriksa'),
		'VDR'					=>	$vdr,
		'DLIST'          => $dlist,
		));
                
        $this->tpl =& $tpl;
    }

    function sub_searchTindakan($base) /*{{{*/
	{
		$q   = $this->get_var('q');
		
		$sql = "SELECT a.ptiid,a.tdkname 
					FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND
							b.ptsid = c.ptsid AND
							c.did = d.did AND
							lower(d.dept_code) = 'facility' AND
							lower(a.tdkname) LIKE lower('%$q%')
					ORDER BY LOWER(a.tdkname)";
					
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
		 	echo $rs->fields['tdkname'].'|'.$rs->fields['ptiid']."\n";				
		 	$rs->moveNext();
		}
		die();
	}/*}}}*/
	
  	
	function sub_popup_tambah_facility($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_facility.html');
        $tpl->defineDynamicBlock(array('row'));
        $keyw = strtolower($this->get_var('keyw',''));
        $tpl->assign(array(
        'SID'  => MYSID,
        'KEYW' => $keyw,
        ));
		
		if($keyw!='') $addsql = " AND ( lower(a.tdkname) LIKE lower('%$keyw%') OR lower(a.tdkcode) LIKE lower('%$keyw%')) ";
		
		$sql = "SELECT a.ptiid,a.tdkname,a.tdkcode 
					FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND
							b.ptsid = c.ptsid AND
							c.did = d.did AND
							lower(d.dept_code) = 'facility'
							".$addsql."
					ORDER BY LOWER(a.tdkname)";
									
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
        if($rs->EOF)
        {
          $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }
		$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
        while (!$rs->EOF)
        {
            $tpl->AssignDynamic('row', array(
			'VNO'	   => $no++,
			'VTDKNAME' => $rs->fields['tdkname'],
			'VTDKCODE' => $rs->fields['tdkcode'],
			'VPTIID'   => $rs->fields['ptiid'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
		}
        $this->tpl = $tpl;
    }/*}}}*/
	
    function sub_do_admit(&$base)
    {		
	//   if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$pid 	= (int) $this->get_var('pid');
        $regpid = (int) $this->get_var('regpid');
		$create	= $_SESSION['userdata']->pid;
		$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), date('m'), date('d'), date('Y')));
        $now 	= date('Y-m-d H:i:s');
        $create	= $_SESSION['userdata']->pid;

		$tpa_id = $this->get_var('tpa_id', '', 'txt');
		$firm_tpa = $this->get_var('firm_tpa', '', 'txt');
		$coorporate = $this->get_var('coorporate', '', 'txt');

		$is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");
		
		$rec_regpatient['pid'] 			 = $pid;
		$rec_regpatient['is_inpatient']  = 'f';
		$rec_regpatient['is_icu'] 		 = 'f';
		$rec_regpatient['is_discharged'] = 'f';
		$rec_regpatient['is_in_dept'] 	 = 'f';
		$rec_regpatient['reg_date'] 	 =  $tstamp;
		$rec_regpatient['create_time'] 	 = $rec_regpatient['modify_time'] = $now;
		$rec_regpatient['create_id'] 	 = $rec_regpatient['modify_id'] = $create;
		$rec_regpatient['is_perjanjian'] = 'f';
		$rec_regpatient['ifirm_id']		= $this->get_var('ifirm_id',null);
		$rec_regpatient['firm_txt']		= $this->get_var('firm_txt');
		if($pid == 0){
		$rec_regpatient['nama_bebas'] 	 = $this->get_var('nama_bebas');
		$rec_regpatient['alamat_bebas']  = $this->get_var('alamat_bebas');
		#$rec_regpatient['lahir_bebas']   = $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
		#$rec_regpatient['lahir_bebas'] 	 = ($rec_regpatient['lahir_bebas'] == '--')?'':$rec_regpatient['lahir_bebas'];
		$rec_regpatient['lahir_bebas']	 = "'".$this->get_var('lahir_bebas')."'";
		$rec_regpatient['sex_bebas'] 	 = $this->get_var('sex_bebas');		
		$rec_regpatient['contact_person_bebas']	= $this->get_var('contact_person');
		$rec_regpatient['mobile_nr_bebas'] 	 	= $this->get_var('mobile_nr_bebas');		
		$rec_regpatient['ph_nr_bebas']			= $this->get_var('ph_code_bebas').$this->get_var('ph_nr_bebas');

		$rec_regpatient['tpa_id']			= $tpa_id;

		// S: Asuransi TPA
		$firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

		if (strpos($firm_tpa_raw, 'IF_') === 0) {
			$rec_regpatient['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$rec_regpatient['firm_tpa_source'] = 'insurance_firm';
		} elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
			$rec_regpatient['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$rec_regpatient['firm_tpa_source'] = 'master_asuransi';
		} else {
			$rec_regpatient['firm_tpa']        = '';
			$rec_regpatient['firm_tpa_source'] = '';
		}
		// E: Asuransi TPA

		$rec_regpatient['coorperate_id'] =$coorporate;

		}

		$rujukan = $this->get_var('rujukan',3);		
		$diterima_kembali = null;		

		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = null;
			$ref_spesialis = "";
		}
		elseif($rujukan == '2')  //dr dari luar
		{
			$ref_dr = "Dari Luar";
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// nama_luar_alm adalah field Nama Institusi yang sebenarnya dipakai di template (bukan nama_luar,
			// yang merupakan field lain milik section Faskes BPJS - beda konteks)
			$ref_name = $this->get_var('nama_luar_alm');
			$ref_addr = $this->get_var('alm_luar');
			// rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
			// sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
			$sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
			$rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = $this->get_var('diterima_kembali', 'f', 'txt');
			$ref_spesialis = $this->get_var('specialist_id');
		}
		elseif($rujukan == '3')	//keinginan sendiri
		{
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = null;
			$ref_spesialis = "";
		}elseif($rujukan == '4'){   //bpjs
			$ref_dr = "Faskes BPJS";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
			$diterima_kembali = null;
			$ref_spesialis = "";
		}
		$rec_regpatient['referrer_name'] 	= $ref_name;
        $rec_regpatient['referrer_address'] = $ref_addr;
        $rec_regpatient['referrer_dr'] 		= $ref_dr;
        $rec_regpatient['referrer_internal_dr'] = $ref_int_dr;
		$rec_regpatient['rdid'] = $rdid;
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
		// id_perujuk_luar (perujuk luar RS, termasuk hasil mapping Corporate utk PERUSAHAAN / CORPORATE INSURANCE)
		// sebelumnya tidak pernah tersimpan di registrasi Facility. Nilainya dari hidden #plid (diisi get_perujuk di JS).
		$plid_perujuk_luar = $this->get_var('plid', '', 'int');
		$rec_regpatient['id_perujuk_luar'] = ($rujukan == '2' && $plid_perujuk_luar) ? $plid_perujuk_luar : null;
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END
				
		$did = $base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) = 'facility'");
		$rec_regpatient['current_dept_nr'] = $did;
		
		//$base->kcfg['soft_error'] = true; //di comment karena ada error message di trigger, ntar ngga keluar
		$ok = false;		
		$base->db->beginTrans();
		
		//insert regpatient
		$sql  = "SELECT * FROM regpatient WHERE 1=2";
		$res  =& $base->dbQuery($sql);
		$sql  = $base->db->getInsertSQL($res,$rec_regpatient);
		$ok  = $base->dbquery($sql);
		
		if($ok)
		{
			$sql = "SELECT currval('regpatient_regpid_seq'::text)";
			$newregpid = $base->dbGetOne($sql);
		}
		$doctor_id = $this->get_var('doctor_id',0);
		$rec_facility['regpid'] 		= $newregpid;
		$rec_facility['tgl_tindakan'] 	= $tstamp;
		$rec_facility['doctor_id'] 		= $doctor_id;
		$rec_facility['create_time'] 	= $rec_facility['modify_time'] = $skr;
		$rec_facility['create_id'] 		= $rec_facility['modify_id'] = $create;
		$rec_facility['is_tub'] 		= 'n';
		
		//insert tindakan
		$ptiid = $this->P['ptiid'];
		if(!empty($ptiid)){
			foreach($ptiid as $k=>$v)
			{
				/*$sql_pttid = "SELECT b.pttid
				FROM poly_tdk_list a
					 JOIN poly_tdk_tarif b ON b.ptiid=a.ptiid
				WHERE a.ptiid=".@intval($v)." AND b.hcid=0 AND b.ttid=1 AND fgid = 1";*/
				
				if(!empty($this->get_var('ifirm_id'))) {
					$fgid = 4;
				} else {
					$fgid =1;
				}
				$sql_pttid = "SELECT pttid
								FROM poly_tdk_tarif 
								WHERE ptiid=".@intval($v)." AND hcid=0 AND ttid=1 AND fgid = $fgid AND 
										periode_start <= now() AND is_active = 't' AND tarif_tdk > 0
								ORDER BY periode_start DESC
								LIMIT 1";
				
				$pttid = $base->dbGetOne($sql_pttid);
				if($pttid==NULL){
					$namatdk =  $base->dbGetOne("SELECT a.tdkname FROM poly_tdk_list a WHERE a.ptiid=".@intval($v));
					$base->db->RollbackTrans();
					die("<script language=\"\">alert('Belum Ada Tarif untuk tindakan ".$namatdk."');window.location.replace(\"?mod=patient_admit_facility&pid=$pid&".MYSID."\");</script>");
				}else{
					$rec_facility['ptiid'] 	= @intval($v);
					$rec_facility['pttid']  = $pttid; // ?
					$rec_facility['jumlah'] = $this->P['jumlah'][$k];
					$rec_facility['did'] 	= $did;
					$sqlx = 'SELECT * FROM patient_tindakan WHERE 1=2';
					$resx =& $base->dbQuery($sqlx);
					$sqlx = $base->db->getInsertSQL($resx, $rec_facility);		
					if($ok) $ok = $base->dbquery($sqlx);
				}
			}
		}
		
		if($base->db->debug==true){
			$base->db->RollbackTrans();
            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
			die();
		}
		
		if($ok)
        {
			$base->db->commitTrans();

			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// catat Asal Rujukan (rdid) - dan Nama Perujuk (plnprid) kalau ada institusinya - ke perujuk_luar_registrasi_ref
			if ($rujukan == 2 && $rdid)
			{
				$plnprid = $this->get_var('plnprid', '', 'int');
				$sudah_ada = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE regpid = {$newregpid}");
				if ($sudah_ada < 1)
				{
					$rs_plrr = $base->dbQuery("SELECT * FROM perujuk_luar_registrasi_ref WHERE 1=2");
					$rec_plrr = array();
					// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
					// field kedua disimpan sbg plid_child (DOKTER/PRIVATE_INSURANCE/FASKES) atau mnpid (tipe lain) -
					// keduanya entitas asli (perujuk_luar.plid / mst_nama_perujuk.mnpid), bukan lagi ID tabel mapping
					$plid_parent = $this->get_var('plid', '', 'int');
					$rdid_code = $this->get_effective_referrer_dept_code($base, $rdid);
					$rec_plrr['plid_parent'] = $plid_parent ? $plid_parent : null;
					if ($rdid_code == 'DOKTER' || $rdid_code == 'PRIVATE_INSURANCE' || $rdid_code == 'FASKES') $rec_plrr['plid_child'] = $plnprid ? $plnprid : null;
					else $rec_plrr['mnpid'] = $plnprid ? $plnprid : null;
					// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
					$rec_plrr['rdid']    = $rdid;
					$rec_plrr['regpid']  = $newregpid;
					$base->dbQuery($base->db->getInsertSQL($rs_plrr, $rec_plrr));
				}
			}
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

			die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid=0&regpid=".$newregpid."&".MYSID."');</script>");
		}
        else
        {
			$base->db->RollbackTrans();
			$this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' . $base->db->errormsg();
        }
	   
    }

}
?>
