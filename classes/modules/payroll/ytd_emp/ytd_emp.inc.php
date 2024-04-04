<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ytd_emp extends Payroll {
	var $tpl = "";
	var $modname = "ytd_emp";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ytd_emp(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ytd_emp: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ytd_emp: no submenu '$submenu' function");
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
		else return $this->sub_list_ytd_emp_dummy($base);
	}/*}}}*/

	function sub_list_ytd_emp_dummy($base){/*{{{*/
		$tpl = $base->getMessagePage("
			<script language=\"JavaScript\" src=\"images/popUp.js\"></script>
			<script language=\"JavaScript\">
			NewWindow(\"?mod=payroll_ytd_emp_popup&cmd=list_ytd_emp\", '', 1010, 600, 'yes');
			</script>
		");
		$this->tpl = $tpl;
		/*
		echo	"<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo	"<script language=\"JavaScript\">";
		echo	"	NewWindow(\"?mod=payroll_ytd_emp_popup&cmd=list_ytd_emp\", '', 1010, 600, 'yes');";
		echo	"	document.location=\"\"";
		echo	"</script>";
		*/
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_ytd_emp($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan_ytd_emp.html");

		//$tmp = $base->kcfg['maxnum'];
		//echo	"<h1>nih : $tmp</h1>";

 		$tahun = $this->get_var('tahun');

		if($tahun == ""){
			$tahun = Date("Y");
			$hasil = "";
			$width = "100%";
		}else{
			$hasil = $this->sub_generate_ytd_emp($base, $tahun);
			$width = "140%";
		}

		$d = new DateParse();

		$tpl->Assign(array(
				'WIDTH'					=> $width,
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'VYTD'					=> $hasil,
//				'MOD'						=> "?mod=payroll_ytd_popup&cmd=generate_ytd"
		));

		$this->tpl = $tpl;
 
	}/*}}}*/
	
	function sub_generate_ytd_emp($base, $tahun=""){ /* {{{ */
		if($tahun == ""){
			$tahun = $this->get_var("tahun");
		}
		
		if($this->get_var("print")=="yes"){
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_emp_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_Laporan_YTD_emp.html");
			$tpl->assign(array("TAHUN"=>$tahun));
		}
		// nma bln
		$namabulan = array("", "Januari", "Febuari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
		for($i=1; $i<=12; $i++){
			$bul .= "<td width=\"7%\" class='TDBorder' bgcolor=\"#CCCCCC\" align=\"right\">$namabulan[$i]</td>";
		}
			$bul .= "<td class='TDBorder' bgcolor=\"#CCCCCC\" align=\"center\">TOTAL</td>";
		$tpl->assign(array('VBUL'	=> $bul	));
		//$tahun = $this->get_var("tahun");
		// --------
		
		$tpl->assign(array('VTAHUN'=> $tahun));

/* 	  $vgbasesalary = 0;
    $vgleave = 0;
    $vgovertime = 0;
    $vgthr = 0;
    $vggeo = 0;
    $vgtunjang = 0;
    $vgpesangon = 0;
    $vgfood = 0;
    $vadvance = 0;
    $vgjamsostek = 0;
    $vgpph = 0;
    $vgpphditanggung = 0;
    $vgtotalgajikarwayan = 0;

    $vgjht = 0;
    $vgjkm = 0;
    $vgjkk = 0;
    $vgpesangonacc = 0;
    $vgthracc = 0;
    $vgtotalbeban = 0;
 */
		$sql = "select pid,name_real from person order by pid";
    $tpl->defineDynamicBlock('row');

    $p = new TeraNavbar($base);
    $p -> build_geturl();
    $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
//
    $links = $p->getlinks("all", "on");
    $l = "";

    $rss        = $base->db->Execute($sql);
    $count_row  = $rss->RecordCount();

    if($count_row > $base->kcfg['maxnum'])
		//
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if($rs->EOF){
      $tpl->assign(array(
					'row'		=> "<tr><td colspan=\"15\" align=\"center\" class=\"TDBorder\">No Employee Data</td></tr>",
					'VTTOT'	=> "<td colspan=\"13\" bgcolor=\"#CCCCCC\" class=\"TDBorder\">&nbsp</td>",
					'VGT'		=> "<td colspan=\"13\" bgcolor=\"#999999\" class=\"TDBorder\">&nbsp</td>"
			));
			
    }else{
	    while(!$rs->EOF){
				$vpid		= "";
				$vname	= "";
				$cetaktahun	="";
				$cetakbulan	="";
				$totalbebantahun=0;
				
				$pid = $rs->fields['pid'];
				$name= $rs->fields['name_real'];
//				$totalbebantahun=array();		$totalbebantahun =0;
//				$totalbebanbulan=array();		$totalbebanbulan =0;

				for($i=1; $i<=12; $i++){
					$sql_sum = "
						select 
						(
							cast(salary as decimal) + cast(leavepayment as decimal) + cast(overtime as decimal) + cast(thr as decimal) +
							cast(geographical as decimal) + cast(tunjanganpajak as decimal) + cast(pesangon as decimal) +
							cast(jamsostekindividu as decimal) + cast(pph21_terutang as decimal) + cast(advance as decimal) + 
							(
							 cast(jhtcompany as decimal) * (cast(salary as decimal) / 100)
							) + 
							(
							 cast(jkcompany as decimal) * (cast(salary as decimal) / 100)
							) + 
							(
							 (
								cast(jkkk1company as decimal) + cast(jkkk2company as decimal) + cast(jkkk3company as decimal) + 
								cast(jkkk4company as decimal) + cast(jkkk5company as decimal)
							 ) * cast(salary as decimal) / 100
							) +
							(cast(pesangonaccrued as decimal) * (cast(salary as decimal) + cast(leavepayment as decimal)) / 12) +
							cast(thraccrued as decimal)
						) as totalbebanbulan
						from p_person_salary where pid='$pid' and  bulan='$i' and tahun='$tahun'";
					//$tmp = $base->dbGetOne($sql_sum);
					$totalbebanbulan = $base->dbGetOne($sql_sum);

					// hitungan buat total / page
					$tot[$i] 	 = $totalbebanbulan;
					$ttot[$i]	+= $tot[$i];
				  $totalbebantahun += $totalbebanbulan;
				 
				  $cetakbulan .= "<td class='TDBorder' align=\"right\">" . number_format ($totalbebanbulan, 2, ",", ".") . "</td>";
				}// tutup for $i
				$totalpage += $totalbebantahun;
				$vpid = "<td class='TDBorder'>" . $base->dbGetOne("select nik from emp where pid='$pid'") . "</td>";
				$vname= "<td class='TDBorder'>$name</td>";
				$cetaktahun = $cetakbulan."<td class='TDBorder' align=\"right\">" . number_format ($totalbebantahun, 2, ",", ".") . "</td>";
				$tpl->assignDynamic('row',array(
							'VNIK'	=> $vpid,
							'VNAME'	=> $vname,
							'VTOT'	=> $cetaktahun,
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}// tutup while
					
			// total this page						
			for($i=1; $i<=12; $i++){
				$vttot .= "<td class='TDBorder' bgcolor=\"#CCCCCC\" align=\"right\"><strong>" . number_format ($ttot[$i], 2, ",", ".") . "</strong></td>";
			}
			$vttot .= "<td class='TDBorder' bgcolor=\"#CCCCCC\" align=\"right\">" . number_format ($totalpage, 2, ",", ".") . "</td>";
			$tpl->assign(array('VTTOT'	=> $vttot	));
				
// grand total ====================================================================================
			for($i=1; $i<=12; $i++){
				$gtbulan[$i]="0";					
				$sql_gt = "select * from p_person_salary where bulan='$i' and tahun=$tahun";
				$rs_gt = $base->db->execute($sql_gt);
					
	//			$pid = $rs_gt->fields['pid']
				while(!$rs_gt->EOF){
		      $basesalary 	=($rs_gt->fields['salary']						==""?"0":$rs_gt->fields['salary']);
  		    //echo "$basesalary";
   			  $leavepayment = ($rs_gt->fields['leavepayment']			==""?"0":$rs_gt->fields['leavepayment']);
   			  $overtime 		=($rs_gt->fields['overtime']					==""?"0":$rs_gt->fields['overtime']);
				  $thr 					=   ($rs_gt->fields['thr']						==""?"0":$rs_gt->fields['thr']);
		    	$geo 					=   ($rs_gt->fields['geographical']		==""?"0":$rs_gt->fields['geographical']);
  		    $tunjang			=($rs_gt->fields['tunjanganpajak']		==""?"0":$rs_gt->fields['tunjanganpajak']);
    		  $pesangon			=   ($rs_gt->fields['pesangon']				==""?"0":$rs_gt->fields['pesangon']);
    		  $food 				=   ($rs_gt->fields['foodallowance']	==""?"0":$rs_gt->fields['foodallowance']);
    		  $jamsostek		=   ($rs_gt->fields['jamsostekindividu']==""?"0":$rs_gt->fields['jamsostekindividu']);
     		 //$pph = ($rs_gt->fields['pphsebulan']==""?"0":$rs_gt->fields['pphsebulan']);
     		  $pph 					=  ($rs_gt->fields['pph21_terutang']	==""?"0":$rs_gt->fields['pph21_terutang']);
     		  $pphditanggung= ($rs_gt->fields['pph21_ditanggung']	==""?"0":$rs_gt->fields['pph21_ditanggung']);
     		  $advance			= ($rs_gt->fields['advance']					==""?"0":$rs_gt->fields['advance']);
		     //$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon) - ($jamsostek + $pph);
    		  $totalgajikaryawan = ($rs_gt->fields['totalgaji'] );
		      $jht 			= (($rs_gt->fields['jhtcompany']			==""?"0":$rs_gt->fields['jhtcompany']) * ($rs_gt->fields['salary'])) / 100;
  		    $jkm 			=(($rs_gt->fields['jkcompany']				==""?"0":$rs_gt->fields['jkcompany']) * ($rs_gt->fields['salary'])) / 100;
				  $jkk 			= 0;
		      $jkk  	 += ($rs_gt->fields['jkkk1company']			==""?"0":$rs_gt->fields['jkkk1company']);
   	      $jkk 		 += ($rs_gt->fields['jkkk2company']			==""?"0":$rs_gt->fields['jkkk2company']);
    		  $jkk 		 += ($rs_gt->fields['jkkk3company']			==""?"0":$rs_gt->fields['jkkk3company']);
  	      $jkk 		 += ($rs_gt->fields['jkkk4company']			==""?"0":$rs_gt->fields['jkkk4company']);
    		  $jkk 		 += ($rs_gt->fields['jkkk5company']			==""?"0":$rs_gt->fields['jkkk5company']);
     		  $jkk  	  =($jkk * ($rs_gt->fields['salary'])) / 100;
     		  $pesangonacc 	= round((($rs_gt->fields['pesangonaccrued']==""?"0":$rs_gt->fields['pesangonaccrued']) * ($basesalary + $leavepayment)) / 12);
     		  $thracc 			= ($rs_gt->fields['thraccrued']				==""?"0":$rs_gt->fields['thraccrued']  );
    		//  $totalbeban = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph +             $totalgajikaryawan + $jht + $jkm + $jkk + $pesangonacc + $thracc);
          $totalbebanbulan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph +             
			 										$jht + $jkm + $jkk + $pesangonacc + $thracc + $advance );
				 // total bulan $i
				  $gtbulan[$i] += $totalbebanbulan;
				  $rs_gt->MoveNext();
				}// tutup while
				// grand total
				$gtot	+= $gtbulan[$i];
			}// tutup for $i
					
			// cetak row untk grand total
			for($i=1; $i<=12; $i++){ 
				$vgt .= "<td class='TDBorder' bgcolor=\"#999999\" align=\"right\"><strong>" . number_format ($gtbulan[$i], 2, ",", ".") . "</strong></td>";
			}
			$vgt .= "<td class='TDBorder' bgcolor=\"#999999\" align=\"right\"><strong>" . number_format ($gtot, 2, ",", ".") . "</strong></td>";
			$tpl->assign(array('VGT'	=> $vgt	));

		}//tutup else
		return	$tpl->parse();
	} /* }}} */

}
?>
