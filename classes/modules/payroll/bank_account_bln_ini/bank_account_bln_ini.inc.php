<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('adodb');

class bank_account_bln_ini extends Payroll {
	var $tpl = "";
	var $modname = "bank_account_bln_ini";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function bank_account_bln_ini(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("bank_account_bln_ini: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("bank_account_bln_ini: no submenu '$submenu' function");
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
		else return $this->sub_list_bank_account_bln_ini($base);
	}/*}}}*/
	
	/** sub_list_bank_account_bln_ini
	*	buat nampilin daftar bank_account_bln_ini yang tersedia di dalem database bank_account_bln_ini
	*/
	function sub_list_bank_account_bln_ini($base){/*{{{*/
        // Debug purpose
        # $base->kcfg['soft_error'] = true;
        # $base->db->debug = true;

		$tpl = $base->_get_tpl("payroll_list_employee_bank_account.html");

		$bulan = $this->get_var("bulan");
		$tahun = $this->get_var("tahun");
		$row_buat_hal = $this->get_var("row");

		$d = new DateParse();

		if($bulan == ""){
			$bulan = Date("n");
		}
		if($tahun == ""){
			$tahun = Date("Y");
		}
		for($i = 1; $i <= 12; $i++){
			$i==$bulan?$selected="selected":$selected="";
			$bulan_menuitem .= "<option value='$i' $selected>".$d->monthname[$i]."</option>";
		}

		$tpl->assign(array(
				'NIK'			=> $base->getLang('Nik'),
				'NAMA'		=> $base->getLang('Name'),
				'FIND'		=> $base->getLang('Find'),
				'TITLE'		=> Sort,

				'BULAN'		=> $base->getLang('Month'),
				'TAHUN'		=> $base->getLang('Year'),
				'SEARCH'  => 'Search',
				
				'BULAN_MENUITEM'			=> $bulan_menuitem,
				'TAHUN_MENUITEM'			=> $d->get_combo_option_year($tahun, $tahun-10, $tahun+10),

				'VBULAN'	=> $bulan,
				'VTAHUN'	=> $tahun,
				//'TITLE1'	=> $base->getLang("Setup Mode Pembayaran Untuk Bulan ".$d->monthname[$bulan]." $tahun"),
				'TITLE_PERIODE'	=> $base->getLang($d->monthname[$bulan] . " " . $tahun),
				'NAME'		=> $base->getLang('Name'),
				'ADDRESS'	=> $base->getLang('Address'),
				'METHODE' => $base->getLang('Methode'),
				'TARGET'	=> $base->getLang("Methode Payment Month ".$d->monthname[$bulan]." $tahun"),

				'ROW'			=> $row_buat_hal
		));
		
		// dapetin list employee
		$sql = "select * from person a, emp b where a.pid=b.pid and coalesce(b.nik,'') <> '' order by name_real";
		//$rs = $base->db->Execute($sql);

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$p->build_geturl();
		$links = $p->getlinks("all","on", "&bulan=$bulan&tahun=$tahun");
	
		$rss				= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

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
		
		$tpl->defineDynamicBlock('row');
		if($rs->EOF){
			$tpl->assign(array(
						'row'	=> "<td colspan=\"4\" align=\"center\">No Employee Data</td>",
						'DISABLED_SAVE'	=> "disabled"
			));
		}else{
			while(!$rs->EOF){
				$pid = $rs->fields['pid'];
				$empid = $base->dbGetOne("select empid from emp where pid='$pid'");
                if (empty($empid))
                {
                    $rs->moveNext();
                    continue;
                }

				// dapetin bank account dari person ini
				$sql_bank_account = "select * from p_bank_account where empid='$empid'";
				$rs_bank_account = $base->db->Execute($sql_bank_account);
				if($rs_bank_account->EOF){
					$vbaccid_menuitem = "<option value=\"cash\" selected>Cash</option>\n";
					// dapetin data dari tabel bank_account_bln_ini, buat ngeset warna background. kalo yang udah, warnanya beda
					$sql_bank_account_bln_ini = "select * from p_bank_account_bln_ini where bulan='$bulan' and tahun='$tahun' and empid='$empid'";
					$rs_bank_account_bln_ini = $base->db->Execute($sql_bank_account_bln_ini);
					if($rs_bank_account_bln_ini->EOF){			// ga ada datanya
						$vbgcolor = "#F5F5F5";
					}else{
						$vbgcolor = "#f5f5f5";
					}
				}elseif(!$rs_bank_account->EOF){
					$vbaccid_menuitem = "<option value=\"cash\">Cash</option>\n";
					while(!$rs_bank_account->EOF){
						$baccountid = $rs_bank_account->fields['baccountid'];

						// dapetin data dari tabel p_bank_account_bln_ini, buat ngeset warna background. kalo yang udah, warnanya beda
						// sekalian juga buat ngambil default yang ditampilinnya
					$sql_bank_account_bln_ini = "select * from p_bank_account_bln_ini where bulan='$bulan' and tahun='$tahun' and empid='$empid'";
						$rs_bank_account_bln_ini = $base->db->Execute($sql_bank_account_bln_ini);
						if($rs_bank_account_bln_ini->EOF){			// ga ada datanya
							$vbgcolor = "#F5F5F5";
							// ambil nilai default dari tabel emp
							$baccountid_default = $base->dbGetOne("select baccountid from emp where empid='$empid'");
						}else{
							$vbgcolor = "#eceff4";
							$baccountid_default = $rs_bank_account_bln_ini->fields['baccid'];
						}

						if($baccountid_default == $baccountid){
							$selected = "selected";
						}else{
							$selected = "";
						}
						$sql_bank = "select bank_name || ' ' || bank_cabang from bank where bankid='".$rs_bank_account->fields['bankid']."'";
            //die($sql_bank);
						$rs_bank = $base->db->Execute($sql_bank);
						$display = $rs_bank->fields[0] . " (" . $rs_bank_account->fields['account_no'] . ", a.n. " . $rs_bank_account->fields['account_name'] . ")";
						$vbaccid_menuitem .= "<option value=\"$baccountid\" $selected>".$display."</option>\n";
						//var_dump($rs_bank_account);
                        $rs_bank_account->MoveNext();
					}
				}
				$tpl->assignDynamic('row', array(
							'VEMPID'		=> $empid,
							'VNIK'			=> $base->dbGetOne("select nik from emp where pid='$pid'"),
							'NAME_REAL'	=> ucwords($rs->fields['name_real']),
							'NAME_MARGA'=> ucwords($rs->fields['name_family']),
							'ALAMAT'		=> '', //ucwords($rs->fields['addr_str']),
							'VBACCID_MENUITEM'	=> $vbaccid_menuitem,
							'VBGCOLOR'	=> $vbgcolor
              ));
				
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_act_add_bank_account_bln_ini
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_bank_account_bln_ini($base){/*{{{*/
		$length = $this->get_var("ln");
		$emp = $this->get_var("emp");
		$bulan = $this->get_var('bln');
		$tahun = $this->get_var('thn');
		//print_r($emp);
		$row = $this->get_var('row');

		foreach($emp as $k=>$v){
			//echo	"val emp[$k] = $v<br>";
			// delete dulu record yang dulu, kalo ada
			$sql_delete = "delete from p_bank_account_bln_ini where bulan='$bulan' and tahun='$tahun' and empid='$k'";
			$base->db->Execute($sql_delete);

			$sql_insert = "insert into p_bank_account_bln_ini(empid, bulan, tahun, baccid) values('$k', '$bulan', '$tahun', '$v')";
			$base->db->Execute($sql_insert);			
		}

		echo	"<script language=JavaScript>document.location=\"?mod=payroll_bank_account_bln_ini&bulan=$bulan&tahun=$tahun&row=$row\"</script>";			
	}/*}}}*/

}
