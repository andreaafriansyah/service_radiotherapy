<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class report_costing extends modules
{
	var $tpl = "";
	var $modname = "Report Per Day";
	var $errormsg="";
	
	function report_costing(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_costing_package($base);
	}/*}}}*/
	
  	function sub_costing_package($base)/*{{{*/
  	{
  		$dp = new dateparse;
  		$is_excel = $this->get_var('is_excel');
  		if($is_excel=="1"){        		
        		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_costing_package.xls');
			$tpl = $base->_get_tpl('report_costing_package.html');			
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);		
			$tpl->assign('STYLE.CSS' , $css);			
		}
		else{
			$tpl=&$base->_get_tpl('report_costing_package.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}  		
		$tpl->defineDynamicBlock('revenue');	  				
		$tpl->defineDynamicBlock('direct');	  				
		$tpl->assign('d',$d);
		$tpl->assign('m',$m);
	    	$tpl->assign('y',$y);
		
		$get_type	= $this->get_var('get_type');				
		$pid		= $this->get_var('pid');				
		$regpid		= $this->get_var('regpid');
		
		$sql = "SELECT a.tdkname,a.ptiid
				FROM poly_tdk_list a 
				 inner join poly_tdk_sub b on (b.ptsid=a.ptsid)
				WHERE b.did=0
		";		
		$rs = $base->dbQuery($sql);		
		$type= $rs->getMenu2('get_type',$get_type,true,0,true,'onChange="document.frm.submit();"class="textbox" ');
		
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
			
			
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		}		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;	    	
		$date_range = $start ."-". $end;
		
		$tpl->assign(array(
			'd' =>$d, 
			'dd' =>$dd, 
			'm' =>$m, 
			'mm' =>$mm, 
			'y' =>$y, 
			'yy' =>$yy, 
			'pid' =>$pid, 
			'regpid' =>$regpid, 
			'pid' =>$pid, 
			'get_type' =>$get_type, 
			'SID' =>MYSID, 
		));
		if($pid==""){
			$tpl->assign('DISPLAY_REGPID','none');
			$tpl->assign('VPID','');
		}
		else{
			//$base->db->debug = true;
			$sql = "SELECT regpid, regpid FROM regpatient 
				WHERE pid=$pid 
				AND date(reg_date) BETWEEN '$start' AND '$end' ";
			$rs_reg = $base->dbQuery($sql);
			
			$data_regpid = $rs_reg->getMenu2('regpid',$regpid,true,0,true,' onChange="document.frm.submit();" class="textbox" ');
			//onChange="window.location.replace(\'?mod=lap_tipe_kunjungan&trtype=\'+this.value+\'\');
			$tpl->assign('DISPLAY_REGPID','');
			$tpl->assign('VPID',$pid);
		}		
		$tpl->assign(array(
			'D'		=> $dp->get_combo_option_date($date1[0]),
			'M'		=> $dp->get_combo_option_month_long($m),
			'Y'		=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),			
			'TYPE_TREATMENT'=> $type,			
			'COMBO_REGPID'	=> $data_regpid,			
		));  	
        $this->info_rs($base, $tpl);	  				
		$tpl->assign(array(
			'TITLE1'	=> '<strong>VARIANCE REPORT</strong>',
			//'TITLE2'  	=> '<strong>BRAWIJAYA WOMEN AND CHILDREN HOSPITAL</strong>',
			'TITLE3'  	=> '<strong>TANGGAL,'. $date_range.'</strong>',
			'Tampil'	=> $base->getLang('Tampil'),
			'BULAN'		=> $base->getLang('Bulan'),
			'Check'		=> $base->getLang('Periksa'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'Regpid'	=> $base->getLang('No Registrasi'),
			'Actual'	=> $base->getLang('Aktual'),
			'Package'	=> $base->getLang('Paket'),
			'Effectiveness'	=> $base->getLang('Effectiveness'),
			'Variance'	=> $base->getLang('Variance'),
			'Revenue/ expense'	=> $base->getLang('Revenue/ expense'),
			'% of variance'	=> $base->getLang('% of variance'),
			'Notes'	=> $base->getLang('Notes'),
			
		));		
		
		//$sql = "SELECT hdrname, bphid FROM bill_patient_header";
		
		$header[0]="Room charges";
		$header[1]="Procedure (OT)";
		$header[2]="Consultation and visit";
		$header[3]="Equipment Charges";
		$header[4]="Clinics & Emer Room";
		$header[5]="Medical Supplies";
		$header[6]="Pharmacy";
		$header[7]="Radiology";
		$header[8]="Laboratory";
		$header[9]="Physiotherapy";
		$header[10]="Others";
		$header[11]="Total revenue";						
		
		// GROUPING bill_patient_header_id Revenue
		// 1. Room charges
		$bphid_[0] = "IN (7,9)";
		// 2. Procedure (OT)
		$bphid_[1] = "IN (21,3)";//edited by rio
		// 3. Consultation and visit
		$bphid_[2] = "IN (8,28)";
		// 4. Equipment Charges
		$bphid_[3] = "IN (2,12,13,31)";		
		// 5. Clinics & Emer Room
		$bphid_[4] = "IN (2)";		
		// 6. Medical Supplies
		$bphid_[5] = "IN (2)";		
		// 7. Pharmacy
		$bphid_[6] = "IN (16,29,30)";		
		// 8. Radiology
		$bphid_[7] = "IN (5)";
		// 9. Laboratory
		$bphid_[8] = "IN (4)";
		// 10. Physiotherapy
		$bphid_[9] = "IN (2)";
		// 11. Others
		$bphid_[10] = "IN (1,6,10,11,14,15,17,18,19,20,22,23,24,25,26,27,32,33,34)";		
			
		//$base->db->debug = true;
		// GETTING LIST REVENUE
		$i=0;$no=1;
		$total1=0;
		$total2=0;
		$total3=0;
		$total4=0;
		$total5=0;
		$total21=0;
		$total22=0;
		$total23=0;
		$total24=0;
		$total25=0;
		foreach($bphid_ as $k => $v){			
			// Revenue Actual
			$sql = "SELECT SUM(a.numcount)*SUM(a.cost_dr+a.cost_jp+a.cost_other+a.sales_rs) AS cost,
				SUM(a.numcount)*SUM(a.cost_dr+a.cost_jp+a.cost_other) AS cost2
				FROM bill_patient_row a				
				INNER JOIN regpatient_package b ON a.regpid=b.regpid
				WHERE is_paket=TRUE AND a.bphid $bphid_[$i]
			";
			if($get_type!="")
				$sql.=" AND b.ptiid=$get_type";
			if($regpid!="")
				$sql.=" AND a.regpid=$regpid";
				
			$sql.=" GROUP BY a.bphid";						
			$cost_rev_actl = $base->dbQuery($sql);
			$cost1 = $cost_rev_actl->fields['cost'];
			$cost2 = $cost_rev_actl->fields['cost2'];
			
			$sql = "SELECT SUM(a.qty)*SUM(a.cost_dr+a.cost_jp+a.cost_other+a.sales_rs) AS cost,
				SUM(a.qty)*SUM(a.cost_dr+a.cost_jp+a.cost_other) AS cost2
				FROM poly_tdk_cost a				
				INNER JOIN poly_tdk_list b ON a.ptiid=b.ptiid
				WHERE a.bphid $bphid_[$i]
				AND b.ptsid=90 
			";
			if($get_type!="")
				$sql.=" AND b.ptiid=$get_type";										
			$sql.=" GROUP BY a.bphid";
			
			$cost_rev_pckg = $base->dbQuery($sql);			
			$cost_1=$cost_rev_pckg->fields['cost'];
			$cost_2=$cost_rev_pckg->fields['cost2'];
			
			$cost_rev_pckg_e_1 = $cost_1 - $cost1;
			$cost_rev_pckg_e_2 = $cost_2 - $cost2;
			//if($cost_rev_pckg_e_1>0 && $cost1>0)
			if($cost1!=0)//edited by rio @Thu Sep 20 19:42:46 WIT 2007 || angka negatif juga harus bisa menghasilkan prosentase
      {
				$vvar = ($cost_rev_pckg_e_1/$cost_1);//*(1/100);
      }
			else
      {
				$vvar="0";
      }
			//if($cost_rev_pckg_e_2>0 && $cost2>0)
			if($cost2!=0)//edited by rio @Thu Sep 20 19:42:46 WIT 2007 || angka negatif juga harus bisa menghasilkan prosentase
				$vvar2 = ($cost_rev_pckg_e_2/$cost_2);//*(1/100);
			else
				$vvar2="0";
				
			if($vvar>=0)
				$notes = "Favorable";
			else
				$notes = "Unfavorable";
			if($vvar2>=0)
				$notes2 = "Favorable";
			else
				$notes2 = "Unfavorable";
			
			$total1 = $total1 + $cost1;
			$total2 = $total2 + $cost_1;
			$total3 = $total2 + $total1;
			$total4 = $total3;
			$total5 = $total5+($vvar);
			
			$total21 = $total21 + $cost2;
			$total22 = $total22 + $cost_2;
			$total23 = $total22 + $total21;
			$total24 = $total23;
			$total25 = $total25+($vvar2);
			
			$tpl->assignDynamic('revenue',array(
				'NO'		=> $no,
				'HEADER' 	=> $header[$i],
				'VACTUAL'	=> $this->format_money($base,$cost1),
				'VPACKAGE'	=> $this->format_money($base,intval($cost_1)),				
				'VPACKAGE_E'	=> $this->format_money($base,intval($cost_rev_pckg_e_1)),
				'VREV_EXP'	=> $this->format_money($base,intval($cost_1)),
				'VVAR'		=> round((100*$vvar),2)." %",//edited by rio @Thu Sep 20 19:42:46 WIT 2007
				'VNOTES'	=> $notes,				
			));
			$tpl->parseConcatDynamic('revenue');
			$tpl->assignDynamic('direct',array(
				'NO' 		=> $no,
				'HEADER' 	=> $header[$i],
				'VACTUAL'	=> $this->format_money($base,$cost2),
				'VPACKAGE'	=> $this->format_money($base,intval($cost_2)),
				'VPACKAGE_E'	=> $this->format_money($base,intval($cost_rev_pckg_e_2)),
				'VREV_EXP'	=> $this->format_money($base,intval($cost_2)),
				'VVAR'		=> round((100*$vvar2),2)." %",//edited by rio @Thu Sep 20 19:42:46 WIT 2007
				'VNOTES'	=> $notes2,				
			));
			$tpl->parseConcatDynamic('direct');
			$i++;
			$no++;
		}
		if($total5>=0)
			$fav = "Favorable";
		else
			$fav = "Unfavorable";
		
		if($total25>=0)
			$fav2 = "Favorable";
		else
			$fav2 = "Unfavorable";
			
		$tot1 = $total1-$total21;
		$tot2 = $total2-$total22;
		$tot3 = $total3-$total23;
		$tot4 = $total4-$total24;
		if($total5>0 && $total25>0)
			$tot5 = $total5/$total25;
		else
			$tot5="0";
		if($tot5 > 0 )
			$fav3 = "Favorable";
		else
			$fav3 = "Unfavorable";
		
		$tpl->assign(array(
			'TOTAL_R1'	=> $this->format_money($base,intval($total1)),
			'TOTAL_R2' 	=> $this->format_money($base,intval($total2)),
			'TOTAL_R3'	=> $this->format_money($base,intval($total3)),
			'TOTAL_R4' 	=> $this->format_money($base,intval($total4)),
			'TOTAL_R5' 	=> round((100*$total5),2)." %", //edited by rio @Thu Sep 20 19:42:46 WIT 2007
			'FAV' 		=> $fav,
		));				
		
		$tpl->assign(array(
			'TOTAL_R21'	=> $this->format_money($base,intval($total21)),
			'TOTAL_R22' 	=> $this->format_money($base,intval($total22)),
			'TOTAL_R23'	=> $this->format_money($base,intval($total23)),
			'TOTAL_R24' 	=> $this->format_money($base,intval($total24)),
			'TOTAL_R25' 	=> round((100*$total25),2)." %",//edited by rio  @Thu Sep 20 19:42:46 WIT 2007
			'FAV2' 		=> $fav2,
		));				
		
		$tpl->assign(array(
			'TOT1'	=> $this->format_money($base,intval($tot1)),
			'TOT2' 	=> $this->format_money($base,intval($tot2)),
			'TOT3'	=> $this->format_money($base,intval($tot3)),
			'TOT4' 	=> $this->format_money($base,intval($tot4)),
			'TOT5' 	=> $tot5,
			'FAV3' 	=> $fav3,
		));				
		
        		        	        		
  		$this->tpl=$tpl;  
	}/*}}}*/

}
?>
