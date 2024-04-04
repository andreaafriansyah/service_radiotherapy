<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class pembayaran extends Payroll {
	var $tpl = "";
	var $modname = "pembayaran";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function pembayaran(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("pembayaran: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("pembayaran: no submenu '$submenu' function");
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
		else return $this->sub_list_pembayaran($base);
	}/*}}}*/

	function sub_dummy($base){/*{{{*/
		$tpl = $base->getMessagePage("
			<script language=\"JavaScript\" src=\"images/popUp.js\"></script>
			<script language=\"JavaScript\">
			NewWindow(\"?mod=payroll_pembayaran_popup\&cmd=list_ytd_emp\", '', 1010, 600, 'yes');
			</script>
		");
		$this->tpl = $tpl;
		/*
		echo  "<script language=\"JavaScript\" src=\"images/popUp.js\"></script>";
		echo  "<script language=\"JavaScript\">";
		echo  " NewWindow(\"?mod=payroll_pembayaran_popup\", '', 1010, 600, 'yes');";
		echo  " document.location=\"\"";
		echo  "</script>";
		*/
	}/*}}}*/

	function sub_list_pembayaran($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pelaporan_metoda2.html");
		$tpl->defineDynamicBlock('row');
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');
        $bank  = $this->get_var('bank');
		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}
		$d = new DateParse();
        
        //query list bank
        $rs = $base->dbQuery("(SELECT 'ALL' AS bank_name, -1 AS bankid) UNION ALL (SELECT bank_name, bankid FROM p_bank ORDER BY bank_name)");
        $list_bank = $rs->GetMenu('bank',$bank,false,false,0,'class="textbox" id="bank"');
        
		$tpl->Assign(array(
        'Periode'        => $base->getlang('Periode'),
        'Year'           => $base->getlang('Tahun'),
        'BANK'           => $base->getlang('Bank'),
        'BULAN_MENUITEM' => $d->get_combo_option_month_long($bulan),
        'TAHUN_MENUITEM' => $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
        'VBULAN'		 => $d->monthname[$bulan],
        'VBANK'          => $list_bank,
		));
		$this->tpl = $tpl;
	}/*}}}*/
    
    //yg lama be4 16 juli 2010
    //function sub_list_pembayaran($base){/*{{{*/
	/*	$tpl = $base->_get_tpl("payroll_pelaporan_metoda.html");
		$tpl->defineDynamicBlock('row');
		$tahun = $this->get_var('tahun');
		$bulan = $this->get_var('bulan');
		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}
		$d = new DateParse();
		$tpl->Assign(array(
        'BULAN_MENUITEM' => $d->get_combo_option_month_long($bulan),
        'TAHUN_MENUITEM' => $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),
        'VBULAN'		 => $d->monthname[$bulan]
		));
		$this->tpl = $tpl;
	}/*}}}*/

    function sub_generate_pembayaran($base){/*{{{*/
		
		$tpl = $base->_get_tpl("payroll_laporan_metodepembayaran.html");
		//var_dump($this->get_var('xls'));
        if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: inline; filename=Employee_Salary_Payment.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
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
          $newtpl->parseConcat();
        }
        
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$bank  = $this->get_var("bank");
		$row   = $this->get_var("row");
        
        if($bank=="-1")
        {
            $addbank = "";
        }
        else
        {
            $addbank = " AND bankid={$bank}";
        }
		$sql = "SELECT * FROM p_person_salary_rep  
                WHERE bulan='$bulan' AND tahun='$tahun' $addbank  ";
        
		$rs = $base->dbQuery($sql);
        
		$total = 0;
		$tpl->defineDynamicBlock('row');

		if($rs->EOF){
			$tpl->assign('row', "<tr><td colspan='7' align='center' >No Employee Data</td></tr>");
		}else{
			while(!$rs->EOF)
            {
				$vnik = $base->dbGetOne("select nik from emp where pid='".$rs->fields['pid']."'");
				$vnama = $base->dbGetOne("select name_real from person where pid='".$rs->fields['pid']."'");
				$vamount = $rs->fields['thp'];
				$total += $vamount;
                
				$vaccountname = "<center>" . $rs->fields['account_name'] . "</center>";
				$vaccountno = "<center>" . $rs->fields['account_no'] . "</center>";
                if(($rs->fields['bankid']=="")||($rs->fields['bankid']==NULL))
                {
                	$vbankname = "<center>-</center>";
    				$vbankcabang = "<center>-</center>";
                }
                else
                {
    				$vbankname = "<center>" . $base->dbGetOne("select bank_name from p_bank where bankid='" . $rs->fields['bankid'] . "'") . "</center>";
    				$vbankcabang = "<center>" .$base->dbGetOne("select bank_cabang from p_bank where bankid='" . $rs->fields['bankid'] . "'") . "</center>";
                }
            	$tpl->assignDynamic('row', array(
				'VNIK'			=> $vnik,
				'VNAME'			=> $vnama,
				'VAMOUNT'		=> number_format($vamount, 2, ",", "."),
				'VACCOUNTNAME'  => $vaccountname,
				'VACCOUNTNO'	=> $vaccountno,
				'VBANKNAME'		=> $vbankname,
				'VBANKCABANG'	=> $vbankcabang
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}

		$rs_gtotal = $base->db->Execute($sql);
		while(!$rs_gtotal->EOF){
			$vgtotal += $rs_gtotal->fields['thp'];
			$rs_gtotal->MoveNext();
		}
		
		$d = new DateParse();
		$tpl->assign(array(
    		  'METODE'	  => $metode,
    		  'BULAN'	  => $bulan,
    		  'TAHUN'     => $tahun,
    		  'VTOTAL'	  => number_format($total, 2, ",", "."),
    		  'VGTOTAL'	  => number_format($vgtotal, 2, ",", "."),
    		  'VBULAN'	  => $d->monthname[$bulan],
    		  'VTAHUN'	  => $tahun,
    		  'ROW'		  => $row,
              'bank_name' => $bank,
		));
        
        if($this->get_var('xls') == 'yes')
        {
            $newtpl->assign('ONE',$tpl,'template');
            $newtpl->parseConcat();
            $newtpl->assign('ONE','</body></html>');
            $newtpl->parseConcat();
            $newtpl->echoParsedPage();
            exit;
        }
        
		$this->tpl = $tpl;
	}/*}}}*/
    
	//function sub_generate_pembayaran($base){/*{{{*/
	/*	if($this->get_var("print") == "yes"){
			$tpl = $base->_get_tpl("payroll_laporan_metodepembayaran_print.html");
		}else{
			$tpl = $base->_get_tpl("payroll_laporan_metodepembayaran.html");
		}
		
		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$metode = $this->get_var("metode");
		$row = $this->get_var("row");

		$sql = "select * from p_person_salary where bulan='$bulan' and tahun='$tahun' and salary!=''";
		
		// saring berdasarkan kategori yang diminta
		if($metode == "cash"){
			$sql .= " and account_name='cash' and account_no='cash'";
		}elseif($metode == "transfer"){
			$sql .= " and account_name!='cash' and account_no!='cash'";
		}

		$sql .= " and pid in (select pid from person) order by pid";
        
        echo "<pre>".$sql."</pre>"; 
        
		$p = new TeraNavbar($base);
	//	$rs = $p->Execute($sql,2,2);
		$rs = $p->Execute($sql,$base->kcfg['maxnum']+5,$base->kcfg['maxnum']+5);
		$l= "";
		$p->build_geturl();
		$links = $p->getlinks("all","on");
	
		$rss				= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum']+5)
		//if($count_row > 2)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
        
		$total = 0;
		$tpl->defineDynamicBlock('row');

		if($rs->EOF){
			$tpl->assign('row', "<tr><td colspan=\"7\" align=\"center\" class=\"TDBorder\" bgcolor=\"#CCCCCC\"><br>No Employee Data<br>&nbsp</td></tr>");
		}else{
			while(!$rs->EOF){
				$vnik = $base->dbGetOne("select nik from emp where pid='".$rs->fields['pid']."'");
				$vnama = $base->dbGetOne("select name_real from person where pid='".$rs->fields['pid']."'");
				$vamount = $rs->fields['totalgaji'];
				$total += $vamount;
				if($rs->fields['account_name'] == "cash"){
					$vaccountname = "<center>-</center>";
					$vaccountno = "<center>-</center>";
					$vbankname = "<center>-</center>";
					$vbankcabang = "<center>-</center>";
				}else{
					$vaccountname = "<center>" . $rs->fields['account_name'] . "</center>";
					$vaccountno = "<center>" . $rs->fields['account_no'] . "</center>";
					$vbankname = "<center>" . $base->dbGetOne("select bank_name from p_bank where bankid='" . $rs->fields['bankid'] . "'") . "</center>";
					$vbankcabang = "<center>" .$base->dbGetOne("select bank_cabang from p_bank where bankid='" . $rs->fields['bankid'] . "'") . "</center>";
				}
				$tpl->assignDynamic('row', array(
							'VNIK'				=> $vnik,
							'VNAME'				=> $vnama,
							'VAMOUNT'			=> number_format($vamount, 2, ",", "."),
							'VACCOUNTNAME'=> $vaccountname,
							'VACCOUNTNO'	=> $vaccountno,
							'VBANKNAME'		=> $vbankname,
							'VBANKCABANG'	=> $vbankcabang
				));
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}

		$rs_gtotal = $base->db->Execute($sql);
		while(!$rs_gtotal->EOF){
			$vgtotal += $rs_gtotal->fields['totalgaji'];
			$rs_gtotal->MoveNext();
		}
		
		$d = new DateParse();
		$tpl->assign(array(
					'METODE'	=> $metode,
					'BULAN'		=> $bulan,
					'TAHUN'		=> $tahun,
					'VTOTAL'	=> number_format($total, 2, ",", "."),
					'VGTOTAL'	=> number_format($vgtotal, 2, ",", "."),
					'VBULAN'	=> $d->monthname[$bulan],
					'VTAHUN'	=> $tahun,
					'ROW'			=> $row
		));

		$this->tpl = $tpl;
	}/*}}}*/
	
}
?>
