<?php
// $Id: patient.inc.php, v1.3 2004/09/14 15:16:04 firman Exp $
/**
 * @author Luki R <luki@terakorp.com>
 * @updated jaya <jaya_studiocs@yahoo.com> wed, feb 18 2004
 * @author Firman Wandayandi <firman@php.net>
 * TODO:
 * - doctor di assign ke date kunjungan saat ada pasien masuk (default null)
 * - bila transfer bed pasien, apa action lainnya ? (default none)
 * - bila pasien belum discharge, boleh add admit lagi ? (default N)
 * - bila pasien belum discharge, boleh edit tujuan layanan / dept ? (default Y)
 * - bila pasien sudah discharge, boleh edit ? (default Y)
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/11 15:29:52
 * Edited by: antio <antio_7@yahoo.com>, 2008/02/27 11:47:17
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class patient extends person
{
    var $tpl = "";
    var $modname = "Pasien";
    var $group_tpp = array(35=>'yes',36=>'yes');
	var $toleransi_jadwal = 24; // toleransi jadwal dokter jika pasien masih ada daftar ke dokter tersebut

    //parameter 'base' is a caller class that extends base class
    function patient(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("patient: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    #else htmldie("patient: no submenu '$submenu' function");
    return $this;
    }/*}}}*/
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && $submenu!='controller')
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
	}/*}}}*/
	
	function sub_perjanjian_menu($base)/*{{{*/
  {
    //$tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
				$base->getLang('Reg. Pasien Perjanjian') => '?mod=perjanjian&' . MYSID,
				//$base->getLang('List Pasien Perjanjian') => '?mod=patient_perjanjian&is_inpatient=f&'.MYSID);
				$base->getLang('Daftar Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian&is_inpatient=f&' . MYSID,
     			$base->getLang(' Daftar Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian&is_inpatient=t&' . MYSID,
     			//$base->getLang('Pasien Perjanjian Entry Hari Ini') => '?mod=patient_perjanjian_hari_ini&' . MYSID
				);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/
	
    /*  SQL patient search
   *  Author	: dadan
   *
   */
  function sub_patient_search_result($base)/*{{{*/
  {
	$d = new DateParse;
    $tpl = $base->_get_tpl('patient_list.html');
    $tpl->defineDynamicBlock('row');
	
    $keyw = strtolower($this->Q['keyword']);
	$key_parse	= substr($keyw,0,4);

	//khusus RM
	$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
	if($rm_code != '0')
	{
		if ($key_parse == $rm_code){
		$keyw	= substr($keyw,4);	
		}
	}
	
    //PAU: shortcut
    if (substr($keyw,0,1) == '@')
    {
      $sql = "SELECT data FROM configs_rs WHERE confname='$keyw'";
      $url = $base->dbGetOne($sql);
      if ($url != '')
      {
        echo "Please wait ...<script>location.replace('?{$url}&".MYSID."');</script>";
        exit;
      }
    }
	if($keyw!='') $this->Q['pid'] = $keyw;
		
	//--- dadan : MENGecilKAN SmUa kata KUNCI
	foreach($this->Q as $k => $v)
	{
		$this->Q[$k] = rtrim(strtolower($this->Q[$k]));
	}
	
	$pid 		= $this->Q['pid'];
	$keyword1 	= $this->Q['keyword1'];
	$keyword2 	= $this->Q['keyword2'];
	$keyword3 	= $this->Q['keyword3'];
	$ortu 		= $this->Q['ortu'];
	$date_birth = $this->Q['date_birth'];
    //add icep 050612
    $phcode 	= $this->Q['ph_code']; //key kode nomor tlp rumah
	$phnr      	= $this->Q['ph_nr']; //key nomor tlp rumah
	
	/*---------------------- START Checking data validity ----------------------*/
	
	if($keyw!='' && strlen($keyw) <3 && floatval($keyw) == 0)
	{
		$serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').".<br>";		  
		die('<script language="javascript">
				alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'\');
				window.location.replace(\'index.php?mod=mainpage\');
			  </script>');	
	}
	
	
	// Pencarian nama minimal 3 huruf ato ngga sama sekali
	if ($keyword1!='' && strlen($keyword1)<3)
	{
		$serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').".<br>";		  
		die('<script language="javascript">
				alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'\');
				window.location.replace(\'?mod=patient_admission&'.MYSID.'\');
			  </script>');		  
	}
	
	// Format pencarian Tanggal lahir
	if($date_birth!='')
	{
		$base->kcfg['soft_error'] = true;
		$ok_dbirth = $base->dbGetOne($sq="SELECT 't' FROM person WHERE date_birth='".$date_birth."' LIMIT 1");
		if($ok_dbirth!='t')
		{
			die('<script language="javascript">
					alert(\''.$base->getLang('Format tanggal salah : '.$date_birth ).'\');
					window.location.replace(\'?mod=patient_admission&'.MYSID.'\');
				  </script>');
		}
	}
	/*---------------------- END Checking data validity ----------------------*/
	
	//--- Write Down main SQL ---//
	$sql = "SELECT 	AGE(date_birth) AS age,pid,name_real,name_family,name_marga, date_birth,birth_place,sex,addr_str1,ifirm_id , old_rm
			FROM 	person 
			WHERE	is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid<>'0' AND pid > 1";
			
	// START filtering
	if(isset($pid) || isset($keyword1))
	{	
		//var_dump($this->get_id_person($pid));
		//$pid = $this->get_id_person_search($pid);
		$pid = preg_replace("/\D/","",$pid); //change this to reflect medrec numbering format
		
		if($pid !='')
		{
			$chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
			foreach($chars as $k=>$v)
			{
			  if($v>0)
			  {
				$pid=substr($pid,$k);
				break;
				
			  }
			}
			
			if(strlen($pid)>9)
			{
				die("<script>alert('Masukan No RM dengan Benar!!');history.back();</script>");
			}
			
			$sql .= " AND (pid='$pid' /* OR old_rm LIKE '%".$pid."%' */ )";
		}
		
		if($keyword1 !='' && strlen($keyword1)>=3)
			$sql .= " AND ((LOWER(name_real) LIKE '%%{$keyword1}%%') OR (LOWER(name_marga) LIKE '%%{$keyword1}%%'))";
		
		if($keyw!='' && strlen($keyw)>=3 && $pid=='')
			$sql .= " AND ((LOWER(name_real) LIKE '%%{$keyw}%%') OR (LOWER(name_marga) LIKE '%%{$keyw}%%'))";
	}
	
	// Additional filtering
	if ($ortu != '')
		$sql .= " AND ((lower(ayah) like '%%".$ortu."%%') or (lower(ibu) like '%%".$ortu."%%'))";
	if ($keyword2 != '')
		$sql.=" AND (LOWER(addr_str1)) LIKE (LOWER('%%".$keyword2."%%'))";
	if ($keyword3 != '')
		$sql.=" AND ((mobile_nr LIKE '%%".$keyword3."%%') OR (ph_nr LIKE '%%".$keyword3."%%'))";
	if ($date_birth !='')
		$sql .=" AND (date(date_birth)='".$date_birth."')"; 
	//add icep 050612
    if ($phcode != '')
        $sql.=" AND ((ph_code LIKE '%%".$phcode."%%') OR (ph_code2 LIKE '%%".$phcode."%%') OR (ph_code3 LIKE '%%".$phcode."%%') OR (ph_code4 LIKE '%%".$phcode."%%') OR (ph_code5 LIKE '%%".$phcode."%%'))";
    if ($phnr != '')
        $sql.=" AND ((ph_nr LIKE '%%".$phnr."%%') OR (ph_nr1 LIKE '%%".$phnr."%%') OR (ph_nr2 LIKE '%%".$phnr."%%') OR (ph_nr3 LIKE '%%".$phnr."%%') OR (ph_nr4 LIKE '%%".$phnr."%%') OR (ph_nr5 LIKE '%%".$phnr."%%'))";
    //end icep	
	$sql .= " AND merge_pid is null";
	
	// SORTING data
	$sql .=($sortby=$this->get_var('sortby')!='')?" ORDER BY ".$this->get_var('sortby'):" ORDER BY pid";
	//echo '<pre>'.$sql.'</pre>';
	// to get incoming url
	$link = "?";
    foreach($this->Q as $k => $v)
	{
		$link .= $k."=".$v."&";
	}

    $tpl->Assign(array(
		'No.RM'=>$base->getlang('No. RM'),
		'Nama'=>$base->getlang('Nama'),
		'Alamat'=>$base->getlang('Alamat'),
		'Tempat,Tgl_Lahir'=>$base->getlang('Tempat, Tgl Lahir'),
		'Penjamin'=>$base->getlang('Penjamin'),
		'TITLE'	=> $base->getLang('Hasil pencarian pasien'),
		'ACT_BYNAMA'	=> $link."sortby=LOWER(name_real)",
		'ACT_BYNORM'	=> $link."sortby=pid",
		'VTIT'  => 'Lihat Data Lengkap',
	));

        // for PREVNEXT
        $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
	if($rs->fields['pid']!='')
		$curr_inp = $base->dbGetOne("SELECT DISTINCT is_inpatient FROM regpatient WHERE pid=".$rs->fields['pid']." AND is_inpatient='t'");

    if ($rs->recordCount() == 1) // by pass ke data user
    {
		/*--------- KALO PERJANJIAN Rawat jalan ----------*/
		$sd = $ed = date("Y-m-d");
		$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,b.start_hour,b.end_hour
				FROM 	perjanjian a,doctor_schedule b
				WHERE 	a.dsid=b.dsid AND a.hcid is NULL
						AND date(a.tgl_janji) BETWEEN '".$sd."' AND '".$ed."'
						AND a.pid=".$rs->fields['pid'];
		$rsj = $base->dbQuery($sql);
		#echo $sql."<br><br><br>";die();
		if(!$rsj->EOF)
		{			
			$tgl_janji = explode(" ",$rsj->fields['tgl_janji']);
			$date_janji = explode("-",$tgl_janji[0]);
			$wkt_janji = explode(":",$tgl_janji[1]);
			$hrefx 	= "?mod=patient_select_admit&tipe=1&pid=".$rsj->fields['pid']."&dsid=".$rsj->fields['dsid']."&did=".$rsj->fields['did']."&doctor_id=".$rsj->fields['doctor_id']
					. "&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rsj->fields['peid']."";
			die("<script language=\"javascript\">window.location.replace('".$hrefx."');</script>");
		}
		
		/*---------- KALO PERJANJIAN Rawat Inap----------*/
		$sql = "SELECT a.*
				FROM   perjanjian a
				LEFT JOIN regpatient b ON a.regpid=b.regpid
				WHERE  a.regpid IS NULL AND a.pid=".$rs->fields['pid']."
					   AND (b.is_discharged='f' OR b.is_discharged IS NULL)
					   AND DATE(a.tgl_janji)=DATE(NOW())";
		$rsj2 = $base->dbQuery($sql);
		#echo $sql."<br><br><br>";die();
		if(!$rsj2->EOF)
		{			
			$tgl_janji = explode(" ",$rsj2->fields['tgl_janji']);
			$date_janji = explode("-",$tgl_janji[0]);
			$wkt_janji = explode(":",$tgl_janji[1]);
			$hrefx = "?mod=patient_admit&tipe=0&pid=".$rsj2->fields['pid']."&dsid=&did=".$rsj2->fields['did']."&doctor_id=".$rsj2->fields['doctor_id']
					. "&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rsj2->fields['peid']."&hcid=".$rsj2->fields['hcid']."&hrid=".$rsj2->fields['hrid']."&hbid=".$rsj2->fields['hbid']."&".MYSID;
			#echo $hrefx;
			die("<script language=\"javascript\">alert('Pasien ini adalah pasien perjanjian');window.location.replace('".$hrefx."');</script>");
		}
		/*---------- *********************** ----------*/
		
		
		// CHECKING opened kunjungan
		$sql = "SELECT 	MAX(regpid) 
				FROM 	regpatient 
				WHERE 	pid=".$rs->fields['pid']."
						AND is_inpatient='f' AND is_discharged='f'";
		$maxregpid = $base->dbGetOne($sql);
		
		$is_janji = ($this->get_var('is_janji')!='')?$this->get_var('is_janji'):'f';
		//if($this->get_var('goto_poli')=='yes' && $curr_inp!='t' && empty($maxregpid)) //tah didieu
		/*	die("<script language=\"javascript\">window.location.replace('?mod=patient_select_admit&pid={$rs->fields['pid']}&tipe=1&pop_jadwal=yes&is_janji=".$is_janji."&".MYSID."');</script>");*/
		//else
		//RIOOO[Thu Jan 21 11:57:19 WIT 2010]: Dirubah link nya, jadi langsung ke tampilan baru 
			die('<script language="javascript">
					window.location.replace(\'?mod=patient_ops_select_diagnosa&pid='.$rs->fields['pid'].'&page=identity&is_janji='.$is_janji.'&'.MYSID.'\');
				</script>');			
			/*die("<script language=\"javascript\">window.location.replace('?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&is_janji=".$is_janji."&".MYSID."');</script>");*/
      
      $this->Q['pid'] = $rs->fields['pid'];
      $this->Q['cmd'] = 'view_detail';
      return $this->sub_patient_detail($base);
    }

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

    if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="4">
                                        <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font></td></tr>');
	while (!$rs->EOF)
    {
		if($rs->fields['pid']!='')
			$curr_inp = $base->dbGetOne("SELECT DISTINCT is_inpatient FROM regpatient WHERE pid=".$rs->fields['pid']." AND is_inpatient='t'");
		$is_janji = ($this->get_var('is_janji')!='')?$this->get_var('is_janji'):'f';
		if($this->get_var('goto_poli')=='yes' && $curr_inp!='t') //tah didieu
			//$hrefx = "?mod=patient_select&cmd=view_detail&page=do_admit&pid={$rs->fields['pid']}&tipe=1&pop_jadwal=yes&is_janji=".$is_janji."&".MYSID."";
            $hrefx = "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&is_janji=".$is_janji."&".MYSID."";
		else
			$hrefx = "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&is_janji=".$is_janji."&".MYSID."";
		
		
		// KALO PERJANJIAN
		$sd = $ed = date("Y-m-d");
		$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,b.start_hour,b.end_hour
				FROM 	perjanjian a,doctor_schedule b
				WHERE 	a.dsid=b.dsid AND a.hcid is NULL
						AND date(a.tgl_janji) BETWEEN '".$sd."' AND '".$ed."'
						AND a.pid=".$rs->fields['pid'];
		$rsj = $base->dbQuery($sql);
		#echo $sql."<br><br><br>";
		if(!$rsj->EOF)
		{
			$tgl_janji = explode(" ",$rsj->fields['tgl_janji']);
			$date_janji = explode("-",$tgl_janji[0]);
			$wkt_janji = explode(":",$tgl_janji[1]);
			$is_janji = ($this->get_var('is_janji')!='')?$this->get_var('is_janji'):'f';
			$hrefx 	= "?mod=patient_admit&tipe=1&pid=".$rsj->fields['pid']."&dsid=".$rsj->fields['dsid']."&did=".$rsj->fields['did']."&doctor_id=".$rsj->fields['doctor_id']
					. "&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rsj->fields['peid']."&is_janji=".$is_janji."";
		}
		
      $tpl->assignDynamic('row', array(
        'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
                //'HREF'    => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
		'VOLDRM'    =>$rs->fields['old_rm'],
				'HREF'    => $hrefx,
                'VSEX'    => $this->get_sex_image($rs->fields['sex']),
        'NAMA'     => ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
        'NAMA2'     => ucwords($rs->fields['name_marga']),
        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
        'M_VSEX'   => $rs->fields['sex']=='m'?'male' : 'female',
        'V_AGE'    => $rs->fields['age'],
        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str1'],
        'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
		'PENJAMIN' => $this->get_firm_name($base,$rs->fields['ifirm_id']),
        'PILIH'    => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  // ============================= BEGIN PILIH PAKET TINDAKAN =========================== //

	/*
  function sub_ininpatient_select_2($base)/*{{{
  {
  	
	
		$type = $this->get_var('type', 'pid');
        $this->tpl =& $base->_get_tpl('patient_radiologi_form_isinpatient.html');
        $this->tpl->defineDynamicBlock(array('row_marathon', 'row_empty', 'row_name'));
        $pattern = $this->get_var('searchPattern', '');
        $grouped = $this->get_var('grouped', '');
				$satid = $this->get_var('satid');

        $linkalpha = array();
       
	   
	   	/*
	    if ($type == 'did') {
            $sql = 'SELECT '.
                        'did as id, name_formal as name, ' .
                        'LOWER(TRIM(both name_formal)) AS lowname ' .
                   'FROM '.
                        'department '.
                   'WHERE ' .
                        "dept_type='1' AND is_inactive='f' AND is_del='f' " .
                        (($pattern != '') ? "AND LOWER(name_formal) LIKE LOWER('%%$pattern%%') " : '') .
                        (($grouped != '') ? "AND substring(LOWER(TRIM(both name_formal)) from 1 for 1) = '$grouped' " : '') .
                   'ORDER BY '.
                        'lowname';

            $title = 'Nama Departemen';

            // SQL for extract first string.
            $sqlalpha = 'SELECT DISTINCT '.
                            "substring(LOWER(TRIM(both name_formal)) from 1 for 1) AS alpha ".
                        'FROM department '.
                        "WHERE dept_type='1' AND is_inactive='f' AND is_del='f' ".
                        'GROUP BY alpha ' .
                        'ORDER BY alpha';
        } else {
		
            $loggedPid = $_SESSION['userdata']->pid;
						
						 $addsql = $grouped == '' ? '': " AND substring(LOWER(TRIM(name_real)) FROM 1 FOR 1) = '$grouped' ";
            $sql = "SELECT DISTINCT 
                        (a.pid) as id,  a.name_real, a.name_real AS name,nrp,
                        LOWER(a.name_real) AS lowname 
												FROM person a
												WHERE a.pid != $loggedPid {$addsql} 
						".
						 (($pattern != '') ? "AND LOWER(a.name_real) LIKE LOWER('%%$pattern%%') " : '') . 
						 (($satid != '') ? "AND a.satid=".$satid : "")
						 ."
						 ORDER BY lowname";

            $title = 'Nama User';

            // SQL for extract first string.
            $sqlalpha = "SELECT DISTINCT substring(LOWER(a.name_real) from 1 for 1) AS alpha FROM person a
                         WHERE a.pid != $loggedPid 
                         GROUP BY alpha ORDER BY alpha";
											//	print_r($sql);
        }

	
        // Build navigation by alphabetic.
        $resalpha = $base->dbQuery($sqlalpha);
        while ($row = $resalpha->fetchRow()) {
            $linkalpha[] = sprintf('<a href="popup.php?mod=messages_popup&'.
                                        'cmd=browseRecipients&type=%s&grouped=%s&%s">'.
                                   '<font color="blue">%s</font>'.
                                   '</a>',
                                   $type, $row['alpha'], MYSID, strtoupper($row['alpha']));
        }
        $alphanav = implode("\n | \n", $linkalpha);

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
			$this->tpl->assign('NAVBAR',$l);
		}
		else 
			$this->tpl->assign('NAVBAR','');

        $vchkstart = $vchkend = 0;
        if (!$rs->EOF) {
            $this->tpl->assign('row_empty', '');
            foreach ($links as $link) {
                $nav .= $link . '&nbsp;&nbsp;';
            }

            $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));

            while(!$rs->EOF) {
                $this->tpl->assignDynamic('row_name', array(
                    'VID'       => $rs->fields['id'],
                    'VCHKNUM'   => $vchkend,
                    'VNAME'     => trim($rs->fields['name']),
                    'VNRP'      => $rs->fields['nrp'],
					'satid'			=>  $satid,
					'pattern'       =>	$pattern
                ));

                $this->tpl->parseConcatDynamic('row_name');
				$rs->moveNext();
                $vchkend++;
            }
        } else {
            $this->tpl->assign('row_name', '');
        }

        if ($type == 'pid') {
            $this->tpl->assign('row_marathon', '');
        } else {
            $this->tpl->assignDynamic('row_marathon', array(
                'VALL_EMPLOYES' => 'Semua Karyawan',
                'VALL_DOCTORS'  => 'Semua Dokter'
            ));
            $this->tpl->parseConcatDynamic('row_marathon');
        }
		
		/* begin : develop by haekal
		$sqs = "select satname, satid from satuan order by satname";
		$ss = $base->dbQuery($sqs);
		$satuan = $ss->getMenu2('satid', $satid, true, false, 0, 'class="textbox"');
		/* end : develop by haekal 

        $this->tpl->assign(array(
            'SID'               => MYSID,
            'ALPHANAV'          => $alphanav,
			'SEARCH_SATUAN'		=> 'Satuan',
			'SATUAN'			=> $satuan,
            'SEARCH_CAPTION'    => $type == 'did' ? 'Nama Departemen' : 'Nama User',            
            'VTITLE'            => $title,
            'VCHKSTART'         => $vchkstart,
            'VCHKEND'           => $vchkend,
            'NRP'    => 'NRP',
			'pattern'			=> $pattern,
			'satid'				=> $satid,
            'VTYPE'             => $type
        ));

    }
	
  
  
  
  }/*}}}*/

  function sub_isinpatient_select($base)/*{{{*/
  {
	$tpl=$base->_get_tpl('patient_radiologi_form_isinpatient.html');
 	$tpl->defineDynamicBlock('row');
		
	$sql="SELECT B.ptiid,B.tdkname FROM poly_tdk_sub A INNER JOIN poly_tdk_list B ON A.ptsid=B.ptsid
WHERE A.did=0";	
	$rs=$base->dbquery($sql);
	
	if($rs->EOF)
		$tpl->assign('row','Data Masih Kosong');
	else
	{
		while(!$rs->EOF)
		{
			
			$tpl->assignDynamic('row',array(
				'RSID'=>$rs->fields['ptiid'],
				'RADIO'=>$rs->fields['tdkname'],
				));
		
			$tpl->parseConcatDynamic('row');
			
			$rs->MoveNext();
			
		} // END OF WHILE
	
	} // END OF IF 1.	
	
	
	$tpl->assign(array(
		'Nama_Pasien'=>$base->getLang('Nama Pasien'),
		'Alamat'=>$base->getLang('alamat'),
		'No.Rekam_Medis'=>$base->getLang('No.Rekam Medis'),
		'Tutup'=>$base->getLang('Tutup'),
		'Paket Tindakan'=>$base->getLang('Paket Tindakan'),
		));	
 
 	$this->tpl=$tpl;
  
  }/*}}}*/
  /*
  function get_param_page($base)/*{{{
  {
 		$tpl=$base->_get_tpl('patient_radiologi_form_isinpatient.html');
 		$tpl->defineDynamicBlock('row');
		
		
		
 
 		$this->tpl=$tpl;
  }/*}}}*/

  function sub_act_set_isinpatient($base)/*{{{*/
  {
		$tipe=$this->get_var('tipe');
		$cmd=$this->get_var('cmd');
		$pid=$this->get_var('pid');
		$p = $this->get_var('p');
		$_SESSION['radiologi'] = $p;
		$url="?mod=patient_admit_radiologi&tipe=$tipe&cmd=admit_radiologi&pid=$pid&".MYSID;

		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		/*die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");*/
   }/*}}}*/

  // ============================= END PILIH PAKET TINDAKAN ============================ //

  function sub_patient_search($base)/*{{{*/
  {
  
    $this->sub_person_search($base);
    $this->tpl->assign('MOD','?mod=patient_search');
    //mode search bisa bermacam-macam tergantung dr link mana dijalankan
    $cmd = $this->Q['cmd'];
    if ($cmd == '') $cmd = 'view_detail';

    $this->tpl->assign('SEARCH',$base->getLang('Cari Pasien') . "<input type=hidden name=mod value='patient_search'>\r\n<input type=hidden name='cmd' value='$cmd'>");
  }/*}}}*/

  function sub_patient_search_medrec($base)/*{{{*/
  {
    $this->sub_person_search($base);
    $this->tpl->assign('MOD','?mod=patient_search_medrec');
    $this->tpl->assign('SEARCH',$base->getLang('Cari Pasien') . "<input type=hidden name=mod value='patient_search'>");
  }/*}}}*/

	function sub_menu_registrasi_pelayanan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub2.html");
		$tpl->Assign(array(
		  'SUBMODULENAME' => $this->modname));
		
		$tpl->defineDynamicBlock('lst');
		$menus = array(
					'No.RM'=> $base->getlang('No. RM'),
					//$base->Nama
					$base->getLang('Cari Pasien') => '?mod=patient_admission&' . MYSID,
					$base->getLang('Pasien Bebas') => '?mod=patient_select&pid=0&cmd=view_detail&' . MYSID,
					$base->getLang('MCU Pasien Perusahaan') => '?mod=mcu_perusahaan&cmd=list_registrasi_perusahaan&' . MYSID,
					);
		
		foreach ($menus as $k=>$v)
		{
		  $tpl->assignDynamic('lst',array(
			'AHREF' => $v,
			'TITLE' => $k));
		  $tpl->parseConcatDynamic('lst');
		}
		$this->tpl =& $tpl;
	}/*}}}*/
	
  function sub_search_to_admit($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('patient_search_admit.html');
	$dp = new dateparse;
	
    $tpl->assign(array(
          'AHREF'   => '?' . MYSID,
          'NAMA'    => $base->getLang('Nama'),
          'ALAMAT'  => $base->getLang('Alamat'),
		  'PASIEN_BEBAS'	=> $base->getLang('Pasien Luar'),
          'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
          'HIDDEN'  => "<input type=hidden name=mod value='patient_search_admission'><input type='hidden' name='cmd' value='admission'>",
          'TITLE'   => $base->getLang('Cari Pasien Untuk Reservasi Poliklinik'),
		  
		  'NO_RM'	=>	$this->get_var('pid'),
		  'VNAMA'	=>	$this->get_var('keyword1'),
		  'ORTU'	=>	$this->get_var('ortu'),
		  'VALM'	=>	$this->get_var('keyword2'),
		  'NOHP'	=>	$this->get_var('keyword3'),
		  'LHR'		=>	$this->get_var('date_birth'),
		  
		  'Nama_Ibu'			=>	$base->getLang('Nama Ibu'),
		  'No.HP'				=>	$base->getLang('No. HP'),
		  'Tgl.Lahir'			=>	$base->getLang('Tgl. Lahir'),
		  '(Contoh:21-12-1998)'	=>	$base->getLang('(Contoh:21-12-1998)'),
          //addd icep 050612
          'No.Tlp.Rumah'        =>  $base->getLang('No.Tlp.Rumah'),
          'PHCODE'	            =>	$this->get_var('ph_code'),
          'PHNR'	            =>	$this->get_var('ph_nr'),
	));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_patient($base)/*{{{*/
  {
    //funcgsi sama dengan add untuk class person
    die('Please use class: Person function: add_person');
    //$this->add_person($base);
    //tapi disini langsung di admission
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("patient_flow.html");
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_patient($base)/*{{{*/
  {
        $tpl = $base->_get_tpl("top_menu.html");
        //$tpl = $base->_get_tpl("patient_menu.html");
	$tpl->defineDynamicBlock('lst');
	$menus = array(
        $base->getLang('Pendaftaran') => array('registration.png', array(
          $base->getLang('Pasien Baru') => '?mod=person_add&'. MYSID,
          $base->getLang('Pasien Lama') => '?mod=patient_admission&'. MYSID,
          $base->getLang('Pasien Luar') => '?mod=patient_select&pid=0&cmd=view_detail&'. MYSID,
          )),
        $base->getLang('Pasien yg Sudah Daftar') => array('pasien_terdaftar.png','?mod=patient_inside&'. MYSID
          ),
	$base->getLang('Perjanjian') => array('perjanjian.png', array(
          $base->getLang('Reg. Pasien Perjanjian') => '?mod=perjanjian&'. MYSID,
          $base->getLang('Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian&is_inpatient=f&'. MYSID,
          $base->getLang('Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian&is_inpatient=t&'. MYSID,
		  //$base->getLang('Pasien Perjanjian Operasi') => '?mod=janji_operasi&'. MYSID,
          )),
	$base->getLang('Poliklinik') => array('poliklinik.png', array(
          $base->getLang('Daftar Antrian') => '?mod=poly_wait&'. MYSID,
          $base->getLang('Rekap Pasien') => '?mod=poly_rekap_patient&'. MYSID,
          )),
	);

    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

/*	
        $tpl->assign(array(
                    'SID'    => MYSID,
                    'BARU'   => $base->getLang('Pasien Baru'),
                    'REG'    => $base->getLang('Registrasi Pelayanan'),
                    'LIST'   => $base->getLang('Pasien yg Sudah Daftar'),
	      		'REG_JANJI'	=> $base->getLang('Reg. Pasien Perjanjian'),
			'PERJANJIAN'=>$base->getLang('Perjanjian'),
			'POLIKLINIK'=>$base->getLang('Poliklinik'),
			'Lihat Kamar'=>$base->getLang('Lihat Kamar'),
                    'BILL'   => $base->getLang('Billing'),
                    'LOOK'   => $base->getLang('Cari pasien'),
                    'CARI'   => '&nbsp; '.$base->getLang('Cari') . ' &nbsp;'
                    ));
*/
    $this->tpl =& $tpl;
  }/*}}}*/

  /** link dari hasil search pasien */
  function sub_pasien_select($base)/*{{{*/
  {  	
        $_SESSION['janji'] = '';
        unset($_SESSION['janji']);
    switch ($this->Q['cmd'])
    {
      case 'view_detail':
        $this->sub_patient_detail($base);
        break;
      default:
        $this->tpl = $base->getMessagePage('konteks tidak ada');
        break;
    }
  }/*}}}*/

  /** view patient data */
  function sub_patient_detail($base)/*{{{*/
  {  
   if($this->get_var('soap'))
	{
		$this->sub_person_detail_soap($base);//di person.inc
	}	
   else $this->sub_person_detail($base);//di person.inc
   $this->tpl->assign(array(
   	'Data_Medis'=> $base->getLang('data medis'),
	));
   //$this->tpl=$tpl;
  }/*}}}*/
  
  
  

  

    //============FORM ADD ADMIT PASIEN===========

  /** admit pasien */
  function sub_patient_admit($base)/*{{{*/
  {
  
    $upid = @intval($this->Q['pid']);
//echo $_SERVER["QUERY_STRING"];
    if (!$upid) $upid = $this->P['pid'];
    if ($upid == '')
    {
      //$this->tpl = $base->getMessagePage($base->getLang('Harap memilih pasien.'));
      header("Location:?mod=person_add&".MYSID);
      return;
    }

        $cek = $this->check_is_admitted($base,$upid);
        if ($cek != '')
        {
            $this->tpl = $cek;
            return;
        }
		
        /*$regpid = @intval($this->get_var('regpid'));
    		$pid = @intval($this->get_var('pid'));
		$var_be=$this->get_var('var_be',0);
		$page = $this->get_var('page');
        $va = $this->get_var('va');
        
        $param["regpid"] = $regpid;
        $param["pid"] = $pid;
        $param["var_be"] = $var_be;
        $param["page"] = $page;
        $param["va"] = $va;*/

    $tipe = $this->Q['tipe'];
    if (!$tipe) $tipe = $this->P['tipe'];
	$tipe = $this->get_var('tipe');

    switch ($tipe)
    {
      case 0:
        $this->sub_patient_admit_inap($base);
        break;
      case 1:
        $this->sub_patient_admit_jalan($base);
        //$param["tpl"] = $tpl;
        //$this->sub_patient_list_ops_select_diagnosa2($base, $param);
        break;
      case 2:
        $this->sub_patient_admit_ugd($base);
        break;
      default:
        $this->sub_patient_admit_jalan($base);
        break;
    }
    
  }/*}}}*/

  /** admit pasien rawat inap */
  function sub_patient_admit_inap($base)/*{{{*/
  {
    #$base->db->debug = true;
	// 19 September 
    $d = new DateParse();
    $upid = @intval($this->Q['pid']);
	$is_perj = $this->get_var('is_perj');	
    if ($upid == '') $upid = @intval($this->P['pid']);

    $tpl = $base->_get_tpl('patient_form_admit_inap.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }


        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$upid,'f', $is_perj), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');

    if($this->get_var('1') == 'iya'){
            $tpl->assign(array(
                                    'VIYAA' =>"CHECKED",
                                    'VTIDAK' =>"",
                                    
                                    ));
        }else{
            $tpl->assign(array(
                                    'VTIDAK' =>"CHECKED",
                                    'VIYAA' =>"",
                                    
                                    ));
        }

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 3){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }

    $sql = "SELECT * FROM person WHERE pid='$upid'";
    $rs = $base->dbquery($sql);

		if($rs->fields['sex']=='m' || $rs->fields['sex']=='l'){
            $tpl->assign('OBCHECK','checked');
			$tpl->assign('OBNONE','none');
		}else{
            $tpl->assign('OBCHECK','');
			$tpl->assign('OBNONE','');
        }
		
    //$sql = "SELECT class_name,hcid FROM hotel_class";
    //$rs2 = $base->dbquery($sql);

        $this->_fill_static_patient_admit($base,$tpl);
        $this->_fill_dynamic_patient_admit($base,$upid,$rs,$d,$tpl);
       
		    
        //khusus
        $tpl->assign('REGISTRASI',$base->getLang('REGISTRASI PASIEN RAWAT INAP'));

      $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $sql = "SELECT a.pid,a.name_real,b.short_id,b.ir_code FROM person a,emp b
            WHERE a.pid=b.pid AND a.is_doctor='t' AND a.is_dead='f' AND b.is_discharged='f' ORDER BY a.name_real";
    $rs = $base->dbquery($sql);
    $doctor_id = $this->get_var('doctor_id');

    $str = "<select name=\"doctor_id\" class=\"textbox\"><option></option>\r\n";
    while (!$rs->EOF)
    {
		if($doctor_id == $rs->fields['pid'])
      		$sel = "selected";
		else
			$sel = "";
	  
      $str .= "<option value=\"{$rs->fields['pid']}\" ".$sel.">{$rs->fields['short_id']} {$rs->fields['name_real']} {$rs->fields['ir_code']}</option>\r\n";
      $rs->moveNext();
    }
    $str .= "</select>\r\n";

        $tpl->assign('SELECT_DOCTOR',$str);
   $this->tpl = $tpl;
  }/*}}}*/
  
  /** admit pasien rawat jalan */
  //modif icep 15-3-12
  function sub_patient_admit_jalan($base)/*{{{aa*/
  {  	
  	//$base->db->debug = true;		
			
	$_SESSION['from']='';
	$d = new DateParse();
	$upid = @intval($this->Q['pid']);
	$pop_jadwal = $this->get_var('pop_jadwal');
	$phone_call = $this->get_var('phone_call');
	if ($upid == '') $upid = intval($this->P['pid']);

	$did = $this->get_var('did');
	$dsid = $this->get_var('dsid');
	$is_perj = $this->get_var('is_perj', 'f');
	if($this->get_var('peid')!='') $is_perj = 't';

	$tpl = $base->_get_tpl('patient_form_admit_jalan.html');
	$tpl->assign('ERR_MSG','');
	if ($this->page_msg != ''){
		$tpl->assign('ERR_MSG', $this->page_msg);
	}
	
	$tpl->assign('LIHAT_JADWAL_DOKTER',$base->getLang('Pilih Jadwal Dokter'));
	$tpl->assign('PHONE_CALL_DOKTER',$base->getLang('On Call Doctor'));
	//admit menu
	$tpl->Assign('ADMIT', $this->_get_admit_menu($base,$upid,'f',$is_perj), 'template');
	//medis menu
	$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
    //modif icep 15-3-12
	if($this->get_var('rujukan') == 1){
		$tpl->assign(array(
				'VRUJUK_DALAM' =>'checked="checked"',
				'VRUJUK_LUAR' =>"",
				'VRUJUK_SENDIRI' =>""
	));
	}elseif($this->get_var('rujukan') == 2){
			$tpl->assign(array(
				'VRUJUK_DALAM' =>"",
                'VRUJUK_LUAR' =>'checked="checked"',
				'VRUJUK_SENDIRI' =>""
	));
    }elseif($this->get_var('rujukan') == 3){
			$tpl->assign(array(
				'VRUJUK_LUAR' =>"",
				'VRUJUK_DALAM' =>"",
				'VRUJUK_SENDIRI' =>'checked="checked"',
	));
	}else{
			$tpl->assign(array(
				'VRUJUK_LUAR' =>"",
				'VRUJUK_DALAM' =>"",
				'VRUJUK_SENDIRI' =>""
				));
	}
    //cek icep
    //die($this->get_var('rujukan'));
    	$sql = "SELECT * FROM person WHERE pid='$upid'";
    	$rs = $base->dbquery($sql);
		
    	$this->_fill_static_patient_admit($base,$tpl);
    	$this->_fill_dynamic_patient_admit($base,$upid,$rs,$d,$tpl);


    	//khusus
    	$tpl->assign('REGISTRASI',$base->getLang('REGISTRASI PASIEN RAWAT JALAN'));

    	$sql = "SELECT a.nama,a.pid FROM list_dokter a";
    	$rs = $base->dbquery($sql);
    	$tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    	$reload_str = "onChange=\"window.location.replace('?mod=patient_admit&tipe=1&pid={$upid}&did='+did.options[did.selectedIndex].value+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";

    	$d = @intval($this->get_var('d',date('j')));
    	$m = @intval($this->get_var('m',date('m')));
    	$y = @intval($this->get_var('y',date('Y')));
		//echo $this->get_var('h').' - '.$this->get_var('i');
		$h   = $this->get_var('h');
		$ii   = $this->get_var('i');
		
		if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    	else $tstamp = time();

    	$tgls = "<select name=\"d\" class=\"textbox\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"m\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    	$tpl->Assign('VTGLREG',$tgls);


    	$sql = "SELECT name_formal,did FROM department WHERE (is_sub_dept='t' OR dept_type = '0')";
    	$rs2 = $base->dbquery($sql);

    	//default deptid yang ada
    	//$defdid = $rs2->fields['did'];
    	$defdid = '';
    	if ($did == '') $did = $defdid;
    		$did = @intval($did);

        //Utk link lihat dokter
        $dates = getdate($tstamp);
        $numday = $dates['wday'];
        $tpl->assign(array(
                'DAY'       =>  $d,
                'MONTH'   =>    $m,
				//'H' =>$h,
				//'I' =>$ii,
                'MM'=>$m,
                'DD'=>$d,
                'YY'=>$y,
                'DDID'=>$this->get_var('did'),
                'YEAR'    =>    $y,
                'DID'       =>  $did,
                'PID'       =>  $upid,
                'VPAYB'=> 'checked',
                'VNUMDAY'   =>  $numday
                ));

    $tpl->assign(array(
          'JUMLAH_ANTRI'   => $base->getLang('Jumlah Antrian').' : ',
          'SELECT'          => $rs2->getMenu2('did',$did,true,false,0,"class=\"textbox\" $reload_str ")));

    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\" >\r\n";

	
    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";
        $strs .= "<option></option>";
	// Dadan : normal tu maksudnya on call tapi tarifnya normal
	if($phone_call!='yes' && $phone_call!='normal') 
    foreach ($sesi as $k=>$v)
    {		
      if ($dsid != '')
      {
        $v['selected'] = '';
        if ($dsid == $v['dsid'])
        {
          $v['selected'] = 'selected';
        }
      }
	  
	  //var_dump($v['jadwal']);
	  
      $jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
      $jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
      $strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
      if ($v['selected'] != '')
      {
        $dsid = $v['dsid'];
        $jml_antri = $v['jml'] . ' <font color=red>'. $v['status'].'</font>';
        $doctor_id = $v['doctor_id'];
      }
      if ($i == 0)
      {
        $default_antrian = $v['jml'];
        $default_doctor_id = $v['doctor_id'];
      }
      $i++;
    }
    $strs  .= "</select>\r\n";

    $jstr  .= "</script>\r\n";
	
    // Get queue count for current doctor's schedule.
    $queued = false;
	
    if (!empty($dsid)) {
        $reg_date = date("Y-m-d",mktime(0,0,0,date($m),date($d),date($y)));

        $sql = 'SELECT '.
                    'COUNT(peid) '.
               'FROM '.
                    'perjanjian '.
               'WHERE '.
                    "DATE(tgl_janji) = DATE('$reg_date') AND ".
                    "dsid = $dsid";
        $jml_antri = $base->dbgetOne($sql);

        $sql = "SELECT 	COUNT(1) 
               	FROM 	regpatient 
               	WHERE 	DATE(reg_date) = DATE('$reg_date') 
						AND dsid = ".$dsid."
				   		AND is_discharged='f'
						";
        $jml_antri += $base->dbgetOne($sql);

        $sql = 'SELECT urutan '.
               'FROM perjanjian '.
               'WHERE '.
                    "DATE(tgl_janji) = DATE('$reg_date') AND ".
                    "pid = $upid AND ".
                    "dsid = $dsid";

        #print $sql;
        $res = $base->dbQuery($sql);
        if (!$res->EOF) {
            $nourut = $res->fields['urutan'];
            $queued = true;
        }
		
        //$nourut = ((int) $base->dbGetOne($sql)) + 1;				
		$jmasuk = $this->add_zero($this->get_var('h'),2).":".$this->add_zero($this->get_var('i'),2);
		//$nourut = $this->curr_slot_time($base,$dsid,$jmasuk);
		
		$sqn2 = "SELECT MAX(urutan) AS max_urut 
				FROM regpatient 
				WHERE DATE(reg_date) = DATE('".$reg_date."') AND dsid = ".$dsid;
		$max_urutan = ((int) $base->dbGetOne($sqn2));
				
		$sqn = "select maks_pasien_perjanjian 
				from doctor_schedule where dsid=".$dsid;
		$rn = $base->dbQuery($sqn);
		if($max_urutan >= @intval($rn->fields['maks_pasien_perjanjian'])) 
		{
			$nourut = $max_urutan + 1;
		}
		else
		{
			$nourut = @intval($rn->fields['maks_pasien_perjanjian']) + 1;
		}		
		//$nourut =
    }
		
    #print $nourut;
    #$nourut =  ($queued) ? $nourut : 1;
    if (($jml_antri == "?") && ($default_antrian != "?"))
    {
      $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
      #$nourut = ($queued) ? $nourut : intval($default_antrian) + 1;
    }
    elseif ($jml_antri != "?")
    {
      #$nourut =  ($queued) ? $nourut : $jml_antri + 1;
      $jml_antri = "<strong>$jml_antri</strong> pasien";
    }

    if ($jml_antri == "?")
    {
      $jml_antri = '[<strong>'.$base->getLang('jadwal tidak terdaftar').'</strong>]';
    }

    // Pasien Perjanjian.
    if(($peid = $this->get_var('peid', null)) !== null) {
        $sql_janji = "SELECT urutan, tgl_janji, dsid, doc_change FROM perjanjian WHERE peid=$peid";
        #print $sql_janji;
        $res = $base->dbQuery($sql_janji);
	$default_doc_change = $res->fields['doc_change'];

		$vtgl_janji = $res->fields['tgl_janji'];
		//$vtgl_janji = explode(' ',$res->fields['tgl_janji']);
		//$vtgl_janji = explode(':',$vtgl_janji[1]);
        if (!$res->EOF) {
            #$nourut = $res->fields['urutan'];
			$pnourut = $res->fields['urutan'];
            $sql_janji = 'SELECT '.
                            'MAX(urutan) AS antrian '.
                         'FROM '.
                            'perjanjian '.
                         'WHERE '.
                            'dsid = '. $res->fields['dsid'] . ' AND '.
                            "DATE(tgl_janji) = DATE('". $res->fields['tgl_janji'] ."')";
            $res = $base->dbQuery($sql_janji);
            //$jml_antri = $res->fields['antrian'];
        }
    }

    if ($doctor_id == '') $doctor_id = $default_doctor_id;
	if ($phone_call=='yes' || $phone_call=='normal') $doctor_id = @intval($this->get_var('doctor_id'));

    $sql_doc = "SELECT b.pid,b.name_real,c.ir_code,c.short_id
            FROM
              person b,emp c,doctor_dept d
            WHERE
              b.is_doctor='t' AND b.pid=c.pid AND
              c.is_discharged='f' AND b.is_dead='f' AND c.empid=d.empid AND
              d.did='$did'";

		$rs = $base->dbquery($sql_doc);
		$str  = "<select name=\"doctor_id\" class=\"textbox\" >";
		$str .= "<option></option>";

		$y	= @intval($this->get_var('y'));
		$m	= @intval($this->get_var('m'));
		$d	= @intval($this->get_var('d'));
		$doc_id = @intval($this->get_var('doctor_id'));
		$dsid = @intval($this->get_var('dsid'));

    while (!$rs->EOF)
    {
      $sel = '';
      if ($rs->fields['pid'] == $doctor_id) $sel = 'selected';
      $str .= "<option value=\"{$rs->fields['pid']}\" $sel>".$rs->fields['short_id'] .' '. $rs->fields['name_real'] . ' ' . $rs->fields['ir_code'] . "</option>\r\n";
      $rs->moveNext();
    }
    $str  .= "</select>\r\n";

        //cek jadwal sebelumnya berdasarkan tanggal dan jam
        /*$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
                             where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m'
                                                 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                                                 and (select EXTRACT(year from mulai))='$y'
                                                 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";*/
	$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
                where a.pid='$doc_id' and b.dsid='$dsid' and 
			now() between mulai and akhir";
        $rs_cek = $base->dbquery($sql);
        $id_dok = $rs_cek->fields['pid'];
        $str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "".$base->getLang('Dokter sedang berhalangan')."": '';

				$rs_pid_change = $base->dbGetOne("select x.pid_change from doctor_unschedule x where x.pid = '$doc_id' and now() between x.mulai and x.akhir");
				$add_sql_doc_cad = ($rs_pid_change==0) ? " and a.pid in (select y.pid from list_dokter y, doctor_dept z where y.empid=z.empid and y.is_discharged='f' AND y.is_dead='f' and z.did = '$did')" : " and a.pid = $rs_pid_change";
				
        // menampilkan dokter cadangan
        $sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b 
												where a.empid=b.empid and a.is_discharged='f' AND a.is_dead='f' and a.pid !='$doc_id'
															$add_sql_doc_cad
												GROUP BY a.nama,a.pid 
												ORDER BY UPPER(a.nama)";
				#echo '<pre>'.$sql_doc_cad.'</pre>';
				$rs= $base->dbquery($sql_doc_cad);
				$doc_cad = $this->get_var('doc_cad', $default_doc_change);
				$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'class="textbox"');
				$dsid_cad = $this->get_var('dsid_cad');
		
        $dok_backup = ($str_doc !='' )?     "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">".$base->getLang('Dokter Pengganti')."</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."<input type=\"hidden\" name=\"dsid_cad\" value=\"".$dsid_cad."\"></td></tr>": "";

        $tpl->assign(array(
			'DISABLE_DOCTOR'	=> ($str_doc !='')? 'true':'false',
			'CEK_DOK'			=> $str_doc,
			'DOC_CADANGAN'		=> $dok_backup,
			'VDOKTER' 			=> $str,
			'DDOCTOR_ID'		=> ($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
			'DDSID'				=> ($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid'),
			'SESI'    			=> $jstr . $strs,
			//'NOURUT'    		=> $nourut,
			'VANTRI'  			=> $jml_antri,
			'IS_PERJ'			=> $is_perj,
			'IS_PHONE'			=> ($phone_call=='yes')?'t':'f',
			'vpeid'				=>	$this->get_var('peid'),
      ));
	  
    //no. panggil & waktu masuk pasien
    $sql = "SELECT a.start_hour,a.end_hour FROM doctor_schedule a WHERE a.dsid='$dsid'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $js = intval($rs->fields['start_hour']);
      $je = intval($rs->fields['end_hour']);
      $jd = ($je-$js) * 60;
      $bg = $base->kcfg['lama_periksa'];
    }

    $masuk_h = $this->get_var('h');
	$masuk_i = $this->get_var('i');
		
	$overload = $this->get_var('overload');
	if($masuk_h!='' && $masuk_i!='')
	{
		$jam_masuk_info = "".$base->getLang('Jam Periksa')." = ". $this->add_zero($masuk_h,2) .":". $this->add_zero($masuk_i,2);
		$jam_masuk = date("H",mktime($masuk_h,$masuk_i,0,date('m'),date('d'),date('Y')));
		if($jam_masuk >= 8 && $jam_masuk <= 20) // pagi
		{
			$select_pagi = "SELECTED";
			$select_sore = "";
		}
		else 
		{
			$select_pagi = "";
			$select_sore = "SELECTED";
		}
		
		if($overload=='yes')
		{
			$kelebihan = "".$base->getLang('Jam Masuk Pasien Melebihi Jam Praktek Dokter')." !";
		}
	}
	else 
	{
		$jam_masuk_info = "".$base->getLang('Jam Periksa')." = ". $this->add_zero(date('H'),2) .":". $this->add_zero(date('i'),2);
		$jam_masuk = date("H",mktime(date('H'),date('i'),0,date('m'),date('d'),date('Y')));
		if($jam_masuk >= 8 && $jam_masuk <= 20) // pagi
		{
			$select_pagi = "SELECTED";
			$select_sore = "";
		}
		else 
		{
			$select_pagi = "";
			$select_sore = "SELECTED";
		}
	}
	
	if($pop_jadwal=='yes')
	{
		$go_pop_jadwal = "popFullScreen('?mod=lihat_jadwal_dokter&pid=".$upid."&currYear=".date('Y')."&currMonth=".date('m')."&currDay=".date('d')."&is_perj=".$is_perj."&from=jalan&".MYSID."');";
	}
		
    $tpl->Assign(array(
		'JAM_MASUK'			=> $jam_masuk_info,
		'SELECT_PAGI'		=> $select_pagi,
		'SELECT_SORE'		=> $select_sore,
		'VOVERLOAD'			=> $kelebihan,
		'AUTO_POP_JADWAL'	=> $go_pop_jadwal,				
	));
		
		// PARSING jadwal antrian, urutan
		// DON'T TRY THIS AT HOME					
		$this->_parsing_antrian($base, &$no_urut, &$jamToPrint, $dsid, $m, $d, $y, &$h, &$ii, $did, $numday, $doc_id);
		// DON'T TRY THIS AT HOME
		// PARSING jadwal antrian, urutan
		
        /* ADD script 05 Oktober 2010 
           nomor urut disesuaikan dengan jum patient yg telah ada di daftar antrian
        */
  
        $no_urut_sequence = $base->dbGetOne("SELECT COUNT(*) FROM regpatient_sequence WHERE doc_id=$doc_id AND is_perjanjian='f' AND date(reg_date) =date(now())");		
      		
		$nopang = $this->get_var('no_panggil');
		$tpl->assign(array(
			'VANTRI'	=> $jumlah_antrian,
			//'NOURUT'	=> $no_urut, // OLD
            'NOURUT'	=> $no_urut_sequence+1,
			'JAM_MASUK'	=> $jamToPrint,
			'Paket'		=> $base->getLang('Paket'),	
			'H'					=> $h,
			'I'					=> $ii,		
		));
        $this->tpl = $tpl;
        //return $tpl;
  }/*}}}*/
  
  function _parsing_antrian($base, $no_urut, $jamToPrint, $dsid, $m, $d, $y, $h, $ii, $did, $numday, $doc_id)/*{{{*/
  {
		if($this->get_var('dsid')!='')
		{
			// start : check perjanjian apa bukan
			if(($peid = $this->get_var('peid', null)) !== null) // perjanjian
			{				
				$swb = "SELECT a.dwbid, date_part('hour', a.date_work) as hour
							   , date_part('minute', a.date_work) as minute
							   , b.spare_time, b.start_hour, b.start_minute
							   , b.end_hour, b.end_minute, a.is_break
						FROM doctor_work_begin a
							 RIGHT JOIN doctor_schedule b ON b.dsid=a.dsid
										AND date(a.date_work)=date(now())
						WHERE b.weekday=".date('w')." AND b.dsid=$dsid";
				$wb = $base->dbQuery($swb);
				
				// ------------------------------------------------------ //
				// check ntar jika jadwal tidak ada, sementara lewat dulu //
				// ------------------------------------------------------ //
				
				$durasi = $wb->fields['spare_time'];
				$awal_jam_kerja = $rs->fields['start_hour'];
				$akhir_jam_kerja = $rs->fields['end_hour'] + $this->toleransi_jadwal;
				$awal_menit_kerja = $rs->fields['start_minute'];
				$akhir_menit_kerja = $rs->fields['end_minute'];
				$waktu_awal = mktime($awal_jam_kerja,$awal_menit_kerja,0,$m,$d,$y);
				$waktu_akhir = mktime($akhir_jam_kerja,$akhir_menit_kerja,0,$m,$d,$y);
				
				// start : check dokter apa sudak mulai kerja
				if($wb->fields['dwbid']==NULL) // dokter belum mulai kerja
				{									
					$swb = "SELECT 	a.name_real,b.* 
							FROM 	person a, doctor_schedule b 
							WHERE 	a.pid=b.pid 
									AND b.pid=".$doc_id." AND b.did=".$did." AND b.weekday=".$numday."
									AND b.dsid=".$dsid;
					$wb = $base->dbQuery($swb);
					
					$durasi = $wb->fields['spare_time'];
					
					//kalau durasi kosong
					if($durasi <=0) $durasi=10;
					
					$awal_jam_kerja = $wb->fields['start_hour'];
					$akhir_jam_kerja = $wb->fields['end_hour'] + $this->toleransi_jadwal;
					$awal_menit_kerja = $wb->fields['start_minute'];
					$akhir_menit_kerja = $wb->fields['end_minute'];
					$waktu_awal = mktime($awal_jam_kerja,$awal_menit_kerja,0,$m,$d,$y);
					$waktu_akhir = mktime($akhir_jam_kerja,$akhir_menit_kerja,0,$m,$d,$y);
					
					$waktu_janji = $h.':'.$ii;
					$wjanji = mktime($h,$ii,0,$m,$d,$y);
					$menit = $awal_menit_kerja;
					$tambah_menit = 0;
					$waktu_berikut = 0;
					$no = 1;
					while($waktu_berikut < $waktu_akhir)
					{
						$waktu_berikut = mktime($awal_jam_kerja,$menit+$tambah_menit,0,$m,$d,$y);
						$sampai_waktu = mktime($awal_jam_kerja,$menit+$tambah_menit+$durasi,0-1,$m,$d,$y);						
						$waktu_yg_dipakai = date('H:i',$waktu_berikut);						
												
						if($waktu_berikut==$wjanji) 
						{
							$no_urut = $no; // no urut
							$jamToPrint = $waktu_yg_dipakai; // jadwal
							break;
						}
						
						$tambah_menit += $durasi;
						$no++;
					}
				}
				else // dokter sudah mulai kerja
				{				
					$sq2 = "SELECT urutan, reg_date 
							FROM regpatient_sequence 
							WHERE regpid=$peid AND is_perjanjian='t' AND DATE(reg_date)=DATE(now())
									AND dsid=$dsid AND did=$did AND doc_id=$doc_id";
					$r2 = $base->dbQuery($sq2);					
					$reg_date = explode(' ', $r2->fields['reg_date']);
					$reg_date = explode(':', $reg_date[1]);
					$r2->fields['reg_date'] = $reg_date[0].':'.$reg_date[1];								
					$no_urut = $r2->fields['urutan']; // no urut						
					$jamToPrint = $r2->fields['reg_date']; // jadwal
				}
			}
			else // walk in
			{							
				$swb = "SELECT a.dwbid, date_part('hour', a.date_work) as hour
							   , date_part('minute', a.date_work) as minute
							   , b.spare_time, b.start_hour, b.start_minute
							   , b.end_hour, b.end_minute, a.is_break
						FROM doctor_work_begin a
							 RIGHT JOIN doctor_schedule b ON b.dsid=a.dsid
										AND date(a.date_work)=date(now())
						WHERE b.weekday=".date('w')." AND b.dsid=$dsid";
				$wb = $base->dbQuery($swb);
				#echo '<pre>'.$swb.'</pre>';
				// ------------------------------------------------------ //
				// check ntar jika jadwal tidak ada, sementara lewat dulu //
				// ------------------------------------------------------ //
				
				$durasi = $wb->fields['spare_time'];
				
				//kalau durasi kosong
				if($durasi<=0) $durasi = 10;
				
				$awal_jam_kerja = $wb->fields['start_hour'];
				$akhir_jam_kerja = $wb->fields['end_hour'] + $this->toleransi_jadwal;
				$awal_menit_kerja = $wb->fields['start_minute'];
				$akhir_menit_kerja = $wb->fields['end_minute'];
				$waktu_awal = mktime($awal_jam_kerja,$awal_menit_kerja,0,$m,$d,$y);
				$waktu_akhir = mktime($akhir_jam_kerja,$akhir_menit_kerja,0,$m,$d,$y);
				#echo date('H:i').'<br><br>';
				// start : check dokter apa sudak mulai kerja
				#if($wb->fields['dwbid']==NULL)
				#{
				
					$menit = $awal_menit_kerja;
					$tambah_menit = 0;
					$waktu_berikut = 0;
					$no = 1;
					//--------------------
							$sqc = "
									SELECT *, date_part('hour', x.reg_date) as jam
       										, date_part('minutes', x.reg_date) as menit 
									FROM (
									SELECT a.reg_date, a.dsid, a.urutan
									FROM regpatient_sequence a
										 INNER JOIN regpatient b ON b.regpid=a.regpid
															   AND b.is_inpatient='f'
															   AND b.is_discharged='f'
															   AND a.is_perjanjian='f'
															   AND b.dsid IS NOT NULL
									UNION ALL
									SELECT a.reg_date, a.dsid, a.urutan
									FROM regpatient_sequence a
										 INNER JOIN perjanjian b ON b.peid=a.regpid
															   AND a.is_perjanjian='t'
										 ) x
									WHERE x.dsid=$dsid AND DATE(x.reg_date)=DATE(now())
									ORDER BY x.urutan DESC";#echo "<pre>".$sqc."</pre><br>";
							$rc = $base->dbQuery($sqc);
					//--------------------
					while($waktu_berikut < $waktu_akhir)
					{
						$waktu_berikut = mktime($awal_jam_kerja,$menit+$tambah_menit,0,$m,$d,$y);
						#echo "waktu berikut : ".$waktu_berikut." waktu akhir : ".$waktu_akhir." ".date("Y-m-d h:i",$waktu_akhir)."<br>";
						$sampai_waktu = mktime($awal_jam_kerja,$menit+$tambah_menit+$durasi,0-1,$m,$d,$y);						
						$waktu_yg_dipakai = date('H:i',$waktu_berikut);
						
						$nd = getdate();
						$waktu_sekarang = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);						
						if($waktu_berikut > $waktu_sekarang) // waktunya sudah lewat
						{	#echo date("Y-m-d h:i",$waktu_berikut)."<br>";
							$rc->moveFirst();
							if($rc->EOF)
							{
								$h = date('H', $waktu_berikut);
								$ii = date('i', $waktu_berikut);													
								$no_urut = $no; // no urut
								$jamToPrint = $waktu_yg_dipakai; // jadwal 
								break;
							}
							else
							{
								$xno = $rc->fields['urutan']+1;
								$jam_stat = $rc->fields['jam'];
								$menit_stat = $rc->fields['menit'];
								$ada_kosong = false;

/*								while(!$rc->EOF)
								{
									echo $xno.' => '.$rc->fields['urutan'].'<br><br>';
									if($xno != $rc->fields['urutan'])
									{
										$sqc2 = "
												SELECT date_part('hour', x.reg_date) as jam
       													, date_part('minutes', x.reg_date) as menit 
												FROM (
												SELECT a.reg_date, a.dsid, a.urutan
												FROM regpatient_sequence a
													 INNER JOIN regpatient b ON b.regpid=a.regpid
																		   AND b.is_inpatient='f'
																		   AND b.is_discharged='f'
																		   AND a.is_perjanjian='f'
																		   AND b.dsid IS NOT NULL
												UNION ALL
												SELECT a.reg_date, a.dsid, a.urutan
												FROM regpatient_sequence a
													 INNER JOIN perjanjian b ON b.peid=a.regpid
																		   AND a.is_perjanjian='t'
													 ) x
												WHERE x.dsid=$dsid AND DATE(x.reg_date)=DATE(now())
													  AND x.urutan=".(@intval($xno) - 1);
										$rc2 = $base->dbQuery($sqc2);
										if(!$rc2->EOF) {
											$ada_kosong = true;
											$h = date('H', mktime(@intval($rc2->fields['jam']),@intval($rc2->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year']));
											$ii = date('i', mktime(@intval($rc2->fields['jam']),@intval($rc2->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year']));
											#echo "jam   :".$rc2->fields['jam']."<br>";
											#echo "menit :".$rc2->fields['menit']."<br>";
											#echo "mon   :".$rc2->fields['mon']."<br>";
											#echo "mday  :".$rc2->fields['mday']."<br><br>";
											$jamToPrint = date('H:i', mktime(@intval($rc2->fields['jam']),@intval($rc2->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year'])); // jadwal 
										}
										#$no_urut = $xno; // no urut
										#break;
									}
									$xno++;			#echo $xno."<br>";
									$no_urut = $xno; // no urut
									$rc->moveNext();
								}
*/								
								if($ada_kosong==false)
								{
									$sqc3 = "
												SELECT date_part('hour', x.reg_date) as jam
       													, date_part('minutes', x.reg_date) as menit 
												FROM (
												SELECT a.reg_date, a.dsid, a.urutan
												FROM regpatient_sequence a
													 INNER JOIN regpatient b ON b.regpid=a.regpid
																		   AND b.is_inpatient='f'
																		   AND b.is_discharged='f'
																		   AND a.is_perjanjian='f'
																		   AND b.dsid IS NOT NULL
												UNION ALL
												SELECT a.reg_date, a.dsid, a.urutan
												FROM regpatient_sequence a
													 INNER JOIN perjanjian b ON b.peid=a.regpid
																		   AND a.is_perjanjian='t'
													 ) x
												WHERE x.dsid=$dsid AND DATE(x.reg_date)=DATE(now())
													  AND x.urutan=".(@intval($xno) - 1);
										$rc3 = $base->dbQuery($sqc3);
										if(!$rc3->EOF) {
											$h = date('H', mktime(@intval($rc3->fields['jam']),@intval($rc3->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year']));
											$ii = date('i', mktime(@intval($rc3->fields['jam']),@intval($rc3->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year']));
											$jamToPrint = date('H:i', mktime(@intval($rc3->fields['jam']),@intval($rc3->fields['menit'])+$durasi,0,$nd['mon'],$nd['mday'],$nd['year'])); // jadwal 
											#echo 'luar : '.$xno.' => '.$jamToPrint.'<br><br>';
										}
									$no_urut = $xno; // no urut
								}
							}//end of else > if($rc->EOF)
						}// end of if($waktu_berikut > $waktu_sekarang)					
						$tambah_menit += $durasi;
						$no++;
					}// end of while($waktu_berikut < $waktu_akhir)
				#}
				#else
				#{
				#	echo 'sudah kerja';
				#}
				// end : check dokter apa sudak mulai kerja
			}
			// end : check perjanjian apa bukan
		}
		else // no antrian : pasien on call doctor
		{			
			$no_urut = 0;			
		}
  }/*}}}*/

  /** admit pasien UGD */
  function sub_patient_admit_ugd($base)/*{{{*/
  {
        //$this->tpl = $base->getMessagePage('notyet');

  }/*}}}*/


    //============FORM EDIT ADMIT PASIEN===========

  /** edit admit pasien, ID based on regpid */
  function sub_patient_edit_admit($base)/*{{{*/
  {
    $regpid = $this->Q['regpid'];
    if (!$regpid) $regpid = $this->P['regpid'];
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Harap memilih kunjungan.'));
      return;
    }
    $regpid = @intval($regpid);

    $tipe = $this->get_admit_type($base,$regpid);

    switch ($tipe)
    {
      case 0:
        $this->sub_patient_edit_admit_inap($base);
        break;
      case 1:
        $this->sub_patient_edit_admit_jalan($base);
        break;
      case 2:
        $this->sub_patient_edit_admit_ugd($base);
        break;
      default:
                $this->tpl = $base->getMessagePage($base->getLang('Tipe kedatangan pasien tidak diketahui.'));
                return;
    }
  }/*}}}*/

  /** edit admit pasien rawat inap */
  function sub_patient_edit_admit_inap($base)/*{{{*/
  {
    $d = new DateParse();
    $regpid = $this->Q['regpid'];
	$is_perj = $this->get_var('is_perj');
    if (!$regpid) $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);

    $tpl = $base->_get_tpl('patient_form_admit_inap.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }


    $sql = "SELECT * FROM vregpatient WHERE regpid='$regpid'";
    $rs = $base->dbquery($sql);

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$rs->fields['pid'],'f',$is_perj), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,$regpid), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }

    $sql = "SELECT class_name,hcid FROM hotel_class";
    $rs2 = $base->dbquery($sql);
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

        $this->_fill_static_patient_admit($base,$tpl);

    $tpl->assign(array(
		'PILIH PAKET'=>$base->getlang('PILIH PAKET'),
                'REGPID'       => $regpid,
        'REGISTRASI'   => $base->getLang('EDIT REGISTRASI PASIEN RAWAT INAP'),
        'NOTYET'       => $this->get_medical_record_id($regpid),
        'VTGLREG'       => $d->dbtstamp2string($rs->fields['reg_date']),
        'PID'          => $rs->fields['pid'],
        'VNAMA_PASIEN'    => $rs->fields['name_real'] . ($rs->fields['name_marga'] ? " , {$rs->fields['name_marga']}" : ""),
        'VNAMA_KELUARGA'    => $rs->fields['name_family'],
        'VBIRTH'    => $d->isodate2string($rs->fields['date_birth']),
        'VJK'    => $this->get_sex($rs->fields['sex']),
        'VALAMAT_RUMAH'    => $rs->fields['addr_str'],
                'CLNAME'          => $rs->fields['class_name'],
        'SELECT_KELAS'    => '',
        //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$rs->fields['hcid'],false,false,0,'class="textbox"'),
        'SELECT_DOCTOR'   => $rs->fields['nama_dokter'],
        'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Pindah Kamar Rawat'),
        'NOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
        'HBID' => $rs->fields['hbid'],
        'VBED_NR' => $rs->fields['bed_nr'],
        'VROOM_NR' => $rs->fields['room_prefix'] .' '. $rs->fields['room_nr'],
        'VRUJUK' => $rs->fields['referrer_dr'],
        'VDIAG' => $rs->fields['referrer_diagnosis'],
        'VASURANSI' => $rs->fields['insurance_class_nr'],
        'VTERAPI' => $rs->fields['referrer_recom_therapy'],
        'VNOTE' => $rs->fields['referrer_notes'],
        'VPAYA' => ($rs->fields['financial_class_nr'] == '1') ? 'checked' : '',
        'VPAYP' => ($rs->fields['financial_class_nr'] == '2') ? 'checked' : '',
        'VPAYB' => ($rs->fields['financial_class_nr'] == '3') ? 'checked' : ''
        ));

    $this->tpl = $tpl;
  }/*}}}*/

  /** edit admit pasien rawat jalan *//*dikerjakan ntar lebih lanjut
  function sub_patient_edit_admit_jalan($base)/*{{{*/
/*  {
    $d = new DateParse();
    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $tpl = $base->_get_tpl('patient_form_admit_jalan.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }

    $tpl->assign('LIHAT_JADWAL_DOKTER','Lihat Jadwal Dokter');

    $sql = "SELECT * FROM vregpatient_jalan WHERE regpid='$regpid'";
    $rs = $base->dbquery($sql);

    $upid = $rs->fields['pid'];
    $did  = $rs->fields['current_dept_nr'];

    $dsid = $this->get_var('dsid');

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,$regpid), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }

    $tpl->assign(array(
                        'REGISTRASI'=>$base->getLang('EDIT REGISTRASI PASIEN RAWAT JALAN'),
                        'NOREG'=>$base->getLang('No.Registrasi'),
                        'NORM'=>$base->getLang('No. Rekam Medis'),
                        'NAMA_PASIEN'=>$base->getLang('Nama Pasien'),
                        'NAMA_KELUARGA'=>$base->getLang('Nama Keluarga'),
                        'BIRTH'=>$base->getLang('Tanggal Lahir'),
                        'JK'=>$base->getLang('Jenis Kelamin'),
                        'ALAMAT_RUMAH'=>$base->getLang('Alamat Rumah'),
                        'TGLREG'=>$base->getLang('Tgl.Registrasi'),
                        'KLINIK_/_DEPARTMENT'=>$base->getLang('Klinik / Unit Tujuan'),
                        'SESI_PERIKSA'=>$base->getLang('Sesi Periksa'),
                        'NAMA_DOKTER'=>$base->getLang('Dokter Pemeriksa'),
                        'DIRUJUK_OLEH'=>$base->getLang('Dirujuk Oleh'),
                        'CATATAN_RUJUKAN'=>$base->getLang('Catatan Rujukan'),
                        'TIPE_PEMBAYARAN'=>$base->getLang('Tipe Pembayaran'),
                        'ASURANSI'=>$base->getLang('Asuransi'),
                        'PERUSAHAAN'=>$base->getLang('Perusahaan'),
                        'BAYAR_CASH'=>$base->getLang('Bayar Cash'),
                        'SAVE'=>$base->getLang('Save'),
                        'BATAL'=>$base->getLang('Batal')
                        ));
    $tpl->assign(array(
                        'NOTYET'=>$this->get_medical_record_id($regpid),
                        'NOREKMED'=>$this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA_PASIEN'=>$rs->fields['name_real'].''.$rs->fields['name_marga'],
                        'VNAMA_KELUARGA'=>$rs->fields['name_family'],
                        'VBIRTH'=>$rs->fields['date_birth'],
                        'VTGLREG'=>$d->dbtstamp2string($rs->fields['reg_date']),
                        'VJK'=>ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
                        'VALAMAT_RUMAH'=>$rs->fields['addr_str'],
                    ));

    $sql = "SELECT name_formal,did FROM department";
    $rs2 = $base->dbquery($sql);

        $arrdate = getdate(time());
        $weekday = $arrdate['wday'];//0=minggu, 6=sabtu
        $hourday = $arrdate['hours'];

    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));


    $sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
    $rs2 = $base->dbquery($sql);
    //Utk link lihat dokter
        $dates = getdate($tstamp);
        $numday = $dates['wday'];
        $tpl->assign(array(
                'DAY'       =>  $d,
                'MONTH'   =>    $m,
                'YEAR'    =>    $y,
                'DID'       =>  $did,
                'PID'       =>  $upid,
                'VNUMDAY'   =>  $numday
                ));
    $tpl->assign(array(
          'JUMLAH_ANTRI'   => $base->getLang('Jumlah Antrian').' : ',
          'SELECT'              => $rs2->getMenu2('did',$did,false,false,0,"class=\"textbox\" $reload_str")));



    $this->tpl = $tpl;
  }/*}}}*/

    //=============== ACT ADMIT ============ */

    /** act admit pasien */
    	function sub_act_admit_patient($base)/*{{{*/
    	{	    		
    		//die('cek doang');//cek dulu icep
            $upid = ($this->get_var('pid')!='')?$this->get_var('pid'):@intval($this->P['pid']);
        	if ($this->P['regpid'] == ''){ //add baru
            		$cek = $this->check_is_admitted($base,$upid);
	            	if ($cek    != ''){
	                	$this->tpl = $cek;
	                	return;
	            	}
        	}        	        	        	        	
    		$tipe = ($this->P['tipe']=='')?$this->get_var('tipe'):$this->P['tipe'];
    		switch ($tipe){
		      	case 0:
		        	$this->act_admit_inap($base,$upid);
		        	break;
		      	case 1:
		        	$this->act_admit_jalan($base,$upid);
		        	break;
		      	case 2:
		        	$this->act_admit_ugd($base,$upid);
		        	break;
		      	default:
		        	$this->act_admit_jalan($base,$upid);
		        	break;
    		}
    	}/*}}}*/

    /** act admit pasien inap */
    function act_admit_inap($base,$upid)/*{{{*/
    {
		//$base->db->debug=true;		
		#$base->db->beginTrans();
		// 13 AGUSTUS 2007				
		//print '<pre>';
		//print_r($this->P['ptiid']);
		//print '</pre>';		
		//die();		
		$is_perj = $this->get_var('is_perj');	
		$peid = $this->get_var('peid');	
		$hbid = @intval($this->P['hbid']);
		$regpid = @intval($this->P['regpid']);
		$date_now=date("Y-m-d H:i:s");		
		
		//variabel id paket
		//$paket_id = $this->get_var('paket_id');	
		
        if($hbid =='')
        {
            $this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Harap memilih kamar rawat')." !\");</script>");
             return $this->sub_patient_admit_inap($base);
        }
        $rujukan = $this->P['rujukan'];
        if($rujukan == '1')//dr dari dalam
        {
            $ref_dr = "Dalam R.S.";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = $this->get_var('rujuk_id');
        }elseif($rujukan == '2'){  //dr dari luar
            $ref_dr = "Dari Luar";
            $ref_name = $this->P['nama_luar'];
            $ref_addr = $this->P['alm_luar'];
            $rdid = $this->P['id_luar'];
            $ref_int_dr = "";
        }elseif($rujukan == '3'){   //keinginan sendiri
            $ref_dr = "Keinginan Sendiri";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = "";
        }
        if ($this->P['regpid'] != '') //edit
        {
            $sql = "SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='{$this->P['regpid']}'";
            $oldhbid = $base->dbgetOne($sql);
            if ($this->P['hbid'] != $oldhbid) //transfer
            {
                $sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
            }
        }
		elseif($peid!='')
			$sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_temporary_closed='f'";
        else //add
        {
            $sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
        }
        //check room ... again !!
    $chbid = $base->dbGetOne($sql);

    if ((!$chbid) || ($chbid != $hbid)) // weird ...
    {
      $this->tpl = $base->getMessagePage($base->getLang('Bed ini tidak dapat di tempati.')); echo "($chbid : $hbid : $sql)";
      return;
    }

    //update regpatient
    $record = array();
    if ($this->P['doctor_id'] != '') $record['doctor_id'] = $this->P['doctor_id'];

        if ($regpid == '') //add
        {
        	
          	$record['pid'] = $this->get_var('pid');
			
			// autosave perujuk (luar rs)
			if($rujukan==2 && $this->get_var('plid')=="")
			{
				$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
				$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
				
				if($rs_cek_perujuk->EOF)
				{
					$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
					$_POST['plid'] = $plid;
					$sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
					$ok = $base->dbQuery($sql_rujuk);
				} else {
					$plid = $rs_cek_perujuk->fields['plid'];
					$ref_name = $rs_cek_perujuk->fields['nama'];
					$ref_addr = $rs_cek_perujuk->fields['alamat'];
				}
				
			}
			$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
			
		// jumlah kunjungan: jadinya pake trigger
        	/*$sql= "SELECT count(regpid) as cregpid FROM regpatient WHERE pid=".$this->P['pid'] ." AND is_inpatient='t'";
        	$jml_kunjungan = $base->dbGetOne($sql);          	          	
		$a_counter=$jml_kunjungan+1;
		$record['a_counter'] = $a_counter;
		*/
		          	
          $record['pid'] = $this->P['pid'];
          $record['is_inpatient'] = 't';
          //$record['is_perjanjian'] = ($is_perj!='')?'t':'f';]
		  $record['is_perjanjian'] = 'f';
          $record['is_icu'] = 'f';
          $record['is_disharged'] = 'f';
		  //before 
		  #$record['is_in_dept']  = 'f'; 
		  //after
          $record['is_in_dept']  = ($this->P['to_vk']=='t')?'f':'t';

    		$tstamp = mktime(date('G'),date('i'),00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
          	$reg_date = date('Y-m-d H:i:s',$tstamp);
            //reg date sementara dapat di backdate sampai migrasi selesai
            
          $record['reg_date']    = $reg_date;//'now()';//"'". $base->db->dbtimestamp(time()) . "'";
          $record['create_time'] = 'now()';//"'".$base->db->dbtimestamp(time()) ."'";
          $record['create_id']   = $_SESSION['userdata']->pid;
        }

        $record['referrer_name'] = $ref_name;
        $record['referrer_address'] = $ref_addr;
        $record['referrer_internal_dr'] = $ref_int_dr;
        $record['reg_procedure'] = $this->P['pros_msk'];
        $record['referrer_dr'] = $ref_dr;
        $record['rdid'] = 1;

        $record['current_dept_nr'] = 5;
        $record['current_bed_nr'] = $this->P['hbid'];
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
        $record['referrer_diagnosis'] = $this->P['diag'];
        $record['referrer_recom_therapy'] = $this->P['terapi'];
        $record['referrer_notes'] = $this->P['catatan'];
        $record['financial_class_nr'] = $this->P['pay'];
        $record['insurance_class_nr'] = $this->P['asuransi'];
        $record['ifirm_id'] = (!empty($this->P['ifirm_id'])) ?(int) $this->P['ifirm_id'] : 'null';

        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
		$record['insurance_type'] = $this->get_var('insurance_type');
        
        $record['req_hcid'] = $this->get_var('req_hcid', 'null');
        $record['is_differ'] = ($this->get_var('hcid')!=$this->get_var('req_hcid'))?'t':'f';
        
        //tambahan nirwan 14 april paket id 
        //if ($paket_id != null) $record['paket_id'] = $paket_id;
		
    // Sets adodb to converting all PHP nulls to SQL nulls.
    # !!SQL error.
    //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);

    $myid = $_SESSION['userdata']->pid;

        if ($this->P['regpid'] == '') //add baru
        {   
		    
			// HEY YOU
				
				//$base->db->debug=true;
				$ifirm_2 = (!empty($this->P['ifirm_id']))?(int) $this->P['ifirm_id'] : 'null';
				
				if($ifirm_2=='null')
					$record['fgid']=1;
				else
				{
					
				
					$sq_fgid="SELECT A.fgid FROM insurance_firm A where A.ifirm_id='$ifirm_2'";
					$rs_fgid=$base->dbGetOne($sq_fgid);
					$record['fgid']=$rs_fgid;
				}
			
		  //$record['is_perjanjian'] = 'f';
		  $newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");
		  $record['regpid'] = $newregpid;		  
          //$sql = "SELECT * FROM regpatient WHERE regpid=-1";
          //$rs = $base->dbquery($sql);
         // $sql = $base->db->getInsertSQL($rs,$record);
			
			$sqli = array();
			$sql = "SELECT * FROM regpatient WHERE regpid=-1";
			$rs = $base->dbquery($sql);
			$sqli[] = $base->db->getInsertSQL($rs,$record);
			//before
			//$sql1 = "UPDATE hotel_bed SET is_booked='t',start_booked=NULL,modify_id='$myid' WHERE hbid='{$this->P['hbid']}'";
			//after (2006-03-29)
			$sqli[] = "UPDATE hotel_bed SET is_booked='t',start_booked=now(),modify_id='$myid' WHERE hbid='{$this->P['hbid']}'";
	
			//bila ada error jgn langsung die, tp kembali ke page awal
			 $base->kcfg['soft_error'] = true;
			 
			
			$prid = $this->get_var('prid');
			if(!empty($prid) && is_array($prid))
			{
				$sql_pkt = "SELECT * FROM paket_pasien WHERE 1=2";
				$rs_pkt  = $base->dbQuery($sql_pkt);
				foreach($prid as $lisa => $kela)
				{
					$rec_pkt['regpid'] 	= $newregpid;
					$rec_pkt['prid'] = $kela;								
					$rec_pkt['create_id'] = $_SESSION['userdata']->pid;
					$rec_pkt['modify_id'] = $_SESSION['userdata']->pid;
					$rec_pkt['text_for_bill'] = $base->dbgetone("SELECT paket_nama_bill FROM paket_rawat WHERE prid=".$kela);
					$rec_pkt['qty'] = 1;
					$rec_pkt['hcid'] = $this->get_var('hcid');
					
					$rs_pt = $base->dbquery('SELECT tarif,skb FROM paket_tarif WHERE prid = '.$kela.' AND hcid = '.$this->get_var('hcid').' LIMIT 1');
					
					$rec_pkt['amount'] = $rs_pt->fields['tarif']-$rs_pt->fields['skb'];
					$rec_pkt['discount'] = $rs_pt->fields['skb'];
					$sqli_pkt[] = $base->db->getInsertSql($rs_pkt, $rec_pkt);
				}
			}
	   			
			// start transaksi
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			if(!empty($sqli) && is_array($sqli)) 
			{
				foreach($sqli as $k => $v) 
				{
					$rss = $base->dbQuery($v);
					if(!$rss) 
					{
						$errmsg = $base->db->errormsg();
						$base->db->rollBackTrans();
						$this->page_msg = $base->getLang('Kesalahan input: ') . $base->getLang($errmsg);
						break;
					}
				}
			}
#die();			
			if(!empty($sqli_pkt) && is_array($sqli_pkt)) {
				foreach($sqli_pkt as $lisa => $keli) {
					$ok = $base->dbQuery($keli);
					if(!$ok) break;
				}
			}
			
			/* ----------------------- DEBUG ----------------------- */
			if($base->db->debug)
			{
				$base->db->rollBackTrans();
				die('TEST');
			}
			/* ----------------------- DEBUG ----------------------- */
			
			if($rss) 
			{
				$base->db->commitTrans();	
				if($peid != '') 
				{
					// START HAEKAL : regis ulang untuk OK				
					// MODIFIED BY dadan
					
					$sql = "UPDATE perjanjian SET regpid=".$newregpid." WHERE peid=".$peid;
					$base->dbQuery($sql);
					//delete pasien perjanjian
					$cek_prj = $base->dbgetOne("select COUNT(pid) from hotel_waiting where pid='".$this->P['pid']."'");
					if($cek_prj > 0) $base->dbquery("delete from hotel_waiting where pid='".$this->P['pid']."'");
				}// end if($peid != '') 
			}
			$base->kcfg['soft_error'] = false;
			// end : paket regis
	    }
        else //update , pindah ruang
        {
			$sql = "SELECT * FROM regpatient WHERE regpid='{$this->P['regpid']}'";
			$rs = $base->dbquery($sql);
			$sql2 = '';
			if ($rs->fields['current_bed_nr'] != $this->P['hbid'])
			{
				//TODO: action when transfer patient to other room !!!!!!!!!!!
				$sql2 = "UPDATE hotel_bed SET is_booked='f' WHERE hbid='{$rs->fields['current_bed_nr']}'";
			}
			$sql = $base->db->getUpdateSQL($rs,$record);
			$sql1 = "UPDATE hotel_bed SET is_booked='t',start_booked=NULL WHERE hbid='{$this->P['hbid']}'";
	
			//bila ada error jgn langsung die, tp kembali ke page awal
			$base->kcfg['soft_error'] = true;
	
			$base->db->BeginTrans();
			$rss = $base->dbquery($sql);
			if ($rss) $rss = $base->dbquery($sql1);
			if (($rss) && ($sql2 != ''))
			{
				$rss = $base->dbquery($sql2);
			}
			
							if($base->db->debug)
							{
								die('debug update');
							}
			if ($rss)
			{
				$base->db->CommitTrans();
				//delete pasien perjanjian rawat inap
				$base->dbquery("delete from hotel_waiting where pid='$pid' ");
			}
			else
			{
				$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
				$base->db->RollBackTrans();
			}
	
			$base->kcfg['soft_error'] = false;
        }

    if ($rss == false)
    {
      $this->sub_patient_admit_inap($base);
      return;
    }

    if ($regpid == '')
    {
      //lihat person pid baru
      $sql = "select currval('regpatient_regpid_seq')";
      $newpid = $base->dbGetOne($sql);
      $this->Q['regpid'] = $newpid;
    }
    else
    {
      $this->Q['regpid'] = $regpid;
    }
		
			
			//OKE here ...
		LoadClass('modules.person.patient.printpopup');
		$tpr = new PrintPopUp($base,'do_nothing');
		$tpr->tmp_regpid = $this->Q['regpid'];
		$tpr->sub_print_tracer($base);

				
    die('<script language="javascript">window.parent.location.replace(\'?mod=patient_ops_select_diagnosa&page=registration&is_janji=f&pid='.$this->P['pid'].'&regpid='.$this->Q['regpid'].'&'.MYSID.'\');</script>');
    //$this->sub_patient_admit_detail($base);
    }/*}}}*/

    /** act admit pasien jalan */
    function act_admit_jalan($base,$upid)/*{{{*/
    {			
		#$base->db->debug = true; # DEBUG
		$base->db->beginTrans();		
/*		echo '<pre>';
		print_r($this->P);
		echo '</pre>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre>';
		die('Under Construction');
*/		
		$sqlu = array();
		
		$pasien_tipe = $this->get_var('pasien_tipe');
		$rujukan = $this->get_var('rujukan');
		$pid=@intval($this->get_var('pid'));
		$is_perj = $this->get_var('is_perj');
		$vpeid = $this->get_var('peid');
    		//catat jam reg, sesuai pilihan
		$h = $this->get_var('h');
		$i = $this->get_var('i');
		if ($h == '') 
			$h = date('G');			

		$tstamp = mktime(date('H'),date('i'),00,$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
		$tstamp_periksa = mktime($h,$i+1,00,$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));		
    		$reg_date = date('Y-m-d H:i:s',$tstamp);
		#echo $tstamp_periksa;
		#die();
        	$date = date('Y-m-d',$tstamp);	
        	$date_now = date('Y-m-d');
				
        	// cek input tanggal, 
        	
            if ($date < $date_now && $this->get_var('dd') !=''){
			$this->page_msg = ("<script language=javascript>alert(\"Tidak boleh memilih sebelum hari ini.\");</script>");
             		return $this->sub_patient_admit_jalan($base);
    		}
			
			
			//cek doble registrasi yang sudah ke rawat inap
			$sql_ri =$base->dbGetOne("SELECT 'ada' FROM regpatient WHERE pid=".$pid." AND current_dept_nr='5' AND is_discharged='f' ORDER BY reg_date DESC limit 1");
			
			if ($sql_ri!=''){
				die("<script language='javascript'>alert('pasien tidak bisa di registrasikan ke rawat jalan karena sudah  teregistrasi di Rawat Inap '); 
					window.parent.location.replace('?mod=patient_select&cmd=view_detail&pid=".$pid."&".MYSID."');</script>");
			}
			//die('test');
        	// cek input tanggal skr
        	if ($date != $date_now){
            		$this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Tidak boleh registrasi selain hari ini sebelum hari ini').".\");</script>");
             		return $this->sub_patient_admit_jalan($base);
    		}
	
        	if($rujukan == '1'){//dr dari dalam        
            		$ref_dr = "Dalam R.S.";
            		$ref_name = "";
            		$ref_addr = "";
            		$rdid = NULL;
            		$ref_int_dr = $this->get_var('rujuk_id');
        	}elseif($rujukan == '2'){  //dr dari luar
            		$ref_dr = "Dari Luar";
            		$ref_name = $this->get_var('nama_luar');
            		$ref_addr = $this->get_var('alm_luar');
            		$rdid = $this->get_var('id_luar');
            		$ref_int_dr = "";
        	}elseif($rujukan == '3'){   //keinginan sendiri
            		$ref_dr = "Keinginan Sendiri";
            		$ref_name = "";
            		$ref_addr = "";
            		$rdid = NULL;
            		$ref_int_dr = "";
        	}

    	$dsid = @intval($this->get_var('ddsid'));	
        $doctor_id = @intval($this->get_var('ddoctor_id'));
        $did = @intval($this->get_var('ddid'));
    	if ($dsid != '' || $doctor_id !='' || $did !=''){
      		$sql = "SELECT start_hour,end_hour FROM doctor_schedule WHERE dsid='$dsid'";
      		$rs=$base->dbquery($sql);
            	$start_hour = $rs->fields['start_hour'];
            	$end_hour = $rs->fields['end_hour']+$this->toleransi_jadwal;
    	}
    	else 
		{    //cek isi data
	
				 $this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Harap memilih Jadwal')." !\");</script>");
				 return $this->sub_patient_admit_jalan($base);
		}

        $hour_now=date('H');
		if($this->get_var('is_phone_call')=='t' || ($this->get_var('is_phone_call')=='f' && $this->get_var('phone_call_note')!='')) $end_hour = date('H')+1;
        // cek input jam jadwal
        if($hour_now >= $end_hour && $date_now >= $date )
        {
            $this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Jam tidak boleh sebelum jam sekarang')." ! \");</script>");
            return $this->sub_patient_admit_jalan($base);
        }

		loadclass('modules.doctorservice');
		$ds = new DoctorService($base);
		$nomer_urut = intval($ds->get_jumlah_antrian($base,$dsid));
		$nomer_urut++;

		$record = array();
		$mydoctor_id = @intval($this->get_var('doc_cad'));		
		if ($mydoctor_id == '0' || $mydoctor_id == '') {
			$mydoctor_id = $this->get_var('ddoctor_id');
			$record['doctor_id'] = $mydoctor_id;
		}else {			
			$record['doctor_id'] = $mydoctor_id;
			$record['old_doctor_id'] = $this->get_var('ddoctor_id');
			#$dsid = $this->get_var('dsid_cad');			
		}

        if ($this->P['regpid'] == '') //add
        {	
        	$record['pid'] = $this->get_var('pid');
			
			// autosave perujuk (luar rs)
			if($rujukan==2 && $this->get_var('plid')=="")
			{
				$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
				$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
				
				if($rs_cek_perujuk->EOF)
				{
					$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
					$_POST['plid'] = $plid;
					$sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
					$ok = $base->dbQuery($sql_rujuk);
				} else {
					$plid = $rs_cek_perujuk->fields['plid'];
					$ref_name = $rs_cek_perujuk->fields['nama'];
					$ref_addr = $rs_cek_perujuk->fields['alamat'];
				}
				
			}
			$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
        	
        	/*
        	// jumlah kunjungan: jadinya pake trigger
        	$sql= "SELECT count(regpid) as cregpid FROM regpatient WHERE pid=".$this->P['pid'] ." AND is_inpatient<>'t'";
        	$jml_kunjungan = $base->dbGetOne($sql);          	          	
		$v_counter=$jml_kunjungan+1;
		$record['v_counter'] = $v_counter;
		*/				          	          	
		$record['is_inpatient'] = 'f';
		$record['is_icu'] = 'f';
		$record['is_discharged'] = 'f';		 
		$record['is_in_dept']  = 'f';
		$record['reg_date']    = "now()";
		$record['create_time'] = "now()";
		$record['create_id']   = $_SESSION['userdata']->pid;          	  
		$record['waktu_periksa'] = "'". $base->db->dbtimestamp($tstamp_periksa) ."'";
		#echo date('H:i', $tstamp_periksa).' : '.$record['waktu_periksa'];
		#die();
          $ssql = "SELECT dept_code FROM department where did='".$this->get_var('ddid',-1)."'";
          $dept_code = $base->dbGetOne($ssql);
          if ($dept_code == 'ugd')
          {
            $record['is_perjanjian']   = 'f';
          }
          elseif ($date_now == $date)
          {
            $record['is_perjanjian']   = 'f';
          }
        }

        if ($dsid != '')
        {
          $record['dsid'] = $dsid;
        }
        $record['referrer_name'] = $ref_name;
        $record['referrer_address'] = $ref_addr;
        if($ref_int_dr != '') $record['referrer_internal_dr'] = $ref_int_dr;
        $record['reg_procedure'] = $this->P['pros_msk'];
        $record['referrer_dr'] = $ref_dr;
        $record['rdid'] = $rdid;        
        $record['current_dept_nr'] = $this->get_var('ddid');
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
        $record['referrer_diagnosis'] = $this->P['diag'];
        $record['referrer_recom_therapy'] = $this->P['terapi'];
        $record['referrer_notes'] = $this->P['catatan'];
        $record['financial_class_nr'] = $this->P['pay'];
        $record['insurance_class_nr'] = $this->P['asuransi'];
        $record['ifirm_id'] = (!empty($this->P['ifirm_id']))?(int) $this->P['ifirm_id'] : 'null';
		
		/* start : jika bukan On Call Doctor Patient */	
		if($this->get_var('is_phone_call')!='t') /*{{{*/
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			$wkt_periksa = explode(':',$this->get_var('waktu_periksa'));
			$wkt_periksa = mktime($wkt_periksa[0],$wkt_periksa[1],0,$nd['mon'],$nd['mday'],$nd['year']);						
		}/*}}}*/ 
		/* end : jika bukan On Call Doctor Patient */
		
		// start : pasien perjanjian
		if($vpeid!='') 
		{				
		} 
		// end : pasien perjanjian		
		
		//$this->P['urutan'] = $purutan;		
		$record['urutan'] = $this->get_var('urutan',0);
		$record['no_urut'] = $this->get_var('urutan',0);
		$record['status']   = $this->get_var('urutan', 0);		
        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
		//$record['is_malam']	= $this->get_var('is_malam');
		$record['is_phone_call'] = $this->get_var('is_phone_call');
		$record['phone_call_note'] = $this->get_var('phone_call_note');

    // Sets adodb to converting all PHP nulls to SQL nulls.
    # !!SQL error.
    //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);


        //db update
        if ($this->P['regpid'] != '') //edit
        {
		  	$ifirm_2 = (!empty($this->P['ifirm_id']))?(int) $this->P['ifirm_id'] : 'null';
			if($ifirm_2=='null')
				$record['fgid']=1;
			else
			{
				$sq_fgid="SELECT A.fgid FROM insurance_firm A where A.ifirm_id='$ifirm_2'";
				$rs_fgid=$base->dbGetOne($sq_fgid);
				$record['fgid']=$rs_fgid;
			}
		
          $sql = "SELECT * FROM regpatient WHERE regpid='{$this->P['regpid']}'";
          $rs = $base->dbquery($sql);
          $sql = $base->db->getUpdateSQL($rs,$record);
        }
        else //add
        {
		// HEY YOU
				
		#$base->db->debug=true;
		$ifirm_2 = (!empty($this->P['ifirm_id']))?(int) $this->P['ifirm_id'] : 'null';		
		if($ifirm_2=='null')
			$record['fgid']=1;
		else
		{
			$sq_fgid="SELECT A.fgid FROM insurance_firm A where A.ifirm_id='$ifirm_2'";
			$rs_fgid=$base->dbGetOne($sq_fgid);
			$record['fgid']=$rs_fgid;
		}
		$record['is_perjanjian'] = 'f';
		$newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");
		$record['regpid'] = $newregpid;		  
		
		if($is_perj=='t')
		{
			$sql_check_refer = "SELECT is_refer FROM perjanjian WHERE peid=$vpeid";			
			$is_refer = $base->dbGetOne($sql_check_refer);			
			if($is_refer=='t')
			{				
				$record['is_consul_now'] = 1;
			}
		}
		// END HAEKAL : 01 Desember 2007
				
		$sql = "SELECT * FROM regpatient WHERE regpid=-1";
		$rs = $base->dbquery($sql);
		$sql = $base->db->getInsertSQL($rs,$record);
		
		if($dept_code == 'gizi')
		{
			$record2['from_doctor_id']	= $doctor_id;
			$record2['tester_id']		= $doctor_id;
			$record2['regpid']	= $newregpid;
			$record2['did']	  	= $this->get_var('ddid');
			$record2['diagnosa']  	= $this->P['catatan'];
			$record2['modify_id'] 	= $_SESSION['userdata']->pid;
			$record2['create_id'] 	= $_SESSION['userdata']->pid;
			//$record2['tgl_order'] = $reg_date;
			$record2['status']    	= 'f';			
			$sql_rehab = "select * from jangmed_order where 1 = 2";
			$rs_rehab = $base->dbquery($sql_rehab);
			$sql_rehab = $base->db->getInsertSql($rs_rehab,$record2);
		} 
		
		// ADDITIONAL. pemakaian alat
		$eqid = $this->get_var('eqid');
		if(!empty($eqid) && is_array($eqid))
		{
			$sql_a = "SELECT * FROM patient_alat WHERE 1=2";
			$rs_a  = $base->dbQuery($sql_a);
			foreach($eqid as $k => $v)
			{
				$rec_a['regpid'] 	= $newregpid;
				$rec_a['doctor_id'] = $mydoctor_id;
				$rec_a['eqid'] 		= $v;
				$rec_a['did'] 		= $this->get_var('ddid');
				$rec_a['create_id'] = $_SESSION['userdata']->pid;
				$rec_a['modify_id'] = $_SESSION['userdata']->pid;
				$sqli_a[] = $base->db->getInsertSql($rs_a, $rec_a);
			}
		}
		
		$prid = $this->get_var('prid');
		if(!empty($prid) && is_array($prid))
		{
			$sql_pkt = "SELECT * FROM paket_pasien WHERE 1=2";
			$rs_pkt  = $base->dbQuery($sql_pkt);
			foreach($prid as $lisa => $kela)
			{
				$rec_pkt['regpid'] 	= $newregpid;
				$rec_pkt['prid'] = $kela;								
				$rec_pkt['create_id'] = $_SESSION['userdata']->pid;
				$rec_pkt['modify_id'] = $_SESSION['userdata']->pid;
				$rec_pkt['text_for_bill'] = $base->dbgetone("SELECT paket_nama_bill FROM paket_rawat WHERE prid=".$kela);
				$rec_pkt['qty'] = 1;
				$rec_pkt['hcid'] = 0;
				
				$rs_pt = $base->dbquery('SELECT tarif,skb FROM paket_tarif WHERE prid = '.$kela.' AND hcid = 0 LIMIT 1');
				
				$rec_pkt['amount'] = $rs_pt->fields['tarif']-$rs_pt->fields['skb'];
				$rec_pkt['discount'] = $rs_pt->fields['skb'];
				$sqli_pkt[] = $base->db->getInsertSql($rs_pkt, $rec_pkt);
			}
		}
		
	}
    	#die($sql);
		#$base->db->debug = true;
      	#print_r($this->P);echo "<br>\r\n<br>";
      	#print("TEST: $sql <br>");
      	#die("ddoctor_id:".$this->get_var('ddoctor_id')." doc_cad:".$this->get_var('doc_cad'));

      //bila ada error jgn langsung die, tp kembali ke page awal
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = TRUE;		
		$ok = $base->dbquery($sql);
		
		if(!empty($sqlu) && is_array($sqlu)) {			
			foreach($sqlu as $xx => $yy) {
				if(!$ok) break;
				$ok = $base->dbQuery($yy);
			}
		}
		
		if(!empty($sqli_pkt) && is_array($sqli_pkt)) {
			foreach($sqli_pkt as $lisa => $keli) {
				if(!$ok) break;
				$ok = $base->dbQuery($keli);
			}
		}
				
		if(!empty($sqpu) && is_array($sqpu)) {
			foreach($sqpu as $mon => $kel) {
				if(!$ok) break;
				$ok = $base->dbQuery($kel);
			}
		}
		/* ----------------------- DEBUG ----------------------- */
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('TEST');
		}
		/* ----------------------- DEBUG ----------------------- */
		if(!$ok)
		{
		  //simpen dulu error messages
		  $errmsg = $base->db->errormsg();
				$base->db->rollBackTrans();
		}
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;

        if ($ok == false)
        {
          #$this->page_msg = ("<strong>Kesalahan input data! <br> MSG=$errmsg <br> SQL=$sql </strong>");
	  $this->page_msg = ("<strong>Kesalahan input data! <br> MSG=$errmsg</strong>");
          $this->sub_patient_admit_jalan($base);
          return;
        }
		if(!empty($sql_rehab))
			$ok_rehab = $base->dbQuery($sql_rehab);
		
		if(!empty($sqli_a) && is_array($sqli_a))
		{
			foreach($sqli_a as $k => $v)
			{
				$ok_alat = $base->dbQuery($v);
			}
		}
        //go to detail page
        if ($this->P['regpid'] == '') //add
        {
          //lihat regpid baru
          $sql = "select currval('regpatient_regpid_seq')";
          $newregpid = $base->dbGetOne($sql);
          $this->Q['regpid'] = $newregpid;
        }
        else
        {
          $this->Q['regpid'] = $this->P['regpid'];
        }
		#$base->db->rollBackTrans();
		
				if($did <> 15 && $did <> 16)
				{
						
					LoadClass('modules.person.patient.printpopup');
					$tpr = new PrintPopUp($base,'do_nothing');
					$tpr->tmp_regpid = $this->Q['regpid'];
					$tpr->sub_print_tracer($base);
				}
				
        //yahya khusus kedoya
				//$tprout = $tpr->sub_print_tracer($base);
				/*echo('
				<script src="images/adm.js"></script>
    		<script language="JavaScript" src="images/popUp.js"></script>

				<script language="javascript">
							NewWindow(\'print.php?mod=show_tracer&regpid='.$this->Q['regpid'].'\',\'tracer\',\'200\',\'350\',\'no\');
					</script>');	
		*/
		// LANGSUNG aja ke halaman kasir, pembayaran        
		#die();
		$_SESSION['curr_op'] = 'tpp';
    
		$vregpid = ($newregpid!='')?$newregpid:$this->get_var('regpid');
		/*die('<script language="javascript">window.location.replace(\'?mod=patient_view_admit&pid='.$pid.'&regpid='.$vregpid.'&'.MYSID.'\');</script>');*/
		die('<script language="javascript">window.parent.location.replace(\'?mod=patient_ops_select_diagnosa&page=registration&is_janji=f&pid='.$pid.'&regpid='.$vregpid.'&'.MYSID.'\');</script>');	
    }/*}}}*/
	
    //============DETAIL ADMIT PASIEN===========
	function sub_show_tracer($base)/*{{{*/
	{
				LoadClass('modules.person.patient.printpopup');
        $tpr = new PrintPopUp($base,'do_nothing');
        $tpr->tmp_regpid = $this->Q['regpid'];
				$tprout = $tpr->sub_print_tracer($base);
				echo $tprout;
	 }/*}}}*/
    /** detail admitted pasien */
	function sub_patient_admit_detail($base)/*{{{*/
	{
		
		$upid = $this->get_var('pid');	
		//cari tipe pasien
		$regpid = $this->Q['regpid'];
		if ($regpid == '') $regpid = $this->P['regpid'];
			$regpid = @intval($regpid);
			
		$cek = $this->get_admit_type($base,$regpid);	
		//echo $cek;
		switch ($cek){
		case '0':
			return $this->sub_patient_admit_detail_inap($base);
		case '1':
			return $this->sub_patient_admit_detail_jalan($base);
		case '2':
			return $this->sub_patient_admit_detail_ugd($base);
		case '3':
			return $this->sub_patient_admit_detail_odc($base);
		case '4':
			return $this->sub_patient_admit_detail_mcu($base);
		default:
			$this->tpl = $base->getMessagePage($base->getLang('Tipe kedatangan pasien tidak diketahui.') . '(' . $cek . ')');                                
		return;
		}
	}/*}}}*/

    /** detail admitted pasien rawat inap */
  function sub_patient_admit_detail_inap($base)/*{{{*/
  {
      //  $base->db->debug = true;
        $d = new dateparse;
        $pid = $this->get_var('pid',-1);
        $regpid = $this->get_var('regpid',-1);
        
        if ($pid==0)
        {
            $hide = "display:none;";
        }
        
    	$tpl = $base->_get_tpl('patient_admit_detail.html');
		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VPOPHEIGHT'=>400,
			'SID'=>MYSID,
            'HIDE'=>$hide
			
		));
			
		$tpl->assign('Cetak_Kartu_ID_Perusahaan',$base->getLang('Cetak Label'));
		$tpl->assign('Cetak_Label_RM',$base->getLang('Label RM'));
	
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('other','edit','odc'));

        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" ".$base->getLang('kembali')." \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'other'
        $tpl->assign('other','');
        $tpl->assign('odc','');

    	$regpid = @intval($regpid);

    	$sql = "SELECT
					  a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
					d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
        //  b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

		//untuk mngisi data emergency -nya
		if($rs->fields['emg_type']!='')
		{
			$emg_type=$rs->fields['emg_type'];
			$tpl->assign(array(
				'DISP_EMGTYPE' 		=> '',
				'Emergency_Type'	=>$base->getLang('Tipe Emergensi'),
				'VEmergency_Type'	=>$emg_type,
			));
		}
		else
			$tpl->assign('DISP_EMGTYPE', 'none');
		
		
        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);
        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            //$pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
            $pstatus = '<font color="red">'.$base->getLang('Sudah Terdaftar').'</font>';
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
    	$pid = @intval($rs->fields['pid']);
        if ($pid == '') $pid = 0;
        //check pasien meninggal
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid='$pid' AND reg_status='dead' AND regpid = $regpid");
        if (!$dead)
        {
            //check apakah pasien sudah dimasukkan ke kamar sesuai bednya ??
            //$check = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid=$regpid AND is_in_dept='t'");
            $SqlCheck ="SELECT is_in_dept,is_discharged FROM regpatient WHERE regpid=$regpid";
            $rsCheck = $base->dbquery($SqlCheck);
            //if ($check)
            if($rsCheck->fields['is_in_dept']=='f' && $rsCheck->fields['is_discharged']=='f')
            {            		
                //die($pid.'pid');
                $tpl_bed_menu = $this->get_bed_block($base,$pid,$regpid);
                $tpl->assign('OPS_MENU', $tpl_bed_menu, 'template');
            }
            else
            {	
                $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
                $tpl->assign('OPS_MENU',$ops_menu,'template');
            }
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
				
				$formulir_RI = '<input name="cetak" type="button" value="Print Form Masuk" onclick="popFullScreen(\'?mod=print_form_masuk&pid='.$pid.'&regpid='.$regpid.'\',\'myname\'); return false;">';
		
		$tpl->assign('ADMIT','');
        $this->_fill_static_patient_admit($base,$tpl);

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,
						(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code 
						FROM person z,emp y 
						WHERE z.pid=a.referrer_internal_dr AND z.pid=y.pid) AS doctor,
						a.referrer_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid 
				FROM regpatient a 
				WHERE a.regpid=$regpid";
		//echo $sql;
        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = $rs_doc->fields['doctor'];
			
            if ($rs->fields['referrer_dr']=='Dalam R.S.')
            {
                $rujuk = '<tr valign="top">
            	<td  class="label">'.$base->getLang('Nama Dokter').' : </td>
            	<td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
         		 </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
        		$rdid = $rs_doc->fields['rdid'];
        		if ( $rdid == '')  $rdid = 1;
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rdid}'");
                $rujuk = '<tr valign="top">
							<td height="20" align="right" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').' : </td>
							<td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
						  </tr>';
				$rujuk = $rujuk.'<tr valign="top">
	            		<td height="20" align="right" bgcolor="EAF6EC">'.$base->getLang('Telp Perujuk').' : </td>
	            		<td height="20" colspan="3" align="left">'.$base->dbGetOne('select telp from perujuk_luar where plid='.($rs->fields['id_perujuk_luar']?$rs->fields['id_perujuk_luar']:'-1')).'</td></tr>';
                $rujuk = $rujuk.'<tr valign="top">
									<td height="20" align="right" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').' : </td>
									<td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
								  </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

	if(strtolower($rs->fields['referrer_dr'])=="Dalam R.S.")
		$dirujuk_oleh = $base->getLang('Dokter Dalam');
	else
		$dirujuk_oleh = $base->getLang($rs->fields['referrer_dr']);	
		
	$dirujuk_oleh .= ' &nbsp;&nbsp;[ <a href="?mod=patient_edit_perujuk&regpid='.$regpid.'&'.MYSID.'" onclick="NewWindow(this.href,\'edit_perujuk\',800,600,\'y\');return false;">'.$base->getLang('Edit Perujuk').'</a> ]';		
				
	if($rs->fields['is_discharged']=='t')
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="alert(\'Pasien sudah dipulangkan, silahkan lakukan edit guarantor di kasir\');">';
	else
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="NewWindow(\'?mod=auth_edit_penjamin&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';
				
	if($rs->fields['vip_position']!='')
	{
		$vip_position = '<tr valign="top">
							<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
							<td colspan="3" align="left" class="red"><strong>'.$rs->fields['vip_position'].'
							</strong></td>
						  </tr>';
	}
	
	$admeditkelas = ' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="" onClick="NewWindow(\'?mod=edit_kamar_reason&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\',\'kamar\',\'800\',\'350\',\'yes\');return false;">[ Edit Kamar Rawat ]</a>';

	if($rs->fields['ifirm_name'] !== null)
	{
		$vperusahaan = $rs->fields['ifirm_name'];
		// cek blacklist
		$blacklist = $base->dbGetOne("select blacklist_description from insurance_firm where ifirm_id={$rs->fields['ifirm_id']}");
		if($blacklist) $vperusahaan = '<span class="orange">'.$rs->fields['ifirm_name'].' (black list)</span><br><font color="red">'.$blacklist.'</font>';
	}
		
    $tpl->assign(array(
		'VIP_POSITION'	=>	$vip_position,
		'TRACER' => "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Cetak Tracer')."\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">",
		'TRACER'	=> '',
		'R2MK'	=> '<input type="button" class="buttons" value="'.$base->getLang('Cetak').' R2MK" onClick="popFullScreen(\'?mod=patient_ops_select_r2mk&regpid={REGPID}&pid={PID}&{SID}\');">',
		'JAMIN' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Cetak')." RM2\" onClick=\"NewWindow('?mod=jaminan&regpid={REGPID}&pid={PID}&{SID}','Jaminan','500','350','no');return false;\">",
		'JAMINX' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Surat Pernyataan')."\" onClick=\"NewWindow('?mod=jaminanx&regpid={REGPID}&pid={PID}&{SID}','Jaminanx','570','580','yes');return false;\">",
		'RUJUK' =>  $rujuk,
		'CHARGE'=>'',
		'SUBSPESIALIS'	=> '',
		'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
		'JUDUL'   => $base->getLang('DATA PASIEN RAWAT INAP') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
		'VNO._REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
		'STATUS'    =>   $base->getLang('Status'),
		'VSTATUS'   =>   $pstatus,
		'VTGL_REGISTRASI'  => $d->dbtstamp2stringlong($rs->fields['reg_date']),
		'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
		'VNAMA_PASIEN_'    => ucwords($rs->fields['name_real']),
		'VNAMA_MARGA'      => $rs->fields['name_marga'],
		'VDOCTOR'          => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
		'VNAMA_KELUARGA_'  => $rs->fields['name_family'],
		'VTGL_LAHIR_'      => $d->dbtstamp2string($rs->fields['date_birth']),
		'VJENIS_KELAMIN_'  => $base->getLang($this->get_sex($rs->fields['sex'])),
		'VALAMAT_RUMAH_'   => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
		'VKELAS'           => $rs->fields['class_name'].$admeditkelas,
		'VKAMAR_/_RUANG'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
		'VNO._TEMPAT_TIDUR'=> $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
		'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
		'VDIRUJUK_OLEH'    => $dirujuk_oleh,
		'VTERAPI__'        => $rs->fields['referrer_recom_therapy'],
		'VCATATAN_RUJUKAN' => $rs->fields['referrer_notes'],
		'VTIPE_PEMBAYARAN' => $base->getLang($tipebayar),
		'VPERUSAHAAN_/_ASURANSI' => ($rs->fields['ifirm_name'] !== null) ? $vperusahaan : '-',
		'EDIT_P'		=> $edit_p,
		'FORMULIR_IP'	=> $formulir_RI,
		'VDISP'			=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',
		'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		'VBAGIAN'	=> $rs->fields['bagian'],
		'VGROUP'	=> $rs->fields['subgroup'],
		'VNOPEG'	=> $rs->fields['nopeg'],
		'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		'VHUBPEG'	=> $rs->fields['hub_pegawai'],
		
		'VKLS_MIN'=>(($rs->fields['req_hcid']!='')?$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid='{$rs->fields['req_hcid']}'"):''),
		'PID'=>$pid,
		//'DIMGID'=>$rsj->fields['dimgid'],
		//'SID'=> MYSID,
		'VPETUGAS_REGISTRASI'    => $rs->fields['petugas'],
		'DOCTOR_ID'          => $rs->fields['doctor_id'],
		'VALAMAT_BEBAS'          => $rs->fields['addr_str1'],
		'VPHONE_MOBILE_NR'          => $rs->fields['contact_ph_nr'],
	));
    $this->tpl = $tpl;

  }/*}}}*/

	function sub_act_auth_edit_penjamin($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pass = md5($this->get_var('pass')); // yang dientry
		
		$user_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=".$_SESSION['userdata']->login_id);
		
		if($pass != $user_pass)
		{
			$admin_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=1");
			if($pass != $admin_pass)
			{
				return $this->sub_auth_edit_penjamin($base, '<center>'.$base->getLang('Please Enter current login password').'!</center><br>');
			}
		}
		$_SESSION['auth_ep'] = true;
		return $this->sub_edit_penjamin($base);
	}/*}}}*/
	
	function sub_auth_edit_penjamin($base, $alertmsg = '&nbsp;')/*{{{*/
	{
		$_SESSION['auth_ep'] = false;
		$regpid = $this->get_var('regpid');
			
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);		
		// kalo ga ada cek lagi di paket pasien
		if($cek_paket=='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
			
		/*if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert(' PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				 return false;
		}*/
		
		// CEK KALO ADA BILL -> BATAL
		$cek_bill = $base->dbgetone("SELECT MAX(bpid) FROM bill_patient_row WHERE regpid = ".$regpid);
		if($cek_bill != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert(' PROSES TIDAK BISA DILANJUTKAN \\n SUDAH DIBUAT BILL. \\n CANCEL TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				 return false;
		}
		
		$sql = "SELECT ifirm_id FROM regpatient WHERE regpid=".$regpid;
		$ifirm_id = $base->dbGetOne($sql);	
		$tpl = $base->_get_tpl('auth_edit_penjamin.html');
		
		$tpl->assign('DISABLE', 'onLoad="frm.pass.focus();"');

		$tpl->assign(array(
			'REGPID'	=> $regpid,
			'ALERTMSG'	=> $alertmsg,
			'TITLE'		=> 'PASSWORD',
			'PASSWD'	=> 'Password',
			'ANDA_TIDAK_BISA_EDIT_PENJAMIN'		=>$base->getLang('Anda tidak bisa edit penjamin'),
			'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
			'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'					=>$base->getLang('Silahkan hubungi bagian keuangan'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_edit_penjamin($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        #$base->db->debug = true;
		/* NANYAIN password setiap membuka halaman edit penjamin */
		if($_SESSION['auth_ep'] != true)
		{
			return $this->sub_auth_edit_penjamin($base);
		}
		
		$tpl = $base->_get_tpl('patient_form_edit_insurance.html');
		$regpid = $this->get_var('regpid');

		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);		
		// kalo ga ada cek lagi di paket pasien
		if($cek_paket=='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
			
		/*if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert(' PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				 return false;
		}*/
		
		if($this->get_var('reload')=='')
		{
			$sql = "SELECT ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai,ins_pay_type
					FROM regpatient 
					WHERE regpid = ".$regpid;
			$rs  = $base->dbQuery($sql);
			if($rs->fields['ifirm_id']!='')
			{
				$this->P['ifirm_id'] 	= $rs->fields['ifirm_id'];
				$this->P['firm_member'] = $rs->fields['firm_member'];
				$this->P['bagian'] 		= $rs->fields['bagian'];
				$this->P['subgroup'] 	= $rs->fields['subgroup'];
				$this->P['nopeg'] 		= $rs->fields['nopeg'];
				$this->P['nama_pegawai']= $rs->fields['nama_pegawai'];
				$this->P['hub_pegawai'] = $rs->fields['hub_pegawai'];
				$this->P['ins_pay_type']= @intval($rs->fields['ins_pay_type']);
			}
		}
		
		$this->_fill_static_patient_admit($base,$tpl);
		#$this->_fill_dynamic_patient_admit($base,$upid,$rs,$d,$tpl);
		
		//$on_ch = "document.location='?mod=edit_penjamin&reload=yes&regpid=".$regpid."&ifirm_id='+this.value+'&".MYSID."';";
		$on_ch = "_reload();";
		$res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
            FROM insurance_firm a,firm_type b 
            WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
            AND a.end_date >= now() 
			ORDER BY LOWER(a.ifirm_name)
			");
        $cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!='')
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.end_date >= now() 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'
			  ORDER BY LOWER(a.ifirm_name)
			  ");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
        }
				
		$tpl->defineDynamicBlock('row');		
		$dt = new dateparse;
		$sql = "SELECT a.tgl_mulai , a.tgl_akhir, a.create_time, b.name_real, 
										(CASE WHEN a.from_ifirm_id IS NULL THEN 'Umum' ELSE d.ifirm_name END) as form_asuransi,
										(CASE WHEN a.to_ifirm_id IS NULL THEN 'Umum' ELSE e.ifirm_name END) as to_asuransi
						FROM history_edit_penjamin a
									LEFT JOIN insurance_firm d ON a.from_ifirm_id = d.ifirm_id 
									LEFT JOIN insurance_firm e ON a.to_ifirm_id = e.ifirm_id
									, person b 								 
						WHERE a.regpid = $regpid AND a.create_id = b.pid
						ORDER BY a.create_time";
		$rs = $base->dbQuery($sql);
		$no = 1;
		if($rs->EOF) $tpl->assign('row', '');
		else while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
					'vno'		=>	$no++,
					'vtawal'	=>	$dt->dbtstamp2string($rs->fields['tgl_mulai']),
					'vtakhir'	=>	$dt->dbtstamp2string($rs->fields['tgl_akhir']),
					'vtgl'	=>	$dt->dbtstamp2stringlong($rs->fields['create_time']),
					'vuser'	=>	$rs->fields['name_real'],
					'vasal'	=>	$rs->fields['form_asuransi'],
					'vke'	=>	$rs->fields['to_asuransi'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$sql = "SELECT to_char(reg_date ,'DD-MM-YYYY') as regdate
				FROM regpatient 
				WHERE regpid = ".$regpid;
		$tgl_reg = $base->dbgetone($sql);
		$tpl->assign(array(
		'Data Perubahan Edit Penjamin' => $base->getLang('Data Perubahan Edit Penjamin'),
		'REGISTRASI'	=> $base->getLang('PENJAMIN'),
		'DISP'			=> ($this->P['ifirm_id']=='') ? 'none' : '',
		'REGPID'		=> $regpid,
		'VPENJAMIN'		=> $cbo_firm,
		'VPENJAMIN_A'	=> $cbo_firm1,
		'VNOPEG'		=> $this->P['nopeg'],
		'VNAMAPEG'		=> $this->P['nama_pegawai'],
		'VBAGIAN'		=> $this->P['bagian'],
		'VGROUP'		=> $this->P['subgroup'],
		'VHUBPEG'		=> $this->P['hub_pegawai'],
		'VCHECK_IPT_0'	=> ($this->P['ins_pay_type']==0)?"checked":"",
		'VCHECK_IPT_1'	=> ($this->P['ins_pay_type']==1)?"checked":"",
		'TGL_MULAI'		=> $base->getLang('Tgl. Mulai'). ' - ' . $base->getLang('Tgl. Selesai'),
		'VTGLMULAI'		=> $this->get_var('tgl_mulai', $tgl_reg),
		'VTGLSELESAI'	=> $this->get_var('tgl_akhir', date('d-m-Y')),
		'TAwal'			=> $base->getLang('Tgl. Awal'),
		'TAkhir'		=> $base->getLang('Tgl. Akhir'),
		'SID'			=> MYSID,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_cancel_merge_bill($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pass = md5($this->get_var('pass')); // yang dientry
		
		$user_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=".$_SESSION['userdata']->login_id);
		
		if($pass != $user_pass)
		{
			$admin_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=1");
			if($pass != $admin_pass)
			{
				return $this->sub_auth_cancel_merge_bill($base, '<center>'.$base->getLang('Please Enter current login password').'!</center><br>');
			}
		}
		$_SESSION['auth_ep'] = true;
		return $this->sub_cancel_merge_bill($base);
	}/*}}}*/
	
	function sub_auth_cancel_merge_bill($base, $alertmsg = '&nbsp;')/*{{{*/
	{
		$_SESSION['auth_ep'] = false;
		$regpid = $this->get_var('regpid');
		$bayi = $this->get_var('bayi');
		
		// cek dulu apakah ada bill yang sudah di simpan
		if($bayi=='yes')
			$cek = $base->dbgetone("SELECT count(bpid) FROM bill_patient_row WHERE old_regpid IS NOT NULL AND regpid=".$regpid);
		else
			$cek = $base->dbgetone("SELECT count(bpid) FROM bill_patient_row WHERE merge_from IS NOT NULL AND regpid=".$regpid);
		
		if($cek > 0)
		{
			die("<script>alert('Tidak dapat melakukan cancel merge karena sudah melakukan simpal bill');window.close();</script>");
		}
		
		// cek sudah ada yang masuk paket apa belum
		if($bayi=='yes')
			$cek = $base->dbgetone("SELECT count(bprid) FROM bill_patient_row WHERE old_regpid IS NOT NULL AND (is_paket = 't' OR ppid IS NOT NULL OR paket_id IS NOT NULL) AND regpid=".$regpid);
		else
			$cek = $base->dbgetone("SELECT count(bprid) FROM bill_patient_row WHERE merge_from IS NOT NULL AND (is_paket = 't' OR ppid IS NOT NULL OR paket_id IS NOT NULL) AND regpid=".$regpid);
		
		if($cek > 0)
		{
			die("<script>alert('Tidak dapat melakukan cancel merge karena sudah masuk dalam paket perawatan. Untuk melakukan cancel merge, keluarkan dari paket terlebih dahulu.');window.close();</script>");
		}
		
		$sql = "SELECT ifirm_id FROM regpatient WHERE regpid=".$regpid;
		$ifirm_id = $base->dbGetOne($sql);	
		$tpl = $base->_get_tpl('cancel_merge_bill.html');
		
		$tpl->assign('DISABLE', 'onLoad="frm.pass.focus();"');

		$tpl->assign(array(
			'REGPID'	=> $regpid,
			'ALERTMSG'	=> $alertmsg,
			'BAYI'		=> $bayi,
			'TITLE'		=> 'PASSWORD',
			'PASSWD'	=> 'Password',
			'ANDA_TIDAK_BISA_EDIT_PENJAMIN'		=>$base->getLang('Anda tidak bisa edit penjamin'),
			'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
			'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'					=>$base->getLang('Silahkan hubungi bagian keuangan'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cancel_merge_bill($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		if($_SESSION['auth_ep'] != true)
		{
			return $this->sub_auth_cancel_merge_bill($base);
		}
		
		$regpid = $this->get_var('regpid');
		$bayi = $this->get_var('bayi');
		
		// KALO SUDAH DI BILL -> BATAL
		$cek_bill = $base->dbgetone("SELECT MAX( bpid ) FROM bill_patient_row WHERE regpid = ".$regpid);
		if($cek_bill > 0)
		{
			die('<script language="javascript">	alert(\'Cancel Merge GAGAL! Sudah ada bill yang disimpan. Cancel bill terlebih dahulu\');	
						window.opener.location.replace(\'?mod=act_search_patient_kasir&pid='.$pid_cancel.'&Submit=Cari&'.MYSID.'#lowest\');window.close();
					</script>');
		}	
		
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);		
		// kalo ga ada cek lagi di paket pasien
		if($cek_paket=='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
			
		if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert(' PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				 return false;
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
				
		$sql = "SELECT * 
				FROM bill_patient_row 
				WHERE regpid=".$regpid." AND ".(($bayi=='yes') ? "old_regpid IS NOT NULL" : "from_regpid IS NOT NULL")."
				ORDER BY bprid";
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			if($bayi=='yes')
				$sqlu = "UPDATE bill_patient_row SET regpid=".$rs->fields['old_regpid'].", old_regpid=NULL, description = replace(description,'Bayi-','') WHERE bprid=".$rs->fields['bprid'];
			else
				$sqlu = "UPDATE bill_patient_row SET regpid=".$rs->fields['from_regpid'].", from_regpid=NULL, merge_from=NULL WHERE bprid=".$rs->fields['bprid'];
				
			$ok = $base->dbQuery($sqlu);
			
			$rs->movenext();
		}				
			
				
		/************* DEBUG ************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/************* DEBUG ************/
		
		if(!ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$sqr = "SELECT a.pid FROM regpatient a WHERE a.regpid=".$regpid;
		$pid_cancel = $base->dbGetOne($sqr);				
		
		$base->kcfg['soft_error'] = false;
		die('<script language="javascript">	alert(\'Cancel Merge Berhasil!\');	
						window.opener.location.replace(\'?mod=act_search_patient_kasir&pid='.$pid_cancel.'&Submit=Cari&'.MYSID.'#lowest\');window.close();
					</script>');
		

		
	}/*}}}*/
	
	function sub_act_edit_penjamin($base)/*{{{*/
	{
		//$base->db->debug = true;# DEBUG
		$regpid = $this->get_var('regpid');
		$sql = "SELECT b.pid, b.is_inpatient, b.ifirm_id, b.ins_pay_type, 
						get_effective_hcid((select a.hcid from vhotel_allbed a where a.hbid = b.current_bed_nr), b.regpid) as req_hcid,
						 b.current_bed_nr, b.fgid 
				FROM regpatient b
				WHERE b.regpid=".$regpid;
		$rs_info = $base->dbQuery($sql);
		$is_inpatient = $rs_info->fields['is_inpatient'];
		
		$old_fgid = $rs_info->fields['fgid'];
		$new_fgid = ($this->P['ifirm_id']=='' || $this->P['ifirm_id'] == 0) ? 1 : $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->P['ifirm_id']);
		
		$old_ifirm_id = $rs_info->fields['ifirm_id'];
		$old_ins_pay_type = $rs_info->fields['ins_pay_type'];
		
		$new_ifirm_id = $this->P['ifirm_id'];
		$arrTglMulai = explode('-', $this->P['tgl_mulai']);
		$tglMulai = $arrTglMulai[2] . '-' . $arrTglMulai[1] . '-' . $arrTglMulai[0];
		$arrTglAkhir = explode('-', $this->P['tgl_selesai']);
		$tglAkhir = $arrTglAkhir[2] . '-' . $arrTglAkhir[1] . '-' . $arrTglAkhir[0];
		$ok = true;
		
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);
		/*if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert('WARNING : PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET DIAGNOSA DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				 return false;
		}*/
		
		//validasi kalo pilihannya jadi private PERINGATAN KEDUA !!!!!		
		$is_ada_unpaid_bill = $base->dbGetOne("SELECT bpid FROM bill_patient WHERE is_closed='f' AND regpid=".$regpid );
			
		if ($is_ada_unpaid_bill !='')
		{
			 echo"<script language='javascript'>alert('WARNING : PROSES TIDAK BISA DILANJUTKAN \\nHarap diproses dulu Bill Guarantor yang belum paid \\nuntuk registrasi yang sama');</script>";
			 echo"<script language='javascript'>window.close();</script>";	
			 return false;
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
	
		if(!empty($this->P['ifirm_id']))
		{
		
			$record['ifirm_id'] 	= $this->P['ifirm_id'];
			$record['firm_member'] 	= $this->get_var('firm_member');
			$record['bagian'] 		= $this->get_var('bagian');
			$record['subgroup'] 	= $this->get_var('subgroup');
			$record['nopeg'] 		= $this->get_var('nopeg');
			$record['nama_pegawai'] = $this->get_var('nama_pegawai');
			$record['hub_pegawai'] 	= $this->get_var('hub_pegawai');
			$record['financial_class_nr'] = 2; // 2 = tipe pembayaran perusahaan
			$record['ins_pay_type']	= $this->P['ins_pay_type'];
			$record['fgid'] 	= $base->dbGetOne('SELECT fgid FROM insurance_firm WHERE ifirm_id='.$this->P['ifirm_id']);
			
			// UPDATE regpatient yang berhubungan dengan penjamin
			$sql = "SELECT fgid, ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai,financial_class_nr,ins_pay_type 
					FROM regpatient 
					WHERE regpid = ".$regpid;
			$rs  = $base->dbQuery($sql);
			$sqlu = $base->db->getUpdateSql($rs, $record);			
			if($sqlu) if($ok) $ok = $base->dbQuery($sqlu);

			if($old_fgid != $new_fgid)  // harga berubah hanya kalau group penjaminnya berbeda
			{				
				if($this->P['ifirm_id']!=$old_ifirm_id || $old_ins_pay_type!=$this->P['ins_pay_type'])
				{				
					$sql = "SELECT * 
							FROM bill_patient_row 
							WHERE bphid NOT IN (16,40) AND regpid=".$regpid." AND 
								  bpid IS NULL AND (DATE(input_date) >= '".$tglMulai."' AND DATE(input_date) <= '".$tglAkhir."')
							ORDER BY bphid";
					$rs  = $base->dbQuery($sql);
					while(!$rs->EOF)
					{
						//echo 'jamin : '.$rs->fields['description'];
						$isInsuranceExcept = $this->_isInsuranceException($base, $this->P['ifirm_id'], $rs->fields['bphid'], $rs->fields['bill_id']);						
						if(!$isInsuranceExcept) {
							$sqlu = $this->_updatePerubahanTarif($base, $rs, $rs_info);	
							if($sqlu) {													
								if($ok) $ok = $base->dbQuery($sqlu);
								else break;
							}
						}							
						$rs->movenext();
					}				
				}	
			}
			
			// SET ke penjamin untuk tagihan yang awalnya standard (jika hanya merubah tanggal)	
			if($this->P['ifirm_id'] > 0 && $old_fgid == $new_fgid)
			{
				$sql = "SELECT * 
						FROM bill_patient_row 
						WHERE bphid NOT IN (16,40) AND regpid=".$regpid." AND 
							  is_dijamin = 'f' AND
							  bpid IS NULL AND (DATE(input_date) >= '".$tglMulai."' AND DATE(input_date) <= '".$tglAkhir."')
						ORDER BY bphid";					
				$rs  = $base->dbQuery($sql);
				while(!$rs->EOF)
				{				
					$isInsuranceExcept = $this->_isInsuranceException($base, $this->P['ifirm_id'], $rs->fields['bphid'], $rs->fields['bill_id']);						
					if(!$isInsuranceExcept) {					
						//echo 'std-jamin : '.$rs->fields['description'];
						
						if($new_fgid > 1) // jika penjamin bukan group standard (hitung ulang)
						{
							$sqlu = $this->_updatePerubahanTarif($base, $rs, $rs_info);	
						}
						else  // jikan penjamin standard (cukup update is_dijamin nya aja)
						{
							$sqlu = "UPDATE bill_patient_row SET is_dijamin ='t' WHERE bprid = ".$rs->fields['bprid'] ;
						}
						
						if($sqlu) {													
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
						}
					}	
					
					$rs->movenext();
				}				
			}
			
			// SET TAGIHAN STANDARD atau UMUM untuk diluar tanggal jaminan						
			$sql = "SELECT * 
					FROM bill_patient_row 
					WHERE bphid NOT IN (16,40) AND regpid=".$regpid." AND 
						  bpid IS NULL AND 
						  (DATE(input_date) < '".$tglMulai."' OR DATE(input_date) > '".$tglAkhir."')
					ORDER BY bphid";					
			$rsx  = $base->dbQuery($sql);
			while(!$rsx->EOF)
			{
				//echo 'std : '.$rsx->fields['description'];
				$sqlx = $this->_updatePerubahanTarif($base, $rsx, $rs_info, -1);
				if($sqlx) {													
					if($ok) $ok = $base->dbQuery($sqlx);
					else break;
				}				
				$rsx->movenext();
			}				
			
		}
		else
		{
			# PASIEN UMUM
			$record['ifirm_id'] 	= 'null';
			$record['firm_member'] 	= 'null';
			$record['bagian'] 		= 'null';
			$record['subgroup'] 	= 'null';
			$record['nopeg'] 		= 'null';
			$record['nama_pegawai'] = 'null';
			$record['hub_pegawai'] 	= 'null';
			$record['financial_class_nr'] = 'null';	
			$record['fgid'] 		= 1;
			$record['ins_pay_type'] = 0;						
			
			// UPDATE regpatient yang berhubungan dengan penjamin
			$sql = "SELECT fgid, ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai,financial_class_nr,ins_pay_type 
					FROM regpatient 
					WHERE regpid = ".$regpid;
			$rs  = $base->dbQuery($sql);
			$sqlu = $base->db->getUpdateSql($rs, $record);			
			if($ok) $ok = $base->dbQuery($sqlu);
			
			if($old_fgid != $new_fgid)  // harga berubah hanya kalai group penjaminnya berbeda
			{
				$sql = "SELECT bprid, regpid, bphid, bill_id, numcount , doctor_id, base_id, from_regpid, ppid
								FROM bill_patient_row 
								WHERE bphid NOT IN (16,40) AND 
											regpid=$regpid AND (DATE(input_date) >= '".$tglMulai."' AND DATE(input_date) <= '".$tglAkhir."') 
								ORDER BY bphid";				
				$rs = $base->dbQuery($sql);
				$i = 0;
				if(!$rs->EOF) while(!$rs->EOF) {
					$sqlu = $this->_updatePerubahanTarif($base, $rs, $rs_info);					
					if($sqlu) {
						if($ok) $ok = $base->dbQuery($sqlu);
						else break;
					}
					
					$rs->moveNext();
				}	
			}
		}
		
		$edit_obat = false;
		
		# UNTUK APOTEK HASIL MERGE
		$rs_obat = $base->dbquery("SELECT DISTINCT from_regpid FROM bill_patient_row WHERE regpid = ".$regpid." AND from_regpid IS NOT NULL");
		
		while(!$rs_obat->EOF) 
		{
			$this->_updatePerubahanTarifApotek($base, $rs_info, $rs_obat->fields['from_regpid'], $ok);
			$rs_obat->movenext();
		}
		
		# UNTUK APOTEK
		$this->_updatePerubahanTarifApotek($base, $rs_info, $regpid, $ok);	
						
		# UNTUK RETUR----------------------------------------------------------
		$rs_retur = $base->dbquery("SELECT a.bprid,
										   a.numcount as numcount_retur,
										   a.amount as amount_retur,
										   b.numcount,
										   b.is_dijamin,
										   coalesce(b.amount,0) as amount,
										   coalesce(b.discount,0) as discount,
										   coalesce(b.potongan,0) as potongan
									FROM bill_patient_row a,
										 bill_patient_row b
									WHERE a.regpid = ".$regpid." AND
										  a.retur_bprid = b.bprid AND
										  a.retur_bprid IS NOT NULL AND
										  a.bpid IS NULL");
										  
		while(!$rs_retur->EOF)
		{
			$rs_retur->fields['numcount'] = ($rs_retur->fields['numcount']==0) ? 1: $rs_retur->fields['numcount'];
		
			$harga_satuan = ($rs_retur->fields['amount'] + $rs_retur->fields['potongan'] + $rs_retur->fields['discount']) / $rs_retur->fields['numcount'];	
			
			$retur = $harga_satuan * $rs_retur->fields['numcount_retur'];
					
			$sqlu = "UPDATE bill_patient_row 
					 SET amount = ".$retur.",real_amount = ".$retur.",
						 sales_rs = ".$retur.",sales_rs_orig = ".$retur.", 
						 potongan = 0, discount = 0, bill_type = 'n',
						 is_dijamin = '".$rs_retur->fields['is_dijamin']."' 
						 , is_fix = NULL
					 WHERE bprid = ".$rs_retur->fields['bprid'];
			if($ok) $ok = $base->dbQuery($sqlu);
			else break;
			
			$rs_retur->moveNext();
		}
		# UNTUK RETUR----------------------------------------------------------------
		
		#KALAU "INSURANCE PAY TYPE NYA" berubah dari sejumlah uang ke jaminan komponen balikin lagi ke kondisi awal sebelum di save draft 
		#(untuk yang group nya sama dan sama2 perusahaan)
		if($old_ins_pay_type == 1 && $this->P['ins_pay_type'] == 0 && $old_fgid == $new_fgid && $old_ifirm_id > 0 && $this->P['ifirm_id'] > 0)
		{
				$sqlu = "UPDATE bill_patient_row 
						 SET amount = amount + potongan + discount,
						 	 cost_dr = cost_dr_orig,
						 	 sales_rs = sales_rs_orig,
						 	 discount = 0, bill_type = 'n',
							 potongan = 0,
						 	 is_fix = NULL
						 WHERE is_fix = 1 AND bpid IS NULL AND regpid = ".$regpid;
				if($ok) $ok = $base->dbQuery($sqlu);
		}
		
		// kalau dari umum ke penjamin atau dari penjamin ke umum dan penjamin group tarifnya standard yang di update cuma is_fix nya
		if(($old_fgid == $new_fgid) && (($old_ifirm_id>0 && $this->P['ifirm_id']<1) || ($old_ifirm_id<1 && $this->P['ifirm_id']>0)))
		{
			$sqlu = "UPDATE bill_patient_row 
					 SET is_fix = NULL
					 WHERE bpid IS NULL AND regpid = ".$regpid;
			if($ok) $ok = $base->dbQuery($sqlu);
		}
		
		$old_ifirm_id = ($old_ifirm_id=='') ? 'null' : $old_ifirm_id;
		$new_ifirm_id = ($new_ifirm_id=='') ? 'null' : $new_ifirm_id;
		# Insert history update perubahan data penjamin
		$sqlu = "INSERT INTO history_edit_penjamin(
								regpid, tgl_mulai, from_ifirm_id, 
								to_ifirm_id, create_id
						) VALUES (
								$regpid, '".$tglMulai."', ".$old_ifirm_id.", 
								".$new_ifirm_id.", ".$_SESSION['userdata']->pid.")";
		if($ok) $ok = $base->dbQuery($sqlu);
				
		/************* DEBUG ************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/************* DEBUG ************/
		
		if(!ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	}/*}}}*/
	
	function _updatePerubahanTarifApotek($base, $rs_info, $regpid, $ok, $merge_ifirm_id="")
	{
		$vfirmID = $this->get_var('ifirm_id',$merge_ifirm_id);		
		$old_fgid = $rs_info->fields['fgid'];
		$old_ifirm_id = $rs_info->fields['ifirm_id'];
		$ok = true;


		# FGID
		$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id='".($vfirmID==''?-1:$vfirmID)."'";		
		$fgid = $base->dbGetOne($sqC);
		if($fgid < 1) $fgid = 1;
		$record['fgid'] = $fgid;
						
		$arrTglMulai = explode('-', $this->P['tgl_mulai']);
		$tglMulai = $arrTglMulai[2] . '-' . $arrTglMulai[1] . '-' . $arrTglMulai[0];
		$arrTglAkhir = explode('-', $this->P['tgl_selesai']);
		$tglAkhir = $arrTglAkhir[2] . '-' . $arrTglAkhir[1] . '-' . $arrTglAkhir[0];
		
		// kalau tidak ada tanggalnya berarti dari merge bill, ganti aja dengan tanggal di registrasi
		if($this->P['tgl_mulai']=='' || $this->P['tgl_selesai']=='')
		{
			$tglMulai = $base->dbgetone('SELECT DATE(reg_date) FROM regpatient where regpid = '.$regpid);
			$tglAkhir = date('Y-m-d');
		}
		
		if($old_fgid != $fgid)
		{
			$sql = "SELECT b.kode_trans_d, b.kode_brg, b.banyak, b.kode_satuan, b.jumlah, b.tuslah, b.embalase, b.is_dijamin
					FROM transaksi a, transaksi_d b
						 LEFT JOIN bill_patient_row x ON b.kode_trans_d = x.bill_id AND x.regpid = {$regpid} AND x.bphid IN (16,40,29,30)
					WHERE b.kode_trans=a.kode_trans AND noreg='{$regpid}' AND 
							x.bpid IS NULL AND a.not_billed IS NOT TRUE AND
						  (date(a.tanggal) >= '".$tglMulai."' AND date(a.tanggal) <= '".$tglAkhir."')";
			$rs = $base->dbQuery($sql);
			
			$total = 0;
			$total_nett = 0;
			$total_dijamin = 0;
			
			if(!$rs->EOF) while((!$rs->EOF)) 
			{
				# START: HARGA PERUSAHAAN
				$sqi = "SELECT KODE_BRG,KODE_SATUAN,harga_JUAL,Harga_askes,Harga_Kesepakatan,hna,persenop,persenip,sellingop,sellingip 
						FROM MST_BARANG where kode_brg='{$rs->fields['kode_brg']}'";
				$ri = $base->dbQuery($sqi);
				
				$sqb = "SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$rs->fields['kode_brg']}' AND trim(KODE_SATUAN) ='".trim($rs->fields['kode_satuan'])."'";			
				$rb = $base->dbQuery($sqb);
				$pIsi = $rb->fields['isikecil'];
							
				$hrgPer = $this->hargaObatPerusahaan($base, $fgid, $rs->fields['kode_brg'], $regpid) * $pIsi;
				
				if($hrgPer==0) // jika masih nol cek harga standard
				{
					$hrgPer = $this->hargaObatPerusahaan($base, 1, $rs->fields['kode_brg'], $regpid) * $pIsi;
					$ambil_standard = 't';
				}
							
				# ISI UPDATEAN						
				$rec['harga_satuan'] = round($hrgPer,0);
				$rec['jumlah'] = round(($rs->fields['banyak'] * $hrgPer) + $rs->fields['tuslah'] + $rs->fields['embalase'],0);			
					
				$doc = $this->_updatePerubahanTarifPuyerApotek($base, $rs, $rs_info, $vfirmID,$regpid);
				$ada = $doc['ada'];
							
				if($ada) // jika racikan
				{
					$ok = $doc['ok'];
					//echo 'joko:'.$doc['total'].':'.$rs->fields['tuslah'].':'.$rs->fields['embalase'];
					$rec['jumlah'] = round($doc['total'] + $rs->fields['tuslah'] + $rs->fields['embalase'],0);								
					$rec['harga_satuan'] = round($rec['jumlah'] / $rs->fields['banyak'],0);
					$total += $rec['jumlah'];				
				} 
				else 
					$total += $rec['jumlah'];								
				
				if($ambil_standard == 't' || $vfirmID < 0)
				{
					$rec['is_dijamin'] = 't';
					$total_nett = $rec['jumlah'];
				}
				else
				{
						if($old_fgid == $fgid && $rs->fields['is_dijamin'] == 'f' && ($old_ifirm_id>0 && $this->P['ifirm_id']>0))
							$rec['is_dijamin'] = 't';
						else
							$rec['is_dijamin'] = 't'; 
								
						$total_dijamin = $rec['jumlah'];
				}
									
				$sqc = "SELECT * FROM transaksi_d WHERE kode_trans_d='{$rs->fields['kode_trans_d']}'";			
				$rc = $base->dbQuery($sqc);
				$sqlu = $base->db->getUpdateSql($rc, $rec);		
								
				if($ok) {
					$ok = $base->dbQuery($sqlu);
				} else break;					
							
				$rs->moveNext();
			}
			
			if($vfirmID > 0) { # pasien perusahaan
				//$total_dijamin = $total;
				//$total_nett = 0;
				$sqlu = "UPDATE transaksi SET 
							status_pasien='JAMINAN PERUSAHAAN', 
							is_perusahaan='t', 
							total=$total,
							total_nett=$total_nett,
							total_dijamin=$total_dijamin 
						WHERE noreg=".$regpid;
			} else {
				//$total_dijamin = 0;
				//$total_nett = $total;
				$sqlu = "UPDATE transaksi SET 
							status_pasien='PASIEN UMUM', 
							is_perusahaan='f',
							total=$total,
							total_nett=$total_nett,
							total_dijamin=$total_dijamin 
						WHERE noreg=".$regpid;
			}
			if($ok) $ok = $base->dbQuery($sqlu);		
		}
		
		// SET ke penjamin untuk tagihan yang awalnya standard (jika hanya merubah tanggal)	
		if($vfirmID > 0 && $old_fgid == $fgid)
		{
			$sql = "SELECT b.kode_trans_d, b.kode_brg, b.banyak, b.kode_satuan, b.jumlah, b.tuslah, b.embalase, b.is_dijamin
					FROM transaksi a, transaksi_d b
						 LEFT JOIN bill_patient_row x ON b.kode_trans_d = x.bill_id AND x.regpid = {$regpid} AND x.bphid IN (16,40,29,30)
					WHERE b.kode_trans=a.kode_trans AND noreg='{$regpid}' AND 
						  b.is_dijamin = 'f' AND
							x.bpid IS NULL AND a.not_billed IS NOT TRUE AND
						  (date(a.tanggal) >= '".$tglMulai."' AND date(a.tanggal) <= '".$tglAkhir."')";
			$rs = $base->dbQuery($sql);
			
			$total = 0;
			$total_nett = 0;
			$total_dijamin = 0;
			
			if(!$rs->EOF) while((!$rs->EOF)) 
			{
				if($fgid > 1) // untuk perusahaan yang groupnya bukan standard
				{
					# START: HARGA PERUSAHAAN
					$sqi = "SELECT KODE_BRG,KODE_SATUAN,harga_JUAL,Harga_askes,Harga_Kesepakatan,hna,persenop,persenip,sellingop,sellingip 
							FROM MST_BARANG where kode_brg='{$rs->fields['kode_brg']}'";
					$ri = $base->dbQuery($sqi);
					
					$sqb = "SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$rs->fields['kode_brg']}' AND trim(KODE_SATUAN) ='".trim($rs->fields['kode_satuan'])."'";			
					$rb = $base->dbQuery($sqb);
					$pIsi = $rb->fields['isikecil'];
								
					$hrgPer = $this->hargaObatPerusahaan($base, $fgid, $rs->fields['kode_brg'], $regpid) * $pIsi;
					
					if($hrgPer==0) // jika masih nol cek harga standard
					{
						$hrgPer = $this->hargaObatPerusahaan($base, 1, $rs->fields['kode_brg'], $regpid) * $pIsi;
						$ambil_standard = 't';
					}
								
					# ISI UPDATEAN						
					$rec['harga_satuan'] = round($hrgPer,0);
					$rec['jumlah'] = round(($rs->fields['banyak'] * $hrgPer) + $rs->fields['tuslah'] + $rs->fields['embalase'],0);			
						
					$doc = $this->_updatePerubahanTarifPuyerApotek($base, $rs, $rs_info, $vfirmID,$regpid);
					$ada = $doc['ada'];
								
					if($ada) // jika racikan
					{
						$ok = $doc['ok'];
						//echo 'joko:'.$doc['total'].':'.$rs->fields['tuslah'].':'.$rs->fields['embalase'];
						$rec['jumlah'] = round($doc['total'] + $rs->fields['tuslah'] + $rs->fields['embalase'],0);								
						$rec['harga_satuan'] = round($rec['jumlah'] / $rs->fields['banyak'],0);
						$total += $rec['jumlah'];				
					} 
					else 
						$total += $rec['jumlah'];								
					
					if($ambil_standard == 't' || $vfirmID < 0)
					{
						$rec['is_dijamin'] = 't';
						$total_nett += $rec['jumlah'];
					}
					else
					{
							if($old_fgid == $fgid && $rs->fields['is_dijamin'] == 'f' && ($old_ifirm_id>0 && $this->P['ifirm_id']>0))
								$rec['is_dijamin'] = 't';
							else
								$rec['is_dijamin'] = 't'; 
									
							$total_dijamin += $rec['jumlah'];
					}
				}
				else // untuk perusahaan yang groupnya standard (cukup is_dijamin nya aja)
				{
					$rec['is_dijamin'] = 't'; 	
					$total_dijamin += $rs->fields['jumlah'];					
				}
				
				$sqc = "SELECT * FROM transaksi_d WHERE kode_trans_d='{$rs->fields['kode_trans_d']}'";			
				$rc = $base->dbQuery($sqc);
				$sqlu = $base->db->getUpdateSql($rc, $rec);		
								
				if($ok) {
					$ok = $base->dbQuery($sqlu);
				} else break;					
							
				$rs->moveNext();
			}
			
			$sqlu = "UPDATE transaksi SET 
						status_pasien='JAMINAN PERUSAHAAN', 
						is_perusahaan='t', 
						total=$total,
						total_nett=$total_nett,
						total_dijamin=$total_dijamin 
					WHERE noreg=".$regpid;
					
			if($ok) $ok = $base->dbQuery($sqlu);
		}
		
		// SET standar di luar tanggal jaminan
		if($vfirmID > 0)
		{
			$sql = "SELECT b.kode_trans_d, b.kode_brg, b.banyak, b.kode_satuan, b.jumlah, b.tuslah, b.embalase, b.is_dijamin
					FROM transaksi a, transaksi_d b
						 LEFT JOIN bill_patient_row x ON b.kode_trans_d = x.bill_id AND x.regpid = {$regpid} AND x.bphid IN (16,40,29,30)
					WHERE b.kode_trans=a.kode_trans AND noreg='{$regpid}' AND 
							x.bpid IS NULL AND a.not_billed IS NOT TRUE AND
						  (date(a.tanggal) < '".$tglMulai."' OR date(a.tanggal) > '".$tglAkhir."')";
			$rs = $base->dbQuery($sql);
			
			$total = 0;
			$total_nett = 0;
			$total_dijamin = 0;
			
			if(!$rs->EOF) while((!$rs->EOF)) 
			{				
				$sqb = "SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$rs->fields['kode_brg']}' AND trim(KODE_SATUAN) ='".trim($rs->fields['kode_satuan'])."'";			
				$rb = $base->dbQuery($sqb);
				$pIsi = $rb->fields['isikecil'];
				
				$hrgPer = $this->hargaObatPerusahaan($base, 1, $rs->fields['kode_brg'], $regpid) * $pIsi;
											
				# ISI UPDATEAN						
				$rec['harga_satuan'] = round($hrgPer,0);
				$rec['jumlah'] = round(($rs->fields['banyak'] * $hrgPer) + $rs->fields['tuslah'] + $rs->fields['embalase'],0);			
					
				$doc = $this->_updatePerubahanTarifPuyerApotek($base, $rs, $rs_info, -1,$regpid);
				$ada = $doc['ada'];
							
				if($ada) // jika racikan
				{
					$ok = $doc['ok'];
					//echo 'joko:'.$doc['total'].':'.$rs->fields['tuslah'].':'.$rs->fields['embalase'];
					$rec['jumlah'] = round($doc['total'] + $rs->fields['tuslah'] + $rs->fields['embalase'],0);								
					$rec['harga_satuan'] = round($rec['jumlah'] / $rs->fields['banyak'],0);
					$total += $rec['jumlah'];				
				} 
				else 
					$total += $rec['jumlah'];								
				
				$rec['is_dijamin'] = 'f';
				$total_nett = $rec['jumlah'];
									
				$sqc = "SELECT * FROM transaksi_d WHERE kode_trans_d='{$rs->fields['kode_trans_d']}'";			
				$rc = $base->dbQuery($sqc);
				$sqlu = $base->db->getUpdateSql($rc, $rec);		
								
				if($ok) {
					$ok = $base->dbQuery($sqlu);
				} else break;					
							
				$rs->moveNext();
			}
			
			$sqlu = "UPDATE transaksi SET 
						status_pasien='PASIEN UMUM', 
						is_perusahaan='f',
						total=$total,
						total_nett=$total_nett,
						total_dijamin=$total_dijamin 
					WHERE noreg=".$regpid;
					
			if($ok) $ok = $base->dbQuery($sqlu);		
		}
		
		return $ok;
	}
	
	function _updatePerubahanTarifPuyerApotek($base, $rx, $rs_info, $vfirmID,$regpid)
	{
		# FGID
		$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id='".($vfirmID==''?-1:$vfirmID)."'";
		$fgid = $base->dbGetOne($sqC);
		if($fgid=='') $fgid = 1;
		$record['fgid'] = $fgid;
		
		$sqd = "SELECT a.kode_trans_d_d, a.kode_brg, a.banyak, a.kode_satuan, a.jumlah
				FROM transaksi_puyer_d a
				WHERE a.kode_trans_d='{$rx->fields['kode_trans_d']}'";
		$rs = $base->dbQuery($sqd);
		$total = 0;
		$ada = false;
		
		$ok = true;
		
		while(!$rs->EOF) 
		{
			$ada = true;			
			$sqi = "SELECT KODE_BRG,KODE_SATUAN,harga_JUAL,Harga_askes,Harga_Kesepakatan,hna,persenop,persenip,sellingop,sellingip 
					FROM MST_BARANG where kode_brg='{$rs->fields['kode_brg']}'";
			$ri = $base->dbQuery($sqi);
			
			$sqb = "SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$rs->fields['kode_brg']}' AND trim(KODE_SATUAN) ='".trim($rs->fields['kode_satuan'])."'";
			$rb = $base->dbQuery($sqb);
			$pIsi = $rb->fields['isikecil'];
						
			$hrgPer = $this->hargaObatPerusahaan($base, $fgid, $rs->fields['kode_brg'], $regpid) * $pIsi;	
			
			# ISI UPDATEAN			
			$rec['harga_satuan'] = round($hrgPer,0);
			$rec['jumlah'] = round($rs->fields['banyak'] * $hrgPer,0);
			$total += $rec['jumlah'];					
							
			$sqc = "SELECT * FROM transaksi_puyer_d WHERE kode_trans_d_d='{$rs->fields['kode_trans_d_d']}'";
			$rc = $base->dbQuery($sqc);
			$sqlu = $base->db->getUpdateSql($rc, $rec);
			if($ok) $ok = $base->dbQuery($sqlu);
			else break;
			
			$rs->moveNext();
		}
		
		$doc['ada'] = $ada;
		$doc['ok'] = $ok;
		$doc['total'] = $total;
		
		return $doc;
	}
	
	function hargaObatPerusahaan($base, $fgid, $kode_brg, $regpid)
	{
		$hcid = $base->dbgetone("SELECT get_effective_hcid(b.hcid,a.regpid)
								 FROM regpatient a 
								 		LEFT JOIN vhotel_allbed b ON a.current_bed_nr = b.hbid 
								 WHERE a.regpid = ".$regpid);
			
		if($hcid =='') $hcid = 0;
		
		$sql = "SELECT selling from mst_harga_perusahaan where fgid='{$fgid}' AND KODE_BRG = '{$kode_brg}' AND hcid = ".$hcid;
		$rs = $base->dbQuery($sql);
		
		$hargaPerusahaan = round($rs->fields['selling'],0);
		
		return $hargaPerusahaan;
	}
	
	function _updatePerubahanTarif($base, $rs, $rs_info, $merge_ifirm_id="")
	{			
		$vfirmID = $this->get_var('ifirm_id', 0);
		if($merge_ifirm_id) $vfirmID = $merge_ifirm_id;
		
		if($vfirmID < 0)  // nilai -1 dari tagihan yang diluar tanggal jaminan
		{
			 $vfirmID = 0;
			 $is_dijamin = 'f';
		}
		else
		{
			 $is_dijamin = 't';
		}
		
		
		
		# FGID
		$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
		$fgid = $base->dbGetOne($sqC);
		if($fgid=='') $fgid = 1;
		$record['fgid'] = $fgid;
				
		if($rs->fields['from_regpid']!='')
		{
			$sql = "SELECT b.pid, b.is_inpatient, b.ifirm_id, b.ins_pay_type, 
						get_effective_hcid((select a.hcid from vhotel_allbed a where a.hbid = b.current_bed_nr), b.regpid) as req_hcid 
				FROM regpatient b

				WHERE b.regpid=".$rs->fields['from_regpid'];
			$rs_info = $base->dbQuery($sql);			
		}
		
		# HCID
		$hcid = $rs_info->fields['req_hcid'];
		$reghcid = $rs_info->fields['req_hcid'];
		if(empty($hcid)) $hcid = 0;
		
		$update = true;
		switch($rs->fields['bphid']) {
			case 1 : // Biaya Registrasi
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 1 AND bprid = " . $rs->fields['bprid'];
						*/
						$sq_main = "SELECT tarif as harga
									    ,0 as cost_dr
										,0 as  cost_jp
										,0 as  cost_other
										,tarif as sales_rs
										,skb
								FROM tarif_statis_group
								WHERE tsid =".$rs->fields['bill_id']." AND fgid = ";			
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 2 : // Biaya Peralatan / Equipment Charges
						/*
						$sqlu = $this->_updateTarifEquipment($base, $rs, $rs_info);
						*/
						$hcid = $base->dbgetone("SELECT b.hcid 
													 FROM patient_alat a,equipment_tarif b 
													 WHERE a.etid = b.etid AND a.paid=".$rs->fields['bill_id']);
						if($hcid =='') $hcid = $reghcid;
						$sq_main = "SELECT (z.cost_dr + z.cost_jp + z.cost_other + z.sales_rs) as harga
											, z.cost_dr
											, z.cost_jp
											, z.cost_other
											, z.sales_rs
											, z.skb
									FROM equipment_tarif z, patient_alat y
									WHERE z.eqid=y.eqid AND y.paid =".$rs->fields['bill_id']." AND z.hcid= $hcid AND z.fgid=";						
									//WHERE z.eqid=".$rs->fields['base_id']." AND z.hcid=$hcid AND z.fgid=";						
						$sqd = $sq_main.$fgid;						
						$rd = $base->dbQuery($sqd);						
						break;
			case 3 : // Biaya Perawatan / Treatment Charges
						/*
						$sqlu = $this->_updateTarifTreatment($base, $rs, $rs_info);
						*/
						$hcid = $base->dbgetone("SELECT b.hcid 
													 FROM patient_tindakan a,poly_tdk_tarif b 
													 WHERE a.pttid = b.pttid AND a.ptid=".$rs->fields['bill_id']);						
						if($hcid =='') $hcid = $reghcid;
						
						$sq_main = "SELECT z.tarif_tdk as harga, z.cost_dr, z.cost_jp, z.cost_other, z.sales_rs, z.skb
									FROM patient_tindakan x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=$hcid AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=";						
						$sqd = $sq_main.$fgid;						
						$rd = $base->dbQuery($sqd);
						break;
			case 4 : // Biaya Laboratorium / Laboratory Charges
						/*
						$sqlu = $this->_updateTarifLaboratorium($base, $rs, $rs_info);
						*/
						$cito_lab = $base->dbgetone("SELECT z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_lab'");
						if($cito_lab=='') $cito_lab = 1;
						
						$sq_main = "SELECT (CASE WHEN a.is_cito=TRUE THEN
												(b.tarif + (b.tarif::double precision * ".$cito_lab."))
											ELSE b.tarif END) as harga
											
										, (CASE WHEN a.is_cito=TRUE THEN
												(b.cost_dr + (b.cost_dr::double precision * ".$cito_lab."))
											ELSE b.cost_dr END) as cost_dr
											
										, (CASE WHEN a.is_cito=TRUE THEN
												(b.cost_jp + (b.cost_jp::double precision * ".$cito_lab."))
											ELSE b.cost_jp END) as cost_jp
											
										, (CASE WHEN a.is_cito=TRUE THEN
												(b.cost_other + (b.cost_other::double precision * ".$cito_lab."))
											ELSE b.cost_other END) as cost_other
											
										, (CASE WHEN a.is_cito=TRUE THEN
												(b.sales_rs + (b.sales_rs::double precision * ".$cito_lab."))
											ELSE b.sales_rs END) as sales_rs
											
										, b.skb
											
								FROM laboratory_order_chem_detail a,laboratory_order_chem c , laboratory_tarif b
								WHERE a.lodid=".$rs->fields['bill_id']." AND a.locid = c.locid AND a.lpid=b.lpid AND b.hcid=coalesce(c.hcid,0) AND b.fgid=";				
						$sqd = $sq_main.$fgid;	
						$rd = $base->dbQuery($sqd);
						break;
			case 5 : // Biaya Radiologi / Radiologi Charges
						/*
						$sqlu = $this->_updateTarifRadiologi($base, $rs, $rs_info);
						*/

						$cito_rad = $base->dbgetone("SELECT z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_rad'");
						if($cito_rad=='') $cito_rad = 1;
						
						$sq_main = "SELECT (CASE WHEN a.is_cito=TRUE THEN 
											(b.tarif_khusus + (b.tarif_khusus::double precision * ".$cito_rad.")) 
											ELSE b.tarif_khusus END) as harga
											
											, (CASE WHEN a.is_cito=TRUE THEN 
											(b.cost_dr + (b.cost_dr::double precision * ".$cito_rad.")) 
											ELSE b.cost_dr END) as cost_dr
											
											, (CASE WHEN a.is_cito=TRUE THEN 
											(b.cost_jp + (b.cost_jp::double precision * ".$cito_rad.")) 
											ELSE b.cost_jp END) as cost_jp
											
											, (CASE WHEN a.is_cito=TRUE THEN 
											(b.cost_other + (b.cost_other::double precision * ".$cito_rad.")) 
											ELSE b.cost_other END) as cost_other
											
											, (CASE WHEN a.is_cito=TRUE THEN 
											(b.sales_rs + (b.sales_rs::double precision * ".$cito_rad.")) 
											ELSE b.sales_rs END) as sales_rs 
											
											,b.skb
											
								FROM radiologi_order a, radiologi_tarif b
								WHERE a.roid=".$rs->fields['bill_id']." AND a.rsid=b.rsid AND b.hcid=coalesce(a.hcid,0) AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 7 : // Biaya Kamar
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 7 AND bprid = " . $rs->fields['bprid'];
						*/						
                       	$sq_main = "SELECT b.tarif as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif as sales_rs 
										, b.skb 
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
						
			case 8 : // Biaya Visite Charges
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 8 AND bprid = " . $rs->fields['bprid'];
						#$sqlu = $this->_updateTarifVisite($base, $rs, $rs_info);
						*/
                        $cekcito = $base->dbgetone("SELECT is_cito FROM kunjungan_dokter WHERE kdid = ".$rs->fields['bill_id']);
                        if($cekcito=='t'){
                            $cg_cito = $base->dbgetone("SELECT z.data::double precision FROM configs_rs z WHERE z.confname='is_cito_visite'");
                        }
						else
							$cg_cito = 0;
                       
					    if($cg_cito == '') $cg_cito = 0;
                       
						$sq_main = "SELECT ((b.tarif_khusus + b.tarif_khusus_p)+((b.tarif_khusus + b.tarif_khusus_p)*$cg_cito)) as harga
										, (b.tarif_khusus+(b.tarif_khusus*$cg_cito)) as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, (b.tarif_khusus_p+(b.tarif_khusus_p*$cg_cito)) as sales_rs 
										, b.skb
								FROM doctor_tarif_visite b
								WHERE b.pid =".$rs->fields['doctor_id']." AND 
									  b.hcid=(SELECT hcid FROM kunjungan_dokter WHERE kdid = ".$rs->fields['bill_id'].") AND 
									  b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 9 : // Biaya ROOM OT
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 9 AND bprid = " . $rs->fields['bprid'];
						*/
						//check tarif untuk pergantian group perusahaan untuk recovery room 
						$sqladd = "";
						
						if ($rs->fields['title']!='kamar_recovery'){
							
							$jam_lebih_rr = "SELECT jam_rr,roomrr FROM or_order WHERE ooid =".$rs->fields['bill_id'];
							$rs_order = $base->dbquery($jam_lebih_rr);
							if ($rs_order->fields['jam_rr']>0){
								
								$sql_tarif =$base->dbgetone("SELECT b.tarif 
											FROM hotel_class a JOIN ob_room_tarif b ON a.hcid = b.hcid 
												 and b.obrid = ".$rs_order->fields['roomrr']." AND b.fgid=".$fgid." and a.hcid = ".$hcid."
											order by a.urutan");
								
								if ($sql_tarif!='' || $sql_tarif!=0){
									$hitung_tarif_rr = $rs_order->fields['jam_rr'] * $sql_tarif;
									$sqladd=" ,rp_lebih_rr = ".$hitung_tarif_rr;
								}
							}
							
							//$sql_tarif = ""
							$squ = "UPDATE or_order SET 
										modify_time='".date('Y-m-d H:i:s')."', 
										modify_id=".$_SESSION['userdata']->pid.",
										is_dijamin = '".$is_dijamin."'
										$sqladd
									WHERE ooid=".$rs->fields['bill_id'];
						}else {
							$squ = "";
						}
							$update = false;
							break;
			case 10 : // Biaya Operator OK
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 10 AND bprid = " . $rs->fields['bprid'];
						*/
						$update = false;
						break;
			case 11 : // Biaya Anastesi OK
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 11 AND bprid = " . $rs->fields['bprid'];
						*/
						$update = false;
						break;
			case 12 : // Biaya Ruang Operasi / OT Room Charges
						#echo '<hr>Biaya Ruang Operasi / OT Room Charges<br>';
						/*
						$squ = "UPDATE or_order_alat SET 
									modify_time='".date('Y-m-d H:i:s')."', 
									modify_id=".$_SESSION['userdata']->pid." WHERE ooaid=".$rs->fields['bill_id'];
						*/
						$update = false;
						break;
			case 14 : // Biaya VK
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 14 AND bprid = " . $rs->fields['bprid'];						
						*/
						$oboid = $base->dbgetone("SELECT oboid FROM ob_order_detail WHERE obodid = ".$rs->fields['bill_id']);
						if($oboid!='')
						{
							$squ = "UPDATE ob_order SET 
										modify_time='".date('Y-m-d H:i:s')."', 
										modify_id=".$_SESSION['userdata']->pid." 
									WHERE oboid=".$oboid;
						}
						$update = false;
						break;
			case 15 : // Biaya PARAMEDIS Kamar / PARAMEDIS Room Charges
						# empty						
						$sq_main = "SELECT b.tarif_service as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif_service as sales_rs 
										, 0 as skb
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 16 : // Obat / Medicine Drugs
						# empty
						$update = false;
						break;
			case 17 : // Biaya Lain-lain
						$sqlu = "UPDATE bill_patient_row 
								 SET bill_type = 'n', 
								 	 amount = (amount+potongan+discount), 
									 discount = 0, 
									 potongan = 0, 
									 is_fix=0 
								 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 17 AND bprid = " . $rs->fields['bprid'];												
						$update = false;
						break;
			case 24 : // Biaya Administrasi Rawat Inap / Inpatient Administration Charges
						# empty
						$update = false;
						break;
			case 25 : // Biaya DOKTER Kamar / DOKTER Room Charges
						# empty
						$sq_main = "SELECT b.tarif_drjaga as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif_drjaga as sales_rs 
										, 0 as skb
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 31 : // harga paket
						$sqd = "SELECT b.tarif as harga
											, 0 as cost_dr
											, 0 as cost_jp
											, 0 as cost_other
											, b.tarif as sales_rs 
											,b.skb
									FROM paket_pasien a, paket_tarif b
									WHERE a.ppid =".$rs->fields['bill_id']." AND 
										  a.prid = b.prid  AND 
										  b.fgid = ".$fgid." AND
										  b.hcid = a.hcid ";
						$rd = $base->dbQuery($sqd);
						break;
			case 40 : // Biaya Pemakaian Obat Ruangan
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 40 AND bprid = " . $rs->fields['bprid'];						
						*/
						$update = false;
						break;
			case 42 : // Biaya Hemodialisa
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 42 AND bprid = " . $rs->fields['bprid'];						
						*/
						$hcid = $base->dbgetone("SELECT b.hcid 
													 FROM hemodialisa_tindakan_list a,poly_tdk_tarif b 
													 WHERE a.pttid = b.pttid AND a.ptid=".$rs->fields['bill_id']);
						if($hcid =='') $hcid = $reghcid;					
						$sq_main = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												 	  z.tarif_tdk
												 ELSE																 -- biasa
												 	  z.tarif_tdk
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												 	  0
												 ELSE																 -- biasa
												 	  z.cost_dr
											END) as cost_dr, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												 	  z.tarif_tdk
												 ELSE																 -- biasa
												 	  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												 	  z.skb
												 ELSE																 -- biasa
												 	  z.skb
											END) as skb
									FROM hemodialisa_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=$hcid AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=";					
						$sqd = $sq_main.$fgid;						
						$rd = $base->dbQuery($sqd);						
						break;
			case 48 : // Biaya Rehab Medik
						/*
						$sqlu = "UPDATE bill_patient_row SET bill_type = 'n', amount = (CASE WHEN real_amount <> 0 THEN real_amount ELSE amount END), discount = 0, potongan = 0 WHERE regpid = ".$rs->fields['regpid']." AND bphid = 48 AND bprid = " . $rs->fields['bprid'];						
						*/  
						$hcid = $base->dbgetone("SELECT b.hcid 
													 FROM rehab_medik_tindakan_list a,poly_tdk_tarif b 
													 WHERE a.pttid = b.pttid AND a.ptid=".$rs->fields['bill_id']);
						if($hcid =='') $hcid = $reghcid;						
						$sq_main = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.tarif_tdk
												 ELSE																			-- biasa
												 	  z.tarif_tdk
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  0
												 ELSE																 			-- biasa
												 	  z.cost_dr
											END) as cost_dr, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.tarif_tdk
												 ELSE																 			-- biasa
												 	  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.skb
												 ELSE																			-- biasa
												 	  z.skb
											END) as skb
									FROM rehab_medik_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=$hcid AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=";						
						$sqd = $sq_main.$fgid;						
						$rd = $base->dbQuery($sqd);
						break;
			default :
						$update = false;
						break;
		}		
		
		if(($rd->EOF || $rd->fields['harga'] == 0)  && $update != false) // jika harga tidak ada atau harganya = 0 maka cek ke tarif standard
		{
			$sqd = $sq_main."1";
			$rd = $base->dbQuery($sqd);
			//$use_standard = 'yes';
			//echo 'test :'.$use_standard;
		}
		
		if($update) 
		{
			
			if($rs->fields['bphid']==7 || $rs->fields['bphid']==15 || $rs->fields['bphid']==25)
			{
				// cek perhitungan toleransi (lihat di titlenya) (untuk biaya kamar, service kamar, dokter jaga kamar)
				$toleransi = $base->dbgetone("SELECT title FROM bill_patient_row WHERE bprid = ".$rs->fields['bprid']." AND title <> '(Tambahan dari Kasir)'");
				
				if($toleransi != '')
					$rs->fields['numcount'] = $rs->fields['numcount'] - 1 + floatval($toleransi);
			}
			
			$tarif = floatval($rd->fields['harga']) * $rs->fields['numcount'];
			$real_amount = floatval($rd->fields['harga']) * $rs->fields['numcount'];
			
			$cost_dr = floatval($rd->fields['cost_dr']) * $rs->fields['numcount'];
			$cost_jp = floatval($rd->fields['cost_jp']) * $rs->fields['numcount'];
			$cost_other = floatval($rd->fields['cost_other']) * $rs->fields['numcount'];
			$sales_rs = floatval($rd->fields['sales_rs']) * $rs->fields['numcount'];
			$skb = floatval($rd->fields['skb']) * $rs->fields['numcount'];
			
			if($real_amount == 0 || $real_amount == '')
				$real_amount = $cost_dr + $cost_jp + $cost_other + $sales_rs;
			
			//echo 'ifirm_id : '.$vfirmID;
			
			if($vfirmID > 0) { # PASIEN ASURANSI
				//$real_amount = 0;
				$rec['ifirm_id'] 	= $vfirmID;
				$rec['firm_member'] 	= $this->get_var('firm_member');
				$rec['bagian'] 		= $this->get_var('bagian');
				$rec['subgroup'] 	= $this->get_var('subgroup');
				$rec['nopeg'] 		= $this->get_var('nopeg');
				$rec['nama_pegawai'] = $this->get_var('nama_pegawai');
				$rec['hub_pegawai'] 	= $this->get_var('hub_pegawai');
				$rec['financial_class_nr'] = 2; // 2 = tipe pembayaran perusahaan
				$rec['ins_pay_type']	= $this->P['ins_pay_type'];
				$rec['fgid'] 	= ($use_standard == 'yes' || $vfirmID < 1) ? 1 : $base->dbGetOne('SELECT fgid FROM insurance_firm WHERE ifirm_id='.$vfirmID);
				$rec['is_dijamin'] 	= ($use_standard == 'yes' || $vfirmID < 1) ? 'f' : 't';
			} else { # PASIEN UMUM				
				$rec['ifirm_id'] 	= 'null';
				$rec['firm_member'] 	= 'null';
				$rec['bagian'] 		= 'null';
				$rec['subgroup'] 	= 'null';
				$rec['nopeg'] 		= 'null';
				$rec['nama_pegawai'] = 'null';
				$rec['hub_pegawai'] 	= 'null';
				$rec['financial_class_nr'] = 'null';
				$rec['fgid'] 	= 1;
				$rec['is_dijamin'] = 'f';
			}
			
			$rec['bill_type'] = 'n';
			$rec['real_amount'] = $real_amount;
			$rec['is_fix'] = 0;
						
			// kalau masuk paket cek cost nya jangan dari masing masing table, tapi cek dari table paket_rawat_detail
			if($rs->fields['ppid'] != '' && $rs->fields['bphid'] != 31)
			{
				$ts_tmp = $base->dbquery("SELECT b.cost_dr,
												 b.cost_jp,
												 b.cost_other,
												 b.sales_rs 
										  FROM paket_pasien a, paket_rawat_detail b
										  WHERE a.ppid =".$rs->fields['ppid']." AND 
												  a.prid = b.prid  AND 
												  b.fgid = ".$fgid." AND
												  b.hcid = ".$hcid." AND
												  b.bphid = ".$rs->fields['bphid']." AND
												  b.item_id = ".$rs->fields['base_id']." ");
				
				$rec['amount'] = 0;
				$rec['discount'] = 0;
				$rec['potongan'] = 0;
				$rec['cost_dr'] = $rs->fields['numcount'] * $ts_tmp->fields['cost_dr'];
				$rec['cost_jp'] = $rs->fields['numcount'] * $ts_tmp->fields['cost_jp'];
				$rec['cost_other'] = $rs->fields['numcount'] * $ts_tmp->fields['cost_other'];
				$rec['sales_rs'] = $rs->fields['numcount'] * $ts_tmp->fields['sales_rs'];
			}
			else
			{
				$rec['amount'] = $tarif;
				$rec['discount'] = 0;
				$rec['potongan'] = 0;
				$rec['cost_dr'] = $cost_dr;
				$rec['cost_jp'] = $cost_jp;
				$rec['cost_other'] = $cost_other;
				$rec['sales_rs'] = $sales_rs;
			}
			
			$rec['cost_dr_orig'] = $cost_dr;
			$rec['cost_jp_orig'] = $cost_jp;
			$rec['cost_other_orig'] = $cost_other;
			$rec['sales_rs_orig'] = $sales_rs;
			$rec['skb_amount'] = $skb;
						
			$arrTglMulai = explode('-', $this->P['tgl_mulai']);
			$tglMulai = $arrTglMulai[2] . '-' . $arrTglMulai[1] . '-' . $arrTglMulai[0];
			$arrTglAkhir = explode('-', $this->P['tgl_selesai']);
			$tglAkhir = $arrTglAkhir[2] . '-' . $arrTglAkhir[1] . '-' . $arrTglAkhir[0];
			
			//echo '<pre>';
			//print_r($rec);
			//echo '<pre>';
			
			$sqc = "SELECT fgid,ifirm_id, amount, discount, cost_dr, cost_jp, cost_other, sales_rs
							, real_amount, potongan, cost_dr_orig, cost_jp_orig, cost_other_orig, sales_rs_orig
							, bill_type,skb_amount, is_dijamin ,is_fix
					FROM bill_patient_row WHERE bprid=".$rs->fields['bprid'];
			$rc = $base->dbQuery($sqc);
			$squ = $base->db->getUpdateSql($rc, $rec);		
			
			//echo $squ;	
		}
		
		return $squ;
	}
	
	function _updateTarifEquipment($base, $rs, $rs_info)
	{
		$vfirmID = $this->get_var('ifirm_id', -1);		
		# FGID
		$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
		$fgid = $base->dbGetOne($sqC);
		if($fgid=='') $fgid = 1;
		$record['fgid'] = $fgid;
		
		if($vfirmID == -1) $is_dijaminnya = 'f';
		else $is_dijaminnya = 't';
		
		$sqlalat = "SELECT a.eqid, a.doctor_id, b.hcid, a.is_tambahan_kasir
								FROM patient_alat a, equipment_tarif b
								WHERE a.etid = b.etid AND a.paid = " . $rs->fields['bill_id'];
		$rs_alat = $base->dbQuery($sqlalat);
		
		# check apakah ada perhitungan tarif khusus
		$sqlCheck = "SELECT is_ctg as ctg_type, faktor_pengurang as ctg_pengurang, 
												max_cost as ctg_max,tarif_alat as ctg_tarif,
   											(tarif_alat/(CASE WHEN (COALESCE(faktor_pengurang,0) > 0) THEN faktor_pengurang 
												ELSE (CASE WHEN tarif_alat > 0 THEN tarif_alat ELSE 1 END) END)) as jml_max 
									FROM equipment WHERE eqid=".$rs_alat->fields['eqid'];
		$rsCheck = $base->dbQuery($sqlCheck);

    # Cari tau nama dokter
    $doctor_name = $base->dbGetOne("SELECT get_doctor_name(".$rs_alat->fields['eqid'].")");
    $doctor_name = '['.$doctor_name.']';
		
		# CEK PASIEN TITIPAN
		#$sqlBed = "SELECT start_date, exit_date FROM patient_bed_usage a WHERE a.hbid = " . $rs_info->fields['current_bed_nr'];
		#$rsBed = $base->dbQuery($sqlBed);
		
		$etid = $base->dbGetOne("SELECT etid FROM equipment_tarif WHERE hcid = ".$rs_alat->fields['hcid']." AND eqid = ".$rs_alat->fields['eqid']." AND fgid = " . $fgid);
		
    if($etid) { # bukan ctg, ada kelas
				$sqlTarif = "SELECT a.longname AS longname,
              							(SELECT ' (' || c.class_name || ')' FROM hotel_class c WHERE c.hcid = b.hcid) as kelas,
              							a.coaid,a.coaid_inpatient, a.coaid_provision, a.gmtid, b.tarif_dokter,b.tarif_bahan_khusus AS tarif_bahan,
              							b.tarif_khusus AS tarif_alat,
              							b.cost_dr,b.cost_jp,b.sales_rs,b.cost_other, b.skb, b.hcid, b.fgid, 
              							(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged
      								FROM equipment_tarif b,equipment a 
      								WHERE a.eqid=b.eqid AND b.etid=$etid";
        $rsTarif = $base->dbQuery($sqlTarif);
				if($rsTarif->EOF) {
					$base->db->rollBackTrans();
					$err = "Tarif Peralatan " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
					die('<script language="javascript">
									alert(\''.$err.'\');
									window.opener.location.reload();
							</script>');
				}
           
				# cek kalo dijaminnya true tp fgidnya 1 berarti ga dijamin
				if($is_dijaminnya == 't' && $fgid == 1) {
					$is_dijaminnya == 'f';
				}
		} else {
			$base->db->rollBackTrans();
			$err = "Tarif Peralatan " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
			die('<script language="javascript">
							alert(\''.$err.'\');
							window.opener.location.reload();
					</script>');	
		}
   
    $tarif_alat = $rsTarif->fields['tarif_alat'] * $rs->fields['numcount'];
    $cost_dr = $rsTarif->fields['cost_dr'] * $rs->fields['numcount'];
		$cost_other = $rsTarif->fields['cost_other'] * $rs->fields['numcount'];
		$sales_rs = $rsTarif->fields['sales_rs'] * $rs->fields['numcount'];
		if($rs_alat->fields['doctor_id'] >= 0) {
			$sales_rs = $sales_rs + $cost_dr;
			$cost_dr = 0;
		}
		
		$dibayar  = $tarif_alat;
    $dijamin  = $rsTarif->fields['skb'];
    $is_askes = $base->dbGetOne("SELECT is_patient_askes(".$rs->fields['regpid'].")");
    $dijamin  = $rsTarif->fields['skb'] * $rs->fields['numcount']; # skb askes
    $dibayar  = $tarif_alat;
    
		if($vfirmID==-1) $vfirmID = 'NULL';
		if($fgid==3) $base_id = $rs_alat->fields['eqid'];
		else $base_id = 'NULL';
		
		$sqlu = "UPDATE bill_patient_row SET
										amount = ".$dibayar.",
										discount = 0,										
										real_amount = ".$tarif_alat.",
										potongan = 0,
										cost_dr = ".$cost_dr.",
										cost_jp = ".$rsTarif->fields['cost_jp'].",
										cost_other = ".$rsTarif->fields['cost_other'].",
										sales_rs = ".$sales_rs.",
										cost_dr_orig = ".$cost_dr.",
										cost_jp_orig = ".$rsTarif->fields['cost_jp'].",
										cost_other_orig = ".$rsTarif->fields['cost_other'].",
										sales_rs_orig = ".$sales_rs.",
										skb_amount = ".$dijamin.",
										base_id = ".$base_id.",
										fgid = ".$fgid.",
										is_dijamin = '".$is_dijaminnya."',
										ifirm_id = ".$vfirmID.",
										bill_type = 'n'
						WHERE bprid = " . $rs->fields['bprid'];
			return $sqlu;
	}
	
	function _updateTarifTreatment($base, $rs, $rs_info)
	{
			$vfirmID = $this->get_var('ifirm_id', -1);		
			# FGID
			$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
			$fgid = $base->dbGetOne($sqC);
			if($fgid=='') $fgid = 1;
			$record['fgid'] = $fgid;
					
			$is_askes = $base->dbGetOne("SELECT is_patient_askes(".$rs->fields['regpid'].")");
			
			# erik nentuin is dijamin
			if($vfirmID == -1) $is_dijaminnya = 'f';
			else $is_dijaminnya = 't';
			
			$sqltreat = "SELECT a.ptiid, a.doctor_id, b.hcid, a.is_tambahan_kasir, a.is_subspecialist, a.is_tub, a.is_mcu  
									FROM patient_tindakan a, poly_tdk_tarif b
									WHERE a.pttid = b.pttid AND a.ptid = " . $rs->fields['bill_id'];
			$rs_treat = $base->dbQuery($sqltreat);
			$ttid = $base->dbGetOne("SELECT COALESCE(ttid,1) FROM person WHERE pid=".$rs->fields['doctor_id']);
			$pttid = $base->dbGetOne("SELECT pttid FROM poly_tdk_tarif WHERE hcid = ".$rs_treat->fields['hcid']." AND ptiid = ".$rs_treat->fields['ptiid']." AND fgid = " . $fgid." AND ttid=".$ttid);
					
			if($pttid) { # ada tarif kelas
				$sqlTarif = "SELECT b.ptiid, b.ptsid, 
													(CASE WHEN b.billname IS NULL OR b.billname='' THEN b.tdkname ELSE b.billname END) as tdkname,
														b.tdkcode, b.coaid, b.is_active, b.specialdata, b.status, b.gmtid,
														b.doctor_share, b.hospital_share, b.is_req_doctor, b.eqid,
														c.tarif_tdk AS tdkprice, d.did, c.fgid, c.hcid, c.fgid,
														(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
														c.hcid, get_effective_hcid(c.hcid,".$rs->fields['regpid'].") AS effective_hcid,
														c.cost_dr, c.cost_jp, c.cost_other, c.sales_rs, c.skb
										FROM poly_tdk_list b, poly_tdk_tarif c, poly_tdk_sub d
										WHERE b.ptiid=c.ptiid AND b.ptiid=".$rs_treat->fields['ptiid']." AND c.pttid=$pttid AND d.ptsid=b.ptsid";
        $rsTarif = $base->dbQuery($sqlTarif);
				if($rsTarif->EOF) {
					$base->db->rollBackTrans();
					$err = "Tarif tindakan " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
					die('<script language="javascript">
										alert(\''.$err.'\');
										window.opener.location.reload();
								</script>');
				}
						
				$dijamin = $rsTarif->fields['skb']; # skb askes								
			} else { ## pttid ga ada
				$base->db->rollBackTrans();
				$err = "Tarif tindakan " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
				die('<script language="javascript">
									alert(\''.$err.'\');
									window.opener.location.reload();
							</script>');
			}	 
					
			$mytarif = $rsTarif->fields['tdkprice'];
			
			# check tarifnya
			if($mytarif <= 0) {
				$base->db->rollBackTrans();
				$err = "Tarif tindakan " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
				die('<script language="javascript">
									alert(\''.$err.'\');
									window.opener.location.reload();
							</script>');
			}
		
			# subspecialist
			if($rs_treat->fields['is_subspecialist'] == 't') {
				$persen_subspecialist = $base->dbGetOne("SELECT INTO persen_subspecialist ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if((empty($persen_subspecialist)) || ($persen_subspecialist <=0))
					$persen_subspecialist = 0.25;
				
				$mytarif = round(($mytarif * (1 + $persen_subspecialist)), -2);
			}
		
			if($dijamin == '') $dijamin = 0;
			if($diskon == '') $diskon = 0;
			# Free Doctor Fee
			$mycost_dr_orig = $rsTarif->fields['cost_dr'];
			$myreal_amount  = $mytarif + $diskon + $dijamin;
			 
			if($rs_treat->fields['is_tub'] == 'f') {
				$mytarif  = $mytarif - $rsTarif->fields['cost_dr'];
				$diskon   = $rsTarif->fields['cost_dr'];
				$rsTarif->fields['cost_dr'] = 0;
			}
		
			$mytarif = ($mytarif*$rs->fields['numcount']);
			$rsTarif->fields['cost_dr']			= $rsTarif->fields['cost_dr']*$rs->fields['numcount'];
			$rsTarif->fields['cost_jp']			= $rsTarif->fields['cost_jp']*$rs->fields['numcount'];
			$rsTarif->fields['cost_other']	= $rsTarif->fields['cost_other']*$rs->fields['numcount'];
			$rsTarif->fields['sales_rs']		= $rsTarif->fields['sales_rs']*$rs->fields['numcount'];
			
			if($rs_treat->fields['is_mcu'] == 't') {
				$sql_mcu = "SELECT c.tarif, c.cost_dr, c.sales_rs 
										FROM mcu_pasien a
										JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=0
										JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=".$rs_treat->fields['ptiid']." 
										WHERE a.regpid=".$rs->fields['regpid'];
				$rs_mcu = $base->dbQuery($sql_mcu);
				$mytarif          = $rs_mcu->fields['tarif'];
				$rsTarif->fields['cost_dr']   = $rs_mcu->fields['cost_dr'];
				$rsTarif->fields['sales_rs']   = $rs_mcu->fields['sales_rs'];
				$rsTarif->fields['cost_jp']    = 0;
				$rsTarif->fields['cost_other'] = 0;
				$my_is_paket      = 't';
			} else {
				$my_is_paket      = 'f';
			}
	
			if($rs_treat->fields['doctor_id'] >= 0) {
				$rsTarif->fields['sales_rs'] = $rsTarif->fields['sales_rs'] + $rsTarif->fields['cost_dr'];
				$rsTarif->fields['cost_dr']  = 0;
			}
			
			if($vfirmID==-1) $vfirmID = 'NULL';
			if($fgid==3) $base_id = $rs_treat->fields['ptiid'];
			else $base_id = 'NULL';
	
			$sqlu = "UPDATE bill_patient_row SET
										amount = ".$mytarif.",
										discount = ".$diskon.",
										real_amount = ".$myreal_amount.",
										potongan = 0,
										cost_dr = ".$rsTarif->fields['cost_dr'].",
										cost_jp = ".$rsTarif->fields['cost_jp'].",
										cost_other = ".$rsTarif->fields['cost_other'].",
										sales_rs = ".$rsTarif->fields['sales_rs'].",
										cost_dr_orig = ".$rsTarif->fields['cost_dr'].",
										cost_jp_orig = ".$rsTarif->fields['cost_jp'].",
										cost_other_orig = ".$rsTarif->fields['cost_other'].",
										sales_rs_orig = ".$rsTarif->fields['sales_rs'].",
										skb_amount = ".$dijamin.",
										base_id = ".$base_id.",
										fgid = ".$fgid.",
										is_dijamin = '".$is_dijaminnya."',
										ifirm_id = ".$vfirmID.",
										bill_type = 'n'
						WHERE bprid = " . $rs->fields['bprid'];
			return $sqlu;
	}
	
	function _updateTarifLaboratorium($base, $rs, $rs_info)
	{
			$vfirmID = $this->get_var('ifirm_id', -1);		
			# FGID
			$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
			$fgid = $base->dbGetOne($sqC);
			if($fgid=='') $fgid = 1;
			$record['fgid'] = $fgid;
			
			$diskon = 0;
			
			$sql_lab = "SELECT a.regpid, a.tester_id, a.order_date, b.ifirm_id, b.is_inpatient, 
												b.req_hcid, a.hcid, c.lpid, c.harga_rujukan, c.is_cito, c.locid, c.is_mcu 
									FROM laboratory_order_chem a,regpatient b, laboratory_order_chem_detail c 
									WHERE a.regpid=b.regpid AND a.locid = c.locid AND c.lodid = " . $rs->fields['bill_id'];
			$rs_lab = $base->dbQuery($sql_lab);
			
			# nentuin fgid
			if($vfirmID==-1) {
				$is_dijaminnya = 'f';
				$fgid = 1;
			} else {
				$is_dijaminnya = 't';
			}
			
			$rs_lab->fields['hcid'] = ($rs_lab->fields['hcid']) ? $rs_lab->fields['hcid'] : 0;
			
			# nentuin tarif
			$sqlTarif = "SELECT d.lpname, COALESCE(b.cost_dr,0) AS cost_dr, COALESCE(b.cost_jp,0) AS cost_jp, 
													COALESCE(b.cost_other,0) AS cost_other, COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
														d.coaid,d.coaid_inpatient,d.coaid_provision,d.coaid_cost,
														(coalesce(b.cost_dr,0)+coalesce(b.cost_jp,0)+coalesce(b.cost_other,0)+coalesce(b.sales_rs,0)) AS tarif,
														(SELECT status FROM laboratory_order_chem WHERE locid=".$rs_lab->fields['locid'].") AS is_cito 
										FROM laboratory_tarif b, laboratory_param d 
										WHERE b.lpid=d.lpid AND d.lpid= ".$rs_lab->fields['lpid']." 
											AND b.hcid=".$rs_lab->fields['hcid']." AND b.fgid = $fgid";
			$rsTarif = $base->dbQuery($sqlTarif);
			if($rsTarif->EOF) {
				if($fgid == 1) {
					$base->db->rollBackTrans();
					$err = "Tarif Laboratorium " . $rs->fields['description'] . " untuk group standar belum ada.";
					die('<script language="javascript">
										alert(\''.$err.'\');
										window.opener.location.reload();
								</script>');
				} else {
					# cek config setting true false
					$confignya = $base->dbGetOne("SELECT data FROM configs_rs a where a.confname = 'rad_tanpa_standarisasi'");
					# jika config ga ada
					if($confignya == NULL || $confignya == '') {
						$base->db->rollBackTrans();
						$err = "Settingan general setup config lab null untuk tarif laboratorium " . $rs->fields['description'] . ", cek tarif gagal.";
						die('<script language="javascript">
											alert(\''.$err.'\');
											window.opener.location.reload();
									</script>');
					}
					
					# jika config false dan dijamin maka standarkan
					if($confignya == 'f' && $vfirmID > -1) {	
						$fgid = 1;
						$is_dijaminnya = 'f';
						
						# nentuin tarif standar
						$sqlTarif = "SELECT d.lpname, COALESCE(b.cost_dr,0) AS cost_dr, COALESCE(b.cost_jp,0) AS cost_jp, 
																COALESCE(b.cost_other,0) AS cost_other, COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
																d.coaid,d.coaid_inpatient,d.coaid_provision,d.coaid_cost,
																(coalesce(b.cost_dr,0)+coalesce(b.cost_jp,0)+coalesce(b.cost_other,0)+coalesce(b.sales_rs,0)) AS tarif,
																(SELECT status FROM laboratory_order_chem WHERE locid=NEW.locid) AS is_cito 
												FROM laboratory_tarif b,laboratory_param d
												WHERE b.lpid=d.lpid AND d.lpid= ".$rs_lab->fields['lpid']." 
													AND b.hcid=".$rs_lab->fields['hcid']." AND b.fgid = $fgid";
						$rsTarif = $base->dbQuery($sqlTarif);
						if($rsTarif->EOF) {
							$base->db->rollBackTrans();
							$err = "Tidak dijamin dan tidak ada harga standar untuk tarif laboratorium " . $rs->fields['description'] . ". Cek Master Data.";
							die('<script language="javascript">
												alert(\''.$err.'\');
												window.opener.location.reload();
										</script>');
						}						
					} else {
						$base->db->rollBackTrans();
						$err = "Tidak dijamin dan tidak ada harga standar untuk tarif laboratorium " . $rs->fields['description'] . ". Cek Master Data.";
						die('<script language="javascript">
											alert(\''.$err.'\');
											window.opener.location.reload();
									</script>');
					}					
				}				
			}
			
			/*echo '<pre>';
			print_r($rs->fields);
			echo '</pre>';*/
			
			# TARIF ASKES : dadan
			$pasien_askes = $base->dbGetOne("SELECT is_patient_askes(".$rs->fields['regpid'].")");
			if($pasien_askes == 't') $is_askes = true;
			
			# harga akhir disesuaikan dengan harga rujukan, krn bisa dirubah-rubah
			if(($rs_lab->fields['harga_rujukan'] == NULL) || ($rs_lab->fields['harga_rujukan'] <= 0) || ($is_askes == 't'))
				$harga_akhir = $rsTarif->fields['tarif'];
			else
				$harga_akhir = $rs_lab->fields['harga_rujukan'];			
			
			if($rs_lab->fields['is_cito'] == 't') {
				$cito_rate = $base->dbGetOne("SELECT a.data FROM configs_rs a WHERE a.confname='is_cito_lab'");
				$harga_akhir = $harga_akhir + ($harga_akhir * $cito_rate);
				$rsTarif->fields['cost_dr'] = $rsTarif->fields['cost_dr'] + ($rsTarif->fields['cost_dr'] * $cito_rate);
				$rsTarif->fields['cost_jp'] = $rsTarif->fields['cost_jp'] + ($rsTarif->fields['cost_jp'] * $cito_rate);
				$rsTarif->fields['sales_rs'] = $rsTarif->fields['sales_rs'] + ($rsTarif->fields['sales_rs'] * $cito_rate);
				$rsTarif->fields['cost_other'] = $rsTarif->fields['cost_other'] + ($rsTarif->fields['cost_other'] * $cito_rate);
				$rsTarif->fields['skb'] = $rsTarif->fields['skb'] + ($rsTarif->fields['skb'] * $cito_rate);				
			} 
			
			# begin : ini adalah mcu
			if($rs_lab->fields['is_mcu'] == NULL || $rs_lab->fields['is_mcu'] == 'f')
				$my_is_paket = 'f';
			else {
				$sql_mcu = "SELECT COALESCE(c.tarif,0) AS tarif, COALESCE(c.cost_dr,0) AS cost_dr, COALESCE(c.sales_rs,0) AS sales_rs
										FROM mcu_pasien a
												JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=8
												JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.lpid=".$rs_lab->fields['lpid']." 
										WHERE a.regpid=(SELECT x.regpid FROM laboratory_order_chem x WHERE x.locid=".$rs_lab->fields['locid'].")";
				$rs_mcu = $base->dbQuery($sql_mcu);
				$harga_akhir = $rs_mcu->fields['tarif']?$rs_mcu->fields['tarif']:0;
				$rsTarif->fields['cost_dr'] = $rs_mcu->fields['cost_dr']?$rs_mcu->fields['cost_dr']:0;
				$rsTarif->fields['sales_rs']= $rs_mcu->fields['sales_rs']?$rs_mcu->fields['sales_rs']:0;
				$rsTarif->fields['cost_jp'] = 0;
				$rsTarif->fields['cost_other'] = 0;
				$my_is_paket = 't';
			}
			# end : ini adalah mcu
			
			if($vfirmID==-1) $vfirmID = 'NULL';
			if($fgid==3) $base_id = $rs_lab->fields['lpid'];
			else $base_id = 'NULL';
			
			$sqlu = "UPDATE bill_patient_row SET
											amount = ".$harga_akhir.",
											discount = ".$diskon.",								
											potongan = 0,			
											cost_dr = ".$rsTarif->fields['cost_dr'].",
											cost_jp = ".$rsTarif->fields['cost_jp'].",
											cost_other = ".$rsTarif->fields['cost_other'].",
											sales_rs = ".$rsTarif->fields['sales_rs'].",
											cost_dr_orig = ".$rsTarif->fields['cost_dr'].",
											cost_jp_orig = ".$rsTarif->fields['cost_jp'].",
											cost_other_orig = ".$rsTarif->fields['cost_other'].",
											sales_rs_orig = ".$rsTarif->fields['sales_rs'].",
											skb_amount = ".$rsTarif->fields['skb'].",
											base_id = ".$base_id.",
											fgid = ".$fgid.",
											is_dijamin = '".$is_dijaminnya."',
											ifirm_id = ".$vfirmID.",
										bill_type = 'n'
							WHERE bprid = " . $rs->fields['bprid'];
			return $sqlu;
	}
	
	function _updateTarifRadiologi($base, $rs, $rs_info)
	{
			$vfirmID = $this->get_var('ifirm_id', -1);		
			# FGID
			$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
			$fgid = $base->dbGetOne($sqC);
			if($fgid=='') $fgid = 1;
			$record['fgid'] = $fgid;
			
			$diskon = 0;
	
			$group_id_perusahaan = $base->dbGetOne("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid=".$rs->fields['regpid']);
			if($group_id_perusahaan=='') $group_id_perusahaan = 1;
			
			$sql_rad = "SELECT a.hcid, a.rsid, a.romid
									FROM radiologi_order a
									WHERE a.roid = " . $rs->fields['bill_id'];
			$rs_rad = $base->dbQuery($sql_rad);
			if($rs_rad->fields['hcid']) {
				$sqlTarif = "SELECT a.jenis_periksa, (SELECT ' ('|| c.class_name || ')' FROM hotel_class c WHERE c.hcid = b.hcid) as kelas, 
												COALESCE(b.tarif_khusus,0) AS stdprice, COALESCE(b.cost_dr,0) AS cost_dr, 
												COALESCE(b.cost_jp,0) AS cost_jp, COALESCE(b.cost_other,0) AS cost_other, 
												COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
												a.coaid, a.coaid_inpatient, a.coaid_provision, a.coaid_cost, 
												(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
												a.gmtid, (SELECT is_cito FROM radiologi_order_mst WHERE romid=".$rs_rad->fields['romid'].") AS is_cito
										FROM radiologi_setup a LEFT JOIN radiologi_tarif b ON (
																						a.rsid=b.rsid AND b.hcid=get_effective_hcid(".$rs_rad->fields['hcid'].",".$rs->fields['regpid'].") AND b.fgid=$group_id_perusahaan)
										WHERE a.rsid=".$rs_rad->fields['rsid'];
				$rsTarif = $base->dbQuery($sqlTarif);				
			} else {
				$sqlTarif = "SELECT a.jenis_periksa, (''::varchar) as kelas, 
												COALESCE(b.tarif_khusus,0) AS stdprice, COALESCE(b.cost_dr,0) AS cost_dr, 
												COALESCE(b.cost_jp,0) AS cost_jp, COALESCE(b.cost_other,0) AS cost_other, 
												COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
												a.coaid, a.coaid_inpatient, a.coaid_provision, a.coaid_cost, 
												(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
												a.gmtid, (SELECT is_cito FROM radiologi_order_mst WHERE romid=".$rs_rad->fields['romid'].") AS is_cito
										FROM radiologi_setup a LEFT JOIN radiologi_tarif b ON (
																						a.rsid=b.rsid AND b.hcid=0 AND b.fgid=$group_id_perusahaan)
										WHERE a.rsid=".$rs_rad->fields['rsid'];
				$rsTarif = $base->dbQuery($sqlTarif);
			}
			
			if($rsTarif->EOF) {
				$base->db->rollBackTrans();
				$err = "Tarif radiologi " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
				die('<script language="javascript">
									alert(\''.$err.'\');
									window.opener.location.reload();
							</script>');
			}
			
			if($rsTarif->fields['is_cito'] == 't') {
				$cito_rate = $base->dbGetOne("SELECT a.data FROM configs_rs a WHERE a.confname='is_cito'");
				$plus_from_cito = ($rsTarif->fields['stdprice'] * $cito_rate);
				$harga_akhir = $rsTarif->fields['stdprice'] + $plus_from_cito;
				$rsTarif->fields['skb'] = $rsTarif->fields['skb'] * (1 + $cito_rate);
			} else $harga_akhir = $rsTarif->fields['stdprice'];
	
			if($harga_akhir == '') {
				$base->db->rollBackTrans();
				$err = "Tarif radiologi " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
				die('<script language="javascript">
									alert(\''.$err.'\');
									window.opener.location.reload();
							</script>');
			}	
	
			# tambahan erik jika amount 0 maka standarkan datanya
			if($vfirmID > -1) $is_dijaminnya = 't';
			else $is_dijaminnya = 'f';
			
			if($harga_akhir == 0) {
				$is_dijaminnya = 'f';
				$group_id_perusahaan = 1;
				
				if($rs_rad->fields['hcid']) {
					$sqlTarif = "SELECT a.jenis_periksa, (SELECT ' ('|| c.class_name || ')' FROM hotel_class c WHERE c.hcid = b.hcid) as kelas,
														COALESCE(b.tarif_khusus,0) AS stdprice, COALESCE(b.cost_dr,0) AS cost_dr, 
														COALESCE(b.cost_jp,0) AS cost_jp, COALESCE(b.cost_other,0) AS cost_other, COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
														a.coaid,a.coaid_inpatient,a.coaid_provision,a.coaid_cost,
														(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
														a.gmtid, (SELECT is_cito FROM radiologi_order_mst WHERE romid=".$rs_rad->fields['romid'].") AS is_cito
												FROM radiologi_setup a
												LEFT JOIN radiologi_tarif b ON (a.rsid=b.rsid AND b.hcid=get_effective_hcid(".$rs_rad->fields['hcid'].",".$rs->fields['regpid'].") 
														AND b.fgid=$group_id_perusahaan)
												WHERE a.rsid=".$rs_rad->fields['rsid'];
						
					if($rsTarif->EOF) {
						$base->db->rollBackTrans();
						$err = "Tarif radiologi " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
						die('<script language="javascript">
										alert(\''.$err.'\');
										window.opener.location.reload();
								</script>');
					}
				} else {
					$sqlTarif = "SELECT a.jenis_periksa, (''::varchar) as kelas, 
													COALESCE(b.tarif_khusus,0) AS stdprice, COALESCE(b.cost_dr,0) AS cost_dr, 
													COALESCE(b.cost_jp,0) AS cost_jp, COALESCE(b.cost_other,0) AS cost_other, 
													COALESCE(b.sales_rs,0) AS sales_rs, COALESCE(b.skb,0) AS skb,
													a.coaid, a.coaid_inpatient, a.coaid_provision, a.coaid_cost, 
													(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
													a.gmtid, (SELECT is_cito FROM radiologi_order_mst WHERE romid=".$rs_rad->fields['romid'].") AS is_cito
											FROM radiologi_setup a LEFT JOIN radiologi_tarif b ON (
																							a.rsid=b.rsid AND b.hcid=0 AND b.fgid=$group_id_perusahaan)
											WHERE a.rsid=".$rs_rad->fields['rsid'];
					$rsTarif = $base->dbQuery($sqlTarif);
					
					if($rsTarif->EOF) {
						$base->db->rollBackTrans();
						$err = "Tarif radiologi " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
						die('<script language="javascript">
										alert(\''.$err.'\');
										window.opener.location.reload();
								</script>');
					}
					
					if($rsTarif->fields['is_cito'] == 't') {
						$cito_rate = $base->dbGetOne("SELECT a.data FROM configs_rs a WHERE a.confname='is_cito'");
						$plus_from_cito = ($rsTarif->fields['stdprice'] * $cito_rate);
						$harga_akhir = $rsTarif->fields['stdprice'] + $plus_from_cito;
						$rsTarif->fields['skb'] = $rsTarif->fields['skb'] * (1 + $cito_rate);
					} else $harga_akhir = $rsTarif->fields['stdprice'];
					
				}
			}
			# end standarisasi harga total 0 berdasarkan config
			
			# begin : ini adalah mcu
			if($rs_lab->fields['is_mcu'] == NULL || $rs_lab->fields['is_mcu'] == 'f')
				$my_is_paket = 'f';
			else {
				$sql_mcu = "SELECT c.tarif, c.cost_dr, c.sales_rs
										FROM mcu_pasien a
												JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=8
												JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.lpid=".$rs_lab->fields['lpid']." 
										WHERE a.regpid=".$rs->fields['regpid'];
				$rs_mcu = $base->dbQuery($sql_mcu);
				$harga_akhir = $rs_mcu->fields['tarif'];
				$rsTarif->fields['cost_dr'] = $rs_mcu->fields['cost_dr'];
				$rsTarif->fields['sales_rs']= $rs_mcu->fields['sales_rs'];
				$rsTarif->fields['cost_jp'] = 0;
				$rsTarif->fields['cost_other'] = 0;
				$my_is_paket = 't';
			}
			# end : ini adalah mcu
			
			if($vfirmID==-1) $vfirmID = 'NULL';
			if($fgid==3) $base_id = $rs_lab->fields['lpid'];
			else $base_id = 'NULL';
			
			$sqlu = "UPDATE bill_patient_row SET
											amount = ".$harga_akhir.",
											discount = ".$diskon.",					
											potongan = 0,						
											cost_dr = ".$rsTarif->fields['cost_dr'].",
											cost_jp = ".$rsTarif->fields['cost_jp'].",
											cost_other = ".$rsTarif->fields['cost_other'].",
											sales_rs = ".$rsTarif->fields['sales_rs'].",
											cost_dr_orig = ".$rsTarif->fields['cost_dr'].",
											cost_jp_orig = ".$rsTarif->fields['cost_jp'].",
											cost_other_orig = ".$rsTarif->fields['cost_other'].",
											sales_rs_orig = ".$rsTarif->fields['sales_rs'].",
											skb_amount = ".$rsTarif->fields['skb'].",
											base_id = ".$base_id.",
											fgid = ".$fgid.",
											is_dijamin = '".$is_dijaminnya."',
											ifirm_id = ".$vfirmID.",
										bill_type = 'n'
							WHERE bprid = " . $rs->fields['bprid'];
			return $sqlu;
	}
	
	function _updateTarifVisite($base, $rs, $rs_info)
	{
			$vfirmID = $this->get_var('ifirm_id', -1);		
			# FGID
			$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
			$fgid = $base->dbGetOne($sqC);
			if($fgid=='') $fgid = 1;
			$record['fgid'] = $fgid;
			
			if($vfirmID) $is_dijaminnya = 't';
			else $is_dijaminnya = 'f';
			
			$sql_vis = "SELECT a.hcid, a.pid, a.status 
									FROM kunjungan_dokter a
									WHERE a.kdid = " . $rs->fields['bill_id'];
			$rs_vis = $base->dbQuery($sql_vis);
			
			# nentuin tarif
			$sqlTarif = "SELECT b.dtvid,b.pid,b.hcid,b.status,
												 (COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) AS tarif_khusus,
												 a.nama,(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=".$rs->fields['regpid'].") AS patient_discharged,
												 get_effective_hcid(".$rs_vis->fields['hcid'].",".$rs->fields['regpid'].") AS real_hcid,
												 (SELECT ifirm_id FROM regpatient WHERE regpid=".$rs->fields['regpid'].") as ifirm_id
												 ,b.tarif_khusus AS mydr_cost, b.tarif_khusus_p AS myrs_cost, b.skb
									FROM doctor_tarif_visite b,list_dokter a, emp f
									WHERE b.pid=a.pid AND a.pid=f.pid AND b.pid=".$rs_vis->fields['pid']." AND b.hcid=".$rs_vis->fields['hcid']." AND b.fgid = $fgid";
			$rsTarif = $base->dbQuery($sqlTarif);
			
			if($rsTarif->EOF || $rsTarif->fields['tarif_khusus']==0) {
				# kalau fgidnya 1 ga bs insert
				if($fgid == 1) {
					 $base->db->rollBackTrans();
						$err = "Tarif visite " . $rs->fields['description'] . " untuk group perusahaan ini belum ada.";
						die('<script language="javascript">
										alert(\''.$err.'\');
										window.opener.location.reload();
								</script>');
				}
			}
			/*IF NOT FOUND OR myrow.tarif_khusus = 0 THEN       
				 --kalau fgidnya 1 ga bs insert
				IF myfgid = 1 THEN
					IF new.status IS NULL THEN
						RAISE EXCEPTION '<script language="javascript">window.location.replace(\'?mod=patient_ops_select_catper&page=soap&pid=%&regpid=%\');alert(\'Tarif dokter belum dibuat\');</script>',NEW.pid,NEW.regpid;
					ELSE
						RAISE EXCEPTION '<script language="javascript">window.location.replace(\'?mod=penata_rekening_frame&cmd=add_visite_dokter&penrek=yes&pid=%&regpid=%\');alert(\'Tarif dokter belum dibuat\');</script>',NEW.pid,NEW.regpid;
					END IF;
				ELSE
				
					--cek config setting true false
					SELECT INTO confignya data 
					FROM configs_rs a where a.confname = 'visite_tanpa_standarisasi';
					--jika config ga ada
					IF confignya IS NULL OR confignya = '' THEN
						RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config lab null, cek tarif gagal");history.go(-1);</script>';
					END IF;  
					IF confignya = 't' AND confignya = 'f' THEN
						RAISE EXCEPTION '<script language="javascript">alert("Settingan general setup config radiologi bukan f / t, cek tarif gagal");history.go(-1);</script>';
					END IF;
					
					--jika config false dan dijamin maka standarkan
					IF confignya='f' AND myifirm_id IS NOT NULL THEN
						myfgid := 1;
						is_dijaminnya := FALSE;
						
						--nentuin tarif standar
						SELECT INTO myrow b.dtvid,b.pid,b.hcid,b.status,
						(COALESCE(b.tarif_khusus,0) + COALESCE(b.tarif_khusus_p,0)) AS tarif_khusus,
						a.nama,(SELECT c.is_discharged FROM regpatient c WHERE c.regpid=NEW.regpid) AS patient_discharged,
						get_effective_hcid(NEW.hcid,NEW.regpid) AS real_hcid,
						(SELECT ifirm_id FROM regpatient WHERE regpid=NEW.regpid) as ifirm_id
						,b.tarif_khusus AS mydr_cost
						,b.tarif_khusus_p AS myrs_cost
						, b.skb
						FROM doctor_tarif_visite b,list_dokter a, emp f
						WHERE b.pid=a.pid AND a.pid=f.pid AND b.pid=NEW.pid AND b.hcid=NEW.hcid AND b.fgid = myfgid;
						
						IF NOT FOUND OR myrow.tarif_khusus = 0 THEN
							IF new.status IS NULL THEN
								RAISE EXCEPTION '<script language="javascript">window.location.replace(\'?mod=patient_ops_select_catper&page=soap&pid=%&regpid=%\');alert(\'Tarif dokter belum dibuat\');</script>',NEW.pid,NEW.regpid;
							ELSE
								RAISE EXCEPTION '<script language="javascript">window.location.replace(\'?mod=penata_rekening_frame&cmd=add_visite_dokter&penrek=yes&pid=%&regpid=%\');alert(\'Tarif dokter belum dibuat\');</script>',NEW.pid,NEW.regpid;
							END IF;
						END IF;
						
					ELSE
						RAISE EXCEPTION '<script language="javascript">alert("Tidak dijamin dan tidak ada harga standar. Cek Master Data.");history.go(-1);</script>';
					END IF;
					
				END IF; 
			END IF;*/
			
			if($vfirmID==-1) $vfirmID = 'NULL';
			if($fgid==3) $base_id = $rs_lab->fields['lpid'];
			else $base_id = 'NULL';
			
			$sqlu = "UPDATE bill_patient_row SET
											amount = ".$harga_akhir.",
											discount = ".$diskon.",											
											cost_dr = ".$rsTarif->fields['cost_dr'].",
											cost_jp = ".$rsTarif->fields['cost_jp'].",
											cost_other = ".$rsTarif->fields['cost_other'].",
											sales_rs = ".$rsTarif->fields['sales_rs'].",
											cost_dr_orig = ".$rsTarif->fields['cost_dr'].",
											cost_jp_orig = ".$rsTarif->fields['cost_jp'].",
											cost_other_orig = ".$rsTarif->fields['cost_other'].",
											sales_rs_orig = ".$rsTarif->fields['sales_rs'].",
											skb_amount = ".$rsTarif->fields['skb'].",
											base_id = ".$base_id.",
											fgid = ".$fgid.",
											is_dijamin = '".$is_dijaminnya."',
											ifirm_id = ".$vfirmID.",
											bill_type = 'n'
							WHERE bprid = " . $rs->fields['bprid'];
			return $sqlu;
	}
	
	function _updatePerubahanTarifOLD($base, $rs, $rs_info)
	{
		$vfirmID = $this->get_var('ifirm_id', -1);		
		# FGID
		$sqC = "SELECT fgid FROM insurance_firm WHERE ifirm_id=".$vfirmID;
		$fgid = $base->dbGetOne($sqC);
		if($fgid=='') $fgid = 1;
		$record['fgid'] = $fgid;
		
		# HCID
		$hcid = $rs_info->fields['req_hcid'];
		if(empty($hcid)) $hcid = 0;
		
		//echo $rs->fields['bphid'];
		
		$update = true;
		switch($rs->fields['bphid']) {
			case 1 : // Administrasi / Administration
						# empty
						$update = false;
						break;
			case 2 : // Biaya Peralatan / Equipment Charges
						# echo '<hr>Biaya Peralatan / Equipment Charges<br>';
						$sq_main = "SELECT (z.cost_dr + z.cost_jp + z.cost_other + z.sales_rs) as harga
											, z.cost_dr
											, z.cost_jp
											, z.cost_other
											, z.sales_rs
											, z.skb
									FROM equipment_tarif z
									WHERE z.eqid=".$rs->fields['base_id']." AND z.hcid=$hcid AND z.fgid=";						
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 3 : // Biaya Perawatan / Treatment Charges
						# echo '<hr>Biaya Perawatan / Treatment Charges<br>';
						$sq_main = "SELECT z.tarif_tdk as harga, z.cost_dr, z.cost_jp, z.cost_other, z.sales_rs, z.skb
									FROM patient_tindakan x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=$hcid AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=";						
						$sqd = $sq_main.$fgid;						
						$rd = $base->dbQuery($sqd);
						break;
			case 4 : // Biaya Laboratorium / Laboratory Charges
						# echo '<hr>Biaya Laboratorium / Laboratory Charges<br>';
						# kenaikan cito : table configs_rs
						# tidak ada tarif tipe nya jadi langsung aja group perusahaan
						$sq_main = "SELECT (CASE WHEN a.is_cito=TRUE THEN
											(b.tarif + (b.tarif::double precision * (SELECT z.data::double precision FROM configs_rs z WHERE z.confname='is_cito')))
										ELSE b.tarif END) as harga
										, b.cost_dr, b.cost_jp, b.cost_other, b.sales_rs, b.skb
								FROM laboratory_order_chem_detail a, laboratory_tarif b
								WHERE a.lodid=".$rs->fields['bill_id']." AND a.lpid=b.lpid AND b.hcid=$hcid AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);						
						break;
			case 5 : // Biaya Radiologi / Radiology Charges
						# echo '<hr>Biaya Radiologi / Radiology Charges<br>';
						# kenaikan cito : table configs_rs
						# tidak ada tarif tipe nya jadi langsung aja group perusahaan
						$sq_main = "SELECT (CASE WHEN (SELECT x.is_cito FROM radiologi_order_mst x WHERE x.romid=a.romid)=TRUE THEN 
											(b.tarif_khusus + (b.tarif_khusus::double precision * (SELECT z.data::double precision FROM configs_rs z WHERE z.confname='is_cito'))) 
										ELSE b.tarif_khusus END) as harga, b.cost_dr, b.cost_jp, b.cost_other, b.sales_rs , b.skb
								FROM radiologi_order a, radiologi_tarif b
								WHERE a.roid=".$rs->fields['bill_id']." AND a.rsid=b.rsid AND b.hcid=$hcid AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 7 : // Biaya Kamar / Room Charges
						# empty
						$sq_main = "SELECT b.tarif as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif as sales_rs 
										, b.skb
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 8 : // Kunjungan Dokter / Doctor Visite
						#echo '<hr>Kunjungan Dokter / Doctor Visite<br>';						
						$sq_main = "SELECT (b.tarif_khusus + b.tarif_khusus_p) as harga
										, b.tarif_khusus as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif_khusus_p as sales_rs 
										, b.skb
								FROM doctor_tarif_visite b
								WHERE b.pid =".$rs->fields['doctor_id']." AND b.hcid=$hcid AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 9 : // Biaya Ruang Operasi / OT Room Charges
						#echo '<hr>Biaya Ruang Operasi / OT Room Charges<br>';
						$squ = "UPDATE or_order SET 
									modify_time='".date('Y-m-d H:i:s')."', 
									modify_id=".$_SESSION['userdata']->pid." WHERE ooid=".$rs->fields['bill_id'];
						$update = false;
						break;
			case 10 : // Biaya Tindakan Operasi / Operating Theatre Charges						
						$update = false;
						break;
			case 11 : // Jasa Anastesi / Anasthetist Fee						
						$update = false;
						break;
			case 14 : // Biaya Tindakan di Kamar Bersalin / Treatment Charges in VK
						#echo '<hr>Biaya Tindakan di Kamar Bersalin / Treatment Charges in VK<br>';
						$squ = "UPDATE ob_order SET 
									modify_time='".date('Y-m-d H:i:s')."', 
									modify_id=".$_SESSION['userdata']->pid." WHERE oboid=".$rs->fields['bill_id'];
						$update = false;
						break;
			case 15 : // Biaya PARAMEDIS Kamar / PARAMEDIS Room Charges
						# empty
						$sq_main = "SELECT b.tarif_service as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif_service as sales_rs 
										, 0 as skb
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 16 : // Obat / Medicine Drugs
						# empty
						$update = false;
						break;
			case 17 : // Lain-lain / Miscellaneous
						# empty
						$update = false;
						break;
			case 24 : // Biaya Administrasi Rawat Inap / Inpatient Administration Charges
						# empty
						$update = false;
						break;
			case 25 : // Biaya DOKTER Kamar / DOKTER Room Charges
						# empty
						$sq_main = "SELECT b.tarif_drjaga as harga
										, 0 as cost_dr
										, 0 as cost_jp
										, 0 as cost_other
										, b.tarif_drjaga as sales_rs 
										, 0 as skb
								FROM hotel_tarif b
								WHERE b.hcid =".$rs->fields['base_id']." AND b.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			case 40 : // Consumables Medical Supplies
						# empty
						$update = false;
						break;
			case 41 : // Ambulance
						#echo '<hr>Ambulance<br>';
						$sq_main = "SELECT z.tarif_tdk as harga, z.cost_dr, z.cost_jp, z.cost_other, z.sales_rs, z.skb
								FROM patient_tindakan x, poly_tdk_list y, poly_tdk_tarif z
								WHERE x.ptid=".$rs->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
									  AND z.hcid=$hcid AND z.ttid=(SELECT a.ttid FROM person a WHERE a.pid=x.doctor_id) AND z.fgid=";				
						$sqd = $sq_main.$fgid;
						$rd = $base->dbQuery($sqd);
						break;
			default :
						$update = false;
						break;
		}
						
		if(($rd->EOF || $rd->fields['harga'] == 0)  && $update != false) // jika harga tidak ada atau harganya = 0 maka cek ke tarif standard
		{
			$sqd = $sq_main."1";
			$rd = $base->dbQuery($sqd);
		}
		
		if($update) 
		{
			$tarif = floatval($rd->fields['harga']) * $rs->fields['numcount'];
			$real_amount = floatval($rd->fields['harga']) * $rs->fields['numcount'];
			$cost_dr = floatval($rd->fields['cost_dr']) * $rs->fields['numcount'];
			$cost_jp = floatval($rd->fields['cost_jp']) * $rs->fields['numcount'];
			$cost_other = floatval($rd->fields['cost_other']) * $rs->fields['numcount'];
			$sales_rs = floatval($rd->fields['sales_rs']) * $rs->fields['numcount'];
			$skb = floatval($rd->fields['skb']) * $rs->fields['numcount'];
			
			if(!empty($this->P['ifirm_id'])) { # PASIEN ASURANSI
				$real_amount = 0;
				$rec['ifirm_id'] 	= $vfirmID;
				$rec['firm_member'] 	= $this->get_var('firm_member');
				$rec['bagian'] 		= $this->get_var('bagian');
				$rec['subgroup'] 	= $this->get_var('subgroup');
				$rec['nopeg'] 		= $this->get_var('nopeg');
				$rec['nama_pegawai'] = $this->get_var('nama_pegawai');
				$rec['hub_pegawai'] 	= $this->get_var('hub_pegawai');
				$rec['financial_class_nr'] = 2; // 2 = tipe pembayaran perusahaan
				$rec['ins_pay_type']	= $this->P['ins_pay_type'];
				$rec['fgid'] 	= $base->dbGetOne('SELECT fgid FROM insurance_firm WHERE ifirm_id='.$this->P['ifirm_id']);
			} else { # PASIEN UMUM				
				$rec['ifirm_id'] 	= 'null';
				$rec['firm_member'] 	= 'null';
				$rec['bagian'] 		= 'null';
				$rec['subgroup'] 	= 'null';
				$rec['nopeg'] 		= 'null';
				$rec['nama_pegawai'] = 'null';
				$rec['hub_pegawai'] 	= 'null';
				$rec['financial_class_nr'] = 'null';
				$rec['fgid'] 	= 1;
			}
			
			$rec['bill_type'] = 'n';
			$rec['amount'] = $tarif;
			$rec['real_amount'] = $real_amount;
			$rec['discount'] = 0;
			$rec['potongan'] = 0;
			$rec['cost_dr'] = $cost_dr;
			$rec['cost_dr_orig'] = $cost_dr;
			$rec['cost_jp'] = $cost_jp;
			$rec['cost_jp_orig'] = $cost_jp;
			$rec['cost_other'] = $cost_other;
			$rec['cost_other_orig'] = $cost_other;
			$rec['sales_rs'] = $sales_rs;
			$rec['sales_rs_orig'] = $sales_rs;
			$rec['skb_amount'] = $skb;
			
			$arrTglMulai = explode('-', $this->P['tgl_mulai']);
			$tglMulai = $arrTglMulai[2] . '-' . $arrTglMulai[1] . '-' . $arrTglMulai[0];
			$arrTglAkhir = explode('-', $this->P['tgl_selesai']);
			$tglAkhir = $arrTglAkhir[2] . '-' . $arrTglAkhir[1] . '-' . $arrTglAkhir[0];
			
			$sqc = "SELECT fgid,ifirm_id, amount, discount, cost_dr, cost_jp, cost_other, sales_rs
							, real_amount, potongan, cost_dr_orig, cost_jp_orig, cost_other_orig, sales_rs_orig
							, bill_type,skb_amount, is_dijamin 
					FROM bill_patient_row WHERE bprid=".$rs->fields['bprid']." AND (DATE(input_date) >= '".$tglMulai."' AND DATE(input_date) <= '".$tglAkhir."')";
			$rc = $base->dbQuery($sqc);
			$squ = $base->db->getUpdateSql($rc, $rec);			
		}
		
		return $squ;
	}

    	function sub_patient_admit_detail_jalan($base)/*{{{*/
    	{
            $base->kcfg['debug_level'] = 2;
	        $d = new dateparse;
	        $pid = @intval($this->get_var('pid'));
	        $regpid = @intval($this->Q['regpid']);
		$tpl = $base->_get_tpl('patient_admit_detail.html');
        	//TODO kalo udah di discharged, masih bisa di edit ?        		
		if ($pid==0)
        {
            $hide = "display:none;";
        }
		//cek configurasi true atau tidak
		$tracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='print_tracer_pemakaian'");
		$vtracer = 'none';
		if($tracer=='t'){
			$vtracer = '';	
		}
        
        $tpl->assign(array(
			'VREGPID'=>$regpid,
			'VTRACER'=>$vtracer,
			'VPID'=>$pid,
			'VPOPHEIGHT'=>225,
			'SID'=>MYSID,
            'HIDE'=>$hide
			
		));			
		$tpl->assign('Cetak_Kartu_ID_Perusahaan',$base->getLang('Cetak Label'));	
		$tpl->assign('Cetak_Label_RM',$base->getLang('Label RM'));
		$tpl->defineDynamicBlock(array('inap','edit','odc'));

        	$back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" ".$base->getLang('Kembali')." \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        	($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;
	
        	//ilangin block 'inap'
        	$tpl->assign('inap','');
        	$tpl->assign('odc','');

    		if ($regpid == '') $regpid = $this->P['regpid'];
    			$regpid = @intval($regpid);

    		$sql = "SELECT b.dsid,
              		    a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
                        a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,c.dept_code,
                	    date_part('month',b.reg_date) as month,
                	    date_part('year',b.reg_date) as year,
                        (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
                        (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			            c.name_formal,c.is_sub_dept,
                	    (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
			            (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
			            b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,a.vip_position,b.no_urut,b.emg_type,
                        b.mobile_nr_bebas,b.ph_code_bebas,b.ph_nr_bebas
            		FROM person a,regpatient b, department c
            		WHERE
                            	b.regpid='{$regpid}' AND
                            	a.pid=b.pid AND
                            	b.current_dept_nr = c.did
			";
                        //b.parent_regpid IS NULL AND

    		$rs = $base->dbquery($sql);
            //var_dump($sql);
		if($rs->fields['emg_type']!=''){
			$emg_type=$rs->fields['emg_type'];
			$tpl->assign(array(
				'DISP_EMGTYPE' 		=> '',
				'Emergency_Type'	=>$base->getLang('Tipe Emergensi'),
				'VEmergency_Type'	=>$emg_type,
			));
			
		}
		else
			$tpl->assign('DISP_EMGTYPE', 'none');
			
    		if ($rs->EOF){
      			$this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      			return;
    		}

        	//tipe pembayaran 7 SEPTEMBER
        		$tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);

        	//status keluar / masuk
        	if ($rs->fields['is_discharged'] == 't') { //sudah keluar
            		$pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        	}
        	else{
            		//$pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
            		$pstatus = '<font color="red">'.$base->getLang('Sudah Terdaftar').'</font>';
        	}

        	$dept = $rs->fields['current_dept_nr'] ;
        	if($dept != '18' && $dept != '15' && $dept != '16' && $dept != '23' && $dept != '24' && $dept != '27' && $dept != '45' ){
            		$wlist = "<a href=\"?mod=poly_wait_list&did=".$rs->fields['current_dept_nr']."&d=".$rs->fields['day']."&m=".$rs->fields['month']."&y=".$rs->fields['year']."&dsid=".$rs->fields['dsid']."&".MYSID."\" onclick=\"window.parent.location.replace(this.href);\"><img src=\"images/patient_report.gif\" border=\"0\" align=\"absmiddle\">&nbsp;".$base->getLang('Lihat')." Waiting List</a>";
        	}else{
            		$wlist = "";
        	}

        	//sql patient yg sedang dirawat ?
        	$sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.referrer_internal_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";
        	$rs_doc = $base->dbquery($sql);
        	if (!$rs_doc->EOF){
            		$diagnosa = $rs_doc->fields['referrer_diagnosis'];
            		$dokter = ($rs_doc->fields['referrer_internal_dr']!='')?$this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr'])):$rs_doc->fields['doctor']  ;
            		if ($rs->fields['referrer_dr']=='Dalam R.S.'){
	                	$rujuk = '<tr valign="top">
	            		<td height="20" align="left" class="label">'.$base->getLang('Nama Dokter').'</td>
	            		<td height="20" colspan="3" align="left">'.$dokter.'</td>
	          		</tr>';
            		}
	            	elseif ($rs->fields['referrer_dr']=='Dari Luar'){
	                	$rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rs_doc->fields['rdid']}'");
	                	$rujuk = '<tr valign="top">
	            		<td height="20" align="left" class="label">'.$base->getLang('Nama Perujuk').'</td>
	            		<td height="20" colspan="3" align="left">'.$rs_doc->fields['referrer_name'].'</td></tr>';
						$rujuk = $rujuk.'<tr valign="top">
	            		<td height="20" align="left" class="label">'.$base->getLang('Telp Perujuk').'</td>
	            		<td height="20" colspan="3" align="left">'.$base->dbGetOne('select telp from perujuk_luar where plid='.($rs->fields['id_perujuk_luar']?$rs->fields['id_perujuk_luar']:'-1')).'</td></tr>';
	                	$rujuk = $rujuk.'<tr valign="top">
	            		<td height="20" align="left" class="label">'.$base->getLang('Alamat Perujuk').'</td>
	            		<td height="20" colspan="3" align="left">'.$rs_doc->fields['referrer_address'].'</td></tr>';
	            	}else{
	                	$rujuk = '';
	            	}
        	}

        	if($rs->fields['dept_code']=='ugd' || $rs->fields['dept_code']=='rehab' || 1==1){
            		$ugd_tracer = "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Cetak Tracer')."\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">";
        	}
        	else{
        		$ugd_tracer =" ";
        	}       
        	if($rs->fields['is_sub_dept']=='t'){
          		$charge="<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Charge Slip')."\" 
            		onClick=\"NewWindow('print.php?mod=charge_leaf&regpid={$regpid}&pid={$rs->fields['pid']}&".MYSID."',
          		'Charge_Leaf','600','500','yes');return false;\">"; 
		  	$subsp = "<input type=\"button\" class=\"buttons\" name=\"subsp\" value=\"".$base->getLang('Konsul Sub-Spesialis')."\" onclick=\"NewWindow('?mod=patient_konsul_subspecialist&pid=".$pid."&regpid=".$regpid."&".MYSID."','subspecialist','500','200','auto');\">";
        	}
        	else{
          		$charge="";
		  	$subsp = "";
        	}
		if(strtolower($rs->fields['referrer_dr'])=="Dalam R.S.")
			$dirujuk_oleh = $base->getLang('Dokter dalam');
		else
			$dirujuk_oleh = $base->getLang($rs->fields['referrer_dr']);
			
		$dirujuk_oleh .= ' &nbsp;&nbsp;[ <a href="?mod=patient_edit_perujuk&regpid='.$regpid.'&'.MYSID.'" onclick="NewWindow(this.href,\'edit_perujuk\',800,600,\'y\');return false;">'.$base->getLang('Edit Perujuk').'</a> ]';		
		if($rs->fields['is_discharged']=='t')
			$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="alert(\'Pasien sudah dipulangkan, silahkan lakukan edit guarantor di kasir\');">';
		else
			$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="NewWindow(\'?mod=auth_edit_penjamin&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';
		if($rs->fields['vip_position']!=''){
			$vip_position = '<tr valign="top">
			<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
			<td colspan="3" align="left" class="red"><strong>'.$rs->fields['vip_position'].'
			</strong></td></tr>';
		}
		
		if($rs->fields['current_dept_nr']=='18'){
			//$display_ugd = '';
			$halo = 'dokter';
		}else{
			//$display_ugd = 'none';
			$halo = 'dokter_rj';
		}	
		// rawat jalan bisa edit dokter, tapi harus pilih jadwal dan antrian
		
		
        //tambah icep 16-3-12
        if($rs->fields['mobile_nr_bebas']!='' && $rs->fields['ph_code_bebas']!='' && $rs->fields['ph_nr_bebas']!=''){
            $vphone_mobile_nr = $rs->fields['mobile_nr_bebas'].' / ('.$rs->fields['ph_code_bebas'].')'.$rs->fields['ph_nr_bebas'];
            $phone_mobile_nr = $base->getLang('Nomor HP / Telepon');
        }else if($rs->fields['ph_code_bebas']!='' && $rs->fields['ph_nr_bebas']!=''){
            $vphone_mobile_nr = '('.$rs->fields['ph_code_bebas'].')'.$rs->fields['ph_nr_bebas'];
            $phone_mobile_nr = $base->getLang('Nomor Telepon');
        }else if($rs->fields['mobile_nr_bebas']!=''){
            $vphone_mobile_nr = $rs->fields['mobile_nr_bebas'];
            $phone_mobile_nr = $base->getLang('Nomor HP');
        }else{
            $vphone_mobile_nr = '('.$rs->fields['ph_code_bebas'].')'.$rs->fields['ph_nr_bebas'];
            $phone_mobile_nr = $base->getLang('Nomor Telepon');
        }

	if($rs->fields['ifirm_name'] !== null)
	{
		$vperusahaan = $rs->fields['ifirm_name'];
		// cek blacklist
		$blacklist = $base->dbGetOne("select blacklist_description from insurance_firm where ifirm_id={$rs->fields['ifirm_id']}");
		if($blacklist) $vperusahaan = '<span class="orange">'.$rs->fields['ifirm_name'].' (black list)</span><br><font color="red">'.$blacklist.'</font>';
	}

    	$tpl->assign(array(
        'EDIT_P'	            => $edit_p,
        'TRACER'                => $ugd_tracer,
        'RUJUK'                 => $rujuk,
        'R2MK'	                => '',
        'JAMIN'                 => '',
        'JAMINX'	            => '',
        'CHARGE'                => $charge,
        'SUBSPESIALIS'	        => $subsp,
        'REGPID'                => "{$rs->fields['regpid']}&".MYSID,
        'JUDUL'                 => $base->getLang('DATA PASIEN RAWAT JALAN') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
        'VNO._REGISTRASI'       => $this->get_admit_id($rs->fields['regpid']),
        'STATUS'                => $base->getLang('Status'),
        'VSTATUS'               => $pstatus,
        'VTGL_REGISTRASI'       => $d->dbtstamp2stringlong($rs->fields['reg_date']),
        'VNO._REKAM_MEDIS'      => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA_PASIEN_'         => ucwords($rs->fields['name_real']),
        'VNAMA_MARGA'           => $rs->fields['name_marga'],
        'VNAMA_KELUARGA_'       => $rs->fields['name_family'],
        'VIP_POSITION'          => ucwords($vip_position),
        'VTGL_LAHIR_'           => $d->dbtstamp2string($rs->fields['date_birth']),
        'VJENIS_KELAMIN_'       => $base->getLang($this->get_sex($rs->fields['sex'])),
        'VALAMAT_RUMAH_'        => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
        'VDOCTOR'               => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'VDEPT'                 => $rs->fields['name_formal'],
        'NOURUT'	            => $rs->fields['no_urut'],
        'D'                     => $rs->fields['day'],
        'M'                     => $rs->fields['month'],
        'Y'       				=> $rs->fields['year'],
        'VDIAGNOSA_AWAL'   		=> $rs->fields['referrer_diagnosis'],
        'VDIRUJUK_OLEH'   		=> $dirujuk_oleh,
        'VTERAPI__'   			=> $rs->fields['referrer_recom_therapy'],
        'VCATATAN_RUJUKAN'   	=> $rs->fields['referrer_notes'],
        'VTIPE_PEMBAYARAN'   	=> $base->getLang($tipebayar) , // bugs
        'VPERUSAHAAN_/_ASURANSI'=> ($rs->fields['ifirm_name'] !== null) ? $vperusahaan : '-',
	  	'VDISP'					=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',  
	  	'VPENJAMIN'				=> $rs->fields['firm_mem_name'],
	  	'VBAGIAN'				=> $rs->fields['bagian'],
	  	'VGROUP'				=> $rs->fields['subgroup'],
	  	'VNOPEG'				=> $rs->fields['nopeg'],
	  	'VNAMAPEG'				=> $rs->fields['nama_pegawai'],
	  	'VHUBPEG'				=> $rs->fields['hub_pegawai'],		  
  		'VPETUGAS_REGISTRASI'   => $rs->fields['petugas'],
  		'DID'   				=> $rs->fields['current_dept_nr'],
  		'SID'   				=> MYSID,
  		'WLIST'   				=> $wlist,
		'FORMULIR_IP'			=> '',
		
		//tambahan erik [edit doktor khusus igd]
		'display_ugd'			=> $display_ugd,
		'halo'					=> $halo,
		'DOCTOR_ID'          	=> $rs->fields['doctor_id'],
        
        //tambahan icep
        'VDISPH_OTC'            => ($pid==0)?'':'none',
        'VPHONE_MOBILE_NR'      => $vphone_mobile_nr,
        'PHONE_MOBILE_NR2'      => $phone_mobile_nr,
        'VALAMAT_BEBAS'         => ucwords($rs->fields['alamat_bebas']),
        'SHW_URUT1'             => ($rs->fields['no_urut']=='')? 'none':'', //jadi kalo no_urut nya kosong, di siplay nya none (di hide)
        'SHW_URUT2'             => ($rs->fields['no_urut']=='')? '':'none',
      	));
        
        	//menu
        	$med_menu = $this->_get_med_menu($base,$regpid,$locid);
        	$tpl->assign('MED_MENU',$med_menu,'template');
        	$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
		$is_perj = $this->get_var('is_perj');
        	if (!$dead){
            		$ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
            		$tpl->assign('OPS_MENU',$ops_menu,'template');			
			$blocked = $this->check_is_blocked($base, $pid);
			$tpl_admit_menu = $this->_get_admit_menu($base,$pid,$blocked,$is_perj);
			$tpl->assign('ADMIT', $tpl_admit_menu, 'template');
			
//			$tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
//	       	$tpl->assign('ADMIT', $tpl_admitted, 'template');
        	}else{
            		$tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            		$tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        	}
        	/*$ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        	$tpl->assign('OPS_MENU',$ops_menu,'template');*/
        	/**
         	* Tambah icon pemberitahuan jika konsultasi telah selesai.
         	*
         	* Firman Wandayandi <firman@php.net>, 2005/02/11 14:44:53
         	*/
        	$sql = "SELECT is_finished FROM order_konsul WHERE regpid=$regpid " .
               		'ORDER BY konsul_date DESC';
        	$res = $base->dbQuery($sql);
        	$row = $res->getRows(1);
        	if ($row[0]['is_finished'] == 't') {
            		$tpl->assign('KONSUL_NOTIFY', '<img src="images/icon/present.gif" width="12" height="12" />');
        	} else {
            		$tpl->assign('KONSUL_NOTIFY', '');
        	}
        	$this->_fill_static_patient_admit($base,$tpl);
        
        	if($pid=='0') { //pasien bebas
          		$tpl->assign(array(
                		'MED_MENU'=>'',
                		'VNAMA_PASIEN_'   => ucwords($rs->fields['nama_bebas']),
                		'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['lahir_bebas']),
                		'VJENIS_KELAMIN_'  => $base->getLang($this->get_sex($rs->fields['sex_bebas'])),
                		'VALAMAT_RUMAH_'  => ucwords($rs->fields['alamat_bebas']),
                	));
        	}
    	    	$this->tpl = $tpl;
    	}/*}}}*/

    // {{{ sub_patient_admit_detail_mcu()

    function sub_patient_admit_detail_mcu(&$base)
    {
        $base->kcfg['debug_level'] = 2;
        $d = new dateparse;
        $pid = @intval($this->get_var('pid'));
        $regpid = @intval($this->Q['regpid']);
        $tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('inap','edit','odc'));

        if ($pid==0)
        {
            $hide = "display:none;";
        }


		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VPOPHEIGHT'=>225,
			'SID'=>MYSID,
            'HIDE'=>$hide
			
			));
			
		$tpl->assign('Cetak_Kartu_ID_Perusahaan',$base->getLang('Cetak Label'));
		$tpl->assign('Cetak_Label_RM',$base->getLang('Label RM'));
	


        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" ".$base->getLang('kembali')." \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'inap'
        $tpl->assign('inap','');
        $tpl->assign('odc','');

    if ($regpid == '') $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);

    $sql = "SELECT b.dsid,
              		a.*,b.*,date_part('day',b.reg_date) as day,c.dept_code,
                date_part('month',b.reg_date) as month,
                date_part('year',b.reg_date) as year,
                            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
                            (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
                            c.name_formal,c.is_sub_dept,
                (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.no_urut
            FROM person a,regpatient b, department c
            WHERE
                            b.regpid='{$regpid}' AND
                            a.pid=b.pid AND
                            b.current_dept_nr = c.did
                            ";
                            //b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);

        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            //$pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
            $pstatus = '<font color="red">'.$base->getLang('Sudah Terdaftar').'</font>';
        }

        $dept = $rs->fields['current_dept_nr'] ;
        if($dept != '18' && $dept != '15' && $dept != '16' && $dept != '23' && $dept != '24' && $dept != '27')
        {
            $wlist = "<a href=\"?mod=poly_wait_list&did=".$rs->fields['current_dept_nr']."&d=".$rs->fields['day']."&m=".$rs->fields['month']."&y=".$rs->fields['year']."&dsid=".$rs->fields['dsid']."&".MYSID."\"  onclick=\"window.parent.location.replace(this.href);\"><img src=\"images/patient_report.gif\" border=\"0\" align=\"absmiddle\">&nbsp;".$base->getLang('Lihat')." Waiting List</a>";
        }else{
            $wlist = "";
        }

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.referrer_internal_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = ($rs_doc->fields['referrer_internal_dr']!='')?$this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr'])):$rs_doc->fields['doctor']  ;
            if ($rs->fields['referrer_dr']=='Dalam R.S.')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rs_doc->fields['rdid']}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
		  		$rujuk = $rujuk.'<tr valign="top">
	            		<td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Telp Perujuk').'</td>
	            		<td height="20" colspan="3" align="left">'.$base->dbGetOne('select telp from perujuk_luar where plid='.($rs->fields['id_perujuk_luar']?$rs->fields['id_perujuk_luar']:'-1')).'</td></tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        if($rs->fields['dept_code']=='ugd' || $rs->fields['dept_code']=='rehab'){
            $ugd_tracer = "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Cetak Tracer')."\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">";
        }
        else
        {
        $ugd_tracer =" ";
        }
       
        if($rs->fields['is_sub_dept']=='t')
        {
          $charge="<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Charge Slip\" 
            onClick=\"NewWindow('print.php?mod=charge_leaf&regpid={$regpid}&pid={$rs->fields['pid']}&".MYSID."',
          'Charge_Leaf','600','500','yes');return false;\">"; 
		  $subsp = "<input type=\"button\" class=\"buttons\" name=\"subsp\" value=\"".$base->getLang('Konsul Sub-Spesialis')."\" onclick=\"NewWindow('?mod=patient_konsul_subspecialist&pid=".$pid."&regpid=".$regpid."&".MYSID."','subspecialist','500','200','auto');\">";
        }
        else
        {
          $charge="";
		  $subsp = "";
        }
	if(strtolower($rs->fields['referrer_dr'])=="Dalam R.S.")
		$dirujuk_oleh = $base->getLang('Dalam R.S.');
	else
		$dirujuk_oleh = $base->getLang($rs->fields['referrer_dr']);		
		
	$dirujuk_oleh .= ' &nbsp;&nbsp;[ <a href="?mod=patient_edit_perujuk&regpid='.$regpid.'&'.MYSID.'" onclick="NewWindow(this.href,\'edit_perujuk\',800,600,\'y\');return false;">'.$base->getLang('Edit Perujuk').'</a> ]';		
		
	if($rs->fields['is_discharged']=='t')
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="alert(\'Pasien sudah dipulangkan, silahkan lakukan edit guarantor di kasir\');">';
	else
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="NewWindow(\'?mod=auth_edit_penjamin&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';
			
	if($rs->fields['vip_position']!='')
	{
		$vip_position = '<tr valign="top">
							<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
							<td colspan="3" align="left" class="red"><font color="#FFFFFF"<strong>'.$rs->fields['vip_position'].'
							</strong></td>
						  </tr>';
	}
	
	$blocked = $this->check_is_blocked($base, $pid);
	$tpl_admit_menu = $this->_get_admit_menu($base,$pid,$blocked,$is_perj);
	$tpl->assign('ADMIT', $tpl_admit_menu, 'template');
	#$tpl->assign('ADMIT','');
	$tpl->assign('DISP_EMGTYPE', 'none');

    $tpl->assign(array(
			'DISP_EMGTYPE' =>  'none',
		  'VIP_POSITION'	=> $vip_position,
		  'NOURUT'			=> '-',
		  'EDIT_P'			=> $edit_p,
          'TRACER' 			=> $ugd_tracer,
          'RUJUK'   		=>  $rujuk,
		  'R2MK'			=> '',
          'JAMIN' 			=> '',
		  'JAMINX'			=> '',
          'CHARGE'			=>$charge,
		  'SUBSPESIALIS'	=> $subsp,
          'REGPID'  		=> "{$rs->fields['regpid']}&".MYSID,
          'JUDUL'   		=> $base->getLang('DATA PASIEN MEDICAL CHECKUP') . ' ' . $this->get_medical_record_id(intval($rs->fields['pid'])),
          'VNO._REGISTRASI'  	=> $this->get_admit_id($rs->fields['regpid']),
          'STATUS'    			=>   $base->getLang('Status'),
          'VSTATUS'    			=>   $pstatus,
          'VTGL_REGISTRASI'  	=> $d->dbtstamp2stringlong($rs->fields['reg_date']),
          'VNO._REKAM_MEDIS' 	=> $this->get_medical_record_id(intval($rs->fields['pid'])),
          'VNAMA_PASIEN_'   	=> ucwords($rs->fields['name_real']),
          'VNAMA_MARGA'   		=> $rs->fields['name_marga'],
          'VNAMA_KELUARGA_'   	=> $rs->fields['name_family'],
          'VTGL_LAHIR_'  		=> $d->dbtstamp2string($rs->fields['date_birth']),
          'VJENIS_KELAMIN_'  	=> $base->getLang($this->get_sex($rs->fields['sex'])),
          'VALAMAT_BEBAS'  		=> ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_str1'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
		  'VPHONE_MOBILE_NR'	=> $rs->fields['mobile_nr'],
          'VDOCTOR'  			=>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
          'VDEPT'  				=> $rs->fields['name_formal'],
          'D'             		=>$rs->fields['day'],
          'M'             		=>$rs->fields['month'],
          'Y'       			=>$rs->fields['year'],
          'VDIAGNOSA_AWAL'   	=> $rs->fields['referrer_diagnosis'],
          'VDIRUJUK_OLEH'   	=> $dirujuk_oleh,
          'VTERAPI__'  	 		=> $rs->fields['referrer_recom_therapy'],
          'VCATATAN_RUJUKAN'   	=> $rs->fields['referrer_notes'],
          'VTIPE_PEMBAYARAN'   	=> $base->getLang($tipebayar),
          'VPERUSAHAAN_/_ASURANSI'   => ($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
			'VDISP'				=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',  
		  'VPENJAMIN'			=> $rs->fields['firm_mem_name'],
		  'VBAGIAN'				=> $rs->fields['bagian'],
		  'VGROUP'				=> $rs->fields['subgroup'],
		  'VNOPEG'				=> $rs->fields['nopeg'],
		  'VNAMAPEG'			=> $rs->fields['nama_pegawai'],
		  'VHUBPEG'				=> $rs->fields['hub_pegawai'],
		  
          'VPETUGAS_REGISTRASI'   	=> $rs->fields['petugas'],
          'DID'   					=> $rs->fields['current_dept_nr'],
          'SID'   					=> MYSID,
          'WLIST'   				=> $wlist,
		  'SHW_URUT2'             => 'none',
		  'FORMULIR_IP'			=> '',
		  //'FORMULIR_IP'			````=> '',
          ));
        
        //menu
        $med_menu = $this->_get_med_menu($base,$regpid,$locid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
        if (!$dead)
        {
            $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
            $tpl->assign('OPS_MENU',$ops_menu,'template');
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
        /*$ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');*/

        $this->_fill_static_patient_admit($base,$tpl);
        
        if($pid=='0') //pasien bebas
        {
          $tpl->assign(array(
                'MED_MENU'=>'',
                'VNAMA_PASIEN_'   => ucwords($rs->fields['nama_bebas']),
                'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['lahir_bebas']),
                'VJENIS_KELAMIN_'  =>$base->getLang($this->get_sex($rs->fields['sex_bebas'])),
                'VALAMAT_RUMAH_'  => ucwords($rs->fields['alamat_bebas']),
                ));
        }
        $this->tpl = $tpl;
    }

    // }}}

    function sub_patient_admit_detail_ugd($base)
    {
        $this->tpl = $base->getMessagePage('notyet');
    }

  function sub_patient_admit_detail_odc($base)/*{{{*/
  {
        $d = new dateparse;
        $pid = $this->get_var('pid',-1);
        $regpid = $this->get_var('regpid',-1);

    	$tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('other','edit','odc'));

		if ($pid==0)
        {
            $hide = "display:none;";
            
        }
		$tpl->assign(array(
			'DISP_EMGTYPE' => "none",			
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VPOPHEIGHT'=>225,
			'SID'=>MYSID,
            'HIDE'=>$hide,
            //tambahan icep
            'VDISPH_OTC'            => ($pid==0)?'':'none',
			));
			
		$tpl->assign('Cetak_Kartu_ID_Perusahaan',$base->getLang('Cetak Label'));
		$tpl->assign('Cetak_Label_RM',$base->getLang('Label RM'));
        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" kembali \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'other'
        $tpl->assign('other','');

    	$regpid = @intval($regpid);

    	$sql = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
        a.kabupaten,a.date_birth,b.*,b.doctor_id,
        (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
        (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
        (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai

            FROM person a,regpatient b
            WHERE
        b.regpid='{$regpid}' AND
        a.pid=b.pid
        ";
        //  b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'.$sql));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);
        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            //$pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
            $pstatus = '<font color="red">'.$base->getLang('Sudah Terdaftar').'</font>';
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
    $pid = @intval($rs->fields['pid']);
        if ($pid == '') $pid = 0;
        //check pasien meninggal
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid='$pid' AND reg_status='dead'");
        if (!$dead)
        {
            //check apakah pasien sudah dimasukkan ke kamar sesuai bednya ??
            //$check = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid=$regpid AND is_in_dept='t'");
            $SqlCheck ="SELECT is_in_dept,is_discharged FROM regpatient WHERE regpid=$regpid";
            $rsCheck = $base->dbquery($SqlCheck);
/*
            if($rsCheck->fields['is_in_dept']=='f' && $rsCheck->fields['is_discharged']=='f')
            {
                //die($pid.'pid');
                $tpl_bed_menu = $this->get_bed_block($base,$pid,$regpid);
                $tpl->assign('OPS_MENU', $tpl_bed_menu, 'template');
            }

            else
*/
            {
                $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
                $tpl->assign('OPS_MENU',$ops_menu,'template');
            }
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
		
		$tpl->assign(array(
			'ADMIT'				=>	'',
			'VIP_POSITION'		=>	'',
			));

        $this->_fill_static_patient_admit($base,$tpl);

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.referrer_internal_dr AND z.pid=y.pid) AS doctor,a.referrer_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = $rs_doc->fields['doctor'];
            if ($rs->fields['referrer_dr']=='Dalam R.S.')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
        $rdid = $rs_doc->fields['rdid'];
        if ( $rdid == '')  $rdid = 1;
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rdid}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
		  		$rujuk = $rujuk.'<tr valign="top">
	            		<td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Telp Perujuk').'</td>
	            		<td height="20" colspan="3" align="left">'.$base->dbGetOne('select telp from perujuk_luar where plid='.($rs->fields['id_perujuk_luar']?$rs->fields['id_perujuk_luar']:'-1')).'</td></tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        //$sqlg = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
        //$rsg = $base->dbquery($sqlg);
        //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rsg->fields['current_dept_nr']}'";
        //$rsj = $base->dbquery($sqlj);
	if(strtolower($rs->fields['referrer_dr'])=="Dalam R.S.")
		$dirujuk_oleh = $base->getLang('Dokter Dalam');
	else
		$dirujuk_oleh = $base->getLang($rs->fields['referrer_dr']);
		
	$dirujuk_oleh .= ' &nbsp;&nbsp;[ <a href="?mod=patient_edit_perujuk&regpid='.$regpid.'&'.MYSID.'" onclick="NewWindow(this.href,\'edit_perujuk\',800,600,\'y\');return false;">'.$base->getLang('Edit Perujuk').'</a> ]';
		
	if($rs->fields['is_discharged']=='t')
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="alert(\'Pasien sudah dipulangkan, silahkan lakukan edit guarantor di kasir\');">';
	else
		$edit_p = '<input style="'.$hide.'" type="button" value="'.$base->getLang('Edit Penjamin').'" class="buttons" 
					onclick="NewWindow(\'?mod=auth_edit_penjamin&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';

	if($rs->fields['ifirm_name'] !== null)
	{
		$vperusahaan = $rs->fields['ifirm_name'];
		// cek blacklist
		$blacklist = $base->dbGetOne("select blacklist_description from insurance_firm where ifirm_id={$rs->fields['ifirm_id']}");
		if($blacklist) $vperusahaan = '<span class="orange">'.$rs->fields['ifirm_name'].' (black list)</span><br><font color="red">'.$blacklist.'</font>';
	}

    $tpl->assign(array(
	'EDIT_P'	=> $edit_p,
    'TRACER' => "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"".$base->getLang('Cetak Tracer')."\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">",
	'R2MK'	=> '<input type="button" class="buttons" value="Cetak R2MK" onClick="popFullScreen(\'?mod=patient_ops_select_r2mk&regpid={REGPID}&pid={PID}&{SID}\');">',
    'JAMIN' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"Cetak Jaminan\" onClick=\"NewWindow('?mod=jaminan&regpid={REGPID}&pid={PID}&{SID}','Jaminan','500','350','no');return false;\">",
	'JAMINX' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"Cetak RM-2\" onClick=\"NewWindow('?mod=jaminanx&regpid={REGPID}&pid={PID}&{SID}','Jaminanx','550','475','yes');return false;\">",
    'RUJUK' =>  $rujuk,
        'CHARGE'=>'',
		'SUBSPESIALIS'	=> '',
        'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
        'JUDUL'   => $base->getLang('DATA PASIEN ODC') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
        'VNO._REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
        'STATUS'    =>   $base->getLang('Status'),
        'VSTATUS'   =>   $pstatus,
        'VTGL_REGISTRASI'  => $d->dbtstamp2stringlong($rs->fields['reg_date']),
        'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA_PASIEN_'    => ucwords($rs->fields['name_real']),
        'VNAMA_MARGA'      => $rs->fields['name_marga'],
        'VDOCTOR'          => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'VNAMA_KELUARGA_'  => $rs->fields['name_family'],
        'VTGL_LAHIR_'      => $d->dbtstamp2string($rs->fields['date_birth']),
        'VJENIS_KELAMIN_'  => $base->getLang($this->get_sex($rs->fields['sex'])),
        'VALAMAT_RUMAH_'   => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
        'VKELAS'           => $rs->fields['class_name'],
        'VKAMAR_/_RUANG'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VNO._TEMPAT_TIDUR'=> $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
        'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
        'VDIRUJUK_OLEH'    => $dirujuk_oleh,
        'VTERAPI__'        => $rs->fields['referrer_recom_therapy'],
        'VCATATAN_RUJUKAN' => $rs->fields['referrer_notes'],
        'VTIPE_PEMBAYARAN' => $base->getLang($tipebayar),
        'VPERUSAHAAN_/_ASURANSI' => ($rs->fields['ifirm_name'] !== null) ? $vperusahaan : '-',
		'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		'VBAGIAN'	=> $rs->fields['bagian'],
		'VGROUP'	=> $rs->fields['subgroup'],
		'VNOPEG'	=> $rs->fields['nopeg'],
		'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		'VHUBPEG'	=> $rs->fields['hub_pegawai'],		
		'FORMULIR_IP'			=> '',
		
                'PID'=>$pid,
                //'DIMGID'=>$rsj->fields['dimgid'],
                //'SID'=> MYSID,
        'VPETUGAS_REGISTRASI'    => $rs->fields['petugas'],
                'DOCTOR_ID'          => $rs->fields['doctor_id'],
         ));
        $tpl->defineDynamicBlock('inap');
        $tpl->assign('inap','');


    $this->tpl = $tpl;
  }/*}}}*/

    function sub_patient_discharge($base)/*{{{*/
    {
// if($_SESSION['userdata']->pid==1) $base->db->debug = 'true';
	$d = new DateParse(); //elfan
        $regpid    = @intval($this->get_var('regpid'));
		$bill_stat = $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp    = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		//tambahan elfan

		$reason = $base->dbQuery("SELECT reg_status, to_char(dead_time, 'dd-mm-yyyy') as dead_time
                              , to_char(dead_time, 'HH24') as dead_time_hour
                              , to_char(dead_time, 'MI') as dead_time_minute, discharge_notes
                              FROM regpatient WHERE regpid=".$this->get_var('regpid'));
    
    $reg_status = $this->get_var('reg_status', $reason->fields['reg_status']);
	$from_rm = $this->get_var('from_rm');
	echo $from_rm;
		
    if($reason->fields['dead_time_hour'] == '') $reason->fields['dead_time_hour'] = date('G');
    if($reason->fields['dead_time_minute'] == '') $reason->fields['dead_time_minute'] = date('i');
    $hours = $d->get_combo_option_hour($reason->fields['dead_time_hour']);
    $minute = $d->get_combo_option_minute($reason->fields['dead_time_minute']);		
	

			
			switch($reg_status)
		{
			case 'refusal':
				$sel_refusal = 'selected';
				break;
			case 'rujuk':
				$sel_rujuk = 'selected';
				break;
			case 'dead':
				$sel_dead = 'selected';
				break;
			case 'inpatient':
				$sel_inpatient = 'selected';
				break;
			case 'referral':
				$sel_referral = 'selected';
				break;
			case 'runaway':
				$sel_runaway = 'selected';
				break;
			case 'consul':
				$sel_consul = 'selected';
				break;
			case 'transfer':
				$sel_transfer = 'selected';
				break;
			case 'self':
				$sel_self = 'selected';
				break;			
			case 'normal':
				$sel_normal = 'selected';
				break;			
			
				default:
				$sel_kosong = 'selected';
				break;
		}	
		
		
		
		//end tambahan

		//$tpl->defineDynamicBlock('dead_time');
		
		if($bill_stat !=2 && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien belum bisa dikeluarkan karena tagihan pasien belum dikonfirmasikan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
	    $act_ref = $this->get_var('act_ref');
		$romid   = $this->get_var('romid');
        $tpl     = $base->_get_tpl('patient_discharge_auth2.html');
        $href    = ($this->get_var('mod') =='patient_discharge')? "patient_discharge" : "radiologi_discharge" ;
		$from    = $this->get_var('from');
		
		//elfan edite 2
		if($_REQUEST['reg_status']=='dead')
			{$hiden= 'style="display:none"';}
			else {$hiden='';}
		
		$tpl->defineDynamicBlock('dead_time');
		if($reg_status != 'dead')
     	$tpl->assign('dead_time' ,'');
		
		
				$tpl->assign(array(
			
      						'VDISCHARGE_DATE' => ($reason->fields['dead_time'] != '') ? $reason->fields['dead_time'] : date('d-m-Y'),
							'HOURS'     => $hours,
      						'MINUTE'    => $minute,
							'TGL_KELUAR'  => $base->getLang('Tanggal / Jam Meninggal'),
				));
     	// end edite 2
		
	    if ($this->P['dologin'] != '') //proses
        {
		    $rnd = rand(1,10000);
            //cek tanggal
            $cek_tgl="select reg_date from regpatient where regpid='$regpid'";
            $rs_tgl = substr($base->dbgetOne($cek_tgl),0,10);
            $date_now= date('Y-m-d');
            if($date_now< $rs_tgl )
            {
                die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('".$base->getLang('pasient discharge sebelum tanggal periksa')." ! ');</script>");
            }
            //check pass
            if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
            {
				if($act_ref == "radiologi_inap")
				{
					$sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
					$base->dbquery($sql_rad_discharge);
					die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
				}
                $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
                $rs_bed = $base->dbquery($sql);

                //====LAB
                $did_lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
                if (($act_ref == 'lab') && ($rs_bed->fields['current_dept_nr'] != $did_lab))
                {
                    //die("TEST: $act_ref : {$rs->fields['current_dept_nr']} : $did_lab");
                        //do not discharge from bed!!
                        $locid = $this->get_var('special_id');
                        if ($locid == '')
                        {
                            htmldie($base->getLang('Tidak ada id.'));
                        }
                        $sql = "UPDATE laboratory_order_chem SET is_finished='t' WHERE locid='$locid'";
                        $base->dbgetOne($sql);
            die("<script language='javascript'>window.opener.location.replace('?mod=laboratory_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
                }

                //insert patient_bed_usage
                if ($rs_bed->fields['is_inpatient']=='t') // pasien rawat inap
                {
                    $hbid = $rs_bed->fields['current_bed_nr'];
                    $sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
                    $rs_bed2 = $base->dbquery($sql);
                    $price = $rs_bed2->fields['stdprice'];
                    $start_date = $rs_bed2->fields['start_booked'];
                    if($start_date == '' && $rs_bed->fields['is_in_dept']=='t')
                    {
                        $sql = "SELECT reg_date FROM regpatient WHERE regpid=$regpid";
                        $start_date = $base->dbgetOne($sql);
                        $sql = "UPDATE hotel_bed SET start_booked='$start_date' WHERE hbid = $hbid";
                        $base->dbquery($sql);
                    }

					if($rs_bed->fields['is_in_dept']=='t')
					{
						$exit_date = date("Y-m-d H:i:s");
						$create_id=$_SESSION['userdata']->pid;
						$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id)";
						$rs = $base->dbquery($sql);
					}
                }
				//edite lagi by elfan
				$date_time = $this->get_var('date_time').' '.$this->get_var('hour').':'.$this->get_var('minute');
    			//$rec['dead_time'] = $date_time;
                //update db
				if ($_REQUEST['reg_status']=="dead")
				{
					$adsql=", dead_time = '$date_time'";
                }
				else $adsql=" ";
				echo $sql1 = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}',
																				keadaan_keluar = '{$this->P['keadaan_keluar']}' 
										$adsql
                                 WHERE
                                        regpid='{$this->Q['regpid']}' OR parent_regpid='{$this->Q['regpid']}'";
										
				////end edite lagi by elfan
                $sql2 = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$_SESSION['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid IN
                                    (SELECT b.current_bed_nr FROM regpatient b
                                     WHERE
                                        (b.regpid='{$this->Q['regpid']}' OR b.parent_regpid='{$this->Q['regpid']}')
                                        AND b.is_inpatient='t')";

                //die($sql1 . "<br /><br />" . $sql2);

                $base->kcfg['soft_error'] = true;
                $base->db->BeginTrans();
                $rs = $base->dbquery($sql1);
                if ($rs_bed->fields['is_inpatient']=='f') {
					if($rs) $rs = $base->dbquery($sql2);
				}
                if ($rs) $base->db->CommitTrans();
                else
                {
                    $this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
                    $base->db->RollBackTrans();
                }

				#$base->db->RollBackTrans();
				#die();

                $base->kcfg['soft_error'] = false;
                if ($rs)
                {
                  if($act_ref == "lab")
                  {
                    die("<script language='javascript'>window.opener.location_replace('?mod=laboratorium_list_order&rnd=".$rnd."&".MYSID."');   window.close();</script>");
                  }
				  
                  elseif($act_ref == "patient")
                  { // echo $_REQUEST['reg_status'];
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					http://localhost/teramedikv3_devel/teramedikv3/index.php?mod=patient_select_soap&soap=y&page=identity&pid=72&TMV3=070e72b332e66c7ae743cae7bc7d5955
					*/

//edite by elfan

					if ($_REQUEST['reg_status'] == 'inpatient')
					{
						  die("<script language='javascript'>window.opener.location.replace('?mod=patient_admit&tipe=0&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  
						
					}
					
					die("<script language='javascript'>window.opener.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");

//end edite by elfan 
                  }
                  elseif($act_ref == "radiologi")
                  {
                    $sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
                    $base->dbquery($sql_rad_discharge);
                    die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "billing")
                  {				  	
				  
                    $rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace(window.opener.location.href+'&rnd=".$rnd."&".MYSID."'); window.opener.location.reload(); window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
				  elseif($act_ref == "rehab_medik")
                  {
                    die("<script language='javascript'>window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');  window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }elseif($act_ref=='rekam_medis'){
						die("<script language='javascript'>window.opener.location.replace('?mod=nurse_icd_search&".MYSID."');  window.close();</script>") ; 
				  }else
                  {
				  	$rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                }
            }
            else
            {
                $this->errormsg = "<script>alert('".$base->getLang('Password salah.')."');</script>";
            }
        }
			if($is_inp=='t')
			{				
			$combo_reason = '<select class="textbox" name="reg_status" onChange="frmq.action=\'\'; frmq.submit();return select_ubah();">  
						<option value="" '.$sel_kosong.'>'.$base->getlang('Pilih Salah Satu').'</option>
						<option value="normal" '.$sel_normal.'>'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
						<option value="self" '.$sel_self.'>'.$base->getlang('Kehendak Pasien (plg paksa)').'</option>
						<option value="consul" '.$sel_consul.'>'.$base->getlang('Konsul Ke Dokter Lain').'</option>
						<option value="transfer" '.$sel_transfer.'>'.$base->getlang('Transfer ke RS lain (dirujuk)').'</option>
						<option value="dead" '.$sel_dead.'>'.$base->getlang('Meninggal').'</option>
						<option value="runaway" '.$sel_runaway.'>'.$base->getlang('Tidak Jelas').'</option>
					</select>';
			}
			else
			{
		
				$combo_reason = '
				<select class="textbox" name="reg_status" onChange="frmq.action=\'\'; frmq.submit();return select_ubah();">
					<option value="" '.$sel_kosong.'>'.$base->getlang('Pilih Salah Satu').'</option>
					<option value="normal" '.$sel_normal.'>'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
					<option value="inpatient" '.$sel_inpatient.'>'.$base->getlang('Masuk ke Rawat Inap').'</option>
					<option value="rujuk" '.$sel_rujuk.'>'.$base->getlang('Dirujuk').'</option>
					<option value="dead" '.$sel_dead.'>'.$base->getlang('Meninggal').'</option>
					<option value="refusal" '.$sel_refusal.'>Refusal</option>
					<option value="referral" '.$sel_referral.'>Referral</option>
				  </select>';
			}
			
			if($from == 'billing')
			{
				$hiden= 'style="display:none"';
			}
			
			//check patient ranap,untuk hide langsung masuk ranap
			$sql_ranap = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
			if ($sql_ranap!='f'){
				$hiden = 'style="display:none"';
			}
			
			
			
            $tpl->assign(array(
                        'PID' => $this->Q['pid'],
                        'V_ROMID' => $romid,
                        'ALERTMSG' => $base->getLang('Pasien Akan Dikeluarkan Dari Rumah Sakit'),
                        'REGPID' => $this->Q['regpid'] . '&'. MYSID,
                        'TITLE' => $base->getLang('Autorisasi'),
                        'PASSWD'=> $base->getLang('Password'),
						'Langsung Masuk Rawat Inap'=>$base->getLang('Langsung Masuk Rawat Inap'),
						'YA'	=>$base->getLang('YA'),
                        'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
                        'REASON' 	=> $base->getLang('Alasan Keluar'),
						'VREASON'	=> $combo_reason,
						'Keadaan Keluar'	=> $base->getLang('Alasan Keluar'),
						'Sembuh'	=> $base->getLang('Sembuh'),
						'Belum Sembuh' => $base->getLang('Belum Sembuh'),
						'Membaik'	 => $base->getLang('Membaik'),
						'Memburuk'	=> $base->getLang('Memburuk'),
						'Mati' => $base->getLang('Mati'),
						'48 jam' => $base->getLang('48 Jam'),
                        'ENTER' => $base->getLang('Password Autorisasi'),
                        'CLOSE' => $base->getLang('Batal'),
                        'VACT_REF' =>$act_ref,
                        'VSPECIAL_ID' => $this->get_var('special_id'),
                        'HREF' =>$href,
                        'ERRMSG' => $this->errormsg,
						'display' => $hiden,
						'vfrom_rm'	=> $from_rm,
                    ));

        $this->tpl = $tpl;
    }/*}}}*/
    //============DETAIL ADMIT PASIEN===========
    function sub_patient_discharge_($base)/*{{{*/
    {
		//$base->db->debug = 'true';
	
        $regpid    = @intval($this->get_var('regpid'));
		$bill_stat = $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp    = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		if($bill_stat !=2 && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien belum bisa dikeluarkan karena tagihan pasien belum dikonfirmasikan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
	    $act_ref = $this->get_var('act_ref');
		$romid   = $this->get_var('romid');
        $tpl     = $base->_get_tpl('patient_discharge_auth2.html');
        $href    = ($this->get_var('mod') =='patient_discharge')? "patient_discharge" : "radiologi_discharge" ;
        if ($this->P['dologin'] != '') //proses
        {
		    $rnd = rand(1,10000);
            //cek tanggal
            $cek_tgl="select reg_date from regpatient where regpid='$regpid'";
            $rs_tgl = substr($base->dbgetOne($cek_tgl),0,10);
            $date_now= date('Y-m-d');
            if($date_now< $rs_tgl )
            {
                die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('".$base->getLang('pasient discharge sebelum tanggal periksa')." ! ');</script>");
            }
            //check pass
            if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
            {
				if($act_ref == "radiologi_inap")
				{
					$sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
					$base->dbquery($sql_rad_discharge);
					die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
				}
                $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
                $rs_bed = $base->dbquery($sql);

                //====LAB
                $did_lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
                if (($act_ref == 'lab') && ($rs_bed->fields['current_dept_nr'] != $did_lab))
                {
                    //die("TEST: $act_ref : {$rs->fields['current_dept_nr']} : $did_lab");
                        //do not discharge from bed!!
                        $locid = $this->get_var('special_id');
                        if ($locid == '')
                        {
                            htmldie($base->getLang('Tidak ada id.'));
                        }
                        $sql = "UPDATE laboratory_order_chem SET is_finished='t' WHERE locid='$locid'";
                        $base->dbgetOne($sql);
            die("<script language='javascript'>window.opener.location.replace('?mod=laboratory_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
                }

                //insert patient_bed_usage
                if ($rs_bed->fields['is_inpatient']=='t') // pasien rawat inap
                {
                    $hbid = $rs_bed->fields['current_bed_nr'];
                    $sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
                    $rs_bed2 = $base->dbquery($sql);
                    $price = $rs_bed2->fields['stdprice'];
                    $start_date = $rs_bed2->fields['start_booked'];
                    if($start_date == '' && $rs_bed->fields['is_in_dept']=='t')
                    {
                        $sql = "SELECT reg_date FROM regpatient WHERE regpid=$regpid";
                        $start_date = $base->dbgetOne($sql);
                        $sql = "UPDATE hotel_bed SET start_booked='$start_date' WHERE hbid = $hbid";
                        $base->dbquery($sql);
                    }

					if($rs_bed->fields['is_in_dept']=='t')
					{
						$exit_date = date("Y-m-d H:i:s");
						$create_id=$_SESSION['userdata']->pid;
						$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id)";
						$rs = $base->dbquery($sql);
					}
                }

                //update db
                $sql1 = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='{$this->Q['regpid']}' OR parent_regpid='{$this->Q['regpid']}'";
										
				
                $sql2 = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$_SESSION['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid IN
                                    (SELECT b.current_bed_nr FROM regpatient b
                                     WHERE
                                        (b.regpid='{$this->Q['regpid']}' OR b.parent_regpid='{$this->Q['regpid']}')
                                        AND b.is_inpatient='t')";

                //die($sql1 . "<br /><br />" . $sql2);

                $base->kcfg['soft_error'] = true;
                $base->db->BeginTrans();
                $rs = $base->dbquery($sql1);
                if ($rs_bed->fields['is_inpatient']=='f') {
					if($rs) $rs = $base->dbquery($sql2);
				}
                if ($rs) $base->db->CommitTrans();
                else
                {
                    $this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
                    $base->db->RollBackTrans();
                }

				#$base->db->RollBackTrans();
				#die();

                $base->kcfg['soft_error'] = false;
                if ($rs)
                {
                  if($act_ref == "lab")
                  {
                    die("<script language='javascript'>window.opener.location_replace('?mod=laboratorium_list_order&rnd=".$rnd."&".MYSID."');   window.close();</script>");
                  }
                  elseif($act_ref == "patient")
                  {
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_admit&tipe=0&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "radiologi")
                  {
                    $sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
                    $base->dbquery($sql_rad_discharge);
                    die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "billing")
                  {				  	
				  
                    $rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace(window.opener.location.href+'&rnd=".$rnd."&".MYSID."'); window.opener.location.reload(); window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
				  elseif($act_ref == "rehab_medik")
                  {
                    die("<script language='javascript'>window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');  window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
                  else
                  {
				  	$rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                }
            }
            else
            {
                $this->errormsg = "<script>alert('".$base->getLang('Password salah.')."');</script>";
            }
        }
			if($is_inp=='t')
			{				
				$combo_reason = '<select class="textbox" name="reg_status" onChange="return select_ubah();">
						<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
						<option value="self">'.$base->getlang('Kehendak Pasien (plg paksa)').'</option>
						<option value="consul">'.$base->getlang('Konsul Ke Dokter Lain').'</option>
						<option value="transfer">'.$base->getlang('Transfer ke RS lain (dirujuk)').'</option>
						<option value="dead">'.$base->getlang('Meninggal').'</option>
						<option value="runaway">'.$base->getlang('Tidak Jelas').'</option>
					</select>';
			}
			else
			{
		
				$combo_reason = '
				<select class="textbox" name="reg_status" onChange="return select_ubah();">
					<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
					<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
					<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
					<option value="dead">'.$base->getlang('Meninggal').'</option>
					<option value="refusal">Refusal</option>
					<option value="referral">Referral</option>
				  </select>';
			}
			
            $tpl->assign(array(
                        'PID' => $this->Q['pid'],
                        'V_ROMID' => $romid,
                        'ALERTMSG' => $base->getLang('Pasien Akan Dikeluarkan Dari Rumah Sakit'),
                        'REGPID' => $this->Q['regpid'] . '&'. MYSID,
                        'TITLE' => $base->getLang('Autorisasi'),
                        'PASSWD'=> $base->getLang('Password'),
						'Langsung Masuk Rawat Inap'=>$base->getLang('Langsung Masuk Rawat Inap'),
						'YA'	=>$base->getLang('YA'),
                        'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
                        'REASON' 	=> $base->getLang('Alasan Keluar'),
						'VREASON'	=> $combo_reason,
                        'ENTER' => $base->getLang('Password Autorisasi'),
                        'CLOSE' => $base->getLang('Batal'),
                        'VACT_REF' =>$act_ref,
                        'VSPECIAL_ID' => $this->get_var('special_id'),
                        'HREF' =>$href,
                        'ERRMSG' => $this->errormsg
                    ));

        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_patient_discharge_2($base)/*{{{*/
    {
		//$base->db->debug = true;
		$regpid = @intval($this->get_var('regpid'));
		/* dadan
		#	jika bill_status masih 0 ato 1 maka tampil message bahwa pasien belum bisa dikeluarkan
		#	@14-feb-05
		*/
		$bill_stat 	= $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp   	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		if($bill_stat !=2 && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
				'ALERTMSG'	=> $base->getLang('Pasien belum bisa dikeluarkan karena tagihan pasien belum dikonfirmasikan'),
				'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
		
		#$base->db->debug = true;
		/*** START HERE ***/
        $act_ref = $this->get_var('act_ref');
		$romid =  $this->get_var('romid');
        $tpl = $base->_get_tpl('patient_discharge_auth.html');
        $href = ($this->get_var('mod') =='patient_discharge')? "patient_discharge" : "radiologi_discharge" ;

        if ($this->P['dologin'] != '') //proses
        {
			#$base->db->debug = true;
            $rnd = rand(1,10000);
            //cek tanggal
                $cek_tgl="select reg_date from regpatient where regpid='$regpid'";
                $rs_tgl = substr($base->dbgetOne($cek_tgl),0,10);
                $date_now= date('Y-m-d');

                if($date_now< $rs_tgl )
                {
                    die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('".$base->getLang('pasient discharge sebelum tanggal periksa')." ! ');</script>");
                }
		
            //check kalo rawat inap hanya bisa oleh TPP
                /*
            $sqlc = "SELECT is_inpatient FROM regpatient WHERE regpid='$regpid'";
            $cek_rawin = $base->dbGetOne($sqlc);
            if (($cek_rawin == 't')  && ($_SESSION['userdata']->is_admin == 'f') && ($act_ref != "radiologi_inap"))//rawat inap
            {
//              print_r($_SESSION['userdata']->group);exit;
                $found_group = false;
                foreach ($_SESSION['userdata']->group as $gk=>$gv)
                {
                    if ($this->group_tpp[$gk] == 'yes' || in_array(76,$_SESSION['userdata']->group))
                    {
                        $found_group = true;
                        break;
                    }
                }
                if (!$found_group)
                {
                    die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('".$base->getLang('Discharge pasien rawat inap hanya bisa dilakukan di TPP')." !');</script>");
                }
            }
*/
            //check pass
            $upass = md5($this->P['pass']);
            $sql = "SELECT login_id FROM web_users
                            WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
            $cek = $base->dbGetOne($sql);
			// BY PASS checking password
				$cek = true;
			// -------------------------
            if ($cek) //okay
            {
				if($act_ref == "radiologi_inap")
				{
					$sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
					$base->dbquery($sql_rad_discharge);
					die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
				}


                $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
                $rs_bed = $base->dbquery($sql);

                //====LAB
                $did_lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
                if (($act_ref == 'lab') && ($rs_bed->fields['current_dept_nr'] != $did_lab))
                {
                    //die("TEST: $act_ref : {$rs->fields['current_dept_nr']} : $did_lab");
                        //do not discharge from bed!!
                        $locid = $this->get_var('special_id');
                        if ($locid == '')
                        {
                            htmldie($base->getLang('Tidak ada id.'));
                        }
                        $sql = "UPDATE laboratory_order_chem SET is_finished='t' WHERE locid='$locid'";
                        $base->dbgetOne($sql);
            die("<script language='javascript'>window.opener.location.replace('?mod=laboratory_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
                }

                //insert patient_bed_usage
                if ($rs_bed->fields['is_inpatient']=='t') // pasien rawat inap
                {
                    $hbid = $rs_bed->fields['current_bed_nr'];
                    $sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
                    $rs_bed2 = $base->dbquery($sql);
                    $price = $rs_bed2->fields['stdprice'];
                    $start_date = $rs_bed2->fields['start_booked'];
                    if($start_date == '' && $rs_bed->fields['is_in_dept']=='t')
                    {
                        $sql = "SELECT reg_date FROM regpatient WHERE regpid=$regpid";
                        $start_date = $base->dbgetOne($sql);
                        $sql = "UPDATE hotel_bed SET start_booked='$start_date' WHERE hbid = $hbid";
                        $base->dbquery($sql);
                    }

					if($rs_bed->fields['is_in_dept']=='t')
					{
						$exit_date = date("Y-m-d H:i:s");
						$create_id=$_SESSION['userdata']->pid;
						$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id)";
						$rs = $base->dbquery($sql);
					}
                }

                //update db
                $sql1 = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='{$this->Q['regpid']}' OR parent_regpid='{$this->Q['regpid']}'";
										
				
                $sql2 = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$_SESSION['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid IN
                                    (SELECT b.current_bed_nr FROM regpatient b
                                     WHERE
                                        (b.regpid='{$this->Q['regpid']}' OR b.parent_regpid='{$this->Q['regpid']}')
                                        AND b.is_inpatient='t')";

                //die($sql1 . "<br /><br />" . $sql2);

                $base->kcfg['soft_error'] = true;
                $base->db->BeginTrans();
                $rs = $base->dbquery($sql1);
                if ($rs_bed->fields['is_inpatient']=='f') {
					if($rs) $rs = $base->dbquery($sql2);
				}
                if ($rs) $base->db->CommitTrans();
                else
                {
                    $this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
                    $base->db->RollBackTrans();
                }

				#$base->db->RollBackTrans();
				#die();

                $base->kcfg['soft_error'] = false;
                if ($rs)
                {
                  if($act_ref == "lab")
                  {
                    die("<script language='javascript'>window.opener.location_replace('?mod=laboratorium_list_order&rnd=".$rnd."&".MYSID."');   window.close();</script>");
                  }
                  elseif($act_ref == "patient")
                  {
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_admit&tipe=0&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "radiologi")
                  {
                    $sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
                    $base->dbquery($sql_rad_discharge);
                    die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "billing")
                  {				  	
				  
                    $rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace(window.opener.location.href+'&rnd=".$rnd."&".MYSID."'); window.opener.location.reload(); window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
				  elseif($act_ref == "rehab_medik")
                  {
                    die("<script language='javascript'>window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');  window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
                  else
                  {
				  	$rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                }
            }
            else
            {
                $this->errormsg = $base->getLang('Password salah.');
            }
        }
			if($is_inp=='t')
			{				
				$combo_reason = '<select class="textbox" name="reg_status" onChange="return select_ubah();">
						<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
						<option value="self">'.$base->getlang('Kehendak Pasien (plg paksa)').'</option>
						<option value="consul">'.$base->getlang('Konsul Ke Dokter Lain').'</option>
						<option value="transfer">'.$base->getlang('Transfer ke RS lain (dirujuk)').'</option>
						<option value="dead">'.$base->getlang('Meninggal').'</option>
						<option value="runaway">'.$base->getlang('Tidak Jelas').'</option>
					</select>';
			}
			else
			{
		
				$combo_reason = '
				<select class="textbox" name="reg_status" onChange="return select_ubah();">
					<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
					<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
					<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
					<option value="dead">'.$base->getlang('Meninggal').'</option>
					<option value="refusal">Refusal</option>
					<option value="referral">Referral</option>
				  </select>';
			}
			
            $tpl->assign(array(
                        'PID' => $this->Q['pid'],
                        'V_ROMID' => $romid,
                        'ALERTMSG' => $base->getLang('Pasien Akan Dikeluarkan Dari Rumah Sakit'),
                        'REGPID' => $this->Q['regpid'] . '&'. MYSID,
                        'TITLE' => $base->getLang('Autorisasi'),
						'Langsung Masuk Rawat Inap'=>$base->getLang('Langsung Masuk Rawat Inap'),
						'YA'	=>$base->getLang('YA'),
                        'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
                        'REASON' 	=> $base->getLang('Alasan Keluar'),
						'VREASON'	=> $combo_reason,
                        'ENTER' => $base->getLang('Password Autorisasi'),
                        'CLOSE' => $base->getLang('Batal'),
                        'VACT_REF' =>$act_ref,
                        'VSPECIAL_ID' => $this->get_var('special_id'),
                        'HREF' =>$href,
                        'ERRMSG' => $this->errormsg
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_patient_inside($base)/*{{{*/
    {		
		#$base->db->debug=true;
		if(($this->get_var('mod') == 'bloodbank_order') || ($this->get_var('mod') == 'hemodialisa_order')) {
			$tpl = $base->_get_tpl('patient_list_rawat2.html');
			$vsearch = $this->get_var('search');
		} else {
		    if($this->get_var('cetak')=='yes')
                $tpl = $base->_get_tpl('print_list_patient.html');
            else
			    $tpl = $base->_get_tpl('patient_list_rawat.html');
			$vsearch = $this->get_var('search');
		}
				
        if ($this->get_var('xls') == 'yes')
        {
			$tpl->defineDynamicBlock(array('row','search'));
			$tpl->Assign('search','');
          
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=purchase_order.xls');
			
			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd     = fopen ($filename, "r");
			$css    = fread ($fd, filesize ($filename));
			fclose ($fd);
			$filename   = $base->kcfg['basedir']."assets/styles/reset.css";
			$fd     = fopen ($filename, "r");
			$css    .= fread ($fd, filesize ($filename));
			fclose ($fd);
			$filename   = $base->kcfg['basedir']."assets/styles/frame.css";
			$fd     = fopen ($filename, "r");
			$css    .= fread ($fd, filesize ($filename));
			fclose ($fd);
			$newtpl = $base->_get_tpl('one_var.html');
			$newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
			$newtpl->parseConcat();
		}
		else
		{
			$tpl->defineDynamicBlock(array('row'));
		}
		$d = new dateparse;
        
		$is_lab = $this->get_var('is_lab');
		$is_rmedik = $this->get_var('is_rmedik');
		$is_inp = $this->get_var('is_inp');
		$is_mcu = $this->get_var('is_mcu');
		$is_igd = $this->get_var('is_igd');
		$is_bebas = $this->get_var('is_bebas');
		
        if (!$this->Q['d'] || !$this->Q['m'] || !$this->Q['y'])
        {
            $this->Q['d'] = date('d',time());
            $this->Q['m'] = date('m',time());
            $this->Q['y'] = date('Y',time());
        }

        $dsearch = "{$this->Q['y']}-{$this->Q['m']}-{$this->Q['d']}";

        if ($this->Q['cmd'] == 'archive') //list pasien masuk per tgl
        {
            $addsql = " AND b.reg_date='{$dsearch}'";
        }
        else //current pasien rawat list
        {
            $addsql = " AND b.is_discharged='f'";
        }
				
        $now = date('Y-m-d');
		$dt = $this->fill_date_options($base,$tpl);		
		
		$tpl->assign(array(
			'DATE' => $d->isodate2string($dt['start']).' - '.$d->isodate2string($dt['end']),			
		));
		
        $tpl->assign('LIST_MENU',"<li>{VMENU1}</li><li>{VMENU2}</li><li>{VMENU3}</li><li>{VMENU4}</li>");		
	//iwenk: identifikasi array
        /*$sql="SELECT pid FROM regpatient order by pid";
        $rs_pid = $base->dbQuery($sql);
        if(!$rs_pid->EOF)
        $i=0;
        while(!$rs_pid->EOF){
        	$_pid = $rs_pid->fields['pid'];
        	$list_pid_v[$_pid]=0;
        	$list_pid_a[$_pid]=0;
        	$rs_pid->moveNext();
        	$i++;
        }        */
        //end of iwenk:
        
	$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getLang('Tidak ada pasien yang dirawat')."<em></font></td></tr>";
	//echo $vsearch."<br>";
	
	if($vsearch == '') {
		$sql = 'SELECT		b.doctor_id,a.pid
							--,x.name_real AS nama_dokter
							,a.name_real,
                            a.name_family,a.name_marga,a.pid,a.addr_str,a.addr_str1,a.sex,b.ifirm_id,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,                            
                            b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr,
							b.surat_jamin_masuk
							,b.surat_jamin_nomor,b.urutan,a_counter,v_counter, a.old_rm
                        FROM person a,regpatient b
							--,person x
                        WHERE 1=2';
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getLang('Lakukan Pencarian Pasien')."<em></font></td></tr>";
    } 
	else 
	{
	   $sql = "SELECT	b.doctor_id,a.pid,a.name_real
	   					--,x.name_real AS nama_dokter
						, a.name_family,a.name_marga,a.pid,a.addr_str,addr_str1,a.sex,b.ifirm_id,
                        b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                        (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,                            
						b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr,
						b.surat_jamin_masuk,b.surat_jamin_nomor,b.urutan,a_counter,v_counter, a.old_rm
               FROM 	person a,regpatient b
			   			--,person x
               WHERE   	
			   			--x.pid = b.doctor_id AND
                        a.pid=b.pid $addsql 
						AND b.is_perjanjian='f'
		";		
		// searching pasien
		$no_rm = str_replace("-","",$this->get_var('no_rm'));
		$sql .= ($no_rm!='')?" AND a.pid=".$no_rm:"";
		
		$old_rm = $this->get_var('old_rm');
		$sql .= ($old_rm!='')? " AND a.old_rm like '%".$old_rm."%'"  : "";
		
		$nama = strtolower($this->get_var('nama'));
		
		if($nama!='') {
			if (strlen($nama)<3)
			{			  			  		  
			  die('<script language="javascript">
						alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'.\');
						window.location.replace(\'?mod=patient_inside&'.MYSID.'\');
					</script>');		  
			}
		}
		$sql .= ($nama!='')?" AND ((lower(a.name_real) like '%%".$nama."%%') or (lower(a.name_family) like '%%".$nama."%%') or (lower(b.nama_bebas) like '%%".$nama."%%'))":"";
		$ortu = strtolower($this->get_var('ortu'));
		$sql .= ($ortu!='')?" AND ((lower(a.ayah) like '%%".$ortu."%%') or (lower(a.ibu) like '%%".$ortu."%%'))":"";
		
		$alamat = strtolower($this->get_var('alamat'));
		
		$sql .= ($alamat!='')?" AND lower(a.addr_str1) like '%%".$alamat."%%'":"";
		$nohp = $this->get_var('nohp');
		$sql .= ($nohp!='')?" AND a.mobile_nr = '".$nohp."'":"";		
		$date_birth = $this->get_var('date_birth');		
		$sql .= ($date_birth!='')?" AND date(a.date_birth) = '".$date_birth."'":"";
			
		$sql .= ($is_inp!='') ? " AND is_inpatient='$is_inp'" : "";
		$sql .= ($is_inp=='f') ? " AND b.current_dept_nr <> '27'" : "";
		
		$sql .= ($is_igd=='t')? " AND b.current_dept_nr = '18'":"";	
		
		$sql .= ($is_mcu=='t')? " AND b.current_dept_nr = '27'" : "";
		
		$sql .= ($is_bebas=='t') ? " AND a.pid='0'" : "";
		$sql .= ($is_bebas=='f') ? " AND a.pid<>'0'" : "";
		
		$current_dept_nr = $this->get_var('did');
		$sql .= ($current_dept_nr!='')?" AND b.current_dept_nr=".$current_dept_nr:"";
		
		$sql .= " AND DATE(b.reg_date) BETWEEN DATE('".$dt['start']."') AND DATE('".$dt['end']."') ";
		
		$order_by = $this->get_var('order_by',5);
		
		// iwenk : test dulu diganti order_by
		//if($order_by=='') $sql .= " order by date(b.reg_date) desc";
		if($order_by=='') $sql .= " order by (SELECT c.name_short FROM department c
         		WHERE c.did=b.current_dept_nr), date(b.reg_date) desc";				
		
		else {
			switch($order_by)
			{
				case 1 : $sql .= " order by a.pid, date(b.reg_date) desc";break;							
				case 2 : $sql .= " order by lower(a.name_real), date(b.reg_date) desc";break;
				case 3 : $sql .= " order by lower(a.addr_str1), date(b.reg_date) desc";break;
				case 4 : $sql .= " order by (SELECT c.name_short FROM department c 
											WHERE c.did=b.current_dept_nr), date(b.reg_date) desc";break;
				case 5 : $sql .= " order by b.reg_date desc";break;
			}
		}
		
		$sql .= ", b.urutan";		
		$rss= $base->db->Execute($sql);		  
		$no_rm = $this->get_var('no_rm');
		$s .= ($no_rm!='')?"&no_rm=".$no_rm:"";
		$old_rm = $this->get_var('old_rm');
		$s .= ($old_rm!='')?"&old_rm=".$old_rm:"";
		$nama = $this->get_var('nama');
		$s .= ($nama!='')?"&nama=".$nama:"";
		$ortu = $this->get_var('ortu');
		$s .= ($ortu!='')?"&ortu=".$ortu:"";
		$alamat = $this->get_var('alamat');
		$s .= ($alamat!='')?"&alamat=".$alamat:"";
		$nohp = $this->get_var('nohp');
		$s .= ($nohp!='')?"&nohp=".$nohp:"";
		$date_birth = $this->get_var('date_birth');
		$s .= ($date_birth!='')?"&date_birth=".$date_birth:"";
		$day = $this->get_var('d'); $d2 = $this->get_var('d2');
		$m = $this->get_var('m'); $m2 = $this->get_var('m2');
		$y = $this->get_var('y'); $y2 = $this->get_var('y2');		
		$s .= "&d=$day&m=$m&y=$y&d2=$d2&m2=$m2&y2=$y2";
		 		 				  
		  if($rss=='') {								
		  	die('<script language="javascript">					
					window.location.replace(\'?mod=patient_inside'.$s.'&'.MYSID.'\');
				</script>');
		  }
		  
		  $count_row= $rss->RecordCount();
		  	
            if($this->get_var('cetak')!='yes')
            {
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
    					$tpl->assign('PREVNEXT', $l);
    				}else{
    				$tpl->assign('PREVNEXT','');
    			}
            }
            else
            $rs = $base->dbQuery($sql);
			
		} // end if search
        		
        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KOSONG',$kosong);
        }else{
            $tpl->assign('KOSONG','');
        }	
		
        $xx = @intval($this->get_var('row') * $base->kcfg['maxnum']) + 1;
        while (!$rs->EOF)        
        {        			
        	// VISIT INFORMATION -- Iwenk		        	        	
		/*$tipe_2=$this->get_admit_type_outpatient($base,$rs->fields['pid']);		
		if($tipe_2=='Rawat Jalan'){				
			$nilai_2='V'.$rs->fields['v_counter'];					
		}				
		$tipe_3=$this->get_admit_type_inpatient($base,$rs->fields['pid']);		
		if($tipe_3=='Rawat Inap'){				
			$nilai_2='A'.$rs->fields['a_counter'];			
		}
		echo $nilai_2;*/
		if($rs->fields['v_counter']!="")
			$nilai_2="V".$rs->fields['v_counter'];
		else
			$nilai_2="A".$rs->fields['a_counter'];		
		// END VISIT iNFORMATION --iwenk
		
			if($rs->fields['is_inpatient']=='t')
			{
				$sqlx = "SELECT b.room_prefix||''||b.room_nr as ruang
						FROM hotel_bed a,hotel_room b,hotel_class c
						WHERE b.hrid=a.hrid AND c.hcid=b.hcid AND a.hbid=".$rs->fields['current_bed_nr'];
				#$rsx = $base->dbGetOne($sql);
				$vdept = $base->dbGetOne($sqlx);				
			}
			else
			{ 	
				$vdept = $rs->fields['dept'];
			}
          $nama1=ucwords($rs->fields['name_real'])."&nbsp;".ucwords($rs->fields['name_marga']);
          $nama2=$rs->fields['nama_bebas'];
          $href1="?mod=patient_select&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&cmd=view_detail&".MYSID."";
          $href2="?mod=patient_select&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&cmd=view_detail&".MYSID."";
		  
			
		  if($this->get_var('mod')=='laboratory_order')
		  {
					#?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&regpid=290&pid=19866&TMV3=4b375e30a87c00e25695d6ea58f20c78
		  	  $href1 = "?mod=laboratory_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=lab&".MYSID;
					$href2 = "?mod=laboratory_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=lab&".MYSID;
			  $onclick = "popFullScreen(this.href);return false;";
		  }
		  elseif($this->get_var('mod')=='radiologi_order')
		  {
			  $href1 = "?mod=radiologi_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=rad&".MYSID;
				$href2 = "?mod=radiologi_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=rad&".MYSID;
			  $onclick = "popFullScreen(this.href);return false;";
		  }
		  elseif($this->get_var('mod')=='bloodbank_order')
		  {
		  	  $href1 ="?mod=bloodbank_detail_inap2&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=blood&is_inp=".$is_inp."&is_igd=".$is_igd."&".MYSID;
					$href2 = "?mod=bloodbank_detail_inap2&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=blood&is_inp=".$is_inp."&is_igd=".$is_igd."&".MYSID;
			  $onclick = "popFullScreen(this.href);return false;";	
		  }
		  elseif($this->get_var('mod')=='ambulance_j_order')
		  {
		  	$href1 = "?mod=ambulance_j_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=amb&".MYSID;
                        $onclick = "popFullScreen(this.href);return false;";
				$href2 = "?mod=ambulance_j_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=amb&".MYSID;
                        $onclick = "popFullScreen(this.href);return false;";
		  }
		  elseif($this->get_var('mod')=='hemodialisa_order')
		  {
						$href1 = "?mod=hemodialisa_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=hemo&".MYSID;
						$href2 = "?mod=hemodialisa_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=hemo&".MYSID;
						$onclick = "popFullScreen(this.href);return false;";
		  }
		  elseif($this->get_var('mod')=='rehab_medik_orderv2')
		  {
			  #?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&regpid=290&pid=19866&TMV3=4b375e30a87c00e25695d6ea58f20c78
		  	  $href1 = "?mod=rehab_medik_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=rmedik&".MYSID;
			  $href2 = "?mod=rehab_medik_detail_inap&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&from=rmedik&".MYSID;
			  $onclick = "popFullScreen(this.href);return false;";
		  }
	      else
		  {
		  	  $onclick = '';
		  }
		  
				//luthfi nambah perusahaan
				$vprshn = "-";
				$sjm = '-';
			   	if($rs->fields['ifirm_id']!='')
				{
					$sql="SELECT ifirm_name FROM insurance_firm WHERE ifirm_id =".$rs->fields['ifirm_id'];
					$vprshn = $base->dbGetOne($sql);
					if($rs->fields['is_inpatient']=='t')
					{
						if($rs->fields['surat_jamin_masuk']=='f')
							$sjm = '[<a href="?mod=patient_surat_jamin_masuk&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'add_nomor_jamin\',400,200,\'no\');return false;">Masukan</a>]';
						else
							$sjm = $rs->fields['surat_jamin_nomor'];
					}
				}				
                $img = ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']);
            $tpl->assignDynamic('row', array(
				'VNORM'   		=> $this->get_medical_record_id($rs->fields['pid']),
				'VOLDRM'   		=> ($rs->fields['old_rm']!='') ? '<br><font color="red">['.$rs->fields['old_rm']."]</font>" : "",
				//'NU'			=> $rs->fields['urutan'],
				'NU'			=> $xx,
				'VVISIT'			=> $nilai_2,
				'VSEXX'   		=> $this->get_sex($rs->fields['sex']),
				'VSEX'    		=> ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']),
				'VALAMAT' 		=> ($rs->fields['pid']==0)?$rs->fields['alamat_bebas']:$rs->fields['addr_str1'],
				'VTGL'    		=> $d->dbtstamp2stringlong($rs->fields['reg_date']),
				'VDEPT'   		=> $vdept,
				//'VDOKTER'   		=> $rs->fields['nama_dokter'],
				'VDOKTER'   	=> $this->_get_doctor_name($base,$rs->fields['doctor_id']),
				'VONCLICK'		=> $onclick,
				'HREF'    		=> ($rs->fields['pid']==0)?$href2:$href1,
				'VNAMA'   		=> ($rs->fields['pid']==0)?$nama2:$nama1,
                'VICON'         => ($this->get_var('cetak')=='yes')?"":'<img src="images/icon/'.$img.'" title="'.$this->get_sex($rs->fields['sex']).'" />',
				'VPRSHN'  		=>  $vprshn,
				'VSRT_JAMIN'	=> $sjm,
				'VTIPE'   		=> $this->get_admit_type_name($base,$rs->fields['regpid']),
				'PILIH'   		=> "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

			$xx++;
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
				
		// STATIC ---------
		if($is_inp!='')
			$rawat = ($is_inp=='t') ? 'Rawat Inap' : 'Rawat Jalan';
		elseif($is_mcu=='t') // Asalnya Medical Check up
			$rawat = ($this->get_var('mod')=='bloodbank_order')?'IGD':'MCU'; 
		elseif($is_bebas=='t')
			$rawat = 'Bebas';
		
		$link  = ($is_inp!='')?'&is_inp='.$this->get_var('is_inp'):'';
		$link .= ($is_bebas!='')?'&is_bebas='.$this->get_var('is_bebas'):'';
		$link .= ($is_mcu!='')?'&is_mcu='.$this->get_var('is_mcu'):'';
		
		$tpl->Assign(array(
				'TITLE'	=> $base->getLang('List Pasien '.$rawat),
				'ACT_BYNAMA'=> '?mod='.$this->get_var('mod').$link.'&sortby=name&'.MYSID,
				'ACT_BYTGL'=> '?mod='.$this->get_var('mod').$link.'&sortby=date&'.MYSID,
				'TABCLR_RI'	=> ($is_inp=='t') ? '#B15DAB' : '#D1A1CF', // #B15DAB || #D1A1CF
				'TABCLR_RJ'	=> ($is_inp=='f') ? '#B15DAB' : '#D1A1CF',
				'TABCLR_MC' => ($is_mcu=='t') ? '#B15DAB' : '#D1A1CF',
				'TABCLR_BE' => ($is_bebas=='t') ? '#B15DAB' : '#D1A1CF',
				'SID'			=> MYSID,
			));
		
		$s .= ($this->get_var('search')!='')?"&search=yes":"";
		if($this->get_var('mod')=='laboratory_order')
		  {
			  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&is_lab=t&mod=laboratory_order".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>"; 
			  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&is_lab=t&mod=laboratory_order".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>"; 
			  $menu3 = "<a href=\"?is_mcu=t&mod=laboratory_order".$s."&{SID}\">".$base->getlang('Medical Check Up')."</a>";
			  $menu4 = "<a href=\"?is_bebas=t&mod=laboratory_order".$s."&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
			  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF';
			  $disp_ri = "";
			  $disp_src =''; 
			  $vmod = 'search_from_lab';
			  $vurl = '?mod=patient_admit_laboratory&tipe=3&cmd=admit_lab&pid=0&from=or_lab';
		  }
		  elseif($this->get_var('mod')=='radiologi_order')
		  {
			  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&mod=radiologi_order".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>"; 
			  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=radiologi_order".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>"; 
			  $menu3 = "<a href=\"?is_mcu=t&mod=radiologi_order".$s."&{SID}\">Medical Check Up</a>";
			  $menu4 = "<a href=\"?is_bebas=t&mod=radiologi_order".$s."&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
			  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF';
			  $disp_ri = "";
			  $disp_src =''; 
			  $vmod = 'search_from_rad';
				$vurl = '?mod=patient_admit_radiologi&tipe=4&cmd=admit_radiologi&pid=0&'.MYSID;
		  }
		  elseif($this->get_var('mod')=='bloodbank_order')
		  {
			  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&mod=bloodbank_order".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>"; 
			  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=bloodbank_order".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>"; 
			  $menu3 = "<a href=\"?is_igd=t&mod=bloodbank_order".$s."&{SID}\">IGD</a>";
			  //$menu4 = "<a href=\"?is_bebas=t&mod=bloodbank_order&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
			  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF';
			  $disp_ri = "";
			  $disp_src =''; 
			  $vmod = 'search_from_blood';
		  }
		  elseif($this->get_var('mod')=='ambulance_j_order')
		  {
				  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&mod=ambulance_j_order".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>";
				  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=ambulance_j_order".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>";
				  $menu3 = "<a href=\"?is_igd=t&mod=ambulance_j_order".$s."&{SID}\">".$base->getlang('IGD')."</a>";
				  $menu4 = "<a href=\"?mod=patient_admit_ugd&cmd=admit_ugd&pid=0&is_ambulan=t".$s."&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
				  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF'; //#B15DAB || #D1A1CF
				  $disp_ri = "";
				  $disp_src ='';
				  $vmod = 'search_from_ambulance_j';
		  }
		  elseif($this->get_var('mod')=='hemodialisa_order')
		  {
				  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&mod=hemodialisa_order".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>";
				  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=hemodialisa_order".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>";
				  $menu3 = "<a href=\"?is_igd=t&mod=hemodialisa_order".$s."&{SID}\">".$base->getlang('IGD')."</a>";
				  //$menu4 = "<a href=\"?mod=patient_admit_ugd&cmd=admit_ugd&pid=0&is_ambulan=t&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
				  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF';
				  $disp_ri = "";
				  $disp_src ='';
				  $vmod = 'search_from_hemodialisa';
		  }
		  elseif($this->get_var('mod')=='rehab_medik_orderv2')
		  {
			  $menu1 = "<a href=\"?is_inp=t&is_bebas=f&mod=rehab_medik_orderv2".$s."&{SID}\">".$base->getlang('Rawat Inap')."</a>"; 
			  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=rehab_medik_orderv2".$s."&{SID}\">".$base->getlang('Rawat Jalan')."</a>"; 
			  $menu3 = "<a href=\"?is_mcu=t&mod=rehab_medik_orderv2".$s."&{SID}\">Medical Check Up</a>";
			  $menu4 = "<a href=\"?is_bebas=t&mod=rehab_medik_orderv2".$s."&{SID}\">".$base->getlang('Pasien Bebas')."</a>";
			  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF';
			  $disp_ri = "";
			  $disp_src =''; 
			  $vmod = 'search_from_rmedik';
				$vurl = '?mod=patient_admit_rehab_medik&tipe=4&cmd=admit_rehab_medik&pid=0&'.MYSID;
		  }
	      else
		  {
				$class1 = ($is_inp=='t')?'class=current':'';
				$class2 = ($is_inp=='f' && $is_bebas=='f')?'class=current':'';
				$class3 = ($is_mcu=='t')?'class=current':'';
				$class4 = ($is_bebas=='t')?'class=current':'';
			  $menu1 = "<a href=\"?is_inp=t&mod=patient_inside".$s."&".MYSID."\" ".$class1.">".$base->getlang('Rawat Inap')."</a>";	
			  $menu2 = "<a href=\"?is_inp=f&is_bebas=f&mod=patient_inside".$s."&".MYSID."\" ".$class2.">".$base->getlang('Rawat Jalan')."</a>"; 
			  $menu3 = "<a href=\"?is_mcu=t&mod=patient_inside".$s."&".MYSID."\" ".$class3.">".$base->getlang('Medical Check Up')."</a>";
			  $menu4 = "<a href=\"?is_bebas=t&mod=patient_inside".$s."&".MYSID."\" ".$class4.">".$base->getlang('Pasien Bebas')."</a>";
			  $st = ($is_inp=='t') ? '#B15DAB' : '#D1A1CF'; // warna
			  $disp_src ='none'; 
		  }
		  
		  
		  	//$rd = $base->dbQuery("SELECT name_short, did FROM department where dept_type='0' order by lower(name_short)");
			$rd = $this->_get_data_department($base, 'f', '0', 't');
			$dept = $rd->getMenu2('did', $this->get_var('did'), true, false, 0, 'class="textbox" id="did"');
		  
		  	$sob = "select '".$base->getLang('No. RM')."', 1 union
					select '".$base->getLang('Nama')."', 2 union
					select '".$base->getLang('Alamat')."', 3 union
					select '".$base->getLang('Keterangan')."', 4 union
					select '".$base->getLang('Tanggal Masuk')."', 5";
		  	$ob = $base->dbQuery($sob);
		  	$tpl->assign(array(
				'MOD'		=>	$this->get_var('mod'),
				'VMENU1' => $menu1,
				'VMENU2' => $menu2,
				'VMENU3' => $menu3,
				'VMENU4' => $menu4,
				'TABCLR_RI'	 => $st,	
				'VDISP_RI'	=> $disp_ri,
				'VDISP_SRC'	=> $disp_src,
				'VMOD' => $vmod,
				'SID'	=> MYSID,
				'URL'		=> $vurl,
				
				// ------------ Searching ------------ //
				'is_inp'	=>	$this->get_var('is_inp'),
				'is_mcu'	=>	$this->get_var('is_mcu'),
				'VRM'		=>	$this->get_var('no_rm'),
				'VCOLDRM'		=>	$this->get_var('old_rm'),
				'NAMA'		=>	$this->get_var('nama'),
				'ORTU'		=>	$this->get_var('ortu'),
				'VALM'		=>	$this->get_var('alamat'),
				'NOHP'		=>	$this->get_var('nohp'),
				'VLHR'		=>	$this->get_var('date_birth'),
				'DEPT'		=>	$dept,
				'ORDER_BY'	=>	$ob->getMenu2('order_by', $this->get_var('order_by'), true, false, 0, 'class="textbox" id="order_by"'),
				
				'Nama'		=>	$base->getLang('Nama'),
				'Nama Ibu'		=>	$base->getLang('Nama Ibu'),
				'Alamat'		=>	$base->getLang('Alamat'),
				'No.HP'		=>	$base->getLang('No. HP'),
				'Tgl.Lahir'		=>	$base->getLang('Tgl. Lahir'),
				'Order_By'		=>	$base->getLang('Sort By'),
				
				'CARI'		=>	$base->getLang('Cari'),
				'No.RM'		=>	$base->getLang('No. RM'),
				'No.Urut'		=>	$base->getLang('No'),
				'Dokter'		=>	$base->getLang('Dokter'),
				'Keterangan'		=>	$base->getLang('Keterangan'),
				'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
				'Perusahaan'		=>	$base->getLang('Perusahaan'),
				'Surat_Jaminan'		=>	$base->getLang('Surat Jaminan'),
				'(Contoh:21-12-1998)'=>$base->getlang('(Contoh:21-12-1998)'),
				'List Pasien'	=>$base->getlang('List Pasien'),
				'Departemen'	=> $base->getlang('Departemen'),
				'Order By'		=> $base->getlang('Order by'),
                'TGL'           => 'Periode',
                'VTGL'          => $this->get_var('d').'/'.$this->get_var('m').'/'.$this->get_var('y').' - '.$this->get_var('d2').'/'.$this->get_var('m2').'/'.$this->get_var('y2')		
                ));
                
				
		// ----------------
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->assign('PREVNEXT','');  
          $newtpl->assign('ONE',$tpl,'template');
          $newtpl->parseConcat();
          $newtpl->assign('ONE','</body></html>');
          $newtpl->parseConcat();
          $newtpl->echoParsedPage();
          exit;
        }
        
        $this->tpl = $tpl;
    }/*}}}*/

	function sub_surat_jamin_masuk_act($base) /*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$nomor = $this->get_var('nomor');
		
		$sql = "UPDATE regpatient SET surat_jamin_masuk='t',surat_jamin_nomor='".$nomor."'
				WHERE  regpid=".$regpid;
		$ok  = $base->dbQuery($sql);
		if(!$ok)
		{
		
		}
		else
		{
		
		}	
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		/*
		die("<script language='javascript'>window.location.replace('?');</script>");
		*/

	} /*}}}*/
	
	function sub_surat_jamin_masuk($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('form_surat_jaminan.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		
		$tpl->assign(array(
			'VPID'		=> $pid,
			'VREGPID'	=> $regpid,
			'Validasi Surat Jaminan'=> $base->getLang('Validasi Surat Jaminan'),
			'Nomor Surat Jaminan'	=> $base->getLang('Nomor Surat Jaminan'),
			'Simpan'				=> $base->getLang('Simpan'),
			'Batal'					=> $base->getLang('Batal'),
		));
		$this->tpl = $tpl;
		
	} /*}}}*/
	
    /*======================Register Penomoran===========================*/
    function sub_register_penomoran($base)/*{{{*/
    {
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=register_penomoran_excel.xls');
			$tpl = $base->_get_tpl('register_penomoran_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('register_penomoran.html');
		}
		
        $tpl->defineDynamicBlock('row');
        $dt = new dateparse;
        //$company_sort =  $base->dbGetOne("select data from configs where confname='company_name_sort'");
        $company_sort =  $base->dbGetOne("select data from configs where confname='company_name'");

        //assign static
        $tpl->assign(array(
		'TITLE' =>  $base->getLang('Register Penomoran'),
		'NOMOR' =>  $base->getLang('Nomor'),
		'URUT'  =>  $base->getLang('Urut'),
		'RM'    =>  $base->getLang('RM'),
		'NM_REAL'   =>  $base->getLang('Nama Sendiri'),
		'NM_FAMILY' =>  $base->getLang('Nama Keluarga'),
		'IN_HOSPITAL'   =>  $base->getLang("$company_sort"),
		'URL'   =>  '?mod=patient_penomoran',
		'VMOD'  =>  'patient_penomoran',
		'EX_HOSPITAL'  =>  $base->getLang("Non $company_sort"),
		'NAMA'  =>  $base->getLang('Nama'),
		'SEARCH'    =>  $base->getLang('Tampil'),
		'TGL_LHR'   =>  $base->getLang('Tanggal Lahir'),
		'DOKTER'    =>  $base->getLang('Dokter'),
		'TGL_KUNJUNG1'  =>  $base->getLang('Tgl.Kunj Klinik yang Pertama'),
		'USER'    =>  $base->getLang('Petugas Pendaftaran')
		));

		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d)    $d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m)    $m=date("m");
		if ($y) $tgl_reg=$y.'-'.str_pad($m,2,"0",STR_PAD_LEFT).'-'.str_pad($d,2,"0",STR_PAD_LEFT);
		if (!$y)    $y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		//untk tgl search
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
							dateparse::get_combo_option_date($d) .
						"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
							dateparse::get_combo_option_month($m) .
						"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
							dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
						"</select>\r\n";
		$tpl->Assign('VTGLREG',$tgls);

        //sql
        $sql = "SELECT a.pid,a.name_real,a.is_born_here,a.name_marga,a.name_family,a.date_birth,a.sex,b.create_id, b.name_real as user
                FROM person a, person b 
				WHERE a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f' AND a.create_id=b.pid AND date(a.create_time) = date('$tgl_reg')
            	ORDER BY a.pid ASC";
        //echo $sql;
        $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();
		
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
			'PRINT'		=> '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=laporan_peminjaman&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
            $tpl->assign('PRINT','
			<input type="button" name="print" value="Print" class="buttons" onclick="popFullScreen(\'?mod=print_reg_penomoran&tgl_reg='.$tgl_reg.'&'.MYSID.'\');" >');
       
        	while (!$rs->EOF)
        	{
				$pid = $rs->fields['pid'];
				//utk regpatient
				$sql = "SELECT regpid,reg_date,doctor_id FROM regpatient WHERE pid=$pid ORDER BY regpid";
				$rs_regpid = $base->dbquery($sql);
							
				if (!$rs_regpid->EOF)
				{
					$regpid = $rs_regpid->fields['regpid'];
					$tgl_kunj=$dt->dbtstamp2string($rs_regpid->fields['reg_date']);
					$pid_doc=$rs_regpid->fields['doctor_id'];
					if ($pid_doc)
					{
						//sql dokter
						$sql = "SELECT a.name_real,b.short_id,b.ir_code FROM person a,emp b WHERE (a.pid=$pid_doc AND b.pid=$pid_doc)";
	
						$rs_doc = $base->dbquery($sql);
						$dokter = $rs_doc->fields['short_id'].'. '.$rs_doc->fields['name_real'].' '.$rs_doc->fields['ir_code'];
					}
					else
					{
						$dokter = '';
					}
				}
				$tpl->assignDynamic('row',array(
				'VNO'   		=> $no,
				'VRM'   		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNM_REAL'  	=> ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
				'VNM_FML'   	=> ucwords($rs->fields['name_family']),
				'VIN_HOSPITAL'  => ($rs->fields['is_born_here']=='t')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
				'VEX_HOSPITAL' 	=> ($rs->fields['is_born_here']=='f')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
				'VDOKTER'   	=> ucwords($dokter),
				'VTGL_KUNJUNG1' => $tgl_kunj,
				'VUSER'    		=> $rs->fields['user'],
				'vpid'    		=> $rs->fields['pid'],
				'sid'    		=> MYSID,
				'VSEX'    		=> $this->get_sex_image($rs->fields['sex']),
				'SEX'      		=> $base->getLang($this->get_sex($rs->fields['sex']))
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
				$no++;
			}
		}
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=patient_penomoran_nh&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&is_excel=1&'.MYSID.'&dosearch=Tampil\');"  class="buttons">';
		
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		));
        $this->tpl = $tpl;
    }/*}}}*/


    function sub_register_penomoran_old3012011($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('register_penomoran.html');
        $tpl->defineDynamicBlock('row');
        $dt = new dateparse;

        $company_sort =  $base->dbGetOne("select data from configs where confname='company_name_sort'");

        //assign static
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Register Penomoran'),
                    'NOMOR' =>  $base->getLang('Nomor'),
                    'URUT'  =>  $base->getLang('Urut'),
                    'RM'    =>  $base->getLang('RM'),
                    'NM_REAL'   =>  $base->getLang('Nama Sendiri'),
                    'NM_FAMILY' =>  $base->getLang('Nama Keluarga'),
                    'IN_HOSPITAL'   =>  $base->getLang("$company_sort"),
                    'URL'   =>  '?mod=patient_penomoran',
                    'VMOD'  =>  'patient_penomoran',
                    'EX_HOSPITAL'  =>  $base->getLang("Non $company_sort"),
                    'NAMA'  =>  $base->getLang('Nama'),
                    'SEARCH'    =>  $base->getLang('Tampilkan'),
                    'TGL_LHR'   =>  $base->getLang('Tanggal Lahir'),
                    'DOKTER'    =>  $base->getLang('Dokter'),
                    'TGL_KUNJUNG1'  =>  $base->getLang('Tgl.Kunj Klinik yang Pertama')
                    ));

                    $d=$this->get_var('d');
                    if ($d) $m=$this->get_var('m');
                    if (!$d)    $d=date("d");
                    if ($m) $y=$this->get_var('y');
                    if (!$m)    $m=date("m");
                    if ($y) $tgl_reg=$y.'-'.str_pad($m,2,"0",STR_PAD_LEFT).'-'.str_pad($d,2,"0",STR_PAD_LEFT);
                    if (!$y)    $y=date("Y");
                    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
                    //untk tgl search
                    $tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_date($d) .
                                    "</select>&nbsp;/&nbsp;\r\n";
                    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_month($m) .
                                    "</select>&nbsp;/&nbsp;\r\n";
                    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
                                    "</select>\r\n";
                    $tpl->Assign('VTGLREG',$tgls);

        //sql
        $sql = "SELECT pid,name_real,is_born_here,name_marga,name_family,date_birth,sex
                        FROM person
            WHERE
              is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date(create_time) = date('$tgl_reg')
            ORDER BY pid ASC";
        //echo $sql;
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

        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KET',''.$base->getLang('Data Tidak Ada').'!');
            $tpl->assign('PRINT','');
        }
        else
        {
            $tpl->assign('KET','');
            $tpl->assign('PRINT','<a href="?mod=print_reg_penomoran&tgl_reg='.$tgl_reg.'&'.MYSID.'" onclick="popFullScreen(this.href);return false;"><input type="button" name="print" value="Print" class="buttons"></a>');
        }
        $no = 1;
        while (!$rs->EOF)
        {
            $pid = $rs->fields['pid'];
            //utk regpatient
            $sql = "SELECT regpid,reg_date,doctor_id FROM regpatient WHERE pid=$pid ORDER BY regpid";
            $rs_regpid = $base->dbquery($sql);
						
            if (!$rs_regpid->EOF)
            {
                $regpid = $rs_regpid->fields['regpid'];
                $tgl_kunj=$dt->dbtstamp2string($rs_regpid->fields['reg_date']);
                $pid_doc=$rs_regpid->fields['doctor_id'];
                if ($pid_doc)
                {
                    //sql dokter
                    $sql = "SELECT a.name_real,b.short_id,b.ir_code FROM person a,emp b WHERE (a.pid=$pid_doc AND b.pid=$pid_doc)";

                    $rs_doc = $base->dbquery($sql);
                    $dokter = $rs_doc->fields['short_id'].'. '.$rs_doc->fields['name_real'].' '.$rs_doc->fields['ir_code'];
                }
                else
                {
                    $dokter = '';
                }
            }
            $tpl->assignDynamic('row',array(
                        'VNO'   =>  $no,
                        'VRM'   =>  $this->get_medical_record_id($rs->fields['pid']),
                        'VNM_REAL'  =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                        'VNM_FML'   =>  ucwords($rs->fields['name_family']),
                        'VIN_HOSPITAL'  =>  ($rs->fields['is_born_here']=='t')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
                        'VEX_HOSPITAL' =>  ($rs->fields['is_born_here']=='f')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
                        'VDOKTER'   =>  ucwords($dokter),
                        'VTGL_KUNJUNG1' =>  $tgl_kunj,
                        'VSEX'    => $this->get_sex_image($rs->fields['sex']),
                        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex']))
                        ));
            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
            $no++;
        }

        $this->tpl = $tpl;
    }/*}}}*/

    //======================printing------------------

  function sub_print_member_card($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('card.html');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('pid');
	$dp = new dateparse;

    $sql = "SELECT
      (SELECT data FROM configs WHERE confname='company_name') as company,
      (SELECT data FROM configs WHERE confname='company_address') as addr,
      pid,name_real,name_family, name_marga,sex,TO_CHAR(date_birth,'DD-MM-YYYY') AS date_birth,photo,addr_str1,
	  TO_CHAR((create_time::date + cast('2 years' as interval)),'DD-MM-YYYY') as create_time,title
      FROM person
      WHERE pid='{$pid}'";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      $tpl->echoParsedPage();
      exit;
    }

    srand(time());
    $rnd = rand(0,1000);

	switch($rs->fields['sex'])
	{
		case 'm' : $se='Male';
				   break;
		default  : $se='Female';
				   break;
	}
  if(file_exists('photo/'.$pid.'.'.$rs->fields['photo']))
  {
    $this->cropImage(77, 100, 'photo/'.$pid.'.'.$rs->fields['photo'], 'jpg', 'photo/card/'.$pid.'.'.$rs->fields['photo']);
    $photos = "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>";
  }
  else
  {
    $photos = "";
  }
//	echo $rs->fields['name_real'];
	//$ngaran = $rs->fields['name_real'] . ' ' . $rs->fields['name_marga'];
	//$ngaran = substr($ngaran, 0, 20);
    
    //add icep
    $tgl_now  = date("d-m-Y");
    $tgl_next = strtotime('2 year',strtotime($tgl_now));
    $tgl_next = date('d-m-Y', $tgl_next);
    //echo $tgl_next;
    
    
    $tpl->assign(array(
      'NAMA'   => ($rs->fields['title']!='')?$rs->fields['name_real']." , ".$rs->fields['title']:$rs->fields['name_real'],
      'PID'  => $pid,
	    'TGL_LAHIR'=>$rs->fields['date_birth'],
		'ALAMAT'	=> $rs->fields['addr_str1'],
	    'SEX'	=> $se,
		//'VBERLAKU' => $rs->fields['create_time'],
        'VBERLAKU' => $tgl_next,
      //'PHOTO' => "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>",
      'PHOTO' => $photos,
      'SID' => MYSID,
      'RND' => $rnd,
      'NORM' => $this->get_medical_record_id($pid)
    ));
    $tpl->echoParsedPage();
	if($autoprint=='t')
	{
		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
		$this->sub_autoprint_id_card($base,$htm);
	}
    exit;
  }/*}}}*/
	
	function sub_print_id_member_card($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('id_member_card.html');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('pid');

    $sql = "SELECT
      (SELECT data FROM configs WHERE confname='company_name') as company,
      (SELECT data FROM configs WHERE confname='company_address') as addr,
      pid,name_real,name_family, name_marga,sex,date_birth,photo,member_id
      FROM person
      WHERE pid='{$pid}'";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      $tpl->echoParsedPage();
      exit;
    }

    srand(time());
    $rnd = rand(0,1000);

	switch($rs->fields['sex'])
	{
		case 'm' : $se='Male';
				   break;
		default  : $se='Female';
				   break;
	}
  if(file_exists('photo/'.$pid.'.'.$rs->fields['photo']))
  {
    $this->cropImage(77, 100, 'photo/'.$pid.'.'.$rs->fields['photo'], 'jpg', 'photo/card/'.$pid.'.'.$rs->fields['photo']);
    $photos = "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>";
  }
  else
  {
    $photos = "";
  }
	$ngaran = $rs->fields['name_real'] . ' ' . $rs->fields['name_marga'];
	$ngaran = substr($ngaran, 0, 20);
    $tpl->assign(array(
      'NAMA'   => $ngaran,
      'PID'  => $pid,
	    'TGL_LAHIR'=>$rs->fields['date_birth'],
	    'SEX'	=> $se,
      //'PHOTO' => "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>",
      'PHOTO' => $photos,
      'SID' => MYSID,
      'RND' => $rnd,
      'NORM' => $this->get_medical_record_id($pid),
		'IDMEMBER' => 'BMC'.$this->resize_string_width($rs->fields['member_id'],5,"0")
    ));
    $tpl->echoParsedPage();
	if($autoprint=='t')
	{
		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
		$this->sub_autoprint_id_card($base,$htm);
	}
    exit;
  }/*}}}*/
  
   function sub_print_form_masuk($base)/*{{{*/
  {
  	//$base->db->debug=true;
    $tpl = $base->_get_tpl('print_form_masuk2.html');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid',-1);
	$dp = new dateparse;
	$tpl->defineDynamicBlock('row');
	$tpl->defineDynamicBlock('roww');
	//echo "$pid, $regpid";
	
	    	$sql = "SELECT
					  a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_str1,a.addr_zip,a.addr_city, a.birth_place, a.kecamatan, b.reg_status,
					a.kabupaten,to_char(a.date_birth,'dd MON YYYY') as date_birth, age(date_birth) as usia,b.*,to_char(b.reg_date,'dd MON YYYY HH24:MI') as tanggal_masuk,c.room_prefix,c.room_nr, a.citizenship,DATE(b.reg_date) as tanggal_regis, 
					a.no_ktp, a.religion, a.status, b.referrer_dr, b.referrer_diagnosis,b.reg_procedure,
					a.addr_province, a.ph_nr, a.sex, a.contact_zip, a.addr_str, a.job, 
					 a.ph_code, a.last_education, a.contact_person, a.contact_addr, a.contact_relation,
 					a.contact_ph_code, a.contact_ph_nr, a.contact_mobile_nr, a.nat_id_nr, 
					d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,
					(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y 
						WHERE z.pid=b.referrer_internal_dr AND z.pid=y.pid) AS doctor_rujuk,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
					(SELECT end_date FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS masa_berlaku_penjamin,
					(SELECT addr FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS alamat_penjamin,
					(SELECT phone_main FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS telepon_penjamin,
					(SELECT fax_main FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS fax_penjamin,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type, b.reg_procedure,
						a.vip_position, to_char(b.discharge_date,'dd MON YYYY HH24:MI') as tanggal_keluar,
						(CASE WHEN b.keadaan_keluar = '1' THEN 'Sembuh' 
									WHEN b.keadaan_keluar = '2' THEN 'Belum Sembuh (Membaik)' 
									WHEN b.keadaan_keluar = '3' THEN 'Belum Sembuh (Memburuk)' 
									WHEN b.keadaan_keluar = '4' THEN 'Mati > 48 jam' 
									WHEN b.keadaan_keluar = '5' THEN 'Mati < 48 jam' 
						 ELSE '' END) as keadaan_keluar 
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
        //  b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);
	
    if ($rs->EOF)
    {
	//$regpidnya=$rs->fields['regpid'];
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }
	//yahya
	$tanggal_regis = $rs->fields['tanggal_regis'];
	$sql_ = "SELECT current_dept_nr FROM regpatient WHERE regpid < {$regpid} AND pid={$pid} AND current_dept_nr=18 AND DATE(reg_date)='$tanggal_regis' ORDER BY regpid DESC limit 1";
  $current_dept_nr = $base->dbGetOne($sql_);
		
//	if ($rs->fields['reg_procedure'] =='Unit Darurat')
	if ($current_dept_nr == 18)
	{
		$sql_ = "SELECT reg_reason FROM regpatient WHERE regpid < {$regpid} AND pid={$pid} AND current_dept_nr=18 ORDER BY regpid DESC limit 1";
    $reg_reason_id = $base->dbGetOne($sql_);
		if ($reg_reason_id == 1)
			$reg_reason = "Kecelakaan";
		elseif ($reg_reason_id == 2)
			$reg_reason = "Kecelakaan Kerja";
		elseif ($reg_reason_id == 3)
			$reg_reason = "Perkelahian";
		elseif ($reg_reason_id == 4)
			$reg_reason = "Keracunan";
		elseif ($reg_reason_id == 5)
			$reg_reason = "Melahirkan";
		elseif ($reg_reason_id == 6)
			$reg_reason = "Sakit";
		else
			$reg_reason = "Sakit";
		
	}
	else
	{
		$reg_reason = 'Sakit';
	}

	if ($rs->fields['sex'] =='m')
		{ $kelamin = 'laki-laki'; }
	else 
		{ $kelamin = 'perempuan'; }
		
	//tambahan elfan
	if ($rs->fields['reg_status']=='normal')
		{$keluar='Anjuran Dokter (blh Pulang)';}
	else if ($rs->fields['reg_status']=='self')
		{$keluar='Kehendak Pasien (plg paksa)';}
	else if ($rs->fields['reg_status']=='consul')
		{$keluar='Konsul Ke Dokter Lain';}
	else if ($rs->fields['reg_status']=='dead')
		{$keluar='Meninggal';}
	else if ($rs->fields['reg_status']=='runaway')
		{$keluar='Tidak Jelas';}
	else if ($rs->fields['reg_status']=='transfer')
		{$keluar='Transfer ke RS lain (dirujuk)';}
	else {$keluar='';}
	
	$sql_kode_icd = "SELECT b.kode, b.nama  
					FROM patient_icd a left join icd10 b on (a.icdid=b.icdid) 
					left join icd_diagnosa c on (c.icddid=b.icddid) 
					WHERE a.regpid='$regpid' ORDER BY lower(b.kode)";
	$rs_icd = $base->dbquery($sql_kode_icd);
	
	if($rs_icd ->EOF) $tpl->assign('row',''); 	
    while (!$rs_icd->EOF)
    {
	$icd_kode ="{$rs_icd->fields['kode']} - {$rs_icd->fields['nama']};";
	$tpl->assignDynamic('row',array(
						'kode_icd'	=> 	$icd_kode,
						'tes123'	=> 'tes123',
						));
		
			$tpl->parseConcatDynamic('row');
			$rs_icd->moveNext();
	//$regpidnya=$rs->fields['regpid'];
      //echo $tes = $rs_icd->fields['kode'];
    }
		
		$sql_kode_icopim = "SELECT i.icopim_code, i.icopim_name  
					FROM icopim i left join icopim_patient a on (i.icoid=a.icoid) 
					WHERE a.regpid='$regpid' ORDER BY lower(i.icopim_code)";
					
					//echo $sql_kode_icopim;
	$rs_icopim = $base->dbquery($sql_kode_icopim);
	
	if($rs_icopim ->EOF) $tpl->assign('roww',''); 	
    while (!$rs_icopim->EOF)
    {
	$icopim_kode =$rs_icopim->fields['icopim_code']." - ".$rs_icopim->fields['icopim_name'];
	$tpl->assignDynamic('roww',array(
						'kode_icopim'	=> 	$icopim_kode,
						'tes123'	=> 'tes123',
						));
		
			$tpl->parseConcatDynamic('roww');
			$rs_icopim->moveNext();
    }
	//end tambahan elfan
	//echo $rs->fields['reg_status'];	
		$formulir="FORMULIR SAAT MASUK / KELUAR";
		$data_pasien = "DATA PASIEN";
		$informasi_medis ="INFORMASI MEDIS";
		$dalam_keadaan_darurat ="DALAM KEADAAN DARURAT";
		$penjamin ="PENJAMIN PEMBAYARAN";
	   $room_no= "{$rs->fields['room_prefix']} {$rs->fields['room_nr']} / {$rs->fields['bed_nr']}";
	 
	 $usia=$rs->fields['usia'];
	 $usia=str_replace('years','tahun',$usia);
	 $usia=str_replace('mons','bulan',$usia);
	 $usia=str_replace('days','hari',$usia);
	   $tpl->assign(array(
	   'kode'	=> $rs_icd->fields['kode'],
	   'KELUAR'	=> $keluar,
	   'TES' => $room_no,
	   'FORMULIR' => $formulir,
	   'DATA_PASIEN' => $data_pasien,
	   'INFORMASI_MEDIS' => $informasi_medis,
	   'DALAM_KEADAAN_DARURAT'=> $dalam_keadaan_darurat,
	   'PENJAMIN'=>$penjamin,
      'NAMA'   => $rs->fields['name_real'],
      'RM'   => $this->get_medical_record_id($rs->fields['pid']),
	  'TGL_MASUK' =>$rs->fields['tanggal_masuk'],
	  'KELAS' => $rs->fields['class_name'],
	  'RUANG' => $rs->fields['bed_prefix'],
	  'NO_TIDUR' => $rs->fields['bed_nr'],
	  'TEMPAT_LAHIR' => $rs->fields['birth_place'],
	  'TANGGAL_LAHIR' => $rs->fields['date_birth'],
	  'NATIONALITY' => $rs->fields['citizenship'],
	  'NO_IDENTITAS' => $rs->fields['nat_id_nr'],
	  'AGAMA' => $rs->fields['religion'],
	  'STATUS' => $rs->fields['status'],
	  'UMUR' => $usia,
	  'NO_TLP' => $rs->fields['ph_nr'],
	  'PROPINSI' => $rs->fields['addr_province'],
	  'KELAMIN' => $kelamin,
	  'KODE_POS' => $rs->fields['contact_zip'],
	  'DIAGNOSA' => $rs->fields['referrer_notes'],
	  'DOKTER' => $rs->fields['nama_dokter'],
	  'DOKTER_RUJUK' =>($rs->fields['referrer_dr'] == 'Dalam R.S.') ? $rs->fields['doctor_rujuk'] : '-',
	  'RUJUKAN' => $rs->fields['referrer_dr'],
	  'CARA_MASUK' => $rs->fields['reg_procedure'],
	  'PEKERJAAN' => $rs->fields['job'],
	  'CONTACT_NAMA' => $rs->fields['addr_str'],
	  'CONTACT_ALAMAT' => $rs->fields['addr_str'],
	  'ALAMAT' => $rs->fields['addr_str1'],
	  'KECAMATAN' => $rs->fields['kecamatan'],
	  'KODEPOS' => $rs->fields['addr_zip'],
	  'REG_REASON' => $reg_reason,
	  'HUBUNGAN' => $rs->fields['contact_relation'],
  	  'PHONE_KODE'=> $rs->fields['ph_code'],
	  'PENDIDIKAN'=> $rs->fields['last_education'],
	  'CONTACT_NAMA' => $rs->fields['contact_person'],
	  'CONTACT_ALAMAT' => $rs->fields['contact_addr'],
	  'CONTACT_TLP_KODE' => $rs->fields['contact_ph_code'],
	  'CONTACT_TLP' => $rs->fields['contact_ph_nr'],
	  'CONTACT_HP' => $rs->fields['contact_mobile_nr'],
		'ICOPIM' => $rs->fields['regpid'],
	  'PERUSAAAN/ASURANSI'=>($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
	  'PENJAMIN_PEBAYARAN'=>($rs->fields['ifirm_name'] !== null) ? 
	  		"<input type='checkbox' name='penjamin' value='senidiri' disabled='disabled' /> Sendiri 
	  		<input type='checkbox' name='penjamin' value='perusahaan' checked='checked' disabled='disabled'/> Perusahaan Rekanan / Asuransi" 
			:"<input type='checkbox' name='penjamin' value='senidiri' checked='checked' disabled='disabled' /> Sendiri 
	  		<input type='checkbox' name='penjamin' value='perusahaan' disabled='disabled' /> Perusahaan Rekanan / Asuransi" 
			,
	   'ALAMAT_PENJAMIN' => $rs->fields['alamat_penjamin'],
	   'TELPON_PENJAMIN' => $rs->fields['telepon_penjamin'].' / ',
	   'FAX_PENJAMIN' => $rs->fields['fax_penjamin'],
	   'MASA_BERLAKU' => $rs->fields['masa_berlaku_penjamin'],
	   'NO_PEG'=> $rs->fields['nopeg'],
		 'VUSER'				=> $_SESSION['userdata']->real_name,
		 'TGL_KELUAR'		=> $rs->fields['tanggal_keluar'],
		 'KEADAAN_KELUAR'=> $rs->fields['keadaan_keluar'],
    ));	
	
	$this->tpl = $tpl;
	

  }/*}}}*/
  	function sub_surat_kuasa($base)
	{				
		//$base->db->debug = true;
    	$tpl = $base->_get_tpl('surat_kuasa.html');
		$autoprint = $this->get_var('autoprint');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid',-1);
		$dp = new dateparse;
		
		$sql = "select a.pid,a.name_real,a.name_family ,a.addr_str1
				from person a, regpatient b
				where a.pid=b.pid
				and b.regpid='{$regpid}' ";	
		 $rs = $base->dbquery($sql);
	
    	    if ($rs->EOF)
			{
			//$regpidnya=$rs->fields['regpid'];
			  $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
			  return;
			}
			
		/*
		$sql = "select b.ifirm_name, b.addr, a.nama_pegawai, a.hub_pegawai, a.reg_date
					   , CASE WHEN is_inpatient = 'f' THEN 'Rawat Jalan' ELSE  d.room_location END AS room_location, a.is_inpatient, e.start_date, e.exit_date
					   , AGE(cast(cast(f.date_birth as text) as timestamp)) as umurp
				from regpatient a
					 left join insurance_firm b on (a.current_dept_nr=b.ifirm_id AND b.ifirm_id=$ifirm_id)
					 left join hotel_bed c on a.current_bed_nr=c.hbid
					 left join hotel_room d on c.hrid=d.hrid
					 left join patient_bed_usage e on c.hbid=e.hbid
					 left join person f on a.pid=f.pid
				WHERE a.regpid=$regpid";
		$rs = $base->dbQuery($sql);
		
		$fpkid = $base->dbGetOne("SELECT NEXTVAL('firm_piutang_kwitansi_fpkid_seq');");
		$fpkid = $fpkid."/RS/KEU/".date("m")."/".date("Y");
		$nb = $base->dbGetOne("select description from configs_rs where confname='bank_transfer'");
		$nr = $base->dbGetOne("select data from configs_rs where confname='bank_transfer'");
		$vname = $base->dbGetOne("select data from configs_rs where confname='ass_staff_ketua_keuangan'");		
		
		if($rs->fields['is_inpatient'] == 't')
			$tglp = $dp->dbtstamp2string($rs->fields['start_date']) .' s/d '. $dp->dbtstamp2string($rs->fields['exit_date']);
		else
			$tglp = $dp->dbtstamp2string($rs->fields['reg_date']);		
		
		$umur = str_replace('year','thn.',str_replace('mon','bln',str_replace('mons','bln.',str_replace('day','hr.',str_replace('years','thn.',str_replace('17:00','',str_replace('days','hr.',$rs->fields['umurp'])))))));;

    $sql = "SELECT data FROM configs WHERE confname='company_name'";
    $rsname = $base->dbGetOne($sql);
*/		
		$nama = "{$rs->fields['name_real']} {$rs->fields['name_family']}";
        $conf_rsname = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
		$tpl->assign(array(
      'RSNAME' => $rsname,
			'VNOW'		=>	$dp->dbtstamp2string(date('Y-m-d')),
			'RM'   		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNAMA'		=> $nama,
			'VALAMAT'	=>	$rs->fields['addr_str1'],
			'NO'		=>	$fpkid,
			'LMP'		=>	'1 (satu) berkas',
			'HAL'		=>	'Tagihan Perawatan',
			'VFIRM_NAME'=>	$rs->fields['ifirm_name'],
			'ALM'		=>	$rs->fields['addr'],
			//'KOTA'		=>	'',
			'NPEG'		=>	$rs->fields['nama_pegawai'],
			'NP'		=>	$this->Q['patient'],
			'UMR'		=>	$umur,
			'HK'		=>	$rs->fields['hub_pegawai'],
			'TGLP'		=>	$tglp,
			'KLS'		=>	$rs->fields['room_location'],
			'AMOUNT'	=>	$this->Q['bill'],
			'NB'		=>	$nb,
			'NR'		=>	$nr,
			'AN'		=>	$rsname,
			'VNAME'		=>	$vname,
			
			'HEADER'	=>'SURAT KUASA MEMBERIKAN INFORMASI MEDIS',
            'VRS_NAME'  => $conf_rsname,
		));
		$this->tpl = $tpl;
  }/*}}}*/  
   //======================printing for Insurance ------------------
 /* Modified by luthfi.mawardi@gmail.com 2006-08-30*/
  function sub_print_member_card_p($base)/*{{{*/
  {
    #$base->db->debug='true';
    $tpl = $base->_get_tpl('card_p.html');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('pid');
 	$dp = new dateparse;
		$d	= $this->get_var('d',date("d"));				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$y_p = $y+1;
    $sql = "SELECT a.pid,a.name_real,
			a.name_family, a.name_marga,a.firm_member,
			b.ifirm_name AS perusahaan, a.nopeg
			FROM person a, insurance_firm b
			WHERE a.ifirm_id = b.ifirm_id
			AND a.ifirm_id IS NOT NULL AND a.pid =".$pid;
 	
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      $tpl->echoParsedPage();
      exit;
    }
	
	if ($rs->fields['firm_member']!='')
	{
	$sql_p = "SELECT b.ifirm_name AS aperusahaan
			  FROM person a, insurance_firm b 
			  WHERE  a.firm_member = b.ifirm_id AND b.ifirm_id =".$rs->fields['firm_member']."AND a.pid =".$pid;
	$rs_p = $base->dbquery($sql_p);
	}
	
	
    srand(time());
    $rnd = rand(0,1000);
	$child_p = strtoupper($rs_p->fields['aperusahaan']);
	$mom_p = strtoupper($rs->fields['perusahaan']);
    $tpl->assign(array(
      'NAMA'   =>ucwords(strtolower($rs->fields['name_real'])). ' ' .ucwords(strtolower($rs->fields['name_marga'])),
      'PID'  => $pid,
      'SID' => MYSID,
      'RND' => $rnd,
      'NORM' => $this->get_medical_record_id($pid),
	  'DATE' => $d."-".$m."-".$y_p,
	  'PRSHN' => ($child_p=='')?$mom_p:$child_p,
	  'NOPEG' => $rs->fields['nopeg']
      ));
    $tpl->echoParsedPage();
	if($autoprint=='t')
	{
		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
		$this->sub_autoprint_id_card($base,$htm);
	}
    exit;
  }/*}}}*/
  
  function sub_autoprint_id_card($base,$htm) /*{{{*/
  {
		//$fname = $base->kcfg['tmp_dir'] . "/tm_" . time() . "_" . rand(1,10).".txt";
		$fname = @tempnam($base->kcfg['tmp_dir'],"tm");
		$fp = @fopen($fname,"w");
		if (!$fp) return;
		@fwrite($fp,$txt,strlen($txt));
		@fclose($fp);
		$cmd = sprintf($base->kcfg['print_tracer_cmd'],$fname);
		$a = array();
		$ret = 0;
		@exec($cmd,$a,$ret);
		@unlink($fname);
  } /*}}}*/

	function patient_list_ops_select_o_mata($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('catper_select_o_mata.html');
		$tpl->assign(array(
			'TEST'	=> ""
		));
		$this->tpl = $tpl;
	} /*}}}*/

    // {{{ patient_list_ops_select_0_mata()

    /**
     * dadan 07-mar-2005
     *
     * @param object $base An instance of Base object.
	 * TODO : put submitted fields into parent diagnosa o.
	 * change the configs to adjust
     */
	
	function patient_list_ops_select_o_mata_act($base)/*{{{*/
	{
		$od = $this->get_var('od');
		$os = $this->get_var('os');
		
		//configs
		# space = 1;
		$max_char = 80; //textarea = max_left + space + max_mid + space + max_right
		$max_left = 33; 
		$max_mid  = 8;
		$max_right = 33;
		
		$isi = "OD                                OS\\n";
		$static = array("AV","Koreksi","TIO","Ked.","Perg.","P","CB","C","COA","I/P","L","V","F");
		foreach($static as $k => $v)
		{
			$od[$k] = preg_replace("/\n|\r\n|\r/"," ",$od[$k]);
			$os[$k] = preg_replace("/\n|\r\n|\r/"," ",$os[$k]);

			$len1 = strlen($od[$k]); $len2 = strlen($static[$k]); $len3 = strlen($os[$k]);
			if($len1==0) $len1=1;
			unset($tmp_left);	unset($tmp_mid);	unset($tmp_right);
			
			//kiri
			for($i=0; $i<($len1/$max_left); $i++)
			{
				$tmp_left[$i] = substr($od[$k],$i*$max_left,$max_left);
				if($tmp_left[$i] < $max_left)
				{
					for($j=strlen($tmp_left[$i]); $j<$max_left; $j++)
					{
						$tmp_left[$i] .= " ";
					}
				}
			}
			$lines[0] = $i;
			
			//tengah
			$tmp_mid[$k] = $static[$k];
			for($i=0; $i<($max_mid-strlen($static[$k])); $i++)
			{
				$tmp_mid[$k] .= " ";
			}
			
			//kanan
			for($i=0; $i<($len3/$max_right); $i++)
			{
				$tmp_right[$i] = substr($os[$k],$i*$max_right,$max_right);
				if($tmp_right[$i] < $max_right)
				{
					for($j=strlen($tmp_right[$i]); $j<$max_right; $j++)
					{
						$tmp_right[$i] .= " ";
					}
				}				
			}
//			print_r($tmp_right);die();
			$lines[1] = $i;
			$longest = ($lines[0]>=$lines[1])?$lines[0]:$lines[1];
			for($i=0; $i<$longest; $i++)
			{
				if($tmp_left[$i]=="")
				{
					for($j=0; $j<$max_left; $j++)
					{
						$tmp_left[$i] .= " ";
					}
				}
				$tmp_mid[$i] = ($tmp_mid[$k]=="")?"        ":$tmp_mid[$k];
				$isi .= $tmp_left[$i]." ".$tmp_mid[$i]." ".$tmp_right[$i]."\\n";
				$tmp_mid[$k] = "";
			}
		}
		$tpl = $base->_get_tpl('catper_select_o_mata.html');
		$tpl->assign(array(
			'TEST'	=> "window.opener.put_o_mata('".$isi."');window.close();",
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function patient_list_ops_delete_diagnosa_perawat(&$base)/*{{{*/
	{
		$odid = @intval($this->get_var('odid'));
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		
		$sql = "delete from ops_diagnosa where odid=".$odid;
		$base->dbQuery($sql);
		
		die('<script language="javascript">window.location.replace(\'?mod=patient_ops&cmd=select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');		
    }/*}}}*/

	function sub_patient_list_ops_delete_diagnosa_perawat(&$base)/*{{{*/
	{
		$odid = @intval($this->get_var('odid'));
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$tipe_rawat = $this->get_var('tipe_rawat');//by icep
        //die($tipe_rawat);
		$sql = "delete from ops_diagnosa where odid=".$odid;
		$base->dbQuery($sql);
		
		/*die('<script language="javascript">window.location.replace(\'?mod=patient_ops_select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');		*/
	    //by icep 02-05-12
        if($tipe_rawat == 'op') $mod = 'patient_outpatient_ops_select_diagnosa_perawat';
		else $mod = 'patient_ops_select_diagnosa_perawat';
        die('<script language="javascript">alert(\''.$base->getLang('Data Berhasil Di-hapus').'\');window.location.replace(\'?mod='.$mod.'&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');
        //end icep
    }/*}}}*/
	
	function sub_patient_list_ops_add_diagnosa_perawat(&$base)/*{{{*/
	{
		//$base->db->debug = true;
        //die('cekicep');
		$rec = $this->P;		
		$tipe_rawat = $this->get_var('tipe_rawat');
		
		$pid = @intval($this->get_var('pid'));
		$regpid = @intval($this->get_var('regpid'));
		$tanggal = $this->get_var('tanggal');
		$tanggal = explode('-', $tanggal);
		$tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];
		$jam = $this->get_var('jam').':00';
		$datenow = $tanggal.' '.$jam;		
		#$datenow = date('Y-m-d H:i:s', time());
		$rec['odid'] = $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
		$rec['regpid'] = $regpid;
		$rec['diag_date'] = $rec['referrer_diag_date'] = $datenow;
		$rec['diagnosa'] = $this->P['catatan'];
		$rec['modify_id'] = $rec['create_id'] = $_SESSION['userdata']->pid;
        $rec['status_resep'] = 'f';
		$rec['doctor_id'] = $this->get_var('pid_nurse', $_SESSION['userdata']->pid);
		$rec['is_perawat'] = 't';
		
		//tambahan untuk ID Shift (Antio)
		$rec['shift'] = $this->P['kd_shift'];;
		
		$sql = "select * from ops_diagnosa where 1=2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec);
		$base->dbQuery($sqli);
		//die();		
		/*die('<script language="javascript">alert(\''.$base->getLang('Cat. Perawatan Berhasil Di-input').'\');window.location.replace(\'?mod=patient_ops_select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');				*/
		if($tipe_rawat == 'op') $mod = 'patient_outpatient_ops_select_diagnosa_perawat';
		else $mod = 'patient_ops_select_diagnosa_perawat';
		die('<script language="javascript">alert(\''.$base->getLang('Cat. Perawatan Berhasil Di-input').'\');window.location.replace(\'?mod='.$mod.'&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');
	}/*}}}*/
	
	function sub_patient_list_ops_select_diagnosa_perawat(&$base)/*{{{*/
	{		
				$mod = $this->get_var('mod');
				$regpid = @intval($this->get_var('regpid'));
        $pid = @intval($this->get_var('pid'));
		$popup = $this->get_var('popup');
        $d = new dateparse;
        $tpl = &$base->_get_tpl('laporan_perawat.html');
        $tpl->defineDynamicBlock('row');
		
		// Disabling page form
        $regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
        if ($regpid < $regpid_user) {
            $tpl->assign('DISABLE','onload="return disable_formSOAP(document.frm);"');
        } else {
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }
		
		//TODO: sementara
        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
		
		$sqnurse = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
		$rnurse = $base->dbQuery($sqnurse);
		$nurse = $rnurse->getMenu2('pid_nurse', $_SESSION['userdata']->pid, true, false,0, ' class="textbox"');		
		
		//tambahan untuk Shift (antio)
		$sqls = "select '".$base->getLang('Pagi')."' as shift, '1' as kd_shift UNION 
	   	    	select '".$base->getLang('Sore')."' as shift, '2' as kd_shift UNION					
				select '".$base->getLang('Malam')."' as shift, '3' as kd_shift  
		    	ORDER BY kd_shift";
    	$rp = $base->dbQuery($sqls);
    	$shiftid = $rp->getMenu2('kd_shift',$this->get_var('shift'),true,false,0,'class="textbox"');
		//---------------------
		
		if($mod == 'patient_outpatient_ops_select_diagnosa_perawat') $tipe_rawat = 'op';
		else $tipe_rawat = 'ip';
		if($popup=='t'){
			$pop_up ='';
		}else{
			$pop_up='none';
		}
		
		$tpl->assign(array(
			'DATENOW'       => date('d-m-Y',time()),
			'REGPID'        => $regpid,
			'PID'           => $pid,
			'nurse'			=> $nurse,
			//tambahan Shift
			'shift' 		=> $shiftid,
			'TIMENOW'		=> date('H:i',time()),
			'VTIPERAWAT'	=>	$tipe_rawat,
			
			'Catatan_Perawatan'         => $base->getLang('Catatan Perawatan'),
			'No._Registrasi'			=> $base->getLang('No.Registrasi'),
			'Nama_Pasien'				=> $base->getLang('Nama Pasien'),
			'No._RM'					=> $base->getLang('No. RM'),
			'Poly/Unit_Layanan'			=> $base->getLang('Poly/Unit Layanan'),
			'Data_Dasar_Medis'			=> $base->getLang('Data Dasar Medis'),
			'Tanggal'					=> $base->getLang('Tanggal'),
			'Catatan'					=> $base->getLang('Catatan'),
			'Simpan'					=> $base->getLang('Simpan'),
			'TUTUP'						=> $base->getLang('Tutup'),
			'POPUP'						=> $pop_up,
			'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
			
        ));
		
		// ------------------------------- List Nursing Notes -------------------------------------- //
        $sql = "SELECT a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam, " .
                "to_char(a.diag_date,'YYYY-MM-dd') as tanggal, to_char(a.create_time,'dd-MM-YYYY HH24:MI') as tanggalcreate,(SELECT d.name_real FROM person d WHERE d.pid=a.doctor_id) as perawat, ".
                'a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id, '.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.create_id) AS entry_by , a.shift as shift '.
                'FROM ops_diagnosa a,regpatient b '.
				"WHERE a.regpid=b.regpid AND b.regpid='{$regpid}' 
						AND a.is_perawat='t'
							order by 	a.diag_date	";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) $tpl->assign('row','');
		while(!$rs->EOF)
		{
			$shiftall = array('',$base->getLang('Pagi'),$base->getLang('Sore'),$base->getLang('Malam'));
			
			//$hapus = '<input type="button" class="buttons" name="Button" value="'.$base->getLang('Hapus').'" onClick="if(confirm(\''.$base->getLang('Hapus Data Cat. Perawat').'\')) { window.location.replace(\'?mod=patient_ops&cmd=delete_diagnosa_perawat&pid='.$pid.'&regpid='.$regpid.'&odid='.$rs->fields['odid'].'\'); return true;} else { return false;}">';
			$hapus = '<input type="button" class="buttons" name="Button" value="'.$base->getLang('Hapus').'" onClick="if(confirm(\''.$base->getLang('Hapus Data Cat. Perawat').'\')) { window.location.replace(\'?mod=patient_ops&cmd=delete_diagnosa_perawat&pid='.$pid.'&regpid='.$regpid.'&odid='.$rs->fields['odid'].'&tipe_rawat='.$tipe_rawat.'\'); return true;} else { return false;}">';
            
			$tpl->assignDynamic('row',array(
				'DATE'		=>	$d->dbtstamp2string($rs->fields['tanggal']),
				'TIME'		=>	$rs->fields['jam'],
				'VENTRY'	=>	$rs->fields['entry_by'],
				'C'			=>	$rs->fields['diagnosa'],
                
                
				'VBGCOLOR'	=>	'bgcolor="#eaf6ec"',
				'HPS'		=>	$hapus,
				'vnurse'	=>	$rs->fields['perawat'],
				//tambahan kolom create date (antio)
				'vctime'	=>  $rs->fields['tanggalcreate'],
				//tambahan kolom shifts (antio)
				'vshift' 	=>  $shiftall[$rs->fields['shift']],
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
   
    /**
     * List of doctor notes for current patient.
     *
     * @param object $base An intance of Base object.
     *
     * @access public
     * @see _getAllDiagnosa()
     * @uses _getAllDiagnosa()
     * @since 2004/09/14 15:17:29
     */
	 
	
	// LISTING DISINI 
	
	function sub_soap_bar_outpatient_orig(&$base)/*{{{*/
	{		
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl=&$base->_get_tpl('laporan_dokter_11.html');				
        	$pid = @intval($this->get_var('pid'));
        	$regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
		$regpid = @intval($this->get_var('regpid'));
		if($regpid==0 || !$regpid)
		{
			//$regpid = $regpid_user;
			die("PILIH KUNJUNGAN TERLEBIH DAHULU");
		}
		else
		{
			$regpid=$regpid;
		}
		
		$tpl->assign(array(
			'Nilai Normal'=>$base->getLang('Nilai Normal'),
			'Formalium'=>$base->getLang('Formularium')
			));
	
		$sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date 
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		
		if($rs->fields['genid']=='')
			$genid=-1;
		else
			$genid=$rs->fields['genid'];
		
		$tpl->assign(array(
			'VNOREG2'=>$pid,
			'NOREG2'=>$regpid,
			));
			
			
		if($rs->fields['alergi']=='t')
			$tpl->assign(array('CHK1'=>'CHECKED','chk2'=>''));
		else
			$tpl->assign(array('chk2'=>'CHECKED','CHK1'=>''));
			
		
		$rr=$rs->fields['rr'];
		$alergi=$rs->fields['alergi'];
		$obt_alergi=$rs->fields['obt_alergi'];
		$temperature=$rs->fields['temperatur'];
		
		$bmi=$rs->fields['bmi'];
		$bp=$rs->fields['bp'];
		$pr=$rs->fields['pr'];
		
		$textarea_2=(isset($this->P['submit']))?'':$this->get_var('textarea_2');
		$height_2=$rs->fields['height'];
		$weight=$rs->fields['weight'];
		$first_date_haid = $rs->fields['first_date'];
		$last_date_haid = $rs->fields['last_date'];
		
		$d = new dateparse;
       
        $tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row8');
 	
	
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'height_2'=>$height_2,
			'head_circumference'=>$rs->fields['head_circumference'],
			'weight'=>$weight,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'rr'=>$rr,
			'VGENID'=>$genid,
			'temperature'=>$temperature,		
			'obt_alergi'=>$obt_alergi,
			'vfirst_date_haid'=>$first_date_haid,
			'vlast_date_haid'=>$last_date_haid,
		));
		
        if ($this->get_var('regpid') < $regpid_user) 
            $tpl->assign('DISABLE','onload="return disable_formSOAP(document.frm);"');
        else 
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);

        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        $sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
        $rs = $base->dbquery($sql);
		
        $tpl->assign(array(
            'TITLE'         => $base->getLang('CATATAN PERKEMBANGAN'),
            'NO_REG'        => $base->getLang('No.Registrasi'),
            'NO_RM'         => $base->getLang('No. Rekam Medis'),
            'INFO'          => $base->getLang('Info Ruang Inap'),
            'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
            'TANGGAL'       => $base->getLang('Tanggal'),
            'Tanggal'		=> $base->getLang('Tanggal'),
            'WAKTU'         => $base->getLang('Waktu'),
            'Kunjungan Ke'	=> $base->getLang('Kunjungan Ke'),
            'CATATAN'       => $base->getLang('Catatan'),
            'NAMA_OBAT'     => $base->getLang('Nama Obat'),
            'DOKTER'        => $base->getLang('Dokter'),
            'TUTUP'         => $base->getLang('Tutup'),
            'SAVE'          => $base->getLang('Simpan'),
            'POLIKLINIK'    => $base->getLang('Poly/Unit Layanan'),
            'NAME_DOKTER'   => $rs->fields('nama_dokter'),
            'DOC_ID'        => $rs->fields('doctor_id'),
		'Consultation'	=>$base->getlang('Consultation'),
		'Data_Subjektif'=> $base->getLang('Data Subjektif'),
            	'Apa_yang_pasien_katakan_dengan_masalahnya'         => $base->getLang('Apa yang pasien katakan dengan masalahnya'),
            	'Data_Objektif'          			=> $base->getLang('Data Objektif'),
		'Apa_yang_diamati_tentang_masalah_pasien'       	=> $base->getLang('Apa yang diamati tentang masalah pasien'),
            	'Pengkajian_/_Analisa'     			=> $base->getLang('Pengkajian / Analisa'),
            	'Keadaan_masalah'        			=> $base->getLang('Keadaan masalah'),
            	'Rencana'         					=> $base->getLang('Rencana'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Diagnosa Pengantar Konsul'=>$base->getlang('Diagnosa Pengantar Konsul'),
		'Tindakan'=>$base->getlang('Tindakan'),
		'No DTD'=>$base->getlang('No DTD'),
		'Tarif'=>$base->getlang('Tarif'),
		'Dokter_/_Perawat'=>$base->getlang('Dokter / Perawat'),
		'Kunjungan Ke -'	=>$base->getLang('Kunjungan Ke -'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'No. Daftar Terperinci'=>$base->getlang('No. Daftar Terperinci'),
		'Konsultasi'=>$base->getlang('Konsultasi'),
		'Laboratorium Order'=>$base->getlang('Laboratorium')." Order",
		'Radiologi_Order'=>$base->getlang('Radiologi')." Order",
		'Order_Fisioterapi'=>$base->getlang('Fisioterapi')." Order",
		'ICD - ID'=>$base->getlang('DRG ICD 10'),
            	'Tujuan_dan_intervensi'          	=> $base->getLang('Tujuan dan intervensi'),
		'PENULISAN_RESEP_OBAT'          	=> $base->getLang('PENULISAN RESEP OBAT'),
		'Tampilkan_Edit_Gambar'          	=> $base->getLang('Tampilkan Edit Gambar'),
		'ICD_ENTRY'=>$base->getlang('ICD Entry'),
		'Patient\'s Visit List'=>$base->getlang('Patient\'s Visit List'),
		'regp_id'=>$regpid,
		'p_id'=>$pid,
		'Haid Pertama'=>$base->getLang('Haid Pertama'),
		'Haid Terakhir'=>$base->getLang('Haid Terakhir'),
		 
        ));


		 $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did=".intval($rs->fields['current_dept_nr']);
        $rsj = $base->dbquery($sqlj);

        $tpl->Assign(array(
            'SID'    => MYSID,
			'Kosultasi'	=> $base->getlang('Konsultasi'),
			'Kunjungan Ke'	=> $base->getlang('Kunjungan Ke -'),
            'DIMGID' => $rsj->fields['dimgid'],
            'SIMG'   => $rsj->getMenu2('dimgid',$rsj->fields['dimgid'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
        ));


        $sqldept = 'SELECT '.
                        'a.name_real, a.name_marga, a.name_family, a.sex, '.
                        'a.addr_str, a.kabupaten,a.date_birth,b.*, '.
                        "date_part('day',b.reg_date) as day, ".
                        "date_part('month',b.reg_date) as month, " .
                        "date_part('year',b.reg_date) as year, " .
                        '(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas, '.
                        '(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter, '.
                        'c.name_formal, a.sex '.
                   'FROM person a,regpatient b, department c '.
                   'WHERE ' .
                        "b.regpid='{$regpid}' AND " .
                        'a.pid=b.pid AND ' .
                        'b.current_dept_nr = c.did ';

        $rsdept = $base->dbquery($sqldept);

        //pemilahan antara rawat jalan Poliklinik dengan IGD
        $vdid=$rsdept->fields['current_dept_nr'];
        $is_ugd=$base->dbgetOne("SELECT dept_code FROM department WHERE did=$vdid");
        if ($is_ugd == "ugd") {
            $unit="I.G.D";
        } else {
            $unit="".$base->getLang('POLIKLINIK')."";
        }
		$style = 'cols="80"';
    $row = '5';
		//case for poliklinik mata, current_dept_nr = 9
		if($rs->fields['current_dept_nr']==9)
		{
			$tombol_mata = '<input type="button" class="buttons" value="'.$base->getLang('Diagnosa').' O" onclick="NewWindow(\'?mod=patient_ops&cmd=select_o_mata&'.MYSID.'\',\'select_o_mata\',600,600,\'yes\');">';
			$tombol_mata .= '<input type="hidden" name="current_dept_nr" value="'.$rs->fields['current_dept_nr'].'">';
			$style = 'style ="font-family : courier;font-size: 12;" cols="80"';
      $row = '6';
		}

        $tpl->assign(array(
            'DATENOW'       => date('d-m-Y',time()),
	    'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
            'REGPID'        => $rs->fields['regpid'],
            'PID'           => $rs->fields['pid'],
            'UNIT'          => $unit,
            'VPOLIKLINIK'   => $rsdept->fields['name_formal'],
			'BUTTON_MATA'	=> $tombol_mata,
			'VSTYLE'		=> $style,		
            'VROW'      	=> $row,
			
			'vnone_haid'	=> ($rsdept->fields['sex'] != 'm')?'':'none',
        ));

   
        $warn_img = '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">';
       	 
		$tmp_did = @intval($vdid);
		$data = $this->_getAllDiagnosa_by_RM($base, $pid, $tmp_did, $regpid,$all);
        $count_konsul = 0;
        $count_diag = 0;
		$show_next_break = 'f';
		$visit_for = -1;
        foreach ($data as $k=>$val) 
		{
			$show_next_break = 't';
            $data = $val['data'];
            if ($val['table'] == 'ops_diagnosa') 
			{				
                $count_diag++;
                $resep = $data['resep'] !='' ? '<u><b>'.$base->getLang('RESEP').' : </b></u><pre>'.$data['resep'].'</pre>' : '';
                $img = '<br><a '.
                            'href="?mod=applet_image_show&cmd=show_ops_image&'.
                            "odid={$data['odid']}&" . MYSID .'" '.
                            'onClick="NewWindow(this.href,\'image\',700,600,\'yes\');'.
                            'return false;">[view image]'.
                        '</a>';
              
                $img = $data['img'] != '' ? $img : '';
				if($_SESSION['userdata']->is_admin=='t')
				{	
					$hapus = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
				}
				else
				{
					$hapus = '';
				}
				
				// ddn @ 04 apr 05
				if($val['data']['regpid'] == $regpid) 
					$bgcolor = 'bgcolor="#C2C7C7"';
				else 
					$bgcolor = 'bgcolor="#E0E0E0"';
				
				$tinggi_badan=(empty($data['height']))?'-':$data['height'];
				$berat_badan=(empty($data['weight']))?'-':$data['weight'];
				$bmi_8=(empty($data['bmi']))?'-':$data['bmi'];
				$bp_8=(empty($data['bp']))?'-':$data['bp'];
				$pr_8=(empty($data['pr']))?'-':$data['pr'];
				$rr2=(empty($data['rr']))?'-':$data['rr'];
				$temperature2=(empty($data['temperature']))?'-':$data['temperature'];
				$alergi2=(empty($data['alergi']))?'-':$data['alergi'];
				if($alergi2=="t")
					$alergi2="Yes"	;
				else
					$alergi2="No"	;
				$obt_alergi2=(empty($data['obt_alergi']))?'-':$data['obt_alergi'];
				$data_tgl = explode('-', $data['tanggal']);
				
				$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
				if($visit!=$visit_old) {
					$visit_for++;
				}
				$visit_old = $visit;		
				//pau: bila ada data migrasi, tampilkan
				if($data['first_date']!='') {
					$data['first_date'] = explode('-', $data['first_date']);
					$data['first_date'] = $d->dbtstamp2string($data['first_date'][2].'-'.$data['first_date'][1].'-'.$data['first_date'][0]);
				} else {
					$data['first_date'] = $data['first_date'];
				}
				
        $addnote = '';
        $addnote .= ($data['height'] != '') ? "Height: {$data['height']} ; " : '';
        $addnote .= ($data['weight'] != '') ? "Weight: {$data['weight']} ; " : '';
        $addnote .= ($data['bmi'] != '') ? "BMI: {$data['bmi']} ; " : '';
		$addnote .= ($data['bp'] != '') ? "B/P: {$data['bp']} ; " : '';
        $addnote .= ($data['pr'] != '') ? "PR: {$data['bmi']} ; " : '';
        $addnote .= ($data['rr'] != '') ? "RR: {$data['rr']} ; " : '';
		$addnote .= ($data['head_circumference'] != '') ? "Head Circumference: {$data['head_circumference']} ; " : '';		
		$addnote .= ($data['first_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Pertama').": {$data['first_date']} ; " : '';
		$addnote .= ($data['last_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Terakhir').": {$data['last_date']} ; " : '';
		$addnote .= ($data['umur'] != '') ? $base->getLang('umur').": {$data['umur']} ; " : '';
        if ($addnote != '') $addnote .= "<br>\r\n";

                $tpl->assignDynamic('row', array(
					'VBGCOLOR' => $bgcolor,
                    'DATE'     => $d->dbtstamp2string($data['tanggal']),
                    'TIME'     => $data['jam'],
                    'NOTE'     => $addnote.nl2br(str_replace(" "," ",$data['diagnosa'])),
                    'RESEP'    => $resep,
					'H'		   => '&nbsp;<strong>Height : </strong>' . $height_2,
					'W'		   => '&nbsp;<strong>Weight : </strong>' . $weight,
					'BMI'	   => '&nbsp;<strong>BMI    : </strong>' . $bmi,
					'BP'	   => '&nbsp;<strong>BP	    : </strong>' . $bp,
					'PR'	   => '&nbsp;<strong>PR		: </strong>' . $pr,
					'RR'	   => '&nbsp;<strong>RR		: </strong>' . $rr,
					'TEMP'	   => '&nbsp;<strong>Tmp		: </strong>' . $temperature,					
					'ALRG'	   => '&nbsp;<strong>Alergi		: </strong>' . $alergi,					
					'OBTALRG'	   => '&nbsp;<strong>Obat Alergi	: </strong>' . $obt_alergi,
                    'NAME_DOK' => $data['perawat'],
                    'OBAT'     => $data['obat'],
                    'CHECKED'  => ($data['is_cat']=='t') ? $warn_img:'',
                    'IMG'      => $img,
                    'ENTRY'    => $base->getLang('Entry To System:'),
					'VENTRY'   => $this->_get_doctor_name($base,$data['create_id']),
					'HAPUS'		=> $hapus,
                ));

                $tpl->parseConcatDynamic('row');
            } 
            
        }
		
		
		
		// YUNIAR
		
		if(($visit_for==0) || ($visit_for==-1)) $visit_for = '-';
		$tpl->assign('NILAI', $visit_for);
		
		
        if ($count_diag == 0) {
            $tpl->assign('row', '');
        }
	
		// CHECKING DIAGNOSA UNTUK MUNCULIN BUTTON NEXT DAN BREAK ***********************************************************
		$is_break = @intval($this->get_var('is_break'));
		$vis_break = @intval($this->get_var('vis_break'));
		$is_done = @intval($this->get_var('is_done'));
		$bbreak = @intval($this->get_var('bbreak'));
		$dsid = @intval($this->get_var('dsid'));
		$doctor_id = @intval($this->get_var('doctor_id'));
						
					
		if($is_done==0)
			$is_done="t";
		
		if(empty($is_break))
			$is_break2="f";
			
		if($vis_break=='')
			$vis_break2=="t";
			
		if($bbreak=='')
			$bbreak2=="Break";
		
		
		
		$sqr="SELECT A.doctor_id FROM regpatient A WHERE A.regpid='$regpid'";
		$doc_id2=$base->dbGetOne($sqr);
		
		$tpl->assign('DOC_ID',$doc_id2);
	
		if($doc_id2!='')
		{
			$week=date('w');
			$sqt="SELECT A.dsid FROM doctor_schedule A WHERE A.pid='$doc_id2' AND A.weekday='$week'";
			$dsid2=$base->dbGetOne($sqt);
			
			$tpl->assign(array(
					'BBREAK'		=>	$this->get_var('bbreak'),
					'IS_BREAK'		=>	$this->get_var('is_break'),
					'VIS_BREAK'		=>	$this->get_var('vis_break'),
					'IS_DONE'		=>	$this->get_var('show_next_break'),
					'DSID'			=>	$this->get_var('dsid'),
					'DOCTOR_ID'		=>	$this->get_var('doctor_id'),
					'bbreak'		=>	$this->get_var('bbreak'),
					'is_break'		=>	$this->get_var('is_break'),
					'vis_break'		=>	$this->get_var('vis_break'),
					'is_done'		=>	$this->get_var('show_next_break'),
					'dsid'			=>	$this->get_var('dsid'),
					'doctor_id'		=>	$this->get_var('doctor_id')
				));
		
			if($show_next_break=='t'){
				$btn1 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doctor_id."&tutup=1&dsid=".$dsid."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
				$btn2="<input type=\"button\" name=\"Button\" value=\"".$this->get_var('bbreak')."\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$this->get_var('bbreak')."&is_break=".$this->get_var('vis_break')."&dsid=".$dsid."&doctor_id=".$doctor_id."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";
				
			}
			else{
				$btn1="";
				$btn2="";
			}
	
			if($this->get_var('is_break')=='t')
			{		
				$tpl->assignDynamic('row8', array('NEXT'=>'',
					'BREAK'=>$btn2
					));
			}
			else
			{		
			
				$squel="SELECT A.odid FROM ops_diagnosa A WHERE A.regpid='$regpid' AND A.doctor_id='$doc_id2'";
				$rqu=$base->dbquery($squel);
				
				if($rqu->EOF)
				{
					$tpl->assignDynamic('row8',array(
						'NEXT'=>'',
						'BREAK'=>'',
						));
						
						
					$tpl->assign(array(
						'doctor_id' => $doc_id2,
						'vis_break' => $vis_break2,
						'bbreak'	=> $bbreak2,
						'is_break'	=> $is_break2,
						'dsid'		=> $dsid2,
						));	
				}
				else
				{
					$btn1_2 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doc_id2."&tutup=1&dsid=".$dsid2."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
				
					$btn2_2="<input type=\"button\" name=\"Button\" value=\"Break\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$bbreak2."&is_break=".$vis_break2."&dsid=".$dsid2."&doctor_id=".$doc_id2."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";		
						
					$tpl->assignDynamic('row8', array('NEXT'=>$btn1_2,
							'BREAK'=>$btn2_2
							));	
							
					$tpl->assign(array(
						'doctor_id' => $doc_id2,
						'vis_break' => $vis_break2,
						));				
			
				}
			}		
	
			// next dan break		
			if($show_next_break=='t') 
			{
				$sqp = "select a.doc_id as doctor_id,a.dsid,is_done from regpatient_sequence a where a.regpid = " . $regpid;
				$rp = $base->dbQuery($sqp);
				$sqdwb = "select a.dwbid, a.is_break from doctor_work_begin a 
						where a.doc_id = ".@intval($rp->fields['doctor_id'])." and a.dsid = ".@intval($rp->fields['dsid'])." 
							and date(a.date_work) = '".date('Y-m-d')."'
						";
				$dw = $base->dbQuery($sqdwb);				
				if(!$dw->EOF) 
				{								
					if($dw->fields['is_break']=='t') {
						$is_break = 'f';
						$none_next = 'none';
						$none_break = '';
						$status_break = 'UNBREAK';
						if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
					} else {
						$is_break = 't';
						$none_next = '';
						$none_break = '';
						$status_break = 'BREAK';
						#echo 'echo : '.$rp->fields['is_done'];
						if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
						else $none_next = $none_break = '';
					}
				} 
				else 
				{					
					$none_next = $none_break = 'none';
				}				
			} 
			else 
			{				
				$none_next = $none_break = 'none';
			}
		} else {
			$none_next = 'none';
		}// end if untuk yang tampil di plasma dengan ciri ada dokternya
		
		$tpl->assign(array(
				'regpid'		=>	$regpid,
				'doc_id'		=>	@intval($rp->fields['doctor_id']),
				'dsid'			=>	@intval($rp->fields['dsid']),
				'is_break'		=>	$is_break,
				'none_next'		=>	$none_next,
				'none_break'	=>	$none_break,
				'Break'			=>	$status_break,
			));
		// next dan break
		
        $this->tpl = &$tpl;
	
	}/*}}}*/
 
  //Function Name   : sub_soap_bar_outpatient(&$base)
  //Date Modified   : Tue Jan 12 16:51:19 WIT 2010 
  //Editor          : rio@labs
  //Description     : Fungsi untuk menampilkan halaman SOAP di progress note rawat jalan,
  //                  
	function sub_soap_bar_outpatient(&$base)/*{{{*/
	{		
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl=&$base->_get_tpl('laporan_dokter_11.html');				
        	$pid = @intval($this->get_var('pid'));
			$popup = $this->get_var('popup');
        	$regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
		$regpid = @intval($this->get_var('regpid'));
		$soap_sess = $_SESSION['soap_sess'][$regpid];
    
        
		if($this->get_var('save_soap')=='yes')
		{
				$diagnosa_s  = "";
				$diagnosa_o  = "";
				$diagnosa_a  = "";
				$diagnosa_p  = "";
				unset($_SESSION['soap_sess'][$regpid]);
		}
		else
		{
				$diagnosa_s  = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
				$diagnosa_o  = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
				$diagnosa_a  = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
				$diagnosa_p  = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
		}
		
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || !$regpid)
		{
			die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
		}
		else
		{
			$regpid=$regpid;
		}
    //Disable form untuk order resep	  
    if($this->is_orderable($base,$regpid)==false)
    {
      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,6).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' display:none');
      $tpl->assign('VDISPLAY2','');
    }
    else
    {
      $tpl->assign('VMSG','');
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' display:none');
    }
	
		$tpl->assign(array(
			'Nilai Normal'=>$base->getLang('Nilai Normal'),
			'Formalium'=>$base->getLang('Formularium')
			));
	
		$sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date 
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		//echo "<pre>$sql</pre>";
		if($rs->fields['genid']=='')
			$genid=-1;
		else
			$genid=$rs->fields['genid'];
		/*
        $did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid);
      
        $rs_diagnosa = $base->dbQuery("SELECT c.diagnosa_name, c.icddid AS diagnosa 
                                       FROM icd10_dept a, icd_diagnosa c
                                       WHERE a.did={$did} AND a.icddid=c.icddid");
         */
		$tpl->assign(array(
			'VNOREG2'=>$pid,
			'NOREG2'=>$regpid,
            //'CB_DIAGNOSA' => $rs_diagnosa->getMenu2('diagnosa',$diagnosa,true,false,0,'id="diagnosa"')
			));
			
		if($rs->fields['alergi']=='t')
			$tpl->assign(array('chk1'=>'CHECKED','chk2'=>''));
		else
			$tpl->assign(array('chk2'=>'CHECKED','chk1'=>''));
			
		
		$rr=$rs->fields['rr'];
		$alergi=$rs->fields['alergi'];
		$obt_alergi=$rs->fields['obt_alergi'];
		$temperature=$rs->fields['temperatur'];
		
		$bmi=$rs->fields['bmi'];
		$bp=$rs->fields['bp'];
		$pr=$rs->fields['pr'];
		
		//$textarea_2=(isset($this->P['submit']))?'':$this->get_var('textarea_2');
		$textarea_2=(isset($this->P['submit']))?'':$this->get_var('textarea_2', $soap_sess['textarea_2']);
		$height_2=$rs->fields['height'];
		$weight=$rs->fields['weight'];
		$first_date_haid = $rs->fields['first_date'];
		$last_date_haid = $rs->fields['last_date'];
		$ket_alergi = $rs->fields['ket_alergi'];
		
		$d = new dateparse;
       
        $tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row8');
		if ($popup=='t'){
			$poppup ='';
		}else {
			$poppup = 'none';
		}
 	
	
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'height_2'=>$height_2,
			'head_circumference'=>$rs->fields['head_circumference'],
			'weight'=>$weight,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'rr'=>$rr,
			'VGENID'=>$genid,
			'temperature'=>$temperature,		
			'obt_alergi'=>$obt_alergi,
			'vfirst_date_haid'=>$first_date_haid,
			'vlast_date_haid'=>$last_date_haid,
			'valergi'=>($alergi=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'vvalergi'=>($alergi=='t')?$base->getLang('t'):$base->getLang('f'),
			'vket_alergi' => $ket_alergi,
		));
		//open by icep 070912
        $sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
        $rs = $base->dbquery($sql);
	if($this->get_var('all'))
	{
		$vlink = $base->getLang('Lihat hanya registrasi ini');
		$all = 1;
		$dept_id = '';
	}
	else
	{
		$vlink = $base->getLang('Lihat semua arsip hasil');
		$all = '';
		$dept_id = $did;
	}

        $tpl->assign(array(
            'Tanggal'		=> $base->getLang('Tanggal'),
            'Kunjungan Ke'	=> $base->getLang('Kunjungan Ke'),
            'CATATAN'       => $base->getLang('Catatan'),
            'NAMA_OBAT'     => $base->getLang('Nama Obat'),
            'DOKTER'        => $base->getLang('Dokter'),
            'TUTUP'         => $base->getLang('Tutup'),
            'SAVE'          => $base->getLang('Simpan'),
            'DOC_ID'        => $rs->fields('doctor_id'),
			'ket_alergi'	=> $base->getLang('Keterangan Alergi'),
			'POPUP'         => $poppup,
			'POP_UP'         => $popup,
		    'Consultation'	=>$base->getlang('Consultation'),
		    'Data_Subjektif'=> $base->getLang('Data Subjektif'),
            'Apa_yang_pasien_katakan_dengan_masalahnya'         => $base->getLang('Apa yang pasien katakan dengan masalahnya'),
       	    'Data_Objektif'          			=> $base->getLang('Data Objektif'),
		    'Apa_yang_diamati_tentang_masalah_pasien'       	=> $base->getLang('Apa yang diamati tentang masalah pasien'),
            'Pengkajian_/_Analisa'     			=> $base->getLang('Pengkajian / Analisa'),
           	'Keadaan_masalah'        			=> $base->getLang('Keadaan masalah'),
           	'Rencana'         					=> $base->getLang('Rencana'),
		    'Tanggal'=>$base->getlang('Tanggal'),
		    'Diagnosa Pengantar Konsul'=>$base->getlang('Diagnosa Pengantar Konsul'),
            'Tindakan'=>$base->getlang('Tindakan'),
            'No DTD'=>$base->getlang('No DTD'),
            'Tarif'=>$base->getlang('Tarif'),
            'Dokter_/_Perawat'=>$base->getlang('Dokter / Perawat'),
            'Kunjungan Ke -'	=>$base->getLang('Kunjungan Ke -'),
            'Diagnosa'=>$base->getlang('Diagnosa'),
            'No. Daftar Terperinci'=>$base->getlang('No. Daftar Terperinci'),
            'Konsultasi'=>$base->getlang('Konsultasi'),
           	'Tujuan_dan_intervensi'          	=> $base->getLang('Tujuan dan intervensi'),
            'PENULISAN_RESEP_OBAT'          	=> $base->getLang('PENULISAN RESEP OBAT'),
            'Tampilkan_Edit_Gambar'          	=> $base->getLang('Tampilkan Edit Gambar'),
            'regp_id'=>$regpid,
            'p_id'=>$pid,
            'Haid Pertama'=>$base->getLang('Haid Pertama'),
            'Haid Terakhir'=>$base->getLang('Haid Terakhir'),
            'Mohon Isi Salah Satu S/O/A/P'=>$base->getLang('Mohon Isi Salah Satu S/O/A/P'),//add icep 2-5-12
		 
        ));


		 $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did=".intval($rs->fields['current_dept_nr']);
        	$rsj = $base->dbquery($sqlj);

        $tpl->Assign(array(
            'SID'    => MYSID,
			'Kosultasi'	=> $base->getlang('Konsultasi'),
			'Kunjungan Ke'	=> $base->getlang('Kunjungan Ke -'),
            'DIMGID' => $rsj->fields['dimgid'],
            'SIMG'   => $rsj->getMenu2('dimgid',$rsj->fields['dimgid'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
        ));


        $sqldept = 'SELECT '.
                        'b.*, '.
                        '(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas, '.
                        '(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter, '.
                        'c.name_formal, a.sex '.
                   'FROM person a,regpatient b, department c '.
                   'WHERE ' .
                        "b.regpid='{$regpid}' AND " .
                        'a.pid=b.pid AND ' .
                        'b.current_dept_nr = c.did ';

        $rsdept = $base->dbquery($sqldept);

        //pemilahan antara rawat jalan Poliklinik dengan IGD
/*
        $vdid=$rsdept->fields['current_dept_nr'];
        $is_ugd=$base->dbgetOne("SELECT dept_code FROM department WHERE did=$vdid");
        if ($is_ugd == "ugd") {
            $unit="I.G.D";
        } else {
            $unit="".$base->getLang('POLIKLINIK')."";
        }
		$style = 'cols="80"';
    $row = '5';
*/
		//case for poliklinik mata, current_dept_nr = 9
		if($rsdept->fields['current_dept_nr']==9)
		{
			$tombol_mata = '<input type="button" class="buttons" value="'.$base->getLang('Diagnosa').' O" onclick="NewWindow(\'?mod=patient_ops&cmd=select_o_mata&'.MYSID.'\',\'select_o_mata\',600,600,\'yes\');">';
			$tombol_mata .= '<input type="hidden" name="current_dept_nr" value="'.$rs->fields['current_dept_nr'].'">';
			$style = 'style ="font-family : courier;font-size: 12;" cols="80"';
      $row = '6';
		}
	if($this->get_var('all'))
        {
                $vlink = $base->getLang('Lihat hanya registrasi terakhir');
                $all = 1;
                $link_all = '';
        }
        else
        {
                $vlink = $base->getLang('Lihat semua arsip hasil');
                $all = '';
                $link_all = 'all=1';
        }
        $tpl->assign(array(
            'VNOREG'        => $this->get_medical_record_id($rs->fields('pid')),
            'NOREG'         => $this->get_admit_key($rs->fields('regpid')),
            'VLINK'    	    => $vlink,
            'LINK_ALL'      => $link_all,
            'DATENOW'       => date('d-m-Y',time()),
		'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
            'REGPID'        => $regpid,
            'PID'           => $pid,
            'UNIT'          => $unit,
            'VPOLIKLINIK'   => $rsdept->fields['name_formal'],
		'BUTTON_MATA'	=> $tombol_mata,
		'VSTYLE'		=> $style,		
            'VROW'      	=> $row,
            //'VDOCTOR'      	=> $rsdept->fields['dokter'],
		'vnone_haid'	=> ($rsdept->fields['sex'] != 'm')?'':'none',
        ));

   
        $warn_img = '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">';
       	 
		$tmp_did = @intval($vdid);
		$data = $this->_getAllDiagnosa_by_RM($base, $pid, $tmp_did, $regpid,$all,$rsdept->fields['is_discharged'],$rsdept->fields['doctor_id']);
        $count_konsul = 0;
        $count_diag = 0;
		
		$show_next_break = 'f';
		$visit_for = -1;
        foreach ($data as $k=>$val) 
		{
			$show_next_break = 't';
            $data = $val['data'];
            if ($val['table'] == 'ops_diagnosa') 
			{				
                $count_diag++;
                $resep = $data['resep'] !='' ? '<u><b>'.$base->getLang('RESEP').' : </b></u><pre>'.$data['resep'].'</pre>' : '';
                $img = '<br><a '.
                            'href="?mod=applet_image_show&cmd=show_ops_image&'.
                            "odid={$data['odid']}&" . MYSID .'" '.
                            'onClick="NewWindow(this.href,\'image\',700,600,\'yes\');'.
                            'return false;">[view image]'.
                        '</a>';
              
                $img = $data['img'] != '' ? $img : '';
				if($_SESSION['userdata']->is_admin=='t')
				{	
					$hapus = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
                    $hapusxxx = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=soap_bar_outpatient&page=soap&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
				}
				else
				{
					$hapus = '';
				}
				
				// ddn @ 04 apr 05
				if($val['data']['regpid'] == $regpid) 
					$bgcolor = 'bgcolor="#C2C7C7"';
				else 
					$bgcolor = 'bgcolor="#E0E0E0"';
				
				$tinggi_badan=(empty($data['height']))?'-':$data['height'];
				$berat_badan=(empty($data['weight']))?'-':$data['weight'];
				$bmi_8=(empty($data['bmi']))?'-':$data['bmi'];
				$bp_8=(empty($data['bp']))?'-':$data['bp'];
				$pr_8=(empty($data['pr']))?'-':$data['pr'];
				$rr2=(empty($data['rr']))?'-':$data['rr'];
				$temperature2=(empty($data['temperature']))?'-':$data['temperature'];
				$alergi2=(empty($data['alergi']))?'-':$data['alergi'];
				if($alergi2=="t")
					$alergi2="Yes"	;
				else
					$alergi2="No"	;
				$obt_alergi2=(empty($data['obt_alergi']))?'-':$data['obt_alergi'];
				$data_tgl = explode('-', $data['tanggal']);
				
				$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
				if($visit!=$visit_old) {
					$visit_for++;
				}
				$visit_old = $visit;		
				//pau: bila ada data migrasi, tampilkan
				if($data['first_date']!='') {
					$data['first_date'] = explode('-', $data['first_date']);
					$data['first_date'] = $d->dbtstamp2string($data['first_date'][2].'-'.$data['first_date'][1].'-'.$data['first_date'][0]);
				} else {
					$data['first_date'] = $data['first_date'];
				}
	$konversi_age = str_replace('mons',$base->getlang('bulan'),$data['umur']);
	$konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
	$konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);
		
	$konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
	$konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
	$konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);			
	
        $addnote = '';
        $addnote .= ($data['height'] != '') ? "Height: {$data['height']} ; " : '';
        $addnote .= ($data['weight'] != '') ? "Weight: {$data['weight']} ; " : '';
        $addnote .= ($data['bmi'] != '') ? "BMI: {$data['bmi']} ; " : '';
	$addnote .= ($data['bp'] != '') ? "B/P: {$data['bp']} ; " : '';
        $addnote .= ($data['pr'] != '') ? "PR: {$data['bmi']} ; " : '';
        $addnote .= ($data['rr'] != '') ? "RR: {$data['rr']} ; " : '';
	$addnote .= ($data['head_circumference'] != '') ? "Head Circumference: {$data['head_circumference']} ; " : '';		
	$addnote .= ($data['first_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Pertama').": {$data['first_date']} ; " : '';
	$addnote .= ($data['last_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Terakhir').": {$data['last_date']} ; " : '';
	$addnote .= ($data['umur'] != '') ? $base->getLang('umur').": {$konversi_age} ; " : '';
        if ($addnote != '') $addnote .= "<br>\r\n";

                $tpl->assignDynamic('row', array(
			'VBGCOLOR' => $bgcolor,
                    	'DATE'     => $d->dbtstamp2string($data['tanggal']),
                    	'TIME'     => $data['jam'],
                    	'NOTE'     => $addnote.nl2br(str_replace(" "," ",$data['diagnosa'])),
                    	'RESEP'    => $resep,
			'H'	   => '&nbsp;<strong>Height : </strong>' . $height_2,
			'W'	   => '&nbsp;<strong>Weight : </strong>' . $weight,
			'BMI'	   => '&nbsp;<strong>BMI    : </strong>' . $bmi,
			'BP'	   => '&nbsp;<strong>BP	    : </strong>' . $bp,
			'PR'	   => '&nbsp;<strong>PR		: </strong>' . $pr,
			'RR'	   => '&nbsp;<strong>RR		: </strong>' . $rr,
			'TEMP'	   => '&nbsp;<strong>Tmp		: </strong>' . $temperature,					
			'ALRG'	   => '&nbsp;<strong>Alergi		: </strong>' . $alergi,					
			'OBTALRG'   => '&nbsp;<strong>Obat Alergi	: </strong>' . $obt_alergi,
                    	'NAME_DOK' => $data['perawat'],
                    	'OBAT'     => $data['obat'],
                    	'CHECKED'  => ($data['is_cat']=='t') ? $warn_img:'',
                    	'IMG'      => $img,
                    	//'ENTRY'    => $base->getLang('Entry by:'),
			'VENTRY'   => ($data['doctor_id']==$data['create_id'])?'':$base->getLang('Entry by:')."<br>".$this->_get_doctor_name($base,$data['create_id']),
			'VDOC'   => $this->_get_doctor_name($base,$data['doctor_id']),
			'VDEPT'   => $data['department'],
			'HAPUS'	=> $hapus,
                ));

                $tpl->parseConcatDynamic('row');
            } 
            
        }
		
		// YUNIAR
		
		if(($visit_for==0) || ($visit_for==-1)) $visit_for = '-';
		$tpl->assign('NILAI', $visit_for);
		
		
        if ($count_diag == 0) {
            $tpl->assign('row', '');
        }
	
		// CHECKING DIAGNOSA UNTUK MUNCULIN BUTTON NEXT DAN BREAK ***********************************************************
		$is_break = @intval($this->get_var('is_break'));
		$vis_break = @intval($this->get_var('vis_break'));
		$is_done = @intval($this->get_var('is_done'));
		$bbreak = @intval($this->get_var('bbreak'));
		$dsid = @intval($this->get_var('dsid'));
		$doctor_id = @intval($this->get_var('doctor_id'));
						
					
		if($is_done==0)
			$is_done="t";
		
		if(empty($is_break))
			$is_break2="f";
			
		if($vis_break=='')
			$vis_break2=="t";
			
		if($bbreak=='')
			$bbreak2=="Break";
		
		
		
		$sqr="SELECT A.doctor_id FROM regpatient A WHERE A.regpid='$regpid'";
		$doc_id2=$base->dbGetOne($sqr);
		
		$tpl->assign('DOC_ID',$doc_id2);
	
		if($doc_id2!='')
		{
			$week=date('w');
			$sqt="SELECT A.dsid FROM doctor_schedule A WHERE A.pid='$doc_id2' AND A.weekday='$week'";
			$dsid2=$base->dbGetOne($sqt);
			
			$tpl->assign(array(
					'BBREAK'		=>	$this->get_var('bbreak'),
					'IS_BREAK'		=>	$this->get_var('is_break'),
					'VIS_BREAK'		=>	$this->get_var('vis_break'),
					'IS_DONE'		=>	$this->get_var('show_next_break'),
					'DSID'			=>	$this->get_var('dsid'),
					'DOCTOR_ID'		=>	$this->get_var('doctor_id'),
					'bbreak'		=>	$this->get_var('bbreak'),
					'is_break'		=>	$this->get_var('is_break'),
					'vis_break'		=>	$this->get_var('vis_break'),
					'is_done'		=>	$this->get_var('show_next_break'),
					'dsid'			=>	$this->get_var('dsid'),
					'doctor_id'		=>	$this->get_var('doctor_id')
				));
		
			if($show_next_break=='t'){
				$btn1 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doctor_id."&tutup=1&dsid=".$dsid."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
				$btn2="<input type=\"button\" name=\"Button\" value=\"".$this->get_var('bbreak')."\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$this->get_var('bbreak')."&is_break=".$this->get_var('vis_break')."&dsid=".$dsid."&doctor_id=".$doctor_id."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";
				
			}
			else{
				$btn1="";
				$btn2="";
			}
	
			if($this->get_var('is_break')=='t')
			{		
				$tpl->assignDynamic('row8', array('NEXT'=>'',
					'BREAK'=>$btn2
					));
			}
			else
			{		
			
				$squel="SELECT A.odid FROM ops_diagnosa A WHERE A.regpid='$regpid' AND A.doctor_id='$doc_id2'";
				$rqu=$base->dbquery($squel);
				
				if($rqu->EOF)
				{
					$tpl->assignDynamic('row8',array(
						'NEXT'=>'',
						'BREAK'=>'',
						));
						
						
					$tpl->assign(array(
						'doctor_id' => $doc_id2,
						'vis_break' => $vis_break2,
						'bbreak'	=> $bbreak2,
						'is_break'	=> $is_break2,
						'dsid'		=> $dsid2,
						));	
				}
				else
				{
					$btn1_2 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doc_id2."&tutup=1&dsid=".$dsid2."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
				
					$btn2_2="<input type=\"button\" name=\"Button\" value=\"Break\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$bbreak2."&is_break=".$vis_break2."&dsid=".$dsid2."&doctor_id=".$doc_id2."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";		
						
					$tpl->assignDynamic('row8', array('NEXT'=>$btn1_2,
							'BREAK'=>$btn2_2
							));	
							
					$tpl->assign(array(
						'doctor_id' => $doc_id2,
						'vis_break' => $vis_break2,
						));				
			
				}
			}		
	
			// next dan break		
			if($show_next_break=='t') 
			{
				$sqp = "select a.doc_id as doctor_id,a.dsid,is_done from regpatient_sequence a where a.regpid = " . $regpid;
				$rp = $base->dbQuery($sqp);
				$sqdwb = "select a.dwbid, a.is_break from doctor_work_begin a 
						where a.doc_id = ".@intval($rp->fields['doctor_id'])." and a.dsid = ".@intval($rp->fields['dsid'])." 
							and date(a.date_work) = '".date('Y-m-d')."'
						";
				$dw = $base->dbQuery($sqdwb);				
				if(!$dw->EOF) 
				{								
					if($dw->fields['is_break']=='t') {
						$is_break = 'f';
						$none_next = 'none';
						$none_break = '';
						$status_break = 'UNBREAK';
						if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
					} else {
						$is_break = 't';
						$none_next = '';
						$none_break = '';
						$status_break = 'BREAK';
						#echo 'echo : '.$rp->fields['is_done'];
						if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
						else $none_next = $none_break = '';
					}
				} 
				else 
				{					
					$none_next = $none_break = 'none';
				}				
			} 
			else 
			{				
				$none_next = $none_break = 'none';
			}
		} else {
			$none_next = 'none';
		}// end if untuk yang tampil di plasma dengan ciri ada dokternya
				
		
		$vdsid = $rsdept->fields['dsid'];
		$sudah_next = $base->dbGetOne(
            "SELECT is_done 
            FROM regpatient_sequence 
	        WHERE regpid=$regpid AND DATE(reg_date)=DATE(now()) 
            AND dsid=".@intval($vdsid)."");
		$ada_soap = $base->dbGetOne("SELECT COUNT(odid) FROM ops_diagnosa WHERE regpid = $regpid");
		if($ada_soap > 0 && $sudah_next=='f')
		{
				$shownext = '';  
		} 
		else
		{
				$shownext = 'none';  
		}
		
		$tpl->assign(array(
				'regpid'		=>	$regpid,
				'doc_id'		=>	@intval($rp->fields['doctor_id']),
				'dsid'			=>	@intval($rp->fields['dsid']),
				'is_break'		=>	$is_break,
				'none_next'		=>	$none_next,
				'none_break'	=>	$none_break,
				'Break'				=>	$status_break,
				'SHOWNEXT'    => $shownext,
				'NEXT'				=> $base->getLang('Next'),
				'VDSID'				=> $vdsid,
			));
		// next dan break
		
        $this->tpl = &$tpl;
	
	}/*}}}*/

  //Function Name   : patient_list_ops_select_diagnosa(&$base)
  //Date Modified   : Fri Sep 14 13:06:31 WIT 2007
  //Editor          : rio@labs
  //Description     : Fungsi untuk menampilkan halaman patient based, 
  //                  Menampilkan frameset,    
	function sub_patient_list_ops_select_diagnosa(&$base)/*{{{*/
	{
    //RYOOOO
		#$base->db->debug = true; 
		$regpid = @intval($this->get_var('regpid'));//if($_SESSION['userdata']->pid=='1')var_dump($regpid);
    	$pid = @intval($this->get_var('pid'));
		$var_be=$this->get_var('var_be',0);
		$page = $this->get_var('page');
		$va = $this->get_var('va');
		#$ok = $this->get_var('ok');				
		$d = new dateparse;
		$tpl = &$base->_get_tpl('laporan_dokter_frame.html');
		$tpl->defineDynamicBlock('row');
		#if($ok!='') $tpl->assign('CLOSE', 'window.close();');
		//$sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;

    //Untuk applikasi mobile
    $tpl->assign('PID',$pid);
    $tpl->assign('SID',MYSID);
    //end app mobile

		if(!$regpid)
		{
			$sql = "SELECT * FROM regpatient WHERE is_discharged='f' AND pid=".$pid;
    			$rs = $base->dbquery($sql);
			if($rs->recordCount() == 1) $regpid = $rs->fields['regpid'];
			//else $regpid = ''; 
		}
		$tpl->assign('V_TOPFRAME','?mod=soap_topframe&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');	
		$tpl->assign('V_LEFTMENU','?mod=soap_leftmenu&page='.$page.'&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');	
	  	if($page=='soap')
		{
      		$tpl->assign('V_MAINFRAME','?mod=soap_bar_outpatient&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		}
		elseif($page=='admit')
			$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		elseif($page=='treatment')
			$tpl->assign('V_MAINFRAME','?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&hide=1&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		elseif($page=='detail_pasop')	{
			$ooid = $this->get_var('ooid');			
			$tpl->assign('V_MAINFRAME','?mod=detail_pasop&page=operasi_detail&pid='.$pid.'&regpid='.$regpid.'&ruang=ok&ooid='.$ooid.'&SID='.MYSID.'');
		} elseif($page=='do_admit')
			$tpl->assign('V_MAINFRAME','?mod=patient_admit&tipe=1&pop_jadwal=yes&is_janji=f&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'');
			//$tpl->assign('V_MAINFRAME','?mod=patient_admit&tipe=1&pop_jadwal=yes&is_janji=f&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'');
    	elseif($page=='registration')
			$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    	//elseif($page=='registration_inap')
		//	$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		else
		{
			$tpl->assign('V_MAINFRAME','?mod=patient_select_soap&soap=y&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'');
                	//$tpl->assign('V_MAINFRAME','?mod=patient_select_soap&soap=y&pid='.$pid.'&'.MYSID.'');
		}
		$this->tpl=$tpl;
	
	}/*}}}*/
    
    
    function sub_patient_list_ops_select_diagnosa2(&$base)/*{{{*/
	{
    //RYOOOO
		// $base->db->debug = true;
        
        $regpid = @intval($this->get_var('regpid'));
    	$pid = @intval($this->get_var('pid'));
		$var_be=$this->get_var('var_be',0);
		$page = $this->get_var('page');
		$va = $this->get_var('va');
        $peid = $this->get_var('peid');
        
        if (!($pid))
        {
          $sql = "SELECT * FROM perjanjian WHERE peid={$peid}";
          $rs = $base->dbquery($sql);  
          $nama = "&name_real=".$rs->fields["nama"];
          $telp_kantor = $rs->fields["telp_kantor"];
          $nama_kantor  = $rs->fields["nama_kantor"];
          $telp  = $rs->fields["telp"];
          $sex = "&sex=".$rs->fields["sex"];
          $workplace = "&workplace=".$rs->fields["nama_kantor"];
          $o_addr_str = "&o_addr_str=".$rs->fields["alamat"];
          $oph_nr = "&oph_nr=".$rs->fields["telp_kantor"];
          $mobile_nr = "&mobile_nr=".$rs->fields["telp"];
          
          $date_birth = split("-", $rs->fields["date_birth"]);
          $thn = "&byear=".$date_birth[0];
          $bln = "&bmonth=".$date_birth[1];
          $tgl = "&bdate=".$date_birth[2];
          $date_birth = $thn.$bln.$tgl;
          
          $peid = "&peid=".$peid;
            
          $place_birth = "&birth_place=".$rs->fields["birth_place"].$date_birth;
          //$this->tpl = $base->getMessagePage($base->getLang('Harap memilih pasien.'));
          $param = $peid.$sex.$place_birth.$nama.$date_birth.$workplace.$oph_nr.$mobile_nr.$o_addr_str;
          
          header("Location:?mod=person_add".$param."&".MYSID);
          return;
        }
        
        
		/*$regpid = $param['regpid'];
    	$pid = $param['pid'];
		$var_be=$param['var_be'] ? $param['var_be'] : 0;
		$page = $param['page'];
		$va = $param['va'];
        $tpl_x = $param['tpl'];
		//echo $tpl."asasd";*/
        
        #$ok = $this->get_var('ok');				
		$d = new dateparse;
		$tpl = &$base->_get_tpl('laporan_dokter_frame.html');
		$tpl->defineDynamicBlock('row');
		#if($ok!='') $tpl->assign('CLOSE', 'window.close();');
		//$sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
		if(!$regpid)
		{
			$sql = "SELECT * FROM regpatient WHERE is_discharged='f' AND pid=".$pid;
    			$rs = $base->dbquery($sql);
			if($rs->recordCount() == 1) $regpid = $rs->fields['regpid'];
			//else $regpid = ''; 
		}
		$tpl->assign('V_TOPFRAME','?mod=soap_topframe&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');	
		$tpl->assign('V_LEFTMENU','?mod=soap_leftmenu&page='.$page.'&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');	
	    if($page=='soap')
        {
            $tpl->assign('V_MAINFRAME','?mod=soap_bar_outpatient&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		}
		elseif($page=='admit')
			$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		elseif($page=='do_admit')
			$tpl->assign('V_MAINFRAME','?mod=patient_admit&tipe=1&pop_jadwal=yes&is_janji=f&pid='.$pid.'&SID='.MYSID.'');
        elseif($page=='registration')
			$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    //elseif($page=='registration_inap')
		//	$tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
		else
		{
        	//$tpl->assign('V_MAINFRAME','?mod=patient_select_soap&soap=y&pid='.$pid.'&'.MYSID.'');
            $temp = $_SERVER["QUERY_STRING"];
            $temp = str_replace("mod=patient_select_admit", "mod=patient_admit", $temp);
            
            $tpl->assign('V_MAINFRAME', "?".$temp);
		}
		$this->tpl=$tpl;
	
	}/*}}}*/

  //Function Name : sub_soap_topframe($base)
  //Date Created  : Fri Sep 14 13:03:41 WIT 2007
  //Author        : rio@labs.karet.org
  //Description   : Fungsi untuk menampilkan frame atas (data identitas pasien) 
  //                pada halaman progress note rawat jalan  
  function sub_soap_topframe($base)/*{{{*/
  {  
    $dp = new dateparse;
    $tpl = &$base->_get_tpl('laporan_dokter_topframe.html');
    $pid = @intval($this->get_var('pid'));
    $regpid = @intval($this->get_var('regpid'));
   	
    if($regpid)
	{
		
		$sql_cek = "SELECT a.pid,a.is_inpatient,a.regpid,b.ifirm_name, a.dsid ,a.ifirm_id 
                    FROM regpatient a left join insurance_firm b on a.ifirm_id = b.ifirm_id
                    WHERE a.regpid={$regpid}";
		$rs_cek = $base->dbquery($sql_cek);
		if($rs_cek->fields['pid']==$pid)
		{			
			if($rs_cek->fields['is_inpatient']=='t') 
			{			 
				$view_table = 'vregpatient';
				$add_sql = ",'[IP] - '|| COALESCE(roomprefix, '') ||' - '|| COALESCE(room_prefix, '') AS unit";
				$unit = $base->dbGetOne("SELECT d.class_name || ' - ' || COALESCE(c.room_nr,'') || ' - ' || COALESCE(b.bed_nr::VARCHAR,'')
							FROM regpatient a, hotel_bed b, hotel_room c, hotel_class d 
							WHERE a.current_bed_nr = b.hbid AND b.hrid = c.hrid AND c.hcid = d.hcid AND a.regpid = $regpid");
				$shownextpatient = 'none';
			}
			else 
			{
				$view_table = 'vregpatient_jalan';
				$add_sql = ",'[OP] - '||name_formal AS unit";
				$unit = $base->dbGetOne("SELECT b.name_formal FROM regpatient a, department b WHERE a.current_dept_nr = b.did AND a.regpid = $regpid");
			}
    			$sql = "SELECT *,AGE(date_birth) AS age,
                            to_char(reg_date, 'Mon dd yyyy') as tanggal,
                            date_part('day', now() - reg_date) as bedahari{$add_sql} 
                            FROM {$view_table} 
                        WHERE regpid=".$regpid;
    			$rs = $base->dbquery($sql);
	    		// BEGIN HAEKAL : 14 November 2007
            		if($rs->fields['pid']!=NULL)
                	{
                        	$sqtdk = "SELECT count(odid) FROM ops_diagnosa WHERE regpid=$regpid";
                        	$ada_soap = $base->dbGetOne($sqtdk);
                        	$sqdoc = "SELECT dsid FROM regpatient WHERE regpid=$regpid";
                        	$vdsid = $base->dbGetOne($sqdoc);
                        	$sudah_next = $base->dbGetOne("SELECT is_done FROM regpatient_sequence
                                      WHERE regpid=$regpid AND DATE(reg_date)=DATE(now()) AND dsid=".@intval($vdsid)."");

                        	if($ada_soap > 0 && $sudah_next=='f') $shownextpatient = '';
                        	else $shownextpatient = 'none';
                            
                            if ($rs->fields['pid']==0)
                            {
                                $sql_2 = "SELECT *, AGE(lahir_bebas) AS age
                                          FROM regpatient
                                          WHERE regpid=".$rs_cek->fields["regpid"];
                                $rs_2 = $base->dbquery($sql_2);
                                
                                $rs->fields["name_real"] = $rs_2->fields["nama_bebas"];
                                $rs->fields["age"] = $rs_2->fields["age"];
                            }
                	}
                	else
                	{
                        	$shownextpatient = 'none';
                	}
			$vnoreg = $rs->fields('no_reg');
                	$tpl->assign(array(
                                'NEXTPATIENT'   =>      $base->getLang('Next Patient'),
                                'SHOWNEXTPATIENT'       => $shownextpatient,
                                'regpid'                        => $regpid,
                                'dsid'                          => $vdsid,
                                'doc_id'                        => $rs->fields['doctor_id'],
                        ));
          		// END HAEKAL : 14 November 2007	
		}
		else
		{
			die("<i>You enter wrong RegID or PID</i>");
		}
		
		
	}
	else
	{
		#die("STOP");
		//$regpid = $base->dbGetOne("SELECT COALESCE(MAX(regpid),0) FROM regpatient WHERE pid={$pid}");
		$sql = "SELECT *,AGE(date_birth) AS age,0 AS bedahari FROM person WHERE pid={$pid}";
    $rs  = $base->dbquery($sql);
		$vnoreg = '<font color="red"><i>'.$base->getLang('Belum teregistrasi').'</i></font>';
		$tpl->assign(array(
        'SHOWNEXTPATIENT' => 'none',
        ));		
	}
    
    $photo = $base->dbGetOne("SELECT photo FROM person WHERE pid={$pid}");
    
    if ($rs->fields['bedahari'] > 0 )
    {
    	 $tanggal = '('. $rs->fields['tanggal'].')';
    }
    else $tanggal ='';
    
    //konversi age default dari postgre
    $konversi_age = str_replace('mons',$base->getlang('bulan'),$rs->fields['age']);
    $konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
    $konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);

    $konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
    $konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
    $konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);
    
    $gelar = ($rs->fields('title')=='')?'':" ,".$rs->fields('title');
		
		$sex = $rs->fields('sex');
		if($pid==0) {			
			$sqSex = "SELECT sex_bebas FROM regpatient WHERE regpid = " . $regpid;
			$sexBebas = $base->dbGetOne($sqSex);
			$sex = $sexBebas;			
		}
    
    //erik buat edit data otc
	if(($pid == 0)&&($regpid)){
		$disotc = '';
	}else{
		$disotc = 'none';
	}
	
	//add by zuly
	//memberikan info penjamin ke user.. 
	//karena penjamin berpengaruh terhadap billing,jika ada pasien yang sebelum'y dijamin dan saat registrasi lagi tidak dijamin,
	//agar user mengedit data penjamin tersebut
	$firm_id = $base->dbGetOne("SELECT ifirm_id FROM person WHERE pid={$pid}");
	if(($regpid != '') && ($rs_cek->fields['ifirm_id']!=''))
	{
		$vpenjamin = $rs_cek->fields['ifirm_name'];
		
		// cek blacklist
		$blacklist = $base->dbGetOne("select blacklist_description from insurance_firm where ifirm_id={$rs_cek->fields['ifirm_id']}");
		if($blacklist) $vpenjamin = '<span class="orange">'.$rs_cek->fields['ifirm_name'].' (black list)</span>';
	}
	else if(($regpid=='') && (($firm_id !='0') && ($firm_id !='')))
	{
		$vpenjamin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$firm_id}");

		// cek blacklist
		$blacklist = $base->dbGetOne("select blacklist_description from insurance_firm where ifirm_id={$firm_id}");
		if($blacklist) $vpenjamin = '<span class="orange">'.$vpenjamin.' (black list)</span>';
	}
	else
	{
		$vpenjamin = '<i>umum</i>';
	}
	
	if($rs->fields['old_rm']!='')
		$old_rm = (" - <em>[OLD RM ".$rs->fields['old_rm']."]</em>");
	else
		$old_rm = "";
	
    $tpl->assign(array(
	'SHOWEDITOTC'	=>	$disotc,
	'EDIT_DATA_OTC'  => $base->getLang('Edit Data Pasien'),
	'DAFTAR_PASIEN_BARU'  => $base->getLang('Pendaftaran Pasien Baru'),
	
      'VPID'          => $pid,
      'PHOTO'         => ($pid == 0) ? $this->show_person_photo_otc($regpid,$photo) : $this->show_person_photo($pid,$photo), 
      'M_PHOTO'         => ($pid == 0) ? $this->show_person_photo_otc($pid,$photo,50,50) : $this->show_person_photo($pid,$photo,50,50),
      'VREGPID'       => $regpid,
      'NO_REG'        => $base->getLang('No.Registrasi'),
      'patient_visit_list'        => $base->getLang('Past Visit'),
      'NO_RM'         => $base->getLang('No. Rekam Medis'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'ADDRESS'       => $base->getLang('Alamat'),
      'Tanggal'       => $base->getLang('Tanggal'),
      'WAKTU'         => $base->getLang('Waktu'),
      'NAMA_OBAT'     => $base->getLang('Nama Obat'),
      'DOKTER'        => $base->getLang('Dokter'),
      'TUTUP'         => $base->getLang('Tutup'),
      'SAVE'          => $base->getLang('Simpan'),
      'UNIT'    => $base->getLang('Unit / Penjamin'),
	  'AGE'	  			=> $base->getLang('Age'),
	  'VAGE'	  	 => $konversi_age,
      'VUNIT'   => ($regpid=='')?'<i>none</i>':$unit,
	  'VPENJAMIN'	=> $vpenjamin,
      'NAME_DOKTER'   => ($rs->fields['doctor_id']=='')?'<i>none</i>':$rs->fields('nama_dokter'),
      'DOC_ID'        => $rs->fields('doctor_id'),
      'VNORM'        => $this->get_medical_record_id($rs->fields('pid')),
      'NOREG'         => $vnoreg, #$this->get_admit_key($rs->fields('regpid')),
      'TGLREG'         => $tanggal,
      'NAME_REAL'     => $rs->fields('name_real').' '. $rs->fields('name_family') .$gelar.$old_rm,
	  'SID'			  => MYSID,
	  'VSEX'		=>($sex=='f')?'perempuan':'laki-laki',
	  'VADDRESS'	=>$rs->fields('addr_str'),
	  //TAMBAHAN BUAT ID BMC  (ANTIO)
	  'NOIDBMC'		=> ($rs->fields('member_id')>0)?'BMC'.$this->resize_string_width($rs->fields('member_id'),5,"0"):'-',
	  'NO_ID'          => $base->getLang('ID BMC'),
      //nambah icep `9-3-12
      'VIPNOTE'     => $base->getlang('Catatan Penting'),
      'VVIPNOTE'    => $base->dbGetOne("SELECT vip_position FROM person WHERE pid={$pid}"),   
      'NEXTPATIENT'     => $base->getlang('NEXT PATIENT'), 
      ));
	  
	  
    $this->tpl=$tpl;
  }/*}}}*/
 
	function sub_soap_topframe_menu($base)/*{{{*/
        {
		$regpid = $this->get_var('regpid');
    		$pid = @intval($this->get_var('pid'));
                $tpl = $base->_get_tpl('lap_dokter_topframe_menu.html');
		$tpl->assign(array(
			'VPID'          => $pid,
			'VREGPID'       => $regpid,
			'Tindakan Medis' => $base->getLang('Tindakan'),
			'Radiologi'=>$base->getlang('Radiologi'),
			'Fisioterapi'=>$base->getlang('Fisioterapi'),
			'Order Konsultasi Gizi'=>$base->getlang('Order Konsultasi Gizi'),
			'ICD - ID'      =>$base->getlang('DRG ICD 10'),
			'Info'          => $base->getLang('General Info'),
			'SID'                   => MYSID,
		));
                $this->tpl = $tpl;
        }/*}}}*/

	function sub_soap_leftmenu($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
    $pid = @intval($this->get_var('pid'));
    $page = $this->get_var('page');
    $va = $this->get_var('va');
    $tpl = $base->_get_tpl('soap_leftmenu.html');
		$sql_check = "SELECT is_inpatient,current_dept_nr,is_in_dept FROM regpatient WHERE regpid={$regpid}";
    $rs_check = $base->dbquery($sql_check); 
    
    
    $sql2 = "SELECT sex FROM person WHERE pid={$pid}";
    $rs2 = $base->dbquery($sql2);
    $sex = $rs2->fields["sex"];
    
    
    
    $tpl->defineDynamicBlock('lst');
		$menus[$base->getLang('Data Identity')] = array('identity.png','?mod=patient_select_soap&soap=y&page=identity&pid='.$pid.'&'. MYSID);
		if($regpid)
		{
			if($rs_check->fields['is_inpatient']=='t')
			{
        $menus[$base->getLang('Data Dasar')] = array('pengkajian.png','?mod=patient_data_dasar&page=pengkajian&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        $menus[$base->getLang('Catatan Perkembangan')] = array('setup.png','?mod=patient_ops_select_catper&page=soap&pid='.$pid.'&regpid='.$regpid.'&'. MYSID);
        //$menus[$base->getLang('Treatment')] = array('treatment.png','?mod=tindakan_pasien_inap&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&&' . MYSID);
        //$menus[$base->getLang('Fisioterapi')] = array('fisioterapi.png','?mod=rehab_medik_order&page=fisioterapi&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
			}
############################ rawat jalan
			else
			{
        $menus[$base->getLang('SOAP')] = array('setup.png','print.php?mod=soap_bar_outpatient&page=soap&pid='.$pid.'&regpid='.$regpid.'&'. MYSID);
        $menus[$base->getLang('Info')] = array('info.png','?mod=general_info&page=info&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        //$menus[$base->getLang('Consultation')] = array('consultation.png','?mod=konsultasi&page=konsul&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        //$menus[$base->getLang('Reffer')] = array('reffer.png','?mod=konsultasi_soap_outpatient&page=reffer&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        //$menus[$base->getLang('Treatment')] = array('treatment.png','?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&&' . MYSID);
        //$menus[$base->getLang('Fisioterapi')] = array('fisioterapi.png','?mod=rehab_medik_order_soap_outpatient&temp_now=1&page=fisioterapi&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
			}
############################# IGD
      if($rs_check->fields['current_dept_nr']==18)
      {
        //$menus[$base->getLang('Cetak R2MD')] = array('r2md.png','?mod=cetak_r2md&page=r2md&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      }

############################# All registration type
      $menus[$base->getLang('Penunjang Medis')] = array('radiologi.png','?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      //$menus[$base->getLang('Laboratorium')] = array('laboratorium.png','?mod=lab_detail_inap_soap&temp_now=1&page=lab&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      //$menus[$base->getLang('Radiologi')] = array('radiologi.png','?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&page=rad&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      //$menus[$base->getLang('Order konsultasi gizi')] = array('konsul_gizi.png','?mod=nutrient_order_nohead&&head_nutrient=f&page=gizi&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        $menus[$base->getLang('Tindakan')] = array('treatment.png','?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&&' . MYSID);
      $menus[$base->getLang('Medical equipment')] = array('medical_equipment.png','?mod=patient_alat&page=equipment&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
     // $menus[$base->getLang('Consumable(NotBilled)')] = array('consumable.png','?mod=patient_obat&cmd=penggunaan_obat_list_not_billed&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
     // $menus[$base->getLang('Consumable')] = array('consumable.png','?mod=patient_obat&page=consumable&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
	$menus[$base->getLang('Obat/Alkes')] = array('consumable.png','?mod=patient_obat_menu&page=consumable&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
############################# Rawat inap
      if($rs_check->fields['is_inpatient']=='t')
      {
        $menus[$base->getLang('Visite')] = array('konsul_gizi.png','?mod=penata_rekening_frame&cmd=add_visite_dokter&&penrek=yes&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      }
     
	  $menus[$base->getLang('Ruang Operasi')] = array('operasi.png','?mod=ruang_operasi_order&page=operasi&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
		
############################# Rawat inap dan ODC
      //if($rs_check->fields['is_inpatient']=='t' || $rs_check->fields['current_dept_nr']==26)
      if($rs_check->fields['is_inpatient']=='t' || $rs_check->fields['current_dept_nr']==26 || $rs_check->fields['current_dept_nr']==18)
      {
        if ($sex=="f")
        {
            $menus[$base->getLang('Ruang Bersalin VK')] = array('bersalin.png','?mod=patient_persalinan&page=bersalin&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
        }
        /*
        else
        {
            $alert = $base->getLang('Pasien pria tidak bisa memakai menu ini');
            $menus[$base->getLang('Ruang Bersalin VK')] = array('bersalin.png',"javascript:alert('{$alert}')");
        }
        */
      }
############################# All registration type
      $menus[$base->getLang('Uploaded images')] = array('uploaded_images.png','index.php?mod=uploaded_file&cmd=list_uploaded_file&page=upload&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      $menus[$base->getLang('ICD - ID')] = array('icd_pasien.png','?mod=patient_icd_soap_outpatient&temp_now=1&page=icd&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      $menus[$base->getLang('Notes')] = array('notes.png','?mod=patient_notes&page=notes&pid='.$pid.'&regpid='.$regpid.'&from=pasien&' . MYSID);
############################ Rawat inap
      if($rs_check->fields['is_inpatient']=='t' && $rs_check->fields['is_in_dept']=='t')
      {
        $menus[$base->getLang('Tagihan Pasien')] = array('bill.png','?mod=penata_rekening_frame&cmd=load_frame&pid='.$pid.'&regpid='.$regpid.'&' . MYSID);
      }
		}
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;	
  }/*}}}*/

    function patient_list_ops_select_diagnosa_2(&$base)/*{{{*/
    {    
		#$base->db->debug=true;	
	  $regpid = @intval($this->get_var('regpid'));
    $pid = @intval($this->get_var('pid'));
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		
		$rr=$this->get_var('rr');
		$alergi=$this->get_var('alergi');
		$obt_alergi=$this->get_var('obt_alergi');
		$temperature=$this->get_var('temperature');
		
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp', 120);
		$pr=$this->get_var('pr', 80);
		
		$textarea_2=$this->get_var('textarea_2');
		$height_2=$this->get_var('height_2');
		$weight=$this->get_var('weight');
		
		
		
	$d = new dateparse;
        $tpl = &$base->_get_tpl('laporan_dokter.html');
        $tpl->defineDynamicBlock('row');
	
	$tpl->defineDynamicBlock('row8');
  	
	$tpl->assign(array(
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'height_2'=>$height_2,
		'weight'=>$weight,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'rr'=>$rr,
		'temperature'=>$temperature,		
		'obt_alergi'=>$obt_alergi,
	));
		
		// Disabling page form
        $regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
        if ($regpid < $regpid_user) {
            $tpl->assign('DISABLE','onload="return disable_formSOAP(document.frm);"');
        } else {
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

				
					
        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
	
        $sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
        $rs = $base->dbquery($sql);
		
        $tpl->assign(array(
            'TITLE'         => $base->getLang('CATATAN PERKEMBANGAN'),
            'NO_REG'        => $base->getLang('No.Registrasi'),
            'NO_RM'         => $base->getLang('No. Rekam Medis'),
            'INFO'          => $base->getLang('Info Ruang Inap'),
            'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
            'TANGGAL'       => $base->getLang('Tanggal'),
			'Tanggal'		=> $base->getLang('Tanggal'),
            'WAKTU'         => $base->getLang('Waktu'),
            'CATATAN'       => $base->getLang('Catatan'),
            'NAMA_OBAT'     => $base->getLang('Nama Obat'),
            'DOKTER'        => $base->getLang('Dokter'),
            'TUTUP'         => $base->getLang('Tutup'),
            'SAVE'          => $base->getLang('Simpan'),
            'POLIKLINIK'    => $base->getLang('Poly/Unit Layanan'),
            'NAME_DOKTER'   => $rs->fields('nama_dokter'),
            'DOC_ID'        => $rs->fields('doctor_id'),
			'Consultation'=>$base->getlang('Consultation'),
			'Data_Subjektif'        			=> $base->getLang('Data Subjektif'),
            'Apa_yang_pasien_katakan_dengan_masalahnya'         => $base->getLang('Apa yang pasien katakan dengan masalahnya'),
            'Data_Objektif'          			=> $base->getLang('Data Objektif'),
			'Apa_yang_diamati_tentang_masalah_pasien'       	=> $base->getLang('Apa yang diamati tentang masalah pasien'),
            'Pengkajian_/_Analisa'     			=> $base->getLang('Pengkajian / Analisa'),
            'Keadaan_masalah'        			=> $base->getLang('Keadaan masalah'),
            'Rencana'         					=> $base->getLang('Rencana'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'Diagnosa Pengantar Konsul'=>$base->getlang('Diagnosa Pengantar Konsul'),
			'Tindakan'=>$base->getlang('Tindakan'),
			'No DTD'=>$base->getlang('No DTD'),
			'Tarif'=>$base->getlang('Tarif'),
			'Dokter_/_Perawat'=>$base->getlang('Dokter / Perawat'),
			'Kunjungan Ke -'	=>$base->getLang('Kunjungan Ke -'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'No. Daftar Terperinci'=>$base->getlang('No. Daftar Terperinci'),
			'Konsultasi'=>$base->getlang('Konsultasi'),
			'Laboratorium Order'=>$base->getlang('Laboratorium')." Order",
			'Radiologi_Order'=>$base->getlang('Radiologi')." Order",
			'Order_Fisioterapi'=>$base->getlang('Fisioterapi')." Order",
			'ICD - ID'=>$base->getlang('DRG ICD 10'),
            'Tujuan_dan_intervensi'          	=> $base->getLang('Tujuan dan intervensi'),
			'PENULISAN_RESEP_OBAT'          	=> $base->getLang('PENULISAN RESEP OBAT'),
			'Tampilkan_Edit_Gambar'          	=> $base->getLang('Tampilkan Edit Gambar'),
			'ICD_ENTRY'=>$base->getlang('ICD Entry'),
			'Patient\'s Visit List'=>$base->getlang('Patient\'s Visit List'),
			'regp_id'=>$regpid,
			'p_id'=>$pid,
			
        ));

        $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did=".$rs->fields['current_dept_nr'];
        $rsj = $base->dbquery($sqlj);

        $tpl->Assign(array(
            'SID'    => MYSID,
			'Kosultasi'	=> $base->getlang('Konsultasi'),
			'Kunjungan Ke'	=> $base->getlang('Kunjungan Ke -'),
            'DIMGID' => $rsj->fields['dimgid'],
            'SIMG'   => $rsj->getMenu2('dimgid',$rsj->fields['dimgid'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
        ));
	
        $sqldept = 'SELECT '.
                        'a.name_real, a.name_marga, a.name_family, a.sex, '.
                        'a.addr_str, a.kabupaten,a.date_birth,b.*, '.
                        "date_part('day',b.reg_date) as day, ".
                        "date_part('month',b.reg_date) as month, " .
                        "date_part('year',b.reg_date) as year, " .
                        '(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas, '.
                        '(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter, '.
                        'c.name_formal '.
                   'FROM person a,regpatient b, department c '.
                   'WHERE ' .
                        "b.regpid='{$regpid}' AND " .
                        'a.pid=b.pid AND ' .
                        'b.current_dept_nr = c.did ';

        $rsdept = $base->dbquery($sqldept);

        //pemilahan antara rawat jalan Poliklinik dengan IGD
        $vdid=$rsdept->fields['current_dept_nr'];
        $is_ugd=$base->dbgetOne("SELECT dept_code FROM department WHERE did=$vdid");
        if ($is_ugd == "ugd") {
            $unit="I.G.D";
        } else {
            $unit="".$base->getLang('POLIKLINIK')."";
        }
		$style = 'cols="80"';
    $row = '5';
		//case for poliklinik mata, current_dept_nr = 9
		if($rs->fields['current_dept_nr']==9)
		{
			$tombol_mata = '<input type="button" class="buttons" value="'.$base->getLang('Diagnosa').' O" onclick="NewWindow(\'?mod=patient_ops&cmd=select_o_mata&'.MYSID.'\',\'select_o_mata\',600,600,\'yes\');">';
			$tombol_mata .= '<input type="hidden" name="current_dept_nr" value="'.$rs->fields['current_dept_nr'].'">';
			$style = 'style ="font-family : courier;font-size: 12;" cols="80"';
      $row = '6';
		}
        $tpl->assign(array(
            'VNOREG'        => $this->get_medical_record_id($rs->fields('pid')),
            'NOREG'         => $this->get_admit_id($rs->fields('regpid')),
            'NAME_REAL'     => $rs->fields('name_real'),
            'NAME_FAMILY'   => $rs->fields['name_marga'],
            'VNORM'         => $rs->fields['pid'],
            'KELAS'         => $rs->fields['roomprefix'],
            'RUANG'         => $rs->fields['room_prefix'],
            'BED'           => $rs->fields['bed_prefix'],
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
            'REGPID'        => $rs->fields['regpid'],
            'PID'           => $rs->fields['pid'],
            'UNIT'          => $unit,
            'VPOLIKLINIK'   => $rsdept->fields['name_formal'],
			'BUTTON_MATA'	=> $tombol_mata,
			'VSTYLE'		=> $style,		
      		'VROW'      => $row,
        ));

   
        $warn_img = '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">';
        
		$tmp_did = @intval($vdid);
		$data = $this->_getAllDiagnosa_by_RM($base, $pid, $tmp_did, $regpid);
        $count_konsul = 0;
        $count_diag = 0;
		
		$show_next_break = 'f';
		$visit_for = -1;
        foreach ($data as $k=>$val) 
		{
			$show_next_break = 't';
            $data = $val['data'];
            if ($val['table'] == 'ops_diagnosa') 
			{				
                $count_diag++;
                $resep = $data['resep'] !='' ? '<u><b>'.$base->getLang('RESEP').' : </b></u><pre>'.$data['resep'].'</pre>' : '';
                $img = '<br><a '.
                            'href="?mod=applet_image_show&cmd=show_ops_image&'.
                            "odid={$data['odid']}&" . MYSID .'" '.
                            'onClick="NewWindow(this.href,\'image\',640,400,\'yes\');'.
                            'return false;\">[view image]'.
                        '</a>';
               // print $data['img'];
                $img = $data['img'] != '' ? $img : '';
				if($_SESSION['userdata']->is_admin=='t')
				{	
					$hapus = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
				}
				else
					$hapus = '';
				
				
				// ddn @ 04 apr 05
				if($val['data']['regpid'] == $regpid) $bgcolor = 'bgcolor="#C2C7C7"';
				else $bgcolor = 'bgcolor="#E0E0E0"';
				
				$tinggi_badan=(empty($data['height']))?'-':$data['height'];
				$berat_badan=(empty($data['weight']))?'-':$data['weight'];
				$bmi_8=(empty($data['bmi']))?'-':$data['bmi'];
				$bp_8=(empty($data['bp']))?'-':$data['bp'];
				$pr_8=(empty($data['pr']))?'-':$data['pr'];
				$rr2=(empty($data['rr']))?'-':$data['rr'];
				$temperature2=(empty($data['temperature']))?'-':$data['temperature'];
				$alergi2=(empty($data['alergi']))?'-':$data['alergi'];
				
				if($alergi2=="t")
					$alergi2="Yes"	;
				else
					$alergi2="No"	;
				
				
				
				$obt_alergi2=(empty($data['obt_alergi']))?'-':$data['obt_alergi'];
				$data_tgl = explode('-', $data['tanggal']);
				
				$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
				if($visit!=$visit_old) 
					$visit_for++;
				
				
				$visit_old = $visit;		
				
                $tpl->assignDynamic('row', array(
					'VBGCOLOR' => $bgcolor,
                    'DATE'     => $d->dbtstamp2string($data['tanggal']),
                    'TIME'     => $data['jam'],
                    'NOTE'     => nl2br(str_replace(" "," ",$data['diagnosa'])),
                    'RESEP'    => $resep,
					'H'		   => '&nbsp;<strong>Height : </strong>' . $tinggi_badan,
					'W'		   => '&nbsp;<strong>Weight : </strong>' . $berat_badan,
					'BMI'	   => '&nbsp;<strong>BMI    : </strong>' . $bmi_8,
					'BP'	   => '&nbsp;<strong>BP	    : </strong>' . $bp_8,
					'PR'	   => '&nbsp;<strong>PR		: </strong>' . $pr_8,
					'RR'	   => '&nbsp;<strong>RR		: </strong>' . $rr2,
					'TEMP'	   => '&nbsp;<strong>Tmp		: </strong>' . $temperature2,
					'ALRG'	   => '&nbsp;<strong>Alergi		: </strong>' . $alergi2,
					'OBTALRG'	   => '&nbsp;<strong>Obat Alergi	: </strong>' . $obt_alergi2,
                    'NAME_DOK' => $data['perawat'],
                    'OBAT'     => $data['obat'],
                    'CHECKED'  => ($data['is_cat']=='t') ? $warn_img:'',
                    'IMG'      => $img,
                    'ENTRY'    => $base->getLang('Entry To System:'),
					'VENTRY'   => $this->_get_doctor_name($base,$data['create_id']),
					'HAPUS'		=> $hapus,
                ));

                $tpl->parseConcatDynamic('row');
            } 
            
        }
		
		if(($visit_for==0) || ($visit_for==-1)) $visit_for = '-';
		$tpl->assign('NILAI', $visit_for);
      
        if ($count_diag == 0) 
            $tpl->assign('row', '');
       
	
	
	$is_break = @intval($this->get_var('is_break'));
	$vis_break = @intval($this->get_var('vis_break'));
	$is_done = @intval($this->get_var('is_done'));
	$bbreak = @intval($this->get_var('bbreak'));
	$dsid = @intval($this->get_var('dsid'));
	$doctor_id = @intval($this->get_var('doctor_id'));
					
	
			
	if($is_done==0)
		$is_done="t";
	
	if(empty($is_break))
		$is_break2="f";
		
	if($vis_break=='')
		$vis_break2=="t";
		
	if($bbreak=='')
		$bbreak2=="Break";
	
	
	
	$sqr="SELECT A.doctor_id FROM regpatient A WHERE A.regpid='$regpid'";
	$doc_id2=$base->dbGetOne($sqr);
	
	$tpl->assign('DOC_ID',$doc_id2);
		
	$week=date('w');
	$sqt="SELECT A.dsid FROM doctor_schedule A WHERE A.pid='$doc_id2' AND A.weekday='$week'";
	$dsid2=$base->dbGetOne($sqt);
	
	$tpl->assign(array(
			'BBREAK'		=>	$this->get_var('bbreak'),
			'IS_BREAK'		=>	$this->get_var('is_break'),
			'VIS_BREAK'		=>	$this->get_var('vis_break'),
			'IS_DONE'		=>	$this->get_var('show_next_break'),
			'DSID'			=>	$this->get_var('dsid'),
			'DOCTOR_ID'		=>	$this->get_var('doctor_id'),
			'bbreak'		=>	$this->get_var('bbreak'),
			'is_break'		=>	$this->get_var('is_break'),
			'vis_break'		=>	$this->get_var('vis_break'),
			'is_done'		=>	$this->get_var('show_next_break'),
			'dsid'			=>	$this->get_var('dsid'),
			'doctor_id'		=>	$this->get_var('doctor_id')
		));
		
	if($show_next_break=='t'){
		$btn1 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doctor_id."&tutup=1&dsid=".$dsid."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
		$btn2="<input type=\"button\" name=\"Button\" value=\"".$this->get_var('bbreak')."\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$this->get_var('bbreak')."&is_break=".$this->get_var('vis_break')."&dsid=".$dsid."&doctor_id=".$doctor_id."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";
		
	}
	else{
		$btn1="";
		$btn2="";
	}
	
	if($this->get_var('is_break')=='t')
	{		
		$tpl->assignDynamic('row8', array('NEXT'=>'',
			'BREAK'=>$btn2
			));
	}
	else
	{		
	
		$squel="SELECT A.odid FROM ops_diagnosa A WHERE A.regpid='$regpid' AND A.doctor_id='$doc_id2'";
		$rqu=$base->dbquery($squel);
		
		if($rqu->EOF)
		{
			$tpl->assignDynamic('row8',array(
				'NEXT'=>'',
				'BREAK'=>'',
				));
				
				
			$tpl->assign(array(
				'doctor_id' => $doc_id2,
				'vis_break' => $vis_break2,
				'bbreak'	=> $bbreak2,
				'is_break'	=> $is_break2,
				'dsid'		=> $dsid2,
				));	
		}
		else
		{
			$btn1_2 = "<input type=\"button\" name=\"Button\" value=\"Next\" onclick=\"window.location.replace(	'?mod=next_patient_queue&regpid=".$regpid."&doctor_id=".$doc_id2."&tutup=1&dsid=".$dsid2."&".MYSID."');\" class=\"buttons\" style=\"display:{none_next}\" />";
		
			$btn2_2="<input type=\"button\" name=\"Button\" value=\"Break\" onclick=\"window.location.replace('?mod=break_patient_queue&tutup=1&bbreak=".$bbreak2."&is_break=".$vis_break2."&dsid=".$dsid2."&doctor_id=".$doc_id2."&".SID."');\" style=\"display:{break_none}\" class=\"buttons\" />";		
				
			$tpl->assignDynamic('row8', array('NEXT'=>$btn1_2,
					'BREAK'=>$btn2_2
					));	
					
			$tpl->assign(array(
				'doctor_id' => $doc_id2,
				'vis_break' => $vis_break2,
				));
					
	
		}
	}		
	
		// next dan break
		if($show_next_break=='t') 
		{
			$sqp = "select a.doctor_id,a.dsid,is_done from regpatient a where a.regpid = " . $regpid;
			$rp = $base->dbQuery($sqp);
			$sqdwb = "select a.dwbid, a.is_break from doctor_work_begin a 
					where a.doc_id = ".@intval($rp->fields['doctor_id'])." and a.dsid = ".@intval($rp->fields['dsid'])." 
						and date(a.date_work) = '".date('Y-m-d')."'
					";
			$dw = $base->dbQuery($sqdwb);				
			if(!$dw->EOF) 
			{					
				if($dw->fields['is_break']=='t') {
					$is_break = 'f';
					$none_next = 'none';
					$none_break = '';
					$status_break = 'UNBREAK';
					if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
				} else {
					$is_break = 't';
					$none_next = '';
					$none_break = '';
					$status_break = 'BREAK';
					
					if($rp->fields['is_done']=='t') $none_next = $none_break = 'none';
					else $none_next = $none_break = '';
				}
			} 
			else 
			{
				$none_next = $none_break = 'none';
			}
		} 
		else 
		{
			$none_next = $none_break = 'none';
		}
				
		$tpl->assign(array(
				'regpid'		=>	$regpid,
				'doc_id'		=>	@intval($rp->fields['doctor_id']),
				'dsid'			=>	@intval($rp->fields['dsid']),
				'is_break'		=>	$is_break,
				'none_next'		=>	$none_next,
				'none_break'	=>	$none_break,
				'Break'			=>	$status_break,
			));
				
        $this->tpl = &$tpl;

    }/*}}}*/

	
	function sub_patient_list_ops_delete_diagnosa($base)
	{
		return $this->patient_list_ops_delete_diagnosa(&$base);
	}	
	
	/**
	 * delete_diagnosa
	 * @only superAdmin can enter this function
	 *
	 * ddn .... 21 mar 05
	 */
	function patient_list_ops_delete_diagnosa(&$base) /* {{{ */
	{
		//die('cekicep');
        $regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$odid = @intval($this->get_var('odid'));
		$sql = "delete from ops_diagnosa where odid=".$odid;
		$ok  = $base->dbQuery($sql);
		if(!$ok)
		{
			echo "<script language='javascript'>window.alert('Delete Failed');</script>";
		}
		
        //edit by icep 300412
        die("<script language='javascript'>document.location='?mod=soap_bar_outpatient&regpid=".$regpid."&pid=".$pid."&".MYSID."';</script>");
	} /* }}} */

    // }}}
    // {{{ _getAllDiagnosa()
    

    /**
     * Get all diagnosa records.
     *
     * @param object $base An instance of Base object.
     * @param int $regpid Patient's registration id.
     *
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/14 15:17:49
     */
    function _getAllDiagnosa(&$base, $regpid)/*{{{*/
    {
        $retval = array();
        $tmp = array();
        $tmpdata = array();

        // Get all SOAP type diagnosa.
        $sql = "SELECT regpid, diag_date, to_char(diag_date,'HH24:MI') as jam, " .
                "to_char(diag_date,'YYYY-MM-dd') as tanggal, doctor_id, ".
                'diagnosa, is_cat,img,odid,resep,create_id, '.
                '(SELECT login_name FROM web_users a '.
                'WHERE a.pid = ops_diagnosa.create_id) AS entry_by '.
                "FROM ops_diagnosa WHERE regpid='{$regpid}' and is_perawat='f'";

        $res = $base->dbQuery($sql);
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['diag_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'ops_diagnosa',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Get all Konsultasi type diagnosa.
        $sql = 'SELECT order_konsul.*, '.
                    "to_char(order_konsul.konsul_date, 'HH24:MI') AS konsul_jam, ".
                    "to_char(order_konsul.konsul_date, 'YYYY-MM-dd') AS konsul_hari, ".
                    "to_char(order_konsul.finished_date, 'HH24:MI') AS finished_jam, ".
                    "to_char(order_konsul.finished_date, 'YYYY-MM-dd') AS finished_hari, ".
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.from_doctor_id) AS from_doctor, '.
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.to_doctor_id) AS to_doctor, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.create_id) AS create_by, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.modify_id) AS modify_by '.
               'FROM order_konsul '.
               "WHERE regpid={$regpid} AND order_konsul.is_finished='t'";
        $rr = $res = $base->dbQuery($sql);
		
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['finished_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'order_konsul',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Sorting temporary array values.
        natsort($tmp);
        $tmp = array_keys($tmp);

        // Sorting data.
        $data = array();
        foreach ($tmp as $k=>$key) {
            $data[] = $tmpdata[$key];
        }
        return $data;
    }/*}}}*/

    function _getAllDiagnosa_by_RM(&$base, $pid, $did, $regpid='', $all='',$is_discharged,$curr_doc_id)/*{{{*/
    {
        $retval = array();
        $tmp = array();
        $tmpdata = array();
        // Get all SOAP type diagnosa.
        $sql = "SELECT a.height,a.weight,a.bmi,a.bp,a.pr,a.rr,a.temperature
		, a.head_circumference,a.alergi,a.obt_alergi,a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam, " .
                "to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, ".
                'a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id, '.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.create_id) AS entry_by '.
		',(SELECT d.name_short FROM department d WHERE d.did=b.current_dept_nr) AS department'.
		', TO_CHAR(a.first_date_haid,\'DD-MM-YYYY\') as first_date, TO_CHAR(a.last_date_haid,\'DD-MM-YYYY\') as last_date, a.umur ' .
                'FROM ops_diagnosa a,regpatient b '.
		"WHERE a.regpid=b.regpid AND b.pid='{$pid}'
			AND a.is_perawat='f'";
	//Rio [Thu Jan 14 16:33:18 WIT 2010], Jika bukan admin,maka munculkan yang hanya di entry sama org bersangkutan, atau dokter bersangkutan, atau pasien tersebut sedang teregistrasi ke dokter tersebut.
	if($_SESSION['userdata']->pid!=1)
	{
		if($is_discharged=='f'&& $curr_doc_id==$_SESSION['userdata']->pid)
		{
			$sql.="";
		}
		else
		{
			#$sql .="AND (a.create_id={$_SESSION['userdata']->pid} OR a.doctor_id={$_SESSION['userdata']->pid})"; # permintaan khusus sekali kedoya banget pisan :> hayang ditutup
			$sql.="";
		}
	}
	//Rio [Wed Jan 13 16:33:18 WIT 2010], Kondisi jika di klik all result untuk menampilkan semua data
	if($all==1)
	{
	}
	else
	{	
		//Rio : Jika ada did
		if($did !='')
		{
		$sql.="AND b.current_dept_nr={$did}";	
		}
        	//pau: test, kalo ada regpid
        	if ($regpid != '')
        	{
          	$sql .= " AND b.regpid=$regpid";
        	}
	}
//RIOOO
//echo '<pre>'.$sql.'</pre>';
        $res = $base->dbQuery($sql);
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['diag_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'ops_diagnosa',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Get all Konsultasi type diagnosa.
        $sql = 'SELECT order_konsul.*, '.
                    "to_char(order_konsul.konsul_date, 'HH24:MI') AS konsul_jam, ".
                    "to_char(order_konsul.konsul_date, 'YYYY-MM-dd') AS konsul_hari, ".
                    "to_char(order_konsul.finished_date, 'HH24:MI') AS finished_jam, ".
                    "to_char(order_konsul.finished_date, 'YYYY-MM-dd') AS finished_hari, ".
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.from_doctor_id) AS from_doctor, '.
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.to_doctor_id) AS to_doctor, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.create_id) AS create_by, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.modify_id) AS modify_by '.
               'FROM order_konsul '.
               "WHERE regpid={$regpid} AND order_konsul.is_finished='t'";
		//echo '<pre>'.$sql.'</pre>';
        $rr = $res = $base->dbQuery($sql);
		
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['finished_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'order_konsul',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Sorting temporary array values.
        natsort($tmp);
        $tmp = array_keys($tmp);

        // Sorting data.
        $data = array();
        foreach ($tmp as $k=>$key) {
            $data[] = $tmpdata[$key];
        }
        return $data;
    }/*}}}*/

    // }}}

    // {{{ sub_patient_diagnosa_add()

    /**
     * Tambah diagnosa pasien.
     *
     * <pre>
     * CHANGELOG:
     * = 2005/02/24 11:33:35 Fixed bugs, salah masukkan data doctor_id.
     *
     * </pre>
     *
     * @todo fixed bugs, due image data not inserted to database table.
     */
    function sub_patient_diagnosa_add($base)/*{{{*/
    {
		//$base->db->debug = true;
		
		loadclass('modules.draw_applet');
		$doctor_id = $this->get_var('doctor_id');
	
		//print $doctor_id;
		
		#die('<br>test');
	$dsid = $this->get_var('dsid');
	$tutup = $this->get_var('tutup');
	$is_break = $this->get_var('is_break');  	
	$bbreak = $this->get_var('bbreak');  	
	$is_done = $this->get_var('is_done');  	
	$rr = $this->get_var('rr');  	
	$temperature = $this->get_var('temperature');  	
	$alergi = $this->get_var('alergi');  	
	$obt_alergi = $this->get_var('obt_alergi');  
	$first_date_haid = $this->get_var('first_date_haid');  	
	$last_date_haid = $this->get_var('last_date_haid');
	$page = $this->get_var('page');
	$vis_break = $this->get_var('vis_break');  
		if($this->P['current_dept_nr']==9)
		{
			$this->P['diagnosa_o'] = "<font face=\"courier\">".str_replace(" ","&nbsp;",$this->P['diagnosa_o'])."</font>";
		}
        $diagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->P['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->P['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->P['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->P['diagnosa_p'].'</td></tr></table>';

        $resep=$this->P['resep'];
		
			$textarea_2=$this->get_var('textarea_2');
    		$dimgid = $this->get_var('dimgid',-1);
    		$w = $this->get_var('w',500);
    		$h = $this->get_var('h',550);
    		$dt = $this->get_var('data');
    		$dimgid = $this->get_var('dimgid',-1);
			$tanggal_2=$this->get_var('tanggal');
			$jam_2=$this->get_var('jam');
			$height=$this->get_var('height_2');
			$weight=$this->get_var('weight');
			$bmi=$this->get_var('bmi');
			$bp=$this->get_var('bp');
			$pr=$this->get_var('pr');
			$genid=$this->get_var('genid',-1);
			$date_new=$tanggal_2 . $jam;
		
		// TODO: dt is empty!
        //modify icep 030912
        //$data1 = draw_applet::sub_get_ops_image($base,$w,$h,$dimgid,$dt);
        $dt2 = $this->get_var('imagenya');//die($dt2);
        $data1 = draw_applet::sub_get_ops_image($base,$w,$h,$dimgid,$dt2);

        // kondisi jika tidak ada id dokter (pasien ODC)
        if($this->P['doctor_id'] == '')
        {
            $doctor_id = $_SESSION['userdata']->pid;
        }
        else
        {
            $doctor_id = $this->P['doctor_id'];
        }

        $datenow = date('Y-m-d H:i:s', time());
        $record = array();
        $record['regpid'] = $this->Q['regpid'];
        //$record['doctor_id'] = $this->P['doctor_id'];
        $record['doctor_id'] = $doctor_id;
        $record['diagnosa'] = $diagnosa;
        $record['diag_date'] = $datenow;
        $record['referrer_diag_date'] = $datenow;
        $record['modify_id'] = $_SESSION['userdata']->pid;
        $record['create_id'] = $_SESSION['userdata']->pid;
        $record['is_cat'] = $this->P['is_cat'];
        $record['img'] = $data1;
        $record['rr'] = $rr;
        $record['temperature'] = $temperature;
        $record['alergi'] = ($alergi=='') ? 'f' : $alergi;
        $record['obt_alergi'] = $obt_alergi;
        //$record['resep'] = $resep;
        
		$record['resep'] = $textarea_2;
        
		$record['status_resep'] = 'f';
		
		$record['bmi']=$bmi;
		$record['height']=$height;
		$record['bp']=$bp;
		$record['pr']=$pr;
		$record['weight']=$weight;
		$record['head_circumference'] = $this->get_var('head_circumference');
		$record['first_date_haid']=$first_date_haid;
		$record['last_date_haid']=$last_date_haid;
		$record['umur']=$base->dbGetOne('SELECT AGE(date_birth) FROM person WHERE pid=(SELECT DISTINCT pid FROM regpatient WHERE regpid='.$this->Q['regpid'].')');
		
		// ================= BEGIN BATAS BARU ================== //
		
			$data['weight']=$weight;
			$data['height']=$height;
			$data['bmi']=$bmi;
			$data['bp']=$bp;
			$data['pr']=$pr;
			$data['rr'] = $rr;
			$data['temperatur'] = $temperature;
			$data['head_circumference'] = $this->get_var('head_circumference');
			$data['alergi'] = ($alergi=='') ? 'f' : $alergi;
			$data['obt_alergi'] = $obt_alergi;
			$data['regpid']=$regpid;
			$data['create_id']=$_SESSION['userdata']->login_id;
			
			$base->db->beginTrans();
			if($genid==-1)
			{
			// ADD
				$sql="SELECT * FROM general WHERE 1=2";
				$hasil=$base->dbquery($sql);
				
				$sq = $base->db->getInsertSQL($hasil,$data);
				$ok = $base->dbquery($sq);			
			}
			else
			{
				$sqc = "SELECT * FROM general WHERE genid='$genid'";
				$rc = $base->dbquery($sqc);
				
				$sq = $base->db->getUpdateSQL($rc,$data);
				$ok = $base->dbquery($sq);	
			}			
		
		// ================ END BATAS BARU ================== //
		
			if($textarea_2!='')
			{
				$reco['regpid']			= $this->Q['regpid'];
				$reco['pid']				= $this->Q['pid'];
				$reco['src']				= 'Dokter';
				$reco['description']= 'Resep Dokter';
				$reco['create_id']	= $_SESSION['userdata']->pid;
				$reco['modify_id']	= $_SESSION['userdata']->pid;
				$sql = "SELECT * FROM note_patient WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$reco);
				$ok = $base->dbQuery($sqli);
			}

        if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
        {
      /*      die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=patient_ops&cmd=select_diagnosa&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
*/        }else{
			//$base->db->debug = true;
	    $newodid = $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
			$record['odid'] = $newodid;		  
            $sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            $rs = $base->dbquery($sql);
            $newsql = $base->db->getInsertSQL($rs,$record);
            $ok = $base->dbquery($newsql);			
        }
        
		/*
			$tpl->assign('VAR_O',"window.opener['frm_konsultasi'].location.replace('?mod=konsultasi_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
		
				
		*/	
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die();
		}
		
		if(!$ok)
			$base->db->rollBackTrans();
		else
{
			$base->db->commitTrans();
			$this->_update_soap_file($base, $this->Q['regpid'], $newodid);	
}	
			$this->sub_soap_bar_outpatient($base);
		
		//die('cek');
		die("<script language='javascript'>document.location='?mod=soap_bar_outpatient&regpid=".$this->Q['regpid']."&pid=".$this->Q['pid']."&".MYSID."';</script>");
	
		/*
		
		die("<script language=\"javascript\">alert('".$base->getLang('Data sudah disimpan')."'); 
        window.location.replace('?mod=patient_ops&cmd=select_diagnosa&pid=".$pid."&regpid=".$regpid."&doctor_id=".$doctor_id."&dsid=".$dsid."&bbreak=".$bbreak."&is_done=".$is_done."&vis_break=".$vis_break."&is_break=".$is_break."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		
		
		die("<script language=\"javascript\">alert('".$base->getLang('Data sudah disimpan')."'); 
        window.opener['frm_soap'].location.reload('?mod=soap_bar_outpatient&doctor_id=".$doctor_id."&dsid=".$dsid."&bbreak=".$bbreak."&is_done=".$is_done."&vis_break=".$vis_break."&is_break=".$is_break."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		
		
		
		
		
		die("<script language=\"javascript\">alert('".$base->getLang('Data sudah disimpan')."'); 
        window.location.replace('?mod=patient_ops&cmd=select_diagnosa&doctor_id=".$doctor_id."&dsid=".$dsid."&bbreak=".$bbreak."&is_done=".$is_done."&vis_break=".$vis_break."&is_break=".$is_break."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		
		*/
		
		/*die("<script language=\"javascript\">alert('".$base->getLang('Data sudah disimpan')."'); window.close();</script>");*/
    }
	
  /*}}}*/

    //============LINK DARI OPS MENU===========

    function sub_patient_list_ops($base)/*{{{*/
    {
        //cari apakah fungsi tersedia di class ini // T3ST				
				if (method_exists($this,"sub_patient_list_ops_{$this->Q['cmd']}"))
				{
					$func = "sub_patient_list_ops_{$this->Q['cmd']}";
					$this->$func($base);
				}
        else
        {
            $this->tpl = $base->getMessagePage($base->getLang('Fungsi tidak tersedia.'));
            return;
        }
    }/*}}}*/

    //============REPORT2 LINK DARI OPS MENU===========

    function sub_patient_rep_rrpp_old_yahya($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_rep_rrpp.html');

        $rrppid = $this->get_var('rrppid');
                            //c.name_real,AGE(c.date_birth) as umurp,
        $sql = "SELECT
            b.current_bed_nr,b.reg_date,b.discharge_date,
            b.rdid,b.referrer_dr,b.referrer_name,b.referrer_address,b.referrer_internal_dr,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.ethnic_orig,c.religion,
            c.name_real||' '||coalesce(c.name_marga,'') as name_real,
            AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            f.*,
            (SELECT h.short_id || ' ' || g.name_real || ' ' || h.ir_code
            FROM person g,emp h WHERE g.is_doctor='t' AND g.pid=h.pid AND g.pid=b.doctor_id) AS DOCTOR,
            (SELECT data FROM configs WHERE confname='company_address') AS VOADDR,
            (SELECT data FROM configs WHERE confname='company_phone') AS VTELP,
            (SELECT data FROM configs WHERE confname='company_name') AS VCOMPNAME,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c,ops_rrpp f
            WHERE
             f.rrppid='{$rrppid}' AND b.pid=c.pid AND f.regpid=b.regpid";
//die($sql);
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage('no report');
            return;
        }

        foreach ($rs->fields as $k=>$v)
        {
            $tpl->Assign(strtoupper($k),nl2br(htmlentities($v)));
        }

        $alm_bmc = "<b>".$rs->fields['vcompname']."</b><br>".$rs->fields['voaddr']."<br>".$rs->fields['vtelp'];
                $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
                if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
                if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')       {
                       $addr_pengirim = "";
                }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                                $addr_pengirim =$alm_bmc;
                }else{
                $addr_pengirim = $rs->fields['referrer_address'];
                }

				$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
				$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
				$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
				$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
				$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
				$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
				$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

        $tpl->assign(array(
						'VLOGO' => $vlogo,
						'VCOMPANY' => $vcompanyname,
						'VADDRESS' => $vcompanyaddress,
						'VPHONE' => $vcompanyphone,
						'VFAX' => $vcompanyfax,
						'VCITY' => $vcompanycity,
						'VPROV' => $vcompanyprovinsi,
				));
				
        $tpl->assign(array(
            'PENGIRIM'     => $pengirim,
            'ALM_PENGIRIM'     => $addr_pengirim,
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'UMUR'    => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
						'REGPID'  => $rs->fields['regpid'],
						'PID'     => $rs->fields['pid'],
						'RRPPID'  => $rs->fields['rrppid'],
						'RINGKASAN_RIWAYAT_PASIEN_PULANG'=>$base->getLang('Ringkasan Riwayat Pasien'),
						'RESUME_MEDIS'=>$base->getLang('RESUME MEDIS'),
						'Nama Lengkap'=>$base->getLang('Nama lengkap'),
						'Umur'		=>$base->getLang('Umur'),
						'Jenis Kelamin'=>$base->getLang('Jenis kelamin'),
						'Suku Bangsa'	=>$base->getLang('Suku'),
						'Agama' =>$base->getLang('Agama'),
						'Pengirim'=>$base->getLang('Perujuk'),
						'Alamat' =>$base->getLang('Alamat'),
						'No. Rekam Medis' =>$base->getLang('No. Rekam Medis'),
						'Ru/Lantai' =>$base->getLang('Ruang/Lantai'),
						'Tgl. Masuk'=>$base->getLang('tanggal masuk'),
						'Tgl. Keluar'=>$base->getLang('tanggal keluar'),
						'Dokter Perawat'=>$base->getLang('dokter perawat'),
						'Pembedahan'=>$base->getLang('Pembedahan'),
						'Laboratorium' =>$base->getLang('Laboratorium'),
						'Radiologi' =>$base->getLang('Radiologi'),
						'Riwayat Penyakit' =>$base->getLang('Riwayat Penyakit'),
						'Konsultasi'		=>$base->getLang('konsultasi'),
						'Diagnosa_Akhir' =>$base->getLang('Diagnosa Akhir'),
						'Pemeriksaan_Fisik' =>$base->getLang('Pemeriksaan Fisik'),
            ));

        $this->tpl = $tpl;
    }/*}}}*/
		
		function sub_patient_rep_rrpp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_rep_rrpp.html');
        
        $rrppid = $this->get_var('rrppid');
                            //c.name_real,AGE(c.date_birth) as umurp,
        $sql = "SELECT  b.referrer_notes,c.addr_str1,b.current_bed_nr,b.reg_date,b.discharge_date,
                        b.rdid,b.referrer_dr,b.referrer_name,b.referrer_address,b.referrer_internal_dr,
                        b.doctor_id AS regdoctor_id,b.pid,
                        c.sex,c.addr_str,c.ethnic_orig,c.religion,
                        c.name_real||' '||coalesce(c.name_marga,'') as name_real,
                        AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
                        f.*,
                        (SELECT h.short_id || ' ' || g.name_real || ' ' || h.ir_code
                        FROM person g,emp h WHERE g.is_doctor='t' AND g.pid=h.pid AND g.pid=b.doctor_id) AS DOCTOR,
                        (SELECT data FROM configs WHERE confname='company_address') AS VOADDR,
                        (SELECT data FROM configs WHERE confname='company_phone') AS VTELP,
                        (SELECT data FROM configs WHERE confname='company_name') AS VCOMPNAME,
                        (SELECT d.room_prefix||' '||d.room_nr
                         FROM hotel_room d,hotel_bed e
                         WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room,
                         x.ifirm_name, b.keadaan_keluar  
            FROM regpatient b LEFT JOIN insurance_firm x ON b.ifirm_id = x.ifirm_id 
                 ,person c,ops_rrpp f
            WHERE
             f.rrppid='{$rrppid}' AND b.pid=c.pid AND f.regpid=b.regpid";
						// echo "<pre>$sql</pre>";
//die($sql);
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage('no report');
            return;
        }

        foreach ($rs->fields as $k=>$v)
        {

//						 $tpl->Assign(strtoupper($k),nl2br(htmlentities($v)));
						 $tpl->Assign(strtoupper($k),$v);
        }
        //keadaan pulang
        $carakel = $rs->fields['cara_keluar'];
        if($carakel=="1"){
            $kplg = 'Sembuh';
        }else if($carakel=="2"){
            $kplg = 'Belum Sembuh (Membaik)';
        }else if($carakel=="3"){
            $kplg = 'Belum Sembuh (Memburuk)';
        }else if($carakel=="4"){
            $kplg = 'Mati > 48 jam';
        }else if($carakel=="5"){
            $kplg = 'Mati < 48 jam';
        }else{
            $kplg = '-';
        }
        
        $alm_bmc = "<b>".$rs->fields['vcompname']."</b><br>".$rs->fields['voaddr']."<br>".$rs->fields['vtelp'];
                $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
                if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
                if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')       {
                       $addr_pengirim = "";
                }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                                $addr_pengirim =$alm_bmc;
                }else{
                $addr_pengirim = $rs->fields['referrer_address'];
                }

				$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
				$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
				$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
				$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
				$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
				$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
				$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
        
        $tpl->assign(array(
        'VLOGO' => $vlogo,
        'VCOMPANY' => $vcompanyname,
        'VADDRESS' => $vcompanyaddress,
        'VPHONE' => $vcompanyphone,
        'VFAX' => $vcompanyfax,
        'VCITY' => $vcompanycity,
        'VPROV' => $vcompanyprovinsi,
        ));
        
         $diagnosa = '';
        $sqlx = "SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan
                FROM patient_icd a
                     left join icd10 b on (a.icdid=b.icdid)
                     left join icd_diagnosa c on (c.icddid=b.icddid)
                     left join regpatient d on a.regpid = d.regpid
                WHERE a.regpid = ".$rs->fields['regpid']." ORDER BY lower(b.kode), lower(b.nama)";
        $rsx = $base->dbquery($sqlx);
        while (!$rsx->EOF)
		{
		  $diagnosa .= $rsx->fields['nama']."<br />";
          $rsx->moveNext();
        }
        
        $tpl->assign(array(
        'XDIAG' => $diagnosa,
        'VPENJAMIN' => ($rs->fields['ifirm_name']=="")? 'Umum' : $rs->fields['ifirm_name'],
        
        'PENGIRIM'     => $pengirim,
        'ALM_PENGIRIM'     => $rs->fields['addr_str1'],
        'VNOW'     => date('d M Y'),
        'VJK'     => ucfirst($this->get_sex($rs->fields['sex'])),
        'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
        'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
        'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
        'UMUR'    => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
        
        'VDIAGAWAL'  => $rs->fields['referrer_notes'],
                
        'REGPID'  => $rs->fields['regpid'],
        'PID'     => $rs->fields['pid'],
        'RRPPID'  => $rs->fields['rrppid'],
        'KPLG'      => $kplg,
        
        'RINGKASAN_RIWAYAT_PASIEN_PULANG'=>$base->getLang('Ringkasan Riwayat Pasien'),
        'RESUME_MEDIS'=>$base->getLang('RESUME MEDIS'),
        'Nama Lengkap'=>$base->getLang('Nama lengkap'),
        'Umur'		=>$base->getLang('Umur'),
        'Jenis Kelamin'=>$base->getLang('Jenis Kelamin'),
        'Suku Bangsa'	=>$base->getLang('Suku'),
        'Agama' =>$base->getLang('Agama'),
        'Pengirim'=>$base->getLang('Perujuk'),
        'Alamat' =>$base->getLang('Alamat'),
        'No. Rekam Medis' =>$base->getLang('No. Rekam Medis'),
        'Ru/Lantai' =>$base->getLang('Ruang/Lantai'),
        'Tgl. Masuk'=>$base->getLang('Tanggal Masuk'),
        'Tgl. Keluar'=>$base->getLang('Tanggal Keluar'),
        'Dokter Perawat'=>$base->getLang('Dokter Perawat'),
        'Pembedahan'=>$base->getLang('Pembedahan'),
        'Pengobatan'=>$base->getLang('Pengobatan'),
        'Tindakan_Yang_Dilakukan'=>$base->getLang('Tindakan Yang Dilakukan'),
        'Laboratorium' =>$base->getLang('Laboratorium'),
        'Radiologi' =>$base->getLang('Radiologi'),
        'Riwayat Penyakit' =>$base->getLang('Riwayat Penyakit'),
        'Konsultasi'		=>$base->getLang('konsultasi'),
        'Diagnosa_Akhir' =>$base->getLang('Diagnosa Akhir'),
        'Pemeriksaan_Fisik' =>$base->getLang('Pemeriksaan Fisik'),
        ));

        $this->tpl = $tpl;
    }/*}}}*/

    //===============private===============

  /** select mau add atau preview rrpp */
  function sub_patient_list_ops_select_r2pp($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    $rrppid = $base->dbgetOne("SELECT rrppid FROM ops_rrpp WHERE regpid='$regpid'");
    if ($rrppid == '') $this->patient_list_ops_add_r2pp($base);
    else
    {
      $this->Q['rrppid'] = $rrppid;
      $this->patient_list_ops_view_r2pp($base);
    }
  }/*}}}*/

    /** list R2PP */
    function patient_list_ops_r2pp($base)/*{{{*/
    {
        $tpl =& $this->_get_ops_list_tpl($base);

        //1 record untuk 1 kunjungan
        $tpl->defineDynamicBlock('tambah');
        $tpl->assign('tambah','');

        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');

        $norm = $this->get_medical_record_id($pid);

        $sql = "SELECT
                            a.regpid,a.reg_date,a.discharge_date,a.is_discharged,a.pid,
                            b.rrppid
                        FROM regpatient a LEFT JOIN ops_rrpp b ON a.regpid=b.regpid
                        WHERE a.pid='{$pid}' AND a.parent_regpid IS NULL
                        ORDER BY a.regpid";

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

        $tpl->Assign(array(
                    'PID'    => $pid,
                    'REGPID' => $regpid,
                    'JUDUL'  => $base->getLang('LIST RINGKASAN RIWAYAT PASIEN PULANG') ." - {$norm}",
                    'ADD'    => ' ' . $base->getLang('Tambah') . ' ',
                    'CLOSE'  => ' ' . $base->getLang('Tutup') .' ',
                    'ICON'   => 'patient_report.gif'
                    ));

        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }

        while (!$rs->EOF)
        {
            if ($rs->fields['rrppid'] == '') //blm dibuat
            {
                $vrep = "[".$base->getLang('Buat Laporan')."]";
                $cmd  = "add_r2pp";
                $oc = "";
            }
            else
            {
                $vrep = "[".$base->getLang('Lihat Laporan')."]";
                $cmd  = "view_r2pp&rrppid={$rs->fields['rrppid']}";
                $oc ="popFullScreen('?mod=patient_rep_rrpp&rrppid={$rs->fields['rrppid']}&".MYSID."');return false;";
            }
            $tpl->assignDynamic('row', array(
                'NOREG'   => 'No. Reg: &nbsp;' . $this->get_admit_id($rs->fields['regpid']),
                'ONCLICK' => $oc,
                'CMD'     => $cmd,
                'REGPID'  => $rs->fields['regpid'] . '&' . MYSID,
                'VREP'    => $vrep
                ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
        $this->tpl = $tpl;
    }/*}}}*/

    /** add R2PP */
    function patient_list_ops_add_r2pp_old_yahya($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        //$rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);
        //if ($rs->fields['pengirim'])
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$this->P['pengirim'].'">';
        //}
        //else
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$rs->fields['referrer_dr'].'">';
        //}
        //$alm_bmc = "Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
		$alm_bmc = $base->dbGetOne('select data from configs where confname=\'company_address\'').' Phone/Fax : '.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
        $rs2 = $base->dbquery($sql2);

        $tpl->Assign(array(
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,
			'RESUME_MEDIS'=>$base->getLang('resume medis'),
			'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
			'Umur'			=>$base->getLang('Umur'),
			'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
			'Suku_Bangsa'	=>$base->getLang('Suku'),
			'Agama'			=>$base->getLang('Agama'),
			'Pengirim'		=>$base->getLang('Perujuk'),
			'Alamat'		=>$base->getLang('Alamat'),
			'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
			'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
			'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
			'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
			//'Dokter_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getLang('Dokter RS IBU DAN ANAK BRAWIJAYA'),
			'Diagnosa_Akhir'=>$base->getLang('Diagnosa akhir'),
			'Pemeriksaan_Fisik'=>$base->getLang('pemeriksaan fisik'),
			'Pembedahan'	=>$base->getLang('pembedahan'),
			'Laboratorium'	=>$base->getLang('laboratorium'),
			'Radiologi'		=>$base->getLang('radiologi'),
			'Riwayat_Penyakit'=>$base->getLang('riwayat penyakit'),
			'Konsultasi'	=>$base->getLang('konsultasi'),
			'Simpan'		=>$base->getLang('simpan'),
			'Tutup'			=>$base->getLang('tutup'),
			'Lihat_Catatan_Perkembangan'=>$base->getLang('lihat catatan perkembangan'),
            ));
			$this->info_rs($base, $tpl);

        //laboratorium
        $str_lab = '';
        $sql = "SELECT a.*,d.lpname,c.result 
                FROM laboratory_order_chem a,
                    regpatient b,laboratory_order_chem_detail c,
                    laboratory_param d
                WHERE b.regpid=$regpid 
                    AND b.regpid=a.regpid 
                    AND a.locid=c.locid 
                    AND c.lpid=d.lpid 
                    AND d.is_test='t' 
                    AND c.result<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_lab = ''.$base->getLang('Pemeriksaan Laboratorium').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_lab.='- '.trim($rs->fields['lpname']).' = '.$rs->fields['result'].''.chr(13);
            $rs->MoveNext();
        }
        //utk radiologi
        $str_rad = '';
        $sql = "SELECT a.diagnosa,b.jenis_periksa FROM radiologi_order a,radiologi_setup b WHERE a.regpid=$regpid AND a.rsid=b.rsid AND a.diagnosa<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_rad = ''.$base->getLang('Pemeriksaan Radiologi').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_rad.='- '.trim($rs->fields['jenis_periksa']).' = '.$rs->fields['diagnosa'].''.chr(13);
            $rs->MoveNext();
        }
        //utk diag
        $str_diag = '';
        $sql = "SELECT a.status,b.nama FROM patient_icd a,icd10 b WHERE a.regpid=$regpid AND a.icdid=b.icdid";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_diag = ''.$base->getLang('Diagnosa ICD-10').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_diag.='- '.trim($rs->fields['nama']).' = '.$rs->fields['status'].chr(13);
            $rs->MoveNext();
        }
        //utk pembedahan
        $str_pembedahan = '';
        $sql = "SELECT a.log_operasi,a.tgl_operasi,a.tgl_selesai,b.tdkname FROM or_order a,or_tindakan b WHERE a.regpid=$regpid AND a.log_operasi<>'' AND a.otdkid=b.otdkid";
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
            $str_pembedahan.='- '.trim($rs->fields['tdkname']).' : '.$rs->fields['log_operasi'].chr(13);
            $rs->MoveNext();
        }
        $tpl->Assign(array(
            'DIAG'  => ($str_diag!='')?trim($str_diag):(htmlentities($this->P['diag'])),
            'ANAMNESA'          => htmlentities($this->P['anamnesa']),
            'KEADAAN'               => htmlentities($this->P['keadaan']),
            'FARING'                => htmlentities($this->P['faring']),
            'CARDIO'                => htmlentities($this->P['cardio']),
            'PULMO'                 => htmlentities($this->P['pulmo']),
            'ABDOMEN'               => htmlentities($this->P['abdomen']),
            'EXTREMITAS'        => htmlentities($this->P['extremitas']),
            'PEMBEDAHAN'        => ($str_pembedahan!='')?trim($str_pembedahan):(htmlentities($this->P['pembedahan'])),
            'LAB'                       => ($str_lab!='')?trim($str_lab):(htmlentities($this->P['lab'])),
            'RADIOLOGI'         => ($str_rad!='')?trim($str_rad):(htmlentities($this->P['radiologi'])),
            'TERAPI'                => htmlentities($this->P['terapi']),
            'KONSULTASI'        => htmlentities($this->P['konsultasi']),
            'FOLLOWUP'          => htmlentities($this->P['followup']),
			'RIWAYAT'          => htmlentities($this->P['riwayat'])
                    ));


        $this->tpl = $tpl;
    }/*}}}*/
		
		function patient_list_ops_add_r2pp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        //$rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT b.referrer_notes,
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);
        //if ($rs->fields['pengirim'])
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$this->P['pengirim'].'">';
        //}
        //else
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$rs->fields['referrer_dr'].'">';
        //}
        //$alm_bmc = "Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
		$alm_bmc = $base->dbGetOne('select data from configs where confname=\'company_address\'').' Phone/Fax : '.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
        $rs2 = $base->dbquery($sql2);
        
        
        $tpl->Assign(array(
            'VDIAGAWAL'  => $rs->fields['referrer_notes'],
            
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,
			'RESUME_MEDIS'=>$base->getLang('resume medis'),
			'Nama_Lengkap'=>$base->getLang('Nama lengkap'),
			'Umur'			=>$base->getLang('Umur'),
			'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
			'Suku_Bangsa'	=>$base->getLang('Suku'),
			'Agama'			=>$base->getLang('Agama'),
			'Pengirim'		=>$base->getLang('Perujuk'),
			'Alamat'		=>$base->getLang('Alamat'),
			'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
			'Ruang/Lantai'	=>$base->getLang('Ruang/Lantai'),
			'Tgl.Masuk'		=>$base->getLang('Tanggal Masuk'),
			'Tgl.Keluar'	=>$base->getLang('Tanggal Keluar'),
			//'Dokter_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getLang('Dokter RS IBU DAN ANAK BRAWIJAYA'),
			'Diagnosa_Akhir'=>$base->getLang('Diagnosa akhir'),
			'Pemeriksaan_Fisik'=>$base->getLang('Pemeriksaan fisik'),
			'Pembedahan'	=>$base->getLang('Pembedahan'),
			'Pengobatan'	=>$base->getLang('Pengobatan'),
			'Tindakan_Yang_Dilakukan'	=>$base->getLang('Tindakan Yang Dilakukan'),
			'Laboratorium'	=>$base->getLang('Laboratorium'),
			'Radiologi'		=>$base->getLang('Radiologi'),
			'Riwayat_Penyakit'=>$base->getLang('Riwayat Penyakit'),
			'Konsultasi'	=>$base->getLang('Konsultasi'),
			'Simpan'		=>$base->getLang('simpan'),
			'Tutup'			=>$base->getLang('tutup'),
			'Lihat_Catatan_Perkembangan'=>$base->getLang('lihat catatan perkembangan'),
            ));
			$this->info_rs($base, $tpl);

        //laboratorium
        $str_lab = '';
        $sql = "SELECT a.*,d.lpname,c.result 
                FROM laboratory_order_chem a,
                    regpatient b,laboratory_order_chem_detail c,
                    laboratory_param d
                WHERE b.regpid=$regpid 
                    AND b.regpid=a.regpid 
                    AND a.locid=c.locid 
                    AND c.lpid=d.lpid 
                    AND d.is_test='t' 
                    AND c.result<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_lab = ''.$base->getLang('Pemeriksaan Laboratorium').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_lab.='- '.trim($rs->fields['lpname']).' = '.$rs->fields['result'].''.chr(13);
            $rs->MoveNext();
        }
        //utk radiologi
        $str_rad = '';
        $sql = "SELECT a.diagnosa,b.jenis_periksa FROM radiologi_order a,radiologi_setup b WHERE a.regpid=$regpid AND a.rsid=b.rsid AND a.diagnosa<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_rad = ''.$base->getLang('Pemeriksaan Radiologi').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_rad.='- '.trim($rs->fields['jenis_periksa']).' = '.$rs->fields['diagnosa'].''.chr(13);
            $rs->MoveNext();
        }
        //utk diag
        $str_diag = '';
        $sql = "SELECT a.status,b.nama FROM patient_icd a,icd10 b WHERE a.regpid=$regpid AND a.icdid=b.icdid";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_diag = ''.$base->getLang('Diagnosa ICD-10').' :'.chr(13);
        while (!$rs->EOF)
        {
            $str_diag.='- '.trim($rs->fields['nama']).' = '.$rs->fields['status'].chr(13);
            $rs->MoveNext();
        }
        //utk pembedahan
        $str_pembedahan = '';
        $sql = "SELECT a.log_operasi,a.tgl_operasi,a.tgl_selesai,b.tdkname FROM or_order a,or_tindakan b WHERE a.regpid=$regpid AND a.log_operasi<>'' AND a.otdkid=b.otdkid";
				
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
            $str_pembedahan.='- '.trim($rs->fields['tdkname']).' : '.$rs->fields['log_operasi'].chr(13);
            $rs->MoveNext();
        }
        
        $diagnosa = '';
        $sqlx = "SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan
                FROM patient_icd a
                     left join icd10 b on (a.icdid=b.icdid)
                     left join icd_diagnosa c on (c.icddid=b.icddid)
                     left join regpatient d on a.regpid = d.regpid
                WHERE a.regpid = $regpid ORDER BY lower(b.kode), lower(b.nama)";
        $rsx = $base->dbquery($sqlx);
        while (!$rsx->EOF)
		{
		  $diagnosa .= $rsx->fields['diagnosa_name']."<br />";
          $rsx->moveNext();
        }
        
        $tpl->Assign(array(
        'XDIAG' => $diagnosa,
            'DIAG'  => ($str_diag!='')?trim($str_diag):(htmlentities($this->P['diag'])),
            'ANAMNESA'          => htmlentities($this->P['anamnesa']),
            'KEADAAN'               => htmlentities($this->P['keadaan']),
            'FARING'                => htmlentities($this->P['faring']),
            'CARDIO'                => htmlentities($this->P['cardio']),
            'PULMO'                 => htmlentities($this->P['pulmo']),
            'ABDOMEN'               => htmlentities($this->P['abdomen']),
						'PENGOBATAN'            => htmlentities($this->P['pengobatan']),
						'TINDAKAN'              => htmlentities($this->P['tindakan']),
            'EXTREMITAS'        => htmlentities($this->P['extremitas']),
            'PEMBEDAHAN'        => ($str_pembedahan!='')?trim($str_pembedahan):(htmlentities($this->P['pembedahan'])),
            'LAB'                       => ($str_lab!='')?trim($str_lab):(htmlentities($this->P['lab'])),
            'RADIOLOGI'         => ($str_rad!='')?trim($str_rad):(htmlentities($this->P['radiologi'])),
            'TERAPI'                => htmlentities($this->P['terapi']),
            'KONSULTASI'        => htmlentities($this->P['konsultasi']),
            'FOLLOWUP'          => htmlentities($this->P['followup']),
			'RIWAYAT'          => htmlentities($this->P['riwayat'])
                    ));


        $this->tpl = $tpl;
    }/*}}}*/

    /** edit R2PP */
    function sub_patient_list_ops_edit_r2pp_old_yahya($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        $rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);

        $alm_bmc ="Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
 				$rs2 = $base->dbquery($sql2);

        $tpl->Assign(array(
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,
			'RESUME_MEDIS'	=>$base->getLang('resume medis'),
			'Nama_Lengkap'	=>$base->getLang('Nama Lengkap'),
			'Umur'			=>$base->getLang('Umur'),
			'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
			'Suku_Bangsa'	=>$base->getLang('Suku Bangsa'),
			'Agama'			=>$base->getLang('Agama'),
			'Pengirim'		=>$base->getLang('Pengirim'),
			'Alamat'		=>$base->getLang('Alamat'),
			'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
			'Ruang/Lantai'	=>$base->getLang('ruang/lantai'),
			'Tgl.Masuk'		=>$base->getLang('tgl.masuk'),
			'Tgl.Keluar'	=>$base->getLang('Tanggal KELUAR'),
			//'Dokter_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getLang('Dokter RS IBU DAN ANAK BRAWIJAYA'),
			'Diagnosa_Akhir'=>$base->getLang('Diagnosa Akhir'),
			'Pemeriksaan_Fisik'=>$base->getLang('Pemeriksaan Fisik'),
			'Pembedahan'	=>$base->getLang('Pembedahan'),
			'Laboratorium'	=>$base->getLang('Laboratorium'),
			'Radiologi'		=>$base->getLang('Radiologi'),
			'Riwayat_Penyakit'=>$base->getLang('Riwayat Penyakit'),
			'Konsultasi'	=>$base->getLang('Konsultasi'),
			'Lihat_Catatan_Perkembangan'=>$base->getLang('Lihat Catatan Perkembangan'),
			'Simpan'		=>$base->getLang('simpan'),
			'Tutup'			=>$base->getLang('tutup'),
            ));
            $this->info_rs($base, $tpl);

    //current value
    $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
    $rsc = $base->dbquery($sql);
    if ($rsc->fields['rrppid'] == '')
    {
      die('no data.');
    }

        $tpl->Assign(array(
            'DIAG'          => htmlentities($rsc->fields['diagnosa']),
            'ANAMNESA'          => htmlentities($rsc->fields['anamnesa']),
            'RIWAYAT'               => htmlentities($rsc->fields['riwayat']),
            'KEADAAN'               => htmlentities($rsc->fields['keadaan']),
            'FARING'                => htmlentities($rsc->fields['faring']),
            'CARDIO'                => htmlentities($rsc->fields['cardio']),
            'PULMO'                 => htmlentities($rsc->fields['pulmo']),
            'ABDOMEN'               => htmlentities($rsc->fields['abdomen']),
            'EXTREMITAS'        => htmlentities($rsc->fields['extremitas']),
            'PEMBEDAHAN'        => htmlentities($rsc->fields['pembedahan']),
            'LAB'                       => htmlentities($rsc->fields['lab']),
            'RADIOLOGI'         => htmlentities($rsc->fields['radiologi']),
            'TERAPI'                => htmlentities($rsc->fields['terapi']),
            'KONSULTASI'        => htmlentities($rsc->fields['konsultasi']),
            'FOLLOWUP'          => htmlentities($rsc->fields['followup']),
						'RRPPID'        => $rrppid,
						'PID'           => $pid,
						'VPID'           => $pid,
                    ));


        $this->tpl = $tpl;
    }/*}}}*/
		
		function sub_patient_list_ops_edit_r2pp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        $rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT
            b.referrer_notes,
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);

        $alm_bmc ="Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'Dalam R.S.'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
 				$rs2 = $base->dbquery($sql2);

        $tpl->Assign(array(
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VDIAGAWAL'     => $rs->fields['referrer_notes'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,
			'RESUME_MEDIS'	=>$base->getLang('resume medis'),
			'Nama_Lengkap'	=>$base->getLang('Nama Lengkap'),
			'Umur'			=>$base->getLang('Umur'),
			'Jenis_Kelamin'	=>$base->getLang('Jenis Kelamin'),
			'Suku_Bangsa'	=>$base->getLang('Suku Bangsa'),
			'Agama'			=>$base->getLang('Agama'),
			'Pengirim'		=>$base->getLang('Pengirim'),
			'Alamat'		=>$base->getLang('Alamat'),
			'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
			'Ruang/Lantai'	=>$base->getLang('ruang/lantai'),
			'Tgl.Masuk'		=>$base->getLang('tgl.masuk'),
			'Tgl.Keluar'	=>$base->getLang('Tanggal KELUAR'),
			//'Dokter_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getLang('Dokter RS IBU DAN ANAK BRAWIJAYA'),
			'Diagnosa_Akhir'=>$base->getLang('Diagnosa Akhir'),
			'Pengobatan'=>$base->getLang('Pengobatan'),
			'Tindakan_Yang_Dilakukan'=>$base->getLang('Tindakan Yang Dilakukan'),
			'Pemeriksaan_Fisik'=>$base->getLang('Pemeriksaan Fisik'),
			'Pembedahan'	=>$base->getLang('Pembedahan'),
			'Laboratorium'	=>$base->getLang('Laboratorium'),
			'Radiologi'		=>$base->getLang('Radiologi'),
			'Riwayat_Penyakit'=>$base->getLang('Riwayat Penyakit'),
			'Konsultasi'	=>$base->getLang('Konsultasi'),
			'Lihat_Catatan_Perkembangan'=>$base->getLang('Lihat Catatan Perkembangan'),
			'Simpan'		=>$base->getLang('simpan'),
			'Tutup'			=>$base->getLang('tutup'),
            ));
            $this->info_rs($base, $tpl);

    //current value
    $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
    $rsc = $base->dbquery($sql);
    if ($rsc->fields['rrppid'] == '')
    {
      die('no data.');
    }
         $diagnosa = '';
        $sqlx = "SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan
                FROM patient_icd a
                     left join icd10 b on (a.icdid=b.icdid)
                     left join icd_diagnosa c on (c.icddid=b.icddid)
                     left join regpatient d on a.regpid = d.regpid
                WHERE a.regpid = $regpid ORDER BY lower(b.kode), lower(b.nama)";
        $rsx = $base->dbquery($sqlx);
        while (!$rsx->EOF)
		{
		  $diagnosa .= $rsx->fields['nama']."<br />";
          $rsx->moveNext();
        }
                
        $tpl->Assign(array(
        'XDIAG' => $diagnosa,
            'DIAG'          => htmlentities($rsc->fields['diagnosa']),
            'ANAMNESA'          => htmlentities($rsc->fields['anamnesa']),
            'RIWAYAT'               => htmlentities($rsc->fields['riwayat']),
            'KEADAAN'               => htmlentities($rsc->fields['keadaan']),
            'FARING'                => htmlentities($rsc->fields['faring']),
            'CARDIO'                => htmlentities($rsc->fields['cardio']),
            'PULMO'                 => htmlentities($rsc->fields['pulmo']),
            'ABDOMEN'               => htmlentities($rsc->fields['abdomen']),
						'TINDAKAN'               => htmlentities($rsc->fields['tindakan']),
						'PENGOBATAN'               => htmlentities($rsc->fields['pengobatan']),
            'EXTREMITAS'        => htmlentities($rsc->fields['extremitas']),
            'PEMBEDAHAN'        => htmlentities($rsc->fields['pembedahan']),
            'LAB'                       => htmlentities($rsc->fields['lab']),
            'RADIOLOGI'         => htmlentities($rsc->fields['radiologi']),
            'TERAPI'                => htmlentities($rsc->fields['terapi']),
            'KONSULTASI'        => htmlentities($rsc->fields['konsultasi']),
            'FOLLOWUP'          => htmlentities($rsc->fields['followup']),
						'RRPPID'        => $rrppid,
						'PID'           => $pid,
						'VPID'           => $pid,
                    ));


        $this->tpl = $tpl;
    }/*}}}*/

    /** LIST R2MK */
    function sub_patient_list_ops_add_r2mk($base)/*{{{*/
    {
        $d = new dateparse;
		#$base->db->debug = true;
    if ($this->get_var('printable')=='yes')
    {
          #$tpl = $base->_get_tpl('patient_form_rrmk_window_printable.html');
		  $tpl = $base->_get_tpl('patient_form_rrmk_window_sariasih.html');
    }
    else
    {
          #$tpl = $base->_get_tpl('patient_form_rrmk_window.html');
		  $tpl = $base->_get_tpl('patient_form_rrmk_window_sariasih.html');
    }
       $this->info_rs($base, $tpl);
	    $regpid = @intval($this->get_var('regpid'));

        $sql = "SELECT b.*,AGE(cast(cast(c.date_birth as text) as timestamp)) as umur,
                        (SELECT bed_nr FROM vregpatient WHERE regpid=b.regpid) as bed_nr,
                        (SELECT roomprefix||'.'||room_nr FROM vregpatient WHERE regpid=b.regpid) as room,
                        c.*,(select class_name from vregpatient where regpid=b.regpid)as class_nr,
                        AGE(b.discharge_date,(b.reg_date-interval '1 days')) as hari,
                        (SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=b.doctor_id
                        AND z.pid=y.pid) AS doctor
                        FROM regpatient b,person c WHERE b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);

        $now = date('Y-m-d');
        //if($rs->fields['financial_class_nr'] =='1') $jaminan = "Asuransi";
        //if($rs->fields['financial_class_nr'] =='2') $jaminan = "Perusahaan";
        //if($rs->fields['financial_class_nr'] =='3') $jaminan = "Bayar cash";
        $jml_chr = str_replace('mons','bln.',str_replace('days','',str_replace('years','thn.',$rs->fields['hari'])));
        $jml_chr= (strcmp('day',$jml_chr))? str_replace('day','',$jml_chr):$jml_chr;
        $hari = (strlen($rs->fields['hari']) >=16)? substr($jml_chr,0,strlen($jml_chr)-16).' hari':"";
        $jml_chr = str_replace('day','hari',$jml_chr);
        $jml_chr = str_replace('year','thn',$jml_chr);
        $jml_chr = str_replace('blns','bln',$jml_chr);

        //utk diagnosa utama&sekunder [ICD-10]
        $sql = "SELECT a.*,b.* FROM patient_icd a,icd10 b WHERE a.regpid=$regpid AND a.icdid=b.icdid";
        $rs_icd = $base->dbquery($sql);
        while (!$rs_icd->EOF)
        {
            //status='Most responsible'
            if ($rs_icd->fields['status']=='Most responsible')
            {
                $diagutama.='- '.$rs_icd->fields['nama'];
                $kode1.='- '.$rs_icd->fields['kode'];
            }
            else
            {
                if ($diagsek) $diagsek.='<br>';
                $diagsek.='- '.$rs_icd->fields['nama'];
                if ($kode2) $kode2.='<br>';
                $kode2.='- '.$rs_icd->fields['kode'];
            }
            $rs_icd->MoveNext();
        }
		
		if ($rs->fields['doctor_id'] == '')
        {
			$dokter = "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
		}
		else
		{
		$dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
		}
        if ($rs->fields['referrer_dr']=='Dokter Sariasih')
        {
            $nmpengirim=$dokter;
            //$alamat_pengirim= "&nbsp;".$base->dbGetOne('select data from configs where confname=\'company_address\'');
			      //$telp_pengirim='<b>Phone/Fax : </b>'.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
            $alamat_pengirim= "";
			      $telp_pengirim="";
        }
        elseif ($rs->fields['referrer_dr']=='Dari Luar')
        {
            $nmpengirim=$rs->fields['referrer_name'];
            $alamat_pengirim='
      <br>&nbsp;'.ucwords($rs->fields['referrer_address']);
            $telp_pengirim='';
        }
        else
        {
            $nmpengirim=$rs->fields['referrer_dr'];
            $alamat_pengirim='';
            $telp_pengirim='';
        }
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");

		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");		

		if($rs->fields['current_bed_nr']!='')
		{
			$sql = "SELECT 	a.nurse_station_name 
					FROM 	hotel_nurse_station a, hotel_room b, vhotel_bed c
					WHERE	c.hbid=".$rs->fields['current_bed_nr']."
							AND a.hnsid=b.hnsid AND b.hrid=c.hrid";
			$paviliun = $base->dbGetOne($sql);
		}
        $tpl->Assign(array(
				'VCOMPANY'	=> $base->getLang($company),
				'VADDRESS'	=> $base->getLang($address),
				'PHONEFAX'	=> $base->getLang('Phone/Fax'),
				'VPHONE'	=> $phone,
				'VCITY'	=> $city,
				'VPROV'	=> $base->getLang($provinsi),
		  
            'NORM'=> $this->get_medical_record_id($rs->fields['pid']),
            'VREGPID'=> $this->get_admit_id($regpid),
            'REGPID'=> $regpid,
            'SID'=> MYSID,
            'PID'=> $rs->fields['pid'],
            'TGL'=> $d->dbtstamp2string($rs->fields['reg_date']),
            'JAM'=>substr($rs->fields['reg_date'],11,strlen($rs->fields['reg_date'])),
            'VTGL_SKR'=>$d->dbtstamp2string($now),
            'DOKTER'=>$dokter,
            'VNM_LENGKAP'=>$rs->fields['name_real']." ".$rs->fields['name_marga'],
            'VALMT_TETAP'=> ucwords($rs->fields['addr_str']." ".$rs->fields['kelurahan']." ".$rs->fields['kecamatan'])."<br>".ucwords($rs->fields['kabupaten']." ".$rs->fields['addr_city']." ".$rs->fields['addr_province']." ".$rs->fields['addr_zip']),
            //'VTMP_TGL_LHR'=>$rs->fields['birth_place'].", ".$d->dbtstamp2string($rs->fields['date_birth']),
            'VTMP_TGL_LHR'=>$rs->fields['birth_place'],
            'VTGL_LHR'=>$d->dbtstamp2string($rs->fields['date_birth']),
            'VSEX'=>$this->get_sex($rs->fields['sex']),
            'VSTATUS'=>$rs->fields['status'],
            'VAGAMA'=>$rs->fields['religion'],
            'VNO_KTP'=>$rs->fields['nat_id_nr'],
            'VBGS'=>$rs->fields['citizenship'],
            'VUMUR'=>str_replace('mon','bln',str_replace('year','thn',str_replace('day','hr',str_replace('mons','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
            'VSUKU'=>$rs->fields['ethnic_orig'],
            'VNM_CONTACT'=>$rs->fields['contact_person'],
            'VHUB'=>$rs->fields['contact_relation'],
            'VTELP'=>$rs->fields['contact_ph_code']."-".$rs->fields['contact_ph_nr'],
            'VALMT_CONTACT'=>$rs->fields['contact_addr'],
            'VALMT_CONTACT_CITY'=>$rs->fields['contact_kabupaten']." - ".$rs->fields['contact_province'],
            'VPENDIDIKAN'=>$rs->fields['last_education'],
            'VPROSEDUR_MASUK'=>$rs->fields['reg_procedure'],
            'PEKERJAAN'=>ucwords($rs->fields['job']),
            'VKANTOR'=>$rs->fields['workplace'],
            'VALMT_KANTOR'=>ucwords($rs->fields['office_addr']),
            'VTELP_KANTOR'=>($rs->fields['office_ph_nr']!='')?'&nbsp;'.$rs->fields['office_ph_nr']:'',
            'VNM_PENGIRIM'=>$nmpengirim,
            'VALMT_PENGIRIM'=>$alamat_pengirim,
            'VTELP_PENGIRIM'=>$telp_pengirim,
            'VDIAGNOSA_MSK'=>$rs->fields['referrer_notes'],
            'VGOLDARAH'=>$rs->fields['blood_group'],
            'VALERGI'=>$rs->fields['alergy'],
            'VKELAS'=>$rs->fields['class_nr'],
            'VROOM_NR'=>$paviliun." ".$rs->fields['room'],
            'VTMP_TIDUR'=>$rs->fields['bed_nr'],
            //'VJAMINAN'=>$jaminan,
            'VDIAG_UTAMA'=>$diagutama,
            'VKODE_PENY1'=>$kode1,
            'VKODE_PENY2'=>$kode2,
            'VDIAG_SEK'=>$diagsek,
            'VPENYULIT'=>'',
            'VPENY_KEM'=>'',
            'VTGL_KEM'=> '',
            'VJAM_KEM'=>'',
            'VTGL_TK'=>'',
            'VINFEKSI'=>'',
            'VHARI'=>$hari,
            'VTGL_KELUAR'=>($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'',
            'VJAM_KELUAR'=>substr($rs->fields['discharge_date'],11,8),
            'VDOCTOR_ID'=>'',
            'VNM_TERIMA'=>'',
            'VNM_RAWAT'=>'',
            'VKOMPILASI'=>'',
            ));


        $this->tpl = $tpl;
    }/*}}}*/

    function sub_patient_list_ops_actadd_r2pp_old_yahya($base)/*{{{*/
    {
      //cek
			//$base->db->debug = true;
      $regpid = $this->get_var('regpid');
      if (!$regpid)
      {
        $this->errormsg = $base->getLang('kesalahan: Tidak ada nomor registrasi');
        return $this->patient_list_ops_add_r2pp($base);
      }
      $rrppid = $this->get_var('rrppid');
      //if ($rrppid == '') $rrppid = -1;
      			
      $pid = $this->get_var('pid');
      
      //cara cepet aje, asal nama input sama ama nama field db
      $record = array();
      foreach ($this->P as $k=>$v)
      {
				if($k!='rrppid') 
        	$record[$k] = $v;
      }
      
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;
      $record['modify_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      $record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      
      if ($rrppid =='') //add
      {
        $sql = "SELECT * FROM ops_rrpp WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
      }
      else //update
      {
        $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$record);
      }
      //die($sql); 
      //bila ada error jgn langsung die, tp kembali ke page awal
      $base->kcfg['soft_error'] = true;
      $rs = $base->dbquery($sql);
      if (!$rs)
      {
        $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
        if ($rrppid == '')
          return $this->patient_list_ops_add_r2pp($base);
        else            
          return $this->patient_list_ops_edit_r2pp($base);
      }
      
      if ($rrppid =='')
      {
        $sql = "select currval('ops_rrpp_rrppid_seq')";
        $newpid = $base->dbGetOne($sql);
        $this->Q['rrppid'] = $newpid;
      }
      else
      {
        $this->Q['rrppid'] = $rrppid;
      }
      $base->kcfg['soft_error'] = false;
      
      //return $this->patient_list_ops_r2pp($base);
			die("<script language='javascript'>window.location.replace('?mod=patient_ops_select_r2pp&regpid=$regpid&pid=$pid&".MYSID."');</script>");
      return $this->sub_patient_rep_rrpp($base);
    }/*}}}*/
		
		function sub_patient_list_ops_actadd_r2pp($base)/*{{{*/
    {
      //cek

      $regpid = $this->get_var('regpid');
      if (!$regpid)
      {
        $this->errormsg = $base->getLang('kesalahan: Tidak ada nomor registrasi');
        return $this->patient_list_ops_add_r2pp($base);
      }
      $rrppid = $this->get_var('rrppid');
      //if ($rrppid == '') $rrppid = -1;
      			
      $pid = $this->get_var('pid');
      
      //cara cepet aje, asal nama input sama ama nama field db
      $record = array();
      foreach ($this->P as $k=>$v)
      {
				if($k!='rrppid') 
        	$record[$k] = $v;
      }
      
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;
      $record['modify_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      $record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      
      if ($rrppid =='') //add
      {
        $sql = "SELECT * FROM ops_rrpp WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
      }
      else //update
      {
        $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$record);
      }
      //die($sql); 
      //bila ada error jgn langsung die, tp kembali ke page awal
      $base->kcfg['soft_error'] = true;
      $rs = $base->dbquery($sql);
      if (!$rs)
      {
        $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
        if ($rrppid == '')
          return $this->patient_list_ops_add_r2pp($base);
        else            
          return $this->patient_list_ops_edit_r2pp($base);
      }
      
      if ($rrppid =='')
      {
        $sql = "select currval('ops_rrpp_rrppid_seq')";
        $newpid = $base->dbGetOne($sql);
        $this->Q['rrppid'] = $newpid;
      }
      else
      {
        $this->Q['rrppid'] = $rrppid;
      }
      $base->kcfg['soft_error'] = false;
      
      //return $this->patient_list_ops_r2pp($base);
			die("<script language='javascript'>window.location.replace('?mod=patient_ops_select_r2pp&regpid=$regpid&pid=$pid&".MYSID."');</script>");
      return $this->sub_patient_rep_rrpp($base);
    }/*}}}*/

    function patient_list_ops_view_r2pp($base)/*{{{*/
    {
        $this->sub_patient_rep_rrpp($base);
    }/*}}}*/

	function patient_list_ops_delete_catper_kundok($base)/*{{{*/
	{
		$rowid = $this->get_var('rowid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$is_kun = $this->get_var('is_kunjungan');
		$is_discharged = $base->dbGetOne("select is_discharged from regpatient where regpid=".$regpid);
		if($is_discharged == 't')
		{
			if($is_kun == 'f')
				$sql = "UPDATE ops_catper SET catatan=NULL WHERE catperid=".$rowid;
			if($is_kun == 't')
				$sql = "UPDATE kunjungan_dokter SET diagnosa=NULL WHERE kdid=".$rowid;
			$ok  = $base->dbQuery($sql);
		}
		else
		{
			if($is_kun == 'f')
				$sql = "DELETE FROM ops_catper WHERE catperid=".$rowid;
			if($is_kun == 't')
				$sql = "DELETE FROM kunjungan_dokter WHERE kdid=".$rowid;
			$ok  = $base->dbQuery($sql);
		}
		if(!$ok)
		{
			echo "<script language='javascript'>window.alert('Penghapusan/Update Gagal');</script>";
		}
		die("<script language='javascript'>window.location.replace('?mod=patient_ops&cmd=select_catper&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}/*}}}*/

  //==============catatan perkembangan rawat inap============ //
  // ======= 31 Agustus 2007 ======== //
  
  function sub_patient_keseimbangan_cairan($base)/*{{{*/
  {
		//$base->db->debug = true;
  	$tpl=$base->_get_tpl('keseimbangan_cairan.html');
	$tpl->defineDynamicBlock('row');
  	$regpid=$this->get_var('regpid');
	$pid=$this->get_var('pid');
	$jam = $this->get_var('jam');
	$d = new dateparse;    
	
    $day=$this->get_var('d');
	if ($day) $m=$this->get_var('m');
    if (!$day) $day=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$day;
    if (!$y) $y=date("Y");
	$tstamp = mktime(date('G'),0,0,$m,$day,$y);
	$tgl_key = date('Y-m-d',$tstamp);
	
	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
  	
	$i=1;$jam=6;$x=$kfc=0;
	#$graph_jam = array();
	#$graph_k_cairan = array();
	$sqgraph = '';
	while($i<=24)
	{
		$sql = "select all_describe from kesembangan_cairan where date(create_time)='".$tgl_key."' and id_jam='".$i."' and regpid='".$regpid."'";
		$all_describe = $base->dbGetOne($sql);
		$dc = unserialize($all_describe);
						
		$vjam = str_replace('00:00','24:00', date( "H:i", mktime($jam++,0,0,date("m"),date("d"),date("Y")) ));
		$tpl->assignDynamic('row', array(
			'JAM'	=>	$i,
			'VJAM'	=>	$vjam,
			'VTGL'	=>	$tgl_key,
			'I1'	=>	$dc[0],
			'I2'	=>	$dc[1],
			'O1'	=>	$dc[2],
			'O2'	=>	$dc[3],
			'O3'	=>	$dc[4],
			'O4' 	=>	$dc[5],
			'IC1' 	=>	$dc[6],
			'IC2'	=>	$dc[7],
			'IC3'  	=>	$dc[8],
			'IIC1'  =>	$dc[9],
			'IIC2' 	=>	$dc[10],
			'IIC3'  =>	$dc[11],
			'IIIC1'	=>	$dc[12],
			'IIIC2' =>	$dc[13],
			'IIIC3' =>	$dc[14],
			'McDonald'	=> @intval($dc[8])+@intval($dc[11])+@intval($dc[14])+@intval($dc[2])+@intval($dc[3])+@intval($dc[4])+@intval($dc[5])-(@intval($dc[0])+@intval($dc[1])),
			'KET'	=>	$dc[15],
		));
		
		#$graph_jam[] = $vjam;
		$graph_k_cairan = @intval($dc[8])+@intval($dc[11])+@intval($dc[14])+@intval($dc[2])+@intval($dc[3])+@intval($dc[4])+@intval($dc[5])-(@intval($dc[0])+@intval($dc[1]));
		
		$sqgraph .= "SELECT $x as id, $graph_k_cairan as jumlah , '{$vjam}' as jam UNION ALL ";
		
		$kfc += @intval($dc[8])+@intval($dc[11])+@intval($dc[14])+@intval($dc[2])+@intval($dc[3])+@intval($dc[4])+@intval($dc[5])-(@intval($dc[0])+@intval($dc[1]));
		
		if (is_array($dc))
			foreach($dc as $k => $v) {				
				$tot[$k] += $v;
			}
		
		$tpl->parseConcatDynamic('row');
		$x++;
		$i++;
	}
	
	if (is_array($tot))
	{
		foreach($tot as $k => $v) 
		{		
				$tpl->assign(array('I'.$k	=>	$v,));
		}
		
		$tpl->assign('KFC', $kfc);
	}
	else
	{
		for($k=0;$k<=14;$k+=1)
			$tpl->assign(array('I'.$k => ' '));
		
		$tpl->assign('KFC', '');
	
	}	
	
	$tpl->assign(array(
			'TGL'					=> $tgls,
			'CARI'					=>	$base->getLang('Cari'),
			'Tanggal'				=>	$base->getLang('Tanggal'),
			'No. Rekam Medis'		=>	$base->getLang('No. Rekam Medis'),
			'No. Registrasi'		=>	$base->getLang('No. Registrasi'),
			'Nama'					=>	$base->getLang('Nama'),
			'Tgl. Lahir'			=>	$base->getLang('Tgl. Lahir'),
			'Alamat'				=>	$base->getLang('Alamat'),
			'Ruangan / Kelas'		=>	$base->getLang('Paviliun/Bangsal'),
			'JAM'					=>	$base->getLang('Jam'),
			'INTAKE'				=>	$base->getLang('INTAKE'),
			'OUTPUT'				=>	$base->getLang('OUTPUT'),
			'PARENTAL'				=>	$base->getLang('PARENATAL'),
			'CAIRAN'				=>	$base->getLang('Cairan'),
			'M<br>I<br>N<br>U<br>M'			=>	$base->getLang('M<br>I<br>N<br>U<br>M'),
			'S<br>O<br>N<br>D<br>E'			=>	$base->getLang('S<br>O<br>N<br>D<br>E'),
			'U<br>R<br>I<br>N'				=>	$base->getLang('U<br>R<br>I<br>N'),
			'D<br>R<br>A<br>I<br>N'			=>	$base->getLang('D<br>R<br>A<br>I<br>N'),
			'M<br>U<br>N<br>T<br>A<br>H'	=>	$base->getLang('M<br>U<br>N<br>T<br>A<br>H'),
			'I<br>W<br>L'					=>	$base->getLang('I<br>W<br>L'),
			'Keterangan dan Nama Perawat'	=>	$base->getLang('Keterangan dan Nama Perawat'),
			'VREGPID'						=>	$regpid,
			'VPID'							=>	$pid,
			'Total'							=>	$base->getLang('Total'),
			'SID'							=>	MYSID,
			'Keseimbangan Cairan'			=>	$base->getLang('Keseimbangan Cairan'),
		));
		
		$tpl->assign('GRAFIK MA MEN', $this->_graph_keseimbangan_cairan($base, $sqgraph), 'template');
  
  	$this->tpl=$tpl;
	
  }/*}}}*/
  
  function _graph_keseimbangan_cairan($base, $sqgraph)/*{{{*/
  {
  	$tpl = $base->_get_tpl('one_var.html');
	$search = $this->get_var('Submit');
	if($search=='Search')
	{		
		loadClass('jpgraph');		
		$sql = substr($sqgraph, 0, -10);
		#$base->db->debug = true;
		$data = new JPGraph;
		$data->rawdata->tipe = "3dpie";
		$data->rawdata->title = "".$base->getLang('Perbandingan Kunjungan Poliklinik thn')." $y";
		$data->rawdata->ytitle = "";
		$data->rawdata->ydata = array();
		$data->rawdata->ydata = $graph_jam;
		$data->rawdata->xdata = $graph_k_cairan;
		$data->rawdata->ytitle = "".$base->getLang('Jumlah Kunjungan')."";
		$data->add_sql($sql,$base,false); //$data->add_sql($sqlc,$base,true);
		$data->rawdata->margin = array(40,40,10,40);
		$data->rawdata->center = 0.35;
		$data->rawdata->size = 0.5;
		$data->rawdata->angle = 65;
		//   $data->rawdata->theme = 'sand';
		$data->rawdata->imgsize = array(780,310);
		$data->rawdata->tick = 4;
		$tpl->Assign(array(
			'ONE'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
		));		
		#$tpl->assign('ONE','');
	}
	else
	{
		$tpl->assign('ONE','');
	}
  	return $tpl;
  }/*}}}*/

  function sub_pilih_jam($base)/*{{{*/
  {
  	$tpl=$base->_get_tpl('form_carian_keseimbangan.html');
  	$regpid=$this->get_var('regpid');	
	$pid=$this->get_var('pid');	
	$jam=$this->get_var('jam');
	$tgl=$this->get_var('tgl', date('Y-m-d'));
	$dp = new dateparse;
	
	$sql = "select kc_id,all_describe from kesembangan_cairan where date(create_time)='".$tgl."' and id_jam='".$jam."' and regpid='".$regpid."'";
	$rs = $base->dbQuery($sql);
	$dc = unserialize($rs->fields['all_describe']);
	$i=0;
	$t=1;
	while($i<16) 
	{
		$tpl->assign(array(
			't'.$t++	=>	$dc[$i]
			));
		$i++;
	}

	switch($jam)
	{
		case 1 : $jam2='06.00';
				 break;
		case 2 : $jam2='07.00';
				 break;
		case 3 : $jam2='08.00';
				 break;
		case 4 : $jam2='09.00';
				 break;
		case 5 : $jam2='10.00';
				 break;
		case 6 : $jam2='11.00';
				 break;
		case 7 : $jam2='12.00';
				 break;
		case 8 : $jam2='13.00';
				 break;
		case 9 : $jam2='14.00';
				 break;
		case 10 : $jam2='15.00';
				 break;
		case 11 : $jam2='16.00';
				 break;
		case 12 : $jam2='17.00';
				 break;
		case 13 : $jam2='18.00';
				 break;
		case 14 : $jam2='19.00';
				 break;
		case 15 : $jam2='20.00';
				 break;
		case 16 : $jam2='21.00';
				 break;
		case 17 : $jam2='22.00';
				 break;
		case 18 : $jam2='23.00';
				 break;
		case 19 : $jam2='24.00';
				 break;
		case 20 : $jam2='01.00';
				 break;
		case 21 : $jam2='02.00';
				 break;
		case 22 : $jam2='03.00';
				 break;
		case 23 : $jam2='04.00';
				 break;
		case 24 : $jam2='05.00';
				 break;
	}
		
	$tpl->assign(array(
		'Intek'			=>$base->getLang('Intake'),
		'Minum'			=>$base->getLang('Minum'),
		'Sonde'			=>$base->getLang('Sonde'),
		'Output'		=>$base->getLang('Output'),
		'Urine'			=>$base->getLang('Urine'),
		'Drain'			=>$base->getLang('Drain'),
		'Muntah'		=>$base->getLang('Muntah'),
		'IWL'			=>$base->getLang('IWL'),
		'P Cairan R I'	=>$base->getLang('Parenatal Cairan R I'),
		'P Cairan T I'	=>$base->getLang('Parenatal Cairan T I'),
		'P Cairan M I'	=>$base->getLang('Parenatal Cairan M I'),
		'P Cairan R II'	=>$base->getLang('Parenatal Cairan R II'),
		'P Cairan T II'	=>$base->getLang('Parenatal Cairan T II'),
		'P Cairan M II'	=>$base->getLang('Parenatal Cairan M II'),
		'P Cairan R III'=>$base->getLang('Parenatal Cairan R III'),
		'P Cairan T III'=>$base->getLang('Parenatal Cairan T III'),
		'P Cairan M III'=>$base->getLang('Parenatal Cairan M III'),
		'Keterangan'	=>$base->getLang('Keterangan'),
		'FORM ISIAN CAIRAN KESEIMBANGAN'=>$base->getLang('FORM ISIAN CAIRAN KESEIMBANGAN'),
		'Simpan'		=>$base->getLang('Simpan'),
		'Batal'			=>$base->getLang('Batal'),
		'VJAM'			=>$jam2,
		'Jam'			=>$base->getLang('Jam'),
		'Tanggal'		=>$base->getLang('Tanggal'),
		'VTANGGAL'		=>$dp->dbtstamp2string($tgl),
		'IDJAM'			=>$jam,
		'VREGPID'		=>$regpid,
		'VPID'			=>$pid,
		'KC_ID'			=>$rs->fields['kc_id'],
		'TGL'			=>	$tgl,
		));
  
  	$this->tpl=$tpl;
	
  }/*}}}*/
  
  function sub_act_keseimbangan_cairan($base)/*{{{*/
  {
  	$regpid=$this->get_var('regpid');
	$pid=$this->get_var('pid');
	$kc_id=$this->get_var('kc_id',0);
	$id_jam=$this->get_var('id_jam');
	
	$p[0]=$this->get_var('t1',0);
	$p[1]=$this->get_var('t2',0);
	$p[2]=$this->get_var('t3',0);
	$p[3]=$this->get_var('t4',0);
	$p[4]=$this->get_var('t5',0);
	$p[5]=$this->get_var('t6',0);
	$p[6]=$this->get_var('t7',0);
	$p[7]=$this->get_var('t8',0);
	$p[8]=$this->get_var('t9',0);
	$p[9]=$this->get_var('t10',0);
	$p[10]=$this->get_var('t11',0);
	$p[11]=$this->get_var('t12',0);
	$p[12]=$this->get_var('t13',0);
	$p[13]=$this->get_var('t14',0);
	$p[14]=$this->get_var('t15',0);
	$p[15]=$this->get_var('t16',0);	
	
	$record=array();
	$record['regpid']=$regpid;
	$record['pid']=$pid;
	$record['all_describe']=serialize($p);
	$record['id_jam']=$id_jam;
	$record['create_id']=$_SESSION['userdata']->login_id;
	
	if($kc_id==0)
	{
		//$base->db->debug=true;
		$sql="SELECT * FROM kesembangan_cairan WHERE 1=2";
		$rs=$base->dbquery($sql);
		
		$sql_insert = $base->db->getInsertSQL($rs,$record);
		$rs=$base->dbquery($sql_insert);		
	}
	else {
		$sql="SELECT * FROM kesembangan_cairan WHERE kc_id=".$kc_id;
		$rs=$base->dbquery($sql);
		
		$sqlu = $base->db->getUpdateSQL($rs,$record);
		$rs=$base->dbquery($sqlu);
	}
	
	die('<script language="javascript">
			window.opener.location.reload();
			window.close();
		</script>');
	
  
  }/*}}}*/
 
  function sub_patient_list_ops_select_catper_bar($base)/*{{{*/
  {  	
  	$tpl=$base->_get_tpl('patient_form_catper_windoW1.html');
  	$regpid = @intval($this->get_var('regpid'));
	  $pid=intval($this->get_var('pid'));
	  $var_be=$this->get_var('var_be',0);
    $d = new dateparse;
    $base->db->debug=true;
		// ======================= BEGIN ROOM ========================== //
	 /* 
			$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
			$rj=$base->dbquery($sj);
							
			$kelas=$rj->fields['roomprefix'];
			$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
			$bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
						
			$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
	  
	  
		// ======================== END ROOM ============================= //
  
     $tpl->assign(array(
	 	'VREGPID'=>$regpid,
		'VPID'=>$pid,
		'PHOTO'=>$this->show_person_photo($pid,$rj->fields['photo'],"100","120"),
		'INFO ROOM'=>$vroom,
		'No. Rekam Medis'=>$base->getLang('No.Rm'),
		'No. Registrasi'=>$base->getLang('no registrasi'),
		'Informasi Ruang Inap'=>$base->getLang('INFORMASI RUANG INAP'),
		'Nama Pasien'=>$base->getLang('nama pasien'),
		'TITLE'=>$base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
		'Tutup'=>$base->getLang('Tutup'),
		'URL'	=>	$base->kcfg['url'],
		'SID'	=>	MYSID,
		'PID'	=>	$pid,
		));
		
	// ========================= BEIGN NEW ========================= //
	
	$sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
    $rs = $base->dbquery($sql);

    $tpl->assign(array(
         'VNOREG' => $this->get_admit_id($rs->fields('regpid')),
         'NAME_REAL' => $rs->fields('name_real'),
         'NAME_FAMILY' => $rs->fields['name_marga'],
         'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
         'KELAS' => $rs->fields['roomprefix'],
         'RUANG' => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
         'BED' => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
         'DATENOW' => date('d/m/Y',time()),
         'TIMENOW' => date('H:i'),
         'REGPID' => $rs->fields['regpid'],
         'PID' => $rs->fields['pid'],
		 'Catatan Perawatan' => $base->getLang('cat perawatan'),
                ));
		*/
	// ======================== END NEW ============================ //
  
  // 7777
  	if($var_be==0)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=patient_ops&cmd=select_catper&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" width="100%" height="100%"  style="border:thin" scrolling="auto"></iframe>');
	
	}
	elseif($var_be==1)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=patient_keseimbangan_cairan&regpid&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		//NewWindow('?mod=patient_keseimbangan_cairan&regpid={VREGPID}&pid={VPID}&{SID}', 'menu_baru2', 900, 800, 'yes'		
	}
  	elseif($var_be==2)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		//NewWindow('?mod=patient_keseimbangan_cairan&regpid={VREGPID}&pid={VPID}&{SID}', 'menu_baru2', 900, 800, 'yes'		
	}  	
	elseif($var_be==4)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=general_info&regpid='.$regpid.'&'.MYSID.'" id="frm_general_info" name="frm_general_info" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
	}
  	elseif($var_be==5)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=patient_ops&cmd=select_diagnosa_perawat&regpid='.$regpid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
	}
	elseif($var_be==6)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=patient_ops&cmd=input_his&regpid='.$regpid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
	}
	
  	$this->tpl=$tpl;
  
  }/*}}}*/
  
  function sub_patient_list_ops_input_his($base)/*{{{*/
  	{
  		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
		$tpl = $base->_get_tpl('nursing_his_input.html');
		$tpl->defineDynamicBlock(array('row'));
		$pid=$this->get_var('pid');

  			$tpl->assign(array(
			'DATENOW'       => date('d-m-Y',time()),
			'VREGPID'        => $regpid,
			'VPID'           => $pid,
			'PID'           => $pid,
			
			'Frekuensi'         		=> $base->getLang('Frekuensi'),
			'Lama'						=> $base->getLang('Lama (Detik)'),
			'HIS_Rekap'					=> $base->getLang('HIS Rekap'),
			'Kekuatan'					=> $base->getLang('Kekuatan'),
			'Relaksasi'					=> $base->getLang('Relaksasi'),
			'Tetesan'					=> $base->getLang('Tetesan'),
			'Tanggal'					=> $base->getLang('Tanggal'),
			'Keterangan'				=> $base->getLang('Catatan'),
			'djj'						=> $base->getLang('DJJ'),
			'Simpan'					=> $base->getLang('Simpan'),
			'Form_Input_HIS'			=> $base->getLang('Input HIS'),
			'Jam'						=> $base->getLang('Jam'),
			'vtanggal'					=> '',
			'vfrekuensi'				=> '',
			'vlama'						=> '',
			'vkekuatan'					=> '',
			'vrelaksasi'				=> '',
			'vtetesan'					=> '',
			'vdjj'						=> '',
			'vketerangan'				=> '',
			'vjam'						=> '',
			
        ));
		
		// ------------------------------- List Nursing Notes -------------------------------------- //
        $sql = "SELECT a.regpid, a.jam,a.frekuensi,  a.lama, " .
                "to_char(a.tanggal,'YYYY-MM-dd') as tanggal, (SELECT d.name_real FROM person d WHERE d.pid=a.pid) as perawat, ".
                'a.kekuatan, a.relaksasi,a.tetesan,a.djj,a.keterangan,a.pid, '.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.pid) AS entry_by '.
                'FROM ops_his a  '.
				"WHERE a.regpid='{$regpid}' ";
		
		//$base->db->debug = true; 
		$rs = $base->dbQuery($sql);
		//$base->db->debug = false; 
		if($rs->EOF) $tpl->assign('row','');
		while(!$rs->EOF)
		{
			
			
			$tpl->assignDynamic('row',array(
				'VDATE'			=>	$d->dbtstamp2string($rs->fields['tanggal']),
				'vfrekuensi'	=>	$rs->fields['frekuensi'],
				'vlama'			=>	$rs->fields['lama'],
				'vkekuatan'		=>	$rs->fields['kekuatan'],
				'vrelaksasi'	=>	$rs->fields['relaksasi'],
				'vtetesan'		=>	$rs->fields['tetesan'],
				'vdjj'			=>	$rs->fields['djj'],
				'vnote'			=>	$rs->fields['keterangan'],
				'vnurse'		=>	$rs->fields['perawat'],
				'vhour'			=>	$rs->fields['jam'],
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
  
  
		$this->tpl=$tpl;
  
  	}/*}}}*/
	
	function sub_input_his($base)/*{{{*/
	{
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$created_id = $_SESSION['userdata']->pid;
	//	$sql = "select pid from regpatient where regpid = $regpid";
      //  $newpid = $base->dbGetOne($sql);
		
		$data=array();
		$data['regpid']		=$regpid;
		$data['frekuensi']	=$this->get_var('frekuensi');
		$data['lama']		=$this->get_var('lama');
		$data['kekuatan']	=$this->get_var('kekuatan');
		$data['relaksasi']	=$this->get_var('relaksasi');
		$data['tetesan']	=$this->get_var('tetesan');
		$data['djj']		=$this->get_var('djj');
		$data['keterangan']	=$this->get_var('keterangan');
		$data['tanggal']	=$this->get_var('tanggal');
		$data['pid']		= $created_id ;
		$data['jam']		=$this->get_var('jam');
				
		//$base->db->debug=true;
		$sql="SELECT * FROM ops_his WHERE 1=2";
		$hasil=$base->dbquery($sql);
			
		$sq = $base->db->getInsertSQL($hasil,$data);
        $ok = $base->dbquery($sq);			
		//$base->db->debug=false;
		
		
		//die("<script language='javascript'>window.location.replace('?mod=patient_ops&cmd=select_catper_bar&regpid=$regpid&pid=$newpid&var_be=6'); 
		die("<script language='javascript'>window.location.replace('?mod=patient_ops_input_his&regpid=$regpid&pid=$pid&".MYSID."');</script>");
	
	}/*}}}*/

// Fungsi untuk mengeluarkan menu pada link data Dasar (pasien rawat inap)
  function sub_data_dasar_ip_menu($base)/*{{{*/
  {
    $mod = $this->get_var('mod');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $tpl = $base->_get_tpl('data_dasar_ip_menu.html');
    $tpl->assign('VPID',$pid);
    $tpl->assign('VREGPID',$regpid);
    if($mod=='patient_data_dasar') $current_kajian='class="current"';
    if($mod=='check_list') $current_check='class="current"';
	if($mod=='kajian_pasien_dewasa') $current_dewasa='class="current"';
    if($mod=='kajian_pasien_anak') $current_anak='class="current"';
	if($mod=='kajian_pasien_bayi') $current_anak='class="current"';
	
    $tpl->assign('CURRENT_KAJIAN',$current_kajian);
    $tpl->assign('CURRENT_CHECK',$current_check);
	$tpl->assign('CURRENT_DEWASA',$current_dewasa);
	$tpl->assign('CURRENT_ANAK',$current_anak);
	$tpl->assign('CURRENT_BAYI',$current_bayi);
	

    $tpl->assign(array(
        'DATA_DASAR_PENGKAJIAN'=> $base->getLang('Data Dasar Pengkajian'),
        'CHECK_LIST'=> $base->getLang('Check List'),
		'PENGKAJIAN_PASIEN_DEWASA'=> $base->getLang('Pengkajian Pasien Dewasa'),
		'PENGKAJIAN_PASIEN_ANAK'=> $base->getLang('Pengkajian Pasien Anak'),
		'PENGKAJIAN_PASIEN_BAYI'=> $base->getLang('Pengkajian Pasien Bayi'),
        'SID'=> MYSID
        ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_diagnosa_del($base)/*{{{*/
  {
  		$pid=$this->get_var('pid');
  		$regpid = @intval($this->get_var('regpid'));
  		$kdid = $this->get_var('kdid');
		$catperid = $this->get_var('catperid');
		
		if($kdid) { # dokter
			$sqlu = "DELETE FROM kunjungan_dokter WHERE kdid = $kdid";
		} elseif($catperid) { # perawat
			$sqlu = "DELETE FROM ops_catper WHERE catperid = $catperid";
		} 
		$ok = $base->dbQuery($sqlu);
				
  		die("<script language=\"javascript\">window.location.replace('?mod=patient_ops_select_catper&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
  }/*}}}*/

// Fungsi untuk mengeluarkan menu pada link Progress note (pasien rawat inap)
  function sub_progress_notes_ip_menu($base)/*{{{*/
  {
    $mod = $this->get_var('mod');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $tpl = $base->_get_tpl('progress_note_ip_menu.html');
    $tpl->assign('VPID',$pid);
    $tpl->assign('VREGPID',$regpid);
    if($mod=='patient_ops_select_catper') $current_soap='class="current"';
    if($mod=='patient_keseimbangan_cairan') $current_grafik='class="current"';
    if($mod=='patient_diagnosa_diet') $current_diet='class="current"';
    if($mod=='patient_ops_select_diagnosa_perawat') $current_catat='class="current"';
    if($mod=='patient_ops_input_his') $current_his='class="current"';
    if($mod=='grafik_vital') $current_kontrol='class="current"';
    if($mod=='patient_ops_select_r2pp' || $mod=='patient_ops_edit_r2pp') $current_resume='class="current"';
    if($mod=='patient_outpatient_resepe_inap') $current_resep='class="current"';
    $tpl->assign('CURRENT_SOAP',$current_soap);
    $tpl->assign('CURRENT_GRAFIK',$current_grafik);
    $tpl->assign('CURRENT_DIET',$current_diet);
    $tpl->assign('CURRENT_CATAT',$current_catat);
    $tpl->assign('CURRENT_HIS',$current_his);
    $tpl->assign('CURRENT_KONTROL',$current_kontrol);
    $tpl->assign('CURRENT_RESUME',$current_resume);
    $tpl->assign('CURRENT_RESEP',$current_resep);

    $tpl->assign(array(
        'GRAFIK_KESEIMBANGAN'=> $base->getLang('Grafik Keseimbangan'),
        'DIAGNOSA_DIET'=> $base->getLang('Diagnosa / diet'),
        'CATATAN_PERAWATAN'=> $base->getLang('Catatan perawatan'),
        'HIS_INPUT'=> $base->getLang('HIS input'),
        'KONTROL_ISTIMEWA'=> $base->getLang('Kontrol istimewa'),
        'RESUME_MEDIS'=> $base->getLang('Resume Medis'),
	'RESEP ELEKTRONIK' => $base->getLang('Resep Elektronik'),
        'SID'=> MYSID
        ));

    $this->tpl = $tpl;
  }/*}}}*/

// Fungsi untuk mengeluarkan menu pada link CPOE (pasien rawat inap/jalan)
  function sub_cpoe_ip_menu($base)/*{{{*/
  {
    $mod = $this->get_var('mod');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
	
	if($pid=='' && $regpid != '')
		$pid = $base->dbgetone('SELECT pid FROM regpatient WHERE regpid='.$regpid);
	
    $tpl = $base->_get_tpl('cpoe_menu.html');
    $tpl->assign('VPID',$pid);
    $tpl->assign('VREGPID',$regpid);
				
    if($mod=='radiologi_detail_inap_soap_outpatient') $current_rad='class="current"';
    if($mod=='laboratory_detail_inap_soap') $current_laboratory='class="current"';
    if($mod=='lab_detail_inap_soap') $current_lab='class="current"';
    if($mod=='rehab_medik_order') $current_fisio='class="current"';
    if($mod=='nutrient_order_nohead') $current_diet='class="current"';
		if($mod=='hemodialisa_order') $current_hemo='class="current"';
	if(($mod=='rehab_medik_order')||($mod=='rehab_medik_order_dev')) $current_rehab='class="current"';
    

    $tpl->assign(array(
	 'CURRENT_REHAB'=> $current_rehab,
        'CURRENT_RAD'=> $current_rad,
        'CURRENT_LABORATORY'=> $current_laboratory,
        'CURRENT_LAB'=> $current_lab,
        'CURRENT_FISIO'=> $current_fisio,
        'CURRENT_DIET'=> $current_diet,
				'CURRENT_HEMO'=> $current_hemo,
        'RADIOLOGI'=> $base->getLang('Radiologi'),
        'LABORATORY'=> $base->getLang('Laboratory'),
        'LABORATORIUM'=> $base->getLang('Laboratorium'),
        'FISIOTERAPI'=> $base->getLang('Fisioterapi'),
        'DIETICIEN_ORDER'=> $base->getLang('Konsultasi Gizi'),
				'HEMODIALISA'=> $base->getLang('Hemodialisa'),
        'SID'=> MYSID
        ));

    $this->tpl = $tpl;
  }/*}}}*/
	
	// Fungsi untuk mengeluarkan menu pada link Progress note (pasien rawat jalan)
  function sub_progress_notes_op_menu($base)/*{{{*/
  {
    $mod = $this->get_var('mod');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
	$popup = $this->get_var('popup');
    $tpl = $base->_get_tpl('progress_note_op_menu.html');
    $tpl->assign('VPID',$pid);
    $tpl->assign('VREGPID',$regpid);
    if($mod=='soap_bar_outpatient') $current_soap='class="current"';
    if($mod=='patient_outpatient_ops_select_diagnosa_perawat') $current_catat='class="current"';
    if($mod=='patient_outpatient_resepe')$current_resep='class="current"';	
    if($mod=='pengkajian_pasien')$current_pp='class="current"';
    
    $tpl->assign('POP_UP',$popup);
	$tpl->assign('CURRENT_SOAP',$current_soap);
    $tpl->assign('CURRENT_CATAT',$current_catat);
    $tpl->assign('CURRENT_RESEP',$current_resep);	
    
    //add icep 290812
    $tpl->assign('CURRENT_PP',$current_pp);

    $tpl->assign(array(
        'CATATAN_PERAWATAN'=> $base->getLang('Catatan perawatan'),
	    'RESEP_ELEKTRONIC'=> $base->getLang('Resep Elektronik'),
        'PP'=> $base->getLang('Pengkajian Pasien'),
        'SID'=> MYSID
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_patient_list_ops_select_catper($base)/*{{{*/
  {
  	//$base->db->debug = true;
    //cek waktu
    //$awal = $this->myutime();
    $regpid = @intval($this->get_var('regpid'));
    $d = new dateparse;
    $tpl = $base->_get_tpl('patient_form_catper_window_ok.html');
    $tpl->defineDynamicBlock(array('row'));
    $pid=$this->get_var('pid');
    
    // disable page input
    $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
    if (!$dead)
    {
      if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f' AND regpid='1916'"))
       {
          $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
       }else{
          $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
       }
    }else{
      $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
    }

  $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
  $rs = $base->dbquery($sql);
  
  $sql9 = "SELECT 
            a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
      a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
      d.class_name, e.bed_nr,e.bed_prefix,
      (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
      (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e 
            WHERE 
      b.regpid='{$regpid}' AND
      b.parent_regpid IS NULL AND
      a.pid=b.pid AND 
      b.current_bed_nr=e.hbid AND
      e.hrid=c.hrid AND 
      c.hcid=d.hcid";	
    $rs9 = $base->dbquery($sql9);
  
  $tpl->assign(array(
        'TITLE'=>$base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
        'TANGGAL'=> $base->getLang('Tanggal'),
        'WAKTU'=> $base->getLang('Waktu'),
        'CATATAN_DOKTER'=> $base->getLang('Catatan Dokter'),
        'CATATAN_PERAWAT'=> $base->getLang('Catatan Perawat'),
        'CATATAN_DOKTER_S'=> $base->getLang('Catatan Dokter S'),
        'CATATAN_PERAWAT_S'=> $base->getLang('Catatan Perawat S'),
        'CATATAN_DOKTER_O'=> $base->getLang('Catatan Dokter O'),
        'CATATAN_PERAWAT_O'=> $base->getLang('Catatan Perawat O'),
        'CATATAN_DOKTER_A'=> $base->getLang('Catatan Dokter A'),
        'CATATAN_PERAWAT_A'=> $base->getLang('Catatan Perawat A'),
        'CATATAN_DOKTER_P'=> $base->getLang('Catatan Dokter P'),
        'CATATAN_PERAWAT_P'=> $base->getLang('Catatan Perawat P'),
        'DOKTER'=>$base->getLang('Dokter'),
        'PERAWAT'=> $base->getLang('Perawat'),
        'USE'=> $base->getLang('Gunakan Tanda Ini'),
        'TUTUP'=> $base->getLang('Tutup'),
        'SAVE'=> $base->getLang('Simpan'),
        'SID'=> MYSID
        ));

  $tpl->assign(array(
                                'VNOREG' => $this->get_admit_id($rs->fields('regpid')),
                'NAME_REAL' => $rs->fields('name_real'),
                'NAME_FAMILY' => $rs->fields['name_marga'],
                'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
                'KELAS' => $rs->fields['roomprefix'],
                'RUANG' => $rs9->fields['room_prefix'] ." ". $rs9->fields['room_nr'],
                'BED' => $rs9->fields['bed_prefix'] . " " . $rs9->fields['bed_nr'],
                'DATENOW' => date('d/m/Y',time()),
                'TIMENOW' => date('H:i'),
                'REGPID' => $rs->fields['regpid'],
                'PID' => $rs->fields['pid']
                             ));

  $sql2 = "SELECT * FROM v_visite WHERE regpid IN 
									(SELECT regpid FROM regpatient WHERE pid = $pid) AND notes <> 'Entry to system for billing concern' 
					ORDER BY tgl";
  //echo '<pre>'.$sql2.'</pre>';
  /* --------------------------------- New while by dadan --------------------------------- */
  $rs_dan = $base->dbquery($sql2);
	$rs2 = $base->dbquery($sql2);
  if ($rs2->EOF)  {
    $tpl->assign('row','');
  }
	$parsed = false;
	$started= false;
	$rs_dan->moveNext();
	$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);
	while(!$rs2->EOF)
	{
		$started= true;
		$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);
		if($rs2->fields['is_kunjungan']=='t')//Brarti data soap dokter
		{
			$soap_dok .= '<form style="margin: 5px;"><strong>'.$rs2->fields['nama'].'</strong>'.
										 $rs2->fields['notes'].
										 '<strong>'.$base->getLang('Entry To System By : ').'</strong><em>'.
										 $rs2->fields['input_by'].'</em> <strong>('.substr($rs2->fields['tgl'],11,5).')</strong>  <input name="bDel" type="button" id="bDel" value="Hapus" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&pid='.$pid.'&regpid='.$regpid.'&kdid='.$rs2->fields['rowid'].'&'.MYSID.'\');" />' .
										 "</form>";
		}
		else //Brarti data catatan perawat
		{			
			$notes_per .= '<form style="margin: 5px;"><strong>'.$rs2->fields['nama'].'</strong>'.
											$rs2->fields['notes'].
										 '<strong>'.$base->getLang('Entry To System By : ').'</strong><em>'.
										 $rs2->fields['input_by'].'</em> <strong>('.substr($rs2->fields['tgl'],11,5).')</strong> <input name="bDel" type="button" id="bDel" value="Hapus" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&pid='.$pid.'&regpid='.$regpid.'&catperid='.$rs2->fields['rowid'].'&'.MYSID.'\');" />' .
										 "</form>";
		}
		
		if($d->dbtstamp2string($rs2->fields['tgl']) != $nextTgl)
		{			
			$tpl->assignDynamic('row',array(
				'DATE' 				=> $d->dbtstamp2string($rs2->fields['tgl']),
				'TIME' 				=> substr($rs2->fields['tgl'],11,5),
				'VPERAWAT' 			=> $nama_per,
				'VCATATAN_PERAWAT' 	=> nl2br($notes_per),
				'VDOKTER' 			=> $nama_dok,
				'VCATATAN_DOKTER' 	=> nl2br($soap_dok),
				'ENTRY'  			=> '',
				'VENTRY' 			=> '',
			));
			$tpl->parseConcatDynamic('row');
			$nama_dok = '';
			$soap_dok = '';
			$nama_per = '';
			$notes_per = '';
			$parsed = true;
		}
		else
		{
			$parsed = false;
		}
		$rs2->moveNext();
		$rs_dan->moveNext();
	}
	if($parsed==false && $started==true)
	{
		$tpl->assignDynamic('row',array(
			'DATE' 				=> $d->dbtstamp2string($rs2->fields['tgl']),
			'TIME' 				=> substr($rs2->fields['tgl'],11,5),
			'VPERAWAT' 			=> $nama_per,
			'VCATATAN_PERAWAT' 	=> '<table border="3"><tr><td>'.nl2br($notes_per).'</td></tr></table>',
			'VDOKTER' 			=> $nama_dok,
			'VCATATAN_DOKTER' 	=> '<table><tr><td>'.nl2br($soap_dok).'</td></tr></table>',
			'ENTRY'  			=> $base->getLang('Entry To System By : '),
			'VENTRY' 			=> $rs2->fields['input_by'],
		));	
		$tpl->parseConcatDynamic('row');
	}
	/* --------------------------------- END New while by dadan --------------------------------- */

  //select dokter
  if($doc_id =='') $doc_id = $_SESSION['userdata']->pid;
  $sql = ("select nama,pid from list_dokter order by nama");
  $rs_dok =$base->dbquery($sql);
  $tpl->assign('VDOC',$rs_dok->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox" '.$combo_dokter.' '));
	
	// cek yang login apakah dokter, kalo dokter tutup SOAP NURSE, dokter jgn combo
	$rs_dok2 =$base->dbquery("SELECT is_doctor,name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid);
	$is_doctor = $rs_dok2->fields['is_doctor'];
	$nama_doc = $rs_dok2->fields['name_real'];	
	if($is_doctor=='t') 
	{
		$width_soap_doctor = 'width="100%"';
		$show_soap_nurse = 'width="0" style="visibility:hidden"';
		$tpl->assign('VDOC','<input type="hidden" name="doc_id" id="doc_id" size="20" value="'.$doc_id.'" />
													Dokter : '.$nama_doc.' ');
	}
	else
	{
		$width_soap_doctor = 'width="50%"';
		$show_soap_nurse = 'width="50%"';		
	}
	$tpl->assign(array(
			'SHOW_SOAP_NURSE'   => $show_soap_nurse,
			'WIDTH_SOAP_DOCTOR' => $width_soap_doctor
	));	
  
  // select perawat
  if($per_id =='') $per_id = $_SESSION['userdata']->pid;
  $sql = ("SELECT z.name_real AS perawat,z.pid FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid");
  $rs_nurse =$base->dbquery($sql);
  $tpl->assign('VNURSE',$rs_nurse->getmenu2('perawat_id',$per_id,true,false,0,'class="textbox"'));
  
  $sqi = "SELECT weight, height, pr, bmi, rr, temperatur, bp, alergi, head_circumference, obt_alergi 
  			FROM general WHERE regpid='$regpid' ORDER BY genid DESC LIMIT 1";
  $ri = $base->dbQuery($sqi);
  
  $tpl->assign(array(
  		'weight'	=>	$ri->fields['weight'],
		'height'	=>	$ri->fields['height'],
		'pr'	=>	$ri->fields['pr'],
		'bmi'	=>	$ri->fields['bmi'],
		'rr'	=>	$ri->fields['rr'],
		'bp'	=>	$ri->fields['bp'],
		'temperature'	=>	$ri->fields['temperature'],
		'alergi'	=>	$ri->fields['alergi'],
		'head_circumference'	=>	$ri->fields['head_circumference'],
		'obt_alergi'	=>	$ri->fields['obt_alergi'],		
  		));
  
  $this->tpl = $tpl;
  
  //$akhir = $this->myutime();
  //$beda = $akhir - $awal;
  //echo "<b>Time required: $beda</b><br>";
  }/*}}}*/

  function sub_patient_catper_add($base)/*{{{*/
  {  	
  	//$base->db->debug = true; # DEBUG
    $pid=$this->get_var('pid');
    $regpid=$this->get_var('regpid');
    $jam=$this->get_var('waktu');
    $tanggal=$this->get_var('tanggal');
	$tgl = explode("/",$tanggal);
	$tanggal = $tgl[2]."-".$tgl[1]."-".$tgl[0];
    $cat_dok="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=20><b>S : </b></td><td>".$this->P['cat_dokter_s']."</td></tr><tr><td valign=top width=20><b>O : </b></td><td>".$this->P['cat_dokter_o']."</td></tr><tr><td valign=top width=20><b>A : </b></td><td>".$this->P['cat_dokter_a']."</td></tr><tr><td valign=top width=20><b>P : </b></td><td>".$this->P['cat_dokter_p']."</td></tr></table>";
    $bag_perawat = $this->get_var('bag_perawat');	
	
    //$cat_dokter_s="<b>S : </b>".$this->get_var('cat_dokter_s')."<br>";
    //$cat_dokter_o="<b>O : </b>".$this->get_var('cat_dokter_o')."<br>";
    //$cat_dokter_a="<b>A : </b>".$this->get_var('cat_dokter_a')."<br>";
    //$cat_dokter_p="<b>P : </b>".$this->get_var('cat_dokter_p')."<br>";

    $cat_per="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=20><b>S : </b></td><td>".$this->P['cat_perawat_s']."</td></tr><tr><td valign=top width=20><b>O : </b></td><td>".$this->P['cat_perawat_o']."</td></tr><tr><td valign=top width=20><b>A : </b></td><td>".$this->P['cat_perawat_a']."</td></tr><tr><td valign=top width=20><b>P : </b></td><td>".$this->P['cat_perawat_p']."</td></tr></table>";
    
    //$cat_perawat_s="<b>S : </b>".$this->get_var('cat_perawat_s')."<br>";
    //$cat_perawat_o="<b>O : </b>".$this->get_var('cat_perawat_o')."<br>";
    //$cat_perawat_a="<b>A : </b>".$this->get_var('cat_perawat_a')."<br>";
    //$cat_perawat_p="<b>P : </b>".$this->get_var('cat_perawat_p')."<br>";

//		$base->db->debug = true;
		
    $doc_id=@intval($this->get_var('doc_id'));
	
	
	
    $perawat=$this->get_var('perawat_id');
    $is_cat=$this->get_var('is_catatan');
    $is_cito=$this->get_var('is_cito','f');
    if (!$is_cat) $is_cat='f';
    $create_id=$_SESSION['userdata']->pid;
    $hcid=$this->get_var('hcid');
//	 echo ("tanggal  {$tanggal}<br />");
//    $tgl_kunj = substr($tanggal,6,4).'-'.substr($tanggal,3,2).'-'.substr($tanggal,0,2).' '.$jam.':00';
    $tgl_kunj = $tanggal.' '.$jam.':00';//
//	 echo ("tanggal  {$tgl_kunj}");
   //$cat_dok = $cat_dokter_s.$cat_dokter_o.$cat_dokter_a.$cat_dokter_p; 
    //$cat_per = $cat_perawat_s.$cat_perawat_o.$cat_perawat_a.$cat_perawat_p; 

    
    $sql="SELECT a.hcid FROM hotel_class a,hotel_room b,hotel_bed c,regpatient d WHERE (d.regpid=$regpid AND d.current_bed_nr=c.hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
    $rs = $base->dbquery($sql);
    $hcid = $rs->fields['hcid'];
	
	$sqi = "SELECT weight, height, pr, bmi, rr, temperatur, bp, alergi, head_circumference, obt_alergi
			FROM general WHERE regpid='".$regpid."' ORDER BY genid DESC LIMIT 1";
	$ri = $base->dbQuery($sqi);
	
	$weight = $ri->fields['weight'];
	$height = $ri->fields['height']; 
	$pr = $ri->fields['pr']; 
	$bp = $ri->fields['bp']; 
	$bmi = $ri->fields['bmi'];
	$rr = $ri->fields['rr'];
	$temperature = $ri->fields['temperatur'];
	$alergi = ($ri->fields['alergi']!='')?$ri->fields['alergi']:'f';
	$head_circumference = $ri->fields['head_circumference'];
	$obt_alergi = $ri->fields['obt_alergi'];
	
		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
		$ok = true;
	
    //ditutup kusus prikasih visitnya di add weh di visitnya biasa	
    /*if($this->P['Submit'] !='' && $doc_id !='')
    {
      // insert kunjungan dokter
      $sql1="INSERT INTO kunjungan_dokter(pid,regpid,diagnosa,tgl_kunjungan,modify_id,create_id,hcid, weight, height, pr, bmi, rr, temperature, alergi, head_circumference, obt_alergi, bp, is_cito) VALUES ('{$doc_id}','{$regpid}','{$cat_dok}','{$tgl_kunj}','{$create_id}','{$create_id}','{$hcid}', '{$weight}', '{$height}', '{$pr}', '".intval($bmi)."', '{$rr}', '{$temperature}', '{$alergi}', '{$head_circumference}', '{$obt_alergi}', '{$bp}', '{$is_cito}')";
      if($ok) $ok = $base->dbquery($sql1); 
    }*/
    
    if($this->P['Submit'] !='' && $perawat !='')
    {
      // insert ops_catper
      $sql2="INSERT INTO ops_catper(regpid,pid,catatan,jam,tanggal,is_catatan,bag_perawat,create_id) VALUES ('{$regpid}','{$perawat}','{$cat_per}','{$jam}','{$tanggal}','{$is_cat}','$bag_perawat','{$create_id}')";
      if($ok) $ok = $base->dbquery($sql2);
    }
		
	if(!$ok || $base->db->debug) {
		$base->db->rollBackTrans();
		die('DEBUG');
	} else {
		$base->db->commitTrans();
	}
	$base->kcfg['soft_error'] = false;
	
	// BEGIN HAEKAL : 13 November 2007
	// Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data 
	// Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
	if($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
	{
		echo '<script language="javascript">
				alert(\''.$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan').' \n , '.$base->getLang('MAKA KUNJUNGAN DOKTER TIDAK MASUK BIAYA').' \n '.$base->getLang('Silahkan hubungi bagian keuangan').' !\');
				</script>
				';
	}	
	// END HAEKAL : 13 November 2007

    //$this->patient_list_ops_select_catper($base);
    die("<script language=\"javascript\">window.location.replace('?mod=patient_ops_select_catper&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
  }/*}}}*/

    function sub_print_catper($base)/*{{{*/
    {
        $regpid = $this->get_var('regpid');
        $d = new dateparse;
        $tpl = $base->_get_tpl('catper_print.html');
        $tpl->defineDynamicBlock('row');
        $pid=$this->get_var('pid');

        $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
        $rs = $base->dbquery($sql);

    $sql9 = "SELECT
            a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
            a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
            d.class_name, e.bed_nr,e.bed_prefix,
            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
            (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
            b.regpid='{$regpid}' AND
            b.parent_regpid IS NULL AND
            a.pid=b.pid AND
            b.current_bed_nr=e.hbid AND
            e.hrid=c.hrid AND
            c.hcid=d.hcid
            ";
    //$rs9 = $base->dbquery($sql9);

    $tpl->assign(array (
                            'TITLE_CAT' => $base->getLang('CATATAN PERKEMBANGAN'),
                            'TITLE'=> $base->getLang('CATATAN PERKEMBANGAN'),
                            'NRM'=> $base->getLang('No. Rekam Medis'),
                            'NPASIEN'=> $base->getLang('Nama Pasien'),
                            'SEX'=> $base->getLang('Jenis Kelamin'),
                            'UMUR'=>$base->getLang('Umur'),
                                'RUANG' => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
                                'BED' => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
                            'TGL_MSK'=>$base->getLang('Tanggal Masuk'),
                            'TGL'=>$base->getLang('Tanggal'),
                            'DOKTER'=>$base->getLang('Dokter'),
                            'PERAWAT'=>$base->getLang('Perawat'),
                            ));

        $sql= "SELECT *,AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
        $rs=$base->dbquery($sql);
        $umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));
        $sqldate="SELECT reg_date from regpatient WHERE pid=$pid";
        $rsdate=$base->dbquery($sqldate);
        $tpl->assign(array(
                            'VNORM' => $this->get_medical_record_id($this->get_var('pid')),
                            'VNPASIEN'=> $rs->fields('name_real').' '.$rs->fields('name_marga'),
                            'VSEX'    => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
                            'VUMUR'=> $umur,
                            'VTGL_MSK'=> substr($rsdate->fields['reg_date'],0,10)
                          ));

    $sql2 = "SELECT * FROM v_visite WHERE regpid=$regpid ORDER BY tgl";
    $rs2 = $base->dbquery($sql2);
    $count_row= $rs2->RecordCount();
    if ($rs2->EOF)  {
        $tpl->assign('row','');
    }
    $NO=1;$i=1;
    while (!$rs2->EOF)
    {
            $lewat=FALSE;
            $kunjungan=$rs2->fields['is_kunjungan'];
            $cur = $rs2->CurrentRow();
            $rowid1=$rs2->fields['rowid'];
            $tempdate1=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam1=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan1 = $rs2->fields['is_kunjungan'];
            $tempnote1 = $rs2->fields['notes'];
            $entry1=$base->getLang('<br>Entry To System By :');
      			$ventry1=$rs2->fields['input_by'];

            if ($tempkunjungan1=='f')
            {
                $tempperawat1=$rs2->fields['nama'];
                $tempcek1 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter1=$rs2->fields['nama'];
                $entry1=$base->getLang('<br>Entry To System By :');
        $ventry1=$rs2->fields['input_by'];
            }
            $cur+=1;
            $rs2->Move($cur);
            $rowid2=$rs2->fields['rowid'];
            $tempdate2=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam2=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan2 = $rs2->fields['is_kunjungan'];
            $tempnote2 = $rs2->fields['notes'];
            $entry2=$base->getLang('<br>Entry To System by :');
      $ventry2=$rs2->fields['input_by'];
            if ($tempkunjungan2=='f')
            {
                $tempperawat2=$rs2->fields['nama'];
                $tempcek2 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter2=$rs2->fields['nama'];
                $entry2=$base->getLang('<br>Entry To System By :');
        $ventry2=$rs2->fields['input_by'];

            }

            if (($tempdate1==$tempdate2)&&($tempjam1==$tempjam2))
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $tempdate1,
                        'TIME' => $tempjam1
                                    ));
                if (($tempkunjungan1=='f')&&($tempkunjungan2=='t'))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => $tempperawat1,
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT' => nl2br($tempnote1),
                        'VDOKTER' => $tempdokter2,
                        'VCATATAN_DOKTER' => nl2br($tempnote2),
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry2,
            						'VENTRY' =>$ventry2,
										));
										$lewat=TRUE;
										$NO++;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='f'))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => $tempperawat2,
                        'VCATATAN_PERAWAT' =>nl2br($tempnote2),
                        'VDOKTER' => $tempdokter1,
                        'VCATATAN_DOKTER' =>nl2br($tempnote1),
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry1,
            						'VENTRY' =>$ventry1,
                                ));
                        $lewat=TRUE;
                        $NO++;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='t')&&($rowid1!=$rowid2))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => $tempdokter1,
                        'VCATATAN_DOKTER' =>nl2br($tempnote1),
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => $tempdokter2,
                        'VCATATAN_DOKTER2' =>nl2br($tempnote2),
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry1.'<br>'.$entry2,
            						'VENTRY' =>$ventry1.'<br>'.$ventry2,
                        ));
                        $lewat=TRUE;
                        $NO++;

                }
                elseif (($tempkunjungan1=='f')&&($tempkunjungan2=='f')&&($rowid1!=$rowid2))
                {
										echo 'test 1';

                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => $tempperawat1,
                        'VCATATAN_PERAWAT' =>nl2br($tempnote1),
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' =>'',
                        'VPERAWAT2' => $tempperawat2,
                        'VCATATAN_PERAWAT2' =>nl2br($tempnote2),
                        'VDOKTER2' =>'',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>'',
												'VENTRY' =>'',
                        ));
                    $lewat=TRUE;
                    $NO++;
                }
                else
                {
                    $cur-=1;
                    $rs2->Move($cur);
                }
            }
            else
            {
                $cur-=1;
                $rs2->Move($cur);
            }

            IF (($kunjungan=='f')&&(!$lewat))
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => $rs2->fields['nama'],
                        'VCATATAN_PERAWAT' => nl2br($rs2->fields['notes']),
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' => '',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>'',
            						'VENTRY' =>'',
                        ));
                        $NO++;
            }
            ELSEIF (!$lewat)
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => $rs2->fields['nama'],
                        'VCATATAN_DOKTER' => nl2br($rs2->fields['notes']),
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$base->getLang('<br>Entry To System By :'),
           						 'VENTRY' =>$rs2->fields['input_by'],
                        ));
                        $NO++;
            }
            $last_regpid=$rs->fields['regpid'];
            if ($NO==2)
            {
                $tpl->assignDynamic('row','CSSTYPE','TDBorder');
            }
            elseif ($count_row==$i)
            {
                $tpl->assignDynamic('row','CSSTYPE','TDBorder');
            }
            else
            {
                $cur=$rs2->CurrentRow();
                $cur++;
                $rs2->Move($cur);
                if ($last_regpid==$rs2->fields['regpid']) $tpl->assignDynamic('row','CSSTYPE','border_1');
                else $tpl->assignDynamic('row','CSSTYPE','TDBorder');
                $cur--;
                $rs2->Move($cur);
            }
                $tpl->parseConcatDynamic('row');
                $rs2->MoveNext();
                $i++;
    }
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_patient_subspecialist($base, $err='', $tit='') /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_subspecialist.html');
		$regpid = $this->get_var('regpid');
		$is_subsp = $base->dbGetOne("select is_subspecialist from regpatient where regpid='$regpid'");
		
		$tpl->assign(array(
			'REGPID'	=> $regpid,
			'PID'		=> $this->get_var('pid'),
			'ERRMSG'	=> ($err!='')?$err:'&nbsp;',
			'STAT'		=> $base->getLang('Status Konsul'),
			'VSTAT'		=> ($is_subsp=='f')?''.$base->GetLang('std').'':'Sub Specialist',
			'TITLE'		=> ($is_subsp=='f')?''.$base->getLang('Aksi ini akan mengubah pasien ke Konsul Sub Spesialist').'':''.$base->getLang('Aksi ini akan mengubah pasien ke Konsul biasa').'',
			'ENTER'		=> $base->getLang('Password Otorisasi'),
			'SUBMIT'	=> 'Submit',
			'CLOSE'		=> 'Close',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_patient_subspecialist_act($base) /*{{{*/
	{
		$log_id = $_SESSION['userdata']->login_id;
		$regpid = $this->get_var('regpid');
		$pass = $this->get_var('pass');
		$sql = "select login_pass from web_users where login_id='$log_id'";
		$old_pass = $base->dbGetOne($sql);
		if(md5($pass) == $old_pass)
		{
			$is_subsp = $base->dbGetOne("select is_subspecialist from regpatient where regpid='$regpid'");
			//die($is_subsp);
			$data['is_subspecialist'] = ($is_subsp=='f')?'t':'f';
			$sql = "select is_subspecialist from regpatient where regpid='".$regpid."'";
			$rs  = $base->dbquery($sql);
			$sqlu= $base->db->getUpdateSql($rs,$data);
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = $base->dbQuery($sqlu);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				//die('gagal');
			}
			else
			{
				$base->db->commitTrans();
			}
			$base->kcfg['soft_error'] = false;
			die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		}
		else
		{
			$this->sub_patient_subspecialist($base, $err='Password Masih Salah');
		}
		
	} /*}}}*/

    // {{{ sub_patient_change_bill_status()

    function sub_patient_change_bill_status(&$base)
    {
      $regpid = $this->get_var('regpid', '');
      $errmsg = '';
      $out=$this->get_var('kembali','');
	  $act=$this->get_var('act','');
	  
	  //$base->db->debug = true;
	  
      if(!empty($regpid))
      {
        $prev_bill_stat = $base->dbGetOne($sq="select bill_status from regpatient where regpid='$regpid'");
        $krl=$base->dbGetOne("select is_discharged from regpatient where regpid='$regpid'");
      }
	    
	  // kalau sudah ada yang di merge tidak boleh batal keluar
	  if($out=='yes')
	  {
		 $check_merge = $base->dbgetone("SELECT count(bprid) FROM bill_patient_row WHERE old_regpid = ".$regpid);
		 if($check_merge > 0)
		 	die("<script>alert('Ada tagihan yang di merge. Lakukan cancel merge terlebih dahulu'); window.close();</script>"); 
	  }
	  
       if($out=='yes' && $act =='pilihkamarlain')return $this->_batal_keluar($base);
	  
		//if dihandap didisabeul ku sayah & tutupna oge
		//if (isset($this->P['doAuth'])) {
		
		$rawat_jalan = $this->get_var('rawat_jalan');
	
		if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
		{
			if($rawat_jalan == 'yes')
			{
				$base->dbQuery("UPDATE regpatient 
								SET is_discharged = 'f' ,
									discharge_date = null
								WHERE regpid = ". $regpid);
			}
			else
			{
				if (!empty($regpid)) 
				{
					if($out=='yes')return $this->_batal_keluar($base);
					#$new_bill_stat[0] = 1;
					#$new_bill_stat[1] = 0;
					#$new_bill_stat[2] = 1;
					
					$new_bill_stat[0] = 2;
					$new_bill_stat[1] = 0;
					$new_bill_stat[2] = 0;
					$base->dbQuery('UPDATE regpatient SET bill_status = '.$new_bill_stat[$prev_bill_stat].' ,validator_id='.$_SESSION['userdata']->pid.' '.
								   'WHERE regpid = ' . $regpid);
				}
			}
			
			$hcid = $this->get_var('hcid');
			$hnsid = $this->get_var('hnsid');
			
			die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		} else {
			$errmsg = 'Password salah';
		}
		//}
		
		switch($prev_bill_stat)
		{
			case 0 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien siap pulang</b>');break;
			case 1 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien belum siap pulang</b>');break;
			case 2 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien belum siap pulang <br>(tagihan belum di konfirmasi)</b>');break;
			default : $alertmsg= $base->getLang('Status tagihan pasien akan diubah');
		}
        
    $this->tpl =& $base->_get_tpl('form_auth.html');
		
	if($rawat_jalan == 'yes')  // untuk pasien rawat jalan
	{
		$alertmsg = $base->getLang('Status registrasi pasien akan menjadi registrasi aktif.');
	}
	else  // untuk pasien rawat inap
	{
		if(($krl=='t')&&($out=='yes'))
		{
		  $alertmsg=$base->getLang('Batal Keluar');
		  
		  $last_bed = $base->dbgetone("SELECT b.current_bed_nr 
									   FROM regpatient b
									   WHERE b.regpid = ".$regpid);
		  //echo $last_bed;
		  $hotelbed=$base->dbGetOne("SELECT b.current_bed_nr 
									 FROM regpatient b
									 WHERE b.is_inpatient='t' AND b.is_discharged IS FALSE AND 
										   b.current_bed_nr = ".$last_bed." 
									 LIMIT 1 ");
		  //echo $hotelbed;
		  if(!empty($hotelbed))
		  {
			  $alertmsg.='<br /><blink><font color=blue> '.$base->getLang('KAMAR SUDAH TERISI OLEH PASIEN LAIN').'</font></blink>';
		  }
		  
		  $is_billed=$base->dbGetOne("SELECT bpid FROM bill_patient WHERE regpid='{$regpid}' LIMIT 1");
		  if(!empty($is_billed))
		  {
			$alertmsg=$base->getLang('Billing pasien sudah dibuat. <br /> Cancel billing pasien terlebih dahulu');
			$this->tpl->defineDynamicBlock(array('out'));
			$this->tpl->Assign('out','<input type="button" name="close" value="Tutup" class="buttons" onClick="window.close();">');
		  }
		}
	}
	
    if(($krl=='t')&&($out!='yes'))
    {
       $this->tpl->defineDynamicBlock(array('out'));
       $this->tpl->Assign('out','<input type="button" name="close" value="Tutup" class="buttons" onClick="window.close();">');
       $alertmsg=$base->getLang('Status pasien sudah keluar');
    }
        $this->tpl->assign(array(
            'NOTE'  => $base->getLang('Catatan'),        
            'ERRMSG'    => $errmsg,
            'ACTION'    => '?' . $_SERVER['QUERY_STRING'], 
            'ALERTMSG'  => $alertmsg,
            'TITLE'     => $base->getLang('Otorisasi'),
            'PASSWD'    => $base->getLang('Password'),
            'LOGIN'     => (!empty($hotelbed)) ? $base->getLang('Pilih kamar lain') : $base->getLang('OK'),
            'CLOSE'     => $base->getLang('Tutup')
        ));
    }

    // }}}

    function _batal_keluar($base)/*{{{*/
    {
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$act = $this->get_var('act');
		
		if($act!='pilihkamarlain')
		{
			$last_bed = $base->dbgetone("SELECT b.current_bed_nr 
										   FROM regpatient b
										   WHERE b.regpid = ".$regpid);
			  //echo $last_bed;
			$hotelbed=$base->dbGetOne("SELECT b.current_bed_nr 
										 FROM regpatient b
										 WHERE b.is_inpatient='t' AND b.is_discharged IS FALSE AND 
											   b.current_bed_nr = ".$last_bed." 
										 LIMIT 1 ");
			if($hotelbed!='')
			{	
				die("<script>window.location.replace('?mod=hotelservice_view&act=batalkeluar&regpid=".$regpid."&pid=".$pid."&".MYSID."')</script>");
			}
			
			$sqlgantihotelbed = "hbid IN   (SELECT b.current_bed_nr 
											FROM regpatient b
								 			WHERE (b.regpid='{$this->Q['regpid']}' OR b.parent_regpid='{$this->Q['regpid']}') AND 
													b.is_inpatient='t')";
		}
		else
		{
			$newhbid = $this->get_var('hbid');
			$sqlgantikamar = ", current_bed_nr = ".$newhbid;
			$sqlgantihotelbed = " hbid = ".$newhbid;
		}
		
		$sql="SELECT * FROM patient_bed_usage WHERE regpid='{$this->Q['regpid']}' ORDER BY pbuid DESC LIMIT 1";
		$rs=$base->dbquery($sql);
		 
		$start_booked=$rs->fields['start_date'];
		$sql=array();
		
		$sql[] = "UPDATE regpatient
				  SET   is_discharged='f',
						discharge_date=NULL,
						modify_id = '{$_SESSION['userdata']->pid}',
						is_in_dept = 't',
						reg_status = '{$this->P['reg_status']}'
						".$sqlgantikamar."
				  WHERE regpid='{$this->Q['regpid']}' OR parent_regpid='{$this->Q['regpid']}'";
				  
		$sql[] = "UPDATE hotel_bed
				  SET   is_booked='t',
						start_booked='{$start_booked}',
						modify_id='{$_SESSION['userdata']->pid}',
						modify_time=NOW()
				  WHERE ".$sqlgantihotelbed;
						
		 $sql[] = "DELETE FROM patient_bed_usage WHERE pbuid='{$rs->fields['pbuid']}'";
		 
		 $base->kcfg['soft_error'] = true;
		 $base->db->beginTrans();
		 $ok=true;
		 foreach($sql as $k=>$v)
		 {
		   if(!$ok)break;
		   $ok=$base->dbquery($v);
		 }
		 
		 if($base->db->debug == true)
		 {
		     $base->db->rollBackTrans();
			 die(' DEBUG ');
		 }
		 
		 if(!$ok)
		 {
		   $base->db->rollBackTrans();
		 }
		 else
		 {
		   $base->db->commitTrans();
		 }
		 $base->kcfg['soft_error'] = false;
		 
		 die('<script language="javascript" type="text/javascript">'.
			 'if (window.opener) {' .
			 'window.opener.location.replace(window.opener.location);' .
			 '}'.
			 'window.close();'.
			 '</script>');
    }/*}}}*/
    
    function _fill_static_patient_admit($base,&$tpl)/*{{{*/
    {
    
    // combo paket melahirkan
    $sql = "(select 'NOT PACKAGE',0) UNION ALL (Select paket_name, paket_id from paket_list where is_delete ='f')";
    $res =& $base->dbQuery($sql);
    $cbo_paket = $res->getMenu2('paket_id', $paket_id, false,false, 0, 'class=textbox');
	//tombol cetak jp, jika bukan dijamin hidden... cek pidnya jika ga ada ganti regpid
	$upid = $this->get_var('pid','');
	if($upid==''){
		$regpid = $this->get_var('regpid');
		$upid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
	}
	$def_firm_person = $this->check_default_insurance_person($base,$upid);
	if(!empty($def_firm_person['ifirm_id'])){
		$cetak_jp = "<input type='button' onclick=\"popFullScreen2('?mod=formulir_jaminan&print=no&regpid=".$this->get_var('regpid')."&".MYSID."');return false;\" value='Formulir Jaminan' name='cetak'>";
	}else{
		$cetak_jp = '';
		$cetak_jp = "<input type='button' onclick=\"popFullScreen2('?mod=formulir_jaminan&print=no&regpid=".$this->get_var('regpid')."&".MYSID."');return false;\" value='Formulir Jaminan' name='cetak'>";
	}
			
        $tpl->assign(array(
		'CETAK_JP'		=> $cetak_jp,
		
        'SID'   					=> MYSID,
        'NOREG'    				=>   $base->getLang('No.Registrasi'),
        'Keterangan'			=>$base->getLang('keterangan'),
        'No. Urut'				=>$base->getLang('No. Urut'),
        'Pagi'						=>$base->getLang('pagi'),
        'Sore'						=>$base->getLang('sore'),
        'TGLREG'    			=> $base->getLang('Tgl.Registrasi'),
        'NORM'    				=> $base->getLang('No. Rekam medis'),
        'NAMA_PASIEN'    	=> $base->getLang('Nama Pasien'),
        'NAMA_KELUARGA'   => $base->getLang('Nama Keluarga'),
        'BIRTH'    				=> $base->getLang('Tgl.Lahir'),
        'JK'    					=> $base->getLang('Jenis Kelamin'),
        'ALAMAT_RUMAH'    => $base->getLang('Alamat Rumah'),
        'PAKET'						=> $base->getLang('PAKET'),
        'Paket'						=> $base->getLang('Paket'),
        'PATIENT_TYPE' 		=> $base->getLang('Tipe Pasien'),
        'KELAS'   				=> $base->getLang('Kelas'),
        'NAMA_DOKTER'   	=> $base->getLang('Dokter Praktek'),
        'SESI_PERIKSA'   	=> $base->getLang('Waktu Praktek'),
        'KLINIK_/_DEPARTMENT' => $base->getLang('Klinik/Unit Tujuan'),
        'KAMAR_/_RUANG'   		=> $base->getLang('Kamar/Ruang'),
        'NO._TEMPAT_TIDUR'   	=> $base->getLang('No Tempat Tidur'),
        'NAMA_DOKTER'			=> $base->getLang('Dokter Pemeriksa'),
        'DOCTOR'					=> $base->getLang('Dokter Pemeriksa'),
        'DEPT'  					=> $base->getLang('Poly/Unit Layanan'),
        'No.Urut'					=> $base->getLang('No urut'),
        'DIAGNOSA_AWAL'   => $base->getLang('Diagnosa Awal'),
        'DIRUJUK_OLEH'   	=> $base->getLang('Dirujuk'),
        'POLI'			 			=> $base->getLang('Poli'),
        'TERAPI'   				=> $base->getLang('Terapi'),
        'CATATAN_RUJUKAN' => $base->getLang('Diagnosa Awal'),
        'KAMAR_TUJUAN'   	=> $base->getLang('Kamar Tujuan'),
        'Ke_Kamar_Inap'   => $base->getLang('Ke Kamar Inap'),
        'Ke_Kamar_Observasi' 	=> $base->getLang('Ke Kamar Observasi'),
        'PROSEDURE_MSK'				=>$base->getLang('Prosedur Masuk RS'),
        'Kelas_berbeda_bila_pasien_titipan'=>$base->getLang('kelas berbeda bila pasien titipan, <strong>kosongkan</strong> jika bukan pasien titipan.'),
        'Langsung_Rawat_Inap'	=>$base->getLang('Langsung rawat inap'),
        'Unit_Darurat'				=>$base->getLang('Unit Darurat'),
        'Unit_Rawat_Jalan'		=>$base->getLang('Unit rawat jalan'),
        'Dalam_Brawijaya'			=>$base->getLang('Dalam RS'),
        'Luar_Brawijaya'			=>$base->getLang('Luar RS'),
	    'IYAA'				=>$base->getLang('Pasien Titipan'),
	    'TIDAKK'				=>$base->getLang('Bukan Titipan'),
        'Nama_Dokter'					=>$base->getLang('Nama Dokter'),
        'Keinginan Sendiri'		=>$base->GetLang('Inisiatif Sendiri'),
        'Askes'								=>$base->getLang('Askes'),
        'Nama'								=>$base->getLang('Nama'),
		'Telp'								=>$base->getLang('No. Telp'),
        'Alamat'							=>$base->getLang('Alamat'),
        'Inisiatif_Sendiri'		=>$base->getLang('Inisiatif Sendiri'),
        'TIPE_PEMBAYARAN'   	=> $base->getLang('Tipe Pembayaran'),
        'ASURANSI'   					=> $base->getLang('Asuransi'),
        'PERUSAHAAN'   				=> $base->getLang('Perusahaan'),
        'BAYAR_CASH'   				=> $base->getLang('Bayar Cash'),
        'PERUSAHAAN_/_ASURANSI'   => $base->getLang('Perusahaan/Asuransi'),
        'PETUGAS_REGISTRASI'   		=> $base->getLang('Registrasi Oleh'),
        'Status_Tagihan'			=> $base->getLang('Status Tagihan'),
        'Dokter'		=> $base->getLang('Dokter'),
        'Umum'			=> 	$base->getLang('Umum'),
        'Perusahaan'	=> 	$base->getLang('Perusahaan'),
        'Karyawan'		=> 	$base->getLang('Karyawan'),
        'Khusus'			=> 	$base->getLang('Khusus'),
        'SAVE'   			=> 	$base->getLang('Simpan'),
        'BATAL'   		=> 	$base->getLang('Batal'),
        'TUTUP'   		=> 	$base->getLang('Tutup'),
        'PENJAMIN' 		=> 	$base->getLang('Penjamin'),
        'PENJAMIN_A'	=>	$base->getLang('Perusahaan'),
        'Ringkasan_Klinis'=>$base->getLang('Ringkasan Klinis'),
        'BAGIAN'  		=>	$base->getLang('Bagian'),
        'GROUP'			=>	$base->getLang('Group'),
        'NOPEG'			=>	$base->getLang('No Pegawai / no polis'),
        'NAMAPEG'		=>	$base->getLang('Nama Pegawai'),
        'HUBPEG'		=>	$base->getLang('Hubungan'),
        'TIPE_JAMIN'	=>	$base->getLang('Jaminan'),
        'Semua_kecuali_komponen_layanan_yang_tidak_dijamin'=>$base->getLang('Semua kecuali komponen layanan yang tidak dijamin'),
        'Jaminan_dengan_sejumlah_uang'=>	$base->getLang('Jaminan dengan sejumlah uang'),
        'MCU_KOOR'		=> 	$base->getLang('Koordinator Team'),
        'KLS_MIN'		=>	$base->getLang('Kelas Yang Diminta'),//('Jatah Pasien')
        'KASUS_POLISI'	=> 	$base->getLang('Kasus Polisi'),
        'PERLU_VISUM'	=> 	$base->getLang('Perlu Visum'),
        'REG_REASON'	=> 	$base->getLang('Jenis Kasus'),
        'EMERGENCY_TYPE'	=> 	$base->getLang('Tipe Emergensi'),
        'Umum'				=>	$base->getLang('Umum'),
        'Perusahaan'		=>	$base->getLang('Perusahaan'),
        'Karyawan'			=>	$base->getLang('Karyawan'),
        'Khusus'			=>	$base->getLang('Khusus'),
        'Dalam_Rumah_Sakit'	=>	$base->getLang('Dalam Rs'),
        'Luar_Rumah_Sakit'	=>	$base->getLang('Luar Rs'),
        'Keinginan_Sendiri'	=>	$base->getLang('Inisiatif Sendiri'),
        'Tindakan'			=>	$base->getLang('Tindakan'),
        'JADWAL'			=>	$base->getLang('Jadwal'),
        'PILIH PAKET'		 => $base->getlang('Pilih Paket'),
        'Pilih Paket Tindakan'=>$base->getlang('Pilih Paket Tindakan'),
        'Ke_OK'				=>	$base->getLang('Ke OK'),
        'Ke_VK'				=>	$base->getLang('Ke VK'),
        'NAMA KONTAK'	=>	$base->getLang('Nama Kontak'),
        'CBO_PAKET'		=>	$cbo_paket,
        'Tanggal'			=>	$base->getLang('Tanggal Input'),
        'User'				=>	$base->getLang('User'),
        'Penjamin'		=>	$base->getLang('Penjamin'),
        'Asal'				=>	$base->getLang('Asal'),
        'Ke'					=>	$base->getLang('Ke'),
        //add icep 15-3-12
        'MOBILE_NR'=> $base->getlang('Nomor HP'),
        'PH_NR'=> $base->getlang('Nomor Telepon'),
        'PHONE_MOBILE_NR'=> $base->getlang('Nomor Telepon'),
        'ALAMAT_BEBAS'=> $base->getlang('Alamat Rumah'),
        'PHONE_MOBILE_NR2' => $base->getlang('Handphone'),
        'Set_Paket' => $base->getlang('Set Paket'),

		));
		
		
    }/*}}}*/

    /** untuk add admit */
    function _fill_dynamic_patient_admit($base,$upid,$rs,$d,&$tpl)/*{{{*/
    {
		// PASIEN tipe, untuk mempermudah registrasi pasien
		unset($this->Q[$base->kcfg['sess_name']]);
		$i = 0;
		foreach($this->Q as $k => $v)
		{
			if($k=='pop_win') continue;
			if($k=='pop_jadwal') continue;
			$tanda = ($i==0) ? '?':'&';
			$on_ch_pasien_tipe .= $tanda.$k.'='.$v;
			$i++;
		}
		$firm_id_upid = $base->dbGetOne("SELECT ifirm_id FROM person WHERE pid={$upid}");
		$on_ch_pasien_tipe .= '&reload=yes&'.MYSID;
		$ifirm_id_v=$this->get_var('ifirm_id',$firm_id_upid);
		$pasien_tipe = $this->get_var('pasien_tipe');
		$check_pt_umum = ($pasien_tipe=='umum')?'checked':'';
		$check_pt_askes = ($pasien_tipe=='askes')?'checked':'';
		$check_pt_perusahaan = ($pasien_tipe=='perusahaan')?'checked':'';
		$check_pt_karyawan = ($pasien_tipe=='karyawan')?'checked':'';
		$check_pt_khusus = ($pasien_tipe=='khusus')?'checked':'';
		$check_pt_umum = ($pasien_tipe=='')?'checked':'';
		// ------------------------------------------------
		$peid = $this->get_var('peid');


                

		// check apa tpp umum apa tpp perusahaan
		//$sqc = "select wgid from web_group where wgid in()";
		
		/*
		$group_perm = $base->dbGetOne("select webgroups from web_users where login_id = " . $_SESSION['userdata']->login_id);
		$group_perm = unserialize ($group_perm);		
		*/
		
/*		$ok = FALSE;
		foreach($_SESSION['userdata']->group as $k => $v)
		{
			if($v == 35 || $v == 36) $ok = TRUE;
		}
*/
		//fren urg nyobaan
		// CHECKING default insurance person	
		
		$def_firm_person = $this->check_default_insurance_person($base,$upid);
		if(!empty($def_firm_person['ifirm_id']))
		{
			if(($pasien_tipe=='askes' || $pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='askes'))
			{
				$pasien_tipe = $def_firm_person['pasien_tipe'];
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				
				$check_pt_umum = '';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif((($pasien_tipe=='perusahaan' || $pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='perusahaan'))
					|| (($pasien_tipe=='Company') || ($pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='Company'))
					)
			{
				$pasien_tipe = 'perusahaan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				
				$check_pt_umum = '';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='karyawan' || $pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='karyawan'))
			{
				$pasien_tipe = 'karyawan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
					
				$check_pt_umum = '';
				$check_pt_askes = '';
				$check_pt_karyawan = 'checked';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='khusus' || $pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='khusus'))
			{
				$pasien_tipe = 'khusus';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
					
				$check_pt_umum = '';	
				$check_pt_askes = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = 'checked';
				$this->P = $def_firm_person;
			}
			//if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
				
		}
		elseif(($pasien_tipe=='umum' || $pasien_tipe=='') && ($def_firm_person['pasien_tipe']=='umum'))
		{			
			$pasien_tipe = 'umum';
			$check_pt_umum = 'checked';
			if($_SESSION['userdata']->is_admin == 't') {
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			} else {
					$check_pt_askes = 'disabled';
					$check_pt_perusahaan = 'disabled';
					$check_pt_karyawan = 'disabled';
					$check_pt_khusus = 'disabled';
					
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			}			
		}
		
		/*
		if(!empty($def_firm_person['ifirm_id']) && ($this->get_var('pasien_tipe')!='umum' || $this->get_var('pasien_tipe')==''))
		{
			$is_askes = $this->check_firm_is_askes($base,$def_firm_person['ifirm_id']);
			echo $this->Q['ifirm_id']." - ".$this->P['ifirm_id']."<br>";
			if($is_askes=='t' && ($this->get_var('pasien_tipe')=='askes' || $this->get_var('pasien_tipe')==''))
			{
				$pasien_tipe = 'askes';
				$check_pt_umum = '';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
			}
			elseif($this->get_var('pasien_tipe')=='perusahaan' || $this->get_var('pasien_tipe')=='')
			{
				$pasien_tipe = 'perusahaan';
				$check_pt_umum = '';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
			}
			if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
			{
				$this->P = $def_firm_person;
			}
		}
		*/
      $sql_rujuk = $base->dbquery("select deptname,rdid from referrer_dept order by rdid");
      $slc = $sql_rujuk->getMenu2('id_luar',$this->get_var('id_luar'),false,false,0,'class="textbox" id="id_luar"');

		
        // {{{ insurance_firm combo box
        // @author Firman Wandayandi <firman@php.net>, 2004/09/28 14:26:08
        // edited by rio [Thu Oct  7 12:11:23 WIT 2004] 
        $on_ch ="window.location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&reload=yes";
        $on_ch.="&tipe=".$this->get_var('tipe');
		$on_ch.="&pasien_tipe=".$pasien_tipe;
        $on_ch.="&did=".$this->get_var('did')."&dsid=".$this->get_var('dsid');//poly
        $on_ch.="&pid={$upid}&ifirm_id='+ifirm_id.options[ifirm_id.selectedIndex].value+'";
		$on_ch.="&d=".$this->get_var('d')."&m=".$this->get_var('m')."&y=".$this->get_var('y');
		$on_ch.="&h=".$this->get_var('h')."&i=".$this->get_var('i');
		$on_ch.="&no_panggil=".$this->get_var('no_panggil')."&no_urut=".$this->get_var('no_urut')."&doctor_id=".$this->get_var('doctor_id');
		$on_ch.="&phone_call=".$this->get_var('phone_call');
		if($upid==0)
		{
			$on_ch.="&nama_bebas='+frm.nama_bebas.value+'&alamat_bebas='+frm.alamat_bebas.value+'";
			$on_ch.="&lahir_bebas_dd='+frm.lahir_bebas_dd.value+'";
			$on_ch.="&lahir_bebas_mm='+frm.lahir_bebas_mm.value+'";
			$on_ch.="&lahir_bebas_yy='+frm.lahir_bebas_yy.value+'";
			$on_ch.="&sex_bebas='+frm.sex_bbs.value+'";
		}
		$on_ch.="&".MYSID."');";
		$sql = "
            SELECT 	a.ifirm_name, a.ifirm_id 
            	FROM 	insurance_firm a,firm_type b 
            	WHERE 	a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
                AND a.end_date > now() ";
				
		if($pasien_tipe=='askes')
		{
			$sql .= " AND is_askes='t'";
			$this->Q['ifirm_id'] = $this->P['ifirm_id'] = $base->dbGetOne("SELECT ifirm_id FROM insurance_firm WHERE is_askes='t'");
			$readonly = "readonly";
			$blankfirst = false;
		}
		elseif($pasien_tipe=='umum')
		{
			$sql .= " AND 1=2";
			$blankfirst = true;
			$ifirm_id_v='';
			$check_pt_umum = 'checked';
			$dis_jamin='none';//display
			//$disabled_jamin = 'disabled';
		}
		elseif($pasien_tipe=='karyawan')
		{
			$sql .= " AND a.ifirm_id = 1973";
			$blankfirst = true;
		}
		elseif($pasien_tipe=='khusus')
		{
			//$sql .= " AND a.ifirm_id IN (1915,1916,1917)";
			$blankfirst = true;
		}
		else
		{	
			//$sql .= " AND a.ifirm_id NOT IN (354,1915,1916,1917)";
			$sql .= " AND is_askes='f'";
			$blankfirst = true;
		}
		
		/*if($this->Q['mod']=='patient_admit_mcu') // Buat MCU ajah
		{
			$sql .= " AND a.ifirm_id IN(SELECT DISTINCT x.ifirm_id FROM mcu_firm x WHERE x.is_closed='f')";
		}*/

		$sql .= " order by lower(a.ifirm_name)";
		
        $res_firm = $base->dbQuery($sql);
        //$cbo_firm = $res_firm->getMenu2('ifirm_id', $ifirm_id_v, $blankfirst, false, 0, ' id="combobox" class="textbox" onChange="'.$on_ch.'"'.$disabled_jamin.'');
        //edit icep 12/10/12
        $cbo_firm = $res_firm->getMenu2('ifirm_id', $ifirm_id_v, $blankfirst, false, 0, ' id="combobox" class="textbox" onChange="'.$on_ch.'"'.$disabled_jamin.'');
        $tpl->assign('ON_CH',$on_ch); // icep 12/10/12
        // }}}
        //insurance_firm_member  combo box/*{{{*/
        // @author Ary Andriansyah 2004/10/15 3:45:39
        $dis_jamin='none';
		#echo $this->get_var('ifirm_id');
        if(($ifirm_id_v!='') and ($ifirm_id_v!='0'))
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
					
					$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->get_var('ifirm_id'));
        }
        /*}}}*/
		
		// jika pid nya 0 berarti pasien 'bebas'  /* dadan */ /*{{{*/
		if($upid==0) 	/* dadan */
		{
			if(!empty($_SESSION['admit_lab']))
			{
				$this->P = $_SESSION['admit_lab'];
			}
            // start coding icep 29-juli-2011
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
			// end coding icep 29-juli-2011
            $dp = new dateparse;
			$dd = $dp->get_combo_option_date($this->get_var('lahir_bebas_dd'));
			$mm = $dp->get_combo_option_month_long($this->get_var('lahir_bebas_mm'));
			$yy = $dp->get_combo_option_year($this->get_var('lahir_bebas_yy'), date('Y') - 80, date('Y'));
            if ($regpid==0){
    			$vnama_pasien = "<input type='text' name='nama_bebas' value='".$this->get_var('nama_bebas')."' class='textbox'>";
                $valamat_rumah = "<input type='text' size='45' name='alamat_bebas' value='".$this->get_var('alamat_bebas')."' class='textbox'>";	
    			$vbirth .= '<input name="lahir_bebas_dd" type="text" class="textbox" id="lahir_bebas_dd" size="4" value="'.$this->get_var('lahir_bebas_dd').'" maxlength="2" onkeypress="return cek_angka(event);" onkeyup="return checkInput(this);">/';
    			$vbirth .= '<input name="lahir_bebas_mm" type="text" class="textbox" id="lahir_bebas_mm" size="4" value="'.$this->get_var('lahir_bebas_mm').'" maxlength="2" onkeypress="return cek_angka(event);" onkeyup="return checkInput(this);">/';
    			$vbirth .= '<input name="lahir_bebas_yy" type="text" class="textbox" id="lahir_bebas_yy" size="6" value="'.$this->get_var('lahir_bebas_yy').'" maxlength="4" onkeypress="return cek_angka(event);" onkeyup="return checkInput(this);" >';
                //add icep 16-3-12
                $vmobile_nr_bebas   = $this->get_var('mobile_nr');
                $vph_code_bebas     = $this->get_var('ph_code');
                $vph_nr_bebas       = $this->get_var('ph_nr');
            }else {
                // start coding icep 29-juli-2011 
                $sql_pb = "SELECT pid,regpid,nama_bebas, alamat_bebas, sex_bebas
                                	,to_char(lahir_bebas,'dd')as tgl_lahir,to_char(lahir_bebas,'mm')as bln_lahir,to_char(lahir_bebas,'yyyy')as thn_lahir 
                                    ,mobile_nr_bebas,ph_code_bebas,ph_nr_bebas
                                FROM regpatient WHERE regpid='$regpid'";
                $rs_pb = $base->dbquery($sql_pb);
                $vnama_pasien = "<input type='text' name='nama_bebas' value='".$rs_pb->fields['nama_bebas']."' class='textbox'>";		
    			$valamat_rumah = "<input type='text' size='45' name='alamat_bebas' value='".$rs_pb->fields['alamat_bebas']."' class='textbox'>";		
    			$vbirth .= '<input name="lahir_bebas_dd" type="text" class="textbox" id="lahir_bebas_dd" size="4" value="'.$rs_pb->fields['tgl_lahir'].'" maxlength="2" onkeypress="return cek_angka(event);">/';
    			$vbirth .= '<input name="lahir_bebas_mm" type="text" class="textbox" id="lahir_bebas_mm" size="4" value="'.$rs_pb->fields['bln_lahir'].'" maxlength="2" onkeypress="return cek_angka(event);">/';
    			$vbirth .= '<input name="lahir_bebas_yy" type="text" class="textbox" id="lahir_bebas_yy" size="6" value="'.$rs_pb->fields['thn_lahir'].'" maxlength="4" onkeypress="return cek_angka(event);">';
                //add icep 16-3-12
                $vmobile_nr_bebas   = $rs_pb->fields['mobile_nr_bebas'];
                $vph_code_bebas     = $rs_pb->fields['ph_code_bebas'];
                $vph_nr_bebas       = $rs_pb->fields['ph_nr_bebas'];
            }
            // end coding icep 29-juli-2011
			/*
			$vbirth = '<select name="lahir_bebas_dd" class="textbox"><option value=""></option>'.$dd.'</select>&nbsp;';		
			$vbirth .= '<select name="lahir_bebas_mm" class="textbox"><option value=""></option>'.$mm.'</select>&nbsp;';
			#$vbirth .= '<select name="lahir_bebas_yy" class="textbox"><option value=""></option>'.$yy.'</select>';
			*/

            //$gender  = $this->get_var('sex_bebas');
			$gender  = $rs_pb->fields['sex_bebas'];
			$check_m = ($gender=='m')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			//$gender  = ($gender=='')?'m':$gender;
			$vjk = "<input type=\"radio\" name=\"sex_bebas\" value=\"m\" ".$check_m." onClick=\"frm.sex_bbs.value='m';\">".$base->getLang('Laki-laki')." &nbsp;&nbsp;<input type=\"hidden\" name=\"sex_bbs\" value=".$gender.">";
			$vjk .= "<br><input type=\"radio\" name=\"sex_bebas\" value=\"f\" ".$check_f." onClick=\"frm.sex_bbs.value='f';\">".$base->getLang('Perempuan')."	";
			$vcp	=	'<input name="contact_person" type="text" class="textbox" value="'.$this->get_var('contact_person','').'" />';
		}
		else
		{
			$vnama_pasien = ucwords($rs->fields['name_real']).($rs->fields['name_marga']?" , {$rs->fields['name_marga']}":"");
			if($rs->fields['addr_str']!=''){
				$valamat_rumah= $rs->fields['addr_str'];
			}else {
				$valamat_rumah= $rs->fields['addr_str1'];
			}
			$vbirth = $d->isodate2string($rs->fields['date_birth']);
			$vjk = $this->get_sex($rs->fields['sex']);
            //add icep 16-3-12
            $vmobile_nr_bebas   = $this->get_var('mobile_nr');
            $vph_code_bebas     = $this->get_var('ph_code');
            $vph_nr_bebas       = $this->get_var('ph_nr');
		}
	/*}}}*/
    //kelas yang d minta  @author Ary Andriansyah
    $sql_kls = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs_kls = $base->dbquery($sql_kls);
    if($rs->fields['vip_position']!='')
	{
		$vip_position = '<tr valign="top">
							<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
							<td align="left" class="red" colspan="3"><strong>'.$rs->fields['vip_position'].'
							</strong></td>
						  </tr>';
	}
	
	// --- ALASAN Masuk RS ---
	$kasus_polisi = '<input type="radio" name="kasus_polisi" value="t">
						'.$base->getLang('Ya').',
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="kasus_polisi" value="f" checked>
						'.$base->getLang('Tidak').'
						';
	$perlu_visum = '<input type="radio" name="perlu_visum" value="t">
						'.$base->getLang('Ya').'
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="perlu_visum" value="f" checked>
						'.$base->getLang('Tidak').'
						';
  /*
	$sql = "SELECT * FROM (
			SELECT 'Kecelakaan' 	AS desc, 1 AS reg_reason UNION
			SELECT 'Penyakit gawat' AS desc, 2 AS reg_reason UNION
			SELECT 'Lain-lain' 		AS desc, 3 AS reg_reason
			) x ORDER BY reg_reason
			";
  */
  $sql = "SELECT * FROM (
      SELECT '".$base->getLang('Kecelakaan')."'   AS desc, 1 AS reg_reason UNION
      SELECT '".$base->getLang('Kecelakaan Kerja')."'   AS desc, 2 AS reg_reason UNION
      SELECT '".$base->getLang('Perkelahian')."' AS desc, 3 AS reg_reason UNION
      SELECT '".$base->getLang('Keracunan')."' AS desc, 4 AS reg_reason UNION
      SELECT '".$base->getLang('Melahirkan')."'    AS desc, 5 AS reg_reason UNION
      SELECT '".$base->getLang('Lain-lain')."'    AS desc, 6 AS reg_reason
      ) x ORDER BY reg_reason
      ";
	$rs = $base->dbQuery($sql);
	$reg_reason = $rs->GetMenu2('reg_reason',$defstr=$this->get_var('reg_reason'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	// --- XXX ---
	
	// AMBULAN
	$tujuan_real = '<input type="text" name="tujuan_real" id="tujuan_real" value="" class="textbox">';
	
	$sql = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=29"; // 29=ambulan;
	$rs_amb = $base->dbQuery($sql);
	$tujuan = $rs_amb->GetMenu2('ptiid',$defstr=$this->get_var('ptiid'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	
	
	$jam_lbh = '<input type="text" name="jam_lbh" id="jam_lbh" value="0" class="textbox" size="5" maxlength="2"> Jam';
	$jrk_lbh = '<input type="text" name="jrk_lbh" id="jrk_lbh" value="0" class="textbox" size="5"> Kilometer';
	$prmedis = '<input type="text" name="prmedis" id="prmedis" value="0" class="textbox" size="5"> Paramedis';
	
	// Dadan : Untuk perjanjian numpang coding disini
	if($peid != '')
	{
		$sql = "SELECT * FROM perjanjian WHERE peid=". @intval($peid);
		$rs_perj = $base->dbQuery($sql);
		// INJECT kelas
		if($this->get_var('hcid')=='')
			$this->Q['hcid'] = $this->P['hcid'] = $rs_perj->fields['hcid'];
		// INJECT doctor_id
		if($this->get_var('doctor_id')=='')
			$this->Q['doctor_id'] = $this->P['doctor_id'] = $rs_perj->fields['doctor_id'];
		// INJECT hbid
		if($this->get_var('hbid')=='')
			$this->Q['hbid'] = $this->P['hbid'] = $rs_perj->fields['hbid'];
		$is_perj = 'yes';
	}
	
	if($this->get_var('hcid')!='') {
		$sqh = "SELECT  a.class_name,b.room_prefix,b.room_nr,c.bed_nr
				FROM 	hotel_class a,hotel_room b, hotel_bed c 
				WHERE 	a.hcid=".$this->get_var('hcid')." AND a.hcid=b.hcid AND b.hrid=c.hrid 
						AND a.is_temp_closed='f'
					  	AND b.is_temporary_closed='f' AND c.is_temporary_closed='f'
					  	AND b.is_del='f' AND c.is_del='f'
						";
		$sqh .= ($this->get_var('hbid')!='')?"AND c.hbid=".$this->get_var('hbid'):'';
		$sqh .= " ORDER BY c.hrid,c.bed_nr";
		$rh = $base->dbQuery($sqh);
		$clname = $rh->fields['class_name'];
		$room_nr = $rh->fields['room_prefix'].' '.$rh->fields['room_nr'];
		$bed_nr = $rh->fields['bed_nr'];
	}
	
	$sqh = "
			select '".$base->getLang('Ayah')."', 'Ayah' as id union
			select '".$base->getLang('Ibu')."', 'Ibu' as id union
			select '".$base->getLang('Suami')."', 'Suami' as id union
			select '".$base->getLang('Istri')."', 'Istri' as id union
			select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
			select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
			select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
			select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
			select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
			select '".$base->getLang('Sendiri')."', 'Sendiri' as id union
			select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
			order by id desc
			";
	#echo '<pre>'.$sqh.'</pre>';
	$rh = $base->dbQuery($sqh);
	$vhubpegawai = $rh->getMenu2('hub_pegawai', $this->get_var('hub_pegawai'), true, false, 0, 'class="textbox"');
	

    $d = @intval($this->get_var('d',date('j')));
    $m = @intval($this->get_var('m',date('m')));
    $y = @intval($this->get_var('y',date('Y')));
    
    	$tgls = "<select name=\"d\" class=\"textbox\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"m\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    	$tpl->Assign('VTGLREG',$tgls);

	$tpl->assign(array(
          'VDISP'			=> ($upid==0)?'none':'',
	      'VURL_PASIEN_TIPE'		=> $on_ch_pasien_tipe,
	      'VCHECK_PT_UMUM'		=> $check_pt_umum,
    	  'VCHECK_PT_ASKES'		=> $check_pt_askes,
    	  'VCHECK_PT_PERUSAHAAN'	=> $check_pt_perusahaan,
    	  'VCHECK_PT_KARYAWAN'		=> $check_pt_karyawan,
    	  'VCHECK_PT_KHUSUS'		=> $check_pt_khusus,
          'VRJK_LUAR'			=> $slc,
          'REGPID'       		=> '',
          'REGISTRASI'   		=> $base->getLang('REGISTRASI PASIEN RAWAT INAP'),
          'REGISTRASI_MCU'   		=> $base->getLang('REGISTRASI PASIEN MEDICAL CHECKUP'),
          'NOTYET'       		=> $base->getLang('belum tersedia'),
    	  'PILIH PAKET'			=> $base->getLang('Pilih Paket'),
    // ditutup sementara di ganti bisa di edit      'VTGLREG'       		=> $base->getLang('belum tersedia'),
          'PID'          		=> $upid,
          'VNAMA_PASIEN'		=> $vnama_pasien,
          'VNAMA_KELUARGA'    	=> $rs->fields['name_family'],
		  'VIP_POSITION'		=> $vip_position,
          'VBIRTH'    			=> $vbirth,
          'VJK'    				=> $vjk,
          'VALAMAT_RUMAH'    	=> $valamat_rumah,
          'VALM_LUAR'			=>$this->P['alm_luar'],
          'VNAMA_LUAR'			=>$this->P['nama_luar'],
		  'VPLID'			=>$this->P['plid'],
		  'VTELP_LUAR'			=>$this->P['telp_luar'],
          'CLNAME'          	=> $this->get_var('clname', $clname),
          'SELECT_KELAS'   	 	=> '',
          //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$this->P['hcid'],false,false,0,'class="textbox"'),
          'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Kelas yang ditempati'),//('Kelas yang diminta'),//('Pilih Kamar Rawat'),
          'NOREKMED'     => $this->get_medical_record_id(intval($upid)),
		  'HCID' => $this->get_var('hcid'),
		  'HRID' => $this->get_var('hrid'),
          'HBID' => $this->get_var('hbid'),
		  'IS_PERJ'	=>	$is_perj,
          'VBED_NR' => $this->get_var('bed_nr', $bed_nr),
          'VROOM_NR' => $this->get_var('room_nr', $room_nr),
          'VRUJUK' => $this->P['rujuk'],
          'VDIAG' => $this->P['diag'],
          'VASURANSI' => $this->P['asuransi'],
          'VTERAPI' => $this->P['terapi'],
          'VNOTE' => $this->P['catatan'],
          'VPAYA' => ($this->P['pay'] == '1') ? 'checked' : '',
          'VPAYP' => ($this->P['pay'] == '2') ? 'checked' : '',
          'VPAYB' => ($this->P['pay'] == '3') ? 'checked' : '',
          'VFGID' => ($fgid=='') ? '' : $fgid,
          'sqlnya' => $fgid,
          'VPENJAMIN' => $cbo_firm,
          'VPENJAMIN_A'=>$cbo_firm1,
          'VDISJAMIN'=>$dis_jamin,
          'VBAGIAN'  =>$this->get_var('bagian'),
          'VGROUP'=>$this->get_var('subgroup'),
          'VNOPEG'=>$this->get_var('nopeg'),
          'VNAMAPEG'=>$this->get_var('nama_pegawai'),
          //'VHUBPEG'=>$this->get_var('hub_pegawai'),
		  'VHUBPEG'=>$vhubpegawai,
          //'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox"'),
		  'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox" id="req_hcid" onchange="if(confirm(\''.$base->getLang('Apakah termasuk pasien titipann ?').'\')) return true; else this.value = \'\';"'),
		  
		  'VKASUS_POLISI'	=> $kasus_polisi,
		  'VPERLU_VISUM'	=> $perlu_visum,
		  'VREG_REASON'		=> $reg_reason,
		  'VTUJUAN_REAL'	=> $tujuan_real,
		  'descripsi'	=> $descripsi,
		  'VTUJUAN'		=> $tujuan,
		  'VJRK_LBH'	=> $jrk_lbh,
		  'VJAM_LBH'	=> $jam_lbh,
		  'VPARAMEDIS'	=> $prmedis,
		  'VCURRYEAR'	=> date('Y'),
		  'VCURRMONTH'	=> date('m'),
		  'VCURRDAY'	=> date('d'),
		  'vifirm_id'	=> $this->get_var('ifirm_id'),
		  'pe_ok_id'		=> $this->get_var('pe_ok_id'),
		  'PEID'		=> $peid,
		  'VPHONE_CALL_NOTE'	=> $this->get_var('phone_call_note'),
		  'VNAMA_KONTAK'	=>	$vcp,
          // B : coding icep 15-3-12 untuk semua halaman
          'VDISPH_NR'   => ($upid==0)?'':'none',
          'VMOBILE_NR'  => $vmobile_nr_bebas,//$this->get_var('mobile_nr'),
          'VPH_CODE'    => $vph_code_bebas,//$this->get_var('ph_code'),
          'VPH_NR'      => $vph_nr_bebas,//$this->get_var('ph_nr'),
          ));
    }/*}}}*/ 
    function _fill_dynamic_patient_admit_01082011($base,$upid,$rs,$d,&$tpl)/*{{{*/
    {
		// PASIEN tipe, untuk mempermudah registrasi pasien
		unset($this->Q[$base->kcfg['sess_name']]);
		$i = 0;
		foreach($this->Q as $k => $v)
		{
			if($k=='pop_win') continue;
			if($k=='pop_jadwal') continue;
			$tanda = ($i==0) ? '?':'&';
			$on_ch_pasien_tipe .= $tanda.$k.'='.$v;
			$i++;
		}
		$on_ch_pasien_tipe .= '&reload=yes&'.MYSID;
		
		$pasien_tipe = $this->get_var('pasien_tipe');
		$check_pt_umum = ($pasien_tipe=='umum')?'checked':'';
		$check_pt_askes = ($pasien_tipe=='askes')?'checked':'';
		$check_pt_perusahaan = ($pasien_tipe=='perusahaan')?'checked':'';
		$check_pt_karyawan = ($pasien_tipe=='karyawan')?'checked':'';
		$check_pt_khusus = ($pasien_tipe=='khusus')?'checked':'';
		$check_pt_umum = ($pasien_tipe=='')?'checked':'';
		// ------------------------------------------------
		$peid = $this->get_var('peid');

		// check apa tpp umum apa tpp perusahaan
		//$sqc = "select wgid from web_group where wgid in()";
		
		/*
		$group_perm = $base->dbGetOne("select webgroups from web_users where login_id = " . $_SESSION['userdata']->login_id);
		$group_perm = unserialize ($group_perm);		
		*/
		
/*		$ok = FALSE;
		foreach($_SESSION['userdata']->group as $k => $v)
		{
			if($v == 35 || $v == 36) $ok = TRUE;
		}
*/
		//fren urg nyobaan
		// CHECKING default insurance person	
		$def_firm_person = $this->check_default_insurance_person($base,$upid);
		if(!empty($def_firm_person['ifirm_id']))
		{
			if(($pasien_tipe=='askes' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='askes')
			{
				$pasien_tipe = $def_firm_person['pasien_tipe'];
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif((($pasien_tipe=='perusahaan' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='perusahaan')
					|| (($pasien_tipe=='Company' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='Company')
					)
			{
				$pasien_tipe = 'perusahaan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='karyawan' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='karyawan')
			{
				$pasien_tipe = 'karyawan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_karyawan = 'checked';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='khusus' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='khusus')
			{
				$pasien_tipe = 'khusus';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = 'checked';
				$this->P = $def_firm_person;
			}
			//if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
				
		}
		elseif(($pasien_tipe=='umum' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='umum')
		{			
			$pasien_tipe = 'umum';
			$check_pt_umum = 'checked';
			if($_SESSION['userdata']->is_admin == 't') {
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			} else {
					$check_pt_askes = 'disabled';
					$check_pt_perusahaan = 'disabled';
					$check_pt_karyawan = 'disabled';
					$check_pt_khusus = 'disabled';
					
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			}			
		}
		
		/*
		if(!empty($def_firm_person['ifirm_id']) && ($this->get_var('pasien_tipe')!='umum' || $this->get_var('pasien_tipe')==''))
		{
			$is_askes = $this->check_firm_is_askes($base,$def_firm_person['ifirm_id']);
			echo $this->Q['ifirm_id']." - ".$this->P['ifirm_id']."<br>";
			if($is_askes=='t' && ($this->get_var('pasien_tipe')=='askes' || $this->get_var('pasien_tipe')==''))
			{
				$pasien_tipe = 'askes';
				$check_pt_umum = '';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
			}
			elseif($this->get_var('pasien_tipe')=='perusahaan' || $this->get_var('pasien_tipe')=='')
			{
				$pasien_tipe = 'perusahaan';
				$check_pt_umum = '';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
			}
			if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
			{
				$this->P = $def_firm_person;
			}
		}
		*/
      $sql_rujuk = $base->dbquery("select deptname,rdid from referrer_dept order by rdid");
      $slc = $sql_rujuk->getMenu2('id_luar',$this->get_var('id_luar'),false,false,0,'class="textbox"');

		
        // {{{ insurance_firm combo box
        // @author Firman Wandayandi <firman@php.net>, 2004/09/28 14:26:08
        // edited by rio [Thu Oct  7 12:11:23 WIT 2004] 
        $on_ch ="window.location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&reload=yes";
        $on_ch.="&tipe=".$this->get_var('tipe');
		$on_ch.="&pasien_tipe=".$pasien_tipe;
        $on_ch.="&did=".$this->get_var('did')."&dsid=".$this->get_var('dsid');//poly
        $on_ch.="&pid={$upid}&ifirm_id='+ifirm_id.options[ifirm_id.selectedIndex].value+'";
		$on_ch.="&d=".$this->get_var('d')."&m=".$this->get_var('m')."&y=".$this->get_var('y');
		$on_ch.="&h=".$this->get_var('h')."&i=".$this->get_var('i');
		$on_ch.="&no_panggil=".$this->get_var('no_panggil')."&no_urut=".$this->get_var('no_urut')."&doctor_id=".$this->get_var('doctor_id');
		$on_ch.="&phone_call=".$this->get_var('phone_call');
		if($upid==0)
		{
			$on_ch.="&nama_bebas='+frm.nama_bebas.value+'&alamat_bebas='+frm.alamat_bebas.value+'";
			$on_ch.="&lahir_bebas_dd='+frm.lahir_bebas_dd.value+'";
			$on_ch.="&lahir_bebas_mm='+frm.lahir_bebas_mm.value+'";
			$on_ch.="&lahir_bebas_yy='+frm.lahir_bebas_yy.value+'";
			$on_ch.="&sex_bebas='+frm.sex_bbs.value+'";
		}
		$on_ch.="&".MYSID."');";
		$sql = "
            SELECT 	a.ifirm_name, a.ifirm_id 
            	FROM 	insurance_firm a,firm_type b 
            	WHERE 	a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
                AND a.end_date > now() ";
		if($pasien_tipe=='askes')
		{
			$sql .= " AND is_askes='t'";
			$this->Q['ifirm_id'] = $this->P['ifirm_id'] = $base->dbGetOne("SELECT ifirm_id FROM insurance_firm WHERE is_askes='t'");
			$readonly = "readonly";
			$blankfirst = false;
		}
		elseif($pasien_tipe=='umum')
		{
			$sql .= " AND 1=2";
			$blankfirst = true;
			$dis_jamin='none';//display
			//$disabled_jamin = 'disabled';
		}
		elseif($pasien_tipe=='karyawan')
		{
			$sql .= " AND a.ifirm_id = 1973";
			$blankfirst = true;
		}
		elseif($pasien_tipe=='khusus')
		{
			//$sql .= " AND a.ifirm_id IN (1915,1916,1917)";
			$blankfirst = true;
		}
		else
		{			
			//$sql .= " AND a.ifirm_id NOT IN (354,1915,1916,1917)";
			$sql .= " AND is_askes='f'";
			$blankfirst = true;
		}
		
		if($this->Q['mod']=='patient_admit_mcu') // Buat MCU ajah
		{
			$sql .= " AND a.ifirm_id IN(SELECT DISTINCT x.ifirm_id FROM mcu_firm x WHERE x.is_closed='f')";
		}

		$sql .= " order by lower(a.ifirm_name)";
        #print_r($sql);		
        $res_firm = $base->dbQuery($sql);
        $cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        $blankfirst, false, 0, 'class="textbox" onChange="'.$on_ch.'"'.$disabled_jamin.'');
        // }}}
        //insurance_firm_member  combo box/*{{{*/
        // @author Ary Andriansyah 2004/10/15 3:45:39
        $dis_jamin='none';
		#echo $this->get_var('ifirm_id');
        if($this->get_var('ifirm_id')!='')
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
					
					$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->get_var('ifirm_id'));
        }
        /*}}}*/
		
		// jika pid nya 0 berarti pasien 'bebas'  /* dadan */ /*{{{*/
		if($upid==0) 	/* dadan */
		{
			if(!empty($_SESSION['admit_lab']))
			{
				$this->P = $_SESSION['admit_lab'];
			}
		
			$dp = new dateparse;
			$dd = $dp->get_combo_option_date($this->get_var('lahir_bebas_dd'));
			$mm = $dp->get_combo_option_month_long($this->get_var('lahir_bebas_mm'));
			$yy = $dp->get_combo_option_year($this->get_var('lahir_bebas_yy'), date('Y') - 80, date('Y'));
			$vnama_pasien = "<input type='text' name='nama_bebas' value='".$this->get_var('nama_bebas')."' class='textbox'>";		
			$valamat_rumah = "<input type='text' size='45' name='alamat_bebas' value='".$this->get_var('alamat_bebas')."' class='textbox'>";		
			
			/*
			$vbirth = '<select name="lahir_bebas_dd" class="textbox"><option value=""></option>'.$dd.'</select>&nbsp;';		
			$vbirth .= '<select name="lahir_bebas_mm" class="textbox"><option value=""></option>'.$mm.'</select>&nbsp;';
			#$vbirth .= '<select name="lahir_bebas_yy" class="textbox"><option value=""></option>'.$yy.'</select>';
			*/
			$vbirth .= '<input name="lahir_bebas_dd" type="text" class="textbox" id="lahir_bebas_dd" size="4" value="'.$this->get_var('lahir_bebas_dd').'">/';
			$vbirth .= '<input name="lahir_bebas_mm" type="text" class="textbox" id="lahir_bebas_mm" size="4" value="'.$this->get_var('lahir_bebas_mm').'">/';
			$vbirth .= '<input name="lahir_bebas_yy" type="text" class="textbox" id="lahir_bebas_yy" size="6" value="'.$this->get_var('lahir_bebas_yy').'">';
			
			$gender  = $this->get_var('sex_bebas');
			$check_m = ($gender=='m')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			//$gender  = ($gender=='')?'m':$gender;
			$vjk = "<input type=\"radio\" name=\"sex_bebas\" value=\"m\" ".$check_m." onClick=\"frm.sex_bbs.value='m';\">".$base->getLang('Laki-laki')." &nbsp;&nbsp;<input type=\"hidden\" name=\"sex_bbs\" value=".$gender.">";
			$vjk .= "<br><input type=\"radio\" name=\"sex_bebas\" value=\"f\" ".$check_f." onClick=\"frm.sex_bbs.value='f';\">".$base->getLang('Perempuan')."	";
			$vcp	=	'<input name="contact_person" type="text" class="textbox" value="'.$this->get_var('contact_person','').'" />';
		}
		else
		{
			$vnama_pasien = ucwords($rs->fields['name_real']).($rs->fields['name_marga']?" , {$rs->fields['name_marga']}":"");
			$valamat_rumah= $rs->fields['addr_str'];
			$vbirth = $d->isodate2string($rs->fields['date_birth']);
			$vjk = $this->get_sex($rs->fields['sex']);
		}
	/*}}}*/
    //kelas yang d minta  @author Ary Andriansyah
    $sql_kls = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs_kls = $base->dbquery($sql_kls);
    if($rs->fields['vip_position']!='')
	{
		$vip_position = '<tr valign="top">
							<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
							<td align="left" class="red" colspan="3"><strong>'.$rs->fields['vip_position'].'
							</strong></td>
						  </tr>';
	}
	
	// --- ALASAN Masuk RS ---
	$kasus_polisi = '<input type="radio" name="kasus_polisi" value="t">
						'.$base->getLang('Ya').',
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="kasus_polisi" value="f" checked>
						'.$base->getLang('Tidak').'
						';
	$perlu_visum = '<input type="radio" name="perlu_visum" value="t">
						'.$base->getLang('Ya').'
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="perlu_visum" value="f" checked>
						'.$base->getLang('Tidak').'
						';
  /*
	$sql = "SELECT * FROM (
			SELECT 'Kecelakaan' 	AS desc, 1 AS reg_reason UNION
			SELECT 'Penyakit gawat' AS desc, 2 AS reg_reason UNION
			SELECT 'Lain-lain' 		AS desc, 3 AS reg_reason
			) x ORDER BY reg_reason
			";
  */
  $sql = "SELECT * FROM (
      SELECT '".$base->getLang('Kecelakaan')."'   AS desc, 1 AS reg_reason UNION
      SELECT '".$base->getLang('Kecelakaan Kerja')."'   AS desc, 2 AS reg_reason UNION
      SELECT '".$base->getLang('Perkelahian')."' AS desc, 3 AS reg_reason UNION
      SELECT '".$base->getLang('Keracunan')."' AS desc, 4 AS reg_reason UNION
      SELECT '".$base->getLang('Melahirkan')."'    AS desc, 5 AS reg_reason UNION
      SELECT '".$base->getLang('Lain-lain')."'    AS desc, 6 AS reg_reason
      ) x ORDER BY reg_reason
      ";
	$rs = $base->dbQuery($sql);
	$reg_reason = $rs->GetMenu2('reg_reason',$defstr=$this->get_var('reg_reason'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	// --- XXX ---
	
	// AMBULAN
	$tujuan_real = '<input type="text" name="tujuan_real" id="tujuan_real" value="" class="textbox">';
	
	$sql = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=29"; // 29=ambulan;
	$rs_amb = $base->dbQuery($sql);
	$tujuan = $rs_amb->GetMenu2('ptiid',$defstr=$this->get_var('ptiid'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	
	$jrk_lbh = '<input type="text" name="jrk_lbh" id="jrk_lbh" value="0" class="textbox" size="5"> Kilometer';
	
	// Dadan : Untuk perjanjian numpang coding disini
	if($peid != '')
	{
		$sql = "SELECT * FROM perjanjian WHERE peid=". @intval($peid);
		$rs_perj = $base->dbQuery($sql);
		// INJECT kelas
		if($this->get_var('hcid')=='')
			$this->Q['hcid'] = $this->P['hcid'] = $rs_perj->fields['hcid'];
		// INJECT doctor_id
		if($this->get_var('doctor_id')=='')
			$this->Q['doctor_id'] = $this->P['doctor_id'] = $rs_perj->fields['doctor_id'];
		// INJECT hbid
		if($this->get_var('hbid')=='')
			$this->Q['hbid'] = $this->P['hbid'] = $rs_perj->fields['hbid'];
		$is_perj = 'yes';
	}
	
	if($this->get_var('hcid')!='') {
		$sqh = "SELECT  a.class_name,b.room_prefix,b.room_nr,c.bed_nr
				FROM 	hotel_class a,hotel_room b, hotel_bed c 
				WHERE 	a.hcid=".$this->get_var('hcid')." AND a.hcid=b.hcid AND b.hrid=c.hrid 
						AND a.is_temp_closed='f'
					  	AND b.is_temporary_closed='f' AND c.is_temporary_closed='f'
					  	AND b.is_del='f' AND c.is_del='f'
						";
		$sqh .= ($this->get_var('hbid')!='')?"AND c.hbid=".$this->get_var('hbid'):'';
		$sqh .= " ORDER BY c.hrid,c.bed_nr";
		$rh = $base->dbQuery($sqh);
		$clname = $rh->fields['class_name'];
		$room_nr = $rh->fields['room_prefix'].' '.$rh->fields['room_nr'];
		$bed_nr = $rh->fields['bed_nr'];
	}
	
	$sqh = "
			select '".$base->getLang('Ayah')."', 'Ayah' as id union
			select '".$base->getLang('Ibu')."', 'Ibu' as id union
			select '".$base->getLang('Suami')."', 'Suami' as id union
			select '".$base->getLang('Istri')."', 'Istri' as id union
			select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
			select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
			select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
			select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
			select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
			select '".$base->getLang('Sendiri')."', 'Sendiri' as id union
			select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
			order by id desc
			";
	#echo '<pre>'.$sqh.'</pre>';
	$rh = $base->dbQuery($sqh);
	$vhubpegawai = $rh->getMenu2('hub_pegawai', $this->get_var('hub_pegawai'), true, false, 0, 'class="textbox"');
	
    $tpl->assign(array(
          'VDISP'			=> ($upid==0)?'none':'',
	  'VURL_PASIEN_TIPE'		=> $on_ch_pasien_tipe,
	  'VCHECK_PT_UMUM'		=> $check_pt_umum,
	  'VCHECK_PT_ASKES'		=> $check_pt_askes,
	  'VCHECK_PT_PERUSAHAAN'	=> $check_pt_perusahaan,
	  'VCHECK_PT_KARYAWAN'		=> $check_pt_karyawan,
	  'VCHECK_PT_KHUSUS'		=> $check_pt_khusus,
          'VRJK_LUAR'			=> $slc,
          'REGPID'       		=> '',
          'REGISTRASI'   		=> $base->getLang('REGISTRASI PASIEN RAWAT INAP'),
          'REGISTRASI_MCU'   		=> $base->getLang('REGISTRASI PASIEN MEDICAL CHECKUP'),
          'NOTYET'       		=> $base->getLang('belum tersedia'),
	  'PILIH PAKET'			=> $base->getLang('Pilih Paket'),
          'VTGLREG'       		=> $base->getLang('belum tersedia'),
          'PID'          		=> $upid,
          'VNAMA_PASIEN'		=> $vnama_pasien,
          'VNAMA_KELUARGA'    	=> $rs->fields['name_family'],
		  'VIP_POSITION'		=> $vip_position,
          'VBIRTH'    			=> $vbirth,
          'VJK'    				=> $vjk,
          'VALAMAT_RUMAH'    	=> $valamat_rumah,
          'VALM_LUAR'			=>$this->P['alm_luar'],
          'VNAMA_LUAR'			=>$this->P['nama_luar'],
          'CLNAME'          	=> $this->get_var('clname', $clname),
          'SELECT_KELAS'   	 	=> '',
          //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$this->P['hcid'],false,false,0,'class="textbox"'),
          'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Kelas yang ditempati'),//('Kelas yang diminta'),//('Pilih Kamar Rawat'),
          'NOREKMED'     => $this->get_medical_record_id(intval($upid)),
		  'HCID' => $this->get_var('hcid'),
		  'HRID' => $this->get_var('hrid'),
          'HBID' => $this->get_var('hbid'),
		  'IS_PERJ'	=>	$is_perj,
          'VBED_NR' => $this->get_var('bed_nr', $bed_nr),
          'VROOM_NR' => $this->get_var('room_nr', $room_nr),
          'VRUJUK' => $this->P['rujuk'],
          'VDIAG' => $this->P['diag'],
          'VASURANSI' => $this->P['asuransi'],
          'VTERAPI' => $this->P['terapi'],
          'VNOTE' => $this->P['catatan'],
          'VPAYA' => ($this->P['pay'] == '1') ? 'checked' : '',
          'VPAYP' => ($this->P['pay'] == '2') ? 'checked' : '',
          'VPAYB' => ($this->P['pay'] == '3') ? 'checked' : '',
          'VFGID' => ($fgid=='') ? '' : $fgid,
          'sqlnya' => $fgid,
          'VPENJAMIN' => $cbo_firm,
          'VPENJAMIN_A'=>$cbo_firm1,
          'VDISJAMIN'=>$dis_jamin,
          'VBAGIAN'  =>$this->get_var('bagian'),
          'VGROUP'=>$this->get_var('subgroup'),
          'VNOPEG'=>$this->get_var('nopeg'),
          'VNAMAPEG'=>$this->get_var('nama_pegawai'),
          //'VHUBPEG'=>$this->get_var('hub_pegawai'),
		  'VHUBPEG'=>$vhubpegawai,
          //'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox"'),
		  'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox" id="req_hcid" onchange="if(confirm(\''.$base->getLang('Apakah termasuk pasien titipann ?').'\')) return true; else this.value = \'\';"'),
		  
		  'VKASUS_POLISI'	=> $kasus_polisi,
		  'VPERLU_VISUM'	=> $perlu_visum,
		  'VREG_REASON'		=> $reg_reason,
		  'VTUJUAN_REAL'	=> $tujuan_real,
		  'VTUJUAN'		=> $tujuan,
		  'VJRK_LBH'	=> $jrk_lbh,
		  'VCURRYEAR'	=> date('Y'),
		  'VCURRMONTH'	=> date('m'),
		  'VCURRDAY'	=> date('d'),
		  'vifirm_id'	=> $this->get_var('ifirm_id'),
		  'pe_ok_id'		=> $this->get_var('pe_ok_id'),
		  'PEID'		=> $peid,
		  'VPHONE_CALL_NOTE'	=> $this->get_var('phone_call_note'),
			'VNAMA_KONTAK'	=>	$vcp,
          ));
    }/*}}}*/ 
    function _fill_dynamic_patient_admit____old($base,$upid,$rs,$d,&$tpl)/*{{{*/
    {
		// PASIEN tipe, untuk mempermudah registrasi pasien
		unset($this->Q[$base->kcfg['sess_name']]);
		$i = 0;
		foreach($this->Q as $k => $v)
		{
			if($k=='pop_win') continue;
			if($k=='pop_jadwal') continue;
			$tanda = ($i==0) ? '?':'&';
			$on_ch_pasien_tipe .= $tanda.$k.'='.$v;
			$i++;
		}
		$on_ch_pasien_tipe .= '&reload=yes&'.MYSID;
		
		$pasien_tipe = $this->get_var('pasien_tipe');
		$check_pt_umum = ($pasien_tipe=='umum')?'checked':'';
		$check_pt_askes = ($pasien_tipe=='askes')?'checked':'';
		$check_pt_perusahaan = ($pasien_tipe=='perusahaan')?'checked':'';
		$check_pt_karyawan = ($pasien_tipe=='karyawan')?'checked':'';
		$check_pt_khusus = ($pasien_tipe=='khusus')?'checked':'';
		$check_pt_umum = ($pasien_tipe=='')?'checked':'';
		// ------------------------------------------------
		$peid = $this->get_var('peid');

		// check apa tpp umum apa tpp perusahaan
		//$sqc = "select wgid from web_group where wgid in()";
		
		/*
		$group_perm = $base->dbGetOne("select webgroups from web_users where login_id = " . $_SESSION['userdata']->login_id);
		$group_perm = unserialize ($group_perm);		
		*/
		
/*		$ok = FALSE;
		foreach($_SESSION['userdata']->group as $k => $v)
		{
			if($v == 35 || $v == 36) $ok = TRUE;
		}
*/
		//fren urg nyobaan
		// CHECKING default insurance person	
		$def_firm_person = $this->check_default_insurance_person($base,$upid);
		if(!empty($def_firm_person['ifirm_id']))
		{
			if(($pasien_tipe=='askes' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='askes')
			{
				$pasien_tipe = $def_firm_person['pasien_tipe'];
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif((($pasien_tipe=='perusahaan' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='perusahaan')
					|| (($pasien_tipe=='Company' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='Company')
					)
			{
				$pasien_tipe = 'perusahaan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
				$check_pt_karyawan = '';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='karyawan' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='karyawan')
			{
				$pasien_tipe = 'karyawan';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_karyawan = 'checked';
				$check_pt_khusus = '';
				$this->P = $def_firm_person;
			}
			elseif(($pasien_tipe=='khusus' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='khusus')
			{
				$pasien_tipe = 'khusus';
				if($_SESSION['userdata']->is_admin == 't')
					$check_pt_umum = '';
				else 
					$check_pt_umum = 'disabled';
				$check_pt_askes = '';
				$check_pt_karyawan = '';
				$check_pt_khusus = 'checked';
				$this->P = $def_firm_person;
			}
			//if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
				
		}
		elseif(($pasien_tipe=='umum' || $pasien_tipe=='') && $def_firm_person['pasien_tipe']=='umum')
		{			
			$pasien_tipe = 'umum';
			$check_pt_umum = 'checked';
			if($_SESSION['userdata']->is_admin == 't') {
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			} else {
					$check_pt_askes = 'disabled';
					$check_pt_perusahaan = 'disabled';
					$check_pt_karyawan = 'disabled';
					$check_pt_khusus = 'disabled';
					
					$check_pt_askes = '';
					$check_pt_perusahaan = '';
					$check_pt_karyawan = '';
					$check_pt_khusus = '';
			}			
		}
		
		/*
		if(!empty($def_firm_person['ifirm_id']) && ($this->get_var('pasien_tipe')!='umum' || $this->get_var('pasien_tipe')==''))
		{
			$is_askes = $this->check_firm_is_askes($base,$def_firm_person['ifirm_id']);
			echo $this->Q['ifirm_id']." - ".$this->P['ifirm_id']."<br>";
			if($is_askes=='t' && ($this->get_var('pasien_tipe')=='askes' || $this->get_var('pasien_tipe')==''))
			{
				$pasien_tipe = 'askes';
				$check_pt_umum = '';
				$check_pt_askes = 'checked';
				$check_pt_perusahaan = '';
			}
			elseif($this->get_var('pasien_tipe')=='perusahaan' || $this->get_var('pasien_tipe')=='')
			{
				$pasien_tipe = 'perusahaan';
				$check_pt_umum = '';
				$check_pt_askes = '';
				$check_pt_perusahaan = 'checked';
			}
			if($this->P['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->Q['ifirm_id'] == $def_firm_person['ifirm_id'] || $this->get_var('reload')=='')
			{
				$this->P = $def_firm_person;
			}
		}
		*/
      $sql_rujuk = $base->dbquery("select deptname,rdid from referrer_dept order by rdid");
      $slc = $sql_rujuk->getMenu2('id_luar',$this->get_var('id_luar'),false,false,0,'class="textbox"');

		
        // {{{ insurance_firm combo box
        // @author Firman Wandayandi <firman@php.net>, 2004/09/28 14:26:08
        // edited by rio [Thu Oct  7 12:11:23 WIT 2004] 
        $on_ch ="window.location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&reload=yes";
        $on_ch.="&tipe=".$this->get_var('tipe');
		$on_ch.="&pasien_tipe=".$pasien_tipe;
        $on_ch.="&did=".$this->get_var('did')."&dsid=".$this->get_var('dsid');//poly
        $on_ch.="&pid={$upid}&ifirm_id='+ifirm_id.options[ifirm_id.selectedIndex].value+'";
		$on_ch.="&d=".$this->get_var('d')."&m=".$this->get_var('m')."&y=".$this->get_var('y');
		$on_ch.="&h=".$this->get_var('h')."&i=".$this->get_var('i');
		$on_ch.="&no_panggil=".$this->get_var('no_panggil')."&no_urut=".$this->get_var('no_urut')."&doctor_id=".$this->get_var('doctor_id');
		$on_ch.="&phone_call=".$this->get_var('phone_call');
		if($upid==0)
		{
			$on_ch.="&nama_bebas='+frm.nama_bebas.value+'&alamat_bebas='+frm.alamat_bebas.value+'";
			$on_ch.="&lahir_bebas_dd='+frm.lahir_bebas_dd.value+'";
			$on_ch.="&lahir_bebas_mm='+frm.lahir_bebas_mm.value+'";
			$on_ch.="&lahir_bebas_yy='+frm.lahir_bebas_yy.value+'";
			$on_ch.="&sex_bebas='+frm.sex_bbs.value+'";
		}
		$on_ch.="&".MYSID."');";
		$sql = "
            SELECT 	a.ifirm_name, a.ifirm_id 
            	FROM 	insurance_firm a,firm_type b 
            	WHERE 	a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
                AND a.end_date > now() ";
		if($pasien_tipe=='askes')
		{
			$sql .= " AND is_askes='t'";
			$this->Q['ifirm_id'] = $this->P['ifirm_id'] = $base->dbGetOne("SELECT ifirm_id FROM insurance_firm WHERE is_askes='t'");
			$readonly = "readonly";
			$blankfirst = false;
		}
		elseif($pasien_tipe=='umum')
		{
			$sql .= " AND 1=2";
			$blankfirst = true;
			$dis_jamin='none';//display
			//$disabled_jamin = 'disabled';
		}
		elseif($pasien_tipe=='karyawan')
		{
			$sql .= " AND a.ifirm_id = 1973";
			$blankfirst = true;
		}
		elseif($pasien_tipe=='khusus')
		{
			//$sql .= " AND a.ifirm_id IN (1915,1916,1917)";
			$blankfirst = true;
		}
		else
		{			
			//$sql .= " AND a.ifirm_id NOT IN (354,1915,1916,1917)";
			$sql .= " AND is_askes='f'";
			$blankfirst = true;
		}
		
		if($this->Q['mod']=='patient_admit_mcu') // Buat MCU ajah
		{
			$sql .= " AND a.ifirm_id IN(SELECT DISTINCT x.ifirm_id FROM mcu_firm x WHERE x.is_closed='f')";
		}

		$sql .= " order by lower(a.ifirm_name)";
        #print_r($sql);		
        $res_firm = $base->dbQuery($sql);
        $cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        $blankfirst, false, 0, 'class="textbox" onChange="'.$on_ch.'"'.$disabled_jamin.'');
        // }}}
        //insurance_firm_member  combo box/*{{{*/
        // @author Ary Andriansyah 2004/10/15 3:45:39
        $dis_jamin='none';
		#echo $this->get_var('ifirm_id');
        if($this->get_var('ifirm_id')!='')
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
					
					$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$this->get_var('ifirm_id'));
        }
        /*}}}*/
		
		// jika pid nya 0 berarti pasien 'bebas'  /* dadan */ /*{{{*/
		if($upid==0) 	/* dadan */
		{
			if(!empty($_SESSION['admit_lab']))
			{
				$this->P = $_SESSION['admit_lab'];
			}
		
			$dp = new dateparse;
			$dd = $dp->get_combo_option_date($this->get_var('lahir_bebas_dd'));
			$mm = $dp->get_combo_option_month_long($this->get_var('lahir_bebas_mm'));
			$yy = $dp->get_combo_option_year($this->get_var('lahir_bebas_yy'), date('Y') - 80, date('Y'));
			$vnama_pasien = "<input type='text' name='nama_bebas' value='".$this->get_var('nama_bebas')."' class='textbox'>";		
			$valamat_rumah = "<input type='text' size='45' name='alamat_bebas' value='".$this->get_var('alamat_bebas')."' class='textbox'>";		
			
			/*
			$vbirth = '<select name="lahir_bebas_dd" class="textbox"><option value=""></option>'.$dd.'</select>&nbsp;';		
			$vbirth .= '<select name="lahir_bebas_mm" class="textbox"><option value=""></option>'.$mm.'</select>&nbsp;';
			#$vbirth .= '<select name="lahir_bebas_yy" class="textbox"><option value=""></option>'.$yy.'</select>';
			*/
			$vbirth .= '<input name="lahir_bebas_dd" type="text" class="textbox" id="lahir_bebas_dd" size="4" value="'.$this->get_var('lahir_bebas_dd').'">/';
			$vbirth .= '<input name="lahir_bebas_mm" type="text" class="textbox" id="lahir_bebas_mm" size="4" value="'.$this->get_var('lahir_bebas_mm').'">/';
			$vbirth .= '<input name="lahir_bebas_yy" type="text" class="textbox" id="lahir_bebas_yy" size="6" value="'.$this->get_var('lahir_bebas_yy').'">';
			
			$gender  = $this->get_var('sex_bebas');
			$check_m = ($gender=='m' || $gender=='')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			$gender  = ($gender=='')?'m':$gender;
			$vjk = "<input type=\"radio\" name=\"sex_bebas\" value=\"m\" ".$check_m." onClick=\"frm.sex_bbs.value='m';\">".$base->getLang('Laki-laki')." &nbsp;&nbsp;<input type=\"hidden\" name=\"sex_bbs\" value=".$gender.">";
			$vjk .= "<br><input type=\"radio\" name=\"sex_bebas\" value=\"f\" ".$check_f." onClick=\"frm.sex_bbs.value='f';\">".$base->getLang('Perempuan')."	";
			$vcp	=	'<input name="contact_person" type="text" class="textbox" value="'.$this->get_var('contact_person','').'" />';
		}
		else
		{
			$vnama_pasien = ucwords($rs->fields['name_real']).($rs->fields['name_marga']?" , {$rs->fields['name_marga']}":"");
			$valamat_rumah= $rs->fields['addr_str'];
			$vbirth = $d->isodate2string($rs->fields['date_birth']);
			$vjk = $this->get_sex($rs->fields['sex']);
		}
	/*}}}*/
    //kelas yang d minta  @author Ary Andriansyah
    $sql_kls = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs_kls = $base->dbquery($sql_kls);
    if($rs->fields['vip_position']!='')
	{
		$vip_position = '<tr valign="top">
							<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
							<td align="left" class="red" colspan="3"><strong>'.$rs->fields['vip_position'].'
							</strong></td>
						  </tr>';
	}
	
	// --- ALASAN Masuk RS ---
	$kasus_polisi = '<input type="radio" name="kasus_polisi" value="t">
						'.$base->getLang('Ya').',
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="kasus_polisi" value="f" checked>
						'.$base->getLang('Tidak').'
						';
	$perlu_visum = '<input type="radio" name="perlu_visum" value="t">
						'.$base->getLang('Ya').'
						&nbsp;&nbsp;&nbsp;&nbsp;
						<input type="radio" name="perlu_visum" value="f" checked>
						'.$base->getLang('Tidak').'
						';
  /*
	$sql = "SELECT * FROM (
			SELECT 'Kecelakaan' 	AS desc, 1 AS reg_reason UNION
			SELECT 'Penyakit gawat' AS desc, 2 AS reg_reason UNION
			SELECT 'Lain-lain' 		AS desc, 3 AS reg_reason
			) x ORDER BY reg_reason
			";
  */
  $sql = "SELECT * FROM (
      SELECT '".$base->getLang('Kecelakaan')."'   AS desc, 1 AS reg_reason UNION
      SELECT '".$base->getLang('Kecelakaan Kerja')."'   AS desc, 2 AS reg_reason UNION
      SELECT '".$base->getLang('Perkelahian')."' AS desc, 3 AS reg_reason UNION
      SELECT '".$base->getLang('Keracunan')."' AS desc, 4 AS reg_reason UNION
      SELECT '".$base->getLang('Melahirkan')."'    AS desc, 5 AS reg_reason UNION
      SELECT '".$base->getLang('Lain-lain')."'    AS desc, 6 AS reg_reason
      ) x ORDER BY reg_reason
      ";
	$rs = $base->dbQuery($sql);
	$reg_reason = $rs->GetMenu2('reg_reason',$defstr=$this->get_var('reg_reason'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	// --- XXX ---
	
	// AMBULAN
	$tujuan_real = '<input type="text" name="tujuan_real" id="tujuan_real" value="" class="textbox">';
	
	$sql = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=29"; // 29=ambulan;
	$rs_amb = $base->dbQuery($sql);
	$tujuan = $rs_amb->GetMenu2('ptiid',$defstr=$this->get_var('ptiid'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
	
	$jrk_lbh = '<input type="text" name="jrk_lbh" id="jrk_lbh" value="0" class="textbox" size="5"> Kilometer';
	
	// Dadan : Untuk perjanjian numpang coding disini
	if($peid != '')
	{
		$sql = "SELECT * FROM perjanjian WHERE peid=". @intval($peid);
		$rs_perj = $base->dbQuery($sql);
		// INJECT kelas
		if($this->get_var('hcid')=='')
			$this->Q['hcid'] = $this->P['hcid'] = $rs_perj->fields['hcid'];
		// INJECT doctor_id
		if($this->get_var('doctor_id')=='')
			$this->Q['doctor_id'] = $this->P['doctor_id'] = $rs_perj->fields['doctor_id'];
		// INJECT hbid
		if($this->get_var('hbid')=='')
			$this->Q['hbid'] = $this->P['hbid'] = $rs_perj->fields['hbid'];
		$is_perj = 'yes';
	}
	
	if($this->get_var('hcid')!='') {
		$sqh = "SELECT  a.class_name,b.room_prefix,b.room_nr,c.bed_nr
				FROM 	hotel_class a,hotel_room b, hotel_bed c 
				WHERE 	a.hcid=".$this->get_var('hcid')." AND a.hcid=b.hcid AND b.hrid=c.hrid 
						AND a.is_temp_closed='f'
					  	AND b.is_temporary_closed='f' AND c.is_temporary_closed='f'
					  	AND b.is_del='f' AND c.is_del='f'
						";
		$sqh .= ($this->get_var('hbid')!='')?"AND c.hbid=".$this->get_var('hbid'):'';
		$sqh .= " ORDER BY c.hrid,c.bed_nr";
		$rh = $base->dbQuery($sqh);
		$clname = $rh->fields['class_name'];
		$room_nr = $rh->fields['room_prefix'].' '.$rh->fields['room_nr'];
		$bed_nr = $rh->fields['bed_nr'];
	}
	
	$sqh = "
			select '".$base->getLang('Ayah')."', 'Ayah' as id union
			select '".$base->getLang('Ibu')."', 'Ibu' as id union
			select '".$base->getLang('Suami')."', 'Suami' as id union
			select '".$base->getLang('Istri')."', 'Istri' as id union
			select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
			select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
			select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
			select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
			select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
			select '".$base->getLang('Sendiri')."', 'Sendiri' as id union
			select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
			order by id desc
			";
	#echo '<pre>'.$sqh.'</pre>';
	$rh = $base->dbQuery($sqh);
	$vhubpegawai = $rh->getMenu2('hub_pegawai', $this->get_var('hub_pegawai'), true, false, 0, 'class="textbox"');
	
    $tpl->assign(array(
          'VDISP'			=> ($upid==0)?'none':'',
	  'VURL_PASIEN_TIPE'		=> $on_ch_pasien_tipe,
	  'VCHECK_PT_UMUM'		=> $check_pt_umum,
	  'VCHECK_PT_ASKES'		=> $check_pt_askes,
	  'VCHECK_PT_PERUSAHAAN'	=> $check_pt_perusahaan,
	  'VCHECK_PT_KARYAWAN'		=> $check_pt_karyawan,
	  'VCHECK_PT_KHUSUS'		=> $check_pt_khusus,
          'VRJK_LUAR'			=> $slc,
          'REGPID'       		=> '',
          'REGISTRASI'   		=> $base->getLang('REGISTRASI PASIEN RAWAT INAP'),
          'REGISTRASI_MCU'   		=> $base->getLang('REGISTRASI PASIEN MEDICAL CHECKUP'),
          'NOTYET'       		=> $base->getLang('belum tersedia'),
	  'PILIH PAKET'			=> $base->getLang('Pilih Paket'),
          'VTGLREG'       		=> $base->getLang('belum tersedia'),
          'PID'          		=> $upid,
          'VNAMA_PASIEN'		=> $vnama_pasien,
          'VNAMA_KELUARGA'    	=> $rs->fields['name_family'],
		  'VIP_POSITION'		=> $vip_position,
          'VBIRTH'    			=> $vbirth,
          'VJK'    				=> $vjk,
          'VALAMAT_RUMAH'    	=> $valamat_rumah,
          'VALM_LUAR'			=>$this->P['alm_luar'],
          'VNAMA_LUAR'			=>$this->P['nama_luar'],
          'CLNAME'          	=> $this->get_var('clname', $clname),
          'SELECT_KELAS'   	 	=> '',
          //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$this->P['hcid'],false,false,0,'class="textbox"'),
          'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Kelas yang ditempati'),//('Kelas yang diminta'),//('Pilih Kamar Rawat'),
          'NOREKMED'     => $this->get_medical_record_id(intval($upid)),
		  'HCID' => $this->get_var('hcid'),
		  'HRID' => $this->get_var('hrid'),
          'HBID' => $this->get_var('hbid'),
		  'IS_PERJ'	=>	$is_perj,
          'VBED_NR' => $this->get_var('bed_nr', $bed_nr),
          'VROOM_NR' => $this->get_var('room_nr', $room_nr),
          'VRUJUK' => $this->P['rujuk'],
          'VDIAG' => $this->P['diag'],
          'VASURANSI' => $this->P['asuransi'],
          'VTERAPI' => $this->P['terapi'],
          'VNOTE' => $this->P['catatan'],
          'VPAYA' => ($this->P['pay'] == '1') ? 'checked' : '',
          'VPAYP' => ($this->P['pay'] == '2') ? 'checked' : '',
          'VPAYB' => ($this->P['pay'] == '3') ? 'checked' : '',
          'VFGID' => ($fgid=='') ? '' : $fgid,
          'sqlnya' => $fgid,
          'VPENJAMIN' => $cbo_firm,
          'VPENJAMIN_A'=>$cbo_firm1,
          'VDISJAMIN'=>$dis_jamin,
          'VBAGIAN'  =>$this->get_var('bagian'),
          'VGROUP'=>$this->get_var('subgroup'),
          'VNOPEG'=>$this->get_var('nopeg'),
          'VNAMAPEG'=>$this->get_var('nama_pegawai'),
          //'VHUBPEG'=>$this->get_var('hub_pegawai'),
		  'VHUBPEG'=>$vhubpegawai,
          //'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox"'),
		  'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),true,false,0,'class="textbox" id="req_hcid" onchange="if(confirm(\''.$base->getLang('Apakah termasuk pasien titipann ?').'\')) return true; else this.value = \'\';"'),
		  
		  'VKASUS_POLISI'	=> $kasus_polisi,
		  'VPERLU_VISUM'	=> $perlu_visum,
		  'VREG_REASON'		=> $reg_reason,
		  'VTUJUAN_REAL'	=> $tujuan_real,
		  'VTUJUAN'		=> $tujuan,
		  'VJRK_LBH'	=> $jrk_lbh,
		  'VCURRYEAR'	=> date('Y'),
		  'VCURRMONTH'	=> date('m'),
		  'VCURRDAY'	=> date('d'),
		  'vifirm_id'	=> $this->get_var('ifirm_id'),
		  'pe_ok_id'		=> $this->get_var('pe_ok_id'),
		  'PEID'		=> $peid,
		  'VPHONE_CALL_NOTE'	=> $this->get_var('phone_call_note'),
			'VNAMA_KONTAK'	=>	$vcp,
          ));
    }/*}}}*/

    function _get_ops_list_tpl($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('patient_list_ops.html');
        $tpl->defineDynamicBlock(array('row'));

        $regpid = @intval($this->get_var('regpid'));

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');
        return $tpl;
    }/*}}}*/

	function sub_force_register($base, $alertmsg = '&nbsp;') /*{{{*/
	{
		$tpl = $base->_get_tpl('form_auth.html');
		$pid = $this->get_var('pid');
		$tpl->assign(array(
			'ALERTMSG'	=> $alertmsg,
			'TITLE'		=> $base->getLang('Masukan password administrator sistem'),
			'PASSWD'	=> 'Enter Password',
			'LOGIN'		=> ' Ok ',
			'CLOSE'		=> 'Cancel',
			'ACTION'	=> '?mod=force_register_act&pid='.$pid.'&'.MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_force_register_act($base) /*{{{*/
	{
		$pid = $this->get_var('pid');
		$incoming_pass = md5($this->get_var('pass'));
		$sql = "SELECT login_pass FROM web_users WHERE is_admin='t'";
		$rs  = $base->dbQuery($sql);
		$passed = 0;
		while(!$rs->EOF)
		{
			$admin_pass = $rs->fields['login_pass'];
			if($incoming_pass == $admin_pass)
			{
				$passed++;
				break;
			}
			$rs->movenext();
		}
		if($passed > 0)
		{
			$_SESSION['force_register'][$pid] = 't';
			die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		}
		
		return $this->sub_force_register($base, 'Please enter the correct password');
		
	} /*}}}*/
	
	function check_default_insurance_person($base , $pid) /*{{{*/
	{
		#$pid = $this->get_var('pid');
		$sql = "SELECT * FROM person WHERE pid=".$pid;
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			return array();
		}
		$data_patient['ifirm_id'] 		= $rs->fields['ifirm_id'];
		$data_patient['firm_member'] 	= $rs->fields['firm_member'];
		$data_patient['bagian'] 		= $rs->fields['bagian'];
		$data_patient['subgroup'] 		= $rs->fields['subgroup'];
		$data_patient['nopeg'] 			= $rs->fields['nopeg'];
		$data_patient['nama_pegawai'] 	= $rs->fields['nama_pegawai'];
		$data_patient['hub_pegawai'] 	= $rs->fields['hub_pegawai'];
		$is_askes = $this->check_firm_is_askes($base,$data_patient['ifirm_id']);
		if($data_patient['ifirm_id']!='' && $data_patient['ifirm_id']!=0)
		{
			if($is_askes=='t')
				$data_patient['pasien_tipe'] = ''.$base->getLang('askes').'';
			else
				$data_patient['pasien_tipe'] = ''.$base->getLang('perusahaan').'';
		}
		else
		{
			//$data_patient['pasien_tipe'] = ''.$base->getLang('umum').'';
			$data_patient['pasien_tipe'] = 'umum';
		}
		return $data_patient;
	}  /*}}}*/
/*---------------luthfi test------------*/

 function sub_patient_search_result_rujukan($base)/*{{{*/
  {

	$d = new DateParse;
    $tpl = $base->_get_tpl('patient_list_rujukan.html');
    $tpl->defineDynamicBlock('row');

    $keyw = strtolower($this->Q['keyword']);
	$keyw = str_replace("-","",$keyw);
   /* $sql = "SELECT 	MAX(a.regpid) as regpid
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
			ORDER BY b.name_real";*/
	$sql = "SELECT 	a.regpid as regpid
				   ,a.reg_date
					,a.pid,a.nama_bebas
					,b.name_real
					,b.name_marga,b.sex,b.date_birth,b.birth_place,b.addr_str,c.name_short
			FROM 	regpatient a, person b, department c
			WHERE 	a.pid<>0
					AND a.is_discharged='f'
					--AND a.is_inpatient='f'
					AND a.pid=b.pid
					AND a.current_dept_nr=c.did
					--AND c.did=15
					--AND c.did=16
					AND (LOWER(b.name_real) LIKE '%%".$keyw."%%' OR b.pid=".@intval($keyw).")
					/* -- blocked by dadan
					AND a.regpid=(SELECT max(regpid) FROM regpatient
						WHERE pid=a.pid)
					*/
        	ORDER BY LOWER(b.name_real) ASC, a.regpid DESC";
			#echo $sql; 
	$rs  = $base->dbQuery($sql);
	$tpl->Assign(array(
		'TITLE'	=> $base->getLang('Hasil pencarian pasien'),
		'No.RM'=>$base->getLang('No.RM'),
		'Nama'=> $base->getLang('Nama'),
		'Alamat'=> $base->getLang('Alamat'),
		'Keterangan'=> $base->getLang('Keterangan'),
		'Tgl.Masuk'=> $base->getLang('Tgl.Masuk'),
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
		$tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="5">
                     <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font><br><input name="batal" type="button" id="batal2" class="buttons" value="'.$base->getLang('kembali').'" onClick="history.go(-1);"></td></tr>');
		
	}
	
	while(!$rs->EOF)
	{   
		if($this->get_var('mod')=='search_from_lab')
		{ 
	   	$hrefx = "?mod=lab_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=lab&".MYSID."";
		}
		else if($this->get_var('mod')=='search_from_rad')
		{
	   	$hrefx = "?mod=radiologi_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=rad&".MYSID."";		
		}
		else if($this->get_var('mod')=='search_from_blood')
		{
	   	$hrefx = "?mod=bloodbank_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=blood&".MYSID."";		
		}
		else if($this->get_var('mod')=='search_from_ambulance_j')
                {
                $hrefx = "?mod=ambulance_j_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=amb&".MYSID."";
                }
		else if($this->get_var('mod')=='search_from_hemodialisa')
		{
			$hrefx = "?mod=hemodialisa_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=hemo&".MYSID."";
		}
		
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
        'VTGL'    => $d->dbtstamp2stringlong($rs->fields['reg_date']),
		'VDEPT'    => $rs->fields['name_short'],
		'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
        		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}

    $this->tpl = $tpl;
  }/*}}}*/	
  
  	function sub_edit_diagnosa_awal($base)/*{{{*/	
	{
		$tpl = $base->_get_tpl('edit_diagnosa_awal.html');
		
		$regpid = $this->get_var('regpid');
		$alasan = $this->get_var('alasan');
		$act 	= $this->get_var('act');
		
		if($act=='tampil')
		{
			$diagawal = $base->dbgetone("SELECT referrer_notes FROM regpatient WHERE regpid = ".$regpid);
			
			$tpl->assign(array(
				'REGPID'		=> $regpid,
				'EDIT DIAGNOSA'	=> $base->getLang('Edit Diagnosa Awal'),
				'DIAGAWAL'		=> $diagawal,
				'ALASAN'		=> $alasan,
				'Simpan'		=> $base->getLang('Simpan'),
			));
		}
		elseif($act=='simpan')
		{
			$diagnosa_awal =  $this->get_var('diagnosa_awal');
			
			$base->db->beginTrans();
			
			$rsreg = $base->dbquery("SELECT no_reg,referrer_notes FROM regpatient WHERE regpid = ".$regpid);
			$diagsebelum = $rsreg->fields['referrer_notes'];
			$no_reg = $rsreg->fields['no_reg'];
			
			$sql = "UPDATE regpatient SET referrer_notes ='".$diagnosa_awal."' WHERE regpid = ".$regpid;	
			//die($sql);		
			$ok = $base->dbquery($sql);
			
			/*if($ok)
			{				
				$rec['tgl_edit_kamar']		= 'now()' ;
				$rec['alasan_edit_kamar']	= $alasan ;
				$rec['edit_by']				= $_SESSION['userdata']->pid;
				$rec['edit_what']			= 'diagnosa';
				$rec['other_fields']		= $diagsebelum;
				$rec['other_fields2']		= $diagnosa_awal;
				$rec['which_no_reg']		= $no_reg;
				
				$rsin = $base->dbquery("SELECT * FROM history_edit_kamar WHERE 1=2");
				$sqli = $base->db->getInsertSql($rsin, $rec);
				
				$ok = $base->dbquery($sqli);
			}*/
			
			if($ok)
			{
				$base->db->CommitTrans();	
				die("<script>window.opener.location.reload();window.close();</script>");
			}
			else
			{
				$base->db->rollBackTrans();
				die("<script>alert('GAGAL MELAKUKAN EDIT DIAGNOSA AWAL');window.close();</script>");
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_edit_perujuk($base)/*{{{*/	
	{
		$tpl = $base->_get_tpl('edit_perujuk.html');
		$regpid = $this->get_var('regpid');
        $id_luar = $this->get_var('id_luar');
		
		$sql_h = "select referrer_internal_dr, referrer_dr, referrer_name, referrer_address, rdid, id_perujuk_luar from regpatient where regpid={$regpid}";
		$rh = $base->dbquery($sql_h);
		
		if($rh->fields['referrer_dr']=='Dalam R.S.')
		{
			$c_1 = 'checked'; $c_2 = ''; $c_3 = '';
			$dis_1 = 'disabled="disabled"';
			$rujuk_id = $rh->fields['referrer_internal_dr'];
			$id_perujuk_luar = 0;
		}
		elseif($rh->fields['referrer_dr']=='Dari Luar')
		{
			$c_1 = ''; $c_2 = 'checked'; $c_3 = '';
			$id_luar = $rh->fields['rdid'];
			$id_perujuk_luar = $rh->fields['id_perujuk_luar'];
			$dis_1 = '';
		}
		elseif($rh->fields['referrer_dr']=='Keinginan Sendiri')
		{
			$c_1 = ''; $c_2 = ''; $c_3 = 'checked';
			$dis_1 = '';
			$id_perujuk_luar = 0;
		}
		
		$sql = "SELECT a.nama,a.pid FROM list_dokter a";
		$rs = $base->dbquery($sql);
		$tpl->assign('DLIST',$rs->getMenu2('rujuk_id', $rujuk_id,true,false,0,'class="textbox" {$dis_1}'));
		
        $sql = "SELECT deptname, rdid FROM referrer_dept ORDER BY rdid";
		$rs_luar = $base->dbquery($sql);
		$luar_rs = $rs_luar->getmenu2('id_luar',$id_luar,false,false,0,'disabled="disabled" class="textbox" id="id_luar"');		
				
		$tpl->assign(array(
			'REGPID'	=> $regpid,
			'Edit_Perujuk'=>$base->getLang('Edit Perujuk'),
			'Dirujuk_Oleh'=>$base->getLang('Dirujuk '),
			'Dalam_RS'=>$base->getLang('Dalam RS'),
			'Luar_RS'=>$base->getLang('Luar RS'),
			'Nama'=>$base->getLang('Nama'),
			'Telp'=>$base->getLang('Telp'),
			'Alamat'=>$base->getLang('Alamat'),
			'Keinginan_Sendiri'=>$base->getLang('inisiatif Sendiri'),
			'Simpan'=>$base->getLang('Simpan'),
            'VLUAR_RS'  => $luar_rs,//add icep --> nampilin list jenis rujukan dari luar
            'Batal'=>$base->getLang('Batal'),
			'c_1' => $c_1,
			'c_2' => $c_2,
			'c_3' => $c_3,
			'id_perujuk_luar' => $id_perujuk_luar,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_edit_perujuk($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$rujukan = $this->get_var('rujukan');
        if($rujukan == '1')//dr dari dalam
        {
            $ref_dr = "Dalam R.S.";
            $ref_name = "";
            $ref_addr = "";
            $rdid = null;
            $ref_int_dr = $this->get_var('rujuk_id');
        }elseif($rujukan == '2'){  //dr dari luar
            $ref_dr = "Dari Luar";
            $ref_name = $this->get_var('nama_luar');
            $ref_addr = $this->get_var('alm_luar');
            $rdid = $this->get_var('id_luar');
            $ref_int_dr = "";
        }elseif($rujukan == '3'){   //keinginan sendiri
            $ref_dr = "Keinginan Sendiri";
            $ref_name = "";
            $ref_addr = "";
            $rdid = null;
            $ref_int_dr = "";
        }
		
		// autosave perujuk (luar rs)
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
			
			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;
				$sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				$ok = $base->dbQuery($sql_rujuk);
			} else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
			}
			
		}
		$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
		
		$record['referrer_name'] = $ref_name;
        $record['referrer_address'] = $ref_addr;
        if($ref_int_dr != '')$record['referrer_internal_dr'] = $ref_int_dr;
        $record['referrer_dr'] = $ref_dr;
        $record['rdid'] = $rdid;
		
		$sql = "SELECT * FROM regpatient WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		$sqlu= $base->db->getUpdateSql($rs, $record);
		//die($sqlu);
		
		$ok  = $base->dbQuery($sqlu);
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");

	}/*}}}*/	
	
	function check_slot_time($base,$doc_id,$did,$next_time,$until_time,$dsid)/*{{{*/
	{
		$from = $this->get_var('from');
		$timeToCheck['next_time'] = date("Y-m-d H:i:s",$next_time);
		$timeToCheck['until_time'] = date("Y-m-d H:i:s",$until_time);
		$max_no_urut = $this->get_max_no_urut($base,$dsid);
		
		$base->db->debug = false;
		
		$sql = "SELECT * FROM (
					SELECT a.regpid, a.pid
						   ,a.doctor_id
						   ,a.waktu_periksa
						   ,c.name_real AS nama
						   ,'f' AS is_janji
						   ,a.no_urut
					FROM   regpatient a, doctor_schedule b, person c
					WHERE  a.is_discharged='f'
						   AND a.is_inpatient='f'
						   AND a.dsid=b.dsid
						   AND a.pid=c.pid
						   AND a.dsid=".$dsid."
						   AND a.waktu_periksa IS NOT NULL
						   AND a.waktu_periksa BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
					UNION ALL
					SELECT NULL AS regpid,a.pid, a.doctor_id, a.tgl_janji
						   ,(CASE WHEN b.pid IS NOT NULL THEN b.name_real
						   ELSE a.nama
						   END) AS nama
						   ,'t' AS is_janji
						   ,a.no_urut
					FROM   perjanjian a
					LEFT JOIN person b
					ON     a.pid=b.pid
					WHERE  a.dsid=".$dsid."
						   AND a.tgl_janji IS NOT NULL
						   AND a.tgl_janji BETWEEN '".$timeToCheck['next_time']."' AND '".$timeToCheck['until_time']."'
				) x";
				#echo $sql."<br><br>\n\n";
		$rs  = $base->dbQuery($sql);
		
		$base->db->debug = false;
		
		$pasien['pid'] = $rs->fields['pid'];
		$pasien['nama_janji'] = $rs->fields['nama'];
		$pasien['peid'] = $rs->fields['peid'];
		$pasien['color'] = '#FFFFFF';
		
		if(!$rs->EOF) // ada pasien
		{
			$pasien['name'] = $rs->fields['nama'];
			$pasien['color'] = '#FFDDDD';
			$pasien['no_urut'] = $rs->fields['no_urut'];
		}
		else
		{
			$nd = getdate();
			$now = mktime($nd['hours'],$nd['minutes'],$nd['seconds'],$nd['mon'],$nd['mday'],$nd['year']);
			#echo $next_time." - ".$now."<br>";
			if($next_time < $now) // waktunya sudah lewat
			{
				$pasien['func'] = '';
				$pasien['color'] = '#E4E4E4';
			}
			else
			{
				$pasien['func'] = '<input type="button" value="'.$base->getLang('Pilih waktu ini').'" class="buttons" onclick="{CLICK}">';
				$pasien['no_urut'] = $max_no_urut + 1;
			}
		}
		#$base->db->debug = true;
		return $pasien;
	}/*}}}*/

	function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    
    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));
		$a=date ("z", mktime (0,0,0,$m,$d,$y));
		$b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
		//$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
		//$week = intval(strftime("%U",$diff));
		
    if($y2!=$y)
			$c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
		else
			$c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j);
  }/*}}}*/
  
  function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
  
  function sub_all_soap ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('all_soap.html');
    $tpl->defineDynamicBlock(array('row'));
	$d = new dateparse;
	$tmp_did = $this->get_var('pid',0);   
	$regpid = $this->get_var('regpid',0); 	
	$regpidd = $this->get_var('regpidd');
	#$base->db->debug = true;
	$data = $this->_getAllDiagnosa_by_PID($base, $tmp_did, $regpid);
	#$base->db->debug = false;
	$count_konsul = 0;
	$count_diag = 0;
	
	$show_next_break = 'f';
	$visit_for = -1;
	$validasi_regpatient = "SELECT date(reg_date) as reg_date,is_inpatient FROM regpatient WHERE regpid =".$regpidd;
	$rs_regpatient = $base->dbquery($validasi_regpatient);
	if(is_array($data) && !empty($data)) {
		//var_dump($data);
		foreach ($data as $k=>$val) 
		{
			$show_next_break = 't';
			$data = $val['data'];
			if ($val['table'] == 'ops_diagnosa') 
			{				
				$count_diag++;
				$resep = $data['resep'] !='' ? '<u><b>'.$base->getLang('RESEP').' : </b></u><pre>'.$data['resep'].'</pre>' : '';
				$img = '<br><a '.
							'href="?mod=applet_image_show&cmd=show_ops_image&'.
							"odid={$data['odid']}&" . MYSID .'" '.
							'onClick="NewWindow(this.href,\'image\',640,400,\'yes\');'.
							'return false;\">[view image]'.
						'</a>';
			  
				$img = $data['img'] != '' ? $img : '';
				if($_SESSION['userdata']->is_admin=='t')
				{	
					$hapus = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
				}
				else
				{
					$hapus = '';
				}
				
				// ddn @ 04 apr 05
				if($val['data']['regpid'] == $regpid) 
					$bgcolor = 'bgcolor="#C2C7C7"';
				else 
					$bgcolor = 'bgcolor="#E0E0E0"';
				
				$tinggi_badan=(empty($data['height']))?'-':$data['height'];
				$berat_badan=(empty($data['weight']))?'-':$data['weight'];
				$bmi_8=(empty($data['bmi']))?'-':$data['bmi'];
				$bp_8=(empty($data['bp']))?'-':$data['bp'];
				$pr_8=(empty($data['pr']))?'-':$data['pr'];
				$rr2=(empty($data['rr']))?'-':$data['rr'];
				$temperature2=(empty($data['temperature']))?'-':$data['temperature'];
				$alergi2=(empty($data['alergi']))?'-':$data['alergi'];
				if($alergi2=="t")
					$alergi2="Yes"	;
				else
					$alergi2="No"	;
				$obt_alergi2=(empty($data['obt_alergi']))?'-':$data['obt_alergi'];
				$data_tgl = explode('-', $data['tanggal']);
				
				$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
				if($visit!=$visit_old) {
					$visit_for++;
				}
				$visit_old = $visit;		
				//pau: bila ada data migrasi, tampilkan
				$addnote = '';
				$addnote .= ($data['height'] != '') ? "Height: {$data['height']} ; " : '';
				$addnote .= ($data['weight'] != '') ? "Weight: {$data['weight']} ; " : '';
				$addnote .= ($data['bmi'] != '') ? "BMI: {$data['bmi']} ; " : '';
				$addnote .= ($data['bp'] != '') ? "B/P: {$data['bp']} ; " : '';
				$addnote .= ($data['pr'] != '') ? "PR: {$data['bmi']} ; " : '';
				$addnote .= ($data['rr'] != '') ? "RR: {$data['rr']} ; " : '';
				$addnote .= ($data['head_circumference'] != '') ? "Head Circumference: {$data['head_circumference']} ; " : '';
				$addnote .= ($data['umur'] != '') ? $base->getLang('umur').": {$data['umur']} ; " : '';
				if ($addnote != '') $addnote .= "<br>\r\n";
				
				$date = $d->dbtstamp2stringlong($data['diag_date']);
				$s = explode(" ",$data['diag_date']);
				$tmp_date=explode("-", $s[0]);
				$bln = ($tmp_date[1]);
				$tanggal = "{$tmp_date[0]}-$bln-{$tmp_date[2]}";
				$color = '';
				
				//echo $rs_regpatient->fields['reg_date']." a ".$tanggal." b ".$data['regpid']."<br>";
				if ($data['regpid']==$regpidd){
					if ($rs_regpatient->fields['is_inpatient']!='t'){
						if ($rs_regpatient->fields['reg_date']==$tanggal){
							//$date = '<font color="#FF6600">'.$d->dbtstamp2stringlong($data['diag_date']).'</font>';
							$color = 'style="color:#F30"';
						}
					}else {
						if ($tanggal>=$rs_regpatient->fields['reg_date']){
							//$date = '<font color="#FF6600">'.$d->dbtstamp2stringlong($data['diag_date']).'</font>';
							$color = 'style="color:#F30"';
						}	
					}
				}
				//echo $data['regpid'];
	
				$tpl->assignDynamic('row', array(
					'VCOLOR'   => $color,
					'VBGCOLOR' => $bgcolor,
					'DATE'     => $date,
					'TIME'     => ($data['is_inpatient']=='t' ? 'A':'V').$data['a_counter'].$data['v_counter'],
					'NOTE'     => $addnote.nl2br(str_replace(" "," ",$data['diagnosa'])),
					'RESEP'    => $resep,
					'H'		   => '&nbsp;<strong>Height : </strong>' . $height_2,
					'W'		   => '&nbsp;<strong>Weight : </strong>' . $weight,
					'BMI'	   => '&nbsp;<strong>BMI    : </strong>' . $bmi,
					'BP'	   => '&nbsp;<strong>BP	    : </strong>' . $bp,
					'PR'	   => '&nbsp;<strong>PR		: </strong>' . $pr,
					'RR'	   => '&nbsp;<strong>RR		: </strong>' . $rr,
					'TEMP'	   => '&nbsp;<strong>Tmp		: </strong>' . $temperature,					
					'ALRG'	   => '&nbsp;<strong>Alergi		: </strong>' . $alergi,
					'OBTALRG'	   => '&nbsp;<strong>Obat Alergi	: </strong>' . $obt_alergi,
					'NAME_DOK' => $data['perawat'],
					'OBAT'     => $data['obat'],
					'CHECKED'  => ($data['is_cat']=='t') ? $warn_img:'',
					'IMG'      => $img,
					'ENTRY'    => $this->_get_doctor_name($base, $data['doctor_id']),
					'VENTRY'   => $base->getLang('Entry To System:') . '<br>' . $data['entry_by'],
					'HAPUS'		=> $hapus,
				));
	
				$tpl->parseConcatDynamic('row');
			} 		
		}	
	} else {
		$tpl->assign('row', '');
	}
	
	$tpl->Assign(array(
      'TANGGAL' => $base->getLang('PREVIOUS DATE'),
      'CATATAN'   => $base->getLang('PREVIOUS NOTES'),
    ));

    $this->tpl = $tpl;
  }/*}}}*/

	function _getAllDiagnosa_by_PID(&$base, $pid, $regpid=0)/*{{{*/
    {
        $retval = array();
        $tmp = array();
        $tmpdata = array();
		
		$sql = "SELECT reg_type,a_counter,v_counter,reg_date,current_dept_nr 
      		FROM regpatient WHERE regpid=$regpid";
		$rscek = $base->dbquery($sql);

        // Get all SOAP type diagnosa.
/*        $sql = "SELECT 	a.height,a.weight,a.bmi,a.bp,a.pr,a.rr,a.temperature, a.head_circumference,a.alergi,a.obt_alergi,a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam, 
						to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, 
						a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id, 
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by, b.is_inpatient, b.a_counter, b.v_counter 
                FROM 	ops_diagnosa a,regpatient b 
				WHERE 	a.regpid=b.regpid AND b.pid='{$pid}' AND a.is_perawat='f' 						
						";
*/
	/*	 $sql = "SELECT * FROM (
				SELECT 	a.height,a.weight,a.bmi,a.bp,a.pr,a.rr,a.temperature, a.head_circumference,a.alergi,a.obt_alergi,a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam,
						to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id,
						a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id,
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by, b.is_inpatient, b.a_counter, b.v_counter 
                FROM 	ops_diagnosa a,regpatient b
				WHERE 	a.regpid=b.regpid AND b.pid='{$pid}' AND a.is_perawat='f'";
		$sql .= ($regpid==0)?"":" AND DATE(b.reg_date) < DATE('".$rscek->fields['reg_date']."') AND b.regpid<>$regpid";		
		$sql .="		
						UNION ALL
				SELECT 	NULL AS height,NULL AS weight,NULL AS bmi,NULL AS bp,NULL AS pr,NULL AS rr
						,NULL AS temperature,NULL AS head_circumference,NULL AS alergi,NULL AS obt_alergi
                        ,a.regpid
                        ,a.tgl_kunjungan
                        ,to_char(a.tgl_kunjungan,'HH24:MI') as jam,
						to_char(a.tgl_kunjungan,'YYYY-MM-dd') as tanggal, a.pid,
						a.diagnosa, FALSE AS is_cat, NULL AS img,NULL AS odid, NULL AS resep,a.create_id,
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by
                        , b.is_inpatient, b.a_counter, b.a_counter 
				FROM 	kunjungan_dokter a, regpatient b
				WHERE	b.pid='{$pid}' AND a.regpid=b.regpid
				        AND b.is_inpatient='t'
				)ax
				ORDER BY ax.tanggal
						"; 
						*/
	 $sql = "SELECT * FROM (
				SELECT 	a.height,a.weight,a.bmi,a.bp,a.pr,a.rr,a.temperature, a.head_circumference,a.alergi,a.obt_alergi,a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam,
						to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id,
						a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id,
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by, b.is_inpatient, b.a_counter, b.v_counter, a.umur
                FROM 	ops_diagnosa a,regpatient b
				WHERE 	a.regpid=b.regpid AND b.pid='{$pid}' AND a.is_perawat='f'";
		$sql .= ($regpid==0)?"":" AND DATE(b.reg_date) < DATE('".$rscek->fields['reg_date']."') AND b.regpid<>$regpid";		
		$sql .="		
						UNION ALL
				SELECT 	NULL AS height,NULL AS weight,NULL AS bmi,NULL AS bp,NULL AS pr,NULL AS rr
						,NULL AS temperature,NULL AS head_circumference,NULL AS alergi,NULL AS obt_alergi
                        ,a.regpid
                        ,a.tgl_kunjungan
                        ,to_char(a.tgl_kunjungan,'HH24:MI') as jam,
						to_char(a.tgl_kunjungan,'YYYY-MM-dd') as tanggal, a.pid,
						a.diagnosa, FALSE AS is_cat, NULL AS img,NULL AS odid, NULL AS resep,a.create_id,
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by
                        , b.is_inpatient, b.a_counter, b.a_counter,
						to_char((select age(a.tgl_kunjungan,  date_birth) FROM person WHERE pid=b.pid),'YY \"Year\" MM \"Month\" DD \"Days\"' ) as umur
				FROM 	kunjungan_dokter a, regpatient b
				WHERE	b.pid='{$pid}' AND a.regpid=b.regpid
				        AND b.is_inpatient='t'
				)ax
				ORDER BY ax.tanggal ASC
						"; 
		//$base -> db-> debug = true;
        $res = $base->dbQuery($sql);
		//$base -> db-> debug = false;
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['diag_date'], $matches);
			
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
			echo $demo;
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'ops_diagnosa',
                'data'  => $res->fields
            );
            $res->moveNext();
        }
		
        // Get all Konsultasi type diagnosa.
        $sql = "SELECT a.*,  to_char(a.konsul_date,  'HH24:MI') AS konsul_jam
					   ,  to_char(a.konsul_date,  'YYYY-MM-dd') AS konsul_hari
					   ,  to_char(a.finished_date,  'HH24:MI') AS finished_jam
					   ,  to_char(a.finished_date,  'YYYY-MM-dd') AS finished_hari
					   ,  (SELECT nama FROM list_dokter_perawat x WHERE x.pid=a.from_doctor_id) AS from_doctor
					   ,  (SELECT nama FROM list_dokter_perawat x WHERE x.pid=a.to_doctor_id) AS to_doctor
					   ,  (SELECT x.name_real FROM person x WHERE x.pid = a.create_id) AS create_by
					   ,  (SELECT login_name FROM web_users x WHERE x.pid=a.modify_id) AS modify_by
					   ,  b.is_inpatient, b.a_counter, b.v_counter 
				FROM order_konsul a
					 JOIN regpatient b ON b.regpid=a.regpid
				WHERE b.pid='{$pid}'";
		$sql .= ($regpid==0)?"":" AND DATE(b.reg_date) < DATE('".$rscek->fields['reg_date']."') AND b.regpid<>$regpid";
        $rr = $res = $base->dbQuery($sql);
		
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['finished_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'order_konsul',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Sorting temporary array values.
		//var_dump($tmp);
        arsort($tmp);
		//natsort($tmp);
		$tmp = array_keys($tmp);
		
        $data = array();
		
        foreach ($tmp as $k=>$key) {
            $data[] = $tmpdata[$key];
        }
		
        return $data;
    }/*}}}*/
	
//untuk akomodir perubahan akses untuk edit name : antio (antio_7@yahoo.com)	
function sub_person_edit_name($base)/*{{{*/
  {
	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid');	//add icep
		
    	if ($pid == ''){
      		$this->tpl = $base->getMessagePage($base->getLang('Harap pilih pasien dahulu.'));
      		return;
    	}

    	$sql = "SELECT a.name_real, a.name_nick, a.name_family
		         	FROM person a WHERE a.pid=".$pid
         ;
    	$rs = $base->dbquery($sql);
	
		if ($rs->EOF){
      		$this->tpl = $base->getMessagePage($base->getLang("Data tidak ditemukan"));
      		return;
    	}
	
    	$tpl = $base->_get_tpl("edit_name_form.html");
    	
        	
	      	
    		$tpl->assign(array(
    		'VNAME_REAL' => $rs->fields['name_real'],
			'VNAME_NICK' => $rs->fields['name_nick'],
			'VNAME_FAMILY' => $rs->fields['name_family'],	
			'VPID' => $pid,		
            'VREGPID' => $regpid,	//add icep		
		));

		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}
		
	$tpl->assign(array(
    	'NAMA_PASIEN' =>   $base->getLang('Nama Pasien'),
			'SUBMIT' =>$base->getLang('SUBMIT'),
			'CANCEL' =>$base->getLang('CANCEL'),
		));
	
    $this->tpl = $tpl;
  }/*}}}*/
	
  function sub_person_edit_name_act($base)/*{{{*/
  {
  		$pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');//add icep
  		$record['name_real']  = $this->get_var('nama_real');
		$record['name_nick']  = $this->get_var('name_nick');
		$record['name_family']  = $this->get_var('name_family');
		
		$sql = "SELECT * FROM person WHERE pid = $pid";
		
		
		$rs = $base->db->Execute($sql);
	
		$newsql = $base->db->GetUpdateSQL($rs, $record);
  
  			$base->kcfg['soft_error'] = true;
			$rs = $base->dbquery($newsql);
    		$base->kcfg['soft_error'] = false;
        
    		//if error ...
			if ($rs == FALSE){
				 $this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
			    //  $this->sub_add_person($base);
			     // return;
    		}
			else
			{
				//die($regpid);
                /*die("<script language='javascript'>window.opener.location.reload();window.close();</script>");*/
				die("<script language='javascript'>window.opener.location.reload('?mod=patient_select&cmd=view_detail&pid=$pid&regpid=$regpid&".MYSID."');window.opener.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid=$pid&".MYSID."');window.close();</script>");
				
 			}
  }/*}}}*/
	
	function sub_add_id_member_card($base)/*{{{*/
	{
		$pid = @intval($this->get_var('pid'));
		
		$sql = "SELECT nextval('person_member_id_seq'::regclass) AS mid ";
		$res = $base->dbQuery($sql);
		$record['member_id']  = $res->fields['mid'];
		$record['member_date'] = date('Y-m-d H:i:s');
		
		$sql = "SELECT * FROM person WHERE pid = $pid";
		$rs = $base->db->Execute($sql);
		
		$newsql = $base->db->GetUpdateSQL($rs, $record);
  
  	$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
    $base->kcfg['soft_error'] = false;
		
		//if error ...
		if ($rs == FALSE){
			 $this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
				//  $this->sub_add_person($base);
				 // return;
				 break;
			}
		else
		{
			die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		}
	}/*}}}*/	
	
	function sub_backdate_discharge($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('auth_form_backdate.html');
		$dp = new dateparse;
		
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$errmsg = $this->get_var('errmsg');
		
		$sql = "SELECT discharge_date FROM regpatient WHERE regpid='".$regpid."'";#echo $sql;
		$rs  = $base->dbQuery($sql);

		$date = explode(" ",$rs->fields['discharge_date']);
		$disdate = explode("-",$date[0]);
		$distime = explode(":",$date[1]);
		
		$tpl->assign(array(
			'ERRMSG'=> $errmsg,
			'VDATE'	=> $disdate[2]."-".$disdate[1]."-".$disdate[0],
			'HH'		=> $dp->get_combo_option_hour($distime[0]),
			'II'		=> $dp->get_combo_option_minute($distime[1]),
			'PID'		=> $pid,
			'REGPID'=> $regpid,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_backdate_discharge_act($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$pass = $this->get_var('password');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=patient_discharge_popup&pid=".$pid."&regpid=".$regpid."&".MYSID."&errmsg=Invalid Password');</script>");
		}
		
		// START updating
		$note = $this->get_var('note');
		$bdate = $this->get_var('bdate');
		$bhour = $this->get_var('bhour');
		$bminute = $this->get_var('bminute');
		$nbdate = explode("-",$bdate);
		$new_discharge_date = $nbdate[2]."-".$nbdate[1]."-".$nbdate[0]." ".$bhour.":".$bminute.":00";
		
		$sql = "SELECT discharge_date FROM regpatient WHERE regpid='".$regpid."'";
		$old_discharge_date = $base->dbGetOne($sql);
		
		$sqlu[] = "ALTER TABLE regpatient DISABLE trigger tfbu_regpatient";
		$sqlu[] = "ALTER TABLE regpatient DISABLE trigger tftau_regpatient";
		$sqlu[] = "UPDATE regpatient SET discharge_date='".$new_discharge_date."' WHERE regpid='".$regpid."'";
		$sqlu[] = "ALTER TABLE regpatient ENABLE trigger tfbu_regpatient";
		$sqlu[] = "ALTER TABLE regpatient ENABLE trigger tftau_regpatient";
		
		$sqlu[] = "INSERT INTO regdischarge_backdate 
									(regpid, old_discharge_date, new_discharge_date,create_id,note)
							 VALUES
									(".$regpid.", '".$old_discharge_date."',  '".$new_discharge_date."', ".$_SESSION['userdata']->pid.", '".$note."')";
		
		$base->db->beginTrans();
		$base->kcfg['soft_error'] = true;
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		/***********DEBUG***********/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG, rollback..');
		}
		/***********DEBUG***********/
		if($ok)
			$base->db->commitTrans();
			
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/
	
	//---------------- antio (addtional form for medical history --------------
	
	  function sub_medical_history ($base)/*{{{*/
  {
 	$dp = new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $pid = @intval($this->get_var('pid'));
	$var_be = @intval($this->get_var('id',1));
	$tpl = &$base->_get_tpl('laporan_resume_topframe.html');
    $sql = "SELECT *,AGE(date_birth) AS age FROM  regpatient  a,person b WHERE a.pid = b.pid and regpid=".$regpid;	
	//$base-> db->debug = true;
    $rs = $base->dbquery($sql);
	//$base-> db->debug = false;
    $photo = $base->dbGetOne("SELECT photo FROm person WHERE pid={$pid}");
    $tpl->assign(array(
      'VPID'          => $pid,
      'PHOTO'         => ($pid == 0) ? $this->show_person_photo_otc($pid,$photo,120,120) : $this->show_person_photo($pid,$photo,120,120), 
      'VREGPID'       => $regpid,
      'TITLE'         => $base->getLang('CATATAN PERKEMBANGAN'),
      'NO_RM'         => $base->getLang('No. Rekam Medis'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'DATE_BIRTH'	  => $base->getLang('Date Birth'),
	  'VDATE_BIRTH'	  => $dp->isodate2string($rs->fields['date_birth']),
	  'VAGE'	  	 => $rs->fields['age'],
	  'VNOREG'        => $this->get_medical_record_id($rs->fields('pid')),
      'NAME_REAL'     => $rs->fields('name_real'),
	  'SID'			  => MYSID,
	  'VSEX'		=>($rs->fields('sex')=='f')?'female':'male',
	  'VADDRESS'	=>$rs->fields('addr_str'),
	  'VPHONE'		=>$rs->fields('ph_nr'),
	  'VMOBILE'		=>$rs->fields('mobile_nr'),
	  'AGE'			=> $base->getLang('Date Birth'),
      ));
		
 	
		if($var_be==1)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=all_soap&pid='.$pid.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" width="100%" height="100%"  style="border:thin" scrolling="auto"></iframe>');
		
		}
		elseif($var_be==2)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=nurse_soap&pid='.$pid.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
			
		}  	
		elseif($var_be==3)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=ok_note&pid='.$pid.'&'.MYSID.'" id="frm_ok" name="frm_ok" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		}
		elseif($var_be==4)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=vk_note&pid='.$pid.'&'.MYSID.'" id="frm_general_info" name="frm_general_info" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		}
		elseif($var_be==5)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=rad_laporan&pid='.$pid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		}
		elseif($var_be==6)
		{
			$tpl->assign('ISIAN','<iframe src="?mod=lab_laporan&pid='.$pid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		}
		  
   		$this->tpl=$tpl;
  }/*}}}*/
  
  function sub_nurse_soap ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('all_soap.html');
    $tpl->defineDynamicBlock(array('row'));
	$d = new dateparse;
	$pid = $this->get_var('pid',0);   
		$sql = "SELECT * FROM (
				SELECT 	a.height,a.weight,a.bmi,a.bp,a.pr,a.rr,a.temperature, a.head_circumference,a.alergi,a.obt_alergi,a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam,
						to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id,
						a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id,
						(SELECT d.name_real FROM person d WHERE d.pid = a.create_id) AS entry_by, b.is_inpatient, b.a_counter, b.v_counter
                FROM 	ops_diagnosa a,regpatient b
				WHERE 	a.regpid=b.regpid AND b.pid='{$pid}' AND a.is_perawat='t' )ax
				ORDER BY ax.tanggal";
		
	 //$base->db->debug = true;
     $data = $base->dbQuery($sql);
	 //$base->db->debug = false;
	 if($data->EOF) 
	 {
	 	$tpl->assign('row', '');
	 }
	 else
	 {
		 while(!$data->EOF) 
		 {
				$data_tgl = explode('-', $data->fields['tanggal']);
				
				$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
				if($visit!=$visit_old) {
					$visit_for++;
				}
				$visit_old = $visit;		
				if ($addnote != '') $addnote .= "<br>\r\n";
				
				echo $data['diagnosa'];
				$tpl->assignDynamic('row', array(
					'VBGCOLOR' => $bgcolor,
					'DATE'     => $d->dbtstamp2stringlong($data->fields['diag_date']),
					'TIME'     => ($data->fields['is_inpatient']=='t' ? 'A':'V').$data->fields['a_counter'].$data->fields['v_counter'],
					'NOTE'     => $data->fields['diagnosa'],
					'RESEP'    => $resep,
					'NAME_DOK' => '',
					'OBAT'     => $data->fields['obat'],
					'CHECKED'  => ($data->fields['is_cat']=='t') ? $warn_img:'',
					'IMG'      => '',
					'ENTRY'    => '',
					'VENTRY'   => $base->getLang('Entry To System:') . '<br>' . $data->fields['entry_by'],
				));
	
				$tpl->parseConcatDynamic('row');
				$data->moveNext();
		 } 
		
	} 
	$tpl->assign(array(
		'TANGGAL'  => $base->getLang('Tanggal'),
		'CATATAN'  => $base->getLang('Catatan'),
	  ));
	$this->tpl = $tpl;
	}/*}}}*/
  
   function sub_vk_note ($base)/*{{{*/
  	{
    	//$base->db->debug = true;
		$tpl = $base->_get_tpl('vk_medical_history.html');
		$tpl->defineDynamicBlock(array('row'));
		$tpl->defineDynamicBlock(array('rowa'));
		$d = new dateparse;
		$pid = $this->get_var('pid',0);   
		$sql = "SELECT a.regpid,date(a.reg_date) as reg_date FROM regpatient a,ob_order b where a.regpid = b.regpid and a.pid = $pid ";
		
		 $data = $base->dbQuery($sql);
		 if(!$data->EOF) 
		 {
			 while(!$data->EOF) 
			 {
					$sqla = "SELECT notes, notes_date, doc_id FROM dok_anasthesy WHERE regpid=".$data->fields['regpid']." AND is_anasthesy='t'";
					$rs = $base->dbQuery($sqla);
					
					if($rs->EOF) 
					{
						$tpl->assign('rowa', '');
					}
					else
					{
						while(!$rs->EOF) 
						{
							$tpl->assignDynamic('rowa', array(
									'VDOCTORA'     => $this->_get_doctor_name($base, @intval($rs->fields['doc_id'])),
									'VNOTEA'       => ucwords($rs->fields['notes']),
							));
							
							$tpl->parseConcatDynamic('rowa');
							$rs->moveNext();
						 }
					
					}
							 
					$sqlo = "SELECT notes, notes_date, doc_id FROM dok_obgyn WHERE regpid=".$data->fields['regpid'];
					$rsos = $base->dbQuery($sqlo);
					if($rsos->EOF) 
					{
						$tpl->assign('row', '');
					}
					else
					{
						$a = 1;
						while(!$rsos->EOF) 
						{
							$tpl->assignDynamic('row', array(
									'VNO'		  => $a++,
									'VDOCTOR'     => $this->_get_doctor_name($base, @intval($rsos->fields['doc_id'])),
									'VNOTE'       => ucwords($rsos->fields['notes']),
									'VREG'		  => $data->fields['reg_date'],
							));
							//break;
							$tpl->parseConcatDynamic('row');
							$rsos->moveNext();
						 }
					
					}
				 
				 	$data->moveNext();
			 } 
			
		} 
		else
		{
				$tpl->assign('row', '');
				$tpl->assign('rowa', '');
		}
		 $tpl->assign(array(
		 	
			'TANGGAL'  => $base->getLang('Tanggal'),
			'CATATAN'  => $base->getLang('Catatan'),
		  ));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_ok_note ($base)/*{{{*/
  	{
    	//$base->db->debug = true;
		$tpl = $base->_get_tpl('ok_note.html');
		$tpl->defineDynamicBlock(array('row'));
		$d = new dateparse;
		$pid = $this->get_var('pid',0);   
		$sql = "SELECT a.regpid,date(a.reg_date) as reg_date FROM regpatient a,or_order b where a.regpid = b.regpid and a.pid = $pid ";
		
		$data = $base->dbQuery($sql);
		$regpid = $data->fields['regpid'];
		if(!$data->EOF) 
		{
			while(!$data->EOF) 
			{
				$tpl->assignDynamic('row', array(
						'VVISIT'       => $data->fields['reg_date'],
				));
				//break;
				$data->moveNext();
			} 
			$tpl->parseConcatDynamic('row');
			 
			$tpl->assign('VOKNOTE','<iframe src="?mod=ok_sub_note&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
		} 
		else
		{
			$tpl->assign('row', '');
			$tpl->assign('VOKNOTE','');
		}
		$tpl->assign(array(
		 	
			'TANGGAL'  => $base->getLang('Tanggal'),
			'CATATAN'  => $base->getLang('Catatan'),
			'Visit'	   => $base->getLang('Kunjungan'),
			//'VOKNOTE'  => '<iframe src="?mod=ok_sub_note&regpid='.$regpid .'&pid='.$pid.'&'.MYSID.'" id="frm_cat_ok" name="frm_cat_ok" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>',
		  ));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_ok_sub_note ($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl('laporan_operasi_resume.html');
		$d = new dateparse;
		$pid = $this->get_var('pid',0);   
		$regpid = $this->get_var('regpid');  
		
	 	$sql = "SELECT
						dkid, e_flag, rb_bladder_catheterised, c_skin_inc_pfannensteil
						, c_skin_inc_midline, c_uterus, uterus
						, c_fallopian_tubes, fallopian_tubes, c_ovaries
						, ovaries, c_fetus_cephalic, c_fetus_breech
						, c_fetus_transverse, c_delivered_by_fundal_pressure
						, c_delivered_by_fundal_forceps, c_delivered_by_fundal_breech_extraction
						, c_delivered_by_fundal_vacuum, baby_body_weight, baby_body_length
						, baby_body_lkpl, baby_body_ldada, apgar_score_1, apgar_score_5
						, apgar_score_10, liquor_clear, liquor_meconium, liquor_moderate
						, liquor_thick, placenta_upper_segment_ant, placenta_upper_segment_post
						, placenta_praevia_ant, placenta_praevia_post, placenta_type
						, bladder, bowels, c_complication, complication_nil
						, estimated_blood_loss_mls, c_bilateral_tubal_ligation
						, doc_procedure, procedure_signature, r_uterus, c_uterus_monovryl
						, c_uterus_vicryl, c_uterus_chromil, uterus_size, c_peritoneu_not_closed
						, c_peritoneu_closed, peritoneu, c_rectus_sheath_monocryl
						, c_rectus_sheath_vicryl, c_rectus_sheath_cromit, rectus_sheath_size
						, c_subcutaneous_fat_monocryl, c_subcutaneous_fat_vicryl
						, c_subcutaneous_fat_catgut, subcutaneous, c_skin_monocryl
						, c_skin_vicryl, skin_size, c_skin_stapler, doc_closure
						, closure_signature, postoperative_management_description
						, doc_postoperative, postoperative_signature, dkid, baby_gender 
				FROM dok_keperawatan a
				WHERE a.regpid=$regpid";
		$rs = $base->dbQuery($sql);
		 		
	
		if($rs->fields['rb_bladder_catheterised']=='y') {
			$vrb_bladder_catheterised_y = 'checked';
			$vrb_bladder_catheterised_n = '';
		} else {
			$vrb_bladder_catheterised_y = '';
			$vrb_bladder_catheterised_n = 'checked';
		}
		
		if($rs->fields['r_uterus']=='1') {
			$vr_uterus_1 = 'checked';
			$vr_uterus_2 = '';
		} else {
			$vr_uterus_1 = '';
			$vr_uterus_2 = 'checked';
		}
		
		 $sqd = "SELECT nama,pid FROM list_dokter order by nama";
		 $rd1 = $base->dbQuery($sqd);
		 $rd2 = $base->dbQuery($sqd);
		 $rd3 = $base->dbQuery($sqd);
		 
		 $rs->fields['doc_procedure'] = ($rs->fields['doc_procedure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_procedure'];
		 $rs->fields['doc_closure'] = ($rs->fields['doc_closure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_closure'];
		 $rs->fields['doc_postoperative'] = ($rs->fields['doc_postoperative']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_postoperative'];
		 
		 $dr_procedure = $rd1->getMenu2('doc_procedure', $rs->fields['doc_procedure'], true, false, 0, 'class="textbox" disabled');
		 $dr_closure = $rd2->getMenu2('doc_closure', $rs->fields['doc_closure'], true, false, 0, 'class="textbox" disabled');
		 $dr_postoperative_management = $rd3->getMenu2('doc_postoperative', $rs->fields['doc_postoperative'], true, false, 0, 'class="textbox" disabled');
		 
		 // baby gender
		 if($rs->fields['baby_gender']=='m') {
		 	$vbaby_gender_m = 'checked';
			$vbaby_gender_f = '';
		 } else {
		 	$vbaby_gender_m = '';
			$vbaby_gender_f = 'checked';
		 }
		
		$tpl->assign(array(
			'vrb_bladder_catheterised_y'	=>	$vrb_bladder_catheterised_y,
			'vrb_bladder_catheterised_n'	=>	$vrb_bladder_catheterised_n,
			'vbladder'						=>	$rs->fields['bladder'],
			'vc_skin_inc_pfannensteil'		=>	($rs->fields['c_skin_inc_pfannensteil']==1)?'checked':'',
			'vc_skin_inc_midline'			=>	($rs->fields['c_skin_inc_midline']==1)?'checked':'',
			'vbowels'						=>	$rs->fields['bowels'],
			'vc_uterus'						=>	($rs->fields['c_uterus']==1)?'checked':'',
			'vuterus'						=>	$rs->fields['uterus'],
			'vc_complication'				=>	($rs->fields['c_complication']==1)?'checked':'',
			'complication_nil'				=>	$rs->fields['complication_nil'],
			'vc_fallopian_tubes'			=>	($rs->fields['c_fallopian_tubes']==1)?'checked':'',
			'vfallopian_tubes'				=>	$rs->fields['fallopian_tubes'],
			'estimated_blood_loss_mls'		=>	$rs->fields['estimated_blood_loss_mls'],
			'vc_ovaries'					=>	($rs->fields['c_ovaries']==1)?'checked':'',
			'vovaries'						=>	$rs->fields['ovaries'],
			'vc_bilateral_tubal_ligation'	=>	($rs->fields['c_bilateral_tubal_ligation']==1)?'checked':'',
			'vc_fetus_cephalic'				=>	($rs->fields['c_fetus_cephalic']==1)?'checked':'',
			'vc_fetus_breech'				=>	($rs->fields['c_fetus_breech']==1)?'checked':'',
			'vc_fetus_transverse'			=>	($rs->fields['c_fetus_transverse']==1)?'checked':'',
			'vc_delivered_by_fundal_pressure'	=>	($rs->fields['c_delivered_by_fundal_pressure']==1)?'checked':'',
			'vc_delivered_by_fundal_forceps'	=>	($rs->fields['c_delivered_by_fundal_forceps']==1)?'checked':'',
			'vc_delivered_by_fundal_breech_extraction'	=>	($rs->fields['c_delivered_by_fundal_breech_extraction']==1)?'checked':'',
			'vc_delivered_by_fundal_vacuum'		=>	($rs->fields['c_delivered_by_fundal_vacuum']==1)?'checked':'',
			'vbaby_body_weight'				=>	$rs->fields['baby_body_weight'],
			'vbaby_body_length'				=>	$rs->fields['baby_body_length'],
			'vbaby_body_lkpl'				=>	$rs->fields['baby_body_lkpl'],
			'vbaby_body_ldada'				=>	$rs->fields['baby_body_ldada'],
			'apgar_score_1'					=>	$rs->fields['apgar_score_1'],
			'apgar_score_5'					=>	$rs->fields['apgar_score_5'],
			'apgar_score_10'				=>	$rs->fields['apgar_score_10'],
			'vc_liquor_clear'				=>	($rs->fields['liquor_clear']==1)?'checked':'',
			'vc_liquor_meconium'			=>	($rs->fields['liquor_meconium']==1)?'checked':'',
			'vc_liquor_moderate'			=>	($rs->fields['liquor_moderate']==1)?'checked':'',
			'vc_liquor_thick'				=>	($rs->fields['liquor_thick']==1)?'checked':'',
			'vc_placenta_upper_segment_ant'		=>	($rs->fields['placenta_upper_segment_ant']==1)?'checked':'',
			'vc_placenta_upper_segment_post'	=>	($rs->fields['placenta_upper_segment_post']==1)?'checked':'',
			'vc_placenta_praevia_ant'			=>	($rs->fields['placenta_praevia_ant']==1)?'checked':'',
			'vc_placenta_praevia_post'			=>	($rs->fields['placenta_praevia_post']==1)?'checked':'',
			'placenta_type'						=>	$rs->fields['placenta_type'],
			'procedure_signature'				=>	$rs->fields['procedure_signature'],
			'vr_uterus_1'						=>	$vr_uterus_1,
			'vr_uterus_2'						=>	$vr_uterus_2,
			'vc_uterus_monovryl'				=>	($rs->fields['c_uterus_monovryl']==1)?'checked':'',
			'vc_uterus_vicryl'					=>	($rs->fields['c_uterus_vicryl']==1)?'checked':'',
			'vc_uterus_chromil'					=>	($rs->fields['c_uterus_chromil']==1)?'checked':'',
			'vuterus_size'						=>	$rs->fields['uterus_size'],
			'vc_peritoneu_not_closed'			=>	($rs->fields['c_peritoneu_not_closed']==1)?'checked':'',
			'vc_peritoneu_closed'				=>	($rs->fields['c_peritoneu_closed']==1)?'checked':'',
			'vperitoneu'						=>	$rs->fields['peritoneu'],
			'vc_rectus_sheath_monocryl'			=>	($rs->fields['c_rectus_sheath_monocryl']==1)?'checked':'',
			'vc_rectus_sheath_vicryl'			=>	($rs->fields['c_rectus_sheath_vicryl']==1)?'checked':'',
			'vc_rectus_sheath_cromit'			=>	($rs->fields['c_rectus_sheath_cromit']==1)?'checked':'',
			'vrectus_sheath_size'				=>	$rs->fields['rectus_sheath_size'],
			'vc_subcutaneous_fat_monocryl'		=>	($rs->fields['c_subcutaneous_fat_monocryl']==1)?'checked':'',
			'vc_subcutaneous_fat_vicryl'		=>	($rs->fields['c_subcutaneous_fat_vicryl']==1)?'checked':'',
			'vc_subcutaneous_fat_catgut'		=>	($rs->fields['c_subcutaneous_fat_catgut']==1)?'checked':'',
			'vsubcutaneous_size'				=>	$rs->fields['subcutaneous'],
			'vc_skin_monocryl'					=>	($rs->fields['c_skin_monocryl']==1)?'checked':'',
			'vc_skin_vicryl'					=>	($rs->fields['c_skin_vicryl']==1)?'checked':'',
			'vskin_size'						=>	$rs->fields['skin_size'],
			'vc_skin_stapler'					=>	($rs->fields['c_skin_stapler']==1)?'checked':'',
			'closure_signature'					=>	$rs->fields['closure_signature'],
			'vpostoperative_management_description'	=>	$rs->fields['postoperative_management_description'],
			'postoperative_management_signature'	=>	$rs->fields['postoperative_signature'],
			'vregpid'								=>	$regpid,
			'vpid'									=>	$pid,
			'Dr_procedure'						=>	$dr_procedure,
			'Dr_closure'						=>	$dr_closure,
			'Dr_Postoperative_management'		=>	$dr_postoperative_management,
			'v_cmd_to'							=>	$this->get_var('cmd'),
			#'v_button' 							=>  ($this->get_var('viewonly')=='yes') ? '' : '<input type="submit" class="buttons" value=" Submit " name="Submit"/>',
			'vbaby_gender_m'					=>	$vbaby_gender_m,
			'vbaby_gender_f'					=>	$vbaby_gender_f,
			
			'SID' => MYSID,
			'VREGPID' =>  $regpid,
			'VPID'  =>  $pid,
			'Simpan'=>$base->getLang('Simpan'),
		));
		
		$tpl->assign('VOKNOTE','<iframe src="?mod=medical_resume_anasthesis&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" id="frm_catatan_perawatan" name="frm_catatan_perawatan" width="100%" height="750"  style="border:thin" scrolling="auto"></iframe>');
			
		
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_ok_note_anasthesis ($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl('laporan_operasi_resume_anasthesys.html');
		$tpl->defineDynamicBlock(array('row'));
		$d = new dateparse;
		$pid = $this->get_var('pid',0);   
		$regpid = $this->get_var('regpid');  
			
		$sql = "SELECT notes, notes_date, doc_id FROM dok_anasthesy WHERE regpid=$regpid AND is_anasthesy='t'";
		//$base-> db -> debug = true;
		$rs = $base->dbQuery($sql);
		//$base-> db -> debug = false;
		
	/*	if($rs->EOF) {
			$tpl->assign('row', '');
		} else {
	*/		while(!$rs->EOF) 
			{				
				
				$tpl->assignDynamic('row', array(
					'VDATENOW'	=>	$rs->fields['notes_date'],
					'VCATATAN'	=>	nl2br($rs->fields['notes']),
					'VNURSE'	=>	$this->_get_doctor_name($base, @intval($rs->fields['doc_id'])),
				));
						$rs->moveNext();
			}
			$tpl->parseConcatDynamic('row');
		//}
		$this->tpl = $tpl;
	}/*}}}*/
    
    //erik add 9 juni 2010
    function sub_cek_regdate($base)/*{{{*/
	{ //die ('berhenti');
        $regpid = $this->get_var('regpid');
        $tgl1   = $this->get_var('tgl1');
		$tgl3 = date('d-m-Y');
        $sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
        $tglreg = $base->dbGetOne($sqltgl);
        
        $sql    = "select age(date('$tgl1'), date('$tglreg')) as divtgl";
        $rs     = $base->dbQuery($sql);
		
		$sqll    = "select age(date('$tgl1'), date('$tgl3')) as divtgll";
        $rss     = $base->dbQuery($sqll);
        if(eregi('-', $rs->fields['divtgl'])){ 
            $result = "minus";
        }else if(!eregi('-', $rss->fields['divtgll']) && $rss->fields['divtgll']!= '00:00:00')
        {
            $result = "plus";
        }
        die($result);     
    }/*}}}*/
	
	function sub_cek_regdate2($base)/*{{{*/
    {
        $regpid = $this->get_var('regpid');
        $tgl1   = $this->get_var('tgl1');
		$tgl3 = date('d-m-Y');
        $sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
        $tglreg = $base->dbGetOne($sqltgl);
        
        $sql    = "select age(date('$tgl3'), date('$tgl1')) as divtgl";
        $rs     = $base->dbQuery($sql);
        if(eregi('-', $rs->fields['divtgl'])){ 
            $result = "minus";
        }
        else
        {
            $result = "plus";
        }
        die($result);     
    }/*}}}*/
		
		
		function sub_slip_dokter($base)/*{{{*/
		{
			
            //$base->db->debug=true;
            $d = new dateparse;
			$tpl = $base->_get_tpl('patient.slip_dokter.html');
			
			$pid = $this->get_var('pid');
			$print = $this->get_var('print');
			$regpid = $this->get_var('regpid');
			if ($regpid == '')
			{
				$regpid = $this->tmp_regpid;
			}
			$regpid = @intval($regpid);
	
			$sql = "SELECT 
			(CASE WHEN a.sex='m' THEN 'Pria' ELSE 'Wanita' END) as kelamin,
            to_char(a.date_birth,'dd-mm-YYYY')as date_birth,a.name_real,a.title,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
			(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
            (CASE WHEN b.ifirm_id IS NULL THEN 'Pasien Umum' ELSE 'Pasien Penjamin' END) as tipe_pasien,
			(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
			(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
			(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
			(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
			c.name_formal,c.dept_location,b.current_dept_nr,
			(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
			(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
			,vip_position, b.no_urut 
								FROM person a,regpatient b, department c
								WHERE 
			b.regpid='{$regpid}' AND
			b.parent_regpid IS NULL AND
			a.pid=b.pid AND
			b.current_dept_nr = c.did
			";
            
//            $base->db-> debug = true;
			$rs = $base->dbquery($sql);
//	echo $rs->fields['no_urut'];
			if ($rs->EOF)
			{
				$this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
				return;
			}
	
			//2005_03_10: untuk buiat tanda
			$sql = "SELECT COUNT(regpid) FROM regpatient WHERE pid=". $rs->fields['pid'];
			$cekn = intval($base->dbGetOne($sql));
			if ($cekn < 2) //baru
			{
				$tanda = "&nbsp;(B)";
			}
			else
			{
				$tanda = "&nbsp;(L)";
			}
			
	
			$jam = explode(' ',$rs->fields['reg_date']);
			$jams = explode(':',$jam[1]);
			
			if($print) {
				$script = "window.print();";
				$script .= "window.close();";
				$viewOnly = "display:none;";
			}
			
			$nomer_urut = intval($rs->fields['no_urut']);//$rs->fields['nopanggil']);
            //echo "<br>nomorurutnya=".$nomer_urut;
            //add icep 090712, logo, nama RS, alamat, no tlp, dll ngambil ke configs
            $vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
            $vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		    $vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
            $vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		    $vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		    $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		    $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		    $vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
            
			if ($nomer_urut == 0) $nomer_urut = 1;
            
            $id_poli = $rs->fields['current_dept_nr'];
            if($id_poli==5)
            {
                $ruangx = ucwords(strtolower($base->dbGetOne("SELECT a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid")));
                $ruang = "<tr><td>Ruang</td><td>: $ruangx</td></tr>";
            }else{
                $ruang = '';
            }
            
            if($rs->fields['current_dept_nr']=='23'){
                $nomer_urut = $rs->fields['no_urut'];
            }
                                                
			$tpl->assign(array(
            'VRUANG' => $ruang,
				    'PID'				=> $pid,
				    'REGPID'		=> $regpid,
					'TANDA' => $tanda,
                    'VIP_POSITION'	=> $rs->fields['vip_position'],
                    'TGLLAHIR'	=> $rs->fields['date_birth'],
                    'KELAMIN'	=> $rs->fields['kelamin'],
                    'TIPEPAS'	=> $rs->fields['tipe_pasien'],
                    'NOW'       => DATE('d-M-Y H:i:s'),
					'VNO_REG' => $this->get_admit_id($rs->fields['regpid']),
					'VTERTANGGAL'  => $d->dbtstamp2string($rs->fields['reg_date']) . '&nbsp;' . $jams[0] . ':' . $jams[1],
					'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
					//'VNM_PASIEN'    => ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'],
                    'VNM_PASIEN'    => ($rs->fields['title']!='')? ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga']." , ".$rs->fields['title'] : ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'],//edit icep
					'VRUANGAN_INAP'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
					'VRUANGAN_JLN'    => $rs->fields['dept_location'],
            		'VNO_perusahaan'    => $rs->fields['no_perusahaan'],
            		'VDOKTER_TITLE'    => $rs->fields['dokter_title'].". ",
            		'VDOKTER_TITLE2'    => ".".$rs->fields['dokter_title2'],
            		'VPANGGIL'    => $rs->fields['status'],
            		'VDOKTER'    => $rs->fields['dokter']." ".$rs->fields['marga_dokter'],
            		'VNM_PEMINJAM'	=> $rs->fields['name_formal'],
            		'VNO_URUT'	=> $nomer_urut,//$rs->fields['no_urut'], di tabel regpatient ada keterangan status->no urut
                    //'VNO_URUT'	=> $nomer_urut,
            		'NAMA'=>$base->getLang('Nama'),
            		'TUJUAN'=>$base->getLang('Tujuan'),
            		'TGL'=>$base->getLang('Tgl'),
            		'DKTR'=>$base->getLang('Dokter'),
            		'RUANGAN'=>$base->getLang('Tindakan'),
            		'PRSHN'=>$base->getLang('Perusahaan'),
            		'NO.URUT'=>$base->getLang('No Urut'),
            		'NO.REG'=>$base->getLang('No.Reg'),
            		'NO.RM'=>$base->getLang('No. RM'),
            		'SID'			=>	MYSID,
            		'SCRIPT'		=> $script,
            		'VIEW_ONLY'	=> $viewOnly,
                    'SHOW_NOURT'    => ($rs->fields['no_urut']=='')? 'none' : '', // icep -> untuk menghide no urut kalo bukan poli/ no_urut kosong 
                    'VLOGO' => $vlogo,
                    'VCOMPANY' => $vcompanyname,
                    'VADDRESS' =>$vcompanyaddress,
                    'VPHONEFAX' => $base->getLang('Phone/Fax : ') . $vcompanyphone .' / '. $vcompanyfax,
                    'VCITYPROV'=> $vcompanycity . ' - ' . $vcompanyprovinsi,
            					 ));
	
			$htm = '<html><body>' . $tpl->parsedPage() . '</body></html>';
			$this->tpl = $tpl;
	}/*}}}*/
    
	
	//untuk akomodir perubahan akses otc : erik
    //modifikasi icep 26-3-12
	function sub_edit_data_otc($base)/*{{{*/
  	{
		$regpid = $this->get_var('regpid');
		if ($regpid == ''){
      		$this->tpl = $base->getMessagePage($base->getLang('Harap pilih pasien dahulu.'));
      		return;
    	}

    	$sql = "SELECT 
					a.nama_bebas, a.alamat_bebas, a.lahir_bebas, 
					a.sex_bebas, a.mobile_nr_bebas,a.ph_code_bebas, a.ph_nr_bebas,
					-- begin add sql dikdik
					EXTRACT(MONTH FROM a.lahir_bebas) AS bulan,
					EXTRACT(DAY FROM a.lahir_bebas) AS tanggal,
					EXTRACT(YEAR FROM a.lahir_bebas) AS tahun
					-- end add sql dikdik
					
		        FROM regpatient a WHERE a.regpid=".$regpid
				;
        
    	$rs = $base->dbquery($sql);
	
		if ($rs->EOF){
      		$this->tpl = $base->getMessagePage($base->getLang("Data tidak ditemukan"));
      		return;
    	}
		$dp = new dateparse;
		$sex = $rs->fields['sex_bebas'];
		$sex_cek = array('CHK_M' => 'm','CHK_F' => 'f');
		foreach($sex_cek as $var => $vir){
			$checked = '';
			if($sex==$vir){
				$checked = 'checked';
			}
			$cek_array[$var] = $checked;
		}
    	$tpl = $base->_get_tpl("edit_data_otc.html");
		$tpl->assign(array(
		'CHK_M' => $cek_array['CHK_M'],
		'CHK_F' => $cek_array['CHK_F'],
		
		'VNAME_BEBAS' => $rs->fields['nama_bebas'],
		'VLAHIR_BEBAS' => $dp->iddate2isodate($rs->fields['lahir_bebas']),
		//add dikdik
		'VLAHIR_TGL' => $rs->fields['tanggal'],
		'VLAHIR_BLN' => $rs->fields['bulan'],
		'VLAHIR_THN' => $rs->fields['tahun'],
		
		'VALAMAT_BEBAS' => $rs->fields['alamat_bebas'],	
		'VREGPID' => $regpid,		
        //add by icep
        'VMOBILE_NR'    => 	$rs->fields['mobile_nr_bebas'],	
        'VPH_CODE'      => 	$rs->fields['ph_code_bebas'],	
        'VPH_NR'        => 	$rs->fields['ph_nr_bebas'],	
		));

		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}
		
		$tpl->assign(array(
		'NAMA_PASIEN' 	=> $base->getLang('Nama Pasien'),
		'TTL_PASIEN' 	=> $base->getLang('Tanggal Lahir'),
		'SEX_PASIEN' 	=> $base->getLang('Jenis Kelamin'),
		'ALAMAT_PASIEN' => $base->getLang('Alamat'),
		'Pria' 			=> $base->getLang('Laki-laki'),
		'Wanita' 		=> $base->getLang('Perempuan'),
		'SUBMIT' 		=> $base->getLang('SUBMIT'),
		'CANCEL' 		=> $base->getLang('CANCEL'),
        //add icep 26-3-12
        'MOBILE_NR'     => $base->getLang('Nomor HP'),
        'PH_NR'         => $base->getLang('Nomor Telepon'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	  
	function sub_edit_data_otc_act($base)/*{{{*/
	{
	
//add dikdik 2012 may 02	
		$regpid = $this->get_var('regpid');
		$tgl_bebas		  	= $this->get_var('tgl');
		$bln_bebas	  		= $this->get_var('bln');
		$thn_bebas	  		= $this->get_var('thn');
		$lahir_bebas		= $thn_bebas."-".$bln_bebas."-".$tgl_bebas;
//end dikdik 2012 may 02	

		$record['nama_bebas']  	= $this->get_var('nama_bebas');
		$record['alamat_bebas'] = $this->get_var('alamat_bebas');
		$record['lahir_bebas']  = $lahir_bebas;
		$record['sex_bebas']  	= $this->get_var('sex_bebas');
        //add icep 26-3-12
        $record['mobile_nr_bebas']  = $this->get_var('mobile_nr_bebas');
        $record['ph_code_bebas']  	= $this->get_var('ph_code_bebas');
        $record['ph_nr_bebas']  	= $this->get_var('ph_nr_bebas');
		$sql = "SELECT * FROM regpatient WHERE regpid = $regpid";
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $record);
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
		$base->kcfg['soft_error'] = false;
		//if error ...
		if ($rs == FALSE){
			 $this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		}
		else
		{
			$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid={$regpid}";
		      	$current_dept_nr = $base->dbGetOne($sql);
			if ($current_dept_nr == 15)
			{
				$sql = "SELECT locid FROM laboratory_order_chem WHERE regpid={$regpid}";
			      	$locid = $base->dbGetOne($sql);
				$wsf = $this->_write_sysmax_file($base, $locid, 'RP');	
			}
			//mod=patient_ops_select_diagnosa&page=admit&va=OP1&pid=0&regpid=1118&TMV3=16a7e49f1a6a0590c825a3291accdff3
			//?mod=patient_select&pid=0&regpid=1097&cmd=view_detail&TMV3=16a7e49f1a6a0590c825a3291accdff3
			/*die("<script language='javascript'>window.opener.location.reload();window.close();</script>");*/
			die("<script language='javascript'>window.opener.location.replace('?mod=patient_ops_select_diagnosa&page=admit&pid=0&regpid=$regpid&".MYSID."');window.close();</script>");
		}
	}/*}}}*/
	
	function sub_editStatusKeadaanKeluar($base)
	{
			$bSave = $this->get_var('bSave');
			$pid = $this->get_var('pid');
			$regpid = $this->get_var('regpid');
			if($bSave) { # Simpan data ke database
					$rec['keadaan_keluar'] = $this->get_var('keadaan_keluar');					
					$sql = "SELECT keadaan_keluar FROM regpatient WHERE regpid = $regpid";
					$rs = $base->dbQuery($sql);
					$sqlu = $base->db->getUpdateSql($rs, $rec);
					$ok = $base->dbQuery($sqlu);
					die('<script language="javascript">
									alert(\'Data sudah tersimpan.\');
									window.close();
								</script>');
			}			
			
			$tpl = $base->_get_tpl("editStatusKeadaanKeluar.html");
			$sql = "SELECT keadaan_keluar FROm regpatient WHERE regpid = $regpid";
			$keadaan_keluar = $base->dbGetOne($sql);
			
			$tpl->assign(array(
					'TITLE'			=> $base->getLang('Edit Status Keadaan Keluar'),
					'Sembuh'		=> $base->getLang('Sembuh'),
					'Belum Sembuh'			=> $base->getLang('Belum Sembuh'),
					'Membaik'						=> $base->getLang('Membaik'),
					'Memburuk'					=> $base->getLang('Memburuk'),
					'Mati &gt; 48 jam'	=> $base->getLang('Mati &gt; 48 jam'),
					'Mati &lt; 48 jam'	=> $base->getLang('Mati &lt; 48 jam'),
					'Simpan'						=> $base->getLang('Simpan'),
					'Batal'							=> $base->getLang('Batal'),
					
					'ch1'				=> ($keadaan_keluar=='1') ? 'checked' : '',
					'ch2'				=> ($keadaan_keluar=='2') ? 'checked' : '',
					'ch3'				=> ($keadaan_keluar=='3') ? 'checked' : '',
					'ch4'				=> ($keadaan_keluar=='4') ? 'checked' : '',
					'ch5'				=> ($keadaan_keluar=='5') ? 'checked' : '',					
					'VPID'			=> $pid,
					'VREGPID'		=> $regpid,
					'SID'				=> MYSID,
			));
			
			$this->tpl = $tpl;
	}

	function sub_catatan_soap($base)
	{
			$tpl = $base->_get_tpl("catatan_soap.html");
			$tpl->defineDynamicBlock(array('top', 'igd', 'row'));
			$pid = $this->get_var('pid');
			$regpid = $this->get_var('regpid');			
			
			$sqh = "select a.no_reg, b.pid, b.name_real, AGE(cast(cast(b.date_birth as text) as timestamp)) as umur, a.reg_date 
							from regpatient a, person b
							where a.pid=b.pid and a.regpid=$regpid";
			$rh = $base->dbQuery($sqh);
			
			$sqlIGD = "select b.diagnosa, c.name_real
								from regpatient a, ops_diagnosa b, person c
								where a.pid=$pid and a.regpid<$regpid and date(a.reg_date)=date('".$rh->fields['reg_date']."')
											and a.current_dept_nr=18 and a.regpid=b.regpid and b.is_perawat='f' and b.doctor_id=c.pid
								order by diag_date";
			$rsIGD = $base->dbQuery($sqlIGD);
			
			if(!$rsIGD->EOF) while(!$rsIGD->EOF) {
					$tpl->assignDynamic('igd', array(
							'VSOAPIGD' => $rsIGD->fields['diagnosa'] .'<b>by '.$rsIGD->fields['name_real'].'</b>',
					));
					
					$tpl->parseConcatDynamic('igd');
					$rsIGD->moveNext();
			}
			
			$sql = "select a.kdid, a.diagnosa, to_char(a.tgl_kunjungan, 'DD-MM-YYYY') as tgl_kunjungan, 
										to_char(b.reg_date, 'DD-MM-YYYY') as reg_date, 
										to_char(b.discharge_date, 'DD-MM-YYYY') as discharge_date,
										c.name_real
							from kunjungan_dokter a, regpatient b, person c
							where a.regpid=$regpid and a.status is null and a.regpid=b.regpid and a.pid=c.pid
							order by a.tgl_kunjungan";
			$sql = "select b.kdid, b.diagnosa, to_char(b.tgl_kunjungan, 'DD-MM-YYYY') as tgl_kunjungan,
					to_char(a.reg_date, 'DD-MM-YYYY') as reg_date,
					to_char(a.discharge_date, 'DD-MM-YYYY') as discharge_date,
					c.name_real
				from regpatient a
				     left join kunjungan_dokter b on (a.regpid=b.regpid and b.status is null)
				     left join person c on b.pid=c.pid
				where a.regpid=$regpid";
			$rs = $base->dbQuery($sql);
			$soap = array();
			
			$regDate = $rs->fields['reg_date'];
			$arrRegDate = explode('-', $regDate);
			$startDate = mktime(0,0,0, $arrRegDate[1], $arrRegDate[0], $arrRegDate[2]);
			$discDate = $rs->fields['discharge_date'] ? $rs->fields['discharge_date'] : date('d-m-Y');
			$arrDiscDate = explode('-', $discDate);
			$FinishDate = mktime(0,0,0, $arrDiscDate[1], $arrDiscDate[0], $arrDiscDate[2]);
			
			if(!$rs->EOF) while(!$rs->EOF) {
				$soap[$rs->fields['tgl_kunjungan']][$rs->fields['kdid']] = $rs->fields['diagnosa'].'<b>by '.$rs->fields['name_real'].'</b>';
				$rs->moveNext();
			}					
			
			$nextDay = 0;
			$addDay = 0;
			while($nextDay < $FinishDate) {
				$nextDay = mktime(0,0,0,$arrRegDate[1],$arrRegDate[0]+$addDay,$arrRegDate[2]);
				$addDay++;
				
				$tpl->assignDynamic('top', array(
					'HARI KE'	=> $base->getlang('Hari Ke'),
					'N'	=> $addDay
				));
				$tpl->parseConcatDynamic('top');
				
				$viewsoap = "";
				$theDay = date('d-m-Y', $nextDay);
				if($soap[$theDay] && is_array($soap[$theDay])) foreach($soap[$theDay] as $k => $diagnose) $viewsoap .= $diagnose;
				
				$tpl->assignDynamic('row', array(
					'VSOAP'	=> $viewsoap,
				));
				$tpl->parseConcatDynamic('row');
			}
						
			$tpl->assign(array(
					'Catatan Diagnosa' => $base->getLang('Catatan Diagnosa'),
					'KELUHAN' => $base->getLang('Keluhan'),
					'HARI KE' => $base->getLang('Hari Ke'),					
					'PASIEN' => $rh->fields['name_real'],
					'NORM' => $this->get_medical_record_id($rh->fields['pid']),
					'UMUR' => $rh->fields['umur'],
					'VKELUHAN' => '',
					'VSOAPIGD' => $soapIGD,
			));
			$this->tpl = $tpl;
	}
	
	function sub_save_session_soap($base)/*{{{*/
	  {
	    $data[$this->get_var('regpid')] = $this->P;
    
	    $_SESSION['soap_sess'] = $data;
	    $soap_sess = $_SESSION['soap_sess'][$this->get_var('regpid')];
		
	    if(($soap_sess['diagnosa_s'] != '') || ($soap_sess['diagnosa_o'] != '') || ($soap_sess['diagnosa_a'] != '') || ($soap_sess['diagnosa_p'] != ''))
	    {
		$diagnosa  = "S: ".$soap_sess['diagnosa_s']."\n";
		$diagnosa  .= "O: ".$soap_sess['diagnosa_o']."\n";
		$diagnosa  .= "A: ".$soap_sess['diagnosa_a']."\n";
		$diagnosa  .= "P: ".$soap_sess['diagnosa_p']."\n \n";
			
		$diagnosa  .= "Resep: ".$soap_sess['textarea_2']."\n";
			
		$msg = $this->_write_soap_file($base, $diagnosa, $this->get_var('regpid'));
	    }
	    //print_r($_SESSION['soap_sess']);
	    exit;
	  }/*}}}*/
      
    /**
    * fungsi sub_cek_tarif_regis
    * digunakan untuk mengecek setup tarif administrasi, jika tarif belum ada maka akan muncul alert bahwa Setup Tarif Administrasi Belum Ada
    * @author : icep
    * 27-06-2012
    */
    function sub_cek_tarif_regis($base)/*{{{*/
	{
	   $ditemukan 	= 0;
       $tsid = $this->get_var('tsid', '');
       $cek_tarif = $base->dbGetOne("SELECT amount FROM tarif_statis WHERE lower(tsname) LIKE lower('%".$tsid."%')");
       if($cek_tarif==''){
            $ditemukan = 1;
       }elseif($cek_tarif=='0'){
            $ditemukan = 2;
       }else{
             $ditemukan = 0;
       }
       die("$ditemukan");
	}/*}}}*/
    
    /*
    * fungsi sub_pengkajian_pasien
    * digunakan untuk menampilkan halaman inputan anamnesis dan pemeriksaan fisik di SOAP
    * @author : icep
    * 29-08-2012
    */
    function sub_pengkajian_pasien($base)/*{{{*/
	{
	   //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
       $tpl=$base->_get_tpl('pengkajian_pasien.html');
       $pid = @intval($this->get_var('pid'));
       $popup = $this->get_var('popup');
       $regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
       $regpid = @intval($this->get_var('regpid'));
       $ops_pp_sess = $_SESSION['ops_pp_sess'][$regpid];
       //print_r($_SESSION['ops_pp_sess']);
       
       if($this->get_var('save_sess')=='yes'){
            $vkeluhan_utama     = "";
            $vpenyakit_sekarang = "";
            $vpenyakit_dahulu   = "";
            $vpenyakit_keluarga = "";
            $vresume            = "";
            $valergi            = "";
            $vis_general        = "";
            $vawareness         = "";
            $vbloodpress        = "";
            $vrepiratory_rate   = "";
            $vtemperature       = "";
            $vairway            = "";
            $vbreathing         = "";
            $vcirculation       = "";
            $vdisability        = "";
            $vexamination       = "";
            $vhead              = "";
            $veyes              = "";
            $vntn               = "";
            $vlung              = "";
            $vheart             = "";
            $vhepar             = "";
            $vlien              = "";
            $vextremitas        = "";
            
            unset($_SESSION['ops_pp_sess'][$regpid]);
       }else{
            $vkeluhan_utama     = $this->get_var('keluhan_utama', $ops_pp_sess['keluhan_utama']);
            $vpenyakit_sekarang = $this->get_var('penyakit_sekarang', $ops_pp_sess['penyakit_sekarang']);
            $vpenyakit_dahulu   = $this->get_var('penyakit_dahulu', $ops_pp_sess['penyakit_dahulu']);
            $vpenyakit_keluarga = $this->get_var('penyakit_keluarga', $ops_pp_sess['penyakit_keluarga']);
            $valergi            = $this->get_var('alergi', $ops_pp_sess['alergi']);
            $vresume            = $this->get_var('resume', $ops_pp_sess['resume']);
            $vis_general        = $this->get_var('vis_general', $ops_pp_sess['vis_general']);
            $vawareness         = $this->get_var('awareness', $ops_pp_sess['awareness']);
            $vbloodpress        = $this->get_var('bloodpress', $ops_pp_sess['bloodpress']);
            $vrepiratory_rate   = $this->get_var('repiratory_rate', $ops_pp_sess['repiratory_rate']);
            $vtemperature       = $this->get_var('temperature', $ops_pp_sess['temperature']);
            $vairway            = $this->get_var('airway', $ops_pp_sess['airway']);
            $vbreathing         = $this->get_var('breathing', $ops_pp_sess['breathing']);
            $vcirculation       = $this->get_var('circulation', $ops_pp_sess['circulation']);
            $vdisability        = $this->get_var('disability', $ops_pp_sess['disability']);
            $vexamination       = $this->get_var('examination', $ops_pp_sess['examination']);
            $vhead              = $this->get_var('head', $ops_pp_sess['head']);
            $veyes              = $this->get_var('eyes', $ops_pp_sess['eyes']);
            $vntn               = $this->get_var('ntn', $ops_pp_sess['ntn']);
            $vlung              = $this->get_var('lung', $ops_pp_sess['lung']);
            $vheart             = $this->get_var('heart', $ops_pp_sess['heart']);
            $vhepar             = $this->get_var('hepar', $ops_pp_sess['hepar']);
            $vlien              = $this->get_var('lien', $ops_pp_sess['lien']);
            $vextremitas        = $this->get_var('extremitas', $ops_pp_sess['extremitas']);
       }
       
       //Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
       if($regpid==0 || !$regpid)
	   {
            die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
	   }
	   else
	   {
	        $regpid=$regpid;
	   }
       
       $sql = "SELECT * FROM ops_pengkajian_pasien WHERE regpid='".$regpid."'";
       $rs = $base->dbquery($sql);
       
       if(!$rs->EOF){
            $tpl->assign(array(
                'visgeneral'        => $rs->fields['is_general'],
                'vmode'             => 'edit',
                'vpid'              => $pid,
                'vregpid'           => $regpid,
                'voppid'            => $rs->fields['oppid'],
                'vkeluhan_utama'    => $rs->fields['keluhan_utama'],
                'vpenyakit_sekarang'=> $rs->fields['penyakit_sekarang'],
                'vpenyakit_dahulu'  => $rs->fields['penyakit_dahulu'],
                'vpenyakit_keluarga'=> $rs->fields['penyakit_keluarga'],
                'valergi'           => $rs->fields['alergi'],
                'vresume'           => $rs->fields['resume'],
                'vawareness'        => $rs->fields['awareness'],
                'vbloodpress'       => $rs->fields['blood_press'],
                'vrepiratory_rate'  => $rs->fields['repiratory_rate'],
                'vtemperature'      => $rs->fields['temperature'],
                'vairway'           => $rs->fields['airway'],
                'vbreathing'        => $rs->fields['breathing'],
                'vcirculation'      => $rs->fields['circulation'],
                'vdisability'       => $rs->fields['disability'],
                'vexamination'      => $rs->fields['examination'],
                'vhead'             => $rs->fields['head'],
                'veyes'             => $rs->fields['eyes'],
                'vntn'              => $rs->fields['ntn'],
                'vlung'             => $rs->fields['lung'],
                'vheart'            => $rs->fields['heart'],
                'vhepar'            => $rs->fields['hepar'],
                'vlien'             => $rs->fields['lien'],
                'vextremitas'       => $rs->fields['extremitas'],
                'REGPID'            => $regpid,
                'PID'               => $pid,
                'CHECK1'            => ($rs->fields['is_general']=='t')? 'checked="checked"' : '',
                'CHECK2'            => ($rs->fields['is_general']=='f')? 'checked="checked"' : '',
                'DISP1'             => ($rs->fields['is_general']=='t')? '' : 'none',
                'DISP2'             => ($rs->fields['is_general']=='f')? '' : 'none',
           ));
       }else{
            $tpl->assign(array(
                'visgeneral'        => '',
                'vmode'             => 'add',
                'vpid'              => $pid,
                'vregpid'           => $regpid,
                'voppid'            => '',
                'vkeluhan_utama'    => $vkeluhan_utama,
                'vpenyakit_sekarang'=> $vpenyakit_sekarang,
                'vpenyakit_dahulu'  => $vpenyakit_dahulu,
                'vpenyakit_keluarga'=> $vpenyakit_keluarga,
                'valergi'           => $valergi,
                'vresume'           => $vresume,
                'vawareness'        => $vawareness,
                'vbloodpress'       => $vbloodpress,
                'vrepiratory_rate'  => $vrepiratory_rate,
                'vtemperature'      => $vtemperature,
                'vairway'           => $vairway,
                'vbreathing'        => $vbreathing,
                'vcirculation'      => $vcirculation,
                'vdisability'       => $vdisability,
                'vexamination'      => $vexamination,
                'vhead'             => $vhead,
                'veyes'             => $veyes,
                'vntn'              => $vntn,
                'vlung'             => $vlung,
                'vheart'            => $vheart,
                'vhepar'            => $vhepar,
                'vlien'             => $vlien,
                'vextremitas'       => $vextremitas,
                'REGPID'            => $regpid,
                'PID'               => $pid,
                'CHECK1'            => ($vis_general=='t' || $vis_general=='')?'checked="checked"':'',
                'CHECK2'            => ($vis_general=='f')? 'checked="checked"':'',
                'DISP1'             => ($vis_general=='t' || $vis_general=='')? '':'none',
                'DISP2'             => ($vis_general=='f')? '':'none',
           ));
       }
       
       $tpl->assign(array(
            'Anamnesis'         => $base->getLang('Anamnesis'),
            'Pengkajian_Fisik'  => $base->getLang('Pengkajian Fisik'),
            'Resume'            => $base->getLang('Resume'),
            'Keluhan_utama'     => $base->getLang('Keluhan Utama'),
            'R_penyakit_sekarang'=> $base->getLang('Riwayat Penyakit Sekarang'),
            'R_penyakit_dahulu' => $base->getLang('Riwayat Penyakit Dahulu'),
            'R_penyakit_keluarga'=> $base->getLang('Riwayat Penyakit Keluarga'),
            'R_alergi'          => $base->getLang('Riwayat Alergi'),
            'General'           => $base->getLang('General'),
            'Trauma'            => $base->getLang('Trauma'),
            'Vital_Sign'        => $base->getLang('Vital Sign'),
            'Awareness'         => $base->getLang('Awareness'),
            'Blood_pressure'    => $base->getLang('Blood Pressure'),
            'Repiratory_rate'   => $base->getLang('Repiratory Rate'),
            'Temperature'       => $base->getLang('Temperature'),
            'Airway'            => $base->getLang('Airway'),
            'Breathing'         => $base->getLang('Breathing'),
            'Circulation'       => $base->getLang('Circulation'),
            'Disability'        => $base->getLang('Disability'),
            'Examination'       => $base->getLang('Examination'),
            'Primary_Survey'    => $base->getLang('Primary Survey'),
            'Secondary_Survey'  => $base->getLang('Secondary Survey'),
            'General_Survey'    => $base->getLang('General Survey'),
            'Head'              => $base->getLang('Head'),
            'Eyes'              => $base->getLang('Eyes'),
            'NTN'               => $base->getLang('Nose-Throat-Neck'),
            'Thorax'            => $base->getLang('Thorax'),
            'Lung'              => $base->getLang('Lung'),
            'Heart'             => $base->getLang('Heart'),
            'Abdomen'           => $base->getLang('Abdomen'),
            'Hepar'             => $base->getLang('Hepar'),
            'Lien'              => $base->getLang('Lien'),
            'Extremitas'        => $base->getLang('Extremitas'),
            'Status_localis'    => $base->getLang('Status Localis'),
            'save'              => $base->getLang('Simpan'),
            
       ));
       
       
       $this->tpl=$tpl;
	}/*}}}*/
    
    /*
    fungsi untuk menyimpan session isi dari pengkajian pasien sehingga data yang sudah di ketik tidak hilang sebelum di save
    */
    function sub_save_session_pengkajian_pasien($base)/*{{{*/
	  {
	    $data[$this->get_var('regpid')] = $this->P;
    
	    $_SESSION['ops_pp_sess'] = $data;
	    $pp_sess = $_SESSION['ops_pp_sess'][$this->get_var('regpid')];
		
	    if(($pp_sess['keluhan_utama'] != '') || ($pp_sess['penyakit_sekarang'] != '') || ($pp_sess['penyakit_dahulu'] != '') || ($pp_sess['penyakit_keluarga'] != '') || ($pp_sess['alergi'] != ''))
	    {
		$pengkajian   = $pp_sess['keluhan_utama']."\n";
		$pengkajian  .= $pp_sess['penyakit_sekarang']."\n";
		$pengkajian  .= $pp_sess['penyakit_dahulu']."\n";
		$pengkajian  .= $pp_sess['penyakit_keluarga']."\n";
        $pengkajian  .= $pp_sess['alergi']."\n";
        $pengkajian  .= $pp_sess['vis_general']."\n";
        $pengkajian  .= $pp_sess['awareness']."\n";
        $pengkajian  .= $pp_sess['bloodpress']."\n";
        $pengkajian  .= $pp_sess['repiratory_rate']."\n";
        $pengkajian  .= $pp_sess['temperature']."\n";
        $pengkajian  .= $pp_sess['airway']."\n";
        $pengkajian  .= $pp_sess['breathing']."\n";
        $pengkajian  .= $pp_sess['circulation']."\n";
        $pengkajian  .= $pp_sess['disability']."\n";
        $pengkajian  .= $pp_sess['examination']."\n";
        $pengkajian  .= $pp_sess['head']."\n";
        $pengkajian  .= $pp_sess['eyes']."\n";
        $pengkajian  .= $pp_sess['ntn']."\n";
        $pengkajian  .= $pp_sess['lung']."\n";
        $pengkajian  .= $pp_sess['heart']."\n";
        $pengkajian  .= $pp_sess['hepar']."\n";
        $pengkajian  .= $pp_sess['lien']."\n";
        $pengkajian  .= $pp_sess['extremitas']."\n";
        $pengkajian  .= $pp_sess['resume']."\n";
			
		$msg = $this->_write_soap_file($base, $pengkajian, $this->get_var('regpid'));
	    }
	    //print_r($_SESSION['ops_pp_sess']);
	    exit;
	  }/*}}}*/
    
    
    /*
    * fungsi sub_pengkajian_pasien_act
    * digunakan untuk proses penambahan data pengkajian pasien
    * @author : icep
    * 30-08-2012
    */
    function sub_pengkajian_pasien_act($base)/*{{{*/
	{
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $mrn = $this->P['mrn'];
        $created_id =  $_SESSION['userdata']->pid;
        $regpid=  $this->P['regpid'];
        $tgl = Date('Y-m-d H:i:s',time());	
        $mode = $this->P['mode'];
        
        $data = array();
        
        $data['regpid']              = $regpid;
        $data['create_id']           = $created_id;
        $data['create_time']         = $tgl;
        $data['keluhan_utama']       = $this->P['keluhan_utama'];
        $data['penyakit_sekarang']   = $this->P['penyakit_sekarang'];
        $data['penyakit_dahulu']     = $this->P['penyakit_dahulu'];
        $data['penyakit_keluarga']   = $this->P['penyakit_keluarga'];
        $data['alergi']              = $this->P['alergi'];
        $data['is_general']          = $this->P['is_general'];
        $data['awareness']           = $this->P['awareness'];
        $data['blood_press']         = $this->P['bloodpress'];
        $data['repiratory_rate']     = $this->P['repiratory_rate'];
        $data['temperature']         = $this->P['temperature'];
        $data['airway']              = $this->P['airway'];
        $data['breathing']           = $this->P['breathing'];
        $data['circulation']         = $this->P['circulation'];
        $data['disability']          = $this->P['disability'];
        $data['examination']         = $this->P['examination'];
        $data['head']                = $this->P['head'];
        $data['eyes']                = $this->P['eyes'];
        $data['ntn']                 = $this->P['ntn'];
        $data['lung']                = $this->P['lung'];
        $data['heart']               = $this->P['heart'];
        $data['hepar']               = $this->P['hepar'];
        $data['lien']                = $this->P['lien'];
        $data['extremitas']          = $this->P['extremitas'];
        $data['resume']              = $this->P['resume'];
        
        if($mode=='edit'){
            $sql = "SELECT * FROM ops_pengkajian_pasien WHERE oppid =". $this->P['oppid'];
            $rs = $base->db->Execute($sql);
            $newsql = $base->db->GetUpdateSQL($rs,$data);
            //echo $newsql;
            //die('edit');
            //$ok = $base->dbquery($newsql);
        }else{
            $sql = "SELECT * FROM ops_pengkajian_pasien WHERE 1=2";
            $rs = $base->db->Execute($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            //echo $newsql;
            //die('add');
            //$ok = $base->dbquery($newsql);
        }
        
       //tidk usah langsung die()
        $base->kcfg['soft_error'] = true;
        $rs = $base->dbquery($newsql);
        $base->kcfg['soft_error'] = false;
        	
        if($base->db->query == true)
        {
        	//echo $newsql;
        	$base->db->rollbackTrans();
        	die('D E B U G');
        }
        
        if($base->db->debug == true)
        {
        	$base->db->rollbackTrans();
        	die('D E B U G');
        }
        	
        //if error ...
        if ($rs == FALSE)
        {			
        	$base->db->rollbackTrans();
        	//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
            echo "<script>alert('System Errors : save process fails !');location.replace('?mod=pengkajian_pasien&regpid=".$this->Q['regpid']."&pid=".$this->Q['pid']."&".MYSID."');</script>";
        	//$this->sub_pengkajian_pasien($base);
        	return;
        }
        else
        {
        	$base->db->commitTrans();	
            echo "<script>alert('Data Saved.');location.replace('?mod=pengkajian_pasien&regpid=".$this->Q['regpid']."&pid=".$this->Q['pid']."&".MYSID."');</script>";
            return;
        }	
       
	}/*}}}*/


}
?>
