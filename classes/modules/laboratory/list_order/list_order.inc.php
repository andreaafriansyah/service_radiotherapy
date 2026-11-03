<?php
/**
 * Luki R <luki@terakorp.com>
 * Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class list_order extends laboratory
{
	var $upload_dir = "medical_documents/uploads/";

	function sub_laboratorium_list_order($base,$locid="")/*{{{*/
	{			
			//if($_SESSION['userdata']->pid==1)$base->db->debug = true;			
			$tpl = $base->_get_tpl('laboratory_list_order.html');
			$exc = $this->get_var('exc');
			$jpid = $this->get_var('jpid', '0', 'txt');

			if($exc=='t')
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laboratory_list_order_excel.xls');
				$tpl = $base->_get_tpl('laboratory_list_order_excel.html');
				
				$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
				$fd 		= fopen ($filename, "r");
				$css 		= fread ($fd, filesize ($filename));
				fclose ($fd);			
			
					$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
				$fd 		= fopen ($filename, "r");
				$css 		.= fread ($fd, filesize ($filename));
				fclose ($fd);
				
				/*$newtpl     = $base->_get_tpl('one_var.html');
				$newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
				$newtpl->parseConcat();*/
			}
			
			$no_reg = $this->get_var('no_reg');
			if($this->get_var('nm_rm') != '')
			{
				$no_id = substr($this->get_var('nm_rm'),0,-9);
				if($no_id == '9000')
				{
					$rm_pas = substr($this->get_var('nm_rm'),-9);
				}
				else
				{
					$rm_pas = $this->get_var('nm_rm');
				}
			}
			
			$pid = preg_replace("/\D/","",$rm_pas);			
			$locid =@intval($this->get_var('locid'));
			$name_real =strtolower(trim($this->get_var('name_real')));
			$name_real = str_replace("'","''",$name_real);
			$var_temp=$this->get_var('var_temp');
			$stgl_order = $this->get_var('stanggal_order',date('d-m-Y',strtotime('-1 week')));
			$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
			$tes = $this->get_var('list_psn','Semua');
			$did_ugd = $this->get_var('did_ugd');
			$is_inp = $this->get_var('is_inp');
			$room_id = $this->get_var('room_id');
			$status_bill = $this->get_var('status_bill', 'x');

			$list_pasien[0]="Semua";
			$list_pasien[1]="Pasien Bebas";
			$list_pasien[2]="Pasien Dengan RM";
			
			$jenis_psn= "<select name='list_psn' id='list_psn' >";
			$i=0;
			foreach($list_pasien as $row) {	
				if($row=="$tes") $selected = 'selected';
					else $selected = '';	
				$jenis_psn .= "<option value='$row' $selected>$row</option>";	
				$i++;
				}	
			$jenis_psn .= "</select>";
			
			$tpl->assign('VLISTPASIEN', $jenis_psn);
			$tpl->assign('VALLISTPASIEN', $tes);
		
			$ifirm_id = $this->get_var('ifirm_id');
			$rs_f = $base->dbQuery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name");
			$cbfirm = $rs_f->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');
			$tpl->assign('CBFIRM', $cbfirm);
			
			if($var_temp!=0)
			{
				$locid2='';		
				$name_real2='';
				$pid2='';
				$jenis_psn='';
			}
			else
			{
				$locid2=$this->get_var('locid');
				$name_real2=$this->get_var('name_real');
				$pid2=$pid;
			}

			$d = new DateParse;
			
			if($locid=='' || $this->get_var('is_finished')!='t')
				$tpl->assign("JAVA","");
			else
			{
					$tpl->assign("JAVA","<script language=\"javascript\">if (confirm('".$base->getLang('Print Hasil Pemeriksaan')." ?')) popFullScreen('print2.php?mod=laboratorium_list_order_search_detail&locid={$locid}&".MYSID."');</script>");
			}
			
			$konfirmasi = $this->get_var("konfirmasi","0");
			/*$sql_konfirm = $base->dbQuery("SELECT 'Belum Konfirmasi' as status,1 as kode)
										 	UNION ALL
										 	(SELECT 'Konfirmasi' as status,2 as kode)");
			$cb_status = $sql_konfirm->getMenu2('konfirmasi',$konfirmasi,false,false,0, 'class="textbox"');*/	
            
            $sqlu = "SELECT name_formal, did FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal";
			$rsu = $base->dbQuery($sqlu);
			$cbugd = $rsu->getMenu2('did_ugd', $did_ugd, true, false, 0, 'class="textbox" id="did_ugd"');

			$sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
					SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
					SELECT 'IGD'  AS name, 'z' AS id UNION
					SELECT 'MCU'  AS name, 'm' AS id
					ORDER BY name";
			$rstp = $base->dbQuery($sqltp);
			$cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

			$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
			$rsr = $base->dbQuery($sqlr);
			$cbroom = $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"');

			$sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
					SELECT 'Lunas' AS name, 't' AS id UNION
					SELECT 'Belum Lunas'  AS name, 'f' AS id
					ORDER BY id DESC";
			$rssb = $base->dbQuery($sqlsb);
			$cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

			$tot_konfir = $base->dbGetOne("SELECT count(locid) FROM laboratory_order_chem WHERE is_valid = 'f' AND is_finished = 'f'");
			$tot_datang = $base->dbGetOne("SELECT count(locid) FROM laboratory_order_chem WHERE tgl_konfirm is null AND konfirm_id is null");
			$tot_blm_selesai = $base->dbGetOne("SELECT count(locid) FROM laboratory_order_chem WHERE is_finished = 'f'");
			$tot_now = $base->dbGetOne("SELECT count(locid) FROM laboratory_order_chem WHERE date(order_date) = date('".date('d-m-Y')."')");
			
			$tpl ->defineDynamicBlock('row');
			$tpl->assign(array(
				'TOT_KONFIR' => $tot_konfir,
				'TOT_DATANG' => $tot_datang,
				'TOT_BLM_SELESAI' => $tot_blm_selesai,
				'TOT_NOW' => $tot_now,
				'VJPID'         => $jpid,
				'NOW'	=> date('d-m-Y'),
				//'ONLOAD'			=> ($locid!="")?"if(window.confirm('Print hasil test laboratorium ?')){test(".$locid.");}":"",
				'TITLE_LIST_ORDER' =>$base->getLang('List Order Test Laboratorium'),
				'NO'				=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.RM'),
				'NAMA'			=>$base->getLang('Nama'),
				'NO_REGISTRASI'		=>$base->getLang('No.Reg.'),
				'NO_ORDER'	=>$base->getLang('No.Order'),
				'DISCHARGED'=>$base->getLang('Discharged'),
				'TGL_ORDER' =>$base->getLang('Tgl.Order'),
				'TGL_SAMPLING' =>$base->getLang('Tgl. Sampling'),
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
				'IMG7'	=> "<img src=\"images/icons/modules/mcu.png\" alt=\"".$base->getLang('mcu')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",

				// 'IMG7'	=> '<img align="absmiddle" alt="MCU" src="images/icons/modules/mcu.png" width="16" height="16" border="0" >',
				'ALT1'	=>$base->getLang('Tambah\lihat Hasil Lab'),
				'ALT2'	=>"Not Confirm",
				'ALT3'	=>"Confirmed",
				'ALT4'	=>$base->getLang('Laporan Laboratorium'),
				'ALT5'	=>$base->getLang('Pasien Keluar'),
				'ALT6'	=>$base->getLang('Hapus lab order'),
				'ALT7'	=> $base->getLang('Order dari MCU'),
				'CARI_RM'		=>$base->getLang('No.Rekam Medis'),
				'CARI_LOCID'	=>$base->getLang('No.Order'),
				'CARI_NAMA'		=>$base->getLang('Nama Pasien'),
				'FIND'			=>$base->getLang('Cari'),
				'VCARI_RM'		=> $this->get_var('nm_rm'),
				'chk0' 			=> ($konfirmasi=='0')?'selected="selected"':"",
				'chk1' 			=> ($konfirmasi=='1')?'selected="selected"':"",
				'chk2' 			=> ($konfirmasi=='2')?'selected="selected"':"",
				'chk3' 			=> ($konfirmasi=='3')?'selected="selected"':"",
				'chk4' 			=> ($konfirmasi=='4')?'selected="selected"':"",
				'all' 			=> ($konfirmasi=='all')?'selected="selected"':"",
				'belum_konfirmasi' => ($konfirmasi=='belum_konfirmasi')?'selected="selected"':"",
				'konfirmasi'	 => ($konfirmasi=='konfirmasi')?'selected="selected"':"",
				'VCARI_LOCID'	=>$locid2,//this->get_var('locid'),
				'VCARI_NAMA'	=>$name_real2,//this->get_var('name_real'),
				'VNOREG'		=> $no_reg,
				'VKONFIRMASI'	=> $cb_status,
				'JENIS_PASIEN'		=>$base->getLang('Jenis Pasien'),
				'JENIS_KONFIRMASI'  =>$base->getLang('Status Konfirmasi'),
				'SCARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
				'ECARI_TANGGAL'		=> $base->getLang('s/d'),
				'VSCARI_TANGGAL'		=> $stgl_order,
				'VECARI_TANGGAL'		=> $etgl_order,
				'CBUGD'				=> $cbugd,
				'TYPE_REG'			=> $base->getLang('Jenis Registrasi'),
				'CBTYPE_REG'		=> $cbtypereg,
				'ROOM'				=> $base->getLang('Ruangan'),
				'CBROOM'			=> $cbroom,
				'CBSTATBILL'		=> $cbstatbill,
				'SID'				=> MYSID
				));

			if($stgl_order == "") {
				$stgl_order = "01-01-1970";
			}
			
			if($konfirmasi=='0'){
				$filter_sql .= "";
			}elseif ($konfirmasi=='1') {
				$filter_sql .= " AND a.is_valid='f' AND a.is_finished = 'f'";
			}elseif ($konfirmasi=='2') {
				$filter_sql .= " AND a.is_valid='t'";
			}elseif ($konfirmasi=='3') {
				$filter_sql .= " AND a.tgl_konfirm is null AND a.konfirm_id is null ";
			}elseif ($konfirmasi=='4') {
				$filter_sql .= " AND a.tgl_konfirm is not null AND a.konfirm_id is not null ";
			}else{
				$filter_sql .= "";
			}

			if($ifirm_id!='')
				$filter_sql .= " AND b.ifirm_id = '".$ifirm_id."' ";

			if($no_reg!='')
				$filter_sql .= " AND b.no_reg = '".$no_reg."' ";
			
			if ($tes == 'Semua') 
			{
				$filter_sql .= " ";
				if ($pid != '')$filter_sql .= " AND b.pid = {$pid} ";
				if ($locid2 != '')$filter_sql .= " AND a.locid = {$locid} ";
				if ($name_real != '')$filter_sql .= " AND case when b.pid=0 then b.nama_bebas else c.name_real end ILIKE '%{$name_real}%' ";
				if (($stgl_order != '') and ($etgl_order != '')) $filter_sql.= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
			}
			if ($tes == 'Pasien Dengan RM')  
			{
				$filter_sql .= " AND b.pid !=0 ";
				if ($pid != '')$filter_sql .= " AND c.pid = {$pid} ";
				if ($locid2 != '')$filter_sql .= " AND a.locid = {$locid}";
				if ($name_real != '')$filter_sql .= " AND case when b.pid=0 then b.nama_bebas else c.name_real end ILIKE '%{$name_real}%' ";
				if (($stgl_order != '') and ($etgl_order != '')) $filter_sql.= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
			}
			if ($tes == 'Pasien Bebas')  
			{
				$filter_sql .= " AND b.pid =0";
				if ($locid2 != '')$filter_sql .= " AND a.locid = {$locid} ";
				if ($name_real != '')$filter_sql .= " AND b.nama_bebas ILIKE '%%{$name_real}%%') ";
				if (($stgl_order != '') and ($etgl_order != '')) $filter_sql.= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
			}
			//END TAMBAHAN ELFAN

			if ($did_ugd)
				$filter_sql .= " AND c.current_dept_nr = ".$did_ugd;

			if ($is_inp !='')
			{
				if ($is_inp == 'z')
					$filter_sql .= " AND b.current_dept_nr = 18";
				elseif ($is_inp == 't')
					$filter_sql .= " AND b.is_inpatient = 't'";
				elseif ($is_inp == 'f')
					$filter_sql .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
				elseif ($is_inp == 'm')
					$filter_sql .= "  AND b.current_dept_nr = 27";
			}

			if ($room_id)
				$filter_sql .= " AND TRIM(vh.room_prefix) = '$room_id'";

			if ($status_bill != 'x')
				$filter_sql .= " AND COALESCE(i.is_closed, 'f') = '$status_bill'";
			
			$order_by = " ORDER BY a.order_date asc";

			$sortby = $this->get_var('sortby');
			// $filter_sql .= ($sortby=='date' || $sortby=='')?" ,COALESCE(e.is_cito,'f') DESC, a.order_date,e.modify_time ASC ":'';
			$order_by .= ($sortby=='date' || $sortby=='')?" ,cito DESC, a.order_date ":'';
			$order_by .= ($sortby=='nama')?" ,b.name_real":'';
			$order_by .= ($sortby=='norm')?" ,b.pid":'';

			if($jpid == 1){
				$filter_sql .= " AND a.is_pa IS TRUE";
			}else{
				$filter_sql .= " AND a.is_pa IS NOT TRUE";
			}

			$sql = "SELECT format_rm(c.pid) as no_rm, c.pid, case when b.pid=0 then b.nama_bebas else c.name_real end AS name_pasien, a.locid, a.order_date, a.sampling_date, d.name_formal, e.name_real AS name_doctor,
                 f.ifirm_name, a.is_finished, b.no_reg,
                 (CASE WHEN COUNT(CASE WHEN COALESCE(i.is_closed, FALSE) IS FALSE THEN 1 ELSE NULL END) > 0 THEN 'Belum Lunas' ELSE 'Lunas' END) as status_bill,(COALESCE(vh.room_prefix, '') || ' ' || COALESCE(vh.room_nr, '')) as nama_ruangan,vh.class_name AS nama_kelas, max(case when g.is_cito='t' then 1 else 0 end) as cito, a.is_valid, a.finish_date, d.dept_code, a.order_note, a.create_id,b.referrer_dr, b.referrer_internal_dr, b.referrer_name, b.is_inpatient,b.regpid,a.konfirm_id, a.tgl_konfirm
                 , STRING_AGG('&bull; ' || gg.lpname, '<br />') AS param
     , (CASE WHEN b.pid = 0 THEN b.lahir_bebas ELSE c.date_birth END) AS tgl_lahir, vh.bed_prefix AS no_bed
		,adl.adlid
            FROM laboratory_order_chem a
                 LEFT JOIN laboratory_order_chem_detail g ON a.locid = g.locid AND g.lpid_parent IS NULL
                 LEFT JOIN laboratory_param gg ON gg.lpid = g.lpid
                 LEFT JOIN bill_patient_row h ON g.lodid = h.bill_id AND h.bphid = 4 AND a.regpid = h.regpid
                 LEFT JOIN bill_patient i ON h.bpid = i.bpid
                 JOIN regpatient b ON a.regpid = b.regpid
                 JOIN person c ON b.pid = c.pid
                 JOIN department d ON b.current_dept_nr = d.did
                 LEFT JOIN person e ON b.doctor_id = e.pid
                 LEFT JOIN insurance_firm f ON b.ifirm_id = f.ifirm_id
		 LEFT JOIN vhotel_allbed vh ON b.current_bed_nr = vh.hbid
		LEFT JOIN askep_data_list adl ON adl.locid = a.locid
            WHERE COALESCE(DATE(a.sampling_date),DATE(a.order_date)) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')
                 AND a.is_finished = 'f' {$filter_sql}
            GROUP BY no_rm, c.pid, name_pasien, a.locid, a.order_date, a.sampling_date, d.name_formal, name_doctor, f.ifirm_name, a.is_finished, b.no_reg, vh.class_name, (COALESCE(vh.room_prefix, '') || ' ' || COALESCE(vh.room_nr, '')), a.is_valid, a.finish_date, d.dept_code, a.order_note, a.create_id,b.referrer_dr, b.referrer_internal_dr, b.referrer_name, b.is_inpatient,b.regpid,a.konfirm_id, tgl_lahir, no_bed, adl.adlid
            {$order_by}";	

			//echo $sql;
			$link = "?mod=".$this->get_var('mod')."&sortby=";
			
			$tpl->assign(array(
				'ACT_BYNAMA'	=> $link."nama&".MYSID,
				'ACT_BYTGL'		=> $link."date&".MYSID,
				'ACT_BYNORM'	=> $link."norm&".MYSID,
			));
			
			//if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>';
			#$base->db->debug=true;
			
     if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    
    // add---------------


   // if($this->S['userdata']->pid == 1) echo "<pre>".$sql."</pre>";



    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('exc') == 't')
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
    


			$kosong = "<tr><td bgcolor=\"#F5F5F5\"align=\"center\" colspan=\"15\"><font color=\"red\">".$base->getLang('Tidak ada data')." !</font></td></tr>";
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
			// start dynamic 'row'
            //print_r($sql);

			$noo = 1;
			while(!$rs->EOF)
			{	
				
				$fungsi2 = '';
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
					//$dept_nr=$rs->fields['current_dept_nr'];
					//$tipe= $base->dbgetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
					$tipe = $rs->fields['dept_code'];
					if($tipe=="ugd")
					{
						$warna_inap="#F6F6F6";
						$type_kun="I.G.D";
					}
					elseif($tipe=="ponek")
					{
						$warna_inap="#F6F6F6";
						$type_kun="I.G.D Ponek";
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
						$type_kun= $rs->fields['name_formal'];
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
		 
		$is_mcu = $base->dbGetOne("SELECT is_mcu FROM laboratory_order_chem_detail WHERE locid = {$rs->fields['locid']}");
		if($is_mcu == 't')
		{
			// $btn_hapus = '<img align="absmiddle" alt="MCU" src="images/icons/modules/mcu.png">';
			$btn_hapus = "<img src=\"images/icons/modules/mcu.png\" alt=\"".$base->getLang('mcu')."\">";
			$btn_hapus .= '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
		}
		else
		{
			$btn_hapus = '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
		}
		
      if(($rs->fields['is_valid']=='f' || $rs->fields['is_valid']=='') && $rs->fields['finish_date']=='')
			{
				//$confirm= "<img src=\"images/icon/not_confirmed.gif\" alt=\"not Confirm\">";
				$confirm = $btn_hapus;//'<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
			}
			else
			{
				if($rs->fields['finish_date']=='' || 1==1) // biar kesini semua
				{
					//not confirm
					//$confirm =  "<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\">";
					$confirm = $btn_hapus;//'<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
					
				}
				else
				{
					// confirmed
					$confirm = "".$linkdetail_icon.$detail_icon."</a>".$linkimg.$img."</a>";
				}
			}
		  		$tpl->assign('KOSONG','');
				//$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));
				//$vno_rm = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>'.$base->getLang('Px Bebas').'</em>';
				
				//$bill_status_lab = $this->check_bill_status_lab($base,$rs->fields['locid']);

        // cek apakah sudah ada isi hasil dari LIS
        $sql_lis = "SELECT no_lab FROM lab_hasil WHERE no_kunjungan = '{$rs->fields['locid']}'";
        $rs_lis = $base->dbquery($sql_lis);

        if(!$rs_lis->EOF) $confirm .= '<a href="#" onclick="NewWindow(\'print.php?mod=laboratory_list_order_search_detail&locid='.$rs->fields['locid'].'&'.MYSID.'\', \'p_prn_lab\', 1024, 768, \'yes\'); return false;"><img src="images/icon/tb_print.png" style="float:none" title="Print Hasil" alt="Print Hasil" border="0"></a>';
				
        		// check acknowledge_kasir
        		if($rs->fields['status_bill']=='' && $rs->fields['acknowledge_kasir']=='t')
        			$rs->fields['status_bill'] = '<font color=red><b>Acknowledge Kasir</b></font>';


        if (($rs->fields['is_valid']=='t') && $jpid != 1) {
        	$fungsi2 .= '<li><a title="Resend LIS" href="" onclick="NewWindow(\'?row='.$this->get_var('row').'&mod=resend_sysmex&locid='.$rs->fields['locid'].'&action=edit&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Resend LIS</a></li>';
        }

        if ($rs->fields['is_finished'] == 't') {
        	$fungsi2 .= '<li><a title="Lihat/Edit Orderan" href="" onclick="otorisasi(\''.$this->get_var('row').'_'.$rs->fields['locid'].'\');return false;">Lihat/Edit Orderan</a></li>';
        }else{
        	$fungsi2 .= '<li><a title="Lihat/Edit Orderan" href="" onclick="location.replace(\'?row='.$this->get_var('row').'&mod=laboratory_list_order_edit_1&locid='.$rs->fields['locid'].'&action=edit&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Lihat/Edit Orderan</a></li>';
        }

        $fungsi2 .= '<li><a title="Print Label" href="" onclick="NewWindow(\'?row='.$this->get_var('row').'&mod=print_label_lab&cmd=print_label_lab&regpid='.$rs->fields['regpid'].'&locid='.$rs->fields['locid'].'&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Print Label</a></li>';

	if($rs->fields['adlid']){
		$fungsi2 .= '<li><a title="Formulir Patologi" href="" onclick="NewWindow(\'index5.php#m/patient/patient_medical_document/?cmd=viewAskepForm&pid='.$rs->fields['pid'].'&regnum='.$rs->fields['no_reg'].'&regpid='.$rs->fields['regpid'].'&adlid='.$rs->fields['adlid'].'&darimana=info_regis\');return false;">Formulir Patologi</a></li>';
	}

        if($rs->fields['is_finished']!='t'){
        
                if(($rs->fields['is_valid']=='f' || $rs->fields['is_valid']=='') && $rs->fields['finish_date']==''){
                	if($is_mcu == 't')
        					{
        						$fungsi2 .= '<li><a title="Cancel Order" href="" onclick="NewWindow(\'?mod=laboratory_list_order_delete&jpid='.$jpid.'&c_vr=1&locid='.$rs->fields['locid'].'&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Cancel Order</a></li>';
        					}
        					else
        					{
        						$fungsi2 .= '<li><a title="Cancel Order" href="" onclick="NewWindow(\'?mod=laboratory_list_order_delete&jpid='.$jpid.'&c_vr=1&locid='.$rs->fields['locid'].'&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Cancel Order</a></li>';        	
        					}
                }elseif ($rs->fields['finish_date']=='' || 1==1) {
                	$fungsi2 .= '<li><a title="Cancel Order" href="" onclick="NewWindow(\'?mod=laboratory_list_order_delete&jpid='.$jpid.'&c_vr=1&locid='.$rs->fields['locid'].'&\',\'transfer\',\'650\',\'440\',\'yes\');return false;">Cancel Order</a></li>';        	
                }else{
                	
                }
           }
        

				$tpl->assignDynamic('row',array(
				'VFUNGSI2' => $fungsi2,
				'DISP' => ($rs->fields['is_valid']=='t' && $rs->fields['konfirm_id']!='' && $rs->fields['current_dept_nr']==27 ) ? '' : 'none', 
				'NOO'		=> $noo++,
				'VKONFIRMASI_DATANG' => ($rs->fields['konfirm_id']) ? 'user : '.$base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['konfirm_id']).'<br>date : '.$rs->fields['tgl_konfirm'] : '',
				'VKONFIRMASI_ORDER_STAT' => ($rs->fields['is_valid'] == 't') ? '<font color="black">Confirmed</font>' : '<font color="red">Unconfirmed</font>',
				'VKONFIRMASI_ORDER_STYLE' => ($rs->fields['is_valid'] == 't') ? 'background: #83ff92' : 'background: #ff7e7e',
				'VKONFIRMASI_ORDER' => ($rs->fields['user_konfirm_order'] != '') ? 'User : '.$rs->fields['user_konfirm_order'] .'<br>Date : '.$rs->fields['confirm_date'] : '',
				// 'VBILL_STATUS'	=> ucwords($base->getLang($bill_status_lab)),
        'VBILL_STATUS'  => ($rs->fields['status_bill'] == 'Lunas') ? '<font style="color:green;font-weight:bold">Lunas</font>' : '<font style="color:red;font-weight:bold">Belum Lunas</font>',
				'VPEN'  => $rs->fields['ifirm_name'],//($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
				'VNO' => $no,
				//'IMG'=>$img,
                'TAMPILANSYSMEX' => ($rs->fields['is_valid']=='t')?'' : 'display:none',
				'CONF'	     => $confirm,
				'BARIS'	     => $this->get_var('row'),
				'VPID'       => $rs->fields['pid'],
				'VREGPID'    => $rs->fields['regpid'],
				'VNO_RM'     => $rs->fields['no_rm'],//$this->get_medical_record_id($rs->fields['pid']),
				'VNO_REGISTRASI' => $rs->fields['no_reg'], //$this->get_admit_id($rs->fields['regpid']),
				'VNAMA'      => $rs->fields['name_pasien'], //(@intval($rs->fields['pid'])==0)? $vnama : $vnama ." , ".$rs->fields['title'],
        'VTGL_ORDER' => $d->dbtstamp2string($rs->fields['order_date']).' '. date('H:i:s',strtotime($rs->fields['order_date'])),//." ".$rs->fields['waktu'],
				'VNO_ORDER'  => $this->get_admit_key($rs->fields['locid']) . $cito,
				'VLOCID'     => $rs->fields['locid'],
				'REGPID'     => $rs->fields['regpid'],
				'VPARAM'     => $rs->fields['param'],
				'VRUJUKAN'   => $rujukan,
				//'VDETAIL'    =>$detail_icon,
				'VTYPE_KUN'  => $type_kun,
                'VKELAS'     => $vkelas ? " - ".$vkelas: '',
                'VRUANG'     => $vruang ? " - ".$vruang: '',
				'WARNA_INAP' => $warna_inap,
				'VORDER' 	 => ($rs->fields['create_id']) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = {$rs->fields['create_id']}") : '',
				'VTGL_SAMPLING'		=> ($rs->fields['sampling_date']) ? date('d-m-Y H:i:s',strtotime($rs->fields['sampling_date'])) : '-',
				'cito'		 =>	$warna_inap,
				'ONCLICK'	 =>	$rs->fields['is_finished'] == 't' ? 'onclick="otorisasi(\''.$this->get_var('row').'_'.$rs->fields['locid'].'\');return false;"' : '',
				//'ISCITO'	=> ($rs->fields['is_cito']=='t') ? '<font style="color:red">Cito</font>' : '',
				'ISCITO'	=> ($rs->fields['cito'] > 0) ? '<font style="color:red">Cito</font>' : '',
				'ORDER_NOTE'	=> $rs->fields['order_note'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}

			$tpl->assign(array(
				'Permintaan_Cito'=>$base->getlang('Permintaan Cito'),
				'Penjamin'=>$base->getlang('Penjamin'),
				'Fungsi'=>$base->getlang('Fungsi'),
				'VJML'  => $noo
				
				));
				
			if ($this->get_var('exc') == 'yes')
			{
			  $newtpl->assign('ONE',$tpl,'template');
			  $newtpl->parseConcat();
			  $newtpl->assign('ONE','</body></html>');
			  $newtpl->parseConcat();
			  $newtpl->echoParsedPage();
			  exit;
			}
			
			$this->tpl = $tpl;
		}/*}}}*/
		
    function sub_finish_all($base)
    {
    	$locid = $this->get_var('locid');
    	$tipe = $this->get_var('tipe');

    	//die($locid);

    	if ($tipe=='un') {
    		$update = "UPDATE laboratory_order_chem 
	    				SET 
	    					is_finished = 'f',
	    					verify_id = null,
	    					modify_id = '".$this->S['userdata']->pid."',
	    					modify_time = 'NOW()',
	    					finish_date = null
	    				WHERE locid IN (".$locid.")";	
	    	$ok = $base->dbQuery($update);
	    	if ($ok) {
	    		die("<script language='javascript'>
	                        alert('Order berhasil dirubah ke belum selesai !');
	                        window.close();
	                        window.opener.location.reload();
	                    </script>");
	    	}else{
	    		die("<script language='javascript'>
	                        alert('Proses Gagal !');
	                        window.close();
	                    </script>");
	    	}
    	}else{
    		$update = "UPDATE laboratory_order_chem 
	    				SET 
	    					is_finished = 't',
	    					verify_id = '".$this->S['userdata']->pid."',
	    					modify_id = '".$this->S['userdata']->pid."',
	    					modify_time = 'NOW()',
	    					finish_date = '".date('Y-m-d H:i:s')."'
	    				WHERE locid IN (".$locid.")";
	    	$ok = $base->dbQuery($update);
	    	if ($ok) {
	    		die("<script language='javascript'>
	                        alert('Order berhasil dirubah ke selesai !');
	                        window.close();
	                        window.opener.location.reload();
	                    </script>");
	    	}else{
	    		die("<script language='javascript'>
	                        alert('Proses Gagal !');
	                        window.close();
	                    </script>");
	    	}
    	}
    }
		
		function sub_laboratorium_list_order_delete($base)/*{{{*/
		{
		
			//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			$locid = $this->get_var('locid'); 
			$regpid = $this->get_var('regpid');
        	$pid = $this->get_var('pid');
			$temp_soap_out=$this->get_var('temp_soap_out',0);
			$c_vr=$this->get_var('c_vr',0);
            $pid	= $_SESSION['userdata']->pid;
            $deldesc = $this->get_var('deldesc');
	        $date = date("Y-n-d H:m:s");
			//$base->db->debug = true;


			// cek apakah mcu 
			$mpaid = $base->dbGetOne("SELECT mpaid FROM laboratory_order_chem WHERE locid=".$locid." ");
			if($mpaid)
			{
				$iscancel = $base->dbGetOne("SELECT is_cancel FROM mcu_pasien_list WHERE COALESCE(is_cancel,'f')='t' AND mpaid=".$mpaid);
				if($iscancel=='f' || $iscancel==''){
					echo "<script language='javascript'>window.alert('Gagal Hapus. Order Lab berasal dari MCU. Gunakan fitur tidak dilakukan pada modul MCU.');</script>";
					die('<script language="javascript">
						window.close();
					</script>');
				}
			}

			
			// HERE is start checking is this guy has a valid admin password or not
			$pass = md5($this->get_var('pass'));
			//$sql = "SELECT login_pass FROM web_users WHERE is_admin IS TRUE AND login_id=".$_SESSION['userdata']->login_id."";
			$sql = "SELECT login_pass FROM web_users WHERE login_id=".$_SESSION['userdata']->login_id."";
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
			$sql = "SELECT DISTINCT a.bpid
					FROM   bill_patient_row a, laboratory_order_chem b
					WHERE  a.regpid=b.regpid
						   AND b.locid=".$locid."
						   AND a.bphid=4
						   AND a.bill_id IN(SELECT x.lodid FROM laboratory_order_chem_detail x WHERE x.locid=".$locid.")
					";
			$the_bpid = $base->dbGetOne($sql);
			$is_pa = $base->dbGetOne("SELECT is_pa FROM laboratory_order_chem WHERE locid = $locid"); 
			if($the_bpid != '') // jika bill sudah dibuat
			{
				return $this->delete_lab_order_chem_detail($base, $the_bpid);
			}

            
            //editan icep 180412 membuat backupan data ketika data yang asli di hapus, 
			$sql = "INSERT INTO laboratory_order_chem_detail_for_backup SELECT *,{$pid},'now()', '$deldesc' FROM laboratory_order_chem_detail where locid=".$locid;
      $ok_backupdetail  = $base->dbQuery($sql);
      if($ok_backupdetail){
        $sql = "delete from laboratory_order_chem_detail where locid=".$locid;
        $ok  = $base->dbQuery($sql);
        //die('cek');
      } else {
				echo "<script language='javascript'>window.alert('Backup data lab order detail Failed...!');</script>";
			}

			if($ok)
			{
				$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
				if($sysmex_mode == 't' && $is_pa == 'f')
				{
					$wsf = $this->_write_sysmax_file($base, $locid, 'CA');
        }

        //editan icep 180412
        // di backup dulu 
        $cek_kepala  = $base->dbgetone("SELECT locid FROM laboratory_order_chem_for_backup WHERE locid = ".$locid);

        // ngga usah backup kalau sudah ada kepalanya
        if ($cek_kepala == '')
        {
                  $sql_backup = "INSERT INTO laboratory_order_chem_for_backup SELECT *,{$pid},'now()', '$deldesc' FROM laboratory_order_chem where locid=".$locid;
                  $ok_backup  = $base->dbQuery($sql_backup);
        }
        else
          $ok_backup = true;

        if($ok_backup)
        {
          //die('cek');
    			$sql = "delete from laboratory_order_chem where locid=".$locid;
    			$okdel  = $base->dbQuery($sql);
                    
          $sql_notes ="DELETE FROM note_patient WHERE locid=".$locid;
          $ok_notes = $base->dbQuery($sql_notes);
        } else {
				  echo "<script language='javascript'>window.alert('Backup data lab order Failed...!');</script>";
        }        
			}
			else
			{
				echo "<script language='javascript'>window.alert('Delete Failed...!');</script>";
			}
         
      // send lis
      if($ok)
      {
        $no_reg = $base->dbGetOne("SELECT b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid AND a.locid = {$locid}");
        $sqlu = "INSERT INTO bridging_lis (no_order,no_reg,waktu_insert) VALUES ({$locid},'{$no_reg}',now())";
        $ok = $base->dbQuery($sqlu);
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
						FROM 	laboratory_order_chem_detail c, laboratory_param e,lab_paramgroup f 
						WHERE 	c.locid = ".$locid." 
								AND c.lpid=e.lpid 	
								AND e.lpgid = f.lpgid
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
			$pop_up = $this->get_var('pop_up');
			
			$c_vr=$this->get_var('c_vr',0);
			
			//print 'C_VR : ' . $c_vr . '<br>';
			
			if($c_vr==1)
				$tpl->assign('TUTUP',"window.close();return false;");
			else
			{
				$tpl->assign('TUTUP',"history.back();");
							
				//$tpl->assign('TUTUP',"window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			//);
			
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
			#$base->db->debug = true;
            		$row = $this->get_var('row');
			$locid = $this->get_var('locid');
			$harga = $this->get_var('harga');
			$is_cito = $this->get_var('is_cito');
			$lprov = $this->get_var('lprov');
			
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
			$data['confirmation_time'] = 'NOW()';
			//$data['status']		= @in_array('t',$is_cito)?'on':'null';
			$data['valid_by']	= $_SESSION['userdata']->pid;
			$data['valid_date']	= date('Y-m-d H:i:s',time());
			$data['perawat_id'] 	= $this->get_var('perawat_id');
				
      		$sql = "SELECT is_valid,confirmation_time,doctor_id,tester_id,valid_by,valid_date,perawat_id FROM laboratory_order_chem WHERE locid='$locid'";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getUpdateSql($rs,$data);
			#$rs = $base->dbQuery($sqlu_chem);
        
			$sql = 'SELECT regpid FROM laboratory_order_chem WHERE locid = ' . $locid;
			$regpid = $base->dbGetOne($sql);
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
				$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
				// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] START
				$is_pa = $base->dbGetOne("SELECT is_pa FROM laboratory_order_chem WHERE locid = $locid");
				if($sysmex_mode == 't' && $is_pa != 't')
				// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] END
				{
					$stat = 'NW';
					$wsf = $this->_write_sysmax_file($base, $locid, $stat);
                                        if ($wsf == 'Success, write sysmax file')
                                        {
                                                $no_reg = $base->dbGetOne("SELECT b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid AND a.locid = {$locid}");
                                                $base->dbQuery("INSERT INTO bridging_lis(no_order,no_reg,waktu_insert,status) VALUES ({$locid}, '{$no_reg}',now(),'$stat');");
                                        }
				}
			}
			$base->kfgc['soft_error'] = false;
			//die();
      		//die('stop');
			$tpl = $base->_get_tpl('one_var.html');
			$one = "<script language='javascript'>						
						window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');
				</script>";
			$tpl->assign('ONE', $one);
			$this->tpl = $tpl;
			return;
			
			die("<script language='javascript'>window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");

		} /*}}}*/
		
		//dipake di kalkulator_lAB JG
        
                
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
		
		function sub_laboratorium_list_order_edit ($base)/*{{{*/
		{					
			
			// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;	
			
			if($this->get_var('cmd') == 'detail'){
				$tpl = $base->_get_tpl('laboratory_list_order_act_detail.html');
			}else{
				$tpl = $base->_get_tpl('laboratory_list_order_edit.html');
			}

			$cek_cito = $this->get_var('cek_cito');
			$d = new DateParse;
			$locid = @intval($this->Q['locid']);
			
			$tpl1 =& $tpl->defineDynamicBlock('row');
			$tpl2 	=& $tpl1->defineDynamicBlock('row1');
			
			$rs_lab =	$base->dbQuery("SELECT a.is_valid, a.finish_date, a.no_lab, a.konfirm_id, a.is_pa, b.ifirm_id, b.is_inpatient FROM laboratory_order_chem a
										JOIN regpatient b ON a.regpid = b.regpid WHERE locid='$locid'");
			$is_valid = $rs_lab->fields['is_valid'];
			$finish = $rs_lab->fields['finish_date'];
			$no_lab = $rs_lab->fields['no_lab'];
			$konfirm_id = $rs_lab->fields['konfirm_id'];
			$cek_kategori_order = $rs_lab->fields['is_pa'];
			$ifirm_id = $rs_lab->fields['ifirm_id'];
			$is_laborder = $is_valid;
            
			$baris = ($this->get_var('row')=='')? 0:$this->get_var('row');			
			$button_conf = "<input type=\"button\" id='confirmation' nama='confirmation' value=\"Confirm\" class=\"button\" style=\"color:white;background:#a90329;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
			
			$bill_status_lab = $this->check_bill_status_lab($base,$locid);

			# s : myTask : konfirmasi kedatangan penunjang
			$konfirm_datang = "<input type=\"button\" id='konfirm_datang' nama='konfirm_datang' value=\"Confirm\" class=\"button\" style=\"color:white;background:#3276B1;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
			$action = $this->get_var('action');
			if ( $action == 'konfirm_datang' )
			{

				if($ifirm_id != ''){
					if($is_valid == 'f'){
						die('3');	
					}
				}else if ($rs_lab->fields['is_inpatient'] == 'f') {
					$konfirm_bill = $base->dbGetOne("SELECT COUNT(c.bpid) FROM laboratory_order_chem_detail b
												INNER JOIN bill_patient_row c ON c.bill_id = b.lodid
												INNER JOIN bill_patient d ON c.bpid = d.bpid
												INNER JOIN bill_patient_payment e ON e.bpid = d.bpid
												WHERE b.locid =" . $locid);
					
					if($konfirm_bill == 0){
						die('4');
					}
				}

				$perawat_id = $this->get_var('perawat_id');
				$nomer_lab = $this->get_var('nomer_lab','null');
			  	$tester_id = $this->get_var('tester_id');
				$q = "UPDATE laboratory_order_chem SET sampling_date = NOW(), diterima_date = NOW(), issued_date = NOW(), efektif_date = NOW(), 
					tgl_konfirm = NOW(), tester_id = ".$tester_id." , konfirm_id = ".$_SESSION['userdata']->pid.", perawat_id = ".$perawat_id.", no_lab = ".$nomer_lab."  WHERE locid = $locid";
				//$q = "UPDATE laboratory_order_chem SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE locid = $locid";
				$ok = $base->dbQuery($q);

				if($ok){
					// cek dulu apa pk atau pa kalo pa ngga generate si sysmaxnya
					if($cek_kategori_order != 't'){
						$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
						if($sysmex_mode == 't'){
							$stat = 'NW';
            						$wsf = $this->_write_sysmax_file($base, $locid, $stat,'');
							if ($wsf == 'Success, write sysmax file')
                                                        {
                                                                $no_reg = $base->dbGetOne("SELECT b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid AND a.locid = {$locid}");
                                                                $base->dbQuery("INSERT INTO bridging_lis(no_order,no_reg,waktu_insert,status) VALUES ({$locid}, '{$no_reg}',now(),'$stat');");
                                                        }
          					}
					}
					// end pengecekkan apa pk atau pa kalo pa ngga generate si sysmaxnya 					
				}

				if ( $ok ) die('1');
				else { $base->db->debug = true; die('DEBUG ERROR UPDATE STATUS KEDATANGAN'); }
			}
			# e : myTask : konfirmasi kedatangan penunjang

			$printHasilLis = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");
			$sysmexMode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
			$mobileMode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps_v2'");

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			if($locid){
				$regpidnya = $base->dbGetone("SELECT regpid FROM laboratory_order_chem WHERE locid = $locid");
			}
			if($regpidnya){
				$ifirm_idnya = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = $regpidnya");
			}
			if($ifirm_idnya){
				$ada_konfirm = $base->dbGetOne("SELECT COALESCE(COUNT(c.confirm_pid),0) as ada_konfirm 
				FROM laboratory_order_chem a 
				JOIN laboratory_order_chem_detail b ON (a.locid = b.locid)
				JOIN bill_patient_row c ON (b.lodid = c.bill_id)
				WHERE a.locid = $locid AND confirm_pid IS NOT NULL");	
			}else{
				$ada_konfirm = 1;
			}

			//echo $ada_konfirm;
			
			$tpl->assign(array(
				'ADA_KONFIRM' => $ada_konfirm,
				'DISPONCONFIGTRUE' => $mobileMode == 't' && $printHasilLis != 't' ? 'none' : '',

				'konfirm_datang' => intval($konfirm_id) != 0 ? ' <text style="color:#3276B1;">Confirmed</text> ' : $konfirm_datang, # myTask : konfirmasi kedatangan penunjang
                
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
				'PEMERIKSA'		=>$base->getLang('Penanggung Jawab'),
				'RUANGAN'		=>$base->getLang('Ruangan'),
				'SATUAN'		=>$base->getLang('Satuan'),
				'DIAG_KLINIK'		=>$base->getLang('Diagnosa Klinik'),
				'Petunjuk_pengisian_hasil_tes_laboratorium'=>$base->getLang('Petunjuk pengisian hasil tes Lab'),
				'NO_LAB'		=> $no_lab,
				'VCONF'		    => ($is_valid=='f' || $is_valid=='') ? $button_conf : "<font color=\"#FF0000\">Confirmed</font>",
								
				# 'VDISPLAY'	  => (($is_valid=='f' || $is_valid=='') && $finish=='') ? 'none' : '', # myTask : konfirmasi kedatangan penunjang
				# 'DIS_SUBMIT'	=> (($is_valid=='f' || $is_valid=='') && $finish=='') ? 'disabled' : '', # myTask : konfirmasi kedatangan penunjang

				'VDISPLAY'	  => ((intval($konfirm_id) == 0) && $finish=='') ? 'none' : '',# myTask : konfirmasi kedatangan penunjang
				'DIS_SUBMIT'	=> ((intval($konfirm_id) == 0) && $finish=='') ? 'disabled' : '',	# myTask : konfirmasi kedatangan penunjang

				'NO'			=>$base->getLang('No.'),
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
				# 'VSTATUS'	    => (($is_valid=='f' || $is_valid=='')) ? 'none' : '', # myTask : konfirmasi kedatangan penunjang
				'VSTATUS'	    => (intval($konfirm_id) != 0) ? '' : 'none', # myTask : konfirmasi kedatangan penunjang
				'TAM'					=>$base->getLang('Tambah Parameter Pemeriksaan'),
				'Item Pemeriksaan Laboratorium'=>$base->getLang('Item Pemeriksaan Laboratorium'),
				'item pemeriksaan'=>$base->getLang('item pemeriksaan'),
				'Hapus item pemeriksaan'=>$base->getLang('Hapus item pemeriksaan'),
				'BILL_STATUS'	=> $base->getLang('Status Tagihan'),
				'Fungsi'	=> $base->getLang('Fungsi'),
				'VBILL_STATUS'	=> ucwords($base->getLang($bill_status_lab)),
				'TGL_SAMPLING'	=> $base->getLang('Tanggal Sampling/Periksa'),
				'Date_SPAECIMEN'=> $base->getLang('Tanggal Specimen'),
				'vlocid'		=> $locid,
				'Liat_Detail'	=> $base->getLang('Lihat Detail'),
				'PETUGAS'		=> $base->getLang('Analis'),
				'SID'			    =>MYSID,
			));

			// ddn @ 2005-02-17 ; sqlp buat combo lab_test
			$sqlp = "	SELECT 	d.lpgrname,b.lpname,b.lpid 
						FROM 	laboratory_param b,lab_paramgroup d 
						WHERE 	b.lpid NOT IN (SELECT c.lpid FROM laboratory_order_chem_detail c WHERE c.locid='".$locid."') 
								AND d.lpgid=b.lpgid
						ORDER BY d.lpgid,b.urutan";
			$rsp  = $base->dbQuery($sqlp);			
			//
			
			$tamv = $this->_get_combo_lab_test($base,$rsp);
							
			$sql_header = "	SELECT 	b.diag_klinik,d.pid,COALESCE(b.doctor_id,0) as doctor_id,b.tester_id,c.nama_bebas,c.referrer_dr,c.referrer_internal_dr,c.referrer_name,c.referrer_notes,b.regpid
															,a.locid, a.lodid,b.order_date,b.finish_note,b.status,
															(CASE WHEN d.pid=0 THEN  AGE(c.lahir_bebas) ELSE  AGE(d.date_birth) END) AS age
															,c.is_inpatient,c.current_bed_nr,c.ifirm_id,c.firm_member,c.bagian,c.subgroup,c.nopeg,c.nama_pegawai,c.hub_pegawai
															,(SELECT e.ifirm_name FROM insurance_firm e WHERE e.ifirm_id=c.ifirm_id) as ifirm_name 
															,c.is_inpatient,c.current_dept_nr
															, (CASE WHEN c.fgid IS NULL THEN 1 ELSE c.fgid END) as fgid
															,(CASE 	WHEN d.pid=0 THEN (CASE WHEN c.sex_bebas='f' THEN 'Female' ELSE 'Male' END) 
																	ELSE (CASE WHEN d.sex='f' THEN 'Female' ELSE 'Male' END) END) AS sex
															,to_char(b.specimen_date,'DD-MM-YYYY') as specimen_date
															,b.specimen_id,c.is_discharged
															,(CASE 	WHEN d.pid=0 THEN  c.sex_bebas ELSE  d.sex  END) AS sexid
															,(CASE WHEN d.pid=0 THEN  now() - date(c.lahir_bebas) ELSE now() - date(d.date_birth) END)  as valdays
                                                            ,x.is_confirmed, b.sampling_date,c.doctor_id as reg_doc,b.perawat_id
															,to_char(b.finish_date,'DD-MM-YYYY HH24:MI:SS') as finish_date
															,(CASE WHEN d.pid=0 THEN c.lahir_bebas
						  									ELSE d.date_birth END) as tanggal_lahir
															,to_char(b.diterima_date,'DD-MM-YYYY HH24:MI') as diterima_date
						  									,to_char(b.issued_date,'DD-MM-YYYY HH24:MI') as issued_date
						  									,to_char(b.efektif_date,'DD-MM-YYYY HH24:MI') as efektif_date
															,b.type_conclusion, b.hl7_category, d.ihs_pasien
											FROM laboratory_order_chem_detail a
                                                    LEFT JOIN bill_patient_row x
                                                        ON (x.bill_id=a.lodid)
                                                    ,laboratory_order_chem b,regpatient c,person d
											WHERE a.locid=b.locid AND a.is_bill = true AND b.regpid=c.regpid AND c.pid=d.pid AND a.locid='$locid'";
			$rs_header = $base->dbquery($sql_header);
			
      if ($rs_header->EOF)    {
				die("<script type='text/javascript' >alert('Order laboratotium ini tidak memiliki detail pemeriksaan,\\nsilakan hapus order lab tersebut dan bisa lakukan order baru lagi.');window.location.replace('?mod=laboratory_list_order&".MYSID."');</script>");
			}
			
			// echo("<pre>$sql_header</pre>");
			// var_dump($rs_header->fields['referrer_name']);die();
			if($rs_header->fields['sampling_date']) {
				$samp_date_arr = explode(' ', $rs_header->fields['sampling_date']);
				$samp_date_tgl_arr = explode('-', $samp_date_arr[0]);
				$samp_date_tgl_arr[2] = ($samp_date_tgl_arr[2]) ? $samp_date_tgl_arr[2] : date('d'); # hari
				$samp_date_tgl_arr[1] = ($samp_date_tgl_arr[1]) ? $samp_date_tgl_arr[1] : date('m'); # bln
				$samp_date_tgl_arr[0] = ($samp_date_tgl_arr[0]) ? $samp_date_tgl_arr[0] : date('Y'); # thn
				
				$samp_date_jam_arr = explode(':', $samp_date_arr[1]);
				// $samp_date_jam_arr[1] = ($samp_date_jam_arr[1]) ? $samp_date_jam_arr[1] : date('i'); # mnt
				// $samp_date_jam_arr[0] = ($samp_date_jam_arr[0]) ? $samp_date_jam_arr[0] : date('H'); # jam
				/*TID : 109504 PERMINTAAN KANG REVA UNTUK JAM DAN MENIT DI DEFAULT KAN KE NOW()*/
				$samp_date_jam_arr[1] = date('i');# mnt
				$samp_date_jam_arr[0] = date('H');# jam
			} else {
				$samp_date_tgl_arr[2] = date('d');
				$samp_date_tgl_arr[1] = date('m');
				$samp_date_tgl_arr[0] = date('Y');
				$samp_date_jam_arr[1] = date('i');
				$samp_date_jam_arr[0] = date('H');
			}

			$tglsampling = "<select name=\"ds\">\r\n" .
								dateparse::get_combo_option_date($samp_date_tgl_arr[2]) .
							"</select>\r\n";
			$tglsampling .= "<select name=\"ms\">\r\n" .
								dateparse::get_combo_option_month($samp_date_tgl_arr[1]) .
							"</select>\r\n";
			$tglsampling .= "<select name=\"ys\">\r\n" .
								dateparse::get_combo_option_year($samp_date_tgl_arr[0],date('Y'),date('Y')+1) .
							"</select>\r\n";
			$tpl->Assign('VTGLSAMPLING',$tglsampling);
			$tpl->Assign('vjs', $samp_date_jam_arr[0] . ':' . $samp_date_jam_arr[1]);
						
			$regpid = $rs_header->fields['regpid'];
			$ref_dr = $rs_header->fields['referrer_dr'];
			$sexid = $rs_header->fields['sexid'];
			$days = split(' ',$rs_header->fields['valdays']);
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
			
			if($rs_header->fields['is_inpatient']=='t')
            {
				//print 'inap';
				$current_bed_nr=$rs_header->fields['current_bed_nr'];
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
			//Dokter Peminta
			
			//lihat registrasi kalau langsung ke lab dia ngambil rujukan
			$reg_dept = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
			 $mcu_dept = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");

			if($rs_header->fields['current_dept_nr'] == $reg_dept)
			{
				$rs_header->fields['doctor_id'] ='';
			}
			
			#var_dump($rs_header->fields['doctor_id']);
			
			//Disable dokter penirim kalau ap dokter sudah dibuat
				$sql_pay_lab = $base->dbGetOne("SELECT is_payment FROM payment_doc_lab_rad WHERE romid is null AND locid={$locid}");
				if($sql_pay_lab == 't')
				{
					$disable_dok_lab = " style='display:none;' ";
					$dis_namedok_lab = " ";
				}
				else
				{
					$disable_dok_lab = " ";
					$dis_namedok_lab = " style='display:none;' ";
				}
			//End Disable
			
			if(($rs_header->fields['doctor_id'] =='') or ($rs_header->fields['doctor_id'] ==0))
			{
				if($rs_header->fields['current_dept_nr'] == $reg_dept)
				{
					if($ref_dr == 'Keinginan Sendiri')
					{
						$sql = "(SELECT '' as nama,'null' as pid) UNION (SELECT nama,(pid)::TEXT as pid
							FROM   list_dokter
							WHERE  is_dead='f' AND is_discharged='f') Order BY nama";
						$rs_prjk = $base->dbQuery($sql);
						$rujukan = $rs_prjk->getMenu2('doctor_id','null',false,false,$size=0, ' class="textbox"');
					}
					else if($ref_dr == 'Dari Luar')
					{								
						$rujukan = '<input type"text" name="ref_dr" value="'.$rs_header->fields['referrer_name'].'" size="30" readonly><span style="color:#f00; font-size:.7em;">bila ada perubahan, masuk ke modul regitrasi pasien</span>';
					}
					else
					{
						$sql = "(SELECT '' as nama,'null' as pid) UNION (SELECT nama,(pid)::TEXT as pid
							FROM   list_dokter
							WHERE  is_dead='f' AND is_discharged='f') Order BY nama";
						$rs_prjk = $base->dbQuery($sql);
						$rujukan = $rs_prjk->getMenu2('doctor_id',$rs_header->fields['referrer_internal_dr'],false,false,$size=0, ' class="textbox" '.$disable_dok_lab.' ')." <input type='text' name='name_dok' size='40' readonly id='name_dok' ".$dis_namedok_lab." value='".$this->_get_doctor_name($base,$rs_header->fields['referrer_internal_dr'])."'>";
					}
				}
				else
				{
					$sql = "(SELECT '' as nama,'null' as pid) UNION (SELECT nama,(pid)::TEXT as pid
							FROM   list_dokter
							WHERE  is_dead='f' AND is_discharged='f') Order BY nama";
					$rs_prjk = $base->dbQuery($sql);
					$rujukan = $rs_prjk->getMenu2('doctor_id',$rs_header->fields['reg_doc'],false,false,$size=0, ' class="textbox" '.$disable_dok_lab.' ')." <input type='text' name='name_dok' size='40' readonly id='name_dok' ".$dis_namedok_lab." value='".$this->_get_doctor_name($base,$rs_header->fields['reg_doc'])."'>";
				}
			}
			else
			{
			
				             if($rs_header->fields['current_dept_nr'] == $mcu_dept)
    				{
    				    
                            $sql = "(SELECT '' as nama,'null' as pid) UNION (SELECT nama,(pid)::TEXT as pid
        							FROM   list_dokter
        							WHERE  is_dead='f' AND is_discharged='f') Order BY nama";
        					$rs_prjk = $base->dbQuery($sql);
        					$rujukan = $rs_prjk->getMenu2('doctor_id',$base->dbGetOne("SELECT c.doctor_id
                                    FROM mcu_pasien a
                                    JOIN mcu_paket_d b ON a.mpid = b.mpid
                                    LEFT JOIN mcu_dokter c ON c.mpdid = b.mpdid AND c.regpid = a.regpid
                                    WHERE a.regpid=".$regpid." AND b.mmid = 1"),false,false,$size=0, ' class="textbox" '.$disable_dok_lab.' ')." <input type='text' name='name_dok' size='40' readonly id='name_dok' ".$dis_namedok_lab." value='".$this->_get_doctor_name($base,$base->dbGetOne("SELECT c.doctor_id
                                    FROM mcu_pasien a
                                    JOIN mcu_paket_d b ON a.mpid = b.mpid
                                    LEFT JOIN mcu_dokter c ON c.mpdid = b.mpdid AND c.regpid = a.regpid
                                    WHERE a.regpid=".$regpid." AND b.mmid = 1"))."'>";
        			
                        
    				} else{
				$sql = "(SELECT '' as nama,'null' as pid) UNION (SELECT nama,(pid)::TEXT as pid
							FROM   list_dokter
							WHERE  is_dead='f' AND is_discharged='f') Order BY nama";
					$rs_prjk = $base->dbQuery($sql);
					$rujukan = $rs_prjk->getMenu2('doctor_id',$rs_header->fields['doctor_id'],false,false,$size=0, ' class="textbox" '.$disable_dok_lab.' ')." <input type='text' name='name_dok' size='40' readonly id='name_dok' ".$dis_namedok_lab." value='".$this->_get_doctor_name($base,$rs_header->fields['doctor_id'])."'>";

		}		
	}
			
			// -------------------------------
			
			$penjamin = $rs_header->fields['ifirm_id'];
			$is_inpatient = $rs_header->fields['is_inpatient'];
			
			if($is_inpatient=='t')
			{
				$currhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs_header->fields['current_bed_nr']);
				$hcid = $base->dbGetOne("SELECT get_effective_hcid(".$currhcid.",".$regpid.")");
			}

			# myTask : konfirmasi kedatangan penunjang
			# if(($is_valid=='f' || $is_valid=='') && $finish=='' || 'pass'=='pass')
			if(intval($konfirm_id) == 0 && $finish=='' || 'pass'=='pass')
			{
				$sql = "select b.nama as nama,(b.pid)::TEXT as pid	
							FROM doctor_dept a,list_dokter b	
							WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
						 ORDER BY b.nama";
				$rscombo = $base->dbQuery($sql);
				$tester_doc = $rscombo->getMenu2('tester_id',$rs_header->fields['tester_id'],false,false,$size=0, ' id="tester_id" class="textbox"');
			}
			else
			{
        $sql="select name_real from person where pid='".$rs_header->fields['tester_id']."'";
				$tester_doc = ($rs_header->fields['tester_id']!='')?$base->dbGetOne($sql):'';
			}
			
			$nama_p = "";
			$vnama_p = "";
			$vnama = (@intval($rs_header->fields['pid'])==0) ? $rs_header->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs_header->fields['pid']));
			$age = $rs_header->fields['age'];
			$sex = $rs_header->fields['sex'];
			$is_perusahaan = false;
			if($rs_header->fields['ifirm_id']!="")
			{
				$is_perusahaan = true;
				$nama_p 	  = "Penjamin";
				$perusahaan	= "Perusahaan";
				$pegawai	= "Nama Pegawai";
				$nopeg		= "no.Pegawai/Polis";
				$bagian		= "Bagian";
				$group		= "Group";
				$hk			  = "Hubungan Kerja";
				
				$vnama_p 	  = "".$rs_header->fields['ifirm_name'];
				$vperusahaan = ($rs_header->fields['firm_member']!='')?": ".$base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id='".$rs_header->fields['firm_member']."'"):":";
				$vpegawai 	= ": ".$rs_header->fields['nama_pegawai'];
				$vnopeg 	  = ": ".$rs_header->fields['nopeg'];
				$vbagian 	  = ": ".$rs_header->fields['bagian'];
				$vgroup 	  = ": ".$rs_header->fields['subgroup'];
				$vhk 		    = ": ".$rs_header->fields['hub_pegawai'];				
			}
      
			$vno_pid = ($rs_header->fields['pid']!=0)?$this->get_medical_record_id($rs_header->fields['pid']):'<em>Px Bebas</em>';
			
			
			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid order by b.name_real");
			$user = $rd->getMenu2('iduser', $this->get_var('iduser',$rs_header->fields['specimen_id']), true, false, 1, 'class="textbox"');
			
			if($rs->fields['specimen_id'] = '')
			{
				$datespeciment = '';
	 		}
			else
			{				 
				$datespeciment = $rs_header->fields['specimen_date'];
			}
			
			if ($rs_header->fields['finish_date'] != '' OR $rs_header->fields['finish_date'] != NULL) {
				$finish_datetime = explode(" ",$rs_header->fields['finish_date']);
				$finish_date = $finish_datetime[0];
				$finish_time = $finish_datetime[1];
			} else {
				$finish_date = date('d-m-Y');
				$finish_time = date('H:i:s');
			}
			
			$conf_add_lab = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='add_par_lab_konf'");
			if($conf_add_lab=='t')
			{
				if($rs_header->fields['is_discharged'] =='t')
				{
					$del_dis = "none;";
				}
				else
				{
					$del_dis = "show;";
				}
			}
			else
			{
				if($rs_header->fields['is_discharged'] =='t')
				{
					$del_dis = "none;";
				}
				else
				{
					$del_dis = "show;";
				}
			}
            
//            $base->db->debug = true;
			
			if ($rs_header->fields['perawat_id']!=''){
				//combo perawat lab untuk sentosa PM kang zaky
				$sql_perawat = "SELECT nama as text,pid FROM list_perawat a,doctor_dept b WHERE a.empid=b.empid AND b.did=15 AND a.is_discharged is not true";
				$rs_combo_per = $base->dbquery($sql_perawat);
				$tester_per = $rs_combo_per->getMenu2('perawat_id',$rs_header->fields['perawat_id'],true,false,$size=0, ' id="perawat_id" class="textbox"');
				
			}else {
				$sql_perawat = "SELECT nama as text,pid FROM list_perawat a,doctor_dept b WHERE a.empid=b.empid AND b.did=15 AND a.is_discharged is not true";
				$rs_combo_per = $base->dbquery($sql_perawat);
				$tester_per = $rs_combo_per->getMenu2('perawat_id','',true,false,$size=0, ' id="perawat_id" class="textbox"');
			}
			
			
			$rs_type_c = $base->dbquery("SELECT * FROM (VALUES ('text', 'text'), ('snomed-ct', 'snomed-ct'), ('loinc', 'loinc'), ('hl7', 'hl7')) AS type_c (display, id)");
			$type_c = $rs_type_c->getMenu2('type_c',$rs_header->fields['type_conclusion'],false,false,0, ' id="type_c" class="textbox" style="width: 100%;" ');

			$rs_hl7_cate = $base->dbquery("SELECT display, code FROM hl7_category");
			$hl7_cate = $rs_hl7_cate->getMenu2('hl7_cate',$rs_header->fields['hl7_category'],true,false,0, ' id="hl7_cate" class="textbox" style="width: 100%;" ');

			$rs_conclusion = $base->dbquery("SELECT display, code FROM snomedct_conclusion");
			$snomedct_conclusion = $rs_conclusion->getMenu2('finish_note[snomed-ct]',$rs_header->fields['finish_note'],true,false,0, ' id="snomed-ct_c" class="textbox" style="width: 100%;" ');

			$rs_loinc_answer = $base->dbquery("SELECT DISTINCT displaytext, answerstringid FROM loinc_answer WHERE answerstringid IS NOT NULL ORDER BY displaytext");
			$loinc_answer = $rs_loinc_answer->getMenu2('finish_note[loinc]',$rs_header->fields['finish_note'],true,false,0, ' id="answer_loinc" class="textbox" style="width: 100%;" ');

			$rs_hl7 = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
			$hl7 = $rs_hl7->getMenu2('finish_note[hl7]',$rs_header->fields['finish_note'],true,false,0, ' id="hl7" class="textbox" style="width: 100%;" ');

			
			$tpl->assign(array(
					//'DISABLE_CITO'	=> (($is_valid=='f' || $is_valid=='') && $finish=='')?"":"disabled",
					'VNO_PID'			    =>  $vno_pid,
					'VREGPID'			    =>  $regpid,
					'VNO_REGPID'	        =>  $this->get_admit_id($regpid),
					'VNO_LOCID'		        =>  $locid,//$this->get_admit_id($locid),
					'VLOCID'			    =>  $locid,
					'VNAMA'				    =>  $vnama,
					'VAGE'				    =>  $age,
					'VSEX'				    =>  $sex,
					'VFINISH_NOTE'          =>  $rs_header->fields['finish_note'],
					'VRUJUKAN'		        =>  $rujukan,
					'VIHS_PASIEN'   => $rsh->fields['ihs_pasien'] == '' ? '<b><font color="red">IHS Pasien Belum Terisi</font></b>' : '<b><font color="green">'.$rsh->fields['ihs_pasien'].'</font></b>',
					'VRUANG'			    => $ruang,
					'VPEMERIKSA'	        =>  $tester_doc,
					'COMBO_PETUGAS'			=> $tester_per,
					'VDIAG_KLINIK'	        =>  nl2br(str_replace(" ","&nbsp;",$rs_header->fields['diag_klinik'])),
					'VTGL_REGISTRASI'       =>  $d->dbtstamp2string($rs_header->fields['order_date']), //. $DOC_LIST,
					'VTANGGAL_LAHIR' => $d->dbtstamp2string($rs_header->fields['tanggal_lahir']),
					//'TAMV'				=>$rsp->getMenu2('ltpid','',true,false,0, 'style="width:160" class="textbox"'),
					'TAMV'				    => $tamv,
			        'NAMA_P'		        => $nama_p,
			        'PERUSAHAAN'	        => $perusahaan,
			        'PEGAWAI'		        => $pegawai, 
			        'NOPEG'		            => $nopeg,
			        'BAGIAN'		        => $bagian,
			        'GROUP'		            => $group,
			        'HK'			        => $hk,
					'STATUS_REG'			=> ($rs_header->fields['is_discharged'] =='t') ? '<font color="red"><b>[Telah Tutup Kunjungan]</b></font>':'',
			        'VDISPLAY_PAR'			=> $del_dis,
					'DEL_DISCHARGED'		=> $del_dis,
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
					'finish_date'	=> $finish_date,	
					'finish_time'	=> $finish_time,	
					'VTGL_SAMPLING' => $samp_date_tgl_arr[2] . '-' . $samp_date_tgl_arr[1] . '-' . $samp_date_tgl_arr[0],
					'VJAM_SAMPLING' => $samp_date_jam_arr[0] . ':' . $samp_date_jam_arr[1],
					'VTGL_DITERIMA' => date('d-m-Y', strtotime($rs_header->fields['diterima_date'] ? $rs_header->fields['diterima_date'] : 'now')),
					'VJAM_DITERIMA' => date('H:i', strtotime($rs_header->fields['diterima_date'] ? $rs_header->fields['diterima_date'] : 'now')),
					'VTGL_ISSUED' => date('d-m-Y', strtotime($rs_header->fields['issued_date'] ? $rs_header->fields['issued_date'] : 'now')),
					'VJAM_ISSUED' => date('H:i', strtotime($rs_header->fields['issued_date'] ? $rs_header->fields['issued_date'] : 'now')),
					'VTGL_EFEKTIF' => date('d-m-Y', strtotime($rs_header->fields['efektif_date'] ? $rs_header->fields['efektif_date'] : 'now')),
					'VJAM_EFEKTIF' => date('H:i', strtotime($rs_header->fields['efektif_date'] ? $rs_header->fields['efektif_date'] : 'now')),
					'CB_TYPE_C' => $type_c,
					'CB_HL7_CATE' => $hl7_cate,
					'CB_SNOWC' => $snomedct_conclusion,
					'CB_LOINC_ANS' => $loinc_answer,
					'CB_HL7' => $hl7,
			));
			
			
			$tpl->assign('DETAIL_BUTTON',$button);
			$sql_jamin = ($is_perusahaan)?",(SELECT 't' FROM insurance_exception f WHERE f.ifirm_id=".$rs_header->fields['ifirm_id']." AND f.bphid=4 AND f.service_id=a.lpid) as tak_dijamin ":"";
			$regpid  = $base->dbGetone("SELECT regpid from laboratory_order_chem where locid=".$locid);
						
			  // $periode_date = $this->_get_tanggal_periode_tarif($base,$rs->fields['regpid'],$rs_header->fields['order_date']);
			  $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_header->fields['order_date']);
			  
			  if($is_inpatient=='t')
			  {
				$sql_per_class = ",(SELECT tarif FROM laboratory_tarif 
									  WHERE lpid=a.lpid AND hcid=".$hcid." and fgid=".$rs_header->fields['fgid']." AND periode_start <= '".$periode_date."'
									  		AND is_active = 't' AND tarif  > 0
									  ORDER BY periode_start DESC limit 1) as tarif_per_class
									  ,(SELECT tarif_p FROM laboratory_tarif 
									  WHERE lpid=a.lpid AND hcid=".$hcid." and fgid=".$rs_header->fields['fgid']." AND periode_start <= '".$periode_date."' 
									  		AND is_active = 't' AND tarif  > 0
									  ORDER BY periode_start DESC limit 1) as tarif_per_class_p";
			  }
				#echo 'fgid : ' . $rs->fields['fgid'];
			  if($hcid=='') {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif 
						   WHERE hcid=0 and lpid=c.lpid and fgid='.$rs_header->fields['fgid']." AND periode_start <= '".$periode_date."' 
									  		AND is_active = 't' AND tarif  > 0
						  ORDER BY periode_start DESC limit 1) as test_price, ";
			  } else {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif 
						  where hcid='.$hcid.' and lpid=c.lpid and fgid='.$rs_header->fields['fgid']." AND periode_start <= '".$periode_date."' 
									  		AND is_active = 't' AND tarif  > 0
						  ORDER BY periode_start DESC limit 1) as test_price, ";
			  }
		  
			$mydid = $base->dbGetone("select a.current_dept_nr from regpatient a where a.regpid = $regpid");
			
			// new
			$sql_param = "	SELECT	a.lodid,a.locid,a.harga_rujukan,c.lpid,c.nreff as nreff, a.is_deplo,  
									c.is_rujukan,".$sql_tarif_baru."e.lpgrname,c.lpgid,
									c.lpname,a.lab_prov,a.result,a.result_note,
									c.data,a.is_printable,c.lpsatuan, c.kode_rujukan,
									c.group_kode_brg, a.metode,
									c.lpid	".$sql_jamin."		
									,a.nnormal, a.note_nnormal
									,a.is_cito, c.is_header, c.tipe_hasil,a.is_mcu
                                    ,x.is_confirmed, a.kode_supp, a.mpaid, a.persentase_pengurang_tarif,a.no_urut as nil_urut,a.lgdid,x.bpid
									, (x.amount+x.potongan) as harga_bill,c.lpsatuan   
									--, (x.amount) as harga_bill  
									, a.use_equip, a.jenis_parasit
									, a.mapid
                  , lh.no_kunjungan, lh.unit, lh.normal, lh.hasil, lh.metode as lis_metode, b.is_pa
			  		, a.flag, a.ssid, a.scmid
							FROM laboratory_order_chem_detail a
                                    LEFT JOIN bill_patient_row x
                                        ON (x.bill_id=a.lodid AND x.bphid=4 AND x.title != 'cn')
                                ,laboratory_order_chem b,laboratory_param c LEFT JOIN lab_hasil lh ON (lh.no_kunjungan::integer = {$locid} AND lh.kode_pemeriksaan = c.kode_lis),lab_paramgroup e 
							WHERE a.locid=b.locid AND a.lpid=c.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' AND a.lpid_parent is null AND a.is_bill = true
							ORDER BY c.lpgid,a.no_urut";	
			#if($_SESSION['userdata']->pid == 2) echo '<pre>'.$sql_param.'</pre>';
			//$base->db->debug= true;		
			// $this->myprint_r($sql_param);
			$rs = $base->dbquery($sql_param);	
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
			$id = 0;
			$num_row = 1;
			$n_vlpgid=0;
			while(!$rs->EOF)
			{	
				#if($_SESSION['userdata']->pid == 2) echo 'price : '.$rs->fields['test_price'] . '<br>';				
				if($rs->fields['test_price'] == '') {
					$rs->fields['test_price'] = $rs->fields['harga_rujukan'];
					if($rs->fields['test_price'] == '') {
						# teu acan rengse
						if($is_perusahaan) # perusahaan
							$rs->fields['test_price'] = $rs->fields['test_price'];
						else
							$rs->fields['test_price'] = $rs->fields['test_price'];
					}
				}
				# TARIF MCU
				if($rs->fields['mpaid']) {
					if($rs->fields['lpid']==323) # Just For Kedoya for Pap Smear
						$sqlMCU = "SELECT b.tarif
											FROM mcu_pasien a, mcu_paket_d b
											WHERE a.mpid = b.mpid AND b.mmid = 31  
														AND a.mpaid = " . $rs->fields['mpaid'];
					else 
						$sqlMCU = "SELECT c.tarif
											FROM mcu_pasien a, mcu_paket_d b, mcu_paket_list c
											WHERE a.mpid = b.mpid AND b.mpdid = c.mpdid AND c.lpid = ".$rs->fields['lpid']." 
														AND a.mpaid = " . $rs->fields['mpaid'];
					$tarifMCU = $base->dbGetOne($sqlMCU);
					$rs->fields['test_price'] = $tarifMCU;
				}
					
				$rowsub = '';
				
				# myTask : konfirmasi kedatangan penunjang
		  		#if(($is_valid=='f' || $is_valid=='') && $finish=='') // kalo belum confirm
		  		if(intval($konfirm_id) == 0 && $finish=='') // kalo belum confirm
				{
					if ($rs->fields['is_header']=='t')
					{	$id_header  = $id;
						$rowsub = $this->_process_sub_param($base,$locid,$rs->fields['lodid'],$rs->fields['lpid'],$no_res+1,$id,$rs->fields['nil_urut']);
									
						$provider_2='';
						$num_row++;
					}
				}
				else // kondisi kalo sudah confirm
				{	
					/*if($rs->fields['lab_prov']!='')
					{
						$provider= $base->dbgetone('Select provider_name FROM lab_provider WHERE lprov = '.$rs->fields['lab_prov']);
						$provider = 'Rujukan ke: '.$provider.', ';
					}*/
					
					$check_jml_anak = $base->dbgetone("select count(lpid) from laboratory_param_detail where lpid_parent = ".$rs->fields['lpid']);
					if ($rs->fields['is_header']=='t' && $check_jml_anak > 0)
					{
						$id_header  = $id;
						$rowsub = $this->_process_sub_param($base,$locid,$rs->fields['lodid'],$rs->fields['lpid'],$no_res+1,$id,$rs->fields['nil_urut']);
						
						$num_row++;
					}
				}		
				
				// PENENTUAN cito
				if($rs->fields['is_cito']=='t')
				{
					$citox = ($base->dbGetOne('SELECT data FROM configs_rs WHERE confname=\'is_cito_lab\'')=='')?0:$base->dbGetOne('SELECT data FROM configs_rs WHERE confname=\'is_cito_lab\'');
					$x_cito = 1 + $citox;
				}
				else{
					$x_cito = 1;
				}
				
				# myTask : konfirmasi kedatangan penunjang
		  		# if(($is_valid=='f' || $is_valid=='') && $finish=='')// kondisi belum confirm
		  		if(intval($konfirm_id) == 0 && $finish=='')// kondisi belum confirm
				{
					$disable_isi = true;
					$test_price = $rs->fields['test_price']*$x_cito;
					# jika odc, hcid ngikutin kelas odc bukan outpatient					
					#Yahya Bertanya. if($mydid==26) $test_price = $rs->fields['harga_rujukan']*$x_cito;
					if($mydid==26000) $test_price = $rs->fields['harga_rujukan']*$x_cito;
					
					//$vhrg_ruj = "<input type=\"text\" name=\"harga[".$rs->fields['lodid']."]\" value=\"".round($test_price*$x_cito,0)."\" class=\"textbox\"><br>";
					
					if($rs->fields['is_rujukan']=='t')
						$vhrg_ruj = "Rp. ".round($test_price,0);
					else
						$vhrg_ruj = 'Harga : Rp. '.$this->format_money($base,$test_price);
						
					$vtotal += $test_price;
					$vtotal_cito += $test_price;
				}
				else // condisi udah confirm
				{	
					//		
					if($rs->fields['is_pa'] == 't'){
						$disable_isi = false;
					}else{
						$disable_isi = false;
					}
					//$disable_isi = true;
					if($rs->fields['lab_prov']!='')
					{
						$test_price = $rs->fields['harga_rujukan']*$x_cito;			
						$vhrg_ruj = 'Harga : Rp. '.$this->format_money($base,$test_price)."<br>";
					}
					else
					{
						$test_price = $rs->fields['harga_bill'];	
						# jika odc, hcid ngikutin kelas odc bukan outpatient					
						if($mydid==26) $test_price = $rs->fields['harga_rujukan']*$x_cito; 		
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
					
					
					if($rs->fields['is_header']=='t')
					{
						$metode = '';
						$result = '';
						$formula = '';
						$vi_rujuk = '';
						$vi_rujukan = '';
						$cb_supp = '';
						$vn_normal = '';
						$note_nnormal = '';
						$info_nreff = '';
						$mapid = '';
						$input_flag = '';
					}
					else
					{
						$vi_rujuk = $rs->fields['is_rujukan'];
						$vi_rujukan = ($rs->fields['is_rujukan']=='t')?"<b><font color=\"red\">YES</font></</b>":"<b>NO</b>";
						$rs_supp = $base->dbQuery("SELECT b.nama_supp, a.kode_supp FROM obatsupplier a,mst_supplier b WHERE a.kode_supp=b.kode_supp AND a.kode_brg='{$rs->fields['kode_rujukan']}' AND b.is_lab='t'");
						if($vi_rujuk == 't')
						{
							$kode_brg = $base->dbGetOne("SELECT kode_rujukan FROM laboratory_param WHERE lpid={$rs->fields['lpid']}");
							$lodid_pr=$base->dbGetOne("SELECT lodid FROM spb_gudang_besar_d WHERE kode_brg='{$kode_brg}' AND lodid={$rs->fields['lodid']}");
							if($disable_isi == true)
							{
								$is_disabled = 'disabled="true"';
							}
							elseif($lodid_pr!='')
							{
								$is_disabled = 'disabled="true"';
							}
							else
							{
								$is_disabled = '';
							}	
							
							$cb_supp = "RUJUKAN : ".$rs_supp->getMenu2('kode_supp[]',$rs->fields['kode_supp'],true,false,'class="textbox" '.$is_disabled.' onchange="MWJ_findObj(\'kode_supp'.$rs->fields['lodid'].'\').value=this.value;getKodeBrg(\''.$rs->fields['lpid'].'\',this,\''.$rs->fields['lodid'].'\')"')."<input type='hidden' name='kode_supp".$rs->fields['lodid']."' value='".$rs->fields['kode_supp']."'>";
						}
						else
						{
							$cb_supp = '';
						}
            //echo $rs->fields['tipe_hasil'] . '<br>';
						if($rs->fields['tipe_hasil']==1)
						{
							if($disable_isi == true) $is_disabled = 'disabled="true"';
							$formula = '';
							$metode = '<input type="text" name="metode'.$rs->fields['lodid'].'" value="'.$rs->fields['metode'].'" style="width:150pt;" '.$is_disabled.' />'	;	
							$result = '<input type="text" name="result'.$rs->fields['lodid'].'" value="'.$rs->fields['result'].'" style="width:150pt;" '.$is_disabled.' />'	;	
							$vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['nnormal'].'" style="width:80pt;" '.$is_disabled.'  />';	
						}
						elseif($rs->fields['tipe_hasil']==2)
						{
							if($disable_isi == true)
							{
								$is_disabled = 'disabled="true"';
								$metode = '<input type="text" name="metode'.$rs->fields['lodid'].'" value="'.$rs->fields['metode'].'" style="width:300pt;" '.$is_disabled.' />'	;
								$result = '<input type="text" name="result'.$rs->fields['lodid'].'" value="'.$rs->fields['result'].'" style="width:300pt;" '.$is_disabled.' />'	;
								$vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['nnormal'].'" style="width:80pt;" '.$is_disabled.'  />';	
							}
							else
							{
								$metode = '<div style="styles:clear">
											<textarea  name="metode'.$rs->fields['lodid'].'" rows="3" style="width: 95%;" '.$disable_isi.'>'.$rs->fields['metode'].'</textarea>
										<div style="styles:clear">';
								$result = '<div style="styles:clear">
											<textarea  name="result'.$rs->fields['lodid'].'" rows="3" style="width: 95%;" '.$disable_isi.'>'.$rs->fields['result'].'</textarea>
										<div style="styles:clear">';	
								$vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['nnormal'].'" style="width:80pt;" '.$disable_isi.' />';	
							}

							$formula = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&from=lab&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rs->fields['lpid'].'&locid='.$rs->fields['lodid'].'&{SID}\',\'select_formula\',800,400,\'yes\');">';	
						}
						elseif($rs->fields['tipe_hasil']==3)
						{
							if($disable_isi == true) $is_disabled = 'disabled="true"';
							$metode = '<input type="text" name="metode'.$rs->fields['lodid'].'" value="'.$rs->fields['metode'].'" style="width:150pt;" '.$is_disabled.' />'	;	
							$result = '<label>
													<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="0" '.(($rs->fields['result']=='0') ? 'checked="checked"' : '' ).' />'.$base->getLang('Normal').'
												 </label>
												 <label>
													<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="1" '.(($rs->fields['result']==1) ? 'checked="checked"' : '' ).' />'.$base->getLang('Negatif').'
												 </label>
												 <label>
												 	<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="2" '.(($rs->fields['result']==2) ? 'checked="checked"' : '' ).' />
													'.$base->getLang('Positif').'
												</label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rs->fields['lodid'].'" id="result_note'.$rs->fields['lodid'].'" value="' . $rs->fields['result_note'] . '" size="5pt" />
												</label>';	
							$vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['nnormal'].'" style="width:80pt;" '.$disable_isi.' />';
							$formula = '';	
							
						}
						elseif($rs->fields['tipe_hasil']==4)
						{
							$metode = '<input type="text" name="metode'.$rs->fields['lodid'].'" value="'.$rs->fields['metode'].'" style="width:150pt;" '.$is_disabled.' />'	;	
							$result = '<label>
													<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="5" '.(($rs->fields['result']==5) ? 'checked="checked"' : '' ).' />'.$base->getLang('Normal').'&nbsp;
												</label>
												<label>
													<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="3" '.(($rs->fields['result']==3) ? 'checked="checked"' : '' ).' />'.$base->getLang('Reactive').'
												</label>
												<label>
													<input type="radio" '.$is_disabled.' name="result'.$rs->fields['lodid'].'" id="result'.$rs->fields['lodid'].'" value="4" '.(($rs->fields['result']==4) ? 'checked="checked"' : '' ).' />'.$base->getLang('Non Reactive').'
												</label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rs->fields['lodid'].'" id="result_note'.$rs->fields['lodid'].'" value="' . $rs->fields['result_note'] . '" size="5pt" />
												</label>';	
							$vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['nnormal'].'" style="width:80pt;" '.$disable_isi.' />';
							$formula = '';	
							
						}

            if($rs->fields['no_kunjungan'] != '')
            {
              $is_disabled = 'disabled="true"';
              $formula = '';
              $metode = '<input type="text" name="metode'.$rs->fields['lodid'].'" value="'.$rs->fields['lis_metode'].'" style="width:150pt;" '.$is_disabled.' />' ;
              $result = '<input type="text" name="result'.$rs->fields['lodid'].'" value="'.$rs->fields['hasil'].'" style="width:150pt;" '.$is_disabled.' />' ;
              $vn_normal = '<input name="nnormal'.$rs->fields['lodid'].'" value="'.$rs->fields['normal'].'" style="width:80pt;" '.$is_disabled.'  />';
            }

						$cek_malaria = $base->dbGetone("SELECT 'ada'
														FROM laboratory_order_chem_detail a, laboratory_param b
														WHERE b.lpid = a.lpid AND LOWER(b.lpname) LIKE LOWER('malaria')
															AND a.lodid = ".$rs->fields['lodid']);
						if ($cek_malaria == 'ada') {
							$sqlr = "SELECT 'MIKROSKOP' AS name, 1 AS id UNION
									SELECT 'RDT' AS name, 2 AS id
									ORDER BY id";
							$rsr = $base->dbQuery($sqlr);
							$result .= "<br />".$rsr->getMenu2('use_equip['.$rs->fields['lodid'].']', $rs->fields['use_equip'], true, false, 'class="textbox" id="use_equip['.$rs->fields['lodid'].']"');

							$sqlr = "SELECT 'PF' AS name, 1 AS id UNION
									SELECT 'PV' AS name, 2 AS id UNION
									SELECT 'PM' AS name, 3 AS id UNION
									SELECT 'PO' AS name, 4 AS id UNION
									SELECT 'MIX' AS name, 5 AS id UNION
									SELECT 'GF' AS name, 6 AS id UNION
									SELECT 'GV' AS name, 7 AS id UNION
									SELECT 'SCHIZON' AS name, 8 AS id
									ORDER BY id";
							$rsr = $base->dbQuery($sqlr);
							$result .= "&nbsp;".$rsr->getMenu2('jenis_parasit['.$rs->fields['lodid'].']', $rs->fields['jenis_parasit'], true, false, 'class="textbox" id="jenis_parasit['.$rs->fields['lodid'].']"');
						}

						/*$formula = '<input type="button" name="Button" value="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&doc_id=\'+this.form.tester_id.value+\'&locid='.$rs->fields['lodid'].'&{SID}\',\'select_formula\',600,400,\'yes\');"> <br />  ';*/
						$info_nreff =$rs->fields['nreff'];
						$note_nnormal =$rs->fields['note_nnormal'];			
						
						$rs_flag = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
						$input_flag = $rs_flag->getMenu2('flag'.$rs->fields['lodid'],$rs->fields['flag'],false,false,0, ' class="textbox" style="width: 100%;" ');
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
			# MCU
					$desc = "";
					if($rs->fields['persentase_pengurang_tarif'] > 0) $desc = " <span style='color:#ff0000;'>(Tidak jadi dilakukan)</span>";
                    
					if($rs->fields['lgdid'] == '')
					{
						$group_deses = '';
					}
					else
					{
						$nama_groupdeses = $base->dbGetOne("SELECT name FROM lab_group_deases WHERE lgdid={$rs->fields['lgdid']}");
						$group_deses = " - <font color='red'><b><u> [".$nama_groupdeses."]</u></b></font>";
					}
					
					if($rs->fields['bpid'] != '')
					{
						$status = $base->getLang('Tutup');
						$fungsi_delete = 'none';
						$dis_cito = 'disabled';
					}
					else if($rs->fields['is_mcu']=='t')
					{
						$status = 'ORDER MCU';
						$fungsi_delete = 'none';
					}
					else
					{
						$status = '';
						$fungsi_delete = 'show';
						$dis_cito='';
					}
					
					if($rs->fields['lpgid']==$n_vlpgid)
					{
						$name_gr="";
					}
					else
					{
						$name_gr="<tr class='grp'>
									<td colspan='12'>".$rs->fields['lpgrname']."</td>
							  </tr>";
					}
					
                    //icep 110613, filter nama parameter khusus family
                    $vnama_param = explode('[',$rs->fields['lpname']);
                    $rowsub2 = explode('[',$rowsub);
                    //var_dump($rowsub2);

                    $model_mapid = $disable_isi == true ? 7 : 6;

                    $data_mapid = $rs->fields['mpaid'];

                    $cek_jumlah_alat = $base->dbGetone("SELECT count(*) FROM mst_penunjang_alat_detail WHERE penunjang_id = '".$rs->fields['lpid']."'");

                    if($cek_jumlah_alat > 0 AND $cek_jumlah_alat < 2 && $rs->fields['mapid']=='')
                    {
                    	$data_mapid = $base->dbGetone("SELECT mapid FROM mst_penunjang_alat_detail WHERE penunjang_id = '".$rs->fields['lpid']."'");
                    }

                    $mapid = $this->_get_combo_alat_penunjang($base, 2, $data_mapid, true, $model_mapid, $rs->fields['lodid'], $rs->fields['lpid']);

                    if($rs->fields['no_kunjungan'] != '')
                    {

                      

                    }

					$tpl->assignDynamic('row',array(
						'GROUP_PARAM' => $name_gr,
						'VIS_PA'      => $rs->fields['is_pa'],
                        'VNJ_LAB' => $hasil_nj,
                        'ISCONFM' => $is_confirm,
                        'LOCATION' => "?mod=laboratory_act_edit_para&act=del&locid=".$this->get_var("locid")."&lpid=".$rs->fields['lpid']."&lodid=".$rs->fields['lodid']."&no_urut=".$rs->fields['nil_urut']."&".MYSID,
                        'ROWID' => $rs->fields['lodid'],
                        'CONFMSTAT' => $confm_stat,
                        'DEL_FUN'		=> $fungsi_delete,
						'STATUS_BAYAR'	=> $status,
						'VBGC'			=>  ($rs->fields['is_rujukan']=='t') ? '#F5F5F5' : '#E9E9E9',
						'LPID'		=>  $rs->fields['lpid'],
						'VLODID'		=>  $rs->fields['lodid'],
						'gmenu'			=>  ($rs->fields['is_rujukan']=='t') ? $provider : '',	
						'gmenu_2'		=>  $provider_2,
						'VUNIT'			=>  ($rs->fields['is_header']=='t')?"":$rs->fields['lpsatuan'],
						'VUNITT'		=> 	($rs->fields['is_header']=='t')?"":$rs->fields['lpsatuan'],
						'VNORMAL' 		=>	$vn_normal,//$nnormal,
						'VKETERANGAN'	=>  nl2br($note_nnormal),
						'VMETODE'		=>  $metode,
						'CB_ALAT'		=>  $mapid,
						'VRESULT'		=>  $result,
						'FORMULA'		=> $formula,
						'VCAT_RESULT'		=>  $rs->fields['result_note'],
						'VNO_PARAM'		=>  $rs->fields['ltpid'],
						//'VNAMA_PARAM'		=>  $rs->fields['lpname'] . $desc . $group_deses,
                        'VNAMA_PARAM'		=>  $vnama_param[0] . $desc . $group_deses, //icep
						'VNAMA_KAT'		=>  $rs->fields['lpgrname'].$icon,
                        'VKODE_RUJUKAN' =>  $rs->fields['kode_rujukan'],
                        'VIS_RUJUK'     =>  $vi_rujuk,
                        'VIS_RUJUKAN'   =>  $vi_rujukan,
						'VCB_SUPP'      => $cb_supp,
                        'VKODE_SUPP'    =>  $rs->fields['kode_supp'],
                        'VNAMA_SUPP'    =>  ($rs->fields['kode_supp']=='')?"":$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp='".$rs->fields['kode_supp']."'"),
						'VNO'			=>  $no_res+1,
						'NO'			=>  $no_res,
						'cito_val'		=>  ($rs->fields['is_cito']=='t')?'t':'f',
                        'VID'           =>  $id++,
						'VINFO_NREF'	=>  $info_nreff,
				        'ROWSUB'		=>  $rowsub,
                        //'ROWSUB'		=>  $rowsub2[0],//icep
						'VHRG_RUJ'		=>  $vhrg_ruj,
						'VPRINT_CHECKED'=>  ($rs->fields['is_printable']=='t')?'checked':'',
						'vchecked_cito'	=>  ($rs->fields['is_cito']=='t')?'checked':'',
						'VCLAS'			=>  ($rs->fields['is_cito']=='t')?'cito':'green',
						'VOR_CIT'		=>   ($rs->fields['is_cito']=='t')?'<font color="red"><b><i>&nbsp;&nbsp;&nbsp;[CITO]</i></b></font>':'',
						'dis_cito'		=> $dis_cito,
						'CHKDEPLO'		=> ($rs->fields['is_deplo']=='t')?'checked':'',
					 ));
				
						//$tpl2->emptyparsedpage();		
        		$tpl->parseConcatDynamic('row');	
						$no_res++;
				
				$n_vlpgid = $rs->fields['lpgid'];
				$rs->moveNext();
				$num_row++;
			}
			
			$tpl->assign(array(
									'MAX_ROW'     =>  $no_res,
									'NM_ROW'      =>  $no_res,
									'VTOTAL'	    =>  $this->format_money($base,$vtotal),
									'VTOTAL_CITO'	=>  $this->format_money($base,$vtotal_cito),
									'VTAGPAS'	    =>  $this->format_money($base,$tagihan_pasien),
									# 'DISP_CITO'	  =>  ($is_cito && (($is_valid=='f' || $is_valid=='') && $finish==''))?"":"none", # myTask : konfirmasi kedatangan penunjang
									'DISP_CITO'	  =>  ($is_cito && (intval($konfirm_id) == 0 && $finish==''))?"":"none", # myTask : konfirmasi kedatangan penunjang
									'DISP_TAGPAS'	=>  ($is_perusahaan)?"":"none",
									'STYLE'		    =>  ($is_perusahaan)?"kotak":"",
                  'Item'        =>  $base->getLang('Item'),
                  'Jumlah'      =>  $base->getLang('Jumlah'),
									'Jam_Periksa'	=> $base->getLang('Jam Specimen'),
									));
			//====== add by akim=========
			$rs=$base->dbquery("SELECT blood_no,urine_no,stool_no,bodyfluid_no,
																	(case when specimen_time is null then
																			to_char(now(),'HH:MI')
																	else
																			specimen_time
																	end) as specimen_time,is_finished
																	FROM laboratory_order_chem WHERE locid='$locid'");
			$specimen_time=explode(":",$rs->fields['specimen_time']);
			$tpl->assign(array(
					'VBLOODNO'	=>$rs->fields['blood_no'],
					'VURINENO'	=>$rs->fields['urine_no'],
					'VSTOOLNO'	=>$rs->fields['stool_no'],
					'VBODYFLUIDNO'	=>$rs->fields['bodyfluid_no'],
					'chk1'	=>$rs->fields['is_finished'] == 't' ? 'checked' : '',
					'chk2'	=>$rs->fields['is_finished'] == 'f' ? 'checked' : '',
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
			$login =  $_SESSION['userdata']->pid;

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
			$tpl = $base->_get_tpl('laboratory_list_order_edit_auth.html');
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
	
	//===proses sub parameter
    function _process_sub_param($base,$locid,$lodid,$lpid,$vno,&$id,$no_urut)/*{{{*/
    {	
		  //if($this->S['userdata']->pid == 1) $base->db->debug=true;
		  $action = $this->get_var('action');
							
		  $tpl =& $base->_get_tpl('row_laboratory_result_edit.html');
		  
		  $is_valid =	$base->dbGetOne("SELECT is_valid FROM laboratory_order_chem WHERE locid='$locid'");
		  
		  if($is_valid == '' || $is_valid == 'f')
		  {
			$is_disabled  = true;
			$disabled_isi = 'disabled="true"';
		  }
		  else
		  {
			$disabled_is = '';
		  }
		  
		  $tpl->defineDynamicBlock(array('row'));
		  
		  $sql = "SELECT c.lpid, c.lpname, c.nreff, c.lpsatuan, c.tipe_hasil, b.lodid, b.result, b.kode_supp, c.is_rujukan, 
							c.kode_rujukan, c.is_header, b.subdata, b.nnormal_sub, b.nnormal,b.subkode_supp,id_parent, b.is_deplo, 
							b.note_nnormal, b.result_note, b.metode, b.mapid
              	, lh.no_kunjungan, lh.unit, lh.normal, lh.hasil, lh.metode as lis_metode
		  		, b.flag, b.ssid, b.scmid
				FROM laboratory_order_chem_detail b
              , laboratory_param c
                LEFT JOIN lab_hasil lh ON (lh.no_kunjungan::integer = {$locid} AND lh.kode_pemeriksaan = c.kode_lis)
					WHERE b.lpid_parent = ".$lpid." and b.lpid = c.lpid and b.locid = ".$locid." AND b.no_urut = {$no_urut} AND id_parent = 2
					ORDER by b.lodid, c.lpid, c.lpname";
		  // $this->myprint_r($sql );
		  $rschild = $base->dbquery($sql);
				
		  $no = 1;
		  
		  while(!$rschild->EOF)
		  {
				$mylodid = $rschild->fields['lodid'];
						
				//tampilan anak ke 1 dari header
				if($rschild->fields['is_header']=='t')
				{
					$metode ='';
					$hasil ='';
					$formula='';
					$nnormal=''; 
					$info_nreff = '';
					$cb_supp ='';
					$visRujukan = '';
					$note_nnormal = '';
					$virujuk = '';
					$mapid = '';
					$input_flag = '';
					$rs_speciment = $base->dbquery("SELECT display, ssid FROM snomedct_speciment");
					$snomedct_speciment = $rs_speciment->getMenu2('ssid'.$rschild->fields['lodid'],$rschild->fields['ssid'],true,false,0, ' class="textbox" style="width: 100%;" ');
					$rs_collect_method = $base->dbquery("SELECT display, scmid FROM snomedct_collect_method");
					$snomedct_collect_method = $rs_collect_method->getMenu2('scmid'.$rschild->fields['lodid'],$rschild->fields['scmid'],true,false,0, ' class="textbox" style="width: 100%;" ');
				}
				else
				{
					$rs_flag = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
					$input_flag = $rs_flag->getMenu2('flag'.$rschild->fields['lodid'],$rschild->fields['flag'],false,false,0, ' class="textbox" style="width: 100%;" ');
					$snomedct_speciment = '';
					$snomedct_collect_method = '';
					$model_mapid = $is_disabled == true ? 4 : 3;
					$rs_supp = $base->dbQuery("SELECT b.nama_supp, a.kode_supp FROM obatsupplier a,mst_supplier b WHERE a.kode_supp=b.kode_supp AND a.kode_brg='{$rschild->fields['kode_rujukan']}' AND b.is_lab='t'");

					if($rschild->fields['is_rujukan'] == 't')
					{
						$kode_brg = $base->dbGetOne("SELECT kode_rujukan FROM laboratory_param WHERE lpid={$rschild->fields['lpid']}");
						$lodid_pr=$base->dbGetOne("SELECT lodid FROM spb_gudang_besar_d WHERE kode_brg='{$kode_brg}' AND lodid={$rschild->fields['lodid']}");
						if($lodid_pr != '')
						{
							$disabled_isi = 'disabled="true"';
						}
						$cb_supp = $base->getLang('Rujukan').':'.$rs_supp->getMenu2('kode_supp[]',$rschild->fields['kode_supp'],true,false,0,'class="textbox" '.$disabled_isi.' onchange="MWJ_findObj(\'kode_supp'.$rschild->fields['lodid'].'\').value=this.value;getKodeBrg(\''.$rschild->fields['lpid'].'\',this,\''.$rschild->fields['lodid'].'\');"')." <input type='hidden' name='kode_supp".$rschild->fields['lodid']."' value='".$rschild->fields['kode_supp']."'>";
					}
					else
					{
						$cb_supp = '';
					}
					
					if($rschild->fields['tipe_hasil'] == 1)
					{	
						$formula = '';
						$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['metode'].'" style="width:150pt;" '.$disabled_isi.' />';
						$hasil   = '<input name="result'.$rschild->fields['lodid'].'" value="'.$rschild->fields['result'].'" style="width:150pt;" '.$disabled_isi.' />';
						$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi.' />';//$rschild->fields['nnormal'];
					}
					elseif($rschild->fields['tipe_hasil'] == 2)
					{
						if($is_disabled  == true)
						{
							$formula = '';
							$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['metode'].'" style="width:300pt;" '.$disabled_isi.' />';
							$hasil   = '<input name="result'.$rschild->fields['lodid'].'" value="'.$rschild->fields['result'].'" style="width:300pt;" '.$disabled_isi.' />';
							$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi.' />';
						}
						else
						{
							$formula = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&from=lab&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rschild->fields['lpid'].'&locid='.$rschild->fields['lodid'].'&{SID}\',\'select_formula\',800,400,\'yes\');">';
							$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['metode'].'" style="width:150pt;" '.$disabled_isi.' />';
							$hasil = '<div style="styles:clear">
											<textarea  name="result'.$rschild->fields['lodid'].'" rows="3" style="width: 95%;">'.$rschild->fields['result'].'</textarea>
											</div>';
							$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['nnormal'].'" style="width:80pt;" />';//$rschild->fields['nnormal'];
						}
					}
					elseif($rschild->fields['tipe_hasil']==3)
					{
						$formula = '';
						$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['metode'].'" style="width:150pt;" '.$disabled_isi.' />';
						$hasil = '<label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="0" '.(($rschild->fields['result']=='0') ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Normal').'
									  </label>
									  <label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="1" '.(($rschild->fields['result']==1) ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Negative').'
									  </label>
									  <label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="2"  '.(($rschild->fields['result']==2) ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Positive').'
									  </label>
										&nbsp;&nbsp;
										<label>
											<input type="text" '.$is_disabled.' name="result_note'.$rschild->fields['lodid'].'" id="result_note'.$rschild->fields['lodid'].'" value="' . $rschild->fields['result_note'] . '" size="5pt" />
										</label>';	
						$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi.' />';//$rschild->fields['nnormal'];	
					}
					elseif($rschild->fields['tipe_hasil']==4)
					{
						$formula = '';
						$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['metode'].'" style="width:150pt;" '.$disabled_isi.' />';
						$hasil = '<label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="5" '.(($rschild->fields['result']==5) ? 'checked="checked"' : '' ).' '.$disabled_isi.'/>'.$base->getLang('Normal').'
									  </label>
									  <label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="3" '.(($rschild->fields['result']==3) ? 'checked="checked"' : '' ).' '.$disabled_isi.'/>'.$base->getLang('Reactive').'
									  </label>
									  <label>
										  <input type="radio" name="result'.$rschild->fields['lodid'].'" id="result'.$rschild->fields['lodid'].'" value="4" '.(($rschild->fields['result']==4) ? 'checked="checked"' : '' ).' '.$disabled_isi.' />'.$base->getLang('Non Reactive').'
									  </label>
										&nbsp;&nbsp;
										<label>
											<input type="text" '.$is_disabled.' name="result_note'.$rschild->fields['lodid'].'" id="result_note'.$rschild->fields['lodid'].'" value="' . $rschild->fields['result_note'] . '" size="5pt" />
										</label>';
						$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi.' />';//$rschild->fields['nnormal'];	
					}
						$info_nreff = $rschild->fields['nreff'];

					// $mapid = $this->_get_combo_alat_penunjang($base, 2, $rschild->fields['mapid'], true, $model_mapid, $rschild->fields['lodid']);
				}

				if($rschild->fields['no_kunjungan'] != '')
				{
					$disabled_isi = 'disabled="true"';
					$metode   = '<input name="metode'.$rschild->fields['lodid'].'" value="'.$rschild->fields['lis_metode'].'" style="width:150pt;" '.$disabled_isi.' />';
					$hasil   = '<input name="result'.$rschild->fields['lodid'].'" value="'.$rschild->fields['hasil'].'" style="width:150pt;" '.$disabled_isi.' />';
					$nnormal = '<input name="nnormal'.$rschild->fields['lodid'].'" value="'.$rschild->fields['normal'].'" style="width:80pt;" '.$disabled_isi.' />';          
				}
					 
					$sub_row ='';
					$sqlchild1 = "SELECT c.lpid, c.lpname, c.nreff, c.lpsatuan, c.tipe_hasil, b.lodid, b.result, b.kode_supp, c.is_rujukan, 
											c.kode_rujukan, c.is_header, b.subdata, b.nnormal_sub, b.nnormal,b.subkode_supp,id_parent, b.is_deplo, 
											b.note_nnormal, b.result_note, b.metode, b.mapid
                      , lh.no_kunjungan, lh.unit, lh.normal, lh.hasil, lh.metode as lis_metode
										FROM laboratory_order_chem_detail b, 
                        laboratory_param c
                        LEFT JOIN lab_hasil lh ON (lh.no_kunjungan::integer = {$locid} AND lh.kode_pemeriksaan = c.kode_lis)
										WHERE b.lpid_parent = ".$rschild->fields['lpid']." and b.lpid = c.lpid and b.locid = ".$locid." AND b.no_urut = {$no_urut} AND id_parent = 3
										ORDER by b.lodid, c.lpid, c.lpname";
					$rschild1  = $base->dbQuery($sqlchild1);
					$sub_no=1;
					while(!$rschild1->EOF)
					{
						if($rschild1->fields['is_header']=='t')
						{
							$metode1 ='';
							$hasil1 ='';
							$formula1='';
							$nnormal1=''; 
							$note_nnormal1=''; 
							$info_nreff1 = '';
							$cb_supp1 ='';
							$visRujukan1 = '';
							$virujuk1 = '';
							$mapid1 = '';
							$input_flag1 = '';
							$rs_speciment1 = $base->dbquery("SELECT display, ssid FROM snomedct_speciment");
							$snomedct_speciment1 = $rs_speciment1->getMenu2('ssid'.$rschild1->fields['lodid'],$rschild1->fields['ssid'],true,false,0, ' class="textbox" style="width: 100%;" ');
							$rs_collect_method1 = $base->dbquery("SELECT display, scmid FROM snomedct_collect_method");
							$snomedct_collect_method1 = $rs_collect_method1->getMenu2('scmid'.$rschild1->fields['lodid'],$rschild1->fields['scmid'],true,false,0, ' class="textbox" style="width: 100%;" ');
						}
						else
						{
							$rs_flag1 = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
							$input_flag1 = $rs_flag1->getMenu2('flag'.$rschild1->fields['lodid'],$rschild1->fields['flag'],false,false,0, ' class="textbox" style="width: 100%;" ');
							$snomedct_speciment1 = '';
							$snomedct_collect_method1 = '';

							$rs_supp1 = $base->dbQuery("SELECT b.nama_supp, a.kode_supp FROM obatsupplier a,mst_supplier b WHERE a.kode_supp=b.kode_supp AND a.kode_brg='{$rschild1->fields['kode_rujukan']}' AND b.is_lab='t'");  
							if($rschild1->fields['is_rujukan'] == 't')
							{
								$kode_brg1 = $base->dbGetOne("SELECT kode_rujukan FROM laboratory_param WHERE lpid={$rschild1->fields['lpid']}");
								$lodid_pr1=$base->dbGetOne("SELECT lodid FROM spb_gudang_besar_d WHERE kode_brg='{$kode_brg1}' AND lodid={$rschild1->fields['lodid']}");
								if($lodid_pr1 != '')
								{
									$disabled_isi1 = 'disabled="true"';
								}
								$cb_supp1 = $base->getLang('Rujukan').':'.$rs_supp1->getMenu2('kode_supp[]',$rschild1->fields['kode_supp'],true,false,0,'class="textbox" '.$disabled_isi1.' onchange="MWJ_findObj(\'kode_supp'.$rschild1->fields['lodid'].'\').value=this.value;getKodeBrg(\''.$rschild1->fields['lpid'].'\',this,\''.$rschild1->fields['lodid'].'\');"')." <input type='hidden' name='kode_supp".$rschild1->fields['lodid']."' value='".$rschild1->fields['kode_supp']."'>";
							}
							else
							{
								$cb_supp1 = '';
							}
							
							$model_mapid1 = $is_disabled1 == true ? 4 : 3;
							if($rschild1->fields['tipe_hasil'] == 1)
							{	
								$formula1 = '';
								$metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['metode'].'" style="width:150pt;" '.$disabled_isi1.' />';
								$hasil1   = '<input name="result'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['result'].'" style="width:150pt;" '.$disabled_isi1.' />';
								$nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi1.' />';//$rschild->fields['nnormal'];
							}
							elseif($rschild1->fields['tipe_hasil'] == 2)
							{
								if($is_disabled1  == true)
								{
									$formula1 = '';
									$metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['metode'].'" style="width:300pt;" '.$disabled_isi1.' />';
									$hasil1   = '<input name="result'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['result'].'" style="width:300pt;" '.$disabled_isi1.' />';
									$nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi1.' />';
								}
								else
								{
									$formula1 = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&from=lab&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rschild1->fields['lpid'].'&locid='.$rschild1->fields['lodid'].'&{SID}\',\'select_formula\',800,400,\'yes\');">';
									$metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['metode'].'" style="width:150pt;" '.$disabled_isi1.' />';
									$hasil1 = '<div style="styles:clear">
												<textarea  name="result'.$rschild1->fields['lodid'].'" rows="3" style="width: 95%;">'.$rschild1->fields['result'].'</textarea>
												</div>';
									$nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" />';
								}
							}
							elseif($rschild1->fields['tipe_hasil']==3)
							{
								$formula1 = '';
								$metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['metode'].'" style="width:150pt;" '.$disabled_isi1.' />';
								$hasil1 = '<label>
										  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="0" '.(($rschild1->fields['result']=='0') ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Normal').'
									  </label>
									  <label>
											  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="1" '.(($rschild1->fields['result']==1) ? 'checked="checked"' : '' ).'  '.$disabled_isi1.' />'.$base->getLang('Negative').'
										  </label>
										  <label>
											  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="2"  '.(($rschild1->fields['result']==2) ? 'checked="checked"' : '' ).'  '.$disabled_isi1.' />'.$base->getLang('Positive').'
										  </label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rschild1->fields['lodid'].'" id="result_note'.$rschild1->fields['lodid'].'" value="' . $rschild1->fields['result_note'] . '" size="5pt" />
												</label>';	
								$nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi1.' />';//$rschild->fields['nnormal'];	
							}
							elseif($rschild1->fields['tipe_hasil']==4)
							{
								$formula1 = '';
								$metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['metode'].'" style="width:150pt;" '.$disabled_isi1.' />';
								$hasil1 = '<label>
										  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="5" '.(($rschild1->fields['result']==5) ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Normal').'
									  </label>
									  <label>
											  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="3" '.(($rschild1->fields['result']==3) ? 'checked="checked"' : '' ).' '.$disabled_isi1.'/>'.$base->getLang('Reactive').'
										  </label>
										  <label>
											  <input type="radio" name="result'.$rschild1->fields['lodid'].'" id="result'.$rschild1->fields['lodid'].'" value="4" '.(($rschild1->fields['result']==4) ? 'checked="checked"' : '' ).' '.$disabled_isi1.' />'.$base->getLang('Non Reactive').'
										  </label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rschild1->fields['lodid'].'" id="result_note'.$rschild1->fields['lodid'].'" value="' . $rschild1->fields['result_note'] . '" size="5pt" />
												</label>';
								$nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi1.' />';//$rschild->fields['nnormal'];	
							}
							$info_nreff1 = $rschild->fields['nreff'];	
							$note_nnormal1 = nl2br($rschild1->fields['note_nnormal']);
							// $mapid1 = $this->_get_combo_alat_penunjang($base, 2, $rschild1->fields['mapid'], true, $model_mapid1, $rschild1->fields['lodid']);
						}
						
						$chkdeplochecked = 	($rschild1->fields['is_deplo'] =='t') ? 'checked' : '';
						$deplo = '<input type="checkbox" name="deplo['.$rschild1->fields['lodid'].']" id="deplo['.$rschild1->fields['lodid'].']" value="t" '.$chkdeplochecked.' />';

				$rs_flag = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
				$input_flag = $rs_flag->getMenu2('flag'.$rschild1->fields['lodid'],$rschild1->fields['flag'],false,false,0, ' class="textbox" style="width: 100%;" ');

            if($rschild1->fields['no_kunjungan'] != '')
            {
              $disabled_isi1 = 'disabled="true"';
              $formula1 = '';
              $metode1   = '<input name="metode'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['lis_metode'].'" style="width:150pt;" '.$disabled_isi1.' />';
              $hasil1   = '<input name="result'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['hasil'].'" style="width:150pt;" '.$disabled_isi1.' />';
              $nnormal1 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['normal'].'" style="width:80pt;" '.$disabled_isi1.' />';
            }
						
						//last edit icep 160713
						$sub_row .= "<tr><td>&nbsp;</td><td>&nbsp;</td><td valign='top'><strong>".$vno.'.'.$no.".".$sub_no."</strong>&nbsp;".$rschild1->fields['lpname']."&nbsp;&nbsp;".$formula1."<input type=\"hidden\" id=\"is_rujukan\" name=\"is_rujukan[]\" value=\"{$rschild1->fields['is_rujukan']}\" /><input type=\"hidden\" id=\kode_rujukan\" name=\"kode_rujukan[]\" /><br \> ".$cb_supp1." </td><td>".$metode1."</td><td>".$hasil1."</td><td align='center'>".$nnormal1."</td><td>".$info_nreff1."</td><td>".$note_nnormal1."</td><td>".$rschild1->fields['lpsatuan']."</td><td align='center'>".$deplo."</td><td align='center'></td></tr>";	
						
						$sqlchild2 = "SELECT c.lpid, c.lpname, c.nreff, c.lpsatuan, c.tipe_hasil, b.lodid, b.result, b.kode_supp, c.is_rujukan, 
												c.kode_rujukan, c.is_header, b.subdata, b.nnormal_sub, b.nnormal,b.subkode_supp,id_parent, b.is_deplo,
												b.note_nnormal, b.result_note, b.metode, b.mapid
                          , lh.no_kunjungan, lh.unit, lh.normal, lh.hasil, lh.metode as lis_metode
											FROM laboratory_order_chem_detail b, laboratory_param c LEFT JOIN lab_hasil lh ON (lh.no_kunjungan::integer = {$locid} AND lh.kode_pemeriksaan = c.kode_lis)
											WHERE b.lpid_parent = ".$rschild1->fields['lpid']." and b.lpid = c.lpid and b.locid = ".$locid." AND b.no_urut = {$no_urut} AND id_parent = 4
											ORDER by b.lodid, c.lpid, c.lpname";
						$rschild2  = $base->dbQuery($sqlchild2);
						$sub_no2=1;
						while(!$rschild2->EOF)
						{
							$rs_supp2 = $base->dbQuery("SELECT b.nama_supp, a.kode_supp FROM obatsupplier a,mst_supplier b WHERE a.kode_supp=b.kode_supp AND a.kode_brg='{$rschild2->fields['kode_rujukan']}' AND b.is_lab='t'");  
							if($rschild2->fields['is_rujukan'] == 't')
							{
								$kode_brg2 = $base->dbGetOne("SELECT kode_rujukan FROM laboratory_param WHERE lpid={$rschild2->fields['lpid']}");
								$lodid_pr2 =$base->dbGetOne("SELECT lodid FROM spb_gudang_besar_d WHERE kode_brg='{$kode_brg2}' AND lodid={$rschild2->fields['lodid']}");
								if($lodid_pr2 != '')
								{
									$disabled_isi2 = 'disabled="true"';
								}
								$cb_supp2 = $base->getLang('Rujukan').':'.$rs_supp2->getMenu2('kode_supp[]',$rschild2->fields['kode_supp'],true,false,0,'class="textbox" '.$disabled_isi2.' onchange="MWJ_findObj(\'kode_supp'.$rschild2->fields['lodid'].'\').value=this.value;getKodeBrg(\''.$rschild2->fields['lpid'].'\',this,\''.$rschild1->fields['lodid'].'\');"')." <input type='hidden' name='kode_supp".$rschild2->fields['lodid']."' value='".$rschild2->fields['kode_supp']."'>";
							}
							else
							{
								$cb_supp2 = '';
							}
							
							$model_mapid2 = $is_disabled1 == true ? 4 : 3;
							if($rschild2->fields['tipe_hasil'] == 1)
							{	
								$formula2 = '';
								$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['metode'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$hasil2   = '<input name="result'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['result'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$nnormal2 = '<input name="nnormal'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi2.' />';//$rschild->fields['nnormal'];
							}
							elseif($rschild2->fields['tipe_hasil'] == 2)
							{
								if($is_disabled1  == true)
								{
									$formula2 = '';
									$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['metode'].'" style="width:300pt;" '.$disabled_isi2.' />';
									$hasil2   = '<input name="result'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['result'].'" style="width:300pt;" '.$disabled_isi2.' />';
									$nnormal2 = '<input name="nnormal'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi2.' />';
								}
								else
								{
									$formula2 = '<image src="images/icons/soap/catatan.png" title="'.$base->getLang('Template Hasil').'"  onClick="NewWindow(\'?mod=formula_select&from=lab&doc_id=\'+document.getElementById(\'tester_id\').value+\'&lpid='.$rschild1->fields['lpid'].'&locid='.$rschild1->fields['lodid'].'&{SID}\',\'select_formula\',800,400,\'yes\');">';
									$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['metode'].'" style="width:150pt;" '.$disabled_isi2.' />';
									$hasil2 = '<div style="styles:clear">
												<textarea  name="result'.$rschild1->fields['lodid'].'" rows="3" style="width: 95%;">'.$rschild1->fields['result'].'</textarea>
												</div>';
									$nnormal2 = '<input name="nnormal'.$rschild1->fields['lodid'].'" value="'.$rschild1->fields['nnormal'].'" style="width:80pt;" />';
								}
							}
							elseif($rschild2->fields['tipe_hasil']==3)
							{
								$formula2 = '';
								$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['metode'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$hasil2 = '<label>
										  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="0" '.(($rschild2->fields['result']=='0') ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Normal').'
									  </label>
									  <label>
											  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="1" '.(($rschild2->fields['result']==1) ? 'checked="checked"' : '' ).'  '.$disabled_isi2.' />'.$base->getLang('Negative').'
										  </label>
										  <label>
											  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="2"  '.(($rschild2->fields['result']==2) ? 'checked="checked"' : '' ).'  '.$disabled_isi2.' />'.$base->getLang('Positive').'
										  </label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rschild2->fields['lodid'].'" id="result_note'.$rschild2->fields['lodid'].'" value="' . $rschild2->fields['result_note'] . '" size="5pt" />
												</label>';	
								$nnormal2 = '<input name="nnormal'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi2.' />';//$rschild->fields['nnormal'];	
							}
							elseif($rschild2->fields['tipe_hasil']==4)
							{
								$formula2 = '';
								$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['metode'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$hasil2 = '<label>
										  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="5" '.(($rschild2->fields['result']==5) ? 'checked="checked"' : '' ).'  '.$disabled_isi.' />'.$base->getLang('Normal').'
									  </label>
									  <label>
											  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="3" '.(($rschild2->fields['result']==3) ? 'checked="checked"' : '' ).' '.$disabled_isi2.'/>'.$base->getLang('Reactive').'
										  </label>
										  <label>
											  <input type="radio" name="result'.$rschild2->fields['lodid'].'" id="result'.$rschild2->fields['lodid'].'" value="4" '.(($rschild2->fields['result']==4) ? 'checked="checked"' : '' ).' '.$disabled_isi2.' />'.$base->getLang('Non Reactive').'
										  </label>
												&nbsp;&nbsp;
												<label>
													<input type="text" '.$is_disabled.' name="result_note'.$rschild2->fields['lodid'].'" id="result_note'.$rschild2->fields['lodid'].'" value="' . $rschild2->fields['result_note'] . '" size="5pt" />
												</label>';
								$nnormal2 = '<input name="nnormal'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['nnormal'].'" style="width:80pt;" '.$disabled_isi2.' />';//$rschild->fields['nnormal'];	
							}
							$info_nreff2 = $rschild->fields['nreff'];
							$note_nnormal2 = nl2br($rschild2->fields['note_nnormal']);
							// $mapid2 = $this->_get_combo_alat_penunjang($base, 2, $rschild2->fields['mapid'], true, $model_mapid2, $rschild2->fields['lodid']);
							
							
							$chkdeplochecked = 	($rschild2->fields['is_deplo'] =='t') ? 'checked' : '';
							$deplo = '<input type="checkbox" name="deplo['.$rschild2->fields['lodid'].']" id="deplo['.$rschild2->fields['lodid'].']" value="t" '.$chkdeplochecked.' />';

							$rs_flag2 = $base->dbquery("SELECT 'Normal' AS display, 'N' AS id
									UNION ALL
									SELECT 'Abnormal' AS display, 'A' AS id");
							$input_flag2 = $rs_flag2->getMenu2('flag'.$rschild2->fields['lodid'],$rschild2->fields['flag'],false,false,0, ' class="textbox" style="width: 100%;" ');

							if($rschild2->fields['no_kunjungan'] != '')
							{
								$disabled_isi2 = 'disabled="true"';
								$formula2 = '';
								$metode2   = '<input name="metode'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['lis_metode'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$hasil2   = '<input name="result'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['hasil'].'" style="width:150pt;" '.$disabled_isi2.' />';
								$nnormal2 = '<input name="nnormal'.$rschild2->fields['lodid'].'" value="'.$rschild2->fields['normal'].'" style="width:80pt;" '.$disabled_isi2.' />';
							}
						
							//editicep
							$sub_row .= "<tr><td>&nbsp;</td><td>&nbsp;</td><td valign='top'>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>".$vno.'.'.$no.".".$sub_no.".".$sub_no2."</strong>&nbsp;".$rschild2->fields['lpname']."&nbsp;&nbsp;".$formula2."<input type=\"hidden\" id=\"is_rujukan\" name=\"is_rujukan[]\" value=\"{$rschild2->fields['is_rujukan']}\" /><input type=\"hidden\" id=\kode_rujukan\" name=\"kode_rujukan[]\" /><br \>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$cb_supp2." </td><td>".$metode2."</td><td>".$hasil2."</td><td align='center'>".$nnormal2."</td><td>".$info_nreff2."</td><td>".$note_nnormal2."</td><td>".$rschild2->fields['lpsatuan']."</td><td align='center'>".$deplo."</td><td align='center'></td></tr>";	
							$rschild2->moveNext();
							$sub_no2++;
						}
						
						$rschild1->moveNext();
						$sub_no++;
					}
				
				$tpl->AssignDynamic('row', array(
						'SUBNO'			=> '<strong>'.$vno.'.'.$no.'.</strong>',
						'VCHLODID'		=> $mylodid,
						'METHOD'		=> $metode,
						'CB_ALAT'		=> $mapid,
						'INP' 			=> $hasil,
                        'VN_NORMAL'     => $nnormal,
                        'VINFO_NREF'    => $info_nreff,
						'VKETERANGAN'			=> nl2br($rschild->fields['note_nnormal']),
						'VRESULT'		=> '',
						'VCAT_RESULT'	=> '',
						'VNO_PARAM'		=> '',
						'VNAMA_PARAM'	=> $rschild->fields['lpname'],
						'VLODID'		=> $lodid,
						'VNO'			=> $k,
						'NO'			=> $k,
						'VUNIT'			=> $rschild->fields['lpsatuan'],
						'VUNITT'		=> $rschild->fields['lpsatuan'],
						'NREFF'			=> $rschild->fields['nreff'],
						'FORMULA'		=> $formula,
                        'VID'           => $id,
                        'VKODE_RUJUKAN' => $rschild->fields['kode_rujukan'],
                        'VIS_RUJUK'     => $rschild->fields['is_rujukan'],
                        'VIS_RUJUKAN'   => $visRujukan,
						'VCB_SUPP'		=> $cb_sup,
                        'VKODE_SUPP'    => $rschild->fields['kode_supp'],
                        'VNAMA_SUPP'    => ($rschild->fields['kode_supp']=='')?"":$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp='".$rschild->fields['kode_supp']."'"),
                        'VSUB_ROW'      => $sub_row,
                        'VCB_SUPP'      => $cb_supp,
						'LIST'			=> ($no%2!=0)?'odd':'even',
                        'VCHKCHDEPLO'     => ($rschild->fields['is_deplo'] == 't') ? 'checked' : '',
						'CB_SSID'		=> $snomedct_speciment,
						'CB_SCMID'		=> $snomedct_collect_method,
						'CB_FLAG'		=> $input_flag,
					));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rschild->moveNext();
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
	
	//add by zuly
	function sub_laboratorium_list_order_act($base)/*{{{*/ 
	{
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true; #DEBUG

		$jml_row 	= @intval($this->P['jml_row']);		
		$locid 		= @intval($this->P['locid']);
		$regpid 	= $this->get_var('regpid');
		$new_cito 	= $this->get_var('is_cito');
		$kode_supp 	= $this->get_var('kode_supp');
		$is_printable 	= $this->get_var('is_printable');
		$hasil_pus		= array();
		$ab				= $this->get_var("sel_pus");
		$is_pa		= $this->get_var('is_pa', 'f', 'txt');

		$snow_ss = $this->get_var('snow_ss', [], 'array');
		$snow_cm = $this->get_var('snow_cm', [], 'array');
		$snow_c = $this->get_var('snow_c', [], 'array');

		$base->kcfg['soft_error'] = false;//true;
		$base->db->beginTrans();
		$ok = true;
		
		#var_dump($new_cito);
		
		if(!is_array($ab)) $ab=array();
		  		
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
     
		$ubah_cito = (@in_array($new_cito))?TRUE:FALSE;
		$loc_cito = (@in_array($new_cito))?"'on'":"NULL";
		
		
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
			$sqli   = array(); 
			$sql_pr = array();       
			$mst_pr = array();
			$det_pr = array();
			$ada_rujukan = true;			
		  
			$pid_pas=$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid={$regpid}");
			
			if($pid_pas == 0)
			{
				$nama_pasien = $base->dbGetOne("SELECT b.nama_bebas FROM laboratory_order_chem a, regpatient b 
												WHERE a.locid={$locid} AND a.regpid=b.regpid");
				$norm = "OTC";
			}
			else
			{
				$nama_pasien = $base->dbGetOne("SELECT c.name_real FROM laboratory_order_chem a, regpatient b, person c 
												WHERE a.locid={$locid} AND a.regpid=b.regpid AND b.pid=c.pid");
				
				$norm = $this->get_medical_record_id($base->dbGetOne("SELECT b.pid FROM laboratory_order_chem a, regpatient b 
																	  WHERE a.locid={$locid} AND a.regpid=b.regpid"));
			}                                                     
			$existing_locid = $base->dbGetOne("SELECT locid FROM spb_gudang_kecil WHERE locid=".$locid);
			$sql_cekrujukan = "select COUNT(b.kode_rujukan) from laboratory_order_chem_detail a, laboratory_param b where locid = $locid AND a.lpid=b.lpid AND b.is_rujukan = 't'";
			$rs_cekrujukan = $base->dbGetOne($sql_cekrujukan);
			if(($existing_locid=='') && ($this->P['is_finished']=='t')  && ($rs_cekrujukan > 0))
			{
				#echo "Rujukan Laboratorium [".$norm."] ".$nama_pasien;
				$kode_spbgk  = $base->dbGetOne("select get_next_kode_pr('PR LABORATORY')");
				$kode_po     = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");
				$jum_pr      = 0;
				$mst_pr['kode_spbgk']      = $kode_spbgk;
				$mst_pr['kode_po']         = $kode_po;
				$mst_pr['locid']           = $locid;
				$mst_pr['keterangan']      = "Rujukan Laboratorium [".$norm."] ".$nama_pasien;
				$mst_pr['status']          = 1;
				$mst_pr['kode_gk']         = 19;//HardCode Gudang Laboratory
				$mst_pr['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
				$mst_pr['create_id']       = $_SESSION['userdata']->pid;
				$mst_pr['modify_id']       = $_SESSION['userdata']->pid;
				$mst_pr['is_purchase']     = 'f';
				$mst_pr['is_lab']          = 't';
				$mst_pr['is_obat']         = 'f';
					 
				$sql = "SELECT * FROM spb_gudang_kecil WHERE 1=2";
				$rs  = $base->dbquery($sql);
			
				$sqli[]  = $base->db->getInsertSQL($rs,$mst_pr);
			}
			elseif(($existing_locid!='') && ($this->P['is_finished']=='t'))
			{
				$kode_spbgk = $base->dbGetOne("SELECT kode_spbgk FROM spb_gudang_kecil WHERE locid=".$locid);
				$kode_po    = $base->dbGetOne("SELECT kode_po FROM spb_gudang_kecil WHERE locid=".$locid);
				$jum_pr     = intval($base->dbGetOne("SELECT  MAX(SUBSTRING(b.kode_spbgk_d FROM '....$')) 
											   FROM spb_gudang_kecil a, spb_gudang_kecil_d b  
											   WHERE a.locid=$locid AND a.kode_spbgk=b.kode_spbgk"));
				
			}
			
			$sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
			$rss = $base->dbquery($sql);
			
			$i=0;				
			$sql_child = "select a.*, b.lpname, b.kode_rujukan from laboratory_order_chem_detail a, laboratory_param b where locid = $locid AND a.lpid=b.lpid";
			$rs_child = $base->dbquery($sql_child);
		
			while(!$rs_child->EOF)
			{	
				$lodid = $rs_child->fields['lodid'];



				$doctor_bprow 		= $base->dbGetOne("select doctor_id from bill_patient_row where regpid='".$regpid."' AND bill_id=".$lodid);

//				echo $this->P['tester_id'].'-===='.$doctor_bprow;
				if($this->P['tester_id'] != '' && ($this->P['tester_id'] != $doctor_bprow)){

					if ($doctor_bprow !=''){

							$bpid 		= $base->dbGetOne("select bpid from bill_patient_row where regpid='".$regpid."' AND bill_id=".$lodid);
							if ($bpid !=''){
								$sql2 = "SELECT bpid,amount,amount_paid FROM ap_medical_service WHERE bpid=".$bpid." AND pid=". intval($doctor_bprow);
								$rs_ap = $base->dbQuery($sql2);
					    		$ap_created = $rs_ap->fields['bpid'];
					    		if ($ap_created !=''){
												$base->db->rollbackTrans();
												die('<script language="javascript">alert("AP DOKTER SUDAH DI AKUI!"); window.history.back(-1);</script>');
					    		}
							}

					}

				}




				$is_header = $base->dbgetone("SELECT is_header FROM laboratory_param WHERE lpid = ".$rs_child->fields['lpid']);
				
				//$record_det['result']       = ($is_header=='t') ? ' ' : $this->P['result'.$lodid];							
				#$record_det['result']       	= $this->P['result'.$lodid];
				$record_det['metode']       	= $is_header == 't' ? ' ' : $this->P['metode'.$lodid];
				$record_det['result']       	= $is_header == 't' ? ' ' : $this->P['result'.$lodid];
				$record_det['result_note']		= $this->P['result_note'.$lodid];
				$record_det['nnormal']      	= $this->P['nnormal'.$lodid];
				$record_det['lab_prov']     	= $this->P['kode_supp'.$lodid];
				$record_det['is_printable'] 	= 't';
				$record_det['is_cito']      	= ($new_cito[$lodid]=='t')?'t':'f';
				$record_det['kode_supp']    	= $this->P['kode_supp'.$lodid];
				$record_det['is_deplo']      	= $this->P['deplo'][$lodid];
				$record_det['use_equip'] 		= $this->P['use_equip'][$lodid];
				$record_det['jenis_parasit']	= $this->P['jenis_parasit'][$lodid];
				$record_det['mapid']			= $this->P['mapid'.$lodid];
				$record_det['ssid']				= $this->P['ssid'.$lodid] ?: null;
				$record_det['scmid']			= $this->P['scmid'.$lodid] ?: null;
				$record_det['flag']				= $this->P['flag'.$lodid];
				
				$sql = "SELECT * FROM laboratory_order_chem_detail WHERE lodid='".$lodid."'";
				$rs_chem_detail = $base->dbQuery($sql);
				$sqli[] = $base->db->getUpdateSql($rs_chem_detail,$record_det,true,true);
				$sqli = array_merge($sqli, $this->_set_specimen_id_for_satusehat($base, $locid));
				
				if(($this->P['is_finished']=='t') && ($this->P['kode_supp'.$lodid]==''))
				{
					$base->dbQuery("DELETE FROM spb_gudang_kecil_d WHERE lodid=".$lodid." AND kode_brg='".$rs_child->fields['kode_rujukan']."'");
				}
		   
				if(($this->P['is_finished']=='t') && ($this->P['kode_supp'.$lodid]!='') && ($rs_child->fields['kode_rujukan']!=''))
				{
					$existing_kode_brg  = $base->dbGetOne("SELECT kode_brg FROM spb_gudang_kecil_d WHERE lodid=".$lodid." AND kode_brg='".$rs_child->fields['kode_rujukan']."'");
					
					$existing_kode_supp = $base->dbGetOne("SELECT kode_supp FROM spb_gudang_kecil_d WHERE lodid=".$lodid." AND kode_brg='".$rs_child->fields['kode_rujukan']."' AND kode_supp='".$this->P['kode_supp'.$lodid]."'");
					
					if(($existing_kode_brg!='') AND ($existing_kode_supp==''))
					{
						$sqli[] = "UPDATE spb_gudang_kecil_d SET kode_supp='".$this->P['kode_supp'.$lodid]."' WHERE lodid=".$lodid;
					}
					if($existing_kode_brg=='')
					{
						//$harga_brg = $base->dbGetOne("SELECT harga_beli FROM mst_barang WHERE kode_brg='".$this->P['kode_brg'.$lodid]."'");
						$harga_brg = $base->dbGetOne("SELECT a.harga_beli, b.harga, 
														 (CASE WHEN b.harga IS NULL THEN a.harga_beli ELSE b.harga END) AS harga_order
													  FROM mst_barang a
													  LEFT JOIN obatsupplier b ON(a.kode_brg=b.kode_brg AND b.kode_supp='".$this->P['kode_supp'.$lodid]."')
													  WHERE a.kode_brg='".$rs_child->fields['kode_rujukan']."'");
													  
						$satuan    = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='".$rs_child->fields['kode_rujukan']."'");
						$det_pr['kode_spbgk_d']    = $this->_get_next_po_ruang_detail($kode_spbgk,++$jum_pr);
						$det_pr['kode_spbgk']      = $kode_spbgk;
						$det_pr['lodid']           = $lodid;
						$det_pr['kode_brg']        = $rs_child->fields['kode_rujukan'];
						$det_pr['kode_satuan']     = $satuan;
						$det_pr['harga_dasar']     = $harga_brg;
						$det_pr['banyak']          = 1;
						$det_pr['sub_total']       = $harga_brg;
						$det_pr['kode_supp']       = $this->P['kode_supp'.$lodid];
						$det_pr['kode_gk_ruangan'] = 19;
						$det_pr['kode_po']         = $kode_po;
						$det_pr['status_item']     = 2;
						$det_pr['is_approve']      = 'f';
						$det_pr['note']            = '['.$norm.'] '.$nama_pasien;
						$sqli[]  = $base->db->getInsertSQL($rss,$det_r);
					}
				}
				
				$rs_child->movenext();
			}
			///*
			$tgl_sampling = $this->get_var('tgl_pengambilan', '', 'txt').' '.$this->get_var('jam_pengambilan', '', 'txt').':00';
			$tgl_diterima = $this->get_var('tgl_diterima', '', 'txt').' '.$this->get_var('jam_diterima', '', 'txt').':00';
			$tgl_issued = $this->get_var('tgl_issued', '', 'txt').' '.$this->get_var('jam_issued', '', 'txt').':00';
			$tgl_efektif = $this->get_var('tgl_efektif', '', 'txt').' '.$this->get_var('jam_efektif', '', 'txt').':00';
		 	$hl7_cate = $this->get_var('hl7_cate', 'LAB', 'txt');	
			//*/
			$finish_datetime = $this->P['finish_date'] . ' ' . $this->P['finish_time'];
			
			$record['tester_id'] = $this->P['tester_id'];
			$record['doctor_id'] = $this->P['doctor_id'];
			$record['perawat_id']  = $this->P['perawat_id'];
			$record['finish_note'] = $this->P['finish_note'][$this->P['type_c']];
			$record['verify_id'] = $_SESSION['userdata']->pid;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record['modify_time'] = date('Y-m-d H:i:s');
			// $record['finish_date'] = ($this->P['is_finished']=='f')?'':time();
			if($this->P['is_finished']=='t')
			{
				$record['finish_date'] = $finish_datetime;
				$record['is_finished'] = $this->P['is_finished'];
			}
			$record['is_finished'] = $this->P['is_finished'];
			$record['sampling_date'] = $tgl_sampling;
			$record['diterima_date'] = $tgl_diterima;
			$record['issued_date'] = $tgl_issued;
			$record['efektif_date'] = $tgl_efektif;
			$record['blood_no']= (isset($this->P['no_specimen'][1]))?$this->P['no_specimen'][1]:'-';
			$record['urine_no']= (isset($this->P['no_specimen'][2]))?$this->P['no_specimen'][2]:'-';
			$record['stool_no']= (isset($this->P['no_specimen'][3]))?$this->P['no_specimen'][3]:'-';
			$record['bodyfluid_no']= (isset($this->P['no_specimen'][4]))?$this->P['no_specimen'][4]:'-';
			$hh=($this->P['hh']=='')?'00':$this->P['hh'];
			$mm=($this->P['mm']=='')?'00':$this->P['mm'];
			// $record['specimen_time']= $hh.':'.$mm;
			$record['no_lab']	= $this->P['no_lab'];
			
			$record['specimen_id'] = $this->get_var('iduser');
			// $record['specimen_date'] = $this->get_var('datespeciment');
			$record['type_conclusion'] = $this->P['type_c'];
			$record['hl7_category'] = $hl7_cate;

			$sql_or = "SELECT * from laboratory_order_chem WHERE locid='$locid'";
			$rs_chem = $base->db->Execute($sql_or);
			$sqli[] = $base->db->GetUpdateSql($rs_chem,$record);
			
			$ref_dr = $this->get_var('ref_dr');


				$update_bill_patient_row = $base->dbQuery("update bill_patient_row set doctor_id=".$this->P['tester_id']." where  regpid='".$regpid."' AND bill_id=".$locid);


			// dilakukan di registrasi pasien saja
			/*
			if($ref_dr!='')
				$sqli[] = "UPDATE regpatient SET referrer_name='".$ref_dr."' WHERE regpid=".@intval($regpid);
			*/
		  
		}

		/* ini untuk logging perubahan tester / dokter baca */
		if ( $locid && $this->P['tester_id'] )
		{
			$e_tester_id = $base->dbGetOne("SELECT tester_id FROM laboratory_order_chem WHERE locid = $locid");

			/* jika dokter yg existing beda dengan dokter yg dikirim, maka insert log */
			if ( $e_tester_id != $this->P['tester_id'] )
			{
				$datalog = array();
				$datalog['tipe'] 						= 'lab';
				$datalog['table_id'] 				= $locid;
				$datalog['field'] 					= 'tester_id';
				$datalog['old_value'] 			= $e_tester_id ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = $e_tester_id") : '';
				$datalog['old_value_id'] 		= $e_tester_id;
				$datalog['new_value'] 			= $this->P['tester_id'] ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . $this->P['tester_id']) : '';
				$datalog['new_value_id'] 		= $this->P['tester_id'];
				$datalog['create_time'] 		= 'NOW()';
				$datalog['create_id'] 			= $this->S['userdata']->pid;

				$s_log = "SELECT * FROM changelog_lab_rad WHERE 1 = 2";
				$r_log = $base->dbQuery($s_log);
				$e_log = $base->db->GetInsertSQL($r_log, $datalog);
				$ok = $base->dbQuery($e_log);

				if( !$ok )
				{
					$base->db->RollbackTrans();
					die('ERROR WHILE LOGGING');
				}
			}
		}
		
		// $base->db->debug = true;
		//MULAI TRANSAKSI DISINI AJA
		$base->kcfg['soft_error'] = true;
		  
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

			if($this->P['is_finished']=='t') 
			{
				if ( $pid_pas )
				{
					// SEND NOTIF WA
					$rs = $base->dbQuery("SELECT mobile_nr1 FROM person a WHERE a.pid = ".$pid_pas);
					$hp = $rs->fields['mobile_nr1'];
					if ($hp) {
						$msg = 'Hasil Laboratorium untuk order *'.$locid.'* sudah ada. Anda dapat melihatnya langsung dari mobile apps.';
						$token = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
				    		$url_master = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
				    		$curl = curl_init();
				    		$data = array(
						        'phone'   => $hp,
						        'message' => $msg,
						    );
					    $api_method = 'send-message';
					    $arrheader =  array(
					      "Authorization: ".$token,
					    );

					    curl_setopt($curl, CURLOPT_HTTPHEADER, $arrheader);
					    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
					    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
					    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
					    curl_setopt($curl, CURLOPT_URL, $url_master."api/".$api_method);
					    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
					    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

					    $result = curl_exec($curl);
					    curl_close($curl);
					    // $data_return = json_decode($result, true);
					    // if ($data_return['message'] == 'successfully sent text' || $data_return['message'] == 'successfully sent image message from local' || $data_return['status'] == 1)
					    //   echo "Pesan terkirim";
					    // else
					    //   echo "Pesan gagal terkirim";
					}
					// die();
					// SEND NOTIF WA
					
					/* S : INSERT API LOG UNTUK KEBUTUHAN KIRIM KE ENDPOINT MOBILE */
					$cekLog = $base->dbGetOne("SELECT data FROM api_log WHERE tipe = 'lab' AND id_order = $locid");
					$configMobile = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'mobileapps_v2'");

					if ( !$cekLog && $configMobile == 't' )
					{
						$judul = 'Notifikasi Hasil Pemeriksaan';
						$pesan = 'Hasil Laboratorium untuk order #'.$locid.' sudah ada Anda dapat melihat hasilnya langsung dari mobile apps. Untuk melihat detail hasil pemeriksaan, silahkan akses menu Hasil Pemeriksaan';

						$json_data = array(
							'pid' => $pid_pas,
							'judul' => $judul,
							'pesan' => $pesan,
							'tipe' => 'lab',
						);
						$modRequest	= $this->mobileRequest('/push/notification/pid', $json_data, false);
					}
					/* E : INSERT API LOG UNTUK KEBUTUHAN KIRIM KE ENDPOINT MOBILE */

				}

				// send mobile app			
				//$ret = $this->_sendMobileOrderLab($base, $locid);
				if($ret['result'] === FALSE) {        
			     	die($ret['ch']);
			     }
			     // send mobile app
			}			
		}
		$base->kcfg['soft_error'] = false;

		if($is_pa == 't'){
			$jpid = 1; 	
		}else{
			$jpid = 2;
		}

		if($this->P['is_finished']=='t')
		{
			#die("<script language>window.location.replace('?mod=laboratory_list_order_search_result&Submit=Cari&".MYSID."');</script>");
			die("<script language='javascript'>
                    if (window.confirm('Print Hasil ?'))
                        window.open('print.php?mod=laboratory_list_order_search_detail&locid=".$locid."&".MYSID."', 'Window1', 'menubar=no,,,toolbar=no, scrollbars=yes'); 

                    	window.location.replace('?mod=laboratory_list_order_search_result&jpid=".$jpid."&Submit=Cari&".MYSID."'); 
                </script>");
		}
		else
		{
			die("<script language>
				if (window.confirm('Print Hasil ?'))
		                        window.open('print.php?mod=laboratory_list_order_search_detail&locid=".$locid."&".MYSID."', 'Window1', 'menubar=no,,,toolbar=no, scrollbars=yes');

				window.location.replace('?mod=laboratory_list_order_edit_1&locid={$locid}&action=edit&".MYSID."');
			</script>");
		}
		$locid2 = ($this->P['is_finished']=='t')?$locid:"";		
			
	}/*}}}*/

	function _set_specimen_id_for_satusehat($base, $locid)
	{
		$sqli = [];	
		$rs = $base->dbQuery("SELECT a.lodid, a.lpid, b.is_header
								FROM laboratory_order_chem_detail a
								JOIN laboratory_param b USING (lpid)
								WHERE a.locid = {$locid} AND a.lpid_parent IS NULL");

		while(!$rs->EOF)
		{
			$lodid = $rs->fields['lodid'];
			$lpid = $rs->fields['lpid'];
			$data = ['specimen_ss_id' => "$lodid-S"];

			if ($rs->fields['is_header'] == 't') 
				$temp = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = {$locid} AND (lpid = {$lpid} OR lpid_parent = {$lpid})");
			else 
				$temp = $base->dbQuery("SELECT * FROM laboratory_order_chem_detail WHERE locid = {$locid} AND lpid = {$lpid}");

			$sqli[] = $base->db->GetUpdateSql($temp, $data);
			$rs->moveNext();  
		}

		return $sqli;
	}
	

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
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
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
		
		
		function sub_act_edit_parameter($base)/*{{{*/
		{
		//:w	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		
			$act	=$this->get_var('act');
			$locid=$this->get_var('locid');
			$no_urut = $this->get_var('no_urut');
			$deldesc = $this->get_var('deldesc');
			$rs_reg = $base->dbQuery("SELECT b.regpid, b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid  AND a.locid='".$locid."'");
      $regpid = $rs_reg->fields['regpid'];
      $no_reg = $rs_reg->fields['no_reg'];
			$random=rand(0,10000);
			
			#var_dump($locid);
			#var_dump($no_urut);
//			$base->db->debug = true;
			
			
			// cek pasien masih bisa di tambahin bill atau tidak
			if($act=='add' || $act=='del'){
			// $cek_orderable = $this->is_orderable($base,$regpid);			
			
			// if($cek_orderable== false)
			// {
				$sqlc = "SELECT a.bpid FROM bill_patient_row a WHERE a.bill_id=".$this->get_var('lodid')." AND a.bphid=4 AND a.regpid=$regpid";
				$bpid = $base->dbGetOne($sqlc);
				if ($bpid != '')
				{
					die("<script>alert('".$base->getLang("Tidah dapat di ubah karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan/kasir.")."');window.location.replace('?mod=?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");
				}
			}

			//die($this->get_var('ltpid'));
			if($act=='del')//hapus
			  {
				
				// by kel
				$check_sql = "select count(locid) as locid from laboratory_order_chem_detail where locid=".$locid." AND lpid_parent is null";
				$cs = $base->dbQuery($check_sql);
				
				if(($cs->EOF) || ($cs->fields['locid']<2)) {
					die('<script language="javascript">
							window.alert(\''.$base->getLang('Treatment ini tidak bisa di hapus ! Hapus Order ini!! ').'\');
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
				$pid=$_SESSION['userdata']->pid;
                // echo $locid;

        // di backup dulu 
        $cek_kepala  = $base->dbgetone("SELECT locid FROM laboratory_order_chem_for_backup WHERE locid = ".$locid);

        // ngga usah backup kalau sudah ada kepalanya
        if ($cek_kepala == '')
          $sqli[] = "INSERT INTO laboratory_order_chem_for_backup SELECT *, $pid, NOW(), '$deldesc' FROM laboratory_order_chem WHERE locid = ".$locid;

				//add icep untuk membackup datanya sebelum di delet
                      $sqli[]="INSERT INTO laboratory_order_chem_detail_for_backup SELECT *,{$pid},'now()', '$deldesc' FROM laboratory_order_chem_detail where locid='".$this->get_var('locid')."' AND no_urut=".$no_urut;
					  //$sqli[]="INSERT INTO laboratory_order_chem_detail_for_backup SELECT *,{$pid},'now()' FROM laboratory_order_chem_detail where lpid_parent='".$this->get_var('lpid')."' AND locid='".$this->get_var('locid')."' AND no_urut=".$no_urut;
                      //end add icep
                      $sqli[]="delete from laboratory_order_chem_detail where locid='".$locid."' AND no_urut={$no_urut}";
					  //$sqli[]="delete from laboratory_order_chem_detail where lpid_parent='".$this->get_var('lpid')."' AND locid='".$this->get_var('locid')."' AND no_urut={$no_urut}";

                      $sqli[]="INSERT INTO bridging_lis (no_order,no_reg,waktu_insert) VALUES ({$locid},'{$no_reg}',now())";
			
            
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

        $sqli[$no_sqli]="INSERT INTO bridging_lis (no_order,no_reg,waktu_insert) VALUES ({$locid},'{$no_reg}',now())";
        $no_sqli++;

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

        $sqli[]="INSERT INTO bridging_lis (no_order,no_reg,waktu_insert) VALUES ({$locid},'{$no_reg}',now())";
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
					$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
					// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] START
					$is_pa = $base->dbGetOne("SELECT is_pa FROM laboratory_order_chem WHERE locid = $locid");
					if($sysmex_mode == 't' && $is_pa != 't')
					// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] END
					{
						$wsf = $this->_write_sysmax_file($base, $locid, 'RP');
					}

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
  
  function sub_get_update_list_order($base)/*{{{*/
  {
		// $base->db->debug = true;
	  ob_clean();
    $sql = "SELECT 	a.locid 
            FROM 	laboratory_order_chem a LEFT JOIN person d ON a.create_id = d.pid,person b,regpatient c -- , bill_patient x
            WHERE 	a.regpid=c.regpid 
            AND 	b.pid=c.pid 
            AND (
            (c.current_dept_nr=(SELECT d.did FROM department d WHERE d.dept_code='lab') 
            	AND a.is_finished = 'f') 
            OR (c.is_inpatient='t' AND c.is_discharged='f' AND a.is_finished='f') 
            OR (c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code='lab') 
            	AND c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code= 'RI') 
            	AND a.is_finished = 'f')
            ) AND c.is_perjanjian='f' AND a.modify_time > now() - interval '15 second'
             -- AND x.is_closed='t'
            ORDER BY a.order_date desc";
    $rs = $base->dbQuery($sql);
    
    if(!$rs->EOF)
    {
      echo "-= Ada Order Lab Baru =-";
    }
    
/*		if ($this->S['userdata']->pid == 1) 
      echo "-= Ada Order Lab Baru =-";
		else 
			echo "-= Ada Order Lab Baru =-";*/
    exit();
  }/*}}}*/

  function sub_popup_select_supplier_lab($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('select_supplier_lab.html');
    $tpl->defineDynamicBlock('row');
    
    $nama_supp = $this->get_var('nama_supp'); 
    $id_supp   = $this->get_var('id_supp');
    
    $base->db->debug=0;
    $tpl->assign(array(
          'Cari Data Supplier' => $base->getLang('Caris Data Supplier'),
          'Nama Supplier'      => $base->getLang('Nama Supplier'),
          'Cari'               => $base->getLang('Cari'),
          'Supplier'           => $base->getLang('Supplier'),
          'Alamat'             => $base->getLang('Alamat'),
          'Kota'               => $base->getLang('Kota'),
          'Kode Pos'           => $base->getLang('Kode POS'),
          'Kontak Person'      => $base->getLang('Kontak Person'),
          'Telepon'            => $base->getLang('Telepon'),
          'Hp'                 => $base->getLang('Hp'),
          'Keterangan'         => $base->getLang('Keterangan'),
          'VNAMA_SUPPLIER'     => $nama_supp,
          'VID_SUPP'           => $id_supp
    ));
    
    $sql = "SELECT * FROM mst_supplier WHERE LOWER(nama_supp) LIKE LOWER('%".trim($nama_supp)."%') ORDER BY nama_supp";
    
    if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
					if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
		}
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
	
	$p = new TeraNavbar($base,'row');
	$p->show_page_num=false;
  	$maxnum = 30;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
	}
	$no=1*$arr['row']*$maxnum;

    while(!$rs->EOF)
    {
        $pilih='<input type="button" id="pilih" value="Pilih">';
    	$tpl->assignDynamic('row',array(
            'VNO'            => ++$no,
    		'VCOID'          => $rs->fields['coid'],
            'VKODE_SUPP'     => $rs->fields['kode_supp'],   
    		'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
    		'VALAMAT'		 => $rs->fields['alamat_supp'],
    		'VKOTA'			 => $rs->fields['kota_supp'],
    		'VKODE_POS'		 => $rs->fields['kode_pos'],
    		'VKONTAK_PERSON' => $rs->fields['kontak_person'],
    		'VTELEPON'		 => $rs->fields['tlp'],
    		'VHP'			 => $rs->fields['hp'],
    		'VKETERANGAN'	 => $rs->fields['ket'],
    		'PILIH'			 => $pilih,
    	));
    	$tpl->parseConcatDynamic('row');
    	$rs->movenext();
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  //add by zuly
	//function for add parameter from lab isi hasil
	function sub_add_lab_par($base)
	{
		#$base->db->debug=true;
		
		$from = $this->get_var('from');
		$regpid = $this->get_var('regpid');
		$locid = $this->get_var('locid');
		
		$tgl_order = $base->dbgetone("SELECT order_date FROM laboratory_order_chem WHERE locid = ".$locid);
		$myhcid     = $this->get_patient_hcid($base, $regpid);
	  $myfgid     = $this->get_patient_fgid($base, $regpid);
	  $myperiode  = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_order);
		//$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_order);
		
		if($from == 'lab')
		{

			$tpl       = $base->_get_tpl('laboratory_form_add_simple.html');
			$cek_dis = $base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid = ".$regpid);
			if ($cek_dis == 't') {
				die("<script language='javascript'>alert('Proses tidak dapat dilakukan , karena pasien sudah tutup kunjuangan , Silahkan selesaikan orderan ini !'); window.close();</script>");
			}
					//$maxrow = 51;
			  #$base->db->debug = true;
				//print_r($_SESSION['admit_lab']);
				
			$regpid=$this->get_var('regpid');
			$sql = "SELECT COUNT(lpid)
					FROM laboratory_param
					WHERE is_test='t'";
			$count_data = intval($base->dbGetOne($sql));
			$maxrow     = round(@intval($count_data)/3);
			$ifirm_id   = $this->get_var('ifirm_id');
			$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
			$vno = 1;
			$vrow_no = 0;
			$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
			
			$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
					from lab_group_deases a, department b  
					where a.did is  not null and a.is_display='t' and a.is_delete = 'f' and a.did = b.did order by a.urutan";
			$rs  = $base->db->Execute($sql);
			
			//echo "$sql";
			$count_data = $rs->RecordCount();
			$max_row    = ceil((@intval($count_data)) / 5 );
				
			if($rs->EOF)
			{
				$tpl->assign(array(
				'row_1g' => '',
				'row_2g' => '',
				'row_3g' => '',
				'row_4g' => '',
				'row_5g' => ''
				));
			}
			else
			{
				while(!$rs->EOF)
				{     
					if($max_row < $vno)
					{
						$vno = 1;
						$vrow_no++;
					}
					if($deptid != $rs->fields['did'] )
					{
						$deptid = $rs->fields['did'];
						$dept   = '<tr class="grp"><td colspan="3">'.$rs->fields['name_formal'].'ff</td></tr>';
					}
					else
					{
						if( $vno == 1    && $vrow_no > -1 )
						{
							$dept = '<tr class="grp"><td colspan="3">'.$rs->fields['name_formal'] .'</td></tr>';
						}
						else
						{
							$dept = '';
						}
					}
					$v_lpid = explode(';',$rs->fields['ltpid']);
					$val_lp=COUNT(explode(';',$rs->fields['ltpid']));
					$par="";
					$i=1;
					$par_v = "";
					while($i<=$val_lp)
					{
						if($v_lpid[$i] !='')
						{
							$nil=$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$v_lpid[$i]}");
							$par[$i]=$nil;
							$par_v .=";".$par[$i];
						}
						$i++;
					}
		
					//$tpl->assign('LP_PARAM',$par_v);
					$val_vrow[$vrow_no] = 1;
					$tpl->assignDynamic($vrow[$vrow_no], array(
						'DEPT'			=> $dept,
						'EXCEPT'  		=> "",
						'PARAM'   		=> $rs->fields['name'],
						'LP_PARAM'		=> $par_v,
						'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
						'text'			=> $rs->fields['description'],
						'valuegroup'   	=> $rs->fields['ltpid'],
						'lgdid'			=> $rs->fields['lgdid'],
					
					));
					$tpl->parseConcatDynamic($vrow[$vrow_no]);
					$vno++;
					$rs->moveNext();
				}
				//yg rownya ga ada kosongkan aja
				for($i=0;$i<5;$i++){
					if(empty($val_vrow[$i])){
						//print_r($val_vrow[$i]."<br>".$i);
						$rownya = $i+1;
						$tpl->assign(array(
						"row_".$rownya."g" => '',
						));
					}
				}
			}

			$tplx =& $tpl->defineDynamicBlock('row');
			$tply =& $tplx->defineDynamicBlock('rew');
			$tplz =& $tply->defineDynamicBlock('riw');
					
			//Message untuk membantu user mencari pemeriksaan
			//$tpl->assign('VMSG','<strong>Tekan tombol <b>CTRL+F</b> agar mencul pencarian text untuk membatu mencari nama pemeriksaan lab</strong>');

			$sql = "SELECT lpgid,lpgrname 
					FROM lab_paramgroup 
					WHERE lpgid IN (SELECT DISTINCT lpgid 
									FROM laboratory_param
									WHERE is_test='t')
					ORDER BY no_urut";
			$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			  $this->tpl = $tpl;
			  return;
			}

			  $cek_riw2 = true;

			$i = 1;$curline=0;
			$maxelement = 0;
				//echo $maxrow."yahya";
			$hcid = $base->dbGetOne("SELECT C.hcid FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid,regpatient D
							WHERE A.hbid=D.current_bed_nr AND D.regpid={$regpid}");
			if($hcid == '')
			{
				$hcid=0;
			}
			$pid= $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid={$regpid}");
			$tpl->assign(array(
				'Nama Pasien'		=> $base->getLang('Nama Pasien'),
				'VNORM'				=> ($pid != '0')?$this->get_medical_record_id($pid):$this->get_medical_record_id($pid),
				'VNPASIEN'			=> ($pid != '0')?$base->dbGetOne("SELECT name_real FROM person WHERE pid={$pid}"):$base->dbGetOne("SELECT nama_bebas FROM regpatient WHERE regpid={$regpid}"),
				'locid'				=>	$locid,
				'regpid'			=>  $regpid,
				'hcid'				=>  $hcid,
				'SID'				=>  MYSID,
			));
			
			while (!$rs->EOF)
			{
			  //reset smallest block
			  $tplz->emptyParsedPage();
			  
			  $tply->assign('GROUP',$rs->fields['lpgrname']);
				
				$fgid=1;//harga standard
				if($ifirm_id!="")
				{
					$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$ifirm_id");
					$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
				}

				/*
				// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
				if ($fgid == 3) $addsql = " AND LOWER(b.lpname) LIKE '%inhealth%'";
				else $addsql = " AND LOWER(b.lpname) NOT LIKE '%inhealth%'";
				*/

				$sql = "SELECT $sql_except
								b.*
						FROM laboratory_param b  
						WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test='t'
						ORDER BY b.urutan";
				$q = "SELECT b.lpid, a.lpgid, a.lpgrname, b.lpname, b.is_rujukan
                  ,(SELECT d.tarif 
                    FROM laboratory_tarif d 
                    WHERE d.lpid = b.lpid AND d.periode_start <= '$myperiode' AND d.is_active IS TRUE AND d.hcid = $myhcid AND d.fgid = $myfgid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND b.is_test = true {$addsql}
            ORDER BY a.lpgrname, b.lpname";
    		$sql = "SELECT x.lpid, x.lpgrname, x.lpname, x.is_rujukan, x.tarif FROM ($q) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.lpgrname, x.lpname";

			  $rs2 = $base->dbquery($sql);
			  if ($rs2->EOF)
			  {
				//echo "$sql <br>";
				$cek_riw2 = false;
				$tply->assignDynamic('riw',array(
					   'VNONE'	  => 'none',
					   'EXCEPT'	  => '',
					   'PARAM'    => '',
					   'LPID'     => '',
					   'OPPONENT' => '',
					   'VHRG'	  => ''
				));
				//$tply->assign('riw',"");
			  }
					
			  while (!$rs2->EOF)
			  {
						//echo $col."yahoo";	
				if ($curline > $maxrow)
				{
					$curline = 0;
				   
					$tplx->parseConcatDynamic('rew');
					$tpl->parseConcatDynamic('row');
					$tply->emptyParsedPage();
					$tplz->emptyParsedPage();
					//---resetting ...
					$tply->assign('GROUP',$rs->fields['lpgrname']);
					$i++;
							
				}
				
				//LEFT JOIN laboratory_tarif c ON (b.lpid=c.lpid AND c.hcid=$hcid and c.fgid={$fgid})
				
				$test_price = $base->dbgetone("SELECT tarif
												 FROM laboratory_tarif 
												 WHERE hcid=".$myhcid." AND 
														fgid=".$myfgid." AND 
														lpid=".$rs2->fields['lpid']." AND
														periode_start <= '".$myperiode."' AND 
														is_active ='t' AND 
														tarif > 0
												ORDER BY  periode_start DESC
												LIMIT 1");
				if($test_price=='' || $test_price ==0)
				{
					$test_price = $base->dbgetone("SELECT tarif
												 FROM laboratory_tarif 
												 WHERE hcid=".$myhcid." AND 
														fgid=1 AND 
														lpid=".$rs2->fields['lpid']." AND
														periode_start <= '".$myperiode."' AND 
														is_active ='t' AND 
														tarif > 0
												ORDER BY  periode_start DESC
												LIMIT 1");
				} 
						//echo $rs2->fields['lpname']. $curline ."<br>";
				$tply->assignDynamic('riw',array(
					   'VNONE'	  => '',
					   'EXCEPT'	  => $rs2->fields['except']!=""?"'".$rs2->fields['lpname']."'":"''",
					   'PARAM'    => $rs2->fields['lpname'],
					   'LPID'     => $rs2->fields['lpid'],
					   'OPPONENT' => ($rs2->fields['is_rujukan']=='f') ? "p[".$rs2->fields['lpid']."]" : "",
					   'VHRG'	  => $rs2->fields['tarif'],
				));
				
				$tply->parseConcatDynamic('riw');
				$cek_riw2 = true;
				$curline++;
				$rs2->moveNext();
				
				$maxelement++;
				
				}
					
			  $tplx->parseConcatDynamic('rew');
			  
			  $rs->moveNext();
			  if($rs->EOF)
				$tpl->parseConcatDynamic('row');
			  //$curline++;
			}

			$tpl->Assign('NUMTD',$i);
			$tpl->assign('MAXELEMENT',$maxelement);

			$this->tpl = $tpl;
		}
		else
			die('<script>history.back();</script>');
		
	}
	
	function sub_act_add_new_par($base)
	{
	//	 $base->db->debug=true;
		$locid = $this->get_var('locid');
		$regpid = $this->get_var('regpid');
		$create_id  = $_SESSION['userdata']->pid;
		$is_cito = $this->get_var('is_cito','f');

		$is_valid = $base->dbGetone("select a.is_valid from laboratory_order_chem a where a.locid = $locid");		
		$is_rawin = $base->dbGetone("select a.is_inpatient from regpatient a where a.regpid = $regpid");
        $req_hcid = $base->dbGetone("select a.req_hcid from regpatient a where a.regpid = $regpid");
		$mydid = $base->dbGetone("select a.current_dept_nr from regpatient a where a.regpid = $regpid");
    $no_reg = $base->dbGetone("select a.no_reg from regpatient a where a.regpid = $regpid");
		
		/*if($this->get_var('p')=="")
		{
			die( 
			"<script language=javascript>
			alert(\"".$base->getLang('PERHATIAN')." ! \\n \\n ".$base->getLang('ANDA BELUM MEMILIH JENIS TEST LAB UNTUK PEMESANAN')." \\n \\n ".$base->getLang('Pilih terlebih dahulu jenis test lab yang akan dipesan, kemudian tekan tombol PESAN')." \");
			window.location.replace('?mod=laboratory_detail_inap_soap&c_vr=$c_vr&pid=$pid&regpid=$regpid&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');
			</script>");
		}*/
		if ($is_rawin == "t"){
            if(($req_hcid==null)||($req_hcid=="")){
                $hcid = $base->dbGetone("
                SELECT D.hcid
                FROM regpatient A LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id, 
                     hotel_bed B, hotel_room C, hotel_class D
                WHERE A.regpid='$regpid' AND
    					A.current_bed_nr = B.hbid AND
    					B.hrid = C.hrid AND
    					C.hcid = D.hcid");
            }else{
                //cek urutan req_hcid dgn hcidnya, req_hcid harus lebih besar dari hcidnya
                $ur_hcid = $base->dbGetOne("SELECT D.urutan FROM regpatient A LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id, 
                     hotel_bed B, hotel_room C, hotel_class D
                WHERE A.regpid='$regpid' AND
    					A.current_bed_nr = B.hbid AND
    					B.hrid = C.hrid AND
    					C.hcid = D.hcid");
                $ur_req_hcid = $base->dbGetOne("SELECT a.urutan FROM hotel_class a WHERE a.hcid = $req_hcid");
                if($ur_req_hcid >= $ur_hcid){
                    $hcid = $base->dbGetone("SELECT a.hcid FROM hotel_class a WHERE a.hcid = $req_hcid");
                }else{
		    $hcid = $req_hcid;
                    //die("error.Req_hcid nya ga bisa lebih kecil dari hcid nya");
                }
            }
        }else{
            $hcid = "0";
						# jika odc, hcid ngikutin kelas odc bukan outpatient
						// if($mydid==26) $hcid = "13"; 
						if($mydid==26) $hcid = $base->dbGetone("SELECT data FROM config_rs WHERE confname = 'odc_class'"); 
        }
		if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
		
		//cari fgid
        $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
        if(!$ifirm_id){
            $fgid = "1";
        }else{
            $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
            WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
		
		$lpid_arr = $this->get_var('p');
		$qty_arr = $this->get_var('qty');
		$lgdid_arr = $this->get_var('lgdid');
		$lastno_urut=$base->dbGetOne("SELECT MAX(no_urut) FROM laboratory_order_chem_detail WHERE locid={$locid}");
		$no_urut = $lastno_urut+1;
		
		if($lpid_arr=='')
		{
			die("<script language='javascript'>alert(\"Belum memilih pemeriksaan!!\");window.location.replace(\"?mod=add_par_from_lab&from=lab&locid=".$locid."&regpid=".$regpid."&".MYSID."\");</script>");
		}
		
		foreach($lpid_arr as $lpid)
		{
			if($qty_arr[$lpid] > 0)
            {
            for($qty=0; $qty < $qty_arr[$lpid]; $qty++) 
			{
				if($lgdid_arr[$lpid] != '')
				{
					$val_lgdid=$lgdid_arr[$lpid];
				}
				else
				{
					$val_lgdid = 'null';
				}
				
				//cek tarif lpid jika nol maka standarkan dan jika standar nol gagalkan
				$tdkname = $base->dbgetone('SELECT lpname FROM laboratory_param WHERE lpid = '.$lpid);
				$check_tarif = "select d.tarif from laboratory_tarif d where d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid";
				$harga = $base->dbGetone($check_tarif);
				if(($harga==null)||($harga<1)){
					if($fgid=="1"){
						die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
						window.location.replace(\'?mod=laboratory_detail_inap_soap&c_vr='.$c_vr.'&pid='.$pid.'&regpid='.$regpid.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$height_2.'&weight='.$weight.'&bmi='.$bmi.'&bp='.$bp.'&pr='.$pr.'&textarea_2='.$textarea_2.'&'.MYSID.'\');
						</script>');
					}else{
						$check_tarif = "select d.tarif from laboratory_tarif d 
						where d.hcid = $hcid and d.lpid = $lpid and d.fgid = 1";
						$harga = $base->dbGetone($check_tarif);
						if(($harga==null)||($harga<1)){
							die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
							window.location.replace(\'?mod=laboratory_detail_inap_soap&c_vr='.$c_vr.'&pid='.$pid.'&regpid='.$regpid.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$height_2.'&weight='.$weight.'&bmi='.$bmi.'&bp='.$bp.'&pr='.$pr.'&textarea_2='.$textarea_2.'&'.MYSID.'\');
							</script>');
						}
					}
				}
				
				//Cek Nilai Normal 
				$tipe_hasil = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid={$lpid}");
				$nreff_1 = explode('::',$this->_get_nilai_normal2($base,$regpid,$lpid,$tipe_hasil,''));
				// var_dump($nreff_1);
				$data['locid'] = $locid;
				$data['lpid'] = $lpid;
				$data['modify_id'] = $create_id;
				$data['create_id'] = $create_id;
				$data['harga_rujukan'] = $harga;
				$data['group_deases'] = $this->get_var('gr'.$lpid.'');
				$data['is_cito'] = $is_cito;
				$data['is_bill'] = true;

				// $data['is_billed'] = true;
				//BG :: tid=73724
				if ($is_valid == 't'){
					$data['is_billed'] = true;
				}else{
					$data['is_billed'] = 'f';
				}
				//BG :: tid=73724

				$data['nnormal'] = $nreff_1[2];
				$data['note_nnormal'] = $nreff_1[4];
				$data['no_urut'] = $no_urut;
				$data['lgdid'] =$val_lgdid;
				$data['id_parent'] =1;
				$sql = "select * from laboratory_order_chem_detail where 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSql($rs,$data);      
			
			$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = {$lpid} ORDER BY a.lpid_urut";
			$rs_child = $base->dbquery($sql_child);
			while(!$rs_child->EOF)
			{
				//BEGIN Add by cx 03 Jan 2011
               
                 $nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_child->fields['lpid'],$rs_child->fields['tipe_hasil'],''));
			     $nilai_normal = $nreff[2];
			     $note_nnormal = $nreff[4];
                    
    			 $sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_child->fields['lpid']." ORDER BY a.lpid_urut";
    		     $rs_sub = $base->dbquery($sql_sub);  
				 
				 $sqli[] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,nnormal,no_urut,lgdid,id_parent,note_nnormal) 
							VALUES($locid,$lpid,".$rs_child->fields['lpid'].",$create_id,$create_id,0,'$is_cito',false,'$nilai_normal',".$no_urut.",{$val_lgdid},2,'$note_nnormal')";
				
				 
                 while(!$rs_sub->EOF)
                 {
                     $sub_nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
			         $sub_nilai_normal = $sub_nreff[2];
			         $sub_note_nnormal = $sub_nreff[4];
                     
                     $sql_sub_sub = "select b.lpid, '' AS hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_sub->fields['lpid']." ORDER BY a.lpid_urut";
	                 $rs_sub_sub = $base->dbquery($sql_sub_sub);
					 
					 $sqli[] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,nnormal,no_urut,lgdid,id_parent,note_nnormal) 
								VALUES($locid,".$rs_child->fields['lpid'].",".$rs_sub->fields['lpid'].",$create_id,$create_id,0,'$is_cito',false,'".$sub_nilai_normal."',".$no_urut.",{$val_lgdid},3,'$sub_note_nnormal')";
				
                     while(!$rs_sub_sub->EOF) {
                        
                        $sub2_nreff        = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
   					    $sub2_nilai_normal = $sub2_nreff[2];
						$sub2_note_nnormal = $sub2_nreff[4];
                   
						$sqli[] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,nnormal,no_urut,lgdid,id_parent,note_nnormal) 
									VALUES($locid,".$rs_sub->fields['lpid'].",".$rs_sub_sub->fields['lpid'].",$create_id,$create_id,0,'$is_cito',false,'".$sub2_nilai_normal."',".$no_urut.",{$val_lgdid},4,'$sub2_note_nnormal')";
				
                        $rs_sub_sub->movenext();
                     }
                     
                     $rs_sub->movenext(); 
                 }
    			
                //END
				$rs_child->moveNext();
			}
			$no_urut++;
		}} else { # alert jumlah parameter tindakan harus lebih besar dari nol
						$tdkname = $base->dbgetone('SELECT lpname FROM laboratory_param WHERE lpid = '.$lpid);
						
						die('<script language="javascript">
										alert(\'Jumlah harus lebih besar dari nol atau harus bilangan integer.\');
										window.location.replace(\'?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
								</script>');
				}
		}

    $sqli[]="INSERT INTO bridging_lis (no_order,no_reg,waktu_insert) VALUES ({$locid},'{$no_reg}',now())";
		
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			//echo $v."<br\>";
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				break;
			}
		}
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
//			die('D.E.B.U.G.');

		}
		
		if(!$ok)
		{
			$base->db->rollBackTrans();
			die("error : ".$v);
		}
		else
		{
			$base->db->commitTrans();
		}
					
		$base->kcfg['soft_error'] = false;
		
		/*$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
		if($sysmex_mode == 't')
		{
			$this->_write_sysmax_file($base, $locid, 'RP');
		}*/
		
		//write sysmax_file when config_rs sysmex_mode='t'
	//	$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm_ranap'");
//		if($cek_ada_konfirmasi == 'f')
//		{
			$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
			// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] START
			$is_pa = $base->dbGetOne("SELECT is_pa FROM laboratory_order_chem WHERE locid = $locid");
			if($sysmex_mode == 't' && $is_pa != 't')
			// BG-233157-TC96654-lab_pa_masuk_ke_cari_hasil[AI] END
			{
				if ($is_valid == 't')
					$this->_write_sysmax_file($base, $locid, 'RP');
				else
					$this->_write_sysmax_file($base, $locid, 'NW');
			}
	//	}
//die('debug');
		die("<script language='javascript'>window.opener.location.replace('?mod=laboratory_list_order_edit_1&locid=".$locid."&action=edit&".MYSID."');window.close();</script>");

	}
	
	  function sub_print_lab_order($base) /*{{{*/
	  {
		$tpl = $base->_get_tpl('print_lab_order.html');
		
		$tpl->defineDynamicBlock('row');
		#$base->db->debug =true;
		$locid = $this->get_var('locid');
		
		$sql_param = "SELECT * 
					  FROM
						(SELECT a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,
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
							c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable,a.nnormal_sub, prdok.name_real AS nama_dok,
							a.nnormal, c.urutan,e.lpgid, c.tipe_hasil, pr.sex, rg.pid, rg.regpid, rg.no_reg, dep.name_short AS Poly, b.order_date,
							(CASE WHEN rg.pid=0 THEN rg.nama_bebas ELSE pr.name_real END) AS nama_pasien, 
							(CASE WHEN rg.pid=0 THEN AGE(cast(cast(rg.lahir_bebas as text) as timestamp)) 
								  ELSE AGE(cast(cast(pr.date_birth as text) as timestamp)) END) AS umur,
							(CASE WHEN rg.pid=0 THEN rg.alamat_bebas ELSE pr.addr_str1 END) AS alamat,a.id_parent,a.no_urut
						FROM laboratory_order_chem_detail a
						INNER JOIN laboratory_order_chem b ON(a.locid=b.locid)
						INNER JOIN laboratory_param c ON(a.lpid=c.lpid)
						LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
						INNER JOIN regpatient rg ON(rg.regpid=b.regpid)
						INNER JOIN person pr ON(pr.pid=rg.pid)
						LEFT JOIN person prdok ON(prdok.pid=rg.doctor_id)
						INNER JOIN department dep ON(dep.did=rg.current_dept_nr)
						WHERE a.locid=".$locid." AND a.id_parent IN (1,2)) as aa
					  ORDER BY aa.lodid, aa.lpid_header,aa.lpid_parent,aa.no_urut,aa.id_parent DESC,aa.urutan,LOWER(aa.lpname)";
					  
				$rs = $base->dbquery($sql_param);
				
				$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umur']))));
				$umur = str_replace('mon','bln.',$umur);
				
				$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
				
				$tpl->assign(array(
						'Nama'           => $base->getLang('Nama'),
						'Jenis Kelamin'  => $base->getLang('Jenis Kelamin'),
						'Usia'           => $base->getLang('Usia'),
						'Alamat'         => $base->getLang('Alamat'),
						'Dokter Perujuk' => $base->getLang('Dokter Perujuk'),
						'Tanggal Order'  => $base->getLang('Tanggal Order'),
						'PARAMETER PEMERIKSAAN'    => $base->getLang('PARAMETER PEMERIKSAAN'),
						'KATEGORI'       => $base->getLang('KATEGORI'),
						'VNAMA'          => $rs->fields['nama_pasien'],
						'VSEX'           => ($rs->fields['sex']=='f')?$base->getLang('Perempuan'):$base->getLang('Laki-laki'),
						'PEMERIKSAAN'    => $base->getLang('PEMERIKSAAN'),
						'VUSIA'          => $umur,
						'VALAMAT'        => $rs->fields['alamat'],
						'VNO_PID'        => $vno_pid,
						'VNO_REG'        => $rs->fields['no_reg'],
						'VDOKTER'        => $rs->fields['nama_dok'],
						'VPOLY'          => $rs->fields['poly'],
						'VTGL_ORDER'     => date('d M Y',strtotime($rs->fields['order_date'])) 
						 
					));
				
				$last_lpgrname = '';
				$no =1;
				$num=1;
				$id_tr=1;
				while(!$rs->EOF)
				{
				  
					if($last_lpgrname != $rs->fields['lpgrname'])	
					{
						$group = '<strong>'.$rs->fields['lpgrname'].'</strong>';
					}
					else
					{
						$group = '';
					}
					
					if($rs->fields['id_parent']!=1)
					{
						$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'&nbsp;'.$rs->fields['lpname'];
					}
					else
					{
						$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
					}
																	
					 $sub_row ='';
					 
					 $sql_child="SELECT lpid FROM laboratory_order_chem_detail WHERE locid = {$locid} AND id_parent=3 AND lpid_parent={$rs->fields['lpid']} AND no_urut={$rs->fields['no_urut']}";
					 $rs_child=$base->dbQuery($sql_child);
					 $sub_no = 1;
					 while(!$rs_child->EOF)
					 {
						$id_tr++;
						$rssub_param = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$rs_child->fields['lpid']);
						$sub_row .= "<tr id='sh_".$id_tr."' ondblclick='hideMe(this.id);'><td></td><td> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.'.'.$sub_no.'&nbsp;'.$rssub_param->fields['lpname']."</td></tr>";
						
						$sql_child2="SELECT lpid FROM laboratory_order_chem_detail WHERE locid = {$locid} AND id_parent=4 AND lpid_parent={$rs_child->fields['lpid']} AND no_urut={$rs->fields['no_urut']}";
						$rs_child2=$base->dbQuery($sql_child2);
						$sub_no_no = 1;
						while(!$rs_child2->EOF)
						{
							$id_tr++;
							$rssub_param_sub = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$rs_child2->fields['lpid']);
							$sub_row .= "<tr id='sh_".$id_tr."' ondblclick='hideMe(this.id);'><td></td><td> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.'.'.$sub_no.'.'.$sub_no_no.'&nbsp;'.$rssub_param_sub->fields['lpname']."</td></tr>";
							$sub_no_no++;
							$rs_child2->moveNext();
						}
						$sub_no++;
						$rs_child->moveNext();
					 }
					
					$id_tr++;		       		   
					$tpl->assignDynamic('row',array(
						'VNO'           => ($rs->fields['lpid_parent']=='')?$num:"",
						'VGROUP'		=> $group,
						'VNAMA_PARAM'	=> $nama_param,
						'VSUB_PARAM'    => $sub_row,
						'VID'           => 'sh_'.$id_tr,
					));
					if($rs->fields['lpid_parent']!='') $no++;
					else {$num++; $no=1;}
					$tpl->parseConcatDynamic('row');
					
					$last_lpgrname = $rs->fields['lpgrname'];
					
					$rs->moveNext();
				}
		
		$this->tpl = $tpl;
	  }/*}}}*/

	  function sub_print_del_lab_order($base) /*{{{*/
	  {
		//  if($_SESSION['userdata']->pid ==1) $base->db->debug=true;
		  $d = new dateparse;
		$tpl = $base->_get_tpl('print_del_lab_order.html');
		
		$tpl->defineDynamicBlock('row');
		#$base->db->debug =true;
		$locid = $this->get_var('locid');
		$status = $this->get_var('status');
		if($status == 0){$tbl = "laboratory_order_chem_for_backup";}
		elseif($status == 1){$tbl = "laboratory_order_chem";}
		$sql_param = "SELECT * 
					  FROM
						(SELECT a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,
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
							c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable,a.nnormal_sub, prdok.name_real AS nama_dok,
							a.nnormal, c.urutan,e.lpgid, c.tipe_hasil, pr.sex, rg.pid, rg.regpid, rg.no_reg, dep.name_short AS Poly, b.order_date,
							(CASE WHEN rg.pid=0 THEN rg.nama_bebas ELSE pr.name_real END) AS nama_pasien, 
							(CASE WHEN rg.pid=0 THEN AGE(cast(cast(rg.lahir_bebas as text) as timestamp)) 
								  ELSE AGE(cast(cast(pr.date_birth as text) as timestamp)) END) AS umur,
							(CASE WHEN rg.pid=0 THEN rg.alamat_bebas ELSE pr.addr_str1 END) AS alamat,a.id_parent,a.no_urut, a.delete_id, a.delete_time
						FROM laboratory_order_chem_detail_for_backup a
						INNER JOIN $tbl b ON(a.locid=b.locid)
						INNER JOIN laboratory_param c ON(a.lpid=c.lpid)
						LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
						INNER JOIN regpatient rg ON(rg.regpid=b.regpid)
						INNER JOIN person pr ON(pr.pid=rg.pid)
						LEFT JOIN person prdok ON(prdok.pid=rg.doctor_id)
						INNER JOIN department dep ON(dep.did=rg.current_dept_nr)
						WHERE a.locid=".$locid." AND a.id_parent IN (1,2)) as aa
					  ORDER BY aa.lodid, aa.lpid_header,aa.lpid_parent,aa.no_urut,aa.id_parent DESC,aa.urutan,LOWER(aa.lpname)";
					  
					  //echo "<pre>$sql_param</pre>";
				$rs = $base->dbquery($sql_param);
				
				$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umur']))));
				$umur = str_replace('mon','bln.',$umur);
				
				$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
				if($status == 0){$tpl->assign('TITLE','Laboratory Delete Order');}
				elseif($status == 1){$tpl->assign('TITLE','Laboratory Delete Parameter');}
				$tpl->assign(array(
						'Nama'           => $base->getLang('Nama'),
						'Jenis Kelamin'  => $base->getLang('Jenis Kelamin'),
						'Usia'           => $base->getLang('Usia'),
						'Alamat'         => $base->getLang('Alamat'),
						'Dokter Perujuk' => $base->getLang('Dokter Perujuk'),
						'Tanggal Order'  => $base->getLang('Tanggal Order'),
						'PARAMETER PEMERIKSAAN'    => $base->getLang('PARAMETER PEMERIKSAAN'),
						'KATEGORI'       => $base->getLang('KATEGORI'),
						'VNAMA'          => $rs->fields['nama_pasien'],
						'VSEX'           => ($rs->fields['sex']=='f')?$base->getLang('Perempuan'):$base->getLang('Laki-laki'),
						'PEMERIKSAAN'    => $base->getLang('PEMERIKSAAN'),
						'VUSIA'          => $umur,
						'VALAMAT'        => $rs->fields['alamat'],
						'VNO_PID'        => $vno_pid,
						'VNO_REG'        => $rs->fields['no_reg'],
						'VDOKTER'        => $rs->fields['nama_dok'],
						'VPOLY'          => $rs->fields['poly'],
						'VTGL_ORDER'     => date('d M Y',strtotime($rs->fields['order_date'])),
					));
				
				$last_lpgrname = '';
				$no =1;
				$num=1;
				$id_tr=1;
				while(!$rs->EOF)
				{
				  
					if($last_lpgrname != $rs->fields['lpgrname'])	
					{
						$group = '<strong>'.$rs->fields['lpgrname'].'</strong>';
					}
					else
					{
						$group = '';
					}
					
					if($rs->fields['id_parent']!=1)
					{
						$nama_param = '&nbsp;&nbsp;&nbsp;&nbsp; '.$no.'&nbsp;'.$rs->fields['lpname'];
					}
					else
					{
						$nama_param = '&nbsp;&nbsp;<strong>'.$rs->fields['lpname'].'</strong>';
					}
																	
					 $sub_row ='';
					 
					 $sql_child="SELECT lpid FROM laboratory_order_chem_detail WHERE locid = {$locid} AND id_parent=3 AND lpid_parent={$rs->fields['lpid']} AND no_urut={$rs->fields['no_urut']}";
					 $rs_child=$base->dbQuery($sql_child);
					 $sub_no = 1;
					 while(!$rs_child->EOF)
					 {
						$id_tr++;
						$rssub_param = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$rs_child->fields['lpid']);
						$sub_row .= "<tr id='sh_".$id_tr."' ondblclick='hideMe(this.id);'><td></td><td> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.'.'.$sub_no.'&nbsp;'.$rssub_param->fields['lpname']."</td></tr>";
						
						$sql_child2="SELECT lpid FROM laboratory_order_chem_detail WHERE locid = {$locid} AND id_parent=4 AND lpid_parent={$rs_child->fields['lpid']} AND no_urut={$rs->fields['no_urut']}";
						$rs_child2=$base->dbQuery($sql_child2);
						$sub_no_no = 1;
						while(!$rs_child2->EOF)
						{
							$id_tr++;
							$rssub_param_sub = $base->dbQuery("SELECT * FROM laboratory_param WHERE lpid=".$rs_child2->fields['lpid']);
							$sub_row .= "<tr id='sh_".$id_tr."' ondblclick='hideMe(this.id);'><td></td><td> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ".$no.'.'.$sub_no.'.'.$sub_no_no.'&nbsp;'.$rssub_param_sub->fields['lpname']."</td></tr>";
							$sub_no_no++;
							$rs_child2->moveNext();
						}
						$sub_no++;
						$rs_child->moveNext();
					 }
					
					$id_tr++;		       		   
					$tpl->assignDynamic('row',array(
						'VNO'           => ($rs->fields['lpid_parent']=='')?$num:"",
						'VGROUP'		=> $group,
						'VNAMA_PARAM'	=> $nama_param,
						'VSUB_PARAM'    => $sub_row,
						'VID'           => 'sh_'.$id_tr,
						'VTGLDEL'	 => $d->dbtstamp2stringlong($rs->fields['delete_time']),
						'VNAMADEL'	 => $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['delete_id']." "),
					));
					if($rs->fields['lpid_parent']!='') $no++;
					else {$num++; $no=1;}
					$tpl->parseConcatDynamic('row');
					
					$last_lpgrname = $rs->fields['lpgrname'];
					
					$rs->moveNext();
				}
		
		$this->tpl = $tpl;
	  }/*}}}*/
	 
	function sub_get_kode_brg($base) /*{{{*/
    {
        $lpid     = $this->get_var('lpid');
        
        $kode_rujukan = $base->dbGetOne("SELECT kode_rujukan FROM laboratory_param WHERE lpid=$lpid");
        
        die(json_encode($kode_rujukan));
    }/*}}}*/
	
	function _get_next_po_ruang_detail($kode_po,$i)
    {
    	if ($i <=10){$nomor=$kode_po.'-000'.$i;}
    	elseif ($i <=100){$nomor=$kode_po.'-00'.$i;}
    	elseif ($i <=1000){$nomor=$kode_po.'-0'.$i;}
    	else {$nomor=$kode_po.'-'.$i;}
    	return $nomor;
    }
    
    function sub_resend_sysmex($base){

    $authx       = $base->dbgetone("Select COUNT(pid) FROM auth  WHERE pid=".$_SESSION['userdata']->pid."AND autgid=3");
    $locid       = $this->get_var('locid');
    if($authx !=0){
        
        
        
    if( $this->get_var('do') == 'OK'){
      $lolos      = $base->dbGetOne("
                                select count(a.pid)
                                from auth a
                                left join web_users b on (a.pid = b.pid)
                                where a.autgid = 3 and a.pid=".$this->get_var('pid')." and b.login_pass='".md5($this->get_var('pass'))."'");
    }
        if ($lolos == 1) 
		{
          $autid          = $base->dbGetOne(" select autid from auth where autgid = 3 and pid=".$this->get_var('pid')."");
		  $inserthis      = "INSERT INTO auth_history (autid,pid,autgid,description) VALUES ('".$autid."','".$this->get_var('pid')."','3','Resend Sysmex')";
  		  $rshis          = $base->dbQuery($inserthis);

            $errmsg = 'Sysmex File Created';
            
            $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
            if($sysmex_mode == 't')
	    {
		  $cek_lis = $base->dbgetone("SELECT no_order FROM bridging_lis where no_order=".$locid." and status = 'NW'"); 
		  $cek_chem = $base->dbgetone("SELECT ono FROM laboratory_bridging_order_chem WHERE ono='".$locid."'");

                  if($cek_lis){
                    $stat = 'RP';
                  }else{
                    $stat = 'NW';
                  }

		  /*if($this->S['userdata']->pid == 1 && in_array($locid, [1403408,1403371,1396032])){
		  	$stat = 'NW';
		  }*/


            	$wsf = $this->_write_sysmax_file($base, $locid, $stat);
                if ($wsf == "Success, write sysmax file"){
			$no_reg = $base->dbGetOne("SELECT b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid AND a.locid = {$locid}");
			$sqlu = "INSERT INTO bridging_lis(no_order,no_reg,waktu_insert,status) VALUES ({$locid}, '{$no_reg}',now(),'$stat');";
            		$ok = $base->dbquery($sqlu);
			die("<script language='javascript'>
			alert('$wsf');
                        window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');
                        window.close();
                    </script>");
		} else {
			die("<script language='javascript'>
			alert('$wsf')
                        window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');
                        window.close();
                    </script>");
		}
            }
            
            $no_reg = $base->dbGetOne("SELECT b.no_reg FROM laboratory_order_chem a, regpatient b WHERE a.regpid = b.regpid AND a.locid = {$locid}");
            $sqlu = "INSERT INTO bridging_lis(no_order,no_reg,waktu_insert,status) VALUES ({$locid}, '{$no_reg}',now(),'$stat');";
            $wsf = $base->dbquery($sqlu);

            if ($wsf)
            {
              die("<script language='javascript'>
                        window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');
                        window.close();
                    </script>");
            }



        } else {
            $errmsg = 'Invalid Password';//Password salah';
        }
       // $base->db->debug =true;

		$pid = $this->get_var('pid');

        $dr         = "select b.login_name,a.pid
                        from auth a
                        left join web_users b on (a.pid=b.pid)
                        where a.autgid=3";
		$userx = $base->dbquery($dr);			
		$cmb = $userx->getmenu2('pid',$pid,true,false,0,'class="textbox" id="pid"');	


             $tpl        = $base->_get_tpl('form_auth_sysmex.html');
             $tpl->defineDynamicBlock('out');
             $tpl->assign(array(
                'NOTE'  => $base->getLang('Catatan'),        
                'ERRMSG'    => $errmsg,
                'USER'      => $cmb,//$_SESSION['userdata']->login_name,
                'USERNAME'  => 'Username',
                'ACTION'    => '?' . $_SERVER['QUERY_STRING'],
                'ALERTMSG'  => $errmsg,
                'TITLE'     => $base->getLang('Otorisasi'),
                'PASSWD'    => $base->getLang('Password'),
                'PASSWD2'   => $_SESSION['userdata']->P['password'],
                'LOGIN'     => $base->getLang('OK'),
                'CLOSE'     => $base->getLang('Tutup')
            ));      
        
 
        	$this->tpl = $tpl;
            /*
            die;        
                $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname like '%sysmex_mode%'");
                if($sysmex_mode == 't')
                {
                	$wsf = $this->_write_sysmax_file($base, $locid, 'NW');
                    if ($wsf){
        			die("<script language='javascript'>window.location.replace('?row=$row&mod=laboratory_list_order_edit&locid=$locid&action=edit&".MYSID."');</script>");
                    }
                }
                
                */
        }else{
            //echo 'teu bisa akses';
        }
                
    }

    function sub_upload_file($base)/*{{{*/
      {
          /*if ( $this->S['userdata']->pid != 1 ) {
             die("<script language='javascript'>alert('Mohon Maaf, Sedang ada penyesuaian konsep folder dan memindahkan data-data di folder lama Terima Kasih..');window.close();</script>");
          } */

          $tpl = $base->_get_tpl('upload_file_lab.html');
     
          $tpl->defineDynamicBlock(array('row'));
          $regpid = $this->get_var('regpid');
          $from = $this->get_var('from');
          $pid = $this->get_var('pid');
          $jml_file_seharusnya = 0;//$this->get_var('jml_file_seharusnya');
          $jml_file_sebelumnya = 0;//$this->get_var('jml_file_sebelumnya');
          $disable_merge = "";
          $button_merge_copy = "display:none";
      
          $tpl->assign(array(
            'VREGPID' => $this->get_var('regpid'), 
            'VFROM' => $from, 
            'VPID' => $this->get_var('pid'), 
            'disable_merge'=>$disable_merge,    
            'button_merge_copy'=>$button_merge_copy,
        'DISPCUSTOM'=>($this->S['userdata']->pid==1) ? '' :'none', 
        'HTTP_HOST'=> $_SERVER['HTTP_HOST'],
        'USER_ID'   => $this->S['userdata']->pid,
          ));

         
          $nama_pasien = trim(str_replace(' ','-',$nama_pasien));
          $source_dir = $this->mst_dir_nonfinal;
          $source_dir_down = $this->mst_dir_nonfinal_down;
          $source_dir .= ($is_inp == 't') ? 'RI/' : 'RJ/';
          $source_dir_down .= ($is_inp == 't') ? 'RI/' : 'RJ/';
          //$dir = $source_dir . $tahun_reg . '/' . $bulan_reg . '/'.$no_sep.'_'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/';
          $dir = $source_dir . $tahun_reg . '/' . $bulan_reg . '/'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/'.$no_sep.'_'.$nama_pasien.'/';
          //$dir_down = $source_dir_down . $tahun_reg . '/' . $bulan_reg . '/'.$no_sep.'_'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/';
          $dir_down = $source_dir_down . $tahun_reg . '/' . $bulan_reg . '/'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/'.$no_sep.'_'.$nama_pasien.'/';
          


          $source_dir_all = $this->mst_dir_final;
          $source_dir_all_down = $this->mst_dir_final_down;
          $source_dir_all .= ($is_inp == 't') ? 'RI/' : 'RJ/';
          $source_dir_all_down .= ($is_inp == 't') ? 'RI/' : 'RJ/';



      $hak_kelas_db = $rsp->fields['nama_kelas_jaminan'];

      switch($hak_kelas_db){
        case '1' : $hak_kelas = "KELAS 1";break;
        case '2' : $hak_kelas = "KELAS 2";break;
        case '3' : $hak_kelas = "KELAS 3";break;
        case 'KELAS III' : $hak_kelas = "KELAS 3";break;
            case 'KELAS II'  : $hak_kelas = "KELAS 2";break;
            case 'KELAS I'   : $hak_kelas = "KELAS 1";break;
        case 'KELAS 1'   : $hak_kelas = "KELAS 1";break;
            case 'KELAS 2'   : $hak_kelas = "KELAS 2";break;
            case 'KELAS 3'   : $hak_kelas = "KELAS 3";break;
        default : $hak_kelas = $hak_kelas_db;

    }



          $dir_all_sebelum = $source_dir_all . $tahun_reg . '/' . $bulan_reg . '/'.$no_sep.'_'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/';
          $dir_all_down_sebelum = $source_dir_all_down . $tahun_reg . '/' . $bulan_reg . '/'.$no_sep.'_'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/';
      $dir_all_down_sebelum_hapus = $source_dir_all_down . $tahun_reg . '/' . $bulan_reg . '/'.$no_sep.'_'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg));



//        if($is_inp == 't'){
        $dir_all = $source_dir_all . $tahun_reg . '/' . $bulan_reg .'/'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/'.$no_sep.'_'.$nama_pasien.'/';
         $dir_all_down = $source_dir_all_down . $tahun_reg . '/' . $bulan_reg .'/'.date('y',strtotime($tgl_reg)).date('m',strtotime($tgl_reg)).date('d',strtotime($tgl_reg)).'/'.$no_sep.'_'.$nama_pasien.'/';

   
          $jml_file = 0;
//      echo $dir;
          if(is_dir($dir)){

            $cari_data_uploadan = scandir($dir);

            /*if ( $this->S['userdata']->pid == 1 ) {
                
               $dh  = opendir($dir);
                while (false !== ($filename = readdir($dh))) {
                    $files[] = $filename;
                }

                $file_array = array();

                foreach ($files as $file_name) {
                    $file_array[filemtime($file_name)] = $file_name;
                }
                //ksort($file_array);
                $this->myprint_r($file_array);
            }*/

            foreach ($cari_data_uploadan as $key => $value) {
              if($key > 1){


                $from_d = "<button onclick='hapus_file(\"".$dir_down.$value."\",\"".$regpid."\");' class='btn btn-default'>Hapus File</button>";

                $tpl->assignDynamic('row_sebelum',array(
                  'VNO_BEFORE'=> $jml_file+1,
                  'VFILE_BEFORE'=> "<a href='".$base->kcfg['url'].$dir_down.$value."'  onclick='NewWindow(this.href,\"\",\"1800\",\"1800\",\"yes\");return false;'title='Download File PDF ".$value."'>".$value."</a> <font style='float:right'>".$from_d."</font>",
                ));

                $tpl->parseConcatDynamic('row_sebelum');

                $jml_file++;
              }
            }

          }
          else{
            $tpl->assign('row_sebelum','<tr><td colspan="2">Tidak ada file</td></tr>');
          }

          $tpl->assign(array(
            'VSURAT_RUJUKAN' => $rujukan,
            'VCSURAT_RUJUKAN' =>$crujukan,
            'VLINKMERGE'=> $linkmerge,
            'VBILLING_RS'=> $bill,
            'VCBILLING_RS' =>$cbill ,
            'VFORM_KONSUL'=> $konsul,
            'VCPENUNJANG' =>$cpenunjang ,
            'VPENUNJANG'=> $penunjang,
            'VCFORM_KONSUL' =>$ckonsul ,
            'VCFORM_KLAIM' =>$cclaim_rehab ,
            'VFORM_KLAIM'=> $claim_rehab,
            'VCFORM_ASSESMEN' => $cfisio,
            'VFORM_ASSESMEN'=> $fisio,
            'VDISPMERGE'=> $dispmerge,
            'VCMINTA_RANAP'=> $cranap,
            'VMINTA_RANAP' => $ranap,
            'VCANAS'=> $canas,
            'VANAS'=> $anas,
            'VSKL'=> $skl,
            'VCSKL'=> $cskl,
            'VLAPTDK'=> $laptdk,
            'VCLAPTDK'=> $claptdk,
        'VRESUMEJALAN'=>$resumerajal,
            'VCRESUMEJALAN'=>$cresumerajal,
            'VRESUMEINAP'=>$resumeranap,
            'VCRESUMEINAP'=>$cresumeranap,
          ));


         // $pdf = new PDFMerger;

         // $pdf->addPDF('samplepdfs/one.pdf', '1, 3, 4')
         //  ->addPDF('samplepdfs/two.pdf', '1-2')
         //  ->addPDF('samplepdfs/three.pdf', 'all')
         //  ->merge('file', 'samplepdfs/TEST2.pdf');


          $this->tpl = $tpl;
        }/**/

 
     function sub_act_upload_manual($base)/*{{{*/
    {
       global $_FILES;
            $pid = intval($this->get_var('pid'));
            $regpid = intval($this->get_var('regpid'));
            $from = $this->get_var('from');
	    
	    if($regpid){
            	$pid = $base->dbGetone("SELECT pid FROM regpatient WHERE regpid = $regpid");
            }
            if($from=='mcu'){
            	$alid = intval($this->get_var('alid',469));
            }else{
            	$alid = intval($this->get_var('alid',452));
            }
            //$file = $this->get_var('uploadFile');

            /**

            echo "DATA POST";
            $this->myprint_r($this->P);
            echo "<br />DATA GET";
            $this->myprint_r($this->Q);
            echo "<br />DATA FILE ";
            $this->myprint_r($_FILES);
            **/
	    //$base->db->debug = true;
            $pid_folder0 = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
            //KEBUTUHAN DEMO_2021 KARENA DEMO_2021 HASIL CLONING TIDAK BISA DIRUBAH CODE ANTARA DEMO DENGAN MASTER HARUS SAMA
            $url = $_SERVER[REQUEST_URI];
            if (preg_match('/demo_2021/', $url)) {
                $pid_folder = '/var/www/php56/demo_2021/' . $this->upload_dir . $pid_folder0;
            }else{
                $pid_folder = KCFG_BASEDIR . $this->upload_dir . $pid_folder0;
            }
            //KEBUTUHAN DEMO_2021 KARENA DEMO_2021 HASIL CLONING TIDAK BISA DIRUBAH CODE ANTARA DEMO DENGAN MASTER HARUS SAMA
            // $pid_folder = KCFG_BASEDIR . $this->upload_dir . $pid_folder0;
	
	      
    	   if (!is_dir($pid_folder)) {
				if (!mkdir($pid_folder, 0777, true)) {
				$err = error_get_last();
				die("<script language='javascript'>
	                        	alert('Gagal membuat folder');
	                        	window.close();i
	                    	</script>");
				
				}
			}


	    if (!is_writable($pid_folder)) {
		    	die("<script language='javascript'>
	                        alert('Folder tidak writable!');
	                        window.close();
	                    </script>");
		}

		//die();
		//Start Upload
		$ok = false;
		$files = $base->get_uploaded_files('userfile',array("jpg","png","bmp","tif","jpeg","pdf"),false);
		//myprint_r($files);
		//die($files);
		if (count($files) > 0){
		$sql = "SELECT * FROM askep_data_list WHERE 1=2";
		$rs = $base->dbquery($sql);
		$rec = array();
		$rec['pid'] = $pid;
		$rec['regpid'] = $regpid;
		$rec['alid'] = $alid;

		$base->db->beginTrans();
		$ok = true;

			foreach ($files as $v) {
			$ext = strtolower(pathinfo($v['name'], PATHINFO_EXTENSION));
			$basename = substr(pathinfo($v['name'], PATHINFO_FILENAME), 0, 100);
			$rec['data_askep'] = $v['name'];
			$sql = $base->db->getInsertSQL($rs, $rec);
			if ($ok) $ok = $base->dbquery($sql);
			if (!$ok) die("<script language='javascript'>alert('Proses Gagal !');window.close();</script>");
				$adlid = $base->dbGetOne("SELECT currval('askep_data_list_adlid_seq')");
				$namafile = $basename . "_{$pid}_{$regpid}_{$alid}_{$adlid}." . $ext;
				$fullpath = $pid_folder . '/' . $namafile;
			$fp = fopen($fullpath, 'w');
			if (!$fp) {
			    die("<script language='javascript'>alert('Gagal membuka file!');window.close();</script>");
			    $ok = false;
			    break;
			}

			$ret = fwrite($fp, $v['content']);
			fclose($fp);
			if ($ret === false){
			   die("<script language='javascript'>alert('Gagal menulis ke file !');window.close();</script>");	
			   $ok = false;
			   break;
			}
				$sql = "SELECT * FROM askep_data_list WHERE adlid=$adlid";
				$rs = $base->dbquery($sql);
				$rec = array();
				$rec['data_askep'] = $this->upload_dir . $pid_folder0 . '/' . $namafile;
				$sql = $base->db->getUpdateSQL($rs, $rec);
				if ($ok) $ok = $base->dbquery($sql);
				if (!$ok) die("<script language='javascript'>alert('Proses Gagal !');window.close();</script>");
			}

		if ($ok){
			$base->db->commitTrans();
		}else{
			$base->db->rollbackTrans();
		}
		}
        die("<script language='javascript'>window.location.reload();window.close();;</script>");
    }/*}}}*/


    

		function sub_print_massal_lab($base) /*{{{*/
		{
			$locid = $this->get_var('locid','','txt');
			if($locid == ''){
				die("<script type='text/javascript'>alert('Belum ada pasien yang dipilih !');window.close();</script>");
			}

			$rs = $base->dbQuery("SELECT a.locid , (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien
									FROM laboratory_order_chem a
									JOIN regpatient b ON (a.regpid = b.regpid)
									JOIN person c ON (b.pid = c.pid)
									WHERE a.locid IN (".$locid.")");

		  if($rs->EOF){
				die("<script type='text/javascript'>alert('Data Order tidak ditemukan !');window.close();</script>");
			}else{
				$file_not_exists = "";
				while(!$rs->EOF){
					$path_file = $base->kcfg['basedir'].'sysmex/pdf/'.$rs->fields['locid'].'.pdf';
					if (file_exists($path_file)) {
						echo '<script>window.open("?mod=laboratory_list_order_nh&cmd=get_pdf_custom&locid='.$rs->fields['locid'].'&nama_pasien='.$rs->fields['nama_pasien'].'");</script>';
					}else{
				  	$file_not_exists .= '\n'.$rs->fields['nama_pasien'];
					}
					$rs->moveNext();
				}
			}
			if($file_not_exists != '') echo '<script>alert("Terdapat file hasil tidak ditemukan untuk pasien :'.$file_not_exists.'");</script>';
			die('<script>window.close();</script>');
		} /*}}}*/

		function sub_get_pdf_custom($base) /*{{{*/
		{
			$locid = $this->get_var('locid','','int');
			$nama_pasien = $this->get_var('nama_pasien','','txt');
			$file = $base->kcfg['basedir'].'sysmex/pdf/'.$locid.'.pdf';
			$filename = $nama_pasien.'.pdf';
			header("Content-Type: application/pdf");
			header("Content-Disposition: attachment; filename=\"$filename\"");
			readfile($file);
		} /*}}}*/

}

?>

