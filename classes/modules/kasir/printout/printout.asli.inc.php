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
class printout extends kasir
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
    function printout(&$base, $submenu = '')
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
        if (!defined("BASE_LOADED")) die("kasir.printout: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.printout: no submenu '$submenu' function");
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
	$tpl->assign('NEXT_BR','');
	$visiteListed = array();
	$alatListed = array();
	$rowmax = 34; 
	if($_SESSION['is_inpatient']=='f')
	{
		$tpl_print =& $base->_get_tpl('print_tpl_jalan.html');
	}
	else
	{
		$tpl_print =& $base->_get_tpl('print_tpl.html');
	}
	
    $tpl_print->defineDynamicBlock('page');
    
    // Dirty hack to know total pages. Just get the number of pages.	
    if (!$is_eval) {		
    	ob_start();
    	$xtpl = $tpl;
    	$this->_fill_preview_bill($base, $xtpl, $is_printable, $is_rekap, true);
    	$this->_printTotalPages = $this->_printPageNumber;
    	ob_clean();
    }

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
						ELSE a.bphid END) AS bphid
					,a.bill_id,a.coaid,a.amount,a.numcount,a.discount,a.title
					,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
					,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type
					--,b.hdrname
					,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7) 
						WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
						ELSE b.hdrname END) AS hdrname
					,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid 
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
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											-- 1 AS numcount
											numcount,
											sum(discount) as discount,NULL as title,
											--'Biaya Obat & Alkes Perawatan Keseluruhan' as description,
											description as description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,NULL as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,NULL as bill_type,
											NULL as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Perawatan' as hdrname,0 as no_urut
								FROM 	bill_patient_row 
								WHERE 	bpid='$vg_bpid' and bphid='16'
								--GROUP BY bphid
								GROUP BY bphid,description,bill_id
										, numcount 
										)
				";
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,'Biaya Obat & Alkes Operasi Keseluruhan' as description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,NULL as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,NULL as bill_type,
											NULL as potongan,NULL as bphid_type,'Biaya Obat dan Alkes Operasi' as hdrname,0 as no_urut
								FROM 	bill_patient_row 
								WHERE 	bpid='$vg_bpid' and bphid='29'
								GROUP BY bphid)
				";
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,description AS description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,NULL as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,NULL as bill_type,
											NULL as potongan,NULL as bphid_type,'Consultation Fee' as hdrname,0 as no_urut
								FROM 	bill_patient_row
								WHERE 	bpid='$vg_bpid' and bphid='6'
								GROUP BY bphid,description)
				";
				$sql_x .= "
						UNION ALL
							(SELECT  NULL as bprid,$vg_regpid as regpid,$vg_bpid as bpid,bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
											1 AS numcount,sum(discount) as discount,NULL as title,description AS description,
											NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,input_date as input_date,
											NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,NULL as bill_type,
											NULL as potongan,NULL as bphid_type,'In Neonatal Room Charge' as hdrname,0 as no_urut
								FROM 	bill_patient_row
								WHERE 	bpid='$vg_bpid' and bphid='14'
								GROUP BY bphid,description,bill_id,input_date)
				";
		}
		
		if($_SESSION['is_inpatient']<>'f')
		$sql_x .= "
        UNION ALL
				-- tim Operasi
            SELECT a.bprid,a.regpid,a.bpid
			--,a.bphid
			,9 AS bphid
			,a.bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,a.discount as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,SUM(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL as bphid_type
			--,b.hdrname
			,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7)
				WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
				ELSE b.hdrname END) AS hdrname
			,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid 
            --AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$vg_regpid' AND title='asisten' 
			GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
				,a.bprid,a.bpid,a.bill_id,a.doctor_id,a.discount
/* anastesi REMOVED BY Dadan 2007-11-15
        UNION ALL
				-- dokter Anastesi
            SELECT a.bprid,a.regpid,a.bpid
			--,a.bphid
			, 9 AS bphid
			,a.bill_id,
            NULL as coaid,SUM(a.amount) AS amount,1 as numcount,a.discount as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id)||'('||count(a.bphid)||')' as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,SUM(a.real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL as bphid_type
			--,b.hdrname
            ,(SELECT hdrname FROM bill_patient_header WHERE bphid=9) AS hdrname
			,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid 
            --AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$vg_regpid} AND a.bphid=11 
			GROUP BY a.doctor_id,title,a.bphid,a.regpid,b.hdrname,b.no_urut
				,a.bprid,a.bpid,a.bill_id,a.discount
				--UNION ALL
				-- resusitasi
*/
				";
		$sql_x .= "
            ) a ORDER BY a.no_urut,a.bprid";

	
    //if($this->get_var('detail')=='yes')$sql=$old_sql;
		$sql = "SELECT * FROM ({$sql_x})x WHERE x.bphid NOT IN (39) ";		
		$sql .= " AND x.bpid=".$vg_bpid;
		
		if($drug_mode=='1') // 1 = detail without drug & medical supply
		{
			$sql .= " AND x.bphid NOT IN(16,40)";
		}
		elseif($drug_mode=='2') // 2 = drug & medical supply only
		{
			$sql .= " AND x.bphid IN(16,40)";
		}
    #echo ($sql);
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
            $subtotal[$row['bphid']] += $row['amount'];
            $subtotalPerusahaan[$row['bphid']] += $row['potongan'];
        }

        $res->moveFirst();
    }

    $this->_fill_printout_biayapelayan($base, $tpl, $totbayar, $sisa);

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
		
		if(!$is_rekap) 
			$fmt_subtotal = '';
		if($_SESSION['is_inpatient']=='f') {
			//$fmt_subtotal = '';
		}
		
		#$arr_exc = array(4,25,16,29,30);
		#echo $res->fields['bphid'].' : '.$res->fields['hdrname'].'<br><br>';
		$arr_exc = array(1,2,3,4,5,6,7,8,14,25,16,29,30,34,40); // kel tuk invoice header saja
		if($is_rekap && !in_array($res->fields['bphid'],$arr_exc))
		{
			$fmt_subtotal = '';
			$rp = '';
			#echo $fmt_subtotal.' : '.$res->fields['bphid'].'<br>';
		}
		else
			$rp = ' ';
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
			if ($is_rekap) {
				$bsub = sprintf(
				'<tr>' . "\n" .
	//           	'<td class="%s">&nbsp;</td>' . "\n" .
					'<td class="%s" align="left" colspan="3">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .
					'<td align="right">%s</td>'.
					'<td class="%s" align="right" nowrap>' . "\n" .
					'%s' . "\n" .
					'</td>' . "\n" .
				'</tr>',
				$c1, strtoupper($base->getLang($res->fields['hdrname'])), $rp, $c2, $fmt_subtotal);
			} else {
				if($_SESSION['is_inpatient']=='f' && $this->get_var('printable')) $cspan = 4; else $cspan = 5;

				$bsub = sprintf(
				'<tr>' . "\n" .
					'<td class="%s" align="left" colspan="'.$cspan.'">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .				
					'<td class="%s" align="right" nowrap>' . "\n" .
					'%s' . "\n" .
					'</td>' . "\n" .
				'</tr>',
				 $c2, strtoupper($base->getLang($res->fields['hdrname'])), $c2, ($fmt_subtotal=='')?'&nbsp;':$fmt_subtotal);
/*
				$bsub = sprintf(
				'<tr>' . "\n" .
					'<td class="%s" align="left" colspan="'.$cspan.'">' . "\n" .
					'<strong>&nbsp;%s:<strong>' . "\n" .
					'</td>'. "\n" .				
					'<td class="%s" align="right" nowrap>' . "\n" .
					'%s' . "\n" .
					'</td>' . "\n" .
				'</tr>',
				 '', strtoupper($res->fields['hdrname']), '', ($fmt_subtotal=='')?'&nbsp;':$fmt_subtotal);			 
*/

			}
		}
		elseif($is_askes=='t')
		{
			if ($is_rekap) {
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
				$c1, strtoupper($res->fields['hdrname']), $c2, $c2, $fmt_subtotal);
			} else {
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
				$c2, strtoupper($res->fields['hdrname']), $c2, $fmt_subtotal);
				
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
            'row_bawah'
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
      if ($numcount > 1) {
        $unit = $numcount;
      } else {
        $unit = 1;
      }
		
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
			#echo $res->fields['bphid']."<br>";
		} else {
			//print_r($res->fields);
			if ($is_rekap) {
			/*
			 * BLOCKED by dadan. 
			 * considering request from Mr.Syamsudin(KaDiv.Sariasih) 
			 * 2006-07-26
			 */
			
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
				
				elseif ($res->fields['bphid'] == 2) {
					if (in_array($res->fields['description'], $alatListed)) {
						$res->moveNext();
						continue;
					}
					$alatListed[] = $res->fields['description'];
					$alatQuery = 'SELECT COUNT(1) AS quantity, SUM(discount + amount) as total FROM bill_patient_row WHERE regpid = ' . $vg_regpid . ' AND description = \'' . $res->fields['description'] . '\' AND bphid = 2';
					list($unit, $amount) = $base->db->getRow($alatQuery);
					$amount = $this->format_money($base,$amount, false, 2, true);
				}
				
				else if ($res->fields['bphid'] == 7 && substr($res->fields['description'], 0, 15) == 'Biaya Paramedis') {
				// Rekap mode, biaya paramedis saja.
					if ($paramedisListed) {
						$res->moveNext();
						continue;
					}
					$amount = $base->dbGetOne("SELECT SUM(discount + amount) as total FROM bill_patient_row WHERE regpid = $vg_regpid AND bphid = 7 AND description LIKE 'Biaya Paramedis%'");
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
				
				$bsubdetail = sprintf(
					'<tr>'."\n".
						'<td class="{SD_C2}" colspan="1">&nbsp;%s</td>'."\n".
						'<td class="{SD_C2}" align="right">%s</td>'."\n".
						'<td class="{SD_C2}" align="right">%s</td>'."\n".
						'<td class="{SD_C2}" align="right">%s</td>'."\n".
						'<td class="{SD_C2}" align="right" nowrap>%s</td>'."\n".
					'</tr>',
					strtoupper($res->fields['description']).$billtype.$lama_rawat.$jum_visite
					,$unit
					," "
					," "
					, $amount
					);			
			} else { // ----- DETAIL --------------------------------------------
				if($_SESSION['is_inpatient']=='f' && $this->get_var('printable'))
				{
					if($is_askes=='t')
					{
						if($discount==0) $discount = '&nbsp;';
						$bsubdetail = sprintf(
						'<tr>'."\n".
							#'<td class="{SD_C1}">%s</td>'."\n".
							'<td class="{SD_C2}" colspan="3">%s</td>'."\n".
							'<td class="{SD_C2}" align="right">%s</td>'."\n".
							'<td class="{SD_C2}" align="right" nowrap>%s</td>'."\n".
						'</tr>',
						strtoupper($res->fields['description']).$billtype, " " , $amount);
					}
					else
					{
						$bsubdetail = sprintf(
						'<tr>'."\n".
							#'<td class="{SD_C1}">%s</td>'."\n".
							'<td>&nbsp;&nbsp;&nbsp; %s</td>'."\n".
							'<td align="right" nowrap>%s</td>'."\n".
							'<td align="right" nowrap>%s</td>'."\n".
							'<td align="right" nowrap>%s</td>'."\n".
							'<td align="right" nowrap>%s</td>'."\n".
						'</tr>',
						
						strtoupper($res->fields['description']).$billtype,$unit,$bhrgsatuan, " ",$amount);
					}
				}
				else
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
						$date, strtoupper($res->fields['description']).$billtype
						,$unit
						, $bhrgsatuan
						, $discount
						, $amount);
					}
					else
					{

						$bsubdetail = sprintf(
						'<tr>'."\n".
							'<td><span style="padding-left:10px;">%s</span></td>'."\n".
							'<td colspan="2" >&nbsp;%s</td>'."\n".
							'<td width="10" nowrap>&nbsp;%s</td>'."\n".
							//'<td class="{SD_C2}">%s</td>'."\n".
							'<td align="right">%s</td>'."\n".
							'<td align="right" nowrap>%s</td>'."\n".
						'</tr>',
						$date, strtoupper($res->fields['description']).$billtype
							#.$dok_tindakan
						,$unit
						,$bhrgsatuan 
						//," "
						,$amount
						);
/*
						$bsubdetail = sprintf('
									<tr>
										<td class="top1">%s</td>
										<td class="between1" colspan="2" >&nbsp;%s</td>
										<td width="10" nowrap>&nbsp;%s</td>
										<td class="between1" align="right">%s</td>
										<td class="between1" align="right" nowrap>%s</td>
									</tr>',
						$date, ucwords($res->fields['description']).$billtype
							#.$dok_tindakan
						,$unit
						//,$bhrgsatuan 
						," "
						,$amount
						);
*/
					}
				}
			}
			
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

      /** 2005_03_16:luki: ga jadi: sudah di input dari trigger
        
      //2005_03_10: cek bila utk dokter maka ada tambahan line khusus
      if (($cek_tipe_admit == 1) && (in_array($res->fields['bphid'],$bphid_dokter_tarif)))
      {
        //cari persentase sharing rs
        $sql = "SELECT share_konsul FROM emp a WHERE a.pid=".intval($res->fields['bill_id']);
        $persen = floatval($base->dbGetOne($sql));
        $amountx = @round(($luki_amount*$persen/100),-3);
        $amount = @number_format(($luki_amount - $amountx),0,',','.');
        $bhrgsatuan = $amount;
        $bsubdetail = sprintf(
        '<tr>'."\n".
          '<td class="{SD_C1}">%s</td>'."\n".
          '<td class="{SD_C2}" colspan="2">&nbsp;%s</td>'."\n".
          '<td class="{SD_C2}" align="center">%s</td>'."\n".
          '<td class="{SD_C2}" align="right">%s</td>'."\n".
          '<td class="{SD_C2}" align="right">%s</td>'."\n".
        '</tr>',
        $date, ucwords("Jasa Rumah Sakit"),
        $unit, $bhrgsatuan, $amount);
		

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

        if ($rowno >= $rowmax) {
          $nextpage = true;
        }

        // Check for next page and printable version.
        if ($nextpage && $is_printable) 
        {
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
          $rowno = 1;
        }

      }

      */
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
		
    	$tpl->assignDynamic('row_total_tagihan',array(
		'TOTBAYAR' => $this->format_money($base,$new_totbayar-$vextra-$harga_materai, false, 2, true),
		//'TOTBAYAR' => str_replace('Rp. ', '',$this->format_money($base,$new_totbayar)),
      	//'TOTBAYAR' => str_replace('Rp. ', '', str_replace(',00', ',-',totbayar)),
    	));
				
		//loadclass('nominal');
		//$nm = new nominal;
		$money = str_replace('Rp ', '', str_replace(',00', ',-', str_replace('.','',$totbayar)));
		$tpl->assign(array('NOMINAL'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($money,$_SESSION['language'])." rupiah only)")));
	
	$_SESSION['extra_is_printed'] = true;
		
		#echo $money."-".$totPotongan.":::::".$vg_tipe;
		$money = $this->_numround($base, $money);
		$tpl->assign('TOTALLTAGIHAN' , $this->format_money($base, $money, false, 2, true)); // TOTALLTAGIHAN untuk rawat inap
			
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
    if ($totPotongan != 0 || $tt_min_pot>0 || ($tt_min_pot==0 && $vg_tipe=='a')) {
	/*
      $tpl->assignDynamic('row_potongan', array(
	  	'PERSEN'		=> "(".round($persen_pot,2)."%)",
        'TOTPOTONGAN' => str_replace(',00', ',-', $this->format_money($base, $totPotongan))
      ));
	*/
		$money = $this->_numround($base, $money);
		$tpl->assign(array(
			'NOMINAL'		=> strtoupper($base->getLang("Terbilang") . " (".$base->money2string(($tt_min_pot + $tt_mcu),$_SESSION['language'])." rupiah only)"),
			'TOTALLTAGIHAN'	=> $this->format_money($base, $money + $tt_mcu,false,2,true),
			'TT_MIN_POT'	=> $this->format_money($base, $tt_min_pot, false, 2, true),
		));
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
      if ($nextpage && $is_printable) {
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
    } else {
      $tpl->assign('row_potongan', '');
    }
	/****************************** end of potongan **************************/


    //===============pembayaran
	$vg_tipe_sql = ($vg_tipe=='b') ? " AND pay_type=3" : "";
    $sql = "SELECT * FROM bill_patient_payment WHERE bpid='$vg_bpid' ".$vg_tipe_sql." ORDER BY bpid";
    $res = $base->dbquery($sql);
	
	/* --- Hack by dadan : in order row payment not displayed --- */
	if($drug_mode==1 || $drug_mode==2) $res->EOF=true;
	/* --- Hack by dadan : in order row payment not displayed --- */
	
    if ($res->EOF) {
      $tpl->assign('row_pembayaran', '');
      $tpl->assign('row_pembayaran_detail', '');
    } else {
      #print $rowno % 2;
      if ($rowno == 1) {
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
    while (!$res->EOF) {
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
          $title_bayar = $base->getLang('Kartu Kredit').
                         ' ID(' .$res->fields['cc_number'] . ') ' .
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
      }
	  if($res->fields['pay_type']==3 && $is_askes == 't')
	  {
	  	$title_bayar = "Asuransi([PT.ASKES])";
	  }
	  #echo $sq;
      $tpl->assignDynamic('row_pembayaran_detail',array(
        'NUM'         => $i,
        'JENIS_BAYAR' => $title_bayar,
        'TGLBAYAR'    => $is_printable ?
                         $d->dbtstamp2europedate($res->fields['pay_date']) :
                         $d->dbtstamp2europedatelong($res->fields['pay_date']),
        'SUBBAYAR'    => str_replace('Rp. ','',str_replace(',00', ',-', $subbayar))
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
    $tpl->assignDynamic('row_patient_bill',array(
      'SISA' 			=> str_replace('Rp. ','',str_replace(',00', ',-', $this->format_money($base, $sisa, false, 2, true))),
	  'NOMINAL_SISA'	=> $base->money2string($sisa,$_SESSION['language'])." RUPIAH ONLY",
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
      $tpl->assign('row_back_deposit','');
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
	
	$tpl_print->assign(array(
		'No. RM'	=>	$base->getLang('No. RM'),
		'KELUAR'	=>	$base->getLang('Tanggal Keluar'),
		'TOTAL TAGIHAN'	=>	$base->getLang('Total Tagihan'),
		'URAIAN'		=>	$base->getLang('Uraian'),
		'TOTAL'			=>	$base->getLang('Total'),
	));
	
	$tpl_print->assign('VNOW'	, $dp->isodate2string(date("Y-m-d"))." ".date("H:i"));
	
	$id_registrasi = $this->get_admit_id($vg_regpid);
	$tpl_print->assign('vno_reg', $id_registrasi);	
	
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
		$regpid = $this->get_var('regpid');
		$ok = $this->get_var('ok');
		$is_rekap = $this->get_var('is_rekap');
		$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
		$_SESSION['is_inpatient'] = $is_inpatient;
    
		if($is_inpatient=='f')
    	{			
			#$is_askes = $this->check_patient_is_askes($base,$regpid);
			#if($is_askes=='t')
			#	$tpl = $base->_get_tpl('print_biaya_pelayanan_printable_jalan_askes.html');
			#else {
				$tpl = $base->_get_tpl('bill_patient.html');
				if($ok=='')$tpl = $base->_get_tpl('print_invoice.html');
			#}
			#$autoprint = $this->get_var('autoprint');
			
			#if($autoprint=='t')
			#	$tpl->assign('AUTOPRINT' , 'jsPrint(document,false);');
				#$tpl->assign('AUTOPRINT' , 'setTimeOut("window.close();",1000);');
			#else
			#	$tpl->assign('AUTOPRINT' , '');
    	}
		else // RAWAT INAP
		{
			if($is_rekap=='') // DETAIL
			{
				$tpl = $base->_get_tpl('bill_patient_inap.html');
				if($ok!='')$tpl = $base->_get_tpl('bill_patient_inap_print.html');
			} 
			else // REKAP
			{
				$tpl = $base->_get_tpl('bill_patient_inap_rekap.html');
				if($ok!='')$tpl = $base->_get_tpl('bill_patient_inap_print_rekap.html');
			}
			
		}
        /*header('Content-Type: text/htmlp');*/
		$printable = ($this->get_var('printable')=='yes') ? true : false ;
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
	
		if($drug_mode == '1') // 1 = without drugs. brarti harus tau total obatnya
		{
			$wheresql = " AND xx.bphid IN(16,40)";
		}
		elseif($drug_mode == '2') // 2 = drugs only. brarti harus tau total selain obatnya
		{
			$wheresql = " AND xx.bphid NOT IN(16,40)";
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
			  ,(SELECT SUM(xx.amount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS amount_bpr
			  ,(SELECT SUM(xx.discount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS discount_bpr
			  ,(SELECT SUM(xx.potongan) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS potongan_bpr
			  ,(SELECT SUM(xx.real_amount) FROM bill_patient_row xx WHERE xx.bpid=b.bpid ".$wheresql.") AS real_amount_bpr
            FROM bill_patient b,regpatient a, person c,department x
            WHERE
              b.bpid='$bpid' AND b.regpid=a.regpid AND a.pid=c.pid AND x.did=a.current_dept_nr";
    $rs = $base->dbquery($sql);#echo $sql;
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
    $address =  $base->dbGetOne("select data from configs where confname='company_address'");
    $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    $city    =  $base->dbGetOne("select data from configs where confname='city'");
    $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");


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
	  'UNIT'		=> $base->getLang('Unit'),
	  'HARGA'		=> $base->getLang('Harga'),
    ));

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
		$subtot   = $this->format_money($base,$rs->fields['total_amount'] - $minus_p);
		$bayar    = $this->format_money($base,$rs->fields['jml_bayar'] - $minus_p);
		$jml_bayar = $rs->fields['jml_bayar'] - $minus_p;
		$jml_total = $rs->fields['total_amount'] - $minus_p;
	}
	$totbayar = $subtot;
	$sisa = $jml_total - $jml_bayar;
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
								, r.nama_pegawai, r.nopeg 
						FROM 	insurance_firm i 
						INNER 	JOIN regpatient r ON r.ifirm_id = i.ifirm_id 
						WHERE 	regpid = " . $rs->fields['regpid'];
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
		}
//	}
	
	//$paid_by = ($rs->fields['paid_by']!='')?$rs->fields['paid_by']:'';
	$paid_by = ($rs->fields['contact_person']!='')?$rs->fields['contact_person']:'';
	#$base->db->debug = true;
	$nokwi = $base->dbGetOne("	SELECT 	MAX(a.nokwi)
								FROM 	nomor_kwitansi a, bill_patient_payment b
								WHERE 	a.id_bayar=b.bpayid
										AND b.bpid=".$bpid);
	$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);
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
	  'BILL_NO'		=> $this->get_patient_bill_no($base, $bpid),
      'NAMA'        => ucwords($nama),
      'NOREG'       => $reg,
      'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
      'ADDR'        => wordwrap(ucwords($addr), 50, "\n&nbsp;"),
      'PEMB_TYPE'   => $tipe_pemb,
      'REGDATE'     => $regdate,
      'DISCDATE'    => ($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'0/00',
	  'VUMUR'		=> $umur,
      'DOKTER'      => ucwords($rs->fields['dokter']),
      'OLEH'        => $_SESSION['userdata']->real_name,
      'TANGGAL'     => $tgl,
      'JAM'	    	=> $jam,
	  'PAY_STAT'	=> $pay_stat,
      'BAYAR'       => $bayar,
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
		$rs = $base->dbquery($sql);#echo $sql;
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
		$tpl->assign(array('vterbilang'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($money,$_SESSION['language'])." rupiah only)")));
		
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
			case 'kasir_preview_bill_rekap' :	$src = 'print2.php?mod=kasir_preview_bill_rekap&regpid='.$regpid.'&pid='.$pid.'&bpid='.$bpid.'&printable=yes&is_rekap=1&tipe='.$tipe.'&ok=1&drug_mode='.$drug_mode.'&detail='.$detail.'&'.MYSID;
												break;
			case 'kasir_preview_bill_printable' : $src = 'print2.php?mod=kasir_preview_bill_printable&regpid='.$regpid.'&pid='.$pid.'&bpid='.$bpid.'&printable=yes&tipe='.$tipe.'&ok=1&drug_mode='.$drug_mode.'&detail='.$detail.'&'.MYSID;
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
		$tpl->defineDynamicBlock('row');
		$this->info_rs($base, $tpl);
		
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
				'NOMINAL'	=> strtoupper("".$base->getLang('Terbilang')." (".$base->money2string($vamount,$_SESSION['language'])." rupiah only)"),
				'SISA' => str_replace('Rp. ','',str_replace(',00', ',-', $this->format_money($base, $sisa, false, 2, true))),
				'NOMINAL_SISA'	=> $base->money2string($sisa,$_SESSION['language'])." RUPIAH ONLY",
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

}
?>
