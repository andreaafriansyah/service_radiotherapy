<?php
/**
 * @author Adityo K <a_d_i_t@yahoo.com>
 * @author Firman Wandayandi <firman@php.net>
 * Last edited: 2005/01/28 16:42:07
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class penjamin extends Modules
{
	var $tpl     = "";
	var $modname = "Penjamin";
	var $errmsg  = "";
	var $arrKolPiutang = array(
			0	=> 'Tanggal',
			1	=> 'No.RM',
			2	=> 'Nama Pasien',
			3	=> 'Hub/Status',
			4	=> 'Nama Perusahaan',
			5	=> 'Nama Pegawai/ Penanggung Jawab',
			6	=> 'No.Polish/Pegawai',
			7	=> 'Bagian',
			8	=> 'Group',
			9	=> 'Diagnose',
			10	=> 'Nama Dokter', 			
			11	=> 'Administrasi (Rp.)', #KOMPONEN BIAYA
			12	=> 'Fisio (Rp.)',
			13	=> 'Obat (Rp.)',
			14	=> 'Lab (Rp.)',
			15	=> 'Rad (Rp.)',
			16	=> 'Equipment (Rp.)', 			
			17	=> 'Jasa Dokter (konsul) (Rp.)', #Rawat Jalan			
			18	=> 'Kelas Rawat', #Rawat Inap
			19	=> 'Rawat Dari',
			20	=> 'Rawat Sampai',
			21	=> 'Jml. Hari Rawat',
			22	=> 'Tarif Kmr Per Hari (Rp.)', 
			23	=> 'Jumlah Biaya kamar',
			24	=> 'Visite dokter (Rp)',
			25	=> 'Biaya Tindakan Medis (Rp)',
			26	=> 'Biaya Operasi (Rp)',
			27	=> 'Biaya persalinan (Rp)',
			28	=> 'Biaya Ambulance (Rp)',			
			29	=> 'Lain-lain (Rp.)',
			30	=> 'No. Tagihan',
			31	=> 'Jumlah Tagihan (Rp.)',
			32	=> 'Dijamin/Asuransi (Rp.)',
			33	=> 'Dibayar Pasien (Rp.)',
			34	=> 'Sisa Tagihan (Rp.)',
			35	=> 'Total Discount (Rp.)' 
				);
	var $arrOut = array(
			17	=> 'Jasa Dokter (konsul) (Rp.)'
				);
	var $arrIn = array(
			18	=> 'Kelas Rawat', #Rawat Inap
			19	=> 'Rawat Dari',
			20	=> 'Rawat Sampai',
			21	=> 'Jml. Hari Rawat',
			22	=> 'Tarif Kmr Per Hari (Rp.)', 
			23	=> 'Jumlah Biaya kamar',
			24	=> 'Visite dokter (Rp)',
			25	=> 'Biaya Tindakan Medis (Rp)',
			26	=> 'Biaya Operasi (Rp)',
			27	=> 'Biaya persalinan (Rp)',
			28	=> 'Biaya Ambulance (Rp)'
				);

	//parameter 'base' is a caller class that extends base class
	function penjamin(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Penjamin: base class not loaded");

		//run parent's constructor
		$this->Modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Penjamin : no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/penjamin_flow.png');
		$this->tpl =& $tpl;
	}/*}}}*/

		function sub_penjamin_setup_submenu($base)
		{
		$tpl = $base->_get_tpl("top_menu_sub2.html");
		$tpl->Assign(array(
			'SUBMODULENAME' => $this->modname));
	
		$tpl->defineDynamicBlock('lst');
		$menus = array(
				$base->getLang('Daftar Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . MYSID,
				$base->getLang('Setup Laporan Kolom Piutang') => '?mod=penjamin&cmd=model_report_fields&' . MYSID,
				$base->getLang('Setup Laporan Piutang Rawat Jalan')=> '?mod=penjamin&cmd=model_report_list&is_inpatient=f&' .MYSID,
				$base->getLang('Setup Laporan Piutang Rawat Inap')=> '?mod=penjamin&cmd=model_report_list&is_inpatient=t&' .MYSID,
			);
		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
			'AHREF' => $v,
			'TITLE' => $k));
			$tpl->parseConcatDynamic('lst');
		}
		$this->tpl =& $tpl;  	
		}	
	
	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_view_flow($base);
	}/*}}}*/

	

	//-------- List penjamin List --------//
	function sub_penjamin_list($base)/*{{{*/
		{
			//$base->db->debug = true;
			//$tpl = $base->_get_tpl('penjamin_list.html');
			$dp = new dateparse;

			$xls      = $this->get_var('xls','');
						if ($xls == 't') 
				{
					$dari = $offset+1;
					$sampai = $offset+$range;
					//$ket = ($dosearch=='download')? 'range_'.$dari.'_sd_'.$sampai : 'periode_'.$tgl1.'_sd_'.$tgl2;
								header('content-type: application/vnd.ms-excel');
					header('Content-Disposition: attachment; filename=penjamin_list.xls');
					$tpl = $base->_get_tpl('penjamin_list_xls.html');
					
					$filename 	= $base->kcfg['basedir']."/images/style.css";
					$fd 		= fopen ($filename, "r");
					$css 		= fread ($fd, filesize ($filename));
					fclose ($fd);
					$tpl->assign('STYLE.CSS'	, $css);
				}
				else
				{
					$tpl = $base->_get_tpl('penjamin_list.html');
				}
			$this->_static_vars_penjamin($tpl,$base);
			$key = trim($this->get_var('key'));
			$ftid = $this->get_var('ftid', 0);
			$status = $this->get_var('status', 't');
			$rt = $base->dbQuery("select type_name, ftid from firm_type order by lower(type_name)");
			$tipe = $rt->getMenu2('ftid', $ftid, true, false, 0, 'class="textbox"');
			$tpl->assign(array('TIPE'	=>	$tipe,'key'	=> $key));
			$tpl->DefineDynamicBlock('penjamin');
			
			$this->info_rs($base, $tpl);

			$mod = $this->get_var('mod');
			if(strtolower($mod)=='crm_penjamin'){
				$tpl->Assign(array(
				'F_MD' => $base->getLang('none'),
				));
			}else{
				$tpl->Assign(array(
				'F_MD' => $base->getLang(''),
				));
			}
			/*ORDER BY ftid*/
			//$sql	= "SELECT a.*,(select b.type_name from firm_type b where b.ftid=a.ftid)as firm_type FROM insurance_firm a order by a.ftid";
			/*ORDEY BY ifirm_name*/
			$key = strtolower($key);
			/*
			$sql	= "SELECT a.* 
							,b.type_name as firm_type,
							c.ifirm_name AS parent_name
						FROM insurance_firm a LEFT JOIN firm_type b ON (b.ftid=a.ftid)
						LEFT JOIN insurance_firm c ON a.parent_firm=c.ifirm_id
						where 1=1";
			*/
			if($ftid!='')
			{
				$sqladd 	= " and (z.ftid={$ftid} or y.ftid={$ftid})";
				if($ftid == 6)
				{
					$com_pf = "--";
				}
				else
				{
					$com_pf = "";
				}
			}
			else
			{
				$sqladd		= "";
				$com_pf = "";
			}
			//$sqladd 	.= ($key!='')?" and ((lower(a.ifirm_name) like '%%".$key."%%') or (lower(a.addr) like '%%".$key."%%')  or (lower(a.phone_main) like '%%".$key."%%') or (lower(a.fax_main) like '%%".$key."%%') or (lower(a.contact_person) like '%%".$key."%%')  or (lower(a.addr2) like '%%".$key."%%')  or (lower(a.city_main) like '%%".$key."%%')  or (lower(a.zip_main) like '%%".$key."%%')  or (lower(a.contact_title) like '%%".$key."%%'))":"";			
			$sqladd 	.= ($key!='')?" and (((lower(z.ifirm_name) like '%%".$key."%%') or (lower(y.ifirm_name) like '%%".$key."%%'))
							--and ((lower(z.addr) like '%%".$key."%%') or (lower(y.addr) like '%%".$key."%%'))
							--and ((lower(z.phone_main) like '%%".$key."%%') or (lower(y.phone_main) like '%%".$key."%%'))
							--and ((lower(z.fax_main) like '%%".$key."%%') or (lower(y.fax_main) like '%%".$key."%%'))
							--and ((lower(z.contact_person) like '%%".$key."%%') or (lower(y.contact_person) like '%%".$key."%%')) 
							--and ((lower(z.addr) like '%%".$key."%%') or (lower(y.addr) like '%%".$key."%%'))
							)":"";

			if ($status!='x') {
				$sqladd .= "AND z.status_aktif = '".$status."'";
			}
			$sql = "SELECT z.*,y.ftid as ftid_1, y.ifirm_name as ifirm_name_1
								, y.addr as addr_1, y.phone_main as phone_main_1
								, y.fax_main as fax_main_1, y.contact_person as contact_person_1, y.ifirm_id as ifirm_id_1
								, y.firm_type as firm_type_1,y.parent_firm as parent_firm_1, z.fgid as fgid, 
																age(z.end_date, date(now())) as tgl_exp,
								(CASE WHEN y.fgid IS NULL THEN 
									z.fgid
								ELSE
									y.fgid
								END)as fgid
								, y.blacklist_description as blacklist_description_child
								, aa.name_real as user_main, z.modify_time as time_main
								, bb.name_real as user_detail, y.modify_time as time_detail
					FROM
						(
							SELECT a.ftid, a.ifirm_name, a.addr, a.phone_main
									, a.fax_main, a.contact_person, a.ifirm_id
									, b.type_name as firm_type,a.parent_firm,a.fgid, a.end_date, a.blacklist_description,a.status_aktif,a.start_date
									, a.modify_id, a.modify_time,a.ifirm_code
							FROM insurance_firm a LEFT JOIN firm_type b ON (b.ftid=a.ftid)
							{$com_pf} --where COALESCE(a.parent_firm,0) = 0
						) z LEFT JOIN
						(
							SELECT a.ftid, a.ifirm_name, a.addr, a.phone_main
									, a.fax_main, a.contact_person, a.ifirm_id
									, b.type_name as firm_type,a.parent_firm,a.fgid, a.blacklist_description ,a.status_aktif,a.start_date
									, a.modify_id, a.modify_time,a.ifirm_code
							FROM insurance_firm a LEFT JOIN firm_type b ON (b.ftid=a.ftid)
							{$com_pf} where COALESCE(a.parent_firm,0) <> 0
						) y ON z.ifirm_id=y.parent_firm 
						LEFT JOIN person aa ON z.modify_id = aa.pid
						LEFT JOIN person bb ON y.modify_id = bb.pid					
					WHERE 1=1 $sqladd
					ORDER BY z.ifirm_name, y.ifirm_name
					";
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
			
			$p = new TeraNavbar($base);
			$base->kcfg['maxnum'] = 30;
			//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			if ($xls == 't'){
								$rs = $base->dbquery($sql); //ngga ada paging
						}else{
								$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
						}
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
			
			$num = $this->Q['row']*($base->kcfg['maxnum']);			
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('penjamin','');
			}
			$parent_name = '';
			
			while(!$rs->EOF)
			{
					$red = '';
								if(eregi('-', $rs->fields['tgl_exp']) || eregi('00:00:00', $rs->fields['tgl_exp'])) $red = '#f67575';

				$styblacklist = '';
																if($rs->fields['blacklist_description']) $styblacklist = 'orange';

																$styblacklist_child = '';
																if($rs->fields['blacklist_description_child']) $styblacklist_child = 'orange';
										
				$fgid_2=$rs->fields['fgid'];
				if(empty($fgid_2))
					$fgid=1;
				else
					$fgid=$fgid_2;
				
				$sq_firm="SELECT A.fgname FROM firm_group A WHERE A.fgid='$fgid'";
								
				$nama_fgid=$base->dbGetOne($sq_firm);
							
				if($parent_name!=$rs->fields['ifirm_name']) 
				{
					$parent_name=$rs->fields['ifirm_name'];
					$tpl->assignDynamic('penjamin',array(
												'SID'   			=> 	MYSID,
												'VNO' 				=>	$no+$num,
												'VTARIF_GROUP'		=>  $nama_fgid,
												'VFIRM_TYPE'		=>	$rs->fields['firm_type'],
												'VFTID'				=>	$rs->fields['ftid'],
												'VFIRM_NAME' 		=>	$rs->fields['ifirm_name'],
												'VIFIRM_CODE'		=> $rs->fields['ifirm_code'],
												'VFIRM_ANAK'		=>	'',
												'VADDR'				=>	$rs->fields['addr'],
												'VPHONE_MAIN'		=>	$rs->fields['phone_main'],
												'VFAX_MAIN'			=>	$rs->fields['fax_main'],	
												'VCONTACT_PERSON' 	=>	$rs->fields['contact_person'], 
												'EDIT'				=>	$base->getLang('Edit'),
												'HAPUS'				=>	$base->getLang('Delete'),
												'VIFIRM_ID'			=>	$rs->fields['ifirm_id'],
												'SDATE'			=>	date('d-m-Y',strtotime($rs->fields['start_date'])),
												'EDATE'			=>	date('d-m-Y',strtotime($rs->fields['end_date'])),
																								 'red'   			=> $red,
																								 'nonaktif'   			=> $rs->fields['status_aktif'] == 't' ? '' : '#ec4646',
												'styblacklist'          => $styblacklist,
																								'titleblacklist'        => $rs->fields['blacklist_description'],
																								'VRIWAYATUSER'		=> $rs->fields['user_main'],
																								'VRIWAYATTIME'		=> $dp->dbtstamp2stringlong($rs->fields['time_main']),
											));				
					$tpl->parseConcatDynamic('penjamin');
					$no++;
					if($rs->fields['firm_type_1']!='') {
					$tpl->assignDynamic('penjamin',array(
																	'SID'   			=> 	MYSID,
												'VNO' 				=>	$no+$num,
												'VTARIF_GROUP'		=>  $nama_fgid,
												'VFIRM_TYPE'		=>	$rs->fields['firm_type_1'],
												'VFTID'				=>	$rs->fields['ftid_1'],
												'VFIRM_NAME' 		=>	'',
												'VFIRM_ANAK'		=>	"&nbsp;&nbsp;&nbsp;*&nbsp;&nbsp;".$rs->fields['ifirm_name_1'],
												'VIFIRM_CODE'   => $rs->fields['ifirm_code'],
												'VADDR'				=>	$rs->fields['addr_1'],
												'VPHONE_MAIN'		=>	$rs->fields['phone_main_1'],
												'VFAX_MAIN'			=>	$rs->fields['fax_main_1'],	
												'VCONTACT_PERSON' 	=>	$rs->fields['contact_person_1'], 
												'EDIT'				=>	$base->getLang('Edit'),
												'HAPUS'				=>	$base->getLang('Delete'),
												'VIFIRM_ID'			=>	$rs->fields['ifirm_id_1'],
																								 'red'   			=> $red,
																								 'nonaktif'   			=> $rs->fields['status_aktif'] == 't' ? '' : '#ec4646',
												 'titleblacklist'        => $rs->fields['blacklist_description_child'],
												'styblacklist'          => $styblacklist_child,
																								'VRIWAYATUSER'		=> $rs->fields['user_detail'],
																								'VRIWAYATTIME'		=> $dp->dbtstamp2stringlong($rs->fields['time_detail']),
											));
					$tpl->parseConcatDynamic('penjamin');
					$no++;
					}
				}
				else
				{
					$tpl->assignDynamic('penjamin',array(
																	'SID'   			=> 	MYSID,
												'VNO' 				=>	$no+$num,
												'VTARIF_GROUP'		=>  $nama_firm,
												'VFIRM_TYPE'		=>	$rs->fields['firm_type_1'],
												'VFTID'				=>	$rs->fields['ftid_1'],
												'VFIRM_NAME' 		=>	'',
												'VFIRM_ANAK'		=>	"&nbsp;&nbsp;&nbsp;*&nbsp;&nbsp;".$rs->fields['ifirm_name_1'],
												'VADDR'				=>	$rs->fields['addr_1'],
												'VPHONE_MAIN'		=>	$rs->fields['phone_main_1'],
												'VFAX_MAIN'			=>	$rs->fields['fax_main_1'],	
												'VCONTACT_PERSON' 	=>	$rs->fields['contact_person_1'], 
												'EDIT'				=>	$base->getLang('Edit'),
												'HAPUS'				=>	$base->getLang('Delete'),
												'VIFIRM_ID'			=>	$rs->fields['ifirm_id_1'],
																								 'red'   			=> $red,
												'titleblacklist'        => $rs->fields['blacklist_description'],
												'styblacklist'          => $styblacklist,
																								'VRIWAYATUSER'		=> $rs->fields['user_detail'],
																								'VRIWAYATTIME'		=> $dp->dbtstamp2stringlong($rs->fields['time_detail']),
											));
					$tpl->parseConcatDynamic('penjamin');
					$no++;
				}			
				$rs->moveNext();
				
			}
			
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}

			$rst = $base->dbQuery("SELECT 'All','x' UNION ALL SELECT 'Aktif','t' UNION ALL SELECT 'Nonaktif','f'");
			$CBSTATUS =  $rst->getMenu2('status',$status,true,false,0, 'id="status" class="textbox"');
						 $tpl->assign(array(
			 'mod'	=> $mod,
			'Hapus'=>	$base->getLang('Hapus'),
			'Hapus_Data_Penjamin_ini'=>	$base->getLang('Hapus Data Penjamin'),
			'Penjaminan_layanan'=>	$base->getLang('Penjaminan Layanan'),
						'SID'   			=> 	MYSID,
						'Keyword'           => $base->getLang('Keyword'),
						'CBSTATUS'			=> $CBSTATUS,
			));
			

			$this->tpl = $tpl;
		}/*}}}*/

		function sub_list_insurance($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('list_insurance.html');
			$tpl->defineDynamicBlock('row');
			$ifirmname = $this->get_var('ifirmname');

			$sql = "SELECT ifirm_id, ifirm_name FROM insurance_firm WHERE UPPER(ifirm_name) LIKE UPPER('%{$ifirmname}%') ORDER BY UPPER(ifirm_name)";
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
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="2">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
			}

			while(!$rs->EOF) 
			{
				$tpl->assignDynamic('row', $rs->fields);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$tpl->assign(array(
				'ifirmname' => $ifirmname,
				'sid'				=> MYSID,
			));

			$this->tpl = $tpl;
		}/*}}}*/


	// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
	//-- List data hasil integrasi Salesforce (mst_insurance / mst_coorporate_insurance) --//
	function sub_penjamin_verifikasi_list($base)/*{{{*/
	{
		# if($this->S['userdata']->pid == 1) $base->db->debug = 1;

		$excel = $this->get_var('is_excel', '', 'txt');
		if($excel == 't')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=monitoring_salesforce.xls');
			$tpl = $base->_get_tpl('penjamin_verifikasi_list_excel.html');
			$this->no_format_money = true;
		}
		else
		{
			$tpl = $base->_get_tpl('penjamin_verifikasi_list.html');
		}
		
		$this->_static_vars_penjamin($tpl,$base);

		$mod                = $this->get_var('mod');
		$key                = trim($this->get_var('key', '', 'txt'));
		// get_var() tidak bisa bedakan "belum pernah difilter" vs "user pilih Semua" (sama-sama kosong),
		// jadi cek langsung ke $this->Q: kalau param belum pernah dikirim sama sekali -> default 'f' (Belum Dimapping),
		// kalau sudah dikirim (meski isinya '' krn user pilih Semua) -> hormati pilihan user apa adanya
		$status_verifikasi = isset($this->Q['status_verifikasi']) ? $this->Q['status_verifikasi'] : 'f';
		$tipe_penjamin      = $this->get_var('tipe_penjamin', '', 'txt');
		$tgl1               = $this->get_var('tgl1', date('d-m-Y'), 'txt');
		$tgl2               = $this->get_var('tgl2', date('d-m-Y'), 'txt');

		$rs_status = $base->dbquery("
			SELECT 'Semua' AS nama, '' AS id
			UNION ALL SELECT 'Sudah Dimapping', 't'
			UNION ALL SELECT 'Belum Dimapping', 'f'
		");
		$cb_status_verifikasi = $rs_status->getMenu2('status_verifikasi', $status_verifikasi, false, false, 0, 'class="textbox"');

		$rs_tipe = $base->dbquery("
			SELECT 'Semua' AS nama, '' AS id
			UNION ALL SELECT 'Perusahaan', 'PERUSAHAAN'
			UNION ALL SELECT 'Corporate Insurance', 'CORPORATE_INSURANCE'
		");
		$cb_tipe_penjamin = $rs_tipe->getMenu2('tipe_penjamin', $tipe_penjamin, false, false, 0, 'class="textbox"');

		// "Sudah Dimapping" untuk mst_insurance dicek ke insurance_firm.insurance_coorporate,
		// untuk mst_coorporate_insurance dicek ke insurance_corporate_rel.corporate_ifirm_id
		$where = "WHERE b.code IN ('CORPORATE_INSURANCE', 'PERUSAHAAN')";
		if($key != '') $where .= " AND lower(a.nama) LIKE '%" . strtolower($key) . "%'";
		if($status_verifikasi == 't') $where .= " AND d.mcid IS NOT NULL";
		elseif($status_verifikasi == 'f') $where .= " AND d.mcid IS NULL";
		if($tipe_penjamin != '') $where .= " AND b.code = '".addslashes($tipe_penjamin)."'";
		if($tgl1 != '' && $tgl2 != '') $where .= " AND date(a.create_time) BETWEEN date('$tgl1') AND date('$tgl2')";

		$sql = "SELECT a.nama, a.alamat AS address, a.telp AS phone_number, a.create_time
			,(CASE WHEN d.mcid IS NULL THEN false ELSE true END) AS sudah_mapping
			,d.coorporate_name AS mapped_names
			,b.deptname AS tipe, p_mapping.name_real as user_mapping
		FROM perujuk_luar a
		JOIN referrer_dept b ON b.rdid = a.tipe_perujuk
		LEFT JOIN perujuk_luar_perusahaan_relasi c ON c.plid = a.plid
		LEFT JOIN mst_coorporate_insurance d ON d.mcid = c.mcid
		LEFT JOIN person as p_mapping ON p_mapping.pid = c.create_id
		{$where}";
		$rs = $base->dbquery($sql);

		$tpl->defineDynamicBlock('row');

		if($rs->EOF) $tpl->assign('row', '');

		$no = 1;
		while(!$rs->EOF)
		{
			$vstatus = ($rs->fields['sudah_mapping'] == 't')
				? '<span style="color:green;">' . $base->getLang('Sudah Dimapping') . '</span>'
				: '<span style="color:red;">' . $base->getLang('Belum Dimapping') . '</span>';

			$vtipe = $rs->fields['tipe'];

			$tpl->assignDynamic('row', array(
				'VNO'          => $no++,
				'VNAMA'        => $rs->fields['nama'],
				'VTIPE'        => $vtipe,
				'VALAMAT'      => $rs->fields['address'],
				'VPHONE'       => $rs->fields['phone_number'],
				'VMAPPED_NAMES'=> $rs->fields['mapped_names'],
				'VCREATE_TIME' => $rs->fields['create_time'],
				'VUSER_MAPPING'=> $rs->fields['user_mapping'],
				'VSTATUS'      => $vstatus,
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'mod'                            => $mod,
			'TITLE_PENJAMIN_VERIFIKASI_LIST' => $base->getLang('Monitoring Perusahaan Dan Corporate Insurance (Salesforce)'),
			'LABEL_TANGGAL_INPUT'            => $base->getLang('Tanggal Input'),
			'LABEL_STATUS_VERIFIKASI'        => $base->getLang('Status Mapping'),
			'LABEL_USER_MAPPING'		 => $base->getLang('User Mapping'),
			'LABEL_TIPE_PENJAMIN'            => $base->getLang('Tipe'),
			'LABEL_NAMA'                     => $base->getLang('Nama'),
			'LABEL_ALAMAT'                   => $base->getLang('Alamat'),
			'LABEL_PHONE'                    => $base->getLang('No. Telepon'),
			'LABEL_MAPPED_NAMES'             => $base->getLang('Dimapping ke Penjamin'),
			'CBSTATUS_VERIFIKASI'            => $cb_status_verifikasi,
			'CBTIPE_PENJAMIN'                => $cb_tipe_penjamin,
			'key'                            => $key,
			'tgl1'                           => $tgl1,
			'tgl2'                           => $tgl2,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	//-- Cek apakah user (langsung atau lewat group) punya akses ke asmid tertentu, dipakai buat notifikasi post-login --//
	//-- pola sama dengan yang dipakai mainmenu.inc.php buat filter menu berdasar permission user --//
	function _has_akses_asmid($base, $asmid)/*{{{*/
	{
		if(!$asmid) return false;
		if($_SESSION['userdata']->is_admin == 't') return true;

		if(is_array($_SESSION['userdata']->group_permission)){
			foreach($_SESSION['userdata']->group_permission as $v){
				if(is_array($v) && in_array($asmid, $v)) return true;
			}
		}

		if(is_array($_SESSION['userdata']->permission)){
			foreach($_SESSION['userdata']->permission as $v){
				if(is_array($v) && in_array($asmid, $v)) return true;
			}
		}

		return false;
	}/*}}}*/

	//-- JSON check: dipanggil via fetch dari index.html tiap kali shell utama kebuka (termasuk pas selesai login) --//
	function sub_cek_unmapped_penjamin($base)/*{{{*/
	{
		// notifikasi cuma muncul kalau user punya akses ke halaman monitoring (mod=penjamin&cmd=penjamin_verifikasi_list)
		$asmid_monitoring = $base->dbGetOne("SELECT asmid FROM appsubmodule WHERE modname = 'penjamin' AND varname = 'cmd' AND varvalue = 'cmd=penjamin_verifikasi_list'");
		if(!$this->_has_akses_asmid($base, $asmid_monitoring)){
			header('Content-Type: application/json');
			die(json_encode(array('count' => 0)));
		}

		$count = $base->dbGetOne("
			SELECT COUNT(*) FROM (
				SELECT a.mid AS id
				FROM mst_insurance a
				WHERE NOT EXISTS(SELECT 1 FROM insurance_firm f WHERE f.insurance_coorporate = a.mid)
				UNION ALL
				SELECT a.mcid AS id
				FROM mst_coorporate_insurance a
				WHERE NOT EXISTS(SELECT 1 FROM insurance_corporate_rel r WHERE r.corporate_ifirm_id = a.mcid)
			) x
		");

		header('Content-Type: application/json');
		die(json_encode(array('count' => intval($count))));
	}/*}}}*/

	//-- Popup notifikasi jumlah data yang belum di-mapping, muncul via check_unmapped_penjamin() di index.html --//
	function sub_notif_unmapped_penjamin($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('penjamin_unmapped_alert.html');
		$count = @intval($this->get_var('count'));

		$tpl->assign(array(
			'TITLE'    => $base->getLang('Notifikasi Data Penjamin'),
			'MESSAGE'  => sprintf($base->getLang('Terdapat %d data Insurance / Corporate Insurance yang belum di-mapping ke Penjamin.'), $count),
			'BTN_LABEL'=> $base->getLang('Lihat Monitoring'),
			'Tutup'    => $base->getLang('Tutup'),
			'SID'      => MYSID,
		));

		$this->tpl = $tpl;
	}/*}}}*/
	// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

	//-- List penjamin add/edit form --//
	function sub_penjamin_add($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid == 1) $base->db->debug=true;

		$is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");

		if ($is_config_tpa == 't') {
			$tpl = $base->_get_tpl('penjamin_add_new.html');
		} else {
			$tpl = $base->_get_tpl('penjamin_add.html');
		}
		
		$ifirm_id=@intval($this->get_var('ifirm_id'));
		$ftid=@intval($this->get_var('ftid'));
		$gmtid = $this->get_var('gmtid_payment');
		$gmtid2 = $this->get_var('gmtid_um');
		$sql = "select * from insurance_firm a,firm_type b where a.ftid=b.ftid AND a.ifirm_id='$ifirm_id' order by a.ifirm_name";
		$rs  = $base->dbquery($sql);

		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
		// prefill data dari insurance_firm_verification saat create baru dari hasil verifikasi Salesforce
		$ifvid = @intval($this->get_var('ifvid'));
		$ifv = array();
		if($ifvid > 0 && $ifirm_id == 0){
			$rs_ifv = $base->dbquery("SELECT * FROM insurance_firm_verification WHERE ifvid = $ifvid");
			if(!$rs_ifv->EOF) $ifv = $rs_ifv->fields;
		}
		if(!empty($ifv) && $ftid == 0) $ftid = @intval($ifv['ftid']);
		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

		$coaid_bank = $this->get_var('coaid_bank',$rs->fields['coaid_bank']);
		$tpa_id   = $this->get_var('tpa_id',   (!empty($ifv) ? $ifv['tpa_id'] : $rs->fields['tpa_id']),   'int');
		$type_tpa = $this->get_var('type_tpa', (!empty($ifv) ? $ifv['type_tpa'] : $rs->fields['type_tpa']), 'txt');
		$is_cob   = $this->get_var('is_cob',   (!empty($ifv) ? ($ifv['is_cob'] == 't' ? 1 : 2) : ($rs->fields['is_cob'] == 't' ? 1 : 2)),   'txt');
		$type_cob = $this->get_var('type_cob', (!empty($ifv) ? $ifv['type_cob'] : $rs->fields['type_cob']), 'txt');
		$sales_type = $this->get_var('sales_type', $rs->fields['stid'], 'txt');

		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
		$is_gl  = $this->get_var('is_gl',  (!empty($ifv) ? $ifv['gl']  : $rs->fields['is_gl']),  'txt');
		$is_ba  = $this->get_var('is_ba',  (!empty($ifv) ? $ifv['ba']  : $rs->fields['is_ba']),  'txt');
		$is_pks = $this->get_var('is_pks', (!empty($ifv) ? $ifv['pks'] : $rs->fields['is_pks']), 'txt');
		$is_gl_checked  = ($is_gl == 't')  ? 'checked' : '';
		$is_ba_checked  = ($is_ba == 't')  ? 'checked' : '';
		$is_pks_checked = ($is_pks == 't') ? 'checked' : '';
		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

		// S: Asuransi TPA
		$insurance_coorporate_raw    = $rs->fields['insurance_coorporate'];
		$insurance_coorporate_source = $rs->fields['insurance_coorporate_source'];

		// Encode kembali supaya cocok dengan value di dropdown
		$insurance_tpa_default = '';
		if ($insurance_coorporate_raw != '') {
			$prefix = ($insurance_coorporate_source == 'master_asuransi') ? 'MA_' : 'IF_';
			$insurance_tpa_default = $prefix . $insurance_coorporate_raw;
		}
		$insurance_tpa = $this->get_var('insurance_tpa', $insurance_tpa_default, 'txt');
		// E: Asuransi TPA


		// S: Coorporate Insurance
		$addCorporate = '';

		if($ifirm_id > 0)
		{
			$rsCorp = $base->dbQuery("
				SELECT a.corporate_ifirm_id,
					a.corporate_source,
					b.coorporate_name
				FROM insurance_corporate_rel a
				JOIN mst_coorporate_insurance b
					ON a.corporate_ifirm_id = b.mcid
				WHERE a.ifirm_id = {$ifirm_id}
				AND (a.corporate_source = 'mst_coorporate' OR a.corporate_source IS NULL)");

			while(!$rsCorp->EOF)
			{
				$source  = $rsCorp->fields['corporate_source'];
				$raw_id  = $rsCorp->fields['corporate_ifirm_id'];
				$prefix  = ($source == 'insurance_firm') ? 'IF_' : 'MC_';
				$id      = $prefix . $raw_id; // encode supaya cocok dengan value di tabel
				$name    = addslashes($rsCorp->fields['coorporate_name']);

				$addCorporate .= "addCorporate('$id','$name');";
				$rsCorp->moveNext();
			}
		}

		$tpl->assign('addCorporate',$addCorporate);

		// E: Coorporate insurance


		
	if($ifirm_id != '') $tpl->assign('IS_EDIT', '1');
	// ==================== BEGIN FIRM GROUP ===================== //
		
		$sq_trf="SELECT A.fgname,A.fgid FROM firm_group A";
		$rs_trf=$base->dbquery($sq_trf);
			
		$rs_trf2=$rs_trf->getmenu2('id_firm',$this->get_var('id_firm',$rs->fields['fgid']),false,false,0,'class=\"textbox\"');
		$tpl->assign('VTARIF_GROUP',$rs_trf2);
		
	// ==================== END FIRM GROUP ======================== //

		$is_jmn_kar0=($rs->fields['is_penjamin_karyawan_rs']=='f')?'':'checked';
		$is_jmn_kar1=($rs->fields['is_penjamin_karyawan_rs']=='t')?'':'checked';
		
	
		if($ifirm_id != '')
		{
			$id = $ifirm_id;
			$vedit = 'edit';
			$ftid = @intval($rs->fields['ftid']);
			$href = "penjamin&cmd=penjamin_act";
			$is_jmn0=($rs->fields['is_penjamin']=='f')?'':'checked';
			$is_jmn1=($rs->fields['is_penjamin']=='t')?'':'checked';
			$disb_firm_parent=$jmn=($rs->fields['is_penjamin']=='f')?'':' disabled';
			if($rs->fields['is_cc']=='t')$disb_firm_parent=$jmn=$is_jmn0=$is_jmn1='disabled';
		//add icep
			$is_otc1 = ($rs->fields['allow_otc']=='t')?'checked':'';
		$is_otc0 = ($rs->fields['allow_otc']=='t')?'':'checked';
		}
		else
		{
			$id = '';
			$vedit = 'add';
			$href = "penjamin&cmd=penjamin_edit";
			$jnm=$is_jmn0=$is_jmn1='';
		//add icep
			$is_otc1 = '';
		$is_otc0 = '';
		}
		$this->_static_vars_penjamin($tpl,$base);

		$this->_dynamic_vars_penjamin($tpl,$base,$rs);

		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
		if(!empty($ifv)){
			$tpl->assign(array(
				'VFIRM_NAME'  => $ifv['ifirm_name'],
				'VADDR_EMAIL' => $ifv['addr_email'],
				'VPHONE_MAIN' => $ifv['phone_main'],
			));
		}
		// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

		$tpl->defineDynamicBlock('row');

		if (!$rs->EOF)
		{
			$sql2 = "SELECT * FROM insurance_firm_files WHERE ifirm_id = $ifirm_id ORDER BY iffid";
			$rss = $base->dbQuery($sql2);

			if ($rss->EOF)
				$tpl->assign('row', '');

			$no = 1;
			while (!$rss->EOF)
			{
				//$pdf_href = $this->_get_mou_file($rss->fields['filename']);
				$pdf_href = 'pdf/' . $rss->fields['filename'];
			
				$tpl->assignDynamic('row', array(
					'VNO'			=> $no++,
					'VIFFID'		=> $rss->fields['iffid'],
					'VNAMA_FILE'	=> $rss->fields['filename'],
					'VURL_PDF'		=> $pdf_href,
				));

				$tpl->parseConcatDynamic('row');
				$rss->MoveNext();
			}
		}
		else $tpl->assign('row', '');
		
		/**pau ga ada gl_master_trans lagi ...
		if($gmtid=='')$gmtid = $rs->fields['gmtid_payment'];
		if($gmtid2=='')$gmtid2 = $rs->fields['gmtid_um'];
		$kode_trans=$base->dbquery("select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode");
		$kode_trans2=$base->dbquery("select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode");
		*/
		$coaid_rs = $base->dbquery("select (coacode||' '||coaname) as name,coaid as id from gl_coa WHERE allow_post='t' AND default_account='B_ASSET_ACCT' AND coatid=1 UNION ALL
									select (coacode||' '||coaname) as name,coaid as id from gl_coa WHERE allow_post='t' AND coacode='559205'
									order by name");
		
		$rs_type = $base->dbquery("select type_name,ftid from firm_type order by ftid");
		$rs_parent = $base->dbquery("SELECT a.ifirm_name,a.ifirm_id FROM insurance_firm a,firm_type b 
				WHERE a.ftid=b.ftid AND b.is_cc='f' AND a.is_penjamin='t' ORDER BY a.ifirm_id");
	//start coding icep    
		$sq_kb = "SELECT 'PA' as nama, 'PA' as kode
				UNION ALL
				SELECT 'PB' as nama, 'PB' as kode
				UNION ALL
				SELECT 'ASKES Sosial' as nama, 'ASKES Sosial' as kode
				UNION ALL
				SELECT 'ASKES Inhealth' as nama, 'ASKES Inhealth' as kode
				UNION ALL
				SELECT 'JAMSOSTEK' as nama, 'JAMSOSTEK' as kode
				UNION ALL
				SELECT 'PAK' as nama, 'PAK' as kode
				UNION ALL
				SELECT 'JPK MS (Medan Sehat)' as nama, 'JPK MS' as kode
				UNION ALL
				SELECT 'JKA (Jaminan Kesehatan Aceh)' as nama, 'JKA' as kode
				UNION ALL
				SELECT 'LAINNYA' as nama, 'LAINNYA' as kode";
	$rs_kb = $base->dbquery($sq_kb);
	$VKRITERIA_BAYAR = $rs_kb->getmenu2('kriteria_pembayaran',$this->get_var('kriteria_pembayaran',$rs->fields['kriteria_pembayaran']),true,false,0,'class=\"textbox\"');
	if(($is_otc0 == '')&&($is_otc1 == '')) $is_otc0 = 'checked';
		$sql_insurance 		="select bank_account, bank_account_atas_nama, nomor_rekening_a_r, cabang from insurance_firm where ifirm_id='$ifirm_id'";
		$rs_insurance		=$base->dbquery($sql_insurance);
		if// jik data di insurance_firm terisi, maka data ambil dari insirance_firm
	(
		($rs_insurance->fields['bank_account'] !='') || ($rs_insurance->fields['bank_account_atas_nama'] !='') 
		|| ($rs_insurance->fields['nomor_rekening_a_r'] !='') || ($rs_insurance->fields['cabang'] !='')
	)
	{
		$sql_configs1	=$rs_insurance->fields['bank_account'];
		$sql_configs2	=$rs_insurance->fields['bank_account_atas_nama'];
		$sql_configs3	=$rs_insurance->fields['nomor_rekening_a_r'];
		$sql_configs4	=$rs_insurance->fields['cabang'];
				$color          = '';
	}
	else //jika data di insurance_firm kosong, maka defaultnya di ambil dari configs_rs
	{
		$sql_configs1	=$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bank_account'");
		$sql_configs2	=$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ar_company_rek'");
		$sql_configs3	=$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bank_transfer'");
		$sql_configs4	=$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bank_branch'");
				$color          = 'style="background-color: wheat;"';
	}
		// end coding icep
	 
	$sql_duedate="SELECT '1 Week' as ket,1 as id UNION ALL SELECT '2 Week' as ket,2 as id UNION ALL SELECT '3 Week' as ket,3 as id UNION ALL SELECT '4 Week' as ket,4 as id UNION ALL
					SELECT '5 Week' as ket,5 as id UNION ALL SELECT '6 Week' as ket,6 as id UNION ALL SELECT '7 Week' as ket,7 as id UNION ALL SELECT '8 Week' as ket,8 as id UNION ALL
					SELECT '9 Week' as ket,9 as id UNION ALL SELECT '10 Week' as ket,10 as id UNION ALL SELECT '11 Week' as ket,11 as id UNION ALL SELECT '12 Week' as ket,12 as id 
					";
	$rs_duedate = $base->dbQuery($sql_duedate);
	
	$cbdue_date = $rs_duedate->getmenu2('due_date',$rs->fields['due_date'],true,false,0,' class="textbox" id="due_date"');

		$addItem = ''; //$disb_firm_parent = 'disabled=""';
		if($ifirm_id > 0) {
			$rs_parent_firm = $base->dbQuery("SELECT a.ifirm_parent, b.ifirm_name FROM insurance_parent a, insurance_firm b WHERE a.ifirm_parent=b.ifirm_id AND a.ifirm_id={$ifirm_id}");
			$my_parent_firm = array();
			while(!$rs_parent_firm->EOF) {
				$my_parent_firm[] = $rs_parent_firm->fields['ifirm_parent'];
				$addItem .= 'addItem('.$rs_parent_firm->fields['ifirm_parent'].',\''.$rs_parent_firm->fields['ifirm_name'].'\');';
				$rs_parent_firm->moveNext();
			}
			// $disb_firm_parent = '';
		}


	$mst_tpa = $base->dbquery("SELECT tpa_name as name, mtid as id FROM mst_tpa WHERE is_status='t' order by name");	

	$type_tpa_rs = $base->dbquery("SELECT 'TPA' as tpa_name, 1 as id UNION ALL
								SELECT 'ASO' as tpa_name, 2 as id UNION ALL
								SELECT 'Non TPA/ASO' as tpa_name, 3 as id ORDER BY id");

	$cob_rs = $base->dbquery("SELECT 'COB' as cob_name, 1 as id UNION ALL
								SELECT 'Non COB' as cob_name, 2 as id ORDER BY id");

	$cob_type_rs = $base->dbquery("SELECT 'COB Full Cover' as cob_type_name, 1 as id UNION ALL
								SELECT 'COB Partial' as cob_type_name, 2 as id ORDER BY id");


	$insurance_tpa_rs = $base->dbquery("SELECT insurance_name AS name, 'MA_' || mid AS id 
		FROM mst_insurance 
		WHERE is_status = 't'
		ORDER BY name
	");
	$cbinsurance_tpa = $insurance_tpa_rs->getmenu2('insurance_tpa', $insurance_tpa, true, false, 0, 'class=textbox id="insurance_tpa"');

	 
		$tpl->assign(array(
			
		'VFIRM_TYPE'=>$rs_type->getmenu2('ftid',$ftid,true,false,0,'class="textbox" id="ftid"'),
		//'VPARENT_FIRM'=>$rs_parent->getmenu2('parent_firm',$rs->fields['parent_firm'],true,true,0,'class="textbox" id="parent_id"'.$jmn), //edit by icep
		'VPARENT_FIRM'=>$rs_parent->getmenu2('parent_firm',$my_parent_firm,true,true,0,'class="textbox" id="parent_id"'.$jmn), //edit by icep
		'VIFIRM_ID'=>$id,
		'VIFVID'=>$ifvid,
		'IS_GL_CHECKED'=>$is_gl_checked,
		'IS_BA_CHECKED'=>$is_ba_checked,
		'IS_PKS_CHECKED'=>$is_pks_checked,
		'VEDIT' =>$vedit,
		//'VKODE_TRANS'=>$kode_trans->getmenu2('gmtid_payment',$gmtid,true,false,0,'class=textbox'),
		//'VKODE_TRANS2'=>$kode_trans2->getmenu2('gmtid_um',$gmtid2,true,false,0,'class=textbox'),
		'VBANK'=>$coaid_rs->getmenu2('coaid_bank',$coaid_bank,true,false,0,'class=textbox'),
		'HREF' => $href,
		'IS_JMN0'=>$is_jmn0,
		'IS_JMN1'=>$is_jmn1,
		'IS_JMN_KAR0'=>$is_jmn_kar0,
		'IS_JMN_KAR1'=>$is_jmn_kar1,
		'VDEFAULT_DISCOUNT'	=> $rs->fields['default_discount'],
		'VPENGALI_HARGA_OBAT'	=> $rs->fields['pengali_harga_obat'],
		'START_DATE' => $base->getLang('Mulai Kerjasama'),
		'END_DATE' => $base->getLang('Akhir Kerjasama'),
		'Tutup' => $base->getLang('Tutup'),
		
	'VDUE_DATE'			=> $cbdue_date,
	'DUE_DATE'	=> $base->getLang('Due Date'),
	//coding icep
		'Bank Account (A/R)' 		=> $base->getLang('Bank Account (A/R)'),
		'Bank Account Atas Nama' 	=> $base->getLang('Bank Account Atas Nama'),
	'Nomor Rekening (A/R)' 		=> $base->getLang('Nomor Rekening (A/R)'),
	'Cabang' 					=> $base->getLang('Bank Cabang'),
		'Menjamin Pasien OTC'       => $base->getLang('Menjamin Pasien OTC'),
		'KRITERIA_BAYAR'            => $base->getLang('Kriteria Pembayaran'),
		'VKRITERIA_BAYAR'	        => $VKRITERIA_BAYAR,
		'IS_OTC1'                   => $is_otc1,
		'IS_OTC0'                   => $is_otc0,
		'VBANK_ACCOUNT' 	=>$sql_configs1,
	'VBANK_ACCOUNT_AN' 	=>$sql_configs2,
	'VBANK_NO_REK' 		=>$sql_configs3,
	'VCABANG' 			=>$sql_configs4,
		'color'             => $color,
		'parent_id'         => $rs->fields['parent_firm'], // add icep 200412
		'perusahaan_sudah_ada'  => $base->getLang('Nama Perusahaan Penjamin Sudah Digunakan, Silakan Ganti Nama atau jadikan "Tidak Termasuk Penjamin"'), //add icep 290612
		'addItem' => $addItem,
		'disb_firm_parent' => $disb_firm_parent,
		'VMST_TPA'=>$mst_tpa->getmenu2('tpa_id',$tpa_id,true,false,0,'class=textbox'),
		'VTYPE_TPA'=>$type_tpa_rs->getmenu2('type_tpa',$type_tpa,true,false,0,'class=textbox id="type_tpa"'),
		'VCOB'=>$cob_rs->getmenu2('is_cob',$is_cob,true,false,0,'class=textbox id="is_cob"'),
		'VTYPECOB'=>$cob_type_rs->getmenu2('type_cob',$type_cob,true,false,0,'class=textbox id="type_cob"'),
		'VCBSALES_TYPE' => $cb_sales,
		'VCBINSURANCE_TPA' => $cbinsurance_tpa,
		));
					

		if ($this->errmsg != "" )
		{
			$tpl->assign('ERRORMSG', $this->errmsg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}

	
		$this->tpl = $tpl;
		}/*}}}*/

		function sub_check_corporate_used($base)
{
    header('Content-Type: application/json');

    $corporate_id = isset($_POST['corporate_id']) ? trim($_POST['corporate_id']) : '';

    if ($corporate_id === '') {
        echo json_encode(['used' => false, 'count' => 0, 'corp_name' => '']);
        exit;
    }

    if (strpos($corporate_id, 'MC_') === 0) {
        $raw_id = (int) substr($corporate_id, 3);

        $rsName = $base->dbQuery("
            SELECT coorporate_name
            FROM mst_coorporate_insurance
            WHERE mcid = {$raw_id}
        ");
        $corp_name = !$rsName->EOF ? $rsName->fields['coorporate_name'] : '';

        $rsCheck = $base->dbQuery("
            SELECT COUNT(*) AS total
            FROM regpatient
            WHERE coorperate_id = {$raw_id}
        ");

    } elseif (strpos($corporate_id, 'IF_') === 0) {
        $raw_id = (int) substr($corporate_id, 3);

        $rsName = $base->dbQuery("
            SELECT ifirm_name
            FROM insurance_firm
            WHERE ifirm_id = {$raw_id}
        ");
        $corp_name = !$rsName->EOF ? $rsName->fields['ifirm_name'] : '';

        $rsCheck = $base->dbQuery("
            SELECT COUNT(*) AS total
            FROM regpatient
            WHERE coorperate_id = {$raw_id}
        ");

    } else {
        echo json_encode(['used' => false, 'count' => 0, 'corp_name' => '']);
        exit;
    }

    $count = (int) $rsCheck->fields['total'];

    echo json_encode([
        'used'      => $count > 0,
        'count'     => $count,
        'corp_name' => $corp_name,
    ]);
    exit;
}

	function sub_penjamin_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		if($_SESSION['userdata']->pid == 1) $base->db->debug=true;

		$ifirm_id = @intval($this->get_var('ifirm_id'));
		$ftid = @intval($this->get_var('ftid'));
		$act = $this->get_var('act');
		$id_firm=$this->get_var('id_firm');
		$due_date = $this->get_var('due_date');
			
		//print 'Hasil  : ';
		//die($id_firm);
		$record = array();
		foreach($this->P as $k => $v)
		{
			if($k=="parent_firm" && $v=="") $k = NULL;
			$record[$k] = $v ;
		}
		
		if($this->get_var('cooperation_type')) $record['cooperation_type'] = implode('::', $this->get_var('cooperation_type'));		
		$record['default_discount'] = str_replace(",",".",$record['default_discount']);
		$record['pengali_harga_obat'] = str_replace(",",".",$record['pengali_harga_obat']);
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['modify_time'] = time();
		//$record['frepay_value'] = '';
		$record['fdiscount_value'] = '';
		$record['ftid'] = $ftid;
		$record['fgid']=$id_firm;
		$record['tempo_lead'] = $this->get_var('jatuh_tempo');
		$record['description']= str_replace("\\","", $this->get_var('keterangan'));
		//coding icep
				$record['allow_otc']                =$this->get_var('otc_dijamin');
				$record['kriteria_pembayaran']      =$this->get_var('kriteria_pembayaran');
				$record['bank_account']				=$this->get_var('bank_account');
		$record['bank_account_atas_nama']	=$this->get_var('bank_account_atas_nama');
		$record['nomor_rekening_a_r']		=$this->get_var('nomor_rekening');
		$record['cabang']					=$this->get_var('cabang');
		$record['blacklist_description']        =$this->get_var('blacklist_description');
		$record['is_mou']        =$this->get_var('is_mou', 'f');
				//end coding icep
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
				// checkbox tidak terkirim saat unchecked, jadi harus di-set eksplisit 't'/'f'
				$record['is_gl']  = ($this->get_var('is_gl')  == 't') ? 't' : 'f';
				$record['is_ba']  = ($this->get_var('is_ba')  == 't') ? 't' : 'f';
				$record['is_pks'] = ($this->get_var('is_pks') == 't') ? 't' : 'f';
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
		$record['due_date'] 		= $due_date;
		$record['ifirms_id']				=$this->get_var('ifirms_id');
		$record['ifirmg_id']				=$this->get_var('ifirmg_id');
		$record['plafon']				=$this->get_var('plafon'); //roh
		$record['nama_penjamin_kirim']  = $this->get_var('penjamin_kirim');
		$record['alamat_kirim']	        = $this->get_var('alamat_kirim');
		$record['tpa_non_tpa']			= $this->get_var('ntpa',2);
		$record['city_aux']				= $this->get_var('city_aux');
		$record['zip_aux']				= $this->get_var('zip_aux');
		$record['coaid_ar']				= $this->get_var('coaid_ar');
		$record['tpa_id']				= $this->get_var('tpa_id', '', 'txt');
		$record['type_tpa']				= $this->get_var('type_tpa', '', 'txt');
		$record['is_cob']				= $this->get_var('is_cob', '', 'txt') == 1 ? 't' : 'f';
		$record['type_cob']				= $this->get_var('type_cob', '', 'txt');
		$record['stid']				= $this->get_var('sales_type', '', 'txt');

		// S: Asuransi TPA
		$insurance_tpa_raw = $this->get_var('insurance_tpa', '', 'txt');

		if (strpos($insurance_tpa_raw, 'IF_') === 0) {
			$record['insurance_coorporate']        = intval(substr($insurance_tpa_raw, 3));
			$record['insurance_coorporate_source'] = 'insurance_firm';
		} elseif (strpos($insurance_tpa_raw, 'MA_') === 0) {
			$record['insurance_coorporate']        = intval(substr($insurance_tpa_raw, 3));
			$record['insurance_coorporate_source'] = 'master_asuransi';
		} else {
			$record['insurance_coorporate']        = '';
			$record['insurance_coorporate_source'] = '';
		}
		// E: Asuransi TPA
		
		#echo $record['description'] . '<br>';
	
		if($record['coaid_bank']==0) $record['coaid_bank'] = 'null';
	
		$record['is_penjamin_karyawan_rs']        =$this->get_var('is_penjamin_kar');	
			
			if($base->dbGetOne("SELECT is_cc FROM firm_type WHERE ftid='{$record['ftid']}'")=='t')
			{
				$record['parent_firm']='';
				$record['is_penjamin']='f';
			}
			if($act == 'add')
			{
				$record['ifirm_id']='';
				$record['kode_gk'] = 225; # case di omni, di hardcode dulu ke GDG INSTALASI FARMASI
				unset($record['ifirm_id']);
				$record['create_id'] = $_SESSION['userdata']->pid;

				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
				// jika create berasal dari verifikasi Salesforce, pakai ifirm_id yang sudah ditentukan di insurance_firm_verification
				$ifvid = @intval($this->get_var('ifvid'));
				$ifirm_id_from_verification = 0;
				if($ifvid > 0){
					$ifirm_id_from_verification = @intval($base->dbGetOne("SELECT ifirm_id FROM insurance_firm_verification WHERE ifvid = $ifvid"));
				}
				if($ifirm_id_from_verification > 0){
					$sudah_ada = @intval($base->dbGetOne("SELECT ifirm_id FROM insurance_firm WHERE ifirm_id = $ifirm_id_from_verification"));
					if($sudah_ada > 0){
						die("<script language=\"javascript\">alert('Data penjamin untuk verifikasi ini sudah pernah dibuat sebelumnya.');history.back();</script>");
					}
					$record['ifirm_id'] = $ifirm_id_from_verification;
				}
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

				$rs  = $base->dbquery("select * from insurance_firm where ifirm_id = -1");
				$sql_add = $base->db->getInsertSql($rs,$record);
				#die('<pre>'.$sql_add.'</pre>');
				//$base->kcfg['soft_error'] = true;
				$rs = $base->dbquery($sql_add);

				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
				if($ifirm_id_from_verification > 0){
					$ifirm_id = $ifirm_id_from_verification;
					// resync sequence supaya insert normal berikutnya tidak collide dengan id yang baru saja dipaksa manual
					$base->dbquery("SELECT setval('insurance_firm_ifirm_id_seq', (SELECT MAX(ifirm_id) FROM insurance_firm))");
				} else {
					$ifirm_id = $base->dbGetOne("SELECT CURRVAL('insurance_firm_ifirm_id_seq')");
				}
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END

				if($rs && $record['is_penjamin']!='t' && is_array($this->P['parent_firm']) && count($this->P['parent_firm']) > 0) 
				{
					$rs = $base->dbquery("DELETE FROM insurance_parent WHERE ifirm_id={$ifirm_id}");
					foreach($this->P['parent_firm'] as $k => $v) 
					{
						echo "$k => $v<br>";
						if($rs) $base->dbquery("INSERT INTO insurance_parent(ifirm_id,ifirm_parent,create_id,modify_id) VALUES ({$ifirm_id}, {$v}, {$_SESSION['userdata']->pid}, {$_SESSION['userdata']->pid})");
					}
				}

				if ($rs && $record['is_mou'] == 't')
				{					
					$this->_uploadFileMOU($base, $ifirm_id, $act);
				}
			}
			elseif($act == 'edit')
			{      	
				//die('<pre>'.$ftid.' parent='.$record['parent_firm'].' is_penjamin='.$record['is_penjamin'].' is_cc='.$base->dbGetOne("SELECT is_cc FROM firm_type WHERE ftid='{$record['ftid']}'").'</pre>');
								//add icep 200412 dipiwarang pa dede, jadi ketika si parent terisi, trus mau di edit di jadiin kosong, maka ya jadi kosong parent_firm nya
								if($record['is_penjamin']=='t')
										$record['parent_firm']=NULL;
								else 
									$record['parent_firm']=$record['parent_firm'][0];

								//end icep
								$rs  = $base->dbquery("select * from insurance_firm where ifirm_id='$ifirm_id'");
				$sql_edit = $base->db->getUpdateSql($rs,$record);
				//die('<pre>'.$sql_edit.'</pre>');
				//$base->kcfg['soft_error'] = true;
				$rs = $base->dbquery($sql_edit);

				if($rs && $record['is_penjamin']!='t' && is_array($this->P['parent_firm']) && count($this->P['parent_firm']) > 0) 
				{
					$rs = $base->dbquery("DELETE FROM insurance_parent WHERE ifirm_id={$ifirm_id}");
					foreach($this->P['parent_firm'] as $k => $v) 
					{
						//echo "$k => $v<br>";
						if($rs) $base->dbquery("INSERT INTO insurance_parent(ifirm_id,ifirm_parent,create_id,modify_id) VALUES ({$ifirm_id}, {$v}, {$_SESSION['userdata']->pid}, {$_SESSION['userdata']->pid})");
					}
				}

				if ($rs && $record['is_mou'] == 't')
					$this->_uploadFileMOU($base, $ifirm_id, $act);
			}
			elseif($act == 'del')
			{
				//cari transaksi patient yang menggunakan penjamin ini.,jika sudah ada maka tidak bisa di hapis..
				$stat_insur = $base->dbGetOne("SELECT bprid FROM bill_patient_row WHERE ifirm_id = {$ifirm_id}");
				if($stat_insur != '')
				{
					die("<script language=\"javascript\"> alert(\"Penjamin ini tidak bisa di hapus!!\");history.back();</script>");
				}

				$this->_DeleteFileMOU($base, $ifirm_id);

				//$base->kcfg['soft_error'] = true;
				$rs = $base->dbquery("DELETE FROM insurance_firm WHERE ifirm_id='$ifirm_id'");

				$error = "Data tidak bisa dihapus ! ";
								echo "<script language=\"javascript\">
								window.location.replace('?row=2&mod=penjamin&cmd=penjamin_list&ifirm_id=$ifirm_id&".SID."');
								</script>";
								exit;
			}
			$base->kcfg['soft_error'] = false;

			if ($rs == false)
			{
				$this->errmsg = $base->db->errorMsg()." ".$error."<br>";
				die("<script language=\"javascript\">window.location.replace('?mod=penjamin&cmd=penjamin_list&ifirm_id=$ifirm_id&".SID."');</script>");
			}

			// S: Coorporate Insurance
			$corporates = $this->get_var('corporate_ifirm_id');

			if(is_array($corporates))
			{
				$base->dbquery("DELETE FROM insurance_corporate_rel WHERE ifirm_id = {$ifirm_id}");

				foreach($corporates as $corp_id_raw)
				{
					if (strpos($corp_id_raw, 'IF_') === 0) {
						$corp_id     = intval(substr($corp_id_raw, 3));
						$corp_source = 'insurance_firm';
					} elseif (strpos($corp_id_raw, 'MC_') === 0) {
						$corp_id     = intval(substr($corp_id_raw, 3));
						$corp_source = 'mst_coorporate';
					} else {
						// fallback: data lama yang belum ada prefix
						$corp_id     = intval($corp_id_raw);
						$corp_source = 'mst_coorporate';
					}

					$base->dbquery("
						INSERT INTO insurance_corporate_rel
						(ifirm_id, corporate_ifirm_id, corporate_source, create_id, modify_id)
						VALUES
						({$ifirm_id}, {$corp_id}, '{$corp_source}',
						{$_SESSION['userdata']->pid}, {$_SESSION['userdata']->pid})
					");
				}
			}
			// E: Coorporate Insurance



			// SYNC TO MOBILE
			$config = $this->set_config_api_upload($base);
		  	$rsid = $config['rsid_v2'];
		  	$token = $config['token_v2'];

			$arr_data['rskey'] = $token;
			$arr_data['rsid'] = $rsid;

			$data_db = $base->dbQuery("SELECT is_del,is_askes,ftid FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);

			$data['ifirm_id']	= $ifirm_id;
			$data['ifirm_name']	= $record['ifirm_name'];
			if ($data_db->fields['ftid'] == '1') {
				$data['status_aktif']	= $record['status_aktif'] == '' ? 't' : $record['status_aktif'];
			}else{
				$data['status_aktif']	= 'f';
			}
			$data['start_date']	= date('Y-m-d',strtotime($record['start_date']));
			$data['end_date']	= date('Y-m-d',strtotime($record['end_date']));
			$data['is_del']	= $data_db->fields['is_del'];
			$data['is_askes']		= $data_db->fields['is_askes'];
			$data['rsid']		= $rsid;
			$arr[] = $data;
			$arr_data['data'] = $arr;

			$json_data = json_encode($arr_data);
			//$this->myprint_r($json_data);
			$item_act = 'add';

			$result_push = $this->sub_PushApi($base, '/push/asuransi/', $item_act, $json_data);
						
			$value = json_decode($result_push, true);
			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
					if($rx[$i]['success'] > 0){
						//$res[$i] = $log->_wservices_log(conf::LOG_ASURANSI,$rx[$i]['data']['ifirmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['pid']." : ok<br/>";
					} else {
						//$res[$i] = $log->_wservices_log(conf::LOG_ASURANSI,$rx['data']['ifirmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['pid']." : nothing<br/>";
					}
					$lastid = $rx[$i]['data']['pid'];
				}
				echo "DATA::	".count($arr)." <br>\n\n";

				// $this->_wservices_log($base, $this->LOG_FIRM, $lastid);
			} else {
				echo $status;
			}
			// die();
			// SYNC TO MOBILE

			/*echo "<script language=\"javascript\">
			window.location.replace('?row=2&mod=penjamin&cmd=penjamin_list&ifirm_id=$ifirm_id&".SID."');
			</script>";
			exit;
			return $this->sub_penjamin_list($base);*/
						/*die('<script language="javascript">
					window.opener.location.reload();
					window.close();
					</script>');*/
			echo "<script>
    window.location.replace('?mod=penjamin_add&ifirm_id=$ifirm_id&&ction=edit" . SID . "');
</script>";
		}/*}}}*/
	
	function sub_penjamin_detail($base)/**{{{**/
	{
		$tpl = $base-> _get_tpl('penjamin_detail.html');
		$ifirm_id=@intval($this->get_var('ifirm_id'));
		
		$sql	= "SELECT a.*,(select b.type_name from firm_type b where b.ftid=a.ftid)as firm_type FROM insurance_firm a WHERE a.ifirm_id='$ifirm_id'";

		$rs		= $base->dbQuery($sql);
		$tpl->assign('VFIRM_TYPE',$rs->fields['firm_type']);

		$this-> _static_vars_penjamin($tpl,$base);
		$this-> _dynamic_vars_penjamin($tpl,$base,$rs);
		$this->tpl = $tpl;
	}/*}}}*/


		// {{{ sub_penjamin_serv_exception_list()

		/**
		 * Menampilkan daftar layanan yang tidak dijamin oleh penjamin (perusahaan).
		 *
		 * @param object $base An instance of Base object.
		 *
		 * @access public
		 * @author Firman Wandayandi <firman@php.net>
		 * @since 2005/01/28 16:41:17
		 */


		function sub_penjamin_serv_exception_list(&$base)
		{
				#$base->kcfg['soft_error'] = true;
				#$base->db->debug = true;

				$bphid_serv_id = array(
						2 => 'eqid',
						3 => 'ptiid',
			4 => 'lpid',
			5 => 'rsid',
			9 => 'otdkid',
			16 => 'mbid',
				);

		$bphid = $this->get_var('bphid');
	$ifirm_id = $this->get_var('ifirm_id');
			 
				$this->tpl = $base->_get_tpl('insurance_exception_list.html');
				$this->tpl->defineDynamicBlock(array(
						'BlockEmpty',
						'BlockData',
						'BlockLayanan',
			'rowOprs',
						'BlockObat',
				));
		if($bphid!=9)
		{
			$this->tpl->assign('rowOprs','');
		}
		
		$sql = 'SELECT a.*, b.hdrname as header,b.tblname,b.fldname, b.txtfldname FROM insurance_exception a ' .
							 'LEFT JOIN bill_patient_header b ON b.bphid = a.bphid ' .
							 "WHERE ifirm_id = {$ifirm_id} " .
							 'ORDER BY a.bphid, a.ieid';
				$res = $base->dbQuery($sql);
				if ($res->EOF) {
						$this->tpl->assign('BlockData', '');
				} else {
						$this->tpl->assign('BlockEmpty', '');
				}

				$curr_bphid= '';
				$i = 0;
				while($row = $res->fetchRow()) {
			if($row['bphid']==10 || $row['bphid']==11)
			{
				continue;
			}
						if ($curr_bphid != $row['bphid']) {
				$row['header']=($row['bphid']==9)?"".$base->getLang('Biaya Operasi')."":$row['header'];
								$this->tpl->assignDynamic('BlockData', array(
										'V_CHECK'   => '',
										'V_TITLE'   => '<b>' . $row['header'] . '</b>',
										'V_IMG'     => ''
								));

								$this->tpl->parseConcatDynamic('BlockData');
						}
						$curr_bphid = $row['bphid'];
						if($row['bphid']==16){
								$sql = "select kode_brg||' - '||nama_brg from mst_barang where mbid=".$row['service_id']." order by nama_brg";  
						}else{
								$addwhere = $bphid_serv_id[$row['bphid']] . ' = ' . $row['service_id'];
								if (preg_match('/WHERE/i', $row['txtfldname'])) 
					{
										$sql = preg_replace('/(.+)\s+WHERE\s+(.+)(\s+ORDER|GROUP|LIMIT|)(.*)$/i',
																				'\\1 WHERE \2 AND ' . $addwhere . ' \\3 \\4',
																				$row['txtfldname']);//echo $sql."<br>";
																				//echo "<br>ss = ".$row['txtfldname']." = ss<br>";
								} 
					elseif(preg_match('/ORDER/i', $row['txtfldname'])) 
					{	
						$sql = str_replace("ORDER", "WHERE ".$addwhere." ORDER", $row['txtfldname']);
										//echo "<br>ss = ".$row['txtfldname']." = ssa<br>";
		/*	          	$sql = preg_replace('/(.+)(\s+ORDER BY|GROUP|LIMIT|)(.*)$/i',
																				'\\1 WHERE \\4  ' . $addwhere . ' \2 \\3',
																				$row['txtfldname']);//echo $sql."<br>";
		*/
								}
					else
					{
						$sql = $row['txtfldname'] . ' WHERE ' . $addwhere;//echo $sql."<br>";
					}
			}
						$title = $base->dbGetOne($sql);
						$this->tpl->assignDynamic('BlockData', array(
								'V_CHECK'   => sprintf(
										'<input type="checkbox" name="ieid[%d]" value="%d">',
										$i, $row['ieid']
								),
								'V_TITLE'   => '&nbsp;&nbsp;' . $title,
								'V_IMG'     => sprintf(
										'<a href="?mod=penjamin_serv_exception&'.
										 'cmd=penjamin_serv_exception_delete&'.
										 'ifirm_id=%d&ieid=%d&%s" '.
										 'onClick="return confirm(\''.$base->getLang('Hapus Data Penjamin ini').' ?\');">'.
										 '<img src="images/icon/cancel_admission.gif" '.
											'alt="'.$base->getLang('Hapus Layanan').'" width="15" height="15" border="0" '.
											'align="absmiddle">'.
										'</a>', $ifirm_id, $row['ieid'], MYSID
								)
						));

						$this->tpl->parseConcatDynamic('BlockData');
						$i++;
				}
		
				$capable_bphid = array_keys($bphid_serv_id);
				$addwhere = array();
				foreach ($capable_bphid as $val) {
						$addwhere[] = 'bphid = ' . $val;
				}
				$addwhere = !empty($addwhere) ?
										' AND ('. implode(' OR ', $addwhere) . ') ':
										'';

				$sql = 'SELECT hdrname, bphid FROM bill_patient_header '.
							 'WHERE is_show=\'t\' ' . $addwhere;//echo $sql;
				$res =& $base->dbQuery($sql);
				//print_r($sql);        
				
				$refreshPage = sprintf('javasript: refreshPage(%d, %s, %d, \'%s\');',
															$ifirm_id, 'this.options[this.selectedIndex].value',
															mt_rand(0, 10000), MYSID);


		$v_selheader = "<select name=\"bphid\" class=\"textbox\" onChange=\"".$refreshPage."\">";
		$v_selheader .= "<option></option>";
		while(!$res->EOF)
		{
			$selected=($bphid==$res->fields['bphid'])?"selected":"";
			$v_selheader .= "<option value=\"".$res->fields['bphid']."\" $selected>".$res->fields['hdrname']."</option>";
			$res->movenext();
		}	
		$select_oprs  = ($bphid==9)?"selected":"";
		$v_selheader .= "<option value=\"9\" $select_oprs>".$base->getLang('Biaya Operasi')."</option>";
		//$v_selheader .= "</select>";
				$select_oprs2 = ($bphid==16)?"selected":"";
		$v_selheader .= "<option value=\"16\" $select_oprs2 onSelect=\"alert('a');\">".$base->getLang('Obat dan Alkes')."</option>";
		$v_selheader .= "</select>";        

				$this->tpl->assign(array(
						'SID'           => MYSID,
						//'V_SELHEADER'   => $res->getMenu2('bphid', $bphid, true, false, 0,'class="textbox" onChange="' . $refreshPage . '"'),
			'V_SELHEADER'   => $v_selheader,
						'V_IFIRM_ID'    => $ifirm_id,
						'V_COUNT'       => $i - 1
				));
			 
				$this->tpl->assign('DISPOBAT','none');
		// below is function to generate services based on bphid
				if ((!empty($bphid))&&($bphid!=16)) {
						$sql = 'SELECT txtfldname FROM bill_patient_header '.
									 'WHERE bphid = ' . $bphid;
									// print_r($sql);
						
						$txtfldname = $base->dbGetOne($sql);
						$sql = 'SELECT service_id FROM insurance_exception WHERE ifirm_id='.$ifirm_id.' AND bphid='.$bphid;//echo $sql;
						$res = $base->dbQuery($sql);
						
						
						
						$addwhere = array();
						while ($row = $res->fetchRow()) {
								$addwhere[] = $bphid_serv_id[$bphid] . ' != ' . $row['service_id'];
						}
						
						$addwhere = implode(' AND ', $addwhere);
						if (preg_match('/WHERE/i', $txtfldname) || preg_match('/ORDER/i', $txtfldname)) {
								if (!empty($addwhere)) {
										$sql = preg_replace('/(.+)\s+WHERE\s+(.+)(\s+ORDER|GROUP|LIMIT|)(.*)$/im',
																				'\\1 WHERE \2 AND ' . $addwhere . ' \\3 \\4',
																				$txtfldname);
								} else {
										$sql = $txtfldname;
								}
						} else {
								if (!empty($addwhere)) {
										$sql = $txtfldname . ' WHERE '. $addwhere;//echo $sql;
								} else {
										$sql = $txtfldname;
								}
						}
			
						// another case //dadan
			/* jika layanan berupa format yg lain 	*/
			/* if the service shown in another form */
			/* kalo biasa aja masuk ke default : 	*/
						
			switch($bphid)
			{
				case 9 : //operasi 		#dadan
						$this->serv_except_oprs($base,$ifirm_id);
						break;
				case 4 : // laboratorium
						$this->serv_except_lab($base,$sql) ;
						break;
						
				default :
										$res = $base->dbquery($sql);
									$this->tpl->assign('V_SELCOMPT', 	$res->getMenu2('service_id', '', false, false,0, 'class="textbox"'));
						break;
			}
			
				} 
				elseif ($bphid==16)
				{
						$this->tpl->assign('BlockLayanan', '');
						$this->tpl->assign('DISPOBAT','');
						
				} else {
						$this->tpl->assign('BlockLayanan', '');
				}
		
		$this->tpl->assign(array(
			'Layanan'	=> $base->getLang('Layanan'),
			'Tidak ada data'	=> $base->getLang('Tidak ada data'),
			'Komponen Layanan Yang Tidak Dijamin'=> $base->getLang('Komponen Layanan Yang Tidak Dijamin'),
			'Jenis Layanan'	=> $base->getLang('Jenis Layanan'),
			'Tambah'	=> $base->getLang('Tambah'),
			'Tutup'		=> $base->getLang('Tutup'),
			'Hapus Pilihan'=> $base->getLang('Hapus Pilihan'),
			));
		
		
		} /*}}}*/

	function serv_except_oprs($base,$ifirm_id)
	{
		// combo kategori operasi and jenis operasi
		$sql   = "select kategori,orkid from or_kategori order by orkid";
		$rscbk = $base->dbQuery($sql);
		$cbk   = $rscbk->getMenu2('orkid',$this->get_var('orkid'),true,false,0,'class="textbox"');		
		
		$sql   = "select nama,orjid from or_jenis order by orjid";
		$rscbj = $base->dbQuery($sql);
		$cbj   = $rscbj->getMenu2('orjid',$this->get_var('orjid'),true,false,0,'class="textbox" onChange="refreshPage_operasi('.$ifirm_id.',9,1000,\''.MYSID.'\',formAdd.orkid.value,this.options[selectedIndex].value);"');
		
		$v_selcompt = $cbk.$cbj;
		$this->tpl->assign('V_SELCOMPT', $v_selcompt);

		$orjid = $this->get_var('orjid');
		$orkid = $this->get_var('orkid');
		if($orjid!="" && $orkid!="")
		{
			$sql = "SELECT * FROM or_tindakan WHERE orkid='$orkid' AND orjid='$orjid' ORDER BY otdkid";//echo $sql;
			$rs_oprs = $base->dbQuery($sql);
			if($rs_oprs->EOF)
			{
				$this->tpl->assign('rowOprs', '');
			}
			while(!$rs_oprs->EOF)
			{
				$cb = "<input type=\"checkBox\" name=\"otdkid[]\" value=\"".$rs_oprs->fields['otdkid']."\">";
				$vname = $rs_oprs->fields['tdkname'];
				$this->tpl->assignDynamic('rowOprs',array(
					'VCB'	=> $cb,
					'VNAME'	=> $vname,
				));
				$this->tpl->parseConcatDynamic('rowOprs');
				$rs_oprs->movenext();
			}
		}
		else
		{
			$this->tpl->assign('rowOprs', '');
		}
	} /*}}}*/

	function serv_except_lab($base,$sql) /*{{{*/
	{
		$rs = $base->dbQuery($sql);
			if($rs->EOF)
			{
				return '<select name="lpid" style="width:160" class="textbox"><option>[no data]</option></select>';
			}
			$i = 0;
			while(!$rs->EOF)
			{
				$new_group = $rs->fields['lpgrname'];
				if($i < 1)
				{
					$group = $new_group;
					$option = '<option value="'.$rs->fields['lpid'].'">'.$rs->fields['lpname'].'</option>'."\n";
					$rs->movenext();
					$i++;
					continue;
				}
				if($new_group != $group) // ganti group
				{
					$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>'."\n";
					$option = '';
					$group = $new_group;
				}
				$option .= '<option value="'.$rs->fields['lpid'].'">'.$rs->fields['lpname'].'</option>'."\n";
				$rs->movenext();
				$i++;
			}
			$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>'."\n";
			$combo_lab = '<select name="service_id" style="" class="textbox">'.$opt_group.'</select>'."\n";
			$this->tpl->assign('V_SELCOMPT', 	$combo_lab);
	
	} /*}}}*/
	
		// }}}
		// {{{ sub_penjamin_serv_exception_add()

		/**
		 * Tambah layanan yang tidak dijamin oleh penjamin.
		 *
		 * @param object $base An instance of Base object.
		 *
		 * @access public
		 * @author Firman Wandayandi <firman@php.net>
		 * @since 2005/01/28 16:41:36
		 */
		function sub_penjamin_serv_exception_add(&$base)
		{
		#$base->db->debug = true;
		$started = false;
		$i = 0;        
				if($this->P['bphid']==16){
						$mbid = $this->get_var('mbid');
						if(empty($mbid))
			{
								echo "<script>alert('Data obat dan alkes kosong');</script>";
								return $this->sub_penjamin_serv_exception_list($base);
						}else{
								$res      = $base->dbQuery("select * from insurance_exception where 1=2");
								$vbphid   = $this->P['bphid'];
								$ifirm_id = $this->P['ifirm_id'];
								foreach($mbid as $k => $v)
								{
										$exist = $base->dbGetOne("select count(service_id) from insurance_exception where bphid = $vbphid and ifirm_id = $ifirm_id and service_id = $v");
					if($exist==0)
					{
												$records = array(
								'bphid'         => $vbphid,
								'service_id'    => $v,
								'ifirm_id'      => $ifirm_id,
								'create_id'     => $_SESSION['userdata']->pid,
								'modify_id'     => $_SESSION['userdata']->pid
									); 
												$sqli[$i] = $base->db->getInsertSql($res,$records);
					}else{
							echo "<script>alert('Data obat dan alkes ".$this->P['nama_brg'][$i]." sudah ada di dtbase');</script>";
					}
										$i++;
										$started = true;
								}
						}
				}
				else if($this->P['bphid']==9)
		{
			$otdkid = $this->get_var('otdkid');
			if(empty($this->P['otdkid']))
			{
				return $this->sub_penjamin_serv_exception_list($base);
			}
			else
			{
				$rs = $base->dbQuery("select * from insurance_exception where 1=2");
				$arr_bphid = array(9,10,11);// untuk operasi langsung insert 3 kali
				foreach($otdkid as $k => $v)
				{
					$exist = $base->dbGetOne("select service_id from insurance_exception where service_id = ".$v."");
					if($exist!="")
					{
						continue;
					}
					foreach($arr_bphid as $kk => $vv)
					{
						$records = array(
							'bphid'         => $vv,
							'service_id'    => $v,
							'ifirm_id'      => $this->P['ifirm_id'],
							'create_id'     => $_SESSION['userdata']->pid,
							'modify_id'     => $_SESSION['userdata']->pid
							);
						$sqli[$i] = $base->db->getInsertSql($rs,$records);
						$i++;
						$started = true;
					}
				}
			}
		}
		else
		{
			$records = array(
				'bphid'         => $this->P['bphid'],
				'service_id'    => $this->P['service_id'],
				'ifirm_id'      => $this->P['ifirm_id'],
				'create_id'     => $_SESSION['userdata']->pid,
				'modify_id'     => $_SESSION['userdata']->pid
			);
			$res = $base->dbQuery('SELECT * FROM insurance_exception LIMIT 1');
			$sqli[$i] = $base->db->getInsertSQL($res, $records);
			$started = true;
		}
		if(!$started)
		{
			return $this->sub_penjamin_serv_exception_list($base);
		}
		//print_r($sqli);die();
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
				if(!empty($sqli)){
				foreach($sqli as $k => $v)
				{
					$ok = $base->dbQuery($v);
					if(!$ok)
					{
						break;
					}
				}
				if(!$ok)
				{
					$base->db->rollbackTrans();
				}
				else
				{
					$base->db->commitTrans();
				}
						$base->kcfg['soft_error'] = false;
				}
				return $this->sub_penjamin_serv_exception_list($base);
		}

		// }}}
		// {{{ sub_penjamin_serv_exception_delete()

		/**
		 * Hapus layanan yang tidak dijamin oleh penjamin.
		 *
		 * @param object $base An instance of Base object.
		 *
		 * @access public
		 * @author Firman Wandayandi <firman@php.net>
		 * @since 2005/01/28 16:41:48
		 */
		function sub_penjamin_serv_exception_delete(&$base)
		{
				$ieid = $this->get_var('ieid', false);
				if (!empty($ieid)) 
		{
						$addwhere = '';
						if (is_array($ieid)) 
			{
								$addwhere = array();
								foreach ($ieid as $val) 
				{
										$addwhere[] = 'ieid = ' . $val;
					if(9 == $base->dbGetOne("select bphid from insurance_exception where ieid='".$val."'"))
					{
						$addwhere[] = 'ieid = ' . ($val+1);
						$addwhere[] = 'ieid = ' . ($val+2);
					}
								}
								$addwhere = implode(' OR ', $addwhere);
						} 
			else 
			{
								$addwhere = 'ieid = ' . $ieid;
				if(9 == $base->dbGetOne("select bphid from insurance_exception where ieid='".$ieid."'"))
				{
					$addwhere .= ' or ieid = ' . ($ieid+1);
					$addwhere .= ' or ieid = ' . ($ieid+2);
				}				
						}
			$sql = 'DELETE FROM insurance_exception '.
													 'WHERE ' . $addwhere;//die($sql);
						$base->dbQuery($sql);
				}

				return $this->sub_penjamin_serv_exception_list($base);
		}

		// }}}

	//===============private===============

	function _static_vars_penjamin(&$tpl,&$base)/*{{{*/
	{
		$tpl->assign(array(
				'SID'   => MYSID,
				'NO' =>$base->getLang('NO'),
				'TITLE_PENJAMIN' =>$base->getLang('Data Perusahaan'),
				'TITLE_PENJAMIN_LIST' =>$base->getLang('List Data Penjamin'),
				'TITLE_PENJAMIN_DETAIL' =>$base->getLang('Detail Data Penjamin'),
				'START_DATE'=>$base->getLang('Mulai Kerjasama'),
				'END_DATE'=>$base->getLang('Akhir Kerjasama'),
				'FIRM_CODE' =>$base->getLang('Kode Perusahaan'),
				'FIRM_NAME' =>$base->getLang('Nama Jaminan'),
				'FIRM_TYPE' =>$base->getLang('Tipe Jaminan'), 
				//'TARIFF_GROUP'=>$base->getLang('Tariff Group'),
				'TARIFF_GROUP'=>$base->getLang('Tarif Group Perusahaan'), 
				'PARENT_FIRM'=>$base->getLang('Perusahaan Penjamin'),
				'IS_JAMIN'=>$base->getLang('Termasuk Penjamin'),
				'FREPAY_VALUE' =>$base->getLang('Jumlah Jaminan'),  
				'FDISCOUNT_VALUE' =>$base->getLang('Jumlah Discount'),  
				'ADDR' =>$base->getLang('Alamat'),  
				'ADDR_MAIL' =>$base->getLang('Alamat Surat'),  
				'ADDR_BILLING' =>$base->getLang('Alamat Tagihan'),  
				'ADDR_EMAIL' =>$base->getLang('Alamat Email'),  
				'PHONE_MAIN' =>$base->getLang('No.Telepon'),  
				'PHONE_AUX' =>$base->getLang('No.Telepon')." 2",  
				'FAX_MAIN' =>$base->getLang('No.Fax.'),  
				'FAX_AUX' =>$base->getLang('No.Fax.')." 2",  
				'CONTACT_PERSON' =>$base->getLang('Nama kontak'),  
				'CONTACT_PHONE' =>$base->getLang('Telepon Kontak'),  
		'IS_JAMIN_KARYAWAN'=> $base->getLang('Termasuk Penjamin Karyawan RS'),
				'CONTACT_FAX' =>$base->getLang('Fax. Kontak'),  
				'CONTACT_EMAIL' =>$base->getLang('Email Kontak'),
				'TAMBAH'		=>$base->getLang('Tambah Penjamin'),
				'FUNGSI'		=>$base->getLang('Fungsi'),
				'KODE_TRANS'=>$base->getLang('Kode Transaksi Pelayanan'),
				'KODE_TRANS2'=>$base->getLang('Kode Transaksi Uang Muka'),
				'SUBMIT'		=>$base->getLang('Submit'),
				'BATAL'		=>$base->getLang('Batal'),
				'TUTUP'		=>$base->getLang('Tutup')." Window",
				'FIRM_ANAK'		=>	$base->getLang('Anak Perusahaan'),
				'Tipe_Perusahaan'=>	$base->getLang('Tipe Perusahaan'),
				'Pengali_Harga_Obat'=>$base->getLang('Pengali Harga Obat'),
				'Sebagai_pengali_harga_obat_untuk_perusahaan'=>$base->getLang('Sebagai pengali harga obat untuk perusahaan'),
				'Ya'	=>$base->getLang('ya'),
				'Tidak'=>$base->getLang('tidak'),
				'DISCOUNT'	=> $base->getLang('Discount'),
				'CITY'			=> $base->getLang('Kota'),
				'ZIP'				=> $base->getLang('Kode Pos'),
				'DIREKTUR'	=> $base->getLang('Direktur'),
				'STATUS'		=> $base->getLang('Status'),
				'AKTIF'			=> $base->getLang('Aktif'),
				'NON AKTIF'			=> $base->getLang('Non Aktif'),
				'COOPERATION_TYPE'	=> $base->getLang('Jenis Kerjasama'),
				'CONTRACT_TYPE'			=> $base->getLang('jenis Kontrak'),
				'CONTRACT'					=> $base->getLang('Kontrak'),
				'NON CONTRACT'			=> $base->getLang('Non Kontrak'),
				'TEMPO_LEAD'				=> $base->getLang('Jatuh Tempo'),
				'DAY'								=> $base->getLang('Hari'),
				'DESCRIPTION'	=> $base->getLang('Keterangan'),
				'CONTACT_JABATAN'	=> $base->getLang('Jabatan'),
				'CONTACT_BAGIAN'	=> $base->getLang('Bagian'),
				'Tutup'	=> $base->getLang('Tutup'),
				'BLACK LIST' => $base->getLang('Black list'),
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] START
				'LABEL_PENANDA_PENJAMIN' => $base->getLang('Penanda Penjamin'),
				'LABEL_IS_GL' => $base->getLang('GL'),
				'LABEL_IS_BA' => $base->getLang('BA'),
				'LABEL_IS_PKS' => $base->getLang('PKS'),
				// FT-229184-TC93654-CR_2429_-_API_SalesForce_teraMedik[AI] END
				'SID'	=>SID
				));
	}/*}}}*/

		function _dynamic_vars_penjamin(&$tpl,&$base,&$rs)/*{{{*/
		{
			$sql_par="SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='{$rs->fields['parent_firm']}'";
		
				$fgid_2=$rs->fields['fgid'];
			if($fgid_2==NULL)
				$fgid=-1;
			else
				$fgid=$fgid_2;
				
			$sq_name="SELECT A.fgname FROM firm_group A WHERE A.fgid='$fgid'";
			$name_group=$base->dbGetOne($sq_name);

						$start	= $this->get_var('tgl1',date('d-m-Y'));		
					$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
			/*$sqlcooptype = "SELECT '".$base->getLang('RWJ')."', 'OP' UNION ALL 
											SELECT '".$base->getLang('RWI')."', 'IP' UNION ALL 
											SELECT '".$base->getLang('MCU')."', 'MCU'";
			$rscooptype = $base->dbQuery($sqlcooptype);
			$cbcooptype = $rscooptype->getMenu2('cooperation_type', $rs->fields['cooperation_type'], false, false, 0, 'class="textbox"');
			
			if($rs->fields['cooperation_type']=='OP') $vcooptype=$base->getLang('RWJ');
			elseif($rs->fields['cooperation_type']=='IP') $vcooptype=$base->getLang('RWI');
			else $vcooptype=$base->getLang('MCU');*/
			
			if($rs->fields['cooperation_type']) {
				$arrCoopType = explode('::', $rs->fields['cooperation_type']);
				if($arrCoopType && is_array($arrCoopType)) foreach($arrCoopType as $k => $v) if($v=='ip') $ccootypeip = 'checked'; elseif($v=='op') $ccootypeop = 'checked';  else $ccootypemcu = 'checked'; 
				$vcooptype=str_replace('::',', ', $rs->fields['cooperation_type']);
				$vcooptype=str_replace('ip','RWI', $vcooptype);
				$vcooptype=str_replace('op','RWJ', $vcooptype);
				$vcooptype=str_replace('mcu','MCU', $vcooptype);
			} else {
				$ccootypeip = $ccootypeop = $ccootypemcu = '';
			}

			$sql_segmen = "SELECT segmen_firm, ifirms_id FROM insurance_firm_segmen WHERE is_aktif = 't' ORDER BY UPPER(segmen_firm)";
			$rs_segmen = $base->dbQuery($sql_segmen);

			$sql_group = "SELECT group_firm, ifirmg_id FROM insurance_firm_group WHERE jenis_group = 1 AND is_aktif = 't' ORDER BY UPPER(group_firm)";
			$rs_group = $base->dbQuery($sql_group);
		
			$sql_tpa = "SELECT 'Full TPA',1 UNION ALL
						SELECT 'Partial TPA',2 UNION ALL
						SELECT 'ASO',3";
			$rtpa = $base->dbQuery($sql_tpa);
			$combo_tpa = $rtpa->getMenu2('ntpa',$rs->fields['tpa_non_tpa'],true,false,0,"class='textbox' id='ntpa'");

			// untuk kebutuhan coa per per asuransi
			// nb. Pemisahan Penjamin BPJS dan Asuransi Lainnya ketika simpan bill
			//$sql_coa_ar = "SELECT COALESCE(coacode, '') || ' - ' || COALESCE(coaname, ''), coaid FROM gl_coa WHERE allow_post = 't' AND COALESCE(is_del,'f') = 'f' AND COALESCE(is_valid,'f') = 't' ORDER BY UPPER(coacode)";
			$sql_coa_ar = "SELECT COALESCE(a.coacode, '') || ' - ' || COALESCE(a.coaname, ''), a.coaid FROM gl_coa a, setup_coa_insurance b 
							WHERE a.coaid = b.coaid AND a.allow_post = 't' AND COALESCE(a.is_del,'f') = 'f' AND COALESCE(a.is_valid,'f') = 't' AND COALESCE(b.is_del,'f') <> 't'
							ORDER BY UPPER(a.coacode)";
			$rs_coa_ar = $base->dbQuery($sql_coa_ar);

			// Untuk pengecekan jika COA untuk AR ini sudah digunakan transaksi ke pasien
			// tapi masih bisa lolos apabila dari awal go-live belum disetting untuk coa nya jadi keburu masuk ke coa default 
			$message_coa_ar = ''; $disabled_coa_ar = '';
			if(!$rs->EOF)
			{
				if($rs->fields['coaid_ar'])
				{
					$sql_cek_coa_ar = "SELECT b.bpid
									FROM regpatient a 
											INNER JOIN bill_patient b ON (b.regpid = a.regpid AND b.coaid_ar = {$rs->fields['coaid_ar']})
									WHERE a.ifirm_id = {$rs->fields['ifirm_id']}
									UNION ALL 
									SELECT a.bpid FROM bill_patient_payment a WHERE a.ifirm_id = {$rs->fields['ifirm_id']} AND a.coaid = {$rs->fields['coaid_ar']}";
					$rs_cek_coa_ar = $base->dbQuery($sql_cek_coa_ar);

					if(!$rs_cek_coa_ar->EOF) {
						//echo $rs->fields['coaid_ar'];
						$disabled_coa_ar = 'readonly';
						$message_coa_ar = 'COA Tidak bisa dirubah karena sudah ada transaksi billing';
					}
				}
				else 
				{				
					// jika belum ambil default coa nya ke configs_rs				
					$coaid_ar_default = $base->dbGetOne("SELECT coaid FROM gl_coa a WHERE a.default_account='C_RECEIVABLE_ACCT_COMPANY'");

					$sql_cek_coa_ar = "SELECT b.bpid
									FROM regpatient a 
											INNER JOIN bill_patient b ON (b.regpid = a.regpid AND b.coaid_ar = {$coaid_ar_default})
									WHERE a.ifirm_id = {$rs->fields['ifirm_id']}
									UNION ALL 
									SELECT a.bpid FROM bill_patient_payment a WHERE a.ifirm_id = {$rs->fields['ifirm_id']} AND a.coaid = {$coaid_ar_default}";				
					$rs_cek_coa_ar = $base->dbQuery($sql_cek_coa_ar);

					if(!$rs_cek_coa_ar->EOF) {
						$disabled_coa_ar = 'readonly';
						$message_coa_ar = 'COA Belum di setting tetapi sudah ada transaksi billing menggunakan COA default berarti COA sudah tidak bisa dirubah';
					}
				}
			}

			$due_date[0] = "7";
			$due_date[1] = "14";
			$due_date[2] = "21";
			$due_date[3] = "30";
			$due_date[4] = "45";
			$due_date[5] = "60";

			$dd = "<select name=\"jatuh_tempo\" id=\"jatuh_tempo\">";
			$i = 0;
			for ($i == 0; $i <= 5; $i++) {
				if ($due_date[$i] == $rs->fields['tempo_lead'])
					$dd .= "<option value=\"".$due_date[$i]."\" selected>".$due_date[$i]." Hari</option>";
				else
					$dd .= "<option value=\"".$due_date[$i]."\" >".$due_date[$i]." Hari</option>";

				$j++;
			}

			$dd .= "</select>";

			$tpl->assign(array(
								'SID'   => MYSID,
								'CDUE_DATE'                 		=> $dd,
								'COMBO_TPA'=> $combo_tpa,
									//	'VFIRM_TYPE' =>$rs->fields['firm_type'],
										'VTARIFF_GROUP'=>(empty($name_group))?'-':$name_group,
										'VFIRM_NAME' =>$rs->fields['ifirm_name'],
										'VFREPAY_VALUE' =>$rs->fields['frepay_value'], 
										'VFREDISC_VALUE' =>$rs->fields['fdiscount_value'],   
										'VDEFAULT_DISCOUNT'	=> $rs->fields['default_discount'],
										'VADDR' =>$rs->fields['addr'],   
										'VADDR_MAIL' =>$rs->fields['addr_mail'],  
										'VADDR_BILLING' =>$rs->fields['addr_billing'], 
										'VADDR_EMAIL' =>$rs->fields['addr_email'], 
										'VPHONE_MAIN' =>$rs->fields['phone_main'], 
										'VPHONE_AUX' =>$rs->fields['phone_aux'], 
										'VFAX_MAIN' =>$rs->fields['fax_main'], 
										'VFAX_AUX' =>$rs->fields['fax_aux'], 
										'VCONTACT_PERSON' =>$rs->fields['contact_person'], 
										'VCONTACT_PHONE' =>$rs->fields['contact_phone'], 
										'VCONTACT_FAX' =>$rs->fields['contact_fax'], 
										'VCONTACT_EMAIL' =>$rs->fields['contact_email'],
										'VIS_JAMIN'=>($rs->fields['is_penjamin']=='f')?'Tidak':'Ya',
										'VPARENT_FIRM'=>($rs->fields['parent_firm']!='')?$base->dbGetOne($sql_par):'',
										
										'tgl1' => ($rs->fields['start_date'])?date("d-m-Y",strtotime($rs->fields['start_date'])):$start,
										'tgl2' => ($rs->fields['end_date'])?date("d-m-Y",strtotime($rs->fields['end_date'])):$start,

										'ALAMAT_KIRIM'=> $rs->fields['alamat_kirim'],
										'PENJAMIN_KIRIM'=> $rs->fields['nama_penjamin_kirim'],
										'VCHECKED_TPA1'=> ($rs->fields['tpa_non_tpa']==1) ? "checked='checked'" : '',
										'VCHECKED_TPA2'=> ($rs->fields['tpa_non_tpa']==2) ? "checked='checked'" : '',
										
										'VCITY_AUX'			=> $rs->fields['city_aux'],
										'VZIP_AUX'			=> $rs->fields['zip_aux'],
										'VFIRM_CODE'		=> $rs->fields['ifirm_code'],
										'VCITY_MAIN'		=> $rs->fields['city_main'],
										'VZIP_MAIN'			=> $rs->fields['zip_main'],
										'VDIRECTOR_NAME'=> $rs->fields['director_name'],
										'CAKTIFT'				=> ($rs->fields['status_aktif']=='t') ? 'checked':'',
										'CAKTIFF'				=> ($rs->fields['status_aktif']=='f') ? 'checked':'',
										'VAKTIF'				=> ($rs->fields['status_aktif']=='t') ? 'Aktif':'Non Aktif',
										
										#'CBCOOPTYPE'		=> $cbcooptype,
										'ccootypeip'		=> $ccootypeip,
										'ccootypeop'		=> $ccootypeop,
										'ccootypemcu'		=> $ccootypemcu,
										'VCOOPTYPE'			=> $vcooptype,										
										'CCONTT'				=> ($rs->fields['status_kontrak']=='t') ? 'checked':'',
										'CCONTF'				=> ($rs->fields['status_kontrak']=='f') ? 'checked':'',
										'VCONTRACT_TYPE'=> ($rs->fields['status_kontrak']=='t') ? 'Kontrak':'Non Kontrak',
										'VTEMPO_LEAD'		=> $rs->fields['tempo_lead'],			
										'VDESC'					=> $rs->fields['description'],
										'VBANK'					=> ($rs->fields['coaid_bank']) ? $base->dbGetOne("SELECT coacode || ' - ' || coaname FROM gl_coa WHERE coaid = " . $rs->fields['coaid_bank']) : '',
										'VCONTACT_JABATAN'	=> $rs->fields['occupation'],
										'VCONTACT_DIVISION'	=> $rs->fields['division'],
										'VBLACKLIST_DESCRIPTION'        => $rs->fields['blacklist_description'],
										'IS_MOUT'				=> $rs->fields['is_mou'] == 't' ? 'checked' : '',
										'IS_MOUF'				=> $rs->fields['is_mou'] == 'f' ? 'checked' : '',
										'CBSEGMEN'			=> $rs_segmen->GetMenu2('ifirms_id', $rs->fields['ifirms_id'], true, false, 0, 'class="textbox" id="ifirms_id"'),
										'CBGROUP'			=> $rs_group->GetMenu2('ifirmg_id', $rs->fields['ifirmg_id'], true, false, 0, 'class="textbox" id="ifirmg_id"'),
										'VPLAFON'			=> $rs->fields['plafon'], //roh
							///			'COMBO_COA'			=> $rs->fields['coaid_ar'] !='' ? '<p1 style="font-size:12px;">'.$base->dbGetone("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ar']).'</p1>' : $rs_coa_ar->getMenu2('coaid_ar',$rs->fields['coaid_ar'],true,false,0,"class='textbox' id='coaid_ar' {$disabled_coa_ar}"), // untuk kebutuhan coa per per asuransi
										'COMBO_COA'                     => $disabled_coa_ar =='readonly' ? '<input type="hidden" name="coaid_ar" id="coaid_ar" value="'.$rs->fields['coaid_ar'].'"><p1 style="font-size:12px;">'.$base->dbGetone("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ar']).'</p1>' : $rs_coa_ar->getMenu2('coaid_ar',$rs->fields['coaid_ar'],true,false,0,"class='textbox' id='coaid_ar' {$disabled_coa_ar}"), 										
										'MESSAGE_COA'		=> $message_coa_ar,
										));
										
		}/*}}}*/

	function sub_model_report_list($base)
	{
		$tpl = $base->_get_tpl('model_laporan_penjamin_list.html');
		$tpl->defineDynamicBlock('row');
		$is_inpatient = $this->get_var('is_inpatient');
		
		$kol_name[0] = $base->getLang('Tanggal');
		$kol_name[1] = $base->getLang('No.RM');
		$kol_name[2] = $base->getLang('Nama Pasien');
		$kol_name[3] = $base->getLang('Hub/Status');
		$kol_name[4] = $base->getLang('Nama Perusahaan');
		$kol_name[5] = $base->getLang('Nama Pegawai/Nama Penanggung Jawab');
		$kol_name[6] = $base->getLang('No Pegawai / No Polis');
		$kol_name[7] = $base->getLang('Bagian');
		$kol_name[8] = 'Group';
		$kol_name[9] = $base->getLang('Jasa Dokter')." (Rp.)";
		$kol_name[10] = $base->getLang('Fisioterapi');
		$kol_name[11] = $base->getLang('Obat')." (Rp.)";
		$kol_name[12] = 'LAB (Rp.)';
		$kol_name[13] = 'Rad (Rp.)';
		$kol_name[14] = $base->getLang('Dibayar Pasien')." (Rp.)";		
		$kol_name[15] = $base->getLang('Diagnosa');
		$kol_name[16] = $base->getLang('Registrasi')." (Rp.)";
		$kol_name[17] = $base->getLang('Jasa Dokter Lainnya')." (Rp.)";
		$kol_name[18] = $base->getLang('Lain-lain')." (Rp.)";
		$kol_name[19] = $base->getLang('Jumlah')." (Rp.)";
		$kol_name[20] = $base->getLang('Dijamin/Asuransi')." (Rp.)";
		$kol_name[21] = $base->getLang('Dokter');
		$kol_name[22] = $base->getLang('Kelas Rawat');
		$kol_name[23] = $base->getLang('Rawat Dari');
		$kol_name[24] = $base->getLang('Rawat Sampai');
		$kol_name[25] = $base->getLang('Jml.Hari Rawat');
		$kol_name[26] = $base->getLang('Tarif Kmr Per Hari')." (Rp.)";
		$kol_name[27] = $base->getLang('Rumah Sakit')." (Rp.)";
		$kol_name[28] = 'Disc 2,5% (Rp.)';
		$kol_name[29] = $base->getLang('Sisa Tagihan')." (Rp.)";
		$kol_name[30] = $base->getLang('No Kwitansi');
		$kol_name[31] = $base->getLang('Jumlah Kuitansi')." (Rp.)";	
		
		$sql = "SELECT * FROM firm_piutang_tipe WHERE is_inpatient='".$is_inpatient."' ORDER BY nama_tipe";
		#$rs  = $base->dbQuery($sql);
		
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
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="12">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			$kolom = "";
			$data = unserialize($rs->fields['kolom_tampil']);
			if(!empty($data))
			{
				foreach($data as $k => $v)
				{
					#if($is_inpatient=='f')
					#	$kolom .= $kol_name_jalan[$v]."<br>";
					#else
					#	$kolom .= $kol_name_inap[$v]."<br>";	
					$kolom .= $this->arrKolPiutang[$v].", ";
				}
			}
			
			if($is_inpatient=='f')
				$sql = "SELECT * FROM insurance_firm WHERE fptid_jalan=".$rs->fields['fptid']." ORDER BY ifirm_name";
			else
				$sql = "SELECT * FROM insurance_firm WHERE fptid_inap=".$rs->fields['fptid']." ORDER BY ifirm_name";
				
			$rs_p = $base->dbQuery($sql);
			$firm = "";
			while(!$rs_p->EOF)
			{
				$firm .= $rs_p->fields['ifirm_name']."<br>";
				$rs_p->movenext();
			}
			
			$assign_firm = '[ <a href="?mod=penjamin_popup&cmd=assign_firm&fptid='.$rs->fields['fptid'].'&is_inpatient='.$is_inpatient.'&'.MYSID.'" onClick="NewWindow(this.href,\'assign_firm\',500,600,\'yes\');return false;">Edit '.$base->getLang('Perusahaan').'</a> ]<br>';
			$edit_kolom = '[ <a href="?mod=penjamin_popup&cmd=tipe_laporan_add&is_inpatient='.$is_inpatient.'&fptid='.$rs->fields['fptid'].'&'.MYSID.'" onClick="popFullScreen(this.href);return false;">Edit '.$base->getLang('Kolom').'</a> ]<br>';
			$delete = '[ <a href="?mod=penjamin_popup&cmd=delete_tipe_laporan&is_inpatient='.$is_inpatient.'&fptid='.$rs->fields['fptid'].'&'.MYSID.'" onClick="return window.confirm(\''.$base->getLang('Perusahaan yang termasuk laporan piutang ini harus diset lagi setelah penghapusan').'.\n'.$base->getLang('Hapus').' ?\');">'.$base->getLang('Hapus').'</a> ]<br>';
			
			$tpl->assignDynamic('row',array(
				'VNO'			=> $no,
				'VTIPE_NAME'	=> $rs->fields['nama_tipe'],
				'VKOLOM'		=> $kolom,
				'VFIRM'			=> $firm,
				'VFUNC'			=> $assign_firm.$edit_kolom.$delete,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
			
		$tpl->assign(array(
			'VIS_INP'	=> $is_inpatient,
			'TITLE'		=> ($is_inpatient=='f')?''.$base->getLang('Setup Laporan Piutang Rawat Jalan').'':''.$base->getLang('Setup Laporan Piutang Rawat Inap').'',
			'TAMBAH'	=> ($is_inpatient=='f')?''.$base->getLang('Tambah Tipe untuk Rawat Jalan').'':''.$base->getLang('Tambah Tipe untuk Rawat Inap').'',
			'Nama_Tipe'	=>$base->getLang('Nama Tipe'),
			'Kolom_Yang_Ditampilkan'=>$base->getLang('Kolom yang Ditampilkan'),
			'Digunakan_Oleh_Perusahaan'=>$base->getLang('Digunakan oleh Perusahaan'),
			'Fungsi'=>$base->getLang('Fungsi'),
			'SID'		=> MYSID
		));
		$this->tpl = $tpl;
	}
	
	function sub_tipe_laporan_add($base)
	{
		$is_inpatient = $this->get_var('is_inpatient');
		$fptid = $this->get_var('fptid');
			
		if($is_inpatient=='t') {
			$tpl = $base->_get_tpl('setup_tipe_laporan_perusahaan_inap.html');
			$optListKolom = "";
			if(!empty($this->arrKolPiutang) && is_array($this->arrKolPiutang)) foreach($this->arrKolPiutang as $k => $v) {
				if($this->arrOut[$k]=='') $optListKolom .= '<option value="'.$k.'">'.$base->getLang($v).'</option>';
				#else echo $v . '<br>';
			}
		} else {
			$tpl = $base->_get_tpl('setup_tipe_laporan_perusahaan_jalan.html');
			$optListKolom = "";			
			if(!empty($this->arrKolPiutang) && is_array($this->arrKolPiutang)) foreach($this->arrKolPiutang as $k => $v) {				
				if($this->arrIn[$k]=='') $optListKolom .= '<option value="'.$k.'">'.$base->getLang($v).'</option>';
				#else echo $v . '<br>';
			}
		}

		$tpl->assign(array(
			'VIS_INP'	=> $this->get_var('is_inpatient'),
			'Setup Tipe Laporan Piutang'=> $base->getlang('Setup Tipe Laporan Piutang'),
			'Tanggal'	=> $base->getlang('Tanggal'),
			'Nama Tipe'	=> $base->getlang('Nama Tipe'),
			'Deskripsi'	=> $base->getlang('Deskripsi'),
			'Kolom Tersedia'=> $base->getlang('Kolom Tersedia'),
			'Kolom Yang Ditampilkan'=> $base->getlang('Kolom Yang Ditampilkan'),
			'No.RM'		=> $base->getlang('No.RM'),
			'Nama Pasien'=> $base->getlang('Nama Pasien'),
			'Hub'=> $base->getlang('Hub'),
			'Nama Pegawai/Nama Penanggung Jawab'=> $base->getlang('Nama Pegawai/Nama Penanggung Jawab'),
			'Nama Perusahaan'=> $base->getlang('Nama Perusahaan'),
			'No.Polis/ No.Peg'=> $base->getlang('No Pegawai / No Polis'),
			'Bagian'	=> $base->getlang('Bagian'),
			'Registrasi'=> $base->getlang('Registrasi'),
			'Jasa Dokter'=> $base->getlang('Jasa Dokter'),
			'Jasa Dokter Lainnya'=> $base->getlang('Jasa Dokter Lainnya'),
			'Fisiotherapy'	=> $base->getlang('fisioterapi'),
			'Obat'		=> $base->getlang('Obat'),
			'Lainnya'	=> $base->getlang('Lain-lain'),
			'Jumlah'	=> $base->getlang('Jumlah'),
			'Dibayar Pasien'=> $base->getlang('Dibayar Pasien'),
			'Dijamin/Asuransi'=> $base->getlang('Dijamin/Asuransi'),
			'Periksa Dokter'=> $base->getlang('Periksa Dokter'),
			'Diagnosa'	=> $base->getlang('Diagnosa'),
			'Dokter'	=> $base->getlang('Dokter'),
			'Simpan'	=> $base->getlang('Simpan'),
			'Batal'		=> $base->getlang('Batal'),
			'Kelas Rawat'	=> $base->getlang('Kelas Rawat'),
			'Rawat Dari'	=> $base->getlang('Rawat Dari'),
			'Rawat Sampai'	=> $base->getlang('Rawat Sampai'),
			'Jml. Hari Rawat'=> $base->getlang('Jml.Hari Rawat'),
			'Tarif Kmr Per Hari'=> $base->getlang('Tarif Kmr Per Hari'),
			'Rumah Sakit'	=> $base->getlang('Rumah Sakit'),
			'Jasa Dokter'	=> $base->getlang('Jasa Dokter'),
			'Obat'			=> $base->getlang('Obat'),
			'Jumlah Kuitansi'	=> $base->getlang('Jumlah Kuitansi'),
			'Yang Dibayar Pasien'	=> $base->getlang('Yang Dibayar Pasien'),
			'Sisa Tagihan'	=> $base->getlang('Sisa Tagihan'),
			'Diagnosa'		=> $base->getlang('Diagnosa'),
			'Nomor Kuitansi'=> $base->getlang('No Kwitansi'),
			'Fisio'			=> $base->getlang('fisioterapi'),
			'optListKolom'	=> $optListKolom,
		));
		
		if($fptid != '')
		{
			$sql = "SELECT * FROM firm_piutang_tipe WHERE fptid=".$fptid;
			$rs  = $base->dbQuery($sql);			
			$data = $rs->fields['kolom_tampil'];
			$data = unserialize($data);
			
			if(is_array($data) && !empty($data))
			{
				$impData = implode(",",$data);
			}
						
			$tpl->assign(array(
				'VNAMA_TIPE'	=> $rs->fields['nama_tipe'],
				'VDESC'			=> $rs->fields['description'],
				'VDISC'			=> round($rs->fields['discount'],2),
				'INIT_KOLOM'	=> "init_kolom(Array(".$impData."));",
				'VFPTID'		=> $fptid,
			));
		}
		else
		{
			$tpl->assign(array(
				'VNAMA_TIPE'	=> '',
				'VDESC'			=> '',
				'VDISC'			=> '',
				'INIT_KOLOM'	=> '',
				'VFPTID'		=> '',
			));
		}
		$this->tpl = $tpl;
	}
	
	function sub_act_add_tipe_laporan($base)
	{
		$is_inpatient = $this->get_var('is_inpatient');
		$kolom = $this->get_var('kolom');

		$fptid = $this->get_var('fptid');
		
		if(!empty($kolom) && is_array($kolom))
		{
			foreach($kolom as $k => $v)
			{
				if($v == '') continue;
				$data[] = $v;
			}			
		}
				
		if(empty($data)) {
			die('<script language="javascript">
					alert(\''.$base->getLang('Kolom yang dipilih masih kosong').'\');
					window.location.replace(\'?mod=penjamin_popup&cmd=tipe_laporan_add&is_inpatient='.$is_inpatient.'&fptid='.$fptid.'&'.MYSID.'\');
				</script>');
		}
		
		$record['nama_tipe'] 	= $this->P['nama_tipe'];
		$record['description'] 	= $this->P['description'];
		$record['kolom_tampil']	= serialize($data);		
		$record['modify_id'] 	= $_SESSION['userdata']->pid;
		$record['discount'] 	= str_replace(",",".",$this->P['discount']);
			
		if($fptid!='') // EDIT
		{
			$sql = "SELECT * FROM firm_piutang_tipe WHERE fptid=".$fptid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $record);
		}
		else // ADD NEW
		{
			$record['create_id']	= $_SESSION['userdata']->pid;
			$record['is_inpatient'] = $is_inpatient;
			$sql = "SELECT * FROM firm_piutang_tipe WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record);
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		#$base->db->debug = true;
		
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			#$base->db->rollBackTrans();
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = true;
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		die('underConstruction');
	}
	
	function sub_delete_tipe_laporan($base)
	{
		$is_inpatient = $this->get_var('is_inpatient');
		$fptid = $this->get_var('fptid');
		
		$sqlu = array();
		if($is_inpatient=='f')	
			$sqlu[] = "UPDATE insurance_firm SET fptid_jalan=NULL WHERE fptid_jalan=".$fptid;
		else
			$sqlu[] = "UPDATE insurance_firm SET fptid_inap=NULL WHERE fptid_inap=".$fptid;
		
		$sqlu[] = "DELETE FROM firm_piutang_tipe WHERE fptid=".$fptid;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		#$base->db->debug = true;
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}		
		if($ok)
		{
			#$base->db->rollBackTrans();
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = true;
		die("<script language='javascript'>window.location.replace('?mod=penjamin&cmd=model_report_list&is_inpatient=".$is_inpatient."&".MYSID."');</script>");
	}
	
	function sub_assign_firm($base)
	{
		$tpl = $base->_get_tpl('assign_firm.html');
		$tpl->defineDynamicBlock('row');
		
		$is_inpatient = $this->get_var('is_inpatient');
		$fptid = $this->get_var('fptid');
		
		if($is_inpatient=='f')
			$sql = "SELECT * FROM insurance_firm WHERE fptid_jalan=".$fptid." OR fptid_jalan IS NULL ORDER BY ifirm_name";
		else
			$sql = "SELECT * FROM insurance_firm WHERE fptid_inap=".$fptid." OR fptid_inap IS NULL ORDER BY ifirm_name";
			
		$rs  = $base->dbQuery($sql);
		
		$no = 1;
		while(!$rs->EOF)
		{
			$field = ($is_inpatient=='f')?'fptid_jalan':'fptid_inap';
			if($rs->fields[$field]!='')
				$chk = '<input type="checkbox" name="firm['.$rs->fields['ifirm_id'].']" id="firm['.$rs->fields['ifirm_id'].']" value="'.$rs->fields['ifirm_id'].'" CHECKED>';
			else
				$chk = '<input type="checkbox" name="firm['.$rs->fields['ifirm_id'].']" id="firm['.$rs->fields['ifirm_id'].']" value="'.$rs->fields['ifirm_id'].'">';

			$tpl->assignDynamic('row',array(
				'VNO'			=> $no,
				'VFIRM_NAME'	=> $rs->fields['ifirm_name'],
				'VCHK'			=> $chk,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		$tpl->assign(array(
			'VIS_INP'	=> $is_inpatient,
			'VFPTID'	=> $fptid,
			'Nama Perusahaan'	=> $base->getLang('Nama Perusahaan'),
			'Pilihan'	=> $base->getLang('Pilihan'),
			'Simpan'	=> $base->getLang('simpan'),
		));
		$this->tpl = $tpl;
	}

	function sub_act_assign_firm($base)
	{
		$is_inpatient = $this->get_var('is_inpatient');
		$fptid = $this->get_var('fptid');
		$firm = $this->get_var('firm');
		
		if($is_inpatient=='f')
			$sqlu[] = "UPDATE insurance_firm SET fptid_jalan=NULL WHERE fptid_jalan=".$fptid;
		else
			$sqlu[] = "UPDATE insurance_firm SET fptid_inap=NULL WHERE fptid_inap=".$fptid;
		
		if(!empty($firm) && is_array($firm))
		{
			foreach($firm as $k => $v)
			{
				if($is_inpatient=='f')
					$sqlu[] = "UPDATE insurance_firm SET fptid_jalan=".$fptid." WHERE ifirm_id=".$v;
				else
					$sqlu[] = "UPDATE insurance_firm SET fptid_inap=".$fptid." WHERE ifirm_id=".$v;
			}
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$base->db->debug = true;
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		if($ok)
		{
			#$base->db->rollBackTrans();
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = true;
		#die();
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		
		
	}
	
	function sub_model_report_fields($base)
	{
		$tpl = $base->_get_tpl('firm_model_report_fields.html');
		$tpl->definedynamicBlock('row');
		$sql = "SELECT * FROM firm_piutang_fields ORDER BY fpfid";
		$rs = $base->dbQuery($sql);
		
		if(!$rs->EOF) while(!$rs->EOF) {
			$tpl->assignDynamic('row', $rs->fields);
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
				'title'			=>	$base->getLang('Setup Laporan Kolom Piutang'),
				'nama_fields'	=>	$base->getLang('Kolom'),
				'script_sql'	=>	$base->getLang('Script SQL'),
				'tambah'		=>	$base->getLang('Tambah'),
				'sid'			=>	MYSID
			));
		
		$this->tpl = $tpl;
	}
		
		/**
		* fungsi sub_cek_penjamin
		* digunakan untuk mengecek jika perusahaan adalah 'termasuk penjamin', maka di cek apakah nama yang digunakan sudah ada atau belum
		* @author : icep
		* 28-06-2012
		*/
		function sub_cek_penjamin($base)/*{{{*/
	{
		 $ditemukan 	= 0;
			 $ifirm_name = $this->get_var('ifirm_name', '');
			 $cek = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_name='".$ifirm_name."' ");
			 if($cek!=''){
						$ditemukan = 1;
			 }else{
						 $ditemukan = 0;
			 }
			 die("$ditemukan");
	}/*}}}*/
	
	function _uploadFileMOU ($base, $ifirm_id = 0, $act = '')
	{
		$dir = "pdf/";	
		$no = 1;

		$cek = $base->dbGetOne("SELECT COUNT(*) FROM insurance_firm_files WHERE ifirm_id = ".$ifirm_id);
		if ($cek > 0) $no = $cek + 1;

		$files_name = $base->get_uploaded_files('pdfFile', array("pdf"), false, true);
		$cek_name = $base->dbGetOne("SELECT filename FROM insurance_firm_files WHERE filename = '".$files_name[0]['name']."'");
		if ($cek_name) die("<script type='text/javascript'>alert('Nama File Sudah Ada');window.location.replace('?mod=penjamin_add&ifirm_id=".$ifirm_id."&action=".$act."&".MYSID."');</script>");

		//Start Upload
			$files = $base->get_uploaded_files('pdfFile', array("pdf"), false);
			if (count($files) > 0)
			{
			$handle = opendir($dir);
			$max = 0;

				while (false !== ($file = readdir($handle)))
				{
					$match = preg_match("/".$noreg."_".$romid."_".$roid."_"."/i", $file);
					$is_file = is_file($dir.$file);

						if (!$is_file) continue;

				if (!$match) continue;

						$no_urut = intval(substr($file, -7, 4));

						if ($no_urut > $max) $max = $no_urut;
				}

				$next_urut = $this->add_zero($max + 1, 4);
				closedir($handle);

			if (stristr(substr($files[0]['name'], -3, 3), 'dcm') !== FALSE) //dicom
			{
						$namafile = $no.'.pdf';
						$namafile = $files_name[0]['name'];
						$fp = fopen($dir.$namafile,'w');
						fwrite($fp,$files[0]['content']);
						fclose($fp);
					}
					else
					{
						$namafile = $no.'.pdf';
						$namafile = $files_name[0]['name'];
						$fp = fopen($dir.$namafile, 'w');
						fwrite($fp, $files[0]['content']);
						fclose($fp);
					}

					$userid = $_SESSION['userdata']->pid;

					$sql = "INSERT INTO insurance_firm_files (ifirm_id, filename, create_id) VALUES (".$ifirm_id.", '".$files_name[0]['name']."', ".$userid.")";
			$rs = $base->dbQuery($sql);
		}

		return $rs;
	}

	function sub_hapus_file_act ($base)
	{
		$ifirm_id = $this->get_var('ifirm_id', 0);
		$iffid = $this->get_var('iffid', 0);

		$ok = $this->_DeleteFileMOU($base, $ifirm_id, $iffid);

		if ($ok)
		{
			die("<script type='text/javascript'>
				alert('File Berhasil Dihapus');
				window.location.replace('?mod=penjamin_add&ifirm_id=".$ifirm_id."&action=edit&".MYSID."');
			</script>");
		}
		else
		{
			die("<script type='text/javascript'>
				alert('File Gagal Dihapus');
				window.location.replace('?mod=penjamin_add&ifirm_id=".$ifirm_id."&action=edit&".MYSID."');
			</script>");
		}
	}

	function _DeleteFileMOU ($base, $ifirm_id = 0, $iffid = 0)
	{
	$sql = "SELECT * FROM insurance_firm_files WHERE ifirm_id = ".$ifirm_id;
	$rs = $base->dbQuery($sql);

	while (!$rs->EOF)
		{
			$filename = $rs->fields['filename'];

			if ($iffid != 0 && $iffid == $rs->fields['iffid']) $hapus = true;
			elseif ($iffid == 0) $hapus = true;
			else $hapus = false;

			if ($hapus)
				$is_del = @unlink('pdf/'.$filename) or die('<script>alert("PDF can not be deleted"); window.history.back(-1);</script>');

			$rs->MoveNext();
		}

	if ($iffid != 0)
		$rs = $base->dbQuery("DELETE FROM insurance_firm_files WHERE iffid = ".$iffid);
	else
				$rs = $base->dbQuery("DELETE FROM insurance_firm_files WHERE ifirm_id = ".$ifirm_id);

			return $rs;
	}

	function sub_check_insurance_name($base) 
	{
		$is_exist = $base->dbGetone("SELECT COUNT(ifirm_id) FROM insurance_firm WHERE ifirm_name = '{$this->get_var('name')}'");
		if($is_exist > 0) $j['exist'] = 1;
		else $j['exist'] = 0;

		die(json_encode($j));
	}

	function sub_penjamin_setup_coa($base)/*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug=true;
		$tpl = $base->_get_tpl('penjamin_setup_coa.html');
		$tpl->defineDynamicBlock(array('row'));

		$name=$this->get_var('name');
		$stat=$this->get_var('stat','f');

		if ($this->get_var('xls') == 'yes')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=penjamin_setup_coa.xls');
		}			

		$rsstat = $base->dbQuery("SELECT 'ALL','x' UNION ALL SELECT 'Aktif','f' UNION ALL SELECT 'Nonaktif','t'");
		$cbstat = $rsstat->getMenu2('stat', $stat, true, 0, true, 'id="stat" class="textbox"');

		$tpl->assign(array(
			'VNAMA'			=> $name,
			'CBSTAT'		=> $cbstat,
			'SID'			=> MYSID,
		));

		$addsql = "";
		if ($stat != "x") $addsql .= " AND a.is_del = '".$stat."'";
		if ($name != "") $addsql .= " AND (upper(coaname) LIKE '%".strtoupper($name)."%' OR upper(coacode) LIKE '%".strtoupper($name)."%') ";

		$sql = "SELECT a.*,MYCONCATS(c.coacode, MYCONCATS(' :: ', c.coaname)) as coaname
				from setup_coa_insurance a,gl_coa c
				where a.coaid = c.coaid --AND a.is_del IS NOT TRUE  
				$add_bank $addsql ";
	
		if(!empty($this->P)) $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		foreach($arr as $k => $v) {
			if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
		}

		$link .= $add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link;

		$p = new TeraNavbar($base,'row');
		$maxnum = 30;

		if ($this->get_var('xls') == 'yes')
		{
			$rs = $base->dbquery($sql); //ngga ada paging
		}
		else
		{
			$rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
		}

		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="4">'.$base->getLang('tidak ada data').'</td></tr>');
		}

		$det=0;
		$no = 1*$arr['row']*30;
		while(!$rs->EOF)
		{
			if ($rs->fields['is_del']=='t') {
				$STAT_VAL = 'AKTIFKAN';
				$bg = '#ffc2b4';
				$status = 'NON AKTIF';

				$fungsi="<input class=\"btn btn-default\" onclick=\"confirm_fungtion('?mod=penjamin_noheader&cmd=penjamin_add_setup_coa&act=3&id=".$rs->fields['sciid']."&main=t','3');\" type=\"button\" name=\"btn_add\" value=".$STAT_VAL.">";
			}else{
				$STAT_VAL = 'NONAKTIFKAN';
				$bg = '';
				$status = 'AKTIF';

				$fungsi="<input class=\"btn btn-default\" onclick=\"confirm_fungtion('?mod=penjamin_noheader&cmd=penjamin_add_setup_coa&act=2&id=".$rs->fields['sciid']."','2');\" type=\"button\" name=\"btn_add\" value='EDIT'>";
				$fungsi.="<input class=\"btn btn-default\" onclick=\"confirm_fungtion('?mod=penjamin_noheader&cmd=penjamin_add_setup_coa&act=3&id=".$rs->fields['sciid']."&main=t','3');\" type=\"button\" name=\"btn_add\" value=".$STAT_VAL.">";
			}
			
			$no++;
			$det++;

			$tpl->assignDynamic('row',array(
				'bg'		=> $bg,
				'VNO'		=> $no,
				'VDET'		=> $det,
				'VNAME'		=> $rs->fields['nama_supp'],
				'FUNGSI'	=> $fungsi,
				'VCOA_NAME'	=> $rs->fields['coaname'],
				//'VTUNAI'	=> $rs->fields['is_tunai'] == 't' ? 'Tunai' : 'Non Tunai',
				'VSTATUS'	=> $status
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_penjamin_add_setup_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('penjamin_add_setup_coa.html');

		$kode = $this->get_var('id');
		$coaid = $this->get_var('coaid');

		if ($kode != ''  && $this->get_var('main') != 't')
		{
			$sq_load = "SELECT * FROM setup_coa_insurance WHERE sciid = '".$kode."'";
			$rs_load = $base->dbQuery($sq_load);

			$coaid = $rs_load->fields['coaid'];

			$sql_cek_coa_ar = "SELECT b.bpid
							FROM regpatient a 
									INNER JOIN bill_patient b ON b.regpid = a.regpid
							WHERE b.coaid_ar = {$coaid}
							UNION ALL 
							SELECT a.bpid FROM bill_patient_payment a WHERE a.ifirm_id > 0 AND a.coaid = {$coaid}";
			$rs_cek_coa_ar = $base->dbQuery($sql_cek_coa_ar);

			if(!$rs_cek_coa_ar->EOF) {				                
				die('<script language="javascript">alert(\'COA Tidak bisa dirubah karena sudah ada transaksi billing\');window.close();</script>');
			}
		}

		// add
		if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
		{
			if (!function_exists('json_encode'))
			{
		   		function json_encode ($data)
				{
	        		$json = New Services_JSON();
	        		return ($json->encode($data));
		    	}
			}

			// Future-friendly json_decode
			if (!function_exists('json_decode'))
			{
	    		function json_decode ($data)
				{
        			$json = New Services_JSON();
        			return ($json->decode($data));
    			}
			}

			$cek_data = $base->dbGetOne("SELECT count(coaid) from setup_coa_insurance where coaid = ".$coaid."");

			if ($coaid == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
	      	}
	      	else if ($cek_data > 0)
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA SUDAH ADA DI LIST !!!';
	      	}
		    else
			{

				$data['coaid'] 			= $this->get_var('coaid');
				$data['create_time']	= 'now()';
				$data['create_id']   	= $this->S['userdata']->pid;
				$data['modify_time']	= 'now()';
				$data['modify_id']    	= $this->S['userdata']->pid;

				$sql = "SELECT * FROM setup_coa_insurance WHERE 1 = 2";
				$rs = $base->dbQuery($sql);
				$sql_add = $base->db->getInsertSQL($rs, $data);
				$rs = $base->dbQuery($sql_add);

				if ($rs) {
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Disimpan';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Input Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		// edit
		if ($this->get_var('main') == 't' && $this->get_var('act') == '2')
		{			
			$cek_data = $base->dbGetOne("SELECT count(coaid) from setup_coa_insurance where coaid = ".$coaid."");

			$sql = "UPDATE setup_coa_insurance
					SET
						coaid = '".$coaid."',
						modify_id = '".$this->S['userdata']->pid."',
						modify_time = 'now()'
					WHERE sciid = '".$kode."'";
			$rs = $base->dbQuery($sql);

			if ($rs)
			{
				$res['status']	= 'ok';
				$res['message']	= 'Data Berhasil Dirubah';
			}
			else
			{
				$res['status']	= 'failed';
				$res['message']	= 'Gagal Rubah Data...??';
			}

			echo json_encode($res);
			die();
		}

		// non aktif
		if ($this->get_var('main') == 't' && $this->get_var('act') == '3')
		{
			//$base->db->debug=true;
            $coaid = $base->dbGetone("SELECT coaid FROM setup_coa_insurance WHERE sciid = '".$kode."'");
            $rse = $base->dbQuery("SELECT ifirm_name FROM insurance_firm  WHERE coaid_ar = ".$coaid." AND is_del <> 't'");
            $nmsupp = '';
            while (!$rse->EOF) {
            	$nmsupp .= $rse->fields['ifirm_name']."\n";
            	$rse->movenext();
            }
            // echo $nmsupp;

            if ($nmsupp) 
            {
                $res['status']	= 'failed';
                $res['message']	= 'COA tidak dapat di nonaktifkan , karena masih terikat dengan beberapa penjamin sebagai berikut : '."\n".$nmsupp;
            }
            else
            {
            	$cek_del = $base->dbGetone("SELECT is_del FROM setup_coa_insurance WHERE sciid = '".$kode."'");
            	if ($cek_del=='t') {
            		$sql = "UPDATE setup_coa_insurance
							SET
								is_del = 'f',
								delete_id = '".$this->S['userdata']->pid."',
								delete_time = 'now()'
							WHERE sciid = '".$kode."'";	
					$msg = 'Data berhasil di aktifkan';
            	}else{
            		$sql = "UPDATE setup_coa_insurance
							SET
								is_del = 't',
								delete_id = '".$this->S['userdata']->pid."',
								delete_time = 'now()'
							WHERE sciid = '".$kode."'";	
					$msg = 'Data berhasil di Nonaktifkan';
            	}
				$rs = $base->dbQuery($sql);

    			if ($rs)
    			{
    				$res['status']	= 'ok';
    				$res['message']	= $msg;
    			}
    			else
    			{
    				$res['status']	= 'failed';
    				$res['message']	= 'Gagal Update Data';
    			}
            }

			echo json_encode($res);
			die();
		}

		$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
						FROM gl_coa a
						WHERE  a.is_del='f' AND a.allow_post IS TRUE AND COALESCE(a.is_valid,'f') = 't'
						ORDER BY a.coacode";

		$rs_coaid = $base->dbQuery($sql_coaid);
		$combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, true, 'id="coaid" class="textbox"');

		$tpl->assign(array(
			'MYSID'				=> MYSID,
			'ID'				=> $this->get_var('id'),
			'VCOAID'		   	=> $combcoaid,
            'ACT'		       	=> $this->get_var('act'),
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_tpa($base)/*{{{*/
	{
		//$base->db->debug = false;

		$exc       = $this->get_var('exc');
		$tpa_name  = $this->get_var('tpa_name');
		$xls       = $this->get_var('xls', '');

		// =========================
		// TEMPLATE
		// =========================
		if ($exc) {

			$tpl = $base->_get_tpl("tenaga_medis_excel.html");

			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');

			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd       = fopen($filename, "r");
			$css      = fread($fd, filesize($filename));
			fclose($fd);

			$tpl->assign('STYLE.CSS', $css);

		} else {

			$tpl = $base->_get_tpl("list_tpa.html");

			if ($xls == 't') {
				$export_title = 'Master Data TPA';
				$export_time  = date('Y-m-d H.i.s');
				$xls_filename = $export_title . ' - ' . $export_time . '.xls';
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename="' . $xls_filename . '"');
			}
		}

		$tpl->defineDynamicBlock('row');

		// =========================
		// SEARCH
		// =========================
		if ($tpa_name != "") {
			$add_sql = "WHERE LOWER(tpa_name) LIKE LOWER('%$tpa_name%')";
		} else {
			$add_sql = "ORDER BY mtid ASC";
		}

		$sql = "SELECT * FROM mst_tpa $add_sql";
		$rs  = $base->dbQuery($sql);

		$no = 1;

		if ($rs->EOF) {

			$tpl->assign('row', $base->getLang('Tidak ada data'));

		} else {

			while (!$rs->EOF) {

				$mtid   = $rs->fields['mtid'];
				$status = $rs->fields['is_status'];

				// tombol status
				if ($status == 't') {
					$btn = "
						<a href='?mod=penjamin&cmd=update_status&mtid=$mtid' style='text-decoration:none;'>
							<input type='button' class='btn btn-default' value='NON-AKTIFKAN'/>
						</a>
					";
				} else {
					$btn = "
						<a href='?mod=penjamin&cmd=update_status&mtid=$mtid' style='text-decoration:none;'>
							<input type='button' class='btn btn-default' value='AKTIFKAN'/>
						</a>
					";
				}

				$tpl->assignDynamic('row', array(
					'vno'    => $no++,
					'VK'     => $rs->fields['tpa_name'],
					'FUNGSI' => ($xls == 't') ? ($status == 't' ? 'Aktif' : 'Non-Aktif') : $btn
				));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		// =========================
		// STATIC
		// =========================
		if ($xls == 't') {
			$search_form = '';
		} else {
			$search_form = '
			<form name="frm" id="frm" method="POST" action="" class="forms">
				<input type="hidden" name="aksi" id="aksi" value="" />
				<header>' . $base->getLang('Master Data TPA') . '</header>
				<div class="padding-10 form-bg">
					<fieldset>
						<div>
							<label>TPA (Third Party Administrator)</label>
							<input type="text" name="tpa_name" id="tpa_name" value="' . htmlspecialchars($tpa_name) . '"/>
						</div>
					</fieldset>
				</div>
				<footer>
					<div class="left">
						<input class="btn btn-default" type="button" name="Button" value="Tambah" onClick="window.location.replace(\'?mod=penjamin&cmd=add_tpa\')" />
					</div>
					<input class="btn btn-primary" type="submit" name="Submit" value="Cari" />
					&nbsp;
					<a href="?mod=penjamin_noheader&cmd=list_tpa&xls=t&tpa_name=' . urlencode($tpa_name) . '" target="_blank">
						<input class="btn btn-success" type="button" value="Export Excel" />
					</a>
				</footer>
			</form>';
		}

		$tpl->assign(array(
			'pekerjaan'   => $base->getLang('TPA'),
			'LIST TITLE'  => $base->getLang('Master Data TPA'),
			'no'          => $base->getLang('No'),
			'aksi'        => $base->getLang('Aksi'),
			'SEARCH_FORM' => $search_form,
		));

		$this->tpl = $tpl;

	}/*}}}*/
	
	function sub_add_tpa($base)/*{{{*/
	{
		//$base->db->debug = false;

		$exc       = $this->get_var('exc');
		$tpa_name  = $this->get_var('tpa_name');

		// =========================
		// TEMPLATE
		// =========================
		if ($exc) {

			$tpl = $base->_get_tpl("tenaga_medis_excel.html");

			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');

			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd       = fopen($filename, "r");
			$css      = fread($fd, filesize($filename));
			fclose($fd);

			$tpl->assign('STYLE.CSS', $css);

		} else {

			$tpl = $base->_get_tpl("add_tpa.html");
		}

		// =========================
		// GENERATE ID
		// =========================
		$sql_id  = "SELECT mtid FROM mst_tpa ORDER BY mtid DESC LIMIT 1";
		$rs_id   = $base->dbQuery($sql_id);
		$id_baru = $rs_id->fields['mtid'] + 1;

		$user = $this->S['userdata']->pid;

		// =========================
		// INSERT
		// =========================
		if ($this->get_var('aksi') == 'ok') {

			$sql_insert = "
				INSERT INTO mst_tpa (mtid, tpa_name, create_id, modify_id)
				VALUES ($id_baru, '$tpa_name', $user, $user)
			";

			$ok = $base->dbQuery($sql_insert);

			if ($ok) {

				$base->db->commitTrans();

				echo "
					<script>
						window.alert('TPA Berhasil Ditambahkan!');
						location.replace('?mod=penjamin&cmd=list_tpa');
					</script>
				";

			} else {

				$base->db->rollbackTrans();

				echo "
					<script>
						window.alert('Gagal Menambah TPA!');
						location.replace('?mod=penjamin&cmd=list_tpa');
					</script>
				";
			}
		}

		// =========================
		// STATIC
		// =========================
		$tpl->assign(array(
			'LIST TITLE' => $base->getLang('Master Data TPA'),
			'Tambah'     => $base->getLang('Tambah'),
			'BATAL'      => $base->getLang('Batal'),
			'SID'        => MYSID
		));

		$this->tpl = $tpl;

	}/*}}}*/


	function sub_update_status($base)/*{{{*/
	{
		//$base->db->debug = true;

		$mtid = $this->get_var('mtid');

		$sql = "SELECT * FROM mst_tpa WHERE mtid = '$mtid'";
		$rs  = $base->dbQuery($sql);

		// =========================
		// TOGGLE STATUS
		// =========================
		if ($rs->fields['is_status'] == 't') {
			$status = 'f';
		} else {
			$status = 't';
		}

		$sql_update = "
			UPDATE mst_tpa
			SET is_status = '$status'
			WHERE mtid = '$mtid'
		";

		$base->dbQuery($sql_update);

		echo "
			<script>
				window.location.replace('?mod=penjamin&cmd=list_tpa');
			</script>
		";

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_list_insurance_corporate($base)
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('list_insurance_corporate.html');
		$tpl->defineDynamicBlock('row');

		$coorporate_name = $this->get_var('coorporate_name');

		$sql = "
			SELECT 'MC_' || mcid AS id, coorporate_name
			FROM mst_coorporate_insurance
			WHERE is_status = 't'
			AND UPPER(coorporate_name) LIKE UPPER('%{$coorporate_name}%')
			ORDER BY coorporate_name
		";

		$rs = $base->db->Execute($sql);

		if($rs->EOF)
		{
			$tpl->assign('row',
				'<tr><td colspan="2">Data tidak ditemukan</td></tr>');
		}

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',$rs->fields);
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign('coorporate_name',$coorporate_name);

		$this->tpl = $tpl;
	}

	function sub_list_corporate_insurance($base)
	{
		$corp_name = $this->get_var('corp_name');
		$xls       = $this->get_var('xls', '');
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
		// filter status mapping perujuk: '' = semua, 'sudah' = sudah mapping, 'belum' = belum mapping
		$status_mapping = $this->get_var('status_mapping', '', 'txt');
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

		$tpl = $base->_get_tpl("list_corporate_insurance.html");
		$tpl->defineDynamicBlock('row');

		if ($xls == 't') {
			$export_title = 'Master Corporate Insurance';
			$export_time  = date('Y-m-d H.i.s');
			$xls_filename = $export_title . ' - ' . $export_time . '.xls';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="' . $xls_filename . '"');
		}

		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
		// SEARCH + info perujuk hasil mapping (perujuk_luar_perusahaan_relasi, relasi 1 ke 1)
		$where_list = array();
		if ($corp_name != "") {
			$where_list[] = "LOWER(m.coorporate_name) LIKE LOWER('%$corp_name%')";
		}
		if ($status_mapping == 'sudah') {
			$where_list[] = "p.plid IS NOT NULL";
		} elseif ($status_mapping == 'belum') {
			$where_list[] = "p.plid IS NULL";
		}
		$add_sql = (count($where_list) > 0) ? "WHERE ".implode(" AND ", $where_list) : "";

		$sql = "
			SELECT m.mcid, m.coorporate_name, m.is_status, p.nama AS nama_perujuk
			FROM mst_coorporate_insurance m
			LEFT JOIN perujuk_luar_perusahaan_relasi r
				ON r.mcid = m.mcid AND r.is_del IS NOT TRUE
			LEFT JOIN perujuk_luar p
				ON p.plid = r.plid AND p.is_del IS NOT TRUE
			$add_sql
			ORDER BY m.mcid ASC
		";

		$rs = $base->dbQuery($sql);

		$no = 1;

		if ($rs->EOF) {

			$tpl->assign('row',
				'<tr><td colspan="4">Tidak ada data</td></tr>');
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

		} else {

			while (!$rs->EOF) {

				$mcid   = $rs->fields['mcid'];
				$status = $rs->fields['is_status'];

				// tombol status
				if ($status == 't') {
					$btn = "
					<a href='?mod=penjamin
								&cmd=update_status_corporate
								&mcid=$mcid'>
						<input type='button'
							class='btn btn-default'
							value='NON-AKTIFKAN'/>
					</a>";
				} else {
					$btn = "
					<a href='?mod=penjamin
								&cmd=update_status_corporate
								&mcid=$mcid'>
						<input type='button'
							class='btn btn-default'
							value='AKTIFKAN'/>
					</a>";
				}

				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
				$btn .= "
					<input type='button'
						class='btn btn-primary'
						value='MAPPING PERUJUK'
						onclick=\"NewWindow('?mod=penjamin_noheader&cmd=corporate_perujuk_mapping&mcid=$mcid&".MYSID."','mapping_perujuk','900','600','yes');return false;\"/>";

				$tpl->assignDynamic('row', array(
					'vno'      => $no++,
					'VNAME'    => $rs->fields['coorporate_name'],
					'VPERUJUK' => $rs->fields['nama_perujuk'],
					'FUNGSI'   => ($xls == 't') ? ($status == 't' ? 'Aktif' : 'Non-Aktif') : $btn
				));
				// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		if ($xls == 't') {
			$search_form = '';
		} else {
			$search_form = '
			<form name="frm" id="frm" method="POST" action="" class="forms">
				<input type="hidden" name="aksi" id="aksi" value="" />
				<header>Master Corporate Insurance</header>
				<div class="padding-10 form-bg">
					<fieldset>
						<div>
							<label>Master Corporate Insurance</label>
							<input type="text" name="corp_name" value="' . htmlspecialchars($corp_name) . '">
						</div>
					</fieldset>
					<!-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START -->
					<fieldset>
						<div>
							<label>Status Mapping Perujuk</label>
							<select name="status_mapping" id="status_mapping">
								<option value="">Semua</option>
								<option value="sudah" ' . ($status_mapping == 'sudah' ? 'selected="selected"' : '') . '>Sudah Mapping</option>
								<option value="belum" ' . ($status_mapping == 'belum' ? 'selected="selected"' : '') . '>Belum Mapping</option>
							</select>
						</div>
					</fieldset>
					<!-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END -->
				</div>
				<footer>
					<div class="left">
						<input class="btn btn-default" type="button" name="Button" value="Tambah" onClick="window.location.replace(\'?mod=penjamin&cmd=add_corporate_insurance\')" />
					</div>
					<input class="btn btn-primary" type="submit" name="Submit" value="Cari" />
					&nbsp;
					<!-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START -->
					<a href="?mod=penjamin_noheader&cmd=list_corporate_insurance&xls=t&corp_name=' . urlencode($corp_name) . '&status_mapping=' . urlencode($status_mapping) . '" target="_blank">
					<!-- FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END -->
						<input class="btn btn-success" type="button" value="Export Excel" />
					</a>
				</footer>
			</form>';
		}

		$tpl->assign(array(
			'LIST TITLE'  => 'Master Corporate Insurance',
			'TAMBAH_URL'  => '?mod=penjamin&cmd=add_corporate_insurance',
			'SEARCH_FORM' => $search_form,
		));

		$this->tpl = $tpl;
	}

	function sub_add_corporate_insurance($base)
	{
		$tpl = $base->_get_tpl("add_corporate_insurance.html");

		$corp_name = $this->get_var('corp_name');
		$user      = $this->S['userdata']->pid;

		// Generate ID
		$sql_id  = "
			SELECT mcid
			FROM mst_coorporate_insurance
			ORDER BY mcid DESC
			LIMIT 1
		";
		$rs_id   = $base->dbQuery($sql_id);
		$id_baru = $rs_id->fields['mcid'] + 1;

		// INSERT
		if ($this->get_var('aksi') == 'ok')
		{
			$sql_insert = "
				INSERT INTO mst_coorporate_insurance
				(mcid, coorporate_name,
				create_id, modify_id)
				VALUES
				($id_baru,
				'$corp_name',
				$user,
				$user)
			";

			$ok = $base->dbQuery($sql_insert);

			if ($ok) {

				echo "
				<script>
				alert('Corporate berhasil ditambahkan!');
				location.replace(
					'?mod=penjamin&cmd=list_corporate_insurance'
				);
				</script>";
				exit;
			}
			else {

				echo "
				<script>
				alert('Gagal menambah corporate!');
				history.back();
				</script>";
			 exit;
			}
		}

		$tpl->assign(array(
			'LIST TITLE' => 'Tambah Corporate Insurance',
			'SID' => MYSID
		));

		$this->tpl = $tpl;
	}


	function sub_update_status_corporate($base)
	{
		$mcid = $this->get_var('mcid');

		$sql = "
			SELECT is_status
			FROM mst_coorporate_insurance
			WHERE mcid = '$mcid'
		";
		$rs = $base->dbQuery($sql);

		if ($rs->fields['is_status'] == 't')
			$status = 'f';
		else
			$status = 't';

		$sql_update = "
			UPDATE mst_coorporate_insurance
			SET is_status = '$status'
			WHERE mcid = '$mcid'
		";

		$base->dbQuery($sql_update);

		echo "
		<script>
		window.location.replace(
			'?mod=penjamin&cmd=list_corporate_insurance'
		);
		</script>";

		$this->tpl = $tpl;
	}

	// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
	// Popup mapping Corporate Insurance (mst_coorporate_insurance) ke Perujuk (perujuk_luar) bertipe
	// PERUSAHAAN / CORPORATE_INSURANCE. Relasi 1 ke 1: satu corporate hanya punya satu perujuk aktif,
	// dan satu perujuk hanya boleh dimapping ke satu corporate.
	public function sub_corporate_perujuk_mapping($base)
	{
		$tpl = $base->_get_tpl('corporate_perujuk_mapping.html');
		$tpl->defineDynamicBlock('row');

		$mcid         = $this->get_var('mcid', '', 'int');
		$nama_perujuk = $this->get_var('nama_perujuk', '', 'txt');
		$tipe_perujuk = $this->get_var('tipe_perujuk', '', 'int');

		// nama corporate + perujuk yang sedang dimapping ke corporate ini
		$rs_corporate = $base->dbQuery("SELECT c.coorporate_name, p.plid, p.nama
			FROM mst_coorporate_insurance c
			LEFT JOIN perujuk_luar_perusahaan_relasi r ON r.mcid = c.mcid AND r.is_del IS NOT TRUE
			LEFT JOIN perujuk_luar p ON p.plid = r.plid AND p.is_del IS NOT TRUE
			WHERE c.mcid = {$mcid}");
		$plid_mapping_aktif = $rs_corporate->fields['plid'];

		$add_sql = "";
		if ($nama_perujuk != '')
			$add_sql .= " AND LOWER(a.nama) LIKE LOWER('%{$nama_perujuk}%')";
		if ($tipe_perujuk)
			$add_sql .= " AND a.tipe_perujuk = {$tipe_perujuk}";

		// perujuk PERUSAHAAN / CORPORATE_INSURANCE beserta corporate yang sudah memakainya (jika ada)
		$sql = "SELECT a.plid, a.nama, b.deptname, r.mcid AS mcid_mapping, c.coorporate_name AS corporate_mapping
				FROM perujuk_luar a
				JOIN referrer_dept b ON b.rdid = a.tipe_perujuk
				LEFT JOIN perujuk_luar_perusahaan_relasi r ON r.plid = a.plid AND r.is_del IS NOT TRUE
				LEFT JOIN mst_coorporate_insurance c ON c.mcid = r.mcid
				WHERE a.is_del IS NOT TRUE
				AND b.code IN ('PERUSAHAAN','CORPORATE_INSURANCE')
				{$add_sql}
				ORDER BY LOWER(a.nama)";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row', '<tr><td colspan="5" align="center"><em>Data tidak ada</em></td></tr>');
		}
		$no = 1;
		while (!$rs->EOF)
		{
			$is_mapping_corporate_ini = ($rs->fields['mcid_mapping'] == $mcid);
			$is_mapping_corporate_lain = ($rs->fields['mcid_mapping'] != '' && !$is_mapping_corporate_ini);

			$keterangan = '';
			if ($is_mapping_corporate_ini)
				$keterangan = $base->getLang('Dimapping ke corporate ini');
			elseif ($is_mapping_corporate_lain)
				$keterangan = $base->getLang('Sudah dimapping ke').' '.trim($rs->fields['corporate_mapping']);

			$tpl->assignDynamic('row', array(
				'VNO'         => $no++,
				'VPLID'       => $rs->fields['plid'],
				'NAMA'        => $rs->fields['nama'],
				'VTIPE'       => $rs->fields['deptname'],
				'VKETERANGAN' => $keterangan,
				'CHECK'       => $is_mapping_corporate_ini ? 'checked="checked"' : '',
				'DISABLED'    => $is_mapping_corporate_lain ? 'disabled="disabled"' : '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$rs_tipe = $base->dbQuery("SELECT deptname, rdid FROM referrer_dept WHERE code IN ('PERUSAHAAN','CORPORATE_INSURANCE') ORDER BY urutan, rdid");
		$cb_tipe = $rs_tipe->getMenu2('tipe_perujuk', $tipe_perujuk, true, false, 0, 'id="tipe_perujuk"');

		$tpl->assign(array(
			'TITLE'              => $base->getLang('Mapping Perujuk Corporate Insurance'),
			'NAMA_CORPORATE'     => $base->getLang('Nama Corporate'),
			'VNAMA_CORPORATE'    => trim($rs_corporate->fields['coorporate_name']),
			'PERUJUK_MAPPING'    => $base->getLang('Perujuk Saat Ini'),
			'VPERUJUK_MAPPING'   => ($plid_mapping_aktif != '') ? $rs_corporate->fields['nama'] : '-',
			'CARI_PERUJUK'       => $base->getLang('Cari Perujuk'),
			'VNAMA_PERUJUK'      => htmlspecialchars($nama_perujuk),
			'Tipe'               => $base->getLang('Tipe'),
			'CBTIPE'             => $cb_tipe,
			'FIND'               => $base->getLang('Cari'),
			'Nama'               => $base->getLang('Nama'),
			'Keterangan'         => $base->getLang('Keterangan'),
			'SUBMIT'             => $base->getLang('Simpan'),
			'LEPAS_MAPPING'      => $base->getLang('Lepas Mapping'),
			'DISPLAY_LEPAS'      => ($plid_mapping_aktif != '') ? '' : 'none',
			'Tutup'              => $base->getLang('Tutup'),
			'VMCID'              => $mcid,
			'SID'                => MYSID,
		));

		$this->tpl = $tpl;
	}

	public function sub_corporate_perujuk_mapping_act($base)
	{
		$mcid = $this->get_var('mcid', '', 'int');
		$plid = $this->get_var('plid', '', 'int');
		$aksi = $this->get_var('aksi', '', 'txt');

		$url_popup = '?mod=penjamin_noheader&cmd=corporate_perujuk_mapping&mcid='.$mcid.'&'.MYSID;

		if (!$mcid)
		{
			die('<script language="javascript">alert("Corporate tidak ditemukan!"); window.close();</script>');
		}
		if ($aksi == 'lepas')
		{
			$plid = 0;
		}
		elseif (!$plid)
		{
			die('<script language="javascript">alert("Harap memilih Perujuk!"); window.location.replace("'.$url_popup.'");</script>');
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$hasil_mapping = $this->simpan_mapping_perujuk_corporate($base, $mcid, $plid, $_SESSION['userdata']->pid);

		if (!$hasil_mapping['ok'])
		{
			$base->db->rollBackTrans();
			$pesan = $hasil_mapping['message'];
		}
		else
		{
			$base->db->commitTrans();
			$pesan = ($aksi == 'lepas') ? 'Mapping perujuk berhasil dilepas!' : 'Mapping perujuk berhasil disimpan!';
		}
		$base->kcfg['soft_error'] = false;

		// refresh list corporate di halaman pemanggil supaya kolom Perujuk ikut terbaru
		die('<script language="javascript">
				alert("'.addslashes($pesan).'");
				try {
					if (window.opener && window.opener.document.getElementById("frm")) window.opener.document.getElementById("frm").submit();
				} catch (e) {}
				window.location.replace("'.$url_popup.'");
			</script>');
	}
	// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

		function sub_list_tpa_insurance($base)
	{
		$ins_name = $this->get_var('insurance_name');
		$xls      = $this->get_var('xls', '');

		$tpl = $base->_get_tpl("list_tpa_insurance.html");
		$tpl->defineDynamicBlock('row');

		if ($xls == 't') {
			$export_title = 'Master Insurance';
			$export_time  = date('Y-m-d H.i.s');
			$xls_filename = $export_title . ' - ' . $export_time . '.xls';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="' . $xls_filename . '"');
		}

		// SEARCH
		if ($ins_name != "") {
			$add_sql = "WHERE LOWER(insurance_name)
						LIKE LOWER('%$ins_name%')";
		} else {
			$add_sql = "ORDER BY mid ASC";
		}

		$sql = "
			SELECT *
			FROM mst_insurance
			$add_sql
		";

		$rs = $base->dbQuery($sql);

		$no = 1;

		if ($rs->EOF) {

			$tpl->assign('row',
				'<tr><td colspan="3">Tidak ada data</td></tr>');

		} else {

			while (!$rs->EOF) {

				$mid    = $rs->fields['mid'];
				$status = $rs->fields['is_status'];

				// tombol status
				if ($status == 't') {
					$btn = "
					<a href='?mod=penjamin
								&cmd=update_status_tpa_insurance
								&mid=$mid'>
						<input type='button'
							class='btn btn-default'
							value='NON-AKTIFKAN'/>
					</a>";
				} else {
					$btn = "
					<a href='?mod=penjamin
								&cmd=update_status_tpa_insurance
								&mid=$mid'>
						<input type='button'
							class='btn btn-default'
							value='AKTIFKAN'/>
					</a>";
				}

				$tpl->assignDynamic('row', array(
					'vno'    => $no++,
					'VNAME'  => $rs->fields['insurance_name'],
					'FUNGSI' => ($xls == 't') ? ($status == 't' ? 'Aktif' : 'Non-Aktif') : $btn
				));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		if ($xls == 't') {
			$search_form = '';
		} else {
			$search_form = '
			<form name="frm" id="frm" method="POST" action="" class="forms">
				<input type="hidden" name="aksi" id="aksi" value="" />
				<header>Master Insurance</header>
				<div class="padding-10 form-bg">
					<fieldset>
						<div>
							<label>Master Insurance</label>
							<input type="text" name="insurance_name" value="' . htmlspecialchars($ins_name) . '">
						</div>
					</fieldset>
				</div>
				<footer>
					<div class="left">
						<input class="btn btn-default" type="button" name="Button" value="Tambah" onClick="window.location.replace(\'?mod=penjamin&cmd=add_tpa_insurance\')" />
					</div>
					<input class="btn btn-primary" type="submit" name="Submit" value="Cari" />
					&nbsp;
					<a href="?mod=penjamin_noheader&cmd=list_tpa_insurance&xls=t&insurance_name=' . urlencode($ins_name) . '" target="_blank">
						<input class="btn btn-success" type="button" value="Export Excel" />
					</a>
				</footer>
			</form>';
		}

		$tpl->assign(array(
			'LIST TITLE'  => 'Master Insurance',
			'TAMBAH_URL'  => '?mod=penjamin&cmd=add_tpa_insurance',
			'SEARCH_FORM' => $search_form,
		));

		$this->tpl = $tpl;
	}

	function sub_add_tpa_insurance($base)
	{
		$tpl = $base->_get_tpl("add_tpa_insurance.html");

		$ins_name = $this->get_var('insurance_name');
		$user      = $this->S['userdata']->pid;

		// Generate ID
		$sql_id  = "
			SELECT mid
			FROM mst_insurance
			ORDER BY mid DESC
			LIMIT 1
		";
		$rs_id   = $base->dbQuery($sql_id);
		$id_baru = $rs_id->fields['mid'] + 1;

		// INSERT
		if ($this->get_var('aksi') == 'ok')
		{
			$sql_insert = "
				INSERT INTO mst_insurance
				(mid, insurance_name,
				create_id, modify_id)
				VALUES
				($id_baru,
				'$ins_name',
				$user,
				$user)
			";

			$ok = $base->dbQuery($sql_insert);

			if ($ok) {

				echo "
				<script>
				alert('Insurance berhasil ditambahkan!');
				location.replace(
					'?mod=penjamin&cmd=list_tpa_insurance'
				);
				</script>";
				exit;
			}
			else {

				echo "
				<script>
				alert('Gagal menambah Insurance!');
				history.back();
				</script>";
			 exit;
			}
		}

		$tpl->assign(array(
			'LIST TITLE' => 'Tambah Insurance',
			'SID' => MYSID
		));

		$this->tpl = $tpl;
	}


	function sub_update_status_tpa_insurance($base)
	{
		$mid = $this->get_var('mid');

		$sql = "
			SELECT is_status
			FROM mst_insurance
			WHERE mid = '$mid'
		";
		$rs = $base->dbQuery($sql);

		if ($rs->fields['is_status'] == 't')
			$status = 'f';
		else
			$status = 't';

		$sql_update = "
			UPDATE mst_insurance
			SET is_status = '$status'
			WHERE mid = '$mid'
		";

		$base->dbQuery($sql_update);

		echo "
		<script>
			window.location.replace('?mod=penjamin&cmd=list_tpa_insurance'
		);
		</script>";

		$this->tpl = $tpl;
	}

	


}
?>
