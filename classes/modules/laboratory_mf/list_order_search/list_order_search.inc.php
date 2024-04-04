<?php
/**
 * Luki R <luki@terakorp.com>
 * last Update Antio (antio_7@yahoo.com) on 29-07-2008;15:31
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class list_order_search extends laboratory
{
	var $max_prow = 29; //max line print
	var $_curline = 0;
	//var $specialist = "dr. Puti Sri Harjati";
	var $is_multi = 'f';

	/** Search Laboratorium order list **/	
	function sub_laboratorium_list_order_search($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('laboratory_list_order_search.html');
			//static
			$tpl->assign(array(
									'TITLE' =>$base->getLang('Pencarian Data Laboratorium'),
									'CARI_RM' =>$base->getLang('No.Rekam Medis'),
									'VCARI_RM' =>$this->P['nm_rm'],
									'CARI_LOCID' =>$base->getLang('No.Order'),
									'VCARI_LOCID' =>$this->P['locid'],
									'CARI_NAMA' =>$base->getLang('Nama Pasien'),
									'VCARI_NAMA' =>$this->P['name_real'],
									'HIDDEN' => "<input type=hidden name=\"mod\" value=\"laboratory_list_order_search_result\">",
									'FIND' =>$base->getLang('Cari')
									));
			
			$this->tpl = $tpl;
		}/*}}}*/

		/** Search  Result Laboratorium order list **/
		function  sub_laboratorium_list_order_search_result($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('laboratory_list_order_search_result.html');
			$d = new DateParse ;
			$tpl->defineDynamicBlock('row');
			//static
			$tpl->assign(array(
				'TITLE_RESULT'	=>$base->getLang('Hasil Pencarian Data Laboratorium'),
				'NO'			=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.Rekam Medis'),
				'NO_REGISTRASI' =>$base->getLang('No.Order'),
				'NAMA_PASIEN'   =>$base->getLang('Nama Pasien'),
				'TGL_ORDER'		=>$base->getLang('Tgl.Order'),
				'STATUS'		=>$base->getLang('Status'),
				'RINCIAN'		=>$base->getLang('detail'),
				'IMG1'			=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Lihat Hasil Lab')."\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">",
				'ALT1'			=> $base->getLang('Lihat Hasil Lab'),	
				'HAPUS LAB'		=> $base->getLang('Hapus Lab'),	
				'PILIH'			=> $base->getLang('Pilih'),	
				'SUBMIT'		=> $base->getLang('Bandingkan Hasil'),	
				'SID'			=> MYSID,									
			));
		
      $pid = preg_replace("/\D/","",$this->get_var('nm_rm'));
			//$pid =@intval($this->get_var('nm_rm'));
			$locid =@intval($this->get_var('locid'));
			$name_real =strtolower($this->get_var('name_real'));

			$sql	= "SELECT a.regpid,a.locid,a.order_date,
                        date_part('hour',a.order_date)||':'||date_part('minute',a.order_date) as waktu,
                        a.finish_date as status, a.is_finished,b.nama_bebas,c.pid,c.name_real,
                        a.status, d.name_real as user_order
                       FROM laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,regpatient b,person c
                       WHERE a.regpid=b.regpid AND b.pid=c.pid";
			
			if ($pid != '')$sql .= " AND c.pid = '{$pid}'";
			if ($locid != '')$sql .= " AND a.locid = '{$locid}'";
			if ($name_real != '')$sql .= " AND (LOWER(c.name_real) LIKE '%%{$name_real}%%')";
			

			if($pid == '0') $pid = '';
			if($locid == '0') $locid = '';
			
			$sortby = $this->get_var('sortby');
			$sql .= ($sortby=='date' || $sortby=='')?" ORDER BY a.order_date desc":' ';
			$sql .= ($sortby=='nama')?" ORDER BY LOWER(c.name_real)":" ";
			
			$link  = "?mod=".$this->get_var('mod');
			$link .= ($pid!='')?"&pid=$pid":'';
			$link .= ($locid!='')?"&locid=$locid":'';
			$link .= ($name_real!='')?"&name_real=$name_real":'';
			$link .= "&sortby=";
			
			$tpl->assign(array(
				'ACT_BYNAMA'	=> $link."nama&".MYSID,
				'ACT_BYDATE'	=> $link."date&".MYSID,
			));
			#echo $sql;
			//$base->db->debug=true;
			$rs = $base->DbQuery($sql);
			//$base->db->debug=false;
			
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

			$kosong = "<tr bgcolor=\"#EEEEEE\"><td align=\"center\" colspan=\"7\">".$base->getLang('Tidak ada data')." <font color=\"red\">".$regpid." ".$locid." ".$name_real."</font>..</td></tr> ";
			if($rs->EOF)
			{
				$tpl->assign(array(
									'row' => '',
									'KOSONG' =>$kosong
									));	
			}
			$num = ($this->Q['row'])*15;
			$no='1';
			
			$disppil = '';
			$pid = $rs->fields['pid'];
			$regpid = $rs->fields['regpid'];
						
			while(!$rs->EOF)
			{
				$tpl->assign('KOSONG','');
				if($rs->fields['is_finished'] == 't')
				{
							//$img = "<img src=\"images/icon/data_medis.gif\" alt=\"Lihat Hasil Lab\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">";
							$img='<img src="images/print.gif" alt="Print Hasil Lab" width="16" height="16" border="0" align="absmiddle">';
														
							$none='';
							$sqlstat="SELECT count(A.lodid) AS jml FROM laboratory_order_chem_detail A WHERE  A.locid = " .$rs->fields['locid'] ."  AND A.is_result='f'";
							$jmlresult=$base->dbGetOne($sqlstat);
							if($jmlresult == 0)
							{
								 $status = "Sudah Diisi" ;
							}
							else
							{
								 $status = "Sebagian Diisi" ;
							}
				}
				else
				{
							$img= '';
							$none='none';
							
							$sqlstat="SELECT count(A.lodid) AS jml FROM laboratory_order_chem_detail A WHERE  A.locid = " .$rs->fields['locid'] ."  AND A.is_result='t'";
							$jmlresult=$base->dbGetOne($sqlstat);
							if($jmlresult == 0)
							{
								 $status = "Belum Diisi" ;
							}
							else
							{
								 $status = "Sebagian Diisi" ;
							}
				}
        
				//RIO 25 Agustus 2004
				if($rs->fields['status']=="on")
				{
				  $bgcolor="red";
						$vclass="red";
				}
				else
				{
				  $bgcolor="#F5F5F5";
						$vclass=($no%2==1)?'odd':'even';
				}
		
				$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));			
				$tpl->assignDynamic('row',array(
					'VCLASS' => $vclass,
					'VNO' => $no+$num,
					'VNO_RM'		=>$this->get_medical_record_id($rs->fields['pid']),
					//'VREGPID' =>$rs->fields['regpid'],
					'LOCID'		=> $rs->fields['locid'],
					'VNO_REGISTRASI'		=>$this->get_admit_key($rs->fields['locid']),
					'VNAMA_PASIEN'		=>$vnama,
					'VTGL_ORDER'		=>$d->dbtstamp2string($rs->fields['order_date'])." ".$rs->fields['waktu'],
					'VORDER' 	 => $rs->fields['user_order'],
					'IMG_DETAIL' => $img,
					'none'			=>	$none,
					'BGCOLOR' => $bgcolor,
					'DELETE'		=> $base->getLang('Hapus'),
					'VSTATUS'		=>$status,													
				));

				$tpl->parseConcatDynamic('row');
				
				if($pid != $rs->fields['pid'])
				{
					$disppil = 'none';
				}
				
				$pid = $rs->fields['pid'];
								
				$rs->moveNext();
				$no++;
			}
			
			$tpl->assign(array(
				'PID' => $pid,
				'REGPID' => $regpid,
				'DISPPIL'	=> $disppil,
			));

			$this->tpl = $tpl;
		}/*}}}*/


	  function sub_konfirmasi_aksi($base)
	  {
			$act = $this->get_var("act");
			$vmod = $this->get_var("mod");    // to redirect
			$vcmd = $this->get_var("cmd");
			$menu = $this->get_var("menu");
			$locid = @intval($this->get_var("locid"));
			
			$tpl = $base->_get_tpl('laboratory_auth.html');
			
			if($menu=='del')
				$title = $base->getLang('Hapus Order');
			
			$tpl->assign(array(
				'VMOD'				=> $vmod,
				'VCMD'				=> $vcmd,
				'LOCID'				=> $locid,
				'MENU'				=> $menu,
				'TITLE'				=> $title,
				'Batal'				=> $base->getLang('Batal'),
				'USERNAME'			=> $_SESSION['userdata']->real_name,
			));			
			
			if($act=='confirm')
			{
				$pass = $this->get_var("pass");
				$login_id = $_SESSION['userdata']->login_id;
				
				$alow = false;
				
				if($login_id!='')
					$pid = $base->dbgetone("SELECT pid FROM web_users WHERE login_id = ".$login_id." AND login_pass = '".md5($pass)."'");
				
				if($pid=='')
					die("<script>alert('".$base->getLang('Password salah')."'); window.close();</script>");
				
				if($menu=='del')
				{
					$base->db->beginTrans();
					
					$ok = $base->dbquery('DELETE FROM laboratory_order_chem_detail WHERE locid = '.$locid);
					
					if($ok)
						$ok = $base->dbquery('DELETE FROM laboratory_order_chem WHERE locid = '.$locid);
					
					if($ok)
					{
						$base->db->CommitTrans();	
						die("<script>alert('".$base->getLang('Order telah dihapus')."'); window.opener.location.reload(); window.close();</script>");
					}
					else
					{
						$base->db->rollBackTrans();
						die("<script>alert('".$base->getLang('Order Gagal dihapus')."'); window.close();</script>");
					}
				}
			}
	  	  
			$this->tpl = $tpl;
	  }




		function _header_lab_list_detail($base,&$locid,&$tpl,$finish_note = '')/*{{{*/
		{			

      if ($this->get_var('from_migration')=='y')
      {
        return;
        //return $this->sub_lab_detail_migration($base,&$tpl);
      }
      //$base->db->debug = true;
			//$tpl = $base->_get_tpl(&$tpl);
			$tpl->defineDynamicBlock('atas');
			$namaJam=$this->get_var('NAMA',date('H:i:s'));//
			
			
			$d = new DateParse;
			$sql = "SELECT * from lab_order_chem_detail WHERE locid='".$this->get_var('locid')."' order by lodid ";
			$company =  $base->dbGetOne("select data from configs where confname='company_name'");
			$address =  $base->dbGetOne("select data from configs where confname='company_address'");
			$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
			$city    =  $base->dbGetOne("select data from configs where confname='city'");
			$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
		
			$tpl->assign(array(
				'VNOTE'		=> $finish_note,
				'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Laporan Detail Laboratorium'),
				'VCOMPANY'	=> $base->getLang($company),
				'VADDRESS'	=> $base->getLang($address),
				'PHONEFAX'	=> $base->getLang('Phone/Fax'),
				'VPHONE'	=> $phone,
				'VCITY'	=> $city,
				'VPROV'	=> $base->getLang($provinsi),
				'NO_PID'	=>$base->getLang('No.RM'),
				'NO_REGPID'	=>$base->getLang('No.Registrasi'),
				'NO_LOCID'	=>$base->getLang('No.Order'),
				'FINISH_NOTE'	=>$base->getLang('Catatan'),
				'TGL_REGISTRASI'	=>$base->getLang('Tgl.Order Lab.'),
				'NAMA'		=>$base->getLang('Nama Pasien'),
				'NO_PARAM'	=>$base->getLang('No Parameter'),
				'NAMA_KAT'	=>$base->getLang('Jenis Test'),
				'FLAG'	=>$base->getLang('Flag'),
				'NAMA_PARAM'	=>$base->getLang('Parameter'),
				'RESULT'	=>$base->getLang('Hasil Tes'),
				'NORMAL'	=>$base->getLang('Batas Normal'),
				'CAT_RESULT'	=>$base->getLang('Catatan'),
				'SUMMARY'	=>$base->getLang('Kesimpulan'),
				'CLOSE'		=>$base->getLang('Tutup Window'),
				'FINISH'	=>$base->getLang('Selesai'),
				'RUJUKAN'	=>$base->getLang('Dokter Perujuk'),
				'NO'		=>$base->getLang('No.'),
				'CLOSE'		=>$base->getLang('Tutup'),
				'METODE'	=>$base->getLang('Metode'),
				'No.Lab'	=>$base->getLang('No. Faktur Lab'),
				'TIPEK'		=>$base->getLang('Tipe Kunjungan'),
				'PRINT'		=>$base->getLang('Print')
			));
			
			$sql_header = "SELECT (CASE WHEN c.pid = 0 THEN c.sex_bebas ELSE a.sex END) as sex,
								  a.pid,a.name_real,a.name_marga,
								 CASE WHEN a.pid=0 THEN c.alamat_bebas ELSE a.addr_str END as addr_str,
									a.addr_city,
									a.addr_province,
								 c.current_dept_nr,c.req_hcid,c.ifirm_id,c.nama_bebas,
								  CASE WHEN a.pid=0 THEN (SELECT AGE(cast(cast(lahir_bebas as text) as timestamp)) FROM regpatient WHERE regpid=c.regpid)
								  ELSE (SELECT AGE(cast(cast(date_birth as text) as timestamp)) FROM person WHERE pid=a.pid) END as umurp ,
								  (select myconcats(name_real,name_marga) from person where pid='{$_SESSION['userdata']->pid}')as pencetak,
								  (select myconcats(name_real,name_marga) from person where pid=b.tester_id)as specialist,
								  b.doctor_id,b.tester_id, b.order_date,b.finish_date,c.referrer_dr,c.referrer_internal_dr,
								  c.referrer_name,c.current_dept_nr,c.regpid,c.ifirm_id,c.current_dept_nr,c.req_hcid,
								  c.is_inpatient, b.nolab
                    	from person a,laboratory_order_chem b,regpatient c
                        where a.pid=c.pid and b.regpid=c.regpid and b.locid ='$locid'  ";
			//echo "<pre>$sql_header</pre>";
			$rs = $base->dbquery($sql_header);
	  
	  if($rs->fields['is_inpatient']=='t'){
      	  $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
      }else{
        $dept_nr = intval($rs->fields['current_dept_nr']);
        $sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
        $rs_d = $base->dbquery($sql_d);

        if($rs_d->fields['dept_code'] == "lab" || $rs_d->fields['dept_code']=="rad" || $rs_d->fields['dept_code']=="odc")
        {
			if($rs->fields['referrer_dr']=='Dokter BMC'){
				$dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
			}elseif($rs->fields['referrer_dr']=='Dari Luar'){
				$dr_peminta = $rs->fields['referrer_name'];
			}elseif ($rs->fields['doctor_id'] !== null){
				$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
			}else{
				$dr_peminta = $rs->fields['referrer_dr'];
			}
        }
        else
        {
          if ($rs->fields['doctor_id'] !== null) {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
          } else {
            $dr_peminta = '-';
          }
        }

      }
			
			// -- PAY STATUS --
      $myregpid = $this->get_var('regpid',$rs->fields['regpid']);
			$sql = "SELECT a.is_closed
					FROM   bill_patient a, bill_patient_row b, laboratory_order_chem_detail c, laboratory_order_chem d
					WHERE  b.bpid=a.bpid
						   AND b.regpid=".$myregpid."
						   AND b.bill_id=c.lodid
						   AND c.locid=d.locid
						   AND bphid=4
						   AND d.locid=".$locid."
					LIMIT 1";
			$is_closed = $base->dbGetOne($sql);
			if($is_closed=='t')
				$pay_stat = "SB";
			else
				$pay_stat = "BB";
				
			$tpl->assign('PAY_STAT' , $pay_stat);
		
			//$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
			
			if($rs->fields['umurp']=='')
				echo '<script>alert("TANGGAL LAHIR pasien belum diinput, nilai referensi akan menjadi tidak sesuai dengan UMUR.");</script>';
			
			$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));
			$umur = str_replace('mon','bln.',$umur);
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real']." ".$rs->fields['name_marga'];
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>OTC</em>';
			
			//$sqp = "select lphid from lab_print_history where locid= " . $locid . " and create_id = " . $_SESSION['userdata']->pid;
			$sqp = "select lphid from lab_print_history where locid= " . $locid ;
			$rp = $base->dbQuery($sqp);
			if($rp->EOF) {
				$printed = 1;
			} else {
				if($this->get_var('printable')!='') $printed = $base->dbGetOne('select count(lphid) from lab_print_history where locid='.$locid);
				else $printed = $base->dbGetOne('select count(lphid)+1 from lab_print_history where locid='.$locid);
			}
			
			// =================== BEGIN CEK INSURANCE FIRM ================ //
			
			$id_ifirm_2=$rs->fields['ifirm_id'];
			
			if($id_ifirm_2==NULL)
				$nm_penjamin='-';
			else
				$nm_penjamin=$base->dbGetOne("SELECT A.ifirm_name FROM insurance_firm A WHERE A.ifirm_id='$id_ifirm_2'");
			
			// =================== END CEK INSURANCE FIRM =================== //
			
			
			
			
			// ================== BEGIN CEK POLI =================== //
			
			$id_poli=intval($rs->fields['current_dept_nr']);
			if($id_poli==15)
				$nm_poli='Laboratorium';
			else
				$nm_poli=$base->dbGetOne("SELECT A.name_short FROM department A WHERE A.did='$id_poli'");	
			
			
			// ================== END CEK POLI ===================== //
			
			
			
			
			// ================== BEGIN CEK HOTEL CLASS ================//
			
			$id_hcid=$rs->fields['req_hcid'];	
			if($id_hcid==NULL or $id_hcid==0)
				$nm_hotel='';
			else
				$nm_hotel=' / ' . $base->dbGetOne("SELECT A.class_name FROM hotel_class A WHERE A.hcid='$id_hcid'");
			
					
			// ================= END CEK HOTEL CLASS =================== //
			//op dan ip
			if($rs->fields['is_inpatient']=='t'){
				$vtipe_kunjungan = $base->dbGetOne("SELECT '[RI] - '||roomprefix||' - '||room_prefix AS unit FROM vregpatient d WHERE d.regpid = ".$myregpid);
			}else{
				$vtipe_kunjungan = $base->dbGetOne("SELECT '[RJ] - '||d.name_formal FROM vregpatient_jalan d WHERE d.regpid = ".$myregpid);
			}
			$view_only = $this->get_var('vo');
			
			$tpl->assign(array(
			'vtnolab'			=>  $rs->fields['nolab'],
			
					'VNO_PID'			=>'&nbsp;'.$vno_pid,
					'VNO_REGPID'	=>$this->get_admit_id($myregpid),
					'VLOCID'			=>'&nbsp;'.$this->get_admit_key($locid), // RABU 22 AGUSTUS
					'VTGL_NOW'		=>$d->dbtstamp2string(date('Y-m-d')),
					'VJAM_NOW'		=>$namaJam,
					'VSEX'		    => $this->get_sex($rs->fields['sex']),
					'VNAMA'				=> $vnama,
					'VTGL_OUT'		=>$d->dbtstamp2string($rs->fields['finish_date']),
					'VTGL_IN'			=>$d->dbtstamp2string($rs->fields['order_date']),
					'VDOKTER'			=>'&nbsp;'.$dr_peminta.'&nbsp;',
					'VPRINTED'		=> $rs->fields['pencetak'],
					'VSPECIALIST'	=> $rs->fields['specialist'],
					'VUSIA'				=>'&nbsp;'.$umur,
					'VPENJAMIN'				=>$nm_penjamin,
					'VPOLY'	=>$nm_poli, 
					'VWARD'=>$nm_hotel,
					'VALAMAT'			=>$rs->fields['addr_str']." ".$rs->fields['addr_city']." , ".$rs->fields['addr_province'],
					'LOCID'				=>$locid,
					'Printed'			=>	($view_only==1) ? $base->getLang('Dokumen ini bukan untuk di print.') : 'Print copy ke-' . $printed,
					'by'					=>  ($view_only==1) ? $base->getLang('Ditampilkan oleh ') : $base->getLang('Print oleh '),
					'SID'					=> MYSID,
					
					'VTIPE'				=> $vtipe_kunjungan,

				));
				
				$sqh = "select lphid from lab_print_history where locid = '".$locid."'";
				$rh = $base->dbQuery($sqh);
				if($rh->EOF) {					
					$printable = '<input type="button" value="Print"  onClick="printPageFirst();">';	
							
				} 
				else 
				{				
					$printable = '<input type="button" value="Print" onClick="konfirmasi();">';
				}
				
				$view = $this->get_var('view');
				$sqv = "SELECT  e.lpgrname, e.lpgid 
								FROM laboratory_order_chem_detail a,laboratory_order_chem b
									 ,laboratory_param c,lab_paramgroup e
								WHERE a.locid=b.locid AND a.lpid=c.lpid
										AND c.lpgid=e.lpgid AND a.locid=$locid 	AND a.is_bill = true	
								group by e.lpgid,e.lpgrname
								ORDER BY lpgrname";
				$rv = $base->dbQuery($sqv);
				$vview = $rv->getMenu2('view', $view, true, false, 0, '');
				$tpl->assign(array(
						'VIEW'		=>	$view,
						'VGROUP'	=>	$vview
				));
				
				$tpl->assign(array(
						'No.Rekam_Medis'=>	$base->getLang('NO. REKAM MEDIS'),
						'Nama'			=>	$base->getLang('Nama'),
						'Tanggal'		=>	$base->getLang('Tanggal'),
						'Jam'			=>	$base->getLang('Jam'),
						'Alamat'		=>	$base->getLang('Alamat'),
						'No.Order'		=>	$base->getLang('No order'),
						'Usia'			=>	$base->getLang('Umur'),
						'Masuk'			=>	$base->getLang('Masuk'),
						'Keluar'			=>	$base->getLang('Keluar'),
						'Dokter_Perujuk'	=>	$base->getLang('Dokter Perujuk'),
						'HASIL_LABORATORIUM'=>	$base->getLang('Hasil laboratorium'),
						'PEMERIKSAAN'		=>	$base->getLang('Pemeriksaan'),		
						'NILAI_RUJUKAN'		=>	$base->getLang('Nilai Rujukan'),
						'CATATAN'			=>	$base->getLang('CATATAN'),
						'Penanggung_jawab'	=>	$base->getLang('Penanggung jawab'),
						'Tutup'				=>	$base->getLang('tutup'),
						'HASIL'				=>	$base->getLang('Hasil'),
						'SATUAN'			=>	$base->getLang('Satuan'),
						'Penjamin'			=>  $base->getLang('Penjamin'),
						'Poly / Ward'		=>  $base->getLang('Poly / Ward'),
						'SPESIALIS PATOLOGI KLINIK'	=>	$base->getLang('Salam Sejawat'),
						'PRINTABLE'			=>	$printable,
						'LOCID'				=>	$locid,
						'SID'				=>	MYSID,
						'Pilih Pemeriksaan' =>  $base->getLang('Pilih Pemeriksaan'),
				));
									
				$tpl->parseConcatDynamic('atas');
				$this->tpl = $tpl;
			}/*}}}*/
		
	function sub_lab_laporan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lab_laporan_list.html');
		$pid = $this->get_var('pid');
		$d = new DateParse;
		$tpl->defineDynamicBlock('row');
		//static
		$rs_name = $base->dbquery("SELECT name_real,name_marga from person where pid='$pid'");
		$tpl->assign(array(
									'VNO_RM' 			=>$this->get_medical_record_id($pid),
									'VNAME_PATIENT' 	=>$rs_name->fields['name_real']." ".$rs_name->fields['name_marga'],
									'TITLE' 			=>$base->getLang('Laporan Data Laboratorium'),
									'NO_REG'			=>$base->getLang('No Registrasi'),
									'NO_RM'				=>$base->getLang('No. rekam medis'),
									'KODE_LAB' 			=>$base->getLang('No Order'),
									'NAME_PATIENT'   	=>$base->getLang('Nama Pasien'),
									'ORDER_DATE'		=>$base->getLang('Tgl Order'),
									'ORDER'				=>$base->getLang('Pemeriksaan'),
									'DR_PERUJUK'		=>$base->getLang('Perujuk'),
									'HASIL'				=>$base->getLang('Hasil'),
									'TUTUP'				=>$base->getLang('Tutup')
									));


    loadclass('myrtftohtml');
      $d = new DateParse;
    /*
    $sql1 = "SELECT a.edate,a.oe_lab_profile_serial_no,
      tr_result ,d.item_desc,c.regpid,
      (SELECT f.nama FROM raw_doc e,list_dokter f
      WHERE e.doc_serial_no=a.doc_serial_no AND e.pid=f.pid LIMIT 1) AS dokter
      FROM raw_lab a, raw_regp b, regpatient c, raw_cm_lkp d
      WHERE a.mrno=b.mrno AND a.p_register=b.p_register
      AND a.p_visitno=b.p_visitno AND b.regpid=c.regpid
      AND a.charge_master_serial_no=d.charge_master_serial_no
      AND c.pid=$pid 
      ORDER BY a.edate";
    */
    //pau: old lab data, group by regpid dan doctor_id
    $sql1 = "SELECT MAX(a.edate) AS edate,
      c.regpid,array_to_string(a_array(d.item_desc), '<br>') AS item_desc,
      (SELECT f.nama FROM raw_doc e,list_dokter f
      WHERE e.doc_serial_no=a.doc_serial_no AND e.pid=f.pid LIMIT 1) AS dokter
      FROM raw_lab a, raw_regp b, regpatient c, raw_cm_lkp d
      WHERE a.mrno=b.mrno AND a.p_register=b.p_register
      AND a.p_visitno=b.p_visitno AND b.regpid=c.regpid
      AND a.charge_master_serial_no=d.charge_master_serial_no
      AND c.pid=$pid 
      GROUP BY c.regpid,a.doc_serial_no
      ORDER BY MAX(a.edate)";
	$rs1 = $base->dbquery($sql1);
	$has_row = false;
    global $input,$output;
    $input=$output = '';
    while (!$rs1->EOF)
    {
      $has_row = true;
      $fungsi = '';
      //$note  ='<a href="?mod=list_lab_detailinap&from_migration=y&oe_lab_profile_serial_no='.$rs1->fields['oe_lab_profile_serial_no'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> </a>';

      //$input = $rs1->fields['tr_result'];
      //$note = '<pre>'.myrtftohtml::parse_rtftohtml($input)."</pre>";
			$note="<input type=\"button\" class=\"buttons\" value=\"".
        $base->getLang('Lihat Hasil')."\" onClick=\"window.location.replace('?".
        $cur_row."mod=lab_laporan_detail&locid=$locid&pid=$pid&regpid=".$rs1->fields['regpid']."&from_migration=y&".MYSID."')\">";
			
			//view images
				$tpl2 = $base->_get_tpl('one_var.html');
        $sqli = "SELECT pid,regpid,reg_type,a_counter,v_counter 
          FROM regpatient where regpid=".$rs1->fields['regpid'];
        $rsi = $base->dbquery($sqli);
        $kode = str_pad($rsi->fields['pid'],10,'0',STR_PAD_LEFT);
        $dirname = KCFG_BASEDIR."scanned_files/".$kode;
        
			  if (file_exists($dirname))
        {
          $dir = @dir($dirname);
          $s = '';
          $myreg = $rsi->fields['reg_type'] . $rsi->fields['v_counter'] . $rsi->fields['a_counter'];
					
          while (false !== ($entry = $dir->read())) 
          {
            if (
                (stristr($entry,'PATO') && stristr($entry,$myreg)) ||
                (stristr($entry,'LABORATORY') && stristr($entry,$myreg))
               )
            {
               $s .= "<a onClick=\"NewWindow('scanned_files/$kode/".rawurlencode($entry)."')\" style=\"font-size:8px;\"><img border=0 src='images/icns/detail.gif'>$entry</a><br>";
							 
            }
          }
          $dir->close();
        }// end view images
       
			
      $tpl->assignDynamic('row',array(
						'VLAB_ID' =>  '<font color=green>*',

						'VCOL'    => "#DEE0E0",
						'VNO_REG'   =>$this->get_admit_id($rs1->fields['regpid']),
						'VREGPID' =>$rs->fields['regpid'],
						'VDR_PERUJUK' => $rs1->fields['dokter'],
						'VORDER_DATE'   =>$d->dbtstamp2stringlong($rs1->fields['edate']),
						'VORDER'    => $rs1->fields['item_desc'],
						'VNOTE'     => $note.'<br /><br />'.$s,
						'VFUNGSI'   => ''

				));
      $tpl->parseConcatDynamic('row');
      $rs1->moveNext();
    }
		
		


		$sql	= "SELECT a.regpid,a.locid,a.order_date,a.doctor_id,b.referrer_name,b.referrer_dr,b.rdid,b.current_dept_nr,
							b.referrer_internal_dr,a.finish_date,b.is_inpatient,b.current_dept_nr,b.doctor_id AS doctor_rain
						 FROM laboratory_order_chem a,regpatient b,person c
						 WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.pid='$pid' and a.is_valid ='t' 
						 ORDER BY a.locid DESC ";
//die($sql);
		$rs = $base->DbQuery($sql);
			
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
		}

		$ket = $base->getLang('Belum ada data')."... ";
			if($rs->EOF)
      {
        $tpl->Assign('KET','');
      }
			if($rs->EOF && $has_row==false)
			{
				$tpl->assign(array(
									'row' => '',
									'KET' =>$ket
									));	
			}
			
			while(!$rs->EOF)
			{
				//pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "lab")||($rs_d->fields['dept_code'] == "odc"))
				{
					if($rs->fields['referrer_dr']=='Dokter BMC')
					{
						$dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
					}
					elseif($rs->fields['referrer_dr']=='Dari Luar')
					{
         		$dr_peminta = $rs->fields['referrer_name']; 
					}
					else
					{
         		$dr_peminta = $rs->fields['referrer_dr']; 
					}
				}
				else
				{
					$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
				}
				
      }
			
			//Kondisi untuk tombol fungsi
				if ($rs->fields['finish_date'])
					{
						$fungsi='';
					//	$note='<a href="?mod=lab_laporan_detail&locid='.$rs->fields['locid'].'&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&'.SID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.'</a>';
						$regpid=$rs->fields['regpid'];
						$locid=$rs->fields["locid"];
						$sid=MYSID;
						if($this->get_var('row') != '')
							$cur_row = 'row='.$this->get_var('row')."&";
						$note="<input type=\"button\" class=\"buttons\" value=\"".$base->getLang('Lihat Hasil')."\" onClick=\"window.location.replace('?".$cur_row."mod=lab_laporan_detail&locid=$locid&pid=$pid&regpid=$regpid&$sid')\">";
					}	else {
						$note='';
						$fungsi=$base->getLang('Belum ada hasil laboratorium');
					}
				
				$sql = "SELECT 	f.lpgrname,e.lpname,c.result
						FROM 	laboratory_order_chem_detail c,lab_test_param d,lab_param e,lab_paramgroup f 
						WHERE 	c.locid = ".$rs->fields['locid']." 
								AND c.ltpid=d.ltpid 
								AND d.lpid=e.lpid 	
								AND d.lpgid = f.lpgid
								--AND c.result<>''
						ORDER BY f.lpgid
						";
				$rs_order = $base->dbQuery($sql);
				$det_order = '';$gr = '';
				while(!$rs_order->EOF)
				{
					if($gr != $rs_order->fields['lpgrname'])
					{
						$gr = $rs_order->fields['lpgrname'];
						#$det_order .= "<b>".$gr."</b><br>";
						$det_order .= "&nbsp;&nbsp;".$rs_order->fields['lpname']."<br>";
					}
					else
					{
						$det_order .= "&nbsp;&nbsp;".$rs_order->fields['lpname']."<br>";
					}
					$rs_order->movenext();
				}
				$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
				$tpl->assign('KET','');
				$tpl->assignDynamic('row',array(
													'VCOL'		=> ($this->get_var('locid')==$rs->fields['locid']) ? "#B0D8FF" : "#DEE0E0",
													'VNO_REG'		=>$this->get_admit_id($rs->fields['regpid']),
													'VREGPID' =>$rs->fields['regpid'],
													//'VDR_PERUJUK' =>$this->_get_referrer_dr($base,$rs->fields['referrer_dr'],$rs->fields['regpid']),
													'VDR_PERUJUK' =>$dr_peminta,
													'VLAB_ID'		=>$this->get_admit_id($rs->fields['locid']),
													'VORDER_DATE'		=>$d->dbtstamp2stringlong($rs->fields['order_date']),
													'VORDER'		=> $det_order,
													'VNOTE'			=> $note,
													'VFUNGSI'		=> $fungsi
													));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}


		$this->tpl = $tpl;
	}/*}}}*/

	function sub_lab_laporan_OLD($base)/*{{{*/
	{
    $tpl = $base->_get_tpl('lab_laporan_list.html');
    $pid = $this->get_var('pid');
    $d = new DateParse;
    $tpl->defineDynamicBlock('row');
    //static
    $rs_name = $base->dbquery("SELECT name_real,name_marga from person where pid='$pid'");
    $tpl->assign(array(
                  'VNO_RM' =>$this->get_medical_record_id($pid),
                  'VNAME_PATIENT' =>$rs_name->fields['name_real']." ".$rs_name->fields['name_marga'],
                  'TITLE' =>$base->getLang('Laporan Data Laboratorium'),
                  'NO_REG'      =>$base->getLang('No Registrasi'),
                  'NO_RM'   =>$base->getLang('No.RM'),
                  'KODE_LAB' =>$base->getLang('No.Order'),
                  'NAME_PATIENT'   =>$base->getLang('Nama Pasien'),
                  'ORDER_DATE'      =>$base->getLang('Tanggal Order'),
                  'DR_PERUJUK'=>$base->getLang('Perujuk'),
                  'HASIL'=>$base->getLang('Hasil'),
                  'TUTUP'=>$base->getLang('Tutup')
                  ));

    $sql  = "SELECT a.regpid,a.locid,a.order_date,a.doctor_id,b.referrer_name,b.referrer_dr,b.rdid,b.current_dept_nr,
              b.referrer_internal_dr,a.finish_date,b.is_inpatient,b.current_dept_nr,b.doctor_id AS doctor_rain
             FROM laboratory_order_chem a,regpatient b,person c
             WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.pid='$pid'";
//die($sql);
    $rs = $base->DbQuery($sql);

    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > 15)
      {
        for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
      }else{
        $tpl->assign('PREVNEXT','');
    }

    $ket = "Belum ada data... ";
      if($rs->EOF)
      {
        $tpl->assign(array(
                  'row' => '',
                  'KET' =>$ket
                  ));
      }

      while(!$rs->EOF)
      {
        //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
      }
      else
      {
        $dept_nr = $rs->fields['current_dept_nr'];
        $sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
        $rs_d = $base->dbquery($sql_d);

        if($rs_d->fields['dept_code'] == "lab" || $rs_d->fields['dept_code'] =="rad" || $rs_d->fields['dept_code'] =="odc")
        {
          if($rs->fields['referrer_dr']=='Dokter BMC')
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
          }
          elseif($rs->fields['referrer_dr']=='Dari Luar')
          {
            $dr_peminta = $rs->fields['referrer_name'];
          }
          else
          {
            $dr_peminta = $rs->fields['referrer_dr'];
          }
        }
        else
        {
          $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
        }

      }

      //Kondisi untuk tombol fungsi
        if ($rs->fields['finish_date'])
          {
            $fungsi='';
          //  $note='<a href="?mod=lab_laporan_detail&locid='.$rs->fields['locid'].'&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&'.SID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.'</a>';
            $regpid=$rs->fields['regpid'];
            $locid=$rs->fields["locid"];
            $sid=MYSID;
            $note="<input type=\"button\" class=\"buttons\" value=\"Lihat Hasil\" onClick=\"window.location.replace('?mod=lab_laporan_detail&locid=$locid&pid=$pid&regpid=$regpid&$sid')\">";
          } else {
            $note='';
            $fungsi=$base->getLang('Belum ada hasil laboratorium');
          }

        $rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
        $tpl->assign('KET','');
        $tpl->assignDynamic('row',array(

                          'VNO_REG'   =>$this->get_admit_id($rs->fields['regpid']),
                          'VREGPID' =>$rs->fields['regpid'],
                          //'VDR_PERUJUK' =>$this->_get_referrer_dr($base,$rs->fields['referrer_dr'],$rs->fields['regpid']),
                          'VDR_PERUJUK' =>$dr_peminta,
                          'VLAB_ID'   =>$this->get_admit_id($rs->fields['locid']),
                          'VORDER_DATE'   =>$d->dbtstamp2string($rs->fields['order_date']),
                          'VNOTE'     => $note,
                          'VFUNGSI'   => $fungsi
                          ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $no++;
      }


    $this->tpl = $tpl;


		}
/*}}}*/

		function sub_laboratorium_list_order_search_detail_simple_soap($base)/*{{{*/
		{
			$base->kcfg['debug_level'] = 2;
			
			// 16 AGUSTUS 2007
			
			//$base->db->debug=true;
			$max_row=34;
			$mytpl = $base->_get_tpl('print_tpl.html');
			$mytpl->defineDynamicBlock('page');
	
			$tpl = $base->_get_tpl('laboratorium_list_order_detail_simple_soap.html');
			
			$tpl->assign(array(
				'PERINCIAN_LAPORAN_LABORATORIUM'	=>	$base->getLang('PERINCIAN LAPORAN LABORATORIUM'),
				'PEMERIKSAAN'	=>	$base->getLang('PEMERIKSAAN'),
				'NILAI NORMAL'	=>	$base->getLang('NILAI NORMAL'),
				'SATUAN'		=>	$base->getLang('SATUAN'),
				'HASIL'			=>	$base->getLang('HASIL'),
				'TUTUP'			=>  $base->getLang('Tutup'),	
				
			));
			
			$d = new DateParse;
			$locid = @intval($this->Q['locid']);
			//$tpl->defineDynamicBlock('row_group');
			$tpl1 =& $tpl->defineDynamicBlock('row_group');
			$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
			$tpl->defineDynamicBlock('bawah');
			$this->_header_lab_list_detail($base,$locid,$tpl);
			
			//$sql= "SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
			//$rs=$base->dbquery($sql);
			//$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));

			$sql_group = "SELECT e.lpgid,e.lpgrname 
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' 
										group by e.lpgid,e.lpgrname ";
			$rs = $base->dbQuery($sql_group);
			
			$sql_param = "SELECT a.lodid,a.locid,b.finish_date,b.finish_note,
													c.lpid,e.lpgrname,c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata 
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' and c.lpgid='%d'
										ORDER BY c.urutan,LOWER(c.lpname)";
			//$rs1 = $base->dbquery($sql_param);
			
			if($rs->EOF)
			{
				$tpl->assign('row_group','');
			}
			
			$no_res = '1';

			while(!$rs->EOF)
			{	

				
				$sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));
				$rs1 = $base->dbquery($sqly);
				$note = nl2br($rs1->fields['finish_note']);
				$tpl->Assign('VNOTE',$note);
			
				if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'even' : 'even';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}else{
							$top = ($no_res % 2 == '0')? 'even' : 'even';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}
				$tpl->assignDynamic('row_group',array(
							'VNAMA_GROUP'	=>	$rs->fields['lpgrname'],
							'TOP'			=>	$top,
							'BETWEEN'		=>	$between
							));
				
				if($rs1->fields['finish_date'] != '')
				{
					$finish = $d->dbtstamp2string($rs1->fields['finish_date']);
					
					if($rs1->fields['result'] < $rs1->fields['lo_critical']){
						$summary = "<font color=\"blue\">".$base->getLang('Rendah')."</font>";
					}elseif($rs1->fields['result'] > $rs1->fields['hi_critical']){
						$summary = "<font color=\"red\">".$base->getLang('Tinggi')."</font>";
					}else{
						$summary = "<font color=\"green\">".$base->getLang('Normal')."</font>";
					}
				}else{
					$summary = " ";
					$finish ="".$base->getLang('Belum selesai')."";
				}
					
					if($rs1->EOF)
					{
						$tpl1->assign('row_kat','');
					}
					
					while(!$rs1->EOF)
					{
						if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}else{
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}

          	$rowsub = $this->_process_sub_param_all($base,$rs1->fields['lpid'],$rs1->fields['lodid'],$dat,$res,false,$no_res);
							
						$tobe = $rowsub;
						if (is_array($tobe))
						{
							$rowsub = $tobe['ret'];
						}

						$tpl1->assignDynamic('row_kat',array(
							'VRESULT'			=> nl2br($rs1->fields['result']),
							'VNO_PARAM'		=>$rs1->fields['ltpid'],
							'VFINISH'			=>$finish,
							//'VNORMAL' =>$rs1->fields['lo_critical']." - ".$rs1->fields['hi_critical'],
							//'VNORMAL' =>$rs1->fields['median'],
							'VNORMAL' =>$rs1->fields['nreff'],
							'VNAMA_PARAM'	=>$rs1->fields['lpname'],
							'VSATUAN'			=>$rs1->fields['lpsatuan'] ,
							'VNAMA_KAT'		=>$rs1->fields['lpgrname'],
							'VLODID'			=>$rs1->fields['lodid'],
							'VNO'					=>$no_res,
							'TOP'					=>$top,
							'BETWEEN'		=>$between,
							'ROWSUB'		=>$rowsub,
															));
					$tpl1->parseConcatDynamic('row_kat');
					$rs1->moveNext();
					$no_res++;

					}//end while row_kat
				$tpl->parseConcatDynamic('row_group');
				$tpl2->emptyparsedpage();
				$rs->moveNext();
				$no_res++;
					
			}	//end while row_group
			
			
			$tpl->assign('bawah','');
			$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
		$mytpl->parseConcatDynamic('page');
    $this->tpl = $mytpl;
			
		}/*}}}*/

    function sub_lab_detail_migration ($base,$otpl = '')/*{{{*/
    {
      $tpl = $base->_get_tpl('one_var.html');
      $regpid = $this->get_var('regpid');
      $oe_lab_profile_serial_no = $this->get_var('oe_lab_profile_serial_no',0);
      loadclass('myrtftohtml');
      $sql = "SELECT tr_result ,d.item_desc
        FROM raw_lab a, raw_regp b, regpatient c, raw_cm_lkp d
        WHERE a.mrno=b.mrno AND a.p_register=b.p_register AND a.p_visitno=b.p_visitno
        AND b.regpid=c.regpid AND a.charge_master_serial_no=d.charge_master_serial_no
        AND a.oe_lab_profile_serial_no=$oe_lab_profile_serial_no";
      global $input, $output;
      $input = $output = '';
      $rs = $base->dbQuery($sql);
      while (!$rs->EOF)
      {
        
        $input = $rs->fields['tr_result'];
        $ret = myrtftohtml::parse_rtftohtml($input);
        $tpl->Assign('ONE','<b>'.$rs->fields['item_desc'].'</b> '.$ret);
        $tpl->parseConcat();
        
        $rs->moveNext();
      }

      //print_r($otpl['_contents']);
      $otpl->assign(array(
        'ROWSUB' => '',
        'VNAMA_GROUP' => '',
        'VNAMA_PARAM' =>''));
      $otpl->parseConcat();
      $this->tpl = $otpl;
    }/*}}}*/
		
		function sub_laboratorium_list_order_search_detail_simple($base)/*{{{*/
		{
			$base->kcfg['debug_level'] = 2;
			
			// 16 AGUSTUS 2007
			$max_row=34;
			$mytpl = $base->_get_tpl('print_tpl.html');
			$mytpl->defineDynamicBlock('page');
	
			$tpl = $base->_get_tpl('laboratorium_list_order_detail_simple.html');
			
			$tpl->assign(array(
				'PERINCIAN_LAPORAN_LABORATORIUM'	=>	$base->getLang('PERINCIAN LAPORAN LABORATORIUM'),
				'PEMERIKSAAN'	=>	$base->getLang('PEMERIKSAAN'),
				'NILAI NORMAL'	=>	$base->getLang('NILAI NORMAL'),
				'SATUAN'		=>	$base->getLang('SATUAN'),
				'HASIL'			=>	$base->getLang('HASIL'),	
				'NOTE'			=>	$base->getLang('Catatan'),	
				
			));
			
			$d = new DateParse;
			
			$locid = @intval($this->Q['locid']);
			//$tpl->defineDynamicBlock('row_group');
			$tpl1 =& $tpl->defineDynamicBlock('row_group');
			$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
			$tpl->defineDynamicBlock('bawah');

      
			$this->_header_lab_list_detail($base,$locid,$tpl);

      if ($this->get_var('from_migration')=='y')
      {
        $regpid = $this->get_var('regpid',0);
        loadclass('myrtftohtml');
        $sql = "SELECT tr_result ,d.item_desc
								FROM raw_lab a, raw_regp b, regpatient c, raw_cm_lkp d
								WHERE a.mrno=b.mrno AND a.p_register=b.p_register AND a.p_visitno=b.p_visitno
											AND b.regpid=c.regpid AND a.charge_master_serial_no=d.charge_master_serial_no
											AND c.regpid=$regpid";
        global $input, $output;
        $input = $output = '';
        $rs = $base->dbQuery($sql);
        if ($rs->EOF)
        {
          $tpl->Assign('row_group','');
        }
        else
        {
				  $tpl->assignDynamic('row_group',array(
							'VNAMA_GROUP'	=>	'*',
							'TOP'			=>	$top,
							'BETWEEN'		=>	$between
							));
        }
        while (!$rs->EOF)
        {
          
          $input = $rs->fields['tr_result'];
          $ret = myrtftohtml::parse_rtftohtml($input);

          $tpl1->assignDynamic('row_kat',array(
              'VRESULT'     => $ret,
              'VNO_PARAM'   => 0,
              'VFINISH'     => '',
              'VNORMAL' => '',
              'VNAMA_PARAM' =>$rs->fields['item_desc'],
              'VSATUAN'     =>'',
              'VNAMA_KAT'   =>'',
              'VLODID'      =>0,
              'VNO'         =>'',
              'TOP'         =>1,
              'BETWEEN'   =>1,
              'ROWSUB'    =>'',
              'NW'        => 'NOWRAP',
          ));
          $tpl1->parseConcatDynamic('row_kat');

          
          $rs->moveNext();
        }
				$tpl->parseConcatDynamic('row_group');
				$tpl2->emptyparsedpage();

        //pau: view images result ... mark by gungun (link dipindah ke data utama)
        /*$tpl2 = $base->_get_tpl('one_var.html');
        $sql = "SELECT pid,regpid,reg_type,a_counter,v_counter 
          FROM regpatient where regpid=$regpid";
        $rs = $base->dbquery($sql);
        $kode = str_pad($rs->fields['pid'],10,'0',STR_PAD_LEFT);
        $dirname = KCFG_BASEDIR."scanned_files/".$kode;
        
			  if (file_exists($dirname))
        {
          $d = @dir($dirname);
          $s = '';
          $myreg = $rs->fields['reg_type'] . $rs->fields['v_counter'] . $rs->fields['a_counter'];
					
          while (false !== ($entry = $d->read())) 
          {
            if (
                (stristr($entry,'PATO') && stristr($entry,$myreg)) ||
                (stristr($entry,'LABORATORY') && stristr($entry,$myreg))
               )
            {
               $s .= "<a href=\"scanned_files/$kode/".rawurlencode($entry)."\" target=\"_blank\"><img border=0 src='images/icns/detail.gif'><b>$entry</b></a><br>";
            }
          }
          $d->close();
          
        }
        if ($s != '')
        {
          $tpl2->assign('ONE',$tpl,'template');
          $tpl2->parseConcat();
          $tpl2->assign('ONE',"<br><br><br><h2>IMAGES</h2>".$s);
          $tpl2->parseConcat();
          $tpl = $tpl2;
        }*/

        $this->tpl = $tpl;

        return;
      }

			
			//$sql= "SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
			//$rs=$base->dbquery($sql);
			//$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));

			$sql_group = "SELECT e.lpgid,e.lpgrname 
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' 
										group by e.lpgid,e.lpgrname ";
			$rs = $base->dbQuery($sql_group);
			
			$sql_param = "SELECT a.lodid,a.locid,b.finish_date,b.finish_note,
													c.lpid,e.lpgrname,c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata , c.is_header
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' and c.lpgid='%d' AND a.lpid_parent is null
										ORDER BY c.urutan,LOWER(c.lpname)";
										
			//$rs1 = $base->dbquery($sql_param);
			
			if($rs->EOF)
			{
				$tpl->assign('row_group','');
			}
			
			$no_res = '1';

			while(!$rs->EOF)
			{					
				$sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));
				//$base->db->debug = true; 
				$rs1 = $base->dbquery($sqly);
				//$base->db->debug = false; 
				$note = nl2br($rs1->fields['finish_note']);
				$tpl->Assign('VNOTE',$note);
			
				if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'even' : 'even';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}else{
							$top = ($no_res % 2 == '0')? 'even' : 'even';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}
				$tpl->assignDynamic('row_group',array(
							'VNAMA_GROUP'	=>	$rs->fields['lpgrname'],
							'TOP'			=>	$top,
							'BETWEEN'		=>	$between
							));
				
				if($rs1->fields['finish_date'] != '')
				{
					$finish = $d->dbtstamp2string($rs1->fields['finish_date']);
					
					if($rs1->fields['result'] < $rs1->fields['lo_critical']){
						$summary = "<font color=\"blue\">".$base->getLang('Rendah')."</font>";
					}elseif($rs1->fields['result'] > $rs1->fields['hi_critical']){
						$summary = "<font color=\"red\">".$base->getLang('Tinggi')."</font>";
					}else{
						$summary = "<font color=\"green\">".$base->getLang('Normal')."</font>";
					}
				}else{
					$summary = " ";
					$finish ="".$base->getLang('Belum selesai')."";
				}
										
					$is_header = '';
					$no = 0;
					while(!$rs1->EOF)
					{
						$is_header = $rs1->fields['is_header'];
					
						if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}else{
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}
						
						$check_jml_anak = $base->dbgetone("select count(lpid) from laboratory_param_detail where lpid_parent = ".$rs1->fields['lpid']);
						if($is_header=='t' && $check_jml_anak > 0)
          		$rowsub = $this->_process_sub_param_all($base,$rs1->fields['lpid'],$rs1->fields['lodid'],$dat,$res,false,$no_res);
						else
							$rowsub = array();

						$tobe = $rowsub;
						if (is_array($tobe))
						{
							$rowsub = $tobe['ret'];
						}
						
						$no++;
						
						if($rs1->fields['result'] != '' && $rs1->fields['result'] != ' ')
						{
								$nreff = explode(':',$this->_get_nilai_normal($base,$locid,$rs1->fields['lpid'],$rs1->fields['result'],$rs1->fields['result']));
								
								$vmin = $nreff[0];
								$vmax = $nreff[1];
								$nilai_normal = $nreff[2];
								$flag = $nreff[3];
								
								$result = $this->_get_nilai_hasil($rs1->fields['tipe_hasil'],$rs1->fields['result']);
						}			
						/*				
						if($rs1->fields['result']=='' || $nilai_normal == '')
								$img = '';			
						elseif($rs1->fields['result'] < $vmin)
								$img = ' <img src="images/lab_down_arrow.gif" width="12" height="12" />';			
						elseif($rs1->fields['result'] > $vmax)
								$img = ' <img src="images/lab_up_arrow.gif" width="12" height="12" />';				
						*/
								
						$tpl1->assignDynamic('row_kat',array(
							'VRESULT'			=> $result,
							'VNO_PARAM'		=>$rs1->fields['ltpid'],
							'VFINISH'			=>$finish,
							//'VNORMAL' =>$rs1->fields['lo_critical']." - ".$rs1->fields['hi_critical'],
							//'VNORMAL' =>$rs1->fields['median'],
							'VNORMAL' 		=>$nilai_normal,
							'VFLAG'				=>$flag,
							'VNAMA_PARAM'	=>'&nbsp;&nbsp;'.$no.'. '.$rs1->fields['lpname'],
							'VSATUAN'			=>$rs1->fields['lpsatuan'] ,
							'VNAMA_KAT'		=>$rs1->fields['lpgrname'],
							'VLODID'			=>$rs1->fields['lodid'],
							'VNO'					=>$no_res,
							'TOP'					=>$top,
							'BETWEEN'		=>$between,
							'ROWSUB'		=>$rowsub,
              'NW'        => '',
															));
					$tpl1->parseConcatDynamic('row_kat');
					
					$rs1->moveNext();
					$no_res++;

				}//end while row_kat
				
				$tpl->parseConcatDynamic('row_group');
				$tpl2->emptyparsedpage();
				
				$rs->moveNext();
				$no_res++;
					
			}	//end while row_group
			
			//$base->db->debug=true;
			$tpl->assign('VNOTE',$base->dbGetOne("select finish_note from lab_order_chem where locid=$locid"));
			$tpl->assign('bawah','');
			
			$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
		$mytpl->parseConcatDynamic('page');
    $this->tpl = $mytpl;
			
	}/*}}}*/
		
	function sub_laboratorium_list_order_search_detail_print($base)/*{{{*/
	{	
		//$base->db->debug=true;	
	    
		$locid=$this->get_var('locid');
		$user_2=$_SESSION['userdata']->pid;
		$print = $this->get_var('print');
		$namaJam=$this->get_var('NAMA');
		$view = $this->get_var('view');
		
		if($print=='yes') {			
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) 
			{
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=laboratorium_list_order_search_detail_print&view='.$view.'&locid='.$this->get_var('locid').'&'.MYSID.'\');
				</script>');
			} 
			else 
			{
				$rec['lphid'] 		= $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
				$rec['user_name'] 	= $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] 	= $_SERVER['REMOTE_ADDR'];
				$rec['locid'] 		= $locid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
				
				die('<script language="javascript">
					window.opener.location.replace(\'print2.php?mod=laboratorium_list_order_search_detail&NAMA='.$this->get_var('NAMA').'&view='.$view.'&locid='.$locid.'&print=yes&printable=yes&'.MYSID.'\');
					window.close();
				</script>');
				
			}
		} else {
			//$sql = "select is_printable from lab_order_chem_detail where ";
		
			$tpl = $base->_get_tpl('laboratorium_list_order_search_detail_print.html');					
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			
			$tpl->assign(array(
				'HEADER'	=>	$base->getLang('Konfirmasi'),
				'TGL'		=>	$base->getLang('Tanggal'),
				'PETUGAS'	=>	$base->getLang('Petugas'),
				'PASSWORD'	=>	$base->getLang('Password'),
				'SUBMIT'	=>	$base->getLang('Submit'),
				'TUTUP'		=>	$base->getLang('Tutup'),
				'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
				'VPETUGAS'	=>	$name_real,
				'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
				'locid'		=>	$locid,
				'VNAMA'		=>  $namaJam,
				'VIEW'		=>	$view,
			));
		
			$this->tpl = $tpl;
		}
		/*
		if($print=='yes') 
		{
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) 
			{
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=laboratorium_list_order_search_detail_print&locid='.$this->get_var('locid').'&'.MYSID.'\');
				</script>');
			} 
			else 
			{
				$rec['lphid'] = $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
				$rec['user_name'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
				$rec['locid'] = $this->get_var('locid');
				$rec['create_id'] = $rs->fields['pid'];
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
								
				die('<script language="javascript">
					window.opener.location.replace(\'?mod=laboratorium_list_order_search_detail_printable&locid='.$this->get_var('locid').'&printable=yes&'.MYSID.'\');
					window.close();
				</script>');
			}
		} 
		else 
		{	
			$sequel="SELECT A.lphid FROM lab_print_history A WHERE A.locid='$locid' AND A.create_id='$user_2'";
	  		$hasil_2=$base->dbGetOne($sequel);	
			if($hasil_2=='')
			{
				$rec['lphid'] = $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
				$rec['user_name'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
				$rec['locid'] = $this->get_var('locid');
				$rec['create_id'] = $user_2;
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);	
				
				die('<script language="javascript">
					window.opener.location.replace(\'?mod=laboratorium_list_order_search_detail_printable&locid='.$this->get_var('locid').'&printable=yes&'.MYSID.'\');
					window.close();
				</script>');
				
			}
			else
			{
				$tpl = $base->_get_tpl('laboratorium_list_order_search_detail_print.html');
				$tpl->assign('PRINT_2','');
			
				$dp = new dateparse;
				$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			
				$tpl->assign(array(
					'HEADER'	=>	$base->getLang('Konfirmasi'),
					'TGL'		=>	$base->getLang('Tanggal'),
					'PETUGAS'	=>	$base->getLang('Petugas'),
					'PASSWORD'	=>	$base->getLang('Password'),
					'SUBMIT'	=>	$base->getLang('Submit'),
					'TUTUP'		=>	$base->getLang('Tutup'),
					'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
					'VPETUGAS'	=>	$name_real,
					'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
					'locid'		=>	$this->get_var('locid'),
				));
			
				$this->tpl = $tpl;
			}
			
		}
		*/
	
	}/*}}}*/


		/** Detail Search Result Laboratorium order list **/
		function sub_laboratorium_list_order_search_detail($base)/*{{{*/
		{
			//$base->db->debug = true;
			$locid = $this->get_var('locid');
			$reload = $this->get_var('reload');
			$cmbtmp = $this->get_var('cmbtmp');
			$view_only = $this->get_var('vo');
			$d = new DateParse; 
			//jika reload filter lagi tampilannya
			if($reload==1)
			{
				$print = $this->get_var('toprint');
				$to_print = '0';
				foreach($print as $p => $i)
				{
					$to_print .= ','.$p;
				}
				$sql_to_print = " AND aa.lpid_header IN (".$to_print.") " ;
			}
			if($cmbtmp == 'tmptext')
				$tpl=$base->_get_tpl('print_laboratory_text.html');
			else
				$tpl=$base->_get_tpl('print_laboratory.html');
			
			$dgnkop = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lab_dgn_kop'");
			if($dgnkop=='f'){ 
				$withkop = 'none'; 
				$unwithkop = ''; 
			}else{
				$withkop = ''; 
				$unwithkop = 'none'; 
			}
			
						
			$tpl->assign(array(
            'WITHKOP'  => $withkop,
			'UNWITHKOP'  => $unwithkop,
			));
		
			$tpl->defineDynamicBlock('row_detail');
			$tpl->defineDynamicBlock('row_setting');
				
			$this->_header_lab_list_detail($base,$locid,$tpl);
			
			$cek_dispspeciment = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'show_speciment_print_lab'");
			$cek_dispheader = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'show_header_print_lab'");
			$cek_disp_flag = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lab_display_flag'");
						
			$tpl->assign(array(
					'reload' 					=> $base->getLang('Reload'),
					'selecttmpnormal'	=> ($cmbtmp == 'tmpnormal') ? 'selected="selected"': '',
					'selecttmptext'		=> ($cmbtmp == 'tmptext') ? 'selected="selected"' : '',
					'VIEW_ONLY'				=> ($view_only==1) ? 'display: none;' : '',
					'DISPSPECIMENT'			=> ($cek_dispspeciment=='t') ? '' : 'none',
					'DISPHEADER'			=> ($cek_dispheader=='t') ? '' : 'none',
					'by'					=> $base->getLang('oleh'),
					'at'					=> $base->getLang('pada'),
					'Verify'				=> $base->getLang('Verifikasi'),
					'DISPFLAG'		=> ($cek_disp_flag=='f') ? "display:none;" : "",
			));
			
			//check bill status alert
			$bill_status = $this->check_bill_status_lab($base, $locid);
			if(strtolower($bill_status)=='belum bayar')
				$bill_status_alert = "if(!confirm('Status tagihan pasien belum lunas\\nTeruskan Print Hasil?')) return false;";
			$tpl->assign(array(
					'BILL_STATUS_ALERT'		=>	$bill_status_alert,
			));
					
			
			$sqls = "SELECT  blood_no,urine_no,stool_no,bodyfluid_no ,get_name(verify_id) as vername,verify_time FROM laboratory_order_chem WHERE locid=".$locid;
			$rs=$base->dbquery($sqls);
			if($rs->EOF)
			{
			$tpl->assign(array(
						'VBLOODNO'			=> '-',
						'VURINENO'			=> '-',
						'VSTOOLNO'			=> '-',
						'VBODYFLUIDNO'	=> '-',
						'VVERIFY' 			=> '-',
						'VVERIFYDATE' 	=> '-',
				));
			}
			while (!$rs->EOF)
			{
				$datever = split(' ',$rs->fields['verify_time']);
				$tpl->assign(array(
						'VBLOODNO'	=>$rs->fields['blood_no'],
						'VURINENO'	=>$rs->fields['urine_no'],
						'VSTOOLNO'	=>$rs->fields['stool_no'],
						'VBODYFLUIDNO'	=>$rs->fields['bodyfluid_no'],
						'VVERIFY' 		=> $rs->fields['vername'],
						'VVERIFYDATE' 	=> $d->dbtstamp2string($datever[0]),
				));
				$rs->movenext();
			}
			
			//untuk setting print			
			$sql = "SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,a.lpid_parent,e.lpgrname,
							c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable
							,a.nnormal_sub,a.nnormal, c.urutan,e.lpgid
					FROM 	laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c, lab_paramgroup e 
					WHERE 	a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid=".$locid." AND a.lpid_parent is null
					ORDER BY c.lpgid";
			
			$rs = $base->dbquery($sql);
			while(!$rs->EOF)
			{
				if($last_lpgrname != $rs->fields['lpgrname'])	
				{
					$groupsetting = '<tr>
															<td class="label" colspan = "2"> '.$rs->fields['lpgrname'].'</td>
														<tr>';
				}
				else
				{
					$groupsetting = '';
				}	
			
				if($reload==1)
				{
					if($print[$rs->fields['lpid']] == 't')
						$checked = ' checked="checked" ';
					else						
						$checked = ' ';
				}
				else
					$checked = ' checked="checked" ';
				
				$tpl->assignDynamic('row_setting',array(
					'checked'					=> $checked,
					'GROUPSETTING'	=> $groupsetting,
					'VARTOCHECK' => $strlodid,
					'LODID'	=> $rs->fields['lodid'],
					'LPID'	=> $rs->fields['lpid'],
					'VSETPEMERIKSAAN'	=> $rs->fields['lpname'],
				));
				$tpl->parseConcatDynamic('row_setting');
				
				$last_lpgrname = $rs->fields['lpgrname'];
				
				$rs->moveNext();
			}
			
			$sql_param = "SELECT * 
						FROM
									(SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,
													CASE when a.lpid_parent is null then
															a.lpid
													ELSE
														  a.lpid_parent
													END	as lpid_header,a.lpid_parent,
													(select is_printable 
													 from laboratory_order_chem_detail 
													 where lpid = a.lpid_parent and locid = a.locid
													 limit 1) as is_print_header,
												CASE when a.lpid_parent is null then
													e.lpgrname
												ELSE
													(select y.lpgrname from laboratory_param x,lab_paramgroup y 
													 where x.lpgid= y.lpgid AND x.lpid = a.lpid_parent 
													 limit 1)
												END as lpgrname,
												c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable
												,a.nnormal_sub,a.nnormal, c.urutan,
												(CASE when a.lpid_parent is null then
													e.lpgid
												ELSE
													(SELECT lpgid FROM laboratory_param WHERE lpid = a.lpid_parent)
												END) as lpgid, 
												c.tipe_hasil, f.lpid_urut, a.metode
									FROM 	laboratory_order_chem_detail a
												LEFT JOIN laboratory_param_detail f ON a.lpid = f.lpid AND a.lpid_parent = f.lpid_parent
											,laboratory_order_chem b,laboratory_param c, lab_paramgroup e 
									WHERE 	a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid=".$locid." ) as aa											
						WHERE ((aa.is_printable IS NULL OR aa.is_printable='t')
														OR aa.is_print_header = true) ".$sql_to_print." 
						ORDER BY aa.lpgid,aa.lpid_header,aa.lpid_parent DESC,aa.lpid_urut,LOWER(aa.lpname)	";
			//echo '<pre>'.$sql_param.'</pre>';
			
			$rs = $base->dbquery($sql_param);
			$last_lpgrname = '';
			while(!$rs->EOF)
			{
				$result = '';
				$nilai_normal = '';
				$flag = '';
			
				if($last_lpgrname != $rs->fields['lpgrname'])	
				{
					$group = '<tr>
								<td colspan="'.(($cek_disp_flag=='f') ? "5" : "6").'" class="label"> '.$rs->fields['lpgrname'].'
								</td>
							  <tr>';
				}
				else
				{
					$group = '';
				}
				
				if($rs->fields['lpid_parent']!='')
				{
					$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp;- '.$rs->fields['lpname'];
				}
				else
				{
					$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
				}
						
				if($rs->fields['result'] != '' && $rs->fields['result'] != ' ')
				{
					$nreff = explode('::',$this->_get_nilai_normal($base,$rs->fields['locid'],$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['result']));
					
					$vmin = $nreff[0];
					$vmax = $nreff[1];
					$nilai_normal = $nreff[2];
					$flag = $nreff[3];					
				}	
				
				$result = $this->_get_nilai_hasil($rs->fields['tipe_hasil'],$rs->fields['result']);
				$mycek_flag = str_replace('<font color="red">',"",$flag);
				$mycek_flag = str_replace('</font>',"",$mycek_flag);
				
				if($mycek_flag=='Tinggi' || $mycek_flag=='Rendah' || $mycek_flag=='Abnormal')
				{
					$result = '<font color="red">'.$result.'</font>';
				}
				
				/*
				if($rs->fields['result']=='' || $nilai_normal == '')
						$img = '';			
				elseif($rs->fields['result'] < $vmin)
						$img = ' <img src="images/lab_down_arrow.gif" width="12" height="12" />';			
				elseif($rs->fields['result'] > $vmax)
						$img = ' <img src="images/lab_up_arrow.gif" width="12" height="12" />';							
				*/		
				if($rs->fields['result']=='')
				{
					$result='';
					$rs->fields['lpsatuan'] = '';
					$nilai_normal = '';
					$flag ='';
				}
				
				if($cmbtmp == 'tmptext')
				{
					$result = str_replace(chr(13),"<br>",$result);
				}
				
				$tpl->assignDynamic('row_detail',array(
					'VGROUP'			=> $group,
					'VNAMA_PARAM'		=> $nama_param,
					'DISPFLAG'			=> ($cek_disp_flag=='f') ? "display:none;" : "",
					'VFLAG'				=> $flag,
					'VRESULT'			=> $result,
					'VSATUAN'			=> $rs->fields['lpsatuan'] ,
					'VNORMAL'			=> nl2br($nilai_normal),
					'VMETODE'			=> $rs->fields['metode'] ,
				));
				$tpl->parseConcatDynamic('row_detail');
				
				$last_lpgrname = $rs->fields['lpgrname'];
				
				$rs->moveNext();
			}
			
			$this->tpl = $tpl;				
		}/*}}}*/
		
		
		/** Detail Search Result Laboratorium order list **/
		function sub_laboratorium_list_order_search_detail_old2($base)/*{{{*/
		{
      #$base->kcfg['soft_error'] = true; // SENIN 24 SENIN 
      #$base->db->debug = true;
			$view = $this->get_var('view');
			$locid = $this->get_var('locid');
			$base->kcfg['debug_level'] = 2;
			$max_row = 24;					
			$page = 1;
			$namaJam=$this->get_var('NAMA',date('H:i:s'));
			
			$mytpl = $base->_get_tpl('print_tpl.html');
			$mytpl->defineDynamicBlock('page');
			$print=$this->get_var('print','no');	
			
			if($print=='yes')
				$tpl=$base->_get_tpl('print_lab_2.html');
			else
	  			$tpl=$base->_get_tpl('print_lab.html');

			
			
			// add by kim isi specimen type number
				#$locid = @intval($this->Q['locid']);
				//tambahan untuk verify user
				$sqls = "SELECT  blood_no,urine_no,stool_no,bodyfluid_no ,get_name(verify_id) as vername,verify_time FROM lab_order_chem WHERE locid=".$locid;
				//$base -> db -> debug = true;
				$rs=$base->dbquery($sqls);
				//$base -> db -> debug = false;
				if($rs->EOF){}
				{
				$tpl->assign(array(
							'VBLOODNO'	=>'',
							'VURINENO'	=>'',
							'VSTOOLNO'	=>'',
							'VBODYFLUIDNO'	=>'',
							'VVERIFY' 		=> '',
							'VVERIFYDATE' 	=> '',
					));
				}
				while (!$rs->EOF)
				{
					$datever = split(' ',$rs->fields['verify_time']);
					$tpl->assign(array(
							'VBLOODNO'	=>$rs->fields['blood_no'],
							'VURINENO'	=>$rs->fields['urine_no'],
							'VSTOOLNO'	=>$rs->fields['stool_no'],
							'VBODYFLUIDNO'	=>$rs->fields['bodyfluid_no'],
							'VVERIFY' 		=> $rs->fields['vername'],
							'VVERIFYDATE' 	=> $datever[0],
					));
					$rs->movenext();
				}
		//===============		

		
			
			$tpl1 =& $tpl->defineDynamicBlock('row_group');
			$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
			$tpl->defineDynamicBlock('bawah');
			
			
			 if($print=='yes')
	  			$tpl->assign('PRINT','printPage()');
	  		else
	  			$tpl->assign('PRINT','');
			
			
			$d = new DateParse;
			#$locid = @intval($this->Q['locid']);
			//$tpl->defineDynamicBlock('row_group');
			
			$this->_header_lab_list_detail($base,$locid,$tpl);
			$addsql = "";
			if($view!='') $addsql = " AND e.lpgid=$view ";
			
			$sql_group = "SELECT e.lpgid,e.lpgrname FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param 	
													 c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpgid=e.lpgid AND a.locid=".$locid." 
												$addsql
										group by e.lpgid,e.lpgrname, e.no_urut 
												
										ORDER BY e.no_urut";
			$rs = $base->dbQuery($sql_group); //echo '<pre>'.$sql_group.'</pre>';
			
			//die('Testing ' . $sql_group);
			$sql_param = "	SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.median,c.lo_critical,c.hi_critical,c.ltpid
									,e.lpgrname,d.lpname,a.result,d.lpsatuan,d.data,d.nreff,a.subdata,a.is_printable
									,a.nnormal_sub,a.nnormal
							FROM 	lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
							WHERE 	a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid=".$locid." and c.lpgid='%d'
											AND (a.is_printable IS NULL OR a.is_printable='t')
							ORDER BY c.urutan,LOWER(d.lpname)
				";
			//$rs1 = $base->dbquery($sql_param);
			
			if($rs->EOF)
			{
				$tpl->assign('row_group','');
			}
			
			$no_res = '0';$row = 1;
			//initial microbiology, set to false
			$microbiology = false;
			while(!$rs->EOF)
			{	
				$sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));				
				$rs1 = $base->dbquery($sqly);
				$note = nl2br($rs1->fields['finish_note']);
				#echo $sqly."<br><br><br>";
				
				$tpl->Assign('VNOTE',$note);
			
				if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top1' : 'top2';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}else{
							$top = ($no_res % 2 == '0')? 'top1' : 'top2';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}
				
				$tpl->assignDynamic('row_group',array(
							'VNAMA_GROUP'	=>$rs->fields['lpgrname'],
							'TOP'			=>$top,
							'BETWEEN'=>$between
							));
				$no_res++;
				if($rs1->fields['finish_date'] != '')
				{
					$finish = $d->dbtstamp2string($rs1->fields['finish_date']);
					
					if($rs1->fields['result'] < $rs1->fields['lo_critical'])
					{
						$summary = "<font color=\"blue\">".$base->getLang('Rendah')."</font>";
					}
					elseif($rs1->fields['result'] > $rs1->fields['hi_critical'])
					{
						$summary = "<font color=\"red\">".$base->getLang('Tinggi')."</font>";
					}
					else
					{
						$summary = "<font color=\"green\">".$base->getLang('Normal')."</font>";
					}
					}else
					{
						$summary = " ";
						$finish ="".$base->getLang('Belum selesai')."";
					}
					
					if($rs1->EOF)
					{
						$tpl1->assign('row_kat','');
					}
					
					while(!$rs1->EOF)
					{
/*					
						if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}else{
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}
*/
/*
						$rowsub = '';
						$dat = @unserialize($rs1->fields['data']);
						$res = @unserialize($rs1->fields['subdata']);
						$nnormal_sub = @unserialize($rs1->fields['nnormal_sub']);
						#print_r($nnormal_sub);
						if (is_array($dat))
						{
							$rowsub = $this->_process_sub_param_all($base,$rs1->fields['lodid'],$dat,$res,false,$no_res,$rs->fields['lpgid'],$nnormal_sub);
						}

						$tobe = $rowsub;
						if (is_array($tobe))
						{
							$rowsub = $tobe['ret'];
						}
*/						
						if(!empty($rs1->fields['nnormal']))
							$nnormal = $rs1->fields['nnormal'];
						else
							$nnormal = $rs1->fields['nreff'];
							
						$result_lab = $rs1->fields['result'];
						
						
						
						
						/* ---------------- Dadan : START Page Break ---------------- */
						$cetak_header = $this->get_page_break($base,$no_res,$d);
						/* ---------------- Dadan :  END  Page Break ---------------- */
						
						/* ---------------- Dadan : START test ngitung karakter ---------------- */
						
					  $result_lab = $this->_get_result_lab($rs1->fields['result']);
						$result_lab = wordwrap($result_lab,40, "\n");
						$nnormal 	= wordwrap($nnormal,40, "\n");
						$jml_br_nn 	= substr_count($nnormal,"\n") + 1;
						$jml_br_rl 	= substr_count($result_lab,"\n") + 1;
						
						$no_res += ($jml_br_nn>$jml_br_rl)?$jml_br_nn:$jml_br_rl;
						
						/* ---------------- Dadan :  END  test ngitung karakter ---------------- */	
						
						
						
						//---------------- SUB PARAM -------------------
						$rowsub = '';
						$dat = @unserialize($rs1->fields['data']);
						$res = @unserialize($rs1->fields['subdata']);
						$nnormal_sub = @unserialize($rs1->fields['nnormal_sub']);
						#print_r($nnormal_sub);
						if (is_array($dat))
						{
							$rowsub = $this->_process_sub_param_all($base,$rs1->fields['lodid'],$dat,$res,$this->get_var('printable'),$no_res,$rs->fields['lpgid'],$nnormal_sub);
						}

						$tobe = $rowsub;
						if (is_array($tobe))
						{
							$rowsub = $tobe['ret'];
						}
						//-----------------------------------------------
						
						
						$tpl1->assignDynamic('row_kat',array(
							'CETAK_HEADER'	=> $cetak_header,
							'VRESULT'		=> nl2br($result_lab),
							'VNO_PARAM'		=> $rs1->fields['ltpid'],
							'VFINISH'		=> $finish,
							//'VNORMAL' 	=> nl2br($rs1->fields['nreff']),
							'VNORMAL' 		=> nl2br($nnormal),
							'checked'		=> ($rs1->fields['is_printable']=='t')?'checked="checked"':'',
							'VNAMA_PARAM'	=> $rs1->fields['lpname'],
							'VSATUAN'		=> $rs1->fields['lpsatuan'] ,
							'VNAMA_KAT'		=> $rs1->fields['lpgrname'],
							'VLODID'		=> $rs1->fields['lodid'],
							'VNO'			=> $no_res,
							'TOP'			=> $top,
							'BETWEEN'		=> $between,
							'ROWSUB'		=> $rowsub.$breaker,
							'VTRC'			=> '['.$rs1->fields['lodid'].'][0]',
						));
						$tpl1->parseConcatDynamic('row_kat');
						$rs1->moveNext();
						#$no_res++;
						
					}//end while row_kat
					
					$tpl->parseConcatDynamic('row_group');
					$tpl2->emptyparsedpage();
					$rs->moveNext();
					#$no_res++;
					#$row++;					
			}	//end while row_group
			
			if($print=='yes') {				
				$tpl->assign('PRINT_2','printPage('.@intval($row).');');
	  		} else {
				$tpl->assign('PRINT_2','');
			}
			
			if($this->get_var('print')=='yes') {
				$tpl->assign('PRINTPAGE','parent[\'printable\'].focus();parent[\'printable\'].print();');
			} else {
				$tpl->assign('PRINTPAGE','');
			}
			
			//$sqh = "select lphid from lab_print_history where create_id = '".$_SESSION['userdata']->pid."' and locid = '".$locid."'";
			$sqh = "select lphid from lab_print_history where locid = '".$locid."'";
			$rh = $base->dbQuery($sqh);
			if($rh->EOF) {					
				$printable = '<input type="button" value="Print"  onClick="printPageFirst();">';	
						
			} 
			else 
			{				
				$printable = '<input type="button" value="Print" onClick="konfirmasi();">';
			}
			
			$first = $this->get_var('first');
			if($first == 'yes') {
				$rec['lphid'] 		= $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
				$rec['user_name'] 	= $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] 	= $_SERVER['REMOTE_ADDR'];
				$rec['locid'] 		= $locid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
			} 
						
			$tpl->assign('bawah','');
			$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
			$mytpl->parseConcatDynamic('page');
			$mytpl->assign(array(
				'No.Rekam_Medis'=>	$base->getLang('NO. REKAM MEDIS'),
				'Nama'			=>	$base->getLang('Nama'),
				'Tanggal'		=>	$base->getLang('Tanggal'),
				'Jam'			=>	$base->getLang('Jam'),
				'Alamat'		=>	$base->getLang('Alamat'),
				'No.Order'		=>	$base->getLang('No order'),
				'Usia'			=>	$base->getLang('Umur'),
				'Masuk'			=>	$base->getLang('Masuk'),
				'Keluar'			=>	$base->getLang('Keluar'),
				'Dokter_Perujuk'	=>	$base->getLang('Dokter Perujuk'),
				'HASIL_LABORATORIUM'=>	$base->getLang('Hasil laboratorium'),
				'PEMERIKSAAN'		=>	$base->getLang('Pemeriksaan'),		
				'NILAI_RUJUKAN'		=>	$base->getLang('NILAI RUJUKAN'),
				'CATATAN'			=>	$base->getLang('CATATAN'),
				'Penanggung_jawab'	=>	$base->getLang('Penanggung jawab'),
				'Tutup'				=>	$base->getLang('tutup'),
				'HASIL'				=>	$base->getLang('hasil'),
				'SATUAN'			=>	$base->getLang('satuan'),
				'Penjamin'			=>  $base->getLang('Penjamin'),
				'Poly / Ward'		=>  $base->getLang('Poly / Ward'),
				'SPESIALIS PATOLOGI KLINIK'	=>	$base->getLang('SPESIALIS PATOLOGI KLINIK'),
				'PRINTABLE'			=>	$printable,
				'LOCID'				=>	$locid,
				'SID'				=>	MYSID
				));
				
			/* -- Haekal -- */
			/* -- Shortir Data parameter Print Result -- */						
			$sqv = "SELECT  e.lpgrname, e.lpgid 
							FROM lab_order_chem_detail a,lab_order_chem b
								 ,lab_test_param c,lab_paramgroup e
							WHERE a.locid=b.locid AND a.ltpid=c.ltpid
								  AND c.lpgid=e.lpgid AND a.locid=$locid 		
							group by e.lpgid,e.lpgrname
							ORDER BY lpgrname";
			$rv = $base->dbQuery($sqv);
			$vview = $rv->getMenu2('view', $view, true, false, 0, '');
			$mytpl->assign(array(
					'VIEW'		=>	$view,
					'VGROUP'	=>	$vview
					));
			/* -- Haekal -- */
			
			// Dadan. bill status alert
			$bill_status = $this->check_bill_status_lab($base, $locid);
			if(strtolower($bill_status)=='belum bayar')
				$bill_status_alert = "if(!confirm('Status tagihan pasien belum lunas\\nTeruskan Print Hasil?')) return false;";
			$mytpl->assign(array(
					'BILL_STATUS_ALERT'		=>	$bill_status_alert,
					));
			
    $this->tpl = $mytpl;
			
		}/*}}}*/
		
		/** Detail Search Result Laboratorium order list **/
		function sub_laboratorium_list_order_search_detail_OLD($base)/*{{{*/
		{
            #$base->kcfg['soft_error'] = true; // SENIN 24 SENIN 
            //$base->db->debug = true;
			$view = $this->get_var('view');
			$base->kcfg['debug_level'] = 2;
			$max_row = 24;					
			$page = 1;
			$namaJam=$this->get_var('NAMA',date('H:i:s'));
			
			$mytpl = $base->_get_tpl('print_tpl.html');
			$mytpl->defineDynamicBlock('page');
			$print=$this->get_var('print','no');	
			
			if($print=='yes')
				$tpl=$base->_get_tpl('print_lab_2.html');
			else
	  			$tpl=$base->_get_tpl('print_lab.html');

			
			
			// add by kim isi specimen type number
				$locid = @intval($this->Q['locid']);
				$sqls = "SELECT  blood_no,urine_no,stool_no,bodyfluid_no FROM lab_order_chem WHERE locid=".$locid;
				$rs=$base->dbquery($sqls);
				if($rs->EOF){}
				{
				$tpl->assign(array(
							'VBLOODNO'	=>'',
							'VURINENO'	=>'',
							'VSTOOLNO'	=>'',
							'VBODYFLUIDNO'	=>'',
					));
				}
				while (!$rs->EOF)
				{
					$tpl->assign(array(
							'VBLOODNO'	=>$rs->fields['blood_no'],
							'VURINENO'	=>$rs->fields['urine_no'],
							'VSTOOLNO'	=>$rs->fields['stool_no'],
							'VBODYFLUIDNO'	=>$rs->fields['bodyfluid_no'],
					));
					$rs->movenext();
				}
		//===============		

		
			
			$tpl1 =& $tpl->defineDynamicBlock('row_group');
			$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
			$tpl->defineDynamicBlock('bawah');
			
			
			 if($print=='yes')
	  			$tpl->assign('PRINT','printPage()');
	  		else
	  			$tpl->assign('PRINT','');
			
			
			$d = new DateParse;
			$locid = @intval($this->Q['locid']);
			//$tpl->defineDynamicBlock('row_group');
			
			$this->_header_lab_list_detail($base,$locid,$tpl);
			$addsql = "";
			if($view!='') $addsql = " AND e.lpgid=$view ";
			
			$sql_group = "SELECT e.lpgid,e.lpgrname FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param 	
													 c,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpgid=e.lpgid AND a.locid=".$locid." 
												$addsql
										group by e.lpgid,e.lpgrname, e.no_urut 
												
										ORDER BY e.no_urut";
			$rs = $base->dbQuery($sql_group); //echo '<pre>'.$sql_group.'</pre>';
			
			//die('Testing ' . $sql_group);
			$sql_param = "	SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.median,c.lo_critical,c.hi_critical,c.ltpid
									,e.lpgrname,d.lpname,a.result,d.lpsatuan,d.data,d.nreff,a.subdata,a.is_printable
									,a.nnormal_sub,a.nnormal
							FROM 	lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
							WHERE 	a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid=".$locid." and c.lpgid='%d'
							ORDER BY c.urutan,LOWER(d.lpname)
				";
			//$rs1 = $base->dbquery($sql_param);
			
			if($rs->EOF)
			{
				$tpl->assign('row_group','');
			}
			
			$no_res = '1';$row = 1;
			//initial microbiology, set to false
			$microbiology = false;
			while(!$rs->EOF)
			{	
				
				$sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));				
				$rs1 = $base->dbquery($sqly);
				$note = nl2br($rs1->fields['finish_note']);
				#echo $sqly."<br><br><br>";
				
				$tpl->Assign('VNOTE',$note);
			
				if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top1' : 'top2';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}else{
							$top = ($no_res % 2 == '0')? 'top1' : 'top2';
							$between = ($no_res % 2 == '0')? 'between1' : 'between22';
						}
				$tpl->assignDynamic('row_group',array(
							'VNAMA_GROUP'	=>	$rs->fields['lpgrname'],
							'TOP'			=>$top,
							'BETWEEN'=>$between
							));
				
				if($rs1->fields['finish_date'] != '')
				{
					$finish = $d->dbtstamp2string($rs1->fields['finish_date']);
					
					if($rs1->fields['result'] < $rs1->fields['lo_critical'])
					{
						$summary = "<font color=\"blue\">".$base->getLang('Rendah')."</font>";
					}
					elseif($rs1->fields['result'] > $rs1->fields['hi_critical'])
					{
						$summary = "<font color=\"red\">".$base->getLang('Tinggi')."</font>";
					}
					else
					{
						$summary = "<font color=\"green\">".$base->getLang('Normal')."</font>";
					}
					}else
					{
						$summary = " ";
						$finish ="".$base->getLang('Belum selesai')."";
					}
					
					if($rs1->EOF)
					{
						$tpl1->assign('row_kat','');
					}
					
					while(!$rs1->EOF)
					{
						if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}else{
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
						}

						$rowsub = '';
						$dat = @unserialize($rs1->fields['data']);
						$res = @unserialize($rs1->fields['subdata']);
						$nnormal_sub = @unserialize($rs1->fields['nnormal_sub']);
						#print_r($nnormal_sub);
						if (is_array($dat))
						{
							$rowsub = $this->_process_sub_param_all($base,$rs1->fields['lodid'],$dat,$res,false,$no_res,$rs->fields['lpgid'],$nnormal_sub);
						}

						$tobe = $rowsub;
						if (is_array($tobe))
						{
							$rowsub = $tobe['ret'];
						}
						
						if(!empty($rs1->fields['nnormal']))
							$nnormal = $rs1->fields['nnormal'];
						else
							$nnormal = $rs1->fields['nreff'];
							
						$result_lab = $rs1->fields['result'];
						/* ---------------- Dadan : START test ngitung karakter ---------------- */
						
/*						$result_lab = $this->_get_result_lab($rs1->fields['result']);
						$result_lab = $this->str_parser($result_lab);
						$nnormal 	= $this->str_parser($nnormal);
						$jml_br_nn 	= substr_count($nnormal,"\n");
						$jml_br_rl 	= substr_count($result_lab,"\n");
						
						$no_res += $jml_br_nn;
*/						
						/* ---------------- Dadan :  END  test ngitung karakter ---------------- */						
						$tpl1->assignDynamic('row_kat',array(
							'VRESULT'		=> nl2br($result_lab),
							'VNO_PARAM'		=> $rs1->fields['ltpid'],
							'VFINISH'		=> $finish,
							//'VNORMAL' 	=> nl2br($rs1->fields['nreff']),
							'VNORMAL' 		=> nl2br($nnormal),
							'checked'		=> ($rs1->fields['is_printable']=='t')?'checked="checked"':'',
							'VNAMA_PARAM'	=> $rs1->fields['lpname'],
							'VSATUAN'		=> $rs1->fields['lpsatuan'] ,
							'VNAMA_KAT'		=> $rs1->fields['lpgrname'],
							'VLODID'		=> $rs1->fields['lodid'],
							'VNO'			=> $no_res,
							'TOP'			=> $top,
							'BETWEEN'		=> $between,
							'ROWSUB'		=> $rowsub.$breaker,
							'VTRC'			=> '['.$rs1->fields['lodid'].'][0]',
						));
						$tpl1->parseConcatDynamic('row_kat');
						$rs1->moveNext();
						$no_res++;
						
					}//end while row_kat
					
					$tpl->parseConcatDynamic('row_group');
					$tpl2->emptyparsedpage();
					$rs->moveNext();
					$no_res++;
					#$row++;					
			}	//end while row_group
			
			if($print=='yes') {				
				$tpl->assign('PRINT_2','printPage('.@intval($row).');');
	  		} else {
				$tpl->assign('PRINT_2','');
			}
			
			if($this->get_var('print')=='yes') {
				$tpl->assign('PRINTPAGE','parent[\'printable\'].focus();parent[\'printable\'].print();');
			} else {
				$tpl->assign('PRINTPAGE','');
			}
			
			$sqh = "select lphid from lab_print_history where create_id = '".$_SESSION['userdata']->pid."' and locid = '".$locid."'";
			$rh = $base->dbQuery($sqh);
			if($rh->EOF) {					
				$printable = '<a href="#" onClick="printPageFirst();">Print</a>';				
			} else {				
				//$printable = '<a href="#" onClick="NewWindow(\'?mod=laboratorium_list_order_search_detail_print&locid='.$locid.'&'.MYSID.'\',\'print_lab\',350,200,\'yes\');return false;">Print</a>';
				
				$printable = '<a href="#" onClick="konfirmasi();">Print</a>';
			}
			
			$first = $this->get_var('first');
			if($first == 'yes') {
				$rec['lphid'] 		= $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
				$rec['user_name'] 	= $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] 	= $_SERVER['REMOTE_ADDR'];
				$rec['locid'] 		= $locid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
			} 
						
			$tpl->assign('bawah','');
			$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
			$mytpl->parseConcatDynamic('page');
			$mytpl->assign(array(
				'No.Rekam_Medis'=>	$base->getLang('NO. REKAM MEDIS'),
				'Nama'			=>	$base->getLang('Nama'),
				'Tanggal'		=>	$base->getLang('Tanggal'),
				'Jam'			=>	$base->getLang('Jam'),
				'Alamat'		=>	$base->getLang('Alamat'),
				'No.Order'		=>	$base->getLang('No order'),
				'Usia'			=>	$base->getLang('Umur'),
				'Masuk'			=>	$base->getLang('Masuk'),
				'Keluar'			=>	$base->getLang('Keluar'),
				'Dokter_Perujuk'	=>	$base->getLang('Dokter Perujuk'),
				'HASIL_LABORATORIUM'=>	$base->getLang('Hasil laboratorium'),
				'PEMERIKSAAN'		=>	$base->getLang('Pemeriksaan'),		
				'NILAI_RUJUKAN'		=>	$base->getLang('NILAI RUJUKAN'),
				'CATATAN'			=>	$base->getLang('CATATAN'),
				'Penanggung_jawab'	=>	$base->getLang('Penanggung jawab'),
				'Tutup'				=>	$base->getLang('tutup'),
				'HASIL'				=>	$base->getLang('hasil'),
				'SATUAN'			=>	$base->getLang('satuan'),
				'Penjamin'			=>  $base->getLang('Penjamin'),
				'Poly / Ward'		=>  $base->getLang('Poly / Ward'),
				'SPESIALIS PATOLOGI KLINIK'	=>	$base->getLang('SPESIALIS PATOLOGI KLINIK'),
				'PRINTABLE'			=>	$printable,
				'LOCID'				=>	$locid,
				'SID'				=>	MYSID
				));
				
			/* -- Haekal -- */
			/* -- Shortir Data parameter Print Result -- */						
			$sqv = "SELECT  e.lpgrname, e.lpgid 
							FROM lab_order_chem_detail a,lab_order_chem b
								 ,lab_test_param c,lab_paramgroup e
							WHERE a.locid=b.locid AND a.ltpid=c.ltpid
								  AND c.lpgid=e.lpgid AND a.locid=$locid 		
							group by e.lpgid,e.lpgrname
							ORDER BY lpgrname";
			$rv = $base->dbQuery($sqv);
			$vview = $rv->getMenu2('view', $view, true, false, 0, 'class="textbox"');
			$mytpl->assign(array(
					'VIEW'		=>	$view,
					'VGROUP'	=>	$vview
					));
			/* -- Haekal -- */
			
    $this->tpl = $mytpl;
			
		}/*}}}*/
			
	function _get_result_lab($result)/*{{{*/
	{
		$arr1['++']='Jernih';
		$arr1['--']='Keruh';
		$arr1['+']='Positif';
		$arr1['-']='Negatif';
		$text = $result;
		if($text=='++' || $text=='--')
		{
			return $arr1[$text];
		}
		if($text=='+' || $text=='-')
		{
			return $arr1[$text];
		}
		return $result;
	}/* }}} */
	
    function _process_sub_param($base,$lodid,$data,$result,$is_printable,&$no_res,$offset1=0,$offset2=0)/*{{{*/
    {
      //echo "TEST: awal $no_res <br>\r\n";
      if (!is_array($data)) return;
      if (!is_array($result)) $result = array();
      if (!$is_printable) $tpl =& $base->_get_tpl('row_lab_result_view.html');
      else $tpl =& $base->_get_tpl('row_lab_result_printable.html');
      $tpl->defineDynamicBlock(array('row'));
      $jml_col = $data['jml_col'];
      $rows = $data['rowtitle'];
      $txts = $data['txttitle'];
      $cols = $data['coltitle'];
      $refs = $data['reftitle'];

      $old_offset1 = $offset1;
      $old_offset2 = $offset2;
      $old_nores = $no_res;
      $loop1 = 0;
      $no_res++;



      //itung dulu jumlah total baris nya ...
      foreach ($rows as $k=>$v)
      {
        $loop1++;
        if ($offset1 > 0)
        {
          if ($loop1 < $offset1) continue;
        }

        $loop2 = 0;
        $inp = '';
        for ($j=1;$j<=($jml_col);$j++)
        {
          $loop2++;
          if ($offset2 > 0)
          {
            if ($loop2 < $offset2) continue;
            else $offset2 = 0;
          }

          if ($jml_col < 2) $ket == '';
          else $ket = $cols[$j];

          $sat = $txts[$k];
          $ref = $refs[$k];

          //quick hack
          if ($j>1 && $j==$jml_col) continue;

          if($no_res % 2 != '0'){
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }

          $no_res++;
          if ($no_res >= $this->max_prow) break;
        }
        if ($no_res >= $this->max_prow) break;
      }

      if ($no_res >= $this->max_prow) // ga cukup ...
      {
        //isi kosong ..
        for ($x = 0;$x <= ($this->max_prow - $old_nores);$x++)
        {
					$this->is_multi = 't';
//        echo("GA CUKUP $x : $no_res : $old_nores <br>\r\n");
          if($x % 2 != '0'){
              $top = ($x % 2 == '0')? 'top2' : 'top1';
              $between = ($x % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($x % 2 == '0')? 'top2' : 'top1';
              $between = ($x % 2 == '0')? 'between22' : 'between1';
          }

          $tpl->AssignDynamic('row', array(
                      'INP' => $inp,
                      'VRESULT'       => '&nbsp;',
                      'VCAT_RESULT'   =>'',
                      'VNO_PARAM'     =>'',
                      'VNAMA_PARAM'   =>'&nbsp;',
                      'VNAMA_KAT'=>'',
                      'VNORMAL'=>'',
                      'VSATUAN'=>'',
                      'VLODID'    =>'',
                      'VNO'       =>'',
                      'NO'        => '',
                      'TOP'         =>$top,
                      'BETWEEN'   =>$between,
                            ));
          $tpl->parseConcatDynamic('row');
          $this->_curline++;
        }
        $offset1 = $old_offset1;
        $offset2 = $old_offset2;
        $ret = $tpl->parsedPage();
        $ret = array('ret'=>$ret,'offset1'=>0,'offset2'=>0);
        return $ret;
      }

      //sampai sini baru parse templatenya

      $offset1 = $old_offset1;
      $offset2 = $old_offset2;
      $no_res = $old_nores;
      $loop1 = 0;
      //$no_res++;

      foreach ($rows as $k=>$v)
      {
        $loop1++;
        if ($offset1 > 0)
        {
          if ($loop1 < $offset1) continue;
        }

        $loop2 = 0;
        $inp = '';
        for ($j=1;$j<=($jml_col);$j++)
        {
          $loop2++;
          if ($offset2 > 0)
          {
            if ($loop2 < $offset2) continue;
            else $offset2 = 0;
          }

          if ($jml_col < 2) $ket == '';
          else $ket = $cols[$j];

          $sat = $txts[$k];
          $ref = $refs[$k];

          //quick hack
          if ($j>1 && $j==$jml_col) continue;

          if($no_res % 2 != '0'){
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }


          $inp = "&nbsp;{$result[$k][$j]}";
          $tpl->AssignDynamic('row', array(
                      'INP' => $inp,
                      'VRESULT'       => nl2br($result[$k]),
                      'VCAT_RESULT'   =>'',
                      'VNO_PARAM'     =>'',
                      'VNAMA_PARAM'   =>" &nbsp; &nbsp; &nbsp;&nbsp; $v : $ket",
                      'VNAMA_KAT'=>'',
                      'VNORMAL'=>$ref,
                      'VSATUAN'=>$sat,
                      'VLODID'    =>$lodid,
                      'VNO'       =>$k,
                      'NO'        => $k,
                      'TOP'         =>$top,
                      'BETWEEN'   =>$between,
                            ));
          $tpl->parseConcatDynamic('row');
          $this->_curline++;
          $no_res++;
          if ($no_res >= $this->max_prow) break;
        }
        if ($no_res >= $this->max_prow) break;
      }

      //$no_res++;
      $ret = $tpl->parsedPage();
//      echo "TEST: akhir $no_res <br>\r\n";

      if ($no_res >= $this->max_prow) //mungkin ga ya ?
      {
        $ret = array('ret'=>$ret,'offset1'=>$loop1,'offset2'=>$loop2);
      }
      return $ret;

    }/*}}}*/

	function _process_sub_param_all($base,$lpid,$lodid,$data,$result,$is_printable,&$no_res,$lpgid='',$nnormal_sub='')/*{{{*/
	{
			$action = $this->get_var('action');
			$locid = $this->get_var('locid');
			
      $tpl =& $base->_get_tpl('row_laboratory_result_view.html');
			
      $tpl->defineDynamicBlock(array('row'));
			
			$sql = "SELECT c.lpid, c.lpname, c.nreff, c.lpsatuan, c.tipe_hasil, b.lodid, b.result
							FROM laboratory_order_chem_detail b, laboratory_param c
							WHERE b.lpid_parent = ".$lpid." and b.lpid = c.lpid and b.locid = $locid
							ORDER by c.lpname";
			$rschild = $base->dbquery($sql);
			
			$no = 1;
			
			while(!$rschild->EOF)
			{
				$hasil = $rschild->fields['result'];
				
				if($rschild->fields['result'] != '' && $rschild->fields['result'] != ' ')
				{
					$nreff = explode(':',$this->_get_nilai_normal($base,$locid,$rschild->fields['lpid'],$rschild->fields['result'],$hasil));
					
					$vmin = $nreff[0];
					$vmax = $nreff[1];
					$nilai_normal = $nreff[2];
					$flag = $nreff[3];
					
					$result = $this->_get_nilai_hasil($rschild->fields['tipe_hasil'],$rschild->fields['result']);
				}
				/*
				if($hasil=='' || $nilai_normal == '')
						$img = '';			
				elseif($hasil < $vmin)
						$img = ' <img src="images/lab_down_arrow.gif" width="12" height="12" />';			
				elseif($hasil > $vmax)
						$img = ' <img src="images/lab_up_arrow.gif" width="12" height="12" />';				
				*/
						
				$tpl->AssignDynamic('row', array(
						'SUBNO'					=> '<strong>'.$vno.'.'.$no.'.</strong> ',
						'INP' 					=> $result,
						'VRESULT'				=> '',
						'VNORMAL'				=> $nilai_normal,
						'VNO_PARAM'			=> '',
						'VFLAG'					=> $flag,
						'VNAMA_PARAM'		=> $rschild->fields['lpname'],
						'VLODID'		    => $lodid,
						'VNO'						=> $k,
						'NO'						=> $k,
						'VSATUAN'				=> $rschild->fields['lpsatuan'],
						'NREFF'					=> $rschild->fields['nreff'],
					));
				$tpl->parseConcatDynamic('row');
				
				$no++;
				$rschild->moveNext();
      }

      $ret = $tpl->parsedPage();
			
      return $ret;
    }/*}}}*/

		function _process_sub_param_all_OLD($base,$lodid,$data,$result,$is_printable,&$no_res,$lpgid='',$nnormal_sub='')/*{{{*/
		{
			//echo "TEST: awal $no_res <br>\r\n";
      if (!is_array($data)) return;
      if (!is_array($result)) $result = array();	  
	  if (!is_array($nnormal_sub)) $nnormal_sub = array();
      if (!$is_printable) $tpl =& $base->_get_tpl('row_lab_result_view.html');
      else $tpl =& $base->_get_tpl('row_lab_result_printable.html');
      $tpl->defineDynamicBlock(array('row'));
      $jml_col = $data['jml_col'];
      $rows = $data['rowtitle'];
      $txts = $data['txttitle'];
      $cols = $data['coltitle'];
      $refs = $data['reftitle'];
			$no_res++;
			
      if (is_array($rows))
      foreach ($rows as $k=>$v)
      {
			  $inp = '';
			  for ($j=1;$j<=($jml_col);$j++)
			  {
			    if ($jml_col < 2) $ket == '';
			    else $ket = $cols[$j];

					$sat = $txts[$k];
					$ref = $refs[$k];

			    //quick hack
			    if ($j>1 && $j==$jml_col) continue;

					if($no_res % 2 != '0'){
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
					}else{
							$top = ($no_res % 2 == '0')? 'top2' : 'top1';
							$between = ($no_res % 2 == '0')? 'between22' : 'between1';
					}

			// BYPASS MICROBIOLOGY with the result = ''
			if($lpgid==21 && trim($result[$k][$j])=='')
			{
				continue;
			}
			// 
			#print_r($nnormal_sub[$k]);
			#print_r($result[$k]);
          #$inp = "&nbsp;{$result[$k][$j]}";	
			if($result[$k][$j]!='')	$inp = "&nbsp;{$result[$k][$j]}";
			else $inp = $base->getLang('Belum Selesai');
        	$tpl->AssignDynamic('row', array(
										  'INP' => $inp,
                      'VRESULT'       =>$result[$k],
                      'VCAT_RESULT'   =>'',
                      'VNO_PARAM'     =>'',
                      'VNAMA_PARAM'   =>" &nbsp; &nbsp; &nbsp;&nbsp; $v : $ket",
                      'VNAMA_KAT'=>'',
                      //'VNORMAL'=>$ref,
					            'VNORMAL'       =>$nnormal_sub[$k][$j],
                      'VSATUAN'=>$sat,
                      'VLODID'    =>$lodid,
                      'VNO'       =>$k,
                      'NO'        => $k,
											'TOP'					=>$top,
											'BETWEEN'		=>$between,
											'VTRC'			=> '['.$lodid.']['.$k.']',
                            ));
        	$tpl->parseConcatDynamic('row');
					$no_res++;
					///if ($no_res >= $this->max_prow) break;
  			}
				///if ($no_res >= $this->max_prow) break;
      }
			$no_res++;
      $ret = $tpl->parsedPage();
      return $ret;

		}/*}}}*/

	function sub_lab_list_order_detail($base) /*{{{*/
	{
		$maxrow = 32;
		$row = 1;
		$page = 1; // HARI RABU
		
		//$tpl = $base->_get_tpl('lab_list_order_detail.html');
		$tpl = $base->_get_tpl('lab_list_order_detail_noborder.html');
		$tpl->defineDynamicBlock('row');

		$mytpl = $base->_get_tpl('print_tpl.html');
      	$mytpl->defineDynamicBlock('page');		
		
		$locid = $this->get_var('locid');
		
		$sql = "SELECT a.locid,a.finish_note,b.lodid,b.result,b.subdata,c.ltpid,d.lpgid,e.lpid,e.data,d.lpgrname,e.lpname,e.nreff,e.lpsatuan
				FROM   lab_order_chem a, lab_order_chem_detail b, lab_test_param c, lab_paramgroup d, lab_param e
				WHERE  b.locid=a.locid AND c.ltpid=b.ltpid AND d.lpgid=c.lpgid AND e.lpid=c.lpid
					   AND a.locid=".$locid."
					   AND b.is_printable='t'
				ORDER BY d.lpgrname,c.urutan,LOWER(e.lpname)";#echo $sql;
		$rs  = $base->dbQuery($sql);
		// initial microbiologi, set false
		$microbiology = false;
		// SEMUA looping dibawah ini tidak menggunakan break atau continue : dadan
		while(!$rs->EOF)
		{
			// CETAK HEADER
			if($new_lpgid != $rs->fields['lpgid'] || $row==1)
			{	
				$new_lpgid = $rs->fields['lpgid'];
				
				/* to check is there microbiology ? */
				if($rs->fields['lpgid'] == 21) $microbiology = true;
				
				$parent['header']['VNAMA_PARAM'] = "<b>".$rs->fields['lpgrname']."</b> ";
				$parent['header']['VRESULT'] = '';
				$parent['header']['VNORMAL'] = '';
				$parent['header']['VSATUAN'] = '';
				$tpl->assignDynamic('row',array(
					'VNAMA_PARAM'	=> $parent['header']['VNAMA_PARAM'],
					'VRESULT'		=> '',
					'VNORMAL'		=> '',
					'VSATUAN'		=> '',
				));
				$tpl->parseConcatDynamic('row');
				$row++;
			}
			
			// CETAK NAMA PARAM
			$parent['data']['VNAMA_PARAM'] = $rs->fields['lpname'];
			$parent['data']['VRESULT'] = nl2br($this->_get_result_lab($rs->fields['result']));
			$parent['data']['VNORMAL'] = $rs->fields['nreff'];
			$parent['data']['VSATUAN'] = $rs->fields['lpsatuan'];
			
			$tpl->assignDynamic('row',array(
				'VNAMA_PARAM'	=> $parent['data']['VNAMA_PARAM'],
				'VRESULT'		=> $parent['data']['VRESULT'],
				'VNORMAL'		=> $parent['data']['VNORMAL'],
				'VSATUAN'		=> $parent['data']['VSATUAN'],
			));
			$tpl->parseConcatDynamic('row');
			$row++;
			
			if($row > $maxrow)
			{
				$this->_header_lab_list_detail($base,$locid,$tpl,$rs->fields['finish_note']);
				$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
				$mytpl->parseConcatDynamic('page');
				$tpl->emptyParsedPage();
				$tpl->_content['row']['INPUT']->_parsedPage = ""; 
				$tpl->_content['row']['INPUT']->_content = ""; 
				$tpl->_content['atas']['INPUT']->_parsedPage = ""; 
				$tpl->_content['atas']['INPUT']->_content = ""; 
				$row = 1;
				$page++;
			}
			
			// CETAK SUB PARAM (kalo ada itu juga)
			$data = unserialize($rs->fields['data']);
			$subdata = unserialize($rs->fields['subdata']);
			if(is_array($data))
			{
				foreach($data['rowtitle'] as $k => $v)
				{	
					if($row == 1)
						$this->print_parent_first($base,$tpl,$row,$parent['header'],$parent['data']);
					
					
					foreach($subdata[$k] as $kk => $vv)
					{
						if($vv=='') continue;
						if($data['coltitle'][$kk]) $ket = "(".$data['coltitle'][$kk].")";	
						$tpl->assignDynamic('row',array(
							'VNAMA_PARAM'	=> " &nbsp;&nbsp;&nbsp;".$v." ".$ket." :",
							'VRESULT'		=> $vv,
							'VNORMAL'		=> $data['reftitle'][$k],
							'VSATUAN'		=> $data['txttitle'][$k],
						));
						$tpl->parseConcatDynamic('row');
						$row++;
						if($row > $maxrow)
						{
							$this->_header_lab_list_detail($base,$locid,$tpl);
							$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
							$mytpl->parseConcatDynamic('page');
							$tpl->emptyParsedPage();
							$tpl->_content['row']['INPUT']->_parsedPage = ""; 
							$tpl->_content['row']['INPUT']->_content = ""; 
							$tpl->_content['atas']['INPUT']->_parsedPage = ""; 
							$tpl->_content['atas']['INPUT']->_content = ""; 
							$row = 1;
							$page++;
						}						
					}
				}
			}
			$rs->movenext();
		}
		/* exception for microbiology.
		 * kalo mengandung unsur microbiologi, maka dibagian note di kasih legend RIS
		 	KARAWACI ga ada microbiologi, jadi ga pake R.I.S
		 */
		 /*
		if($microbiology = true);
		{
			$note .= "R : Resistance";
			$note .= "<br>I : Intermediate";
			$note .= "<br>S : Sensitive";
		}				
		*/
		
		$this->_header_lab_list_detail($base,$locid,$tpl, $note);
		$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
		$mytpl->parseConcatDynamic('page');
		$this->tpl = $mytpl;

	} /*}}}*/
	
	function print_parent_first($base,$tpl,$row,$arr_header,$arr_data)/*{{{*/
	{
		// CETAK LAGI HEEADER/PARAM GROUP 
		foreach($arr_header as $k => $v)
		{
			$tpl->assignDynamic('row',$k,$v );
		}
		$tpl->parseConcatDynamic('row');
		$row++;
		
		// CETAK LAGI DATA

		foreach($arr_data as $k => $v)
		{
			$tpl->assignDynamic('row',$k,$v);
		}
		$tpl->parseConcatDynamic('row');
		$row++;
	}/*}}}*/
	
	/* this function was redirected in order to try new better function 
	 * ddn 2005-09-21 
	 */	
	function sub_laboratorium_list_order_search_detail_printable($base)/*{{{*/
    {
		/* ------------ REDIRECTING ----------- */
		return $this->sub_lab_list_order_detail($base);
		/* ------------ REDIRECTING ----------- */
		
		
		
		
      $max_row = $this->max_prow;
      $mytpl = $base->_get_tpl('print_tpl.html');
      $mytpl->defineDynamicBlock('page');

      $tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');
		$tpl->assign('NEXT_BR',"");
      $d = new DateParse;
      $locid = @intval($this->Q['locid']);
      $tpl1 =& $tpl->defineDynamicBlock('row_group');
      $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
      $tpl->defineDynamicBlock('bawah');
      $this->_header_lab_list_detail($base,$locid,$tpl);

      $sql_group = "SELECT e.lpgid,e.lpgrname FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param
                           c,lab_paramgroup e
                    WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpgid=e.lpgid AND a.locid='$locid' group by e.lpgid,e.lpgrname ";
      $rs = $base->dbQuery($sql_group);

      $sql_param = "SELECT a.lodid,a.locid,b.finish_date,b.finish_note,c.median,c.lo_critical,c.hi_critical,c.ltpid,e.lpgrname,d.lpname,a.result,d.lpsatuan ,d.data,d.nreff,a.subdata
        FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e
        WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' and c.lpgid='%d'
        ORDER BY c.urutan,LOWER(d.lpname)";

      if($rs->EOF)
      {
        $tpl->assign('row_group','');
      }

      $no_res = '1';

			$z = 0;
      while(!$rs->EOF)
      {
        $sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));
        $rs1 = $base->dbquery($sqly);
        $note = nl2br($rs1->fields['finish_note']);
        $tpl->Assign('VNOTE',$note);

        $tpl->assignDynamic('row_group',array(
              'VNAMA_GROUP' =>  $rs->fields['lpgrname'],
              'TOP'     =>$top,
              'BETWEEN'=>$between
              ));

        if($rs1->EOF)
        {
            $tpl1->assign('row_kat','');
        }

        while(!$rs1->EOF)
        {
            $rowsub = '';
            $dat = @unserialize($rs1->fields['data']);
            $res = @unserialize($rs1->fields['subdata']);
            if (is_array($dat)) // punya sub param
            {
              $jml_baris = 0;
              if (is_array($data['txttitle']))
              {
                $jml_baris = count($data['txttitle']);
              }
              $rowsub = $this->_process_sub_param($base,$rs1->fields['lodid'],$dat,$res,true,$no_res);
            }
			
            $tobe = $rowsub;
            if (is_array($tobe))
            {
              $rowsub = $tobe['ret'];
            }

//die($tobe);
            if (($no_res >= $this->max_prow) && is_array($tobe))
            {
            $tpl1->assignDynamic('row_kat',array(
              'VRESULT'     => '',
              'VNO_PARAM'   => '',
              'VFINISH'     => '',
              'VNORMAL'     => '',
              'VNAMA_PARAM' => '(lihat halaman berikutnya) ',
              'VSATUAN'     => '',
              'VNAMA_KAT'   => '',
              'VLODID'      => '',
              'VNO'         => $no_res,
              'TOP'         => $top,
              'BETWEEN'     => $between,
              'ROWSUB'      => $rowsub,
                              ));

            }
            else
            {

            $tpl1->assignDynamic('row_kat',array(
              'VRESULT'     => nl2br($this->_get_result_lab($rs1->fields['result'])),
              'VNO_PARAM'   =>$rs1->fields['ltpid'],
              'VFINISH'     =>$finish,
              'VNORMAL'     =>$rs1->fields['nreff'],
              'VNAMA_PARAM' =>$rs1->fields['lpname'],
              'VSATUAN'     =>$rs1->fields['lpsatuan'],
              'VNAMA_KAT'   =>$rs1->fields['lpgrname'],
              'VLODID'      =>$rs1->fields['lodid'],
              'VNO'         =>$no_res,
              'TOP'         =>$top,
              'BETWEEN'   =>$between,
              'ROWSUB'    =>$rowsub,
                              ));

            }
            $tpl1->parseConcatDynamic('row_kat');
//echo $no_res."<br>";
            //======TODO: try to make function on this ...
            //if (($no_res >= $this->max_prow) && is_array($tobe))
            if (($no_res >= $this->max_prow))			
            {
//				echo "<br>";
              $this->_curline = 0;
          $tpl->parseConcatDynamic('row_group');
          $tpl2->emptyparsedpage();
          $tpl->assignDynamic('bawah',array('TES'=>''));
          $tpl->parseConcatDynamic('bawah');
          $tpl->assign('PINHAL','<p class="pbreak">&nbsp;</p>');
          //$tpl->parseConcatDynamic('row_group');
          //$tpl2->emptyparsedpage();
          $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
          $mytpl->parseConcatDynamic('page');

					$tpl = '';
          $tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');
		  $tpl->assign('NEXT_BR',"<br>");
          $this->_header_lab_list_detail($base,$locid,$tpl);

          $tpl1 =& $tpl->defineDynamicBlock('row_group');
          $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
          $tpl->defineDynamicBlock('bawah');

          $no_res='1';

          $tpl->Assign('VNOTE',$note);
          $tpl->assignDynamic('row_group',array(
            'VNAMA_GROUP' =>  $rs->fields['lpgrname'],
            'TOP'     =>$top,
            'BETWEEN'=>$between
            ));

//====loop 2
              $rowsub = $this->_process_sub_param($base,$rs1->fields['lodid'],$dat,$res,true,$no_res,$tobe['offset1'],$tobe['offset2']);

              $tobe = $rowsub;
              if (is_array($tobe))
              {
                $rowsub = $tobe['ret'];
              }
              if (is_array($tobe))
              {
                $rowsub = $tobe['ret'];
              }
              $tpl1->assignDynamic('row_kat',array(
                'VRESULT'     => nl2br($rs1->fields['result']),
                'VNO_PARAM'   =>$rs1->fields['ltpid'],
                'VFINISH'     =>$finish,
                //'VNORMAL'     =>$rs1->fields['lo_critical']." - ".$rs1->fields['hi_critical'],
                //'VNORMAL'     =>$rs1->fields['median'],
                'VNORMAL'     =>$rs1->fields['nreff'],
                'VNAMA_PARAM' =>$rs1->fields['lpname'],
                'VSATUAN'     =>$rs1->fields['lpsatuan'] ,
                'VNAMA_KAT'   =>$rs1->fields['lpgrname'],
                'VLODID'      =>$rs1->fields['lodid'],
                'VNO'         =>$no_res,
                'TOP'         =>$top,
                'BETWEEN'   =>$between,
                'ROWSUB'    =>$rowsub,
                              ));
              $tpl1->parseConcatDynamic('row_kat');



            }


            $rs1->moveNext();
           $no_res++;
          }//end while row_kat
				//$no_res++;
				$z++;

          $tpl->parseConcatDynamic('row_group');
        $tpl2->emptyparsedpage();
        $rs->moveNext();

        if (($no_res>=$max_row) && (!$rs->EOF))//pindah hal
        {
//		echo "<br>loop2<br>";
          //$tpl->assignDynamic('bawah',array('X'=>''));
          $tpl->assignDynamic('bawah',array('TES'=>''));
          $tpl->parseConcatDynamic('bawah');
          $tpl->assign('PINHAL','<p class="pbreak"></p>');
          //$tpl->parseConcatDynamic('row_group');
          //$tpl2->emptyparsedpage();
          $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
          $mytpl->parseConcatDynamic('page');

          $tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');
		  $tpl->assign('NEXT_BR',"<br>");
          $this->_header_lab_list_detail($base,$locid,$tpl);

          $tpl1 =& $tpl->defineDynamicBlock('row_group');
          $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
          $tpl->defineDynamicBlock('bawah');

          $no_res='1';
        }//end pindah hal

        $no_res++;
      } //end while row_group - (end while $rs)

      if ($no_res < $max_row)
      {
        $sisa = $max_row - $no_res ;//+ $z;
//        $sisa=$sisa - 2;

				if ($this->is_multi == 't')
				{
					$sisa = $sisa + 3;
				}
//		echo $sisa." ";echo $no_res;				
        for($n=0;$n<=$sisa;$n++)
        {
          $tpl->assignDynamic('bawah',array('TES'=>""));
          $tpl->parseConcatDynamic('bawah');
        }//end for
      }
			else
			{
          $tpl->assign('bawah',"");
			}
      $tpl->assign('PINHAL','');
      $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
      $mytpl->parseConcatDynamic('page');
      $this->tpl = $mytpl;

    }/*}}}*/
		

		function _pindah_halaman($base,&$tpl,&$mytpl,&$tpl2)/*{{{*/
		{
					//$tpl->assignDynamic('bawah',array('X'=>''));
					$tpl->parseConcatDynamic('bawah');	
					$tpl->assign('PINHAL','<p class="pbreak"><p>');
					//$tpl->parseConcatDynamic('row_group');
					//$tpl2->emptyparsedpage();
					$mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
					$mytpl->parseConcatDynamic('page');
					
					$tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');
					
					$this->_header_lab_list_detail($base,$locid,$tpl);
					$tpl1 =& $tpl->defineDynamicBlock('row_group');
					$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
					$tpl->defineDynamicBlock('bawah');
					
					$no_res='1';
		}/*}}}*/


  /*--------------Laboratorium detail Inap------*/
  function sub_lab_detail_inap($base)/*{{{*/
  {
    if ($this->get_var('from_migration')=='y')
    {
      return;
      //return $this->sub_lab_detail_migration($base);
    }
    $tpl = $base->_get_tpl('lab_inap.html');
    $tpl->defineDynamicBlock('row1');
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');

    $ref_array = explode("/",$HTTP_REFERER);
    $site = $ref_array[2];
    //header ("Location: http://".$site."/");

  //sql info
    $sql = "SELECT a.regpid,a.pid,b.name_real,b.name_marga,
    (SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
    (SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
    (SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter FROM regpatient a,person b WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid ";
    $rs = $base->dbquery($sql);
    //assign info
    $tpl->assign(array(
          'TITLE' =>  $base->getLang('Laboratorium'),
          'NO_REG'  =>  $base->getLang('No. Registrasi'),
          'NO_RM' =>  $base->getLang('No. Rekam Medis'),
          'NAME_PATIENT'  =>  $base->getLang('Nama Pasien'),
          'DOKTER'  =>  $base->getLang('Dokter Pemeriksa'),
          'KODE_LAB'  =>  $base->getLang('No Order'),
          'ORDER_DATE'  =>  $base->getLang('Tanggal Order'),
          'HASIL' =>  $base->getLang('Hasil Lab'),
          'VNO_RM'  =>  $this->get_medical_record_id($rs->fields['pid']),
          'NOREG' =>  $this->get_admit_id($rs->fields['regpid']),
          'NAME_REAL' =>  $rs->fields['name_real'],
          'NAME_FAMILY' =>  $rs->fields['name_marga'],
          'NAME_DOKTER' =>  $rs->fields['gelar'].".".$rs->fields['nama_dokter'].".".$rs->fields['gelar2'],
          'VREGPID' =>  $rs->fields['regpid'],
          'TUTUP' =>  $base->getLang('Tutup'),
          'VPID'  =>  $rs->fields['pid']
          ));

    //sql utk. assign row
    $sql = "SELECT did FROM department WHERE dept_code='lab'";
    $rs = $base->dbquery($sql);
    $curr_dept = $rs->fields['did'];

    $sql = "SELECT * FROM lab_order_chem WHERE (regpid='$regpid') and is_valid='t'";
	//$base->db->debug=true;
    $rs1 = $base->dbquery($sql);
	$base->db->debug=false;
    if ($rs1->EOF)
    {
      $tpl->assign(array(
                'row1'  =>  '',
                'KET' =>  'Data Masih a Kosong'
                ));
    }
    else
    {
      $tpl->assign('KET','');
      $d = new DateParse;
    }
    while (!$rs1->EOF)
    {
      if ($rs1->fields['finish_date'])
      {
        $fungsi='';
        $note='<a href="?mod=list_lab_detailinap&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.
            '</a>';
    }
    else
    {
      $note='';
      // Original Soundtrek version
      //$fungsi='<a href="?mod=lab_inap_edit&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.SID.'"><img src="images/icon/waiting.gif" width="16" height="16" align="absmiddle" border=0 alt="Assign Tes Laboratorium!"></a>';
      // Edited Version (by Rio)
      $fungsi=$base->getLang('Belum ada hasil laboratorium');
    }
      $tpl->assignDynamic('row1',array(
                      'VLAB_ID' =>  $this->get_admit_id($rs1->fields['locid']),
                      'VORDER_DATE' =>  $d->dbtstamp2string($rs1->fields['order_date']),
                      'VNOTE' =>  $note,
                      'VFUNGSI' =>  $fungsi
                      ));
      $tpl->parseConcatDynamic('row1');
      $rs1->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

	function get_page_break($base,&$no_res,$d) /*{{{*/
	{
		
		if($no_res > $this->max_prow)
		{
			$head_tpl = $base->_get_tpl('lab_header_print.html');
			$tgl_order = $base->dbGetOne("SELECT DATE(order_date) FROM lab_order_chem WHERE locid='".$this->get_var('locid')."'");
			$head_tpl->assign(array(
				'Tanggal_Pemeriksaan'	=> $base->getLang('Tanggal Pemeriksaan'),
				'TGL_PERIKSA'					=> $d->dbtstamp2string($tgl_order),
			));
			$cetak_header = '
											<tr class="borderdown">
												<td colspan="4" class="borderdown"></td>
											</tr>
											<tr style=" page-break-before:always">
												'.$head_tpl->parsedPage().'
											</tr>
											<tr align="center" class="borderdown" style=" border:1px solid #000;">
												<td width="25%" class="nbtom"><div class="tabhead">{PEMERIKSAAN}</div></td>
												<td width="34%" class="nbtom"><div class="tabhead">{HASIL}</div></td>
												<td width="11%" class="nbtom"><div class="tabhead">{SATUAN}</div></td>
												<td width="30%" class="nbtom"><div class="tabhead">{NILAI_RUJUKAN}</div></td>
											</tr>
											';
			$no_res = 0;
			$this->max_prow = 39;
		}
		else
		{
			$cetak_header = '';
		}
		
		return $cetak_header;
	} /*}}}*/
	
}
?>
