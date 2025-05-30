<?php
/**
  * @author luthfi(luthfi.mawardi@gmail.com)
  * Updated: feb 17, 2006 14:35:10 dadan <developer7@gmail.com>
*/
loadclass('dateparse');
class mcu_firm extends mcu
{
  var $modname = 'Pasien MCU Perusahaan';
  var $errmsg = '';
	
  function mcu_firm(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("mcu_firm: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
		      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("mcu_firm: no submenu '$submenu' function");
    return $this;
	
  }
  /*}}}*/

	function sub_cari_mcu_firm($base)
	{ 
	$tpl = $base->_get_tpl('search_mcu_perusahaan.html');

	$dd = $this->get_var('dd',date('d'));
	$mm = $this->get_var('mm',date('m'));
	$yy = $this->get_var('yy',date('Y'));

	//List Perusahaan
	$sql = "SELECT 	a.ifirm_name, a.ifirm_id 
			FROM 	insurance_firm a, firm_type b, mcu_firm c 
			WHERE 	a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid
					AND a.ifirm_id=c.ifirm_id";
	$res_firm = $base->dbQuery($sql);
	$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
									true, false, 0, 'class="textbox"');

	//List Dokter
	$sql  = "SELECT nama,pid FROM list_dokter order by nama";
   	$rs  = $base->dbQuery($sql);
   	$list_dokter = $rs->getMenu2('doc_id',$this->get_var('doc_id'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='');   
	$dp = new dateparse;
	$tpl->Assign(array(
         'VIFIRM_ID'=> $cbo_firm,
		 'VDOK_ID'	=> $list_dokter,
         'DD'  		=> $dp->get_combo_option_date($dd),
  		 'MM'  		=> $dp->get_combo_option_month_long($mm),
         'YY'  		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
         ));
	$this->tpl=$tpl;
		
	}
	
	function sub_mcu_firm_list($base)
	{
		$xls = $this->get_var('xls');
    if ($xls=='t'){
        // $tpl      = $base->_get_tpl('patient_list_mcu_perusahaan_xls.html');
        $add_xls = " AND x.is_perjanjian = 't' OR x.registered = 'f'";
				$tpl = $base->_get_tpl('patient_list_mcu_perusahaan.html');
        // header('content-type: application/vnd.ms-excel');
        // header('Content-Disposition: attachment; filename=konfirmasi_pasien_mcu.'.xls);
    }elseif ($xls == 'x') {
    	$tpl      = $base->_get_tpl('patient_list_mcu_perusahaan_xls2.html');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=konfirmasi_pasien_mcu.'.xls);
    }else{
				$tpl = $base->_get_tpl('patient_list_mcu_perusahaan.html');
				$add_xls = "";
    }
		if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl->defineDynamicBlock('row');
		$ifirm_id = $this->get_var('ifirm_id');
		$mcfid = $this->get_var('mcfid');
		$nama_pasien = $this->get_var('nama_pasien');
		$stat = $this->get_var('stat');
		//$doc_id = $this->get_var('doc_id');
		$dd = $this->get_var('dd',date('d'));
		$mm = $this->get_var('mm',date('m'));
		$yy = $this->get_var('yy',date('Y'));
		$reg_date = $yy."-".$mm."-".$dd;
		$reg_date2 = $dd."-".$mm."-".$yy;
		$tgl_reg = date('d F Y',strtotime($reg_date2));

		if ($nama_pasien) $add_sql .= " AND lower(x.name) LIKE lower('%".$nama_pasien."%')";
		if ($stat && $stat != 'x') $add_sql .= " AND x.registered = '".$stat."'";
		
		$sql = "SELECT x.* FROM ((SELECT  a.ifirm_id, a.mcfid, c.pid ,e.data, c.regpid, e.mpaid
						,(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS name
						,(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS birth
						,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE d.sex END) AS kelamin
						,AGE(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS umur
						, b.mcfdid, 'f' as is_perjanjian 
						, 't' as registered
						, c.nopeg as nik
            , c.subgroup as divisi
            , c.bagian
                        , c.no_reg as id_reg,null as mpapid,d.sex,d.title,d.birth_place,d.addr_str1,d.ph_code,d.ph_nr,d.mobile_nr,c.divisi,c.pic,c.departmen,c.title_bebas
				FROM    mcu_firm a, mcu_firm_d b, regpatient c, person d, mcu_pasien e
				WHERE   a.mcfid=b.mcfid AND b.regpid=c.regpid  AND a.is_closed='f'
						AND c.pid=d.pid AND e.regpid=b.regpid
						AND a.mcfid=$mcfid)								
				UNION ALL				
				(SELECT c.ifirm_id, a.mcfid, a.pid as pid, NULL as data, NULL as regpid, NULL as mpaid
						 , a.name_real as name
						 , a.date_birth as birth
						 , a.gender as kelamin
						 , AGE(a.date_birth) as umur
						 , a.mpapid as mcfdid, 't' as is_perjanjian
						 ,'f' as registered
						 , a.nik as nik
             , a.divisi
             , a.bagian
							, '1' as id_reg,a.mpapid,'' as sex,a.title,a.birth_place,a.addr_str1,a.ph_code,a.ph_nr,a.mobile_nr,a.divisi,a.pic,a.departmen,a.title as title_bebas
				FROM mcu_pasien_perusahaan a,
						 mcu_firm b, insurance_firm c
				WHERE a.mcfid = b.mcfid AND b.ifirm_id = c.ifirm_id AND a.mcfid=$mcfid) ) x
				WHERE 1=1 
				".$add_xls." ".$add_sql;
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="9">Data tidak ditemukan</td></tr>');
		}

		if ($xls=='t') {
			require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      $objPHPExcel = $objReader->load("classes/modules/mcu/upload_konfirmasi_mcu.xls");

      $sql = "SELECT x.* FROM ((SELECT  a.ifirm_id, a.mcfid, c.pid ,e.data, c.regpid, e.mpaid
						,(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS name
						,(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS birth
						,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE d.sex END) AS kelamin
						,AGE(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS umur
						, b.mcfdid, 'f' as is_perjanjian 
						, 't' as registered
						, c.nopeg as nik
            , c.subgroup as divisi
            , c.bagian
		                        , c.no_reg as id_reg,null as mpapid,d.sex,d.title,d.birth_place,d.addr_str1,d.ph_code,d.ph_nr,d.mobile_nr,c.divisi,c.pic,c.departmen,c.title_bebas
						FROM    mcu_firm a, mcu_firm_d b, regpatient c, person d, mcu_pasien e
						WHERE   a.mcfid=b.mcfid AND b.regpid=c.regpid  AND a.is_closed='f'
								AND c.pid=d.pid AND e.regpid=b.regpid
								AND a.mcfid=$mcfid)								
						UNION ALL				
						(SELECT c.ifirm_id, a.mcfid, a.pid as pid, NULL as data, NULL as regpid, NULL as mpaid
								 , a.name_real as name
								 , a.date_birth as birth
								 , a.gender as kelamin
								 , AGE(a.date_birth) as umur
								 , a.mpapid as mcfdid, 't' as is_perjanjian
								 ,'f' as registered
								 , a.nik as nik
		             , a.divisi
		             , a.bagian
									, '1' as id_reg,a.mpapid,'' as sex,a.title,a.birth_place,a.addr_str1,a.ph_code,a.ph_nr,a.mobile_nr,a.divisi,a.pic,a.departmen,a.title as title_bebas
						FROM mcu_pasien_perusahaan a,
								 mcu_firm b, insurance_firm c
						WHERE a.mcfid = b.mcfid AND b.ifirm_id = c.ifirm_id AND a.mcfid=$mcfid) ) x
						WHERE 1=1 
						".$add_xls." ".$add_sql;
				$rs  = $base->dbQuery($sql);

      $col = 2;
      while (!$rs->EOF)
      {
        $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue("A{$col}", "")
        ->setCellValue("B{$col}", $rs->fields['title'])
        ->setCellValue("C{$col}", $rs->fields['name'])
        ->setCellValue("D{$col}", $rs->fields['kelamin'])
        ->setCellValue("E{$col}", $rs->fields['birth_place'])
        ->setCellValue("F{$col}", $rs->fields['birth'])
        ->setCellValue("G{$col}", $rs->fields['addr_str1'])
        ->setCellValue("H{$col}", $rs->fields['ph_code'])
        ->setCellValue("I{$col}", $rs->fields['ph_nr'])
        ->setCellValue("J{$col}", $rs->fields['mobile_nr'])
        ->setCellValue("K{$col}", $rs->fields['pid'])
        ->setCellValue("L{$col}", $rs->fields['nik'])
        ->setCellValue("M{$col}", $rs->fields['divisi'])
        ->setCellValue("N{$col}", $rs->fields['departmen'])
        ->setCellValue("O{$col}", $rs->fields['pic'])
        ->setCellValue("P{$col}", $rs->fields['mcfdid']);
        $rs->moveNext();
        $col++;
      }
      $objPHPExcel->setActiveSheetIndex(0);
      $xls = 'upload_konfirmasi_mcu';
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
      header('Cache-Control: max-age=0');
      $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
      $objWriter->save('php://output');
      exit;
		}

		$no = 1;
		while(!$rs->EOF)	
		{
			$umur = $rs->fields['umur'];
			$pos = strpos($umur,'years');
			$umur = substr_replace($umur,'th', $pos);
			//var_dump($rs->fields['pid']);
			$data = unserialize($rs->fields['data']);
	
			if($data[2] == 't') $check_t = 'checked';
			if($data[2] == 'f') $check_f = 'checked';
			
			if($rs->fields['registered'] == 'f')
				$rekomendasi = '<font color="red">Not Registered</font>';
			else
				$rekomendasi = ($data['simpul'][2] == 't') ? 'Recommendable' : 'Not Recommendable';

			if ($rs->fields['registered'] == 't') {
				$title = $rs->fields['title_bebas'] == '' ? '' : ' ,'.$rs->fields['title_bebas'];
			}else{
				$title = $rs->fields['title'] == '' ? '' : ' ,'.$rs->fields['title'];
			}
			
			$tpl->assignDynamic('row',array(
				'NONE'			=> ($rs->fields['is_perjanjian']=='f' || $rs->fields['registered'] == 't') ? 'none' : '',
				'img'			=> ($rs->fields['is_perjanjian']=='f' || $rs->fields['registered'] == 't') ? '<img border="0" title="Print" src="images/ceklist.gif">' : '',
				'VACTION'		=> ($rs->fields['registered'] == 't') ? 'popFullScreen(this.href);' : "alert('Pasien belum didaftar');",
				'mcfdid'		=> $rs->fields['mcfdid'],
				'VBG'			=> '#FFFFFF',
				'VNO'			=> $no,
				'VRM' 			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA' 		=> $rs->fields['name']."".$title,
				'VMPAID'		=> $rs->fields['mpaid'],
				'VREGPID'		=> $rs->fields['regpid'],
				'VUSIA'			=> $umur,
				'VHMCU'			=> $data['simpul'][0],
				'VANJURAN'		=> $data['simpul'][1],
				'VREKOMENDASI' 	=> $rekomendasi,
				'BIRTH'			=> $rs->fields['birth'],
				'KELAMIN'		=> $rs->fields['kelamin'],
				'PID'			=> ($rs->fields['pid']!='')?$rs->fields['pid']:'null',
				'SID'			=> MYSID,
				'NIK'                   => $rs->fields['nik'],
        'DIVISI' => $rs->fields['divisi'],
        'BAGIAN' => $rs->fields['bagian'],
				'VID_REG'               => $rs->fields['id_reg'],
				'VMPAPID'		=> $rs->fields['mpapid'],
				'VJK' => $rs->fields['kelamin'] == 'f' ? 'Perempuan' : 'Laki-laki',
				'VDISP_EDIT' => $rs->fields['registered'] == 'f' ? '' : 'none',

				//NEW FOR UPLOAD
				'title' => $rs->fields['title'],
				'name' => $rs->fields['name'],
				'kelamin' => $rs->fields['kelamin'],
				'birth_place' => $rs->fields['birth_place'],
				'birth' => $rs->fields['birth'],
				'VTGL_LAHIR' => date('d-m-Y',strtotime($rs->fields['birth'])),
				'addr_str1' => $rs->fields['addr_str1'],
				'ph_code' => $rs->fields['ph_code'],
				'ph_nr' => $rs->fields['ph_nr'],
				'mobile_nr' => $rs->fields['mobile_nr'],
				'pid' => $rs->fields['pid'],
				'nik' => $rs->fields['nik'],
				'divisi' => $rs->fields['divisi'],
				'departmen' => $rs->fields['departmen'],
				'pic' => $rs->fields['pic'],
				//NEW FOR UPLOAD

			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
	
		$jml_sudah = $base->dbGetOne("SELECT COUNT(x.mcfdid) FROM mcu_firm_d x WHERE mcfid=".$mcfid);
		$jml_belum = $base->dbGetOne("SELECT COUNT(x.mpapid) FROM mcu_pasien_perusahaan x WHERE mcfid=".$mcfid);

		$sql_p ="SELECT ifirm_name FROM insurance_firm WHERE  ifirm_id=".$ifirm_id;
		$tpl->assign(array(
			'JML'			=> --$no,
		    'VPRSHN'		=> $base->dbGetOne($sql_p),
			'VIFIRM_ID'		=> $ifirm_id,
			//'VDATE'			=> $vdate,
			'VMCFID'		=> $mcfid,
			'PREVNEXT'		=> '',
			'mcfid'			=> $mcfid,
			'nama_pasien'			=> $nama_pasien,
			'chk_statx'			=> $stat == 'x' ? 'checked' : '',
			'chk_statt'			=> $stat == 't' ? 'checked' : '',
			'chk_statf'			=> $stat == 'f' ? 'checked' : '',
			'tgl_reg'			=> $tgl_reg,
			'jml_sudah'			=> $jml_sudah,
			'jml_belum'			=> $jml_belum,
			'jml_total'			=> $jml_sudah + $jml_belum,
			'SID'			=> MYSID,
		));
		$this->tpl=$tpl;
	}
	
	function sub_cek_person($base)
	{
//		$base->db->debug=true;
		$pid = $this->get_var('pid');
		$name_real 	 = $this->get_var('name_real');
		$bdate = $this->get_var('bdate');
		$kelamin = $this->get_var('kelamin');
		$name_db = $base->dbGetOne("SELECT name_real FROM person WHERE pid={$pid}");
		$sex_db = $base->dbGetOne("SELECT sex FROM person WHERE pid={$pid}");
		$date_db = $base->dbGetOne("SELECT DATE(date_birth) as date FROM person WHERE pid={$pid}");
		
		$hasil=0;
		if(($name_db != '') && ($sex_db!='') && ($date_db !=''))
		{
			$hasil=0;
			if((strtoupper($name_db) != strtoupper($name_real)) || (strtoupper($sex_db)!=strtoupper($kelamin)) || ($date_db !=$date_db))
			{
				$hasil=1;
			}
		}
		
		die(json_encode($hasil));
	}
	
	function sub_hasil_person($base)
	{
		$tpl=$base->_get_tpl('patient_mcu_data.html');
		$tpl->defineDynamicBlock('row');
		$mpapid=$this->get_var('mpapid');
		$pid = $this->get_var('pid');
		$name_real 	 = $this->get_var('name');
		$bdate = $this->get_var('bdate');
		$kelamin = $this->get_var('kelamin');
		$name_db = $base->dbGetOne("SELECT name_real FROM person WHERE pid={$pid}");
		$sex_db = $base->dbGetOne("SELECT sex FROM person WHERE pid={$pid}");
		$date_db = $base->dbGetOne("SELECT DATE(date_birth) as date FROM person WHERE pid={$pid}");
		
		$data_csv=array($name_real,$bdate,$kelamin);
		$data_db=array($name_db,$date_db,$sex_db);
		$knama=$base->getLang('Nama');
		$kdate=$base->getLang('Tanggal Lahir');
		$ksex=$base->getLang('Jenis Kelamin');
		$ket = array($knama,$kdate,$ksex);
		$i=0;
		foreach($data_db as $id => $value)
		{
			$tpl->AssignDynamic('row', array(
					'VKET'		=> $ket[$id],
					'VDATA_DB'  => $value,
					'VDATA_CSV' => $data_csv[$id],
					'I'			=> $i,
			));
			$tpl->parseConcatDynamic('row');
			$i++;
		}
		$tpl->assign(array(
			'TITLE'		=> $base->getLang('From Perbaningan Data'),
			'DATA_DB'	=> $base->getLang('Dari System'),
			'DATA_CSV'	=> $base->getLang('Dari Upload CSV'),
			'EDIT'		=> $base->getLang('Edit'),
			'Batal'		=> $base->getLang('Batal'),
			'Batal2'	=> $base->getLang('Batal Edit'),
			'SIMPAN'	=> $base->getLang('Simpan'),
			'pid'		=> $pid,
			'max_i'		=> $i,
			'mpapid'	=> $mpapid,
		));
		$this->tpl=$tpl;
	}
	
	function sub_act_hasil_person($base)
	{
		#$base->db->debug=true;
		$pid=$this->get_var('pid');
		$mpapid=$this->get_var('mpapid');
		$csv=$this->get_var('csv');
		
		$name 	= $csv[0];
		$bdate	= $csv[1];
		$sex	= $csv[2];
		
		$sql = "UPDATE mcu_pasien_perusahaan SET name_real='{$name}',date_birth='{$bdate}',gender='{$sex}' WHERE mpapid={$mpapid} AND pid={$pid}";
		$base->dbQuery($sql);
		if($base->db->debug)
		{
			$base->db->rollbackTrans();	
			die('DEBUG');
		}
		die("<script>window.opener.location.reload();window.location.replace('?mod=mcu_noheader&cmd=hasil_person&pid=".$pid."&name=".$name."&bdate=".$bdate."&kelamin=".$sex."&mpapid=".$mpapid."&{SID}');</script>");
	}
	
	function sub_mcu_firm_update_regpatient($base)
	{
		// if($this->S['userdata']->pid==1) $base->db->debug = true; # DEBUG   	

		$mcfid = $this->get_var('mcfid');
		$ifirm_id = $this->get_var('ifirm_id');
		$from_upload = $this->get_var('from_upload');
		$cek = $this->get_var('cek');
		$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), $m, $d, $y));
		$now = date('Y-m-d H:i:s');
		$create=$_SESSION['userdata']->pid;
		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
		
		#$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();		
		$ok = true;

		if ($from_upload=='t') {
			loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
			$this->myprint_r($data);
			foreach($data as $key=>$col)
      {
      	if ($key>1) {
      		$konfirmasi = $col[1];
      		$mpapid = $col[16];
      		if ($konfirmasi == 't') {
      			$ada = $base->dbGetOne("SELECT mpapid FROM mcu_pasien_perusahaan WHERE mpapid = ".$mpapid);
      			if ($ada) {
      				$sq1 = "SELECT a.mpapid, a.title, a.name_real, a.gender as sex, a.birth_place, a.date_birth, a.addr_str1, a.ph_code, a.ph_nr, a.mobile_nr,
															a.mpid, a.doc_id, b.coaid, b.tarif, a.mcfid, b.paket_name ,a.nik, a.divisi, a.bagian,a.pid ,a.pic,a.divisi,a.departmen
											FROM mcu_pasien_perusahaan a, mcu_paket b
											WHERE a.mpid = b.mpid AND a.mpapid = ".$mpapid;
							$r1 = $base->dbQuery($sq1);

							$rec2['pid'] = $r1->fields['pid'];
             	$rec2['doctor_id'] = $r1->fields['doc_id'];
             	$rec2['is_inpatient'] = 'f';
             	$rec2['is_icu'] = 'f';
             	$rec2['is_discharged'] = 'f';
             	$rec2['is_in_dept'] = 'f';
             	$rec2['reg_date'] =  $now;
             	$rec2['create_time'] = $rec2['modify_time'] = $now;
             	$rec2['create_id'] = $rec2['modify_id'] = $create;
             	$rec2['is_perjanjian'] = 'f';
             	$rec2['current_dept_nr'] = $did;
             	$rec2['ifirm_id'] = $ifirm_id == 0 ? NULL : $ifirm_id;
             	$rec2['nama_bebas'] = $r1->fields['name_real'];
             	$rec2['alamat_bebas'] = $r1->fields['addr_str1'];
             	$rec2['nopeg']=$r1->fields['nik'];
             	$rec2['subgroup']=$r1->fields['divisi'];
             	$rec2['bagian']=$r1->fields['bagian'];
             	$rec2['sex_bebas'] = $r1->fields['sex'];
             	$rec2['lahir_bebas'] = $r1->fields['date_birth'];
             	$rec2['birth_place_bebas'] = $r1->fields['birth_place'];
             	$rec2['ph_code_bebas'] = $r1->fields['ph_code'];
             	$rec2['ph_nr_bebas']= $r1->fields['ph_nr'];
             	$rec2['mobile_nr_bebas'] = $r1->fields['mobile_nr'];
             	$rec2['divisi'] = $r1->fields['divisi'];
             	$rec2['pic'] = $r1->fields['pic'];
             	$rec2['departmen'] = $r1->fields['departmen'];
             	$rec2['title_bebas'] = $r1->fields['title'];

             	$sql = "SELECT * FROM regpatient where 1=2";
							$rs  = $base->dbQuery($sql);
							$sqli = $base->db->getInsertSql($rs, $rec2);
			
							if($ok) $ok = $base->dbQuery($sqli);
							else break;

							// MASUKKAN DATA MCU PASIEN
							$sqlcurr = "SELECT currval('regpatient_regpid_seq'::text)";
							$regpidcurr = $base->dbGetOne($sqlcurr);
							
							$rec3['regpid'] = $regpidcurr;
							$rec3['mpid']   = $r1->fields['mpid'];
							$rec3['doc_id'] = $r1->fields['doc_id'];
							$rec3['create_id'] = $rec3 ['modify_id'] = $create;
							
							$sql = "SELECT * FROM mcu_pasien where 1=2";
							$rs  = $base->dbQuery($sql);
							$sqli = $base->db->getInsertSql($rs, $rec3);
							
							if($ok) $ok = $base->dbQuery($sqli);
							else break;
							
							$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
							$tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = ".$r1->fields['mpid']." AND fgid = ".$fgid);		
							$tarif_mcu_pengurang = 0;

							// MASUKKAN DETAIL MCU
							$sqlcurr = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
							$newmpaid = $base->dbGetOne($sqlcurr);
							
							$sqd = "SELECT a.doctor_id, b.*
									FROM mcu_pasien_perusahaan_detail a, 
											mcu_paket_d b
									WHERE a.mpdid = b.mpdid AND a.mpapid = $mpapid";			
							$rpd = $base->dbQuery($sqd);			

							if(!$rpd->EOF) while(!$rpd->EOF) {
								if($rpd->fields['mmid']==-1) { # Laboratorium
										$lab = true;
										$rec_lab_order['create_id']=$rec_lab_order['modify_id']=$create;
										$rec_lab_order['doctor_id']= $r1->fields['doc_id'];
										$rec_lab_order['tester_id']= $rpd->fields['doctor_id'];
										$rec_lab_order['regpid'] = $regpidcurr;				
										$rec_lab_order['hcid'] = 0; # outpatient
										$rec_lab_order['mpaid'] = $newmpaid; 		
										
										$sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
										$res =& $base->dbQuery($sql);
										
										$sqli = $base->db->getInsertSQL($res, $rec_lab_order);
										if($ok) $ok = $base->dbquery($sqli);
										else break;
										
										if($ok)
										{
											// Gets next insert id (locid) for laboratory_order_chem table).
											$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
											$newlocid = $base->dbGetOne($sql);
										}
										
										// insert into lab_order_chem_detail
										// Build insert SQL command for table lab_order_chem_detail.
										$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
										$res =& $base->dbQuery($sql);
										
										$sqd = "select a.mplid, a.lpid, a.tarif, a.kso, a.cost_jp from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
										$rd = $base->dbquery($sqd);
										
										$j=0;
										$no_urut_lab=1;//add icep 19-08-2014
										while(!$rd->EOF) {
											$rec_lab_order_d[$j]['lpid']=$rd->fields['lpid'];
											$rec_lab_order_d[$j]['harga_rujukan']=$rd->fields['tarif'];
											$rec_lab_order_d[$j]['is_mcu']='t';
											$rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$create;					
											$rec_lab_order_d[$j]['locid'] = $newlocid;
											$rec_lab_order_d[$j]['is_bill'] = 't';
											$rec_lab_order_d[$j]['mpaid'] = $newmpaid;
											$rec_lab_order_d[$j]['id_parent'] = 1;

											//add icep 20-08-2014, ada no_urut
					                        			$rec_lab_order_d[$j]['no_urut'] = $no_urut_lab;
											
											if(is_array($is_cancel) && $is_cancel[$rpd->fields['mmid']][$rd->fields['lpid']]=='t') 
											{
												$rec_lab_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']];
												$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']]/100) * $rec_lab_order_d[$j]['harga_rujukan']);
											} else {
												$tarif_mcu_pengurang += 0;
											}
											
											$sqli = $base->db->getInsertSQL($res,$rec_lab_order_d[$j]);                
											if($ok) $ok = $base->dbquery($sqli);
											else break;
											
											//ini untuk anak2 nya
											if($rec_lab_order_d[$j]['lpid'] != '')
											{
												$sql_child = "select * from laboratory_param_detail a, laboratory_param b 
																where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$j]['lpid'];
												$rs_child = $base->dbquery($sql_child);
												while(!$rs_child->EOF)
												{
													//add icep 20-08-2014, ada no_urut
													$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,no_urut,id_parent) 
																	 VALUES($newlocid,".$rec_lab_order_d[$j]['lpid'].",".$rs_child->fields['lpid'].",
																					".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false,".$newmpaid.",".$no_urut_lab.",2)";
													if($ok) $ok = $base->dbquery($sqli);
													else break;

													$sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_child->fields['lpid']." ORDER BY a.lpid_urut";
													$rs_sub = $base->dbquery($sql_sub); 

													while(!$rs_sub->EOF)
													{
														$sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_sub->fields['lpid']." ORDER BY a.lpid_urut";
														$rs_sub_sub = $base->dbquery($sql_sub_sub);
														
														$nreff_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
														$nilai_normal_sub = $nreff_sub[2];
														
														$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
																 VALUES($newlocid,".$rs_child->fields['lpid'].",".$rs_sub->fields['lpid'].",'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub."',".($j+1).",3)";
														if($ok) $ok = $base->dbquery($sqli);
														else break;
														
														while(!$rs_sub_sub->EOF)
														{
															$nreff_sub_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
															$nilai_normal_sub_sub = $nreff_sub_sub[2];
															
															$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
																	VALUES($newlocid,".$rs_sub->fields['lpid'].",".$rs_sub_sub->fields['lpid'].",'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub_sub."',".($j+1).",4)";
															if($ok) $ok = $base->dbquery($sqli);
															else break;
															$rs_sub_sub->movenext();
														}
														$rs_sub->movenext(); 
													}
													
													$rs_child->moveNext();
												}
											}

			                $salesrs = $rd->fields['tarif'] - $rd->fields['kso'];
											$sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
											VALUES (".$newmpaid.", ".$rd->fields['mplid'].", 0, '".((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']]=='t') ? 't' : 'f')."','".$salesrs."', '".$rd->fields['cost_jp']."')";
											if($ok) $ok = $base->dbquery($sqli);
											else break;

											$j++;
											$rd->moveNext();
											$no_urut_lab++;//add icep 19-08-2014
										}		
										
										//insert into note_patient
										$note['locid'] = $newlocid;
										$note['regpid'] = $regpidcurr;
										$note['pid'] = 0;
										$note['src'] = 'laboratorium';
										$note['description'] = 'Order Laboratorium';
										$note['create_id'] = $note['modify_id'] = $create;
										
										$cek_ada_konfirmasi = 't';//$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_rajal_firm'");		
										if($cek_ada_konfirmasi == 't') { # AUTO CONFIRM
											$recConfirm['is_valid'] = 't';
											$recConfirm['tgl_konfirm'] = 'NOW()';
											$recConfirm['konfirm_id'] = $_SESSION['userdata']->pid;
											$sql = "select * from laboratory_order_chem where locid = $newlocid";
											$rslab = $base->dbquery($sql);
											$sqli = $base->db->getUpdateSql($rslab,$recConfirm);	
											if($ok) $ok = $base->dbquery($sqli);

											//KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA
											if($ok){
												$ok = $base->dbquery($sqli);
												$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
												if($sysmex_mode == 't')
												{
													$wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
												}
											} 
											//KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA
											
											$note['is_closed'] = 't';
										}	else {
											$note['is_closed'] = 't';
										}	
										
										$sql = "select * from note_patient where 1=2";
										$rslab  = $base->dbQuery($sql);
										$sqli = $base->db->getInsertSql($rslab,$note);
										if($ok) $ok = $base->dbquery($sqli);
														
									} elseif($rpd->fields['mmid']==-2) { # Radiologi
										$rad=true;
										$rec_rad_order['create_id']=$rec_rad_order['modify_id']=$create;
										$rec_rad_order['perujuk_id']=$r1->fields['doc_id'];
										$rec_rad_order['regpid'] = $regpidcurr;
										$rec_rad_order['mpaid'] = $newmpaid;
										$rec_rad_order['tester_id']= $rpd->fields['doctor_id'];
										
										$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
										$res =& $base->dbQuery($sql);
										$sqli = $base->db->getInsertSQL($res, $rec_rad_order);              
										if($ok) $ok = $base->dbquery($sqli);
										
										if($ok)
										{
											// Gets next insert id (romid) for radiologi_order_mst.
											$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
											$newromid = $base->dbgetOne($sql);
										}
										
										$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
										$res =& $base->dbQuery($sql);
										
										$sqd = "select a.mplid, a.rsid, a.tarif, a.kso, a.cost_jp from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
										$rd = $base->dbquery($sqd);

										//B:konsep_nomor_rad
										$sql_jml = "SELECT a.rgrid,COALESCE(b.jml,0) as jml_order, COALESCE(b.nopem,0) as no_periksa
													FROM radiologi_setup a
								                    LEFT JOIN (
								                      SELECT b.rgrid,COUNT(b.rgrid) as jml, /*MAX(a.no_pemeriksaan)*/ 0 as nopem FROM radiologi_order a
											JOIN radiologi_setup b ON (a.rsid = b.rsid)
											WHERE DATE_PART('year', a.tgl_order) = DATE_PART('year', NOW())
								                        GROUP BY b.rgrid
								                    ) b ON (a.rgrid = b.rgrid)
								                    GROUP BY a.rgrid,COALESCE(b.jml,0), COALESCE(b.nopem,0)
								                    ORDER BY a.rgrid";
								        	$rs_jml = $base->dbQuery($sql_jml);

								        	$urutan = array();
								        	while (!$rs_jml->EOF)
								        	{
								          		$urutan[$rs_jml->fields['rgrid']] = $rs_jml->fields['no_periksa'];
								        	  	$rs_jml->MoveNext();
									        }
										//E:konsep_nomor_rad
										
										$j=0;
										while(!$rd->EOF) {
											$cek_group = $base->dbGetOne("SELECT y.rgrid FROM radiologi_setup y WHERE y.rsid=".$rd->fields['rsid']);
									        	$urutan[$cek_group] = ($urutan[$cek_group]==0) ? 1 : $urutan[$cek_group]+1;

											$rec_rad_order_d[$j]['rsid']=$rd->fields['rsid'];
											$rec_rad_order_d[$j]['tarif']=$rd->fields['tarif'];
											$rec_rad_order_d[$j]['is_mcu']='t';
											$rec_rad_order_d[$j]['tester_id']= $rpd->fields['doctor_id'];
											$rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$create;
											$rec_rad_order_d[$j]['romid'] = $newromid;
											$rec_rad_order_d[$j]['regpid'] = $regpidcurr;
											$rec_rad_order_d[$j]['hcid']=0;
											$rec_rad_order_d[$j]['mpaid']=$newmpaid;
											$rec_rad_order_d[$j]['no_pemeriksaan'] = $urutan[$cek_group]; //konsep_nomor_rad

											if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') {
												$rec_rad_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']];
												$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']]/100) * $rec_rad_order_d[$j]['tarif']);
											} else {
												$tarif_mcu_pengurang += 0;
											}
											
											$sqli = $base->db->getInsertSQL($res,$rec_rad_order_d[$j]);
											if($ok) $ok = $base->dbquery($sqli);
											else break;

											$salesrs = $rd->fields['tarif'] - $rd->fields['kso'];
											$sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
											VALUES (".$newmpaid.", ".$rd->fields['mplid'].", 0, '".((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') ? 't' : 'f')."','".$salesrs."', '".$rd->fields['cost_jp']."')";
											if($ok) $ok = $base->dbquery($sqli);
											else break;
											
											$j++;
											$rd->moveNext();
										}
										
										# Di pakai jika tidak ada konfirmasi di bagian radiologi
										$cek_ada_konfirmasi = 't';// $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'");
										if($cek_ada_konfirmasi == 't') {
											$recConfirm['is_valid'] = 't';
											$sql = "select * from radiologi_order_mst where romid = $newromid";
											$rsrad = $base->dbquery($sql);
											$sqli = $base->db->getUpdateSql($rsrad,$recConfirm);
											if ($ok) $ok = $base->dbQuery($sqli);
											$data['is_closed'] = 't';
										}else{					
											$data['is_closed'] = 'f';
										}
										
										//insert into note_patient
										$data['pid'] = 0;
										$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
										$data['src'] = 'Radiologi';
										$data['description'] = 'Radiologi Test Order';
										$data['regpid'] = $regpidcurr;
										$data['romid'] = $newromid;
										
										$sql = 'SELECT * FROM note_patient WHERE 1=2';
										$rsrad  = $base->dbQuery($sql);
										$sqli = $base->db->getInsertSql($rsrad, $data);
										if($ok) $ok = $base->dbQuery($sqli);
										
									} else { # equipment & treatment				
										if($is_cancel[$rpd->fields['mmid']]=='t') {
											$rec_mcu_dok[$i]['persentase_pengurang_tarif'] = $persentase_potongan[$rpd->fields['mmid']];
											$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']]/100) * $rpd->fields['tarif']);
										} else {
											$tarif_mcu_pengurang += 0;
										}
										
										$rec_mcu_dok[$i]['mpdid']=$rpd->fields['mpdid'];
										$rec_mcu_dok[$i]['doctor_id'] = $rpd->fields['doctor_id'] == '0' || $rpd->fields['doctor_id'] == '' ? 1 : $rpd->fields['doctor_id'];
										$rec_mcu_dok[$i]['create_id'] = $rec_mcu_dok[$i]['modify_id'] = $create;
										$rec_mcu_dok[$i]['regpid']=$regpidcurr;
										$rec_mcu_dok[$i]['mpaid']=$newmpaid;
										
										// insert into mcu_dokter
										$sql="SELECT * FROM mcu_dokter WHERE 1=2";   
										$rsdet=$base->dbquery($sql);
										
										$sql = $base->db->getInsertSQL($rsdet, $rec_mcu_dok[$i]);
										if($ok) $ok = $base->dbquery($sql);
									}

									$rpd->moveNext();	
							}

							// MASUKKAN KE BILL 
							$rec_bpr['regpid'] 			= $regpidcurr;
							$rec_bpr['bphid'] 			= 32;
							$rec_bpr['bill_id'] 		= $newmpaid;
							$rec_bpr['base_id'] 		= $r1->fields['mpid'];
							$rec_bpr['amount'] 			= $tarif_mcu - $tarif_mcu_pengurang;
							$rec_bpr['real_amount'] 	= $tarif_mcu - $tarif_mcu_pengurang;
							$rec_bpr['sales_rs'] 		= $tarif_mcu - $tarif_mcu_pengurang;
							$rec_bpr['sales_rs_orig'] 	= $tarif_mcu - $tarif_mcu_pengurang;
							$rec_bpr['numcount'] 		= 1;
							$rec_bpr['description'] 	= $r1->fields['paket_name']."(MCU)";
							$rec_bpr['modify_id'] 		= $_SESSION['userdata']->pid;
							$rec_bpr['create_id'] 		= $_SESSION['userdata']->pid;
							$rec_bpr['paket_id'] 		= $r1->fields['mpid'];
							
							# Account
							$coaid_header = $r1->fields['coaid'];
							$rec_bpr['coaid'] = $coaid_header;
							$rec_bpr['coaid'] = $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27");
										
							$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
							$rs_bpr = $base->dbQuery($sql);
							$sqli = $base->db->getInsertSql($rs_bpr,$rec_bpr);
							#echo $sqli . '<br>';
							if($ok) $ok = $base->dbQuery($sqli);
							else break;
							
							$rec_mcf['mcfid'] = $r1->fields['mcfid'];
							$rec_mcf['regpid'] = $regpidcurr;
							$sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
							$rs  = $base->dbquery($sql);
							$sqli = $base->db->getInsertSQL($rs, $rec_mcf);
							#echo $sqli . '<br>';
							if($ok) $ok = $base->dbQuery($sqli);
							else break;
							
							# HAPUS MCU PASIEN PERUSAHAAN
							$sqli = "DELETE FROM mcu_pasien_perusahaan WHERE mpapid = $mpapid";
							if($ok) $ok = $base->dbQuery($sqli);
							else break;	
      			}
      		}
      	}
      }
		}


		if($cek && is_array($cek)) foreach($cek as $k => $v) {

			$ada = $base->dbGetOne("SELECT mpapid FROM mcu_pasien_perusahaan WHERE mpapid = ".$v);
			if ($ada) {
				$sq1 = "SELECT a.mpapid, a.title, a.name_real, a.gender as sex, a.birth_place, a.date_birth, a.addr_str1, a.ph_code, a.ph_nr, a.mobile_nr,
											a.mpid, a.doc_id, b.coaid, b.tarif, a.mcfid, b.paket_name ,a.nik, a.divisi, a.bagian,a.pic,a.divisi,a.departmen
                                              ,a.pid --,a.pic
							FROM mcu_pasien_perusahaan a, mcu_paket b
							WHERE a.mpid = b.mpid AND a.mpapid = $v";
			$r1 = $base->dbQuery($sq1);

			//echo $r1->fields['mpid'];
			
			// MASUKKAN DATA PASIEN
			/*$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;						
			
			$rec1['pid'] = $seqpid;
			$rec1['title'] = $r1->fields['title'];
			$rec1['name_real'] = $r1->fields['name_real'];
			$rec1['sex'] = $r1->fields['sex'];
			$rec1['birth_place'] = $r1->fields['birth_place'];
			$rec1['date_birth'] = $r1->fields['date_birth'];
			$rec1['addr_str1'] = $r1->fields['addr_str1'];
			$rec1['ph_code'] = $r1->fields['ph_code'];
			$rec1['ph_nr'] = $r1->fields['ph_nr'];
			$rec1['mobile_nr'] = $r1->fields['mobile_nr'];
			
			$sql = "SELECT * FROM person where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec1);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;*/
			
			// MASUKKAN DATA REGISTRASI
             #$rec2['pid'] = 0;
             $rec2['pid'] = $r1->fields['pid'];
             $rec2['doctor_id'] = $r1->fields['doc_id'];
             $rec2['is_inpatient'] = 'f';
             $rec2['is_icu'] = 'f';
             $rec2['is_discharged'] = 'f';
             $rec2['is_in_dept'] = 'f';
             $rec2['reg_date'] =  $now;
             $rec2['create_time'] = $rec2['modify_time'] = $now;
             $rec2['create_id'] = $rec2['modify_id'] = $create;
             $rec2['is_perjanjian'] = 'f';
             $rec2['current_dept_nr'] = $did;
             $rec2['ifirm_id'] = $ifirm_id;
             $rec2['nama_bebas'] = $r1->fields['name_real'];
             $rec2['alamat_bebas'] = $r1->fields['addr_str1'];
             $rec2['nopeg']=$r1->fields['nik'];
             $rec2['subgroup']=$r1->fields['divisi'];
             $rec2['bagian']=$r1->fields['bagian'];
             $rec2['sex_bebas'] = $r1->fields['sex'];
             $rec2['lahir_bebas'] = $r1->fields['date_birth'];
             $rec2['birth_place_bebas'] = $r1->fields['birth_place'];
             $rec2['ph_code_bebas'] = $r1->fields['ph_code'];
             $rec2['ph_nr_bebas']= $r1->fields['ph_nr'];
             $rec2['mobile_nr_bebas'] = $r1->fields['mobile_nr'];
             $rec2['divisi'] = $r1->fields['divisi'];
             $rec2['pic'] = $r1->fields['pic'];
             $rec2['departmen'] = $r1->fields['departmen'];
             $rec2['title_bebas'] = $r1->fields['title'];
             //$rec2['pic'] = $r1->fields['pic'];

			
			$sql = "SELECT * FROM regpatient where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec2);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			// MASUKKAN DATA MCU PASIEN
			$sqlcurr = "SELECT currval('regpatient_regpid_seq'::text)";
			$regpidcurr = $base->dbGetOne($sqlcurr);
			
			$rec3['regpid'] = $regpidcurr;
			$rec3['mpid']   = $r1->fields['mpid'];
			$rec3['doc_id'] = $r1->fields['doc_id'];
			$rec3['create_id'] = $rec3 ['modify_id'] = $create;
			
			$sql = "SELECT * FROM mcu_pasien where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec3);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = ".$r1->fields['mpid']." AND fgid = ".$fgid);		
			$tarif_mcu_pengurang = 0;
		
			// MASUKKAN DETAIL MCU
			$sqlcurr = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
			$newmpaid = $base->dbGetOne($sqlcurr);
			
			$sqd = "SELECT a.doctor_id, b.*
					FROM mcu_pasien_perusahaan_detail a, 
							mcu_paket_d b
					WHERE a.mpdid = b.mpdid AND a.mpapid = $v";			
			$rpd = $base->dbQuery($sqd);			
			if(!$rpd->EOF) while(!$rpd->EOF) {
				
				if($rpd->fields['mmid']==-1) { # Laboratorium
					$lab = true;
					$rec_lab_order['create_id']=$rec_lab_order['modify_id']=$create;
					$rec_lab_order['doctor_id']= $r1->fields['doc_id'];
					$rec_lab_order['tester_id']= $rpd->fields['doctor_id'];
					$rec_lab_order['regpid'] = $regpidcurr;				
					$rec_lab_order['hcid'] = 0; # outpatient
					$rec_lab_order['mpaid'] = $newmpaid; 		
					
					$sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
					$res =& $base->dbQuery($sql);
					
					$sqli = $base->db->getInsertSQL($res, $rec_lab_order);
					if($ok) $ok = $base->dbquery($sqli);
					else break;
					
					if($ok)
					{
						// Gets next insert id (locid) for laboratory_order_chem table).
						$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
						$newlocid = $base->dbGetOne($sql);
					}
					
					// {{{ insert into lab_order_chem_detail
					// Build insert SQL command for table lab_order_chem_detail.
					$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
					
					$sqd = "select a.mplid, a.lpid, a.tarif, a.kso, a.cost_jp from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
					$rd = $base->dbquery($sqd);
					
					$j=0;
					$no_urut_lab=1;//add icep 19-08-2014
					while(!$rd->EOF) {
						$rec_lab_order_d[$j]['lpid']=$rd->fields['lpid'];
						$rec_lab_order_d[$j]['harga_rujukan']=$rd->fields['tarif'];
						$rec_lab_order_d[$j]['is_mcu']='t';
						$rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$create;					
						$rec_lab_order_d[$j]['locid'] = $newlocid;
						$rec_lab_order_d[$j]['is_bill'] = 't';
						$rec_lab_order_d[$j]['mpaid'] = $newmpaid;
						$rec_lab_order_d[$j]['id_parent'] = 1;

						//add icep 20-08-2014, ada no_urut
                        			$rec_lab_order_d[$j]['no_urut'] = $no_urut_lab;
						
						if(is_array($is_cancel) && $is_cancel[$rpd->fields['mmid']][$rd->fields['lpid']]=='t') 
						{
							$rec_lab_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']];
							$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']]/100) * $rec_lab_order_d[$j]['harga_rujukan']);
						} else {
							$tarif_mcu_pengurang += 0;
						}
						
						$sqli = $base->db->getInsertSQL($res,$rec_lab_order_d[$j]);                
						if($ok) $ok = $base->dbquery($sqli);
						else break;
						
						//ini untuk anak2 nya
						if($rec_lab_order_d[$j]['lpid'] != '')
						{
							$sql_child = "select * from laboratory_param_detail a, laboratory_param b 
											where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$j]['lpid'];
							$rs_child = $base->dbquery($sql_child);
							while(!$rs_child->EOF)
							{
								//add icep 20-08-2014, ada no_urut
								$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,no_urut,id_parent) 
												 VALUES($newlocid,".$rec_lab_order_d[$j]['lpid'].",".$rs_child->fields['lpid'].",
																".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false,".$newmpaid.",".$no_urut_lab.",2)";
								if($ok) $ok = $base->dbquery($sqli);
								else break;

								$sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_child->fields['lpid']." ORDER BY a.lpid_urut";
								$rs_sub = $base->dbquery($sql_sub); 

								while(!$rs_sub->EOF)
								{
									$sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_sub->fields['lpid']." ORDER BY a.lpid_urut";
									$rs_sub_sub = $base->dbquery($sql_sub_sub);
									
									$nreff_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
									$nilai_normal_sub = $nreff_sub[2];
									
									$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
											 VALUES($newlocid,".$rs_child->fields['lpid'].",".$rs_sub->fields['lpid'].",'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub."',".($j+1).",3)";
									if($ok) $ok = $base->dbquery($sqli);
									else break;
									
									while(!$rs_sub_sub->EOF)
									{
										$nreff_sub_sub = explode('::',$this->_get_nilai_normal2($base,$regpidcurr,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
										$nilai_normal_sub_sub = $nreff_sub_sub[2];
										
										$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,is_mcu,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,nnormal,no_urut,id_parent) 
												VALUES($newlocid,".$rs_sub->fields['lpid'].",".$rs_sub_sub->fields['lpid'].",'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,'false',false,".$newmpaid.",'".$nilai_normal_sub_sub."',".($j+1).",4)";
										if($ok) $ok = $base->dbquery($sqli);
										else break;
										$rs_sub_sub->movenext();
									}
									$rs_sub->movenext(); 
								}
								
								$rs_child->moveNext();
							}
						}

						$salesrs = $rd->fields['tarif'] - $rd->fields['kso'];
						$sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
						VALUES (".$newmpaid.", ".$rd->fields['mplid'].", 0, '".((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['lpid']]=='t') ? 't' : 'f')."','".$salesrs."', '".$rd->fields['cost_jp']."')";
						if($ok) $ok = $base->dbquery($sqli);
						else break;
						
						$j++;
						$rd->moveNext();
						$no_urut_lab++;//add icep 19-08-2014
					}		
					
					//insert into note_patient
					$note['locid'] = $newlocid;
					$note['regpid'] = $regpidcurr;
					$note['pid'] = 0;
					$note['src'] = 'laboratorium';
					$note['description'] = 'Order Laboratorium';
					$note['create_id'] = $note['modify_id'] = $create;
					
					$cek_ada_konfirmasi = 't' ;//$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'lab_confirm_rajal_firm'");		
					if($cek_ada_konfirmasi == 't') { # AUTO CONFIRM
						$recConfirm['is_valid'] = 't';
						$recConfirm['tgl_konfirm'] = 'NOW()';
						$recConfirm['konfirm_id'] = $_SESSION['userdata']->pid;
						$sql = "select * from laboratory_order_chem where locid = $newlocid";
						$rslab = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rslab,$recConfirm);	
						if($ok) $ok = $base->dbquery($sqli);

						//KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA
						if($ok){
							$ok = $base->dbquery($sqli);
							$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
							if($sysmex_mode == 't')
							{
								$wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
							}
						} 
						//KALAU ADA CASE GAGAL INPUT DAN DOUBLE ORDER LAB SYSMEX PAKAI KODINGAN INI YA
						
						$note['is_closed'] = 't';
					}	else {
						$note['is_closed'] = 'f';
					}	
					
					$sql = "select * from note_patient where 1=2";
					$rslab  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rslab,$note);
					if($ok) $ok = $base->dbquery($sqli);
									
				} elseif($rpd->fields['mmid']==-2) { # Radiologi
					$rad=true;
					$rec_rad_order['create_id']=$rec_rad_order['modify_id']=$create;
					$rec_rad_order['perujuk_id']=$r1->fields['doc_id'];
					$rec_rad_order['regpid'] = $regpidcurr;
					$rec_rad_order['mpaid'] = $newmpaid;
					$rec_rad_order['tester_id']= $rpd->fields['doctor_id'];
					
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($res, $rec_rad_order);              
					if($ok) $ok = $base->dbquery($sqli);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromid = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$sqd = "select a.mplid, a.rsid, a.tarif, a.kso, a.cost_jp from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
					$rd = $base->dbquery($sqd);

					//B:konsep_nomor_rad
					$sql_jml = "SELECT a.rgrid,COALESCE(b.jml,0) as jml_order, COALESCE(b.nopem,0) as no_periksa
								FROM radiologi_setup a
			                    LEFT JOIN (
			                      SELECT b.rgrid,COUNT(b.rgrid) as jml, /*MAX(a.no_pemeriksaan)*/ 0 as nopem FROM radiologi_order a
						JOIN radiologi_setup b ON (a.rsid = b.rsid)
						WHERE DATE_PART('year', a.tgl_order) = DATE_PART('year', NOW())
			                        GROUP BY b.rgrid
			                    ) b ON (a.rgrid = b.rgrid)
			                    GROUP BY a.rgrid,COALESCE(b.jml,0), COALESCE(b.nopem,0)
			                    ORDER BY a.rgrid";
			        	$rs_jml = $base->dbQuery($sql_jml);

			        	$urutan = array();
			        	while (!$rs_jml->EOF)
			        	{
			          		$urutan[$rs_jml->fields['rgrid']] = $rs_jml->fields['no_periksa'];
			        	  	$rs_jml->MoveNext();
				        }
					//E:konsep_nomor_rad
					
					$j=0;
					while(!$rd->EOF) {
						$cek_group = $base->dbGetOne("SELECT y.rgrid FROM radiologi_setup y WHERE y.rsid=".$rd->fields['rsid']);
				        	$urutan[$cek_group] = ($urutan[$cek_group]==0) ? 1 : $urutan[$cek_group]+1;

						$rec_rad_order_d[$j]['rsid']=$rd->fields['rsid'];
						$rec_rad_order_d[$j]['tarif']=$rd->fields['tarif'];
						$rec_rad_order_d[$j]['is_mcu']='t';
						$rec_rad_order_d[$j]['tester_id']= $rpd->fields['doctor_id'];
						$rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$create;
						$rec_rad_order_d[$j]['romid'] = $newromid;
						$rec_rad_order_d[$j]['regpid'] = $regpidcurr;
						$rec_rad_order_d[$j]['hcid']=0;
						$rec_rad_order_d[$j]['mpaid']=$newmpaid;
						$rec_rad_order_d[$j]['no_pemeriksaan'] = $urutan[$cek_group]; //konsep_nomor_rad

						if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') {
							$rec_rad_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']];
							$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']]/100) * $rec_rad_order_d[$j]['tarif']);
						} else {
							$tarif_mcu_pengurang += 0;
						}
						
						$sqli = $base->db->getInsertSQL($res,$rec_rad_order_d[$j]);
						if($ok) $ok = $base->dbquery($sqli);
						else break;

						$salesrs = $rd->fields['tarif'] - $rd->fields['kso'];
						$sqli = "INSERT INTO mcu_pasien_list (mpaid, mplid, persentase_pengurang_tarif, is_cancel,sales_rs, cost_jp) 
						VALUES (".$newmpaid.", ".$rd->fields['mplid'].", 0, '".((is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') ? 't' : 'f')."','".$salesrs."', '".$rd->fields['cost_jp']."')";
						if($ok) $ok = $base->dbquery($sqli);
						else break;
						
						$j++;
						$rd->moveNext();
					}
					
					# Di pakai jika tidak ada konfirmasi di bagian radiologi
					$cek_ada_konfirmasi = 't';//$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rad_confirm_rajal_firm'");
					if($cek_ada_konfirmasi == 't') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromid";
						$rsrad = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rsrad,$recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = 0;
					$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $regpidcurr;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rsrad  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rsrad, $data);
					if($ok) $ok = $base->dbQuery($sqli);
					
				} else { # equipment & treatment				
					if($is_cancel[$rpd->fields['mmid']]=='t') {
						$rec_mcu_dok[$i]['persentase_pengurang_tarif'] = $persentase_potongan[$rpd->fields['mmid']];
						$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']]/100) * $rpd->fields['tarif']);
					} else {
						$tarif_mcu_pengurang += 0;
					}
					
					$rec_mcu_dok[$i]['mpdid']=$rpd->fields['mpdid'];
					$rec_mcu_dok[$i]['doctor_id'] = $rpd->fields['doctor_id'] == '0' || $rpd->fields['doctor_id'] == '' ? 1 : $rpd->fields['doctor_id'];
					$rec_mcu_dok[$i]['create_id'] = $rec_mcu_dok[$i]['modify_id'] = $create;
					$rec_mcu_dok[$i]['regpid']=$regpidcurr;
					$rec_mcu_dok[$i]['mpaid']=$newmpaid;
					
					//{{{ insert into mcu_dokter
					$sql="SELECT * FROM mcu_dokter WHERE 1=2";   
					$rsdet=$base->dbquery($sql);
					
					$sql = $base->db->getInsertSQL($rsdet, $rec_mcu_dok[$i]);
					if($ok) $ok = $base->dbquery($sql);
				}
			
				$rpd->moveNext();
			
			}

			// MASUKKAN KE BILL 
			$rec_bpr['regpid'] 			= $regpidcurr;
			$rec_bpr['bphid'] 			= 32;
			$rec_bpr['bill_id'] 		= $newmpaid;
			$rec_bpr['base_id'] 		= $r1->fields['mpid'];
			$rec_bpr['amount'] 			= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['real_amount'] 	= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['sales_rs'] 		= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['sales_rs_orig'] 	= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['numcount'] 		= 1;
			$rec_bpr['description'] 	= $r1->fields['paket_name']."(MCU)";
			$rec_bpr['modify_id'] 		= $_SESSION['userdata']->pid;
			$rec_bpr['create_id'] 		= $_SESSION['userdata']->pid;
			$rec_bpr['paket_id'] 		= $r1->fields['mpid'];
			
			# Account
			$coaid_header = $r1->fields['coaid'];
			$rec_bpr['coaid'] = $coaid_header;
			$rec_bpr['coaid'] = $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 27");

			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs_bpr = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs_bpr,$rec_bpr);
			#echo $sqli . '<br>';
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			$rec_mcf['mcfid'] = $r1->fields['mcfid'];
			$rec_mcf['regpid'] = $regpidcurr;
			$sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs, $rec_mcf);
			#echo $sqli . '<br>';
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			# HAPUS MCU PASIEN PERUSAHAAN
			$sqli = "DELETE FROM mcu_pasien_perusahaan WHERE mpapid = $v";
			if($ok) $ok = $base->dbQuery($sqli);
			else break;	
			}else{

			}
		}
		
		if (!$ok || $base->db->debug){
				$errmsg = $base->db->errorMsg();				
				$base->db->rollbackTrans();
				die('ERROR: ' . $errmsg);
		} else {
				$base->db->commitTrans();
		}
		#$base->kcfg['soft_error'] = false;
		
		die('<script language="javascript">
						window.location.replace(\'?mod=patient_mcu_firm&mcfid='.$mcfid.'&ifirm_id='.$ifirm_id.'&yy='.$yy.'&mm='.$mm.'&dd='.$dd.'\');
					</script>');
	}

	function sub_mcu_firm_update_regpatient_20210408($base)
	{
//		if($this->S['userdata']->pid==1) $base->db->debug = true; # DEBUG   	
		$mcfid = $this->get_var('mcfid');
		$ifirm_id = $this->get_var('ifirm_id');
		$cek = $this->get_var('cek');
		$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), $m, $d, $y));
		$now = date('Y-m-d H:i:s');
		$create=$_SESSION['userdata']->pid;
		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();		
		$ok = true;
		if($cek && is_array($cek)) foreach($cek as $k => $v) {
			
			$sq1 = "SELECT a.mpapid, a.title, a.name_real, a.gender as sex, a.birth_place, a.date_birth, a.addr_str1, a.ph_code, a.ph_nr, a.mobile_nr,
											a.mpid, a.doc_id, b.coaid, b.tarif, a.mcfid, b.paket_name ,a.nik, a.divisi, a.bagian
                                              ,a.pid
							FROM mcu_pasien_perusahaan a, mcu_paket b
							WHERE a.mpid = b.mpid AND a.mpapid = $v";
			$r1 = $base->dbQuery($sq1);
			
			// MASUKKAN DATA PASIEN
			/*$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;						
			
			$rec1['pid'] = $seqpid;
			$rec1['title'] = $r1->fields['title'];
			$rec1['name_real'] = $r1->fields['name_real'];
			$rec1['sex'] = $r1->fields['sex'];
			$rec1['birth_place'] = $r1->fields['birth_place'];
			$rec1['date_birth'] = $r1->fields['date_birth'];
			$rec1['addr_str1'] = $r1->fields['addr_str1'];
			$rec1['ph_code'] = $r1->fields['ph_code'];
			$rec1['ph_nr'] = $r1->fields['ph_nr'];
			$rec1['mobile_nr'] = $r1->fields['mobile_nr'];
			
			$sql = "SELECT * FROM person where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec1);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;*/
			
			// MASUKKAN DATA REGISTRASI
			#$rec2['pid'] = 0;
	    
	     $cek_pid = $base->dbGetOne("SELECT pid FROM person WHERE pid = ".$r1->fields['pid']);
	     if(!$cek_pid && $r1->fields['pid'] <> 0)		{die('<script language="javascript">
                                                                alert(\'Data RM tidak terdaftar\');
                                                                window.history.back();
                                                        </script>');}
             $rec2['pid'] = $r1->fields['pid'];
             $rec2['doctor_id'] = $r1->fields['doc_id'];
             $rec2['is_inpatient'] = 'f';
             $rec2['is_icu'] = 'f';
             $rec2['is_discharged'] = 'f';
             $rec2['is_in_dept'] = 'f';
             $rec2['reg_date'] =  $now;
             $rec2['create_time'] = $rec2['modify_time'] = $now;
             $rec2['create_id'] = $rec2['modify_id'] = $create;
             $rec2['is_perjanjian'] = 'f';
             $rec2['current_dept_nr'] = $did;
             $rec2['ifirm_id'] = $ifirm_id;
             $rec2['nama_bebas'] = $r1->fields['name_real'];
             $rec2['alamat_bebas'] = $r1->fields['addr_str1'];
             $rec2['nopeg']=$r1->fields['nik'];
             $rec2['subgroup']=$r1->fields['divisi'];
             $rec2['bagian']=$r1->fields['bagian'];
             $rec2['sex_bebas'] = $r1->fields['sex'];
             $rec2['lahir_bebas'] = $r1->fields['date_birth'];
             $rec2['birth_place_bebas'] = $r1->fields['birth_place'];
             $rec2['ph_code_bebas'] = $r1->fields['ph_code'];
             $rec2['ph_nr_bebas']= $r1->fields['ph_nr'];
             $rec2['mobile_nr_bebas'] = $r1->fields['mobile_nr'];

			
			$sql = "SELECT * FROM regpatient where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec2);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			// MASUKKAN DATA MCU PASIEN
			$sqlcurr = "SELECT currval('regpatient_regpid_seq'::text)";
			$regpidcurr = $base->dbGetOne($sqlcurr);
			
			$rec3['regpid'] = $regpidcurr;
			$rec3['mpid']   = $r1->fields['mpid'];
			$rec3['doc_id'] = $r1->fields['doc_id'];
			$rec3['create_id'] = $rec3 ['modify_id'] = $create;
			
			$sql = "SELECT * FROM mcu_pasien where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec3);
			
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			$fgid = $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = ".$r1->fields['mpid']." AND fgid = ".$fgid);		
			$tarif_mcu_pengurang = 0;
		
			// MASUKKAN DETAIL MCU
			$sqlcurr = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
			$newmpaid = $base->dbGetOne($sqlcurr);
			
			$sqd = "SELECT a.doctor_id, b.*
					FROM mcu_pasien_perusahaan_detail a, 
							mcu_paket_d b
					WHERE a.mpdid = b.mpdid AND a.mpapid = $v";			
			$rpd = $base->dbQuery($sqd);			
			if(!$rpd->EOF) while(!$rpd->EOF) {
				
				if($rpd->fields['mmid']==-1) { # Laboratorium
					$lab = true;
					$rec_lab_order['create_id']=$rec_lab_order['modify_id']=$create;
					$rec_lab_order['doctor_id']= $r1->fields['doc_id'];
					$rec_lab_order['tester_id']= $rpd->fields['doctor_id'];
					$rec_lab_order['regpid'] = $regpidcurr;				
					$rec_lab_order['hcid'] = 0; # outpatient
					$rec_lab_order['mpaid'] = $newmpaid; 		
					
					$sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
					$res =& $base->dbQuery($sql);
					
					$sqli = $base->db->getInsertSQL($res, $rec_lab_order);
					if($ok) $ok = $base->dbquery($sqli);
					else break;
					
					if($ok)
					{
						// Gets next insert id (locid) for laboratory_order_chem table).
						$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
						$newlocid = $base->dbGetOne($sql);
					}
					
					// {{{ insert into lab_order_chem_detail
					// Build insert SQL command for table lab_order_chem_detail.
					$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
					
					$sqd = "select a.lpid, a.tarif from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
					$rd = $base->dbquery($sqd);
					
					$j=0;
					$no_urut_lab=1;//add icep 19-08-2014
					while(!$rd->EOF) {
						$rec_lab_order_d[$j]['lpid']=$rd->fields['lpid'];
						$rec_lab_order_d[$j]['harga_rujukan']=$rd->fields['tarif'];
						$rec_lab_order_d[$j]['is_mcu']='t';
						$rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$create;					
						$rec_lab_order_d[$j]['locid'] = $newlocid;
						$rec_lab_order_d[$j]['is_bill'] = 't';
						$rec_lab_order_d[$j]['mpaid'] = $newmpaid;
						//add icep 20-08-2014, ada no_urut
                        			$rec_lab_order_d[$j]['no_urut'] = $no_urut_lab;
						
						if(is_array($is_cancel) && $is_cancel[$rpd->fields['mmid']][$rd->fields['lpid']]=='t') 
						{
							$rec_lab_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']];
							$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['lpid']]/100) * $rec_lab_order_d[$j]['harga_rujukan']);
						} else {
							$tarif_mcu_pengurang += 0;
						}
						
						$sqli = $base->db->getInsertSQL($res,$rec_lab_order_d[$j]);                
						if($ok) $ok = $base->dbquery($sqli);
						else break;
						
						//ini untuk anak2 nya
						if($rec_lab_order_d[$j]['lpid'] != '')
						{
							$sql_child = "select * from laboratory_param_detail a, laboratory_param b 
											where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$j]['lpid'];
							$rs_child = $base->dbquery($sql_child);
							while(!$rs_child->EOF)
							{
								//add icep 20-08-2014, ada no_urut
								$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid,no_urut) 
												 VALUES($newlocid,".$rec_lab_order_d[$j]['lpid'].",".$rs_child->fields['lpid'].",
																".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false,".$newmpaid.",".$no_urut_lab.")";
								if($ok) $ok = $base->dbquery($sqli);
								else break;
								
								$rs_child->moveNext();
							}
						}
						
						$j++;
						$rd->moveNext();
						$no_urut_lab++;//add icep 19-08-2014
					}		
					
					//insert into note_patient
					$note['locid'] = $newlocid;
					$note['regpid'] = $regpidcurr;
					$note['pid'] = 0;
					$note['src'] = 'laboratorium';
					$note['description'] = 'Order Laboratorium';
					$note['create_id'] = $note['modify_id'] = $create;
					
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'");		
					if($cek_ada_konfirmasi == 'f') { # AUTO CONFIRM
						$recConfirm['is_valid'] = 't';
						$sql = "select * from laboratory_order_chem where locid = $newlocid";
						$rslab = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rslab,$recConfirm);	
						if($ok) $ok = $base->dbquery($sqli);
						
						$note['is_closed'] = 't';
					}	else {
						$note['is_closed'] = 'f';
					}	
					
					$sql = "select * from note_patient where 1=2";
					$rslab  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rslab,$note);
					if($ok) $ok = $base->dbquery($sqli);
									
				} elseif($rpd->fields['mmid']==-2) { # Radiologi
					$rad=true;
					$rec_rad_order['create_id']=$rec_rad_order['modify_id']=$create;
					$rec_rad_order['perujuk_id']=$r1->fields['doc_id'];
					$rec_rad_order['regpid'] = $regpidcurr;
					$rec_rad_order['mpaid'] = $newmpaid;
					$rec_rad_order['tester_id']= $rpd->fields['doctor_id'];
					
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($res, $rec_rad_order);              
					if($ok) $ok = $base->dbquery($sqli);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromid = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$sqd = "select a.rsid, a.tarif from mcu_paket_list a where a.mpdid=".$rpd->fields['mpdid'];
					$rd = $base->dbquery($sqd);
					
					$j=0;
					while(!$rd->EOF) {
						$rec_rad_order_d[$j]['rsid']=$rd->fields['rsid'];
						$rec_rad_order_d[$j]['tarif']=$rd->fields['tarif'];
						$rec_rad_order_d[$j]['is_mcu']='t';
						$rec_rad_order_d[$j]['tester_id']= $rpd->fields['doctor_id'];
						$rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$create;
						$rec_rad_order_d[$j]['romid'] = $newromid;
						$rec_rad_order_d[$j]['regpid'] = $regpidcurr;
						$rec_rad_order_d[$j]['hcid']=0;
						$rec_rad_order_d[$j]['mpaid']=$newmpaid;
						
						if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]=='t') {
							$rec_rad_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']];
							$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']][$rd->fields['rsid']]/100) * $rec_rad_order_d[$j]['tarif']);
						} else {
							$tarif_mcu_pengurang += 0;
						}
						
						$sqli = $base->db->getInsertSQL($res,$rec_rad_order_d[$j]);
						if($ok) $ok = $base->dbquery($sqli);
						else break;
						
						$j++;
						$rd->moveNext();
					}
					
					# Di pakai jika tidak ada konfirmasi di bagian radiologi
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
					if($cek_ada_konfirmasi == 'f') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromid";
						$rsrad = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rsrad,$recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = 0;
					$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $regpidcurr;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rsrad  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rsrad, $data);
					if($ok) $ok = $base->dbQuery($sqli);
					
				} else { # equipment & treatment				
					if($is_cancel[$rpd->fields['mmid']]=='t') {
						$rec_mcu_dok[$i]['persentase_pengurang_tarif'] = $persentase_potongan[$rpd->fields['mmid']];
						$tarif_mcu_pengurang += (($persentase_potongan[$rpd->fields['mmid']]/100) * $rpd->fields['tarif']);
					} else {
						$tarif_mcu_pengurang += 0;
					}
					
					$rec_mcu_dok[$i]['mpdid']=$rpd->fields['mpdid'];
					$rec_mcu_dok[$i]['doctor_id'] = ($rpd->fields['doctor_id'] == '') ? 1 : $rpd->fields['doctor_id'];
					$rec_mcu_dok[$i]['create_id'] = $rec_mcu_dok[$i]['modify_id'] = $create;
					$rec_mcu_dok[$i]['regpid']=$regpidcurr;
					$rec_mcu_dok[$i]['mpaid']=$newmpaid;
					
					//{{{ insert into mcu_dokter
					$sql="SELECT * FROM mcu_dokter WHERE 1=2";   
					$rsdet=$base->dbquery($sql);
					
					$sql = $base->db->getInsertSQL($rsdet, $rec_mcu_dok[$i]);
					if($ok) $ok = $base->dbquery($sql);
				}
			
				$rpd->moveNext();
			
			}

			// MASUKKAN KE BILL 
			$rec_bpr['regpid'] 			= $regpidcurr;
			$rec_bpr['bphid'] 			= 32;
			$rec_bpr['bill_id'] 		= $newmpaid;
			$rec_bpr['base_id'] 		= $r1->fields['mpid'];
			$rec_bpr['amount'] 			= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['real_amount'] 	= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['sales_rs'] 		= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['sales_rs_orig'] 	= $tarif_mcu - $tarif_mcu_pengurang;
			$rec_bpr['numcount'] 		= 1;
			$rec_bpr['description'] 	= $r1->fields['paket_name']."(MCU)";
			$rec_bpr['modify_id'] 		= $_SESSION['userdata']->pid;
			$rec_bpr['create_id'] 		= $_SESSION['userdata']->pid;
			$rec_bpr['paket_id'] 		= $r1->fields['mpid'];
			
			# Account
			$coaid_header = $r1->fields['coaid'];
			$rec_bpr['coaid'] = $coaid_header;
						
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs_bpr = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs_bpr,$rec_bpr);
			#echo $sqli . '<br>';
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			$rec_mcf['mcfid'] = $r1->fields['mcfid'];
			$rec_mcf['regpid'] = $regpidcurr;
			$sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs, $rec_mcf);
			#echo $sqli . '<br>';
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
			
			# HAPUS MCU PASIEN PERUSAHAAN
			$sqli = "DELETE FROM mcu_pasien_perusahaan WHERE mpapid = $v";
			if($ok) $ok = $base->dbQuery($sqli);
			else break;
		}
		
		if (!$ok || $base->db->debug){
				$errmsg = $base->db->errorMsg();				
				$base->db->rollbackTrans();
				die('ERROR: ' . $errmsg);
		} else {
				$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		die('<script language="javascript">
						window.location.replace(\'?mod=patient_mcu_firm&mcfid='.$mcfid.'&ifirm_id='.$ifirm_id.'&yy='.$yy.'&mm='.$mm.'&dd='.$dd.'\');
					</script>');
	}

	function sub_print_rekap($base)
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('mcu_print_rekap.html');
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$ifirm_id = $this->get_var('ifirm_id');
		$doc_id = $this->get_var('doc_id');
		$mcfid = $this->get_var('mcfid');
		$dd = $this->get_var('dd',date('d'));
		$mm = $this->get_var('mm',date('m'));
		$yy = $this->get_var('yy',date('Y'));
		$reg_date = $yy."-".$mm."-".$dd;
		$dt = new dateparse;
		/*-----------------------------------CONFIGS---------------------------------------*/
		$company =  $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
        $address =  $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'");
        $phone   =  $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'");
  		$fax   =  $base->dbGetOne("SELECT data FROM configs WHERE confname='company_fax'");
        $city    =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $provinsi=  $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'");
   		$tpl->assign(array(
            'VCOMPANY'   => $base->getLang($company),
            'VADDRESS'   => $base->getLang($address),    
            'VPHONE'     => $phone,
			'VFAX'     => $fax,
            'VCITY'      => $city,
            'VPROV'      => $base->getLang($provinsi),   
        ));
	  /*---------------------------------------------------------------------------------*/

		$tpl->assign(array(
			'VTGL_SKR' => $dt->isodate2string(date('Y-m-d')),			
		        ));
		 /*$sql = "SELECT a.*, b.*, c.name_real,AGE(c.date_birth) as umur
				FROM   mcu_pasien a, regpatient b, person c
				WHERE  a.regpid=b.regpid
					   AND b.pid=c.pid
					   AND date(b.reg_date)='".$reg_date."'";*/
					/**SQL dari kang dadan*/
		  $sql	="SELECT  a.ifirm_id, a.mcfid, c.pid ,e.data, c.reg_date
				,(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS name
				,(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS birth
				,AGE(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE d.date_birth END) AS umur,
        c.subgroup as divisi, c.bagian
				FROM    mcu_firm a, mcu_firm_d b, regpatient c, person d, mcu_pasien e
				WHERE   a.mcfid=b.mcfid AND b.regpid=c.regpid  AND a.is_closed='f'
				AND c.pid=d.pid AND e.regpid=b.regpid
				AND a.mcfid=".$mcfid."
				ORDER BY a.mcfid
				";   
		if($ifirm_id != '')	
		{
			$pushn = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$conpers = $base->dbGetOne("SELECT contact_person FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			//$sql .= "  AND b.ifirm_id=".$ifirm_id;
		}
		if($doc_id != '')	
		{
			//$sql .= "  AND a.doc_id=".$doc_id;
			$koor_team = $base->dbGetOne("SELECT nama FROM list_dokter WHERE pid=".$doc_id);
		}
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#CCCCCC"><td colspan="9">Data tidak ditemukan</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)	
		{
			$umur = $rs->fields['umur'];
			$pos = strpos($umur,'years');
			$umur = substr_replace($umur,'th', $pos);
	
			$data = unserialize($rs->fields['data']);
			$rekomendasi = ($data['simpul'][2] == 't') ? 'Recommendable' : 'Not Recommendable';
			
			$tpl->assignDynamic('row',array(
				'VBG'			=> '#FFFFFF',
				'VNO'			=> $no,
				'VNAMA' 		=> $rs->fields['name'],
				'VUSIA'			=> $umur,
        'VDIVISI' => $rs->fields['divisi'],
        'VBAGIAN' => $rs->fields['bagian'],
				'VHMCU'			=> $data['simpul'][0],
				'VANJURAN'		=> $data['simpul'][1],
				'VREKOMENDASI' 	=> $rekomendasi,
			   ));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		$no=$no - 1;
		$angka_romawi = array(
					1	=> I,
					2	=> II,
					3	=> III,
					4	=> IV,
					5	=> V,
					6	=> VI,
					7	=> VII,
					8	=> VIII,
					9	=> IX,
					10	=> X,
					11	=> XI,
					12	=> XII,
		);
		$bulan = date("n");

		$new_bulan = $angka_romawi[$bulan];
		$tpl->assign(array(
			'VPUSHN'	=> $pushn,
			'VPTGJWB'   => $conpers,
			'VJUM'		=> $no,
			'VREG_DATE'	=> $rs->fields['reg_date'],
			'VNM_DOK'	=> $koor_team,
			'KD1' => $new_bulan,	
			'KD2' => date("y"),	
		));

		$this->tpl = $tpl;
	}

	
	function sub_mcu_firm_edit($base){
		$tpl = $base->_get_tpl('mcu_firm_edit.html');
		$mpapid = $this->get_var('mpapid');
		$act = $this->get_var('act');
		$tpl->defineDynamicBlock('mcu_row_mod');
		$mpid = $this->get_var('mpid');
	//	$base->db->debug=true; 
		$sql = "SELECT pid,name_real,gender,date_birth,mpid,mcfid FROM mcu_pasien_perusahaan where mpapid=".$mpapid."";
		$rs  = $base->dbQuery($sql);

		$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM mcu_firm WHERE mcfid = ".$rs->fields['mcfid']);

		$sql_paket = "SELECT a.paket_name, a.mpid
              FROM mcu_paket a
              JOIN mcu_paket_list_firm b ON a.mpid = b.mpid
              WHERE a.is_active='t' AND DATE(NOW()) BETWEEN a.period_from AND a.period_to
                AND b.ifirm_id = ".$ifirm_id."
              ORDER BY UPPER(a.paket_name)";
    $rs_paket = $base->dbquery($sql_paket);
    $paketMCU = $rs_paket->getMenu2('mpid',  $this->get_var('mpid',$rs->fields['mpid']), true, false, 0,'class="textbox" onChange="refresh_by_mpid(this.value);"');

		$tpl->assign(array(
			'MCU_PAKET' => $paketMCU,
			'vpid' => $rs->fields['pid'],
			'vname_real' => $rs->fields['name_real'],
			'vgender' => $rs->fields['gender'],
			'vdate_birth'=> $rs->fields['date_birth'],
			'mpapid' => $mpapid,
		));

		$mpid = $this->get_var('mpid',$rs->fields['mpid']);

		$sql = "SELECT a.mmid,b.doctor_id FROM mcu_paket_d a LEFT JOIN mcu_pasien_perusahaan_detail b ON (a.mpdid = b.mpdid)  WHERE a.mpid=$mpid GROUP BY a.mmid,b.doctor_id ORDER BY (SELECT x.urutan FROM mcu_module x WHERE x.mmid=a.mmid)";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF) {
      $tpl->assign('mcu_mod_row', '');
      $tpl->assign('mcu_mod_check', '');
    }
		 while(!$rs->EOF)
        {
          $mmid = $rs->fields['mmid'];

          $sql = "SELECT module_name FROM mcu_module WHERE mmid=$mmid";
          $module_name = $base->dbgetOne($sql);

          $did = $base->dbGetOne("SELECT did FROM mcu_module WHERE mmid='{$mmid}'");

          $sql_doc = "SELECT DISTINCT a.nama, a.pid
                FROM list_dokter a, doctor_dept b
                WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f'";
          if (!empty($did))$sql_doc .=" AND b.did='{$did}'";
          $sql_doc = "SELECT * FROM ($sql_doc) x ORDER BY UPPER(x.nama)";
          $rs_doc = $base->dbQuery($sql_doc);
          $doclist = $rs_doc->getMenu2('doctor_id['.$mmid.']',$rs->fields['doctor_id'],true, false, 0, 'class="textbox"');

          $sqn = "SELECT is_need_doctor FROM mcu_module WHERE mmid=$mmid";
          $is_need_doctor = $base->dbgetOne($sqn);

          if($is_need_doctor!='t')
          {
            $doclist = '';
          }
          else
          {

          }

          $tpl->assignDynamic('mcu_row_mod', array(
            'MCU_MODULE_NAME'   => $module_name,
            'MCU_MODULE_DOC'    => $doclist,
            'Tidak dilakukan' => $base->getLang('Tidak dilakukan'),
            'mmid'        => $mmid,
            'tdcekcancelnone' => $tdcekcancelnone,
            'arrid'       => '',
            'id'        => 'null',
          ));
          $tpl->parseConcatDynamic('mcu_row_mod');

          $rs->movenext();
        }


		if($act=='edit'){
//			$base->db->debug=true;
			$base->db->beginTrans();
			$name_real = $this->get_var('name_real');
			$pid = str_replace('-','',$this->get_var('pid','0'));
			$gender = $this->get_var('gender');
			$date_birth = $this->get_var('date_birth','1900-01-01');
			$doctor_id = $this->get_var('doctor_id');

			$base->dbQuery("UPDATE mcu_pasien_perusahaan SET pid=".$pid.",name_real='".$name_real."',gender='".$gender."',date_birth='".$date_birth."',mpid = $mpid where mpapid = ".$mpapid."");

			$del = $base->dbQuery("DELETE FROM mcu_pasien_perusahaan_detail WHERE mpapid = ".$mpapid);

			$mpapid_curr = $mpapid;
      $sqp = "SELECT b.mpdid, b.mmid
                FROM mcu_paket a, mcu_paket_d b
                WHERE a.mpid = $mpid AND a.mpid = b.mpid
                ORDER BY b.mmid";
      $rp = $base->dbQuery($sqp);
      if(!$rp->EOF) while(!$rp->EOF) {

            $rec3['doctor_id'] = $doctor_id[$rp->fields['mmid']];
            $rec3['mpdid'] = $rp->fields['mpdid'];
            $rec3['mpapid'] = $mpapid_curr;

            $sql = "SELECT * FROM mcu_pasien_perusahaan_detail WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getInsertSql($rs, $rec3);
            #echo $sqli . '<br>';
            $ok = $base->dbQuery($sqli);

            $rp->moveNext();
      }

			 if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }

			if(!$ok) {
        $base->db->rollBackTrans();
        $alert = "<script>alert('Gagal disimpan.');window.close();</script>";
        die($alert);
      } else {
        $base->db->commitTrans();
        $alert = "<script>alert('Berhasil disimpan.');window.close();</script>";
				die($alert);
      }

			

			die("<script>window.opener.location.reload();window.close();</script>");
		}

		$this->tpl = $tpl;
	}
			

}
?>
