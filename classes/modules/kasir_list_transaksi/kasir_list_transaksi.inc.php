<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// {{{ License
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004-2005 Terakorp Indonesia                           |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | Authors: Luki R <luki@terakorp.com>                                  |
// |          Firman Wandayandi <firman@php.net>                          |
// +----------------------------------------------------------------------+
// }}}
// $Id: kasir_list_transaksi.php, v 1.2 2005/02/07 16:12:08 firman Exp $
/**
 * @author: Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/07 16:11:57
 */
// {{{ Dependecies

/**
 * Load DateParse for manipulating date/time.
 */
LoadClass('dateparse');

// }}}
// {{{ Class: kasir_list_transaksi
/**
 * Class untuk mengenerate laporan data transaksi kasir.
 *
 * @author: Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 */
class kasir_list_transaksi extends Modules
{
    // {{{ Constructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of base object.
     * @param string $submenu Submenu.
     *
     * @access public
     * @see __construct()
     */
    function kasir_list_transaksi(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('kasir_list_transaksi: base class not loaded');
        }

        //run parent's constructor
        parent::modules();

        if (method_exists($this, 'sub_' . $submenu)) {
            $func = 'sub_' . $submenu;
            $this->$func($base);
        } else {
            htmldie('kasir_list_transaksi: no submenu ' . $submenu . ' function');
        }
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller function.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this, 'sub_' . $submenu) &&
            (!eregi('controller', $submenu)))
        {
            $func = 'sub_' . $submenu;
            $this->$func($base);
        } else {
            return $this->sub_list_transaksi($base);
        }
    }
    /*}}}*/
	
	function sub_kasir_list_transaksi_submenu($base)
	{
		$tpl = $base->_get_tpl("top_menu_sub2.html");
		$tpl->Assign(array(
		  'SUBMODULENAME' => $this->modname));
		
		$tpl->defineDynamicBlock('lst');
		$menus = array(
					$base->getLang('Buka Transaksi') => '?mod=kasir_list_transaksi&cmd=kasir_open_register&' . SID,
					$base->getLang('Transaction Report') => '?mod=kasir_list_transaksi&cmd=list_transaksi&' . SID,
					//$base->getLang('Misc. Transaction Report') => '?mod=kasir_list_transaksi&cmd=list_misc_bill&' . SID,
					//$base->getLang('Pendapatan Poliklinik') => '?mod=kasir_list_transaksi&cmd=pendapatan_poliklinik&act=poli&' . SID,
					//$base->getLang('Pendapatan IGD') => '?mod=kasir_list_transaksi&cmd=pendapatan_poliklinik&act=igd&' . SID,
					//$base->getLang('Pendapatan Kasir Rawat Inap') => '?mod=kasir_list_transaksi&cmd=pendapatan_poliklinik&act=inap&' . SID,
				);
		foreach ($menus as $k=>$v)
		{
		  $tpl->assignDynamic('lst',array(
			'AHREF' => $v,
			'TITLE' => $k));
		  $tpl->parseConcatDynamic('lst');
		}
		$this->tpl =& $tpl;
	}
    // }}}

    // {{{ sub_list_transaksi()

    /**
     * Menampilkan daftar transaksi.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @see sub_list_transaksi_all()
     * @see sub_list_transaksi_deposit()
     * @see sub_list_transaksi_payback()
     */
    function sub_list_transaksi(&$base)
    {
    	//if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    	$tipe = $this->get_var('tipe', 1);
		$is_inp = $this->get_var('is_inp');
		$did = $this->get_var('did');
		//echo $is_inp;
      $allpaysel = $dpaysel = $dpaybacksel = '';
			$is_inpatient = $this->get_var('is_inpatient');
			// Main template.
      $tpl = $base->_get_tpl('any_var.html');
			// Form search parameter template.
			$tpl2= $base->_get_tpl('list_payment_adv_form.html');
			$sum = $this->get_var('sum');
			$type = $this->get_var('type');
			$shift = $this->get_var('shift','0');//add cv
			$jamin = $this->get_var('penjamin');//add cv

    	if($type!="misc1")
			{
    		$tpl2->assign('DOWNLOADHIDE', "none");    		    		    		    			
    	}

    	if($sum=="yes" && $type=="summary")
			{
    		$select_s = "selected";
    		$tpl2->assign('DISPLAY', "none");    		    		    		    			
    	}
    	else
			{    		
    			$select_d = ($type=='detail')?'selected':'';
				$select_m = ($type=='misc')?'selected':'';
				$select_m1 = ($type=='misc1')?'selected':'';
				#$select_m2 = ($type=='misc2')?'selected':'';
    			$tpl2->assign('DISPLAY', "");    		
    	}
/*
$sql_penjamin = "SELECT ifirm_name,ifirm_id 
        FROM insurance_firm 
        WHERE is_penjamin = true AND
            ifirm_id IN (SELECT ifirm_id FROM regpatient WHERE is_discharged IS NOT TRUE AND is_inpatient = TRUE)
        UNION ALL
        SELECT 'UMUM' AS ifirm_name, '-1' AS ifirm_id    

      ORDER BY ifirm_name";
*/
      /*$sql_penjamin = "
                    SELECT 'CASH' AS ifirm_name, '-1' AS ifirm_id
            UNION ALL
                    SELECT 'PENJAMIN' AS ifirm_name, '-2' AS ifirm_id
                    ORDER BY ifirm_name";

    $penjamin = $base->dbquery($sql_penjamin);*/
		
		$sql_penjamin = "SELECT 'CASH' as desc , 0 as id UNION ALL
							 SELECT 'JKN / BPJS' as desc , 1 as id UNION ALL
							 SELECT 'KONTRAKTOR' as desc , 2 as id ";
		$penjamin = $base->dbquery($sql_penjamin);
		$cbpenjamin = $penjamin->getMenu2('penjamin',$jamin,true,0,true,'class="textbox" id="penjamin" ');
		
			$a = "<select name=\"type\" onchange=\"submit();\">
      		<option value=\"detail\" ".$select_d." />Detail</option>
      		<option value=\"summary\" ".$select_s." />Summary</option>
					<option value=\"misc\" ".$select_m." />Miscellaneous</option>
					<option value=\"misc1\" ".$select_m1." />Miscellaneous Edit</option>
					<!--<option value=\"misc2\" ".$select_m2." />Misc Edit Unset</option>-->
					</select>";
			
    	$tpl2->assign("PILIHAN", $a);    		    		    		    		
    	$tpl2->assign("disp_petugas", $this->get_var('type') == 'summary' ? 'none' : '');    		    		    		    		
    	
			$cb_id = $this->get_var('cb_id',1);
			
			if($type=='misc' || $type=='misc1')
				$cbreadonly = ' disabled="disabled" ';
			
			$sql_cb = "SELECT *
								 FROM
									(select '".$base->getLang('Semua Transaksi Kasir')."' as ket, 1 as cb_id union
									 select	'".$base->getLang('Pemasukan Kasir')."' as ket, 2 as cb_id union
									 select	'".$base->getLang('Pengeluaran Kasir')."' as ket, 3 as cb_id union
									 select	'".$base->getLang('Pembayaran Pasien')."' as ket, 4 as cb_id union
									 select	'".$base->getLang('Credit Note')."' as ket, 5 as cb_id union
									 select	'".$base->getLang('Downpayment')."' as ket, 6 as cb_id union
									 select	'".$base->getLang('Pengembalian Downpayment')."' as ket, 7 as cb_id) aa
								 ORDER BY cb_id   ";
		
			$rs_cb = $base->dbquery($sql_cb);
			
			$cmb = $rs_cb->getmenu2('cb_id',$cb_id,false,false,0,'class="textbox" '.$cbreadonly);		
						
		$date = array();
		$this->_fill_dynamic_param($base, $tpl2, $date);
		
		if($is_inp <> '')
			$sqlfilter = " AND is_inpatient = '".$is_inp."'";
		
         if($_SESSION['userdata']->is_admin=='t'){
            $addsql = ""; 
        }else{
    //            $addsql = " AND create_id = ".$_SESSION['userdata']->pid;
        }
        
		#print_r($date);
        // Build select petugas.
        //if($_SESSION['userdata']->is_admin != 't'){
        //    $addsql .= " AND a.create_id = ".$_SESSION['userdata']->pid;
        //}

	$is_clinic = $this->get_var('is_clinic','f');

        if($is_clinic == 't') {

            $sqlfilter .= " AND a.is_piutang = 't' AND (UPPER(a.nama_bebas) LIKE UPPER('%KLINIK%') OR UPPER(a.nama_bebas) LIKE UPPER('%RS%'))";

        }
        
		$sql = "SELECT * FROM(
					SELECT 	DISTINCT a.name_real, a.create_id FROM v_petugas_kasir_kasbun a 
					WHERE	(create_time BETWEEN '".$date['start']."' AND '".$date['end']."') $sqlfilter $addsql
				)x ORDER BY x.name_real";
#echo $sql;
		if($type == 'misc' || $type == 'misc1')
			$sql = "SELECT DISTINCT b.name_real,a.create_id
					FROM   bill_patient_row a LEFT JOIN regpatient c ON a.regpid = c.regpid, person b
					WHERE  a.create_id=b.pid AND
							 a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
							 AND a.bill_id=0 AND a.bpid IS NOT NULL
							 AND (a.create_time BETWEEN '".$date['start']."' AND '".$date['end']."') $sqlfilter $addsql
					";#echo $sql;
		elseif($type == 'misc2')
			$sql = "SELECT DISTINCT b.name_real,a.create_id
					FROM   bill_patient_row a LEFT JOIN regpatient c ON a.regpid = c.regpid, person b
					WHERE  a.create_id=b.pid AND
							 a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
							 AND a.bill_id=0 AND a.bpid IS NOT NULL
							 AND (a.create_time BETWEEN '".$date['start']."' AND '".$date['end']."')
							 AND (a.coaid_cost IS NULL OR a.coaid_charges IS NULL) $sqlfilter $addsql
					";
		#if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>';
		
    $rs = $base->dbquery($sql);
	$rss = $base->dbquery($sql);
        /*$selPetugas = $rs->getMenu2('create_id', $this->get_var('create_id'),false, false, 0, 'class=textbox');
		*/
		
		if($rs->EOF)
		{ 
			$cek_all = "";
			$selPetugas = "".$base->getLang('Tidak ada petugas')."";
		}
		else
		{
			$cek_all = '<input type="checkbox" onclick="cek_all(this);"><strong>'.$base->getLang('Cek/Uncek Semua').'</strong><br>';
		}
		$i = 0;
		while(!$rs->EOF)
		{
			$check = ($_SESSION['userdata']->pid == $rs->fields['create_id']) ? 'checked' : '';
			$br = '';
			//if($i>1 && $i%2==0) $br="<br>";
            if($i>0) $br="<br>";
            $selPetugas .= $br.'<input type="checkbox" id="op_id'.$i.'" name="op_id'.$i.'" value="'.$rs->fields['create_id'].'" '.$check.'>'.$rs->fields['name_real'];
            $rs->movenext();$i++;
		}
        
		// ADDITIONAL. a little confusing..!#@$? 	- dadan - 
		// to get involved doctor
		if($did != '')
		{
			$add_sql_dok = " AND f.did=".$did." "; 
		}
		
		$sql_dok = "SELECT DISTINCT get_doctor_name(a.doctor_id),a.doctor_id
					FROM (
						SELECT 	c.doctor_id, d.pid,d.name_real,a.*, 0 as cashdp,0 as creditdp
						FROM	vbill_patient_payment_sum a,bill_patient b,regpatient c, person d,list_dokter e LEFT JOIN doctor_dept f ON e.empid=f.empid 
						WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid  and c.doctor_id=e.pid {$add_sql_dok}
					UNION ALL
						SELECT 	null as doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date
								,0 as cash,0 as credit,0 as debet,0 as bcacard 
								,0 as insurance,0 as company,0 as downpayment
								,0 AS transfer, 0 AS piutang_karyawan 
								,a.create_id
								,CASE WHEN cc_id is null THEN amount ELSE 0 END as cashdp
								,CASE WHEN cc_id is not null THEN amount ELSE 0 END as creditdp
						FROM bill_patient_deposit a,person d
						WHERE a.pid=d.pid
					)a
					WHERE date(pay_date) BETWEEN '".$date['start']."' AND '".$date['end']."'
					"; #echo $sql_dok;
		$doc_id = $this->get_var('doc_id');
		$rs_dok = $base->dbQuery($sql_dok);
		$cb_dok = $rs_dok->GetMenu2('doc_id',$doc_id,true,false,0, $selectAttr='class="textbox"');

    //$sqp = "select name_formal, did from department  order by name_formal";
    $sqp = "select name_formal, did from department WHERE is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE  order by name_formal"; //by icep 240412
    $rp = $base->dbQuery($sqp);
    //$did = $this->get_var('did');
    $vp = $rp->getMenu2('did', $did, true, false, 0, 'class="textbox" onchange="frm.submit();"');
		
    $tpl2->assign(array(
						'Type'      		=> $base->getLang('Tipe'),
						'SPETUGAS'      => $selPetugas,
						'CBOFILTER'			=> $cmb,
						'ONLOAD'				=> $onload,
						'JUM_OP'				=> @intval($rss->recordcount()),
						'CEK_ALL'				=> $cek_all,
						'CHKIN'				=> ($is_inp == 't') ? 'checked' : '',
						'CHKOUT'				=> ($is_inp == 'f') ? 'checked' : '',
						'CHKALL'				=> ($is_inp == '') ? 'checked' : '',
						'VDOKPRAK'			=> $cb_dok,
						'VP'        		=> $vp,
						'LIST_TRANSAKSI_PEMBAYARAN_PASIEN'=>$base->getlang('LIST TRANSAKSI PEMBAYARAN PASIEN'),
						'Dari'						=>$base->getlang('Dari'),
						'Perioda_Tanggal'	=>$base->getlang('Periode'),
						'Sampai'					=>$base->getlang('Sampai'),
						'Jam'							=>$base->getlang('Jam'),
						'Poli'						=>$base->getlang('Poli'),
						'Dokter_Praktek'	=>$base->getlang('Dokter Praktek'),
						'Perawatan'				=>$base->getlang('Perawatan'),
						'Inap'						=>$base->getlang('Rawat Inap'),
						'Jalan'						=>$base->getlang('rawat Jalan'),
						'Inap/Jalan'			=>$base->getlang('RJ/RI'),
						'Petugas_Kasir'		=>$base->getlang('Petugas Kasir'),
						'Lihat_Petugas'		=>$base->getlang('Lihat Petugas'),
						'Lihat'						=>$base->getlang('View'),
						'CMBPENJAMIN' => $cbpenjamin,
						'Harap_memilih_petugas_kasir'=>$base->getLang('harap memilih petugas kasir'),
						//add cv
                        'SELSHIFT0'     => ($shift=='0')? 'selected=""' : '',
                        'SELSHIFT1'     => ($shift=='1')? 'selected=""' : '',
                        'SELSHIFT2'     => ($shift=='2')? 'selected=""' : '',
                        'SELSHIFT3'     => ($shift=='3')? 'selected=""' : '',
                        'SELSHIFT4'     => ($shift=='4')? 'selected=""' : '',
                        'DISABLEHI'     => ($shift=='0')? '' : 'style="display:none;"',
						'SID'       			=> MYSID,

			'Klinik'            => $base->getLang('Klinik'),
                        'Pembayaran Klinik'  => $base->getLang('Pembayaran Klinik'),
                        'Semua Pembayaran'  => $base->getLang('Semua Pembayaran'),
                        'c_is_clinic_t' => $this->get_var('is_clinic','f')=='t'?'checked':'',
                        'c_is_clinic_f' => $this->get_var('is_clinic','f')=='f'?'checked':'',
        ));
		
        //result
        $tpl->assign('ANY', $tpl2, 'template');

        if ($tpl3) {
            $tpl->parseConcat('ANY');
            $tpl->Assign('ANY',$tpl3,'template');
            $tpl->parseConcat('ANY');
        }
	

        $this->tpl = $tpl;
    }

    // }}}

    // {{{ sub_list_transaksi_all()

    /**
     * Menampilkan daftar semua uang yang masuk kasir.
     *
     * @param object $base An instance of Base object.
     *
     * @return object Template object
     * @access public
     * @see _get_date_param()
     */
    function &sub_list_transaksi_all(&$base)/*{{{*/
    {
        $isPrintable = (bool) $this->get_var('printable', 0);
		
        $tplFile = 'kasir_list_transaksi_all.html';
        if ($isPrintable) {
			return $this->sub_list_transaksi_all_print($base);
            $tplFile = 'kasir_list_transaksi_all_print.html';
        }

        $tpl = $base->_get_tpl($tplFile);
        $tpl->defineDynamicBlock(array('row'));

        $dt = $this->_get_date_param();
        $dp  = new dateparse;

        $addsql = "";
        $create_id = (int) $this->get_var('create_id',0);
        if ($create_id != '') {
            $addsql = ' AND a.create_id = ' . $create_id;
        }

        $sqlsum = 'SELECT ' .
                    'SUM(a.amount) ' .
                  'FROM v_cash_kasir a ' .
                  'WHERE ' .
                    'date(a.pay_date) >= \'' . $dt['start'] . '\' AND ' .
                    'date(a.pay_date) <= \'' . $dt['end'] . '\' ' .
                    $addsql;
        $allsum = $base->dbGetOne($sqlsum);

        $sql = 'SELECT * FROM ' .
                 '(SELECT ' .
                    'a.create_id, a.pay_date, a.amount, a.gmtid, a.bpid, ' .
                    '0 AS pid, a.pay_type, ' .
                    'get_nomor_kwitansi(a.bpid, a.pay_date ) AS bpayid, ' .
                    'c.regpid, c.reg_date, c.is_discharged, c.discharge_date, (CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END) as name_real, ' .
                    '(SELECT myconcats(e.name_real, e.name_marga) ' .
                     'FROM person e WHERE e.pid=a.create_id) AS namap ' .
                  'FROM bill_patient_payment a,bill_patient b,regpatient c,person d ' .
                  'WHERE (a.bpid=b.bpid AND b.regpid=c.regpid AND c.pid=d.pid AND b.is_apotik=\'f\')) a ' .
               'WHERE ' .
                 'date(a.pay_date) >= \'' . $dt['start'] . '\' AND ' .
                 'date(a.pay_date) <= \'' . $dt['end'] . '\' ' .
                 $addsql . ' '.
               'ORDER BY a.regpid,a.pay_date';//echo $sql;

        if ($isPrintable) {
            $rs = $base->dbQuery($sql);
        } else {
            // Build navigation links.
            $navbar = new TeraNavbar($base);
            $rs = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $navbar->getlinks("all", "on");
            if (is_array($links)) {
                $tpl->assign('PREVNEXT', implode('&nbsp;&nbsp;', $links));
            } else {
                $tpl->assign('PREVNEXT', '');
            }

            if ($rs->EOF) {
                $tpl->assign('row', '');
            }
        }

        $subtot = 0;
        $totCash = $totCC = $totIns = $totComp = $totDepo = 0;
        $i = 0;
        while ($row = $rs->fetchRow()) {
            $vAmtCash = $vAmtCC = $vAmtIns = $vAmtComp = $vAmtDepo = '';
            switch ($row['pay_type']) {
                case 1: // cash.
                    $vAmtCash = Modules::format_money($base, $row['amount']);
                    $totCash += $row['amount'];
                    break;
                case 2: // creditcard.
                    $vAmtCC = Modules::format_money($base, $row['amount']);
                    $totCC += $row['amount'];
                    break;
                case 3: // asuransi.
                    $vAmtIns = Modules::format_money($base, $row['amount']);
                    $totIns += $row['amount'];
                    break;
                case 4: // company. (USELESS)
                    $vAmtComp = Modules::format_money($base, $row['amount']);
                    $totComp += $row['amount'];
                    break;
                case 5: // uang muka.
                    $vAmtDepo = Modules::format_money($base, $row['amount']);
                    $totDepo += $row['amount'];
                    break;
            }

            $adds = '';
            if ($row['bpid'] == 0) {
                $adds = 'DP';
            }


            if ($isPrintable) {
                $bgcolor = $i % 2 ?  '#F0F0F0' : '#FFFFFF';
            }

            if ($row['is_discharged'] == 'f') {
                $bgcolor = '#FFFFCC';
            }


            $tpl->assignDynamic('row', array(
                'V_BGCOLOR'     => $bgcolor,
                'VNO'           => $adds . $this->get_kwitansi_id($row['bpayid']),
                'VTGL'          => $dp->dbtstamp2stringlong($row['pay_date']),
                'VPASIEN'       => $row['name_real'],
                'VREGPID'       => $this->get_admit_id($row['regpid']),
                'V_AMT_CASH'    => $vAmtCash,
                'V_AMT_INS'     => $vAmtIns,
                'V_AMT_CC'      => $vAmtCC,
                'V_AMT_DP'      => $vAmtDepo,
                'V_AMT_COMP'    => $vAmtComp,
                'VMSK'          => $dp->dbtstamp2string($row['reg_date']),
                'VKRL'          => $dp->dbtstamp2string($row['discharge_date'])
            ));

            $tpl->parseConcatDynamic('row');
            $subtot += (float) $row['amount'];
            $i++;
        }

        $casher = '<i>'.$base->getLang('SEMUA').'</i>';
        if ($this->get_var('create_id', 0) != 0) {
            $casher = $base->dbGetOne('SELECT name_real '.
                                      'FROM v_petugas_kasir ' .
                                      'WHERE create_id = ' . $this->get_var('create_id'));
        }

        if ($isPrintable) {
            $allsum = $subtot;
        }

        $tpl->Assign(array(
            'V_D'           => $dt['d'],
            'V_M'           => $dt['m'],
            'V_Y'           => $dt['y'],
            'V_D2'          => $dt['d2'],
            'V_M2'          => $dt['m2'],
            'V_Y2'          => $dt['y2'],
            'V_TIPE'        => $this->get_var('tipe', 1),
            'V_CREATE_ID'   => $this->get_var('create_id', 0),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'SID'           => MYSID,
            'LST_TITLE'     => $base->getLang('Daftar Semua Transaksi Masuk di Kasir'),
            'TGL1'          => $dp->isodate2string($dt['start']),
            'TGL2'          => $dp->isodate2string($dt['end']),
            'V_CASHER'      => $casher,
            'V_TOT_CASH'    => Modules::format_money($base, $totCash),
            'V_TOT_INS'     => Modules::format_money($base, $totIns),
            'V_TOT_CC'      => Modules::format_money($base, $totCC),
            'V_TOT_DP'      => Modules::format_money($base, $totDepo),
            'V_TOT_COMP'    => Modules::format_money($base, $totComp),
            'VSUBTOTAL'     => Modules::format_money($base, $subtot),
            'VTOTAL'        => Modules::format_money($base, $allsum),
        ));

        $this->tpl =& $tpl;
        return $tpl;
    }

	/*
	 * list_transaksi_all_print
	 * @ddn  
	 * @38_mar_2005
	 */
	function sub_list_transaksi_all_print($base) /*{{{*/
	{
		//$base->db->debug=true;
//		if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		set_time_limit(0); 

		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

		$is_excel = $this->get_var('is_excel');
		$print    = $this->get_var('print');
		
		$type = $this->get_var('type');
		$shift = $this->get_var('shift');//cv
	
		$penjamin = $this->get_var('penjamin');	
		if($type=='misc' || $type=='misc1' || $type=='misc2' )
			return $this->sub_list_transaksi_misc_print($base);

		return $this->sub_list_transaksi_kasir_new($base);
		
		if($is_excel == 1) 
		  { 
		   header('content-type: application/vnd.ms-excel');
		   header('Content-Disposition: attachment; filename=cashier_transaksi_all.xls');
		  // $tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
		  $otoritas_cash = $base->dbgetone("SELECT 'ada' FROM auth WHERE autgid = 7 AND pid =".$_SESSION['userdata']->pid);
			if($otoritas_cash == 'ada'){
				$showcash = '';
				$colspan = '4';
				$colspan1 = '5';
				if($this->get_var('view_cash')=='t'){
					$tpl = $base->_get_tpl('kasir_list_transaksi_all_print_cash.html');
				}else {
					$tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
				}
			}else{
				$showcash = 'none';
				$colspan = '3';
				$colspan1 = '7';
				$tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
			}
		  }elseif($print ==1){
        	$tpl = $base->_get_tpl('kasir_list_transaksi_all_print_new.html');	
				}else{
    		$tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
        }
	
		//check show kolom cash muncul atau tidaknya
		$otoritas_cash = $base->dbgetone("SELECT 'ada' FROM auth WHERE autgid = 7 AND pid =".$_SESSION['userdata']->pid);
		$otoritas_cash = 'ada';
		if($otoritas_cash == 'ada'){
			$showcash = '';
			$colspan = '7';
			if($is_excel == 1) 
			$colspan1 = '8';
			else
			$colspan1 = '7';
			if($this->get_var('view_cash')=='t'){
				$tpl = $base->_get_tpl('kasir_list_transaksi_all_print_cash.html');
			}else {
				$tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
			}
		}else{
			$showcash = 'none';
			$colspan = '3';
			$colspan1 = '4';
		}
			
        $tpl->defineDynamicBlock(array('row'));
		#print_r($this->P);
		
    	$did = $this->get_var('did');
    	echo "xxx : ".$did;
		$doc_id = $this->get_var('doc_id');
		$is_inp = $this->get_var('is_inp');
		
		//echo $is_inp;
		
		$cb_id = $this->get_var('cb_id',1);
		#print_r($this->Q);
        $dt = $this->_get_date_param();//var_dump($dt);
        $dp  = new dateparse;

		$op_id = $this->get_var('op_id');
		if(!empty($op_id))
		{
			$sqladd = " AND create_id IN(".$op_id.")";
			$sql_op = "SELECT name_real FROM person WHERE pid IN(".$op_id.")";
			$rs_op = $base->dbQuery($sql_op);
			while(!$rs_op->EOF)
			{
				if($mulai) $koma = ", ";
				$ops .= $koma.$rs_op->fields['name_real'];
				$rs_op->movenext();
				$mulai = true;
			}			
		}
		//check show kolom cash muncul atau tidaknya
		/*$otoritas_cash = $base->dbgetone("SELECT 'ada' FROM auth WHERE autgid = 7 AND pid =".$_SESSION['userdata']->pid);
		if($otoritas_cash == 'ada'){
			$showcash = '';
			$colspan = '8';
		}else{
			$showcash = 'none';
			$colspan = '7';
		}*/

$d = $this->get_var('d');
$m = $this->get_var('m');
$y = $this->get_var('y');
$d2 = $this->get_var('d2');
$m2 = $this->get_var('m2');
$y2 = $this->get_var('y2');
$h = $this->get_var('h');
$i = $this->get_var('i');
$h2 = $this->get_var('h2');
$i2 = $this->get_var('i2');

if($shift=='0'){
	$dt['start'] = $y.'-'.$m.'-'.$d.' '.$h.':'.$i.':00';
	$dt['end'] = $y2.'-'.$m2.'-'.$d2.' '.$h2.':'.$i2.':59';
}else{
	//if($shift=='4'){
		$dt['start'] = $dt['start'];
	        $dt['end'] = $dt['end'];
	//}else{
	//	$dt['start'] = $dt['start'].':00';
	//	$dt['end'] = $dt['end'].':59';
	//}
}
//die($dt['end']);


/*
if($penjamin!=''){

            if($penjamin=='-1'){

                $filter_penjamin = " AND c.ifirm_id IS NULL";

            }else{

                $filter_penjamin = " AND c.ifirm_id = '".$penjamin."'";

            }

        }

 if($penjamin!=''){

            if($penjamin=='-1'){

                $filter_penjamin = " AND c.ifirm_id IS NULL";
                $filter_penjamin2 = " AND d.ifirm_id IS NULL";
            }else{

             //   $filter_penjamin = " AND c.ifirm_id = '".$penjamin."'";
                $filter_penjamin = " AND c.ifirm_id IS NOT NULL";
                $filter_penjamin2 = " AND d.ifirm_id IS NOT NULL";
            }

        }
*/       
        $add_query = "";
		if($is_inp != '')
			$sql_inp = " AND c.is_inpatient='".$is_inp."'";

    	if($did!=''){
    		echo "sdfghjkl";
      		$filter_poly = " AND c.current_dept_nr='".$did."'";
    	}


		if($doc_id!='')
			$filter_dok = " AND (c.doctor_id='".$doc_id."')";
     															 
			if($cb_id == 1)				// all
					 $sql_cbid = "";
			elseif($cb_id == 2)		// masuk
					 $sql_cbid = " AND cbid IN (1,2) ";
			elseif($cb_id == 3)		// keluar
					 $sql_cbid = " AND cbid IN (3,4,5) ";
			elseif($cb_id == 4)		//	pasien
					 $sql_cbid = " AND cbid = 1 ";
			elseif($cb_id == 5)		// CN
					 $sql_cbid = " AND cbid = 5 ";
			elseif($cb_id == 6)		// DP
					 $sql_cbid = " AND cbid = 2 ";
			elseif($cb_id == 7)		// REFUND DP
					 $sql_cbid = " AND cbid IN (3,4) ";

			if($penjamin!=''){
            
                if($penjamin=='0'){
                    $add_query = " LEFT JOIN bill_patient_payment f ON (a.bpayid = f.bpayid) ";
                    $filter_penjamin1 = " AND (c.ifirm_id IS NULL OR f.pay_type IN (1,3))";
                    $filter_penjamin3 = " AND c.ifirm_id IS NULL ";
                    $filter_penjamin2 = " AND d.ifirm_id IS NULL";

                     

                }else{
				 
					$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
					if($penjamin=='1'){ //JKN / BPJS
						$penjaminBPJS1 = " AND c.ifirm_id = $ifirm_bpjs";
						$penjaminBPJS2 = " AND c.ifirm_id = $ifirm_bpjs";
						$penjaminBPJS3 = " AND d.ifirm_id = $ifirm_bpjs";
					} else {
						$penjaminBPJS1 = " AND c.ifirm_id != $ifirm_bpjs";
						$penjaminBPJS2 = " AND c.ifirm_id != $ifirm_bpjs";
						$penjaminBPJS3 = " AND d.ifirm_id != $ifirm_bpjs";
					}
				 
					//   $filter_penjamin = " AND c.ifirm_id = '".$penjamin."'";
                    $filter_penjamin1 = " AND c.ifirm_id IS NOT NULL $penjaminBPJS1";
                    $filter_penjamin3 = " AND c.ifirm_id IS NOT NULL $penjaminBPJS2";
                    $filter_penjamin2 = " AND d.ifirm_id IS NOT NULL $penjaminBPJS3";
if($penjamin=='1'){ //JKN / BPJS
                    $sql_cbid = " AND cbid NOT IN (2,3,4,5) ";
}else{
                    $sql_cbid = " AND cbid NOT IN (1,2,3,4,5) ";

}
                }

            }
		$view_cn = $this->get_var('view_cn','f');
            $addsqlcn = $addsqlcn2 = "";
            if($view_cn!='t'){
                $addsqlcn = " AND COALESCE((SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid),'') <>'FROM_CN'
                              AND COALESCE((SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid),'') <>'RETUR_PAYMENT'";
                $addsqlcn1 = " and 1=2 ";
            }

	    $is_clinic = $this->get_var('is_clinic', 'f');

            if($is_clinic=='t')

                $sqladd .= " AND a.is_piutang='t' AND (UPPER(a.nama_bebas) LIKE UPPER('%KLINIK%') OR UPPER(a.nama_bebas) LIKE UPPER('%RS%'))";
		  		
			$sql = "SELECT *
							FROM (
											SELECT 1 as cbid,	c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
													CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
													,a.*
													,FALSE AS is_dp_in
															,FALSE AS is_dp_out
													,FALSE AS is_cn
													,(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND pay_type=2) AS cc_num
													, NULL AS cc_status
													, NULL AS assurance_id
                          , 0 as dptransfer
													,(SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid) as reff
						, (case when a.piutang_karyawan > 0 then true else false end) as is_piutang
                                                    , c.nama_bebas
											FROM	vbill_patient_payment_sum a
                                                     $add_query
                                                    ,bill_patient b,regpatient c, person d
											WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
													$addsqlcn
													$sql_inp
													$filter_dok
													$filter_poly
													".$filter_penjamin1."
										UNION ALL

	
										SELECT 2 as cbid,	NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date 													
													,CASE WHEN pay_type = 1 THEN amount ELSE 0 END as cash                                                    
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END as credit
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END as debet
                                                    ,CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END as bcacard
													,0 as insurance,0 as company,0 as downpayment
													,0 AS transfer, 0 as piutang_karyawan 
													,a.create_id
													,TRUE AS is_dp_in
													,FALSE AS is_dp_out
													,FALSE AS is_cn
													,a.cc_number AS cc_num
													, a.cc_status 
													, a.cc_id as assurance_id
													,CASE WHEN pay_type = 3 THEN amount ELSE 0 END as dptransfer
													,NULL as reff
													, false as is_piutang, NULL as nama_bebas
											FROM bill_patient_deposit a,person d
											WHERE a.pid=d.pid 
										UNION ALL
											SELECT 3 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
														NULL as bpayid,a.payback_date as pay_date
													,(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
																			,0 as credit
																			,0 as debet
																			,0 as bcacard
													,0 as insurance,0 as company,0 as downpayment
													,0 AS transfer, 0 as piutang_karyawan 
													,a.create_id
													,FALSE AS is_dp_in
													,TRUE AS is_dp_out
													,FALSE AS is_cn
													,'' AS cc_num
													, NULL as cc_status
													, NULL as assurance_id
                          , (CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as dptransfer
													,NULL as reff
													, false as is_piutang, NULL as nama_bebas
											FROM bill_patient_payback a,person d
											WHERE a.pid=d.pid AND a.bpayid IS NULL $addsqlcn1
										UNION ALL
											SELECT 4 as cbid, NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,
															NULL as bpayid,a.payback_date as pay_date
															,0 as cash
															, (CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as credit 
															, (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as debet 
															, (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as bcacard 
															,0 as insurance,0 as company,0 as downpayment
															,0 AS transfer, 0 as piutang_karyawan 
															,a.create_id
															,FALSE AS is_dp_in
															,TRUE AS is_dp_out
															,FALSE AS is_cn
															,e.cc_number AS cc_num
															, e.cc_status_done
															, e.assurance_id
                          , 0 as dptransfer
															,NULL as reff
															, false as is_piutang, NULL as nama_bebas
											FROM bill_patient_payback a,person d,bill_patient_payment e
											WHERE a.pid=d.pid
														AND a.bpayid IS NOT NULL
														AND a.bpayid=e.bpayid $addsqlcn1
										UNION ALL
											SELECT 5 as cbid,NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,e.name_real,a.cbiid AS bpdid,NULL as bpayid,a.cbidate as pay_date
													 ,(CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
													 ,(CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
													 , 0 as debet 
													 , 0 as bcacard 
													 ,0 AS transfer
													 ,0 as insurance,0 as company,0 as downpayment, 0 as piutang_karyawan 
													 ,a.create_id
													 ,FALSE AS is_dp_in
													 ,FALSE AS is_dp_out
													 ,TRUE AS is_cn
													,'' AS cc_num
													, NULL as cc_status
													, NULL as assurance_id
                          , 0 as dptransfer
													,NULL as reff
													, false as is_piutang, NULL as nama_bebas
											FROM   cashbank_inout a,
													 cashbank_inoutdetail b , bill_patient c, regpatient d, person e
											WHERE  a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
													 AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid
													 AND a.is_closed='t' ".$filter_penjamin2." $addsqlcn1 
													 ".$filter_poly2."
										UNION ALL
                                            SELECT 6 as cbid,c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real, b.bpid AS bpdid,NULL as bpayid,b.bill_date as pay_date
                                                     ,0 as cash
                                                     ,0 as credit
                                                     , 0 as debet 
                                                     , 0 as bcacard                                                      
                                                     ,b.total_discount as insurance
                                                     ,0 as company
																										 ,0 as downpayment
																										 ,0 AS transfer
																										 ,0 as piutang_karyawan 
                                                     ,b.create_id
                                                     ,FALSE AS is_dp_in
                                                     ,FALSE AS is_dp_out
                                                     ,FALSE AS is_cn
                                                    ,'' AS cc_num
                                                    , NULL as cc_status
                                                    , NULL as assurance_id
                          , 0 as dptransfer
						    ,NULL as reff
							, false as is_piutang, NULL as nama_bebas
											FROM	bill_patient b,regpatient c, person d
											WHERE   c.regpid=b.regpid and d.pid=c.pid and b.total_discount > 0 
										".$filter_penjamin3." )a
							WHERE pay_date between '".$dt['start']."' and '".$dt['end']."' 
										$sqladd 
										$sql_cbid
										".$filter_poly."
							ORDER BY pay_date";	
							
			
#				if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql.'</pre>';
			// THIS SQL is to get the total of the entire query -------------------------------------------------
				$sql_all = "SELECT 	SUM(cash) as sum_cash ,SUM(credit) as sum_credit , SUM(debet) as sum_debet, SUM(bcacard) as sum_bcacard
									,SUM(insurance) as sum_insurance 
									,SUM(company) as sum_company ,SUM(downpayment) as sum_downpayment
									,SUM(transfer) as sum_transfer, SUM(piutang_karyawan) as sum_piutang_karyawan  
									--,SUM(cashdp) as sum_cashdp ,SUM(creditdp) as sum_creditdp
									, SUM(dptransfer) as sum_dptransfer
							FROM 	(".$sql.") t
									"; #echo $sql_all;
				$rs_all = $base->dbQuery($sql_all);
				$all_cash 	= $rs_all->fields['sum_cash'];
				$all_cc 	= $rs_all->fields['sum_credit'];
				$all_db 	= $rs_all->fields['sum_debet'];
				$all_bca 	= $rs_all->fields['sum_bcacard'];
				$all_ins 	= $rs_all->fields['sum_insurance'];
				$all_dptrans 	= $rs_all->fields['sum_dptransfer'];
				$all_comp 	= $rs_all->fields['sum_company'];
				$all_dp 	= $rs_all->fields['sum_downpayment'];
				$all_trans 	= $rs_all->fields['sum_transfer'];
				$all_piu 	= $rs_all->fields['sum_piutang_karyawan'];
				#$all_cashdp = $rs_all->fields['sum_cashdp'];
				#$all_ccdp 	= $rs_all->fields['sum_creditdp'];
				#$overall 	= $all_cash + $all_cc + $all_ins + $all_comp + $all_dp + $all_trans + $all_cashdp + $all_ccdp;
				$overall 	= $all_cash + $all_cc + $all_db + $all_bca + $all_ins + $all_dptrans + $all_comp + $all_dp + $all_trans + $all_piu;
				$overalltanpadaridp = $all_cash + $all_cc + $all_db + $all_bca + $all_ins + $all_dptrans + $all_comp + $all_trans + $all_piu;
			// --------------------------------------------------------------------------------------------------
		
		// echo '<pre>'.$sql.'</pre>';
        $start = 1;
		if($is_excel==1){
			$rs = $base->dbQuery($sql);
		}elseif($print==1){ 
			$rs = $base->dbQuery($sql);
		}else{					
				#$rs = $base->dbQuery($sql);
				$p = new TeraNavbar($base);
		               //------------------------------------------
		               //Penyesuaian request kasir, agar paging lebih mudah (antio)
		               //$maxnum = 30;
		               $maxnum = 5000;
		               //------------------------------------------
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
	  }
	  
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
			$cash 	= ($rs->fields['cash']!=0)? ($is_excel == 1) ? $rs->fields['cash'] : $this->format_money($base,$rs->fields['cash']):'';
			$cc 	= ($rs->fields['credit']!=0)? ($is_excel == 1) ? $rs->fields['credit'] : $this->format_money($base,$rs->fields['credit']):'';
			$db 	= ($rs->fields['debet']!=0)? ($is_excel == 1) ? $rs->fields['debet'] : $this->format_money($base,$rs->fields['debet']):'';
			$bca 	= ($rs->fields['bcacard']!=0)? ($is_excel == 1) ? $rs->fields['bcacard'] : $this->format_money($base,$rs->fields['bcacard']):'';

 if($penjamin !='0'){
			$ins 	= ($rs->fields['insurance']!=0)? ($is_excel == 1) ? $rs->fields['insurance'] : $this->format_money($base,$rs->fields['insurance']):'';
 }else{
		$ins = 0;
	}
			$dptrans 	= ($rs->fields['dptransfer']!=0)? ($is_excel == 1) ? $rs->fields['dptransfer'] : $this->format_money($base,$rs->fields['dptransfer']):'';
			$comp 	= ($rs->fields['company']!=0)? ($is_excel == 1) ? $rs->fields['company'] : $this->format_money($base,$rs->fields['company']):'';
			$dpay 	= ($rs->fields['downpayment']!=0)? ($is_excel == 1) ? $rs->fields['downpayment'] : $this->format_money($base,$rs->fields['downpayment']):'';
			$trans 	= ($rs->fields['transfer']!=0)? ($is_excel == 1) ? $rs->fields['transfer'] : $this->format_money($base,$rs->fields['transfer']):'';
			$piutang_karyawan 	= ($rs->fields['piutang_karyawan']!=0)? ($is_excel == 1) ? $rs->fields['piutang_karyawan'] : $this->format_money($base,$rs->fields['piutang_karyawan']):'';
			
			#$cashdp = ($rs->fields['cashdp']!=0)?$this->format_money($base,$rs->fields['cashdp']):'';
			#$ccdp 	= ($rs->fields['creditdp']!=0)?$this->format_money($base,$rs->fields['creditdp']):'';
			
			$tot_cash 	+= $rs->fields['cash'];
			$tot_cc		+= $rs->fields['credit'];
			$tot_db		+= $rs->fields['debet'];
			$tot_bca		+= $rs->fields['bcacard'];
 if($penjamin !='0'){

			$tot_ins 	+= $rs->fields['insurance'];
} else{
		$tot_ins = 0;
}		
			$tot_dptrans 	+= $rs->fields['dptransfer'];
			$tot_comp 	+= $rs->fields['company'];
			$tot_dp 	+= $rs->fields['downpayment'];
			$tot_trans 	+= $rs->fields['transfer'];
			$tot_piu 	+= $rs->fields['piutang_karyawan'];
		

			#$tot_cashdp += $rs->fields['cashdp'];
			#$tot_ccdp 	+= $rs->fields['creditdp'];
						
			if($x > 15)
			{
				//$pbreak = '<p class="pbreak">&nbsp;</p> ';
				$x = 1;
			}
			else
			{
				$pbreak = '';
				$x++;
			}
			
			$bgcolor = ($i%2==1)?'#F0F0F0':'#FFFFFF';
			
			if($rs->fields['is_dp_in']=='t')
			{
				$ket = 'Downpayment';
				$noid = "DP".$this->get_kwitansi_id($rs->fields['bpid']);
			}
			elseif($rs->fields['is_dp_out']=='t')
			{
				$ket = 'Refund Downpayment';
				$noid = $this->get_kwitansi_id($rs->fields['bpid']);
				#$noid = '--';
			}
			elseif($rs->fields['is_cn']=='t')
			{
				$ket = 'Credit Note';
				$noid = "CN".$this->add_zero($rs->fields['bpid'],6);
			}
			else
			{
				$ket = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
				$ket .= "<br/>".$this->_get_dept_name($base,$rs->fields['current_dept_nr'],true);
				$noid = $this->get_patient_bill_no($base, $rs->fields['bpid']);				
			}	
			
			/*$cc_status = $rs->fields['cc_status'];
			#if($_SESSION['userdata']->pid == 2) echo '"'.$rs->fields['cc_status'] . '" :: ' . $this->get_medical_record_id($rs->fields['pid']) . ' :: ' . $rs->fields['name_real'] . '<hr>';
			$ket_cc_status = "";							
			if($rs->fields['cc_status']=='1')
				$ket_cc_status = '(Credit)';
			elseif($rs->fields['cc_status']=='2') 
				$ket_cc_status = '(Debet)';
			elseif($rs->fields['cc_status']=='3') 
				$ket_cc_status = '(BCA CARD)';				
			
			
			$origin = "";
			if($rs->fields['assurance_id']) $origin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = " . $rs->fields['assurance_id']);*/
			
			$ket_cc_status = "";		
			if($rs->fields['cbid'] == 2) { # deposit
				$sql_ccStatus = "SELECT aa.cc_status FROM bill_patient_deposit aa WHERE aa.bpdid=".$rs->fields['bpid']."";
				$rs_ccStatus = $base->dbQuery($sql_ccStatus);
				if(!$rs_ccStatus->EOF)	while(!$rs_ccStatus->EOF) {
					if($rs_ccStatus->fields['cc_status']=='1')
						$ket_cc_status .= '(Credit), ';
					elseif($rs_ccStatus->fields['cc_status']=='2') 
						$ket_cc_status .= '(Debet),';
					elseif($rs_ccStatus->fields['cc_status']=='3') 
						$ket_cc_status .= '(BCA CARD), ';	
					
					$rs_ccStatus->moveNext();
				}
			} else {
				$sql_ccStatus = "SELECT aa.cc_status_done as cc_status FROM bill_patient_payment aa WHERE aa.bpid=".$rs->fields['bpid']." AND pay_type=2";
				#if($_SESSION['userdata']->pid == 2 && $noid == 'DP00000359') echo 	$sql_ccStatus . '<br>';
				$rs_ccStatus = $base->dbQuery($sql_ccStatus);
				if(!$rs_ccStatus->EOF)	while(!$rs_ccStatus->EOF) {
					if($rs_ccStatus->fields['cc_status']=='1')
						$ket_cc_status .= '(Credit), ';
					elseif($rs_ccStatus->fields['cc_status']=='2') 
						$ket_cc_status .= '(Debet),';
					elseif($rs_ccStatus->fields['cc_status']=='3') 
						$ket_cc_status .= '(BCA CARD), ';	
					
					$rs_ccStatus->moveNext();
				}
			}

			$origin = "";
			$sqlAssurance = "SELECT aa.assurance_id FROM bill_patient_payment aa WHERE aa.bpid=".$rs->fields['bpid']." AND pay_type=2";
			$rsAssurance = $base->dbQuery($sqlAssurance);
			if(!$rsAssurance->EOF)	while(!$rsAssurance->EOF) {
				if($rsAssurance->fields['assurance_id']) $origin .= $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = " . $rsAssurance->fields['assurance_id']) . ', ';
				$rsAssurance->moveNext();
			}
			
			/*if($piutang_karyawan && $rs->fields['bpayid']) {
				$sqDescPiu = "SELECT description FROM bill_patient_payment WHERE bpayid = " . $rs->fields['bpayid'];
				$ketDescPiu = $base->dbGetOne($sqDescPiu);
				$ketDescPiu = '<br>an. '.substr($ketDescPiu, -(strlen($ketDescPiu)-13));
				$ket .= $ketDescPiu;
			}*/
			
			$ketcc = $kett = $ketpk = "";
			switch($rs->fields['cbid']) {
					case 1	: # halaman pembayaran									
									if($rs->fields['credit'] > 0) { # Credit Card: Credit
										$sqkcc = "SELECT a.cc_number, 
																		(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) as origin,
																		a.cc_status_done as cc_status, a.auth_num, a.batch_num	
															FROM bill_patient_payment a 
															WHERE a.bpid=".$rs->fields['bpid']." AND a.pay_type=2 AND a.cc_status_done = '1' --AND a.amount = " . $rs->fields['credit'];										
										$rskcc = $base->dbQuery($sqkcc);
										if(!$rskcc->EOF)	while(!$rskcc->EOF) {
											$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
											$ketcc .= $rskcc->fields['origin'] . '<br>(Credit: '.$cc_number.') ';
											$rskcc->moveNext();
										}										
									} elseif($rs->fields['debet'] > 0) { # Credit Card: Credit										
										$sqkcc = "SELECT a.cc_number, 
																		(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) as origin,
																		a.cc_status_done as cc_status, a.auth_num, a.batch_num	
															FROM bill_patient_payment a 
															WHERE a.bpid=".$rs->fields['bpid']." AND a.pay_type=2 AND a.cc_status_done = '2' AND a.amount = " . $rs->fields['debet'];										
										$rskcc = $base->dbQuery($sqkcc);
										if(!$rskcc->EOF)	while(!$rskcc->EOF) {
											$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
											$ketcc .= $rskcc->fields['origin'] . '<br>(Debet: '.$cc_number.')';
											$rskcc->moveNext();
										}
									} elseif($rs->fields['bcacard'] > 0) { # Credit Card: Credit										
										$sqkcc = "SELECT a.cc_number, 
																		(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) as origin,
																		a.cc_status_done as cc_status, a.auth_num, a.batch_num	
															FROM bill_patient_payment a 
															WHERE a.bpid=".$rs->fields['bpid']." AND a.pay_type=2 AND a.cc_status_done = '3' AND a.amount = " . $rs->fields['bcacard'];																				
										$rskcc = $base->dbQuery($sqkcc);
										if(!$rskcc->EOF)	while(!$rskcc->EOF) {
											$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
											$ketcc .= $rskcc->fields['origin'] . '<br>(BCA CARD: '.$cc_number.')';
											$rskcc->moveNext();
										}
									} # end credit card
									
									if($rs->fields['transfer'] > 0) { # Transfer 
											$sqkt = "SELECT a.cc_number, 
																		(SELECT COALESCE(b.coacode, '') || ' - ' || COALESCE(b.coaname, '') FROM gl_coa b WHERE b.coaid = a.coaid) as to,
																		a.reference as an
															FROM bill_patient_payment a 
															WHERE a.bpid=".$rs->fields['bpid']." AND a.pay_type=7 AND a.amount = " . $rs->fields['transfer'];																										
										$rskt = $base->dbQuery($sqkt);
										if(!$rskt->EOF)	while(!$rskt->EOF) {
											$kett .= $rskt->fields['to'] . ' (an: '.$rskt->fields['an'].')';
											$rskt->moveNext();
										}
									}	 # end Transfer
									
									if($rs->fields['piutang_karyawan'] > 0) { # Piutang Karyawan 
											$sqkpk = "SELECT 
																		(SELECT COALESCE(b.coacode, '') || ' - ' || COALESCE(b.coaname, '') FROM gl_coa b WHERE b.coaid = a.coaid) as to,
																		a.description
															FROM bill_patient_payment a 
															WHERE a.bpid=".$rs->fields['bpid']." AND a.pay_type=10 AND a.amount = " . $rs->fields['piutang_karyawan'];																										
										$rskpk = $base->dbQuery($sqkpk);
										if(!$rskpk->EOF)	while(!$rskpk->EOF) {
											$ketpk .= $rskpk->fields['to'] . ' (an: '.$rskpk->fields['description'].')';
											$rskpk->moveNext();
										}
									}	 # end Transfer
									break;
					case 2	: # Uang Muka
									$sqk = "SELECT (CASE WHEN a.cc_id IS NOT NULL THEN 
																			(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.cc_id) 
																	ELSE 
																			'' 
																	END) as origin, a.cc_number,
																	(CASE WHEN a.pay_type = 2 THEN
																			(CASE WHEN a.cc_status = '1' THEN 'Credit'
																			 WHEN a.cc_status = '2' THEN 'Debet'
																			 ELSE 'BCA CARD' END) 
																	ELSE 
																			''
																	END) as  tipe_kartu,
																	(CASE WHEN a.coaid IS NOT NULL THEN 
																			(SELECT COALESCE(x.coacode, '') || ' - ' || COALESCE(x.coaname, '') 
																				FROM gl_coa x 
																				WHERE x.coaid = a.coaid)
																	 ELSE
																	 		'' 
																	 END
																	) as to, a.an
																FROM bill_patient_deposit a
																WHERE bpdid = " . $rs->fields['bpid'];
									$rsk = $base->dbQuery($sqk);
									
									if($rs->fields['credit'] > 0 || $rs->fields['debet'] > 0 || $rs->fields['bcacard'] > 0) { # Credit Card: Credit										
											$ketcc .= $rsk->fields['origin'] . '<br>('.$rsk->fields['tipe_kartu'].': '.$rsk->fields['cc_number'].')';
									} else if($rs->fields['dptransfer'] > 0) { # transfer
											$kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';											
									} 
					
									break;
					case 3	: # Refund Transfer
										$sqk = "SELECT 
																	(CASE WHEN a.coaid IS NOT NULL THEN 
																			(SELECT COALESCE(x.coacode, '') || ' - ' || COALESCE(x.coaname, '') 
																				FROM gl_coa x 
																				WHERE x.coaid = a.coaid)
																	 ELSE
																	 		'' 
																	 END
																	) as to, a.an
																FROM bill_patient_payback a
																WHERE bppid = " . $rs->fields['bpid'];
									$rsk = $base->dbQuery($sqk);
									if(!$rsk->EOF) $kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';
									
									break;
					case 4	: # Refund Credit Card
										$sqk = "SELECT 
																	(CASE WHEN b.assurance_id IS NOT NULL THEN 
																			(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = b.assurance_id) 
																	ELSE 
																			'' 
																	END) as origin, b.cc_number,
																	(CASE WHEN a.pay_type = '2' THEN
																			(CASE WHEN b.cc_status_done = '1' THEN 'Credit'
																			 WHEN b.cc_status_done = '2' THEN 'Debet'
																			 ELSE 'BCA CARD' END) 
																	ELSE 
																			''
																	END) as  tipe_kartu
																FROM bill_patient_payback a, bill_patient_payment b
																WHERE a.bpayid = b.bpayid AND a.bpayid IS NOT NULL AND 
																			a.pay_type = '2' AND a.bppid = " . $rs->fields['bpid'];
										$rsk = $base->dbQuery($sqk);
										if(!$rsk->EOF) $kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';
									break;
					case 5	: # Credit Note
									# empty description
									break;
					default	: # Just Default
									# empty description
									break;
			}

			$name_penjamin ="";
            if($rs->fields['no_reg']!=''){
                $name_penjamin = $base->dbgetone("SELECT coalesce(ifirm_name,'') 
                                                    FROM regpatient a
                                                  LEFT JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
						WHERE a.no_reg='".$rs->fields['no_reg']."'");
            }
		 if($penjamin=='0'){
			$ins = 0;
			}	
			$tpl->assignDynamic('row',array(
				'V_BGCOLOR'		=> $bgcolor,
				'VNO'			=> $noid,
				//'VTGL'          => $dp->dbtstamp2stringlong($rs->fields['bill_date']),
				'VTGL'          => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
				'VREG'			=>	$rs->fields['no_reg'],
                'VPASIEN'       => $rs->fields['name_real']." (".$name_penjamin.") ",
                //'VREGPID'       => $this->get_admit_id($rs->fields['regpid']),				
				'VPID'       	=> $this->get_medical_record_id($rs->fields['pid']),				
				'VKET'			=> $ket,
				'VKETCC'		=> $ketcc,
				'VKETT'			=> $kett,
				'VKETPK'		=> $ketpk,
				'V_AMT_CASH'	=> str_replace('Rp. ','',$cash),
				'V_AMT_CC'		=> str_replace('Rp. ','',$cc),
				'V_AMT_CCDEBET'		=> str_replace('Rp. ','',$db),
				'V_AMT_CCBCA'		=> str_replace('Rp. ','',$bca),
				'V_AMT_INS'		=> str_replace('Rp. ','',$ins),
				'V_AMT_DPTRANS'	=> str_replace('Rp. ','',$dptrans),
				'V_AMT_COMP'	=> str_replace('Rp. ','',$comp),
				'V_AMT_DP'		=> str_replace('Rp. ','',$dpay),
				'V_AMT_TRANS'	=> str_replace('Rp. ','',$trans),
				'V_AMT_PK'	=> str_replace('Rp. ','',$piutang_karyawan),
				#'V_UM_CASH'		=> str_replace('Rp. ','',$cashdp),
				#'V_UM_CC'		=> str_replace('Rp. ','',$ccdp),
				'PBREAK'		=> str_replace('Rp. ','',$pbreak),	
				'VURUT'			=> $i,
				'VCC'			=> '/' . $rs->fields['cc_num'] . ' ' . $ket_cc_status,
				'VORIGIN'		=>	$origin,
				'VSHOWCASH'		=> $showcash,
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
		$total = $tot_cash + $tot_cc + $tot_db + $tot_bca + $tot_ins + $tot_dptrans + $tot_dp + $tot_trans + $tot_cashdp + $tot_ccdp + $tot_piu;
		
		// total tanpa dari dp
		$totaltanpadp = $tot_cash + $tot_cc + $tot_db + $tot_bca + $tot_ins + $tot_dptrans + $tot_trans + $tot_cashdp + $tot_ccdp + $tot_piu;
		
		// ------------------ Begin : Modal kasir ------------------ //
		$tpl->defineDynamicBlock('modal');
		$sqm = "select kasir,amount from kasir_modal 
						WHERE input_date between '".$dt['start']."' and '".$dt['end']."' 
									AND kasir IN(".$op_id.")";
		$rm = $base->dbQuery($sqm);

		if ($rm->EOF)
		{
				$tpl->Assign('modal','');
		}
		else
		{
			$vm = 0;
			while(!$rm->EOF)
			{
				$tpl->assignDynamic('modal',array(
					'nr'				=> $base->dbGetone('select name_real from person where pid='.$rm->fields['kasir']),
					'VM'				=> $this->format_money($base,$rm->fields['amount']),
				));
				
				$vm += $rm->fields['amount'];
				
				$tpl->parseConcatDynamic('modal');
				$rm->moveNext();
			}
		}
		
		$overall += $vm;
		$overalltanpadaridp += $vm;
		// ------------------ End : Modal kasir ------------------ //

		$total_cash_mdl = $all_cash + $vm;
		
		// ---------- buat print to excel ------------
			$arr_qs = $this->Q;
			$arr_qs['is_excel'] = '1';
			unset($arr_qs['TMV3D']);
			unset($arr_qs['TDEV']);
			$count = 0;
			foreach($arr_qs as $k => $v)
			{
				$tanda=($count==0)?'?':'&';
				$link_excel .=$tanda.$k."=".$v;
				$count++;
			}
			$link_excel .= '&view_cash='.$this->get_var('view_cash').'&'.MYSID;


			$arr_qprin = $this->Q;
			$arr_qprin['print'] = '1';
			unset($arr_qprin['TMV3D']);
			unset($arr_qprin['TDEV']);
			$count = 0;
			foreach($arr_qprin as $k => $v)
			{
				$tanda=($count==0)?'?':'&';
				$link_print .=$tanda.$k."=".$v;
				$count++;
			}
			$link_print .= '&'.MYSID;
	$ket_shift = array("ALL SHIFT","Shift 1 dini hari (00.00 sd 07.00)","Shift 1 Pagi (07.00 sd 14.00)","Shift 2 (14.00 sd 21.00)","Shift 3 ( 21.00 sd 24.00)");		
 if($penjamin=='0'){
	$tot_ins = $all_ins = 0;
	}

        $tpl->Assign(array(
			'LINK_EXCEL'		=> $link_excel,
			'LINK_PRINT'		=> $link_print,
			'VOP'			=> "".$base->getLang('Petugas Kasir')." : ".$ops,
            'V_D'           => $dt['d'],
            'V_M'           => $dt['m'],
            'V_Y'           => $dt['y'],
            'V_D2'          => $dt['d2'],
            'V_M2'          => $dt['m2'],
            'V_Y2'          => $dt['y2'],
            'V_TIPE'        => $this->get_var('tipe', 1),
            'V_CREATE_ID'   => $this->get_var('create_id', 0),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'SID'           => MYSID,
            'LST_TITLE'     => $base->getLang('Daftar Semua Transaksi Masuk di Kasir'),
            'TGL1'          => $dp->dbtstamp2stringlong($dt['start']),
            'TGL2'          => $dp->dbtstamp2stringlong($dt['end']),
			
			'V_TOT_CASH'	=> ($is_excel == 1) ? $tot_cash : str_replace('Rp. ','',$this->format_money($base,$tot_cash)),
			'V_TOT_CC'		=> ($is_excel == 1) ? $tot_cc : str_replace('Rp. ','',$this->format_money($base,$tot_cc)),
			'V_TOT_CCDEBET'		=> ($is_excel == 1) ? $tot_db : str_replace('Rp. ','',$this->format_money($base,$tot_db)),
			'V_TOT_CCBCA'		=> ($is_excel == 1) ? $tot_bca : str_replace('Rp. ','',$this->format_money($base,$tot_bca)),
			'V_TOT_INS'		=> ($is_excel == 1) ? $tot_ins : str_replace('Rp. ','',$this->format_money($base,$tot_ins)),
			'V_TOT_DPTRANS'	=> ($is_excel == 1) ? $tot_dptrans : str_replace('Rp. ','',$this->format_money($base,$tot_dptrans)),
			'V_TOT_COMP'	=> ($is_excel == 1) ? $tot_comp : str_replace('Rp. ','',$this->format_money($base,$tot_comp)),
			'V_TOT_DP'		=> ($is_excel == 1) ? $tot_dp : str_replace('Rp. ','',$this->format_money($base,$tot_dp)),
			'V_TOT_TRANS'	=> ($is_excel == 1) ? $tot_trans : str_replace('Rp. ','',$this->format_money($base,$tot_trans)),
			'V_TOT_PK'	=> ($is_excel == 1) ? $tot_piu : str_replace('Rp. ','',$this->format_money($base,$tot_piu)),
			#'V_TOT_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$tot_cashdp)),
			#'V_TOT_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$tot_ccdp)),
			'VTOTAL'		=> ($is_excel == 1) ? $total : $this->format_money($base,$total),
			'VTOTALTANPADARIDP'	=> ($is_excel == 1) ? $totaltanpadp : $this->format_money($base,$totaltanpadp),

			'VTOT_CASH_MDL'	=> ($is_excel == 1) ? $total_cash_mdl : $this->format_money($base, $total_cash_mdl),
			
			'V_ALL_CASH'	=> ($is_excel == 1) ? $all_cash : str_replace('Rp. ','',$this->format_money($base,$all_cash)),
			'V_ALL_CC'		=> ($is_excel == 1) ? $all_cc : str_replace('Rp. ','',$this->format_money($base,$all_cc)),
			'V_ALL_CCDEBET'		=> ($is_excel == 1) ? $all_db : str_replace('Rp. ','',$this->format_money($base,$all_db)),
			'V_ALL_CCBCA'		=> ($is_excel == 1) ? $all_bca : str_replace('Rp. ','',$this->format_money($base,$all_bca)),
			'V_ALL_INS'		=> ($is_excel == 1) ? $all_ins : str_replace('Rp. ','',$this->format_money($base,$all_ins)),
			'V_ALL_DPTRANS'	=> ($is_excel == 1) ? $all_dptrans : str_replace('Rp. ','',$this->format_money($base,$all_dptrans)),
			'V_ALL_COMP'	=> ($is_excel == 1) ? $all_comp : str_replace('Rp. ','',$this->format_money($base,$all_comp)),
			'V_ALL_DP'		=> ($is_excel == 1) ? $all_dp : str_replace('Rp. ','',$this->format_money($base,$all_dp)),
			'V_ALL_TRANS'	=> ($is_excel == 1) ? $all_trans : str_replace('Rp. ','',$this->format_money($base,$all_trans)),
			'V_ALL_PK'		=> ($is_excel == 1) ? $all_piu : str_replace('Rp. ','',$this->format_money($base,$all_piu)),
			#'V_ALL_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$all_cashdp)),
			#'V_ALL_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$all_ccdp)),
			'VTOT_ALL'		=> ($is_excel == 1) ? $overall : $this->format_money($base,$overall),
			'VTOTANPADARIDP_ALL'	=> ($is_excel == 1) ? $overalltanpadaridp : $this->format_money($base,$overalltanpadaridp),
			'VRAWAT'		=> $vrawat,
			
			'PAGE'			=> $this->get_var('row')=='' ? 1 : $this->get_var('row')+1,
			'PAGES'			=> $pages,
			
			'Tanggal'		=> $base->getLang('Tanggal'),
			'No. Kwitansi'	=> $base->getLang('No Kwitansi'),
			'No.RM'			=> $base->getLang('No.RM'),
			'No.Reg'		=>	$base->getLang('No.Reg'),
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'Keterangan'	=> $base->getLang('Keterangan'),
			'Ket. Kartu Kredit'	=>	$base->getLang('Ket. Kartu Kredit'),
			'Ket. Transfer'	=>	$base->getLang('Ket. Transfer'),
			'Ket. Piutang Karyawan'	=>	$base->getLang('Ket. Piutang Karyawan'),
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
			'DAFTAR SEMUA TRANSAKSI MASUK DI KASIR'	=> $base->getLang('LAPORAN PENDAPATAN HARIAN KASIR'),
			'VUSER'	=> $_SESSION['userdata']->real_name,
			'VSPV_KASIR'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='supervisor' "),
			'VKA_AKUNTING'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
			'VKA_KEUANGAN'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
			'halaman_ini'	=> $base->getLang('halaman ini'),
			'No_CC'	=> $base->getLang('Card#'),
			'No_Origin'	=>	$base->getLang('Origin'),
			'Piutang Karyawan'	=> $base->getLang('Dari Piutang Karyawan'),
			'VSHOWCASH'		=> $showcash,
			'VCOP'		=> $colspan,
			'VCOP1'		=> $colspan1,
			'VSHIFT' => $ket_shift[$shift],
		));

		if($this->use_db_mirror == 't') {
                        $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
                        $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
                        $base->db = $db; // kembalikan variabel $base->db ke state awal
                }
		
		$this->tpl = $tpl;


	}/*}}}*/
	
	
	//--------------------------------------------------
	
	function sub_list_transaksi_all_print_OLD($base) /*{{{*/
	{
		$type = $this->get_var('type');
		
		if($type=='misc' || $type=='misc1' || $type=='misc2' )
			return $this->sub_list_transaksi_misc_print($base);
		
		$tpl = $base->_get_tpl('kasir_list_transaksi_all_print.html');
			
        $tpl->defineDynamicBlock(array('row'));
		#print_r($this->P);
		
    	$did = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
		$is_inp = $this->get_var('is_inp');
		#print_r($this->Q);
        $dt = $this->_get_date_param();
        $dp  = new dateparse;

		$op_id = $this->get_var('op_id');
		if(!empty($op_id))
		{
			$sqladd = " AND create_id IN(".$op_id.")";
			$sql_op = "SELECT name_real FROM person WHERE pid IN(".$op_id.")";
			$rs_op = $base->dbQuery($sql_op);
			while(!$rs_op->EOF)
			{
				if($mulai) $koma = ", ";
				$ops .= $koma.$rs_op->fields['name_real'];
				$rs_op->movenext();
				$mulai = true;
			}			
		}
		if($is_inp != '')
			$sql_inp = " AND c.is_inpatient='".$is_inp."'";
    if($did!='')
      $filter_poly = " AND c.current_dept_nr='".$did."'";
		if($doc_id!='')
			$filter_dok = " AND (c.doctor_id='".$doc_id."')";
      		
			$sql = "SELECT *
			FROM (
				SELECT 	c.no_reg,c.current_dept_nr,c.doctor_id,d.pid,
				CASE WHEN d.pid=0 THEN c.nama_bebas ELSE d.name_real END as name_real
				,a.*
						,FALSE AS is_dp_in
				        ,FALSE AS is_dp_out
						,FALSE AS is_cn
            ,(SELECT text_sum(aa.cc_number) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid) AS cc_num
				FROM	vbill_patient_payment_sum a,bill_patient b,regpatient c, person d
				WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
						$sql_inp
						$filter_dok
			  $filter_poly
			UNION ALL
				SELECT 	NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date 
						,CASE WHEN cc_id is null THEN amount ELSE 0 END as cash
                        ,CASE WHEN cc_id is not null THEN amount ELSE 0 END as credit
						,0 as insurance,0 as company,0 as downpayment
						,0 AS transfer
						,a.create_id
						,TRUE AS is_dp_in
						,FALSE AS is_dp_out
						,FALSE AS is_cn
            ,a.cc_number AS cc_num
				FROM bill_patient_deposit a,person d
				WHERE a.pid=d.pid
			UNION ALL
			    SELECT  NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,NULL as bpayid,a.payback_date as pay_date
						,(a.amount - a.amount - a.amount) as cash
                        ,0 as credit
						,0 as insurance,0 as company,0 as downpayment
						,0 AS transfer
						,a.create_id
						,FALSE AS is_dp_in
						,TRUE AS is_dp_out
						,FALSE AS is_cn
            ,'' AS cc_num
	            FROM bill_patient_payback a,person d
				WHERE a.pid=d.pid AND a.bpayid IS NULL
			UNION ALL
			    SELECT  NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,a.bppid AS bpdid,NULL as bpayid,a.payback_date as pay_date
						,0 as cash
                        ,(a.amount - a.amount - a.amount) as credit
						,0 as insurance,0 as company,0 as downpayment
						,0 AS transfer
						,a.create_id
						,FALSE AS is_dp_in
						,TRUE AS is_dp_out
						,FALSE AS is_cn
            ,e.cc_number AS cc_num
	            FROM bill_patient_payback a,person d,bill_patient_payment e
				WHERE a.pid=d.pid
                      AND a.bpayid IS NOT NULL
				      AND a.bpayid=e.bpayid
			UNION ALL
				SELECT NULL AS no_reg,NULL AS current_dept_nr,NULL AS doctor_id,d.pid,e.name_real,a.cbiid AS bpdid,NULL as bpayid,a.cbidate as pay_date
					   ,(CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
					   ,(CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
					   ,0 AS transfer
					   ,0 as insurance,0 as company,0 as downpayment
					   ,a.create_id
					   ,FALSE AS is_dp_in
					   ,FALSE AS is_dp_out
					   ,TRUE AS is_cn
            ,'' AS cc_num
				FROM   cashbank_inout a,
					   cashbank_inoutdetail b , bill_patient c, regpatient d, person e
				WHERE  a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
					   AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid
					   AND a.is_closed='t'
			)a
			WHERE pay_date between '".$dt['start']."' and '".$dt['end']."' 
			$sqladd 
			ORDER BY pay_date";			#echo $sql;// 29_mar_05 sariasih;	
				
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
               //------------------------------------------
               //Penyesuaian request kasir, agar paging lebih mudah (antio)
               //$maxnum = 30;
               $maxnum = 50;
               //------------------------------------------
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

			$tot_cash 	+= $rs->fields['cash'];
			$tot_cc		+= $rs->fields['credit'];
			$tot_ins 	+= $rs->fields['insurance'];
			$tot_comp 	+= $rs->fields['company'];
			$tot_dp 	+= $rs->fields['downpayment'];
			$tot_trans 	+= $rs->fields['transfer'];
			#$tot_cashdp += $rs->fields['cashdp'];
			#$tot_ccdp 	+= $rs->fields['creditdp'];
						
			if($x > 15)
			{
				//$pbreak = '<p class="pbreak">&nbsp;</p> ';
				$x = 1;
			}
			else
			{
				$pbreak = '';
				$x++;
			}
			
			$bgcolor = ($i%2==1)?'#F0F0F0':'#FFFFFF';
			
			if($rs->fields['is_dp_in']=='t')
			{
				$ket = 'Downpayment';
				$noid = "DP".$this->get_kwitansi_id($rs->fields['bpid']);
			}
			elseif($rs->fields['is_dp_out']=='t')
			{
				$ket = 'Refund Downpayment';
				$noid = $this->get_kwitansi_id($rs->fields['bpid']);
				#$noid = '--';
			}
			elseif($rs->fields['is_cn']=='t')
			{
				$ket = 'Credit Note';
				$noid = "CN".$this->add_zero($rs->fields['bpid'],6);
			}
			else
			{
				$ket = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
				$ket .= $this->_get_dept_name($base,$rs->fields['current_dept_nr'],true);
				$noid = $this->get_patient_bill_no($base, $rs->fields['bpid']);
			}	
			
			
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
				'VCC'			=> $rs->fields['cc_num'],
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
		
		// ------------------ Begin : Modal kasir ------------------ //
		$tpl->defineDynamicBlock('modal');
		$sqm = "select kasir,amount from kasir_modal 
						WHERE input_date between '".$dt['start']."' and '".$dt['end']."' 
									AND kasir IN(".$op_id.")";
		$rm = $base->dbQuery($sqm);

		if ($rm->EOF)
		{
				$tpl->Assign('modal','');
		}
		else
		{
			$vm = 0;
			while(!$rm->EOF)
			{
				$tpl->assignDynamic('modal',array(
					'nr'				=> $base->dbGetone('select name_real from person where pid='.$rm->fields['kasir']),
					'VM'				=> $this->format_money($base,$rm->fields['amount']),
				));
				
				$vm += $rm->fields['amount'];
				
				$tpl->parseConcatDynamic('modal');
				$rm->moveNext();
			}
		}
		
		$overall += $vm;
		// ------------------ End : Modal kasir ------------------ //
		
        $tpl->Assign(array(
			'VOP'			=> "".$base->getLang('Petugas Kasir')." : ".$ops,
            'V_D'           => $dt['d'],
            'V_M'           => $dt['m'],
            'V_Y'           => $dt['y'],
            'V_D2'          => $dt['d2'],
            'V_M2'          => $dt['m2'],
            'V_Y2'          => $dt['y2'],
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
			'No_CC'	=> $base->getLang('Card#'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	//---------------------------------------------------
	
	function sub_list_transaksi_misc_print($base) /*{{{*/
	{
		$type = $this->get_var('type');
		$is_excel = $this->get_var('is_excel');
		#$base->db->debug = true;		
		if($type=='misc1' || $type=='misc2') {
			$tpl = $base->_get_tpl('kasir_list_transaksi_misc_edit.html');
			if($is_excel == 1) 
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=transaksi_misc.xls');
				$tpl=$base->_get_tpl('kasir_list_transaksi_misc_edit_excel.html');
			}
		}
		else
		{
			if($is_excel == 1) 
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=transaksi_misc.xls');
				$tpl=$base->_get_tpl('kasir_list_transaksi_misc_excel.html');
			}
			$tpl = $base->_get_tpl('kasir_list_transaksi_misc.html');
		}
    $tpl->defineDynamicBlock(array('row'));
		#print_r($this->P);
		
    $did = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
		$is_inp = $this->get_var('is_inp');
		#print_r($this->Q);
    $dt = $this->_get_date_param();
    $dp  = new dateparse;

		$op_id = $this->get_var('op_id');
		if(!empty($op_id))
		{
			$sqladd = " AND create_id IN(".$op_id.")";
			$sql_op = "SELECT name_real FROM person WHERE pid IN(".$op_id.")";
			$rs_op = $base->dbQuery($sql_op);
			while(!$rs_op->EOF)
			{
				if($mulai) $koma = ", ";
				$ops .= $koma.$rs_op->fields['name_real'];
				$rs_op->movenext();
				$mulai = true;
			}			
		}
		else // Ga da petugas yg dipilih
		{
			die("Please Select Officer");
		}
      	
		$sql_total = "SELECT SUM(a.real_amount)
			FROM   bill_patient_row a, person b
			WHERE  a.create_id=b.pid AND
				   a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
				   AND a.bill_id=0 AND a.bpid IS NOT NULL
				   AND (a.create_time BETWEEN '".$dt['start']."' AND '".$dt['end']."')
				   AND a.create_id IN(".$op_id.")
			";#echo $sql;
		$total_amount = $base->dbGetOne($sql_total);
		$sql = "SELECT 	a.bprid,c.no_reg,a.bpid,a.description,a.numcount,b.pid,b.name_real,a.create_time,
					(CASE WHEN c.ins_pay_type = 0 THEN a.amount ELSE 0 END) as amount, (CASE WHEN c.ins_pay_type = 1 THEN a.amount ELSE a.potongan END) as potongan, a.discount,
					(CASE WHEN DATE(a.create_time)='2013-03-15' AND a.create_id=1 THEN a.amount+a.potongan-a.discount ELSE a.amount+a.potongan+a.discount END) AS real_amount,a.note
					,(SELECT x.name_real FROM person x,regpatient y WHERE x.pid=y.pid AND y.regpid=a.regpid) AS pasien_name
					,(SELECT x.pid FROM person x,regpatient y WHERE x.pid=y.pid AND y.regpid=a.regpid) AS pid
					,(SELECT x.nama FROM list_dokter x WHERE x.pid=a.doctor_id) AS doctor_name
					,a.coaid,a.coaid_cost,a.coaid_charges
					,d.coacode||' '||d.coaname AS coaid_name
					,e.coacode||' '||e.coaname AS coaid_cost_name
					,f.coacode||' '||f.coaname AS coaid_charges_name
					,a.cost_dr,a.doctor_id, COALESCE(g.ifirm_name,'-') as penjamin
					,a.is_gross_net
			FROM   bill_patient_row a
					LEFT JOIN gl_coa d ON d.coaid=a.coaid
					LEFT JOIN gl_coa e ON e.coaid=a.coaid_cost
					LEFT JOIN gl_coa f ON f.coaid=a.coaid_charges
					, person b, regpatient c
					LEFT JOIN insurance_firm g ON c.ifirm_id = g.ifirm_id
			WHERE  a.create_id=b.pid 
				   AND a.regpid=c.regpid
				   AND a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
				   AND a.bill_id=0 AND a.bpid IS NOT NULL
				   AND (a.create_time BETWEEN '".$dt['start']."' AND '".$dt['end']."')
				   AND a.create_id IN(".$op_id.")";
		$sql .= ($type=='misc2') ? " AND (a.coaid_cost IS NULL OR a.coaid_charges IS NULL)":"";
		$sql .= "	ORDER BY a.create_time
			";
		
		if($is_excel==1) {
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
		}
		else
		{
				$p = new TeraNavbar($base);
				$maxnum = ($type=='misc1' || $type=='misc2')?20:30;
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
		} // end of else
		
		if ($rs->EOF)
		{
			$tpl->Assign('row','');
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr align="center" bgcolor="#FFFFFF"><td colspan="11">No Data</td></tr>');
		}
		
		// INIT COA
		$sql_coa = "SELECT a.coacode||' '||a.coaname,a.coaid
						FROM   gl_coa a
						WHERE  a.is_valid='t' AND a.allow_post='t'
									 AND substr(a.coacode,1,1) IN ('2','4','5')
						ORDER BY a.coacode";
		$rs_coa_all = $base->dbQuery($sql_coa);
		
		// INIT DOC
		$sql_doc = "SELECT a.nama,a.pid
								FROM   list_dokter a
								WHERE  a.is_dead='f' AND a.is_discharged='f'
								ORDER BY a.nama";
		$rs_doc_all = $base->dbQuery($sql_doc);
		$i = $start;
		$x = 1;
		while(!$rs->EOF)
		{		
			$bill_no = $this->get_patient_bill_no($base,intval($rs->fields['bpid']));
			if($x > 15)
			{
				//$pbreak = '<p class="pbreak">&nbsp;</p> ';
				$x = 1;
			}
			else
			{
				$pbreak = '';
				$x++;
			}
			
			$bgcolor = ($i%2==1)?'#F0F0F0':'#FFFFFF';
			
			$ket = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
			$ket .= "(".$this->_get_dept_name($base,$rs->fields['current_dept_nr']).")";
			
			$total_on_page += $rs->fields['real_amount'];
			
			// ----------------start UNTUK edit misc SAJA -----------------------
			if($type=='misc1' || $type=='misc2')
			{
				// COA
				$rs_coa = $rs_coa_co = $rs_coa_ch = $rs_coa_all;
				$cb_coa    = $rs_coa->GetMenu2("coaid[".$rs->fields['bprid']."]",$rs->fields['coaid'],true,false,$size=0, $selectAttr='id="coaid['.$rs->fields['bprid'].']" class="box" style="font-size:9px; width:250px;"');
				$rs_coa_co->moveFirst();
        $cb_coa_co = $rs_coa_co->GetMenu2("coaid_co[".$rs->fields['bprid']."]",$rs->fields['coaid_cost'],true,false,$size=0, $selectAttr='id="coaid_co['.$rs->fields['bprid'].']" class="box" style="font-size:9px; width:250px;"');
				$rs_coa_ch->moveFirst();
        $cb_coa_ch = $rs_coa_ch->GetMenu2("coaid_ch[".$rs->fields['bprid']."]",$rs->fields['coaid_charges'],true,false,$size=0, $selectAttr='id="coaid_ch['.$rs->fields['bprid'].']" class="box" style="font-size:9px; width:250px;"');
				
				// DOCTOR
				$rs_doc = $rs_doc_all;
				$cb_doc = $rs_doc->GetMenu2("doctor_id[".$rs->fields['bprid']."]",$rs->fields['doctor_id'],true,false,$size=0, $selectAttr='id="doctor_id['.$rs->fields['bprid'].']" class="box" style="font-size:9px; width:150px;" onChange="check_amount_cost_dr('.$rs->fields['bprid'].');"');
				if($rs->fields['doctor_id']!='' && $rs->fields['cost_dr']>0 && $_SESSION['userdata']->pid != 1)
				{
					$tr_color = '#F5FFE1';
					$edit = '';
				}
				else
				{
					if($rs->fields['doctor_id']!='' && $rs->fields['cost_dr']>0 && $_SESSION['userdata']->pid == 1)
						$tr_color = '#F5FFE1';
					else
						$tr_color = '#FFFFFF';
						
					$edit = '[ <a href="#" onclick="NewWindow(\'?mod=kasir_list_transaksi_print&cmd=popup_edit_misc&bprid='.$rs->fields['bprid'].'\',\'edit_misc\',600,340,\'yes\');return false;">Edit</a> ]';
				}
			}
			
			#var_dump($rs->fields['bpid']);
			
			$payble = $base->dbGetOne("SELECT bpid FROM ap_medical_service WHERE bpid={$rs->fields['bpid']}");
			
			#var_dump($payble);
			if($payble!='')
			{
				//$edit = '[ Edit ]';
			}
			else
			{
				$edit = $edit;
			}
			
			// ----------------end UNTUK edit misc SAJA -----------------------
			$tpl->assignDynamic('row',array(
				'TRCOLOR'		=> $tr_color,
				'BPRID'				=> $rs->fields['bprid'],
				'V_BGCOLOR'		=> $bgcolor,
				'VBILL_NO'		=> $bill_no,
				//'VTGL'        => $dp->dbtstamp2stringlong($rs->fields['bill_date']),
				'VTGL'          => $dp->dbtstamp2stringlong($rs->fields['create_time']),
				'VNO_VISIT'     => $rs->fields['no_reg'],
        'VPASIEN'       => $rs->fields['pasien_name'],
				'VDOC_NAME'		=> $rs->fields['doctor_name'],
				'VPETUGAS'		=> $rs->fields['name_real'],
                //'VREGPID'       => $this->get_admit_id($rs->fields['regpid']),				
				'VPID'       	=> $this->get_medical_record_id($rs->fields['pid']),				
				'VKET'			=> $rs->fields['description'],
				'VNOTE'			=> nl2br($rs->fields['note']),
				'VPENJAMIN'		=> $rs->fields['penjamin'],
				'VDIJAMIN'		=> ($is_excel==1) ? $rs->fields['potongan'] : $this->format_money($base,$rs->fields['potongan']),
				'VWAJIB'		=> ($is_excel==1) ? $rs->fields['amount'] : $this->format_money($base,$rs->fields['amount']),
				'VDISKON'		=> ($is_excel==1) ? $rs->fields['discount'] : $this->format_money($base,$rs->fields['discount']),
				'V_AMOUNT'		=> ($is_excel==1) ? $this->format_money($base,$rs->fields['real_amount'], $showcurr = false, $decnum = 0, $sep=false) : $this->format_money($base,$rs->fields['real_amount'], $showcurr = false, $decnum = 0, $sep=true),
				'V_AMOUNT2'		=> @intval($rs->fields['real_amount']),
				'PBREAK'		=> str_replace('Rp. ','',$pbreak),
				'VURUT'			=> $i,
/*				'COA'				=> $cb_coa,
				'COA_CO'		=> $cb_coa_co,
				'COA_CH'		=> $cb_coa_ch,
				'VDOC_ID'			=> $cb_doc,
*/			
				'COA'				=> $rs->fields['coaid_name'],
				'COA_CO'		=> $rs->fields['coaid_cost_name'],
				'COA_CH'		=> $rs->fields['coaid_charges_name'],
				'VDOC_ID'			=> $rs->fields['doctor_name'],	
				'COST_DR'			=> @intval($rs->fields['cost_dr']),
				'GROSSTEXT'		=> ($rs->fields['is_gross_net']=='t') ? 'YA' : 'TIDAK',
				'GROSS'			=> ($rs->fields['is_gross_net']=='t') ? $rs->fields['is_gross_net'] : 'f' ,
				
				'VCOA'				=> $rs->fields['coaid'],
				'VCOA_CO'		=> $rs->fields['coaid_cost'],
				'VCOA_CH'		=> $rs->fields['coaid_charges'],
				'VDOCTOR_ID'			=> $rs->fields['doctor_id'],	
				'VCOST_DR'			=> @intval($rs->fields['cost_dr']),
				
				'EDIT'			=> $edit,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$i++;
		}
		
		// ---------------start static untuk edit misc ------------------
		if($type=='misc1' || $type=='misc2')
		{
			$arr_qs = $this->Q;
			$arr_qs['cmd'] = 'act_edit_misc';
			unset($arr_qs['TMV3D']);
			$count = 0;
			foreach($arr_qs as $k => $v)
			{
				$tanda=($count==0)?'?':'&';
				$link .=$tanda.$k."=".$v;
				$count++;
			}
			$link .= MYSID;
		}
		// ---------------end static untuk edit misc ------------------
		
		// ---------- buat print to excel ------------
			$arr_qs = $this->Q;
			$arr_qs['is_excel'] = '1';
			unset($arr_qs['TMV3D']);
			unset($arr_qs['TDEV']);
			$count = 0;
			foreach($arr_qs as $k => $v)
			{
				$tanda=($count==0)?'?':'&';
				$link_excel .=$tanda.$k."=".$v;
				$count++;
			}
			$link_excel .= '&'.MYSID;
		
		
		$tpl->Assign(array(
				'LINK'					=> $link,
				'LINK_EXCEL'		=> $link_excel,
				'PAGE'					=> $this->get_var('row')=='' ? 1 : $this->get_var('row')+1,
				'PAGES'					=> $pages,
				'V_TOT_AMOUNT'	=> ($is_excel==1) ? $this->format_money($base,$total_on_page, $showcurr = false, $decnum = 0, $sep=false) : $this->format_money($base,$total_on_page, $showcurr = false, $decnum = 0, $sep=true),
				'V_TOT_ALL'			=> ($is_excel==1) ? $this->format_money($base,$total_amount, $showcurr = false, $decnum = 0, $sep=false) : $this->format_money($base,$total_amount, $showcurr = false, $decnum = 0, $sep=true),
				'VOP'						=> "".$base->getLang('Petugas Kasir')." : ".$ops,
				'V_D'          	=> $dt['d'],
				'V_M'           => $dt['m'],
				'V_Y'           => $dt['y'],
				'V_D2'          => $dt['d2'],
				'V_M2'          => $dt['m2'],
				'V_Y2'          => $dt['y2'],
				'V_TIPE'        => $this->get_var('tipe', 1),
				'V_CREATE_ID'   => $this->get_var('create_id', 0),
				'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
																					 'WHERE confname = \'city\''),
				'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
				'SID'           => MYSID,
				'LST_TITLE'     => $base->getLang('Daftar Semua Transaksi Masuk di Kasir'),
				'TGL1'          => $dp->dbtstamp2stringlong($dt['start']),
				'TGL2'          => $dp->dbtstamp2stringlong($dt['end']),
				
				'Doc_Name'			=> $base->getLang('Doctor Name'),
				'Petugas'				=> $base->getLang('Officer'),
				'No_Visit'			=> $base->getLang('No. Visit'),
        'No.Reg'        => $base->getLang('No. Reg'),
				'Tanggal'				=> $base->getLang('Tanggal'),
				'Bill No.'			=> $base->getLang('No Bill'),
				'No.RM'					=> $base->getLang('No.RM'),
				'Nama Pasien'		=> $base->getLang('Nama Pasien'),
				'Keterangan'		=> $base->getLang('Keterangan'),
				'Note'					=> $base->getLang('Note'),
				'Amount'				=> $base->getLang('Harga'),
				'Penjamin'			=> $base->getLang('Penjamin'),
				'Dari DP'				=> $base->getLang('Dari DP'),
				'Pembayaran Uang Muka'	=> $base->getLang('Pembayaran Uang Muka'),
				'Kartu Kredit'	=> $base->getLang('Kartu Kredit'),
				'JUMLAH'				=> $base->getLang('JUMLAH'),
				'Halaman_ini'		=> $base->getLang('Halaman ini'),
				'Semua'					=> $base->getLang('Semua'),
				'Halaman'				=> $base->getLang('Halaman'),
				'dari'					=> $base->getLang('dari'),
				'Tutup'					=> $base->getLang('tutup'),
				'DAFTAR TRANSAKSI LAIN-LAIN MASUK DI KASIR'	=> $base->getLang('DAFTAR TRANSAKSI LAIN-LAIN MASUK DI KASIR'),
				'halaman_ini'		=> $base->getLang('halaman ini'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_popup_edit_misc($base)
	{
		$tpl = $base->_get_tpl('popup_edit_misc.html');
		$bprid = $this->get_var('bprid');
		
		$sql = "SELECT  a.* , b.name_real as dokter
				FROM 		bill_patient_row a
						LEFT JOIN person b ON a.doctor_id = b.pid
				WHERE		a.bprid='".$bprid."'";
		$rs  = $base->dbQuery($sql);
		
		// cek apakah sudah ap dokter atau belum
		$amsid = '';
		if($rs->fields['bpid']!='')
		{
			$sql = "SELECT amsid FROM ap_medical_service WHERE bpid='".$rs->fields['bpid']."' AND pid='".$rs->fields['doctor_id']."'";
			$amsid = $base->dbGetOne($sql);			
		}

		if($amsid!='')
		{
			$bill_no = $this->get_patient_bill_no($base,intval($rs->fields['bpid']));
			die("<script language='javascript'>alert('Sudah tidak dapat diubah, karena sudah dilakukan AP Dokter. No. Tagihan : ".$bill_no.", Dokter : ".$rs->fields['dokter']." ');window.close();</script>");
		}

		// INIT COA
		$sql_coa = "SELECT a.coacode||' '||a.coaname,a.coaid
						FROM   gl_coa a
						WHERE  a.is_valid='t' AND a.allow_post='t'
									 AND substr(a.coacode,1,1) IN ('2','4','5')
						ORDER BY a.coacode";
		$rs_coa_all = $base->dbQuery($sql_coa);
		
		// INIT DOC
		$sql_doc = "SELECT a.nama,a.pid
								FROM   list_dokter a
								WHERE  a.is_dead='f' AND a.is_discharged='f'
								ORDER BY a.nama";
		$rs_doc_all = $base->dbQuery($sql_doc);
		
		$rs_coa = $rs_coa_co = $rs_coa_ch = $rs_coa_all;
		$cb_coa    = $rs_coa->GetMenu2("coaid",$rs->fields['coaid'],true,false,$size=0, $selectAttr='id="coaid" class="box" style="font-size:9px; width:250px;"');
		$rs_coa_co->moveFirst();
		$cb_coa_co = $rs_coa_co->GetMenu2("coaid_co",$rs->fields['coaid_cost'],true,false,$size=0, $selectAttr='id="coaid_co" class="box" style="font-size:9px; width:250px;"');
		$rs_coa_ch->moveFirst();
		$cb_coa_ch = $rs_coa_ch->GetMenu2("coaid_ch",$rs->fields['coaid_charges'],true,false,$size=0, $selectAttr='id="coaid_ch" class="box" style="font-size:9px; width:250px;"');
		
		// DOCTOR
		$rs_doc = $rs_doc_all;
		$cb_doc = $rs_doc->GetMenu2("doctor_id",$rs->fields['doctor_id'],true,false,$size=0, $selectAttr='id="doctor_id" class="box" style="font-size:9px; width:150px;" onChange="check_amount_cost_dr('.$rs->fields['bprid'].');"');
		
		$tpl->assign(array(
			'BPRID'			=> $bprid,
			'V_AMOUNT2'	=> @intval($rs->fields['real_amount']),
			'VDOC_ID'		=> $cb_doc,
			'COST_DR'		=> @intval($rs->fields['cost_dr']),
			'COA'				=> $cb_coa,
			'COA_CO'		=> $cb_coa_co,
			'COA_CH'		=> $cb_coa_ch,
			'CHKGROSS'		=> ($rs->fields['is_gross_net']=='t') ? 'checked' : '',
		));
		$this->tpl = $tpl;
	}

	function sub_act_edit_misc($base)/*{{{*/
	{
		//$base->db->debug = true;
		$amount   = $this->get_var('amount');   //array
		$coaid    = $this->get_var('coaid');    //array
		$coaid_co = $this->get_var('coaid_co'); //array
		$coaid_ch = $this->get_var('coaid_ch'); //array
		$cost_dr  = $this->get_var('cost_dr');  //array
		$doctor_id  = $this->get_var('doctor_id');  //array
		$gross  = $this->get_var('gross');  //array
		$sqlu = array();
		foreach($amount as $k => $v)
		{
			#if($doctor_id[$k]=='')
			#	continue;
			
			// INFO data
			$sql = "SELECT * FROM bill_patient_row WHERE bprid='".$k."'";
			$rs_info  = $base->dbQuery($sql);
				
			// CHECKING. apakah bpid nya udah jadi ap
			$amsid = '';
			if($doctor_id[$k]!='')
			{
				$sql = "SELECT amsid FROM ap_medical_service WHERE bpid='".$rs_info->fields['bpid']."' AND pid='".@intval($doctor_id[$k])."'";
				$amsid = $base->dbGetOne($sql);
			}

			if($amsid!='') // brarti udah ada
			{
				/*
				$rec_ap['bpid'] 				= $rs_info->fields['bpid'];
				$rec_ap['amount'] 			= $cost_dr[$k];
				$rec_ap['apdate'] 			= 'NOW()';
				$rec_ap['apdate_due'] 	= 'NOW()';
				$rec_ap['pid'] 					= $doctor_id[$k];
				$rec_ap['status'] 			= 0;
				$rec_ap['create_id'] 		= $_SESSION['userdata']->pid;
				$rec_ap['create_time'] 	= 'NOW()';
				$rec_ap['modify_time'] 	= 'NOW()';
				$rec_ap['amount_paid'] 	= '0';
				
				$sql = "SELECT * FROM ap_medical_service WHERE 1=2";
				$rs_ap  = $base->dbQuery($sql);
				$sqlu[] = $base->db->getInsertSql($rs_ap, $rec_ap); */
			}
			
			$tipe_diskon = $rs_info->fields['bill_type'];
			//echo $tipe_diskon.':'.$rs_info->fields['bprid'].':'.$rs_info->fields['discount'].'<br>';
			
			$cost_dr_after_discount = $cost_dr[$k];
			
			if($tipe_diskon=='d')
			{
				$cost_dr_after_discount = $cost_dr[$k] - ($cost_dr[$k] * ($rs_info->fields['discount']/($rs_info->fields['discount']+$rs_info->fields['amount']+$rs_info->fields['potongan'])));
			}			
						
			//echo $v.':'.$cost_dr[$k].':'.$cost_dr_after_discount.'<br>';
			
			// UPDATE bill_patient_row
			$record['coaid'] 				 = $coaid[$k];
			$record['coaid_cost'] 	 = $coaid_co[$k];
			$record['coaid_charges'] = $coaid_ch[$k];
			$record['doctor_id'] 	 	 = ($doctor_id[$k]=='')?'NULL':$doctor_id[$k];
			$record['cost_dr'] 			 = @intval($cost_dr_after_discount);
			$record['cost_dr_orig']  = @intval($cost_dr[$k]);
			$record['sales_rs'] 		 = @intval($v - $cost_dr_after_discount - $rs_info->fields['discount']);
			$record['sales_rs_orig'] = @intval($v - $cost_dr[$k]);
			$record['is_gross_net']	= $gross[$k];
			
			//echo $v.':'.$cost_dr_after_discount.':'.$rs_info->fields['discount'].'<br>';
			
			$sql = "SELECT * FROM bill_patient_row WHERE bprid='".$k."'";
			$rs_bpr  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getUpdateSql($rs_bpr, $record);
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
		
		// ------ Back to the list misc ------
		$arr_qs = $this->Q;
		$arr_qs['cmd'] = 'list_transaksi_all_print';
		unset($arr_qs['TMV3D']);
		$count = 0;
		foreach($arr_qs as $k => $v)
		{
			$tanda=($count==0)?'?':'&';
			$link .=$tanda.$k."=".$v;
			$count++;
		}
		$link .= MYSID;
		// ------ xxxxxxxxxxxxxxxxxxxxx ------
		
		die("<script language='javascript'>window.location.replace('".$link."');</script>");
	}/*}}}*/
	
	function sub_summary_cash_register($base) /*{{{*/
	{	
        	$is_excel = $this->get_var('is_excel');
        	$did = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
		$is_inp = $this->get_var('is_inp');
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
        	$dt = $this->_get_date_param();
        	$op_id = $this->get_var('op_id');        	


		set_time_limit(0);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror
        	
        	if($is_excel=="1"){        		
        		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=summary_cash_register.xls');
			$tpl = $base->_get_tpl('summary_cash_register.html');			
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);		
			$tpl->assign('STYLE.CSS' , $css);			
		}
		else{
			$tpl = $base->_get_tpl('summary_cash_register.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}
		
        	$tpl->defineDynamicBlock('row');
        	$tpl->defineDynamicBlock('row1');
        	$tpl->defineDynamicBlock('row2');
        	$tpl->defineDynamicBlock('row3');
        	$tpl->defineDynamicBlock('row4');
        	$tpl->defineDynamicBlock('row5');
        	$tpl->defineDynamicBlock('row6');
        	$tpl->defineDynamicBlock('row7');
        	$tpl->defineDynamicBlock('row8');
        	$tpl->defineDynamicBlock('row9');
        	$tpl->defineDynamicBlock('tgl');
        	
        	$dp  = new dateparse;

		$tpl->assign(array(
			'TITLE1'	=> 'Cash Register Summary Report',			
			'Tampil'	=> $base->getLang('Tampil'),
			'BULAN'		=> $base->getLang('Bulan'),
		));
		
		$tpl->Assign(array(
			'VOP'			=> "".$base->getLang('Petugas Kasir')." : ".$ops,
            		'V_D'           => $dt['d'],
            		'V_M'           => $dt['m'],
            		'V_Y'           => $dt['y'],
            		'V_D2'          => $dt['d2'],
            		'V_M2'          => $dt['m2'],
            		'V_Y2'          => $dt['y2'],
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
			'V_TOT_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$tot_cashdp)),
			'V_TOT_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$tot_ccdp)),
			'VTOTAL'		=> $this->format_money($base,$total),
			
			'V_ALL_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$all_cash)),
			'V_ALL_CC'		=> str_replace('Rp. ','',$this->format_money($base,$all_cc)),
			'V_ALL_INS'		=> str_replace('Rp. ','',$this->format_money($base,$all_ins)),
			'V_ALL_COMP'	=> str_replace('Rp. ','',$this->format_money($base,$all_comp)),
			'V_ALL_DP'		=> str_replace('Rp. ','',$this->format_money($base,$all_dp)),
			'V_ALL_UM_CASH'	=> str_replace('Rp. ','',$this->format_money($base,$all_cashdp)),
			'V_ALL_UM_CC'	=> str_replace('Rp. ','',$this->format_money($base,$all_ccdp)),
			'VTOT_ALL'		=> $this->format_money($base,$overall),
			'VRAWAT'		=> $vrawat,
			
			'PAGE'			=> $this->get_var('row')=='' ? 1 : $this->get_var('row')+1,
			'PAGES'			=> $pages,
			
			'Tanggal'		=> $base->getLang('Tanggal'),
			'CLOSE'			=> $base->getLang('Tutup'),
			'TTANGGAL'		=> $base->getLang('Tanggal'),
			'No. Kwitansi'		=> $base->getLang('No Kwitansi'),
			'No.RM'			=> $base->getLang('No.RM'),
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'Keterangan'	=> $base->getLang('Keterangan'),
			'Pembayaran Tagihan Pasien'=> $base->getLang('Pembayaran Tagihan Pasien'),
			'Penjamin'		=> $base->getLang('Penjamin'),
			'Dari DP'		=> $base->getLang('Dari DP'),
			'Pembayaran Uang Muka'	=> $base->getLang('Pembayaran Uang Muka'),
			'Kartu Kredit'	=> $base->getLang('Kartu Kredit'),
			'JUMLAH'		=> $base->getLang('JUMLAH'),
			'Halaman_ini'	=> $base->getLang('Halaman ini'),
			'Semua'			=> $base->getLang('Semua'),
			'Halaman'		=> $base->getLang('Halaman'),
			'dari'			=> $base->getLang('dari'),
			'Tutup'			=> $base->getLang('tutup'),
			'DAFTAR SEMUA TRANSAKSI MASUK DI KASIR'	=> $base->getLang('DAFTAR SEMUA TRANSAKSI MASUK DI KASIR'),
			'halaman_ini'	=> $base->getLang('halaman ini'),
		));
		
		
		
		if (!$m) 
			$m=date("m");
		if (!$y) 
			$y=date("Y");
		//echo"$m<br>";
		
		$d1=1;
		if (intval($y)%4==0) { //tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		//aldo
	    	$hariini = date("Y-m-d H:i:s");		
		//bulan&tahun
		$tgls .= "<select name=\"m\"  onchange=\"submit();\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    	$tgls .= "<select name=\"y\"  onchange=\"submit();\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	    	$tpl->Assign('BLN',$tgls);			    	
	    	$tpl->Assign('m',$m);
	    	$tpl->Assign('y',$y);
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
		
		// GET LENGTH DAY
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		//echo $day."<br>";
		
		$tpl->assign('COLS' , $day+2);
		
		//$base->db->debug =true;
		$i=1;
		$totcash = $totcredit = $totcheq = $ctotal = $totcash2 = $totcredit2 = $totcheq2 = $rtotal2 = 0;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('tgl', array(
				'TANGGAL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('tgl');
			
			$tg = $y."-".$m."-".$i;			
			$sql_credit = "SELECT SUM(a.credit) 
											FROM (
													-- cbid = 1
													SELECT SUM(a.credit)+SUM(a.debet)+SUM(a.bcacard) as credit
													FROM vbill_patient_payment_sum a
													WHERE DATE(pay_date) = '$tg'
													
													UNION ALL
													
													-- cbid = 2
													SELECT SUM(
																 (CASE WHEN pay_type = 2 AND a.cc_status = '1' THEN amount ELSE 0 END)+
																 (CASE WHEN pay_type = 2 AND a.cc_status = '2' THEN amount ELSE 0 END)+
																 (CASE WHEN pay_type = 2 AND a.cc_status = '3' THEN amount ELSE 0 END)) as credit
													FROM bill_patient_deposit a
													WHERE DATE(a.deposit_date) = '$tg'
													
													/*UNION ALL
													
													-- cbid = 3
													SELECT SUM(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
													FROM bill_patient_payback a
													WHERE a.bpayid IS NULL AND DATE(a.payback_date) = '$tg'*/
													
													UNION ALL
													
													-- cbid = 4
													SELECT SUM((CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) + 
																 (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) + 
																 (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END)) as credit
													FROM bill_patient_payback a,bill_patient_payment e
													WHERE a.bpayid IS NOT NULL AND a.bpayid=e.bpayid 
																AND DATE(a.payback_date) = '$tg'
													
													UNION ALL
													
													-- cbid = 5
													SELECT (CASE WHEN a.paytype=4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as credit
													FROM cashbank_inout a, cashbank_inoutdetail b
													WHERE a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0 AND a.is_closed='t' 
																AND DATE(a.cbidate) = '$tg'
											) a
			";			
			
			$sql_cash = "SELECT SUM(a.cash) 
										FROM (
													SELECT SUM(a.cash) as cash
													FROM vbill_patient_payment_sum a
													WHERE DATE(pay_date) = '$tg'
													
													UNION ALL
													
													SELECT SUM(CASE WHEN pay_type = 1 THEN amount ELSE 0 END) as cash
													FROM bill_patient_deposit a
													WHERE DATE(a.deposit_date) = '$tg'
													
													UNION ALL
													
													SELECT SUM(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
													FROM bill_patient_payback a
													WHERE a.bpayid IS NULL AND DATE(a.payback_date) = '$tg'
													
													UNION ALL
													
													SELECT (CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
													FROM cashbank_inout a, cashbank_inoutdetail b
													WHERE a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0 AND a.is_closed='t' 
																AND DATE(a.cbidate) = '$tg'
										) a";
										
			$sql_transfer = "SELECT SUM(a.transfer) 
												FROM (
														-- cbid : 1
														SELECT SUM(a.transfer) as transfer
														FROM vbill_patient_payment_sum a
														WHERE DATE(pay_date) = '$tg'
														
														UNION ALL
																																								
														-- cbid : 2
														SELECT SUM(CASE WHEN pay_type = 3 THEN amount ELSE 0 END) as transfer -- dp transfer
														FROM bill_patient_deposit a
														WHERE DATE(a.deposit_date) = '$tg'
																																								
														UNION ALL
																						 
														-- cbid : 3                                   
														SELECT SUM(CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as transfer
														FROM bill_patient_payback a
														WHERE a.bpayid IS NULL AND DATE(a.payback_date) = '$tg'
																																								
														/*UNION ALL
																																								
														SELECT (CASE WHEN a.paytype=1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) as cash
														FROM cashbank_inout a, cashbank_inoutdetail b
														WHERE a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0 AND a.is_closed='t' 
																	AND DATE(a.cbidate) = '$tg'*/
                                        ) a";
			
			$sql_cash2 = "SELECT SUM(CASE WHEN a.pay_type = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as cash
										FROM bill_patient_payback a
										WHERE a.bpayid IS NULL AND DATE(a.payback_date) = '$tg'";		
										
			$sql_credit2 = "SELECT SUM((CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) + 
														 (CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) + 
														 (CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END)) as credit
											FROM bill_patient_payback a,bill_patient_payment e
											WHERE a.bpayid IS NOT NULL AND a.bpayid=e.bpayid 
														AND DATE(a.payback_date) = '$tg'";	
			
			$sql_transfer2 = "SELECT SUM(CASE WHEN a.pay_type = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) as transfer
												FROM bill_patient_payback a
												WHERE a.bpayid IS NULL AND DATE(a.payback_date) = '$tg'";	
			
			$cash = $base->dbGetOne($sql_cash); $totcash += $cash;
			$credit = $base->dbGetOne($sql_credit); $totcredit += $credit;
			$cheque = $base->dbGetOne($sql_transfer); $totcheq += $cheque;
			$ctotal += $cash+$credit+$cheque;
			
			$cash2 = $base->dbGetOne($sql_cash2); $totcash2 += $cash2;
			$credit2 = $base->dbGetOne($sql_credit2); $totcredit2 += $credit2;
			$cheque2 = $base->dbGetOne($sql_transfer2); $totcheq2 += $cheque2;
			$rtotal2 += $cash2+$credit2+$cheque2;			
			
			#$cash2=0;
			#$credit2=0;
			#$cheque2=0;
			
			$sub[$i] = $cash+$credit+$cheque;
			$sub2[$i] = $cash2+$credit2+$cheque2;
			#$total[$i] = $sub[$i]-$sub2[$i];
			$total[$i] = $sub[$i];
			
			if($cash!="")
				$cash= $this->format_money($base,$cash);
			else
				$cash= "0";
			if($credit!="")
				$credit = $this->format_money($base,$credit);
			else
				$credit = "0";
			if($cheque!="")
				$cheque = $this->format_money($base,$cheque);
			else
				$cheque = "0";		
			
			if($cash2!="")
				$cash2= $this->format_money($base,$cash2);
			else
				$cash2= "0";
			if($credit2!="")
				$credit2 = $this->format_money($base,$credit2);
			else
				$credit2 = "0";
			if($cheque2!="")
				$cheque2 = $this->format_money($base,$cheque2);
			else
				$cheque2 = "0";
			
			if($sub[$i]!="0" || $sub[$i]!=""){
				$sub[$i] = $this->format_money($base,$sub[$i]);				
			}
			else{
				$sub[$i] = "0";
			}
							
			if($sub2[$i]!=0 || $sub2[$i]!="")
				$sub2_[$i] = $this->format_money($base,$sub[$i]);
			else
				$sub_[$i] = "0";
			
			//$subtot[$i]=$subtot[$i]+$sub[$i];
			
			if($total[$i]!="" || $total[$i]!="0")
				$total_[$i] = $this->format_money($base,$total[$i]);
			else
				$total_[$i]="0";
			
			$tpl->assignDynamic('row1',array('VCASH' => $cash));
			$tpl->parseConcatDynamic('row1');
			
			$tpl->assignDynamic('row2',array('VCREDIT' => $credit));
			$tpl->parseConcatDynamic('row2');
			
			$tpl->assignDynamic('row3',array('VCHEQUE' => $cheque));
			$tpl->parseConcatDynamic('row3');
			
			$tpl->assignDynamic('row4',array('VSUBTOTAL' => $sub[$i]));
			$tpl->parseConcatDynamic('row4');									
			
			$tpl->assignDynamic('row5',array('VCASH2' => $cash2));
			$tpl->parseConcatDynamic('row5');									
			
			$tpl->assignDynamic('row6',array('VCREDIT2' => $credit2));
			$tpl->parseConcatDynamic('row6');									
			
			$tpl->assignDynamic('row7',array('VCHEQUE2' => $cheque2));
			$tpl->parseConcatDynamic('row7');
			
			$tpl->assignDynamic('row8',array('VSUBTOTAL2' => $sub2[$i]));
			$tpl->parseConcatDynamic('row8');
			
			$tpl->assignDynamic('row9',array('VTOTAL' => $total_[$i]));
			$tpl->parseConcatDynamic('row9');			
		}		
		
		if($cash!="")
				$cash= $this->format_money($base,$cash);
			else
				$cash= "0";
				
		$totcash = ($totcash!="") ? $this->format_money($base,$totcash) : "0";
		$totcredit = ($totcredit!="") ? $this->format_money($base,$totcredit) : "0";
		$totcheq = ($totcheq!="") ? $this->format_money($base,$totcheq) : "0";
		$ctotal = ($ctotal!="") ? $this->format_money($base,$ctotal) : "0";
		
		$totcash2 = ($totcash2!="") ? $this->format_money($base,$totcash2) : "0";
		$totcredit2 = ($totcredit2!="") ? $this->format_money($base,$totcredit2) : "0";
		$totcheq2 = ($totcheq2!="") ? $this->format_money($base,$totcheq2) : "0";
		$rtotal2 = ($rtotal2!="") ? $this->format_money($base,$rtotal2) : "0";
		
		$tpl->assign(array(
				'VTOTCASH'			=>	$totcash,
				'VTOTCREDIT'		=>	$totcredit,
				'VTOTCHEQUE'		=>	$totcheq,
				'VCTOTAL'				=>	$ctotal,
				
				'VTOTCASH2'			=>	$totcash2,
				'VTOTCREDIT2'		=>	$totcredit2,
				'VTOTCHEQUE2'		=>	$totcheq2,
				'VRTOTAL2'			=>	$rtotal2,
				
				'VNETTOTAL'			=>	$ctotal,
		));

		if($this->use_db_mirror == 't') {
                        $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
                        $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
                        $base->db = $db; // kembalikan variabel $base->db ke state awal
                }
		
		$this->tpl = $tpl;

	}/*}}}*/


    // }}}

    // {{{ sub_list_transaksi_payment()

    /**
     * -- USELESS ---
     */
  function &sub_list_transaksi_payment(&$base)/*{{{*/
  {
    $tpl = $base->_get_tpl('kasir_list_transaksi_any.html');
    $tpl->defineDynamicBlock(array('row'));

    $dt = $this->_get_date_param();
    $dp  = new dateparse;

    $addsql = "";
    $create_id = @intval($this->get_var('create_id',0));
    if ($create_id != '')
    {
      $addsql = " AND a.create_id=$create_id";
    }

    //static
    $tpl->assign(array(
      'LST_TITLE'  => $base->getLang('List Pembayaran Tagihan Pasien'),
      'TGL1' => $dp->isodate2string($dt['start']),
      'TGL2' => $dp->isodate2string($dt['end'])
    ));

    $sqlsum = "SELECT
                  SUM(a.amount)
               FROM bill_patient_payment a
               WHERE
                  date(a.pay_date) >= '{$dt['start']}' AND
                  date(a.pay_date) <= '{$dt['end']}' $addsql";
    $allsum = $base->dbGetOne($sqlsum);


    $sql = "SELECT
              a.*,
              myconcats(b.name_real,b.name_marga) as namap,
							c.regpid
            FROM bill_patient_payment a,person b,bill_patient c
            WHERE
              a.create_id=b.pid AND a.bpid=c.bpid AND
              date(a.pay_date) >= '{$dt['start']}' AND date(a.pay_date) <= '{$dt['end']}' $addsql
            ORDER BY a.pay_date";

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    $subtot = 0;
    while (!$rs->EOF)
    {
      $jum = @floatval($rs->fields['amount'])- @floatval($rs->fields['depo_amount']);
      if ($jum < 0) $jum = 0;
      elseif ($jum > floatval($rs->fields['amount'])) $jum = floatval($rs->fields['amount']);

      $depo = floatval($rs->fields['depo_amount']);
      if ($depo > floatval($rs->fields['amount'])) $depo = floatval($rs->fields['amount']);
      $tpl->assignDynamic('row', array(
        'VNO'      => $this->get_kwitansi_id($rs->fields['bpayid']),
        'VTGL'     => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
        'VPETUGAS' => $rs->fields['namap'],
        'VREGPID'  => $this->get_admit_id($rs->fields['regpid']),
        'VDEPO'    => $this->format_money($base,$depo),
        'VBAYAR'   => $this->format_money($base,$jum),
        'VSUBTOT'  => $this->format_money($base,$rs->fields['amount'])
      ));
      $tpl->parseConcatDynamic('row');
      $subtot += floatval($rs->fields['amount']);
      $rs->moveNext();
    }

    $tpl->Assign(array(
        'VSUBTOTAL' => $this->format_money($base,$subtot),
        'VTOTAL'    => $this->format_money($base,$allsum)
    ));
    $this->tpl = $tpl;
    return $tpl;
  }
    // }}}
    // {{{ sub_list_transaksi_deposit()

    /**
     * Daftar uang muka yang masuk.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @see _get_date_param()
     */
    function &sub_list_transaksi_deposit(&$base)
    {
        $isPrintable = (bool) $this->get_var('printable', 0);

        $tplFile = 'kasir_list_transaksi_dp.html';
        if ($isPrintable) {
            $tplFile = 'kasir_list_transaksi_dp_print.html';
        }

        $tpl = $base->_get_tpl($tplFile);
        $tpl->defineDynamicBlock(array('row'));

        $dt = $this->_get_date_param();
        $dp  = new dateparse;

        $addsql = '';
        $create_id = (int) $this->get_var('create_id', 0);
        if ($create_id) {
            $addsql = ' AND a.create_id = ' . $create_id;
        }

        $sqlsum = 'SELECT ' .
                    'SUM(a.amount) ' .
                    'FROM bill_patient_deposit a ' .
                  'WHERE ' .
                    'date(a.deposit_date) >= \'' . $dt['start'] . '\' AND ' .
                    'date(a.deposit_date) <= \'' . $dt['end'] . '\' ' .
                    $addsql;
        $allsum = $base->dbGetOne($sqlsum);


        $sql = 'SELECT ' .
                 'a.*, myconcats(b.name_real,b.name_marga) as namap, ' .
                 'c.name_real ' .
               'FROM bill_patient_deposit a, person b, person c ' .
               'WHERE ' .
                 'a.create_id = b.pid AND a.pid = c.pid AND ' .
                 'date(a.deposit_date) >= \'' . $dt['start'] . '\' AND ' .
                 'date(a.deposit_date) <= \'' . $dt['end'] . '\' ' .
                 $addsql .
               'ORDER BY a.deposit_date';

        if ($isPrintable) {
            $rs =& $base->dbQuery($sql);
        } else {
            // Build navigation links.
            $navbar = new TeraNavbar($base);
            $rs = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $navbar->getlinks("all", "on");
            if (is_array($links)) {
                $tpl->assign('PREVNEXT', implode('&nbsp;&nbsp;', $links));
            } else {
                $tpl->assign('PREVNEXT', '');
            }
        }

        if ($rs->EOF) {
            $tpl->assign('row', '');
        }

        $subtot = 0;
        $totCash = $totCC;
        $i = 0;
        while ($row = $rs->fetchRow()) {
            $vAmtCash = $vAmtCC = '';
            if ($rs->fields['cc_id']) {
                $vAmtCC = Modules::format_money($base, $row['amount']);
                $totCC += $row['amount'];
            } else {
                $vAmtCash = Modules::format_money($base, $row['amount']);
                $totCash += $row['amount'];
            }

            if ($isPrintable) {
                $bgcolor = $i % 2 ?  '#F0F0F0' : '#FFFFFF';
            }

            $tpl->assignDynamic('row', array(
                'V_BGCOLOR'     => $bgcolor,
                'VNO'           => 'DP'.$this->get_kwitansi_id($row['bpdid']),
                'VTGL'          => $dp->dbtstamp2stringlong($row['deposit_date']),
                'VPASIEN'       => $row['name_real'],
                'VPID'          => $this->get_medical_record_id($row['pid']),
                'V_AMT_CASH'    => $vAmtCash,
                'V_AMT_CC'      => $vAmtCC
            ));

            $tpl->parseConcatDynamic('row');
            $subtot += floatval($row['amount']);
            $i++;
        }

        $casher = '<i>SEMUA</i>';
        if ($this->get_var('create_id', 0) != 0) {
            $casher = $base->dbGetOne('SELECT name_real '.
                                      'FROM v_petugas_kasir ' .
                                      'WHERE create_id = ' . $this->get_var('create_id'));
        }

        if ($isPrintable) {
            $allsum = $subtot;
        }

        $tpl->Assign(array(
            'V_D'           => $dt['d'],
            'V_M'           => $dt['m'],
            'V_Y'           => $dt['y'],
            'V_D2'          => $dt['d2'],
            'V_M2'          => $dt['m2'],
            'V_Y2'          => $dt['y2'],
            'V_TIPE'        => $this->get_var('tipe', 1),
            'V_CREATE_ID'   => $this->get_var('create_id', 0),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'SID'           => MYSID,
            'LST_TITLE'     => $base->getLang('Daftar Pembayaran Uang Muka Pasien'),
            'TGL1'          => $dp->isodate2string($dt['start']),
            'TGL2'          => $dp->isodate2string($dt['end']),
            'V_CASHER'      => $casher,
            'V_TOT_CASH'    => Modules::format_money($base, $totCash),
            'V_TOT_CC'      => Modules::format_money($base, $totCC),
            'VSUBTOTAL'     => $this->format_money($base,$subtot),
            'VTOTAL'        => $this->format_money($base,$allsum)
        ));

        $this->tpl = $tpl;
        return $tpl;
    }

    // }}}
    // {{{ sub_list_transaksi_payback()

    /**
     * Daftar uang muka yang dikembalikan.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @see _get_date_param()
     */
    function &sub_list_transaksi_payback(&$base)
    {
        $isPrintable = (bool) $this->get_var('printable', 0);

        $tplFile = 'kasir_list_transaksi_payback.html';
        if ($isPrintable) {
            $tplFile = 'kasir_list_transaksi_payback_print.html';
        }

        $tpl =& $base->_get_tpl($tplFile);
        $tpl->defineDynamicBlock('row');
        $date = $this->_get_date_param();

        $addSQL = '';
        $create_id = $this->get_var('create_id', '');
        if (!empty($create_id)) {
            $addSQL = ' AND payback_by = ' . $create_id;
        }

        $sql = 'SELECT SUM(amount) FROM bill_patient_payback ' .
               'WHERE date(payback_date) >= \'' . $date['start'] . '\' AND ' .
                     'date(payback_date) <= \'' . $date['end'] . '\' ' .
               $addSQL;

        $totalAll = $base->dbGetOne($sql);

        $sql = 'SELECT ' .
                 'a.*, myconcats(b.name_real,b.name_marga) as namap, c.name_real ' .
               'FROM ' .
                 'bill_patient_payback a, person b, person c ' .
               'WHERE ' .
                  'a.create_id = b.pid AND a.pid = c.pid AND ' .
                  'date(a.payback_date) >= \'' . $date['start'] . '\' AND ' .
                  'date(a.payback_date) <= \'' . $date['end'] . '\' ' .
                  $addSQL . ' ' .
               'ORDER BY a.payback_date';

        if ($isPrintable) {
            $res = $base->dbQuery($sql);
        } else {
            $navbar = new TeraNavbar($base);
            $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $navbar->getlinks("all", "on");
            if (is_array($links)) {
                $tpl->assign('PREVNEXT', implode('&nbsp;&nbsp;', $links));
            } else {
                $tpl->assign('PREVNEXT', '');
            }
        }

        if ($res->EOF) {
            $tpl->assign('row', '');
        }

        $dp = new DateParse;
        $subtot = 0;
        $i = 0;
        while ($row = $res->fetchRow()) {
            if ($isPrintable) {
                $bgcolor = $i % 2 ?  '#F0F0F0' : '#FFFFFF';
            }

            $tpl->assignDynamic('row', array(
                'V_BGCOLOR' => $bgcolor,
                'VTGL'      => $dp->dbtstamp2stringlong($row['payback_date']),
                'VPASIEN'   => $row['name_real'],
                'VPID'      => $this->get_medical_record_id($row['pid']),
                'V_AMT'     => Modules::format_money($base, $row['amount']),
            ));
            $tpl->parseConcatDynamic('row');
            $subtot += (float) $row['amount'];
            $i++;
        }

        $casher = '<i>SEMUA</i>';
        if ($this->get_var('create_id', 0) != 0) {
            $casher = $base->dbGetOne('SELECT name_real '.
                                      'FROM v_petugas_kasir ' .
                                      'WHERE create_id = ' . $this->get_var('create_id'));
        }

        $tpl->Assign(array(
            'V_D'           => $date['d'],
            'V_M'           => $date['m'],
            'V_Y'           => $date['y'],
            'V_D2'          => $date['d2'],
            'V_M2'          => $date['m2'],
            'V_Y2'          => $date['y2'],
            'V_TIPE'        => $this->get_var('tipe', 1),
            'V_CREATE_ID'   => $this->get_var('create_id', 0),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'SID'           => MYSID,
            'LST_TITLE'     => 'Daftar Pengembalian Uang Muka',
            'V_CASHER'      => $casher,
            'TGL1'          => $dp->isodate2string($date['start']),
            'TGL2'          => $dp->isodate2string($date['end']),
            'VSUBTOTAL'     => $this->format_money($base, $subtot),
            'VTOTAL'        => $this->format_money($base, $totalAll)
        ));

        $this->tpl =& $tpl;
        return $tpl;
    }
	
	function sub_pendapatan_poliklinik($base)
	{
		$tpl = $base->_get_tpl('pendapatan_poliklinik.html');		
		$act = $this->get_var('act');
		switch($act)
		{
			case 'poli' :	$act = 'poli';
							$jcmd = 'list_transaksi_poli';
							break;
			case 'igd'	:	$act = 'igd';
							$jcmd = 'list_transaksi_igd';
							break;
			case 'inap'	:	$act = 'inap';
							$jcmd = 'list_transaksi_inap';
							break;
			default		:	$act = 'poli';
							$jcmd = 'list_transaksi_poli';
							break;
		}
		
		$date = array();
		$this->_fill_dynamic_param($base, $tpl, $date);
		
		$sql = "SELECT * FROM(
					SELECT 	DISTINCT name_real, create_id FROM v_petugas_kasir 
					WHERE	(create_time BETWEEN '".$date['start']."' AND '".$date['end']."')
							AND create_id=".$_SESSION['userdata']->pid."
				)x ORDER BY x.name_real";
        $rs = $rss = $base->dbquery($sql);
		
		if($rs->EOF) { 
			$vkasir = "".$base->getLang('Tidak Ada Petugas').".";			
		} else {
			$vkasir = $rs->fields['name_real'];			
		}	
		
		$tpl->assign(array(
			'VKASIR'	=> $vkasir,
			'PID'		=> $rs->fields['create_id'],
			'ACT'		=> $act,
			'JCMD'		=> $jcmd,
			'LIST_TRANSAKSI_PEMBAYARAN_PASIEN'=> $base->getlang('LIST TRANSAKSI PEMBAYARAN PASIEN'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'Dari_Jam'=>$base->getlang('Dari Jam'),
			'Petugas_Kasir'=>$base->getlang('Petugas Kasir'),
			'Petugas'=>$base->getlang('Petugas'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Petugas_Untuk_Perioda_Tanggal_dan_Jam_ini'=>$base->getlang('tidak ada petugas untuk perioda tgl dan jam ini'),
			'SID'       => MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_list_transaksi_inap($base)
	{
		$tpl = $base->_get_tpl('kasir_list_transaksi_inap.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->_get_date_param();
		$p = $this->Q;
		
		$sql = "				
				SELECT c.current_dept_nr,c.doctor_id,d.pid,d.name_real
						, f.hnsid,a.*,0 as cashdp,0 as creditdp
				FROM vbill_patient_payment_sum a 
						RIGHT JOIN bill_patient_payment g ON (a.bpayid=g.bpayid),bill_patient b
					, regpatient c, person d, hotel_bed e, hotel_room f
				WHERE b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid
					AND c.current_bed_nr=e.hbid AND e.hrid=f.hrid
					AND a.pay_date between '".$dt['start']."' and '".$dt['end']."' 
					and c.is_inpatient='t'
					AND a.create_id=".$_SESSION['userdata']->pid."
				ORDER BY pay_date
				";
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		else
		{
			$no = 1;$vt=0;
			while(!$rs->EOF)
			{
				switch($rs->fields['hnsid'])
				{
					case 1 :	$satu = 'v'; // SKN	
								break;
					case 2 :	$dua = 'v'; // IQM	
								break;
					case 3 :	$tiga = 'v'; // AMN	
								break;
					case 4 :	$empat = 'v'; // HSN	
								break;
					case 5 :	$empat = 'v'; // SYF -- 5 HSN 2	
								break;
					case 6 :	$enam = 'v'; // AFH	
								break;
					case 7 :	$lima = 'v'; // RB	-- 7 SYF
								break;
					case 8 :	$salapan = 'v'; // OK -- 8  ICU	
								break;
					case 9 :	$tujuh = 'v'; // ICU -- 9 RB	
								break;
					case 10 :	$dalapan = 'v'; // LAIN2 -- 10 OK
								break;								
					case 11 :	$sapuluh = 'v'; // LAIN2	
								break;
					case 12 :	$sapuluh = 'v'; // LAIN2	
								break;
					case 13 :	$sapuluh = 'v'; // LAIN2
								break;								
				}
				
				$vt += @intval($rs->fields['cash']);
							
				$tpl->assignDynamic('row',array(
					'NO'		=>	$no++,
					'NP'		=>	$rs->fields['name_real'],
					'RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'1'			=>	$satu,
					'2'			=>	$dua,
					'3'			=>	$tiga,
					'4'			=>	$empat,
					'5'			=>	$lima,
					'6'			=>	$enam,
					'7'			=>	$tujuh,
					'8'			=>	$dalapan,
					'9'			=>	$salapan,
					'10'		=>	$sapuluh,
					'IT'		=>	$this->format_money($base,@intval($rs->fields['cash']) + @intval($rs->fields['downpayment']) + @intval($rs->fields['credit'])),
					'IUM'		=>	$this->format_money($base,@intval($rs->fields['downpayment'])),
					'T'			=>	$this->format_money($base,@intval($rs->fields['cash'])),
					'K'			=>	$this->format_money($base,@intval($rs->fields['credit'])),
					'KET'		=>	'',	
				));
				
				$satu=$dua=$tiga=$empat=$lima=$enam=$tujuh=$dalapan=$salapan=$sapuluh='';
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
        
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'JAM'		=>	$p['h'].':'.$p['i'].' - '.$p['h2'].':'.$p['i2'],
			'TGL'		=>	$dp->dbtstamp2string($p['y'].'-'.$p['m'].'-'.$p['d']),
			'VT'		=>	$this->format_money($base, $vt),
			'SUPERMAN'	=>	$base->dbGetOne("select data from configs_rs where confname='supervisor'"),
			'VKASIR'	=>	$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
			
			'Menerima Setoran'	=> $base->getLang('Menerima Setoran'),
			'Mengetahui'		=> $base->getLang('Mengetahui'),
			'Kasir'				=> $base->getLang('Kasir'),
			//'RS IBU DAN ANAK BRAWIJAYA'	=> $base->getLang('Rumah Sakit IBU DAN ANAK'),
			'SETORAN KASIR RAWAT INAP'	=> $base->getLang('SETORAN KASIR RAWAT INAP'),
			'Ruangan'			=> $base->getLang('Ruangan'),
			'Nama Pasien'		=> $base->getLang('Nama Pasien'),
			'Pembayaran'		=> $base->getLang('Pembayaran'),
			'Tagihan'			=> $base->getLang('Tagihan'),
			'Tunai'				=> $base->getLang('Tunai'),
			'Kredit'			=> $base->getLang('Kredit'),
			'Ket'				=> $base->getLang('Ket'),
			'No. RM'			=> $base->getLang('No. RM'),
			'LAIN2'				=> $base->getLang('LAIN-lain'),
			'Rawat Inap'		=> $base->getLang('Rawat Inap'),
			'Uang Muka'			=> $base->getLang('Uang Muka'),
			'TANGGAL'			=> $base->getLang('TANGGAL'),
			'JAM '				=> $base->getLang('jam'),
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_list_transaksi_igd($base)
	{
		$tpl = $base->_get_tpl('kasir_list_transaksi_igd.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->_get_date_param();
		$p = $this->Q;
		
		$sql = "SELECT c.current_dept_nr
				   , d.name_real,c.reg_date,b.bill_date,a.cash,a.credit
			FROM vbill_patient_payment_sum a,bill_patient b
				 ,regpatient c, person d
			WHERE b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid
				  and pay_date between '".$dt['start']."' and '".$dt['end']."' 
				  AND c.is_inpatient='f' AND a.create_id=".$_SESSION['userdata']->pid;
		$rs = $base->dbQuery($sql);		  
		
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		else
		{
			$no = 1;
			$vt = $vkc = $vtot = 0;
			while(!$rs->EOF)
			{
				$vt += @intval($rs->fields['cash']);
				$vkc += @intval($rs->fields['credit']);
				$tot = @intval($rs->fields['cash']) + @intval($rs->fields['credit']);
				$vtot += $tot;
				
				$tpl->assignDynamic('row',array(
					'NO'	=>	$no++,
					'NP'	=>	$rs->fields['name_real'],
					'AP'	=>	$base->dbGetOne('select name_short from department where did='.$rs->fields['current_dept_nr']),
					'TM'	=>	$dp->dbtstamp2stringlong($rs->fields['reg_date']),
					'TB'	=>	$dp->dbtstamp2stringlong($rs->fields['bill_date']),
					'T'		=>	$this->format_money($base, @intval($rs->fields['cash'])),
					'KC'	=>	$this->format_money($base, @intval($rs->fields['credit'])),
					'TOT'	=>	$this->format_money($base, tot),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();			
			}		
		}
		
        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'VDATE'			=>	$dt['start'].' - '.$p['h2'].':'.$p['i2'].':00',
			'VKASIR'		=>	$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
			'VT'			=>	$this->format_money($base, $vt),
			'VKC'			=>	$this->format_money($base, $vkc),
			'VTOT'			=>	$this->format_money($base, $vtot),
			'NOW'			=>	$dp->dbtstamp2string(date('Y-m-d')),
			
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'Asal Pasien'	=> $base->getLang('Asal Pasien'),
			'Tgl Masuk'		=> $base->getLang('Tanggal Masuk'),
			'Tgl Bayar'		=> $base->getLang('Tgl Bayar'),
			'Cara Pembayaran'	=> $base->getLang('tipe Pembayaran'),
			'Tunai'			=> $base->getLang('Tunai'),
			'Kartu Kredit'	=> $base->getLang('Kartu Kredit'),
			'Jumlah'		=> $base->getLang('Jumlah'),
			'Kasir'			=> $base->getLang('Kasir'),
			
			//'RUMAH SAKIT IBU DAN ANAK BRAWIJAYA'	=> $base->getLang('RUMAH SAKIT IBU DAN ANAK'),
			'PENDAPATAN INSTALASI GAWAT DARURAT'	=> $base->getLang('PENDAPATAN IGD'),
			'TANGGAL'		=> $base->getLang('TANGGAL'),
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_list_transaksi_poli($base)
	{		
		$tpl = $base->_get_tpl('kasir_list_transaksi_poli.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->_get_date_param();
		$p = $this->Q;

	/*
		$sqladd = " AND create_id=".$_SESSION['userdata']->pid;		
		$sql = "SELECT *
				FROM (
					SELECT 	c.current_dept_nr,c.doctor_id,d.pid,d.name_real,a.*,0 as cashdp,0 as creditdp
					FROM	vbill_patient_payment_sum a,bill_patient b,regpatient c, person d
					WHERE   b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid 
				UNION ALL
					SELECT 	NULL AS current_dept_nr,NULL AS doctor_id,d.pid,d.name_real,bpdid,NULL as bpayid,deposit_date as pay_date 
							,0 as cash,0 as credit
							,0 as insurance,0 as company,0 as downpayment 
							,a.create_id
							,CASE WHEN cc_id is null THEN amount ELSE 0 END as cashdp
							,CASE WHEN cc_id is not null THEN amount ELSE 0 END as creditdp
					FROM bill_patient_deposit a,person d
					WHERE a.pid=d.pid
				)a
				WHERE pay_date between '".$dt['start']."' and '".$dt['end']."' 
				$sqladd 
				ORDER BY pay_date";		
				*/
		$sql = "
				SELECT c.current_dept_nr,count(c.current_dept_nr) as jml_pasien
						,sum(a.cash) as cash,sum(a.credit) as credit
				FROM vbill_patient_payment_sum a,bill_patient b
						,regpatient c, person d
				WHERE b.bpid=a.bpid and c.regpid=b.regpid and d.pid=c.pid
						and pay_date between '".$dt['start']."' and '".$dt['end']."'
						AND c.is_inpatient='f' AND a.create_id=".$_SESSION['userdata']->pid."
				group by c.current_dept_nr
				"; //echo $sql;
		$rs = $base->dbQuery($sql);
		if($rs->EOF) 
			$tpl->assign('row',''.$base->getLang('Tidak Ada Data Transaksi').'');
			
		$i = 1;
		$vjp = $vt = $vkc = $vtot = 0;
		$name_short = '';		
		while(!$rs->EOF)
		{	
			$cash = @intval($rs->fields['cash']);
			$credit = @intval($rs->fields['credit']);
			$tot = @intval($cash + $credit);
			
			$vjp += @intval($rs->fields['jml_pasien']);
			$vt += $cash;
			$vkc += $credit;
			$vtot += $tot;
			
			$tpl->assignDynamic('row',array(
				'NO'				=>	$i++,
				'NP'				=>	$base->dbGetOne('select name_short from department where did='.$rs->fields['current_dept_nr']),
				'JP'				=>	@intval($rs->fields['jml_pasien']),
				'T'					=>	$this->format_money($base, $cash),
				'KC'				=>	$this->format_money($base, $credit),
				'TOT'				=>	$this->format_money($base, $tot),
			)); 
			
			$name_short = $rs->fields['current_dept_nr'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$sqm = "select amount from kasir_modal where date(input_date)='".$p['y'].'-'.$p['m'].'-'.$p['d']."' and kasir=".$_SESSION['userdata']->pid;
		$rm = $base->dbQuery($sqm);
		$modal = @intval($rm->fields['amount']);
		
        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'VKASIR'			=>	$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
			'VDATE'				=>	$dp->dbtstamp2string($p['y'].'-'.$p['m'].'-'.$p['d']).' '.$p['h'].':'.$p['i'].' - '.$p['h2'].':'.$p['i2'],
			'VMODAL'			=>	$this->format_money($base, $modal),
			
			'VJP'				=>	$this->format_money($base, $vjp),
			'VT'				=>	$this->format_money($base, $vt),
			'VKC'				=>	$this->format_money($base, $vkc),
			'VTOT'				=>	$this->format_money($base, $vtot),
			
			'VTOT_P'			=>	$this->format_money($base, $vtot + $modal),
			
			'VM'				=>	$this->format_money($base, $modal),
			'VPT'				=>	$this->format_money($base, $vt),
			'VTC'				=>	$this->format_money($base, $vt + $modal),
			'VCC'				=>	$this->format_money($base, $vkc),
			'VTCC'				=>	$this->format_money($base, $vkc + $vt + $modal),
			
			'Nama Pelayanan'	=> $base->getLang('Nama Pelayanan'),
			'Jml Pasien'		=> $base->getLang('Jml Pasien'),
			'JenisPembayaran'	=> $base->getLang('Jenis Pembayaran'),
			'Tunai'				=> $base->getLang('Tunai'),
			'Kredit Card'		=> $base->getLang('kartu Kredit'),
			'Kasir'				=> $base->getLang('Kasir'),
			'Berkas'			=> $base->getLang('Berkas'),
			'Modal'				=> $base->getLang('Modal'),
			'Pendapatan Tunai'	=> $base->getLang('Pendapatan Tunai'),
			'MODAL'				=> $base->getLang('MODAL'),
			'PENDAPATAN'		=> $base->getLang('PENDAPATAN'),
			//'RUMAH SAKIT IBU DAN ANAK BRAWIJAYA'=> $base->getLang('RUMAH SAKIT IBU DAN ANAK'),
			'PENDAPATAN POLIKLINIK'	=> $base->getLang('PENDAPATAN POLIKLINIK'),
			
		));
		
		$this->tpl = $tpl;
	}

    // }}}
    // {{{ _fill_dynamic_param()

    /**
     * Fill template variables.
     *
     * @param object $base An instance of Base object.
     * @param object $tpl An instance of Template object.
     *
     * @access private
     */
    function _fill_dynamic_param($base,&$tpl,&$date)
    {
        $dp= new dateparse;
        $d = $this->get_var('d',date('d'));
        $m = $this->get_var('m',date('m'));
        $y = $this->get_var('y',date('Y'));
		$h = $this->get_var('h',date('H'));
		$i = $this->get_var('i',date('i'));
        $d2= $this->get_var('d2',date('d'));
        $m2= $this->get_var('m2',date('m'));
        $y2= $this->get_var('y2',date('Y'));
		$h2 = $this->get_var('h2',date('H'));
		$i2 = $this->get_var('i2',date('i'));

	//start cv 200415
        $shift = $this->get_var('shift','0');
        if($shift!='' || $shift!='0'){
            if($shift==1){
                $h = '00';
                $i = '00';
                $h2 = '07';
                $i2 = '00';
            }
            if($shift==2){
                $h = '07';
                $i = '00';
                $h2 = '14';
                $i2 = '00';
            }
            if($shift==3){
                $h = '14';
                $i = '00';
                $h2 = '21';
                $i2 = '00';
            }
            if($shift==4){
                $h = '21';
                $i = '00';
                $h2 = '24';
                $i2 = '00';
            }
        }
        //end cv 200415

        $tpl->Assign(array(
            'DAYS'   => $dp->get_combo_option_date($d),
            'MONTHS' => $dp->get_combo_option_month_long($m),
            'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'HOURS'   	=> $dp->get_combo_option_hour($h),
			'MINUTES'   => $dp->get_combo_option_minute($i),
			
            'DAYS2'  => $dp->get_combo_option_date($d2),
            'MONTHS2'=> $dp->get_combo_option_month_long($m2),
            'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'HOURS2'   	=> $dp->get_combo_option_hour($h2),
			'MINUTES2' 	=> $dp->get_combo_option_minute($i2),
        ));
		if($shift!='0' || $shift!=''){
            		$date['start'] = $y."-".$m."-".$d." ".$h.":".$i.":01";
        	}else{
            		$date['start'] = $y."-".$m."-".$d." ".$h.":".$i.":00";
        	}
		//$date['start'] = $y."-".$m."-".$d." ".$h.":".$i.":00";
		$date['end'] = $y2."-".$m2."-".$d2." ".$h2.":".$i2.":00";
    }

    // }}}
    // {{{ _get_date_param()

    /**
     * Get date params.
     *
     * @access private
     */
    function _get_date_param()
    {
        $d = $this->get_var('d',date('d'));
        $m = $this->get_var('m',date('m'));
        $y = $this->get_var('y',date('Y'));
        $d2= $this->get_var('d2',date('d'));
        $m2= $this->get_var('m2',date('m'));
        $y2= $this->get_var('y2',date('Y'));
		$h= $this->get_var('h',date('H'));
        $i= $this->get_var('i',date('i'));
		$h2= $this->get_var('h2',date('H'));
        $i2= $this->get_var('i2',date('i'));
	
	//start cv 200415
        $shift = $this->get_var('shift','0');
        if($shift!='' || $shift!='0'){
            if($shift==1){
                $h = '00';
                $i = '00';
                $h2 = '07';
                $i2 = '00';
            }
            if($shift==2){
                $h = '07';
                $i = '00';
                $h2 = '14';
                $i2 = '00';
            }
            if($shift==3){
                $h = '14';
                $i = '00';
                $h2 = '21';
                $i2 = '00';
            }
            if($shift==4){
                $h = '21';
                $i = '00';
                $h2 = '24';
                $i2 = '00';
            }
        }
        //end cv 200415

		//print_r($this->Q);
        return array(
            'start' => ($shift!='' || $shift!='0')? "$y-$m-$d"." $h:$i:01" : "$y-$m-$d"." $h:$i:00",//"$y-$m-$d"." $h:$i:00",
            'end'   => "$y2-$m2-$d2"." $h2:$i2:00",
            'd'     => $d,
            'm'     => $m,
            'y'     => $y,
            'd2'    => $d2,
            'm2'    => $m2,
            'y2'    => $y2
        );
    }

    // }}}
	
	
	function sub_kasir_open_register($base)
	{
//	   $base->db->debug =true;
		$tpl = $base->_get_tpl('kasir_modal.html');
		$tpl->defineDynamicBlock('row');
		
		$dp= new dateparse;
		$d = $this->get_var('dd',date('d'));
		$m = $this->get_var('mm',date('m'));
		$y = $this->get_var('yy',date('Y'));
		$nr = $this->get_var('name_real');
		$input_date = $y."-".$m."-".$d;
		
		$tpl->assign(array(
				'dd'   => $dp->get_combo_option_date($d),
				'mm' => $dp->get_combo_option_month_long($m),
				'yy'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
				'nr'	=> $nr,
		));
		
		$sql = "select a.*, b.name_real, b.sex from kasir_modal a, person b 
						where a.kasir=b.pid and date(a.input_date) = '".$input_date."' ";
		if($nr!='') $sql .= " AND lower(b.name_real) LIKE '%%".strtolower($nr)."%%'";
		
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
				$tpl->Assign('row','<tr><td>'.$base->getLang('Tidak Ada Data').'</td></tr>');
		}
		else
		{
			while(!$rs->EOF)
			{				
				if($rs->fields['sex']!='')
					$sex = ($rs->fields['sex']=='m')?'<img src="images/icon/male.gif" alt="'.$base->getLang('laki-laki').'" border="0" >':'<img src="images/icon/female.gif" alt="'.$base->getLang('Perempuan').'" border="0" >';
				
				if(($rs->fields['kasir'] != $_SESSION['userdata']->pid) || ($rs->fields['close_date']!=NULL)) $none_close = 'none';
				else $none_close = '';
			
				$tglb = explode(' ', $rs->fields['input_date']);
				$jamb = explode(':', $tglb[1]);
				if($rs->fields['close_date']!=NULL) {
					$tglt = explode(' ', $rs->fields['close_date']);
					$jamt = explode(':', $tglt[1]);
					$tglt = $dp->dbtstamp2string($tglt[0]).' '.$jamt[0].':'.$jamt[1];
					$status = $base->getLang('Tutup');
				} else {
					$tglt = '';
					$status = $base->getLang('Buka');
				}
				$tpl->assignDynamic('row',array(
					'tglb'				=> $dp->dbtstamp2string($tglb[0]).' '.$jamb[0].':'.$jamb[1],
					'tglt'				=> $tglt,
					'status'			=> $status,
					'img' 				=> $sex,					
					'name_real'			=> $rs->fields['name_real'],
					'modal'				=> $this->format_money($base, $rs->fields['amount']),
					'FUNGSI'			=> $fungsi,
					'kmid'				=> $rs->fields['kmid'],
					'Tutup Register'	=> $base->getLang('Tutup Transaksi'),
					'none_close'		=> $none_close,
					'SID'				=> MYSID
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}		
		
		$tpl->assign(array(
			'Cari_Kasir_Untuk_Informasi_Uang_Modal'=>$base->getlang('Cari'),
			'Tanggal'	=>$base->getlang('Tanggal'), 
			'Tgl Buka'	=>$base->getlang('Tanggal Buka'),
			'Tgl Tutup'	=>$base->getlang('Tanggal Tutup'),
			'Nama_Kasir'=>$base->getlang('Nama Kasir'),
			'Hasil_Pencarian_Kasir'=>$base->getlang('Hasil Pencarian Kasir'),
			'Jam'=>$base->getlang('Jam'),
			'Nama'=>$base->getlang('Nama'),
			'Modal'=>$base->getlang('Biaya'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Cari'=>$base->getlang('Cari'),
			'Buka Register'=>$base->getlang('Buka Transaksi'),
			));
			
			
		$this->tpl = $tpl;
	}

    	function sub_close_register($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$dp = new dateparse;
		$one = '
			<div class="general-container">
				<form action="?mod=open_register_popup&cmd=auth_close_register&kmid='.$this->get_var('kmid').'&'.MYSID.'" method="POST" name="frmcancel" class="forms">  
				<header>Tutup Transaksi</header>
				<table width="100%" cellpadding="2" cellspacing="1" id="tbl_normal" class="typ1 strp">  
				  <tr align="center">
					<td height="20" colspan="2" align="left" class="subhead">Confirm</td>
				  </tr>      
					<tr align="center">
					  <td align="left">Date</td>
					  <td align="left">'.$dp->dbtstamp2string(date('Y-m-d')).'</td>
					</tr>
					<tr align="center">
					  <td align="left">Officer</td>
					  <td align="left">'.$_SESSION['userdata']->login_name.'
					  <input name="user" type="hidden" class="textbox" id="user" value="'.$_SESSION['userdata']->login_name.'" /></td>
					</tr>
					<tr align="center">
					  <td align="left">Password</td>
					  <td align="left"><input type="password" name="pass" class="textbox"></td>
				
					</tr>
					<tr align="left">
					  <td colspan="2" bgcolor="#FFFFFF"><br> <input name="submit" type="submit" class="btn btn-primary" id="submit" value="Submit"> 
					  &nbsp;&nbsp; <input name="button" type="button" class="btn btn-primary" onClick="window.close();" value="'.$base->getLang('Tutup').'">
						&nbsp;&nbsp;&nbsp; </td>
				
					</tr>
				</table>
				  </form>
				</div>
				';
		$tpl->assign('ONE',$one);
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_close_register_6april2020($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$dp = new dateparse;
		$one = '
				<form action="?mod=open_register_popup&cmd=auth_close_register&kmid='.$this->get_var('kmid').'&'.MYSID.'" method="POST" name="frmcancel">  
				<table width="95%" cellpadding="2" cellspacing="1" id="tbl_normal">  
				  <tr align="center">
					<td height="20" colspan="2" align="left" class="subhead">Confirm</td>
				  </tr>      
					<tr align="center">
					  <td align="left">Date</td>
					  <td align="left">'.$dp->dbtstamp2string(date('Y-m-d')).'</td>
					</tr>
					<tr align="center">
					  <td align="left">Officer</td>
					  <td align="left">'.$_SESSION['userdata']->login_name.'
					  <input name="user" type="hidden" class="textbox" id="user" value="'.$_SESSION['userdata']->login_name.'" /></td>
					</tr>
					<tr align="center">
					  <td align="left">Password</td>
					  <td align="left"><input type="password" name="pass" class="textbox"></td>
				
					</tr>
				
					<tr align="center">
					  <td colspan="2"></td>
					</tr>
					<tr align="center">
					  <td colspan="2" bgcolor="#FFFFFF"><br> <input name="submit" type="submit" class="buttons" id="submit" value="Submit"> 
					  &nbsp;&nbsp; <input name="button" type="button" class="buttons" onClick="window.close();" value="'.$base->getLang('Tutup').'">
						&nbsp;&nbsp;&nbsp; </td>
				
					</tr>
				</table>
				  </form>
				';
		$tpl->assign('ONE',$one);
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_auth_close_register($base)/*{{{*/
	{
		$kmid = $this->get_var('kmid');
		$user = $this->get_var('user');
		$pass = $this->get_var('pass');
		$sql = "select login_id from web_users where login_name='{$user}' and login_pass='".md5($pass)."'";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) 
		{	
			die('<script language="javascript">
						alert(\''.$base->getLang('Password Salah').'\');
						window.location.replace(\'?mod=open_register_popup&cmd=close_register&kmid='.$kmid.'&'.MYSID.'\');
					</script>');
		}
		else
		{
			die('<script language="javascript">
					window.location.replace(\'?mod=kasir_controller&cmd=kasir_modal_act&name='.urlencode($user).'&pass='.urlencode($pass).'&kmid='.$kmid.'&'.MYSID.'\');
				</script>');	
		}		
	}/*}}}*/

  function sub_list_misc_bill ($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('list_payment_misc_form.html');

		$date = array();
    $this->_fill_dynamic_param($base, $tpl2, $date);
    
    if($_SESSION['userdata']->is_admin=='t'){
        $addsql = ""; 
    }else{
        $addsql = " AND create_id = ".$_SESSION['userdata']->pid;
    }
    
    $sql = "SELECT * FROM(
          SELECT  DISTINCT name_real, create_id FROM v_petugas_kasir
          WHERE (create_time BETWEEN '".$date['start']."' AND '".$date['end']."') $addsql 
        )x ORDER BY x.name_real";

        $rs = $rss = $base->dbquery($sql);

    if($rs->EOF)
    {
      $cek_all = "";
      $selPetugas = "".$base->getLang('Tidak ada petugas')."";
    }
    else
    {
      $cek_all = '<input type="checkbox" onclick="cek_all(this);"><strong>'.$base->getLang('Cek/Uncek Semua').'</strong><br>';
    }
    $i = 0;
    while(!$rs->EOF)
    {
      $br = '';
      //if($i>1 && $i%2==0) $br="<br>";
      if($i>0) $br="<br>";
      $selPetugas .= $br.'<input type="checkbox" id="op_id'.$i.'" name="op_id'.$i.'" value="'.$rs->fields['create_id'].'">'.$rs->fields['name_real'];
      $rs->movenext();$i++;
    }


     $tpl2->assign(array(
      'SPETUGAS'      => $selPetugas,
      'ALLPAYSEL'     => $allpaysel,
      'ALLPAY'        => $base->getLang('Semua Transaksi Masuk di Kasir'),
      'DPAYSEL'       => $dpaysel,
      'DPAY'          => $base->getLang('Pembayaran Uang Muka'),
      'DPAYBACKSEL'   => $dpaybacksel,
      'DPAYBACK'      => $base->getLang('Pengembalian Uang Muka'),
			'ONLOAD'		=> $onload,
			//'JUM_OP'		=> @intval($rss->recordcount()),
			'CEK_ALL'		=> $cek_all,
			'VDOKPRAK'		=> $cb_dok,
      'VP'        => $vp,
      'LIST_TRANSAKSI_PEMBAYARAN_PASIEN'=>$base->getlang('LIST TRANSAKSI PEMBAYARAN PASIEN'),
      'Dari'=>$base->getlang('Dari'),
      'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
      'Sampai'=>$base->getlang('Sampai'),
      'Jam'=>$base->getlang('Jam'),
      'Poli'=>$base->getlang('Poli'),
      'Dokter_Praktek'=>$base->getlang('Dokter Praktek'),
      'Perawatan'=>$base->getlang('Perawatan'),
      'Inap'=>$base->getlang('Inap'),
      'Jalan'=>$base->getlang('rawat Jalan'),
      'Inap/Jalan'=>$base->getlang('jalin'),
      'Petugas_Kasir'=>$base->getlang('Petugas Kasir'),
      'Lihat_Petugas'=>$base->getlang('Lihat Petugas'),
      'Lihat'=>$base->getlang('Lihat'),
      'Harap_memilih_petugas_kasir'=>$base->getLang('harap memilih petugas kasir'),
      'SID'       => MYSID
        ));


    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',$tpl2,'template');

    $this->tpl = $tpl;
  }/*}}}*/
	
	


    function sub_download_misc($base){

		set_time_limit(0);
        $dt = $this->_get_date_param();
        $dp  = new dateparse;
			require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
			$objReader = PHPExcel_IOFactory::createReader('Excel5');
			$objPHPExcel = $objReader->load(dirname(__FILE__)."/misc_data.xls");
			$offset = $this->get_var('offset');
    $did = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
		$is_inp = $this->get_var('is_inp');
		#print_r($this->Q);
    $dt = $this->_get_date_param();
    $dp  = new dateparse;

		$op_id = $this->get_var('op_id');
		if(!empty($op_id))
		{
			$sqladd = " AND create_id IN(".$op_id.")";
			$sql_op = "SELECT name_real FROM person WHERE pid IN(".$op_id.")";
			$rs_op = $base->dbQuery($sql_op);
			while(!$rs_op->EOF)
			{
				if($mulai) $koma = ", ";
				$ops .= $koma.$rs_op->fields['name_real'];
				$rs_op->movenext();
				$mulai = true;
			}			
		}
		else // Ga da petugas yg dipilih
		{
			die("Please Select Officer");
		}
      	
		$sql_total = "SELECT SUM(a.real_amount)
			FROM   bill_patient_row a, person b
			WHERE  a.create_id=b.pid AND
				   a.bphid=17 AND LOWER(a.title)='(tambahan dari kasir)'
				   AND a.bill_id=0 AND a.bpid IS NOT NULL
				   AND (a.create_time BETWEEN '".$dt['start']."' AND '".$dt['end']."')
				   AND a.create_id IN(".$op_id.")
			";#echo $sql;
		$total_amount = $base->dbGetOne($sql_total);
		$sql = "SELECT 	a.bprid,c.no_reg,a.bpid,a.description,a.numcount,b.pid,b.name_real,a.create_time,
					(CASE WHEN c.ins_pay_type = 0 THEN a.amount ELSE 0 END) as amount, (CASE WHEN c.ins_pay_type = 1 THEN a.amount ELSE a.potongan END) as potongan, a.discount,
					(a.amount + a.potongan + a.discount) as real_amount,a.note
					,(SELECT x.name_real FROM person x,regpatient y WHERE x.pid=y.pid AND y.regpid=a.regpid) AS pasien_name
					,(SELECT x.pid FROM person x,regpatient y WHERE x.pid=y.pid AND y.regpid=a.regpid) AS pid
					,(SELECT x.nama FROM list_dokter x WHERE x.pid=a.doctor_id) AS doctor_name
					,a.coaid,a.coaid_cost,a.coaid_charges,d.coacode AS co_name,e.coacode AS co_cost_name,f.coacode AS co_charges_name
					,d.coacode||' '||d.coaname AS coaid_name
					,e.coacode||' '||e.coaname AS coaid_cost_name
					,f.coacode||' '||f.coaname AS coaid_charges_name
					,a.cost_dr,a.doctor_id, COALESCE(g.ifirm_name,'-') as penjamin
			FROM   bill_patient_row a
					LEFT JOIN gl_coa d ON d.coaid=a.coaid
					LEFT JOIN gl_coa e ON e.coaid=a.coaid_cost
					LEFT JOIN gl_coa f ON f.coaid=a.coaid_charges
					, person b, regpatient c
					LEFT JOIN insurance_firm g ON c.ifirm_id = g.ifirm_id
			WHERE  a.create_id=b.pid 
				   AND a.regpid=c.regpid
				   AND a.bphid=17 AND LOWER(a.title)='(tambahan dari kasir)'
				   AND a.bill_id=0 AND a.bpid IS NOT NULL
				   AND (a.create_time BETWEEN '".$dt['start']."' AND '".$dt['end']."')
				   AND a.create_id IN(".$op_id.")";
		$sql .= ($type=='misc2') ? " AND (a.coaid_cost IS NULL OR a.coaid_charges IS NULL)":"";
		$sql .= "	ORDER BY a.create_time
			";
			$rs = $base->dbquery($sql);
			$col = 2;
            $no=1;
			while (!$rs->EOF)
			{

			$bill_no = $this->get_patient_bill_no($base,intval($rs->fields['bpid']));


				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValue("A{$col}", $no++.' ')
				->setCellValue("B{$col}", $rs->fields['bprid'])
				->setCellValue("C{$col}", $rs->fields['name_real'])
				->setCellValue("D{$col}", $rs->fields['no_reg'])
				->setCellValue("E{$col}", $bill_no)
				->setCellValue("F{$col}", $dp->dbtstamp2stringlong($rs->fields['create_time']))
				->setCellValue("G{$col}", $this->get_medical_record_id($rs->fields['pid']))
				->setCellValue("H{$col}",$rs->fields['pasien_name'])
				->setCellValue("I{$col}", $rs->fields['doctor_name'])
				->setCellValue("J{$col}", $rs->fields['description'])
				->setCellValue("K{$col}", $rs->fields['note'])
				->setCellValue("L{$col}", $rs->fields['penjamin'].' ')
				->setCellValue("M{$col}", $rs->fields['potongan'])
				->setCellValue("N{$col}", $rs->fields['amount'])
				->setCellValue("O{$col}", @intval($rs->fields['real_amount']))
				->setCellValue("P{$col}", $rs->fields['co_name'])
				->setCellValue("Q{$col}", $rs->fields['co_cost_name'])
				->setCellValue("R{$col}", '217145')
				->setCellValue("S{$col}", $rs->fields['doctor_name'])
				->setCellValue("T{$col}", $rs->fields['doctor_id'])
				->setCellValue("U{$col}", $rs->fields['cost_dr']);
				
                	$rs->moveNext();
				$col++;
			}
			$objPHPExcel->setActiveSheetIndex(0);
			$xls = 'Miscellaneous';
			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
			header('Cache-Control: max-age=0');
			$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
			$objWriter->save('php://output');
			exit;
                  
    }	


    function sub_download_dokter($base){
            
        $tpl = $base->_get_tpl('dokter_download.html');
		$tpl->defineDynamicBlock('row');

			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="id_dokter.xls"');
			header('Cache-Control: max-age=0');

        $sql        = "select * from person where is_doctor = 't' order by name_real ASC";
        $rs         = $base->dbQuery($sql);        
        $no=1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
                'vno'                   => $no++,
				'vnamadokter'			=>	$rs->fields['name_real'],
				'VPID'			        =>	$rs->fields['pid'],
			));
          $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
        }
        
        $this->tpl=$tpl;
        }


	function sub_act_upload_misc($base)/*{{{*/
	{
	   
       
		loadClass('Spreadsheet_Excel_Reader');
		$xls = new Spreadsheet_Excel_Reader;
		//$xls->setOutputEncoding('CP1251'); //menentukan encoding
		$xls->read($_FILES['file']['tmp_name']);
		$data = $xls->sheets[0]['cells'];
		$remove_header = true;
		$auto_exit = false;
		$proses=false;
		$msgerror='';
		$recbrg='';
		$ok	= true;
		$base->db->BeginTrans();

		foreach($data as $key=>$row){
		
        
    if ($row[1] == "No"){}else{

			$sql = "SELECT * FROM bill_patient_row WHERE bprid='".$row[2]."'";
			$rs_info  = $base->dbQuery($sql);


                    $coaid           = $base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[16]."'"); //(trim($row[16])=='' )?$base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[16]."'"):'Null';
                    $coaid_cost      = $base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[17]."'"); //(trim($row[17])=='')?$base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[17]."'"):'Null';
                    $coaid_charges   = $base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[18]."'"); //(trim($row[18])=='')?$base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[18]."'"):'Null';
                    $coaid_doctor    = $base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[22]."'"); //(trim($row[18])=='')?$base->dbGetOne("SELECT coaid FROM gl_coa where coacode='".$row[18]."'"):'Null';
                    $bpid            = $rs_info->fields['bpid'];//$base->dbGetOne("SELECT bpid FROM bill_patient_row where bprid='".$row[2]."'");
                    

			$amsid = '';

			if($row[20]!=0)
			{
				$sql = "SELECT amsid FROM ap_medical_service WHERE bpid='".$bpid."' AND pid='".$row[20]."'";
				$amsid = $base->dbGetOne($sql);
			}
            
			if($amsid!='') // brarti udah ada
			{
				/*
				$rec_ap['bpid'] 				= $rs_info->fields['bpid'];
				$rec_ap['amount'] 			= $cost_dr[$k];
				$rec_ap['apdate'] 			= 'NOW()';
				$rec_ap['apdate_due'] 	= 'NOW()';
				$rec_ap['pid'] 					= $doctor_id[$k];
				$rec_ap['status'] 			= 0;
				$rec_ap['create_id'] 		= $_SESSION['userdata']->pid;
				$rec_ap['create_time'] 	= 'NOW()';
				$rec_ap['modify_time'] 	= 'NOW()';
				$rec_ap['amount_paid'] 	= '0';
				
				$sql = "SELECT * FROM ap_medical_service WHERE 1=2";
				$rs_ap  = $base->dbQuery($sql);
				$sqlu[] = $base->db->getInsertSql($rs_ap, $rec_ap); */
			}
			


			$tipe_diskon = $rs_info->fields['bill_type'];
			//echo $tipe_diskon.':'.$rs_info->fields['bprid'].':'.$rs_info->fields['discount'].'<br>';
			
			$cost_dr_after_discount = $row[21];
			
			if($tipe_diskon=='d')
			{
				$cost_dr_after_discount = $row[21] - ($row[21] * ($rs_info->fields['discount']/($rs_info->fields['discount']+$rs_info->fields['amount']+$rs_info->fields['potongan'])));
			}			
						

			// UPDATE bill_patient_row

        				$recmisc['coaid']			    = $coaid;//($coaid=='')?'Null':$coaid;
        				$recmisc['coaid_cost']	      	= $coaid_cost;//($coaid_cost=='')?'Null':$coaid_cost;
        				$recmisc['coaid_charges']    	= $coaid_charges;//($coaid_charges=='')?'Null':$coaid_charges;
        				$recmisc['coaid_doctor']    	= $coaid_doctor;//($coaid_charges=='')?'Null':$coaid_charges;

        				$recmisc['doctor_id']	       	= $row[20];
        				$recmisc['cost_dr']	     		= @intval($cost_dr_after_discount);//$row[21];
        				$recmisc['cost_dr_orig']	   	= @intval($row[21]);//$row[21];
            			$recmisc['sales_rs'] 		    = @intval($row[15] - $cost_dr_after_discount - $rs_info->fields['discount']);
            			$recmisc['sales_rs_orig']       = @intval($row[15] - $row[21]);

            			$sql = "SELECT * FROM bill_patient_row WHERE bprid='".$row[2]."'";
            			$rs_bpr  = $base->dbQuery($sql);
            			$sqlu[] = $base->db->getUpdateSql($rs_bpr, $recmisc);
                }
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok){
			$base->db->commitTrans();					
            die("<script language='javascript'>
                    alert('Succes');
                    window.location.replace('index.php?mod=kasir_list_transaksi&cmd=list_transaksi&dolist=yes&type=misc1');
                </script>");
            }
 
   	}/*}}}*/

		function sub_list_transaksi_kasir_new ($base) /*{{{*/
		{
			// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			$type = $this->get_var('type');
			$is_excel = $this->get_var('is_excel');

			if ($type == 'misc' || $type == 'misc1' || $type == 'misc2')
				return $this->sub_list_transaksi_misc_print($base);

			if ($is_excel == 1) {
				header('content-type: application/vnd.ms-excel');
							header('Content-Disposition: attachment; filename=list_transaksi_kasir.xls');
							$tpl = $base->_get_tpl('list_transaksi_kasir_new.html');

							// CSS. dadan 2006-08-31
							$filename   = $base->kcfg['basedir']."/images/style.css";
							$fd         = fopen ($filename, "r");
							$css        = fread ($fd, filesize ($filename));
							fclose ($fd);
							$tpl->assign('STYLE.CSS', $css);

							$tpl->defineDynamicBlock('XLSHIDE');
							$tpl->assign('XLSHIDE', '');

							$this->no_format_money = true;
					} else
							$tpl = $base->_get_tpl('list_transaksi_kasir_new.html');

					$dp = New DateParse;
					$dt = $this->_get_date_param();
					$tpl->defineDynamicBlock('row');

					$header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'header_print' => ($is_excel != 1) ? $header_print : '',
      'header_excel' => ($is_excel == 1) ? $header_excel : ''
    ));

					$d = $this->get_var('d');
			$m = $this->get_var('m');
			$y = $this->get_var('y');
			$d2 = $this->get_var('d2');
			$m2 = $this->get_var('m2');
			$y2 = $this->get_var('y2');
			$h = $this->get_var('h');
			$i = $this->get_var('i');
			$h2 = $this->get_var('h2');
			$i2 = $this->get_var('i2');
			$cb_id = $this->get_var('cb_id', 1);
				$did = $this->get_var('did');
			$doc_id = $this->get_var('doc_id');
			$is_inp = $this->get_var('is_inp');
			$view_cash = $this->get_var('view_cash');
					$shift = $this->get_var('shift');
        $view_cn = $this->get_var('view_cn');
        $is_clinic = $this->get_var('is_clinic');
		$op_id = $this->get_var('op_id');
		$penjamin = $this->get_var('penjamin');

		if ($shift == '0') {
			$dt['start'] = $y.'-'.$m.'-'.$d.' '.$h.':'.$i.':00';
			$dt['end'] = $y2.'-'.$m2.'-'.$d2.' '.$h2.':'.$i2.':59';
		} else {
			$dt['start'] = $dt['start'];
			$dt['end'] = $dt['end'];
		}

		$add_query = "";
		if ($is_inp)
			$sql_inp = " AND c.is_inpatient = '$is_inp'";

    	if ($did){
      		$filter_poly = " AND c.current_dept_nr = ".$did;
      		$filter_poly2 = " AND d.current_dept_nr = ".$did;
    	}

		if ($doc_id)
			$filter_dok = " AND (c.doctor_id = $doc_id)";

		if ($cb_id == 1) // all
			$sql_cbid = "";
		elseif ($cb_id == 2) // masuk
			$sql_cbid = " AND cbid IN (1, 2)";
		elseif ($cb_id == 3) // keluar
			$sql_cbid = " AND cbid IN (3, 4, 5)";
		elseif ($cb_id == 4) //	pasien
			$sql_cbid = " AND cbid = 1 ";
		elseif ($cb_id == 5) // CN
			$sql_cbid = " AND cbid = 5 ";
		elseif ($cb_id == 6) // DP
			$sql_cbid = " AND cbid = 2 ";
		elseif ($cb_id == 7) // REFUND DP
			$sql_cbid = " AND cbid IN (3, 4)";

		if ($penjamin !='') {
            if ($penjamin == '0') {
                $add_query = " JOIN bill_patient_payment f ON (a.bpayid = f.bpayid)";
                $filter_penjamin1 = " AND (c.ifirm_id IS NULL OR f.pay_type IN (1,2,5,7))";
                $filter_penjamin3 = " AND c.ifirm_id IS NULL";
                $filter_penjamin2 = " AND d.ifirm_id IS NULL";
           	} else {
				$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

				if ($penjamin == '1') { // JKN / BPJS
					$penjaminBPJS1 = " AND c.ifirm_id IN ($ifirm_bpjs)";
					$penjaminBPJS2 = " AND c.ifirm_id IN ($ifirm_bpjs)";
					$penjaminBPJS3 = " AND d.ifirm_id IN ($ifirm_bpjs)";
				} else {
					$penjaminBPJS1 = " AND c.ifirm_id NOT IN ($ifirm_bpjs)";
					$penjaminBPJS2 = " AND c.ifirm_id NOT IN ($ifirm_bpjs)";
					$penjaminBPJS3 = " AND d.ifirm_id NOT IN ($ifirm_bpjs)";
				}

                $filter_penjamin1 = " AND c.ifirm_id IS NOT NULL $penjaminBPJS1";
                $filter_penjamin3 = " AND c.ifirm_id IS NOT NULL $penjaminBPJS2";
                $filter_penjamin2 = " AND d.ifirm_id IS NOT NULL $penjaminBPJS3";

				if ($penjamin == '1') // JKN / BPJS
                    $sql_cbid = " AND cbid NOT IN (2, 3, 4, 5)";
				else
                    $sql_cbid = " AND cbid NOT IN (1, 2, 3, 4, 5)";
            }
       	}

       	$addsqlcn = $addsqlcn2 = "";
        if ($view_cn != 't') {
			$addsqlcn = " AND COALESCE((SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid), '') <>'FROM_CN'
                        AND COALESCE((SELECT reference FROM bill_patient_payment WHERE bpayid = a.bpayid), '') <>'RETUR_PAYMENT'";
            $addsqlcn1 = " AND 1 = 2";
        }

       	if ($is_clinic == 't')
			$sqladd .= " AND a.is_piutang = 't' AND (UPPER(a.nama_bebas) LIKE UPPER('%KLINIK%') OR UPPER(a.nama_bebas) LIKE UPPER('%RS%'))";

		if (!empty($op_id)) {
			$sqladd = " AND create_id IN ($op_id)";

			$sql_op = "SELECT name_real FROM person WHERE pid IN ($op_id)";
			$rs_op = $base->dbQuery($sql_op);

			while (!$rs_op->EOF)
			{
				if ($mulai) $koma = ", ";

				$ops .= $koma.$rs_op->fields['name_real'];
				$mulai = true;

				$rs_op->MoveNext();
			}
		}

		$sql = "SELECT *
				FROM (SELECT 1 AS cbid,	c.no_reg, c.current_dept_nr, c.doctor_id, d.pid,
						(CASE WHEN d.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS name_real,
						e. name_real as nama_kasir,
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
						,vwx.amount as diskon_ku_kasir /* type_diskon */
					FROM vbill_patient_payment_sum a $add_query
						LEFT JOIN bill_patient_payment vwx ON vwx.bpid = a.bpid AND vwx.pay_type IN (88) /* type_diskon dan cash */
						LEFT JOIN person e ON (COALESCE(vwx.create_id, a.create_id) = e.pid)
						, bill_patient b,regpatient c, person d
					WHERE b.bpid = a.bpid AND c.regpid = b.regpid AND d.pid = c.pid  AND a.pay_date BETWEEN '{$dt['start']}' AND '{$dt['end']}'
						$addsqlcn
						$sql_inp
						$filter_dok
						$filter_poly
						$filter_penjamin1

					UNION ALL

					SELECT 2 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, d.name_real, e.name_real as nama_kasir, bpdid, NULL AS bpayid, deposit_date AS pay_date,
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
					FROM bill_patient_deposit a, person d, person e
					WHERE a.pid = d.pid AND a.create_id = e.pid AND deposit_date BETWEEN '{$dt['start']}' AND '{$dt['end']}'

					UNION ALL

					SELECT 3 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, d.name_real, e.name_real as nama_kasir, a.bppid AS bpdid,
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
					FROM bill_patient_payback a, person d , person e
					WHERE a.pid = d.pid AND a.create_id = e.pid AND a.bpayid IS NULL AND a.payback_date BETWEEN '{$dt['start']}' AND '{$dt['end']}' $addsqlcn1

					UNION ALL

					SELECT 4 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, d.name_real, f.name_real as nama_kasir, a.bppid AS bpdid,
						NULL AS bpayid, a.payback_date AS pay_date,
						0 AS cash,
						(CASE WHEN e.cc_status_done = '1' THEN (a.amount - a.amount - a.amount) ELSE 0 END) AS credit,
						(CASE WHEN e.cc_status_done = '2' THEN (a.amount - a.amount - a.amount) ELSE 0 END) AS debet,
						(CASE WHEN e.cc_status_done = '3' THEN (a.amount - a.amount - a.amount) ELSE 0 END) AS bcacard,
						0 AS insurance, 0 AS company, 0 AS downpayment,
						0 AS transfer, 0 AS piutang_karyawan,
						a.create_id,
						FALSE AS is_dp_in,
						TRUE AS is_dp_out,
						FALSE AS is_cn,
						e.cc_number AS cc_num,
						e.cc_status_done,
						e.assurance_id,
						0 AS dptransfer,
						NULL AS reff,
						FALSE AS is_piutang, NULL AS nama_bebas,
						4 AS jenis_pasien
						, 0 as diskon_ku_kasir /* type_diskon */
					FROM bill_patient_payback a,person d, bill_patient_payment e, person f
					WHERE a.pid = d.pid
						AND a.pid = f.pid
						AND a.bpayid IS NOT NULL
						AND a.bpayid = e.bpayid AND a.payback_date BETWEEN '{$dt['start']}' AND '{$dt['end']}' $addsqlcn1

					UNION ALL

					SELECT 5 AS cbid, NULL AS no_reg, NULL AS current_dept_nr, NULL AS doctor_id, d.pid, e.name_real, e.name_real as nama_kasir, a.cbiid AS bpdid, NULL AS bpayid, a.cbidate AS pay_date,
						(CASE WHEN a.paytype = 1 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) AS cash,
						(CASE WHEN a.paytype = 4 THEN (a.pay_amount - a.pay_amount - a.pay_amount) ELSE 0 END) AS credit,
						0 AS debet,
						0 AS bcacard,
						0 AS transfer,
						0 AS insurance, 0 AS company, 0 AS downpayment, 0 AS piutang_karyawan,
						a.create_id,
						FALSE AS is_dp_in,
						FALSE AS is_dp_out,
						TRUE AS is_cn,
						'' AS cc_num,
						NULL AS cc_status,
						NULL AS assurance_id,
						0 AS dptransfer,
						NULL AS reff,
						FALSE AS is_piutang, NULL AS nama_bebas,
						(CASE WHEN d.is_inpatient = 't' THEN 1 ELSE 2 END) AS jenis_pasien
						, 0 as diskon_ku_kasir /* type_diskon */
					FROM cashbank_inout a, cashbank_inoutdetail b, bill_patient c, regpatient d, person e
					WHERE a.cbiid = b.cbiid AND a.cbitype = 5 AND b.credit > 0
						AND a.ref_id = c.bpid AND c.regpid = d.regpid AND d.pid = e.pid AND a.create_id = e.pid
						AND a.is_closed = 't' AND a.cbidate BETWEEN '{$dt['start']}' AND '{$dt['end']}' $filter_penjamin2 $addsqlcn1 $filter_poly2

					UNION ALL

                    SELECT 6 AS cbid, c.no_reg, c.current_dept_nr, c.doctor_id, d.pid, CASE WHEN d.pid = 0 THEN c.nama_bebas ELSE d.name_real END AS name_real, e.name_real as nama_kasir,
                    	b.bpid AS bpdid, NULL AS bpayid, b.bill_date AS pay_date,
                    	0 AS cash,
                    	0 AS credit,
                    	0 AS debet,
                    	0 AS bcacard,
                    	b.total_discount AS insurance,
                    	0 AS company,
                    	0 AS downpayment,
                    	0 AS transfer,
                    	0 AS piutang_karyawan,
                    	b.create_id,
                    	FALSE AS is_dp_in,
                    	FALSE AS is_dp_out,
                    	FALSE AS is_cn,
                    	'' AS cc_num,
                    	NULL AS cc_status,
                    	NULL AS assurance_id,
                    	0 AS dptransfer,
                    	NULL AS reff,
                    	FALSE AS is_piutang,
                    	NULL AS nama_bebas,
                    	(CASE WHEN c.is_inpatient = 't' THEN 1 ELSE 2 END) AS jenis_pasien
                    	, 0 as diskon_ku_kasir /* type_diskon */
                    FROM bill_patient b, regpatient c, person d, person e
                    WHERE c.regpid = b.regpid AND d.pid = c.pid AND b.create_id = e.pid AND b.total_discount > 0 AND b.bill_date BETWEEN '{$dt['start']}' AND '{$dt['end']}'
					$filter_poly
						$filter_penjamin3

					UNION ALL

					SELECT 
	                    7 AS cbid
	                    , b.gltid::TEXT AS no_reg
	                    , NULL AS current_dept_nr
	                    , NULL AS doctor_id
	                    , a.kasir_id as pid
	                    , UPPER(c.name_real) AS name_real
											, c.name_real as nama_kasir
	                    , b.gltid AS bpdid
	                    , b.gltid AS bpayid
	                    , b.create_time AS pay_date
	                    , CASE WHEN a.tipe = 'cash' THEN a.amount else 0 END AS cash
						, CASE WHEN a.tipe = 'cc' AND a.cc_status = '1' THEN a.amount else 0 END AS credit
						, CASE WHEN a.tipe = 'cc' AND a.cc_status = '2' THEN a.amount else 0 END AS debet
						, 0 AS bcacard
						, 0 AS insurance
						, 0 AS company
						, 0 AS downpayment
						, CASE WHEN a.tipe = 'transfer' THEN a.amount else 0 END AS transfer
						, 0 AS piutang_karyawan
						, a.kasir_id as create_id
						, FALSE AS is_dp_in
						, FALSE AS is_dp_out
						, FALSE AS is_cn
						, NULL AS cc_num
						, NULL AS cc_status_done
						, NULL AS assurance_id
						, 0 AS dptransfer
						--, NULL AS reff
						, (SELECT distinct coaid FROM gl_transdetail WHERE gl_transdetail.gltid = b.gltid AND gl_transdetail.credit > 0)::text AS reff
						, FALSE AS is_piutang
						, NULL AS nama_bebas
						, 7 AS jenis_pasien		
						, 0 as diskon_ku_kasir				
					FROM transaksi_kasir a
					INNER JOIN gl_trans b ON a.gltid = b.gltid 
					INNER JOIN person c ON a.kasir_id = c.pid
					WHERE a.inout = 't'

					UNION ALL

					SELECT 
	                    8 AS cbid
	                    , b.gltid::TEXT AS no_reg
	                    , NULL AS current_dept_nr
	                    , NULL AS doctor_id
	                    , a.kasir_id as pid
	                    , UPPER(c.name_real) AS name_real
											, c.name_real as nama_kasir
	                    , b.gltid AS bpdid
	                    , b.gltid AS bpayid
	                    , b.create_time AS pay_date
	                    , CASE WHEN a.tipe = 'cash' THEN a.amount else 0 END * -1 AS cash
						, CASE WHEN a.tipe = 'cc' AND a.cc_status = '1' THEN a.amount else 0 END * -1 AS credit
						, CASE WHEN a.tipe = 'cc' AND a.cc_status = '2' THEN a.amount else 0 END * -1 AS debet
						, 0 AS bcacard
						, 0 AS insurance
						, 0 AS company
						, 0 AS downpayment
						, CASE WHEN a.tipe = 'transfer' THEN a.amount else 0 END * -1 AS transfer
						, 0 AS piutang_karyawan
						, a.kasir_id as create_id
						, FALSE AS is_dp_in
						, FALSE AS is_dp_out
						, FALSE AS is_cn
						, NULL AS cc_num
						, NULL AS cc_status_done
						, NULL AS assurance_id
						, 0 AS dptransfer
						--, NULL AS reff
						, (SELECT distinct coaid FROM gl_transdetail WHERE gl_transdetail.gltid = b.gltid AND gl_transdetail.debet > 0)::text AS reff
						, FALSE AS is_piutang
						, NULL AS nama_bebas
						, 8 AS jenis_pasien	
						, 0 as diskon_ku_kasir						
					FROM transaksi_kasir a
					INNER JOIN gl_trans b ON a.gltid = b.gltid 
					INNER JOIN person c ON a.kasir_id = c.pid
					WHERE a.inout = 'f'


					) a
				WHERE pay_date BETWEEN '{$dt['start']}' AND '{$dt['end']}'
					$sqladd 
					$sql_cbid
				ORDER BY jenis_pasien, cash DESC, insurance DESC, pay_date";

		#if ($_SESSION['userdata']->pid == 1) $this->myprint_r($sql);

		$sql_all = "SELECT SUM(cash) AS sum_cash ,SUM(credit) AS sum_credit, SUM(debet) AS sum_debet, SUM(bcacard) AS sum_bcacard,
						SUM(insurance) AS sum_insurance,
						SUM(company) AS sum_company, SUM(downpayment) AS sum_downpayment,
						SUM(transfer) AS sum_transfer, SUM(piutang_karyawan) AS sum_piutang_karyawan,
						--SUM(cashdp) as sum_cashdp ,SUM(creditdp) as sum_creditdp,
						SUM(dptransfer) AS sum_dptransfer
						, SUM(diskon_ku_kasir) AS sum_diskon_ku_kasir /* type_diskon */
					FROM ($sql) t";
		$rs_all = $base->dbQuery($sql_all);

		$all_cash 			= $rs_all->fields['sum_cash'];
		$all_cc 			= $rs_all->fields['sum_credit'];
		$all_db 			= $rs_all->fields['sum_debet'];
		$all_bca 			= $rs_all->fields['sum_bcacard'];
		$all_ins 			= $rs_all->fields['sum_insurance'];
		$all_dptrans 		= $rs_all->fields['sum_dptransfer'];
		$all_comp 			= $rs_all->fields['sum_company'];
		$all_dp 			= $rs_all->fields['sum_downpayment'];
		$all_trans 			= $rs_all->fields['sum_transfer'];
		$all_piu 			= $rs_all->fields['sum_piutang_karyawan'];
		$all_diskon_ku_kasir 			= $rs_all->fields['sum_diskon_ku_kasir']; /* type_diskon */
		#$all_cashdp 		= $rs_all->fields['sum_cashdp'];
		#$all_ccdp 			= $rs_all->fields['sum_creditdp'];
		#$overall 			= $all_cash + $all_cc + $all_ins + $all_comp + $all_dp + $all_trans + $all_cashdp + $all_ccdp;
		$overall 			= $all_cash + $all_cc + $all_db + $all_bca + $all_ins + $all_dptrans + $all_comp + $all_dp + $all_trans + $all_piu + $all_diskon_ku_kasir; /* type_diskon */
		$overalltanpadaridp = $all_cash + $all_cc + $all_db + $all_bca + $all_ins + $all_dptrans + $all_comp + $all_trans + $all_piu + $all_diskon_ku_kasir; /* type_diskon */

		$start = 1;
		if ($is_excel == 1)
			$rs = $base->dbQuery($sql);
		else {
			$p = new TeraNavbar($base);
			//------------------------------------------
	        //Penyesuaian request kasir, agar paging lebih mudah (antio)
	        //$maxnum = 30;
	        $maxnum = 5000;
	        //------------------------------------------

			$rs = $p->Execute($sql, $maxnum, $base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");

			// count total pages
			$tr = $p->total_records;
			$mod_tr = $tr % $maxnum;
			$sisa = ($mod_tr != 0) ? 1 : 0;
			$pages = (($tr - $mod_tr) / $maxnum) + $sisa;
			$row = $this->get_var('row');
			$start = ($row * $maxnum) + 1;

			for ($y = 0; $y < count($links); $y++)
			  	$l .= $links[$y] . "&nbsp;&nbsp;";

			$tpl->assign('PREVNEXT', $l);
	  	}

	  	if ($rs->EOF)
			$tpl->assign('row', '<tr><td align="center" colspan="16">No Data</td></tr>'); /* type_diskon : tambah colspan */

		$i = $start;
		$x = 1;
		$jenis_pasien = '';
		$noo = 0;
		while (!$rs->EOF)
		{
			if ($jenis_pasien != $rs->fields['jenis_pasien']) {
				switch ($rs->fields['jenis_pasien'])
				{
					case '1' : $vjenis_pasien = $base->getLang('Rawat Inap'); break;
					case '2' : $vjenis_pasien = $base->getLang('Rawat Jalan'); break;
					case '3' : $vjenis_pasien = $base->getLang('Uang Muka'); break;
					case '4' : $vjenis_pasien = $base->getLang('Pengembalian Uang Muka'); break;
					case '7' : $vjenis_pasien = $base->getLang('Pemasukan Kasir'); break;
					case '8' : $vjenis_pasien = $base->getLang('Pengeluaran Kasir'); break;
					default  : $vjenis_pasien = ''; break;
				}

				$tr_jenis_pasien = '<tr><td colspan="18"><b>'.strtoupper($vjenis_pasien).'</b></td></tr>'; /* type_diskon :  tambah colspan */
				$nomer = 1;

				if ($noo > 0) {
					$vjp_cash = $tot_jp_cash != 0 ? $this->format_money($base, $tot_jp_cash) : '';
					$vjp_credit = $tot_jp_cc != 0 ? $this->format_money($base, $tot_jp_cc) : '';
					$vjp_debet = $tot_jp_db != 0 ? $this->format_money($base, $tot_jp_db) : '';
					$vjp_bca = $tot_jp_bca != 0 ? $this->format_money($base, $tot_jp_bca) : '';
					$vjp_ins = $tot_jp_ins != 0 ? $this->format_money($base, $tot_jp_ins) : '';
					$vjp_trans = $tot_jp_trans != 0 ? $this->format_money($base, $tot_jp_trans) : '';
					$vjp_dp = $tot_jp_dp != 0 ? $this->format_money($base, $tot_jp_dp) : '';
					$vjp_pk = $tot_jp_piu != 0 ? $this->format_money($base, $tot_jp_piu) : '';
					$vjp_diskon_ku_kasir = $vjp_diskon_ku_kasir != 0 ? $this->format_money($base, $vjp_diskon_ku_kasir) : ''; /* type_diskon */

					$tr_sum_jenis_pasien = '<tr>
												<td colspan="9" align="right"><b>SUBTOTAL '.$vjp.'</b></td>
												<td align="right"><b>'.$vjp_cash.'</b></td>
												<td align="right"><b>'.$vjp_credit.'</b></td>
												<td align="right"><b>'.$vjp_debet.'</b></td>
												<td align="right"><b>'.$vjp_bca.'</b></td>
												<td align="right"><b>'.$vjp_ins.'</b></td>
												<td align="right"><b>'.$vjp_trans.'</b></td>
												<td align="right"><b>'.$vjp_dp.'</b></td>
												<td align="right"><b>'.$vjp_pk.'</b></td>
												<td align="right"><b>'.$vjp_diskon_ku_kasir.'</b></td> <!-- type_diskon -->
											</tr>';
				} else
					$tr_sum_jenis_pasien = '';

				$noo++;
				$vjp = strtoupper($vjenis_pasien);
				$tot_jp_cash = 0;
				$tot_jp_cc = 0;
				$tot_jp_db = 0;
				$tot_jp_bca = 0;
				$tot_jp_ins = 0;
				$tot_jp_trans = 0;
				$tot_jp_dp = 0;
				$tot_jp_piu = 0;
				$tot_jp_diskon_ku_kasir = 0; /* type_diskon */
			} else {
				$tr_jenis_pasien = $tr_sum_jenis_pasien = '';
				$nomer++;
			}

			// pembayaran tagihan pasien
			$cash 	= $rs->fields['cash'] != 0 ? $this->format_money($base, $rs->fields['cash']) : '';
			$cc 	= $rs->fields['credit'] != 0 ? $this->format_money($base, $rs->fields['credit']) : '';
			$db 	= $rs->fields['debet'] != 0 ? $this->format_money($base, $rs->fields['debet']) : '';
			$bca 	= $rs->fields['bcacard'] != 0 ? $this->format_money($base, $rs->fields['bcacard']) : '';

	 		if ($penjamin != '0')
				$ins = $rs->fields['insurance'] != 0 ? $this->format_money($base, $rs->fields['insurance']) : '';
	 		else
				$ins = 0;

			$dptrans 			= $rs->fields['dptransfer'] != 0 ? $this->format_money($base, $rs->fields['dptransfer']) : '';
			$comp 				= $rs->fields['company'] != 0 ? $this->format_money($base, $rs->fields['company']) : '';
			$dpay 				= $rs->fields['downpayment'] != 0 ? $this->format_money($base, $rs->fields['downpayment']) : '';
			$trans 				= $rs->fields['transfer'] != 0 ? $this->format_money($base, $rs->fields['transfer']) : '';
			$piutang_karyawan 	= $rs->fields['piutang_karyawan'] != 0 ? $this->format_money($base, $rs->fields['piutang_karyawan']) : '';
			
			$diskon_ku_kasir 	= $rs->fields['diskon_ku_kasir'] != 0 ? $this->format_money($base, $rs->fields['diskon_ku_kasir']) : ''; /* type_diskon */

			#$cashdp 			= $rs->fields['cashdp'] != 0 ? $this->format_money($base, $rs->fields['cashdp']) : '';
			#$ccdp 				= $rs->fields['creditdp'] != 0 ? $this->format_money($base, $rs->fields['creditdp']) : '';

			$tot_cash 	+= $rs->fields['cash'];
			$tot_cc		+= $rs->fields['credit'];
			$tot_db		+= $rs->fields['debet'];
			$tot_bca	+= $rs->fields['bcacard'];

 			if ($penjamin != '0')
				$tot_ins += $rs->fields['insurance'];
			else
				$tot_ins = 0;

			$tot_dptrans 	+= $rs->fields['dptransfer'];
			$tot_comp 		+= $rs->fields['company'];
			$tot_dp 		+= $rs->fields['downpayment'];
			$tot_trans 		+= $rs->fields['transfer'];
			$tot_piu 		+= $rs->fields['piutang_karyawan'];
			
			$tot_diskon_ku_kasir 		+= $rs->fields['diskon_ku_kasir']; /* type_diskon */

			#$tot_cashdp 	+= $rs->fields['cashdp'];
			#$tot_ccdp 		+= $rs->fields['creditdp'];

			$tot_jp_cash 	+= $rs->fields['cash'];
			$tot_jp_cc		+= $rs->fields['credit'];
			$tot_jp_db		+= $rs->fields['debet'];
			$tot_jp_bca		+= $rs->fields['bcacard'];
			$tot_jp_dptrans	+= $rs->fields['dptransfer'];
			$tot_jp_comp	+= $rs->fields['company'];
			$tot_jp_dp 		+= $rs->fields['downpayment'];
			$tot_jp_trans	+= $rs->fields['transfer'];
			$tot_jp_piu		+= $rs->fields['piutang_karyawan'];

			$tot_jp_diskon_ku_kasir		+= $rs->fields['diskon_ku_kasir']; /* type_diskon */

			#$tot_jp_cashdp += $rs->fields['cashdp'];
			#$tot_jp_ccdp 	+= $rs->fields['creditdp'];

			if ($penjamin != '0')
				$tot_jp_ins += $rs->fields['insurance'];
			else
				$tot_jp_ins = 0;

			if ($x > 15) {
				//$pbreak = '<p class="pbreak">&nbsp;</p>';
				$x = 1;
			} else {
				$pbreak = '';
				$x++;
			}

			$bgcolor = ($i % 2 == 1) ? '#F0F0F0' : '#FFFFFF';

			if ($rs->fields['is_dp_in'] == 't') {
				$ket = 'Downpayment';
				$noid = "DP".$this->get_kwitansi_id($rs->fields['bpid']);
			}
			elseif($rs->fields['is_dp_out'] == 't')
			{
				$ket = 'Refund Downpayment';
				$noid = $this->get_kwitansi_id($rs->fields['bpid']);
			}
			elseif($rs->fields['is_cn'] == 't')
			{
				$ket = 'Credit Note';
				$noid = "CN".$this->add_zero($rs->fields['bpid'], 6);
			}elseif ($rs->fields['cbid'] == 7 || $rs->fields['cbid'] == 8)
			{
				$ket = 'Transaksi Kasir ('.$base->dbGetone("SELECT description FROM gl_trans WHERE gltid = ".$rs->fields['no_reg']." AND description IS NOT NULL").')';
				$noid = $base->dbGetone("SELECT glcode FROM v_gl_trans WHERE gltid = ".$rs->fields['no_reg']);
				//$kettk = $base->dbGetone("SELECT b.coacode || ' - ' || b.coaname FROM gl_transdetail a, gl_coa b WHERE b.coaid = a.coaid AND a.gltdid = ".$rs->fields['bpayid']);
				$kettk = $base->dbGetone("SELECT b.coacode || ' - ' || b.coaname FROM gl_coa b WHERE b.coaid = ".$rs->fields['reff']);
				$rs->fields['no_reg'] = '';
			}
			else
			{
				$ket = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
				$ket .= "<br style='mso-data-placement:same-cell;'/>".$this->_get_dept_name($base, $rs->fields['current_dept_nr'], true);
				$noid = $this->get_patient_bill_no($base, $rs->fields['bpid']);
			}

			$ket_cc_status = "";
			if ($rs->fields['cbid'] == 2) { # deposit
				$sql_ccStatus = "SELECT aa.cc_status FROM bill_patient_deposit aa WHERE aa.bpdid = ".$rs->fields['bpid'];
				$rs_ccStatus = $base->dbQuery($sql_ccStatus);

				if (!$rs_ccStatus->EOF) while (!$rs_ccStatus->EOF) {
					if ($rs_ccStatus->fields['cc_status'] == '1')
						$ket_cc_status .= '(Credit), ';
					elseif ($rs_ccStatus->fields['cc_status'] == '2')
						$ket_cc_status .= '(Debet),';
					elseif ($rs_ccStatus->fields['cc_status'] == '3')
						$ket_cc_status .= '(BCA CARD), ';

					$rs_ccStatus->MoveNext();
				}
			} elseif ($rs->fields['cbid'] == 7 || $rs->fields['cbid'] == 8)
				{
				}else {
				$sql_ccStatus = "SELECT aa.cc_status_done AS cc_status FROM bill_patient_payment aa WHERE aa.bpid = ".$rs->fields['bpid']." AND pay_type = 2";
				$rs_ccStatus = $base->dbQuery($sql_ccStatus);

				if (!$rs_ccStatus->EOF)	while (!$rs_ccStatus->EOF) {
					if ($rs_ccStatus->fields['cc_status'] == '1')
						$ket_cc_status .= '(Credit), ';
					elseif ($rs_ccStatus->fields['cc_status'] == '2')
						$ket_cc_status .= '(Debet),';
					elseif ($rs_ccStatus->fields['cc_status'] == '3')
						$ket_cc_status .= '(BCA CARD), ';

					$rs_ccStatus->MoveNext();
				}
			}
			if ($rs->fields['cbid'] == 7 || $rs->fields['cbid'] == 8)
				{
				}
				else
				{
				$origin = "";
				$sqlAssurance = "SELECT aa.assurance_id FROM bill_patient_payment aa WHERE aa.bpid = ".$rs->fields['bpid']." AND pay_type = 2";
				$rsAssurance = $base->dbQuery($sqlAssurance);

				}


			if (!$rsAssurance->EOF)	while (!$rsAssurance->EOF) {
				if ($rsAssurance->fields['assurance_id'])
					$origin .= $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rsAssurance->fields['assurance_id']).', ';

				$rsAssurance->MoveNext();
			}

			$ketcc = $kett = $ketpk = "";
			switch($rs->fields['cbid']) {
				case 1	: # halaman pembayaran
					if ($rs->fields['credit'] > 0) { # Credit Card: Credit
						$sqkcc = "SELECT a.cc_number,
									(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) AS origin,
									a.cc_status_done AS cc_status, a.auth_num, a.batch_num
								FROM bill_patient_payment a
								WHERE a.bpid = ".$rs->fields['bpid']." AND a.pay_type = 2 AND a.cc_status_done = '1' --AND a.amount = " . $rs->fields['credit'];
						$rskcc = $base->dbQuery($sqkcc);

						if (!$rskcc->EOF) while (!$rskcc->EOF) {
							$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
							$ketcc .= $rskcc->fields['origin'].'<br style="mso-data-placement:same-cell;">(Credit: '.$cc_number.')';

							$rskcc->MoveNext();
						}
					} elseif ($rs->fields['debet'] > 0) { # Credit Card: Credit
						$sqkcc = "SELECT a.cc_number,
									(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) AS origin,
									a.cc_status_done AS cc_status, a.auth_num, a.batch_num
								FROM bill_patient_payment a
								WHERE a.bpid = ".$rs->fields['bpid']." AND a.pay_type = 2 AND a.cc_status_done = '2' AND a.amount = " . $rs->fields['debet'];
						$rskcc = $base->dbQuery($sqkcc);

						if (!$rskcc->EOF) while (!$rskcc->EOF) {
							$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
							$ketcc .= $rskcc->fields['origin'].'<br style="mso-data-placement:same-cell;">(Debet: '.$cc_number.')';

							$rskcc->MoveNext();
						}
					} elseif ($rs->fields['bcacard'] > 0) { # Credit Card: Credit
						$sqkcc = "SELECT a.cc_number,
									(SELECT ifirm_name FROM insurance_firm b WHERE b.ifirm_id = a.assurance_id) AS origin,
									a.cc_status_done AS cc_status, a.auth_num, a.batch_num
								FROM bill_patient_payment a
								WHERE a.bpid = ".$rs->fields['bpid']." AND a.pay_type = 2 AND a.cc_status_done = '3' AND a.amount = " . $rs->fields['bcacard'];					
						$rskcc = $base->dbQuery($sqkcc);

						if (!$rskcc->EOF) while (!$rskcc->EOF) {
							$cc_number = substr($rskcc->fields['cc_number'], 0, -3) . 'xxx';
							$ketcc .= $rskcc->fields['origin'].'<br style="mso-data-placement:same-cell;">(Multipayment: '.$cc_number.')';

							$rskcc->MoveNext();
						}
					} # end credit card
					
					if ($rs->fields['transfer'] > 0) { # Transfer
						$sqkt = "SELECT a.cc_number,
									(SELECT COALESCE(b.coacode, '') || ' - ' || COALESCE(b.coaname, '') FROM gl_coa b WHERE b.coaid = a.coaid) AS to,
									a.reference AS an
								FROM bill_patient_payment a
								WHERE a.bpid = ".$rs->fields['bpid']." AND a.pay_type = 7 AND a.amount = " . $rs->fields['transfer'];
						$rskt = $base->dbQuery($sqkt);

						if (!$rskt->EOF) while (!$rskt->EOF) {
							$kett .= $rskt->fields['to'] . ' (an: '.$rskt->fields['an'].')';

							$rskt->MoveNext();
						}
					} # end Transfer

					if ($rs->fields['piutang_karyawan'] > 0) { # Piutang Karyawan
						$sqkpk = "SELECT (SELECT COALESCE(b.coacode, '') || ' - ' || COALESCE(b.coaname, '') FROM gl_coa b WHERE b.coaid = a.coaid) AS to,
									a.description
								FROM bill_patient_payment a
								WHERE a.bpid = ".$rs->fields['bpid']." AND a.pay_type = 10 AND a.amount = " . $rs->fields['piutang_karyawan'];
						$rskpk = $base->dbQuery($sqkpk);

						if (!$rskpk->EOF) while(!$rskpk->EOF) {
							$ketpk .= $rskpk->fields['to'] . ' (an: '.$rskpk->fields['description'].')';

							$rskpk->MoveNext();
						}
					} # end Transfer

					break;
				case 2	: # Uang Muka
					$sqk = "SELECT (CASE WHEN a.cc_id IS NOT NULL THEN
									(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.cc_id)
								ELSE
									''
								END) AS origin, a.cc_number,
								(CASE WHEN a.pay_type = 2 THEN
									(CASE WHEN a.cc_status = '1' THEN
										'Credit'
									WHEN a.cc_status = '2' THEN
										'Debet'
									ELSE
										'BCA CARD'
									END)
								ELSE
									''
								END) AS tipe_kartu,
								(CASE WHEN a.coaid IS NOT NULL THEN
									(SELECT COALESCE(x.coacode, '') || ' - ' || COALESCE(x.coaname, '') FROM gl_coa x WHERE x.coaid = a.coaid)
								ELSE
									''
								END) AS to, a.an
							FROM bill_patient_deposit a
							WHERE bpdid = " . $rs->fields['bpid'];
					$rsk = $base->dbQuery($sqk);

					if ($rs->fields['credit'] > 0 || $rs->fields['debet'] > 0 || $rs->fields['bcacard'] > 0) # Credit Card: Credit
						$ketcc .= $rsk->fields['origin'] . '<br>('.$rsk->fields['tipe_kartu'].': '.$rsk->fields['cc_number'].')';
					else if ($rs->fields['dptransfer'] > 0) # transfer
						$kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';

					break;
				case 3	: # Refund Transfer
					$sqk = "SELECT (CASE WHEN a.coaid IS NOT NULL THEN
									(SELECT COALESCE(x.coacode, '') || ' - ' || COALESCE(x.coaname, '') FROM gl_coa x WHERE x.coaid = a.coaid)
								ELSE
									''
								END) AS to, a.an
							FROM bill_patient_payback a
							WHERE bppid = " . $rs->fields['bpid'];
				$rsk = $base->dbQuery($sqk);

				if (!$rsk->EOF)
					$kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';
				
				break;
				case 4	: # Refund Credit Card
					$sqk = "SELECT (CASE WHEN b.assurance_id IS NOT NULL THEN
									(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = b.assurance_id)
								ELSE 
									'' 
								END) AS origin, b.cc_number,
								(CASE WHEN a.pay_type = '2' THEN
									(CASE WHEN b.cc_status_done = '1' THEN
										'Credit'
									WHEN b.cc_status_done = '2' THEN
										'Debet'
									ELSE
										'Multipayment'
									END) 
								ELSE 
									''
								END) AS tipe_kartu
							FROM bill_patient_payback a, bill_patient_payment b
							WHERE a.bpayid = b.bpayid AND a.bpayid IS NOT NULL
								AND a.pay_type = '2' AND a.bppid = " . $rs->fields['bpid'];
					$rsk = $base->dbQuery($sqk);

					if (!$rsk->EOF)
						$kett .= $rsk->fields['to'] . ' (an: '.$rsk->fields['an'].')';

					break;
				case 5	: # Credit Note
					# empty description
					break;
				default	: # Just Default
					# empty description
					break;
			}

			$name_penjamin = "";
            if ($rs->fields['no_reg'] != '')
                $name_penjamin = $base->dbgetone("SELECT coalesce(ifirm_name,'Pribadi') FROM regpatient a LEFT JOIN insurance_firm b ON (a.ifirm_id = b.ifirm_id) WHERE a.no_reg = '".$rs->fields['no_reg']."'");

		 	if ($penjamin == '0')
				$ins = 0;

			$ket_pay = $ketcc.'<br style="mso-data-placement:same-cell;"/>'.$kett.'<br style="mso-data-placement:same-cell;"/>'.$ketpk;

			$tpl->assignDynamic('row', array(
				'PBREAK'			=> $pbreak,
				'JENIS_PASIEN'		=> $tr_jenis_pasien,
				'SUM_JENIS_PASIEN'	=> $tr_sum_jenis_pasien,
				'VNO'				=> $nomer,
				'VNO_KWI'			=> $noid,
				'VNO_RM'			=> $rs->fields['cbid'] == 7 || $rs->fields['cbid'] == 8 ? '' : $this->get_medical_record_id($rs->fields['pid']),
				'VNO_REG'			=> $rs->fields['no_reg'],
				'VNAMA_PASIEN'		=> $rs->fields['name_real'],
				'VNAME'    => $rs->fields['nama_kasir'],
				'VPENJAMIN'         => $name_penjamin,
				'VKET'				=> $ket,
				'VKET_PAY'			=> $ket_pay,
				'VCASH'				=> $cash,
				'VCREDIT'			=> $cc,
				'VDEBET'			=> $db,
				'VBCA'				=> $bca, // ini dipakai sebagai multipayment
				'VPIUTANG_FIRM'		=> $ins,
				'VTRANSFER'			=> $trans,
				'VDP'				=> $dpay,
				'VPIUTANG_KARYAWAN'	=> $piutang_karyawan,
				'VDISKON_KU_KASIR'	=> $diskon_ku_kasir, /* type_diskon */
			));

			$jenis_pasien = $rs->fields['jenis_pasien'];

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		// check for company.. should we count it or not?
		$total = $tot_cash + $tot_cc + $tot_db + $tot_bca + $tot_ins + $tot_dptrans + $tot_dp + $tot_trans + $tot_cashdp + $tot_ccdp + $tot_piu + $tot_diskon_ku_kasir; /* type_diskon */

		// total tanpa dari dp
		$totaltanpadp = $tot_cash + $tot_cc + $tot_db + $tot_bca + $tot_ins + $tot_dptrans + $tot_trans + $tot_cashdp + $tot_ccdp + $tot_piu + $tot_diskon_ku_kasir; /* type_diskon */

		switch ($is_inp)
		{
			case 't' : $vrawat = $base->getLang('Rawat Inap'); break;
			case 'f' : $vrawat = $base->getLang('Rawat Jalan'); break;
			default  : $vrawat = $base->getLang('Rawat Inap & Jalan'); break;
		}

		// ------------------ Begin : Modal kasir ------------------ //
		$tpl->defineDynamicBlock(array('modal', 'user_kasir'));
		$sqm = "SELECT kasir, amount, get_name(kasir) AS user_kasir
				FROM kasir_modal
				WHERE input_date BETWEEN '".$dt['start']."' AND '".$dt['end']."' AND kasir IN ($op_id)
				ORDER BY user_kasir";
		$rm = $base->dbQuery($sqm);

		if ($rm->EOF)
			$tpl->Assign('modal', '');
		else {
			$vm = 0;
			$userno = 0;
			$userkasir = '';
			while (!$rm->EOF) {
				$tpl->assignDynamic('modal', array(
					'VUSER'		=> '- '.$rm->fields['user_kasir'],
					'VMODAL'	=> $this->format_money($base, $rm->fields['amount']),
				));

				$vm += $rm->fields['amount'];

				$tpl->parseConcatDynamic('modal');

				if ($userkasir != $rm->fields['user_kasir']) {
					$tpl->assignDynamic('user_kasir', array(
						'USER_KASIR'	=> $base->getLang('Petugas Kasir'),
						'VUSER_KASIR'	=> '('.$rm->fields['user_kasir'].')',
					));

					$userno++;
					$tpl->parseConcatDynamic('user_kasir');
				}

				$userkasir = $rm->fields['user_kasir'];

				$rm->MoveNext();
			}
		}

		if ($userno % 2 == 0) {
			$tpl->assignDynamic('user_kasir', array(
				'USER_KASIR'	=> '&nbsp;',
				'VUSER_KASIR'	=> '&nbsp;',
			));

			$tpl->parseConcatDynamic('user_kasir');
		}

		$tpl->assignDynamic('user_kasir', array(
			'USER_KASIR'	=> $base->getLang('Pj. Kasir'),
			'VUSER_KASIR'	=> '('.$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'supervisor'").')',
		));

		$tpl->parseConcatDynamic('user_kasir');

		$overall += $vm;
		$overalltanpadaridp += $vm;
		// ------------------ End : Modal kasir ------------------ //
//		echo "cash : ".$all_cash;
//		echo "vm : ".$vm;
		$total_cash_mdl = $all_cash + $vm;

		// ---------- buat print to excel ------------
		$arr_qs = $this->Q;
		$arr_qs['is_excel'] = '1';
		unset($arr_qs['TMV3D']);
		unset($arr_qs['TDEV']);
		$count = 0;

		foreach ($arr_qs as $k => $v)
		{
			$tanda = ($count == 0) ? '?' : '&';
			$link_excel .= $tanda.$k."=".$v;

			$count++;
		}

		$link_excel .= '&view_cash='.$view_cash.'&'.MYSID;
		$arr_qprin = $this->Q;
		$arr_qprin['print'] = '1';
		unset($arr_qprin['TMV3D']);
		unset($arr_qprin['TDEV']);
		$count = 0;

		foreach ($arr_qprin as $k => $v)
		{
			$tanda = ($count == 0) ? '?' : '&';
			$link_print .= $tanda.$k."=".$v;

			$count++;
		}

		$link_print .= '&'.MYSID;

		$ket_shift = array("ALL SHIFT", "Shift 1 dini hari (00.00 sd 07.00)", "Shift 1 Pagi (07.00 sd 14.00)", "Shift 2 (14.00 sd 21.00)", "Shift 3 ( 21.00 sd 24.00)");

		if ($penjamin == '0' )
			$tot_ins = $all_ins = 0;

        $this->_infors($base, $tpl);
        $tpl->Assign(array(
			'XLSLINK'						=> $_SERVER['REQUEST_URI'].'&is_excel=1',
			'MYDATE'						=> $dp->dbtstamp2stringina(date('Y-m-d')).' '.date('H:i:s'),
			'SUBTITLE'						=> $vrawat,
			'TITLE'							=> $base->getLang('Laporan Pendapatan Harian Kasir'),
			'PERIODE'						=> $base->getLang('Periode'),
			'VTGL1'							=> $dp->dbtstamp2stringina($dt['start']).' '.date('H:i:s', strtotime($dt['start'])),
			'VTGL2'							=> $dp->dbtstamp2stringina($dt['end']).' '.date('H:i:s', strtotime($dt['end'])),
			'SHIFT'							=> $base->getLang('Shift'),
			'VSHIFT'						=> $ket_shift[$shift],
			'PETUGAS_KASIR'					=> $base->getLang('Petugas Kasir'),
			'VPETUGAS_KASIR'				=> $ops,
			'NO_KWI'						=> $base->getLang('No. Kwitansi'),
			'NO_RM'							=> $base->getLang('No. RM'),
			'NO_REG'						=> $base->getLang('No. Reg'),
			'NAMA_PASIEN'					=> $base->getLang('Nama Pasien'),
			'KET'							=> $base->getLang('Keterangan'),
			'KET_PAY'						=> $base->getLang('Keterangan Pembayaran'),
			'PAY'							=> $base->getLang('Pembayaran Pasien'),
			'CASH'							=> $base->getLang('Cash'),
			'CARD'							=> $base->getLang('Kartu Kredit'),
			'PIUTANG_FIRM'					=> $base->getLang('Piutang Penjamin'),
			'TRANSFER'						=> $base->getLang('Transfer'),
			'DP'							=> $base->getLang('DP'),
			'PIUTANG_KARYAWAN'				=> $base->getLang('Piutang Dokter / Karyawan'),
			'CREDIT'						=> $base->getLang('Credit'),
			'DEBET'							=> $base->getLang('Debet'),
			'SUB_JP'						=> 'SUBTOTAL '.$vjp,
			'VSUB_JP_CASH'					=> $tot_jp_cash != 0 ? $this->format_money($base, $tot_jp_cash) : '',
			'VSUB_JP_CREDIT'				=> $tot_jp_cc != 0 ? $this->format_money($base, $tot_jp_cc) : '',
			'VSUB_JP_DEBET'					=> $tot_jp_db != 0 ? $this->format_money($base, $tot_jp_db) : '',
			'VSUB_JP_BCA'					=> $tot_jp_bca != 0 ? $this->format_money($base, $tot_jp_bca) : '',
			'VSUB_JP_PIUTANG_FIRM'			=> $tot_jp_ins != 0 ? $this->format_money($base, $tot_jp_ins) : '',
			'VSUB_JP_TRANSFER'				=> $tot_jp_trans != 0 ? $this->format_money($base, $tot_jp_trans) : '',
			'VSUB_JP_DP'					=> $tot_jp_dp != 0 ? $this->format_money($base, $tot_jp_dp) : '',
			'VSUB_JP_PIUTANG_KARYAWAN'		=> $tot_jp_piu != 0 ? $this->format_money($base, $tot_jp_piu) : '',
			'VSUB_JP_DISKON_KU_KASIR'		=> $tot_jp_diskon_ku_kasir != 0 ? $this->format_money($base, $tot_jp_diskon_ku_kasir) : '', /* type_diskon */
			'SUM_HALINI'					=> $base->getLang('SUM (Halaman Ini)'),
			'VTOT_CASH_HALINI'				=> $this->format_money($base, $tot_cash),
			'VTOT_CREDIT_HALINI'			=> $this->format_money($base, $tot_cc),
			'VTOT_DEBET_HALINI'				=> $this->format_money($base, $tot_db),
			'VTOT_PIUTANG_FIRM_HALINI'		=> $this->format_money($base, $tot_ins),
			'VTOT_TRANSFER_HALINI'			=> $this->format_money($base, $tot_trans),
			'VTOT_DP_HALINI'				=> $this->format_money($base, $tot_dp),
			'VTOT_PIUTANG_KARYAWAN_HALINI'	=> $this->format_money($base, $tot_piu),
			'VTOT_DISKON_KU_KASIR_HALINI'	=> $this->format_money($base, $tot_diskon_ku_kasir), /* type_diskon */
			'TOT_HALINI'					=> $base->getLang('TOTAL (Halaman Ini)'),
			'VTOT_HALINI'					=> $this->format_money($base, $total),
			'SUM_ALL'						=> $base->getLang('SUM (Semua)'),
			'VTOT_CASH_ALL'					=> $this->format_money($base, $all_cash),
			'VTOT_CREDIT_ALL'				=> $this->format_money($base, $all_cc),
			'VTOT_DEBET_ALL'				=> $this->format_money($base, $all_db),
			'VTOT_BCA_ALL'					=> $this->format_money($base, $all_bca),
			'VTOT_PIUTANG_FIRM_ALL'			=> $this->format_money($base, $all_ins),
			'VTOT_TRANSFER_ALL'				=> $this->format_money($base, $all_trans),
			'VTOT_DP_ALL'					=> $this->format_money($base, $all_dp),
			'VTOT_PIUTANG_KARYAWAN_ALL'		=> $this->format_money($base, $all_piu),
			'VTOT_DISKON_KU_KASIR_ALL'		=> $this->format_money($base, $all_diskon_ku_kasir), /* type_diskon */
			'KASIR'							=> $base->getLang('KASIR'),
			'TOT_CASH_MODAL_ALL'			=> $base->getLang('TOTAL CASH + MODAL (Semua)'),
			'VTOT_CASH_MODAL_ALL'			=> $this->format_money($base, $total_cash_mdl),
			'TOT_ALL'						=> $base->getLang('TOTAL (Semua)'),
			#'VTOT_ALL'						=> $this->format_money($base, $overall),
			'VTOT_ALL'						=> $this->format_money($base, $total),
			'PET_KASIR'						=> $base->getLang('Petugas Kasir'),
			'VPET_KASIR'					=> $_SESSION['userdata']->real_name,
			'PJ_KASIR'						=> $base->getLang('Pj. Kasir'),
			'VPJ_KASIR'						=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'supervisor'"),
		));

		$this->tpl = $tpl;
	} /*}}}*/
}

// }}}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
