<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker: */
// $Id: pharmacy_report.php,v 1.1 2004/08/31 10:59:57 firman Exp $

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Handle stok report module.
 *
 * @author Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @version 2004/09/09
 * @since 2004/09/09 10:37:32
 */
class pharmacy_report extends Modules
{
    // {{{ Properties

    /**
     * An instance of teratemplate object.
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
    var $modname = "Pharmacy Report";

    /**
     * Error message.
     *
     * @param string
     * @access protected
     */
    var $page_msg = "";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of mainpage object.
     * @param string $submenu Submenu name.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 11:27:04
     * @see Modules::Modules()
     */
    function pharmacy_report(&$base, $submenu="")
    {
        if (!defined("BASE_LOADED")) die("nurse: base class not loaded");

        // run parent's constructor.
        parent::Modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            htmldie("nurse: no submenu '$submenu' function");
        }
    }

    // }}}
    // {{{ sub_medical_depot_module()

    /**
     * Build top menu medical_depot module.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @author Luki R <luki@terakorp.com>
     * @since 2004/09/03 11:27:14
     * @see Base::_get_tpl()
     * @see Base::getLang()
     * @see TeraTemplate::defineDynamicBlock()
     * @see TeraTemplate::assignDynamic()
     * @see TeraTemplate::parseConcatDynamic()
     */
    function sub_medical_depot_menu(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');

        $menus = array(
            $base->getLang('Pesan Barang')  =>
                '?mod=pharmacy_depot&cmd=pesan&' . MYSID,
            $base->getLang('Terima Barang') =>
                '?mod=pharmacy_depot&cmd=terima&' . MYSID,
            $base->getLang('List Pesanan')  =>
                '?mod=pharmacy_depot&cmd=list&' . MYSID,
            $base->getLang('Stok Barang')   =>
                '?mod=pharmacy_depot&cmd=list_stok&' . MYSID,
            $base->getLang('Stok Return')   =>
                '?mod=pharmacy_depot&cmd=return&' . MYSID,
            $base->getLang('Adjustment')    =>
                '?mod=pharmacy_depot&cmd=report_adjustment&' . MYSID,
            $base->getLang('Stock Report')  =>
                '?mod=pharmacy_report&cmd=stock_report&' . MYSID
        );

        foreach ($menus as $k => $v) {
            $tpl->assignDynamic('lst', array(
                    'AHREF' => $v,
                    'TITLE' => $k,
                    ));

            $tpl->parseConcatDynamic('lst');
        }

        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command dari module ini dari param 'cmd',
     * dibuat spy file xml tdk terlalu banyak.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 11:27:28
     * @see Modules::get_var()
     * @see pharmacy_report::sub_stock_report()
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            $this->sub_stock_report($base);
        }
    }

    // }}}

    // {{{ sub_stock_report_old()

    /**
     * Default module.
     * Display form and list of items.
     *
     * @param object $base an instance of mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 11:32:49
     */
    function sub_stock_report_old(&$base)
    {
        //$base->db->debug = true;
        // Initialize some variables.
        $tpl = &$base->_get_tpl('pharmacy_report.html');
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row_total');
        $errmsg = $this->page_msg;
        $nama_item = '';
        $periode = '';
        
        // Attempt to get some variables from HTTP-POST.
        $kode_brg = $this->get_var('kode_brg', null);
        $day_start = $this->get_var('day_start', date('d'));
        $day_end = $this->get_var('day_end', date('d'));
        $month = $this->get_var('month', date('m'));
        $year = $this->get_var('year', date('Y'));
        $kode_otoritas_d = $this->get_var('kode_otoritas_d', 'all');
        if($_SESSION['userdata']->ruang!='')
          $kode_otoritas_d = $this->get_var('kode_otoritas_d', $_SESSION['userdata']->ruang);
        
        // Handling over day number error. If date is great than last day in
        // month, last_day will be assign as value.
        $lastday = date('d', mktime(0, 0, 0, $month + 1, 0, $year));
        $day_start = ($day_start > $lastday) ? $lastday : $day_start;
        $day_end = ($day_end > $lastday) ? $lastday : $day_end;

        // Find the whether form is submitted to preform the action.
        if ($this->get_var('submit', null) !== null &&
            $this->get_var('kode_brg', null) !== null &&
            $day_end >= $day_start)
        {
            $kode_brg = strtoupper($kode_brg);
            // Fetch nama_brg from database for display on the page.
            $res = &$base->dbQuery('SELECT nama_brg FROM mst_barang ' .
                                   "WHERE kode_brg='$kode_brg'");
            $res->fetchField(1);
            if (!$res->EOF) {
                $nama_item = '['.$kode_brg.'] '.$res->fields[0];
            }

            $date = new DateParse;
            $periode = sprintf('(%02d %s, %d s/d %02d %s, %d)',
                               $day_start, $date->monthname[$month], $year,
                               $day_end, $date->monthname[$month], $year);
            unset($date);

            // Get right amounts by given options.
			//echo $kode_otoritas_d;
            switch ($kode_otoritas_d) {
                case 'all':
                    $amounts = $this->_getAmountsAll($base, $day_start,
                                    $day_end, $month, $year, $kode_brg);
                    break;
                case 'gk':
                    $amounts = $this->_getAmountsGK($base, $day_start,
                                    $day_end, $month, $year, $kode_brg);
					//echo $kode_otoritas_d;			
                    break;
                default:
                    $amounts = $this->_getAmountsGK_d($base, $day_start,
                                    $day_end, $month, $year, $kode_brg,
                                    $kode_otoritas_d);
					break;
            }

            // Assign total for some fields.
            $totJmlMasuk = 0;
            $totJmlMAdjustment = 0;
            $totTotTerjual = 0;
            $totJmlTerjual = 0;
            $totJmlAdjustment = 0;
            $totJmlRetur = 0;
			$totJmltransfer = 0;

            $img = '<img src="images/icon/discharge.gif" width="16" '.
                     'height="16" align="absmiddle" border="0">';

            foreach ($amounts as $date => $values) {
                $link_adjust = '<a href="" onClick="NewWindow(\''.
                               '?mod=pharmacy_report_popup_adjust&'.
                               'kode_brg=%s&date='.$date.'&mode=%s&%s\', \'\','.
                               '\'800\',\'500\',\'yes\');return false;"'.
                               ">%s&nbsp;{$img}</a>"."\n";
                
                $adjust = $values['jml_adjust'];
                if ($values['jml_adjust'] != 0) {
                    $adjust = sprintf($link_adjust, $kode_brg, 'out', MYSID,
                                      $values['jml_adjust']);
                }

                $adjust_m = $values['jml_adjust_m'];
                if ($values['jml_adjust_m'] != 0) {
                    $adjust_m = sprintf($link_adjust, $kode_brg, 'in', MYSID,
                                        $values['jml_adjust_m']);
                }

                $tpl->assignDynamic('row', array(
                        'VTGL'            => $date,
                        'VSTK_AWAL'       => $values['jml_awal'],
                        'VJML_MASUK'      => $values['jml_masuk'],
                        'VJML_M_ADJUST'   => $adjust_m,
                        'VSTK_AKHIR'      => $values['jml_akhir'],
                        'VTOT_TERJUAL'    =>
                            $this->format_money($base, $values['jml_tot_terjual']),
                        'VJML_TERJUAL'    => $values['jml_terjual'],
                        'VJML_ADJUSTMENT' => $adjust,
                        'VJML_RETUR'      => $values['jml_retur'],
						'VJML_TRANSFER'   => $values['jml_transfer']
                    )
                );

                $tpl->parseConcatDynamic('row');

                $totJmlMasuk += $values['jml_masuk'];
                $totJmlMAdjustment += $values['jml_adjust_m'];
                $totTotTerjual += $values['jml_tot_terjual'];
                $totJmlTerjual += $values['jml_terjual'];
                $totJmlAdjustment += $values['jml_adjust'];
                $totJmlRetur += $values['jml_retur'];
				$totJmlTransfer += $values['jml_transfer'];
            }

            // Display total row.
            if (count($amounts) > 0) {
                $tpl->assign(array(
                        'VTOT_JML_MASUK'      => $totJmlMasuk,
                        'VTOT_JML_MADJUST'    => $totJmlMAdjustment,
                        'VTOT_TOT_TERJUAL'    =>
                            $this->format_money($base, $totTotTerjual),
                        'VTOT_JML_TERJUAL'    => $totJmlTerjual,
                        'VTOT_JML_ADJUSTMENT' => $totJmlAdjustment,
                        'VTOT_JML_RETUR'      => $totJmlRetur,
						'VTOT_JML_TRANSFER'      => $totJmlTransfer
                    )
                );
            } else {
                // Assign 'row_total' block as empty.
                $tpl->assign('row_total', '');
            }
        } else {
            // Assign 'row' block as empty.
            $tpl->assign('row', '');

            // Assign 'row_total' block as empty too.
            $tpl->assign('row_total', '');
        }

        $sql = 'SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d '.
               'WHERE kode_otoritas = 2 ORDER BY otoritas_d';
        $res = $base->dbQuery($sql);

        // Create an combo box for list of available ruangan.
        $indCmbRuangan = str_repeat(' ', 14);
        $cmbRuangan = '';
        $ls_kode_otoritas_d = array();
       // $ls_kode_otoritas_d['all'] = 'SEMUA';
        $ls_kode_otoritas_d['gk'] = 'GUDANG KECIL SAJA';
        while(!$res->EOF) {
            $ls_kode_otoritas_d[$res->fields['kode_otoritas_d']] =
            $res->fields['otoritas_d'];
            $res->moveNext();
        }

        $cmbRuangan = '<select name="kode_otoritas_d" class="textbox">'."\n";
        foreach ($ls_kode_otoritas_d as $value => $text) {
            $selected = $value == $kode_otoritas_d ? ' selected' : '';
            $cmbRuangan .= $indCmbRuangan . '  ' .
                           sprintf('<option value="%s"%s>%s</option>'."\n",
                                   $value, $selected, $text);
        }
        $cmbRuangan .= $indCmbRuangan . '</select>';

        $tpl->assign(
                array(
                    'LIST'          => $base->getLang('Stok Report'),
                    'SID'           => MYSID,
                    'TGL_MULAI'     => $base->getLang('Tanggal Mulai'),
                    'TGL_AKHIR'     => $base->getLang('Tanggal Akhir'),
                    'BULAN'         => $base->getLang('Bulan'),
                    'TAHUN'         => $base->getLang('Tahun'),
                    'ITEM'          => $base->getLang('Item'),
                    'DAY_START'     =>
                        DateParse::get_combo_option_date($day_start),
                    'DAY_END'       =>
                        DateParse::get_combo_option_date($day_end),
                    'MONTH'         =>
                        DateParse::get_combo_option_month_long($month),
                    'YEAR'          =>
                        DateParse::get_combo_option_year($year, 2003, date('Y')),
                    'KODE_ITEM'     => $base->getLang('Kode Item'),
                    'RUANGAN'       => $base->getLang('Ruangan'),
                    'COMBO_RUANGAN' => $cmbRuangan,
                    'VPERIODE'      => $periode,
                    'VNAMA_ITEM'    => $nama_item,
                    'VKODE_BRG'     => $kode_brg,
					'Report_Pergerakan_Stok'=>$base->getlang('Report Pergerakan Stok'),
                	'Tgl'=>$base->getlang('Tgl'),
					'Stok_Awal'=>$base->getlang('Stok Awal'),
					'Stok_Masuk'=>$base->getlang('Stok Masuk'),
					'Masuk'=>$base->getlang('Masuk'),
					'Stok_Keluar'=>$base->getlang('Stok Keluar'),
					'Terjual'=>$base->getlang('Terjual'),
					'Stok_Akhir'=>$base->getlang('Stok Akhir'),
					'Jml'=>$base->getlang('Jumlah'),
					'Rp'=>$base->getlang('Rp'),
					'Cari'=>$base->getLang('cari'),
				)
        );

        $this->tpl = &$tpl;
    }

    // }}}


    // {{{ sub_stock_report()

    /**
     * Default module.
     * Display form and list of items.
     */
    function sub_stock_report(&$base)
    {
        //$base->db->debug = true;
        // Initialize some variables.
        $tpl = &$base->_get_tpl('pharmacy_report.html');
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row_total');
        $errmsg = $this->page_msg;
        $nama_item = '';
        $periode = '';
        
        // Attempt to get some variables from HTTP-POST.
        $kode_brg = $this->get_var('kode_brg', null);
        $day_start = $this->get_var('day_start', date('d'));
        $day_end = $this->get_var('day_end', date('d'));
        $month = $this->get_var('month', date('m'));
        $year = $this->get_var('year', date('Y'));
        $kode_otoritas_d = $this->get_var('kode_otoritas_d', 'all');
        if($_SESSION['userdata']->ruang!='')
          $kode_otoritas_d = $this->get_var('kode_otoritas_d', $_SESSION['userdata']->ruang);
        
        // Handling over day number error. If date is great than last day in
        // month, last_day will be assign as value.
        $lastday = date('d', mktime(0, 0, 0, $month + 1, 0, $year));
        $day_start = ($day_start > $lastday) ? $lastday : $day_start;
        $day_end = ($day_end > $lastday) ? $lastday : $day_end;

        // Find the whether form is submitted to preform the action.
        if ($this->get_var('submit', null) !== null &&
            $day_end >= $day_start)
        {
            if ($this->get_var('xls') != '')
            {
              unset($tpl);
              $this->no_format_money = true;
              $tpl = &$base->_get_tpl('pharmacy_report_xls.html');
              $tpl->defineDynamicBlock('row');
              $tpl->defineDynamicBlock('row_total');
            }

            $kode_brg = strtoupper($kode_brg);

            $date = new DateParse;
            $periode = sprintf('(%02d %s, %d s/d %02d %s, %d)',
                               $day_start, $date->monthname[$month], $year,
                               $day_end, $date->monthname[$month], $year);
            unset($date);
            if ($kode_brg != '') 
            {
              $addsql = " AND aaa.kode_brg_asli='$kode_brg'";
              $addsql2 = " AND b.kode_brg_asli='$kode_brg'";
            }

            //$base->db->debug = true;

            //sql/*{{{*/
            $sql = "SELECT aaa.kode_brg,aaa.nama_brg,aaa.kode_satuan,aaa.kode_brg_asli,
            (COALESCE(awal.jumlah,0)+COALESCE(terima.jumlah,0)-COALESCE(keluar_amprah.jumlah,0)
            -COALESCE(keluar_retur.jumlah,0)-COALESCE(keluar_trans.jumlah,0)-COALESCE(keluar_puyer.jumlah,0)
            -COALESCE(keluar_transfer.jumlah,0)-COALESCE(keluar_labrad.jumlah,0)+COALESCE(adj.jumlah,0)) AS jumlah_awal,
            (COALESCE(awal.jumlah,0)
            +COALESCE(terima.jumlah,0)+COALESCE(terima.jumlah1,0)
            -COALESCE(keluar_amprah.jumlah,0)-COALESCE(keluar_amprah.jumlah1,0)
            -COALESCE(keluar_retur.jumlah,0)-COALESCE(keluar_retur.jumlah1,0)
            -COALESCE(keluar_trans.jumlah,0)-COALESCE(keluar_trans.jumlah1,0)
            -COALESCE(keluar_puyer.jumlah,0)-COALESCE(keluar_puyer.jumlah1,0)
            -COALESCE(keluar_transfer.jumlah,0)-COALESCE(keluar_transfer.jumlah1,0)
            -COALESCE(keluar_labrad.jumlah,0)-COALESCE(keluar_labrad.jumlah1,0)
            +COALESCE(adj.jumlah,0)+COALESCE(adj.jumlah1,0)
            ) AS jumlah_akhir,

            COALESCE(awal.jumlah,0) AS awal_pisan,
            terima.jumlah AS terima,keluar_amprah.jumlah AS keluar_amprah,
            keluar_retur.jumlah AS keluar_retur,keluar_trans.jumlah AS keluar_trans,
            keluar_puyer.jumlah AS keluar_puyer,keluar_transfer.jumlah AS keluar_transfer,
            keluar_labrad.jumlah AS keluar_labrad,adj.jumlah1 AS adj0,
            
            terima.jumlah1 AS terima1,keluar_amprah.jumlah1 AS keluar_amprah1,
            keluar_retur.jumlah1 AS keluar_retur1,keluar_trans.jumlah1 AS keluar_trans1,
            keluar_puyer.jumlah1 AS keluar_puyer1,keluar_transfer.jumlah1 AS keluar_transfer1,
            keluar_labrad.jumlah1 AS keluar_labrad1,adj.jumlah1 AS adj1,

            adj.jumlah_in AS adj_in, adj.jumlah_out AS adj_out,keluar_trans.nilai_terjual,keluar_puyer.nilai_puyer_terjual

            FROM
            mst_barang aaa
            LEFT JOIN
            (
            ---AWAL
            select a.kode_brg,sum(CASE WHEN COALESCE(c.is_log,'f')='f' THEN (case when asal_barang=5 then jumlah else jumlah_terima end) ELSE a.jumlah_terima END) as jumlah
            from stok_gudang_kecil a, mst_barang b, mst_golongan c
            where
            asal_barang IN(5,15) and isold=false
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --AND a.kode_brg='OBT01248'
            AND a.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) awal ON aaa.kode_brg=awal.kode_brg
            LEFT JOIN
            (
            ---TERIMA
            select a.kode_brg,
            SUM(
            CASE WHEN DATE(tgl_stok) < '{$year}-{$month}-{$day_start}' THEN
            (CASE WHEN COALESCE(c.is_log,'f')='f' THEN (case when tgl_stok < (SELECT MAX(a.freeze_edate) FROM stock_take a)
            then jumlah else jumlah_terima end) ELSE jumlah_terima END)
            ELSE 0 END
            ) as jumlah,
            SUM(
            CASE WHEN DATE(tgl_stok) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            (CASE WHEN COALESCE(c.is_log,'f')='f' THEN (case when tgl_stok < (SELECT MAX(a.freeze_edate) FROM stock_take a)
            then jumlah else jumlah_terima end) ELSE jumlah_terima END)
            ELSE 0 END
            ) as jumlah1
            from stok_gudang_kecil a, mst_barang b, mst_golongan c
            where isold='f' 
            and asal_barang IN (0,1,2,3,4,6,7,8,9,10,12)
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --and a.kode_brg='OBT01248'
            and a.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) terima ON (aaa.kode_brg=terima.kode_brg)
            LEFT JOIN
            (
            ---KELUAR AMPRAH, di kode_gk<>1 gimana?
            select a.kode_brg,
            sum(
            CASE WHEN DATE(tgl_skb) < '{$year}-{$month}-{$day_start}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(tgl_skb) >(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(tgl_skb) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(tgl_skb) >(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah1
            from skb_gudang_kecil_d a,skb_gudang_kecil d , mst_barang b, mst_golongan c
            where 
            a.kode_skbgk=d.kode_skbgk
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --and a.kode_brg='OBT01248'
            and d.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) keluar_amprah ON (aaa.kode_brg=keluar_amprah.kode_brg)
            LEFT JOIN
            (
            ---KELUAR retur supp gudang farmasi
            select a.kode_brg,
            sum(
            CASE WHEN DATE(tgl_srb) < '{$year}-{$month}-{$day_start}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(tgl_srb) >(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(tgl_srb) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(tgl_srb) >(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah1
            from srb_gudang_kecil_d a,srb_gudang_kecil d, mst_barang b, mst_golongan c
            where 
            a.kode_srbgk=d.kode_srbgk and status='t'
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --and a.kode_brg='OBT01248'
            and d.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) keluar_retur ON (aaa.kode_brg=keluar_retur.kode_brg)
            LEFT JOIN
            (
            ---KELUAR transaksi pasien
            select a.kode_brg,
            sum(
            CASE WHEN DATE(d.tanggal) < '{$year}-{$month}-{$day_start}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(d.tanggal)>(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat,0)=0) THEN d.kode_gk ElSE a.kode_gk_obat END)))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(d.tanggal) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            get_convert_satuan((CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(d.tanggal)>(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat,0)=0) THEN d.kode_gk ElSE a.kode_gk_obat END)))
            THEN a.banyak ELSE 0 END) ELSE a.banyak END),a.kode_brg,a.kode_satuan,get_default_satuan(a.kode_brg))
            ELSE 0 END
            ) as jumlah1,
            sum(
            CASE WHEN DATE(d.tanggal) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            (CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(d.tanggal)>(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat,0)=0) THEN d.kode_gk ElSE a.kode_gk_obat END)))
            THEN a.jumlah ELSE 0 END) ELSE a.jumlah END)
            ELSE 0 END
            ) AS nilai_terjual
            FROM transaksi_d a,transaksi d, mst_barang b, mst_golongan c
            where
            a.kode_trans=d.kode_trans
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan $addsql2
            --and a.kode_brg='OBT01248'
            AND (CASE WHEN (COALESCE(a.kode_gk_obat,0)=0) THEN d.kode_gk ELSE a.kode_gk_obat END)={$kode_otoritas_d}
            GROUP BY a.kode_brg
            ) keluar_trans ON (aaa.kode_brg=keluar_trans.kode_brg)
            LEFT JOIN
            (
            ---KELUAR transaksi resep_puyer
            select a.kode_brg,
            sum(
            CASE WHEN DATE(d.tanggal) < '{$year}-{$month}-{$day_start}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (DATE(d.tanggal)>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat_puyer,0)=0) THEN d.kode_gk Else a.kode_gk_obat_puyer End)))
            THEN a.banyak ELSE 0 END) ELSE banyak END
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(d.tanggal) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (d.tanggal>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat_puyer,0)=0) THEN d.kode_gk Else a.kode_gk_obat_puyer End)))
            THEN a.banyak ELSE 0 END) ELSE banyak END
            ELSE 0 END
            ) as jumlah1,
            sum(
            CASE WHEN DATE(d.tanggal) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (d.tanggal>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=(CASE WHEN (COALESCE(a.kode_gk_obat_puyer,0)=0) THEN d.kode_gk Else a.kode_gk_obat_puyer End)))
            THEN a.jumlah ELSE 0 END) ELSE a.jumlah END
            ELSE 0 END
            ) as nilai_puyer_terjual
            FROM transaksi_puyer_d a,transaksi d, mst_barang b, mst_golongan c
            where
            a.kode_trans=d.kode_trans
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan $addsql2
            --and a.kode_brg='OBT01248'
            AND (CASE WHEN (COALESCE(a.kode_gk_obat_puyer,0)=0) THEN d.kode_gk Else a.kode_gk_obat_puyer End)={$kode_otoritas_d}
            GROUP BY a.kode_brg
            ) keluar_puyer ON (aaa.kode_brg=keluar_puyer.kode_brg)
            LEFT JOIN
            (
            ---KELUAR TRANSFER
            select a.kode_brg,
            sum(
            CASE WHEN DATE(tgl_transfer) < '{$year}-{$month}-{$day_start}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (tgl_transfer>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk_asal))
            THEN a.banyak ELSE 0 END) ELSE banyak END
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(tgl_transfer) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (tgl_transfer>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=d.kode_gk_asal))
            THEN a.banyak ELSE 0 END) ELSE banyak END
            ELSE 0 END
            ) as jumlah1
            from transfer_obat_d a,transfer_obat d , mst_barang b, mst_golongan c
            where
            a.toid=d.toid
            AND a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --and a.kode_brg='OBT01248'
            and d.kode_gk_asal={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) keluar_transfer ON (aaa.kode_brg=keluar_transfer.kode_brg)
            LEFT JOIN
            (
            ---KELUAR LOG_LAB_RAD
            select a.kode_brg,
            sum(
            CASE WHEN DATE(log_time) < '{$year}-{$month}-{$day_start}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (log_time>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=a.kode_gk))
            THEN log_jumlah ELSE 0 END) ELSE log_jumlah END
            ELSE 0 END
            ) as jumlah,
            sum(
            CASE WHEN DATE(log_time) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
            CASE WHEN COALESCE(c.is_log,'f')='f' THEN
            (CASE WHEN (log_time>=(SELECT DATE(MAX(aa.freeze_edate)) FROM stock_take aa WHERE aa.kode_gk=a.kode_gk))
            THEN log_jumlah ELSE 0 END) ELSE log_jumlah END
            ELSE 0 END
            ) as jumlah1
            from log_lab_rad a , mst_barang b, mst_golongan c
            where 
            a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            --and a.kode_brg='OBT01248'
            and a.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) keluar_labrad ON (aaa.kode_brg=keluar_labrad.kode_brg)
            LEFT JOIN
            (
            ---MASUKI/KELUAR ADJ
             select a.kode_brg,
             sum(
             CASE WHEN DATE(a.tgl_adj) < '{$year}-{$month}-{$day_start}' THEN
             adjusment
             ELSE 0 END
             ) as jumlah,
             sum(
             CASE WHEN DATE(a.tgl_adj) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}' THEN
             adjusment
             ELSE 0 END
             ) as jumlah1,
             sum(
             CASE WHEN ((DATE(a.tgl_adj) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}') 
               AND (adjusment<0)) THEN
             adjusment
             ELSE 0 END
             ) as jumlah_out,
             sum(
             CASE WHEN ((DATE(a.tgl_adj) BETWEEN '{$year}-{$month}-{$day_start}' AND '{$year}-{$month}-{$day_end}') 
               AND (adjusment>0)) THEN
             adjusment
             ELSE 0 END
             ) as jumlah_in
             FROM adjusment_gk a, mst_barang b, mst_golongan c
             where
            a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan
            and isold='f' and is_adj_take='f' AND adjusment<>0
            --AND a.kode_brg='OBT01248'
            and a.kode_gk={$kode_otoritas_d} $addsql2
            GROUP BY a.kode_brg
            ) adj ON (aaa.kode_brg=adj.kode_brg)
            WHERE
            (
            (COALESCE(awal.jumlah,0)
            +COALESCE(terima.jumlah,0)+COALESCE(terima.jumlah1,0)
            -COALESCE(keluar_amprah.jumlah,0)-COALESCE(keluar_amprah.jumlah1,0)
            -COALESCE(keluar_retur.jumlah,0)-COALESCE(keluar_retur.jumlah1,0)
            -COALESCE(keluar_trans.jumlah,0)-COALESCE(keluar_trans.jumlah1,0)
            -COALESCE(keluar_puyer.jumlah,0)-COALESCE(keluar_puyer.jumlah1,0)
            -COALESCE(keluar_transfer.jumlah,0)-COALESCE(keluar_transfer.jumlah1,0)
            -COALESCE(keluar_labrad.jumlah,0)-COALESCE(keluar_labrad.jumlah1,0)
            +COALESCE(adj.jumlah,0)+COALESCE(adj.jumlah1,0)
            )<>0 
            OR
            (
            COALESCE(terima.jumlah1,0)
            +COALESCE(keluar_amprah.jumlah1,0)
            +COALESCE(keluar_retur.jumlah1,0)
            +COALESCE(keluar_trans.jumlah1,0)
            +COALESCE(keluar_puyer.jumlah1,0)
            +COALESCE(keluar_transfer.jumlah1,0)
            +COALESCE(keluar_labrad.jumlah1,0)
            +COALESCE(ABS(adj.jumlah1),0)
            )<>0 
            )
            $addsql
            ORDER BY
            (COALESCE(terima.jumlah1,0)+COALESCE(keluar_amprah.jumlah1,0)
            +COALESCE(keluar_retur.jumlah1,0)+COALESCE(keluar_trans.jumlah1,0)+COALESCE(keluar_puyer.jumlah1,0)
            +COALESCE(keluar_transfer.jumlah1,0)+COALESCE(keluar_labrad.jumlah1,0)+COALESCE(adj.jumlah1,0)) DESC
            ";/*}}}*/

            $rs = $base->dbquery($sql);
            if ($rs->EOF)
            {
              $tpl->Assign('row','');
            }
            while (!$rs->EOF)
            {
              


                $tpl->assignDynamic('row', array(
                        'VTGL'            => $rs->fields['kode_brg_asli'].".".$rs->fields['nama_brg'],
                        'VSTK_AWAL'       => $rs->fields['jumlah_awal'],
                        'VJML_MASUK'      => $rs->fields['terima1'],
                        'VJML_M_ADJUST'   => floatval($rs->fields['adj_in']),
                        'VSTK_AKHIR'      => $rs->fields['jumlah_akhir'],
                        'VTOT_TERJUAL'    => $this->format_money($base, $rs->fields['nilai_terjual']+$rs->fields['nilai_puyer_terjual']),
                        'VJML_TERJUAL'    => $rs->fields['keluar_trans1']+$rs->fields['keluar_puyer1'],
                        'VJML_ADJUSTMENT' => floatval(abs($rs->fields['adj_out'])),
                        'VJML_RETUR'      => floatval($rs->fields['keluar_retur1']),
						            'VJML_TRANSFER'   => $rs->fields['keluar_transfer1']+$rs->fields['keluar_amprah1'],
                    )
                );

                $tpl->parseConcatDynamic('row');

              $rs->moveNext();
            }
            
            $tpl->assign('row_total', '');


        }
        else
        {
              $tpl->Assign('row','');
              $tpl->assign('row_total', '');
        }

        $sql = 'SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d '.
               'WHERE kode_otoritas <> -1 ORDER BY otoritas_d';
        $res = $base->dbQuery($sql);

        // Create an combo box for list of available ruangan.
        $indCmbRuangan = str_repeat(' ', 14);
        $cmbRuangan = '';
        $ls_kode_otoritas_d = array();
       // $ls_kode_otoritas_d['all'] = 'SEMUA';
        //$ls_kode_otoritas_d['gk'] = 'GUDANG KECIL SAJA';
        while(!$res->EOF) {
            $ls_kode_otoritas_d[$res->fields['kode_otoritas_d']] =
            $res->fields['otoritas_d'];
            $res->moveNext();
        }

        $cmbRuangan = '<select name="kode_otoritas_d" class="textbox">'."\n";
        foreach ($ls_kode_otoritas_d as $value => $text) {
            $selected = $value == $kode_otoritas_d ? ' selected' : '';
            $cmbRuangan .= $indCmbRuangan . '  ' .
                           sprintf('<option value="%s"%s>%s</option>'."\n",
                                   $value, $selected, $text);
        }
        $cmbRuangan .= $indCmbRuangan . '</select>';

        $tpl->assign(
                array(
                    'LIST'          => $base->getLang('Stok Report'),
                    'SID'           => MYSID,
                    'TGL_MULAI'     => $base->getLang('Tanggal Mulai'),
                    'TGL_AKHIR'     => $base->getLang('Tanggal Akhir'),
                    'BULAN'         => $base->getLang('Bulan'),
                    'TAHUN'         => $base->getLang('Tahun'),
                    'ITEM'          => $base->getLang('Item'),
                    'DAY_START'     =>
                        DateParse::get_combo_option_date($day_start),
                    'DAY_END'       =>
                        DateParse::get_combo_option_date($day_end),
                    'MONTH'         =>
                        DateParse::get_combo_option_month_long($month),
                    'YEAR'          =>
                        DateParse::get_combo_option_year($year, 2003, date('Y')),
                    'KODE_ITEM'     => $base->getLang('Kode Item'),
                    'RUANGAN'       => $base->getLang('Ruangan'),
                    'COMBO_RUANGAN' => $cmbRuangan,
                    'VPERIODE'      => $periode,
                    'VNAMA_ITEM'    => $nama_item,
                    'VKODE_BRG'     => $kode_brg,
					'Report_Pergerakan_Stok'=>$base->getlang('Report Pergerakan Stok'),
                	'Tgl'=>$base->getlang('Tgl'),
					'Stok_Awal'=>$base->getlang('Stok Awal'),
					'Stok_Masuk'=>$base->getlang('Stok Masuk'),
					'Masuk'=>$base->getlang('Masuk'),
					'Stok_Keluar'=>$base->getlang('Stok Keluar'),
					'Terjual'=>$base->getlang('Terjual'),
					'Stok_Akhir'=>$base->getlang('Stok Akhir'),
					'Jml'=>$base->getlang('Jumlah'),
					'Rp'=>$base->getlang('Rp'),
					'Cari'=>$base->getLang('cari'),
				)
        );

            if (($this->get_var('submit', null) !== null &&
                              $day_end >= $day_start)&& ($this->get_var('xls') != ''))
            {
              header('content-type: application/vnd.ms-excel');
              header('Content-Disposition: attachment; filename=stock_report.xls');
              $tpl->echoParsedpage();
              exit;
            }
                


        $this->tpl = &$tpl;
    }

    // }}}
    
    // {{{ sub_popup_select_item()

    /**
     * Display list of items popup window.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 11:33:09
     */
    function sub_popup_select_item(&$base)
    {
        $tpl = &$base->_get_tpl('select_items.html');
        $tpl->defineDynamicBlock(array('row'));

        $keyw = strtoupper($this->get_var('keyw', ''));

        $sql = 'SELECT kode_brg_asli as kode_brg, nama_brg, kode_satuan, get_satuan(kode_brg) '.
               'AS allsatuan FROM mst_barang '.
               "WHERE UPPER(kode_brg) LIKE '%%{$keyw}%%' OR ".
               "nama_brg LIKE '%%{$keyw}%%' OR ".
			   "UPPER(kode_brg_asli) LIKE '%%{$keyw}%%' ".
               'ORDER BY kode_brg';

        // Build navigation pages.
        $navbar = new TeraNavbar($base);
        $res = $navbar->Execute($sql, $base->kcfg['maxnum'],
                                $base->kcfg['maxnum']);
        $navs = '';
        $links = $navbar->getlinks('all', 'on');

        if(!$res->EOF) {
            foreach ($links as $link) {
                $navs .= $link . '&nbsp;&nbsp;';
            }

            $tpl->assign('PREVNEXT', $navs);
        } else {
            $tpl->assign('PREVNEXT', '');
        }

        if ($res->EOF) {
            $tpl->assign('row', '');
        }

        while (!$res->EOF) {
            $namaBrg = $res->fields['nama_brg'];
            $allSat = $res->fields['allsatuan'];
            $allSat = array_unique(explode(' ', trim($allSat)));
            $allSat = implode(',', $allSat);

            $tpl->AssignDynamic('row', array(
                'VKODE'  => $res->fields['kode_brg'],
                'VKODES' => "'{$res->fields['kode_brg']}'",
                'VITEM'  => $namaBrg ,
                'VSAT'   => $allSat
            ));

            $tpl->parseConcatDynamic('row');
            $res->moveNext();
        }
		{
			$tpl->assign(array(
				'Kode_Item'=>$base->getLang('kode item'),
				'Nama_Item'=>$base->getLang('nama item'),
				'Satuan'=>$base->getLang('satuan'),
				'Tutup'=>$base->getLang('tutup'),
				'SID'=>MYSID,
			));
		}

        $this->tpl = $tpl;
    }

    // }}}
    // {{{ _getAmountsAll()

    /**
     * Get all amounts in date range.
     *
     * @param object $base An instance of Base object.
     * @param int $day_start Start day number.
     * @param int $day_end End day number.
     * @param int $month Month number.
     * @param int $year Year number with century, e.g (2000).
     * @param int $kode_brg kode_brg value.
     *
     * @return array List of amounts with date as key.
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 17:28:14
     */
    function _getAmountsAll(&$base, $day_start, $day_end, $month, $year,
                            $kode_brg)
    {
        $fDate = date('Y-m-d', mktime(0, 0, 0, $month, $day_start - 1, $year));
        $sql = "SELECT detail_stock_amount(" .
                    "'$kode_brg', DATE('$fDate')" .
               ") AS amount";

        $res = &$base->dbQuery($sql);
        $amount = explode(':', $res->fields['amount']);
        $jmlAkhir = $amount[0];

        $amounts = array();
        for ($i = $day_start; $i <= $day_end; $i++) {
            $fDate = date('Y-m-d', mktime(0, 0, 0, $month, $i, $year));
            $sql = "SELECT detail_stock_amount(" .
                        "'$kode_brg', DATE('$fDate')" .
                    ") AS amount";
            $res = &$base->dbQuery($sql);

            /**
             * 0 = jumlah akhir
             * 1 = jumlah datang
             * 2 + 6 = jumlah retur
             * 3 + 5 = jumlah adjusment
             * 4 = jumlah terjual
             * 7 = jumlah total terjual
             * 8 = jumlah masuk
             */
            $amount = explode(':', $res->fields['amount']);

            $jmlAwal = $jmlAkhir; 
            $jmlAkhir = $amount[0];
            $jmlTotTerjual = $amount[7];
            $jmlTerjual = $amount[4];
            $jmlRetur = $amount[2] + $amount[6];
            $jmlMasuk = $amount[8];

            // logical calculation for adjustment.
            $tmp = $amount[3] + $amount[5];
            $jmlAdjust_M = $jmlAdjust = 0;
            if ($tmp < 0) {
                $jmlAdjust_M = abs($tmp);
            } else {
                $jmlAdjust = $tmp;
            }

            $amounts[$fDate] = array(
                'jml_awal'        => $jmlAwal,
                'jml_akhir'       => $jmlAkhir,
                'jml_masuk'       => $jmlMasuk,
                'jml_terjual'     => $jmlTerjual,
                'jml_tot_terjual' => $jmlTotTerjual,
                'jml_retur'       => $jmlRetur,
                'jml_adjust'      => $jmlAdjust,
                'jml_adjust_m'    => $jmlAdjust_M
            );
        }

        return $amounts;
    }

    // }}}
    // {{{ _getAmountGK()

    /**
     * Get all amounts per date, filtered by kode_otoritas = 2 in date range.
     *
     * @param object $base An instance of Base object.
     * @param int $day_start Start day number.
     * @param int $day_end End day number.
     * @param int $month Month number.
     * @param int $year Year number with century, e.g (2000).
     * @param int $kode_brg kode_brg value.
     *
     * @return array List of amounts with date as key.
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/06 11:05:22
     */
    function _getAmountsGK(&$base, $day_start, $day_end, $month, $year,
                           $kode_brg)
    {
        $sql = 'SELECT kode_otoritas_d FROM mst_otoritas_d '.
               'WHERE kode_otoritas = 2';
        $res = &$base->dbQuery($sql);
        
        // Get all kodes where kode_otoritas = 2 (Gudang Kecil).
        $kodes = array();
        if ($res) {
            while ($row = $res->fetchRow()) {
                $kodes[] = $row['kode_otoritas_d'];
            }
        }

        // Initialize some variables.
        $lsJmlAwal = array();
        $lsJmlAkhir = array();
        $lsJmlMasuk = array();
        $lsJmlTerjual = array();
        $lsJmlTotTerjual = array();
        $lsJmlRetur = array();
        $lsJmlAdjust = array();
        $lsJmlAdjust_M = array();
		$lsJmltransfer = array();
        
        // Scan all kode for get amounts.
        foreach ($kodes as $kode) {
            $amounts = $this->_getAmountsGK_d($base, $day_start, $day_end,
                                              $month, $year, $kode_brg, $kode);

            // Save all values to the cache before.
            foreach ($amounts as $date => $amount) {
                $lsJmlAwal[$date][$kode] = $amounts[$date]['jml_awal'];
                $lsJmlAkhir[$date][$kode] = $amounts[$date]['jml_akhir'];
                $lsJmlMasuk[$date][$kode] = $amounts[$date]['jml_masuk'];
                $lsJmlTerjual[$date][$kode] = $amounts[$date]['jml_terjual'];
                $lsJmlTotTerjual[$date][$kode] = $amounts[$date]['jml_tot_terjual'];
                $lsJmlRetur[$date][$kode] = $amounts[$date]['jml_retur'];
                $lsJmlAdjust[$date][$kode] = $amounts[$date]['jml_adjust'];
                $lsJmlAdjust_M[$date][$kode] = $amounts[$date]['jml_adjust_m'];
				$lsJmltransfer[$date][$kode] = $amounts[$date]['jml_transfer'];
            }
        }
        unset($kodes);

        // Now calculate amounts per date for all item's values.
        $amounts = array();
        foreach ($lsJmlAwal as $date => $values) {
            $amounts[$date]['jml_awal'] = array_sum($lsJmlAwal[$date]);
            $amounts[$date]['jml_akhir'] = array_sum($lsJmlAkhir[$date]);
            $amounts[$date]['jml_masuk'] = array_sum($lsJmlMasuk[$date]);
            $amounts[$date]['jml_terjual'] = array_sum($lsJmlTerjual[$date]);
            $amounts[$date]['jml_tot_terjual'] = array_sum($lsJmlTotTerjual[$date]);
            $amounts[$date]['jml_retur'] = array_sum($lsJmlRetur[$date]);
            $amounts[$date]['jml_adjust'] = array_sum($lsJmlAdjust[$date]);
            $amounts[$date]['jml_adjust_m'] = array_sum($lsJmlAdjust_M[$date]);
			$amounts[$date]['jml_transfer'] = array_sum($lsJmltransfer[$date]);
        }

        return $amounts;
    }

    // }}}
    // {{{ _getAmountsGK_d()

    /**
     * Get all amounts per date, filtered by kode_otoritas = 2 and
     * kode_otoritas_d in date range.
     *
     * @param object $base An instance of Base object.
     * @param int $day_start Start of day number.
     * @param int $day_end End of day number.
     * @param int $month Month number.
     * @param int $year Year number with centusry, e.g (2000).
     * @param int $kode_brg kode_brg value.
     * @param int $kode_otoritas_d kode_otoritas_d value.
     *
     * @return array List of amounts with date as key.
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/03 17:29:50
     */
    function _getAmountsGK_d(&$base, $day_start, $day_end, $month, $year,
                             $kode_brg, $kode_otoritas_d)
    {
        $fDate = date('Y-m-d', mktime(0, 0, 0, $month, $day_start - 1, $year));
        //$sql = "SELECT detail_stock_amount_gk(".
        //            "'$kode_brg', DATE('$fDate'), $kode_otoritas_d".
        //       ") AS amount";
		$sql = "SELECT detail_stock_amount_report(".
                       "'$kode_brg', DATE('$fDate'), $kode_otoritas_d".
                    ") AS amount";
        $res = &$base->dbQuery($sql);
        $amount = explode(':', $res->fields['amount']);
        $jmlAkhir = $amount[1];

        $amounts = array();
        for ($i = $day_start; $i <= $day_end; $i++) {
            $fDate = date('Y-m-d', mktime(0, 0, 0, $month, $i, $year));
           // $sql = "SELECT detail_stock_amount_gk(".
           //             "'$kode_brg', DATE('$fDate'), $kode_otoritas_d".
          //          ") AS amount";
		   $sql = "SELECT detail_stock_amount_report(".
                       "'$kode_brg', DATE('$fDate'), $kode_otoritas_d".
                    ") AS amount";
			$base->db->debug = true; //sebelum query
			$res = &$base->dbQuery($sql);
			$base->db->debug = false; //sesudah query
            
			/** 
             -* 0 = jumlah akhir
             -* 1 = jumlah datang
             -* 2 = jumlah terjual
             -*- 3 = jumlah adjusment
             -* 4 = jumlah retur
             -* 5 = jumlah total terjual
             -* 6 = jumlah masuk
			 EDIT by AKIM CAVALERA
			 * 0 = jml_stockawal
			 * 1 = jml_all
			 * 2 = jml_datang
			 * 3 = jml_keluar_transaksi
			 * 4 = jml_adj_gk
			 * 5 = jml_retur_gk
			 * 6 = total_jual
			 * 7 = jml_datang_daily
			 * 8 = jml_transfer
			 */
            $amount = explode(':', $res->fields['amount']);

            $jmlAwal = $jmlAkhir;
            $jmlAkhir = $amount[1];
            $jmlTotTerjual = $amount[6];
            $jmlTerjual = $amount[3];
            $jmlRetur = $amount[5];
            $jmlMasuk = $amount[2];
			$jmltrasfermasuk = $amount[9];
			$jmltrasfer = $amount[8];

            // logical calculation for adjustment.
            $tmp = $amount[4];
            $jmlAdjust_M = $jmlAdjust = 0;
            if ($tmp < 0) {
                $jmlAdjust_M = abs($tmp);
            } else {
                $jmlAdjust = $tmp;
            }

            $amounts[$fDate] = array(
                'jml_awal'        => $jmlAwal,
                'jml_akhir'       => $jmlAkhir,
                'jml_masuk'       => $jmlMasuk,
                'jml_terjual'     => $jmlTerjual,
                'jml_tot_terjual' => $jmlTotTerjual,
                'jml_retur'       => $jmlRetur,
                'jml_adjust'      => $jmlAdjust,
                'jml_adjust_m'    => $jmlAdjust_M,
				'jml_transfer'	  => $jmltrasfer,
				'jml_transfermasuk'=>$jmltrasfermasuk,	
            );
        }

        return $amounts;
    }

    // }}}
    // {{{ sub_report_adjust_detail()

    /**
     * View adjustment detail for specified kode_brg and date
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/09 10:09:34
     */
    function sub_report_adjust_detail(&$base)
    {
        $tpl = &$base->_get_tpl('pharmacy_report_popup_adjust.html');
        $tpl->defineDynamicBlock('row');
        $kode_brg = $this->get_var('kode_brg');
        $mode = $this->get_var('mode');
        $date = $this->get_var('date');
        $exp_date = explode('-', $date);
        if (count($exp_date) != 3) {
        }

        $filter_val = 'a.selisih > 0';
        if ($mode == 'in') {
            $filter_val = 'a.selisih < 0';
        }

        $sql = 'SELECT a.*,b.nama_brg,b.kode_satuan '.
               'FROM adjusment_gk a '.
               'LEFT JOIN mst_barang b ON a.kode_brg = b.kode_brg '.
			   "WHERE a.kode_brg='$kode_brg' AND date(a.tgl_adj) ='{$date}' ".
               "AND $filter_val";

        $navbar = new TeraNavbar($base);
        $res = $navbar->Execute($sql, $base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $nav = "";
        $links = $navbar->getlinks("all","on");

        if (!$rs->EOF) {
            foreach ($links as $link) {
                $nav .= $link ."&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        } else {
            $tpl->assign('PREVNEXT','');
			$tpl->assign('row',"<tr><td colspan='9'>Data Tidak ditemukan</td></tr>");
        }

        $dateparse = new DateParse;
		while (!$res->EOF) {
	        $tpl->AssignDynamic('row', array(
			    'VKB'	=> $res->fields['kode_brg'],
				'VNB'	=> $res->fields['nama_brg'],
				'VSA'	=> $res->fields['kode_satuan'],
				'VRG'   => ($res->fields['kode_gk']!='')?$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d='".$res->fields['kode_gk']."'"):' - ',
				'VST'	=> $dateparse->dbtstamp2string($res->fields['tgl_stok']),
				'VAD'	=> $dateparse->dbtstamp2string($res->fields['tgl_adj']),
				'VJM'	=> $res->fields['selisih'],
				'VPE'	=> (!empty($res->fields['create_id']))?$this->_get_patient_name($base,$res->fields['create_id']):'',
				'VKE'	=> $res->fields['keterangan'],
			));
			
            $tpl->parseConcatDynamic('row');
            $res->moveNext();
		}

		$this->tpl = $tpl;
    }

    // }}}
}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
