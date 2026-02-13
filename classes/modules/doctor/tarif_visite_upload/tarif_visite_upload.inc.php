<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class tarif_visite_upload extends doctor
{
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else return $this->sub_tarif_visite_upload($base);
	}/*}}}*/
		
	function sub_tarif_visite_upload($base,$romid="")/*{{{*/
	{ 
		loadclass('Bs_CsvUtil');
		$tpl = $base->_get_tpl('tarif_visite_upload.html');
		$mode = $this->get_var('mode');
		#$base->db->debug =true;
		
		$fgid = $this->get_var('fgid',0);
		
		/*-- download : to file csv --*/
		if ($mode=='download')
		{
			$periode_id = $this->get_var('periode_id');
			$csv = new Bs_CsvUtil;
			$fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="Tariff '.$fgname.' '.$deptname.'.csv"');
			
			$separator = "\t";
			//line1=header
			$hdr = array("FGID","FGNAME");
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			$hdr = array($fgid,$fgname);
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
			
			//kelas
			$hdr = $hdr2 = array();
			$hdr[] = "ID#";
			$hdr[] = "NAME";
			$hdr2 = array("","");
			$sql = "SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE and hcid <> 0 order by urutan, class_name";
			$rs = $base->dbquery($sql);
			$kelas = array();
			while (!$rs->EOF)
			{
				$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';

				$hdr2[] = 'DR';
				$hdr2[] = 'RS';
				$hdr2[] = 'TOTAL';
				$hdr2[] = 'SKB';
				$hdr2[] = 'IURBAYAR';
				$hdr2[] = 'UNIT COST';
				$rs->moveNext();
			}
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
			
			$sql = "SELECT DISTINCT(a.pid),a.name_real,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr, 
					  		a.sex,b.job_function_title,b.ir_code,b.date_join,b.is_discharged,b.empid 
					FROM person a,emp b
					WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'";
			$rs = $base->dbquery($sql);
			
			
			while (!$rs->EOF)
			{
				unset($arr);
				$arr = array();	
				$pid = $rs->fields['pid'];
				// $arr = array(" ".$rs->fields['pid'],str_replace(","," ",$rs->fields['name_real']));
				$arr = array(" ".$rs->fields['pid'],$rs->fields['name_real']);
				
				// dikasih 'DISTINCT' jika ada data yang sama
				// ini kemungkinan data bisa lebih dari satu ketika di fungsi upload nya
				$sql2="SELECT DISTINCT a.hcid, b.tarif_khusus, b.tarif_khusus_p, b.skb ,a.urutan, a.class_name, b.unit_cost
						FROM hotel_class a 
					   			LEFT JOIN doctor_tarif_visite b ON(a.hcid=b.hcid AND fgid='$fgid' AND pid='$pid' AND periode_id = ".$periode_id.") 
					   WHERE a.is_delete='f' and a.hcid <> 0 
					   ORDER BY a.urutan, a.class_name ";
					   
				$rs2 = $base->dbquery($sql2);
				
				while(!$rs2->EOF)
				{																
					($rs2->fields['tarif_khusus']=='0.00' || $rs2->EOF)? $harga = 0 : $harga = floatval($rs2->fields['tarif_khusus']);
					($rs2->fields['tarif_khusus_p'] == '0' || $rs2->EOF)? $harga_p = 0 : $harga_p = floatval($rs2->fields['tarif_khusus_p']);
					$arr[] = $harga;
					$arr[] = $harga_p;	
					$arr[] = ($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p']==0) ? 0 : floatval($rs2->fields['tarif_khusus'] + $rs2->fields['tarif_khusus_p']);				
					$arr[] = ($rs2->fields['skb']=='0') ? 0 : floatval($rs2->fields['skb']);
					$arr[] = ($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p'] - $rs2->fields['skb']< 1 || $fgid!='3') ? 0 : floatval($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p'] - $rs2->fields['skb']);
				 	$arr[] = ($rs2->fields['unit_cost']=='0') ? 0 : floatval($rs2->fields['unit_cost']);

					$rs2->moveNext();
				}
				
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			}
						
			exit;
		}
		/*-- download : to file csv --*/
		/*-- upload : to database --*/
		elseif ($mode == 'upload')
		{
			//if($this->S['userdata']->pid==1) $base->db->debug =true;
		
			$periode_id = $this->get_var('periode_id_upload');
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = @fopen($files[0]['tmp_name'],'r');
			if (!$fp)
			{
				return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
				//htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
			}
			
			$alldata = array();
			
			$base->db->BeginTrans();
			
			$sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
			$i = 0;
			$kelas = array();
			$ok = true;		  
			while (!feof($fp))
			{
				$str = rtrim(fgets($fp,16384));
				
				$csv = $bs->csvArrayToArray(array($str),$sep);
				#var_dump($csv);
				if ($i == 0) //check for separator first and other rewuirement
				{
				  if (count($csv[0]) < 2)//separatornya salah
				  {				 
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if (count($csv[0]) < 2)
					{
					  $old_csv = $csv;
					  $sep = ',';
					  $csv = $bs->csvArrayToArray(array($str),$sep);
					  //check again
					  if (count($csv[0]) < 2)
					  {
						return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
					  }
					 }
					}
				  //valid?
				  //if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
				  if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
				  $i++;continue;//skip header
				}
				elseif ($i==1) //header content
				{
				  $ttid = $csv[0][0];
				  $fgid = $csv[0][0];
				  $did = $csv[0][4];
				
				  $sql = "SELECT * FROM doctor_tarif_visite WHERE fgid=$fgid AND periode_id=".$periode_id;			  
				  $rsall = $base->dbquery($sql);
				  while (!$rsall->EOF)
				  {
					$key = $rsall->fields['pid'].'-'.$rsall->fields['fgid'].'-'.$rsall->fields['hcid'];
					$alldata[$key] = $rsall->fields['dtvid'];
					$rsall->moveNext();
				  }
										
				  $i++;continue;//skip header
				}
				elseif ($i==2)//blank
				{			  
				  $i++;continue;//skip header
				}
				elseif ($i==3)//detail header 
				{				
					//cari ID hcid
				  for ($n=2;;$n+=5)
				  {				  
					  if ($csv[0][$n]=='') break;
					  $_kelas = explode(':',$csv[0][$n]);
					  $kelas[$n] = $_kelas[1];
				  }		  
				  $i++;continue;//skip header
				}
				elseif ($i==4)//detail header2
				{
				  $i++;continue;//skip header
				}
				if ($csv[0][0]==''){$i++;continue;}
				
				//$base->db->debug = true;
				foreach($kelas as $n=>$hcid)
				{
				  $tarif = floatval($csv[0][$n+4]);
				  $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
				  
				  if ($total > 0) $tarif = $total;
				  if ($tarif > 0)
				  {
					$key = $csv[0][0].'-'.$fgid.'-'.$hcid;
					if ($alldata[$key] != '') //update
					{
						$sql = "UPDATE doctor_tarif_visite 
								SET modify_id=".$_SESSION['userdata']->pid.", 
									modify_time=NOW(), 
									tarif_khusus=".floatval($csv[0][$n]).", 
									tarif_khusus_p=".floatval($csv[0][$n+1]).",
									skb=".floatval($csv[0][$n+3])." ,
									unit_cost=".floatval($csv[0][$n+5])."
								WHERE pid={$csv[0][0]} and hcid={$hcid} and fgid={$fgid} AND periode_id=".$periode_id;
					}
					else //new
					{
					  $sql = "INSERT INTO doctor_tarif_visite (pid,hcid,tarif_khusus,create_id,modify_id,
																tarif_khusus_p,skb,fgid, unit_cost,
									 							periode_id, periode_start, is_active) 
							  VALUES ({$csv[0][0]},$hcid,".floatval($csv[0][$n]).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
									 ".floatval($csv[0][$n+1]).",".floatval($csv[0][$n+3]).",$fgid,".floatval($csv[0][$n+5]).",
									 ".$periode_id.", '".$periode_start."', '".$is_active."')";					
					}
					$osql = $sql;
					if ($ok) $ok = $base->dbquery($sql);				
					else break;//return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
				  }
				  else
				  {
						$osql = $sql;
						$key = $csv[0][0].'-'.$fgid.'-'.$hcid;		
						if ($alldata[$key] != '') //update
						{
							$sql = "UPDATE doctor_tarif_visite 
									SET modify_id=".$_SESSION['userdata']->pid.", 
										modify_time=NOW(), 
										tarif_khusus=".floatval($csv[0][$n]).", 
										tarif_khusus_p=".floatval($csv[0][$n+1]).",
										skb=".floatval($csv[0][$n+3])." ,
										unit_cost=".floatval($csv[0][$n+5])."
									WHERE pid={$csv[0][0]} and hcid={$hcid} and fgid={$fgid} AND periode_id=".$periode_id;
							if ($ok) $ok = $base->dbquery($sql);
							else break;// $this->rollback_and_error_page($base,"INSERT ERROR $osql");
						}
				  }
				}
				
			}	 
			if($base->db->debug)
			{
				$base->db->rollbackTrans();
				die("DEBUG");
			}
			if ($ok) {echo "<b>OK.</b>"; $ok = $base->db->commitTrans();}
			else return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
		/*-- upload : to database --*/
	
		//periode tarif 
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
		$periode_id = $this->get_var('periode_id',$curr_periode_id);  
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		
		//company
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
	
		$tpl->assign(array(
			'Periode'   => $base->getLang('Periode tarif'),
			'CMBPERIODE'  => $cmb_periode,
			'CMBPERIODEUPLOAD'  => $cmb_periode2,
			'CTIPE'   => $ctipe,
			'Company Type' => $base->getLang('Tarif Group Perusahaan'),
			'TITLE'	=> $base->getLang('Download Tarif Visite Dokter'),
			'TITLE2'	=> $base->getLang('Upload Tariff'),
			'SID'	=> MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/


}

?>
