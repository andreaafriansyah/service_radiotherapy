<?php

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class report_per_day extends modules
{
	var $tpl = "";
	var $modname = "Report Per Day";
	var $errormsg="";
	
	function report_per_day(&$base,$submenu="")/*{{{*/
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
    		else return $this->sub_report_all_department($base);
	}/*}}}*/
	
  	function sub_report_all_department($base)/*{{{*/
  	{
		//$base->db->debug = true;
		$dp = new dateparse;
  		$is_excel = $this->get_var('is_excel');
        	$m=$this->get_var('m');		
		$y=$this->get_var('y');
		if($is_excel=="1"){        		
        		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_all_dept.xls');
			$tpl = $base->_get_tpl('report_all_department23.html');			
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);		
			$tpl->assign('STYLE.CSS' , $css);			
		}
		else{
			$tpl=&$base->_get_tpl('report_all_department.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}  		
  		
  		$tpl->defineDynamicBlock('row2');
  		$tpl->defineDynamicBlock('row3');
  		$tpl->defineDynamicBlock('row4');
  		$tpl->defineDynamicBlock('row5');  		
  		$tpl->defineDynamicBlock('tgl');
  		
  				
		//$m=$this->get_var('m');
		//$y=$this->get_var('y');
		$tpl->Assign('m',$m);
	    	$tpl->Assign('y',$y);
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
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
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tgls2="$m";
	    	$tpl->Assign('BLN',$tgls);			  
			$tpl->Assign('BLN2',$tgls2);	  	
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
  		
  		// GET LENGTH DAY
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));	
        				
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'TITLE1'	=> 'Laporan Harian Kunjungan Pasien',
			//'TITLE2'  	=> 'BRAWIJAYA WOMEN AND CHILDREN HOSPITAL',
			'TITLE3'  	=> 'BULAN,'. $month .' '. $y,
			'Tampil'	=> $base->getLang('Tampil'),
			'BULAN'		=> $base->getLang('Bulan'),
		));
		$tpl->assign(array(
			'CLOSE'		=> $base->getLang('Tutup'),
			'COLS'		=> $day+5,		
			'COLS2'		=> $day+6,		
			'TOTAL'		=> $base->getLang('Total'),
			'JUMLAH' 	=> $base->getLang('Total'),
			'BAGIAN' 	=> $base->getLang('Bagian'),
			'TANGGAL' 	=> $base->getLang('Tanggal'),
		));		
		
		$no=1;
		$i=1;
		$tpl->assign('ROWS', $no);
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('tgl', array(
				'VTANGGAL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('tgl');
			$tg = $y."-".$m."-".$i;
		}	
			  		
		//$base->db->debug = true;
		//$tpl->defineDynamicBlock('row');
  		//$tpl->defineDynamicBlock('crow');
  		
		$tpl1 = & $tpl->defineDynamicBlock('row');
        	$tpl2 = & $tpl1->defineDynamicBlock('crow');
        	$tpl->defineDynamicBlock('jrow');
        	
        	//$tpl3 = & $tpl->defineDynamicBlock('row_m');
        	//$tpl4 = & $tpl3->defineDynamicBlock('crow_m');
        	$tpl->defineDynamicBlock('jrow_m');
        	
        	$tpl5 = & $tpl->defineDynamicBlock('row_h');
        	$tpl6 = & $tpl5->defineDynamicBlock('crow_h');
        	$tpl->defineDynamicBlock('jrow_h');
        	
        	$tpl->defineDynamicBlock('er');
        	$tpl->defineDynamicBlock('ms');
        	$tpl->defineDynamicBlock('ex');
		
        	// POLICLINIC !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
        	$sql="SELECT 'POLYCLINIC' as name, did, name_formal, name_short, dept_type FROM department	WHERE dept_type='0' AND is_dept_list IN ('2','3')
		";	#echo $sql;
		$rs = $base->dbQuery($sql);
    $subtot=0;
		$sum2 = array();
		$sum_p = 0;
		$sum_libur_p = 0;
		$sum_kerja_p = 0;
		$total_rate_libur = 0;
		$total_rate_kerja = 0;
		while(!$rs->EOF){						
			$tpl->assignDynamic('row',array(
				'BAGIAN' => $rs->fields['name_short'],
				'VTOTAL'	=> $sum[$j],
			));
			$sum = 0;
			$sum_libur = 0;
			$sum_kerja = 0;
			$libur = 0;
			$kerja = 0;
			$j=1;			
			while($j<=$day){								
				$tg = $y."-".$m."-".$j;
				if($rs->fields['did']==23)
					$sql2="SELECT (
												-- pasien rehab medik yg registrasi pd tgl variable tg
												(SELECT count(regpid)
												FROM   regpatient
												WHERE  current_dept_nr='23'
														 AND date(reg_date)='$tg')
												+
												-- pasien rehab medik untuk kunjungan ke-2 & selanjutnya(rajal)
												(SELECT COUNT(a.regpid)
												FROM   ops_diagnosa a, regpatient b
												WHERE  a.regpid=b.regpid
															 AND DATE(a.diag_date)='$tg'
															 AND DATE(b.reg_date)<'$tg'
															 AND a.did='23'
																	 )
												+
												-- pasien rehab medik untuk kunjungan ke-2 & selanjutnya(ranap)
												(SELECT COUNT(a.regpid)
												FROM   kunjungan_dokter a, regpatient b
												WHERE  a.regpid=b.regpid
															 AND DATE(a.tgl_kunjungan)='$tg'
															 AND DATE(b.reg_date)<'$tg'
															 AND a.did='23'
																	 )
												)";
				else
          $sql2="SELECT count(regpid) FROM regpatient WHERE  current_dept_nr =".$rs->fields['did']."
                  AND date(reg_date)='$tg'";
				
				$rs2 = $base->dbGetOne($sql2);									
				$did = $rs->fields['did']; 
				$sum = $sum + $rs2;
				$sum2[$tg] = $sum2[$tg] + $rs2;
				$sum_p = $sum_p + $rs2;
				
				//hari libur or hari kerja
				$weekday = date("w",mktime(0,0,0,$m,$j,$y));
				if($weekday==0)
				{
					$sum_libur += $rs2;
					$sum_libur_p = $sum_libur_p + $rs2;
					$color = "#FF8A8A";
					$libur++;
				}
				else
				{
					$sum_kerja += $rs2;
					$sum_kerja_p = $sum_kerja_p + $rs2;
					$color = "";
					$kerja++;
				}
				$tpl1->assignDynamic('crow', array(
					'VCOUNT'	=> $rs2,
					'VCOLOR'	=> $color,
				));
				$tpl1->parseConcatDynamic('crow');
				
				
				$j++;	
			}
			// Rata-Rata
			$rate_libur = round(($sum_libur / $libur),2);
			$rate_kerja = round(($sum_kerja / $kerja),2);
			$total_rate_libur += $rate_libur;
			$total_rate_kerja += $rate_kerja;
			
			$tpl->assignDynamic('row',array(
				'VTOTAL'	=> $sum,
				'VTOTAL_LIBUR'	=> $sum_libur,
				'VTOTAL_KERJA'	=> $sum_kerja,
				'VRATE_LIBUR'		=> $rate_libur,
				'VRATE_KERJA'		=> $rate_kerja,
			));											
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
			$rs->movenext();			
		}
		
		$c=1;	
		while($c<=$day)
		{
			$tg = $y."-".$m."-".$c;			
			//hari libur or hari kerja
			$weekday = date("w",mktime(0,0,0,$m,$c,$y));
			if($weekday==0) $color = "#FF8A8A";
			else $color = "";
			
			$tpl->assignDynamic('jrow', array(
				'VJUMLAH'	=> $sum2[$tg],
				'VJCOLOR'	=> $color,
			));									
			$tpl->parseConcatDynamic('jrow');
			$tpl->assign(array(
				'VTOTAL_P'	=> $sum_p,
				'VTOTAL_LIBUR_P'	=> $sum_libur_p,
				'VTOTAL_KERJA_P'	=> $sum_kerja_p,
				'VTOT_RATE_LIBUR'	=> $total_rate_libur,
				'VTOT_RATE_KERJA'	=> $total_rate_kerja,
			));
			$c++;
		}
		
		// EMERGENCY ROOM !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!

		$u=1;		
		while($u<=$day){								
			$tg = $y."-".$m."-".$u;
			$sql_er = "SELECT count(regpid) FROM regpatient WHERE  current_dept_nr =18
				AND date(reg_date)='$tg'";
			$rs_er = $base->dbGetOne($sql_er);
			$tot_er = $tot_er+$rs_er;
			$tpl->assignDynamic('er', array(
				'VCOUNT'	=> $rs_er,					
			));									
			$tpl->parseConcatDynamic('er');			
			$tpl->assign('VJUMLAHER',$tot_er);
			$u++;
		}
		
		// UNIT PENUNJANG !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
/*        	$sql="SELECT 'UNIT PENUNJANG' as name, did, name_formal, name_short, dept_type
			FROM department
			WHERE dept_type= '1'
			UNION ALL
								SELECT 'POLYCLINIC' as name, did, name_formal, name_short, dept_type FROM department WHERE UPPER(name_formal)='APOTIK (OTC)'
		";	
		$rs_m = $base->dbQuery($sql);
		$sum2 = array();
		$sum_p = 0;
		$sum_libur_p = 0;
		$sum_kerja_p = 0;
		$total_rate_libur = 0;
		$total_rate_kerja = 0;
   	$subtot=0;
		while(!$rs_m->EOF){						
			$tpl->assignDynamic('row_m',array(
				'BAGIAN' => $rs_m->fields['name_short'],
				'VTOTAL'	=> $sum[$j],
			));
				
			//for($i==1;$i<=$day;$i++){
			$sum = 0;
			$sum_libur = 0;
			$sum_kerja = 0;
			$j=1;			
			while($j<=$day){								
				$tg = $y."-".$m."-".$j;
        if($rs_m->fields['did']==15)//Laboratorium
        {
          $sql2="SELECT COUNT(locid) FROM laboratory_order_chem WHERE is_valid='t' AND DATE(order_date)='$tg'";
        }
        elseif($rs_m->fields['did']==27)//Medical Checkup
        {
           $sql2="SELECT count(regpid) FROM regpatient WHERE  current_dept_nr =27
                  AND date(reg_date)='$tg'";
        }
        elseif($rs_m->fields['did']==16)//Radiologi
        {
          $sql2="SELECT COUNT(romid) FROM radiologi_order_mst WHERE is_valid='t' AND DATE(tgl_order)='$tg'";
        }
				elseif($rs_m->fields['did']==57)//apotik otc
        {
          $sql2="SELECT count(regpid) FROM regpatient WHERE  current_dept_nr =57
                  AND date(reg_date)='$tg'";
        }
        else
        {
          $sql2="SELECT 1";
        }
        //echo $rs->fields['did'].$sql2;	
				$rs2_m = $base->dbGetOne($sql2);
				$did = $rs->fields['did']; 
				$sum = $sum+$rs2_m;				
				$sum2[$tg] = $sum2[$tg]+$rs2_m;
				$sum_p = $sum_p + $rs2_m;
				
				//hari libur or hari kerja
				$weekday = date("w",mktime(0,0,0,$m,$j,$y));
				if($weekday==0)
				{
					$sum_libur += $rs2_m;
					$sum_libur_p = $sum_libur_p + $rs2_m;
					$color = "#FF8A8A";
				}
				else
				{
					$sum_kerja += $rs2_m;
					$sum_kerja_p = $sum_kerja_p + $rs2_m;
					$color = "";
				}
				
				$tpl3->assignDynamic('crow_m', array(
					'VCOUNT'	=> $rs2_m,
					'VCOLOR'	=> $color,
				));									
				$tpl3->parseConcatDynamic('crow_m');
				$j++;	
			}										
			// Rata-Rata
			$rate_libur = round(($sum_libur / $libur),2);
			$rate_kerja = round(($sum_kerja / $kerja),2);
			$total_rate_libur += $rate_libur;
			$total_rate_kerja += $rate_kerja;
			
			$tpl->assignDynamic('row_m',array(				
				'VTOTAL'	=> $sum,
				'VTOTAL_LIBUR'	=> $sum_libur,
				'VTOTAL_KERJA'	=> $sum_kerja,
				'VRATE_LIBUR'		=> $rate_libur,
				'VRATE_KERJA'		=> $rate_kerja,
			));
			$tpl->parseConcatDynamic('row_m');
			$tpl4->emptyparsedpage();
			$rs_m->movenext();
		}
// Untuk ngitung total kebawah semua penunjang medis, 		
		$c=1;	
		while($c<=$day)
		{
			$tg = $y."-".$m."-".$c;			
			//hari libur or hari kerja
			$weekday = date("w",mktime(0,0,0,$m,$c,$y));
			if($weekday==0) $color = "#FF8A8A";
			else $color = "";
			
			$tpl->assignDynamic('jrow_m', array(
				'VJUMLAH'	=> $sum2[$tg],
				'VJCOLOR'	=> $color,
			));									
			$tpl->parseConcatDynamic('jrow_m');
			$tpl->assign(array(
				'VTOTAL_M'	=> $sum_p,
				'VTOTAL_LIBUR_M'	=> $sum_libur_p,
				'VTOTAL_KERJA_M'	=> $sum_kerja_p,
				'VTOT_RATE_LIBUR_M'	=> $total_rate_libur,
				'VTOT_RATE_KERJA_M'	=> $total_rate_kerja,
			));
			$c++;
		}

*/		
		
		// HARI PERAWATAN !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
/*
        	$sql="SELECT hcid, class_name
			FROM hotel_class WHERE hcid <> 0			
		";	
		$rs_h = $base->dbQuery($sql);
		$sum = 0;			
        	$subtot=0;
		while(!$rs_h->EOF){						
			$tpl->assignDynamic('row_h',array(
				'BAGIAN' => $rs_h->fields['class_name'],
				'VTOTAL'	=> $sum[$j],
			));
				
			//for($i==1;$i<=$day;$i++){
			$j=1;			
			while($j<=$day){								
				$tg = $y."-".$m."-".$j;						
				$sql2 = "SELECT count(regpid) FROM regpatient WHERE  req_hcid =".$rs_h->fields['hcid']."
					AND date(reg_date)='$tg'";
				$rs2_h = $base->dbGetOne($sql2);
				$did = $rs->fields['did']; 
				$sum = $sum+$rs2_h;				
				$sum2[$tg] = $sum[$tg]+$rs2_h;				
				$tpl5->assignDynamic('crow_h', array(
					'VCOUNT'	=> $rs2_h,
				));									
				$tpl5->parseConcatDynamic('crow_h');
				
				$tpl->assignDynamic('row_h',array(				
					'VTOTAL'	=> $sum,
				));
				$j++;	
			}			
			$sum=0;								
			$tpl->parseConcatDynamic('row_h');
			$tpl6->emptyparsedpage();
			$rs_h->movenext();
		}		
		
		$c=1;	
		$tot =0;		
		$tot2 =0;		
		while($c<=$day){								
			$tg = $y."-".$m."-".$c;		
			$sql_jh="SELECT hcid, class_name FROM hotel_class";
			$rs_jh = $base->dbQuery($sql_jh);			
			while(!$rs_jh->EOF){						
				$sql_jh2 = "SELECT count(regpid) FROM regpatient WHERE  req_hcid =".$rs_jh->fields['hcid']."
					AND date(reg_date)='$tg'";
				$rs_jh2 = $base->dbGetOne($sql_jh2);
				$tot_jh[$tg] = $tot_jh[$tg]+$rs_jh2;
				$tot = array_sum($tot_jh);
				$rs_jh->moveNext();
			}	
			$tot2=$tot2+$tot;
			$tpl->assignDynamic('jrow_h', array(
				'VJUMLAH'	=> $tot,
			));									
			$tpl->parseConcatDynamic('jrow_h');
			$tpl->assign('VTOTAL_H',$tot2);
			$tot_jh[$tg]=0;
			$c++;
		}
		
		
		// PASIEN MASUK !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
		$tot_ms=0;
		$u=1;		
		while($u<=$day){								
			$tg = $y."-".$m."-".$u;
			$sql_ms = "SELECT count(regpid) FROM regpatient 
				WHERE  
				is_discharged = FALSE 
				AND date(reg_date)='$tg'				
				AND req_hcid IS NOT NULL
			";
			$rs_ms = $base->dbGetOne($sql_ms);
			$tot_ms = $tot_ms+$rs_ms;
			$tpl->assignDynamic('ms', array(
				'VCOUNT'	=> $rs_ms,					
			));									
			$tpl->parseConcatDynamic('ms');			
			$tpl->assign('VJUMLAHMS',$tot_ms);
			$u++;
		}
		// PASIEN KELUAR !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
		$tot_ex=0;
		$u=1;		
		while($u<=$day){								
			$tg = $y."-".$m."-".$u;
			$sql_ex = "SELECT count(regpid) FROM regpatient 
					WHERE  is_discharged=TRUE 
					--AND date(discharge_date)='$tg'
					AND discharge_date IS NOT NULL
					AND date(reg_date)='$tg'
					AND req_hcid IS NOT NULL	
			";
			$rs_ex = $base->dbGetOne($sql_ex);
			$tot_ex = $tot_ex+$rs_ex;
			$tpl->assignDynamic('ex', array(
				'VCOUNT'	=> $rs_ex,					
			));									
			$tpl->parseConcatDynamic('ex');			
			$tpl->assign('VJUMLAHEX',$tot_ex);
			$u++;
		}
*/
  		$this->tpl=$tpl;  
	}/*}}}*/

		function sub_pasien_baru_dokter($base){
		$is_excel = $this->get_var('is_excel');
			 if($is_excel=="1"){
        header('content-type: application/vnd.ms-excel');
	      header('Content-Disposition: attachment; filename=laporan_rekap_pasien_baru.xls');
				$tpl = $base->_get_tpl('pasien_baru_dokter_xls.html');
			}else{
				$tpl=$base->_get_tpl('pasien_baru_dokter.html');
			}
			$tpl->defineDynamicBlock(array('head_d','foot_d'));
	   	$tpl1 =& $tpl->defineDynamicBlock('row');
    	$tpl2 =& $tpl1->defineDynamicBlock('row_d');

			$dp = new dateparse;

		//	$base->db->debug=true;
	    $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
  	  $y = $this->get_var('y',date("Y"));

			$sql = "SELECT COUNT(a.regpid) as jml,a.doctor_id as id,get_doctor_name(a.doctor_id) as dokter,EXTRACT(DAY FROM a.reg_date) as tgl_reg
							FROM regpatient a 
							JOIN bill_patient_row b ON (a.regpid = b.regpid AND b.bphid = 1 AND b.base_id = 54)
							WHERE TO_CHAR(a.reg_date,'MM') = '{$m}' AND TO_CHAR(a.reg_date,'YYYY') = '{$y}'
							GROUP BY get_doctor_name(a.doctor_id),a.doctor_id,EXTRACT(DAY FROM a.reg_date)
							ORDER BY get_doctor_name(a.doctor_id),EXTRACT(DAY FROM a.reg_date)";

			$rs = $base->dbQuery($sql);
		
			$r = $ritem = array();
			while(!$rs->EOF){
				
				$r[$rs->fields['id']][$rs->fields['tgl_reg']] = $rs->fields['jml'];
				$rs->moveNext();
			}

			$rss=$base->dbQuery("SELECT a.doctor_id as id,get_doctor_name(a.doctor_id) as dokter
              FROM regpatient a
              JOIN bill_patient_row b ON (a.regpid = b.regpid AND b.bphid = 1 AND b.base_id = 54)
              WHERE TO_CHAR(a.reg_date,'MM') = '{$m}' AND TO_CHAR(a.reg_date,'YYYY') = '{$y}'
              GROUP BY get_doctor_name(a.doctor_id),a.doctor_id
              ORDER BY get_doctor_name(a.doctor_id)");

      if($rss->EOF) {
        $tpl->assign('row', '<tr><td class="table-content" colspan="{colspan}">Tidak ada data.</td></tr>');
      }

			while(!$rss->EOF){
				$ritem[] = $rss->fields;

				$rss->moveNext();
			}

			$number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
			date('d', mktime(0,0,0,$m+1,0,$y));
			$no =1;
			foreach($ritem as $k => $v){
				$subtotal = 0;
       for($day=1;$day<=$number_of_days;$day++)
        {
         $vday = $day;//str_pad($day, 2, "0", STR_PAD_LEFT);

          $tpl1->assignDynamic('row_d', array(
            'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
          ));

          $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $tpl1->parseConcatDynamic('row_d');

        }		
				$tpl->assignDynamic('row', array(
          'vno' => $no++,
          'vpelayanan' => $v['dokter'],
          'vd_subtotal' => $subtotal,
        ));

        $tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage(); // ngosongin yg row_d

			}

			for($day=1;$day<=$number_of_days;$day++)
    {
      $vday = $day;//str_pad($day, 2, "0", STR_PAD_LEFT);
      $tpl->assignDynamic('head_d', array(
        'd' => $vday
      ));

      $tpl->parseConcatDynamic('head_d');

      $tpl->assignDynamic('foot_d', array(
        'fd' => $dtotal[$vday]
      ));

      $tpl->parseConcatDynamic('foot_d');
    }


			$tpl->Assign(array(
			'colspan' => $number_of_days,
			'fd_total'  => $total,
			'm'=> $m,
			'y'=> $y,
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'bln' => $dp->monthnamelong[(int)$m],
      'header_excel' => ($is_excel == '1') ? $this->temp_kop_excel($base) : '',
    ));


			$this->tpl=$tpl;
		}

    
    function sub_rekap_tindakan_medis_lama($base)/*{{{*/
    {
		//$base->db->debug = true;
		$dp = new dateparse;
  		$is_excel = $this->get_var('is_excel');
   	    if($is_excel=="1"){
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_all_dept.xls');
			$tpl = $base->_get_tpl('rekap_tindakan_medis_xls.html');
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS' , $css);
		}
		else{
			$tpl=&$base->_get_tpl('rekap_tindakan_medis.html');
			$tpl->assign('DISPLAY', "");
			$tpl->assign('DISPLAY2', "");
		}
  		$tpl->defineDynamicBlock(array('tgl','tglx','zztgl','zzcrow_a','zzcrow_b','zzcrow_c','zztglx'));
  		$tpl1 = & $tpl->defineDynamicBlock('row');
        $tpl2 = & $tpl1->defineDynamicBlock('crow');
        
        $m = $this->get_var('m');
		$y = $this->get_var('y');
		$did	= $this->get_var('did');
        $btampil = $this->get_var('btampil');
    	$sql = "SELECT name_short,did FROM department 
				WHERE is_sub_dept = 't' 
				  AND dept_type = '0' 
				  AND is_del = FALSE 
				  OR did in (16)
				  AND is_inactive = FALSE ORDER BY name_short";
    	$rs  = $base->dbquery($sql);
    	$cbdept = $rs->getMenu2('did',$did,true,false,false,' id="did" class="textbox"');
        
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}else{
				$d2=31;
			}				
		}else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}else{
				$d2=31;
			}
		}
        $hariini = date("Y-m-d H:i:s");		
		$tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tgls2="$m";
    	$tpl->Assign('BLN',$tgls);			  
		$tpl->Assign('BLN2',$tgls2);	  	
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
  		// GET LENGTH DAY
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));	
        $tpl->assign(array(
        'CBDEPT' => $cbdept,
        'm'      => $m,
        'COLS'	 => $day,	
        'y'      => $y,
        'did'    => $did,
        'VPOLI'  => ($did=="")? 'SEMUA POLIKLINIK' : strtoupper($base->dbGetOne("SELECT name_formal FROM department WHERE did = $did")),
        'VTGL'   => $month .' '. $y,
        ));
        
        if($btampil!=""){
            $adddid = "";
            if($did!="") $adddid = " AND s.did = $did ";
            //buatnyari isinya nih =====================================
            $sqq = "SELECT a.ptiid, count(r.bprid) as jml, to_char(r.input_date, 'DD') as dd, rg.is_inpatient, rg.pid 
                    FROM patient_tindakan a 
					INNER JOIN regpatient rg ON rg.regpid = a.regpid
                    INNER JOIN poly_tdk_list t ON a.ptiid = t.ptiid 
                    INNER JOIN poly_tdk_sub s ON t.ptsid = s.ptsid 
                    INNER JOIN bill_patient_row r ON a.ptid = r.bill_id AND a.regpid = r.regpid AND r.bphid = 3
                    WHERE to_char(r.input_date, 'YYYY-MM') = '$y-".str_pad($m,2,"0",STR_PAD_LEFT)."' $adddid 
                    GROUP BY a.ptiid, to_char(r.input_date, 'DD'), rg.is_inpatient, rg.pid";
            //echo "<pre>$sqx</pre>";
            $rsq = $base->dbQuery($sqq);
            while(!$rsq->EOF)
            {
				$typexx = "";
				if($rsq->fields['pid']==0){
					$typexx = 'OTC';
				}else if($rsq->fields['is_inpatient']=='t'){
					$typexx = 'IP';
				}else{
					$typexx = 'OP';
				}
				$ptiid     = $rsq->fields['ptiid'];
                $jml = @intval($rsq->fields['jml']);
                $dd  = @intval($rsq->fields['dd']);
                $TDK[$typexx][$dd] = $TDK[$typexx][$dd] + $jml;
				$TDK['TG'][$typexx] = $TDK['TG'][$typexx] + $jml;
				
                $TDK[$ptiid][$dd] = $TDK[$ptiid][$dd] + $jml;
                $TDK[$ptiid]['ALL'] = $TDK[$ptiid]['ALL'] + $jml;
				$TDK[$dd] = $TDK[$dd] + $jml;
                $rsq->moveNext();
            }
			$no = $i = 1;
			$totall = 0;
			for($i==1;$i<=$day;$i++){			
				
				$tpl->assignDynamic('zztgl', array(
    			'ZZVTANGGAL'	=> $i,
    			));	
    			$tpl->parseConcatDynamic('zztgl');
				
				$weekday = date("w",mktime(0,0,0,$m,$i,$y));
				if($weekday==0){
					$color = "#FF8A8A"; //libur
				}else{
					$color = "";
				}
				
				$tpl->assignDynamic('zzcrow_a', array(
				'VCOUNT' => $TDK['IP'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_a');
				
				$tpl->assignDynamic('zzcrow_b', array(
				'VCOUNT' => $TDK['OP'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_b');
				
				$tpl->assignDynamic('zzcrow_c', array(
				'VCOUNT' => $TDK['OTC'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_c');
				
				$tpl->assignDynamic('zztglx', array(
    			'ZZVTG_TOT'	=> $TDK[$i],
    			));	
    			$tpl->parseConcatDynamic('zztglx');
			
    			$tpl->assignDynamic('tgl', array(
    			'VTANGGAL'	=> $i,
    			));	
    			$tpl->parseConcatDynamic('tgl');
				$tpl->assignDynamic('tglx', array(
    			'VTG_TOT'	=> $TDK[$i],
    			));	
				$totall = $totall + $TDK[$i];
    			$tpl->parseConcatDynamic('tglx');
    		}
			$tpl->assign(array(
			'VJML_TDK_A' => $TDK['TG']['IP'],
			'VJML_TDK_B' => $TDK['TG']['OP'],
			'VJML_TDK_C' => $TDK['TG']['OTC'],
			
			'zztotall'	=> $totall,
			'totall'	=> $totall,
			));
            //echo "<pre>";var_dump($TDK);echo "</pre>";
            //buat tampilannya ===========================================
            $sqlc = "SELECT t.ptiid, t.tdkname, d.name_formal 
                    FROM poly_tdk_list t 
                    INNER JOIN poly_tdk_sub s ON t.ptsid = s.ptsid  
					INNER JOIN department d ON d.did = s.did 
                    LEFT JOIN poly_tdk_tarif r ON (r.hcid=0 AND r.ptiid = t.ptiid AND r.ttid=1 AND r.fgid=1)
                    WHERE 1=1 $adddid 
                    ORDER BY d.name_formal, t.tdkname ASC";
            $rsc = $base->dbQuery($sqlc);
            if($rsc->EOF){
                $tpl->assign('row','<tr><td colspan="'.($day+6).'">Data kosong</td></tr>');
            }else{
                $no = 1;
                while(!$rsc->EOF){
                    $ptiid = $rsc->fields['ptiid'];
                    $tpl->assignDynamic('row',array(
    				'VNO'      => $no++,
    				'VNM_TDK'  => $rsc->fields['tdkname'],
                    'VJNS_TDK' => $rsc->fields['name_formal'],
                    'VJML_TDK' => $TDK[$ptiid]['ALL'],
                   	'VKET'     => '',
        			));
        			$j=1;
                    while($j<=$day){
                        //hari libur or hari kerja
        				$weekday = date("w",mktime(0,0,0,$m,$j,$y));
                        if($weekday==0){
        					$color = "#FF8A8A"; //libur
        				}else{
        					$color = "";
        				}
                        $tpl1->assignDynamic('crow', array(
    					'VCOUNT' => $TDK[$ptiid][$j],
    					'VCOLOR' => $color,
    				    ));
                        $tpl1->parseConcatDynamic('crow');
        				$j++;
                    }
                    $tpl->parseConcatDynamic('row');
                    $tpl2->emptyparsedpage();
        			$rsc->movenext();
                }
            }
        }else{
            $tpl->assign(array(
            'btampil' => 'none',
            ));
        }
  		$this->tpl=$tpl;  
	}/*}}}*/

	function sub_rekap_tindakan_medis($base)/*{{{*/
    {
		//$base->db->debug = true;
		$dp = new dateparse;
  		$is_excel = $this->get_var('is_excel');
   	    if($is_excel=="1"){
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_all_dept.xls');
			$tpl = $base->_get_tpl('rekap_tindakan_medis_xls.html');
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS' , $css);
		}
		else{
			$tpl=&$base->_get_tpl('rekap_tindakan_medis.html');
			$tpl->assign('DISPLAY', "");
			$tpl->assign('DISPLAY2', "");
		}
  		$tpl->defineDynamicBlock(array('tgl','tglx','zztgl','zzcrow_a','zzcrow_b','zzcrow_c','zztglx'));
  		$tpl1 = & $tpl->defineDynamicBlock('row');
        $tpl2 = & $tpl1->defineDynamicBlock('crow');
        
        $m = $this->get_var('m');
		$y = $this->get_var('y');
		$did	= $this->get_var('did');
        $btampil = $this->get_var('btampil');
    	$sql = "SELECT name_short,did FROM department 
				WHERE is_sub_dept = 't' AND 
					dept_type = '0' 
				  AND is_del = FALSE 
				  AND is_inactive = FALSE 
				  OR did in (15,16)
				  ORDER BY name_short";
    	$rs  = $base->dbquery($sql);
    	$cbdept = $rs->getMenu2('did',$did,true,false,false,' id="did" class="textbox"');
        
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}else{
				$d2=31;
			}				
		}else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}else{
				$d2=31;
			}
		}
        $hariini = date("Y-m-d H:i:s");		
		$tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tgls2="$m";
    	$tpl->Assign('BLN',$tgls);			  
		$tpl->Assign('BLN2',$tgls2);	  	
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
  		// GET LENGTH DAY
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));	
        $tpl->assign(array(
        'CBDEPT' => $cbdept,
        'm'      => $m,
        'COLS'	 => $day,	
        'y'      => $y,
        'did'    => $did,
        'VPOLI'  => ($did=="")? 'SEMUA POLIKLINIK' : strtoupper($base->dbGetOne("SELECT name_formal FROM department WHERE did = $did")),
        'VTGL'   => $month .' '. $y,
        ));
        
        if($btampil!=""){
            $adddid = "";
            if($did!="") $adddid = " AND s.did = $did ";
            //buatnyari isinya nih =====================================
			if($did==15){ //query lab
				$sqq = "SELECT a.lpid as ptiid , count(e.bprid) as jml, to_char(e.input_date, 'DD') as dd,rg.is_inpatient, rg.pid
						FROM laboratory_order_chem_detail a 
							INNER JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, 
							laboratory_order_chem b 
							INNER JOIN regpatient rg ON rg.regpid = b.regpid
							,laboratory_param c, lab_paramgroup d
						WHERE to_char(e.input_date, 'YYYY-MM') = '$y-".str_pad($m,2,"0",STR_PAD_LEFT)."'
									AND a.is_billed='t' AND a.lpid_parent IS NULL AND a.locid = b.locid 
									AND a.lpid = c.lpid AND c.lpgid = d.lpgid
						GROUP BY a.lpid, to_char(e.input_date, 'DD'),rg.is_inpatient, rg.pid";
			}else if($did==16){ //query rad
				$sqq = "SELECT a.rsid as ptiid , count(e.bprid) as jml, to_char(e.input_date, 'DD') as dd,rg.is_inpatient, rg.pid
						FROM radiologi_order a
							INNER JOIN bill_patient_row e ON e.bphid = 5 AND e.bill_id = a.roid,
							radiologi_order_mst b
							INNER JOIN regpatient rg ON rg.regpid = b.regpid
							, radiologi_setup c, radiologi_group d
						WHERE to_char(e.input_date, 'YYYY-MM') = '$y-".str_pad($m,2,"0",STR_PAD_LEFT)."'
							AND e.bpid NOTNULL AND a.romid = b.romid
							AND a.rsid = c.rsid AND c.rgrid = d.rgrid

						GROUP BY a.rsid, to_char(e.input_date, 'DD'),rg.is_inpatient, rg.pid ";
			}else
				$sqq = "SELECT a.ptiid, count(r.bprid) as jml, to_char(r.input_date, 'DD') as dd, rg.is_inpatient, rg.pid 
						FROM patient_tindakan a 
						INNER JOIN regpatient rg ON rg.regpid = a.regpid
						INNER JOIN poly_tdk_list t ON a.ptiid = t.ptiid 
						INNER JOIN poly_tdk_sub s ON t.ptsid = s.ptsid 
						INNER JOIN bill_patient_row r ON a.ptid = r.bill_id AND a.regpid = r.regpid AND r.bphid = 3
						WHERE to_char(r.input_date, 'YYYY-MM') = '$y-".str_pad($m,2,"0",STR_PAD_LEFT)."' $adddid 
						GROUP BY a.ptiid, to_char(r.input_date, 'DD'), rg.is_inpatient, rg.pid";
            //echo "<pre>$sqq</pre>";
            $rsq = $base->dbQuery($sqq);
            while(!$rsq->EOF)
            {
				$typexx = "";
				if($rsq->fields['pid']==0){
					$typexx = 'OTC';
				}else if($rsq->fields['is_inpatient']=='t'){
					$typexx = 'IP';
				}else{
					$typexx = 'OP';
				}
				$ptiid     = $rsq->fields['ptiid'];
                $jml = @intval($rsq->fields['jml']);
                $dd  = @intval($rsq->fields['dd']);
                $TDK[$typexx][$dd] = $TDK[$typexx][$dd] + $jml;
				$TDK['TG'][$typexx] = $TDK['TG'][$typexx] + $jml;
				
                $TDK[$ptiid][$dd] = $TDK[$ptiid][$dd] + $jml;
                $TDK[$ptiid]['ALL'] = $TDK[$ptiid]['ALL'] + $jml;
				$TDK[$dd] = $TDK[$dd] + $jml;
                $rsq->moveNext();
            }
			$no = $i = 1;
			$totall = 0;
			for($i==1;$i<=$day;$i++){			
				
				$tpl->assignDynamic('zztgl', array(
    			'ZZVTANGGAL'	=> $i,
    			));	
    			$tpl->parseConcatDynamic('zztgl');
				
				$weekday = date("w",mktime(0,0,0,$m,$i,$y));
				if($weekday==0){
					$color = "#FF8A8A"; //libur
				}else{
					$color = "";
				}
				
				$tpl->assignDynamic('zzcrow_a', array(
				'VCOUNT' => $TDK['IP'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_a');
				
				$tpl->assignDynamic('zzcrow_b', array(
				'VCOUNT' => $TDK['OP'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_b');
				
				$tpl->assignDynamic('zzcrow_c', array(
				'VCOUNT' => $TDK['OTC'][$i],
				'VCOLOR' => $color,
				));
				$tpl->parseConcatDynamic('zzcrow_c');
				
				$tpl->assignDynamic('zztglx', array(
    			'ZZVTG_TOT'	=> $TDK[$i],
    			));	
    			$tpl->parseConcatDynamic('zztglx');
			
    			$tpl->assignDynamic('tgl', array(
    			'VTANGGAL'	=> $i,
    			));	
    			$tpl->parseConcatDynamic('tgl');
				$tpl->assignDynamic('tglx', array(
    			'VTG_TOT'	=> $TDK[$i],
    			));	
				$totall = $totall + $TDK[$i];
    			$tpl->parseConcatDynamic('tglx');
    		}
			$tpl->assign(array(
			'VJML_TDK_A' => $TDK['TG']['IP'],
			'VJML_TDK_B' => $TDK['TG']['OP'],
			'VJML_TDK_C' => $TDK['TG']['OTC'],
			
			'zztotall'	=> $totall,
			'totall'	=> $totall,
			));
            //echo "<pre>";var_dump($TDK);echo "</pre>";
            //buat tampilannya ===========================================
		if($did==15){
			$sqlc = "SELECT a.lpid as ptiid, a.lpname as tdkname,(SELECT name_formal FROM department WHERE did = 15) as name_formal
					FROM laboratory_param a 
						,laboratory_param c, lab_paramgroup d
					WHERE 1=1 AND a.lpid = c.lpid AND c.lpgid = d.lpgid";
		}else if($did == 16){
			$sqlc = "SELECT a.rsid as ptiid, a.jenis_periksa as tdkname,(SELECT name_formal FROM department WHERE did = 16) as name_formal
					FROM radiologi_setup a,radiologi_setup c, radiologi_group d
					WHERE 1=1 AND a.rsid = c.rsid AND c.rgrid = d.rgrid";
		}else 
		$sqlc = "	SELECT t.ptiid, t.tdkname, d.name_formal 
					FROM poly_tdk_list t 
						INNER JOIN poly_tdk_sub s ON t.ptsid = s.ptsid  
						INNER JOIN department d ON d.did = s.did 
						LEFT JOIN poly_tdk_tarif r ON (r.hcid=0 AND r.ptiid = t.ptiid AND r.ttid=1 AND r.fgid=1)
					WHERE 1=1 $adddid 
					ORDER BY d.name_formal, t.tdkname ASC";
			//echo "<pre>$sqlc</pre>";
            $rsc = $base->dbQuery($sqlc);
            if($rsc->EOF){
                $tpl->assign('row','<tr><td colspan="'.($day+6).'">Data kosong</td></tr>');
            }else{
                $no = 1;
                while(!$rsc->EOF){
                    $ptiid = $rsc->fields['ptiid'];
                    $tpl->assignDynamic('row',array(
    				'VNO'      => $no++,
    				'VNM_TDK'  => $rsc->fields['tdkname'],
                    'VJNS_TDK' => $rsc->fields['name_formal'],
                    'VJML_TDK' => $TDK[$ptiid]['ALL'],
                   	'VKET'     => '',
        			));
        			$j=1;
                    while($j<=$day){
                        //hari libur or hari kerja
        				$weekday = date("w",mktime(0,0,0,$m,$j,$y));
                        if($weekday==0){
        					$color = "#FF8A8A"; //libur
        				}else{
        					$color = "";
        				}
                        $tpl1->assignDynamic('crow', array(
    					'VCOUNT' => $TDK[$ptiid][$j],
    					'VCOLOR' => $color,
    				    ));
                        $tpl1->parseConcatDynamic('crow');
        				$j++;
                    }
                    $tpl->parseConcatDynamic('row');
                    $tpl2->emptyparsedpage();
        			$rsc->movenext();
                }
            }
        }else{
            $tpl->assign(array(
            'btampil' => 'none',
            ));
        }
  		$this->tpl=$tpl;  
	}/*}}}*/
	
	function sub_morning_breafing_report($base) 
	{
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		$ruang = $this->get_var('ruang','Pendaftaran');
		$petugas = $this->get_var('petugas','FO');

		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = date('d-m-Y', strtotime('+1 day', strtotime($tgl1)));
				
		if($is_excel=="t"){        		
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_morning_briefing.xls');
			$tpl = $base->_get_tpl("morning_breafing_report_xls.html");
		} else if ($is_print=='t') {
			$tpl = $base->_get_tpl("morning_breafing_report_print.html");
		} else {
			$tpl = $base->_get_tpl("morning_breafing_report.html");
		}
		
		$tpl->defineDynamicBlock(array('row_ip_in','row_ip_out','row_op'));
		
		$this->info_rs($base,$tpl);
		
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
		
		$tpl->assign(array(
			'VTGL1'			=> $tgl1,
			'VRUANG'			=> $ruang,
			'VPETUGAS'			=> $petugas,
			'VURL_XLS'	=> str_replace("&is_excel=t&ruang=$ruang&petugas=$petugas", "", str_replace("&is_print=t","",$_SERVER["QUERY_STRING"]))."&is_excel=t",
		));
		
		$tgl1X = $tgl1 . ' 07:00'; //10-02-2016 07:00
		$tgl3X = $tgl1 . ' 14:00'; //10-02-2016 14:00
		$tgl4X = $tgl1 . ' 21:00'; //10-02-2016 21:00
		$tgl2X = $tgl2 . ' 07:00'; //11-02-2016 07:00
		
		$sql  = "SELECT get_name(a.pid) pasien, get_name(a.doctor_id) dokter, 
						a.reg_date, a.discharge_date,	a.regpid,
						(case when a.current_dept_nr=26 then true else a.is_inpatient end) is_inpatient,     
						a.is_discharged, a.pid, a.current_dept_nr as dept_nr, coalesce(a.ifirm_id,0) ifirm_id,
						b.name_formal
					FROM regpatient a
						LEFT JOIN department b ON (a.current_dept_nr=b.did)
					WHERE a.pid > 0 AND a.current_dept_nr NOT IN (15,16,27)
						AND (DATE(a.reg_date) BETWEEN DATE('$tgl1X') AND DATE('$tgl2X')
						OR DATE(a.discharge_date) BETWEEN DATE('$tgl1X') AND DATE('$tgl2X'))
					ORDER BY a.discharge_date ASC";
						
		$rs=$base->dbQuery($sql);
		
		// if($_SESSION['userdata']->pid=='1')echo "<pre>".$sql."</pre>";

		$time1 = strtotime($tgl1X);
		$time2 = strtotime($tgl2X);
		$time3 = strtotime($tgl3X);
		$time4 = strtotime($tgl4X);
		
		$ranap_in = array();
		$ranap_out = array();
		$rajal = array();
		
		if($rs->EOF) {
		
		} else {
			
			$ip_in = $ip_out = $op = 1;
			// $rajal2['pagi']['sps'] = $rajal2['pagi']['ugd'] = $rajal2['pagi']['hd'] = 0;
			// $rajal2['siang']['sps'] = $rajal2['siang']['ugd'] = $rajal2['siang']['hd'] = 0;
			// $rajal2['malam']['sps'] = $rajal2['malam']['ugd'] = $rajal2['malam']['hd'] = 0;
			
			while(!$rs->EOF) {
				$is_inpatient = $rs->fields['is_inpatient'];
				$reg_date = date('d-m-Y H:i',strtotime($rs->fields['reg_date']));
				$discharge_date = date('d-m-Y H:i',strtotime($rs->fields['discharge_date']));
				$regpid = $rs->fields['regpid'];
				
				//array ranap in
				if ($is_inpatient=='t' && (strtotime($reg_date)>=$time1 && strtotime($reg_date)<$time2) ) {
					$ranap_in[$regpid]['pid'] = $rs->fields['pid'];
					$ranap_in[$regpid]['ifirm_id'] = $rs->fields['ifirm_id'];
					$ranap_in[$regpid]['umum'] = ($rs->fields['ifirm_id']=='0') ? 'V' : '';
					$ranap_in[$regpid]['kontraktor'] = ($rs->fields['ifirm_id']!='0' && $rs->fields['ifirm_id']!=$ifirm_bpjs) ? 'V' : '';
					$ranap_in[$regpid]['jkn'] = ($rs->fields['ifirm_id']==$ifirm_bpjs) ? 'V' : '';
					$ranap_in[$regpid]['pasien'] = $rs->fields['pasien'];
					$ranap_in[$regpid]['dokter'] = $rs->fields['dokter'];
					$ranap_in[$regpid]['tgl_regis'] = date('d-m-Y',strtotime($rs->fields['reg_date']));
					$ranap_in[$regpid]['jam_regis'] = date('H:i',strtotime($rs->fields['reg_date']));
				}
				
				//array ranap out
				if ($is_inpatient=='t' && (strtotime($discharge_date)>=$time1 && strtotime($discharge_date)<$time2) ) {
					$ranap_out[$regpid]['pid'] = $rs->fields['pid'];
					$ranap_out[$regpid]['pasien'] = $rs->fields['pasien'];
					$ranap_out[$regpid]['dokter'] = $rs->fields['dokter'];
					$ranap_out[$regpid]['tgl_pulang'] = date('d-m-Y',strtotime($rs->fields['discharge_date']));
					$ranap_out[$regpid]['jam_pulang'] = date('H:i',strtotime($rs->fields['discharge_date']));
				}
				
				//array rajal
				if ($is_inpatient=='f' && (strtotime($reg_date)>=$time1 && strtotime($reg_date)<$time2) ) {
				
					$rajal[$regpid]['reg_date'] = $reg_date;
					
					$rajal[$regpid]['umum_sps'] = ($rs->fields['ifirm_id']=='0' && ($rs->fields['dept_nr'] != '81' && $rs->fields['dept_nr'] != '18') ) ? 1 : 0;
					$rajal[$regpid]['umum_ugd'] = ($rs->fields['ifirm_id']=='0' && ($rs->fields['dept_nr'] == '18') ) ? 1 : 0;
					$rajal[$regpid]['umum_hd'] = ($rs->fields['ifirm_id']=='0' && ($rs->fields['dept_nr'] == '81') ) ? 1 : 0;
					
					$rajal[$regpid]['kontraktor_sps'] = (($rs->fields['ifirm_id']!='0' && $rs->fields['ifirm_id']!=$ifirm_bpjs) && ($rs->fields['dept_nr'] != '81' && $rs->fields['dept_nr'] != '18'))? 1 : 0;
					$rajal[$regpid]['kontraktor_ugd'] = (($rs->fields['ifirm_id']!='0' && $rs->fields['ifirm_id']!=$ifirm_bpjs) && ($rs->fields['dept_nr'] == '18'))? 1 : 0;
					$rajal[$regpid]['kontraktor_hd'] = (($rs->fields['ifirm_id']!='0' && $rs->fields['ifirm_id']!=$ifirm_bpjs) && ($rs->fields['dept_nr'] == '81')) ? 1 : 0;
					
					$rajal[$regpid]['jkn_sps'] = (($rs->fields['ifirm_id']==$ifirm_bpjs) && ($rs->fields['dept_nr'] != '81' && $rs->fields['dept_nr'] != '18')) ? 1 : 0;
					$rajal[$regpid]['jkn_ugd'] = (($rs->fields['ifirm_id']==$ifirm_bpjs) && ($rs->fields['dept_nr'] == '18')) ? 1 : 0;
					$rajal[$regpid]['jkn_hd'] = (($rs->fields['ifirm_id']==$ifirm_bpjs) && ($rs->fields['dept_nr'] == '81')) ? 1 : 0;
				}
				
				$rs->moveNext();
			}
			
			if(is_array($ranap_in)) ksort($ranap_in);
		}
		
		$this->_list_ranap_in($base,$tpl,$ranap_in);
		$this->_list_ranap_out($base,$tpl,$ranap_out);
		$this->_list_rajal($base,$tpl,$rajal,$tgl1X,$tgl2X,$tgl3X,$tgl4X);
		
		$this->tpl = $tpl;
	}
	
	function _list_ranap_in($base,$tpl,$ranap_in) {		
		// $this->myprint_r($ranap_in);
		if (empty($ranap_in)) {
			$tpl->assign("row_ip_in","<tr><td colspan='5' align='center'>tidak ada data.</td></tr>");
		}	else {
			$i = 1;
			foreach($ranap_in as $k=>$rs) {
				$keterangan = '['.$this->get_medical_record_id($rs['pid']).'] ';
				$keterangan .= $rs['pasien'] . ' - ' . $rs['dokter'] . '&nbsp;&nbsp;&nbsp;';
				$keterangan .= '<b>(' . $rs['tgl_regis'] . ' ' . $rs['jam_regis'] . ')</b>';
				$tpl->assignDynamic('row_ip_in', array(
					'VNO'			=> $i++,
					'VUMUM'		=> $rs['umum'],
					'VKONTRAKTOR'		=> $rs['kontraktor'],
					'VJKN'		=> $rs['jkn'],
					'VKETERANGAN'		=> $keterangan,
				));
				$tpl->parseConcatDynamic('row_ip_in');
			}
		}
		
		return $tpl;
	}
	
	function _list_ranap_out($base,$tpl,$ranap_out) {
		// $this->myprint_r($ranap_out);
		if (empty($ranap_out)) {
			$tpl->assign("row_ip_out","<tr><td colspan='5' align='center'>tidak ada data.</td></tr>");
		}	else {
			$i = 1;
			foreach($ranap_out as $k=>$rs) {
				$keterangan = '['.$this->get_medical_record_id($rs['pid']).'] ';
				$keterangan .= $rs['pasien'] . ' - ' . $rs['dokter'] . '&nbsp;&nbsp;&nbsp;';
				$keterangan .= '<b>(' . $rs['tgl_pulang'] . ' ' . $rs['jam_pulang'] . ')</b>';
				$tpl->assignDynamic('row_ip_out', array(
					'VNO'			=> $i++,
					'VUMUM'		=> $rs['umum'],
					'VKONTRAKTOR'		=> $rs['kontraktor'],
					'VJKN'		=> $rs['jkn'],
					'VKETERANGAN'		=> $keterangan,
				));
				$tpl->parseConcatDynamic('row_ip_out');
			}
		}
	}
	
	function _list_rajal($base,$tpl,$rajal,$tgl1X,$tgl2X,$tgl3X,$tgl4X) {
		// $this->myprint_r($rajal);
		$rajal2['pagi'] = array();
		$rajal2['siang'] = array();
		$rajal2['malam'] = array();
		$total_all = array();
		foreach($rajal as $k=>$rs) {
			$reg_date = $rs['reg_date'] ;
			
			if(strtotime($reg_date) >= strtotime($tgl1X) && strtotime($reg_date) <= strtotime($tgl3X) ) { //pagi = 07:00 - 14:00
				$rajal2['pagi']['umum_sps'] += $rs['umum_sps'];
				$rajal2['pagi']['umum_ugd'] += $rs['umum_ugd'];
				$rajal2['pagi']['umum_hd'] += $rs['umum_hd'];
				$rajal2['pagi']['kontraktor_sps'] += $rs['kontraktor_sps'];
				$rajal2['pagi']['kontraktor_ugd'] += $rs['kontraktor_ugd'];
				$rajal2['pagi']['kontraktor_hd'] += $rs['kontraktor_hd'];
				$rajal2['pagi']['jkn_sps'] += $rs['jkn_sps'];
				$rajal2['pagi']['jkn_ugd'] += $rs['jkn_ugd'];
				$rajal2['pagi']['jkn_hd'] += $rs['jkn_hd'];
			} else if(strtotime($reg_date) > strtotime($tgl3X) && strtotime($reg_date) <= strtotime($tgl4X) ) { //siang = 14:01 - 21:00
				$rajal2['siang']['umum_sps'] += $rs['umum_sps'];
				$rajal2['siang']['umum_ugd'] += $rs['umum_ugd'];
				$rajal2['siang']['umum_hd'] += $rs['umum_hd'];
				$rajal2['siang']['kontraktor_sps'] += $rs['kontraktor_sps'];
				$rajal2['siang']['kontraktor_ugd'] += $rs['kontraktor_ugd'];
				$rajal2['siang']['kontraktor_hd'] += $rs['kontraktor_hd'];
				$rajal2['siang']['jkn_sps'] += $rs['jkn_sps'];
				$rajal2['siang']['jkn_ugd'] += $rs['jkn_ugd'];
				$rajal2['siang']['jkn_hd'] += $rs['jkn_hd'];
			} else { //malam = 21:01 - 06:59
				$rajal2['malam']['umum_sps'] += $rs['umum_sps'];
				$rajal2['malam']['umum_ugd'] += $rs['umum_ugd'];
				$rajal2['malam']['umum_hd'] += $rs['umum_hd'];
				$rajal2['malam']['kontraktor_sps'] += $rs['kontraktor_sps'];
				$rajal2['malam']['kontraktor_ugd'] += $rs['kontraktor_ugd'];
				$rajal2['malam']['kontraktor_hd'] += $rs['kontraktor_hd'];
				$rajal2['malam']['jkn_sps'] += $rs['jkn_sps'];
				$rajal2['malam']['jkn_ugd'] += $rs['jkn_ugd'];
				$rajal2['malam']['jkn_hd'] += $rs['jkn_hd'];
			}
			
			$tot_umum_sps += $rs['umum_sps'];
			$tot_umum_ugd += $rs['umum_ugd'];
			$tot_umum_hd += $rs['umum_hd'];
			$tot_kontraktor_sps += $rs['kontraktor_sps'];
			$tot_kontraktor_ugd += $rs['kontraktor_ugd'];
			$tot_kontraktor_hd += $rs['kontraktor_hd'];
			$tot_jkn_sps += $rs['jkn_sps'];
			$tot_jkn_ugd += $rs['jkn_ugd'];
			$tot_jkn_hd += $rs['jkn_hd'];
		} //end foreach rajal 
		
		$total_all[] = $rajal2['pagi']['jumlah'] = array_sum($rajal2['pagi']);
		$total_all[] = $rajal2['siang']['jumlah'] = array_sum($rajal2['siang']);
		$total_all[] = $rajal2['malam']['jumlah'] = array_sum($rajal2['malam']);
		
		$i = 1;
		foreach($rajal2 as $k=>$rs) {
			// $this->myprint_r($rajal2);
			$tpl->assignDynamic('row_op',array(
				'VNO'			=> $i++,
				'VJADWAL'	=> $k,
				'VUMUM_SP'	=> $rs['umum_sps'],
				'VUMUM_UGD'	=> $rs['umum_ugd'],
				'VUMUM_HD'	=> $rs['umum_hd'],
				'VKONTRAK_SP'	=> $rs['kontraktor_sps'],
				'VKONTRAK_UGD'	=> $rs['kontraktor_ugd'],
				'VKONTRAK_HD'	=> $rs['kontraktor_hd'],
				'VJKN_SP'	=> $rs['jkn_sps'],
				'VJKN_UGD'	=> $rs['jkn_ugd'],
				'VJKN_HD'	=> $rs['jkn_hd'],
				'VJUMLAH'	=> ($rs['jumlah'] == 0) ? '' : $rs['jumlah'],
			));
			$tpl->parseConcatDynamic('row_op');
		}
		
		$tpl->assign(array(
			'VTOT_UMUM_SP'	=>$tot_umum_sps,
			'VTOT_UMUM_UGD'	=>$tot_umum_ugd,
			'VTOT_UMUM_HD'	=>$tot_umum_hd,
			'VTOT_KONTRAK_SP'	=>$tot_kontraktor_sps,
			'VTOT_KONTRAK_UGD'	=>$tot_kontraktor_ugd,
			'VTOT_KONTRAK_HD'	=>$tot_kontraktor_hd,
			'VTOT_JKN_SP'	=>$tot_jkn_sps,
			'VTOT_JKN_UGD'	=>$tot_jkn_ugd,
			'VTOT_JKN_HD'	=>$tot_jkn_hd,
			'VTOT_JUMLAH' => array_sum($total_all),
			'SID'	=> MYSID,
		));
	}
	
	function sub_get_combo_dept ($base) /*{{{*/
    {
        $is_inp = $this->get_var('is_inp');

        $addSQL = "";
        if ($is_inp == 't')
            $addSQL = "AND c.did = 54";
        elseif ($is_inp == 'f')
            $addSQL = "AND c.did != 54";

        //B: department combo ===========
		$sql = "SELECT c.name_short, c.did 
				FROM poly_tdk_list a
				INNER JOIN poly_tdk_list_sub BBB ON a.ptiid = BBB.ptiid
				INNER JOIN poly_tdk_sub b ON BBB.ptsid = b.ptsid
				INNER JOIN department c ON c.did = b.did AND c.is_dept_list <> '3' AND c.dept_type = '0'
				WHERE c.is_del <> 't' $addSQL
				GROUP BY c.did, c.name_short
				ORDER BY c.name_short";
		$rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
        	$combo = $rs->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did" onchange="changeTreat();"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_get_combo_treat ($base) /*{{{*/
    {
    	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $did = $this->get_var('did', 0);

        $addSQL = '';
        if ($did != 0)
        	$addSQL = "AND b.did = ".$did;

		$sql = "SELECT a.tdkname, a.ptiid 
				FROM poly_tdk_list a
				INNER JOIN poly_tdk_list_sub BBB ON a.ptiid = BBB.ptiid
				INNER JOIN poly_tdk_sub b ON BBB.ptsid = b.ptsid
				INNER JOIN department c ON c.did = b.did AND c.is_dept_list <> '3' AND c.dept_type = '0'
				WHERE c.is_del <> 't' $addSQL
				ORDER BY a.tdkname";
		$rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
        	$combo = $rs->getMenu2('ptiid', $ptiid, true, false, 0, 'class="textbox" id="ptiid"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/
	
	function sub_rekap_tindakan_pasien($base) /*{{{*/
	{
	//	 if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_print == 't') {
			$tpl = $base->_get_tpl('report_tindakan_pasien_prn.html');
		} elseif ($is_excel == 't') {
      $tpl = $base->_get_tpl('report_tindakan_pasien_prn.html');
      $this->no_format_money =true;
      
      $tpl->defineDynamicBlock('print');
      $tpl->assign('print','');
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_tindakan_pasien'.$row.'.xls');
    
      $filename 	= $base->kcfg['basedir']."/images/style.css";
      $fd 		= fopen ($filename, "r");
      $css 		= fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS'	, $css);
    } else {
			$tpl = $base->_get_tpl('report_tindakan_pasien.html');
		}
		$tpl->defineDynamicBlock('row');
		
		$start      	= $this->get_var('tgl1',date('d-m-Y'));		
		$end        	= $this->get_var('tgl2',date('d-m-Y'));	
		$tdkname      = $this->get_var('tdkname');	
		$did      		= $this->get_var('did');
		$norm	        = trim($this->get_var('norm'));
		$noreg	      = trim($this->get_var('noreg'));	
		$nama_pasien	= $this->get_var('nama_pasien');	
		$jenis	      = $this->get_var('jenis');
		$statusbill	  = $this->get_var('statusbill');
		$ptiid	  = $this->get_var('ptiid');
		$place = $this->get_var('place');
		$startX = $dp->iddate2isodate($start);
		$endX 	= $dp->iddate2isodate($end);
		$pid		= str_replace("-","",$norm);
		$hcid = $this->get_var('hcid');
		$ifirm_id = $this->get_var('ifirm_id');
		$bphid = $this->get_var('bphid');

		if($jenis=='t'){
			$chek1  = 'selected';
			$chek2  = '';

			$disp_ri = '';
			$disp_rj = 'none';
			$title = 'Rawat Inap';
		}elseif($jenis=='f'){
			$chek1  = '';
			$chek2  = 'selected';

			$disp_ri = 'none';
			$disp_rj = '';
			$title = 'Rawat Jalan';
		}

		if($statusbill=='t'){
			$chek3  = 'selected';
			$chek4  = '';
			$statusbillsearch       = "IS NOT NULL";
		}elseif($statusbill=='f'){
			$chek3  = '';
			$chek4  = 'selected';
			$statusbillsearch       = "IS NULL";
		}	

		if ($did == 54)
			$did = 5;
		
		$addsql  = "";
		$add_sql2 ="AND date(a.input_date) BETWEEN date('".$startX."') AND date('".$endX."')";
		if($pid!='') $addsql         .= " AND b.pid='".$pid."'";
		if($noreg!='') $addsql        .= " AND b.no_reg='".$noreg."'";
		if($nama_pasien!='') $addsql  .= " AND (upper(c.name_real) like upper('%".$nama_pasien."%') OR  upper(b.nama_bebas) like upper('%".$nama_pasien."%'))  ";
		if($jenis!='') $addsql  .= " AND COALESCE(b.is_inpatient,'f')='".$jenis."'";
		if($statusbill!='') $addsql  .= " AND a.bpid ".$statusbillsearch."";
		if($tdkname!='') $addsql  .= " AND LOWER(a.description) LIKE LOWER('%$tdkname%') ";
		if($did!='') $addsql  .= " AND b.current_dept_nr = $did ";
		if($ptiid!='') $addsql  .= " AND d.ptiid = $ptiid ";
		if ($bphid) $addsql .= " AND a.bphid = ".$bphid;

		#if($place!='') $addsql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$place."'";
		// if($place!='') $addsql .= " AND (SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$place."'";
		if($place!='') $addsql .= " AND (SELECT room_prefix FROM vhotel_allbed WHERE hbid = b.current_bed_nr) = '".$place."'";

		if($hcid!='')
			$addsql .= " AND  (CASE WHEN b.is_inpatient = 't' THEN
			      				(SELECT hcid FROM hotel_class WHERE hcid = (SELECT hcid FROM vhotel_allbed WHERE hbid = b.current_bed_nr))
			      			ELSE
			      				0
			      			END) = ".$hcid;

		if($this->get_var('versi10')!= '')
		{
			$addsql .= "AND d.jumlah > 2";
			// $add_sql2 = '';
		}

		if($ifirm_id != '') $addsql .= " AND b.ifirm_id = {$ifirm_id}";

		# TOTAL JUMLAH TINDAKAN PASIEN

			$totals = $base->dbGetone("SELECT count(*)
						FROM bill_patient_row a 
								LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (b.pid = c.pid)
								LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid)
								LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
								 LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
                LEFT JOIN bill_patient_header g ON (a.bphid = g.bphid)
                JOIN bill_patient h ON (a.bpid = h.bpid)

								WHERE 1=1 AND a.bphid NOT IN (16,40,6,7,1,8,17)
								
								$addsql
								$add_sql2
								");

			$tpl->assign('VJML_POL',$totals);

		# END TOTAL JUMLAH TINDAKAN PASIEN
		
		$sql = "SELECT DATE(h.bill_date) as tgl_bill,a.input_date as tgl_input,b.no_reg,b.pid,a.description as tdkname,
								(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as namapasien,
								a.numcount as jml,COALESCE(a.amount,0)+COALESCE(a.potongan,0) as harga,COALESCE(a.amount,0)+COALESCE(a.potongan,0)+COALESCE(discount,0) as harga_awal, COALESCE(a.discount,0) as diskon,
								(CASE WHEN a.bpid IS NULL THEN 'Not Billed' ELSE 'Billed' END) as status,COALESCE(f.ifirm_name,'PRIBADI') as penjamin, g.hdrname,(CASE WHEN b.is_inpatient IS NOT TRUE THEN i.name_formal ELSE COALESCE(j.class_name,'')||' - '||COALESCE(j.room_prefix,'') END) as poli
						FROM bill_patient_row a 
								LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (b.pid = c.pid)
								LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid)
								LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
								LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
								LEFT JOIN bill_patient_header g ON (a.bphid = g.bphid)
						  	JOIN bill_patient h ON (a.bpid = h.bpid)
								LEFT JOIN department i ON (b.current_dept_nr = i.did)
								LEFT JOIN vhotel_allbed j ON (b.current_bed_nr = j.hbid)
						WHERE 1=1 AND a.bphid NOT IN(16,40,6,7,1,8,17)
								
								$addsql
								$add_sql2
								
						ORDER BY input_date,no_reg ASC";
						
		if ($is_print == 't' || $is_excel == 't') 
		{
			$rs = $base->dbQuery($sql);
			
			$i = 1;
		}else{
			$p = new TeraNavbar($base,'row');
			// $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$max_row = 25;
			$max_page = 20;
			$rs = $p->Execute($sql,$max_row,$max_page);
	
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
			
			$i = 1+($this->get_var('row')*$max_row);
		}
		
		if($rs->EOF){
			$tpl->assign('row',"<tr align='center'><td colspan='9' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
		} else {
			while(!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'NO'			    => $i++,
					'Vnoreg'   	  => $this->get_admit_key($rs->fields['no_reg']),
					'VRM'   	    => $this->get_medical_record_id($rs->fields['pid']),
					'VPASIEN'     => $rs->fields['namapasien'],
					'VTDKNAME'    => $rs->fields['tdkname'],
					'VPENJAMIN'   => $rs->fields['penjamin'],
					'VJML'        => intval($rs->fields['jml']),
					'VSTATUS'     => $rs->fields['status'],
					'VHARGA'      => $this->format_money($base,$rs->fields['harga']),
					'VHARGA_AWAL'      => $this->format_money($base,$rs->fields['harga_awal']),
					'VDISKON'      => $this->format_money($base,$rs->fields['diskon']),
					// 'VTGLINPUT'   => substr($dp->dbtstamp2stringlong($rs->fields['tgl_input']),0,-3),
					'VTGLINPUT'   => $dp->dbtstamp2stringlong($rs->fields['tgl_input']),
					'VTGLBILL'   => $dp->dbtstamp2string($rs->fields['tgl_bill']),
					'VDEPT'			=> $rs->fields['poli'],
					'VHDRNAME'    => $rs->fields['hdrname'],

				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$did = $this->get_var('did');

		$addSQLDID = "";
        if ($jenis == 't')
            $addSQLDID = "AND c.did = 54";
        elseif ($jenis == 'f')
            $addSQLDID = "AND c.did != 54";
		
		//B: department combo ===========
		$sqd = "SELECT c.name_short,c.did 
						FROM poly_tdk_list a
							INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
							INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
							INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
						WHERE c.is_del <> 't' $addSQLDID
						GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
		$rd  = $base->dbquery($sqd);
		$cb_dept = $rd->getMenu2('did',$did,true,0,0,"class=\"textbox\" id=\"did\" onchange=\"changeTreat();\"");
		//E: department combo ===========

		$addSQLTREAT = "";
        if ($did)
        	$addSQLTREAT = "AND c.did = ".$did;
		
		//B: tdkname combo ===========
		$sql_tdk = "SELECT DISTINCT a.tdkname, a.ptiid 
						FROM poly_tdk_list a
							INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
							INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
							INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
						WHERE c.is_del <> 't' $addSQLTREAT
						ORDER BY a.tdkname ASC";
		$rs_tdk  = $base->dbquery($sql_tdk);
		$cb_tdk = $rs_tdk->getMenu2('ptiid',$ptiid,true,0,0,"class=\"textbox\" id=\"ptiid\" ");
		//E: tdkname combo ===========

		//B: ifirm combo ===========
		$sql_firm = "SELECT DISTINCT a.ifirm_name, a.ifirm_id FROM insurance_firm a ORDER BY a.ifirm_name ASC";
		$rs_firm  = $base->dbquery($sql_firm);
		$cb_firm = $rs_firm->getMenu2('ifirm_id',$ifirm_id,true,0,0,"class=\"textbox\" id=\"ifirm_id\" ");
		//E: ifirm combo ===========
		
		$arr_sid = explode("=",MYSID);
		

			// $sqldp = "SELECT a.class_name, a.hcid
   //   			FROM ((SELECT class_name, hcid FROM hotel_class WHERE hcid <> 0 AND is_aktif IS TRUE)) AS a
   //   			ORDER BY a.hcid";
		$sqldp = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
     	$rsdp = $base->dbQuery($sqldp);

     	$addhcid = '';
     	if ($place)
     		$addhcid = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$place')";
		
		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_aktif = 't' $addhcid ORDER BY hcid";
     	$rsc = $base->dbQuery($sqlc);

			/*
			$sql_tdk = "SELECT DISTINCT b.hdrname, b.bphid
                  FROM bill_patient_row a, bill_patient_header b
                  WHERE a.bphid = b.bphid AND a.cost_jp <> 0
                  ORDER BY b.bphid";
			*/
			$sql_tdk = "SELECT b.hdrname, b.bphid FROM bill_patient_header b WHERE b.bphid NOT IN (16,40,6,7,1,8,17) ORDER BY b.hdrname";
      $rs_tdk = $base->dbQuery($sql_tdk);
      $cbtdk = $rs_tdk->GetMenu2('bphid', $bphid, true, false, 0, 'class="textbox" id="bphid"');


		$tpl->assign(array(
			'VMOD'				=> $this->get_var('mod'),
			'TITLE'				=> $base->getLang('Laporan Tindakan Pasien ').$title,
			'SID'					=> MYSID,
			'SID_K'				=> $arr_sid[0],
			'SID_V'				=> $arr_sid[1],
			'CBTIPETDK'   => $cbtdk,		
			'TGL1' 				=> $start,
			'TGL2' 				=> $end,
			'JENIS'    		=> $jenis,
			'STBILL'    	=> $statusbill,
			'NORM'    		=> $norm,
			'NOREG'    		=> $noreg,
			'NAMAPASIEN'  => $nama_pasien,
			'TDKNAME'  		=> $tdkname,
			'VDEPT'				=> $cb_dept,
			'VTDK'				=> $cb_tdk,
			'VFIRM'				=> $cb_firm,
			'CHECK1'    	=> $chek1,
			'CHECK2'    	=> $chek2,
			'CHECK3'    	=> $chek3,
			'CHECK4'    	=> $chek4,
			
			'URL_XLS'			=> str_replace(array("&is_excel=t", "&is_print=t"), "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			 'CB_PLACE'  => $rsdp->getMenu2('place', $place, true, false, 0, 'classs="textbox" id="dead_place" onchange="changeClass();"'),
			'CB_CLASS'=> $rsc->getMenu2('hcid',$hcid,true,false,0," class='textboxt'"),
			 'VCHECKED'		=> ($this->get_var('versi10') != '') ? 'checked' : '',
			 'VDISP_RI'		=> $disp_ri,
			 'VDISP_RJ'		=> $disp_rj,
       'header_excel' => ($is_excel == 't') ? $this->temp_kop_excel($base) : '',
       'header_print' => ($is_print == 't') ? $this->temp_kop_surat($base) : '',
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_indeks_penyakit($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $is_print = $this->get_var('is_print');
    $is_excel = $this->get_var('is_excel');
    $is_pivot = $this->get_var('is_pivot');

    if ($is_print == 't') {
      $tpl = $base->_get_tpl('report_indeks_penyakit_prn.html');
      if ($is_excel == 't') {
        $this->no_format_money =true;

        $tpl->defineDynamicBlock('print');
        $tpl->assign('print','');

        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=report_indeks_penyakit'.$row.'.xls');

        $filename   = $base->kcfg['basedir']."/images/style.css";
        $fd     = fopen ($filename, "r");
        $css    = fread ($fd, filesize ($filename));
        fclose ($fd);
        $tpl->assign('STYLE.CSS'  , $css);
      }
    } else {
      $tpl = $base->_get_tpl('report_indeks_penyakit.html');
    }
    $tpl->defineDynamicBlock('row');

    $start        = $this->get_var('tgl1',date('d-m-Y'));
    $end          = $this->get_var('tgl2',date('d-m-Y'));
    $icdid 		  = $this->get_var('icdid');
		$diagnosa_txt = $this->get_var('diagnosa_txt');
		$startX = $dp->iddate2isodate($start);
    $endX   = $dp->iddate2isodate($end);

    $add_sql2 ="AND date(a.reg_date) BETWEEN date('".$startX."') AND date('".$endX."')";
 		if($icdid){
			$add_sql2 .= " AND d.icdid = $icdid";
		} 

		if ($is_pivot != 't') {
			$addSELECT = "STRING_AGG(DISTINCT e.kode||' - '||e.nama,'<br>') as diag_utama,
				STRING_AGG(DISTINCT g.kode||' - '||g.nama,'<br>') as diag_tambahan";
		} else {
			$addSELECT = "array_to_json(array_remove(array_agg(DISTINCT e.kode||' - '||e.nama), NULL)) as diag_utama,
				array_to_json(array_remove(array_agg(DISTINCT g.kode||' - '||g.nama), NULL)) as diag_tambahan";
		}

    $sql = "SELECT a.kode_reg,a.no_reg,b.name_real as nama_pasien,(CASE WHEN b.sex = 'f' THEN 'P' ELSE 'L' END) as jk,
						AGE(b.date_birth) as usia, COALESCE(NULLIF(b.addr_str, ''),NULLIF(b.addr_str1, ''),b.addr_ktp) as alamat,c.name_formal as dept,i.name_real as dokter,
						format_rm(a.pid) AS no_rm, COALESCE(h.ifirm_name, 'UMUM') AS ifirm_name,
						$addSELECT
						FROM regpatient a
						JOIN person b ON (a.pid = b.pid)
						JOIN department c ON (a.current_dept_nr = c.did)
						JOIN patient_icd d ON (a.regpid = d.regpid AND d.is_utama IS TRUE)
						JOIN icd10 e ON (d.icdid = e.icdid)
						LEFT JOIN patient_icd f ON (a.regpid = f.regpid AND f.is_utama IS NOT TRUE)
						LEFT JOIN icd10 g ON (f.icdid = g.icdid)
						LEFT JOIN insurance_firm h ON (a.ifirm_id = h.ifirm_id)
						LEFT JOIN person i ON (a.doctor_id = i.pid)
						WHERE 1=1 $add_sql2 
						GROUP BY a.kode_reg,a.no_reg,b.name_real,b.sex,a.doctor_id,b.date_birth,COALESCE(b.addr_str,b.addr_str1),c.name_formal,b.pid,i.pid,a.pid,h.ifirm_id";

    if ($is_print == 't')
    {
      $rs = $base->dbQuery($sql);

      $i = 1;
    }else{
      $p = new TeraNavbar($base,'row');
      // $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      $max_row = 25;
      $max_page = 20;
      $rs = $p->Execute($sql,$max_row,$max_page);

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

      $i = 1+($this->get_var('row')*$max_row);
    }

    if($rs->EOF){
      $tpl->assign('row',"<tr align='center'><td colspan='9' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
    } else {

    while(!$rs->EOF) {
 			 $usia = $rs->fields['usia'];

	     $usia = str_replace('years','tahun',$usia);
  	   $usia = str_replace('mons','bulan',$usia);
    	 $usia = str_replace('days','hari',$usia);

     	 $usia = str_replace('year','tahun',$usia);
     	 $usia = str_replace('mon','bulan',$usia);
     	 $usia = str_replace('day','hari',$usia);

			 $assign_data = array(
				'NO'          => $i++,
				'VNOREG'          => $rs->fields['kode_reg'].'#'.$rs->fields['no_reg'],
				'VNORM'          => $rs->fields['no_rm'],
				'VNAMA_PASIEN'          => $rs->fields['nama_pasien'],
				'VJK'          => $rs->fields['jk'],
				'VUSIA'          => $usia,
				'VALAMAT'          => $rs->fields['alamat'],
				'VPOLI'          => $rs->fields['dept'],
				'VDOKTER'          => $rs->fields['dokter'],
				'VDIAG_UTAMA'          => $rs->fields['diag_utama'],
				'VDIAG_TAMBAHAN'          => $rs->fields['diag_tambahan'],	 
				'VIFIRM_NAME' => $rs->fields['ifirm_name'],
			 );

				if ($is_pivot == 't') {
					$diag_utama = json_decode($rs->fields['diag_utama'], true);
					$diag_tambahan = json_decode($rs->fields['diag_tambahan'], true);
					if (count($diag_utama) > count($diag_tambahan)) {
						$rowd = count($diag_utama);
					} else {
						$rowd = count($diag_tambahan);
					}

					for ($i = 0; $i < $rowd; $i++) {
						$assign_data['VDIAG_UTAMA'] = $diag_utama[$i];
						$assign_data['VDIAG_TAMBAHAN'] = $diag_tambahan[$i];
						$tpl->assignDynamic('row', $assign_data);
						$tpl->parseConcatDynamic('row');
					}
				} else {
					$tpl->assignDynamic('row', $assign_data);
					$tpl->parseConcatDynamic('row');
				}
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
      'VMOD'        => $this->get_var('mod'),
      'TITLE'       => $base->getLang('Laporan Indeks Penyakit'),
      'SID'         => MYSID,
      'TGL1'        => $start,
      'TGL2'        => $end,
      'icdid'       => $icdid,
			'diagnosa_txt'=> $diagnosa_txt,
			'URL_XLS'     => str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",

    ));

    $this->tpl = $tpl;
  } /*}}}*/

	function sub_get_tindakan($base) /*{{{*/
	{
		$key = $this->get_var('q');
		
		$sql = "SELECT ptiid, tdkname FROM poly_tdk_list WHERE tdkname ILIKE '%$key%' ";
		
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
			echo ($rs->fields['tdkname'].'|'.$rs->fields['ptiid']."\n");
			$rs->moveNext();
		}
		
		die();
	} /*}}}*/

	function sub_get_combo_kelas ($base) /*{{{*/
    {
        $room_id = $this->get_var('room_id');

     	if ($room_id)
     		$addSQL = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$room_id')";

		$sql = "SELECT class_name, hcid FROM hotel_class WHERE is_aktif = 't' $addSQL ORDER BY hcid";
     	$rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
        	$combo = $rs->getMenu2('hcid', $hcid, true, false, 0, "class='textboxt' id='hcid'");
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

  function createColumnsArray($end_column, $first_letters = '')/*{{{*/
  {
    $columns = array();
    $length = strlen($end_column);
    $letters = range('A', 'Z');

    // Iterate over 26 letters.
    foreach ($letters as $letter) {
        // Paste the $first_letters before the next.
        $column = $first_letters . $letter;

        // Add the column to the final array.
        $columns[] = $column;

        // If it was the end column that was added, return the columns.
        if ($column == $end_column)
            return $columns;
    }

    // Add the column children.
    foreach ($columns as $column) {
        // Don't itterate if the $end_column was already set in a previous itteration.
        // Stop iterating if you've reached the maximum character length.
        if (!in_array($end_column, $columns) && strlen($column) < $length) {
            $new_columns = $this->createColumnsArray($end_column, $column);
            // Merge the new columns which were created with the final columns array.
            $columns = array_merge($columns, $new_columns);
        }
    }

    return $columns;
  }/*}}}*/


  function fill_opd_dokter (&$base,$tahun,$bulan,$kode='COE:',&$coe_row_num,&$coe_did, &$row_add, &$sp)/*{{{*/
  {
      $tebal = ['font'=>['bold'=>true]];
      $tebal_kanan = ['font'=>['bold'=>true],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];
      $tipis = ['font'=>['bold'=>false],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];

      //kolom A-BN
      $arr = $this->createColumnsArray('BN');//E=no5

      if ($bulan != 1) 
      {
        $bln0 = $dp->monthnamelong[$bulan-1];
        $tahun0 = $tahun;
        $bulan0 = $bulan-1;
      }
      else 
      {  
        $bln0 = $dp->monthnamelong[12];
        $tahun0 = $tahun -1;
        $bulan0 = 12;
      }

      if ($kode == '1') $addsql = "AND b.description LIKE 'COE:%'";
      elseif ($kode == '2') $addsql = "AND b.description LIKE 'GENERAL:%'";
      else $addsql = "AND b.description NOT LIKE 'GENERAL:%' AND b.description NOT LIKE 'COE:%'";

      //bulan sbelum
      $sql = "SELECT  COUNT(a.regpid) AS jml ,b.did, b.name_formal, (CASE WHEN a.v_counter=1 THEN 'baru' ELSE 'lama' END) AS tipe,
        c.name_real,c.pid
        FROM  regpatient a, department b, person c
        WHERE a.current_dept_nr = b.did AND a.doctor_id=c.pid $addsql
        AND a.is_inpatient = 'f'
        AND DATE_TRUNC('month',DATE(reg_date))='$tahun0-$bulan0-01'
        GROUP BY b.did, b.name_formal, (CASE WHEN a.v_counter=1 THEN 'baru' ELSE 'lama' END)
        ,c.name_real,c.pid
        ";
      $rs = $base->dbquery($sql);
      $coe0 = array();
      $coe1 = array();
      while (!$rs->EOF)
      {
        $coe1[$rs->fields['did']][$rs->fields['tipe']] += $rs->fields['jml'];
        $coe0[$rs->fields['did']][$rs->fields['pid']][$rs->fields['tipe']] = $rs->fields['jml'];

        $rs->moveNext();
      }



      $sql = "SELECT  COUNT(a.regpid) AS jml ,b.did, b.name_formal, (CASE WHEN a.v_counter=1 THEN 'baru' ELSE 'lama' END) AS tipe,
        c.name_real,c.pid,
        date_part('day', a.reg_date) AS tgl
        FROM  regpatient a, department b, person c
        WHERE a.current_dept_nr = b.did AND a.doctor_id=c.pid $addsql
        AND a.is_inpatient = 'f'
        AND DATE_TRUNC('month',DATE(reg_date))='$tahun-$bulan-01'
        GROUP BY b.did, b.name_formal, (CASE WHEN a.v_counter=1 THEN 'baru' ELSE 'lama' END)
        ,c.name_real,c.pid,date_part('day',a.reg_date) 
        ";
      $rs = $base->dbquery($sql);
      $coe = array();
      while (!$rs->EOF)
      {
        $coe[$rs->fields['did']]['dept'] = $rs->fields['name_formal'];
        $coe[$rs->fields['did']]['data'][$rs->fields['pid']]['nama'] = $rs->fields['name_real'];
        $coe[$rs->fields['did']]['data'][$rs->fields['pid']]['tgl'][$rs->fields['tgl']][$rs->fields['tipe']] = $rs->fields['jml'];
        $rs->moveNext();
      }

      $old_dept = '';
      $dept_num = 0;
      $old_did = 0;
      $coe_add = 0;
      $arr_subtot = array();
      foreach ($coe  as $did=>$vv)
      {        
        if ($old_did != $did && $old_did != 0) //SUBTOTAL PER DEPT
        {
          $sp->getActiveSheet()->insertNewRowBefore($coe_row_num,1);

          $sp->getActiveSheet()->setCellValue('B'.$coe_row_num, '1.'.$dept_num .' '. $old_dept);
          $sp->getActiveSheet()->setCellValue('C'.$coe_row_num, 'Total');
          $sp->getActiveSheet()->getStyle('C'.$coe_row_num)->applyFromArray($tebal_kanan);
          //rumus sum() kekanan
          $rumus_baru = '= 0';
          $rumus_lama = '= 0';
          $n = 4;//kolom E
          for ($j=0; $j<62; $j++)
          {
            $col = $arr[$n+$j];
            $n1 = $coe_row_num - 1;
            $sp->getActiveSheet()->setCellValue($col.$coe_row_num, "=SUM({$col}{$coe_did}:{$col}{$n1})");            
            $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tebal);
            if ($j % 2 == 0)
              $rumus_baru .= '+' . $col . $coe_row_num;
            else
              $rumus_lama .= '+' . $col . $coe_row_num;

            //subtot dept
            $arr_subtot[$j][] = $col.$coe_row_num;
          }
          //subtot
          $sp->getActiveSheet()->setCellValue('BO'.$coe_row_num, $rumus_baru);
          $sp->getActiveSheet()->setCellValue('BP'.$coe_row_num, $rumus_lama);
          $sp->getActiveSheet()->setCellValue('BQ'.$coe_row_num, "=BO{$coe_row_num}+BP{$coe_row_num}");
            //perminggu ke kanan
            $sp->getActiveSheet()->setCellValue('BV'.$coe_row_num, "=SUM(E{$coe_row_num}:R{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BW'.$coe_row_num, "=SUM(S{$coe_row_num}:AF{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BX'.$coe_row_num, "=SUM(AG{$coe_row_num}:AT{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BY'.$coe_row_num, "=SUM(AU{$coe_row_num}:BH{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BZ'.$coe_row_num, "=SUM(BI{$coe_row_num}:BN{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('CA'.$coe_row_num, "=BQ{$coe_row_num}");
            //bulan sebelum
            $sp->getActiveSheet()->setCellValue('BR'.$coe_row_num, intval($coe1[$old_did]['baru']));
            $sp->getActiveSheet()->setCellValue('BS'.$coe_row_num, intval($coe1[$old_did]['lama']));
            $sp->getActiveSheet()->setCellValue('BT'.$coe_row_num, "=BR{$coe_row_num}+BS{$coe_row_num}");

          $sp->getActiveSheet()->setCellValue('D'.$coe_row_num, 'Pax');
          $coe_row_num++;
          $coe_add++;
          $row_add++;
          $coe_did = $coe_row_num;

          //reset
          //$coe_add = 0;
        }

        foreach ($vv['data']  as $k=>$v)
        {        
          if ($coe_add < 2)
          {
            //nama dokter
            $sp->getActiveSheet()->setCellValue('C'.$coe_row_num, $v['nama']);
            $startnum = 4;//kolom E
            $rumus_baru = '= 0';
            $rumus_lama = '= 0';
            for ($j=1; $j<=31; $j++)
            {
              if ($v['tgl'][$j]['baru'] != '')
              {
                $col = $arr[$startnum];
                $sp->getActiveSheet()->setCellValue($col.$coe_row_num, $v['tgl'][$j]['baru']);
                $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tipis);
              }
              if ($v['tgl'][$j]['lama'] != '')
              {
                $col = $arr[$startnum+1];
                $sp->getActiveSheet()->setCellValue($col.$coe_row_num, $v['tgl'][$j]['lama']);
                $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tipis);
              }
              $rumus_baru .= '+' . $arr[$startnum] . $coe_row_num;
              $rumus_lama .= '+' . $arr[$startnum+1] . $coe_row_num;
              $startnum += 2;
            }
            //subtot
            $sp->getActiveSheet()->setCellValue('BO'.$coe_row_num, $rumus_baru);
            $sp->getActiveSheet()->setCellValue('BP'.$coe_row_num, $rumus_lama);
            $sp->getActiveSheet()->setCellValue('BQ'.$coe_row_num, "=BO{$coe_row_num}+BP{$coe_row_num}");
            //perminggu ke kanan
            $sp->getActiveSheet()->setCellValue('BV'.$coe_row_num, "=SUM(E{$coe_row_num}:R{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BW'.$coe_row_num, "=SUM(S{$coe_row_num}:AF{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BX'.$coe_row_num, "=SUM(AG{$coe_row_num}:AT{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BY'.$coe_row_num, "=SUM(AU{$coe_row_num}:BH{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BZ'.$coe_row_num, "=SUM(BI{$coe_row_num}:BN{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('CA'.$coe_row_num, "=BQ{$coe_row_num}");
            //bulan sebelum
            $sp->getActiveSheet()->setCellValue('BR'.$coe_row_num, intval($coe0[$did][$k]['baru']));
            $sp->getActiveSheet()->setCellValue('BS'.$coe_row_num, intval($coe0[$did][$k]['lama']));
            $sp->getActiveSheet()->setCellValue('BT'.$coe_row_num, "=BR{$coe_row_num}+BS{$coe_row_num}");

          $sp->getActiveSheet()->setCellValue('D'.$coe_row_num, 'Pax');
            $coe_row_num++;
            $coe_add++;
          }
          else
          {
            $sp->getActiveSheet()->insertNewRowBefore($coe_row_num,1);
            $sp->getActiveSheet()->setCellValue('C'.$coe_row_num, $v['nama']);
            $sp->getActiveSheet()->getStyle('C'.$coe_row_num)->applyFromArray($tipis);
            $startnum = 4;//kolom E
            $rumus_baru = '= 0';
            $rumus_lama = '= 0';
            for ($j=1; $j<=31; $j++)
            {
              if ($v['tgl'][$j]['baru'] != '')
              {
                $col = $arr[$startnum];
                $sp->getActiveSheet()->setCellValue($col.$coe_row_num, $v['tgl'][$j]['baru']);
                $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tipis);
              }
              if ($v['tgl'][$j]['lama'] != '')
              {
                $col = $arr[$startnum+1];
                $sp->getActiveSheet()->setCellValue($col.$coe_row_num, $v['tgl'][$j]['lama']);
                $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tipis);
              }
              $rumus_baru .= '+' . $arr[$startnum] . $coe_row_num;
              $rumus_lama .= '+' . $arr[$startnum+1] . $coe_row_num;
              $startnum += 2;
            }
            //subtot
            $sp->getActiveSheet()->setCellValue('BO'.$coe_row_num, $rumus_baru);
            $sp->getActiveSheet()->setCellValue('BP'.$coe_row_num, $rumus_lama);
            $sp->getActiveSheet()->setCellValue('BQ'.$coe_row_num, "=BO{$coe_row_num}+BP{$coe_row_num}");
            //perminggu ke kanan
            $sp->getActiveSheet()->setCellValue('BV'.$coe_row_num, "=SUM(E{$coe_row_num}:R{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BW'.$coe_row_num, "=SUM(S{$coe_row_num}:AF{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BX'.$coe_row_num, "=SUM(AG{$coe_row_num}:AT{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BY'.$coe_row_num, "=SUM(AU{$coe_row_num}:BH{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('BZ'.$coe_row_num, "=SUM(BI{$coe_row_num}:BN{$coe_row_num})");
            $sp->getActiveSheet()->setCellValue('CA'.$coe_row_num, "=BQ{$coe_row_num}");
            //bulan sebelum
            $sp->getActiveSheet()->setCellValue('BR'.$coe_row_num, intval($coe0[$did][$k]['baru']));
            $sp->getActiveSheet()->setCellValue('BS'.$coe_row_num, intval($coe0[$did][$k]['lama']));
            $sp->getActiveSheet()->setCellValue('BT'.$coe_row_num, "=BR{$coe_row_num}+BS{$coe_row_num}");


          $sp->getActiveSheet()->setCellValue('D'.$coe_row_num, 'Pax');
            $coe_row_num++;
            $coe_add++;
            $row_add++;
          }

        }

        $old_did = $did;
        $old_dept = $vv['dept'];
        $dept_num++;

      }
      //last
      if ($old_did != 0)
      {

     //echo "here $old_did<br>\n";
     //$sp->getActiveSheet()->insertNewRowBefore($coe_row_num,1);

        $sp->getActiveSheet()->setCellValue('B'.$coe_row_num, '1.'.$dept_num .' '. $old_dept);
        $sp->getActiveSheet()->setCellValue('C'.$coe_row_num, 'Total');
        $sp->getActiveSheet()->getStyle('C'.$coe_row_num)->applyFromArray($tebal_kanan);

        //rumus sum() kekanan
        $rumus_baru = '= 0';
        $rumus_lama = '= 0';
        $n = 4;//kolom E
        for ($j=0; $j<62; $j++)
        {
          $col = $arr[$n+$j];
          $n1 = $coe_row_num - 1;
          $sp->getActiveSheet()->setCellValue($col.$coe_row_num, "=SUM({$col}{$coe_did}:{$col}{$n1})");
          $sp->getActiveSheet()->getStyle($col.$coe_row_num)->applyFromArray($tebal);
          if ($j % 2 == 0)
            $rumus_baru .= '+' . $col . $coe_row_num;
          else
            $rumus_lama .= '+' . $col . $coe_row_num;

          //subtot dept
          $arr_subtot[$j][] = $col.$coe_row_num;

        }
        //subtot
        $sp->getActiveSheet()->setCellValue('BO'.$coe_row_num, $rumus_baru);
        $sp->getActiveSheet()->setCellValue('BP'.$coe_row_num, $rumus_lama);
        $sp->getActiveSheet()->setCellValue('BQ'.$coe_row_num, "=BO{$coe_row_num}+BP{$coe_row_num}");
            //bulan sebelum
            $sp->getActiveSheet()->setCellValue('BR'.$coe_row_num, intval($coe1[$old_did]['baru']));
            $sp->getActiveSheet()->setCellValue('BS'.$coe_row_num, intval($coe1[$old_did]['lama']));
            $sp->getActiveSheet()->setCellValue('BT'.$coe_row_num, "=BR{$coe_row_num}+BS{$coe_row_num}");

          $sp->getActiveSheet()->setCellValue('D'.$coe_row_num, 'Pax');
        $coe_row_num++;
        $coe_add++;
        $row_add++;
        $coe_did = $coe_row_num;

        //TOTAL COE
        //rumus sum() kekanan
        $rumus_baru = '= 0';
        $rumus_lama = '= 0';
        $n = 4;//kolom E
        for ($j=0; $j<62; $j++)
        {
          $col = $arr[$n+$j];
          $n1 = $coe_row_num - 1;
          $subtotdep = '=0';
          foreach ($arr_subtot[$j] as $kkk=>$vvv) $subtotdep .= "+$vvv";

          $sp->getActiveSheet()->setCellValue($col.$coe_row_num, $subtotdep);
          if ($j % 2 == 0)
            $rumus_baru .= '+' . $col . $coe_row_num;
          else
            $rumus_lama .= '+' . $col . $coe_row_num;

        }
        //subtot
        $sp->getActiveSheet()->setCellValue('BO'.$coe_row_num, $rumus_baru);
        $sp->getActiveSheet()->setCellValue('BP'.$coe_row_num, $rumus_lama);
        $sp->getActiveSheet()->setCellValue('BQ'.$coe_row_num, "=BO{$coe_row_num}+BP{$coe_row_num}");
            //bulan sebelum
            foreach ($coe1 as $k=>$v)
            {
              $baru += $v['baru'];
              $lama += $v['lama'];
            }
            $sp->getActiveSheet()->setCellValue('BR'.$coe_row_num, intval($baru));
            $sp->getActiveSheet()->setCellValue('BS'.$coe_row_num, intval($lama));
            $sp->getActiveSheet()->setCellValue('BT'.$coe_row_num, "=BR{$coe_row_num}+BS{$coe_row_num}");

          $sp->getActiveSheet()->setCellValue('D'.$coe_row_num, 'Pax');
        $coe_row_num++;
        $coe_add++;
        $row_add++;
        $coe_did = $coe_row_num;


      }

  }/*}}}*/


  function sub_report_opd_dokter (&$base)/*{{{*/
  {
    set_time_limit(0);
    if ($this->get_var('real') != 'yes')
    {
      //test
      //$v0 = 1;
      //$v1 = $v0;
      //$v0++;
      //echo "<br>TEST: ($v0):($v1)<br>"; //result TEST: (2):(1)

      $tpl = $base->_get_tpl('one_var.html');
      $rs = $base->dbQuery("SELECT to_char(MIN(reg_date),'YYYY') AS awal,  to_char(MAX(reg_date),'YYYY') AS akhir FROM regpatient");
      if ($rs->EOF)
      {
        $rs = $base->dbQuery("SELECT to_char(NOW(),'YYYY') AS awal,  to_char(NOW(),'YYYY') AS akhir");
      }
      $thn0 = $rs->fields['awal'];
      $thn1 = $rs->fields['akhir'];
      $tahun = "<select name='tahun'><option value='$thn0'>$thn0</option>";
      $thn0++;
      for ($i=$thn0; $i <= $thn1; $i++)
      {
        $tahun .= "<option value='$i'>$i</option>";
      }
      $tahun .= "</select>";

      $bulan = "<select name='bulan'>";
      for ($i=1; $i<= 12; $i++)
      {
        $bulan .= "<option value='$i'>$i</option>";
      }
      $bulan .= "</select>";

      $frm = "<form method='POST' action='?mod=report_per_day&cmd=report_opd_dokter' class='forms'>
			    <input type='hidden' name='real' value='yes'>

                <header>OUTPATIENT DAILY PER DOCTOR</header>

                <div class='form-bg padding-10'>
                    <fieldset class='thd'>
                        <div>
                            <label>Tahun</label>
                            $tahun
                        </div>
                    </fieldset>

                    <fieldset class='thd'>
                        <div>
                            <label>Bulan</label>
                            $bulan
                        </div>
                    </fieldset>
                </div>

                <footer>
                    <input class='btn btn-primary' type='submit' />
                </footer>
            </form>";
      $tpl->Assign('ONE', $frm);
      $this->tpl = $tpl;
    }
    else
    {
      $bulan = intval($this->get_var('bulan'));
      $tahun = intval($this->get_var('tahun'));
      $rsname = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
      loadclass('dateparse');
      $dp = new dateparse;
      $bln = $dp->monthnamelong[$bulan];
      if ($bulan != 1) 
      {
        $bln0 = $dp->monthnamelong[$bulan-1];
        $tahun0 = $tahun;
      }
      else 
      {  
        $bln0 = $dp->monthnamelong[12];
        $tahun0 = $tahun -1;
      }

      //modul composer
      loadclass('vendor');
      //require_once(KCFG_CLASSDIR . 'vendor/autoload.php');

      $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader("Xlsx");
      $sp= $reader->load(KCFG_CLASSDIR. "modules/report/report_per_day/opd_perdokter.xlsx");
      //$sp= \PhpOffice\PhpSpreadsheet\IOFactory::load(KCFG_CLASSDIR. "modules/report/report_per_day/opd_perdokter.xlsx");
      $sp->setActiveSheetIndex(0);
      $sp->getActiveSheet()->setCellValue('A2', "{$rsname} $bln $tahun");
      $sp->getActiveSheet()->setCellValue('BO4', "NO OF OUTPATIENT - $bln $tahun");
      $sp->getActiveSheet()->setCellValue('BR4', "NO OF OUTPATIENT - $bln0 $tahun0");
      $sp->getActiveSheet()->setCellValue('BV4', "$bln $tahun");

      $tebal = ['font'=>['bold'=>true]];
      $tebal_kanan = ['font'=>['bold'=>true],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];
      $tipis = ['font'=>['bold'=>false],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
      //kolom A-BN
      $arr = $this->createColumnsArray('BN');//E=no5

      $coe_row_num = 7;
      $coe_did = 7;
      $row_add = 0;

      $this->fill_opd_dokter($base, $tahun, $bulan,'1',$coe_row_num,$coe_did, $row_add, $sp);
      $this->fill_opd_dokter($base, $tahun, $bulan,'2',$coe_row_num,$coe_did, $row_add, $sp);
      $this->fill_opd_dokter($base, $tahun, $bulan,'',$coe_row_num,$coe_did, $row_add, $sp);

      // Redirect output to a client’s web browser (Xlsx)
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment;filename="opd_doctor_'.$tahun.'_'.$bulan.'.xlsx"');
      header('Cache-Control: max-age=0');
      // If you're serving to IE 9, then the following may be needed
      header('Cache-Control: max-age=1');

      // If you're serving to IE over SSL, then the following may be needed
      header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
      header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
      header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
      header('Pragma: public'); // HTTP/1.0


      $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sp, 'Xlsx');
      //$objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sp, 'Html');
      $objWriter->save('php://output');
      exit;
    }
  }/*}}}*/

  function sub_bor_daily (&$base)/*{{{*/
  {
    set_time_limit(0);
    if ($this->get_var('real') != 'yes')
    {
      //test
      //$v0 = 1;
      //$v1 = $v0;
      //$v0++;
      //echo "<br>TEST: ($v0):($v1)<br>"; //result TEST: (2):(1)

      $tpl = $base->_get_tpl('one_var.html');
      $rs = $base->dbQuery("SELECT to_char(MIN(reg_date),'YYYY') AS awal,  to_char(MAX(reg_date),'YYYY') AS akhir FROM regpatient");
      if ($rs->EOF)
      {
        $rs = $base->dbQuery("SELECT to_char(NOW(),'YYYY') AS awal,  to_char(NOW(),'YYYY') AS akhir");
      }
      $thn0 = $rs->fields['awal'];
      $thn1 = $rs->fields['akhir'];
      $tahun = "<select name='tahun'><option value='$thn0'>$thn0</option>";
      $thn0++;
      for ($i=$thn0; $i < $thn1; $i++)
      {
        $tahun .= "<option value='$i'>$i</option>";
      }
      $tahun .= "</select>";

      $bulan = "<select name='bulan'>";
      for ($i=1; $i<= 12; $i++)
      {
        $bulan .= "<option value='$i'>$i</option>";
      }
      $bulan .= "</select>";

      $frm = "<form method='POST' action='?mod=report_per_day&cmd=bor_daily' class='POST'>
                <input type='hidden' name='real' value='yes'>

                <header>Laporan BOR Harian Pasien Rawat Inap</header>

                <div class='form-bg padding-10'>
                    <fieldset class='thd'>
                        <div>
                            <label>Tahun</label>
                            $tahun
                        </div>
                    </fieldset>

                    <fieldset class='thd'>
                        <div>
                            <label>Bulan</label>
                            $bulan
                        </div>
                    </fieldset>
                </div>

                <footer>
                    <input class='btn btn-primary' type='submit' />
                </footer>
            </form>";
      $tpl->Assign('ONE', $frm);
      $this->tpl = $tpl;
    }
    else
    {

      $bulan = intval($this->get_var('bulan'));
      $tahun = intval($this->get_var('tahun'));
      $rsname = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'");
      loadclass('dateparse');
      $dp = new dateparse;
      $bln = $dp->monthnamelong[$bulan];
      if ($bulan != 1) 
      {
        $bln0 = $dp->monthnamelong[$bulan-1];
        $tahun0 = $tahun;
      }
      else 
      {  
        $bln0 = $dp->monthnamelong[12];
        $tahun0 = $tahun -1;
      }

      //modul composer
      loadclass('vendor');
      //require_once(KCFG_CLASSDIR . 'vendor/autoload.php');

      $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader("Xlsx");
      $sp= $reader->load(KCFG_CLASSDIR. "modules/report/report_per_day/bor_daily.xlsx");
      $sp->setActiveSheetIndex(0);
      $sp->getActiveSheet()->setCellValue('D4', "$bln - $tahun");
      $tebal = ['font'=>['bold'=>true]];
      $tebal_kanan = ['font'=>['bold'=>true],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];
      $tebal_kiri = ['font'=>['bold'=>true],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
      $tebal_tengah = ['font'=>['bold'=>true],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]];
      $tipis = ['font'=>['bold'=>false],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]];
      $tipis_kanan = ['font'=>['bold'=>false],'alignment'=>['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT]];

      $coe_row_num = 7;
      //tgl akhir
      $sql = "SELECT date_part('day',DATE('{$tahun}-{$bulan}-01'::timestamp + '1 month'::interval - '1 day'::interval)) ";
      $tglz = $base->dbGetOne($sql) + 1;
      $sql = "SELECT '{$tahun}-{$bulan}-01'::timestamp + '1 month'::interval - '1 day'::interval ";
      $start = "{$tahun}-{$bulan}-01";
      $end = $base->dbGetOne($sql);
      //echo "INI: $start - $end <br>";

      //id bpjs
      $sql = "SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'";
      $idbpjs = $base->dbGetOne($sql);

      //last month
      $sql = "SELECT DATE('{$tahun}-{$bulan}-01'::timestamp - '1 month'::interval)";
      $bln00 = $base->dbGetOne($sql);
      $sql = "SELECT '{$bln00}'::timestamp + '1 month'::interval - '1 day'::interval ";
      $bln01 = $base->dbGetOne($sql);
      $sql = "SELECT date_part('day', '$bln01'::date)";      
      $lastdate00 = $base->dbGetOne($sql);

      $sql= "SELECT COUNT(a.pid) AS jml, date_part('day',b.tgl) AS tgl, a.kelas, a.wings,a.bpjs,a.bayi FROM
            (
            SELECT date_trunc('day', dd)::date AS tgl
            FROM generate_series
                    ( '$bln00'::timestamp 
                    , '$bln00'::timestamp + '1 month'::interval - '1 day'::interval
                    , '1 day'::interval) dd
            ) b LEFT JOIN
            (
            select get_name(bb.pid) nma_pasien, bb.pid, bb.no_reg, date(aa.tgl_masuk) as tgl_masuk,
                date(aa.tgl_keluar) as tgl_keluar, ((aa.exit_date - aa.start_date) + 1) as hp,
                aa.start_date, aa.exit_date,
                cc.class_name as kelas,
                cc.room_location AS wings,
                (CASE WHEN bb.ifirm_id=$idbpjs THEN 'yes' ELSE 'no' END) AS bpjs,
                (CASE WHEN lower(cc.class_name) LIKE '%bayi%' THEN 'yes' ELSE 'no' END) AS bayi,
                (cc.class_name||' - '||cc.room_prefix||' - '||cc.bed_prefix) as kamar
                /*
                (case when (date(aa.tgl_keluar) - date(aa.tgl_masuk))= 0 then 1
                    else (date(aa.tgl_keluar) - date(aa.tgl_masuk))
                end) as ld
                */
            from (
                --untuk pasien yg udah pulang
                SELECT a.regpid
                    ,(case when date(a.start_date) <= date('$bln00') then date('$bln00') else date(a.start_date) end) as start_date
                    ,(case when date(a.exit_date) >= date('$bln01') then date('$bln01') else date(a.exit_date) end) as exit_date
                    ,a.start_date as tgl_masuk, a.exit_date as tgl_keluar  
                    ,a.hcid,a.hbid
                FROM v_pbu_class_hrid a
                WHERE date(a.exit_date) >= date('$bln00') AND date(a.start_date) <= date('$bln01')
                    $addSql1
                UNION ALL
                --untuk pasien yg belum pulang    
                SELECT a.regpid
                    ,(case when b.hbid_to is not null then date(b.exit_date)
                        when date(a.reg_date) <= date('$bln00') then date('$bln00') 
                        else date(a.reg_date) end) as start_date
                    ,(case when to_char(now(),'MM-YYYY')=to_char(date('$bln00'),'MM-YYYY') then date(now()) else date('$bln01') end) as exit_date
                    ,(case when b.hbid_to is not null then b.exit_date else a.reg_date end) as tgl_masuk, a.discharge_date as tgl_keluar
                    ,a.hcid,a.hbid
                FROM v_reg_bed_class_hrid a
                    LEFT JOIN v_pbu_class_hrid b ON (a.regpid=b.regpid AND a.hbid=b.hbid_to::INTEGER)
                WHERE a.is_discharged='f'
                    AND (CASE WHEN b.hbid_to is not null THEN date(b.exit_date) ELSE date(a.reg_date) END) <= date('$bln01')
                    $addSql2
            ) aa
                left join regpatient bb on (aa.regpid=bb.regpid)
                left join vhotel_allbed cc on (aa.hbid=cc.hbid)
            order by aa.tgl_masuk

            ) a ON (b.tgl BETWEEN a.start_date AND a.exit_date)
            GROUP BY date_part('day',b.tgl), a.kelas, a.wings,a.bpjs, a.bayi
            ORDER BY a.kelas,a.wings
            ";

      $arr0 = array();
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
          $arr0['kelas'][$rs->fields['kelas']] += $rs->fields['jml'];
          $arr0['wings'][$rs->fields['wings']][$rs->fields['kelas']] += $rs->fields['jml'];
          $arr0['totwings'][$rs->fields['wings']] += $rs->fields['jml'];
          if ($rs->fields['bpjs'] == 'yes')
          {
            $arr0['bpjs'] += $rs->fields['jml'];
            if ($rs->fields['bayi'] == 'yes')
            {
              $arr0['bpjs_bayi'] += $rs->fields['jml'];
            }
            else
            {
              $arr0['bpjs_not_bayi'] += $rs->fields['jml'];
            }
          }
          else
          {
            $arr0['reg'] += $rs->fields['jml'];
            if ($rs->fields['bayi'] == 'yes')
            {
              $arr0['reg_bayi'] += $rs->fields['jml'];
            }
            else
            {
              $arr0['reg_not_bayi'] += $rs->fields['jml'];
            }
          }
          $arr0['tot'] += $rs->fields['jml'];

        $rs->moveNext();
      }
      //echo "<pre>".$sql."</pre>";
      //print_r($arr0['kelas']);


      //bulan sekarang
      $sql= "SELECT COUNT(a.pid) AS jml, date_part('day',b.tgl) AS tgl, a.kelas, a.wings,a.bpjs,a.bayi FROM
            (
            SELECT date_trunc('day', dd)::date AS tgl
            FROM generate_series
                    ( '$tahun-$bulan-01'::timestamp 
                    , '$tahun-$bulan-01'::timestamp + '1 month'::interval - '1 day'::interval
                    , '1 day'::interval) dd
            ) b
            LEFT JOIN

            (
            select get_name(bb.pid) nma_pasien, bb.pid, bb.no_reg, date(aa.tgl_masuk) as tgl_masuk,
                date(aa.tgl_keluar) as tgl_keluar, ((aa.exit_date - aa.start_date) + 1) as hp,
                aa.start_date, aa.exit_date,
                cc.class_name as kelas,
                cc.room_location AS wings,
                (CASE WHEN bb.ifirm_id=$idbpjs THEN 'yes' ELSE 'no' END) AS bpjs,
                (CASE WHEN lower(cc.class_name) LIKE '%bayi%' THEN 'yes' ELSE 'no' END) AS bayi,
                (cc.class_name||' - '||cc.room_prefix||' - '||cc.bed_prefix) as kamar
                /*
                (case when (date(aa.tgl_keluar) - date(aa.tgl_masuk))= 0 then 1
                    else (date(aa.tgl_keluar) - date(aa.tgl_masuk))
                end) as ld
                */
            from (
                --untuk pasien yg udah pulang
                SELECT a.regpid
                    ,(case when date(a.start_date) <= date('$start') then date('$start') else date(a.start_date) end) as start_date
                    ,(case when date(a.exit_date) >= date('$end') then date('$end') else date(a.exit_date) end) as exit_date
                    ,a.start_date as tgl_masuk, a.exit_date as tgl_keluar  
                    ,a.hcid,a.hbid
                FROM v_pbu_class_hrid a
                WHERE date(a.exit_date) >= date('$start') AND date(a.start_date) <= date('$end')
                    $addSql1
                UNION ALL
                --untuk pasien yg belum pulang    
                SELECT a.regpid
                    ,(case when b.hbid_to is not null then date(b.exit_date)
                        when date(a.reg_date) <= date('$start') then date('$start') 
                        else date(a.reg_date) end) as start_date
                    ,(case when to_char(now(),'MM-YYYY')=to_char(date('$start'),'MM-YYYY') then date(now()) else date('$end') end) as exit_date
                    ,(case when b.hbid_to is not null then b.exit_date else a.reg_date end) as tgl_masuk, a.discharge_date as tgl_keluar
                    ,a.hcid,a.hbid
                FROM v_reg_bed_class_hrid a
                    LEFT JOIN v_pbu_class_hrid b ON (a.regpid=b.regpid AND a.hbid=b.hbid_to::INTEGER)
                WHERE a.is_discharged='f'
                    AND (CASE WHEN b.hbid_to is not null THEN date(b.exit_date) ELSE date(a.reg_date) END) <= date('$end')
                    $addSql2
            ) aa
                left join regpatient bb on (aa.regpid=bb.regpid)
                left join vhotel_allbed cc on (aa.hbid=cc.hbid)
            order by aa.tgl_masuk

            ) a ON (b.tgl BETWEEN a.start_date AND a.exit_date) 
            GROUP BY date_part('day',b.tgl), a.kelas, a.wings,a.bpjs, a.bayi
            ORDER BY a.kelas,a.wings
            ";

      //echo "<pre>$sql</pre>\n";exit;
      $rs = $base->dbquery($sql);
      $arr = array();
      while (!$rs->EOF)
      {
        //if (intval($rs->fields['jml']) != 0)
        //{
          $arr['kelas'][$rs->fields['kelas']][$rs->fields['tgl']] += $rs->fields['jml'];
          $arr['wings'][$rs->fields['wings']][$rs->fields['kelas']][$rs->fields['tgl']] += $rs->fields['jml'];
          if ($rs->fields['bpjs'] == 'yes')
          {
            $arr['bpjs'][$rs->fields['tgl']] += $rs->fields['jml'];
            if ($rs->fields['bayi'] == 'yes')
            {
              $arr['bpjs_bayi'][$rs->fields['tgl']] += $rs->fields['jml'];
            }
            else
            {
              $arr['bpjs_not_bayi'][$rs->fields['tgl']] += $rs->fields['jml'];
            }
          }
          else
          {
            $arr['reg'][$rs->fields['tgl']] += $rs->fields['jml'];
            if ($rs->fields['bayi'] == 'yes')
            {
              $arr['reg_bayi'][$rs->fields['tgl']] += $rs->fields['jml'];
            }
            else
            {
              $arr['reg_not_bayi'][$rs->fields['tgl']] += $rs->fields['jml'];
            }
          }
          $arr['tot'][$rs->fields['tgl']] += $rs->fields['jml'];
        //}
        $rs->moveNext();
      }

      $bulan_prev = $bulan - 1;
      $tahun_prev = $tahun;
      if ($bulan_prev == 0)
      {
        $bulan_prev = 12;
        $tahun_prev = $tahun - 1;
      }

      //class
      //$sql = "select COUNT(hbid) AS jml,class_name FROM vhotel_allbed GROUP BY class_name";
      $sql = "SELECT DISTINCT ON (class_name,hcid,hrid) class_name,fn_total_bed(hcid,hrid, $bulan, $tahun) AS jml FROM vhotel_allbed";
      $rs = $base->dbquery($sql);
      $cl = array();
      while (!$rs->EOF)
      {
        $cl[$rs->fields['class_name']] += $rs->fields['jml'];
        $rs->moveNext();
      }
      //class sebelum bisa beda2 per bulan
      $sql = "SELECT DISTINCT ON (class_name,hcid,hrid) class_name,fn_total_bed(hcid,hrid, $bulan_prev, $tahun_prev) AS jml FROM vhotel_allbed";
      $rs = $base->dbquery($sql);
      $cl_prev = array();
      while (!$rs->EOF)
      {
        $cl_prev[$rs->fields['class_name']] += $rs->fields['jml'];
        $rs->moveNext();
      }


      //wings
      //$sql = "select room_location,class_name,COUNT(hbid) AS jml from vhotel_allbed GROUP BY room_location,class_name";
      $sql = "SELECT DISTINCT ON (room_location,class_name,hcid,hrid) room_location,class_name,fn_total_bed(hcid,hrid, $bulan, $tahun) AS jml FROM vhotel_allbed";
      $rs = $base->dbquery($sql);
      $wings = array();
      while (!$rs->EOF)
      {
        $wings[$rs->fields['room_location']][$rs->fields['class_name']] = $rs->fields['jml'];
        $rs->moveNext();
      }
      //wings bulan sebelum, krn bisa jadi beda
      $sql = "SELECT DISTINCT ON (room_location,class_name,hcid,hrid) room_location,class_name,fn_total_bed(hcid,hrid, $bulan_prev, $tahun_prev) AS jml FROM vhotel_allbed";
      $rs = $base->dbquery($sql);
      $wings_prev = array();
      while (!$rs->EOF)
      {
        $wings_prev[$rs->fields['room_location']][$rs->fields['class_name']] = $rs->fields['jml'];
        $rs->moveNext();
      }



      //print_r($arr['kelas']);

      //kelas
      $col = $this->createColumnsArray('AH');
      //print_r($col);
      $n = 9;
      foreach ($arr['kelas'] as $k=>$v)
      {
        if (rtrim($k) == '') continue;

        if ($n != 9)
        {
          $sp->getActiveSheet()->insertNewRowBefore($n,1);
          $sp->getActiveSheet()->setCellValue('B'.$n, $k);
          $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
          $sp->getActiveSheet()->setCellValue('C'.$n, $cl[$k]);
          $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
          for ($i=1; $i < $tglz; $i++)
          {
            $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($v[$i]));
            $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
          }
          $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
          $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0');
          $sp->getActiveSheet()->setCellValue('AJ'.$n, intval($arr0['kelas'][$k]));
          $sp->getActiveSheet()->getStyle('AJ'.$n)->getNumberFormat()->setFormatCode('0');

          $n++;
          $sp->getActiveSheet()->insertNewRowBefore($n,1);
          $sp->getActiveSheet()->setCellValue('B'.$n, 'DAILY BOR REGULER');
          $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
          for ($i=1; $i < $tglz; $i++)
          {
            $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=' . $col[$i+2] . ($n-1) . '/$C$' . ($n-1));
            $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
          }

          $n++;
          $sp->getActiveSheet()->insertNewRowBefore($n,1);
          $sp->getActiveSheet()->setCellValue('B'.$n, 'AVERAGE BOR REGULER');
          $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
          for ($i=1; $i < $tglz; $i++)
          {
            $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=SUM($D$'.($n-2) . ':' . $col[$i+2] .'$'. ($n-2) . ')/($C$' . ($n-2) . '*' . $col[$i+2] . '5)');
            $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
          }
          $sp->getActiveSheet()->setCellValue('AI'.$n, '=AI'.($n-2) . '/($C$' . ($n-2) . '*'.($i-1).')');
          $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0%');
          //$sp->getActiveSheet()->setCellValue('AJ'.$n, '=AJ'.($n-2) . '/($C$' . ($n-2) . '*'.$lastdate00.')');
          $sp->getActiveSheet()->setCellValue('AJ'.$n, '=AJ'.($n-2) . '/(' . intval($cl_prev[$k]) . '*'.$lastdate00.')');
          $sp->getActiveSheet()->getStyle('AJ'.$n)->getNumberFormat()->setFormatCode('0%');

          $n++;
          $sp->getActiveSheet()->insertNewRowBefore($n,1);
          $n++;
        }
        else
        {
          $sp->getActiveSheet()->setCellValue('B6', $k);
          $sp->getActiveSheet()->setCellValue('C6', $cl[$k]);
          for ($i=1; $i < $tglz; $i++)
          {
            $sp->getActiveSheet()->setCellValue($col[$i+2].'6', intval($v[$i]));
            $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
            $sp->getActiveSheet()->getStyle($col[$i+2].$n)->applyFromArray($tipis);
          }
          $sp->getActiveSheet()->setCellValue('AJ6', intval($arr0['kelas'][$k]));
          $sp->getActiveSheet()->getStyle('AJ6')->getNumberFormat()->setFormatCode('0');
          $sp->getActiveSheet()->setCellValue('AI8', '=AI6/($C$6*'.($i-1).')');
          $sp->getActiveSheet()->getStyle('AI8')->getNumberFormat()->setFormatCode('0%');
          $sp->getActiveSheet()->setCellValue('AJ8', '=AJ6/($C$6*'.$lastdate00.')');

          $sp->getActiveSheet()->insertNewRowBefore($n,1);
          $n++;
        }
      }

      //wings
      $n = $n + 2;
      $j = 0;
      foreach ($arr['wings'] as $k0=>$v0)
      {
        if (rtrim($k0) == '') continue;
        $tot = 0;
        $tot_prev = 0;
        $subtot = array();

        $sp->getActiveSheet()->insertNewRowBefore($n,1);
        $sp->getActiveSheet()->setCellValue('B'.$n, $k0);
        $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
        $n++;

        foreach ($v0 as $k=>$v)
        {
            $sp->getActiveSheet()->insertNewRowBefore($n,1);
            $sp->getActiveSheet()->setCellValue('B'.$n, $k);
            $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_tengah);
            $sp->getActiveSheet()->setCellValue('C'.$n, $wings[$k0][$k]);
            $tot += $wings[$k0][$k];
            $tot_prev += $wings_prev[$k0][$k];
            $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
            for ($i=1; $i < $tglz; $i++)
            {
              $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($v[$i]));
              $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
              $subtot[$i] = intval($v[$i]);
            }
            $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');

            $n++;
            $sp->getActiveSheet()->insertNewRowBefore($n,1);
            $sp->getActiveSheet()->setCellValue('B'.$n, 'DAILY BOR REGULER');
            $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
            for ($i=1; $i < $tglz; $i++)
            {
              $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=' . $col[$i+2] . ($n-1) . '/$C$' . ($n-1));
              $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
            }

            $n++;
            $sp->getActiveSheet()->insertNewRowBefore($n,1);
            $sp->getActiveSheet()->setCellValue('B'.$n, 'AVERAGE BOR REGULER');
            $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
            for ($i=1; $i < $tglz; $i++)
            {
              $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=SUM($D$'.($n-2) . ':' . $col[$i+2] .'$'. ($n-2) . ')/($C$' . ($n-2) . '*' . $col[$i+2] . '5)');
              $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
            }

            $n++;
            $sp->getActiveSheet()->insertNewRowBefore($n,1);
            $n++;
        }
        $sp->getActiveSheet()->insertNewRowBefore($n,1);
        $sp->getActiveSheet()->setCellValue('B'.$n, 'TOTAL '.$k0);
        $sp->getActiveSheet()->setCellValue('C'.$n, $tot);
        $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
        for ($i=1; $i < $tglz; $i++)
        {
          $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($subtot[$i]));
          $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
        }
        $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
        $sp->getActiveSheet()->setCellValue('AJ'.$n, $arr0['totwings'][$k0]);

        $n++;
        $sp->getActiveSheet()->insertNewRowBefore($n,1);
        $sp->getActiveSheet()->setCellValue('B'.$n, 'DAILY BOR REGULER');
        $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
        for ($i=1; $i < $tglz; $i++)
        {
          $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=' . $col[$i+2] . ($n-1) . '/$C$' . ($n-1));
          $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
        }

        $n++;
        $sp->getActiveSheet()->insertNewRowBefore($n,1);
        $sp->getActiveSheet()->setCellValue('B'.$n, 'AVERAGE BOR REGULER');
        $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis_kanan);
        for ($i=1; $i < $tglz; $i++)
        {
          $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=SUM($D$'.($n-2) . ':' . $col[$i+2] .'$'. ($n-2) . ')/($C$' . ($n-2) . '*' . $col[$i+2] . '5)');
          $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
        }
        $sp->getActiveSheet()->setCellValue('AI'.$n, '=AI'.($n-2) . '/($C$' . ($n-2) . '*'.($i-1).')');
        //$sp->getActiveSheet()->setCellValue('AJ'.$n, '=AJ'.($n-2) . '/($C$' . ($n-2) . '*'.$lastdate00.')');
        $sp->getActiveSheet()->setCellValue('AJ'.$n, '=AJ'.($n-2) . '/(' . intval($tot_prev) . '*'.$lastdate00.')');

        $n++;

        $sp->getActiveSheet()->insertNewRowBefore($n,1);
        $sp->getActiveSheet()->getStyle('AI'. ($n-1))->getNumberFormat()->setFormatCode('0%');
        $sp->getActiveSheet()->getStyle('AJ'. ($n-1))->getNumberFormat()->setFormatCode('0%');

        $sp->getActiveSheet()->setCellValue('B'.$n, '');
        $sp->getActiveSheet()->setCellValue('C'.$n, '');
        $n++;


      }

      //total
      $n = $n + 5;
      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'TOTAL BPJS (Without Baby)');
      $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
      $sp->getActiveSheet()->setCellValue('C'.$n, '');
      $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($arr['bpjs_not_bayi'][$i]));
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
      }
      $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
      $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0');
      $sp->getActiveSheet()->setCellValue('AJ'.$n, intval($arr0['bpjs_not_bayi']));
      $n++;

      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'TOTAL BPJS (With Baby)');
      $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
      $sp->getActiveSheet()->setCellValue('C'.$n, '');
      $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($arr['bpjs'][$i]));
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
      }
      $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
      $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0');
      $sp->getActiveSheet()->setCellValue('AJ'.$n, intval($arr0['bpjs']));
      $n++;

      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'TOTAL REGULER (Without Baby)');
      $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
      $sp->getActiveSheet()->setCellValue('C'.$n, '');
      $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($arr['reg_not_bayi'][$i]));
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
      }
      $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
      $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0');
      $sp->getActiveSheet()->setCellValue('AJ'.$n, intval($arr0['reg_not_bayi']));
      $n++;

      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'TOTAL REGULER (With Baby)');
      $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tebal_kiri);
      $sp->getActiveSheet()->setCellValue('C'.$n, '');
      $sp->getActiveSheet()->getStyle('C'.$n)->getNumberFormat()->setFormatCode('0');
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, intval($arr['reg'][$i]));
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0');
      }
      $sp->getActiveSheet()->setCellValue('AI'.$n, '=SUM(D'.$n.':AH'.$n.')');
      $sp->getActiveSheet()->getStyle('AI'.$n)->getNumberFormat()->setFormatCode('0');
      $sp->getActiveSheet()->setCellValue('AJ'.$n, intval($arr0['reg']));

      /**
      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'DAILY BOR REGULER');
      $sp->getActiveSheet()->getStyle('B'.$n)->applyFromArray($tipis);
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=' . $col[$i+2] . ($n-1) . '/$C$' . ($n-1));
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
      }

      $n++;
      $sp->getActiveSheet()->insertNewRowBefore($n,1);
      $sp->getActiveSheet()->setCellValue('B'.$n, 'AVERAGE BOR REGULER');
      for ($i=1; $i < $tglz; $i++)
      {
        $sp->getActiveSheet()->setCellValue($col[$i+2].$n, '=SUM($D$'.($n-2) . ':' . $col[$i+2] .'$'. ($n-2) . ')/($C$' . ($n-2) . '*' . $col[$i+2] . '5)');
        $sp->getActiveSheet()->getStyle($col[$i+2].$n)->getNumberFormat()->setFormatCode('0%');
      }

      $n++;
      **/


      // Redirect output to a client’s web browser (Xlsx)
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment;filename="bor_daily_'.$tahun.'_'.$bulan.'.xlsx"');
      header('Cache-Control: max-age=0');
      // If you're serving to IE 9, then the following may be needed
      header('Cache-Control: max-age=1');

      // If you're serving to IE over SSL, then the following may be needed
      header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
      header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
      header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
      header('Pragma: public'); // HTTP/1.0


      $objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sp, 'Xlsx');
      //$objWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($sp, 'Html');
      $objWriter->save('php://output');
      exit;
    }

  }/*}}}*/

  function sub_report_opd_segment($base)/*{{{*/
  {
    // $base->db->debug = true;

    $excel = $this->get_var('excel','');
    $print = $this->get_var('print','');
    if($excel == 1){
      header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=report_opd_segment.xls');
    $tpl = $base->_get_tpl('report_opd_segment_prn.html');      
    }elseif($print == 1)
      $tpl = $base->_get_tpl('report_opd_segment_prn.html');
    else
      $tpl = $base->_get_tpl('report_opd_segment.html');

    $dp = New dateparse;
    $monthnamelong = array(
                    "none",     "Januari",   "Februari", "Maret",
                    "April",    "Mei",       "Juni",     "Juli", 
                    "Agustus",  "September", "Oktober",
                    "November", "Desember");

    $m          = $this->get_var('m',date('m'));    
    if ($m) $y  = $this->get_var('y',date('Y'));
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");    
    $type     = $this->get_var('type','Daily');

    $th1 = $th2 = '';
    $cols1 = $cols2 = 0;
    if($type == 'Daily'){
      $akhir_d = date('t',strtotime('01-'.$m.'-'.$y));
      for ($i=1; $i <= $akhir_d ; $i++) { 
        $th1 .= "<th>".$i."</th>";
        $cols1++;
      }
      $akhir_w = (4 + ((date('t',strtotime('01-'.$m.'-'.$y)) % 4)>0?1:0));
      for ($i=1; $i <= $akhir_w ; $i++ ){
        $awal = ((7*($i-1))+1);
        $akhir = ($i == $akhir_w) ? $akhir_d : (7*$i);
        $th2 .= "<th>W".$i." (".$awal."-".$akhir.")</th>";
        $cols2++;
      }
      $txt = 'mth';
      $last_mn = ($m==1)?12:($m-1);
      $last_yr = ($m==1)?($y-1):$y;
      $addSql = " AND DATE(a.reg_date) BETWEEN DATE('1-".($last_mn)."-".$last_yr."') AND DATE('".$akhir_d."-".$m."-".$y."')";
    }else{
      for ($i=1; $i <= 12 ; $i++) { 
        $th1 .= "<th>".$monthnamelong[$i]."</th>";
        $cols1++;
      }
      $txt = 'year';
      $addSql = " AND DATE(a.reg_date) BETWEEN DATE('1-1-".$y."') AND DATE('31-12-".$y."')";
    }

    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

    $sql = "SELECT 
      a.ifirm_id,
      SUM(CASE WHEN a.ifirm_id IN ({$ifirm_bpjs}) THEN 1 ELSE 0 END) AS jum_bpjs,
      SUM(CASE WHEN a.ifirm_id NOT IN ({$ifirm_bpjs}) OR a.ifirm_id IS NULL THEN 1 ELSE 0 END) AS jum_reguler,
      DATE(a.reg_date) as reg_date, 
      DATE_PART('day',a.reg_date) as d,
      DATE_PART('month',a.reg_date) as m,
      DATE_PART('year',a.reg_date) as y,
      b.did, b.name_formal, b.smf_group
      FROM regpatient a
      JOIN department b ON (a.current_dept_nr = b.did)
      WHERE a.is_inpatient IS NOT TRUE
      AND b.smf_group IS NOT NULL
      {$addSql}
      GROUP BY a.ifirm_id,DATE(a.reg_date), b.did, b.name_formal, b.smf_group,
      DATE_PART('day',a.reg_date),
      DATE_PART('month',a.reg_date),
      DATE_PART('year',a.reg_date)
      ORDER BY b.smf_group, b.name_formal";

  $rs = $base->dbQuery($sql);
  if($rs->EOF){
    $isi = "<td colspan='100' align='center'>Tidak Ada Data</td>";
  }else{
    while (!$rs->EOF) {
      $data_other[$rs->fields['did']] = $rs->fields['name_formal'];
      if($type == 'Daily')
        $waktu = $rs->fields['d']."-".$rs->fields['m'];
      else
        $waktu = $rs->fields['m'];

      $data[$rs->fields['smf_group']][$rs->fields['did']][$waktu]['name_formal'] = $rs->fields['name_formal'];
      $data[$rs->fields['smf_group']][$rs->fields['did']][$waktu]['jum_bpjs'] += $rs->fields['jum_bpjs'];
      $data[$rs->fields['smf_group']][$rs->fields['did']][$waktu]['jum_reguler'] += $rs->fields['jum_reguler'];
      $rs->moveNext();
    }
    $data_smf = array('','COE SMF','GENERAL SMF','ANCILLARY','OTHERS');
    
    $no = 1;
    // echo $this->myprint_r($data);
    $pemicu_4 = 0;
    foreach ($data as $smf_group => $v1) {
      if($smf_group == 4 && $pemicu_4 == 0){
        $isi .= "<tr><td colspan = '100'><b>TOTAL WITHOUT POINT 3</b></td></tr>";

        if($type == 'Daily'){
          for ($i=1; $i <= $akhir_d ; $i++) {
            $isi_bpjs_all_without_3 .= "<td align='center'>".$total_without_3_bpjs[$i]."</td>";
            $isi_reguler_all_without_3 .= "<td align='center'>".$total_without_3_reguler[$i]."</td>";

            $isi_bpjs_all_within_3 .= "<td align='center'>".$total_within_3_bpjs[$i]."</td>";
            $isi_reguler_all_within_3 .= "<td align='center'>".$total_within_3_reguler[$i]."</td>";
          }

          for ($i=1; $i <= $akhir_w ; $i++ ){
              $isi_week_bpjs_without_3 .= "<td align='center'>".@intval($tot_bpjs_week_without_3[$i])."</td>";
              $isi_week_reguler_without_3 .= "<td align='center'>".@intval($tot_reguler_week_without_3[$i])."</td>";

              $isi_week_bpjs_within_3 .= "<td align='center'>".@intval($tot_bpjs_week_within_3[$i])."</td>";
              $isi_week_reguler_within_3 .= "<td align='center'>".@intval($tot_reguler_week_within_3[$i])."</td>";
            }

            $isi .= "<tr><td></td><td>BPJS</td>
              <td>PAX</td>".$isi_bpjs_all_without_3."
              <td align='center'><b>".$total_all_without_3_bpjs."</b></td>
              <td align='center'><b>".$total_all_without_3_last_bpjs."</b></td>
              ".$isi_week_bpjs_without_3."
              <td align='center'><b>".$total_all_horizon_without_3_bpjs."</b></td></tr>";

          $isi .= "<tr><td></td><td>Reguler</td>
              <td>PAX</td>".$isi_reguler_all_without_3."
              <td align='center'><b>".$total_all_without_3_reguler."</b></td>
              <td align='center'><b>".$total_all_without_3_last_reguler."</b></td>
              ".$isi_week_reguler_without_3."
              <td align='center'><b>".$total_all_horizon_without_3_reguler."</b></td></tr>";

          $isi .= "<tr><td colspan = '100'><b>TOTAL ALL</b></td></tr>";
          $isi .= "<tr><td></td><td>BPJS</td>
              <td>PAX</td>".$isi_bpjs_all_within_3."
              <td align='center'><b>".$total_all_within_3_bpjs."</b></td>
              <td align='center'><b>".$total_all_within_3_last_bpjs."</b></td>
              ".$isi_week_bpjs_within_3."
              <td align='center'><b>".$total_all_horizon_within_3_bpjs."</b></td></tr>";

          $isi .= "<tr><td></td><td>Reguler</td><td>PAX</td>".$isi_reguler_all_within_3."
              <td align='center'><b>".$total_all_within_3_reguler."</b></td>
              <td align='center'><b>".$total_all_within_3_last_reguler."</b></td>
              ".$isi_week_reguler_within_3."
              <td align='center'><b>".$total_all_horizon_within_3_reguler."</b></td></tr>";

        }else{
          for ($i=1; $i <= 12 ; $i++) { 
            $isi_bpjs_all_without_3 .= "<td align='center'>".$total_without_3_bpjs[$i]."</td>";
            $isi_reguler_all_without_3 .= "<td align='center'>".$total_without_3_reguler[$i]."</td>";

            $isi_bpjs_all_within_3 .= "<td align='center'>".$total_within_3_bpjs[$i]."</td>";
            $isi_reguler_all_within_3 .= "<td align='center'>".$total_within_3_reguler[$i]."</td>";
          }

          $isi .= "<tr><td></td><td>BPJS</td>
              <td>PAX</td>".$isi_bpjs_all_without_3."
              <td align='center'><b>".$total_all_without_3_bpjs."</b></td></tr>";

          $isi .= "<tr><td></td><td>Reguler</td>
              <td>PAX</td>".$isi_reguler_all_without_3."
              <td align='center'><b>".$total_all_without_3_reguler."</b></td></tr>";

          $isi .= "<tr><td colspan = '100'><b>TOTAL ALL</b></td></tr>";
          $isi .= "<tr><td></td><td>BPJS</td>
              <td>PAX</td>".$isi_bpjs_all_within_3."
              <td align='center'><b>".$total_all_within_3_bpjs."</b></td></tr>";

          $isi .= "<tr><td></td><td>Reguler</td><td>PAX</td>".$isi_reguler_all_within_3."
              <td align='center'><b>".$total_all_within_3_reguler."</b></td></tr>";
        }

          

        $pemicu_4 = 1;
      }
      $isi .= "<tr><td colspan='100'><b>".$no.". ".$data_smf[$smf_group]."</b></td></tr>";
      $nono=1;
      foreach ($v1 as $did => $v2) {
        $isi .= "<tr><td></td><td colspan='100'><b>".$no.".".$nono." ".$data_other[$did]."</b></td></tr>";
        $isi_bpjs = $isi_reguler = $isi_week_bpjs = $isi_week_reguler = '';
        $tot_bpjs = $tot_reguler = $tot_last_month_bpjs = $tot_last_month_reguler = 
        $tot_bpjs_week_[1] = $tot_reguler_week_[1] = 
        $tot_bpjs_week_[2] = $tot_reguler_week_[2] = 
        $tot_bpjs_week_[3] = $tot_reguler_week_[3] = 
        $tot_bpjs_week_[4] = $tot_reguler_week_[4] = 
        $tot_bpjs_week_[5] = $tot_reguler_week_[5] = 
        $total_horizon_bpjs = $total_horizon_reguler = 0;
        $isi_bpjs .= "<tr><td></td><td>BPJS</td><td>PAX</td>";
        $isi_reguler .= "<tr><td></td><td>Reguler</td><td>PAX</td>";
        
        if($type == 'Daily'){
          for ($i=1; $i <= $akhir_d ; $i++) { 
            $isian_bpjs = @intval($v2[$i."-".$m]['jum_bpjs']);
            $isian_reguler = @intval($v2[$i."-".$m]['jum_reguler']);

              $isi_bpjs .= "<td align='center'>".$isian_bpjs."</td>";
              $isi_reguler .= "<td align='center'>".$isian_reguler."</td>";

              $tot_bpjs += $isian_bpjs;
              $tot_reguler += $isian_reguler;

              $tot_last_month_bpjs += $v2[$i."-".($m-1)]['jum_bpjs'];
              $tot_last_month_reguler += $v2[$i."-".($m-1)]['jum_reguler'];

              if($i >= 1 && $i <= 7) {
                $tot_bpjs_week_[1] += $isian_bpjs;
                $tot_reguler_week_[1] += $isian_reguler;

                if($smf_group != 3){
                $tot_bpjs_week_without_3[1] += $isian_bpjs;
                  $tot_reguler_week_without_3[1] += $isian_reguler;
                }

                $tot_bpjs_week_within_3[1] += $isian_bpjs;
                $tot_reguler_week_within_3[1] += $isian_reguler;

              }elseif($i >= 8 && $i <= 14) {
                $tot_bpjs_week_[2] += $isian_bpjs;
                $tot_reguler_week_[2] += $isian_reguler;

                if($smf_group != 3){
                $tot_bpjs_week_without_3[2] += $isian_bpjs;
                  $tot_reguler_week_without_3[2] += $isian_reguler;
                }

                $tot_bpjs_week_within_3[2] += $isian_bpjs;
                $tot_reguler_week_within_3[2] += $isian_reguler;

              }elseif($i >= 15 && $i <= 21) {
                $tot_bpjs_week_[3] += $isian_bpjs;
                $tot_reguler_week_[3] += $isian_reguler;

                if($smf_group != 3){
                $tot_bpjs_week_without_3[3] += $isian_bpjs;
                  $tot_reguler_week_without_3[3] += $isian_reguler;
                }

                $tot_bpjs_week_within_3[3] += $isian_bpjs;
                $tot_reguler_week_within_3[3] += $isian_reguler;

              }elseif($i >= 22 && $i <= 28) {
                $tot_bpjs_week_[4] += $isian_bpjs;
                $tot_reguler_week_[4] += $isian_reguler;

                if($smf_group != 3){
                $tot_bpjs_week_without_3[4] += $isian_bpjs;
                  $tot_reguler_week_without_3[4] += $isian_reguler;
                }

                $tot_bpjs_week_within_3[4] += $isian_bpjs;
                $tot_reguler_week_within_3[4] += $isian_reguler;

              }elseif($i >= 29) {
                $tot_bpjs_week_[5] += $isian_bpjs;
                $tot_reguler_week_[5] += $isian_reguler;

                if($smf_group != 3){
                $tot_bpjs_week_without_3[5] += $isian_bpjs;
                  $tot_reguler_week_without_3[5] += $isian_reguler;
                }

                $tot_bpjs_week_within_3[5] += $isian_bpjs;
                $tot_reguler_week_within_3[5] += $isian_reguler;

              }

              $total_horizon_bpjs += $isian_bpjs;
              $total_horizon_reguler += $isian_reguler;

              if($smf_group != 3){
                $total_without_3_bpjs[$i] += $isian_bpjs;
                $total_without_3_reguler[$i] += $isian_reguler;
              }

              $total_within_3_bpjs[$i] += $isian_bpjs;
            $total_within_3_reguler[$i] += $isian_reguler;
                
            }

            if($smf_group != 3){
              $total_all_without_3_bpjs += $tot_bpjs;
              $total_all_without_3_reguler += $tot_reguler;

              $total_all_without_3_last_bpjs += $tot_last_month_bpjs;
              $total_all_without_3_last_reguler += $tot_last_month_reguler;

              $total_all_horizon_without_3_bpjs += $total_horizon_bpjs;
              $total_all_horizon_without_3_reguler += $total_horizon_reguler;
            }

            $total_all_within_3_bpjs += $tot_bpjs;
            $total_all_within_3_reguler += $tot_reguler;

            $total_all_within_3_last_bpjs += $tot_last_month_bpjs;
            $total_all_within_3_last_reguler += $tot_last_month_reguler;

            $total_all_horizon_within_3_bpjs += $total_horizon_bpjs;
            $total_all_horizon_within_3_reguler += $total_horizon_reguler;

            for ($i=1; $i <= $akhir_w ; $i++ ){
              $isi_week_bpjs .= "<td align='center'>".@intval($tot_bpjs_week_[$i])."</td>";
              $isi_week_reguler .= "<td align='center'>".@intval($tot_reguler_week_[$i])."</td>";
            }

            $isi .= $isi_bpjs."<td align='center'><b>".$tot_bpjs."</b></td>
                <td align='center'><b>".$tot_last_month_bpjs."</b></td>
                ".$isi_week_bpjs."
                <td align='center'><b>".$total_horizon_bpjs."</b></td>
                </tr>";
          $isi .= $isi_reguler."<td align='center'><b>".$tot_reguler."</b>
                </td><td align='center'><b>".$tot_last_month_reguler."</b></td>
                ".$isi_week_reguler."
                <td align='center'><b>".$total_horizon_reguler."</b></td>
                </tr>";

        }else{
          for ($i=1; $i <= 12 ; $i++) { 
            $isian_bpjs = @intval($v2[$i]['jum_bpjs']);
            $isian_reguler = @intval($v2[$i]['jum_reguler']);

              $isi_bpjs .= "<td align='center'>".$isian_bpjs."</td>";
              $isi_reguler .= "<td align='center'>".$isian_reguler."</td>";

              $tot_bpjs += $isian_bpjs;
              $tot_reguler += $isian_reguler;

              $tot_last_month_bpjs = 0;
              $tot_last_month_reguler = 0;

              $total_horizon_bpjs += $isian_bpjs;
              $total_horizon_reguler += $isian_reguler;

              if($smf_group != 3){
                $total_without_3_bpjs[$i] += $isian_bpjs;
                $total_without_3_reguler[$i] += $isian_reguler;
              }

              $total_within_3_bpjs[$i] += $isian_bpjs;
            $total_within_3_reguler[$i] += $isian_reguler;
                
            }

            if($smf_group != 3){
              $total_all_without_3_bpjs += $tot_bpjs;
              $total_all_without_3_reguler += $tot_reguler;

              $total_all_without_3_last_bpjs += $tot_last_month_bpjs;
              $total_all_without_3_last_reguler += $tot_last_month_reguler;

              $total_all_horizon_without_3_bpjs += $total_horizon_bpjs;
              $total_all_horizon_without_3_reguler += $total_horizon_reguler;
            }

            $total_all_within_3_bpjs += $tot_bpjs;
            $total_all_within_3_reguler += $tot_reguler;

            $total_all_within_3_last_bpjs += $tot_last_month_bpjs;
            $total_all_within_3_last_reguler += $tot_last_month_reguler;

            $total_all_horizon_within_3_bpjs += $total_horizon_bpjs;
            $total_all_horizon_within_3_reguler += $total_horizon_reguler;

            $isi .= $isi_bpjs."<td align='center'><b>".$tot_bpjs."</b></td></tr>";
          $isi .= $isi_reguler."<td align='center'><b>".$tot_reguler."</b></tr>";

        }

        $nono++;
      }
      $no++;
    }
    
  }
    $tpl->Assign(array(
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'chk_daily' => ($type=='Daily')?'selected="selected"':'',
      'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
      'DATE'    => $monthnamelong[$m]."-".date('y'),
      'VDATE1'  => $th1,
      'VDATE2'  => $type=='Daily'?$th2:'',
      'VCOLS1'  => $cols1,
      'VCOLS2'  => $cols2,
      'TXT'   => $txt,
      'VDISMON' => $type=='Daily'?'':'none',
      'VISI'    => $isi,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_summary_mr($base)/*{{{*/
  {
    // $base->db->debug = true;

    $excel = $this->get_var('excel','');
    $print = $this->get_var('print','');
    if($excel == 1){
      header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=report_summary_mr.xls');
    $tpl = $base->_get_tpl('report_summary_mr_prn.html');     
    }elseif($print == 1)
      $tpl = $base->_get_tpl('report_summary_mr_prn.html');
    else
      $tpl = $base->_get_tpl('report_summary_mr.html');

    $dp = New dateparse;
    $monthnamelong = array(
                    "none",     "Januari",   "Februari", "Maret",
                    "April",    "Mei",       "Juni",     "Juli", 
                    "Agustus",  "September", "Oktober",
                    "November", "Desember");

    $m          = $this->get_var('m',date('m'));    
    if ($m) $y  = $this->get_var('y',date('Y'));
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");    
    $type     = $this->get_var('type','Daily');
    $tpl->defineDynamicBlock('xls_none');
    if($type != 'Daily'){
      $tpl->assign('xls_none','');
    }

    $th1 = $th2 = '';
    $cols1 = $cols2 = 0;
    if($type == 'Daily'){
      $akhir_d = date('t',strtotime('01-'.$m.'-'.$y));
      for ($i=1; $i <= $akhir_d ; $i++) { 
        $th1 .= "<th>".$i."</th>";
        $cols1++;
      }
      $akhir_w = (4 + ((date('t',strtotime('01-'.$m.'-'.$y)) % 4)>0?1:0));
      for ($i=1; $i <= $akhir_w ; $i++ ){
        $awal = ((7*($i-1))+1);
        $akhir = ($i == $akhir_w) ? $akhir_d : (7*$i);
        $th2 .= "<th>W".$i." (".$awal."-".$akhir.")</th>";
        $cols2++;
      }
      $txt = 'mth';
      $last_mn = ($m==1)?12:($m-1);
      $last_yr = ($m==1)?($y-1):$y;
      $addBetween = " BETWEEN DATE('1-".($last_mn)."-".$last_yr."') AND DATE('".$akhir_d."-".$m."-".$y."')";
      $addDatehp = " DATE('".date('t-m-Y',strtotime('01-'.$m.'-'.$y))."')+1";
    }else{
      for ($i=1; $i <= 12 ; $i++) { 
        $th1 .= "<th>".$monthnamelong[$i]."</th>";
        $cols1++;
      }
      $txt = 'year';
      $addBetween = " BETWEEN DATE('1-1-".$y."') AND DATE('31-12-".$y."')";
      $addDatehp = " DATE('".date('t-m-Y',strtotime('01-12-'.$y))."')+1";
    }

    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $ls_hcid_bor = "1,5,6,7,8,59,66,67,71,72";
    $sql_bor = "SELECT aa.* FROM (
        (
          SELECT COUNT(e.regpid) as jml,
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('day',e.reg_date) ELSE DATE_PART('day',d.start_date) END) as d_reg,
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('month',e.reg_date) ELSE DATE_PART('month',d.start_date) END) as m_reg,
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('year',e.reg_date) ELSE DATE_PART('year',d.start_date) END) as y_reg
          , 'msk' as status
          FROM person a,regpatient e
          LEFT JOIN insurance_firm b ON e.ifirm_id = b.ifirm_id
          LEFT JOIN vhotel_allbed c ON (e.current_bed_nr=c.hbid)
          LEFT JOIN v_pbu_class_hrid d ON (e.reg_date=d.start_date)
          WHERE a.pid=e.pid AND e.is_inpatient='t'
          AND (CASE WHEN d.pbuid IS NULL THEN 
          date(e.reg_date) {$addBetween}
          ELSE 
          date(d.start_date) {$addBetween}
          END)
          AND (CASE WHEN d.pbuid IS NULL THEN c.hcid IN ({$ls_hcid_bor})  ELSE d.hcid IN ({$ls_hcid_bor}) END)   
          GROUP BY
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('day',e.reg_date) ELSE DATE_PART('day',d.start_date) END),
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('month',e.reg_date) ELSE DATE_PART('month',d.start_date) END),
          (CASE WHEN d.pbuid IS NULL THEN DATE_PART('year',e.reg_date) ELSE DATE_PART('year',d.start_date) END)
        ) UNION ALL 
        (
          SELECT COUNT(a.regpid) as jml,
          DATE_PART('day',a.exit_date) as d_reg,
          DATE_PART('month',a.exit_date) as m_reg,
          DATE_PART('year',a.exit_date) as y_reg
          , 'kel' as status
          FROM v_pbu_class_hrid a
          LEFT JOIN hotel_bed b ON (a.regpid=b.regpid)
          WHERE a.hcid IN ({$ls_hcid_bor}) AND date(a.exit_date) {$addBetween}
          GROUP BY 
          DATE_PART('day',a.exit_date),
          DATE_PART('month',a.exit_date),
          DATE_PART('year',a.exit_date)
        )
      ) aa";

  $rs_bor = $base->dbQuery($sql_bor);

  while (!$rs_bor->EOF) {
    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      $waktu_reg = $rs_bor->fields['d_reg']."-".$rs_bor->fields['m_reg'];
    }
    else{
      $waktu_reg = $rs_bor->fields['m_reg'];
    }
    if($rs_bor->fields['status'] == 'msk')
      $data['PASIEN MASUK'][$waktu_reg] += $rs_bor->fields['jml'];
    else
      $data['PASIEN KELUAR'][$waktu_reg] += $rs_bor->fields['jml'];

    $rs_bor->moveNext();
  }

    $sql_kunj = "SELECT
        SUM(CASE WHEN 
          DATE(a.reg_date) {$addBetween} 
            AND a.current_dept_nr = 18 
            THEN 1 ELSE 0 END) as kunj_igd,
        SUM(CASE WHEN 
          DATE(a.reg_date) {$addBetween} 
            AND a.current_dept_nr NOT IN (5,18,27)
            THEN 1 ELSE 0 END) as kunj_spe,
        DATE(a.reg_date) as reg_date, 
        DATE(a.discharge_date) as discharge_date, 
        DATE_PART('day',a.reg_date) as d_reg,
        DATE_PART('month',a.reg_date) as m_reg,
        DATE_PART('year',a.reg_date) as y_reg,
        DATE_PART('day',a.discharge_date) as d_out,
        DATE_PART('month',a.discharge_date) as m_out,
        DATE_PART('year',a.discharge_date) as y_out
      FROM regpatient a
      WHERE 1=1 
      AND (
        DATE(a.reg_date) {$addBetween}
          OR
          DATE(a.discharge_date) {$addBetween}
          )
      GROUP BY 
      DATE(a.reg_date),
      DATE(a.discharge_date),
      DATE_PART('day',a.reg_date),
      DATE_PART('month',a.reg_date),
      DATE_PART('year',a.reg_date),
      DATE_PART('day',a.discharge_date),
      DATE_PART('month',a.discharge_date),
      DATE_PART('year',a.discharge_date)
      ORDER BY DATE(a.reg_date)";
      // echo '<pre>'.$sql_kunj.'</pre>';
  $rs_kunj = $base->dbQuery($sql_kunj);

  while (!$rs_kunj->EOF) {
    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      $waktu_reg = $rs_kunj->fields['d_reg']."-".$rs_kunj->fields['m_reg'];
      $waktu_out = $rs_kunj->fields['d_out']."-".$rs_kunj->fields['m_out'];
    }
    else{
      $waktu_reg = $rs_kunj->fields['m_reg'];
      $waktu_out = $rs_kunj->fields['m_out'];
    }

    $data['KUNJ SPE'][$waktu_reg] += $rs_kunj->fields['kunj_spe'];
    $data['EMERGENCY'][$waktu_reg] += $rs_kunj->fields['kunj_igd'];

    $rs_kunj->moveNext();
  }

  $sql_op = "SELECT 
    SUM(CASE WHEN c.orjid = 73 THEN 1 ELSE 0 END) AS general,
    SUM(CASE WHEN c.orjid = 71 THEN 1 ELSE 0 END) AS neuro_surgery,
    SUM(CASE WHEN c.orjid = 70 THEN 1 ELSE 0 END) AS orthopedy,
    SUM(CASE WHEN c.orjid = 69 THEN 1 ELSE 0 END) AS obgyn,
    SUM(CASE WHEN c.orjid = 74 THEN 1 ELSE 0 END) AS urology,
    SUM(CASE WHEN c.orjid = 79 THEN 1 ELSE 0 END) AS oncology,
    SUM(CASE WHEN c.orjid = 80 THEN 1 ELSE 0 END) AS opthal,
    SUM(CASE WHEN c.orjid NOT IN (69,70,71,73,74,79) THEN 1 ELSE 0 END) AS lain,
    DATE_PART('day',b.tgl_operasi) as d,
    DATE_PART('month',b.tgl_operasi) as m,
    DATE_PART('year',b.tgl_operasi) as y
    FROM or_order_tdk a
    JOIN or_order b ON (a.ooid = b.ooid)
    JOIN or_tindakan c ON (a.otdkid = c.otdkid)
    WHERE DATE(b.tgl_operasi) {$addBetween}
    GROUP BY DATE_PART('day',b.tgl_operasi),
    DATE_PART('month',b.tgl_operasi),
    DATE_PART('year',b.tgl_operasi)";

  $rs_op = $base->dbQuery($sql_op);
  
  while (!$rs_op->EOF) {
    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      $waktu_reg = $rs_op->fields['d']."-".$rs_op->fields['m'];
    }
    else{
      $waktu_reg = $rs_op->fields['m'];
    }

    $data['GENERAL'][$waktu_reg] += $rs_op->fields['general'];
    $data['NEURO'][$waktu_reg] += $rs_op->fields['neuro_surgery'];
    $data['ORTHO'][$waktu_reg] += $rs_op->fields['orthopedy'];
    $data['OBGYN'][$waktu_reg] += $rs_op->fields['obgyn'];
    $data['URO'][$waktu_reg] += $rs_op->fields['urology'];
    $data['ONCO'][$waktu_reg] += $rs_op->fields['oncology'];
    $data['OPTHAL'][$waktu_reg] += $rs_op->fields['opthal'];
    $data['OPLAIN'][$waktu_reg] += $rs_op->fields['lain'];

    $rs_op->moveNext();
  }

  $sql_cl = "SELECT 
    SUM(a.jumlah) as jml ,
    DATE(a.tgl_tindakan) as tgl_tindakan,
    DATE_PART('day',a.tgl_tindakan) as d,
    DATE_PART('month',a.tgl_tindakan) as m,
    DATE_PART('year',a.tgl_tindakan) as y
    FROM patient_tindakan a
    JOIN poly_tdk_list_sub b ON (a.ptiid = b.ptiid)
    JOIN poly_tdk_sub c ON (b.ptsid = c.ptsid AND a.did = c.did)
    JOIN department d ON (d.did = c.did)
    WHERE DATE(a.tgl_tindakan) {$addBetween}
    AND d.dept_code = 'CL'
    GROUP BY DATE_PART('day',a.tgl_tindakan),
    DATE_PART('month',a.tgl_tindakan),
    DATE_PART('year',a.tgl_tindakan),
    DATE(a.tgl_tindakan)";
  $rs_cl = $base->dbQuery($sql_cl);

  while (!$rs_cl->EOF) {
    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      $waktu_reg = $rs_cl->fields['d']."-".$rs_cl->fields['m'];
    }
    else{
      $waktu_reg = $rs_cl->fields['m'];
    }

    $data['CATH'][$waktu_reg] += $rs_cl->fields['jml'];

    $rs_cl->moveNext();
  } 

  $sql_r = "SELECT aaa.* FROM
            (
                --B: Ngitung Jumlah Resep
                (SELECT
                    DATE(a.tanggal) as tgl , 
                    DATE_PART('day',a.tanggal) as d,
                    DATE_PART('month',a.tanggal) as m,
                    DATE_PART('year',a.tanggal) as y,
                    SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_poli , 
                    SUM(CASE WHEN b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_emer ,
                    SUM(CASE WHEN b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_inp ,
                    SUM(CASE WHEN a.kode_trans_daily IS NULL THEN 1 ELSE 0 END) as jum_langsung , 'lembar_resep' as ket 
                    FROM transaksi a
                    INNER JOIN regpatient b ON (a.noreg = b.regpid)
                    --WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
                    GROUP BY DATE(a.tanggal),DATE_PART('day',a.tanggal),
                    DATE_PART('month',a.tanggal),
                    DATE_PART('year',a.tanggal)
                ) 
                --E: Ngitung Jumlah Resep
                UNION ALL
                --B: Ngitung Item Obat  
                SELECT 
                DATE(aa.tgl) as tgl ,
                DATE_PART('day',aa.tgl) as d,
                DATE_PART('month',aa.tgl) as m,
                DATE_PART('year',aa.tgl) as y, 
                SUM(aa.jum_poli) as jum_poli, 
                SUM(aa.jum_emer) as jum_emer, 
                SUM(aa.jum_inp) as jum_inp,
                SUM(aa.jum_langsung) as jum_langsung,
                'item_obat' as ket
                FROM (
                 (SELECT 
                    DATE(a.tanggal) as tgl , 
                    SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_poli , 
                    SUM(CASE WHEN b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_emer ,
                    SUM(CASE WHEN b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_inp ,
                    SUM(CASE WHEN a.kode_trans_daily IS NULL THEN 1 ELSE 0 END) as jum_langsung 
                    FROM transaksi a
                    INNER JOIN regpatient b ON (a.noreg = b.regpid)
                    INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
                    --WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
                    GROUP BY DATE(a.tanggal)
                    ) 
                UNION ALL
                (SELECT 
                    DATE(a.tanggal) as tgl , 
                    SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_poli , 
                    SUM(CASE WHEN b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_emer ,
                    SUM(CASE WHEN b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL THEN 1 ELSE 0 END) as jum_inp ,
                    SUM(CASE WHEN a.kode_trans_daily IS NULL THEN 1 ELSE 0 END) as jum_langsung 
                    FROM transaksi a
                    INNER JOIN regpatient b ON (a.noreg = b.regpid)
                    INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
                    INNER JOIN transaksi_puyer_d d ON (d.kode_trans = c.kode_trans AND d.kode_trans_d = d.kode_trans_d)
                    --WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
                    GROUP BY DATE(a.tanggal)
                    )
                ) aa
                GROUP BY DATE(aa.tgl),DATE_PART('day',aa.tgl),
                DATE_PART('month',aa.tgl),
                DATE_PART('year',aa.tgl)
                --E: Ngitung Item Obat 
                UNION ALL
                --B: Ngitung Jumlah R/
                SELECT 
                DATE(aa.tgl) as tgl , 
                DATE_PART('day',aa.tgl) as d,
                DATE_PART('month',aa.tgl) as m,
                DATE_PART('year',aa.tgl) as y, 
                SUM(aa.jum_poli) as jum_poli, 
                SUM(aa.jum_emer) as jum_emer, 
                SUM(aa.jum_inp) as jum_inp,
                SUM(aa.jum_langsung) as jum_langsung,
                'jumlah_r' as ket
                FROM (
                 (SELECT 
                    DATE(a.tanggal) as tgl , 
                    SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL THEN c.banyak ELSE 0 END) as jum_poli , 
                    SUM(CASE WHEN b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL THEN c.banyak ELSE 0 END) as jum_emer ,
                    SUM(CASE WHEN b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL THEN c.banyak ELSE 0 END) as jum_inp ,
                    SUM(CASE WHEN a.kode_trans_daily IS NULL THEN c.banyak ELSE 0 END) as jum_langsung 
                    FROM transaksi a
                    INNER JOIN regpatient b ON (a.noreg = b.regpid)
                    INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
                    --WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
                    GROUP BY DATE(a.tanggal)
                    ) 
                UNION ALL
                (SELECT 
                    DATE(a.tanggal) as tgl , 
                    SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL THEN d.banyak ELSE 0 END) as jum_poli , 
                    SUM(CASE WHEN b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL THEN d.banyak ELSE 0 END) as jum_emer ,
                    SUM(CASE WHEN b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL THEN d.banyak ELSE 0 END) as jum_inp ,
                    SUM(CASE WHEN a.kode_trans_daily IS NULL THEN d.banyak ELSE 0 END) as jum_langsung 
                    FROM transaksi a
                    INNER JOIN regpatient b ON (a.noreg = b.regpid)
                    INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
                    INNER JOIN transaksi_puyer_d d ON (d.kode_trans = c.kode_trans AND d.kode_trans_d = d.kode_trans_d)
                    --WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
                    GROUP BY DATE(a.tanggal)
                    )
                ) aa
                GROUP BY DATE(aa.tgl),DATE_PART('day',aa.tgl),
                DATE_PART('month',aa.tgl),
                DATE_PART('year',aa.tgl)
                --E: Ngitung Jumlah R/
            ) aaa
            WHERE DATE(aaa.tgl) {$addBetween}";

    $rs_r = $base->dbQuery($sql_r);

    while (!$rs_r->EOF) {
    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      $waktu_reg = $rs_r->fields['d']."-".$rs_r->fields['m'];
    }
    else{
      $waktu_reg = $rs_r->fields['m'];
    }

    if($rs_r->fields['ket'] == 'lembar_resep'){
      $data['LRRJ'][$waktu_reg] += $rs_r->fields['jum_poli'];
      $data['LRUGD'][$waktu_reg] += $rs_r->fields['jum_emer'];
      $data['LRRI'][$waktu_reg] += $rs_r->fields['jum_inp'];
      $data['LRLANGSUNG'][$waktu_reg] += $rs_r->fields['jum_langsung'];
    }
    elseif($rs_r->fields['ket'] == 'item_obat'){
      $data['IORJ'][$waktu_reg] += $rs_r->fields['jum_poli'];
      $data['IOUGD'][$waktu_reg] += $rs_r->fields['jum_emer'];
      $data['IORI'][$waktu_reg] += $rs_r->fields['jum_inp'];
      $data['IOLANGSUNG'][$waktu_reg] += $rs_r->fields['jum_langsung'];
    }
    elseif($rs_r->fields['ket'] == 'jumlah_r'){
      $data['JRRJ'][$waktu_reg] += $rs_r->fields['jum_poli'];
      $data['JRUGD'][$waktu_reg] += $rs_r->fields['jum_emer'];
      $data['JRRI'][$waktu_reg] += $rs_r->fields['jum_inp'];
      $data['JRLANGSUNG'][$waktu_reg] += $rs_r->fields['jum_langsung'];
    }

    $rs_r->moveNext();
  }

  $sql_hp = "SELECT aaa.* FROM (
        SELECT b.hbid, b.regpid,DATE(b.exit_date) as exit_date, b.start_date
        FROM v_pbu_class_hrid b
        WHERE DATE(b.start_date) < {$addDatehp}

        UNION ALL

        SELECT a.hbid, a.regpid, {$addDatehp} as exit_date, a.start_booked as start_date
        FROM v_reg_bed_class_hrid a
        JOIN regpatient b ON a.regpid = b.regpid AND b.is_in_dept = 't'
        WHERE DATE(a.start_booked) < {$addDatehp} AND a.is_discharged = 'f'
        AND a.regpid NOT IN (
            SELECT b.regpid FROM v_pbu_class_hrid b WHERE 
            DATE(b.start_date) < {$addDatehp} AND DATE(b.exit_date) >= {$addDatehp} 
          )
        ) aaa";

  
  $rs_hp = $base->dbQuery($sql_hp);
  
  while (!$rs_hp->EOF) {
    $d_e = date('d',strtotime($rs_hp->fields['exit_date']));
    $m_e = date('m',strtotime($rs_hp->fields['exit_date']));
    $y_e = date('Y',strtotime($rs_hp->fields['exit_date']));

    $d_s = date('d',strtotime($rs_hp->fields['start_date']));
    $m_s = date('m',strtotime($rs_hp->fields['start_date']));
    $y_s = date('Y',strtotime($rs_hp->fields['start_date']));

    $waktu_reg = $waktu_out = '';
    if($type == 'Daily'){
      for ($i=1; $i <= $akhir_d ; $i++) { 
        if(mktime(0,0,0,$m_e,$d_e,$y_e) >= mktime(0,0,0,$m,($i+1),$y) && mktime(0,0,0,$m_s,$d_s,$y_s) < mktime(0,0,0,$m,($i+1),$y)){
          $data['HARI PERAWATAN'][$i."-".$m]++;
        }
      }
    }
    else{
      for ($i=1; $i <= 12 ; $i++) { 
        if(mktime(0,0,0,$m_e,$d_e,$y_e) >= mktime(0,0,0,$i,(date('t',strtotime('01-'.$i.'-'.$y))+1),$y) && mktime(0,0,0,$m_s,$d_s,$y_s) < mktime(0,0,0,$i,(date('t',strtotime('01-'.$i.'-'.$y))+1),$y)){
          $data['HARI PERAWATAN'][$i]++;
        } 
      }
    }

    $rs_hp->moveNext();
  }

  $week_na = [7,14,21,28,31];
  if($type == 'Daily'){
    for ($i=1; $i <= $akhir_d ; $i++) { 

      $pasien_masuk .= '<td align="center">'.@intval($data['PASIEN MASUK'][$i."-".$m]).'</td>';
      $pasien_keluar .= '<td align="center">'.@intval($data['PASIEN KELUAR'][$i."-".$m]).'</td>';
      $hari_perawatan .= '<td align="center">'.@intval($data['HARI PERAWATAN'][$i."-".$m]).'</td>';
      $alos .= '<td align="center">'.((@intval($data['PASIEN KELUAR'][$i."-".$m])==0)?0:round(($data['HARI PERAWATAN'][$i."-".$m]/$data['PASIEN KELUAR'][$i."-".$m]),2)).'</td>';
      $kunj_spe .= '<td align="center">'.@intval($data['KUNJ SPE'][$i."-".$m]).'</td>';
      $emergency .= '<td align="center">'.@intval($data['EMERGENCY'][$i."-".$m]).'</td>';
      $general .= '<td align="center">'.@intval($data['GENERAL'][$i."-".$m]).'</td>';
      $neuro .= '<td align="center">'.@intval($data['NEURO'][$i."-".$m]).'</td>';
      $ortho .= '<td align="center">'.@intval($data['ORTHO'][$i."-".$m]).'</td>';
      $obgyn .= '<td align="center">'.@intval($data['OBGYN'][$i."-".$m]).'</td>';
      $uro .= '<td align="center">'.@intval($data['URO'][$i."-".$m]).'</td>';
      $onco .= '<td align="center">'.@intval($data['ONCO'][$i."-".$m]).'</td>';
      $opthal .= '<td align="center">'.@intval($data['OPTHAL'][$i."-".$m]).'</td>';
      $oplain .= '<td align="center">'.@intval($data['OPLAIN'][$i."-".$m]).'</td>';
      $cath .= '<td align="center">'.@intval($data['CATH'][$i."-".$m]).'</td>';
      $lrrj .= '<td align="center">'.round($data['LRRJ'][$i."-".$m],2).'</td>';
            $lrugd .= '<td align="center">'.round($data['LRUGD'][$i."-".$m],2).'</td>';
            $lrri .= '<td align="center">'.round($data['LRRI'][$i."-".$m],2).'</td>';
            $lrlangsung .= '<td align="center">'.round($data['LRLANGSUNG'][$i."-".$m],2).'</td>';
            $iorj .= '<td align="center">'.round($data['IORJ'][$i."-".$m],2).'</td>';
            $iougd .= '<td align="center">'.round($data['IOUGD'][$i."-".$m],2).'</td>';
            $iori .= '<td align="center">'.round($data['IORI'][$i."-".$m],2).'</td>';
            $iolangsung .= '<td align="center">'.round($data['IOLANGSUNG'][$i."-".$m],2).'</td>';
            $jrrj .= '<td align="center">'.round($data['JRRJ'][$i."-".$m],2).'</td>';
            $jrugd .= '<td align="center">'.round($data['JRUGD'][$i."-".$m],2).'</td>';
            $jrri .= '<td align="center">'.round($data['JRRI'][$i."-".$m],2).'</td>';
            $jrlangsung .= '<td align="center">'.round($data['JRLANGSUNG'][$i."-".$m],2).'</td>';

      foreach ($week_na as $key => $value) {
        if($i <= $value){
          $data_week['PASIEN MASUK'][$key] += @intval($data['PASIEN MASUK'][$i."-".$m]);
          $data_week['PASIEN KELUAR'][$key] += @intval($data['PASIEN KELUAR'][$i."-".$m]);
          $data_week['HARI PERAWATAN'][$key] = @intval($data['HARI PERAWATAN'][$i."-".$m]);
          $data_week['ALOS'][$key] = (@intval($data['PASIEN KELUAR'][$i."-".$m])==0)?0:round(($data['HARI PERAWATAN'][$i."-".$m]/$data['PASIEN KELUAR'][$i."-".$m]),2);
          $data_week['KUNJ SPE'][$key] += @intval($data['KUNJ SPE'][$i."-".$m]);
          $data_week['EMERGENCY'][$key] += @intval($data['EMERGENCY'][$i."-".$m]);
          $data_week['GENERAL'][$key] += @intval($data['GENERAL'][$i."-".$m]);
          $data_week['NEURO'][$key] += @intval($data['NEURO'][$i."-".$m]);
          $data_week['ORTHO'][$key] += @intval($data['ORTHO'][$i."-".$m]);
          $data_week['OBGYN'][$key] += @intval($data['OBGYN'][$i."-".$m]);
          $data_week['URO'][$key] += @intval($data['URO'][$i."-".$m]);
          $data_week['ONCO'][$key] += @intval($data['ONCO'][$i."-".$m]);
          $data_week['OPLAIN'][$key] += @intval($data['OPLAIN'][$i."-".$m]);
          $data_week['CATH'][$key] += @intval($data['CATH'][$i."-".$m]);
          $data_week['LRRJ'][$key] += round($data['LRRJ'][$i."-".$m],2);
                    $data_week['LRUGD'][$key] += round($data['LRUGD'][$i."-".$m],2);
                    $data_week['LRRI'][$key] += round($data['LRRI'][$i."-".$m],2);
                    $data_week['LRLANGSUNG'][$key] += round($data['LRLANGSUNG'][$i."-".$m],2);
                    $data_week['IORJ'][$key] += round($data['IORJ'][$i."-".$m],2);
                    $data_week['IOUGD'][$key] += round($data['IOUGD'][$i."-".$m],2);
                    $data_week['IORI'][$key] += round($data['IORI'][$i."-".$m],2);
                    $data_week['IOLANGSUNG'][$key] += round($data['IOLANGSUNG'][$i."-".$m],2);
                    $data_week['JRRJ'][$key] += round($data['JRRJ'][$i."-".$m],2);
                    $data_week['JRUGD'][$key] += round($data['JRUGD'][$i."-".$m],2);
                    $data_week['JRRI'][$key] += round($data['JRRI'][$i."-".$m],2);
                    $data_week['JRLANGSUNG'][$key] += round($data['JRLANGSUNG'][$i."-".$m],2);
          break;
        }
      }
      $tot_pasien_masuk += @intval($data['PASIEN MASUK'][$i."-".$m]);
      $tot_pasien_keluar += @intval($data['PASIEN KELUAR'][$i."-".$m]);
      $tot_hari_perawatan = @intval($data['HARI PERAWATAN'][$i."-".$m]);
      $tot_alos = @intval($data['PASIEN KELUAR'][$i."-".$m])==0?0:round(($data['HARI PERAWATAN'][$i."-".$m]/$data['PASIEN KELUAR'][$i."-".$m]),2);
      $tot_kunj_spe += @intval($data['KUNJ SPE'][$i."-".$m]);
      $tot_emergency += @intval($data['EMERGENCY'][$i."-".$m]);
      $tot_general += @intval($data['GENERAL'][$i."-".$m]);
      $tot_neuro += @intval($data['NEURO'][$i."-".$m]);
      $tot_ortho += @intval($data['ORTHO'][$i."-".$m]);
      $tot_obgyn += @intval($data['OBGYN'][$i."-".$m]);
      $tot_uro += @intval($data['URO'][$i."-".$m]);
      $tot_onco += @intval($data['ONCO'][$i."-".$m]);
      $tot_opthal += @intval($data['OPTHAL'][$i."-".$m]);
      $tot_oplain += @intval($data['OPLAIN'][$i."-".$m]);
      $tot_cath += @intval($data['CATH'][$i."-".$m]);
      $tot_lrrj += round($data['LRRJ'][$i."-".$m],2);
            $tot_lrugd += round($data['LRUGD'][$i."-".$m],2);
            $tot_lrri += round($data['LRRI'][$i."-".$m],2);
            $tot_lrlangsung += round($data['LRLANGSUNG'][$i."-".$m],2);
            $tot_iorj += round($data['IORJ'][$i."-".$m],2);
            $tot_iougd += round($data['IOUGD'][$i."-".$m],2);
            $tot_iori += round($data['IORI'][$i."-".$m],2);
            $tot_iolangsung += round($data['IOLANGSUNG'][$i."-".$m],2);
            $tot_jrrj += round($data['JRRJ'][$i."-".$m],2);
            $tot_jrugd += round($data['JRUGD'][$i."-".$m],2);
            $tot_jrri += round($data['JRRI'][$i."-".$m],2);
            $tot_jrlangsung += round($data['JRLANGSUNG'][$i."-".$m],2);
    }
    
    for ($i=0; $i < $akhir_w; $i++) { 
      $pasien_masuk .= '<td align="center">'.@intval($data_week['PASIEN MASUK'][$i]).'</td>';
      $pasien_keluar .= '<td align="center">'.@intval($data_week['PASIEN KELUAR'][$i]).'</td>';
      $hari_perawatan .= '<td align="center">'.@intval($data_week['HARI PERAWATAN'][$i]).'</td>';
      $alos .= '<td align="center">'.((@intval($data_week['PASIEN KELUAR'][$i])==0)?0:round(($data_week['HARI PERAWATAN'][$i]/$data_week['PASIEN KELUAR'][$i]),2)).'</td>';
      $kunj_spe .= '<td align="center">'.@intval($data_week['KUNJ SPE'][$i]).'</td>';
      $emergency .= '<td align="center">'.@intval($data_week['EMERGENCY'][$i]).'</td>';
      $general .= '<td align="center">'.@intval($data_week['GENERAL'][$i]).'</td>';
      $neuro .= '<td align="center">'.@intval($data_week['NEURO'][$i]).'</td>';
      $ortho .= '<td align="center">'.@intval($data_week['ORTHO'][$i]).'</td>';
      $obgyn .= '<td align="center">'.@intval($data_week['OBGYN'][$i]).'</td>';
      $uro .= '<td align="center">'.@intval($data_week['URO'][$i]).'</td>';
      $onco .= '<td align="center">'.@intval($data_week['ONCO'][$i]).'</td>';
      $opthal .= '<td align="center">'.@intval($data_week['OPTHAL'][$i]).'</td>';
      $oplain .= '<td align="center">'.@intval($data_week['OPLAIN'][$i]).'</td>';
      $cath .= '<td align="center">'.@intval($data_week['CATH'][$i]).'</td>';
      $lrrj .= '<td align="center">'.round($data_week['LRRJ'][$i],2).'</td>';
            $lrugd .= '<td align="center">'.round($data_week['LRUGD'][$i],2).'</td>';
            $lrri .= '<td align="center">'.round($data_week['LRRI'][$i],2).'</td>';
            $lrlangsung .= '<td align="center">'.round($data_week['LRLANGSUNG'][$i],2).'</td>';
            $iorj .= '<td align="center">'.round($data_week['IORJ'][$i],2).'</td>';
            $iougd .= '<td align="center">'.round($data_week['IOUGD'][$i],2).'</td>';
            $iori .= '<td align="center">'.round($data_week['IORI'][$i],2).'</td>';
            $iolangsung .= '<td align="center">'.round($data_week['IOLANGSUNG'][$i],2).'</td>';
            $jrrj .= '<td align="center">'.round($data_week['JRRJ'][$i],2).'</td>';
            $jrugd .= '<td align="center">'.round($data_week['JRUGD'][$i],2).'</td>';
            $jrri .= '<td align="center">'.round($data_week['JRRI'][$i],2).'</td>';
            $jrlangsung .= '<td align="center">'.round($data_week['JRLANGSUNG'][$i],2).'</td>';
    }
  }else{
    for ($i=1; $i <= 12 ; $i++) { 

      $pasien_masuk .= '<td align="center">'.@intval($data['PASIEN MASUK'][$i]).'</td>';
      $pasien_keluar .= '<td align="center">'.@intval($data['PASIEN KELUAR'][$i]).'</td>';
      $hari_perawatan .= '<td align="center">'.@intval($data['HARI PERAWATAN'][$i]).'</td>';
      $alos .= '<td align="center">'.((@intval($data['PASIEN KELUAR'][$i])==0)?0:round(($data['HARI PERAWATAN'][$i]/$data['PASIEN KELUAR'][$i]),2)).'</td>';
      $kunj_spe .= '<td align="center">'.@intval($data['KUNJ SPE'][$i]).'</td>';
      $emergency .= '<td align="center">'.@intval($data['EMERGENCY'][$i]).'</td>';
      $general .= '<td align="center">'.@intval($data['GENERAL'][$i]).'</td>';
      $neuro .= '<td align="center">'.@intval($data['NEURO'][$i]).'</td>';
      $ortho .= '<td align="center">'.@intval($data['ORTHO'][$i]).'</td>';
      $obgyn .= '<td align="center">'.@intval($data['OBGYN'][$i]).'</td>';
      $uro .= '<td align="center">'.@intval($data['URO'][$i]).'</td>';
      $onco .= '<td align="center">'.@intval($data['ONCO'][$i]).'</td>';
      $opthal .= '<td align="center">'.@intval($data['OPTHAL'][$i]).'</td>';
      $oplain .= '<td align="center">'.@intval($data['OPLAIN'][$i]).'</td>';
      $cath .= '<td align="center">'.@intval($data['CATH'][$i]).'</td>';
      $lrrj .= '<td align="center">'.round($data['LRRJ'][$i],2).'</td>';
            $lrugd .= '<td align="center">'.round($data['LRUGD'][$i],2).'</td>';
            $lrri .= '<td align="center">'.round($data['LRRI'][$i],2).'</td>';
            $lrlangsung .= '<td align="center">'.round($data['LRLANGSUNG'][$i],2).'</td>';
            $iorj .= '<td align="center">'.round($data['IORJ'][$i],2).'</td>';
            $iougd .= '<td align="center">'.round($data['IOUGD'][$i],2).'</td>';
            $iori .= '<td align="center">'.round($data['IORI'][$i],2).'</td>';
            $iolangsung .= '<td align="center">'.round($data['IOLANGSUNG'][$i],2).'</td>';
            $jrrj .= '<td align="center">'.round($data['JRRJ'][$i],2).'</td>';
            $jrugd .= '<td align="center">'.round($data['JRUGD'][$i],2).'</td>';
            $jrri .= '<td align="center">'.round($data['JRRI'][$i],2).'</td>';
            $jrlangsung .= '<td align="center">'.round($data['JRLANGSUNG'][$i],2).'</td>';

      $tot_pasien_masuk += @intval($data['PASIEN MASUK'][$i]);
      $tot_pasien_keluar += @intval($data['PASIEN KELUAR'][$i]);
      $tot_hari_perawatan = @intval($data['HARI PERAWATAN'][$i]);
      $tot_alos = (@intval($data['PASIEN KELUAR'][$i])==0)?0:round(($data['HARI PERAWATAN'][$i]/$data['PASIEN KELUAR'][$i]),2);
      $tot_emergency += @intval($data['EMERGENCY'][$i]);
      $tot_general += @intval($data['GENERAL'][$i]);
            $tot_neuro += @intval($data['NEURO'][$i]);
            $tot_ortho += @intval($data['ORTHO'][$i]);
            $tot_obgyn += @intval($data['OBGYN'][$i]);
            $tot_uro += @intval($data['URO'][$i]);
            $tot_onco += @intval($data['ONCO'][$i]);
            $tot_opthal += @intval($data['OPTHAL'][$i]);
            $tot_oplain += @intval($data['OPLAIN'][$i]);
            $tot_cath += @intval($data['CATH'][$i]);
            $tot_lrrj += round($data['LRRJ'][$i],2);
            $tot_lrugd += round($data['LRUGD'][$i],2);
            $tot_lrri += round($data['LRRI'][$i],2);
            $tot_lrlangsung += round($data['LRLANGSUNG'][$i],2);
            $tot_iorj += round($data['IORJ'][$i],2);
            $tot_iougd += round($data['IOUGD'][$i],2);
            $tot_iori += round($data['IORI'][$i],2);
            $tot_iolangsung += round($data['IOLANGSUNG'][$i],2);
            $tot_jrrj += round($data['JRRJ'][$i],2);
            $tot_jrugd += round($data['JRUGD'][$i],2);
            $tot_jrri += round($data['JRRI'][$i],2);
            $tot_jrlangsung += round($data['JRLANGSUNG'][$i],2);
    }
  }

  $pasien_masuk .= '<td align="center"><b>'.@intval($tot_pasien_masuk).'</b></td>';
  $pasien_keluar .= '<td align="center"><b>'.@intval($tot_pasien_keluar).'</b></td>';
  $hari_perawatan .= '<td align="center"><b>'.@intval($tot_hari_perawatan).'</b></td>';
  $alos .= '<td align="center"><b>'.round($tot_alos,2).'</b></td>';
  $emergency .= '<td align="center"><b>'.@intval($tot_emergency).'</b></td>';
  $kunj_spe .= '<td align="center"><b>'.@intval($tot_kunj_spe).'</b></td>';
  $general .= '<td align="center"><b>'.@intval($tot_general).'</b></td>';
  $neuro .= '<td align="center"><b>'.@intval($tot_neuro).'</b></td>';
  $ortho .= '<td align="center"><b>'.@intval($tot_ortho).'</b></td>';
  $obgyn .= '<td align="center"><b>'.@intval($tot_obgyn).'</b></td>';
  $uro .= '<td align="center"><b>'.@intval($tot_uro).'</b></td>';
  $onco .= '<td align="center"><b>'.@intval($tot_onco).'</b></td>';
  $opthal .= '<td align="center"><b>'.@intval($tot_opthal).'</b></td>';
  $oplain .= '<td align="center"><b>'.@intval($tot_oplain).'</b></td>';
  $cath .= '<td align="center"><b>'.@intval($tot_cath).'</b></td>';
  $lrrj .= '<td align="center"><b>'.round($tot_lrrj,2).'</b></td>';
    $lrugd .= '<td align="center"><b>'.round($tot_lrugd,2).'</b></td>';
    $lrri .= '<td align="center"><b>'.round($tot_lrri,2).'</b></td>';
    $lrlangsung .= '<td align="center"><b>'.round($tot_lrlangsung,2).'</b></td>';
    $iorj .= '<td align="center"><b>'.round($tot_iorj,2).'</b></td>';
    $iougd .= '<td align="center"><b>'.round($tot_iougd,2).'</b></td>';
    $iori .= '<td align="center"><b>'.round($tot_iori,2).'</b></td>';
    $iolangsung .= '<td align="center"><b>'.round($tot_iolangsung,2).'</b></td>';
    $jrrj .= '<td align="center"><b>'.round($tot_jrrj,2).'</b></td>';
    $jrugd .= '<td align="center"><b>'.round($tot_jrugd,2).'</b></td>';
    $jrri .= '<td align="center"><b>'.round($tot_jrri,2).'</b></td>';
    $jrlangsung .= '<td align="center"><b>'.round($tot_jrlangsung,2).'</b></td>';

  $tpl->assign(array(
    'VPASIEN_MASUK'       => $pasien_masuk,
    'VPASIEN_KELUAR'      => $pasien_keluar,
    'VHARI_PERAWATAN'     => $hari_perawatan,
    'VALOS'           => $alos,
    'VKUNJ_POLI_SPEC'     => $kunj_spe,
    'VEMERGENCY'        => $emergency,
    'VGENERAL'          => $general,
    'VNEURO'          => $neuro,
    'VORTO'           => $ortho,
    'VOBGYN'          => $obgyn,
    'VURO'            => $uro,
    'VOPTHAL'         => $opthal,
    'VOPEN'           => '',
    'VONCO'           => $onco,
    'VLAIN'           => $oplain,
    'VCATH'           => $cath,
    'VPCI'            => '',
    'VLRRJ'           => $lrrj,
    'VLRUGD'          => $lrugd,
    'VLRRI'           => $lrri,
    'VLRLANGSUNG'       => $lrlangsung,
    'VIORJ'           => $iorj,
    'VIOUGD'          => $iougd,
    'VIORI'           => $iori,
    'VIOLANGSUNG'       => $iolangsung,
    'VJRRJ'           => $jrrj,
    'VJRUGD'          => $jrugd,
    'VJRRI'           => $jrri,
    'VJRLANGSUNG'       => $jrlangsung,
  ));
  
    
    $tpl->Assign(array(
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'chk_daily' => ($type=='Daily')?'selected="selected"':'',
      'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
      'DATE'    => $monthnamelong[$m]."-".date('y'),
      'VDATE1'  => $th1,
      'VDATE2'  => $type=='Daily'?$th2:'',
      'VCOLS1'  => $cols1,
      'VCOLS2'  => $cols2,
      'TXT'   => $txt,
      // 'VDISMON'  => $type=='Daily'?'':'none',
      'VISI'    => $isi_new,
    ));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_rekap_verifikasi_pasien($base) /*{{{*/
	{
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_print == 't') {
			$tpl = $base->_get_tpl('report_verifikasi_pasien_prn.html');
			if ($is_excel == 't') {
				$this->no_format_money =true;
				
				$tpl->defineDynamicBlock('print');
				$tpl->assign('print','');
				
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=report_verifikasi_pasien'.$row.'.xls');
			
				$filename 	= $base->kcfg['basedir']."/images/style.css";
				$fd 		= fopen ($filename, "r");
				$css 		= fread ($fd, filesize ($filename));
				fclose ($fd);
				$tpl->assign('STYLE.CSS'	, $css);
			}
		} else {
			$tpl = $base->_get_tpl('report_verifikasi_pasien.html');
		}
		$tpl->defineDynamicBlock('row');
		
		$start      	= $this->get_var('tgl1',date('d-m-Y'));		
		$end        	= $this->get_var('tgl2',date('d-m-Y'));	
		$tdkname      = $this->get_var('tdkname');	
		$did      		= $this->get_var('did');
		$norm	        = trim($this->get_var('norm'));
		$noreg	      = trim($this->get_var('noreg'));	
		$nama_pasien	= $this->get_var('nama_pasien');	
		$jenis	      = $this->get_var('jenis');
		$statusbill	  = $this->get_var('statusbill');
		$ptiid	  = $this->get_var('ptiid');
		$place = $this->get_var('place');
		$startX = $dp->iddate2isodate($start);
		$endX 	= $dp->iddate2isodate($end);
		$pid		= str_replace("-","",$norm);
		$hcid = $this->get_var('hcid');
		$act = $this->get_var('act');
		
		if($act=='yes'){
			if($jenis=='t'){
				$chek1  = 'selected';
				$chek2  = '';

				$disp_ri = '';
				$disp_rj = 'none';
				$title = 'Rawat Inap';
			}elseif($jenis=='f'){
				$chek1  = '';
				$chek2  = 'selected';

				$disp_ri = 'none';
				$disp_rj = '';
				$title = 'Rawat Jalan';
			}

			if($statusbill=='t'){
				$chek3  = 'selected';
				$chek4  = '';
				$statusbillsearch       = "IS NOT NULL";
			}elseif($statusbill=='f'){
				$chek3  = '';
				$chek4  = 'selected';
				$statusbillsearch       = "IS NULL";
			}	

			if ($did == 54)
				$did = 5;
			
			$addsql  = "";
			// $add_sql2 ="AND date(a.input_date) BETWEEN date('".$startX."') AND date('".$endX."')";
			if($pid!='') $addsql         .= " AND b.pid='".$pid."'";
			if($noreg!='') $addsql        .= " b.no_reg='".$noreg."'";
			if($nama_pasien!='') $addsql  .= " AND upper(c.name_real) like upper('%".$nama_pasien."%') OR  upper(b.nama_bebas) like upper('%".$nama_pasien."%')  ";
			if($jenis!='') $addsql  .= " AND COALESCE(b.is_inpatient,'f')='".$jenis."'";
			if($statusbill!='') $addsql  .= " AND a.bpid ".$statusbillsearch."";
			if($tdkname!='') $addsql  .= " AND e.tdkname ILIKE '%$tdkname%' ";
			if($did!='') $addsql  .= " AND b.current_dept_nr = $did ";
			if($ptiid!='') $addsql  .= " AND d.ptiid = $ptiid ";
			#if($place!='') $addsql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$place."'";
			// if($place!='') $addsql .= " AND (SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$place."'";
			if($place!='') $addsql .= " AND (SELECT room_prefix FROM vhotel_allbed WHERE hbid = b.current_bed_nr) = '".$place."'";

			if($hcid!='')
				$addsql .= " AND  (CASE WHEN b.is_inpatient = 't' THEN
				      				(SELECT hcid FROM hotel_class WHERE hcid = (SELECT hcid FROM vhotel_allbed WHERE hbid = b.current_bed_nr))
				      			ELSE
				      				0
				      			END) = ".$hcid;

			if($this->get_var('versi10')!= '')
			{
				$addsql .= "AND d.jumlah > 2";
				// $add_sql2 = '';
			}

			if($this->get_var('is_lain')=='t')
                        {
                                $addsql .= "AND a.bphid=17 and a.bill_id=0";
                                // $add_sql2 = '';
                        }

			# TOTAL JUMLAH TINDAKAN PASIEN
			$totals = $base->dbGetone("SELECT count(*)
						FROM bill_patient_row a 
								LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (b.pid = c.pid)
								LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid)
								LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
						WHERE
								
								$addsql
								$add_sql2
								");

			$tpl->assign('VJML_POL',$totals);

			# END TOTAL JUMLAH TINDAKAN PASIEN
			
			$sql = "SELECT a.input_date as tgl_input,b.no_reg,b.pid,a.description as tdkname,d.name_real as dokter,
									(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as namapasien,a.bprid,
									a.numcount as jml,a.amount+a.potongan as harga,a.discount,(a.cost_dr+a.sales_rs) as total,(a.cost_dr+a.sales_rs+a.discount) as total_sblm,
									(COALESCE(a.cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) as cost_dr,(a.sales_rs-a.cost_jp-a.cost_other-a.sales_bahp) as sales_rs,a.cost_jp,a.cost_other,a.sales_bahp,
									(CASE WHEN a.bpid IS NULL THEN 'Not Billed' ELSE 'Billed' END) as status,a.bpid,e.is_verif,e.verif_by,e.verif_time,f.name_formal as department,g.name_real as dpjp,(CASE WHEN a.bphid=17 and bill_id=0 THEN 't' ELSE 'f' END) as is_lain,a.doctor_id,a.regpid,h.ifirm_name as penjamin,(CASE WHEN COALESCE(a.cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0) < cost_dr THEN (cost_dr - (COALESCE(a.cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))) ELSE (COALESCE(a.cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))  - cost_dr END) as selisih_dr,COALESCE(a.cost_dr,0) as cost_dr_ori,fn_bpjs_total_inacbg(b.regpid,COALESCE(a.bpid,0)) as inacbg,b.ifirm_id,a.bphid
							FROM bill_patient_row a 
									LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
									LEFT JOIN person c ON (b.pid = c.pid)
									LEFT JOIN person d ON (a.doctor_id = d.pid)
									LEFT JOIN bill_patient e ON (a.bpid=e.bpid)					
									LEFT JOIN department f ON (b.current_dept_nr=f.did)
									LEFT JOIN person g ON (b.doctor_id = g.pid)
									LEFT JOIN insurance_firm h ON (b.ifirm_id=h.ifirm_id)
									LEFT JOIN (
										SELECT i.inacbg,j.regpid 
										FROM monitoring_biaya i 
										JOIN regpatient j ON (i.regpid = j.regpid)
										WHERE j.no_reg='".$noreg."' 
										ORDER BY mbid DESC LIMIT 1
									) k ON (b.regpid=k.regpid)
							WHERE
									
									$addsql
									$add_sql2
									
							ORDER BY bphid,input_date ASC,no_reg ASC";
							
			if ($is_print == 't') 
			{
				$rs = $base->dbQuery($sql);
				
				$i = 1;
			}else{
				$p = new TeraNavbar($base,'row');
				$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
				$max_row = 250;
				$max_page = 20;
				$rs = $p->Execute($sql,$max_row,$max_page);
		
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
				
				$i = 1+($this->get_var('row')*$max_row);
			}
			
			if($rs->EOF){
				$tpl->assign('row',"<tr align='center'><td colspan='14' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
			} else {
				$bpid = $btn_verif = "";
				while(!$rs->EOF) {
					// echo $bpid.'<br>';
					/*if($bpid!=$rs->fields['bpid']){
						if($rs->fields['is_verif']!='t'){
							$btn_verif ='<input type="button" class="btn btn-small btn-primary" name="verif" id="verif" value="Verif" onclick="verif_bill('.$rs->fields['bpid'].');"/>';
						}else{
							$btn_verif ='Verif By : '.$this->_get_patient_name($base,$rs->fields['verif_by']).'<p1 style="color:red"> ['.$dp->dbtstamp2stringlong($rs->fields['verif_time']).']</p1>';
						}
					}else{
						if($rs->fields['is_verif']!='t'){
							$btn_verif ="";
						}else{
							$btn_verif ='Verif By : '.$this->_get_patient_name($base,$rs->fields['verif_by']).'<p1 style="color:red"> ['.$dp->dbtstamp2stringlong($rs->fields['verif_time']).']</p1>';	
						}
					}*/

					if($rs->fields['is_lain']=='t'){
						$tdk_lain = "<br><b style='color:#2c0aa4'><i><a href='#' onclick=\"NewWindow('print.php?mod=kasir_list_transaksi_print&cmd=popup_edit_misc&bprid=".$rs->fields['bprid']."&keuangan=t','morbiditas','600','340','yes');\">[ Biaya Lain-lain ]</a></i></b>";
					}else{
						$tdk_lain = '';
					}

					if($rs->fields['cost_dr_ori']>0){
						// if($rs->fields['is_verif']=='t'){
						// 	$rs->fields['cost_dr'] = $this->format_money($base,$rs->fields['cost_dr']);
						// }else{
						if($rs->fields['ifirm_id']==1000 && ($rs->fields['bphid'] == 10 ||  $rs->fields['bphid'] == 11) ){
							$persen = round(($rs->fields['cost_dr'] / $rs->fields['inacbg'] ) * 100,2).'%';	
						}else{
							$persen = round(($rs->fields['cost_dr'] / $rs->fields['total_sblm'] ) * 100,2).'%';
						}
							$rs->fields['cost_dr'] = " <a href='#' onclick=\"NewWindow('?mod=keuangan_dpay_popup&cmd=popup_edit_doctor&from=verif&regpid=".$rs->fields['regpid']."&bpid=".$rs->fields['bpid']."&doctor_id=".$rs->fields['doctor_id']."&pid=".$rs->fields['pid']."&bprid=".$rs->fields['bprid']."','morbiditas','1500','500','yes');\">".$this->format_money($base,$rs->fields['cost_dr'])."</a>";
						// }
					}else{
					  $persen = 0;
						$rs->fields['cost_dr'] = $this->format_money($base,$rs->fields['cost_dr']);
					}

					if($rs->fields['is_verif']!='t'){
						$btn_verif ='<input type="button" class="btn btn-small btn-primary" name="verif" id="verif" value="Verif" onclick="verif_bill('.$rs->fields['regpid'].');"/>';
					}else{
						$btn_verif ='Verif By : '.$this->_get_patient_name($base,$rs->fields['verif_by']).'<p1 style="color:red"> ['.$dp->dbtstamp2stringlong($rs->fields['verif_time']).']</p1>';
					}


					if($rs->fields['bpid']==''){
						$btn_verif ='<b>Belum Proses Billing</b>';
					}

					$tpl->assignDynamic('row', array(
						'NO'			    => $i++,
						'Vnoreg'   	  => $this->get_admit_key($rs->fields['no_reg']),
						'VRM'   	    => $this->get_medical_record_id($rs->fields['pid']),
						'VPASIEN'     => $rs->fields['namapasien'],
						'VTDKNAME'    => $rs->fields['tdkname'].$tdk_lain,
						'VJML'        => intval($rs->fields['jml']),
						'VSTATUS'     => $rs->fields['status'],
						'VHARGA'      => $this->format_money($base,$rs->fields['harga']),
					  'VPERSEN_DR'	=> $persen,
						'VDR'      		=> $rs->fields['cost_dr'],
						'VRS'      => $this->format_money($base,$rs->fields['sales_rs']),
						'VJP'      => $this->format_money($base,$rs->fields['cost_jp']),
						'VBAHP'      => $this->format_money($base,$rs->fields['sales_bahp']),
						'VOTHER'      => $this->format_money($base,$rs->fields['cost_other']),
						'VTOT_SBLM'      => $this->format_money($base,$rs->fields['total_sblm']),
						'VDISCOUNT'      => $this->format_money($base,$rs->fields['discount']),
						'VTOTAL'      => $this->format_money($base,$rs->fields['total']),
						'VSELISIH'		=> $this->format_money($base,$rs->fields['selisih_dr']),
						// 'VTGLINPUT'   => substr($dp->dbtstamp2stringlong($rs->fields['tgl_input']),0,-3),
						'VTGLINPUT'   => $dp->dbtstamp2stringlong($rs->fields['tgl_input']),
						'VDOKTER'   => $rs->fields['dokter'],
						'BTN_VERIF'	=> $btn_verif,
						'VDEPT'		=> $rs->fields['department'].' <br> <b><i>'.$rs->fields['dpjp'].'</i></b>',
						'VINACBG'	=> $this->format_money($base,$rs->fields['inacbg']),
					));
					$tpl->parseConcatDynamic('row');
					$total_sebelum += $rs->fields['total_sblm'];
					$total_inacbg = $rs->fields['inacbg'];
					$total_discount += $rs->fields['discount'];
					$total += $rs->fields['total'];
					$bpid = $rs->fields['bpid'];
					$no_reg = $this->get_admit_key($rs->fields['no_reg']).' / '.$this->get_medical_record_id($rs->fields['pid']);
					$nama = $rs->fields['namapasien'];
					$nama_dokter = $rs->fields['dpjp'];			
					$penjamin = $rs->fields['penjamin'];
					$no_bill = $this->get_bill_number($base,$rs->fields['bpid']);
					$rs->moveNext();
				}
			}
		}else{
			$tpl->assign('row',"<tr align='center'><td colspan='14' bgcolor=\"#EEEEEE\"> Klik Tombol Cari Terlebih Dahulu </td></tr>");
			$tpl->assign('PREVNEXT','');
			$tpl->assign('VJML_POL','');
		}

		$did = $this->get_var('did');

		$addSQLDID = "";
        if ($jenis == 't')
            $addSQLDID = "AND c.did = 54";
        elseif ($jenis == 'f')
            $addSQLDID = "AND c.did != 54";
		
		//B: department combo ===========
		$sqd = "SELECT c.name_short,c.did 
						FROM poly_tdk_list a
							INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
							INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
							INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
						WHERE c.is_del <> 't' $addSQLDID
						GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
		$rd  = $base->dbquery($sqd);
		$cb_dept = $rd->getMenu2('did',$did,true,0,0,"class=\"textbox\" id=\"did\" onchange=\"changeTreat();\"");
		//E: department combo ===========

		$addSQLTREAT = "";
        if ($did)
        	$addSQLTREAT = "AND c.did = ".$did;
		
		//B: tdkname combo ===========
		$sql_tdk = "SELECT a.tdkname, a.ptiid 
						FROM poly_tdk_list a
							INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
							INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
							INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
						WHERE c.is_del <> 't' $addSQLTREAT
						GROUP BY a.tdkname, a.ptiid
						ORDER BY a.tdkname ASC";
		$rs_tdk  = $base->dbquery($sql_tdk);
		$cb_tdk = $rs_tdk->getMenu2('ptiid',$ptiid,true,0,0,"class=\"textbox\" id=\"ptiid\" ");
		//E: tdkname combo ===========
		
		$arr_sid = explode("=",MYSID);
		

			// $sqldp = "SELECT a.class_name, a.hcid
   //   			FROM ((SELECT class_name, hcid FROM hotel_class WHERE hcid <> 0 AND is_aktif IS TRUE)) AS a
   //   			ORDER BY a.hcid";
		$sqldp = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
     	$rsdp = $base->dbQuery($sqldp);

     	$addhcid = '';
     	if ($place)
     		$addhcid = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$place')";
		
		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_aktif = 't' $addhcid ORDER BY hcid";
     	$rsc = $base->dbQuery($sqlc);

		$tpl->assign(array(
			'VNOREG'	=> $no_reg,
			'VNAMA'		=> $nama,
			'VNAMA_DOK'	=> $nama_dokter,
			'VPENJAMIN'	=> $penjamin !='' ? $penjamin : 'UMUM',
			'VNO_BILL'	=> $bpid !='' ? $no_bill.' - '.$btn_verif : $btn_verif,
			'VMOD'				=> $this->get_var('mod'),
			'TITLE'				=> $base->getLang('Verifikasi Billing Pasien [Hutang Dokter]').$title,
			'SID'					=> MYSID,
			'SID_K'				=> $arr_sid[0],
			'SID_V'				=> $arr_sid[1],
			
			'TGL1' 				=> $start,
			'TGL2' 				=> $end,
			'JENIS'    		=> $jenis,
			'STBILL'    	=> $statusbill,
			'NORM'    		=> $norm,
			'NOREG'    		=> $noreg,
			'NAMAPASIEN'  => $nama_pasien,
			'TDKNAME'  		=> $tdkname,
			'VDEPT'				=> $cb_dept,
			'VTDK'				=> $cb_tdk,
			'CHECK1'    	=> $chek1,
			'CHECK2'    	=> $chek2,
			'CHECK3'    	=> $chek3,
			'CHECK4'    	=> $chek4,
			
			'URL_XLS'			=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			 'CB_PLACE'  => $rsdp->getMenu2('place', $place, true, false, 0, 'classs="textbox" id="dead_place" onchange="changeClass();"'),
			'CB_CLASS'=> $rsc->getMenu2('hcid',$hcid,true,false,0," class='textboxt'"),
			'VCHECKED'		=> ($this->get_var('versi10') != '') ? 'checked' : '',
			'VCHK_LAIN'              => ($this->get_var('is_lain') =='t') ? 'checked' : '',
			 'VDISP_RI'		=> $disp_ri,
			 'VDISP_RJ'		=> $disp_rj,
			 'VTOTAL_SEBELUM' => $this->format_money($base,$total_sebelum),
			 'VTOTAL_DISKON'  => $this->format_money($base,$total_discount),
			 'VTOTAL_ALL'  => $this->format_money($base,$total),
			 'VTOTAL_INACBG'  => $this->format_money($base,$total_inacbg),
			 'VERIF'	=> $btn_verif,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_verif_billing($base){
		$regpid = $this->get_var('regpid');

		$ok 	=	$base->dbQuery("UPDATE bill_patient SET is_verif='t',verif_by='".$this->S['userdata']->pid."',verif_time='now()' where regpid=".$regpid);

		if($ok){
			die("<script>alert('Verifikasi Berhasil !');window.opener.location.reload();window.close();</script>");
		}else{
			die("<script>alert('Verifikasi Gagal !');history.back(-1);</script>");
		}
	}

	function sub_laporan_merge_bill($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $is_print = $this->get_var('is_print');
    $is_excel = $this->get_var('is_excel');

    if ($is_print == 't') {
      $tpl = $base->_get_tpl('laporan_merge_bill_prn.html');
      if ($is_excel == 't') {
        $this->no_format_money =true;

        $tpl->defineDynamicBlock('print');
        $tpl->assign('print','');

        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=laporan_merge_bill'.$row.'.xls');

        $filename   = $base->kcfg['basedir']."/images/style.css";
        $fd     = fopen ($filename, "r");
        $css    = fread ($fd, filesize ($filename));
        fclose ($fd);
        $tpl->assign('STYLE.CSS'  , $css);
				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign(array(
					'XLSHIDE' => '',
					'XLSHIDE_2' => '',
				));
      }
    } else {
      $tpl = $base->_get_tpl('laporan_merge_bill.html');
    }
    $tpl->defineDynamicBlock('row');

    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
      'header_print' => ($is_excel != 't') ? $header_print : '',
      'header_excel' => ($is_excel == 't') ? $header_excel : ''
    ));

		$this->info_rs($base, $tpl);

    $start        = $this->get_var('tgl1',date('d-m-Y'));
    $end          = $this->get_var('tgl2',date('d-m-Y'));
    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] START
    // nilai-nilai ini di-interpolasi langsung ke query, wajib lewat safe_sql 'txt'
    $norm         = trim($this->get_var('norm','','txt'));
    $noreg        = trim($this->get_var('noreg','','txt'));
    $nama_pasien  = $this->get_var('nama_pasien','','txt');
    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] END
    $startX = $dp->iddate2isodate($start);
    $endX   = $dp->iddate2isodate($end);
    $pid    = str_replace("-","",$norm);

    $addsql  = "";
    if($pid!='') $addsql         .= " AND (a.pid='".$pid."' OR c.pid='".$pid."')";
    if($noreg!='') $addsql        .= " AND (a.no_reg='".$noreg."' OR c.no_reg='".$noreg."')";
    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] START
    // join person aa/cc sebelumnya di-comment sehingga filter ini selalu error 'missing FROM-clause
    // entry for table aa'. selain itu OR terakhir berada DI LUAR kurung, membatalkan filter tanggal.
    if($nama_pasien!='') $addsql  .= " AND ( upper(aa.name_real) like upper('%".$nama_pasien."%') OR upper(a.nama_bebas) like upper('%".$nama_pasien."%') OR upper(cc.name_real) like upper('%".$nama_pasien."%') OR upper(c.nama_bebas) like upper('%".$nama_pasien."%') )";
    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] END

    # END TOTAL JUMLAH TINDAKAN PASIEN

    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] START
    // sumber baris: riwayat merge (bill_patient_row_merge) supaya rantai merge >1x tidak terpotong,
    // di-UNION dengan from_regpid untuk item lama yang belum punya riwayat (mis. sudah ter-bill).
    // satu baris = satu mata rantai merge (registrasi asal -> registrasi tujuan). registrasi tujuan
    // tidak dibuatkan baris sendiri, cukup tampil di kolom TujuanMerge dan Tujuan Merge Akhir.
    $sql = "SELECT l.create_time AS time_merge , c.pid as rm_lama , c.no_reg as noreg_lama , c.reg_date as regdate_lama , a.pid as rm_baru , a.no_reg as noreg_baru , a.reg_date as regdate_baru
									, ab.name_formal AS dept_baru, cb.name_formal AS dept_lama, fb.name_formal AS dept_akhir
                FROM (
                      SELECT m.bprid, m.regpid_asal, m.regpid_tujuan, m.create_time
                      FROM bill_patient_row_merge m
                      UNION ALL
                      SELECT b2.bprid, b2.from_regpid, b2.regpid, b2.time_merge
                      FROM bill_patient_row b2
                      WHERE b2.from_regpid IS NOT NULL
                        AND NOT EXISTS (SELECT 1 FROM bill_patient_row_merge m2 WHERE m2.bprid = b2.bprid)
                     ) l
                  JOIN bill_patient_row b ON b.bprid = l.bprid
                  JOIN regpatient c ON c.regpid = l.regpid_asal
                  JOIN regpatient a ON a.regpid = l.regpid_tujuan
                  JOIN regpatient f ON f.regpid = b.regpid
                  LEFT JOIN person aa ON (aa.pid = a.pid)
                  LEFT JOIN person cc ON (cc.pid = c.pid)
									LEFT JOIN department ab ON a.current_dept_nr = ab.did
									LEFT JOIN department cb ON c.current_dept_nr = cb.did
									LEFT JOIN department fb ON f.current_dept_nr = fb.did
                where date(c.reg_date) BETWEEN date('".$startX."') AND date('".$endX."') $addsql
                GROUP BY l.create_time , c.pid , c.no_reg , c.reg_date , a.pid , a.no_reg , a.reg_date, ab.name_formal, cb.name_formal, fb.name_formal
                ORDER BY c.pid, l.create_time, c.no_reg
                ";
    // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] END

    if ($is_print == 't')
    {
      $rs = $base->dbQuery($sql);

      $i = 1;
    }else{
      $p = new TeraNavbar($base,'row');
      // $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      $max_row = 25;
      $max_page = 20;
      $rs = $p->Execute($sql,$max_row,$max_page);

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

      $i = 1+($this->get_var('row')*$max_row);
    }

    if($rs->EOF){
      // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] START
      // colspan disesuaikan jumlah kolom sebenarnya (sebelumnya 9, padahal 10) + kolom Tujuan Merge Akhir
      $tpl->assign('row',"<tr align='center'><td colspan='11' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
      // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] END
    } else {
      while(!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'       => $i++,
          'VTGL_MERGE'      => ($rs->fields['time_merge'] != '') ? date('d-m-Y H:i' , strtotime($rs->fields['time_merge'])) : '',
          'VRM_LAMA'      => $this->get_medical_record_id($rs->fields['rm_lama']),
          'VNOREG_LAMA'     => $rs->fields['noreg_lama'],
          'VTGLREG_LAMA'    => date('d-m-Y H:i' , strtotime($rs->fields['regdate_lama'])),
          'VRM_BARU'        => $this->get_medical_record_id($rs->fields['rm_baru']),
          'VNOREG_BARU'     => $rs->fields['noreg_baru'],
          'VTGLREG_BARU'    => date('d-m-Y H:i' , strtotime($rs->fields['regdate_baru'])),
          'VDEPT_BARU'     => $rs->fields['dept_baru'],
          'VDEPT_LAMA'     => $rs->fields['dept_lama'],
          // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] START
          'VDEPT_AKHIR'    => $rs->fields['dept_akhir'],
          // FT-246572-TC104135-Ticket_Keuangan_-_penyesuaian_pada_laporan_pajak_dan_penyesuaian_transaksi_jika_ada_regis_merge_lebih_dari_2_kali[AI] END

        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
      'TGL1'        => $start,
      'TGL2'        => $end,
      'VMOD'        => $this->get_var('mod'),
      'TITLE'       => $base->getLang('Laporan Merge Bill'),
      'PERIODE' => 'Periode: '.date('d F Y', strtotime($start)).' - '.date('d F Y', strtotime($end)),
      'SID'         => MYSID,
      'NORM'        => $norm,
      'NOREG'       => $noreg,
      'NAMAPASIEN'  => $nama_pasien,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

	function sub_rekap_tindakan_pasien_bpjs($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_print == 't') {
			$tpl = $base->_get_tpl('report_tindakan_pasien_bpjs_prn.html');

			if ($is_excel == 't') {
				$this->no_format_money =true;
				
				$tpl->defineDynamicBlock('print');
				$tpl->assign('print','');

				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=report_tindakan_pasien_bpjs'.$row.'.xls');
			
				$filename 	= $base->kcfg['basedir']."/images/style.css";
				$fd 		= fopen ($filename, "r");
				$css 		= fread ($fd, filesize ($filename));
				fclose ($fd);
				$tpl->assign('STYLE.CSS'	, $css);
			}
		} else {
			$tpl = $base->_get_tpl('report_tindakan_pasien_bpjs.html');
		}

		$tpl->defineDynamicBlock('row');
		
		$start      	= $this->get_var('tgl1',date('d-m-Y'));		
		$end        	= $this->get_var('tgl2',date('d-m-Y'));	
		$tdkname      = $this->get_var('tdkname');	
		$did      		= $this->get_var('did');
		$norm	        = trim($this->get_var('norm'));
		$noreg	      = trim($this->get_var('noreg'));	
		$nama_pasien	= $this->get_var('nama_pasien');	
		$jenis	      = $this->get_var('jenis');
		$statusbill	  = $this->get_var('statusbill');
		$ptiid	  = $this->get_var('ptiid');
		$place = $this->get_var('place');
		$startX = $dp->iddate2isodate($start);
		$endX 	= $dp->iddate2isodate($end);
		$pid		= str_replace("-","",$norm);
		$ifirm_id = $this->get_var('ifirm_id');
		$bphid = $this->get_var('bphid');

		if($statusbill=='t'){
			$chek3  = 'selected';
			$chek4  = '';
			$statusbillsearch = "IS NOT NULL";
		}elseif($statusbill=='f'){
			$chek3  = '';
			$chek4  = 'selected';
			$statusbillsearch = "IS NULL";
		}	
		
		$addsql  = "";
		$add_sql2 ="AND date(a.input_date) BETWEEN date('".$startX."') AND date('".$endX."')";
		if($pid!='')
			$addsql .= " AND b.pid='".$pid."'";

		if($noreg!='')
			$addsql .= " AND b.no_reg='".$noreg."'";

		if($nama_pasien!='')
			$addsql .= " AND upper(c.name_real) like upper('%".$nama_pasien."%') OR  upper(b.nama_bebas) like upper('%".$nama_pasien."%')  ";

		if($jenis!='')
			$addsql  .= " AND COALESCE(b.is_inpatient,'f')='".$jenis."'";

		if($statusbill!='')
			$addsql  .= " AND a.bpid ".$statusbillsearch."";

		if($tdkname!='')
			$addsql  .= " AND LOWER(a.description) LIKE LOWER('%$tdkname%') ";

		if($did!='')
			$addsql  .= " AND b.current_dept_nr = $did ";

		if($ptiid!='')
			$addsql  .= " AND d.ptiid = $ptiid ";

		if ($bphid)
			$addsql .= " AND a.bphid = ".$bphid;

		if($ifirm_id != '') $addsql .= " AND b.ifirm_id = {$ifirm_id}";

		# TOTAL JUMLAH TINDAKAN PASIEN

			$totals = $base->dbGetone("SELECT count(*)
				FROM bill_patient_row a 
				LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
				LEFT JOIN person c ON (b.pid = c.pid)
				LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid)
				LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
				LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
				LEFT JOIN bill_patient_header g ON (a.bphid = g.bphid)
				JOIN bill_patient h ON (a.bpid = h.bpid)
				WHERE 1=1
					AND a.bphid NOT IN (16,40,6,7,1,8,17)
					AND f.ifirm_name ILIKE '%BPJS%'
					AND a.description ILIKE ANY(SELECT param FROM mst_report_tdk_bpjs)
				$addsql
				$add_sql2
			");

		$tpl->assign('VJML_POL',$totals);

		# END TOTAL JUMLAH TINDAKAN PASIEN

		$sql = "SELECT DATE(h.bill_date) as tgl_bill,a.input_date as tgl_input,b.no_reg,b.pid,a.description as tdkname,
				(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as namapasien, a.numcount as jml,
				COALESCE(a.amount,0)+COALESCE(a.potongan,0) as harga, COALESCE(a.amount,0)+COALESCE(a.potongan,0)+COALESCE(discount,0) as harga_awal,
				COALESCE(a.discount,0) as diskon, (CASE WHEN a.bpid IS NULL THEN 'Not Billed' ELSE 'Billed' END) as status,
				COALESCE(f.ifirm_name,'PRIBADI') as penjamin, g.hdrname, b.no_sep, i.name_real AS nama_dokter,
				(SELECT SUM(xx.amount+xx.potongan) FROM bill_patient_row xx WHERE xx.regpid = b.regpid) as total_billing
			FROM bill_patient_row a 
			LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
			LEFT JOIN person c ON (b.pid = c.pid)
			LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid)
			LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
			INNER JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
			LEFT JOIN bill_patient_header g ON (a.bphid = g.bphid)
			JOIN bill_patient h ON (a.bpid = h.bpid)
			LEFT JOIN person i ON (b.doctor_id = i.pid)
			WHERE 1=1
				AND a.bphid NOT IN(16,40,6,7,1,8,17)
				AND f.ifirm_name ILIKE '%BPJS%'
				AND a.description ILIKE ANY(SELECT param FROM mst_report_tdk_bpjs)
			$addsql
			$add_sql2
			ORDER BY input_date,no_reg ASC";
						
		if ($is_print == 't') 
		{
			$rs = $base->dbQuery($sql);
			
			$i = 1;
		}else{
			$p = new TeraNavbar($base,'row');
			// $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$max_row = 25;
			$max_page = 20;
			$rs = $p->Execute($sql,$max_row,$max_page);
	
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
			
			$i = 1+($this->get_var('row')*$max_row);
		}
		
		if($rs->EOF){
			$tpl->assign('row',"<tr align='center'><td colspan=\"99\" bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
		} else {
			while(!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'NO'			    => $i++,
					'VNOREG'   	  => $this->get_admit_key($rs->fields['no_reg']),
					'VRM'   	    => $this->get_medical_record_id($rs->fields['pid']),
					'VPASIEN'     => $rs->fields['namapasien'],
					'VTDKNAME'    => $rs->fields['tdkname'],
					'VPENJAMIN'   => $rs->fields['penjamin'],
					'VJML'        => intval($rs->fields['jml']),
					'VSTATUS'     => $rs->fields['status'],
					'VHARGA'      => $this->format_money($base,$rs->fields['harga']),
					'VHARGA_AWAL' => $this->format_money($base,$rs->fields['harga_awal']),
					'VDISKON'     => $this->format_money($base,$rs->fields['diskon']),
					'VTGLINPUT'   => $dp->dbtstamp2stringlong($rs->fields['tgl_input']),
					'VTGLBILL'    => $dp->dbtstamp2string($rs->fields['tgl_bill']),
					'VHDRNAME'    => $rs->fields['hdrname'],
					'VSEP'				=> $rs->fields['no_sep'],
					'VTOTAL_BILL'	=> $this->format_money($base,$rs->fields['total_billing']),
					'VDPJP'				=> $rs->fields['nama_dokter'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$did = $this->get_var('did');
		
		//B: department combo ===========
		$sqd = "SELECT c.name_short,c.did 
			FROM poly_tdk_list a
			INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
			INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
			INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
			WHERE c.is_del <> 't'
			GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
		$rd  = $base->dbquery($sqd);
		$cb_dept = $rd->getMenu2('did', $did, true, 0, 0, "class=\"textbox\" id=\"did\" onchange=\"changeTreat();\"");
		//E: department combo ===========

		$addSQLTREAT = "";
		if ($did)
			$addSQLTREAT = "AND c.did = ".$did;

		//B: tdkname combo ===========
		$sql_tdk = "SELECT DISTINCT a.tdkname, a.ptiid 
			FROM poly_tdk_list a
			INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
			INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
			INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
			WHERE c.is_del <> 't' $addSQLTREAT
			ORDER BY a.tdkname ASC";
		$rs_tdk  = $base->dbquery($sql_tdk);
		$cb_tdk = $rs_tdk->getMenu2('ptiid', $ptiid, true, 0, 0, "class=\"textbox\" id=\"ptiid\" ");
		//E: tdkname combo ===========

		//B: ifirm combo ===========
		$sql_firm = "SELECT DISTINCT a.ifirm_name, a.ifirm_id FROM insurance_firm a ORDER BY a.ifirm_name ASC";
		$rs_firm  = $base->dbquery($sql_firm);
		$cb_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true, 0, 0, "class=\"textbox\" id=\"ifirm_id\" ");
		//E: ifirm combo ===========

		$arr_sid = explode("=",MYSID);

		$sql_tdk = "SELECT DISTINCT b.hdrname, b.bphid
			FROM bill_patient_row a, bill_patient_header b
			WHERE a.bphid = b.bphid AND a.cost_jp <> 0
			ORDER BY b.bphid";
		$rs_tdk = $base->dbQuery($sql_tdk);
		$cbtdk = $rs_tdk->GetMenu2('bphid', $bphid, true, false, 0, 'class="textbox" id="bphid"');

		$tpl->assign(array(
			'VMOD'				=> $this->get_var('mod'),
			'TITLE'				=> $base->getLang('Laporan Tindakan Pasien Rawat Jalan BPJS'),
			'SID'					=> MYSID,
			'SID_K'				=> $arr_sid[0],
			'SID_V'				=> $arr_sid[1],
			'CBTIPETDK'   => $cbtdk,
			'TGL1' 				=> $start,
			'TGL2' 				=> $end,
			'JENIS'    		=> $jenis,
			'STBILL'    	=> $statusbill,
			'NORM'    		=> $norm,
			'NOREG'    		=> $noreg,
			'NAMAPASIEN'  => $nama_pasien,
			'TDKNAME'  		=> $tdkname,
			'VDEPT'				=> $cb_dept,
			'VTDK'				=> $cb_tdk,
			'VFIRM'				=> $cb_firm,
			'CHECK3'    	=> $chek3,
			'CHECK4'    	=> $chek4,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_setup_mst_report_tdk_bpjs($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('setup_mst_report_tdk_bpjs.html');

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbQuery("SELECT * FROM mst_report_tdk_bpjs ORDER BY title ASC");
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td colspan="99" align="center">Tidak ada data untuk ditampilkan...</td></tr>');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_setup_mst_report_tdk_bpjs($base) /*{{{*/
	{
		$act = $this->get_var('act');
		$mrtbid = intval($this->get_var('mrtbid'));
		$base->db->beginTrans();

		if ($act == 'insert') {
			$aksi = 'simpan';
			$record = array(
				'title' => $this->get_var('title'),
				'param' => $this->get_var('param'),
				'create_id' => $this->S['userdata']->pid,
			);
			$rs = $base->dbQuery("SELECT * FROM mst_report_tdk_bpjs WHERE 1=2");
			$sql = $base->db->getInsertSQL($rs, $record);
			$ok = $base->dbQuery($sql);
		} else if ($act == 'delete') {
			$aksi = 'hapus';
			$ok = $base->db->Execute("DELETE FROM mst_report_tdk_bpjs WHERE mrtbid = ?", array($mrtbid));
		} else {
			die('UNKNOWN ACTION');
		}

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('DEBUG');
		}

		if (!$ok) {
			$base->db->rollbackTrans();
			$msg = 'Data gagal di'.$aksi.'!';
		} else {
			$base->db->commitTrans();
			$msg = 'Data berhasil di'.$aksi.'!';
		}

		die('<script>
			alert(\''.$msg.'\');
			window.history.back(-1);
		</script>');

	} /*}}}*/

}
?>
