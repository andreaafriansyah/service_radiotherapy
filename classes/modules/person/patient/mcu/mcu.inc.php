<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// $Id: mcu.inc.php,v 1.1 2004/09/23 16:17:42 firman Exp $

/**
 * Note: to cleanup code please remove comments with '#' and/or
 * inside fold marker '# {{{' '# }}}' only . Don't remove any
 * comments without using '#' delimiter.
 */

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Class for handling MCU patient administration.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @since 2004/09/24 13:36:22
 */
class mcu extends patient
{
    // {{{ Properties

    /**
     * An instance of teratemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = "Patient";

    /**
     * Error message.
     *
     * @param string
     * @access protected
     */
    var $page_msg = "";

    /**
     * mmid simple aliases name.
     *
     * @var array
     * @access private
     */
		 
		 var $_mmidAliases = array(
			0	=> 't_spesialis_kebidanan',            		// OBGYN -- iwenk;
			1	=> 't_pemeriksaan_fisik_oleh_dokter_mcu', // MEDICAL OFFICER CHECK & REVIEW
			2	=> 't_biaya_registrasi_administrasi_mcu', // REG OPD ADMINISTRATION FEES
			3	=> 't_spesialis_kulit_dan_kelamin',       // Spesialis Kulit dan Kelamin
			4	=> 't_spesialis_penyakit_dalam',          // Spesialis Penyakit Dalam
			5	=> 't_spesialis_bedah',            				// Spesialis Bedah
			6	=> 't_spesialis_jantung',            			// Spesialis Jantung
			7	=> 't_spesialis_gigi',            				// Spesialis Gigi
			8	=> 't_laboratorium',            					// LAB
			9	=> 't_radiologi',            							// RAD
			10	=> 't_treadmill',            						// 
			11	=> 't_ekg',            									// 
			12	=> 't_eeg',            									// 
			13	=> 't_endoscopy_gastroduodenoskopi',    // Endoscopy
			14	=> 't_endoscopy_rektosigmoidoskopi',    // Endoscopy
			15	=> 't_spesialis_paru',            			// Spesialis Paru
			16	=> 't_spesialis_mata',            			// Spesialis Mata
			17	=> 't_spesialis_tht',            				// Spesialis THT
			18	=> 't_spesialis_syaraf',            		// Spesialis Syaraf
			19	=> 't_status_bedah_pria',           		// 
			20	=> 't_status_bedah_wanita',         		// 
			21	=> 't_makan_pagi',            					// 
			22	=> 't_makan_siang',            					// 
			23	=> 't_makan_malam',            					// 
			24	=> 't_audiiometri',            					// 
			25	=> 't_sampling',            						// 
			26	=> 't_usg_abdomen',            					// 
			27	=> 't_ultrasonografi_abdomen',          // 
			28	=> 't_gambaran_darah_tepi',            	// 
			30	=> 't_pemeriksaan_oleh_dokter_umum',    // 
			31	=> 't_pap_smear',    // 
			32	=> 't_echo',    // 
			33	=> 't_breast',            					//
			34	=> 't_carotis',            					// 
			35	=> 't_obst',            					// 
			36	=> 't_uroflowmetri',            					// 
			37	=> 't_spesialis_urologi',            					//
		);
		 
    /**
     * Module id has a relation with doctor.
     * Mdoul paket MCU yang membutuhkan dokter 
     * @var array
     * @access public
     * @see $_mmidAliases
     */
		 
		 var $_mmidDoctor = array(
    	0	=> 't_spesialis_kebidanan',            		// OBGYN -- iwenk;
			1	=> 't_pemeriksaan_fisik_oleh_dokter_mcu', // MEDICAL OFFICER CHECK & REVIEW
			2	=> 't_biaya_registrasi_administrasi_mcu', // REG OPD ADMINISTRATION FEES
			3	=> 't_spesialis_kulit_dan_kelamin',       // Spesialis Kulit dan Kelamin
			4	=> 't_spesialis_penyakit_dalam',          // Spesialis Penyakit Dalam
			5	=> 't_spesialis_bedah',            				// Spesialis Bedah
			6	=> 't_spesialis_jantung',            			// Spesialis Jantung
			7	=> 't_spesialis_gigi',            				// Spesialis Gigi
			8	=> 't_laboratorium',            					// LAB
			9	=> 't_radiologi',            							// RAD
			10	=> 't_treadmill',            						// 
			11	=> 't_ekg',            									// 
			12	=> 't_eeg',            									// 
			13	=> 't_endoscopy_gastroduodenoskopi',    // Endoscopy
			14	=> 't_endoscopy_rektosigmoidoskopi',    // Endoscopy
			15	=> 't_spesialis_paru',            			// Spesialis Paru
			16	=> 't_spesialis_mata',            			// Spesialis Mata
			17	=> 't_spesialis_tht',            				// Spesialis THT
			18	=> 't_spesialis_syaraf',            		// Spesialis Syaraf
			19	=> 't_status_bedah_pria',           		// 
			20	=> 't_status_bedah_wanita',         		// 
			21	=> 't_makan_pagi',            					// 
			22	=> 't_makan_siang',            					// 
			23	=> 't_makan_malam',            					// 
			24	=> 't_audiiometri',            					// 
			25	=> 't_sampling',            						// 
			26	=> 't_usg_abdomen',            					// 
			27	=> 't_ultrasonografi_abdomen',          // 
			28	=> 't_gambaran_darah_tepi',            	// 
			30	=> 't_pemeriksaan_oleh_dokter_umum',    // 
			31	=> 't_pap_smear',    // 
			32	=> 't_echo',    // 
			33	=> 't_breast',    // 
			34	=> 't_carotis',    // 
			35	=> 't_obst',    //
			36	=> 't_uroflowmetri',            					// 
			37	=> 't_spesialis_urologi',            					//
    );
		 
    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of mainpage object.
     * @param string $submenu Submenu name.
     *
     * @access public
     * @since 2004/09/23 09:59:33
     * @see Modules::Modules()
     */
    function mcu(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('patient_mcu: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("patient_mcu: undefined method $func");
        }
    }

    // }}}
    // {{{ sub_view_flow()

    /**
     * Display opening page of module.
     *
     * @param object $base An instance of Base object
     *
     * @access public
     */
    function sub_view_flow(&$base)
    {
        $tpl =& $base->_get_tpl('patient_flow.html');
        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     * @since 2004/09/23 10:05:58
     * @see Modules::get_var()
     * @see pharmacy_report::sub_stock_report()
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_admit_mcu($base);
        }
    }

    // }}}
    // {{{ sub_admit_mcu()

    /**
     * Display mcu patient administration.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_admit_mcu(&$base)
    {
            $set_mode = $base->dbgetone("select data from configs_rs where confname ='pendaftaran_dan_tpa'");

            if($set_mode == 't'){
                $tpl =& $base->_get_tpl('patient_form_admit_mcu.html');
            }else{
                $tpl =& $base->_get_tpl('patient_form_admit_mcu_ori.html');
            }
			$tpl->defineDynamicBlock('mcu_row_mod');
			//if($this->S['userdata']->pid == 1) $base->db->debug = true;
			#print_r($this->P);
			// Attempt to get HTTP GET/POST variables.		
			$upid = $this->get_var('pid', 0);	

			// cek blackist
    		if($this->_is_blackist($base, $upid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$upid.'\');</script>');

			$regpid = $this->get_var('regpid');
			$h = $this->get_var('h', date('H'));
			$d = $this->get_var('d', date('d'));
			$m = $this->get_var('m', date('m'));
			$y = $this->get_var('y', date('Y'));
			$mpid = (int) $this->get_var('mpid', 0);
			$pasien_tipe = $this->get_var('pasien_tipe', 'umum');

			$sex = $base->dbGetOne("SELECT sex FROM person WHERE pid = ".$upid);
                        ///
			$gender  = $this->get_var('sex_bebas', $sex);
			$gender1  = $this->get_var('sex_bbs', $sex);
			$check_m = ($gender=='m')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			$check_m1 = ($gender1=='m')?'checked':'';
			$check_f1 = ($gender1=='f')?'checked':'';


			$pid_dokter_dummy = $base->dbGetone("SELECT data FROM configs_rs WHERE confname='pid_dokter_dummy'");

			//$gender  = ($gender=='')?'m':$gender;
			$vjkn = "<input type=\"radio\" name=\"sex_bebas\" id=\"sex_bebas\" value=\"m\" ".$check_m1." onClick=\"frm.sex_bbs.value='m';\">".$base->getLang('Laki-laki')." &nbsp;&nbsp;
					<input type=\"hidden\" name=\"sex_bbs\" id=\"sex_bbs\" value=".$gender.">";
			$vjkn .= "<br><input type=\"radio\" name=\"sex_bebas\" id=\"sex_bebas\" value=\"f\" ".$check_f1." onClick=\"frm.sex_bbs.value='f';\">".$base->getLang('Perempuan')."	";
			///
			
			$scripts = '';
			
			$tpl->assign('ERR_MSG','');
			if ($this->page_msg != '') 
			{
				$tpl->assign('ERR_MSG', $this->page_msg);
			}
			
			// Admit menus.
			$tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');
			
			// Medis menus.
			if($upid==0)
			{	
				$tpl->assign('MED_MENU','');	}
			else
			{
				$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
			}	


			// Set for checked of rujukan checkbox.
			if($this->get_var('rujukan') == 1)
			// Internal doctor refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => 'CHECKED',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => ''
					));
			}
			elseif ($this->get_var('rujukan') == 2)
			// External refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => 'CHECKED',
							'VRUJUK_SENDIRI'    => ''
					));
			}
            elseif ($this->get_var('rujukan') == 3)
			// Self refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => 'CHECKED'
					));
			}
			else
			// null refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => ''
					));
			}

			$sql = "SELECT * FROM person WHERE pid='$upid'";
			$rs = $base->dbquery($sql);
			$dp = new DateParse();
			$this->_fill_static_patient_admit($base, $tpl);
			$this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);

			$tgls = "<select name=\"d\">\n" .
							dateparse::get_combo_option_date($d) .
							"</select>\r\n";

			$tgls .= "<select name=\"m\">\n" .
							 dateparse::get_combo_option_month($m) .
							 "</select>\r\n";

			$tgls .= "<select name=\"y\">\n" .
							 dateparse::get_combo_option_year($y, date('Y'), date('Y') + 1) .
							"</select>\r\n";

			$did = $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
        	
			# DEFAULT ID DEPARTEMEN DOKTER KOORDINATOR MCU
			$conf_did_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='dokter_koordinator_mcu'");
		
			# DEFAULT DOKTER KOORDINATOR MCU
			$conf_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='koor_dok_mcu'");
				
			$sql_doc = "SELECT person.name_real, person.pid 
						FROM person
							INNER JOIN (emp INNER JOIN doctor_dept ON doctor_dept.empid = emp.empid) 
								ON  emp.pid = person.pid
						WHERE  doctor_dept.did= $conf_did_koor_dok AND person.pid<0 AND person.is_doctor=TRUE
						ORDER BY UPPER(person.name_real)";
				   //echo $sql_doc;
			//if($_SESSION['userdata']->pid==1)echo"<pre>$sql_doc</pre>";
			$rs = $base->dbquery($sql_doc);
			$menu_doc = $rs->getMenu2('doctor_id', $rs->fields['regdoctor_id'], true, false, false, 'class="textbox"');
			
			$rs = $base->dbquery($sql_doc);
			$koor_doc = $rs->getMenu2('koor_dok', $this->get_var('koor_dok', $pid_dokter_dummy), true, false, 0, 'class="textbox"');
	
			$sql = 'SELECT a.nama, a.pid FROM list_dokter a';
			$rs = $base->dbquery($sql);
			$dlist = $rs->getMenu2('rujuk_id', $this->get_var('rujuk_id', ''), true, false, 0, 'class="textbox"');
	
			$tpl->assign(array(
					'DISABLE_DOCTOR' => ($str_doc !='') ? 'true' : 'false',
					'H'              => date('H'),
					'D'              => date('d'),
					'M'              => date('m'),
					'Y'              => date('Y'),
					'CEK_DOK'        => $str_doc,
					'DOC_CADANGAN'   => $dok_backup,
					'VDOKTER'        => $menu_doc,
					'DLIST'          => $dlist,
					'DOCTOR_ID'      => $doctor_id,
					'VTGLREG'        => $tgls,
					'NOURUT'         => $nourut,
					'VANTRI'         => $jml_antri,
					'MCU_KOOR_DOC'   => $koor_doc,
					'Keinginan Sendiri'=>$base->getLang('Inisiatif Sendiri'),
					'Dalam_Brawijaya'=>$base->getLang('dalam rs'),
					'Luar Brawijaya'=>$base->getLang('Luar Rs'),
					'Paket MCU'=>$base->getLang('Paket MCU'),
'VMOBILE_NR'	=>$this->get_var('mobile_nr_bebas'),
					'VPH_CODE'	=>$this->get_var('ph_code_bebas'),
					'VPH_NR'	=>$this->get_var('ph_nr_bebas'),
					// B : coding icep 15-3-12
     'VDISPH_NR'   => ($pid==0)?'':'none',
     'VMOBILE_NR'  => $this->get_var('mobile_nr'),
     'VPH_CODE'    => $this->get_var('ph_code'),
     'VPH_NR'      => $this->get_var('ph_nr'),
		 
     'VKELURAHAN'      => $this->get_var('kelurahan'),
     'VKECAMATAN'      => $this->get_var('kecamatan'),
     'VKABUPATEN'      => $this->get_var('kabupaten'),
     'VPROVINSI'       => $this->get_var('province',strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"))),
     'VADDR_ZIP'       => $this->get_var('addr_zip'),
		 
     'conf_lab'		=> $auto_confirm_lab,
	'VKAB'         => $this->get_var('kabupaten'),//add icep
     'VDISPKOTA'    => ($upid==0)?'':'none',//add icep
     // E : coding icep 15-3-12
					'VJKN'		=>$vjkn
      		));
	  	
		/*
		echo '<pre>';
		print_r($this->P);
		echo '</pre><hr>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre><hr>';
		*/

		//echo $this->get_var('pasien_tipe');

			$sql = "SELECT paket_name, mpid FROM mcu_paket WHERE is_active='t' AND DATE(NOW()) BETWEEN period_from AND period_to ORDER BY paket_name";
			$rs = $base->dbquery($sql);
	       $tpl->assign('PAKETLIST', $rs->getMenu2('mpid', $mpid, true, false, 0, 'class="textbox" onChange="refresh_by_mpid();"'));		
			if($mpid!='') 
			{
				if($pasien_tipe=='umum') $myfgid = 1;
				else {
					$sql_fgid = "select fgid from insurance_firm where ifirm_id=".$this->get_var('ifirm_id',0);					
					$myfgid = $base->dbGetOne($sql_fgid);					
					if(!$myfgid) $myfgid = 1;
				}				
				
				$sql = "SELECT b.tarif 
						FROM mcu_paket a, mcu_paket_tarif b 
						WHERE a.mpid=b.mpid and b.fgid=".$myfgid." and a.mpid=".$mpid;				
				$paket_tarif = $base->dbGetOne($sql);
				$tpl->assign(array(
					'PAKETTARIFRP' => $this->format_money($base,$paket_tarif),
					'PAKETTARIF' => $paket_tarif
				));
			} 
			else 
			{
				$tpl->assign(array(
					'PAKETTARIFRP' => 0,
					'PAKETTARIF' => 0
				));
			}
		
			if (!empty($mpid)) 
			{						
				$sql = "SELECT a.*, b.module_name, b.did, b.is_need_doctor 
								FROM mcu_paket_d a, mcu_module b
								WHERE a.mpid=$mpid and a.mmid=b.mmid
								ORDER BY b.urutan";
				$rs = $base->dbQuery($sql);
					
				if ($rs->EOF) 
				{
					$tpl->assign('mcu_row_mod', '');
					$tpl->assign('SCRIPTS', '');
				} 
				else 
				{
					while(!$rs->EOF) 
					{
						$doclist = "";
						if($rs->fields['is_need_doctor']=='t')  // tampilkan Combo Dokter jika butuh dokter
						{
							$sql_did = ($rs->fields['did'] > 0 && $rs->fields['did'] == 15 || $rs->fields['did'] == 16) ? " and c.did = ".$rs->fields['did'] : '' ;
							$sql_doclist = "SELECT a.name_real, a.pid 
											FROM person a, emp b, doctor_dept c 
											WHERE a.pid=b.pid and b.empid=c.empid  
													".$sql_did."
													and b.is_discharged='f' and a.is_dead='f' and a.is_doctor='t'
													and a.is_del='f'
											GROUP BY a.name_real, a.pid 
											ORDER BY lower(a.name_real)";
							$rs_doclist = $base->dbQuery($sql_doclist);
							$rs_doclist_rad = $base->dbQuery($sql_doclist);
							$doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']', $pid_dokter_dummy, true, false, 0, 'id="doctor_id" style="width:150"');
							$new_doclist = $rs_doclist_rad->getMenu2('doctor_rad[]['.$rs->fields['mmid'].']', $pid_dokter_dummy, true, false, 0, 'id="doctor_rad" style="width:150"');
						}
						
						$tdcekcancelnone = '';
						if($rs->fields['mmid']<0) $tdcekcancelnone = 'none';

						if($rs->fields['module_name']=='Radiologi')
						{
							$new_doclist = $new_doclist;
							$doclist = '';
						}
						else
						{
							$new_doclist ='';
						}

						$order_fisio = '';						
						if($rs->fields['did'] == 23)
							$order_fisio = '<span>
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_fisioterapi" value="Fisioterapi">'.$base->getLang('Fisioterapi').'						
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_okupasi_terapi" value="Okupasi Terapi">'.$base->getLang('Okupasi Terapi').'
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_terapi_wicara" value="Terapi Wicara">'.$base->getLang('Terapi Wicara').'
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_ortotik_prostetik" value="Ortotik Prostetik">'.$base->getLang('Ortotik').'
											</span>';

						
						$tpl->assignDynamic('mcu_row_mod', array(
							'MCU_MODULE_NAME' => $rs->fields['module_name'].$order_fisio,
							'MCU_MODULE_DOC' => $doclist,
							'Tidak dilakukan' => $base->getLang('Tidak dilakukan'),
							'mmid' => $rs->fields['mmid'],
							'tdcekcancelnone' => $tdcekcancelnone,
							'arrid' => '',
							'id' => 'null',
						));
						
						$tpl->parseConcatDynamic('mcu_row_mod');
											
						if($rs->fields['mmid']<0) 
						{
							switch($rs->fields['mmid'])
							{
								case -1 : # Laboratorium									
											$sqd = "SELECT b.lpid as idd, b.lpname as namina
													FROM mcu_paket_list a, laboratory_param b 
													WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];
											break;
								case -2 : # Radiologi
											$sqd = "SELECT b.rsid as idd, b.jenis_periksa as namina
													FROM mcu_paket_list a, radiologi_setup b 
													WHERE a.rsid = b.rsid AND a.mpdid = " . $rs->fields['mpdid'];
											break;
								case -3 : #Patologi Anatomi
											$sqd = "SELECT b.lpid as idd, b.lpname as namina
                                                                                                        FROM mcu_paket_list a, laboratory_param b
                                                                                                        WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];
                                                                                        break;
								default : # kosong
											$sqd = "";
											break;
							}					
							
							$rd = $base->dbQuery($sqd);
							if(!$rd->EOF) while (!$rd->EOF) {
								$tpl->assignDynamic('mcu_row_mod', array(
									'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['namina'].'</span>',
									'MCU_MODULE_DOC' => $new_doclist,
									'Tidak dilakukan' => $base->getLang('Tidak dilakukan'),
									'mmid' => $rs->fields['mmid'],
									'tdcekcancelnone' => '',
									'arrid'	=> '['.$rd->fields['idd'].']',
									'id' => $rd->fields['idd'],
								));
								
								$tpl->parseConcatDynamic('mcu_row_mod');
								$rd->moveNext();
							}
						}
											
						$rs->moveNext();
					}
				}
			
			
			/*
            while ($row = $rs->fetchRow()) 
            {
                $paket_tests[$row['mmid']][] = $row;
            }
            $i=false;
            foreach ($paket_tests as $mmid => $tests) 
            {
                if (!isset($this->_mmidDoctor[$mmid])) continue;
                $i=true;

                $did = $base->dbGetOne("SELECT did FROM mcu_module WHERE mmid='{$mmid}'");
                #$scripts .= "if (!checkBlank(frm.doctor_id_" . $this->_mmidAliases[$mmid] . ")) return false;\n";
								$scripts .= "if(MWJ_findObj('is_cancel[".$mmid."]').checked) { if(!checkBlank(MWJ_findObj('persentase_pengurang[".$mmid."]'))) return false; } else { if (!checkBlank(frm.doctor_id_" . $this->_mmidAliases[$mmid] . ")) return false; }\n";
                
                $sql_doc = "SELECT DISTINCT a.nama, a.pid FROM list_dokter a, doctor_dept b 
                            WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f'";
                if (!empty($did))$sql_doc .=" AND b.did='{$did}'";
								$sql_doc = "SELECT * FROM ($sql_doc) x ORDER BY UPPER(x.nama)";
		
                $sql = "SELECT module_name FROM mcu_module WHERE mmid=$mmid";
                $module_name = $base->dbgetOne($sql);
                $rs =& $base->dbQuery($sql_doc);
								
								# DEFAULT Dokter Pemeriksaan Fisik oleh Dokter MCU
								$conf_dok_fisik = "";
								if($mmid==1) $conf_dok_fisik = $conf_koor_dok;

                $elm_name = 'doctor_id_'.$this->_mmidAliases[$mmid];
                $doclist = $rs->getMenu2($elm_name,$this->get_var($elm_name, $conf_dok_fisik),true, false, 0, 'class="textbox"');
								
								$tdcekcancelnone = '';
								if($mmid==8) $tdcekcancelnone = 'none';
								if($mmid == 0 || $mmid==9 || $mmid==13 || $mmid==14 || $mmid==21 || $mmid==22 || $mmid==23 || $mmid==25 || $mmid==27) {
									if($mmid <> 0) $doclist = '';									
									if($mmid == 0 || $mmid==9) $tdcekcancelnone = 'none';
								}

                $tpl->assignDynamic('mcu_row_mod', array(
                    'MCU_MODULE_NAME' => $module_name,
                    'MCU_MODULE_DOC'  => $doclist,
					'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
					'mmid'						=> $mmid,
					'tdcekcancelnone'	=> $tdcekcancelnone,
					'arrid'						=> '',
					'id'							=> 'null',
                ));
                $tpl->parseConcatDynamic('mcu_row_mod');
								
								if($mmid == 0 || $mmid == 8 || $mmid == 9) {
									$tdcekcancelnone = '';
									if($mmid==0) {
										$sqd = "SELECT c.ptiid, c.tdkname
														FROM mcu_paket_list a, poly_tdk_list c 
														WHERE a.pttid = c.ptiid AND a.mpdid = " . $tests[0]['mpdid'];
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['tdkname'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['ptiid']) ? '['.$rd->fields['ptiid'].']' : 'null',
													'id'							=> ($rd->fields['ptiid']) ? $rd->fields['ptiid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} elseif($mmid==8) { # LAB
										$sqd = "SELECT b.lpid, b.lpname
														FROM mcu_paket_list a, laboratory_param b 
														WHERE a.lpid = b.lpid AND a.mpdid = " . $tests[0]['mpdid'];																		
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['lpname'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['lpid']) ? '['.$rd->fields['lpid'].']' : 'null',
													'id'							=> ($rd->fields['lpid']) ? $rd->fields['lpid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} elseif($mmid==9) { # RAD
										$sqd = "SELECT b.rsid, b.jenis_periksa
														FROM mcu_paket_list a, radiologi_setup b 
														WHERE a.rsid = b.rsid AND a.mpdid = " . $tests[0]['mpdid'];																		
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['jenis_periksa'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['rsid']) ? '['.$rd->fields['rsid'].']' : 'null',
													'id'							=> ($rd->fields['rsid']) ? $rd->fields['rsid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} else {
										
									}
								}
            }
            if(!$i)$tpl->Assign('mcu_row_mod','');
            $tpl->assign('SCRIPTS', $scripts);
			*/
			} 
			else 
			{
					$tpl->assign('mcu_row_mod', '');
					$tpl->assign('SCRIPTS', '');
			}
				
			$this->tpl =& $tpl;
    }

    function sub_admit_mcu_17mov2020(&$base)
    {
			$tpl =& $base->_get_tpl('patient_form_admit_mcu.html');
			$tpl->defineDynamicBlock('mcu_row_mod');
			//$base->db->debug = true;
			#print_r($this->P);
			// Attempt to get HTTP GET/POST variables.		
			$upid = $this->get_var('pid', 0);	

			// cek blackist
    		if($this->_is_blackist($base, $upid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$upid.'\');</script>');

			$regpid = $this->get_var('regpid');
			$h = $this->get_var('h', date('H'));
			$d = $this->get_var('d', date('d'));
			$m = $this->get_var('m', date('m'));
			$y = $this->get_var('y', date('Y'));
			$mpid = (int) $this->get_var('mpid', 0);
			$pasien_tipe = $this->get_var('pasien_tipe', 'umum');

			$sex = $base->dbGetOne("SELECT sex FROM person WHERE pid = ".$upid);
                        ///
			$gender  = $this->get_var('sex_bebas', $sex);
			$gender1  = $this->get_var('sex_bbs', $sex);
			$check_m = ($gender=='m')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			$check_m1 = ($gender1=='m')?'checked':'';
			$check_f1 = ($gender1=='f')?'checked':'';


			$pid_dokter_dummy = $base->dbGetone("SELECT data FROM configs_rs WHERE confname='pid_dokter_dummy'");

			//$gender  = ($gender=='')?'m':$gender;
			$vjkn = "<input type=\"radio\" name=\"sex_bebas\" id=\"sex_bebas\" value=\"m\" ".$check_m1." onClick=\"frm.sex_bbs.value='m';\">".$base->getLang('Laki-laki')." &nbsp;&nbsp;
					<input type=\"hidden\" name=\"sex_bbs\" id=\"sex_bbs\" value=".$gender.">";
			$vjkn .= "<br><input type=\"radio\" name=\"sex_bebas\" id=\"sex_bebas\" value=\"f\" ".$check_f1." onClick=\"frm.sex_bbs.value='f';\">".$base->getLang('Perempuan')."	";
			///
			
			$scripts = '';
			
			$tpl->assign('ERR_MSG','');
			if ($this->page_msg != '') 
			{
				$tpl->assign('ERR_MSG', $this->page_msg);
			}
			
			// Admit menus.
			$tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');
			
			// Medis menus.
			if($upid==0)
			{	
				$tpl->assign('MED_MENU','');	}
			else
			{
				$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
			}	


			// Set for checked of rujukan checkbox.
			if($this->get_var('rujukan') == 1)
			// Internal doctor refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => 'CHECKED',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => ''
					));
			}
			elseif ($this->get_var('rujukan') == 2)
			// External refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => 'CHECKED',
							'VRUJUK_SENDIRI'    => ''
					));
			}
            elseif ($this->get_var('rujukan') == 3)
			// Self refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => 'CHECKED'
					));
			}
			else
			// null refferrer.
			{
					$tpl->assign(array(
							'VRUJUK_DALAM'      => '',
							'VRUJUK_LUAR'       => '',
							'VRUJUK_SENDIRI'    => ''
					));
			}

			$sql = "SELECT * FROM person WHERE pid='$upid'";
			$rs = $base->dbquery($sql);
			$dp = new DateParse();
			$this->_fill_static_patient_admit($base, $tpl);
			$this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);

			$tgls = "<select name=\"d\">\n" .
							dateparse::get_combo_option_date($d) .
							"</select>\r\n";

			$tgls .= "<select name=\"m\">\n" .
							 dateparse::get_combo_option_month($m) .
							 "</select>\r\n";

			$tgls .= "<select name=\"y\">\n" .
							 dateparse::get_combo_option_year($y, date('Y'), date('Y') + 1) .
							"</select>\r\n";

			$did = $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
        	
			# DEFAULT ID DEPARTEMEN DOKTER KOORDINATOR MCU
			$conf_did_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='dokter_koordinator_mcu'");
		
			# DEFAULT DOKTER KOORDINATOR MCU
			$conf_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='koor_dok_mcu'");
				
			$sql_doc = "SELECT person.name_real, person.pid 
						FROM person
							INNER JOIN (emp INNER JOIN doctor_dept ON doctor_dept.empid = emp.empid) 
								ON  emp.pid = person.pid
						WHERE  doctor_dept.did= $conf_did_koor_dok AND person.pid<0 AND person.is_doctor=TRUE
						ORDER BY UPPER(person.name_real)";
				   //echo $sql_doc;
			//if($_SESSION['userdata']->pid==1)echo"<pre>$sql_doc</pre>";
			$rs = $base->dbquery($sql_doc);
			$menu_doc = $rs->getMenu2('doctor_id', $rs->fields['regdoctor_id'], true, false, false, 'class="textbox"');
			
			$rs = $base->dbquery($sql_doc);
			$koor_doc = $rs->getMenu2('koor_dok', $this->get_var('koor_dok', $pid_dokter_dummy), true, false, 0, 'class="textbox"');
	
			$sql = 'SELECT a.nama, a.pid FROM list_dokter a';
			$rs = $base->dbquery($sql);
			$dlist = $rs->getMenu2('rujuk_id', $this->get_var('rujuk_id', ''), true, false, 0, 'class="textbox"');
	
			$tpl->assign(array(
					'DISABLE_DOCTOR' => ($str_doc !='') ? 'true' : 'false',
					'H'              => date('H'),
					'D'              => date('d'),
					'M'              => date('m'),
					'Y'              => date('Y'),
					'CEK_DOK'        => $str_doc,
					'DOC_CADANGAN'   => $dok_backup,
					'VDOKTER'        => $menu_doc,
					'DLIST'          => $dlist,
					'DOCTOR_ID'      => $doctor_id,
					'VTGLREG'        => $tgls,
					'NOURUT'         => $nourut,
					'VANTRI'         => $jml_antri,
					'MCU_KOOR_DOC'   => $koor_doc,
					'Keinginan Sendiri'=>$base->getLang('Inisiatif Sendiri'),
					'Dalam_Brawijaya'=>$base->getLang('dalam rs'),
					'Luar Brawijaya'=>$base->getLang('Luar Rs'),
					'Paket MCU'=>$base->getLang('Paket MCU'),
'VMOBILE_NR'	=>$this->get_var('mobile_nr_bebas'),
					'VPH_CODE'	=>$this->get_var('ph_code_bebas'),
					'VPH_NR'	=>$this->get_var('ph_nr_bebas'),
					'VJKN'		=>$vjkn
      		));
	  	
		/*
		echo '<pre>';
		print_r($this->P);
		echo '</pre><hr>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre><hr>';
		*/

		//echo $this->get_var('pasien_tipe');

			$sql = "SELECT paket_name, mpid FROM mcu_paket WHERE is_active='t' AND DATE(NOW()) BETWEEN period_from AND period_to ORDER BY paket_name";
			$rs = $base->dbquery($sql);
	       $tpl->assign('PAKETLIST', $rs->getMenu2('mpid', $mpid, true, false, 0, 'class="textbox" onChange="refresh_by_mpid();"'));		
			if($mpid!='') 
			{
				if($pasien_tipe=='umum') $myfgid = 1;
				else {
					$sql_fgid = "select fgid from insurance_firm where ifirm_id=".$this->get_var('ifirm_id',0);					
					$myfgid = $base->dbGetOne($sql_fgid);					
					if(!$myfgid) $myfgid = 1;
				}				
				
				$sql = "SELECT b.tarif 
						FROM mcu_paket a, mcu_paket_tarif b 
						WHERE a.mpid=b.mpid and b.fgid=".$myfgid." and a.mpid=".$mpid;				
				$paket_tarif = $base->dbGetOne($sql);
				$tpl->assign('PAKETTARIF', $this->format_money($base,$paket_tarif));
			} 
			else 
				$tpl->assign('PAKETTARIF', '');
		
			if (!empty($mpid)) 
			{						
				$sql = "SELECT a.*, b.module_name, b.did, b.is_need_doctor 
								FROM mcu_paket_d a, mcu_module b
								WHERE a.mpid=$mpid and a.mmid=b.mmid
								ORDER BY b.urutan";
				$rs = $base->dbQuery($sql);
					
				if ($rs->EOF) 
				{
					$tpl->assign('mcu_mod_row', '');
					$tpl->assign('SCRIPTS', '');
				} 
				else 
				{
					while(!$rs->EOF) 
					{
						$doclist = "";
						if($rs->fields['is_need_doctor']=='t')  // tampilkan Combo Dokter jika butuh dokter
						{
							$sql_did = ($rs->fields['did'] > 0) ? " and c.did = ".$rs->fields['did'] : '' ;
							$sql_doclist = "SELECT a.name_real, a.pid 
											FROM person a, emp b, doctor_dept c 
											WHERE a.pid=b.pid and b.empid=c.empid  
													".$sql_did."
													and b.is_discharged='f' and a.is_dead='f' and a.is_doctor='t'
													and a.is_del='f'
											GROUP BY a.name_real, a.pid 
											ORDER BY lower(a.name_real)";
							$rs_doclist = $base->dbQuery($sql_doclist);
							$rs_doclist_rad = $base->dbQuery($sql_doclist);
							$doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']', $pid_dokter_dummy, true, false, 0, 'id="doctor_id" style="width:150"');
							$new_doclist = $rs_doclist_rad->getMenu2('doctor_rad[]['.$rs->fields['mmid'].']', $pid_dokter_dummy, true, false, 0, 'id="doctor_rad" style="width:150"');
						}
						
						$tdcekcancelnone = '';
						if($rs->fields['mmid']<0) $tdcekcancelnone = 'none';

						if($rs->fields['module_name']=='Radiologi')
						{
							$new_doclist = $new_doclist;
							$doclist = '';
						}
						else
						{
							$new_doclist ='';
						}

						$order_fisio = '';						
						if($rs->fields['did'] == 23)
							$order_fisio = '<span>
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_fisioterapi" value="Fisioterapi">'.$base->getLang('Fisioterapi').'						
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_okupasi_terapi" value="Okupasi Terapi">'.$base->getLang('Okupasi Terapi').'
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_terapi_wicara" value="Terapi Wicara">'.$base->getLang('Terapi Wicara').'
												<input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_ortotik_prostetik" value="Ortotik Prostetik">'.$base->getLang('Ortotik').'
											</span>';

						
						$tpl->assignDynamic('mcu_row_mod', array(
							'MCU_MODULE_NAME' => $rs->fields['module_name'].$order_fisio,
							'MCU_MODULE_DOC' => $doclist,
							'Tidak dilakukan' => $base->getLang('Tidak dilakukan'),
							'mmid' => $rs->fields['mmid'],
							'tdcekcancelnone' => $tdcekcancelnone,
							'arrid' => '',
							'id' => 'null',
						));
						
						$tpl->parseConcatDynamic('mcu_row_mod');
											
						if($rs->fields['mmid']<0) 
						{
							switch($rs->fields['mmid'])
							{
								case -1 : # Laboratorium									
											$sqd = "SELECT b.lpid as idd, b.lpname as namina
													FROM mcu_paket_list a, laboratory_param b 
													WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];
											break;
								case -2 : # Radiologi
											$sqd = "SELECT b.rsid as idd, b.jenis_periksa as namina
													FROM mcu_paket_list a, radiologi_setup b 
													WHERE a.rsid = b.rsid AND a.mpdid = " . $rs->fields['mpdid'];
											break;
								default : # kosong
											$sqd = "";
											break;
							}					
							
							$rd = $base->dbQuery($sqd);
							if(!$rd->EOF) while (!$rd->EOF) {
								$tpl->assignDynamic('mcu_row_mod', array(
									'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['namina'].'</span>',
									'MCU_MODULE_DOC' => $new_doclist,
									'Tidak dilakukan' => $base->getLang('Tidak dilakukan'),
									'mmid' => $rs->fields['mmid'],
									'tdcekcancelnone' => '',
									'arrid'	=> '['.$rd->fields['idd'].']',
									'id' => $rd->fields['idd'],
								));
								
								$tpl->parseConcatDynamic('mcu_row_mod');
								$rd->moveNext();
							}
						}
											
						$rs->moveNext();
					}
				}
			
			
			/*
            while ($row = $rs->fetchRow()) 
            {
                $paket_tests[$row['mmid']][] = $row;
            }
            $i=false;
            foreach ($paket_tests as $mmid => $tests) 
            {
                if (!isset($this->_mmidDoctor[$mmid])) continue;
                $i=true;

                $did = $base->dbGetOne("SELECT did FROM mcu_module WHERE mmid='{$mmid}'");
                #$scripts .= "if (!checkBlank(frm.doctor_id_" . $this->_mmidAliases[$mmid] . ")) return false;\n";
								$scripts .= "if(MWJ_findObj('is_cancel[".$mmid."]').checked) { if(!checkBlank(MWJ_findObj('persentase_pengurang[".$mmid."]'))) return false; } else { if (!checkBlank(frm.doctor_id_" . $this->_mmidAliases[$mmid] . ")) return false; }\n";
                
                $sql_doc = "SELECT DISTINCT a.nama, a.pid FROM list_dokter a, doctor_dept b 
                            WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f'";
                if (!empty($did))$sql_doc .=" AND b.did='{$did}'";
								$sql_doc = "SELECT * FROM ($sql_doc) x ORDER BY UPPER(x.nama)";
		
                $sql = "SELECT module_name FROM mcu_module WHERE mmid=$mmid";
                $module_name = $base->dbgetOne($sql);
                $rs =& $base->dbQuery($sql_doc);
								
								# DEFAULT Dokter Pemeriksaan Fisik oleh Dokter MCU
								$conf_dok_fisik = "";
								if($mmid==1) $conf_dok_fisik = $conf_koor_dok;

                $elm_name = 'doctor_id_'.$this->_mmidAliases[$mmid];
                $doclist = $rs->getMenu2($elm_name,$this->get_var($elm_name, $conf_dok_fisik),true, false, 0, 'class="textbox"');
								
								$tdcekcancelnone = '';
								if($mmid==8) $tdcekcancelnone = 'none';
								if($mmid == 0 || $mmid==9 || $mmid==13 || $mmid==14 || $mmid==21 || $mmid==22 || $mmid==23 || $mmid==25 || $mmid==27) {
									if($mmid <> 0) $doclist = '';									
									if($mmid == 0 || $mmid==9) $tdcekcancelnone = 'none';
								}

                $tpl->assignDynamic('mcu_row_mod', array(
                    'MCU_MODULE_NAME' => $module_name,
                    'MCU_MODULE_DOC'  => $doclist,
					'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
					'mmid'						=> $mmid,
					'tdcekcancelnone'	=> $tdcekcancelnone,
					'arrid'						=> '',
					'id'							=> 'null',
                ));
                $tpl->parseConcatDynamic('mcu_row_mod');
								
								if($mmid == 0 || $mmid == 8 || $mmid == 9) {
									$tdcekcancelnone = '';
									if($mmid==0) {
										$sqd = "SELECT c.ptiid, c.tdkname
														FROM mcu_paket_list a, poly_tdk_list c 
														WHERE a.pttid = c.ptiid AND a.mpdid = " . $tests[0]['mpdid'];
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['tdkname'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['ptiid']) ? '['.$rd->fields['ptiid'].']' : 'null',
													'id'							=> ($rd->fields['ptiid']) ? $rd->fields['ptiid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} elseif($mmid==8) { # LAB
										$sqd = "SELECT b.lpid, b.lpname
														FROM mcu_paket_list a, laboratory_param b 
														WHERE a.lpid = b.lpid AND a.mpdid = " . $tests[0]['mpdid'];																		
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['lpname'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['lpid']) ? '['.$rd->fields['lpid'].']' : 'null',
													'id'							=> ($rd->fields['lpid']) ? $rd->fields['lpid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} elseif($mmid==9) { # RAD
										$sqd = "SELECT b.rsid, b.jenis_periksa
														FROM mcu_paket_list a, radiologi_setup b 
														WHERE a.rsid = b.rsid AND a.mpdid = " . $tests[0]['mpdid'];																		
										$rd = $base->dbQuery($sqd);
										if(!$rd->EOF) while (!$rd->EOF) {
											$tpl->assignDynamic('mcu_row_mod', array(
													'MCU_MODULE_NAME' => '&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['jenis_periksa'].'</span>',
													'MCU_MODULE_DOC'  => '',
													'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
													'mmid'						=> $mmid,
													'tdcekcancelnone'	=> $tdcekcancelnone,
													'arrid'						=> ($rd->fields['rsid']) ? '['.$rd->fields['rsid'].']' : 'null',
													'id'							=> ($rd->fields['rsid']) ? $rd->fields['rsid'] : 'null',
											));
											
											$tpl->parseConcatDynamic('mcu_row_mod');
											$rd->moveNext();
										}
									} else {
										
									}
								}
            }
            if(!$i)$tpl->Assign('mcu_row_mod','');
            $tpl->assign('SCRIPTS', $scripts);
			*/
			} 
			else 
			{
					$tpl->assign('mcu_row_mod', '');
					$tpl->assign('SCRIPTS', '');
			}
				
			$this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_do_admit()

    /**
     * Handling submit mcu administration form.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
     function sub_do_admit(&$base)
    {
        //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $is_perj = $this->get_var('is_perj');
        $pid = (int) $this->get_var('pid');
        $regpid = (int) $this->get_var('regpid');
        $d = (int) $this->get_var('d', date('d'));
        $m = (int) $this->get_var('m', date('m'));
        $y = (int) $this->get_var('y', date('Y'));
        $mpid = (int) $this->get_var('mpid');
        $notes = $this->get_var('catatan', '');
        $rujukan = (int) $this->get_var('rujukan', 3);
        $tstamp = date('Y-m-d H:i:s', mktime(date('G'), date('i'), date('s'), $m, $d, $y));
        $now = date('Y-m-d H:i:s');
        $create = $_SESSION['userdata']->pid;
        $dokter = $this->get_var('doctor_id');
        $dokter_rad = $this->get_var('doctor_rad');
	$tpa_id = $this->get_var('tpa_id');
            $firm_tpa = $this->get_var('firm_tpa');
            $coorporate = $this->get_var('coorporate');

        $is_cancel = $this->get_var('is_cancel');
        $persentase_potongan = $this->get_var('persentase_pengurang');

	 $is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");

        switch ($rujukan) {
            case 1:
                $ref_dr = "Dalam R.S.";
                $ref_name = "";
                $ref_ind_per = "";
                $ref_addr = "";
                $rdid = NULL;
                $ref_int_dr = $this->get_var('rujuk_id');
		 $ref_spesialis = "";
                break;
            case 2:
                $ref_dr = "Dari Luar";
                // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
                // nama_luar_alm adalah field Nama Institusi yang sebenarnya dipakai di template (bukan nama_luar,
                // yang merupakan field lain milik section Faskes BPJS - beda konteks)
                $ref_name = $this->get_var('nama_luar_alm');
                $id_perujuk_luar = $this->get_var('id_perujuk_luar');
                $ref_addr = $this->get_var('alm_luar');
                // rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
                // sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
                $sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
                $rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
                // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
                // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
                // individu_perujuk diisi otomatis dari teks Nama Perujuk yang dipilih di dropdown mapping (plnprid), bukan freetext manual lagi
                $ref_ind_per = $this->get_var('individu_perujuk');
                // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
                $ref_int_dr = "";
		$ref_spesialis = $this->get_var('specialist_id');
                break;
            case 3:
                $ref_dr = "" . $base->getLang('Inisiatif Sendiri') . "";
                $ref_name = "";
                $ref_ind_per = "";
                $ref_addr = "";
                $rdid = NULL;
		$ref_int_dr = "";
		 $ref_spesialis = "";
                break;
        }

        $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
        $rec_regpatient = array();

        $base->kcfg['soft_error'] = false;
        $base->db->beginTrans();
        $ok = false;
        $lab = $rad = false;

        // data regpatient
        $rec_regpatient['pid'] = $pid;
        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
        // autosave perujuk (luar rs) - DINONAKTIFKAN, sama seperti di act_admit_jalan/registrasi_radiologi/registrasi_laboratory/registrasi_rehab.
        // Institusi (perujuk_luar) sekarang hanya boleh dibuat lewat masterdata, tidak lagi auto-create di sini.
        /*
        if ($rujukan == 2 && $this->get_var('plid') == "") {
            $sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
            $rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

            if ($rs_cek_perujuk->EOF) {
                $plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
                $_POST['plid'] = $plid;
                $sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,create_id,modify_id)
                                    values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
                $ok = $base->dbQuery($sql_rujuk);
            } else {
                $plid = $rs_cek_perujuk->fields['plid'];
                $ref_name = $rs_cek_perujuk->fields['nama'];
                $ref_ind_per = $rs_cek_perujuk->fields['individu_perujuk'];
                $ref_addr = $rs_cek_perujuk->fields['alamat'];
            }
        }
        */
        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
        $rec_regpatient['id_perujuk_luar'] = $this->get_var('plid', ($plid ? $plid : 'null'));
        $rec_regpatient['is_inpatient'] = 'f';
        $rec_regpatient['is_icu'] = 'f';
        $rec_regpatient['is_discharged'] = 'f';
        $rec_regpatient['is_in_dept'] = 'f';
        $rec_regpatient['doctor_id'] =  $this->P['koor_dok'];
        $rec_regpatient['reg_date'] =  $tstamp;
        $rec_regpatient['create_time'] = 'now()'; // $skr;
        $rec_regpatient['create_id'] = $_SESSION['userdata']->pid; //$create;
        $rec_regpatient['is_perjanjian'] = ($is_perj != '') ? $is_perj : 'f';
        /*-----------------------------------------------------------*/
        $rec_regpatient['referrer_name'] = $ref_name;
        // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
        // perbaikan typo lama: sebelumnya nyasar ke $record (array lain yang tidak pernah dipakai), jadi tidak pernah tersimpan
        $rec_regpatient['referrer_individu_perujuk'] = $ref_ind_per;
        // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
        $rec_regpatient['referrer_address'] = $ref_addr;
        $rec_regpatient['referrer_dr'] = $ref_dr;
        $rec_regpatient['referrer_internal_dr'] = $ref_int_dr;
        $rec_regpatient['rdid'] = $rdid;
        $rec_regpatient['current_dept_nr'] = $did;
        $rec_regpatient['modify_id'] = $_SESSION['userdata']->pid; //$create;
        $rec_regpatient['modify_time'] = 'now()'; // $skr;
        $rec_regpatient['referrer_notes'] = $this->P['catatan'];
        $rec_regpatient['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
        $rec_regpatient['fgid']  = (!empty($this->P['ifirm_id'])) ? $base->dbgetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = " . $this->P['ifirm_id']) : 1;
        $rec_regpatient['firm_member'] = $this->get_var('firm_member');
        $rec_regpatient['bagian'] = $this->get_var('bagian');
        $rec_regpatient['subgroup'] = $this->get_var('subgroup');
        $rec_regpatient['nopeg'] = $this->get_var('nopeg');
        $rec_regpatient['nama_pegawai'] = $this->get_var('nama_pegawai');
        $rec_regpatient['hub_pegawai'] = $this->get_var('hub_pegawai');
        $rec_regpatient['nama_bebas'] = $this->get_var('nama_bebas');
        $rec_regpatient['alamat_bebas'] = $this->get_var('alamat_bebas');
        #$rec_regpatient['lahir_bebas'] = $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];

        if ($pid == 0)
            $rec_regpatient['lahir_bebas']    = "'" . $this->get_var('lahir_bebas') . "'";

        $rec_regpatient['sex_bebas'] = $this->get_var('sex_bebas');
        $rec_regpatient['req_hcid'] = 0;

        $rec_regpatient['mobile_nr_bebas'] = $this->get_var('mobile_nr_bebas'); //add icep 06042014
        $rec_regpatient['surat_rujukan'] = $this->get_var('surat_rujuk', 'f');
        $rec_regpatient['firm_txt'] = $this->get_var('firm_txt');

        // promo
        $rec_regpatient['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
        $rec_regpatient['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
        // END - PROMO
        //
        $rec_regpatient['ph_code_bebas']     = (@intval($pid) == 0) ? $this->get_var('ph_code_bebas') : 'NULL'; # add isal - 11 november 2020
        $rec_regpatient['ph_nr_bebas']         = (@intval($pid) == 0) ? $this->get_var('ph_nr_bebas') : 'NULL'; # add isal - 11 november 2020
        $rec_regpatient['kelurahan_bebas']     = $this->get_var('kelurahan'); # add isal - 11 november 2020
        $rec_regpatient['kecamatan_bebas']     = $this->get_var('kecamatan'); # add isal - 11 november 2020
        $rec_regpatient['kabupaten_bebas']     = $this->get_var('kabupaten'); # add isal - 11 november 2020
        $rec_regpatient['provinsi_bebas']     = $this->get_var('province'); # add isal - 11 november 2020
        $rec_regpatient['addr_zip_bebas']     = $this->get_var('addr_zip'); # add isal - 11 november 2020

	if ($is_config_tpa == 't') {
		$record['tpa_id'] =$tpa_id;

		// S: Asuransi TPA
		$firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

		if (strpos($firm_tpa_raw, 'IF_') === 0) {
			$record_regpatientt['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record_regpatient['firm_tpa_source'] = 'insurance_firm';
		} elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
			$record_regpatient['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record_regpatient['firm_tpa_source'] = 'master_asuransi';
		} else {
			$record_regpatient['firm_tpa']        = '';
			$record_regpatient['firm_tpa_source'] = '';
		}
		// E: Asuransi TPA

		$record_regpatient['coorperate_id'] =$coorporate;
		$record_regpatient['specialist'] = $ref_spesialis;
	}

        // Build insert SQL command for table regpatient.
        $sql = "SELECT * FROM regpatient WHERE 1=2";
        $res = &$base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($res, $rec_regpatient);
        $ok = $base->dbquery($sqli);
        if ($ok) {
            // Gets next insert id (regpid) for regpatient table.
            $sql = "SELECT currval('regpatient_regpid_seq'::text)";
            $newregpid = $base->dbGetOne($sql);
        }

        //data mcu_patient
        $rec_mcu_pasien['mpid']   = $mpid;
        $rec_mcu_pasien['doc_id'] = $this->P['koor_dok'];
        $rec_mcu_pasien['create_id'] = $rec_mcu_pasien['modify_id'] = $create;
        $rec_mcu_pasien['regpid'] = $newregpid;

        $sql = 'SELECT * FROM mcu_pasien WHERE 1=2';
        $res = &$base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($res, $rec_mcu_pasien);
        if ($ok) $ok = $base->dbquery($sqli);

        $tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = " . $mpid . " AND fgid = " . $rec_regpatient['fgid']);
        $tarif_mcu_pengurang = 0;
        if ($ok) {
            // Gets next insert id (mpaid) for mcu_pasien table.
            $sql = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
            $newmpaid = $base->dbGetOne($sql);
        }

        $sql = "SELECT b.* , c.module_name, d.tdkname, d.is_req_doctor, c.did, c.id_master 
                        FROM mcu_paket_d b 
                                LEFT JOIN mcu_module c ON (b.mmid=c.mmid)
                                LEFT JOIN poly_tdk_list d ON (c.id_master=d.ptiid)
                        WHERE b.mpid='{$mpid}' ORDER BY b.mmid";
        $rs = $base->dbquery($sql);

        $i = 0;
        while (!$rs->EOF) {
            if ($rs->fields['mmid'] == -1) { # Laboratorium	
                $rec_lab_order['create_id'] = $rec_lab_order['modify_id'] = $create;
                $rec_lab_order['doctor_id'] = $this->P['koor_dok'];
                $rec_lab_order['tester_id'] = $dokter[$rs->fields['mmid']];
                $rec_lab_order['regpid'] = $newregpid;
                $rec_lab_order['hcid'] = 0; # outpatient
                $rec_lab_order['mpaid'] = $newmpaid;
                $rec_lab_order['is_valid'] = 'f';
                $rec_lab_order['confirmation_time'] = 'NOW()';
				$rec_lab_order['is_pa'] = 'f';
                

                $sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
                $res = &$base->dbQuery($sql);

                $sqli = $base->db->getInsertSQL($res, $rec_lab_order);
                if ($ok) $ok = $base->dbquery($sqli);
                else break;

                if ($ok) {
                    // Gets next insert id (locid) for laboratory_order_chem table).
                    $sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
                    $newlocid = $base->dbGetOne($sql);
                }

                // Build insert SQL command for table lab_order_chem_detail.
                $sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
                $res = &$base->dbQuery($sql);

                $sqd = "select * from mcu_paket_list a where a.mpdid=" . $rs->fields['mpdid'];
                $rd = $base->dbquery($sqd);

                $j = 0;
                while (!$rd->EOF) {
                    // kalau cancel ngga usah di order
                    if (is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']] == 't') {
                        $potongan = $persentase_potongan[$rs->fields['mmid']][$rd->fields['lpid']];
                        if ($potongan == '' || $potongan == 'none') $potongan = 0;
                        $tarif_mcu_pengurang += ($potongan / 100) * $rd->fields['tarif'];
                    } else {
                        $lab = true;
                        $potongan = 0;
                        $tarif_mcu_pengurang += 0;

                        $type_hasil = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid=" . $rd->fields['lpid']);
                        $nreff_header = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rd->fields['lpid'], $type_hasil, ''));

                        $rec_lab_order_d[$j]['lpid'] = $rd->fields['lpid'];
                        $rec_lab_order_d[$j]['harga_rujukan'] = $rd->fields['tarif'];
                        $rec_lab_order_d[$j]['is_mcu'] = 't';
                        $rec_lab_order_d[$j]['create_id'] = $rec_lab_order_d[$j]['modify_id'] = $create;
                        $rec_lab_order_d[$j]['locid'] = $newlocid;
                        $rec_lab_order_d[$j]['is_bill'] = 't';
                        $rec_lab_order_d[$j]['mpaid'] = $newmpaid;
                        $rec_lab_order_d[$j]['nnormal'] = $nreff_header[2];
                        $rec_lab_order_d[$j]['no_urut'] = $j + 1;
                        $rec_lab_order_d[$j]['id_parent'] = 1;

                        $sqli = $base->db->getInsertSQL($res, $rec_lab_order_d[$j]);
                        if ($ok) $ok = $base->dbquery($sqli);
                        else break;

                        //ini untuk anak2 nya
                        if ($rec_lab_order_d[$j]['lpid'] != '') {
                            $sql_child = "select * from laboratory_param_detail a, laboratory_param b 
                                                where a.lpid = b.lpid and a.lpid_parent = " . $rec_lab_order_d[$j]['lpid'] . " ORDER BY a.lpid_urut";
                            $rs_child = $base->dbquery($sql_child);
                            while (!$rs_child->EOF) {
                                $sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =" . $rs_child->fields['lpid'] . " ORDER BY a.lpid_urut";
                                $rs_sub = $base->dbquery($sql_sub);

                                $nreff = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_child->fields['lpid'], $rs_child->fields['tipe_hasil'], ''));
                                $nilai_normal = $nreff[2];

                                $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                    VALUES($newlocid," . $rec_lab_order_d[$j]['lpid'] . "," . $rs_child->fields['lpid'] . ",'t',
                                                                    " . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,false,false," . $newmpaid . ",'" . $nilai_normal . "'," . ($j + 1) . ",2)";
                                if ($ok) $ok = $base->dbquery($sqli);
                                else break;

                                while (!$rs_sub->EOF) {
                                    $sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =" . $rs_sub->fields['lpid'] . " ORDER BY a.lpid_urut";
                                    $rs_sub_sub = $base->dbquery($sql_sub_sub);

                                    $nreff_sub = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_sub->fields['lpid'], $rs_sub->fields['tipe_hasil'], ''));
                                    $nilai_normal_sub = $nreff_sub[2];

                                    $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                VALUES($newlocid," . $rs_child->fields['lpid'] . "," . $rs_sub->fields['lpid'] . ",'t'," . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,'false',false," . $newmpaid . ",'" . $nilai_normal_sub . "'," . ($j + 1) . ",3)";
                                    if ($ok) $ok = $base->dbquery($sqli);
                                    else break;

                                    while (!$rs_sub_sub->EOF) {
                                        $nreff_sub_sub = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_sub_sub->fields['lpid'], $rs_sub_sub->fields['tipe_hasil'], ''));
                                        $nilai_normal_sub_sub = $nreff_sub_sub[2];

                                        $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                    VALUES($newlocid," . $rs_sub->fields['lpid'] . "," . $rs_sub_sub->fields['lpid'] . ",'t'," . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,'false',false," . $newmpaid . ",'" . $nilai_normal_sub_sub . "'," . ($j + 1) . ",4)";
                                        if ($ok) $ok = $base->dbquery($sqli);
                                        else break;
                                        $rs_sub_sub->movenext();
                                    }
                                    $rs_sub->movenext();
                                }

                                $rs_child->moveNext();
                            }
                        }
                    }

                    $salesrs    = $rd->fields['tarif'] - $rd->fields['kso'];
                    $sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
                                VALUES (" . $newmpaid . ", " . $rd->fields['mplid'] . ", 
                                        " . $potongan . ", '" . ((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']] == 't') ? 't' : 'f') . "','" . $salesrs . "', '" . $rd->fields['cost_jp'] . "')";
                    if ($ok) $ok = $base->dbquery($sqli);
                    else break;


                    $j++;
                    $rd->moveNext();
                }

                if ($lab) {
                    //insert into note_patient
                    $note['locid'] = $newlocid;
                    $note['regpid'] = $newregpid;
                    $note['pid'] = $pid;
                    $note['src'] = 'laboratorium';
                    $note['description'] = 'Order Laboratorium';
                    $note['create_id'] = $note['modify_id'] = $create;

                    if (!empty($this->P['ifirm_id'])) // penjamin
                        $labconfig = 'lab_confirm_rajal_firm';
                    else // umum
                        $labconfig = 'laboratori_confirm';

                    $cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '" . $labconfig . "'");
                    $cek_ada_konfirmasi = 't';
                    if ($cek_ada_konfirmasi == 't') { # AUTO CONFIRM
                        $recConfirm['is_valid'] = 't';
                        $sql = "select * from laboratory_order_chem where locid = $newlocid";
                        $rslab = $base->dbquery($sql);
                        $sqli = $base->db->getUpdateSql($rslab, $recConfirm);
                        //if($ok) $ok = $base->dbquery($sqli);
                        if ($ok) {
                            $ok = $base->dbquery($sqli);
                            $sysmex_mode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
                            if ($sysmex_mode == 't') {
                                $wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
                            }
                        }

                        $note['is_closed'] = 't';
                    } else {
                        $note['is_closed'] = 'f';
                    }

                    $sql = "select * from note_patient where 1=2";
                    $rslab  = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSql($rslab, $note);
                    if ($ok) $ok = $base->dbquery($sqli);
                    if ($ok) {
                        $user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
                        if ($cek_ada_konfirmasi == 't') {
                            $rs_lab = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = $newlocid");
                            while (!$rs_lab->EOF) {
                                $sql = "UPDATE bill_patient_row
                            SET is_dijamin = 't',
                                is_fix = 0,
                                --confirm_pid = " . $this->S['userdata']->pid . ",
                                confirm_pid = " . $user_auto . ",
                                confirm_date = NOW()
                            WHERE bphid = 4 AND bill_id = " . $rs_lab->fields['lodid'];
                                $sqli = $base->dbquery($sql);
                                $rs_lab->moveNext();
                            }
                        }
                    }
                } else // kalau di cancel semua, hapus aja ordernya
                {

                    if ($ok) $ok = $base->dbquery("DELETE FROM laboratory_order_chem WHERE locid = " . $newlocid);
                    else break;
                }
            } elseif ($rs->fields['mmid'] == -2) { # Radiologi    
                // Build insert SQL command for table radiologi_order.
                $sql = 'SELECT * FROM radiologi_order WHERE 1=2';
                $res = &$base->dbQuery($sql);

                $sqd = "select * from mcu_paket_list a where a.mpdid=" . $rs->fields['mpdid'];
                $rd = $base->dbquery($sqd);

                $j = 0;
                while (!$rd->EOF) {
                    if (is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']] == 't') {
                        $potongan = $persentase_potongan[$rs->fields['mmid']][$rd->fields['rsid']];
                        if ($potongan == '' || $potongan == 'none') $potongan = 0;
                        $tarif_mcu_pengurang += ($potongan / 100) * $rd->fields['tarif'];
                    } else {


                        $rec_rad_order[$j]['create_id'] = $rec_rad_order['modify_id'] = $create;
                        $rec_rad_order[$j]['perujuk_id'] = $this->P['koor_dok'];
                        $rec_rad_order[$j]['regpid'] = $newregpid;
                        $rec_rad_order[$j]['mpaid'] = $newmpaid;
                        $rec_rad_order[$j]['tester_id'] = $dokter_rad[$j][$rs->fields['mmid']];

                        $sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
                        $resa = &$base->dbQuery($sql);
                        $sqla = $base->db->getInsertSQL($resa, $rec_rad_order[$j]);
                        if ($ok) $ok = $base->dbquery($sqla);

                        if ($ok) {
                            // Gets next insert id (romid) for radiologi_order_mst.
                            $sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
                            $newromid = $base->dbgetOne($sql);
                        }

                        $rad = true;
                        $potongan = 0;
                        $tarif_mcu_pengurang += 0;

                        $rec_rad_order_d[$j]['rsid'] = $rd->fields['rsid'];
                        $rec_rad_order_d[$j]['tarif'] = $rd->fields['tarif'];
                        $rec_rad_order_d[$j]['is_mcu'] = 't';
                        $rec_rad_order_d[$j]['tester_id'] = $dokter[$rs->fields['mmid']];
                        $rec_rad_order_d[$j]['create_id'] = $rec_rad_order_d[$j]['modify_id'] = $create;
                        $rec_rad_order_d[$j]['romid'] = $newromid;
                        $rec_rad_order_d[$j]['regpid'] = $newregpid;
                        $rec_rad_order_d[$j]['hcid'] = 0;
                        $rec_rad_order_d[$j]['mpaid'] = $newmpaid;

                        $sqli = $base->db->getInsertSQL($res, $rec_rad_order_d[$j]);
                        if ($ok) $ok = $base->dbquery($sqli);
                        else break;
                    }

                    $salesrs    = $rd->fields['tarif'] - $rd->fields['kso'];

                    $sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
                                VALUES (" . $newmpaid . ", " . $rd->fields['mplid'] . ", 
                                        " . $potongan . ", '" . ((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']] == 't') ? 't' : 'f') . "','" . $salesrs . "', '" . $rd->fields['cost_jp'] . "')";
                    if ($ok) $ok = $base->dbquery($sqli);
                    else break;


                    $j++;
                    $rd->moveNext();
                }

                if ($rad) {
                    if (!empty($this->P['ifirm_id'])) // penjamin
                        $radconfig = 'rad_confirm_rajal_firm';
                    else // umum
                        $radconfig = 'radiologi_confirm';

                    # Di pakai jika tidak ada konfirmasi di bagian radiologi
                    $cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '" . $radconfig . "'");
                    $cek_ada_konfirmasi = 't';
                    if ($cek_ada_konfirmasi == 't') {
                        $recConfirm['is_valid'] = 't';
                        //$sql = "select * from radiologi_order_mst where romid = $newromid";
                        $sql = "select * from radiologi_order_mst where /*romid = $newromid*/ regpid='" . $newregpid . "'"; #diganti jadi per regpid, karena jika ada kondisi pemeriksaan radiologi lebih dari 1 parameter
                        $rsrad = $base->dbquery($sql);
                        $sqli = $base->db->getUpdateSql($rsrad, $recConfirm);
                        if ($ok) $ok = $base->dbQuery($sqli);
                        $data['is_closed'] = 't';
                    } else {
                        $data['is_closed'] = 'f';
                    }

                    //insert into note_patient
                    $data['pid'] = $pid;
                    $data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
                    $data['src'] = 'Radiologi';
                    $data['description'] = 'Radiologi Test Order';
                    $data['regpid'] = $newregpid;
                    $data['romid'] = $newromid;

                    $sql = 'SELECT * FROM note_patient WHERE 1=2';
                    $rsrad  = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSql($rsrad, $data);
                    if ($ok) $ok = $base->dbQuery($sqli);
		}  
 	    }else if( $rs->fields['mmid'] == -3){

				$rec_lab_order['create_id'] = $rec_lab_order['modify_id'] = $create;
                $rec_lab_order['doctor_id'] = $this->P['koor_dok'];
                $rec_lab_order['tester_id'] = $dokter[$rs->fields['mmid']];
                $rec_lab_order['regpid'] = $newregpid;
                $rec_lab_order['hcid'] = 0; # outpatient
                $rec_lab_order['mpaid'] = $newmpaid;
                $rec_lab_order['is_valid'] = 'f';
                $rec_lab_order['confirmation_time'] = 'NOW()';
            	$rec_lab_order['is_pa'] = 't';


                $sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
                $res = &$base->dbQuery($sql);

                $sqli = $base->db->getInsertSQL($res, $rec_lab_order);
                if ($ok) $ok = $base->dbquery($sqli);
                else break;

                if ($ok) {
                    $sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
                    $newlocid = $base->dbGetOne($sql);
                }

                $sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
                $res = &$base->dbQuery($sql);

                $sqd = "select * from mcu_paket_list a where a.mpdid=" . $rs->fields['mpdid'];
                $rd = $base->dbquery($sqd);

                $j = 0;
                while (!$rd->EOF) {
                    // kalau cancel ngga usah di order
                    if (is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']] == 't') {
                        $potongan = $persentase_potongan[$rs->fields['mmid']][$rd->fields['lpid']];
                        if ($potongan == '' || $potongan == 'none') $potongan = 0;
                        $tarif_mcu_pengurang += ($potongan / 100) * $rd->fields['tarif'];
                    } else {
                        $lab = true;
                        $potongan = 0;
                        $tarif_mcu_pengurang += 0;

                        $type_hasil = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid=" . $rd->fields['lpid']);
                        $nreff_header = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rd->fields['lpid'], $type_hasil, ''));

                        $rec_lab_order_d[$j]['lpid'] = $rd->fields['lpid'];
                        $rec_lab_order_d[$j]['harga_rujukan'] = $rd->fields['tarif'];
                        $rec_lab_order_d[$j]['is_mcu'] = 't';
                        $rec_lab_order_d[$j]['create_id'] = $rec_lab_order_d[$j]['modify_id'] = $create;
                        $rec_lab_order_d[$j]['locid'] = $newlocid;
                        $rec_lab_order_d[$j]['is_bill'] = 't';
                        $rec_lab_order_d[$j]['mpaid'] = $newmpaid;
                        $rec_lab_order_d[$j]['nnormal'] = $nreff_header[2];
                        $rec_lab_order_d[$j]['no_urut'] = $j + 1;
                        $rec_lab_order_d[$j]['id_parent'] = 1;

                        $sqli = $base->db->getInsertSQL($res, $rec_lab_order_d[$j]);
                        if ($ok) $ok = $base->dbquery($sqli);
                        else break;

                        //ini untuk anak2 nya
                        if ($rec_lab_order_d[$j]['lpid'] != '') {
                            $sql_child = "select * from laboratory_param_detail a, laboratory_param b 
                                                where a.lpid = b.lpid and a.lpid_parent = " . $rec_lab_order_d[$j]['lpid'] . " ORDER BY a.lpid_urut";
                            $rs_child = $base->dbquery($sql_child);
                            while (!$rs_child->EOF) {
                                $sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =" . $rs_child->fields['lpid'] . " ORDER BY a.lpid_urut";
                                $rs_sub = $base->dbquery($sql_sub);

                                $nreff = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_child->fields['lpid'], $rs_child->fields['tipe_hasil'], ''));
                                $nilai_normal = $nreff[2];

                                $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                    VALUES($newlocid," . $rec_lab_order_d[$j]['lpid'] . "," . $rs_child->fields['lpid'] . ",'t',
                                                                    " . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,false,false," . $newmpaid . ",'" . $nilai_normal . "'," . ($j + 1) . ",2)";
                                if ($ok) $ok = $base->dbquery($sqli);
                                else break;

                                while (!$rs_sub->EOF) {
                                    $sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =" . $rs_sub->fields['lpid'] . " ORDER BY a.lpid_urut";
                                    $rs_sub_sub = $base->dbquery($sql_sub_sub);

                                    $nreff_sub = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_sub->fields['lpid'], $rs_sub->fields['tipe_hasil'], ''));
                                    $nilai_normal_sub = $nreff_sub[2];

                                    $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                VALUES($newlocid," . $rs_child->fields['lpid'] . "," . $rs_sub->fields['lpid'] . ",'t'," . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,'false',false," . $newmpaid . ",'" . $nilai_normal_sub . "'," . ($j + 1) . ",3)";
                                    if ($ok) $ok = $base->dbquery($sqli);
                                    else break;

                                    while (!$rs_sub_sub->EOF) {
                                        $nreff_sub_sub = explode('::', $this->_get_nilai_normal2($base, $newregpid, $rs_sub_sub->fields['lpid'], $rs_sub_sub->fields['tipe_hasil'], ''));
                                        $nilai_normal_sub_sub = $nreff_sub_sub[2];

                                        $sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
                                                    VALUES($newlocid," . $rs_sub->fields['lpid'] . "," . $rs_sub_sub->fields['lpid'] . ",'t'," . $_SESSION['userdata']->pid . "," . $_SESSION['userdata']->pid . ",0,'false',false," . $newmpaid . ",'" . $nilai_normal_sub_sub . "'," . ($j + 1) . ",4)";
                                        if ($ok) $ok = $base->dbquery($sqli);
                                        else break;
                                        $rs_sub_sub->movenext();
                                    }
                                    $rs_sub->movenext();
                                }

                                $rs_child->moveNext();
                            }
                        }
                    }

                    $salesrs    = $rd->fields['tarif'] - $rd->fields['kso'];
                    $sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
                                VALUES (" . $newmpaid . ", " . $rd->fields['mplid'] . ", 
                                        " . $potongan . ", '" . ((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']] == 't') ? 't' : 'f') . "','" . $salesrs . "', '" . $rd->fields['cost_jp'] . "')";
                    if ($ok) $ok = $base->dbquery($sqli);
                    else break;


                    $j++;
                    $rd->moveNext();
                }

                if ($lab) {
                    //insert into note_patient
                    $note['locid'] = $newlocid;
                    $note['regpid'] = $newregpid;
                    $note['pid'] = $pid;
                    $note['src'] = 'patologi_anatomi';
                    $note['description'] = 'Order Patologi Anatomi';
                    $note['create_id'] = $note['modify_id'] = $create;

                    if (!empty($this->P['ifirm_id'])) // penjamin
                        $labconfig = 'lab_confirm_rajal_firm';
                    else // umum
                        $labconfig = 'laboratori_confirm';

                    $cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '" . $labconfig . "'");
                    $cek_ada_konfirmasi = 't';
                    if ($cek_ada_konfirmasi == 't') { # AUTO CONFIRM
                        $recConfirm['is_valid'] = 't';
                        $sql = "select * from laboratory_order_chem where locid = $newlocid";
                        $rslab = $base->dbquery($sql);
                        $sqli = $base->db->getUpdateSql($rslab, $recConfirm);
                        //if($ok) $ok = $base->dbquery($sqli);
                        if ($ok) {
                            $ok = $base->dbquery($sqli);
                            $sysmex_mode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
                            if ($sysmex_mode == 't') {
                                $wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
                            }
                        }

                        $note['is_closed'] = 't';
                    } else {
                        $note['is_closed'] = 'f';
                    }

                    $sql = "select * from note_patient where 1=2";
                    $rslab  = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSql($rslab, $note);
                    if ($ok) $ok = $base->dbquery($sqli);
                    if ($ok) {
                        $user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
                        if ($cek_ada_konfirmasi == 't') {
                            $rs_lab = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = $newlocid");
                            while (!$rs_lab->EOF) {
                                $sql = "UPDATE bill_patient_row
                            SET is_dijamin = 't',
                                is_fix = 0,
                                --confirm_pid = " . $this->S['userdata']->pid . ",
                                confirm_pid = " . $user_auto . ",
                                confirm_date = NOW()
                            WHERE bphid = 4 AND bill_id = " . $rs_lab->fields['lodid'];
                                $sqli = $base->dbquery($sql);
                                $rs_lab->moveNext();
                            }
                        }
                    }
                } else // kalau di cancel semua, hapus aja ordernya
                {

                    if ($ok) $ok = $base->dbquery("DELETE FROM laboratory_order_chem WHERE locid = " . $newlocid);
                    else break;
                }
			}else { # equipment & treatment & rehab medik

                
				if ($is_cancel[$rs->fields['mmid']] == 't') {
					$rec_mcu_dok[$i]['persentase_pengurang_tarif'] = $persentase_potongan[$rs->fields['mmid']];
					$tarif_mcu_pengurang += (($persentase_potongan[$rs->fields['mmid']] / 100) * $rs->fields['tarif']);
				} else {
					$tarif_mcu_pengurang += 0;
				}

				//untuk doc_id di mcu_dokter, nyambung ke patient_tindakan,
				//kalo ga diisi pas daftarnya :
				//1) kalo tindakan'a ga butuh dokter, $doc_id_ = 0
				//2) kalo butuh dokter, $doc_id_ = ambil dari dokter koordinator
				$doc_id_ = ($rs->fields['is_req_doctor'] == 't') ? $this->P['koor_dok'] : 0;

				if($this->S['userdata']->pid == 1)
					echo 'mpdid ' . $rs->fields['mpdid'] . '<br>';

				$rec_mcu_dok[$i]['mpdid'] = $rs->fields['mpdid'];
				$rec_mcu_dok[$i]['doctor_id'] = ($dokter[$rs->fields['mmid']] == '') ? $doc_id_ : $dokter[$rs->fields['mmid']];
				$rec_mcu_dok[$i]['create_id'] = $rec_mcu_dok[$i]['modify_id'] = $create;
				$rec_mcu_dok[$i]['regpid'] = $newregpid;
				$rec_mcu_dok[$i]['mpaid'] = $newmpaid;
				$rec_mcu_dok[$i]['is_cancel'] = ($is_cancel[$rs->fields['mmid']]) ? 't' : 'f';

				//{{{ insert into mcu_dokter
				$sql = "SELECT * FROM mcu_dokter WHERE 1=2";
				$rsdet = $base->dbquery($sql);

				$sql = $base->db->getInsertSQL($rsdet, $rec_mcu_dok[$i]);
				if ($ok) $ok = $base->dbquery($sql);

				// rehab medik
				if ($rs->fields['did'] == 23 && $is_cancel[$rs->fields['mmid']] != 't') {
					// header tindakan
					$rec_fisio = array();
					$rec_fisio['regpid']  = $newregpid;
					$rec_fisio['pid']     = $pid;
					$rec_fisio['hcid']    = $this->get_patient_default_hcid($base, $rec_fisio['regpid']);
					$rec_fisio['did']     = $rs->fields['did'];

					$doc_id_ = ($rs->fields['is_req_doctor'] == 't') ? $this->P['koor_dok'] : 0;
					$rec_fisio['tester_id']         = ($dokter[$rs->fields['mmid']] == '') ? $doc_id_ : $dokter[$rs->fields['mmid']];;
					$rec_fisio['create_id']         = $this->S['userdata']->pid;
					$rec_fisio['modify_id']         = $this->S['userdata']->pid;

					$rec_fisio['jmid']        = $base->dbGetOne("SELECT NEXTVAL('rehab_jangmed_order_jmid_seq')");
					$rec_fisio['status']      = 'f';
					$rec_fisio['tgl_order']   = $tstamp;
					$rec_fisio['diagnosa']    = $this->get_var('catatan');
					$consul_ordered = $this->get_var('consul_ordered');
					$rec_fisio['consul_ordered'] = implode('|', $consul_ordered[$rs->fields['mmid']]);
					$rec_fisio['mpaid'] = $newmpaid;

					$sql  = "SELECT * FROM rehab_jangmed_order WHERE 1 = 2";
					$rs_fisio   = $base->dbquery($sql);
					$sqli = $base->db->getInsertSql($rs_fisio, $rec_fisio);
					if ($ok) $ok = $base->dbquery($sqli);

					// detail header nya

					// cek id tarif					
					$myttid = $base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid='{$this->P['koor_dok']}'");
					$myfgid = $base->dbGetOne("SELECT B.fgid FROM regpatient A, insurance_firm B WHERE A.ifirm_id = B.ifirm_id AND A.regpid='{$newregpid}'");
					if ($myfgid == '') $myfgid = 1;
					$periode_date = $this->_get_tanggal_periode_tarif($base, $newregpid, $tstamp);

					$sql_cek = "SELECT A.pttid 
									FROM poly_tdk_tarif A 
									WHERE A.hcid='{$rec_fisio['hcid']}' 
										AND A.ptiid='{$rs->fields['id_master']}'
										AND A.ttid='$myttid' 
										AND A.fgid='$myfgid'
										AND periode_start <= '" . $periode_date . "' 
										AND is_active ='t' 
										AND tarif_tdk > 0 
									ORDER BY periode_start DESC 
									LIMIT 1";
					$mypttid = $base->dbGetOne($sql_cek);

					// kalau tarif kosong coba cek group tarif umum
					if ($mypttid == '') {
						$sql_cek = "SELECT A.pttid 
										FROM poly_tdk_tarif A 
										WHERE A.hcid='{$rec_fisio['hcid']}' 
											AND A.ptiid='{$rs->fields['id_master']}' 
											AND A.ttid='$myttid' 
											AND A.fgid='1'
											AND periode_start <= '" . $periode_date . "' 
											AND is_active ='t' 
											AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						$mypttid = $base->dbGetOne($sql_cek);
					}

					// kalau masih kosong juga batal input
					if ($mypttid == '') {
						$base->db->rollbackTrans();
						$mytdkname = $base->dbGetOne("SELECT tdk_name FROM poly_tdk_list WHERE ptiid={$rs->fields['id_master']}");
						die('<script language="javascript">alert(\'' . $base->getLang('Tindakan ' . $mytdkname . ' Belum Ada Tarif') . '\');window.location.replace(\'?mod=patient_admit_mcu&is_perj=f&pid=' . $pid . '&' . MYSID . '\');</script>');
					}

					$rec_fisio_list = array();
					$rec_fisio_list['ptid'] = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
					$rec_fisio_list['pttid'] = $mypttid;
					$rec_fisio_list['tgl_tindakan'] = $tstamp;
					$rec_fisio_list['ptiid'] = $rs->fields['id_master'];
					$rec_fisio_list['regpid'] = $newregpid;

					$doc_id_ = ($rs->fields['is_req_doctor'] == 't') ? $this->P['koor_dok'] : 0;
					$rec_fisio_list['doctor_id']         = ($dokter[$rs->fields['mmid']] == '') ? $doc_id_ : $dokter[$rs->fields['mmid']];;
					$rec_fisio_list['diagnosa'] = $this->get_var('catatan');
					$rec_fisio_list['create_id'] = $_SESSION['userdata']->pid;
					$rec_fisio_list['modify_id'] = $_SESSION['userdata']->pid;
					$rec_fisio_list['status'] = 'rehab'; // untuk membedakan bahwa ini dari hemodialisa		
					$rec_fisio_list['jmid'] = $rec_fisio['jmid'];
					$rec_fisio_list['mpaid'] = $newmpaid;
					$rec_fisio_list['is_cancel'] = ($is_cancel[$rs->fields['mmid']] == 't') ? 't' : 'f';
					$rec_fisio_list['persentase_pengurang_tarif'] = $persentase_potongan[$rs->fields['mmid']];

					$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
					$sqli = $base->db->getInsertSQL($rs_hemotdk, $rec_fisio_list);
					if ($ok) $ok = $base->dbquery($sqli);

					// auto confirm
					LoadClass('modules.person.patient.tindakan_rehab_medik');
					$konfirm = new tindakan_rehab_medik($base, '_dummy');

					if (!empty($this->P['ifirm_id'])) // penjamin
						$rehabconfig = 'rehab_confirm_rajal_firm';
					else // umum
						$rehabconfig = 'rehab_confirm_rajal';

					$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='" . $rehabconfig . "' ");
					if ($cekaut == 't') {

						$konfirm->Q['jmid'] = $rec_fisio['jmid'];
						$konfirm->Q['pid'] = $pid;
						$konfirm->Q['billid'] = $rec_fisio_list['ptid'];
						$konfirm->Q['regpid'] = $newregpid;
						$konfirm->Q['mpaid'] = $newmpaid;
						$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=" . $rs->fields['id_master']);
						$konfirm->Q['from'] = 'registrasi mcu';

						$konfirm->sub_medical_treatment_confirm($base);
					}
					// END - auto confirm
				}
            }

            $i++;
            $rs->moveNext();
        }

        //{{{ INSERT into mcu_firm
        $ifirm_id = $this->get_var('ifirm_id');
        if ($ifirm_id != '') {
            $sql = "SELECT mcfid FROM mcu_firm WHERE ifirm_id=" . $ifirm_id . " AND is_closed='f'";
            $mcfid = $base->dbGetOne($sql);
            if ($mcfid != '') {
                $rec_mcf['mcfid'] = $mcfid;
                $rec_mcf['regpid'] = $newregpid;
                $sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
                $rs  = $base->dbquery($sql);
                $sqli = $base->db->getInsertSQL($rs, $rec_mcf);
                if ($ok) $ok  = $base->dbquery($sqli);
            }
        }
        //}}}

        // INSERT TAGIHAN ke bill_patient_row
        $sql = "SELECT * FROM mcu_paket WHERE mpid=" . $mpid;
        $rs_mp = $base->dbQuery($sql);

        $rec_bpr['regpid']             = $newregpid;
        $rec_bpr['bphid']             = 32;
        $rec_bpr['title']             = 'Paket Pasien';
        $rec_bpr['bill_id']         = $newmpaid;
        $rec_bpr['amount']             = $tarif_mcu - $tarif_mcu_pengurang;
        $rec_bpr['real_amount']     = $tarif_mcu - $tarif_mcu_pengurang;
        $rec_bpr['sales_rs']         = $tarif_mcu - $tarif_mcu_pengurang;
        $rec_bpr['sales_rs_orig']     = $tarif_mcu - $tarif_mcu_pengurang;
        $rec_bpr['numcount']         = 1;
        $rec_bpr['description']     = $rs_mp->fields['paket_name'] . " (MCU)";
        $rec_bpr['base_id']            =  $mpid;
        $rec_bpr['modify_id']         = $create;
        $rec_bpr['create_id']         = $create;
        $rec_bpr['paket_id']         = $mpid;

        # Account
        $rec_bpr['coaid'] = $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27");

        $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
        $rs_bpr = $base->dbQuery($sql);

        $sqli = $base->db->getInsertSql($rs_bpr, $rec_bpr);
        if ($ok) $ok = $base->dbQuery($sqli);

        /*-----------------------DEBUG-----------------------*/
        if ($base->db->debug) {
            $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
            /* $list_bpr = $base->dbQuery("SELECT sales_rs, cost_dr, cost_jp, real_amount, * FROM bill_patient_row WHERE regpid = {$newregpid} AND (is_paket IS TRUE OR bphid = 32) ORDER BY bphid, bprid");
                myprint_r(json_encode($list_bpr->GetArray()));
                $list_gl = $base->dbQuery("SELECT * FROM gl_transdetail WHERE bprid IN (SELECT bprid FROM bill_patient_row WHERE regpid = {$newregpid} AND (is_paket IS TRUE OR bphid = 32)) ORDER BY gltid, gltdid");
                myprint_r(json_encode($list_gl->GetArray())); */
            $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

            $base->db->rollBackTrans();
            die('END OF DEBUG');
        }
        /*-----------------------DEBUG------------------------*/

        if ($ok) {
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
        } else {
            $base->db->rollBackTrans();
            die('<script language="javascript">
                                alert(\'Gagal disimpan. Cek tarif.\');
                                window.location.replace(\'?mod=patient_admit_mcu&is_perj=f&pid=' . $pid . '&' . MYSID . '\');
                        </script>');
        }
        $base->kcfg['soft_error'] = false;

        $regnum = $base->dbGetone("SELECT no_reg FROM regpatient WHERE regpid = " . $newregpid);
        //	index5.php#m/patient/registration_detail/?pid=395&regpid=70390&regnum=1804250004
        die('<script language="javascript">window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid=' . $pid . '&regpid=' . $newregpid . '&regnum=' . $regnum . '&' . MYSID . '\');</script>');
    } 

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
