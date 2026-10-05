<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: 07 17 2012
*/
loadClass('dateparse');
class report_ar extends Keuangan
{
	var $modname = 'Report AR';
	function report_ar(&$base,$submenu="")/*{{{*/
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

	function sub_rep_blm_proses_inv($base)/*{{{*/
	{
		//if($this->S['userdata']->pid==1)$base->db->debug = true;
		$tpl = $base->_get_tpl('laporan_blm_proses_inv.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$mydate1 = $this->get_var('mydate1',date("d-m-Y"));
		$mydate2 = $this->get_var('mydate2',date("d-m-Y"));
    	$coaid = $this->get_var('coaid');

	    $sql_combo_coa_piutang = "SELECT * FROM (
	                              SELECT b.coacode || ' - ' || b.coaname as coaname, b.coaid FROM gl_coa b WHERE b.default_account='C_RECEIVABLE_ACCT_COMPANY'
	                              UNION ALL
	                              SELECT b.coacode || ' - ' || b.coaname, b.coaid FROM insurance_firm a, gl_coa b WHERE a.coaid_ar = b.coaid AND a.ftid NOT IN (7,8) GROUP BY b.coacode || ' - ' || b.coaname, b.coaid
	                                            ) x GROUP BY x.coaname, x.coaid";
	    $rs_combo_coa_piutang = $base->dbquery($sql_combo_coa_piutang);
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Laporan Piutang Pasien Instansi Belum Proses Invoice'),
			'VMYDATE1'			=> $mydate1,
			'VMYDATE2'			=> $mydate2,
			'CMBPERUSHAAN'		=> $cmbcomp,
      		'combo_coa_piutang' => $rs_combo_coa_piutang->getMenu2('coaid', $coaid, false, false, 0, 'id="coaid"'),
			'SID'				=> MYSID,
		));
		
		//if($ifirm_id!='')
		if($this->get_var("btncari") != '')
		{
			$addSql = ($ifirm_id !='' ) ? "AND a.ifirm_id = ".$ifirm_id : "";
			//$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
      		$coa_ar = $coaid;
			
			$mydatex1 = explode('-',$mydate1);
			$mydatex2 = explode('-',$mydate2);
			
			$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
			$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];

			if($ftid != '')
			{
				$add_sql = " AND (select ftid from insurance_firm where ifirm_id = b.ifirm_id) = '".$ftid."'";
			}
						
			$sql = "SELECT COALESCE(x.ifirm_id,b.ifirm_id) as ifirm_id,
						    z.regpid as myregpid,             
							z.bill_date  as mybill_date, 
							z.bill_type as mybill_type, 
							z.bill_no  as mybill_no,
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN b.ins_pay_type = 1 THEN 
							    	--(CASE WHEN aa.coaid = (SELECT x.coaid FROM gl_coa x WHERE x.default_account='C_RECEIVABLE_ACCT') AND aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) 
										(CASE WHEN aa.coaid = ".$coa_ar." AND aa.gttid IN (4,22,23,15) THEN aa.debet - aa.credit ELSE 0 END)
                  				ELSE  
                        			(CASE WHEN aa.coaid = ".$coa_ar." AND aa.gttid IN (4,22,23,75) THEN aa.debet - aa.credit ELSE 0 END) 
                      		END) as tot_tagihan,							
          					SUM(CASE WHEN aa.coaid <> ".$coa_ar." AND aa.gttid_type = 1 AND aa.gttid = 15 THEN aa.debet - aa.credit ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.coaid = ".$coa_ar." AND aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,   
							(now()-z.bill_date) as up
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid IN (21,75) THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date, b.other_id, b.coaid, b.gttid_type
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid IN (21,75)
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid IN (21,75) THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE (DATE(aa.trans_date) <= '".$mydatesql2."') AND z.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e) 
          			".$add_sql."
					GROUP BY myregpid, mybill_date,COALESCE(x.ifirm_id,b.ifirm_id), mybill_type, mybill_no
					ORDER BY COALESCE(x.ifirm_id,b.ifirm_id) ,mybill_date";

			$sql = "SELECT a.ifirm_id, a.myregpid, a.mybill_date, a.mybill_type, a.mybill_no, (a.tot_tagihan - a.byr_pasien) as tot_tagihan, b.pid,-- c.name_real
							(CASE WHEN b.pid = 0  THEN b.nama_bebas ELSE c.name_real END) as name_real 
					FROM ($sql) a
						 LEFT JOIN regpatient b ON a.myregpid = b.regpid
						 LEFT JOIN person c ON b.pid = c.pid
					WHERE 1=1 ".$addSql." AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					ORDER BY ifirm_id,a.mybill_date";			
			//echo '<pre>'.$sql.'</pre>';			
			$rs = $base->dbquery($sql);
			
			$i = 1;	$subtotal = 0; $total = 0;
			if($rs->EOF)
			{
				$tpl->assign('row','<tr><td colspan="5" align="center">-</td></tr>');
			}
			
			while(!$rs->EOF)
			{	
				if ($ifirmid != $rs->fields['ifirm_id']) 
				{
					if($i > 1) $txtsubtotal = '<tr><td colspan="5"><b>'.$base->getLang('Sub Total').'</b></td><td align="right">'.$this->format_money($base,$subtotal).'</td></tr>';
					$subtotal = 0;

					$ifirmid = $rs->fields['ifirm_id'];
					if ($ifirmid != NULL) {
						$ifirm_name= $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id = $ifirmid");
					} else {
						$ifirm_name = $base->getLang("Perusahaan lain-lain / Credit Note");
					}
					$perusahaan = "<tr><td colspan='15'><b> $ifirm_name </b></td></tr>";					
				} 
				else 
				{
					$perusahaan = "";
					$txtsubtotal = '';
				}
								
				$tpl->assignDynamic('row',array(
					'VNO'				=> $i++,
					'VTGL_BILL'			=> $dp->dbtstamp2stringlong($rs->fields['mybill_date']),
					'VAGE'				=> $up,
					'VNOBILL'			=> $rs->fields['mybill_type'].'-'.$rs->fields['mybill_no'],
					'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
					'VNAMA_PASIEN'		=> $rs->fields['name_real'],
					'VJUMLAH_TAGIHAN'	=> $this->format_money($base,$rs->fields['tot_tagihan']),
					'VPERUSAHAAN'		=> $perusahaan,
					'SUBTOTAL'			=> $txtsubtotal,
					'none'				=> '',
				));

				$subtotal += $rs->fields['tot_tagihan'];
				$total += $rs->fields['tot_tagihan'];

				$tpl->parseConcatDynamic('row');
				$rs->movenext();
			}

			$txtsubtotal = '<tr><td colspan="5"><b>'.$base->getLang('Sub Total').'</b></td><td align="right">'.$this->format_money($base,$subtotal).'</td></tr>';
			$tpl->assignDynamic('row',array(
				'SUBTOTAL'		=> $txtsubtotal,
				'none'				=> 'none',
			));

			$tpl->parseConcatDynamic('row');
		}
		else
		{
			$tpl->assign('row','<tr><td colspan="5" align="center">CARI DATA</td></tr>');
		}

		$tpl->assign(array(			
			'total'     	=> $this->format_money($base,$total),
		));
		
	    $this->tpl = $tpl;
	}/*}}}*/
	
    function sub_rep_blm_proses_inv_old($base)/*{{{*/
	{
	    $tpl = $base->_get_tpl('rep_blm_proses_inv.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,'');
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_blm_proses_inv_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    function _rep_blm_proses_inv_grid($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_blm_proses_inv'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND b.ifirm_id = ".$ifirm_id : "";
		$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
		
		$mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        // AND b.coaid = ".$coa_ar."
		//query utama
   	    $sql = "SELECT b.ifirm_id,
        			    z.regpid as myregpid,             
        				z.bill_date  as mybill_date, 
        				z.bill_type as mybill_type, 
        				z.bill_no  as mybill_no,
        				sum(aa.debet - aa.credit) as saldo,
        				SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
        				SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
        				SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,   
        				(now()-z.bill_date) as up,
                        to_char(z.bill_date, 'YYYY-MM-DD') AS tglout 
				FROM (SELECT b.regpid, (CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
							 a.gttid, b.debet, b.credit,a.trans_date
					  FROM gl_trans a JOIN gl_transdetail b ON a.gltid = b.gltid
					  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
					  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
					  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
					  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															     WHEN aa.gttid = 15 THEN x.bpid
															     WHEN aa.gttid = 21 THEN y.bpid END)
				      LEFT JOIN regpatient b ON z.regpid = b.regpid                      
				 WHERE (DATE(aa.trans_date) BETWEEN '".$mydatesql1."' AND '".$mydatesql2."' ) 
                   AND z.bpid NOT IN (SELECT e.bpid FROM gl_ar_ap_jo e) 
				 GROUP BY myregpid, mybill_date,b.ifirm_id, mybill_type, mybill_no
				 ORDER BY ifirm_id,mybill_date";
			
		$sql = "SELECT a.*, b.no_reg, b.pid, (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real --c.name_real
                FROM ($sql) a
				LEFT JOIN regpatient b ON a.myregpid = b.regpid
				LEFT JOIN person c ON b.pid = c.pid
				WHERE 1=1 ".$addSql." 
                  AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
				ORDER BY ifirm_id,a.mybill_date";

		//echo '<pre>'.$sql.'</pre>';

		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
				$sisa = $rs->fields['tot_tagihan'] - $rs->fields['byr_pasien'] - $rs->fields['byr_penjamin'];
                //$sisa = $rs->fields['saldo'];
				$saldo_akhir += $sisa;
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
				
				if($up<=0)$up0 = $sisa;
				elseif($up>0 && $up<16) $up1 = $sisa;
				elseif($up>=16 && $up<31) $up2 = $sisa;
				elseif($up>=31 && $up<61) $up3 = $sisa;
				else $up4 = $sisa;
			
				
				$jml[0] += $sisa;
				$jml[1] += $up1;
				$jml[2] += $up2;
				$jml[3] += $up3;
				$jml[4] += $up4;			        
				$jml[5] += $up0;
				
				$jml2[0] += $sisa;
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
				
                if ($ifirmid != $rs->fields['ifirm_id']) {
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid  = $rs->fields['ifirm_id'];    
					if ($ifirmid != NULL) {
						$ifirm_name= $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id = $ifirmid");
					} else {
						$ifirm_name = $base->getLang("Perusahaan lain-lain / Credit Note");
					}
					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='7'><b>$ifirm_name</b></td></tr>";
                    if($nx!=1){
                        $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                                    <tr><td colspan='7' style='height:5px' ></td></tr>";
                        $vjml_sub = 0;
                    }
                    $nx++;
				}else {
					$perusahaan = "";
                    $sbtotal = "";
				}
                
                if ($ifirmidtgl != $rs->fields['ifirm_id'].$rs->fields['tglout']) {
                    $ifirmidtgl = $rs->fields['ifirm_id'].$rs->fields['tglout'];
                    $tgl_lama   = $tglnya;
                    $tglnya     = $rs->fields['tglout'];
                    if($ny==1){
                        $sbtotal_tgl = "";
                    }else{
                        $sbtotal_tgl = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total ".substr($dp->dbtstamp2stringlong($tgl_lama),0,-3)." :</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                                        <tr><td colspan='7' style='height:5px' ></td></tr>";
                        $vjml_sub_tgl = 0;
                    }
                }else{
                    $sbtotal_tgl = "";
                }
                $ny++;
                
                if (intval($rs->fields['tot_tagihan'])==0)
                {
                  //echo "<h1>ASDASD</h1>";print_r($rs->fields);exit;
                }
								
				$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
				'VTGL_BILL'			=> substr($dp->dbtstamp2stringlong($rs->fields['mybill_date']),0,-3),
				'VAGE'				=> $up,
				'VNOBILL'			=> $rs->fields['mybill_type'].'-'.$rs->fields['mybill_no'],
				'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'		=> $rs->fields['name_real'],
                'VNOREG'            => $rs->fields['no_reg'],
				'VJUMLAH_TAGIHAN'	=> $this->format_money($base,$sisa),//$rs->fields['tot_tagihan']),
				'VSISA_PASIEN'		=> $this->format_money($base,$rs->fields['byr_pasien']),
				'VSISA_PERUSAHAAN'	=> $this->format_money($base,$rs->fields['byr_penjamin']),
				'VSALDO'			=> $this->format_money($base,$sisa),
                'VSBTOTAL'          => $sbtotal,
				'VPERUSAHAAN'		=> $perusahaan,
                'VSBTOTAL_TGL'      => $sbtotal_tgl,
				'up0'     	        => $this->format_money($base,$up0),
				'up1'     	        => $this->format_money($base,$up1),
				'up2'     	        => $this->format_money($base,$up2),
				'up3'     	        => $this->format_money($base,$up3),
				'up4'           	=> $this->format_money($base,$up4),
				));
				$tpl->parseConcatDynamic('row');
                $vjml_sub_tgl += $sisa;
				$vjml_sub += $sisa;
				$rs->movenext();
			}
            $sbtotal_l  = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total ".substr($dp->dbtstamp2stringlong($tglnya),0,-3)." :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                           <tr><td colspan='7' style='height:5px' ></td></tr>";
            $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $ifirm_name :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                           <tr><td colspan='7' style='height:5px' ></td></tr>";
            $tpl->assign('VSBTOTAL_L',$sbtotal_l);
		}
		$print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_prn'){
            $tpl->assign('VTOTALL', $this->format_money($base,$saldo_akhir));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_blm_proses_inv","cmd=rep_blm_proses_inv_prn",$_SERVER['REQUEST_URI'])));
		$tpl->assign('XLSLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_blm_proses_inv","cmd=rep_blm_proses_inv_prn",str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI']."&xls=t"))));
        }
        
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        =>  $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_blm_proses_inv_prn($base)/*{{{*/
	{
		$this->_rep_blm_proses_inv_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_blm_prs_inv.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
	}

	function sub_rep_proses_inv($base)/*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('is_excel') == 't';
		$is_rekap = $this->get_var('is_rekap') == 't';
		$tpl = $base->_get_tpl('rep_proses_inv.html');
		$dp = new dateparse;
		
		$mydate1 = $this->get_var('mydate1',date("d-m-Y"));
		$mydate2 = $this->get_var('mydate2',date("d-m-Y"));
    		$coaid = $this->get_var('coaid');

	    $sql_combo_coa_piutang = "SELECT * FROM (
	                              SELECT b.coacode || ' - ' || b.coaname as coaname, b.coaid FROM gl_coa b WHERE b.default_account='C_RECEIVABLE_ACCT_COMPANY'
	                              UNION ALL
	                              SELECT b.coacode || ' - ' || b.coaname, b.coaid FROM insurance_firm a, gl_coa b WHERE a.coaid_ar = b.coaid AND a.ftid NOT IN (7,8) GROUP BY b.coacode || ' - ' || b.coaname, b.coaid
	                                            ) x GROUP BY x.coaname, x.coaid";
	    $rs_combo_coa_piutang = $base->dbquery($sql_combo_coa_piutang);

		$rs_rekap = $base->dbQuery("SELECT 'Detail', 'f' UNION ALL
			SELECT 'Rekap', 't'");
		$cb_rekap = $rs_rekap->getMenu2('is_rekap', $this->get_var('is_rekap', 'f'), false, false, 0, 'id="is_rekap"');

		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Laporan Piutang Pasien Instansi Proses Invoice'),
			'VMYDATE1'			=> $mydate1,
			'VMYDATE2'			=> $mydate2,
			'CMBPERUSHAAN'		=> $cmbcomp,
      		'combo_coa_piutang' => $rs_combo_coa_piutang->getMenu2('coaid', $coaid, false, false, 0, 'id="coaid"'),
			'CB_REKAP' => $cb_rekap,
			'SID'				=> MYSID,
			'DISP_DETAIL' => $is_rekap ? 'hidden' : '',
			'DISP_REKAP' => $is_rekap ? '' : 'hidden',
		));
		
		//if($ifirm_id!='')
		if($this->get_var("btncari") != '')
		{
			$addSql = ($ifirm_id !='' ) ? "AND a.ifirm_id = ".$ifirm_id : "";
			//$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
      		$coa_ar = $coaid;
			
			$mydatex1 = explode('-',$mydate1);
			$mydatex2 = explode('-',$mydate2);
			
			$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
			$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];

			$filter = array(
				'coaid' => $coaid,
				'tgl_1' => $mydatesql1,
				'tgl_2' => $mydatesql2
			);

			if($ftid != '')
			{
				$add_sql = " AND (select ftid from insurance_firm where ifirm_id = b.ifirm_id) = '".$ftid."'";
			}

			$coa_receivable_acct = $base->dbGetOne("SELECT x.coaid FROM gl_coa x WHERE x.default_account='C_RECEIVABLE_ACCT'");
						
			$sql = "SELECT b.ifirm_id,
						    z.regpid as myregpid,             
							z.bill_date  as mybill_date, 
							z.bill_type as mybill_type, 
							z.bill_no  as mybill_no,
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN b.ins_pay_type = 1 THEN 
										(CASE WHEN aa.coaid = $coa_receivable_acct AND aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END)
                  				ELSE  
                        			(CASE WHEN aa.coaid = ".$coa_ar." AND aa.gttid IN (4,22,23,75) THEN aa.debet - aa.credit ELSE 0 END) 
                      		END) as tot_tagihan,							
          					SUM(CASE WHEN aa.coaid <> ".$coa_ar." AND aa.gttid_type = 1 AND aa.gttid = 15 THEN aa.debet - aa.credit ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.coaid = ".$coa_ar." AND aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,   
							(now()-z.bill_date) as up
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid IN (21,75) THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date, b.other_id, b.coaid, b.gttid_type
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND DATE(a.trans_date) <= '".$mydatesql2."') aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid IN (21,75)
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid IN (21,75) THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE 1=1 AND z.bpid IN (SELECT e.bpid FROM gl_ar_ap_jo e)
          			".$add_sql."
					GROUP BY myregpid, mybill_date,b.ifirm_id, mybill_type, mybill_no
					ORDER BY ifirm_id,mybill_date";

			if ($is_rekap) {
				$sql = "SELECT
						a.ifirm_id,
						COALESCE(d.ifirm_name, 'Perusahaan lain-lain / Credit Note') AS ifirm_name,
						COUNT(a.*) FILTER (WHERE a.mybill_type = 'IP') as tot_ip,
						COUNT(a.*) FILTER (WHERE a.mybill_type = 'OP') as tot_op,
						SUM(a.tot_tagihan - a.byr_pasien) FILTER (WHERE a.mybill_type = 'IP') AS tot_tagihan_ip,
						SUM(a.tot_tagihan - a.byr_pasien) FILTER (WHERE a.mybill_type = 'OP') AS tot_tagihan_op,
						SUM(a.tot_tagihan - a.byr_pasien) AS tot_tagihan
					FROM ($sql) a
					LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
					WHERE 1=1 ".$addSql." AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					GROUP BY a.ifirm_id, d.ifirm_name
					ORDER BY a.ifirm_id";
			} else {
				$sql = "SELECT a.ifirm_id, a.myregpid, a.mybill_date, a.mybill_type, a.mybill_no, (a.tot_tagihan - a.byr_pasien) as tot_tagihan, b.pid, --c.name_real
							(CASE WHEN b.pid = 0  THEN b.nama_bebas ELSE c.name_real END) as name_real
							, COALESCE(d.ifirm_name, 'Perusahaan lain-lain / Credit Note') AS ifirm_name
					FROM ($sql) a
						 LEFT JOIN regpatient b ON a.myregpid = b.regpid
						 LEFT JOIN person c ON b.pid = c.pid
						 LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
					WHERE 1=1 ".$addSql." AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					ORDER BY ifirm_id,a.mybill_date";			
			}

			//echo '<pre>'.$sql.'</pre>';			
			$rs = $base->dbquery($sql);

			if ($this->S['userdata']->pid == 1 && $is_rekap && $is_excel) return $this->_export_excel_rep_proses_inv_rekap($base, $rs, $filter);
			else if ($this->S['userdata']->pid == 1 && $is_excel) return $this->_export_excel_rep_proses_inv($base, $rs, $filter);
			
			$i = 1;	$subtotal = 0; $total = 0;
			$tpl->defineDynamicBlock('row');
			$tpl->defineDynamicBlock('row_2');
			if($rs->EOF)
			{
				$tpl->assign('row','<tr><td colspan="5" align="center">-</td></tr>');
			}

			$total_rekap = array(
				'tot_ip' => 0,
				'tot_op' => 0,
				'tot_tagihan_ip' => 0,
				'tot_tagihan_op' => 0,
				'tot_tagihan' => 0,
			);
			while(!$rs->EOF)
			{	
				if ($is_rekap) {
					$tpl->assignDynamic('row', array(
						'VPERUSAHAAN' => '',
					));
					$tpl->assignDynamic('row_2', array(
						'VNO' => $i++,
						'VIFIRM_NAME' => $rs->fields['ifirm_name'],
						'VTOT_IP' => $this->format_money($base, $rs->fields['tot_ip']),
						'VTOT_OP' => $this->format_money($base, $rs->fields['tot_op']),
						'VTOT_TAGIHAN_IP' => $this->format_money($base, $rs->fields['tot_tagihan_ip']),
						'VTOT_TAGIHAN_OP' => $this->format_money($base, $rs->fields['tot_tagihan_op']),
						'VTOT_TAGIHAN' => $this->format_money($base, $rs->fields['tot_tagihan']),
					));
					foreach ($total_rekap as $kolom => $v) {
						$total_rekap[$kolom] = $v + intval($rs->fields[$kolom]);
					}
					$tpl->parseConcatDynamic('row_2');
				} else {
					if ($ifirmid != $rs->fields['ifirm_id'])
					{
						if($i > 1) $txtsubtotal = '<tr><td colspan="5"><b>'.$base->getLang('Sub Total').'</b></td><td align="right">'.$this->format_money($base,$subtotal).'</td></tr>';
						$subtotal = 0;

						$ifirmid = $rs->fields['ifirm_id'];
						$ifirm_name = $rs->fields['ifirm_name'];
						$perusahaan = "<tr><td colspan='15'><b> $ifirm_name </b></td></tr>";
					}
					else
					{
						$perusahaan = "";
						$txtsubtotal = '';
					}

					$tpl->assignDynamic('row',array(
						'VNO'				=> $i++,
						'VTGL_BILL'			=> $dp->dbtstamp2stringlong($rs->fields['mybill_date']),
						'VAGE'				=> $up,
						'VNOBILL'			=> $rs->fields['mybill_type'].'-'.$rs->fields['mybill_no'],
						'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
						'VNAMA_PASIEN'		=> $rs->fields['name_real'],
						'VJUMLAH_TAGIHAN'	=> $this->format_money($base,$rs->fields['tot_tagihan']),
						'VPERUSAHAAN'		=> $perusahaan,
						'SUBTOTAL'			=> $txtsubtotal,
						'none'				=> '',
					));

					$subtotal += $rs->fields['tot_tagihan'];
					$total += $rs->fields['tot_tagihan'];

					$tpl->parseConcatDynamic('row');
				}
				$rs->movenext();
			}

			$txtsubtotal = '<tr><td colspan="5"><b>'.$base->getLang('Sub Total').'</b></td><td align="right">'.$this->format_money($base,$subtotal).'</td></tr>';
			$tpl->assignDynamic('row',array(
				'SUBTOTAL'		=> $txtsubtotal,
				'none'				=> 'none',
			));

			$tpl->parseConcatDynamic('row');
		}
		else
		{
			$tpl->assign('row','<tr><td colspan="5" align="center">CARI DATA</td></tr>');
		}

		$tpl->assign(array(			
			'total'     	=> $this->format_money($base,$total),
		));

		foreach ($total_rekap as $kolom => $v) {
			$tpl->assign(array(
				strtoupper($kolom) => $this->format_money($base, $v),
			));
		}
		
	    $this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_proses_inv_old($base)/*{{{*/
	{
	    $tpl = $base->_get_tpl('rep_proses_inv.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,false,false,0,'');
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
		));
		if($this->get_var('is_show') == 't' && $ifirm_id){
			$this->_rep_proses_inv_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    function _rep_proses_inv_grid($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_proses_inv'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');

		if($ifirm_id == '') {
			die('<script language="javascript">alert(\'Pilih dulu penjamin!\'); window.location.replace(\'?mod=report_ar&cmd=rep_proses_inv&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID.'\');</script>');
		}
		$coaid_ar = $base->dbGetOne("SELECT coaid_ar FROM insurance_firm WHERE ifirm_id = {$ifirm_id}");	
		
        $addSql = ($ifirm_id !='' ) ? "AND c.ifirm_id = ".$ifirm_id : "";
		
		$mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        
		//query utama
        $sql = "SELECT a.regpid,
                       a.bpid,
                       c.ifirm_id,
                       c.no_reg,
                       f.mydate,
                       to_char(f.mydate, 'YYYY-MM-DD') AS tglout,
                       c.pid,
                       a.bill_type,
                       a.bill_no,
                       -- myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END, c.nama_bebas) || '(' || d.ifirm_name || ')' as fullname,
                       myconcats(CASE WHEN b.name_real = 'Px Bebas' THEN '' ELSE b.name_real END, c.nama_bebas) as fullname,
                       (a.total_discount - e.diskon_amount + COALESCE((SELECT SUM(aa.amount) FROM
                        bill_patient_payment aa WHERE aa.bpid = a.bpid AND aa.pay_type = 3), 0)
                         - COALESCE((SELECT SUM(aaa.debet) FROM cashbank_inoutdetail aaa,
                          cashbank_inout bbb WHERE aaa.cbiid = bbb.cbiid AND bbb.cbitype = 5 AND
                           bbb.ref_id = a.bpid), 0)) AS total_bill, f.invoice_num 
                FROM bill_patient a,
                     person b,
                     regpatient c,
                     insurance_firm d,
                     gl_ar_ap_jo e INNER JOIN gl_ap_ar f ON e.gaaid = f.gaaid 
                WHERE DATE (a.modify_time) BETWEEN DATE ('$mydatesql1') AND DATE ('$mydatesql2') AND
                      a.regpid = c.regpid AND
                      b.pid = c.pid AND
                      a.bpid IS NOT NULL AND
                      a.regpid = c.regpid AND 
                      a.is_final = 't' AND
                      c.ifirm_id = d.ifirm_id $addSql AND 
                      c.is_discharged = true AND
                      a.bpid = e.bpid
                GROUP BY c.ifirm_id,
                         a.bpid,
                         a.regpid,
                         c.regpid,
                         fullname,
                         total_bill,
                         c.no_reg,
                         f.mydate,
                         c.pid,
                         a.bill_type,
                         a.bill_no,
                         f.invoice_num 
                ORDER BY c.ifirm_id,
                         f.mydate";
		//echo '<pre>'.$sql.'</pre>';        
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
				$sisa = $rs->fields['total_bill'];// - $rs->fields['byr_pasien'] - $rs->fields['byr_penjamin'];
                //$sisa = $rs->fields['saldo'];
				$saldo_akhir += $sisa;
				$up0 = $up1 = $up2 = $up3 = $up4 = '';
				$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
				
				if($up<=0)$up0 = $sisa;
				elseif($up>0 && $up<16) $up1 = $sisa;
				elseif($up>=16 && $up<31) $up2 = $sisa;
				elseif($up>=31 && $up<61) $up3 = $sisa;
				else $up4 = $sisa;
			
				
				$jml[0] += $sisa;
				$jml[1] += $up1;
				$jml[2] += $up2;
				$jml[3] += $up3;
				$jml[4] += $up4;			        
				$jml[5] += $up0;
				
				$jml2[0] += $sisa;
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
				
				if ($ifirmid != $rs->fields['ifirm_id']) {
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid  = $rs->fields['ifirm_id'];    
					if ($ifirmid != NULL) {
						$ifirm_name= $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id = $ifirmid");
					} else {
						$ifirm_name = $base->getLang("Perusahaan lain-lain / Credit Note");
					}
					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='8'><b>$ifirm_name</b></td></tr>";
                    if($nx!=1){
                        $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='7'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                                    <tr><td colspan='8' style='height:5px' ></td></tr>";
                        $vjml_sub = 0;
                    }
                    $nx++;
				}else {
					$perusahaan = "";
                    $sbtotal = "";
				}
                
                if ($ifirmidtgl != $rs->fields['ifirm_id'].$rs->fields['tglout']) {
                    $ifirmidtgl = $rs->fields['ifirm_id'].$rs->fields['tglout'];
                    $tgl_lama   = $tglnya;
                    $tglnya     = $rs->fields['tglout'];
                    if($ny==1){
                        $sbtotal_tgl = "";
                    }else{
                        $sbtotal_tgl = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='7'><b>Total ".substr($dp->dbtstamp2stringlong($tgl_lama),0,-3)." :</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                                        <tr><td colspan='8' style='height:5px' ></td></tr>";
                        $vjml_sub_tgl = 0;
                    }
                }else{
                    $sbtotal_tgl = "";
                }
                $ny++;
                
                if (intval($rs->fields['tot_tagihan'])==0)
                {
                  //echo "<h1>ASDASD</h1>";print_r($rs->fields);exit;
                }
								
				$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
				'VTGL_BILL'			=> substr($dp->dbtstamp2stringlong($rs->fields['mydate']),0,-3),
				'VAGE'				=> $up,
				'VNOBILL'			=> $rs->fields['bill_type'].'-'.$rs->fields['bill_no'],
				'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'		=> $rs->fields['fullname'],
                'VNOREG'            => $rs->fields['no_reg'],
				'VJUMLAH_TAGIHAN'	=> $this->format_money($base,$sisa),//$rs->fields['tot_tagihan']),
				'VSISA_PASIEN'		=> $this->format_money($base,$rs->fields['byr_pasien']),
				'VSISA_PERUSAHAAN'	=> $this->format_money($base,$rs->fields['byr_penjamin']),
				'VSALDO'			=> $this->format_money($base,$sisa),
                'VSBTOTAL'          => $sbtotal,
				'VPERUSAHAAN'		=> $perusahaan,
                'VSBTOTAL_TGL'      => $sbtotal_tgl,
				'up0'     	        => $this->format_money($base,$up0),
				'up1'     	        => $this->format_money($base,$up1),
				'up2'     	        => $this->format_money($base,$up2),
				'up3'     	        => $this->format_money($base,$up3),
				'up4'           	=> $this->format_money($base,$up4),
                'VNOINV'            => $rs->fields['invoice_num'],
				));
				$tpl->parseConcatDynamic('row');
                $vjml_sub_tgl += $sisa;
				$vjml_sub += $sisa;
				$rs->movenext();
			}
            $sbtotal_l  = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='7'><b>Total ".substr($dp->dbtstamp2stringlong($tglnya),0,-3)." :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                           <tr><td colspan='8' style='height:5px' ></td></tr>";
            $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='7'><b>Total $ifirm_name :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                           <tr><td colspan='8' style='height:5px' ></td></tr>";
            $tpl->assign('VSBTOTAL_L',$sbtotal_l);
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_prn'){
            $tpl->assign('VTOTALL', $this->format_money($base,$saldo_akhir));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_proses_inv","cmd=rep_proses_inv_prn",$_SERVER['REQUEST_URI'])));
        }
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        =>  $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_proses_inv_prn($base)/*{{{*/
	{
	    $this->_rep_proses_inv_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_prs_inv.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }
    
    
    function sub_rep_pembayaran_lama($base)/*{{{*/
	{
	    $tpl = $base->_get_tpl('rep_pembayaran.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' ');
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_pembayaran_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    function _rep_pembayaran_grid_lama($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_pembayaran'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND x.ifirm_id = ".$ifirm_id : "";
		
		$mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        
		//query utama
        $sql = "SELECT b.coaname, a.trans_date, a.gltid, x.ifirm_name, x.invoice_num, --SUM(x.amunt) as myamount,
                       c.trans_date as tglbyr, x.ref_text, x.mydate as tgltrans 
			, (CASE WHEN a.gttid_type=2  THEN SUM(a.debet) ELSE SUM(x.amunt-COALESCE(disk,0)) END) as myamount 
                FROM gl_transdetail a 
                INNER JOIN gl_coa b ON a.coaid = b.coaid 
                INNER JOIN gl_trans c ON (a.gltid=c.gltid AND c.gttid=21 AND DATE(c.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' ) 
                LEFT JOIN ( SELECT gx.gltid, rx.invoice_num, hx.ifirm_name, 
                                   ABS(SUM(fx.debet-fx.credit)) as amunt, rx.mydate, 
                                  (CASE WHEN DATE(gx.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN ax.bill_type||' '|| ax.bill_no ELSE '' END) AS ref_text 
				  ,hx.ifirm_id
                            FROM gl_transdetail fx 
                            JOIN gl_trans gx ON (gx.gltid=fx.gltid AND gx.gttid=21 AND DATE(gx.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' )
                            JOIN gl_ar_ap_jo ex ON (fx.reff_id=ex.gajid AND ex.dp_reversed <> 0 )
                            JOIN gl_ap_ar rx ON rx.gaaid = ex.gaaid  
                            JOIN bill_patient ax ON (ex.bpid=ax.bpid) 
                            JOIN regpatient cx ON (ax.regpid=cx.regpid) 
                            JOIN insurance_firm hx ON cx.ifirm_id = hx.ifirm_id
                            GROUP BY gx.gltid, hx.ifirm_name, rx.invoice_num, rx.mydate, 
                                  (CASE WHEN DATE(gx.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN ax.bill_type||' '|| ax.bill_no ELSE '' END)
				  ,hx.ifirm_id
                            ) x ON x.gltid = a.gltid
		LEFT JOIN (SELECT fx.gltid,sum(debet) as disk
  				FROM gl_transdetail fx 
            	JOIN gl_trans gx ON (gx.gltid=fx.gltid AND gx.gttid=21 AND DATE(gx.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' )
                WHERE fx.gttid_type = 2
                GROUP BY fx.gltid
   			) xx ON (xx.gltid = a.gltid)
                WHERE a.credit = 0 $addSql
                GROUP BY c.trans_date, b.coaname, a.coid, a.trans_date, a.gltid, x.ifirm_name, x.invoice_num, x.ref_text, x.mydate ,a.gttid_type
                ORDER BY b.coaname, x.ifirm_name";
		//echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    			$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
				$sisa = $rs->fields['myamount'];
				$saldo_akhir += $sisa;
                
				if ($coaname != $rs->fields['coaname']) {
				    $coaname_lama = $coaname;
				    $coaname  = $rs->fields['coaname'];  
                    
					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='7'><b>$coaname</b></td></tr>";
                    if($nx!=1){
                        $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $coaname_lama :</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                                    <tr><td colspan='7' style='height:5px' ></td></tr>";
                        $vjml_sub = 0;
                    }
                    $nx++;
				}else {
					$perusahaan = "";
                    $sbtotal = "";
				}
				$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
                'VINSTANSI'		    => $rs->fields['ifirm_name'],
                'VTGL_TRANS'		=> substr($dp->dbtstamp2stringlong($rs->fields['tgltrans']),0,-3),
                'VTGL_BYR'			=> $dp->dbtstamp2string($rs->fields['tglbyr']),
                'VNOINV'            => $rs->fields['invoice_num'],
                'VNOTRANS'          => $rs->fields['ref_text'],
				'VJML_BYR'	        => $this->format_money($base,$sisa),//$rs->fields['tot_tagihan']),
                
                'VSBTOTAL'          => $sbtotal,
				'VPERUSAHAAN'		=> $perusahaan,
                //'VSBTOTAL_TGL'      => $sbtotal_tgl,
				));
				$tpl->parseConcatDynamic('row');
                //$vjml_sub_tgl += $sisa;
				$vjml_sub += $sisa;
				$rs->movenext();
			}
            $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $coaname :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                           <tr><td colspan='7' style='height:5px' ></td></tr>";
            $tpl->assign('VSBTOTAL_L',$sbtotal_l);
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_prn'){
            $tpl->assign('VTOTALL', $this->format_money($base,$saldo_akhir));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_pembayaran","cmd=rep_pembayaran_prn",$_SERVER['REQUEST_URI'])));
        }
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        => $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function _rep_pembayaran_grid_old($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_pembayaran'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND c.ifirm_id = ".$ifirm_id : "";
		
		$mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        
        //header gltid buat coanya 
        
        
		//query utama
        $sql = "SELECT
                    h.ifirm_name
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN e.gajid ELSE 0 END) AS gajid
                    ,c.ifirm_id
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN c.no_reg ELSE '' END) AS no_reg
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN a.bill_type||' '|| a.bill_no ELSE '' END) AS ref_text
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN g.trans_date ELSE '2000-01-01' END) AS date
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN c.pid ELSE 0 END) AS pid
                    ,abs(SUM(f.debet-f.credit)) AS myamount
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN f.create_id ELSE 0 END) AS create_id
                    ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN f.create_time ELSE '2000-01-01' END) AS tgl
                    , ar.invoice_num
                    , (SELECT b.coaname  
                    FROM gl_transdetail a
                    JOIN gl_coa b ON a.coaid = b.coaid 
                    JOIN gl_trans c ON (a.gltid=c.gltid AND c.gttid=21 AND DATE(c.trans_date) <= DATE('$mydatesql2')) AND c.gltid = g.gltid
                    WHERE a.detailnote = 'AR Guarantor Payment' 
                    AND a.credit = 0 LIMIT 1) as coaname
                FROM 
                (gl_transdetail f JOIN gl_trans g ON (g.gltid=f.gltid AND g.gttid=21 AND DATE(g.trans_date) <= DATE('$mydatesql2')))
                JOIN gl_ar_ap_jo e ON (f.reff_id=e.gajid AND e.dp_reversed <> 0 )
                JOIN gl_ap_ar ar ON ar.gaaid = e.gaaid  
                JOIN bill_patient a ON (e.bpid=a.bpid)
                JOIN regpatient c ON (a.regpid=c.regpid), insurance_firm h
                WHERE 
                c.ifirm_id = h.ifirm_id $addSql 
                GROUP BY
                h.ifirm_name
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN e.gajid ELSE 0 END)
                ,c.ifirm_id
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN c.no_reg ELSE '' END) 
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN a.bill_type||' '|| a.bill_no ELSE '' END)
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN g.trans_date ELSE '2000-01-01' END) 
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN c.pid ELSE 0 END) 
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN f.create_id ELSE 0 END) 
                ,(CASE WHEN DATE(g.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' THEN f.create_time ELSE '2000-01-01' END)
                , ar.invoice_num
                , g.gltid
                ORDER BY c.ifirm_id, ar.invoice_num";
		echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
				$sisa = $rs->fields['myamount'];
				$saldo_akhir += $sisa;
                
				if ($ifirmid != $rs->fields['ifirm_id']) {
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid  = $rs->fields['ifirm_id'];    
					if ($ifirmid != NULL) {
						$ifirm_name= $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id = $ifirmid");
					} else {
						$ifirm_name = $base->getLang("Perusahaan lain-lain / Credit Note");
					}
					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='7'><b>$ifirm_name</b></td></tr>";
                    if($nx!=1){
                        $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                                    <tr><td colspan='7' style='height:5px' ></td></tr>";
                        $vjml_sub = 0;
                    }
                    $nx++;
				}else {
					$perusahaan = "";
                    $sbtotal = "";
				}
                
                /*if ($ifirmidtgl != $rs->fields['ifirm_id'].$rs->fields['tglout']) {
                    $ifirmidtgl = $rs->fields['ifirm_id'].$rs->fields['tglout'];
                    $tgl_lama   = $tglnya;
                    $tglnya     = $rs->fields['tglout'];
                    if($ny==1){
                        $sbtotal_tgl = "";
                    }else{
                        $sbtotal_tgl = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total ".substr($dp->dbtstamp2stringlong($tgl_lama),0,-3)." :</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                                        <tr><td colspan='7' style='height:5px' ></td></tr>";
                        $vjml_sub_tgl = 0;
                    }
                }else{
                    $sbtotal_tgl = "";
                }
                $ny++;
                
                if (intval($rs->fields['tot_tagihan'])==0)
                {
                  //echo "<h1>ASDASD</h1>";print_r($rs->fields);exit;
                }*/
				$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
                'VINSTANSI'		    => $rs->fields['coaname'],
                'VTGL_TRANS'		=> substr($dp->dbtstamp2stringlong($rs->fields['tgl']),0,-3),
                'VTGL_BYR'			=> $dp->dbtstamp2string($rs->fields['date']),
                'VNOINV'            => $rs->fields['invoice_num'],
                'VNOTRANS'          => $rs->fields['ref_text'],
				'VJML_BYR'	        => $this->format_money($base,$sisa),//$rs->fields['tot_tagihan']),
                
                'VSBTOTAL'          => $sbtotal,
				'VPERUSAHAAN'		=> $perusahaan,
                //'VSBTOTAL_TGL'      => $sbtotal_tgl,
				));
				$tpl->parseConcatDynamic('row');
                //$vjml_sub_tgl += $sisa;
				$vjml_sub += $sisa;
				$rs->movenext();
			}
            /*$sbtotal_l  = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total ".substr($dp->dbtstamp2stringlong($tglnya),0,-3)." :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub_tgl)."</b></td></tr>
                           <tr><td colspan='7' style='height:5px' ></td></tr>";*/
            $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='6'><b>Total $ifirm_name :</b></td>
                               <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sub)."</b></td></tr>
                           <tr><td colspan='7' style='height:5px' ></td></tr>";
            $tpl->assign('VSBTOTAL_L',$sbtotal_l);
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_prn'){
            $tpl->assign('VTOTALL', $this->format_money($base,$saldo_akhir));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_pembayaran","cmd=rep_pembayaran_prn",$_SERVER['REQUEST_URI'])));
        }
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        => $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_pembayaran_prn_lama($base)/*{{{*/
	{
	    $this->_rep_pembayaran_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_pembayaran.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }
    
    function sub_rep_aging_piutang_old($base)/*{{{*/
	{
	    $tpl = $base->_get_tpl('rep_aging_piutang.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' ');
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_aging_piutang_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    function _rep_aging_piutang_grid_old($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_aging_piutang'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		//$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";
		
		$mydatex1 = explode('-',$tgl1);
		//$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		//$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        
		//query utama
        $sql = "SELECT * FROM ( 
                    SELECT f.invoice_num,f.myamount,				
    						g.ifirm_name,
                            ROUND(SUM(e.invoice_value)) AS totag,
    						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
    						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
    						f.gaaid, f.mydate, f.create_time, f.duedate,
                            (now()-f.duedate) AS up 
    				FROM bill_patient a, person b, regpatient c, 
    					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
    					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
    				WHERE DATE(f.mydate) <= '$mydatesql1' 								
    					AND a.regpid=c.regpid
    					AND b.pid=c.pid 
    					AND a.bpid IS NOT NULL
    					AND a.regpid = c.regpid
    					$addSql
    					AND e.bpid=a.bpid
    					AND e.gaaid=f.gaaid
    					AND f.coid=g.ifirm_id
                    GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name, f.mydate, 
                        f.create_time, f.duedate
                ) a WHERE a.sisa<>0 ORDER BY a.ifirm_name";
		//echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tot_tag = $rs->fields['myamount'];
                $jml_byr = $rs->fields['myamount'];
                $sisa    = $rs->fields['sisa'];
                
                $up0 = $up1 = $up2 = $up3 = $up4 = $up5 = '';
				$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
				
				if($up<=30) $up1 = $sisa;
				elseif($up>30 && $up<=60) $up2 = $sisa;
				elseif($up>60 && $up<=90) $up3 = $sisa;
				elseif($up>90 && $up<=120) $up4 = $sisa;
				else $up5 = $sisa;
                
				if ($ifirmid != $rs->fields['coid']) {
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid  = $rs->fields['coid'];
				    $ifirm_name = $rs->fields['ifirm_name'];
					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='13'><b>$ifirm_name</b></td></tr>";
                    if($nx!=1){
                        $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='5'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_tot_tag)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_jml_bayar)."</b></td>
                                        <td></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa1)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa2)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa3)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa4)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa5)."</b></td>
                                        <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_tot_row)."</b></td>
                                        </tr>
                                    <tr><td colspan='13' style='height:5px' ></td></tr>";
                        $vjml_tot_tag = $vjml_jml_bayar = 
                        $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = 
                        $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
                    }
                    $nx++;
				}else {
					$perusahaan = "";
                    $sbtotal    = "";
                    $vtotrow    = "";
				}
                if($rs->fields['receive_payment']!=""){
                    $tglbyr = $base->dbGetOne("SELECT max(a.trans_date) 
                                                FROM gl_trans a 
                                                INNER JOIN gl_transdetail b ON a.gltid=b.gltid
                                                                       AND a.gttid=21  
                                                                       AND b.reff_id IN 
                                                                       (SELECT gajid FROM gl_ar_ap_jo 
                                                                       WHERE gaaid = ".$rs->fields['gaaid'].") ");
                }else{
                    $tglbyr = "";
                }
                $tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
                'VTGL_INV'		    => substr($dp->dbtstamp2stringlong($rs->fields['create_time']),0,-3),
                'VTGL_KIRIM'		=> substr($dp->dbtstamp2stringlong($rs->fields['mydate']),0,-3),
                'VTGL_JT'		    => substr($dp->dbtstamp2stringlong($rs->fields['duedate']),0,-3),
                'VNOINV'            => $rs->fields['invoice_num'],
                
                'VTOT_TAG'	        => $this->format_money($base,$rs->fields['totag']),
                'VJML_BYR'	        => $this->format_money($base,$rs->fields['receive_payment']),
                'VTGL_BYR'		    => ($tglbyr=="")? "" : substr($dp->dbtstamp2stringlong($tglbyr),0,-3),
                
				'VJML1'	            => $this->format_money($base,$up1),
                'VJML2'	            => $this->format_money($base,$up2),
                'VJML3'	            => $this->format_money($base,$up3),
                'VJML4'	            => $this->format_money($base,$up4),
                'VJML5'	            => $this->format_money($base,$up5),
                'VTOT_ROW'          => $vtotrow,
                
                'VSBTOTAL'          => $sbtotal,
				'VPERUSAHAAN'		=> $perusahaan,
                //'VSBTOTAL_TGL'      => $sbtotal_tgl,
				));
				$tpl->parseConcatDynamic('row'); 
                $vjml_tot_tag += $rs->fields['totag'];
                $vjml_jml_bayar += $rs->fields['receive_payment'];
                $vjml_sisa1 += $up1;
                $vjml_sisa2 += $up2;
                $vjml_sisa3 += $up3;
                $vjml_sisa4 += $up4;
                $vjml_sisa5 += $up5;
                $vjml_tot_row += $rs->fields['sisa'];
                
		/*$vjml_tot_tag_akhir += $rs->fields['totag'];
                $vjml_jml_bayar_akhir += $vjml_jml_bayar;
                $vjml_sisa1_akhir += $vjml_sisa1;
                $vjml_sisa2_akhir += $vjml_sisa2;
                $vjml_sisa3_akhir += $vjml_sisa3;
                $vjml_sisa4_akhir += $vjml_sisa4;
                $vjml_tot_row_akhir += $vjml_tot_row;
		*/
		$vjml_tot_tag_akhir += $rs->fields['totag'];
                $vjml_jml_bayar_akhir += $rs->fields['receive_payment'];
                $vjml_sisa1_akhir += $up1;
                $vjml_sisa2_akhir += $up2;
                $vjml_sisa3_akhir += $up3;
                $vjml_sisa4_akhir += $up4;
                $vjml_sisa5_akhir += $up5;
                $vjml_tot_row_akhir += $rs->fields['sisa'];

	//	echo $rs->fields['totag']."<br>";
                
				$rs->movenext();
			}
            $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='5'><b>Total $ifirm_name :</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_tot_tag)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_jml_bayar)."</b></td>
                                <td></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa1)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa2)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa3)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa4)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_sisa5)."</b></td>
                                <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_tot_row)."</b></td>
                                </tr>
                            <tr><td colspan='13' style='height:5px' ></td></tr>";
            $tpl->assign('VSBTOTAL_L',$sbtotal_l);
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
		//echo $vjml_tot_tag_akhir;
        if ($prn=='_prn'){
            $tpl->assign(array(
            'TTOT_TAG'	        => $this->format_money($base,$vjml_tot_tag_akhir),
            'TJML_BYR'	        => $this->format_money($base,$vjml_jml_bayar_akhir),
			'TJML1'	            => $this->format_money($base,$vjml_sisa1_akhir),
            'TJML2'	            => $this->format_money($base,$vjml_sisa2_akhir),
            'TJML3'	            => $this->format_money($base,$vjml_sisa3_akhir),
            'TJML4'	            => $this->format_money($base,$vjml_sisa4_akhir),
            'TJML5'	            => $this->format_money($base,$vjml_sisa5_akhir),
            'TTOT_ROW'          => $this->format_money($base,$vjml_tot_row_akhir),
            ));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_aging_piutang","cmd=rep_aging_piutang_prn",$_SERVER['REQUEST_URI'])));
        }
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        => $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_aging_piutang_prn_old($base)/*{{{*/
	{
	    $this->_rep_aging_piutang_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_aging_piutang.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }
    
    function sub_rep_rekap($base)/*{{{*/
	{
//		if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	    $tpl = $base->_get_tpl('rep_rekap.html');	
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' ');
        
        $m=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$m) $m=date("m");
		if(!$y) $y=date("Y");
		
        $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		    
		$tpl->assign(array(
		'BLN'  => $tgls,
		'CBPR' => $cmbcomp,
		'CHK' => ($this->get_var('sisa')=='t')?"checked":"",
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_rekap_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }

 function _rep_rekap_grid($base, $prn='_grid')/*{{{*/
  	{
  	    //$base->db->debug = true;
	//echo "ada";
    	$tpl = $base->_get_tpl('rep_rekap'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        $mx=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$mx) $mx=date("m");
		if(!$y) $y=date("Y");
        $m = str_pad($mx, 2, 0, STR_PAD_LEFT);
        //echo $m;
        $sisa = $this->get_var('sisa');//echo "sisa=".$sisa;
        
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";
		$addSql_2 = ($ifirm_id !='' ) ? "AND ifirm_id=".$ifirm_id : "";
        if($sisa=='t')
            $addSisa = " ";
        else
            $addSisa = " AND a.sisa<>0";

	$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
            
		$sql = "SELECT a.ifirm_id ,(SELECT aaa.ifirm_name FROM insurance_firm aaa WHERE a.ifirm_id=aaa.ifirm_id) as nama_penjamin
					,sum(saldo) as saldo,sum(tot_tagihan) as total_tagihan,sum(byr_penjamin) as total_bayar
				FROM (SELECT * FROM (SELECT b.ifirm_id ,
						z.regpid as myregpid,             
						z.bill_date  as mybill_date, 
						z.bill_type as mybill_type, 
						z.bill_no  as mybill_no,
						sum(aa.debet - aa.credit) as saldo,
						SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
						SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
						--SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,
						SUM(CASE WHEN aa.gttid = 21  THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
						FROM (SELECT b.regpid, 
							(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
							 a.gttid, b.debet, b.credit
							 ,a.trans_date
						      FROM gl_trans a
							JOIN gl_transdetail b ON a.gltid = b.gltid
						      WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						      
						    LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						    LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						    LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
													   WHEN aa.gttid = 15 THEN x.bpid
													   WHEN aa.gttid = 21 THEN y.bpid
													   END)
						    LEFT JOIN regpatient b ON z.regpid = b.regpid 
						    
						WHERE TO_CHAR(aa.trans_date,'YYYY-MM') <= '$y-$m' 
							
						GROUP BY ifirm_id,myregpid, mybill_date,b.ifirm_id, mybill_type, mybill_no
						) a
					WHERE 1=1  AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0) $addSql_2
					ORDER BY ifirm_id
				) a
				GROUP BY a.ifirm_id
				ORDER BY nama_penjamin";
        //echo '<pre>'.$sql.'</pre>';
        
        if ($prn=='_prn'){
                        $rs = $base->dbQuery($sql);
                        $no = 1;
        }else{
                $rss= $base->db->Execute($sql);
        		$count_row= $rss->RecordCount();
                $p = new TeraNavbar($base);
                $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
                $no = ($this->get_var('row', 0) * 20)+1;
        }

		
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['nama_penjamin'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['saldo']),
		'VJML_BAYAR'   => $this->format_money($base,$rs->fields['total_bayar']),
                'VJML_TAGIHAN'   => $this->format_money($base,$rs->fields['total_tagihan']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['saldo'];
		$vtotal_tag += $rs->fields['total_tagihan'];
                $vtotal_bayar += $rs->fields['total_bayar'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
	    $tpl->assign('VTOT_TAGIHAN',$this->format_money($base,$vtotal_tag));
            $tpl->assign('VTOT_BAYAR',$this->format_money($base,$vtotal_bayar));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.saldo) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'm' => $m,
		'y' => $y,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
 function _rep_rekap_grid_olds($base, $prn='_grid')/*{{{*/
  	{
  	    //$base->db->debug = true;
    	$tpl = $base->_get_tpl('rep_rekap'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        $mx=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$mx) $mx=date("m");
		if(!$y) $y=date("Y");
        $m = str_pad($mx, 2, 0, STR_PAD_LEFT);
        //echo $m;
        $sisa = $this->get_var('sisa');//echo "sisa=".$sisa;
        
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";
		$addSql_2 = ($ifirm_id !='' ) ? "AND b.ifirm_id=".$ifirm_id : "";
        if($sisa=='t')
            $addSisa = " ";
        else
            $addSisa = " AND a.sisa<>0";
            
		//query utama
        $sql_lama = "SELECT * FROM ( 
                    SELECT g.ifirm_name, ROUND(SUM(e.invoice_value)) AS totag,
    					   f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
    					   SUM(COALESCE(e.dp_reversed,0)) as receive_payment 
    				FROM bill_patient a, person b, regpatient c, 
    					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
    					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
    				WHERE --TO_CHAR(f.mydate,'MM-YYYY') <= '$m-$y'
                        TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd
    					AND a.regpid=c.regpid
    					AND b.pid=c.pid 
    					AND a.bpid IS NOT NULL
    					AND a.regpid = c.regpid
    					$addSql
    					AND e.bpid=a.bpid
    					AND e.gaaid=f.gaaid
    					AND f.coid=g.ifirm_id
                    GROUP BY f.coid, g.ifirm_name 
                ) a WHERE true ".$addSisa." --a.sisa<>0
                ORDER BY a.ifirm_name";
        
        $sql = "SELECT xx.coid, xx.ifirm_name,
                
                (SELECT SUM(myamount) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd				
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS totag,
                
                (SELECT SUM(sisa) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd								
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS sisa,
                
                (SELECT SUM(receive_payment) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd							
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS receive_payment
                
                FROM (SELECT 
						f.coid, g.ifirm_name,ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd							
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$addSql
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.coid, g.ifirm_name) xx WHERE xx.sisa<>0 ORDER BY xx.ifirm_name";
		//echo '<pre>'.$sql.'</pre>';
		/*
        $sql="SELECT a.ifirm_id, b.ifirm_name, SUM(a.tot_tagihan) as tot_tagihan, SUM(a.byr_pasien) as byr_pasien
                ,SUM((a.tot_tagihan - a.byr_pasien)) as tag_insurance, SUM(a.byr_penjamin) as byr_penjamin, SUM(a.saldo) as piutang
					FROM (SELECT b.ifirm_id,
							z.bill_type as mybill_type, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE TO_CHAR(aa.trans_date,'YYYY-MM') <= '$y-$m' ".$addSql_2."
					GROUP BY b.ifirm_id , mybill_type
					ORDER BY ifirm_id) a
						 JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1  AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
                    GROUP BY a.ifirm_id, b.ifirm_name
                    ORDER BY ifirm_id";
        */
        //echo '<pre>'.$sql.'</pre>';
/* 
       $rs = $base->dbQuery($sql);
                        $no = 1;
*/
	 
        if ($prn=='_prn'){
                        $rs = $base->dbQuery($sql);
                        $no = 1;
                }else{
                        $rss= $base->db->Execute($sql);
                $count_row= $rss->RecordCount();
                        $p = new TeraNavbar($base);
                        $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
                        $no = ($this->get_var('row', 0) * 20)+1;
        }

		
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['sisa']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['sisa'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.sisa) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'm' => $m,
		'y' => $y,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/


function _rep_rekap_grid_______________($base, $prn='_grid')/*{{{*/
  	{
  	    //$base->db->debug = true;
    	$tpl = $base->_get_tpl('rep_rekap'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        $mx=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$mx) $mx=date("m");
		if(!$y) $y=date("Y");
        $m = str_pad($mx, 2, 0, STR_PAD_LEFT);
        //echo $m;
        $sisa = $this->get_var('sisa');//echo "sisa=".$sisa;
        
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";
		$addSql_2 = ($ifirm_id !='' ) ? "AND b.ifirm_id=".$ifirm_id : "";
        if($sisa=='t')
            $addSisa = " ";
        else
            $addSisa = " AND a.sisa<>0";
            
		//query utama
        $sql_lama = "SELECT * FROM ( 
                    SELECT g.ifirm_name, ROUND(SUM(e.invoice_value)) AS totag,
    					   f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
    					   SUM(COALESCE(e.dp_reversed,0)) as receive_payment 
    				FROM bill_patient a, person b, regpatient c, 
    					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
    					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
    				WHERE --TO_CHAR(f.mydate,'MM-YYYY') <= '$m-$y'
                        TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd
    					AND a.regpid=c.regpid
    					AND b.pid=c.pid 
    					AND a.bpid IS NOT NULL
    					AND a.regpid = c.regpid
    					$addSql
    					AND e.bpid=a.bpid
    					AND e.gaaid=f.gaaid
    					AND f.coid=g.ifirm_id
                    GROUP BY f.coid, g.ifirm_name 
                ) a WHERE true ".$addSisa." --a.sisa<>0
                ORDER BY a.ifirm_name";
        
        $sql = "SELECT * FROM (SELECT 			
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa
						FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m'						
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$addSql
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.coid, g.ifirm_name) a WHERE a.sisa<>0 ".$addSisa." ORDER BY a.ifirm_name ";
        
		//echo '<pre>'.$sql.'</pre>';
		/*
        $sql="SELECT a.ifirm_id, b.ifirm_name, SUM(a.tot_tagihan) as tot_tagihan, SUM(a.byr_pasien) as byr_pasien
                ,SUM((a.tot_tagihan - a.byr_pasien)) as tag_insurance, SUM(a.byr_penjamin) as byr_penjamin, SUM(a.saldo) as piutang
					FROM (SELECT b.ifirm_id,
							z.bill_type as mybill_type, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE TO_CHAR(aa.trans_date,'YYYY-MM') <= '$y-$m' ".$addSql_2."
					GROUP BY b.ifirm_id , mybill_type
					ORDER BY ifirm_id) a
						 JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1  AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
                    GROUP BY a.ifirm_id, b.ifirm_name
                    ORDER BY ifirm_id";
        */
        //echo '<pre>'.$sql.'</pre>';
        if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['sisa']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['sisa'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.sisa) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'm' => $m,
		'y' => $y,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/

function _rep_rekap_grid_03032015($base, $prn='_grid')/*{{{*/
  	{
  	    //$base->db->debug = true;
    	$tpl = $base->_get_tpl('rep_rekap'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        $mx=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$mx) $mx=date("m");
		if(!$y) $y=date("Y");
        $m = str_pad($mx, 2, 0, STR_PAD_LEFT);
        //echo $m;
        $sisa = $this->get_var('sisa');//echo "sisa=".$sisa;
        
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";
		$addSql_2 = ($ifirm_id !='' ) ? "AND b.ifirm_id=".$ifirm_id : "";
        if($sisa=='t')
            $addSisa = " ";
        else
            $addSisa = " AND a.sisa<>0";
            
		//query utama
        $sql_old = "SELECT * FROM ( 
                    SELECT g.ifirm_name, ROUND(SUM(e.invoice_value)) AS totag,
    					   f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
    					   SUM(COALESCE(e.dp_reversed,0)) as receive_payment 
    				FROM bill_patient a, person b, regpatient c, 
    					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
    					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
    				WHERE --TO_CHAR(f.mydate,'MM-YYYY') <= '$m-$y'
                        TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' -- ini karakter formatnya harus yyyy-mm-dd
    					AND a.regpid=c.regpid
    					AND b.pid=c.pid 
    					AND a.bpid IS NOT NULL
    					AND a.regpid = c.regpid
    					$addSql
    					AND e.bpid=a.bpid
    					AND e.gaaid=f.gaaid
    					AND f.coid=g.ifirm_id
                    GROUP BY f.coid, g.ifirm_name 
                ) a WHERE true ".$addSisa." --a.sisa<>0
                ORDER BY a.ifirm_name";
        
		//echo '<pre>'.$sql.'</pre>';
		
        $sql="SELECT a.ifirm_id, b.ifirm_name, SUM(a.tot_tagihan) as tot_tagihan, SUM(a.byr_pasien) as byr_pasien
                ,SUM((a.tot_tagihan - a.byr_pasien)) as tag_insurance, SUM(a.byr_penjamin) as byr_penjamin, SUM(a.saldo) as piutang
					FROM (SELECT b.ifirm_id,
							z.bill_type as mybill_type, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE TO_CHAR(aa.trans_date,'YYYY-MM') <= '$y-$m' ".$addSql_2."
					GROUP BY b.ifirm_id , mybill_type
					ORDER BY ifirm_id) a
						 JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1  AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
                    GROUP BY a.ifirm_id, b.ifirm_name
                    ORDER BY ifirm_id";
        
        if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['piutang']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['piutang'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.piutang) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'm' => $m,
		'y' => $y,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/


    function _rep_rekap_grid_27Feb2015($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_rekap'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        $mx=$this->get_var('m');		
		$y=$this->get_var('y');
        if(!$mx) $mx=date("m");
		if(!$y) $y=date("Y");
        $m = str_pad($mx, 2, '0', STR_PAD_LEFT);
        
		$ifirm_id = $this->get_var('ifirm_id');
	$sisa = $this->get_var('sisa');
	
        $addSql = ($ifirm_id !='' ) ? "AND f.coid=".$ifirm_id : "";

	if($sisa=='t')
            $addSisa = " ";
        else
            $addSisa = " AND a.sisa<>0";
		
        
		//query utama
        $sql = "SELECT * FROM ( 
                    SELECT g.ifirm_name, ROUND(SUM(e.invoice_value)) AS totag,
    					   f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
    					   SUM(COALESCE(e.dp_reversed,0)) as receive_payment 
    				FROM bill_patient a, person b, regpatient c, 
    					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
    					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
    				WHERE --TO_CHAR(f.mydate,'MM-YYYY') <= '$m-$y' 
					TO_CHAR(f.mydate,'YYYY-MM') <= '$y-$m' 
    					AND a.regpid=c.regpid
    					AND b.pid=c.pid 
    					AND a.bpid IS NOT NULL
    					AND a.regpid = c.regpid
    					$addSql
    					AND e.bpid=a.bpid
    					AND e.gaaid=f.gaaid
    					AND f.coid=g.ifirm_id
                    GROUP BY f.coid, g.ifirm_name 
                ) a WHERE true ".$addSisa." --a.sisa<>0 
		ORDER BY a.ifirm_name";
		//echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['sisa']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['sisa'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }

	//total all page
        $rs_all = $base->dbQuery("SELECT sum(x.sisa) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'm' => $m,
		'y' => $y,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
		'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_rep_rekap_prn($base)/*{{{*/
	{
	    $this->_rep_rekap_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_rekap_piutang.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }
    
    //function _ar_company($base, $prn='_grid')/*{{{*/
  	/*{
  	    $tpl = $base->_get_tpl('rep_proses_inv'.$prn.'.html');
        $tpl1 = $tpl->defineDynamicBlock('row');
        $tpl2 = $tpl1->defineDynamicBlock('row_d');
        $dp = new dateparse;
        //get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		$addsql = ($ifirm_id != '') ? " AND m.coid=$ifirm_id " : "";
        $mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
        //query utama
        $sql = "SELECT m.gaaid,m.invoice_num, ins.ifirm_id,ins.ifirm_name, m.myamount, 
                      to_char(m.mydate,'dd-Mon-yyyy') as mydate,to_char(m.duedate,'dd-Mon-yyyy') as duedate,
                      date(now()) - date(m.mydate) AS up,m.mynote, sum(d.invoice_value) as inv, 
                      (SELECT sum(f.credit-f.debet) as payment 
                      FROM  gl_ar_ap_jo e, gl_transdetail f, gl_trans g
                      WHERE f.reff_id=e.gajid AND g.gltid=f.gltid 
                      AND g.gttid=21 AND e.gaaid=m.gaaid ) as payment,
                      ins.addr, ins.contact_person, ins.city_main, ins.zip_main, ins.phone_main
                  FROM gl_ap_ar m, gl_ar_ap_jo d, insurance_firm ins 
                  WHERE m.gaaid = d.gaaid AND m.coid=ins.ifirm_id AND invoice_num NOT LIKE 'migration%' 
                    AND date(m.mydate) BETWEEN date('".$mydatesql1."') AND date('".$mydatesql2."') $addsql
                  GROUP BY ins.ifirm_id,m.gaaid,ins.ifirm_name, m.duedate,m.myamount,m.invoice_num,m.mydate,m.mynote,
                    ins.addr, ins.contact_person, ins.city_main, ins.zip_main, ins.phone_main
                  ORDER BY ifirm_id";
        //echo '<pre>'.$sql.'</pre>';
        if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
        if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
		}else{
			$first = true;
            $total_pp_all = 0;
            $paymneth_pp_all = 0;
            $saldo_pp_all = 0;
            while(!$rs->EOF)
			{
                if($ifirm_tmp != $rs->fields['ifirm_id'])
                {
                    $ifirm_tmp = $rs->fields['ifirm_id'];
                    $no = 0;
                    if(!$first)
                    {
                        $total_pp_all += $total_pp;
                        $paymneth_pp_all += $paymneth_pp;
                        $saldo_pp_all += $saldo_pp;
                        $tpl->assignDynamic('row', array(
                        'VTOTALH'   => $this->format_money($base, $total_pp),
                        'VPAYMNETH' => $this->format_money($base, $paymneth_pp),
                        'VSALDOH'   => $this->format_money($base, $saldo_pp),
                        )); 
                        $tpl->parseConcatDynamic('row');
                        $tpl2->emptyParsedPage();
                    }
                    $tpl->assignDynamic('row', array(
                    'VFIRM_NAME' => $rs->fields['ifirm_name'],
                    'VCP' =>  $rs->fields['contact_person'],
                    'VALAMAT' => $rs->fields['addr'],
                    'VKOTA' => $rs->fields['city_main'],
                    'VKODE_POS' => $rs->fields['zip_main'],
                    'VTELP' => $rs->fields['phone_main'],
                    'VKETERANGAN' => $rs->fields['mynote'],
                    )); 
                    $total_pp = 0;
                    $paymneth_pp = 0;
                    $saldo_pp = 0;
                }
                $tot_s = 0;
                $tot_s = @intval($rs->fields['inv']);
                $pay_s = 0;
                $pay_s = @intval($rs->fields['payment']);
                $sal_s = 0;
                $sal_s = $tot_s - $pay_s;

                if($is_excel == 1 || $pay_s == 0){
                    $mypayment = $this->format_money($base, $pay_s);
                }else{
                    $mypayment = '<a href="?mod=print_invoice_company_bill&cmd=detail_receive_payment_ar&gaaid='.$rs->fields['gaaid'].'&{SID}" onClick="NewWindow(this.href,\'detail_ar_payment\',\'924\',\'668\',\'yes\');return false;">'.$this->format_money($base, $pay_s).'</a>';
                }
                
                $tpl1->assignDynamic('row_d', array(
                'VNO' => ++$no,
                'VNO_INVOICE' => $rs->fields['invoice_num'],
                'VKIRIM'  => $rs->fields['mydate'],
                'VTERIMA' => $rs->fields[''],
                'VJATUH_TEMPO'  => $rs->fields['duedate'],
                'VTOTAL'  => $this->format_money($base, $tot_s),
                'VPAYMNET'  => $mypayment,
                'VSALDO'  => $this->format_money($base, $sal_s),
                ));
                $tpl1->parseConcatDynamic('row_d');
                
                $total_pp += $tot_s;
                $paymneth_pp += $pay_s;
                $saldo_pp += $sal_s;
                
                $first = false;
                $rs->moveNext();
                if($rs->EOF)
                {
                    $total_pp_all += $total_pp;
                    $paymneth_pp_all += $paymneth_pp;
                    $saldo_pp_all += $saldo_pp;
                    $tpl->assignDynamic('row', array(
                    'VTOTALH'   => $this->format_money($base, $total_pp),
                    'VPAYMNETH' => $this->format_money($base, $paymneth_pp),
                    'VSALDOH'   => $this->format_money($base, $saldo_pp),
                    )); 
                    $tpl->parseConcatDynamic('row');
                }

            }
        }
        $print = $this->get_var('prn');
        if($print=='t') $onload = 'window.print();';
        if($prn=='_prn'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_proses_inv","cmd=rep_proses_inv_prn",$_SERVER['REQUEST_URI'])));
        }
        $tpl->assign(array(
        'ERRMSG'          => $this->errormsg,            		
        'SID'             => MYSID,
        'PERIODA_TGL'     => $base->getLang('Perioda Tanggal'),
        'LIST_OF_AR'      => $base->getLang('A/R Company Report'),
        'DUE_DATE'        => $base->getLang('Tanggal Jatuh Tempo'),
        'CBO_DAYS_S'      => DateParse::get_combo_option_date($dates['d_s']),
        'CBO_MONTHS_S'    => DateParse::get_combo_option_month_long($dates['m_s']),
        'CBO_YEARS_S'     => DateParse::get_combo_option_year($dates['y_s'], 1999, date('Y')),
        'SAMPAI'          => $base->getLang(' s/d '),
        'CBO_DAYS_E'      => DateParse::get_combo_option_date($dates['d_e']),
        'CBO_MONTHS_E'    => DateParse::get_combo_option_month_long($dates['m_e']),
        'CBO_YEARS_E'     => DateParse::get_combo_option_year($dates['y_e'], 1999,date('Y')),
        'NAMA_PERUSAHAAN' => $base->getLang('Nama Penjamin/Perusahaan'),
        'tgl1'            => $tgl1,
		'tgl2'            => $tgl2,
        'ifirm_id'        => $ifirm_id,
        'Lihat'           => $base->getLang('Lihat'),
        'IFIRM_ID'        => $ifirm_id,
        'TOTAL_ALL'       => $base->getLang('Total Keseluruhan'),
        'VTOTALALL'       => $this->format_money($base, $total_pp_all),
        'VPAYMNETALL'     => $this->format_money($base, $paymneth_pp_all),
        'VSALDOALL'       => $this->format_money($base, $saldo_pp_all),
        'VONLOAD'	      => $onload,
        ));
          
        $this->tpl = $tpl;
	}/*}}}*/
	

	/**
     * by cv 13 Feb 2015
    */
    function sub_rep_rekap_history($base)/*{{{*/
	{
//		if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	    $tpl = $base->_get_tpl('rep_rekap_history.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
		$rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' ');
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_rekap_history_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }
    
    /**
     * by cv 13 Feb 2015
    */

function _rep_rekap_history_grid($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_rekap_history'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $mydatex1 = explode('-',$tgl1);
        $mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];       
		$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND g.ifirm_id = ".$ifirm_id : "";
		$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
		            
		//query utama
        $sql_lama = "SELECT a.ifirm_id, b.ifirm_name, sum(a.saldo) as piutang, sum(a.tot_tagihan) as totag, (sum(a.byr_pasien) + sum(a.byr_penjamin)) as pay
					FROM (		
        			SELECT b.ifirm_id,
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin  
					FROM (SELECT 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE (DATE(aa.trans_date) <= '".$mydatesql1."')
					GROUP BY  b.ifirm_id ,date(aa.trans_date)
                    ORDER BY ifirm_id
                    ) a JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1 
                    ".$addSql."
                    AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					GROUP BY a.ifirm_id,b.ifirm_name
                    ORDER BY ifirm_id ";
        $sql_lama = "SELECT a.ifirm_id, b.ifirm_name, SUM(a.tot_tagihan) as tot_tagihan, SUM(a.byr_pasien) as byr_pasien
                ,SUM((a.tot_tagihan - a.byr_pasien)) as tag_insurance, SUM(a.byr_penjamin) as byr_penjamin, SUM(a.saldo) as piutang
					FROM (SELECT b.ifirm_id,
							z.bill_type as mybill_type, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE (DATE(aa.trans_date) <= '".$mydatesql1."')
					GROUP BY b.ifirm_id , mybill_type
					ORDER BY ifirm_id) a
						 JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1 ".$addSql." 
                    AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					GROUP BY a.ifirm_id, b.ifirm_name
                    ORDER BY ifirm_id";
        $sql = "SELECT xx.coid, xx.ifirm_name,
                
                (SELECT SUM(myamount) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE (DATE(f.mydate) <= '".$mydatesql1."') 
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS totag,
                
                (SELECT SUM(sisa) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE (DATE(f.mydate) <= '".$mydatesql1."') 						
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS sisa,
                
                (SELECT SUM(receive_payment) FROM (SELECT f.invoice_num,f.myamount,				
						g.ifirm_name,
						f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
						SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
						f.gaaid
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE (DATE(f.mydate) <= '".$mydatesql1."') 		
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name) a WHERE a.sisa<>0  AND a.coid = xx.coid) AS receive_payment
                
                FROM (SELECT 
						f.coid, g.ifirm_name,ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa
				FROM bill_patient a, person b, regpatient c, 
					gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
					JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE (DATE(f.mydate) <= '".$mydatesql1."') 			
					AND a.regpid=c.regpid
					AND b.pid=c.pid                                
					AND a.bpid IS NOT NULL
					AND a.regpid = c.regpid
					$addSql
					AND e.bpid=a.bpid
					AND e.gaaid=f.gaaid
					AND f.coid=g.ifirm_id                     
				 GROUP BY f.coid, g.ifirm_name) xx WHERE xx.sisa<>0 ORDER BY xx.ifirm_name";           
//		echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['sisa']),
                'VTOTAG'    => $this->format_money($base,$rs->fields['totag']),
                'VBAYAR'    => $this->format_money($base,$rs->fields['receive_payment']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['sisa'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.sisa) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'vtanggal'    => $tgl1,
        'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/

    function _rep_rekap_history_grid_03Maret2015($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_rekap_history'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
        
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $mydatex1 = explode('-',$tgl1);
        $mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];       
	$ifirm_id = $this->get_var('ifirm_id');
		
        $addSql = ($ifirm_id !='' ) ? "AND a.ifirm_id = ".$ifirm_id : "";
	$coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
		            
	//query utama
        $sql = "SELECT a.ifirm_id, b.ifirm_name, SUM(a.tot_tagihan) as tot_tagihan, SUM(a.byr_pasien) as byr_pasien
                ,SUM((a.tot_tagihan - a.byr_pasien)) as tag_insurance, SUM(a.byr_penjamin) as byr_penjamin, SUM(a.saldo) as piutang
					FROM (SELECT b.ifirm_id,
							z.bill_type as mybill_type, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE (DATE(aa.trans_date) <= '".$mydatesql1."')
					GROUP BY b.ifirm_id , mybill_type
					ORDER BY ifirm_id) a
						 JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
					WHERE 1=1 ".$addSql." 
                    AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
					GROUP BY a.ifirm_id, b.ifirm_name
                    ORDER BY ifirm_id";
		#if($_SESSION['userdata']->pid=='1'){ echo '<pre>'.$sql.'</pre>';}
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			$rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$no = ($this->get_var('row', 0) * 20)+1;
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('TJML_PT','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
			while(!$rs->EOF)
			{
                $tpl->assignDynamic('row',array(
				'VNO'		=> $no++,
                'VINSTANSI' => $rs->fields['ifirm_name'],
                'VJML_PT'   => $this->format_money($base,$rs->fields['piutang']),
                'VTOTAG'    => $this->format_money($base,$rs->fields['tag_insurance']),
                'VBAYAR'    => $this->format_money($base,$rs->fields['byr_penjamin']),
				));
				$tpl->parseConcatDynamic('row'); 
                $vtotal += $rs->fields['piutang'];
				$rs->movenext();
			}
            $tpl->assign('TJML_PT',$this->format_money($base,$vtotal));
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_grid'){
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_rekap","cmd=rep_rekap_prn",$_SERVER['REQUEST_URI'])));
        }
        
        //total all page
        $rs_all = $base->dbQuery("SELECT sum(x.piutang) as sisa_all FROM (".$sql.") x ");
		$tpl->assign(array(
		'vtanggal'    => $tgl1,
        	'ifirm_id'  => $ifirm_id,
		'SID'	=> MYSID,
		'VONLOAD' => $onload,
        	'ALLTJML_PT' => $this->format_money($base,$rs_all->fields['sisa_all']),
		));
    	$this->tpl = $tpl;
	}/*}}}*/
    
    /**
     * by cv 13 Feb 2015
    */
    function sub_rep_rekap_prn_history($base)/*{{{*/
	{
	    $this->_rep_rekap_history_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_rekap_piutang.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }

	// -------------- BEGIN : laporan manual jurnal by cv 220515 -------------//
    function sub_rep_manual_jurnal_ar($base)/*{{{*/
	{
	    //die('undercontruction');
        $tpl = $base->_get_tpl('rep_manual_jurnal_ar.html');
        $tpl->defineDynamicBlock(array('search','print','row','header','header_prn'));
        $dp = new dateparse;
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2      = $this->get_var('tgl2',date('d-m-Y'));
        $kode_costumer = $this->get_var('kode_costumer');
        $invoice   = $this->get_var('invoice');
        $is_paid   = $this->get_var('is_paid');
        $excel     = $this->get_var('xls');
        $prn       = $this->get_var('prn');
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
	    $tpl->Assign('header','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=rep_manual_jurnal_ar_'.$tgl1.'_'.$tgl2.'.xls');
            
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
        else if($prn == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
	    $tpl->Assign('header_prn','');
        }else{
            $tpl->Assign('print','');
	    $tpl->Assign('header_prn','');
            $tableTitle = 'tableTitle';
        }
	
        $rssup = $base->dbquery("select substr(a.nama_costumer,1,20) ||'...'||kode_costumer,a.coid from mst_costumer a");
		$cmbcost = $rssup->getMenu2('kode_costumer',$kode_costumer,true,0,true,'id="kode_costumer"');

	$period1 = explode("-",$tgl1); 
        $period1 = $period1[2]."-".$period1[1]."-".$period1[0];
        $period2 = explode("-",$tgl2); 
        $period2 = $period2[2]."-".$period2[1]."-".$period2[0];

		$tpl->assign(array(
    		'vtgl1'         => $tgl1,
    		'vtgl2'         => $tgl2,
    		'VCB_COSTUMER'  => $cmbcost,
            'SV_INVOICE'    => $invoice,
            'IS_CHECKED'    => ($is_paid=='1')?'checked="checked"':'',
            'listing'       => ($prn == 't')? 'print' : 'listing',
            'VKETPERIODE'   => ($prn == 't' || $excel == 't')? $base->getLang('Periode : ').$dp->isodate2stringina($period1).' s/d '.$dp->isodate2stringina($period2) : '',
            'ACTION'		=> '?mod=report_ar&cmd=rep_manual_jurnal_ar&'.MYSID,
            'mod_excel'     => '?mod=report_ar_nh&cmd=rep_manual_jurnal_ar&'.MYSID,
            'sid'           => MYSID,
		));
		if($this->get_var('is_show') == 't'){
			$tpl->assign('SHWGRID', '');
            $op_where = "";
      
            if($kode_costumer!='')
                $op_where .= " AND a.coid=$kode_costumer ";
            
            if($invoice!='')
                $op_where .= " AND a.mynote='$invoice' ";
            
            if(($tgl1!='') AND ($tgl2!=''))
                $op_where .= " AND DATE(a.duedate) BETWEEN DATE('$tgl1') AND DATE('$tgl2') ";
                
    		//query utama
            $sql = "SELECT DISTINCT a.gaaid, a.coid, DATE(a.mydate) AS tgl_inv, TO_CHAR(a.duedate, 'DD-MM-yyyy') AS duedate 
                              , format_inv(a.ref_id,a.mydate) AS apcode ,a.mynote , co.kode_costumer, co.nama_costumer||' -- '||co.kode_costumer AS coname
                              ,a.myamount as amount,a.myamount_curr,a.ppn_amount
                              ,(a.myamount+a.ppn_amount) AS original, ((a.myamount+a.ppn_amount)-a.total_payment) AS outstanding
                              --- NYARI SALDO PER TGL PEMBAYARAN
                    		  ,(COALESCE((a.myamount+a.ppn_amount),0) - COALESCE((SELECT sum(bb.debet)
                                        FROM cashbank_inoutdetail bb
                                        INNER JOIN cashbank_inout cc on bb.cbiid=cc.cbiid
                                        WHERE cc.cbitype=2 and cc.cbistatus=4 AND bb.ref_id = a.gaaid AND bb.create_time <= b.paytime 
                                        ),0) ) as saldo
                              ,b.paytime 
                              ,COALESCE(a.total_payment,0) as total_payment
                              ,(COALESCE((a.myamount+a.ppn_amount),0) - COALESCE(pn.credit,0) + COALESCE(ph.debet,0)) as dpp
                              ,COALESCE(pn.credit,0) as ppn,COALESCE(ph.debet,0) as pph
                              ,b.payed,DATE(c.trans_date) as pay_date, b.cbidate,b.cbinote as keterangan
                              ,pn.coaid as coaid_pn,pn.detailnote as ket_ppn,ph.coaid as coaid_ph,ph.detailnote as ket_pph
                              ,(now()-a.duedate) AS up 
                    FROM mst_costumer co 
                    LEFT JOIN gl_ap_ar a ON a.coid=co.coid 
                    LEFT JOIN (SELECT bb.ref_id as gaaid, bb.cbiid, sum(bb.debet) as payed,sum(bb.debet_curr) as payed_curr, date(cc.cbidate) as cbidate,cc.cbinote,bb.create_time as paytime
                                        FROM cashbank_inoutdetail bb
                                        INNER JOIN cashbank_inout cc on bb.cbiid=cc.cbiid
                                        WHERE cc.cbitype=2 and cc.cbistatus=4 
                                        GROUP BY bb.ref_id, bb.cbiid, date(cc.cbidate),cc.cbinote,bb.create_time
                                        ) b ON b.gaaid=a.gaaid         
                    LEFT JOIN gl_trans c ON c.cbiid=b.cbiid AND c.gttid=63      
                    --- PPN
                    LEFT JOIN (SELECT x.gltid,x.coaid,x.credit,x.credit_curr,x.coid,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                    			WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.debet = 0
                            	AND (x.coaid = 4398 OR x.coaid = (SELECT data FROM configs_rs WHERE confname = 'coaid_ppn_mjar')::int)
                                ) pn ON pn.reff_id=a.gaaid AND pn.coid=a.coid
					-- PPH
                    LEFT JOIN (SELECT x.gltid,x.coaid,x.debet,x.debet_curr,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                    WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.credit = 0 
                            	AND (x.coaid = 4348 OR (x.coaid = 4342 AND x.detailnote LIKE 'Manual Jurnal AR%')) ) ph ON ph.reff_id=a.gaaid
                    WHERE a.mytype =1
                    {$op_where} 
                    --AND a.total_payment <> 0 
                    --AND c.gttid=63
                    ORDER BY co.kode_costumer,a.mynote,DATE(a.mydate),b.paytime  ASC";
    		//echo '<pre>'.$sql.'</pre>';
    		if(!empty($this->P))  $arr=$this->P;
                else if(!empty($this->Q)) $arr=$this->Q;
                
            foreach($arr as $k => $v)
            {
              if($k!='row' && $k!='mod')$add_link .= "&cmd=rep_manual_jurnal_ar&".$k."=".$v."";
            }
            $link .= $add_link;
        
            global $QUERY_STRING;
            $QUERY_STRING = $link;  
              
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            if ($excel == 't' || $prn == 't')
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
            
            if ($excel == 't' || $prn == 't')
                $tpl->assign('PREVNEXT','');
            
            if ($rs->recordCount()<1)
            {
              $tpl->assign('row','<tr><td colspan="16" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
            }
            
            
            $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
            $no = 1;
            
    		if($rs->EOF){
    			$tpl->assign('row', '<tr><td colspan=16>Data Tidak Ditemukan</td></tr>');
                $tpl->assign('VSBTOTAL_L','');
    		}else{
    		    $vjml_sub = 0;
    		    $nx = $ny = 1;
    			while(!$rs->EOF)
    			{
                    $tot_tag = $rs->fields['original'];
                    $jml_byr = $rs->fields['original'];
                    $sisa    = $rs->fields['saldo'];
                    
                    $up0 = $up1 = $up2 = $up3 = $up4 = '';
    				$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
    				//echo "sisa=".$sisa." up=".$up."<br/>";
    				if($up<=30) $up1 = $sisa;
    				elseif($up>30 && $up<=60) $up2 = $sisa;
    				elseif($up>60 && $up<=90) $up3 = $sisa;
    				else $up4 = $sisa;
                    //echo $kode_costumer."=".$rs->fields['kode_costumer']."<br/>";
    				if ($kode_costumer != $rs->fields['kode_costumer']) {
    				    $coname_lama = $coname;
                        $kode_costumer_lama = $kode_costumer;
    				    $kode_costumer  = $rs->fields['kode_costumer'];
    				    $coname = $rs->fields['coname'];
                        
                        //nyari total per perusahaan
                        $sql_tot = "SELECT sum(z.dpp) as totdpp,  sum(z.ppn) as totppn, sum(z.original) as totoriginal, sum(z.pph) as totpph
                                    FROM (
                                            SELECT co.kode_costumer, (a.myamount+a.ppn_amount) AS original
                                            ,(COALESCE((a.myamount+a.ppn_amount),0) - COALESCE(pn.credit,0) + COALESCE(ph.debet,0)) as dpp
                                            ,COALESCE(pn.credit,0) as ppn,COALESCE(ph.debet,0) as pph
                                            FROM mst_costumer co 
                                            LEFT JOIN gl_ap_ar a ON a.coid=co.coid
                                            --- PPN
                                            LEFT JOIN (SELECT x.gltid,x.coaid,x.credit,x.credit_curr,x.coid,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                                                        WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.debet = 0
                                                        AND (x.coaid = 4398 OR x.coaid = (SELECT data FROM configs_rs WHERE confname = 'coaid_ppn_mjar')::int)
                                                        ) pn ON pn.reff_id=a.gaaid AND pn.coid=a.coid
                                            -- PPH
                                            LEFT JOIN (SELECT x.gltid,x.coaid,x.debet,x.debet_curr,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                                            WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.credit = 0 
                                                        AND (x.coaid = 4348 OR (x.coaid = 4342 AND x.detailnote LIKE 'Manual Jurnal AR%')) ) ph ON ph.reff_id=a.gaaid
                                            WHERE a.mytype =1 AND co.kode_costumer = '".$kode_costumer_lama."'
                                            {$op_where} 
                                    ) z  ";
                        $rs_tot = $base->dbquery($sql_tot);
                        //echo '<pre>'.$sql_tot.'</pre>';
    					$perusahaan = "<tr style='font-family: Calibri;font-size:10pt;font-weight: bold;black: white;background: #d1d1d1;'><td colspan='16'><b>$coname</b></td></tr>";
                        if($nx!=1){
                            $sbtotal = "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='4'><b>Total $coname_lama :</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totdpp'])."</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totppn'])."</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totoriginal'])."</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totpph'])."</b></td>
                                            <td></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_bayar)."</b></td>
                                            <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_saldo)."</b></td>
                                        </tr>
                                        <tr><td colspan='16' style='height:5px' ></td></tr>";
                            $vjml_dpp = $vjml_ppn = 
                            $vjml_subtot = $vjml_pph = $vjml_bayar = 
                            $vjml_saldo  = 0;
                        }
                        $nx++;
    				}else {
    					$perusahaan = "";
                        $sbtotal    = "";
                        $vtotrow    = "";
                        $coname_lama = $coname;
    				}
                    
                    $tpl->assignDynamic('row',array(
        				'VNO'				=> $no+$num,
                        'VTGL_INV'		    => $dp->isodate2string($rs->fields['tgl_inv']),
                        'VTGL_BYR'          => ($rs->fields['pay_date'])? $dp->isodate2string($rs->fields['pay_date']) : '',
                        'VNOINV'            => $rs->fields['mynote'],
                        'VDPP'              => $this->format_money($base,$rs->fields['dpp']),
                        'VPPN'              => $this->format_money($base,$rs->fields['ppn']),
                        'VSUBTOT'           => $this->format_money($base,$rs->fields['original']),
                        'VPPH4'             => $this->format_money($base,$rs->fields['pph']),
                        'VJML'              => $this->format_money($base,$rs->fields['payed']),
                        'VSALDO'            => $this->format_money($base,$rs->fields['saldo']),
                        
                        'VKET'              => $rs->fields['keterangan'],
                        
        				'VAGING1'	        => $this->format_money($base,$up1),
                        'VAGING2'	        => $this->format_money($base,$up2),
                        'VAGING3'	        => $this->format_money($base,$up3),
                        'VAGING4'	        => $this->format_money($base,$up4),
                        //'VTOT_ROW'          => $vtotrow,
                        
                        'VSBTOTAL'          => $sbtotal,
        				'VPERUSAHAAN'		=> $perusahaan,
                        //'VSBTOTAL_TGL'      => $sbtotal_tgl,
    				));
    				$tpl->parseConcatDynamic('row'); 
                    
                    $vjml_dpp       += $rs->fields['dpp'];
                    $vjml_ppn       += $rs->fields['ppn'];
                    $vjml_subtot    += $rs->fields['original'];
                    $vjml_pph       += $rs->fields['pph'];
                    $vjml_bayar     += $rs->fields['payed'];
                    $vjml_saldo     += $rs->fields['saldo'];
                    
    				$rs->movenext();
                    $no++;
    			}
                
                //nyari total per perusahaan
                $sql_tot = "SELECT sum(z.dpp) as totdpp,  sum(z.ppn) as totppn, sum(z.original) as totoriginal, sum(z.pph) as totpph
                            FROM (
                                    SELECT co.kode_costumer, (a.myamount+a.ppn_amount) AS original
                                    ,(COALESCE((a.myamount+a.ppn_amount),0) - COALESCE(pn.credit,0) + COALESCE(ph.debet,0)) as dpp
                                    ,COALESCE(pn.credit,0) as ppn,COALESCE(ph.debet,0) as pph
                                    FROM mst_costumer co 
                                    LEFT JOIN gl_ap_ar a ON a.coid=co.coid
                                    --- PPN
                                    LEFT JOIN (SELECT x.gltid,x.coaid,x.credit,x.credit_curr,x.coid,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                                                WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.debet = 0
                                                AND (x.coaid = 4398 OR x.coaid = (SELECT data FROM configs_rs WHERE confname = 'coaid_ppn_mjar')::int)
                                                ) pn ON pn.reff_id=a.gaaid AND pn.coid=a.coid
                                    -- PPH
                                    LEFT JOIN (SELECT x.gltid,x.coaid,x.debet,x.debet_curr,y.reff_id,x.detailnote FROM gl_transdetail x , gl_trans y
                                    WHERE x.gltid=y.gltid AND x.dccid IS NULL AND x.credit = 0 
                                                AND (x.coaid = 4348 OR (x.coaid = 4342 AND x.detailnote LIKE 'Manual Jurnal AR%')) ) ph ON ph.reff_id=a.gaaid
                                    WHERE a.mytype =1 AND co.kode_costumer = '".$kode_costumer."'
                                    {$op_where} 
                            ) z  ";
                $rs_tot = $base->dbquery($sql_tot);
                
                $sbtotal_l .= "<tr style='font-family: Calibri;font-size:10pt;'><td style='text-align:right' colspan='4'><b>Total $coname_lama :</b></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totdpp'])."</b></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totppn'])."</b></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totoriginal'])."</b></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$rs_tot->fields['totpph'])."</b></td>
                                    <td></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_bayar)."</b></td>
                                    <td style='text-align:right;border-top: 1px solid;'><b>".$this->format_money($base,$vjml_saldo)."</b></td>
                                </tr>
                                <tr><td colspan='16' style='height:5px' ></td></tr>";
                $tpl->assign('VSBTOTAL_L',$sbtotal_l);
    		}
            
            
		}else{
			$tpl->assign('SHWGRID', 'none');
		}
        $this->tpl = $tpl;
    }/*}}}*/

    // -------------- END : laporan manual jurnal by cv -------------//

    function sub_rep_aging_piutang($base)/*{{{*/
	{
	//	if($this->S['userdata']->pid == 1) $base->db->debug = true;
	    $tpl = $base->_get_tpl('rep_aging_piutang_new.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));		
		$ifirm_id = $this->get_var('ifirm_id');
        $firm_member = $this->get_var('firm_member');
      
        //By: Ridwan M
        $ftid = $this->get_var('ftid');
        $rt = $base->dbQuery("select type_name, ftid from firm_type  order by lower(type_name)");
        $tipe = $rt->getMenu2('ftid', $ftid, true, false, 'class="textbox" onChange="window.location.replace(\'?mod=report_ar&cmd=rep_aging_piutang&ftid=\'+this.options[this.selectedIndex].value+\'&'.MYSID.'\')');
		$tpl->assign(array('TIPE'	=>	$tipe));
		
        
        if($ftid==''){
            $sqladd .= "";
        }else{
            $sqladd .= "where ftid = $ftid";
        }

      
        
        
        $rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm  ".$sqladd." ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' id="ifirm_id"');

		$rsFilterTgl = $base->dbquery("SELECT 'Tgl. Invoice', 'f.mydate' /*UNION ALL SELECT 'Tgl. Kirim', 'f.mydate'*/ UNION ALL SELECT 'Tgl. Due Date', 'f.duedate'");
		$cbFilterTanggal = $rsFilterTgl->getMenu2('filter_tgl',$this->get_var('filter_tgl', 'f.mydate'),true,false,0,' class="textbox" id="filter_tgl"');

		$rsOrderByTanggal = $base->dbquery("SELECT 'Tgl. Invoice', 'a.mydate' UNION ALL /*SELECT 'Tgl. Kirim', 'a.mydate' UNION ALL*/ SELECT 'Tgl. Due Date', 'a.duedate'");
		$cbOrderByTanggal = $rsOrderByTanggal->getMenu2('orderby_tgl',$this->get_var('orderby_tgl', 'a.mydate'),true,false,0,' class="textbox" id="orderby_tgl"');

		$tpl->assign(array(
		'TITLE' 			=> $base->getLang('Laporan Umur Piutang Pasien Instansi'), 
		'SORT' 				=> $base->getLang('Diurut Berdasarkan'),
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
		'CBPR' => $cmbcomp,
        'firm_member' => $this->get_var('firm_member',-1),
	'cbTanggal' => $cbFilterTanggal,
        'cbOrderByTanggal' => $cbOrderByTanggal,
        'SID' => MYSID
		));
		if($this->get_var('is_show') == 't'){
			$this->_rep_aging_piutang_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}
        $this->tpl = $tpl;
    }

    function _rep_aging_piutang_grid ($base, $prn = '_grid') /*{{{*/
  	{
  		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    	$tpl = $base->_get_tpl('rep_aging_piutang'.$prn.'_new.html');

    	$dp = New DateParse;
    	$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		// $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
        $firm_member = $this->get_var('firm_member');
		$filter_tgl = $this->get_var('filter_tgl', 'f.mydate');
		$orderby_tgl = $this->get_var('orderby_tgl', 'f.mydate');
		$ftid = $this->get_var('ftid');
		$print = $this->get_var('prn');

        if ($firm_member) $addSql = $firm_member != '' ? "AND f.coid = ".$firm_member : "";
        else $addSql = $ifirm_id != '' ? "AND f.coid = ".$ifirm_id : "";

        if ($ftid != '') $addSql2 = " AND g.ftid = ".$ftid;

		$mydatex1 = explode('-', $tgl1);
		// $mydatex2 = explode('-', $tgl2);

		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		// $mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

		// query utama
		$sql = "SELECT *
				FROM (SELECT f.invoice_num, f.myamount, g.ifirm_name, g.ifirmg_id, h.group_firm,
				        (CASE WHEN f.coid IN ($ifirm_bpjs) THEN
				            ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0)))
				        ELSE
				            ROUND(SUM(e.invoice_value))
				        END) AS totag, f.coid, f.tgl_ar, i.ifirm_name AS perusahaan,
				        -- ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0) - COALESCE(e.dp_reversed, 0))) AS sisa,
				        ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0) - COALESCE(aa.pay, 0))) AS sisa,
				        SUM(COALESCE(e.dp_reversed, 0)) AS receive_payment, f.gaaid, f.mydate, f.create_time, f.duedate,
				        -- ('$tgl1' - COALESCE(f.tgl_ar, f.mydate)) AS up
                		('$tgl1' - f.duedate) AS up, g.plafon -- roh
				    FROM bill_patient a, person b, regpatient c
            		LEFT JOIN insurance_firm i ON c.firm_member = i.ifirm_id, gl_ap_ar f
				    JOIN gl_ar_ap_jo e ON e.gaaid = f.gaaid
				    JOIN insurance_firm g ON g.ifirm_id = f.coid
				    LEFT JOIN insurance_firm_group h ON g.ifirmg_id = h.ifirmg_id
				    LEFT JOIN (
				    	SELECT b.regpid, b.reff_id, SUM(b.credit - b.debet) AS pay
						FROM gl_trans a
						JOIN gl_transdetail b ON a.gltid = b.gltid
						WHERE a.is_posted = 't' AND a.gttid = 21 AND b.reff_id NOTNULL AND DATE(a.trans_date) <= '$mydatesql1'
						AND b.regpid IS NOT NULL
						GROUP BY b.regpid, b.reff_id
				    ) aa ON e.gajid = aa.reff_id
				    WHERE DATE($filter_tgl) <= '$mydatesql1'
				        AND a.regpid = c.regpid
				        AND b.pid = c.pid 
				        AND a.bpid IS NOT NULL
				        AND a.regpid = c.regpid
				        $addSql $addSql2
				        AND e.bpid = a.bpid
				        AND e.gaaid = f.gaaid
				        AND f.coid = g.ifirm_id
				    GROUP BY f.invoice_num, f.myamount, f.gaaid, f.coid, f.tgl_ar, g.ifirm_name, g.ifirmg_id, h.group_firm,
                	f.mydate, f.create_time, f.duedate, g.plafon, perusahaan) a
				WHERE a.sisa <> 0
				ORDER BY a.group_firm, a.ifirm_name, $orderby_tgl";

		if ($prn == '_prn')
		{
			$rs = $base->dbQuery($sql);
			$no = 1;
		}
		else
		{
			$rss = $base->db->Execute($sql);
    		// $count_row = $rss->RecordCount();
			$p = new TeraNavbar($base);
			$maxnum = $base->kcfg['maxnum'];
			$rsn = $rs = $p->Execute($sql, $maxnum, $maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");

			if ($count_row > $base->kcfg['maxnum'])
			{
			    for ($y = 0; $y < count($links); $y++)
			    	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			}
			else
				$tpl->assign('PREVNEXT', '');

			$no = ($this->get_var('row', 0) * 20) + 1;
		}

		if ($rs->EOF)
		{
			$tpl->assign('row', '<tr><td colspan="16">Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L', '');
            $tpl->assign('VSBTOTAL_L_GROUP', '');
		}
		else
		{
		    $vjml_sub = 0;
		    $ng = $nx = $ny = $nx_ = 1;
		    while (!$rs->EOF)
		    {
                $sisa_ = $rs->fields['sisa'];

				if ($ifirmid_ != $rs->fields['coid'])
				{
				    $ifirmid_ = $rs->fields['coid'];
				    if ($rs->fields['plafon'] != '')
				    {
						if ($rs->fields['plafon'] < $vjml_tot_row) $color_ifirm[$ifirmid_] = "salmon";
						else $color_ifirm[$ifirmid_] = "";
					}
					else $color_ifirm[$ifirmid_] = "";

                    if ($nx_ != 1)
                        $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa0 = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;

                    $nx_++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";

                $vjml_tot_row += $rs->fields['sisa'];
		    	$rs->MoveNext();
		    }

		    $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa0 = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
		    $rs->MoveFirst();

			while (!$rs->EOF)
			{
                $tot_tag = $rs->fields['myamount'];
                $jml_byr = $rs->fields['myamount'];
                $sisa = $rs->fields['sisa'];
                $up0 = $up1 = $up2 = $up3 = $up4 = $up5 = '';
				$up = $rs->fields['up'] == '00:00:00' ? 0 : trim($rs->fields['up'], 'days');

				if ($up <= 0) $up0 = $sisa;
				elseif ($up <= 30) $up1 = $sisa;
				elseif ($up > 30 && $up <= 60) $up2 = $sisa;
				elseif ($up > 60 && $up <= 90) $up3 = $sisa;
				elseif ($up > 90 && $up <= 120) $up4 = $sisa;
				else $up5 = $sisa;

				if ($ifirmg_id != $rs->fields['ifirmg_id'])
				{
					$ifirmg_lama = $group_firm;
				    $ifirmg_id = $rs->fields['ifirmg_id'];
				    $group_firm = $rs->fields['group_firm'];
					$group = "<tr style='font-family: Calibri; font-size: 10pt; font-weight: bold; black: white; background: #d1d1d1;'><td colspan='16'><b>$group_firm</b></td></tr>";

					if ($ng != 1)
                    {
                        $sbtotal_group = "<tr style='font-family: Calibri; font-size: 10pt;'><td style='text-align: right;' colspan='6'><b>Total $ifirmg_lama :</b></td>
                        					<td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar_group)."</b></td>
	                                        <td></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa0_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row_group)."</b></td>
                                    	</tr>";

                        $vjml_tot_tag_group = $vjml_jml_bayar_group = $vjml_sisa0_group = $vjml_sisa1_group = $vjml_sisa2_group = $vjml_sisa3_group = $vjml_sisa4_group = $vjml_sisa5_group = $vjml_tot_row_group = 0;
                    }

                    $ng++;
				}
				else
					$group = $sbtotal_group = "";

				if ($ifirmid != $rs->fields['coid'])
				{
					$color = $color_ifirm[$ifirmid];
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid = $rs->fields['coid'];
				    $ifirm_name = $rs->fields['ifirm_name'];
					$perusahaan = "<tr style='font-family: Calibri; font-size: 10pt; font-weight: bold; black: white; background: #d1d1d1;'><td colspan='16'><b>$ifirm_name</b></td></tr>";

                    if ($nx != 1)
                    {
                        $sbtotal = "<tr style='font-family: Calibri; font-size: 10pt;background-color:".$color.";'><td style='text-align: right;' colspan='6'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar)."</b></td>
                                        <td></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa0)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row)."</b></td>
                                    </tr>";

                        $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa0 = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
                    }

                    $nx++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";

                if ($rs->fields['receive_payment'] != "")
                {
                    $tglbyr = $base->dbGetOne("SELECT MAX(a.trans_date)
                    							FROM gl_trans a
                    							INNER JOIN gl_transdetail b ON a.gltid = b.gltid AND a.gttid = 21
                    								AND b.reff_id IN (SELECT gajid FROM gl_ar_ap_jo WHERE gaaid = ".$rs->fields['gaaid'].")");
                }
                else
                    $tglbyr = "";

                $tpl->assignDynamic('row', array(
					'VNO'				=> $no++,
                  'VFIRM_MEMBER'    => $rs->fields['perusahaan'],
	                // 'VTGL_INV'			=> substr($dp->dbtstamp2stringlong($rs->fields['create_time']), 0, -3),
	                'VTGL_KIRIM'		=> $rs->fields['tgl_ar'] == '' ? '' : $dp->dbtstamp2string($rs->fields['tgl_ar']),
					'VTGL_INV'			=> substr($dp->dbtstamp2stringlong($rs->fields['mydate']), 0, -3),
	                'VTGL_JT'		    => substr($dp->dbtstamp2stringlong($rs->fields['duedate']), 0, -3),
	                'VNOINV'            => $rs->fields['invoice_num'],

	                'VTOT_TAG'	        => $this->format_money($base, $rs->fields['totag']),
	                'VJML_BYR'	        => $this->format_money($base, $rs->fields['receive_payment']),
	                'VTGL_BYR'		    => $tglbyr == "" ? "" : substr($dp->dbtstamp2stringlong($tglbyr), 0, -3),

					'VJML0'	            => $this->format_money($base, $up0),
					'VJML1'	            => $this->format_money($base, $up1),
	                'VJML2'	            => $this->format_money($base, $up2),
	                'VJML3'	            => $this->format_money($base, $up3),
	                'VJML4'	            => $this->format_money($base, $up4),
	                'VJML5'	            => $this->format_money($base, $up5),
	                'VTOT_ROW'          => $vtotrow,

	                'VSBTOTAL_GROUP'	=> $sbtotal_group,
	                'VSBTOTAL'          => $sbtotal,
					'VGROUP'			=> $group,
					'VPERUSAHAAN'		=> $perusahaan,
					'bcolor'			=> $color_ifirm[$rs->fields['coid']],
	                // 'VSBTOTAL_TGL'      => $sbtotal_tgl,
				));

                $vjml_tot_tag += $rs->fields['totag'];
                $vjml_jml_bayar += $rs->fields['receive_payment'];
                $vjml_sisa0 += $up0;
                $vjml_sisa1 += $up1;
                $vjml_sisa2 += $up2;
                $vjml_sisa3 += $up3;
                $vjml_sisa4 += $up4;
                $vjml_sisa5 += $up5;
                $vjml_tot_row += $rs->fields['sisa'];

                $vjml_tot_tag_group += $rs->fields['totag'];
                $vjml_jml_bayar_group += $rs->fields['receive_payment'];
                $vjml_sisa0_group += $up0;
                $vjml_sisa1_group += $up1;
                $vjml_sisa2_group += $up2;
                $vjml_sisa3_group += $up3;
                $vjml_sisa4_group += $up4;
                $vjml_sisa5_group += $up5;
                $vjml_tot_row_group += $rs->fields['sisa'];

				/*
				$vjml_tot_tag_akhir += $vjml_tot_tag;
                $vjml_jml_bayar_akhir += $vjml_jml_bayar;
                $vjml_sisa0_akhir += $vjml_sisa0;
                $vjml_sisa1_akhir += $vjml_sisa1;
                $vjml_sisa2_akhir += $vjml_sisa2;
                $vjml_sisa3_akhir += $vjml_sisa3;
                $vjml_sisa4_akhir += $vjml_sisa4;
                $vjml_tot_row_akhir += $vjml_tot_row;
                */

        		$vjml_tot_tag_akhir += $rs->fields['totag'];
                $vjml_jml_bayar_akhir += $rs->fields['receive_payment'];
                $vjml_sisa0_akhir += $up0;
                $vjml_sisa1_akhir += $up1;
                $vjml_sisa2_akhir += $up2;
                $vjml_sisa3_akhir += $up3;
                $vjml_sisa4_akhir += $up4;
                $vjml_sisa5_akhir += $up5;
                $vjml_tot_row_akhir += $rs->fields['sisa'];

                $coid = $rs->fields['coid'];

                $tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}

            $sbtotal_l .= "<tr style='font-family: Calibri; font-size: 10pt;background-color:".$color_ifirm[$coid].";'><td style='text-align: right;' colspan='6'><b>Total $ifirm_name :</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar)."</b></td>
                                <td></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa0)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5)."</b></td>
                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row)."</b></td>
							</tr>";

			$sbtotal_l_group .= "<tr style='font-family: Calibri; font-size: 10pt;'><td style='text-align: right;' colspan='6'><b>Total $group_firm :</b></td>
									<td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar_group)."</b></td>
                                    <td></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa0_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5_group)."</b></td>
                                    <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row_group)."</b></td>
								</tr>";

            $tpl->assign(array(
            	'VSBTOTAL_L'		=> $sbtotal_l,
            	'VSBTOTAL_L_GROUP'	=> $sbtotal_l_group,
            ));
		}

        if ($prn == '_prn')
        {
            $tpl->assign(array(
	            'TTOT_TAG'	=> $this->format_money($base, $vjml_tot_tag_akhir),
	            'TJML_BYR'	=> $this->format_money($base, $vjml_jml_bayar_akhir),
				'TJML0'		=> $this->format_money($base, $vjml_sisa0_akhir),
				'TJML1'		=> $this->format_money($base, $vjml_sisa1_akhir),
	            'TJML2'		=> $this->format_money($base, $vjml_sisa2_akhir),
	            'TJML3'		=> $this->format_money($base, $vjml_sisa3_akhir),
	            'TJML4'		=> $this->format_money($base, $vjml_sisa4_akhir),
	            'TJML5'		=> $this->format_money($base, $vjml_sisa5_akhir),
	            'TTOT_ROW'	=> $this->format_money($base, $vjml_tot_row_akhir),
            ));
        }
        else
            $tpl->assign('PRNLINK', str_replace("mod=report_ar", "mod=report_ar_nh",  str_replace("cmd=rep_aging_piutang", "cmd=rep_aging_piutang_prn", $_SERVER['REQUEST_URI'])));

		$tpl->assign(array(
			'tgl1' 				=> $tgl1,
			'tgl2' 				=> $tgl2,
	        'ifirm_id' 			=> $ifirm_id,
			'Perusahaan'		=> $base->getLang('Perusahaan'),
			'CARI'				=> $base->getLang('Cari'),
			'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
			'NOBILL'			=> $base->getLang('No. Bill'),
			'RM'				=> $base->getLang('No.RM'),
			'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
			'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
			'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
			'SISA_PASIEN'		=> $base->getLang('Pasien'),
			'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
			'SALDO'				=> $base->getLang('Saldo Perusahaan'),
			'VONLOAD'	        => $print == 't' ? 'window.print();' : '',
			'SID'				=> MYSID,
		));

    	$this->tpl = $tpl;
	} /*}}}*/

	function sub_rep_aging_piutang_prn($base)/*{{{*/
	{
	    $this->_rep_aging_piutang_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_aging_piutang.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }

    function sub_rep_pembayaran ($base) /*{{{*/
	{
	    $tpl = $base->_get_tpl('rep_pembayaran_new.html');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
        $ftid = $this->get_var('ftid');

        //By: Ridwan M
        $rt = $base->dbQuery("select type_name, ftid from firm_type where ftid IN(1,3) order by lower(type_name)");
        $tipe = $rt->getMenu2('ftid', $ftid, true, false, 'class="textbox" onChange="window.location.replace(\'?mod=report_ar&cmd=rep_pembayaran&ftid=\'+this.options[this.selectedIndex].value+\'&'.MYSID.'\')');
		$tpl->assign(array('TIPE'	=>	$tipe));

        if($ftid==''){
            $sqladd .= "";
        }else{
            $sqladd .= "where ftid = $ftid";
        }        
        
        $rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm  ".$sqladd." ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' id="ifirm_id"');
        
        $tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'CBPR' => $cmbcomp,
			'TITLE'	=> $base->getLang('Laporan Pembayaran Piutang Instansi'),
			'SAMPAI'	=> $base->getLang('<b>s/d</b>'),
		));

		if($this->get_var('is_show') == 't'){
			$this->_rep_pembayaran_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}else{
			$tpl->assign('GRID', '');
		}

        $this->tpl = $tpl;
    }

    function _rep_pembayaran_grid($base, $prn='_grid')/*{{{*/
  	{
    	$tpl = $base->_get_tpl('rep_pembayaran'.$prn.'_new.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
	//    $base->db->debug = true;
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$ifirm_id = $this->get_var('ifirm_id');
		$ftid = $this->get_var('ftid');
       
        if($this->get_var('xls')=='t') $this->no_format_money = true;
        if($ifirm_id =='' && $ftid!=''){
            $addsql = " AND d.ftid=$ftid";
        }
        if($ifirm_id !=''){
            $addsql = "AND d.coid = ".$ifirm_id."";
        }

	$header_print = $this->temp_kop_surat($base);
        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
          'header_print' => ($this->get_var('xls') != 't') ?  $header_print : '',
	  'header_excel' => ($this->get_var('xls') == 't') ? $header_excel : '',
        ));
      
		$mydatex1 = explode('-',$tgl1);
		$mydatex2 = explode('-',$tgl2);
		
		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		$mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];
		//query utama                
        $sql ="SELECT a.gltid, CASE WHEN b.gttid_type=3 THEN debet ELSE 0 END AS pembayaran ,
                	   CASE WHEN b.gttid_type=2 THEN credit-debet ELSE 0 END AS diskon,
                       CASE WHEN b.gttid_type=1 THEN credit ELSE 0 END AS ar,
                       b.gttid_type,c.coacode, c.coaname, b.coaid, a.trans_date AS tglbayar, d.*
                FROM gl_trans a
                INNER JOIN gl_transdetail b ON a.gltid=b.gltid
                INNER JOIN gl_coa c ON c.coaid=b.coaid
                LEFT JOIN 
                (
                	SELECT a.gajid, c.ifirm_name, b.coid, c.ftid, b.invoice_num, (CASE WHEN e.pid = 0  THEN e.nama_bebas ELSE f.name_real END) AS nama_pasien, 
                    	  (d.bill_type||' '|| d.bill_no) AS no_bill, d.bill_date, b.gaaid
                    FROM gl_ar_ap_jo a
                    INNER JOIN gl_ap_ar b ON a.gaaid=b.gaaid
                    INNER JOIN insurance_firm c ON b.coid=c.ifirm_id
                    INNER JOIN bill_patient d ON a.bpid=d.bpid
                    INNER JOIN regpatient e ON d.regpid=e.regpid
                    INNER JOIN person f ON f.pid=e.pid
                    WHERE b.mytype=101 AND a.dp_reversed <> 0
                ) d ON d.gajid=b.reff_id AND d.gaaid = b.subid
                WHERE a.gttid=21 AND DATE(a.trans_date) BETWEEN '$mydatesql1' AND '$mydatesql2' $addsql 
                ORDER BY a.trans_date, a.gltid, b.gttid_type";
		//echo '<pre>'.$sql.'</pre>';
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$no = 1;
		}else{
			
			$p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            $base->kcfg['maxnum'] = 100;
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
            else
            {
              $tpl->assign('PREVNEXT','');
            }
		}
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=15>Data Tidak Ditemukan</td></tr>');
            $tpl->assign('VSBTOTAL_L','');
		}else{
		    $vjml_sub = 0;
		    $nx = $ny = 1;
            $gltid = '';
            $saldo_akhir = 0;
			while(!$rs->EOF)
			{
				
				if ($gltid != $rs->fields['gltid'] AND $rs->fields['gttid_type']=='1') {
				    
					$perusahaan = "<tr style='font-weight: bold;black: white;background: #d1d1d1;'><td colspan='5'><b>".$rs->fields['ifirm_name']."</b></td><td>&nbsp;</td></tr>";
                    
				}else {
					$perusahaan = "";
                    $sbtotal = "";
				}
                if($rs->fields['gttid_type']=='1')
                {
                  $nominal = $this->format_money($base,$rs->fields['ar']);
                  $ket = $rs->fields['nama_pasien'];
                  $tgl_bill = date('d M Y',strtotime($rs->fields['bill_date']));
                  //if($ifirm_id!='') $saldo_akhir = $saldo_akhir+$rs->fields['ar'];
                } 
                elseif($rs->fields['gttid_type']=='2'){
                  $nominal = $this->format_money($base,$rs->fields['diskon']); 
                  $ket = "<b>POTONGAN : ".$rs->fields['coaname']."</b>"; 
                  $tgl_bill = '';
                } 
                else{
                  $nominal = "<b><u>".$this->format_money($base,$rs->fields['pembayaran'])."</u></b>";
                  $ket = "<b>PEMBAYARAN : ".$rs->fields['coaname']."</b>";
                  $tgl_bill = '';  
                  $saldo_akhir +=$rs->fields['pembayaran'];
                } 
                
				$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
                'VNAMA_PASIEN'		=> $ket,
                'VTGL_TRANS'		=> $tgl_bill,
                'VTGL_BYR'			=> date('d M Y',strtotime($rs->fields['tglbayar'])),
                'VNOINV'            => $rs->fields['invoice_num'],
                'VNOTRANS'          => $rs->fields['no_bill'],
				'VJML_BYR'	        => $nominal,//$rs->fields['tot_tagihan']),
				'VPERUSAHAAN'		=> $perusahaan,
                //'VSBTOTAL_TGL'      => $sbtotal_tgl,
				));
				$tpl->parseConcatDynamic('row');
                
                $gltid = $rs->fields['gltid'];
				$rs->movenext();
			}
		}
        $print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
        if ($prn=='_prn'){
            $tpl->assign('VTOTALL', $this->format_money($base,$saldo_akhir));
        }else{
            $tpl->assign('PRNLINK', str_replace("mod=report_ar","mod=report_ar_nh", str_replace("cmd=rep_pembayaran","cmd=rep_pembayaran_prn",$_SERVER['REQUEST_URI'])));
        }
		$tpl->assign(array(
		'tgl1' => $tgl1,
		'tgl2' => $tgl2,
        'ifirm_id'  => $ifirm_id,
		'Perusahaan'		=> $base->getLang('Perusahaan'),
		'CARI'				=> $base->getLang('Cari'),
		'TGL_BILL'			=> $base->getLang('Tanggal Bill'),
		'NOBILL'			=> $base->getLang('No. Bill'),
		'RM'				=> $base->getLang('No.RM'),
		'NAMA_PASIEN'		=> $base->getLang('Nama Pasien'),
		'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
		'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
		'SISA_PASIEN'		=> $base->getLang('Pasien'),
		'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'SALDO'				=> $base->getLang('Saldo Perusahaan'),
		'SID'				=> MYSID,
		'VONLOAD'	        => $onload,
		));
    	$this->tpl = $tpl;
	}/*}}}*/

	function sub_rep_pembayaran_prn($base)/*{{{*/
	{
	    $this->_rep_pembayaran_grid($base, '_prn');
		if ($this->get_var('xls')=='t')
		{
		    $this->no_format_money = true;
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=lap_pembayaran.xls');
		}
		$this->tpl->assign('XLSLINK', str_replace("index.php?","print_no_style.php?",$_SERVER['REQUEST_URI'].'&xls=t'));
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
    }












    /* ------------- BUAT AMBIL NILAI NYA SAJA ----------------*/

    function _rep_aging_piutang_grid_only_value ($base, $prn = '_grid',$ifirm_id,$tgl1='now()') /*{{{*/
  	{
    
    	$dp = New DateParse;

		$tgl1 = date('d-m-Y',strtotime($tgl1));
		// $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $firm_member = $this->get_var('firm_member');
		$filter_tgl = $this->get_var('filter_tgl', 'f.mydate');
		$orderby_tgl = $this->get_var('orderby_tgl', 'f.mydate');
		$ftid = $this->get_var('ftid');
		$print = $this->get_var('prn');

        if ($firm_member) $addSql = $firm_member !='' ? "AND f.coid = ".$firm_member : "";
        else $addSql = $ifirm_id !='' ? "AND f.coid = ".$ifirm_id : "";

        if ($ftid != '')
           $addSql2 = " AND g.ftid = ".$ftid;

		$mydatex1 = explode('-', $tgl1);
		// $mydatex2 = explode('-', $tgl2);

		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];
		// $mydatesql2 = $mydatex2[2].'-'.$mydatex2[1].'-'.$mydatex2[0];

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

		// query utama
		$sql = "SELECT *
				FROM (
				    SELECT f.invoice_num, f.myamount, g.ifirm_name, g.ifirmg_id, h.group_firm,
				        (CASE WHEN f.coid = 7086 THEN
				            ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0)))
				        ELSE
				            ROUND(SUM(e.invoice_value))
				        END) AS totag, f.coid,
				        ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount,0) - COALESCE(e.dp_reversed,0))) AS sisa,
				        SUM(COALESCE(e.dp_reversed, 0)) AS receive_payment, f.gaaid, f.mydate, f.create_time, f.duedate,
				        (NOW() - f.duedate) AS up, g.plafon -- roh
				    FROM bill_patient a, person b, regpatient c, gl_ap_ar f
				    JOIN gl_ar_ap_jo e ON e.gaaid = f.gaaid
				    JOIN insurance_firm g ON g.ifirm_id = f.coid
				    LEFT JOIN insurance_firm_group h ON g.ifirmg_id = h.ifirmg_id
				    WHERE DATE($filter_tgl) <= '$mydatesql1'
				        AND a.regpid = c.regpid
				        AND b.pid = c.pid 
				        AND a.bpid IS NOT NULL
				        AND a.regpid = c.regpid
				        $addSql $addSql2
				        AND e.bpid = a.bpid
				        AND e.gaaid = f.gaaid
				        AND f.coid = g.ifirm_id
				    GROUP BY f.invoice_num, f.myamount, f.gaaid, f.coid, g.ifirm_name, g.ifirmg_id, h.group_firm, f.mydate, f.create_time, f.duedate, g.plafon) a
				WHERE a.sisa <> 0
				ORDER BY a.group_firm, a.ifirm_name";

		if ($prn == '_prn')
		{
			$rs = $base->dbQuery($sql);
			$no = 1;
		}
		else
		{
			$rss = $base->db->Execute($sql);
    		// $count_row = $rss->RecordCount();
			$p = new TeraNavbar($base);
			$maxnum = $base->kcfg['maxnum'];
			$rsn = $rs = $p->Execute($sql, $maxnum, $maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");

			if ($count_row > $base->kcfg['maxnum'])
			{
			    for ($y = 0; $y < count($links); $y++)
			    	$l .= $links[$y] ."&nbsp;&nbsp;";

				
			}
			
			$no = ($this->get_var('row', 0) * 20) + 1;
		}

		if ($rs->EOF)
		{
			
		}
		else
		{
		    $vjml_sub = 0;
		    $ng = $nx = $ny = $nx_ = 1;
		    while (!$rs->EOF) {
                $sisa_ = $rs->fields['sisa'];
                
				if ($ifirmid_ != $rs->fields['coid'])
				{
				    $ifirmid_ = $rs->fields['coid'];
				    if($rs->fields['plafon'] != ''){
						if($rs->fields['plafon'] < $vjml_tot_row) $color_ifirm[$ifirmid_] = "red";
						else $color_ifirm[$ifirmid_] = "";	
					}else $color_ifirm[$ifirmid_] = "";	

                    if ($nx_ != 1)
                    { 
                        $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
                    }
                    $nx_++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";
                $vjml_tot_row += $rs->fields['sisa'];
		    	$rs->moveNext();
		    }
		    $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
		    $rs->moveFirst();
		    // var_dump($color_ifirm);
			while (!$rs->EOF)
			{
                $tot_tag = $rs->fields['myamount'];
                $jml_byr = $rs->fields['myamount'];
                $sisa = $rs->fields['sisa'];
                $up0 = $up1 = $up2 = $up3 = $up4 = $up5 = '';
				$up = $rs->fields['up'] == '00:00:00' ? 0 : trim($rs->fields['up'], 'days');

				if ($up <= 30) $up1 = $sisa;
				elseif ($up > 30 && $up <= 60) $up2 = $sisa;
				elseif ($up > 60 && $up <= 90) $up3 = $sisa;
				elseif ($up > 90 && $up <= 120) $up4 = $sisa;
				else $up5 = $sisa;


				if ($ifirmg_id != $rs->fields['ifirmg_id'])
				{
					$ifirmg_lama = $group_firm;
				    $ifirmg_id = $rs->fields['ifirmg_id'];
				    $group_firm = $rs->fields['group_firm'];
					$group = "<tr style='font-family: Calibri; font-size: 10pt; font-weight: bold; black: white; background: #d1d1d1;'><td colspan='13'><b>$group_firm</b></td></tr>";

					if ($ng != 1)
                    {
                        $sbtotal_group = "<tr style='font-family: Calibri; font-size: 10pt;'><td style='text-align: right;' colspan='4'><b>Total $ifirmg_lama :</b></td>
                        					<td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar_group)."</b></td>
	                                        <td></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5_group)."</b></td>
	                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row_group)."</b></td>
                                    	</tr>";

                        $vjml_tot_tag_group = $vjml_jml_bayar_group = $vjml_sisa1_group = $vjml_sisa2_group = $vjml_sisa3_group = $vjml_sisa4_group = $vjml_sisa5_group = $vjml_tot_row_group = 0;
                    }

                    $ng++;
				}
				else
					$group = $sbtotal_group = "";

				if ($ifirmid != $rs->fields['coid'])
				{
					$color = $color_ifirm[$ifirmid];
				    $ifirmnm_lama = $ifirm_name;
				    $ifirmid = $rs->fields['coid'];
				    $ifirm_name = $rs->fields['ifirm_name'];
					$perusahaan = "<tr style='font-family: Calibri; font-size: 10pt; font-weight: bold; black: white; background: #d1d1d1;'><td colspan='13'><b>$ifirm_name</b></td></tr>";
					
                    if ($nx != 1)
                    {
                        $sbtotal = "<tr style='font-family: Calibri; font-size: 10pt;background-color:".$color.";'><td style='text-align: right;' colspan='4'><b>Total $ifirmnm_lama :</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar)."</b></td>
                                        <td></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5)."</b></td>
                                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row)."</b></td>
                                    </tr>";

                        $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
                    }

                    $nx++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";

                if ($rs->fields['receive_payment'] != "")
                {
                    $tglbyr = $base->dbGetOne("SELECT MAX(a.trans_date)
                    							FROM gl_trans a
                    							INNER JOIN gl_transdetail b ON a.gltid = b.gltid AND a.gttid = 21
                    								AND b.reff_id IN (SELECT gajid FROM gl_ar_ap_jo WHERE gaaid = ".$rs->fields['gaaid'].")");
                }
                else
                    $tglbyr = "";

                $vjml_tot_tag += $rs->fields['totag'];
                $vjml_jml_bayar += $rs->fields['receive_payment'];
                $vjml_sisa1 += $up1;
                $vjml_sisa2 += $up2;
                $vjml_sisa3 += $up3;
                $vjml_sisa4 += $up4;
                $vjml_sisa5 += $up5;
                $vjml_tot_row += $rs->fields['sisa'];

                $vjml_tot_tag_group += $rs->fields['totag'];
                $vjml_jml_bayar_group += $rs->fields['receive_payment'];
                $vjml_sisa1_group += $up1;
                $vjml_sisa2_group += $up2;
                $vjml_sisa3_group += $up3;
                $vjml_sisa4_group += $up4;
                $vjml_sisa5_group += $up5;
                $vjml_tot_row_group += $rs->fields['sisa'];

				/*
				$vjml_tot_tag_akhir += $vjml_tot_tag;
                $vjml_jml_bayar_akhir += $vjml_jml_bayar;
                $vjml_sisa1_akhir += $vjml_sisa1;
                $vjml_sisa2_akhir += $vjml_sisa2;
                $vjml_sisa3_akhir += $vjml_sisa3;
                $vjml_sisa4_akhir += $vjml_sisa4;
                $vjml_tot_row_akhir += $vjml_tot_row;
                */

        		$vjml_tot_tag_akhir += $rs->fields['totag'];
                $vjml_jml_bayar_akhir += $rs->fields['receive_payment'];
                $vjml_sisa1_akhir += $up1;
                $vjml_sisa2_akhir += $up2;
                $vjml_sisa3_akhir += $up3;
                $vjml_sisa4_akhir += $up4;
                $vjml_sisa5_akhir += $up5;
                $vjml_tot_row_akhir += $rs->fields['sisa'];
                $coid = $rs->fields['coid'];
              
				$rs->MoveNext();
			}

		}

     	

     	return $vjml_tot_row_akhir;
	} /*}}}*/


	/*--------------- END -----------------------*/

	function sub_aging_ar_tanggal_terima($base)
	{
		$tpl = $base->_get_tpl('rep_aging_piutang_tanggal_terima.html');

		$is_excel = $this->get_var('mode') == 'is_excel';

		if ($is_excel){
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rep_aging_piutang_tanggal_terima.xls');
			$tpl = $base->_get_tpl('rep_aging_piutang_tanggal_terima_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

			$this->no_format_money = true;
	}

  	$dp 					= New DateParse;
  	$tpl->defineDynamicBlock('row');

		$tgl1 				= $this->get_var('tgl1', date('d-m-Y'));
		$ifirm_id 		= $this->get_var('ifirm_id');
    $firm_member 	= $this->get_var('firm_member');
		$filter_tgl 	= $this->get_var('filter_tgl', 'f.tgl_ar');
		$orderby_tgl 	= $this->get_var('orderby_tgl', 'a.tgl_ar');
		$ftid 				= $this->get_var('ftid');
		$print 				= $this->get_var('prn');

		$header_print = $this->temp_kop_surat($base);
                $header_excel = $this->temp_kop_excel($base);
                $tpl->assign(array(
                        'header_print' => ($is_excel) ? $header_print : '',
                        'header_excel' => ($is_excel) ? $header_excel : '',
                        'PERIODE' => 'Periode: sampai dengan tanggal: '.$tgl1,
                ));

    if ($firm_member) $addSql = $firm_member !='' ? "AND f.coid = ".$firm_member : "";
    else $addSql = $ifirm_id !='' ? "AND f.coid = ".$ifirm_id : "";

    if ($ftid != '')
      $addSql2 = " AND g.ftid = ".$ftid;

		$mydatex1 = explode('-', $tgl1);

		$mydatesql1 = $mydatex1[2].'-'.$mydatex1[1].'-'.$mydatex1[0];

		# query utama
		$sql = "SELECT *
						FROM (
						    SELECT f.invoice_num, f.myamount, g.ifirm_name, g.ifirmg_id, h.group_firm,
						        (CASE WHEN f.coid = 7086 THEN
						            ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0)))
						        ELSE
						            ROUND(SUM(e.invoice_value))
						        END) AS totag, f.coid,
						        ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount,0) - COALESCE(e.dp_reversed,0))) AS sisa,
						        SUM(COALESCE(e.dp_reversed, 0)) AS receive_payment, f.gaaid, f.mydate, f.create_time, f.duedate,
						        (NOW() - f.duedate) AS up, g.plafon, f.tgl_ar
						    FROM bill_patient a, person b, regpatient c, gl_ap_ar f
						    JOIN gl_ar_ap_jo e ON e.gaaid = f.gaaid
						    JOIN insurance_firm g ON g.ifirm_id = f.coid
						    LEFT JOIN insurance_firm_group h ON g.ifirmg_id = h.ifirmg_id
						    WHERE DATE($filter_tgl) <= '$mydatesql1'
						        AND a.regpid = c.regpid
						        AND b.pid = c.pid 
						        AND a.bpid IS NOT NULL
						        AND a.regpid = c.regpid
						        $addSql $addSql2
						        AND e.bpid = a.bpid
						        AND e.gaaid = f.gaaid
						        AND f.coid = g.ifirm_id
						    GROUP BY f.invoice_num, f.myamount, f.gaaid, f.coid, g.ifirm_name, g.ifirmg_id, h.group_firm, f.mydate, f.create_time, f.duedate, g.plafon, f.tgl_ar) a
						WHERE a.sisa <> 0
						ORDER BY a.group_firm, a.ifirm_name, $orderby_tgl";

		if ($prn == '_prn'|| $is_excel)
		{
			$rs = $base->dbQuery($sql);
			$no = 1;
		}
		else
		{
			$rss = $base->db->Execute($sql);
			$count_row = $rss->RecordCount();

			$p = new TeraNavbar($base);
			$maxnum = $base->kcfg['maxnum'];
			$rsn = $rs = $p->Execute($sql, $maxnum, $maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");

			if ($count_row > $base->kcfg['maxnum'])
			{
		    for ($y = 0; $y < count($links); $y++)
		    	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			}
			else
				$tpl->assign('PREVNEXT', '');

			$no = ($this->get_var('row', 0) * 20) + 1;
		}

		if ($rs->EOF)
		{
			$tpl->assign('row', '<tr><td colspan="15">Data Tidak Ditemukan</td></tr>');
      $tpl->assign('VSBTOTAL_L', '');
      $tpl->assign('VSBTOTAL_L_GROUP', '');
		}
		else
		{
	    $vjml_sub = 0;
	    $ng = $nx = $ny = $nx_ = 1;

	    while (!$rs->EOF)
	    {
        $sisa_ = $rs->fields['sisa'];
              
				if ($ifirmid_ != $rs->fields['coid'])
				{
			    $ifirmid_ = $rs->fields['coid'];
			    
			    if($rs->fields['plafon'] != '')
			    {
						if($rs->fields['plafon'] < $vjml_tot_row) $color_ifirm[$ifirmid_] = "red";
						else $color_ifirm[$ifirmid_] = "";	
					}
					else
						$color_ifirm[$ifirmid_] = "";	

          if ($nx_ != 1)
          { 
            $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
          }
          $nx_++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";
        
        $vjml_tot_row += $rs->fields['sisa'];
	    	$rs->moveNext();
	    }

	    $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
	    $rs->moveFirst();

			while (!$rs->EOF)
			{
        $tot_tag = $rs->fields['myamount'];
        $jml_byr = $rs->fields['myamount'];
        $sisa = $rs->fields['sisa'];
        $up0 = $up1 = $up2 = $up3 = $up4 = $up5 = '';
				$up = $rs->fields['up'] == '00:00:00' ? 0 : trim($rs->fields['up'], 'days');

				if ($up <= 30) $up1 = $sisa;
				elseif ($up > 30 && $up <= 60) $up2 = $sisa;
				elseif ($up > 60 && $up <= 90) $up3 = $sisa;
				elseif ($up > 90 && $up <= 120) $up4 = $sisa;
				else $up5 = $sisa;

				if ($ifirmg_id != $rs->fields['ifirmg_id'])
				{
					$ifirmg_lama = $group_firm;
			    $ifirmg_id = $rs->fields['ifirmg_id'];
			    $group_firm = $rs->fields['group_firm'];
					$group = "<tr style='font-weight: bold; black: white; background: #d1d1d1;'><td colspan='14'><b>$group_firm</b></td></tr>";

					if ($ng != 1)
          {
              $sbtotal_group = "<tr>
              										<td style='text-align: right;' colspan='5'><b>Total $ifirmg_lama :</b></td>
              										<td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar_group)."</b></td>
	                                <td></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5_group)."</b></td>
	                                <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row_group)."</b></td>
                          			</tr>";

              $vjml_tot_tag_group = $vjml_jml_bayar_group = $vjml_sisa1_group = $vjml_sisa2_group = $vjml_sisa3_group = $vjml_sisa4_group = $vjml_sisa5_group = $vjml_tot_row_group = 0;
          }

          $ng++;
				}
				else
					$group = $sbtotal_group = "";

				if ($ifirmid != $rs->fields['coid'])
				{
					$color = $color_ifirm[$ifirmid];
			    $ifirmnm_lama = $ifirm_name;
			    $ifirmid = $rs->fields['coid'];
			    $ifirm_name = $rs->fields['ifirm_name'];
					$perusahaan = "<tr style='font-weight: bold; black: white; background: #d1d1d1;'><td colspan='14'><b>$ifirm_name</b></td></tr>";
					
          if ($nx != 1)
          {
            $sbtotal = "<tr style='background-color:".$color.";'>
            							<td style='text-align: right;' colspan='5'><b>Total $ifirmnm_lama :</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar)."</b></td>
                          <td></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5)."</b></td>
                          <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row)."</b></td>
                        </tr>";

            $vjml_tot_tag = $vjml_jml_bayar = $vjml_sisa1 = $vjml_sisa2 = $vjml_sisa3 = $vjml_sisa4 = $vjml_sisa5 = $vjml_tot_row = 0;
          }

          $nx++;
				}
				else
					$perusahaan = $sbtotal = $vtotrow = "";


        if ($rs->fields['receive_payment'] != "")
        {
            $tglbyr = $base->dbGetOne("SELECT MAX(a.trans_date)
						            							 FROM gl_trans a
						            							 INNER JOIN gl_transdetail b ON a.gltid = b.gltid AND a.gttid = 21
						            								AND b.reff_id IN (SELECT gajid FROM gl_ar_ap_jo WHERE gaaid = ".$rs->fields['gaaid'].")");
        }
        else
            $tglbyr = "";


        $tpl->assignDynamic('row', array(
					'VNO'								=> $no++,
					'VTGL_INV'					=> substr($dp->dbtstamp2stringlong($rs->fields['mydate']), 0, -3),
					'VTGL_TERIMA'				=> substr($dp->dbtstamp2stringlong($rs->fields['tgl_ar']), 0, -3),
          'VTGL_JT'		    		=> substr($dp->dbtstamp2stringlong($rs->fields['duedate']), 0, -3),
          'VNOINV'            => $rs->fields['invoice_num'],

          'VTOT_TAG'	        => $this->format_money($base, $rs->fields['totag']),
          'VJML_BYR'	        => $this->format_money($base, $rs->fields['receive_payment']),
          'VTGL_BYR'		    	=> $tglbyr == ""? "" : substr($dp->dbtstamp2stringlong($tglbyr), 0, -3),

					'VJML1'	            => $this->format_money($base, $up1),
          'VJML2'	            => $this->format_money($base, $up2),
          'VJML3'	            => $this->format_money($base, $up3),
          'VJML4'	            => $this->format_money($base, $up4),
          'VJML5'	            => $this->format_money($base, $up5),
          'VTOT_ROW'          => $vtotrow,

          'VSBTOTAL_GROUP'		=> $sbtotal_group,
          'VSBTOTAL'          => $sbtotal,
					'VGROUP'						=> $group,
					'VPERUSAHAAN'				=> $perusahaan,
					'bcolor'						=> $color_ifirm[$rs->fields['coid']],
				));

        $vjml_tot_tag 	+= $rs->fields['totag'];
        $vjml_jml_bayar += $rs->fields['receive_payment'];
        $vjml_sisa1 		+= $up1;
        $vjml_sisa2 		+= $up2;
        $vjml_sisa3 		+= $up3;
        $vjml_sisa4 		+= $up4;
        $vjml_sisa5 		+= $up5;
        $vjml_tot_row 	+= $rs->fields['sisa'];

        $vjml_tot_tag_group 	+= $rs->fields['totag'];
        $vjml_jml_bayar_group += $rs->fields['receive_payment'];
        $vjml_sisa1_group 		+= $up1;
        $vjml_sisa2_group 		+= $up2;
        $vjml_sisa3_group 		+= $up3;
        $vjml_sisa4_group 		+= $up4;
        $vjml_sisa5_group 		+= $up5;
        $vjml_tot_row_group 	+= $rs->fields['sisa'];

    		$vjml_tot_tag_akhir 	+= $rs->fields['totag'];
        $vjml_jml_bayar_akhir += $rs->fields['receive_payment'];
        $vjml_sisa1_akhir 		+= $up1;
        $vjml_sisa2_akhir 		+= $up2;
        $vjml_sisa3_akhir 		+= $up3;
        $vjml_sisa4_akhir 		+= $up4;
        $vjml_sisa5_akhir 		+= $up5;
        $vjml_tot_row_akhir 	+= $rs->fields['sisa'];
        $coid = $rs->fields['coid'];

        $tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}

      $sbtotal_l .= "<tr style='background-color:".$color_ifirm[$coid].";'>
      									<td style='text-align: right;' colspan='4'><b>Total $ifirm_name :</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar)."</b></td>
                        <td></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5)."</b></td>
                        <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row)."</b></td>
										</tr>";

			$sbtotal_l_group .= "<tr>
															<td style='text-align: right;' colspan='4'><b>Total $group_firm :</b></td>
															<td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_tag_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_jml_bayar_group)."</b></td>
                              <td></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa1_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa2_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa3_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa4_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_sisa5_group)."</b></td>
                              <td style='text-align: right; border-top: 1px solid;'><b>".$this->format_money($base, $vjml_tot_row_group)."</b></td>
													</tr>";

      $tpl->assign(array(
      	'VSBTOTAL_L'				=> $sbtotal_l,
      	'VSBTOTAL_L_GROUP'	=> $sbtotal_l_group,
      ));
		}

    if ($prn == '_prn')
    {
        $tpl->assign(array(
          'TTOT_TAG'	=> $this->format_money($base, $vjml_tot_tag_akhir),
          'TJML_BYR'	=> $this->format_money($base, $vjml_jml_bayar_akhir),
					'TJML1'			=> $this->format_money($base, $vjml_sisa1_akhir),
          'TJML2'			=> $this->format_money($base, $vjml_sisa2_akhir),
          'TJML3'			=> $this->format_money($base, $vjml_sisa3_akhir),
          'TJML4'			=> $this->format_money($base, $vjml_sisa4_akhir),
          'TJML5'			=> $this->format_money($base, $vjml_sisa5_akhir),
          'TTOT_ROW'	=> $this->format_money($base, $vjml_tot_row_akhir),
        ));
    }
    else
        $tpl->assign('PRNLINK', str_replace("mod=report_ar", "mod=report_ar_nh",  str_replace("cmd=rep_aging_piutang", "cmd=rep_aging_piutang_prn", $_SERVER['REQUEST_URI'])));


    $rt = $base->dbQuery("SELECT type_name, ftid FROM firm_type  ORDER BY LOWER(type_name)");
    $tipe = $rt->getMenu2('ftid', $ftid, true, false, 'class="textbox" onChange="window.location.replace(\'?mod=report_ar&cmd=rep_aging_piutang&ftid=\'+this.options[this.selectedIndex].value+\'&'.MYSID.'\')');

    if($ftid=='')
      $sqladd .= "";
    else
      $sqladd .= " WHERE ftid = $ftid ";

    $rscmb = $base->dbquery("SELECT ifirm_name, ifirm_id FROM insurance_firm  ".$sqladd." ORDER by ifirm_name");
		$cmbcomp = $rscmb->getmenu2('ifirm_id',$ifirm_id,true,false,0,' id="ifirm_id"');

		# $rsFilterTgl = $base->dbquery("SELECT 'Tgl. Invoice', 'f.mydate' UNION ALL SELECT 'Tgl. Due Date', 'f.duedate'");
		# $cbFilterTanggal = $rsFilterTgl->getMenu2('filter_tgl',$this->get_var('filter_tgl', 'f.mydate'),true,false,0,' class="textbox" id="filter_tgl"');

		# $rsOrderByTanggal = $base->dbquery("SELECT 'Tgl. Invoice', 'a.mydate' UNION ALL /*SELECT 'Tgl. Kirim', 'a.mydate' UNION ALL*/ SELECT 'Tgl. Due Date', 'a.duedate'");
		# $cbOrderByTanggal = $rsOrderByTanggal->getMenu2('orderby_tgl',$this->get_var('orderby_tgl', 'a.mydate'),true,false,0,' class="textbox" id="orderby_tgl"');

		$tpl->assign(array(
			'tgl1' 						=> $tgl1,
			'tgl2' 						=> $tgl2,
      'ifirm_id' 				=> $ifirm_id,
			'Perusahaan'			=> $base->getLang('Perusahaan'),
			'CARI'						=> $base->getLang('Cari'),
			'TGL_BILL'				=> $base->getLang('Tanggal Bill'),
			'NOBILL'					=> $base->getLang('No. Bill'),
			'RM'							=> $base->getLang('No.RM'),
			'NAMA_PASIEN'			=> $base->getLang('Nama Pasien'),
			'JUMLAH_TAGIHAN'	=> $base->getLang('Jumlah Tagihan'),
			'SISA_PIUTANG'		=> $base->getLang('Pembayaran Piutang'),
			'SISA_PASIEN'			=> $base->getLang('Pasien'),
			'SISA_PERUSAHAAN'	=> $base->getLang('Perusahaan'),
			'SALDO'						=> $base->getLang('Saldo Perusahaan'),
			'VONLOAD'	        => $print == 't' ? 'window.print();' : '',
			'SID'							=> MYSID,

			'TITLE'						=> $base->getLang('Laporan Umur Piutang Pasien Instansi ( berdasarkan tanggal terima )'),
			'SORT' 						=> $base->getLang('Diurut Berdasarkan'),
			'TIPE'						=> $tipe,
			'CBPR' 						=> $cmbcomp,
      'firm_member' 		=> $firm_member ? $firm_member : -1,
			# 'cbTanggal' 			=> $cbFilterTanggal,
      # 'cbOrderByTanggal'=> $cbOrderByTanggal,
		));

  	$this->tpl = $tpl;
	}

	function sub_laporan_piutang_perusahaan_new ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$xls = $this->get_var('xls');
        $prn = $this->get_var('prn');

        if ($xls)
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_piutang_perusahaan_new.xls');
            $tpl = $base->_get_tpl('laporan_piutang_perusahaan_new_prn.html');

            $tpl->defineDynamicBlock('xlshide');
            $tpl->assign('xlshide', '');

            $this->no_format_money = true;
        }
        elseif ($prn) $tpl = $base->_get_tpl('laporan_piutang_perusahaan_new_prn.html');
        else $tpl = $base->_get_tpl('laporan_piutang_perusahaan_new.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock(array('row', 'subtot_last'));
        $sdate = $this->get_var('sdate', date('d-m-Y'));
        $edate = $this->get_var('edate', date('d-m-Y'));
        $ifirm_id = $this->get_var('ifirm_id');
        $no_inv = trim($this->get_var('no_inv'));
        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

        $addsql = '';
        if ($ifirm_id) $addsql = " AND f.coid = ".$ifirm_id;

        if ($no_inv) $addsql = " AND LOWER(f.invoice_num) LIKE LOWER('%$no_inv%')";

		$sql = "SELECT f.gaaid, f.invoice_num, c.pid, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE b.name_real END) AS nama_pasien,
					a.bpid, a.bill_type, a.bill_no, c.is_inpatient, c.no_reg, c.reg_date, c.discharge_date, g.ifirm_name, aa.tgl_bayar,
			        (CASE WHEN f.coid IN ($ifirm_bpjs) THEN
			            ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0)))
			        ELSE
			            ROUND(SUM(e.invoice_value))
			        END) AS totag,
			        (a.total_discount + COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid = a.bpid AND aa.pay_type = 3), 0)
                        - COALESCE((SELECT SUM(aaa.debet) FROM cashbank_inoutdetail aaa,
                        cashbank_inout bbb WHERE aaa.cbiid = bbb.cbiid AND bbb.cbitype = 5 AND bbb.ref_id = a.bpid), 0)) AS total_piutang,
			        SUM(COALESCE(e.diskon_amount, 0)) AS diskon, SUM(COALESCE(e.dp_reversed, 0)) AS payment,
			        ROUND(SUM(e.invoice_value - COALESCE(e.diskon_amount, 0) - COALESCE(aa.pay, 0))) AS sisa, bb.disc AS disc_payment
			    FROM bill_patient a, person b, regpatient c
        		LEFT JOIN insurance_firm i ON c.firm_member = i.ifirm_id, gl_ap_ar f
			    JOIN gl_ar_ap_jo e ON e.gaaid = f.gaaid
			    JOIN insurance_firm g ON g.ifirm_id = f.coid
			    LEFT JOIN insurance_firm_group h ON g.ifirmg_id = h.ifirmg_id
			    LEFT JOIN (
			    	SELECT b.regpid, b.reff_id, MAX(a.trans_date) AS tgl_bayar, SUM(b.credit - b.debet) AS pay
					FROM gl_trans a
					JOIN gl_transdetail b ON a.gltid = b.gltid
					WHERE a.is_posted = 't' AND a.gttid = 21 AND b.reff_id NOTNULL AND b.gttid_type = 1 AND DATE(a.trans_date) <= '$edate'
					GROUP BY b.regpid, b.reff_id
				) aa ON e.gajid = aa.reff_id
			    LEFT JOIN (
			    	SELECT b.subid, MAX(a.trans_date) AS tgl_bayar, SUM(b.debet - b.credit) AS disc
					FROM gl_trans a
					JOIN gl_transdetail b ON a.gltid = b.gltid
					WHERE a.is_posted = 't' AND a.gttid = 21 AND b.gttid_type = 2 AND DATE(a.trans_date) <= '$edate'
					GROUP BY b.subid
			    ) bb ON f.gaaid = bb.subid
			    WHERE a.regpid = c.regpid
			    	AND b.pid = c.pid 
			        AND a.bpid IS NOT NULL
			        AND a.regpid = c.regpid
			        AND e.bpid = a.bpid
			        AND e.gaaid = f.gaaid
			        AND f.coid = g.ifirm_id
			        AND DATE(f.mydate) BETWEEN DATE('$sdate') AND DATE('$edate')
			        $addsql
			    GROUP BY f.gaaid, f.invoice_num, c.pid, nama_pasien, a.bpid, a.bill_type, a.bill_no, c.is_inpatient, c.no_reg,
			    	c.reg_date, c.discharge_date, g.ifirm_name, aa.tgl_bayar, disc_payment
			    ORDER BY f.invoice_num DESC, a.bill_date DESC";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) $tpl->assign('row', '<tr><td colspan="16">Data Tidak Ditemukan</td></tr>');

		$noo = 0;
		$inv_num_new = '';
		$blank_subtot_last = false;
	    while (!$rs->EOF)
	    {
	    	$blank_subtot_last = true;

	    	if ($inv_num_new != $rs->fields['invoice_num'])
	    	{
	    		$no = 1;
	    		$inv_num = $rs->fields['invoice_num'];
	    		$tot_disc_payment += $rs->fields['disc_payment'];

	    		if ($noo > 0)
	    		{
	    			$tr_subtotal = '<tr>
						                <td colspan="10" align="right"><b>'.$base->getLang('TOTAL ').$inv_number.'</b></td>
						                <td align="right"><b>'.$this->format_money($base, $subtot_piutang).'</b></td>
						                <td align="right"><b>'.$this->format_money($base, $subtot_diskon).'</b></td>
						                <td align="right"><b>&nbsp;</b></td>
						                <td align="right"><b>&nbsp;</b></td>
						                <td align="right"><b>'.$this->format_money($base, $subtot_payment).'</b></td>
						                <td align="right"><b>'.$this->format_money($base, $subtot_sisa).'</b></td>
						                <td align="right"><b>'.$this->format_money($base, $subtot_disc_payment).'</b></td>
						                <td align="right"><b>'.$this->format_money($base, ($subtot_payment - $subtot_disc_payment)).'</b></td>
						            </tr>';
	    		} else $tr_subtotal = '';

	    		$noo++;
	    		$inv_number = $rs->fields['invoice_num'];
	    		$subtot_piutang = $subtot_diskon = $subtot_payment = $subtot_sisa = $subtot_disc_payment = 0;
	    		$subtot_disc_payment += $rs->fields['disc_payment'];
	    	}
	    	else
	    	{
	    		$no++;
	    		$inv_num = $tr_subtotal = '';
	    	}

	    	$tpl->assignDynamic('row', array(
	    		'no'			=> $no,
	    		'no_invl'		=> $inv_num,
	    		'mrn'			=> $this->get_medical_record_id($rs->fields['pid']),
	    		'nama_pasien'	=> $rs->fields['nama_pasien'].' ('.$rs->fields['ifirm_name'].')',
	    		'no_bill'		=> $rs->fields['bill_type'].'-'.$rs->fields['bill_no'],
	    		'type_reg'		=> $rs->fields['is_inpatient'] == 't' ? $base->getLang('Rawat Inap') : $base->getLang('Rawat Jalan'),
	    		'no_reg'		=> $rs->fields['no_reg'],
	    		'tgl_reg'		=> date('d-m-Y', strtotime($rs->fields['reg_date'])),
	    		'tgl_keluar'	=> date('d-m-Y', strtotime($rs->fields['discharge_date'])),
	    		'tgl_bayar'		=> $rs->fields['tgl_bayar'] ? date('d-m-Y', strtotime($rs->fields['tgl_bayar'])) : '',
	    		'total_piutang'	=> $this->format_money($base, $rs->fields['total_piutang']),
	    		'diskon'		=> $this->format_money($base, $rs->fields['diskon']),
	    		'pph'			=> $rs->fields['pph'],
	    		'other'			=> $rs->fields['other'],
	    		'payment'		=> $this->format_money($base, $rs->fields['payment']),
	    		'sisa'			=> $this->format_money($base, $rs->fields['sisa']),
	    		'tr_subtotal'	=> $tr_subtotal,
	    	));

	    	$inv_num_new = $rs->fields['invoice_num'];

	    	// Total Per Invoice 
	    	$subtot_piutang += $rs->fields['total_piutang'];
	    	$subtot_diskon += $rs->fields['diskon'];
	    	$subtot_payment += $rs->fields['payment'];
	    	$subtot_sisa += $rs->fields['sisa'];

	    	// Total All Invoice 
	    	$tot_piutang += $rs->fields['total_piutang'];
			$tot_diskon += $rs->fields['diskon'];
			$tot_payment += $rs->fields['payment'];
			$tot_sisa += $rs->fields['sisa'];

        	$tpl->parseConcatDynamic('row');
        	$rs->MoveNext();
        }

        if (!$blank_subtot_last) $tpl->assign('subtot_last', '');

        $sqlp = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
        $rsp = $base->dbQuery($sqlp);

        $tpl->assign(array(
            'sdate'					=> $sdate,
            'edate'					=> $edate,
            'cbfirm'				=> $rsp->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'no_inv'				=> $no_inv,
            'inv_number'			=> $inv_number,
            'subtot_piutang'		=> $this->format_money($base, $subtot_piutang),
            'subtot_diskon'			=> $this->format_money($base, $subtot_diskon),
            'subtot_payment'		=> $this->format_money($base, $subtot_payment),
            'subtot_sisa'			=> $this->format_money($base, $subtot_sisa),
            'subtot_disc_payment'	=> $this->format_money($base, $subtot_disc_payment),
            'subtot_payment2'		=> $this->format_money($base, ($subtot_payment - $subtot_disc_payment)),
            'tot_piutang'			=> $this->format_money($base, $tot_piutang),
            'tot_diskon'			=> $this->format_money($base, $tot_diskon),
            'tot_payment'			=> $this->format_money($base, $tot_payment),
            'tot_sisa'				=> $this->format_money($base, $tot_sisa),
            'tot_disc_payment'		=> $this->format_money($base, $tot_disc_payment),
            'tot_payment2'			=> $this->format_money($base, ($tot_payment - $tot_disc_payment)),
            'SID'					=> MYSID,
        ));

        $this->tpl = $tpl;
	} /*}}}*/

	function _export_excel_rep_proses_inv($base, $rs, $filter) /*{{{*/
	{
		$dp = new dateparse;

		$coaid = $filter['coaid'];
                $tgl_1 = $filter['tgl_1'];
                $tgl_2 = $filter['tgl_2'];
                $coa = $base->dbGetOne("SELECT coacode || ' - ' || coaname FROM gl_coa where coaid = $coaid");

		require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
		$spreadsheet = new PHPExcel();
		$sheet = $spreadsheet->getActiveSheet();
		$rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$sheet->getDefaultRowDimension()->setRowHeight(20);
		$sheet->setCellValue('A1', $rs_name);	
		$sheet->getStyle('A1')->getFont()->applyFromArray(array(
			'bold' => true,
			'size' => 15,
		        'name' => 'Tw Cen MT',		
		));
		$sheet->mergeCells('A1:F1');

		$sheet->setCellValue('A2', 'Laporan Piutang Pasien Instansi Proses Invoice');
                $sheet->getStyle('A2')->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 13,
                        'name' => 'Tw Cen MT',
                ));
		$sheet->mergeCells('A2:F2');

		$sheet->getDefaultRowDimension()->setRowHeight(20);
                $sheet->setCellValue('A3', 'COA PIUTANG PERAWATAN : ' . $coa);
                $sheet->getStyle('A3')->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 13,
                        'name' => 'Tw Cen MT',
                ));
                $sheet->mergeCells('A3:F3');

                $sheet->getDefaultRowDimension()->setRowHeight(20);
                $sheet->setCellValue('A4', 'PERIODE ' . $tgl_1 . ' - ' . $tgl_2);
                $sheet->getStyle('A4')->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 11,
                        'name' => 'Tw Cen MT',
                ));

		$header = array(
			'No',
			'Tgl. Tagihan',
			'No Tagihan',
			'No RM',
			'Nama Pasien',
			'Jumlah Tagihan',
		);
		$row = 6;

		$sheet->fromArray($header, null, 'A'.$row);
		$sheet->getStyle('A'.$row.':'.'F'.$row)->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 8,
                        'name' => 'Tw Cen MT',
                ));	
		$row++;

		$i = 1;
		$subtotal = $total = 0;
		while(!$rs->EOF) {
			if ($ifirm_id != $rs->fields['ifirm_id']) 
			{
				if ($i > 1) {
					$sheet->getStyle('A'.$row.':'.'F'.$row)->getFont()->setBold(true);
					$sheet->setCellValue('A'.$row, $base->getLang('Sub Total'));
					$sheet->mergeCells('A'.$row.':'.'E'.$row);
					$sheet->setCellValue('F'.$row, intval($subtotal));
					$row++;
				}

				$subtotal = 0;

				$ifirm_id = $rs->fields['ifirm_id'];
				$ifirm_name = $rs->fields['ifirm_name'];
				$sheet->getStyle('A'.$row.':'.'F'.$row)->getFont()->setBold(true);
				$sheet->setCellValue('A'.$row, $ifirm_name);
				$sheet->mergeCells('A'.$row.':'.'F'.$row);
				$row++;
			}

			$data = array(
				'A' => $i++,
				'B' => $dp->dbtstamp2stringlong($rs->fields['mybill_date']),
				'C' => $rs->fields['mybill_type'].'-'.$rs->fields['mybill_no'],
				'D' => $this->get_medical_record_id($rs->fields['pid']),
				'E' => $rs->fields['name_real'],
				'F' => intval($rs->fields['tot_tagihan']),
			);
			foreach ($data as $cell => $value) {
				$sheet->getColumnDimension($cell)->setAutoSize(true);
				$sheet->setCellValue($cell.$row, $value);
				$sheet->getStyle($cell.$row)->getFont()->applyFromArray(array(
                                        'size' => 8,
                                        'name' => 'Tw Cen MT',
                                ));
			}
			$subtotal += $rs->fields['tot_tagihan'];
			$total += $rs->fields['tot_tagihan'];
			$row++;
			$rs->moveNext();
		}

		$sheet->getStyle('A'.$row.':'.'F'.$row)->getFont()->setBold(true);
		$sheet->setCellValue('A'.$row, $base->getLang('Total'));
		$sheet->mergeCells('A'.$row.':'.'E'.$row);
		$sheet->setCellValue('F'.$row, intval($total));

		$sheet->getStyle('F3:F'.$row)->getNumberFormat()->setFormatCode('#,##0');

		// $sheet->getStyle($start_cell.$row.':'.$end_cell.$row)->getBorders()->getOutline()->setBorderStyle(3);
		// $sheet->getStyle($start_cell.$row.':'.$end_cell.$row)->getBorders()->getInside()->setBorderStyle(1);

		$objWriter = PHPExcel_IOFactory::createWriter($spreadsheet, 'Excel5');
		$filename = 'rep_proses_inv.xls';

		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$filename.'"');
		header('Cache-Control: max-age=0');

		$objWriter->save('php://output');
		echo '<script>window.close();</script>';
		exit;
	} /*}}}*/

	function _export_excel_rep_proses_inv_rekap($base, $rs, $filter) /*{{{*/
	{
		$dp = new dateparse;

		$coaid = $filter['coaid'];
		$tgl_1 = $filter['tgl_1'];
		$tgl_2 = $filter['tgl_2'];
		$coa = $base->dbGetOne("SELECT coacode || ' - ' || coaname FROM gl_coa where coaid = $coaid");

		require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
		$spreadsheet = new PHPExcel();
		$sheet = $spreadsheet->getActiveSheet();

		$rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$sheet->getDefaultRowDimension()->setRowHeight(20);
		$sheet->setCellValue('A1', $rs_name);
		$sheet->getStyle('A1')->getFont()->applyFromArray(array(
			'bold' => true,
			'size' => 12,
		));
		$sheet->mergeCells('A1:F1');

		$sheet->getDefaultRowDimension()->setRowHeight(20);
		$sheet->setCellValue('A2', 'Rekapitulasi Laporan Piutang Pasien Instansi Proses Invoice');
		$sheet->getStyle('A2')->getFont()->applyFromArray(array(
			'bold' => true,
			'size' => 13,
			'name' => 'Tw Cen MT',
		));
		
		$sheet->getDefaultRowDimension()->setRowHeight(20);
                $sheet->setCellValue('A3', 'COA PIUTANG PERAWATAN : ' . $coa);
                $sheet->getStyle('A3')->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 13,
                        'name' => 'Tw Cen MT',
                ));
		$sheet->mergeCells('A3:F3');

		$sheet->getDefaultRowDimension()->setRowHeight(20);
                $sheet->setCellValue('A4', 'PERIODE ' . $tgl_1 . ' - ' . $tgl_2);
                $sheet->getStyle('A4')->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 11,
                        'name' => 'Tw Cen MT',
                ));

		$header = array(
			'No',
			'Nama Pejamin',
			'Total IP',
			'Total OP',
			'Total Tagihan IP',
			'Total Tagihan OP',
			'Total Tagihan',
		);
		$row = 6;

		$sheet->fromArray($header, null, 'A'.$row);
		$sheet->getStyle('A'.$row.':'.'G'.$row)->getFont()->applyFromArray(array(
                        'bold' => true,
                        'size' => 8,
                        'name' => 'Tw Cen MT',
                ));	
		$row++;

		$i = 1;
		$total = array();
		$data_col = array(
			'C' => 'tot_ip',
			'D' => 'tot_op',
			'E' => 'tot_tagihan_ip',
			'F' => 'tot_tagihan_op',
			'G' => 'tot_tagihan',
		);
		while(!$rs->EOF) {
			$data = array();
			$data['A'] = $i++;
			$data['B'] = $rs->fields['ifirm_name'];
			foreach($data_col as $col => $field) {
				$data[$col] = $rs->fields[$field];
				$total[$field] += $rs->fields[$field];
			}
			foreach ($data as $cell => $value) {
				$sheet->getColumnDimension($cell)->setAutoSize(true);
				$sheet->setCellValue($cell.$row, $value);
				$sheet->getStyle($cell.$row)->getFont()->applyFromArray(array(
		                        'size' => 8,
                        		'name' => 'Tw Cen MT',
                		));
			}
			$row++;
			$rs->moveNext();
		}

		$sheet->getStyle('A'.$row.':'.'G'.$row)->getFont()->setBold(true);
		$sheet->setCellValue('A'.$row, $base->getLang('Total'));
		$sheet->mergeCells('A'.$row.':'.'B'.$row);
		foreach($data_col as $col => $field) {
			$sheet->setCellValue($col.$row, intval($total[$field]));
		}

		$sheet->getStyle('C3:G'.$row)->getNumberFormat()->setFormatCode('#,##0');

		// $sheet->getStyle($start_cell.$row.':'.$end_cell.$row)->getBorders()->getOutline()->setBorderStyle(3);
		// $sheet->getStyle($start_cell.$row.':'.$end_cell.$row)->getBorders()->getInside()->setBorderStyle(1);

		$objWriter = PHPExcel_IOFactory::createWriter($spreadsheet, 'Excel5');
		$filename = 'rep_proses_inv_rekap.xls';

		header('Content-Type: application/vnd.ms-excel');
		header('Content-Disposition: attachment;filename="'.$filename.'"');
		header('Cache-Control: max-age=0');

		$objWriter->save('php://output');
		echo '<script>window.close();</script>';
		exit;
	} /*}}}*/
}
?>
