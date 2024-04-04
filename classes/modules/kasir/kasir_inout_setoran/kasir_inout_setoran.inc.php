<?php
loadClass('dateparse');

/**
 * @add class by zuly
 */
class kasir_inout_setoran extends kasir
{
	// {{{ Properties

    var $tpl = null;

    var $modname = 'Kasir';

    var $errmsg = '';

	var $nextRowMax = 40;

    function kasir_inout_setoran(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.kasir_inout_setoran: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.kasir_inout_setoran: no submenu '$submenu' function");
        }

        return $this;
    }

    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_list_inout_kasir($base);
        }
    }

    	function sub_list_inout_kasir($base)
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('list_pengeluaran_kasir.html');
		$kasir_id = $this->get_var('kasir_id');
		$status = $this->get_var('status');
		$tipe = $this->get_var('tipe');
		$stanggal_order = $this->get_var('stanggal_order',date('d-m-Y'));
		$etanggal_order = $this->get_var('etanggal_order',date('d-m-Y'));
		$tpl->defineDynamicBlock('row');
		
		
		if($kasir_id != '')
			$addsql.=" AND a.reff_id=".$kasir_id." ";
		
		if($status==0)
		{
			$addsql2=" ";
		}
		else if($status == 1)
		{
			$addsql2=" AND a.is_posted IS NOT TRUE ";
		}
		else if($status == 2)
		{
			$addsql2=" AND a.is_posted='t' ";
		}

		if ($tipe) {
			$addsql.=" AND c.inout='".$tipe."'";
		}
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 0) GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vlistkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$sql_stat = "SELECT 'ALL' as ket,0 as id UNION ALL SELECT 'Belum Dibayar' as ket,1 as id UNION ALL SELECT 'Sudah Dibayar' as ket,2 as id";
		$rs_stat = $base->dbQuery($sql_stat);
		$vliststatus = $rs_stat->getMenu2('status', $status, false, false, 0, 'class="box" id="status"');
		
		$sql = "SELECT a.reff_id,a.gltid,get_name(a.reff_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time
				--,CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END as total 
				,ROUND(SUM(CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END)/2) as total,(CASE WHEN c.inout = 't' THEN 'PEMASUKAN' ELSE 'PENGELUARAN' END) as tipe
				FROM gl_trans a 
				LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid) 
				LEFT JOIN transaksi_kasir c ON (c.gltid = a.gltid)
				WHERE a.gttid=68 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal_order."') AND DATE('".$etanggal_order."') $addsql $addsql2 
				GROUP BY a.reff_id,a.gltid,a.is_posted,a.create_time,c.inout";

		$sql_old = "SELECT a.reff_id,a.gltid,get_name(a.reff_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END as total FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.coaid=(SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) WHERE a.gttid=68 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal_order."') AND DATE('".$etanggal_order."') $addsql $addsql2 ";
		$rs=$base->dbQuery($sql);
		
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
		
		if($rs->EOF)
		{ 
			$tpl->assign('row','<tr><td colspan="7" align="center"><i><b>No Data</b></i></td></tr>');
		}
		$no=1;
		while(!$rs->EOF)
		{
			if ($rs->fields['is_posted']!='t'){
				$btn_detail = '<button style="background:#FFC107 !important; color: black" class="btn btn-default" onclick=" window.location.replace(\'?mod=kasir_inout_setoran&cmd=tambah_transaksi&gltid='.$rs->fields['gltid'].'\');">Detail</button>';
				$img ='images/mark2.gif';
			}else{
				$img='images/mark4.gif';
				$btn_detail = '<button class="btn btn-default"  onclick=" window.location.replace(\'?mod=kasir_inout_setoran&cmd=tambah_transaksi&gltid='.$rs->fields['gltid'].'\');">Detail</button>';
			}

			$btn_print = '<button class="btn btn-default" onclick="NewWindow(\'print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash_report&print=yes&tgl1='.$stanggal_order.'&tgl2='.$etanggal_order.'&glstatus=-1&pcbid=24&pccid=-2&gltid='.$rs->fields['gltid'].'&'.MYSID.'\', \'print_detail\', \'800\', \'600\', \'yes\');return false;">CETAK</button>';

			$btn_kwitansi = '<button class="btn btn-default" onclick="NewWindow(\'printnew.php?mod=petty_cash_noheader&kasir=t&__submenu=1&cmd=print_voucher_petty_cash2&print=yes&bpbid=0&gltid='.$rs->fields['gltid'].'&pcbid=24&'.MYSID.'\', \'print_detail\', \'800\', \'600\', \'yes\');return false;">KWITANSI</button>';
			
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VTanggal_trans'	=> $rs->fields['create_time'],
				'VPetugas'			=> $rs->fields['nama_user'],
				'VTarif'			=> $rs->fields['total'],
				'VTIPE'				=> $rs->fields['tipe'],
				'VStatus'			=> ($rs->fields['is_posted']!='t')?'Belum Dibayar':'Sudah Dibayar',
				'VFungsi'			=> $btn_detail,
				'VPrint' 			=> $btn_print,
				'VKwintansi'		=> $btn_kwitansi
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}

		$rst = $base->dbQuery("SELECT 'PEMASUKAN','t' UNION ALL SELECT 'PENGELUARAN','f'");
		$CBTIPE = $rst->getMenu2('tipe', $tipe, true, false, 0, 'class="box" id="tipe"');
		
		$tpl->Assign(array(
			'TITLE'		=> strtoupper($base->getLang('Laporan Pemasukan dan Pengeluaran Kasir')),
			'Kasir'		=> $base->getLang('Petugas Kasir'),
			'Status'	=> $base->getLang('Status'),
			'Tanggal'	=> $base->getLang('Tanggal Transaksi'),
			'ADD'		=> $base->getLang('Tambah'),
			'No'		=> $base->getLang('No'),
			'Petugas'	=> $base->getLang('Petugas Kasir'),
				'Tarif'		=> $base->getLang('Jumlah'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'SD'		=> $base->getLang('s/d'),
			//sql val
			'VListKasir'			=> $vlistkasir,
			'VListStatus'			=> $vliststatus,
			'VSCARI_TANGGAL'		=> $stanggal_order,
			'VECARI_TANGGAL'		=> $etanggal_order,
			'CBTIPE'		=> $CBTIPE,
			'SID'			=> MYSID
		));
		$this->tpl = $tpl;
	}
	
	function sub_list_inout_kasir_29sep2020($base)
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('list_pengeluaran_kasir.html');
		$kasir_id = $this->get_var('kasir_id');
		$status = $this->get_var('status');
		$stanggal_order = $this->get_var('stanggal_order',date('d-m-Y'));
		$etanggal_order = $this->get_var('etanggal_order',date('d-m-Y'));
		$tpl->defineDynamicBlock('row');
		
		
		if($kasir_id != '')
			$addsql=" AND a.reff_id=".$kasir_id." ";
		
		if($status==0)
		{
			$addsql2=" ";
		}
		else if($status == 1)
		{
			$addsql2=" AND a.is_posted IS NOT TRUE ";
		}
		else if($status == 2)
		{
			$addsql2=" AND a.is_posted='t' ";
		}
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 0) GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vlistkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$sql_stat = "SELECT 'ALL' as ket,0 as id UNION ALL SELECT 'Belum Dibayar' as ket,1 as id UNION ALL SELECT 'Sudah Dibayar' as ket,2 as id";
		$rs_stat = $base->dbQuery($sql_stat);
		$vliststatus = $rs_stat->getMenu2('status', $status, false, false, 0, 'class="box" id="status"');
		
		$sql = "SELECT a.reff_id,a.gltid,get_name(a.reff_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END as total FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.coaid=(SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) WHERE a.gttid=68 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal_order."') AND DATE('".$etanggal_order."') $addsql $addsql2 ";
		$rs=$base->dbQuery($sql);
		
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
		
		if($rs->EOF)
		{ 
			$tpl->assign('row','<tr><td colspan="7" align="center"><i><b>No Data</b></i></td></tr>');
		}
		$no=1;
		while(!$rs->EOF)
		{
			if ($rs->fields['is_posted']!='t'){
				$img ='images/mark2.gif';
			}else{
				$img='images/mark4.gif';
			}
			
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VTanggal_trans'	=> $rs->fields['create_time'],
				'VPetugas'			=> $rs->fields['nama_user'],
				'VTarif'			=> $rs->fields['total'],
				'VStatus'			=> ($rs->fields['is_posted']!='t')?'Belum Dibayar':'Sudah Dibayar',
				'VFungsi'			=> '<img width="16" onclick=" window.location.replace(\'?mod=kasir_inout_setoran&cmd=tambah_transaksi&gltid='.$rs->fields['gltid'].'\');" src="'.$img.'">',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		$tpl->Assign(array(
			'TITLE'		=> strtoupper($base->getLang('Laporan Pemasukan dan Pengeluaran Kasir')),
			'Kasir'		=> $base->getLang('Petugas Kasir'),
			'Status'	=> $base->getLang('Status'),
			'Tanggal'	=> $base->getLang('Tanggal Transaksi'),
			'ADD'		=> $base->getLang('Tambah'),
			'No'		=> $base->getLang('No'),
			'Petugas'	=> $base->getLang('Petugas Kasir'),
				'Tarif'		=> $base->getLang('Jumlah'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'SD'		=> $base->getLang('s/d'),
			//sql val
			'VListKasir'			=> $vlistkasir,
			'VListStatus'			=> $vliststatus,
			'VSCARI_TANGGAL'		=> $stanggal_order,
			'VECARI_TANGGAL'		=> $etanggal_order,
			'SID'			=> MYSID
		));
		$this->tpl = $tpl;
	}
	
	function sub_list_inout_kasir_excel($base)
	{
		loadclass('PHPExcel');

		// Create new PHPExcel object
		$objPHPExcel = new PHPExcel();

		// Set document properties
		$objPHPExcel->getProperties()->setCreator("Maarten Balliauw")
									 ->setLastModifiedBy("Maarten Balliauw")
									 ->setTitle("Office 2007 XLSX Test Document")
									 ->setSubject("Office 2007 XLSX Test Document")
									 ->setDescription("Test document for Office 2007 XLSX, generated using PHP classes.")
									 ->setKeywords("office 2007 openxml php")
									 ->setCategory("Test result file");
		// Header
		$objPHPExcel->setActiveSheetIndex(0)
					->setCellValue('A1', 'No')
					->setCellValue('B1', 'Tanggal Transaksi')
					->setCellValue('C1', 'Tipe Transaksi')
					->setCellValue('D1', 'Petugas Kasir')
					->setCellValue('E1', 'Jumlah(Rp.)')
					->setCellValue('F1', 'Status');
		
		$kasir_id = $this->get_var('kasir_id');
		$status = $this->get_var('status');
		$tipe = $this->get_var('tipe');
		$stanggal = $this->get_var('stanggal',date('d-m-Y'));
		$etanggal = $this->get_var('etanggal',date('d-m-Y'));
		
		if($kasir_id != '')
			$addsql.=" AND a.reff_id=".$kasir_id." ";
		
		if($status==0)
		{
			$addsql2=" ";
		}
		else if($status == 1)
		{
			$addsql2=" AND a.is_posted IS NOT TRUE ";
		}
		else if($status == 2)
		{
			$addsql2=" AND a.is_posted='t' ";
		}

		if ($tipe) {
			$addsql.=" AND c.inout='".$tipe."'";
		}

		$sql = "SELECT a.reff_id,a.gltid,get_name(a.reff_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time
				--,CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END as total
				,ROUND(SUM(CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END)/2) as total,(CASE WHEN c.inout = 't' THEN 'PEMASUKAN' ELSE 'PENGELUARAN' END) as tipe
				FROM gl_trans a 
				LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid) 
				LEFT JOIN transaksi_kasir c ON (c.gltid = a.gltid)
				WHERE a.gttid=68 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal."') AND DATE('".$etanggal."') $addsql $addsql2
				GROUP BY a.reff_id,a.gltid,a.is_posted,a.create_time,c.inout";
		
		$sql_old = "SELECT a.reff_id,a.gltid,get_name(a.reff_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,CASE WHEN b.debet > 1 THEN b.debet ELSE b.credit END as total FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.coaid=(SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) WHERE a.gttid=68 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal."') AND DATE('".$etanggal."') $addsql $addsql2 ";
		$rs=$base->dbQuery($sql);
		
		$no=1;
		$row=2;
		while(!$rs->EOF)
		{
				$objPHPExcel->setActiveSheetIndex(0)
					->setCellValue('A'.$row, $no)
					->setCellValue('B'.$row, $rs->fields['create_time'])
					->setCellValue('C'.$row, $rs->fields['tipe'])
					->setCellValue('D'.$row, $rs->fields['nama_user'])
					->setCellValue('E'.$row, $rs->fields['total'])
					->setCellValue('F'.$row, ($rs->fields['is_posted']!='t')?'Belum Dibayar':'Sudah Dibayar');
				
				$no++;
				$row++;
				$rs->MoveNext();
		}
		
		$objPHPExcel->getActiveSheet()->setTitle('Simple');


		// Set active sheet index to the first sheet, so Excel opens this as the first sheet
		$objPHPExcel->setActiveSheetIndex(0);

		$name_file = 'pemasukan_pengeluaran_kasir';
		
		// Redirect output to a client’s web browser (Excel5)
		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$name_file.'.xls"');
		header('Cache-Control: max-age=0');

		$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
		$objWriter->save('php://output');
		exit;
	}

	function sub_tambah_transaksi($base)
	{
		//if($this->S['userdata']->pid==1)$base->db->debug=true;
		$gltid = $this->get_var('gltid');
		$tgl = $this->get_var('tgl',date('d-m-Y'));

		if($gltid == '')
		{
			$trans_date = date('d-m-Y');
			$coaid= '';
			$kasir_id = '';
			$amount ='';
			$desc = '';
			$vmode = 'save';
			$trans = $base->getLang('Simpan Transaksi');
			$type_b = 'hidden';
			$img_glcode = '';
			$dis_p = '';
			$cek1 = '';
			$cek2 = '';
			$cektype1 = 'checked="checked"';
			$cektype2 = '';
			$cektype3 = '';
			$cektype11 = 'checked="checked"';
			$cektype12 = '';
			$cektype13 = '';
			$nokartu = '';
			$authnum = '';
			$batch_num = '';
			$ccbank = '';
			$coaid_transfer = '';
			$transfer_from = '';
			$account_no = '';
			$an = '';
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=68 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';

			$sql_cek = "SELECT * FROM transaksi_kasir WHERE gltid = {$gltid}";
			$rs_cek = $base->dbQuery($sql_cek);
			if($rs_cek->EOF)$addsqq = " AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')";
			else{
				if($rs_cek->fields['inout'] == 't') $addsqq = " AND b.debet > 0";
				elseif($rs_cek->fields['inout'] == 'f') $addsqq = " AND b.credit > 0";
				$cektype1 = $rs_cek->fields['tipe'] == 'cash' ? 'checked="checked"' : '';
				$cektype2 = $rs_cek->fields['tipe'] == 'cc' ? 'checked="checked"' : '';
				$cektype3 = $rs_cek->fields['tipe'] == 'transfer' ? 'checked="checked"' : '';
				if($rs_cek->fields['tipe'] == 'cc'){
					$cektype11 = ($rs_cek->fields['cc_status'] == 1) ? 'checked="checked"' : '';
					$cektype12 = ($rs_cek->fields['cc_status'] == 2) ? 'checked="checked"' : '';
					$cektype13 = ($rs_cek->fields['cc_status'] == 3) ? 'checked="checked"' : '';
					$nokartu = $rs_cek->fields['cc_number'];
					$authnum = $rs_cek->fields['auth_num'];
					$batch_num = $rs_cek->fields['batch_num'];
					$ccbank = $rs_cek->fields['cc_id'];
				}elseif($rs_cek->fields['tipe'] == 'transfer'){
					$coaid_transfer = $base->dbGetOne("SELECT coaid FROM gl_transdetail WHERE gltid = ".$gltid." AND debet > 0 ");
					$transfer_from = $rs_cek->fields['transfer_from'];
					$account_no = $rs_cek->fields['account_no'];
					$an = $rs_cek->fields['an'];
				}
			}

			//$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,b.credit,a.description FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) WHERE a.gltid = {$gltid}";
			$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,b.credit,a.description FROM gl_trans a
			LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid {$addsqq})
			WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= ($rs->fields['debet'] > 1)?$base->dbGetOne("SELECT coaid FROM gl_transdetail WHERE credit > 1 AND gltid = {$gltid}") : $base->dbGetOne("SELECT coaid FROM gl_transdetail WHERE debet > 1 AND gltid = {$gltid}");
				$amount = ($rs->fields['debet'] > 1)?$rs->fields['debet']:$rs->fields['credit'];
				$desc = $rs->fields['description'];
				$cek1 = ($rs->fields['debet'] > 1)?'checked':'';
				$cek2 = ($rs->fields['credit'] > 1)?'checked':'';;
				$rs->moveNext();
			}

			if($rs_cek->fields['is_done_settle_cc']=='t'){
				$dis_ca = 'none';
			}
			else{
				$dis_ca = '';
			}

			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			$img_glcode = ($is_posted=='t')?$img_glcode:'';
			$dis_c = '';
			$trans = $base->getLang('Approve Transaksi');
			$disable_form = ($is_posted=='t')?'disabled="disabled"':'';
		}

		$tpl = $base->_get_tpl('kasir_tambah_transaksi.html');

		if($this->S['userdata']->pid!=1)
			$add = " AND b.pid =".$this->S['userdata']->pid;
		else
			$add = "";

		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid ".$add.") GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id" '.$disable_form.'');

		// $sql = "(SELECT a.coacode||' - '||a.coaname,a.coaid
  //       FROM gl_coa a, company0 b
  // 			WHERE b.is_bank=true and a.coaid=b.reffid AND a.coaid IN (4913,5596) ORDER BY coacode
		// )
		// UNION ALL
		// (SELECT
  //     c.coacode||' - '||c.coaname||' ['||gt.description||']' AS coa,c.coaid
  //       FROM petty_cash_charge gt
  //       LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
  //       WHERE pccid<>-1 AND pccid<>999999999
  //       ORDER BY coacode)
  // 			";

  // 		$sql = "
		// (SELECT
  //     c.coacode||' - '||c.coaname||' ['||gt.description||']' AS coa,c.coaid
  //       FROM petty_cash_charge gt
  //       LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
  //       WHERE pccid<>-1 AND pccid<>999999999
  //       ORDER BY coacode)
  // 			";

		// $sql = "SELECT a.coacode||' - '||a.coaname,a.coaid FROM gl_coa a
  // 		--WHERE (a.coacode LIKE '4%' OR a.coacode LIKE '5%' OR a.coacode LIKE '6%' OR a.coacode LIKE '7%' OR a.coacode LIKE '8%' OR a.coacode LIKE '9%')
  // 		ORDER BY a.coacode ASC";
		$sql = "(SELECT a.coacode||' - '||a.coaname as coa,a.coaid
        FROM gl_coa a, company0 b
  			WHERE b.is_bank=true and a.coaid=b.reffid AND a.coaid IN  (4913,5186) ORDER BY coacode
		)
		UNION ALL
		(SELECT
      --c.coacode||' - '||c.coaname||' [ '||gt.description||' ]' AS coa,c.coaid
               gt.description ||' - '|| c.coacode AS coa,c.coaid
        FROM petty_cash_charge gt
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE pccid<>-1 AND pccid<>999999999 AND gt.is_aktif = 't'
        ORDER BY gt.description)
  			";
		$r2b = $base->dbquery($sql);
		$v_coaid = $r2b->getMenu2('coaid', $coaid, true, false, 0, 'class="box" id="coaid" '.$disable_form.'');

		$sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa a WHERE a.allow_post='t' AND a.is_valid='t' AND a.default_account='B_ASSET_ACCT'";
	    $rs = $base->dbquery($sql);
	    $coa = $rs->getMenu2('coaid_bank',$coaid_bank,true,0,false);
	    $tpl->Assign('COA_BANK',$coa);
	    $sql2 = "SELECT (myconcats(a.ifirm_name,'')) AS nmfirm,a.ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='t' AND status_kontrak='t'";
		$rs2  = $base->dbquery($sql2);


		//$sq_coa = "SELECT coacode||' '||coaname, coaid FROM gl_coa WHERE coaid=4911";

		if($coaid){
			$coaids = $base->dbGetOne("SELECT a.coacode||' - '||a.coaname FROM gl_coa a
					WHERE a.coaid = $coaid
				ORDER BY a.coacode ASC");
		}else{
			$coaids = "";
		}

		$coacode_bank = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='bank_coaid_transfer'");
                if($coacode_bank =='')
                        $sq_transfer = "SELECT '',''";
                else
                $sq_transfer = "SELECT a.coacode || ' - ' || a.coaname, a.coaid FROM gl_coa a WHERE coaid IN (".$coacode_bank.")";



                $rb_transfer = $base->dbQuery($sq_transfer);
		$cbTransfer = $rb_transfer->getMenu2('coaid_transfer', $coaid_transfer, false, false, 'class="textbox"');

		$tpl->assign(array(
			'COAID'				=> $coaid,
			'COAIDS'			=> $coaids,
			'tgl'		=> $tgl,
			'Tipe Pembayaran'		=> $base->getLang('Tipe Pembayaran'),
		  'Jumlah'				=> $base->getLang('Jumlah'),
		  'Keterangan'			=> $base->getLang('Keterangan'),
		  'Simpan'				=> $base->getLang('simpan'),
		  'Kembali'				=> $base->getLang('kembali'),
		  'Tambah Uang Muka baru'=> $base->getLang('Tambah Uang Muka baru'),
		  'Kartu Kredit'		=> $base->getLang('Kartu Kredit'),
		  'CC'   => $rs2->getMenu2('cc_id',$ccbank,false,false,0, 'class="textbox"'),
			'Tipe Kartu'			=> $base->getLang('Tipe Kartu'),
		  'Nomor Kartu'			=> $base->getLang('No Kartu'),
		  'Origin'				=> $base->getLang('origin'),
		  'AUTH_NUM'			=> $base->getLang('Nomor Otorisasi'),
		  'BATCH_NUM'			=> $base->getLang('Nomor Batch'),
	      'SID'  => MYSID,
	      'NOREG' => $base->getLang('No. Registrasi'),
	      'REGDATE' => $base->getLang('Tgl. Registrasi'),
	      'TIPE_KUNJUNGAN'  => $base->getLang('Tipe Kunjungan'),
			'Transfer'				=>	$base->getLang('Transfer'),
			'Transfer To'			=>	$base->getLang('Transfer To'),
			'Transfer From'		=>	$base->getLang('Transfer From'),
			'Account No'			=>	$base->getLang('Account No'),
			'an'							=>	$base->getLang('an'),
			'cbTransfer'			=>	$cbTransfer,
			'TRANS_DATE' 	=> $trans_date,
			'VCOAID'		=> $v_coaid,
			'VKasir'		=> $vkasir,
			'VAmount'		=> $amount,
			'DESC'			=> $desc,
			'VMODE'			=> $vmode,
			'VGLTID'		=> $gltid,
			'SAVE_TRANS'	=> $trans,
			'TYPE_B'		=> $type_b,
			'VGL'			=> $img_glcode,
			'VDIS'			=> $dis_p,
			'VDIS2'			=> $dis_c,
			'VDIS3'			=> $dis_ca,
			'CHECKED1'		=> $cek1,
			'CHECKED2'		=> $cek2,
			'CHKTYPE1'		=> $cektype1,
			'CHKTYPE2'		=> $cektype2,
			'CHKTYPE3'		=> $cektype3,
			'CHKTYPE11'		=> $cektype11,
			'CHKTYPE12'		=> $cektype12,
			'CHKTYPE13'		=> $cektype13,
			'nokartu'				=> $nokartu,
			'authnum'				=> $authnum,
			'batch_num'				=> $batch_num ,
			'coaid_transfer'					=> $coaid_transfer,
			'vvtransfer_from'					=> $transfer_from,
			'vvaccount_no'					=> $account_no,
			'vvan'					=> $an,
			'DISABLED_FORM'	=> $disable_form,
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}
	
	function sub_tambah_transaksi_29sep2020($base)
	{
		$gltid = $this->get_var('gltid');
		
		if($gltid == '')
		{
			$trans_date = date('d-m-Y');
			$coaid= '';
			$kasir_id = '';
			$amount ='';
			$desc = '';
			$vmode = 'save';
			$trans = $base->getLang('Simpan Transaksi');
			$type_b = 'hidden';
			$img_glcode = '';
			$dis_p = '';
			$cek1 = '';
			$cek2 = '';
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=68 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,b.credit,a.description FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= ($rs->fields['debet'] > 1)?$base->dbGetOne("SELECT coaid FROM gl_transdetail WHERE credit > 1 AND gltid = {$gltid}") : $base->dbGetOne("SELECT coaid FROM gl_transdetail WHERE debet > 1 AND gltid = {$gltid}");
				$amount = ($rs->fields['debet'] > 1)?$rs->fields['debet']:$rs->fields['credit'];
				$desc = $rs->fields['description'];
				$cek1 = ($rs->fields['debet'] > 1)?'checked':'';
				$cek2 = ($rs->fields['credit'] > 1)?'checked':'';;
				$rs->moveNext();
			}
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			$img_glcode = ($is_posted=='t')?$img_glcode:'';
			$dis_c = '';
			$trans = $base->getLang('Approve Transaksi');
		}
		
		$tpl = $base->_get_tpl('kasir_tambah_transaksi.html');
		
		if($_SESSION['userdata']->pid!=1)
			$add = " AND b.pid =".$_SESSION['userdata']->pid;
		else
			$add = "";
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid ".$add.") GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$sql = "(SELECT a.coacode||' - '||a.coaname,a.coaid
        FROM gl_coa a, company0 b
  			WHERE b.is_bank=true and a.coaid=b.reffid AND a.coaid = 4913 ORDER BY coacode
		)
		UNION ALL
		(SELECT
      c.coacode||' - '||c.coaname AS coa,c.coaid
        FROM petty_cash_charge gt 
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE pccid<>-1 AND pccid<>999999999
        ORDER BY coacode) 
  			";
  
		$r2b = $base->dbquery($sql);	
		$v_coaid = $r2b->getMenu2('coaid', $coaid, true, false, 0, 'class="box" id="coaid" ');
		
		$tpl->assign(array(
			'TRANS_DATE' 	=> $trans_date,
			'VCOAID'		=> $v_coaid,
			'VKasir'		=> $vkasir,
			'VAmount'		=> $amount,
			'DESC'			=> $desc,
			'VMODE'			=> $vmode,
			'VGLTID'		=> $gltid,
			'SAVE_TRANS'	=> $trans,
			'TYPE_B'		=> $type_b,
			'VGL'			=> $img_glcode,
			'VDIS'			=> $dis_p,
			'VDIS2'			=> $dis_c,
			'CHECKED1'		=> $cek1,
			'CHECKED2'		=> $cek2,
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}

	function sub_act_transaksi_kasir($base)
	{
		// if($this->S['userdata']->pid==1)
		// $base->db->debug= true;
		$coaid = $this->get_var('coaid');
		$kasir_id = $this->get_var('kasir_id');
		$amount = $this->get_var('amount');
		$description = $this->get_var('description');
		$mode = $this->get_var('mode');
		$gltid = $this->get_var('gltid');
		$inout = $this->get_var('inout');
		$tipe = $this->get_var('tipe');
		$cc_status = $this->get_var('cc_status');
		$cc_number = $this->get_var('cc_number');
		$auth_num = $this->get_var('auth_num');
		$batch_num = $this->get_var('batch_num');
		$transfer_from = $this->get_var('transfer_from');
		$account_no = $this->get_var('account_no');
		$an = $this->get_var('an');
		$coaid_transfer = $this->get_var('coaid_transfer');
		$cc_id = $this->get_var('cc_id');
		$tgl = $this->get_var('tgl')." ".date('H:i:s');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		if(($mode == 'save') && ($gltid ==''))
		{
			//$gltid = $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')");

		// $sqli[] = "INSERT INTO gl_trans (description,gttid,reff_id,create_id,modify_id,create_time,modify_time,is_posted) VALUES ('".$description."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",now(),now(),'t')";
		$sqli[] = "INSERT INTO gl_trans (description,gttid,reff_id,trans_date,create_id,modify_id,create_time,modify_time,is_posted) VALUES ('".$description."',". 68 .",".$kasir_id.",'".$tgl."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'".$tgl."','".$tgl."','t')";

		//$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");
		if($tipe == 'transfer')
			$coa_kasir = $coaid_transfer;
		elseif($tipe == 'cc') {
			//$coa_kasir = 4318;//Piutang kartu kredit debet
			$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_CC_PAYMENT'");//Piutang kartu kredit debet
		} else
			$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");

		if($inout=='t')
		{
			$debet1 = 0;
			$credit1 = $amount;
			$coaid1 = $coaid;
			$ket1 = "Pemasukan Kasir Credit";
			$debet2 = $amount;
			$credit2 = 0;
			$coaid2 = $coa_kasir;
			$ket2 = "Pemasukan Kasir Debet";
			//$pplid = $base->dbGetOne("SELECT pplid from petty_cash_charge where coaid=".$coaid);
		}
		else if($inout=='f')
		{
			$debet1 = $amount;
			$credit1 = 0;
			$coaid1 = $coaid;
			$ket1 = "Pengeluaran Kasir Debet";
			$debet2 = 0;
			$credit2 = $amount;
			$coaid2 = $coa_kasir;
			$ket2 = "Pengeluaran Kasir Credit";
			//$pplid = $base->dbGetOne("SELECT pplid from petty_cash_charge where coaid=".$coaid);
		}


		// $sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet1.",".$credit1.",'".$ket1." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",now(),now(),". $coaid1 .")";
		if($pplid){
			$sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,trans_date,coaid,pplid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet1.",".$credit1.",'".$ket1." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'".$tgl."','".$tgl."','".$tgl."',". $coaid1 .",". $pplid .")";
		}
		else{
			$sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,trans_date,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet1.",".$credit1.",'".$ket1." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'".$tgl."','".$tgl."','".$tgl."',". $coaid1 .")";
		}

		// $sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet2.",".$credit2.",'".$ket2." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",now(),now(),". $coaid2 .")";
		$sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,trans_date,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet2.",".$credit2.",'".$ket2." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'".$tgl."','".$tgl."','".$tgl."',". $coaid2 .")";


		$reff_text['inout'] = $inout;
			 $reff_text['description'] = $this->get_var('description');
			 $reff_text['amount'] = $this->get_var('amount');
			 $reff_text['kasir_id'] = $kasir_id;
			 if($tipe == 'cash'){
			 	$reff_text['tipe'] = $tipe;
			 }
			 elseif($tipe == 'cc'){
			 	$reff_text['tipe'] = $tipe;
			 	$reff_text['cc_status'] = $cc_status;
			 	$reff_text['cc_number'] = $cc_number;
			 	$reff_text['auth_num'] = $auth_num;
			 	$reff_text['batch_num'] = $batch_num;
				$reff_text['cc_id'] = $cc_id;
			 }
			 elseif($tipe == 'transfer'){
			 	$reff_text['tipe'] = $tipe;
			 	$reff_text['transfer_from'] = $transfer_from;
			 	$reff_text['account_no'] = $account_no;
			 	$reff_text['an'] = $an;
			 }
			 $rs = $base->dbQuery("SELECT * FROM transaksi_kasir WHERE 1=2");
			 $sqli[] = $base->db->getInsertSql($rs, $reff_text);

		}
		else if(($mode == 'cancel') && ($gltid !=''))
		{
			$sqli[] = "SELECT reverse_journal_by_gltid(".$gltid.")";
			$sqli[] = "DELETE FROM transaksi_kasir WHERE gltid = ".$gltid;
		}
		else
		{
			die("<script>alert('Transaction Refuse');history.back(-2);</script>");
		}

		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}

		if($gltid == '')
		{
			$gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gltid = CURRVAL('gl_trans_gltid_seq')");
		}

		if($ok){
			if($mode == 'save')
				$base->dbQuery("UPDATE transaksi_kasir SET gltid = ".$gltid." WHERE kasir_id = ".$kasir_id." AND gltid IS NULL");
		}

		/*********************** DEBUG ***********************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		/*********************** DEBUG ***********************/

		if($ok)
		{
			$base->db->commitTrans();
		}

		$base->kcfg['soft_error'] = false;

		die('<script>window.location.replace("?mod=kasir_inout_setoran&'.MYSID.'");</script>');
		/*
		if($mode == 'cancel')
		{
			die('<script>window.location.replace("?mod=kasir_inout_setoran&'.MYSID.'");</script>');
		}
		else
		{
			die('<script>window.location.replace("?mod=kasir_inout_setoran&cmd=tambah_transaksi&gltid='.$gltid.'&'.MYSID.'");</script>');
		}
		*/
	}
	
	function sub_act_transaksi_kasir_29sep2020($base)
	{
		//$base->db->debug= true;
		$coaid = $this->get_var('coaid');
		$kasir_id = $this->get_var('kasir_id');
		$amount = $this->get_var('amount');
		$description = $this->get_var('description');
		$mode = $this->get_var('mode');
		$gltid = $this->get_var('gltid');
		$inout = $this->get_var('inout');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans(); 
		
		if(($mode == 'save') && ($gltid ==''))
		{
			//$gltid = $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')");
		
		$sqli[] = "INSERT INTO gl_trans (description,gttid,reff_id,create_id,modify_id,create_time,modify_time,is_posted) VALUES ('".$description."',". 68 .",".$kasir_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),'t')";
		
		$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");
		
		if($inout=='t')
		{
			$debet1 = 0;
			$credit1 = $amount;
			$coaid1 = $coaid;
			$ket1 = "Pemasukan Kasir Credit";
			$debet2 = $amount;
			$credit2 = 0;
			$coaid2 = $coa_kasir;
			$ket2 = "Pemasukan Kasir Debet";
		}
		else if($inout=='f')
		{
			$debet1 = $amount;
			$credit1 = 0;
			$coaid1 = $coaid;
			$ket1 = "Pengeluaran Kasir Debet";
			$debet2 = 0;
			$credit2 = $amount;
			$coaid2 = $coa_kasir;
			$ket2 = "Pengeluaran Kasir Credit";
		}
		
		
		$sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet1.",".$credit1.",'".$ket1." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coaid1 .")";
		
		
		
		$sqli[] = "INSERT INTO gl_transdetail (gltid,debet,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid) VALUES (CURRVAL('gl_trans_gltid_seq'),".$debet2.",".$credit2.",'".$ket2." ".$this->_get_doctor_name($base,$kasir_id)."',". 68 .",".$kasir_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coaid2 .")";
		}
		else if(($mode == 'cancel') && ($gltid !=''))
		{
			$sqli[] = "SELECT reverse_journal_by_gltid(".$gltid.")";
		}
		else
		{
			die("<script>alert('Transaction Refuse');history.back(-2);</script>");
		}
		
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		if($gltid == '')
		{
			$gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gltid = CURRVAL('gl_trans_gltid_seq')");
		}
		
		/*********************** DEBUG ***********************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		/*********************** DEBUG ***********************/
		
		if($ok)
		{
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = false;
		
		die('<script>window.location.replace("?mod=kasir_inout_setoran&'.MYSID.'");</script>');
		/*
		if($mode == 'cancel')
		{
			die('<script>window.location.replace("?mod=kasir_inout_setoran&'.MYSID.'");</script>');
		}
		else
		{
			die('<script>window.location.replace("?mod=kasir_inout_setoran&cmd=tambah_transaksi&gltid='.$gltid.'&'.MYSID.'");</script>');
		}
		*/
	}
	
	function sub_cek_uang_kasir($base)
	{
		$kasir_id = $this->get_var('kasir_id');
		$amount_kasir = $base->dbGetOne("SELECT (SELECT COALESCE(SUM(amount),0)::INTEGER FROM bill_patient_payment WHERE modify_id=".$kasir_id." AND date(modify_time) = date('".date('d-m-Y')."')) + (select COALESCE(sum(amount),0)::INTEGER FROM kasir_modal WHERE date(input_date) = date('".date('d-m-Y')."') AND kasir=".$kasir_id.") - (SELECT COALESCE(SUM(b.debet),0)::INTEGER FROM gl_trans a JOIN gl_transdetail b ON (a.gltid=b.gltid) WHERE a.gttid = 66 AND date(a.trans_date)= date('".date('d-m-Y')."') AND a.reff_id=".$kasir_id.") - (SELECT COALESCE(SUM(b.debet),0)::INTEGER FROM gl_trans a JOIN gl_transdetail b ON (a.gltid=b.gltid) WHERE a.gttid = 67 AND date(a.trans_date)= date('".date('d-m-Y')."') AND a.reff_id=".$kasir_id.") + (SELECT COALESCE(SUM(b.debet),0)::INTEGER FROM gl_trans a JOIN gl_transdetail b ON (a.gltid=b.gltid) WHERE a.gttid = 68 AND date(a.trans_date)= date('".date('d-m-Y')."') AND a.reff_id=".$kasir_id." AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT')) - (SELECT COALESCE(SUM(b.credit),0)::INTEGER FROM gl_trans a JOIN gl_transdetail b ON (a.gltid=b.gltid) WHERE a.gttid = 68 AND date(a.trans_date)= date('".date('d-m-Y')."') AND a.reff_id=".$kasir_id." AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'))");
		
		die($amount_kasir);
	}
}	
?>
