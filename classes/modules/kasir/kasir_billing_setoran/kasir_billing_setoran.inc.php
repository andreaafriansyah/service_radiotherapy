<?php
loadClass('dateparse');

/**
 * @add class by zuly
 */
class kasir_billing_setoran extends kasir
{
	// {{{ Properties

    var $tpl = null;

    var $modname = 'Kasir';

    var $errmsg = '';

	var $nextRowMax = 40;

    function kasir_billing_setoran(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.kasir_billing_setoran: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.kasir_billing_setoran: no submenu '$submenu' function");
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
            return $this->sub_list_setoran_kasir($base);
        }
    }
	
	function sub_list_setoran_kasir($base)
	{
//		if($this->S['userdata']->pid==1)$base->db->debug=true;
		$tpl = $base->_get_tpl('list_setoran_kasir.html');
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
		
		$sql = "SELECT a.reff_id,a.gltid,get_name(a.create_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,b.debet as total,a.reff_name,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE  a.other_code='SETORAN_KASIR' AND a.gttid=67 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal_order."') AND DATE('".$etanggal_order."') $addsql $addsql2 ";
		$rs=$base->dbQuery($sql);

		$sum = $base->dbGetOne("SELECT SUM(a.total) FROM (".$sql.") a");
		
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
			$tpl->assign('row','<tr><td colspan="8" align="center"><i><b>No Data</b></i></td></tr>');
		}
		$no=1;
		$total_all = 0;
		while(!$rs->EOF)
		{
			if ($rs->fields['is_posted']!='t'){
				$img ='images/mark2.gif';
			}else{
				$img='images/mark4.gif';
			}

			if($rs->fields['recurring_note'] != '')
			{
				//$data_kasir = @unserialize($rs->fields['recurring_note']);
				$data_kasir = explode(",",$rs->fields['recurring_note']);

				if(is_array($data_kasir))
				{
					$kasir="";
					$j=0;
					if($data_kasir != "")
					{
						foreach($data_kasir as $k => $v)
						{
							if($j != 0) $kasir .=",";
							$kasir .= $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$v);
							$j++;
						}
					}
				}
				else
				{
					$kasir = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['recurring_note']);
				}
			}
			else
			{
				$data_kasir='';
			}
			
			$fungsi  = "";
			$fungsi .= '<img width="16" onclick=" window.location.replace(\'?mod=kasir_billing_setoran&cmd=tambah_setoran&gltid='.$rs->fields['gltid'].'\');" src="'.$img.'" style="cursor:pointer;" >&nbsp;&nbsp;';
			$fungsi .= "<img src='images/icon/tb_print.png' onclick=\"NewWindow('print.php?mod=kasir_billing_setoran_noheader&cmd=print_voucher_setoran_kasir&gltid={$rs->fields['gltid']}&".MYSID."','print_setoran_kasir','800','600','yes');return false;\" style=\"cursor:pointer;\">";
			
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VTanggal_trans'	=> $rs->fields['create_time'],
				'VPenanggungjawab'	=> $rs->fields['nama_user'],
				'VPetugas'			=> $kasir,
				'VApproved'			=> ($rs->fields['reff_name'] != '')?$base->dbGetOne("SELECT name_real FROM person WHERE pid=".intval($rs->fields['reff_name'])):'',
				'VTarif'			=> number_format($rs->fields['total'],2,",","."),
				'VStatus'			=> ($rs->fields['is_posted']!='t')?'Tobe Approved':'Approved',
				'VFungsi'			=> $fungsi,
			));
			$total_all += $rs->fields['total'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		$tpl->Assign(array(
			'TITLE'		=> $base->getLang('Laporan Setoran Kasir'),
			'Kasir'		=> $base->getLang('Penanggung Jawab'),
			'Status'	=> $base->getLang('Status'),
			'Tanggal'	=> $base->getLang('Tanggal Transaksi'),
			'ADD'		=> $base->getLang('Tambah'),
			'No'		=> $base->getLang('No'),
			'Approved'	=> $base->getLang('Disetujui Oleh'),
			'Petugas'	=> $base->getLang('Petugas Kasir'),
			'Tarif'		=> $base->getLang('Jumlah'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'SD'		=> $base->getLang('s/d'),
			'Penanggungjawab' => $base->getLang('Penanggung Jawab'),
			//sql val
			'VListKasir'			=> $vlistkasir,
			'VListStatus'			=> $vliststatus,
			'VSCARI_TANGGAL'		=> $stanggal_order,
			'VECARI_TANGGAL'		=> $etanggal_order,
			'VTOTAL'				=> "Rp. ".number_format($total_all,2,',','.'),
			'VTOTAL_2'				=> "Rp. ".number_format($sum,2,',','.'),
			'SID'			=> MYSID
		));
		$this->tpl = $tpl;
	}
	
	
	function sub_list_setoran_kasir_excel($base)
	{
		$kasir_id = $this->get_var('kasir_id');
		$status = $this->get_var('status');
		$stanggal = $this->get_var('stanggal',date('d-m-Y'));
		$etanggal = $this->get_var('etanggal',date('d-m-Y'));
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
					->setCellValue('C1', 'Penanggung Jawab')
					->setCellValue('D1', 'Petugas Kasir')
					->setCellValue('E1', 'Jumlah (Rp.)')
					->setCellValue('F1', 'Status')
					->setCellValue('G1', 'Di Approve Oleh');
		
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
		
		$sql = "SELECT a.reff_id,a.gltid,get_name(a.create_id) as nama_user,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,b.debet as total,a.reff_name,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE  a.other_code='SETORAN_KASIR' AND a.gttid=67 AND DATE(a.trans_date) BETWEEN DATE('".$stanggal."') AND DATE('".$etanggal."') $addsql $addsql2 ";
		$rs=$base->dbQuery($sql);
		
		$no=1;
		$row=2;
		while(!$rs->EOF)
		{
				if($rs->fields['recurring_note'] != '')
				{
					$data_kasir = @unserialize($rs->fields['recurring_note']);
					$kasir="";
					$j=0;
					if($data_kasir != "")
					{
						foreach($data_kasir as $k => $v)
						{
							if($j != 0) $kasir .=",";
							$kasir .= $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$v);
							$j++;
						}
					}
				}
				else
				{
					$data_kasir='';
				}
				
				$approved_by = '';
				if($rs->fields['reff_name'] != '')
					$approved_by = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".intval($rs->fields['reff_name']));
				
				$objPHPExcel->setActiveSheetIndex(0)
					->setCellValue('A'.$row, $no)
					->setCellValue('B'.$row, $rs->fields['create_time'])
					->setCellValue('C'.$row, $rs->fields['nama_user'])
					->setCellValue('D'.$row, $kasir)
					->setCellValue('E'.$row, $rs->fields['total'])
					->setCellValue('F'.$row, ($rs->fields['is_posted']!='t')?'Belum Dibayar':'Sudah Dibayar')
					->setCellValue('G'.$row, $approved_by);
				
				$no++;
				$row++;
				$rs->MoveNext();
		}
		
		$objPHPExcel->getActiveSheet()->setTitle('Simple');


		// Set active sheet index to the first sheet, so Excel opens this as the first sheet
		$objPHPExcel->setActiveSheetIndex(0);

		$name_file = 'list_setoran_kasir';
		
		// Redirect output to a client’s web browser (Excel5)
		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$name_file.'.xls"');
		header('Cache-Control: max-age=0');

		$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
		$objWriter->save('php://output');
		exit;
	}

	
	function sub_tambah_setoran_new($base)
	{
		$gltid = $this->get_var('gltid');
		$tgl = $this->get_var('tgl',date('d-m-Y'));
		$user = $_SESSION['userdata']->pid;
		
		if($gltid == '')
		{
			$trans_date = date('d-m-Y');

			$coaid_bank = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '111100'");
			$coaid= $this->get_var('coaid', $coaid_bank);
			$kasir_id = '';
			$amount ='';
			$desc = '';
			$vmode = 'save';
			$trans = $base->getLang('Simpan Transaksi');
			$type_b = 'hidden';
			$img_glcode = '';
			$dis_p = '';
			$add_sql = "";

			if ( $user != 1 )
			{
				$add_sql = " AND a.kasir = $user";
			}

			$check ="";
			$disabled = "";
			$display = "";
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=67 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&from=setoran_kasir&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,a.description,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$data_kasir = @unserialize($rs->fields['recurring_note']);
				
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= $rs->fields['coaid'];
				$amount = $rs->fields['debet'];
				$desc = $rs->fields['description'];
				$rs->moveNext();
			}
			
			$k=0;
			$id_kas ="";
			if($data_kasir != '')
			{
				foreach($data_kasir as $k => $v)
				{
					if($k != 0) $id_kas .=",";
						$id_kas .=$v;
					$k++;
				}
			}
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			// $img_glcode = ($is_posted=='t')?$img_glcode:'';
			$img_glcode = $img_glcode;
			$dis_c = '';
			$add_sql = " AND a.kasir IN (".$id_kas.") ";
			$check = "checked disabled";
			$disabled = "disabled";
			$display = "style=display:none;";
			$trans = $base->getLang('Approve Transaksi');
		}
		
		$tpl = $base->_get_tpl('kasir_tambah_setoran_new.html');
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = "";
		$i=1;
		
		
		while(!$rs_kasir->EOF)
		{
			$vkasir .= '<input type="checkbox" name="kasir['.$i.']" id="kasir_'.$i.'" value="'.$rs_kasir->fields['kasir'].'" '.$check.'>'.$rs_kasir->fields['name_real'].'<br>';
			$rs_kasir->moveNext();
			$i++;
		}
		//$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$i;
		$sql = "SELECT a.coacode||' '||a.coaname,a.coaid
        FROM gl_coa a, company0 b
  			WHERE b.is_bank=true and a.coaid=b.reffid
  			";
  
		$r2b = $base->dbquery($sql);	
		$v_coaid = $r2b->getMenu2('coaid', $coaid, false, false, 0, 'class="box" id="coaid" '.$disabled);
		
		$tpl->assign(array(
			'TRANS_DATE' 	=> $trans_date,
			'VCOAID'		=> $v_coaid,
			'VPenanggungjawab' => $_SESSION['userdata']->pid,
			'VNamePenanggungjawab' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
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
			'I_Val'			=> $i,
			'DISPLAY'		=> $display,
			'DISABLE'		=> $disabled,
			'tgl'		    => ($gltid)? $trans_date :$tgl,
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}
	
	function sub_tambah_setoran_old($base)
	{

		/* =================== pake fungsi baru yaaaa =================== */
		return $this->sub_tambah_setoran_new($base);
		/* =================== pake fungsi baru yaaaa =================== */

		$gltid = $this->get_var('gltid');
		$tgl = $this->get_var('tgl',date('d-m-Y'));
		
		if($gltid == '')
		{
			$trans_date = date('d-m-Y');

			$coaid_bank = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '111100'");
			$coaid= $this->get_var('coaid', $coaid_bank);
			$kasir_id = '';
			$amount ='';
			$desc = '';
			$vmode = 'save';
			$trans = $base->getLang('Simpan Transaksi');
			$type_b = 'hidden';
			$img_glcode = '';
			$dis_p = '';
			$add_sql = "";
			$check ="";
			$disabled = "";
			$display = "";
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=67 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&from=setoran_kasir&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,a.description,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$data_kasir = @unserialize($rs->fields['recurring_note']);
				
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= $rs->fields['coaid'];
				$amount = $rs->fields['debet'];
				$desc = $rs->fields['description'];
				$rs->moveNext();
			}
			
			$k=0;
			$id_kas ="";
			if($data_kasir != '')
			{
				foreach($data_kasir as $k => $v)
				{
					if($k != 0) $id_kas .=",";
						$id_kas .=$v;
					$k++;
				}
			}
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			// $img_glcode = ($is_posted=='t')?$img_glcode:'';
			$img_glcode = $img_glcode;
			$dis_c = '';
			$add_sql = " AND a.kasir IN (".$id_kas.") ";
			$check = "checked disabled";
			$disabled = "disabled";
			$display = "style=display:none;";
			$trans = $base->getLang('Approve Transaksi');
		}
		
		$tpl = $base->_get_tpl('kasir_tambah_setoran.html');
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = "";
		$i=1;
		
		
		while(!$rs_kasir->EOF)
		{
			$vkasir .= '<input type="checkbox" name="kasir['.$i.']" id="kasir_'.$i.'" value="'.$rs_kasir->fields['kasir'].'" '.$check.'>'.$rs_kasir->fields['name_real'].'<br>';
			$rs_kasir->moveNext();
			$i++;
		}
		//$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$i;
		$sql = "SELECT a.coacode||' '||a.coaname,a.coaid
        FROM gl_coa a, company0 b
  			WHERE b.is_bank=true and a.coaid=b.reffid
  			";
  
		$r2b = $base->dbquery($sql);	
		$v_coaid = $r2b->getMenu2('coaid', $coaid, false, false, 0, 'class="box" id="coaid" '.$disabled);
		
		$tpl->assign(array(
			'TRANS_DATE' 	=> $trans_date,
			'VCOAID'		=> $v_coaid,
			'VPenanggungjawab' => $_SESSION['userdata']->pid,
			'VNamePenanggungjawab' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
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
			'I_Val'			=> $i,
			'DISPLAY'		=> $display,
			'DISABLE'		=> $disabled,
			'tgl'		    => ($gltid)? $trans_date :$tgl,
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}
	
	function sub_tambah_setoran($base)
	{
		// if ( $_SESSION['userdata']->pid == 1 ) $base->db->debug = 1;

		$xls = $this->get_var('xls','','int');

		if ($xls == '1') 
		{
			$tpl = $base->_get_tpl('kasir_tambah_setoran_kasir_xls.html');

			$tpl->assign('myform','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=myxls.'.xls);
		
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
			
			$this->no_format_money = true;
		}
		else
			$tpl = $base->_get_tpl('kasir_tambah_setoran_kasir.html');

		$gltid = $this->get_var('gltid','','int');
		$tgl = $this->get_var('tgl',date('d-m-Y'));
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
                $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$user = $_SESSION['userdata']->pid;
		$kasir_id_sel = $this->get_var('kasir_id_sel','','int');
		
		$disp_muncul = 'none';
		$disp_muncul_jumlah = 'none';	
		$readonlyjumlah = 'readonly';

		$conf_setoran = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_jumlah_setoran_kasir'");

		if($conf_setoran!=2)  // kalau rekap
		{
			$conf_setoran = 1; // default 1 (rekap)
			$disp_muncul_jumlah = '';	
			$readonlyjumlah = '';		
		}

		if($gltid == '')
		{
			$trans_date = date('d-m-Y');

			$coaid_bank = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '111100'");
			$coaid= $this->get_var('coaid', $coaid_bank);
			$kasir_id = '';
			$amount ='0';
			$desc = '';
			$vmode = 'save';
			$trans = $base->getLang('Simpan Transaksi');
			$type_b = 'hidden';
			$img_glcode = '';
			$dis_p = '';
			$add_sql = "";
			$check ="";
			$disabled = "";
			$display = "";
		}
		else
		{
			$sql_gl = "SELECT a.gltid,a.glcode,b.other_date,b.reff_date FROM v_gl_trans a,gl_trans b WHERE a.gltid = b.gltid and a.gttid=67 AND a.gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&from=setoran_kasir&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT TO_CHAR(a.trans_date,'DD-MM-YYYY') AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,a.description,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				#$data_kasir = @unserialize($rs->fields['recurring_note']);
				$data_kasir = $rs->fields['recurring_note'];
				
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= $rs->fields['coaid'];
				$amount = $rs->fields['debet'];
				$desc = $rs->fields['description'];
				$kasir_id_sel = $data_kasir;
				$rs->moveNext();
			}

			$tgl1 = date('d-m-Y',strtotime($rs_vgl->fields['other_date']));
                        $tgl2 = date('d-m-Y',strtotime($rs_vgl->fields['reff_date']));
			$id_kas = $data_kasir;
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			// $img_glcode = ($is_posted=='t')?$img_glcode:'';
			$img_glcode = $img_glcode;
			$dis_c = '';
			$add_sql = " AND a.kasir IN (".$id_kas.") ";
			$check = "checked disabled";
			$disabled = "disabled";
			$display = "style=display:none;";
			$trans = $base->getLang('Approve Transaksi');
		}
		
		$total_bill = 0; $ids = ''; $detail_billing = '';

		if ( $kasir_id_sel && $conf_setoran==2)
		{

			$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");

			if ( !$coa_kasir ) die("COA BILLING FLOAT BELUM DISET");
			
		        $addgltid = " AND a.id_setor = 0";

            if ( $gltid != '' ) {
                //$addgltid = " AND (a.id_setor = '".$gltid."' OR a.id_setor = 0)";
                // munculkan hanya yang kesimpan aja
                $addgltid = " AND (a.id_setor = '".$gltid."')";

                // cek juga yang di cancel (untuk yang sudah disetor)
                $sql_canceled = "UNION ALL
								SELECT  1 AS cbid, c.no_reg, c.current_dept_nr, c.doctor_id, d.pid,
										(CASE WHEN d.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS name_real,
										a.bpid, NULL AS bpayid, a.pay_date,
										CASE WHEN pay_type = 1 THEN amount ELSE 0 END AS cash,
										0 AS credit,
										0 AS debet,
										0 AS bcacard,
										0 AS insurance, 0 AS company, 0 AS downpayment,
										0 AS transfer, 0 AS piutang_karyawan,
										a.create_id,
                                        FALSE AS is_dp_in,
                                        FALSE AS is_dp_out,
                                        FALSE AS is_cn,
                                        (SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid = a.bpid AND pay_type = 2) AS cc_num,
                                        NULL AS cc_status,
                                        NULL::integer AS assurance_id,
                                        0 AS dptransfer,
                                        'CANCELED' AS reff,
                                        NULL AS is_piutang,
                                        c.nama_bebas,
                                        (CASE WHEN c.is_inpatient = 't' THEN 1 ELSE 2 END) AS jenis_pasien
                                        ,0 as diskon_ku_kasir /* type_diskon */
                                        ,COALESCE(a.id_setor,0) as id_setor
								FROM cancel_payment a
									 JOIN regpatient c ON a.regpid = c.regpid
									 JOIN person d ON c.pid = d.pid 
								WHERE date(a.pay_date) BETWEEN '$tgl1' AND '$tgl2'
								 	".$addgltid;

            }	

			$s = "SELECT *
					FROM (
						SELECT 1 AS cbid,	c.no_reg, c.current_dept_nr, c.doctor_id, d.pid,
							(CASE WHEN d.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS name_real,
							a.*,
							FALSE AS is_dp_in,
							FALSE AS is_dp_out,
							FALSE AS is_cn,
							(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid = a.bpid AND pay_type = 2) AS cc_num,
							NULL AS cc_status,
							NULL AS assurance_id,
							0 AS dptransfer,
							(SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid) AS reff,
							(CASE WHEN a.piutang_karyawan > 0 THEN TRUE ELSE FALSE End) AS is_piutang,
							c.nama_bebas,
							(CASE WHEN c.is_inpatient = 't' THEN 1 ELSE 2 END) AS jenis_pasien
							,0 as diskon_ku_kasir /* type_diskon */
							,COALESCE(vwx.id_setor,0) as id_setor
						FROM vbill_patient_payment_sum a 
							LEFT JOIN bill_patient_payment vwx ON vwx.bpid = a.bpid /*AND vwx.id_setor ISNULL*/ AND vwx.pay_type = 1/* type_diskon */
							, bill_patient b,regpatient c, person d
						WHERE b.bpid = a.bpid AND c.regpid = b.regpid AND d.pid = c.pid AND a.cash <> 0 AND vwx.bpayid IS NOT NULL
							/*AND a.pay_date BETWEEN '2020-1-1 00:00:00' AND '2020-1-30 23:59:59'*/
							AND date(a.pay_date) BETWEEN '$tgl1' AND '$tgl2'
						 	AND a.create_id IN ($kasir_id_sel)

						".$sql_canceled."

						UNION ALL

						SELECT 2 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, d.name_real, bpdid as bpid, NULL AS bpayid, deposit_date AS pay_date,
							CASE WHEN pay_type = 1 THEN amount ELSE 0 END AS cash,
							CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END AS credit,
							CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END AS debet,
							CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END AS bcacard,
							0 AS insurance, 0 AS company, 0 AS downpayment,
							CASE WHEN pay_type = 3 THEN amount ELSE 0 END AS transfer, 0 AS piutang_karyawan,
							a.create_id,
							TRUE AS is_dp_in,
							FALSE AS is_dp_out,
							FALSE AS is_cn,
							a.cc_number AS cc_num,
							a.cc_status,
							a.cc_id AS assurance_id,
							(CASE WHEN pay_type = 3 THEN amount ELSE 0 END) AS dptransfer,
							NULL AS reff,
							FALSE AS is_piutang, NULL AS nama_bebas,
							3 AS jenis_pasien
							, 0 as diskon_ku_kasir /* type_diskon */
							,COALESCE(a.id_setor,0) as id_setor
						FROM bill_patient_deposit a, person d
						WHERE a.pid = d.pid AND a.pay_type = 1 --AND a.id_setor ISNULL 
							/*AND deposit_date BETWEEN '2020-1-1 00:00:00' AND '2020-1-30 23:59:59'*/
							AND date(a.deposit_date) BETWEEN '$tgl1' AND '$tgl2'
						 	AND a.create_id IN ($kasir_id_sel)

						UNION ALL

						SELECT 3 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, d.name_real, a.bppid AS bpid,
							NULL AS bpayid, a.payback_date AS pay_date,
							(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) AS cash,
							0 AS credit,
							0 AS debet,
							0 AS bcacard,
							0 AS insurance, 0 AS company, 0 AS downpayment, 
							0 AS transfer, 0 AS piutang_karyawan,
							a.create_id,
							FALSE AS is_dp_in,
							TRUE AS is_dp_out,
							FALSE AS is_cn,
							'' AS cc_num,
							NULL AS cc_status,
							NULL AS assurance_id,
							(CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) AS dptransfer,
							NULL AS reff,
							FALSE AS is_piutang, NULL AS nama_bebas,
							4 AS jenis_pasien
							, 0 as diskon_ku_kasir /* type_diskon */
							,COALESCE(a.id_setor,0) as id_setor
						FROM bill_patient_payback a, person d
						WHERE a.pid = d.pid AND a.bpayid IS NULL AND a.pay_type = '1' --AND a.id_setor ISNULL 
						AND a.coaid = $coa_kasir
							/*AND a.payback_date BETWEEN '2020-1-1 00:00:00' AND '2020-1-30 23:59:59'*/
							AND date(a.payback_date) BETWEEN '$tgl1' AND '$tgl2'
						 	AND a.create_id IN ($kasir_id_sel)

						UNION ALL

						/* trx kasir in */
						SELECT 4 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, NULL as pid, a.description as name_real, a.gltid AS bpid, NULL AS bpayid, a.create_time AS pay_date,
							(b.debet - b.credit) AS cash,
							0 AS credit,
							0 AS debet,
							0 AS bcacard,
							0 AS transfer,
							0 AS insurance, 0 AS company, 0 AS downpayment, 0 AS piutang_karyawan,
							a.create_id,
							FALSE AS is_dp_in,
							FALSE AS is_dp_out,
							FALSE AS is_cn,
							'' AS cc_num,
							NULL AS cc_status,
							NULL AS assurance_id,
							0 AS dptransfer,
							NULL AS reff,
							FALSE AS is_piutang, NULL AS nama_bebas,
							5 AS jenis_pasien
							, 0 as diskon_ku_kasir /* type_diskon */
							,COALESCE(a.other_id,0) as id_setor
						FROM gl_trans a, gl_transdetail b
						WHERE a.gltid = b.gltid AND a.gttid = 68 AND b.coaid = $coa_kasir AND b.debet <> 0 --AND a.other_id ISNULL
							AND a.is_posted = 't' /*AND a.create_time BETWEEN '2020-1-1 00:00:00' AND '2020-1-30 23:59:59'*/
							AND date(a.create_time) BETWEEN '$tgl1' AND '$tgl2'
						 	AND a.reff_id IN ($kasir_id_sel)

					 	UNION ALL

					 	/* trx kasir out */
						SELECT 5 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, NULL as pid, a.description as name_real, a.gltid AS bpid, NULL AS bpayid, a.create_time AS pay_date,
							(b.debet - b.credit) AS cash,
							0 AS credit,
							0 AS debet,
							0 AS bcacard,
							0 AS transfer,
							0 AS insurance, 0 AS company, 0 AS downpayment, 0 AS piutang_karyawan,
							a.create_id,
							FALSE AS is_dp_in,
							FALSE AS is_dp_out,
							FALSE AS is_cn,
							'' AS cc_num,
							NULL AS cc_status,
							NULL AS assurance_id,
							0 AS dptransfer,
							NULL AS reff,
							FALSE AS is_piutang, NULL AS nama_bebas,
							6 AS jenis_pasien
							, 0 as diskon_ku_kasir /* type_diskon */
							,COALESCE(a.other_id,0) as id_setor
						FROM gl_trans a, gl_transdetail b
						WHERE a.gltid = b.gltid AND a.gttid = 68 AND b.coaid = $coa_kasir AND b.credit <> 0 --AND a.other_id ISNULL
							AND a.is_posted = 't' /*AND a.create_time BETWEEN '2020-1-1 00:00:00' AND '2020-1-30 23:59:59'*/
							AND date(a.create_time) BETWEEN '$tgl1' AND '$tgl2'
						 	AND a.reff_id IN ($kasir_id_sel)
					) a
					WHERE cash <> 0 $addgltid AND date(a.pay_date) BETWEEN '$tgl1' AND '$tgl2'
					ORDER BY jenis_pasien, cash DESC, insurance DESC, pay_date";

			$ssum = "SELECT SUM(cash) AS sum_cash ,SUM(credit) AS sum_credit, SUM(debet) AS sum_debet, SUM(bcacard) AS sum_bcacard,
							SUM(insurance) AS sum_insurance,
							SUM(company) AS sum_company, SUM(downpayment) AS sum_downpayment,
							SUM(transfer) AS sum_transfer, SUM(piutang_karyawan) AS sum_piutang_karyawan,
							SUM(dptransfer) AS sum_dptransfer
							, SUM(diskon_ku_kasir) AS sum_diskon_ku_kasir /* type_diskon */
							, MIN(pay_date) as tgl_start, MAX(pay_date) as tgl_end
					FROM ($s) t";
			$rs = $base->dbQuery($s);

			$tpl->defineDynamicBlock(array('detail_billing','row_kasir_billing'));

			$raw_json = array();

			if ( !$rs->EOF )
			{
				$rsum = $base->dbQuery($ssum);

				$nomer = 1;
				$tipe_data = '';
				$total_setoran = 0;
				$noo = 0;

				while ( !$rs->EOF )
				{

					if ($tipe_data != $rs->fields['jenis_pasien'])
					{
						switch ($rs->fields['jenis_pasien'])
						{
							case '1' : $vjenis_pasien = $base->getLang('Rawat Inap'); break;
							case '2' : $vjenis_pasien = $base->getLang('Rawat Jalan'); break;
							case '3' : $vjenis_pasien = $base->getLang('Uang Muka'); break;
							case '4' : $vjenis_pasien = $base->getLang('Pengembalian Uang Muka'); break;
							case '5' : $vjenis_pasien = $base->getLang('Transaksi Kasir (IN)'); break;
							case '6' : $vjenis_pasien = $base->getLang('Transaksi Kasir (OUT)'); break;
							default  : $vjenis_pasien = ''; break;
						}

						$tr_jenis_pasien = '<tr><td colspan="6"><b>'.strtoupper($vjenis_pasien).'</b></td></tr>';

						$nomer = 1;

						if ($noo > 0)
						{
							$vjp_cash = $tot_jp_cash != 0 ? $this->format_money($base, $tot_jp_cash) : '';
							$tr_sum_jenis_pasien = '<tr>
														<td colspan="4" align="right"><b>SUBTOTAL '.$vjp.'</b></td>
														<td align="right"><b>'.$vjp_cash.'</b></td>
														<td align="right"></td>
													</tr>';
						}
						else
						{
							$tr_sum_jenis_pasien = '';
						}

						$noo++;
						$vjp = strtoupper($vjenis_pasien);
						$tot_jp_cash = 0;
					}
					else
					{
						$tr_jenis_pasien = $tr_sum_jenis_pasien = '';
						$nomer++;
					}

					$cash = $rs->fields['cash'] != 0 ? $this->format_money($base, $rs->fields['cash']) : '';
					$tot_cash += $rs->fields['cash'];
					$tot_jp_cash += $rs->fields['cash'];



					if ( $gltid != '' ) {

						$default = "<input type='hidden' name='noreg[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' value='".$rs->fields['no_reg']."'/><input type='hidden' name='namereal[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' value='".$rs->fields['name_real']."'/><input type='checkbox' class='checkDetail' onclick='return false' value='".$rs->fields['cash']."' name='baris[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' id='baris[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]'/>";

					} else {

					$default = "<input type='hidden' name='noreg[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' value='".$rs->fields['no_reg']."'/><input type='hidden' name='namereal[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' value='".$rs->fields['name_real']."'/><input type='checkbox' class='checkDetail' onclick='setSetoran(this)' value='".$rs->fields['cash']."' name='baris[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]' id='baris[".$rs->fields['jenis_pasien']."_".$rs->fields['bpid']."_".$rs->fields['bpayid']."]'/>";
					}


					if ( $rs->fields['id_setor'] != 0 ) { 

						$default = "";
					}


					$tpl->assignDynamic('detail_billing', array(
						'JENIS_PASIEN'		=> $tr_jenis_pasien,
						'SUM_JENIS_PASIEN'	=> $tr_sum_jenis_pasien,
						'VNO'				=> $nomer,
						'VNO_RM'			=> $this->get_medical_record_id($rs->fields['pid']),
						'VNO_REG'			=> $rs->fields['no_reg'],
						'VNAMA_PASIEN'		=> $rs->fields['name_real'],
						'VKET'				=> ltrim(str_replace(array('_'), array(' '), $rs->fields['reff'])),
						'VCASH'				=> $cash,
						'VCHECKBOX'         => $default,
					));

					$raw_json[] = array(
						'bpid' 			=> $rs->fields['bpid'],
						'bpayid' 		=> $rs->fields['bpayid'],
						'name_real' 	=> ltrim($rs->fields['name_real']),
						'no_reg' 		=> $rs->fields['no_reg'],
						'jenis_pasien' 	=> $rs->fields['jenis_pasien'],
						'cash' 			=> $rs->fields['cash']
					);

					$total_setoran += ( $rs->fields['id_setor']=='0') ? $rs->fields['cash'] : 0;

					$tipe_data = $rs->fields['jenis_pasien'];

					$tpl->parseConcatDynamic('detail_billing');
					$rs->moveNext();

					if ( $rs->EOF )
					{
						$vjp_cash = $tot_jp_cash != 0 ? $this->format_money($base, $tot_jp_cash) : '';
						$tr_sum_jenis_pasien = '<tr>
													<td colspan="4" align="right"><b>SUBTOTAL '.$vjp.'</b></td>
													<td align="right"><b>'.$vjp_cash.'</b></td>
													<td align="right"></td>
												</tr>';

						$tpl->assignDynamic('detail_billing', array(
							'JENIS_PASIEN'		=> '&nbsp;',
							'SUM_JENIS_PASIEN'	=> $tr_sum_jenis_pasien,
							'VNO'				=> '&nbsp;',
							'VNO_RM'			=> '&nbsp;',
							'VNO_REG'			=> '&nbsp;',
							'VNAMA_PASIEN'		=> '&nbsp;',
							'VKET'				=> '&nbsp;',
							'VCASH'				=> '&nbsp;',
							'VCHECKBOX'			=> '&nbsp;',
						));

						$tpl->parseConcatDynamic('detail_billing');

					}
				}

				if ( $rsum->fields['tgl_start'] && $rsum->fields['tgl_end'] )
				{

					$sqm = "SELECT kasir, amount, get_name(kasir) AS user_kasir, kmid
							FROM kasir_modal
							WHERE date(input_date) BETWEEN date('".$rsum->fields['tgl_start']."') AND date('".$rsum->fields['tgl_end']."') AND kasir IN ($kasir_id_sel) AND amount <> 0
							ORDER BY user_kasir";

					$rm = $base->dbQuery($sqm);

					$inc = 1;

					$tot_modal = $total_for_setoran = 0;

					if ( $rm->EOF ) {

	                    $tr_sum_jenis_pasien = '<tr>
													<td colspan="4" align="right"><b>SUBTOTAL KASIR MODAL</b></td>
													<td align="right"><b>'.$tot_modal.'</b></td>
													<td align="right"></td>
												</tr>';

                        $tpl->assignDynamic('row_kasir_billing', array(
                                'JENIS_PASIEN'          => '&nbsp;',
                                'SUM_JENIS_PASIEN'      => $tr_sum_jenis_pasien,
                                'VNO'                           => '&nbsp;',
                                'VNO_RM'                        => '&nbsp;',
                                'VNO_REG'                       => '&nbsp;',
                                'VNAMA_PASIEN'          => '&nbsp;',
                                'VKET'                          => '&nbsp;',
                                'VCASH'                         => '&nbsp;',
                                'VCHECKBOX'                     => '&nbsp;',
                        ));

                        $tpl->parseConcatDynamic('row_kasir_billing');

                    } else {

					while (!$rm->EOF)
					{
						if ( $inc == 1 ) $tr_jenis = '<tr><td colspan="5"><b>KASIR MODAL</b></td></tr>';

						$cash = $rm->fields['amount'] != 0 ? $this->format_money($base, $rm->fields['amount']) : '';
						$tpl->assignDynamic('row_kasir_billing', array(
							'JENIS_PASIEN'		=> $tr_jenis,
							'SUM_JENIS_PASIEN'	=> '',
							'VNO'				=> $inc++,
							'VNO_RM'			=> '',
							'VNO_REG'			=> '',
							'VNAMA_PASIEN'		=> $rm->fields['user_kasir'],
							'VKET'				=> '',
							'VCASH'				=> $cash,
							'VCHECKBOX'			=> "",//"<input type='checkbox' class='checkDetail' hidden='hidden' onclick='setSetoran(this)' value='".$rm->fields['amount']."' name='baris[7_".$rm->fields['kmid']."_".$rs->fields['bpayid']."]' id='baris[7_".$rm->fields['kmid']."_]'/>",
						));

						//$total_setoran += $rm->fields['amount'];
						$total_for_setoran += $rm->fields['amount'];
						$tot_modal += $rm->fields['amount'];

						$raw_json[] = array(
							'bpid' 			=> $rs->fields['kmid'],
							'bpayid' 		=> '',
							'name_real' 	=> $rm->fields['user_kasir'],
							'no_reg' 		=> '',
							'jenis_pasien' 	=> 6,
							'cash' 			=> $rs->fields['amount'],
						);

						$tpl->parseConcatDynamic('row_kasir_billing');
						$rm->moveNext();

						if ( $rm->EOF )
						{
							$tot_modal = $tot_modal != 0 ? $this->format_money($base, $tot_modal) : '';
							$tr_sum_jenis_pasien = '<tr>
														<td colspan="4" align="right"><b>SUBTOTAL KASIR MODAL</b></td>
														<td align="right"><b>'.$tot_modal.'</b></td>
														<td align="right"></td>
													</tr>';

							$tpl->assignDynamic('row_kasir_billing', array(
								'JENIS_PASIEN'		=> '&nbsp;',
								'SUM_JENIS_PASIEN'	=> $tr_sum_jenis_pasien,
								'VNO'				=> '&nbsp;',
								'VNO_RM'			=> '&nbsp;',
								'VNO_REG'			=> '&nbsp;',
								'VNAMA_PASIEN'		=> '&nbsp;',
								'VKET'				=> '&nbsp;',
								'VCASH'				=> '&nbsp;',
								'VCHECKBOX'			=> '&nbsp;',
							));

							$tpl->parseConcatDynamic('row_kasir_billing');

						}

					}
				}
			   }

				$disp_muncul = '';
				$disp_muncul_jumlah = '';

				$tpl->assign(array(
					'VTOTAL_SETORAN_FORMATTED' => $this->format_money($base, $total_setoran),
					'VTOTAL_SETORAN' => $total_setoran,
					'VTOTAL_SETORANMODAL' => $this->format_money($base,$total_setoran+$total_for_setoran),
					'VTOTAL_SETORANMODAL_BIASA' => $total_setoran+$total_for_setoran,
					'VRAW_JSON' => json_encode($raw_json),
				));

			}
			else
			{
				$tpl->assign('detail_billing', '');
			}
		}

		if($gltid == '')
		{
			// difilter aja kasirnya, berdasarkan buka transaksi pada tanggal yang difilter
			$sql_kasir = "(SELECT b.name_real,a.kasir 
							FROM kasir_modal a 
									JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') 
							WHERE date(a.input_date) BETWEEN '$tgl1' AND '$tgl2'
							GROUP BY a.kasir,b.name_real ORDER BY b.name_real)";
			$sql_kasir .= " UNION ALL ";
			$sql_kasir .= "(SELECT 'admin' as name_real, 1 as kasir)";
		}
		else
		{
			//$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
			$sql_kasir = "SELECT * 
							FROM (SELECT b.name_real,b.pid as kasir FROM person b WHERE b.pid <= 1) a
							WHERE 1=1 ".$add_sql." ";

		}

		//$this->myprint_r($sql_kasir);
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = "";
		$i=1;
		
		if($conf_setoran==1 && $gltid == '')  // kalau rekap, tambahkan fitur check all
		{
			$vkasir .= '<input type="checkbox" name="kasir_all" id="kasir_all" value="" onclick="check_all(this.checked);"><strong>'.$base->getLang('Check/UnCheck Semua').'</strong><br>';			
		}

		while(!$rs_kasir->EOF)
		{
			$vkasir .= '<input type="checkbox" name="kasir['.$i.']" id="kasir_'.$i.'" class="kasir" value="'.$rs_kasir->fields['kasir'].'" '.$check.'>'.$rs_kasir->fields['name_real'].'<br>';
			$rs_kasir->moveNext();
			$i++;
		}
		//$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$i;
		$coaid_default_setoran_kasir = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_default_setoran_kasir'");
		$sql = "SELECT a.coacode||' '||a.coaname,a.coaid
        FROM gl_coa a, company0 b
  			WHERE b.is_bank=true and a.coaid=b.reffid
					AND a.coaid = {$coaid_default_setoran_kasir}
  			";
  
		$r2b = $base->dbquery($sql);	
		$v_coaid = $r2b->getMenu2('coaid', $coaid, false, false, 0, 'class="box" id="coaid" '.$disabled);

		$coacode_selisih = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_selisih_setoran_kasir'");

		$coaid_selisih = 0;

		if ( $coacode_selisih ) {
			$coa = $base->dbQuery("SELECT coaid, coacode || ' - ' || coaname as coacode FROM gl_coa WHERE coacode = '$coacode_selisih'");
			if ( !$coa->EOF ) { 
				$coacode_selisih = $coa->fields['coacode'];
				$coaid_selisih = $coa->fields['coaid'];
			} else {
				$coacode_selisih = ' Coacode Config Tidak Ada Di Master Coa ';
			}
		}
		
		$tpl->assign(array(
			'vcoacode_selisih' 	=> $coacode_selisih,
			'vcoa_selisih' 		=> $coaid_selisih,
			'vkasir_id_sel' 	=> $kasir_id_sel,
			'VAmountBilling' 	=> floatval($total_bill),
			'VAmountBilling_f' 	=> $this->format_money($base, $total_bill),
			# 'detail_billing' 	=> $detail_billing,
			'TRANS_DATE' 	=> $trans_date,
			'VCOAID'		=> $v_coaid,
			'VPenanggungjawab' => $_SESSION['userdata']->pid,
			'VNamePenanggungjawab' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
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
			'I_Val'			=> $i,
			'DISPLAY'		=> $display,
			'conf_setoran'	=> $conf_setoran,
			'disp_muncul'	=> $disp_muncul,
			'disp_muncul_jumlah' => $disp_muncul_jumlah,
			'READONLYJUMLAH'=> $readonlyjumlah,
			'DISABLE'		=> $disabled,
			'tgl'		    => ($gltid)? $trans_date :$tgl,
			'VDONTALL'		=> ($gltid)?'none':'',
			'SID'			=> MYSID,
			 'tgl1'                  => $tgl1,
                        'tgl2'                  => $tgl2,
		));
		$this->tpl=$tpl;
	}

	function sub_act_setoran_kasir($base)
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

		$coaid = $this->get_var('coaid');
		$tgl = $this->get_var('tgl',date('d-m-Y')); //echo "taggal=".$tgl;
		$penanggungjawab = $this->get_var('penanggungjawab');
		$kasir_id = $this->get_var('kasir');
		$amount = $this->get_var('amount');
		$description = $this->get_var('description');
		$mode = $this->get_var('mode');
		$gltid = $this->get_var('gltid');
		$base->kcfg['soft_error'] = true;
		$tgl1 = $this->get_var('tgl1');
                $tgl2 = $this->get_var('tgl2');

		//$this->myprint_r($this->get_var('baris',array()));

		$total_setoran = $this->get_var('vtotal_setoran','','float');
		$raw_json = $this->get_var('raw_json','','txt');
		$selisih = $this->get_var('selisih','','float');
		$coaid_selisih = $this->get_var('coaid_selisih','','int');



		/* MODIF REZON */
		$baris = $this->get_var('baris',array());
		$noreg = $this->get_var('noreg',array());
		$namereal = $this->get_var('namereal',array());
		/* MODIF REZON */

		$base->db->beginTrans(); 
		
		$i = 0;

		if($kasir_id != '')
		{
			//$kasir_data = array_values($kasir_id)[0];
			$kasir_data = implode(",",$kasir_id);
		}
		else
		{
			$kasir_data = '';
		}

		//die($kasir_data);
		
		if( ($mode == 'save') && ($gltid =='') )
		{

			$gltid = $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')");

			// recurring_note merupakan field tipe tex yang menyimpan id kasir, id kasir sendiri disimpan dalam bentuk serialize
			$sqli[] = "INSERT INTO gl_trans (gltid,trans_date,description,gttid,reff_id,create_id,modify_id,create_time,modify_time,other_code,recurring_note,other_date,reff_date) VALUES ($gltid,'".$tgl."','".$description."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),'SETORAN_KASIR','".$kasir_data."','".$tgl1."','".$tgl2."')";
		
			$sqli[] = "INSERT INTO gl_transdetail (trans_date,gltid,debet,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid,reff_code) VALUES ('".$tgl."',$gltid,".$amount.",'Setoran Kasir Dengan Penanggung jawab".$this->_get_doctor_name($base,$penanggungjawab)."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coaid .",'KASIR_SETOR')";
		
			$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");

			$raw_data = json_decode($raw_json, true);

			if ( count($baris) > 0 ) {

				foreach ($baris as $key => $value) {

					$get_id = explode('_',$key);
					$jns_pasien = $get_id[0];
					$bpid       = $get_id[1];
					$bpayid     = $get_id[2];

					$amount = floatval($value);
					$no_reg = $noreg[$key] ? $noreg[$key] : NULL;
					$ket = 'Setoran Kasir Ps. ' . $namereal[$key] . ' - ' . $noreg[$key];
					$data = array(
									'name_real'=>$name_real[$key],
									'no_reg'   =>$noreg[$key],
									'bpid'     => $bpid,
									);
					$log_data = json_encode($data);

					$sqli[] = "INSERT INTO gl_transdetail (trans_date,gltid,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid,reff_code,other_reff_code,log_data) 
								VALUES ('".$tgl."',$gltid,".$amount.",'".$ket."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coa_kasir .",'BANK_TERIMA','".$no_reg."','".$log_data."')";

					if ( $jns_pasien == 1 || $jns_pasien == 2 ) {
						$sqli[] = "UPDATE bill_patient_payment SET id_setor = $gltid WHERE pay_type = 1 AND create_id = $kasir_data AND bpid IN (".trim($bpid).")";
					} else if ( $jns_pasien == 3 ) {
						$sqli[] = "UPDATE bill_patient_deposit SET id_setor = $gltid WHERE bpdid IN (".trim($bpid).")";
					} else if ( $jns_pasien == 4 ) {
						$sqli[] = "UPDATE bill_patient_payback SET id_setor = $gltid WHERE bppid IN (".trim($bpid).")";
					} else if ( $jns_pasien == 5 || $jns_pasien == 6 ) {
						$sqli[] = "UPDATE gl_trans SET other_id = $gltid WHERE gltid IN (".trim($bpid).")";
					}

				}

				if ( floatval($selisih) != 0 && $coaid_selisih )
				{
					$sqli[] = "INSERT INTO gl_transdetail (trans_date,gltid,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid,reff_code) 
								VALUES ('".$tgl."',$gltid,".floatval($selisih).",'Selisih Setoran Kasir Penanggung Jawab : ".$this->_get_doctor_name($base,$penanggungjawab)."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coaid_selisih .",'BANK_TERIMA')";
				}
			}

		}
		else if(($mode == 'update') && ($gltid !=''))
		{
			$sqli[] = "Update gl_trans SET is_posted = 't',modify_id=".$_SESSION['userdata']->pid.",modify_time=now(),trans_date='".$tgl."',reff_name='".$_SESSION['userdata']->pid."' WHERE gltid={$gltid}";
		}
		else if(($mode == 'cancel') && ($gltid !=''))
		{
			$gagal = array();

			// cek AR dan AP Dokter			
//        	$cek = $base->dbGetOne("SELECT COUNT(gajid) FROM gl_ar_ap_jo b WHERE b.bpid IN (SELECT bpid FROM bill_patient_payment WHERE id_setor = ".$gltid.") LIMIT 1");
//        	if($cek > 0) $gagal[] = 'AR PENJAMIN';

//        	$cek = $base->dbGetOne("SELECT COUNT(amsid) FROM ap_medical_service b WHERE b.bpid IN (SELECT bpid FROM bill_patient_payment WHERE id_setor = ".$gltid.") LIMIT 1");
//        	if($cek > 0) $gagal[] = 'AP DOKTER';

        	if(!empty($gagal))
        	{
        		$ketgagal = implode(" dan ", $gagal);
        		die('<script>alert("Setoran GAGAL dihapus. '.$ketgagal.' sudah dibuat."); window.location.replace("?mod=kasir_billing_setoran&cmd=tambah_setoran&gltid='.$gltid.'&'.MYSID.'");</script>');
        	}

			$sqli[] = "SELECT reverse_journal_by_gltid(".$gltid.")";
			$sqli[] = "UPDATE bill_patient_payment SET id_setor=null WHERE id_setor = ".$gltid;
            $sqli[] = "UPDATE bill_patient_deposit SET id_setor=null WHERE id_setor = ".$gltid;
            $sqli[] = "UPDATE bill_patient_payback SET id_setor=null WHERE id_setor = ".$gltid;
            $sqli[] = "UPDATE gl_trans SET other_id = null WHERE gttid = 68 AND other_id = ".$gltid;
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

			$base->kcfg['soft_error'] = false;
		
			if($mode == 'cancel')
			{
				die('<script>alert("Setoran berhasil dihapus"); window.location.replace("?mod=kasir_billing_setoran&'.MYSID.'");</script>');
			}
			else
			{
				die('<script>alert("Setoran berhasil disimpan"); window.location.replace("?mod=kasir_billing_setoran&'.MYSID.'");</script>');
			}
		}
		else
		{
			$base->kcfg['soft_error'] = false;
		
			if($mode == 'cancel')
			{
				die('<script>alert("Setoran GAGAL dihapus"); window.location.replace("?mod=kasir_billing_setoran&'.MYSID.'");</script>');
			}
			else
			{
				die('<script>alert("Setoran GAGAL disimpan"); window.location.replace("?mod=kasir_billing_setoran&'.MYSID.'");</script>');
			}
		}
	}

	function sub_act_setoran_kasir_old($base)
	{
		// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$coaid = $this->get_var('coaid');
		$tgl = $this->get_var('tgl',date('d-m-Y')); //echo "taggal=".$tgl;
		$penanggungjawab = $this->get_var('penanggungjawab');
		$kasir_id = $this->get_var('kasir');
		$amount = $this->get_var('amount');
		$description = $this->get_var('description');
		$mode = $this->get_var('mode');
		$gltid = $this->get_var('gltid');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans(); 
		
		$i=0;
		if($kasir_id != '')
		{
			foreach($kasir_id as $k => $v)
			{
				$kasir[$i] = $v;
				$i++;
			}
			$kasir_data    = serialize($kasir);
		}
		else
		{
			$kasir_data = '';
		}
		
		
		
		
		if(($mode == 'save') && ($gltid ==''))
		{
			//$gltid = $base->dbGetOne("SELECT NEXTVAL('gl_trans_gltid_seq')");
		//recurring_note merupakan field tipe tex yang menyimpan id kasir, id kasir sendiri disimpan dalam bentuk serialize
		$sqli[] = "INSERT INTO gl_trans (trans_date,description,gttid,reff_id,create_id,modify_id,create_time,modify_time,other_code,recurring_note) VALUES ('".$tgl."','".$description."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),'SETORAN_KASIR','".$kasir_data."')";
		
		
		$sqli[] = "INSERT INTO gl_transdetail (trans_date,gltid,debet,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid,reff_code) VALUES ('".$tgl."',CURRVAL('gl_trans_gltid_seq'),".$amount.",'Setoran Kasir Dengan Penanggung jawab".$this->_get_doctor_name($base,$penanggungjawab)."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coaid .",'KASIR_SETOR')";
		
		$coa_kasir = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");
		
		$sqli[] = "INSERT INTO gl_transdetail (trans_date,gltid,credit,detailnote,gttid,reff_id,create_id,modify_id,create_time,modify_time,coaid,reff_code) VALUES ('".$tgl."',CURRVAL('gl_trans_gltid_seq'),".$amount.",'Payment Setoran Kasir Dengan Penanggung jawab".$this->_get_doctor_name($base,$penanggungjawab)."',". 67 .",".$penanggungjawab.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",now(),now(),". $coa_kasir .",'BANK_TERIMA')";
		}
		else if(($mode == 'update') && ($gltid !=''))
		{
			$sqli[] = "Update gl_trans SET is_posted = 't',modify_id=".$_SESSION['userdata']->pid.",modify_time=now(),trans_date='".$tgl."',reff_name='".$_SESSION['userdata']->pid."' WHERE gltid={$gltid}";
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
		
		if($mode == 'cancel')
		{
			die('<script>window.location.replace("?mod=kasir_billing_setoran&'.MYSID.'");</script>');
		}
		else
		{
			die('<script>window.location.replace("?mod=kasir_billing_setoran&cmd=tambah_setoran&gltid='.$gltid.'&'.MYSID.'");</script>');
		}
	}
	
	function sub_print_voucher_setoran_kasir($base) /*{{{*/
	{
		$dp = new dateparse;
		$tpl = $base->_get_tpl("print_setoran_kasir.html");
		
		$this->info_rs($base,$tpl);
		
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
			$add_sql = "";
			$check ="";
			$disabled = "";
			$display = "";
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=67 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&from=setoran_kasir&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT date(a.trans_date) AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,a.description,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$data_kasir = $rs->fields['recurring_note'];
				
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= $rs->fields['coaid'];
				$amount = $rs->fields['debet'];
				$desc = $rs->fields['description'];
				$rs->moveNext();
			}
			
			$k=0;
			$id_kas = $data_kasir;
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			// $img_glcode = ($is_posted=='t')?$img_glcode:'';
			$img_glcode = $img_glcode;
			$dis_c = '';
			$add_sql = " AND a.kasir IN (".$id_kas.") ";
			$check = "checked disabled";
			$disabled = "disabled";
			$display = "style=display:none;";
			$trans = $base->getLang('Approve Transaksi');
		}
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = "";
		$i=1;
		
		
		while(!$rs_kasir->EOF)
		{
			$vkasir .= '<input type="checkbox" name="kasir['.$i.']" id="kasir_'.$i.'" value="'.$rs_kasir->fields['kasir'].'" '.$check.'>'.$rs_kasir->fields['name_real'].'<br>';
			$rs_kasir->moveNext();
			$i++;
		}
		//$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$i;
		
		$coaname = $base->dbGetOne("SELECT a.coacode||' '||a.coaname FROM gl_coa a, company0 b WHERE b.is_bank=true and a.coaid=b.reffid AND a.coaid=$coaid");
		
		$tpl->assign(array(
			'TRANS_DATE' 	         => $dp->isodate2stringina($trans_date),
			'VCOANAME'						 => $coaname,
			'DESC'			           => $desc,
			'VNOMINAL'		         => number_format($amount,2,',','.'),
			'VTOTAL'  						 => number_format($amount,2,',','.'),
			'VTERBILANG'  				 => "# ".$base->money2string($amount*1,$_SESSION['language'])." RUPIAH #",
			'VPENYETOR'						 => $_SESSION['userdata']->real_name,
			'VPENERIMA'						 => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='penerima_setoran_kasir' "),
			
			'VPenanggungjawab'     => $_SESSION['userdata']->pid,
			'VNamePenanggungjawab' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
			'VKasir'		           => $vkasir,
			'VAmount'		           => $amount,
			'VMODE'			           => $vmode,
			'VGLTID'		           => $gltid,
			'SAVE_TRANS'	         => $trans,
			'TYPE_B'		           => $type_b,
			'VGL'			             => $img_glcode,
			'VDIS'			           => $dis_p,
			'VDIS2'			           => $dis_c,
			'I_Val'			           => $i,
			'DISPLAY'		           => $display,
			'DISABLE'		           => $disabled,
			'tgl'		               => ($gltid)? $trans_date :$tgl,
			'SID'			             => MYSID
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_print_voucher_setoran_kasir_old($base) /*{{{*/
	{
		$dp = new dateparse;
		$tpl = $base->_get_tpl("print_setoran_kasir.html");
		
		$this->info_rs($base,$tpl);
		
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
			$add_sql = "";
			$check ="";
			$disabled = "";
			$display = "";
		}
		else
		{
			$sql_gl = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=67 AND gltid=".$gltid."";
			$rs_vgl = $base->dbQuery($sql_gl);
			$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&from=setoran_kasir&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
			
			$sql = "SELECT date(a.trans_date) AS trans_date ,b.coaid,a.reff_id,a.other_id,b.debet,a.description,a.recurring_note FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') WHERE a.gltid = {$gltid}";
			$rs = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$data_kasir = @unserialize($rs->fields['recurring_note']);
				
				$trans_date = $rs->fields['trans_date'];
				$kasir_id = $rs->fields['reff_id'];
				$coaid= $rs->fields['coaid'];
				$amount = $rs->fields['debet'];
				$desc = $rs->fields['description'];
				$rs->moveNext();
			}
			
			$k=0;
			$id_kas ="";
			if($data_kasir != '')
			{
				foreach($data_kasir as $k => $v)
				{
					if($k != 0) $id_kas .=",";
						$id_kas .=$v;
					$k++;
				}
			}
			
			$is_posted = $base->dbGetOne("SELECT is_posted FROM gl_trans WHERE gltid={$gltid}");
			$vmode = 'update';
			$type_b = 'button';
			$dis_p = ($is_posted=='t')?'none':'';
			// $img_glcode = ($is_posted=='t')?$img_glcode:'';
			$img_glcode = $img_glcode;
			$dis_c = '';
			$add_sql = " AND a.kasir IN (".$id_kas.") ";
			$check = "checked disabled";
			$disabled = "disabled";
			$display = "style=display:none;";
			$trans = $base->getLang('Approve Transaksi');
		}
		
		
		$sql_kasir = "SELECT b.name_real,a.kasir FROM kasir_modal a JOIN person b ON (a.kasir=b.pid AND b.pid < 1 ".$add_sql.") JOIN emp c ON (b.pid=c.pid AND c.is_discharged='f') GROUP BY a.kasir,b.name_real ORDER BY b.name_real";
		$rs_kasir = $base->dbQuery($sql_kasir);
		$vkasir = "";
		$i=1;
		
		
		while(!$rs_kasir->EOF)
		{
			$vkasir .= '<input type="checkbox" name="kasir['.$i.']" id="kasir_'.$i.'" value="'.$rs_kasir->fields['kasir'].'" '.$check.'>'.$rs_kasir->fields['name_real'].'<br>';
			$rs_kasir->moveNext();
			$i++;
		}
		//$vkasir = $rs_kasir->getMenu2('kasir_id', $kasir_id, true, false, 0, 'class="box" id="kasir_id"');
		
		$i;
		
		$coaname = $base->dbGetOne("SELECT a.coacode||' '||a.coaname FROM gl_coa a, company0 b WHERE b.is_bank=true and a.coaid=b.reffid AND a.coaid=$coaid");
		
		$tpl->assign(array(
			'TRANS_DATE' 	         => $dp->isodate2stringina($trans_date),
			'VCOANAME'						 => $coaname,
			'DESC'			           => $desc,
			'VNOMINAL'		         => number_format($amount,2,',','.'),
			'VTOTAL'  						 => number_format($amount,2,',','.'),
			'VTERBILANG'  				 => "# ".$base->money2string($amount*1,$_SESSION['language'])." RUPIAH #",
			'VPENYETOR'						 => $_SESSION['userdata']->real_name,
			'VPENERIMA'						 => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='penerima_setoran_kasir' "),
			
			'VPenanggungjawab'     => $_SESSION['userdata']->pid,
			'VNamePenanggungjawab' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
			'VKasir'		           => $vkasir,
			'VAmount'		           => $amount,
			'VMODE'			           => $vmode,
			'VGLTID'		           => $gltid,
			'SAVE_TRANS'	         => $trans,
			'TYPE_B'		           => $type_b,
			'VGL'			             => $img_glcode,
			'VDIS'			           => $dis_p,
			'VDIS2'			           => $dis_c,
			'I_Val'			           => $i,
			'DISPLAY'		           => $display,
			'DISABLE'		           => $disabled,
			'tgl'		               => ($gltid)? $trans_date :$tgl,
			'SID'			             => MYSID
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
}	
?>
