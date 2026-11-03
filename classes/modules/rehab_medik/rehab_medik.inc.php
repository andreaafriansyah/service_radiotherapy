<?php
/** 
 * @author Rio Riyanto <rio@terakorp.com> 
 * @last Mon Apr 19 13:05:18 WIT 2004 ///
 * Updated: Firman Wandayandi <firman@php.net>, 2005/01/05 13:36:02
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
//loadClass('modules.person.patient.radiologi');
class rehab_medik extends modules
//class radiologi extends radiologi
{
	var $tpl = "";
	var $modname = "Rehabilitasi Medik";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
	function rehab_medik(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("rehab_medik: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("rehab_medik: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','Rehabilitasi Medik');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_rehab_medik($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
       
		$menus = array(
        $base->getLang('Daftar Pesanan')   => array('pesanan.png','?mod=rehab_medik_list_order_rehab&' .MYSID),
		$base->getlang('Daftar Paket Rehab Medik')=> array('laporan.png', '?mod=rehab_medik_paket_rehab&' . MYSID),	
		$base->getlang('Laporan')=> array('laporan.png', array( //'?mod=rehab_medik_statistik&' . MYSID),
		$base->getLang('Per Item') => '?mod=rehab_medik_statistik_search&' . MYSID,
    #$base->getLang('Lap. Rawat Jalan')=> '?mod=rehab_medik_statistik_search_all&inp=f&' . MYSID,
    #$base->getLang('Lap. Rawat Inap')=> '?mod=rehab_medik_statistik_search_all&inp=t&' . MYSID,
    $base->getLang('Lap. Pemeriksaan')=> '?mod=rehab_medik_statistik_search_all&' . MYSID,
		$base->getLang('Lap. Pasien Perusahaan') => '?mod=rekap_perusahaan&from=rehab_medik&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
		$base->getLang('Lap. Pendaftaran Pasien') => '?mod=rehab_medik_pendaftaran&from=rehab_medik&'.MYSID,
		$base->getLang('Lap. Penggunaan Obat') => '?mod=rehab_medik_menuyes&cmd=lap_penggunaan_obat&' . MYSID,
		$base->getLang('Lap. Hapus Tindakan') => '?mod=rehab_medik_menuyes&cmd=lap_hapus_tindakan&' . MYSID,
        )),
        $base->getlang('Setup')=> array('laporan.png', array( //'?mod=rehab_medik_statistik&' . MYSID),
		$base->getLang('Template SOAP Fisioterapi') => '?mod=doctor_soap_template_fisio&from=fisio&' . MYSID,
		
        )),
		);
		
		
    $mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);

    $this->tpl =& $tpl;
  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  }/*}}}*/
	
	function sub_statistik_submenu($base)//*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_rehab.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' => 'Statistik'));
		$menus = array(
				$base->getLang('Per Item') => '?mod=rehab_medik_statistik_search&' . MYSID,
              	$base->getLang('Semua Item')=> '?mod=rehab_medik_statistik_search_all&' . MYSID,
				$base->getLang('Lap. Pasien Perusahaan') => '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
		 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
    $this->tpl =& $tpl;
	}/*}}}*/


	/*----------------------Setup Rehabilitasi Medik----------------------*/
	function sub_setup_rehab_medik($base)
	{
		$ptiid=$this->get_var('ptiid');
		$did = $this->get_var('did');		
		
		if($this->get_var('fgid')=="")
			$fgid=1;
		else
			$fgid=$this->get_var('fgid',0);		
		
		if($this->get_var('ttid')=="")
			$ttid=1;
		else
			$ttid = $this->get_var('ttid');		
		
		if ($ptiid)
		{
			$did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid"); 
		}
		else $did = $this->get_var('did');
		$tpl = $base->_get_tpl('list_tindakan_rehab_medik.html');				
		$tpl->defineDynamicBlock('row');
        	
        	$tpl->defineDynamicBlock('type');
        	$tpl->defineDynamicBlock('subtype');
        	$tpl1 = & $tpl->defineDynamicBlock('poly');
        	$tpl2 = & $tpl1->defineDynamicBlock('subpoly');
		
		$act= $this->get_var('act');		
		
		$sql1 = "SELECT name_short,did FROM poly_list ORDER BY did";
		$rs1  = $base->dbQuery($sql1);
		$lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
		
		
		$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs2  = $base->dbQuery($sql2);
		$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, '  onchange="this.form.submit();" class="textbox"');
		
		$sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
		$rs3  = $base->dbQuery($sql3);
		$data2 =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' onchange="this.form.submit();" class="textbox"');		
		
		$cols=0;
		$ccols=0;		
		$subtype[0] = $base->getLang('Dokter');
		$subtype[1] = $base->getLang('RS');
		$subtype[2] = $base->getLang('JP');
		$subtype[3] = $base->getLang('Other');
		$subtype[4] = $base->getLang('Total');
			
		$cols=count($subtype);
		$ccols = $ccols+$cols;
		
		$sql = "SELECT ttname,ttid FROM tariff_type WHERE ttid=".$ttid;				
		$rs_type_name = $base->dbGetOne($sql);
		
		
		$tpl->assign(array(
			'TYPE' => $rs_type_name,
			'COLS' => $cols,
		));
		
		
		$i=0;
		for($i==0;$i<$cols;$i++){
			$tpl->assignDynamic('subtype',array(
				'SUBTYPE' => $subtype[$i],					
				));	
			$tpl->parseConcatDynamic('subtype');
		}												
						
		$tpl->assign(array(
			'TITLE'=>$base->getLang('Daftar Tindakan Rehab Medik'),
			'ND'=>$base->getLang('Nama Poliklinik'),
			'LND'=>$lnd,
			'FIRM'=>$base->getLang('Tipe Perusahaan'),
			'VFIRM'=>$data,
			'TTYPE'=>$base->getLang('Tipe Tarif'),
			'VTTYPE'=>$data2,
			'KODE'=>$base->getLang('KODE'),
			'NAMA'=>$base->getLang('Nama Tindakan'),
			'TARIF'=>$base->getLang('Tarif Umum'),
			'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
			'ADD'	=>	$base->getLang('Tambah Tindakan'),
			'Tarif_RJ'=>$base->getLang('Tarif RJ'),
			'Umum'=>$base->getLang('Umum'),
			'Perusahaan'=>$base->getLang('Perusahaan'),
			'Tarif_Ra-In'=>$base->getLang('Tarif Ra-In'),
			'DID'=>$base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'"),
			'NO'=>"No",
			'SID'=>SID
		));
	
		$sql="SELECT did,name_short FROM poly_list";
		$sql.=" WHERE did=(SELECT did FROM department WHERE dept_code='rehab')";		
		$rsd = $base->dbQuery($sql);
		$no=1;		
		while(!$rsd->EOF){			
			$tpl->assignDynamic('poly',array(
					'POLY_NAME' => $rsd->fields['name_short'],
					'COLS2' => $ccols+3,
			));
			
			$sql = "SELECT 	DISTINCT 
					b.subname,
					b.ptsid,
					c.tdkcode,
					c.tdkname,  
					c.ptiid,
					d.cost_dr,d.sales_rs,
					d.cost_jp,d.cost_other,
					d.tarif_tdk,
					d.pttid  					
				FROM department a
				INNER JOIN (poly_tdk_sub b INNER JOIN 
					(poly_tdk_list c INNER JOIN poly_tdk_tarif d 
					ON c.ptiid=d.ptiid)
					ON b.ptsid=c.ptsid) 
				ON b.did = a.did
				WHERE b.did =".$rsd->fields['did']."
				AND d.hcid=0 "
			;	
								
			//if($fgid!="")
				$sql.=" AND d.fgid=".$fgid;
			//else
			//	$sql.=" AND d.fgid=1";				
			//if($ttid!="")
				$sql.=" AND d.ttid=".$ttid;
			//else
			//	$sql.=" AND d.ttid=1";
			$sql.=" GROUP BY b.subname,b.ptsid,c.tdkcode,c.tdkname,d.cost_dr,d.sales_rs,d.cost_jp,d.cost_other,d.tarif_tdk,d.pttid,c.ptiid";
			$rst = $base->dbQuery($sql);						
			//echo "<pre>".$sql."</pre>";
			while(!$rst->EOF){					
				$tpl1->assignDynamic('subpoly',array(
					'VNO' 		=> $no,
					'VKODE' 	=> $rst->fields['tdkcode'],
					'VNAMATDK' 	=> "<a href='#' onClick=\"NewWindow('?mod=inpatient_tarif&cmd=inpatient_tarif&ttid=".$ttid."&fgid=".$fgid."&ptiid=".$rst->fields['ptiid']."&pttid=".$rst->fields['pttid']."&tdkname=".$rst->fields['tdkname']."&ptsid=".$rst->fields['ptsid']."&".MYSID."','TarifKhusus','1000','500','yes');return false;\">".$rst->fields['tdkname']."</a>",
					'VDOKTER' 	=> $this->format_money($base,$rst->fields['cost_dr']),
					'VRS' 		=> $this->format_money($base,$rst->fields['sales_rs']),
					'VJP' 		=> $this->format_money($base,$rst->fields['cost_jp']),
					'VOTHER' 	=> $this->format_money($base,$rst->fields['cost_other']),															
					'VTOTAL' 	=> $this->format_money($base,$rst->fields['tarif_tdk']),
				));
				$tpl1->parseConcatDynamic('subpoly');
				$rst->moveNext();
				$no++;
			}
			
			$tpl->parseConcatDynamic('poly');
			$tpl2->emptyparsedpage();
			$rsd->moveNext();			
		}
		
		$this->tpl=$tpl;
	}

	/*---------------------Rehabilitasi Medik List Order--------------------*/
			
		function sub_list_order_rehab_old($base)/*{{{*/
		{			
		  
		    #$base->db->debug=true;
			$tpl = $base->_get_tpl('rehab_list_order.html');
			$tpl ->defineDynamicBlock('row');
			$romid=$this->get_var('romid');
			
			$regpid = preg_replace("/\D/","",$this->get_var('regpid'));   
			$regpid = $this->get_reg_id($base,$regpid);
			$pid = preg_replace("/\D/","",$this->get_var('pid'));
			$nama=$this->get_var('nama');
			
			$addsql="";
			
			if($regpid!='')
				$addsql.= " AND b.regpid='$regpid'";
			
			if($pid!='')
				$addsql.= " AND b.pid='$pid'";
				
			if($nama!='')
				$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";
			
			
			if($romid=='')
			{
				$tpl->assign("JAVA","");
			}
			else
			{
				$tpl->assign("JAVA","<script language=\"javascript\">if (confirm('".$base->getLang('Cetak Hasil Pemeriksaan')." ?')) popFullScreen('?mod=radiologi_result&romid={$romid}&".MYSID."');</script>");
			}
			$tpl->assign(array(
				'TITLE_LIST_ORDER'	=>$base->getLang('List Order Rehabilitasi Medik (Data Lama)'),
				'AHREF'		=>'?mod=rehab_medik_detail&cmd=list_order_rehab&' . MYSID,
				'NO'								=>$base->getLang('No'),
				'NO_RM'							=>$base->getLang('No.RM'),
				'NO_REGISTRASI'			=>$base->getLang('No.Registrasi'),
				'NM_PASIEN'					=>$base->getLang('Nama Pasien'),
				'NO_ORDER'					=>$base->getLang('No.Order'),
				'JNS_PASIEN'				=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER'					=>$base->getLang('Tgl.Order'),
				'EDIT'							=>$base->getLang('Isi Diagnosa'),
//				'Penjamin'=>$base->getLang('penjamin'),
				'NAMA' =>$base->getlang('Nama'),
				'No.RM'=>$base->getlang('No Registrasi'),
				'pid'=>preg_replace("/\D/","",$this->get_var('pid')),
				'regpid'=>preg_replace("/\D/","",$this->get_var('regpid')),
				'nama'=>$this->get_var('nama'),
				'FIND'=>$base->getlang('Cari'),
				'TINDAKAN PESANAN'=>$base->getlang('Tindakan Pesanan'),
				'Diagnosa'=>$base->getlang('Diagnosa'),
				'SID'	=>MYSID
				));
      
			
			 
/*			$sql = "
					SELECT a.tgl_order AS tgl_order,a.diagnosa AS diagnosa,a.jmid AS jmid,b.pid AS pid,b.regpid AS regpid,b.is_inpatient AS is_inpatient,b.nama_bebas AS nama_bebas,b.ifirm_id AS ifirm_id,c.name_real AS name_real,c.sex AS sex,c.name_marga AS name_marga,e.tdkname AS tdkname, (SELECT d.name_short
							  FROM department d
							  WHERE d.did = b.current_dept_nr) AS deptname
							  , c.ifirm_id, f.ptiid, f.diagnosa, g.tdkname 
					FROM jangmed_order a
						 inner join regpatient b on (a.regpid=b.regpid
												 AND b.is_discharged = 'f'
												 AND b.is_perjanjian='f')
						 inner join person c on (b.pid=c.pid AND c.is_dead='f')
						 left join patient_tindakan_list d on (d.regpid=b.regpid
													   AND d.jmid=a.jmid)
						 left join poly_tdk_list e on (e.ptiid=d.ptiid) 
						 left join patient_tindakan_list f on (f.regpid=b.regpid) 
						 left join poly_tdk_list g on (g.ptiid=f.ptiid) 
					WHERE a.status='f'
						  AND a.did=(SELECT c.did FROM department c
							  WHERE c.dept_code='rehab')
							$addsql 
					ORDER BY a.tgl_order DESC
					";
*/					
			
			//erik 5 jan 2011
			$sql="SELECT * FROM (SELECT a.regpid,
						a.tgl_order AS tgl_order,
						a.diagnosa AS diagnosa,
						a.jmid AS jmid,
						b.pid AS pid,
						b.regpid AS regpid,
						b.is_inpatient AS is_inpatient,
						b.nama_bebas AS nama_bebas,
						b.ifirm_id AS ifirm_id,
						c.name_real AS name_real,
						c.sex AS sex,
						c.name_marga AS name_marga,
						e.tdkname AS tdkname,
						(SELECT d.name_short FROM department d WHERE TRUE $addsql  AND d.did = b.current_dept_nr) AS deptname 
						--g.tdkname AS tdkname
				--,f.diagnosa AS diagnosa2 
				FROM jangmed_order a
				INNER JOIN regpatient b on (a.regpid=b.regpid
				--AND b.is_discharged = 'f'
				AND COALESCE(a.is_finished,'f')='f'
				AND b.is_perjanjian='f')
				inner join person c on (b.pid=c.pid AND c.is_dead='f')
				left join patient_tindakan_list d on (d.regpid=b.regpid
				AND d.jmid=a.jmid)
				left join poly_tdk_list e on (e.ptiid=d.ptiid)
				--left join patient_tindakan_list f on (f.regpid=b.regpid)
				--left join poly_tdk_list g on (g.ptiid=f.ptiid)
				WHERE TRUE $addsql AND a.status='f'
				AND a.did=(SELECT c.did FROM department c
				WHERE c.dept_code='rehab')																
				union all
				SELECT b.regpid,
					b.reg_date AS tgl_order,
					'' AS diagnosa,0 AS jmid,b.pid AS pid,
					b.regpid AS regpid,b.is_inpatient AS is_inpatient,
					b.nama_bebas AS nama_bebas,b.ifirm_id AS ifirm_id,
					c.name_real AS name_real,
					c.sex AS sex,c.name_marga AS name_marga,'-' AS tdkname,d.name_short AS deptname
					--'' AS tdkname,'' AS diagnosa2 
				
				 FROM regpatient b INNER JOIN person c ON b.pid=c.pid INNER JOIN department d
				 ON b.current_dept_nr=d.did
				 WHERE TRUE $addsql AND b.current_dept_nr='23' AND b.is_discharged='f' 
				   AND b.regpid NOT IN (SELECT b.regpid FROM jangmed_order b )
				   AND b.regpid NOT IN (SELECT b.regpid FROM rehab_jangmed_order b)
				) XY ORDER BY XY.tgl_order DESC
			";	
				
	//		$base->db->debug = true;
			//print_r("<pre> $sql </pre>");
			$rs = $base->dbquery($sql);

			#echo $sql;
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
				}else{
				$tpl->assign('PREVNEXT','');
			}

			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => $base->getlang(''),
								'KOSONG' => $kosong
								));					
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}

			$num =(@intval($this->Q['row']))*15;
			$no=1;
			
			while(!$rs->EOF)
			{
				// echo"<pre>";
				//print_r($rs->fields);
				// echo"</pre>";
				//$img = '<a href="" onClick="NewWindow(\'?mod=patient_discharge&act_ref=rehab_medik&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" alt="'.$base->getLang('Pasien Selesai Rehabilitasi Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
				$img = '<a href="" onClick="NewWindow(\'?mod=rehab_medik1&cmd=fisio_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Rehabilitasi Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
				if($rs->fields['is_inpatient']=='t')
				{
						  $img_soap = '<a href="" onClick="NewWindow(\'print.php?mod=patient_ops&cmd=select_catper_bar&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\',\'kamar\',1024,850,\'yes\');return false;"><img src="images/icon/patient_report.gif" alt="'.$base->getLang('SOAP').'" width="18" height="18" border="0" align="absmiddle"></a>';
				}
				else
				{
						  $img_soap = '<a href="" onClick="NewWindow(\'?mod=patient_ops&cmd=select_diagnosa&page=soap&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\',\'kamar\',1024,850,\'yes\');return false;"><img src="images/icon/patient_report.gif" alt="'.$base->getLang('SOAP').'" width="18" height="18" border="0" align="absmiddle"></a>';
				}
				
                		$sql_diag = 'SELECT diagnosa ' .
                            			'FROM jangmed_order a '.
                            			"WHERE regpid = {$rs->fields['regpid']} AND ".
                               			'a.did=(SELECT c.did '.
                                      		'FROM department c '.
                                      		"WHERE c.dept_code='rehab') " .
                            			'ORDER BY tgl_selesai';
				
                		$imgnotify = '';
                		$rs_diag = $base->dbQuery($sql_diag);
                		while ($row = $rs_diag->fetchRow()) {
                    			if (trim($row['diagnosa']) != '') {
                        			$imgnotify = '<a href="" ' .
                                        	sprintf('onClick="NewWindow(\'?mod=rehab_medik1&cmd=list_hasil&regpid=%d&%s\',\'kamar\',\'600\',\'400\',\'yes\');' .'return false;"', $rs->fields['regpid'], MYSID) .'>'.'<img src="images/icon/data_medis.gif" alt="'.$base->getLang('Lihat Catatan Pemesanan').'" width="16" height="16" border="0" align="absmiddle"></a>&nbsp;&nbsp;&nbsp;';
                        			break;
                    			}
                		}

			
			if($rs->fields['jmid']==0)
				$ket_href="<a href=?mod=rehab_medik_order&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID.">".$vnama_pasien."</a>";
			else
				$ket_hrf="<a href=?mod=patient_view_admit&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID.">".$vnama_pasien."</a>";
			
			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			
			
            $url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
            $vnama_pasien = "<a href=\"{$url}\">{$vnama_pasien}</a>";
            
            $img_x = '<img src="images/icon/closed.gif" alt="'.$base->getLang('detail').'" width="18" height="18" border="0" align="absmiddle">';
			if($rs->fields['jmid']==0)
				$ket_href="<a href=?mod=tindakan_pasien_inap&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID." onclick=\"popFullScreen2(this.href);return false;\">".$img_x."</a>";
			else
				$ket_href="<a href=?mod=tindakan_pasien_inap&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID. " onclick=\"popFullScreen2(this.href);return false;\">".$img_x."</a>";	
			
			// iwenk(deon_tom@yahoo.com) 191007:			
			$sql ="SELECT b.tdkname FROM patient_tindakan a, poly_tdk_list b
				WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid'];
			$rs_tdk  = $base->dbQuery($sql);
			$c = count($rs_tdk->fields);
			$no=1;
			if($c>1){
				while(!$rs_tdk->EOF){
					// echo"<pre>";
					//print_r($rs_tdk->fields);
					// echo"</pre>";
					$tdkn .= "$no. ".$rs_tdk->fields['tdkname']."<br> ";
					$rs_tdk->moveNext();
					$no++;
				}
			}
			else
				$tdkn = $rs_tdk->fields['tdkname'];
						
			$sql ="SELECT a.diagnosa, b.tdkname FROM patient_tindakan_list a, poly_tdk_list b
				WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid'];
			$rs_diag = $base->dbQuery($sql);			
			$c2 = count($rs_diag->fields);
			
			$tdk_diag2 = '';
			$order_treat ='';
			$tdk_diag ='';
			if($c2>1){
				while(!$rs_diag->EOF)
				{					
					$tdk_diag .= $rs_diag->fields['tdkname'].", ";
					$diag = $rs_diag->fields['diagnosa'];
					$rs_diag->moveNext();
				}				

				//dipisah antara title tindakan dan detailnya
				//$tdk_diag2 .= $diag ."/ ". $tdk_diag;

				$tdk_diag2 .= $diag  . '<br />';
				$order_treat .=$tdk_diag;
			}
			else
			{
				$tdk_diag = $rs_diag->fields['diagnosa']."/ ". $rs_diag->fields['tdkname'];
				$tdk_diag = $rs_diag->fields['tdkname'];
			}
			// list roid			
			$tpl->assignDynamic('row',array(
      //          		'VPEN'  	 	 => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
	    			'VNO' 			 => $no+$num,
				'VNO_RM' 		 =>$this->get_medical_record_id($rs->fields['pid']),
				'VNO_REGISTRASI' =>$this->get_admit_id($rs->fields['regpid']),
				'VNM_PASIEN'     =>$vnama_pasien,//$ket_href
				'VTGL_ORDER' 	 =>$d->dbtstamp2string($rs->fields['tgl_order']),
				'VNO_ORDER' 	 =>$this->get_admit_id($rs->fields['jmid']),
				'VSEX' 			 =>"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\">",
				//'V_ROMID' 		 =>$rs->fields['jmid'],
				'VREGPID' 		 =>$rs->fields['regpid'],
				'VJNS_PASIEN'	 =>($rs->fields['is_inpatient'] == 't' ? $base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan') ." [{$rs->fields['deptname']}]"),
				'BGCOLOR'		 =>$bgcolor,
				'PRT'			 =>$print,
                'IMGNOTIFY'      => $imgnotify,
				'IMG'			 =>$img,
				'vdiag'			 => $rs->fields['diagnosa2'],
				'vtindak'		 =>$tdk_diag2,
				//'VTREAT'		 =>$tdkn,title="SOAP"
				'VTREAT'		 =>$order_treat,
				
				'IMG2'			 =>$img_soap,
				'IMG_CONS'			 => $ket_href,//	 '<a href="" title="" onClick="NewWindow(\'print.php?mod=patient_obat&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\',\'kamar\',1024,850,\'yes\');return false;"><img src="images/icon/closed.gif" alt="'.$base->getLang('SOAP').'" width="18" height="18" border="0" align="absmiddle"></a>',
				'IMG_ALKES'			 =>	 '<a href="" title="Medical Equipment Usage" onClick="popFullScreen2(\'print.php?mod=patient_alat&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');return false;"><img src="images/icon/module.gif" alt="'.$base->getLang('SOAP').'" width="18" height="18" border="0" align="absmiddle"></a>',

			));
			
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
				$no++;
			
			}
			
				$this->tpl = $tpl;
		}/*}}}*/ 

  function sub_rehab_list_order_edit($base)/*{{{*/
  {
    $regpid = @intval($this->get_var('regpid'));
    $pid = @intval($this->get_var('pid'));
    $d = new dateparse;
    $tpl = $base->_get_tpl('rehab_laporan_entry.html');
    $tpl->defineDynamicBlock('row');

    // disable page form
    if(($regpid<$base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!='0'))
    {
      $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
    }
    else
    {
      $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
    }
    $sql = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.jmid,
                    d.name_real,d.name_marga,d.sex,a.tgl_order,a.tgl_selesai,a.diagnosa,c.is_inpatient,
                    c.doctor_id AS doctor_rain,c.current_bed_nr,c.referrer_dr,c.referrer_internal_dr,
                    c.referrer_name,a.hsl_pemeriksaan
                    FROM jangmed_order a,regpatient c,person d
                    WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.regpid='$regpid'";
    //$sql = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
    $rs = $base->dbquery($sql);	
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
        if($rs->fields['referrer_dr']=='Dokter BMC')
        {
          $dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
        }
        elseif($rs->fields['referrer_dr']=='Dari Luar')
        {
         $dr_peminta = $rs->fields['referrer_name'];
        }
        else
        {
         $dr_peminta = $rs->fields['referrer_dr'];
         $ruang = "rawat Jalan";
        }
      }
  $tpl->assign('TITLE', $base->getLang('CATATAN HASIL PEMERIKSAAN REHABILITASI MEDIK') );
  $tpl->assign('NO_REG', $base->getLang('No. Registrasi') );
  $tpl->assign('NO_RM', $base->getLang('No. Rekam Medis') );
  $tpl->assign('INFO', $base->getLang('Info Ruang Inap') );
  $tpl->assign('NAME_PATIENT', $base->getLang('Nama Pasien') );
  $tpl->assign('TANGGAL', $base->getLang('Tanggal') );
  $tpl->assign('WAKTU', $base->getLang('Waktu') );
  $tpl->assign('CATATAN', $base->getLang('Catatan') );
  $tpl->assign('NAMA_OBAT', $base->getLang('Nama Obat') );
  $tpl->assign('DOKTER', $base->getLang('Dokter Peminta') );
  $tpl->assign('USE', $base->getLang('Gunakan Tanda Ini') );
  $tpl->assign('TUTUP', $base->getLang('Tutup') );
  $tpl->assign('SAVE', $base->getLang('Simpan') );
  $tpl->assign('RUANG_PEMINTA', $base->getLang('Ruang Peminta') );
  $tpl->assign('VRUANG', $ruang);
  $tpl->assign('NAME_DOKTER', $dr_peminta );
  $tpl->assign('DOC_ID',$_SESSION['userdata']->pid);
  $tpl->assign('JMID', $rs->fields['jmid']);
	$tpl->assign('SID',MYSID);
  $tpl->assign('URL', $base->kcfg['url'] );

  //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rs->fields['current_dept_nr']}'";
  //$rsj = $base->dbquery($sqlj);

  //$tpl->Assign(array(
  //    'SID'    => MYSID,
  //    'DIMGID' => $rsj->fields['dimgid'],
  //    'SIMG' => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&{SID}&tipe=png.png\');"'),
  //));

  $sqldept = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
              a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,
              date_part('month',b.reg_date) as month,
              date_part('year',b.reg_date) as year,
              (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
              (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
              c.name_formal
            FROM person a,regpatient b, department c
            WHERE
              b.regpid='{$regpid}' AND
              a.pid=b.pid AND
              b.current_dept_nr = c.did
              ";
  $rsdept = $base->dbquery($sqldept);
  $tpl->assign(array(
                'VNOREG' => $this->get_medical_record_id($rs->fields('pid')),
                'NOREG' => $this->get_admit_id($rs->fields('regpid')),
                'NAME_REAL' => $rs->fields('name_real')." ".$rs->fields('name_marga'),
                'NAME_FAMILY' => $rs->fields['name_family'],
                'VNORM' => $rs->fields['pid'],
                'KELAS' => $rs->fields['roomprefix'],
                'RUANG' => $rs->fields['room_prefix'],
                'BED' => $rs->fields['bed_prefix'],
                'DATENOW' => date('d-m-Y',time()),
                'TIMENOW' => date('H:i',time()),
                'REGPID' => $rs->fields['regpid'],
                'PID' => $rs->fields['pid'],
                'VPOLIKLINIK'=>$rsdept->fields['name_formal']
                                ));
	//buat sql dr ops_diagnosa
/*   $sql2 = "SELECT
      regpid, to_char(tgl_selesai,'HH24:MI') as jam, to_char(tgl_selesai,'YYYY-MM-dd') as tanggal, tester_id,diagnosa,hsl_pemeriksaan
      FROM jangmed_order WHERE tgl_selesai IS NOT NULL AND regpid='{$regpid}'";*/
		$sql2 = "SELECT 
			a.regpid, to_char(a.diag_date,'HH24:MI') as jam, to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, a.diagnosa, a.is_cat,a.img,a.odid
			FROM ops_diagnosa a
			WHERE a.regpid='$regpid'";
		
  $rs2 = $base->dbquery($sql2);

    if ($rs2->EOF)
        {
      $tpl->Assign('row','');
    }

     $i = 0;
    while (!$rs2->EOF)
    {
      $i++;
      $tpl->assignDynamic('row', array(
            'DATE' => $d->dbtstamp2string($rs2->fields['tanggal']),
            'TIME' => $rs2->fields['jam'],
            'NOTE' => $rs2->fields['diagnosa'],
            //'NAME_DOK' => $rs2->fields['tester_id'],
            'CHECKED' => ($rs2->fields['is_cat']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'',
            //'IMG' => $img,

    ));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
  }

    $this->tpl = $tpl;
    return;

  }/*}}}*/

		function sub_rehab_list_order_act($base)/*{{{*/
		{
      //$base->db->debug = true;
			$regpid = $this->get_var('regpid');
			$jmid = $this->get_var('jmid');
      $tgl_selesai = date("y-m-d H:i:s");
      $diagnosa ="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->P['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->P['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->P['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->P['diagnosa_p']."</td></tr></table>"; 
        
      //$result_note=

			$datenow = date('Y-m-d H:i:s', time());
			$record = array();
			$record['regpid']			= $this->Q['regpid'];
			$record['doctor_id']	= $this->P['doctor_id'];
			$record['diagnosa']		= $diagnosa;
			$record['diag_date']	= $datenow;
			$record['referrer_diag_date'] = $datenow;
			$record['modify_id']	= $_SESSION['userdata']->pid;
			$record['create_id']	= $_SESSION['userdata']->pid;
			$record['is_cat']			= $this->P['is_cat'];

			if($regpid)
			{
        $datenow = date('Y-m-d H:i:s', time());
        $tester_id = $_SESSION['userdata']->pid;

     if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
     {
          die("<script language=\"javascript\">alert(\"".$base->getLang('Harap mengisi diagnosa')." !\");window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
     }else{
				//insert in to ops_diagnosa 
				
						$base->kcfg['soft_error'] = true;
						$base->db->BeginTrans();

			$sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
			$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
			$ok =$base->dbquery($newsql);

			if($ok){//update jangmed
				$rec['tgl_selesai'] = $datenow;
				//$rec['status'] = 't';	
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['modify_time'] = $datenow;
					
				$sql1 = "SELECT * FROM jangmed_order WHERE jmid='".$this->Q['jmid']."'";
				$rs1 = $base->dbquery($sql1);
				$newsql1 = $base->db->getUpdateSQL($rs1,$rec);
				$ok1 =$base->dbquery($newsql1);
				
			}
				if(!$ok||!$ok1){
					$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
					$base->db->RollBackTrans();
				}else{
					$base->db->CommitTrans();
				}
         /* $sql = "UPDATE jangmed_order SET tgl_selesai='$datenow',tester_id=$tester_id,modify_id=$tester_id,modify_time='$datenow',hsl_pemeriksaan='$diagnosa'";
          $base->dbquery($sql);*/
    }

        die("<script language=\"javascript\">alert('".$base->getLang('Data sudah disimpan')."'); window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		
			}
		}/*}}}*/

    function sub_radiologi_result($base)/*{{{*/
    {
      $d = new DateParse;
      $regpid = $this->get_var('regpid');
      $romid = $this->get_var('romid');
      $tpl = $base->_get_tpl('radiologi_result.html');
	  $this->info_rs($base, $tpl);
      $sql_header = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,
										c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,c.referrer_internal_dr,referrer_name 
											FROM radiologi_order_mst a,regpatient c,person d 
											WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
      $rs = $base->dbquery($sql_header);
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				if($rs->fields['referrer_dr']=='Dokter BMC')
				{
					$dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
				}
				elseif($rs->fields['referrer_dr']=='Dari Luar')
				{
         $dr_peminta = $rs->fields['referrer_name']; 
				}
				else
				{
         $dr_peminta = $rs->fields['referrer_dr']; 
         $ruang = ""; 
				}
      }
      $tpl->assign(array(
              'VPID'				=>$rs->fields['pid'],
              'VREGPID'     =>$rs->fields['regpid'],
              'DOKTER_PEMINTA'     =>$dr_peminta,
              'RUANG'				=>$ruang,
              'DOCTOR_RAD'  =>$this->_get_doctor_name($base,$rs->fields['tester_id']),
              'VNO_PID'     =>$this->get_medical_record_id($rs->fields['pid']),
              'VNO_REGPID'  =>$this->get_admit_id($rs->fields['regpid']),
              'V_ROMID'     =>$this->get_admit_id($rs->fields['romid']),	
              'SEX'         =>$base->getLang($this->get_sex($rs->fields['sex'])),
              'UMUR'				=>$rs->fields['umurp'],
              'VNO_ROMID'   =>$rs->fields['romid'],
              'VNO_ROID'    =>$rs->fields['roid'],
              'NAMA_PASIEN'       =>ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
              'REF_NOTES'=>$rs->fields['diag_klinik'],
              'TGL'=>$d->dbtstamp2string($rs->fields['tgl_order'])
              )); 
      
      // Cari Jenis pemeriksaan radiologi
      $sql_rad="select b.jenis_periksa,a.diagnosa FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
      //die($sql_rad);
      $rs_rad = $base->dbquery($sql_rad);
      $jns ="";
      $jns_lkp ="";
      while (!$rs_rad->EOF)
      {
      $jns.=$rs_rad->fields['jenis_periksa']."<br>";
      $jns_lkp.=
              "<tr><td width=\"160\" valign=\"top\"><b>".$rs_rad->fields['jenis_periksa']."</b></td><td>: ".nl2br($rs_rad->fields['diagnosa'])."</td></tr>";
      $rs_rad->moveNext();
      }
      $tpl->assign(array(
          'JNS_PERIKSA'  => $jns,
          'JNS_LKP'  => "<table width=\"95%\" border=\"0\">".$jns_lkp."</table>"
          ));
  
      $this->tpl = $tpl;
    }/*}}}*/
	
	
	
	function sub_list_hasil_soap($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $regpid = @intval($regpid);
    $tpl = $base->_get_tpl('or_list_rb_soap.html');
		$tpl->defineDynamicBlock('row');

		// person info
		$sql = "SELECT a.name_real,a.name_marga,b.pid,b.nama_bebas FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'";
        $rs  = $base->dbQuery($sql);
		$pid = $rs->fields['pid'];
		$nama= (@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real']." ".$rs->fields['name_marga'];

		$tpl->assign(array(
				//'LIST'		=>$base->getLang('List Rehabilitasi Medik'),
				//'No. Registrasi'=>$base->getLang('No Registrasi'),
				//'No. Rekam Medis'=>$base->getLang('No. Rekam medis'),
				//'Nama Pasien'	=>$base->getLang('Nama pasien'),
				//'NO'						=>$base->getLang('No'),
				'TGL'						=>$base->getLang('Tanggal'),
				'WAKTU'					=>$base->getLang('jam'),
				'DIAGNOSA'			=>$base->getLang('DIAGNOSA AWAL'),
				'LAP'						=>$base->getLang('Laporan'),
				'ADDNEW'				=>$base->getLang('Order Baru'),
				'CLOSE'					=>$base->getLang('Tutup'),
				'VRM'						=>$this->get_medical_record_id($pid),
				'VREG'					=>$this->get_admit_id($regpid),
				//'VNAME'					=>$nama,
				//'REGPID'				=>$regpid,
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID
				));

			$sql="SELECT a.*,to_char(tgl_order,'HH24:MI') as jam,to_char(tgl_order,'YYYY-MM-dd') as tgl FROM jangmed_order a WHERE a.regpid='$regpid' AND a.did=(select did from department where dept_code='rehab') ORDER BY a.tgl_order ASC ";
			$rs = $base->dbquery($sql);

			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "".$base->getLang('Tidak ada data')." !";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KET' => $kosong
								));
			}
			else
			{
				$tpl->assign('KET','');
				$d = new DateParse;
			}
			$num =(@intval($this->Q['row']))*15;
			//$no=1;

			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
							//'VNO'				=> $no+$num,
							'VTGL'			=> $rs->fields['tgl'],
							'VWAKTU'		=> $rs->fields['jam'],
							'VDIAGNOSA'	=> $rs->fields['diagnosa'],
							//'JMID'			=> $rs->fields['jmid'],
							//'VLAP'			=> $rs->fields['status']=='t'?'Lihat Hasil':'Input',
							//'CMD'				=> 'diagnosa',
							));
			$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				//$no++;
			}
		 $this->tpl = $tpl;
  }/*}}}*/
	
	
	
	
	
	
    function sub_list_hasil($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $regpid = @intval($regpid);
    $tpl = $base->_get_tpl('or_list_rb.html');
		$tpl->defineDynamicBlock('row');
		
		// BEGIN HAEKAL : 13 November 2007
		// Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data 
		// Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
		if($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
		{
			$tpl->assign('DISABLE', 'onload="return disable_form(document.all);"');
		}
		else
		{
			$tpl->assign('DISABLE', '');
		}
		// END HAEKAL : 13 November 2007

		// person info
		$sql = "SELECT a.name_real,a.name_marga,b.pid,b.nama_bebas FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'";
        $rs  = $base->dbQuery($sql);
		$pid = $rs->fields['pid'];
		$nama= (@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real']." ".$rs->fields['name_marga'];

		$tpl->assign(array(
				'LIST'		=>$base->getLang('List Rehabilitasi Medik'),
				'No. Registrasi'=>$base->getLang('No Registrasi'),
				'No. Rekam Medis'=>$base->getLang('No. Rekam medis'),
				'Nama Pasien'	=>$base->getLang('Nama pasien'),
				'NO'						=>$base->getLang('No'),
				'TGL'						=>$base->getLang('Tanggal'),
				'WAKTU'					=>$base->getLang('jam'),
				'DIAGNOSA'			=>$base->getLang('DIAGNOSA AWAL'),
				'LAP'						=>$base->getLang('Laporan'),
				'ADDNEW'				=>$base->getLang('Order Baru'),
				'ADDNEW2'				=>$base->getLang('Order Baru'),
				'CLOSE'					=>$base->getLang('Tutup'),
				'VRM'						=>$this->get_medical_record_id($pid),
				'VREG'					=>$this->get_admit_id($regpid),
				'VNAME'					=>$nama,
				'REGPID'				=>$regpid,
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID,			
				'ANDA_TIDAK_BISA_MENAMBAHKAN_RUANG_MEDIK'		=>$base->getLang('Anda tidak bisa menambahkan rehab medik'),
				'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
				'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'					=>$base->getLang('Silahkan hubungi bagian keuangan'),	
				));

			$sql="SELECT a.*,to_char(tgl_order,'HH24:MI') as jam,to_char(tgl_order,'YYYY-MM-dd') as tgl FROM jangmed_order a WHERE a.regpid='$regpid' AND a.did=(select did from department where dept_code='rehab') ORDER BY a.tgl_order ASC ";
			$rs = $base->dbquery($sql);

			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "".$base->getLang('Tidak ada data')." !";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KET' => $kosong
								));
			}
			else
			{
				$tpl->assign('KET','');
				$d = new DateParse;
			}
			$num =(@intval($this->Q['row']))*15;
			$no=1;

			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
							'VNO'				=> $no+$num,
							'VTGL'			=> $rs->fields['tgl'],
							'VWAKTU'		=> $rs->fields['jam'],
							'VDIAGNOSA'	=> $rs->fields['diagnosa'],
							//'JMID'			=> $rs->fields['jmid'],
							//'VLAP'			=> $rs->fields['status']=='t'?'Lihat Hasil':'Input',
							//'CMD'				=> 'diagnosa',
							));
			$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
		 $this->tpl = $tpl;
  }/*}}}*/

    function sub_add_rehab($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('real_order_rb.html');
      $d = new DateParse();
      
      $regpid = $this->get_var('regpid');		
      if ($regpid == '')
      {
        $this->tpl = $base->getMessagePage('Harap memilih pasien.');
        return;
      }
      $regpid = @intval($regpid);
      
      $nama=$base->dbGetOne("SELECT a.name_real FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'")." ".$base->dbGetOne("SELECT a.name_marga as name FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'");
      
      $tpl->assign(array(
            'TITLE'			=>$base->getLang('Order Rehabilitasi Medik'),
            'TITLE_P'		=>$base->getLang('Registrasi Rehabilitasi Medik'),
			'Nama'			=>$base->getLang('nama'),
			'No.Rekam Medis'=>$base->getLang('no. rekam medis'),
			'No.Registrasi'	=>$base->getLang('no registrasi'),
			'Tanggal'		=>$base->getLang('Tanggal'),
			'Diagnosa Klinik'=>$base->getLang('Diagnosa Klinik'),
			'Tutup'			=>$base->getLang('tutup'),
            'VTGL'			=>$base->getLang(date("F d Y")),
            'VNORM'			=>$this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'")),
            'VREGPID'		=>$this->get_admit_id($regpid),
            'VNM'				=>$nama,
            'REGPID'		=>$regpid,
            'PID'				=>$this->get_var('pid'),
            'SID'				=>MYSID
            ));
      
      $this->tpl = $tpl;
    }/*}}}*/
    
    //add rawat patient jalan
    function sub_act_add($base)/*{{{*/
    {
		$d = new DateParse();
		$regpid 			= $this->get_var('regpid');
		$pid				= $this->get_var('pid');
		$rec['regpid']		= $regpid;
		$rec['status']		= 'f';
		$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
		$rec['diagnosa']	= $this->get_var('cat');
      
		$sql	= "select * from jangmed_order where jmid = -1";
		$rs		= $base->dbquery($sql);
		$sql_reg	= $base->db->getInsertSql($rs,$rec);

		$ok = $base->dbquery($sql_reg);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
      
		if($ok)
		{
			$base->db->commitTrans();
		}	
		else	
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
		
			$this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Ada Kesalahan pengisian form')." !\");window.location.replace(\"?mod=rehab_medik1&tipe=6&cmd=add_rehab&regpid=".$regpid."&pid=".$pid."\");</script>");
		}
      
		die("<script language='javascript'>window.location.replace('?mod=rehab_medik1&cmd=list_hasil&regpid=$regpid&pid=$pid&".MYSID."');</script>");
    }/*}}}*/
	
    function sub_discharged($base)/*{{{*/		
    {	
      $regpid = $this->get_var('regpid');
      $jmid		= $this->get_var('jmid');
      
      $tpl = $base->_get_tpl('patient_discharge_auth.html');
      //check pass
      $upass = md5($this->P['pass']);
      $sql = "SELECT login_id FROM web_users
        WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
      $cek = $base->dbGetOne($sql);
      if ($this->P['dologin'] != '') //proses
      {
        if ($cek != '') //okay
        {
          $rs1=true;
          $base->kcfg['soft_error'] = true;
          $base->db->BeginTrans();
          
          if($base->dbgetOne("SELECT is_inpatient FROM regpatient WHERE regpid='$regpid'")=='f'){//pasien rawat jalan
            $sql1 = "UPDATE regpatient 
								 SET 
								 		is_discharged='t', 
										discharge_date=NOW(),
										modify_id = '{$_SESSION['userdata']->pid}',
										discharge_by = '{$_SESSION['userdata']->pid}',
										is_in_dept = 'f',
										reg_status = '{$this->P['reg_status']}'
								 WHERE 
								 		regpid='{$regpid}' OR parent_regpid='{$regpid}'";
                    
            $rs1 = $base->dbquery($sql1);
          }
          $sql2="UPDATE jangmed_order SET status='t',modify_id='{$_SESSION['userdata']->pid}',modify_time=NOW()  where jmid=".$jmid;
          $rs2 = $base->dbquery($sql2);
          
          if($rs1&&$rs2)
          {
            $base->db->CommitTrans();
            
            die("<script language='javascript'>window.close();window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');	</script>");
            
          }
          else
          {
            $this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
            $base->db->RollBackTrans();
          }
        }
        else
        {
          $this->errormsg = $base->getLang('Password salah.');
        }
      }
      $tpl->assign(array(
            'PID' => $this->Q['pid'],
            //'V_ROMID' => $romid,
            'ALERTMSG' => $base->getLang('Pasien Selesai Rehabilitasi Medik'),
            'REGPID' => $this->Q['regpid'] . '&'. MYSID,
            'TITLE' => $base->getLang('Autorisasi'),
            'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
            'REASON' => $base->getLang('Alasan Keluar'),
            'ENTER' => $base->getLang('Password Autorisasi'),
            'CLOSE' => $base->getLang('Batal'),
            'VACT_REF' =>'discharged',
            'HREF' =>'rehab_medik1&cmd=discharged&jmid='.$jmid,
            'ERRMSG' => $this->errormsg
            ));
      $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_statistik_search($base)/* {{{ */
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("statistik_search.html"); // senin
		$dp = new dateparse;
		if(!empty($this->P))
		{
			$date['dd'] = $this->P['dd'];
			$date['mm'] = $this->P['mm'];
			$date['yy'] = $this->P['yy'];
			$date['dd2'] = $this->P['dd2'];
			$date['mm2'] = $this->P['mm2'];
			$date['yy2'] = $this->P['yy2'];
		}
		else
		{
			$date['dd'] = date('d');
			$date['mm'] = date('m');
			$date['yy'] = date('Y');
			$date['dd2'] = date('d');
			$date['mm2'] = date('m');
			$date['yy2'] = date('Y');
		}
		
		if($this->get_var('ket')=='patient')
		{
			$chec_p='CHECKED';
			$chec_d='';
		}	
		else
		{
			$chec_d='CHECKED';
			$chec_p='';
		}
		
			
		$ptiid = $this->get_var('ptiid');
		$sql = "SELECT a.tdkname,a.ptiid 
				FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b 
				where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid and b.did=23 
				ORDER BY LOWER(b.subname),lower(a.tdkname)";
		$rs = $base->dbquery($sql);
		$combo = $rs->getMenu2('ptiid',$ptiid,true,false,0,'');
		//$combo = $this->_get_combo_group($base,$rs);
		
		$mod = $this->get_var('mod');
		if(($mod=='rehab_medik_statistik_search_nh')||($mod=='rehab_medik_statistik_result_nh')){
			$mod_result = 'rehab_medik_statistik_result_nh';
		}else{
			$mod_result = 'rehab_medik_statistik_result';
		}
		
		if(($mod=='rehab_medik_statistik_search')||($mod=='rehab_medik_statistik_search_nh')){
			$save_to_excel = '';
		}else{
			$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rehab_medik_statistik_result_aja2&dd='.$this->get_var('dd').'&mm='.$this->get_var('mm').'&yy='.$this->get_var('yy').'&dd2='.$this->get_var('dd2').'&mm2='.$this->get_var('mm2').'&yy2='.$this->get_var('yy2').'&ket='.$this->get_var('ket').'&ptiid='.$this->get_var('ptiid').'&doSearch=Lihat&is_excel=1&'.MYSID.'\');"  class="btn btn-default">
		<input type="button" value = "Print" onClick="popFullScreen(\'print_no_style.php?mod=rehab_medik_statistik_result_aja2&dd='.$this->get_var('dd').'&mm='.$this->get_var('mm').'&yy='.$this->get_var('yy').'&dd2='.$this->get_var('dd2').'&mm2='.$this->get_var('mm2').'&yy2='.$this->get_var('yy2').'&ket='.$this->get_var('ket').'&ptiid='.$this->get_var('ptiid').'&doSearch=Lihat&is_excel=2&'.MYSID.'\');"  class="btn btn-default">

			';
		}
		$tpl->assign(array(
		'EXCEL'	=> $save_to_excel,
		'mod_result' => $mod_result,
		
		'DD'	=> $dp->get_combo_option_date($date['dd']),
		'MM'	=> $dp->get_combo_option_month_long($date['mm']),
		'YY'	=> $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
		'DD2'	=> $dp->get_combo_option_date($date['dd2']),
		'MM2'	=> $dp->get_combo_option_month_long($date['mm2']),
		'YY2'	=> $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),
		'CHECK1'	=> $check1,
		'CHECK2'	=> $check2,
		'VCOMBO'	=> $combo,
		'Pemeriksaan'=>$base->getlang('Laporan Per Item'),
		'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
		'Sampai'=>$base->getlang('Sampai'),
		'Pilihan'=>$base->getlang('Pilihan urutkan berdasarkan'),
		'Per Patient'=>$base->getlang('Per Patient'),
		'Per Date'=>$base->getlang('Per Date'),
		'Lihat'=>$base->getlang('Lihat'),
		'checked_p'=>$chec_p,
		'checked_d'=>$chec_d,
		'Tindakan'	=>$base->getlang('Tindakan'),
		'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}/* }}} */
	
	function _get_combo_group($base,$rs)/* {{{ */
	{
		if($rs->EOF)
		{
			return '<select name="ptiid" style="width:160" class="textbox"><option>[no data]</option></select>';
		}
		$i = 0;
		while(!$rs->EOF)
		{
			if($rs->fields['ptiid']==$this->get_var('ptiid')) $selected="selected";
			else $selected = "";

			$new_group = $rs->fields['subname'];
			if($i < 1)
			{
				$group = $new_group;
				$option = '<option value="'.$rs->fields['ptiid'].'" '.$selected.'>'.$rs->fields['tdkname'].'</option>';
				$rs->movenext();
				$i++;
				continue;
			}
			if($new_group != $group) // ganti group
			{
				$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>';
				$option = '';
				$group = $new_group;
			}
			$option .= '<option value="'.$rs->fields['ptiid'].'" '.$selected.'>'.$rs->fields['tdkname'].'</option>';
			$rs->movenext();
			$i++;
		}
		$opt_group .= '<optgroup label="'.$group.'">'.$option.'</optgroup>';
		$combo_rehab = '<select name="ptiid" style="" class="textbox">'.$opt_group.'</select>';
		return $combo_rehab;
	}/* }}} */
	
	function sub_statistik_result($base)/* {{{ */
	{
		#if($_SESSION['userdata']->pid==1)$base->db->debug=true;
		$vb=$this->get_var('ket');
		$tdk_p = $this->get_var('ptiid');
		$is_excel = $this->get_var('is_excel');
        $ptiid = $this->get_var('ptiid');
	//var_dump($is_excel);
		if ($is_excel == "1") 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			if($vb=='patient')
				$tpl = $base->_get_tpl('statistik_rehab_result.html');
			else
				$tpl = $base->_get_tpl('statistik_rehab_result2.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
			$print = "";
		}
		else if($is_excel == "2")
		{
			 if($vb=='patient')
                                $tpl = $base->_get_tpl('statistik_rehab_result.html');
                        else
                                $tpl = $base->_get_tpl('statistik_rehab_result2.html');
			$print = "<script>window.print();window.close();</script>";
		}
		else
		{
			$tpl = $base->_get_tpl('statistik_rehab_result.html');
			$print = "";
			/*if($vb=='patient')
				$tpl = $base->_get_tpl('statistik_rehab_result.html');
			else
				$tpl = $base->_get_tpl('statistik_rehab_result2.html');*/
		}
		$tpl->defineDynamicBlock('row');
		if($ptiid!='')
            $SQLptiid = " AND A.ptiid=".$ptiid;
        
	    $sql="SELECT A.ptiid,A.regpid,C.name_real,C.date_birth,C.sex,TO_CHAR(A.tgl_tindakan,'D,DD/MM/YYYY') AS tgl_tindakan,
				   B.is_inpatient,C.pid,D.tdkname 
			FROM rehab_medik_tindakan_list A
				INNER JOIN regpatient B ON A.regpid=B.regpid
				INNER JOIN person C ON B.pid=C.pid 
				INNER JOIN poly_tdk_list D ON A.ptiid=D.ptiid 
				INNER JOIN department E ON B.current_dept_nr=E.did 
			WHERE date(A.tgl_tindakan) BETWEEN '".$this->get_var('yy')."-".$this->get_var('mm')."-".$this->get_var('dd')."' 
			  AND '".$this->get_var('yy2')."-".$this->get_var('mm2')."-".$this->get_var('dd2')."' ".$SQLptiid." 
			  --AND ((A.paket_parent_ptid IS NULL) OR (A.jml_tdk_paket IS NOT NULL AND A.paket_parent_ptid IS NOT NULL))
			  AND A.is_confirmed='t' --AND A.is_paket_closed='t' 
        ";

			  
	    if($tdk_p != '')
		{
			$sql .= "AND A.ptiid ={$tdk_p} ";
		}
		
		if($vb=='patient')
		{
			$sql .= "ORDER BY C.name_real";
		}
		else
		{
			$sql .= "ORDER BY A.tgl_tindakan";
		}
		
		//echo "<pre>$sql</pre>";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="11">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
		
			$hari=substr($rs->fields['tgl_tindakan'],0,1);
			switch($hari)
			{
				case 1 : $nama_hari=''.$base->getLang('Minggu').'';
						 break;
				case 2 : $nama_hari=''.$base->getLang('Senin').'';
						 break;
				case 3 : $nama_hari=''.$base->getLang('Selasa').'';
						 break;
				case 4 : $nama_hari=''.$base->getLang('Rabu').'';
						 break;
				case 5 : $nama_hari=''.$base->getLang('Kamis').'';
						 break;
				case 6 : $nama_hari=''.$base->getLang('Jumat').'';
						 break;
				case 7 : $nama_hari=''.$base->getLang('Sabtu').'';
						 break;
			}
			
			$tgl_=substr($rs->fields['tgl_tindakan'],2,10);
			$hari_tgl=$nama_hari . ', ' . $tgl_;
		
		
			// ================= BEGIN HITUNG UMUR ================== //
			
			$array2=explode('-',$rs->fields['date_birth']);
			$a2=0;
    		while(list($key2,$val2)=each($array2))
    		{
      			$tanggal2[$a2]=$val2; 
				if(ereg('^0',$tanggal2[$a2]))
					$tanggal2[$a2]=substr($tanggal2[$a2],1,1);
			
				$a2+=1; 
    		}
	
			$th=date('Y');
			$bl=date('n');
			$dy=date('j');
			
			$now=$dy+($bl*30)+($th*365);
			$msk_kerja=$tanggal2[2]+($tanggal2[1]*30)+($tanggal2[0]*365);
			$sel=$now-$msk_kerja;
			
			if($sel>=365)
			{
				$sel2=intval($sel/365);
				$sel2.=' thn';
			}
			else
			{
				$sel2=intval($sel/30);
				$sel2.=' bln';
			}			
			
			// ================== END HITUNG UMUR ====================== //
			
			
			$is_in=$rs->fields['is_inpatient'];
			if($is_in=='t')
				$is_inp='RI';
			else
				$is_inp='RJ';
			
			$vnama = $rs->fields['name_real'];
			$vjumlah = $rs->fields['jum'];
			$total += $vjumlah;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VNAMA'		=> $vnama,
				'vtgl'		=> $hari_tgl,
				'VJUMLAH'	=> $vjumlah,
				'vdiag'		=> '-',
				'vcmr'		=> '-',
				'vtin'		=> $rs->fields['tdkname'],
				'umr'		=> $sel2,
				'sex'		=> $rs->fields['sex'],
				'vket'		=> $is_inp,
				'VMRN'		=> $this->get_medical_record_id($rs->fields['pid']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		
		$info = " &nbsp;&nbsp;&nbsp;&nbsp;".$base->getLang('periode')." : ".$this->P['dd']."-".$this->P['mm']."-".$this->P['yy']." ".$base->getLang('sampai ')." ".$this->P['dd2']."-".$this->P['mm2']."-".$this->P['yy2'];
		$tpl->assign(array(
			'NAMA'		=> $base->getLang('Nama Pasien'),
			'TOTAL'		=> $total,
			'INFO'		=> $info,
		));		
		
		
		$tpl->assign(array(
			'MRN'=>$base->getlang('MRN'),
			'NAMA'=>$base->getlang('Nama Pasien'),
			'TGL'=>$base->getlang('Hari/Tanggal'),
			'DIAG'=>$base->getlang('Diagnosa'),
			'SEX'=>$base->getlang('SEX'),
			'KET'=>$base->getlang('RJ/RI'),
			'UMR'=>$base->getlang('UMUR'),
			'CR'=>$base->getlang('CHARGE SHEET'),
			'TIN'=>$base->getlang('Tindakan'),
		'PRINTJS' => $print,
			));
			
		$this->tpl = $tpl;
	}/* }}} */
	
	function sub_statistik_search_all($base)
	{
		$tpl = $base->_get_tpl('statistik_search_all.html');
		$dp = new dateparse;
		
		if(!empty($this->P))
		{
			$date['dd'] = $this->P['dd'];
			$date['mm'] = $this->P['mm'];
			$date['yy'] = $this->P['yy'];
			$date['dd2'] = $this->P['dd2'];
			$date['mm2'] = $this->P['mm2'];
			$date['yy2'] = $this->P['yy2'];
		}
		else
		{
			$date['dd'] = date('d');
			$date['mm'] = date('m');
			$date['yy'] = date('Y');
			$date['dd2'] = date('d');
			$date['mm2'] = date('m');
			$date['yy2'] = date('Y');
		}
		$mod = $this->get_var('mod');
		$inp = $this->get_var('inp', 'f');
		if(($mod=='rehab_medik_statistik_search_all_nh')||($mod=='rehab_medik_statistik_result_all_nh')){
			$mod_result = 'rehab_medik_statistik_result_all_nh';
		}else{
			$mod_result = 'rehab_medik_statistik_result_all';
		}
		
		if(($mod=='rehab_medik_statistik_search_all')||($mod=='rehab_medik_statistik_search_all_nh')){
			$save_to_excel = '';
		}else{
			$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rehab_medik_statistik_result_aja&dd='.$this->get_var('dd').'&mm='.$this->get_var('mm').'&yy='.$this->get_var('yy').'&dd2='.$this->get_var('dd2').'&mm2='.$this->get_var('mm2').'&yy2='.$this->get_var('yy2').'&doSearch=Lihat&is_excel=1&inp='.$inp.'&'.MYSID.'\');"  class="btn btn-default">';
		}
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		'DD'	=> $dp->get_combo_option_date($date['dd']),
		'MM'	=> $dp->get_combo_option_month_long($date['mm']),
		'YY'	=> $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
		'DD2'	=> $dp->get_combo_option_date($date['dd2']),
		'MM2'	=> $dp->get_combo_option_month_long($date['mm2']),
		'YY2'	=> $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),
		'mod_result' 	 => $mod_result,
    # 'Pemeriksaan'    => ($inp=='t')? $base->getlang('Pemeriksaan Rawat Inap') : $base->getlang('Pemeriksaan Rawat Jalan'),
    'Pemeriksaan'    => $base->getlang('Laporan Pemeriksaan'),
		'Period_Tanggal' => $base->getlang('Periode Tanggal'),
		'Lihat'			 => $base->getlang('Lihat'),
		'Sampai'		 => $base->getlang('Sampai'),
		'vinp' => $inp,

    'ch1' => $inp == 'f' ? 'checked' : '',
    'ch2' => $inp == 't' ? 'checked' : '',
    'ch3' => $inp == 'all' ? 'checked' : '',

		'SID'	=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_statistik_result_all($base)
	{
		$is_excel = $this->get_var('is_excel');
		$inp = $this->get_var('inp');
    if($inp<>'all') $addsql = " AND rg.is_inpatient='{$inp}'";
		#$base->db->debug = true;
		//if($_SESSION['userdata']->pid==2) $base->db->debug = false; # debug
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			$tpl = $base->_get_tpl('statistik_rehab_result_all.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('statistik_rehab_result_all.html');
		}
		$tpl->defineDynamicBlock('row');
		
		/*
		$sql = "SELECT a.subname, a.tdkname, a.ptiid, (a.jumlah+count(b.ptid)) as jumlah
						FROM (SELECT b.subname, a.tdkname, a.ptiid, count(c.ptid) as jumlah
								 FROM poly_tdk_list a
											JOIN poly_tdk_sub b ON a.ptsid=b.ptsid
											LEFT JOIN (SELECT a.ptiid, a.ptid, a.tgl_tindakan
																FROM patient_tindakan a, regpatient b
																WHERE a.regpid=b.regpid AND b.is_inpatient='{$inp}') c ON c.ptiid=a.ptiid 
																			AND date(c.tgl_tindakan) between '".$this->get_var('yy')."-".$this->get_var('mm')."-".$this->get_var('dd')."' 
																																		and '".$this->get_var('yy2')."-".$this->get_var('mm2')."-".$this->get_var('dd2')."'
								 WHERE b.did=23 
								 GROUP BY b.subname, a.tdkname, a.ptiid) a     
								 LEFT JOIN (SELECT a.ptiid, a.ptid, a.tgl_tindakan
													 FROM rehab_medik_tindakan_list a, regpatient b 
													 WHERE a.regpid=b.regpid AND b.current_dept_nr=23 AND b.is_inpatient='{$inp}') b ON b.ptiid=a.ptiid 
													 			AND date(b.tgl_tindakan) between '".$this->get_var('yy')."-".$this->get_var('mm')."-".$this->get_var('dd')."' 
																														and '".$this->get_var('yy2')."-".$this->get_var('mm2')."-".$this->get_var('dd2')."'
						GROUP BY a.subname, a.tdkname, a.ptiid, a.jumlah
						ORDER BY a.tdkname";*/
		//COUNT(rd.ptid) > 1 cek paket jika memenuhi maka COUNT(rd.ptid)-1 karena ptid paret tidak dihitung
		/*$sql = "SELECT b.subname,a.tdkname,
						(SELECT (CASE WHEN COUNT(rd.ptid) > 1 THEN COUNT(rd.ptid)-1 ELSE COUNT(rd.ptid) END) as jml FROM rehab_medik_tindakan_list rd,regpatient rg
						 WHERE rd.ptiid=a.ptiid AND rd.is_confirmed='t' 
						 AND date(rd.tgl_tindakan) between '".$this->get_var('yy')."-".$this->get_var('mm')."-".$this->get_var('dd')."' 
						 and '".$this->get_var('yy2')."-".$this->get_var('mm2')."-".$this->get_var('dd2')."'
						 and rd.regpid=rg.regpid AND rg.is_inpatient='{$inp}'
						 ) as jumlah 
				FROM poly_tdk_list a JOIN poly_tdk_sub b ON ( a.ptsid=b.ptsid AND b.did=23)";*/
		$yy = $this->get_var('yy');
		$mm = $this->get_var('mm');
		$dd = $this->get_var('dd');
		$yy2 = $this->get_var('yy2');
		$mm2 = $this->get_var('mm2');
		$dd2 = $this->get_var('dd2');
		//query na rada aneh, tp da ngadetek lanjutan tindakanna rada susah, 
		//soalna begieu : ciri tindakan biasa -> paket_parent_ptid IS NULL AND jml_tdk_paket IS NULL
		//ciri pengali paket juga sama -> paket_parent_ptid IS NULL AND jml_tdk_paket IS NULL tapi saregpid sama header pake nu paket_parent_ptid IS NOT NULL AND jml_tdk_paket IS NOT NULL  
		//tah jd bentrok, kieu weh jadina
		/*$sql = "SELECT b.subname,a.tdkname, t.jml as jumlah
				FROM poly_tdk_list a 
				INNER JOIN poly_tdk_sub b ON ( a.ptsid=b.ptsid AND b.did=23)  
				LEFT JOIN (SELECT t.ptiid, sum(t.jml) as jml 
				FROM (SELECT rd.ptiid, rd.regpid,  
							(CASE WHEN COUNT(rd.ptid)>1 THEN 
							   (SELECT  COUNT(x.ptid) 
							   FROM rehab_medik_tindakan_list x,regpatient y
								WHERE x.is_confirmed='t' 
								AND date(x.tgl_tindakan) between date('".$yy."-".$mm."-".$dd."') and date('".$yy2."-".$mm2."-".$dd2."') 
								and x.regpid=y.regpid AND y.is_inpatient='{$inp}' 
								and (x.paket_parent_ptid IS NOT NULL AND x.jml_tdk_paket IS NULL) 
								and x.ptiid = rd.ptiid and x.regpid=rd.regpid)
							ELSE
							   COUNT(rd.ptid) 
							END) as jml 
					  FROM rehab_medik_tindakan_list rd,regpatient rg
					  WHERE rd.is_confirmed='t' 
					  and date(rd.tgl_tindakan) between date('".$yy."-".$mm."-".$dd."') and date('".$yy2."-".$mm2."-".$dd2."') 
					  and rd.regpid=rg.regpid AND rg.is_inpatient='{$inp}' 
					  GROUP BY rd.ptiid, rd.regpid ) t 
				GROUP BY t.ptiid) t ON a.ptiid=t.ptiid";*/
		//masih beda cenah sama per item, jd querynya diganti deui we ah
		$sql = "SELECT b.subname, pt.ptiid, pt.tdkname, count(rd.ptid) as jumlah, COALESCE(pt.jml_tdk_rehab,0) as jml_tdk_rehab
				FROM rehab_medik_tindakan_list rd 
					INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
					INNER JOIN poly_tdk_list_sub ptls ON pt.ptiid = ptls.ptiid 
					INNER JOIN poly_tdk_sub b ON ( ptls.ptsid=b.ptsid AND b.did=23)
					INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
					INNER JOIN person p ON rg.pid = p.pid 
				WHERE rd.is_confirmed='t' 
				  AND date(rd.tgl_tindakan) between date('".$yy."-".$mm."-".$dd."') and date('".$yy2."-".$mm2."-".$dd2."') 
				  --AND rg.is_inpatient='{$inp}' 
          {$addsql}
				  AND ((rd.paket_parent_ptid IS NULL AND rd.jml_tdk_paket IS NULL) OR (rd.jml_tdk_paket ISNULL AND rd.paket_parent_ptid IS NOT NULL))
				GROUP BY b.subname, pt.ptiid, pt.tdkname, pt.jml_tdk_rehab
				ORDER BY pt.tdkname ";
		//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) $tpl->assign('row','<tr><td>Data kosong</td></tr>');
		$no = 1;
		while(!$rs->EOF)
		{
			$new_group = $rs->fields['subname'];
			if($group != $new_group)
			{
				$tpl->assignDynamic('row',array(
					'VNO2'		=> '',
					'VNAMA2'	=> '<td colspan="4"><strong>'.$rs->fields['subname'].'</strong></td>',
					'VJUMLAH2'	=> '',
					'VJML_TDK'	=> '',
				));
				$group = $new_group;
			}
			else
			{
				$total2 += $rs->fields['jumlah'];
				
				if($rs->fields['jumlah']==0) $jumlah = '-';
				else $jumlah = $rs->fields['jumlah'];
				$jumlah_tdk = (integer)$jumlah * $rs->fields['jml_tdk_rehab'];
				$total3 += $jumlah_tdk;
				$urldet = "?mod=rehab_medik_nomenu&cmd=detail_pemeriksaan&ptiid=".$rs->fields['ptiid']."&inp=".$inp."&dd=".$dd."&mm=".$mm."&yy=".$yy."&dd2=".$dd2."&mm2=".$mm2."&yy2=".$yy2;
		
				$tpl->assignDynamic('row',array(
				'VNO2'		=> '<td align="center">'.$no.'</td>',
				'VNAMA2'	=> '<td>'.$rs->fields['tdkname'].'</td>',
				'VJUMLAH2'	=> '<td align="center"><a onclick="popFullScreen(this.href);return false;" href="'.$urldet.'" >'.$jumlah.'</a></td>',
				'VJML_TDK'	=> '<td align="center">'.$jumlah_tdk.'</td>',
				));				
				$rs->movenext();
				$no++;
			}
			$tpl->parseConcatDynamic('row');
		}
		$tpl->assign(array(
		'TOTAL2'	=> $total2,
		'TOTAL3'	=> $total3,
		'NAMA2'		=> $base->getlang('Tindakan'),
		'Jumlah'	=>$base->getlang('Jumlah'),
		'Total'		=>$base->getlang('Total'),
		'SID'		=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_fisio_finish($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_fisio_finish_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid='".$regpid."'";
		$did = $base->dbGetOne($sql);
		
		if($did==23)
		{
			$combo_reason = '
						<select class="textbox" name="reg_status" onChange="return select_ubah();">
							<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
							<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
							<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
							<option value="dead">'.$base->getlang('Meninggal').'</option>
							<option value="refusal">Refusal</option>
							<option value="referral">Referral</option>
						</select>';
			$disp_reason = '';
		}
		else
		{
			$combo_reason = '';
			$disp_reason = 'none';
		}
		
		$tpl->assign(array(
			'ALERTMSG'	=> $msg,
			'ERRMSG'		=> '',
			'TITLE'			=> $base->getLang('Autorisasi'),
			'ENTER'			=> $base->getLang('Password'),
			'REASON'		=> $base->getLang('Alasan Keluar'),
			'VREASON'		=> $combo_reason,
			'LOGIN'			=> $base->getLang('&nbsp;OK&nbsp;'),
			'CLOSE'			=> $base->getLang('Batal'),
			'VACT_REF'	=> 'rehab_medik',
			'JMID'			=> $jmid,
			'PID'				=> $pid,
			'REGPID'		=> $regpid,
			'DISP_REA'	=> $disp_reason,
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_finish($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=rehab_medik1&cmd=fisio_finish&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&msg=Please Enter The Correct Password');</script>");
		}
		
		if($jmid == 0) // keluarkan pasien poly rehab medik
		{
			$sqlu = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='".$regpid."'";
		}
		else // order tindakan selain dari poly rehab medik
		{
			$sqlu = "UPDATE jangmed_order SET is_finished='t' WHERE jmid='".$jmid."'";
		}
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
		else
			$base->db->rollBackTrans();
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/
	
	function sub_list_order_rehab_dev($base)/*{{{*/
	{
		#if ( $this->S['userdata']->pid==1) $base->db->debug = true;
		//$base->db->debug = true;
		$printx = $this->get_var('print');
		
		if($printx==1){
			$tpl = $base->_get_tpl('rehab_list_order_dev_print.html');
		}else{
			$tpl = $base->_get_tpl('rehab_list_order_dev.html');
		}
		
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');
		$regpid = $this->get_var('regpid');  
		$no_reg = $this->get_var('no_reg');
		$is_inp = $this->get_var('is_inp');
		$ifirm_id = $this->get_var('ifirm_id');
		$kategori = $this->get_var('kategori');

		//coding icep 9-4-12
		$pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
		if($this->get_var('pid') != '')
		{
			$no_id = substr($pid,0,-9);
			if($no_id == '9000')
			{
				$rm_pas = substr($this->get_var('pid'),-9);
			}
			else
			{
				$rm_pas = $this->get_var('pid');
			}
		}
		//$regpid = $this->get_reg_id($base,$regpid);
		$pid = preg_replace("/\D/","",$rm_pas);
		//end icep
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
        
		$start = $this->get_var('startdate', date('d-m-Y',strtotime('-1 month')));
		$end = $this->get_var('enddate', date('d-m-Y'));
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].''.$tgl[1].''.$tgl[0];
		$enddate = $tgl2[2].''.$tgl2[1].''.$tgl2[0];

		$status_bill = $this->get_var('status_bill', 'x');
		
		if($no_reg!='')
			$addsql.= " AND b.no_reg='$no_reg'";
		
		if($pid!='')
			$addsql.= " AND b.pid='$pid'";
			
		if($nama!='')
			$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";
           
		$tpl->assign('JAVA','');

		$sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
				SELECT 'Lunas' AS name, 't' AS id UNION
				SELECT 'Belum Lunas'  AS name, 'f' AS id
				ORDER BY id DESC";
		$rssb = $base->dbQuery($sqlsb);
		$cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

		$sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
				SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
				SELECT 'IGD'  AS name, 'z' AS id
				ORDER BY id";
		$rstp = $base->dbQuery($sqltp);
		$cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

		$sqlpen = "select ifirm_name,ifirm_id from insurance_firm where status_aktif = 't' ORDER BY ifirm_name";
		$rspen = $base->dbQuery($sqlpen);
		$cbpen = $rspen->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');
	
		$sqlkat = "SELECT 'Fisioterapi' UNION
				SELECT 'Okupasi Terapi' UNION
				SELECT 'Terapi Wicara' UNION
				SELECT 'Ortotik Prostetik'";
		$rskat = $base->dbQuery($sqlkat);
		$cbkat = $rskat->getMenu2('kategori', $kategori, true, false, 0, 'class="textbox" id="kategori"');

		$tpl->assign(array(
			'pid'               => $this->get_var('pid'),
			'nama'              => $nama,
			'regpid'            => $regpid,
			'no_reg'            => $no_reg,
			'VSTART'	          => $start,
			'VEND'		          => $end,
			'PERIODE'			      =>$base->getLang('Periode'),
			'SAMPAI'			      =>$base->getLang('Sampai'),
			'STATUS'			      =>$base->getLang('Status'),
			'STATUSORDER'		    =>$base->getLang('Status Order'),
			'all'				        =>$base->getLang('Semua'),
			'buka'				      =>$base->getLang('Buka'),
			'tutup'				      =>$base->getLang('Tutup'),

			'CHKBUKA'			      => ($stator=='buka') ? 'checked' : '',
			'CHKTUTUP'			    => ($stator=='tutup') ? 'checked' : '',
			'CHKALL'			      => ($stator=='all') ? 'checked' : '',
			'DISPPERIOD'		    => ($stator=='buka') ? 'style="display:none"' : '',

			'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Pesanan'),
			'NO'				        =>$base->getLang('No'),
			'No.RM'				      =>$base->getLang('No.RM'),
			'FIND'				      =>$base->getLang('Cari'),
			'NO_REGISTRASI'		  =>$base->getLang('No.Registrasi'),
			'NAMA'				      =>$base->getLang('Nama Pasien'),
			'NO_ORDER'			    =>$base->getLang('No.Order'),
			'NO_RM'				      =>$base->getLang('No.RM'),
			'NM_PASIEN'			    =>$base->getLang('Nama Pasien'),
			'JNS_PASIEN'		    =>$base->getLang('Tipe kunjungan'),
			'TGL_ORDER'			    =>$base->getLang('Tgl.Order'),
			'PAKET'				      =>$base->getLang('Paket'),
			'EDIT'				      =>$base->getLang('Isi Diagnosa'),
			'Diagnosa'			    =>$base->getLang('Diagnosa'),
			'TINDAKAN PESANAN'	=>$base->getLang('TINDAKAN PESANAN'),
			'SID'				        =>MYSID,
			'FUNGSI'			      =>$base->getLang('Fungsi'),
			'MASKER'			      =>$base->getLang('Masker'),
			'CBSTATBILL'		=> $cbstatbill,
			'TYPE_REG'			=> $base->getLang('Jenis Registrasi'),
			'CBTYPE_REG'		=> $cbtypereg,
			'CBPEN'		=> $cbpen,
			'CBKAT'		=> $cbkat,
			'DISP_ADMIN'		=> ($this->S['userdata']->pid == 1) ? '' : 'style="display: none;"',
		));
		
		if($stator == "buka")
		{
			$addsqlfilter = " AND a.is_finished IS NOT TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
			$addsqlfilter2 = " ";
		}
		if($stator == "tutup")
		{
			$addsqlfilter = " AND a.is_finished IS TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
			$addsqlfilter2 = " AND 1=2 ";
		}
		if($stator == "all")
		{
			$addsqlfilter = " AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."'  ";
			$addsqlfilter2 = " AND DATE(b.reg_date) BETWEEN '".$startdate."' AND '".$enddate."'  ";
		}

		if($ifirm_id!='')
			$addsqlfilter .= " AND b.ifirm_id='$ifirm_id'";

		if($kategori != '')
			$addsqlfilter .= " AND a.consul_ordered ~ '{$kategori}'";

		if ($status_bill != 'x') $addsqlfilter .= " AND COALESCE(g.is_closed, 'f') = '$status_bill'";

		if ($is_inp !='')
		{
			if ($is_inp == 'z')
				$addsqlfilter .= " AND b.current_dept_nr = 18";
			elseif ($is_inp == 't')
				$addsqlfilter .= " AND b.is_inpatient = 't'";
			elseif ($is_inp == 'f')
				$addsqlfilter .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
		}

		$did_rehab = $base->dbGetOne("SELECT c.did FROM department c WHERE c.dept_code='rehab'");
		
		$sql = "
							SELECT  
								a.regpid, b.no_reg,
								a.tgl_order AS tgl_order,
								a.diagnosa AS diagnosa,
								a.jmid AS jmid,
								b.pid AS pid,
								b.regpid AS regpid,
								b.is_inpatient AS is_inpatient,
								b.nama_bebas AS nama_bebas,
								b.ifirm_id AS ifirm_id,
								c.name_real AS name_real,
								c.sex AS sex,
								c.name_marga AS name_marga,
								dept.name_short as deptname,
								a.is_finished,
								b.referrer_notes
								,b.masker_anak
								,b.masker_dewasa
								,(CASE WHEN COALESCE(g.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill
    								,g.is_closed
								, b.no_reg as regnum
								,a.consul_ordered as list_order_jangmet
								,a.notes, e.ifirm_name
							FROM rehab_jangmed_order a
								INNER JOIN regpatient b on (a.regpid=b.regpid AND b.is_perjanjian='f')
								inner join person c on (b.pid=c.pid AND c.is_dead='f')
								LEFT JOIN insurance_firm e ON (b.ifirm_id = e.ifirm_id)
								LEFT JOIN department dept ON dept.did = b.current_dept_nr
								LEFT JOIN rehab_medik_tindakan_list d ON d.jmid = a.jmid
    								LEFT JOIN bill_patient_row f ON f.bill_id = d.ptid AND f.bphid = 48
    								LEFT JOIN bill_patient g ON g.bpid = f.bpid
							WHERE TRUE $addsql
									$addsqlfilter AND 
									a.status='f'
									AND a.did=$did_rehab
							GROUP BY a.regpid, a.tgl_order, a.diagnosa, a.jmid, b.pid, b.regpid, b.is_inpatient, b.nama_bebas, b.ifirm_id
							,c.name_real, c.sex, c.name_marga, deptname, a.is_finished, b.referrer_notes, b.masker_anak, b.masker_dewasa
							,status_bill, g.is_closed, b.no_reg, a.consul_ordered, a.notes, e.ifirm_name
						ORDER BY a.tgl_order DESC";
			
		// if($_SESSION['userdata']->pid==1){
			// $this->myprint_r($sql);
			// die();
		// }
		
		//$rs = $base->dbquery($sql);

		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
                //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
                if($xls == 'yes'){
                        $rs = $base->dbQuery($sql);
                }else{
                        $rs = $p->Execute($sql,50,50);
                }
                $l= "";
		$links = $p->getlinks("all","on");

		if($printx!=1){
		if($count_row >50)
                {
                        for ($y = 0; $y < count($links); $y++)
                                {
                                        $l .= $links[$y] ."&nbsp;&nbsp;";
                                }
                                $tpl->assign('PREVNEXT',$l);
                        }else{
                        $tpl->assign('PREVNEXT','');
                }
		}

		/*if($printx!=1){
			//$rss= $base->db->Execute($sql);
			//$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$p->show_page_num=false;
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

      $link_adds = '&romid='.$romid;
      $link_adds .= '&regpid='.$regpid;
      $link_adds .= '&no_reg='.$no_reg;
      $link_adds .= '&is_inp='.$is_inp;
      $link_adds .= '&pid='.$pid;
      $link_adds .= '&nama='.$nama;
      $link_adds .= '&stator='.$stator;
      $link_adds .= '&startdate='.$start;
      $link_adds .= '&enddate='.$end;

			if(count($links) > 20)
			{
				for ($y = 0; $y < count($links); $y++)
				{
          $links[$y] = str_replace('&mod', $link_adds . '&mod', $links[$y]);
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}else{
			$rs = $base->dbquery($sql);
		}*/

		$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
		if($rs->EOF)
		{
			$tpl->assign(array(
				'row'    => '',
				'KOSONG' => $kosong
			));
		}
		else
		{
			$tpl->assign('KOSONG','');
			$d = new DateParse;
		}

		$num =(@intval($this->Q['row']))*20;
		$no=1;
		$regpid='';
		$no_order='';
		while(!$rs->EOF)
		{
			$print = $bgcolor = $vnama_pasien = $tdk_diag2 = $order_treat = $ket_href =  $del_order = '';
			//$id_tbl = $rs->fields['id_tbl'];
			//if($id_tbl=='1'){
			
			//$img = '<a href="" onClick="NewWindow(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Rehab Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
			if($rs->fields['is_finished'] == 't'){
				$img = '<a href="" onClick="NewWindow(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'&unfinish=t\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/tindakan.gif" title="'.$base->getLang('Batal Selesai Pasien Rehab Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
                        }else{
				$img = '<a href="" onClick="NewWindow(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Rehab Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
                        }
				
			$img_x = '<img src="images/icon/closed.gif" title="Detail Order" alt="'.$base->getLang('detail').'" width="18" height="18" border="0" align="absmiddle">';
			if($rs->fields['jmid']==0)
				$ket_href="<a href=?mod=tindakan_rehab_medik&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID." onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";
			else
				$ket_href="<a href=?mod=tindakan_rehab_medik&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID. " onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";	
				
			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$vnama_pasien2 = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			//$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
			$url  = $base->kcfg['url']."index5.php#m/patient/medical_support/?pid=".$rs->fields['pid']."&regnum=".$rs->fields['regnum']."&regpid=".$rs->fields['regpid']."&mdl=Rehab&back=true&".MYSID;
			$vnama_pasien = "<a href=\"{$url}\" onClick=\"window.top.location.replace(this.href);\">{$vnama_pasien}</a>";

			$jmid = $rs->fields['jmid'];
				
			$sql="SELECT a.ptid, a.tgl_tindakan, a.paket_parent_ptid, a.diagnosa, b.tdkname, a.jml_tdk_paket
						FROM rehab_medik_tindakan_list a, poly_tdk_list b
						WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." 
							AND a.jmid = ".$jmid." --AND paket_parent_ptid is not null
						ORDER BY tdkname,jml_tdk_paket";
			//echo "<pre>$sql</pre><br>";
			$rs_diag = $base->dbQuery($sql);			
			$c2 = count($rs_diag->fields);				
				
			$tdk_diag2 = '';
			$order_treat ='';
			$tdk_diag ='';
			if($c2>1){
				while(!$rs_diag->EOF)
				{								
					// cek kalo paket, order nya itu tindakan yang keberapa
					if(($rs_diag->fields['paket_parent_ptid']!='')||($rs_diag->fields['paket_parent_ptid']!=0))
					{ 
						$sql_count_paket = "SELECT COUNT(ptid) 
																FROM rehab_medik_tindakan_list 
																WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																	AND paket_parent_ptid <> ptid
																	AND tgl_tindakan <= '".$rs_diag->fields['tgl_tindakan']."'";
						$counter_paket = $base->dbgetone($sql_count_paket);	
					}
					else
					{ 
						$counter_paket = '';
					}
					
					$tdk_diag .= '- '.$rs_diag->fields['tdkname'];
					$tdk_diag .= ($rs_diag->fields['jml_tdk_paket'] > 0) ? '<strong> [Paket='.$rs_diag->fields['jml_tdk_paket'].']</strong>' : '';
					$tdk_diag .= (($counter_paket < 1)? '' : ' ('.$base->getLang('Tindakan ke ').$counter_paket.')')."<br> ";
					
					//if($rs_diag->fields['paket_parent_ptid']!='' && $rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'])
					if($rs_diag->fields['paket_parent_ptid']!='')
					{
						$sql_count_paket = "SELECT COUNT(ptid) 
																FROM rehab_medik_tindakan_list 
																WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																	AND paket_parent_ptid <> ptid 
																	AND regpid = ".$rs->fields['regpid']."
																	AND tgl_tindakan >= '".$rs_diag->fields['tgl_tindakan']."'";
						$counter_per_reg = $base->dbgetone($sql_count_paket);
																																				
					}
					
					//if($rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'] && $rs_diag->fields['paket_parent_ptid'] !='' && $counter_per_reg < 1)
					if($counter_per_reg < 1)
					//	$tdk_diag .= "- <strong><font color='red'>".$base->getLang("BELUM ADA TINDAKAN")."</font></strong><br>";
					
				  	$diag = $rs_diag->fields['diagnosa'];
					  $rs_diag->moveNext();
				}
				//dipisah antara title tindakan dan detailnya
				//$tdk_diag2 .= $diag ."/ ". $tdk_diag;

				$tdk_diag2 .= $diag;
				$order_treat .= $tdk_diag;
			}
			else
			{
				$sql_nama_tdk ="SELECT b.tdkname 
												FROM rehab_medik_tindakan_list a, poly_tdk_list b
												WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." 
													AND a.jmid = ".$jmid." AND paket_parent_ptid is null
												ORDER BY tdkname,a.jml_tdk_paket";
				$nama_tdk = $base->dbGetOne($sql_nama_tdk);
				$tdk_diag2 = $diag;//$rs_diag->fields['diagnosa']." ". $rs_diag->fields['tdkname'];
				$order_treat = $nama_tdk;
			}
				
			//delete hanya bisa jika order belum dibayar dan belum dikonfirmasi
			$cek_bill = $base->dbGetOne("SELECT count(bpid) 
																	FROM bill_patient_row 
																	WHERE (regpid=".$rs->fields['regpid']." or from_regpid=".$rs->fields['regpid'].")
																		AND bphid=48 
																		AND bill_id IN (
																			SELECT ptid from rehab_medik_tindakan_list where jmid= ".$rs->fields['jmid']."
																		) 
																	");
/* dibawahnya memang tidak digunakan																	
			$sql_cek_payment = "SELECT count(a.bpid)
											FROM bill_patient_row a
												INNER JOIN regpatient b ON a.regpid = b.regpid
												LEFT JOIN bill_patient c ON a.bpid = c.bpid
											WHERE (a.regpid=".$rs->fields['regpid']." or a.from_regpid=".$rs->fields['regpid'].") AND a.bphid=48 
												AND a.bill_id IN (
													SELECT ptid from rehab_medik_tindakan_list where jmid= ".$rs->fields['jmid']."
												) 
												AND a.is_billed IS TRUE AND c.is_closed IS TRUE
											GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";
			$cek_payment = $base->dbGetOne($sql_cek_payment);
			
			// if($_SESSION['userdata']->pid==1) {
				// $this->myprint_r($cek_payment);
			// }
			
			if ($cek_payment > 0) {
				$status_bayar = 'Lunas';
			//} else if ($cek_bill>0) {
			//	$status_bayar = 'Simpan Billing';
			} else if ($rs->fields['ifirm_id'] != '') {
				$status_bayar = 'Dijamin';
			} else {
				$status_bayar = 'Belum Lunas';
			}
*/	
			
			if($cek_bill>0)
			{
				$del_order = '';
			}
			else
			{
				if($rs->fields['is_finished'] == 't')
				{
					$del_order = '';
				}
				else
				{
					//$del_order = '<a href="" onClick="if(confirm(\'Yakin order akan dihapus?\')){window.location.replace(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_delete_order&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\');}return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Hapus Order').'" width="16" height="16" border="0" align="absmiddle"></a>';

					//edit cv 02 dec 14
					$del_order = '<a href="" onClick="if(confirm(\'Yakin order akan dihapus?\')){otorisasi(\''.$rs->fields['pid'].'_'.$rs->fields['regpid'].'_'.$rs->fields['jmid'].'\');}return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Hapus Order').'" width="16" height="16" border="0" align="absmiddle"></a>';
				}
			}
			//bypass diagnosa
			// $tdk_diag2 = $rs->fields['referrer_notes'];
			$tdk_diag2 = $rs->fields['diagnosa'];
			
			//maskernya
			if($rs->fields['masker_anak']=='t' && $rs->fields['masker_dewasa']=='t'){
					$masker = $base->getLang('Masker Anak & Dewasa');
			}else if($rs->fields['masker_dewasa']=='t'){
					$masker = $base->getLang('Masker Dewasa');
			}else if($rs->fields['masker_anak']=='t'){
					$masker = $base->getLang('Masker Anak');
			}else{
					$masker = '';
			}
			// list roid
			// echo $print;

			# show list order consul -rezon

			$ket_konsul = "";
			$list_consul = explode('|', $rs->fields['list_order_jangmet']);
		
			if(count($list_consul)>0)
			{
				foreach ($list_consul as $k => $v) {
				   $ket_konsul .= "- ".$v.'<br>';		
				}
			}

			# show list order consul -rezon


			$tpl->assignDynamic('row',array(
				'VNO' 			    => $no+$num,
				'VKET_CONSUL'		=> $ket_konsul,
				'VNO_RM' 		    => $this->get_medical_record_id($rs->fields['pid']),
				'VNOREG' 		    => $rs->fields['no_reg'], //$this->get_admit_id($rs->fields['regpid']),
				'VNM_PASIEN' 	  => ($printx==1)?$vnama_pasien2:$vnama_pasien,
				'VTGL_ORDER' 	  => $d->dbtstamp2stringlong($rs->fields['tgl_order']),
				'VNO_ORDER' 	  => str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
				'VSEX' 			    => "",//"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\" width=\"50\" >",
				'V_ROMID' 		  => $rs->fields['jmid'],
				'VREGPID' 		  => $rs->fields['regpid'],
				'VJNS_PASIEN'	  => ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),
				'BGCOLOR'		    => $bgcolor,
				'PRT'			      => $print,
				'vtindak' 		  => $tdk_diag2,
				'VTREAT'  		  => $order_treat,	
				'VSTATUS' 		  => ($rs->fields['is_finished']=='t') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
				'IMG' 			    => $img,//($rs->fields['is_finished']) ? '' : $img,
				'IMG_CONS'		  => $ket_href,
				'IMG_DEL'		    => $del_order,
				'VMASKER'		    => $masker,
				// 'VSTATUS_BAYAR' => $status_bayar,
				'VSTATUS_BAYAR'		=> $rs->fields['status_bill'],
				'CAT_KLINIS'		=> $rs->fields['notes'],
				'VPENJAMIN'		=> $rs->fields['ifirm_name'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		$this->tpl = $tpl;
	}/*}}}*/ 
		
	function sub_rehab_medik_delete_order($base)/*{{{*/
	{	
		// $base->db->debug=true;
		$pid    = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid   = $this->get_var('jmid');		
		$pid_user = $this->S['userdata']->pid;

		$rs_del = $base->dbquery("INSERT INTO rehab_medik_tindakan_list_history SELECT {$pid_user}, now(), * FROM rehab_medik_tindakan_list WHERE jmid = $jmid");
		if($rs_del) $rs_del = $base->dbquery("DELETE FROM rehab_medik_tindakan_list WHERE jmid = $jmid");
		if($rs_del) $rs_del = $base->dbquery("INSERT INTO rehab_jangmed_order_history SELECT {$pid_user}, now(), * FROM rehab_jangmed_order WHERE jmid = $jmid");
		if($rs_del) $rs_del = $base->dbquery("DELETE FROM rehab_jangmed_order WHERE jmid = $jmid");
		if($base->db->debug == true){
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		if($rs_del){
			die("<script language=javascript>alert(\"Order Berhasil Dihapus\");window.location.replace('?mod=rehab_medik_list_order_rehab&".MYSID."');</script>");
		}else{
			die("<script language=javascript>alert(\"Order Gagal Dihapus\");window.location.replace('?mod=rehab_medik_list_order_rehab&".MYSID."');</script>");
		}
	}/*}}}*/ 
		
	// tambahan pagging by icep	
	function sub_paket_rehab($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('rehab_medik_list_paket.html');
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');  
        $regpid = $this->get_var('regpid');   
		//$regpid = $this->get_reg_id($base,$regpid);
		$pid = $this->get_var('pid');
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end = $this->get_var('enddate', date('d-m-Y'));
        $show = $this->get_var('show');
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
		$enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
		
        //test icep merubah 9000-00-76-39 jadi 007639 can beres uuyyy, cari fungsi ereg, eregi, pake rtrim dan ltrim/ trim(menghapus spasi di awal dan akhir)
        //$mypid = preg_replace("/\D/","",$pid);
		//$pidx = preg_split('/[9000]/', $mypid, -1, PREG_SPLIT_NO_EMPTY);
        $mypid = str_replace("9000-","",$pid); // hapus dulu karakter '9000-'
        $pid2  = preg_replace("/\D/","",$mypid); // hilangkan semua karakter, yg di ambil cuma 0-9

    if($pid2 > 2147483647){
    	die("<script>alert('Silahkan periksa format pencarian rekam medis anda.');history.back();</script>");
    }

		if($regpid!='')
			$addsql.= " AND b.no_reg LIKE '%$regpid%'";
		
		if($pid!='')
			$addsql.= " AND b.pid='$pid2'";
			
		if($nama!='')
			$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";
           
		$tpl->assign('JAVA','');
			$tpl->assign(array(
                'pid' => $pid,
                'nama' => $nama,
                'regpid' => $regpid,
				
				'VSTART'	=> $start,
				'VEND'		=> $end,
                
				'PERIODE'			=>$base->getLang('Periode'),
				'SAMPAI'			=>$base->getLang('Sampai'),
				'STATUS'			=>$base->getLang('Status'),
				'STATUSORDER'		=>$base->getLang('Status Order'),
				'all'				=>$base->getLang('Semua'),
				'buka'				=>$base->getLang('Buka'),
				'tutup'				=>$base->getLang('Tutup'),
				
				'CHKBUKA'			=> ($stator=='buka') ? 'checked' : '',
				'CHKTUTUP'			=> ($stator=='tutup') ? 'checked' : '',
				'CHKALL'			=> ($stator=='all') ? 'checked' : '',
				'DISPPERIOD'		=> ($stator=='buka') ? 'style="display:none"' : '',
				
				'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Paket Rehab Medik'),
				'NO'				=>$base->getLang('No'),
				'No.RM'				=>$base->getLang('No.RM'),
                'FIND'				=>$base->getLang('Cari'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NAMA'				=>$base->getLang('Nama Pasien'),
				'NO_ORDER'			=>$base->getLang('No.Order'),
                'NO_RM'				=>$base->getLang('No.RM'),
                'NM_PASIEN'			=>$base->getLang('Nama Pasien'),
				'JNS_PASIEN'		=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER'			=>$base->getLang('Tgl.Order'),
				'PAKET'				=>$base->getLang('Paket'),
				'EDIT'				=>$base->getLang('Isi Diagnosa'),
                'Diagnosa'			=>$base->getLang('Diagnosa'),
                'TINDAKAN PESANAN'	=>$base->getLang('TINDAKAN PESANAN'),
                'SUDAH'				=>$base->getLang('Sudah').'<br>'.$base->getLang('Dilakukan'),
				'SID'				=>MYSID,
				'FUNGSI'			=>$base->getLang('Fungsi'),
                'JML_TDK'			=>$base->getLang('Jumlah Tindakan'),
			));
						
			if($stator == "buka")
			{
				$addsqlfilter = " AND (a.is_paket_closed IS NOT TRUE AND a.jml_tdk_paket > coalesce(x.jml,0)) ";
			}
			if($stator == "tutup")
			{
				$addsqlfilter = " AND (a.is_paket_closed IS TRUE OR a.jml_tdk_paket <= coalesce(x.jml,0)) AND DATE(a.tgl_tindakan) BETWEEN '".$startdate."' AND '".$enddate."' ";
			}
			if($stator == "all")
			{
				$addsqlfilter = " AND DATE(a.tgl_tindakan) BETWEEN '".$startdate."' AND '".$enddate."'  ";
			}
				
            $sql2 = "SELECT *
                    -- add icep
                    --b.pid,c.pid,b.regpid,c.name_real,a.tgl_tindakan,a.jmid,c.sex,d.tdkname,a.is_paket_closed,a.ptid,a.paket_parent_ptid
		            ,(SELECT count(ptid) FROM rehab_medik_tindakan_list WHERE paket_parent_ptid <> ptid AND paket_parent_ptid=a.ptid) as jml
                    -- end add icep
					FROM rehab_medik_tindakan_list a, regpatient b, person c, poly_tdk_list d
					WHERE 1=1 AND
							a.ptiid = d.ptiid AND
							a.paket_parent_ptid = a.ptid AND
							a.regpid = b.regpid AND
							b.pid = c.pid 
							".$addsql."
							".$addsqlfilter."
					ORDER BY tgl_tindakan DESC";
            
            // new query by icep
            if(!$show){
                $tpl->assign('DISP','none');
            }else{
			$sql = "SELECT b.pid,c.pid,b.regpid,c.name_real,a.tgl_tindakan,a.jmid,c.sex,d.tdkname,a.is_paket_closed,a.ptid,
                    a.paket_parent_ptid,a.jml_tdk_paket,a.jumlah,coalesce(x.jml,0) as jml_sudah
                    ,(CASE WHEN a.is_paket_closed='t' OR a.jml_tdk_paket <= coalesce(x.jml,0) THEN 'Tutup' ELSE 'Buka' END) AS status
                    , d.packet_expired
                    FROM rehab_medik_tindakan_list a
                    LEFT JOIN (
                    SELECT count(coalesce(ptid,0)) as jml,paket_parent_ptid FROM rehab_medik_tindakan_list x
                    WHERE x.paket_parent_ptid <> x.ptid group by paket_parent_ptid)x
                        ON x.paket_parent_ptid=a.ptid
                    JOIN regpatient b ON  a.regpid = b.regpid
                    JOIN person c ON  b.pid = c.pid 
                    JOIN poly_tdk_list d ON  a.ptiid = d.ptiid
                    WHERE 1=1 AND a.paket_parent_ptid = a.ptid 
                            ".$addsql."
							".$addsqlfilter."
                    ORDER BY tgl_tindakan DESC";
			//echo '<pre>';
			//echo $sql;
			//echo '</pre>';
            
            foreach($this->P as $k => $v)
            {
            $add_link .= "&".$k."=".$v;
            } 
            
            foreach($this->Q as $k => $v)
            {
            if($k!='row' && $k!='mod' && $k!='cmd')
            $add_link .= "&".$k."=".$v;
            } 
            
            $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
            global $QUERY_STRING;
            $QUERY_STRING = $link; 
            $p = new TeraNavbar($base);
            $p->show_page_num=false;
            //$rs = $p->Execute($sql,'20','20');
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
            $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
            
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}

			$num =(@intval($this->Q['row']))*20;
			$no=1;
			$regpid='';
			$no_order='';
            
			while(!$rs->EOF)
			{
				 /*
                 $yangsudah = $base->dbgetone("SELECT count(ptid) FROM rehab_medik_tindakan_list 
				 								WHERE paket_parent_ptid <> ptid AND paket_parent_ptid = ".$rs->fields['ptid']);
				 */
				if($rs->fields['status']=='Tutup')
				 	$fungstat = "Buka";
				else
				 	$fungstat = "Tutup";
								 
				$fungsi = '<input type="button" name="btnstat" value="'.$fungstat.'" onclick="NewWindow(\'?mod=rehab_medik_nomenu&cmd=paket_ganti_status&regpid='.$rs->fields['regpid'].'&parent='.$rs->fields['ptid'].'\',\'morbiditas\',\'400\',\'300\',\'yes\');">';

				$rs->fields['packet_expired'] = $rs->fields['packet_expired'] ? $rs->fields['packet_expired'] : 0;
				$tgl_expired = $base->dbGetOne("SELECT TO_CHAR('{$rs->fields['tgl_tindakan']}'::timestamp + interval '{$rs->fields['packet_expired']} day', 'DD Mon YYYY')");
				$expired = $rs->fields['packet_expired'] . ' hari, Tgl. Expired ' . $tgl_expired;
				 
				$tpl->assignDynamic('row',array(
							'VNO' => $no+$num,
							'VNO_RM' =>$this->get_medical_record_id($rs->fields['pid']),
							'VNOREG' =>$this->get_admit_id($rs->fields['regpid']),
							'VNM_PASIEN' =>	$rs->fields['name_real'],
							'VTGL_ORDER' =>	$d->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
							'VNO_ORDER' =>	str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
							'VSEX' =>	"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\">",
							'VREGPID' =>	$rs->fields['regpid'],
							'BGCOLOR'			=>$bgcolor,
							'PRT'			=>$print,
							'vtindak' => $tdk_diag2,
							'VTREAT'  => $rs->fields['tdkname'],	
							'VSUDAH'  => $rs->fields['jml_sudah'],
							'VEXPIRED' => $expired,
							'VSTATUS' => ($rs->fields['status']=='Tutup') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
							'VFUNGSI' =>$fungsi,
                            'VJML_TDK'=>$rs->fields['jml_tdk_paket'],
						));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
            }//end show
			$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_paket_ganti_status($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('paket_rehab_medik_close.html');
		
		$act = $this->get_var('act');
		$regpid = $this->get_var('regpid');
		$parent = $this->get_var('parent');
		
		if($act=='simpan')
		{
			$pass = $this->get_var('vpass');
			$cek = $base->dbgetone("SELECT pid FROM web_users WHERE pid = ".$_SESSION['userdata']->pid." AND login_pass ='".md5($pass)."'");
			
			if($cek=='')
			{
				die("<script>alert('Password Salah.');window.close();</script>");
			}
			else
			{
				$status = $base->dbgetone("SELECT is_paket_closed FROM rehab_medik_tindakan_list WHERE ptid = ".$parent);
								
				$ok = $base->dbquery("UPDATE rehab_medik_tindakan_list
									  SET is_paket_closed = '".(($status=='t')? 'f' : 't')."'
									  WHERE paket_parent_ptid = ".$parent);
				if($ok)
					die("<script>alert('Status diubah.');window.opener.location.reload();window.close();</script>");
			}
		}
		else
		{	
			$status = $base->dbgetone("SELECT is_paket_closed FROM rehab_medik_tindakan_list WHERE ptid = ".$parent);
			$rs = $base->dbquery("SELECT * FROM regpatient a, person b WHERE a.pid = b.pid AND a.regpid =".$regpid);		
			
			if($status=='t')
				$msg = 'BUKA PAKET';
			else
				$msg = 'TUTUP PAKET';
			
			$tpl->assign(array(
				'KET'	=> $base->getLang($msg),
				'TITLE' => $base->getLang('GANTI STATUS PAKET'),
				'PARENT'		=> $parent,
				'REGPID'		=> $regpid,
				'RM'				=>$base->getLang('No.RM'),
				'NOREG'				=>$base->getLang('No.Reg'),
				'PASIEN'			=>$base->getLang('Nama Pasien'),
				'OTORITAS'			=>$base->getLang('User Akses'),
				'USER'			=>$base->getLang('User'),
				'PASS'			=>$base->getLang('Password'),
				'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VNOREG'				=> $rs->fields['no_reg'],
				'VPASIEN'			=> $rs->fields['name_real'],
				'VUSER'				=> $_SESSION['userdata']->real_name,
			));
			
			$this->tpl = $tpl;
		}
	}/*}}}*/
	
	function sub_rehab_medik_finish($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_rehab_medik_finish_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		$unfinish = $this->get_var('unfinish');	
	
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid='".$regpid."'";
		$did = $base->dbGetOne($sql);
		
		if($did==81)
		{
			$combo_reason = '
						<select class="textbox" name="reg_status" onChange="return select_ubah();">
							<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
							<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
							<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
							<option value="dead">'.$base->getlang('Meninggal').'</option>
							<option value="refusal">Refusal</option>
							<option value="referral">Referral</option>
						</select>';
			$disp_reason = '';
		}
		else
		{
			$combo_reason = '';
			$disp_reason = 'none';
		}
		
		$tpl->assign(array(
			'ALERTMSG'	=> $msg,
			'ERRMSG'		=> '',
			'TITLE'			=> $base->getLang('Autorisasi'),
			'ENTER'			=> $base->getLang('Password'),
			'REASON'		=> $base->getLang('Alasan Keluar'),
			'VREASON'		=> $combo_reason,
			'LOGIN'			=> $base->getLang('&nbsp;OK&nbsp;'),
			'CLOSE'			=> $base->getLang('Batal'),
			'VACT_REF'	=> 'rehab_medik',
			'JMID'			=> $jmid,
			'PID'				=> $pid,
			'REGPID'		=> $regpid,
			'DISP_REA'	=> $disp_reason,
			'UNFINISH'      => $this->get_var('unfinish'),
                        'VDISUNIFINISH' => $this->get_var('unfinish') == 't' ? 'none' : '',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_finish_dev($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=rehab_medik_nomenu&cmd=rehab_medik_finish&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&unfinish=".$this->get_var('unfinish')."&msg=Please Enter The Correct Password');</script>");
		}
		
		if($jmid == 0) // keluarkan pasien poly rehab medik
		{
			$sqlu = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='".$regpid."'";
		}
		else // order tindakan selain dari poly rehab medik
		{
			if($this->get_var('unfinish') == 't'){
                                $cek = $base->dbGetOne("SELECT is_finished FROM rehab_jangmed_order WHERE jmid = '".$jmid."' ");
                                if($cek != 't') die("<script language='javascript'>alert(\"Order Sudah Dlakukan batal Selesai\");window.opener.location.reload();window.close();</script>");

                                $sqlu = "UPDATE rehab_jangmed_order SET is_finished='f' WHERE jmid='".$jmid."'";
                        }else
                                $sqlu = "UPDATE rehab_jangmed_order SET is_finished='t' WHERE jmid='".$jmid."'";
		}
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
		else
			$base->db->rollBackTrans();
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/
	
	
	
  function sub_rehab_medik_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
	$base->getLang('Pesan Baru') => array('pesan_baru.png','?mod=rehab_medikv2&cmd=pesan_baru&' . MYSID),
	$base->getLang('Isi Hasil') => array('isi_hasil.png','?mod=laboratory_list_order&' . MYSID),
	$base->getLang('Cari Hasil') => array('cari_hasil.png','?mod=laboratory_list_order_search&' . MYSID),
	//$base->getlang('Template Hasil') => array('reference.png','?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID),
	$base->getlang('Laporan') => array('laporan.png',array( //'?mod=lap_n&' . MYSID),
	$base->getlang('Lap.Pemeriksaan') => '?mod=laboratory_pemeriksaan&'.MYSID,
	$base->getlang('Lap. Biaya Pemeriksaan') => '?mod=laboratory_biaya_pemeriksaan&'.MYSID,
	$base->getlang('Lap.Rujukan') => '?mod=laboratory_rujukan&'.MYSID.'" onclick="popFullScreen(this.href);return false;', // TEST
	$base->getlang('Statistik Pesanan') => '?mod=laboratory_stat&cmd=lab_stat&'.MYSID,
	$base->getlang('Lap.Dokter Pengirim') => '?mod=lap_dokter_rujukan2&'.MYSID,
	$base->getlang('Lap.Pasien Perusahaan') => '?mod=rekap_perusahaan2&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
	$base->getlang('Lap. Pasien per Pemeriksaan') => '?mod=laboratory_pasien_perpemeriksaan&'.MYSID,
	$base->getlang('Lap. Pasien per Group') => '?mod=laboratory_paket&'.MYSID,
	$base->getlang('Lap. Rekap Order Lab per Type Kunjungan') => '?mod=laboratory_report&cmd=report_order_lab&'.MYSID,
	$base->getlang('Lap. Rekap Biaya lab per tanggal / day') => '?mod=laboratory_report&cmd=report_biaya_lab&'.MYSID,
	$base->getlang('Lap. Pemeriksaan Rujukan') => '?mod=laboratory_report&cmd=report_lab_rujukan&'.MYSID,
	$base->getlang('Lap. Rekonsiliasi') => '?mod=laboratory_report&cmd=report_lab_rekonsiliasi&'.MYSID,
	$base->getlang('Lap. Order Per Group Deases') => '?mod=laboratory_report&cmd=report_lab_per_groupdeses&'.MYSID,
	)),
	$base->getLang('Setup') => array('setup.png',array(
	$base->getLang('Setup Parameter') => '?mod=laboratory_parameter&' . MYSID,
	$base->getLang('Setup Kategori')=> '?mod=laboratory_paramgroup&' . MYSID,
	$base->getLang('Setup Group Deases')=> '?mod=laboratory_group_deases&' . MYSID,
	//$base->getLang('Tambah Test')=>'?mod=laboratory_newtest&'.MYSID,
	//$base->getLang('Daftar Tes') => '?mod=laboratory_listjob&' . MYSID,
	$base->getLang('Update Nilai Normal Sementara') => '?mod=upload_labnormal&cmd=upload_form_normal&'.MYSID,
	$base->getLang('Upload Tarif Lab') => '?mod=upload_labnormal&'.MYSID,
	//$base->getLang('List Consumables') => '?mod=upload_labnormal&cmd=list_consumable&'.MYSID,
	$base->getLang('Nilai Rujukan') => '?mod=laboratory_nilai_referensi&'.MYSID,
	$base->getlang('Template Hasil') => '?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID,
	$base->getlang('Simulasi Harga Lab') => '?mod=kalkulator_lab&cmd=list_depan&' . MYSID,
	)),			
    );
	$mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);
	$tpl->assign(array(
    'SID' 	=> 	MYSID,
    ));
    $this->tpl =& $tpl;
  }/*}}}*/
	

    // modif icep 170513
    function sub_rekap_pendaftaran($base)/*{{{*/
    {
    //    if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tgl1			= $this->get_var('tgl1',date('Y-m-d'));
		$tgl2			= $this->get_var('tgl2',date('Y-m-d'));
        $no_rm			= $this->get_var('no_rm');
		$no_rm			= str_replace("/","",$no_rm);
		$no_rm			= str_replace("-","",$no_rm);
		$no_rm			= intval($no_rm);
		$nama_pasien	= trim($this->get_var('nama_pasien'));
        $is_excel       = $this->get_var('is_excel');
        $dp = new dateparse;
       $tipe_penjamin = $this->get_var('tipe_penjamin'); 
			 $tipe_reg = $this->get_var('tipe_reg');
        //$tpl = $base->_get_tpl("rehab_medik_pendaftaran.html");
        if ($is_excel == '1') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rehab_medik_pendaftaran.xls');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl = $base->_get_tpl('rehab_medik_pendaftaran_prn.html');
			$tpl->assign('STYLE.CSS'	, $css);
			
			$tpl->assign(array('xls' => ''));
		}
        else if ($is_excel== '0')
        {
            $tpl = $base->_get_tpl('rehab_medik_pendaftaran_prn.html');
        }
        else
        {
            $tpl = $base->_get_tpl('rehab_medik_pendaftaran.html');
        }
    	$tpl->defineDynamicBlock('row');
        
        $tgl1 = explode("-",$tgl1);
		$tgl2 = explode("-",$tgl2);
		
		$mydate1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$mydate2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
        
        $sqlwhere = "";
        if($no_rm!='')
					$sqlwhere .= " AND c.pid = ".$no_rm." ";

				if($tipe_penjamin != ''){					
					if($tipe_penjamin == 0 || $tipe_penjamin == 1000){
						$sqlwhere .= " AND COALESCE(b.ifirm_id,0)= ".$tipe_penjamin." ";
					}else{
						$sqlwhere .= " AND COALESCE(b.ifirm_id,0) NOT IN (1000,0) ";
					}
				}

				if($tipe_reg != ''){
            $sqlwhere .= " AND b.is_inpatient = '".$tipe_reg."'";
 			  }
            
        if($nama_pasien!='')
			$sqlwhere .= " AND (LOWER(coalesce(b.nama_bebas,'')||coalesce(c.name_real,'')) like '%".strtolower($nama_pasien)."%') ";
            
        $sql    = "SELECT * FROM (SELECT 
											a.regpid,
											a.tgl_order AS tgl_order,
											a.diagnosa AS diagnosa,
											a.jmid AS jmid,
											b.pid AS pid,
                                            (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) As nama_pasien,
                                            (CASE WHEN b.pid=0 THEN b.alamat_bebas ELSE COALESCE(c.addr_str,c.addr_str1) END) As almt_pasien,
                                            (CASE WHEN b.pid=0 THEN b.sex_bebas ELSE c.sex END) As sex_pasien,
                                            b.referrer_dr,
                                            b.is_inpatient,
                                            c.date_birth,
                                            date(b.reg_date) as reg_date,
                                             date_part('day',b.reg_date) as day,
                                            (CASE WHEN b.pid=0 THEN AGE(b.lahir_bebas) ELSE AGE(c.date_birth) END) As age,
                                            (CASE WHEN b.pid=0 THEN AGE(date(b.reg_date),b.lahir_bebas) ELSE AGE(date(b.reg_date),c.date_birth) END) As age_regis,
                                            (select count(regpid) from regpatient where pid=c.pid) as bl,
											b.regpid AS regpid,
											b.is_inpatient AS is_inpatient,
											b.ifirm_id AS ifirm_id,
											c.name_marga AS name_marga,
											(SELECT d.name_short FROM department d WHERE TRUE   AND d.did = b.current_dept_nr) AS deptname,
											a.is_finished,
											b.referrer_notes,
                                            (SELECT x.name_real FROM person x where x.pid=a.perujuk_id)as dokter_perujuk, (CASE WHEN COALESCE(b.ifirm_id,0) = 1000 THEN 'BPJS' WHEN COALESCE(b.ifirm_id,0) = 0 THEN 'UMUM' ELSE 'PENJAMIN' END) as penjamin
									FROM rehab_jangmed_order a
											INNER JOIN regpatient b on (a.regpid=b.regpid AND b.is_perjanjian='f')
											inner join person c on (b.pid=c.pid AND c.is_dead='f')
									WHERE TRUE AND a.status='f'
											AND a.did=(SELECT c.did 
														FROM department c
														WHERE c.dept_code='rehab')
                                            AND (DATE(b.reg_date) BETWEEN '".$mydate1."' AND '".$mydate2."')
									        ".$sqlwhere."
											 ) XY 
					ORDER BY XY.tgl_order DESC";

        //echo '<pre>'.$sql.'</pre>';
        //$rs        = $base->dbQuery($sql);
        
        //halaman
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel== '0' || $is_excel== '1')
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

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        //phpinfo();
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
	    $no =  1;
        while(!$rs->EOF){	
            
            list($thn_skrg, $bln_skrg, $tgl_skrg) = explode('-', $rs->fields['reg_date']);
            list($thn_lhr, $bln_lhr, $tgl_lhr) = explode('-', date('Y-m-d', strtotime($rs->fields['date_birth'])));
            $umur = $thn_skrg - $thn_lhr;

            if($bln_skrg < $bln_lhr)
                $umur--;
            else if(($bln_skrg == $bln_lhr) && ($tgl_skrg < $tgl_lhr))
                $umur--;
            //echo $umur;
            
            //konversi age default dari postgre
            $konversi_age = str_replace('mons',$base->getlang('bl'),$rs->fields['age_regis']);
            $konversi_age = str_replace('years',$base->getlang('th'),$konversi_age);
            $konversi_age = str_replace('days',$base->getlang('hr'),$konversi_age);
        
            $konversi_age = str_replace('mon',$base->getlang('bl'),$konversi_age);
            $konversi_age = str_replace('year',$base->getlang('th'),$konversi_age);
            $konversi_age = str_replace('day',$base->getlang('hr'),$konversi_age);
            
            //konversi nama hari
            $tgl = $rs->fields['reg_date'];
            $hari = date('l',strtotime($tgl));
            $namahari = array(
                'Sunday' => 'Minggu',
                'Monday' => 'Senin',
                'Tuesday' => 'Selasa',
                'Wednesday' => 'Rabu',
                'Thursday' => 'Kamis',
                'Friday' => 'Jumat',
                'Saturday' => 'Sabtu',
            );
            $namahari = $namahari[$hari];
        	$tgl_reg  = $dp->isodate2stringina($rs->fields['reg_date']);
            
            //start qry tindakan
            $jmid = $rs->fields['jmid'];
            $sql ="SELECT a.ptid, a.tgl_tindakan, a.paket_parent_ptid, a.diagnosa, b.tdkname, a.jml_tdk_paket
					FROM rehab_medik_tindakan_list a, poly_tdk_list b
					WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." AND a.jmid = ".$jmid." AND paket_parent_ptid is not null
					ORDER BY tdkname,jml_tdk_paket";
			//echo "<pre>$sql</pre><br>";
			$rs_diag = $base->dbQuery($sql);			
			$c2 = count($rs_diag->fields);
            $tdk_diag2 = '';
			$order_treat ='';
			$tdk_diag ='';
            
            if($c2>1){
				while(!$rs_diag->EOF)
				{								
					// cek kalo paket, order nya itu tindakan yang keberapa
					if(($rs_diag->fields['paket_parent_ptid']!='')||($rs_diag->fields['paket_parent_ptid']!=0))
					{ 
						$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
														  FROM rehab_medik_tindakan_list 
														  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																AND paket_parent_ptid <> ptid 
																AND tgl_tindakan <= '".$rs_diag->fields['tgl_tindakan']."'");					
					}
					else
					{ 
						$counter_paket = '';
					}
					$tdk_diag .= '- '.$rs_diag->fields['tdkname'];
					$tdk_diag .= ($rs_diag->fields['jml_tdk_paket'] > 0) ? '<strong> [Paket='.$rs_diag->fields['jml_tdk_paket'].']</strong>' : '';
					$tdk_diag .= (($counter_paket < 1)? '' : ' ('.$base->getLang('Tindakan ke ').$counter_paket.')')."<br> ";
					
					if($rs_diag->fields['paket_parent_ptid']!='' && $rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'])
					{
						$counter_per_reg = $base->dbgetone("SELECT COUNT(ptid) 
														  FROM rehab_medik_tindakan_list 
														  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																AND paket_parent_ptid <> ptid 
																AND regpid = ".$rs->fields['regpid']."
																AND tgl_tindakan > '".$rs_diag->fields['tgl_tindakan']."'");		
					}
					
					if($rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'] && $rs_diag->fields['paket_parent_ptid'] !='' && $counter_per_reg < 1)
						$tdk_diag .= "- <strong><font color='red'>".$base->getLang("BELUM ADA TINDAKAN")."</font></strong><br>";
					
					$diag = $rs_diag->fields['diagnosa'];
					$rs_diag->moveNext();
				}
				//dipisah antara title tindakan dan detailnya
				//$tdk_diag2 .= $diag ."/ ". $tdk_diag;

				$tdk_diag2 .= $diag;
				$order_treat .= $tdk_diag;
                
                //kalau pasien daftar di poli trus melakukan tindakan fisioterapi (paket) kemudian dia daftar lagi ke fisioterapi (lanjutkan paket)
                // maka dokter perujuk di ambil dari perujuk waktu di poli
                //cari regpid nya
                $regpid_poli = $base->dbGetOne("SELECT c.regpid
    			   FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
    			   WHERE a.regpid = c.regpid
    			   		 AND a.ptiid = b.ptiid 
    					 AND c.pid = ".$rs->fields['pid']."
    					 AND a.ptid = d.paket_parent_ptid
    					 AND a.is_paket_closed IS NOT TRUE
    			   GROUP BY c.regpid
    			   HAVING count(case when a.paket_parent_ptid = d.ptid THEN NULL else d.ptid end) < max(a.jml_tdk_paket)"); 
                if($regpid_poli !=''){
                    //$dokter_perujuk_id = $base->dbGetOne("Select perujuk_id FROM rehab_jangmed_order WHERE regpid =".$regpid_poli);
                    $dokter_perujuk = $base->dbGetOne("Select a.name_real FROM person a,  rehab_jangmed_order b WHERE a.pid = b.perujuk_id AND b.regpid =".$regpid_poli);
                }
			}
			else
			{
			    //last edit icep 040613 
				$nama_tdk = $base->dbGetOne("SELECT ARRAY(SELECT b.tdkname 
					FROM rehab_medik_tindakan_list a, poly_tdk_list b
					WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." AND a.jmid = ".$jmid." AND paket_parent_ptid is null
					ORDER BY tdkname,a.jml_tdk_paket) AS tdkname");
                //echo "<pre>".$nama_tdk."</pre>";
				$tdk_diag2 = $diag;//$rs_diag->fields['diagnosa']." ". $rs_diag->fields['tdkname'];
				$order_treat = $nama_tdk;//
                $order_treat = str_replace('"',"",str_replace("}","",str_replace("{","- ",str_replace(',',"<br/>- ",$nama_tdk))));//icep
                $dokter_perujuk = $rs->fields['dokter_perujuk'];
			}
            //end qry tindakan
            
            $tpl->assignDynamic('row',array(
        			'NO' => $no+$num,
        			'COLS2' => $ccols+3,
                    'VTGL_HR' => $namahari.", ".$tgl_reg,
                    'VRM' => $this->get_medical_record_id($rs->fields['pid']),
                    'VPASIEN' => $rs->fields['nama_pasien'],
                    'VALAMAT' => $rs->fields['almt_pasien'],
                    'VKL' => ($rs->fields['sex_pasien']=='m')? 'L':'',
                    'VKP' => ($rs->fields['sex_pasien']=='f')? 'P':'',
                    'VSENDIRI' => ($rs->fields['referrer_dr']=='Keinginan Sendiri')? 'V':'',
                    'VDRDALAM' => ($rs->fields['referrer_dr']=='Dokter RS')? 'V':'',
                    'VDRLUAR' => ($rs->fields['referrer_dr']=='Dari Luar')? 'V':'',
                    'VRI' => ($rs->fields['is_inpatient']=='t')? 'V':'',
                    'VRJ' => ($rs->fields['is_inpatient']=='f')? 'V':'',
                    'VDIAGNOSA' => $rs->fields['diagnosa'],
                    'VUSIA' => $konversi_age,//$umur,
                    'VLAMA' => ($rs->fields['bl'] > 1)? 'L' : '',
                    'VBARU' => ($rs->fields['bl'] <= 1)? 'B' : '',
                    'VTDK' => $order_treat,
                    'VDOC_PERUJUK' => $dokter_perujuk,
										'VTIPE_PENJAMIN' => $rs->fields['penjamin'],
        	));
    		$tpl->parseConcatDynamic('row');
    		$rs->moveNext();
            $no++;
        	
        }
       
				$sql_tipe = "SELECT 'UMUM' as name, 0 as id UNION ALL SELECT 'BPJS' as name , 1000 as id UNION ALL SELECT 'PENJAMIN' as name, 9999 as id ORDER BY id ASC ";
				$rs_tipe = $base->dbQuery($sql_tipe);
				$cb_tipe =  $rs_tipe->getMenu2('tipe_penjamin',$tipe_penjamin,true,false,0, 'id="tipe_penjamin" class="textbox"');

				$sql_reg = "SELECT 'RAWAT INAP' as name,'t' as id UNION ALL SELECT 'RAWAT JALAN' as name, 'f' as id ORDER BY id ASC ";
        $rs_reg = $base->dbQuery($sql_reg);
        $cb_reg=  $rs_reg->getMenu2('tipe_reg',$tipe_reg,true,false,0, 'id="tipe_reg" class="textbox"');

        $tpl->assign(array(
            'SID' 	=> 	MYSID,
            'TITLE'		=> $base->getLang('Laporan Pendaftaran Pasien Rehab Medik'),
            'Periode' 				=> $base->getLang('Periode'),
            'Nama Pasien' 			=> $base->getLang('Nama Pasien'),
            'Nomor Rekam Medis' 	=> $base->getLang('Nomor Rekam Medis'),
			'tgl1'					=> $this->get_var('tgl1', date('d-m-Y')),
			'tgl2'					=> $this->get_var('tgl2', date('d-m-Y')),
            'VTGL1'		=> $tgl1,
			'VTGL2'		=> $tgl2,
            'VRM'			=> $this->get_var('no_rm'),
			'VNAMA'			=> $nama_pasien,
            'periode'   => $dp->isodate2stringina($mydate1)." - ".$dp->isodate2stringina($mydate2),
            'border' => ($is_excel == '1') ? '1' : '0',
						'CB_REGIS' => $cb_reg,
						'CB_PENJAMIN' => $cb_tipe,
        ));
        $this->tpl =& $tpl;
    }/*}}}*/
    
    // icep, laporan penggunaan obat/alkes
    function sub_lap_penggunaan_obat($base)//*{{{*/
	{
		//echo "undercontructions";
        //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
		$tgl1			= $this->get_var('tgl1');
		$tgl2			= $this->get_var('tgl2');
        $kodeUser		= $this->get_var('kodeUser');
        //$kodeGk			= $this->get_var('kodeGk');
        $asal_pasien	= $this->get_var('asal_pasien', 'ALL');
        $item			= $this->get_var('item');
        //$jenis_obat		= $this->get_var('jenis_obat');
        //$generik		= $this->get_var('is_generik');
		$no_rm			= $this->get_var('no_rm');
		$no_rm			= str_replace("/","",$no_rm);
		$no_rm			= str_replace("-","",$no_rm);
		$no_rm			= intval($no_rm);
		$nama_pasien	= $this->get_var('nama_pasien');
        $is_rekap		= $this->get_var('is_rekap');
        $bill		    = $this->get_var('bill');
		$is_excel		= $this->get_var('is_excel');
        $show           = $this->get_var('show');
        
        $tpl = $base->_get_tpl('lap_penggunaan_obat_rehab.html');
        if ($is_excel == '1') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_penggunaan_obat_rehab.xls');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl = $base->_get_tpl('lap_penggunaan_obat_rehab_prn.html');
			$tpl->assign('STYLE.CSS'	, $css);
			
			$tpl->assign(array('xls' => ''));
		}
        else if ($is_excel== '0')
        {
            $tpl = $base->_get_tpl('lap_penggunaan_obat_rehab_prn.html');
        }
        else
        {
            $tpl = $base->_get_tpl('lap_penggunaan_obat_rehab.html');
        }
        $tpl->defineDynamicBlock(array('list','xls'));
        
        $sql = "SELECT b.name_real, a.create_id  
				FROM transaksi a INNER JOIN person b ON a.create_id = b.pid  
                GROUP BY b.name_real, a.create_id
				ORDER BY LOWER(b.name_real)";
		$rsuser  = $base->dbquery($sql);
		$cb_user = $rsuser->GetMenu2('kodeUser',$kodeUser,true,false,0,'class="textbox" id="kodeUser"');
        /*
        $sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
				FROM mst_otoritas_d 
				ORDER BY LOWER(otoritas_d),otoritas_d";
		$rsKodeGK  = $base->dbquery($sql);
		$cb_ruangan = $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"');
        */
        $sql = "(SELECT 'ALL' as name, '1' as id UNION
                SELECT 'RAWAT JALAN' as name, '2' as id UNION
                SELECT 'RAWAT INAP' as name, '3' as id UNION
                SELECT 'OTC' as name, '4' as id) ORDER BY id
                ";
		$rsAsalpas  = $base->dbquery($sql);
        $cb_asalpas = $rsAsalpas->GetMenu2('asal_pasien',$asal_pasien,false,false,0,'class="textbox" id="asal_pasien"');
        
        //cb detail/rekap
        $sqlrekap = "(SELECT 'Detail' as name, '1' as id UNION
                SELECT 'Rekap' as name, '2' as id) ORDER BY id";
		$rsrekap  = $base->dbquery($sqlrekap);
        $cb_rekap = $rsrekap->GetMenu2('is_rekap',$is_rekap,false,false,0,'class="textbox" id="is_rekap"');
        //cb bill/unbill
        $sqlbill = "(SELECT 'Billed' as name, '1' as id UNION
                SELECT 'Not Billed' as name, '2' as id) ORDER BY id";
		$rsbull  = $base->dbquery($sqlbill);
        $cb_bill = $rsbull->GetMenu2('bill',$bill,false,false,0,'class="textbox" id="bill"');
        
        $tpl->assign(array(
			'TITLE'		=> $base->getLang('Laporan Penggunaan Obat / Alkes Rehab Medik'),
            'Periode' 				=> $base->getLang('Periode'),
			'Gudang' 				=> $base->getLang('Gudang'),
			'Asal Pasien' 			=> $base->getLang('Asal Pasien'),
			'Nama Obat' 			=> $base->getLang('Nama Obat'),
			'Detail/Rekap' 			=> $base->getLang('Detail/Rekap'),
			'ASKES/NON ASKES' 		=> $base->getLang('Askes/Non Askes'),
			'Kategori Generik Obat' => $base->getLang('Generik/Non Generik'),
			'Nomor Rekam Medis' 	=> $base->getLang('Nomor Rekam Medis'),
			'Nama Pasien' 			=> $base->getLang('Nama Pasien'),
			
			'tgl1'					=> $this->get_var('tgl1', date('d-m-Y')),
			'tgl2'					=> $this->get_var('tgl2', date('d-m-Y')),
			
			'ALL'					=> $base->getLang('All'),
			
            'CB_USER'       => $cb_user,	
			'CB_RUANGAN'	=> $cb_ruangan,
            'CB_ASALPAS'    => $cb_asalpas,
			
			'RAWAT INAP'	=> $base->getLang('Rawat Inap'),
			'RAWAT JALAN'	=> $base->getLang('Rawat Jalan'),
			'OTC'			=> $base->getLang('OTC'),
			
			'VITEM'			=> '',
			
			'VRM'			=> '',
			'VNAMA'			=> '',
			
			'Detail'		=> $base->getLang('Detail'),
			'Rekap'			=> $base->getLang('Rekap'),
            
			'Periode Tanggal' => $base->getLang('Tanggal'),
			'VTGL1'		=> $tgl1,
			'VTGL2'		=> $tgl2,
			'Tanggal' 	=> $base->getLang('Tanggal'),
			'DEPT' 		=> $base->getLang('Departemen'),
			'RUANG' 	=> $base->getLang('Gudang'),
			'USER' 		=> $base->getLang('User'),
			'Nama Item' => $base->getLang('NamaItem'),
			'Satuan' 	=> $base->getLang('Satuan'),
			'JML' 		=> $base->getLang('Jumlah'),
			'Subtotal' 	=> $base->getLang('Subtotal'),
			'Pasien' 	=> $base->getLang('Pasien'),
			'Dokter' 	=> $base->getLang('Dokter'),
			'NOREG' 	=> $base->getLang('No Reg'),
			'No.RM' 	=> $base->getLang('No RM'),
			'Nama' 		=> $base->getLang('Nama'),
			'No.Resep' 	=> $base->getLang('No.Resep'),
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),			
			'VIEWSUPPLIER'	  => $viewsupplier,
            'SHOW' => ($show=='1')? '' : 'none',
            'SID'   => MYSID,
            'CBREKAP' => $cb_rekap,
            'CBUNBILL' => $cb_bill,
		));
        
        $sqlwhere = '';
        $sqlorderby_main = ($is_rekap == 1) ? ' a.no_resep, a.tanggal, ' : '';
        //echo $tgl1." ".$tgl2;
        $tgl1 = explode("-",$tgl1);
		$tgl2 = explode("-",$tgl2);
		
		$mydate1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$mydate2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
         
        if($asal_pasien==2) // RJ
			$sqlwhere .= ' AND a.is_inpatient IS NOT TRUE AND a.pid <> 0 ';
		if($asal_pasien==3) // RI
			$sqlwhere .= ' AND a.is_inpatient IS TRUE ';
		if($asal_pasien==4) // OTC
			$sqlwhere .= ' AND a.pid = 0 ';
			
		if($item!='')
			$sqlwhere .= " AND LOWER(c.nama_barang) like '%".strtolower($item)."%' ";
			
		if($no_rm!='')
			$sqlwhere .= " AND a.pid = ".$no_rm." ";
			
		if($nama_pasien!='')
			$sqlwhere .= " AND (LOWER(coalesce(nama_pasien,'')) like '%".strtolower($nama_pasien)."%') ";
			//$sqlwhere .= " AND (LOWER(f.nama_bebas) like '%".strtolower($nama_pasien)."%' OR LOWER(j.name_real) like '%".strtolower($nama_pasien)."%') ";
		
        if($kodeUser!='')
			$sqlwhere .= " AND b.create_id = ".strtolower($kodeUser);
        
        if($bill=='1'){
            $sqlwhere .= " AND c.not_billed IS NOT TRUE ";
        }else if ($bill=='2'){
            $sqlwhere .= " AND c.not_billed IS  TRUE ";
        }
        
        if($show=='1'){
            $sql = "SELECT date(a.reg_date) as tanggal, a.pid ,b.kode_gk
                    	,(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE d.name_real END) as nama_pasien
                        ,get_name(b.kode_dr) as dokter,b.no_resep,c.kode_brg, c.nama_barang, b.create_id ,get_name(b.create_id) as user_name, b.nama_user, c.kode_satuan, c.banyak,c.harga_satuan ,c.jumlah
                    FROM regpatient a
                    	INNER JOIN transaksi b ON (a.regpid=b.noreg)
                        LEFT JOIN transaksi_d c ON (b.kode_trans = c.kode_trans)
                        LEFT JOIN person d ON (a.pid = d.pid)
                    WHERE date(a.reg_date) BETWEEN '".$mydate1."' AND '".$mydate2."'
                    	AND a.current_dept_nr = '23' AND c.is_apotik = 'f'
                        ".$sqlwhere." ";
		//if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>';
        //$is_rekap = 1;
        if($is_rekap==1) // DETAIL
		{
            $sql = "SELECT a.tanggal,a.pid,a.nama_pasien,a.dokter,a.no_resep,a.create_id,a.user_name,a.kode_brg,a.nama_barang,a.kode_satuan,a.banyak,a.jumlah,a.kode_gk
					FROM (".$sql.") a ,mst_otoritas_d b
					WHERE a.kode_gk=b.kode_otoritas_d AND b.kode_otoritas='2' AND b.is_apotek='0'
						  ".$sqlwheremain." 
					ORDER BY ".$sqlorderby_main." a.nama_barang ";
		}
		elseif($is_rekap==2) // REKAP
		{
			$sql = "SELECT  '-' as tanggal,'-' as pid,'-' as nama_pasien,'-' as dokter,'-' as no_resep, '-' as create_id,'-' as user_name,
                            a.kode_brg,a.nama_barang,a.kode_satuan,SUM(a.banyak) as banyak,SUM(a.jumlah) as jumlah,a.kode_gk
					FROM (".$sql.") a ,mst_otoritas_d b
					WHERE a.kode_gk=b.kode_otoritas_d AND b.kode_otoritas='2' AND b.is_apotek='0'
						  ".$sqlwheremain."
					GROUP BY a.kode_brg, a.nama_barang, a.kode_satuan
					ORDER BY ".$sqlorderby_main." a.nama_barang ";
		}
        }//end $show
        //$rs = $base->dbquery($sql);
        //if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>';
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&cmd=lap_penggunaan_obat&".$k."=".$v;
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($btnXls == 'yes')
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

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
		
		if ($rs->EOF) 
		{
			$tpl->assign(array(
                   'list'	=>'',
                   'VTOTAL'	=> 0,
			));
  		}
		
		$total = 0;
		
		$last_pabrik = '';
		$last_supp 	 = '';
		$resep = "";
        while(!$rs->EOF)
		{
            $tpl->AssignDynamic('list', array(
				'SUBHEADER'			=> $subheader,
				'VTGL'				=> ($rs->fields['tanggal']=='-')? '-' : date('d-m-Y',strtotime($rs->fields['tanggal'])),
				'VUSER'				=> $rs->fields['user_name'],
				'VNAMA_ITEM'		=> $rs->fields['nama_barang'],
				'VSATUAN'			=> $rs->fields['kode_satuan'],
				'VJML'				=> round($rs->fields['banyak'],0),
				'VSUBTOTAL'			=> $this->format_money($base,round($rs->fields['jumlah'],0)),
				'VNORM'				=> ($rs->fields['pid'] == '-')? '-' : $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'		=> $rs->fields['nama_pasien'],
				'VNAMA_DOK'			=> $rs->fields['dokter'],
				'VNO_RESEP'			=> $rs->fields['no_resep'],
			));
			$tpl->parseConcatDynamic('list');
            if($resep!=$rs->fields['no_resep']) $tores += 1;
            $resep = $rs->fields['no_resep'];
            $totem += 1;
            
			$total += round($rs->fields['jumlah'],0);
			
			$rs->moveNext();
		}
        
        if($_SESSION['userdata']->pid==1)
        {
            //var_dump($tores, $totem);
        }
        
		$tpl->assign(array(
			'VTOTAL'		=> $this->format_money($base,$total),
            'VTORES'    => $tores,
            'VTOTEM'    => $totem,
		));
        $this->tpl = $tpl;
	}/*}}}*/

	function sub_lap_tindakan_fisioterapi($base)/*{{{*/
	{
		$dp = new dateparse;
		$is_excel = $this->get_var('is_excel');
		$tpl = $base->_get_tpl('lap_tindakan_rehab.html');
		
		if ($is_excel == 1) 
		{
			$tpl = $base->_get_tpl('lap_tindakan_rehab_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			
		}
		
		$tgl1	= $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	= $this->get_var('tgl2', date('d-m-Y'));
		$date1	= $dp->iddate2isodate($tgl1);
		$date2	= $dp->iddate2isodate($tgl2);
		$nama	= $this->get_var('nama_pasien');
		$rm		= $this->get_var('no_rm');		
		$pid = str_replace('-','',$rm);
		
		$tpl->defineDynamicBlock("row");
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Laporan Pasien Rehabilitasi Medik'),
            'Periode' 			=> $base->getLang('Periode'),
			'Nomor Rekam Medis'	=> $base->getLang('Nomor Rekam Medis'),
			'Pasien'			=> $base->getLang('Pasien'),
			'Nama Pasien'		=> $base->getLang('Nama Pasien'),			
			'tgl1'				=> $tgl1,
			'tgl2'				=> $tgl2,			
			'ALL'				=> $base->getLang('All'),            
			'Periode Tanggal'	=> $base->getLang('Tanggal'),
			'VTGL1'				=> $tgl1,
			'VTGL2'				=> $tgl2,
			'VRM'				=> $rm,
			'VNAMA'				=> $nama,
			'Tanggal' 			=> $base->getLang('Tanggal'),
			'Pasien' 			=> $base->getLang('Pasien'),
			'No.RM' 			=> $base->getLang('No RM'),
			'Nama' 				=> $base->getLang('Nama'),
			'TINDAKAN' 			=> $base->getLang('Tindakan'),
			'PAKET' 			=> $base->getLang('Paket'),
            'SID'   			=> MYSID,
		));
		
		$addSql = "";
		$addSQl .= ($nama!='') ? "AND (r.nama_bebas ILIKE '%$nama%' OR p.name_real ILIKE '%$nama%' )" : "";
		$addSQl .= ($pid!='') ? "AND r.pid=$pid" : "";
		
		$sql = "SELECT r.pid, (CASE WHEN p.pid=0 THEN r.nama_bebas ELSE p.name_real END) as nama
					  --,sum (CASE WHEN a.ptiid in () THEN 1 ELSE 0 END) as MWD
					  ,0 as MWD
					  ,sum (CASE WHEN a.ptiid IN (5131) THEN 1 ELSE 0 END) as US	
					  ,sum (CASE WHEN a.ptiid IN (5140) THEN 1 ELSE 0 END) as ES	
					  ,sum (CASE WHEN a.ptiid IN (5133) THEN 1 ELSE 0 END) as NA	
					  ,sum (CASE WHEN a.ptiid IN (5134) THEN 1 ELSE 0 END) as ND	
					  ,sum (CASE WHEN a.ptiid IN (5137) THEN 1 ELSE 0 END) as BE	
					  ,sum (CASE WHEN a.ptiid IN (5132) THEN 1 ELSE 0 END) as CH_PACK	
					  ,sum (CASE WHEN a.ptiid IN (5141) THEN 1 ELSE 0 END) as LTCT	
					  ,sum (CASE WHEN a.ptiid IN (5144) THEN 1 ELSE 0 END) as EP	
					  ,sum (CASE WHEN a.ptiid IN (5145) THEN 1 ELSE 0 END) as EA	
					  ,sum (CASE WHEN a.ptiid IN (5146) THEN 1 ELSE 0 END) as EG	
					  ,sum (CASE WHEN a.ptiid IN (5153) THEN 1 ELSE 0 END) as MT	
					  ,sum (CASE WHEN a.ptiid IN (5154) THEN 1 ELSE 0 END) as BM	
					  ,sum (CASE WHEN a.ptiid IN (5155,5156) THEN 1 ELSE 0 END) as KT	
					  ,sum (CASE WHEN a.ptiid IN (5152) THEN 1 ELSE 0 END) as TUMBANG	
					  ,sum (CASE WHEN a.ptiid IN (5147,5148) THEN 1 ELSE 0 END) as OT	
					  ,sum (CASE WHEN a.ptiid IN (5149,5150) THEN 1 ELSE 0 END) as SI	
					  ,sum (CASE WHEN a.ptiid IN (5157,5158) THEN 1 ELSE 0 END) as TW	
					  ,sum (CASE WHEN a.ptiid IN (5138) THEN 1 ELSE 0 END) as MWD_US	
					  ,sum (CASE WHEN a.ptiid IN (5139) THEN 1 ELSE 0 END) as MWD_USES	
					  ,sum (CASE WHEN a.ptiid IN (5135) THEN 1 ELSE 0 END) as NA_MWD	
					  ,sum (CASE WHEN a.ptiid IN (5136) THEN 1 ELSE 0 END) as ND_MWD	
					  ,sum (CASE WHEN a.ptiid IN (5142) THEN 1 ELSE 0 END) as CTLT	
					  ,sum (CASE WHEN a.ptiid IN (5151,5828) THEN 1 ELSE 0 END) as OTSI	
					  ,sum (CASE WHEN a.ptiid IN (5827) THEN 1 ELSE 0 END) as OTTW	
					  ,sum (CASE WHEN a.ptiid IN (5829) THEN 1 ELSE 0 END) as OTTWSI
					  ,date(a.tgl_tindakan) as tgl_tindakan
				FROM rehab_medik_tindakan_list a
					LEFT JOIN regpatient r ON (a.regpid=r.regpid)
					LEFT JOIN person p ON (r.pid=p.pid)
				WHERE date(a.tgl_tindakan) BETWEEN date('$date1') AND date('$date2') $addSql
				GROUP BY r.pid, nama ,date(a.tgl_tindakan)";
				
		$rs = $base->dbQuery($sql);		
		
		if ($rs->EOF) {
			$tpl->assign("row","<tr><td colspan='29' align='center'>Data tidak ada.</td></tr>");
		} else {
			while (!$rs->EOF) {
				$tpl->assignDynamic("row",array(
					"VTGL" => $dp->dbtstamp2string($rs->fields['tgl_tindakan']),
					"VRM" => $this->get_medical_record_id($rs->fields['pid']),
					"VNAMA" => $rs->fields['nama'],
					"VMWD" => $rs->fields['mwd'],
					"VUS" => $rs->fields['us'],
					"VES" => $rs->fields['es'],
					"VNA" => $rs->fields['na'],
					"VND" => $rs->fields['nd'],
					"VBE" => $rs->fields['be'],
					"VCHPACK" => $rs->fields['ch_pack'],
					"VLTCT" => $rs->fields['ltct'],
					"VEP" => $rs->fields['ep'],
					"VEA" => $rs->fields['ea'],
					"VEG" => $rs->fields['eg'],
					"VMT" => $rs->fields['mt'],
					"VBM" => $rs->fields['bm'],
					"VKT" => $rs->fields['kt'],
					"VTUMBANG" => $rs->fields['tumbang'],
					"VOT" => $rs->fields['ot'],
					"VSI" => $rs->fields['si'],
					"VTW" => $rs->fields['tw'],
					"V2M" => $rs->fields['mwd_us'],
					"V3M" => $rs->fields['mwd_uses'],
					"VNA_MWD" => $rs->fields['na_mwd'],
					"VND_MWD" => $rs->fields['nd_mwd'],
					"VCTLT" => $rs->fields['ctlt'],
					"VOTSI" => $rs->fields['otsi'],
					"VOTTW" => $rs->fields['ottw'],
					"VOTTWSI" => $rs->fields['ottwsi'],
				));
				
				$t_mwd += $rs->fields['mwd'];
				$t_us	 += $rs->fields['us'];
				$t_es	 += $rs->fields['es'];
				$t_na	 += $rs->fields['na'];
				$t_nd	 += $rs->fields['nd'];
				$t_be	 += $rs->fields['be'];
				$t_ch_pack	 += $rs->fields['ch_pack'];
				$t_ltct	 += $rs->fields['ltct'];
				$t_ep	 += $rs->fields['ep'];
				$t_ea	 += $rs->fields['ea'];
				$t_eg	 += $rs->fields['eg'];
				$t_mt	 += $rs->fields['mt'];
				$t_bm	 += $rs->fields['bm'];
				$t_kt	 += $rs->fields['kt'];
				$t_tumbang	 += $rs->fields['tumbang'];
				$t_ot	 += $rs->fields['ot'];
				$t_si	 += $rs->fields['si'];
				$t_tw	 += $rs->fields['tw'];
				$t_mwd_us += $rs->fields['mwd_us'];
				$t_mwd_uses += $rs->fields['mwd_uses'];
				$t_na_mwd	 += $rs->fields['na_mwd'];
				$t_nd_mwd	 += $rs->fields['nd_mwd'];
				$t_ctlt	 += $rs->fields['ctlt'];
				$t_otsi	 += $rs->fields['otsi'];
				$t_ottw	 += $rs->fields['ottw'];
				$t_ottwsi += $rs->fields['ottwsi'];
				
				$tpl->parseConcatDynamic("row");
				$rs->moveNext();
			}
		}
		
		$tpl->assign (array(
			'T_MWD' => $t_mwd,
			'T_US' => $t_us,
			'T_ES' => $t_es,
			'T_NA' => $t_na,
			'T_ND' => $t_nd,
			'T_BE' => $t_be,
			'T_CHPACK' => $t_ch_pack,
			'T_LTCT' => $t_ltct,
			'T_EP' => $t_ep,
			'T_EA' => $t_ea,
			'T_EG' => $t_eg,
			'T_MT' => $t_mt,
			'T_BM' => $t_bm,
			'T_KT' => $t_kt,
			'T_TUMBANG' => $t_tumbang,
			'T_OT' => $t_ot,
			'T_SI' => $t_si,
			'T_TW' => $t_tw,
			'T_2M' => $t_mwd_us,
			'T_3M' => $t_mwd_uses,
			'T_NA_MWD' => $t_na_mwd,
			'T_ND_MWD' => $t_nd_mwd,
			'T_CTLT' => $t_ctlt,
			'T_OTSI' => $t_otsi,
			'T_OTTW' => $t_ottw,
			'T_OTTWSI' => $t_ottwsi,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_detail_pemeriksaan($base)/* {{{ */
	{
		#$base->db->debug=true;
		$vb=$this->get_var('ket');
		$tdk_p = $this->get_var('ptiid');
		$is_excel = $this->get_var('is_excel');
        $ptiid = $this->get_var('ptiid');
		$inp = $this->get_var('inp');
		if ($is_excel == "1") 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			if($vb=='patient')
				$tpl = $base->_get_tpl('statistik_rehab_result.html');
			else
				$tpl = $base->_get_tpl('statistik_rehab_result2.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
			$print = "";
		}
		else if($is_excel == "2")
		{
			 if($vb=='patient')
                                $tpl = $base->_get_tpl('statistik_rehab_result.html');
                        else
                                $tpl = $base->_get_tpl('statistik_rehab_result2.html');
			$print = "<script>window.print();window.close();</script>";
		}
		else
		{
			$tpl = $base->_get_tpl('statistik_rehab_result.html');
			$print = "";
			/*if($vb=='patient')
				$tpl = $base->_get_tpl('statistik_rehab_result.html');
			else
				$tpl = $base->_get_tpl('statistik_rehab_result2.html');*/
		}
		$tpl->defineDynamicBlock('row');
		if($ptiid!='')
            $SQLptiid = " AND A.ptiid=".$ptiid;
        
		if($inp!='' && $inp!='all')
            $SQLptiid .= " AND B.is_inpatient='".$inp."' ";
			
	    $sql="SELECT A.ptiid,A.regpid,C.name_real,C.date_birth,C.sex,TO_CHAR(A.tgl_tindakan,'D,DD-MM-YYYY') AS tgl_tindakan,
				   B.is_inpatient,C.pid,D.tdkname 
			FROM rehab_medik_tindakan_list A
			INNER JOIN regpatient B ON A.regpid=B.regpid
			INNER JOIN person C ON B.pid=C.pid 
			INNER JOIN poly_tdk_list D ON A.ptiid=D.ptiid 
			INNER JOIN department E ON B.current_dept_nr=E.did 
			WHERE date(A.tgl_tindakan) BETWEEN '".$this->get_var('yy')."-".$this->get_var('mm')."-".$this->get_var('dd')."' 
			  AND '".$this->get_var('yy2')."-".$this->get_var('mm2')."-".$this->get_var('dd2')."' ".$SQLptiid." 
			  AND ((A.paket_parent_ptid IS NULL AND A.jml_tdk_paket IS NULL) OR (A.jml_tdk_paket ISNULL AND A.paket_parent_ptid IS NOT NULL))
			  AND A.is_confirmed='t' --AND A.is_paket_closed='t' 
		  ";
			  
	    if($tdk_p != '')
		{
			$sql .= "AND A.ptiid ={$tdk_p} ";
		}
		
		if($vb=='patient')
		{
			$sql .= "ORDER BY C.name_real";
		}
		else
		{
			$sql .= "ORDER BY A.tgl_tindakan,C.name_real ASC";
		}
		
		//echo "<pre>$sql</pre>";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="11">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
		
			$hari=substr($rs->fields['tgl_tindakan'],0,1);
			switch($hari)
			{
				case 1 : $nama_hari=''.$base->getLang('Minggu').'';
						 break;
				case 2 : $nama_hari=''.$base->getLang('Senin').'';
						 break;
				case 3 : $nama_hari=''.$base->getLang('Selasa').'';
						 break;
				case 4 : $nama_hari=''.$base->getLang('Rabu').'';
						 break;
				case 5 : $nama_hari=''.$base->getLang('Kamis').'';
						 break;
				case 6 : $nama_hari=''.$base->getLang('Jumat').'';
						 break;
				case 7 : $nama_hari=''.$base->getLang('Sabtu').'';
						 break;
			}
			
			$tgl_=substr($rs->fields['tgl_tindakan'],2,10);
			$hari_tgl=$nama_hari . ', ' . $tgl_;
		
		
			// ================= BEGIN HITUNG UMUR ================== //
			
			$array2=explode('-',$rs->fields['date_birth']);
			$a2=0;
    		while(list($key2,$val2)=each($array2))
    		{
      			$tanggal2[$a2]=$val2; 
				if(ereg('^0',$tanggal2[$a2]))
					$tanggal2[$a2]=substr($tanggal2[$a2],1,1);
			
				$a2+=1; 
    		}
	
			$th=date('Y');
			$bl=date('n');
			$dy=date('j');
			
			$now=$dy+($bl*30)+($th*365);
			$msk_kerja=$tanggal2[2]+($tanggal2[1]*30)+($tanggal2[0]*365);
			$sel=$now-$msk_kerja;
			
			if($sel>=365)
			{
				$sel2=intval($sel/365);
				$sel2.=' thn';
			}
			else
			{
				$sel2=intval($sel/30);
				$sel2.=' bln';
			}			
			
			// ================== END HITUNG UMUR ====================== //
			
			
			$is_in=$rs->fields['is_inpatient'];
			if($is_in=='t')
				$is_inp='RI';
			else
				$is_inp='RJ';
			
			$vnama = $rs->fields['name_real'];
			$vjumlah = $rs->fields['jum'];
			$total += $vjumlah;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VNAMA'		=> $vnama,
				'vtgl'		=> $hari_tgl,
				'VJUMLAH'	=> $vjumlah,
				'vdiag'		=> '-',
				'vcmr'		=> '-',
				'vtin'		=> $rs->fields['tdkname'],
				'umr'		=> $sel2,
				'sex'		=> $rs->fields['sex'],
				'vket'		=> $is_inp,
				'VMRN'		=> $this->get_medical_record_id($rs->fields['pid']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		
		$info = " &nbsp;&nbsp;&nbsp;&nbsp;".$base->getLang('periode')." : ".$this->Q['dd']."-".$this->Q['mm']."-".$this->Q['yy']." ".$base->getLang('sampai ')." ".$this->Q['dd2']."-".$this->Q['mm2']."-".$this->Q['yy2'];
		$tpl->assign(array(
			'NAMA'		=> $base->getLang('Nama Pasien'),
			'TOTAL'		=> $total,
			'INFO'		=> $info,
		));		
		
		
		$tpl->assign(array(
		'MRN'=>$base->getlang('MRN'),
		'NAMA'=>$base->getlang('Nama Pasien'),
		'TGL'=>$base->getlang('Hari/Tanggal'),
		'DIAG'=>$base->getlang('Diagnosa'),
		'SEX'=>$base->getlang('SEX'),
		'KET'=>$base->getlang('RJ/RI'),
		'UMR'=>$base->getlang('UMUR'),
		'CR'=>$base->getlang('CHARGE SHEET'),
		'TIN'=>$base->getlang('Tindakan'),
		'PRINTJS' => $print,
		));
		$this->tpl = $tpl;
	}/* }}} */

	function sub_lap_hapus_tindakan($base) /* {{{ */
	{
		// if($this->S['userdata']->pid==1) $base->db->debug = true;
		$tpl = $base->_get_tpl('lap_hapus_tindakan.html');
		$tpl->defineDynamicBlock('row');
		$is_excel = $this->get_var('is_excel');    
		$tgl1 = $this->get_var('tgl1', date('01-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$vrm = $this->get_var('no_rm');
		$nama_pasien = $this->get_var('nama_pasien');

		if ($is_excel == "1") 
		{
			$tpl->defineDynamicBlock('search'); $tpl->assign('search','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_hapus_tindakan.xls');			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);			
		}

		$addsql = "";
		if($vrm) $addsql .= " AND c.pid=".str_replace('-','',$vrm);
		if($nama_pasien) $addsql .= " AND UPPER(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) LIKE UPPER('%{$nama_pasien}%')"; 

		$sql = "SELECT h.name_real as user_hapus, TO_CHAR(b.tgl_tindakan, 'DD-MM-YYYY HH24:MI:SS') as tgl_tindakan,
									a.jmid, c.pid, c.regpid, c.no_reg, (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) as name_real,
							    (CASE WHEN c.is_inpatient='f' THEN 
							    	'Rawat Jalan - ' || COALESCE(e.name_formal,'')
							    ELSE 
							    	'Rawat Inap - ' || COALESCE(f.class_name,'') || ' ' || COALESCE(f.room_prefix,'') || ' ' || COALESCE(f.bed_prefix,'') END) as tipe_kunjungan,
							    b.diagnosa, g.tdkname as tindakan
						--FROM rehab_jangmed_order_history a
						FROM rehab_jangmed_order a
							INNER JOIN rehab_medik_tindakan_list_history b ON b.jmid=a.jmid
						    INNER JOIN regpatient c ON a.regpid=c.regpid
						    INNER JOIN person d on c.pid=d.pid
						    INNER JOIN department e ON e.did=c.current_dept_nr
						    LEFT JOIN vhotel_allbed f ON f.hbid=c.current_bed_nr
						    INNER JOIN poly_tdk_list g ON g.ptiid=b.ptiid
						    INNER JOIN person h ON h.pid=b.del_id
						WHERE DATE(b.tgl_tindakan) BETWEEN '{$tgl1}' AND '{$tgl2}' {$addsql}
						ORDER BY b.tgl_tindakan DESC";
		if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&cmd=lap_penggunaan_obat&".$k."=".$v;
    }
    $link .= $add_link;
    //echo $link;
    global $QUERY_STRING;
    $QUERY_STRING = $link;
    
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($btnXls == 'yes')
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

    if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");

    $no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
    while(!$rs->EOF) {
    	//hapusorderfisioterapi_pid250_regpid70300_jmid16053 hanya test bakal nyambung kagak
    	$tpl->assignDynamic('row', $rs->fields);
    	$tpl->assignDynamic('row', array(
    		'NO' => $no++,
    		'nojmid' => $this->get_admit_key($rs->fields['jmid']),
    		'norm' => $this->get_medical_record_id($rs->fields['pid']),
    		'alasan' => str_replace('hapusorderfisioterapi_pid'.$rs->fields['pid'].'_regpid'.$rs->fields['regpid'].'_jmid'.$rs->fields['jmid'].' ','',$base->dbGetOne("SELECT description FROM auth_history WHERE autgid=9 AND UPPER(description) LIKE UPPER('%jmid{$rs->fields['jmid']}%')"))
    	));
    	$tpl->parseConcatDynamic('row');
    	$rs->moveNext();
    }

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'vrm' => $vrm,
			'nama_pasien' => $nama_pasien,
			'sid' => MYSID
		));

		$this->tpl = $tpl;
	} /* }}} */

	function sub_get_package_expired($base) /* {{{ */
	{
		$base->db->debug = 1;
		$mknow = mktime(0,0,0,date('m'),date('d'),date('Y'));
		$sql = "SELECT aa.*
						FROM (
								SELECT c.pid, b.tdkname, a.paket_parent_ptid as ptid
								     , count(case when (a.paket_parent_ptid = d.ptid) THEN d.ptid else d.ptid end) as jml
								     , (SELECT TO_CHAR(x.tgl_tindakan,'YYYY-MM-DD') FROM rehab_medik_tindakan_list x WHERE x.paket_parent_ptid=a.paket_parent_ptid ORDER BY x.ptid DESC LIMIT 1) as tgl_tindakan
								     , b.packet_expired
								FROM rehab_medik_tindakan_list a, poly_tdk_list b, regpatient c, rehab_medik_tindakan_list d
								WHERE a.regpid = c.regpid
								     AND a.ptiid = b.ptiid 
								     AND d.ptid = a.paket_parent_ptid
								     AND a.is_paket_closed IS NOT TRUE AND c.pid>0
								     AND b.packet_expired NOTNULL
								GROUP BY c.pid, b.tdkname, a.paket_parent_ptid, b.packet_expired
								HAVING  SUM(CASE WHEN (a.jml_tdk_paket IS NULL) THEN 1 ELSE 1  END) < max(a.jml_tdk_paket)
							) aa";
		$base->dbsetMode(ADODB_FETCH_ASSOC);
		$rs = $base->dbquery($sql);

		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		$ok = true;
		while(!$rs->EOF) {
			$rtgl = explode('-', $rs->fields['tgl_tindakan']);
			$mktgl = mktime(0,0,0,$rtgl[1],$rtgl[2]+$rs->fields['packet_expired'],$rtgl[0]);

			if($mknow > $mktgl) {
				echo "Sudah Expired: {$this->get_medical_record_id($rs->fields['pid'])}, Tgl. Expired: ".date('d-m-Y', $mktgl)."<br>";
				$sqlu = "UPDATE rehab_medik_tindakan_list SET is_paket_closed = 't' WHERE ptid = {$rs->fields['ptid']}";
				echo $sqlu . '<br>';
				if($ok) $ok = $base->dbquery($sqlu);
				else break;
			}

			/*echo $mknow . ' || ' . $mktgl . '<br>';
			echo date('d-m-Y', $mknow) . ' || ' . date('d-m-Y', $mktgl) . '<br>';
			echo "<pre>"; print_r($rs->fields); echo "</pre>";*/
			$rs->movenext();
		}

		if(!$ok || $base->db->debug){
			$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
			$base->db->RollBackTrans();
			$base->kcfg['soft_error'] = false;
			die('Error OR Debug');
		}else{
			$base->db->CommitTrans();
			$base->kcfg['soft_error'] = false;
			die('Success.');
		}

	} /* }}} */
	
}
?>
