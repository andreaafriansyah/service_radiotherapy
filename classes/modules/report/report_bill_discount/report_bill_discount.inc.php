<?php
/****************************************************
	Hari/Tanggal : jumat 23 mei 2008]
  @author  sarkodan  <developer7@gmail.com.com>
****************************************************/

loadClass('dateparse');
class report_bill_discount extends report
{
	var $tpl = "";
	var $modname = "Report bill discount";
	var $errormsg="";
	
	function report_bill_discount(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_bill_discount: base class not loaded");

    
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_bill_discount: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
			$submenu = $this->get_var('cmd');
			if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
			{
					$func = "sub_$submenu";
					$this->$func($base);
			}
			else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_search_form($base) /*{{{*/	
	{
		$tpl = $base->_get_tpl('report_bill_discount_search.html');
		$tpl->assign(array(
			'MRN'	=> 'MRN',
			'Nama'	=> $base->getLang('Nama Pasien'),
			'LIST_TRANSAKSI_PEMBAYARAN_PASIEN'	=> $base->getLang('Search Transaction'),
			'Report Type'	=> $base->getLang('Report Type'),
			''	=> '',
			''	=> '',
			''	=> '',
			''	=> '',
		));
		$this->tpl = $tpl;
	} /*}}*/
	
	function sub_search_result($base) /*{{{*/
	{
		#die('die.. okey');
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('kasir_list_transaksi_discount_print.html');
    $tpl->defineDynamicBlock(array('row'));
		
		#$dt = $this->_get_date_param2();
		$dp  = new dateparse;
		
		$pid = str_replace("-","",@trim($this->get_var('pid')));
		$nama = $this->get_var('nama');
		$reptype = $this->get_var('reptype');
      		
		$sql = "
				SELECT 	c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
				CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
				,a.*,e.name_real as nama_petugas
				,(b.total_amount + b.total_discount) AS bill
        ,b.total_amount
        ,b.total_discount
				FROM	vbill_patient_payment_sum a,bill_patient b,regpatient c, person d, person e
				WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid AND b.create_id=e.pid
								AND c.ifirm_id IS NULL 
								--AND b.total_discount>0
		";			
		$sql .=($reptype=='disc')?" AND b.total_discount>0":"";
		$sql .=($pid!='')?" AND c.pid='".$pid."'":"";
		$sql .=($nama!='')?" AND LOWER(d.name_real) LIKE '%".strtolower($nama)."%'":"";
		
		#echo $sql;
				
			// THIS SQL is to get the total of the entire query -------------------------------------------------
				$sql_all = "SELECT 	SUM(cash) as sum_cash ,SUM(credit) as sum_credit ,SUM(insurance) as sum_insurance 
									,SUM(company) as sum_company ,SUM(downpayment) as sum_downpayment
									,SUM(transfer) as sum_transfer 
									--,SUM(cashdp) as sum_cashdp ,SUM(creditdp) as sum_creditdp
							FROM 	(".$sql.") t
									"; #echo $sql_all;
				$rs_all = $base->dbQuery($sql_all);
				$all_cash 	= $rs_all->fields['sum_cash'];
				$all_cc 	= $rs_all->fields['sum_credit'];
				$all_ins 	= $rs_all->fields['sum_insurance'];
				$all_comp 	= $rs_all->fields['sum_company'];
				$all_dp 	= $rs_all->fields['sum_downpayment'];
				$all_trans 	= $rs_all->fields['sum_transfer'];
				#$all_cashdp = $rs_all->fields['sum_cashdp'];
				#$all_ccdp 	= $rs_all->fields['sum_creditdp'];
				#$overall 	= $all_cash + $all_cc + $all_ins + $all_comp + $all_dp + $all_trans + $all_cashdp + $all_ccdp;
				$overall 	= $all_cash + $all_cc + $all_ins + $all_comp + $all_dp + $all_trans;
			// --------------------------------------------------------------------------------------------------
		
						
		#$rs = $base->dbQuery($sql);
		$p = new TeraNavbar($base);
		$maxnum = 30;
		$rs = $p->Execute($sql,$maxnum,$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		// count total pages
		$tr = $p->total_records;
		$mod_tr = $tr % $maxnum;
		$sisa = ($mod_tr!=0)?1:0;
		$pages = (($tr-$mod_tr) / $maxnum) + $sisa;
		$row = $this->get_var('row');//=='' ? 1 : $this->get_var('row')+1;
		$start = ($row * $maxnum) + 1;
		
		for ($y = 0; $y < count($links); $y++)
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		if ($rs->EOF)
		{
		  $tpl->Assign('row','');
		}
				
		if($rs->EOF)
		{
			$tpl->assign('row','<tr align="center" bgcolor="#FFFFFF"><td colspan="11">No Data</td></tr>');
		}
		$i = $start;
		$x = 1;
		while(!$rs->EOF)
		{
			// pembayaran tagihan pasien			
			$cash 	= ($rs->fields['cash']!=0)?$this->format_money($base,$rs->fields['cash']):'';
			$cc 	= ($rs->fields['credit']!=0)?$this->format_money($base,$rs->fields['credit']):'';
			$ins 	= ($rs->fields['insurance']!=0)?$this->format_money($base,$rs->fields['insurance']):'';
			$comp 	= ($rs->fields['company']!=0)?$this->format_money($base,$rs->fields['company']):'';
			$dpay 	= ($rs->fields['downpayment']!=0)?$this->format_money($base,$rs->fields['downpayment']):'';
			$trans 	= ($rs->fields['transfer']!=0)?$this->format_money($base,$rs->fields['transfer']):'';
			#$cashdp = ($rs->fields['cashdp']!=0)?$this->format_money($base,$rs->fields['cashdp']):'';
			#$ccdp 	= ($rs->fields['creditdp']!=0)?$this->format_money($base,$rs->fields['creditdp']):'';
			$bill 	= ($rs->fields['bill']!=0)?$this->format_money($base,$rs->fields['bill']):'';
			$disc 	= ($rs->fields['total_discount']!=0)?$this->format_money($base,$rs->fields['total_discount']):'';

			$tot_cash 	+= $rs->fields['cash'];
			$tot_cc		+= $rs->fields['credit'];
			$tot_ins 	+= $rs->fields['insurance'];
			$tot_comp 	+= $rs->fields['company'];
			$tot_dp 	+= $rs->fields['downpayment'];
			$tot_trans 	+= $rs->fields['transfer'];
			#$tot_cashdp += $rs->fields['cashdp'];
			#$tot_ccdp 	+= $rs->fields['creditdp'];
									
			$bgcolor = ($i%2==1)?'#F0F0F0':'#FFFFFF';
						
			#$ket = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
			$ket = $this->_get_dept_name($base,$rs->fields['current_dept_nr'],true);
			$noid = $this->get_patient_bill_no($base, $rs->fields['bpid']);
			
			
			$tpl->assignDynamic('row',array(
				'V_BGCOLOR'		=> $bgcolor,
				'VNO'			=> $noid,
				//'VTGL'          => $dp->dbtstamp2stringlong($rs->fields['bill_date']),
				'VTGL'          => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
				'VREG'			=>	$rs->fields['no_reg'],
                'VPASIEN'       => $rs->fields['name_real'],
                //'VREGPID'       => $this->get_admit_id($rs->fields['regpid']),				
				'VPID'       	=> $this->get_medical_record_id($rs->fields['pid']),				
				'VKET'			=> $ket,
				'V_AMT_CASH'	=> str_replace('Rp. ','',$cash),
				'V_AMT_CC'		=> str_replace('Rp. ','',$cc),
				'V_AMT_INS'		=> str_replace('Rp. ','',$ins),
				'V_AMT_COMP'	=> str_replace('Rp. ','',$comp),
				'V_AMT_DP'		=> str_replace('Rp. ','',$dpay),
				'V_AMT_TRANS'	=> str_replace('Rp. ','',$trans),
				#'V_UM_CASH'		=> str_replace('Rp. ','',$cashdp),
				#'V_UM_CC'		=> str_replace('Rp. ','',$ccdp),
				'PBREAK'		=> str_replace('Rp. ','',$pbreak),	
				'VURUT'			=> $i,
				
				'VBILL'			=> str_replace('Rp. ','',$bill),
				'VDISC'			=> str_replace('Rp. ','',$disc),
				'VPETUGAS'	=> $rs->fields['nama_petugas'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$i++;
		}
		
		switch($is_inp)
		{
			case 't' : $vrawat = ''.$base->getLang('Rawat Inap').''; break;
			case 'f' : $vrawat = ''.$base->getLang('Rawat Jalan').''; break;
			default  : $vrawat = ''.$base->getLang('Rawat Inap & Jalan').''; break;
		}
		// check for company.. should we count it or not?
		$total = $tot_cash + $tot_cc + $tot_ins + $tot_dp + $tot_trans + $tot_cashdp + $tot_ccdp;
		
		
		
        $tpl->Assign(array(
			'VOP'			=> "".$base->getLang('Petugas Kasir')." : ".$ops,
            'V_TIPE'        => $this->get_var('tipe', 1),
            'V_CREATE_ID'   => $this->get_var('create_id', 0),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'SID'           => MYSID,
            'LST_TITLE'     => $base->getLang('Daftar Semua Transaksi Masuk di Kasir'),
            'TGL1'          => $dp->isodate2string($dt['start']),
            'TGL2'          => $dp->isodate2string($dt['end']),
			
			'V_TOT_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$tot_cash)),
			'V_TOT_CC'		=> str_replace('Rp. ','',$this->format_money($base,$tot_cc)),
			'V_TOT_INS'		=> str_replace('Rp. ','',$this->format_money($base,$tot_ins)),
			'V_TOT_COMP'	=> str_replace('Rp. ','',$this->format_money($base,$tot_comp)),
			'V_TOT_DP'		=> str_replace('Rp. ','',$this->format_money($base,$tot_dp)),
			'V_TOT_TRANS'	=> str_replace('Rp. ','',$this->format_money($base,$tot_trans)),
			#'V_TOT_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$tot_cashdp)),
			#'V_TOT_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$tot_ccdp)),
			'VTOTAL'		=> $this->format_money($base,$total),
			
			'V_ALL_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$all_cash)),
			'V_ALL_CC'		=> str_replace('Rp. ','',$this->format_money($base,$all_cc)),
			'V_ALL_INS'		=> str_replace('Rp. ','',$this->format_money($base,$all_ins)),
			'V_ALL_COMP'	=> str_replace('Rp. ','',$this->format_money($base,$all_comp)),
			'V_ALL_DP'		=> str_replace('Rp. ','',$this->format_money($base,$all_dp)),
			'V_ALL_TRANS'	=> str_replace('Rp. ','',$this->format_money($base,$all_trans)),
			#'V_ALL_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$all_cashdp)),
			#'V_ALL_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$all_ccdp)),
			'VTOT_ALL'		=> $this->format_money($base,$overall),
			'VRAWAT'		=> $vrawat,
			
			'PAGE'			=> $this->get_var('row')=='' ? 1 : $this->get_var('row')+1,
			'PAGES'			=> $pages,
			
			'Tanggal'		=> $base->getLang('Tanggal'),
			'No. Kwitansi'	=> $base->getLang('No Kwitansi'),
			'No.RM'			=> $base->getLang('No.RM'),
			'No.Reg'		=>	$base->getLang('No.Reg'),
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'Keterangan'	=> $base->getLang('Keterangan'),
			'Pembayaran Tagihan Pasien'=> $base->getLang('Pembayaran Tagihan Pasien'),
			'Penjamin'		=> $base->getLang('Penjamin'),
			'Dari DP'		=> $base->getLang('Dari DP'),
			'Pengembalian Uang Muka'	=> $base->getLang('Pengembalian Uang Muka'),
			'Kartu Kredit'	=> $base->getLang('Kartu Kredit'),
			'JUMLAH'		=> $base->getLang('SUM'),
			'Halaman_ini'	=> $base->getLang('Halaman ini'),
			'Semua'			=> $base->getLang('Semua'),
			'Halaman'		=> $base->getLang('Halaman'),
			'dari'			=> $base->getLang('dari'),
			'Tutup'			=> $base->getLang('tutup'),
			'DAFTAR SEMUA TRANSAKSI MASUK DI KASIR'	=> $base->getLang('DAFTAR SEMUA TRANSAKSI MASUK DI KASIR'),
			'halaman_ini'	=> $base->getLang('halaman ini'),
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
}
?>
