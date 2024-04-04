<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class list_order extends laboratory
{
		
	function sub_laboratorium_list_order($base,$locid="")/*{{{*/
	{			
			$tpl = $base->_get_tpl('laboratory_list_order.html');
			$pid = preg_replace("/\D/","",$this->get_var('nm_rm'));			
			$locid =@intval($this->get_var('locid'));
			$name_real =strtolower($this->get_var('name_real'));
			$var_temp=$this->get_var('var_temp');
			$stgl_order = $this->get_var('stanggal_order',date('d-m-Y'));
			$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
			
			if($var_temp!=0)
			{
				$locid2='';		
				$name_real2='';
				$pid2='';
			}
			else
			{
				$locid2=$this->get_var('locid');
				$name_real2=$this->get_var('name_real');
				$pid2=$this->get_var('pid');
			}
		
		
			
			$d = new DateParse;
			
			if($locid=='' || $this->get_var('is_finished')!='t')
				$tpl->assign("JAVA","");
			else
			{
					$tpl->assign("JAVA","<script language=\"javascript\">if (confirm('".$base->getLang('Print Hasil Pemeriksaan')." ?')) popFullScreen('print2.php?mod=laboratorium_list_order_search_detail&locid={$locid}&".MYSID."');</script>");
			}
			
			
			
			$tpl ->defineDynamicBlock('row');
			$tpl->assign(array(
				//'ONLOAD'			=> ($locid!="")?"if(window.confirm('Print hasil test laboratorium ?')){test(".$locid.");}":"",
				'TITLE_LIST_ORDER' =>$base->getLang('List Order Test Laboratorium'),
				'NO'				=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.RM'),
				'NAMA'			=>$base->getLang('Nama'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NO_ORDER'	=>$base->getLang('No.Order'),
				'DISCHARGED'=>$base->getLang('Discharged'),
				'TGL_ORDER' =>$base->getLang('Tgl.Order'),
				'RUJUKAN' =>$base->getLang('Rujukan'),
				'EDIT'			=>$base->getLang('Result'),
				'TYPE_KUN' =>$base->getLang('Tipe Kunjungan'),
				'Tambah/Lihat_Hasil_Lab'=>$base->getLang('Tambah\lihat Hasil Lab'),
				
				'IMG1'	=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Tambah\lihat Hasil Lab')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG2'	=> "<img src=\"images/icon/not_confirmed.gif\" alt=\"Not Confirm\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG3'	=> "<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG4'	=> "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Laporan Laboratorium')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG5'	=> "<img src=\"images/icon/discharge.gif\" alt=\"".$base->getLang('Pasien Keluar')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG6'	=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"".$base->getLang('Hapus')." lab order\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'ALT1'	=>$base->getLang('Tambah\lihat Hasil Lab'),
				'ALT2'	=>"Not Confirm",
				'ALT3'	=>"Confirmed",
				'ALT4'	=>$base->getLang('Laporan Laboratorium'),
				'ALT5'	=>$base->getLang('Pasien Keluar'),
				'ALT6'	=>$base->getLang('Hapus lab order'),
				'CARI_RM'		=>$base->getLang('No.Rekam Medis'),
				'CARI_LOCID'	=>$base->getLang('No.Order'),
				'CARI_NAMA'		=>$base->getLang('Nama Pasien'),
				'FIND'			=>$base->getLang('Cari'),
				'VCARI_RM'		=>$pid2,//this->get_var('nm_rm'),
				'VCARI_LOCID'	=>$locid2,//this->get_var('locid'),
				'VCARI_NAMA'	=>$name_real2,//this->get_var('name_real'),
				'SCARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
				'ECARI_TANGGAL'		=> $base->getLang('s/d'),
				'VSCARI_TANGGAL'		=> $stgl_order,
				'VECARI_TANGGAL'		=> $etgl_order,
				'SID'				=> MYSID
				));
/*
			$sql	= "SELECT a.locid,a.doctor_id,a.regpid,a.order_date,a.status,b.pid,c.referrer_dr,a.finish_date,c.is_inpatient,c.referrer_internal_dr,c.referrer_name  
				 FROM laboratory_order_chem a,person b,regpatient c 
				 WHERE a.regpid=c.regpid AND b.pid=c.pid AND 
				 ((c.is_inpatient='f' AND c.is_discharged = 'f') OR 
					(c.is_inpatient='t' AND c.is_discharged='f' AND a.is_finished='f')) AND 
				 c.is_perjanjian='f' order by a.locid";
*/

			//$base ->db->debug= true;
			$sql = "SELECT 	a.locid,a.doctor_id,a.regpid,a.order_date,a.status,b.pid,c.referrer_dr,a.finish_date,
							date_part('hour',a.order_date)||':'||date_part('minute',a.order_date) as waktu,
							a.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
						  , c.ifirm_id,
						   (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
							from hotel_bed aa, hotel_room bb
							where aa.hbid = c.current_bed_nr
							and aa.hrid = bb.hrid
						   ) as nama_ruangan,
						   (select cc.class_name
							from hotel_bed aa, hotel_room bb, hotel_class cc
							where aa.hbid = c.current_bed_nr
							and aa.hrid = bb.hrid
							and bb.hcid = cc.hcid
						   ) as nama_kelas,
						   d.name_real as user_order             
					FROM 	laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,person b,regpatient c
					WHERE 	a.regpid=c.regpid 
					AND 	b.pid=c.pid 
					AND (
							(
								c.current_dept_nr=(SELECT d.did FROM department d WHERE d.dept_code='lab') 
								/*AND c.is_discharged = 'f'*/
								AND a.is_finished = 'f'
							) 
							OR 
							(
								c.is_inpatient='t'
								AND c.is_discharged='f' 
								AND 
								a.is_finished='f'
							) 
							OR 
							(	
								c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code='lab') 
								AND c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code= 'RI') 
								AND a.is_finished = 'f'
							)
						) 
					AND c.is_perjanjian='f' 
					";
			if ($pid != '')$sql .= " AND c.pid = '{$pid}'";
			if ($locid2 != '')$sql .= " AND a.locid = '{$locid}'";
			if ($name_real != '')$sql .= " AND (LOWER(b.name_real) LIKE '%%{$name_real}%%')";
			if (($stgl_order != '') and ($etgl_order != '')) $sql.= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
			$sortby = $this->get_var('sortby');
			$sql .= ($sortby=='date' || $sortby=='')?" ORDER BY a.order_date desc":'';
			$sql .= ($sortby=='nama')?" ORDER BY b.name_real":'';
			$sql .= ($sortby=='norm')?" ORDER BY b.pid":'';
			
			//echo $sql;
			$link = "?mod=".$this->get_var('mod')."&sortby=";
			
			$tpl->assign(array(
				'ACT_BYNAMA'	=> $link."nama&".MYSID,
				'ACT_BYTGL'		=> $link."date&".MYSID,
				'ACT_BYNORM'	=> $link."norm&".MYSID,
			));
			//echo '<pre>'.$sql.'<pre>';
			//$base->db->debug=true;
			$rs		= $base->DbQuery($sql);
			//$base->db->debug=false;
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
			
			    // add---------------
			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			}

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
			

			
			/*$p = new TeraNavbar($base);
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
			}
      else
      {
				$tpl->assign('PREVNEXT','');
			}*/


			$kosong = "<tr><td bgcolor=\"#F5F5F5\"align=\"center\" colspan=\"9\"><font color=\"red\">".$base->getLang('Tidak ada data')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			
			$row = $this->get_var('row');
			if($row != '')
			{
				$no = ($row * ($base->kcfg['maxnum'])) + 1;
			}
			else
			{
				$no= 1;
			}
			//$no= '1';
			// start dynamic 'row'
            //print_r($sql);
			while(!$rs->EOF)
			{	
			     $vkelas = $rs->fields['nama_kelas'];
                 $vruang = $rs->fields['nama_ruangan'];
			 
             
				$ref_dr = $rs->fields['referrer_dr'];
				if($ref_dr=='Dokter BMC'){

					$pid=@intval($rs->fields['referrer_internal_dr']);
					
					$sql_dr = "SELECT b.name_real,b.name_marga,
								(SELECT e.short_id FROM emp e WHERE e.pid=$pid) AS gelar,
								(SELECT e.ir_code FROM emp e WHERE e.pid=$pid) AS gelar2
								FROM person b WHERE b.pid=$pid";
					$rs_dr = $base->dbquery($sql_dr);
					$rujukan=$rs_dr->fields['gelar']." ".$rs_dr->fields['name_real']." ".$rs_dr->fields['name_marga']." ".$rs_dr->fields['gelar2'];
				
				}
				elseif($ref_dr=='Dari Luar')
				{
					$rujukan=$rs->fields['referrer_name'];
				}
				else
				{
					$rujukan='Keinginan Sendiri';
				}
				//$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
				$img = ($rs->fields['finish_date'] != '')? "<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">" : "";

				if($rs->fields['is_inpatient'] == 't')
        		{
					$warna_inap = "#EFEEFD" ;
					$type_kun="Rawat Inap";
					if ($rs->fields['is_finished'] == 't')
					{
						$img = "";
					}
					else
					{
						$img = "<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">";
					}
				}
				else
				{
					//untuk melihat tipe kunjungan pasien
					$dept_nr=$rs->fields['current_dept_nr'];
					$tipe=$base->dbgetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
					
					if($tipe=="ugd")
					{
						$warna_inap="#F6F6F6";
						$type_kun="I.G.D";
					}
					elseif($tipe=="lab")
					{
						$warna_inap="#F7F7F7";
						$type_kun="Rawat Jalan Lab";
					}
					elseif($tipe=="mcu")
					{
						$warna_inap="#F9F9F9";
						$type_kun="Medical Check Up";
					}
					else
					{
						$warna_inap ="#F5F5F5";
						$type_kun="Poliklinik";
					}
					// ---------------------					
					$img = ($rs->fields['is_finished'] != 't')? $linkimg."<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\"></a>" : "";
				}

				$detail_icon = ($rs->fields['is_finished'] != 't')? "<img src=\"images/icon/data_medis.gif\" alt=\"Laporan Laboratorium\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">" : "&nbsp;";
				
        $cito = '';
        if ($rs->fields['status']!='' && $rs->fields['status']!='NULL')
        {
          $cito = "&nbsp;<font color=\"red\"><strong>[CITO]</strong></font>";
          $warna_inap ="cito";
        }
		  
		  $linkimg = "<a href=\"?mod=patient_discharge&act_ref=lab&regpid={VREGPID}&special_id={VLOCID}&{SID}\" onClick=\"NewWindow(this.href,'kamar','500','200','yes');return false;\">";
		  $linkdetail_icon = "<a href=\"\" onClick=\"popFullScreen(this.href='?mod=laboratorium_list_order_search_detail&locid={VLOCID}&{SID}','lab_list_order_detail');return false;\">";
		 
      if(($rs->fields['is_valid']=='f' || $rs->fields['is_valid']=='') && $rs->fields['finish_date']=='')
			{
				$confirm= "&nbsp;&nbsp;&nbsp;<img src=\"images/icon/not_confirmed.gif\" alt=\"not Confirm\" border=\"0\" align=\"absmiddle\">&nbsp;&nbsp;&nbsp;";
				$confirm .= '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
			}
			else
			{
				if($rs->fields['finish_date']=='' || 1==1) // biar kesini semua
				{
					//not confirm
					$confirm =  "&nbsp;&nbsp;&nbsp;<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" border=\"0\" align=\"absmiddle\">&nbsp;&nbsp;&nbsp;";
					$confirm .= '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
				}
				else
				{
					// confirmed
					$confirm = "&nbsp;&nbsp;&nbsp;".$linkdetail_icon.$detail_icon."</a>&nbsp;&nbsp;&nbsp;".$linkimg.$img."</a>";
				}
			}
		  		$tpl->assign('KOSONG','');
				$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));
				$vno_rm = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>'.$base->getLang('OTC').'</em>';
				$tpl->assignDynamic('row',array(
                'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
				'VNO' => $no,
				//'IMG'=>$img,
				'CONF'	     => $confirm,
				'BARIS'	     => $this->get_var('row'),
				'VPID'       => $rs->fields['pid'],
				'VREGPID'    => $rs->fields['regpid'],
				'VNO_RM'     => $vno_rm,
				'VNO_REGISTRASI' =>$this->get_admit_id($rs->fields['regpid']),
				'VNAMA'      => $vnama,
				'VTGL_ORDER' => $d->dbtstamp2string($rs->fields['order_date'])." ".$rs->fields['waktu'],
				'VNO_ORDER'  => $this->get_admit_key($rs->fields['locid']) . $cito,
				'VLOCID'     => $rs->fields['locid'],
				'VRUJUKAN'   => $rujukan,
				//'VDETAIL'    =>$detail_icon,
				'VTYPE_KUN'  => $type_kun,
                'VKELAS'     => $vkelas,
                'VRUANG'     => $vruang,
				'WARNA_INAP' => $warna_inap,
				'VORDER' 	 => $rs->fields['user_order'],
				'cito'		 =>	$warna_inap
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}

			$tpl->assign(array(
				'Permintaan_Cito'=>$base->getlang('Permintaan Cito'),
				'Penjamin'=>$base->getlang('Penjamin'),
				'Fungsi'=>$base->getlang('Fungsi'),
				
				));
			
			$this->tpl = $tpl;
		}/*}}}*/
  		
		function sub_laboratorium_list_order_delete($base)/*{{{*/
		{
		
			$locid = $this->get_var('locid'); // RABU SORE
			//$regpid = @intval($this->get_var('regpid'));
        	//$pid = @intval($this->get_var('pid'));
			
			$regpid = $this->get_var('regpid');
        	$pid = $this->get_var('pid');
			$temp_soap_out=$this->get_var('temp_soap_out',0);
			$c_vr=$this->get_var('c_vr',0);
			//$base->db->debug = true;
			
			
		
			
			// HERE is start checking is this guy has a valid admin password or not
			$pass = md5($this->get_var('pass'));
			$sql = "SELECT login_pass FROM web_users WHERE is_admin='t' OR login_id=".$_SESSION['userdata']->login_id."";
			$rs  = $base->dbQuery($sql);
			$passed = false;
			while(!$rs->EOF)
			{
				$admin_pass = $rs->fields['login_pass'];
				if($pass == $admin_pass)
				{
					$passed = true;
					break;
				}
				$rs->movenext();
			}
			if($passed === false)
			{
				return $this->auth_delete_lab_order($base, 'Please enter authorized password');
			}
			
			
			// CHECK apakah bill sudah disimpan/dibuat atau belum
			//$base->db->debug = true;
			
			$sql = "SELECT DISTINCT a.bpid
					FROM   bill_patient_row a, laboratory_order_chem b
					WHERE  a.regpid=b.regpid
						   AND b.locid=".$locid."
						   AND a.bphid=4
						   AND a.bill_id IN(SELECT x.lodid FROM laboratory_order_chem_detail x WHERE x.locid=".$locid.")
					";
			$the_bpid = $base->dbGetOne($sql);
			if($the_bpid != '') // jika bill sudah dibuat
			{
				return $this->delete_lab_order_chem_detail($base, $the_bpid);
			}
			
			/*
			if($this->get_var('pid')!='')
			{
				$create_id = $base->dbGetOne("SELECT create_id FROM lab_order_chem WHERE locid=".$locid);
				if($_SESSION['userdata']->pid != $create_id)
				{
					if($_SESSION['userdata']->is_admin == 'f')
					{
						echo "<script language='javascript'>window.alert('Maaf, Anda tidak mempunyai otoritas untuk menghapus order lab ini');</script>";
						die("<script language='javascript'>document.location='?mod=lab_detail_inap&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."';</script>");							
					}
				}
			}
			*/
			
			$sql = "delete from laboratory_order_chem_detail where locid=".$locid;
			$ok  = $base->dbQuery($sql);
			if($ok)
			{
				$sql = "delete from laboratory_order_chem where locid=".$locid;
				$ok  = $base->dbQuery($sql);
        		$sql_notes ="DELETE FROM note_patient WHERE locid=".$locid;
        		$ok_notes = $base->dbQuery($sql_notes);
			}
			else
			{
				echo "<script language='javascript'>window.alert('Delete Failed...!');</script>";
			}
		
			if($this->get_var('regpid')!='' || $this->get_var('pid')!='')
			{
			
				if($temp_soap_out!=0)
				{
						die('<script language="javascript">
					window.location.replace(\'?mod=laboratory_detail_inap_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
				
				}
				else
				{
					die("<script language='javascript'>document.location='?mod=laboratory_detail_inap&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."';</script>");	
				}		
			
			
				/*
			
				if($c_vr!=0)
				{
					
				
				die('<script language="javascript">
					window.opener.location.replace(\'?mod=lab_detail_inap_finish_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
				
				}
				else
				{
					
					die("<script language='javascript'>document.location='?mod=lab_detail_inap&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."';</script>");	
				}
				
				
				*/
			}
			
			
			die('<script language="javascript">
					window.opener.location.replace(\'?mod=laboratory_list_order&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
				
			
			
		}/*}}}*/
		
		function delete_lab_order_chem_detail($base)/*{{{*/
		{
			#$base->db->debug = true;
			$locid = $this->get_var('locid');
			
			// jumlah order yang ada di bill_patient_row
			$sql_jum_bpr = "SELECT   count(a.bill_id) as jum_bpr
						FROM     bill_patient_row a, laboratory_order_chem b
						WHERE    a.regpid = b.regpid
								 AND bphid = 4
								 AND b.locid = ".$locid;
			$jum_bpr = $base->dbGetOne($sql_jum_bpr);
			
			// jumlah order yang ada di laboratory_order_chem_detail
			$sql_ord_det = "SELECT	count(lodid)
							FROM 	laboratory_order_chem_detail 
							WHERE	locid = ".$locid;
			$jum_ord = $base->dbGetOne($sql_ord_det);
							
			// order yang ada di bill_patient_row
			$sql_bpr = "SELECT   a.bill_id
						FROM     bill_patient_row a, laboratory_order_chem b
						WHERE    a.regpid = b.regpid
								 AND bphid = 4
								 AND b.locid = ".$locid;
								 
			// sql untuk menghapus order_detail yang ada di lab_order_chem_detail
			$sqlu[0] = "DELETE
					FROM     laboratory_order_chem_detail
					WHERE    lodid NOT IN
					(
						".$sql_bpr."
					)
					 AND locid = ".$locid;
					 
			if($jum_bpr > 0)
			{
				$unable_delete = true;
				$message = "".$base->getLang('Pemeriksaan berikut ini tidak bisa dihapus karena data tersebut sudah ditagihkan ke pasien')."";
			}
			else
			{
				$sqlu[1] = "DELETE FROM laboratory_order_chem WHERE locid = ".$locid;
				$unable_delete = false;
			}
					 
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
					break;
			}
			
			if(!$ok)
				$base->db->rollBackTrans();
			else
				$base->db->commitTrans();
			
			$base->kcfg['soft_error'] = true;
			
			if($unable_delete == false)
			{
				die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
			}
			else
			{
				$tpl = $base->_get_tpl('list_undelete_lab_order_chem.html');
				$tpl->defineDynamicBlock('row');
				
				$sql = "SELECT 	f.lpgrname,e.lpname,c.result
						FROM 	laboratory_order_chem_detail c,lab_test_param d,lab_param e,lab_paramgroup f 
						WHERE 	c.locid = ".$locid." 
								AND c.ltpid=d.ltpid 
								AND d.lpid=e.lpid 	
								AND d.lpgid = f.lpgid
								--AND c.result<>''
						ORDER BY f.lpgid
						";
				$rs  = $base->dbQuery($sql);
				while(!$rs->EOF)
				{
					$tpl->assignDynamic('row',array(
						'VGROUP'	=> $rs->fields['lpgrname'],
						'VORDER'	=> $rs->fields['lpname'],
					));
					$tpl->parseConcatDynamic('row');
					$rs->movenext();
				}
				$tpl->assign(array(
					'MSG'	=> $message,
				));
				$this->tpl = $tpl;
			}
		}/*}}}*/
		
		function auth_delete_lab_order($base, $alertmsg='&nbsp;')/*{{{*/
		{
			$tpl = $base->_get_tpl('auth_delete_lab_order.html');  //OTENTIKASI
			
		
			// PUSING YEUH...!
			$locid = $this->get_var('locid');
			$regpid = $this->get_var('regpid');
        	$pid = $this->get_var('pid');
			$temp_soap_out=$this->get_var('temp_soap_out',0);
			
			$c_vr=$this->get_var('c_vr',0);
			
			//print 'C_VR : ' . $c_vr . '<br>';
			
			
			if($c_vr==0)
				$tpl->assign('TUTUP',"window.close();return false;");
			else
			{
				$tpl->assign('TUTUP',"window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
							
				//$tpl->assign('TUTUP',"window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
			
			}
			
				
			$tpl->assign(array(
				'LOCID'		=> $locid,
				'regpid'	=> $regpid,
				'pid'		=> $pid,
				'c_vr'		=> $c_vr,
				'ALERTMSG'	=> $alertmsg,
				'temp_soap_out'=>$temp_soap_out,
				'TITLE'		=> 'PASSWORD',
				'PASSWD'	=> 'Password',
			));
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_laboratorium_act_confirm($base) /*{{{*/
		{
			//print_r($this->P);
			//$base->db->debug = true;
			$row = $this->get_var('row');
			$locid = $this->get_var('locid');
			$harga = $this->get_var('harga');
			$is_cito = $this->get_var('is_cito');
			$lprov = $this->get_var('lprov');
			$nolab = $this->get_var('nolab');
			
			$sql = 'SELECT regpid FROM laboratory_order_chem WHERE locid = ' . $locid;
			$regpid = $base->dbGetOne($sql);
			
			// cek pasien masih bisa di tambahin bill atau tidak
			$cek_orderable = $this->is_orderable($base,$regpid);			
			
			if($cek_orderable== false)
			{
				die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");
			}
			
			$sqlu = array();
			#print_r($is_cito);
			// BILA HARGA tindakan diubah
			if(!empty($harga))
			foreach($harga as $k => $v)
			{
				$data_det['lab_prov'] = $lprov[$k];
				$data_det['harga_rujukan'] = ($lprov[$k]=='') ? 0 : round($v, 0);
				$data_det['is_cito'] = ($is_cito[$k]=='t')?'t':'f';
				$sql = "select lab_prov,harga_rujukan,is_cito from laboratory_order_chem_detail where lodid='".$k."'";
				$rs  = $base->dbQuery($sql);
				$sqlu[]= $base->db->getUpdateSql($rs,$data_det);
			}			
						
			// UPDATE lab_order_chem
			$data['doctor_id'] 	= $this->get_var('doctor_id');
			$data['tester_id'] 	= ($this->get_var('tester_id')=='') ? 'null' : $this->get_var('tester_id');
			$data['is_valid'] 	= 't';
			//$data['status']		= @in_array('t',$is_cito)?'on':'null';
			$data['valid_by']	= $_SESSION['userdata']->pid;
			$data['nolab']	= $nolab;
			$data['valid_date']	= date('Y-m-d H:i:s',time());
				
      		$sql = "SELECT is_valid,doctor_id,tester_id,valid_by,valid_date,nolab FROM laboratory_order_chem WHERE locid='$locid'";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getUpdateSql($rs,$data);
			#$rs = $base->dbQuery($sqlu_chem);
        
			if ($regpid) 
			{
				/**
				 * Firman Wandayandi <firman@php.net>, 2005/01/27 15:37:53
				 *
				 * Close the note when confirmed.
				 */
				$sqlu[] = 'UPDATE note_patient ' .
					   'SET is_closed = \'t\' ' .
					   'WHERE  regpid = ' . $regpid . ' AND ' .
							  'locid = ' . $locid;
				#$base->dbQuery($sql);
			}
						
			$base->kfgc['soft_error'] = true;
			$base->db->beginTrans();

			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)break;
			}

			if($base->db->debug)
			{
				$base->db->rollbackTrans();	
				die('test');
			}
			
			if(!$ok)
			{
				$base->db->rollBackTrans();
			}
			else
			{
				$base->db->CommitTrans();
			}
			$base->kfgc['soft_error'] = false;
			//die();
			$tpl = $base->_get_tpl('one_var.html');
			$one = "<script language='javascript'>						
						window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');
				</script>";
			$tpl->assign('ONE', $one);
			$this->tpl = $tpl;
			return;
			
			die("<script language='javascript'>window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");

		} /*}}}*/
		
		function _get_combo_lab_test($base,$rs)/*{{{*/
		{
			if($rs->EOF)
			{
				return '<select name="cmblpid" id="cmblpid" style="width:160" class="textbox"><option>[no data]</option></select>';
			}
			$i = 0;
			while(!$rs->EOF)
			{
				$new_group = $rs->fields['lpgrname'];
				if($i < 1)
				{
					$group = $new_group;
					$option = '<option value="'.$rs->fields['lpid'].'">'.$rs->fields['lpname'].'</option>';
					$rs->movenext();
					$i++;
					continue;
				}
				if($new_group != $group) // ganti group
				{
					$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>';
					$option = '';
					$group = $new_group;
				}
				$option .= '<option value="'.$rs->fields['lpid'].'">'.$rs->fields['lpname'].'</option>';
				$rs->movenext();
				$i++;
			}
			$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>';
			$combo_lab = '<select name="cmblpid" id="cmblpid" style="" class="textbox">'.$opt_group.'</select>';
			return $combo_lab;
		}/*}}}*/
		
		function sub_laboratorium_list_order_edit($base)/*{{{*/
		{					
			#$base->db->debug = true;	
			
			$d = new DateParse;
			$locid = @intval($this->Q['locid']);
			$add_change = $this->get_var('add_change');
			
			// menyesuaikan perubahan sesuai dengan mastering
			if($add_change=='yes')
			{
				//$base->db->debug = true;
				
				$base->db->beginTrans();
				$lpid_parent = $this->get_var('lpid_parent');
				// cek beda
				$cekmaster = $base->dbquery("SELECT lpid FROM laboratory_param_detail WHERE lpid_parent = ".$lpid_parent);
				$cekanak = array();
				while(!$cekmaster->EOF)
				{
					$cekanak[] = $cekmaster->fields['lpid'];
					$cekmaster->moveNext();
				}
				
				$sqlcekanak = @implode(',',$cekanak);
				$sqladdcekanaknya = "";
				if($sqlcekanak!='')  $sqladdcekanaknya = " AND lpid NOT IN (".$sqlcekanak.")";
				//hapus yang beda
				$ok = $base->dbquery("DELETE FROM laboratory_order_chem_detail 
									  WHERE locid = ".$locid." AND lpid_parent = ".$lpid_parent." $sqladdcekanaknya ");
				
				if($ok)
				{
					$rsins = $base->dbquery("SELECT * FROM laboratory_order_chem_detail WHERE 1=2");
				
					$rsbaru = $base->dbquery("SELECT lpid 
											  FROM laboratory_param_detail 
											  WHERE lpid_parent = ".$lpid_parent." 
											  		AND lpid NOT IN (SELECT lpid 
																	 FROM laboratory_order_chem_detail 
									  								 WHERE locid = ".$locid." AND 
																	 		lpid_parent = ".$lpid_parent.")");
					$rec = array();
					while(!$rsbaru->EOF)
					{
						$rec['locid'] = $locid;
						$rec['lpid'] = $rsbaru->fields['lpid'];
						$rec['lpid_parent'] = $lpid_parent;
						$rec['modify_id'] = $_SESSION['userdata']->pid;
						$rec['create_id'] = $_SESSION['userdata']->pid;
						$rec['harga_rujukan'] = 0;
						$rec['is_cito'] = 'f';
						$rec['is_bill'] = 'f';
						
						$sqlins = $base->db->getInsertSql($rsins, $rec);
						
						$ok = $base->dbquery($sqlins);
						
						if(!$ok) break;
						
						$rsbaru->moveNext();
					}
				}
				
				/*-----------------DEBUG-----------------*/
				if($base->db->debug)
				{
					$base->db->rollBackTrans();
					die('DEBUG');
				}
				/*-----------------DEBUG-----------------*/
				
				if($ok)
				{
					$base->db->CommitTrans();	
				}
				else
				{
					$base->db->rollBackTrans();
				}
			}
			//END menyesuaikan perubahan sesuai dengan mastering ----------------------------------------------------
			
			if($this->get_var('cmd') == 'detail'){
			$tpl = $base->_get_tpl('laboratory_list_order_act_detail.html');
			}else{
			$tpl = $base->_get_tpl('laboratory_list_order_edit.html');
			}
			
			$conffaktur = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='lab_dgn_no_faktur'");
			if($conffaktur=='f') $hidennofaktur = 'none'; else $hidennofaktur = '';
			$tpl->assign(array(
            'MTORBR'  => $hidennofaktur,
			));
			
			$tpl1 =& $tpl->defineDynamicBlock('row');
			$tpl2 =& $tpl1->defineDynamicBlock('row1');
			
			$rs = $base->dbQuery("select is_valid from laboratory_order_chem");
			$is_valid =	$base->dbGetOne("SELECT is_valid FROM laboratory_order_chem WHERE locid='$locid'");
			$is_laborder = $is_valid;
            
			$finish = $base->dbGetOne("SELECT finish_date FROM laboratory_order_chem WHERE locid='$locid'");
			$baris = ($this->get_var('row')=='')? 0:$this->get_var('row');			
			//$button_conf = "<input type=\"button\" value=\"Confirmation\" class=\"buttons\" onClick=\"conf(this.form,$baris,$locid);\">";
			//$button_conf = "<input type=\"button\" value=\"Confirmation\" class=\"buttons\" onClick=\" this.form.action = '?row=".$baris."&mod=laboratory_act_confirm&locid=".$locid."'; if(window.confirm('Confirm ?')) { this.form.submit1.disabled = false;	this.form.submit(); } \">";
            $button_conf = "<input type=\"button\" id='confirmation' nama='confirmation' value=\"Confirmation\" class=\"buttons\" >";
			
			$bill_status_lab = $this->check_bill_status_lab($base,$locid);
			$tpl->assign(array(
                'METODE'  => $base->getLang('Metode'),
				
                'VBARIS'  => $baris, 
                'confirm' => $base->getLang('Konfirmasi ?'),
                'valid_nj'  => $base->getLang('\ntidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
                'CDEL'    => $base->getLang('Yakin akan di hapus ?'),
                
				'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('List Order Tes Laboratorium Detil'),
				'NO_PID'			=>$base->getLang('No.RM'),
				'Harap_memilih_status_pemeriksaan'=>$base->getLang('Harap memilih status pemeriksaan'),
				'NO_REGPID'		=>$base->getLang('No.Registrasi'),
				'NO_LOCID'		=>$base->getLang('No.Order'),
				'FINISH_NOTE' =>$base->getLang('Catatan'),
				'TGL_REGISTRASI' =>$base->getLang('Tgl.Order Lab.'),
				'NAMA'				=>$base->getLang('Nama Pasien'),
				'UMUR'				=>$base->getLang('Umur'),
				'SEX'				=>$base->getLang('Jenis Kelamin'),
				'RUJUKAN'			=>$base->getLang('Dokter Perujuk'),
				'PEMERIKSA'		=>$base->getLang('Dokter Pemeriksa'),
				'RUANGAN'		=>$base->getLang('Ruangan'),
				'SATUAN'		=>$base->getLang('Satuan'),
				'DIAG_KLINIK'		=>$base->getLang('Diagnosa Klinik'),
				'Petunjuk_pengisian_hasil_tes_laboratorium'=>$base->getLang('Petunjuk pengisian hasil tes Lab'),
				
				'VCONF'		    => (($is_valid=='f' || $is_valid=='') && $finish=='') ? $button_conf : "<font color=\"#FF0000\">Confirmed</font>",
								
				//'VDISPLAY'	  => (($is_valid=='f' || $is_valid=='') && $finish=='') ? '' : 'none',
				'VDISPLAY'	  => (($is_valid=='f' || $is_valid=='') && $finish=='') ? '' : '',
				'DIS_SUBMIT'	=> (($is_valid=='f' || $is_valid=='') && $finish=='') ? 'disabled' : '',				
				'NO'			=>$base->getLang('No.'),
				//'NAMA_KAT'		=>$base->getLang('Katagori'),
				'NAMA_PARAM'	=>$base->getLang('Parameter'),
				'RESULT'		=>$base->getLang('Result'),
				'Nilai Normal'		=>$base->getLang('Nilai Normal'),
				'CAT_RESULT'	=>$base->getLang('Catatan'),
				'CANCEL'		=>$base->getLang('Batal'),
				'SUBMIT'		=>$base->getLang('Submit'),
				'PRINT'		    =>$base->getLang('Lihat Detail'),
				'CLOSE'			=>$base->getLang('Tutup'),
				'Positif'		=>$base->getLang('positif'),
				'Negatif'		=>$base->getLang('negatif'),
				'Selesai'		=>$base->getLang('Save'),
				'Jernih'		=>$base->getLang('jernih'),
				'Keruh'			=>$base->getLang('keruh'),
				'Nilai_Normal'	=>$base->getLang('ref'),
				'Tagihan'		=>$base->getLang('tagihan'),
				'Tagihan_Pasien'=>$base->getLang('tagihan pasien'),
				'Belum_Selesai'	=>$base->getLang('Belum Diperiksa'),
				'Tambah'		=>$base->getLang('tambah'),
				'Tambah_Paramerer_Baru'=>$base->getLang('Tambah parameter baru'),
				'Ya'			=>$base->getLang('ya'),
				'Tidak'			=>$base->getLang('tidak'),
				'CITO'          =>$base->getLang('Cito'),
				'STATUS'        =>$base->getLang('Status Pemeriksaan'),
				'Rujukan'	    =>$base->getlang('Rujukan / Bahan / Alat'),
				'NAMA_KAT'		=>$base->getlang('Nama Kategori'),
				'VSTATUS'	    => (($is_valid=='f' || $is_valid=='')) ? 'none' : '',
				'TAM'					=>$base->getLang('Tambah Parameter Pemeriksaan'),
				'Item Pemeriksaan Laboratorium'=>$base->getLang('Item Pemeriksaan Laboratorium'),
				'item pemeriksaan'=>$base->getLang('item pemeriksaan'),
				'Hapus item pemeriksaan'=>$base->getLang('Hapus item pemeriksaan'),
				'BILL_STATUS'	=> $base->getLang('Status Tagihan'),
				'Fungsi'	=> $base->getLang('Fungsi'),
				'VBILL_STATUS'	=> ucwords($base->getLang($bill_status_lab)),
				'SID'			    =>MYSID,
			));

			// ddn @ 2005-02-17 ; sqlp buat combo lab_test
			$sqlp = "	SELECT 	d.lpgrname,b.lpname,b.lpid 
						FROM 	laboratory_param b,lab_paramgroup d 
						WHERE 	--b.lpid NOT IN (SELECT c.lpid FROM laboratory_order_chem_detail c WHERE c.locid='".$locid."') AND 
								d.lpgid=b.lpgid
								AND b.is_test = 't'
						ORDER BY d.lpgid,b.urutan";
			$rsp  = $base->dbQuery($sqlp);			
			//
			
			$tamv = $this->_get_combo_lab_test($base,$rsp);
			
/*			$sql_header = "	SELECT 	b.diag_klinik,d.pid,b.doctor_id,b.tester_id,c.nama_bebas,c.referrer_dr,c.referrer_name,b.regpid
									,a.locid,b.finish_date,b.order_date,b.finish_note,b.status,AGE(d.date_birth) AS age
									,c.is_inpatient,c.current_bed_nr,c.ifirm_id,c.firm_member,c.bagian,c.subgroup,c.nopeg,c.nama_pegawai,c.hub_pegawai
									,(SELECT e.ifirm_name FROM insurance_firm e WHERE e.ifirm_id=c.ifirm_id) as ifirm_name 
									,c.is_inpatient
									,c.current_bed_nr
									, (CASE WHEN c.fgid IS NULL THEN 1 ELSE c.fgid END) as fgid
									,(CASE 	WHEN d.pid=0 THEN (CASE WHEN c.sex_bebas='f' THEN 'Female' ELSE 'Male' END) 
											ELSE (CASE WHEN d.sex='f' THEN 'Female' ELSE 'Male' END) END) AS sex
									,b.specimen_date
									,b.specimen_id
							FROM lab_order_chem_detail a,lab_order_chem b,regpatient c,person d
							WHERE a.locid=b.locid AND b.regpid=c.regpid AND c.pid=d.pid AND a.locid='$locid'";*/
							
			$sql_header = "	SELECT 	b.diag_klinik,d.pid,b.doctor_id,b.tester_id,c.nama_bebas,c.referrer_dr,c.referrer_name,b.regpid
											,a.locid, a.lodid,b.finish_date,b.order_date,b.finish_note,b.status,
											(CASE WHEN d.pid=0 THEN  AGE(c.lahir_bebas) ELSE  AGE(d.date_birth) END) AS age
											,c.is_inpatient,c.current_bed_nr,c.ifirm_id,c.firm_member,c.bagian,
											c.subgroup,c.nopeg,c.nama_pegawai,c.hub_pegawai
											,(SELECT e.ifirm_name FROM insurance_firm e WHERE e.ifirm_id=c.ifirm_id) as ifirm_name 
											,c.is_inpatient
											,c.current_bed_nr
											, (CASE WHEN c.fgid IS NULL THEN 1 ELSE c.fgid END) as fgid
											,(CASE 	WHEN d.pid=0 THEN (CASE WHEN c.sex_bebas='f' THEN 'Female' ELSE 'Male' END) 
													ELSE (CASE WHEN d.sex='f' THEN 'Female' ELSE 'Male' END) END) AS sex
											,to_char(b.specimen_date,'DD-MM-YYYY') as specimen_date
											,b.specimen_id
											,(CASE 	WHEN d.pid=0 THEN  c.sex_bebas ELSE  d.sex  END) AS sexid
											,(CASE WHEN d.pid=0 THEN  now() - date(c.lahir_bebas) ELSE now() - date(d.date_birth) END)  as valdays
											,x.is_confirmed, b.hcid
							FROM laboratory_order_chem b
								 LEFT JOIN (laboratory_order_chem_detail a
										   LEFT JOIN bill_patient_row x ON x.bill_id =a.lodid AND x.bphid = 4 AND a.is_bill = true ) 
								 ON a.locid = b.locid
								 ,regpatient c,person d
							WHERE b.regpid = c.regpid AND
								  c.pid = d.pid AND
								  b.locid = '$locid'";
			$rs = $base->dbquery($sql_header);
						
			//echo '<pre>'.$sql_header.'</pre>';
						#die('fgid : '.$rs->fields['fgid']);
			$regpid = $rs->fields['regpid'];
			$vnolab = $rs->fields['nolab'];
			$ref_dr = $rs->fields['referrer_name'];
			$sexid = $rs->fields['sexid'];
			$days = split(' ',$rs->fields['valdays']);
			$valdays = $days[0];
			if($days[1] = ' ')
			{
				$valdays = 0;
			}
			else
			{
				$valdays = $days[0];
			}
								            
            //declare array lpid yg tdk dijamin ERIK===========================
            $ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
					
            if(!empty($ifirm_id)){
                $sql_nj = "SELECT service_id from insurance_exception a where ifirm_id = $ifirm_id and a.bphid =4";
                $res_nj = $base->dbquery($sql_nj);
                while(!$res_nj->EOF)
        	    {
                    $lpid_nj = $res_nj->fields['service_id'];
                    $ar_lpid_nj[$lpid_nj] = $lpid_nj;
                    $res_nj->moveNext();  
                }
            } // (^_^)V
            
            
            
			// ============================ BEGIN RUANGAN =============================== //
			
			if($rs->fields['is_inpatient']=='t')
            {
				//print 'inap';
				$current_bed_nr=$rs->fields['current_bed_nr'];
				$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
							FROM hotel_bed A 
							INNER JOIN hotel_room B ON A.hrid=B.hrid
							INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$current_bed_nr'";
						
				$rg=$base->dbquery($sg);
						
				$ruang=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			
      		}
			else	
				$ruang='-';
			
			// ============================= END RUANGAN =============================== //
			
			
			
			// DOKTER perujuk agar bisa diedit
			/*
			$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr;
			*/
			if($rs->fields['doctor_id']=='')
			{
				$rujukan = '<input type"text" name="ref_dr" value="'.$ref_dr.'" size="30">';
			}
			else
			{
				$sql = "SELECT nama,pid
						FROM   list_dokter
						WHERE  is_dead='f' AND is_discharged='f'";
				$rs_prjk = $base->dbQuery($sql);
				$rujukan = $rs_prjk->getMenu2('doctor_id',$rs->fields['doctor_id'],false,false,$size=0, ' class="textbox"');
			}
			// -------------------------------
			
			$penjamin = $rs->fields['ifirm_id'];
			$is_inpatient = $rs->fields['is_inpatient'];
			
			if($is_inpatient=='t')
			{
				if($rs->fields['hcid'] == '')
				{
					$currhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['current_bed_nr']);
					$hcid = $base->dbGetOne("SELECT get_effective_hcid(".$currhcid.",".$regpid.")");
					//echo $currhcid.$hcid;
				}
				else
					$hcid = $rs->fields['hcid'];
			}
			else
			{
				$hcid = 0;
			}

		  if ($rs->fields['status'] == 'on')
		  {
					// cito dipindahin ke detail order
				#$is_cito = true;
			#$cito1='checked';$cito2='';
					$citox = ($base->dbGetOne('SELECT data FROM configs_rs WHERE confname=\'is_cito\'')=='')?0:$base->dbGetOne('SELECT data FROM configs_rs WHERE confname=\'is_cito\'');
					#$x_cito = 1 + $citox;		
		  }
		  else
		  {
					// cito dipindahin ke detail order
				#$is_cito = false;
			#$cito1='';$cito2='checked';
					#$x_cito = 1;
		  }

			if(($is_valid=='f' || $is_valid=='') && $finish=='' || 'pass'=='pass')
			{
				$tester_id = $rs->fields['tester_id'];
				
				$sql = "select b.nama,b.pid	
							FROM doctor_dept a,list_dokter b	
							WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
							ORDER BY nama";
				$rscombo = $base->dbQuery($sql);
				$tester_doc = $rscombo->getMenu2('tester_id',$tester_id,true,false,$size=0, ' id="tester_id" class="textbox"');
			}
			else
			{
        		$sql="select name_real from person where pid='".$rs->fields['tester_id']."'";
				$tester_doc = ($rs->fields['tester_id']!='')?$base->dbGetOne($sql):'';
			}
			
			$nama_p = "";
			$vnama_p = "";
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));
			$age = $rs->fields['age'];
			$sex = $rs->fields['sex'];
			$is_perusahaan = false;
			if($rs->fields['ifirm_id']!="")
			{
				$is_perusahaan = true;
				$nama_p 	  = "Penjamin";
				$perusahaan	= "Perusahaan";
				$pegawai	= "Nama Pegawai";
				$nopeg		= "no.Pegawai/Polis";
				$bagian		= "Bagian";
				$group		= "Group";
				$hk			  = "Hubungan Kerja";
				
				$vnama_p 	  = ": ".$rs->fields['ifirm_name'];
				$vperusahaan = ($rs->fields['firm_member']!='')?": ".$base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id='".$rs->fields['firm_member']."'"):":";
				$vpegawai 	= ": ".$rs->fields['nama_pegawai'];
				$vnopeg 	  = ": ".$rs->fields['nopeg'];
				$vbagian 	  = ": ".$rs->fields['bagian'];
				$vgroup 	  = ": ".$rs->fields['subgroup'];
				$vhk 		    = ": ".$rs->fields['hub_pegawai'];				
			}
      
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>OTC</em>';
			
			
			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid order by b.name_real");
			$user = $rd->getMenu2('iduser', $this->get_var('iduser',$rs->fields['specimen_id']), true, false, 1, 'class="textbox"');
			
			if($rs->fields['specimen_id'] = '')
			{
				$datespeciment = '';
	 		}
			else
			{				 
				$datespeciment = $rs->fields['specimen_date'];
			}
			
			$tpl->assign(array(
					//'DISABLE_CITO'	=> (($is_valid=='f' || $is_valid=='') && $finish=='')?"":"disabled",
					'VNO_PID'			    =>  $vno_pid,
					'VNOLAB'			    =>  $vnolab,
					'VREGPID'			    =>  $regpid,
					'VNO_REGPID'	    =>  $this->get_admit_id($regpid),
					'VNO_LOCID'		    =>  $locid,//$this->get_admit_id($locid),
					'VLOCID'			    =>  $locid,
					'VNAMA'				    =>  $vnama,
					'VAGE'				    =>  $age,
					'VSEX'				    =>  $sex,
					'VFINISH_NOTE'    =>  $rs->fields['finish_note'],
					'VRUJUKAN'		    =>  $rujukan,
					'VRUANG'					=> $ruang,
					'VPEMERIKSA'	    =>  $tester_doc,
					'VDIAG_KLINIK'	  =>  nl2br(str_replace(" ","&nbsp;",$rs->fields['diag_klinik'])),
					'VTGL_REGISTRASI' =>  $d->dbtstamp2string($rs->fields['order_date']), //. $DOC_LIST,
					//'TAMV'				=>$rsp->getMenu2('ltpid','',true,false,0, 'style="width:160" class="textbox"'),
					'TAMV'				=> $tamv,
			        'NAMA_P'		  => $nama_p,
			        'PERUSAHAAN'	=> $perusahaan,
			        'PEGAWAI'		  => $pegawai, 
			        'NOPEG'		    => $nopeg,
			        'BAGIAN'		  => $bagian,
			        'GROUP'		    => $group,
			        'HK'			    => $hk,

			        'VNAMA_P'		  => $vnama_p,
			        'VPERUSAHAAN'	=> $vperusahaan,
			        'VPEGAWAI'	  => $vpegawai, 
			        'VNOPEG'		  => $vnopeg,
			        'VBAGIAN'	  	=> $vbagian,
			        'VGROUP'		  => $vgroup,
			        'VHK'			    => $vhk,			  
	
					'VCITO1'      =>$cito1,
					'VCITO2'      =>$cito2,
					'Preview'		=> 		$base->getLang('Preview'),	
					'VUSERSPECIMENT' 	=> $user,
					'cdatespeciment'	=> $datespeciment,	
										
			));
			
			$button = '&nbsp;&nbsp;&nbsp;<img border="0" align="absmiddle" width="16px" title="Print Hasil Lab" src="images/print.gif" style="cursor:pointer"
				   onclick="popFullScreen2(\'?mod=laboratory_list_order_search_detail&locid='.$locid.'&'.MYSID.'\',\'lab_list_order_detail\',\'600\',\'700\',\'yes\');return false;"> Print Hasil';
			
			($rs->fields['finish_date'] != '')? $tpl->assign('DETAIL_BUTTON',$button): $tpl->assign('DETAIL_BUTTON','');
			$finis_date = $rs->fields['finish_date'];
			//$sql_jamin = ($is_perusahaan)?",(SELECT 't' FROM insurance_exception f WHERE f.ifirm_id=".$rs->fields['ifirm_id']." AND f.bphid=4 AND f.service_id=a.lpid) as tak_dijamin ":"";
			if($is_inpatient=='t')
			{
				$sql_per_class = ",(SELECT tarif FROM laboratory_tarif WHERE lpid=a.lpid AND hcid=".$hcid.") as tarif_per_class
									,(SELECT tarif_p FROM laboratory_tarif WHERE lpid=a.lpid AND hcid=".$hcid.") as tarif_per_class_p";
			}
				#echo 'fgid : ' . $rs->fields['fgid'];
			if($hcid=='') {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif where hcid=0 and lpid=c.lpid and fgid='.$rs->fields['fgid'].') as test_price, ';
			} else {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif where hcid='.$hcid.' and lpid=c.lpid and fgid='.$rs->fields['fgid'].') as test_price, ';
			}
			
			// new
			$sql_param = "	SELECT	e.lpgid,e.no_urut,c.urutan, a.lodid,a.locid,a.harga_rujukan,c.lpid,c.nreff, 
									c.is_rujukan,".$sql_tarif_baru."e.lpgrname,
									c.lpname,a.lab_prov,a.result,a.result_note,
									c.data,a.subdata,a.is_printable,c.lpsatuan,
									c.group_kode_brg, 
									c.lpid	--".$sql_jamin."		
									,a.nnormal,a.nnormal_sub
									,a.is_cito, c.is_header, c.tipe_hasil
									,x.is_confirmed, MAX(x.amount+x.potongan+x.discount) as harga_bill
									,a.metode
							FROM laboratory_order_chem_detail a
									LEFT JOIN bill_patient_row x
										ON (x.bill_id=a.lodid AND x.bphid=4 AND x.regpid = ".$regpid.")
								,laboratory_order_chem b,laboratory_param c,lab_paramgroup e 
							WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' AND a.is_bill = true
							GROUP BY e.lpgid,e.no_urut,c.urutan,a.lodid,a.locid,a.harga_rujukan,c.lpid,c.nreff, 
									c.is_rujukan, test_price, e.lpgrname,
									c.lpname,a.lab_prov,a.result,a.result_note,
									c.data,a.subdata,a.is_printable,c.lpsatuan,
									c.group_kode_brg, 
									c.lpid	
									--".(($is_perusahaan) ? ", tak_dijamin" : "")."
									,a.nnormal,a.nnormal_sub
									,a.is_cito, c.is_header, c.tipe_hasil
									,x.is_confirmed
									,a.metode
							ORDER BY e.lpgid, e.no_urut, c.urutan";	
			//echo '<pre>'.$sql_param.'</pre>';
			//$base->db->debug= true;		
			$rs = $base->dbquery($sql_param);

			///sql_header definisi'y rs sql param rs jg.. ngacoo.
			//$base->db->debug= false;
			if($rs->EOF)
			{
				$tpl->assign('row','');
			}
			$no_res = '0';
			$tpl->assign(array(
				'NAME' => $base->getLang('Nama'),
				'QTY'  => $base->getLang('Jumlah'),
				'UNIT' => $base->getLang('Satuan'),
				'LPID' => $rs->fields['lpid'],
			));
			
			while(!$rs->EOF)
			{							
				$rowsub = '';
				$dat = @unserialize($rs->fields['data']);
				$res = @unserialize($rs->fields['subdata']);
				$nnormal_sub = @unserialize($rs->fields['nnormal_sub']);
				
		  		if(($is_valid=='f' || $is_valid=='') && $finish=='') // kalo belum confirm
				{
					if ($rs->fields['is_header']=='t')
					{					
						$sg="SELECT provider_name,lprov FROM lab_provider";
						$rg=$base->dbquery($sg);
						
						$provider=$rg->getmenu2('lprov['.$rs->fields['lodid'].']',$rs->fields['lab_prov'],true,false,0,'style="width:100px;" class="textbox"');
						
						$rowsub = $this->_process_sub_param($base,$locid,$rs->fields['lodid'],$rs->fields['lpid'],$no_res+1);
									
						$provider_2='';	
					}
					else
					{
						$sg="SELECT provider_name,lprov FROM lab_provider";
						$rg=$base->dbquery($sg);
						
						$provider=$rg->getmenu2('lprov['.$rs->fields['lodid'].']',$rs->fields['lab_prov'],true,false,0,'style="width:100px;" class="textbox"');
	
						$sg = "SELECT 'Sederhana' AS name, 1 AS id UNION SELECT 'Sedang' AS name, 2 AS id UNION
									 SELECT 'Canggih' AS name, 3 AS id";
				
						$rg=$base->dbquery($sg);
						$provider_2=$rg->getmenu2('lprov_2',$this->get_var('lprov'),true,false,0,'style="width:100px;" class="textbox"');				
					}						
					
					$provider = 'Rujukan : '.$provider;
				}
				else // kondisi kalo sudah confirm
				{	
					if($rs->fields['lab_prov']!='')
					{
						$provider= $base->dbgetone('Select provider_name FROM lab_provider WHERE lprov = '.$rs->fields['lab_prov']);
						$provider = 'Rujukan ke: '.$provider.', ';
					}
					
					$check_jml_anak = $base->dbgetone("select count(lpid) from laboratory_param_detail where lpid_parent = ".$rs->fields['lpid']);
					if ($rs->fields['is_header']=='t' && $check_jml_anak > 0)
						$rowsub = $this->_process_sub_param($base,$locid,$rs->fields['lodid'],$rs->fields['lpid'],$no_res+1);
				}			
			
				// PENENTUAN cito
				if($rs->fields['is_cito']=='t')
					$x_cito = 1 + $citox;
				else
					$x_cito = 1;
					
		  		if(($is_valid=='f' || $is_valid=='') && $finish=='')// kondisi belum confirm
				{
					$test_price = $rs->fields['test_price']*$x_cito; 
					
					if($test_price==0)
					{
						$sql_std = "SELECT (CASE WHEN tarif > 0 THEN
												tarif
										   ELSE
										   		coalesce(cost_dr,0) + coalesce(cost_other,0) + coalesce(cost_jp,0) + coalesce(sales_rs,0)
										   END) as tarif
									FROM laboratory_tarif 
									WHERE lpid = ".$rs->fields['lpid']." AND hcid = ".(($hcid=='') ? 0 : $hcid)." AND fgid = 1";
						$tarif_std = $base->dbgetone($sql_std);
						$test_price = $tarif_std;
					}
					
					if($rs->fields['is_rujukan']=='t')
						$vhrg_ruj = "Rp. <input type=\"text\" name=\"harga[".$rs->fields['lodid']."]\" size=\"7\" value=\"".round($test_price,0)."\" class=\"textbox\"><br>";
					else
						$vhrg_ruj = 'Harga : Rp. '.$this->format_money($base,$test_price);
						
					if($tarif_std != '')
						$vhrg_ruj .= ' [STD]';
					
					$vtotal += $test_price;
					$vtotal_cito += $test_price;
				}
				else // condisi udah confirm
				{	
					if($rs->fields['lab_prov']!='')
					{
						$test_price = $rs->fields['harga_rujukan']*$x_cito;			
						$vhrg_ruj = 'Harga : Rp. '.$this->format_money($base,$test_price)."<br>";
					}
					else
					{					
						if($rs->fields['test_price']=='' || $rs->fields['test_price'] == 0)
							$test_price = $rs->fields['harga_bill'];	
						else
							$test_price = $rs->fields['test_price']*$x_cito;	
							
						$vhrg_ruj = 'Harga : Rp. '.$this->format_money($base,$test_price)."<br>"; 
					}
					$vtotal += $test_price;
					$vtotal_cito += $test_price;					
				}
				
				
				 	$icon = '';
					if($is_perusahaan && $rs->fields['tak_dijamin']!='')
					{
						$icon = '<a title="'.$base->getlang('Biaya test ini tidak dijamin Perusahaan/Asuransi').'"><img src="images/icon/rp.gif" border="0" align="absmiddle"></a>';
						$tagihan_pasien += $rs->fields['harga_rujukan']*$x_cito;
					}
					
					//buat nilai referensi 
					//$base -> db-> debug = true;
					$nref = $base->dbGetOne("SELECT ref FROM lab_param_nreff WHERE (var1 <= ".$valdays ." and var2 > ".$valdays .")  and lpid=".$rs->fields['lpid']." and (jkel = '".$sexid."' or jkel is null or jkel =' ')");
					//$base-> db-> debug = false;
					
					//if($rs->fields['result'] != '' && $rs->fields['result'] != ' ')
					//{
						$nreff = explode('::',$this->_get_nilai_normal($base,$rs->fields['locid'],$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['result']));
						
						$vmin = $nreff[0];
						$vmax = $nreff[1];
						$nilai_normal = $nreff[2];
						$flag = $nreff[3];					
					//}
					
        			#echo 'action : ' . $this->get_var('action');
					/*
					if($this->get_var('action')=='edit')
					{
						if($rs->fields['nnormal'] == '' || strtolower($rs->fields['nnormal']) == 'null')
							if ($nref =='')
								$nnormal = $rs->fields['nreff'];
							else
								$nnormal = $nref ;
						else
							if ($nnormal = $rs->fields['nnormal'] != '')
								$nnormal = $rs->fields['nnormal'];
							else
								$nnormal = $nref ;
					}
					else
					{
						if ($nref =='')
							$nnormal = $rs->fields['nreff'];
						else
							$nnormal = $nref ;
					}*/
					
					if($rs->fields['is_header']=='t')
					{
						$result = '';
						$formula = '';
					}
					else
					{
						if($rs->fields['tipe_hasil']==1)
						{
							$formula = '';
							$result = '<input name="result'.$rs->fields['lodid'].'" value="'.$rs->fields['result'].'" maxlength="5" size="5" />'	;	
						}
						elseif($rs->fields['tipe_hasil']==2)
						{
							$result = '<div style="styles:clear">
									   <textarea  name="result'.$rs->fields['lodid'].'" rows="15" cols="80" style="width: 100%">'.$rs->fields['result'].'</textarea>
									   </div>';
							$formula = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rs->fields['lpid'].'&locid='.$rs->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');">';	
						}
						elseif($rs->fields['tipe_hasil']==3)
						{
							
							$result = '<label>
											<input type="radio" name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="1" '.(($rs->fields['result']==1) ? 'checked="checked"' : '' ).' />'.$base->getLang('Negatif').'
										 </label>
										 <label>
											<input type="radio" name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="2" '.(($rs->fields['result']==2) ? 'checked="checked"' : '' ).' />
											'.$base->getLang('Positif').'
										</label>';													
							$formula = '';	
						}
						elseif($rs->fields['tipe_hasil']==4)
						{
							$result = '<label>
													<input type="radio" name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="3" '.(($rs->fields['result']==3) ? 'checked="checked"' : '' ).' />'.$base->getLang('Reactive').'
												</label>
												<label>
													<input type="radio" name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="4" '.(($rs->fields['result']==4) ? 'checked="checked"' : '' ).' />'.$base->getLang('Non Reactive').'
												</label>';													
							$formula = '';	
						}
						/*$formula = '<input type="button" name="Button" value="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+this.form.tester_id.value+\'&locid='.$rs->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');"> <br />  ';*/
					}
                    
                    if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                        $confm_stat = "bill";
                    }                    
                    else
                    {
                        if ($is_laborder=="t")
                        {
                            $is_confirm = "yes";
                            $confm_stat = "laborder";
                        }
                        else
                        {                                                    
                            $is_confirm = "no";
                        }
                    }
						
                    //cek no jamin=============
                    $rslpid = $rs->fields['lpid'];
                    $hasil_nj = 0;
        		    if(!empty($ar_lpid_nj[$rslpid])){
                        $hasil_nj = 1;		          	              
        		    } // (^_^)V    
					
					if($finis_date == ''){
						$metodenya = $base->dbgetone("select metode from laboratory_param where lpid = ".$rs->fields['lpid']);
					}else{
						$metodenya = $rs->fields['metode'];
					}
					$metode = '<input name="metode'.$rs->fields['lodid'].'" type="text" id="metode" value="'.$metodenya.'" />';
					$check_jml_anak = $base->dbgetone("select count(lpid) from laboratory_param_detail where lpid_parent = ".$rs->fields['lpid']);
					
					$tpl->assignDynamic('row',array(
                        'VNJ_LAB' => $hasil_nj,
                        'ISCONFM' => $is_confirm,
                        'LOCATION' => "?mod=laboratory_act_edit_para&act=del&locid=".$this->get_var("locid")."&lpid=".$rs->fields['lpid']."&lodid=".$rs->fields['lodid']."&".MYSID,
                        'ROWID' => $rs->fields['lodid'],
                        'CONFMSTAT' => $confm_stat,
                        
						'VBGC'			=>  ($rs->fields['is_rujukan']=='t') ? '#F5F5F5' : '#E9E9E9',
						'LPID'		=>  $rs->fields['lpid'],
						'VLODID'		=>  $rs->fields['lodid'],
						'gmenu'			=>  ($rs->fields['is_rujukan']=='t') ? $provider : '',	
						'gmenu_2'		=>  $provider_2,
						'VUNIT'			=>  $rs->fields['lpsatuan'],
						//'VNORMAL' =>		nl2br($rs->fields['nreff']),
						'VNORMAL' 		=>	$nilai_normal,
						//'obat'		=>  $hasil_test,
						'VRESULT'		=>  $result,
						'FORMULA'		=> $formula,
						'VCAT_RESULT'		=>  $rs->fields['result_note'],
						'VNO_PARAM'		=>  $rs->fields['ltpid'],
						'VNAMA_PARAM'		=>  $rs->fields['lpname'],
						'VNAMA_KAT'		=>  $rs->fields['lpgrname'].$icon,
						'VNO'			=>  $no_res+1,
						'NO'			=>  $no_res,
				        'ROWSUB'		=>  $rowsub,
						'VHRG_RUJ'		=>  $vhrg_ruj,
						'VPRINT_CHECKED'=>  ($rs->fields['is_printable']=='t')?'checked':'',
						'vchecked_cito'	=>  ($rs->fields['is_cito']=='t')?'checked':'',
						'disabled_is_cito'	=> ($bill_status_lab=='lunas' || $is_valid == 't')?'disabled':'',
						'VMETODE'		=>  $metode,
					 ));
					 
						//$tpl2->emptyparsedpage();		
        		$tpl->parseConcatDynamic('row');	
						$no_res++;
						
				$rs->moveNext();
			}


	/*
      $sql2 = "SELECT
              a.kode_brg,a.kode_satuan,a.nama_brg,
              SUM(banyak) AS banyak,
              SUM(banyak_exp) AS banyak_exp
            FROM v_stok_gudang_kecil a
            WHERE kode_gk=19
            GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
            ORDER BY a.nama_brg
            ";
        $rs2 = $base->dbQuery($sql2);

        if($rs2->EOF)
          $tpl->assign('row1',$base->getLang('Tidak Ada Stok'));
        else
        while(!$rs2->EOF)
        {
            $sqj = "select sum(log_jumlah)
                from log_lab_rad
                where locid=".$locid." 
                    and kode_brg='".$rs2->fields['kode_brg']."'";
            $log_jumlah = $base->dbGetOne($sqj);

            $tpl->assignDynamic('row1', array(
              'item'        => $rs2->fields['nama_brg'],
              'jumlah'      => ($log_jumlah=='')?1:$log_jumlah,
              'bg'          => ($bg++%2==1)?'#F5F5F5':'#FFFFFF',
              'k_brg'       => $rs2->fields['kode_brg'],
            ));

            $tpl->parseConcatDynamic('row1');
            $rs2->moveNext();
        }
		*/
			$tpl->assign(array(
									'MAX_ROW'     =>  $no_res,
									'NM_ROW'      =>  $no_res,
									'VTOTAL'	    =>  $this->format_money($base,$vtotal),
									'VTOTAL_CITO'	=>  $this->format_money($base,$vtotal_cito),
									'VTAGPAS'	    =>  $this->format_money($base,$tagihan_pasien),
									'DISP_CITO'	  =>  ($is_cito && (($is_valid=='f' || $is_valid=='') && $finish==''))?"":"none",
									'DISP_TAGPAS'	=>  ($is_perusahaan)?"":"none",
									'STYLE'		    =>  ($is_perusahaan)?"kotak":"",
                  'Item'        =>  $base->getLang('Item'),
                  'Jumlah'      =>  $base->getLang('Jumlah'),
									'Jam_Periksa'	=> $base->getLang('Jam Periksa'),
									));
			//====== add by akim=========
			$rs=$base->dbquery("SELECT blood_no,urine_no,stool_no,bodyfluid_no,
									(case when specimen_time is null then
											to_char(now(),'HH24:MI')
									else
											specimen_time
									end) as specimen_time
								FROM laboratory_order_chem WHERE locid='$locid'");
			$specimen_time=explode(":",$rs->fields['specimen_time']);
			$tpl->assign(array(
					'VBLOODNO'	=>$rs->fields['blood_no'],
					'VURINENO'	=>$rs->fields['urine_no'],
					'VSTOOLNO'	=>$rs->fields['stool_no'],
					'VBODYFLUIDNO'	=>$rs->fields['bodyfluid_no'],
					'VHH'	=>$specimen_time[0],
					'VMM'	=>$specimen_time[1],
					
					'VBDIS'			=>($rs->fields['blood_no']=='' || $rs->fields['blood_no']=='-')?'disabled':'',
					'VUDIS'			=>($rs->fields['urine_no']=='' || $rs->fields['urine_no']=='-')?'disabled':'',
					'VSDIS'			=>($rs->fields['stool_no']=='' || $rs->fields['stool_no']=='-')?'disabled':'',
					'VBFDIS'		=>($rs->fields['bodyfluid_no']=='' || $rs->fields['bodyfluid_no']=='-')?'disabled':'',
					
					'VBCHECKED'	=>($rs->fields['blood_no']=='' || $rs->fields['blood_no']=='-')?'':'Checked',
					'VUCHECKED'	=>($rs->fields['urine_no']=='' || $rs->fields['urine_no']=='-')?'':'Checked',
					'VSCHECKED'	=>($rs->fields['stool_no']=='' || $rs->fields['stool_no']=='-')? '':'Checked',
					'VBFCHECKED'=>($rs->fields['bodyfluid_no']=='' || $rs->fields['bodyfluid_no']=='-')?'':'Checked',
					
					'VBCOLOR'		=>($rs->fields['blood_no']=='' || $rs->fields['blood_no']=='-')?'#CCCCCC':'#FFFFFF',
					'VUCOLOR'		=>($rs->fields['urine_no']=='' || $rs->fields['urine_no']=='-')?'#CCCCCC':'#FFFFFF',
					'VSCOLOR'		=>($rs->fields['stool_no']=='' || $rs->fields['stool_no']=='-')?'#CCCCCC':'#FFFFFF',
					'VBFCOLOR'	=>($rs->fields['bodyfluid_no']=='' || $rs->fields['bodyfluid_no']=='-')?'#CCCCCC':'#FFFFFF',
					
					
				));
			//===========================
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
				
			$this->tpl = $tpl;
		}/*}}}*/
		
	// by kel
	function sub_laboratorium_list_order_edit_auth($base)
	{
		//$print = $this->get_var('print');
		if($this->get_var('print')=='yes') 
		{
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$pid = $base->dbgetone("SELECT pid from web_users WHERE login_id=".$_SESSION['userdata']->login_id);
			$login =  $pid;

			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) 
			{
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=popup_confirm_auth_laboratory&locid='.$this->get_var('locid').'&'.MYSID.'\');					
				</script>');
			} 
			else 
			{
			
				#$sql = "update laboratory_order_chem set verify_time = now(), verify_id = $login where locid = ".$this->get_var('locid');
				#$base->dbquery($sql);
				
				$tpl = $base->_get_tpl('one_var.html');		
				$tpl->assign('ONE','<script language="javascript">													
									window.opener.document.addform.is_finished[0].checked="checked";									
									window.close();
									</script>
									');		
				$this->tpl = $tpl;
			}
		} else {		

			//echo '<pre>';	
			//print_r($this->S);			
			//echo '</pre>';

			$pid = $base->dbgetone("SELECT pid from web_users WHERE login_id=".$_SESSION['userdata']->login_id);

			$tpl = $base->_get_tpl('laboratory_list_order_edit_auth.html');
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$pid);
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

    //===proses sub parameter
    function _process_sub_param($base,$locid,$lodid,$lpid,$vno)/*{{{*/
    {
			$action = $this->get_var('action');
									
			$tpl =& $base->_get_tpl('row_laboratory_result_edit.html');
					
			$tpl->defineDynamicBlock(array('row'));
			
			// cek beda
			$cekmaster = $base->dbquery("SELECT lpid FROM laboratory_param_detail WHERE lpid_parent = ".$lpid);
			$cekanak = array();
			while(!$cekmaster->EOF)
			{
				$cekanak[] = $cekmaster->fields['lpid'];
				$cekmaster->moveNext();
			}
			
			$jmlsubtest = count($cekanak);
			$sqlcekanak = @implode(',',$cekanak);
			
			$sqladdcekanaknya = "";
			if($sqlcekanak!='')  $sqladdcekanaknya = " AND lpid NOT IN (".$sqlcekanak.")";
			
			$finish_date = $base->dbgetone("SELECT 	b.finish_date FROM laboratory_order_chem b
											WHERE b.locid = '$locid'");
								  
			$cek_beda = $base->dbgetone("SELECT COUNT(lpid)
										FROM laboratory_order_chem_detail 
										WHERE locid = ".$locid." 
												AND lpid_parent = ".$lpid." $sqladdcekanaknya ");
						
			$sql = "SELECT c.lpid, c.lpname, c.nreff, c.lpsatuan, c.tipe_hasil, b.lodid, b.result, b.metode,b.locid
							,(CASE 	WHEN f.pid=0 THEN  f.sex_bebas ELSE  g.sex  END) AS sexid
							,(CASE WHEN f.pid=0 THEN  now() - date(f.lahir_bebas) ELSE now() - date(g.date_birth) END)  as valdays
					FROM laboratory_order_chem_detail b, laboratory_param c, laboratory_param_detail d,laboratory_order_chem e,regpatient f,person g
					WHERE b.lpid_parent = ".$lpid." and b.lpid = c.lpid and b.locid=e.locid and e.regpid=f.regpid and f.pid=g.pid and b.locid = $locid AND b.lpid = d.lpid AND b.lpid_parent = d.lpid_parent
					ORDER by d.lpid_urut, c.lpname";
			//----------------------------------------------------
			//echo "<pre>$sql</pre>";
			$rschild = $base->dbquery($sql);
			$no = 1;		
			while(!$rschild->EOF)
			{
					
					$sexid = $rschild->fields['sexid'];
					$days = split(' ',$rschild->fields['valdays']);
					$valdays = $days[0];
					if($days[1] = ' ')
					{
							$valdays = 0;
					}
					else
					{
							$valdays = $days[0];
					}
					
					$nref = $base->dbGetOne("SELECT ref FROM lab_param_nreff WHERE (var1 <= ".$valdays ." and var2 > ".$valdays .")  and lpid=".$rschild->fields['lpid']." and (jkel = '".$sexid."' or jkel is null or jkel =' ')");
					//$base-> db-> debug = false;
					
					//if($rschild->fields['result'] != '' && $rschild->fields['result'] != ' ')
					//{
						$nreff = explode('::',$this->_get_nilai_normal($base,$rschild->fields['locid'],$rschild->fields['lpid'],$rschild->fields['tipe_hasil'],$rschild->fields['result']));
						
						$vmin = $nreff[0];
						$vmax = $nreff[1];
						$nilai_normal = $nreff[2];
						$flag = $nreff[3];					
					//}	
					
        			#echo 'action : ' . $this->get_var('action');
					/*if($this->get_var('action')=='edit')
					{
						if($rschild->fields['nnormal'] == '' || strtolower($rschild->fields['nnormal']) == 'null')
							if ($nref =='')
								$nnormal = $rschild->fields['nreff'];
							else
								$nnormal = $nref ;
						else
							if ($nnormal = $rschild->fields['nnormal'] != '')
								$nnormal = $rschild->fields['nnormal'];
							else
								$nnormal = $nref ;
					}
					else
					{
						if ($nref =='')
							$nnormal = $rschild->fields['nreff'];
						else
							$nnormal = $nref ;
					}*/

				/*if($rschild->fields['tipe_hasil'] == 1)
				{	
					$formula = '';
					$hasil = '<input name="result'.$rschild->fields['lodid'].'" value="'.$rschild->fields['result'].'" maxlength="5" size="5" />';
				}
				else
				{
					$formula = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rschild->fields['lpid'].'&locid='.$rschild->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');">';
					//$formula = '<input type="button" name="Button" value="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+this.form.tester_id.value+\'&locid='.$rschild->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');">';
					$hasil = '<textarea  name="result'.$rschild->fields['lodid'].'" rows="3" style="width: 95%;">'.$rschild->fields['result'].'</textarea>';
				}*/
						
				if($rschild->fields['tipe_hasil']==1)
				{
					$formula = '';
					$result = '<input name="result'.$rschild->fields['lodid'].'" value="'.$rschild->fields['result'].'" maxlength="5" size="5" />'	;	
				}
				elseif($rschild->fields['tipe_hasil']==2)
				{
					$result = '<textarea  name="result'.$rschild->fields['lodid'].'" rows="3" style="width: 95%;">'.$rschild->fields['result'].'</textarea>';													
					$formula = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rschild->fields['lpid'].'&locid='.$rschild->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');">';	
				}
				elseif($rschild->fields['tipe_hasil']==3)
				{
					
					$result = '<label>
											<input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="1" '.(($rschild->fields['result']==1) ? 'checked="checked"' : '' ).' />'.$base->getLang('Negatif').'
										 </label>
										 <label>
											<input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="2" '.(($rschild->fields['result']==2) ? 'checked="checked"' : '' ).' />
											'.$base->getLang('Positif').'
										</label>';													
					$formula = '';	
				}
				elseif($rschild->fields['tipe_hasil']==4)
				{
					$result = '<label>
									<input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="3" '.(($rschild->fields['result']==3) ? 'checked="checked"' : '' ).' />'.$base->getLang('Reactive').'
								</label>
								<label>
									<input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="4" '.(($rschild->fields['result']==4) ? 'checked="checked"' : '' ).' />'.$base->getLang('Non Reactive').'
								</label>';													
					$formula = '';	
				}
				
				if($finish_date==''){
					$metodenya = $base->dbgetone("select metode from laboratory_param where lpid = ".$rschild->fields['lpid']);
				}else{
					$metodenya = $rschild->fields['metode'];
				}
				$metode = '<input name="metode'.$rschild->fields['lodid'].'" type="text" id="metode" value="'.$metodenya.'" />';
					
				$tpl->AssignDynamic('row', array(
						'SUBNO'					=> '<strong>'.$vno.'.'.$no.'.</strong> ',
						'INP' 					=> $result,
						'VRESULT'				=> '',
						'VCAT_RESULT'		=> '',
						'VNO_PARAM'			=> '',
						'VNAMA_PARAM'		=> $rschild->fields['lpname'],
						'VLODID'		    => $lodid,
						'VNO'						=> $k,
						'NO'						=> $k,
						'VUNIT'					=> $rschild->fields['lpsatuan'],
						'NREFF'					=> $rschild->fields['nreff'],
						'FORMULA'				=> $formula,
						'VMETODE'			=> $metode,
						'VNORMAL'			=> $nilai_normal,
					));
				$tpl->parseConcatDynamic('row');
				
				$no++;
				$rschild->moveNext();
     	 	}
			
			if($cek_beda > 0 || $jmlsubtest != ($no-1))  // jika terjadi perubahan sub test pada mastering
			{
				$name_test = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = ".$lpid);
				
				$add_change = '<a href="?mod=laboratory_list_order_edit_1&locid='.$locid.'&action=edit&lpid_parent='.$lpid.'&add_change=yes&'.MYSID.'">'.$base->getLang('Sesuaikan Perubahan').'</a>';
				
				$tpl->AssignDynamic('row', array(
						'SUBNO'				=> '',
						'INP' 				=> '<strong>'.$add_change.'</strong>',
						'VRESULT'			=> '',
						'VCAT_RESULT'		=> '',
						'VNO_PARAM'			=> '',
						'VNAMA_PARAM'		=> '<font color="red">Ada perubahan sub test pada mastering untuk : <br>"'.$name_test.'".</font>',
						'VLODID'		    => $lodid,
						'VNO'				=> '',
						'NO'				=> '',
						'VNORMAL'			=> '',
						'VUNIT'				=> '',
						'NREFF'				=> '',
						'FORMULA'			=> '',
					));
				$tpl->parseConcatDynamic('row');
				
			}
		
			  $ret = $tpl->parsedPage();
					
			  return $ret;
    }/*}}}*/

    function _process_sub_param_preview($base,$lodid,$data,$result)/*{{{*/
    {
      if (!is_array($data)) return;
      if (!is_array($result)) $result = array();
      $tpl =& $base->_get_tpl('row_lab_result_preview.html');
      $tpl->defineDynamicBlock(array('row'));
      $jml_col = $data['jml_col'];
      $rows = $data['rowtitle'];
      $txts = $data['txttitle'];
      $cols = $data['coltitle'];

      foreach ($rows as $k=>$v)
      {
				$inp = '';
				for ($j=1;$j<=($jml_col);$j++)
				{
					if ($jml_col < 2) $ket == '';
					else $ket = $cols[$j];
			
					//quick hack
					if ($j>1 && $j==$jml_col) continue;
					
				}
        $tpl->AssignDynamic('row', array(
						'INP' => $inp,
						'VRESULT'				=>$result[$k],
						'VCAT_RESULT'		=>'',
						'VNO_PARAM'			=>'',
						'VNAMA_PARAM'		=>$v,
						//'VNAMA_KAT'=>'',
						'VLODID'		=>$lodid,
						'VNO'				=>$k,
						'NO'				=> $k
				));
				$tpl->parseConcatDynamic('row');
      }

//print_r($data);
			/*

//print_r($txts);
			*/
      $ret = $tpl->parsedPage();
			//print_r($ret);
      return $ret;
    }/*}}}*/

	function sub_laboratorium_list_order_act($base)/*{{{*/ 
	{
		//print_r($this->P);
		
		$jml_row = @intval($this->P['jml_row']);		
		$locid = @intval($this->P['locid']);
		$nolab = $this->get_var('nolab');
		$regpid = $this->get_var('regpid');
		$new_cito = $this->get_var('is_cito');
		
		//$is_printable = 't';
		$is_printable = $this->get_var('is_printable');
		$hasil_pus=array();
		$ab=$this->get_var("sel_pus");
				 
		//$base->db->debug = true; 
		//$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
		  
		if(!is_array($ab)) $ab=array();
		
		//print $hasil
		$sq1 = "select * from log_lab_rad where locid=".$locid;		
		$r1 = $base->dbQuery($sq1);		
		if(!$r1_EOF){			
			while(!$r1->EOF){
				$sqi = "UPDATE stok_gudang_kecil 
						SET jumlah=jumlah + ".$r1->fields['log_jumlah']." 
					   WHERE id_stok=".$r1->fields['id_stok'];
				if($ok) $ok = $base->dbQuery($sqi);
				else break;
				$r1->moveNext();
			}
						
			$sqi = "delete from log_lab_rad where locid=".$locid;
      if($ok) $ok = $base->dbQuery($sqi);
		}
	  	      		
		if($this->P['chk']!='') 
		{	 		  	
			if(is_array($this->P['chk'])) 
			{
	      foreach($this->P['chk'] as $k => $v) // $k => id = lodid (lab_order_chem_detail)
				{
          if (is_array($v))
					foreach($v as $y => $z)
					{
						$sqs = "select sum(jumlah)
								from stok_gudang_kecil
								where kode_gk=19 and jumlah > 0  and kode_brg='".$y."' 
									and stok_gudang_kecil.isold='f' 								
									and date(exp_date) > date(now())";			   			
						$tot = $base->dbGetOne($sqs);
						
						// CHECKING STOCK IF STOCK < REQUEST 
						if($tot < $this->P['jumlah'][$k][$y]) 
						{          
							/*
							die('<script language="javascript">
									window.alert(\''.$base->getLang('Jumlah Stok Kurang').'\');
									window.location.replace(\'?mod=laboratorium_list_order_edit_1&locid='.$this->P['locid'].'&action=edit&'.MYSID.'\');</script>');
							*/
						}
						// CHECKING STOCK IF STOCK < REQUEST
									
						$sqc = "select id_stok, kode_brg, jumlah
								from stok_gudang_kecil 
								where kode_gk=19 and jumlah > 0  and kode_brg='".$y."'
									and stok_gudang_kecil.isold='f' 
									and date(exp_date) > date(now())
								order by id_stok";
						$rc = $base->dbQuery($sqc);
		        	
						while(!$rc->EOF)
						{
							$rec2['llrid']      = $base->dbGetOne("select nextval('log_lab_rad_llrid_seq')");
							$rec2['ltpid']       = $k;
							$rec2['create_id']  = $_SESSION['userdata']->pid;
							$rec2['kode_gk']    = 19;
							$rec2['kode_brg']   = $rc->fields['kode_brg'];
							$rec2['id_stok']    = $rc->fields['id_stok'];
							$rec2['locid']      = @intval($this->P['locid']);		          		
							$selisih  	    	= $rc->fields['jumlah'] - $this->P['jumlah'][$k][$y];
							if($selisih < 0){								
								//echo"KURANG DARI 0 <br>";
								$rec2['log_jumlah'] = $rc->fields['jumlah'];
								$sq2 = "select * from log_lab_rad where 1=2";
								$r2 = $base->dbQuery($sq2);
								$sqli = $base->db->getInsertSql($r2, $rec2);
								if($ok) $ok = $base->dbQuery($sqli);
								else break;								
								
								
								$b = abs($selisih);
								$rec['jumlah'] = 0;
								//echo"UPDATING...";
								$sqi = "select * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri = $base->dbQuery($sqi);								
								$sqli = $base->db->getUpdateSql($ri, $rec);								
								if($ok) $ok = $base->dbQuery($sqli);
								else break;
							}
							else
							{								
								//$rec2['log_jumlah'] = $b;
								$rec2['log_jumlah'] = $this->P['jumlah'][$k][$y];
								$sq2 = "select * from log_lab_rad where 1=2";
								$r2 = $base->dbQuery($sq2);								
								$sqli = $base->db->getInsertSql($r2, $rec2);
								if($ok) $ok = $base->dbQuery($sqli);
								else break;
								if($rec2['log_jumlah']!=0) 
								{
									//echo"ADDING...";
									#$base->dbQuery($sqli[]);
								}
								
								$rec['jumlah'] = $selisih;
								//echo"UPDATING...";
								$sqi = "SELECT * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri = $base->dbQuery($sqi);								
								$sqli = $base->db->getUpdateSql($ri, $rec);
								if($ok) $ok = $base->dbQuery($sqli);
								else break;
								$b = 0;
							} // endif ($selisih < 0)
							
							$rc->moveNext();
						}
					}
	      } // endforeach $this->P['jumlah'] as $a => $b
			}
    } // endif ($this->P['jumlah']!='')	
     
		$ubah_cito = (@in_array('t',$new_cito))?TRUE:FALSE;
		$loc_cito = (@in_array('t',$new_cito))?"'on'":"NULL";
			
			if($locid != '')
			{							
				if ($ubah_cito)
				{
					//cek bill closed ...
					for($i=0;$i<$jml_row;$i++)
					{
						$lodid = $this->P['lodid'][$i];
						$cito_in_db[$lodid] = $base->dbGetOne("SELECT COALESCE(is_cito,'f') FROM laboratory_order_chem_detail WHERE lodid=$lodid");
			
						if($cito_in_db[$lodid]==$new_cito[$lodid])
							continue;
            
						$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=4 AND bill_id=$lodid";
						$bpid = $base->dbGetOne($sql);
						if ($bpid != '')
						{
							$this->tpl = $this->get_error_page_closed_bill($base);
							return;
						}
					}

					$modid = $_SESSION['userdata']->pid;
				}
				$record_det['modify_id'] = $_SESSION['userdata']->pid;
				
				//Update lab_order_chem_detail
				
				$sqli = array();
								
				$sql_child = "select * from laboratory_order_chem_detail where locid = $locid";
				$rs_child = $base->dbquery($sql_child);
				while(!$rs_child->EOF)
				{
						$lodid = $rs_child->fields['lodid'];
						
						$is_header = $base->dbgetone("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
						
						//echo $is_header;
						 
						//erik            
						$record_det['result'] = $this->P['result'.$lodid];//($is_header=='t') ? ' ' : $this->P['result'.$lodid];							
						//---
						
						$record_det['nnormal'] = $this->P['nnormal'.$lodid];
						$record_det['lab_prov'] = $this->P['lprov'.$lodid];
						$record_det['is_printable'] = 't';
						$record_det['is_cito'] = ($new_cito[$lodid]=='t')?'t':'f';
						$record_det['metode'] = $this->P['metode'.$lodid];
						$sql = "SELECT * FROM laboratory_order_chem_detail WHERE lodid='$lodid'";
						$rs_chem_detail = $base->dbQuery($sql);
						$sqli[] = $base->db->getUpdateSql($rs_chem_detail,$record_det,true,true);	
						
						$rs_child->movenext();					
				}
				
				$record['tester_id'] = $this->P['tester_id'];
				$record['doctor_id'] = $this->P['doctor_id'];
				$record['finish_note'] = $this->P['finish_note'];
				$record['verify_id'] = $_SESSION['userdata']->pid;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['finish_date'] = ($this->P['is_finished']=='f')?'':time();
				$record['is_finished'] = $this->P['is_finished'];
				$record['blood_no']= (isset($this->P['no_specimen'][1]))?$this->P['no_specimen'][1]:'-';
				$record['urine_no']= (isset($this->P['no_specimen'][2]))?$this->P['no_specimen'][2]:'-';
				$record['stool_no']= (isset($this->P['no_specimen'][3]))?$this->P['no_specimen'][3]:'-';
				$record['bodyfluid_no']= (isset($this->P['no_specimen'][4]))?$this->P['no_specimen'][4]:'-';
				$hh=($this->P['hh']=='')?'00':$this->P['hh'];
				$mm=($this->P['mm']=='')?'00':$this->P['mm'];
				$record['specimen_time']= $hh.':'.$mm;
				
				//add for speciment id (Antio)
				$record['specimen_id'] = $this->get_var('iduser');
				$record['specimen_date'] = $this->get_var('datespeciment');
				//------
				
				//erik nolab
				$record['nolab']= $nolab;
				
				$sql = "SELECT * from laboratory_order_chem WHERE locid='$locid'";				
				
				$rs_chem = $base->db->Execute($sql);
				$sqli[] = $base->db->GetUpdateSql($rs_chem,$record);
				
				
			
				
				$ref_dr = $this->get_var('ref_dr');
				if($ref_dr!='')
					$sqli[] = "UPDATE regpatient SET referrer_name='".$ref_dr."' WHERE regpid=".@intval($regpid);
				#die($sqliu);
				/*
						$rs = $base->dbQuery($sql_edit_chem);
						if($rs == FALSE)
						{
							$this->page_msg = $base->getLang('Ada Kesalahan insert data Laboratorium !') . $base->db->errormsg();
							$this->sub_laboratorium_list_order_edit($base);
						}
				*/
			}

		  //MULAI TRANSAKSI DISINI SAJAH
		  $base->kcfg['soft_error'] = true;
		  $base->db->beginTrans();
		  foreach($sqli as $k => $v)
		  {
				if($v!='' && $ok) $ok = $base->dbQuery($v);
				if(!$ok) break;
		  }
		
		  if (!$ok || $base->db->debug) {	  	
			$base->db->rollbackTrans();			
					die('ERROR OR DEBUG');
			#$this->sub_laboratorium_list_order_edit($base);
		  } else {
			$base->db->commitTrans();				
		  }
		  $base->kcfg['soft_error'] = false;
		//erik  
		die("<script language>window.location.replace('?mod=laboratory_list_order_edit_1&locid=".$locid."&action=edit&".MYSID."');</script>");

		$locid2 = ($this->P['is_finished']=='t')?$locid:"";		
			
	}/*}}}*/

		function sub_laboratorium_list_order_act_detail($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('laboratorium_list_order_act_detail.html');
			$locid = @intval($this->get_var('locid'));

			$tpl->assign(array(
										'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('List Order Test Laboratorium Detail'),
										'NO_PID'			=>$base->getLang('No.RM'),
										'NO_REGPID'		=>$base->getLang('No.Registrasi'),
										'NO_LOCID'		=>$base->getLang('No.Order'),
										'VNO_LOCID'		=>$locid,
										'FINISH_NOTE' =>$base->getLang('Catatan'),
										'TGL_REGISTRASI' =>$base->getLang('Tgl.Order Lab.'),
										'NAMA'					=>$base->getLang('Nama Pasien'),
										'NO'			=>$base->getLang('No.'),
										'NAMA_KAT'		=>$base->getLang('Katagori'),
										'NAMA_PARAM'	=>$base->getLang('Parameter'),
										'RESULT'				=>$base->getLang('Result'),
										
										));
			
			$this->tpl = $tpl;
		}/*}}}*/

		function sub_preview_order($base)/*{{{*/
		{
			//$base->db->debug = true;
			$tpl = $base->_get_tpl('laboratory_preview_order.html');
			$tpl->defineDynamicBlock(array('row'));
			$locid = @intval($this->get_var('locid',-1));

			$d = new DateParse;
			$tpl->defineDynamicBlock('row');

			$tpl->assign(array(
										'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Order Tes Laboratorium Detil'),
										'NO_PID'			=>$base->getLang('No. rekam medis'),
										'NO_REGPID'		=>$base->getLang('No.Registrasi'),
										'NO_LOCID'		=>$base->getLang('No.Order'),
										'FINISH_NOTE' =>$base->getLang('Catatan'),
										'TGL_REGISTRASI' =>$base->getLang('Tgl.Order Lab.'),
										'NAMA'					=>$base->getLang('Nama Pasien'),
										'BAG'					=>$base->getLang('Departemen'),
										'RUJUKAN'					=>$base->getLang('Dokter Perujuk'),
										'DIAG_KLINIK'				=>$base->getLang('Diagnosa Klinik'),
										'NO'			=>$base->getLang('No.'),
										'UMUR'			=>$base->getLang('Umur'),
										'NAMA_KAT'		=>$base->getLang('Katagori'),
										'NAMA_PARAM'	=>$base->getLang('Parameter'),
										'RESULT'				=>$base->getLang('Result'),
										'CAT_RESULT'		=>$base->getLang('Catatan'),
										'CANCEL'			=>$base->getLang('Batal'),
										'SUBMIT'			=>$base->getLang('Submit'),
										'PRINT'		=>$base->getLang('Lihat Detail'),
										'CLOSE'			=>$base->getLang('Tutup'),
										'Tutup'=>$base->getLang('Tutup'),
										'SID'			=>MYSID
										));

			$sql_header = "SELECT (SELECT e.name_short FROM department e WHERE e.did=c.current_dept_nr) as dep,d.pid,b.doctor_id,c.referrer_dr,b.regpid,a.locid,b.finish_date,b.order_date,b.finish_note,b.diag_klinik,c.nama_bebas,c.is_inpatient,c.current_bed_nr 
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,regpatient c,person d 
										WHERE a.locid=b.locid AND b.regpid=c.regpid AND c.pid=d.pid AND a.locid='$locid'"; 
										//die($sql_header); 
			
			$rs = $base->dbquery($sql_header);
			if($rs->fields['regpid']=='')
			{
				$sql_header = "SELECT (SELECT e.name_short FROM department e WHERE e.did=c.current_dept_nr) as dep,d.pid,b.doctor_id,c.nama_bebas,c.referrer_dr,b.regpid,b.finish_date,b.order_date,b.finish_note,c.is_inpatient,c.current_bed_nr 
				   	  			FROM laboratory_order_chem b,regpatient c,person d 
						  			WHERE b.regpid=c.regpid AND c.pid=d.pid AND b.locid='$locid'"; 
				$rs = $base->dbquery($sql_header);
			}
			$ref_dr = $rs->fields['referrer_dr'];
			$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
			
			// ^ age condition /*dadan*\
			$sql_umur_person = "SELECT AGE(cast(cast(a.date_birth as text) as timestamp)) as umurp FROM person a,regpatient b WHERE a.pid=b.pid AND regpid='{$rs->fields['regpid']}'";
			$sql_umur_bebas  = "SELECT AGE(cast(cast(b.lahir_bebas as text) as timestamp)) as umurp FROM person a,regpatient b WHERE a.pid=b.pid AND regpid='{$rs->fields['regpid']}'";
			$sql_umur = (@intval($rs->fields['pid'])==0) ? $sql_umur_bebas : $sql_umur_person ;
			// age ^
			$umur=$base->dbGetOne($sql_umur);
			$umur1=str_replace('year','thn.',str_replace('mon','bln',str_replace('mons','bln.',str_replace('day','hr.',str_replace('years','thn.',str_replace('17:00','',str_replace('days','hr.',$umur)))))));

			if($rs->fields['is_inpatient']=='t')
			{
			   $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
			}else{
				$ruang='';
			}
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>OTC</em>';
			$tpl->assign(array(
							'VNO_PID'			=>$vno_pid,
							'VNO_REGPID'	=>$this->get_admit_id($rs->fields['regpid']),
							'VNO_LOCID'		=>$this->get_admit_id($locid),
							'VLOCID'			=>$locid,
							'VNAMA'				=>$vnama,
							'VFINISH_NOTE'=>$rs->fields['finish_note'],
							'VRUJUKAN'		=>$rujukan,
							'VDIAG_KLINIK'	=>nl2br(str_replace(" ","&nbsp;",$rs->fields['diag_klinik'])),
							'VBAG'		=> $rs->fields['dep']."  ".$ruang,
							'VUMUR'		=> $umur1,
							'VTGL_REGISTRASI'=>$d->dbtstamp2string($rs->fields['order_date'])
							));
			$button = "";

			($rs->fields['finish_date'] != '')? $tpl->assign('DETAIL_BUTTON',$button): $tpl->assign('DETAIL_BUTTON','');

			
			$sql_param = "SELECT a.lodid,a.locid,c.ltpid,e.lpgrname,d.lpname,a.result,a.result_note,d.data,a.subdata 
										FROM laboratory_order_chem_detail a,laboratory_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' order by lodid ";

			$rs = $base->dbquery($sql_param);
			if($rs->EOF)
			{
				$tpl->assign('row','');
			}
			$no_res = '0';
			while(!$rs->EOF)
			{
        $rowsub = '';
        $dat = @unserialize($rs->fields['data']);
        $res = @unserialize($rs->fields['subdata']);
        if (is_array($dat))
        {
          $rowsub = $this->_process_sub_param_preview($base,$rs->fields['lodid'],$dat,$res);
        }

				$tpl->assignDynamic('row',array(
											'VRESULT'				=>$rs->fields['result'],
											'VCAT_RESULT'		=>$rs->fields['result_note'],
											'VNO_PARAM'			=>$rs->fields['ltpid'],
											'VNAMA_PARAM'		=>$rs->fields['lpname'],
											'VNAMA_KAT'=>$rs->fields['lpgrname'],
											'VLODID'		=>$rs->fields['lodid'],
											'VNO'				=>$no_res+1,
											'NO'				=>$no_res,
                      'ROWSUB'   => $rowsub,
														));
				$tpl->parseConcatDynamic('row');


				$no_res++;
				$rs->moveNext();

			}

			$tpl->assign(array(
									'MAX_ROW'=>$no_res,
									'NM_ROW'=>$no_res
									));
			$this->tpl = $tpl;
		}/*}}}*/
		//start ary Wednesday, May 19, 2004 5:00:58 PM
		function sub_act_edit_parameter($base)/*{{{*/
		{
		//	$base->db->debug = true;
		
			$act	=$this->get_var('act');
			$locid=$this->get_var('locid');
			$regpid=$base->dbGetOne("SELECT regpid FROM laboratory_order_chem WHERE locid='".$locid."'");
			$random=rand(0,10000);
			
			// cek pasien masih bisa di tambahin bill atau tidak
			if($act=='add' || $act=='del')
			$cek_orderable = $this->is_orderable($base,$regpid);			
			
			if($cek_orderable== false)
			{
				die("<script>alert('".$base->getLang("Tidah dapat di ubah karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan/kasir.")."');window.location.replace('?mod=?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");
			}

			//die($this->get_var('ltpid'));
			if($act=='del')//hapus
			  {
				
				// by kel
				$check_sql = "select count(locid) as locid from laboratory_order_chem_detail where locid=".$locid;
				$cs = $base->dbQuery($check_sql);
				
				if(($cs->EOF) || ($cs->fields['locid']<2)) {
					die('<script language="javascript">
							window.alert(\''.$base->getLang('Treatment ini tidak bisa di hapus ! ').'\');
							window.location.replace(\'?row=&mod=laboratory_list_order_edit_1&locid='.$locid.'&action=edit&'.MYSID.'\');
						</script>');
				}
				// by kel
			  
				//check, kalo udah closed bill, ga bisa di hapus ...
				$sqlc = "SELECT a.bpid FROM bill_patient_row a WHERE a.bill_id=".$this->get_var('lodid')." AND a.bphid=4 AND a.regpid=$regpid";
				$bpid = $base->dbGetOne($sqlc);
				if ($bpid != '')
				{
				  $this->tpl = $this->get_error_page_closed_bill($base);
				  return;
				}
		
					  $sqli[]="delete from laboratory_order_chem_detail where lodid='".$this->get_var('lodid')."'";
					  $sqli[]="delete from laboratory_order_chem_detail where lpid_parent='".$this->get_var('lpid')."' AND locid='".$this->get_var('locid')."'";
			
			}
      elseif($act=='add')//tambah
      {
				$lpid =$this->get_var('lpid');
				$no_sqli = 0;
				
				$sqli = array();
				$data=array();	
				
				$data['locid']		=$locid;
				$data['lpid']		=$lpid;
				$data['modify_id']=$_SESSION['userdata']->pid;
				$data['create_id']=$_SESSION['userdata']->pid;
				$data['is_bill']		= true;
                
                //cek is billed true atau falsenya berdasarkan is validnya
                $isvalidnya = $base->dbGetone("SELECT is_valid FROM laboratory_order_chem a WHERE a.locid='$locid'");
                if($isvalidnya=='t'){
                    $data['is_billed']	= 't';
                }
                else
                {
                    $data['is_billed'] = 'f';
                }
				//$data['is_billed']		= true;

				$sql = "select * from laboratory_order_chem_detail where 2=1 ";
				$rs = $base->dbquery($sql);
				$sqli[$no_sqli] = $base->db->getInsertSQL($rs,$data);
				
				$no_sqli++;
					
				$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = $lpid";
				$rs_child = $base->dbquery($sql_child);
				while(!$rs_child->EOF)
				{
					$sqli[$no_sqli] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill) 
															VALUES($locid,$lpid,".$rs_child->fields['lpid'].",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false)";
					$rs_child->moveNext();
					$no_sqli++;
				}

			}
      elseif($act=='edit')
      {

        //check, kalo udah closed bill, ga bisa di hapus ...
        $sqlc = "SELECT a.bpid FROM bill_patient_row a WHERE a.bill_id=".$this->get_var('lodid')." AND a.bphid=4 AND a.regpid=$regpid";
        $bpid = $base->dbGetOne($sqlc);
        if ($bpid != '')
        {
          $this->tpl = $this->get_error_page_closed_bill($base);
          return;
        }

				$sql="delete from laboratory_order_chem_detail where lodid='".$this->get_var('lodid')."'";
				$rs = $base->dbquery($sql);
				
				$data=array();	
				$data['locid']		=$locid;
				$data['ltpid']		=$this->get_var('ltpid');
				$data['modify_id']=$_SESSION['userdata']->pid;
				$data['create_id']=$_SESSION['userdata']->pid;

				$sql = "select * from laboratory_order_chem_detail where 1=2 ";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSQL($rs,$data);

			}
				$base->kcfg['soft_error'] = false;
				$base->db->beginTrans();				
				
				foreach($sqli as $k => $v)
				{
					$ok = $base->dbQuery($v);
					if(!$ok)
					{
						break;
					}
				}
		
				if($base->db->debug == true)
				{
					$base->db->rollbackTrans();
					die('DEBUG');
				}
				
				if ($ok)
				{
					$base->db->commitTrans();
				}
				else
				{
					$e = $base->db->errormsg();
					$this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
					$base->db->rollbackTrans();
					$base->kcfg['soft_error'] = false;
				}
			//return $this->sub_laboratorium_list_order_edit($base);
			$random=rand(0,10000);
			$open=($act=='edit')?'.opener':'';
			die("<script language='javascript'>window".$open.".location.replace('?mod=laboratory_list_order_edit&locid=".$locid."&action=edit&regpid=".$regpid."&".MYSID."&rnd=".$random."');window.close();</script>");
		}/*}}}*/
		
    function sub_edit_parameter($base)/*{{{*/
		{
			$tpl  = $base->_get_tpl('lab_item_edit.html');
			$tpl1 =& $tpl->defineDynamicBlock('group');
			$tpl2 =& $tpl1->defineDynamicBlock('row');
			$tpl->assign(array(
						'LODID'	=> $this->get_var('lodid'),
						'LOCID'	=> $this->get_var('locid'),
						'Simpan'=>$base->getLang('simpan'),
						'Tutup'=>$base->getLang('tutup'),
						'LABORATORIUM'=>'LABORATORY',
						'SID'	=> MYSID,
				));
			//die($this->get_var('locid'));
			$sqlg	="SELECT lpgid,lpgrname FROM lab_paramgroup";
			$rsg	= $base->dbquery($sqlg);
			
			if($rsg->EOF)$tpl->assign('group','');
			while(!$rsg->EOF)
			{
				$tpl->assignDynamic('group',array(
						'VGROUP'	=> $rsg->fields['lpgrname'],
				));
				$tpl2->emptyparsedpage('row');
				$sqli = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpgid='{$rsg->fields['lpgid']}' AND a.lpid=b.lpid ORDER BY a.urutan";
				$rsi	= $base->dbquery($sqli);
				//$tpl1->assign('row','');
				if($rsi->EOF)$tpl1->assign('row','');
				while(!$rsi->EOF)
				{
						if($base->dbGetOne("select lodid from laboratory_order_chem_detail where ltpid='".$rsi->fields['ltpid']."' AND locid='".$this->get_var('locid')."'")=='')
						{
								$tpl1->assignDynamic('row',array(
									'VITEM'	=> $rsi->fields['lpname'],
									'LTPID' => $rsi->fields['ltpid'],
								));
								$tpl1->parseConcatDynamic('row');
						}
						$rsi->moveNext();
				}
				$tpl->parseConcatDynamic('group');
				$rsg->moveNext();
			}
			
			$this->tpl = $tpl;
		}/*}}}*/
		//end

/*---------------luthfi test------------*/
 function sub_patient_search_result_rujukan($base)/*{{{*/
  {
	$d = new DateParse;
    $tpl = $base->_get_tpl('patient_list_rujukan.html');
    $tpl->defineDynamicBlock('row');

    $keyw = strtolower($this->Q['keyword']);
    $sql = "SELECT 	MAX(a.regpid) as regpid
					--,a.reg_date
					,a.pid,a.nama_bebas
					,b.name_real
					,b.name_marga,b.sex,b.date_birth,b.birth_place,b.addr_str,c.name_short
			FROM 	regpatient a, person b, department c
			WHERE 	a.pid<>0
					AND a.is_discharged='f'
					AND a.is_inpatient='f'
					AND a.pid=b.pid
					AND a.current_dept_nr=c.did
					AND b.name_real LIKE '%%".$keyw."%%'
			GROUP BY 
					--regpid,
					a.pid,a.nama_bebas
					--,reg_date
					,b.name_real
					,b.name_marga,b.sex,b.date_birth,b.birth_place,b.addr_str,c.name_short
			ORDER BY b.name_real";
			#echo $sql; 
	$rs  = $base->dbQuery($sql);
	$tpl->Assign(array(
		'TITLE'	=> $base->getLang('Hasil pencarian pasien'),
		'VTIT'  => '',
		));	
	// to get incoming url
	$link = "?";
    foreach($this->Q as $k => $v)
	{
		$link .= $k."=".$v."&";
	}
	 // for PREVNEXT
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
		$tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="4">
                     <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font></td></tr>');
		
	}
	
	while(!$rs->EOF)
	{    
	   	$hrefx = "?mod=lab_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=lab&".MYSID."";
		$onclick = "popFullScreen(this.href);return false;";
		$tpl->assignDynamic('row',array(
		'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
		'HREF'    => $hrefx,
		'VONCLICK'=>$onclick,
		'VSEX'    => $this->get_sex_image($rs->fields['sex']),
		'NAMA'     => ucwords($rs->fields['name_real']),
        'NAMA2'     => ucwords($rs->fields['name_marga']),
        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str'],
        'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
		'VDEPT'    => $rs->fields['name_short'],
		'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
        		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}

    $this->tpl = $tpl;
  }/*}}}*/



}

?>
