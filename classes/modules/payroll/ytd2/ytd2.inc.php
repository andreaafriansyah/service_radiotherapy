<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ytd2 extends Payroll {
	var $tpl = "";
	var $modname = "ytd2";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ytd2(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ytd2: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ytd2: no submenu '$submenu' function");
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
		else return $this->sub_list_ytd2_dummy($base);
	}/*}}}*/

	function sub_list_ytd2_dummy($base){/*{{{*/
		$tpl = $base->getMessagePage("
			<script language=\"JavaScript\" src=\"images/popUp.js\"></script>
			<script language=\"JavaScript\">
			NewWindow(\"?mod=payroll_ytd2_popup&cmd=list_ytd2\", '', 1010, 600, 'yes');
			</script>
		");
		$this->tpl = $tpl;
		/*
		echo	"<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo	"<script language=\"JavaScript\">";
		echo	"	NewWindow(\"?mod=payroll_ytd2_popup&cmd=list_ytd2\", '', 1010, 600, 'yes');";
		echo	"	document.location=\"\"";
		echo	"</script>";
		*/
	}/*}}}*/
	
	function sub_list_ytd2($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan_ytd2.html");

		//$tmp = $base->kcfg['maxnum'];
		//echo	"<h1>nih : $tmp</h1>";

		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var("bulan");

		if($tahun == ""){
			$tahun = Date("Y");
			$bulan = Date("m");
			$hasil = "";
		}else{
			$hasil = $this->sub_generate_ytd2($base, $tahun, $bulan);
		}

		$d = new DateParse();
		if($bulan<=7){
			$width="100";
		}else{
			$width = (($bulan * 6) + 60);
		}
		$tpl->Assign(array(
				'WIDTH'				=> $width."%",
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'BULAN_MENUITEM'=> $d->get_combo_option_month_long($bulan),
				'VYTD'					=> $hasil,
				'MOD'						=> "?mod=payroll_ytd2_popup&cmd=generate_ytd2",
		));

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_generate_ytd2($base, $tahun="", $bulan=""){/*{{{*/
		if($tahun == ""){
			$tahun = $this->get_var("tahun");
		}

		if($this->get_var("print")=="yes"){
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_item_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_item.html");
			$tpl->assign(array(
					"WHEN"	=> "Month",
					"TAHUN"	=> $tahun,
					"BULAN"	=> $bulan,
					"MOD"		=> "?mod=payroll_ytd2_popup&cmd=list_ytd2&print=yes",
			));
		}

		$namabulan = array("", "Januari", "Febuari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");

		//$tahun = $this->get_var("tahun");

		$tpl->assign(array('VTAHUN'=> $tahun));
		
		//$tahun = "2004";
		
		for($i = 1; $i <= $bulan; $i++){
			$salary					= $base->dbGetOne("select sum(cast(salary as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$salary					= $salary==""?"0":$salary;
			$leavepayment		= $base->dbGetOne("select sum(cast(leavepayment as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$leavepayment		= $leavepayment==""?"0":$leavepayment;
			$overtime				= $base->dbGetOne("select sum(cast(overtime as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$overtime				= $overtime==""?"0":$overtime;
			$geographical		= $base->dbGetOne("select sum(cast(geographical as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$geographical		= $geographical==""?"0":$geographical;
			$thr						= $base->dbGetOne("select sum(cast(thr as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$thr						= $thr==""?"0":$thr;
			$pesangon				= $base->dbGetOne("select sum(cast(pesangon as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pesangon				= $pesangon==""?"0":$pesangon;
			$taxallowance		= $base->dbGetOne("select sum(cast(tunjanganpajak as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$taxallowance		= $taxallowance==""?"0":$taxallowance;
			$jhtemployee		= $base->dbGetOne("select sum(cast(jamsostekindividu as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jhtemployee		= $jhtemployee==""?"0":$jhtemployee;
			$pph21ditanggung= $base->dbGetOne("select sum(cast(pph21_ditanggung as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pph21ditanggung= $pph21ditanggung==""?"0":$pph21ditanggung;
			$pph21terutang	= $base->dbGetOne("select sum(cast(pph21_terutang as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pph21terutang	= $pph21terutang==""?"0":$pph21terutang;
			$totalgaji			= $base->dbGetOne("select sum(cast(totalgaji as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$totalgaji			= $totalgaji==""?"0":$totalgaji;
		//	$advance 				= $base->dbGetOne("select sum(cast(advance as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
		//	$advance        = $advance==""?"0":$advance;  

//		$jhtcompany			= $base->dbGetOne("select sum(cast(jhtcompany as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jhtcompany			= $base->dbGetOne("select jhtcompany from p_person_salary where tahun='$tahun' and bulan='$i'");			
// jhtcompany diatas diubah querynya 
			$jhtcompany			= $jhtcompany==""?"0":$jhtcompany;
			
			$jhtcompanyrupiah=(($jhtcompany * $salary) / 100);
			$jhtcompany = 0;
			
//------
/* 			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk1company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk2company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk3company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk4company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select sum(cast(jkkk5company as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
 */	// jkkcompany diatas diubah jadi dibwh ini
 			$jkkcompany			+= $base->dbGetOne("select jkkk1company from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select jkkk2company from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select jkkk3company from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select jkkk4company from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkkcompany			+= $base->dbGetOne("select jkkk5company from p_person_salary where tahun='$tahun' and bulan='$i'");

 			$jkkcompanyrupiah = (($jkkcompany * $salary) / 100);
			$jkkcompany = 0;
			
//			$jkmcompany			= $base->dbGetOne("select sum(cast(jkcompany as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			// jkmcompany diatas diubah jadi yg dibwh ini
			$jkmcompany			= $base->dbGetOne("select jkcompany from p_person_salary where tahun='$tahun' and bulan='$i'");
			$jkmcompanyrupiah = (($jkmcompany * $salary) / 100);
//			echo  "jkk = $jkkcompany<br>";
			$jkmcompany = 0;
			
			$pesangonacc		= $base->dbGetOne("select sum(cast(pesangonaccrued as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$pesangonrupiah = round(($pesangonacc * $salary) / 12);
			$pesangonrupiah	= $pesangonrupiah==""?"0":$pesangonrupiah;
					
			$thracc					= $base->dbGetOne("select sum(cast(thraccrued as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$thracc					= $thracc==""?"0":$thracc;

			$advance        = $base->dbGetOne("select sum(cast(advance as decimal)) from p_person_salary where tahun='$tahun' and bulan='$i'");
			$advance        = $advance==""?"0":$advance;

			/*	$total = $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee +
					$pph21ditanggung + $pph21terutang + $totalgaji + $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah +
					$pesangonrupiah + $thracc; */
			$total = $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee +
				$pph21ditanggung + $pph21terutang  + $advance +  $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah +
				$pesangonrupiah + $thracc;



			// generate jumlah totalnya
			$tsalary					+= $salary;
			$tleavepayment		+= $leavepayment;
			$tovertime				+= $overtime;
			$tgeographical		+= $geographical;
			$tthr							+= $thr;
			$tpesangon				+= $pesangon;
			$ttaxallowance		+= $taxallowance;
			$tjhtemployee			+= $jhtemployee;
			$tpph21ditanggung	+= $pph21ditanggung;
			$tpph21terutang		+= $pph21terutang;
			$ttotalgaji				+= $totalgaji;
			$tjhtcompany				+= $jhtcompany;
			$tjhtcompanyrupiah	+= $jhtcompanyrupiah;
			$tjkkcompanyrupiah	+= $jkkcompanyrupiah;
			$tjkmcompanyrupiah	+= $jkmcompanyrupiah;
			$tpesangonrupiah		+= $pesangonrupiah;
			$tthracc						+= $thracc;
      $tadvance         += $advance;

     // echo "$tjhtcompanyrupiah<br>" ;

//			echo $tsalary;
			/*$ttotal += $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee + 
      $pph21ditanggung + $pph21terutang + $totalgaji + $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah + 
      $pesangonrupiah + $thracc;*/
      $ttotal += $salary + $leavepayment + $overtime + $geographical + $thr + $pesangon + $taxallowance + $jhtemployee +
      $pph21ditanggung + $pph21terutang  + $tadvance + $jhtcompanyrupiah + $jkkcompanyrupiah + $jkmcompanyrupiah +
      $pesangonrupiah + $thracc;



			if($this->get_var("print")=="yes"){
				$bgcolor = "";
			}else{
				$bgcolor = "#CCCCCC";
			}
			
			//echo	"<br>salary = $salary";
			$dis[1] .= "<td bgcolor=\"$bgcolor\" width=\"4%\" align=\"center\" class='TDBorder'><font size=\"1\">".$namabulan[$i]."</font></td>\n";
			$dis[2] .= "<td align=\"right\" width=\"4%\"  class='TDBorder' ><font size=\"1\">".number_format($salary, 2, ",", ".")."</font></td>\n";
			$dis[3] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($leavepayment, 2, ",", ".")."</font></td>\n";
			$dis[4] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($overtime, 2, ",", ".")."</font></td>\n";
			$dis[5] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($geographical, 2, ",", ".")."</font></td>\n";
			$dis[6] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($thr, 2, ",", ".")."</font></td>\n";
			$dis[7] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($pesangon, 2, ",", ".")."</font></td>\n";
			$dis[8] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($taxallowance, 2, ",", ".")."</font></td>\n";
			$dis[9] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($jhtemployee, 2, ",", ".")."</font></td>\n";
			$dis[10] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($pph21ditanggung, 2, ",", ".")."</font></td>\n";
			$dis[11] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($pph21terutang, 2, ",", ".")."</font></td>\n";
			$dis[12] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($totalgaji, 2, ",", ".")."</font></td>\n";
			$dis[13] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($jhtcompanyrupiah, 2, ",", ".")."</font></td>\n";
			$dis[14] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($jkkcompanyrupiah, 2, ",", ".")."</font></td>\n";
			$dis[15] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($jkmcompanyrupiah, 2, ",", ".")."</font></td>\n";
			//$dis[16] .= "<td align=\"center\" width=\"4%\"><font size=\"1\">$pesangonacc</font></td>\n";
			$dis[16] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($pesangonrupiah, 2, ",", ".")."</font></td>\n";
			$dis[17] .= "<td align=\"right\" width=\"4%\"  class='TDBorder'><font size=\"1\">".number_format($thracc, 2, ",", ".")."</font></td>\n";
      $dis[18] .= "<td align=\"right\" width=\4%\" class='TDBorder'><font size=\"1\">".number_format($advance, 2, ",", ".")."</font></td>\n";


			$dis[19] .= "<td align=\"right\" width=\"4%\" class='TDBorder' bgcolor=\"$bgcolor\"><font size=\"1\"><b>".number_format($total, 2, ",", ".")."</b></font></td>\n";
		}

		// generate jumlah di awalnya
		$tmp = array();
		$tmp[1] .= "<td bgcolor=\"$bgcolor\" width=\"4%\" align=\"center\" class='TDBorder'><font size=\"1\">TOTAL</font></td>\n";
		$tmp[2] .= "<td align=\"right\" width=\"4%\" class='TDBorder' ><font size=\"1\" >".number_format($tsalary, 2, ",", ".")."</font></td>\n";
		$tmp[3] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tleavepayment, 2, ",", ".")."</font></td>\n";
		$tmp[4] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tovertime, 2, ",", ".")."</font></td>\n";
		$tmp[5] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tgeographical, 2, ",", ".")."</font></td>\n";
		$tmp[6] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tthr, 2, ",", ".")."</font></td>\n";
		$tmp[7] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tpesangon, 2, ",", ".")."</font></td>\n";
		$tmp[8] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($ttaxallowance, 2, ",", ".")."</font></td>\n";
		$tmp[9] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tjhtemployee, 2, ",", ".")."</font></td>\n";
		$tmp[10] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tpph21ditanggung, 2, ",", ".")."</font></td>\n";
		$tmp[11] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tpph21terutang, 2, ",", ".")."</font></td>\n";
		$tmp[12] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($ttotalgaji, 2, ",", ".")."</font></td>\n";
		$tmp[13] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tjhtcompanyrupiah, 2, ",", ".")."</font></td>\n";
		$tmp[14] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tjkkcompanyrupiah, 2, ",", ".")."</font></td>\n";
		$tmp[15] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tjkmcompanyrupiah, 2, ",", ".")."</font></td>\n";
		//$dis[16] .= "<td align=\"right\" width=\"4%\"><font size=\"1\">$pesangonacc</font></td>\n";
		$tmp[16] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tpesangonrupiah, 2, ",", ".")."</font></td>\n";
		$tmp[17] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tthracc, 2, ",", ".")."</font></td>\n";
    $tmp[18] .= "<td align=\"right\" width=\"4%\" class='TDBorder'><font size=\"1\">".number_format($tadvance, 2, ",", ".")."</font></td>\n";
		$tmp[19] .= "<td align=\"right\" width=\"4%\" bgcolor=\"$bgcolor\" class='TDBorder'><font size=\"1\"><b>".number_format($ttotal, 2, ",", ".")."</b></font></td>\n";		

		//$tmp = $tmp[] . $dis[];
		foreach($tmp as $k=>$v){
			$tmp[$k] = $v . $dis[$k];
		}
		
		for($i = 0; $i < 19; $i++){
			$tpl->defineDynamicBlock('row'.$i);
			$tpl->assignDynamic('row'.$i, array(
					"dis[".($i+1)."]"	=> $tmp[$i+1],
			));
			$tpl->parseConcatDynamic('row'.$i);
		}

		$tpl->assign(array(
					'TAHUN'				=> $tahun,
					'VCOLSPANNYA'	=> $base->getLang($bulan + 2)
		));
		
		if($this->get_var("print")=="yes"){
			$this->tpl = $tpl;
		}else{
			return	$tpl->parse();
		}
	}/*}}}*/
	
}
?>
