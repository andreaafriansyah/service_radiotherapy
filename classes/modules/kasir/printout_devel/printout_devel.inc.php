<?php
/**
 * File yang berisi kelas module untuk menangani kasir.
 *
 * PHP versions 4 and 5
 *
 * Copyright (c) 2004-2005 PT. Terakorp Indonesie.
 * All rights reserved.
 *
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/17 16:14:38
 * Last edited: dadan <developer7@gmail.com>, 2006/02/27
 *
 * @package Modules
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @author Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * @copyright Copyright (c) 2004-2005 PT. Terakorp Indonesia
 * @version CVS: $Id kasir.inc, v 1.3 2005/02/18 10:45:25 firman Exp$
 * @todo
 * <pre>
 * setiap nambah jenis bill baru yg harus dirubah:
 * - tambah trigger di db:
 * - tambah row di tbl bill_patient_header
 * </pre>
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

/**
 * Kelas untuk menangani pekerjaan kasir.
 *
 * @package Modules
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @author Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * @copyright Copyright (c) 2004-2005 PT. Terakorp Indonesia
 * @version Release: teraMedik v1.2
 */
class printout_devel extends kasir
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Kasir';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    /**
     * GMTID untuk biaya administrasi rawat inap (hard code).
     *
     * @var int
     * @access protected
     */
    // }}}
    // {{{ Constructor

	var $nextRowMax = 40;
    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function printout_devel(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.printout_devel: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.printout_devel: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_flow($base);
        }
    }
    // }}}

    // {{{ sub_printout_bill()

    /**
     * Tampilkan lembar tagihan pasien.
     *
     * @see _fill_preview_bill()
     * @author Firman Wandayandi <firman@php.net>
     */
    function sub_printout_bill(&$base)
    {
        #$tpl = $base->_get_tpl('print_biaya_pelayanan.html');
				$tpl = $base->_get_tpl('print_biaya_pelayanan_rekap.html');
        $this->_fill_preview_bill($base, $tpl, false, true);
        return;
    }

	function sub_printout_bill_buttons($base)
	{
		$tpl = $base->_get_tpl('bill_print_buttons.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$bpid = $this->get_var('bpid');
		
		$tpl->assign(array(
			'PID'		=> $pid,
			'REGPID'	=> $regpid,
			'BPID'		=> $bpid,
			'PTIPE'		=> $this->get_var('tipe'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
  // {{{ _fill_preview_bill()

  /**
   * Assign template blocks and/or variables.
   *
   * @param object $base An instance of Base object.
   * @param object $tpl An instance of TeraTemplate object.
   * @param bool $is_printable (optional) Tell the whether preview page is
   *                                      printable or not.
   *
   * @access private
   * @since 2004/10/11 16:36:37
   * @author Firman Wandayandi <firman@php.net>
   */
  function _fill_preview_bill(&$base, &$tpl, $is_printable = false, $is_rekap = false, $is_eval = false)
  {
    // Don't delete! Debug purpose.
    #$base->kcfg['soft_error'] = true;
    #$base->db->debug = true;

    # group akses : 15 dan 34 untuk keuangan
		$akses_radiologi = false;
		if($_SESSION['userdata']->group && is_array($_SESSION['userdata']->group)) foreach($_SESSION['userdata']->group as $wgid) { 
				if($wgid == 15 || $wgid == 34) {
						$akses_radiologi = true;
				}
		}
	        if($_SESSION['userdata']->pid == -1043 || $_SESSION['userdata']->pid == 1000 || $_SESSION['userdata']->pid == 2 || $_SESSION['userdata']->pid == -1404)
			$show_cost_dr = true;
							
		$tpl->assign('NEXT_BR','');
		$visiteListed = array();
		$alatListed = array();
		$rowmax = 34; 
		
		$rp = 'Rp.';
		
		if($_SESSION['is_inpatient']=='f')
		{
			$tpl_print = $base->_get_tpl('print_tpl_jalan.html');
		}
		else
		{
			$tpl_print = $base->_get_tpl('print_tpl.html');
		}
	
    	$tpl_print->defineDynamicBlock('page');
    
		//jika reload filter lagi tampilannya
		$reload = $this->get_var('reload');		
		$grpname = $this->get_var('grpname','no');
		$vg_tipe =  $this->get_var('tipe', 'a');
		$vresep = $this->get_var('vresep','no');
		$detailra = $this->get_var('detailra','no');
		
		if($reload==1)
		{
			$print = $this->get_var('toprint', array());
			$to_print = '0';
			foreach($print as $p => $i)
			{
				$to_print .= ','.$p;
			}
			$to_print .= ',9,13,14';
			$sql_to_print = " AND bphid IN (".$to_print.") " ;
			
			// not0 = jangan tampilkan yang tidak ditagih
			$payable = $this->get_var('payable','all');
			if($payable == 'not0')
			{
				if($vg_tipe=='a')
					$sql_to_print .= " AND amount > 0 ";
				elseif($vg_tipe=='b')
					$sql_to_print .= " AND potongan > 0 ";
			}	
		}	
		
				
    // Dirty hack to know total pages. Just get the number of pages.	
    if (!$is_eval) {		
    	ob_start();
    	$xtpl = $tpl;
    	$this->_fill_preview_bill($base, $xtpl, $is_printable, $is_rekap, true);
    	$this->_printTotalPages = $this->_printPageNumber;
    	ob_clean();
    }

	// NAMPILIN CREDIT NOTE, kalo ada. : Dadan
	// ----------------------- start credit note ----------------------- //
	/*
	$sql_1 = "SELECT DATE(a.cbidate) AS cbidate,
					COALESCE(c.bill_type||'-'||c.bill_no,'-') AS bill,
					format_rm(d.pid) AS mrno,e.name_real,b.credit,f.name_real AS inputby,
					(CASE WHEN COALESCE(a.is_closed,'f') THEN 'YES' ELSE 'NO' END) AS status, a.cbiid
					,a.form_id
			FROM 	cashbank_inout a, cashbank_inoutdetail b , bill_patient c, regpatient d, person e, person f
			WHERE 	a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
					AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid AND a.create_id=f.pid
					AND d.regpid=".intval($this->get_var('regpid'));
	$rs_1 = $base->dbQuery($sql_1);
	if(!$rs_1->EOF)
	{
		$tpl_cn = $base->_get_tpl('credit_note_print_on_bill.html');
		$tpl_cn->defineDynamicBlock('row');
		$dps = new dateparse;
		$tot_cn = 0;
		while(!$rs_1->EOF)
		{
			$tot_cn += $rs_1->fields['credit'];
			$tpl_cn->assignDynamic('row',array(
				'VCN'		=> $rs_1->fields['form_id'],
				'VDATE'		=> $dps->dbtstamp2string($rs_1->fields['cbidate']),
				'VINPUTBY'	=> $rs_1->fields['inputby'],
				'VAMOUNT'	=> $this->format_money($base, $rs_1->fields['credit']),
			));
			$tpl_cn->parseConcatDynamic('row');
			$rs_1->moveNext();
		}

		$tpl_cn->assign(array(
			'TOT'	=> $this->format_money($base, $tot_cn),
		));
		
		$tpl->assign('TPL_CN'	, $tpl_cn , 'template');
	}
	else
	{
		$tpl->assign('TPL_CN'	, '');
	}
	*/
	// ----------------------- END credit note ----------------------- //
	
	$tpl->assign('TPL_CN'	, '');
	
    $this->_printPageNumber = 1;
    // Assign first page page number.
    $tpl->assign(array(
    	'PAGENUM' 	=> $this->_printPageNumber,
			'TOTPAGES'	=> $this->_printTotalPages
   	));
	
    $tpl->defineDynamicBlock(array(
      'row_sub_detail',
      'row_total_tagihan',
      'row_firm_bill',
      'row_potongan',
      'row_pembayaran',
      'row_pembayaran_detail',
      'row_patient_bill',
      'row_back_deposit',
      'row_bawah',
      
    ));
		$vg_regpid = (int) $this->get_var('regpid');
		$vg_pid = (int) $this->get_var('pid');
		$vg_bpid = (int) $this->get_var('bpid');
		$vg_tipe =  $this->get_var('tipe', 'a');
		$drug_mode = $this->get_var('drug_mode','0');
	
	//FIRM INFO
		$firm_member = $base->dbGetOne("SELECT firm_member FROM regpatient WHERE regpid=".$vg_regpid);
		$is_askes = $base->dbGetOne("SELECT a.is_askes FROM insurance_firm a, regpatient b WHERE a.ifirm_id=b.ifirm_id AND b.regpid=".$vg_regpid);
		if($is_askes=='t')
		{
			$tpl->assign(array(
				'VTD_SKB' 		=> '<td width="12%" class="bgborder1"><strong>Skb</strong></td>',
				'VTEXTJML'		=> 'IUR&nbsp;BAYAR',
			));
		}
		else
		{
			$tpl->assign(array(
				'VTD_SKB' 		=> '',
				'VTEXTJML'		=> '&nbsp;Jml&nbsp;',
			));
		}
	//cara bayar penjamin
		$ins_pay_type = $base->dbGetOne("SELECT ins_pay_type FROM regpatient WHERE regpid=".$vg_regpid);
		
    //2005_03_16:luki: ngga jadi, karena line sudah di input dari trigger
    /*
    //2005_03_10:luki: kalo rawat jalan & dokter maka breakdown 
    //jadi ada tarif rumah sakit
    //1=rawat jalan
    $cek_tipe_admit = $this->get_admit_type($base,$vg_regpid);
    //array dari bphid yg ada perlakuan khusus
    $bphid_dokter_tarif = array(6);
    */
	
	//check mcu atau bukan ?
    $ismcu = false;
    $sql_mcu = "SELECT b.paket_name,b.tarif,c.reg_date,(SELECT hdrname FROM bill_patient_header WHERE bphid=27) as hdrname
                FROM mcu_pasien a,mcu_paket b,regpatient c
                WHERE a.mpid=b.mpid AND a.regpid=c.regpid AND a.regpid=$vg_regpid";
    $rsmcu = $base->dbQuery($sql_mcu);
    if (!$rsmcu->EOF)$ismcu = true;

	/*------------------------------------SET FALSE BY dadan------------------------------------------*/
										$isMcu = false;
	/*------------------------------------SET FALSE BY dadan------------------------------------------*/



	/*
	 * Author 		: Terakorp
	 * Modifier		: Dadan <developer7@gnail.com>
	 */ 
    $sql_x = "SELECT * FROM (
            SELECT 	a.bprid,a.regpid,a.bpid
					--,a.bphid
					,(CASE WHEN a.bphid=25 THEN 7 
						WHEN  a.bphid=10 THEN 9 
						WHEN  a.bphid=11 THEN 9
						WHEN  a.bphid=12 THEN 9 
						ELSE a.bphid END) AS bphid
					,a.bill_id,a.coaid,a.amount,a.numcount,a.discount,a.title
					, (CASE WHEN a.bphid = 5 THEN (SELECT z.rad_group_name || ' - ' || y.jenis_periksa FROM radiologi_order x, radiologi_setup y, radiologi_group z WHERE z.rgrid=y.rgrid AND x.rsid=y.rsid AND x.roid=a.bill_id) ELSE a.description END) as description
					,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
					,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type
					--,b.hdrname
					,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7) 
						WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
						ELSE b.hdrname END) AS hdrname
					,b.no_urut, a.cost_dr, a.sales_rs  
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid 
									AND a.is_paket='f'
									/* Blocked by Dadan */
									--AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
									/* Blocked by Dadan */
									
						 			--AND (a.bpid IS NULL OR a.is_billed='f') 
									";
						
		#if ($vg_tipe == 'b')$sql_x .= ' AND a.discount != 0';
		$sql_x .= " AND a.regpid='$vg_regpid'";
		if($this->get_var('detail')=='')
		{
				$sql_x .= " AND a.bphid<>16 AND a.bphid<>29 AND a.bphid<>6 AND a.bphid<>14";
				
				if($vresep=='yes')		 // jika ingin nampilin resepnya aja
				{
					$sql_x .= "UNION ALL 
												(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,16 AS bphid,-1 as bill_id,NULL as coaid,
																	SUM(a.amount) as amount, 1 AS numcount, sum(a.discount) as discount,NULL as title, 
																	'RESEP No.<b>'||c.no_resep||'</b> Tgl. '||to_char(c.tanggal,'dd-mm-YYYY') as description,
																	NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,
																	null as input_date,
																	NULL as gmtid,sum(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,a.bill_type,
																	SUM(a.potongan) as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Perawatan' as hdrname,0 as no_urut
							, SUM(a.cost_dr) as cost_dr, SUM(a.sales_rs) as sales_rs 
												FROM 	bill_patient_row a, transaksi_d b, transaksi c
												WHERE a.bill_id = b.kode_trans_d AND
															b.kode_trans = c.kode_trans AND
															a.bpid='$vg_bpid' AND 
															a.bphid='16' AND 
															a.is_paket='f'
												GROUP BY c.no_resep ,a.bill_type,c.tanggal)";
				}
				else // jika ingin menampilkan detail obatnya
				{
					$sql_x .= "UNION ALL 
												(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,bill_id as bill_id,NULL as coaid,sum(amount) as amount,
															numcount,
															sum(discount) as discount,NULL as title,
															description as description,
															NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,
															input_date as input_date,
															NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,bill_type,
															potongan as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Perawatan' as hdrname,0 as no_urut
							, SUM(cost_dr) as cost_dr, SUM(sales_rs) as sales_rs 
												FROM 	bill_patient_row 
												WHERE 	bpid='$vg_bpid' and bphid='16' AND is_paket='f'
												GROUP BY bphid,description,bill_id,bill_type , numcount , potongan,input_date)";
				}
														
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,'Biaya Obat & Alkes Operasi Keseluruhan' as description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,NULL as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,bill_type,
											NULL as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Operasi' as hdrname,0 as no_urut
							, SUM(cost_dr) as cost_dr, SUM(sales_rs) as sales_rs 
								FROM 	bill_patient_row 
								WHERE 	bpid='$vg_bpid' and bphid='29' AND is_paket='f'
								GROUP BY bphid,bill_type)
				";
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,description AS description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,NULL as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,bill_type,
											NULL as potongan,NULL as bphid_type,'Consultation Fee' as hdrname,0 as no_urut
							, SUM(cost_dr) as cost_dr, SUM(sales_rs) as sales_rs 
								FROM 	bill_patient_row
								WHERE 	bpid='$vg_bpid' and bphid='6' AND is_paket='f'
								GROUP BY bphid,description,bill_type)
				";
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,description AS description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,input_date as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,bill_type,
											potongan,NULL as bphid_type,'In Neonatal Room Charge' as hdrname,0 as no_urut
							, SUM(cost_dr) as cost_dr, SUM(sales_rs) as sales_rs 
								FROM 	bill_patient_row
								WHERE 	bpid='$vg_bpid' and bphid='14' AND is_paket='f'
								GROUP BY bphid,description,bill_id,input_date,bill_type,potongan)
				";
		}
		
		if($_SESSION['is_inpatient']<>'f')
		$sql_x .= "
        UNION ALL
            SELECT a.bprid,a.regpid,a.bpid
									,9 AS bphid
									,a.bill_id,
									NULL as coaid,SUM(a.amount) AS amount,a.numcount,a.discount as discount,
									a.title,'Jasa Tim Operasi' as description,
									NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
									NULL as create_id,NULL as create_time,
									NULL as input_date,NULL as gmtid,SUM(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,
									NULL as is_paid,a.bill_type,NULL as potongan,NULL as bphid_type
									,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7)
										WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
										ELSE b.hdrname END) AS hdrname
									,b.no_urut, SUM(a.cost_dr) as cost_dr, SUM(a.sales_rs) as sales_rs  
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid 
									--AND (a.bpid IS NULL OR a.is_billed='f') 
									AND a.regpid='$vg_regpid' AND title='asisten'  AND a.is_paket='f'
						GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
										,a.bprid,a.bpid,a.bill_id,a.doctor_id,a.discount,bill_type
				";
		$sql_x .= "
            ) a ORDER BY a.no_urut,a.input_date";

	
    //if($this->get_var('detail')=='yes')$sql=$old_sql;
		$sql = "SELECT * FROM ({$sql_x})x WHERE x.bphid NOT IN (39) ";		
		$sql .= " AND (x.bpid='".$vg_bpid."' OR (x.bpid IS NULL AND x.bphid='32'))"; // bphid 32 = paket mcu
		#$sql .= " AND x.bpid=".$vg_bpid;
		
		if($drug_mode=='1') // 1 = detail without drug & medical supply
		{
			$sql .= " AND x.bphid NOT IN(16,40)";
		}
		elseif($drug_mode=='2') // 2 = drug & medical supply only
		{
			$sql .= " AND x.bphid IN(16,40)";
		}
		
		$sql .= $sql_to_print;
		#if($_SESSION['userdata']->pid == 2) 
		#$sql .= " ORDER BY x.bphid";

		$sql_summary = $sql;

		if($grpname=='yes')
		{
			/*$sql = "SELECT 	NULL AS bprid,xx.regpid,xx.bpid ,xx.bphid ,NULL AS bill_id, NULL AS coaid,
											SUM(xx.amount) AS amount,SUM(xx.numcount) as numcount,SUM(xx.discount) as discount,
											xx.title,xx.description,
											xx.doctor_id,xx.is_billed,NULL as modify_id,NULL as modify_time,
											NULL as create_id,NULL as create_time,
											NULL as input_date,NULL as gmtid,SUM(xx.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,
											NULL as is_paid,xx.bill_type,SUM(xx.potongan) as potongan,NULL as bphid_type
											,xx.hdrname
											,xx.no_urut
							FROM (".$sql.") xx
							GROUP BY xx.regpid,xx.bpid ,xx.bphid , 
											xx.title,xx.description,
											xx.doctor_id,xx.is_billed
											,xx.hdrname,xx.bill_type
											,xx.no_urut 
							ORDER BY xx.no_urut";*/
			# ikal
			$sql = "SELECT 	NULL AS bprid,xx.regpid,xx.bpid ,xx.bphid ,NULL AS bill_id, NULL AS coaid,
											SUM(CASE WHEN xx.numcount<0 THEN ('-' || xx.amount)::numeric ELSE xx.amount END) AS amount,
											SUM(xx.numcount) as numcount,SUM(xx.discount) as discount,
											xx.title,xx.description,
											xx.doctor_id,xx.is_billed,NULL as modify_id,NULL as modify_time,
											NULL as create_id,NULL as create_time,
											NULL as input_date,NULL as gmtid,
											SUM(CASE WHEN xx.numcount<0 THEN ('-' || xx.real_amount)::numeric ELSE xx.real_amount END) as real_amount,
											NULL as ifirm_id,NULL as jkid,
											NULL as is_paid,xx.bill_type,SUM(xx.potongan) as potongan,NULL as bphid_type
											,xx.hdrname
											,xx.no_urut
											, SUM(xx.cost_dr) as cost_dr, SUM(xx.sales_rs) as sales_rs 
							FROM (".$sql.") xx
							GROUP BY xx.regpid,xx.bpid ,xx.bphid , 
											xx.title,xx.description,
											xx.doctor_id,xx.is_billed
											,xx.hdrname,xx.bill_type
											,xx.no_urut 
							ORDER BY xx.no_urut";
		}
		
    #if($_SESSION['userdata']->pid == 2) echo '$grpname : ' . $grpname . '<br><pre>'.($sql).'</pre>';
/*}}}*/

    $res = &$base->dbQuery($sql);

    // Calculate subtotal for all bill headers.
    $subtotal = array();
    $subtotalPerusahaan = array();

    // empty rows.
    if ($res->EOF && !$ismcu) {
        $tpl->assign('row_sub_detail', '');
    } else {
        while ($row = $res->fetchRow()) {
		#if($_SESSION['userdata']->pid == 2) echo $row['bphid'] . ' :: ' . ($base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=".$row['bphid']))  . ' :: ' . $row['amount'] . '<br>';
            $subtotal[$row['bphid']] += $row['amount'];
						# ikal
#						$subtotal[$row['bphid']] += ($row['numcount']<0) ? @intval('-' . $row['amount']) : $row['amount'];
            $subtotalPerusahaan[$row['bphid']] += $row['potongan'];
        }

        $res->moveFirst();
    }
		#if($_SESSION['userdata']->pid == 2) echo $totbayar . '<br>';
    $this->_fill_printout_biayapelayan($base, $tpl, $totbayar, $sisa);
		#if($_SESSION['userdata']->pid == 2) echo $totbayar;

    $d = new DateParse;
    $osub = '';
    $paramedisListed = false;
    $ifirm_id_m = 0;
    $totbayar_firm = 0;
    $totPotongan = 0;
    $rowno = 1;
	
	//echo "<h2>TEST 0 </h2>";
    //START PAU 2007_02_20: coba group by ...
    $arr_groupby = array();
    if (!$res->EOF)
    {
      $sql_groupby = "SELECT sum(potongan) AS total_potongan,bphid 
                      FROM ({$sql_x})x GROUP BY bphid";
      $rs_groupby = $base->dbquery($sql_groupby);
      while (!$rs_groupby->EOF)
      {
        $arr_groupby[$rs_groupby->fields['bphid']] = $rs_groupby->fields['total_potongan'];
        $rs_groupby->moveNext();
      }

    }
    //EBD PAU 2007_02_20: coba group by ...
/*
echo '<pre>';
print_r($subtotal);
echo '</pre>';	
*/
    while (!$res->EOF) {
      if ($osub != $res->fields['bphid']) {
        if ($rowno % 2 == 1) {
          $c1='top2'; $c2='';
        } elseif ($rowno %2 == 0) {
          $c1='top1'; $c2='between1';
        }

	# hanya untuk kedoya tercinta
	if($res->fields['hdrname']=='Biaya Kamar OT') $res->fields['hdrname'] = 'Biaya OT';
	elseif($res->fields['hdrname']=='Visite') $res->fields['hdrname'] = 'Biaya Visite';
	#if($_SESSION['userdata']->pid==2) echo '|'.$res->fields['hdrname'].'|<br>';
	#echo '|'.$res->fields['hdrname'].'|<br>';
/* ------------------------- SUBTOTAL buat perusahaan  ------------------------- */

        if ($vg_tipe == 'b') {
            $subtotal = $subtotalPerusahaan;
        }

/* ----------------------------------------------------------------------------- */
		/*
		$sql_pt = "SELECT sum(potongan) FROM ({$sql_x})x WHERE bphid=".$res->fields['bphid'];
		$pt = $base->dbGetOne($sql_pt);
		*/
				
		//luki 2007_01_22: if condisi dulu, baru eksekusi!!!!
		if (($is_rekap) || ($_SESSION['is_inpatient']<>'f'))
		{
			  //START PAU 2007_02_20: coba group by ...
			  /*
			  echo "<h2>TEST {$res->fields['bphid']}</h2>";
				  $sql_pt = "SELECT sum(potongan) FROM ({$sql_x})x WHERE bphid=".$res->fields['bphid'];
				  $pt = $base->dbGetOne($sql_pt);
			  */
			  $pt = $arr_groupby[$res->fields['bphid']];
			  //END PAU 2007_02_20: coba group by ...
			  #if($_SESSION['userdata']->pid == 2) echo $res->fields['bphid'] . ' :: ' . $subtotal[$res->fields['bphid']] . '<br>';
			  $fmt_subtotal = Modules::format_money($base, $subtotal[$res->fields['bphid']], false, 2, true);
			  $fmt_subtotal = str_replace(',00',',-',$fmt_subtotal);			  
		}
				
		if($is_askes=='t')		
		{
			$dsc = $res->fields['discount'];
			$discount = Modules::format_money($base, $dsc);
			$discount = str_replace('Rp. ','',str_replace(',00',',-',$discount));
		}
		
		/*
        $fmt_subtotal = Modules::format_money2($base, $subtotal[$res->fields['bphid']] - $pt - $dsc);
        $fmt_subtotal = str_replace(',00',',-',$fmt_subtotal);
		*/
		
		#if(!$is_rekap) 
		#	$fmt_subtotal = '';
		if($_SESSION['is_inpatient']=='f') {
			//$fmt_subtotal = '';
		}
		
		#$arr_exc = array(4,25,16,29,30);
		#echo $res->fields['bphid'].' : '.$res->fields['hdrname'].'<br><br>';
		#$arr_exc = array(1,2,3,4,5,6,7,8,14,25,16,29,30,34,40,9,24,17,48); 
		//$arr_exc = array(1,2,3,4,5,6,7,8,14,25,16,29,30,34,40); // kel tuk invoice header saja
		$arr_exc = array(1,2,3,4,5,6,7,8,12,14,25,16,29,30,31,34,40, 42 ,9,24,17,48);
		if($is_rekap && !in_array($res->fields['bphid'],$arr_exc))
		{
			$fmt_subtotal = '';
			#echo $fmt_subtotal.' : '.$res->fields['bphid'].'<br>';
		}
/*        $bsub = sprintf(
          '<tr>' . "\n" .
            '<td class="%s">&nbsp;</td>' . "\n" .
//            '<td class="%s">&nbsp;</td>' . "\n" .
            '<td class="%s" align="left" colspan="4">' . "\n" .
              	'<strong>&nbsp;%s:</strong>' . "\n" .
            '</td>'. "\n" .
            '<td class="%s" align="right">' . "\n" .
              	'<strong>%s</strong>' . "\n" .
            '</td>' . "\n" .
          '</tr>',
          $c1, $c2, $c2, strtoupper($res->fields['hdrname']), $c2, $fmt_subtotal);
*/		
		//echo "is_askes : ".$is_askes."<br>";
		//echo "discount : ".$discount."<br>";
		if($is_askes != 't')
		{
			if ($is_rekap) 
			{
				$bsub = sprintf(
				'<tr>
					<td class="%s" align="left" colspan="4"> <strong> %s:<strong> </td>
					<td class="%s" align="right" nowrap> %s </td>
				</tr>',
				$c1, strtoupper($base->getLang($res->fields['hdrname'])), /*$rp,*/ $c2, $fmt_subtotal);
			} else {
				//if($_SESSION['is_inpatient']=='f' && $this->get_var('printable')) $cspan = 2; else $cspan = 4; # kbutuhan untuk subtotal
				
				$bsub = sprintf(
				'<tr>' . "\n" .
					'<td class="%s" align="left" colspan="4">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .				
					'<td class="%s" align="right" nowrap><b>' . "\n" .
					'%s' . "\n" .
					'</b></td>' . "\n" .
				'</tr>',
				 $c2, ucfirst(strtoupper($base->getLang($res->fields['hdrname']))) , $c2, ($fmt_subtotal=='')?'&nbsp;':$fmt_subtotal);

			}      
		}
		elseif($is_askes=='t')
		{
			if ($is_rekap) 
			{
				$bsub = sprintf(
				'<tr>' . "\n" .
	//           	'<td class="%s">&nbsp;</td>' . "\n" .
					'<td class="%s" align="left" colspan="3">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .
					'<td class="%s">&nbsp;</td>' . "\n" .
					
					'<td class="%s" align="right" nowrap>' . "\n" .
					'%s' . "\n" .
					'</td>' . "\n" .
				'</tr>',
				$c1, ucfirst(strtoupper($res->fields['hdrname'])), $c2, $c2, $fmt_subtotal);
			} 
			else 
			{
				$bsub = sprintf(
				'<tr>' . "\n" .
	//				'<td class="%s">&nbsp;</td>' . "\n" .
	//           	'<td class="%s">&nbsp;</td>' . "\n" .
					'<td class="%s" align="left" colspan="4">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .				
										
					'<td class="%s" align="right" nowrap>' . "\n" .
					'%s' . "\n" .
					'</td>' . "\n" .
				'</tr>',
				//$c1, 
				$c2, ucfirst(strtoupper($res->fields['hdrname'])), $c2, $fmt_subtotal);
				
			}
		}
		
        $rowno++;
        $osub = $res->fields['bphid'];
        $tpl->assignDynamic('row_sub_detail',array(
          'BSUBDETAIL' => $bsub
        ));

        $tpl->parseConcatDynamic('row_sub_detail');
				
        if ($rowno >= $rowmax) {
          $nextpage = true;
        }
				
        // Check for next page and printable version.
        if ($nextpage && $is_printable) {
          $blank_blocks = array(
            'row_total_tagihan',
            'row_firm_bill',
            'row_potongan',
            'row_pembayaran',
            'row_pembayaran_detail',
            'row_patient_bill',
            'row_back_deposit',
            'row_bawah',
          );
					
          $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                  $blank_blocks, true);
          $nextpage = false;
		  		$rowmax = $this->nextRowMax;
          $rowno = 1;
        }
				
      } else {
        $bsub = '';
      }

      // Get bill item name.
      $coaid = $rs->fields['coaid'];
      $item = '';
      if ($coaid) {
        $item = $base->dbGetOne("SELECT coacode FROM gl_coa WHERE coaid=$coaid");
      }

      // Get maximum firm id.
      if ($res->fields['ifirm_id'] !== null) {
        $ifirm_id_m = max($ifirm_id_m, $res->fields['ifirm_id']);
      }

      // Calculate total bill.
      //$totbayar += $res->fields['real_amount'];     // all bill.
      $totbayar_firm += $res->fields['discount'];   // firm bill.
      $totPotongan += $res->fields['potongan'];     // total discount.

      // Sets for unit.			
      $numcount = round((float) $res->fields['numcount'], 1);						
      # ikal
			/*if ($numcount > 1) {
        $unit = $numcount;
      } else {
        $unit = 1;
      }	*/		
			$unit = $numcount;
			$ketRetur = "";
			if($unit<0) $ketRetur = " (Retur)";
		
	  if($res->fields['numcount']==0 || $res->fields['numcount']=='' || empty($res->fields['numcount']))
	  {
	  	$bhrgsatuan = '0,00';
	  }
	  else
	  {
	  	if($vg_tipe=='b') // harga satuan buat perusahaan
			$bhrgsatuan = $this->format_money($base,
											floatval($res->fields['potongan'] /
											$res->fields['numcount']), false, 2, true);
		else // harga satuan buat pasien
			$bhrgsatuan = $this->format_money($base,
											floatval($res->fields['amount'] /
											$res->fields['numcount']), false, 2, true);
	  }
      $bhrgsatuan = str_replace(',00', ',-', $bhrgsatuan);
	  

/*    $amount = $this->format_money($base, $res->fields['amount'], false, 2, true);
      $luki_amount = $res->fields['amount'];
*/
	  //$amount = str_replace('Rp. ', '', str_replace(',00', ',-', $amount));
	  # by ddn @05-02-15
	  if($vg_tipe=='b') // GA USAH dipake 
	  {
	  	$bhrgsatuan = str_replace(',00', ',-', ($bhrgsatuan));
	    $amount = $this->format_money($base, $res->fields['potongan'], false, 2, true);
      	$luki_amount = $res->fields['potongan'];
	  }
	  else
	  {	# ddn @05-02-16  10:40
			$btipe = $res->fields['bill_type'];
			if($btipe == 'f' || $btipe =='d' || $btipe =='s' || $is_askes=='t')// if FOC or Discount
			{
					$amount = $this->format_money($base, $res->fields['amount'], false, 2, true);
					$luki_amount = $res->fields['amount'];
			}
			else// normal
			{
					$amount = $this->format_money($base, $res->fields['amount'], false, 2, true);
					$luki_amount = $res->fields['amount'];
			}
	  }
		
    /* 2005_03_16:luki: ngga jadi
       
      //2005_03_10: cek bila utk dokter maka ada tambahan line khusus
      if (($cek_tipe_admit == 1) && (in_array($res->fields['bphid'],$bphid_dokter_tarif)))
      {
        //cari persentase sharing rs
        $sql = "SELECT share_konsul FROM emp a WHERE a.pid=".intval($res->fields['bill_id']);
        $persen = floatval($base->dbGetOne($sql));
        $amount = @number_format(round(($luki_amount*$persen/100),-3),0,',','.');
        $bhrgsatuan = $amount;
      }
      
    */
	/* TAMBAHAN nama dokter untuk tindakan medis pengen ditampilin
	*/
		if($res->fields['bphid']==3 && !empty($res->fields['bill_id']))
		{
			$sql = "SELECT get_doctor_name(doctor_id) FROM patient_tindakan WHERE ptid=".$res->fields['bill_id'];
			$dok_tindakan = $base->dbGetOne($sql);
			if($dok_tindakan!='')
				$dok_tindakan = " [".$dok_tindakan."] ";
		}
		else
		{
			$dok_tindakan = '';
		}
	
	
	/*-----END of tambahan -----*/
      $date = $is_printable ?
              $d->dbtstamp2europedate($res->fields['input_date']) :
              $d->dbtstamp2europedatelong($res->fields['input_date']);
      if(empty($date))$date='&nbsp;';
	  //$billtype = ($res->fields['bill_type']=='f')?" [FOC]":"";
	  //$billtype = ($res->fields['bill_type']=='d')?" [Disc]":$billtype;
	  $dtl = $this->get_var('detail');
	  //$ptngn = ($dtl=='yes')?$res->fields['potongan']:$res->fields['pot'];
	  // Dadan : MENENTUKAN JENIS DISCOUNT
	  $ptngn = $res->fields['discount'];
	  #echo 'test : '.$billtype.' - '.$res->fields['bill_type']."<br>";
	  switch($res->fields['bill_type'])
	  {
	  	case 'f':
			$billtype = " [FOC ".$this->format_money($base,$ptngn)."]";
			break;
		case 's':
			$billtype = " [Disc. ".$this->format_money($base,$ptngn)."]";
			break;
		case 'd':
			$billtype = " [Disc ".$this->format_money($base,$ptngn)."]";
			break;
		default:
			$billtype = "";
	  }
/*      $bsubdetail = sprintf(
        '<tr>'."\n".
          '<td class="{SD_C1}">%s</td>'."\n".
          '<td class="{SD_C2}">&nbsp;%s</td>'."\n".
          '<td class="{SD_C2}">&nbsp;%s</td>'."\n".
          '<td class="{SD_C2}" align="center">%s</td>'."\n".
          '<td class="{SD_C2}" align="right">%s</td>'."\n".
          '<td class="{SD_C2}" align="right">%s</td>'."\n".
        '</tr>',
        $date, $item, ucwords($res->fields['description']).$billtype,
        $unit, $bhrgsatuan, $amount);
*/		
		if ($is_rekap && in_array($res->fields['bphid'], $this->_billHeaderRekapException)) {
			// Do nothing	
		} 
		else 
		{
			if ($is_rekap) 
			{
			
				// Rekap mode, Biaya dokter visite saja.
				if ($res->fields['bphid'] == 8) {
					if (in_array($res->fields['doctor_id'], $visiteListed)) {
						$res->moveNext();
						continue;
					}
					$visiteListed[] = $res->fields['doctor_id'];
					$visiteQuery = 'SELECT COUNT(1) AS quantity, SUM(discount + amount) as total FROM bill_patient_row WHERE regpid = ' . $vg_regpid . ' AND doctor_id = ' . $res->fields['doctor_id'] . ' AND bphid = 8';
					list($unit, $amount) = $base->db->getRow($visiteQuery);
					$amount = $this->format_money($base,$amount, false, 2, true);
				} 
				
				elseif ($res->fields['bphid'] == 2) 
				{
					if (in_array($res->fields['description'], $alatListed)) {
						$res->moveNext();
						continue;
					}
					$alatListed[] = $res->fields['description'];
					$alatQuery = 'SELECT COUNT(1) AS quantity, SUM(discount + amount) as total 
												FROM bill_patient_row 
												WHERE regpid = ' . $vg_regpid . ' AND 
															description = \'' . $res->fields['description'] . '\' AND bphid = 2';
					list($unit, $amount) = $base->db->getRow($alatQuery);
					$amount = $this->format_money($base,$amount, false, 2, true);
				}
				
				else if ($res->fields['bphid'] == 7 && substr($res->fields['description'], 0, 15) == 'Biaya Paramedis') 
				{
				// Rekap mode, biaya paramedis saja.
					if ($paramedisListed) 
					{
						$res->moveNext();
						continue;
					}
					$amount = $base->dbGetOne("SELECT SUM(discount + amount) as total 
																		 FROM bill_patient_row 
																		 WHERE regpid = $vg_regpid AND bphid = 7 AND 
																		 			 description LIKE 'Biaya Paramedis%'");
					#$unit = '';
					$amount = $this->format_money($base,$amount, false, 2, true);
					$res->fields['description'] = ''.$base->getLang('Biaya Paramedis').'';
					$paramedisListed = true;
				}
				
				if($res->fields['bphid']==7)
					$lama_rawat = "(".$unit." ".$base->getLang('Hari').")";
				else
					$lama_rawat = '';
					
				if($res->fields['bphid'] == 8) 
					$jum_visite = "(".$unit.")";
				else
					$jum_visite = "";
				
				$amount = str_replace(",00",",-",$amount);
					
				$bsubdetail = sprintf(
					'<tr>'."\n".
						'<td class="{SD_C2}" colspan="1">&nbsp;%s</td>'."\n".
						'<td class="{SD_C2}" align="right">%s</td>'."\n".
						//'<td class="{SD_C2}" align="right">%s</td>'."\n".
						/*'<td class="{SD_C2}" align="right">%s</td>'."\n".*/
						'<td class="{SD_C2}" align="right" nowrap>%s</td>'."\n".
					'</tr>',
					ucfirst(strtolower($res->fields['description'] . ' ' . $ketRetur)).$billtype.$lama_rawat.$jum_visite
					,$unit
					," "
					/*, $rp*/
					, $amount
					);			
			} 
			else 
			{ // ----- DETAIL BILL --------------------------------------------			
				
					$amount = str_replace(",00",",-",$amount);
					
					// untuk yang SELISIH KELAS JAMINAN, untuk perusahaannya tampilin nama bill dengan nama kelas yang dijamin
					if($res->fields['bphid'] == 7 && $res->fields['jkid'] > 0 && $vg_tipe=='b')
					{
						$kelas = $base->dbgetone('SELECT class_name 
												  FROM vhotel_allbed a, patient_bed_usage b 
												  WHERE a.hbid = b.hbid and b.pbuid = '.$res->fields['bill_id']);
						$kelas_dijamin = $base->dbgetone('SELECT class_name 
														  FROM hotel_class
														  WHERE hcid = '.$res->fields['jkid']);
						
						$res->fields['description'] = str_replace($kelas,$kelas_dijamin,$res->fields['description']);
					}
					
					if($detailra == 'yes' && $res->fields['bphid'] == '16') // jika ingin memunculkan detai racikan
					{
						$rs_detrac = $base->dbquery("SELECT nama_barang,banyak,kode_satuan FROM transaksi_puyer_d WHERE kode_trans_d = ".$res->fields['bill_id']);
						
						while(!$rs_detrac->EOF)
						{
							$det_rac.='<br> - <i>'.$rs_detrac->fields['nama_barang'].' ('.round($rs_detrac->fields['banyak'],0).' '.$rs_detrac->fields['kode_satuan'].')</i>';
							$rs_detrac->movenext();
						}
						$res->fields['description'] .= $det_rac;
					}
				
					if($_SESSION['is_inpatient']=='f' && $this->get_var('printable')) // outpatient
					{
						if($is_askes=='t')
						{
							if($discount==0) $discount = '&nbsp;';
							$bsubdetail = sprintf(
							'<tr>'."\n".
								#'<td class="{SD_C1}">%s</td>'."\n".
								'<td class="{SD_C2}" colspan="3">%s</td>'."\n".
								//'<td class="{SD_C2}" align="right">%s</td>'."\n".
								'<td class="{SD_C2}" align="right" nowrap>%s</td>'."\n".
							'</tr>',
							ucfirst(strtolower($res->fields['description'] . ' ' . $ketRetur)).$billtype, /*$rp,*/ $amount);
						}
						else
						{
							$bsubdetail = sprintf(
							'<tr>'."\n".
								#'<td class="{SD_C1}">%s</td>'."\n".
								'<td colspan="3">&nbsp;&nbsp;&nbsp; %s</td>'."\n".
								'<td align="right" nowrap>%s</td>'."\n".
								//'<td align="right" nowrap>%s</td>'."\n".
								/*'<td align="right" nowrap>%s</td>'."\n".*/
								'<td align="right" nowrap>%s</td>'."\n".
							'</tr>',
							
							ucfirst(strtolower($res->fields['description'] . ' ' . $ketRetur)).$billtype,$unit,/*$bhrgsatuan,*//* $rp,*/$amount);
							
							//if($res->fields['bphid'] == 5 && $akses_radiologi) {
							if($show_cost_dr) {
									$cost_dr = $this->format_money($base, $res->fields['cost_dr'], false, 2, true);
									$cost_dr = str_replace(",00",",-",$cost_dr);
									$sales_rs = $this->format_money($base, $res->fields['sales_rs'], false, 2, true);									
									$sales_rs = str_replace(",00",",-",$sales_rs);
									
									$bsubdetail .= sprintf(
											'<tr>
													<td colspan="2" align="right">Honor Dokter</td>
													<td align="right" nowrap>%s</td>
											</tr>', $cost_dr);
									$bsubdetail .= sprintf(
											'<tr>
													<td colspan="2" align="right">Jasa Sarana</td>
													<td align="right" nowrap>%s</td>
											</tr>', $sales_rs);
							}
						}
					}
					else  // inpatient
					{
						if($is_askes=='t')
						{
							if($discount==0) $discount = '&nbsp;';
							$bsubdetail = sprintf(
							'<tr>'."\n".
								'<td class="{SD_C1}">%s</td>'."\n".
								'<td class="{SD_C2}" colspan="2">&nbsp;%s</td>'."\n".
								'<td class="{SD_C2}" align="center">%s</td>'."\n".
								'<td class="{SD_C2}" align="right">%s</td>'."\n".
								'<td class="{SD_C2}" align="right">%s</td>'."\n".
								'<td class="{SD_C2}" align="right" nowrap>%s</td>'."\n".
							'</tr>',
							$date, ucfirst(strtolower($res->fields['description'] . ' ' . $ketRetur)).$billtype
							,$unit
							, $bhrgsatuan
							, $discount
							, $amount);
						}
						else
						{

							$bsubdetail = sprintf(
							'<tr>'."\n".
								'<td><span style="width:20px; display:block;">%s</span></td>'."\n".
								//'<td colspan="2" >%s</td>'."\n".
                '<td colspan="2" ><span style="width:100px; display:block;">%s</span></td>'."\n".
								'<td width="10" align="center" nowrap>&nbsp;%s</td>'."\n".
								//'<td class="{SD_C2}">%s</td>'."\n".
								//'<td align="right">%s</td>'."\n".
								'<td align="right" nowrap>%s</td>'."\n".
							'</tr>',
							$date, ucfirst(strtolower($res->fields['description'] . ' ' . $ketRetur)).$billtype
								#.$dok_tindakan
							,$unit
							//,$bhrgsatuan 
							//," "
							,$amount
							);

							//if($res->fields['bphid'] == 5 && $akses_radiologi) {
							if($show_cost_dr) {
									$cost_dr = $this->format_money($base, $res->fields['cost_dr'], false, 2, true);
									$cost_dr = str_replace(",00",",-",$cost_dr);
									$sales_rs = $this->format_money($base, $res->fields['sales_rs'], false, 2, true);									
									$sales_rs = str_replace(",00",",-",$sales_rs);
									
									$bsubdetail .= sprintf(
											'<tr>
													<td colspan="4" align="right">Honor Dokter</td>
													<td align="right" nowrap>%s</td>
											</tr>', $cost_dr);
									$bsubdetail .= sprintf(
											'<tr>
													<td colspan="4" align="right">Jasa Sarana</td>
													<td align="right" nowrap>%s</td>
											</tr>', $sales_rs);
							}
						}
					}
			}
			/*if($_SESSION['userdata']->pid == 1)
			{
				echo "<pre>$bsubdetail</pre>";
			}*/
      		//print $bsubdetail;
      		$tpl->assignDynamic('row_sub_detail', array(
        		'BSUBDETAIL' => $bsubdetail
      		));

      		// Sets for style.
      		if ($rowno % 2 == 1) {
        		$tpl->assignDynamic('row_sub_detail',array(
          			'SD_C1' => 'top2',
          			'SD_C2' => 'between22'
        		));
      		} elseif ($rowno % 2 == 0) {
        		$tpl->assignDynamic('row_sub_detail',array(
          			'SD_C1' => 'top1',
          			'SD_C2' => 'between1'
        		));
      		}

      		$tpl->parseConcatDynamic('row_sub_detail');
      		$rowno++;
		}

      if ($rowno >= $rowmax) {
        $nextpage = true;
      }
			
      // Check for next page and printable version.
      if ($nextpage && $is_printable) {
        $blank_blocks = array(
          'row_total_tagihan',
          'row_firm_bill',
          'row_potongan',
          'row_pembayaran',
          'row_pembayaran_detail',
          'row_patient_bill',
          'row_back_deposit',
          'row_bawah'
        );
				
        $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                $blank_blocks, true);
        $nextpage = false;
				$rowmax = $this->nextRowMax;
        $rowno = 1;
      }
						
      $res->moveNext();
    }// end while	
    //=================bila mcu ...../*{{{*/
/*	
    if ($ismcu)
    {
      $no=$rowno;
      if ($no%2==1)
      {
        $c1='top2'; $c2='between22';
      }
      elseif ($no%2==0)
      {
        $c1='top1'; $c2='between1';
      }
      $bsub = '<tr>'
	  				#.'<td class="'.$c1.'">&nbsp;</td>'
					#.'<td class="'.$c2.'">&nbsp;</td>'
					.'<td align="left" class="'.$c2.'" colspan="4"><strong>&nbsp;'.strtoupper($rsmcu->fields['hdrname']).':</strong></td>
				</tr>';
      $no++;
      $tpl->assignDynamic('row_sub_detail',array(
          'BSUBDETAIL' => $bsub
      ));
      $tpl->parseConcatDynamic('row_sub_detail');


      $amount=$this->format_money($base,$rsmcu->fields['tarif']);
      $amount=str_replace('Rp. ','',str_replace(',00',',-',$amount));
	  
      $bsubdetail='<tr>
            <td class="{C1}">'.$d->dbtstamp2europedatelong($rsmcu->fields['reg_date']).'</td>
            <td class="{C2}" colspan="2">&nbsp;'.ucwords($rsmcu->fields['paket_name']).'</td>
            <td align="center" class="{C2}">1</td>'
         //   .'<td align="right" class="{C2}">'.$amount.'</td>
            .'<td align="right" class="{C2}">'.$amount.'</td>
          </tr>';
	  $tt_mcu += str_replace(".","",$amount);
		  
      $tpl->assignDynamic('row_sub_detail',array(
        'BSUBDETAIL'     => $bsubdetail
        ));

        if ($no%2==1)
        {
          $tpl->assignDynamic('row_sub_detail',array(
            'C1'            => 'top2',
            'C2'            => 'between22'));
        }
        elseif ($no%2==0)
        {
          $tpl->assignDynamic('row_sub_detail',array(
            'C1'            => 'top1',
            'C2'            => 'between1'));
        }
      //
      $tpl->parseConcatDynamic('row_sub_detail');
      $no++;
      $rowno=$no;
    }
*/	  
	/*}}}*/ //************************* end case mcu *****************************/
	
    // Total tagihan.
	/* ddn @ 050704 */
/*
		$is_inp = $base->dbGetOne("select is_inpatient from regpatient where regpid=".$vg_regpid);
		//if($this->get_var('detail')=='yes')$sql_test = $old_sql_test;
		$sql_24 = "SELECT * FROM ({$sql_x})x WHERE x.bphid=24 AND x.bpid=".$vg_bpid." order by description";//print($sql_x);
		#echo $sql_24;
		$rs = $base->dbQuery($sql_24);//echo $sql_24;
		$totextra = $rs->fields['amount'];
		$new_totbayar = str_replace('Rp ','',str_replace('.','',$totbayar));		

		$disp1 = 'none';//sub total tagihan
		$disp2 = 'none';//extra
		$disp3 = 'none';//materai
		
		if($rs->EOF)
		{
			//$tpl->assign('DISP1' , 'none');
		}
		else
		{			
			//print "rowno=$rowno";
			if($is_inp == 't')
			{
				#echo "Test<br>";
				$extra = $rs->fields['hdrname'];
				$vextra = $rs->fields['real_amount'];
				// KALO garuda. Biaya administrasi rawat inap dibatas sampe Rp.800000
				
				$tpl->assign('EXTRA'	, $extra);
				$tpl->assign('VEXTRA'	, $this->format_money($base,$vextra, false, 2, true));
				if($rowno % 2 == 1)
				{
					$tpl->assign('C_TOP1' , 'top1');
					$tpl->assign('C_EXT1' , 'between1');
				}else
				{
					$tpl->assign('C_TOP1' , 'top2');
					$tpl->assign('C_EXT1' , 'between22');		
				}
				$rs->movenext();
				$rowno++;
				$disp1 = '';
				$disp2 = '';
			}
		}//end else
*/

			//materai
			if($new_totbayar >= 250000)
			{
				$harga_materai = round($rs->fields['real_amount'],0);
				$tpl->assign(array(
						'MATERAI'	=> $base->getLang('Biaya Materai'),
						'VMATERAI'	=> "<u>".str_replace('Rp. ','',$this->format_money($base,$harga_materai))."</u>",
				));
				if($rowno % 2 == 1)
				{
					$tpl->assign('C_TOP2' , 'top1');
					$tpl->assign('C_EXT2' , 'between1');
				}else
				{
					$tpl->assign('C_TOP2' , 'top2');
					$tpl->assign('C_EXT2' , 'between22');		
				}
				$rowno++;//$rowno++;
				$disp1 = '';
				$disp3 = '';
			} else {
				$tpl->assign(array(
					'MATERAI'	=> '',
					'VMATERAI'	=> ''
				));
			}
		
		if($rowno % 2 == 1)
		{
			$tpl->assign('C_TOP3' , 'top1');
			$tpl->assign('C_EXT3' , 'between1');
		}else
		{
			$tpl->assign('C_TOP3' , 'top2');
			$tpl->assign('C_EXT3' , 'between22');		
		}
		$rowno++;
		if($rowno % 2 == 1)
		{
			$tpl->assign('C_TOP4' , 'top1');
			$tpl->assign('C_EXT4' , 'between1');
		}else
		{
			$tpl->assign('C_TOP4' , 'top2');
			$tpl->assign('C_EXT4' , 'between22');		
		}
		$rowno++;
		$tpl->assign('DISP1' , $disp1);
		$tpl->assign('DISP2' , $disp2);
		$tpl->assign('DISP3' , $disp3);
		
		if($vg_tipe!='b')
		{
    	$tpl->assignDynamic('row_total_tagihan',array(
				'TOTBAYAR' => $this->format_money($base,$new_totbayar-$vextra-$harga_materai, false, 2, true),
    	));
		}
				
		//loadclass('nominal');
		//$nm = new nominal;		
		$money = str_replace('Rp ', '', str_replace(',00', ',-', str_replace('.','',$totbayar)));
		$tpl->assign(array('NOMINAL'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($money,$_SESSION['language'])." rupiah)")));
	
	$_SESSION['extra_is_printed'] = true;
		
		#echo $money."-".$totPotongan.":::::".$vg_tipe;
		$money = $this->_numround($base, $money);
		$tpl->assign('TOTALLTAGIHAN' , str_replace(",00",",-",$this->format_money($base, $money, false, 2, true))); // TOTALLTAGIHAN untuk rawat inap
	//	$tpl->assign('TOTALLTAGIHANTEXT' , $base->getLang("Terbilang") . " (". strtolower($base->money2string($money, $_SESSION['language']) . ' RUPIAH)'));
			
		// new potongan by dadan. a little confusing;
		$disp_pot = 'none';
		#if($ifirm_id_m > 0 && $is_inp=='t')
		if($ifirm_id_m)
		{
			$sql = "SELECT default_discount FROM insurance_firm WHERE ifirm_id=".$ifirm_id_m;
			$persen_pot = $base->dbGetOne($sql);
			if($persen_pot > 0)
			{
				$totPotongan = ($money * $persen_pot) / 100;
				$totPotongan = round($totPotongan,-2);
				$disp_pot = 'none';
				// TAGIHAN ke pasien
				$sql = "SELECT total_amount FROM bill_patient WHERE bpid=".$vg_bpid;
				$tagpasien = round($base->dbGetOne($sql),0);
			}
			else
			{	
				$disp_pot = 'none';
				$disp_ap  = 'none';
				$disp_disc = 'none';
				// TAGIHAN ke pasien
				$sql = "SELECT SUM(amount) FROM bill_patient_payment WHERE bpid=".$vg_bpid." AND pay_type=1";
				$tagpasien = round($base->dbGetOne($sql),0);
			}
			
			if(($vg_tipe=='b' || $vg_tipe=='')# && $this->get_var('ins_pay_type')==0
			)
			//if($vg_tipe=='a' || $vg_tipe=='')
			{
				$a_tag = $base->getLang("TAGIHAN PERUSAHAAN");
				#echo $money."-".$totPotongan."-".$tagpasien;
				$alt_tag = $totPotongan;
				$tt_min_pot = $tagpasien;
				if($is_inp=='f' && $is_askes!='t' && $tagpasien<=0)
					$tt_min_pot = $alt_tag;
				//$tt_min_pot = 0;
			}
			else
			{
				$a_tag = $base->getLang("YANG DIBAYAR PASIEN");
				$alt_tag = $tagpasien;
				#$alt_tag = 0;
				$tt_min_pot = $money-$totPotongan-$tagpasien;
			}
			$after_pot = $money-$totPotongan;

			$tpl->assign(array(
				'PERSEN'		=> "(".round($persen_pot,2)."%)",
				'TOTPOTONGAN' 	=> $this->format_money($base, $totPotongan, false, 2, true),
				'DISP_AP'		=> $disp_ap,
				'DISP_DISC'		=> $disp_disc,
				'AFTER_POT'		=> $this->format_money($base, $after_pot, false, 2, true),
				'A_TAG_DISP'	=> '',
				'A_TAG'			=> $a_tag,
				'ALT_TAG'		=> $this->format_money($base, $alt_tag, false, 2, true),
				'TT_MIN_POT' 	=> $this->format_money($base, $tt_min_pot, false, 2, true)
			));
			$_SESSION['totpot_is_printed'] = true;
		}
		else
		{
			// CHECK apakah ada discount keseluruhan
			$sql = "SELECT amount FROM bill_patient_payment WHERE bpid=".$vg_bpid." AND pay_type=6";
			$all_disc = $base->dbGetOne($sql);
			$totPotongan = $all_disc;
			$tt_min_pot = $money-$totPotongan;
			if($all_disc > 0)
			{
				$tpl->assign(array(
					'PERSEN'		=> "",
					'TOTPOTONGAN' 	=> $this->format_money($base, $totPotongan, false, 2, true),
					'DISP_AP'		=> 'none',
					'DISP_DISC'		=> '',
					'AFTER_POT'		=> $this->format_money($base, $tt_min_pot, false, 2, true),
					'A_TAG_DISP'	=> 'none',
					'A_TAG'			=> '',
					'ALT_TAG'		=> '',
					'TT_MIN_POT' 	=> $this->format_money($base, $tt_min_pot, false, 2, true)
				));
				$_SESSION['totpot_is_printed'] = true;
				$disp_pot = '';
			}
		}

	$tpl->assign('DISP_POT' , $disp_pot);
	// -------------------------------------------

	// by ddn @ 05-02-15
	
	if($vg_tipe=='b')
	{
		$tpl->assign('row_total_tagihan','');
	}
	else
	{
    	$tpl->parseConcatDynamic('row_total_tagihan');
		$rowno++;
		$rowno++;
	}
//    $tpl->parseConcatDynamic('row_total_tagihan');
//    $rowno++;


	// Please becareful with this codes, see the pagebreak.
    if ($rowno >= $rowmax) {
      $nextpage = true;
    }
    
    // Check for next page and printable version.
    if ($nextpage && $is_printable) {
      $blank_blocks = array(
        'row_firm_bill',
        'row_potongan',
        'row_pembayaran',
        'row_pembayaran_detail',
        'row_patient_bill',
        'row_back_deposit',
        'row_bawah'
      );
			
      $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                              $blank_blocks, true, true);
	  $nextpage = false;
	  $rowmax = $this->nextRowMax;
      $rowno = 1;
    }	
	/***************** end total tagihan ********************/
    /*}}}*/
	//**************** firm bill. ****************
	
    if ($ifirm_id_m != 0) {
	#$base->db->debug = true;
    	#$ifirm_name = $base->dbgetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = $ifirm_id_m");
		$sql_firm = "	SELECT 	CASE WHEN r.firm_member IS NOT NULL
            					THEN i.ifirm_name||' / '||(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=r.firm_member)
       							ELSE i.ifirm_name END AS ifirm_name
								, r.nama_pegawai, r.nopeg 
						FROM 	insurance_firm i 
						INNER 	JOIN regpatient r ON r.ifirm_id = i.ifirm_id 
						WHERE 	regpid = " . $vg_regpid;//$rs->fields['regpid'];
		#echo $sql_firm;
		$ifirm_name = $base->dbGetOne($sql_firm);
		if($is_askes == 't')
		{
			$ifirm_name = "PT.ASKES";
		}
	#$base->db->debug = false;
    //echo 'ARY ARY';
      $tpl->assign(array(
        'PEMB_TYPE' => $ifirm_name,
        'PTIPE'     => $tipe
      ));
      
      /*
      	if ($is_rekap) {
      		$tpl->assignDynamic('rowPasienFirm', array(
      			'P_FIRMNAME'	=> $ifirm_name,
      			'P_ID'			=> $ifirm_id_m,
    		));	
    	
    		$tpl->parseConcatDynamic('rowPasienFirm');
      	}
      */
	  
	  /*
	  *	total bayar firma ditambah dengan harga materai ditambah harga biaya administrasi
	  *
	  */
	  if($ins_pay_type==0)
	  	$totbayar_firm += $vextra + $harga_materai;
      elseif($ins_pay_type==1)
        $disp_tbf = "none";
	  
      $tpl->assignDynamic('row_firm_bill', array(
        'FIRM_NAME'     => $ifirm_name,
        'TOTBAYAR_FIRM' => str_replace('Rp. ', '', str_replace(',00', ',-', $this->format_money($base, $totbayar_firm))),
        'DISP_TBF'      => $disp_tbf,
      ));

      if ($rowno == 1) {
          $tpl->assign(array(
          'row_sub_detail'    => '',
          'row_total_tagihan' => '',
        ));
      } elseif ($rowno % 2 == 1) {
        $tpl->assignDynamic('row_firm_bill', array(
          'FB_C1' => 'top2',
          'FB_C2' => 'between22'
        ));
      } elseif ($rowno % 2 == 0) {
        $tpl->assignDynamic('row_firm_bill', array(
          'FB_C1' => 'top1',
          'FB_C2' => 'between1'
        ));
      }

      $tpl->parseConcatDynamic('row_firm_bill');
      $rowno++;

      if ($rowno >= $rowmax) {
        $nextpage = true;
      }

      // Check for next page and printable version.
      if ($nextpage && $is_printable) {
        $blank_blocks = array(
          'row_potongan',
          'row_pembayaran',
          'row_pembayaran_detail',
          'row_patient_bill',
          'row_back_deposit',
          'row_bawah'
        );

        $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                $blank_blocks, true);
        $nextpage = false;
		$rowmax = $this->nextRowMax;
        $rowno = 1;
      }
    } else {
      /*
      if ($is_rekap) {
      	$tpl->assign('rowPasienFirm', '');
      }
      */
      $tpl->assign('row_firm_bill', '');
    }
	/********************************* end firm bill ******************************/
	
	/* potongan */	
	#echo "test : ".$totPotongan;
    if ($totPotongan != 0 || $tt_min_pot>0 || ($tt_min_pot==0 && $vg_tipe=='a')) 
	{
		if($reload==1)
		{
			$money = $this->_numround($base, $money);
			
			if($vg_tipe=='a')			
				$moneyreload = $base->dbgetone("SELECT sum(aa.amount) FROM ($sql_summary) aa ");
			else
				$moneyreload = $base->dbgetone("SELECT sum(aa.potongan) FROM ($sql_summary) aa ");
				
			if($moneyreload < $money)
			{
				$money = $moneyreload;
				$displayreload = 'style="display:none"';
				$lampiran = '('.$base->getLang("LAMPIRAN").')';
			}
			
			$tpl->assign(array(
				'NOMINAL'		=> strtoupper($base->getLang("Terbilang") . " (".$base->money2string(($tt_min_pot + $tt_mcu),$_SESSION['language'])." rupiah)"),
				'TOTALLTAGIHAN'	=> str_replace(",00",",-",$this->format_money($base, $money + $tt_mcu,false,2,true)),
				'TT_MIN_POT'	=> $this->format_money($base, $tt_min_pot, false, 2, true),
				'DISPRELOAD'	=> $displayreload,
				'DISPRELOAD'	=> $displayreload,
				'LAMPIRAN'		=> $lampiran,
			));
			
		}
		else
		{
			$money = $this->_numround($base, $money);
			$tpl->assign(array(
				'NOMINAL'		=> strtoupper($base->getLang("Terbilang") . " (".$base->money2string(($tt_min_pot + $tt_mcu),$_SESSION['language'])." rupiah)"),
				'TOTALLTAGIHAN'	=> str_replace(",00",",-",$this->format_money($base, $money + $tt_mcu,false,2,true)),
				'TT_MIN_POT'	=> $this->format_money($base, $tt_min_pot, false, 2, true),
				'LAMPIRAN'		=> '',
			));
		}
		$money = $this->_numround($base, $money);
		$tpl->assign('TOTALLTAGIHANTEXT' , $base->getLang("Terbilang") . " (". strtolower($base->money2string($money, $_SESSION['language']) . ' RUPIAH)'));	
			  if ($rowno == 1) {
				  $tpl->assign(array(
				  'row_sub_detail'    => '',
				  'row_total_tagihan' => '',
				));
			  } elseif ($rowno % 2 == 1) {
				$tpl->assignDynamic('row_potongan', array(
				  'PDI_C1' => 'top2',
				  'PDI_C2' => 'between22'
				));
			  } elseif ($rowno % 2 == 0) {
				$tpl->assignDynamic('row_potongan', array(
				  'PDI_C1' => 'top1',
				  'PDI_C2' => 'between1'
				));
			  }
	
			  $tpl->parseConcatDynamic('row_potongan');
			  $rowno++;
		
			  if ($rowno >= $rowmax) {
				$nextpage = true;
			  }
		
			  // Check for next page and printable version.
			  if ($nextpage && $is_printable) 
			  {
				$blank_blocks = array(
				  'row_pembayaran',
				  'row_pembayaran_detail',
				  'row_patient_bill',
				  'row_back_deposit',
				  'row_bawah'
				);
		
				$this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
										$blank_blocks, true);
				$nextpage = false;
				$rowmax = $this->nextRowMax;
				$rowno = 1;
			  }
    } 
	else 
	{
      $tpl->assign('row_potongan', '');
    }
	/****************************** end of potongan **************************/


    //===============pembayaran
	$vg_tipe_sql = ($vg_tipe=='b') ? " AND pay_type=3" : "";
	$sql = "SELECT * FROM bill_patient_payment WHERE bpid='$vg_bpid' ".$vg_tipe_sql." ORDER BY bpid";#echo $sql;
	$sql = "SELECT bpayid,amount,depo_amount,pay_type,cc_number,description,history,pay_date,assurance_id, NULL AS is_closed, change
			FROM   bill_patient_payment
			WHERE  bpid='$vg_bpid' ".$vg_tipe_sql."
		UNION ALL
			SELECT NULL AS bpayid
				   ,b.credit AS amount
				   ,0 AS depo_amount
				   ,33 AS pay_type
				   ,NULL AS cc_number
				   ,'('||a.form_id||') '||a.cbinote AS description
				   ,NULL AS history
				   ,DATE(a.cbidate) AS pay_date
				   ,NULL AS assurance_id,
					 a.is_closed,NULL AS change
			FROM 	cashbank_inout a, cashbank_inoutdetail b , bill_patient c, regpatient d, person e, person f
			WHERE 	a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
					AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid AND a.create_id=f.pid
					--AND a.is_closed='t'
					AND d.regpid=".$this->get_var('regpid')."
					AND a.ref_id='$vg_bpid'
						";
	//echo '<pre>'.$sql.'</pre>';
						#$base->db->debug = true;
    $res = $base->dbquery($sql);#$base->db->debug = false;
	
	/* --- Hack by dadan : in order row payment not displayed --- */
	if($drug_mode==1 || $drug_mode==2) $res->EOF=true;
	/* --- Hack by dadan : in order row payment not displayed --- */
	
    if ($res->EOF) {
		
      $tpl->assign('row_pembayaran', '');
      $tpl->assign('row_pembayaran_detail', '');
			//echo ('kosong');
    } else {
			//echo ('ayaan');
      #print $rowno % 2;
      if ($rowno == 1) 
	  {
        $tpl->assignDynamic('row_pembayaran', array(
          'PB_C1' => 'top',
          'PB_C2' => 'between'
        ));

        $tpl->assign(array(
          'row_sub_detail'    => '',
          'row_total_tagihan' => '',
          'row_firm_bill'     => '',
          'row_potongan'      => ''
        ));		
      } elseif ($rowno % 2 == 1) {
        $tpl->assignDynamic('row_pembayaran', array(
          'PB_C1' => 'top2',
          'PB_C2' => 'between22'
        ));
      } else {
        $tpl->assignDynamic('row_pembayaran', array(
          'PB_C1' => 'top1',
          'PB_C2' => 'between1'
        ));
      }

      $tpl->parseConcatDynamic('row_pembayaran');
      $rowno++;

      if ($rowno >= $rowmax) {
        $nextpage = true;
      }

      // Check for next page and printable version.
      if ($nextpage && $is_printable) {
        $blank_blocks = array(
          'row_pembayaran_detail',
          'row_patient_bill',
          'row_back_deposit',
          'row_bawah'
        );

        $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                $blank_blocks, true);
        $nextpage = false;
		$rowmax = $this->nextRowMax;
        $rowno = 1;
      }
    }
	
	/* entering dynamic recordset for payment */
    $i = 0;
    $no_pay = "";
    $back_deposit = 0;
    $kembalian += $res->fields['change'];
	while (!$res->EOF) 
	{
      $i++;
      $no_pay = $res->fields['bpayid'];
      $title_bayar = $base->getLang('Pembayaran');
      $subbayar = $this->format_money($base, $res->fields['amount'],false, 2, true);

      if ($res->fields['pay_type'] == 5)
      //uang muka
      {
        $title_bayar = $base->getLang('Uang Muka');
        $subbayar = $this->format_money($base, $res->fields['depo_amount'],false, 2, true);
        $back_m = round($res->fields['depo_amount'] - $res->fields['amount'], 2);
        if ($back_m > 0) {
          $back_deposit += $back_m;
        }
      }

      switch ($res->fields['pay_type']) {
        case 1 : //cash
          $title_bayar = $base->getLang('Tunai');
          break;
        case 2 : //cheque
					$panjangKarakterMuncul = strlen($res->fields['cc_number'])-4;
					$digitMuncul = substr($res->fields['cc_number'], -$panjangKarakterMuncul);
										
					$title_bayar = $base->getLang('Kartu Kredit').
												 ' ID(' . str_pad($digitMuncul, strlen($res->fields['cc_number']), 'x', STR_PAD_LEFT) . ') ' . 
												 $base->dbGetOne('SELECT ' .
																	'a.ifirm_name AS nmfirm ' .
																 'FROM ' .
																	'insurance_firm a, firm_type b ' .
																 'WHERE ' .
																	"a.ifirm_id = {$res->fields['assurance_id']} AND " .
																	'a.ftid=b.ftid'
																);
          break;
        case 3 : //asuransi
			if($firm_member!='')
				$sql_fm = "||' / '||(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=".$firm_member.")";
			else
				$sql_fm = '';
				
          	$title_bayar = $base->getLang('Asuransi').
                         '(' .
                         $base->dbGetOne($sq='SELECT '.
                                            "(myconcats(a.ifirm_name".$sql_fm.",'['||b.type_name||']')) AS nmfirm " .
                                         'FROM '.
                                            'insurance_firm a,firm_type b '.
                                         "WHERE a.ifirm_id = {$res->fields['assurance_id']} AND ".
                                            'a.ftid=b.ftid') .
                         ')';#print_r($res->fields);
          	break;
		case 7 : // Transfer Bank
          	$title_bayar = $base->getLang('Transfer');
			$title_bayar .= " Account No:".$res->fields['description'];
			$title_bayar .= " ".$res->fields['history'];
          	break;

		case 33 : // Transfer Bank
          	$title_bayar = $base->getLang('Credit Note');			//================ CN ================
			$title_bayar .= " (".$d->dbtstamp2europedate($res->fields['pay_date']).")";
			$title_bayar .= " ID".$res->fields['description']; 
          	break;
      }
	  if($res->fields['pay_type']==3 && $is_askes == 't')
	  {
	  	$title_bayar = "Asuransi([PT.ASKES])";
	  }
	  
      $tpl->assignDynamic('row_pembayaran_detail',array(
        'NUM'         => $i,
        'JENIS_BAYAR' => $title_bayar,
        'TGLBAYAR'    => $is_printable ?
                         $d->dbtstamp2europedate($res->fields['pay_date']) :
                         $d->dbtstamp2europedatelong($res->fields['pay_date']),
        'SUBBAYAR'    => str_replace('Rp. ','',str_replace(',00', ',-', $subbayar)),
		'SISA BELUM BAYAR'		=> '',
      ));

      #print $rowno % 2;
      if ($rowno == 1) {
        $tpl->assignDynamic('row_pembayaran_detail',array(
          'PD_C1' => 'top',
          'PD_C2' => 'between'
        ));

        $tpl->assign(array(
          'row_sub_detail'    => '',
          'row_total_tagihan' => '',
          'row_firm_bill'     => ''
        ));
      } elseif ($rowno % 2 == 0) {
        $tpl->assignDynamic('row_pembayaran_detail',array(
          'PD_C1' => 'top1',
          'PD_C2' => 'between1'
        ));
      } else {
        $tpl->assignDynamic('row_pembayaran_detail',array(
          'PD_C1' => 'top2',
          'PD_C2' => 'between22'
        ));
      }

//      $tpl->parseConcatDynamic('row_pembayaran_detail');
//      $rowno++;
		// by ddn @05-02-15
		if($vg_tipe == 'b')
		{
			if(empty($counter_rpd))
			{
				$tpl->parseConcatDynamic('row_pembayaran_detail');
				$rowno++;
				$counter_rpd++;
			}
		}
		else
		{
		  $tpl->parseConcatDynamic('row_pembayaran_detail');
		  $rowno++;
		}

		if ($res->fields['is_closed'] == 't' && $res->fields['pay_type'] == 33)
		{
			//echo ('durungdung');
      $tpl->assignDynamic('row_pembayaran_detail',array(
        'NUM'         => $i,
        'JENIS_BAYAR' => 'Pencairan '.$title_bayar,
        'TGLBAYAR'    => $is_printable ?
                         $d->dbtstamp2europedate($res->fields['pay_date']) :
                         $d->dbtstamp2europedatelong($res->fields['pay_date']),
        'SUBBAYAR'    => '- '.str_replace('Rp. ','',str_replace(',00', ',-', $subbayar)),
		'SISA BELUM BAYAR'		=> '',
      ));
			$tpl->parseConcatDynamic('row_pembayaran_detail');
		}
		
		if ($res->fields['is_closed'] != 't' /*&& $res->fields['pay_type'] == 33*/)
		{
			$sisa = $sisa - $res->fields['amount'];
		}
			
	  $res->moveNext();

      if ($rowno >= $rowmax) {
        $nextpage = true;
      }
			
      // Check for next page and printable version.
      if ($nextpage && $is_printable) {
        $blank_blocks = array(
          'row_patient_bill',
          'row_back_deposit',
          'row_bawah'
        );

        $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                $blank_blocks, true);
        $nextpage = false;
		$rowmax = $this->nextRowMax;
        $rowno = 1;
      }
	}
	/****************************** end payment / pembayaran *****************************/
    // Patient bill row.
		//echo ($sisa. ' <- SISA');	
    $tpl->assignDynamic('row_patient_bill',array(
      'SISA' 			=> $this->format_money($base, $sisa).',-',
	  'NOMINAL_SISA'	=> strtolower($base->money2string($sisa,$_SESSION['language'])." RUPIAH"),
      'SISA BELUM BAYAR'=> $base->getLang('SISA BELUM BAYAR'),
	  'CHANGE'			=> $this->format_money($base,$kembalian).',-',
    ));

    if ($rowno == 1) {
      $tpl->assign(array(
        'row_sub_detail'        => '',
		'row_firm_bill'			=> '',
		'row_pembayaran'		=> '',
        'row_total_tagihan'     => '',
        'row_pembayaran_detail' => ''
      ));

      $tpl->assignDynamic('row_patient_bill',array(
        'PAB_C1' => 'top',
        'PAB_C2' => 'between2'
      ));
    } elseif ($rowno % 2 == 1) {
      $tpl->assignDynamic('row_patient_bill',array(
        'PAB_C1' => 'top2',
        'PAB_C2' => 'between22'
      ));
    } elseif ($rowno % 2 == 0) {
      $tpl->assignDynamic('row_patient_bill',array(
        'PAB_C1' => 'top1',
        'PAB_C2' => 'between1'
      ));
    }

    if ($vg_tipe == 'a' || $vg_tipe == 'b') {
      if ($rowno >= $rowmax) {
        $nextpage = true;
      }

      $tpl->parseConcatDynamic('row_patient_bill');
      $rowno++;

      /*
      // Check for next page and printable version.
      if ($nextpage && $is_printable) {
        $blank_blocks = array(
          'row_back_deposit',
          'row_bawah'
        );

        $this->_fill_page_break($base, $tpl_print, $tpl, $totbayar, $sisa,
                                $blank_blocks, true);
        $nextpage = false;
        $rowno = 1;
      }
      */
    } else {
      $tpl->assign('row_patient_bill', '');
    }
		
    if ($rowno % 2 == 0) {
      $tpl->assignDynamic('row_back_deposit',array(
        'BD_C1' => 'borderbawah1',
        'BD_C2' => 'borderbawah2'
      ));
    } else {
      $tpl->assignDynamic('row_back_deposit',array(
        'BD_C1' => 'notop2',
        'BD_C2' => 'notop4'
      ));
    }
		
    // Back deposit row.	
    if ($back_deposit > 0) {
      $tpl->assignDynamic('row_back_deposit', array(
        'BACKDEP' => str_replace('Rp. ','',str_replace(',00',',-',$this->format_money($base,$back_deposit)))
      ));
      $tpl->parseConcatDynamic('row_back_deposit');
    } else {
      //$tpl->assign('row_back_deposit','');
      $tpl->assignDynamic('row_bawah',array(
        'BW_C1' => 'topDown',
        'BW_C2' => 'topDown'
      ));
    }
		
    $tpl_print->assign('PINHAL','');
    $tpl->assign(array(
      #'NKP'   => ($ifirm_id_m != 0) ? '-' : $this->get_kwitansi_id($no_pay),
	  'NKP'   => $this->get_kwitansi_id($no_pay),
      'PTIPE' => $vg_tipe
    ));

	if(!$_SESSION['extra_is_printed'])
	{
		$tpl->assign('DISP1' , 'none');
		$tpl->assign('DISP2' , 'none');
		$tpl->assign('DISP3' , 'none');  
		$tpl->assign('DISP4' , 'none');
	}
	if(!$_SESSION['totpot_is_printed'])
	{	
		$tpl->assign('DISP_POT' , 'none');
	}
	unset($_SESSION['extra_is_printed']);
	unset($_SESSION['totpot_is_printed']);
    $tpl_print->assignDynamic('page', 'HALAMAN', $tpl->parsedPage());
    $tpl_print->parseConcatDynamic('page');
	
	$tpl_pk = $base->_get_tpl('petugas_kasir.html');
	/*
	echo "dadan : ".$myifirm_id."<br>";
	if($res->fields['pay_type']==3)
	{
		echo 'okeh';
		$pjawab = $res->fields['paid_by'];
	}
	#$pjawab = $base->dbGetOne("SELECT");
	*/
	$dp = new dateparse;
	$pegawai = $base->dbGetOne("SELECT nama_pegawai FROM regpatient WHERE regpid=".$vg_regpid);
	#$petugas = $base->dbGetOne($sq="SELECT a.name_real FROM person a, bill_patient b WHERE b.bpid=".$vg_bpid." AND a.pid=b.modify_id");
	$petugas = $_SESSION['userdata']->real_name;
	$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid=".$vg_regpid);
		
	$tpl_pk->assign(array(
		'TSTAMP'	=> $base->getLang("Tanggal/Waktu Dicetak"),
		'BY'		=> $base->getLang("DICETAK OLEH"),
		#'VPET' 		=> $_SESSION['userdata']->real_name,
		'VPET' 		=> $petugas,
		'VPJAWAB'	=> $pegawai,
	));
	
	if($_SESSION['is_inpatient']!='f' && $this->_printPageNumber==$this->_printTotalPages)
	{
		$tpl_print->assign(array(
			'ROW_PETUGAS' => array($tpl_pk,'template'),
		));
	}
	elseif($_SESSION['is_inpatient']=='f')
	{
		$tpl_print->assign(array(
			'ROW_PETUGAS' => array($tpl_pk,'template'),
		));
	}
  
  //-- NO RESEP
  $no_resep_arr = array();
  $sqr = "select no_resep from transaksi a where a.noreg=".$this->get_var('regpid')."";
  $rsr = $base->dbQuery($sqr);
  while(!$rsr->EOF)
  {
    $no_resep_arr[] = $rsr->fields['no_resep'];
    $rsr->moveNext();
  }
  $no_resep = implode(', ', $no_resep_arr);
  

	$tpl_print->assign(array(
		'No. RM'	=>	$base->getLang('No. RM'),
		'KELUAR'	=>	$base->getLang('Tanggal Keluar'),
		'TOTAL TAGIHAN'	=>	$base->getLang('Total Tagihan'),
		'URAIAN'		=>	$base->getLang('Uraian'),
		'TOTAL'			=>	$base->getLang('Total'),
    'TGL_CETAK'     =>  $base->getLang('Per Tanggal'),
    'NO_RESEP'  => $no_resep,
    'Department'	=>	$base->getLang('Poliklinik'),
		'No. Reg'		=>	$base->getLang('No. Reg'),
	));
	
	$tpl_print->assign('VNOW'	, $dp->isodate2string(date("Y-m-d"))." / ".date("H:i"));
	
	$id_registrasi = $this->get_admit_id($vg_regpid);
	$tpl_print->assign('vno_reg', $id_registrasi);	
	
	if($_SESSION['is_inpatient']) $vdept = $base->dbGetOne("SELECT b.name_short FROM regpatient a, department b WHERE b.did = a.current_dept_nr and a.regpid = " . $vg_regpid);
	
	$tpl_print->assign('VDEPT', $vdept);
	
    $this->tpl =& $tpl_print;
  }
  // }}}

    // {{{ sub_printout_bill_printable()

    /**
     * Tampilkan printout tagihan untuk diprint.
     *
     * @see _fill_preview_bill()
     * @author Firman Wandayandi <firman@php.net>
     */
	
	function sub_printout_bill_printable(&$base)
    {	
	
	/*	if ($_SESSION['userdata']->pid == 1)
				$base->db->debug = true; # DEBUG
			else
				$base->db->debug = false; # DEBUG*/
            
			$regpid = $this->get_var('regpid');
			$ok = $this->get_var('ok');
			$is_rekap = $this->get_var('is_rekap');
			$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
			$_SESSION['is_inpatient'] = $is_inpatient;
			$vg_bpid = (int) $this->get_var('bpid');
			$vg_tipe =  $this->get_var('tipe', 'a');
			
			$print = $this->get_var('print');
			$bphid = $base->dbGetOne("SELECT bphid FROM bill_patient_row WHERE bpid=".$this->get_var('bpid'));
      
	  		$use_simple_bill = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='simple_print_bill'");
	  	  
	  		if($use_simple_bill == 'f')
          		$tpl = $base->_get_tpl('print_invoice.html');
			else
          		$tpl = $base->_get_tpl('bill_patient_inap2_kedoya.html');
				
			if($is_inpatient=='f')
         		$title = ($bphid == 16) ? $base->getLang('Kwitansi Farmasi') : $base->getLang('Kwitansi Rawat Jalan'); 
			else // RAWAT INAP
        		$title = $base->getLang('Invoice Rawat Jalan');	
            
		  $tpl->assign(array(
			'VNOTE' => ($bphid == 16) ? $base->getLang('- Harga diatas sudah termasuk PPN<br />- Harap menghubungi kami, jika ada ketidaksesuaian obat yang diterima') : "",
			'VTITLE'  => $title,
		'SISA BELUM BAYAR'		=> '',
		  ));
      
			$this->info_rs($base, $tpl);
			//echo $test;
			;
			$print_no = $base->dbgetone("SELECT coalesce(MAX(print_no),0) + 1 FROM histori_print_bill WHERE bpid = ".$vg_bpid." AND type='".$vg_tipe."'");		
			//echo $print;
			if($print=='yes')
			{
				if($print_no=='') $print_no = 1;
				
				$pid = $base->dbgetone('SELECT pid FROM regpatient WHERE regpid = '.$regpid);
								
				$total_save = (int)$this->get_var('total');	
				$bill_no = $this->get_var('bill_no');		
			
				$sql = "INSERT INTO histori_print_bill(bpid,create_id,print_no,type,regpid,pid,jumlah,bill_no) 
						VALUES (".$vg_bpid.",".$_SESSION['userdata']->pid.",".$print_no.",'".$vg_tipe."','".$regpid."',".$pid.",".$total_save.",'".$bill_no."')";
				$base->dbquery($sql);		
				//$onload = 'onload="window.print();"';
        		$onload = 'window.print();';
			}
			
			$tpl->assign(array(
				'VPRINT'	=>	($print_no == 1) ? $base->getLang("ASLI") : 'COPY', //$print_no,
				'VONLOAD'	=>  $onload,
			));
						
			// generate print setting		------------------------------------------------
			
			$tpl->defineDynamicBlock(array('row_setting', 'row_dp', 'row_retur'));
			$reload = (int) $this->get_var('reload');
			$vg_regpid = (int) $this->get_var('regpid');
			$vg_pid = (int) $this->get_var('pid');
			$vg_bpid = (int) $this->get_var('bpid');
			$vg_tipe =  $this->get_var('tipe', 'a');
			$drug_mode = $this->get_var('drug_mode','0');
			
			$payable = $this->get_var('payable','all');
			$grpname = $this->get_var('grpname','no');
			$is_rekap = $this->get_var('is_rekap','');
			$vresep = $this->get_var('vresep','no');
			$detailra = $this->get_var('detailra','no');
			
			$print = $this->get_var('toprint');
			
			$tpl->assign(array(
				'Tampilkan obat hanya Resep'=>	$base->getLang('Tampilkan obat hanya resep'),
				'Tampilkan Detail Racikan'	=>	$base->getLang('Tampilkan Detail Racikan'),
				'Yes'												=>	$base->getLang('Ya'),
				'No'												=>	$base->getLang('Tidak'),
				'Group By Name'							=>	$base->getLang('Grup Berdasarkan Nama'),
				'reload'										=>	$base->getLang('Reload'),
				'View Rekap'								=>	$base->getLang('Rekap'),
				
				'CHKPALL'										=>  ($payable=='all') ? 'checked="checked"' : '',
				'CHKPNOT'										=>  ($payable=='not0') ? 'checked="checked"' : '',
				
				'CHKGALL'										=>  ($grpname=='yes') ? 'checked="checked"' : '',
				'CHKGNOT'										=>  ($grpname=='no') ? 'checked="checked"' : '',
				
				'CHKVRYES'									=>  ($is_rekap=='1') ? 'checked="checked"' : '',
				'CHKVRNO'										=>  ($is_rekap=='') ? 'checked="checked"' : '',
				
				'CHKORALL'									=>  ($vresep=='yes') ? 'checked="checked"' : '',
				'CHKORNOT'										=>  ($vresep=='no') ? 'checked="checked"' : '',
				
				'CHKDRALL'									=>  ($detailra=='yes') ? 'checked="checked"' : '',
				'CHKDRNOT'										=>  ($detailra=='no') ? 'checked="checked"' : '',
				
				'PID'												=> $vg_pid,
				'REGPID'										=> $vg_regpid,
				'BPID'											=> $vg_bpid,
				'TIPE'											=> $vg_tipe,
				'SID'												=> MYSID,
				'TANGGAL_HEAD'							=>	$base->getLang('TANGGAL'),
				'KET_HEAD'								=>	$base->getLang('KET'),
				'JML_HEAD'								=>	$base->getLang('JML'),
				'NILAI_HEAD'							=>	$base->getLang('NILAI'),
				'TGL. PEMBAYARAN'						=> $base->getLang('TGL. PEMBAYARAN'),
				'NO. KWITANSI'							=> $base->getLang('NO. KWITANSI'),
 				'SISA BELUM BAYAR'						=> $base->getLang('SISA BELUM BAYAR'),
 				'UANG MUKA' 							=> $base->getLang('UANG MUKA'),
 				'TOTAL UANG MUKA'						=> $base->getLang('TOTAL UANG MUKA'),
			));
			
			$sql = "SELECT bphid , hdrname 
							FROM bill_patient_header 
							WHERE bphid IN (SELECT DISTINCT bphid 
											FROM bill_patient_row 
											WHERE bpid = ".$vg_bpid.")
							ORDER BY no_urut";
									
			$rs = $base->dbquery($sql);
			while(!$rs->EOF)
			{
				$groupsetting = '';
						
				if($reload==1)
				{
					if($print[$rs->fields['bphid']] == 't')
						$checked = ' checked="checked" ';
					else						
						$checked = ' ';
				}
				else
					$checked = ' checked="checked" ';
				
				$tpl->assignDynamic('row_setting',array(
					'checked'					=> $checked,
					'GROUPSETTING'	=> $groupsetting,
					'BPHID'	=> $rs->fields['bphid'],
					'HEADER'	=> $rs->fields['hdrname'],
				));
				$tpl->parseConcatDynamic('row_setting');
				
				$rs->moveNext();
			}
            
      
      $sqlx = "SELECT reg_date as reg_date, pay_date as pay_date 
              FROM regpatient a
              LEFT JOIN bill_patient c ON (a.regpid=c.regpid)
              LEFT JOIN bill_patient_payment b ON (b.bpid=c.bpid AND b.bpid='$vg_bpid') 
              WHERE a.regpid=".$vg_regpid." ";
      $rsx = $base->dbQuery($sqlx);
      
      if($rsx->fields['pay_date'] != '')
      {
        $addsql1 = " AND DATE(a.deposit_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
        $addsql2 = " AND DATE(b.payback_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
      }
      else
      {
        $addsql1 = " AND DATE(a.deposit_date) >= DATE('".$rsx->fields['reg_date']."') ";
        $addsql2 = " AND DATE(b.payback_date) > DATE('".$rsx->fields['reg_date']."') ";
      }
         
				
			# ikal
			$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
			//List RETUR
			/*$sqc = "SELECT DISTINCT 'ada'
							FROM gl_trans a, regpatient b
							WHERE a.gttid = 55 AND a.regpid = b.regpid 
										AND b.regpid = $vg_regpid";
			$adaretur = $base->dbGetOne($sqc);
			
      if($adaretur) {
				$sql = "SELECT a.reff_code, c.description, b.vol, b.debet
								FROM gl_trans a, gl_transdetail b, bill_patient_row c
								WHERE a.regpid = $vg_regpid AND a.gttid = 55 
											AND a.gttid = b.gttid AND a.gltid = b.gltid 
											AND b.gttid_type = 3 AND b.other_id = c.bprid";				
				$rs = $base->dbQuery($sql);
				if($rs->EOF) {
					$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
				}
      	while(!$rs->EOF)
      	{
					$tpl->assignDynamic('row_retur', array(
						'VNORETUR'  		=> $rs->fields['reff_code'],
						'VKETRETUR' 		=> $rs->fields['description'],
						'VJUMLAHRETUR' 	=> $rs->fields['vol'],
						'VHARGARETUR' 	=> $this->format_money($base,$rs->fields['debet']) . ',-',
						
					));
					$tpl->parseConcatDynamic('row_retur');
					$rs->moveNext();
				}
			} else {
				$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
			}*/
			
      //List Downpayment
      $d = new dateparse();
      $sql = "SELECT * FROM
			(
			 SELECT a.bpdid, a.deposit_date,a.amount,a.pid,bool ('t') AS is_deposit,description
			 FROM bill_patient_deposit a LEFT JOIN bill_patient_deposit_detail b ON (b.bpdid=a.bpdid)
       WHERE a.pid = '$vg_pid' $addsql1
        AND (b.regpid IS NULL OR b.regpid=176 )
			 UNION
			 SELECT b.bppid,b.payback_date, b.amount,b.pid,bool ('f'),b.ket as description
			 FROM bill_patient_payback b WHERE b.pid = '$vg_pid' $addsql2
			) AS c ORDER BY deposit_date ASC";
      if($_SESSION['userdata']->pid=1) echo '<pre>'.$sql.'</pre>';
      $rs = $base->dbQuery($sql);
      
      if($rs->EOF) {
        
        $tpl->assign('row_dp', '<tr><td colspan=6></td></tr>');
      }
      
      while(!$rs->EOF)
      { 
        if ($rs->fields['is_deposit'] == 'f') //pengembalian uang muka
        {
        	$prefix = "PU";
        	$bppid = $rs->fields['bpdid'];
          
          $rs->fields['amount'] = $rs->fields['amount'] * -1;
        }
        else //sudah di ambil
        {
        	$prefix = "DP";
        	$bppid = '';
        }
      
        $tpl->assignDynamic('row_dp', array(
          'VDP_DATE'  => $d->dbtstamp2stringlong($rs->fields['deposit_date']),
          'VRECEIPT_NO' => $prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
          'VAMOUNT' => $this->format_money($base,$rs->fields['amount']) . ',-',
        ));
        $tpl->parseConcatDynamic('row_dp');
        $total_dp += $rs->fields['amount'];
        
        $rs->moveNext();
      }
      
      $tpl->assign('VTOTAL_DP', $this->format_money($base,$total_dp) . ',-');
			
			// end generate print setting --------------------------------------------

	# INFO KAMAR JI PASIEN RAWAT INAP
		if($is_inpatient=='t') {
				$sqk = "SELECT a.class_name, a.bed_prefix  
								FROM vhotel_allbed a, regpatient b 
								WHERE a.hbid = b.current_bed_nr AND b.regpid = $regpid";
				$rk = $base->dbQuery($sqk);
				
				$tpl->assign(array(
						'Kelas'			=>	$base->getLang('Kelas'),
						'Kamar'			=>	$base->getLang('Kamar'),
						
						'VKELAS'		=>	$rk->fields['class_name'],
						'VKAMAR'		=>	$rk->fields['bed_prefix'],
				));
		}
		else
		{
				$sqk = "SELECT (SELECT class_name FROM hotel_class WHERE hcid = 0) as class_name, c.name_short 
								FROM regpatient b, department c
								WHERE b.current_dept_nr = c.did AND b.regpid = $regpid";
				$rk = $base->dbQuery($sqk);
				
				$tpl->assign(array(
						'Kelas'			=>	$base->getLang('Kelas'),
						'Kamar'			=>	$base->getLang('Department'),
						
						'VKELAS'		=>	$rk->fields['class_name'],
						'VKAMAR'		=>	$rk->fields['name_short'],
				));
		}
		
        /*header('Content-Type: text/htmlp');*/
				#$printable = ($this->get_var('printable')=='yes') ? true : false ;
        $this->_fill_preview_bill($base, $tpl, $printable,$is_rekap);
        return;
    }
    // }}}

    // {{{ sub_printout_bill_rekap()
    /**
     * Tampilkan lembar rekap tagihan pasien.
     *
     * @see _fill_preview_bill()
     * @author Firman Wandayandi <firman@php.net>
     */
    function sub_printout_bill_rekap(&$base)
    {
				$regpid = $this->get_var('regpid');
				$ok = $this->get_var('ok');
				$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);		
				if($is_inpatient=='f')
					#$tpl = $base->_get_tpl('print_biaya_pelayanan_rekap_jalan.html');
					if($ok=='') $tpl = $base->_get_tpl('print_rekap.html');
					else $tpl = $base->_get_tpl('bill_patient_rekap.html');
				else
							#$tpl = $base->_get_tpl('print_biaya_pelayanan_rekap.html');
					if($ok=='') $tpl = $base->_get_tpl('print_rekap.html');
					else $tpl = $base->_get_tpl('bill_patient_rekap.html');
					#$tpl = $base->_get_tpl('bill_patient_rekap.html');
				
				$this->info_rs($base, $tpl);
				$tpl->assign(array(
					'No.RM'	=>	$base->getLang('No.RM'),
				));
        $this->_fill_preview_bill($base, $tpl, true, true);
        return;
    }
	// }}}
	
	function _fill_printout_biayapelayan($base,&$tpl,&$totbayar,&$sisa)/*{{{*/
	{
	
		//$base->db->debug = true;
		$d = New dateparse;
		$bpid   = $this->get_var('bpid');
    	$regpid = @intval($this->get_var('regpid'));
		$drug_mode = $this->get_var('drug_mode','0');
	
    $ins_pay_type = $base->dbGetOne("SELECT ins_pay_type FROM regpatient WHERE regpid=".$regpid);

		if($drug_mode == '1') // 1 = without drugs. brarti harus tau total obatnya
		{
			$wheresql = " AND xx.bphid IN(16,40)";
		}
		elseif($drug_mode == '2') // 2 = drugs only. brarti harus tau total selain obatnya
		{
			$wheresql = " AND xx.bphid NOT IN(16,40)";
		}
		
		//jika reload filter lagi tampilannya
		$reload = $this->get_var('reload');		
		
		if($reload==1)
		{
			$print = $this->get_var('toprint', array());
			$to_print = '0';
			foreach($print as $p => $i)
			{
				$to_print .= ','.$p;
			}
			$sql_to_print = " AND xx.bphid IN (".$to_print.") " ;
		}	
		
		//-----begin fill static DB
		$sql = "SELECT b.*,
					(SELECT d.nama FROM list_dokter d WHERE d.pid=a.doctor_id) as dokter,
					x.name_short,x.dept_code,
					a.reg_date,a.discharge_date,a.financial_class_nr,a.referrer_dr, a.referrer_name, a.referrer_internal_dr,
					a.referrer_notes,a.referrer_diagnosis ,a.current_dept_nr, a.current_bed_nr,a.pid,a.no_urut, a.is_inpatient,
					c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,
					c.addr_province,
					(SELECT SUM(e.amount) FROM bill_patient_payment e WHERE e.bpid=b.bpid) as jml_bayar,
					(b.total_amount + b.total_discount) as tot_tagihan
					,(SELECT bpp.paid_by FROM bill_patient_payment bpp WHERE bpp.bpid=b.bpid AND bpp.paid_by IS NOT NULL ORDER BY bpp.bpid DESC LIMIT 1) as paid_by
					,AGE(c.date_birth) AS umur
					,c.contact_person
					, a.nopeg, a.nama_pegawai
					,(SELECT SUM(xx.amount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS amount_bpr
					,(SELECT SUM(xx.discount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS discount_bpr
					,(SELECT SUM(xx.potongan) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS potongan_bpr
					,(SELECT SUM(xx.real_amount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS real_amount_bpr
            FROM bill_patient b,regpatient a, person c,department x
            WHERE b.bpid='$bpid' AND b.regpid=a.regpid AND a.pid=c.pid AND x.did=a.current_dept_nr";
    $rs = $base->dbquery($sql);
		
		//echo '<pre>'.$sql.'</pre>';
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

	$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
    $address =  $base->dbGetOne("select data from configs where confname='company_address'");
    $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    $fax   =  $base->dbGetOne("select data from configs where confname='company_fax'");
    $city    =  $base->dbGetOne("select data from configs where confname='city'");
    $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");

	//ICD-X
	$diag = $this->get_icd_patient($base,$regpid,'t');

    $tpl->assign(array(
		'VLOGO'    => $vlogo,
		'VCOMPANY'  => $base->getLang($company),
		'VADDRESS'  => $base->getLang($address),
		'PHONEFAX'  => $base->getLang('Phone/Fax'),
		'VPHONE'    => $phone,
		'VFAX'    => $fax,
		'VCITY'     => $city,
		'VPROV'     => $base->getLang($provinsi),
		
		'No. Tagihan'			=> $base->getLang('Nomor Tagihan'),
		'Nomor Registrasi'		=> $base->getLang('Nomor Registrasi'),
		'Tanggal Registrasi'	=> $base->getLang('Tanggal Registrasi'),
		
		'Nama'		=> $base->getLang('Nama Pasien'),
		'Umur'		=> $base->getLang('Umur'),
		'Alamat'		=> $base->getLang('Alamat'),
		'DokKirim'		=> $base->getLang('Dokter Pengirim'),
		'DokPerawat'	=> $base->getLang('Dokter yang merawat'),
		'Diagnosa'		=> $base->getLang('Diagnosa'),
		
		'Penjamin'		=> $base->getLang('Penjamin'),
		'No Pegawai'	=> $base->getLang('No Pegawai'),
		'Nama Pegawai'	=> $base->getLang('Nama Pegawai'),
		'KelasRawat'	=> $base->getLang('Kelas'),
		
		'TGL'		=> ($rs->fields['is_inpatient']=='f')? '' : $base->getLang('TANGGAL'),
    ));
	
	$dokterkirim = $rs->fields['referrer_dr'];
	
	if($rs->fields['referrer_dr'] != 'Keinginan Sendiri')
		$dokterkirim .= ' : '.$rs->fields['referrer_name'];
	
	if($rs->fields['referrer_dr']!='' && $rs->fields['referrer_dr'] != 0)
		$dokterkirim .= ' '.$base->dbgetone('SELECT name_real FROM person WHERE pid = '.$rs->fields['referrer_internal_dr']);
	
    $addr = 	($rs->fields['pid']!=0)
				?$rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province']
				:$this->_get_patient_bebas_addr($base,$regpid);
    //$nama = $rs->fields['name_real'] .' '. $rs->fields['name_marga'];
    $reg  = $this->get_admit_id($rs->fields['regpid']);
    $nmr  = $this->get_medical_record_id($rs->fields['pid']);
    $nkw  = $this->get_kwitansi_id($bpid);
    $nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga'] : $this->_get_patient_bebas_name($base,$regpid);
    if ($rs->fields['is_closed'] == 't')
    {
      $belum = '';
	  $pay_stat = "S B";
    }
    else
    {
      $belum = $base->getLang('B E L U M') . "&nbsp;&nbsp;&nbsp;&nbsp;";
	   $pay_stat = "B B";
    }
/*
    $subtot   = $this->format_money($base,$rs->fields['total_amount']);
    $bayar    = $this->format_money($base,$rs->fields['jml_bayar']);
    $totbayar = $subtot;

    $jml_bayar = $rs->fields['jml_bayar'];
    $jml_total = $rs->fields['total_amount'];
*/

	/* dadan @ 2007-11-21;
	 * Jika drug_mode = 1 ato 2;
	 * kita itung buat obatnya ajah;
	 */
	 if($drug_mode != 0)
	 {
		$minus_p = $rs->fields['amount_bpr']; // drugs cost buat pasien
		$minus_c = $rs->fields['potongan_bpr']; // drugs cost buat company
	 }
	 
	// by ddn @ 2007-11-09
	if($this->get_var('tipe')=='b') // perusahaan
	{
		$subtot   = $this->format_money($base,($rs->fields['total_discount'] - $minus_c));
		$bayar    = $this->format_money($base,($rs->fields['total_discount'] - $minus_c));
		$jml_bayar = 0;
		$jml_total = $rs->fields['total_discount'] - $minus_c;
	}
	else // pasien
	{		
    if($ins_pay_type==1)
    {
      #$subtot   = $this->format_money($base,($rs->fields['total_amount']+$rs->fields['total_discount']) - $minus_p);
			$subtot   = $this->format_money($base,($rs->fields['total_amount']) - $minus_p);
      $bayar    = $this->format_money($base,$rs->fields['jml_bayar'] - $minus_p);
      $jml_bayar = $rs->fields['jml_bayar'] - $minus_p;
      #$jml_total = ($rs->fields['total_amount']+$rs->fields['total_discount']) - $minus_p;
			$jml_total = ($rs->fields['total_amount']) - $minus_p;
    }
    else
    {
      $subtot   = $this->format_money($base,$rs->fields['total_amount'] - $minus_p);
      $bayar    = $this->format_money($base,$rs->fields['jml_bayar'] - $minus_p);
      $jml_bayar = $rs->fields['jml_bayar'] - $minus_p;
      $jml_total = $rs->fields['total_amount'] - $minus_p;
    } 
	}
		
	$totbayar = $subtot;
	$sisa = $jml_total;
	//$sisa = $totbayar;
	
	if($sisa < 0) $sisa = 0;


    $regdate = $d->dbtstamp2string($rs->fields['reg_date']);
    $tgl = $d->dbtstamp2string($rs->fields['bill_date']);
		$jams = explode(" ",$rs->fields['bill_date']);
		$j = explode(":",$jams[1]);
		$jam = "{$j[0]}:{$j[1]}";
		switch ($rs->fields['financial_class_nr'])
		{
			case '1' : $tipe_pemb='Asuransi'; break;
			case '2' : $tipe_pemb='Perusahaan'; break;
			case '3' : $tipe_pemb='Bayar Cash'; break;
		}

	$is_rekap = $this->get_var('is_rekap', false);
//	if ($is_rekap) {
		$tpl->defineDynamicBlock('rowPasienFirm');
		$sql_firm = "	SELECT 	CASE WHEN r.firm_member IS NOT NULL AND r.firm_member > 0
            					THEN i.ifirm_name||' / '||(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=r.firm_member)
       							ELSE i.ifirm_name END AS ifirm_name
								--, r.nama_pegawai, r.nopeg 
						FROM 	insurance_firm i 
						INNER 	JOIN regpatient r ON r.ifirm_id = i.ifirm_id 
						WHERE 	regpid = " . $rs->fields['regpid'];
		$penjamin = $base->dbgetone($sql_firm);
						
		/*				
		$firm = $base->db->getRow($sql_firm);
		if (empty($firm)) {
			$tpl->assign('rowPasienFirm', '');
			$tpl->assign('PENANGGUNG_JAWAB', '');
		} else {
			$tpl->assignDynamic('rowPasienFirm', array(
				'P_FIRMNAME'	=> $firm['ifirm_name'],
				'P_ASSURANCEID'	=> $firm['nopeg']
			));
			$tpl->parseConcatDynamic('rowPasienFirm');
		
			$penanggung_jawab = !empty($firm['nama_pegawai']) ? $firm['nama_pegawai'] : ucwords($nama);
			$tpl->assign('PENANGGUNG_JAWAB', $penanggung_jawab);
		}*/
//	}
	
	$nopeg = $rs->fields['nopeg'];
	$namapeg = $rs->fields['nama_pegawai'];
	
	//$paid_by = ($rs->fields['paid_by']!='')?$rs->fields['paid_by']:'';
	$paid_by = ($rs->fields['contact_person']!='')?$rs->fields['contact_person']:'';
	#$base->db->debug = true;
	$nokwi = $base->dbGetOne("	SELECT 	MAX(a.nokwi)
								FROM 	nomor_kwitansi a, bill_patient_payment b
								WHERE 	a.id_bayar=b.bpayid
										AND b.bpid=".$bpid);
										
										
	// ---- Dirubah untuk menhindari umur yang salah dari OTC,  Antio (antio_7@yahoo.com)
	if( $rs->fields['pid'] != '0')
	{
		$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);
	}
	else
	{
		$umur ='';
	}
	
	// cari kelas
	if($this->get_var('tipe')=='a')
	{
		if($rs->fields['current_bed_nr'] =='')
			$kelas = 'Outpatient';
		else
			$kelas = $base->dbgetone("SELECT class_name FROM vhotel_allbed WHERE hbid = ".$rs->fields['current_bed_nr']);
	}
	else
	{
		$jkid = $base->dbgetone("SELECT jkid FROM bill_patient_row WHERE bpid = ".$bpid);
		if($jkid =='')
			$kelas = 'Outpatient';
		else
			$kelas = $base->dbgetone("SELECT class_name FROM vhotel_allbed WHERE hcid = ".$jkid);
	}
	
    $tpl->Assign(array(
		//'NOURUT'		=> ($rs->fields['no_urut']!='') ? "".$base->getLang('No Urut')." : ".$rs->fields['no_urut'] : "",
		'NOURUT'		=> ($rs->fields['no_urut']!='') ? $rs->fields['no_urut'] : "",
		'NOKWI'		=> $nokwi,
		'PID'         => $rs->fields['pid'],
		'REGPID'      => $rs->fields['regpid'],
		'SID'         => MYSID,
		'BPID'        => $this->get_var('bpid'),
		'NKW'         => $nkw,
		'PAID_BY'		=> $paid_by,
		'BILL_NO'		=> $this->get_bill_number($base, $bpid),
		'NAMA'        => ucwords($nama),
		'NOREG'       => $reg,
		'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
		'ADDR'        => wordwrap(ucwords($addr), 50, "\n&nbsp;"),
		'PEMB_TYPE'   => $tipe_pemb,
		'REGDATE'     => $regdate,
		'DISCDATE'    => ($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'0/00',
		'VUMUR'		=> $umur,
		'DOKTERKIRIM'	=> $dokterkirim,
		'DOKTER'      => ucwords($rs->fields['dokter']),
		'OLEH'        => $_SESSION['userdata']->real_name,
		'TANGGAL'     => $tgl,
		'JAM'	    	=> $jam,
		'PAY_STAT'	=> $pay_stat,
		'BAYAR'       => $bayar,
		'P_FIRMNAME'	=> ($penjamin=='') ? '-' : $penjamin,
		'NOPEG'			=> ($penjamin=='') ? '-' : $nopeg,
		'NAMAPEG'			=> ($penjamin=='') ? '-' : $namapeg,
		'VDIAGNOSA'			=> $diag,
		
		'VCLASS'			=> $kelas,
		
		'PRINT'				=> $base->getLang('Print'),
		'PRINT_ALL'   => $base->getLang('Print All'),
		'PRINT_REKAP'	=> $base->getLang('Print Rekap'),
		'CLOSE'				=> $base->getLang('Tutup'),
		'BELUM'       => $belum
    ));
		  #$base->db->debug = false;
		//-----end fill static DB
		$sql = "SELECT a.* FROM bill_patient_payment a WHERE bpid='$bpid' ORDER BY a.bpayid";
    	$rs = $base->dbquery($sql);
		$rs->MoveLast();
		$no_pay = $rs->fields['bpayid'];
		$tpl->assign('NKP'	,	$this->get_kwitansi_id($no_pay));
	}/*}}}*/
	
	function sub_printout_bill_consumable($base)
	{
		$ok = $this->get_var('ok');
		$tpl = $base->_get_tpl('print_bill_consumable.html');
		if($ok=='') $tpl = $base->_get_tpl('printout_bill_consumable.html');
		$tpl->defineDynamicBlock(array('rowPasienFirm','row_obt'));
		$this->info_rs($base, $tpl);
		
		$d = New dateparse;
		$bpid   = $this->get_var('bpid');
		$regpid = @intval($this->get_var('regpid'));
		
		$sql = "SELECT amount,discount,real_amount, description,numcount
				FROM 	bill_patient_row
				WHERE 	bpid='$bpid' and bphid = 16
				ORDER BY description
				";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$tpl->assignDynamic('row_obt', array(
					'DESC'		=>	'-',
					'AMOUNT'		=>	'-',
					'UNIT'			=>	'-',
				));
		} else {
			$total = 0;
			while(!$rs->EOF) {
				$tpl->assignDynamic('row_obt', array(
					'DESC'		=>	$rs->fields['description'],
					'AMOUNT'		=>	$rs->fields['amount'],
					'UNIT'			=>	round($rs->fields['numcount'],0),
				));
				$total += $rs->fields['amount'];
				$tpl->parseConcatDynamic('row_obt');
				$rs->moveNext();
			}
		}
		
		//-----begin fill static DB
		$sql = "SELECT
			  b.*,
			  (SELECT d.nama FROM list_dokter d WHERE d.pid=a.doctor_id) as dokter,
							x.name_short,x.dept_code,
			  a.reg_date,a.discharge_date,a.financial_class_nr,a.referrer_dr,a.current_dept_nr,a.pid,a.no_urut,
			  c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,
			  c.addr_province,
			  (SELECT SUM(e.amount) FROM bill_patient_payment e WHERE e.bpid=b.bpid) as jml_bayar,
			  (b.total_amount + b.total_discount) as tot_tagihan
			  ,(SELECT bpp.paid_by FROM bill_patient_payment bpp WHERE bpp.bpid=b.bpid AND bpp.paid_by IS NOT NULL ORDER BY bpp.bpid DESC LIMIT 1) as paid_by
			  ,AGE(c.date_birth) AS umur
			  ,c.contact_person
			FROM bill_patient b,regpatient a, person c,department x
			WHERE
			  b.bpid='$bpid' AND b.regpid=a.regpid AND a.pid=c.pid AND x.did=a.current_dept_nr";
		$rs = $base->dbquery($sql);//echo $sql;
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
			return;
		}
		
		$addr = 	($rs->fields['pid']!=0)
					?$rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province']
					:$this->_get_patient_bebas_addr($base,$regpid);
    
		$reg  = $this->get_admit_id($rs->fields['regpid']);
		$nmr  = $this->get_medical_record_id($rs->fields['pid']);
		$nkw  = $this->get_kwitansi_id($bpid);
		$nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga'] : $this->_get_patient_bebas_name($base,$regpid);
		if ($rs->fields['is_closed'] == 't')
		{
		  $belum = '';
		  $pay_stat = "S B";
		}
		else
		{
		  $belum = $base->getLang('B E L U M') . "&nbsp;&nbsp;&nbsp;&nbsp;";
		   $pay_stat = "B B";
		}

		// by ddn @ 05-02-15
		$subtot   = $this->format_money($base,$rs->fields['tot_tagihan']);
		$bayar    = $this->format_money($base,$rs->fields['jml_bayar']);
		$totbayar = $subtot;
	
		$jml_bayar = $rs->fields['jml_bayar'];
		$jml_total = $rs->fields['tot_tagihan'];
	
		$sisa = ($jml_total) - $jml_bayar;

		$regdate = $d->dbtstamp2string($rs->fields['reg_date']);
		$tgl = $d->dbtstamp2string($rs->fields['bill_date']);
		$jams = explode(" ",$rs->fields['bill_date']);
		$j = explode(":",$jams[1]);
		$jam = "{$j[0]}:{$j[1]}";
		switch ($rs->fields['financial_class_nr'])
		{
			case '1' : $tipe_pemb='Asuransi'; break;
			case '2' : $tipe_pemb='Perusahaan'; break;
			case '3' : $tipe_pemb='Bayar Cash'; break;
		}
		
		$paid_by = ($rs->fields['contact_person']!='')?$rs->fields['contact_person']:'';		
		$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);
		
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
				
		$sql_firm = "	SELECT 	CASE WHEN r.firm_member IS NOT NULL AND r.firm_member > 0
            					THEN i.ifirm_name||' / '||(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=r.firm_member)
       							ELSE i.ifirm_name END AS ifirm_name
								, r.nama_pegawai, r.nopeg 
						FROM 	insurance_firm i 
						INNER 	JOIN regpatient r ON r.ifirm_id = i.ifirm_id 
						WHERE 	regpid = " . $rs->fields['regpid'];
		$firm = $base->db->getRow($sql_firm);
		if (empty($firm)) {
			$tpl->assign('rowPasienFirm', '');			
		} else {
			$tpl->assignDynamic('rowPasienFirm', array(
				'P_FIRMNAME'	=> $firm['ifirm_name'],
				'P_ASSURANCEID'	=> $firm['nopeg']
			));
		}
		
		$tpl->assign(array(
			'VCOMPANY'  => $base->getLang($company),
			'VADDRESS'  => $base->getLang($address),
			'PHONEFAX'  => $base->getLang('Phone/Fax'),
			'VPHONE'    => $phone,
			'VCITY'     => $city,
			'VPROV'     => $base->getLang($provinsi),
			'TAGIHAN'		=> $base->getLang('TAGIHAN'),
			'INVOICE PEMBAYARAN'=> $base->getLang('Bill Patient'),
			'No. RM'	=> $base->getLang('No. RM'),
			'SISA TAGIHAN' => $base->getLang('SISA TAGIHAN'),
			//'ROW_PETUGAS' => 'Row of '."".$base->getLang('PETUGAS')."",
			'NAMA '		=> $base->getLang('NAMA'),
			'ALAMAT'		=> $base->getLang('ALAMAT'),
			'P.JAWAB'		=> $base->getLang('P.JAWAB'),
			'DOKTER '		=> $base->getLang('DOKTER'),
			'MASUK'		=> $base->getLang('tgl. MASUK'),
			'UMUR'		=> $base->getLang('UMUR'),
			'Perusahaan'	=> $base->getLang('Perusahaan'),
			'ASURANSI'	=> $base->getLang('ASURANSI'),
		  
			'NOURUT'		=> ($rs->fields['no_urut']!='') ? $rs->fields['no_urut'] : "",
			'PID'         => $rs->fields['pid'],
			'REGPID'      => $rs->fields['regpid'],
			'SID'         => MYSID,
			'BPID'        => $this->get_var('bpid'),
			'PAID_BY'		=> $paid_by,
			'NAMA'        => ucwords($nama),
			'NOREG'       => $reg,
			'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
			'ADDR'        => wordwrap(ucwords($addr), 50, "\n&nbsp;"),
			'REGDATE'     => $regdate,
			'VUMUR'		=> $umur,
			'DOKTER'      => ucwords($rs->fields['dokter']),
			'TANGGAL'     => $tgl,
			'JAM'	    	=> $jam,
			'BAYAR'       => $bayar,
			'DESC'			=> $base->getLang('Uraian'),
			'UNIT'			=> $base->getLang('Unit'),
			'TOTAL'			=> $base->getLang('Total'),
			'VTOTAL'		=> $total . '.00',
			'Terbilang'       => $base->getLang('Terbilang'),		
			
		));
		
		//loadclass('nominal');
		//$nm = new nominal;
		$money = str_replace('Rp ', '', str_replace(',00', ',-', str_replace('.','',$total)));
		#echo '<pre>';
		#print_r($this->S);
		#echo '</pre>';
		$tpl->assign(array('vterbilang'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($money,$_SESSION['language'])." rupiah)")));
		
		$this->tpl = $tpl;
	}

	function sub_printout_button($base)
	{		
		$autoprint = $this->get_var('autoprint');
		if($autoprint=='t') return;
		$tpl = $base->_get_tpl('printout_button.html');	
		$mod = $this->get_var('mod');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$bpid = $this->get_var('bpid');
		$ok = $this->get_var('ok');
		$tipe = $this->get_var('tipe','a');
		$drug_mode = $this->get_var('drug_mode',0);
		$detail = $this->get_var('detail');
		switch($mod) 
		{
			case 'kasir_preview_bill_rekap' :	$src = 'print.php?mod=kasir_preview_bill_rekap&regpid='.$regpid.'&pid='.$pid.'&bpid='.$bpid.'&printable=yes&is_rekap=1&tipe='.$tipe.'&ok=1&drug_mode='.$drug_mode.'&detail='.$detail.'&'.MYSID;
												break;
			case 'kasir_preview_bill_printable' : $src = 'print.php?mod=kasir_preview_bill_printable&regpid='.$regpid.'&pid='.$pid.'&bpid='.$bpid.'&printable=yes&tipe='.$tipe.'&ok=1&drug_mode='.$drug_mode.'&detail='.$detail.'&'.MYSID;
												break;
			case 'kasir_preview_bill_obat' : $src = '?mod=kasir_preview_bill_obat&regpid='.$regpid.'&pid='.$pid.'&bpid='.$bpid.'&ok=1&drug_mode='.$drug_mode.'&detail='.$detail.'&'.MYSID;
												break;									
		}
		$tpl->assign(array(
				'SRC'			=>	$src,
				'none_print'	=>	($ok!='')?'none':'',
				));
		$this->tpl = $tpl;
	}
	
	
	//----------------kasir down payment ---------------------
	
	// start : preview bill untuk perusahaan
	function sub_printout_bill_printable_firm($base)
    {
		$regpid = $this->get_var('regpid');
		$bpid = $this->get_var('bpid');
		$ok = $this->get_var('ok');
		$d = new dateparse;
		
		if($ok=='') $tpl = $base->_get_tpl('invoice_firm.html');
		else $tpl = $base->_get_tpl('print_invoice_firm.html');
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		
		$sql_x = "									
							SELECT 	a.bprid,a.regpid,a.bpid
									, (CASE WHEN a.bphid=25 THEN 7 WHEN  a.bphid=10 THEN 9 ELSE a.bphid END) AS bphid
									,a.bill_id,a.coaid,a.amount,a.numcount,a.discount,a.title
									,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
									,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan
									,a.bphid_type,(CASE WHEN a.bphid=25 THEN 
														(SELECT hdrname FROM bill_patient_header WHERE bphid=7)
													WHEN a.bphid=10 THEN 
														(SELECT hdrname FROM bill_patient_header WHERE bphid=9)
													ELSE b.hdrname END) AS hdrname, b.no_urut
							FROM bill_patient_row a,bill_patient_header b
							WHERE a.bphid=b.bphid AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11							
									AND a.regpid='{$regpid}' AND a.bphid<>16 AND a.bphid<>29
							
							UNION ALL
							
							(SELECT  NULL as bprid,529 as regpid,458 as bpid,bphid,NULL as bill_id,NULL as coaid
									,sum(amount) as amount, 1 AS numcount,sum(discount) as discount,NULL as title
									,'Biaya Obat & Alkes Perawatan Keseluruhan' as description
									, NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time
									,NULL as create_id,NULL as create_time,NULL as input_date, NULL as gmtid
									,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid
									,NULL as bill_type,NULL as potongan,NULL as bphid_type
									,'Biaya Obat dan Alkes Perawatan' as hdrname,0 as no_urut
							FROM 	bill_patient_row
							WHERE 	bpid='{$bpid}' and bphid='16'
							GROUP BY bphid)				
							
							UNION ALL
							
							(SELECT  NULL as bprid,529 as regpid,458 as bpid,bphid,NULL as bill_id,NULL as coaid
									,sum(amount) as amount,1 AS numcount,sum(discount) as discount,NULL as title
									,'Biaya Obat & Alkes Operasi Keseluruhan' as description,NULL as doctor_id
									,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id
									,NULL as create_time,NULL as input_date,NULL as gmtid,sum(real_amount) as real_amount
									,NULL as ifirm_id,NULL as jkid,NULL as is_paid,NULL as bill_type
									, NULL as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Operasi' as hdrname,0 as no_urut
							FROM 	bill_patient_row
							WHERE 	bpid='{$bpid}' and bphid='29'
							GROUP BY bphid)				
        					
							UNION ALL				
            				
							SELECT a.bprid,a.regpid,a.bpid,9 AS bphid,a.bill_id,NULL as coaid,SUM(a.amount) AS amount
									,a.numcount,a.discount as discount,a.title,'Jasa Tim Operasi' as description
									,NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time
									,NULL as create_id,NULL as create_time,NULL as input_date,NULL as gmtid
									,SUM(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid
									,NULL as bill_type,NULL as potongan,NULL as bphid_type			
									,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7)
										WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
										ELSE b.hdrname END) AS hdrname,b.no_urut
            				FROM bill_patient_row a,bill_patient_header b
							WHERE a.bphid=b.bphid							
							AND a.regpid='{$regpid}' AND title='asisten'
							GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
									,a.bprid,a.bpid,a.bill_id,a.doctor_id,a.discount
        					
							UNION ALL
								
							SELECT a.bprid,a.regpid,a.bpid, 9 AS bphid,a.bill_id,NULL as coaid,SUM(a.amount) AS amount
									,1 as numcount,a.discount as discount,a.title,'Jasa Dokter Anastesi
									,'||(SELECT nama from list_dokter where pid=a.doctor_id)||'('||count(a.bphid)||')' as description
									,a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time
									,NULL as create_id,NULL as create_time,NULL as input_date,NULL as gmtid
									,SUM(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid
									,NULL as is_paid,NULL as bill_type,NULL as potongan,NULL as bphid_type							
									,(SELECT hdrname FROM bill_patient_header WHERE bphid=9) AS hdrname,b.no_urut
							FROM bill_patient_row a,bill_patient_header b
							WHERE a.bphid=b.bphid
							AND a.regpid='{$regpid}' AND a.bphid=11
							GROUP BY a.doctor_id,title,a.bphid,a.regpid,b.hdrname,b.no_urut
									,a.bprid,a.bpid,a.bill_id,a.discount
				"; //echo $sql;
		$sql = "SELECT * FROM (".$sql_x.") x 
				WHERE --x.bphid<>24  AND 
						x.bpid='{$bpid}' AND x.discount > 0 
				ORDER BY x.no_urut, x.bprid";
		$rs = $base->dbQuery($sql);
		$total = 0;
		$tot_diskon = 0;
		while(!$rs->EOF) 
		{			
			// Sets for unit.
			$numcount = round((float) $rs->fields['numcount'], 1);
			if ($numcount > 1) {
				$unit = $numcount;
			} else {
				$unit = 1;
			}
		
			if($rs->fields['numcount']==0 || $rs->fields['numcount']=='' || empty($rs->fields['numcount']))
			{
				$bhrgsatuan = '0,00';
			}
			else
			{
				$bhrgsatuan = $this->format_money($base,
										floatval($rs->fields['real_amount'] /
										$rs->fields['numcount']), false, 2, true);
			}
			$bhrgsatuan = str_replace(',00', ',-', $bhrgsatuan);
			$amount = $this->format_money($base, $rs->fields['discount'], false, 2, true);
			//if($rs->fields['bphid']==7)  $rs->fields['description'] = $base->getLang('Biaya Kamar');
			$tpl->assignDynamic('row', array(
				'DESC'		=>	$rs->fields['description'],
				'QTY'		=>	$unit,
				'AMOUNT'	=>	$bhrgsatuan,
				'TOTAL'		=>	$amount,
				));
				
			// alternatif total selain pake query
			$total += $rs->fields['discount'];
			
			// header			
			$vhead = $base->dbGetOne('SELECT hdrname FROM bill_patient_header WHERE bphid = ' . $rs->fields['bphid']);
			if($head != $rs->fields['bphid']) {				
				$tpl->assignDynamic('row', array(
				'HEAD'		=>	$vhead,		
				'nhead'		=>	'',		
				));
				//$tpl->parseConcatDynamic('row');
			}
			else 
			{				
				$tpl->assignDynamic('row', array(				
				'nhead'		=>	'none',		
				));
			}
			$head = $rs->fields['bphid'];
				
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$sql = "SELECT SUM(discount) FROM (".$sql_x.") x 
				WHERE --x.bphid<>24  AND 
						x.bpid='{$bpid}' AND x.discount > 0 
				";
		$vamount = $base->dbGetOne($sql);
		$tpl->assign('Total', $this->format_money($base,$vamount, false, 2, true));
		
		loadclass('nominal');
		$nm = new nominal;
		$sql = "
				SELECT (SELECT SUM(e.amount)
					   FROM bill_patient_payment e
					   WHERE e.bpid=b.bpid) as jml_bayar,
					   (b.total_amount + b.total_discount) as tot_tagihan
					   , c.pid, c.name_real, a.regpid, age(c.date_birth) as date_birth
					   , c.addr_str, d.ifirm_id, d.ifirm_name, a.reg_date, a.discharge_date
					   , (SELECT f.name_real FROM person f WHERE f.pid=a.doctor_id) as dokter
				FROM bill_patient b
					 LEFT JOIN regpatient a ON a.regpid=b.regpid
					 LEFT JOIN person c ON c.pid=a.pid
					 LEFT JOIN insurance_firm d ON d.ifirm_id=a.ifirm_id
				WHERE b.bpid='{$bpid}'
				";
		$rs = $base->dbQuery($sql);		
		$sisa = $rs->fields['tot_tagihan'] - $rs->fields['jml_bayar'];
		$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['date_birth']);
		if($rs->fields['ifirm_id']=='') $gnone = 'none';
		$tpl->assign(array(
				'NOMINAL'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($vamount,$_SESSION['language'])." rupiah)"),
				//'SISA' => str_replace('Rp. ','',str_replace(',00', ',-', $this->format_money($base, $sisa, false, 2, true))),
				'SISA' => str_replace(",00",",-",$this->format_money($base, $sisa)),
				'NOMINAL_SISA'	=> $base->money2string($sisa,$_SESSION['language'])." RUPIAH",
				//'ROW_PETUGAS' => 'Row of '."".$base->getLang('PETUGAS')."",
				'PID'         => $rs->fields['pid'],
				'REGPID'      => $rs->fields['regpid'],
				'SID'         => MYSID,
				'BPID'        => $this->get_var('bpid'),
				'NAMA'        => ucwords($rs->fields['name_real']),
				'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
				'ADDR'        => wordwrap(ucwords($rs->fields['addr_str']), 50, "\n&nbsp;"),
				'REGDATE'     => $d->dbtstamp2string($rs->fields['reg_date']),
				'DISCDATE'    => ($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'0/00',
				'VUMUR'			=> $umur,
				'DOKTER'      => ucwords($rs->fields['dokter']),
				'IFIRM_NAME'	=> $rs->fields['ifirm_name'],
				'gnone'			=> $gnone,
				'TANGGAL'		=> $d->dbtstamp2string(date('Y').'-'.date('m').'-'.date('d')),
				'NOURUT'		=> $bpid,
				'JAM'			=> date('H').':'.date('i'),
				));
		
		$this->tpl = $tpl;
	}
	// end : preview bill untuk perusahaan
	
	//dikdik
	function sub_printout_bill_xls(&$base)
    {
					$is_excel=$this->get_var('is_excel');			
					if ($is_excel == 'yes') 
					{
						header('content-type: application/vnd.ms-excel');
						header('Content-Disposition: attachment; filename=print_invoice_kedoya.'.xls);
						$tpl=$base->_get_tpl('print_invoice_kedoya_xls.html');
						
						$filename = $base->kcfg['basedir']."/images/style.css";
						$fd 			= fopen ($filename, "r");
						$css 			= fread ($fd, filesize ($filename));
						fclose ($fd);
						
						$tpl->assign('STYLE.CSS'	, $css);
					}
					else
					{
					  $tpl = $base->_get_tpl('print_invoice_kedoya.html');
					}		  
            
			$regpid = $this->get_var('regpid');
			$ok = $this->get_var('ok');
			$is_rekap = $this->get_var('is_rekap');
			$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
			$_SESSION['is_inpatient'] = $is_inpatient;
			$vg_bpid = (int) $this->get_var('bpid');
			$vg_tipe =  $this->get_var('tipe', 'a');
			
			$print = $this->get_var('print');
			$bphid = $base->dbGetOne("SELECT bphid FROM bill_patient_row WHERE bpid=".$this->get_var('bpid'));
      
			if($is_inpatient=='f')
    		{			
					//echo 'ok : '.$ok;
    		  $test = 'bill_patient2.html';
    			#$tpl = $base->_get_tpl('bill_patient2.html');
    			//if($ok=='')$tpl = $base->_get_tpl('print_invoice2.html');
          if($ok=='')$tpl = $base->_get_tpl('print_invoice_kedoya_xls.html');
         $title = ($bphid == 16) ? "Kwitansi Farmasi" : 'Kwitansi Rawat Jalan'; 
    		}
			else // RAWAT INAP
			{ 
				if($is_rekap=='') // DETAIL
				{					
					$test = 'bill_patient_inap2.html';
          //$tpl = $base->_get_tpl('bill_patient_inap2.html');
          $tpl = $base->_get_tpl('bill_patient_inap2_kedoya.html');
					//if($ok!='')$tpl = $base->_get_tpl('bill_patient_inap_print.html');
          if($ok!='')$tpl = $base->_get_tpl('bill_patient_inap_print_kedoya.html');
				} 
				else // REKAP
				{
					$test = 'bill_patient_inap_rekap.html';
          //$tpl = $base->_get_tpl('bill_patient_inap_rekap2.html');
          $tpl = $base->_get_tpl('bill_patient_inap_rekap2_kedoya.html');
					if($ok!='')$tpl = $base->_get_tpl('bill_patient_inap_print_rekap.html');
				}
        
        $title = "Invoice Rawat Inap";
				
			}
      
      
      $tpl->assign(array(
        'VNOTE' => ($bphid == 16) ? "- Harga diatas sudah termasuk PPN<br />- Harap menghubungi kami, jika ada ketidaksesuaian obat yang diterima" : "",
        'VTITLE'  => $title,
      ));
      
			$this->info_rs($base, $tpl);
			//echo $test;
			;
			$print_no = $base->dbgetone("SELECT coalesce(MAX(print_no),0) + 1 FROM histori_print_bill WHERE bpid = ".$vg_bpid." AND type='".$vg_tipe."'");		
			//echo $print;
						
			if($print=='yes')
			{
				if($print_no=='') $print_no = 1;
				
				$pid = $base->dbgetone('SELECT pid FROM regpatient WHERE regpid = '.$regpid);
								
				$total_save = (int)$this->get_var('total');	
				$bill_no = $this->get_var('bill_no');		
			
				$sql = "INSERT INTO histori_print_bill(bpid,create_id,print_no,type,regpid,pid,jumlah,bill_no) 
						VALUES (".$vg_bpid.",".$_SESSION['userdata']->pid.",".$print_no.",'".$vg_tipe."','".$regpid."',".$pid.",".$total_save.",'".$bill_no."')";
				$base->dbquery($sql);		
				//$onload = 'onload="window.print();"';
				$onload = 'window.print();';
			}
			
			$tpl->assign(array(
				'VPRINT'	=>	($print_no == 1) ? $base->getLang("ASLI") : 'COPY', //$print_no,
				'VONLOAD'	=>  $onload,
			));
						
			// generate print setting		------------------------------------------------
			
			$tpl->defineDynamicBlock(array('row_setting', 'row_dp', 'row_retur'));
			$reload = (int) $this->get_var('reload');
			$vg_regpid = (int) $this->get_var('regpid');
			$vg_pid = (int) $this->get_var('pid');
			$vg_bpid = (int) $this->get_var('bpid');
			$vg_tipe =  $this->get_var('tipe', 'a');
			$drug_mode = $this->get_var('drug_mode','0');
			
			$payable = $this->get_var('payable','all');
			$grpname = $this->get_var('grpname','no');
			$is_rekap = $this->get_var('is_rekap','');
			$vresep = $this->get_var('vresep','no');
			$detailra = $this->get_var('detailra','no');
			
			$print = $this->get_var('toprint');
			
			$tpl->assign(array(
				'Tampilkan obat hanya Resep'=>	$base->getLang('Tampilkan obat hanya resep'),
				'Tampilkan Detail Racikan'	=>	$base->getLang('Tampilkan Detail Racikan'),
				'Yes'												=>	$base->getLang('Ya'),
				'No'												=>	$base->getLang('Tidak'),
				'Group By Name'							=>	$base->getLang('Grup Berdasarkan Nama'),
				'reload'										=>	$base->getLang('Reload'),
				'View Rekap'								=>	$base->getLang('Rekap'),
				
				'CHKPALL'										=>  ($payable=='all') ? 'checked="checked"' : '',
				'CHKPNOT'										=>  ($payable=='not0') ? 'checked="checked"' : '',
				
				'CHKGALL'										=>  ($grpname=='yes') ? 'checked="checked"' : '',
				'CHKGNOT'										=>  ($grpname=='no') ? 'checked="checked"' : '',
				
				'CHKVRYES'									=>  ($is_rekap=='1') ? 'checked="checked"' : '',
				'CHKVRNO'										=>  ($is_rekap=='') ? 'checked="checked"' : '',
				
				'CHKORALL'									=>  ($vresep=='yes') ? 'checked="checked"' : '',
				'CHKORNOT'										=>  ($vresep=='no') ? 'checked="checked"' : '',
				
				'CHKDRALL'									=>  ($detailra=='yes') ? 'checked="checked"' : '',
				'CHKDRNOT'										=>  ($detailra=='no') ? 'checked="checked"' : '',
				
				'PID'												=> $vg_pid,
				'REGPID'										=> $vg_regpid,
				'BPID'											=> $vg_bpid,
				'TIPE'											=> $vg_tipe,
				'SID'												=> MYSID,
				'TANGGAL_HEAD'							=>	$base->getLang('TANGGAL ATAS'),
				'KET_HEAD'								=>	$base->getLang('KET'),
				'JML_HEAD'								=>	$base->getLang('JML'),
				'NILAI_HEAD'							=>	$base->getLang('NILAI'),
			));
			
			$sql = "SELECT bphid , hdrname 
							FROM bill_patient_header 
							WHERE bphid IN (SELECT DISTINCT bphid 
											FROM bill_patient_row 
											WHERE bpid = ".$vg_bpid.")
							ORDER BY no_urut";
									
			$rs = $base->dbquery($sql);
			while(!$rs->EOF)
			{
				$groupsetting = '';
						
				if($reload==1)
				{
					if($print[$rs->fields['bphid']] == 't')
						$checked = ' checked="checked" ';
					else						
						$checked = ' ';
				}
				else
					$checked = ' checked="checked" ';
				
				$tpl->assignDynamic('row_setting',array(
					'checked'					=> $checked,
					'GROUPSETTING'	=> $groupsetting,
					'BPHID'	=> $rs->fields['bphid'],
					'HEADER'	=> $rs->fields['hdrname'],
				));
				$tpl->parseConcatDynamic('row_setting');
				
				$rs->moveNext();
			}
            
      
      $sqlx = "SELECT reg_date as reg_date, pay_date as pay_date 
              FROM regpatient a
              LEFT JOIN bill_patient c ON (a.regpid=c.regpid)
              LEFT JOIN bill_patient_payment b ON (b.bpid=c.bpid AND b.bpid='$vg_bpid') 
              WHERE a.regpid=".$vg_regpid." ";
      $rsx = $base->dbQuery($sqlx);
      
      if($rsx->fields['pay_date'] != '')
      {
        $addsql1 = " AND DATE(a.deposit_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
        $addsql2 = " AND DATE(b.payback_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
      }
      else
      {
        $addsql1 = " AND DATE(a.deposit_date) >= DATE('".$rsx->fields['reg_date']."') ";
        $addsql2 = " AND DATE(b.payback_date) > DATE('".$rsx->fields['reg_date']."') ";
      }
         
				
			# ikal
			$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
			//List RETUR
			/*$sqc = "SELECT DISTINCT 'ada'
							FROM gl_trans a, regpatient b
							WHERE a.gttid = 55 AND a.regpid = b.regpid 
										AND b.regpid = $vg_regpid";
			$adaretur = $base->dbGetOne($sqc);
			
      if($adaretur) {
				$sql = "SELECT a.reff_code, c.description, b.vol, b.debet
								FROM gl_trans a, gl_transdetail b, bill_patient_row c
								WHERE a.regpid = $vg_regpid AND a.gttid = 55 
											AND a.gttid = b.gttid AND a.gltid = b.gltid 
											AND b.gttid_type = 3 AND b.other_id = c.bprid";				
				$rs = $base->dbQuery($sql);
				if($rs->EOF) {
					$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
				}
      	while(!$rs->EOF)
      	{
					$tpl->assignDynamic('row_retur', array(
						'VNORETUR'  		=> $rs->fields['reff_code'],
						'VKETRETUR' 		=> $rs->fields['description'],
						'VJUMLAHRETUR' 	=> $rs->fields['vol'],
						'VHARGARETUR' 	=> $this->format_money($base,$rs->fields['debet']) . ',-',
						
					));
					$tpl->parseConcatDynamic('row_retur');
					$rs->moveNext();
				}
			} else {
				$tpl->assign(array(
						'row_retur'	=>	'',
						'rnone'			=>	'none',
						));
			}*/
			
      //List Downpayment
      $d = new dateparse();
      $sql = "SELECT * FROM
			(
			 SELECT a.bpdid, a.deposit_date,a.amount,a.pid,bool ('t') AS is_deposit,description
			 FROM bill_patient_deposit a LEFT JOIN bill_patient_deposit_detail b ON (b.bpdid=a.bpdid)
       WHERE a.pid = '$vg_pid' $addsql1
        AND (b.regpid IS NULL OR b.regpid=176 )
			 UNION
			 SELECT b.bppid,b.payback_date, b.amount,b.pid,bool ('f'),b.ket as description
			 FROM bill_patient_payback b WHERE b.pid = '$vg_pid' $addsql2
			) AS c ORDER BY deposit_date ASC";
      #if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>';
      $rs = $base->dbQuery($sql);
      
      if($rs->EOF) {
        
        $tpl->assign('row_dp', '<tr><td colspan=6></td></tr>');
      }
      
      while(!$rs->EOF)
      { 
        if ($rs->fields['is_deposit'] == 'f') //pengembalian uang muka
        {
        	$prefix = "PU";
        	$bppid = $rs->fields['bpdid'];
          
          $rs->fields['amount'] = $rs->fields['amount'] * -1;
        }
        else //sudah di ambil
        {
        	$prefix = "DP";
        	$bppid = '';
        }
      
        $tpl->assignDynamic('row_dp', array(
          'VDP_DATE'  => $d->dbtstamp2stringlong($rs->fields['deposit_date']),
          'VRECEIPT_NO' => $prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
          //'VAMOUNT' => $this->format_money($base,$rs->fields['amount']) . ',-',
          'VAMOUNT' => $rs->fields['amount'],
        ));
        $tpl->parseConcatDynamic('row_dp');
        $total_dp += $rs->fields['amount'];
        
        $rs->moveNext();
      }
      
      $tpl->assign('VTOTAL_DP', $total_dp);
			
			// end generate print setting --------------------------------------------

	# INFO KAMAR JI PASIEN RAWAT INAP
			if($is_inpatient=='t') {
					$sqk = "SELECT a.class_name, a.bed_prefix  
									FROM vhotel_allbed a, regpatient b 
									WHERE a.hbid = b.current_bed_nr AND b.regpid = $regpid";
					$rk = $base->dbQuery($sqk);
					
					$tpl->assign(array(
							'Kelas'			=>	$base->getLang('Kelas'),
							'Kamar'			=>	$base->getLang('Kamar'),
							
							'VKELAS'		=>	$rk->fields['class_name'],
							'VKAMAR'		=>	$rk->fields['bed_prefix'],
					));
			}
		
        /*header('Content-Type: text/htmlp');*/
				#$printable = ($this->get_var('printable')=='yes') ? true : false ;
        $this->_fill_preview_bill($base, $tpl, $printable,$is_rekap);
        return;
    } 
	
	// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
	/*
	 * ======================================================================
	 * TARIF JAMINAN UNTUK PRINT INHEALTH (is_inhealt=t)
	 * ======================================================================
	 * Tagihan ke pasien tetap sesuai billing. Hanya print yang dikirim ke INHEALTH
	 * yang nominalnya diarahkan ke tarif grup JAMINAN.
	 *
	 * Alur di sub_printout_bill_printable_new:
	 *   1. muat_peta_tarif_jaminan_inhealt() : sekali sebelum loop baris billing,
	 *      seluruh tarif master diambil batch (1 query per tabel master)
	 *   2. hitung_tarif_jaminan_inhealt()    : per baris, pilih ketentuan sesuai bphid
	 *      (hanya membaca peta, tanpa query)
	 *   3. terapkan_tarif_jaminan_inhealt()  : override amount/potongan baris
	 *
	 * Ketentuan per bphid (1 fungsi per ketentuan):
	 *   1  Administrasi   -> tarif_jaminan_administrasi()  tarif master langsung
	 *   3  Tindakan       -> tarif_jaminan_tindakan()      tarif master langsung (baris tarif yang sama dengan
	 *                                                      saat tindakan di-harga lewat patient_tindakan.pttid)
	 *   4  Laboratorium   -> tarif_jaminan_laboratorium()  tarif master langsung
	 *   5  Radiologi      -> tarif_jaminan_radiologi()     tarif master langsung (+ split dr/rs)
	 *   7  Kamar, 8 Visite, 9 Kamar Operasi, 10 Operasi, 11 Anestesi
	 *                     -> tarif_jaminan_rasio()         nominal billing x (tarif jaminan / tarif grup baris),
	 *                        supaya markup billing (prosentase, ketentuan operasi, use_type, dll) ikut terbawa.
	 *                        Acuan kelas & tipe dokter WAJIB sama dengan yang dipakai trigger saat menghitung harga:
	 *                          Kamar          : hotel_tarif.hcid = base_id
	 *                          Visite         : kunjungan_dokter.hcid
	 *                          Kamar OK/Operasi: or_order.hcid + tipe dokter operator (trigger faiud_or_order)
	 *                          Anestesi       : or_order.hcid + tipe dokter anestesi baris
	 *                        Kalau acuannya beda, selisih kelas ikut dianggap markup (kasus 5.204.485 vs 5.204.000)
	 *
	 * fgid grup JAMINAN dari get_fgid_jaminan() (configs_rs.fgid_jaminan / firm_group 'JAMINAN')
	 */

	/**
	 * daftar tabel master tarif: kolom kunci (urutan wajib sama dengan sumber_master_tarif_jaminan_inhealt)
	 * dan kolom nilai yang diambil
	 */
	private function tabel_master_tarif_jaminan_inhealt()/*{{{*/
	{
		return array(
			'tarif_statis_group'	=> array(
				'kunci'	=> array('tsid', 'periode_id'),
				'nilai'	=> "tarif"),
			'poly_tdk_tarif'		=> array(
				'kunci'	=> array('ptiid', 'periode_id', 'hcid', 'ttid'),
				'nilai'	=> "tarif_tdk AS tarif"),
			'laboratory_tarif'		=> array(
				'kunci'	=> array('lpid', 'periode_id', 'hcid'),
				'nilai'	=> "tarif"),
			'radiologi_tarif'		=> array(
				'kunci'	=> array('rsid', 'periode_id', 'hcid'),
				'nilai'	=> "tarif_khusus AS tarif, cost_dr AS tarif_dr, sales_rs + COALESCE(cost_other,0) AS tarif_rs"),
			'doctor_tarif_visite'	=> array(
				'kunci'	=> array('pid', 'hcid', 'periode_id'),
				'nilai'	=> "COALESCE(tarif_khusus,0) + COALESCE(tarif_khusus_p,0) AS tarif"),
			'hotel_tarif'			=> array(
				'kunci'	=> array('hcid', 'periode_id'),
				'nilai'	=> "tarif"),
			'or_tarif_standard'		=> array(
				'kunci'	=> array('otdkid', 'hcid', 'periode_id'),
				'nilai'	=> "ttid, tarif_kamar
					, COALESCE(cost_dr,0) + COALESCE(sales_rs,0) AS tarif_operator
					, COALESCE(cost_dr_ass,0) + COALESCE(sales_rs_ass,0) AS tarif_asisten
					, COALESCE(cost_dr_res,0) + COALESCE(sales_rs_res,0) AS tarif_resusitator
					, COALESCE(cost_dr1,0) + COALESCE(sales_rs1,0) AS tarif_tim_1
					, COALESCE(cost_dr2,0) + COALESCE(sales_rs2,0) AS tarif_tim_2
					, COALESCE(cost_dr3,0) + COALESCE(sales_rs3,0) AS tarif_tim_3
					, COALESCE(cost_dr4,0) + COALESCE(sales_rs4,0) AS tarif_tim_4
					, COALESCE(cost_dr5,0) + COALESCE(sales_rs5,0) AS tarif_tim_5
					, COALESCE(cost_dr_anas,0) + COALESCE(sales_rs_anas,0) AS tarif_anestesi
					, COALESCE(cost_dr_ass_anas,0) + COALESCE(sales_rs_ass_anas,0) AS tarif_asisten_anestesi"),
		);
	}/*}}}*/

	/**
	 * tabel master + nilai kunci untuk 1 baris billing. return null jika bphid tidak diarahkan ke tarif jaminan
	 */
	private function sumber_master_tarif_jaminan_inhealt($row, $konteks)/*{{{*/
	{
		$base_id	= intval($row['base_id']);
		$periode_id	= intval($row['periode_id']);

		switch (intval($row['bphid']))
		{
			case 1:
				return array('tarif_statis_group', array($base_id, $periode_id));
			case 3:
				return array('poly_tdk_tarif', array($base_id, $periode_id, $this->hcid_tarif_jaminan_inhealt($row), $this->ttid_tarif_jaminan_inhealt($row, $konteks)));
			case 4:
				return array('laboratory_tarif', array($base_id, $periode_id, $this->hcid_tarif_jaminan_inhealt($row)));
			case 5:
				return array('radiologi_tarif', array($base_id, $periode_id, $this->hcid_tarif_jaminan_inhealt($row)));
			case 7:
				return array('hotel_tarif', array($base_id, $periode_id));
			case 8:
				return array('doctor_tarif_visite', array($base_id, intval($row['hcid_visite']), $periode_id));
			case 9:
			case 10:
			case 11:
				return array('or_tarif_standard', array($base_id, $this->hcid_operasi_tarif_jaminan_inhealt($row), $periode_id));
		}
		return null;
	}/*}}}*/

	/**
	 * hcid efektif baris (kelas titipan / merge), pasien IGD (dept 18) memakai kelas 21
	 */
	private function hcid_tarif_jaminan_inhealt($row)/*{{{*/
	{
		return $row['current_dept_nr'] == 18 ? 21 : intval($row['hcid']);
	}/*}}}*/

	/**
	 * kelas tarif operasi = or_order.hcid (sama dengan trigger faiud_or_order), bukan bill_patient_row.hcid.
	 * hcid 0 (rawat jalan) tetap dipakai; cadangan hcid baris jika order tidak ditemukan
	 */
	private function hcid_operasi_tarif_jaminan_inhealt($row)/*{{{*/
	{
		return ($row['hcid_operasi'] !== null && $row['hcid_operasi'] !== '') ? intval($row['hcid_operasi']) : intval($row['hcid_asli']);
	}/*}}}*/

	/**
	 * tipe dokter acuan tarif operasi: Kamar Operasi & Operasi memakai tipe dokter OPERATOR utama tindakan
	 * (trigger mengambil baris or_tarif_standard milik operator untuk seluruh tim), Anestesi memakai tipe dokter baris.
	 * 0 = tanpa filter tipe dokter
	 */
	private function ttid_operasi_tarif_jaminan_inhealt($row, $peta)/*{{{*/
	{
		if (in_array(intval($row['bphid']), array(9, 10)))
		{
			$kunci = intval($row['ooid_operasi']).'|'.intval($row['base_id']);
			if (isset($peta['_ttid_operator'][$kunci])) return intval($peta['_ttid_operator'][$kunci]);
		}
		if (in_array(intval($row['bphid']), array(9, 10, 11))) return intval($row['ttid_row_dokter']);
		return 0;
	}/*}}}*/

	/**
	 * tipe dokter baris (registrasi hasil merge mengikuti registrasi asal baris), cadangan tipe dokter registrasi.
	 * $konteks['kolom_ttid_dokter'] (opsional): kolom acuan tipe dokter, default ttid_row_dokter
	 */
	private function ttid_tarif_jaminan_inhealt($row, $konteks)/*{{{*/
	{
		$kolom_ttid = isset($konteks['kolom_ttid_dokter']) ? $konteks['kolom_ttid_dokter'] : 'ttid_row_dokter';
		return $row[$kolom_ttid] != '' ? intval($row[$kolom_ttid]) : intval($konteks['ttid_dokter_reg']);
	}/*}}}*/

	/**
	 * fgid grup baris billing saat di-harga, cadangan fgid penjamin pasien
	 */
	private function fgid_baris_tarif_jaminan_inhealt($row, $konteks)/*{{{*/
	{
		return intval($row['fgid_row']) > 0 ? intval($row['fgid_row']) : intval($konteks['fgid_cadangan']);
	}/*}}}*/

	/**
	 * dipanggil sekali sebelum loop: kumpulkan kunci tarif dari seluruh baris, lalu ambil tarif master
	 * 1 query per tabel. Recordset dikembalikan ke baris pertama.
	 * $konteks: fgid_jaminan, fgid_cadangan, ttid_dokter_reg, vg_tipe, vins_pay_type
	 */
	private function muat_peta_tarif_jaminan_inhealt($base, $rs, $konteks)/*{{{*/
	{
		$daftar_kunci	= array();
		$daftar_fgid	= array();
		$tabel_rasio	= array('hotel_tarif', 'doctor_tarif_visite', 'or_tarif_standard');
		$daftar_ptid	= array(); // bphid 3: ptid tindakan untuk lookup lewat pttid
		$daftar_ooid	= array(); // bphid 9/10: order operasi untuk tipe dokter operator

		while (!$rs->EOF)
		{
			$sumber = $this->sumber_master_tarif_jaminan_inhealt($rs->fields, $konteks);
			if ($sumber !== null)
			{
				list($tabel, $kunci) = $sumber;
				$daftar_kunci[$tabel][implode('|', $kunci)] = $kunci;
				$daftar_fgid[$tabel][intval($konteks['fgid_jaminan'])] = intval($konteks['fgid_jaminan']);
				// rasio butuh tarif grup baris juga
				if (in_array($tabel, $tabel_rasio))
				{
					$fgid_baris = $this->fgid_baris_tarif_jaminan_inhealt($rs->fields, $konteks);
					if ($fgid_baris > 0) $daftar_fgid[$tabel][$fgid_baris] = $fgid_baris;
				}
			}
			if (intval($rs->fields['bphid']) == 3 && intval($rs->fields['bill_id']) > 0)
				$daftar_ptid[intval($rs->fields['bill_id'])] = intval($rs->fields['bill_id']);
			if (in_array(intval($rs->fields['bphid']), array(9, 10)) && intval($rs->fields['ooid_operasi']) > 0)
				$daftar_ooid[intval($rs->fields['ooid_operasi'])] = intval($rs->fields['ooid_operasi']);
			$rs->MoveNext();
		}
		$rs->MoveFirst();

		$peta = array();
		$tabel_master = $this->tabel_master_tarif_jaminan_inhealt();
		foreach ($daftar_kunci as $tabel => $kunci_tabel)
		{
			$kolom_kunci = $tabel_master[$tabel]['kunci'];
			$values = array();
			foreach ($kunci_tabel as $kunci) $values[] = "(".implode(',', $kunci).")";

			$rs_master = $base->dbquery("SELECT fgid, ".implode(', ', $kolom_kunci).", ".$tabel_master[$tabel]['nilai']."
				FROM ".$tabel."
				WHERE fgid IN (".implode(',', $daftar_fgid[$tabel]).")
				AND (".implode(', ', $kolom_kunci).") IN (VALUES ".implode(', ', $values).")");

			while ($rs_master && !$rs_master->EOF)
			{
				$kunci = array();
				foreach ($kolom_kunci as $kolom) $kunci[] = intval($rs_master->fields[$kolom]);
				$peta[$tabel][implode('|', $kunci)][] = $rs_master->fields;
				$rs_master->MoveNext();
			}
		}

		// bphid 3: tarif grup jaminan dari baris tarif yang sama persis dengan saat tindakan di-harga
		// (patient_tindakan.pttid), jadi kelas & tipe dokter tidak ditebak
		if (count($daftar_ptid) > 0)
		{
			$rs_pttid = $base->dbquery("SELECT t.ptid, b.tarif_tdk AS tarif
				FROM patient_tindakan t
				JOIN poly_tdk_tarif a ON a.pttid = t.pttid
				JOIN poly_tdk_tarif b ON b.ptiid = a.ptiid AND b.hcid = a.hcid
					AND COALESCE(b.ttid,0) = COALESCE(a.ttid,0)
					AND b.periode_id = a.periode_id AND b.fgid = ".intval($konteks['fgid_jaminan'])."
				WHERE t.ptid IN (".implode(',', $daftar_ptid).")");
			while ($rs_pttid && !$rs_pttid->EOF)
			{
				$ptid = intval($rs_pttid->fields['ptid']);
				if (!isset($peta['_tindakan_pttid'][$ptid])) $peta['_tindakan_pttid'][$ptid] = $rs_pttid->fields['tarif'];
				$rs_pttid->MoveNext();
			}
		}

		// bphid 9/10: tipe dokter operator utama (oodid terkecil) per order + tindakan
		if (count($daftar_ooid) > 0)
		{
			$rs_operator = $base->dbquery("SELECT oot.ooid, oot.otdkid, p.ttid
				FROM or_order_tdk oot
				JOIN or_order_dokter ood ON ood.ootid = oot.ootid AND ood.status_dokter = 1
				JOIN person p ON p.pid = ood.doctor_id
				WHERE oot.ooid IN (".implode(',', $daftar_ooid).")
				ORDER BY ood.oodid");
			while ($rs_operator && !$rs_operator->EOF)
			{
				$kunci = intval($rs_operator->fields['ooid']).'|'.intval($rs_operator->fields['otdkid']);
				if (!isset($peta['_ttid_operator'][$kunci])) $peta['_ttid_operator'][$kunci] = intval($rs_operator->fields['ttid']);
				$rs_operator->MoveNext();
			}
		}

		return $peta;
	}/*}}}*/

	/**
	 * baris tarif master yang cocok dengan baris billing, difilter fgid (dan ttid jika > 0)
	 */
	private function cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $fgid, $ttid = 0)/*{{{*/
	{
		$sumber = $this->sumber_master_tarif_jaminan_inhealt($row, $konteks);
		if ($sumber === null) return array();

		list($tabel, $kunci) = $sumber;
		$kunci_peta = implode('|', $kunci);
		if (!isset($peta[$tabel][$kunci_peta])) return array();

		$hasil = array();
		foreach ($peta[$tabel][$kunci_peta] as $master)
		{
			if (intval($master['fgid']) != intval($fgid)) continue;
			if ($ttid > 0 && intval($master['ttid']) != $ttid) continue;
			$hasil[] = $master;
		}
		return $hasil;
	}/*}}}*/

	/**
	 * nilai tarif master pertama yang cocok. return null jika tidak ada
	 */
	private function tarif_master_pertama_inhealt($daftar_master, $kolom)/*{{{*/
	{
		return count($daftar_master) > 0 ? $daftar_master[0][$kolom] : null;
	}/*}}}*/

	/**
	 * nilai tarif master tertinggi (setara ORDER BY tarif DESC LIMIT 1, NULL dianggap paling atas).
	 * return null jika tidak ada
	 */
	private function tarif_master_tertinggi_inhealt($daftar_master, $kolom)/*{{{*/
	{
		$tertinggi = null;
		foreach ($daftar_master as $master)
		{
			if ($master[$kolom] === null || $master[$kolom] === '') return null;
			if ($tertinggi === null || floatval($master[$kolom]) > floatval($tertinggi)) $tertinggi = $master[$kolom];
		}
		return $tertinggi;
	}/*}}}*/

	// ---------------------------------------------------------------- ketentuan per bphid

	/** bphid 1 Administrasi: tarif_statis_group grup jaminan */
	private function tarif_jaminan_administrasi($row, $peta, $konteks)/*{{{*/
	{
		return $this->tarif_master_pertama_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan']), 'tarif');
	}/*}}}*/

	/**
	 * bphid 3 Tindakan: poly_tdk_tarif grup jaminan dari baris tarif saat tindakan di-harga (pttid).
	 * cadangan (baris tanpa pttid, mis. tambahan kasir): tebak hcid efektif + tipe dokter baris
	 */
	private function tarif_jaminan_tindakan($row, $peta, $konteks)/*{{{*/
	{
		$ptid = intval($row['bill_id']);
		if (isset($peta['_tindakan_pttid'][$ptid]) && $peta['_tindakan_pttid'][$ptid] !== null) return $peta['_tindakan_pttid'][$ptid];

		return $this->tarif_master_pertama_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan']), 'tarif');
	}/*}}}*/

	/** bphid 4 Laboratorium: laboratory_tarif grup jaminan */
	private function tarif_jaminan_laboratorium($row, $peta, $konteks)/*{{{*/
	{
		return $this->tarif_master_pertama_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan']), 'tarif');
	}/*}}}*/

	/**
	 * bphid 5 Radiologi: radiologi_tarif grup jaminan.
	 * bill split: baris Dokter = share DR (cost_dr), baris Sarana = share RS (sales_rs + cost_other),
	 * baris non-split = tarif_khusus
	 */
	private function tarif_jaminan_radiologi($row, $peta, $konteks)/*{{{*/
	{
		if ($row['split_share'] == 'dr') $kolom = 'tarif_dr';
		elseif ($row['split_share'] == 'rs') $kolom = 'tarif_rs';
		else $kolom = 'tarif';

		return $this->tarif_master_pertama_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan']), $kolom);
	}/*}}}*/

	/**
	 * Visite tarif master langsung (tanpa markup), kelas dari kunjungan_dokter.
	 * Print INHEALTH memakai rasio (lihat hitung_tarif_jaminan_inhealt); fungsi ini dipakai APLN
	 */
	private function tarif_jaminan_visite($row, $peta, $konteks)/*{{{*/
	{
		return $this->tarif_master_tertinggi_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan']), 'tarif');
	}/*}}}*/

	/**
	 * kolom tarif master yang dibandingkan untuk rasio (Kamar/Kamar Operasi/Operasi/Anestesi).
	 * Operasi & Anestesi: kolom share sesuai status dokter
	 */
	private function kolom_rasio_tarif_jaminan_inhealt($row)/*{{{*/
	{
		$status = intval($row['status_dokter']);
		switch (intval($row['bphid']))
		{
			case 7: // Kamar
			case 8: // Visite
				return 'tarif';
			case 9: // Kamar Operasi
				return 'tarif_kamar';
			case 10: // Operasi
				if ($status == 3) return 'tarif_asisten';
				if ($status == 5) return 'tarif_resusitator';
				if ($status >= 6 && $status <= 10) return 'tarif_tim_'.($status - 5);
				return 'tarif_operator';
			case 11: // Anestesi
				if ($status == 4) return 'tarif_asisten_anestesi';
				return 'tarif_anestesi';
		}
		return null;
	}/*}}}*/

	/**
	 * bphid 7 Kamar, 9 Kamar Operasi, 10 Operasi, 11 Anestesi:
	 * nominal billing x (tarif grup jaminan / tarif grup baris saat di-harga), sehingga markup billing ikut.
	 */
	private function tarif_jaminan_rasio($row, $peta, $konteks)/*{{{*/
	{
		$fgid_baris = $this->fgid_baris_tarif_jaminan_inhealt($row, $konteks);
		if ($fgid_baris == 0 || intval($row['base_id']) == 0 || intval($row['periode_id']) == 0) return null;

		if ($fgid_baris == intval($konteks['fgid_jaminan']))
		{
			$rasio = 1;
		}
		else
		{
			$kolom = $this->kolom_rasio_tarif_jaminan_inhealt($row);
			// filter tipe dokter hanya untuk tarif operasi (or_tarif_standard)
			$ttid = $this->ttid_operasi_tarif_jaminan_inhealt($row, $peta);

			$tarif_jaminan	= floatval($this->tarif_master_tertinggi_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $konteks['fgid_jaminan'], $ttid), $kolom));
			$tarif_baris	= floatval($this->tarif_master_tertinggi_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta, $konteks, $fgid_baris, $ttid), $kolom));
			if ($tarif_jaminan <= 0 || $tarif_baris <= 0) return null;

			$rasio = $tarif_jaminan / $tarif_baris;
		}

		if ($konteks['vg_tipe'] == 'a') $nilai_ori_row = $row['amount'];
		elseif ($konteks['vg_tipe'] == 'b') $nilai_ori_row = $konteks['vins_pay_type'] == 1 ? $row['amount'] : $row['potongan'];
		else $nilai_ori_row = $row['amount'] + $row['potongan'];

		return round(($nilai_ori_row + $row['discount']) * $rasio);
	}/*}}}*/

	// ---------------------------------------------------------------- dispatcher & override

	/**
	 * tarif jaminan 1 baris billing sesuai ketentuan bphid. return null jika tidak ada tarif (baris tidak di-override)
	 */
	private function hitung_tarif_jaminan_inhealt($row, $peta, $konteks)/*{{{*/
	{
		switch (intval($row['bphid']))
		{
			case 1:		return $this->tarif_jaminan_administrasi($row, $peta, $konteks);
			case 3:		return $this->tarif_jaminan_tindakan($row, $peta, $konteks);
			case 4:		return $this->tarif_jaminan_laboratorium($row, $peta, $konteks);
			case 5:		return $this->tarif_jaminan_radiologi($row, $peta, $konteks);
			case 7:
			case 8:
			case 9:
			case 10:
			case 11:	return $this->tarif_jaminan_rasio($row, $peta, $konteks);
		}
		return null;
	}/*}}}*/

	/**
	 * override amount & potongan baris dengan tarif jaminan, supaya Total/Subtotal/Total Tagihan
	 * (turunan kedua field ini) ikut menyesuaikan. return true jika baris di-override.
	 * Total = tarif jaminan - discount asli baris; tanpa_diskon=t: Total = tarif jaminan apa adanya
	 */
	private function terapkan_tarif_jaminan_inhealt(&$row, $tarif_jaminan, $tanpa_diskon)/*{{{*/
	{
		if ($tarif_jaminan === null || $tarif_jaminan === false) return false;

		$row['potongan']	= $tarif_jaminan - $row['discount'];
		$row['amount']		= $tarif_jaminan - $row['discount'];

		if ($tanpa_diskon == 't')
		{
			$row['potongan']	= $tarif_jaminan;
			$row['amount']		= $tarif_jaminan;
		}
		return true;
	}/*}}}*/
	// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END

	// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
	/*
	 * ======================================================================
	 * APLN SEMENTARA - KHUSUS CIBINONG, JANGAN DIBAWA KE SITE LAIN
	 * task: MD-244464-TC104279-Ticket_Keuangan_-_APLN_utk_proses_tarif_jaminan_2024_dan_penarikan_AR_APLN_ke_devel_utk_print_ulang
	 * ======================================================================
	 * Kebutuhan print ulang ke PLN: tarif RS salah (seharusnya tarif 2024, terpakai 2026),
	 * sehingga print untuk registrasi di is_regpid_apln() diarahkan ke grup tarif APLN (fgid 8).
	 *
	 * TAKEOUT jika sudah selesai: hapus blok fungsi ini + pemanggil yang memakai *_apln()
	 * di sub_printout_bill_printable_new (cari "is_regpid_apln": muat peta sebelum loop,
	 * blok "else if" di loop, dan flag Grand Total).
	 */

	/** registrasi APLN yang print-nya diarahkan ke grup tarif APLN */
	private function is_regpid_apln($regpid)/*{{{*/
	{
		return in_array(intval($regpid), array(1066884,946440,955683,955939,964172,965481,971754,982093,991893,992736,994980,1006802,1009348,1010162,1011232,1014490,1018576,1028406));
	}/*}}}*/

	/**
	 * konteks APLN: grup tarif APLN (fgid 8), tipe dokter mengikuti dokter registrasi (ttid_dokter)
	 */
	private function konteks_tarif_apln($konteks)/*{{{*/
	{
		$konteks['fgid_jaminan']		= 8;
		$konteks['kolom_ttid_dokter']	= 'ttid_dokter';
		return $konteks;
	}/*}}}*/

	/**
	 * peta tarif APLN: 'apln' = tarif grup APLN, 'rasio' = tarif untuk rasio Kamar Operasi/Operasi/Anestesi
	 * (rasio APLN tetap mengacu ke grup jaminan pada $konteks, perilaku lama dipertahankan)
	 */
	private function muat_peta_tarif_apln($base, $rs, $konteks)/*{{{*/
	{
		return array(
			'apln'	=> $this->muat_peta_tarif_jaminan_inhealt($base, $rs, $this->konteks_tarif_apln($konteks)),
			'rasio'	=> $this->muat_peta_tarif_jaminan_inhealt($base, $rs, $konteks),
		);
	}/*}}}*/

	/**
	 * tarif APLN 1 baris billing:
	 *   7 Kamar, 8 Visite             -> tarif master grup APLN langsung (bukan rasio)
	 *   9/10/11 Kamar OK/Operasi/Anestesi -> rasio terhadap grup jaminan pada $konteks
	 *   lainnya                       -> ketentuan INHEALTH dengan grup tarif APLN
	 */
	private function hitung_tarif_apln($row, $peta, $konteks)/*{{{*/
	{
		$konteks_apln = $this->konteks_tarif_apln($konteks);
		switch (intval($row['bphid']))
		{
			case 7:
				return $this->tarif_master_pertama_inhealt($this->cari_master_tarif_jaminan_inhealt($row, $peta['apln'], $konteks_apln, $konteks_apln['fgid_jaminan']), 'tarif');
			case 8:
				return $this->tarif_jaminan_visite($row, $peta['apln'], $konteks_apln);
			case 9:
			case 10:
			case 11:
				return $this->tarif_jaminan_rasio($row, $peta['rasio'], $konteks);
		}
		return $this->hitung_tarif_jaminan_inhealt($row, $peta['apln'], $konteks_apln);
	}/*}}}*/
	// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END

	function sub_printout_bill_printable_new(&$base)/*{{{*/
        {
                 #if($this->S['userdata']->pid == 1) $base->db->debug=true;

                $with_head              = $this->get_var('with_head','t');
                $regpid                 = $this->get_var('regpid');
        $bpid                   = $this->get_var('bpid');
        $pid            = $this->get_var('pid',0);
                $ok                     = $this->get_var('ok');
                $is_rekap               = $this->get_var('is_rekap');
                $data_px        = $base->dbQuery("SELECT is_inpatient, current_dept_nr FROM regpatient WHERE regpid=".$regpid);
                $is_inpatient   = $data_px->fields['is_inpatient'];
                $current_did    = $data_px->fields['current_dept_nr'];
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                $is_inhealt     = $this->get_var('is_inhealt', '', 'string');
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                // fgid grup JAMINAN beda tiap RS -> dari config/master, tidak di-hardcode
                $fgid_jaminan   = $this->get_fgid_jaminan($base);
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                $tanpa_diskon   = $this->get_var('tanpa_diskon', '', 'string');
                $ttid_dokter_reg = $base->dbGetOne("SELECT b.ttid FROM regpatient a JOIN person b ON a.doctor_id = b.pid WHERE a.regpid = ".$regpid);
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                $tanpa_diskon = $this->get_var('tanpa_diskon', '', 'string');
                $tanpa_nilai_pengurang = $this->get_var('tanpa_nilai_pengurang', '', 'string');
                // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] END
                $view_pengurang = $this->get_var('view_pengurang', '0', 'string');
                $is_print_inhealt = ($is_inhealt == 't');
                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
               // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                $vg_tipe                = $this->get_var('tipe', 'a');
                //$vins_pay_type        = $this->get_var('ins_pay_type');
                $fgid_pasien_billing = $this->get_patient_fgid($base, $regpid);
                $vins_pay_type  = $this->get_ins_pay_type($base, $regpid);
                $dijamin                = $this->get_var('dijamin');
                $print                  = $this->get_var('print');
                $toprint                = $this->get_var('toprint');
                $asstoprint             = $this->get_var('asstoprint');
                $reload                 = (int) $this->get_var('reload');
                $ifirm_id               = (int) $this->get_var('ifirm_id');
        $dp             = new dateparse;
                $all                    = $this->get_var('all');
                $vasli                  = $this->get_var('vasli');
                $lang_sess              = $_SESSION['language'];
                $language               = $this->get_var('language', $lang_sess);
                $tambahan               = $this->get_var('tambahan', 'f');
                $ifirm_id_tambahan      = $this->get_var('ifirm_id_tambahan', 'f');
                $inputtime = $this->get_var('input_time', 'f');
                $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
                $firm_id_reg = $this->get_firm_id_by_reg($base, $regpid);
                $keterangan_cetak       = $this->get_var('keterangan_cetak');
                $arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);
                $detail_bill = $this->get_var('detail_bill', 'yes');

                $show_umpaket = $this->get_var('show_umpaket', '', 'txt');
                $show_umreguler = $this->get_var('show_umreguler', '', 'txt');


                if (in_array($ifirm_id_tambahan,$arr_ifirm_bpjs))
        {
                        $is_print_bpjs = true;
                }else{
                        $is_print_bpjs = false;
                }
//              $is_print_bpjs = $ifirm_id_tambahan == $ifirm_bpjs;

                if($regpid !='' AND $bpid=='') {
                        $bpid_all = $base->dbGetOne("SELECT array(select bpid from bill_patient_row where regpid=$regpid group by bpid)");
                        $bpid_all = trim($bpid_all,'{}');
                        $bpid_arr = explode(',',$bpid_all);
                } else {
                        $bpid_all = $bpid;
                        $bpid_arr = array($bpid);
                }

                if (!$bpid_all && $this->get_var('verif') == 'verif') {
                        die("<script>alert('Pasien belum melakukan simpan billing !');window.close();</script>");
                }

                $_SESSION['is_inpatient'] = $is_inpatient;
                $in_patient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);

                $bphid = $base->dbGetOne("SELECT bphid FROM bill_patient_row WHERE bpid IN ($bpid_all) " );
                if ($in_patient=='t'){
                        $use_simple_bill = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='simple_print_bill_inap'");
                }else {
                        $use_simple_bill = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='simple_print_bill_jalan'");
                }

        //echo "$use_simple_bill";
                //$use_simple_bill = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='simple_print_bill'");

                if ($this->get_var('xls')=='t')
                {
                $this->no_format_money = true;
                        // if ($this->S['userdata']->pid != 1) {
                                header('content-type: application/vnd.ms-excel');
                                header('Content-Disposition: attachment; '.'filename=list_client.xls');
                        // }
                        if($use_simple_bill == 'f')
                                $tpl = $this->_get_tpl('bill_patient_new2x.html', $language); //besar
                        else
                                $tpl = $this->_get_tpl('bill_patient_new1x.html', $language); //kecil

                        $tpl->defineDynamicBlock(array('row','row_bayar','row_penjamin','row_asuransi'));
                }
                else if ($this->get_var('is_pdf') == 'yes')
                {
                        if ($use_simple_bill == 'f')
                                $tpl = $this->_get_tpl('bill_patient_new2_pdf.html', $language); //besar
                        else
                                $tpl = $this->_get_tpl('bill_patient_new1_pdf.html', $language); //kecil

                        $tpl->defineDynamicBlock(array('row', 'row_bayar', 'row_setting','row_penjamin','row_asuransi'));
                }else{
                        if($use_simple_bill == 'f') {
                                // var_dump('besar');
                                $tpl = $this->_get_tpl('bill_patient_new2.html', $language); // DIDIEU EUYY ASLI IEU MAH TEU NGABOHONG
                                // if($_SESSION['userdata']->pid == 1) $tpl = $this->_get_tpl('bill_patient_new2_admin.html', $language);
                        } else {
                                // var_dump('kecil');
                                $tpl = $this->_get_tpl('bill_patient_new1.html', $language);
                                //if($_SESSION['userdata']->pid == 1) $tpl = $this->_get_tpl('bill_patient_new1_admin.html', $language);
                                if($bpid){
                        $checkSettingPrint = $base->dbQuery("SELECT status_id FROM config_kwitansi_status WHERE bpid = '$bpid'");
                        $checkPernahPrint = $base->dbQuery("SELECT hpbid FROM histori_print_bill WHERE bpid = '$bpid'");
                        if($checkPernahPrint->EOF) {
                                $tpl->assign('SELECT_ASLI', 'checked');
                        } else {
                                if($checkSettingPrint->fields['status_id'] == 2) {
                                        $tpl->assign('SELECT_COPY', 'checked');
                                } else if($checkSettingPrint->fields['status_id'] == 1) {
                                        $tpl->assign('SELECT_ASLI', 'checked');
                                } else {
                                        $tpl->assign('SELECT_COPY', 'checked');
                                }
                                        }
                                }
                        }
                        $tpl->defineDynamicBlock(array('row','row_bayar','row_setting','row_penjamin','row_asuransi'));
                }

                $tpl->assign(array(
                        'DISP_INP' => ($is_inpatient == 't' ? '' : 'none'),
                        'DISP_OUTP' => ($is_inpatient == 'f' ? '' : 'none'),
                ));

                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                // kolom Disc(Rp) & baris Diskon Akhir di-hide hanya di template print besar (bill_patient_new2.html)
                $hide_disc_inhealt = ($is_print_inhealt && $use_simple_bill == 'f' && $this->get_var('xls') != 't' && $this->get_var('is_pdf') != 'yes');
                // setting tidak menampilkan pengurang: baris Pembulatan, Nilai Pengurang & Total Tagihan di-hide, terbilang = Subtotal
                $hide_pengurang_inhealt = ($is_print_inhealt && $view_pengurang != '1');
                $tpl->assign(array(
                        'DISP_DISC_INHEALT'             => $hide_disc_inhealt ? 'display: none;' : '',
                        'DISP_PENGURANG'                => $hide_pengurang_inhealt ? 'none' : '',
                        'DISP_TOTAL_INHEALT'    => $hide_pengurang_inhealt ? 'display: none;' : '',
                        'DISP_SET_PENGURANG'    => $is_print_inhealt ? '' : 'none',
                        'CHKVIEWPENGURANGYES'   => ($view_pengurang == '1') ? 'checked' : '',
                        'CHKVIEWPENGURANGNO'    => ($view_pengurang != '1') ? 'checked' : '',
                        'VIS_INHEALT'                   => $is_inhealt,
                        'VTANPA_DISKON'                 => $tanpa_diskon,
                ));
                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                if ($this->get_var('xls') == 't' && $is_inpatient != 't') {
                        $tpl->defineDynamicBlock(array('R_DISP_INP'));
                        $tpl->assign('R_DISP_INP', '');
                }
                if ($this->get_var('xls') == 't' && $is_inpatient != 'f') {
                        $tpl->defineDynamicBlock(array('R_DISP_OUTP'));
                        $tpl->assign('R_DISP_OUTP', '');
                }

                $ext = $this->get_var('ext');
                $tpl->assign(array('disp_ext'   => $ext == 't' ? 'none' : ''));
                $tpl->assign(array('css_ext'    => $ext == 't' ? 'input, textarea{background-color: transparent;border: none !important;color: black;}' : ''));

                if ($tambahan == 'true')
                        $addpem .= " AND a.ifirm_id = ".$ifirm_id_tambahan;

                $sqlpen = "SELECT (CASE WHEN a.assurance_id IS NOT NULL THEN ifirm_name ELSE 'Wajib Bayar' END) AS bayarnya, a.amount
                        FROM bill_patient_payment a
                        LEFT JOIN insurance_firm b ON a.assurance_id = b.ifirm_id
                        WHERE bpid IN ($bpid_all) $addpem";
                $rspen = $base->dbQuery($sqlpen);

                if ($rspen->EOF)
                        $tpl->assign("row_penjamin", "");

                while (!$rspen->EOF)
                {
                        $tpl->assignDynamic('row_penjamin', array(
                                'VPENJAMINNEW'          => $rspen->fields['bayarnya'],
                                'BAYARPENJAMIN'         => $this->_get_format_money_new($rspen->fields['amount']),
                        ));

                        $tpl->parseConcatDynamic('row_penjamin');
                        $rspen->MoveNext();
        }

        $this->info_rs($base,$tpl); //add cv

        $tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');
                #var_dump($with_head);

                if($with_head=='t')
                {
                        $tpl->Assign('THEAD_B','<thead>');
                        $tpl->Assign('THEAD_E','</thead>');
                }
                else
                {
                        $tpl->Assign('THEAD_B','');
                        $tpl->Assign('THEAD_E','');
                }

                if ($is_rekap=='1' || $is_print_bpjs) {
                        $tpl->Assign('KWT','none');
                }else{
                        $tpl->Assign('KWT','');
                }
                $tpl->assign(array(
                        'COLSPAN_KWT'   => $is_rekap == 1 || $is_print_bpjs ? '6' : '5',
                        'HIDE_BPJS'     => $is_print_bpjs ? 'none' : '',
                ));

                if ($this->get_var('xls') == 't' && $is_print_bpjs == 'none') {
                        for ($i = 1; $i <= 3; $i++) {
                                $tpl->defineDynamicBlock(array('R_HIDE_BPJS_'.$i));
                                $tpl->assign('R_HIDE_BPJS_'.$i, '');
                        }
                }

              #===========BEGIN SETTING PRINT ==============#
                $payable = $this->get_var('payable','all');
                $grpname = $this->get_var('grpname','no');
                $is_rekap = $this->get_var('is_rekap','');
                $vresep = $this->get_var('vresep','no');
                $detailra = $this->get_var('detailra','yes');
                $is_dispdrugdate = $this->get_var('is_dispdrugdate','');
                $is_dispprice = $this->get_var('is_dispprice','');
                $is_dispitemprice = $this->get_var('is_dispitemprice','');
                $is_rekapdrug = $this->get_var('is_rekapdrug','');
                $is_lampiran = $this->get_var('is_lampiran','');
                $is_date = $this->get_var('is_date','');
                $view_subtotal = $this->get_var('view_subtotal','1');
        $view_noresep = $this->get_var('view_noresep','1');
                $view_jamnya = $this->get_var('view_jamnya','0');
    // $def_new_format = $is_inpatient == 't' ? 0 : 1;
     $def_new_format = 0;
    $new_format = $this->get_var('new_format', $def_new_format);
    (($view_subtotal=='0' or $is_rekap=='1') && $new_format != 1)?$disp_subtot='display:none' : $disp_subtot='';
        if($inputtime == "t") $tpl->assign(array('INPUTTIME_STYLE'=>'display: block', 'CHKINPTIME1'=>'checked')); else $tpl->assign(array('INPUTTIME_STYLE'=> 'display: none;', 'CHKINPTIME2'=>'checked'));
                if($payable == 'not0')
                {
                        if($vg_tipe=='a')
                                $add_sql .= " AND amount <> 0 ";
                        elseif($vg_tipe=='b')
                                $add_sql .= " AND potongan <> 0 ";
                        elseif($vg_tipe=='c')
                                $add_sql .= " AND amount+potongan <> 0 ";
                }

                if($grpname == 'yes') {

                        $sql1 ="select xx.hdrname,xx.bphid, xx.description
                                                , SUM(xx.amount) as amount
                                                , SUM(xx.potongan) as potongan
                                                , SUM(xx.numcount) as numcount
                                                , SUM(xx.discount ) as discount
                                        from(  ";
                                        //$sql
                        $sql2 = ") xx
                                        GROUP BY xx.hdrname,xx.bphid, xx.description,xx.no_urut
                                        ORDER BY xx.no_urut";
                }

                if($is_rekap == '1') {
                        $sql1 ="select xx.hdrname,xx.bphid
                                                , SUM(xx.amount) as amount
                                                , SUM(xx.potongan) as potongan
                                                , SUM(xx.numcount) as numcount
                                                , SUM(xx.discount ) as discount
                                        from(  ";
                        //$sql
                        $sql2 = ") xx
                                        GROUP BY xx.hdrname,xx.bphid,xx.no_urut
                                        ORDER BY xx.no_urut";

      if ($new_format == 1) $tpl->assign("DISP_REKAP","");
      else $tpl->assign("DISP_REKAP","display:none");
                } elseif ($is_rekap == '') {
                        $tpl->assign("DISP_NILAIREKAP" ,"display:none");
                }

                $view_firm = $this->get_var('view_firm',(($dijamin=='false')? '0' : '1'));
                ($view_firm == '1') ? $tpl->assign("DISP_PENJAMIN" ,"") : $tpl->assign("DISP_PENJAMIN" ,"display:none");

                $view_antfar = $this->get_var('view_antfar',0);
    ($view_antfar == '1') ? $tpl->assign("DISP_ANTFAR" ,"") : $tpl->assign("DISP_ANTFAR" ,"display:none");

                $view_kelasdijamin = $this->get_var('view_kelasdijamin',(($dijamin=='false')? '0' : '1'));
                ($view_kelasdijamin == '1') ? $tpl->assign("DISP_KLSJAMIN" ,"") : $tpl->assign("DISP_KLSJAMIN" ,"display:none");

                $sql = "SELECT bphid , hdrname
                                                FROM bill_patient_header
                                                WHERE bphid IN (SELECT DISTINCT bphid
                                                                                FROM bill_patient_row
                                                                                WHERE bpid IN ($bpid_all) )
                                                ORDER BY no_urut";
                //echo("<pre>".$sql."</pre>");
                $rs = $base->dbquery($sql);
                 if ($this->get_var('xls')!='t')
        {
                while(!$rs->EOF)
                {
                        if($reload==1)
                        {
                                if($toprint[$rs->fields['bphid']] == 't')
                                        $checked = ' checked="checked" ';
                                else
                                        $checked = ' ';
                        }
                        else
                                {
                                        $toprint[$rs->fields['bphid']] = 't';
                                $checked = ' checked="checked" ';
                                }

                        $tpl->assignDynamic('row_setting',array(
                                'checked'       => $checked,
                                'BPHID'         => $rs->fields['bphid'],
                                'HEADER'        => $base->getLang($rs->fields['hdrname']),
                        ));
                        $tpl->parseConcatDynamic('row_setting');

                        $rs->moveNext();
                }
        }

                $sql = "select bpayid,assurance_id,if.ifirm_name
                                from bill_patient_payment bpp
                                join insurance_firm if ON (bpp.assurance_id = if.ifirm_id)
                                where bpp.bpid IN ($bpid_all)
                                and bpp.pay_type in (3)
                                ";
                //echo("<pre>".$sql."</pre>");
                $disp_asu = 'none';
                $rs = $base->dbquery($sql);

                 if ($this->get_var('xls')!='t')
        {
                while(!$rs->EOF)
                {


                        if($reload==1)
                        {
                                if($asstoprint[$rs->fields['assurance_id']] == 't')
                                        $checked = ' checked="checked" ';
                                else
                                        $checked = ' ';
                        }
                        else
                                {
                                        $asstoprint[$rs->fields['assurance_id']] = 't';
                                $checked = ' checked="checked" ';
                                }

                        $disp_asu = '';

                        $tpl->assignDynamic('row_asuransi',array(
                                'DISP_ASU'              => $disp_asu,
                                'checked'               => $checked,
                                'assurance_id'  => $rs->fields['assurance_id'],
                                'NAMA_ASS'              => $base->getLang($rs->fields['ifirm_name']),
                        ));
                        $tpl->parseConcatDynamic('row_asuransi');

                        $rs->moveNext();
                }
        }
                #=========== END SETTING PRINT ==============#

        # INFO KAMAR  PASIEN RAWAT INAP
                $dnoa = 'none';
                $cb_kelas = "<input type='hidden' name='myhcid' id='myhcid' value=''>";
                if($is_inpatient=='t') {
                        // $title = $base->getLang('Billing Rawat Inap');
                        // $title = $this->getLang('Rincian Biaya Perawatan', $language);
                        // $title = $this->getLang('Rincian Transaksi', $language);
                        $title = $this->getLang('Tagihan Biaya Pasien', $language);
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        if ($is_print_inhealt) $title = $this->getLang('Tagihan Biaya Pasien Inhealth', $language);
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        // $kelas_poli = $base->getLang('Kelas / Ruang / No. Tempat Tidur');
                        $kelas_poli = $this->getLang('Kelas', $language);
                        //$kelas_poli .= ' / '.$this->getLang('Ruang', $language);
                        $kelas_poli .= ' / '.$this->getLang('No Tempat Tidur', $language);
                        $sqk = "SELECT a.class_name, a.bed_prefix,a.room_prefix, a.hcid
                                                        FROM vhotel_allbed a, regpatient b
                                                        WHERE a.hbid = b.current_bed_nr AND b.regpid = $regpid";
                        $rk = $base->dbQuery($sqk);
                        $kelas = $rk->fields['class_name'];
                        $ruang = $rk->fields['room_prefix'];
                        $no_tt = $rk->fields['bed_prefix'];
                        $vkelas_poli = $kelas.' - '.$no_tt;

                $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

                        $pasien_jkn = $base->dbGetOne("SELECT 1 FROM regpatient a WHERE a.ifirm_id IN (".$ifirm_bpjs.") AND a.regpid=$regpid");

                        if ($pasien_jkn) {
                                $myhcid = $this->get_var('myhcid',$rk->fields['hcid']);
                                $kelas_poli = $base->getLang('Kelas');
                                $vkelas_poli = $base->dbGetOne("select class_name from vhotel_allbed where hcid=$myhcid");

                                $sqlhcid = "SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name";
                                $rshcid  = $base->dbquery($sqlhcid);
                                $cb_kelas = $rshcid->getMenu2('myhcid',$myhcid,false,0,false,'class="textbox" id="myhcid" onchange="changeClass(this);" ');
                        }
                }
                else
                {
                        //$title = ($bphid == 16) ? $base->getLang('Kwitansi Farmasi') : $base->getLang('Kwitansi Rawat Jalan');
                        // $title = $base->getLang('Billing Rawat Jalan');
                        // $title = $this->getLang('Kwitansi Rawat Jalan', $language);
                        // $title = $this->getLang('Rincian Transaksi', $language);
                        // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] START
                        // khusus mode Inhealth (is_inhealt=t): judul jadi "Tagihan Biaya Penjamin"
                        $title = ($is_inhealt == 't') ? $this->getLang('Tagihan Biaya Penjamin', $language) : $this->getLang('Tagihan Biaya Pasien', $language);
                        $kelas_poli = $this->getLang('Poliklinik', $language);
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        if ($is_print_inhealt) $title = $this->getLang('Tagihan Biaya Pasien Inhealth', $language);
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END


                        if($bpid) $cek_ada_bphid_16 = $base->dbgetone("SELECT count(*) FROM bill_patient_row WHERE regpid = '".$regpid."' AND bphid=16 AND bpid='".$bpid."'");

                        if ($cek_ada_bphid_16 >0 )
                        {
                                $dnoa  = '';
                                $vg_bpid = (int) $this->get_var('bpid');
                                $no_antriannya = $base->dbGetOne("SELECT ARRAY(
                                                        SELECT DISTINCT t.no_antrian
                                                        FROM bill_patient_row b
                                                        INNER JOIN transaksi_d td  ON b.bill_id = td.kode_trans_d
                                                        INNER JOIN transaksi t ON t.kode_trans = td.kode_trans
                                                        WHERE b.bpid IN ($bpid_all) AND b.bphid IN (16) AND t.no_antrian IS NOT NULL )");
                                $no_flag = $base->dbGetOne("SELECT ARRAY(
                                                        SELECT DISTINCT t.flag_antrian
                                                        FROM bill_patient_row b
                                                        INNER JOIN transaksi_d td  ON b.bill_id = td.kode_trans_d
                                                        INNER JOIN transaksi t ON t.kode_trans = td.kode_trans
                                                        WHERE b.bpid IN ($bpid_all) AND b.bphid IN (16) AND t.no_antrian IS NOT NULL )");

                                $vnoa = trim($no_flag,"{}");
                                $no_ant = trim($no_antriannya,"{}");
                                $no_ant = str_pad($no_ant, 3, "0", STR_PAD_LEFT);
                                $vnoa .= $no_ant;
                        }
//                      echo $vnoa;
                        $sqk = "SELECT (SELECT class_name FROM hotel_class WHERE hcid = 0) as class_name, c.name_short
                                                        FROM regpatient b, department c
                                                        WHERE b.current_dept_nr = c.did AND b.regpid = $regpid";
                        $rk = $base->dbQuery($sqk);
                       $kelas = $rk->fields['class_name'];
                        $kamar = $rk->fields['name_short'];
                        $vkelas_poli = $kamar;
                }
        #-------------------------------------

                $tpl->assign(array(
        'DNOA'  => $dnoa,
                'VNOA'  => $vnoa,
                ));

                #========DATA PASIEN=======#
                if ($dijamin=='false') { //patient umum
                        $sql_person = "select r.regpid,(CASE WHEN r.pid = 0 THEN
                                                                                r.nama_bebas
                                                                   ELSE
                                                                                p.name_real
                                                                   END) as name_real,
                                                                    p.name_marga, r.reg_date, r.discharge_date, date(r.discharge_date) tgl_pulang
                                                                                , (CASE WHEN r.pid = 0 THEN r.alamat_bebas ELSE (CASE WHEN p.addr_str1 = '' THEN p.addr_ktp ELSE p.addr_str1 END) END) AS alamat
                        from regpatient r, person p
                        where r.pid=p.pid and r.regpid= $regpid";

                }
                elseif ($dijamin=='true') { //patient dijamin
                        /*$sql_person = "select r.regpid,(CASE WHEN r.pid = 0 THEN
                                                                                r.nama_bebas
                                                                   ELSE
                                                                                p.name_real
                                                                   END) as name_real,
                                                                    p.name_marga, r.reg_date, r.discharge_date, date(r.discharge_date) tgl_pulang,
                                                                        i.ifirm_name, r.ifirm_id
                                                ,(SELECT jkid FROM bill_patient_row WHERE bpid IN ($bpid_all) LIMIT 1) as jkid
                        from regpatient r, person p, insurance_firm i
                        where r.pid=p.pid and r.ifirm_id=i.ifirm_id and r.regpid= $regpid";*/
                        $sql_person = "SELECT r.regpid, (CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE p.name_real END) AS name_real,
                                                                p.name_marga, r.reg_date, r.discharge_date, DATE(r.discharge_date) tgl_pulang,
                                                                i.ifirm_name, r.ifirm_id, (SELECT jkid FROM bill_patient_row WHERE bpid IN ($bpid_all) LIMIT 1) AS jkid
                                                                , (CASE WHEN r.pid = 0 THEN r.alamat_bebas ELSE (CASE WHEN p.addr_str1 = '' THEN p.addr_ktp ELSE p.addr_str1 END) END) AS alamat
                                                                , vb.sep
                                FROM regpatient r
                                LEFT JOIN insurance_firm i ON r.ifirm_id = i.ifirm_id
                                JOIN person p ON p.pid = r.pid
                                                        LEFT JOIN verifikasi_bpjs vb ON r.regpid = vb.regpid
                                WHERE r.regpid = ".$regpid;
                }
        $rs_person = $base->dbQuery($sql_person);
//              if ($this->S['userdata']->pid == 1) var_dump($sql_person);

                $kelasdijamin = ($rs_person->fields['jkid'] != '' or $rs_person->fields['jkid'] != NULL) ? $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$rs_person->fields['jkid']) : '-';
                $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
                $ifirm_id = $rs_person->fields['ifirm_id'];
                #========DATA PASIEN=======#

//                      echo "SELECT coalesce(MAX(print_no),0) + 1 FROM histori_print_bill WHERE bpid = ".$bpid." AND type='".$vg_tipe."'";

                        foreach ($bpid_arr as $k => $bpid_his) {
                                $print_no = $base->dbgetone("SELECT coalesce(MAX(print_no),0) + 1 FROM histori_print_bill WHERE bpid IN ($bpid_his) AND type='".$vg_tipe."'");
                        }
                        if($print_no=='') $print_no = 1;



                        if($print=='yes')
                        {
                                $total_save = (int)$this->get_var('total');
                                $bill_no = $this->get_var('bill_no');
                                foreach ($bpid_arr as $k => $bpid_his) {
                                        $sql = "INSERT INTO histori_print_bill(bpid,create_id,print_no,type,regpid,pid,jumlah,bill_no)
                                                        VALUES (".$bpid_his.",".$_SESSION['userdata']->pid.",".$print_no.",'".$vg_tipe."','".$regpid."',".$pid.",".$total_save.",'".$bill_no."')";
                                        $base->dbquery($sql);
                                }
                        $onload = 'window.print();';
                        }

                        $tpl->assign(array(
                                'VPRINTKE'      => ($print_no == 1) ? $this->getLang("CETAKAN KE-1", $language) : $this->getLang("CETAKAN KE-".$print_no."", $language), //$print_no,
                                'VPRINT'        =>      ($print_no == 1 || $vasli == 't') ? $this->getLang("ASLI", $language) : 'COPY', //$print_no,
                                'VKET_CETAK'=> str_replace('_ket_', '&#13;&#10;', $keterangan_cetak),
                                'CHK_ASLI'      => ($vasli == 't') ? "checked='checked' " : "",
                                'CHK_COPY'      => ($vasli == 'f') ? "checked='checked' " : "",
                                'VONLOAD'       =>  $onload,
                                'PETUGAS'       =>  $this->get_var('ext') == 't' ? '( Petugas Kasir )' : ($_SESSION['userdata']->pid) ? '( '.$base->dbGetOne("SELECT name_real from person where pid=".$_SESSION['userdata']->pid."").' )' : '',
                        ));

                #==============BEGIN LIST TAGIHAN=============#
                $arr_bphid = 0;
                $arr_assurance_id = 0;
                $arr_bphid_kecuali_drug = 0;
                $arr_bphid_drug = 0;

                if (!empty($asstoprint))
                {
                        foreach($asstoprint as $key => $value)
                        {
                                $arr_assurance_id = $arr_assurance_id.','.$key;
                        }

                        $add_assurance = " AND assurance_id IN (".$arr_assurance_id.")";
                }


                if (!empty($toprint))
                {
                        foreach($toprint as $k => $v)
                        {
                                if(in_array($k,array(16,29,30,40))==false)
                                {
                                        $arr_bphid_kecuali_drug = $arr_bphid_kecuali_drug.','.$k;
                                }
                                else
                                {
                                        $arr_bphid_drug .= ','.$k;
                                }

                                $arr_bphid = $arr_bphid.','.$k;
                        }



                        if($is_rekapdrug =='1')    // REKAP SEMUA OBAT
                        {
                                $add_sql_bphid="AND a.bphid IN ({$arr_bphid_kecuali_drug})" ;

                                $union_obat="UNION ALL (
                                                                SELECT  a.bprid, b.hdrname,b.bphid, b.no_urut, a.from_regpid
                                                                        , NULL AS bill_id
                                                                        , b.hdrname as description
                                                                        , MAX(a.input_date)as input_date
                                                                        , SUM(a.amount) as amount
                                                                        , SUM(a.potongan) as potongan
                                                                        , SUM(a.numcount) as numcount
                                                                        , SUM(a.discount ) as discount
                                                                FROM bill_patient_row a, bill_patient_header b
                                                                WHERE a.regpid=$regpid AND a.bphid=b.bphid AND a.bpid IN ($bpid_all)
                                                                        AND a.bphid IN (".$arr_bphid_drug.")
                                                                GROUP BY a.bprid, b.hdrname,b.bphid, b.no_urut, a.from_regpid
                                                        )";
                        }
                        elseif($vresep == 'yes')   // MENAMPILKAN RESEP
                        {
                                $add_sql_bphid="AND a.bphid IN ({$arr_bphid_kecuali_drug})" ;

                                $union_obat="UNION ALL   -- UNTUK RESEP BIASA
                                                        (
                                                                SELECT a.bprid, d.hdrname,d.bphid, d.no_urut, a.from_regpid,
                                                                                NULL as bill_id,
                                                                                'RESEP No. <b>'||c.no_resep||'</b>' as description,
                                                                                c.tanggal as input_date,
                                                                                SUM(a.amount) as amount,
                                                                                SUM(a.potongan) as potongan,
                                                                                1 AS numcount,
                                                                                sum(a.discount) as discount
                                                                FROM    bill_patient_row a, bill_patient_header d, transaksi_d b, transaksi c
                                                                WHERE   a.bill_id = b.kode_trans_d AND
                                                                                a.bphid = d.bphid AND
                                                                                b.kode_trans = c.kode_trans AND
                                                                                a.bpid IN ($bpid_all) AND
                                                                                a.bphid IN (".$arr_bphid_drug.") AND
                                                                                a.is_paket='f' AND
                                                                                a.retur_bprid ISNULL
                                                                GROUP BY a.bprid, d.hdrname,d.bphid, d.no_urut, a.from_regpid,c.no_resep , c.tanggal
                                                        )
                                                        UNION ALL     -- UNTUK RESEP RETURAN
                                                        (
                                                                SELECT a.bprid, d.hdrname,d.bphid, d.no_urut, a.from_regpid,
                                                                                NULL as bill_id,
                                                                                'RETUR No. <b>'||b.reff_code||'</b>' as description,
                                                                                b.trans_date as input_date,
                                                                                SUM(a.amount) as amount,
                                                                                SUM(a.potongan) as potongan,
                                                                                -1 AS numcount,
                                                                                SUM(a.discount) as discount
                                                                 FROM bill_patient_row a, bill_patient_header d, gl_trans b
                                                                 WHERE a.bill_id = b.gltid
                                                                                AND a.bphid = d.bphid
                                                                                AND a.bpid IN ($bpid_all)
                                                                                AND a.title = 'Retur'
                                                                                AND a.bphid IN (".$arr_bphid_drug.")
                                                                 GROUP BY a.bprid, d.hdrname,d.bphid, d.no_urut, a.from_regpid, b.reff_code,b.trans_date
                                                         )
                                                        ";
                        }
else
                        {
                                $add_sql_bphid="AND a.bphid IN ({$arr_bphid})";
                        }
                }
                // Pemisahan Share Dokter Dan Share Sarana (RS, JP, and Other)
                $conf_bphid = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bphid_split_bill'");
                $sql_billing_split = "SELECT a.bprid, b.hdrname, b.no_urut,
                        a.bphid,
                        a.from_regpid,
                        a.bill_id,
                        a.description AS description,
                        a.input_date,
                        (CASE WHEN a.amount > 0 THEN a.cost_dr ELSE a.amount END) AS amount,
                        (CASE WHEN a.potongan > 0 THEN a.cost_dr ELSE a.potongan END) AS potongan,
                        a.numcount,
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        a.base_id, a.periode_id,
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- hcid efektif (kelas titipan / IGD / merge) mengikuti registrasi asal baris
                        COALESCE(get_effective_hcid(a.hcid, r.regpid), a.hcid) AS hcid,
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        CASE WHEN a.bill_type = 'n' THEN 0 ELSE (a.cost_dr_orig - a.cost_dr) END AS discount
                        --a.discount
                        ,r.current_dept_nr
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        ,p_dr.ttid AS ttid_dokter
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- baris split Radiologi - share Dokter
                        ,'dr'::text AS split_share
                        ,a.hcid AS hcid_asli, a.fgid AS fgid_row, NULL::integer AS status_dokter, NULL::integer AS ttid_row_dokter
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			,kd.hcid AS hcid_visite
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
			,NULL::integer AS ooid_operasi, NULL::integer AS hcid_operasi
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                        FROM bill_patient_row a
                        JOIN bill_patient_header b ON
                        (CASE
                                WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0
                                THEN a.bphid_assign ELSE a.bphid
                        END) = b.bphid
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- registrasi hasil merge: pakai registrasi asal baris (from_regpid)
                        LEFT JOIN regpatient r ON r.regpid = COALESCE(NULLIF(a.from_regpid, 0), a.regpid)
                        LEFT JOIN person p_dr ON p_dr.pid = r.doctor_id
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND a.bphid = 8
                        WHERE a.bphid IN ($conf_bphid)
                        AND a.bpid IN ($bpid_all)

                        UNION ALL

                        SELECT a.bprid, b.hdrname, b.no_urut,
                        a.bphid,
                        a.from_regpid,
                        a.bill_id,
                        trim(split_part(a.description, '[', 1)) || ' - Sarana' AS description,
                        a.input_date,
                        (CASE WHEN a.amount > 0 THEN ((a.sales_rs - a.cost_jp) + COALESCE(a.cost_other,0) + a.cost_jp) ELSE a.amount END) AS amount,
                        (CASE WHEN a.potongan > 0 THEN ((a.sales_rs - a.cost_jp) + COALESCE(a.cost_other,0) + a.cost_jp) ELSE a.potongan END) as potongan,
                        a.numcount,
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        a.base_id, a.periode_id,
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- hcid efektif (kelas titipan / IGD / merge) mengikuti registrasi asal baris
                        COALESCE(get_effective_hcid(a.hcid, r.regpid), a.hcid) AS hcid,
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        CASE WHEN a.bill_type = 'n' THEN 0 ELSE (a.sales_rs_orig - a.sales_rs) END AS discount
                        --a.discount
                        ,r.current_dept_nr
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        ,p_dr.ttid AS ttid_dokter
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- baris split Radiologi - share Sarana (RS)
                        ,'rs'::text AS split_share
                        ,a.hcid AS hcid_asli, a.fgid AS fgid_row, NULL::integer AS status_dokter, NULL::integer AS ttid_row_dokter
			-- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			,kd.hcid AS hcid_visite
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
			,NULL::integer AS ooid_operasi, NULL::integer AS hcid_operasi
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                        FROM bill_patient_row a
                        JOIN bill_patient_header b ON
                        (CASE
                                WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0
                                THEN a.bphid_assign ELSE a.bphid
                        END) = b.bphid
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- registrasi hasil merge: pakai registrasi asal baris (from_regpid)
                        LEFT JOIN regpatient r ON r.regpid = COALESCE(NULLIF(a.from_regpid, 0), a.regpid)
                        LEFT JOIN person p_dr ON p_dr.pid = r.doctor_id
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND a.bphid = 8
                        WHERE a.bphid  IN ($conf_bphid)
                        AND a.bpid IN ($bpid_all)
                        AND (a.sales_rs + a.cost_jp + COALESCE(a.cost_other,0)) > 0";


                //B: ihsan update rekap billing kamar jadi satu
                $add_sql_bphid = " AND a.bphid <> 7";

                $union_rekap_kamar = "UNION ALL (
                                                SELECT MAX(a.bprid) as bprid, b.hdrname,b.bphid, b.no_urut, a.from_regpid
                                                        , NULL AS bill_id
                                                        , a.description||(CASE WHEN MIN(a.input_date) <> MAX(a.input_date)
                                                                THEN ' '||to_char(MIN(a.input_date), 'FMDD Mon YYYY')||' s/d '||to_char(MAX(a.input_date), 'FMDD Mon YYYY')
                ELSE ''
                                                        END)
                                                        , MIN(a.input_date) as input_date
                                                        , SUM(a.amount) as amount
                                                        , SUM(a.potongan) as potongan
                                                        , SUM(a.numcount) as numcount
                                                        , SUM(a.discount ) as discount
                                                FROM bill_patient_row a, bill_patient_header b
                                                WHERE a.regpid=$regpid AND a.bphid=b.bphid AND a.bpid IN ($bpid_all)
                                                        AND a.bphid = 7
                                                GROUP BY b.hdrname, (CASE WHEN a.bill_id = -7 THEN a.bprid ELSE a.bill_id END), b.bphid, b.no_urut, a.from_regpid, a.description
                                        )";
                //E: ihsan update rekap billing kamar jadi satu

                $sql_sum_tagihan = "SELECT
                                                                sum(a.amount) as amount_pasien, sum(a.potongan) as amount_perusahaan
                                                        FROM bill_patient_row a, bill_patient_header b
                                                        WHERE a.regpid={$regpid} AND a.bphid=b.bphid AND a.bpid IN ($bpid_all)
                                                        ";
                $rs_sum_tagihan = $base->dbQuery($sql_sum_tagihan);

                //NEW KONDISI SHOW AND HIDE
                if ($toprint) {
                        $add_bphid = '';
                        foreach ($toprint as $key => $value) {
                          $add_bphid .= $key.",";
                        }
                        $add_w_bphid = " AND a.bphid IN (".substr($add_bphid, 0,-1).")";
                }

                $dpp_obat = 0;
                $total_obat = 0;
                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] START
                $total_selain_obat = 0;
                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] END

                $sql_body = "SELECT a.bprid, b. hdrname,
                        b.bphid,
                        b.no_urut,
                        a.from_regpid,
                        a.bill_id,
                        a.description,
                        a.input_date,
                        a.amount,
                        a.potongan,
                        a.numcount,
                        a.discount,
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        a.base_id, a.periode_id,
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- hcid efektif (kelas titipan / IGD / merge) mengikuti registrasi asal baris
                        COALESCE(get_effective_hcid(a.hcid, r.regpid), a.hcid) AS hcid
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        ,r.current_dept_nr
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        ,p_dr.ttid AS ttid_dokter
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- bukan baris split
                        ,NULL::text AS split_share
                        ,a.hcid AS hcid_asli, a.fgid AS fgid_row, ood.status_dokter, p_dok.ttid AS ttid_row_dokter
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			,kd.hcid AS hcid_visite
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
			,(CASE WHEN a.bphid = 9 THEN a.bill_id ELSE ood.ooid END) AS ooid_operasi, oo.hcid AS hcid_operasi
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                        FROM bill_patient_row a
                        JOIN bill_patient_header b ON
                        (CASE
                                WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0
                                THEN a.bphid_assign ELSE a.bphid
                        END) = b.bphid
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        -- registrasi hasil merge: pakai registrasi asal baris (from_regpid)
                        LEFT JOIN regpatient r ON r.regpid = COALESCE(NULLIF(a.from_regpid, 0), a.regpid)
                        LEFT JOIN person p_dr ON p_dr.pid = r.doctor_id
                        LEFT JOIN or_order_dokter ood ON ood.oodid = a.bill_id AND a.bphid IN (10, 11)
                        LEFT JOIN person p_dok ON p_dok.pid = a.doctor_id
                        -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
			LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND a.bphid = 8
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
			-- kelas yang dipakai trigger faiud_or_order saat menghitung harga operasi (or_order.hcid)
			LEFT JOIN or_order oo ON oo.ooid = (CASE WHEN a.bphid = 9 THEN a.bill_id ELSE ood.ooid END) AND a.bphid IN (9, 10, 11)
			-- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                        WHERE LOWER(COALESCE(a.title,'')) <> 'rounding'
                        AND (CASE WHEN a.bphid = 24 THEN a.bill_id <> 0 ELSE TRUE END)
                        AND a.regpid = {$regpid}
 AND a.bpid IN ($bpid_all)
                        AND a.bphid NOT IN ($conf_bphid)
                        {$add_w_bphid}{$add_sql}
                ";

                if ($detail_bill == 'yes') {
                        $sql = "
                                {$sql1}
                                (
                                        {$sql_body}
                                        UNION ALL
                                        SELECT
                                                bprid,
                                                hdrname,
                                                bphid,
                                                no_urut,
                                                from_regpid,
                                                bill_id,
                                                description,
                                                input_date,
                                                amount,
                                                potongan,
                                                numcount,
                                                discount,
                                                -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                                base_id, periode_id, hcid, current_dept_nr
                                                -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                                                , ttid_dokter
                                                , split_share
                                                , hcid_asli, fgid_row, status_dokter, ttid_row_dokter,hcid_visite
                                                -- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                                                , ooid_operasi, hcid_operasi
                                                -- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                                                -- FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
                                                -- FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                                        FROM (
                                                {$sql_billing_split}
                                        ) rad
                                )
                                ORDER BY no_urut, input_date, description
                                {$sql2}
                        ";
                } else {
                        // MODE LAMA (tanpa split)
                        $sql = "{$sql1}
                                        SELECT a.bprid,b.hdrname,b.bphid, b.no_urut, a.from_regpid,
                                                                        a.bill_id, a.description, a.input_date,
                                                                        a.amount, a.potongan, a.numcount, a.discount
                                        FROM bill_patient_row a, bill_patient_header b
                                        WHERE LOWER(COALESCE(a.title,'')) <> 'rounding' AND a.regpid={$regpid} AND (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND a.bpid IN ($bpid_all)
                                                        AND (CASE WHEN a.bphid = 24 THEN a.bill_id <> 0 ELSE TRUE END)
                                                        $add_w_bphid
                                                        {$add_sql_bphid}{$add_sql}
                                                        {$union_obat}
                                                        {$union_rekap_kamar} -- ihsan update rekap billing kamar jadi satu
                                        ORDER BY no_urut, input_date, description
                                        {$sql2}";
                }


                if ($new_format == 1)
                {
      $sql = "SELECT
            (CASE WHEN aa.bphid IN (29, 30, 40) THEN
              2
            WHEN aa.bphid IN (-1, 4, 5, 9, 10, 11, 12, 13, 14, 16, 26, 42, 48) THEN
                3
              ELSE
                1
            END) AS bphid, aa.bphid AS bphid_orig, aa.hdrname, aa.no_urut, aa.from_regpid,
            aa.bill_id, aa.description, aa.input_date, aa.amount,
            aa.potongan, aa.numcount, aa.discount
          FROM (
            SELECT b.hdrname, b.bphid, b.no_urut, a.from_regpid,
              a.bill_id, a.description, a.input_date,
              a.amount, a.potongan, a.numcount, a.discount
            FROM bill_patient_row a, bill_patient_header b
            WHERE (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
              AND LOWER(COALESCE(a.title, '')) <> 'rounding' AND a.bphid NOT IN (3, 16, 4, 5, 9, 10, 11, 12, 13, 14, 16, 26, 42, 48)
              AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid

            UNION

            SELECT b.hdrname, b.bphid, b.no_urut, MAX(a.from_regpid) AS from_regpid, MAX(a.bill_id) AS bill_id,
              REPLACE(b.hdrname, 'Biaya', 'Transaksi') AS description, MAX(a.input_date) AS input_date, SUM(a.amount) AS amount, SUM(a.potongan) AS potongan,
              SUM(a.numcount) AS numcount, SUM(a.discount) AS discount
            FROM bill_patient_row a, bill_patient_header b
            WHERE (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
              AND LOWER(COALESCE(a.title, '')) <> 'rounding' AND a.bphid IN (4, 5, 9, 10, 11, 12, 13, 14, 26, 42, 48)
              AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid
            GROUP BY b.hdrname, b.bphid, b.no_urut

            UNION

            SELECT b.hdrname, b.bphid, b.no_urut, a.from_regpid, a.bill_id, a.description, a.input_date,
              a.amount, a.potongan, a.numcount, a.discount
            FROM bill_patient_row a
            JOIN patient_tindakan tdk ON tdk.ptid = a.bill_id
            JOIN department dept ON dept.did = tdk.did, bill_patient_header b
            WHERE (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
              AND dept.dept_type != '1' AND (dept.is_dept_list != '3' OR dept.did = 27) AND LOWER(COALESCE(a.title, '')) <> 'rounding' AND a.bphid = 3
              AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid

            UNION

            SELECT b.hdrname, -1 AS bphid, b.no_urut, MAX(a.from_regpid) AS from_regpid, MAX(a.bill_id) AS bill_id,
              ('Transaksi' || ' ' || get_department_name(tdk.did)) AS description, MAX(a.input_date) AS input_date,
              SUM(a.amount) AS amount, SUM(a.potongan) AS potongan, SUM(a.numcount) AS numcount, SUM(a.discount) AS discount
            FROM bill_patient_row a
            JOIN patient_tindakan tdk ON tdk.ptid = a.bill_id
            JOIN department dept ON dept.did = tdk.did, bill_patient_header b
            WHERE (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
              AND dept.dept_type = '1' AND dept.is_dept_list = '3' AND LOWER(COALESCE(a.title, '')) <> 'rounding' AND a.bphid = 3
              AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid
            GROUP BY b.hdrname, b.no_urut, tdk.did

            UNION

            SELECT b.hdrname, b.bphid, b.no_urut, a.from_regpid, NULL AS bill_id,
              'Penjualan Resep Farmasi No. <b>' || d.no_resep || '</b>' AS description, d.tanggal AS input_date,
              SUM(a.amount) AS amount, SUM(a.potongan) AS potongan, 1 AS numcount, SUM(a.discount) AS discount
            FROM bill_patient_row a
            JOIN transaksi_d c ON c.kode_trans_d = a.bill_id
            JOIN transaksi d ON d.kode_trans = c.kode_trans, bill_patient_header b
            WHERE (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
              AND LOWER(COALESCE(a.title, '')) <> 'rounding' AND a.bphid = 16 AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid
            GROUP BY b.hdrname, b.bphid, b.no_urut, a.from_regpid, d.no_resep, d.tanggal

            UNION

            SELECT d.hdrname, d.bphid, d.no_urut, a.from_regpid, NULL AS bill_id,
              'Penjualan Retur Farmasi No. <b>' || b.reff_code || '</b>' AS description, b.trans_date AS input_date,
              SUM(a.amount) AS amount, SUM(a.potongan) AS potongan, -1 AS numcount, SUM(a.discount) AS discount
            FROM bill_patient_row a, bill_patient_header d, gl_trans b
            WHERE d.bphid = a.bphid AND b.gltid = a.bill_id AND a.title = 'Retur' AND LOWER(COALESCE(a.title, '')) <> 'rounding'
              AND a.bphid = 16 AND a.regpid = $regpid AND a.bpid IN ($bpid_all) $add_w_bphid
            GROUP BY d.hdrname, d.bphid, d.no_urut, a.from_regpid, b.reff_code, b.trans_date) aa
          ORDER BY bphid, aa.no_urut, aa.input_date, aa.description";
                }

                $rs = $base->dbQuery($sql);

//               echo "<pre>".$sql."</pre>";

                $no = 0;
                $tot_per_bphid = 0;
                $tot_diskon = 0;
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                $tot_nilai_ori = 0;
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                // tarif jaminan print INHEALTH diambil sekali di sini (batch), loop baris hanya membaca peta
                $konteks_tarif_jaminan_inhealt = array(
                        'fgid_jaminan'          => $fgid_jaminan,
                        'fgid_cadangan'         => $fgid_pasien_billing,
                        'ttid_dokter_reg'       => $ttid_dokter_reg,
                        'vg_tipe'               => $vg_tipe,
                        'vins_pay_type'         => $vins_pay_type,
                );
                $peta_tarif_jaminan_inhealt = array();
                if ($is_inhealt == 't' && $new_format != 1 && !$rs->EOF)
                        $peta_tarif_jaminan_inhealt = $this->muat_peta_tarif_jaminan_inhealt($base, $rs, $konteks_tarif_jaminan_inhealt);
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                // APLN sementara (MD-244464, khusus Cibinong) - takeout bersama fungsi *_apln()
                $peta_tarif_apln = array();
                if ($is_inhealt != 't' && $new_format != 1 && !$rs->EOF && $this->is_regpid_apln($regpid))
                        $peta_tarif_apln = $this->muat_peta_tarif_apln($base, $rs, $konteks_tarif_jaminan_inhealt);
                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
              if($rs->EOF)
                {
                        $tpl->assign("row","<tr><td>tidak ada data</td></tr>");
                }
                else
                {
                        $bill_hdrname = "";

                        while(!$rs->EOF)
                        {
                                $no++;

                                if ($new_format == 1)
                                {
                                        $new_hdrname = array();
          $new_hdrname[3] = strtoupper($this->getLang('Transaksi Penunjang Medis', $language));

          if ($is_inpatient == 't')
          {
            $new_hdrname[1] = strtoupper($this->getLang('Transaksi Rawat Inap', $language));
            $new_hdrname[2] = strtoupper($this->getLang('Transaksi Obat Rawat Inap', $language));
          }
          elseif ($is_inpatient == 'f')
          {
            $regdid = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);

            if ($regdid == 18)
            {
              $new_hdrname[1] = strtoupper($this->getLang('Transaksi Rawat Darurat', $language));
              $new_hdrname[2] = strtoupper($this->getLang('Transaksi Obat Rawat Darurat', $language));
            }
            else
            {
              $new_hdrname[1] = strtoupper($this->getLang('Transaksi Rawat Jalan', $language));
              $new_hdrname[2] = strtoupper($this->getLang('Transaksi Obat Rawat Jalan', $language));
            }
          }

                                        $rs->fields['hdrname'] = $new_hdrname[$rs->fields['bphid']];
                                }

                                if ($is_rekap=='1' || $is_print_bpjs) {
                                        $colspan_subtotal = $use_simple_bill == 'f' ? 7 : 6;
                                        $COLS_CARABAYAR = $use_simple_bill == 'f' ? 4 : 5;
                                }else{
                                        $colspan_subtotal = $use_simple_bill == 'f' ? 7 : 8;
                                        $COLS_CARABAYAR = $use_simple_bill == 'f' ? 6 : 6;
                                }
                                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                                // kolom Disc(Rp) di-hide pada print inhealth -> colspan berkurang 1
                                if ($hide_disc_inhealt) $colspan_subtotal = $colspan_subtotal - 1;
                                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END

                                $tpl->Assign('colspan_subtotal',$colspan_subtotal);
                                $tpl->Assign('COLS_CARABAYAR',$COLS_CARABAYAR);

                                if ($bill_hdrname != $rs->fields['bphid']) // header biaya administrasi untuk ODC
                                {
                                        $sql_odc = $base->dbgetone("SELECT 'ada' FROM regpatient WHERE current_dept_nr = 26 AND regpid = ".$regpid);

                                        if ($rs->fields['bphid'] == 24 && $sql_odc == 'ada') $rs->fields['hdrname'] = $base->getLang('Biaya Administrasi');

          if ($vg_tipe == 'a') $nilai2 = $rs->fields['amount'];
          elseif ($vg_tipe == 'b') $nilai2 = $vins_pay_type == 1 ? $rs->fields['amount'] : $rs->fields['potongan'];
          elseif ($vg_tipe == 'c') $nilai2 = $rs->fields['amount'] + $rs->fields['potongan'];

                                        $vhdr_name = "<tr>
                                                                        <!--td colspan='5'><b>".strtoupper($base->getLang($rs->fields['hdrname']))." :</b></td-->
                                                                        <td style='font-size:12px !important' colspan='".$colspan_subtotal."'><b>".strtoupper($this->getLang($rs->fields['hdrname'], $language))." :</b></td>
                                                                        <td align='right'><b style='{DISP_NILAIREKAP}'>".$this->_get_format_money_new($nilai2)."</b></td>
                                                                </tr>";

                                        if ($no != 1)
                                        {
                                                $sub_tot = "<tr style='$disp_subtot;'>
                                                                                <td style='font-size:12px !important' colspan='".$colspan_subtotal."' align='right'><b><i>".$base->getLang("Subtotal")." :</i></b></td>
                                                                                <td align='right' style='border-top: 1px solid #000;'><b>".$this->_get_format_money_new($tot_per_bphid)."</b></td>
                                                                        </tr>";

                                                $tot_per_bphid = 0;
                                        }
                                }
                                else
                                {
                                        $vhdr_name = '';
                                        $sub_tot = '';
                                }

                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                // simpan amount/potongan ASLI (sebelum override) untuk hitung SUBTOTAL (ORI) -> dipakai NILAI PENGURANG
                                if ($vg_tipe=='a') $tot_nilai_ori += $rs->fields['amount'];
                                elseif ($vg_tipe=='b') $tot_nilai_ori += $vins_pay_type == 1 ? $rs->fields['amount'] : $rs->fields['potongan'];
                                elseif ($vg_tipe=='c') $tot_nilai_ori += $rs->fields['amount'] + $rs->fields['potongan'];

                                // lookup tarif inhealth SEBELUM blok vg_tipe, supaya Total/Subtotal/Total Tagihan
                                // (yang dihitung dari $rs->fields['amount']/['potongan']) ikut menyesuaikan juga
                                $is_biaya_inhealt_override = false;
                                $tarif_inhealt = null;
                                if ($is_inhealt == 't' && $new_format != 1 && in_array($rs->fields['bphid'], array(1,3,4,5,7,8,9,10,11)))
                                {
                                        // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                                        // ketentuan per bphid ada di hitung_tarif_jaminan_inhealt(), peta tarif dimuat sebelum loop
                                        $tarif_inhealt = $this->hitung_tarif_jaminan_inhealt($rs->fields, $peta_tarif_jaminan_inhealt, $konteks_tarif_jaminan_inhealt);
                                        $is_biaya_inhealt_override = $this->terapkan_tarif_jaminan_inhealt($rs->fields, $tarif_inhealt, $tanpa_diskon);
                                        // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                                }
                                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                                // APLN sementara (MD-244464, khusus Cibinong) - takeout bersama fungsi *_apln()
                                else if ($this->is_regpid_apln($regpid) && $new_format != 1 && in_array($rs->fields['bphid'], array(1,3,4,5,7,8,9,10,11)))
                                {
                                        $tarif_inhealt = $this->hitung_tarif_apln($rs->fields, $peta_tarif_apln, $konteks_tarif_jaminan_inhealt);
                                        $is_biaya_inhealt_override = $this->terapkan_tarif_jaminan_inhealt($rs->fields, $tarif_inhealt, $tanpa_diskon);
                                }
                                // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END

                                if ($vg_tipe=='a') { //bill patient
                                        $nilai = $rs->fields['amount'];
                                        $nilai_disc = $rs->fields['amount'] > 0 || ($rs->fields['numcount'] < 0 && $rs->fields['bphid'] == 16) ? $rs->fields['amount']+$rs->fields['discount'] : '';
                                        $tot_nilai += $rs->fields['amount'];
                                        $tot_per_bphid += $rs->fields['amount'];
                                        $tot_asuransi += $rs->fields['potongan'];
                                        // var_dump("$ifirm_bpjs==$ifirm_id");
                                        /*if($vins_pay_type=='1' && ($ifirm_id!='')) {
                                                $tpl->assign("DISP2",'none');
                                        } else {
                                                $tpl->assign("DISP2",'');
                                        }*/
                                        // $tpl->assign("DISP2",'');
                                        $tpl->assign("DISP2",'none');
                                        $tpl->assign("DISP3",'none');
                                        $tpl->assign("DISP2a", 'none');
                                        $tpl->assign("DISP2NEWWB", '');

                                        if ($ifirm_id_tambahan != '')
                                                $tpl->assign("DISP2NEW", '');
                                }
                                elseif ($vg_tipe=='b') { //bill perusahaan
          $nilai = $vins_pay_type == 1 ? $rs->fields['amount'] : $rs->fields['potongan'];
                                        $nilai_disc = $rs->fields['potongan'] > 0 || $rs->fields['amount'] > 0 || ($rs->fields['numcount'] < 0 && $rs->fields['bphid'] == 16) ? ($vins_pay_type == 1 ? $rs->fields['amount']+$rs->fields['discount'] : $rs->fields['potongan']+$rs->fields['discount']) : '';
          $tot_nilai += $vins_pay_type == 1 ? $rs->fields['amount'] :  $rs->fields['potongan'];
          $tot_per_bphid += $vins_pay_type == 1 ? $rs->fields['amount'] :  $rs->fields['potongan'];
                                        $tpl->assign("DISP2",'none');
                                        $tpl->assign("DISP3",'none');
                                        $tpl->assign("DISP2a",'');
                                        $tpl->assign("DISP2NEW", '');
                                        $tpl->assign("DISP2NEWWB", '');
                                }
                                elseif ($vg_tipe=='c') { // ALL BILL
                                        $nilai = $rs->fields['amount'] + $rs->fields['potongan'];
                                        $nilai_disc = $rs->fields['amount'] > 0 || $rs->fields['potongan'] > 0 || ($rs->fields['numcount'] < 0 && $rs->fields['bphid'] == 16) ? $rs->fields['amount']+$rs->fields['potongan']+$rs->fields['discount'] : '';
                                        $tot_nilai += $rs->fields['amount'] + $rs->fields['potongan'];
                                        $tot_per_bphid += $rs->fields['amount'] + $rs->fields['potongan'];
                                        $tot_asuransi += $rs->fields['potongan'];
                                        $tpl->assign("DISP2",'');

                                        if($tot_asuransi > 0)
                                                $tpl->assign("DISP3",'');
                                        else
                                                $tpl->assign("DISP3",'none');

                                        if ($ifirm_id_tambahan != '')
                                        {
                                                if ($firm_id_reg == $ifirm_bpjs && $vins_pay_type != 1) $tpl->assign("DISP2NEWWB", 'none');
                                                else $tpl->assign("DISP2NEWWB", '');

                                                $tpl->assign("DISP2a", 'none');
                                                $tpl->assign("DISP2NEW", 'none');
                                        }
                                }

                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                // $is_biaya_inhealt_override & $tarif_inhealt sudah dihitung sebelum blok vg_tipe di atas
                                if ($is_biaya_inhealt_override)
                                {
                                        $nilai_disc = $tarif_inhealt;
                                }
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END

                                //tampilkan detaill diskon jika ada diskon
                                if($rs->fields['discount'] > 0)
                                {
                                        // $disc = "disc [".$this->format_money($base, $rs->fields['discount'], false, 2, true)."]";
                                        $disc = "";
                                }
                                else
                                {
                                        $disc="";
                                }

                               $nilai = $this->_get_format_money_new($nilai);
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                if (!$is_biaya_inhealt_override)
                                {
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                                $nilai_disc = $nilai_disc / round((float) $rs->fields['numcount'], 1);
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                }
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                                $nilai_disc = $this->_get_format_money_new($nilai_disc);
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                                // versi tanpa diskon: kolom Disc(Rp) & total diskon ditampilkan 0 untuk baris yang di-override
                                $discount_for_display = ($is_biaya_inhealt_override && $tanpa_diskon == 't') ? 0 : $rs->fields['discount'];
                                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                                $disc_rp = $this->_get_format_money_new($discount_for_display);
                                $tot_diskon += $discount_for_display;
                                #$date =  ($is_inpatient=='t') ? ( ($dijamin=='true') ? $dp->dbtstamp2europedate($rs->fields['input_date']) : $dp->dbtstamp2europedatelong($rs->fields['input_date']) ): "" ;
                                // $date =  ($is_inpatient=='t') ? ( ($dijamin=='true') ? $dp->dbtstamp2europedate($rs->fields['input_date']) : $dp->dbtstamp2europedate($rs->fields['input_date']) ): "" ;
                                // $date =  ($is_inpatient=='t') ? ( ($dijamin=='true') ? date('d-m-Y',strtotime(($rs->fields['input_date']))) : date('d-m-Y',strtotime(($rs->fields['input_date']))) ): "" ;
                                // $date_time =  ($is_inpatient=='t') ? ( ($dijamin=='true') ? date('H:i',strtotime(($rs->fields['input_date']))) : date('H:i',strtotime(($rs->fields['input_date']))) ): "" ;
                                $date = ($dijamin=='true') ? date('d-m-Y',strtotime(($rs->fields['input_date']))) : date('d-m-Y',strtotime(($rs->fields['input_date'])));
                                $date_time = ($dijamin=='true') ? date('H:i',strtotime(($rs->fields['input_date']))) : date('H:i',strtotime(($rs->fields['input_date'])));
                                $desc = ($grpname == 'yes')? strtoupper($rs->fields['description'])." ".$disc : strtolower($rs->fields['description'])." ".$disc;
                                $jml = round((float) $rs->fields['numcount'], 1);

                                //tampilkan tanggal obat dari setting print
                                if(($is_dispdrugdate =='1') and (in_array($rs->fields['bphid'],array(16,29,30,40)))) {
                                        $date = "";
                                }

                                //tampilkan harga selain obat dari setting print
                                if (((in_array($rs->fields['bphid'],array(16,29,30,40)))==false) and ($is_dispitemprice =='1') ) {
                                        $nilai = "";
                                }

                                //tampilkan harga obat dari setting print
                                if(($is_dispprice =='1') and (in_array($rs->fields['bphid'],array(16,29,30,40)))) {
                                        $nilai = "";
                                }

                                // jika ingin memunculkan detai racikan
                                if($detailra == 'yes' && (in_array($rs->fields['bphid'],array(16,29,30,40))) && $rs->fields['bill_id'] != '' && $rs->fields['numcount'] > 0)
                                {
                                        $sqldetracikan = "SELECT b.nama_brg, a.nama_barang, a.banyak, a.kode_satuan, a.harga_satuan, a.jumlah
                                                                          FROM transaksi_puyer_d a
                                                                          INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
                                                                          WHERE a.kode_trans_d = ".$rs->fields['bill_id'];

                                        //echo '<pre>'.$sqldetracikan.'</pre>';
                                        $rs_detrac = $base->dbquery($sqldetracikan);
                                        if($rs_detrac->EOF)
                                                $det_rac = "";
                                        else
                                        {
                                                $det_rac = '<br><table align="left">';
                                                while(!$rs_detrac->EOF)
                                                {
                                                        /*
                                                        $det_rac.='<tr>
                                                                                                                <td colspan="7" style="">
                                                                                                                        <span style="display: block;">
                                                                                                                                -
                                                                                                                                '.$rs_detrac->fields['nama_barang'].'
                                                                                                                                '.round($rs_detrac->fields['banyak'],0).'
                                                                                                                                '.$rs_detrac->fields['kode_satuan'].'
                                                                                                                                &#64; '.$this->format_money($base,$rs_detrac->fields['harga_satuan']).'
                                                                                                                                '.$this->format_money($base,$rs_detrac->fields['jumlah']).'
                                                                                                                        </span>
                                                                                                                </td>
                                                                                                        </tr>';
                                                        */

                                                        $det_rac .= '<tr>
                                                                                        <td colspan="7">
                                                                                                <span style="display: block;">
                                                                                                        -
                                                                                                        '.$rs_detrac->fields['nama_brg'].'
                                                                                                </span>
                                                                                        </td>
                                                                                </tr>';

                                                        $rs_detrac->MoveNext();
                                                }

                                                $det_rac .= "</table>";
                                        }
      $desc .= $det_rac;
                                }

                                if ($rs->fields['bphid'] == 48) {
                                        $bill_id = @intval($rs->fields['bill_id']);
                                        $user_terapis = $base->dbGetOne("SELECT nama FROM rehab_medik_tindakan_list a, list_perawat b WHERE b.pid = a.terapis AND a.ptid = ".$bill_id);
                                        $desc .= ' (Terapis : '.$user_terapis.')';
                                }

                                $get_detail = '';
                                $merge_did = '';

                                if ($rs->fields['from_regpid'] != '')
                                {

                                        $merge_did = $base->dbQuery("SELECT get_department_name(current_dept_nr) as nama_dept, current_dept_nr FROM regpatient WHERE regpid = ".$rs->fields['from_regpid']);
                                        $get_detail = ' <i style="color: red;">
                                                                                <b>
                                                                                        ('.$merge_did->fields['nama_dept'].')
                                                                                </b>
                                                                        </i>';
                                }


                                $isBphidValid = in_array($rs->fields['bphid'], [16, 29, 30, 40]);

                                $isValidInpatient = ($is_inpatient == 't' && !empty($merge_did) && $merge_did->fields['current_dept_nr'] != 18) || ($is_inpatient != 't' && $current_did != 18);

                                if ($isBphidValid && $isValidInpatient) {
                                        $dpp_obat += ($rs->fields['amount'] + $rs->fields['potongan']) / 1.11;
                                        $total_obat += ($rs->fields['amount'] + $rs->fields['potongan']);
                                }
                                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] START
                                else {
                                        $total_selain_obat += ($rs->fields['amount'] + $rs->fields['potongan']);
                                }
                                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] END

                                if ($rs->fields['discount'] > 0)
                                {
                                        $nominal_orig = $rs->fields['amount'] + $rs->fields['discount'] + $rs->fields['potongan'];
                                        $diskon_persen = ($rs->fields['discount'] / $nominal_orig) * 100;
                                        if ($rs->fields['potongan']==0) {
                                                $diskon_persen = round($diskon_persen, 0);
                                        }else{
                                                if ($vg_tipe=='b') {
                                                        if (($rs->fields['amount']+$rs->fields['potongan'])>0) {
                                                                $diskon_persen = round($diskon_persen, 0);
                                                        }else{
                                                                $diskon_persen = '';
                                                        }
                                                }else{
                                                        if (($rs->fields['amount']+$rs->fields['potongan'])>0) {
                                                                $diskon_persen = round($diskon_persen, 0);
                                                        }else{
                                                                $diskon_persen = '';
                                                        }
                                                }
                                        }
                                }
                                else
                                        $diskon_persen = '-';

        // penambahan no resep
        $regpid_resep = $rs->fields['from_regpid'] != '' ? $rs->fields['from_regpid'] : $regpid;
        $no_resep = "";
        if ($view_noresep == 1 && $rs->fields['bill_id'] != '')
        {
          if ($rs->fields['bphid'] == 16 || $rs->fields['bphid'] == 40)
          {
            $no_resep = $base->dbGetOne("SELECT a.no_resep
                          FROM transaksi a
                          JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                          WHERE -- a.noreg = $regpid_resep AND
                                b.kode_trans_d = ".$rs->fields['bill_id']);

            if ($no_resep == '')
            {
              // $no_resep = $base->dbGetOne("SELECT reff_code FROM gl_trans WHERE regpid = $regpid_resep AND gltid = ".$rs->fields['bill_id']);
              $bill_id_retur = $base->dbGetOne("SELECT b.bill_id
                              FROM bill_patient_row a, bill_patient_row b
                              WHERE b.bprid = a.retur_bprid AND a.bphid IN (16, 40) AND a.title = 'Retur'
                               AND a.bprid = ".$rs->fields['bprid']."  AND a.bill_id = ".$rs->fields['bill_id']);

              if ($bill_id_retur != '')
              {
                $no_resep = $base->dbGetOne("SELECT a.no_resep
                              FROM transaksi a
                              JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                              WHERE --a.noreg = $regpid_resep AND
                                b.kode_trans_d = ".$bill_id_retur);
              }
            }
                                                /* [TID: 55896] */
                                                $no_resep = "( ".$no_resep." )";
                                                $no_retur = $base->dbGetOne("SELECT reff_code FROM gl_trans WHERE gltid = '{$rs->fields['bill_id']}'");
                                                if($_SESSION['userdata']->pid == 1) if($no_retur != "") $no_resep .= " - No Retur: {$no_retur}";
          }
        }
                                $tpl->assignDynamic('row',array(
                                        'KWT'   => $is_rekap == 1 || $is_print_bpjs ? 'none' : '',
                                        'COLSPAN_KWT'   => $is_rekap == 1 || $is_print_bpjs ? '6' : '5',
                                        'VHDR_NAME'             => $vhdr_name,
                                        'VTGL_HEAD'     => ($view_jamnya=='0' || $is_date == '1')? $date : $date.' '.$date_time,
                                        'VKET_HEAD'             => $desc.' '.$get_detail.' '.$no_resep,
                                        'VJML_HEAD'     => $jml,
                                        'VNILAI_HEAD'   => $nilai,
                                        'VNILAI_HEAD_SBLM'      => $nilai_disc,
                                        'VNILAI_DISC'   => $disc_rp,
                                        'VSUB_TOTAL'    => $sub_tot,
                                        'VPERSEN_BIAYA' => $diskon_persen,
                                ));
                                $tpl->parseConcatDynamic('row');

                                $bill_hdrname = $rs->fields['bphid'];
                                $rs->moveNext();
                        }

                        $vtot_per_bphid  = "<tr style='$disp_subtot'>
                                                                        <td style='font-size:12px !important' colspan='".$colspan_subtotal."' align='right'><b><i>".$base->getLang("Subtotal")." :</i></b></td>
                                                                        <td align='right' style='border-top: 1px solid #000;'><b>".$this->_get_format_money_new($tot_per_bphid)."</b></td>
                                                                </tr>";

                        if ($vg_tipe=='a') //bill patient
                        {
                                if($rs_sum_tagihan->fields['amount_pasien'] != $tot_nilai)
                                        $tpl->assign("VLAMPIRAN",$base->getLang('(Lampiran)'));
                                else
                                        $tpl->assign("VLAMPIRAN",'');
                        }
                        elseif ($vg_tipe=='b')  //bill perusahaan
                        {
                                if($rs_sum_tagihan->fields['amount_perusahaan'] != $tot_nilai)
                                        $tpl->assign("VLAMPIRAN",$base->getLang('(Lampiran)'));
                                else
                                        $tpl->assign("VLAMPIRAN",'');
                        }
elseif ($vg_tipe=='c')  // ALL BILL
                        {
                                if(($rs_sum_tagihan->fields['amount_pasien'] + $rs_sum_tagihan->fields['amount_perusahaan']) != $tot_nilai)
                                        $tpl->assign("VLAMPIRAN",$base->getLang('(Lampiran)'));
                                else
                                        $tpl->assign("VLAMPIRAN",'');
                        }
                        else
                        {
                                $tpl->assign("VLAMPIRAN",'');
                        }

                        ($is_lampiran == '1') ? $tpl->assign("VLAMPIRAN",$base->getLang("(Lampiran)")):"";
                        $tpl->assign("VLAMPIRAN",'');

                        $money = $this->_numround($base, $tot_nilai);
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        // NILAI PENGURANG = SUBTOTAL (penyesuaian is_inhealt=t) - SUBTOTAL (ORI, sebelum tarif inhealth)
                        $money_ori = $this->_numround($base, $tot_nilai_ori);
                        $nilai_pengurang = ($is_inhealt == 't') ? ($money - $money_ori) : 0;
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] START
                        // versi "tanpa nilai pengurang": Total Tagihan tidak dikoreksi balik
                        if ($tanpa_nilai_pengurang == 't') $nilai_pengurang = 0;
                        // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] END
                        $tot_nilai = $this->_get_format_money_new($tot_nilai);
                }
                #============== END LIST TAGIHAN=============#

                if ($tambahan == 'true')
                        $addx = " AND bpp.ifirm_id = ".$ifirm_id_tambahan;

                #============PEMBAYARAN==============#

                $exclude_paytype = array();

                /*if ($show_umpaket != '1') {
                        $exclude_paytype[] = 12;
                }
                if ($show_umreguler != '1') {
                        $exclude_paytype[] = 5;
                }

                if (!empty($exclude_paytype)) {
                        $cond .= " AND bpp.pay_type NOT IN (" . implode(',', $exclude_paytype) . ") ";
		}*/

                $sql = "select bpayid,amount,depo_amount,pay_type,cc_number
                                        ,description,history,fee_cc_rp
                                        ,pay_date,assurance_id,change,cc_status_done
                                from bill_patient_payment bpp
                                where bpp.bpid IN ($bpid_all) $addx
        $cond
                                AND bpp.pay_type NOT IN (88)
                                --and bpp.pay_type not in (3,4)
                                UNION ALL
        select bpayid,pembulatan_akhir as amount,depo_amount,20 as pay_type,cc_number
          ,description,history,fee_cc_rp
          ,pay_date,assurance_id,change,cc_status_done
        from bill_patient_payment bpp
        where bpp.bpid IN ($bpid_all) $addx
        $cond
        AND bpp.pay_type IN (1)
        AND COALESCE(bpp.pembulatan_akhir,0) <> 0
                                ";
                // echo '<pre>'.$sql.'</pre>';
                $rs_pay = $base->dbquery($sql);

                $no_bayar = 0;
                if($rs_pay->EOF) {
                        $tpl->assign("row_bayar","");
                } else {
                        $no_ket_adm_kartu = 1; $is_piutang_instansi = false; $terbilang_piutang_instansi = 0;
                        while (!$rs_pay->EOF)  {
                                $no_bayar++;
                                switch ($rs_pay->fields['pay_type']) {
                                        case 1 : //cash
                                                // $title_bayar = $base->getLang('Tunai');
            $terbilang_tunai = $rs_pay->fields['amount'];
                                                $title_bayar = $this->getLang('Tunai', $language);
                                                break;
                                        case 2 : //cheque
                                                $panjangKarakterMuncul = strlen($rs_pay->fields['cc_number'])-4;
                                                $digitMuncul = substr($rs_pay->fields['cc_number'], -$panjangKarakterMuncul);

                                                if($rs_pay->fields['cc_status_done']=='1')
                                                        $lang_title_card = $base->getLang('Kartu Kredit');
                                                elseif($rs_pay->fields['cc_status_done']=='2')
                                                        $lang_title_card = $base->getLang('Debet');
                                                else
                                                        $lang_title_card = $base->getLang('Multipayment');

                                                $title_bayar = $lang_title_card.
                                                                                                 ' ID(' . str_pad($digitMuncul, strlen($rs_pay->fields['cc_number']), 'x', STR_PAD_LEFT) . ') ' .
                                                                                                 $base->dbGetOne('SELECT ' .
                                                                                                                                        'a.ifirm_name AS nmfirm ' .
                                                                                                                                 'FROM ' .
                                                                                                                                        'insurance_firm a, firm_type b ' .
                                                                                                                                 'WHERE ' .
                                                                                                                                        "a.ifirm_id = {$rs_pay->fields['assurance_id']} AND " .
                                                                                                                                        'a.ftid=b.ftid'
                                                                                                                                );

                                                if (intval($rs_pay->fields['fee_cc_rp']) > 0 ) {
                                                        $arr_ket_adm_kartu[] = '<td style="padding:0 4px;">' . $no_ket_adm_kartu++ . '. ' . $title_bayar . ' </td><td align="right">: ' . $this->_get_format_money_new($rs_pay->fields['fee_cc_rp']) . '</td>';
                                                        $title_bayar .= ' <b>*</b>' ;
                                                }
                                                break;
                                        case 3 : //asuransi
                                                /*$firm_member = $base->dbGetOne("SELECT firm_member FROM regpatient WHERE regpid=".$regpid);
                                                if($firm_member!='')
                                                        $sql_fm = "||' / '||(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=".$firm_member.")";
                                                else
                                                        $sql_fm = '';

                                                $title_bayar = $base->getLang('Asuransi').
                                                                         '(' .
                                                                         $base->dbGetOne($sq='SELECT '.
                                                                                                                "(myconcats(a.ifirm_name".$sql_fm.",'['||b.type_name||']')) AS nmfirm " .
                                                                                                         'FROM '.
                                                                                                                'insurance_firm a,firm_type b '.
                                                                                                         "WHERE a.ifirm_id = {$rs_pay->fields['assurance_id']} AND ".
                                                                                                                'a.ftid=b.ftid') .
                                                                         ')';*/
                                                // $title_bayar = $base->getLang('Di Jamin Oleh Asuransi / Perusahaan');
                                                // $title_bayar .= ' '.$base->dbGetOne("SELECT ifirm_name FROM insurance_firm a WHERE ifirm_id = {$rs_pay->fields['assurance_id']}");
              $is_piutang_instansi = true;
              $terbilang_piutang_instansi = $rs_pay->fields['amount'];
              if($rs_pay->fields['assurance_id']){
                $nama_ass = '('.$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id =".$rs_pay->fields['assurance_id']).')';
              }
                                                        $title_bayar = " Piutang Instansi ".$nama_ass;
                                                break;
                                        case 5 : //uang muka
                                                $title_bayar = $base->getLang('Uang Muka');
                                                break;
                                        case 12 : //uang muka paket
                                                $title_bayar = $base->getLang('Uang Muka Paket');
                                                break;
                                        case 6 : //discount all
                                                $title_bayar = $base->getLang('Diskon Semua');
                                                break;
                                        case 7 : // Transfer Bank
                                                $title_bayar = $base->getLang('Transfer');
                                                $title_bayar .= " Account No:".$rs_pay->fields['description'];
                                                $title_bayar .= " ".$rs_pay->fields['history'];
                                                break;
                                        case 10 : // piutang karyawan
                                                $title_bayar = $base->getLang('Dijamin Dokter/Karyawan');
                                                $title_bayar .= $rs_pay->fields['description'];
                                                break;
                                        case 88 : // type_diskon
                        $title_bayar = $base->getLang('Diskon');
                        break;
                                case 20 : //pembulatan
            // $title_bayar = $base->getLang('Tunai');
            $terbilang_tunai = $rs_pay->fields['amount'];
            $title_bayar = $this->getLang('Pembulatan', $language);
            break;

                                }

                                $nilai_bayarr = $this->_get_format_money_new($nilai_bayar);
                                $tot_bayar += $rs_pay->fields['amount'];
        if($rs_pay->fields['pay_type'] != 3) $terbilang_non_asuransi += $rs_pay->fields['amount'];
        /*
                                if ($rs_pay->fields['change'] != ''){
                                        $nilai_bayar = $this->_get_format_money_new($rs_pay->fields['amount']+$rs_pay->fields['change']);
                                        // $tot_bayar += $rs_pay->fields['amount']+$rs_pay->fields['change'];
                                }else {

                                        $nilai_bayar = $this->_get_format_money_new($rs_pay->fields['amount']);
                                        // $tot_bayar += $rs_pay->fields['amount'];
                                        //echo "$tot_bayar";
                                }
        */

        $nilai_bayar = $this->_get_format_money_new($rs_pay->fields['amount']);

                                $tpl->assignDynamic('row_bayar',array(
                                        //'VNO_BAYAR'           => $no_bayar,
                                        'VTGL_BAYAR'    => $dp->dbtstamp2europedateLong($rs_pay->fields['pay_date']),
                                        'VCARA_BAYAR'   => $title_bayar,
                                        'VNILAI_BAYAR'  => $nilai_bayar,
                                        'COLSPAN_KWT' => $is_rekap == '1' || $is_print_bpjs ? '4' : '6',
                                ));
                                $tpl->parseConcatDynamic('row_bayar');

                                $rs_pay->moveNext();
                        }

			if($this->S['userdata']->pid==1) {
				echo 'echo yoo'. $title_bayar . $nilai_bayar;
			}
                        //B : KETERANGAN UNTUK ADM BEDA BANK
                        if (is_array($arr_ket_adm_kartu)) {
                                $ket_adm_kartu = "<table style='float:left; font-size:.8em;'>";
                                $ket_adm_kartu .= "<tr><td colspan='2' style='font-weight:bold;text-indent:-10px;' >* Biaya administrasi kartu dengan beda bank</td></tr>";
                                foreach($arr_ket_adm_kartu as $k => $v) {
                                        $ket_adm_kartu .= "<tr>$v</tr>";
                                }
                                $ket_adm_kartu .= "</table>";
                        }
                        //E : KETERANGAN UNTUK ADM BEDA BANK

                        $tot_pay = $this->_numround($base, $tot_bayar);
                        $tot_bayar = $this->_get_format_money_new($tot_bayar);
                }
                #============PEMBAYARAN==============#

                //begin kembalian
                $sql_kembalian = "SELECT sum(change) as change FROM bill_patient_payment a WHERE a.bpid IN ($bpid_all)";
                $rs_kembalian = $base->dbquery($sql_kembalian);
                //$nilai_bayarr = $rs_kembalian->fields['amount'] + $rs_kembalian->fields['change'];
                //end kembalian
                if($money<$tot_pay)
                        $sisa_bayar = '0,-';
                else {
                        if($vg_tipe=='c')
                                $sisa_bayar = $this->_get_format_money_new($money-$tot_asuransi-$tot_pay);
                        else
                                $sisa_bayar = $this->_get_format_money_new($money-$tot_pay);
                }
                $kembalian = $this->_get_format_money_new($rs_kembalian->fields['change']);

                if ($sisa_bayar == 0){

                        $text = $rs_kembalian->fields['change'];
                        $text = rtrim($text,00);
                        $text = rtrim($text,'.');

                }
                else if ($kembalian == 0){
                        $text = $money-$tot_pay;
                } else {
                        $text = $money-$tot_pay;
                }
                $PENJAMIN_BAYAR = $base->dbGetOne("SELECT b.ifirm_name FROM regpatient a JOIN insurance_firm b ON (b.ifirm_id=a.ifirm_id) WHERE a.regpid=".$regpid);
                $BIRTHDAY = $base->dbGetOne("SELECT (CASE WHEN a.pid=0 THEN date(a.lahir_bebas) ELSE date(b.date_birth) END) as date_birth FROM regpatient a JOIN person b ON (a.pid=b.pid) WHERE regpid=".$regpid);
                $DOKUTA = $base->dbGetOne("SELECT COALESCE(b.short_id,'') || '  ' || a.name_real || '  ' || COALESCE(b.ir_code,'') AS name_real
                                                                        FROM regpatient c
                                                                        JOIN person a ON (a.pid=c.doctor_id)
                                                                        LEFT JOIN emp b  ON (a.pid=b.pid)
                                                                        WHERE c.regpid=".$regpid);
                $city = $base->dbgetone("SELECT data FROM configs WHERE confname='city'");

                foreach ($bpid_arr as $k => $bpid_his) {
                        $nobil[] = $this->get_bill_number($base, $bpid_his);
                }

                $moneyTxt = ($money < 0) ? $money * -1 : $money;

                $date_ttd = ($is_inpatient!='t') ? $rs_person->fields['tgl_pulang'] : date('Y-m-d');
                $date_ttd = ($dijamin=='true') ? $rs_person->fields['tgl_pulang'] : $date_ttd;
                $date_ttd = ($date_ttd !='') ? $dp->isodate2stringina($date_ttd) : $dp->isodate2stringina(date('Y-m-d'));

    if ($rs_person->fields['ifirm_name'] != '')
    {
      $namaperusahaan = $base->dbGetOne("SELECT (CASE WHEN a.firm_member = 0 THEN '' ELSE ' - ' || b.ifirm_name END) AS perusahaan
                                         FROM regpatient a
                                         LEFT JOIN insurance_firm b ON a.firm_member = b.ifirm_id
                                         WHERE a.regpid = ".$regpid);
    }

                // multi penjamin
                $namapenjamin = ($rs_person->fields['ifirm_name'] != '')?$rs_person->fields['ifirm_name'].$namaperusahaan: 'Pribadi';
                if($vg_tipe == 'b'){
      $notin_penjamin = " AND c.ifirm_id NOT IN ($ifirm_bpjs)";
    }

                if ($vg_tipe == 'a' || $vg_tipe == 'c' || $vg_tipe == 'b')
                {
                        $rs_penjamin_tambahan = $base->dbquery("SELECT c.ifirm_id, c.ifirm_name
                                                                                        FROM bill_patient_payment a, insurance_firm c
                                                                                        WHERE a.bpid IN ($bpid_all) $notin_penjamin AND a.ifirm_id = c.ifirm_id $add_assurance");

      if (!$rs_penjamin_tambahan->EOF)
      {
                        $namapenjamin = array();
                        while(!$rs_penjamin_tambahan->EOF)
                        {
          if ($rs_person->fields['ifirm_name'] == $rs_penjamin_tambahan->fields['ifirm_name']);
            $rs_penjamin_tambahan->fields['ifirm_name'] = $rs_penjamin_tambahan->fields['ifirm_name'].$namaperusahaan;

                                  // cek pembayaran dengan penjamin BPJS, kalau ada tambahkan tombol verifikasi bpjs
                                $namapenjamin[] = $rs_penjamin_tambahan->fields['ifirm_name'];
                                $rs_penjamin_tambahan->movenext();
                        }

                        $namapenjamin = implode("<br>",$namapenjamin);
      }
                }
                if ($tambahan == 'true')
                        $namapenjamin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$ifirm_id_tambahan);

                $sqlt = "SELECT (a.total_amount - COALESCE(b.amount, 0)) AS tagihan_pasien, (a.total_discount + COALESCE(b.amount, 0)) AS tagihan_penjamin
                                FROM bill_patient a
                                LEFT JOIN (SELECT bpid, SUM(amount) AS amount
                                        FROM bill_patient_payment
                                    WHERE pay_type IN (3, 4)
                                    $add_assurance
                                    GROUP BY bpid) b ON a.bpid = b.bpid
                                WHERE a.bpid IN ($bpid_all)";
                $rst = $base->dbQuery($sqlt);

                $cek_kps = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
                if ($cek_kps == 6961) {
                        $tpl->assign("DISP2", 'none');
                        $tpl->assign("DISP3", 'none');
                }

                $cek_firm = $base->dbGetOne("SELECT b.ftid
                                                                        FROM regpatient a, insurance_firm b
                                                                        WHERE b.ifirm_id = a.ifirm_id AND a.regpid = ".$regpid);

                if ($cek_firm == 1)
                        $penjamin_bayar2 = $this->getLang('ASURANSI', $language);
                elseif ($cek_firm == 2)
                        $penjamin_bayar2 = $this->getLang('PERUSAHAAN', $language);

                $tgl_lahir = $base->dbGetOne("SELECT (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)
                                                                        FROM regpatient a, person b
                                                                        WHERE b.pid = a.pid AND a.regpid = ".$regpid);


                if($bpid) $tgl_bill = $base->dbgetone("SELECT create_time FROM bill_patient where bpid = '".$bpid."' and regpid ='".$regpid."'");

                // pembulatan
                $sql_rounding = "SELECT a.amount, a.potongan
                                                FROM bill_patient_row a, bill_patient_header b
                                                WHERE LOWER(COALESCE(a.title,'')) = 'rounding' AND a.regpid={$regpid} AND
                                                        (CASE WHEN a.bphid_assign IS NOT NULL AND a.bphid_assign <> 0 THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND
                                                        a.bpid IN ($bpid_all)
                                                        {$add_sql_bphid}
                                                ORDER BY no_urut, input_date, description";
                $rs_pembulatan = $base->dbQuery($sql_rounding);
                if ($vg_tipe=='a') {
                        $pembulatan = $rs_pembulatan->fields['amount'];
                } elseif ($vg_tipe=='b') {
                        $pembulatan = $rs_pembulatan->fields['potongan'];
                } elseif ($vg_tipe=='c') {
                        $pembulatan = $rs_pembulatan->fields['amount'] + $rs_pembulatan->fields['potongan'];
                }

                $moneyTxt = $moneyTxt + $this->_get_format_money_new($pembulatan);//$this->_numround($base, $pembulatan);

    // omni

                # DISKON PEMBAYARAN #
                $sql_disc_bayar = "SELECT SUM(amount) from bill_patient_payment bpp where bpp.bpid IN ($bpid_all) AND bpp.pay_type = 88";
                $disc_bayar = $base->dbGetOne($sql_disc_bayar);

                $sql_admin = "SELECT SUM(a.amount + a.potongan) FROM bill_patient_row a WHERE a.regpid={$regpid} AND a.bphid = 24 AND a.bill_id = 0 AND bpid IN ($bpid_all)";
                $total_admin = $base->dbGetOne($sql_admin);

    //$moneyTxt = str_replace('.00', '', $terbilang_tunai);
    $moneyTxt = str_replace('.00', '', $terbilang_non_asuransi);

    if($is_piutang_instansi == true && $terbilang_piutang_instansi > 0 && $this->get_var('ins_pay_type')=='1') {
      $moneyTxt = str_replace('.00', '', number_format($terbilang_piutang_instansi,0,'',''));
    } else if ( $vg_tipe == 'b' ) { # print guarantor
      $moneyTxt = str_replace('.00', '', number_format(($pembulatan + $money),0,'',''));
    } else if ( $vg_tipe == 'c' ) { # print all bill
      $moneyTxt = str_replace('.00', '', number_format(($pembulatan + $money),0,'',''));
    }
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                $moneyTxt = str_replace('.00', '', number_format((($money - $nilai_pengurang) + $total_admin + (($is_print_bpjs ? 0 : 1) * ($pembulatan - $disc_bayar))),0,'',''));
                // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                // Grand Total (khusus rawat inap) = Subtotal + Total Admin Rawat Inap
                $show_grandtotal_inhealt = ($is_print_inhealt && $in_patient == 't');
		# SEMENTARA AJA INI MAH. kalo udah hapus seluruh else if nya
             	# kebutuhan nya untuk kirim print ke PLN nya, ada kesalahan tarif dari RS nya seharusnya tarif 2024 tapi malah 2026
             	# task: MD-244464-TC104279-Ticket_Keuangan_-_APLN_utk_proses_tarif_jaminan_2024_dan_penarikan_AR_APLN_ke_devel_utk_print_ulang
		// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
		if ($this->is_regpid_apln($regpid)) $show_grandtotal_inhealt = true;
		// QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                $total_admin_inhealt = $total_admin;
                if ($show_grandtotal_inhealt && $total_admin != 0)
                {
                        $ifirm_admin = intval($firm_id_reg);
                        $sql_ifirm_admin = " AND ifirm_id IS NULL ";
                        // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] START
                        if ($ifirm_admin > 0 && $base->dbGetOne("SELECT 1 FROM adm_firm_group_inap WHERE fgid = ".intval($fgid_jaminan)." AND ifirm_id = ".$ifirm_admin." AND is_active = 't' AND persentasi > 0 LIMIT 1") == 1)
                        // QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] END
                                $sql_ifirm_admin = " AND ifirm_id = ".$ifirm_admin." ";

                        $admin_jaminan = $base->dbGetOne("SELECT
                                        CASE WHEN is_min = 't' AND persentasi * ".floatval($money)." / 100 < harga_min THEN harga_min
                                                WHEN is_max = 't' AND persentasi * ".floatval($money)." / 100 > harga_max THEN harga_max
                                                ELSE persentasi * ".floatval($money)." / 100 END
                                FROM adm_firm_group_inap
                                -- QC-250476-permintaan_check_print_inhealth_karena_tidak_mengacu_ke_tarif_jaminan_untuk_visite[AI] fgid dari get_fgid_jaminan
                                WHERE fgid = ".intval($fgid_jaminan)." ".$sql_ifirm_admin."
                                        AND periode_start <= get_tanggal_periode_tarif(".intval($regpid).", NOW()::timestamp)
                                        AND is_active = 't' AND persentasi > 0
                                ORDER BY periode_start DESC, afgid DESC
                                LIMIT 1");
                        if ($admin_jaminan !== null && $admin_jaminan !== false && $admin_jaminan !== '')
                                $total_admin_inhealt = round($admin_jaminan);
                }
                $grandtotal_inhealt = $money + $total_admin_inhealt;
                // setting tidak menampilkan pengurang: nominal terbilang disamakan dengan Subtotal (rawat inap: Grand Total)
                if ($hide_pengurang_inhealt) $moneyTxt = str_replace('.00', '', number_format(($show_grandtotal_inhealt ? $grandtotal_inhealt : $money), 0, '', ''));
                // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END

    if ($vg_tipe == 'a') {
        $tot_ranap = $base->dbGetOne("SELECT
                                                                sum(a.amount) as tot
                                                        FROM bill_patient_row a
                                                        WHERE a.regpid={$regpid} AND a.bphid=24 AND a.bpid IN ($bpid_all)");
    }elseif ($vg_tipe == 'b') {
        $tot_ranap = $base->dbGetOne("SELECT
                                                                sum(a.potongan) as tot
                                                        FROM bill_patient_row a
                                                        WHERE a.regpid={$regpid} AND a.bphid=24 AND a.bpid IN ($bpid_all)");
    }else{
        $tot_ranap = $base->dbGetOne("SELECT
                                                                sum(a.amount+a.potongan) as tot
                                                        FROM bill_patient_row a
                                                        WHERE a.regpid={$regpid} AND a.bphid=24 AND a.bpid IN ($bpid_all)");
    }

    $tot_setelahadmranap = ($money+$tot_ranap);
    $tot_sblmadmranap = $money-$tot_ranap;

                if ($all == 't') {
                        $petugas = $_SESSION['userdata']->real_name;
                        $petugas_dept = '';
                } else {
                        $rs_petugas = $base->dbQuery("select name_real, c.name_formal from bill_patient x,person y, emp a, doctor_dept b, department c where x.create_id=y.pid AND y.pid=a.pid AND a.empid=b.empid AND b.did=c.did AND x.bpid in (".$bpid_all.")");
                        $petugas = $rs_petugas->fields['name_real'];
//                      if($this->S['userdata']->pid == 1) echo $bpid_all;
                        $petugas_dept = $rs_petugas->fields['name_formal'];
                }

                if ($this->get_var('xls') == 't' && $in_patient != 't') {
                        $tpl->defineDynamicBlock(array('R_DISP_RANAP'));
                        $tpl->assign('R_DISP_RANAP', '');
                }
                if ($this->get_var('xls') == 't' && !in_array($vg_tipe, array('c', 'b')) && $is_print_bpjs) {
                        $tpl->defineDynamicBlock(array('R_DISP4_NOBPJS'));
                        $tpl->assign('R_DISP4_NOBPJS', '');
                }
                if ($this->get_var('xls') == 't') {
                        $tpl->defineDynamicBlock(array('R_DISP2NEWWB'));
                        $tpl->assign('R_DISP2NEWWB', '');
                        $tpl->defineDynamicBlock(array('R_DISP2NEW'));
                        $tpl->assign('R_DISP2NEW', '');
                }

		$ppn_obat = $total_obat - $dpp_obat;	
		$dpp_nilai = $dpp_obat * (11 / 12);	

                $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

                if($rs_person->fields['ifirm_id'] == $ifirm_bpjs) {
                                $display_sep = 'inline';
                } else {
                                $display_sep = 'none';
                }

                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] START
                $total_tagihan_akhir = ($money - $nilai_pengurang) + $total_admin + (($is_print_bpjs ? 0 : 1) * ($pembulatan - $disc_bayar));
                $dpp_selain_obat = $total_selain_obat;
                // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] END
                $tpl->assign(array(
                        'VDPP_OBAT'             => $this->_get_format_money_new(round($dpp_obat)),
                        'VPPN_OBAT'             => $this->_get_format_money_new(round($ppn_obat)),
                        'VDPP_LAIN'             => $this->_get_format_money_new(round($dpp_nilai)),
                        'VDISP_DPP'             => ($dpp_obat > 0) ? '' : 'display: none;',
                        // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] START
                        'VDPP_SELAIN_OBAT'      => $this->_get_format_money_new(round($dpp_selain_obat)),
                        'VPPN_DIBEBASKAN'       => '0,-',
                        'VTOTAL_TAGIHAN_PAJAK'  => $this->_get_format_money_new(round($total_tagihan_akhir)),
                        // FT-244013-TC104311-CR_2485_-_Penambahan_Keterangan_Pajak_di_Billing_Pasien[AI] END
      'DISP_RANAP' => $in_patient == 't' ? '' : 'none',
      'DISP_RJL_GRT' => $in_patient == 't' || $vg_tipe != 'b' ? 'none' : '',
      'DISP2NEW' => $in_patient == 't' || $vg_tipe != 'b' ? 'none' : 'none',
      // 'DISP2NEWWB' => $in_patient == 't' || $vg_tipe != 'b' ? '' : 'none',
      'DISP2NEWWB' => 'none',
                        'VTAMBAHAN'                             => $tambahan,
                        'VIFIRM_ID_TAMBAHAN'    => $ifirm_id_tambahan,
                        'VTGL_LHR'                              => $tgl_lahir ? date('d-m-Y', strtotime($tgl_lahir)) : '',
                        'VPENJAMIN_BYR'                 => $penjamin_bayar2,
                        'VROOM'                                 => $ruang,
                        'DISP4'                 => ($vg_tipe == 'c' || $vg_tipe == 'b') ? '' : 'none;',
                        // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] START
                        // hide "Total Tagihan Penjamin" khusus saat mode Inhealth (is_inhealt=t)
                        'DISP4_NOBPJS'                  => ($vg_tipe == 'c' || $vg_tipe == 'b') && !$is_print_bpjs && $is_inhealt != 't' ? '' : 'none;',
                        // FT-228003-TC93701-CR_2428_-_Print_bill_pasien_inheatlh_dgn_tarif_2026[AI] END
                        'TOTAL_TAGIHAN_FIRM'    => $base->getLang('Total Tagihan Penjamin'),
                        'VTOTALLTAGIHANFIRM'    => $this->_get_format_money_new($rst->fields['tagihan_penjamin']),
                        'TOTAL_TAGIHAN_PAS'     => $base->getLang('Total Tagihan Pasien'),
                        'VTOTALLTAGIHANPAS'     => $this->_get_format_money_new($rst->fields['tagihan_pasien']),
                        'VNOTE'                 => ($bphid == 16) ? $base->getLang('- Harga diatas sudah termasuk PPN<br />- Harap menghubungi kami, jika ada ketidaksesuaian obat yang diterima') : "",
                        'VTITLE'                => $this->get_var('from')=='osbill' ? $title.' ( Draft )' : $title,
                        //'VPRINT'                      => $vprint,
                        'NO_TAGIHAN'    => $base->getLang('Nomor Tagihan'),
                        'TGL_CETAK'     =>  $base->getLang('Tanggal Cetak'),
                        'NAMA'                  => $base->getLang('Nama Pasien'),
                        'NO_RM'                 =>      $base->getLang('No. RM'),
                        'KELAS'                 =>      $kelas_poli,
                        'KAMAR'                 =>      $base->getLang('Kamar'),
                        'REGISTRASI'    => $base->getLang('Tanggal Registrasi'),
                        'KELUAR'                =>      $base->getLang('Tanggal Keluar'),
                        'PENJAMIN'              => $base->getLang('Penjamin Bayar'),
                        'KELASJAMIN'    => $base->getLang('Kelas Dijamin'),
                        'DIJAMIN'               => $dijamin,
                        'VKEMBALIAN'    => $kembalian,
                        'VDISPGUAR'     => ($vg_tipe == 'b') ? '' : 'none',
                        'KEMBALIAN'             => $base->getLang('Kembalian'),
                        'DATA_PERPAGE'  => $base->getLang('Print data pasien per page'),
                        'NO'                    => $base->getLang('Tidak'),
                        'YES'                   => $base->getLang('Ya'),
            'NO. MR'        => $base->getLang('No. RM'),
            'NO. REG'       => $base->getLang('No. Reg'),
            'MASUK'             =>      $base->getLang('Tanggal Masuk'),
            'No. Tempat Tidur'          =>      $base->getLang('No Tempat Tidur'),
            'Tgl. Lahir'                =>      $base->getLang('Tgl. Lahir'),
            'Ruang Perawatan'           =>      $base->getLang('Ruang Perawatan'),
            'Dokter Utama'              =>      $base->getLang('Dokter Utama'),
            'Instansi'          =>      $base->getLang('Instansi'),
            'Penjamin Bayar'=> $base->getLang('Penjamin Bayar'),
            'Petugas'       => $base->getLang('Petugas'),
                        'vtot_per_bphid'=> $vtot_per_bphid,
                        'VDPJP'                         => $base->dbGetOne("SELECT get_doctor_name(doctor_id) FROM regpatient WHERE regpid = ".$regpid),
                        'VNO_REG'               => $this->get_admit_id($regpid),

                        'VBILL_NO'              => ($all=='t') ? implode(',',$nobil) : $this->get_bill_number($base, $bpid),
            // 'VNOW'           => $dp->isodate2string(date("Y-m-d"))." / ".date("H:i"),
            'VNOW'              => date("d-m-Y H:i"),
            'VDATE'             => ($all=='t') ? date('d-m-Y H:i') : date('d-m-Y',strtotime($tgl_bill)).", ".date("H:i",strtotime($tgl_bill)),
            'VTGL_CETAK'                => date('d-m-Y').", ".date("H:i"),

            //'VNOW'            => ($regpid=='99976' && $bpid='99105')? $dp->isodate2string(date("2014-01-20"))." / ".date("H:i") : $dp->isodate2string(date("Y-m-d"))." / ".date("H:i"),
//            'VNOW'              => ($_SESSION['userdata']->login_id == 1004) ? '29 June 2014 / ' :  $dp->isodate2string(date("Y-m-d"))." / ".date("H:i"),
            'VNAMA'         => $rs_person->fields['name_real'],
            'VNAMATERIMA'    => ($this->get_var('tdari')=='')?$rs_person->fields['name_real']:$this->get_var('tdari'),
            'VNOPID'            => $this->get_medical_record_id($pid),
            // 'VKELAS'         => $kelas,
                        'VCB_KELAS'     => $cb_kelas,
            'VKELAS'            => $vkelas_poli,
                        'VKAMAR'                => $kamar,
            'VNOREG'        => $this->get_admit_id($regpid),
            'VREGDATE'      => $dp->dbtstamp2string($rs_person->fields['reg_date']),
            'VALAMAT'           => $rs_person->fields['alamat'],
            'VDISCDATE'     => $dp->dbtstamp2string($rs_person->fields['discharge_date']),
            #'VPENJAMIN'     => ($rs_person->fields['ifirm_name'] != '')?$rs_person->fields['ifirm_name']: '-',
            'VPENJAMIN'     => $namapenjamin,
            'VKELASJAMIN'   => $kelasdijamin,

                        //'TGL'                         => ($rs->fields['is_inpatient']=='f')? '' : $base->getLang('TANGGAL'),
                        'TOTAL_TAGIHAN'         => $base->getLang('Total Tagihan'),
                        'VTOTALLTAGIHAN'        => $tot_nilai,
                        'VTOT_ADMRANAP'                 => $this->_get_format_money_new($tot_ranap),
                        'VTOTTANPA_ADMRANAP'            => $this->_get_format_money_new($tot_sblmadmranap),
                        'VPEMBULATAN'                   => $this->_get_format_money_new($pembulatan),
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        'VNILAI_PENGURANG'              => $this->_get_format_money_new($nilai_pengurang),
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        'VDISKON'                       => $this->_get_format_money_new($tot_diskon),
                        // 'VTOTALLTAGIHANAKHIR'        => $this->_get_format_money_new($money + $pembulatan),
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
                        'VTOTALLTAGIHANAKHIR'   => $this->_get_format_money_new(($money - $nilai_pengurang) + $total_admin + (($is_print_bpjs ? 0 : 1) * ($pembulatan - $disc_bayar))),
                        // FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END
                        'VDISKON_BAYAR' => $this->_get_format_money_new($disc_bayar),
                        'VTOTALADMIN'   => $this->_get_format_money_new($show_grandtotal_inhealt ? $total_admin_inhealt : $total_admin),
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
                        'DISP_GRANDTOTAL_INHEALT'       => $show_grandtotal_inhealt ? '' : 'none',
                        'VGRANDTOTAL_INHEALT'           => $this->_get_format_money_new($grandtotal_inhealt),
                        // FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END

                        // 'VTOTALLTAGIHANTEXT'=> $base->getLang("Terbilang") . " (". strtolower($base->money2string($moneyTxt, $_SESSION['language']) . ' RUPIAH)'),
                        'VTOTALLTAGIHANTEXT'=> strtolower($base->money2string($moneyTxt, $language) . ' RUPIAH'),
                        'Terbilang'             => $base->getLang("Terbilang", $language),
                        'PEMBAYARAN'            => $base->getLang("PEMBAYARAN"),

                        #'DIJAMINOLEHASURANSI' => $base->getLang("Di Jamin Oleh Asuransi"),
                        // 'DIJAMINOLEHASURANSI' => $base->getLang('Di Jamin').' '.$rs_person->fields['ifirm_name'],
                        'DIJAMINOLEHASURANSI' => $this->getLang('Dijamin', $language).' '.$rs_person->fields['ifirm_name'],
                        'VTOTALASURANSI'        => $this->_get_format_money_new($tot_asuransi),

                        'TOTAL_BAYAR'           => $base->getLang("Total Bayar"),
      'VTOTALBAYAR'   => $tot_bayar ? $tot_bayar : $this->_get_format_money_new($moneyTxt),
                        // 'VTOTALBAYARTEXT'    => $base->getLang("Terbilang") . " (". strtolower($base->money2string($text, $_SESSION['language']) . ' RUPIAH)'),
                        'VTOTALBAYARTEXT'       => $this->getLang("Terbilang", $language) . " (". strtolower($base->money2string($text, $language) . ' RUPIAH)'),
                        'SISA_BAYAR'            => $base->getLang("Sisa Belum Bayar"),
                        'Harga Obat sudah termasuk PPN 10%.'            => $base->getLang("Harga Obat sudah termasuk PPN 10%."),
                        'VSISABAYAR'            => $sisa_bayar,

                        'TIME'                          => $base->getLang("Tanggal / Waktu Dicetak"),
                        'BY'                            => $base->getLang("DICETAK OLEH"),
                        'VBY'                           => $_SESSION['userdata']->real_name,

                        'KET_ADM_KARTU'                         => $ket_adm_kartu,
                        'PID'                           => $pid,
                        'REGPID'                        => $regpid,
                        'BPID'                      => $bpid,
'TIPE'                      => $vg_tipe,
                        'INS_PAY_TYPE'                      => $vins_pay_type,
                        'VBIRTHDAY'             => $dp->dbtstamp2string($BIRTHDAY),
                        'VDOKUTA'                       => $DOKUTA,
                        'VKAMAR2'                       => str_replace(' -', '', $rk->fields['room_prefix']),
                        'VTT'                                           => $rk->fields['bed_prefix'],
                        'VPENJAMIN_BAYAR'               => ($PENJAMIN_BAYAR != '' && $vg_tipe <> 'a') ? $base->getLang('ASURANSI') : $base->getLang('PRIBADI'),
                        'VCITY'                 => $city,
                        'VNOW1'                 => $date_ttd,
                        'VPETUGAS'                      => $petugas,
                        'VPETUGAS_DEPT' => $petugas_dept,
                        'PRINT_ALL' => $all,
                        'VPENANGGUNG' => '',
                        'VICD' => $base->dbGetOne("SELECT ARRAY_TO_STRING(ARRAY_AGG('- '||b.kode||' - '||b.nama), '<br>')
                                FROM patient_icd a, icd10 b
                                WHERE a.icdid = b.icdid
                                        AND a.regpid = {$regpid}
                                        AND a.is_utama IS TRUE"),

                        'SID'                                           => MYSID,
                        'TANGGAL_HEAD'          => $base->getLang('TANGGAL'),
                        'KET_HEAD'                  => $base->getLang('KETERANGAN'),
                        'JML_HEAD'                      => $base->getLang('JUMLAH'),
                        'NILAI_HEAD'            => $base->getLang('NILAI'),
                        'TGL. PEMBAYARAN'       => $base->getLang('TGL. PEMBAYARAN'),
                        'NO. KWITANSI'          => $base->getLang('NO. KWITANSI'),
                        'SISA BELUM BAYAR'      => $base->getLang('SISA BELUM BAYAR'),
                        'UANG MUKA'             => $base->getLang('UANG MUKA'),
                        'TOTAL UANG MUKA'       => $base->getLang('TOTAL UANG MUKA'),

                        'Tampilkan obat hanya Resep'=>  $base->getLang('Tampilkan obat hanya resep'),
                        'Tampilkan Detail Racikan'      =>      $base->getLang('Tampilkan Detail Racikan'),
                        'Yes'                                           =>      $base->getLang('Ya'),
                        'No'                                            =>      $base->getLang('Tidak'),
                        'Group By Name'                         =>      $base->getLang('Grup Berdasarkan Nama'),
                        'reload'                                        =>      $base->getLang('Reload'),
                        'View Rekap'                            =>      $base->getLang('Rekap'),
                        'View Drug Date'                        =>      $base->getLang('Tutup Tanggal Detail Obat'),
                        'View Drug Price'                       =>      $base->getLang('Tutup Harga Detail Obat'),
                        'View Item Price'                       =>      $base->getLang('Tutup Harga Detail Selain Obat'),
                        'Rekap Drug'                            =>      $base->getLang('Rekap Obat'),
                        'PrintSebagaiLampiran'          =>      $base->getLang('Print Sebagai Lampiran'),
                        'TampilPenjamin'                        =>      $base->getLang('Tampilkan Penjamin'),
                        'Tampilsubtotal'                        =>      $base->getLang('Tampilkan Subtotal'),
'Tampilnoresep'     =>  $base->getLang('Tampilkan No Resep'),
                        'phone_fax'                                     =>$base->getLang('Telepon/Fax'),
                        'nomer_rekap_medis'                     =>$base->getLang('Nomor Rekam Medis'),
                        'patient_bill'                          =>$base->getLang('Tagihan Pasien'),
                        'print_no'                                      =>$base->getLang('Cetak Ke-'),
                        'DESCRIPTION'                           =>$base->getLang('Keterangan'),
                        'QTY'                                           =>$base->getLang('Jumlah'),
                        'PRICE'                                         =>$base->getLang('Harga'),
                        'PAYABLE'                                       =>$base->getLang('Dibayarkan'),
                        'TOTAL_BILL'                            =>$base->getLang('Total Tagihan'),
                        'Note'                                          =>$base->getLang('Catatan'),
                        'NoteDetail'=>$base->getLang('Ini adalah dokumen yang dihasilkan komputer dan tidak memerlukan tanda tangan.'),
                        'ORDER DATE'                            =>$base->getLang('Tanggal Pemesanan'),
                        'Tampilkan Tanggal Saja'        => $base->getLang('Tampilkan Tanggal Saja'),
                        'TampilkanKelasDijamin'         => $base->getLang('Tampilkan Kelas Dijamin'),
                        'NO. REG'                                       => $this->getLang('No Reg', $language),
                        'NO. MR'                                        => $this->getLang('No. RM', $language),
                        'dari_print'              => $this->get_var('dari_print'),

                        'CHKPALL'                                       =>  ($payable=='all') ? 'checked="checked"' : '',
                        'CHKPNOT'                                       =>  ($payable=='not0') ? 'checked="checked"' : '',

                        'CHKGALL'                                       =>  ($grpname=='yes') ? 'checked="checked"' : '',
                        'CHKGNOT'                                       =>  ($grpname=='no') ? 'checked="checked"' : '',

                        'CHKVRYES'                                      =>  ($is_rekap=='1') ? 'checked="checked"' : '',
                        'CHKVRNO'                                       =>  ($is_rekap=='') ? 'checked="checked"' : '',

                        'CHKJAMYA'                              => ($view_jamnya=='1') ? 'checked="checked"' : '',
                        'CHKJAMNO'                              => ($view_jamnya=='0') ? 'checked="checked"' : '',

                        'CHKORALL'                                      =>  ($vresep=='yes') ? 'checked="checked"' : '',
                        'CHKORNOT'                                      =>  ($vresep=='no') ? 'checked="checked"' : '',

                        'CHKDRALL'                                      =>  ($detailra=='yes') ? 'checked="checked"' : '',
                        'CHKDRNOT'                                      =>  ($detailra=='no') ? 'checked="checked"' : '',

                        'CHKDRUGDATEYES'                                                                =>  ($is_dispdrugdate=='1') ? 'checked="checked"' : '',
                        'CHKDRUGDATENO'                                                                 =>  ($is_dispdrugdate=='') ? 'checked="checked"' : '',

                        'CHKDPYES'                                                                              =>  ($is_dispprice=='1') ? 'checked="checked"' : '',
                        'CHKDPNO'                                                                               =>  ($is_dispprice=='') ? 'checked="checked"' : '',

                        'CHKITEMPYES'                                                                   =>  ($is_dispitemprice=='1') ? 'checked="checked"' : '',
                        'CHKITEMPNO'                                                                    =>  ($is_dispitemprice=='') ? 'checked="checked"' : '',
 'CHKREKAPDRUGYES'                                                               =>  ($is_rekapdrug=='1') ? 'checked="checked"' : '',
                        'CHKREKAPDRUGNO'                                                                =>  ($is_rekapdrug=='') ? 'checked="checked"' : '',

                        'CHKISLAMPIRANYES'                                                              =>  ($is_lampiran=='1') ? 'checked="checked"' : '',
                        'CHKISLAMPIRANNO'                                                               =>  ($is_lampiran=='') ? 'checked="checked"' : '',

                        'CHKISDATEYES'                                                                  =>  ($is_date=='1') ? 'checked="checked"' : '',
                        'CHKISDATENO'                                                                   =>  ($is_date=='') ? 'checked="checked"' : '',

                        'CHKVIEWFIRMYES'                                                                =>  ($view_firm=='1') ? 'checked="checked"' : '',
                        'CHKVIEWFIRMNO'                                                                 =>  ($view_firm=='0') ? 'checked="checked"' : '',

                        'CHKVIEWANTFARYES'                =>  ($view_antfar=='1') ? 'checked="checked"' : '',
                'CHKVIEWANTFARNO'                 =>  ($view_antfar=='0') ? 'checked="checked"' : '',

                        'CHKVIEWDIJAMINYES'                                                             =>  ($view_kelasdijamin=='1') ? 'checked="checked"' : '',
                        'CHKVIEWDIJAMINNO'                                                              =>  ($view_kelasdijamin=='0') ? 'checked="checked"' : '',

                        'CHKVIEWSUBTOTYES'                                                              =>  ($view_subtotal=='1') ? 'checked="checked"' : '',
                        'CHKVIEWSUBTOTNO'                                                               =>  ($view_subtotal=='0') ? 'checked="checked"' : '',

                        'CHKLANGIN'                                                                             =>  $language == 'id' ? 'checked="checked"' : '',
                        'CHKLANGEN'                                                                             =>  $language == 'en' ? 'checked="checked"' : '',

                        'CHKFORMATYES'                                                                  =>  $new_format == 1 ? 'checked="checked"' : '',
                        'CHKFORMATNO'                                                                   =>  $new_format == 0 ? 'checked="checked"' : '',

                'CHKVIEWNORESEP'             =>  ($view_noresep=='1') ? 'checked="checked"' : '',
                'CHKVIEWNORESEPNO'                =>  ($view_noresep=='0') ? 'checked="checked"' : '',
                        'VDISP_MERGE'      => ($this->get_var('is_merge') == 't') ? 'none' : '',
                        'CHKBILLYES'        =>  $detail_bill == 'yes' ? 'checked="checked"' : '',
            'CHKBILLNO'         =>  $detail_bill == 'no' ? 'checked="checked"' : '',

                        'CHK_UMPAKET'        =>  $show_umpaket == '1' ? 'checked="checked"' : '',
            'CHK_UMREGULER'         =>  $show_umreguler == '1' ? 'checked="checked"' : '',

                        'VNOSEP' => $rs_person->fields['sep'],
                        'VDISP_SEP' => $display_sep,
                ));


    // B: E-Sign
    $addSQL = (!empty($bpid)) ? " AND a.bpid = {$bpid}" : " AND 1=2";
                $privy_exclude_pasien_billing = ($is_inpatient == 't') ? 'privy_exclude_pasien_billing_op' : 'privy_exclude_pasien_billing_ip';
                $privy_exclude_pasien_billing = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$privy_exclude_pasien_billing}'") == 't' ? '_kasir' : '';
                $source_esign = "patient_bill{$privy_exclude_pasien_billing}_{$vg_tipe}_{$ifirm_id_tambahan}";
    // FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
    $sql = "SELECT a.bpid, b.regpid
        , json_agg(DISTINCT jsonb_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
        , (CASE
          WHEN bool_and(ay.signer_status = 1) THEN 2
          WHEN bool_or(ay.signer_status = 1) THEN 1
          WHEN ax.edid IS NOT NULL THEN 0
          ELSE -1
        END) AS esign_status
        , json_agg(DISTINCT jsonb_build_object('signer_id', aym.pid, 'signer_name_real', azm.name_real, 'sign_url', aym.sign_url)) AS data_signer_meterai
        , (CASE
          WHEN bool_and(aym.signer_status = 1) THEN 2
          WHEN bool_or(aym.signer_status = 1) THEN 1
          WHEN axm.edid IS NOT NULL THEN 0
          ELSE -1
        END) AS esign_status_meterai
      FROM bill_patient a
      LEFT JOIN regpatient b ON a.regpid = b.regpid
      LEFT JOIN esign_document ax ON a.bpid = ax.reff_id AND ax.source = '{$source_esign}'
      LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
      LEFT JOIN person az ON ay.pid = az.pid
      LEFT JOIN esign_document axm ON a.bpid = axm.reff_id AND axm.source = '{$source_esign}_meterai'
      LEFT JOIN esign_document_signer aym ON axm.edid = aym.edid
      LEFT JOIN person azm ON aym.pid = azm.pid
      WHERE 1=1 {$addSQL}
      GROUP BY a.bpid, b.regpid, ax.edid, axm.edid";
    $rs = $base->dbQuery($sql);
    loadClass('modules.e_sign');
    $e_s = new e_sign($base, '_dummy');
    $esign_print = $this->get_var('esign_print', 'f', 'txt');
    $tpl->assign(array(
      'VUSERID_ESIGN' => $this->S['userdata']->pid,
      'VSTATUS_ESIGN' => $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
      'VDATA_ESIGN' => $rs->fields['esign_status'].'|'.$rs->fields['modify_id'].'|'.$rs->fields['data_signer'],
      'VSTATUS_ESIGN_METERAI' => $e_s->status_req_disp[$rs->fields['esign_status_meterai']] ?: '-',
      'VDATA_ESIGN_METERAI' => $rs->fields['esign_status_meterai'].'|'.$rs->fields['modify_id'].'|'.$rs->fields['data_signer_meterai'],
      'VREFF_ID' => $rs->fields['bpid'],
      'VSOURCE_ESIGN' => $source_esign,
      'RANDOM_ID' => uniqid('',true),
      'DISP_PRINT' => $esign_print == 't' ? '' : 'hidden',
      'DISP_NO_PRINT' => $esign_print == 't' ? 'hidden' : '',
      'HIDE_PRIVY_EXCLUDE_PASIEN_BILLING' => $privy_exclude_pasien_billing == '_kasir' ? 'hidden' : '',
    ));
    // FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

    $signature = $this->get_var('signature', array(), 'txt');
    if (!empty($signature)) {
      $signature_pid = implode(',', array_column($signature, 'signer_id'));
      $rs_signer = $base->dbQuery("SELECT pid, name_real FROM person WHERE pid IN ($signature_pid)");
      $arr_signer = $rs_signer->GetAssoc();
      foreach ($signature as $k => $v) {
        $tpl->assign(array(
          'VSIGNATURE_'.$k.'_NAME_REAL' => $arr_signer[$v['signer_id']],
        ));
      }
    }
    // E: E-Sign

                $this->tpl = $tpl;
    }/*}}}*/
	
	function _get_format_money_new($amount) {		
		$nilai = $this->format_money($base, $amount, false, 2, true);
		$nilai = str_replace(',00', ',-', $nilai);		
		return $nilai;
	}

	function sub_urutan_header($base)
    {
        $tpl = $base->_get_tpl('kasir_urutan.html');
        $tpl->defineDynamicBlock(array('row'));
        $sql = "select bphid, hdrname, no_urut 
				from bill_patient_header 
                order by no_urut";
		//echo '<pre>'.$sql.'</pre>';		
		$rs = $base->dbquery($sql);
		$no = 1;
		if($rs->EOF) {
			$tpl->assign("row","<tr><td colspan=3>Data Kosong</td></tr>");
		}else{
		    while(!$rs->EOF){
            	$tpl->assignDynamic('row',array(
                'VNO'       => $no++,
                'VNAMA'     => $base->getLang($rs->fields['hdrname']),
                'VURUTAN'   => $rs->fields['no_urut'],
                'BPHID'     => $rs->fields['bphid'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
        }
    	$this->tpl = $tpl;
	}
    
    function sub_urutan_header_act($base)
    {
        $urutan_kasir = $this->get_var("urutan_kasir");
        if(!empty($urutan_kasir)){
            foreach($urutan_kasir as $k => $v){
                if(TRIM($v)!=""){
                    $sqlup = "UPDATE bill_patient_header SET no_urut = ".@intval($v)." WHERE bphid = $k";
                    $ok = $base->dbQuery($sqlup);
                }
            }
        }
        die("<script>alert('Urutan sudah diupdate!');window.location.replace('?mod=kasir_urutan_header&".MYSID."');</script>");
    }
}

	
?>
