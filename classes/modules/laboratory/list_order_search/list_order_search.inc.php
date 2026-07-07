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
	function sub_laboratorium_list_order_search ($base) /*{{{*/
	{
	//	if($this->S['userdata']->pid==1) $base->db->debug = true;

		$tpl = $base->_get_tpl('laboratory_list_order_search.html');

		$status_bill = $this->get_var('status_bill', 'x');
		$is_inp = $this->get_var('is_inp');

		$sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
				SELECT 'Lunas' AS name, 't' AS id UNION
				SELECT 'Belum Lunas'  AS name, 'f' AS id
				ORDER BY id DESC";
		$rssb = $base->dbQuery($sqlsb);
		$cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

		$sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
				SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
				SELECT 'MCU'  AS name, 'm' AS id UNION
				SELECT 'IGD'  AS name, 'z' AS id
				ORDER BY name";
		$rstp = $base->dbQuery($sqltp);
		$cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

		$ifirm_id = $this->get_var('ifirm_id');
		$rs_f = $base->dbQuery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name");
		$cbfirm = $rs_f->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');
		$tpl->assign('CBFIRM', $cbfirm);

		// static
		$tpl->assign(array(
			'TITLE' 			=> $base->getLang('Pencarian Data Laboratorium'),
			'CARI_RM' 			=> $base->getLang('No.Rekam Medis'),
			'VCARI_RM' 			=> $this->Q['nm_rm'],
			'CARI_LOCID' 		=> $base->getLang('No.Order'),
			'VCARI_LOCID' 		=> $this->Q['locid'],
			'NOREG'		 		=> $base->getLang('No.Reg.'),
			'VNOREG' 			=> $this->Q['no_reg'],
			'CARI_NAMA' 		=> $base->getLang('Nama Pasien'),
			'CARI_PEMERIKSAAN' 	=> $base->getLang('Nama Pemeriksaan'),
			'VCARI_NAMA' 		=> $this->Q['name_real'],
			'VCARI_PEMERIKSAAN'	=> $this->Q['nama_pemeriksaan'],
			'DARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
			'VSCARI_TANGGAL'	=> $this->get_var('stanggal_order', date('d-m-Y',strtotime('-1 week'))),
			'SAMPAI_TANGGAL'	=> $base->getLang('s/d', date('d-m-Y')),
			'VECARI_TANGGAL'	=> $this->get_var('etanggal_order', date('d-m-Y')),
			'HIDDEN' 			=> "<input type=\"hidden\" name=\"mod\" value=\"laboratory_list_order_search_result\" />",
			'CBSTATBILL'		=> $cbstatbill,
			'TYPE_REG'			=> $base->getLang('Jenis Registrasi'),
			'CBTYPE_REG'		=> $cbtypereg,
			'FIND' 				=> $base->getLang('Cari'),
			'VJPID'                         => $this->get_var('jpid', '', 'txt')
		));

		$this->tpl = $tpl;
	} /*}}}*/

function  sub_laboratorium_list_order_search_result_yahya($base)/*{{{*/
{
	//$base->db->debug=true;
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
				a.finish_date as status, a.is_finished,b.nama_bebas,b.pid,c.name_real,
				a.status, d.name_real as user_order
			   FROM laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,regpatient b,person c
			   WHERE a.regpid=b.regpid AND b.pid=c.pid AND DATE(a.order_date) BETWEEN '2011-09-18' AND '2011-09-18'";
	
	if ($pid != '')$sql .= " AND c.pid = '{$pid}'";
	if ($locid != '')$sql .= " AND a.locid = '{$locid}'";
	if ($name_real != '')$sql .= " AND (LOWER(c.name_real) LIKE '%%{$name_real}%%')";
	if($pid == '0') $pid = '';
	if($locid == '0') $locid = '';
	
	//sql untuk cek not in yg ga ada resultnya --- Erik
	$sqlnotin = $sql;
	$rsnotin = $base->DbQuery($sqlnotin);
	$addnotin = '';
	if(!$rsnotin->EOF)
	{
		$addnotin = " AND a.locid NOT IN (";
		$ketemunotin = 0;
		while(!$rsnotin->EOF)
		{
			$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
			if($sysmex_mode == 't')
			{
				$pdf_hrefnotin = $this->_get_sysmex_file($rsnotin->fields['pid'], $rsnotin->fields['locid']);
			}
			//difilter hanya yg ada hasilnya aja
			if($pdf_hrefnotin == ""){
				$ketemunotin++;
				$addnotin .= $rsnotin->fields['locid'];
				$addnotin .= ",";
				$rsnotin->moveNext();
			}else{
				$rsnotin->moveNext();
			}
		}
		$addnotin = rtrim($addnotin, ",");
		$addnotin .= ") ";
		if($ketemunotin==0) $addnotin='';
		//if($_SESSION['userdata']->pid==2) var_dump($addnotin);
		$sql .= $addnotin;
	}
	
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
	//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$rs = $p->Execute($sql,50,50);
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

	$kosong = "<tr bgcolor=\"#EEEEEE\"><td align=\"center\" colspan=\"12\">".$base->getLang('Tidak ada data')." <font color=\"red\">".$regpid." ".$locid." ".$name_real."</font>..</td></tr> ";
	if($rs->EOF)
	{
		$tpl->assign(array(
		'row' => '',
		'KOSONG' =>$kosong
		));	
	}
	$num = ($this->Q['row'])*50;
	$no='1';
	$ketemu =0;
	$disppil = '';
	$pid = $rs->fields['pid'];
	$regpid = $rs->fields['regpid'];
				
	while(!$rs->EOF)
	{
		//get sysmex pdf result file
        $pdf_href = $this->_get_sysmex_file($rs->fields['pid'], $rs->fields['locid']);
		$pdf = ($pdf_href != "") ? '<a href="'.$pdf_href.'"><span>PDF</span></a>' : '';
		$tpl->assign('KOSONG','');
		if($rs->fields['is_finished'] == 't')
		{
			//$img = "<img src=\"images/icon/note.gif\" alt=\"Lihat Hasil Lab\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">";
			$img='<span>PRINT</span>';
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
		'VSTATUS'		=>$status,		
		'PDF' => $pdf,												
		));
		$tpl->parseConcatDynamic('row');
		if($pid != $rs->fields['pid'])
		{
			$disppil = 'none';
		}				
		$pid = $rs->fields['pid'];
		$no++;
		$rs->moveNext();
	}
	
	$tpl->assign(array(
	'PID' => $pid,
	'REGPID' => $regpid,
	'DISPPIL'	=> $disppil,
	));

	$this->tpl = $tpl;
}/*}}}*/

/** Search  Result Laboratorium order list **/
function  sub_laboratorium_list_order_search_result($base)/*{{{*/
{
 //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	$tpl = $base->_get_tpl('laboratory_list_order_search_result.html');
	$d = new DateParse ;
	$tpl->defineDynamicBlock('row');
	//static
	$tpl->assign(array(
	'TITLE_RESULT'	=>$base->getLang('Hasil Pencarian Data Laboratorium'),
	'NO'			=>$base->getLang('No'),
	'NO_RM'			=>$base->getLang('No.Rekam Medis'),
	'NO_REGISTRASI' =>$base->getLang('No.Registrasi'),
	'NO_ORDER'		=>$base->getLang('No.Order'),
	'NAMA_PASIEN'   =>$base->getLang('Nama Pasien'),
	'TGL_ORDER'		=>$base->getLang('Tgl.Order'),
	'STATUS'		=>$base->getLang('Status'),
	'RINCIAN'		=>$base->getLang('detail'),

	'IMG1'			=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Lihat Hasil Lab')."\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">",
	'ALT1'			=> $base->getLang('Lihat Hasil Lab'),	
	'PILIH'			=> $base->getLang('Pilih'),	
	'SUBMIT'		=> $base->getLang('Bandingkan Hasil'),	
	'SID'			=> MYSID,									
	'RELPATH'	=> $base->kcfg['relpath'] . 'templates',
	));
		
    $pid = preg_replace("/\D/","",$this->get_var('nm_rm'));
	$no_reg =$this->get_var('no_reg');
	$locid =@intval($this->get_var('locid'));
	$name_real =strtolower($this->get_var('name_real'));
	$pemeriksaan =strtolower($this->get_var('nama_pemeriksaan'));
	$stgl_order = $this->get_var('stanggal_order',date('d-m-Y'));
	$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
	$status_bill = $this->get_var('status_bill', 't');
	$is_inp = $this->get_var('is_inp');
	$ifirm_id = $this->get_var('ifirm_id');
	$jpid = $this->get_var('jpid', '0', 'txt');

	/*$sql	= "SELECT a.regpid,a.locid,a.order_date,
				date_part('hour',a.order_date)||':'||date_part('minute',a.order_date) as waktu,
				a.finish_date as status, a.is_finished,b.nama_bebas,b.pid,c.name_real,
				a.status, d.name_real as user_order,(SELECT d.name_formal FROM department d WHERE d.did = b.current_dept_nr) as unit
			   FROM laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,regpatient b,person c
			   WHERE a.regpid=b.regpid AND b.pid=c.pid
			   --AND a.finish_date is not null
			    ";*/
	/*$sql = "
			SELECT	d.lpname,
			b.regpid,b.locid,b.order_date,
			date_part('hour',b.order_date)||':'||date_part('minute',b.order_date) as waktu,
			b.finish_date as status, b.is_finished,f.nama_bebas,f.pid,g.name_real,
			b.status, g.name_real as user_order,(SELECT d.name_formal FROM department d WHERE d.did = f.current_dept_nr) as unit
			FROM laboratory_order_chem_detail a
			LEFT JOIN bill_patient_row x ON (x.bill_id=a.lodid AND x.bphid=4)
			,laboratory_param d,lab_paramgroup e, laboratory_order_chem b, regpatient f, person g
			WHERE a.locid=b.locid AND a.lpid=d.lpid AND d.lpgid=e.lpgid AND a.is_bill is true
			and b.regpid=f.regpid AND f.pid=g.pid 
		  
	";*/
	
	if($no_reg!='') $addSQL .= " AND f.no_reg = '{$no_reg}'";
	if ($pid != '')$addSQL .= " AND g.pid = {$pid}";
	if ($locid != '')$addSQL .= " AND b.locid = {$locid}";
	#if ($name_real != '')$addSQL .= " AND ((LOWER(g.name_real) LIKE '%%{$name_real}%%') OR (LOWER(f.nama_bebas) LIKE '%%{$name_real}%% ')) ";
	if ($name_real) $addSQL .= " AND (LOWER(g.name_real) LIKE LOWER('%$name_real%') OR LOWER(f.nama_bebas) LIKE LOWER('%$name_real%'))";
	if ($pemeriksaan != '')$addSQL .= " AND (LOWER(e.lpname) LIKE '%%{$pemeriksaan}%%')";
	#if (($stgl_order != '') and ($etgl_order != '')) $addSQL.= " AND DATE(b.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."') group by b.regpid,b.locid,b.order_date, waktu,b.finish_date,  b.is_finished,f.nama_bebas,f.pid,g.name_real,f.current_dept_nr,b.status, g.name_real  ";
	if (($stgl_order != '') and ($etgl_order != '')) $addSQL.= " AND DATE(b.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')";
	if ($status_bill != 'x') $addSQL .= " AND COALESCE(h.is_closed, 'f') = '$status_bill'";
	if ($is_inp !='')
	{
		if ($is_inp == 'z')
			$addSQL .= " AND f.current_dept_nr = 18";
		elseif ($is_inp == 't')
			$addSQL .= " AND f.is_inpatient = 't'";
		elseif ($is_inp == 'f')
			$addSQL .= " AND f.is_inpatient = 'f' AND f.current_dept_nr != 18";
		elseif ($is_inp == 'm')
			$addSQL .= "  AND f.current_dept_nr = 27";
	}

	if($ifirm_id!='')
		$addSQL .= " AND f.ifirm_id = '".$ifirm_id."' ";
	
	/*
	$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
	if($sysmex_mode == 't')
	{
		//sql search data yang dibandingkan dengan sysmex
		$sqlnotin = $sql;
		$rsnotin = $base->DbQuery($sqlnotin);
		$addnotin = '';
		if(!$rsnotin->EOF)
		{
			$addnotin = " AND b.locid IN (";
			$ketemunotin = 0;
			while(!$rsnotin->EOF)
			{
				$pdf_hrefnotin = $this->_get_sysmex_file($rsnotin->fields['pid'], $rsnotin->fields['locid']);
					$ketemunotin++;
					$addnotin .= $rsnotin->fields['locid'];
					$addnotin .= ",";
					$rsnotin->moveNext();
			}
			$addnotin = rtrim($addnotin, ",");
			$addnotin .= ") ";
			if($ketemunotin==0) $addnotin='';
			//if($_SESSION['userdata']->pid==2) var_dump($addnotin);
			$sql .= $addnotin;
		}
	}
	*/
	
	$sortby = $this->get_var('sortby');
	$addORDER .= ($sortby=='date' || $sortby=='')?" ORDER BY b.order_date desc":' ';
	$addORDER .= ($sortby=='nama')?" ORDER BY LOWER(c.name_real)":" ";
	
	$disp_printpa = 'none';
	if($jpid == 1){
		$disp_printpa = '';
		$addSQL .= " AND b.is_pa = 't'";
	}else{
	   $addSQL .= " AND b.is_pa = 'f'";
	}

	 $sql = "SELECT  b.regpid, b.locid, b.order_date, DATE_PART('HOUR', b.order_date) || ':' || DATE_PART('MINUTE', b.order_date) AS waktu,
                                b.finish_date AS status, b.is_finished, f.nama_bebas, f.pid, g.name_real, f.current_dept_nr, b.status, orr.name_real AS user_order,
                                get_department_name(f.current_dept_nr) AS unit, h.status_bill, h.is_closed,g.notif_wa, b.is_send_wa
                                ,b.is_sent_to_patient,TO_CHAR(b.sent_to_patient_time,'DD-MM-YYYY HH24:MI:SS') as jam_kirim_pasien,get_name(b.sent_to_patient_user) as user_kirim_pasien
        , b.tester_id, b.is_pa
        , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
        , (CASE
          WHEN bool_and(ay.signer_status = 1) THEN 2
          WHEN bool_or(ay.signer_status = 1) THEN 1
          WHEN ax.edid IS NOT NULL THEN 0
          ELSE -1
        END) AS esign_status
                    ,(CASE
       WHEN h.total_dipesan IS NULL THEN -1
       WHEN h.total_terisi = 0 THEN 0
       WHEN h.total_terisi < h.total_dipesan THEN 1
       WHEN h.total_terisi = h.total_dipesan THEN 2
       ELSE -1
     END) AS status_progress, adl.adlid
                        FROM laboratory_order_chem b
      	LEFT JOIN (
          SELECT
              ocd.locid,c.is_closed,
              CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE
                  THEN 'Lunas'
                  ELSE 'Belum Lunas'
              END AS status_bill,
              COUNT(DISTINCT lp.kode_lis) AS total_dipesan,
              COUNT(DISTINCT CASE WHEN bcd.authorize_dt IS NOT NULL
                          AND bcd.result_value IS NOT NULL
                          AND bcd.result_value <> ''
                      THEN bcd.order_testid_lis
                  END
              ) AS total_terisi
          FROM laboratory_order_chem_detail ocd
          JOIN bill_patient_row bpr
              ON ocd.lodid = bpr.bill_id
              AND bpr.bphid = 4
          LEFT JOIN bill_patient c
              ON bpr.bpid = c.bpid
          JOIN laboratory_param lp
              ON lp.lpid = ocd.lpid
          LEFT JOIN laboratory_bridging_order_chem_detail bcd
              ON bcd.ono = ocd.locid::text
              AND bcd.order_testid_lis = lp.kode_lis
          WHERE DATE(ocd.create_time) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')
          GROUP BY ocd.locid, c.is_closed
      ) h ON b.locid = h.locid
      INNER JOIN regpatient f ON b.regpid = f.regpid
      INNER JOIN person g ON f.pid = g.pid
      INNER JOIN person orr ON b.create_id = orr.pid
      LEFT JOIN esign_document ax ON b.locid = ax.reff_id AND ax.source = 'laboratorium'
      LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
      LEFT JOIN person az ON ay.pid = az.pid
	LEFT JOIN askep_data_list adl ON adl.locid = b.locid
                        WHERE 1=1 AND b.is_finished = 't' {$addSQL}
                        GROUP BY ax.edid, b.locid, f.regpid, g.pid, orr.pid, h.status_bill, h.is_closed, h.total_dipesan, h.total_terisi, adl.adlid
                        {$addORDER}";

	$sql_hide = "SELECT  b.regpid, b.locid, b.order_date, DATE_PART('HOUR', b.order_date) || ':' || DATE_PART('MINUTE', b.order_date) AS waktu,
				b.finish_date AS status, b.is_finished, f.nama_bebas, f.pid, g.name_real, f.current_dept_nr, b.status, orr.name_real AS user_order,
				get_department_name(f.current_dept_nr) AS unit, h.status_bill, h.is_closed,g.notif_wa, b.is_send_wa
				,b.is_sent_to_patient,TO_CHAR(b.sent_to_patient_time,'DD-MM-YYYY HH24:MI:SS') as jam_kirim_pasien,get_name(b.sent_to_patient_user) as user_kirim_pasien 
        , b.tester_id
        , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
        , (CASE
          WHEN bool_and(ay.signer_status = 1) THEN 2
          WHEN bool_or(ay.signer_status = 1) THEN 1
          WHEN ax.edid IS NOT NULL THEN 0
          ELSE -1
	END) AS esign_status
	            ,(CASE
       WHEN xx.total_dipesan IS NULL THEN -1
       WHEN xx.total_terisi = 0 THEN 0
       WHEN xx.total_terisi < xx.total_dipesan THEN 1
       WHEN xx.total_terisi = xx.total_dipesan THEN 2
       ELSE -1
     END) AS status_progress,
	 h.authorize_dt
			FROM laboratory_order_chem b
			LEFT JOIN (SELECT a.locid, c.is_closed, (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill
				FROM laboratory_order_chem_detail a
				JOIN bill_patient_row b ON a.lodid = b.bill_id AND b.bphid = 4
				LEFT JOIN bill_patient c ON b.bpid = c.bpid
				GROUP BY a.locid, c.is_closed, status_bill) h ON b.locid = h.locid
      INNER JOIN regpatient f ON b.regpid = f.regpid
      INNER JOIN person g ON f.pid = g.pid
      INNER JOIN person orr ON b.create_id = orr.pid
      LEFT JOIN esign_document ax ON b.locid = ax.reff_id AND ax.source = 'laboratorium'
      LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
      LEFT JOIN person az ON ay.pid = az.pid
	-- LEFT JOIN  (
      --	SELECT a.ono FROM laboratory_bridging_order_chem_detail a WHERE a.authorize_dt != '' AND (result_value IS NULL OR result_value  = '') 
      	--GROUP BY ono
     -- ) xx ON b.locid = xx.ono::int
          LEFT JOIN (
    SELECT ocd.locid,
           COUNT(DISTINCT lp.kode_lis) AS total_dipesan,
	  -- COUNT(DISTINCT bcd.order_testid_lis) AS total_terisi
	  COUNT(DISTINCT CASE 
                            WHEN bcd.authorize_dt IS NOT NULL 
                                 AND bcd.result_value IS NOT NULL 
                                 AND bcd.result_value <> '' 
                            THEN bcd.order_testid_lis 
                          END) AS total_terisi,
						  MAX(bcd.authorize_dt) AS authorize_dt 
    FROM laboratory_order_chem_detail ocd
    JOIN laboratory_param lp ON lp.lpid = ocd.lpid
    LEFT JOIN laboratory_bridging_order_chem_detail bcd 
           ON bcd.ono = ocd.locid::text
          AND bcd.order_testid_lis = lp.kode_lis
    GROUP BY ocd.locid
) xx ON b.locid = xx.locid
			WHERE 1=1 AND b.is_finished = 't' {$addSQL}
			GROUP BY ax.edid, b.locid, f.regpid, g.pid, orr.pid, h.status_bill, h.is_closed, xx.total_dipesan, xx.total_terisi,h.authorize_dt
			{$addORDER}";

	if($pid == '0') $pid = '';
	if($locid == '0') $locid = '';
	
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
	//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$rs = $p->Execute($sql,50,50);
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

	$kosong = "<tr bgcolor=\"#EEEEEE\"><td align=\"center\" colspan=\"13\">".$base->getLang('Tidak ada data')." <font color=\"red\">".$regpid." ".$locid." ".$name_real."</font>..</td></tr> ";
	if($rs->EOF)
	{
		$tpl->assign(array(
		'row' => '',
		'KOSONG' =>$kosong
		));	
	}
	$num = ($this->Q['row'])*50;
	$no='1';
	$ketemu =0;
	$disppil = '';
	$pid = $rs->fields['pid'];
	$regpid = $rs->fields['regpid'];
	$noo = 1; 
				
  loadClass('modules.e_sign');
  $e_s = new e_sign($base, '_dummy');
	while(!$rs->EOF)
	{
		//get sysmex pdf result file when config_rs sysmex_mode='t'
		$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
		if($sysmex_mode == 't')
		{
			$pdf_href = $this->_get_sysmex_file($rs->fields['pid'], $rs->fields['locid']);
		}
		
		$pdf = ($pdf_href != "") ? '<a href="'.$pdf_href.'" target="_blank"><span>ViewHasil</span></a>' : '';
		
		$tpl->assign('KOSONG','');
		$checkbox = '';
    $is_send_wa = '';

		if($rs->fields['is_finished'] == 't')
		{
			/*$sql_wa = "SELECT COALESCE(MAX(is_send_wa),0) AS is_send_wa
					FROM (
						SELECT is_send_wa FROM laboratory_order_chem WHERE regpid = ".$rs->fields['regpid']."
					) x";
			$i_send_wa = $base->dbGetOne($sql_wa);*/

			$checkbox = '';

			//$adminPids = [1];
			$datauser = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_resend_wa_blast'");
                        $userpids = array_map('intval', explode(',', $datauser));
			// tampilkan checkbox hanya jika belum pernah dikirim, atau jika user tertentu
			if ($rs->fields['is_send_wa'] == 0 || in_array($this->S['userdata']->pid, $userpids)) {
				$checkbox = "<input type='checkbox' class='wa_kann' value='".$rs->fields['regpid']."' name='wa_kan[".$rs->fields['regpid']."]'/>";
			}

			//$img = "<img src=\"images/icon/note.gif\" alt=\"Lihat Hasil Lab\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">";
			$img='<span>PRINT</span>';
			$none='';
			//$sqlstat="SELECT count(A.lodid) AS jml FROM laboratory_order_chem_detail A WHERE  A.locid = " .$rs->fields['locid'] ."  AND A.is_result='f'";
			//$jmlresult=$base->dbGetOne($sqlstat);
			if($rs->fields['status_progress'] == 2 )
			{
				 $status = "Sudah Diisi" ;
				 //$checkbox = "<input type='checkbox' class='wa_kann' value='".$rs->fields['locid']."_".$rs->fields['regpid']."' name='wa_kan[".$rs->fields['locid']."]'/>";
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
				 $checkbox = "<input type='checkbox' class='wa_kann' value='".$rs->fields['locid']."_".$rs->fields['regpid']."' name='wa_kan[".$rs->fields['locid']."]'/>";
			}
			else
			{
				 $status = "Sebagian Diisi" ;
			}
		}
		//RIO 25 Agustus 2004
		if($rs->fields['status']=="on")
		{
			$bgcolor="cito even";
			$vclass="cito even";
		}
		else
		{
			$bgcolor="#F5F5F5";
			$vclass=($no%2==1)?'odd':'even';
		}
	
		$checkbox_real = '';
    $color_real = '';
    if ($rs->fields['notif_wa'] != '')
    {
      $data_notif_wa = unserialize($rs->fields['notif_wa']);

      if ($data_notif_wa['is_kirim']['lab'] == 't')
      {
        $checkbox_real = $checkbox;
        $color_real = '#CCFFCC !important';
      }
    }

    if($rs->fields['is_send_wa'] == 1){
      $is_send_wa = '<img src="images/ceklist.gif" style="margin-left:25px">';
    }

		$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));

		$jam_kirim_pasien = $rs->fields['jam_kirim_pasien'];
                $user_kirim_pasien= $rs->fields['user_kirim_pasien'];

		$pidEsign = array(1, -1175, $rs->fields['tester_id'],-66);
                $dispEsign = 'none';

                if(in_array($this->S['userdata']->pid, $pidEsign)){
                        $dispEsign = '';
		}

		if ($rs->fields['is_pa'] == 't') {
		   $dispEsign2 = '';
		} else if ($rs->fields['status_progress'] != 2 && $rs->fields['is_pa'] == 'f') {
		   $dispEsign2 = 'none;';
		} else if ($rs->fields['is_pa'] == 'f' && $rs->fields['status_progress'] == 2) {
		   $dispEsign2 = '';
		}

		/*if ($this->S['userdata']->pid==1) {
			myprint_r($rs->fields['is_pa']);
			myprint_r($rs->fields['status_progress']);
			myprint_r($dispEsign2);
			//die();
		}*/

		$tpl->assignDynamic('row',array(
			'VNOO'	=> $noo++,
			'DISPCHK' => $rs->fields['current_dept_nr'] == '27' ? '' : 'none',
		'VCLASS' => $vclass,
		'VCHECKBOX'             => $checkbox_real,
    'VCOLORREAL'    => $color_real,
    'SUDAHSENDWA' => ($rs->fields['is_send_wa'] != 1) ? '' : $is_send_wa,
		'VNO' => $no+$num,
		'VNO_RM'		=>($rs->fields['pid'] == 0)?'Px Bebas':$this->get_medical_record_id($rs->fields['pid']),
		'VREGPID' =>$rs->fields['regpid'],
		'VADLID' => $rs->fields['adlid'],
		'VSHOW_DOC' => $rs->fields['adlid'] ? '' : 'display:none;',
		'LOCID'		=> $rs->fields['locid'],
		'VNO_REGISTRASI'		=>$this->get_admit_key($rs->fields['locid']),
		'VNAMA_PASIEN'		=>$vnama,
		'VTGL_ORDER'		=>$d->dbtstamp2string($rs->fields['order_date'])." ".$rs->fields['waktu'],
		'VORDER' 	 => $rs->fields['user_order'],
		'VNO_ORDER'	 => $this->get_admit_id($rs->fields['regpid']),
		'IMG_DETAIL' => $img,
		'none'			=>	$none,
		'BGCOLOR' => $bgcolor,
		'VSTATUS'		=>$status,		
		'PDF' => $pdf,		
		'VUNIT'	=> $rs->fields['unit'],	
		'VBILL_STATUS'	=> $rs->fields['status_bill'],
		'ONCLICK'	 =>	$rs->fields['is_finished'] == 't' ? 'onclick="otorisasi(\''.$rs->fields['locid'].'\');return false;"' : '',
                'DISPSENTTO_PATIENT'    => ($rs->fields['is_sent_to_patient']=='t')?"style='display:none;'":'',
                'VSTATUS_SENT'          => ($rs->fields['is_sent_to_patient']=='t')?"Hasil Sudah Di Berikan Ke Pasien Pada $jam_kirim_pasien Oleh $user_kirim_pasien":'Hasil Belum Di Berikan Ke Pasien',
      		'VSTATUS_ESIGN' => $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
      		'VDATA_ESIGN' => $rs->fields['esign_status'].'|'.$rs->fields['tester_id'].'|'.$rs->fields['data_signer'],
      		'VPID' => $rs->fields['pid'],
		'VDISPESIGN'	=> $dispEsign,
		'VLOGIN_ID' => $this->S['userdata']->pid,
		'VDISP_ESIGN' => $dispEsign2,
		));
		$tpl->parseConcatDynamic('row');
		if($pid != $rs->fields['pid'])
		{
			$disppil = 'none';
		}				
		$pid = $rs->fields['pid'];
		$no++;
		$rs->moveNext();
	}

	$tpl->assign(array(
	'VJML'  => $noo,
	'PID' => $pid,
	'DISP_PRINTPA' => $disp_printpa,
	'REGPID' => $regpid,
	'DISPPIL'	=> $disppil,
  'RANDOM_ID' => uniqid('',true),
	'VUSERID_ESIGN' => $this->S['userdata']->pid,
	));

	$this->tpl = $tpl;
}/*}}}*/

function  sub_laboratorium_list_order_search_result_old($base)/*{{{*/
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
				a.finish_date as status, a.is_finished,b.nama_bebas,b.pid,c.name_real,
				a.status, d.name_real as user_order
			   FROM laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,regpatient b,person c
			   WHERE a.regpid=b.regpid AND b.pid=c.pid";
	
	if ($pid != '')$sql .= " AND c.pid = '{$pid}'";
	if ($locid != '')$sql .= " AND a.locid = '{$locid}'";
	if ($name_real != '')$sql .= " AND (LOWER(c.name_real) LIKE '%%{$name_real}%%')";
	if($pid == '0') $pid = '';
	if($locid == '0') $locid = '';
	
	//sql untuk cek not in yg ga ada resultnya --- Erik
	$sqlnotin = $sql;
	$rsnotin = $base->DbQuery($sqlnotin);
	$addnotin = '';
	if(!$rsnotin->EOF)
	{
		$addnotin = " AND a.locid NOT IN (";
		$ketemunotin = 0;
		while(!$rsnotin->EOF)
		{
			$pdf_hrefnotin = $this->_get_sysmex_file($rsnotin->fields['pid'], $rsnotin->fields['locid']);
			//difilter hanya yg ada hasilnya aja
			if($pdf_hrefnotin == ""){
				$ketemunotin++;
				$addnotin .= $rsnotin->fields['locid'];
				$addnotin .= ",";
				$rsnotin->moveNext();
			}else{
				$rsnotin->moveNext();
			}
		}
		$addnotin = rtrim($addnotin, ",");
		$addnotin .= ") ";
		if($ketemunotin==0) $addnotin='';
		//if($_SESSION['userdata']->pid==2) var_dump($addnotin);
		$sql .= $addnotin;
	}
	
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
			
     if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    /*
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;
    $link .= "&no=1"; 
    global $QUERY_STRING;
    $QUERY_STRING = $link;
    */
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

	$kosong = "<tr bgcolor=\"#EEEEEE\"><td align=\"center\" colspan=\"12\">".$base->getLang('Tidak ada data')." <font color=\"red\">".$regpid." ".$locid." ".$name_real."</font>..</td></tr> ";
	if($rs->EOF)
	{
		$tpl->assign(array(
		'row' => '',
		'KOSONG' =>$kosong
		));	
	}
	$num = ($this->Q['row'])*50;
	$no='1';
	$ketemu =0;
	$disppil = '';
	$pid = $rs->fields['pid'];
	$regpid = $rs->fields['regpid'];
				
	while(!$rs->EOF)
	{
		//get sysmex pdf result file
        $pdf_href = $this->_get_sysmex_file($rs->fields['pid'], $rs->fields['locid']);
		$pdf = ($pdf_href != "") ? '<a href="'.$pdf_href.'"><span>PDF</span></a>' : '';
		$tpl->assign('KOSONG','');
		if($rs->fields['is_finished'] == 't')
		{
			//$img = "<img src=\"images/icon/note.gif\" alt=\"Lihat Hasil Lab\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">";
			$img='<span>PRINT</span>';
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
		'VSTATUS'		=>$status,		
		'PDF' => $pdf,												
		));
		$tpl->parseConcatDynamic('row');
		if($pid != $rs->fields['pid'])
		{
			$disppil = 'none';
		}				
		$pid = $rs->fields['pid'];
		$no++;
		$rs->moveNext();
	}
	
	$tpl->assign(array(
	'PID' => $pid,
	'REGPID' => $regpid,
	'DISPPIL'	=> $disppil,
	));

	$this->tpl = $tpl;
}/*}}}*/

	function _header_lab_list_detail ($base, &$locid, &$tpl, $finish_note = '') /*{{{*/
	{
		$lang_sess = $_SESSION['language'];
		$language = $this->get_var('language', $lang_sess);
		$login_id = $_SESSION['userdata']->pid == '' ? '-420' : $_SESSION['userdata']->pid;

      	if ($this->get_var('from_migration') == 'y')
      	{
      		return;
      	}

		$tpl->defineDynamicBlock('atas');
		$namaJam = $this->get_var('NAMA', date('H:i:s'));

		$d = New DateParse;
		$sql = "SELECT * FROM lab_order_chem_detail WHERE locid = $locid ORDER BY lodid";
		$company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
		$phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
		$city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
		$provinsi = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");
		$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print'");
		$vfax = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_fax'");

		$tpl->assign(array(
			// 'VNOTE'						=> $finish_note,
			'TITLE_LIST_ORDER_DETAIL'	=> $this->getLang('Laporan Detail Laboratorium', $language),
			'VCOMPANY'					=> $this->getLang($company, $language),
			'VADDRESS'					=> $this->getLang($address, $language),
			'PHONEFAX'					=> $this->getLang('Phone/Fax', $language),
			'VLOGO'						=> $vimg,
			'VFAX'						=> $vfax,
			'VPHONE'					=> $phone,
			'VCITY'						=> $city,
			'VPROV'						=> $this->getLang($provinsi, $language),
			'NO_PID'					=> $this->getLang('No.RM', $language),
			'NO_REGPID'					=> $this->getLang('No.Registrasi', $language),
			'NO_LOCID'					=> $this->getLang('No.Order', $language),
			'FINISH_NOTE'				=> $this->getLang('Catatan', $language),
			'TGL_REGISTRASI'			=> $this->getLang('Tgl.Order Lab.', $language),
			'NAMA'						=> $this->getLang('Nama Pasien', $language),
			'NO_PARAM'					=> $this->getLang('No Parameter', $language),
			'NAMA_KAT'					=> $this->getLang('Jenis Test', $language),
			'FLAG'						=> $this->getLang('Flag', $language),
			'NAMA_PARAM'				=> $this->getLang('Parameter', $language),
			'RESULT'					=> $this->getLang('Hasil Tes', $language),
			'NORMAL'					=> $this->getLang('Batas Normal', $language),
			'CAT_RESULT'				=> $this->getLang('Catatan', $language),
			'SUMMARY'					=> $this->getLang('Kesimpulan', $language),
			'CLOSE'						=> $this->getLang('Tutup Window', $language),
			'FINISH'					=> $this->getLang('Selesai', $language),
			'RUJUKAN'					=> $this->getLang('Dokter Perujuk', $language),
			'NO'						=> $this->getLang('No.', $language),
			'CLOSE'						=> $this->getLang('Tutup', $language),
			'ANALIS'					=> $this->getLang('Analis', $language),
			'PRINT'						=> $this->getLang('Print', $language),
			'NO_LAB'					=> $this->getLang('No. Lab', $language),
		));

		$sql_header = "SELECT (CASE WHEN a.pid = 0 THEN c.sex_bebas ELSE a.sex END) AS sex, a.pid, a.name_real, a.name_marga,
							(CASE WHEN a.pid = 0 THEN c.alamat_bebas ELSE a.addr_str1 END) AS addr_str, a.addr_city,
							a.addr_province, c.current_dept_nr, c.req_hcid, c.ifirm_id, c.nama_bebas, b.perawat_id, b.no_lab,
							(CASE WHEN a.pid = 0 THEN
 								(SELECT AGE(CAST(CAST(lahir_bebas AS TEXT) AS TIMESTAMP)) FROM regpatient WHERE regpid = c.regpid)
 							ELSE 
 								(SELECT AGE(CAST(CAST(date_birth AS TEXT) AS TIMESTAMP)) FROM person WHERE pid = a.pid)
 							END) AS umurp, (SELECT myconcats(name_real, name_marga) FROM person WHERE pid = $login_id) AS pencetak,
 							(CASE WHEN b.tester_id <> NULL THEN (SELECT myconcats(name_real, name_marga) FROM person WHERE pid = b.tester_id) ELSE ' ' END) AS specialist,
 							b.doctor_id, b.tester_id, b.order_date, b.sampling_date, b.finish_date, c.referrer_dr, c.referrer_internal_dr,
 							c.referrer_name, c.current_dept_nr, c.regpid, c.ifirm_id, c.current_dept_nr, c.req_hcid, b.finish_note,
 							DATE(b.valid_date) AS valid_date, DATE(b.sampling_date) AS sampling_date2, -- DATE(b.finish_date) AS finish_date,
 							DATE(b.modify_time) AS modify_time, x.name_real AS modname, --a.title,
 							(CASE WHEN a.title = 'Tn.' THEN
 								(CASE WHEN '$language' = 'en' THEN 'Mr.' ELSE a.title END)
 							WHEN a.title = 'Ny.' THEN
 								(CASE WHEN '$language' = 'en' THEN 'Ms.' ELSE a.title END)
 							WHEN a.title = 'Nn.' THEN
 								(CASE WHEN '$language' = 'en' THEN 'Miss.' ELSE a.title END)
 							WHEN a.title = 'An.' THEN
 								(CASE WHEN '$language' = 'en' THEN 'Child.' ELSE a.title END)
 							WHEN a.title = 'By.' THEN
 								(CASE WHEN '$language' = 'en' THEN 'Infant.' ELSE a.title END)
 							ELSE
 								a.title
 							END) AS title,
 							(CASE WHEN a.pid = 0 THEN '' ELSE a.mobile_nr1 END) AS mobile_nr1,a.photo,
 							(CASE WHEN a.pid = 0 THEN c.mobile_nr_bebas ELSE a.mobile_nr END) AS mobile_nr,
 							(CASE WHEN a.pid = 0 THEN c.kabupaten_bebas ELSE a.kabupaten END) AS kota, c.id_perujuk_luar,
 							(CASE WHEN a.pid = 0 THEN c.lahir_bebas ELSE a.date_birth END) as tgl_lahir,
              (SELECT x.tgl_jam_ambil FROM lab_hasil x WHERE x.no_kunjungan::integer = b.locid LIMIT 1) as tgl_jam_ambil,b.diag_klinik
 						FROM person a, regpatient c, laboratory_order_chem b
 						LEFT JOIN person x ON b.modify_id = x.pid
 						WHERE a.pid = c.pid AND b.regpid = c.regpid AND b.locid = ".$locid;
		$rs = $base->dbQuery($sql_header);

		if ($rs->fields['is_inpatient'] == 't')
        	$dr_peminta = $this->_get_doctor_name($base, $rs->fields['doctor_rain']);
		else
		{
			$dept_nr = intval($rs->fields['current_dept_nr']);
			$sql_d = "SELECT dept_code FROM department WHERE did = ".$dept_nr;
			$rs_d = $base->dbQuery($sql_d);

        	if ($rs_d->fields['dept_code'] == "lab" || $rs_d->fields['dept_code'] == "rad" || $rs_d->fields['dept_code'] == "odc")
        	{
        		if ($rs->fields['referrer_dr'] == 'Dokter BMC')
        			$dr_peminta = $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']);
        		elseif ($rs->fields['referrer_dr'] == 'Dari Luar')
        			$dr_peminta = $rs->fields['referrer_name'];
        		elseif ($rs->fields['doctor_id'] !== null)
        			$dr_peminta = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
        		else
        			$dr_peminta = $rs->fields['referrer_dr'];
	        }
	        else
	        {
	        	if ($rs->fields['doctor_id'] !== null)
	        		$dr_peminta = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
	        	else
	        		$dr_peminta = '-';
	        }
	    }

		// -- PAY STATUS --
		$myregpid = $this->get_var('regpid', $rs->fields['regpid']);
		$sql = "SELECT a.is_closed
				FROM bill_patient a, bill_patient_row b, laboratory_order_chem_detail c, laboratory_order_chem d
				WHERE b.bpid = a.bpid
					AND b.regpid = $myregpid
					AND b.bill_id = c.lodid
					AND c.locid = d.locid
					AND bphid = 4
					AND d.locid = $locid
					LIMIT 1";
		$is_closed = $base->dbGetOne($sql);

		if ($is_closed == 't') $pay_stat = "SB";
		else $pay_stat = "BB";

		$tpl->assign('PAY_STAT' , $pay_stat);

		// $rujukan = $rs->fields['doctor_id'] != '' ? $this->_get_doctor_name($base, @intval($rs->fields['doctor_id'])) : $ref_dr;
		$umur = str_replace('mons', 'bln.', str_replace('days', 'hr.', str_replace('years', 'thn.', str_replace('17:00', '', $rs->fields['umurp']))));
		$umur = str_replace('mon', 'bln.', $umur);

		if ($language == 'en') $umur = str_replace('mons', 'months', str_replace('17:00', '', $rs->fields['umurp']));

		$vnama = @intval($rs->fields['pid']) == 0 ? $rs->fields['nama_bebas'] : $rs->fields['name_real']." ".$rs->fields['name_marga'].", ".$rs->fields['title'];
		$vno_pid = $rs->fields['pid'] != 0 ? $this->get_medical_record_id($rs->fields['pid']) : '<em>Px Bebas</em>';

		$sqp = "SELECT lphid FROM lab_print_history WHERE locid = ".$locid;
		$rp = $base->dbQuery($sqp);

		if ($rp->EOF)
		{
			// $printed = $this->getLang('Print Original', $language);
			$printed = "";
		}
		else
			$printed = $this->getLang("Print Copy Ke", $language)." - ".$base->dbGetOne('SELECT COUNT(lphid) FROM lab_print_history WHERE locid = '.$locid).", ";

		// =================== BEGIN CEK INSURANCE FIRM ================ //
		$id_ifirm_2 = $rs->fields['ifirm_id'];
		if ($id_ifirm_2 == NULL)
			$nm_penjamin = '-';
		else
			$nm_penjamin = $base->dbGetOne("SELECT A.ifirm_name FROM insurance_firm A WHERE A.ifirm_id = ".$id_ifirm_2);
		// =================== END CEK INSURANCE FIRM =================== //

		// ================== BEGIN CEK POLI =================== //
		$id_poli = intval($rs->fields['current_dept_nr']);
		if ($id_poli == 15)
			$nm_poli = $this->getLang('Laboratorium', $language);
		else
			$nm_poli = $base->dbGetOne("SELECT A.name_short FROM department A WHERE A.did = ".$id_poli);
		// ================== END CEK POLI ===================== //

		// ================== BEGIN CEK HOTEL CLASS ================//
		$id_hcid = $rs->fields['req_hcid'];
		if ($id_hcid == NULL || $id_hcid == 0)
			$nm_hotel = '';
		else
			$nm_hotel = ' / ' . $base->dbGetOne("SELECT A.class_name FROM hotel_class A WHERE A.hcid = ".$id_hcid);
		// ================= END CEK HOTEL CLASS =================== //

		// namaruangan
        if ($id_poli == 5)
        {
            $nm_hotel = $base->dbGetOne("SELECT (CASE WHEN r.ifirm_id IS NULL THEN
            									'(' || a.class_name || ' / ' || b.room_prefix || ' / ' || c.bed_prefix || ')'
            								ELSE
            									'(' || b.room_prefix || ' / ' || c.bed_prefix || ')'
            								END)
            							FROM regpatient r
            							INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
            							INNER JOIN hotel_room b ON c.hrid = b.hrid
            							INNER JOIN hotel_class a ON b.hcid = a.hcid
            							WHERE r.regpid = ".$myregpid);
        }

		$view_only = $this->get_var('vo');

		//add icep
        if ($rs->fields['id_perujuk_luar'] != '')
        {
            $sql_dr_luar = "SELECT * FROM perujuk_luar WHERE plid = ".$rs->fields['id_perujuk_luar'];
            $rs_dr_luar = $base->dbQuery($sql_dr_luar);
        }

		$jam_order = $d->dbtstamp2stringtime($rs->fields['sampling_date']);
		$jamorder = rtrim($jam_order, 70);
		$jamorder = rtrim($jamorder, '+');
		$jamorder = substr($jamorder, 0, -3);

		$jam_selesai = $d->dbtstamp2stringtime($rs->fields['finish_date']);
		$jam_selesai = rtrim($jam_selesai, 70);
		$jam_selesai = rtrim($jam_selesai, '+');
		$jam_selesai = substr($jam_selesai, 0, -3);


		$t_photo = $this->get_var('t_photo','f');

    $sql2 = "SELECT DISTINCT tgl_jam_ambil AS tgl_sampling FROM lab_hasil WHERE no_kunjungan = ?";
    $sampling_date = $base->db->GetOne($sql2, array($locid));
    if ($sampling_date != '') $rs->fields['sampling_date'] = $sampling_date;

    	if ($rs->fields['sampling_date'] != '')
    	{
    		$rs->fields['sampling_date'] = date('Y-m-d H:i:s', strtotime($rs->fields['sampling_date']));
    		$tgl_sampling = $language == 'en' ? $d->dbtstamp2stringlong_en($rs->fields['sampling_date']) : $d->dbtstamp2stringlong($rs->fields['sampling_date']);
    	}
    	else $tgl_sampling = '';

		//echo $t_photo;
		$tpl->assign(array(
			'VNOTE'					=> $rs->fields['finish_note'],
			'VCHECKED_T'			=>$t_photo == 't' ? 'checked="checked"':'',
			'VCHECKED_F'			=>$t_photo == 'f' ? 'checked="checked"':'',
			'VNONE_PHOTO'			=>$t_photo == 't' ? '':'none',
 			'VPHOTO' => $this->_show_person_photo($rs->fields['pid'], $rs->fields['regpid'], $rs->fields['sex'], $rs->fields['photo']),
			'VNO_PID'				=> $vno_pid,
			'Sex'					=> $this->getLang('Jenis Kelamin', $language),
			'VLIS'					=> '-',//NO LIS
			'VNO_REGPID'			=> $this->get_admit_id($myregpid),
			'VLOCID'				=> '&nbsp;'.$this->get_admit_key($locid),
			'VTGL_NOW'				=> $d->dbtstamp2string(date('Y-m-d')),
			'VJAM_NOW'				=> $namaJam,
			'VSEX'		    		=> $this->get_sex($rs->fields['sex'], $language),
			'VNAMA'					=> $vnama,
			'VTGL_OUT'				=> $d->dbtstamp2string($rs->fields['finish_date']),
			//[21072020] 'VTGL_IN'				=> $language == 'en' ? $d->dbtstamp2stringlong_en($rs->fields['order_date']) : $d->dbtstamp2stringlong($rs->fields['order_date']),
			'VTGL_IN'				=> $language == 'en' ? $d->dbtstamp2stringlong_en($rs->fields['order_date']) : $d->dbtstamp2string($rs->fields['order_date']),
			'VTGLPERIKSA'			=> $d->dbtstamp2stringina($rs->fields['sampling_date']).' / '.$jamorder,
			'VTGLSELESAI'			=> $d->dbtstamp2stringina($rs->fields['finish_date']).' / '.$jam_selesai,
			'VDOKTER'				=> $dr_peminta.'&nbsp;',
			'VPRINTED'				=> $rs->fields['pencetak'],
			'VANALIS'				=> $this->_get_doctor_name($base, $rs->fields['perawat_id']),
			'VSPECIALIST'			=> $this->_get_doctor_name($base, $rs->fields['tester_id']),
			'VUSIA'					=> $umur,
			'VPENJAMIN'				=> $nm_penjamin,
			'VNO_LAB'				=> $rs->fields['no_lab'] == "" || $rs->fields['no_lab'] == NULL ? "" : "(LB".$rs->fields['no_lab'].")",
			'VPOLY'					=> $nm_poli, 
		  'VDIAG_KLINIK'  => $rs->fields['diag_klinik'],
			'VWARD'					=> $nm_hotel,
			'VALAMAT'				=> $rs->fields['addr_str']." ".$rs->fields['kota'],//.', '.$rs->fields['addr_province'],
			'LOCID'					=> $locid,
			'Printed'				=> $view_only == 1 ? $this->getLang('Dokumen ini bukan untuk di print.', $language) : $printed,
			'by'					=> $view_only == 1 ? $this->getLang('Ditampilkan oleh ', $language) : $this->getLang('Print oleh ', $language),

			'VNO_LAB_PA'                    => $rs->fields['no_lab'],
                        'VIDIAG_KLINIK'                 => $rs->fields['diag_klinik'],
			'KETMOBILE' => 'Approved on '.$d->dbtstamp2string($rs->fields['finish_date']).' at '.date('H:i:s',strtotime($rs->fields['finish_date'])).' by doctor '.$this->_get_patient_name($base,$rs->fields['tester_id']),
			'DISPMOBILE' => $this->get_var('from', '') == 'mobile' ? '' : 'none',
			'DISPNONMOBILE' => $this->get_var('from', '') == 'mobile' ? 'none' : '',
			
            'VDOK_TESTER' 			=> $this->_get_doctor_name($base,$rs->fields['tester_id']),
            'VTGL_PERIKSA' 			=> $d->dbtstamp2string($rs->fields['finish_date']),
            'VTGL_VALID'   			=> $d->dbtstamp2string($rs->fields['valid_date']),
            #'VTGL_SAMPLE'  			=> $d->dbtstamp2string($rs->fields['sampling_date2']),
            //'VTGL_SAMPLE'  			=> $d->dbtstamp2string($rs->fields['sampling_date']),
            // 'VTGL_SAMPLE'       	=> $d->dbtstamp2stringlong($rs->fields['tgl_jam_ambil']),
            'VTGL_SAMPLE'       	=> $tgl_sampling,
            'MODIFY_TIME'  			=> $d->dbtstamp2string($rs->fields['finish_date']),
            'VMODIFY_ID'   			=> $rs->fields['modname'],
            'TESTER'       			=> $_SESSION['userdata']->real_name,
			'Vmobile_nr'   			=> $rs->fields['mobile_nr1'] == '' ? $rs->fields['mobile_nr'] : $rs->fields['mobile_nr']."/".$rs->fields['mobile_nr1'],
            'VKOTA'        			=> $rs->fields['kota'],
            'SHOW_DR_LUAR' 			=> $rs->fields['id_perujuk_luar'] == '' ? 'none' : '',
            'VALMT_DR_RUJUKLUAR'	=> $rs_dr_luar->fields['alamat'],
            'VTLP_DR_RUJUKLUAR' 	=> $rs_dr_luar->fields['telp'],
			'VNOTE2'				=> $rs->fields['finish_note'],
			'VTGL_LAHIR'			=> $language == 'en' ? $d->dbtstamp2string_short($rs->fields['tgl_lahir']) : $d->dbtstamp2string($rs->fields['tgl_lahir']),
			'SID'					=> MYSID,
		));

		$add_print = $this->get_var('add_print');
		$sqh = "SELECT lphid FROM lab_print_history WHERE locid = ".$locid;
		$rh = $base->dbQuery($sqh);

		if ($rh->EOF)
			$printable = '<input type="button" value="Print"  onClick="printPageFirst();">';
		else
			$printable = '<input type="button" value="Print" onClick="konfirmasi();">';

    // kondisi jika dari halaman detail registrasi pasien
    // di hilangkan tombol print nya, hanya bisa di module laboratorium
    if($this->get_var('prn') == 'f') $printable = '';

		$view = $this->get_var('view');
		$sqv = "SELECT e.lpgrname, e.lpgid
				FROM laboratory_order_chem_detail a, laboratory_order_chem b, laboratory_param c, lab_paramgroup e
				WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = e.lpgid AND a.locid = $locid AND a.is_bill = true
				GROUP BY e.lpgid, e.lpgrname
				ORDER BY lpgrname";
		$rv = $base->dbQuery($sqv);
		$vview = $rv->getMenu2('view', $view, true, false, 0, '');

		$tpl->assign(array(
			'VIEW'						=> $view,
			'VGROUP'					=> $vview,
			'No.Rekam_Medis'			=> $this->getLang('NO. REKAM MEDIS', $language),
			'Nama'						=> $this->getLang('Nama', $language),
			'Tanggal'					=> $this->getLang('Tanggal', $language),
			'Jam'						=> $this->getLang('Jam', $language),
			'Alamat'					=> $this->getLang('Alamat', $language),
			'No.Order'					=> $this->getLang('No order', $language),
			'Usia'						=> $this->getLang('Umur', $language),
			'Masuk'						=> $this->getLang('Masuk', $language),
			'Keluar'					=> $this->getLang('Keluar', $language),
			'Dokter_Perujuk'			=> $this->getLang('Dokter Perujuk', $language),
			'HASIL_LABORATORIUM'		=> $this->getLang('Hasil laboratorium', $language),
			'PEMERIKSAAN'				=> $this->getLang('Nama Pemeriksaan', $language),
			'NILAI_RUJUKAN'				=> $this->getLang('Nilai Rujukan', $language),
			'CATATAN'					=> $this->getLang('CATATAN', $language),
			'Penanggung_jawab'			=> $this->getLang('Penanggung jawab', $language),
			'Tutup'						=> $this->getLang('tutup', $language),
			'HASIL'						=> $this->getLang('hasil', $language),
			'SATUAN'					=> $this->getLang('Satuan', $language),
			'Penjamin'					=> $this->getLang('Penjamin', $language),
			'Poly / Ward'				=> $this->getLang('Poli/Ruangan', $language),
			'SPESIALIS PATOLOGI KLINIK'	=> $this->getLang('SPESIALIS PATOLOGI KLINIK', $language),
			'PRINTABLE'					=> $printable,
			'LOCID'						=> $locid,
			'Pilih Pemeriksaan' 		=> $this->getLang('Pilih Pemeriksaan', $language),
			'Nomor HP'          		=> $this->getLang('Nomor HP', $language),
			'Kota'              		=> $this->getLang('Kota Asal Pasien', $language),
		));

		$tpl->parseConcatDynamic('atas');

		$this->tpl = $tpl;
	} /*}}}*/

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
			$tpl1 =& $tpl->defineDynamicBlock('row_group');
			$tpl2 =& $tpl1->defineDynamicBlock('row_kat');
			$tpl->defineDynamicBlock('bawah');
			$this->_header_lab_list_detail($base,$locid,$tpl);
			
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
		
	function sub_laboratorium_list_order_search_detail_print_old($base)/*{{{*/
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
	
	}/*}}}*/


		/** Detail Search Result Laboratorium order list **/
		function sub_laboratorium_list_order_search_detail_new($base)/*{{{*/
		{
		//	if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		
			$locid     = $this->get_var('locid');
			$reload    = $this->get_var('reload');
			$cmbtmp    = $this->get_var('cmbtmp');
			$view_only = $this->get_var('vo');
            $draft     = $this->get_var('draft');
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
				
			$tpl->defineDynamicBlock('row_detail');
			$tpl->defineDynamicBlock('row_setting');
				
			$this->_header_lab_list_detail($base,$locid,$tpl);
			
			$tpl->assign(array(
					'reload' 			=> $base->getLang('Reload'),
					'selecttmpnormal'	=> ($cmbtmp == 'tmpnormal') ? 'selected="selected"': '',
					'selecttmptext'		=> ($cmbtmp == 'tmptext') ? 'selected="selected"' : '',
					'VIEW_ONLY'			=> ($view_only==1) ? 'display: none;' : '',
                    'METODE_PEMERIKSAAN'  => $base->getLang('Metode Pemeriksaan'),
					'VLOCID' => $locid
			));
			
			//check bill status alert
			$bill_status = $this->check_bill_status_lab($base, $locid);
			if(strtolower($bill_status)=='belum bayar')
			{
				$bill_status_alert = "if(!confirm('Status tagihan pasien belum lunas\\nTeruskan Print Hasil?')) return false;";
			}
			else
			{
				$bill_status_alert = "";
			}
			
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
						'VBODYFLUIDNO'	    => '-',
						'VVERIFY' 			=> '-',
						'VVERIFYDATE' 	    => '-',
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
							(SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,b.regpid as reg_pas,
											CASE when a.lpid_parent is null then
													a.lpid
											ELSE
												  a.lpid_parent
											END	as lpid_header,a.lpid_parent,
											
										CASE when a.lpid_parent is null then
											e.lpgrname
										ELSE
											(select y.lpgrname from laboratory_param x,lab_paramgroup y where x.lpgid= y.lpgid AND x.lpid = a.lpid_parent)
										END as lpgrname,
										c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable
										,a.nnormal_sub,a.nnormal, c.urutan,e.lpgid, c.tipe_hasil
							FROM 	laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c
                            LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
							WHERE 	a.locid=b.locid AND a.lpid=c.lpid AND a.locid=".$locid." ) as aa											
						
						ORDER BY aa.lodid, aa.lpid_header,aa.lpid_parent DESC,aa.urutan,LOWER(aa.lpname)";
						//echo "<pre>$sql_param</pre>";
			$rs = $base->dbquery($sql_param);
			$last_lpgrname = '';
            $no =1;

            
            $tpl->assign('VKET',$rs->fields['finish_note']);
			while(!$rs->EOF)
			{
				if($last_lpgrname != $rs->fields['lpgrname'])	
				{
					$group = '<tr>
											<td colspan="6" class="label"> '.$rs->fields['lpgrname'].'
											</td>
										<tr>';
				}
				else
				{
					$group = '';
				}
				
				if($rs->fields['lpid_parent']!='')
				{
					$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'. '.$rs->fields['lpname'];
				}
				else
				{
					$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
				}
						
				$nreff = explode('::',$this->_get_nilai_normal2($base,$rs->fields['reg_pas'],$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['result']));
				#var_dump($nreff);		
				$vmin = ($nreff[0] == null)?0:$nreff[0];
				$vmax = $nreff[1];
				$nilai_normal = $rs->fields['nnormal'];//$nreff[2];
                //$nilai_normal = $rs->fields['nnormal'];
				$flag = $nreff[3];
					
				
                $is_header     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs->fields['lpid']);
                    
                $nilai_normal  = ($is_header=='t')?'':$nilai_normal;
                    
				$result = $this->_get_nilai_hasil($rs->fields['tipe_hasil'],$rs->fields['result']);
				$result = $rs->fields['result'];
				/*if ($result != '')
				$result = '<div style="styles:clear">
							<textarea  name="result'.$rs->fields['lodid'].'" rows="2" style="width: 80%;" true>'.$result.'</textarea>
						 <div style="styles:clear">';*/
																	
				 $sub_row ='';
                
                $sub_data    = @unserialize($rs->fields['subdata']);
                $sub_nnormal = @unserialize($rs->fields['nnormal_sub']);
         
                if((count($sub_data)>=1) And ($rs->fields['subdata'] != ''))
                { 
                    $sub_no = 1;
                    foreach ($sub_data as $id=>$values)
                    {
                        
                        $rssub_param = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$id);
                        
                        $nreff_sub = explode('::',$this->_get_nilai_normal2($base,$rs->fields['reg_pas'],$id,$rssub_param->fields['tipe_hasil'],$values[0]));
						#var_dump($nreff_sub);		
    					$vmin_sub          = ($nreff_sub[0]== null)?0:$nreff_sub[0];
    					$vmax_sub          = ($nreff_sub[1]==null)?0:$nreff_sub[1];
    					$nilai_normal_sub  = $sub_nnormal[$id][0];//$nreff_sub[2];
						$flag_sub = $nreff_sub[3];
                        $subresult         = $this->_get_nilai_hasil($rssub_param->fields['tipe_hasil'],$values[0]);
                        $is_header         = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$id);
                        
                        $nilai_normal_sub  = ($is_header=='t')?'':$sub_nnormal[$id];
                        
                        if($cmbtmp == 'tmptext')
						{
							$sub_row .= "<tr><td width=\"35%\" style=\"white-space: normal;\"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.".".$sub_no." &nbsp;".$rssub_param->fields['lpname']." :</strong><br /><div style=\" margin-left:40\">".$subresult."</div></td></tr>";
						}
						else
						{
							$sub_row .= "<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.".".$sub_no." &nbsp;".$rssub_param->fields['lpname']."</td><td>".$subresult."</td><td align='center'>".$rssub_param->fields['lpsatuan']."</td><td>".$sub_nnormal[$id][0]."</td></tr>";
                        }
						$sub_no_no = 1;
                        
                        if(count($values)>=1)
                        {
                            foreach($values AS $k=>$v)
                            {
                                $rssub_param_sub = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$k);
                                
                                $nreff_sub2 = explode('::',$this->_get_nilai_normal2($base,$rs->fields['reg_pas'],$k,$rssub_param_sub->fields['tipe_hasil'],$v));
									
            					$vmin_sub2          = $nreff_sub2[0];
            					$vmax_sub2          = $nreff_sub2[1];
            					//$nilai_normal_sub2  = $nreff_sub2[2];
                                $nilai_normal_sub2  = $sub_nnormal[$id][$k];
                                $subresult_sub      = $this->_get_nilai_hasil($rssub_param_sub->fields['tipe_hasil'],$v);
            					$flag_sub2          = $nreff_sub2[3];
								
                                if($k!=0)
                                {
									if($cmbtmp == 'tmptext')
									{
										$sub_row .= "<tr><td width=\"35%\" style=\"white-space: normal;\"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$no.".".$sub_no.".".$sub_no_no." &nbsp;".$rssub_param->fields['lpname']." :</strong><br /><div style=\" margin-left:40\">".$subresult."</div></td></tr>";
									}
									else
									{
										$sub_row .= "<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.".".$sub_no.".".$sub_no_no." &nbsp;".$rssub_param_sub->fields['lpname']."</td><td>".$subresult_sub."</td><td align='center'>".$rssub_param_sub->fields['lpsatuan']."</td><td>".$sub_nnormal[$id][$k]."</td></tr>";
                                    }
									$sub_no_no++;
                                }
                                
                            }
                        }
                        $sub_no++;
                    } 
                }
                
                if($rs->fields['lpid_parent']!='') $no++;
				       		   
				$tpl->assignDynamic('row_detail',array(
					'VGROUP'		=> $group,
					'VNAMA_PARAM'	=> $nama_param,
					'VFLAG'			=> $flag,
					'VRESULT'		=> $result,
					'VSATUAN'		=> $rs->fields['lpsatuan'] ,
					'VNORMAL'		=> nl2br($nilai_normal),
                    'VMETODE_PEMERIKSAAN' => "",
                    'VSUB_PARAM'        => $sub_row
				));
				$tpl->parseConcatDynamic('row_detail');
				
				$last_lpgrname = $rs->fields['lpgrname'];
				
				$rs->moveNext();
			}
			
			$this->tpl = $tpl;				
		}/*}}}*/
		
    function sub_laboratorium_list_order_search_dt($base)/*{{{*/
    {
        $tpl=$base->_get_tpl('print_dt.html');
        $locid     = $this->get_var('locid');
        $this->_header_lab_list_detail($base,$locid,$tpl);
        $this->tpl = $tpl;
    }

	    function sub_laboratorium_list_order_search_detail ($base) /*{{{*/
    {
      //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $lang_sess = $_SESSION['language'];
      $language = $this->get_var('language', $lang_sess);
      $locid = intval($this->get_var('locid'));
      $reload = $this->get_var('reload');
      $cmbtmp = $this->get_var('cmbtmp');
      $view_only = $this->get_var('vo');
      $draft = $this->get_var('draft');
      $is_merge = $this->get_var('is_merge');
	  $is_pa = $this->get_var('is_pa', '', 'txt');
      $is_hide = $this->get_var('is_hide', '', 'txt');

      if($ret['result'] === FALSE) {
        die($ret['ch']);
      }

      // jika reload filter lagi tampilannya
      if ($reload == 1)
      {
        $print = $this->get_var('toprint');
        $to_print = '0';

        if ($print != '')
        {
          foreach ($print as $p => $i)
            $to_print .= ', '.$p;

          $sql_to_print = " AND aa.lpid IN ($to_print)";
        }
      }
	
      if ($is_pa == 'true')
		$tpl = $this->_get_tpl('print_laboratory_pa.html', $language);
	  elseif ($cmbtmp == 'tmptext')
        $tpl = $this->_get_tpl('print_laboratory_text.html', $language);
      else
        $tpl = $this->_get_tpl('print_laboratory.html', $language);

      $tpl->defineDynamicBlock('row_detail');
      $tpl->defineDynamicBlock('row_setting');

      $this->info_rs($base, $tpl);
      $this->_infors($base, $tpl);

      $this->_header_lab_list_detail($base, $locid, $tpl);

      $tpl->assign(array(
        'reload'        => $this->getLang('Reload', $language),
        'selecttmpnormal'   => $cmbtmp == 'tmpnormal' ? 'selected="selected"': '',
        'selecttmptext'     => $cmbtmp == 'tmptext' ? 'selected="selected"' : '',
        'VIEW_ONLY'       => $view_only == 1 ? 'none' : '',
        'VIEW_EDIT'       => $view_only == 1 ? '' : 'none',
        'TBLSIZE'         => $view_only == 1 ? '70%' : '100%',
                'METODE_PEMERIKSAAN'  => $this->getLang('Metode Pemeriksaan', $language),
                'COMBO_LANG'      => $this->_get_combo_language($base, $language),
                'DISP_MERGE'      => $is_merge=='t' ? 'none' : '',
		'VLOCID'        => $locid,
		'DISP_UPLOAD'      => $is_hide=='t' ? 'none' : '',
      ));

      //check bill status alert
      $bill_status = $this->check_bill_status_lab($base, $locid);
      if (strtolower($bill_status) == 'belum bayar')
        $bill_status_alert = "if(!confirm('Status tagihan pasien belum lunas\\nTeruskan Print Hasil?')) return false;";
      else
        $bill_status_alert = "";

      $tpl->assign(array(
        'BILL_STATUS_ALERT' => $bill_status_alert,
      ));

      $sqls = "SELECT blood_no, urine_no, stool_no, bodyfluid_no, get_name(verify_id) AS vername, verify_time FROM laboratory_order_chem WHERE locid = ".$locid;
      $rs = $base->dbQuery($sqls);
	

      if ($rs->EOF)
      {
        $tpl->assign(array(
          'VBLOODNO'    => '-',
          'VURINENO'    => '-',
          'VSTOOLNO'    => '-',
          'VBODYFLUIDNO'  => '-',
          'VVERIFY'     => '-',
          'VVERIFYDATE'   => '-',
        ));
      }

      while (!$rs->EOF)
      {
        $datever = split(' ', $rs->fields['verify_time']);

        $tpl->assign(array(
          'VBLOODNO'    => $rs->fields['blood_no'],
          'VURINENO'    => $rs->fields['urine_no'],
          'VSTOOLNO'    => $rs->fields['stool_no'],
          'VBODYFLUIDNO'  => $rs->fields['bodyfluid_no'],
          'VVERIFY'     => $rs->fields['vername'],
          'VVERIFYDATE'   => $datever[0],
        ));

        $rs->MoveNext();
      }

      // untuk setting print
      $sql = " SELECT a.lodid, a.locid, b.finish_date, b.finish_note, c.lpid, a.lpid_parent,
              e.lpgrname, c.lpname, a.result, c.lpsatuan, c.data, a.subdata, a.is_printable,
              a.nnormal_sub, a.nnormal, c.urutan, e.lpgid
          FROM laboratory_order_chem_detail a, laboratory_order_chem b, laboratory_param c, lab_paramgroup e
          WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = e.lpgid AND a.locid = $locid
            AND a.lpid_parent IS NULL AND a.id_parent = 1
          ORDER BY a.no_urut, c.lpgid";
      $rs = $base->dbQuery($sql);

      while (!$rs->EOF)
      {
        if ($last_lpgrname != $rs->fields['lpgrname'])
        {
          $groupsetting = '<tr class="hideme">
                    <td class="label" colspan = "2"> '.$rs->fields['lpgrname'].'</td>
                  <tr>';
        }
        else
          $groupsetting = '';
        //echo "<br>".$rs->fields['lpgrname']." ".$rs->fields['lpgrname'];
        if ($reload == 1)
        {
          if ($print[$rs->fields['lpid']] == 't') $checked = ' checked="checked" ';
          else $checked = ' ';
        }
        else
          $checked = ' checked="checked" ';

        $tpl->assignDynamic('row_setting', array(
          'checked'     => $checked,
          'GROUPSETTING'    => $groupsetting,
          'VARTOCHECK'    => $strlodid,
          'LODID'       => $rs->fields['lodid'],
          'LPID'        => $rs->fields['lpid'],
          'VSETPEMERIKSAAN' => $rs->fields['lpname'],
        ));

        $last_lpgrname = $rs->fields['lpgrname'];

        $tpl->parseConcatDynamic('row_setting');
        $rs->MoveNext();
      }

          $sql_lis = "SELECT a.no_urut, a.nama_pemeriksaan, a.hasil, a.normal,
                      a.unit, a.type, a.metode, a.flag
                    FROM lab_hasil a
                    WHERE a.no_kunjungan = ?
                    ORDER BY a.no_urut";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs_lis = $base->db->Execute($sql_lis,array($locid));
	
          if($rs_lis->EOF)
	  {
	
            $sql_param = "SELECT *
              FROM (SELECT a.lodid, a.locid, b.finish_date, b.finish_note, c.lpid, b.regpid AS reg_pas,
                  (CASE WHEN a.lpid_parent IS NULL THEN
                    a.lpid
                  ELSE
                    a.lpid_parent
                  END) AS lpid_header, a.lpid_parent,
                  (CASE WHEN a.lpid_parent IS NULL THEN
                    e.lpgrname
                  ELSE
                    (SELECT y.lpgrname FROM laboratory_param x, lab_paramgroup y WHERE x.lpgid = y.lpgid AND x.lpid = a.lpid_parent)
                  END) AS lpgrname, c.lpname, a.result, a.result_note, c.lpsatuan, c.data, c.nreff,
                    a.subdata, a.is_printable, a.id_parent, a.no_urut, a.nnormal_sub, a.nnormal, c.urutan,
                    e.lpgid, c.tipe_hasil, a.is_deplo, c.kode_lis, b.order_note, b.diag_klinik, b.order_date, b.valid_date
                FROM laboratory_order_chem_detail a, laboratory_order_chem b, laboratory_param c
                LEFT JOIN lab_paramgroup e ON c.lpgid = e.lpgid
                WHERE a.locid = b.locid AND a.lpid = c.lpid AND a.locid = $locid AND a.id_parent = 1) AS aa
              WHERE 1 = 1 $sql_to_print
              ORDER BY aa.lpgid, aa.urutan, aa.lodid, aa.no_urut, aa.id_parent, aa.lpid_header, aa.lpid_parent DESC, LOWER(aa.lpname)";
        $rs = $base->dbQuery($sql_param);

        $last_lpgrname = '';
              $no = 1;
              $tpl->assign('VNOTE', $rs->fields['finish_note']);
              $tpl->assign('VNOTECLINIC', $rs->fields['order_note']);
              $tpl->assign('VDIAG', $rs->fields['diag_klinik']);
	
        while (!$rs->EOF)
        {
          // Tembak Result Dari LIS
          

          if ($last_lpgrname != $rs->fields['lpgrname'] && $rs->fields['id_parent'] == 1)
          {
                      $nmgrup = explode("[", $rs->fields['lpgrname']);
                      $nemgrup = TRIM($nmgrup[0]);
            $group = '<tr class="hideme">
                  <td colspan="3" class="label"> <i>'.$rs->fields['lpgrname'].'</i></td>
                <tr>';
          }
          else
            $group = '';

          $nilai_normal = $rs->fields['nnormal'];
                  $is_header = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs->fields['lpid']);
                  $nilai_normal = $is_header == 't' ? '' : $nilai_normal;

          $result_raw = $this->_get_nilai_hasil($rs->fields['tipe_hasil'], $rs->fields['result']); //$this->myprint_r($result);
	  $result = nl2br($result_raw);
      if ($result == 'Negatif') $result = "Negative";
      if ($result == 'Positif') $result = "Positif".$rs->fields['result_note'];
                  if ($result == 'Reactive') $result .= " (".$rs->fields['result_note'].")";

          $flag_rev = $this->_get_flagging($base, $rs->fields['lpid'], $rs->fields['tipe_hasil'], $rs->fields['nnormal'], $result);
          if ($flag_rev == '*')
          {
            $flag_rev = '<font color="#FF0000">'.$flag_rev.'</font>';
            $result = '<font color="#FF0000">'.$result.'</font>';
          }

          $sql_child = "SELECT a.*, b.*, c.kode_lis
                FROM laboratory_order_chem_detail a, laboratory_param_detail b, laboratory_param c
                WHERE a.locid = $locid AND a.lpid_parent = b.lpid_parent AND a.lpid = b.lpid AND c.lpid = a.lpid
                  AND b.lpid_parent = ".$rs->fields['lpid']." AND a.lpid_parent = ".$rs->fields['lpid']."
                  AND a.id_parent = 2 AND a.no_urut = ".$rs->fields['no_urut']."	
                ORDER BY b.lpid_urut";
          $rs_child = $base->dbquery($sql_child);
 //echo "CHILD: ".$sql_child."<br>";
          $sub_no = 1;
          $sub_row = "";
         while (!$rs_child->EOF && $is_header == 't')
          {
            // Tembak Result Dari LIS 

            $tipe_hasil2 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
            $lpname2 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
            $new_lpname2 = $lpname2;
                      $lp_name2 = explode("[", $lpname2);
                      $lpname2  = TRIM($lp_name2[0]);


      //echo print_r($lp_name2);

                      $nilai_normal2 =  $view_only == 1 ? '' : $rs_child->fields['nnormal'];
            $is_header2 = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
                      $nilai_normal2 = $is_header2 == 't' ? '' : $nilai_normal2;

                      $result2_raw = $this->_get_nilai_hasil($tipe_hasil2, $rs_child->fields['result']);
		      $result2 = nl2br($result2_raw);
                      if ($result2 == 'Negatif') $result2 = "Negative";
                      if ($result2 == 'Positif') $result2 = "Positif".$rs_child->fields['result_note'];
            if ($result2 == 'Reactive') $result2 .= " (".$rs_child->fields['result_note'].")";

            $flag_rev2 = $this->_get_flagging($base, $rs_child->fields['lpid'], $tipe_hasil2, $rs_child->fields['nnormal'], $result2);
            $sat2 = $is_header2 == 't' ? '' : $base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
            if ($flag_rev2 == '*')
            {
              $flag_rev2 = '<font color="#FF0000">'.$flag_rev2.'</font>';
              $result2 = '<font color="#FF0000">'.$result2.'</font>';
            } 

            $col_leitis = $rs_child->fields['nilai_leitis'] == 't' ? 'background-color: #DA70D6; color: white;' : '';

            if ( $view_only == 1) {
              $sub_row .= "<tr class='hideme'>
                    <td>".$new_lpname2."</td>
                    <td style='text-align: left; display:none;".$col_leitis."'>".$result2.' '.$flag_rev2."</td> 
                  </tr>";
            }
else{
            $sub_row .= "<tr class='hideme'>
                    <td>".$new_lpname2."</td>
                    <td style='text-align: left; ".$col_leitis."'>".$result2.' '.$flag_rev2."</td> 
                  </tr>";
                }

            $sql_child3 = "SELECT a.*, b.*, c.kode_lis
                  FROM laboratory_order_chem_detail a, laboratory_param_detail b, laboratory_param c
                  WHERE a.locid = $locid AND a.lpid_parent = b.lpid_parent AND a.lpid = b.lpid AND c.lpid = a.lpid
                    AND b.lpid_parent = ".$rs_child->fields['lpid']." AND a.lpid_parent = ".$rs_child->fields['lpid']."
                    AND a.id_parent = 3
                  ORDER BY b.lpid_urut";
            $rs_child3 = $base->dbquery($sql_child3);



            $sub_no3 = 1;
           while (!$rs_child3->EOF && $is_header2 == 't')
            {
              // Tembak Result Dari LIS
              

              $tipe_hasil3 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$rs_child3->fields['lpid']);
              $lpname3 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = ".$rs_child3->fields['lpid']);
        $lpname_3 = $lpname3;
        $lp_name3 = explode("[", $lpname3);
                          $lpname3  = TRIM($lp_name3[0]);
                          $nilai_normal3 = $rs_child3->fields['nnormal'];
              $is_header3 = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs_child3->fields['lpid']);
              $nilai_normal3 = $is_header3 ==  't' ? '' : $nilai_normal3;

	      $result3_raw = $this->_get_nilai_hasil($tipe_hasil3,$rs_child3->fields['result']);
	      $result3 = nl2br($result3_raw);
                          if ($result3 == 'Negatif') $result3 = "Negative";
                          if ($result3 == 'Positif') $result3 = "Positif".$rs_child3->fields['result_note'];
              if ($result3 == 'Reactive') $result3 .= " (".$rs_child3->fields['result_note'].")";

              $flag_rev3 = $this->_get_flagging($base, $rs_child3->fields['lpid'], $tipe_hasil3, $rs_child3->fields['nnormal'], $result3);
              $sat3 = $is_header3 == 't' ? '' : $base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid = ".$rs_child3->fields['lpid']);
              if ($flag_rev3 == '*')
              {
                $flag_rev3 = '<font color="#FF0000">'.$flag_rev3.'</font>';
                $result3 = '<font color="#FF0000">'.$result3.'</font>';
              } 

              $col_leitis = $rs_child3->fields['nilai_leitis'] == 't' ? 'background-color: #DA70D6; color: white;' : '';

               if ($view_only == 1) {
                    $sub_row .= "<tr class='hideme'>
                      <td>".$lpname_3."</td>
                      <td style='text-align: left;display:none; ".$col_leitis."'>".$result3.' '.$flag_rev3."</td>
                    </tr>";
               }else{
               $sub_row .= "<tr class='hideme'>
                      <td>".$lpname_3."</td>
                      <td style='text-align: left; ".$col_leitis."'>".$result3.' '.$flag_rev3."</td> 
                    </tr>";
               }

             $sql_child4 = "SELECT a.*, b.*, c.kode_lis
                    FROM laboratory_order_chem_detail a, laboratory_param_detail b, laboratory_param c
                    WHERE a.locid = $locid AND a.lpid_parent = b.lpid_parent AND a.lpid = b.lpid AND c.lpid = a.lpid
                      AND b.lpid_parent=".$rs_child3->fields['lpid']." AND a.lpid_parent = ".$rs_child3->fields['lpid']." AND a.id_parent = 4
                    ORDER BY b.lpid_urut";
              $rs_child4 = $base->dbquery($sql_child4);

              $sub_no4 = 1;
              while (!$rs_child4->EOF && $is_header3 == 't')
              {
                // Tembak Result Dari LIS
               

                $tipe_hasil4 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$rs_child4->fields['lpid']);
                $lpname4 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = ".$rs_child4->fields['lpid']);
                              $lp_name4 = explode("[", $lpname4);
                              $lpname4 = TRIM($lp_name4[0]);
                              $nilai_normal4 = $rs_child4->fields['nnormal'];
                $is_header4 = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs_child4->fields['lpid']);
                $nilai_normal4 = $is_header4 == 't' ? '' : $nilai_normal4;

                $result4_raw = $this->_get_nilai_hasil($tipe_hasil4, $rs_child4->fields['result']);
		$result4 = nl2br($result4_raw);
                              if ($result4 == 'Negatif') $result4 = "Negative";
                              if ($result4 == 'Positif') $result4 = "+".$rs_child4->fields['result_note'];
                if ($result4 == 'Reactive') $result4 .= " (".$rs_child4->fields['result_note'].")";

                $flag_rev4 = $this->_get_flagging($base, $rs_child4->fields['lpid'], $tipe_hasil4, $rs_child4->fields['nnormal'], $result4);
                $sat4 = $is_header4 == 't' ? '' : $base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid = ".$rs_child4->fields['lpid']);
                if ($flag_rev4 == '*')
                {
                  $flag_rev4 = '<font color="#FF0000">'.$flag_rev4.'</font>';
                  $result4 = '<font color="#FF0000">'.$result4.'</font>';
                }


                $col_leitis = $rs_child4->fields['nilai_leitis'] == 't' ? 'background-color: #DA70D6; color: white;' : '';

                $sub_row .= "<tr class='hideme'> 
                        <td>".$lpname4."</td>
                        <td style='text-align: left; ".$col_leitis."'>".$result4.' '.$flag_rev4."</td> 
                      </tr>";

                $sub_no4++;
                $rs_child4->MoveNext();
              }
             $sub_no3++;
              $rs_child3->MoveNext();
            }

            $sub_no++;
            $rs_child->MoveNext();
          }

                  $lpnem = explode("[", $rs->fields['lpname']);
                  $xlpnem = TRIM($lpnem[0]);


	
		
          $tpl->assignDynamic('row_detail', array(
            'VGROUP'        => $group,
            'VNAMA_PARAM'     => '<b>'.$xlpnem.'</b>',
            'VFLAG'         => $flag,
            'VRESULT'       =>  $result.' '.$flag_rev,
            'VSATUAN'       => $is_header == 't' ? '' : $rs->fields['lpsatuan'],
            'VNORMAL'       => nl2br($nilai_normal),
            'VKET'          => $rs->fields['is_deplo'] == 't' ? 'Duplo' : '',
            'VMETODE_PEMERIKSAAN' => $rs->fields['metode'],
            'VSUB_PARAM'          => $sub_row,
            'COL_LEITIS'      => $rs->fields['nilai_leitis'] == 't' ? 'background-color: #DA70D6; color: white;' : '',

          ));

          $no++;
          $last_lpgrname = $rs->fields['lpgrname'];

          $tpl->parseConcatDynamic('row_detail');
          $rs->MoveNext();
        }
        } else { // ada data dari LIS
          
          while(!$rs_lis->EOF)
          {
            $output = mb_convert_encoding($rs_lis->fields['unit'], 'UTF-8', 'WINDOWS-1252');
            $rs_lis->fields['unit'] = htmlentities($output);

            if($rs_lis->fields['type'] == 'H') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']).'</b>';
            elseif($rs_lis->fields['type'] == 'P') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']).'</b>';
            else $pemeriksaan = str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']);

            $hasil = $rs_lis->fields['hasil'];
            // if ($rs_lis->fields['flag'] == 'H') $hasil = '<span style="color:#f00; display: unset; font-size: 12px;">'.$rs_lis->fields['hasil'].' *</span>';
            if ($rs_lis->fields['flag'] != '') $hasil = '<span style="color:#f00; display: unset; font-size: 12px;">'.$rs_lis->fields['hasil'].' *</span>';

            $tpl->assignDynamic('row_detail',array(
              'VGROUP'    => '',
              'VNAMA_PARAM' => $pemeriksaan,
              //'VFLAG'     => $flag,
              'VRESULT'   => $hasil,
              'VSATUAN'   => $rs_lis->fields['unit'],
              'VNORMAL'   => nl2br($rs_lis->fields['normal']),
              //'VKET'      => ($rs->fields['is_deplo'] == 't') ? 'Duplo' : '',
              'VMETODE_PEMERIKSAAN' => $rs_lis->fields['metode'],
              'VSUB_PARAM'        => ''
            ));

            $tpl->parseConcatDynamic('row_detail');
            $rs_lis->moveNext();
          }

        }

		 // --- Tambahan untuk menampilkan hasil upload file ---
          $pid = $base->dbGetOne("SELECT r.pid FROM laboratory_order_chem l
                                                INNER JOIN regpatient r ON l.regpid = r.regpid
                                                WHERE l.locid = $locid");

          $regpid = $base->dbGetOne("SELECT l.regpid FROM laboratory_order_chem l
                                                WHERE l.locid = $locid");
          //echo $regpid;       
          //die ("here pid");

          $pid_folder0 = $this->resize_string_width($pid, 10, "0");
          $upload_path = KCFG_BASEDIR . "/medical_documents/uploads/" . $pid_folder0;
		  //      echo $upload_path;
		  
          $upload_rows = '';
          if (is_dir($upload_path) && is_readable($upload_path)) {
		   $pid_clean = preg_replace('/[^0-9]/', '', $pid);
		   $regpid_clean = preg_replace('/[^0-9]/', '', $regpid);
		   $pattern = sprintf('%s/*_%s_%s_452_*', $upload_path, $pid_clean, $regpid_clean);
                   $all_files = glob($pattern, GLOB_NOSORT);

                  // Jika hanya mau PDF:
                  $files = array_filter($all_files, function($f){
                          return strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'pdf';
                  });

                  if ($files) {
                          foreach ($files as $f) {
                                  $fname = basename($f);
                                  $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                                  $view_link = '';

                                  // Jika PDF, tampilkan dalam iframe
                                  if ($ext == 'pdf') {
                                           $view_link = "
										<div style='page-break-before: always; text-align:center; margin-top:20px;'>
											<iframe
												src='medical_documents/uploads/{$pid_folder0}/{$fname}'
												width='100%'
												height='1100px'
												style='border:none;'>
											</iframe>
										</div>
									";
                                  }
                                  // Jika gambar, tampilkan dengan <img>
                                  elseif (in_array($ext, ['jpg','jpeg','png','bmp','tif'])) {
                                          $view_link = "<img src='medical_documents/uploads/{$pid_folder0}/{$fname}' style='max-width:100%; margin-bottom:20px;' />";
                                  }
                                  else {
                                          // Format lain — tampilkan sebagai link
                                          $view_link = "<a href='medical_documents/uploads/{$pid_folder0}/{$fname}' target='_blank'>{$fname}</a>";
                                  }

                                  $upload_rows .= "<div class='upload-section'>
                                  {$view_link}
                                  </div>";
                          }
                  } else {
                          $upload_rows = "<p><i></i></p>";
                  }

                  $tpl->assign('UPLOAD_SECTION', $upload_rows);
          } else {
                  $tpl->assign('UPLOAD_SECTION', "<p><i></i></p>");
          }

      $this->tpl = $tpl;
    } /*}}}*/

		function sub_laboratorium_list_order_search_detail_OLD($base)/*{{{*/
		{
			if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
			$locid     = $this->get_var('locid');
			$reload    = $this->get_var('reload');
			$cmbtmp    = $this->get_var('cmbtmp');
			$view_only = $this->get_var('vo');
            $draft     = $this->get_var('draft');
			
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
				
			$tpl->defineDynamicBlock('row_detail');
			$tpl->defineDynamicBlock('row_setting');
				
			$this->_header_lab_list_detail($base,$locid,$tpl);
			
			$tpl->assign(array(
					'reload' 			=> $base->getLang('Reload'),
					'selecttmpnormal'	=> ($cmbtmp == 'tmpnormal') ? 'selected="selected"': '',
					'selecttmptext'		=> ($cmbtmp == 'tmptext') ? 'selected="selected"' : '',
					'VIEW_ONLY'			=> ($view_only==1) ? 'display: none;' : '',
                    'METODE_PEMERIKSAAN'  => $base->getLang('Metode Pemeriksaan'),
					'VLOCID' => $locid
			));
			
			//check bill status alert
			$bill_status = $this->check_bill_status_lab($base, $locid);
			if(strtolower($bill_status)=='belum bayar')
			{
				$bill_status_alert = "if(!confirm('Status tagihan pasien belum lunas\\nTeruskan Print Hasil?')) return false;";
			}
			else
			{
				$bill_status_alert = "";
			}
			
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
						'VBODYFLUIDNO'	    => '-',
						'VVERIFY' 			=> '-',
						'VVERIFYDATE' 	    => '-',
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
			
			//untuk setting print
			
			$sql = "SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,a.lpid_parent,e.lpgrname,
																c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable
																,a.nnormal_sub,a.nnormal, c.urutan,e.lpgid
							FROM 	laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c, lab_paramgroup e ,laboratory_param_detail f
							WHERE 	a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid=".$locid." AND a.lpid_parent is null
							ORDER BY a.no_urut,c.lpgid,f.lpid_urut";
			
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
							(SELECT 	a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,b.regpid as reg_pas,
											CASE when a.lpid_parent is null then
													a.lpid
											ELSE
												  a.lpid_parent
											END	as lpid_header,a.lpid_parent,
											
										CASE when a.lpid_parent is null then
											e.lpgrname
										ELSE
											(select y.lpgrname from laboratory_param x,lab_paramgroup y where x.lpgid= y.lpgid AND x.lpid = a.lpid_parent)
										END as lpgrname,
										c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable,a.id_parent,a.no_urut
										,a.nnormal_sub,a.nnormal, c.urutan,e.lpgid, c.tipe_hasil
							FROM 	laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c
                            LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
							WHERE 	a.locid=b.locid AND a.lpid=c.lpid AND a.locid=".$locid." ) as aa	
						ORDER BY aa.lodid,aa.lpgid,aa.no_urut,aa.id_parent,aa.lpid_header,aa.lpid_parent DESC,aa.urutan,LOWER(aa.lpname)";
						//echo "<pre>$sql_param</pre>";
			$rs = $base->dbquery($sql_param);
			$last_lpgrname = '';
            
            $no =1;
			$sub_no=1;
			$sub_no2=1;
            $tpl->assign('VKET',$rs->fields['finish_note']);
			while(!$rs->EOF)
			{
				if(($last_no_urut != $rs->fields['no_urut']) && ($last_id_parent > 1) && ($rs->fields['id_parent']==1))
				{					
					$no =1;
					$sub_no=1;
					$sub_no2=1;
				}
				
				if(($last_lpgrname != $rs->fields['lpgrname']) && ($rs->fields['id_parent']==1))	
				{
					$group = '<tr>
											<td colspan="6" class="label"> '.$rs->fields['lpgrname'].'
											</td>
										<tr>';
				}
				else
				{
					$group = '';
				}
				
				if($rs->fields['id_parent']==1)
				{
					$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
				}
				else if($rs->fields['id_parent']==2)
				{
					$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'. '.$rs->fields['lpname'];
					$no++;
				}
				else if($rs->fields['id_parent']==3)
				{
					if($vno ==1){$vno=$no;}else{$vno=$no-1;}
					$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; '.$vno.'.'.$sub_no.' '.$rs->fields['lpname'];
					$sub_no++;
				}
				else if($rs->fields['id_parent']==4)
				{
					if($sub_no ==1){$vsub_no=$sub_no;}else{$vsub_no=$sub_no-1;}
					$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'.'.$vsub_no.'.'.$sub_no2.' '.$rs->fields['lpname'];
					$sub_no2++;
				}
				else
				{
					if($rs->fields['lpid_parent']!='')
					{
						$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'. '.$rs->fields['lpname'];
					}
					else
					{
						$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
					}
				}
				
				$nreff = explode('::',$this->_get_nilai_normal2($base,$rs->fields['reg_pas'],$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['result']));
				#var_dump($nreff);		
				$vmin = ($nreff[0] == null)?0:$nreff[0];
				$vmax = $nreff[1];
				$nilai_normal = $rs->fields['nnormal'];//$nreff[2];
                //$nilai_normal = $rs->fields['nnormal'];
				$flag = $nreff[3];
					
				
                $is_header     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs->fields['lpid']);
                    
                $nilai_normal  = ($is_header=='t')?'':$nilai_normal;
                    
				$result = $this->_get_nilai_hasil($rs->fields['tipe_hasil'],$rs->fields['result']);
				/*if ($result != '')
				$result = '<div style="styles:clear">
							<textarea  name="result'.$rs->fields['lodid'].'" rows="2" style="width: 80%;" true>'.$result.'</textarea>
						 <div style="styles:clear">';*/
																	
				 $sub_row ='';
				
				$flag_rev = $this->_get_flagging($base,$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['nnormal'],$result); 
				        		   
				$tpl->assignDynamic('row_detail',array(
					'VGROUP'		=> $group,
					'VNAMA_PARAM'	=> $nama_param.' '.$flag_rev,
					'VFLAG'			=> $flag,
					'VRESULT'		=> $result,
					'VSATUAN'		=> ($is_header=='t')?'':$rs->fields['lpsatuan'] ,
					'VNORMAL'		=> nl2br($nilai_normal),
                    'VMETODE_PEMERIKSAAN' => "",
                    'VSUB_PARAM'        => $sub_row
				));
				$tpl->parseConcatDynamic('row_detail');
				
				$last_lpgrname = $rs->fields['lpgrname'];
				$last_no_urut = $rs->fields['no_urut'];
				$last_id_parent = $rs->fields['id_parent'];
				$rs->moveNext();
			}
			
			$this->tpl = $tpl;				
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
	
	function print_parent_first($base,&$tpl,&$row,$arr_header,$arr_data)/*{{{*/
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
	
	#add by zuly untuk insert data history print
	
	function sub_laboratorium_list_order_search_detail_print($base)/*{{{*/
	{	
		//$base->db->debug=true;	
		$locid=$this->get_var('locid');
		$print = $this->get_var('print');
		if($print=='yes') {			
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$print_ket = $this->get_var('print_again');
			
			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			#var_dump($sql);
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
				$rec['note'] 		= $print_ket;
				
				$sql = "SELECT * FROM lab_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
				die('<script language="javascript">
					window.opener.new_print();
					window.close();
				</script>');
				
			}
		} else {
			//$sql = "select is_printable from lab_order_chem_detail where ";
		
			$tpl = $base->_get_tpl('laboratorium_list_order_search_detail_print.html');					
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			
			$tpl->assign(array(
				'TITLE'		=>	$base->getLang('Otorisasi untuk print kembali hasil laboratory'),
				'PASSWORD'	=>	$base->getLang('Password'),
				'ALERTMSG'	=>  $base->getLang('Print Hasil Laboratorium'),
				'LOGIN'		=>	$base->getLang('Submit'),
				'CLOSE'		=>	$base->getLang('Tutup'),
				'KET'		=>  $base->getLang('Keterangan'),
				'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
				'LOCID'		=>  $locid,
				'SID'		=>  MYSID,
			));
		
			$this->tpl = $tpl;
		}
	 }
	
	function sub_print_hasil_ins($base)
	{
		#$base->db->debug=true;
		$lphid=$base->dbGetOne("SELECT MAX(lphid) From lab_print_history");
		$locid=$this->get_var('locid');
		$name_create=$_SESSION['userdata']->real_name;
		$create_id = $_SESSION['userdata']->pid;
		$create_time = date('d-m-Y H:m:s');
		$ip = $_SERVER['REMOTE_ADDR'];
		if($lphid == '')
		{
			$lphid_new = 1;
		}
		else
		{
			$lphid_new = $base->dbGetOne("SELECT nextval('lab_print_history_lphid_seq')");
		}
		
		$rec['lphid'] 		= $lphid_new;
		$rec['user_name'] 	= $name_create;
		$rec['ip_address'] 	= $_SERVER['REMOTE_ADDR'];
		$rec['locid'] 		= $locid;
		$rec['create_id'] 	= $create_id;
			
		$sql = "SELECT * FROM lab_print_history WHERE 1=2";
		$rd  = $base->dbquery($sql);
		$sqli = $base->db->getInsertSQL($rd,$rec);
		$base->dbQuery($sqli);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		die("<script>window.close();</script>");
	}
}
?>
