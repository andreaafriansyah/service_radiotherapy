<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class tarif_operasi_upload extends operasi
{
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else return $this->sub_tarif_operasi_upload($base);
	}/*}}}*/
		
  function sub_tarif_operasi_upload_lama($base,$romid="")/*{{{*/
  {
	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('tarif_operasi_upload.html');
	$mode = $this->get_var('mode');

	$ttid = $this->get_var('ttid',0);
	$fgid = $this->get_var('fgid',0);
	$hcid = $this->get_var('hcid',0);
			
	/*-- download : to file csv --*/
	if ($mode=='download')
	{
		$csv = new Bs_CsvUtil;
		
		$classname = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".intval($hcid));
		$fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
		$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff_'.$fgname.'_'.$classname.'.csv"');
	
		$separator = "\t";
		//line1=header
		$hdr = array("FGID","FGNAME","TTID","TTNAME","HCID","CLASSNAME");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($fgid,$fgname,$ttid,$ttname,$hcid,$classname);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
		//kelas
		$hdr = array();
		$hdr2 = array();
		$hdr[] = "ID#";
		//$hdr[] = "CODE";
		$hdr[] = "NAME";
		$hdr2 = array("","");
		//$sql = "SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE and hcid <> 0 order by hcid";
		$sql = "SELECT 1 as nomor,'Dokter Operator' as judul
				UNION SELECT 2 as nomor,'Ass. Dokter Operator' as judul 
				UNION SELECT 3 as nomor,'Dokter Anastesi' as judul
				UNION SELECT 4 as nomor,'Ass. Dokter Anastesi' as judul
				UNION SELECT 5 as nomor,'Dokter Resusitasi'
				UNION SELECT 6 as nomor,'Dokter 1' as judul
				UNION SELECT 7 as nomor,'Dokter 2' as judul
				UNION SELECT 8 as nomor,'Dokter 3' as judul
				UNION SELECT 9 as nomor,'Dokter 4' as judul
				UNION SELECT 10 as nomor,'Dokter 5' as judul					
				UNION SELECT 11 as nomor,'Ruang Operasi' as judul
				UNION SELECT 12 as nomor,'Pemakaian Alat' as judul					
				ORDER BY nomor ASC";
		$rs = $base->dbquery($sql);
		$kelas = array();
		while (!$rs->EOF)
		{
			if($rs->fields['judul']=="Ruang Operasi")
			{
				$hdr[] = $rs->fields['judul'].':'.$rs->fields['nomor'];				
				$hdr2[] = 'RUANG OPERASI';
			}
			else
			{
				$hdr[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
				$hdr[] = '';
				$hdr[] = '';
				$hdr2[] = 'DOKTER';
				$hdr2[] = 'R.S.';
				$hdr2[] = 'TOTAL';
			}
			$rs->moveNext();
		}
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		
		/*$sql = "SELECT a.otdkid,a.tdkname,a.orjid, b.nama as jenis_or 
					FROM or_tindakan a, or_jenis b 
					WHERE a.orjid = b.orjid";*/
		$sql = "SELECT a.otdkid,b.nama || ' ' || a.tdkname as tdkname,a.orjid, b.nama  as jenis_or 
					FROM or_tindakan a, or_jenis b 
					WHERE a.orjid = b.orjid ORDER BY b.nama";
		$rs = $base->dbquery($sql);
		$arr = array();		
		while (!$rs->EOF)
		{
			$otdkid = $rs->fields['otdkid'];
			$orjid = $rs->fields['orjid'];
			$arr = array(' '.$rs->fields['otdkid'],$rs->fields['tdkname']);
			
			$sql2="SELECT *,a.hcid as valhcid
				FROM hotel_class a LEFT JOIN or_tarif_standard b ON a.hcid = b.hcid AND b.otdkid = ".$otdkid." AND ttid = ".$ttid." AND fgid = ".$fgid."
				WHERE a.is_delete IS NOT TRUE AND a.hcid <> 0 AND a.hcid=".$hcid."
				ORDER BY a.hcid";			
			$rs2 = $base->dbquery($sql2);
			while(!$rs2->EOF)
			{								
				$arr[] = $rs2->fields['cost_dr'];
				$arr[] = $rs2->fields['sales_rs'];
				$arr[] = $rs2->fields['cost_dr'] + $rs2->fields['sales_rs'];
				
				$arr[] = $rs2->fields['cost_dr_ass'];
				$arr[] = $rs2->fields['sales_rs_ass'];
				$arr[] = $rs2->fields['cost_dr_ass'] + $rs2->fields['sales_rs_ass'];
				
				$arr[] = $rs2->fields['cost_dr_anas'];
				$arr[] = $rs2->fields['sales_rs_anas'];
				$arr[] = $rs2->fields['cost_dr_anas'] + $rs2->fields['sales_rs_anas'];
				
				$arr[] = $rs2->fields['cost_dr_ass_anas'];
				$arr[] = $rs2->fields['sales_rs_ass_anas'];
				$arr[] = $rs2->fields['cost_dr_ass_anas'] + $rs2->fields['sales_rs_ass_anas'];
				
				$arr[] = $rs2->fields['cost_dr_res'];
				$arr[] = $rs2->fields['sales_rs_res'];
				$arr[] = $rs2->fields['cost_dr_res'] + $rs2->fields['sales_rs_res'];
				
				$arr[] = $rs2->fields['cost_dr1'];
				$arr[] = $rs2->fields['sales_rs1'];
				$arr[] = $rs2->fields['cost_dr1'] + $rs2->fields['sales_rs1'];
				
				$arr[] = $rs2->fields['cost_dr2'];
				$arr[] = $rs2->fields['sales_rs2'];
				$arr[] = $rs2->fields['cost_dr2'] + $rs2->fields['sales_rs2'];
				
				$arr[] = $rs2->fields['cost_dr3'];
				$arr[] = $rs2->fields['sales_rs3'];
				$arr[] = $rs2->fields['cost_dr3'] + $rs2->fields['sales_rs3'];
				
				$arr[] = $rs2->fields['cost_dr4'];
				$arr[] = $rs2->fields['sales_rs4'];
				$arr[] = $rs2->fields['cost_dr4'] + $rs2->fields['sales_rs4'];
				
				$arr[] = $rs2->fields['cost_dr5'];
				$arr[] = $rs2->fields['sales_rs5'];
				$arr[] = $rs2->fields['cost_dr5'] + $rs2->fields['sales_rs5'];
				
				$arr[] = $rs2->fields['tarif_kamar'];
								
				$arr[] = $rs2->fields['cost_dr_alat'];
				$arr[] = $rs2->fields['sales_rs_alat'];
				$arr[] = $rs2->fields['cost_dr_alat'] + $rs2->fields['sales_rs_alat'];
				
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
		  $bs = new Bs_CsvUtil;
		  $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		  $fp = @fopen($files[0]['tmp_name'],'r');
		  if (!$fp)
		  {
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
			//htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
		  }

		  $alldata = array();
		  
		  $base->kcfg['soft_error'] = true;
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
			  $fgid = $csv[0][0];
			  $ttid = $csv[0][2];			  
			  $hcid2 = $csv[0][4];

			  $sql = "SELECT DISTINCT ON (a.otdkid) c.ortsid,a.otdkid,a.tdkname,a.orjid, b.nama as jenis_or 
						FROM or_tindakan a
						LEFT JOIN or_tarif_standard c ON (a.otdkid=c.otdkid),
						or_jenis b
						WHERE a.orjid = b.orjid --AND c.fgid=$fgid AND c.ttid=$ttid AND c.hcid=$hcid2";
			  #echo $sql;			
			  $rsall = $base->dbquery($sql);
			  while (!$rsall->EOF)
			  {
				$key = $rsall->fields['otdkid']."-".$ttid."-".$fgid."-".$hcid2;
				$alldata[$key] = $rsall->fields['ortsid'];
				$rsall->moveNext();
			  }
			  //print_r($alldata);
			  $i++;continue;//skip header
			}
			elseif ($i==2)//blank
			{			  
			  $i++;continue;//skip header
			}
			elseif ($i==3)//detail header 
			{				
				//cari id header
			   $jump = 3;
			  for ($n=2;;$n+=$jump)
			  {				  
				  if ($csv[0][$n]=='') break;
				  $_kelas = explode(':',$csv[0][$n]);
				  if($_kelas[0]=="Ruang Operasi") $jump = 1;
				  $kelas[$n] = $_kelas[1];
			  }			  
			  $i++;continue;//skip header
			}
			elseif ($i==4)//detail header2
			{
			  $i++;continue;//skip header
			}
			if ($csv[0][0]==''){$i++;continue;}
			
			/**PAU: di edit aja
			//cleaning up
			$sql = "DELETE FROM poly_tdk_tarif WHERE ptiid={$csv[0][0]}
				AND fgid={$fgid} AND ttid={$ttid}";
			//echo $sql . "<br>\r\n";
			if ($ok) $ok = $base->dbquery($sql);
			else return $this->rollback_and_error_page($base,"CLEANING ERROR");
			*/
			
			#$base->db->debug = true;	
			#$key = $csv[0][0]."-".$ttid."-".$fgid."-".$hcid2;
			#echo ">>".$alldata[$key]."\r\n";		
			$n = 2;
			//echo $csv[0][2];
			//foreach($kelas as $n=>$x)
			//{				
			  #echo ">>".$alldata[$key]."\r\n";
			  $tarif = floatval($csv[0][$n+4]);
			  $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
			  
			  if ($total > 0) $tarif = $total;			  
			  if ($tarif > 0)
			  {	
				 $osql = $sql;			
				$key = $csv[0][0]."-".$ttid."-".$fgid."-".$hcid2;
				if ($alldata[$key] != '') //update
				{				
				  $sql = "UPDATE or_tarif_standard SET modify_id=".$_SESSION['userdata']->pid.", 
					modify_time=NOW(), cost_dr=".number_format($csv[0][$n],2,'.',' ').",sales_rs=".number_format($csv[0][$n+1],2,'.',' ').",cost_dr_ass=".number_format($csv[0][$n+3],2,'.',' ')."
					,sales_rs_ass=".number_format($csv[0][$n+4],2,'.',' ').",cost_dr_anas=".number_format($csv[0][$n+6],2,'.',' ').",sales_rs_anas=".number_format($csv[0][$n+7],2,'.','')."
					,cost_dr_ass_anas=".number_format($csv[0][$n+9],2,'.',' ').",sales_rs_ass_anas=".number_format($csv[0][$n+10],2,'.',' ').",cost_dr_res=".number_format($csv[0][$n+12],2,'.',' ')."
					,sales_rs_res=".number_format($csv[0][$n+13],2,'.',' ').",cost_dr1=".number_format($csv[0][$n+15],2,'.',' ').",sales_rs1=".number_format($csv[0][$n+16],2,'.',' ').",cost_dr2=".number_format($csv[0][$n+18],2,'.',' ')."
					,sales_rs2=".number_format($csv[0][$n+19],2,'.',' ').",cost_dr3=".number_format($csv[0][$n+21],2,'.',' ').",sales_rs3=".number_format($csv[0][$n+22],2,'.',' ').",cost_dr4=".number_format($csv[0][$n+24],2,'.','')."
					,sales_rs4=".number_format($csv[0][$n+25],2,'.',' ').",cost_dr5=".number_format($csv[0][$n+27],2,'.',' ').",sales_rs5=".number_format($csv[0][$n+28],2,'.',' ').",tarif_kamar=".number_format($csv[0][$n+30],2,'.',' ')."
					,cost_dr_alat=".number_format($csv[0][$n+31],2,'.',' ').",sales_rs_alat=".number_format($csv[0][$n+32],2,'.',' ')." WHERE otdkid={$csv[0][0]} AND hcid=$hcid2 AND fgid=$fgid AND ttid=$ttid";
				}
				else //new
				{
				  $sql = "INSERT INTO or_tarif_standard (fgid,ttid,hcid,cost_dr,sales_rs,cost_dr_ass,sales_rs_ass,cost_dr_anas,sales_rs_anas,cost_dr_ass_anas,sales_rs_ass_anas,cost_dr_res,sales_rs_res,cost_dr1,sales_rs1,cost_dr2,sales_rs2,cost_dr3,sales_rs3,cost_dr4,sales_rs4,cost_dr5,sales_rs5,tarif_kamar,cost_dr_alat,sales_rs_alat,create_id,modify_id) 
							VALUES ({$csv[0][0]},{$csv[0][2]},{$csv[0][4]},".floatval($csv[0][$n]).",".floatval($csv[0][$n+1]).",".floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).",".floatval($csv[0][$n+4]).",".floatval($csv[0][$n+5]).",".floatval($csv[0][$n+6]).",".floatval($csv[0][$n+7]).",".floatval($csv[0][$n+8]).",".floatval($csv[0][$n+9]).",".floatval($csv[0][$n+10])."
							".floatval($csv[0][$n+11]).",".floatval($csv[0][$n+12]).",".floatval($csv[0][$n+13]).",".floatval($csv[0][$n+14]).",".floatval($csv[0][$n+15]).",".floatval($csv[0][$n+16]).",".floatval($csv[0][$n+17]).",".floatval($csv[0][$n+18]).",".floatval($csv[0][$n+19]).",".floatval($csv[0][$n+20]).",".floatval($csv[0][$n+21]).",".floatval($csv[0][$n+22]).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
				}				
				if ($ok) $ok = $base->dbquery($sql);				
				else return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
				#echo $sql ."<br>\r\n";
			  }
			  else
			  {
					$osql = $sql;
					$key = $csv[0][0];		
					if ($alldata[$key] != '') //update
					{
				  $sql = "UPDATE or_tarif_standard SET modify_id=".$_SESSION['userdata']->pid.", 
					modify_time=NOW(), cost_dr=".number_format($csv[0][$n],2,'.',' ').",sales_rs=".number_format($csv[0][$n+1],2,'.',' ').",cost_dr_ass=".number_format($csv[0][$n+3],2,'.',' ')."
					,sales_rs_ass=".number_format($csv[0][$n+4],2,'.',' ').",cost_dr_anas=".number_format($csv[0][$n+6],2,'.',' ').",sales_rs_anas=".number_format($csv[0][$n+7],2,'.',' ')."
					,cost_dr_ass_anas=".number_format($csv[0][$n+9],2,'.',' ').",sales_rs_ass_anas=".number_format($csv[0][$n+10],2,'.',' ').",cost_dr_res=".number_format($csv[0][$n+12],2,'.',' ')."
					,sales_rs_res=".number_format($csv[0][$n+13],2,'.',' ').",cost_dr1=".number_format($csv[0][$n+15],2,'.',' ').",sales_rs1=".number_format($csv[0][$n+16],2,'.','').",cost_dr2=".number_format($csv[0][$n+18],2,'.','')."
					,sales_rs2=".number_format($csv[0][$n+19],2,'.',' ').",cost_dr3=".number_format($csv[0][$n+21],2,'.',' ').",sales_rs3=".number_format($csv[0][$n+22],2,'.','').",cost_dr4=".number_format($csv[0][$n+24],2,'.','')."
					,sales_rs4=".number_format($csv[0][$n+25],2,'.',' ').",cost_dr5=".number_format($csv[0][$n+27],2,'.',' ').",sales_rs5=".number_format($csv[0][$n+28],2,'.',' ').",tarif_kamar=".number_format($csv[0][$n+30],2,'.',' ')."
					,cost_dr_alat=".number_format($csv[0][$n+31],2,'.',' ').",sales_rs_alat=".number_format($csv[0][$n+32],2,'.',' ')." WHERE otdkid={$csv[0][0]} AND hcid=$hcid2 AND fgid=$fgid AND ttid=$ttid";
						if ($ok) $ok = $base->dbquery($sql);
						else return $this->rollback_and_error_page($base,"INSERT ERROR $osql");
						#echo $sql ."<br>\r\n";
					}
			  }			  
			//}
			$oks = $base->dbquery($sql_update_desc);
			
		  }	 
		  if ($ok) {echo "<b>OK.</b>"; $ok = $base->db->commitTrans();}
		  else return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
		/*-- upload : to database --*/
	
		//company
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);

		//tipe tariff
		$sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
		$rs = $base->dbQuery($sql);
		$ttipe = $rs->getMenu2('ttid',$ttid,false,0);
	
		//class
		$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_delete IS NOT TRUE and hcid <> 0 order by hcid";
		$rs = $base->dbquery($sql);
		$cclass = $rs->getMenu2('hcid',$hcid,false,0);
		
		$tpl->assign(array(
		  'CTIPE'   => $ctipe,
          'Company Type' => $base->getLang('Tarif Group Perusahaan'),
          'TITLE'	=> $base->getLang('Download Tarif Operasi'),
          'TITLE2'	=> $base->getLang('Upload Tariff'),
          'SID'	=> MYSID,
          'Tariff Type' => $base->getLang('Tarif Dokter'),          
          'TTIPE'	=> $ttipe,
          'Class Type'	=> $base->getLang('Nama Kelas'),
          'CCLASS'	=> $cclass,          
		));
		
		$this->tpl = $tpl;
  }/*}}}*/

 function sub_tarif_operasi_upload($base,$romid="")/*{{{*/
 {
  	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('tarif_operasi_upload_v2.html');
	$mode = $this->get_var('mode');

	$ttid = $this->get_var('ttid',0);
	$fgid = $this->get_var('fgid',0);
	$orjid = $this->get_var('orjid');	

	// LIST JENIS OPERASI
	$tpl->defineDynamicBlock('row');
	$rs = $base->dbQuery("SELECT * FROM or_jenis WHERE is_active is TRUE ORDER BY nama");
	while (!$rs->EOF)
    {
    	$tpl->assignDynamic('row', array(
    		'VID' => $rs->fields['orjid'],
    		'VNAMA' => $rs->fields['nama'],
    	));
    	$tpl->parseConcatDynamic('row');
        $rs->MoveNext();
    }
	// LIST JENIS OPERASI
	
	/*-- download : to file csv --*/
	if ($mode=='download')
	{
		$periode_id = $this->get_var('periode_id');
		$csv = new Bs_CsvUtil;
		$groupname 	= $base->dbGetOne("SELECT nama FROM or_jenis WHERE orjid=".intval($orjid));
		$fgname 	= $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
		$ttname 	= $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff_'.$groupname.'_'.$fgname.'.csv"');
	
		$separator = "\t";
		//line1=header
		$hdr = array("FGID","FGNAME","TTID","TTNAME","ORJID");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($fgid,$fgname,$ttid,$ttname,$orjid);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
		//kelas
		$hdr = $hdr2 = $hdr3 = array();
		$hdr[] = "ID#";
		$hdr[] = "ID KONSOL";
		$hdr[] = "NAME";
		$hdr[] = "CODE";
		$hdr2 = array("","","","");
		$hdr3 = array("","","","");

		$sqlx = "SELECT hcid,class_name FROM hotel_class  WHERE is_delete IS NOT TRUE ORDER BY urutan, class_name";
		$rsx = $base->dbquery($sqlx);
		$kelas = array();
		while (!$rsx->EOF)
		//foreach($array_class as $nameclass=>$idclass)
		{
			$hdr[] = $rsx->fields['class_name'].':'.$rsx->fields['hcid'];
			$sql = "SELECT 1 as nomor,'Dokter Operator' as judul
					UNION SELECT 2 as nomor,'Ass. Dokter Operator' as judul 
					UNION SELECT 3 as nomor,'Dokter Anastesi' as judul
					UNION SELECT 4 as nomor,'Ass. Dokter Anastesi' as judul
					UNION SELECT 5 as nomor,'Dokter Resusitasi'
					UNION SELECT 6 as nomor,'Dokter 1' as judul
					UNION SELECT 7 as nomor,'Dokter 2' as judul
					UNION SELECT 8 as nomor,'Dokter 3' as judul
					UNION SELECT 9 as nomor,'Dokter 4' as judul
					UNION SELECT 10 as nomor,'Dokter 5' as judul					
					UNION SELECT 11 as nomor,'Ruang Operasi' as judul
					UNION SELECT 12 as nomor,'Pemakaian Alat' as judul					
					ORDER BY nomor ASC";
			$rs = $base->dbquery($sql);
			$kelas = array();
			$ix = 1;
			while (!$rs->EOF)
			{
				if($rs->fields['judul']=="Ruang Operasi")
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';				
					$hdr3[] = 'KAMAR';				
					$hdr3[] = 'KSO';
				}
				else if($rs->fields['judul']=="Pemakaian Alat"){
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'TOTAL';
					$hdr3[] = 'UNIT COST';
				}
				elseif($rs->fields['judul']=="Dokter Operator")
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'JP';	
					$hdr3[] = 'BAHP';
					$hdr3[] = 'OTHER';
					$hdr3[] = 'TOTAL';					
				}
				elseif($rs->fields['judul']=="Dokter Anastesi")
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'JP';
					$hdr3[] = 'TOTAL';
				}
				else
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'TOTAL';
				}
				$ix++;
				$rs->moveNext();
			}
			$rsx->moveNext();
		}

		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr3,$separator)."\r\n";
		
		$sql = "SELECT a.tdkname, a.orjid, a.otdkid, a.tdkcode,a.id_konsol
				FROM or_tindakan a 
				WHERE a.orjid = $orjid
				ORDER BY a.tdkname";
		$rs = $base->dbquery($sql);
		$arr = array();
		while (!$rs->EOF)
		{
			$arr 	= array($rs->fields['otdkid'],$rs->fields['id_konsol'],str_replace(",","",str_replace("/"," atau ",str_replace("'","",$rs->fields['tdkname']))),$rs->fields['tdkcode']);
			//cari detail harga yg sdh ada per kalas
			$sql = "SELECT *, a.hcid as valhcid
					FROM hotel_class a 
						 LEFT JOIN or_tarif_standard b ON 
						 		(a.hcid = b.hcid AND b.otdkid = ".$rs->fields['otdkid']." AND ttid = ".$ttid." AND fgid = ".$fgid." AND periode_id = ".$periode_id.") 
					WHERE a.is_delete IS NOT TRUE 
					ORDER BY a.urutan, a.class_name";
			$rs2 = $base->dbquery($sql);
			
			while (!$rs2->EOF)
			{
				$sales_rs = $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
				$arr[] = number_format($rs2->fields['cost_dr'],2,".","");
				$arr[] = number_format($sales_rs,2,".","");
				$arr[] = number_format($rs2->fields['cost_jp'],2,".","");
				$arr[] = number_format($rs2->fields['sales_bahp'],2,".","");
				$arr[] = number_format($rs2->fields['cost_other'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr'] + $rs2->fields['sales_rs'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_ass'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_ass'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_ass'] + $rs2->fields['sales_rs_ass'],2,".","");
				
				$sales_rs_anas = $rs2->fields['sales_rs_anas'] - $rs2->fields['cost_jp_anas'];
				$arr[] = number_format($rs2->fields['cost_dr_anas'],2,".","");
				$arr[] = number_format($sales_rs_anas,2,".","");
				$arr[] = number_format($rs2->fields['cost_jp_anas'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_anas'] + $rs2->fields['sales_rs_anas'] ,2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_ass_anas'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_ass_anas'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_ass_anas'] + $rs2->fields['sales_rs_ass_anas'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_res'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_res'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_res'] + $rs2->fields['sales_rs_res'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr1'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs1'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr1'] + $rs2->fields['sales_rs1'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr2'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs2'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr2'] + $rs2->fields['sales_rs2'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr3'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs3'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr3'] + $rs2->fields['sales_rs3'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr4'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs4'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr4'] + $rs2->fields['sales_rs4'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr5'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs5'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr5'] + $rs2->fields['sales_rs5'],2,".","");
				
				$arr[] = number_format($rs2->fields['tarif_kamar'],2,".","");
				$arr[] = number_format($rs2->fields['kso'],2,".","");
				$arr[] = number_format($rs2->fields['unit_cost_ro'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_alat'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_alat'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_alat'] + $rs2->fields['sales_rs_alat'],2,".","");
				$arr[] = number_format($rs2->fields['unit_cost_alat'],2,".","");
				
				$rs2->moveNext();
        	}
			echo $csv->arrayToCsvString($arr,$separator)."\r\n";
			$rs->moveNext();
		}
		exit;
	}
	/*-- upload : to database --*/
	elseif ($mode == 'upload')
	{
		 //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		
		$periode_id = $this->get_var('periode_id_upload');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
		$bs = new Bs_CsvUtil;
      	$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      	$fp = @fopen($files[0]['tmp_name'],'r');
		if(!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
      	$alldata = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->BeginTrans();
		$sep   = "\t";//default, tp bisa disesuaikan, lihat code dibawah
		$i 	   = 0;
		$kelas = array();
		$ok    = true;
		$loggingerror = "";
		$user_id	= $_SESSION['userdata']->pid;
		
		while(!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			if($i == 0) //check for separator first and other rewuirement
			{
				if(count($csv[0]) < 6)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if(count($csv[0]) < 6)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if(count($csv[0]) < 6){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("'FGID' tidak ditemukan"));
				if (strtoupper(rtrim($csv[0][2]))!='TTID') return $this->sub_error_page($base,$base->getLang("'TTID' tidak ditemukan"));
				if (strtoupper(rtrim($csv[0][4]))!='ORJID') return $this->sub_error_page($base,$base->getLang("'ORJID' tidak ditemukan"));
				$i++;continue;//skip header
			}
			elseif ($i==1) //header content
			{
				$fgid  = $csv[0][0];
				$ttid  = $csv[0][2];			  
				$orjid = $csv[0][4];				
			  	$i++;continue;//skip header
			}
			elseif ($i==2)//blank
			{			  
			  	$i++;continue;//skip header
			}
			elseif ($i==3)//detail header 
			{
	 			//cari ID hcid
				for ($n=4;;$n+=39)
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
			elseif ($i==5)//detail header3
			{
				$i++;continue;//skip header
			}					
						
			//cek ID di csv

			//NEW CONCEPT
			$data_orjid = explode(';', $orjid);

			if(($csv[0][0]!='')&&($csv[0][2]!='')&&count($data_orjid)>1){
				$urlbalik = "?mod=tarif_operasi_upload&".MYSID;
				die("<script>alert('Proses dibatalkan karena tidak dapat update tindakan OK secara matrik, silahkan isi satu id jenis saja pada file migrasi.');window.location.replace('$urlbalik');</script>");
			}

			foreach ($data_orjid as $k => $v) {
				$IDX = $csv[0][0];
				if(($csv[0][0]=='')&&($csv[0][2]!=''))
				{
					//insert di poly tdk list dengan is bedah true ntar triger masukin ke or_tindakan
					//get ptsidnya heula kmh tina ORJID nu paling atas

					if($v){
						$did = $base->dbGetOne("SELECT did FROM or_jenis WHERE orjid=".intval($v));
						//$ptsid = $base->dbGetOne("SELECT ptsid FROM or_jenis WHERE orjid=$orjid LIMIT 1");					
					}
					else
						return $this->rollback_and_error_page($base,"ORJID invalid");
					//insert polytdklist jika ptsidnya ga ada insert dulu sama kaya polinya
					//if(!$ptsid)
					if(!$did)
					{	
						return $this->rollback_and_error_page($base,"DIDinvalid");
					}
					
					$sqltdk = " INSERT INTO or_tindakan 	
									(orkid,id_konsol,tdkname,orjid,tdkcode,billname,modify_id,create_id,coaid,coaid_cost,coaid_out,coaid_cost_out) 
								VALUES
									(1,'".$csv[0][1]."','".$csv[0][2]."',$v,'".$csv[0][3]."','".$csv[0][2]."',$user_id,$user_id,
									(SELECT d.coaid FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_in'::text)),
									(SELECT d.coaid_cost FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_in'::text)),
									(SELECT d.coaid FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_out'::text)),
									(SELECT d.coaid_cost FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_out'::text))
									);";
					//$sqltdk = "INSERT INTO poly_tdk_list (ptsid,tdkcode,tdkname) VALUES ($ptsid,'TDK/OPR/UP','".$csv[0][1]."')";
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
					$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('or_tindakan_otdkid_seq')");
				}
				elseif($csv[0][0]!='')
				{
					//kalo misalkan ada idnya 
					$sqlu = " UPDATE or_tindakan
								SET tdkcode 	= '".$csv[0][3]."',
									tdkname		= '".$csv[0][2]."',
									id_konsol         = '".$csv[0][1]."',
									modify_id 	= $user_id,
									modify_time	= 'NOW()'
								WHERE otdkid = ".$csv[0][0];
					$ok = $base->dbQuery($sqlu);

					if (!$ok) return $this->rollback_and_error_page($base, "UPDATE ERROR $sqlu");
				}
				else
				{
					$i++;continue;
				}
				//cek id ortid na aya teu
				$cek_otdkid = $base->dbGetOne("SELECT count(otdkid) FROM or_tindakan WHERE otdkid = ".@intval($csv[0][0]));
				if($cek_otdkid==0){ 
					$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][1]." > tidak ada didatabase";
					$i++;continue;
				}
				
				//tataripanna didieu
				if((!empty($kelas)) && $cek_otdkid>0 )
				{
					foreach($kelas as $n=>$hcid)
					{
						$rec = array();
						
						$sales_rs = floatval($csv[0][$n+1]) + floatval($csv[0][$n+2]) + floatval($csv[0][$n+3]) + floatval($csv[0][$n+4]);	
						$total = floatval($csv[0][$n]) + $sales_rs;
						$sales_rs_anas = floatval($csv[0][$n+10]) + floatval($csv[0][$n+11]);	
						
						$rec['cost_dr']			= number_format($csv[0][$n],2,'.','');
						$rec['sales_rs']		= number_format($sales_rs,2,'.','');
						$rec['cost_jp']			= number_format($csv[0][$n+2],2,'.','');
						$rec['sales_bahp']		= number_format($csv[0][$n+3],2,'.','');
						$rec['cost_other']		= number_format($csv[0][$n+4],2,'.','');
						
						$rec['cost_dr_ass']		= number_format($csv[0][$n+6],2,'.','');
						$rec['sales_rs_ass']	= number_format($csv[0][$n+7],2,'.','');
						
						$rec['cost_dr_anas']	= number_format($csv[0][$n+9],2,'.','');
						//$rec['sales_rs_anas']	= number_format($csv[0][$n+10],2,'.','');
						$rec['sales_rs_anas']	= $sales_rs_anas;
						$rec['cost_jp_anas']	= number_format($csv[0][$n+11],2,'.','');
						
						$rec['cost_dr_ass_anas']  = number_format($csv[0][$n+13],2,'.','');
						$rec['sales_rs_ass_anas'] = number_format($csv[0][$n+14],2,'.','');
						
						$rec['cost_dr_res']		= number_format($csv[0][$n+16],2,'.','');
						$rec['sales_rs_res']	= number_format($csv[0][$n+17],2,'.','');
						
						$rec['cost_dr1']		= number_format($csv[0][$n+19],2,'.','');
						$rec['sales_rs1']		= number_format($csv[0][$n+20],2,'.','');		
									
						$rec['cost_dr2']		= number_format($csv[0][$n+22],2,'.','');
						$rec['sales_rs2']		= number_format($csv[0][$n+23],2,'.','');
						
						$rec['cost_dr3']		= number_format($csv[0][$n+25],2,'.','');
						$rec['sales_rs3']		= number_format($csv[0][$n+26],2,'.','');
						
						$rec['cost_dr4']		= number_format($csv[0][$n+28],2,'.','');
						$rec['sales_rs4']		= number_format($csv[0][$n+29],2,'.','');
						
						$rec['cost_dr5']		= number_format($csv[0][$n+31],2,'.','');
						$rec['sales_rs5']		= number_format($csv[0][$n+32],2,'.','');
						
						$rec['tarif_kamar']		= number_format($csv[0][$n+34],2,'.','');
						$rec['kso']				= number_format($csv[0][$n+35],2,'.','');
						$rec['unit_cost_ro']	= number_format($csv[0][$n+36],2,'.','');
						
						$rec['cost_dr_alat']	= number_format($csv[0][$n+36],2,'.','');
						$rec['sales_rs_alat']	= number_format($csv[0][$n+37],2,'.','');
						$rec['unit_cost_alat']	= number_format($csv[0][$n+38],2,'.','');
							
						
						$cek_ortsid = $base->dbGetOne("SELECT count(ortsid) 
													  FROM or_tarif_standard a 
													  WHERE a.fgid=$fgid AND a.periode_id=$periode_id AND a.ttid=$ttid AND a.otdkid = ".$csv[0][0]." AND hcid=$hcid ");
													  
						//cek id pttid na aya teu
						if($cek_ortsid==0)
						{
							$rec['otdkid']			= $csv[0][0];
							$rec['fgid']			= $fgid;
							$rec['ttid']			= $ttid;
							$rec['hcid']			= $hcid;
							$rec['create_id']		= $_SESSION['userdata']->pid;
							$rec['modify_id']		= $_SESSION['userdata']->pid;
							$rec['periode_id']		= $periode_id;
							$rec['periode_start']	= $periode_start;
							$rec['is_active']		= $is_active;
							
							$sql = "SELECT * FROM or_tarif_standard WHERE 1=2";
							$rs  = $base->dbQuery($sql);
							$sql = $base->db->getInsertSql($rs, $rec);												
						}
						elseif($cek_ortsid==1)
						{
							$rec['modify_id']		= $_SESSION['userdata']->pid;
							$rec['modify_time']		= 'now()';
							
							$sql = "SELECT * 
									FROM or_tarif_standard 
									WHERE fgid=$fgid AND ttid=$ttid AND otdkid = ".$csv[0][0]." AND hcid=$hcid  AND periode_id=$periode_id ";
							$rs  = $base->dbQuery($sql);
							$sql = $base->db->getUpdateSql($rs, $rec);						
						}elseif($cek_ortsid>1){
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > minus count tarif";
							continue;
						}
						
						/*echo '<pre>';
						echo $rec;
						echo '</pre>';*/
											
						$ok = $base->dbquery($sql);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
					}//end looping kelas
				}
				$csv[0][0] = $IDX;
			}
			//NEW CONCEPT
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
			$urlbalik = "?mod=tarif_operasi_upload&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$alertnya
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
	}//end upload
	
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

	//tipe tariff
	$sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttname";
	$rs = $base->dbQuery($sql);
	$ttipe = $rs->getMenu2('ttid',$ttid,false,0);
	
	//orjenis
	//$sql = "SELECT nama,orjid FROM or_jenis order by nama asc";
    //new icep
    $sql = "SELECT nama,orjid FROM or_jenis WHERE is_active='t' order by nama asc";
	$rs = $base->dbquery($sql);
	$ccgroup = $rs->getMenu2('orjid',$orjid,false,0);
		
	$tpl->assign(array(
		'Periode'   => $base->getLang('Periode tarif'),
		'CMBPERIODE'  => $cmb_periode,
		'CMBPERIODEUPLOAD'  => $cmb_periode2,
		'CTIPE'   		=> $ctipe,
		'Company Type' 	=> $base->getLang('Tarif Group Perusahaan'),
		'TITLE'			=> $base->getLang('Download Tarif Operasi'),
		'TITLE2'		=> $base->getLang('Upload Tarif'),
		'SID'			=> MYSID,
		'Tariff Type' 	=> $base->getLang('Tarif Dokter'),          
		'TTIPE'			=> $ttipe,
		'Group Type'	=> $base->getLang('Jenis Operasi'),
		'TGROUP'		=> $ccgroup,          
	));
		
	$this->tpl = $tpl;
 }

  function sub_tarif_operasi_upload_29juni2020($base,$romid="")/*{{{*/
  {
  	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('tarif_operasi_upload_v2.html');
	$mode = $this->get_var('mode');

	$ttid = $this->get_var('ttid',0);
	$fgid = $this->get_var('fgid',0);
	$orjid = $this->get_var('orjid');	
	
	/*-- download : to file csv --*/
	if ($mode=='download')
	{
		$periode_id = $this->get_var('periode_id');
		$csv = new Bs_CsvUtil;
		$groupname 	= $base->dbGetOne("SELECT nama FROM or_jenis WHERE orjid=".intval($orjid));
		$fgname 	= $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
		$ttname 	= $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff_'.$groupname.'_'.$fgname.'.csv"');
	
		$separator = "\t";
		//line1=header
		$hdr = array("FGID","FGNAME","TTID","TTNAME","ORJID","ORJENIS");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($fgid,$fgname,$ttid,$ttname,$orjid,$groupname);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
		//kelas
		$hdr = $hdr2 = $hdr3 = array();
		$hdr[] = "ID#";
		$hdr[] = "NAME";
		$hdr2 = array("","");
		$hdr3 = array("","");
		
		$sqlx = "SELECT hcid,class_name FROM hotel_class  WHERE is_delete IS NOT TRUE ORDER BY urutan, class_name";
		$rsx = $base->dbquery($sqlx);
		$kelas = array();
		while (!$rsx->EOF)
		{
			$hdr[] = $rsx->fields['class_name'].':'.$rsx->fields['hcid'];
			$sql = "SELECT 1 as nomor,'Dokter Operator' as judul
					UNION SELECT 2 as nomor,'Ass. Dokter Operator' as judul 
					UNION SELECT 3 as nomor,'Dokter Anastesi' as judul
					UNION SELECT 4 as nomor,'Ass. Dokter Anastesi' as judul
					UNION SELECT 5 as nomor,'Dokter Resusitasi'
					UNION SELECT 6 as nomor,'Dokter 1' as judul
					UNION SELECT 7 as nomor,'Dokter 2' as judul
					UNION SELECT 8 as nomor,'Dokter 3' as judul
					UNION SELECT 9 as nomor,'Dokter 4' as judul
					UNION SELECT 10 as nomor,'Dokter 5' as judul					
					UNION SELECT 11 as nomor,'Ruang Operasi' as judul
					UNION SELECT 12 as nomor,'Pemakaian Alat' as judul					
					ORDER BY nomor ASC";
			$rs = $base->dbquery($sql);
			$kelas = array();
			$ix = 1;
			while (!$rs->EOF)
			{
				if($rs->fields['judul']=="Ruang Operasi")
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';				
					$hdr3[] = 'KAMAR';				
					$hdr3[] = 'KSO';
				}
				elseif($rs->fields['judul']=="Dokter Operator")
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'JP';	
					$hdr3[] = 'BAHP';
					$hdr3[] = 'OTHER';
					$hdr3[] = 'TOTAL';					
				}
				else
				{
					$hdr[] = '';
					$hdr[] = '';
					$hdr[] = '';
					$hdr2[] = $rs->fields['judul'].':'.$rs->fields['nomor'];
					$hdr2[] = '';
					$hdr2[] = '';
					$hdr3[] = 'DR';
					$hdr3[] = 'RS';
					$hdr3[] = 'TOTAL';
				}
				$ix++;
				$rs->moveNext();
			}
			$rsx->moveNext();
		}
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr3,$separator)."\r\n";
		
		$sql = "SELECT a.tdkname, a.orjid, a.otdkid 
				FROM or_tindakan a 
				WHERE a.orjid = $orjid ORDER BY a.tdkname";
		$rs = $base->dbquery($sql);
		$arr = array();
		while (!$rs->EOF)
		{
			$arr 	= array($rs->fields['otdkid'],str_replace(",","",str_replace("/"," atau ",str_replace("'","",$rs->fields['tdkname']))));
			//cari detail harga yg sdh ada per kalas
			$sql = "SELECT *, a.hcid as valhcid
					FROM hotel_class a 
						 LEFT JOIN or_tarif_standard b ON 
						 		(a.hcid = b.hcid AND b.otdkid = ".$rs->fields['otdkid']." AND ttid = ".$ttid." AND fgid = ".$fgid." AND periode_id = ".$periode_id.") 
					WHERE a.is_delete IS NOT TRUE 
					ORDER BY a.urutan, a.class_name";
			$rs2 = $base->dbquery($sql);
			
			while (!$rs2->EOF)
			{
				$sales_rs = $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
				$arr[] = number_format($rs2->fields['cost_dr'],2,".","");
				$arr[] = number_format($sales_rs,2,".","");
				$arr[] = number_format($rs2->fields['cost_jp'],2,".","");
				$arr[] = number_format($rs2->fields['sales_bahp'],2,".","");
				$arr[] = number_format($rs2->fields['cost_other'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr'] + $rs2->fields['sales_rs'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_ass'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_ass'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_ass'] + $rs2->fields['sales_rs_ass'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_anas'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_anas'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_anas'] + $rs2->fields['sales_rs_anas'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_ass_anas'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_ass_anas'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_ass_anas'] + $rs2->fields['sales_rs_ass_anas'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_res'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_res'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_res'] + $rs2->fields['sales_rs_res'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr1'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs1'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr1'] + $rs2->fields['sales_rs1'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr2'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs2'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr2'] + $rs2->fields['sales_rs2'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr3'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs3'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr3'] + $rs2->fields['sales_rs3'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr4'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs4'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr4'] + $rs2->fields['sales_rs4'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr5'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs5'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr5'] + $rs2->fields['sales_rs5'],2,".","");
				
				$arr[] = number_format($rs2->fields['tarif_kamar'],2,".","");
				$arr[] = number_format($rs2->fields['kso'],2,".","");
				
				$arr[] = number_format($rs2->fields['cost_dr_alat'],2,".","");
				$arr[] = number_format($rs2->fields['sales_rs_alat'],2,".","");
				$arr[] = number_format($rs2->fields['cost_dr_alat'] + $rs2->fields['sales_rs_alat'],2,".","");
				
				$rs2->moveNext();
        	}
			echo $csv->arrayToCsvString($arr,$separator)."\r\n";
			$rs->moveNext();
		}
		exit;
	}
	/*-- upload : to database --*/
	elseif ($mode == 'upload')
	{
		//$base->db->debug = true;
		
		$periode_id = $this->get_var('periode_id_upload');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
		$bs = new Bs_CsvUtil;
      	$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      	$fp = @fopen($files[0]['tmp_name'],'r');
		if(!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
      	$alldata = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->BeginTrans();
		$sep   = "\t";//default, tp bisa disesuaikan, lihat code dibawah
		$i 	   = 0;
		$kelas = array();
		$ok    = true;
		$loggingerror = "";
		$user_id	= $_SESSION['userdata']->pid;
		
		while(!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			if($i == 0) //check for separator first and other rewuirement
			{
				if(count($csv[0]) < 6)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if(count($csv[0]) < 6)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if(count($csv[0]) < 6){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("'FGID' tidak ditemukan"));
				if (strtoupper(rtrim($csv[0][2]))!='TTID') return $this->sub_error_page($base,$base->getLang("'TTID' tidak ditemukan"));
				if (strtoupper(rtrim($csv[0][4]))!='ORJID') return $this->sub_error_page($base,$base->getLang("'ORJID' tidak ditemukan"));
				$i++;continue;//skip header
			}
			elseif ($i==1) //header content
			{
				$fgid  = $csv[0][0];
				$ttid  = $csv[0][2];			  
				$orjid = $csv[0][4];				
			  	$i++;continue;//skip header
			}
			elseif ($i==2)//blank
			{			  
			  	$i++;continue;//skip header
			}
			elseif ($i==3)//detail header 
			{
	 			//cari ID hcid
				for ($n=2;;$n+=38)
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
			elseif ($i==5)//detail header3
			{
				$i++;continue;//skip header
			}					
						
			//cek ID di csv
			if(($csv[0][0]=='')&&($csv[0][1]!=''))
			{
				//insert di poly tdk list dengan is bedah true ntar triger masukin ke or_tindakan
				//get ptsidnya heula kmh tina ORJID nu paling atas
				if($orjid){
					$did = $base->dbGetOne("SELECT did FROM or_jenis WHERE orjid=".intval($orjid));
					//$ptsid = $base->dbGetOne("SELECT ptsid FROM or_jenis WHERE orjid=$orjid LIMIT 1");					
				}
				else
					return $this->rollback_and_error_page($base,"ORJID invalid");
				//insert polytdklist jika ptsidnya ga ada insert dulu sama kaya polinya
				//if(!$ptsid)
				if(!$did)
				{	
					return $this->rollback_and_error_page($base,"DIDinvalid");
				}
				
				$sqltdk = " INSERT INTO or_tindakan 	
								(orkid,tdkname,orjid,tdkcode,billname,modify_id,create_id,coaid,coaid_cost,coaid_out,coaid_cost_out) 
							VALUES
								(1,'".$csv[0][1]."',$orjid,'TDK/OPR/UP','".$csv[0][1]."',$user_id,$user_id,
								(SELECT d.coaid FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_in'::text)),
								(SELECT d.coaid_cost FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_in'::text)),
								(SELECT d.coaid FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_out'::text)),
								(SELECT d.coaid_cost FROM department_coa d WHERE (d.did = $did) AND ((d.mytype)::text = 'ot_out'::text))
								);";
				//$sqltdk = "INSERT INTO poly_tdk_list (ptsid,tdkcode,tdkname) VALUES ($ptsid,'TDK/OPR/UP','".$csv[0][1]."')";
				$ok = $base->dbquery($sqltdk);
				if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
				$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('or_tindakan_otdkid_seq')");
			}
			elseif($csv[0][0]!='')
			{
				//kalo misalkan ada idnya 
			}
			else
			{
				$i++;continue;
			}
			//cek id ortid na aya teu
			$cek_otdkid = $base->dbGetOne("SELECT count(otdkid) FROM or_tindakan WHERE otdkid = ".@intval($csv[0][0]));
			if($cek_otdkid==0){ 
				$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][1]." > tidak ada didatabase";
				$i++;continue;
			}
			
			//tataripanna didieu
			if((!empty($kelas)) && $cek_otdkid>0 )
			{
				foreach($kelas as $n=>$hcid)
				{
					$rec = array();
					
					$sales_rs = floatval($csv[0][$n+1]) + floatval($csv[0][$n+2]) + floatval($csv[0][$n+3]) + floatval($csv[0][$n+4]);	
					$total = floatval($csv[0][$n]) + $sales_rs;
					
					$rec['cost_dr']			= number_format($csv[0][$n],2,'.','');
					$rec['sales_rs']		= number_format($sales_rs,2,'.','');
					$rec['cost_jp']			= number_format($csv[0][$n+2],2,'.','');
					$rec['sales_bahp']		= number_format($csv[0][$n+3],2,'.','');
					$rec['cost_other']		= number_format($csv[0][$n+4],2,'.','');
					
					$rec['cost_dr_ass']		= number_format($csv[0][$n+6],2,'.','');
					$rec['sales_rs_ass']	= number_format($csv[0][$n+7],2,'.','');
					
					$rec['cost_dr_anas']	= number_format($csv[0][$n+9],2,'.','');
					$rec['sales_rs_anas']	= number_format($csv[0][$n+10],2,'.','');
					
					$rec['cost_dr_ass_anas']  = number_format($csv[0][$n+12],2,'.','');
					$rec['sales_rs_ass_anas'] = number_format($csv[0][$n+13],2,'.','');
					
					$rec['cost_dr_res']		= number_format($csv[0][$n+15],2,'.','');
					$rec['sales_rs_res']	= number_format($csv[0][$n+16],2,'.','');
					
					$rec['cost_dr1']		= number_format($csv[0][$n+18],2,'.','');
					$rec['sales_rs1']		= number_format($csv[0][$n+19],2,'.','');		
								
					$rec['cost_dr2']		= number_format($csv[0][$n+21],2,'.','');
					$rec['sales_rs2']		= number_format($csv[0][$n+22],2,'.','');
					
					$rec['cost_dr3']		= number_format($csv[0][$n+24],2,'.','');
					$rec['sales_rs3']		= number_format($csv[0][$n+25],2,'.','');
					
					$rec['cost_dr4']		= number_format($csv[0][$n+27],2,'.','');
					$rec['sales_rs4']		= number_format($csv[0][$n+28],2,'.','');
					
					$rec['cost_dr5']		= number_format($csv[0][$n+30],2,'.','');
					$rec['sales_rs5']		= number_format($csv[0][$n+31],2,'.','');
					
					$rec['tarif_kamar']		= number_format($csv[0][$n+33],2,'.','');
					$rec['kso']				= number_format($csv[0][$n+34],2,'.','');
					
					$rec['cost_dr_alat']	= number_format($csv[0][$n+36],2,'.','');
					$rec['sales_rs_alat']	= number_format($csv[0][$n+37],2,'.','');
						
					
					$cek_ortsid = $base->dbGetOne("SELECT count(ortsid) 
												  FROM or_tarif_standard a 
												  WHERE a.fgid=$fgid AND a.periode_id=$periode_id AND a.ttid=$ttid AND a.otdkid = ".$csv[0][0]." AND hcid=$hcid ");
												  
					//cek id pttid na aya teu
					if($cek_ortsid==0)
					{
						$rec['otdkid']			= $csv[0][0];
						$rec['fgid']			= $fgid;
						$rec['ttid']			= $ttid;
						$rec['hcid']			= $hcid;
						$rec['create_id']		= $_SESSION['userdata']->pid;
						$rec['modify_id']		= $_SESSION['userdata']->pid;
						$rec['periode_id']		= $periode_id;
						$rec['periode_start']	= $periode_start;
						$rec['is_active']		= $is_active;
						
						$sql = "SELECT * FROM or_tarif_standard WHERE 1=2";
						$rs  = $base->dbQuery($sql);
						$sql = $base->db->getInsertSql($rs, $rec);												
					}
					elseif($cek_ortsid==1)
					{
						$rec['modify_id']		= $_SESSION['userdata']->pid;
						$rec['modify_time']		= 'now()';
						
						$sql = "SELECT * 
								FROM or_tarif_standard 
								WHERE fgid=$fgid AND ttid=$ttid AND otdkid = ".$csv[0][0]." AND hcid=$hcid  AND periode_id=$periode_id ";
						$rs  = $base->dbQuery($sql);
						$sql = $base->db->getUpdateSql($rs, $rec);						
					}elseif($cek_ortsid>1){
						$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > duplicate count tarif";
						continue;
					}else{
						$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > minus count tarif";
						continue;
					}
					
					/*echo '<pre>';
					echo $rec;
					echo '</pre>';*/
										
					$ok = $base->dbquery($sql);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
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
			$urlbalik = "?mod=tarif_operasi_upload&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$alertnya
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
	}//end upload
	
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

	//tipe tariff
	$sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
	$rs = $base->dbQuery($sql);
	$ttipe = $rs->getMenu2('ttid',$ttid,false,0);
	
	//orjenis
	//$sql = "SELECT nama,orjid FROM or_jenis order by nama asc";
    //new icep
    $sql = "SELECT nama,orjid FROM or_jenis WHERE is_active='t' order by nama asc";
	$rs = $base->dbquery($sql);
	$ccgroup = $rs->getMenu2('orjid',$orjid,false,0);
		
	$tpl->assign(array(
		'Periode'   => $base->getLang('Periode tarif'),
		'CMBPERIODE'  => $cmb_periode,
		'CMBPERIODEUPLOAD'  => $cmb_periode2,
		'CTIPE'   		=> $ctipe,
		'Company Type' 	=> $base->getLang('Tarif Group Perusahaan'),
		'TITLE'			=> $base->getLang('Download Tarif Operasi'),
		'TITLE2'		=> $base->getLang('Upload Tarif'),
		'SID'			=> MYSID,
		'Tariff Type' 	=> $base->getLang('Tarif Dokter'),          
		'TTIPE'			=> $ttipe,
		'Group Type'	=> $base->getLang('Jenis Operasi'),
		'TGROUP'		=> $ccgroup,          
	));
		
	$this->tpl = $tpl;
  }
  
  
}

?>
