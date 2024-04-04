<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: 07 17 2012
*/
loadClass('dateparse');
class plafon extends Keuangan
{
	var $modname = 'Plafon Pegawai';
	function plafon(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("report_ar: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if(method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("report_ar: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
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
	}/*}}}*/
	
    function sub_plafon_pegawai($base)/*{{{*/
	{
	
	   	$is_excel 	= $this->get_var('is_excel');
		$empid		= $this->get_var('empid');
		if ($is_excel=='t'){
            		$tpl      = $base->_get_tpl('plafon_pegawai_print.html');
            		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=plafon_pegawai.'.xls);
		}
		else if($empid !=''){
		    $query=" AND a.empid='".$empid."'";
		    $tpl      = $base->_get_tpl('plafon_pegawai_print.html');
            		header('content-type: application/vnd.ms-excel');
		    header('Content-Disposition: attachment; filename=plafon_pegawai.'.xls);
		}
		else{
			$tpl = $base->_get_tpl("plafon_pegawai.html");
		}
		$tpl->defineDynamicBlock('row');
		
		$caripegawai = $this->get_var('caripegawai');
		$caripasien = $this->get_var('caripasien');
		$carirm = $this->get_var('carirm');
	
		$mod = $this->get_var('mod');
		$did = $this->get_var('did');
		
		//cb department
		$sql_dept = "(SELECT 'NONE DEPARTMENT' as name_formal, 0 as did)
					UNION ALL
					(SELECT a.name_formal,a.did
					FROM department a 
					WHERE a.is_inactive<>'t' AND a.is_del<>'t'
					ORDER BY a.name_short)";
		$rs_dept = $base->dbQuery($sql_dept);
		$cbDept = $rs_dept->getMenu2("did",$did,true,false,0,"calss='textbox' id='did'");
		
		if ($did!=''){
			$vdeptnya = $base->dbGetOne("SELECT aa.name_formal 
										FROM (
											$sql_dept
										) aa 
										WHERE aa.did = $did");
		} else {
			$vdeptnya = "ALL DEPARTMENT";
		}
			
		$tpl->assign(array(
			'MOD'	=> $mod,

			'TITLE'			=> $base->getLang('Plafon Pegawai'),
			
			'VCARIPEGAWAI'	=> $caripegawai,
			'VCARIPASIEN'	=> $caripasien,
			'VCARIRM'		=> $carirm,
			
			'Tidak Aktif'	=> $base->getLang('Tidak Aktif'),
            'Pegawai'		=> $base->getLang('Pegawai'),
            'Plafon'		=> $base->getLang('Plafon'),
			'Sisa'			=> $base->getLang('Sisa Plafon'),
            'Hubungan'		=> $base->getLang('Hubungan'),
            'RM'			=> $base->getLang('RM'),
            'NamaPasien'	=> $base->getLang('Nama Pasien'),
            'Fungsi'		=> $base->getLang('Fungsi'),		
			'VCB_DEPT'		=> $cbDept,
			'VDEPTNYA'		=> $vdeptnya,			
			'SID'			=> MYSID,
		));
		
		// kalau kosong semua jangan di list dulu, biar ngga query
		if($caripegawai == '' && $carirm == ''  && $caripasien == '')
			$addsql = ' 1=2 ';
		else
			$addsql = ' 1=1 ';
		
		if($caripegawai != '')
			$addsql .= " AND LOWER(b.name_real) LIKE '%".strtolower($caripegawai)."%' ";
		
		if($carirm != '')
		{
			$carirm = str_replace("-","",$carirm);
			$carirm = str_replace(" ","",$carirm);
			$carirm = str_replace("/","",$carirm);
			
			$addsql .= " AND d.pid = ".strtolower($carirm)." ";
		}
		
		if($caripasien != '')
			$addsql .= " AND LOWER(d.name_real) LIKE '%".strtolower($caripasien)."%' ";

		if ($did != '')
			$addsql .= ($did=='0') ? " AND e.did IS NULL " : " AND e.did = $did ";
		
		$sql = "SELECT a.empid, b.name_real as pegawai, a.plafon, a.is_discharged,
						get_sisa_plafon(a.empid) as sisa_plafon,
						c.hubungan, 
						d.pid, d.name_real as member,e.did,
						(CASE WHEN e.did IS NULL THEN 'none department' ELSE get_department_name(e.did) END) as dept
				FROM emp a
					 JOIN person b ON a.pid = b.pid
					 LEFT JOIN emp_relation c ON a.empid = c.empid
					 LEFT JOIN person d ON c.pid = d.pid
					 LEFT JOIN doctor_dept e ON a.empid=e.empid
				WHERE ".$addsql." ".$query."
				ORDER BY b.name_real";

		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9" align="center">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 0;
		$tot_plafon = $tot_sisaplafon = 0;

		while(!$rs->EOF)
		{			
			if($old_empid != $rs->fields['empid'])
			{
				$no++;
				$viewno 	= $no;
				$pegawai 	= $rs->fields['pegawai'];
				$plafon 	= ($rs->fields['plafon']==0 || $rs->fields['plafon']=='') ? '' : 'Rp. '.$this->format_money($base,$rs->fields['plafon']);
				$sisa		= ($rs->fields['sisa_plafon']== '') ? '' : 'Rp. '.$this->format_money($base,$rs->fields['sisa_plafon']);
				$tot_plafon	+= $rs->fields['plafon'];
				$tot_sisaplafon	+= $rs->fields['sisa_plafon'];
				$fungsi 	= '<input type="button" name="Plafon" value="Plafon" onclick="NewWindow(\'?mod=nurse_pop&cmd=setup_plafon&empid='.$rs->fields['empid'].'&'.MYSID.'\', \'setup_plafon\', 600,600, \'yes\'); return false;" /> 
					<input type="button" name="Transaksi" value="Transaksi" onclick="NewWindow(\'?mod=plafon_popup&cmd=plafon_transaksi&empid='.$rs->fields['empid'].'&'.MYSID.'\', \'plafon_transaksi\', 800,600, \'yes\'); return false;" />';
				$dept = $rs->fields['dept'];
			}
			else
			{
				$viewno	 	= '';
				$pegawai 	= '';
				$sisa		= '';
				$plafon 	= '';				
				$fungsi 	= '';
				$dept 	= '';
			}
			
			$tpl->assignDynamic('row',array(
				'LEGEND'		=> ($rs->fields['is_discharged']=='t') ? 'class="red"' : '',
				'VNO'			=> $viewno,
				'EMPID' 		=> $rs->fields['empid'],
				'VPegawai'		=> $pegawai,
				'VPlafon'		=> $plafon,
				'VSisa'			=> $sisa,
				'VHubungan'		=> $rs->fields['hubungan'],
				'VRM'			=> ($rs->fields['pid']=='') ? '' : $this->get_medical_record_id($rs->fields['pid']),
				'VNamaPasien'	=> $rs->fields['member'],
				'VFungsi'		=> $fungsi,
				'VDEPT'			=> $dept,
			));
			$tpl->parseConcatDynamic('row');
			
			$old_empid = $rs->fields['empid'];
			
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'Vtot_plafon'	=> ($tot_plafon==0 || $tot_plafon=='') ? 0 : 'Rp. '.$this->format_money($base,$tot_plafon),
			'Vtot_sisaplafon'=> ($tot_sisaplafon==0 || $tot_sisaplafon=='') ? 0 : 'Rp. '.$this->format_money($base,$tot_sisaplafon),
		));
		
		$this->tpl =& $tpl;	
	}/*}}}*/
	
	
    function sub_plafon_transaksi($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("plafon_transaksi.html");
		$tpl->defineDynamicBlock('row');
		
		$empid = $this->get_var('empid');
		$caripasien = $this->get_var('caripasien');
		$carirm = $this->get_var('carirm');
		$tahun =  $this->get_var('tahun', date('Y'));
		
		$rs_peg = $base->dbquery("SELECT a.is_discharged, b.name_real, a.plafon FROM emp a, person b WHERE a.pid = b.pid AND a.empid=".$empid);		
		
		$sql_cb = "SELECT DISTINCT date_part('year',reg_date) FROM regpatient ORDER BY date_part('year',reg_date)";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbtahun = $rs_cb->getmenu2('tahun',$tahun,false,false,0,'class="textbox" onchange="frm.submit();"');
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Transaksi Plafon Pegawai'),
			
			'EMPID'			=> $empid,
			
            'Pegawai'		=> $base->getLang('Pegawai'),						
            'Status'		=> $base->getLang('Status'),
			'Plafon'		=> $base->getLang('Plafon'),
			'Periode'		=> $base->getLang('Periode'),
            'RM'			=> $base->getLang('RM'),
            'NamaPasien'	=> $base->getLang('Nama Pasien'),
			
			'VPEGAWAI'		=> $rs_peg->fields['name_real'],
			'VSTATUS'		=> ($rs_peg->fields['is_discharged']=='t')? '<font color="red"><strong>TIDAK AKTIF</strong></font>' : 'AKTIF',
			'VPLAFON'		=> 'Rp. '.$this->format_money($base,$rs_peg->fields['plafon']),
			'CMBTAHUN'		=> $cmbtahun,
			'VCARIPASIEN'	=> $caripasien,
			'VCARIRM'		=> $carirm,
			
            'TGL'			=> $base->getLang('Tgl. Reg.'),
			'BILL'			=> $base->getLang('No Bill'),
            'TAGIHAN'		=> $base->getLang('Tagihan'),
            'SISA'			=> $base->getLang('Sisa'),
			
			'SID'			=> MYSID,
		));
				
		$sql = "-- transaksi jaminan rs biasa
				(SELECT to_char(b.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.total_discount, b.pid, d.name_real as pasien, c.hubungan, a.bpid,'' as kodegl
				FROM bill_patient a,
					 regpatient b,
					 emp_relation c,
					 person d
				WHERE a.regpid = b.regpid AND 
					  b.pid = c.pid AND
					  b.pid = d.pid AND
					  b.ifirm_id IN (SELECT ifirm_id FROM insurance_firm WHERE is_penjamin_karyawan_rs IS TRUE) AND
					  c.empid = ".$empid." AND
					  date_part('year',b.reg_date) = ".$tahun." AND
					  a.total_discount <> 0
				ORDER BY b.reg_date)
				UNION ALL
				-- jaminan dengan sejumlah uang
				(SELECT to_char(c.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.amount as total_discount, c.pid, f.name_real as pasien, e.hubungan,b.bpid, '' as kodegl
				FROM bill_patient_payment a,
					 bill_patient b,
					 regpatient c,
					 insurance_firm d,
					 emp_relation e,
					 person f
				WHERE a.bpid = b.bpid AND
					  c.pid = f.pid AND
					  b.regpid = c.regpid AND
					  a.assurance_id = d.ifirm_id AND
					  d.is_penjamin_karyawan_rs IS TRUE AND
					  c.pid = e.pid AND
					  date_part('year',a.pay_date) = ".$tahun." AND
					  a.pay_type IN (3) AND
					  e.empid = ".$empid."
				ORDER BY a.pay_date)
				UNION ALL
				-- reimbusement
				(SELECT to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, SUM(a.debet) as total_discount, NULL as pid, c.name_real as pasien, 'Sendiri' as hubungan, 
						0 as bpid, format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid) as kodegl
				FROM gl_transdetail a,
					 emp b,
					 person c,
					 gl_transtype d,
					 gl_trans e
				WHERE a.gttid = 70 AND
					  a.reff_id = b.empid AND
					  b.pid = c.pid AND
					  a.gttid = d.gttid AND
					  a.gltid = e.gltid AND
					  date_part('year',a.trans_date) = ".$tahun." AND
					  b.empid = ".$empid."
				GROUP BY a.trans_date,to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS'), b.pid, pasien, hubungan, bpid,format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid)
				ORDER BY a.trans_date)";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="7" align="center">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$sisa = $rs_peg->fields['plafon'];

		while(!$rs->EOF)
		{					
			$sisa = $sisa - $rs->fields['total_discount'];
			
			$tpl->assignDynamic('row',array(
				'VNO' 		=> $no++,
				'VTGL' 		=> $rs->fields['reg_date'],
				'VRM' 		=> ($rs->fields['pid']== '') ? 'Reimbusement' : $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN' 	=> $rs->fields['pasien'].' <em>['.$rs->fields['hubungan'].']</em>',
				'VBILL' 	=> ($rs->fields['bpid']== 0) ? $rs->fields['kodegl'] : $this->get_bill_number($base,$rs->fields['bpid']),
				'VTAGIHAN' 	=> 'Rp. '.$this->format_money($base,$rs->fields['total_discount']),
				'VSISA' 	=> 'Rp. '.$this->format_money($base,$sisa),
			));
			$tpl->parseConcatDynamic('row');
						
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VSISAAKHIR' => 'Rp. '.$this->format_money($base,$sisa),
		));
		
		$this->tpl =& $tpl;	
	}/*}}}*/

function sub_laporan_plafon_pegawai($base)/*{{{*/
	{
		//$base->db->debug = true;
		$is_excel 	= $this->get_var('is_excel');
		$is_print 	= $this->get_var('is_print');
		
		if ($is_print=='t'){
	        $tpl= $base->_get_tpl('laporan_plafon_pegawaixl.html');
			if($is_excel=='t') {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_plafon_pegawai.'.xls);
			}		
		}
        //B:cv 061114
        else if($is_excel == 't')
        {
            $tpl= $base->_get_tpl('laporan_plafon_pegawaixl.html');
            //$tpl->Assign('search','');
            //$tpl->Assign('print','');
            //$tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_plafon_pegawai.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        //E:cv 061114
        else{
			$tpl = $base->_get_tpl("laporan_plafon_pegawai.html");
		}
		$tpl->defineDynamicBlock('row');
		
		$caripegawai = $this->get_var('caripegawai');
		$caripasien = $this->get_var('caripasien');
		$carirm = $this->get_var('carirm');
		
		
		$mydate1 =$this->get_var('mydate1',date('01-m-Y'));
		$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
		
	
		$mytgl1 = explode("-",$mydate1);
		$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
		
		$mytgl2 = explode("-",$mydate2);
		$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];

		$mod = $this->get_var('mod');	

		$link_excel = explode('?',$_SERVER['REQUEST_URI']);
		$link_excelnya = $link_excel[1]."&is_excel=t";
		
		$tpl->assign(array(
			'MOD'			=> $mod,

			'TITLE'			=> $base->getLang('Laporan Transaksi Plafon Pegawai'),
			
			'EMPID'			=> $empid,
			
            'Pegawai'		=> $base->getLang('Pegawai'),						
            'Status'		=> $base->getLang('Status'),
			'Plafon'		=> $base->getLang('Plafon'),
			'Periode'		=> $base->getLang('Periode'),
			'Hubungan'		=> $base->getLang('Hubungan'),
			'NamaPegawai'	=> $base->getLang('Nama Pegawai'),
            'RM'			=> $base->getLang('RM'),
            'NamaPasien'	=> $base->getLang('Nama Pasien'),
			
			'MYDATE1'		=> $mydate1,
			'MYDATE2'		=> $mydate2,
			'VCARIPEGAWAI'	=> $caripegawai,
			'VCARIPASIEN'	=> $caripasien,
			'VCARIRM'		=> $carirm,
			
            'TGL'			=> $base->getLang('Tgl. Reg.'),
			'BILL'			=> $base->getLang('No Bill'),
            'TAGIHAN'		=> $base->getLang('Tagihan'),
            'SISA'			=> $base->getLang('Sisa'),
			
			'SID'			=> MYSID,
			'LINK_EXCEL' => $link_excelnya,
		));
	
		if($caripegawai!='')
		{
			$sql_where .= " LOWER(f.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
			$sql_where2 .= " LOWER(g.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
			$sql_where3 .= " LOWER(c.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
		}
		
		if($caripasien!='')
		{
			$sql_where .= " LOWER(d.name_real) LIKE '%".strtolower($caripasien)."%' AND ";
			$sql_where2 .= " LOWER(f.name_real) LIKE '%".strtolower($caripasien)."%' AND ";
			$sql_where3 .= " LOWER(c.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
		}
		
		if($carirm!='')
		{
			$carirm = str_replace(" ","",$carirm);
			$carirm = str_replace("-","",$carirm);
			$carirm = str_replace("/","",$carirm);
			
			$sql_where .= " b.pid = ".(float)$carirm." AND ";
			$sql_where2 .= " c.pid = ".(float)$carirm." AND ";
		}			
		
		$sql = " -- transaksi penjamin biasa
				(SELECT to_char(b.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.total_discount, b.pid, d.name_real as pasien, c.hubungan, a.bpid,
						f.name_real as pegawai, '' as kodegl, 0 as gltid
				FROM bill_patient a,
					 regpatient b,
					 emp_relation c,
					 person d,
					 emp e,
					 person f
				WHERE a.regpid = b.regpid AND 
					  b.pid = c.pid AND
					  b.pid = d.pid AND
					  c.empid = e.empid AND 
					  e.pid = f.pid AND
					  b.ifirm_id IN (SELECT ifirm_id FROM insurance_firm WHERE is_penjamin_karyawan_rs IS TRUE) AND
					  ".$sql_where."
					  DATE(b.reg_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."' AND
					  a.total_discount <> 0
				ORDER BY b.reg_date)
				
				UNION ALL
				
				-- dijamin sejumlah uang
				(SELECT to_char(c.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.amount as total_discount, c.pid, f.name_real as pasien, e.hubungan,b.bpid,
						g.name_real as pegawai, '' as kodegl, 0 as gltid
				FROM bill_patient_payment a,
					 bill_patient b,
					 regpatient c,
					 insurance_firm d,
					 emp_relation e,
					 person f,
					 emp h,
					 person g
				WHERE a.bpid = b.bpid AND
					  c.pid = f.pid AND
					  b.regpid = c.regpid AND
					  e.empid = h.empid AND
					  h.pid = g.pid AND
					  a.assurance_id = d.ifirm_id AND
					  d.is_penjamin_karyawan_rs IS TRUE AND
					  c.pid = e.pid AND
					  ".$sql_where2."
					  DATE(a.pay_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."' AND
					  a.pay_type IN (3)
				ORDER BY a.pay_date)
				UNION ALL
				
				-- reimbusement
				(SELECT to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, SUM(a.debet) as total_discount, NULL as pid, c.name_real as pasien, 'Sendiri' as hubungan, 
						0 as bpid, c.name_real as pegawai,format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid) as kodegl, a.gltid
				FROM gl_transdetail a,
					 emp b,
					 person c,
					 gl_transtype d,
					 gl_trans e
				WHERE a.gttid = 70 AND
					  a.reff_id = b.empid AND
					  a.gttid = d.gttid AND
					  a.gltid = e.gltid AND
					  b.pid = c.pid AND
					  ".$sql_where3."
					  DATE(a.trans_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."'
				GROUP BY a.trans_date,to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS'), b.pid, pasien, hubungan, bpid, pegawai, format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid), a.gltid
				ORDER BY a.trans_date)";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9" align="center">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$total = 0;

		while(!$rs->EOF)
		{					
			$total = $total + $rs->fields['total_discount'];
			
			if($rs->fields['gltid'] > 0)
				$hapus = '<a onclick="if(confirm(\'Hapus data ini ?\')) { return true; } else { return false; }" href="?mod=plafon&cmd=del_reimbursement&gltid='.$rs->fields['gltid'].'&'.MYSID.'">[Hapus]</a>';
			else
				$hapus = "";
			
			$tpl->assignDynamic('row',array(
				'VNO' 		=> $no++,
				'VTGL' 		=> $rs->fields['reg_date'],
				'VRM' 		=> ($rs->fields['pid']=='') ? 'Reimbusement' : $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN' 	=> $rs->fields['pasien'],
				'VHUBUNGAN'	=> $rs->fields['hubungan'],
				'VPEGAWAI'	=> $rs->fields['pegawai'],
				'VBILL' 	=> ($rs->fields['bpid']==0) ? $rs->fields['kodegl'] : $this->get_bill_number($base,$rs->fields['bpid']),
				'VTAGIHAN' 	=> 'Rp. '.$this->format_money($base,$rs->fields['total_discount']),
				'VSISA' 	=> 'Rp. '.$this->format_money($base,$sisa),
				'HAPUS'		=> $hapus,
			));
			$tpl->parseConcatDynamic('row');
						
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTAL' => 'Rp. '.$this->format_money($base,$total),
		));
		
        //B:cv 061114
        if ($is_excel == 't')
        {
          $newtpl->assign('ONE',$tpl,'template');
          $newtpl->parseConcat();
          $newtpl->assign('ONE','</body></html>');
          $newtpl->parseConcat();
          $newtpl->echoParsedPage();
          exit;
        }
        //E:cv 061114
		$this->tpl =& $tpl;	
	}/*}}}*/
	
    function sub_laporan_plafon_pegawai_testajah($base)/*{{{*/
	{
		//$base->db->debug = true;
		$is_excel 	= $this->get_var('is_excel');
		$is_print 	= $this->get_var('is_print');
		//var_dump($is_print,$is_excel); die("CX");

		//B:cv 061114
        if($is_excel == 't')
        {
	
            $tpl= $base->_get_tpl('laporan_plafon_pegawaixl.html');
	    $tpl->defineDynamicBlock('row');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_plafon_pegawai.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            #$this->no_format_money = true;
		
        }
	else if ($is_print=='t'){
                $tpl= $base->_get_tpl('laporan_plafon_pegawaixl.html');
                }
        //E:cv 061114
		else{
			$tpl = $base->_get_tpl("laporan_plafon_pegawai.html");
			$tpl->defineDynamicBlock('row');
		}
		
		$caripegawai = $this->get_var('caripegawai');
		$caripasien = $this->get_var('caripasien');
		$carirm = $this->get_var('carirm');
		
		
		$mydate1 =$this->get_var('mydate1',date('01-m-Y'));
		$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
		
	
		$mytgl1 = explode("-",$mydate1);
		$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
		
		$mytgl2 = explode("-",$mydate2);
		$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];

		$mod = $this->get_var('mod');	

		$link_excel = explode('?',$_SERVER['REQUEST_URI']);
		$link_excelnya = $link_excel[1]."&is_excel=t";
		
		$tpl->assign(array(
			'MOD'			=> $mod,

			'TITLE'			=> $base->getLang('Laporan Transaksi Plafon Pegawai'),
			
			'EMPID'			=> $empid,
			
            'Pegawai'		=> $base->getLang('Pegawai'),						
            'Status'		=> $base->getLang('Status'),
			'Plafon'		=> $base->getLang('Plafon'),
			'Periode'		=> $base->getLang('Periode'),
			'Hubungan'		=> $base->getLang('Hubungan'),
			'NamaPegawai'	=> $base->getLang('Nama Pegawai'),
            'RM'			=> $base->getLang('RM'),
            'NamaPasien'	=> $base->getLang('Nama Pasien'),
			
			'MYDATE1'		=> $mydate1,
			'MYDATE2'		=> $mydate2,
			'VCARIPEGAWAI'	=> $caripegawai,
			'VCARIPASIEN'	=> $caripasien,
			'VCARIRM'		=> $carirm,
			
            'TGL'			=> $base->getLang('Tgl. Reg.'),
			'BILL'			=> $base->getLang('No Bill'),
            'TAGIHAN'		=> $base->getLang('Tagihan'),
            'SISA'			=> $base->getLang('Sisa'),
			
			'SID'			=> MYSID,
			'LINK_EXCEL' => $link_excelnya,
		));
	
		if($caripegawai!='')
		{
			$sql_where .= " LOWER(f.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
			$sql_where2 .= " LOWER(g.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
			$sql_where3 .= " LOWER(c.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
		}
		
		if($caripasien!='')
		{
			$sql_where .= " LOWER(d.name_real) LIKE '%".strtolower($caripasien)."%' AND ";
			$sql_where2 .= " LOWER(f.name_real) LIKE '%".strtolower($caripasien)."%' AND ";
			$sql_where3 .= " LOWER(c.name_real) LIKE '%".strtolower($caripegawai)."%' AND ";
		}
		
		if($carirm!='')
		{
			$carirm = str_replace(" ","",$carirm);
			$carirm = str_replace("-","",$carirm);
			$carirm = str_replace("/","",$carirm);
			
			$sql_where .= " b.pid = ".(float)$carirm." AND ";
			$sql_where2 .= " c.pid = ".(float)$carirm." AND ";
		}			
		
		$sql = " -- transaksi penjamin biasa
				(SELECT to_char(b.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.total_discount, b.pid, d.name_real as pasien, c.hubungan, a.bpid,
						f.name_real as pegawai, '' as kodegl, 0 as gltid
				FROM bill_patient a,
					 regpatient b,
					 emp_relation c,
					 person d,
					 emp e,
					 person f
				WHERE a.regpid = b.regpid AND 
					  b.pid = c.pid AND
					  b.pid = d.pid AND
					  c.empid = e.empid AND 
					  e.pid = f.pid AND
					  b.ifirm_id IN (SELECT ifirm_id FROM insurance_firm WHERE is_penjamin_karyawan_rs IS TRUE) AND
					  ".$sql_where."
					  DATE(b.reg_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."' AND
					  a.total_discount <> 0
				ORDER BY b.reg_date)
				
				UNION ALL
				
				-- dijamin sejumlah uang
				(SELECT to_char(c.reg_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, a.amount as total_discount, c.pid, f.name_real as pasien, e.hubungan,b.bpid,
						g.name_real as pegawai, '' as kodegl, 0 as gltid
				FROM bill_patient_payment a,
					 bill_patient b,
					 regpatient c,
					 insurance_firm d,
					 emp_relation e,
					 person f,
					 emp h,
					 person g
				WHERE a.bpid = b.bpid AND
					  c.pid = f.pid AND
					  b.regpid = c.regpid AND
					  e.empid = h.empid AND
					  h.pid = g.pid AND
					  a.assurance_id = d.ifirm_id AND
					  d.is_penjamin_karyawan_rs IS TRUE AND
					  c.pid = e.pid AND
					  ".$sql_where2."
					  DATE(a.pay_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."' AND
					  a.pay_type IN (3)
				ORDER BY a.pay_date)
				UNION ALL
				
				-- reimbusement
				(SELECT to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS') as reg_date, SUM(a.debet) as total_discount, NULL as pid, c.name_real as pasien, 'Sendiri' as hubungan, 
						0 as bpid, c.name_real as pegawai,format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid) as kodegl, a.gltid
				FROM gl_transdetail a,
					 emp b,
					 person c,
					 gl_transtype d,
					 gl_trans e
				WHERE a.gttid = 70 AND
					  a.reff_id = b.empid AND
					  a.gttid = d.gttid AND
					  a.gltid = e.gltid AND
					  b.pid = c.pid AND
					  ".$sql_where3."
					  DATE(a.trans_date) BETWEEN '".$mytgl1."' AND '".$mytgl2."'
				GROUP BY a.trans_date,to_char(a.trans_date,'DD-MON-YYYY HH24:MI:SS'), b.pid, pasien, hubungan, bpid, pegawai, format_glcode(a.trans_date,d.prefix_code,e.form_id,a.gltid), a.gltid
				ORDER BY a.trans_date)";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9" align="center">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$total = 0;

		while(!$rs->EOF)
		{					
			$total = $total + $rs->fields['total_discount'];
			
			if($rs->fields['gltid'] > 0)
				$hapus = '<a onclick="if(confirm(\'Hapus data ini ?\')) { return true; } else { return false; }" href="?mod=plafon&cmd=del_reimbursement&gltid='.$rs->fields['gltid'].'&'.MYSID.'">[Hapus]</a>';
			else
				$hapus = "";
			
			$tpl->assignDynamic('row',array(
				'VNO' 		=> $no++,
				'VTGL' 		=> $rs->fields['reg_date'],
				'VRM' 		=> ($rs->fields['pid']=='') ? 'Reimbusement' : $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN' 	=> $rs->fields['pasien'],
				'VHUBUNGAN'	=> $rs->fields['hubungan'],
				'VPEGAWAI'	=> $rs->fields['pegawai'],
				'VBILL' 	=> ($rs->fields['bpid']==0) ? $rs->fields['kodegl'] : $this->get_bill_number($base,$rs->fields['bpid']),
				'VTAGIHAN' 	=> 'Rp. '.$this->format_money($base,$rs->fields['total_discount']),
				'VSISA' 	=> 'Rp. '.$this->format_money($base,$sisa),
				'HAPUS'		=> $hapus,
			));
			$tpl->parseConcatDynamic('row');
						
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTAL' => 'Rp. '.$this->format_money($base,$total),
		));
		
		//B:cv 061114
        if ($is_excel == 't')
        {
          $newtpl->assign('ONE',$tpl,'template');
          $newtpl->parseConcat();
          $newtpl->assign('ONE','</body></html>');
          $newtpl->parseConcat();
          $newtpl->echoParsedPage();
          exit;
        }
        //E:cv 061114

		$this->tpl =& $tpl;	
	}/*}}}*/
	
    function sub_reimbursement_plafon_pegawai($base)/*{{{*/
	{
	    $tpl= $base->_get_tpl('reimbursement_plafon_pegawai.html');
				
		$sql = "SELECT coacode||' '||coaname,coaid 
				FROM gl_coa a 
				WHERE a.allow_post='t' AND a.is_valid='t' AND a.default_account='B_ASSET_ACCT' AND coatid = 1";
		$rs = $base->dbquery($sql);
		$cmbbank = $rs->getMenu2('coaid',$coaid,true);
		
		$sql_cc = "SELECT dcccode||' - '||dccname as name,dccid FROM dept_cost_center ORDER BY dcccode";
		$rs = $base->dbquery($sql_cc);
		$cmbcostcenter = $rs->getMenu2('dccid',$dccid,true);
		
		$sql_cc = "SELECT coacode||' '||coaname,coaid 
					FROM gl_coa a 
					WHERE a.allow_post='t' AND a.is_valid='t' AND coatid = 5
					ORDER BY coacode";
		$rs = $base->dbquery($sql_cc);
		$cmbcost = $rs->getMenu2('coaid_cost',$coaid_cost,true);
		
		$tpl->assign(array(
				'TITLE' 			=> $base->getLang('Tambah Reimbursement Plafon Pegawai'),
				'Tanggal Transaksi' => $base->getLang('Tanggal Transaksi'),
				'Nama Pegawai'		=> $base->getLang('Nama Pegawai'),
				'Beban'				=> $base->getLang('Cost'),
				'Keterangan'		=> $base->getLang('Keterangan'),
				'Jumlah'			=> $base->getLang('Jumlah Reimbursement'),
				'Simpan'			=> $base->getLang('Simpan'),
				
				'DOCID'				=> '(new)',
				'TRANSDATE'			=> date('d-m-Y'),
				'CMBBANK'			=> $cmbbank,
				'CMBCOSTCENTER'		=> $cmbcostcenter,
				'CMBBEBAN'			=> $cmbcost,
				
				'SID'				=> MYSID
		));
		
		$this->tpl =& $tpl;	
	}/*}}}*/
	
    function sub_pilih_pegawai($base)/*{{{*/
    {
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('reimbursement_plafon_pilih_pegawai.html');
		$tpl->defineDynamicBlock('row');
						
		$carinama = $this->get_var('carinama');	
		
		$tpl->assign(array(
			'TITLE'     	=> $base->getlang('Pilih Pegawai'),
			'VCARINAMA'		=> $carinama,
			'Pegawai'		=> $base->getlang('Pegawai'),
		));
		
		if($carinama=='')
			$srcsql = " AND 1=2 ";
					
		if($carinama != '')
			$srcsql .= " AND LOWER(name_real) LIKE '%".strtolower($carinama)."%' ";
		
		$sql = "SELECT a.name_real, b.empid
				  FROM person a, emp b 
				  WHERE a.pid < 0 AND 
				  		a.pid = b.pid AND
						b.is_discharged IS NOT TRUE
						".$srcsql."
				  ORDER BY name_real";
		$rs = $base->dbquery($sql);		
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
			  	'VEMPID'  		=> $rs->fields['empid'],
			  	'VNAMA'  		=> $rs->fields['name_real'],
				'VSISAPLAFON'	=> $this->format_money($base,$base->dbgetone("SELECT get_sisa_plafon(".$rs->fields['empid'].")")),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
    function sub_act_reimbursement_plafon_pegawai($base)/*{{{*/
	{
		//$base->db->debug = true;
		
		$base->db->beginTrans();
		
		$rec = array();
		
		// gl_trans
		$gltid = $base->dbgetone(" SELECT NEXTVAL('gl_trans_gltid_seq')");
		
		$rec['gltid'] = $gltid;
		$rec['gttid'] = 70;
		$rec['trans_date'] = $this->get_var('trans_date');
		$rec['description'] = 'Reimbursement #'.$this->get_var('empid').' EMP:'.$this->get_var('pegawai');
		$rec['glstatus'] = 4;
		$rec['gcid'] = 1;
		$rec['curr_rate'] = 1;
		$rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['modify_id'] = $_SESSION['userdata']->pid;		
		$rec['reff_id'] = $this->get_var('empid');
		$rec['recurring_note'] = $this->get_var('description');
		$rec['dccid'] = $this->get_var('dccid');
				
		$sql = "SELECT * FROM gl_trans WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql_gl_trans = $base->db->getInsertSql($rs, $rec);
		$ok  = $base->dbQuery($sql_gl_trans);
		
		// debet (beban)
		$rec = array();
		$rec['gltid'] = $gltid;
		$rec['gttid'] = 70;
		$rec['trans_date'] = $this->get_var('trans_date');
		$rec['detailnote'] = 'Reimbursement #'.$this->get_var('empid').' EMP:'.$this->get_var('pegawai');
		$rec['coaid'] = $this->get_var('coaid_cost');
		
		$rec['debet'] = $this->get_var('jumlah');
		$rec['credit'] = 0;
		$rec['debet_curr'] = $this->get_var('jumlah');
		$rec['credit_curr'] = 0;
		
		$rec['dccid'] = $this->get_var('dccid');
		$rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['modify_id'] = $_SESSION['userdata']->pid;		
		$rec['reff_id'] = $this->get_var('empid');
		$rec['log_data'] = $this->get_var('description');
		
		$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql_debet = $base->db->getInsertSql($rs, $rec);
		$ok  = $base->dbQuery($sql_debet);
		
		// credit (bank)		
		$rec = array();
		$rec['gltid'] = $gltid;
		$rec['gttid'] = 70;
		$rec['trans_date'] = $this->get_var('trans_date');
		$rec['detailnote'] = 'Reimbursement #'.$this->get_var('empid').' EMP:'.$this->get_var('pegawai');
		$rec['coaid'] = $this->get_var('coaid');
		
		$rec['debet'] = 0;
		$rec['credit'] = $this->get_var('jumlah');
		$rec['debet_curr'] = 0;
		$rec['credit_curr'] = $this->get_var('jumlah');
		
		$rec['dccid'] = $this->get_var('dccid');
		$rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['modify_id'] = $_SESSION['userdata']->pid;		
		$rec['reff_id'] = $this->get_var('empid');
		$rec['log_data'] = $this->get_var('description');
		
		$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql_credit = $base->db->getInsertSql($rs, $rec);
		$ok  = $base->dbQuery($sql_credit);
		
		// langsung posted
       	$sql_posted  = "update gl_trans set is_posted=true where gltid= ".$gltid;
		$ok  = $base->dbQuery($sql_posted);
		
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
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();
			$error_msg = 'Data GAGAL disimpan.';
		}
		
		die("<script>alert('".$error_msg."'); window.location.replace('?mod=plafon&cmd=reimbursement_plafon_pegawai&".MYSID."');</script>");
	}/*}}}*/
	
    function sub_del_reimbursement($base)/*{{{*/
	{
		$sql_del = "SELECT reverse_journal_by_gltid(".$this->get_var('gltid').")";
		
		$ok  = $base->dbQuery($sql_del);
		
		if($ok)
			$error_msg = 'Data telah dihapus.';
		else
			$error_msg = 'Data GAGAL dihapus.';
		
		die("<script>alert('".$error_msg."'); window.location.replace('?mod=plafon&cmd=laporan_plafon_pegawai&".MYSID."');</script>");
		
    }/*}}}*/  
}
?>

