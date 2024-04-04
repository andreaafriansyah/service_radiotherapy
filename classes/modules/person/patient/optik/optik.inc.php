<?php
	/**
 	* @author Rahmat <rahmat.hidayat@terakorp.com>
 	* @since [Wed Des 14 09:20:15 WIB 2016]
 	*/

 	loadClass('dateparse');

	class optik extends patient
	{
	    var $tpl = null;
		var $modname = "optik";
	    var $page_msg = "";

	    function optik (&$base, $submenu = '') /*{{{*/
	    {
	        if (!defined('BASE_LOADED'))
	            die('patient_optik: base class not loaded');

	        //run parent's constructor
    		$this->modules();

	        $function = "sub_$submenu";
	        if (method_exists($this, $function))
	            $this->$function($base);
	        else
	            htmldie("patient_optik: undefined method $func");
	    } /*}}}*/

	    function sub_controller (&$base) /*{{{*/
	    {
	        $submenu = $this->get_var('cmd');

	        $function = "sub_$submenu";
	        if (method_exists($this, $function) && (!eregi('controller', $submenu)))
	            $this->$function($base);
	        else
	            $this->sub_admit_optik($base);
	    } /*}}}*/

		function sub_view_flow (&$base) /*{{{*/
	    {
	        $tpl =& $base->_get_tpl('patient_flow.html');
	        $this->tpl =& $tpl;
	    } /*}}}*/

	    function sub_admit_optik (&$base) /*{{{*/
	    {
	        $tpl =& $base->_get_tpl('patient_form_admit_optik.html');

			$upid 	= $this->get_var('pid');
	        $regpid = $this->get_var('regpid');

			$tpl->assign('ERR_MSG', '');
	        if ($this->page_msg)
	            $tpl->assign('ERR_MSG', $this->page_msg);

			// Admit menus.
	        $tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid, 'f', $this->get_var('is_perj')), 'template');

	        // Medis menus.
	        if ($upid == 0)
	        	$tpl->assign('MED_MENU', '');
	        else
	        	$tpl->Assign('MED_MENU', $this->_get_med_menu($base, null), 'template');

			$sql = "SELECT * FROM person WHERE pid = ".$upid;
	        $rs = $base->dbQuery($sql);

	        $dp = New DateParse;
	        $this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);
		        $this->_fill_static_patient_admit($base,$tpl);

	        $doctor_id = $this->get_var('doctor_id', -462);
			$sql_dr = "SELECT nama, pid FROM list_dokter WHERE is_discharged = 'f' AND is_dead = 'f' ORDER BY nama";
			$rs_dr = $base->dbQuery($sql_dr);
			$vdr = $rs_dr->getMenu2('doctor_id', $doctor_id, false, false, 0, 'class="textbox"');

			$tpl->assign(array(
				'REGISTRASI_OPTIK'	=> $base->getLang('REGISTRASI OPTIK'),
				'NOREG'				=> $base->getLang('No. Registrasi'),
				'TGLREG'			=> $base->getLang('Tgl. Registrasi'),
				'NORM'				=> $base->getLang('No. RM'),
				'BIRTH'				=> $base->getLang('Tgl. Lahir *'),
				'NAMA_PASIEN'		=> $base->getLang('Nama Pasien *'),
				'JK'				=> $base->getLang('Jenis Kelamin *'),
				'ALAMAT_RUMAH'		=> $base->getLang('Alamat Rumah *'),
				'NAMA KONTAK'		=> $base->getLang('Contact Person'),
				'MOBILE_NR'			=> $base->getLang('Nomor HP *'),
				'PH_NR'				=> $base->getLang('Nomor Telepon'),
				'DR'				=> $base->getLang('Dokter Pemeriksa *'),
				'SAVE'				=> $base->getLang('Simpan'),
				'BATAL'				=> $base->getLang('Batal'),
				'VDR'				=> $vdr,
				'SID'				=> MYSID,
			));

	        $this->tpl =& $tpl;
    	} /*}}}*/

    	function sub_searchTindakan ($base) /*{{{*/
		{
			$q = $this->get_var('q');

			$sql = "SELECT a.ptiid, a.tdkname
					FROM poly_tdk_list a, poly_tdk_list_sub b, poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND b.ptsid = c.ptsid AND c.did = d.did
						AND LOWER(d.dept_code) = 'optik' AND LOWER(a.tdkname) LIKE LOWER('%$q%')
					ORDER BY LOWER(a.tdkname)";
			$rs  = $base->dbQuery($sql);

			while (!$rs->EOF) {
			 	echo $rs->fields['tdkname'].'|'.$rs->fields['ptiid']."\n";

			 	$rs->MoveNext();
			}

			die();
		} /*}}}*/

		function sub_popup_tambah_optik ($base) /*{{{*/
    	{
	        $tpl = $base->_get_tpl('select_optik.html');

	        $tpl->defineDynamicBlock(array('row'));
	        $keyw = strtolower($this->get_var('keyw', ''));

	        $tpl->assign(array(
	        	'KEYW' => $keyw,
	        	'SID'  => MYSID,
	        ));

			if ($keyw)
				$addSQL = " AND (LOWER(a.tdkname) LIKE LOWER('%$keyw%') OR LOWER(a.tdkcode) LIKE LOWER('%$keyw%'))";

			$sql = "SELECT a.ptiid, a.tdkname, a.tdkcode
					FROM poly_tdk_list a, poly_tdk_list_sub b, poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND b.ptsid = c.ptsid AND c.did = d.did
						AND LOWER(d.dept_code) = 'optik' $addSQL
					ORDER BY LOWER(a.tdkname)";

			if (!empty($this->P))
	            $arr = $this->P;
	        else if (!empty($this->Q))
	            $arr = $this->Q;

	        $p = new TeraNavbar($base, 'row');
	        $p->show_page_num = false;
	        $rs = $p->Execute($sql, ($base->kcfg['maxnum']), ($base->kcfg['maxnum']));
	        $l = "";
	        $links = $p->getlinks("all", "on");

	        if (count($links) > 0) {
	          	for ($y = 0; $y < count($links); $y++)
	            	$l .= $links[$y]."&nbsp;&nbsp;";

	          	$tpl->assign('PREVNEXT', $l);
	        } else
	          $tpl->assign('PREVNEXT', '');

	        if ($rs->EOF)
	          	$tpl->assign('row', "<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");

			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
	        while (!$rs->EOF) {
	            $tpl->AssignDynamic('row', array(
					'VNO'	   => $no++,
					'VTDKNAME' => $rs->fields['tdkname'],
					'VTDKCODE' => $rs->fields['tdkcode'],
					'VPTIID'   => $rs->fields['ptiid'],
	            ));

	            $tpl->parseConcatDynamic('row');
	            $rs->MoveNext();
			}

	        $this->tpl = $tpl;
	    } /*}}}*/

	    function sub_do_admit (&$base) /*{{{*/
	    {
		//	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			$pid 	= (int) $this->get_var('pid');
	        $regpid = (int) $this->get_var('regpid');
	        $doctor_id = (int) $this->get_var('doctor_id');
			$tstamp = date('Y-m-d H:i:s', mktime(date('G'), date('i'), date('s'), date('m'), date('d'), date('Y')));
	        $now 	= date('Y-m-d H:i:s');
	        $create	= $_SESSION['userdata']->pid;

			$rec_regpatient['pid'] 			 		= $pid;
			$rec_regpatient['doctor_id']			= $doctor_id;
			$rec_regpatient['is_inpatient']  		= 'f';
			$rec_regpatient['is_icu'] 		 		= 'f';
			$rec_regpatient['is_discharged'] 		= 'f';
			$rec_regpatient['is_in_dept'] 	 		= 'f';
			$rec_regpatient['reg_date'] 	 		= $tstamp;
			$rec_regpatient['create_time'] 	 		= $rec_regpatient['modify_time']	= $now;
			$rec_regpatient['create_id'] 	 		= $rec_regpatient['modify_id'] 		= $create;
			$rec_regpatient['is_perjanjian'] 		= 'f';

			if($pid == 0)
			{

				$rec_regpatient['nama_bebas'] 	 		= $this->get_var('nama_bebas');
				$rec_regpatient['alamat_bebas']  		= $this->get_var('alamat_bebas');
		     	$rec_regpatient['ifirm_id']				= $this->get_var('ifirm_id',null);		
		#$rec_regpatient['lahir_bebas']   		= $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
				#$rec_regpatient['lahir_bebas'] 	 		= ($rec_regpatient['lahir_bebas'] == '--') ? '' : $rec_regpatient['lahir_bebas'];
				$rec_regpatient['lahir_bebas']			= "'".$this->get_var('lahir_bebas')."'";
				$rec_regpatient['sex_bebas'] 	 		= $this->get_var('sex_bebas');
				$rec_regpatient['contact_person_bebas']	= $this->get_var('contact_person');
				$rec_regpatient['mobile_nr_bebas'] 	 	= $this->get_var('mobile_nr_bebas');
				$rec_regpatient['ph_nr_bebas']			= $this->get_var('ph_code_bebas').$this->get_var('ph_nr_bebas');
			}

			$ref_dr 	= $base->getLang('Inisiatif Sendiri');
			$ref_name 	= "";
			$ref_addr 	= "";
			$rdid 		= "null";
			$ref_int_dr = "";
			$rec_regpatient['referrer_name'] 		= $ref_name;
	        $rec_regpatient['referrer_address'] 	= $ref_addr;
	        $rec_regpatient['referrer_dr'] 			= $ref_dr;
	        $rec_regpatient['referrer_internal_dr']	= $ref_int_dr;
			$rec_regpatient['rdid'] 				= $rdid;

			$rec_regpatient['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'optik'");

			$ok = false;
			$base->db->BeginTrans();


			//$this->myprint_r($rec_regpatient);

			//insert regpatient
			$sql = "SELECT * FROM regpatient WHERE 1 = 2";
			$res =& $base->dbQuery($sql);
			$sql = $base->db->GetInsertSQL($res, $rec_regpatient);
			$ok = $base->dbQuery($sql);

			if ($ok)
				$newregpid = $base->dbGetOne("SELECT CURRVAL('regpatient_regpid_seq')");

			$rec_optik['regpid'] 		= $newregpid;
			$rec_optik['tgl_tindakan']	= $tstamp;
			$rec_optik['doctor_id']		= $doctor_id;
			$rec_optik['create_time'] 	= $rec_optik['modify_time']	= $skr;
			$rec_optik['create_id']		= $rec_optik['modify_id'] 	= $create;
			$rec_optik['is_tub'] 		= 'n';

			//insert tindakan
			$ptiid = $this->P['ptiid'];
			if (!empty($ptiid)) {
				foreach ($ptiid as $k => $v) {
					$pttid = $base->dbGetOne("SELECT pttid
											FROM poly_tdk_tarif
											WHERE ptiid = ".@intval($v)." AND hcid = 0 AND ttid = 1 AND fgid = 1
												AND periode_start <= NOW() AND is_active = 't' AND tarif_tdk > 0
											ORDER BY periode_start DESC
											LIMIT 1");

					if ($pttid == NULL) {
						$namatdk =  $base->dbGetOne("SELECT a.tdkname FROM poly_tdk_list a WHERE a.ptiid = ".@intval($v));
						$base->db->RollbackTrans();
						die("<script language=\"\">alert('Belum Ada Tarif untuk tindakan ".$namatdk."');window.location.replace(\"?mod=patient_admit_optik&pid=$pid&".MYSID."\");<//script>");
					} else {
						$rec_optik['ptiid']		= @intval($v);
						$rec_optik['pttid']  	= $pttid;
						$rec_optik['jumlah']	= $this->P['jumlah'][$k];
						$rec_optik['did'] 		= $rec_regpatient['current_dept_nr'];

						$sqlx = 'SELECT * FROM patient_tindakan WHERE 1 = 2';
						$resx =& $base->dbQuery($sqlx);
						$sqlx = $base->db->GetInsertSQL($resx, $rec_optik);

						if ($ok)
							$ok = $base->dbQuery($sqlx);
					}
				}
			}

			if ($base->db->debug) {
				$base->db->RollbackTrans();
	            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
				die('DEBUG SYSTEM');
			}

			if ($ok) {
				$base->db->CommitTrans();
				if($pid == 0)
				{

				die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid=0&regpid=".$newregpid."&".MYSID."');</script>");
				}
				else
				{
				die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");		
					
				}
			} else {
				$base->db->RollbackTrans();
				$this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' . $base->db->errormsg();
	        }
	    } /*}}}*/
	}
?>
