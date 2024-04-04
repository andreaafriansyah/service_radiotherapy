<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ytd3 extends Payroll {
	var $tpl = "";
	var $modname = "ytd3";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ytd3(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("ytd3: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("ytd3: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controllzaer($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_ytd3_dummy($base);
	}/*}}}*/

	function sub_list_ytd3_dummy($base){/*{{{*/
		echo	"<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo	"<script language=\"JavaScript\">";
		echo	"	NewWindow(\"?mod=payroll_ytd3_popup&cmd=list_ytd3\", '', 1010, 600, 'yes');";
		echo	"	document.location=\"\"";
		echo	"</script>";
	}/*}}}*/
	
	function sub_list_ytd3($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan_ytd_people.html");

		//$tmp = $base->kcfg['maxnum'];
		//echo	"<h1>nih : $tmp</h1>";

		$tahun = $this->get_var('tahun');

		if($tahun == ""){
			$tahun = Date("Y");
			$hasil = "";
		}else{
			$hasil = $this->sub_generate_ytd($base, $tahun);
		}

		$d = new DateParse();

		$tpl->Assign(array(
				'TAHUN_MENUITEM'=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
				'VYTD'					=> $hasil,
				'MOD'						=> "?mod=payroll_ytd3_popup&cmd=generate_ytd3"
		));

		$this->tpl = $tpl;

	}/*}}}*/

function sub_generate_ytd3($base, $tahun=""){
 $tpl = $base->_get_tpl("payroll_laporan_penggajian_person.html");
    //}

   // $did = $this->get_var("did");
    $tahun = $this->get_var('tahun');
   // $bulan = $this->get_var('bulan');
    $row = $this->get_var("row");

    $tpl->assign(array('ROW'=> $row));

    $d = new DateParse();

    $sql_emp = "select pid from emp";

   // $sql_department = "select name_short, did from department";
   // $rs_department = $base->db->Execute($sql_department);
   // if($did != ""){
     // $sql_emp = $sql_emp." where did='".$did."'";
     // $counter++;
//    }

    $sql_emp .= " order by pid";

	 $vgbasesalary = 0;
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


$sql = "select * from person_salary where tahun='$tahun' and bulan='$bulan'";

//    if($counter > 0){
  //    $sql = $sql." and pid in ($sql_emp) order by pid";
    //}else{
      $sql = $sql." order by pid";
    //}

    $tpl->defineDynamicBlock('row');

    //$rs = $base->dbquery($sql);

    $p = new TeraNavbar($base);
    $p -> build_geturl();
    $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
    $links = $p->getlinks("all", "on");
    $l = "";

    $rss        = $base->db->Execute($sql);
    $count_row  = $rss->RecordCount();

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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

    //if($did == ""){
     // $department_name = "All";
   // }else{
     // $department_name = $base->dbGetOne("Select name_short from department where did='$did'");
    //}
 $tpl->assign(array(
          'DID'   => $did,
          'BULAN' => $bulan,
          'TAHUN' => $tahun,

          'VDEPARTMENT' => $department_name,
          'VBULAN'      => $d->monthname[$bulan],
          'VTAHUN'      => $tahun
    ));

    while(!$rs->EOF){
      /*
      for($i = 1; $i < 13; $i++){
        $subtotal += $rs->fields[$i];
      }

      $total += $subtotal;*/

      $basesalary =($rs->fields['salary']==""?"0":$rs->fields['salary']);
      //echo "$basesalary";
      $leavepayment = ($rs->fields['leavepayment']==""?"0":$rs->fields['leavepayment']);
      $overtime =($rs->fields['overtime']==""?"0":$rs->fields['overtime']);
      $thr =   ($rs->fields['thr']==""?"0":$rs->fields['thr']);
      $geo =   ($rs->fields['geographical']==""?"0":$rs->fields['geographical']);
      $tunjang =($rs->fields['tunjanganpajak']==""?"0":$rs->fields['tunjanganpajak']);
      $pesangon =   ($rs->fields['pesangon']==""?"0":$rs->fields['pesangon']);
      $food =   ($rs->fields['foodallowance']==""?"0":$rs->fields['foodallowance']);
      $jamsostek =   ($rs->fields['jamsostekindividu']==""?"0":$rs->fields['jamsostekindividu']);
      //$pph = ($rs->fields['pphsebulan']==""?"0":$rs->fields['pphsebulan']);
      $pph =  ($rs->fields['pph21_terutang']==""?"0":$rs->fields['pph21_terutang']);
      $pphditanggung = ($rs->fields['pph21_ditanggung']==""?"0":$rs->fields['pph21_ditanggung']);
      $advance = ($rs->fields['advance']==""?"0":$rs->fields['advance']);

      //$totalgajikaryawan = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon) - ($jamsostek + $pph);
      $totalgajikaryawan = ($rs->fields['totalgaji'] );

      $jht = (($rs->fields['jhtcompany']==""?"0":$rs->fields['jhtcompany']) * ($rs->fields['salary'])) / 100;
      $jkm =(($rs->fields['jkcompany']==""?"0":$rs->fields['jkcompany']) * ($rs->fields['salary'])) / 100;

$jkk = 0;
      $jkk += ($rs->fields['jkkk1company']==""?"0":$rs->fields['jkkk1company']);
      $jkk += ($rs->fields['jkkk2company']==""?"0":$rs->fields['jkkk2company']);
      $jkk += ($rs->fields['jkkk3company']==""?"0":$rs->fields['jkkk3company']);
      $jkk += ($rs->fields['jkkk4company']==""?"0":$rs->fields['jkkk4company']);
      $jkk += ($rs->fields['jkkk5company']==""?"0":$rs->fields['jkkk5company']);
      $jkk =($jkk * ($rs->fields['salary'])) / 100;
      $pesangonacc = round((($rs->fields['pesangonaccrued']==""?"0":$rs->fields['pesangonaccrued']) * ($basesalary + $leavepayment)) / 12);
      $thracc = ($rs->fields['thraccrued']==""?"0":$rs->fields['thraccrued']  );
    //  $totalbeban = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph +             $totalgajikaryawan + $jht + $jkm + $jkk + $pesangonacc + $thracc);
       $totalbeban = ($basesalary + $leavepayment + $overtime + $thr + $geo + $tunjang + $pesangon + $jamsostek + $pph +             $jht + $jkm + $jkk + $pesangonacc + $thracc + $advance );


    // echo "$basesalary";
//     $test = ($basesalary + $tunjang + $leavepayment + $overtime + $jamsostek + $pph);
  //    echo "$test";

      $tpl->assignDynamic('row', array(
        'VNIK'              => $base->dbGetOne("select nik from emp where pid='" . $rs->fields['pid'] . "'"),
        'VNAME'             => ucwords($base->dbGetOne("SELECT name_real FROM person WHERE pid='".$rs->fields['pid']."'")),
        'VBASESALARY'       => number_format ($basesalary, 2, ",", "."),
        'VLEAVE'            => number_format ($leavepayment,2, ",", "."),
        'VOVERTIME'         => number_format ($overtime,2, ",", "."),
        'VTHR'              => number_format ($thr,2, ",", "."),
        'VGEO'              => number_format ($geo,2, ",", "."),
        'VTAXALLOWANCE'     => number_format ($tunjang,2, ",", "."),
        'VPESANGON'         => number_format ($pesangon,2, ",", "."),
        'VADVANCE'          => number_format ($advance,2, ",", "."),
        'VJAMSOSTEK'        => number_format ($jamsostek,2, ",", "."),
        'VPPH'              => number_format ($pph,2, ",", "."),
        'VPPHDITANGGUNG'    => number_format ($pphditanggung,2, ",", "."),
        'VTOTALGAJIKARYAWAN'=> number_format ($totalgajikaryawan,2, ",", "."),

        'VJHT'              => number_format ($jht,2, ",", "."),
        'VJKK'              => number_format ($jkk,2, ",", "."),
        'VJKM'              => number_format ($jkm,2, ",", "."),
        //'VJMSTKPRS'         => ($rs->fields['jamsostekcompany']==""?"0":$rs->fields['jamsostekcompany']),

        'VPESANGONACC'      => number_format ($pesangonacc,2, ",", "."),
 'VTHRACC'           => number_format ($thracc,2, ",", "."),
        'VTOTALBEBAN'       => number_format ($totalbeban,2, ",", ".")
      ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();


		
	}
	
}
?>
