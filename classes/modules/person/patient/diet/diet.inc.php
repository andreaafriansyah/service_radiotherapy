<?php
/**
  * @author Haekal <haikal@terakorp.com>  
  * last: Mon Sept 03 12:37:19 WIB 2007  
*/
loadClass('dateparse');
class Diet extends Patient
{
  var $modname = 'Diet';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	function sub_patient_diagnosa_diet($base)/*{{{*/
	{
		// TEST 4 SEPTEMBER
		
		$viewall = $this->get_var('viewall');
		//last modifikasi icep 290413
        $is_print	= $this->get_var('is_print');
        if($is_print!='t')
            $tpl = $base->_get_tpl('form_patient_diagnosa_diet.html');
        else
            $tpl = $base->_get_tpl('form_patient_diagnosa_diet_prn.html');
		$tpl->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dp = new dateparse;
		//print 'REGPID : ' . $regpid . '<br>' . 'PID : ' . $pid;
		
		if($viewall==1)		
		{
			$link = '<a href="?mod=patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'">Lihat Hanya Registrasi ini</a>';
			$sqlviewall = "";
		}
		else
		{
			$link = '<a href="?mod=patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid='.$regpid.'&pid='.$pid.'&viewall=1&'.MYSID.'">Lihat semua arsip hasil</a>';
			$sqlviewall = " AND a.regpid=$regpid ";
		}
		
		$tpl->assign(array(
			'lihatsemuaarsip'	=> $link,
		));
		
		//print $regpid.'<br>';
		$sql = "SELECT a.idmak,a.tanggal,a.diagnosa,a.diet,a.keterangan, get_name(a.modify_id) AS usere,case when a.status='1' then 'Pasien Baru' WHEN a.status='2' THEN 'Perubahan Diet' WHEN a.status='3' THEN 'Pasien Puasa' ELSE '' END AS vstatus
				FROM  makanan a, regpatient b
				WHERE COALESCE(a.is_family,'f')='f'  
					  AND a.regpid = b.regpid
					  AND b.pid = ".$pid."
					 $sqlviewall
				ORDER BY a.tanggal DESC";
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<td colspan="7" align="center"><font color="red">Data Masih Kosong</font></td>');
		$i = 1;
		while(!$rs->EOF) 
		{	
			$date = explode(' ',$rs->fields['tanggal']);
			$time = explode(':', $date[1]);
			$tpl->assignDynamic('row', array(
				'NO'			=>	$i++,
				'IDMAK'			=>	$rs->fields['idmak'],
				'DATE'			=>	$dp->dbtstamp2string($rs->fields['tanggal']),
				'TIME'			=>	$time[0].':'.$time[1],
				'DIAG'			=>	nl2br($rs->fields['diagnosa']),
				'DIET'			=>	nl2br($rs->fields['diet']),
				'STATUS'			=>	nl2br($rs->fields['vstatus']),
				'KET'			=>	nl2br($rs->fields['keterangan']),
				'VUSERE'		=>	$rs->fields['usere'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'Detail Diagnosa/Diet Pasien'	=>	$base->getLang('Detail Diagnosa/Diet Pasien'),
			'No.'							=>	$base->getLang('No.'),
			'Date'							=>	$base->getLang('Date'),
			'Time'							=>	$base->getLang('Time'),
			'Diagnosa'						=>	$base->getLang('Diagnosa'),
			'Diet'							=>	$base->getLang('Diet'),
			'Keterangan'					=>	$base->getLang('Keterangan'),
			'Status'					=>	$base->getLang('Status'),
			'USERE'							=>	$base->getLang('User Edit'),
			'Submit'						=>	$base->getLang('Submit'),
		));
		
		// add / edit
		$idmak = $this->get_var('idmak',0);
		$sql = "select idmak,tanggal,diagnosa,diet,keterangan from makanan where idmak = " . $idmak;
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'IDMAK'				=>	$idmak,
			'DIAGNOSA'			=>	$rs->fields['diagnosa'],
			'DIET'				=>	$rs->fields['diet'],
			'DATE'				=>	$rs->fields['tanggal'],
			'DESC'				=>	$rs->fields['keterangan'],
			'PID'				=>	$pid,
			'REGPID'			=>	$regpid,
			'SID'				=>	MYSID,
            //icep
            'TITLE'     => $base->getLAng('Diagnosa / Diet'),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'NOREG'         => $this->get_admit_id($regpid),				
			'NORM'          => $this->get_medical_record_id($pid),
            'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_patient_diagnosa_diet_act($base)/*{{{*/
	{
     //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

		$idmak = $this->get_var('idmak',0);
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid',0);
		$page = $this->get_var('page');
		
		$mdid = $this->get_var('mdid');

		$sq_id="SELECT doctor_id FROM regpatient WHERE regpid='$regpid'";
		$doc_=$base->dbGetOne($sq_id);
		
		$sq_hbd="SELECT A.req_hcid FROM regpatient A WHERE A.regpid='$regpid'";
		$id_hbid=$base->dbGetOne($sq_hbd);
		
		if($id_hbid!='')
			$id_hbid2=$id_hbid;
		else
			$id_hbid2=$id_hbid;
		
		
		if($doc_!='')
			$doc_2=$doc_;
		else
			$doc_2=0;
		

		$rec = $this->P;

		$diets = array();

		if(count($mdid)>0)
		{
			$first = 0;
			foreach ($mdid as $key => $value) {
			
			if($first==1)$koma=':';
			else $koma='';

			$data_mdid .= $koma.$value;

			if ( intval($value) )
				$diet = $base->dbGetOne("SELECT UPPER(nama_diet) FROM mst_diet WHERE mdid = " . intval($value));
			else
				$diet = $value;

			array_push($diets, $diet);

			$first = 1;
			}
		}
		
		$rec['diet']   = implode(',', $diets);

		$rec['mdid']   = $data_mdid;
		$rec['regpid'] = $regpid;
		$rec['doc_id'] = $doc_2;
		$rec['hbid']=$id_hbid2;
		$rec['status']=$this->get_var('vstatus');
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		
		if($idmak==0) {

			$prev_idmak = $base->dbGetOne("SELECT MAX(idmak) FROM makanan WHERE regpid = $regpid AND COALESCE(is_family,'f') = 'f'");

			$rec['idmak'] = $base->dbGetOne("select nextval('makanan_idmak_seq')");
			$sql = "select * from makanan where 1=2";
			$rs = $base->dbQuery($sql);
			
			$sqli = $base->db->getInsertSql($rs, $rec);
			$ok = $base->dbQuery($sqli);

			// Copy makanan_d dari order sebelumnya ke order baru, untuk menjadi perbandingan menu buat user gizi
                        if ($ok && $prev_idmak) {
                                $sql_copy_d = "INSERT INTO makanan_d
                                                (idmak, mid, jumlah, create_id, create_time, modify_id, modify_time, is_billing, is_employee, is_family, waktu_d)
                                        SELECT {$rec['idmak']}, mid, jumlah, {$rec['create_id']}, now(), {$rec['modify_id']}, now(), is_billing, is_employee, is_family, waktu_d
                                        FROM makanan_d WHERE idmak = $prev_idmak";
                                $ok = $ok && $base->dbQuery($sql_copy_d);

				// Copy makanan_extra (termasuk jenis_minuman/minum malam) dari order sebelumnya,
                                $sql_copy_extra = "INSERT INTO makanan_extra
                                        (idmak, extra_snack_1, extra_snack_2, extra_snack_3, extra_snack_4, extra_snack_5, extra_snack_6, extra_snack_7, extra_snack_8,
                                        jenis_minuman, jenis_minuman_lainnya, jam_pemberian_cair, kelompok_diet, rute_pemberian, type_diet, modify_id, modify_time)
                                    SELECT {$rec['idmak']}, extra_snack_1, extra_snack_2, extra_snack_3, extra_snack_4, extra_snack_5, extra_snack_6, extra_snack_7, extra_snack_8,
                                        jenis_minuman, jenis_minuman_lainnya, jam_pemberian_cair, kelompok_diet, rute_pemberian, type_diet, {$rec['modify_id']}, now()
                                    FROM makanan_extra WHERE idmak = $prev_idmak";
                                $ok = $ok && $base->dbQuery($sql_copy_extra);
                        }

		} else {
			
			$sql = "select * from makanan where idmak=".$idmak;
			$rs = $base->dbQuery($sql);
			
			$sqlu = $base->db->getUpdateSql($rs, $rec);
			$ok = $base->dbQuery($sqlu);
		}

    if ($base->db->debug)
    {
			$base->db->RollBackTrans();
			myprint_r($rec);
			die('DEBUG SYSTEM');
		}

        if (!$ok)
        {
            $base->db->RollBackTrans();
            die('<script language="javascript">
                window.alert(\'Data Gagal Disimpan !!!\');
                window.location.replace(\'index5.php#m/patient/patient_observation/?pid='.$pid.'&regnum='.$regnum.'&regpid='.$regpid.'\');
              </script>');
        }
		
/*		die('<script language="javascript">
				window.location.replace(\'?mod=patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
			</script>');*/

    $base->db->CommitTrans();

		$regnum = $this->get_var('regnum');
		if($this->get_var('fnew','f')=='t')
		{
			die('<script language="javascript">
					window.location.replace(\'index5.php#m/patient/patient_observation/?pid='.$pid.'&regnum='.$regnum.'&regpid='.$regpid.'&active_tab=TabDiagnosaDiet\');
				</script>');
		}

		if ($page == 'ranap') {
			die('<script language="javascript">
					window.location.replace(\'?mod=ranap_patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid&pid='.$pid.'&regpid='.$regpid.'&page=ranap&'.MYSID.'\');
				</script>');
		}else{
			die('<script language="javascript">
					window.location.replace(\'?mod='.$mod.'&cmd=patient_diagnosa_diet&regpid&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
		}
	}/*}}}*/
	
}
?>
