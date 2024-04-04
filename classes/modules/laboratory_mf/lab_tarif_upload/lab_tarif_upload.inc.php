<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class lab_tarif_upload extends laboratory
{
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else return $this->sub_lab_tarif_upload($base);
	}/*}}}*/
		
  function sub_lab_tarif_upload($base,$locid="")/*{{{*/
  {
	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('setup_tarif_lab.html');
	$mode = $this->get_var('mode');

	//$ttid = $this->get_var('ttid',0);
	$fgid = intval($this->get_var('fgid',0));
	//$fgname = ereg_replace('[[:space:]]','_',$base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=$fgid"));
	$did = 15;
	
	/*-- download : to file csv --*/
	if ($mode=='download')
	{
		$csv = new Bs_CsvUtil;
		$deptname = $base->dbGetOne("SELECT name_short FROM department WHERE did=".intval($did));
		$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
		//$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff '.$deptname.'_TYPE_'.$fgname.'.csv"');
		
		$separator = "\t";
		//line1=header
		$hdr = array("FGID","FIRM GROUP","DID","RUANGAN");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($fgid,$fgname,$did,$deptname);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
		//kelas
		$hdr = $hdr2 = array();
		$hdr[] = "ID#";
		$hdr[] = "Satuan";
		$hdr[] = "NAME";
		$hdr2 = array("","","");
		$sql = "SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE ORDER BY hcid";
		$rs = $base->dbquery($sql);
		$kelas = array();
		while (!$rs->EOF)
		{
			$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr2[] = 'Doctor Cost';
			$hdr2[] = 'Services Cost';
			$hdr2[] = 'Other Cost';
			$hdr2[] = 'Hospital Revenue';
			$hdr2[] = 'TOTAL PRICE';
			$rs->moveNext();
		}
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
	  
		$sql = "select a.lpid,a.lpsatuan,a.lpname
			  from laboratory_param a 
			  order by a.lpgid,a.lpid";
		$rs = $base->dbQuery($sql);
		$arr = array();
		while (!$rs->EOF)
		{
			$arr = array($rs->fields['lpid'],$rs->fields['lpsatuan'],$rs->fields['lpname']);
			//cari detail harga yg sdh ada per kalas
			$sql = "SELECT b.tarif,b.cost_dr,b.cost_jp,b.cost_other,b.sales_rs
					FROM hotel_class a
						 LEFT JOIN laboratory_tarif b
							  ON (b.hcid=a.hcid AND b.lpid={$rs->fields['lpid']}
								 AND b.fgid={$fgid})
					ORDER BY a.hcid";
			$rs2 = $base->dbquery($sql);
			while (!$rs2->EOF)
			{
				$arr[] = $rs2->fields['cost_dr'];
				$arr[] = $rs2->fields['cost_jp'];
				$arr[] = $rs2->fields['cost_other'];
				$arr[] = $rs2->fields['sales_rs'];
				$arr[] = $rs2->fields['tarif'];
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
		//$base->db->debug = true;
		$bs = new Bs_CsvUtil;
		$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		$fp = @fopen($files[0]['tmp_name'],'r');
		if (!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		$sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
		$i = 0;
		$kelas = array();
		$ok = true;
		$loggingerror = "";
		
		while (!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			if ($i == 0) //check for separator first and other rewuirement
			{
				if (count($csv[0]) < 4)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if (count($csv[0]) < 4)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 4){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
				$i++;continue;//skip header
			}
			elseif ($i==1) //header content
			{
				//$ttid = $csv[0][0];
				$fgid = $csv[0][0];
				$did = $csv[0][2];
				$i++;continue;//skip header
			}
			elseif ($i==2)//blank
			{
		  		$i++;continue;//skip header
			}
			elseif ($i==3)//detail header 
			{
				//cari ID hcid
				for ($n=3;;$n+=5)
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
			
			//cek ID di csv
			if(($csv[0][0]=='')&&($csv[0][2]!=''))
			{
				$sqltdk = "INSERT INTO laboratory_param (lpsatuan,lpname) VALUES ('".$csv[0][1]."','".$csv[0][2]."')";
				$ok = $base->dbquery($sqltdk);
				if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
				$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('laboratory_param_lpid_seq')");
			}
			elseif($csv[0][0]!='')
			{
				//cek tdknamena hapus bukan
				if(trim(strtolower($csv[0][1]))=='hapus'){ 
					$sqltdk = "DELETE FROM laboratory_param WHERE lpid = ".$csv[0][0];
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
					$i++;continue;
				}
			}
			else
			{
				$i++;continue;
			}
			
			//cek id ptiid na aya teu
			$cek_lpid = $base->dbGetOne("SELECT count(lpid) FROM laboratory_param WHERE lpid = ".@intval($csv[0][0]));
			if($cek_lpid==0){
				$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." > tidak ada ditabase";
				$i++;continue;
			}
			
			//tataripanna didieu
			if((!empty($kelas)) && $cek_lpid>0 )
			{
				foreach($kelas as $n=>$hcid)
				{
					$tarif = floatval($csv[0][$n+4]);
					$total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
					
					if ($total > 0) $tarif = $total;
					$cek_ltid = $base->dbGetOne("SELECT count(ltid) 
												  FROM laboratory_tarif a 
												  WHERE a.fgid=$fgid AND a.lpid = ".$csv[0][0]." AND hcid=$hcid ");
					if ($tarif > 0)
					{
						//cek id pttid na aya teu
						if($cek_ltid==0)
						{
							$sql = "INSERT INTO laboratory_tarif 
									(lpid, hcid, fgid, 
									 create_id, modify_id, tarif,
									 cost_dr, cost_jp, cost_other, sales_rs) VALUES 
									({$csv[0][0]}, $hcid, $fgid,".
									 $_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", $tarif,".
									 floatval($csv[0][$n]).", ".floatval($csv[0][$n+1]).", ".floatval($csv[0][$n+2]).", ".floatval($csv[0][$n+3]).")";
						}
						elseif($cek_ltid==1)
						{
							$ltid = $base->dbGetOne("SELECT ltid 
													  FROM laboratory_tarif a 
													  WHERE a.fgid=$fgid AND a.lpid = ".$csv[0][0]." AND hcid=$hcid 
													  LIMIT 1");
							$sql = "UPDATE laboratory_tarif SET 
									modify_id	= ".$_SESSION['userdata']->pid.", 
									modify_time	= NOW(), 
									tarif		= ".$tarif.", 
									cost_dr		= ".floatval($csv[0][$n]).", 
									cost_jp		= ".floatval($csv[0][$n+1]).", 
									cost_other	= ".floatval($csv[0][$n+2]).",
									sales_rs	= ".floatval($csv[0][$n+3])." 
									WHERE ltid = $ltid";
						}elseif($cek_ltid>1){
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
											  " : fgid(".$fgid.") hcid(".$hcid.") > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
										      " : fgid(".$fgid.") hcid(".$hcid.") > minus count tarif";
							continue;
						}
						$ok = $base->dbquery($sql);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
					}
					else
					{
						if($cek_ltid==1) //update
						{
							$ltid = $base->dbGetOne("SELECT ltid 
													  FROM laboratory_tarif a 
													  WHERE a.fgid=$fgid AND a.lpid = ".$csv[0][0]." AND hcid=$hcid 
													  LIMIT 1");
							$sql = "UPDATE laboratory_tarif SET modify_id=".$_SESSION['userdata']->pid.", 
									modify_time=NOW(), tarif=0, cost_dr=0, 
									cost_jp=0, cost_other=0,
									sales_rs=0 WHERE ltid = $ltid";
							$ok = $base->dbquery($sql);
							if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
						}
					}
				}//end looping kelas
			}
		}//end while
		
		if(!empty($loggingerror)){ 
			$alertnya = 'alert("Tapi terdapat beberapa invalid data';
			foreach($loggingerror as $kl=>$kv){
				$alertnya .= '\n'.$kv;
			}
			$alertnya .= '");';
		}
		
		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('<script>alert("DEBUG");'.$alertnya.'</script>');
		}
		
		if($ok){
			$urlbalik = "?mod=upload_tarif_lab&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$loggingerror
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
    }
	/*-- upload : to database --*/
	elseif ($mode=='download_all')
	{
		#$base->db->debug=true;
		$fgid=1;
		$csv = new Bs_CsvUtil;
		$deptname = $base->dbGetOne("SELECT name_short FROM department WHERE did=".intval($did));
		$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
		//$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff '.$deptname.'_TYPE_'.$fgname.'.csv"');
		
		$separator = "\t";
		//line1=header
		$hdr = array("FGID","FIRM GROUP","DID","RUANGAN");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($fgid,$fgname,$did,$deptname);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
		//kelas
		$hdr = $hdr2 = array();
		$hdr[] = "ID#";
		$hdr[] = "Name";
		$hdr[] = "group";
		$hdr[] = "satuan";
		$hdr[] = "Nilai Referensi";
		$hdr[] = "Umur";
		$hdr[] = "Jenis Kelamin";
		$hdr2 = array("","","","","","","");
		$sql = "SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE ORDER BY hcid";
		$rs = $base->dbquery($sql);
		$kelas = array();
		while (!$rs->EOF)
		{
			$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr2[] = 'Doctor Cost';
			$hdr2[] = 'Services Cost';
			$hdr2[] = 'Other Cost';
			$hdr2[] = 'Hospital Revenue';
			$hdr2[] = 'TOTAL PRICE';
			$rs->moveNext();
		}
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
	  
		$sql = "select a.lpid,a.lpname,b.lpgrname,a.lpsatuan,c.ref,c.jkel, 
                    format_age(c.var1) as var1,
                    format_age(c.var2) as var2,
                    c.note,c.min, c.max , c.nref_choise
			  from laboratory_param a
			  left join lab_param_nreff c on a.lpid=c.lpid,lab_paramgroup b
			  where a.lpgid=b.lpgid
			  order by a.lpgid,a.lpid";
		$rs = $base->dbQuery($sql);
		$arr = array();
		while (!$rs->EOF)
		{
			$agevar1 = split(';',$rs->fields['var1']);
			if($agevar1[0] == 0 && $agevar1[1] == 0 && $agevar1[2] == 0)
				$textvar1 = '0 days ';
			else
			{
				$agevar1[0] = ($agevar1[0] == 0) ? '' : $agevar1[0].' years ';
				$agevar1[1] = ($agevar1[1] == 0) ? '' : $agevar1[1].' months ';
				$agevar1[2] = ($agevar1[2] == 0) ? '' : $agevar1[2].' days';
				
				$textvar1 =  $agevar1[0] . $agevar1[1] . $agevar1[2] ;
			}
			$agevar2 = split(';',$rs->fields['var2']);
			if($agevar2[0] == 0 && $agevar2[1] == 0 && $agevar2[2] == 0)
				$textvar2 = '0 days ';
			else
			{
				$agevar2[0] = ($agevar2[0] == 0) ? '' : $agevar2[0].' years ';
				$agevar2[1] = ($agevar2[1] == 0) ? '' : $agevar2[1].' months ';
				$agevar2[2] = ($agevar2[2] == 0) ? '' : $agevar2[2].' days';
				
				$textvar2 =  $agevar2[0] . $agevar2[1] . $agevar2[2] ;
			}
			
			#$deleteurl = '[<a href="?mod=laboratory_nilai_referensi_add&mode=delete&lpnid='.$rs->fields['lpnid'].'&{MYSID}" onClick="window.location.replace(this.href,\'Delete\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Delete').'</a>]';
		
			#$editurl = '[<a href="?mod=laboratory_nilai_referensi_add&mode=edit&lpnid='.$rs->fields['lpnid'].'&{MYSID}" onClick="window.location.replace(this.href,\'editgroup\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Ubah').'</a>]';
			
			if ($rs->fields['min'] && $rs->fields['max'])
			{
					$vreff = $rs->fields['min']." - ".$rs->fields['max'];
			} 
			else if ($rs->fields['min'])
			{
					$vreff = "> ".$rs->fields['min'];
			}
			else  if ($rs->fields['max'])
			{
					$vreff = "< ".$rs->fields['max'];
			}
			
			if($rs->fields['ref']!='') $vreff .= ' ('.$base->getLang($rs->fields['ref']).')';
       
			if($rs->fields['nref_choise']==1) $vreff = $base->getLang('Negatif');
			if($rs->fields['nref_choise']==2) $vreff = $base->getLang('Positif');
			if($rs->fields['nref_choise']==3) $vreff = $base->getLang('Reactive');
			if($rs->fields['nref_choise']==4) $vreff = $base->getLang('Non Reactive');	
			
			$valueage=$textvar1.' - ' .$textvar2;			      
            $valuekel=($rs->fields['jkel'] == '0' or $rs->fields['jkel'] == '' ) ? 'All':( ($rs->fields['jkel'] == 'f')? 'Female' : 'Man');
			$arr = array($rs->fields['lpid'],$rs->fields['lpname'],$rs->fields['lpgrname'],$rs->fields['lpsatuan'],$vreff,$valueage,$valuekel);
			//cari detail harga yg sdh ada per kalas
			$sql = "SELECT b.tarif,b.cost_dr,b.cost_jp,b.cost_other,b.sales_rs
					FROM hotel_class a
						 LEFT JOIN laboratory_tarif b
							  ON (b.hcid=a.hcid AND b.lpid={$rs->fields['lpid']}
								 AND b.fgid={$fgid})
					ORDER BY a.hcid";
			$rs2 = $base->dbquery($sql);
			while (!$rs2->EOF)
			{
				$arr[] = $rs2->fields['cost_dr'];
				$arr[] = $rs2->fields['cost_jp'];
				$arr[] = $rs2->fields['cost_other'];
				$arr[] = $rs2->fields['sales_rs'];
				$arr[] = $rs2->fields['tarif'];
				$rs2->moveNext();
			}
			echo $csv->arrayToCsvString($arr,$separator)."\r\n";
			$rs->moveNext();
		}
		exit;
	}
	
	//company
	$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
	$rs = $base->dbQuery($sql);
	$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
		
	$tpl->assign(array(
	//'TTIPE'   => $ttipe,
	'CTIPE'   		=> $ctipe,
	'Company Type' 	=> $base->getLang('Tarif Group Perusahaan'),
	'Tariff' 		=> $base->getLang('Download Tarif Laboratorium'),
	//'PTIPE'   => $ptipe,
	));
	$this->tpl = $tpl;
  }/*}}}*/


}

?>
