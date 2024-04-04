<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ytd extends Payroll {
	var $tpl = "";
	var $modname = "ytd";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ytd(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ytd: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ytd: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_ytd_dummy($base);
	}/*}}}*/

	function sub_list_ytd_dummy($base){/*{{{*/
		$tpl = $base->getMessagePage("
			<script language=\"JavaScript\" src=\"images/popUp.js\"></script>
			<script language=\"JavaScript\">
			NewWindow(\"?mod=payroll_ytd_popup&cmd=list_ytd\", '', 1010, 600, 'yes');
			</script>
		");
		$this->tpl = $tpl;
		/*
		echo	"<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo	"<script language=\"JavaScript\">";
		echo	"	NewWindow(\"?mod=payroll_ytd_popup&cmd=list_ytd\", '', 1010, 600, 'yes');";
		echo	"	document.location=\"\"";
		echo	"</script>";
		*/
	}/*}}}*/
	
	function sub_list_ytd($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan_ytd.html");

		//$tmp = $base->kcfg['maxnum'];
		//echo	"<h1>nih : $tmp</h1>";

		$tahun = $this->get_var('tahun');

		if($tahun == ""){
			$tahun = Date("Y");
			$hasil = "";
			$width = "100%";
		}else{
			$hasil = $this->sub_generate_ytd($base, $tahun);
			$width = "140%";
		}

		$d = new DateParse();

		$tpl->Assign(array(
				'WIDTH'					=> $width,
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'VYTD'					=> $hasil,
				'MOD'						=> "?mod=payroll_ytd_popup&cmd=generate_ytd"
		));

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_generate_ytd($base, $tahun=""){/*{{{*/
		if($tahun == ""){
			$tahun = $this->get_var("tahun");
		}
		
		if($this->get_var("print")=="yes"){
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_item_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_item.html");
			$tpl->assign(array(
					"WHEN"	=> "Year",
					"TAHUN"	=>$tahun,
					"MOD"		=> "?mod=payroll_ytd_popup&cmd=list_ytd&print=yes",
			));
		}

		$namabulan = array("", "Januari", "Febuari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

		//$tahun = $this->get_var("tahun");

		$tpl->assign(array('VTAHUN'=> $tahun));
		
		//$tahun = "2004";
		// $pembagi =$base->dbGetOne("select count(jhtcompany) from p_person_salary where tahun='$tahun' and bulan='$i' ");
		  //   echo $pembagi;
				 
		
		for($i = 1; $i <= 12; $i++){
			//echo	"<br>bulan = $i";
///echo	"asdf";

     


			$salary					+= $base->dbGetOne("select sum(cast(salary as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$leavepayment		+= $base->dbGetOne("select sum(cast(leavepayment as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$overtime				+= $base->dbGetOne("select sum(cast(overtime as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$geographical		+= $base->dbGetOne("select sum(cast(geographical as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$thr						+= $base->dbGetOne("select sum(cast(thr as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pesangon				+= $base->dbGetOne("select sum(cast(pesangon as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$taxallowance		+= $base->dbGetOne("select sum(cast(tunjanganpajak as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jhtemployee		+= $base->dbGetOne("select sum(cast(jamsostekindividu as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pph21ditanggung+= $base->dbGetOne("select sum(cast(pph21_ditanggung as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pph21terutang	+= $base->dbGetOne("select sum(cast(pph21_terutang as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$totalgaji			+= $base->dbGetOne("select sum(cast(totalgaji as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");

			$jhtcompany			+= $base->dbGetOne("select sum(cast(jhtcompany as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jhtcompanyrupiah+=(($jhtcompany * $salary) / 100); //default dikali fix salary//
			
			$jhtcompany = 0;
			
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk1company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk2company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk3company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk4company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk5company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompanyrupiah += (($jkkcompany * $salary) / 100); //default dikali fix salary//
			$jkkcompany = 0;
			
			$jkmcompany			+= $base->dbGetOne("select sum(cast(jkcompany as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkmcompanyrupiah += (($jkmcompany * $salary) / 100);//defaul dikali fix salary //
			$jkmcompany = 0;
			
			$pesangonacc		= $base->dbGetOne("select sum(cast(pesangonaccrued as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pesangonrupiah += round(($pesangonacc * $salary) / 12);
					
			$thracc					+= $base->dbGetOne("select sum(cast(thraccrued as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
      $advance       += $base->dbGetOne("select sum(cast(advance as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
      /* $advance        = $advance==""?"0":$advance; */
  
    /*  $total = $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee + $pph21ditanggung + $pph21terutang + $totalgaji + $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah + $pesangonrupiah + $thracc; */
     $total = $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee + $pph21ditanggung + $pph21terutang + $advance + $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah + $pesangonrupiah + $thracc;
    $pembagi =$base->dbGetOne("select count(jhtcompany) from p_person_salary where tahun='$tahun' and bulan='$i' ");
		//echo $pembagi;

			if($this->get_var("print")=="yes"){
				$bgcolor = "";
			}else{
				$bgcolor = "#CCCCCC";
			}
			
		//	echo	"<br>jhtcompany = $jhtcompanyrupiah";
			$dis[1] .= "<td bgcolor=\"$bgcolor\" width=\"4%\" align=\"right\" class='TDBorder'><font size=\"1\">".$namabulan[$i]."</font></td>\n";
			$dis[2] .= "<td align=\"right\" width=\"4%\" class='TDBorder' ><font size=\"1\">".number_format($salary, 2, ",", ".")."</font></td>\n";
			$dis[3] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($leavepayment, 2, ",", ".")."</font></td>\n";
			$dis[4] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($overtime, 2, ",", ".")."</font></td>\n";
			$dis[5] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($geographical, 2, ",", ".")."</font></td>\n";
			$dis[6] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($thr, 2, ",", ".")."</font></td>\n";
			$dis[7] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($pesangon, 2, ",", ".")."</font></td>\n";
			$dis[8] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($taxallowance, 2, ",", ".")."</font></td>\n";
			$dis[9] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($jhtemployee, 2, ",", ".")."</font></td>\n";
			$dis[10] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($pph21ditanggung, 2, ",", ".")."</font></td>\n";
			$dis[11] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($pph21terutang, 2, ",", ".")."</font></td>\n";
			$dis[12] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($totalgaji, 2, ",", ".")."</font></td>\n";
			$dis[13] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($jhtcompanyrupiah, 2, ",", ".")."</font></td>\n";
			$dis[14] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($jkkcompanyrupiah, 2, ",", ".")."</font></td>\n";
			$dis[15] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($jkmcompanyrupiah, 2, ",", ".")."</font></td>\n";
			//$dis[16] .= "<td align=\"center\" width=\"4%\"><font size=\"1\">$pesangonacc</font></td>\n";
			$dis[16] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($pesangonrupiah, 2, ",", ".")."</font></td>\n";
			$dis[17] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($thracc, 2, ",", ".")."</font></td>\n";
      $dis[18] .= "<td align=\"right\" width=\4%\" class='TDBorder'><font size=\"1\">".number_format($advance, 2, ",", ".")."</font></td>\n";
    	$dis[19] .= "<td align=\"right\" width=\"4%\" bgcolor=\"$bgcolor\" class='TDBorder'><font size=\"1\"><b>".number_format($total, 2, ",", ".")."</b></font></td>\n";
		}
		for($i = 0; $i < 19; $i++){
			$tpl->defineDynamicBlock('row'.$i);
			$tpl->assignDynamic('row'.$i, array(
					"dis[".($i+1)."]"	=> $dis[$i+1]
			));
			$tpl->parseConcatDynamic('row'.$i);
		}
		
		$tpl->assign(array(
					'TAHUN'					=> $tahun,
					'VCOLSPANNYA'	=> $base->getLang('13')
		));
		
		if($this->get_var("print")=="yes"){
			$this->tpl = $tpl;
		}else{
			return	$tpl->parse();
		}
	}/*}}}*/
	
	function sub_emp_trans($base)/*{{{*/
	{
		$xls = $this->get_var('xls');
		
		$did = $this->get_var('did');
		$etid = $this->get_var('etid');
		$cari = $this->get_var('cari');
				
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
										
		$tpl = $base->_get_tpl("payroll_employee_transaction_detail.html");
		$tpl->defineDynamicBlock('row');		
		$tpl->defineDynamicBlock('frmexcel');				
		$dp = new dateparse;
		
		if ($xls == 'XLS') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=employee_detail_transaction-'.$m.'-'.$y.'.xls');
			$this->no_format_money = true;
			$tpl->assign('frmexcel','');
		}
		
		$sql_cb1 = "select name_short,did from p_department order by name_short";
		$rs_cb1 = $base->dbquery($sql_cb1);					
		$cmb1 = $rs_cb1->getmenu2('did',$did,true,false,0,'class="textbox"');	
		
		$sql_cb2 = "select typename, etid from p_emp_type order by typename";
		$rs_cb2 = $base->dbquery($sql_cb2);					
		$cmb2 = $rs_cb2->getmenu2('etid',$etid,true,false,0,'class="textbox"');	

		$tpl->assign(array(		
			'TITLE' 	=> $base->getlang('Employee Transaction Detail'),
			
			'PERIODE' 	=> $base->getLang('Periode'),
			'VMM' 		=> '<select name="m" class="textbox">'.$dp->get_combo_option_month_long($m).'</select>',
			'VYY' 		=> '<select name="y" class="textbox">'.$dp->get_combo_option_year($y,date('Y')-3,date('Y')).'</select>',
			'DEPT' 		=> $base->getLang('Departement'),
			'VDEPT' 	=> $cmb1,
			'TIPE' 		=> $base->getLang('Tipe Pegawai'),
			'VTIPE' 	=> $cmb2,
			
			'cari'    	=> $base->getlang('Cari'),
			'SID'		=> MYSID,
			
			'no'    	=> $base->getlang('No'),
			'pegawai'   => $base->getlang('Pegawai'),
			'TOTAL'		=> $base->getlang('Total'),
		));
				
		if($cari == 'ok')	
		{	
			if($did!='')
				$sqlsrc .= ' AND e.did = '.$did;
			if($etid!='')
				$sqlsrc .= ' AND e.etid = '.$etid;
		
			$sql = "SELECT b.name_real,
						   f.name_short as dept,
						   g.typename,
						   a.kopid,
						   c.kom_name,
						   a.numval,
						   d.thp
					FROM p_person_transaction a
     						LEFT JOIN p_person_salary_rep d ON a.bulan = d.bulan AND a.tahun = d.tahun AND a.pid = d.pid,
						 person b,
						 p_komponen_pp c,
						 emp e,
						 p_department f,
						 p_emp_type g
					WHERE a.pid = b.pid AND
						  a.kopid = c.kopid AND
						  a.bulan = ".$m." AND
						  a.tahun = ".$y." AND
						  a.pid = e.pid AND
						  e.did = f.did AND
						  e.etid = g.etid  
						  $sqlsrc
					ORDER BY b.name_real,
							 c.sortnum";
			$rs = $base->dbquery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign(array(
						'row' => '<tr><td colspan=2 align="center">'.$base->getlang('Kosong').'</td></tr>',
						'SIDECOL' => '',
            'VTOTSIDECOL' => '',
				));
			}
			else
			{
				// semua data dimasukkan dulu ke array
				$total = array();
				$datatrans = array();
				$totthp = array();
				
				while(!$rs->EOF)
				{					
					$datatrans[$rs->fields['name_real']][$rs->fields['kopid']] = $rs->fields['numval'];
					$datatrans[$rs->fields['name_real']][-1] = $rs->fields['thp'];
					$datatrans[$rs->fields['name_real']]['department'] = $rs->fields['dept'];
					$datatrans[$rs->fields['name_real']]['typename'] = $rs->fields['typename'];
					
					$total[$rs->fields['kopid']] += $rs->fields['numval'];
					
					$totthp[$rs->fields['name_real']] = $rs->fields['thp'];
					
					$rs->movenext();
				}
				
				// buat kolom atas dan kolom total
				$colname = array();
				$sqlcol = "SELECT kopid, kom_name FROM p_komponen_pp ORDER BY sortnum";
				$rscol = $base->dbquery($sqlcol);
				while(!$rscol->EOF)
				{					
					$colname[$rscol->fields['kopid']] = $rscol->fields['kom_name'];
					$rscol->movenext();
				}
				foreach($colname as $id => $col)
				{	
					$sidecol .= '<th>'.$col.'</th>';
					$totsidecol .= '<td align="right" class="green"><strong>'.$this->format_money($base,$total[$id]).'</strong></td>';
				}
				$sidecol .= '<th>THP</th>';
				
				$totthp = array_sum($totthp);
				$totsidecol .= '<td align="right" class="green"><strong>'.$this->format_money($base,$totthp).'</strong></td>';
							
				//echo '<pre>';
				//print_r($colname);
				//print_r($datatrans);
				//echo '</pre>';
				
				
				$tpl->assign(array(
						'SIDECOL' => $sidecol,
						'VTOTSIDECOL' => $totsidecol,
				));
								
				$no = 1;
				
				foreach($datatrans as $nama => $datapeg)
				{	
					$vsidecol = '';
							
					foreach($colname as $id => $col)
					{	
						$amount = (($datapeg[$id]) ? $datapeg[$id] : 0);
						$vsidecol .= '<td align="right">'.$this->format_money($base,$amount).'</td>';
					}
					
					$thp = (($datapeg[-1]) ? $datapeg[-1] : 0);
					$vsidecol .= '<td align="right">'.$this->format_money($base,$thp).'</td>';
									
					$tpl->assignDynamic('row',array(
						'VNO' => $no++,
						'VPEGAWAI' => $nama,
						'vdepartment' => $datapeg['department'],
						'vtipepp' => $datapeg['typename'],
						'VSIDECOL' => $vsidecol,
					));
					$tpl->parseConcatDynamic('row');
				} 
			}			
		}
		else
		{
				$tpl->assign(array(
						'row' => '<tr><td colspan=2 align="center">'.$base->getlang('Kosong').'</td></tr>',
						'SIDECOL' => '',
            'VTOTSIDECOL' => '',
				));
		}
		
    	$this->tpl =& $tpl;
	}/*}}}*/	
	
}
?>
