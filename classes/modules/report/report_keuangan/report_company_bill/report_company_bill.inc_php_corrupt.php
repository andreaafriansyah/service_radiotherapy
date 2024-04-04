<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2003-2004 PT. Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
//
// $Id: report_company_bill.php,v 1.2 2004/12/28 11:33:35 firman Exp $

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');

/**
 * Class for generating company bills list report.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @subpackage Report
 * @subpackage Report Keuangan
 *
 * CHANGELOG
 * ---------
 * 2004/12/28 11:31:53
 * o _view_rekap_inap(), added new feature save to excel.
 * o _view_rekap_jalan(), added new feature save to excel.
 *
 * 2004/12/30 12:52:30
 * o fixed _view_rekap_inap(), disable money format when save to excel.
 * o fixed _view_rekap_jalan(), disable money format when save to excel.
 */
class report_company_bill extends report_keuangan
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
    var $modname = "Report Keuangan";

    /**
     * Error message.
     *
     * @param string
     * @access protected
     */
    var $errormsg = "";

    var $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='create_ar' FOR UPDATE";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of mainpage object.
     * @param string $submenu Submenu name.
     *
     * @access public
     */
     
    function report_company_bill(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('report_company_bill: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("report_company_bill: undefined method $func");
        }
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {            
            $this->sub_ar_company_bill_list($base);
        }
    }/*}}}*/

 
		function sub_finance_ar_menu_old($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('A/R Company Bill'));
		$tpl->defineDynamicBlock('lst');
	
		$menus = array(
	      		$base->getLang('A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list".MYSID,
	      		$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
						$base->getLang('A/R Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
						$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report&".MYSID,
						$base->getLang('Uninvoiced Bill')	=>	"?mod=report_company_bill&cmd=report_uninvoiced_bill&".MYSID,
	      	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/
	
	function sub_finance_ar_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('A/R Company Bill'));
		$tpl->defineDynamicBlock('lst');
	
		$menus = array(
	      $base->getLang('A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list".MYSID,
	      $base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				$base->getLang('A/R Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
				$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				$base->getLang('A/R Reporting (NEW BANGET)')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
				//$base->getLang('Uninvoiced Bill')	=>	"?mod=report_company_bill&cmd=report_uninvoiced_bill&".MYSID,
				//$base->getLang('AR Aging')	=>	"?mod=report_company_bill&cmd=report_invoice_aging&".MYSID,
				//$base->getLang('Debtor Aging')	=>	"?mod=report_company_bill&cmd=report_ar_aging&".MYSID,
				//$base->getLang('Subsidiary AR')	=>	"?mod=report_company_bill&cmd=ar_subsidiary&".MYSID,
				// tambahan report admedika Nirwan (24112008)
				//$base->getLang('Admedika Report')	=>	"?mod=report_company_bill&cmd=ar_admedika_lampiran&".MYSID,
		 	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/

   	//BARU EDIT
	function sub_ar_company_bill_list_duedate(&$base)/*{{{*/
  {    	    		
        //$base->db->debug = true;
	       
	       $is_excel = $this->get_var('is_excel');
	       
	        if ($is_excel == 1)
        	{
	        	header('content-type: application/vnd.ms-excel');
	          header('Content-Disposition: attachment; filename=ar_payment_list.xls');
	        	$tpl =& $base->_get_tpl('ar_company_bill_list_excel.html');
          }
	        else $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		      
		      $tpl1 = & $tpl->defineDynamicBlock('grp');
	        $tpl2 = & $tpl1->defineDynamicBlock('row');
    		
    		// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
          foreach ($dates as $k=>$v)
          {
            $tpl->Assign($k,$v);
          }
          $is_inpatient = $this->get_var('is_inpatient');
          $tpl->Assign('is_inpatient',$is_inpatient);
          
        	$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
        	$is_inpatient = $this->get_var('is_inpatient', 'x');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
        	$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
        	
        	$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		    $tpl->assign(array(
		      'sdate' => $sdate,
		      'edate' => $edate,
        	'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox'),
          'TOT' => 0,
		    ));
        	
        	$sql = "(SELECT '[ALL]',NULL)
					UNION ALL
					(SELECT
						   CASE WHEN a.parent_firm IS NOT NULL
						   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
								ELSE a.ifirm_name
								END AS ifirm_name
								,a.ifirm_id
					FROM   insurance_firm a, firm_type b
					WHERE  a.is_valid = 't'
						   AND b.is_cc = 'f'
						   AND a.ftid = b.ftid
					ORDER BY ifirm_name
					)
			";
			#echo $sql;
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
        	
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,            		
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
            		'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
            		'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
	            	'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
	            	
	            	'Total'                     => $base->getLang('Total'),
	            	'Sub_Total'                 => $base->getLang('Sub Total'),
	            	
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
      'IFIRM_ID' => $ifirm_id,
        	));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

    if ($is_inpatient == 'x')
    {
      $add_pt = '';
    }
    else
    {
      $add_pt = "AND c.is_inpatient = '$is_inpatient'";
    }
		$sql = "SELECT f.invoice_num,f.myamount,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
							EXTRACT(DAY FROM f.duedate) - EXTRACT(DAY FROM now()) as jmlhr,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 	a.regpid=c.regpid
				AND b.pid=c.pid                                
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        $add_pt
        AND e.bpid=a.bpid
        AND e.gaaid=f.gaaid
        AND f.coid=g.ifirm_id                     
		";
		
		if($ifirm_id!="")
			//original $sql.=" AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name, f.duedate";   
		
				     	
        	$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa>0 AND a.jmlhr <= 4 ORDER BY a.ifirm_name");
        	
        	if($rs->EOF){
        		$tpl->assign('PREVNEXT',"");
        		$tpl->assign('grp',"");
        		$tpl->assign('row',"");
        		$tpl->assign(array(
        			'jml20' =>"",
        			'jml21' =>"",
        			'jml22' =>"",
        			'jml23' =>"",
        			'jml24' =>"",
        			'jml25' =>"",
        		));
        	}
        	
    loadclass('dateparse');
    $dp = new dateparse;
		while(!$rs->EOF){	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
		        $sql_from="FROM bill_patient a, person b, regpatient c,
              gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
					--DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
					--AND a.regpid=c.regpid
					a.regpid=c.regpid
					AND b.pid=c.pid                                
	        AND a.bpid IS NOT NULL
	        AND a.regpid = c.regpid
          $add_pt
	        AND e.bpid=a.bpid
	        AND e.gaaid=f.gaaid
	        AND f.coid=g.ifirm_id
          AND f.mytype=101
          AND round(e.invoice_value - coalesce(e.dp_reversed,0))>0
	        AND f.invoice_num='".$rs->fields['invoice_num']."'
          AND f.gaaid={$rs->fields['gaaid']}
			";
			
			if($ifirm_id!="")
				//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
				//change nirwan agustus 2008 by ar firm_id saja
					$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.coid,f.mydate";
			$sql = "SELECT  a.regpid, 
					a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
	        			--myconcats(b.name_real,b.name_marga) as fullname,
								myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) as fullname,
	        			(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
	        			SUM(e.invoice_value) AS sum_amount,
	        			f.myamount,
	        			f.gaaid,
	        			f.invoice_num,        			
	        			date(f.duedate) AS duedate,
	        			f.mydate,
	        			f.coid,
	        			(now()-f.duedate) AS up,
	        			g.ifirm_name,
                e.gajid
	        			
				" . $sql_from ." ". $sql_where ." ". $sql_grp_ord
			;
			
			echo"<pre>";
			//echo $sql;		
			echo"</pre>";
			
			$res = &$base->dbQuery($sql);
	    $reccount = $res->recordCount();
			$no=1;
	    
	    /*
	        	$prevnext = '';
	        	if ($reccount > $base->kcfg['maxnum']) {
	            		$navbar = new TeraNavbar($base);
	            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
				$base->kcfg['maxnum']);
	            		$links = $navbar->getLinks('all', 'on');
	            		foreach ($links as $link) {
	                		$prevnext .= $link . '&nbsp;&nbsp;';
	            		}
	        	}
	        	$tpl->assign('PREVNEXT', $prevnext);		
	   */ 
	    
	        	
	    $inv="";
	    $jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
	    $jml  = array(0,0,0,0);
			$ada = true;
			
			while ($row = $res->fetchRow()) {				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');							
			        if($up<=0)$up0 = $row['total_bill'];
			        elseif($up>0 && $up<16) $up1 = $row['total_bill'];
			        elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
			        elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
			        else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
			        $jml[1] += $up1;
			        $jml[2] += $up2;
			        $jml[3] += $up3;
			        $jml[4] += $up4;			        
			        $jml[5] += $up0;
			        
			        $jml2[0] += $row['total_bill'];
			        $jml2[1] += $up1;
			        $jml2[2] += $up2;
			        $jml2[3] += $up3;
			        $jml2[4] += $up4;			        
			        $jml2[5] += $up0;
			        
			        $total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
	    										'VNO'       => $row['kodebill'],//$no,
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],	                    		                    		                    
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VBILL'     => ($is_excel) ? $row['total_bill'] : Modules::format_money($base, $row['total_bill']),
													'VBILL2'     => $row['total_bill'],
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],
		                    	'CHK_PAID'  => $chk_paid,	                    	
		                    	'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
		                    	'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
		                    	'SID'  	    => MYSID,	                    							
		                    	'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
									        'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
									        'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
									        'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
									        'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),	
					                'VAMOUNT' => $row['total_bill'],
					                'GAJID' => $row['gajid'],
	        		));
	        		$tpl1->parseConcatDynamic('row');        		
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];		               
		                $no++;
		                $i++;
			}
			
			$tpl->assignDynamic('grp',array(
				'Total' 	=> $base->getLang('Total'),
				'INV_NUM' 	=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
	                    	'FIRM_ID'     	=> $rs->fields['coid'],
	                    	'FIRM'     	=> $rs->fields['ifirm_name'],
	                    	'INV_AMT' => $this->format_money($base,$rs->fields['myamount']),
	                    	'IS_INPATIENT' 	=> $is_inpatient,
	                    	'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
	                    	'SID'  	    	=> MYSID,	                    	
			  'jml_up0'     	=> ($is_excel)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($is_excel)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($is_excel)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($is_excel)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($is_excel)?$jml[4]:$this->format_money($base,$jml[4]),
        'DISP_CANCEL'   => ($rs->fields['receive_payment'] > 0) ? 'none' : '',
			));							
			
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
		}
		$tpl->assign(array(
			'jml20'     	=> ($is_excel)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($is_excel)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($is_excel)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($is_excel)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($is_excel)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($is_excel)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
    	}/*}}}*/
	
	function sub_ar_company_bill_list_old(&$base)/*{{{*/
  {    	    		
        //$base->db->debug = true;
	        $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		$tpl1 = & $tpl->defineDynamicBlock('grp');
	        $tpl2 = & $tpl1->defineDynamicBlock('row');
    		
    		// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
          foreach ($dates as $k=>$v)
          {
            $tpl->Assign($k,$v);
          }
          $is_inpatient = $this->get_var('is_inpatient');
          $tpl->Assign('is_inpatient',$is_inpatient);
          
        	$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
        	$is_inpatient = $this->get_var('is_inpatient', 't');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
        	$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
        	
        	$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		    $tpl->assign(array(
		      'sdate' => $sdate,
		      'edate' => $edate,
        	'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox'),
          'TOT' => 0,
		    ));
        	
        	$sql = "(SELECT '[ALL]',NULL)
					UNION ALL
					(SELECT
						   CASE WHEN a.parent_firm IS NOT NULL
						   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
								ELSE a.ifirm_name
								END AS ifirm_name
								,a.ifirm_id
					FROM   insurance_firm a, firm_type b
					WHERE  a.is_valid = 't'
						   AND b.is_cc = 'f'
						   AND a.ftid = b.ftid
					ORDER BY ifirm_name
					)
			";
			#echo $sql;
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
        	
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,            		
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
            		'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
            		'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
	            	'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
	            	
	            	'Total'                     => $base->getLang('Total'),
	            	'Sub_Total'                 => $base->getLang('Sub Total'),
	            	
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
      'IFIRM_ID' => $ifirm_id,
        	));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

    if ($is_inpatient == 'x')
    {
      $add_pt = '';
    }
    else
    {
      $add_pt = "AND c.is_inpatient = '$is_inpatient'";
    }
		$sql = "SELECT f.invoice_num,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
				AND a.regpid=c.regpid
				AND b.pid=c.pid                                
                                AND a.bpid IS NOT NULL
                                AND a.regpid = c.regpid
                                $add_pt
                                AND e.bpid=a.bpid
                                AND e.gaaid=f.gaaid
                                AND f.coid=g.ifirm_id                     
		";
		if($ifirm_id!="")
			$sql.=" AND c.ifirm_id=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.gaaid,
				f.coid,        			
        			g.ifirm_name
        	";        	
        	$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa>0 ORDER BY a.ifirm_name");
        	if($rs->EOF){
        		$tpl->assign('PREVNEXT',"");
        		$tpl->assign('grp',"");
        		$tpl->assign('row',"");
        		$tpl->assign(array(
        			'jml20' =>"",
        			'jml21' =>"",
        			'jml22' =>"",
        			'jml23' =>"",
        			'jml24' =>"",
        			'jml25' =>"",
        		));
        	}
        	
    loadclass('dateparse');
    $dp = new dateparse;
		while(!$rs->EOF){	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
		        $sql_from="FROM bill_patient a, person b, regpatient c,
              gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
					DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
	        AND a.bpid IS NOT NULL
	        AND a.regpid = c.regpid
          $add_pt
	        AND e.bpid=a.bpid
	        AND e.gaaid=f.gaaid
	        AND f.coid=g.ifirm_id
          AND f.mytype=101
          AND round(e.invoice_value - coalesce(e.dp_reversed,0))>0
	        AND f.invoice_num='".$rs->fields['invoice_num']."'
          AND f.gaaid={$rs->fields['gaaid']}
			";
			
			if($ifirm_id!="")
				$sql_where.="AND c.ifirm_id=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.mydate";
			$sql = "SELECT  a.regpid, 
					a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
	        			myconcats(b.name_real,b.name_marga) as fullname,
	        			(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
	        			SUM(e.invoice_value) AS sum_amount,
	        			f.myamount,
	        			f.gaaid,
	        			f.invoice_num,        			
	        			date(f.duedate) AS duedate,
	        			f.mydate,
	        			f.coid,
	        			(now()-f.duedate) AS up,
	        			g.ifirm_name,
                e.gajid
	        			
				" . $sql_from ." ". $sql_where ." ". $sql_grp_ord
			;
			
			$res = &$base->dbQuery($sql);
	        	$reccount = $res->recordCount();
			$no=1;
	        	$prevnext = '';
	        	if ($reccount > $base->kcfg['maxnum']) {
	            		$navbar = new TeraNavbar($base);
	            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
				$base->kcfg['maxnum']);
	            		$links = $navbar->getLinks('all', 'on');
	            		foreach ($links as $link) {
	                		$prevnext .= $link . '&nbsp;&nbsp;';
	            		}
	        	}
	        	$tpl->assign('PREVNEXT', $prevnext);		
	        	
	        	$inv="";
	        	$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
	        	$jml  = array(0,0,0,0);
			$ada = true;
			while ($row = $res->fetchRow()) {				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');							
			        if($up<=0)$up0 = $row['total_bill'];
			        elseif($up>0 && $up<16) $up1 = $row['total_bill'];
			        elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
			        elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
			        else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
			        $jml[1] += $up1;
			        $jml[2] += $up2;
			        $jml[3] += $up3;
			        $jml[4] += $up4;			        
			        $jml[5] += $up0;
			        
			        $jml2[0] += $row['total_bill'];
			        $jml2[1] += $up1;
			        $jml2[2] += $up2;
			        $jml2[3] += $up3;
			        $jml2[4] += $up4;			        
			        $jml2[5] += $up0;
			        
			        $total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
	    				'VNO'       => $row['kodebill'],//$no,
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],	                    		                    		                    
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VBILL'     => Modules::format_money($base, $row['total_bill']),
								'VBILL2'     => $row['total_bill'],
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],
		                    	'CHK_PAID'  => $chk_paid,	                    	
		                    	'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
		                    	'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
		                    	'SID'  	    => MYSID,	                    							
		                    	'up0'     	=> ($xls)?$up0:$this->format_money($base,$up0),          
				        'up1'     	=> ($xls)?$up1:$this->format_money($base,$up1),
				        'up2'     	=> ($xls)?$up2:$this->format_money($base,$up2),
				        'up3'     	=> ($xls)?$up3:$this->format_money($base,$up3),
				        'up4'     	=> ($xls)?$up4:$this->format_money($base,$up4),	
                'VAMOUNT' => $row['total_bill'],
                'GAJID' => $row['gajid'],
	        		));
	        		$tpl1->parseConcatDynamic('row');        		
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];		               
		                $no++;
		                $i++;
			}
			
			$tpl->assignDynamic('grp',array(
				'Total' 	=> $base->getLang('Total'),
				'INV_NUM' 	=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
	                    	'FIRM_ID'     	=> $rs->fields['coid'],
	                    	'FIRM'     	=> $rs->fields['ifirm_name'],
	                    	'IS_INPATIENT' 	=> $is_inpatient,
	                    	'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
	                    	'SID'  	    	=> MYSID,	                    	
			  'jml_up0'     	=> ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($xls)?$jml[4]:$this->format_money($base,$jml[4]),
			));							
			
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
    		}
    		$tpl->assign(array(
    			'jml20'     	=> ($xls)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($xls)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($xls)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($xls)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($xls)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($xls)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
    	}/*}}}*/

  function sub_ar_company_bill_list_old_2(&$base)/*{{{*/
  {    	    		
        //$base->db->debug = true;
	        $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		$tpl1 = & $tpl->defineDynamicBlock('grp');
	        $tpl2 = & $tpl1->defineDynamicBlock('row');
    		
    		// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
          foreach ($dates as $k=>$v)
          {
            $tpl->Assign($k,$v);
          }
          $is_inpatient = $this->get_var('is_inpatient');
          $tpl->Assign('is_inpatient',$is_inpatient);
          
        	$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
        	$is_inpatient = $this->get_var('is_inpatient', 't');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
        	$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
        	
        	$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		    $tpl->assign(array(
		      'sdate' => $sdate,
		      'edate' => $edate,
        	'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox'),
          'TOT' => 0,
		    ));
        	
        	$sql = "(SELECT '[ALL]',NULL)
					UNION ALL
					(SELECT
						   CASE WHEN a.parent_firm IS NOT NULL
						   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
								ELSE a.ifirm_name
								END AS ifirm_name
								,a.ifirm_id
					FROM   insurance_firm a, firm_type b
					WHERE  a.is_valid = 't'
						   AND b.is_cc = 'f'
						   AND a.ftid = b.ftid
					ORDER BY ifirm_name
					)
			";
			#echo $sql;
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
        	
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,            		
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
            		'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
            		'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
	            	'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
	            	
	            	'Total'                     => $base->getLang('Total'),
	            	'Sub_Total'                 => $base->getLang('Sub Total'),
	            	
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
      'IFIRM_ID' => $ifirm_id,
        	));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

    if ($is_inpatient == 'x')
    {
      $add_pt = '';
    }
    else
    {
      $add_pt = "AND c.is_inpatient = '$is_inpatient'";
    }
		$sql = "SELECT f.invoice_num,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
				AND a.regpid=c.regpid
				AND b.pid=c.pid                                
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        $add_pt
        AND e.bpid=a.bpid
        AND e.gaaid=f.gaaid
        AND f.coid=g.ifirm_id                     
		";
		if($ifirm_id!="")
			//original $sql.=" AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.gaaid,f.coid, g.ifirm_name";   
		
				     	
        	$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa>0 ORDER BY a.ifirm_name");
        	
        	if($rs->EOF){
        		$tpl->assign('PREVNEXT',"");
        		$tpl->assign('grp',"");
        		$tpl->assign('row',"");
        		$tpl->assign(array(
        			'jml20' =>"",
        			'jml21' =>"",
        			'jml22' =>"",
        			'jml23' =>"",
        			'jml24' =>"",
        			'jml25' =>"",
        		));
        	}
        	
    loadclass('dateparse');
    $dp = new dateparse;
		while(!$rs->EOF){	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
		        $sql_from="FROM bill_patient a, person b, regpatient c,
              gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
					DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
	        AND a.bpid IS NOT NULL
	        AND a.regpid = c.regpid
          $add_pt
	        AND e.bpid=a.bpid
	        AND e.gaaid=f.gaaid
	        AND f.coid=g.ifirm_id
          AND f.mytype=101
          AND round(e.invoice_value - coalesce(e.dp_reversed,0))>0
	        AND f.invoice_num='".$rs->fields['invoice_num']."'
          AND f.gaaid={$rs->fields['gaaid']}
			";
			
			if($ifirm_id!="")
				//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
				//change nirwan agustus 2008 by ar firm_id saja
					$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.coid,f.mydate";
			$sql = "SELECT  a.regpid, 
					a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
	        			myconcats(b.name_real,b.name_marga) as fullname,
	        			(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
	        			SUM(e.invoice_value) AS sum_amount,
	        			f.myamount,
	        			f.gaaid,
	        			f.invoice_num,        			
	        			date(f.duedate) AS duedate,
	        			f.mydate,
	        			f.coid,
	        			(now()-f.duedate) AS up,
	        			g.ifirm_name,
                e.gajid
	        			
				" . $sql_from ." ". $sql_where ." ". $sql_grp_ord
			;
			
			$res = &$base->dbQuery($sql);
	        	$reccount = $res->recordCount();
			$no=1;
	        	$prevnext = '';
	        	if ($reccount > $base->kcfg['maxnum']) {
	            		$navbar = new TeraNavbar($base);
	            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
				$base->kcfg['maxnum']);
	            		$links = $navbar->getLinks('all', 'on');
	            		foreach ($links as $link) {
	                		$prevnext .= $link . '&nbsp;&nbsp;';
	            		}
	        	}
	        	$tpl->assign('PREVNEXT', $prevnext);		
	        	
	        	$inv="";
	        	$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
	        	$jml  = array(0,0,0,0);
			$ada = true;
			while ($row = $res->fetchRow()) {				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');							
			        if($up<=0)$up0 = $row['total_bill'];
			        elseif($up>0 && $up<16) $up1 = $row['total_bill'];
			        elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
			        elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
			        else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
			        $jml[1] += $up1;
			        $jml[2] += $up2;
			        $jml[3] += $up3;
			        $jml[4] += $up4;			        
			        $jml[5] += $up0;
			        
			        $jml2[0] += $row['total_bill'];
			        $jml2[1] += $up1;
			        $jml2[2] += $up2;
			        $jml2[3] += $up3;
			        $jml2[4] += $up4;			        
			        $jml2[5] += $up0;
			        
			        $total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
	    				'VNO'       => $row['kodebill'],//$no,
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],	                    		                    		                    
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VBILL'     => Modules::format_money($base, $row['total_bill']),
								'VBILL2'     => $row['total_bill'],
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],
		                    	'CHK_PAID'  => $chk_paid,	                    	
		                    	'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
		                    	'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
		                    	'SID'  	    => MYSID,	                    							
		                    	'up0'     	=> ($xls)?$up0:$this->format_money($base,$up0),          
				        'up1'     	=> ($xls)?$up1:$this->format_money($base,$up1),
				        'up2'     	=> ($xls)?$up2:$this->format_money($base,$up2),
				        'up3'     	=> ($xls)?$up3:$this->format_money($base,$up3),
				        'up4'     	=> ($xls)?$up4:$this->format_money($base,$up4),	
                'VAMOUNT' => $row['total_bill'],
                'GAJID' => $row['gajid'],
	        		));
	        		$tpl1->parseConcatDynamic('row');        		
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];		               
		                $no++;
		                $i++;
			}
			
			$tpl->assignDynamic('grp',array(
				'Total' 	=> $base->getLang('Total'),
				'INV_NUM' 	=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
	                    	'FIRM_ID'     	=> $rs->fields['coid'],
	                    	'FIRM'     	=> $rs->fields['ifirm_name'],
	                    	'IS_INPATIENT' 	=> $is_inpatient,
	                    	'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
	                    	'SID'  	    	=> MYSID,	                    	
			  'jml_up0'     	=> ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($xls)?$jml[4]:$this->format_money($base,$jml[4]),
			));							
			
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
    		}
    		$tpl->assign(array(
    			'jml20'     	=> ($xls)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($xls)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($xls)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($xls)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($xls)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($xls)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
    	}/*}}}*/



  //-------------------------------------------------------------------------------------------
  
  	function sub_ar_company_bill_list_old3(&$base)/*{{{*/
  {    	    	
		if($_SESSION['userdata']->pid=='1')$base->db->debug = true;	
        //$base->db->debug = true;
	        $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		$tpl1 = & $tpl->defineDynamicBlock('grp');
	        $tpl2 = & $tpl1->defineDynamicBlock('row');
    		
    		// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
          foreach ($dates as $k=>$v)
          {
            $tpl->Assign($k,$v);
          }
          $is_inpatient = $this->get_var('is_inpatient');
          $tpl->Assign('is_inpatient',$is_inpatient);
          
        	$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
        	$is_inpatient = $this->get_var('is_inpatient', 'x');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
        	$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
        	
        	$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		    $tpl->assign(array(
		      'sdate' => $sdate,
		      'edate' => $edate,
        	'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox'),
          'TOT' => 0,
		    ));
        	
        	$sql = "(SELECT '[ALL]',NULL)
					UNION ALL
					(SELECT
						   CASE WHEN a.parent_firm IS NOT NULL
						   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
								ELSE a.ifirm_name
								END AS ifirm_name
								,a.ifirm_id
					FROM   insurance_firm a, firm_type b
					WHERE  a.is_valid = 't'
						   AND b.is_cc = 'f'
						   AND a.ftid = b.ftid
					ORDER BY ifirm_name
					)
			";
			#echo $sql;
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
        	
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,            		
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
            		'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
            		'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
	            	'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
	            	
	            	'Total'                     => $base->getLang('Total'),
	            	'Sub_Total'                 => $base->getLang('Sub Total'),
	            	
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
      'IFIRM_ID' => $ifirm_id,
        	));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

    if ($is_inpatient == 'x')
    {
      $add_pt = '';
    }
    else
    {
      $add_pt = "AND c.is_inpatient = '$is_inpatient'";
    }
		$sql = "SELECT f.invoice_num,f.myamount,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
				AND a.regpid=c.regpid
				AND b.pid=c.pid                                
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        $add_pt
        AND e.bpid=a.bpid
        AND e.gaaid=f.gaaid
        AND f.coid=g.ifirm_id                     
		";
		if($ifirm_id!="")
			//original $sql.=" AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name";   
		
				     	
        	$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa>0 ORDER BY a.ifirm_name");
        	
        	if($rs->EOF){
        		$tpl->assign('PREVNEXT',"");
        		$tpl->assign('grp',"");
        		$tpl->assign('row',"");
        		$tpl->assign(array(
        			'jml20' =>"",
        			'jml21' =>"",
        			'jml22' =>"",
        			'jml23' =>"",
        			'jml24' =>"",
        			'jml25' =>"",
        		));
        	}
        	
    loadclass('dateparse');
    $dp = new dateparse;
		while(!$rs->EOF){	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
		        $sql_from="FROM bill_patient a, person b, regpatient c,
              gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
					DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
	        AND a.bpid IS NOT NULL
	        AND a.regpid = c.regpid
          $add_pt
	        AND e.bpid=a.bpid
	        AND e.gaaid=f.gaaid
	        AND f.coid=g.ifirm_id
          AND f.mytype=101
          AND round(e.invoice_value - coalesce(e.dp_reversed,0))>0
	        AND f.invoice_num='".$rs->fields['invoice_num']."'
          AND f.gaaid={$rs->fields['gaaid']}
			";
			
			if($ifirm_id!="")
				//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
				//change nirwan agustus 2008 by ar firm_id saja
					$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.coid,f.mydate";
			$sql = "SELECT  a.regpid, 
					a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
	        			myconcats(b.name_real,b.name_marga) as fullname,
	        			(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
	        			SUM(e.invoice_value) AS sum_amount,
	        			f.myamount,
	        			f.gaaid,
	        			f.invoice_num,        			
	        			date(f.duedate) AS duedate,
	        			f.mydate,
	        			f.coid,
	        			(now()-f.duedate) AS up,
	        			g.ifirm_name,
                e.gajid
	        			
				" . $sql_from ." ". $sql_where ." ". $sql_grp_ord
			;
			
			$res = &$base->dbQuery($sql);
	        	$reccount = $res->recordCount();
			$no=1;
	        	$prevnext = '';
	        	if ($reccount > $base->kcfg['maxnum']) {
	            		$navbar = new TeraNavbar($base);
	            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
				$base->kcfg['maxnum']);
	            		$links = $navbar->getLinks('all', 'on');
	            		foreach ($links as $link) {
	                		$prevnext .= $link . '&nbsp;&nbsp;';
	            		}
	        	}
	        	$tpl->assign('PREVNEXT', $prevnext);		
	        	
	        	$inv="";
	        	$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
	        	$jml  = array(0,0,0,0);
			$ada = true;
			while ($row = $res->fetchRow()) {				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');							
			        if($up<=0)$up0 = $row['total_bill'];
			        elseif($up>0 && $up<16) $up1 = $row['total_bill'];
			        elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
			        elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
			        else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
			        $jml[1] += $up1;
			        $jml[2] += $up2;
			        $jml[3] += $up3;
			        $jml[4] += $up4;			        
			        $jml[5] += $up0;
			        
			        $jml2[0] += $row['total_bill'];
			        $jml2[1] += $up1;
			        $jml2[2] += $up2;
			        $jml2[3] += $up3;
			        $jml2[4] += $up4;			        
			        $jml2[5] += $up0;
			        
			        $total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
	    				'VNO'       => $row['kodebill'],//$no,
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],	                    		                    		                    
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VBILL'     => Modules::format_money($base, $row['total_bill']),
								'VBILL2'     => $row['total_bill'],
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],
		                    	'CHK_PAID'  => $chk_paid,	                    	
		                    	'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
		                    	'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
		                    	'SID'  	    => MYSID,	                    							
		                    	'up0'     	=> ($xls)?$up0:$this->format_money($base,$up0),          
				        'up1'     	=> ($xls)?$up1:$this->format_money($base,$up1),
				        'up2'     	=> ($xls)?$up2:$this->format_money($base,$up2),
				        'up3'     	=> ($xls)?$up3:$this->format_money($base,$up3),
				        'up4'     	=> ($xls)?$up4:$this->format_money($base,$up4),	
                'VAMOUNT' => $row['total_bill'],
                'GAJID' => $row['gajid'],
	        		));
	        		$tpl1->parseConcatDynamic('row');        		
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];		               
		                $no++;
		                $i++;
			}
			
			$tpl->assignDynamic('grp',array(
				'Total' 	=> $base->getLang('Total'),
				'INV_NUM' 	=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
	                    	'FIRM_ID'     	=> $rs->fields['coid'],
	                    	'FIRM'     	=> $rs->fields['ifirm_name'],
	                    	'INV_AMT' => $this->format_money($base,$rs->fields['myamount']),
	                    	'IS_INPATIENT' 	=> $is_inpatient,
	                    	'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
	                    	'SID'  	    	=> MYSID,	                    	
			  'jml_up0'     	=> ($xls)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($xls)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($xls)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($xls)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($xls)?$jml[4]:$this->format_money($base,$jml[4]),
			));							
			
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
    		}
    		$tpl->assign(array(
    			'jml20'     	=> ($xls)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($xls)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($xls)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($xls)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($xls)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($xls)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
    	}/*}}}*/

	//-------------------------------------------------------------------------------------------
  	function sub_ar_company_bill_cancel ($base) /*{{{*/
  	{
  		#$base->db->debug = true;

	    $cancel_inv = $this->get_var('cancel_inv', array());
		$pid = $_SESSION['userdata']->pid;
		$now = 'NOW()';

	    $sqld = array();
	    foreach ($cancel_inv as $k => $v) {
	      	$sql = "SELECT b.coid, a.bpid FROM gl_ar_ap_jo a, gl_ap_ar b WHERE b.gaaid = a.gaaid AND b.gaaid = ".$k;
	      	$rs = $base->dbQuery($sql);

	      	while (!$rs->EOF) {
	        	$bpid = $rs->fields['bpid'];
	        	$coid = $rs->fields['coid'];

	        	$cek_firm = $base->dbGetOne("SELECT b.ifirm_id FROM bill_patient a, regpatient b WHERE b.regpid = a.regpid AND a.bpid = $bpid AND b.ifirm_id = ".$coid);
	        	if ($cek_firm)
	        		$sqld[] = "UPDATE bill_patient SET amount_invoiced = 0, modify_id = $pid, modify_time = '$now' WHERE bpid = ".$bpid;
	        	else
	        		$sqld[] = "UPDATE bill_patient_payment SET amount_invoiced = 0, modify_id = $pid, modify_time = '$now' WHERE bpid = $bpid AND ifirm_id = ".$coid;

	        	$rs->MoveNext();
	      	}

		    //Hapus Jurnal Diskon kalau ada
	      	$gltid = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE gttid IN (70, 75) AND reff_id = ".$k);

		  	$sqld[] = "INSERT INTO gl_ar_ap_jo_backup SELECT *, '$now', $pid FROM gl_ar_ap_jo WHERE gaaid = ".$k;
		  	$sqld[] = "INSERT INTO gl_ap_ar_backup SELECT * FROM gl_ap_ar WHERE gaaid = ".$k;

	      	$sqld[] = "DELETE FROM gl_ar_ap_jo WHERE gaaid = ".$k;
	      	$sqld[] = "DELETE FROM gl_ap_ar WHERE gaaid = ".$k;

	      	if ($gltid != '')
	      		$sqld[] = "SELECT reverse_journal_by_gltid($gltid)";
	    }

	    $ret = $base->array_trans_execute($sqld);

	    $url = "?mod=report_company_bill&cmd=ar_company_bill_list";
	    if ($ret != "")
	      	$msg = "Cancel Invoice Failed.";
	    else
	      	$msg = "Invoice Canceled";

	    $this->redirect($url, $msg);
  	} /*}}}*/

    function sub_ar_company_bill_cancel_olds($base)/*{{{*/
  {
    //print_r($this->P);
    //$base->db->debug = true;
    $cancel_inv = $this->get_var('cancel_inv', array());
	$pid		= $_SESSION['userdata']->pid;
    
    $sqld = array();
    foreach($cancel_inv as $k => $v)
    { 
      $sql = "SELECT bpid FROM gl_ar_ap_jo WHERE gaaid=".$k;
      $rs = $base->dbQuery($sql);
      
      $bpid = array();
      $bpid_s = "";
      while(!$rs->EOF)
      {
        $bpid[] = $rs->fields['bpid'];
        $rs->moveNext();
      }
      
      $bpid_s = implode(",", $bpid);
      if($bpid_s != '')
        $sqld[] = "UPDATE bill_patient SET amount_invoiced=0, modify_id=".$_SESSION['userdata']->pid.", modify_time=now() WHERE bpid IN (".$bpid_s.")";
      
	  //$sqld[] ="INSERT INTO gl_ar_ap_jo_backup SELECT *, now() as cancel_date FROM gl_ar_ap_jo WHERE gaaid=".$k;
	  $sqld[] ="INSERT INTO gl_ar_ap_jo_backup SELECT *,'now()',{$pid} FROM gl_ar_ap_jo WHERE gaaid=".$k;
	  $sqld[] ="INSERT INTO gl_ap_ar_backup SELECT * FROM gl_ap_ar WHERE gaaid=".$k;
      
      $sqld[] = "DELETE FROM gl_ar_ap_jo WHERE gaaid=".$k;
      $sqld[] = "DELETE FROM gl_ap_ar WHERE gaaid=".$k;
    }
    
    $ret = $base->array_trans_execute($sqld);
    //$ret = $base->array_trans_execute($sqld,true);
	//die("debug ");
	
    $url = "?mod=report_company_bill&cmd=ar_company_bill_list";
    if($ret != "")
      $msg = "Cancel Invoice Failed.";
    else
      $msg = "Invoice Canceled";  
    
    $this->redirect($url, $msg);
    
    
  }/*}}}*/
  function sub_ar_company_bill_list_tiruan(&$base)/*{{{*/
	{    	    		
		#if($_SESSION['userdata']->pid == 1) $base->db->debug = true;		   
		$is_excel = $this->get_var('is_excel');
		   
		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=ar_payment_list.xls');
			$tpl =& $base->_get_tpl('ar_company_bill_list_excel.html');
		}
		/*if($_SESSION['userdata']->pid==1) $tpl = &$base->_get_tpl('ar_company_bill_list_admin.html');	
		else */ $tpl = &$base->_get_tpl('ar_company_bill_list.html');
		      
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');
    		
		// Sets checked radio button for "is_paid".
		$dates = $this->getDateRange();
		foreach ($dates as $k=>$v)
		{
			$tpl->Assign($k,$v);
		}
		$is_inpatient = $this->get_var('is_inpatient');
		$tpl->Assign('is_inpatient',$is_inpatient);
		
		$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
		// $is_inpatient = $this->get_var('is_inpatient', 'x');
		$is_inpatient = $this->get_var('is_inpatient', 'a');

		// $is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
		// $is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
		// $is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
		
		$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		$ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));

        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);        
		
		$tpl->assign(array(
			'sdate' => $sdate,
			'edate' => $edate,
			'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox id=coaid'),
			'TOT' => 0,
		));
        	
		$sql = "(SELECT '[ALL]',NULL)
				UNION ALL
				(SELECT
					   CASE WHEN a.parent_firm IS NOT NULL
					   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
							ELSE a.ifirm_name
							END AS ifirm_name
							,a.ifirm_id
				FROM   insurance_firm a, firm_type b
				WHERE  a.is_valid = 't'
					   AND b.is_cc = 'f'
					   AND a.ftid = b.ftid
				ORDER BY ifirm_name
				)
		";
		#echo $sql;
		$res =& $base->dbQuery($sql);
		$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox id="combobox"');
		
		$indent = str_repeat(' ', 4);
		$col_dibayar = '';
		
		$tpl->assign(array(
			'ERRMSG'                    => $this->errormsg,            		
			'SID'                       => MYSID,
			'PERIODA_TGL'               => $base->getLang('Perioda Tanggal (Registrasi)'),
			'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
			'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
			'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
			'Cetak_Detail'              => $base->getLang('Cetak Detail'),
			'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
			'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
			'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
			'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
			'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
			'SAMPAI'                    => $base->getLang('Sampai'),
			'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
			'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
			'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
			'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
			'CBO_FIRM'                  => $cbo_firm,
			'STATUS'                    => $base->getLang('Status'),
			'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
			'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
			'D_S'                       => $dates['d_s'],
			'M_S'                       => $dates['m_s'],
			'Y_S'                       => $dates['y_s'],
			'D_E'                       => $dates['d_e'],
			'M_E'                       => $dates['m_e'],
			'Y_E'                       => $dates['y_e'],
			'D'                         => $dates['d_s'],
			'M'                         => $dates['m_s'],
			'Y'                         => $dates['y_s'],
			'D2'                        => $dates['d_e'],
			'M2'                        => $dates['m_e'],
			'Y2'                        => $dates['y_e'],
			'IS_PAID'                   => $is_paid,
			'PASIEN'                    => 'Pasien',
			'IS_INPATIENT'              => $is_inpatient,
			// 'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
			// 'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
			// 'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
			'tipe_registrasi'=>$base->getLang('Tipe Registrasi'),
			'IS_INPATIENT_ALL' => ($is_inpatient=='a') ? 'selected="selected"':'',
			'IS_INPATIENT_T' => ($is_inpatient=='t') ? 'selected="selected"':'',
			'IS_INPATIENT_F' => ($is_inpatient=='f') ? 'selected="selected"':'',
			'CHK_S'                     => 0,
			'CHK_E'                     => 0,
			'IFIRM_ID'                  => $ifirm_id,
			'NO'                        => $base->getLang('No.'),
			'TANGGAL'                   => $base->getLang('Tanggal'),
			'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
			'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
			'FUNGSI'                    => $base->getLang('Fungsi'),
			'JUMLAH'                    => $base->getLang('Jumlah'),
			'PROCESS'                   => $base->getLang('Proses'),
			'AND'                    	=> $base->getLang('dan'),
			'CREATE_INVOICE'            => $base->getLang('Buat Tagihan'),
			'COL_DIBAYAR'               => $col_dibayar,
			'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
			'TOTAL'                     => $base->getLang('Total Semua Piutang'),
			'Total'                     => $base->getLang('Total'),
			'Sub_Total'                 => $base->getLang('Sub Total'),
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
			'IFIRM_ID' => $ifirm_id,
		));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

		// if ($is_inpatient == 'x')
		if ($is_inpatient == 'a')
		{
			// $add_pt = '';
			$add_pt = '';
		}
		else
		{
			// $add_pt = "AND c.is_inpatient = '$is_inpatient'";
			$add_pt = "AND c.is_inpatient = '$is_inpatient'";
		}

		$sql = "SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0) - COALESCE(e.diskon_amount))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid, f.jenis_diskon
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$add_pt
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				";
		if($ifirm_id!="")
		//original $sql.=" AND c.ifirm_id=".$ifirm_id;
		//change nirwan agustus 2008 by ar firm_id saja
		$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name, f.jenis_diskon";   
		
				     	
		$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa<>0 ORDER BY a.ifirm_name");
		//if($_SESSION['userdata']->pid==1) echo "<pre>SELECT * FROM ($sql) a WHERE a.sisa<>0 ORDER BY a.ifirm_name</pre>";
		if($rs->EOF)
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('grp',"");
			$tpl->assign('row',"");
			$tpl->assign(array(
				'jml20' =>"",
				'jml21' =>"",
				'jml22' =>"",
				'jml23' =>"",
				'jml24' =>"",
				'jml25' =>"",
			));
		}
        	
		loadclass('dateparse');
		$dp = new dateparse;
		$no_head = 1;
		$gaaid_lama = '';
		while(!$rs->EOF)
		{	
			//echo"<pre>";
			//print_r($rs->fields);			
			//echo"</pre>";
			$sql_from="FROM bill_patient a, person b, regpatient c,
							gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
								DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
								AND a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								$add_pt
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								AND round(e.invoice_value - e.diskon_amount - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$rs->fields['invoice_num']."'
								AND f.gaaid={$rs->fields['gaaid']}
						";
			
			if($ifirm_id!="")
			//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY c.pid, a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,
						g.ifirm_id, g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid, c.ins_pay_type 
				      ORDER BY f.coid,f.mydate";
			$sql = "SELECT  c.pid, a.regpid, SUM(COALESCE(e.diskon_amount,0)) AS diskon_amount,
							a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
							--myconcats(b.name_real,b.name_marga) as fullname,
									myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) as fullname,
							(e.invoice_value - e.diskon_amount -COALESCE(e.dp_reversed,0)) AS total_bill,
    
							SUM(e.invoice_value) AS sum_amount,
							f.myamount,
							f.gaaid,
							f.invoice_num,        			
							date(f.duedate) AS duedate,
							f.mydate,
							f.coid,
							(now()-f.duedate) AS up,
							g.ifirm_id, g.ifirm_name,
               				e.gajid, 
							c.ins_pay_type
								        			
					" . $sql_from ." 
					". $sql_where ." 
					". $sql_grp_ord
			;
			//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
			
			$res = &$base->dbQuery($sql);
	    	$reccount = $res->recordCount();
			$no=1;
	    
			/*
					$prevnext = '';
					if ($reccount > $base->kcfg['maxnum']) {
							$navbar = new TeraNavbar($base);
							$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
					$base->kcfg['maxnum']);
							$links = $navbar->getLinks('all', 'on');
							foreach ($links as $link) {
								$prevnext .= $link . '&nbsp;&nbsp;';
							}
					}
					$tpl->assign('PREVNEXT', $prevnext);		
		   */ 
	    
	        	
			$inv="";
			$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
			$jml  = array(0,0,0,0);
			$ada = true;
			$arr_regpid = array();
			while ($row = $res->fetchRow()) 
			{				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');	
										
				if($up<=0)$up0 = $row['total_bill'];
				elseif($up>0 && $up<16) $up1 = $row['total_bill'];
				elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
				elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
				else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
				$jml[1] += $up1;
				$jml[2] += $up2;
				$jml[3] += $up3;
				$jml[4] += $up4;			        
				$jml[5] += $up0;
				
				$jml2[0] += $row['total_bill'];
				$jml2[1] += $up1;
				$jml2[2] += $up2;
				$jml2[3] += $up3;
				$jml2[4] += $up4;			        
				$jml2[5] += $up0;
				
				$total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];
                
                $name_all = $base->dbquery("SELECT c.pid			
					                FROM bill_patient a, person b, regpatient c,
							        gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g 
					            WHERE 				
								a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								AND round(e.invoice_value - e.diskon_amount - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$row['invoice_num']."'
								--AND f.gaaid=4199");
								
				$arr_regpid[] = $row['bpid'];
                        			        
				$tpl1->assignDynamic('row', array(
					'VNO'       => $row['kodebill'],//$no,
					'PID'    	=> $row['pid'],
					'REGPID'    => $row['regpid'],
					'ID'        => $row['bpid'],	                    		                    		                    
					'VPATIENT'  => $row['fullname'],
                    'VPATIENT_ALL' => $name_all,
					'VBILL'     => ($is_excel) ? $row['total_bill'] : Modules::format_money($base, $row['total_bill']),
					'VBILL2'     => $row['total_bill'],
					'VDESC'     => $row['description'],
					'VCOUNT'    => $row['numcount'],
                    'VDISKON'   => ($is_excel) ? $row['diskon_amount'] :Modules::format_money($base, $row['diskon_amount']),
					'V_IFIRM_ID' => $row['ifirm_id'],
					'V_IFIRM_NAME' => $row['ifirm_name'],
					'CHK_PAID'  => $chk_paid,	                    	
					'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
					'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
					'SID'  	    => MYSID,	                    							
					'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
					'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
					'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
					'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
					'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),	
					'VAMOUNT' 	=> $row['total_bill'],
					'GAJID' 	=> $row['gajid'],
					'GAAID_NO'     => $rs->fields['gaaid'],	 
					'TIPEJAMINAN'	=> $row['ins_pay_type']==1?'a':'b',
				));
				$tpl1->parseConcatDynamic('row');     
				
				$gajid_blew = $row['gajid'];
				$allgajid .= $row['gajid'].',';
				   		
				// Gets total bill per page.
				$bill_total_page += $row['total_bill'];		               
				$no++;
				$noo++;
				$gajid_new_all .= $row['gajid']."_";

				$i++;
			}
			
			//cmb coa doscount
			$default = ($rs->fields['coid'] != $ifirm_bpjs) ?$rs->fields['coid']:$ifirm_bpjs;
			$rsdiscount = $base->dbquery("SELECT coacode||' - '||coaname, coaid FROM gl_coa WHERE substring(coacode FROM 1 FOR 1)> '4' ORDER BY coacode");
			$cm_discount = $rsdiscount->getmenu2('coaid_disc['.$rs->fields['gaaid'].']',$default,true,false,0,'class="textbox" style="width:250"');
			$arr_gaaid[] = $rs->fields['gaaid'];

			//cmb coa pend
			$default = ($rs->fields['coid'] != $ifirm_bpjs) ? ($rs->fields['coid'] != 7018) ? 4907 : 5038 : 5027; 
			$rspend = $base->dbquery("SELECT coacode||' - '||coaname, coaid FROM gl_coa WHERE substring(coacode FROM 1 FOR 1)> '4' ORDER BY coacode");
			$cm_pend = $rspend->getmenu2('coaid_pend['.$rs->fields['gaaid'].']',$default,true,false,0,'class="textbox" style="width:250"');
			// $this->myprint_r($arr_regpid);
			$checkRegpid = implode(",",$arr_regpid);
				
			$tpl->assignDynamic('grp',array(
				'CHECK_REGPID'	=> $checkRegpid,
				'VNO_HEAD'    => $no_head,
				'ALLGAJID'		=> $allgajid,
				'CMBCOADISC'	=> $cm_discount,
				'CMBCOAPEND'=>$cm_pend,
				'GAJID'=>$gajid_blew,
				'Total' 		=> $base->getLang('Total'),
				'INV_NUM' 		=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
				'FIRM_ID'     	=> $rs->fields['coid'],
				'FIRM'     		=> $rs->fields['ifirm_name'],
				'INV_AMT' 		=> $this->format_money($base,$rs->fields['myamount']),
				'IS_INPATIENT' 	=> $is_inpatient,
				'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
				'SID'  	    	=> MYSID,	                    	
			  	'jml_up0'     	=> ($is_excel)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($is_excel)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($is_excel)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($is_excel)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($is_excel)?$jml[4]:$this->format_money($base,$jml[4]),
                'DISP_CANCEL'   => ($rs->fields['receive_payment'] > 0) ? 'none' : '',
                'VSHOW_PRINT_CN'=> ($rs->fields['jenis_diskon']=='2')?'':'none;',
                'VJUMLAH_NO'	=> $gajid_new_all,
			));				
			$no_head++;			
			$gajid_new_all = '';
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
		}
		$tpl->assign(array(
			'jml20'     	=> ($is_excel)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($is_excel)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($is_excel)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($is_excel)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($is_excel)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($is_excel)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
			'VCOUNT_INV'  	=> ($no_head>0)?$no_head-1:0,
			'arr_gaaid'		=> json_encode($arr_gaaid),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
  }/*}}}*/

  	//YANG INI ASLI
	function sub_ar_company_bill_list(&$base)/*{{{*/
	{    	    		
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;		   
		$is_excel = $this->get_var('is_excel');
		   
		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=ar_payment_list.xls');
			$tpl =& $base->_get_tpl('ar_company_bill_list_excel.html');
		}
		/*if($_SESSION['userdata']->pid==1) $tpl = &$base->_get_tpl('ar_company_bill_list_admin.html');	
		else */ $tpl = &$base->_get_tpl('ar_company_bill_list.html');
		      
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');
    		
		// Sets checked radio button for "is_paid".
		$dates = $this->getDateRange();
		foreach ($dates as $k=>$v)
		{
			$tpl->Assign($k,$v);
		}
		$is_inpatient = $this->get_var('is_inpatient');
		$tpl->Assign('is_inpatient',$is_inpatient);
		
		$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
		// $is_inpatient = $this->get_var('is_inpatient', 'x');
		$is_inpatient = $this->get_var('is_inpatient', 'a');

		// $is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
		// $is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
		// $is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
		
		$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		$ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));

        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);        
		
		$tpl->assign(array(
			'sdate' => $sdate,
			'edate' => $edate,
			'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox id=coaid'),
			'TOT' => 0,
		));
        	
		$sql = "(SELECT '[ALL]',NULL)
				UNION ALL
				(SELECT
					   CASE WHEN a.parent_firm IS NOT NULL
					   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
							ELSE a.ifirm_name
							END AS ifirm_name
							,a.ifirm_id
				FROM   insurance_firm a, firm_type b
				WHERE  a.is_valid = 't'
					   AND b.is_cc = 'f'
					   AND a.ftid = b.ftid
				ORDER BY ifirm_name
				)
		";
		#echo $sql;
		$res =& $base->dbQuery($sql);
		$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox id="combobox"');
		
		$indent = str_repeat(' ', 4);
		$col_dibayar = '';

		$ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
		$arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);
		
		$tpl->assign(array(
			'ERRMSG'                    => $this->errormsg,            		
			'SID'                       => MYSID,
			'PERIODA_TGL'               => $base->getLang('Periode'),
			'LIST_OF_AR'               => $base->getLang('PEMBAYARAN PIUTANG PENJAMIN'),
			'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
			'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
			'Cetak_Detail'              => $base->getLang('Cetak Detail'),
			'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
			'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
			'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
			'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
			'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
			'SAMPAI'                    => $base->getLang('&nbsp;s/d&nbsp;'),
			'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
			'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
			'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
			'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
			'CBO_FIRM'                  => $cbo_firm,
			'STATUS'                    => $base->getLang('Status'),
			'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
			'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
			'D_S'                       => $dates['d_s'],
			'M_S'                       => $dates['m_s'],
			'Y_S'                       => $dates['y_s'],
			'D_E'                       => $dates['d_e'],
			'M_E'                       => $dates['m_e'],
			'Y_E'                       => $dates['y_e'],
			'D'                         => $dates['d_s'],
			'M'                         => $dates['m_s'],
			'Y'                         => $dates['y_s'],
			'D2'                        => $dates['d_e'],
			'M2'                        => $dates['m_e'],
			'Y2'                        => $dates['y_e'],
			'IS_PAID'                   => $is_paid,
			'PASIEN'                    => 'Pasien',
			'IS_INPATIENT'              => $is_inpatient,
			// 'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
			// 'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
			// 'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
			'tipe_registrasi'=>$base->getLang('Tipe Registrasi'),
			'IS_INPATIENT_ALL' => ($is_inpatient=='a') ? 'selected="selected"':'',
			'IS_INPATIENT_T' => ($is_inpatient=='t') ? 'selected="selected"':'',
			'IS_INPATIENT_F' => ($is_inpatient=='f') ? 'selected="selected"':'',
			'CHK_S'                     => 0,
			'CHK_E'                     => 0,
			'IFIRM_ID'                  => $ifirm_id,
			'NO'                        => $base->getLang('No.'),
			'TANGGAL'                   => $base->getLang('Tanggal'),
			'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
			'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
			'FUNGSI'                    => $base->getLang('Fungsi'),
			'JUMLAH'                    => $base->getLang('Jumlah'),
			'PROCESS'                   => $base->getLang('Proses'),
			'AND'                    	=> $base->getLang('dan'),
			'CREATE_INVOICE'            => $base->getLang('Buat Tagihan'),
			'COL_DIBAYAR'               => $col_dibayar,
			'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
			'TOTAL'                     => $base->getLang('Total Semua Piutang'),
			'Total'                     => $base->getLang('Total'),
			'Sub_Total'                 => $base->getLang('Sub Total'),
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
			'IFIRM_ID' => $ifirm_id,
		));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

		// if ($is_inpatient == 'x')
		if ($is_inpatient == 'a')
		{
			// $add_pt = '';
			$add_pt = '';
		}
		else
		{
			// $add_pt = "AND c.is_inpatient = '$is_inpatient'";
			$add_pt = "AND c.is_inpatient = '$is_inpatient'";
		}

		$sql = "SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0) - COALESCE(e.diskon_amount))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid, f.jenis_diskon --, a.bpid ,c.no_reg
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$add_pt
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				";
		if($ifirm_id!="")
		//original $sql.=" AND c.ifirm_id=".$ifirm_id;
		//change nirwan agustus 2008 by ar firm_id saja
		$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name, f.jenis_diskon ";   
		
				     	
		$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa<>0 ORDER BY a.ifirm_name");
		// if($_SESSION['userdata']->pid==1) echo "<pre>SELECT * FROM ($sql) a WHERE a.sisa<>0 ORDER BY a.ifirm_name</pre>";
		if($rs->EOF)
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('grp',"");
			$tpl->assign('row',"");
			$tpl->assign(array(
				'jml20' =>"",
				'jml21' =>"",
				'jml22' =>"",
				'jml23' =>"",
				'jml24' =>"",
				'jml25' =>"",
			));
		}
        	
		loadclass('dateparse');
		$dp = new dateparse;
		$no_head = 1;
		$gaaid_lama = '';
		$idx =0;
		while(!$rs->EOF)
		{	
			//echo"<pre>";
			//print_r($rs->fields);			
			//echo"</pre>";
			$sql_from="FROM bill_patient a, person b, regpatient c,
							gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
								DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
								AND a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								$add_pt
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								AND round(e.invoice_value - e.diskon_amount - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$rs->fields['invoice_num']."'
								AND f.gaaid={$rs->fields['gaaid']}
						";
			
			if($ifirm_id!="")
			//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY c.pid, a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,
						g.ifirm_id, g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid, c.ins_pay_type 
				      ORDER BY f.coid,f.mydate";
			$sql = "SELECT  c.pid, a.regpid, SUM(COALESCE(e.diskon_amount,0)) AS diskon_amount,
							a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
							--myconcats(b.name_real,b.name_marga) as fullname,
									myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) as fullname,
							(e.invoice_value - e.diskon_amount -COALESCE(e.dp_reversed,0)) AS total_bill,
    
							SUM(e.invoice_value) AS sum_amount,
							f.myamount,
							f.gaaid,
							f.invoice_num,        			
							date(f.duedate) AS duedate,
							f.mydate,
							f.coid,
							(now()-f.duedate) AS up,
							g.ifirm_id, g.ifirm_name,
               				e.gajid, 
							c.ins_pay_type
								        			
					" . $sql_from ." 
					". $sql_where ." 
					". $sql_grp_ord
			;
			//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
			
			$res = &$base->dbQuery($sql);
	    	$reccount = $res->recordCount();
			$no=1;
	    
			/*
					$prevnext = '';
					if ($reccount > $base->kcfg['maxnum']) {
							$navbar = new TeraNavbar($base);
							$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
					$base->kcfg['maxnum']);
							$links = $navbar->getLinks('all', 'on');
							foreach ($links as $link) {
								$prevnext .= $link . '&nbsp;&nbsp;';
							}
					}
					$tpl->assign('PREVNEXT', $prevnext);		
		   */ 
	    
	        	
			$inv="";
			$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
			$jml  = array(0,0,0,0);
			$ada = true;
			$arr_regpid = array();
			while ($row = $res->fetchRow()) 
			{				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');	
										
				if($up<=0)$up0 = $row['total_bill'];
				elseif($up>0 && $up<16) $up1 = $row['total_bill'];
				elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
				elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
				else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
				$jml[1] += $up1;
				$jml[2] += $up2;
				$jml[3] += $up3;
				$jml[4] += $up4;			        
				$jml[5] += $up0;
				
				$jml2[0] += $row['total_bill'];
				$jml2[1] += $up1;
				$jml2[2] += $up2;
				$jml2[3] += $up3;
				$jml2[4] += $up4;			        
				$jml2[5] += $up0;
				
				$total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];
                
                $name_all = $base->dbquery("SELECT c.pid			
					                FROM bill_patient a, person b, regpatient c,
							        gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g 
					            WHERE 				
								a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								AND round(e.invoice_value - e.diskon_amount - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$row['invoice_num']."'
								--AND f.gaaid=4199");
								
				$arr_regpid[] = $row['bpid'];
                        			        
				$tpl1->assignDynamic('row', array(
					'VNO'       => $row['kodebill'],//$no,
					'PID'    	=> $row['pid'],
					'REGPID'    => $row['regpid'],
					'ID'        => $row['bpid'],	                    		                    		                    
					'VPATIENT'  => $row['fullname'],
                    'VPATIENT_ALL' => $name_all,
					'VBILL'     => ($is_excel) ? $row['total_bill'] : Modules::format_money($base, $row['total_bill']),
					'VBILL2'     => $row['total_bill'],
					'VDESC'     => $row['description'],
					'VCOUNT'    => $row['numcount'],
                    'VDISKON'   => ($is_excel) ? $row['diskon_amount'] :Modules::format_money($base, $row['diskon_amount']),
					'V_IFIRM_ID' => $row['ifirm_id'],
					'V_IFIRM_NAME' => $row['ifirm_name'],
					'CHK_PAID'  => $chk_paid,	                    	
					'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
					'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
					'SID'  	    => MYSID,	                    							
					'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
					'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
					'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
					'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
					'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),	
					'VAMOUNT' 	=> $row['total_bill'],
					'GAJID' 	=> $row['gajid'],
					'GAAID_NO'     => $rs->fields['gaaid'],	 
					'TIPEJAMINAN'	=> $row['ins_pay_type']==1?'a':'b',
				));
				$tpl1->parseConcatDynamic('row');     
				
				$gajid_blew = $row['gajid'];
				$allgajid .= $row['gajid'].',';
				   		
				// Gets total bill per page.
				$bill_total_page += $row['total_bill'];		               
				$no++;
				$noo++;
				$gajid_new_all .= $row['gajid']."_";

				$i++;
			}
			
			//cmb coa doscount
			$default = ($rs->fields['coid'] != $ifirm_bpjs) ?$rs->fields['coid']:$ifirm_bpjs;
			$rsdiscount = $base->dbquery("SELECT coacode||' - '||coaname, coaid FROM gl_coa WHERE substring(coacode FROM 1 FOR 1)> '4' ORDER BY coacode");
			$cm_discount = $rsdiscount->getmenu2('coaid_disc['.$rs->fields['gaaid'].']',$default,true,false,0,'class="textbox" style="width:250"');
			$arr_gaaid[] = $rs->fields['gaaid'];

			//cmb coa pend
			$default = ($rs->fields['coid'] != $ifirm_bpjs) ? ($rs->fields['coid'] != 7018) ? 4907 : 5038 : 5027; 
			$rspend = $base->dbquery("SELECT coacode||' - '||coaname, coaid FROM gl_coa WHERE substring(coacode FROM 1 FOR 1)> '4' ORDER BY coacode");
			$cm_pend = $rspend->getmenu2('coaid_pend['.$rs->fields['gaaid'].']',$default,true,false,0,'class="textbox" style="width:250"');
			// $this->myprint_r($arr_regpid);
			$checkRegpid = implode(",",$arr_regpid);
				
			$tpl->assignDynamic('grp',array(
				'CHECK_REGPID'	=> $checkRegpid,
				'VNO_HEAD'    => $no_head,
				'ALLGAJID'		=> $allgajid,
				'CMBCOADISC'	=> $cm_discount,
				'CMBCOAPEND'=>$cm_pend,
				'GAJID'=>$gajid_blew,
				'Total' 		=> $base->getLang('Total'),
				'INV_NUM' 		=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
				'FIRM_ID'     	=> $rs->fields['coid'],
				'FIRM'     		=> $rs->fields['ifirm_name'],
				'INV_AMT' 		=> $this->format_money($base,$rs->fields['myamount']),
				'IS_INPATIENT' 	=> $is_inpatient,
				'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
				'SID'  	    	=> MYSID,	                    	
			  	'jml_up0'     	=> ($is_excel)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($is_excel)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($is_excel)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($is_excel)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($is_excel)?$jml[4]:$this->format_money($base,$jml[4]),
                'DISP_CANCEL'   => ($rs->fields['receive_payment'] > 0) ? 'none' : '',
                'VSHOW_PRINT_CN'=> ($rs->fields['jenis_diskon']=='2')?'':'none;',
                'VJUMLAH_NO'	=> $gajid_new_all,
                'idx'			=> $idx++,
                'gaaida'		=> $rs->fields['gaaid'],
		'VDISP_KPS'		=> (!in_array($rs->fields['coid'], $arr_ifirm_jaspel_bpjs)) ? 'style="display:none;"' : '',
                //'bpid'			=> $base->dbGetOne('SELECT bpid from bill_patient WHERE regpid="'.$rs->fields['regpid'].'"'),//$rs->fields['bpid'],
                //'noreg'			=> $base->dbGetOne('SELECT no_reg from regpatient WHERE regpid="'.$rs->fields['regpid'].'"'),//$rs->fields['no_reg'],
			));				
			$no_head++;			
			$gajid_new_all = '';
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
		}
		$tpl->assign(array(
			'jml20'     	=> ($is_excel)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($is_excel)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($is_excel)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($is_excel)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($is_excel)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($is_excel)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
			'VCOUNT_INV'  	=> ($no_head>0)?$no_head-1:0,
			'arr_gaaid'		=> json_encode($arr_gaaid),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
  }/*}}}*/

  	function sub_get_gjid_inv ($base) /*{{{*/
	{
		$gaaid = $this->get_var('gaaid', 0);

		$sql = "SELECT gajid FROM gl_ar_ap_jo WHERE ROUND((invoice_value - COALESCE(dp_reversed,0) - COALESCE(diskon_amount))) <> 0 AND gaaid = $gaaid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF) {
		} else {
			while (!$rs->EOF) {
				$gajid[] = $rs->fields['gajid'];
				$rs->moveNext();
			}
		}

		$ret = json_encode($gajid);
		die($ret);
	} /*}}}*/

	//laporan rekap tagihan aini
	function sub_report_rekap_tagihan_jaminan($base)/*{{{*/
	{
		
		//if($_SESSION['userdata']->pid=1)$base->db->debug=true;
		$asuransi = $this->get_var('asuransi');
		
		if($asuransi==1)
			$tpl = $base->_get_tpl('report_rekap_tagihan_jaminan.html');
		else
			$tpl = $base->_get_tpl('report_rekap_tagihan_jaminan_perusahaan.html');
			
		//$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dates = $this->getDateRange();
		
		$this->info_rs($base, $tpl);
		
        //XLS ATAU HTML ?
        if ($this->get_var('xls') == 'yes')
        {
		 //$tpl->defineDynamicBlock(array('row','print_area'));
          //$tpl->defineDynamicBlock(array('rowbawah'));

          //$tpl->Assign('search','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=rekap_tagihan_jaminan.xls');
		  
		  if($asuransi==1)
			$tpl = $base->_get_tpl('report_rekap_tagihan_jaminan_xls.html');
		  else
			$tpl = $base->_get_tpl('report_rekap_tagihan_jaminan_perusahaan_xls.html');
    
			$tpl->defineDynamicBlock(array('row','rowbawah'));
		   
		   $tpl->assign(array(
				'VSTAFF'	=> $this->get_var('staff'),
				'VJAB'		=> $this->get_var('jab'),
		   ));
		   
          /* $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat(); */
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
		   $tpl->defineDynamicBlock(array('rowbawah'));
        }
		
		$this->info_rs($base,$tpl);
        
		//if ($this->get_var('xls') == 'yes') $tpl->assign('print_area','');
		$gaaid = $this->get_var('gaaid');
		$ifirm_id = $this->get_var('firm_id');
		$inv_num = $this->get_var('inv_num');
		
        $show_diskon = $this->get_var('show_diskon',1);
        $tipe_reg = $this->get_var('tipe_reg','out');
		
		$addSQL = "";
		if ($tipe_reg=='in') {
			$addSQL .= " AND c.is_inpatient='t' ";
			$sel_tipe1 = $sel_tipe3 ='';
			$sel_tipe2 = ' selected="selected" ';
		} else if ($tipe_reg=='out') {
			$addSQL .= " AND coalesce(c.is_inpatient,'f') ='f' ";
			$sel_tipe1 = $sel_tipe2 ='';
			$sel_tipe3 = ' selected="selected" ';
		} else {
			$addSQL .= "";
			$sel_tipe3 = $sel_tipe2 ='';
			$sel_tipe1 = ' selected="selected" ';
		}
        
        // if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
        
		$sql_from="FROM bill_patient a, person b, 
							regpatient c
							LEFT JOIN person dok ON c.doctor_id = dok.pid
							LEFT JOIN insurance_firm if ON c.firm_member = if.ifirm_id,
							gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g, bill_patient_row h";
			$sql_where="WHERE 				
								DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
								AND a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								$add_pt
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								--AND round(coalesce(e.invoice_value,0) - coalesce(e.diskon_amount,0) - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$inv_num."'
								AND f.gaaid={$gaaid} 
								AND h.bpid=a.bpid 
								$addSQL
						";
			
			if($ifirm_id!="")
			$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY c.pid, a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,
									g.ifirm_id, g.ifirm_name,f.duedate,f.mydate,f.myamount, f.discount_amount, e.gajid, c.ins_pay_type,
									c.nopeg, c.nama_pegawai, c.reg_date, diag, umur, f.jenis_diskon,dok.name_real,a.total_amount,
									a.total_discount,if.ifirm_name ---, c.nomor_surat_jaminan
						ORDER BY c.reg_date, f.coid,f.mydate";
						
			$sql = "SELECT  c.pid, a.regpid, MAX(COALESCE(e.diskon_amount,0)) AS diskon_amount,
							a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
							--myconcats(b.name_real,b.name_marga) as fullname,
							myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) as fullname,
							(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
							SUM(e.invoice_value) AS sum_amount,
							f.myamount, f.discount_amount, f.gaaid, f.invoice_num, date(f.duedate) AS duedate,
							f.mydate, f.coid, (now()-f.duedate) AS up, g.ifirm_id, g.ifirm_name,
               				e.gajid, c.ins_pay_type, c.nopeg, c.nama_pegawai, c.reg_date, f.jenis_diskon,
                            (CASE WHEN b.name_real = 'Px Bebas' THEN AGE(DATE(c.reg_date),DATE(c.lahir_bebas)) 
								ELSE AGE(DATE(c.reg_date),DATE(b.date_birth)) END) as umur, 
							ARRAY_TO_STRING(ARRAY(SELECT y.kode || ' - ' || y.nama 
												  FROM patient_icd x INNER JOIN icd10 y ON x.icdid=y.icdid 
												  WHERE x.regpid=c.regpid),'~') as diag, 
							--SUM(CASE WHEN (h.bphid=1 AND h.bill_id=10) THEN (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) ELSE 0 END) as byadmin,
							--SUM(CASE WHEN h.bphid=1 AND h.bill_id=18 THEN (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) ELSE 0 END) as kartu,
							SUM(CASE WHEN (h.bphid=1 AND h.bill_id=10) THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as byadmin,
							SUM(CASE WHEN (h.bphid=1 AND h.bill_id=18) THEN
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as kartu,
							SUM(CASE WHEN h.bphid IN (16,40,43) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as obat_jamin,
							SUM(CASE WHEN h.bphid IN (16,40,43) AND h.amount > 0 THEN h.amount ELSE 0 END) as obat_pasien,
							SUM(CASE WHEN (h.bphid=1 AND h.bill_id=10) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as byadmin_jamin,
							SUM(CASE WHEN (h.bphid=1 AND h.bill_id=18) AND h.potongan > 0 THEN h.amount ELSE 0 END) as kartu_jamin,
							SUM(CASE WHEN h.bphid IN (4,5,33,48) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as penunjang_jamin,
							SUM(CASE WHEN h.bphid IN (42) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as alatkhusus_jamin,
							SUM(CASE WHEN h.bphid IN (2,3,32) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as tindakan_jamin,
							SUM(CASE WHEN h.bphid IN (9,10,11,12) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as operasi_jamin,
							SUM(CASE WHEN h.bphid IN (49,17,7,24) AND h.potongan > 0 THEN h.potongan ELSE 0 END) as lain_jamin,
							SUM(CASE WHEN h.bphid=16 OR h.bphid=40 OR h.bphid=43 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as obat,
							SUM(CASE WHEN h.bphid=4 OR h.bphid=5 OR h.bphid=33 OR h.bphid=48 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as penunjang,
							SUM(CASE WHEN h.bphid=42 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as alatkhusus,
							SUM(CASE WHEN h.bphid=2 OR h.bphid=3 OR h.bphid=32 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as tindakan,
							SUM(CASE WHEN h.bphid=9 OR h.bphid=10 OR h.bphid=11 OR h.bphid=12 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as operasi,
							SUM(CASE WHEN h.bphid=49 OR h.bphid=17 OR h.bphid=7 OR h.bphid=24 THEN 
									(h.potongan + h.amount) -- (CASE WHEN c.ins_pay_type=0 THEN h.potongan ELSE h.amount END) 
								ELSE 0 END) as lain,
							dok.name_real as dokter,max(dok.old_rm) as old_rm,
							a.total_amount,
							a.total_discount,
							if.ifirm_name as perusahaan, 
							---c.nomor_surat_jaminan, 
						c.ins_pay_type
					" . $sql_from . " 
					". $sql_where . " 
					". $sql_grp_ord;
		// if($_SESSION['userdata']->pid == 1) $this->myprint_r($sql);
					echo "<marquee behavior='' direction=''>mas guh catatan note : kolom nomor_surat_jaminan nya belum ada di db kasbun yang disini</marquee>";
		$rs = $base->dbquery($sql);
		
		$sql = "SELECT  
							dok.name_real as dokter,max(dok.old_rm) as old_rm,
							a.total_amount,
							a.total_discount,
							if.ifirm_name as perusahaan, 
							---c.nomor_surat_jaminan
					" . $sql_from . " 
					". $sql_where . " 
					". $sql_grp_ord;
		
		$mydate = $rs->fields['mydate'];
		$penjamin = $rs->fields['ifirm_name'];
        
		//$subtotal = ($rs->fields['jenis_diskon']=='2')?$rs->fields['myamount']+$rs->fields['discount_amount']:$rs->fields['myamount'];
		$subtotal = 0;
		//if($_SESSION['userdata']->pid == 1) echo 'subtotal: ' . $subtotal;
        
		if($this->get_var('xls')=='yes') $this->no_format_money=true;

		if($asuransi==1) {
			$jumkol = ($show_diskon=='1')?'18':'19';
			$jumkol2 = ($show_diskon=='1')?'19':'20';
		} else {
			$jumkol = ($show_diskon=='1')?'17':'18';
			$jumkol2 = ($show_diskon=='1')?'18':'17';
		}
		
		$no = 1; 
		if($rs->EOF) {
			$tpl->assign('row', '<tr><td colspan="'.$jumkol2.'">'.$base->getLang('Tidak ada data').'</td></tr>');
		
		} else {
			$doctor='';
			$doc_temp=array();
			$arr_rekap = $arr_rekap1 = $arr_rekap2 =  array();
			while(!$rs->EOF)
			{
					 //$umur = str_replace('years','thn',str_replace('mons','bln',str_replace('days','hr',$rs->fields['umur'])));
					//erfin
					 $umur = str_replace('years','thn<br>',str_replace('mon','bln<br>',str_replace('mons','bln<br>',str_replace('days','hr',$rs->fields['umur']))));
					 if($rs->fields['jenis_diskon']=='2')
					 {
						$diskon_amount = 0;
						$total_bill = $rs->fields['total_bill'];
					 }
					 else
					 {
						$diskon_amount = $rs->fields['diskon_amount'];
						$total_bill = $rs->fields['total_bill'] - $rs->fields['diskon_amount'];
					 }
					 
					 if($rs->fields['ins_pay_type'] == '1' ) { //dijamin sejumlah uaung
						$sisa_tagihan = $total_bill;
						$bayar_pasien = ($rs->fields['total_amount'] + $rs->fields['total_discount'])-$total_bill;
						$bayar_asuransi = $total_bill;
					 } else {
						$sisa_tagihan = $total_bill;
						$bayar_pasien = $rs->fields['total_amount'];
						$bayar_asuransi = $rs->fields['total_discount'];
					 }
					 
					switch (date('m',strtotime($rs->fields['reg_date']))){
						case 1:$bulan="Januari"; break;
						case 2:$bulan="Februari"; break;
						case 3: $bulan="Maret"; break;
						case 4:  $bulan="April"; break;
						case 5:  $bulan="Mei"; break;
						case 6:  $bulan="Juni"; break;
						case 7:  $bulan="Juli"; break;
						case 8:  $bulan="Agustus"; break;
						case 9:  $bulan="September"; break;
						case 10:  $bulan="Oktober"; break;
						case 11:  $bulan="November"; break;
						case 12:  $bulan="Desember"; break;
					}
					
					$tot_admin += $rs->fields['byadmin'];
					$tot_kartu += $rs->fields['kartu'];
					$tot_obat_jamin += $rs->fields['obat_jamin'];
					$tot_obat_pasien += $rs->fields['obat_pasien'];
					$tot_obat += $rs->fields['obat'];
					$tot_penunjang += $rs->fields['penunjang'];
					$tot_alatkhusus += $rs->fields['alatkhusus'];
					$tot_operasi += $rs->fields['operasi'];
					$tot_tindakan += $rs->fields['tindakan'];
					$tot_lain += $rs->fields['lain'];
					// $tot_npasien += $rs->fields['total_amount'];
					// $tot_nasuransi += $rs->fields['total_discount'];
					// $tot_ntotal += $rs->fields['total_amount'] + $rs->fields['total_discount'];
					$tot_npasien += $bayar_pasien;
					$tot_nasuransi += $bayar_asuransi;
					$tot_ntotal += $bayar_pasien + $bayar_asuransi;
					$tot_diskon += $diskon_amount;
					$tot_tagihan += $total_bill;
					
					$jj = 1; $ii = 0;
					$arr_rekap[$jj][$ii]['title'] = 'Admin RJ/UGD'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_admin; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['byadmin_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['byadmin']-$rs->fields['byadmin_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Kartu'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_kartu; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['kartu_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['kartu']-$rs->fields['kartu_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Laboratorium'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_penunjang; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['penunjang_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['penunjang']-$rs->fields['penunjang_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Alat Khusus'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_alatkhusus; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['alatkhusus_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['alatkhusus']-$rs->fields['alatkhusus_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Operasi'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_operasi; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['operasi_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['operasi']-$rs->fields['operasi_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Konsultasi / Tindakan'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_tindakan; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['tindakan_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['tindakan']-$rs->fields['tindakan_jamin']); }
					$ii++;
					$arr_rekap[$jj][$ii]['title'] = 'Lainnya'; 
					$arr_rekap[$jj][$ii]['all'] = $tot_lain; 
					$arr_rekap[$jj][$ii]['asuransi'] += $rs->fields['lain_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$ii]['pasien'] += ($rs->fields['lain']-$rs->fields['lain_jamin']); }
					
					$jj++;
					$arr_rekap[$jj][$jj]['title'] = 'Obat dan Alkes'; 
					$arr_rekap[$jj][$jj]['all'] = $tot_obat; 
					$arr_rekap[$jj][$jj]['asuransi'] += $rs->fields['obat_jamin'];
					if ($rs->fields['ins_pay_type'] != '1' ) {$arr_rekap[$jj][$jj]['pasien'] += $rs->fields['obat_pasien']; }
					$jj++;
					$arr_rekap[$jj][$jj]['title'] = 'Sejumlah Uang'; 
					$arr_rekap[$jj][$jj]['all'] += 0; 
					if ($rs->fields['ins_pay_type'] == '1' ) $arr_rekap[$jj][$jj]['pasien'] += $bayar_pasien ;
					if ($rs->fields['ins_pay_type'] == '1' ) $arr_rekap[$jj][$jj]['asuransi'] += $bayar_asuransi ;
					
					$tpl->assignDynamic('row',array(
						'vno' => $no++,
						'vpasien' => $rs->fields['fullname'],
						'vnik' => $rs->fields['nopeg'],
						'vkaryawan' => $rs->fields['nama_pegawai'],
						'vperusahaan'	=> $rs->fields['perusahaan'],
						//'vtgl' => $dp->dbtstamp2string($rs->fields['reg_date']),
						'vtgl' => date('d',strtotime($rs->fields['reg_date']))." ".$bulan." ".date('Y',strtotime($rs->fields['reg_date'])),
						'vnobill' => $rs->fields['kodebill'],
						'vdiag'	=> $rs->fields['diag'],
						'VDOKTER'	=> $rs->fields['old_rm'],
						'vadmin' => $this->format_money($base,$rs->fields['byadmin']),
						'vkartu' => $this->format_money($base,$rs->fields['kartu']),
						'vnosurat'	=> $rs->fields['nomor_surat_jaminan'], 
						'vobat' => $this->format_money($base,$rs->fields['obat']),
						'vpenunjang' => $this->format_money($base,$rs->fields['penunjang']),
						'valatkhusus' => $this->format_money($base,$rs->fields['alatkhusus']),
						'voperasi'			=> $this->format_money($base,$rs->fields['operasi']),
						'vtindakan' => $this->format_money($base,$rs->fields['tindakan']),
						'vumur'	=> $umur,
						'vok' => $this->format_money($base,$rs->fields['ok']),
						'vtagihan' => $this->format_money($base,$total_bill),
						'vlain'	=> $this->format_money($base,$rs->fields['lain']),
						'vbulat' => 0,
						'vdiskon'   => $this->format_money($base,$diskon_amount ),
						
						// 'vntotal'		=> $this->format_money($base, $rs->fields['total_amount'] + $rs->fields['total_discount']),
						// 'vnpasien'		=> $this->format_money($base,$rs->fields['total_amount'] ),
						//'vnasuransi'	=> $this->format_money($base,$rs->fields['total_discount']),
						'vntotal'		=> $this->format_money($base, $bayar_pasien + $bayar_asuransi),
						'vnpasien'		=> $this->format_money($base,$bayar_pasien ),
						'vnasuransi'	=> $this->format_money($base,$bayar_asuransi),
						
					));
					
					$subtotal += $total_bill;
					$index=$rs->fields['old_rm'];
					$doc_temp[$index]=$rs->fields['dokter'];
					/*if($doctor!=$rs->fields['dokter'])
					{
					$tpl->assignDynamic('rowbawah',array(
					'VDOKOD' =>$rs->fields['old_rm'],
					'VNM'		=>$rs->fields['dokter']
					));
					}
					ELSE
					{
					$tpl->assignDynamic('rowbawah',array(
					'VDOKOD' =>'',
					'VNM'		=>'',
					));
					}*/
					//$doctor=$rs->fields['dokter'];
					$tpl->parseConcatDynamic('row');
					
					//$tpl->defineDynamicBlock(array('rowbawah'));
					$rs->moveNext();
			}
		}
		
		if ($arr_rekap != '' AND $ifirm_id=='6809' AND $asuransi=='1' )  {
			$tpl2 =& $tpl->defineDynamicBlock("rekap");
			$tpl3 =& $tpl2->defineDynamicBlock("row_rekap");
			foreach($arr_rekap as $k=>$v) {
				if ($k=='1') {
					foreach($arr_rekap[$k] as $k2 => $v2) {
						$komp = "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$v2['title'];
							
						$tpl2->assignDynamic('row_rekap',array(
							'VREKAP_NAME'	=> $komp,
							'vjml_all'				=> $this->format_money($base,$v2['all']),
							'vjml_asuransi'		=> $this->format_money($base,$v2['asuransi']),
							'vjml_pasien'			=> $this->format_money($base,$v2['pasien']),
						));
						$tpl2->parseConcatDynamic('row_rekap');
						
						$vjml_all[$k] += $v2['all'];
						$vjml_asuransi[$k] += $v2['asuransi'];
						$vjml_pasien[$k] += $v2['pasien'];
					}
				} else {
					$vjml_all[$k] = $v[$k]['all'];
					$vjml_asuransi[$k] = $v[$k]['asuransi'];
					$vjml_pasien[$k] = $v[$k]['pasien'];
				}
				
				switch ($k) {
					case '1'	: $komp = '<b>Sub Jumlah Layanan Kesehatan</b>'; break;
					case '2'	: $komp = '<b>Sub Jumlah Obat dan Alkes</b>'; break;
					case '3'	: $komp = '<b>Sub Jumlah Jaminan Sejumlah Uang</b>'; break;
				}
				$tpl2->assignDynamic('row_rekap',array(
					'VREKAP_NAME'	=> $komp,
					'vjml_all'				=> "<b>".$this->format_money($base,$vjml_all[$k])."</b>",
					'vjml_pasien'			=> "<b>".$this->format_money($base,$vjml_pasien[$k])."</b>",
					'vjml_asuransi'		=> "<b>".$this->format_money($base,$vjml_asuransi[$k])."</b>",
				));
				$tpl2->parseConcatDynamic('row_rekap');
				
				$vtot_all += $vjml_all[$k];
				$vtot_pasien += $vjml_pasien[$k];
				$vtot_asuransi += $vjml_asuransi[$k];
			}
			$tpl2->assignDynamic('row_rekap',array(
				'VREKAP_NAME'	=> "<b>JUMLAH KESELURUHAN</b>",
				'vjml_all'				=> "<b>".$this->format_money($base,$vtot_all)."</b>",
				'vjml_pasien'			=> "<b>".$this->format_money($base,$vtot_pasien)."</b>",
				'vjml_asuransi'		=> "<b>".$this->format_money($base,$vtot_asuransi)."</b>",
			));
			$tpl2->parseConcatDynamic('row_rekap');
		} else {
			$tpl->defineDynamicBlock("rekap");
			$tpl->assign('rekap','');
		}
		
		// $this->myprint_r($arr_rekap);
		$kode='';
		//ksort($temp_doc);
		if ($doc_temp != '') {
			foreach($doc_temp as  $title=> $acount)
			{
				if($kode!=$title){
					$tpl->assignDynamic('rowbawah',array(
						'VDOKOD' =>'<td style="padding:0px;" width="5%">'.$title.'</td><td style="padding:0px;"width="3%">&nbsp;:&nbsp</td><td style="padding:0px;">'.$acount.'</td>',		          
					));
				}
				else
				{
					$tpl->assignDynamic('rowbawah',array(
						'VDOKOD' =>'',
					));
				}
				$tpl->parseConcatDynamic('rowbawah');
			}
		} else {
			$tpl->assignDynamic('rowbawah','');
		}
		
        $y_s = date('Y');
        $m_s = date('m');
        $d_s = date('d');
        $y_e = date('Y');
        $m_e = date('m');
        $d_e = date('d');

        // Get HTTP sent variables, if no error occurs.
        $y_s = Modules::get_var('y_s', $y_s);
        $m_s = Modules::get_var('m_s', $m_s);
        $d_s = Modules::get_var('d_s', $d_s);
        $y_e = Modules::get_var('y_e', $y_e);
        $m_e = Modules::get_var('m_e', $m_e);
        $d_e = Modules::get_var('d_e', $d_e);

        // Handling lastday overflow error. Turn day into lastday if day is
        // greater than lastday.
        $lastday_s = date('d', mktime (0, 0, 0, $m_s + 1, 0, $y_s));
        $lastday_e = date('d', mktime (0, 0, 0, $m_e + 1, 0, $y_e));
        $d_s = $d_s > $lastday_s ? $lastday_s : $d_s;
        $d_e = $d_e > $lastday_e ? $lastday_e : $d_e;

        $date_s = $y_s . '-' . $m_s . '-' . $d_s;
        $date_e = $y_e . '-' . $m_e . '-' . $d_e;

	   $bln=date('m');
		switch ($bln){
          case 1:$bulan="Januari"; break;
          case 2:$bulan="Februari"; break;
          case 3: $bulan="Maret"; break;
           case 4:  $bulan="April"; break;
          case 5:  $bulan="Mei"; break;
           case 6:  $bulan="Juni"; break;
             case 7:  $bulan="Juli"; break;
           case 8:  $bulan="Agustus"; break;
          case 9:  $bulan="September"; break;
          case 10:  $bulan="Oktober"; break;
          case 11:  $bulan="November"; break;
           case 12:  $bulan="Desember"; break;
 
      }
		$tpl->assign(array(
			'REKAPITULASI TAGIHAN JAMINAN'	=> $base->getLang('REKAPITULASI TAGIHAN JAMINAN'),
			'NO. TAGIHAN'	=> $base->getLang('NO. TAGIHAN'),
			'Tanggal Invoice'	=> $base->getLang('Tanggal Invoice'),
			'PENJAMIN'	=>	$base->getLang('PENJAMIN'),
			'Tanggal'	=>	$base->getLang('Tanggal'),
			'NAMA PASIEN'	=>	$base->getLang('NAMA PASIEN'),
			'NIK'			=>	($asuransi==1) ? $base->getLang('No. Kartu') : $base->getLang('NIP'),
			'NAMA KARYAWAN'	=>	$base->getLang('NAMA KARYAWAN'),
			'TGL BEROBAT'	=>	$base->getLang('TGL BEROBAT'),
			'NO. BILL'	=>	$base->getLang('NO. BILL'),
			'DIAGNOSA'	=>	$base->getLang('DIAGNOSA'),
			'ADMIN RJ/UGD'	=>	$base->getLang('Admin RJ/UGD'),
			'KARTU'	=>	$base->getLang('Kartu'),
			'OBAT DAN ALKES'	=>	$base->getLang('Obat/Alkes'),
			'LAB/RAD/FIS'	=>	$base->getLang('Laboratorium'),
			'KONSULTASI / TINDAKAN'	=>	$base->getLang('Konsultasi / Tindakan'),
			'UMUR'	        => $base->getLang('UMUR'),
            'OK'	        => $base->getLang('Operasi'),
			'TOTAL TAGIHAN'	=> $base->getLang('JUMLAH TAGIHAN'),
			'PEMBULATAN'	=> $base->getLang('PEMBULATAN'),
			'LAINNYA'	    => $base->getLang('Lainnya'),
			'Sub Total'	    => $base->getLang('JUMLAH SISA TAGIHAN JAMINAN'),
			'Pembulatan'	=> $base->getLang('Pembulatan'),
			'Total Tagihan'	=> $base->getLang('Jumlah Tagihan'),
			'show2'         => ($show_diskon=='1')?'none':'',
            'vjumkol'       => $jumkol,
            'vjumkol2'       => $jumkol2,
			'VINV'          => $inv_num,
			'VTGL'          => $dp->dbtstamp2string($mydate),
			'VPENJAMIN'     => $penjamin,
		//	'VNOW'          => $dp->dbtstamp2string(date('Y-m-d H:i:s')),
		     // 'VNOW'	        =>date("d")." ".$bulan ." ".date("Y")." / ".date("H:i"),
		     'VNOW'	        =>date("d")." ".$bulan ." ".date("Y"),
			'VSUBTOTAL'     => $this->format_money($base,$subtotal),
            'VFINANCE'      => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='staff_ketua_keuangan'"),
            'JABFIN'      => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ar_jabatan_finance'"),
            'start'         => $date_s,
            'end'           => $date_e,
            'ASURANSI'           => $asuransi,
            'y_s'           => $y_s,
            'm_s'           => $m_s,
            'd_s'           => $d_s,
            'y_e'           => $y_e,
            'm_e'           => $m_e,
            'd_e'           => $d_e,
            'vifirm_id'     => $ifirm_id,
            'vgaaid'        => $gaaid,
            'vregpid'       => $this->get_var('regpid'),
            'SEL1'          => ($show_diskon=='1')?'selected="selected"':'',
            'SEL2'          => ($show_diskon=='2')?'selected="selected"':'',
            'SEL_TIPE1'          => $sel_tipe1,
            'SEL_TIPE2'          => $sel_tipe2,
            'SEL_TIPE3'          => $sel_tipe3,
			
			'vtot_admin' => $this->format_money($base,$tot_admin),
			'vtot_kartu' => $this->format_money($base,$tot_kartu),
			'vtot_obat' => $this->format_money($base,$tot_obat),
			'vtot_penunjang' => $this->format_money($base,$tot_penunjang),
			'vtot_alatkhusus' => $this->format_money($base,$tot_alatkhusus),
			'vtot_operasi' => $this->format_money($base,$tot_operasi),
			'vtot_tindakan' => $this->format_money($base,$tot_tindakan),
			'vtot_lain' => $this->format_money($base,$tot_lain),
			'vtot_ntotal' => $this->format_money($base,$tot_ntotal),
			'vtot_diskon' => $this->format_money($base,$tot_diskon),
			'vtot_tagihan' => $this->format_money($base,$tot_tagihan),
			'vtot_npasien' => $this->format_money($base,$tot_npasien),
			'vtot_nasuransi' => $this->format_money($base,$tot_nasuransi),
			'vtot_lay_kesehatan' => $this->format_money($base,$tot_ntotal-$tot_obat),
			'vtot_obat_jamin' => $this->format_money($base,$tot_obat_jamin),
			'vtot_obat_pasien' => $this->format_money($base,$tot_obat_pasien),
		));
		
        /* if ($this->get_var('xls') == 'yes')
        {
          $newtpl->assign('ONE',$tpl,'template');
          $newtpl->parseConcat();
          $newtpl->assign('ONE','</body></html>');
          $newtpl->parseConcat();
          $newtpl->echoParsedPage();
          exit;
        } */
        
		$this->tpl = $tpl;
	}/*}}}*/
	

    function sub_ar_company_bill_list_gf(&$base)/*{{{*/
  {    	   
		#if($_SESSION['userdata']->pid=='1')$base->db->debug = true; 		
		#$base->db->debug = true;
		   
		$is_excel = $this->get_var('is_excel');
		   
		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=ar_payment_list.xls');
			$tpl =& $base->_get_tpl('ar_company_bill_list_excel.html');
		}
		else $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		      
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');
    		
		// Sets checked radio button for "is_paid".
		$dates = $this->getDateRange();
		foreach ($dates as $k=>$v)
		{
			$tpl->Assign($k,$v);
		}
		$is_inpatient = $this->get_var('is_inpatient');
		$tpl->Assign('is_inpatient',$is_inpatient);
		
		$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
		$is_inpatient = $this->get_var('is_inpatient', 'x');
		$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
		$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
		$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
		
		$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		$ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		  "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		$tpl->assign(array(
			'sdate' => $sdate,
			'edate' => $edate,
			'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox id=coaid'),
			'TOT' => 0,
		));
        	
		$sql = "(SELECT '[ALL]',NULL)
				UNION ALL
				(SELECT
					   CASE WHEN a.parent_firm IS NOT NULL
					   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
							ELSE a.ifirm_name
							END AS ifirm_name
							,a.ifirm_id
				FROM   insurance_firm a, firm_type b
				WHERE  a.is_valid = 't'
					   AND b.is_cc = 'f'
					   AND a.ftid = b.ftid
				ORDER BY ifirm_name
				)
		";
		#echo $sql;
		$res =& $base->dbQuery($sql);
		$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');
		
		$indent = str_repeat(' ', 4);
		$col_dibayar = '';
		
		$tpl->assign(array(
			'ERRMSG'                    => $this->errormsg,            		
			'SID'                       => MYSID,
			'PERIODA_TGL'               => $base->getLang('Perioda Tanggal (Registrasi)'),
			'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
			'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
			'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
			'Cetak_Detail'              => $base->getLang('Cetak Detail'),
			'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
			'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
			'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
			'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
			'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
			'SAMPAI'                    => $base->getLang('Sampai'),
			'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
			'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
			'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
			'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
			'CBO_FIRM'                  => $cbo_firm,
			'STATUS'                    => $base->getLang('Status'),
			'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
			'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
			'D_S'                       => $dates['d_s'],
			'M_S'                       => $dates['m_s'],
			'Y_S'                       => $dates['y_s'],
			'D_E'                       => $dates['d_e'],
			'M_E'                       => $dates['m_e'],
			'Y_E'                       => $dates['y_e'],
			'D'                         => $dates['d_s'],
			'M'                         => $dates['m_s'],
			'Y'                         => $dates['y_s'],
			'D2'                        => $dates['d_e'],
			'M2'                        => $dates['m_e'],
			'Y2'                        => $dates['y_e'],
			'IS_PAID'                   => $is_paid,
			'PASIEN'                    => 'Pasien',
			'IS_INPATIENT'              => $is_inpatient,
			'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
			'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
			'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
			'CHK_S'                     => 0,
			'CHK_E'                     => 0,
			'IFIRM_ID'                  => $ifirm_id,
			'NO'                        => $base->getLang('No.'),
			'TANGGAL'                   => $base->getLang('Tanggal'),
			'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
			'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
			'FUNGSI'                    => $base->getLang('Fungsi'),
			'JUMLAH'                    => $base->getLang('Jumlah'),
			'PROCESS'                    => $base->getLang('Proses'),
			'AND'                    	=> $base->getLang('dan'),
			'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
			'COL_DIBAYAR'               => $col_dibayar,
			'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
			'TOTAL'                     => $base->getLang('Total Semua Piutang'),
			
			'Total'                     => $base->getLang('Total'),
			'Sub_Total'                 => $base->getLang('Sub Total'),
			
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
			'IFIRM_ID' => $ifirm_id,
		));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

		if ($is_inpatient == 'x')
		{
			$add_pt = '';
		}
		else
		{
			$add_pt = "AND c.is_inpatient = '$is_inpatient'";
		}
		$sql = "SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$add_pt
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				";
		if($ifirm_id!="")
		//original $sql.=" AND c.ifirm_id=".$ifirm_id;
		//change nirwan agustus 2008 by ar firm_id saja
		$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name";   
		
				     	
		$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa<>0 ORDER BY a.ifirm_name");
		
		if($rs->EOF)
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('grp',"");
			$tpl->assign('row',"");
			$tpl->assign(array(
				'jml20' =>"",
				'jml21' =>"",
				'jml22' =>"",
				'jml23' =>"",
				'jml24' =>"",
				'jml25' =>"",
			));
		}
        	
		loadclass('dateparse');
		$dp = new dateparse;
		while(!$rs->EOF)
		{	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
			$sql_from="FROM bill_patient a, person b, regpatient c,
							gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
								DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
								AND a.regpid=c.regpid
								AND b.pid=c.pid                                
								AND a.bpid IS NOT NULL
								AND a.regpid = c.regpid
								$add_pt
								AND e.bpid=a.bpid
								AND e.gaaid=f.gaaid
								AND f.coid=g.ifirm_id
								AND f.mytype=101
								AND round(e.invoice_value - coalesce(e.dp_reversed,0))<>0
								AND f.invoice_num='".$rs->fields['invoice_num']."'
								AND f.gaaid={$rs->fields['gaaid']}
						";
			
			if($ifirm_id!="")
			//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,
									g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.coid,f.mydate";
			$sql = "SELECT  a.regpid, 
							a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
							--myconcats(b.name_real,b.name_marga) as fullname,
									myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) as fullname,
							(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
							SUM(e.invoice_value) AS sum_amount,
							f.myamount,
							f.gaaid,
							f.invoice_num,        			
							date(f.duedate) AS duedate,
							f.mydate,
							f.coid,
							(now()-f.duedate) AS up,
							g.ifirm_name,
               				e.gajid
	        			
					" . $sql_from ." 
					". $sql_where ." 
					". $sql_grp_ord
			;
			
			//echo $sql;
			
			$res = &$base->dbQuery($sql);
	    	$reccount = $res->recordCount();
			$no=1;
	    
			/*
					$prevnext = '';
					if ($reccount > $base->kcfg['maxnum']) {
							$navbar = new TeraNavbar($base);
							$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
					$base->kcfg['maxnum']);
							$links = $navbar->getLinks('all', 'on');
							foreach ($links as $link) {
								$prevnext .= $link . '&nbsp;&nbsp;';
							}
					}
					$tpl->assign('PREVNEXT', $prevnext);		
		   */ 
	    
	        	
			$inv="";
			$jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
			$jml  = array(0,0,0,0);
			$ada = true;
			$allgajid = '';
			
			while ($row = $res->fetchRow()) 
			{				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');	
										
				if($up<=0)$up0 = $row['total_bill'];
				elseif($up>0 && $up<16) $up1 = $row['total_bill'];
				elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
				elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
				else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
				$jml[1] += $up1;
				$jml[2] += $up2;
				$jml[3] += $up3;
				$jml[4] += $up4;			        
				$jml[5] += $up0;
				
				$jml2[0] += $row['total_bill'];
				$jml2[1] += $up1;
				$jml2[2] += $up2;
				$jml2[3] += $up3;
				$jml2[4] += $up4;			        
				$jml2[5] += $up0;
				
				$total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
					'VNO'       => $row['kodebill'],//$no,
					'REGPID'    => $row['regpid'],
					'ID'        => $row['bpid'],	                    		                    		                    
					'VPATIENT'  => $row['fullname'],
					'VBILL'     => ($is_excel) ? $row['total_bill'] : Modules::format_money($base, $row['total_bill']),
					'VBILL2'     => $row['total_bill'],
					'VDESC'     => $row['description'],
					'VCOUNT'    => $row['numcount'],
					'CHK_PAID'  => $chk_paid,	                    	
					'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
					'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
					'SID'  	    => MYSID,	                    							
					'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
					'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
					'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
					'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
					'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),	
					'VAMOUNT' 	=> $row['total_bill'],
					'GAJID' 	=> $row['gajid'],
					'GAAID_NO'     => $rs->fields['gaaid'],	    
				));
				$tpl1->parseConcatDynamic('row');     
				
				$allgajid .= $row['gajid'].',';
				   		
				// Gets total bill per page.
				$bill_total_page += $row['total_bill'];		               
				$no++;
				$i++;
			}
			
			//cmb coa doscount
			$rsdiscount = $base->dbquery("SELECT coacode||' - '||coaname, coaid FROM gl_coa WHERE coacode like '5%' ORDER BY coacode");
			$cm_discount = $rsdiscount->getmenu2('coaid_disc['.$rs->fields['gaaid'].']',4907,true,false,0,'class="textbox" style="width:250"');
				
			$tpl->assignDynamic('grp',array(
				'ALLGAJID'		=> $allgajid,
				'CMBCOADISC'	=> $cm_discount,
				'Total' 		=> $base->getLang('Total'),
				'INV_NUM' 		=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
				'FIRM_ID'     	=> $rs->fields['coid'],
				'FIRM'     		=> $rs->fields['ifirm_name'],
				'INV_AMT' 		=> $this->format_money($base,$rs->fields['myamount']),
				'IS_INPATIENT' 	=> $is_inpatient,
				'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
				'SID'  	    	=> MYSID,	                    	
			  	'jml_up0'     	=> ($is_excel)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($is_excel)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($is_excel)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($is_excel)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($is_excel)?$jml[4]:$this->format_money($base,$jml[4]),
                'DISP_CANCEL'   => ($rs->fields['receive_payment'] > 0) ? 'none' : '',
			));							
			//echo $rs->fields['receive_payment'];
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
		}
		$tpl->assign(array(
			'jml20'     	=> ($is_excel)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($is_excel)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($is_excel)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($is_excel)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($is_excel)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($is_excel)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
  }/*}}}*/
		
		
  function sub_ar_company_bill_list_old_yahya(&$base)/*{{{*/
  {    	    		
        //$base->db->debug = true;
	       
	       $is_excel = $this->get_var('is_excel');
	       
	        if ($is_excel == 1)
        	{
	        	header('content-type: application/vnd.ms-excel');
	          header('Content-Disposition: attachment; filename=ar_payment_list.xls');
	        	$tpl =& $base->_get_tpl('ar_company_bill_list_excel.html');
          }
	        else $tpl = &$base->_get_tpl('ar_company_bill_list.html');	       	        
		      
		      $tpl1 = & $tpl->defineDynamicBlock('grp');
	        $tpl2 = & $tpl1->defineDynamicBlock('row');
    		
    		// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
          foreach ($dates as $k=>$v)
          {
            $tpl->Assign($k,$v);
          }
          $is_inpatient = $this->get_var('is_inpatient');
          $tpl->Assign('is_inpatient',$is_inpatient);
          
        	$ifirm_id = $this->get_var('ifirm_id', null);
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		//echo"ifirm id = $ifirm_id";				
        	$is_inpatient = $this->get_var('is_inpatient', 'x');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
        	$is_inpatient_checked_all = $is_inpatient == 'x' ? ' checked' : '';
        	
        	$sd = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $sdate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-01'));
		    $ed = (eregi("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $edate, $regs) ?
		      "{$regs[3]}-{$regs[2]}-{$regs[1]}" : date('Y-m-d'));


        //cash/bank
        $sql = "(SELECT '[ALL]',NULL)
				UNION ALL(
				SELECT coaname,coaid FROM gl_coa WHERE default_account='B_ASSET_ACCT' ORDER BY coaname
				)";
        $rsb = $base->dbquery($sql);
        
		
		    $tpl->assign(array(
		      'sdate' => $sdate,
		      'edate' => $edate,
        	'CBA' => $rsb->getMenu2('coaid', '', false,false, 0, 'class=textbox'),
          'TOT' => 0,
		    ));
        	
        	$sql = "(SELECT '[ALL]',NULL)
					UNION ALL
					(SELECT
						   CASE WHEN a.parent_firm IS NOT NULL
						   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
								ELSE a.ifirm_name
								END AS ifirm_name
								,a.ifirm_id
					FROM   insurance_firm a, firm_type b
					WHERE  a.is_valid = 't'
						   AND b.is_cc = 'f'
						   AND a.ftid = b.ftid
					ORDER BY ifirm_name
					)
			";
			#echo $sql;
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
        	
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,            		
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'LIST_OF_AR'               => $base->getLang('Insurance Company Bill'),
            		'PAYMENT_DATE'              => $base->getLang('Tanggal Tagihan'),
            		'DUE_DATE'                  => $base->getLang('Tanggal Jatuh Tempo'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
	            	'IS_INPATIENT_CHECKED_ALL'    => $is_inpatient_checked_all,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
	            	
	            	'Total'                     => $base->getLang('Total'),
	            	'Sub_Total'                 => $base->getLang('Sub Total'),
	            	
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
      'IFIRM_ID' => $ifirm_id,
        	));
        			
		//$base->db->debug = true;
		//$sql = "SELECT a.gaaid, a.mydate FROM gl_ap_ar a  ";
		// New Query -- Iwenk		

    if ($is_inpatient == 'x')
    {
      $add_pt = '';
    }
    else
    {
      $add_pt = "AND c.is_inpatient = '$is_inpatient'";
    }
		$sql = "SELECT f.invoice_num,f.myamount,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 	DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 								
				AND a.regpid=c.regpid
				AND b.pid=c.pid                                
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        $add_pt
        AND e.bpid=a.bpid
        AND e.gaaid=f.gaaid
        AND f.coid=g.ifirm_id                     
		";
		if($ifirm_id!="")
			//original $sql.=" AND c.ifirm_id=".$ifirm_id;
			//change nirwan agustus 2008 by ar firm_id saja
			$sql.=" AND f.coid=".$ifirm_id;
		
		$sql.=" GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name";   
		
				     	
        	$rs=$base->dbQuery("SELECT * FROM ($sql) a WHERE a.sisa>0 ORDER BY a.ifirm_name");
        	
        	if($rs->EOF){
        		$tpl->assign('PREVNEXT',"");
        		$tpl->assign('grp',"");
        		$tpl->assign('row',"");
        		$tpl->assign(array(
        			'jml20' =>"",
        			'jml21' =>"",
        			'jml22' =>"",
        			'jml23' =>"",
        			'jml24' =>"",
        			'jml25' =>"",
        		));
        	}
        	
    loadclass('dateparse');
    $dp = new dateparse;
		while(!$rs->EOF){	
			echo"<pre>";
			//print_r($rs->fields);			
			echo"</pre>";
		        $sql_from="FROM bill_patient a, person b, regpatient c,
              gl_ar_ap_jo e, gl_ap_ar f, insurance_firm g";
			$sql_where="WHERE 				
					DATE(f.mydate) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
	        AND a.bpid IS NOT NULL
	        AND a.regpid = c.regpid
          $add_pt
	        AND e.bpid=a.bpid
	        AND e.gaaid=f.gaaid
	        AND f.coid=g.ifirm_id
          AND f.mytype=101
          AND round(e.invoice_value - coalesce(e.dp_reversed,0))>0
	        AND f.invoice_num='".$rs->fields['invoice_num']."'
          AND f.gaaid={$rs->fields['gaaid']}
			";
			
			if($ifirm_id!="")
				//original $sql_where.="AND c.ifirm_id=".$ifirm_id;
				//change nirwan agustus 2008 by ar firm_id saja
					$sql.=" AND f.coid=".$ifirm_id;
				
			$sql_grp_ord="GROUP BY a.regpid,a.bpid,a.bill_type||'-'||a.bill_no,fullname,total_bill,f.gaaid,f.invoice_num,f.coid,g.ifirm_name,f.duedate,f.mydate,f.myamount,e.gajid ORDER BY f.coid,f.mydate";
			$sql = "SELECT  a.regpid, 
					a.bpid, a.bill_type||'-'||a.bill_no AS kodebill,
	        			myconcats(b.name_real,b.name_marga) as fullname,
	        			(e.invoice_value-COALESCE(e.dp_reversed,0)) AS total_bill,
	        			SUM(e.invoice_value) AS sum_amount,
	        			f.myamount,
	        			f.gaaid,
	        			f.invoice_num,        			
	        			date(f.duedate) AS duedate,
	        			f.mydate,
	        			f.coid,
	        			(now()-f.duedate) AS up,
	        			g.ifirm_name,
                e.gajid
	        			
				" . $sql_from ." ". $sql_where ." ". $sql_grp_ord
			;
			
			//echo $sql;
			
			$res = &$base->dbQuery($sql);
	    $reccount = $res->recordCount();
			$no=1;
	    
	    /*
	        	$prevnext = '';
	        	if ($reccount > $base->kcfg['maxnum']) {
	            		$navbar = new TeraNavbar($base);
	            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
				$base->kcfg['maxnum']);
	            		$links = $navbar->getLinks('all', 'on');
	            		foreach ($links as $link) {
	                		$prevnext .= $link . '&nbsp;&nbsp;';
	            		}
	        	}
	        	$tpl->assign('PREVNEXT', $prevnext);		
	   */ 
	    
	        	
	    $inv="";
	    $jml[0] = $jml[1] = $jml[2] = $jml[3] = $jml[4] = $jml[5] = 0;
	    $jml  = array(0,0,0,0);
			$ada = true;
			
			while ($row = $res->fetchRow()) {				
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = $row['up']=='00:00:00' ? 0 : trim($row['up'], ' days');							
			        if($up<=0)$up0 = $row['total_bill'];
			        elseif($up>0 && $up<16) $up1 = $row['total_bill'];
			        elseif($up>=16 && $up<31) $up2 = $row['total_bill'];
			        elseif($up>=31 && $up<61) $up3 = $row['total_bill'];
			        else $up4 = $row['total_bill'];
			
				$jml[0] += $row['total_bill'];
			        $jml[1] += $up1;
			        $jml[2] += $up2;
			        $jml[3] += $up3;
			        $jml[4] += $up4;			        
			        $jml[5] += $up0;
			        
			        $jml2[0] += $row['total_bill'];
			        $jml2[1] += $up1;
			        $jml2[2] += $up2;
			        $jml2[3] += $up3;
			        $jml2[4] += $up4;			        
			        $jml2[5] += $up0;
			        
			        $total[0] += $jml[0];
				$total[1] += $jml[1];
				$total[2] += $jml[2];
				$total[3] += $jml[3];
				$total[4] += $jml[4];			
				$total[5] += $jml[5];        			        
				$tpl1->assignDynamic('row', array(
	    										'VNO'       => $row['kodebill'],//$no,
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],	                    		                    		                    
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VBILL'     => ($is_excel) ? $row['total_bill'] : Modules::format_money($base, $row['total_bill']),
													'VBILL2'     => $row['total_bill'],
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],
		                    	'CHK_PAID'  => $chk_paid,	                    	
		                    	'VPAYMENT_DATE'  => $dp->dbtstamp2europedate($row['mydate']),
		                    	'VDUE_DATE'  => $dp->dbtstamp2europedate($row['duedate']),
		                    	'SID'  	    => MYSID,	                    							
		                    	'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
									        'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
									        'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
									        'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
									        'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),	
					                'VAMOUNT' => $row['total_bill'],
					                'GAJID' => $row['gajid'],
	        		));
	        		$tpl1->parseConcatDynamic('row');        		
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];		               
		                $no++;
		                $i++;
			}
			
			$tpl->assignDynamic('grp',array(
				'Total' 	=> $base->getLang('Total'),
				'INV_NUM' 	=> $rs->fields['invoice_num'],
				'GAAID'     	=> $rs->fields['gaaid'],	                    	
	                    	'FIRM_ID'     	=> $rs->fields['coid'],
	                    	'FIRM'     	=> $rs->fields['ifirm_name'],
	                    	'INV_AMT' => $this->format_money($base,$rs->fields['myamount']),
	                    	'IS_INPATIENT' 	=> $is_inpatient,
	                    	'VTOTAL_BAYAR'  => $this->format_money($base,$rs->fields['sum_amount']),
	                    	'SID'  	    	=> MYSID,	                    	
			  'jml_up0'     	=> ($is_excel)?$jml[5]:$this->format_money($base,$jml[5]),        
				'jml_up1'     	=> ($is_excel)?$jml[1]:$this->format_money($base,$jml[1]),
				'jml_up2'     	=> ($is_excel)?$jml[2]:$this->format_money($base,$jml[2]),
				'jml_up3'     	=> ($is_excel)?$jml[3]:$this->format_money($base,$jml[3]),
				'jml_up4'     	=> ($is_excel)?$jml[4]:$this->format_money($base,$jml[4]),
			));							
			
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $rs->moveNext();        	                
    		}
    		$tpl->assign(array(
    			'jml20'     	=> ($is_excel)?$jml2[5]:$this->format_money($base,$jml2[5]), 
			'jml21'     	=> ($is_excel)?$jml2[1]:$this->format_money($base,$jml2[1]),
			'jml22'     	=> ($is_excel)?$jml2[2]:$this->format_money($base,$jml2[2]),
			'jml23'     	=> ($is_excel)?$jml2[3]:$this->format_money($base,$jml2[3]),
			'jml24'     	=> ($is_excel)?$jml2[4]:$this->format_money($base,$jml2[4]),	                    	                    			        
			'totsum'     	=> ($is_excel)?($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4]):$this->format_money($base,($jml2[5]+$jml2[1]+$jml2[2]+$jml2[3]+$jml2[4])),
		));
	    		
        	// Gets total bill for all records.        	
        	/*$sql = 'SELECT SUM(e.invoice_value) AS total,
        			a.regpid, 
				a.bpid, 
        			myconcats(b.name_real,b.name_marga) as fullname,
        			(f.myamount) AS total_bill
        			' . $sql_from .' '. $sql_where .' ' . $sql_grp_ord;
        	#$bill_total = $base->dbQuery($sql);        	

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total->fields['total'])
        	));*/
		$this->tpl =& $tpl;
    	}/*}}}*/
  
  
  //------------------------------------------------------------------------------------------
    /**
     * Show list of companys bill.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
  	 
	    function sub_company_bill_list_old(&$base)/*{{{*/
    {
        	// Debug purpose
        	#$base->kcfg['soft_error'] = true;
        //	$base->db->debug = true;

        	// Prepare template.
        	$tpl =& $base->_get_tpl('keuangan_company_bill_list.html');
        	$tpl->defineDynamicBlock(array(
            		'row',
            		'row_pay',
            		'row_empty',
            		'printout_buttons',
            		'legend_entry'
        	));

        	$legends = array(
            	array(
                	'img'  => 'images/icon/tindakan.gif',
                	'desc' => $base->getLang('Lihat Detail Komponen Biaya'),
            	),
		array(
			'img'  => 'images/icon/documents.gif',
                	'desc' => $base->getLang('Lihat Berkas Tagihan Perawatan'),
            	),
		array(
			'img'  => 'images/print.gif',
                	'desc' => $base->getLang('Lihat Berkas Tagihan'),
            	)
        	);

        	foreach ($legends as $legend) {
            		$tpl->assignDynamic('legend_entry', array(
                		'LEGEND_IMG'  => '<img src="' . $legend['img'] . '" align="absmiddle">',
                		'LEGEND_DESC' => $legend['desc'] . '&nbsp;&nbsp;&nbsp;'
            		));
            		$tpl->parseConcatDynamic('legend_entry');
        	}

        	// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
        	$ifirm_id = $this->get_var('ifirm_id', null);
        	$ifirm_id_s = $this->get_var('ifirm_id_s', null);
        	        	
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		
		$tpl->assign('FIRM_ID', $ifirm_id);
		
        	$is_paid = $this->get_var('is_paid', 'f');
        	$is_paid_checked_t = $is_paid == 't' ? ' checked' : '';
        	$is_paid_checked_f = $is_paid == 'f' ? ' checked' : '';

        	$is_inpatient = $this->get_var('is_inpatient', 't');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
			$is_inpatient_checked_x = $is_inpatient == 'x' ? ' checked' : '';
		
		$description = $this->Q['description'];		
		$gdd = $this->Q['date_due'];
		
		// UPDATE ke table bill_patient dengan mengisi field amount_invoiced sesuai inputan
		// INSERT ke table gl_ap_ar dengan mengisi fields mydate, duedate, mytype=101, myamount, mynote
		// INSERT ke table gl_ar_ap_jo
		if($this->Q['act']=="edit"){
			//$total_inv = $this->Q['total_inv'];
			$firm_id = $this->Q['firm_id'];
			
			foreach($this->Q as $row => $data_item){
				if(substr($row,0,5)=="value"){					
					$key = substr($row,5);
					$nilai = str_replace(".","",$data_item);
					$total_inv += $nilai;
				}
			}
			
			
			/** Invoice Number Naming 
			// Example : 03023/INV/BWCH/Tag/V/2007	
			// 03 	= id from insurance firm 
			// 023 	= counter 
			// INV	= Invoice
			// BWCH	= Hospital Name 'Brawijaya Women and Children Hospital'
			// Tag 	= ??
			// V	= Month now
			// 2007	= Year now						
			*/////////
			$sql = "SELECT count(gaaid) FROM gl_ap_ar WHERE coid=".$firm_id;
			$rs_f = $base->dbGetOne($sql);			
			if($rs_f=="" || $rs_f=="0")
				$counter="001";
			else{
				if($rs_f>=1 && $rs_f<10){					
					$counter=$rs_f+1;					
					$counter2="00".$counter;
				}
				elseif($rs_f>=10 && $rs_f<100){
					$counter=$rs_f+1;					
					$counter2="0".$counter;
				}
				elseif($rs_f>=100){					
					$counter2=$rs_f+1;
				}
			}						
			$inv="INV";						
			$code="RSGK";
			$tag="Tag";
			$mth = date('m');
			switch($mth){
				case 1 : $mth2="I";break;
				case 2 : $mth2="II";break;
				case 3 : $mth2="III";break;
				case 4 : $mth2="IV";break;
				case 5 : $mth2="V";break;
				case 6 : $mth2="VI";break;
				case 7 : $mth2="VII";break;
				case 8 : $mth2="VIII";break;
				case 9 : $mth2="IX";break;
				case 10 : $mth2="X";break;
				case 11 : $mth2="XI";break;
				case 12 : $mth2="XII";break;								
			}
			$yr=date('Y');
			if($firm_id<100)
				$firm_id2="0".$firm_id;
			// so invoice number is :
			$inv_num = $firm_id2."".$counter2."/".$inv."/".$code."/".$tag."/".$mth2."/".$yr;
			
			//$base->db->debug = true;
			// $gdd * jmlh_minggu
			$jml_gdd = $gdd*7;
			
			$sql = "SELECT NEXTVAL('gl_ap_ar_gaaid_seq')";
			$gaaid = $base->dbGetOne($sql);
			
			$record['gaaid']=$gaaid;
			$record['coid']=$firm_id;
			$record['invoice_num']=$inv_num;
			$final_dd = date("Y-m-d", mktime(0,0,0,date('m'),date('d')+$jml_gdd,date('Y')));
			$record['mydate']=date('Y-m-d H:i:s');
			$record['duedate']=$final_dd;
			// mytype harus =101
			$record['mytype']="101";			
			$record['myamount']=$total_inv;
			$record['mynote']=$description;
			$record['create_id']=$_SESSION['userdata']->pid;
			$record['modify_id']=$_SESSION['userdata']->pid;
			$record['create_time']=date('Y-m-d H:i:s');
			
			$sql = "SELECT * FROM gl_ap_ar WHERE 1=2";
			$rs_rec = $base->dbQuery($sql);
			$sql = $base->db->getInsertSql($rs_rec,$record);					
			$excute = $base->dbQuery($sql);
					
			// ENd naming of invoice number
			foreach($this->Q as $row => $data_item){
				if(substr($row,0,5)=="value"){
					
					$key = substr($row,5);
					$nilai = str_replace(".","",$data_item);
									
					$rec_bill['amount_invoiced']=$nilai;
					$rec_bill['modify_id']=$_SESSION['userdata']->pid;
					$rec_bill['modify_time']=date('Y-m-d H:i:s');
					$sql = "SELECT * FROM bill_patient WHERE bpid=".$key;
					$rs_rec_bill = $base->dbQuery($sql);
					$sql = $base->db->getUpdateSql($rs_rec_bill,$rec_bill);
					$excute2 = $base->dbQuery($sql);
					
					$record2['gaaid']=$gaaid;
					$record2['bpid']=$key;
					$record2['mytype']="101";
					$record2['invoice_value']=$nilai;
					$record2['ar_jo_desc']=$description;
					
					$record2['create_id']=$_SESSION['userdata']->pid;
					$record2['modify_id']=$_SESSION['userdata']->pid;
					$record2['create_time']=date('Y-m-d H:i:s');
					
					$sql = "SELECT * FROM gl_ar_ap_jo WHERE 1=2";
					$rs_jo = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs_jo,$record2);
					$excute3 = $base->dbQuery($sql);															
				}				
			}	
			echo"<script language='javascript'>
				function NewWindow(mypage, myname, w, h, scroll) 
				{
					var winl = (screen.width - w) / 2;
					var wint = (screen.height - h) / 2;
					winprops = 'height='+h+',width='+w+',top='+wint+',left='+winl+',scrollbars='+scroll+',resize=no'
					win = window.open(mypage, myname, winprops)
					if (parseInt(navigator.appVersion) >= 4) { win.window.focus(); }
				}</script>
			";
			echo("<script language='javascript'>
				if(confirm('".$base->getLang('Cetak Tagihan ')."??')){
					//alert('Oke boss');					
					NewWindow('?mod=print_invoice_company_bill&cmd=print_invoice_company_bill&".MYSID."&gaaid=".$gaaid."&inv_num=$inv_num&firm_id=$firm_id&is_printed=t&is_inpatient=$is_inpatient','Print_Invoice_Company_Bill',600,800,'yes');
					//return false; 
					window.location.replace('?mod=report_company_bill&cmd=company_bill_list&".MYSID."&d=".$dates['d_s']."&m=".$dates['m_s']."&y=".$dates['y_s']."&d2=".$dates['d_e']."&m2=".$dates['m_e']."&y2=".$dates['y_e']."&ifirm_id=$ifirm_id&is_paid=$is_paid&$is_inpatient=$is_inpatient');
				}</script>
			");					
		}		
		
   // Generate insurance firm combo box.
	
		$sql = "(SELECT '[ALL]',NULL)
					UNION ALL (SELECT 
			CASE WHEN a.parent_firm IS NOT NULL
		 	THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
			ELSE a.ifirm_name
			END AS ifirm_name
			,a.ifirm_id
			FROM   insurance_firm a, firm_type b
			WHERE  a.is_valid = 't' 
			AND b.is_cc = 'f'
			AND a.ftid = b.ftid
			ORDER BY ifirm_name)
		";
		//echo $sql;
        	$res =& $base->dbQuery($sql);
         	$cbo_firm_s = $res->getMenu2('ifirm_id_s', $ifirm_id_s, true,false, 0, 'class=textbox');
        	
        	
      $sql = " SELECT 
			CASE WHEN a.parent_firm IS NOT NULL
		 	THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
			ELSE a.ifirm_name
			END AS ifirm_name
			,a.ifirm_id
			FROM   insurance_firm a, firm_type b
			WHERE  a.is_valid = 't' 
			AND b.is_cc = 'f'
			AND a.ftid = b.ftid
			ORDER BY ifirm_name
		";  	
        	        	
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, true,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
       	
   		
		$due_date[0]="1";
		$due_date[1]="2";
		$due_date[2]="3";
		$due_date[3]="4";
		$dd="<select name=\"date_due\" id=\"date_due\">";
		$i=0;
		for($i==0;$i<=3;$i++){			
			if($due_date[$i]==$gdd)
				$dd.="<option value=\"".$due_date[$i]."\" selected >".$due_date[$i]." week</option>";
			else
				$dd.="<option value=\"".$due_date[$i]."\">".$due_date[$i]." week</option>";
			
			$j++;
		}			
		$dd.="</select>";
		
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,
            		'CDUE_DATE'                 => $dd,
            		'VDUE_DATE'                 => $gdd,
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'CBO_FIRM_S'                  => $cbo_firm_s,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
					'IS_INPATIENT_CHECKED_X'    => $is_inpatient_checked_x,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Semua'=>$base->getlang('Semua'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
        	));

     	if ($this->get_var('doList', null) !== null && !$this->isValidDateRange($dates['start'], $dates['end'])){
			$tpl->assign(array(
		                'row'               => '',
		                'printout_buttons'  => '',
		                'row_pay'           => '',
		                'PREVNEXT'          => '',
		                'VTOTAL_HAL'        => '',
		                'VTOTAL_INV'        => '',
		                'VTOTAL'            => ''
	        	));
	
		        $this->errormsg = ''.$base->getLang('Periode tanggal tidak valid').'';
		        $this->showError($tpl);
		        return;
        	}

	        if ($this->get_var('ifirm_id', null) === null){
			$tpl->assign(array(
		                'row'               => '',
		                'printout_buttons'  => '',
		                'row_pay'           => '',
		                'PREVNEXT'          => '',
		                'VTOTAL_HAL'        => '',
		                'VTOTAL_INV'        => '',
		                'VTOTAL'            => ''
			));

	            	if ($this->get_var('doList', null)  === null) {
	                	$errmsg = '';
	            	} else {
	                	$errmsg = 'Harap pilih nama perusahaan';
	            	}
	
	            	$this->errormsg = $errmsg;
	            	$this->showError($tpl);
	            	return;
		}
	
		// New Query -- Iwenk			
		$sql_from="FROM bill_patient a, person b, regpatient c, insurance_firm d ";
		$sql_where="WHERE DATE(a.bill_date) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
				AND a.regpid=c.regpid
				AND b.pid=c.pid
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        AND c.ifirm_id = d.ifirm_id
       ";
		
		if ($this->get_var('ifirm_id_s', null) <> null) $sql_where .= "AND c.ifirm_id=".$ifirm_id_s . " ";
		
		$sql_where .= ($is_inpatient=='x')?" ":" AND c.is_inpatient = '".$is_inpatient."'";
			
		if ($is_paid=='t'){
			$sql_from.=", gl_ar_ap_jo e";
			$sql_where.=" AND a.bpid=e.bpid";
		}
		if ($is_paid=='f'){
			//$sql_from.=", gl_ar_ap_jo e";
			$sql_where.=" AND a.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e)";
		}
		$sql = "SELECT  a.regpid, a.bpid, c.ifirm_id
      ,c.no_reg,to_char(c.discharge_date,'DD-MM-YYYY') AS tglout, c.pid,a.bill_type,a.bill_no,
        			myconcats(b.name_real,b.name_marga) || '(' || d.ifirm_name || ')' as fullname,
        			(a.total_discount+COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND aa.pay_type=3),0)) AS total_bill
        		
			" . $sql_from ." ". $sql_where 
		;
		
        	if($firm_member != '')  
        		$sql .= " AND c.firm_member=".$firm_member;
        	$sql .= " GROUP BY c.ifirm_id,a.bpid,a.regpid, c.regpid, fullname, total_bill,c.no_reg,tglout, c.pid,a.bill_type,a.bill_no ORDER BY c.ifirm_id,c.regpid";
			
			//echo $sql;
			
        	$res = &$base->dbQuery($sql);
        	$reccount = $res->recordCount();

        	// Build paging if record count greater than maximum record count to
        	// display.
        	$prevnext = '';
       /*
        	if ($reccount > $base->kcfg['maxnum']) {
            		$navbar = new TeraNavbar($base);
            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
			$base->kcfg['maxnum']);
            		$links = $navbar->getLinks('all', 'on');
            		foreach ($links as $link) {
                		$prevnext .= $link . '&nbsp;&nbsp;';
            		}
        	} */
        	$tpl->assign('PREVNEXT', $prevnext);

        	$i = 1;
        	if ($res->EOF) {
            	$tpl->assign(array(
	                'row'               => '',
	                'row_pay'           => '',
	                'printout_buttons'  => ''
            	));
        	} else {
            		$tpl->assign('row_empty', '');
            		//original $num= ((int) $this->Q['row']) * $base->kcfg['maxnum'];
            		
            		$num=  1000;
            		
            		$no = 1;
            		$dateparse = new DateParse;
            		$bill_total_page = 0;
            		$chk_paid = '';            		
            		while ($row = $res->fetchRow()) {
            			
                		if ($is_paid == 'f') {
	        			//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
	            			$chk_paid = sprintf('<td align="center">' . "\n" .
	                                //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
	                                $indent . ' <INPUT TYPE="checkbox" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.','.$i.','.$row['bpid'].')" >' . "\n" .
	                                $indent .'</td>', $row['regpid']);
                		}
                		else{
                			//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
	            			$chk_paid = sprintf('<td align="center">' . "\n" .
	                                //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
	                                $indent . ' <INPUT TYPE="checkbox" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.','.$i.','.$row['bpid'].')" disabled >' . "\n" .
	                                $indent .'</td>', $row['regpid']);
                		}
                		$tpl->assignDynamic('row', array(
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],
		                    	'NO'       =>  $i,
		                    	'VNO'       => $no + $num,
		                    	'VDATE'     => $dateparse->dbtstamp2string($row['input_date']),
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VMRN'  => $row['pid'],
		                    	'VREGNO'  => $row['no_reg'],
		                    	'VCHECKOUT'  => $row['tglout'],
		                    	'VBILLNO'  => $row['bill_type'].'-'.$row['bill_no'],
		                    	'VBILL'     => Modules::format_money($base, $row['total_bill']),
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],						
		                    	'CHK_PAID'  => $chk_paid,
		                    	//add nirwan untuk check kesamaan firm id saat pilih bill (create invoice)
		                    	'VFIRM_ID'  => $row['ifirm_id']
                		));
                		$tpl->parseConcatDynamic('row');
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];
		                $no++;
		                $i++;
            		}
        	}

        	// Gets total bill for all records.
        	$sql = 'SELECT SUM(a.total_discount+COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND aa.pay_type=3),0)) AS total ' . $sql_from .' '. $sql_where ;
        	$bill_total = $base->dbgetOne($sql);
        	#print $sql;

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total)
        	));
        	$this->tpl =& $tpl;
    	}/*}}}*/
    	
		

 //----------------------------------------------------------------------------------  

   function sub_company_bill_list_old2(&$base)/*{{{*/
    {
        	// Debug purpose
        	#$base->kcfg['soft_error'] = true;
        	//$base->db->debug = true;

        	// Prepare template.
        	$tpl =& $base->_get_tpl('keuangan_company_bill_list.html');
        	$tpl->defineDynamicBlock(array(
            		'row',
            		'row_pay',
            		'row_empty',
            		'printout_buttons',
            		'legend_entry'
        	));

        	$legends = array(
            	array(
                	'img'  => 'images/icon/tindakan.gif',
                	'desc' => $base->getLang('Lihat Detail Komponen Biaya'),
            	),
		array(
			'img'  => 'images/icon/documents.gif',
                	'desc' => $base->getLang('Lihat Berkas Tagihan Perawatan'),
            	),
		array(
			'img'  => 'images/print.gif',
                	'desc' => $base->getLang('Lihat Berkas Tagihan'),
            	)
        	);

        	foreach ($legends as $legend) {
            		$tpl->assignDynamic('legend_entry', array(
                		'LEGEND_IMG'  => '<img src="' . $legend['img'] . '" align="absmiddle">',
                		'LEGEND_DESC' => $legend['desc'] . '&nbsp;&nbsp;&nbsp;'
            		));
            		$tpl->parseConcatDynamic('legend_entry');
        	}

        	// Sets checked radio button for "is_paid".
        	$dates = $this->getDateRange();
        	$ifirm_id = $this->get_var('ifirm_id', null);
        	$ifirm_id_s = $this->get_var('ifirm_id_s', null);
        	        	
		if($ifirm_id != ''){
			$rs_info = $base->dbQuery("SELECT ifirm_id,parent_firm,is_penjamin FROM insurance_firm WHERE ifirm_id=".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}		
		
		if($is_penjamin == 'f'){
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}
		
		$tpl->assign('FIRM_ID', $ifirm_id);
		
        	$is_paid = $this->get_var('is_paid', 'f');
        	$is_paid_checked_t = $is_paid == 't' ? ' checked' : '';
        	$is_paid_checked_f = $is_paid == 'f' ? ' checked' : '';

        	$is_inpatient = $this->get_var('is_inpatient', 't');
        	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
        	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
			$is_inpatient_checked_x = $is_inpatient == 'x' ? ' checked' : '';
		
		$description = $this->Q['description'];		
		$gdd = $this->Q['date_due'];
		
		// UPDATE ke table bill_patient dengan mengisi field amount_invoiced sesuai inputan
		// INSERT ke table gl_ap_ar dengan mengisi fields mydate, duedate, mytype=101, myamount, mynote
		// INSERT ke table gl_ar_ap_jo
		if($this->Q['act']=="edit"){
			//$total_inv = $this->Q['total_inv'];
			$firm_id = $this->Q['firm_id'];
			
			foreach($this->Q as $row => $data_item){
				if(substr($row,0,5)=="value"){					
					$key = substr($row,5);
					$nilai = str_replace(".","",$data_item);
					$total_inv += $nilai;
				}
			}
			
			
			/** Invoice Number Naming 
			// Example : 03023/INV/BWCH/Tag/V/2007	
			// 03 	= id from insurance firm 
			// 023 	= counter 
			// INV	= Invoice
			// BWCH	= Hospital Name 'Brawijaya Women and Children Hospital'
			// Tag 	= ??
			// V	= Month now
			// 2007	= Year now						
			*/////////
			
			// ganti counter invoice -- nirwan sep 2008  -- skrg berdasarkan bulan-tahun inisialisasi ke 0 setiap ganti bulan -tahun
			
			//original $sql = "SELECT count(gaaid) FROM gl_ap_ar WHERE coid=".$firm_id;
			
			
			$mth = date('m');
			
			switch($mth)
			{
				case 1 : $mth2="I";break;
				case 2 : $mth2="II";break;
				case 3 : $mth2="III";break;
				case 4 : $mth2="IV";break;
				case 5 : $mth2="V";break;
				case 6 : $mth2="VI";break;
				case 7 : $mth2="VII";break;
				case 8 : $mth2="VIII";break;
				case 9 : $mth2="IX";break;
				case 10 : $mth2="X";break;
				case 11 : $mth2="XI";break;
				case 12 : $mth2="XII";break;								
			}
			
			$yr=date('Y');
			
		    $sql ="SELECT count(gaaid) FROM gl_ap_ar WHERE mytype = 101 and to_char(mydate,'YYYY') = '$yr' and to_char(mydate,'MM') = '$mth'";
			
		  //  echo $sql;
		    
			$rs_f = $base->dbGetOne($sql);		
			
				
			if($rs_f=="" || $rs_f==0)
				$counter2="001";
			else{
				if($rs_f>=1 && $rs_f<10){					
					$counter=$rs_f+1;					
					$counter2="00".$counter;
				}
				elseif($rs_f>=10 && $rs_f<100){
					$counter=$rs_f+1;					
					$counter2="0".$counter;
				}
				elseif($rs_f>=100){					
					$counter2=$rs_f+1;
				}
			}
									
			$inv="INV";						
			$code="";
			$tag="Tag";
						
			/* original invoice number
			if($firm_id<100)
				$firm_id2="0".$firm_id;
			// so invoice number is :
			$inv_num = $firm_id2."".$counter2."/".$inv."/".$code."/".$tag."/".$mth2."/".$yr;
			*/
			
			//ganti format kode invoice
			$inv_num = $counter2."/".$inv."/".$code."/".$tag."/".$mth2."/".$yr;
			
			//$base->db->debug = true;
			// $gdd * jmlh_minggu
			$jml_gdd = $gdd*7;
			
			$sql = "SELECT NEXTVAL('gl_ap_ar_gaaid_seq')";
			$gaaid = $base->dbGetOne($sql);
			
			$record['gaaid']=$gaaid;
			$record['coid']=$firm_id;
			$record['invoice_num']=$inv_num;
			$final_dd = date("Y-m-d", mktime(0,0,0,date('m'),date('d')+$jml_gdd,date('Y')));
			$record['mydate']=date('Y-m-d H:i:s');
			$record['duedate']=$final_dd;
			// mytype harus =101
			$record['mytype']="101";			
			$record['myamount']=$total_inv;
			$record['mynote']=$description;
			$record['create_id']=$_SESSION['userdata']->pid;
			$record['modify_id']=$_SESSION['userdata']->pid;
			$record['create_time']=date('Y-m-d H:i:s');
			
			$sql = "SELECT * FROM gl_ap_ar WHERE 1=2";
			$rs_rec = $base->dbQuery($sql);
			$sql = $base->db->getInsertSql($rs_rec,$record);					
			$excute = $base->dbQuery($sql);
					
			// ENd naming of invoice number
			foreach($this->Q as $row => $data_item){
				if(substr($row,0,5)=="value"){
					
					$key = substr($row,5);
					$nilai = str_replace(".","",$data_item);
									
					$rec_bill['amount_invoiced']=$nilai;
					$rec_bill['modify_id']=$_SESSION['userdata']->pid;
					$rec_bill['modify_time']=date('Y-m-d H:i:s');
					$sql = "SELECT * FROM bill_patient WHERE bpid=".$key;
					$rs_rec_bill = $base->dbQuery($sql);
					$sql = $base->db->getUpdateSql($rs_rec_bill,$rec_bill);
					$excute2 = $base->dbQuery($sql);
					
					$record2['gaaid']=$gaaid;
					$record2['bpid']=$key;
					$record2['mytype']="101";
					$record2['invoice_value']=$nilai;
					$record2['ar_jo_desc']=$description;
					
					$record2['create_id']=$_SESSION['userdata']->pid;
					$record2['modify_id']=$_SESSION['userdata']->pid;
					$record2['create_time']=date('Y-m-d H:i:s');
					
					$sql = "SELECT * FROM gl_ar_ap_jo WHERE 1=2";
					$rs_jo = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs_jo,$record2);
					$excute3 = $base->dbQuery($sql);															
				}				
			}	
			echo"<script language='javascript'>
				function NewWindow(mypage, myname, w, h, scroll) 
				{
					var winl = (screen.width - w) / 2;
					var wint = (screen.height - h) / 2;
					winprops = 'height='+h+',width='+w+',top='+wint+',left='+winl+',scrollbars='+scroll+',resize=no'
					win = window.open(mypage, myname, winprops)
					if (parseInt(navigator.appVersion) >= 4) { win.window.focus(); }
				}</script>
			";
			echo("<script language='javascript'>
				if(confirm('".$base->getLang('Cetak Tagihan ')."??')){
					//alert('Oke boss');					
					NewWindow('?mod=print_invoice_company_bill&cmd=print_invoice_company_bill&".MYSID."&gaaid=".$gaaid."&inv_num=$inv_num&firm_id=$firm_id&is_printed=t&is_inpatient=$is_inpatient','Print_Invoice_Company_Bill',600,800,'yes');
					//return false; 
					window.location.replace('?mod=report_company_bill&cmd=company_bill_list&".MYSID."&d=".$dates['d_s']."&m=".$dates['m_s']."&y=".$dates['y_s']."&d2=".$dates['d_e']."&m2=".$dates['m_e']."&y2=".$dates['y_e']."&ifirm_id=$ifirm_id&is_paid=$is_paid&$is_inpatient=$is_inpatient');
				}</script>
			");					
		}		
		
   // Generate insurance firm combo box.
	
		$sql = "(SELECT '[ALL]',NULL)
					UNION ALL (SELECT 
			CASE WHEN a.parent_firm IS NOT NULL
		 	THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
			ELSE a.ifirm_name
			END AS ifirm_name
			,a.ifirm_id
			FROM   insurance_firm a, firm_type b
			WHERE  a.is_valid = 't' 
			AND b.is_cc = 'f'
			AND a.ftid = b.ftid
			ORDER BY ifirm_name)
		";
		//echo $sql;
        	$res =& $base->dbQuery($sql);
         	$cbo_firm_s = $res->getMenu2('ifirm_id_s', $ifirm_id_s, true,false, 0, 'class=textbox');
        	
        	
      $sql = " SELECT 
			CASE WHEN a.parent_firm IS NOT NULL
		 	THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
			ELSE a.ifirm_name
			END AS ifirm_name
			,a.ifirm_id
			FROM   insurance_firm a, firm_type b
			WHERE  a.is_valid = 't' 
			AND b.is_cc = 'f'
			AND a.ftid = b.ftid
			ORDER BY ifirm_name
		";  	
        	        	
        	$res =& $base->dbQuery($sql);
        	$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, true,false, 0, 'class=textbox');

        	$indent = str_repeat(' ', 4);
        	$col_dibayar = '';
       	
   		
		$due_date[0]="1";
		$due_date[1]="2";
		$due_date[2]="3";
		$due_date[3]="4";
		$dd="<select name=\"date_due\" id=\"date_due\">";
		$i=0;
		for($i==0;$i<=3;$i++){			
			if($due_date[$i]==$gdd)
				$dd.="<option value=\"".$due_date[$i]."\" selected >".$due_date[$i]." week</option>";
			else
				$dd.="<option value=\"".$due_date[$i]."\">".$due_date[$i]." week</option>";
			
			$j++;
		}			
		$dd.="</select>";
		
        	$tpl->assign(array(
            		'ERRMSG'                    => $this->errormsg,
            		'CDUE_DATE'                 => $dd,
            		'VDUE_DATE'                 => $gdd,
            		'SID'                       => MYSID,
            		'PERIODA_TGL'               => $base->getLang('Perioda Tanggal'),
            		'Cetak_Detail'              => $base->getLang('Cetak Detail'),
            		'Detail_Jasa_Dokter'	    => $base->getLang('Detail Jasa Dokter'),
            		'Cetak_Rekap'               => $base->getLang('Cetak Rekap'),
	            	'CBO_DAYS_S'                => DateParse::get_combo_option_date($dates['d_s']),
	            	'CBO_MONTHS_S'              => DateParse::get_combo_option_month_long($dates['m_s']),
	            	'CBO_YEARS_S'               => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
	            	'SAMPAI'                    => $base->getLang('Sampai'),
	            	'CBO_DAYS_E'                => DateParse::get_combo_option_date($dates['d_e']),
	            	'CBO_MONTHS_E'              => DateParse::get_combo_option_month_long($dates['m_e']),
	            	'CBO_YEARS_E'               => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
	            	'NAMA_PERUSAHAAN'           => $base->getLang('Nama Penjamin/Perusahaan'),
	            	'CBO_FIRM'                  => $cbo_firm,
	            	'CBO_FIRM_S'                  => $cbo_firm_s,
	            	'STATUS'                    => $base->getLang('Status'),
	            	'IS_PAID_CHECKED_F'         => $is_paid_checked_f,
	            	'IS_PAID_CHECKED_T'         => $is_paid_checked_t,
	            	'D_S'                       => $dates['d_s'],
	            	'M_S'                       => $dates['m_s'],
	            	'Y_S'                       => $dates['y_s'],
	            	'D_E'                       => $dates['d_e'],
	            	'M_E'                       => $dates['m_e'],
	            	'Y_E'                       => $dates['y_e'],
	            	'D'                         => $dates['d_s'],
	            	'M'                         => $dates['m_s'],
	            	'Y'                         => $dates['y_s'],
	            	'D2'                        => $dates['d_e'],
	            	'M2'                        => $dates['m_e'],
	            	'Y2'                        => $dates['y_e'],
	            	'IS_PAID'                   => $is_paid,
	            	'PASIEN'                    => 'Pasien',
	            	'IS_INPATIENT'              => $is_inpatient,
	            	'IS_INPATIENT_CHECKED_T'    => $is_inpatient_checked_t,
	            	'IS_INPATIENT_CHECKED_F'    => $is_inpatient_checked_f,
					'IS_INPATIENT_CHECKED_X'    => $is_inpatient_checked_x,
	            	'CHK_S'                     => 0,
	            	'CHK_E'                     => 0,
	            	'IFIRM_ID'                  => $ifirm_id,
	            	'NO'                        => $base->getLang('No.'),
	            	'TANGGAL'                   => $base->getLang('Tanggal'),
	            	'NAMA_PASIEN'               => $base->getLang('Nama Pasien'),
	            	'TOTAL_HUTANG'              => $base->getLang('Total Piutang'),
	            	'FUNGSI'                    => $base->getLang('Fungsi'),
	            	'JUMLAH'                    => $base->getLang('Jumlah'),
	            	'PROCESS'                    => $base->getLang('Proses'),
	            	'AND'                    	=> $base->getLang('dan'),
	            	'CREATE_INVOICE'                    => $base->getLang('Buat Tagihan'),
	            	'COL_DIBAYAR'               => $col_dibayar,
	            	'TOTAL_HAL'                 => $base->getLang('Total Piutang Halaman ini'),
	            	'TOTAL'                     => $base->getLang('Total Semua Piutang'),
			'DAFTAR_HUTANG_PERUSAHAAN'	=>$base->getlang('DAFTAR HUTANG PERUSAHAAN'),
			'Invoicing'=>$base->getlang('Dokumen Tagihan'),
			'Invoiced'=>$base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'=>$base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'=>$base->getlang('Rawat Inap'),
			'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
			'Semua'=>$base->getlang('Semua'),
			'Lihat'=>$base->getlang('Lihat'),
			'Tidak_Ada_Data'=>$base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'=> $base->getLang('Keterangan'),
			'VDESCRIPTION'=> $description,
        	));

     	if ($this->get_var('doList', null) !== null && !$this->isValidDateRange($dates['start'], $dates['end'])){
			$tpl->assign(array(
		                'row'               => '',
		                'printout_buttons'  => '',
		                'row_pay'           => '',
		                'PREVNEXT'          => '',
		                'VTOTAL_HAL'        => '',
		                'VTOTAL_INV'        => '',
		                'VTOTAL'            => ''
	        	));
	
		        $this->errormsg = ''.$base->getLang('Periode tanggal tidak valid').'';
		        $this->showError($tpl);
		        return;
        	}

	        if ($this->get_var('ifirm_id', null) === null){
			$tpl->assign(array(
		                'row'               => '',
		                'printout_buttons'  => '',
		                'row_pay'           => '',
		                'PREVNEXT'          => '',
		                'VTOTAL_HAL'        => '',
		                'VTOTAL_INV'        => '',
		                'VTOTAL'            => ''
			));

	            	if ($this->get_var('doList', null)  === null) {
	                	$errmsg = '';
	            	} else {
	                	$errmsg = 'Harap pilih nama perusahaan tujuan invoice';
	            	}
	
	            	$this->errormsg = $errmsg;
	            	$this->showError($tpl);
	            	
	            	/* echo ('<script language="javascript"> alert("Harap pilih guarantor tujuan invoice"); </script>');*/
	            	
	            	
	            	return;
		}
	
		// New Query -- Iwenk			
		$sql_from="FROM bill_patient a, person b, regpatient c, insurance_firm d ";
		$sql_where="WHERE DATE(a.bill_date) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."') 
				AND a.regpid=c.regpid
				AND b.pid=c.pid
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        AND c.ifirm_id = d.ifirm_id
       ";
		
		if ($this->get_var('ifirm_id_s', null) <> null) $sql_where .= "AND c.ifirm_id=".$ifirm_id_s . " ";
		
		$sql_where .= ($is_inpatient=='x')?" ":" AND c.is_inpatient = '".$is_inpatient."'";
			
		if ($is_paid=='t'){
			$sql_from.=", gl_ar_ap_jo e";
			$sql_where.=" AND a.bpid=e.bpid";
		}
		if ($is_paid=='f'){
			//$sql_from.=", gl_ar_ap_jo e";
			$sql_where.=" AND a.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e)";
		}
		$sql = "SELECT  a.regpid, a.bpid, c.ifirm_id
      ,c.no_reg,to_char(c.discharge_date,'DD-MM-YYYY') AS tglout, c.pid,a.bill_type,a.bill_no,
        			myconcats(b.name_real,b.name_marga) || '(' || d.ifirm_name || ')' as fullname,
        			(a.total_discount+COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND aa.pay_type=3),0)) AS total_bill
        		
			" . $sql_from ." ". $sql_where 
		;
		
        	if($firm_member != '')  
        		$sql .= " AND c.firm_member=".$firm_member;
        	$sql .= " GROUP BY c.ifirm_id,a.bpid,a.regpid, c.regpid, fullname, total_bill,c.no_reg,tglout, c.pid,a.bill_type,a.bill_no ORDER BY c.ifirm_id,c.regpid";
			
			//echo $sql;
			
        	$res = &$base->dbQuery($sql);
        	$reccount = $res->recordCount();

        	// Build paging if record count greater than maximum record count to
        	// display.
        	$prevnext = '';
       /*
        	if ($reccount > $base->kcfg['maxnum']) {
            		$navbar = new TeraNavbar($base);
            		$res =& $navbar->execute($sql, $base->kcfg['maxnum'],
			$base->kcfg['maxnum']);
            		$links = $navbar->getLinks('all', 'on');
            		foreach ($links as $link) {
                		$prevnext .= $link . '&nbsp;&nbsp;';
            		}
        	} */
        	$tpl->assign('PREVNEXT', $prevnext);

        	$i = 1;
        	if ($res->EOF) {
            	$tpl->assign(array(
	                'row'               => '',
	                'row_pay'           => '',
	                'printout_buttons'  => ''
            	));
        	} else {
            		$tpl->assign('row_empty', '');
            		//original $num= ((int) $this->Q['row']) * $base->kcfg['maxnum'];
            		
            		$num=  1000;
            		
            		$no = 1;
            		$dateparse = new DateParse;
            		$bill_total_page = 0;
            		$chk_paid = '';            		
            		while ($row = $res->fetchRow()) {
            			
                		if ($is_paid == 'f') {
	        			//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
	            			$chk_paid = sprintf('<td align="center">' . "\n" .
	                                //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
	                                $indent . ' <INPUT TYPE="checkbox" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.','.$i.','.$row['bpid'].')" >' . "\n" .
	                                $indent .'</td>', $row['regpid']);
                		}
                		else{
                			//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
	            			$chk_paid = sprintf('<td align="center">' . "\n" .
	                                //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
	                                $indent . ' <INPUT TYPE="checkbox" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.','.$i.','.$row['bpid'].')" disabled >' . "\n" .
	                                $indent .'</td>', $row['regpid']);
                		}
                		$tpl->assignDynamic('row', array(
		                    	'REGPID'    => $row['regpid'],
		                    	'ID'        => $row['bpid'],
		                    	'NO'       =>  $i,
		                    	'VNO'       => $no + $num,
		                    	'VDATE'     => $dateparse->dbtstamp2string($row['input_date']),
		                    	'VPATIENT'  => $row['fullname'],
		                    	'VMRN'  => $row['pid'],
		                    	'VREGNO'  => $row['no_reg'],
		                    	'VCHECKOUT'  => $row['tglout'],
		                    	'VBILLNO'  => $row['bill_type'].'-'.$row['bill_no'],
		                    	'VBILL'     => Modules::format_money($base, $row['total_bill']),
		                    	'VDESC'     => $row['description'],
		                    	'VCOUNT'    => $row['numcount'],						
		                    	'CHK_PAID'  => $chk_paid,
		                    	//add nirwan untuk check kesamaan firm id saat pilih bill (create invoice)
		                    	'VFIRM_ID'  => $row['ifirm_id']
                		));
                		$tpl->parseConcatDynamic('row');
		                // Gets total bill per page.
		                $bill_total_page += $row['total_bill'];
		                $no++;
		                $i++;
            		}
        	}

        	// Gets total bill for all records.
        	$sql = 'SELECT SUM(a.total_discount+COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND aa.pay_type=3),0)) AS total ' . $sql_from .' '. $sql_where ;
        	$bill_total = $base->dbgetOne($sql);
        	#print $sql;

        	$tpl->assign(array(
            		'CHK_S'      => 1,
            		'CHK_E'      => $i,
            		'VTOTAL_HAL' => Modules::format_money($base, $bill_total_page),
            		'VTOTAL_INV' => $bill_total_page,
            		'VTOTAL'     => Modules::format_money($base, $bill_total)
        	));
        	$this->tpl =& $tpl;
    	}/*}}}*/
 	//----------------------------------------------------------------------------------

    function sub_company_bill_list (&$base) /*{{{*/
   	{
    	//Debug purpose
    	#$base->kcfg['soft_error'] = true; pjs

    	//Prepare template.
    	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    	$is_excel = $this->get_var('is_excel');
        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");

    	if ($is_excel == 1) {
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=company_debt_list.xls');

        	$tpl =& $base->_get_tpl('keuangan_company_bill_list_excel.html');
		} elseif ($is_excel == 2)
        	$tpl =& $base->_get_tpl('keuangan_company_bill_list_excel.html');
		else
			$tpl =& $base->_get_tpl('keuangan_company_bill_list.html');

    	$tpl->defineDynamicBlock(array(
    		'row',
    		'row_pay',
    		'row_empty',
    		'printout_buttons',
    		'legend_entry'
    	));

    	$legends = array(
        	array(
            	'img'  => 'images/icon/tindakan.gif',
            	'desc' => $base->getLang('Lihat Detail Komponen Biaya'),
        	),

			array(
				'img'  => 'images/icon/documents.gif',
                'desc' => $base->getLang('Lihat Berkas Tagihan Perawatan'),
            ),

			array(
				'img'  => 'images/print.gif',
	            'desc' => $base->getLang('Lihat Berkas Tagihan'),
	        )
	    );

		if ($is_excel < 1) {
        	foreach ($legends as $legend) {
        		$tpl->assignDynamic('legend_entry', array(
            		'LEGEND_IMG'  => '<img src="' . $legend['img'] . '" align="absmiddle">',
            		'LEGEND_DESC' => $legend['desc'] . '&nbsp;&nbsp;&nbsp;'
        		));

        		$tpl->parseConcatDynamic('legend_entry');
        	}
		}

    	// Sets checked radio button for "is_paid". nominal_bill
    	$dates = $this->getDateRange();
    	$ifirm_id = $this->get_var('ifirm_id', null);
		$ifirm_id_s = $this->get_var('ifirm_id_s', null);
		// start hendri 10-05-2018
		// if($ifirm_id == null) {
		// 	$ifirm_id = $this->get_var('ifirm_id2', null);
		// }
		// if($ifirm_id_s == null) {
		// 	$ifirm_id_s = $this->get_var('ifirm_id_s2', null);
		// }

		// $penjamin = $this->get_var('penjamin', null);
		// if($penjamin == 'asuransi') {
		// 	$checked_asuransi = 'checked';
		// } else if($penjamin == 'perusahaan') {
		// 	$checked_perusahaan = 'checked';
		// }
		// end hendri 10-05-2018
	$statusf = $this->get_var('statusf');

		if ($ifirm_id != '') {
			$rs_info = $base->dbQuery("SELECT ifirm_id, parent_firm, is_penjamin FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
			$is_penjamin = $rs_info->fields['is_penjamin'];
		}

		if ($is_penjamin == 'f') {
			$ifirm_id = $rs_info->fields['parent_firm'];
			$firm_member = $rs_info->fields['ifirm_id'];
		}

		$tpl->assign('FIRM_ID', $ifirm_id);

	    $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);
	    if (!in_array($ifirm_id, $arr_ifirm_jaspel_bpjs))
	    	$tpl->assign('VREADB', 'readonly="readonly"');

    	$is_paid = $this->get_var('is_paid', 'f');
    	$is_paid_checked_t = $is_paid == 't' ? ' checked' : '';
    	$is_paid_checked_f = $is_paid == 'f' ? ' checked' : '';
    	$is_paid_checked_y = $is_paid == 'y' ? ' checked' : '';

    	$is_inpatient = $this->get_var('is_inpatient', 't');
    	$is_inpatient_checked_t = $is_inpatient == 't' ? ' checked' : '';
    	$is_inpatient_checked_f = $is_inpatient == 'f' ? ' checked' : '';
		$is_inpatient_checked_x = $is_inpatient == 'x' ? ' checked' : '';

		$description = $this->get_var('description');
		$gdd = $this->get_var('date_due');

		//cek dokument hanya update status di bill_patient saja
		if ($this->get_var('act') == "edit" && $this->get_var('cek_document') == 'yes' && $this->get_var('is_draft') != 'yes') {
			$base->db->beginTrans();
			$nominal_bill = $this->get_var('nominal_bill');
			$excute = true;
			foreach ($nominal_bill as $id=> $value)
			{
				$firm_id = $this->get_var('firm_id');
				/*$rec_bill = array();
				$rec_bill['check_ar']='t';
				$rec_bill['id_doc']=$_SESSION['userdata']->pid;
				$rec_bill['date_doc']='now()';
				$sql = "SELECT * FROM bill_patient WHERE bpid=".$id;*/

				/**
				* @Author : Rahmat :D
				* NOTE : PENTING GUYS !!!
				* Di RS Roemani ada fitur COB sama Cek Document
				* Jadi ketika cek dokument, Jika Double penjamin maka ceknya bukan ke bill_patient tapi bill_patient_payment
				**/

				// Cek Penjamin Tamabahan / Utama
				$bpayid = $base->dbGetOne("SELECT bpayid FROM bill_patient_payment WHERE bpid = $id AND ifirm_id = ".$firm_id);

				$rec_bill = array();
				$rec_bill['check_ar']	= 't';
				$rec_bill['id_doc']		= $_SESSION['userdata']->pid;
				$rec_bill['date_doc']	= 'now()';

				if ($bpayid)
					$sql = "SELECT * FROM bill_patient_payment WHERE bpayid = ".$bpayid;
				else
					$sql = "SELECT * FROM bill_patient WHERE bpid = ".$id;

				$rs_rec_bill = $base->dbQuery($sql);
				$sql = $base->db->getUpdateSQL($rs_rec_bill, $rec_bill);

				if ($excute)
					$excute = $base->dbQuery($sql);
			}

			if ($base->db->debug) {
				$base->db->RollbackTrans();
				die("DEBUGCX");
			}

			if ($excute) {
				$base->db->CommitTrans();
				echo '<script>
							alert("Proses Sukses !");
							window.location.replace("?mod=report_company_bill&cmd=company_bill_list");
						</script>';
			} else {
				$base->db->RollbackTrans();
				echo '<script>
							alert("Proses GAGAL !");
							window.location.replace("?mod=report_company_bill&cmd=company_bill_list");
						</script>';
			}
		}

		// save draft hanya update status sama amount di bill_patient saja
		if ($this->get_var('act') == "edit" && $this->get_var('cek_document') != 'yes' && $this->get_var('is_draft') == 'yes') {
			$base->db->beginTrans();
			$nominal_bill = $this->get_var('nominal_bill');
			$excute = true;

			foreach ($nominal_bill as $id => $value) {
				$firm_id = $this->get_var('firm_id');

				/**
					* @Author : Rahmat <rahmat.hidayat@terakorp.com> [sat Feb 03 10:10:15 WIT 2017]
					* NOTE : PENTING GUYS !!!
					* Di RSDH ada fitur COB sama Save Draft
					* Jadi ketika save draft : 
					*	1. Jika penjamin utama, update ke tabel bill_patient.
					*	2. Jika penjamin tambahan, update ke tabel bill_patient_payment.
				**/

				$rec_bill = array();
    			$rec_bill['is_draft']		= 't';
                $rec_bill['draft_id']		= $_SESSION['userdata']->pid;
                $rec_bill['draft_time']   	= 'NOW()';
                $rec_bill['draft_amount']	= $this->get_var('bpjs_amount'.$id);

				// Cek Penjamin Utama / Tambahan
				$cek_firm = $base->dbGetOne("SELECT b.ifirm_id FROM bill_patient a, regpatient b WHERE b.regpid = a.regpid AND a.bpid = $id AND b.ifirm_id = ".$firm_id);
				if ($cek_firm) // Penjamin utama
                    $sql = "SELECT * FROM bill_patient WHERE bpid = ".$id;
                else // Penjamin tambahan
                	$sql = "SELECT * FROM bill_patient_payment WHERE bpid = $id AND ifirm_id = ".$firm_id;

	            $rs_rec_bill = $base->dbQuery($sql);
	            $sql = $base->db->getUpdateSQL($rs_rec_bill, $rec_bill);

	            if ($excute)
	            	$excute = $base->dbQuery($sql);
			}

			if ($base->db->debug) {
				$base->db->RollbackTrans();
				die("DEBUG RHd");
			}

			if ($excute) {
				$base->db->CommitTrans();
				echo '<script>
							alert("Proses Sukses !");
							window.location.replace("?mod=report_company_bill&cmd=company_bill_list");
						</script>';
			} else {
				$base->db->RollbackTrans();
				echo '<script>
							alert("Proses GAGAL !");
							window.location.replace("?mod=report_company_bill&cmd=company_bill_list");
						</script>';
			}
		}

		// UPDATE ke table bill_patient dengan mengisi field amount_invoiced sesuai inputan
		// INSERT ke table gl_ap_ar dengan mengisi fields mydate, duedate, mytype=101, myamount, mynote
		// INSERT ke table gl_ar_ap_jo
		if ($this->get_var('act') == "edit" && $this->get_var('cek_document') != 'yes' && $this->get_var('is_draft') != 'yes') {
			$firm_id = $this->get_var('firm_id');

			$nominal_bill = $this->get_var('nominal_bill');
			$total_diskon = $total_inv = 0;
			$jenis_diskon = $this->get_var('jenis_diskon', '1');
			foreach ($nominal_bill as $id => $value) {
				$value = str_replace('.', '', $value);
				$total_inv += $value;
				$total_diskon += $this->get_var('diskon_amount'.$id);
				$bpid .= $id.",";
			}

			$total_amoun = $total_inv;
			$total_bpjs = $total_inv - ($total_diskon);
			$total_inv = $total_inv - $total_diskon;
			$bpid = rtrim($bpid, ', ');

			/** Invoice Number Naming 
			// Example : 03023/INV/BWCH/Tag/V/2007	
			// 03 	= id from insurance firm 
			// 023 	= counter 
			// INV	= Invoice
			// BWCH	= Hospital Name 'Brawijaya Women and Children Hospital'
			// Tag 	= ??
			// V	= Month now
			// 2007	= Year now						
			*/////////

			// ganti counter invoice -- nirwan sep 2008  -- skrg berdasarkan bulan-tahun inisialisasi ke 0 setiap ganti bulan -tahun			
			//original $sql = "SELECT count(gaaid) FROM gl_ap_ar WHERE coid=".$firm_id;
			#if($_SESSION['userdata']->pid=='1') var_dump($total_diskon);

			$mth = date('m');
			switch ($mth) {
				case 1 : $mth2 = "I"; break;
				case 2 : $mth2 = "II"; break;
				case 3 : $mth2 = "III"; break;
				case 4 : $mth2 = "IV"; break;
				case 5 : $mth2 = "V"; break;
				case 6 : $mth2 = "VI"; break;
				case 7 : $mth2 = "VII"; break;
				case 8 : $mth2 = "VIII"; break;
				case 9 : $mth2 = "IX"; break;
				case 10 : $mth2 = "X"; break;
				case 11 : $mth2 = "XI"; break;
				case 12 : $mth2 = "XII"; break;
			}

			$base->db->BeginTrans();
			$yr = date('Y');
      		$base->dbQuery("SELECT * FROM gl_ap_ar WHERE mytype = 101 AND TO_CHAR(mydate, 'YYYY') = '$yr' AND TO_CHAR(mydate, 'MM') = '".str_pad($mth, 2, 0, STR_PAD_LEFT)."' FOR UPDATE");
		    $sql ="SELECT MAX(TO_NUMBER(substring(invoice_num, 1, 3), '999999')) FROM gl_ap_ar WHERE mytype = 101 AND TO_CHAR(mydate, 'YYYY') = '$yr' AND TO_CHAR(mydate, 'MM') = '".str_pad($mth, 2, 0, STR_PAD_LEFT)."'";
			$rs_f = $base->dbGetOne($sql);

			$counter2 = str_pad((intval($rs_f) + 1), 3, 0, STR_PAD_LEFT);
			$invv = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'config_nomor_inv'");

			//ganti format kode invoice
			$inv_num = $counter2."/".$invv."/".$mth2."/".$yr;

			// $gdd * jmlh_minggu
			$sql_check = $base->dbGetOne("SELECT DISTINCT 'ada' FROM gl_ap_ar a, gl_ar_ap_jo b WHERE a.gaaid = b.gaaid AND bpid IN ($bpid) AND a.coid = ".$firm_id);

			if ($sql_check == 'ada')
				die("<script>alert('Pasien Sudah Pernah Di create payment');window.location.replace('?mod=report_company_bill&cmd=company_bill_list&".MYSID."&d=".$dates['d_s']."&m=".$dates['m_s']."&y=".$dates['y_s']."&d2=".$dates['d_e']."&m2=".$dates['m_e']."&y2=".$dates['y_e']."&ifirm_id=$ifirm_id&is_paid=$is_paid&$is_inpatient=$is_inpatient');</script>");

			//$jml_gdd = $gdd*7;
			$jml_gdd = $gdd;
			$final_dd = date("Y-m-d", mktime(0, 0, 0, date('m'), date('d') + $jml_gdd, date('Y')));
			$coid = $firm_id;

			$sql = "SELECT NEXTVAL('gl_ap_ar_gaaid_seq')";
			$gaaid = $base->dbGetOne($sql);

			$record['gaaid']			= $gaaid;
			$record['coid']				= $firm_id;
			$record['invoice_num']		= $inv_num;
			$record['mydate']			= date('Y-m-d H:i:s');
			$record['duedate']			= $final_dd;
			// mytype harus =101
			$record['mytype']			= "101";

			$record['myamount'] 		= (in_array($firm_id, $arr_ifirm_jaspel_bpjs)) ? $total_bpjs : $total_inv;
			$record['mynote']			= $description;
			$record['create_id']		= $_SESSION['userdata']->pid;
			$record['modify_id']		= $_SESSION['userdata']->pid;
			$record['create_time']		= date('Y-m-d H:i:s');
			$record['jenis_diskon']		= $jenis_diskon;
			$record['discount_amount']	= $total_diskon;

			$sql = "SELECT * FROM gl_ap_ar WHERE 1 = 2";
			$rs_rec = $base->dbQuery($sql);
			$sql = $base->db->getInsertSQL($rs_rec, $record);
			$excute = $base->dbQuery($sql);

			if (in_array($coid, $arr_ifirm_jaspel_bpjs)) {
				$coaid_piutang_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_piutang_bpjs'");

				if ($ifirm_bpjs != $coid)
					$coaid_piutang_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_piutang_kps'");

				if ($coaid_piutang_baru == '')
					die("<script language='javascript'>
							alert('COA PIUTANG BPJS / KPS Belum DI SETTING, Silahkan cek Control Panel!!!');
							window.location.replace('?mod=report_company_bill&cmd=company_bill_list')
						</script>");

				$coaid_bpjs_selisih = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_selisih_bpjs'");
				$coaid_selisih_bpjs_minus = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_selisih_bpjs_minus'");

				if ($ifirm_bpjs != $coid) {
					$coaid_bpjs_selisih = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_selisih_kps'");
					$coaid_selisih_bpjs_minus = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_selisih_kps_minus'");
				}

				if ($coaid_bpjs_selisih == '' || $coaid_selisih_bpjs_minus == '')
					die("<script language='javascript'>
							alert('COA SELISIH BPJS / KPS Belum DI SETTING, Silahkan cek Control Panel!!!');
							window.location.replace('?mod=report_company_bill&cmd=company_bill_list')
						</script>");

				if ($excute)
					$excute = $base->dbQuery("INSERT INTO gl_trans (gttid, trans_date, reff_id, description, create_id, modify_id, create_time, modify_time)
											VALUES (75, 'NOW()', ".$gaaid.", 'SELISIH PIUTANG JAMINAN BPJS ".$description." INV:".$inv_num."', ".$_SESSION['userdata']->pid.",
												".$_SESSION['userdata']->pid.", 'NOW()', 'NOW()')");
			} else {
				if ($total_diskon > 0) {
					if ($excute)
						$excute = $base->dbQuery("INSERT INTO gl_trans (gttid, trans_date, reff_id, description, create_id, modify_id, create_time, modify_time)
												VALUES (75, 'NOW()', ".$gaaid.", 'DISKON AR ".$description." INV:".$inv_num."', ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.",
												'NOW()', 'NOW()')");
				}
			}

			$coaid_piutang = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'C_RECEIVABLE_ACCT_COMPANY'");
			$coaid_diskon = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DISCOUNT_GUARANTOR'");
			$pid = $_SESSION['userdata']->pid;
			// ENd naming of invoice number

			foreach ($nominal_bill as $id => $value)
			{
				$value = str_replace('.', '', $value);

				$rec_bill = array();
				$rec_bill['amount_invoiced']	= $value;
				$rec_bill['modify_id']			= $_SESSION['userdata']->pid;
				$rec_bill['modify_time']		= date('Y-m-d H:i:s');

				$cek_firm = $base->dbGetOne("SELECT b.ifirm_id FROM bill_patient a, regpatient b WHERE b.regpid = a.regpid AND a.bpid = $id AND b.ifirm_id = ".$coid);
				if ($cek_firm)
					$sql = "SELECT * FROM bill_patient WHERE bpid = ".$id;
				else
					$sql = "SELECT * FROM bill_patient_payment WHERE bpid = $id AND ifirm_id = ".$coid;

				$rs_rec_bill = $base->dbQuery($sql);
				$sql = $base->db->getUpdateSQL($rs_rec_bill, $rec_bill);

				if ($excute)
					$excute = $base->dbQuery($sql);

				$record2 = array();
				$record2['gaaid']			= $gaaid;
				$record2['bpid']			= $id;
				$record2['mytype']			= "101";
				$record2['invoice_value']	= $value;
				$record2['ar_jo_desc']		= $description;
				$record2['create_id']		= $pid;
				$record2['modify_id']		= $pid;
				$record2['create_time']		= date('Y-m-d H:i:s');
				$record2['diskon_amount'] 	= $this->get_var('diskon_amount'.$id, 0);
				$record2['diskon_persen'] 	= $this->get_var('diskon_persen'.$id, 0);
				$record2['no_sep']		= ($firm_id != $ifirm_bpjs) ? NULL : $base->dbGetOne("SELECT no_sep FROM regpatient WHERE regpid = ".$this->get_var('regpidx'.$id));

				$sql = "SELECT * FROM gl_ar_ap_jo WHERE 1 = 2";
				$rs_jo = $base->dbQuery($sql);
				$sql = $base->db->getInsertSQL($rs_jo, $record2);

				if ($excute)
					$excute = $base->dbQuery($sql);

				$diskon_bpjs    = $this->get_var('diskon_amount'.$id, 0);
				$nominal_bpjs   = $this->get_var('bpjs_amount'.$id, 0);
				$piutang_pasien = $value;
				$regpidx        = $this->get_var('regpidx'.$id);

				if (in_array($coid, $arr_ifirm_jaspel_bpjs)) { // COID BPJS
					if ($excute)// pebalik piutang penjamin
						$excute = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
												VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', ".$coaid_piutang.", 0, ".abs($piutang_pasien).", '".$description." INV: ".$inv_num."',
													CURRVAL('gl_ar_ap_jo_gajid_seq'), $pid, $pid, 'NOW()', 'NOW()', $regpidx)");

					if ($this->get_var('diskon_amount'.$id, 0) > 0) {
						$coaid_diskon_baru = $coaid_selisih_bpjs_minus;

						if ($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
													VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', $coaid_piutang_baru, ".$nominal_bpjs.", 0, '".$description." INV: ".$inv_num."',
														CURRVAL('gl_ar_ap_jo_gajid_seq'), ".$pid.", ".$pid.", 'NOW()', 'NOW()', $regpidx)");

						if ($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
											 		VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', $coaid_diskon_baru, ".abs($diskon_bpjs).", 0, '".$description." INV: ".$inv_num."',
											 			CURRVAL('gl_ar_ap_jo_gajid_seq'), $pid, $pid, 'NOW()', 'NOW()', $regpidx)");

					} else {
						$coaid_diskon_baru = $coaid_bpjs_selisih;

						if ($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
													VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', $coaid_piutang_baru, ".$nominal_bpjs.", 0, '".$description." INV: ".$inv_num."',
													CURRVAL('gl_ar_ap_jo_gajid_seq'), ".$pid.", ".$pid.", 'NOW()', 'NOW()', $regpidx)");

						if($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail(gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
											 		VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', $coaid_diskon_baru, 0, '".($diskon_bpjs * -1)."', '".$description." INV: ".$inv_num."',
											 			CURRVAL('gl_ar_ap_jo_gajid_seq'), $pid, $pid, 'NOW()', 'NOW()', $regpidx)");
					}
				} else {
					if ($this->get_var('diskon_amount'.$id, 0) > 0) {
						if ($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
													VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', $coaid_diskon, ".$this->get_var('diskon_amount'.$id, 0).", 0, '".$description." INV: ".$inv_num."',
														CURRVAL('gl_ar_ap_jo_gajid_seq'), ".$pid.", ".$pid.", 'NOW()', 'NOW()', $regpidx)");

						if ($excute)
							$excute = $base->dbQuery("INSERT INTO gl_transdetail(gltid, gttid, trans_date, coaid, debet, credit, detailnote, reff_id, create_id, modify_id, create_time, modify_time, regpid)
													VALUES (CURRVAL('gl_trans_gltid_seq'), 75, 'NOW()', ".$coaid_piutang.", 0, ".$this->get_var('diskon_amount'.$id, 0).", '".$description." INV: ".$inv_num."',
														CURRVAL('gl_ar_ap_jo_gajid_seq'), $pid, $pid, 'NOW()', 'NOW()', $regpidx)");
					}
				}
			}

			if ($excute AND (in_array($coid, $arr_ifirm_jaspel_bpjs)))
				$excute = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = CURRVAL('gl_trans_gltid_seq')");

			if ($base->db->debug) {
				$base->db->RollbackTrans();
				die("DEBUGCX");
			}

			if ($excute) {
                $base->db->CommitTrans();
                echo"<script language='javascript'>
	    				function NewWindow (mypage, myname, w, h, scroll) {
	    					var winl = (screen.width - w) / 2;
	    					var wint = (screen.height - h) / 2;
	    					winprops = 'height='+h+',width='+w+',top='+wint+',left='+winl+',scrollbars='+scroll+',resize=no'
	    					win = window.open(mypage, myname, winprops)
	    					if (parseInt(navigator.appVersion) >= 4) { win.window.focus(); }
    					}
    				</script>";

    			echo("<script language='javascript'>
    					if (confirm('".$base->getLang('Cetak Tagihan ')."??')) {
	    					//alert('Oke boss');					
	    					//NewWindow('?mod=print_invoice_company_bill&cmd=print_invoice_company_bill&".MYSID."&gaaid=".$gaaid."&inv_num=$inv_num&firm_id=$firm_id&is_printed=t&is_inpatient=$is_inpatient','Print_Invoice_Company_Bill',600,800,'yes');
	    					NewWindow('printnew.php?mod=print_invoice_company_bill&cmd=print_invoice_tanda_terima&".MYSID."&gaaid=".$gaaid."&inv_num=$inv_num&firm_id=$firm_id&is_printed=t&is_inpatient=$is_inpatient','Print_Invoice_Company_Bill',600,800,'yes');
	    					//return false;
	    					window.location.replace('?mod=report_company_bill&cmd=company_bill_list&".MYSID."&d=".$dates['d_s']."&m=".$dates['m_s']."&y=".$dates['y_s']."&d2=".$dates['d_e']."&m2=".$dates['m_e']."&y2=".$dates['y_e']."&ifirm_id=$ifirm_id&is_paid=$is_paid&$is_inpatient=$is_inpatient');
    					}
    				</script>");
			} else {
				$base->db->RollbackTrans();
				echo '<script>
							alert("Proses GAGAL !");
							window.location.replace("?mod=report_company_bill&cmd=company_bill_list");
						</script>';
			}
		}

		// start hendri 10-05-2018
		// Generate insurance firm combo box.
		// if($penjamin == 'asuransi') {
		// 	$ifirm_id_asuransi = $ifirm_id;
		// 	$ifirm_id_asuransi_s = $ifirm_id;
		// 	$ifirm_id_perusahaan = '';
		// 	$ifirm_id_perusahaan_s = '';
		// } else if($penjamin == 'perusahaan') {
		// 	$ifirm_id_perusahaan = $ifirm_id;
		// 	$ifirm_id_perusahaan_s = $ifirm_id;
		// 	$ifirm_id_asuransi = '';
		// 	$ifirm_id_asuransi_s = '';
		// }
		$sql = "SELECT CASE WHEN a.parent_firm IS NOT NULL THEN
						(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.parent_firm) || ' / ' || a.ifirm_name
					ELSE
						a.ifirm_name
					END AS ifirm_name, a.ifirm_id
				FROM insurance_firm a, firm_type b
				WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.ftid = b.ftid
				ORDER BY ifirm_name";
        $res =& $base->dbQuery($sql);
		$cbo_firm_s = $res->getMenu2('ifirm_id_s', $ifirm_id_s, true, false, 0, 'class=textbox id="combobox" onchange="ganti_invoice(true)"');

      	$sql = "SELECT CASE WHEN a.parent_firm IS NOT NULL THEN
      					(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.parent_firm) || ' / ' || a.ifirm_name
					ELSE
						a.ifirm_name
					END AS ifirm_name, a.ifirm_id
				FROM insurance_firm a, firm_type b
				WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.ftid = b.ftid
				ORDER BY ifirm_name";
		$res =& $base->dbQuery($sql);
		$cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');

		// $sql2 = "SELECT CASE WHEN a.parent_firm IS NOT NULL THEN
		// 				(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.parent_firm) || ' / ' || a.ifirm_name
		// 			ELSE
		// 				a.ifirm_name
		// 			END AS ifirm_name, a.ifirm_id
		// 		FROM insurance_firm a, firm_type b
		// 		WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.ftid = b.ftid AND a.fgid IN (1)
		// 		ORDER BY ifirm_name";
        // $res2 =& $base->dbQuery($sql2);
		// $cbo_firm_s2 = $res2->getMenu2('ifirm_id_s2', $ifirm_id_perusahaan_s, true, false, 0, 'class=textbox id="combobox2" onchange="ganti_invoice2(true)"');

		// $sql2 = "SELECT CASE WHEN a.parent_firm IS NOT NULL THEN
      	// 				(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id = a.parent_firm) || ' / ' || a.ifirm_name
		// 			ELSE
		// 				a.ifirm_name
		// 			END AS ifirm_name, a.ifirm_id
		// 		FROM insurance_firm a, firm_type b
		// 		WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.ftid = b.ftid AND a.fgid IN (1)
		// 		ORDER BY ifirm_name";
		// $res2 =& $base->dbQuery($sql2);
		// $cbo_firm2 = $res2->getMenu2('ifirm_id2', $ifirm_id_perusahaan, true, false, 0, 'class="textbox" id="ifirm_id2"');
		// end hendri 10-05-2018

		$indent = str_repeat(' ', 4);
		$col_dibayar = '';

		$due_date[0] = "7";
		$due_date[1] = "14";
		$due_date[2] = "21";
		$due_date[3] = "30";
		$due_date[4] = "45";
		$due_date[5] = "60";

		$dd = "<select name=\"date_due\" id=\"date_due\">";
		$i = 0;
		for ($i == 0; $i <= 4; $i++) {
			if ($due_date[$i] == $gdd)
				$dd .= "<option value=\"".$due_date[$i]."\" selected >".$due_date[$i]." Hari</option>";
			else
				$dd .= "<option value=\"".$due_date[$i]."\">".$due_date[$i]." Hari</option>";

			$j++;
		}

		$dd .= "</select>";

		if (in_array($ifirm_id, $arr_ifirm_jaspel_bpjs)) {
            $vtpiutang      = "TOTAL BILLING";
            $hiding         = 'none';
            $hidi2          =  '';
            $diskonn        = 'SELISIH BPJS';
        } else {
            $vtpiutang      = $base->getLang('Total Piutang');
            $hiding         = '';
            $hidi2          = 'none';
            $diskonn        = 'DISKON';
        }

	$sqlse = "SELECT 'FINAL' AS status, 't' AS statusf UNION ALL
        		SELECT 'BELUM FINAL' AS status,'f' AS statusf";
		$rsse = $base->dbQuery($sqlse);
		$cmbse = $rsse->getMenu2('statusf', $statusf, true, false, 0, ' class="textbox" id="statusf"');

        $tpl->assign(array(
            'DISKONN'                   		=> $diskonn,
            'HIDING'                    		=> $hiding,
            'HIDI2'                     		=> $hidi2,
            'HIDIDRAFT'							=> (in_array($ifirm_id, $arr_ifirm_jaspel_bpjs) && $is_paid == 'f') ? '' : 'none',
    		'ERRMSG'                    		=> $this->errormsg,
    		'CDUE_DATE'                 		=> $dd,
    		'VDUE_DATE'                 		=> $gdd,
    		'SID'                       		=> MYSID,
    		'PERIODA_TGL'               		=> $base->getLang('Perioda Tanggal'),
    		'Cetak_Detail'              		=> $base->getLang('Cetak Detail'),
    		'Detail_Jasa_Dokter'	    		=> $base->getLang('Detail Jasa Dokter'),
    		'Cetak_Rekap'              		 	=> $base->getLang('Cetak Rekap'),
        	'CBO_DAYS_S'                		=> DateParse::get_combo_option_date($dates['d_s']),
        	'CBO_MONTHS_S'              		=> DateParse::get_combo_option_month_long($dates['m_s']),
        	'CBO_YEARS_S'               		=> DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
        	'SAMPAI'                    		=> $base->getLang('Sampai'),
        	'CBO_DAYS_E'                		=> DateParse::get_combo_option_date($dates['d_e']),
        	'CBO_MONTHS_E'              		=> DateParse::get_combo_option_month_long($dates['m_e']),
        	'CBO_YEARS_E'               		=> DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
        	'NAMA_PERUSAHAAN'           		=> $base->getLang('Nama Penjamin/Perusahaan'),
        	'CBO_FIRM'                 		 	=> $cbo_firm,
			'CBO_FIRM_S'                		=> $cbo_firm_s,
			// start hendri 10-05-2018
			// 'CBO_FIRM2'                 		=> $cbo_firm2,
			// 'CBO_FIRM_S2'                		=> $cbo_firm_s2,
			// 'PENJAMIN'							=> $penjamin,
			// 'CHECKED_ASURANSI'					=> $checked_asuransi,
			// 'CHECKED_PERUSAHAAN'				=> $checked_perusahaan,
			// end hendri 10-05-2018
        	'STATUS'                    		=> $base->getLang('Status'),
        	'IS_PAID_CHECKED_F'         		=> $is_paid_checked_f,
        	'IS_PAID_CHECKED_T'         		=> $is_paid_checked_t,
            'PAID_SEL1'                 		=> ($is_paid == 'f') ? 'selected="selected"': '',
            'PAID_SEL2'                 		=> ($is_paid == 't') ? 'selected="selected"': '',
            'PAID_SEL3'							=> ($is_paid == 'y') ? 'selected="selected"': '',
        	'D_S'                       		=> $dates['d_s'],
        	'M_S'                       		=> $dates['m_s'],
        	'Y_S'                       		=> $dates['y_s'],
        	'D_E'                       		=> $dates['d_e'],
        	'M_E'                       		=> $dates['m_e'],
        	'Y_E'                       		=> $dates['y_e'],
        	'D'                         		=> $dates['d_s'],
        	'M'                         		=> $dates['m_s'],
        	'Y'                         		=> $dates['y_s'],
        	'D2'                        		=> $dates['d_e'],
        	'M2'                        		=> $dates['m_e'],
        	'Y2'                        		=> $dates['y_e'],
        	'IS_PAID'                   		=> $is_paid,
        	'PASIEN'                    		=> 'Pasien',
        	'IS_INPATIENT'              		=> $is_inpatient,
        	'IS_INPATIENT_CHECKED_T'    		=> $is_inpatient_checked_t,
        	'IS_INPATIENT_CHECKED_F'    		=> $is_inpatient_checked_f,
			'IS_INPATIENT_CHECKED_X'    		=> $is_inpatient_checked_x,
            'SEL1'                      		=> ($is_inpatient == 'x') ? 'selected="selected"': '',
            'SEL2'                      		=> ($is_inpatient == 't') ? 'selected="selected"': '',
            'SEL3'                      		=> ($is_inpatient == 'f') ? 'selected="selected"': '',
        	'CHK_S'                     		=> 0,
        	'CHK_E'                     		=> 0,
        	'IFIRM_ID'                  		=> $ifirm_id,
	        'ifirm_id_s'		    			=> $ifirm_id_s,
        	'NO'                        		=> $base->getLang('No.'),
        	'TANGGAL'                   		=> $base->getLang('Tanggal'),
        	'NAMA_PASIEN'               		=> $base->getLang('Nama Pasien'),
        	'TOTAL_HUTANG'              		=> $vtpiutang,
        	'FUNGSI'                    		=> $base->getLang('Fungsi'),
        	'JUMLAH'                    		=> $base->getLang('Jumlah'),
        	'PROCESS'                   		=> $base->getLang('Proses'),
        	'AND'                    			=> ($this->get_var('is_paid') == 'y' ) ? '' : $base->getLang('dan'),
        	'CREATE_INVOICE'                    => ($this->get_var('is_paid') == 'y' ) ? $base->getLang('Cek Document') : $base->getLang('Buat Tagihan'),
        	'COL_DIBAYAR'               		=> $col_dibayar,
        	'TOTAL_HAL'                 		=> $base->getLang('Total Piutang Halaman ini'),
        	'TOTAL'                     		=> $base->getLang('Total Semua Piutang'),
			'DAFTAR_HUTANG_PERUSAHAAN'			=> $base->getlang('Pembuatan Tagihan Piutang Penjamin'),
			'Invoicing'							=> $base->getlang('Dokumen Tagihan'),
			'Invoiced'							=> $base->getlang('Sudah dibuat Tagihan'),
			'Not_Invoiced'						=> $base->getlang('Belum dibuat Tagihan'),
			'Rawat_Inap'						=> $base->getlang('Rawat Inap'),
			'Rawat_Jalan'						=> $base->getlang('Rawat Jalan'),
			'Semua'								=> $base->getlang('Semua'),
			'Lihat'								=> $base->getlang('View'),
			'Tidak_Ada_Data'					=> $base->getlang('Tidak ada data'),
			'Lihat_Berkas_Tagihan_Perawatan'	=> $base->getLang('Lihat Berkas Tagihan Perawatan'),
			'Lihat_Berkas_Tagihan'				=> $base->getLang('Lihat Berkas Tagihan'),
			'Lihat_Detail_Komponen_Biaya'		=> $base->getLang('Lihat Detail Komponen Biaya'),
			'Description'						=> $base->getLang('Keterangan'),
			'VDESCRIPTION'						=> $description,
			'CekRegWarn'						=> $base->getLang('Pilih dulu pasiennya'),
            'DEF_DISC'      					=> '',
		'STATUSF'							=> $cmbse,
        ));

     	if ($this->get_var('doList', null) !== null && !$this->isValidDateRange($dates['start'], $dates['end'])) {
			$tpl->assign(array(
                'row'               => '',
                'printout_buttons'	=> '',
				'none'				=> 'none',
                'row_pay'           => '',
                'PREVNEXT'          => '',
                'VTOTAL_HAL'        => '',
                'VTOTAL_INV'        => '',
                'VTOTAL'            => ''
        	));

	        $this->errormsg = ''.$base->getLang('Periode tanggal tidak valid').'';
	        $this->showError($tpl);
	        return;
    	}

		if ($this->get_var('ifirm_id', null) === null) {
			$tpl->assign(array(
                'row'               => '',
                'printout_buttons'  => '',
				'none'				=> 'none',
                'row_pay'           => '',
                'PREVNEXT'          => '',
                'VTOTAL_HAL'        => '',
                'VTOTAL_INV'        => '',
                'VTOTAL'            => ''
			));

        	if ($this->get_var('doList', null)  === null)
            	$errmsg = '';
        	else
            	$errmsg = 'Harap pilih nama perusahaan tujuan invoice';

        	$this->errormsg = $errmsg;
        	$this->showError($tpl);
        	return;
		}

		// New Query -- Iwenk
		$sql_from = "FROM bill_patient a, person b, regpatient c, insurance_firm d";
		$sql_where = "WHERE DATE(c.reg_date) BETWEEN DATE('".$dates['start']."') AND DATE('".$dates['end']."')
						AND a.regpid = c.regpid
						AND b.pid = c.pid
	        			AND a.bpid IS NOT NULL
	        			AND a.regpid = c.regpid
						AND a.is_final = 't'
        				AND (CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN c.ifirm_id ELSE ".$ifirm_id_s." END) = d.ifirm_id
						AND c.is_discharged = true ";

		if ($this->get_var('ifirm_id_s', null) <> null) 
			$sql_where .= "AND (c.ifirm_id = ".$ifirm_id_s . " OR a.bpid IN (SELECT x.bpid FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.ifirm_id = ".$ifirm_id_s."))";

		$sql_where .= ($is_inpatient == 'x') ? " ": " AND c.is_inpatient = '".$is_inpatient."'";

		if ($is_paid == 't') {
			$sql_from .= ", gl_ar_ap_jo e, gl_ap_ar f";
			$sql_where .= " AND a.bpid = e.bpid AND e.gaaid = f.gaaid AND f.coid = ".$ifirm_id_s;
			$add_fields = " , e.diskon_persen, e.diskon_amount";
		}

		if ($is_paid == 'f') {
			$sql_where .=" AND a.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e, gl_ap_ar f WHERE e.gaaid = f.gaaid AND f.coid = ".$ifirm_id_s.")
							AND (CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN COALESCE(a.check_ar, 'f') ELSE COALESCE((SELECT z.check_ar FROM bill_patient_payment z WHERE z.bpid = a.bpid AND z.ifirm_id = ".$ifirm_id_s."), 'f') END) = 't'";
		}

		if ($is_paid == 'y') {
			$sql_where .=" AND a.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e , gl_ap_ar f WHERE e.gaaid = f.gaaid AND f.coid = ".$ifirm_id_s.")
							AND (CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN COALESCE(a.check_ar, 'f') ELSE COALESCE((SELECT z.check_ar FROM bill_patient_payment z WHERE z.bpid = a.bpid AND z.ifirm_id = ".$ifirm_id_s."), 'f') END) = 'f'";
		}

		if ($statusf == 't')
			$sql_where .= " AND c.regpid IN (SELECT regpid FROM history_cbg WHERE finalisasi = 't')";
		elseif ($statusf == 'f')
			$sql_where .= " AND c.regpid IN (SELECT regpid FROM history_cbg WHERE COALESCE(finalisasi, 'f') = 'f')";	

		$sql = "SELECT  a.regpid, a.bpid, (CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN c.ifirm_id ELSE ".$ifirm_id_s." END) AS ifirm_id,
						TO_CHAR(c.reg_date, 'DD-MM-YYYY') AS tgl_masuk, c.no_reg, TO_CHAR(c.discharge_date, 'DD-MM-YYYY') AS tglout, c.pid,a.bill_type, a.bill_no,
					--myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) || '(' || d.ifirm_name || ')' as fullname,
					(CASE WHEN c.ifirm_id = 6954 THEN 
				    	myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) || '(' || d.ifirm_name || ', ' || c.nopeg || ')'
				    WHEN c.ifirm_id = $ifirm_bpjs THEN 
				    	myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) || '(' || d.ifirm_name || ', NO SEP : ' || c.no_sep || ')'
				    ELSE
						myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END,c.nama_bebas) || '(' || d.ifirm_name || ')'
				    END) AS fullname,
					((CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN a.total_discount ELSE 0 END) +
						COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid = a.bpid AND aa.pay_type = 3 AND COALESCE(aa.ifirm_id, c.ifirm_id) = ".$ifirm_id_s."), 0)
						-COALESCE((SELECT SUM(aaa.debet) FROM cashbank_inoutdetail aaa, cashbank_inout bbb WHERE aaa.cbiid = bbb.cbiid AND bbb.cbitype = 5 AND bbb.ref_id = a.bpid), 0)
					) AS total_bill, d.default_discount $add_fields
					". $sql_from ."
					". $sql_where;

		if ($firm_member != '')
			$sql .= " AND c.firm_member = ".$firm_member;

		$sql .= " GROUP BY c.current_bed_nr, c.current_dept_nr, c.firm_member, (CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN c.ifirm_id ELSE ".$ifirm_id_s." END),
					c.ifirm_id, a.bpid, a.regpid, c.regpid, fullname, total_bill, c.no_reg,tglout, c.pid, a.bill_type, a.bill_no, d.default_discount $add_fields
				---HAVING total_bill <> 0
				HAVING ((CASE WHEN c.ifirm_id = ".$ifirm_id_s." THEN a.total_discount ELSE 0 END) +
						COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid = a.bpid AND aa.pay_type = 3 AND COALESCE(aa.ifirm_id, c.ifirm_id) = ".$ifirm_id_s."), 0)
						-COALESCE((SELECT SUM(aaa.debet) FROM cashbank_inoutdetail aaa, cashbank_inout bbb WHERE aaa.cbiid = bbb.cbiid AND bbb.cbitype = 5 AND bbb.ref_id = a.bpid), 0)
					) <> 0
				ORDER BY tgl_masuk, tglout, c.ifirm_id, c.regpid";
        $res = &$base->dbQuery($sql);
        $reccount = $res->recordCount();


        echo  "<pre>".$sql."</pre>";

        // Build paging if record count greater than maximum record count to
        // display.
        $prevnext = '';
    	$tpl->assign('PREVNEXT', $prevnext);

      	$regpid_arr = array();
        $default_discount = $res->fields['default_discount'];
    	$i = 1;
    	if ($res->EOF) {
        	$tpl->assign(array(
                'row'               => '',
                'row_pay'           => '',
                'printout_buttons'  => '',
				'none'				=> 'none'
        	));
    	} else {
    		$tpl->assign('row_empty', '');
    		//original $num= ((int) $this->Q['row']) * $base->kcfg['maxnum'];
    		//$num=  1000;

    		$no = 1;
    		$dateparse = new DateParse;
    		$bill_total_page = 0;
    		$bill_cbg_page = 0;
    		$chk_paid = '';
    		while ($row = $res->fetchRow()) {
        		if ($is_paid == 'f') {
    				//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
        			$chk_paid = sprintf('<td align="center" class="fungsi">' . "\n" .
                    //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
                    $indent . ' <INPUT TYPE="checkbox" class="cek_bpid" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.','.$i.','.$row['bpid'].')" >' . "\n" .
                    $indent .'</td>', $row['bpid']);
					$hide = '';

					if (in_array($row['ifirm_id'], $arr_ifirm_jaspel_bpjs)) {
						$cek_firm = $base->dbGetOne("SELECT b.ifirm_id FROM bill_patient a, regpatient b WHERE b.regpid = a.regpid AND a.bpid = ".$row['bpid']." AND b.ifirm_id = ".$row['ifirm_id']);
						if ($cek_firm)
							$sqlid = "SELECT COALESCE(a.is_draft, 'f') AS is_draft, ROUND(COALESCE(a.draft_amount, 0)) AS draft_amount
									FROM bill_patient a, regpatient b
									WHERE b.regpid = a.regpid AND a.bpid = ".$row['bpid']." AND b.ifirm_id = ".$row['ifirm_id'];
						else
							$sqlid = "SELECT COALESCE(is_draft, 'f') AS is_draft, ROUND(COALESCE(draft_amount, 0)) AS draft_amount
									FROM bill_patient_payment
									WHERE bpid = ".$row['bpid']." AND ifirm_id = ".$row['ifirm_id'];

						$rsid = $base->dbQuery($sqlid);

						if ($rsid->fields['is_draft'] == 't')
							$tarif_cbg = $rsid->fields['draft_amount'];
						else 
							$tarif_cbg = ($row['ifirm_id'] == $ifirm_bpjs) ? $base->dbGetOne("SELECT ROUND(tarif_cbg) FROM history_cbg WHERE regpid = ".$row['regpid']) : 0;
					} else
						$tarif_cbg = 0;
				} else {
        			//<INPUT TYPE="checkbox" NAME="" id="cek{ID}" onclick="javascript:checkAction({NO},{ID})" {DISABLE}>
        			$chk_paid = sprintf('<td align="center" class="fungsi">' . "\n" .
                    //$indent . '  <input type="checkbox" name="regpid[' . $i . ']" value="%d">' . "\n" .
                    $indent . ' <INPUT TYPE="checkbox" class="cek_bpid" NAME="regpid[' . $i . ']" value="%d" id="cek'.$row['bpid'].'" OnClick="javascript:checkAction('.$ifirm_id.', '.$i.', '.$row['bpid'].')" disabled >' . "\n" .
                    $indent .'</td>', $row['bpid']);
					$hide = 'style=display:none'; 

					$tarif_cbg = $base->dbGetOne("SELECT COALESCE(COALESCE(a.invoice_value, 0) - COALESCE(a.diskon_amount, 0), 0) FROM gl_ar_ap_jo a, gl_ap_ar b WHERE b.gaaid = a.gaaid AND a.bpid = ".$row['bpid']." AND b.coid = ".$row['ifirm_id']);
				}

				$selisih_bpjs = $row['total_bill'] - $tarif_cbg;

        		$tpl->assignDynamic('row', array(
                	'REGPID'    			=> $row['regpid'],
                	'ID'        			=> $row['bpid'],
                	'NO'       				=> $i,
                	'VNO'       			=> $no + $num,
                	'VDATE'     			=> $dateparse->dbtstamp2string($row['input_date']),
                	'VPATIENT'  			=> $row['fullname'],
                	'VMRN'  				=> $this->get_medical_record_id($row['pid']),
                	'VREGNO'  				=> $row['no_reg'],
                	'VASURANSI_PERUSAHAAN'	=> $row['firm_member'] == '' ? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$row['firm_member']),
                	'VCHECKOUT'  			=> $row['tglout'],
                	'VCHECKIN'  			=> $row['tgl_masuk'],
                	'VBILLNO'  				=> $row['bill_type'].'-'.$row['bill_no'],
                	'VBILL'     			=> ($is_excel == 1) ? $row['total_bill'] : $this->format_money($base, $row['total_bill']),
                    'VTAGIHAN'  			=> $row['total_bill'] * 1,
                	'VDESC'     			=> $row['description'],
                	'VCOUNT'    			=> $row['numcount'],
                    'TINACB