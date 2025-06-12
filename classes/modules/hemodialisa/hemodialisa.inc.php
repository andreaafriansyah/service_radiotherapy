<?php
/**
 * @author Rio Riyanto <rio@terakorp.com> 
 * @last Thu Sep 30 11:06:07 WIT 2004 ///
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class hemodialisa extends modules
{
	var $tpl = "";
	var $modname = "Hemodialisa";
	var $pesan = "";
    var $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";
	
	//parameter 'base' is a caller class that extends base class
	function hemodialisa(&$base,$submenu="")/*{{{*/
	{
        if (!defined("BASE_LOADED")) die("hemodialisa: base class not loaded");
    
        //run parent's constructor
        $this->modules();
    
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("hemodialisa: no submenu '$submenu' function");
        return $this;
	}/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','hemodialisa');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_hemodialisa($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		/*$menus = array(
			//$base->getLang('Setup Jenis Tindakan')   => '?mod=hemo&cmd=setup_hemo&' .MYSID,
			//$base->getLang('Daftar Tunggu Pasien')   => '?mod=hemo&cmd=list_order_hemo&' .MYSID
			$base->getLang('Daftar Pesanan')   => '?mod=hemodialisa&cmd=list_order_hemo&'.MYSID,
			//$base->getLang('Pmk Obat dan Alkes')   => '?mod=patient_obat&regpid={REGPID}&pid={PID}&'.MYSID,
			$base->getLang('Laporan Hemodialisa')   => '?mod=rekap_hemodialisa&'.MYSID
				     );*/
		
		$menus = array(
			$base->getLang('Daftar Pesanan')   => array('pesanan.png','?mod=hemodialisa_detail&cmd=list_order_hemo&' .MYSID),
			$base->getlang('Daftar Paket Hemodialisa')=> array('laporan.png', '?mod=hemodialisa_detail&cmd=paket_hemodialisa&' . MYSID),
			$base->getlang('Laporan')=> array('laporan.png',
                                                array( 
                                                $base->getLang('Laporan')=> '?mod=hemodialisa_report&cmd=rekap_hemodialisa&' .MYSID,
                                                $base->getLang('Pemeriksaan Per Parameter')	=> '?mod=hemodialisa_report&cmd=perparam&'.MYSID,
                                                $base->getLang('Pemeriksaan Terbanyak')	=> '?mod=hemodialisa_report&cmd=pemterbanyak&'.MYSID,
                                                )),
				//$base->getLang('Per Item') => '?mod=hemodialisa_statistik_search&' . MYSID,
                		//$base->getLang('Semua Item')=> '?mod=hemodialisa_statistik_search_all&' . MYSID,
                                //$base->getLang('Lap. Pasien Perusahaan') => '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
				//)),
			);
		
		/*foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
				'TOP' => $v,
				'TITLE' => $k));
			$tpl->parseConcatDynamic('lst');
		}*/
        $mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl);  
		
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_hemodialisa_menu_setup ($base)//*{{{*/
        {
                $tpl = $base->_get_tpl("top_menu_sub_hemo.html");
                $tpl->defineDynamicBlock('lst');
                $tpl->Assign(array(
      			'SUBMODULENAME' => 'Laporan Hemodialisa'));
                $menus = array(
                $base->getLang('Lap. Pasien Perusahaan') => '?mod=rekap_perusahaan&' . MYSID,
                $base->getLang('Lap. Hemodialisa')=> '?mod=hemodialisa_lap&cmd=rekap_hemodialisa&' . MYSID,
                //$base->getLang('Tambah Test')=>'?mod=laboratorium_newtest&'.MYSID,
                //$base->getLang('List Test') => '?mod=laboratorium_listjob&' . MYSID,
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

  /*----------------------Setup Osteoporosis----------------------*/

  function sub_setup_hemo($base)/*{{{*/
  {
    $ptiid=$this->get_var('ptiid',0);
    if ($ptiid)
    {
      $did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid");
    }
    else $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemo'");
    $tpl = $base->_get_tpl('list_tindakan_poliklinik.html');
    $tpl -> defineDynamicBlock('row');

    $act= $this->get_var('act');

    /*$sql1 = "SELECT name_short,did FROM poly_list ORDER BY name_short";
    $rs1  = $base->dbQuery($sql1);
    $lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
  */

    $tpl->assign(array(
              'TITLE'=>$base->getLang('Daftar Tindakan'),
              'ND'=>"",
              'LND'=>"",
              'KODE'=>$base->getLang('KODE'),
              'NAMA'=>$base->getLang('Nama Tindakan'),
              'TARIF'=>$base->getLang('Tarif Umum'),
              'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
              'ADD' =>  $base->getLang('Tambah Tindakan'),
              'DID'=>$did,
              'SID'=>MYSID
              ));

    $sql = ($did != '')?"SELECT a.* FROM poly_tdk_sub a WHERE a.did=$did ORDER BY a.ptsid":"SELECT a.* FROM poly_tdk_sub a WHERE a.did=-1 ORDER BY a.ptsid";
    $rs1 = $base->dbquery($sql);
    $kosong = ($did != '')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>": "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='red'>Pilih Nama Departemen !</font></center></td></tr>";
    if ($rs1->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    $no = 1;
    $max = 0;
    while (!$rs1->EOF):
      $tpl->assign('KOSONG' ,'');
      $ptsid=$rs1->fields['ptsid'];
      $sql = "SELECT * FROM poly_tdk_list WHERE ptsid=$ptsid ORDER BY ptiid";
      $rs2 = $base->dbquery($sql);

      $tpl->assignDynamic('row',array(
            'PARENT'  =>  '<tr height="2" bgcolor="#000000"><td colspan="4"></td></tr>',
            'BGCOLOR' =>  "#DEE0E0",
            'CHECK' =>  '<a href=""><img src="images/icon/waiting.gif" onClick="NewWindow(\'?mod=edit_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.MYSID.'\',\'EditTindakan\',\'490\',\'150\',\'yes\');return false;" alt="Edit Nama Sub Tindakan" border=0></a> <a href="?mod=del_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.MYSID.'"><img src="images/icon/cancel_admission.gif" onclick="return confirm(\'Anda yakin akan menghapus Sub+Data Tindakan ini?\');" alt="Delete Sub Tindakan" border=0></a>',
            'VKODE' =>  '<strong>&nbsp;'.$no.'<strong>',
            'VNAMA' =>  '<strong>&nbsp;'.$rs1->fields['subname'].'<strong>',
            'VTARIF'  =>  '',
            'VTARIF_KHUSUS'=>''
            ));

      $tpl->parseConcatDynamic('row');

      while (!$rs2->EOF):
        $ptiid = $rs2->fields['ptiid'];
        $kd_tdk = $rs2->fields['tdkcode'];
        $nm_tdk = $rs2->fields['tdkname'];
        $tarif = $this->format_money($base,$rs2->fields['tdkprice']);
        $tarif_khusus = '<a href="?mod=poly_harga_khusus&ptiid='.$ptiid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'rehab_medik\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="Lihat Harga Khusus" width="16" height="16" border="0" align="absmiddle"></a>';
        $tpl->assignDynamic('row',array(
            'PARENT'  =>  '',
            'CHECK' =>  '',
            'BGCOLOR' =>  "#F3F3F8",
            'VKODE' =>  '&nbsp;'.$kd_tdk,
            'VNAMA' =>  '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="?mod=edit_list_tindakan&did='.$did.'&ptsid='.$ptsid.'&ptiid='.$ptiid.'&'.SID.'#aedit">'.$nm_tdk.'</a>',
            'VTARIF'  =>  $tarif,
            'VTARIF_KHUSUS' =>  $tarif_khusus
            ));
        $tpl->parseConcatDynamic('row');
        $rs2->moveNext();
        $max++;
      endwhile;
      $no++;
      $rs1->moveNext();
    endwhile;
    $this->tpl=$tpl;
  }/*}}}*/


	/*---------------------Daftar Tunggu Pasien Osteoporosis--------------------*/
			
	function sub_list_order_hemo($base)/*{{{*/
	{
		//$base->db->debug = true;
    $is_print = $this->get_var('is_print');
		$tpl = $base->_get_tpl('hemodialisa_list_order.html');
    if($is_print=='yes') {
      $tpl = $base->_get_tpl('hemodialisa_list_order_prn.html');

      $vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
      $vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
      $vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
      $vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
      $vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
      $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
      $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
      $vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");

      $tpl->assign(array(
        'RSLOGO' => $vlogo,
        'RSNAME' => $vcompanyname,
        'RSADDR' => $vcompanyaddress,
        'RSPHONE' => $vcompanyphone,
        'RSFAX' => $vcompanyfax,
        'RSCITY' => $vcompanycity,
        'RSPROV' => $vcompanyprovinsi,
        'VNPWP' => $vcompanynpwp,
    ));
    }
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');
            
        $regpid = preg_replace("/\D/","",$this->get_var('regpid'));
		//$regpid = $this->get_reg_id($base,$regpid);
		//$pid = $this->get_var('pid');
        //edit icep
        $pid = trim($this->get_var('pid'));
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
        $pid = preg_replace("/\D/","",$rm_pas);
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
        
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end = $this->get_var('enddate', date('d-m-Y'));
		$is_inp = $this->get_var('is_inp');
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].''.$tgl[1].''.$tgl[0];
		$enddate = $tgl2[2].''.$tgl2[1].''.$tgl2[0];

		$status_bill = $this->get_var('status_bill', 'x');
		
		if($regpid!='')
			$addsql.= " AND b.no_reg='$regpid'";
		
		if($pid!='')
			$addsql.= " AND b.pid='$pid'";
			
		if($nama!='')
			$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";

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
           
		$tpl->assign('JAVA','');
			$tpl->assign(array(
                'pid' => $this->get_var('pid'),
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
				'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Pasien Unit Hemodialisa'),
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
				'SID'				=>MYSID,
				'FUNGSI'			=>$base->getLang('Fungsi'),
				'CBSTATBILL'		=> $cbstatbill,
				'TYPE_REG'			=> $base->getLang('Jenis Registrasi'),
				'CBTYPE_REG'		=> $cbtypereg,
			));
						
			if($stator == "buka")
			{
				//$addsqlfilter = " AND a.is_finished IS NOT TRUE ";
                //$addsqlfilter2 = " ";
                $addsqlfilter = " AND a.is_finished IS NOT TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
				$addsqlfilter2 = "";
			}
			if($stator == "tutup")
			{
				$addsqlfilter = " AND a.is_finished IS TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
				$addsqlfilter2 = " ";
			}
			if($stator == "all")
			{
				$addsqlfilter = " AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."'  ";
				$addsqlfilter2 = " AND DATE(b.reg_date) BETWEEN '".$startdate."' AND '".$enddate."'  ";
			}

			if ($status_bill != 'x')
			{
				$addsqlfilter .= " AND COALESCE(d.is_closed, 'f') = '$status_bill'";
				$addsqlfilter2 .= " AND 'f' = '$status_bill'";
			}

			if ($is_inp !='')
			{
				if ($is_inp == 'z')
				{
					$addsqlfilter .= " AND b.current_dept_nr = 18";
					$addsqlfilter2 .= " AND b.current_dept_nr = 18";
				}
				elseif ($is_inp == 't')
				{
					$addsqlfilter .= " AND b.is_inpatient = 't'";
					$addsqlfilter2 .= " AND b.is_inpatient = 't'";
				}
				elseif ($is_inp == 'f')
				{
					$addsqlfilter .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
					$addsqlfilter2 .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
				}
			}
				
            $sql = "SELECT * FROM (SELECT a.regpid,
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
											(SELECT d.name_short FROM department d WHERE TRUE $addsql  AND d.did = b.current_dept_nr) AS deptname,
											a.is_finished
											, d.status_bill, d.is_closed, b.no_reg as regnum
											,a.notes
									FROM jangmed_order a
											INNER JOIN regpatient b on (a.regpid=b.regpid AND b.is_perjanjian='f')
											inner join person c on (b.pid=c.pid AND c.is_dead='f')
									LEFT JOIN (SELECT a.jmid, c.is_closed, (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill
										FROM hemodialisa_tindakan_list a
										LEFT JOIN bill_patient_row b ON a.ptid = b.bill_id AND b.bphid = 42
										LEFT JOIN bill_patient c ON b.bpid = c.bpid
										GROUP BY a.jmid, c.is_closed, status_bill) d ON a.jmid = d.jmid
									WHERE TRUE $addsql
												$addsqlfilter AND 
												a.status='f'
											/*AND a.did=(SELECT c.did 
														FROM department c
														WHERE c.dept_code='hemodialisa')*/									union all
									SELECT b.regpid, 
											b.reg_date AS tgl_order,
											'' AS diagnosa,0 AS jmid,b.pid AS pid,
											b.regpid AS regpid,b.is_inpatient AS is_inpatient,
											b.nama_bebas AS nama_bebas,b.ifirm_id AS ifirm_id,
											c.name_real AS name_real,
											c.sex AS sex,c.name_marga AS name_marga,d.name_short AS deptname,
											'f' as is_finished
											, 'Belum Lunas' AS status_bill, 'f' AS is_closed, b.no_reg as regnum
											,'' as notes
									 FROM regpatient b INNER JOIN person c ON b.pid=c.pid INNER JOIN department d
									 		ON b.current_dept_nr=d.did
									 WHERE TRUE 
									 		$addsql 
									 		$addsqlfilter2 AND 
											b.current_dept_nr='81' AND  
									 		b.regpid NOT IN (SELECT b.regpid FROM jangmed_order b )) XY 
					ORDER BY XY.tgl_order DESC";
			/*
            if($_SESSION['userdata']->pid == 1) {
				echo '<pre>';
				echo $sql;
				echo '</pre>';
			}*/
            /* closed by icep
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
						$l .= $links[$y]."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
			}
            */
            //new paging 9-4-12 
            
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
            foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v."&cmd=list_order_hemo";
			}
			$link = $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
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

			$num =(@intval($this->Q['row']))*($base->kcfg['maxnum']);
			$no=1;
			$regpid='';
			$no_order='';
			while(!$rs->EOF)
			{

				//$img = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
				if($rs->fields['is_finished'] == 't'){
					$img = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'&unfinish=t\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/tindakan.gif" title="'.$base->getLang('Batal Selesai Pasien  Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
				}else{
					$img = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
				}



				$img_edit = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_edit&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/edit.gif" title="'.$base->getLang('Edit').'" width="16" height="16" border="0" align="absmiddle"></a>';
				//add icep 9-4-12
                $hapus = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_delete&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,200,\'yes\');return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Hapus Order').'" width="16" height="16" border="0" align="absmiddle"></a>';
				$img_x = '<img src="images/icon/closed.gif" title="Detail Order" alt="'.$base->getLang('detail').'" width="18" height="18" border="0" align="absmiddle">';
				if($rs->fields['jmid']==0)
					$ket_href="<a href=?mod=tindakan_hemodialisa&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID." onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";
				else
					$ket_href="<a href=?mod=tindakan_hemodialisa&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID. " onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";	
				
				$bgcolor="#EEEEEE";
				$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
				//$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
				// $url  = $base->kcfg['url']."index5.php#m/patient/medical_support/?pid=".$rs->fields['pid']."&regnum=".$rs->fields['regnum']."&regpid=".$rs->fields['regpid']."&mdl=Hemo&back=true&".MYSID;
				$url  = $base->kcfg['url']."index5.php#m/patient/patient_notes/?pid=".$rs->fields['pid']."&regnum=".$rs->fields['regnum']."&regpid=".$rs->fields['regpid']."&tab=tabSOAP&".MYSID;
				$vnama_pasien = "<a href=\"{$url}\" onclick=\"window.top.location.replace(this.href);return false;\">{$vnama_pasien}</a>";

				$jmid = $rs->fields['jmid'];
				
				$sql_1 ="SELECT a.ptid,a.hemodialisa_ke, a.tgl_tindakan, a.paket_parent_ptid, a.diagnosa, b.tdkname, a.jml_tdk_paket
						FROM hemodialisa_tindakan_list a, poly_tdk_list b
						WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." AND a.jmid = ".$jmid." 
						order by hemodialisa_ke asc";
				
				$rs_diag = $base->dbQuery($sql_1);			
				$c2 = count($rs_diag->fields);				
				
				$tdk_diag2 = '';
				$order_treat ='';
				$tdk_diag ='';
				$order_treat ='';
				$hemoke = '';
				if($c2>1){
					while(!$rs_diag->EOF)
					{								
						// cek kalo paket, order nya itu tindakan yang keberapa
						if($rs_diag->fields['paket_parent_ptid']!='')
						{ 
							$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
															  FROM hemodialisa_tindakan_list 
															  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
															  		AND paket_parent_ptid <> ptid 
																	AND tgl_tindakan <= '".$rs_diag->fields['tgl_tindakan']."'");					
						}
						else
						{ 
							$counter_paket = '';
						}
						$tdk_diag .= $rs_diag->fields['tdkname'];
						$tdk_diag .= ($rs_diag->fields['jml_tdk_paket'] > 0) ? '<strong> [Paket='.$rs_diag->fields['jml_tdk_paket'].']</strong>' : '';
						$tdk_diag .= (($counter_paket < 1)? '' : ' ('.$base->getLang('Tindakan ke ').$counter_paket.')').",<br> ";
						
						if($rs_diag->fields['paket_parent_ptid']!='' && $rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'])
						{
							$counter_per_reg = $base->dbgetone("SELECT COUNT(ptid) 
															  FROM hemodialisa_tindakan_list 
															  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																	AND paket_parent_ptid <> ptid 
																	AND regpid = ".$rs->fields['regpid']."
																	AND tgl_tindakan > '".$rs_diag->fields['tgl_tindakan']."'");		
						}
						
						if($rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'] && $rs_diag->fields['paket_parent_ptid'] !='' && $counter_per_reg < 1)
							$tdk_diag .= "<strong><font color='red'>".$base->getLang("BELUM ADA TINDAKAN")."</font></strong><br>";
						
						$diag = $rs_diag->fields['diagnosa'];
						$hemoke .= $rs_diag->fields['hemodialisa_ke'].", ";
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
					//$hemoke = $rs_diag->fields['hemodialisa_ke'];
				}                
					//echo $rs_diag->fields['hemodialisa_ke'];			

				$status_bill = $base->dbGetOne("SELECT (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Sudah Bayar' ELSE 'Belum Bayar' END) AS status_bill
												FROM hemodialisa_tindakan_list a
												LEFT JOIN bill_patient_row b ON a.ptid = b.bill_id AND b.bphid = 42
												LEFT JOIN bill_patient c ON b.bpid = c.bpid
												WHERE a.jmid = ".@intval($jmid));
				// list roid
				$tpl->assignDynamic('row',array(
							'VNO' => $no+$num,
							'VNO_RM' =>$this->get_medical_record_id($rs->fields['pid']),
							'VNOREG' =>$this->get_admit_id($rs->fields['regpid']),
							'VNM_PASIEN' =>	$vnama_pasien,
							'VTGL_ORDER' =>	$d->dbtstamp2stringlong($rs->fields['tgl_order']),
							'VNO_ORDER' =>	str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
							'VSEX' =>	"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\">",
							'V_ROMID' =>	$rs->fields['jmid'],
							'V HEMO' =>	$hemoke,
							'VREGPID' =>	$rs->fields['regpid'],
							'VJNS_PASIEN'=>($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),
							'BGCOLOR'			=>$bgcolor,
							'PRT'			=>$print,
							'vtindak' => $tdk_diag2,
							'VTREAT'  => $order_treat,	
							'VSTATUS' => ($rs->fields['is_finished']=='t') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
							'IMG' => $img, // ($rs->fields['is_finished']) ? '' : $img,
							'IMG_CONS'	=>$ket_href,
                            'IMG_DEL'	=>$hapus,
                            'IMG_EDIT'	=>$img_edit,
                            // 'VSTATUS_BILL'	=>$status_bill,
                            'VSTATUS_BILL'		=> $rs->fields['status_bill'],
                            'CAT_KLINIS'		=> $rs->fields['notes'],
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
    if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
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
  $tpl->assign('JMID', $this->get_var('jmid') );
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
                'TIMENOW' => date('H:m',time()),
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
			$regpid = $this->get_var('regpid');
			$jmid = $this->get_var('jmid');
      $tgl_selesai = date("y-m-d H:i:s");
      $diagnosa ="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->P['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->P['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->P['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->P['diagnosa_p']."</td></tr></table>"; 
        
      //$result_note=

			$datenow = date('Y-m-d H:m:s', time());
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
                $datenow = date('Y-m-d H:m:s', time());
                $tester_id = $_SESSION['userdata']->pid;
        
                 if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
                 {
                      die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
                 }
                 else
                 {
            				//insert in to ops_diagnosa 
            				
            						$base->kcfg['soft_error'] = true;
            						$base->db->BeginTrans();
            
            			$sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            			$rs = $base->dbquery($sql);
            			$newsql = $base->db->getInsertSQL($rs,$record);
            			$ok =$base->dbquery($newsql);
            /*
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
                  */
            				if(!$ok){
            					$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
            					$base->db->RollBackTrans();
            				}else{
            					$base->db->CommitTrans();
            				}
                }
        
                die("<script language=\"javascript\">alert('Data sudah disimpan'); window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
			}
		}/*}}}*/
  
	function sub_discharged($base){/*{{{*/		
		
		$regpid = $this->get_var('regpid');
		$jmid		= $this->get_var('jmid');

    $tpl = $base->_get_tpl('patient_discharge_login.html');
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
					
						if($rs1&&$rs2){
							$base->db->CommitTrans();
							die("<script language='javascript'>window.close();window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');	</script>");
					
						}else{
								$this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
								$base->db->RollBackTrans();
						}
			}else{
				$this->errormsg = $base->getLang('Password salah.');
			}
		}
		$tpl->assign(array(
						'PID' => $this->Q['pid'],
						//'V_ROMID' => $romid,
						'REGPID' => $this->Q['regpid'] . '&'. MYSID,
						'TITLE' => $base->getLang('Pasien Keluar'),
						'LOGIN' => $base->getLang('Simpan'),
						'REASON' => $base->getLang('Alasan Keluar'),
						'ENTER' => $base->getLang('Password Autorisasi'),
						'CLOSE' => $base->getLang('Batal'),
						'VACT_REF' =>'discharged',
						'HREF' =>'rehab_medik1&cmd=discharged&jmid='.$jmid,
						'ERRMSG' => $this->errormsg
					));
		$this->tpl = $tpl;
		}/*}}}*/


	function sub_rekap_hemodialisa($base)/*{{{*/
	{
		/*~~~ by akim ~~~*/
		/*Edit all by zuly dan kalo ada yang mau ngedit ask me before hehehehe */
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        //edit dikdik :D
                
		$is_print = $this->get_var('is_print','');
		$is_excel = $this->get_var('is_excel','');
		
		if ($is_print == '1') {
			if ($is_excel == '1') {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=rekap_hemodialisa.xls');
				$tpl = $base->_get_tpl('rekap_hemodialisa_print.html');
			} else	{
				$tpl = $base->_get_tpl('rekap_hemodialisa_print.html');
			}
		} else {
			$tpl = $base->_get_tpl('rekap_hemodialisa.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_tindakan($base,$tpl);
		$dp=new dateparse;
		
		$ds=$this->get_var('ds',date('d'));
		$ms=$this->get_var('ms',date('m'));
		$ys=$this->get_var('ys',date('Y'));
		$de=$this->get_var('de',date('d'));
		$me=$this->get_var('me',date('m'));
		$ye=$this->get_var('ye',date('Y'));
		
		$sql="select 'Tanggal','0' as orderby  UNION select 'Nama Pasien','1' as orderby  UNION select 'Tindakan','2' as orderby";
		$sdate=$ys.'-'.$ms.'-'.$ds;
		$rs=$base->dbquery($sql);

		$ftid = @intval($this->get_var('ftid'));
		$rs_ft = $base->dbquery("SELECT 'Umum', -1 UNION ALL
			SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
		$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

		$shift = $this->get_var('shift');
		$rs_shift = $base->dbquery("SELECT 'Pagi' UNION ALL
			SELECT 'Siang' UNION ALL
			SELECT 'Sore' UNION ALL
			SELECT 'Malam'");
		$cb_shift = $rs_shift->getMenu2('shift', $shift, true, false, 0, 'id="shift" class="textbox"');
		
		$tpl->Assign(array(
			'VORDER'=>$rs->getMenu2('orderby',$this->get_var('orderby'),true,false,0,"class=textbox"),
			'VSD'=>$dp->get_combo_option_date($ds),
			'VSM'=>$dp->get_combo_option_month($ms),
			'VSY'=>$dp->get_combo_option_year($ys,date('Y')-1,date('Y')+1),
			'VED'=>$dp->get_combo_option_date($de),
			'VEM'=>$dp->get_combo_option_month($me),
			'VEY'=>$dp->get_combo_option_year($ye,date('Y')-1,date('Y')+1),
			'LINK_EXCEL' => "?mod=hemodialisa_report_nh&cmd=rekap_hemodialisa&is_print=1&is_excel=1&ds=$ds&ms=$ms&ys=$ys&de=$de&me=$me&ye=$ye&".MYSID,
			'ROOM' => $base->getLang('Ruangan'),
			'VCB_FT' => $cb_ft,
			'VCB_SHIFT' => $cb_shift,
		));
	
		$sdate=$ys.'-'.$ms.'-'.$ds;
		$edate=$ye.'-'.$me.'-'.$de;
		$addsql =" AND date(e.tgl_tindakan) BETWEEN '".$sdate."' AND '".$edate."' ";
		if ($ftid) {
			if ($ftid == -1) {
				$addsql .=" AND b.ifirm_id IS NULL ";
			} else {
				$addsql .=" AND g.ftid = {$ftid} ";
			}
		}
		if ($shift) $addsql .=" AND e.shift = '".strtolower($shift)."' ";
		$group = " group by  a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal, nama_dokter, nama_dokter_k, tarif,
                 d.doctor_share, d.doctor_share_m,e.diagnosa, hotel_class, ruangan, ifirm_name";
		if($this->get_var('orderby')=='')
			$addsql.= 'group by e.ptid, a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal, nama_dokter, nama_dokter_k, tarif,
                 d.doctor_share, d.doctor_share_m,e.diagnosa, hotel_class, ruangan, b.ifirm_id ORDER BY a.regpid ';	
		if($this->get_var('orderby')=='0')
			$addsql .= 'group by e.ptid, a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal, nama_dokter, nama_dokter_k, tarif,
                 d.doctor_share, d.doctor_share_m,e.diagnosa, hotel_class, ruangan, b.ifirm_id, b.reg_date order by b.reg_date '; 
		if($this->get_var('orderby')=='1')
			$addsql.='group by e.ptid, a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal, nama_dokter, nama_dokter_k, tarif,
                 d.doctor_share, d.doctor_share_m,e.diagnosa, hotel_class, ruangan, b.ifirm_id Order by c.name_real';
		if($this->get_var('orderby')=='2')
			$addsql.= 'group by e.ptid, a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal, nama_dokter, nama_dokter_k, tarif,
                 d.doctor_share, d.doctor_share_m,e.diagnosa, hotel_class, ruangan, b.ifirm_id Order by d.tdkname';	
				
		$sql.=$addsql . " ORDER BY c.name_real";

		
        $sql = "
				SELECT e.tgl_tindakan, e.ptid,a.regpid,e.hemodialisa_ke,b.pid,c.name_real,d.tdkname,f.name_formal,
					   (select nama from list_dokter_perawat xx where xx.pid=e.doctor_id) as nama_dokter,
					   (select nama from list_dokter_perawat yy where yy.pid=e.doctor_id_k) as nama_dokter_k,
						CASE WHEN (b.ifirm_id IS NULL)  THEN d.tdkprice ELSE d.tdkprice_p END AS tarif,
						d.doctor_share, d.doctor_share_m,e.diagnosa,
						CASE WHEN (current_bed_nr IS NULL)  THEN '' ELSE(select zz.class_name from hotel_bed xx,hotel_room yy,hotel_class zz 
						where b.current_bed_nr=xx.hbid AND xx.hrid=yy.hrid AND zz.hcid=yy.hcid) END as hotel_class,
						CASE WHEN (current_bed_nr IS NULL) THEN '-' ELSE (SELECT room_prefix FROM vhotel_allbed WHERE hbid = b.current_bed_nr) END AS ruangan,
					CASE WHEN (b.ifirm_id is null) THEN '' ELSE (SELECT pp.ifirm_name FROM insurance_firm pp WHERE pp.ifirm_id=b.ifirm_id) END AS ifirm_name
					, e.shift
				FROM jangmed_order a,regpatient b LEFT JOIN insurance_firm g ON b.ifirm_id = g.ifirm_id,person c,poly_tdk_list d,hemodialisa_tindakan_list e,department f
				WHERE a.regpid=b.regpid AND b.pid=c.pid AND a.regpid=e.regpid AND d.ptiid=e.ptiid AND b.current_dept_nr=f.did
				$addsql";


		#echo "<pre>$sql</pre>";
		$rs=$base->dbquery($sql);
		
		if ($is_print != '1' || $is_excel != '1') {
			$count_row= $rs->RecordCount();

				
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
    	$rs = $p->Execute($sql,'25','25');
    	$l = "";
    	$links = $p->getlinks("all", "on");
    	for ($y = 0; $y < count($links); $y++)
    	{
    		 $l .= $links[$y] . "&nbsp;&nbsp;";
    	}
    	$tpl->assign('PREVNEXT',$l);
        
            
		} else {
			$tpl->assign('PREVNEXT','');
		}
				
		if ($rs->EOF)
		{$tpl->Assign('row','');}
		$no=1;		
		while (!$rs->EOF)
		{
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			if($rs->fields['is_tub']=='t') {				
				$jrs = @intval($rs->fields['tarif'] - $jm);			
				$duit_dokter = 0;
			} else {							
				$jrs = @intval($rs->fields['tarif'] - $jm);			
				$duit_dokter = @intval($rs->fields['tarif'] - $jrs);				
			}
						
			$link_obat = '<a href="?mod=hemodialisa_nomenu&cmd=rekap_hemodialisa_obat_alkes&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'" onclick="NewWindow(this.href,\'hemodialisa\',\'800\',\'600\',\'yes\');return false;"><img src="images/icons/modules/obat.png" title="'.$base->getLang('Rekap Penggunaan Obat/Alkes Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			$no_mesin = $base->dbGetOne("SELECT nomor_mesin FROM hemodialisa_mesin WHERE ptid={$rs->fields('ptid')}");
			if($no_mesin != '')
			{
				$mesin = $no_mesin;
			}
			else
			{
				$mesin = '';
			}
			
			$jam_mulai = $base->dbGetOne("SELECT mulai_jam FROM hemodialisa_mesin WHERE ptid={$rs->fields('ptid')}");
			$jam_selesai = $base->dbGetOne("SELECT selesai_jam FROM hemodialisa_mesin WHERE ptid={$rs->fields('ptid')}");
			if(($jam_mulai != '') and ($jam_selesai != ''))
			{
				$jam = $jam_mulai." S/D ".$jam_selesai;
			}
			else
			{
				$jam = '';
			}
			
			$tgl =  $base->dbGetOne("SELECT tgl FROM hemodialisa_mesin WHERE ptid={$rs->fields('ptid')}");
			if($tgl != '')
			{
				$tgl_mesin = $tgl;
			}
			else
			{
				$tgl_mesin = '';
			}
			if($rs->fields['ifirm_name'] != ''){
				$penjamin = $rs->fields['ifirm_name'];
			}else{
				$penjamin = 'Umum';
			}

			$tglTindakan = $rs->fields['tgl_tindakan'];
			if ($tglTindakan != '') {
				$tgl_tindakan =  $dp->dbtstamp2stringlong($tglTindakan);
			}else {
				$tgl_tindakan = '';
			}

		   $tpl->assignDynamic('row',array(
			   'VNO'=>$no++,
			   'VREGPID'=>$this->get_admit_id($rs->fields('regpid')),
			   'VPID'=>$this->get_medical_record_id($rs->fields('pid')),
			   'VNAMA'=>$rs->fields('name_real'),
			   'VTINDAKAN'=>$rs->fields('tdkname'),	
			   'VDRPJ'=>$rs->fields('nama_dokter'),
			   'VDRK'=>$rs->fields('nama_dokter_k'),
			   'HEMO KE'=>$rs->fields('hemodialisa_ke'),
			   //'VTARIF'=>$this->format_money2($base, $rs->fields('tdkprice')),
			   'VTARIFD'=>$this->format_money2($base, $duit_dokter),
			   'VTARIF'=>$this->format_money2($base, $jrs),
			   'VCATATAN'=>$rs->fields('diagnosa'),
			   'VRUANG'=>$rs->fields('name_formal'),
			   'VKELAS'=>$rs->fields['hotel_class'],
			   'VROOM'=>$rs->fields['ruangan'],
			   'VPENJAMIN'=>$penjamin,
			   'VTGLTINDAKAN' => $tglTindakan,
		   		'VMESIN'=>$mesin,
		   		'VTGL'=>$tgl_mesin,
		   		'VJAM'=>$jam,
		   		'VOBAT'=>$link_obat,
		   		'SID'=>MYSID,
		   ));
		   $tpl->parseConcatDynamic('row');
		   $rs->moveNext();
		}
		$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_rekap_hemodialisa_obat_alkes($base)/*{{{*/
    {    
    	$tpl = $base->_get_tpl('rekap_hemodialisa_obat_alkes.html');
    	$tpl->defineDynamicBlock('row');
    	
    	$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$tpl->assign(array(
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'norm'		=> $base->getLang('No. RM'),
			'Tipe Kunjungan'	=> $base->getLang('Tipe Kunjungan'),
			'noreg'			=> $base->getLang('No. Register'),
			'TITLE'		=> $base->getLang('Lap. Penggunan Obat/Alkes hemodialisa'),
			'Kode Barang'	=> $base->getLang('Kode Barang'),
			'Nama Barang'	=> $base->getLang('Nama Barang'),
			'Kode Satuan'	=> $base->getLang('Kode Satuan'),
			'Qty'	=> $base->getLang('Qty'),
			'Tutup'	=> $base->getLang('Tutup'),
		));
		
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
					(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
					(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
					(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
					,a.is_inpatient
					,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
					, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
				
		$rs = $base->dbquery($sql);
		
    	if(!$rs->EOF)
		{
			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;			
			$vnama_pasien = $vnama_pasien;
				
			$tpl->assign(array(
				'vnoreg'	=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),			
			));
		}
    	
    	$sql2 = "SELECT b.kode_brg,b.banyak,b.nama_barang ,b.kode_satuan 
				 FROM transaksi a, transaksi_d b
				 WHERE a.noreg =$regpid and a.kode_trans = b.kode_trans";
		$rs2 = $base->dbQuery($sql2);
		
		$i = 1;
		
		if($rs2->EOF)
			$tpl->assign('row','');
		
		while(!$rs2->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	=> $i,
				'VKODE'		=> $rs2->fields['kode_brg'],
				'VNAMA'	=> $rs2->fields['nama_barang'],
				'VSATUAN' => $rs2->fields['kode_satuan'],
				'VQTY'	=> $rs2->fields['banyak'],
			));
			$tpl->parseConcatDynamic('row');
			$rs2->moveNext();
			$i++;		
		}
		
    	$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_hemodialisa_order($base)/*{{{*/
	{				
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('hemodialisa_order.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');					
    
	    //Disable form
	    if($this->is_orderable($base,$regpid)==false)
	    {
	      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
	      $tpl->assign('VDISPLAY1',' style="display:none"');
	      $tpl->assign('VDISPLAY2','');
	    }
	    else
	    {
	      $tpl->assign('VDISPLAY1','');
	      $tpl->assign('VDISPLAY2',' style="display:none"');
	    }		
		
	    // ==== BEGIN TAMBAHAN
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
		$pid = (int) $this->get_var('pid');
		
		if($c_vr==0)
			$tpl->assign('VAR_P5',"window.close();");
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		
			/*
			$tpl->assign('VAR_P5',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/
		}
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'c_vr'=>$c_vr,
			'weight'=>$weight,
			'height_2'=>$height_2,
		));
			
		
		
		// === END TAMBAHAN
						
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
									(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
									(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
									(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
									,a.is_inpatient
									,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
									, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$hcid = $rs->fields['hcid'];
		$is_inpatient = $rs->fields['is_inpatient'];
		if($rs->fields['referrer_dr']=='Dokter BRAWIJAYA')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Rehab Medik'),
					'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
					'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
					'Tindakan_Rehab_Medik'=>$base->getLang('TIndakan Rehab Medik'),
					'KODE_RADIO'	=>	$base->getLang('No Order'),
					'NM_RADIO'		=>	$base->getLang('Tgl Order'),
					'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$name_dokter,
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'SAVE'			=>	$base->getLang('Submit'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
					'REGPID'		=>	$regpid,
					'PID'			=>	$pid,
					'Tidak Ada Tindakan'	=>	$base->getLang('Tidak Ada Tindakan'),
					'Apakah Anda Yakin?'=>$base->getLang('Apakah Anda Yakin'),
					'hemodialisa_tindakan_list' => 't',
					));
		
		$this->_fill_static_tindakan($base,$tpl);
		            
		$sql = "
				SELECT a.ptid, a.regpid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                       , x.bill_id, x.is_confirmed 
					   , a.paket_parent_ptid
				FROM hemodialisa_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=3) 
				WHERE a.regpid=$regpid AND status='hemodialisa'
				";
		#echo $sql;		
		$rs = $base->dbquery($sql);

		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            if ($rs->fields["is_confirmed"])
            {
                $confm = "Confirmed";
            }
            else
            {
                $confm = "Unconfirmed";
            }
			
			// cek kalo paket, order nya itu tindakan yang keberapa
			if($rs->fields['paket_parent_ptid']!='')
			{
				$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
												  FROM hemodialisa_tindakan_list 
												  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
														AND regpid <= ".$rs->fields['regpid']);
			}
			else
			{
				$counter_paket = '';
			}
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
									
			$tpl->assignDynamic('row',array(
				'VDEL'		=> $rs->fields['ptid'],
				'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
				'ACT'		=> $tindakan_pasien.(($counter_paket=='') ? '' : '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')'),
				'VT'		=> $this->format_money($base,$rs->fields['tarif']),
				'JDK'		=> $this->format_money($base,$jdk),
				'JRS'		=> $this->format_money($base,$jrs),
				'VDOKTER'	=> ($rs->fields['nama_dokter']=='')?'-':$rs->fields['nama_dokter'],
				'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
				'VKELAS'	=> $nama_kelas,
				'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
				'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
				'class'		=> $class_subspecialist,	
                
                'STATUS'    => $confm,		
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');		
						
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT tdkname,ptiid
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=81
				ORDER BY LOWER(tdkname)
				";
		
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}

		while(!$rt->EOF) 
		{			
			// list kelas
			$sqk = "(SELECT '".$base->getLang('Standar')."' as class_name,-1 as pttid) UNION SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid=".$rt->fields['ptiid']." AND b.tarif_tdk !='0' order by pttid  ";
			$rk = $base->dbquery($sqk);			
		if (!$rk->EOF){
			/* tutup karena dirasa ga perlu
				if($is_inpatient=='t')
				{
					$hcid = @intval($hcid);
					$sql2 = "SELECT b.pttid as pttid FROM hotel_class a, poly_tdk_tarif b WHERE 	a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.tarif_tdk !='0' AND b.hcid=".$hcid;
							echo ("<pre> $sql2 </pre>");
		
					$pttid = $base->dbGetOne($sql2);
				}*/
				if($pttid == 0) $pttid='-1';
				$kls = $rk->getMenu2('pttid',$pttid,true,false,0,'class=textbox');
			}else{
				$kls  = "<select name=\"pttid\" class=textbox>";
				$kls .= "<option></option><option selected value=''>Standar</option>";
				$kls .= "</select>";
			}
			
			
			if(@intval($hcid)=='0')
			{		
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			else
			{
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid!='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			$rs2 = $base->dbquery($sql);						
			
			if (!$rs2->EOF)
			{
				if($is_inpatient=='t')
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("SELECT b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
												AND b.hcid=".$rs->fields['hcid']."
										");
				}
				else
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("	SELECT 	b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE 	a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
													AND b.hcid=".$rs->fields['hcid']."
										");
				
				}
				if($pttid == 0) $pttid='-1';
				$kls = $rs2->getMenu2('pttid['.$rt->fields['ptiid'].']',$pttid,true,false,0,'class=textbox');
			}
			else
			{
				$kls  = "<select name=\"pttid\" class=\"textbox\" disabled>";
				$kls .= "<option></option><option selected value=''>".$base->getLang('Belum Ada Tarif')."</option>";
				$kls .= "</select>";
			}
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
				));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
    
    function _fill_static_tindakan($base,&$tpl)/*{{{*/
	{
		$cury = date('Y',time());
		$sy = $cury-1;
		$ey = $cury+1;
		
		$tpl->assign(array(
			'FROM'			=> $this->get_var('from'), //
			'NO_REG'  		=> $base->getLang('No Registrasi'), //
			'NAME_PATIENT'  => $base->getLang('Nama Pasien'), //
			'NO_RM'  		=> $base->getLang('No. Rekam Medis'), //
			'TANGGAL'  		=> $base->getLang('Tanggal'), //
			'CLASS'  		=> $base->getLang('Kelas'), //
			'WAKTU'  		=> $base->getLang('jam'), //
			'TINDAKAN'  	=> $base->getLang('Tindakan'), //
			'CATATAN'  		=> $base->getLang('Catatan'), //
			'DEPT'			=> $base->getLang('Departemen'),
			'SPLC'			=> $base->getLang('Subspecialist'), //			
			'Tarif'			=> $base->getLang('Tarif'), //
			'Jasa_Medik'	=> $base->getLang('Jasa Medik'), //
			'Dokter'		=> $base->getLang('Dokter'), //
			'Rumah_Sakit'	=> $base->getLang('Rumah Sakit'), //
			'Dokter_/_Perawat'	=> $base->getLang('Dokter')." / ".$base->getLang('Perawat')."", //
			'Dokter_Konsulen'	=> $base->getLang('Dokter Konsulen'), //	
			'Tanggal'			=> $base->getLang('Tanggal'), //
			'DATENOW'  			=> dateparse::get_combo_option_date(date('d',time())),
			'MONTHNOW'  		=> dateparse::get_combo_option_month(date('m',time())),
			'YEARNOW'  			=> dateparse::get_combo_option_year($cury,$sy,$ey),
			'TIMENOW'  			=> date('H:i',time()),
			'Kelas'				=> $base->getLang('Kelas'),
			'SID'				=> MYSID,
            'Nama'          =>  $base->getLang('Nama Pasien'),
            'Dr.P.Jawab'  =>  $base->getLang('Dokter'),
            'Dr.Konsul'   =>  $base->getLang('Perawat'),
            'Tindakan'  => $base->getLang('Tindakan'),
            'Unit/Ruang' => $base->getLang('Departemen'),
            'Penjamin' => $base->getLang('Penjamin'),
            'Catatan' => $base->getLang('Catatan'),
            'Tampil' => $base->getLang('Tampil'),
            'LAPORAN_KUNJUNGAN_PASIEN_HEMODIALISA' => $base->getLang('Lap. Kunjungan pasien hemodialisa'),
            'PERIODA' => $base->getLang('Periode'),
            'DIURUT_BERDASARKAN' => $base->getLang('Di urut berdasarkan'),
			'FUNGSI' => $base->getLang('Fungsi'),
			'tambah' => $base->getLang('Tambah Obat/Alkes'),
			'Tutup' => $base->getLang('Tutup'),
			'kembali'=> $base->getLang('Kembali'),
			'pilih' => $base->getLang('Pilih Obat/Alkes'),
			'NO'	=> $base->getLang('No'),
			'NAMA'	=> $base->getLang('Nama Obat/Alkes'),
			'QTY'	=> $base->getLang('Qty'),
			'SATUAN'	=> $base->getLang('Satuan'),			
			'no.registrasi'	=> $base->getLang('No. Registrasi'),
			'no.rm'	=> $base->getLang('No. RM'),
			'nama.pasien'	=> $base->getLang('Nama Pasien'),
			'tipe.kunjungan'	=> $base->getLang('Tipe Kunjungan'),
			'nomor mesin'	=> $base->getLang('Nomor Mesin'),
			'Penggunaan Obat/Alkes' => $base->getLang('Penggunaan Obat/Alkes'),
			'Penggunaan Mesin' => $base->getLang('Penggunaan Mesin'),
			'obat' => $base->getLang('Nama Obat'),
			'qty' => $base->getLang('qty'),
			'mesin' => $base->getLang('Nomor Mesin'),
			'tgl' => $base->getLang('Tanggal'),
			'jam' => $base->getLang('Mulai Jam'),
		));
	}/*}}}*/
	
	function sub_hemodialisa_finish($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('patient_hemodialisa_finish_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		$unfinish = $this->get_var('unfinish');

		$cek_finish = $base->dbGetOne("SELECT is_finished FROM jangmed_order WHERE regpid = ".$regpid);
		if ($cek_finish != 't')
		{
			$cek_bhp = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE  noreg = ".$regpid);
//			if (intval($cek_bhp) == 0)
//				die("<script language='javascript'>alert(\"BHP Belum Diproses !\");window.close();</script>");
		}

		$dispMsg = 'style="display: none"';

		if ($msg != '') {
			$dispMsg = 'style="display: block"';
		}
		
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
			'SHOWMSG'		=> $dispMsg,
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
			'UNFINISH'	=> $this->get_var('unfinish'),
			'VDISUNIFINISH'	=> $this->get_var('unfinish') == 't' ? 'none' : '',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_hemodialisa_edit($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_hemodialisa_edit_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$ptid = $this->get_var('ptid');
		$is_confirm = $this->get_var('is_confirm');
		$msg = $this->get_var('msg');
		$is_confirm = $this->get_var('is_confirm');
		
		$sql = "SELECT hemodialisa_ke, shift,doctor_id,doctor_id, doctor_id_hemo2, doctor_id_hemo3 FROM hemodialisa_tindakan_list WHERE ptid='".$ptid."'";
		$rs = $base->dbquery($sql);

		$dok = $base->dbquery("select nama,pid from list_dokter 
									where is_discharged<>'t' and is_dead<>'t'
													AND empid IN (
														  SELECT a.empid
														  FROM doctor_dept a
															   JOIN department b ON b.did=a.did AND b.dept_code='hemodialisa'
														   )
									ORDER BY nama 
									");	

		$list_doc = $dok->getMenu2('doctor_id',$rs->fields['doctor_id'],false,false,0,'class=textbox');
		$dok->moveFirst();
		$list_doc_hemo2 = $dok->getMenu2('doctor_id_hemo2',$rs->fields['doctor_id_hemo2'],true,false,0,'class=textbox');
		$dok->moveFirst();
		$list_doc_hemo3 = $dok->getMenu2('doctor_id_hemo3',$rs->fields['doctor_id_hemo3'],true,false,0,'class=textbox');

		
		$tpl->assign(array(
			'ALERTMSG'	=> $msg,
			'ERRMSG'		=> '',
			'VHEMO'		=> $rs->fields['hemodialisa_ke'],
			'TITLE'			=> $base->getLang('Autorisasi'),
			'ENTER'			=> $base->getLang('Password'),
			'REASON'		=> $base->getLang('Alasan Keluar'),
			'VREASON'		=> $combo_reason,
			'LOGIN'			=> $base->getLang('&nbsp;OK&nbsp;'),
			'CLOSE'			=> $base->getLang('Batal'),
			'VACT_REF'	=> 'rehab_medik',
			'JMID'			=> $jmid,
			'DISP_CONFIRM' => ($is_confirm == 'yes') ? 'none' : '',
			'PTID'			=> $ptid,
			'PID'				=> $pid,
			'REGPID'		=> $regpid,
			'LIST_DOC'	=> $list_doc,
			'LIST_DOC_HEMO2'	=> $list_doc_hemo2,
			'LIST_DOC_HEMO3'	=> $list_doc_hemo3,
			'DISP_REA'	=> $disp_reason,
			'IS_CONFIRM'	=> $is_confirm,
			'SHIFT_PAGI' => $rs->fields['shift'] == 'pagi' ? 'selected' : '',
			'SHIFT_SIANG' => $rs->fields['shift'] == 'siang' ? 'selected' : '',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	function sub_act_edit($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		$hemo_ke = $this->get_var('hemo_ke');
		$ptid = $this->get_var('ptid');
		$shift = $this->get_var('shift');
		$is_confirm = $this->get_var('is_confirm');
		$doctor_id = $this->get_var('doctor_id');
		$doctor_id_hemo2 = $this->get_var('doctor_id_hemo2');
		$doctor_id_hemo3 = $this->get_var('doctor_id_hemo3');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_edit&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&is_confirm=".$is_confirm."&ptid=".$ptid."&msg=Please Enter The Correct Password');</script>");
		}

		$addCol = '';

		if($doctor_id){
			$addCol .= " ,doctor_id = '".$doctor_id."'"; 
		}

		if($doctor_id_hemo2){
			$addCol .= " ,doctor_id_hemo2 ='".$doctor_id_hemo2."'"; 
		}else{
			$addCol .= " ,doctor_id_hemo2 = null "; 
		}

		if($doctor_id_hemo3){
			$addCol .= " ,doctor_id_hemo3 ='".$doctor_id_hemo3."'"; 
		}else{
			$addCol .= " ,doctor_id_hemo3 = null "; 
		}



		$sqlu = "UPDATE hemodialisa_tindakan_list SET hemodialisa_ke = '".$hemo_ke."', shift = '".$shift."' $addCol where ptid = '".$ptid."' ";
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
	}
	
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
			die("<script language='javascript'>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&unfinish=".$this->get_var('unfinish')."&msg=Please Enter The Correct Password');</script>");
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
				$cek = $base->dbGetOne("SELECT is_finished FROM jangmed_order WHERE jmid = '".$jmid."' ");
				if($cek != 't') die("<script language='javascript'>alert(\"Order Sudah Dlakukan batal Selesai\");window.opener.location.reload();window.close();</script>");

				$sqlu = "UPDATE jangmed_order SET is_finished='f' WHERE jmid='".$jmid."'";
			}else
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
    
    /*
     * add by icep 090412
     * fungsi untuk otorisasi penghapusan order hemodialisa
    **/
    function sub_hemodialisa_delete($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_hemodialisa_delete_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		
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
		));
		$this->tpl = $tpl;
	} /*}}}*/
    
    /*
     * add by icep 090412
     * fungsi untuk otorisasi penghapusan order hemodialisa
    **/
    function sub_hemodialisa_act_delete($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_delete&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&msg=Please Enter The Correct Password');</script>");
		}
		
		if($jmid == 0) // keluarkan pasien poly rehab medik
		{
			$sqlu2 = "UPDATE regpatient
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
		else
		{
			$sqlu1 = "DELETE FROM hemodialisa_tindakan_list WHERE jmid='".$jmid."'";
			$ok = $base->dbQuery($sqlu1);
			if($ok){
				//die('ngeus ka delet');
				$base->db->commitTrans();
				$sqlu2 = "DELETE FROM jangmed_order WHERE jmid='".$jmid."'";
			}
			else {
				$base->db->rollBackTrans();
			}
		}
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu2);
		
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
	
	function sub_hemodialisa_obat_alkes($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('hemodialisa_obat_alkes.html');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$kode_gk = $this->get_var('kode_gk');
		$this->_fill_static_tindakan($base,$tpl);
		
		$sql_cb = "select otoritas_d,kode_otoritas_d from mst_otoritas_d where lower(otoritas_d) like '%hemodialisa%'";
		$rs_cb = $base->dbquery($sql_cb);
					
		$cmbgudang = $rs_cb->getmenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&kode_gk=\'+document.getElementById(\'kode_gk\').value+\'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$ptid.'\');"');	
		
		$tpl->assign(array(
			'VNO'	=> '',
			'VNAMA'	=> '',
			'VQTY'	=> '',
			'VSATUAN'	=> '',
			'VFUNGSI' => '',
			'GUDANG'	=> $base->getLang('Gudang'),
			'CMBGUDANG'	=> $cmbgudang,
			'Kode'		=> $base->getLang('Kode BRG'),
			'submit'	=> 	$base->getLang('Submit'),
			'VPTID'		=>	$ptid,
			'VREGPID'	=>	$regpid,
			'VPID'		=>	$pid,//$_SESSION['userdata']->pid,
			'VKODEGK'	=>	$kode_gk,
			'TITLE'		=> $base->getLang('List Obat/Alkes Hemodialisa'),
		));
		
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
						(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
						(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
						(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
						,a.is_inpatient
						,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
						, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
				
		$rs = $base->dbquery($sql);
		
		if(!$rs->EOF)
		{

			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
			//$vnama_pasien = "<a href=\"{$url}\">{$vnama_pasien}</a>";
			$vnama_pasien = $vnama_pasien;
				
			$tpl->assign(array(
				'vnoreg'	=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),			
			));
		}
		
		$this->tpl = $tpl;
			
	}/*}}}*/
	
	function sub_simpan_items($base)/*{{{*/
	{
		//$base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$kode_gk= $this->get_var('kode_gk');
		$kode= $this->get_var('kode');
		$nama= $this->get_var('nama');
		$jumlah= $this->get_var('jumlah');
		$satuan= $this->get_var('satuan');
		
		$kode_gk = $this->get_var('kode_gk');
		
		foreach($kode as $k => $v)
		{		
			if($jumlah[$k] < 1)
			{
				$base->db->rollbackTrans();
				die("<script>alert('Jumlah Barang ".$nama[$k]." tidak boleh kosong');window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
			}
		}
		/*echo '<pre>';
		print_r($kode);
		print_r($nama);
		print_r($jumlah);
		print_r($satuan);
		echo '<pre>'; */
		
		$base->db->beginTrans();
				
		$sql = "SELECT * FROM hemodialisa_obat WHERE 2=1";
		$rs = $base->dbquery($sql);		
		
		foreach($kode as $k => $v)
		{		
			$record = array();
			$record['ptid'] = $ptid;
			$record['pid'] = $pid;
			$record['regpid'] = $regpid;			
			$record['kode_brg'] = $v;
			$record['qty'] = $jumlah[$k];
			$record['kode_satuan'] = $satuan[$k];
			$record['kode_gk'] = $kode_gk;
			
			$sqli = $base->db->getInsertSQL($rs,$record);
			$ok = $base->dbquery($sqli);
		
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
			}
		}
					
		if($base->db->debug == true)
		{
			$base->db->rollbackTrans();
			die('DEBUG');
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		}
	}/*}}}*/
	
	function sub_del_obat($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$hoid = $this->get_var('hoid');
		
		$sql = "DELETE FROM hemodialisa_obat WHERE hoid = ".$hoid;
		$rs = $base->dbQuery($sql);
		
		die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		
	}/*}}}*/
	
	function sub_loadObat($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$sql = "SELECT b.hoid,b.kode_brg,b.qty,c.nama_brg,c.kode_satuan 
				FROM hemodialisa_obat b 
					JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
				WHERE b.ptid=$ptid";
				
		$rs = $base->dbQuery($sql);
		
		if(!$rs->EOF)
		{
			$html = '<div class="listing">';
			$html .= '<table width="100%" id="mainTable">
			  	<thead> 
			    	<tr>
					<th width="5" align="center" >NO</th>
				    <th width="75" align="center" >'.$base->getLang('Nama Obat').'</th>
				    <th width="10" align="center">'.$base->getLang('Qty').'</th>
				    <th width="10" align="center">'.$base->getLang('Satuan').'</th>
				    <th width="10" align="center">'.$base->getLang('Fungsi').'</th>
			    	</tr>
				</thead><tbody>';		
		}

		$i = 1;
		while(!$rs->EOF)
		{
			$html .= '<tr>';
			$html .= '<td align="center">'.$i.'</td>';
	    	$html .= '<td align="center">'.$rs->fields['nama_brg'].'</td>';
		    $html .= '<td>'.$rs->fields['qty'].'</td>';
		    $html .= '<td align="left">'.$rs->fields['kode_satuan'].'</td>';
		    $html .= '<td align="left"><img src="images/icons/close.png" name="del" id="del" onclick="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=del_obat&ptid='.$ptid.'&hoid='.$rs->fields['hoid'].'&regpid='.$regpid.'&pid='.$pid.'\');"/></td>';
		    $html .= '</tr>';
		    $rs->moveNext();
		    $i++;
		}
		
		if(!$rs->EOF)
		{
			$html .= '</tbody></table></div>';
		}
		echo $html;
		die;
	}/*}}}*/
	
	function sub_popup_select_item($base)
	{
		// $base->db->debug=true;
        $tpl = $base->_get_tpl('select_resep_hemo.html');
        $tpl->defineDynamicBlock(array('row'));
        $kode_gk = $this->get_var('kode_gk');
        $keyw = strtoupper($this->get_var('keyw',''));
		
        $nama_obat = $this->get_var('nama_obat','');
        $tpl->assign(array(
        'VNAMA_OBAT' => $nama_obat,
        'KODE_GK' => $kode_gk,
        'KEYW' => $keyw,
        ));	
       //$keyw=($nama_obat=='')?$keyw:$nama_obat;
		
		if ($this->get_var('iscari')=='t')
		{
			$addsql = "  AND (lower(cc.nama_brg) LIKE '%".strtolower($nama_obat)."%')";
		}
		else
		{$addsql = "  AND (UPPER(trim(aa.kode_brg)) LIKE '%".$keyw."%' OR UPPER(cc.nama_brg) LIKE '%".$keyw."%')";}
			
		//}

		if($kode_gk=='') 
			die('PILIH GUDANG TERLEBIH DAHULU');
					
        $sql = "SELECT aa.kode_brg,
					   cc.nama_brg,
					   cc.kode_satuan,
					   dd.stok_min,
					   SUM(aa.vol * bb.isikecil) AS stok,
					   SUM(CASE WHEN date (aa.reff_date) <= date (now()) THEN (aa.vol * bb.isikecil)
				  		   ELSE 0
						   END) AS volume_expired,
					   SUM(CASE WHEN date (aa.reff_date) <= date (now()) THEN 0
				  		   ELSE (aa.vol * bb.isikecil)
						   END) AS volume_sisa,
						ff.golongan
				FROM gl_transdetail aa LEFT JOIN mst_setup_minimal dd ON (aa.kode_brg = dd.kode_brg AND aa.kode_gk = dd.kode_gk),
					 barang_satuan bb,
					 mst_barang cc,
					 mst_kel_brg ee,
					 mst_golongan ff
				WHERE 1 = 1 
						$addsql AND			  
					  aa.kode_brg = bb.kode_brg AND
					  aa.kode_satuan = bb.kode_satuan AND
					  aa.kode_brg = cc.kode_brg AND
					  ee.kel_brg = cc.kel_brg AND
					  ee.coa_inv = aa.coaid AND
					  cc.kode_golbrg = ff.kode_golongan AND
					  aa.kode_gk = ".$kode_gk."  AND
					  aa.kode_brg IS NOT NULL AND
					  aa.kode_gk IS NOT NULL AND
					  aa.vol IS NOT NULL AND
					  aa.reff_date IS NOT NULL AND
					  aa.kode_satuan IS NOT NULL AND
					  aa.gttid IS NOT NULL AND
					  ((ff.is_log is Null) or (ff.is_log = 'f')) 
				GROUP BY aa.kode_brg,
						 cc.nama_brg,
						 dd.stok_min,
						 cc.kode_satuan,
						 ff.golongan";
		
		//echo '<pre>'.$sql.'</pre>';
		
		$p  = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l  = "";
        $links = $p->getlinks("all","on");
        if(!$rs->EOF)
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
        {
            $tpl->assign('row','<tr><td colspan="6" align="center">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
        }
        $tglnow = $this->get_var('tanggal',date('d-m-Y'));
        $i = 1;
        while (!$rs->EOF)
        {
            //---
            $sql_sat = "SELECT b.kode_satuan,b.satuan 
            FROM barang_satuan a,mst_satuan b 
            WHERE a.kode_satuan=b.kode_satuan 
            AND a.kode_brg='{$rs->fields['kode_brg']}'
            ORDER BY a.isikecil";
            $rs_sat = $base->dbquery($sql_sat);
            $sats = '';
            while (!$rs_sat->EOF)
            {
                $sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
                $rs_sat->moveNext();
            }
            //---

			$nm_brg = $rs->fields['nama_brg'];
            $allsat = $rs->fields['allsatuan'];
            $psat = ",'".str_replace(" ","','",trim($allsat))."'";
            if ($psat == ",''")
            {
                $psat = ",'{$rs->fields['kode_satuan']}'";
                $allsat = $rs->fields['kode_satuan'];
            }
						
            //$jmlb = @floatval($rs->fields['jml']);
            $jmlb = $stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".rtrim($rs->fields['kode_satuan'])."','".$tglnow."') as qty");
            if ($jmlb == '') $jmlb = 0;        
            if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
            {
                $script="<script language=\"JavaScript\">";
                $script.="window.opener.list_cbsatuan('{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb,'{$rs->fields['kode_brg']}');window.opener.showNama('".htmlentities($nm_brg)."');";
                $script.="window.close();";
                $script.="</script>";
                die($script);
            }
            //end
            $tpl->AssignDynamic('row', array(
            'VKODE' => $rs->fields['kode_brg'],
            'VKODEASLI' => $rs->fields['kode_brg'],
            'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb,'{$rs->fields['kode_brg']}'",
            'VITEM2' =>str_replace('"',' ',$nm_brg),
            'VITEM' =>$nm_brg,
            'VSAT'  => $allsat,
            'VJUM'  => $jmlb,
           	'no'	=> $i,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            $i++;
		}
		
        $tpl->assign(array(
	        'Nama_Obat'	=> $base->getLang('Nama Obat'),
	        'Cari'	    => $base->getLang('Cari'),
	        'Kode_Item'	=> $base->getLang('Kode Item'),
	        'Nama_Item'	=> $base->getLang('Nama Item'),
	        'Satuan'	=> $base->getLang('Satuan'),
	        'Jumlah'	=> $base->getLang('Jumlah'),
	        'Tutup'		=> $base->getLang('tutup'),
        	'SID'	=> MYSID,
        ));	
        $this->tpl = $tpl;
	}/*}}}*/
	
	function sub_hemodialisa_catper($base)/*{{{*/
	{
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa.html');
						
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('riw');
        $tpl->defineDynamicBlock('raw');
        $tpl->defineDynamicBlock('rew');
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);
				
		$sql = "SELECT a.*, date_part('hour',a.tanggal) as jam, date_part('minute',a.tanggal) as menit, date(a.tanggal) as tgl, b.name_real,
					   date_part('year',age(now(), b.date_birth))||' thn '||date_part('month',age(now(),b.date_birth))||' bln '||date_part('year',age(now(),b.date_birth))||' hr ' as umur, c.name_real as nama_perawat
				FROM hemodialisa_catper a LEFT JOIN person c ON a.perawat = c.pid, person b
				WHERE a.pid = b.pid AND
					  a.ptid = $ptid AND 
					  a.pid = $pid AND 
					  a.regpid = $regpid AND
					  a.jmid = $jmid";
				
		$rs = $base->dbquery($sql);
		
		$dokter = $base->dbgetone("SELECT b.name_real FROM hemodialisa_tindakan_list a, person b WHERE a.doctor_id = b.pid AND a.ptid =".$ptid);
				
		$sql_cb = "select nama,pid from list_perawat order by nama";
		$rs_cb = $base->dbquery($sql_cb);
		
		if($rs->fields['perawat'] == '') $perawat_id = $_SESSION['userdata']->pid;
		else $perawat_id = $rs->fields['perawat'];
		$cmbperawat = $rs_cb->getmenu2('perawat',$perawat_id,true,false,0,'class="textbox"');	
		
		$jam_mulai = explode(':',$rs->fields['mulai_jam']);
		$jam_selesai = explode(':',$rs->fields['selesai_jam']);
		
		$imgcheck = '<img src="images/icon/boxcheck.png">';
		$imguncheck = '<img src="images/icon/boxuncheck.png">';
		
		$tpl->assign(array(
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),
			  
			  "VDRNEPHROLOG" => $dokter,
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "MYSID" => MYSID,
			  		
			  "vpid" => $pid,
			  "vjmid" => $jmid, 
			  "vregpid" => $regpid, 
			  "vptid" => $ptid, 
			  "vhcpid" => $rs->fields['hcpid'],
			  "vhbsa6" => $rs->fields['hbsa6'], 
			  "vantihbs" => $rs->fields['antihbs'], 
			  "vantihcp" => $rs->fields['antihcp'], 
			  "vantihiv" => $rs->fields['antihiv'], 
			  
			  "kesadaran1" => ($rs->fields['kesadaran']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran2" => ($rs->fields['kesadaran']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran3" => ($rs->fields['kesadaran']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran4" => ($rs->fields['kesadaran']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "kesadaran5" => ($rs->fields['kesadaran']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "kulit1" => ($rs->fields['kulit']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit2" => ($rs->fields['kulit']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit3" => ($rs->fields['kulit']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit4" => ($rs->fields['kulit']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "kulit5" => ($rs->fields['kulit']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "skleramata1" => ($rs->fields['skleramata']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "skleramata2" => ($rs->fields['skleramata']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "skleramata3" => ($rs->fields['skleramata']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "konjuctiva1" => ($rs->fields['konjuctiva']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "konjuctiva2" => ($rs->fields['konjuctiva']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "konjuctiva3" => ($rs->fields['konjuctiva']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "ederma1" => ($rs->fields['ederma']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma2" => ($rs->fields['ederma']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma3" => ($rs->fields['ederma']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma4" => ($rs->fields['ederma']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "ederma5" => ($rs->fields['ederma']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "kedatangan1" => ($rs->fields['kedatangan']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan2" => ($rs->fields['kedatangan']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan3" => ($rs->fields['kedatangan']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan4" => ($rs->fields['kedatangan']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  			  
			  "shs1" => ($rs->fields['shs']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs2" => ($rs->fields['shs']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs3" => ($rs->fields['shs']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs4" => ($rs->fields['shs']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs5" => ($rs->fields['shs']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shstxtdisable" => ($rs->fields['shs']==5) ? '' : 'disabled="disabled"', 
			  
			  "vshstxt" => $rs->fields['shstxt'], 
			  "vggk" => $rs->fields['ggk'], 
			  "vpostoperasi" => $rs->fields['postoperasi'], 
			  "vhdlalu" => $rs->fields['hdlalu'], 
			  "vdosisawal" => $rs->fields['dosisawal'], 
			  "vdosislanjut" => $rs->fields['dosislanjut'], 
			  "vprotamin" => $rs->fields['protamin'], 
			  			  
			  "type1" => ($rs->fields['type']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "type2" => ($rs->fields['type']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "reuse1" => ($rs->fields['reuse']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse2" => ($rs->fields['reuse']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse3" => ($rs->fields['reuse']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse4" => ($rs->fields['reuse']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "reuse5" => ($rs->fields['reuse']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "vtotalvolum" => $rs->fields['totalvolum'], 
			  "vprimingvolum" => $rs->fields['primingvolum'], 
			  "vsisapriming" => $rs->fields['sisapriming'], 
			  "vpriming" => $rs->fields['priming'], 
			  "vultra" => $rs->fields['ultra'], 
			  "vminum" => $rs->fields['minum'], 
			  "vurine" => $rs->fields['urine'], 
			  "vngt" => $rs->fields['ngt'], 
			  "vcms" => $rs->fields['cms'], 
			  "vinfus" => $rs->fields['infus'], 
			  "vdrain" => $rs->fields['drain'], 
			  "vtranfusi" => $rs->fields['tranfusi'], 
			  "vwash" => $rs->fields['wash'], 
			  "vtotintake" => $rs->fields['totintake'], 
			  "vtotoutput" => $rs->fields['totoutput'], 
			  "vtotbalance" => $rs->fields['totbalance'], 
			  "vbbkering" => $rs->fields['bbkering'], 
			  "vbbhdlalu" => $rs->fields['bbhdlalu'], 
			  "vbbdatang" => $rs->fields['bbdatang'], 
			  "vbbhdpulang" => $rs->fields['bbhdpulang'], 
			  "vdialisis" => $rs->fields['dialisis'], 
			  "vmesin" => $rs->fields['mesin'], 
			  "vtanggal" => ($rs->fields['hcpid']=='') ? date('d-m-Y') : $dp->iddate2isodate($rs->fields['tgl']),
			  "VHH"   => ($btnprint=='Print') ? $rs->fields['jam'] : $dp->get_combo_option_hour(($rs->fields['jam']=='') ? date('HH') : $rs->fields['jam']),
			  "VMM"   => ($btnprint=='Print') ? $rs->fields['menit'] : $dp->get_combo_option_minute(($rs->fields['menit']=='') ? date('ii') : $rs->fields['menit']),
			  "vperawat" => $rs->fields['perawat'],
			  "VPERAWAT" => ($btnprint=='Print') ? $rs->fields['nama_perawat'] : $cmbperawat,
			  "valergi" => $rs->fields['alergi'],
			  
			  "INSTRUKSI DOKTER" => $base->getLang('Instruksi Dokter'),
			  "PARAFDOK" => $base->getLang('Paraf <br> Dokter'),
			  "PARAFNURSE" => $base->getLang('Paraf <br> Perawat'),
			  
			  'Mulai Jam' => $base->getLang('Mulai Jam'),
			  'Selesai Jam' => $base->getLang('Selesai Jam'),
			  'Consertante' => $base->getLang('Consertante'),
			  'Profil UF' => $base->getLang('Profil UF'),
			  'Profil Na' => $base->getLang('Profil Na'),
			  
			  'VMULAIJAM'		=> $jam_mulai[0],
			  'VMULAIMENIT'		=> $jam_mulai[1],
			  'VSELESAIJAM'		=> $jam_selesai[0],
			  'VSELESAIMENIT'	=> $jam_selesai[1],
			  'VCONSENTARTE'	=> $rs->fields['consentarte'],
			  'VPROFILUF'		=> $rs->fields['profiluf'],
			  'VPROFILNA'		=> $rs->fields['profilna'],
			  
			  "JAM" => $base->getLang('Jam'),
			  "TENSI" => $base->getLang('Tensi'),
			  "NADI" => $base->getLang('Nadi'),
			  "SUHU" => $base->getLang('Suhu'),
			  "RESP" => $base->getLang('Resp'),
			  "KET" => $base->getLang('Keterangan'),
			  'Qb' => $base->getLang('Qb'),
			  'UFG' => $base->getLang('UFG'),
			  'UFR' => $base->getLang('UFR'),
			  'UF' => $base->getLang('UF'),
			  'Cum.BV' => $base->getLang('Cum.BV'),
			  'Hep' => $base->getLang('Hep'),
			  
			  'KEISTIMEWAAN PASIEN'  => $base->getLang('KEISTIMEWAAN PASIEN'),
			  'PERENCANAAN HD SELANJUTNYA'  => $base->getLang('PERENCANAAN HD SELANJUTNYA'),
			  'VKEISTIMEWAANPASIEN'		=> $rs->fields['keistimewaan_pasien'],
			  'VPERENCANAANHDSELANJUTNYA'		=> $rs->fields['rencana_hd_selanjutnya'],
		));
		
		$ins_dok = unserialize($rs->fields['instruksi_dokter']);
		
		for ($i = 1; $i <= 7; $i++)
		{
			$tpl->assignDynamic('row',array(
				'VJAM' 		=> $ins_dok[$i]['jam'],
				'VMENIT' 	=> $ins_dok[$i]['menit'],
				'VINSTRUKSIDOKTER' 	=> $ins_dok[$i]['instruksi'],
			));
			$tpl->parseConcatDynamic('row');
		}		
				
		$pre_hd = unserialize($rs->fields['pre_hd']);
		
		for ($i = 1; $i <= 3; $i++)
		{
			$tpl->assignDynamic('riw',array(
				'VJAM' 		=> $pre_hd[$i]['jam'],
				'VMENIT' 	=> $pre_hd[$i]['menit'],
				'VTENSI' 	=> $pre_hd[$i]['tensi'],
				'VNADI' 	=> $pre_hd[$i]['nadi'],
				'VSUHU' 	=> $pre_hd[$i]['suhu'],
				'VRESP' 	=> $pre_hd[$i]['resp'],
				'VKET' 		=> $pre_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('riw');
		}	
		
		$on_hd = unserialize($rs->fields['on_hd']);
		
		for ($i = 1; $i <= 20; $i++)
		{
			$tpl->assignDynamic('raw',array(
				'VJAM' 		=> $on_hd[$i]['jam'],
				'VMENIT' 	=> $on_hd[$i]['menit'],
				'VTENSI' 	=> $on_hd[$i]['tensi'],
				'VNADI' 	=> $on_hd[$i]['nadi'],
				'VSUHU' 	=> $on_hd[$i]['suhu'],
				'VRESP' 	=> $on_hd[$i]['resp'],
				'VQB' 		=> $on_hd[$i]['qb'],
				'VUFG' 		=> $on_hd[$i]['ufg'],
				'VUFR' 		=> $on_hd[$i]['ufr'],
				'VUF' 		=> $on_hd[$i]['uf'],
				'VCUMBV' 	=> $on_hd[$i]['cumbv'],
				'VHEP' 		=> $on_hd[$i]['hep'],
				'VKET' 		=> $on_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('raw');
		}	
		
		$post_hd = unserialize($rs->fields['post_hd']);
		
		for ($i = 1; $i <= 3; $i++)
		{
			$tpl->assignDynamic('rew',array(
				'VJAM' 		=> $post_hd[$i]['jam'],
				'VMENIT' 	=> $post_hd[$i]['menit'],
				'VTENSI' 	=> $post_hd[$i]['tensi'],
				'VNADI' 	=> $post_hd[$i]['nadi'],
				'VSUHU' 	=> $post_hd[$i]['suhu'],
				'VRESP' 	=> $post_hd[$i]['resp'],
				'VKET' 		=> $post_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('rew');
		}	
		
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('riw');
        $tpl->defineDynamicBlock('raw');
        $tpl->defineDynamicBlock('rew');
		$this->tpl = $tpl;			
	}/*}}}*/
	
	function sub_hemodialisa_catper_act($base)/*{{{*/
	{
		//$base->db->debug =true;
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$hcpid = $this->get_var('hcpid');
		$btnprint = $this->get_var('btnprint');
		
		$record = $this->P;  //beberapanya udah masuk dari sini, lainnya hanya untuk kondisi khusus
		
		$tgl = explode("-",$this->get_var('tanggal'));
		$jam = $this->get_var('jam','00');
		$menit = $this->get_var('menit','00');
		
		$tanggal = $tgl[2].'-'.$tgl[1].'-'.$tgl[0].' '.$jam.':'.$menit.':00';
		
		$record['tanggal'] = $tanggal;
		
		// INSTRUKSI --------------------------------------------------------
		$jam = $this->get_var('insjam');
		$menit = $this->get_var('insmenit');
		$instruksi_doc = $this->get_var('instruksi_doc');
		
		for($i=1; $i <=7;$i++)
		{
			$instruksi[$i]['jam'] = $jam[$i-1];
			$instruksi[$i]['menit'] = $menit[$i-1];
			$instruksi[$i]['instruksi'] = $instruksi_doc[$i-1];
		}
		
		$record['instruksi_dokter'] = serialize($instruksi);
				
		// PRE --------------------------------------------------------
		$jam = $this->get_var('prejam');
		$menit = $this->get_var('premenit');
		$tensi = $this->get_var('pretensi');
		$nadi = $this->get_var('prenadi');
		$suhu = $this->get_var('presuhu');
		$resp = $this->get_var('preresp');
		$ket = $this->get_var('preket');
		
		for($i=1; $i <=3;$i++)
		{
			$pre_hd[$i]['jam'] = $jam[$i-1];
			$pre_hd[$i]['menit'] = $menit[$i-1];
			$pre_hd[$i]['tensi'] = $tensi[$i-1];
			$pre_hd[$i]['nadi'] = $nadi[$i-1];
			$pre_hd[$i]['suhu'] = $suhu[$i-1];
			$pre_hd[$i]['resp'] = $resp[$i-1];
			$pre_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['pre_hd'] = serialize($pre_hd);
		
		// ON -------------------------------------------------------------
		$mulaijam = $this->get_var('mulaijam');
		$mulaimenit = $this->get_var('mulaimenit');		
		
		$record['mulai_jam'] = $mulaijam.':'.$mulaimenit;
				
		$selesaijam = $this->get_var('selesaijam');
		$selesaimenit = $this->get_var('selesaimenit');		
		
		$record['selesai_jam'] = $selesaijam.':'.$selesaimenit;
		
		$record['consentarte'] = $this->get_var('consentarte');
		$record['ptofiluf'] = $this->get_var('profiluf');
		$record['profilna'] = $this->get_var('profilna');
			
		$jam = $this->get_var('onjam');
		$menit = $this->get_var('onmenit');
		$tensi = $this->get_var('ontensi');
		$nadi = $this->get_var('onnadi');
		$suhu = $this->get_var('onsuhu');
		$resp = $this->get_var('onresp');
		$qb = $this->get_var('onqb');
		$ufg = $this->get_var('onufg');
		$ufr = $this->get_var('onufr');
		$uf = $this->get_var('onuf');
		$cumbv = $this->get_var('oncumbv');
		$hep = $this->get_var('onhep');
		$ket = $this->get_var('onket');
		
		for($i=1; $i <=20;$i++)
		{
			$on_hd[$i]['jam'] = $jam[$i-1];
			$on_hd[$i]['menit'] = $menit[$i-1];
			$on_hd[$i]['tensi'] = $tensi[$i-1];
			$on_hd[$i]['nadi'] = $nadi[$i-1];
			$on_hd[$i]['suhu'] = $suhu[$i-1];
			$on_hd[$i]['resp'] = $resp[$i-1];
			$on_hd[$i]['qb'] = $qb[$i-1];
			$on_hd[$i]['ufg'] = $ufg[$i-1];
			$on_hd[$i]['ufr'] = $ufr[$i-1];
			$on_hd[$i]['uf'] = $uf[$i-1];
			$on_hd[$i]['cumbv'] = $cumbv[$i-1];
			$on_hd[$i]['hep'] = $hep[$i-1];
			$on_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['on_hd'] = serialize($on_hd);
		
		// POST --------------------------------------------------------------
		$jam = $this->get_var('postjam');
		$menit = $this->get_var('postmenit');
		$tensi = $this->get_var('posttensi');
		$nadi = $this->get_var('postnadi');
		$suhu = $this->get_var('postsuhu');
		$resp = $this->get_var('postresp');
		$ket = $this->get_var('postket');
		
		for($i=1; $i <=3;$i++)
		{
			$post_hd[$i]['jam'] = $jam[$i-1];
			$post_hd[$i]['menit'] = $menit[$i-1];
			$post_hd[$i]['tensi'] = $tensi[$i-1];
			$post_hd[$i]['nadi'] = $nadi[$i-1];
			$post_hd[$i]['suhu'] = $suhu[$i-1];
			$post_hd[$i]['resp'] = $resp[$i-1];
			$post_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['post_hd'] = serialize($post_hd);
				
		if($hcpid=='')
		{			
			unset($record['hcpid']);
			$sql = "SELECT * FROM hemodialisa_catper WHERE 2=1";
			$rs = $base->dbquery($sql);		
			$sqli = $base->db->getInsertSQL($rs,$record);
		}
		else
		{			
			$sql = "SELECT * FROM hemodialisa_catper WHERE hcpid = ".$hcpid;
			$rs = $base->dbquery($sql);		
			$sqli = $base->db->getUpdateSQL($rs,$record);
		}
				
		if($sqli!='')
			$ok = $base->dbquery($sqli);
		
		if($btnprint == "Print") 
		{
			die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catper&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=".$btnprint."');</script>");
		}
		else
		{		
			if($ok)
				$msg = $base->getLang('Catatan Keperawatan Sudah Disimpan');
			elseif($sqli=='')
				$msg = $base->getLang('Catatan Keperawatan tidak ada perubahan');
			else
				$msg = $base->getLang('Catatan Keperawatan GAGAL Disimpan');
				
			die("<script>alert('".$msg."');window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catper&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		}
	}/*}}}*/

	function sub_hemodialisa_mesin ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('hemodialisa_mesin.html');

		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$kode_gk = $this->get_var('kode_gk');
		$this->_fill_static_tindakan($base, $tpl);
		$penunjang_id = $base->dbGetOne("SELECT ptiid FROM hemodialisa_tindakan_list WHERE jmid = $jmid AND ptid = ".$ptid);

		$tpl->assign(array(
			'VNO'			=> '',
			'VNAMA'			=> '',
			'VQTY'			=> '',
			'VSATUAN'		=> '',
			'VFUNGSI' 		=> '',
			'submit'		=> $base->getLang('Submit'),
			'JMID'			=> $jmid,
			'VPTID'			=> $ptid,
			'VREGPID'		=> $regpid,
			'VPID'			=> $pid,
			'VKODEGK'		=> $kode_gk,
			'TITLE'			=> $base->getLang('Penggunaan Mesin'),
			'tanggal'		=> $base->getLang('Tanggal'),
			'Jam mulai'		=> $base->getLang('Jam Mulai'),
			'Mesin Nomor'	=> $base->getLang('Mesin Nomor'),
			'catatan'		=> $base->getLang('Catatan'),
			'CB_ALAT'		=> $this->_get_combo_alat_penunjang($base, 5, 0, true, 1, 1, $penunjang_id),
		));

		$sql = "SELECT a.regpid, a.parent_regpid, a.pid, b.name_real, b.name_marga, a.nama_bebas,
					(SELECT e.short_id FROM emp e WHERE e.pid = a.doctor_id) AS gelar,
					(SELECT e.ir_code FROM emp e WHERE e.pid = a.doctor_id) AS gelar2,
					(SELECT c.name_real FROM person c WHERE c.pid = a.doctor_id) AS nama_dokter,
					a.is_inpatient, referrer_dr, referrer_internal_dr, referrer_name, doctor_id,
					(SELECT f.hcid FROM hotel_class f, hotel_room g, hotel_bed h WHERE f.hcid = g.hcid AND g.hrid = h.hrid AND h.hbid = a.current_bed_nr) AS hcid
				FROM regpatient a, person b
				WHERE a.regpid = $regpid AND a.pid = $pid AND a.pid = b.pid";
		$rs = $base->dbQuery($sql);

		if (!$rs->EOF)
		{
			$bgcolor = "#EEEEEE";
			$vnama_pasien = @intval($rs->fields['pid']) == 0 ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
			$vnama_pasien = $vnama_pasien;

			$tpl->assign(array(
				'vnoreg'		=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'			=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> $rs->fields['is_inpatient'] == 't' ? $base->getlang('Rawat Inap') : $base->getlang('Rawat Jalan'),
			));
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_loadMesin ($base) /*{{{*/
	{
		// $base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');

		$sql = "SELECT b.hmid, b.tgl, b.nomor_mesin, b.mulai_jam, b.selesai_jam, b.notes
				FROM hemodialisa_mesin b
				WHERE b.ptid = ".$ptid;
		$rs = $base->dbQuery($sql);

		$html = '';
		$html .= '<table width="100%" class="typ1 strp" id="mainTable">
					<thead> 
				    	<tr>
							<th width="5" align="center" >NO</th>
						    <th width="75" align="center">Nomor Mesin</th>
						    <th width="10" align="center">Tanggal</th>
						    <th width="10" align="center">Jam Mulai</th>
						    <th width="10" align="center">Catatan</th>
						    <th width="10" align="center">fungsi</th>
				    	</tr>
				    </thead>
				<tbody>';

		$i = 1;
		while (!$rs->EOF)
		{
			$html .= '<tr>';
			$html .= '<td align="center">'.$i.'</td>';
	    	$html .= '<td align="center">'.$rs->fields['nomor_mesin'].'</td>';
		    $html .= '<td>'.$rs->fields['tgl'].'</td>';
		    $html .= '<td>'.$rs->fields['mulai_jam'].' s/d '.$rs->fields['selesai_jam'].'</td>';
		    $html .= '<td align="left">'.$rs->fields['notes'].'</td>';
		    $html .= '<td align="left"><img src="images/icons/close.png" name="del" id="del" onclick="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=del_pakai_mesin&jmid='.$jmid.'&ptid='.$ptid.'&hmid='.$rs->fields['hmid'].'&regpid='.$regpid.'&pid='.$pid.'\');"/></td>';
		    $html .= '</tr>';

		    $rs->MoveNext();
		    $i++;
		}

		$html .= '</tbody></table>';

		echo $html;
		die;
	} /*}}}*/

	function sub_simpan_mesin ($base) /*{{{*/
	{
		// $base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		$mapid = $this->get_var('mapid', 0);
		$cek = $base->dbGetOne("SELECT COUNT(ptid) FROM hemodialisa_mesin WHERE ptid = ".$ptid);

		if ($cek < 1)
		{
			$sql = "SELECT tgl, nomor_mesin, mulai_jam, selesai_jam, notes, regpid, pid, ptid, mapid
					FROM hemodialisa_mesin
					WHERE 2 = 1";
			$rs = $base->dbQuery($sql);

			$nomor_mesin = $base->dbGetOne("SELECT nomor_alat FROM mst_alat_penunjang WHERE mapid = ".$mapid);

			$sqli = array();
			$record = array();
			$record['ptid'] 		= $ptid;
			$record['pid'] 			= $pid;
			$record['regpid'] 		= $regpid;
			$record['tgl'] 			= $this->get_var('tgl');
			// $record['nomor_mesin'] 	= $this->get_var('nomor_mesin');
			$record['nomor_mesin'] 	= $nomor_mesin;
			$record['mulai_jam'] 	= $this->get_var('mulai_jam');
			$record['selesai_jam']	= $this->get_var('selesai_jam');
			$record['notes'] 		= $this->get_var('notes');
			$record['mapid'] 		= $this->get_var('mapid');

			$sqli[] = $base->db->GetInsertSQL($rs, $record);

			$ret = $base->array_trans_execute($sqli);
		}
		else
			$ret = 'failed';

		if ($ret == '')
			echo json_encode(array('status'	=> 'ok'));
		else // error
			echo json_encode(array('status'	=> 'failed'));

		die;
	} /*}}}*/

	function sub_del_pakai_mesin($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		$hmid = $this->get_var('hmid');
		
		$sql = "DELETE FROM hemodialisa_mesin WHERE hmid = ".$hmid;
		$rs = $base->dbQuery($sql);
		
		die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_mesin&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		
	}/*}}}*/
	
    //revisi pagging by icep
	function sub_paket_hemodialisa($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('hemodialisa_list_paket.html');
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');
        $show = $this->get_var('show');    
        $regpid = $this->get_var('regpid');   
		//$regpid = $this->get_reg_id($base,$regpid);
		$pid = $this->get_var('pid');
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
        
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end = $this->get_var('enddate', date('d-m-Y'));
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
		$enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
		
        //add icep
        $mypid = str_replace("9000-","",$pid); // hapus dulu karakter '9000-'
        $pid2  = preg_replace("/\D/","",$mypid); // hilangkan semua karakter, yg di ambil cuma 0-9
        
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
				
				'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Pasien Paket Hemodialisa'),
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
			));
			//modif by icep			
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
			
            // add icep 
            if(!$show){
                $tpl->assign('DISP','none');
            }else{	
            $sqlold = "SELECT * 
					FROM hemodialisa_tindakan_list a, regpatient b, person c, poly_tdk_list d
					WHERE 1=1 AND
							a.ptiid = d.ptiid AND
							a.paket_parent_ptid = a.ptid AND
							a.regpid = b.regpid AND
							b.pid = c.pid 
							".$addsql."
							".$addsqlfilter."
					ORDER BY tgl_tindakan DESC";
			$sql = "SELECT b.pid,c.pid,b.regpid,c.name_real,a.tgl_tindakan,a.jmid,c.sex,d.tdkname,a.is_paket_closed,a.ptid,
                    a.paket_parent_ptid,a.jml_tdk_paket,a.jumlah,coalesce(x.jml,0) as jml_sudah
                    ,(CASE WHEN a.is_paket_closed='t' OR a.jml_tdk_paket <= coalesce(x.jml,0) THEN 'Tutup' ELSE 'Buka' END) AS status
                    FROM hemodialisa_tindakan_list a
                    LEFT JOIN (
                    SELECT count(coalesce(ptid,0)) as jml,paket_parent_ptid FROM hemodialisa_tindakan_list x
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

			$num =(@intval($this->Q['row']))*15;
			$no=1;
			$regpid='';
			$no_order='';
			while(!$rs->EOF)
			{
				 /*
                 $yangsudah = $base->dbgetone("SELECT count(ptid) FROM hemodialisa_tindakan_list 
				 								WHERE paket_parent_ptid <> ptid AND paket_parent_ptid = ".$rs->fields['ptid']);
				*/ 
				if($rs->fields['status']=='Tutup')
				 	$fungstat = "Buka";
				else
				 	$fungstat = "Tutup";
								 
				$fungsi = '<input type="button" name="btnstat" value="'.$fungstat.'" onclick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=paket_ganti_status&regpid='.$rs->fields['regpid'].'&parent='.$rs->fields['ptid'].'\',\'morbiditas\',\'400\',\'300\',\'yes\');">';
				 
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
							'VSTATUS' => ($rs->fields['status']=='Tutup') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
							'VFUNGSI'	=>$fungsi,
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
		$tpl = $base->_get_tpl('paket_hemodialisa_close.html');
		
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
				$status = $base->dbgetone("SELECT is_paket_closed FROM hemodialisa_tindakan_list WHERE ptid = ".$parent);
								
				$ok = $base->dbquery("UPDATE hemodialisa_tindakan_list
									  SET is_paket_closed = '".(($status=='t')? 'f' : 't')."'
									  WHERE paket_parent_ptid = ".$parent);
				if($ok)
					die("<script>alert('Status diubah.');window.opener.location.reload();window.close();</script>");
			}
		}
		else
		{	
			$status = $base->dbgetone("SELECT is_paket_closed FROM hemodialisa_tindakan_list WHERE ptid = ".$parent);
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
    
    function sub_perparam($base){
			// if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $print  = $this->get_var('is_print');
        $is_excel  = $this->get_var('is_excel');
		$shift = $this->get_var('shift');
		$ftid = $this->get_var('ftid');

        if($print==1){
            
            if($is_excel==1){
        			header('content-type: application/vnd.ms-excel');
        			header('Content-Disposition: attachment; filename=laporan_per_parameter.xls');
             }

    		$tpl = $base->_get_tpl('report_haemodialisaparam_print.html');            
        }else{            
    		$tpl = $base->_get_tpl('report_haemodialisaparam.html');
        }
        
        
        
        $tpl->defineDynamicBlock('row');
        
        $tgl1    = ($this->get_var('tgl1'))?$this->get_var('tgl1'):date('d-m-Y');
        $tgl2    = ($this->get_var('tgl2'))?$this->get_var('tgl2'):date('d-m-Y');
        // $base->db->debug =true;

				$addSQL = "";
				if ($shift) $addSQL .=" AND shift = '".strtolower($shift)."' ";
				if ($ftid) {
					if ($ftid == -1) {
						$addSQL .=" AND b.ifirm_id IS NULL ";
					} else {
						$addSQL .=" AND g.ftid = {$ftid} ";
					}
				}
        $header         = "SELECT DISTINCT ((SELECT tdkname from poly_tdk_list where ptiid = a.ptiid)) as nama_tindakan,ptiid
                            FROM hemodialisa_tindakan_list a
														INNER JOIN regpatient b ON a.regpid = b.regpid
														LEFT JOIN insurance_firm g ON b.ifirm_id = g.ifirm_id
                            WHERE TO_CHAR(a.tgl_tindakan,'dd-mm-YYYY') BETWEEN '".$tgl1."' AND '".$tgl2."' $addSQL";
        $res            = $base->dbquery($header);

        if($res->EOF){
         $tpl->assign(array(
                'NAMATINDAKAN' => '',
                'ISI'          => '',
                'SUBTOT'       => ''
             ));
            
        }

        while(!$res->EOF){

                $ptiid    =  $res->fields['ptiid'];      
                $namatindakan   =  $res->fields['nama_tindakan'];            
                
        $isisql = "
				SELECT
                date(e.tgl_tindakan) as tgl_tindakan,  
                (SELECT ww.tarif_tdk FROM poly_tdk_tarif ww WHERE  ww.pttid=e.pttid) as tariftindakan,e.jumlah,
                a.regpid,b.pid,c.name_real,d.tdkname,f.name_formal,
					   (select nama from list_dokter_perawat xx where xx.pid=e.doctor_id) as nama_dokter,
					   (select nama from list_dokter_perawat yy where yy.pid=e.doctor_id_k) as nama_dokter_k,
						CASE WHEN (b.ifirm_id IS NULL)  THEN d.tdkprice ELSE d.tdkprice_p END AS tarif,
						d.doctor_share, d.doctor_share_m,e.diagnosa,
						CASE WHEN (current_bed_nr IS NULL)  THEN '' ELSE(select zz.class_name from hotel_bed xx,hotel_room yy,hotel_class zz 
						where b.current_bed_nr=xx.hbid AND xx.hrid=yy.hrid AND zz.hcid=yy.hcid) END as hotel_class, e.shift,
						g.ifirm_name, COALESCE(h.type_name, 'Umum') AS type_name
				FROM jangmed_order a,
					regpatient b
						LEFT JOIN insurance_firm g ON (b.ifirm_id = g.ifirm_id)
						LEFT JOIN firm_type h ON (g.ftid = h.ftid),
					person c,poly_tdk_list d,hemodialisa_tindakan_list e,department f
				WHERE a.regpid=b.regpid AND b.pid=c.pid AND a.regpid=e.regpid AND d.ptiid=e.ptiid AND b.current_dept_nr=f.did
                AND TO_CHAR(e.tgl_tindakan,'dd-mm-YYYY') BETWEEN '".$tgl1."' AND '".$tgl2."' AND e.ptiid='".$ptiid."' $addSQL
                ORDER BY d.tdkname, e.tgl_tindakan";
// echo '<pre>'.$isisql.'</pre>';
        $resisi            = $base->dbquery($isisql);
        
        $isi    = '';
        $subtotpertin    = 0;
        $grand           = 0;
        $no              = 0 ;
            while (!$resisi->EOF){
                $no++;
                $subtot     = $resisi->fields['jumlah'] * $resisi->fields['tariftindakan'];
                $subtotpertin    += $resisi->fields['tariftindakan'];
                $grand      += $subtot;
                $isi    .= "<tr style='font-size:10px;'>
                                <td style='padding:0px' width=2 align=center>".$no."</td>
                                <td align=center style='padding:0px'>".date('d M Y', strtotime(($resisi->fields['tgl_tindakan'])))."</td>
                                <td style='padding:0px'  align=center>".$resisi->fields['shift']."</td>
                                <td style='padding:0px' align=center>".$this->get_admit_id($resisi->fields['regpid'])."</td>
                                <td style='padding:0px'  align=center>".$this->get_medical_record_id($resisi->fields['pid'])."</td>
                                <td style='padding:0px'>&nbsp;&nbsp;&nbsp;&nbsp;".$resisi->fields['name_real']."</td>
                                <td style='padding:0px'  align=center>".$resisi->fields['name_formal']."</td>
                                <td style='padding:0px'  align=center>".$resisi->fields['type_name']."</td>
                                <td style='padding:0px' align=right>".$this->format_money($base,$resisi->fields['tariftindakan'])."</td>
                                <td style='padding:0px' align=center>".$resisi->fields['jumlah']."</td>
                                <td  style='padding:0px' align=right>".$this->format_money($base,$subtot)."</td>
                              </tr>";
            $resisi->moveNext();                
            }
                
            	$tpl->assignDynamic('row',array(
                                    'NAMATINDAKAN' => 'Pemeriksaan : '.$namatindakan,
                                    'ISI'          => $isi,
                                    'SUBTOT'       => $this->format_money($base,$subtotpertin),
                                    ));

        $tpl->parseConcatDynamic('row');
        $res->moveNext();
        }
        
        
        $mod    =  $this->get_var('mod');

		$rs_shift = $base->dbquery("SELECT 'Pagi' UNION ALL
			SELECT 'Siang' UNION ALL
			SELECT 'Sore' UNION ALL
			SELECT 'Malam'");
		$cb_shift = $rs_shift->getMenu2('shift', $shift, true, false, 0, 'id="shift" class="textbox"');

		$rs_ft = $base->dbquery("SELECT 'Umum', -1 UNION ALL
			SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
		$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');
        
         $tpl->assign(array(
		'KET'	=> $base->getLang($msg),
        'MOD'   => $mod,
		'TITLE' => $base->getLang('GANTI STATUS PAKET'),
        'GRAND'        => $this->format_money($base,$grand),
		'PARENT'		=> $parent,
		'REGPID'		=> $regpid,
		'tgl1'		    => $tgl1,
		'tgl2'		    => $tgl2,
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

		'CB_SHIFT' => $cb_shift,
		'CB_FT' => $cb_ft,
		));
        $this->tpl = $tpl;
    }
    
    function sub_pemterbanyak($base){
        
        $print  = $this->get_var('is_print');
        $is_excel  = $this->get_var('is_excel');
        if($print==1){
            if($is_excel==1){
        			header('content-type: application/vnd.ms-excel');
        			header('Content-Disposition: attachment; filename=laporan_peterbanyak.xls');
             }
            $tpl = $base->_get_tpl('haemodialisaterbanyak_print.html');            
        }else{            
            $tpl = $base->_get_tpl('haemodialisaterbanyak.html');            
        }

        $tpl->defineDynamicBlock('row');
        $tgl1    = ($this->get_var('tgl1'))?$this->get_var('tgl1'):date('d-m-Y');
        $tgl2    = ($this->get_var('tgl2'))?$this->get_var('tgl2'):date('d-m-Y');
        // $base->db->debug =true;


        $tgl1    = ($this->get_var('tgl1'))?$this->get_var('tgl1'):date('d-m-Y');
        $tgl2    = ($this->get_var('tgl2'))?$this->get_var('tgl2'):date('d-m-Y');
        // $base->db->debug =true;

        $header         = "SELECT a.ptiid, b.tdkname as nama_tindakan, b.tdkcode as kode, 
                            	   count(a.ptid) as jumlah, 
                                   SUM(CASE WHEN d.sex = 'm' THEN 1 ELSE 0 END) as lakilaki, 
                                   SUM(CASE WHEN d.sex = 'f' THEN 1 ELSE 0 END) as perempuan
                            FROM hemodialisa_tindakan_list a 
                            INNER JOIN poly_tdk_list b ON b.ptiid = a.ptiid 
                            INNER JOIN regpatient c ON a.regpid = c.regpid 
                            INNER JOIN person d ON d.pid = c.pid 
                            WHERE DATE(a.tgl_tindakan) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') 
                            GROUP BY a.ptiid, b.tdkname, b.tdkcode 
                            ORDER BY b.tdkname";
        $res            = $base->dbquery($header);
        $no = 1;
        if($res->EOF){
        	$tpl->assignDynamic('row',array(
                                'VNO'   =>'',
                                'VTDK' =>'',
                                'VKODE' =>'',
                                'VJML' => '',
                                'VL' => '',
                                'VP' =>'',
                                ));
            
        }
$vjml       = 0;
$vtp        = 0;
$vtl        = 0;
    while(!$res->EOF){
    $vjml       += $res->fields['jumlah'];
    $vtp        += $res->fields['perempuan'];
    $vtl        += $res->fields['lakilaki'];
        
	$tpl->assignDynamic('row',array(
                        'VNO'   => $no++,
                        'VTDK' => $res->fields['nama_tindakan'],
                        'VKODE' => $res->fields['kode'],
                        'VJML' => $res->fields['jumlah'],
                        'VL' => $res->fields['lakilaki'],
                        'VP' => $res->fields['perempuan'],
                        ));
        $tpl->parseConcatDynamic('row');
        $res->movenext();
    }
        
         $tpl->assign(array(
				'tgl1'		    => $tgl1,
				'tgl2'		    => $tgl2,
				'VTJML'		    => $vjml,
				'VTP'		    => $vtp,
				'VTL'		    => $vtl,
			));
			
			$this->tpl = $tpl;    
    }

    function sub_hemodialisa_catpernew_editedadam($base)/*{{{*/
	{
	   
      // $base->db->debug =true;
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new.html');
						
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);
				
		
		$dokter = $base->dbgetOne("SELECT b.name_real FROM hemodialisa_tindakan_list a, person b WHERE a.doctor_id = b.pid AND a.ptid =".$ptid);
        $hemo   = "SELECT a.*,b.*,
                    to_char(a.startdate,'DD-MM-YYYY') as startdate,to_char(a.enddate,'DD-MM-YYYY') as enddate ,
                    date_part('hour',a.startdate) as jam,
                    date_part('minute',a.startdate) as menit
                    FROM hemodialisa_catpraw a
                    LEFT JOIN hemodialisa_heprarinisasi b ON (a.hcpid=b.hcpid)
                    WHERE a.pid='".$pid."' AND a.jmid='".$jmid."' AND a.regpid='".$regpid."'";
        $rshemo = $base->dbQuery($hemo);	
        $hcpidcari  = ($rshemo->fields['hcpid']=='')?0:$rshemo->fields['hcpid'];			

		$sqlrow = "SELECT * FROM hemodialisa_pengawasan where hcpid='".$hcpidcari."'";
        $rss    = $base->dbQuery($sqlrow);
		$getcount = $base->dbGetOne("SELECT COUNT(hcpid) as jml FROM hemodialisa_pengawasan where hcpid='".$hcpidcari."'");
        $row   = '';
        while(!$rss->EOF){
            
		$row .= "addRow('".$rss->fields['jam']."','".$rss->fields['ob']."','".$rss->fields['tek_vena']."','".$rss->fields['tmp']."','".$rss->fields['uf']."','".$rss->fields['td']."','".$rss->fields['nadi']."','".$rss->fields['suhu']."','".$rss->fields['heparin']."','".$rss->fields['ptt']."','".$rss->fields['penyulit_tindakan']."');";
            
        $rss->movenext();            
        }


		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
        $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$tpl->assign(array(
		'VLOGO' 	=> 'images/logo_print.gif',//$vimg,
		'VCOMPANY' 	=> $vcompanyname,
		'VADDRESS' 	=> $vcompanyaddress,
		'VPHONE' 	=> $vcompanyphone,
		'VFAX' 		=> $vcompanyfax,
		'VCITY' 	=> $vcompanycity,
		'VPROV' 	=> $vcompanyprovinsi,
		'VNPWP' 	=> $vcompanynpwp,
		));
		



		$tpl->assign(array(
              "ROW"    => $row,
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),
			  
			  "VDRNEPHROLOG" => $dokter,
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "VDATE_BIRTH" => date('d-m-Y', strtotime($rsid->fields['date_birth'])),
			  "TGL" => date('d-M-Y'),
			  "JAM" => date('H:i'),
			  "MYSID" => MYSID,

			  "VKELUHAN" => ($rshemo->fields['keluhan']=="") ? "" : $rshemo->fields['keluhan'],

			  "VPFISIKOTHER" => ($rshemo->fields['pemr_fisik_other']=="") ? "" : $rshemo->fields['pemr_fisik_other'],             
			  "VKEADAANUMUM" => ($rshemo->fields['keadaan_umum']=="") ? "" : $rshemo->fields['keadaan_umum'],             
			  "VKEADAANUMUMOTHER" => ($rshemo->fields['keadaan_umum_other']=="") ? "" : $rshemo->fields['keadaan_umum_other'],             
			  "VPFISIKJVP" => ($rshemo->fields['jvp']=="") ? "" : $rshemo->fields['jvp'], 
      		  'VPFISIKA'=> ($rshemo->fields['pemr_fisik']=='jvp') ? 'checked' : '',
      		  'VPFISIKB'=> ($rshemo->fields['pemr_fisik']=='dehidrasi') ? 'checked' : '',
      		  'VPFISIKC'=> ($rshemo->fields['pemr_fisik']=='overdehidrasi') ? 'checked' : '',
      		  'VPFISIKD'=> ($rshemo->fields['pemr_fisik']=='other') ? 'checked' : '',

      		  'VKUMUMA'=> ($rshemo->fields['keadaan_umum']=='baik') ? 'checked' : '',
      		  'VKUMUMB'=> ($rshemo->fields['keadaan_umum']=='sedang') ? 'checked' : '',
      		  'VKUMUMC'=> ($rshemo->fields['keadaan_umum']=='buruk') ? 'checked' : '',
      		  'VKUMUMD'=> ($rshemo->fields['keadaan_umum']=='pre-koma') ? 'checked' : '',
      		  'VKUMUME'=> ($rshemo->fields['keadaan_umum']=='other') ? 'checked' : '',


      		  'VRESA'=> ($rshemo->fields['respirasi']=='normal') ? 'checked' : '',
      		  'VRESB'=> ($rshemo->fields['respirasi']=='asidosis') ? 'checked' : '',
      		  'VRESC'=> ($rshemo->fields['respirasi']=='frekw') ? 'checked' : '',
			  "VRESFREK" => ($rshemo->fields['respirasi_frekw']=="") ? "" : $rshemo->fields['respirasi_frekw'],             
			  "VRESSIFAT" => ($rshemo->fields['respirasi_sifat']=="") ? "" : $rshemo->fields['respirasi_sifat'],             

      		  'VNADA'=> ($rshemo->fields['nadi']=='normal') ? 'checked' : '',
      		  'VNADB'=> ($rshemo->fields['nadi']=='ireguler') ? 'checked' : '',
      		  'VNADC'=> ($rshemo->fields['nadi']=='frekw') ? 'checked' : '',
			  "VNADIFREK" => ($rshemo->fields['nadi_frekw']=="") ? "" : $rshemo->fields['nadi_frekw'],             
			  "VNADISIFAT" => ($rshemo->fields['nadi_sifat']=="") ? "" : $rshemo->fields['nadi_sifat'],             

			  "VORGAN" => ($rshemo->fields['pemr_organ']=="") ? "" : $rshemo->fields['pemr_organ'],             
			  "VKESIMPULAN" => ($rshemo->fields['kesimpulan']=="") ? "" : $rshemo->fields['kesimpulan'],             
			  "VDIALISIS" => ($rshemo->fields['dialisis_ke']=="") ? "" : $rshemo->fields['dialisis_ke'],             
			  "VMESIN" => ($rshemo->fields['mesin']=="") ? "" : $rshemo->fields['mesin'],             
			  "VSTART" => ($rshemo->fields['startdate']=="") ? date('d-m-Y') : $rshemo->fields['startdate'],             
			  "VEND" => ($rshemo->fields['enddate']=="") ? date('d-m-Y') : $rshemo->fields['enddate'],             
			  "VGINJAL" => ($rshemo->fields['tipe_ginjal']=="") ? "" : $rshemo->fields['tipe_ginjal'],             
			  "VVENA" => ($rshemo->fields['tek_vena']=="") ? "" : $rshemo->fields['tek_vena'],             
			  "VBBKERING" => ($rshemo->fields['bbkering']=="") ? "" : $rshemo->fields['bbkering'],             
			  "VTMP" => ($rshemo->fields['tmp']=="") ? "" : $rshemo->fields['tmp'],             
			  "VUF" => ($rshemo->fields['uf']=="") ? "" : $rshemo->fields['uf'],             
			  "VLAMA" => ($rshemo->fields['lama']=="") ? "" : $rshemo->fields['lama'],             

			  "VHH"   => ($btnprint=='Print') ? $rshemo->fields['jam'] : $dp->get_combo_option_hour(($rshemo->fields['jam']=='') ? date('HH') : $rshemo->fields['jam']),
			  "VMM"   => ($btnprint=='Print') ? $rshemo->fields['menit'] : $dp->get_combo_option_minute(($rshemo->fields['menit']=='') ? date('ii') : $rshemo->fields['menit']),

      		  'VDIALISAA'=> ($rshemo->fields['dialisa']=='asetat') ? 'checked' : '',
      		  'VDIALISAB'=> ($rshemo->fields['dialisa']=='bikarbonat') ? 'checked' : '',
      		  'VDIALISAC'=> ($rshemo->fields['dialisa']=='asetat + bik. nat') ? 'checked' : '',
      		  'VDIALISAD'=> ($rshemo->fields['dialisa']=='kalsium') ? 'checked' : '',
			  "VBKARBON" => ($rshemo->fields['bikarbonat']=="") ? "" : $rshemo->fields['bikarbonat'],             
			  "VBKARBONP" => ($rshemo->fields['bikarbonat_pascahd']=="") ? "" : $rshemo->fields['bikarbonat_pascahd'],             

      		  'VJDIALA'=> ($rshemo->fields['jenis_dialisa']=='1') ? 'checked' : '',
      		  'VJDIALB'=> ($rshemo->fields['jenis_dialisa']=='2') ? 'checked' : '',
      		  'VJDIALC'=> ($rshemo->fields['jenis_dialisa']=='3') ? 'checked' : '',
			  "VDIALAIN" => ($rshemo->fields['jenis_dialisa_lain']=="") ? "" : $rshemo->fields['jenis_dialisa_lain'],             
			  "VCONDUCT" => ($rshemo->fields['conductivity']=="") ? "" : $rshemo->fields['conductivity'],             


			  "vhcpid" => ($rshemo->fields['hcpid']=="") ? "" : $rshemo->fields['hcpid'], 
			  "vpid" => $pid, 
              'vptid' => $ptid,
			  "vjmid" => $jmid, 
			  "vregpid" => $regpid, 
			  "hhcpid" => $ptid, 
			  "vhhepid" => ($rshemo->fields['hhepid']=="") ? "" : $rshemo->fields['hhepid'], 


			  "DOSISAWAL" => ($rshemo->fields['dosis_awal']=="") ? "" : $rshemo->fields['dosis_awal'],             
			  "JAM1"      => ($rshemo->fields['jam1']=="") ? "" : $rshemo->fields['jam1'],             
			  "JAM2"      => ($rshemo->fields['jam2']=="") ? "" : $rshemo->fields['jam2'],             
			  "JAM3"      => ($rshemo->fields['jam3']=="") ? "" : $rshemo->fields['jam3'],             
			  "JAM4"      => ($rshemo->fields['jam4']=="") ? "" : $rshemo->fields['jam4'],             
			  "JAM5"      => ($rshemo->fields['jam5']=="") ? "" : $rshemo->fields['jam5'],             
			  "JAM6"      => ($rshemo->fields['jam6']=="") ? "" : $rshemo->fields['jam6'],             
			  "JAMLAIN"   => ($rshemo->fields['jamlain']=="") ? "" : $rshemo->fields['jamlain'],             
			  "JAMKE"     => ($rshemo->fields['jamke']=="") ? "" : $rshemo->fields['jamke'],             
			  "KONTINU"   => ($rshemo->fields['kontinu']=="") ? "" : $rshemo->fields['kontinu'],             
			  "KONTINU2"   => ($rshemo->fields['dosis_awal_kontinu2']=="") ? "" : $rshemo->fields['dosis_awal_kontinu2'],             
			  "DOSKON"    => ($rshemo->fields['dosis_awal_kontinu']=="") ? "" : $rshemo->fields['dosis_awal_kontinu'],             
			  "REGIONAL"     => ($rshemo->fields['regional']=="") ? "" : $rshemo->fields['regional'],             
			  "HEPARIN"      => ($rshemo->fields['heparin']=="") ? "" : $rshemo->fields['heparin'],             
			  "FREEHEPARIN"  => ($rshemo->fields['free_heparin']=="") ? "" : $rshemo->fields['free_heparin'],             
			  "BA"           => ($rshemo->fields['blood_access']=="") ? "" : $rshemo->fields['blood_access'],             
			  "PROTAMIN"     => ($rshemo->fields['protamin']=="") ? "" : $rshemo->fields['protamin'],
			  "PRA_BB"     => ($rshemo->fields['prahd_bb']=="") ? "" : $rshemo->fields['prahd_bb'],
			  "PRA_TEKDA"     => ($rshemo->fields['prahd_tekdarah']=="") ? "" : $rshemo->fields['prahd_tekdarah'],
			  "PRA_HB"     => ($rshemo->fields['prahd_hb']=="") ? "" : $rshemo->fields['prahd_hb'],
			  "PRA_LEK"     => ($rshemo->fields['prahd_lekosit']=="") ? "" : $rshemo->fields['prahd_lekosit'],
			  "PRA_UREA"     => ($rshemo->fields['prahd_urea']=="") ? "" : $rshemo->fields['prahd_urea'],
			  "PRA_KREA"     => ($rshemo->fields['prahd_kreatinin']=="") ? "" : $rshemo->fields['prahd_kreatinin'],
			  "PRA_NA"     => ($rshemo->fields['prahd_na']=="") ? "" : $rshemo->fields['prahd_na'],
			  "PRA_K"     => ($rshemo->fields['prahd_k']=="") ? "" : $rshemo->fields['prahd_k'],

			  "PASCA_BB"     => ($rshemo->fields['pascahd_bb']=="") ? "" : $rshemo->fields['pascahd_bb'],
			  "PASCA_TEKDA"     => ($rshemo->fields['pascahd_tek_darah']=="") ? "" : $rshemo->fields['pascahd_tek_darah'],
			  "PASCA_HB"     => ($rshemo->fields['pascahd_hb']=="") ? "" : $rshemo->fields['pascahd_hb'],
			  "PASCA_LEK"     => ($rshemo->fields['pascahd_lekosit']=="") ? "" : $rshemo->fields['pascahd_lekosit'],
			  "PASCA_UREA"     => ($rshemo->fields['pascahd_urea']=="") ? "" : $rshemo->fields['pascahd_urea'],
			  "PASCA_KREA"     => ($rshemo->fields['pascahd_kreatinin']=="") ? "" : $rshemo->fields['pascahd_kreatinin'],
			  "PASCA_NA"     => ($rshemo->fields['pascahd_na']=="") ? "" : $rshemo->fields['pascahd_na'],
			  "PASCA_K"     => ($rshemo->fields['pascahd_k']=="") ? "" : $rshemo->fields['pascahd_k'],


      		  'PENYUL1'=> ($rshemo->fields['penyulit_hd']== 1) ? 'checked' : '',
      		  'PENYUL2'=> ($rshemo->fields['penyulit_hd']== 2) ? 'checked' : '',
      		  'PENYUL3'=> ($rshemo->fields['penyulit_hd']== 3) ? 'checked' : '',
      		  'PENYUL4'=> ($rshemo->fields['penyulit_hd']== 4) ? 'checked' : '',
      		  'PENYUL5'=> ($rshemo->fields['penyulit_hd']== 5) ? 'checked' : '',
      		  'PENYUL6'=> ($rshemo->fields['penyulit_hd']== 6) ? 'checked' : '',
      		  'PENYUL7'=> ($rshemo->fields['penyulit_hd']== 7) ? 'checked' : '',
      		  'PENYUL8'=> ($rshemo->fields['penyulit_hd']== 8) ? 'checked' : '',
      		  'PENYUL9'=> ($rshemo->fields['penyulit_hd']== 9) ? 'checked' : '',
      		  'PENYUL10'=> ($rshemo->fields['penyulit_hd']== 10) ? 'checked' : '',
      		  'PENYUL11'=> ($rshemo->fields['penyulit_hd']== 11) ? 'checked' : '',
      		  'PENYUL12'=> ($rshemo->fields['penyulit_hd']== 12) ? 'checked' : '',
      		  'PENYUL13'=> ($rshemo->fields['penyulit_hd']== 13) ? 'checked' : '',
      		  'PENYUL14'=> ($rshemo->fields['penyulit_hd']== 14) ? 'checked' : '',
      		  'PENYUL15'=> ($rshemo->fields['penyulit_hd']== 15) ? 'checked' : '',
      		  'PENYUL16'=> ($rshemo->fields['penyulit_hd']== 16) ? 'checked' : '',
      		  'PENYUL17'=> ($rshemo->fields['penyulit_hd']== 17) ? 'checked' : '',
      		  'PENYUL18'=> ($rshemo->fields['penyulit_hd']== 18) ? 'checked' : '',
      		  'PENYUL19'=> ($rshemo->fields['penyulit_hd']== 19) ? 'checked' : '',
      		  'PENYUL20'=> ($rshemo->fields['penyulit_hd']== 20) ? 'checked' : '',
      		  'PENYUL21'=> ($rshemo->fields['penyulit_hd']== 21) ? 'checked' : '',
      		  'PENYUL22'=> ($rshemo->fields['penyulit_hd']== 22) ? 'checked' : '',
      		  'PENYUL23'=> ($rshemo->fields['penyulit_hd']== 23) ? 'checked' : '',
      		  'PENYUL24'=> ($rshemo->fields['penyulit_hd']== 24) ? 'checked' : '',
      		  'PENYUL25'=> ($rshemo->fields['penyulit_hd']== 25) ? 'checked' : '',
      		  'PENYUL26'=> ($rshemo->fields['penyulit_hd']== 26) ? 'checked' : '',
      		  'PENYUL27'=> ($rshemo->fields['penyulit_hd']== 27) ? 'checked' : '',
      		  'PENYULTEXT'=> ($rshemo->fields['penyulit_hd_text']== '') ? '' : $rshemo->fields['penyulit_hd_text'],
      		  'TRANSFUSI'=> ($rshemo->fields['transfusi_darah']== '') ? '' : $rshemo->fields['transfusi_darah'],

      		  'GOLDARA'=> ($rshemo->fields['goldar']== 'a') ? 'checked' : '',
      		  'GOLDARB'=> ($rshemo->fields['goldar']== 'b') ? 'checked' : '',
      		  'GOLDARC'=> ($rshemo->fields['goldar']== 'ab') ? 'checked' : '',
      		  'GOLDARD'=> ($rshemo->fields['goldar']== 'o') ? 'checked' : '',

      		  'OBATAN'=> ($rshemo->fields['pengobatan_obatobatan']== '') ? '' : $rshemo->fields['pengobatan_obatobatan'],
      		  'OBATLAIN'=> ($rshemo->fields['pengobatan_lain']== '') ? '' : $rshemo->fields['pengobatan_lain'],
      		  'OBATLAIN2'=> ($rshemo->fields['pengobatan_lain2']== '') ? '' : $rshemo->fields['pengobatan_lain2'],
      		  'OBAT_LAIN_ISI'=> ($rshemo->fields['pengobatan_lain_isi']== '') ? '' : $rshemo->fields['pengobatan_lain_isi'],
      		  'OBAT_LAIN_ISI2'=> ($rshemo->fields['pengobatan_lain2_isi']== '') ? '' : $rshemo->fields['pengobatan_lain2_isi'],

      		  'TERAPI_9'=> ($rshemo->fields['terapi_nacl9']== '') ? '' : $rshemo->fields['terapi_nacl9'],
      		  'TERAPI_3'=> ($rshemo->fields['terapi_nacl3']== '') ? '' : $rshemo->fields['terapi_nacl3'],
      		  'TERAPI_GLU'=> ($rshemo->fields['terapi_glukosa']== '') ? '' : $rshemo->fields['terapi_glukosa'],
      		  'TERAPI_LAIN'=> ($rshemo->fields['terapi_lainnya']== '') ? '' : $rshemo->fields['terapi_lainnya'],
      		  'TERAPI_LAIN_ISI'=> ($rshemo->fields['terapi_lainnya_isi']== '') ? '' : $rshemo->fields['terapi_lainnya_isi'],

      		  'PASCA_KELUHAN'=> ($rshemo->fields['pasca_keluhan']== '') ? '' : $rshemo->fields['pasca_keluhan'],
      		  'PASCA_PEMRFISIK'=> ($rshemo->fields['pasca_pemrfisik']== '') ? '' : $rshemo->fields['pasca_pemrfisik'],
      		  'PASCA_KESIMPULAN'=> ($rshemo->fields['pasca_kesimpulan']== '') ? '' : $rshemo->fields['pasca_kesimpulan'],
      		  'CATATAN'=> ($rshemo->fields['catatan_hd']== '') ? '' : $rshemo->fields['catatan_hd'],

      		  'VOLPRIMING'=> ($rshemo->fields['vol_priming']== '') ? '' : $rshemo->fields['vol_priming'],
      		  'CAIRANMASUK'=> ($rshemo->fields['cairan_masuk']== '') ? '' : $rshemo->fields['cairan_masuk'],
      		  'SISAPRIMING'=> ($rshemo->fields['sisa_priming']== '') ? '' : $rshemo->fields['sisa_priming'],
      		  'CAIRANDRIPS'=> ($rshemo->fields['cairan_drips']== '') ? '' : $rshemo->fields['cairan_drips'],
      		  'DARAH'=> ($rshemo->fields['darah']== '') ? '' : $rshemo->fields['darah'],
      		  'WASHOUT'=> ($rshemo->fields['washout']== '') ? '' : $rshemo->fields['washout'],
      		  'SUBSTKARBON'=> ($rshemo->fields['subst_karbonat']== '') ? '' : $rshemo->fields['subst_karbonat'],
      		  'DOSISKARBON'=> ($rshemo->fields['dosis_karbonat']== '') ? '' : $rshemo->fields['dosis_karbonat'],
		));
        
        
        
		$this->tpl = $tpl;			
	}/*}}}*/


	# adam
	function sub_hemodialisa_catpernew($base)/*{{{*/
	{
	   
        #$base->db->debug =true;
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');

		#var_dump($btnprint);

		$pre_hd 	= "";
    	$intra_hd 	= "";
    	$post_hd 	= "";
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new.html');
						
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);

        $hemo   = "SELECT a.*,
                    to_char(a.tgl_hemo,'DD-MM-YYYY') as tgl_hemo,
                    date_part('hour',a.jam_hemo) as jam,
                    date_part('minute',a.jam_hemo) as menit
                    FROM hemodialisa_new a
                    WHERE a.pid='".$pid."' AND a.jmid='".$jmid."' AND a.regpid='".$regpid."'";
        $rshemo = $base->dbQuery($hemo);

		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
        $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$tpl->assign(array(
		'VLOGO' 	=> 'images/logo_print.gif',//$vimg,
		'VCOMPANY' 	=> $vcompanyname,
		'VADDRESS' 	=> $vcompanyaddress,
		'VPHONE' 	=> $vcompanyphone,
		'VFAX' 		=> $vcompanyfax,
		'VCITY' 	=> $vcompanycity,
		'VPROV' 	=> $vcompanyprovinsi,
		'VNPWP' 	=> $vcompanynpwp,
		'btnprint'	=> $btnprint,
		'VMOD'		=> $this->get_var('mod'),
		));
		
		$doctor_pertama_id = ($rshemo->fields['doctor_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_pertama_id'];
		$nama_dokter_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_pertama_id);
		$sql_dok = "SELECT '' as nama, 0 as doctor_pertama_id UNION SELECT nama, pid as doctor_pertama_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok = $base->dbquery($sql_dok);				
		$cmbdokter = $rs_dok->getmenu2('doctor_pertama_id',$doctor_pertama_id,false,false,0,'id="dokter_pertama" class="textbox"');

		$doctor_kedua_id = ($rshemo->fields['doctor_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_kedua_id'];
		$nama_dokter_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_kedua_id);
		$sql_dok2 = "SELECT '' as nama, 0 as doctor_kedua_id UNION SELECT nama, pid as doctor_kedua_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok2 = $base->dbquery($sql_dok2);				
		$cmbdokter2 = $rs_dok2->getmenu2('doctor_kedua_id',$doctor_kedua_id,false,false,0,'id="dokter_kedua" class="textbox"');

		$perawat_pertama_id = ($rshemo->fields['perawat_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_pertama_id'];
		$nama_perawat_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_pertama_id);
		$sql_per = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per = $base->dbquery($sql_per);
		$cmbperawat = $rs_per->getmenu2('perawat_pertama_id',$perawat_pertama_id,false,false,0,'id="perawat_pertama" class="textbox"');

		$perawat_kedua_id = ($rshemo->fields['perawat_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_kedua_id'];
		$nama_perawat_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_kedua_id);
		$sql_per2 = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per2 = $base->dbquery($sql_per2);
		$cmbperawat2 = $rs_per2->getmenu2('perawat_kedua_id',$perawat_kedua_id,false,false,0,'id="perawat_kedua" class="textbox"');

		$perawat_ketiga_id = ($rshemo->fields['perawat_ketiga_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_ketiga_id'];
		$nama_perawat_ketiga = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_ketiga_id);
		$sql_per3 = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per3 = $base->dbquery($sql_per3);
		$cmbperawat3 = $rs_per3->getmenu2('perawat_ketiga_id',$perawat_ketiga_id,false,false,0,'id="perawat_ketiga" class="textbox"');

		$flag_doc = $base->dbgetone("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		$flag_nurse = $base->dbgetone("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		
		if($rshemo->fields['hemoid']){
	    	$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_pre_hd = $base->dbQuery($sql_pre_hd);

	    	$count_pre_hd = $base->dbGetOne("SELECT count(hemophdid) FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_pre_hd = 0;

	    	while (!$res_pre_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_pre_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_pre_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_pre_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$pre_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','P<br />R<br />E<br /><br/>H<br />D', ".$count_pre_hd.", ".$count_data_pre_hd.", 'pre_hd');";
	    		else	
	    			$pre_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','pre_hd');";
       			$count_data_pre_hd++;
       			$res_pre_hd->moveNext();
	    	}

	    	$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_intra_hd = $base->dbQuery($sql_intra_hd);

	    	$count_intra_hd = $base->dbGetOne("SELECT count(hemoihdid) FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_intra_hd = 0;

	    	while (!$res_intra_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_intra_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_intra_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_intra_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$intra_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','I<br />N<br />T<br />R<br />A<br /><br/>H<br />D', ".$count_intra_hd.", ".$count_data_intra_hd.", 'intra_hd');";
	    		else	
	    			$intra_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','intra_hd');";
	    		$count_data_intra_hd++;
	    		$res_intra_hd->moveNext();
	    	}

	    	$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_post_hd = $base->dbQuery($sql_post_hd);

	    	$count_post_hd = $base->dbGetOne("SELECT count(hemopohdid) FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_post_hd = 0;

	    	while (!$res_post_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_post_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_post_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_post_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$post_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','P<br />O<br />S<br />T<br /><br/>H<br />D', ".$count_post_hd.", ".$count_data_post_hd.", 'post_hd');";
	    		else	
	    			$post_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','post_hd');";
	    		$count_data_post_hd++;
	    		$res_post_hd->moveNext();
	    	}
	    }

    	$jam_option_def = '';
    	for($i=0; $i<24; $i++){
    		if (date('H') == $i)
				$selected = "selected";
			else
				$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$jam_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$menit_option_def = '';
    	for($i=0; $i<60; $i++){
    		if (date('i') == $i)
    			$selected = "selected";
    		else
    			$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$menit_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$ada_jam = false;
    	if ($this->get_var('tgl_tdk')){
    		$ada_jam = true;
    	}

	if($nama_dokter_pertama == 'Px Bebas' || $nama_dokter_pertama == 'admin'){ $nama_dokter_pertama = ''; }
        if($nama_dokter_kedua == 'Px Bebas' || $nama_dokter_kedua == 'admin'){ $nama_dokter_kedua = ''; }
        if($nama_perawat_pertama == 'Px Bebas' || $nama_perawat_pertama == 'admin'){ $nama_perawat_pertama = ''; }
        if($nama_perawat_kedua == 'Px Bebas' || $nama_perawat_kedua == 'admin'){ $nama_perawat_kedua = ''; }
        if($nama_perawat_ketiga == 'Px Bebas' || $nama_perawat_ketiga == 'admin'){ $nama_perawat_ketiga = ''; }

        $custom_chk = unserialize($rshemo->fields['custom_chk']);
        $custom_field = unserialize($rshemo->fields['custom_field']);

		$tpl->assign(array(
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),

			  "nama_dokter_pertama"							=> ($nama_dokter_pertama == 'Px Bebas') ? "" : $nama_dokter_pertama,
			  "nama_dokter_kedua"							=> ($nama_dokter_kedua == 'admin') ? "" : $nama_dokter_kedua,
			  "nama_perawat_pertama"						=> ($nama_perawat_pertama == 'admin') ? "" : $nama_perawat_pertama,
			  "nama_perawat_kedua"							=> ($nama_perawat_kedua == 'admin') ? "" : $nama_perawat_kedua,
			  
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "VDATE_BIRTH" => date('d - M - Y', strtotime($rsid->fields['date_birth'])),
			  "TGL" => ($ada_jam) ? date('d-M-Y', strtotime($this->get_var('tgl_tdk'))) : date('d-M-Y'),
			  "JAM" => ($ada_jam) ? $this->get_var('jam_tdk') : date('H:i'),
			  "MYSID" => MYSID,

			  "pre_hd"										=> $pre_hd,
			  "intra_hd"									=> $intra_hd,
			  "post_hd"										=> $post_hd,

			  "div_edit"									=> ( $btnprint=="Print" ) ? "display:none;" : "",
			  "div_print"									=> ( $btnprint=="Print" ) ? "" : "display:none;",

			  "vhemoid" 									=> $rshemo->fields['hemoid'],
			  "vpid" 										=> $pid,
			  "vregpid" 									=> $regpid,
			  "vjmid" 										=> $jmid,
			  "vptid" 										=> $ptid,

			  "jam_option_def"								=> $jam_option_def,
			  "menit_option_def"							=> $menit_option_def,

			  "is_doctor"									=> $flag_doc,
			  "is_nurse"									=> $flag_nurse,

			  "riwayat_alergi_obat_false"					=> ($rshemo->fields['riwayat_alergi_obat']=="f") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_true"					=> ($rshemo->fields['riwayat_alergi_obat']=="t") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_value"					=> $rshemo->fields['riwayat_alergi_obat_value'],
			  "nyeri_false"									=> ($rshemo->fields['nyeri']=="f") ? "checked='checked'" : "",
			  "nyeri_true"									=> ($rshemo->fields['nyeri']=="t") ? "checked='checked'" : "",
			  "nyeri_wong_baker"							=> $rshemo->fields['nyeri_wong_baker'],
			  "resiko_jatuh_getup_go"						=> ($rshemo->fields['resiko_jatuh_getup_go']=="t") ? "checked='checked'" : "",
			  "get_up1_false"								=> ($rshemo->fields['get_up1'] == 'f') ? "checked='checked'" : '',
			  "get_up1_true"								=> ($rshemo->fields['get_up1'] == 't') ? "checked='checked'" : '',
			  "get_up2_false"								=> ($rshemo->fields['get_up2'] == 'f') ? "checked='checked'" : '',
			  "get_up2_true"								=> ($rshemo->fields['get_up2'] == 't') ? "checked='checked'" : '',
			  "resiko_jatuh_tidak"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tidak') ? "checked='checked'" : '',
			  "resiko_jatuh_rendah"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'rendah') ? "checked='checked'" : '',
			  "resiko_jatuh_tinggi"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tinggi') ? "checked='checked'" : '',
			  "bb"											=> $rshemo->fields['bb'],
			  "tb"											=> $rshemo->fields['tb'],
			  "td"											=> $rshemo->fields['td'],
			  "nadi"										=> $rshemo->fields['nadi'],
			  "suhu"										=> $rshemo->fields['suhu'],
			  "rr"											=> $rshemo->fields['rr'],
			  "gcs_e"										=> $rshemo->fields['gcs_e'],
			  "gcs_m"										=> $rshemo->fields['gcs_m'],
			  "gcs_v"										=> $rshemo->fields['gcs_v'],
			  "info_dari_pasien"							=> ($rshemo->fields['info_dari'] == 'pasien') ? "checked='checked'" : '',
			  "info_dari_alloanamnesa"						=> ($rshemo->fields['info_dari'] == 'alloanamnesa') ? "checked='checked'" : '',
			  "info_dari_nama"								=> $rshemo->fields['info_dari_nama'],
			  "info_dari_hubungan"							=> $rshemo->fields['info_dari_hubungan'],
			  "keluhan_utama"								=> $rshemo->fields['keluhan_utama'],
			  "riwayat_penyakit"							=> $rshemo->fields['riwayat_penyakit'],
			  "obat_dikonsumsi"								=> $rshemo->fields['obat_dikonsumsi'],
			  "psikologi_tenang"							=> ($rshemo->fields['psikologi'] == 'tenang') ? "checked='checked'" : '',
			  "psikologi_cemas"								=> ($rshemo->fields['psikologi'] == 'cemas') ? "checked='checked'" : '',
			  "psikologi_marah"								=> ($rshemo->fields['psikologi'] == 'marah') ? "checked='checked'" : '',
			  "psikologi_takut"								=> ($rshemo->fields['psikologi'] == 'takut') ? "checked='checked'" : '',
			  "psikologi_sedih"								=> ($rshemo->fields['psikologi'] == 'sedih') ? "checked='checked'" : '',
			  "psikologi_cenderung"							=> ($rshemo->fields['psikologi'] == 'cenderung') ? "checked='checked'" : '',
			  "status_pernikahan_menikah"					=> ($rshemo->fields['status_pernikahan'] == 'menikah') ? "checked='checked'" : '',
			  "status_pernikahan_belum"						=> ($rshemo->fields['status_pernikahan'] == 'belum') ? "checked='checked'" : '',
			  "status_pernikahan_cerai"						=> ($rshemo->fields['status_pernikahan'] == 'cerai') ? "checked='checked'" : '',
			  "hubungan_keluarga_baik"						=> ($rshemo->fields['hubungan_keluarga'] == 'baik') ? "checked='checked'" : '',
			  "hubungan_keluarga_tidak"						=> ($rshemo->fields['hubungan_keluarga'] == 'tidak') ? "checked='checked'" : '',
			  "tempat_tinggal_sendiri"						=> ($rshemo->fields['tempat_tinggal'] == 'sendiri') ? "checked='checked'" : '',
			  "tempat_tinggal_keluarga"						=> ($rshemo->fields['tempat_tinggal'] == 'keluarga') ? "checked='checked'" : '',
			  "tempat_tinggal_lain"							=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? "checked='checked'" : '',
			  "tempat_tinggal_value"						=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? $rshemo->fields['tempat_tinggal'] : '',
			  "pekerjaan"									=> $rshemo->fields['pekerjaan'],
			  "hasil_penunjang"								=> $rshemo->fields['hasil_penunjang'],
			  "keadaan_umum_baik"							=> ($rshemo->fields['keadaan_umum'] == 'baik') ? "checked='checked'" : '',
			  "keadaan_umum_lemah"							=> ($rshemo->fields['keadaan_umum'] == 'lemah') ? "checked='checked'" : '',
			  "keadaan_umum_kesakitan"						=> ($rshemo->fields['keadaan_umum'] == 'kesakitan') ? "checked='checked'" : '',
			  "keadaan_umum_pucat"							=> ($rshemo->fields['keadaan_umum'] == 'pucat') ? "checked='checked'" : '',
			  "keadaan_umum_lain"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? "checked='checked'" : '',
			  "keadaan_umum_value"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? $rshemo->fields['keadaan_umum'] : '',
			  "pemeriksaan"									=> $rshemo->fields['pemeriksaan'],
			  "akses_vaskular_av"							=> ($rshemo->fields['akses_vaskular'] == 'av') ? "checked='checked'" : '',
			  "akses_vaskular_femoral"						=> ($rshemo->fields['akses_vaskular'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_subclavia"						=> ($rshemo->fields['hd_katetter'] == 'subclavia') ? "checked='checked'" : '',
			  "hd_katetter_femoral"							=> ($rshemo->fields['hd_katetter'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_lain"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? "checked='checked'" : '',
			  "hd_katetter_value"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? $rshemo->fields['hd_katetter'] : '',
			  "kelebihan_volume_cairan"						=> ($rshemo->fields['kelebihan_volume_cairan']=="t") ? "checked='checked'" : "",
			  "gangguan_keseimbangan_elektrolit"			=> ($rshemo->fields['gangguan_keseimbangan_elektrolit']=="t") ? "checked='checked'" : "",
			  "gangguan_pertukaran_gas"						=> ($rshemo->fields['gangguan_pertukaran_gas']=="t") ? "checked='checked'" : "",
			  "pola_nafas_tidak_efektif"					=> ($rshemo->fields['pola_nafas_tidak_efektif']=="t") ? "checked='checked'" : "",
			  "penurunan_curah_jantung"						=> ($rshemo->fields['penurunan_curah_jantung']=="t") ? "checked='checked'" : "",
			  "tidak_patuh_diet"							=> ($rshemo->fields['tidak_patuh_diet']=="t") ? "checked='checked'" : "",
			  "nutrisi_kurang"								=> ($rshemo->fields['nutrisi_kurang']=="t") ? "checked='checked'" : "",
			  "monitor_bb"									=> ($rshemo->fields['monitor_bb']=="t") ? "checked='checked'" : "",
			  "monitor_intake_output"						=> ($rshemo->fields['monitor_intake_output']=="t") ? "checked='checked'" : "",
			  "atur_posisi_pasien"							=> ($rshemo->fields['atur_posisi_pasien']=="t") ? "checked='checked'" : "",
			  "monitor_vital_sign"							=> ($rshemo->fields['monitor_vital_sign']=="t") ? "checked='checked'" : "",
			  "o2"											=> ($rshemo->fields['o2']!="") ? "checked='checked'" : "",
			  "o2_value"									=> $rshemo->fields['o2'],
			  "hentikan_hd"									=> ($rshemo->fields['hentikan_hd'] == "t") ? "checked='checked'" : "",
			  "beri_cairan_sesuai_indikasi"					=> ($rshemo->fields['beri_cairan_sesuai_indikasi']=="t") ? "checked='checked'" : "",
			  "kaji_kemampuan_pasien"						=> ($rshemo->fields['kaji_kemampuan_pasien']=="t") ? "checked='checked'" : "",
			  "penkes"										=> ($rshemo->fields['penkes']!="") ? "checked='checked'" : "",
			  "penkes_value"								=> $rshemo->fields['penkes'],
			  "instruksi_inisiasi"							=> ($rshemo->fields['instruksi_inisiasi']=="t") ? "checked='checked'" : "",
			  "instruksi_akut"								=> ($rshemo->fields['instruksi_akut']=="t") ? "checked='checked'" : "",
			  "instruksi_rutin"								=> ($rshemo->fields['instruksi_rutin']=="t") ? "checked='checked'" : "",
			  "instruksi_pre_op"							=> ($rshemo->fields['instruksi_pre_op']=="t") ? "checked='checked'" : "",
			  "instruksi_sled"								=> ($rshemo->fields['instruksi_sled']!="") ? "checked='checked'" : "",
			  "instruksi_sled_value"						=> $rshemo->fields['instruksi_sled'],
			  "instruksi_td"								=> ($rshemo->fields['instruksi_td']!="") ? "checked='checked'" : "",
			  "instruksi_td_value"							=> $rshemo->fields['instruksi_td'],
			  "qb"											=> ($rshemo->fields['qb']!="") ? "checked='checked'" : "",
			  "qb_value"									=> $rshemo->fields['qb'],
			  "qd"											=> ($rshemo->fields['qd']!="") ? "checked='checked'" : "",
			  "qd_value"									=> $rshemo->fields['qd'],
			  "uf_goal"										=> ($rshemo->fields['uf_goal']!="") ? "checked='checked'" : "",
			  "uf_goal_value"								=> $rshemo->fields['uf_goal'],
			  "na_concetrate"								=> ($rshemo->fields['na_concetrate']!="") ? "checked='checked'" : "",
			  "na_concetrate_value"							=> $rshemo->fields['na_concetrate'],
			  "start_na"									=> ($rshemo->fields['start_na']!="") ? "checked='checked'" : "",
			  "start_na_value"								=> $rshemo->fields['start_na'],
			  "uf"											=> ($rshemo->fields['uf']!="") ? "checked='checked'" : "",
			  "uf_value"									=> $rshemo->fields['uf'],
			  "asetat"										=> ($rshemo->fields['asetat']=="t") ? "checked='checked'" : "",
			  "bicarbonat"									=> ($rshemo->fields['bicarbonat']=="t") ? "checked='checked'" : "",
			  "condactivity"								=> ($rshemo->fields['condactivity']!="") ? "checked='checked'" : "",
			  "condactivity_value"							=> $rshemo->fields['condactivity'],
			  "temperature"									=> ($rshemo->fields['temperature']!="") ? "checked='checked'" : "",
			  "temperature_value"							=> $rshemo->fields['temperature'],
			  "dosis_sirkulasi"								=> ($rshemo->fields['dosis_sirkulasi']!="") ? "checked='checked'" : "",
			  "dosis_sirkulasi_value"						=> $rshemo->fields['dosis_sirkulasi'],
			  "dosis_maintenance"							=> ($rshemo->fields['dosis_maintenance']!="") ? "checked='checked'" : "",
			  "dosis_maintenance_value"						=> $rshemo->fields['dosis_maintenance'],
			  "dosis_maintenance_continue"					=> ($rshemo->fields['dosis_maintenance_continue']=="t") ? "checked='checked'" : "",
			  "tanpa_heparin"								=> ($rshemo->fields['tanpa_heparin']!="") ? "checked='checked'" : "",
			  "tanpa_heparin_value"							=> $rshemo->fields['tanpa_heparin'],
			  "dosis_awal"									=> ($rshemo->fields['dosis_awal']!="") ? "checked='checked'" : "",
			  "dosis_awal_value"							=> $rshemo->fields['dosis_awal'],
			  "intermitten"									=> ($rshemo->fields['intermitten']!="") ? "checked='checked'" : "",
			  "intermitten_value"							=> $rshemo->fields['intermitten'],
			  "program_bilas_nacl"							=> ($rshemo->fields['program_bilas_nacl']=="t") ? "checked='checked'" : "",
			  "apakah_pasien_kurus_false"					=> ($rshemo->fields['apakah_pasien_kurus']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_pasien_kurus_true"					=> ($rshemo->fields['apakah_pasien_kurus']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_ada_penurunan_bb_false"				=> ($rshemo->fields['apakah_ada_penurunan_bb']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_ada_penurunan_bb_true"				=> ($rshemo->fields['apakah_ada_penurunan_bb']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "terdapat_salah_satu_kondisi_false"			=> ($rshemo->fields['terdapat_salah_satu_kondisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "terdapat_salah_satu_kondisi_true"			=> ($rshemo->fields['terdapat_salah_satu_kondisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_malnutrisi_false"						=> ($rshemo->fields['apakah_malnutrisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_malnutrisi_true"						=> ($rshemo->fields['apakah_malnutrisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "beresiko_malnutrisi_false"					=> ($rshemo->fields['beresiko_malnutrisi']=="f") ? "checked='checked'" : "",
			  "beresiko_malnutrisi_true"					=> ($rshemo->fields['beresiko_malnutrisi']=="t") ? (($btnprint=="Print")?"YA":"checked='checked'") : (($btnprint=="Print")?"TIDAK":""),
			  
			  "tgl_bebas"									=> ($rshemo->fields['tgl_bebas'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas'],
			  "bln_bebas"									=> ($rshemo->fields['bln_bebas'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas'],
			  "thn_bebas"									=> ($rshemo->fields['thn_bebas'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas'],
			  "jam_bebas"									=> ($rshemo->fields['jam_bebas'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas'],

			  "dokter_pertama"								=> $cmbdokter,
			  "perawat_pertama"								=> $cmbperawat,

			  "tgl_bebas_kedua"								=> ($rshemo->fields['tgl_bebas2'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas2'],
			  "bln_bebas_kedua"								=> ($rshemo->fields['bln_bebas2'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas2'],
			  "thn_bebas_kedua"								=> ($rshemo->fields['thn_bebas2'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas2'],
			  "jam_bebas_kedua"								=> ($rshemo->fields['jam_bebas2'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas2'],

			  "dokter_kedua"								=> $cmbdokter2,
			  "perawat_kedua"								=> $cmbperawat2,

			  "jumlah_nacl"									=> ($rshemo->fields['jumlah_nacl'] == "") ? 0 : $rshemo->fields['jumlah_nacl'],
			  "jumlah_dext"									=> ($rshemo->fields['jumlah_dext'] == "") ? 0 : $rshemo->fields['jumlah_dext'],
			  "jumlah_makan_minum"							=> ($rshemo->fields['jumlah_makan_minum'] == "") ? 0 : $rshemo->fields['jumlah_makan_minum'],
			  "jumlah_lain"									=> ($rshemo->fields['jumlah_lain'] == "") ? 0 : $rshemo->fields['jumlah_lain'],
			  "total"										=> $rshemo->fields['total'],
			  "balance"										=> $rshemo->fields['balance'],
			  "catatan_tambahan"							=> $rshemo->fields['catatan_tambahan'],

			  "bb_kering"									=> $rshemo->fields['bb_kering'],
			  "bb_yg_lalu"									=> $rshemo->fields['bb_yg_lalu'],
			  "bb_pos_hd"									=> $rshemo->fields['bb_pos_hd'],
			  "diagnosa"									=> $rshemo->fields['diagnosa'],
			  "tdk_lanjut"									=> $rshemo->fields['tdk_lanjut'],

			  "tdk_keperawatan"								=> $rshemo->fields['tdk_keperawatan'],
			  "eval_keperawatan"							=> $rshemo->fields['eval_keperawatan'],
			  "dischart_planning"							=> $rshemo->fields['dischart_planning'],
			  "catatan_hd"									=> $rshemo->fields['catatan_hd'],
			  "catatan_medis"								=> $rshemo->fields['catatan_medis'],

			  "perawat_ketiga"								=> $cmbperawat3,
			  "nama_perawat_ketiga"							=> ($nama_perawat_ketiga == 'admin') ? "" : $nama_perawat_ketiga,
			  "monitor_gejala_sign"							=> ($rshemo->fields['monitor_gejala_sign']!="") ? "checked='checked'" : "",
			"from_where"									=> "hemo",
		));
        
        for($x=1;$x<13;$x++){
        	 $tpl->Assign("custom_chk[".$x."]",$custom_chk[$x] == "" ? "" : "checked");
        	 $tpl->Assign("custom_field[".$x."]",$custom_field[$x]);
        }

		$this->tpl = $tpl;			
	}/*}}}*/
    
    
	function sub_hemodialisa_catper_actnew($base)/*{{{*/
	{
	//	$base->db->debug =true;
    
    
        $jam        = $this->get_var('jam');
        $ob        = $this->get_var('ob');
        $tekvena        = $this->get_var('tekvena');
        $tmp        = $this->get_var('tmp');
        $uf        = $this->get_var('uf');
        $td        = $this->get_var('td');
        $nadi        = $this->get_var('nadi');
        $suhu        = $this->get_var('suhu');
        $heparin        = $this->get_var('heparin');
        $ptt        = $this->get_var('ptt');
        $penyulit        = $this->get_var('penyulit');
        
        $jmid = $this->get_var('jmid');
        $regpid = $this->get_var('regpid');		
        $ptid = $this->get_var('ptid');
        $pid = $this->get_var('pid');
        $hcpid = $this->get_var('hcpid');
        $btnprint = $this->get_var('btnprint');
        $pfisik     = $this->get_var('pfisik');
        $kumum     = $this->get_var('kumum');
        $jammulai     = $this->get_var('jamulai');
        $menitmulai     = $this->get_var('menitmulai');
            
        
		$record['pid'] = $this->get_var('pid');
		$record['regpid'] = $this->get_var('regpid');
		$record['jmid'] = $this->get_var('jmid');
		$record['ptid'] = $this->get_var('ptid');
		$record['keluhan'] = addslashes($this->get_var('keluhan'));
		$record['pemr_fisik'] = addslashes($this->get_var('pfisik'));
        $record['jvp'] = addslashes($this->get_var('jvp'));
        $record['jvp'] = addslashes($this->get_var('jvptext'));
        $record['pemr_fisik_other'] = addslashes($this->get_var('othertext'));

		$record['keadaan_umum'] = addslashes($this->get_var('kumum'));
        $record['keadaan_umum_other'] = addslashes($this->get_var('kumumothertext'));
		$record['respirasi'] = addslashes($this->get_var('respirasi'));
		$record['respirasi_frekw'] = addslashes($this->get_var('respirasifrekw'));
		$record['respirasi_sifat'] = addslashes($this->get_var('respirasisifat'));
		$record['nadi'] = addslashes($this->get_var('nadi'));
		$record['nadi_frekw'] = addslashes($this->get_var('nadifrekw'));
		$record['nadi_sifat'] = addslashes($this->get_var('nadisifat'));
		$record['pemr_organ'] = addslashes($this->get_var('perorgan'));
		$record['kesimpulan'] = addslashes($this->get_var('kesimpulan'));
		$record['dialisis_ke'] = addslashes($this->get_var('dialisis_ke'));
		$record['mesin'] = addslashes($this->get_var('mesin'));
		$record['startdate'] = $this->get_var('tglstart').' '.$jammulai.':'.$menitmulai.':00';
		$record['enddate'] = $this->get_var('tglend');
		$record['tipe_ginjal'] = addslashes($this->get_var('tipeginjal'));
		$record['lama'] = addslashes($this->get_var('lama'));
		$record['tmp'] = addslashes($this->get_var('tmp'));
		$record['uf'] = addslashes($this->get_var('uf'));
		$record['bbkering'] = addslashes($this->get_var('bbkering'));
		$record['tek_vena'] = addslashes($this->get_var('tekvena'));
		$record['dialisa'] = addslashes($this->get_var('dialisa'));
		$record['bikarbonat'] = addslashes($this->get_var('bikarbonattext'));
		$record['bikarbonat_pascahd'] = addslashes($this->get_var('bbpascahd'));
		$record['jenis_dialisa'] = addslashes($this->get_var('jenisdialisa'));
		$record['jenis_dialisa_lain'] = addslashes($this->get_var('jenisdialisalain'));
		$record['conductivity'] = addslashes($this->get_var('conductivity'));
		$record['penyulit_hd'] = addslashes($this->get_var('penyulithd'));
		$record['penyulit_hd_text'] = addslashes($this->get_var('penyulithdlain'));
		$record['goldar'] = addslashes($this->get_var('goldar'));
		$record['transfusi_darah'] =addslashes($this->get_var('transfusi'));
		$record['pengobatan_obatobatan'] = addslashes($this->get_var('pengobatan_obat'));
		$record['pengobatan_lain'] = addslashes($this->get_var('pengobatan_lain'));
		$record['pengobatan_lain2'] = addslashes($this->get_var('pengobatan_lain2'));
		$record['pengobatan_lain_isi'] = addslashes($this->get_var('pengobatan_lain_isi'));
		$record['pengobatan_lain2_isi'] = addslashes($this->get_var('pengobatan_lain2_isi'));

		$record['terapi_nacl9'] = addslashes($this->get_var('terapi_nacl9'));
		$record['terapi_nacl3'] = addslashes($this->get_var('terapi_nacl3'));
		$record['terapi_glukosa'] = addslashes($this->get_var('terapi_glukosa'));
		$record['terapi_lainnya'] = addslashes($this->get_var('terapi_lainnya'));
		$record['terapi_lainnya_isi'] = addslashes($this->get_var('terapi_lainnya_isi'));

		$record['pasca_keluhan'] = addslashes($this->get_var('pasca_keluhan'));
		$record['pasca_pemrfisik'] = addslashes($this->get_var('pasca_pemrfisik'));
		$record['pasca_kesimpulan'] = addslashes($this->get_var('pasca_kesimpulan'));
		$record['catatan_hd'] = addslashes($this->get_var('catatan'));

		$record['vol_priming'] = addslashes($this->get_var('volpriming'));
		$record['cairan_masuk'] = addslashes($this->get_var('cairanmasuk'));
		$record['sisa_priming'] = addslashes($this->get_var('sisapriming'));
		$record['cairan_drips'] = addslashes($this->get_var('cairandrips'));
		$record['darah'] = addslashes($this->get_var('darah'));
		$record['washout'] = addslashes($this->get_var('washout'));
		$record['subst_karbonat'] = addslashes($this->get_var('substkarbonat'));
		$record['dosis_karbonat'] = addslashes($this->get_var('dosiskarbonat'));


		$record['modify_time'] = date('Y-m-d H:i:s');
        


//

		$heprarinisasi['dosis_awal'] = $this->get_var('dosisawalintermiten');
		$heprarinisasi['jam1'] = $this->get_var('jam1');
		$heprarinisasi['jam2'] = $this->get_var('jam2');
		$heprarinisasi['jam3'] = $this->get_var('jam3');
		$heprarinisasi['jam4'] = $this->get_var('jam4');
		$heprarinisasi['jam5'] = $this->get_var('jam5');
		$heprarinisasi['jam6'] = $this->get_var('jam6');
		$heprarinisasi['jamlain'] = $this->get_var('jamlain');
		$heprarinisasi['jamke'] = $this->get_var('jamkelain');
		$heprarinisasi['kontinu'] = $this->get_var('kontinu');
		$heprarinisasi['dosis_awal_kontinu'] = $this->get_var('dosis_awal_kontinu');
		$heprarinisasi['dosis_awal_kontinu2'] = $this->get_var('dosis_awal_kontinu2');
		$heprarinisasi['regional'] = $this->get_var('regional');
		$heprarinisasi['heparin'] = $this->get_var('heparin');
		$heprarinisasi['protamin'] = $this->get_var('protamin');
		$heprarinisasi['free_heparin'] = $this->get_var('free_heparin');
		$heprarinisasi['blood_access'] = $this->get_var('blood_access');


		$heprarinisasi['prahd_bb'] = $this->get_var('prahd_bb');
		$heprarinisasi['pascahd_bb'] = $this->get_var('pascahd_bb');
        
		$heprarinisasi['prahd_tekdarah'] = $this->get_var('prahd_tekdarah');
		$heprarinisasi['pascahd_tek_darah'] = $this->get_var('pascahd_tek_darah');

		$heprarinisasi['prahd_hb'] = $this->get_var('prahd_hb');
		$heprarinisasi['pascahd_hb'] = $this->get_var('pascahd_hb');

		$heprarinisasi['prahd_lekosit'] = $this->get_var('prahd_lekosit');
		$heprarinisasi['pascahd_lekosit'] = $this->get_var('pascahd_lekosit');

		$heprarinisasi['prahd_urea'] = $this->get_var('prahd_urea');
		$heprarinisasi['pascahd_urea'] = $this->get_var('pascahd_urea');

		$heprarinisasi['prahd_kreatinin'] = $this->get_var('prahd_kreatinin');
		$heprarinisasi['pascahd_kreatinin'] = $this->get_var('pascahd_kreatinin');

		$heprarinisasi['prahd_na'] = $this->get_var('prahd_na');
		$heprarinisasi['pascahd_na'] = $this->get_var('pascahd_na');

		$heprarinisasi['prahd_k'] = $this->get_var('prahd_k');
		$heprarinisasi['pascahd_k'] = $this->get_var('pascahd_k');

		$heprarinisasi['modify_time'] = date('Y-m-d H:i:s');

//	$base->db->BeginTrans();


		if($hcpid=='')
		{			

			$sql = "SELECT * FROM hemodialisa_catpraw WHERE 2=1";
			$rs = $base->dbquery($sql);		
			$sqli[]= $base->db->getInsertSQL($rs,$record);

// buat heprainisiasi

            $hcpid  = $base->dbGetOne("SELECT  last_value FROM  hemodialisa_catpraw_hcpid_seq;")+1;
    		$heprarinisasi['hcpid'] = $hcpid;
    		$pengawasan['hcpid'] = $hcpid;

			$sql2 = "SELECT * FROM hemodialisa_heprarinisasi WHERE 2=1";
			$rs2 = $base->dbquery($sql2);		
			$sqli[] = $base->db->getInsertSQL($rs2,$heprarinisasi);



if($this->get_var('jam')){
		foreach ($jam as $k=>$v) 
		{	
    		$pengawasan['jam'] = $jam[$k];
    		$pengawasan['ob'] = $ob[$k];
    		$pengawasan['tek_vena'] = $tekvena[$k];
    		$pengawasan['tmp'] = $tmp[$k];
    		$pengawasan['uf'] = $uf[$k];
    		$pengawasan['td'] = $td[$k];
    		$pengawasan['nadi'] = $nadi[$k];
    		$pengawasan['suhu'] = $suhu[$k];
    		$pengawasan['heparin'] = $heparin[$k];
    		$pengawasan['ptt'] = $ptt[$k];
    		$pengawasan['penyulit_tindakan'] = $penyulit[$k];

		}


			$sql3 = "SELECT * FROM hemodialisa_pengawasan WHERE 2=1";
			$rs3 = $base->dbquery($sql3);		
			$sqli[] = $base->db->getInsertSQL($rs3,$pengawasan);
}
		}
		else
		{			
		  
			$sql = "SELECT * FROM hemodialisa_catpraw WHERE hcpid = ".$hcpid;
			$rs = $base->dbquery($sql);		
			$sqli[] = $base->db->getUpdateSQL($rs,$record);


        $hhcpid         = $this->get_var('hhepid');
            if($hhcpid){
        			$sql2 = "SELECT * FROM hemodialisa_heprarinisasi WHERE hcpid = ".$hcpid;
        			$rs2 = $base->dbquery($sql2);		
        			$sqli[] = $base->db->getUpdateSQL($rs2,$heprarinisasi);
            }
            

        			$sqlhapus = "DELETE FROM hemodialisa_pengawasan WHERE hcpid = ".$hcpid;
        			$rshapus = $base->dbquery($sqlhapus);		


 if($this->get_var('jam')){
           		foreach ($jam as $k=>$v) 
            		{	
		   
                		$pengawasan['jam'] = addslashes($jam[$k]);
                		$pengawasan['ob'] = $ob[$k];
                		$pengawasan['tek_vena'] = $tekvena[$k];
                		$pengawasan['tmp'] = $tmp[$k];
                		$pengawasan['uf'] = $uf[$k];
                		$pengawasan['td'] = $td[$k];
                		$pengawasan['nadi'] = $nadi[$k];
                		$pengawasan['suhu'] = $suhu[$k];
                		$pengawasan['heparin'] = $heparin[$k];
                		$pengawasan['ptt'] = $ptt[$k];
                		$pengawasan['penyulit_tindakan'] = $penyulit[$k];
                		$pengawasan['hcpid'] = $this->get_var('hcpid');
            
        			$sql3 = "SELECT * FROM hemodialisa_pengawasan WHERE hcpid = ".$hcpid;
        			$rs3 = $base->dbquery($sql3);		
        			$sqli[] = $base->db->getInsertSQL($rs3,$pengawasan);
                }
           }
		}

		$ok = $base->array_trans_execute($sqli,false);
		die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=Print');</script>");
             


	}/*}}}*/

	# adam
	function sub_hemodialisa_actnew($base)/*{{{*/
	{    
        $hemoid       		= $this->get_var('hemoid');

        $pre_hd_jam       	= $this->get_var('pre_hd_jam');
        $pre_hd_menit     	= $this->get_var('pre_hd_menit');
        $pre_hd_qb        	= $this->get_var('pre_hd_qb');
        $pre_hd_uf   		= $this->get_var('pre_hd_uf');
        $pre_hd_td       	= $this->get_var('pre_hd_td');
        $pre_hd_hr        	= $this->get_var('pre_hd_hr');
        $pre_hd_rr        	= $this->get_var('pre_hd_rr');
        $pre_hd_suhu      	= $this->get_var('pre_hd_suhu');
        $pre_hd_nacl      	= $this->get_var('pre_hd_nacl');
        $pre_hd_dext   		= $this->get_var('pre_hd_dext');
        $pre_hd_makan      	= $this->get_var('pre_hd_makan');
        $pre_hd_lain  		= $this->get_var('pre_hd_lain');
        $pre_hd_uf_goal  	= $this->get_var('pre_hd_uf_goal');
        $pre_hd_keterangan 	= $this->get_var('pre_hd_keterangan');
        $pre_hd_nama  		= $this->get_var('pre_hd_nama');

        $intra_hd_jam       = $this->get_var('intra_hd_jam');
        $intra_hd_menit     = $this->get_var('intra_hd_menit');
        $intra_hd_qb        = $this->get_var('intra_hd_qb');
        $intra_hd_uf   		= $this->get_var('intra_hd_uf');
        $intra_hd_td       	= $this->get_var('intra_hd_td');
        $intra_hd_hr        = $this->get_var('intra_hd_hr');
        $intra_hd_rr        = $this->get_var('intra_hd_rr');
        $intra_hd_suhu      = $this->get_var('intra_hd_suhu');
        $intra_hd_nacl      = $this->get_var('intra_hd_nacl');
        $intra_hd_dext   	= $this->get_var('intra_hd_dext');
        $intra_hd_makan     = $this->get_var('intra_hd_makan');
        $intra_hd_lain  	= $this->get_var('intra_hd_lain');
        $intra_hd_uf_goal  	= $this->get_var('intra_hd_uf_goal');
        $intra_hd_keterangan= $this->get_var('intra_hd_keterangan');
        $intra_hd_nama  	= $this->get_var('intra_hd_nama');

        $post_hd_jam       	= $this->get_var('post_hd_jam');
        $post_hd_menit     	= $this->get_var('post_hd_menit');
        $post_hd_qb        	= $this->get_var('post_hd_qb');
        $post_hd_uf   		= $this->get_var('post_hd_uf');
        $post_hd_td       	= $this->get_var('post_hd_td');
        $post_hd_hr        	= $this->get_var('post_hd_hr');
        $post_hd_rr        	= $this->get_var('post_hd_rr');
        $post_hd_suhu      	= $this->get_var('post_hd_suhu');
        $post_hd_nacl      	= $this->get_var('post_hd_nacl');
        $post_hd_dext   	= $this->get_var('post_hd_dext');
        $post_hd_makan      = $this->get_var('post_hd_makan');
        $post_hd_lain  		= $this->get_var('post_hd_lain');
        $post_hd_uf_goal  	= $this->get_var('post_hd_uf_goal');
        $post_hd_keterangan = $this->get_var('post_hd_keterangan');
        $post_hd_nama  		= $this->get_var('post_hd_nama');
        
        $jmid 		= $this->get_var('jmid');
        $regpid 	= $this->get_var('regpid');		
        $ptid 		= $this->get_var('ptid');
        $pid 		= $this->get_var('pid');
        $hcpid 		= $this->get_var('hcpid');
        $btnprint 	= $this->get_var('btnprint');

        $tgl_bebas 	= $this->get_var('tgl_bebas');
        $bln_bebas 	= $this->get_var('bln_bebas');
        $thn_bebas 	= $this->get_var('thn_bebas');
        $jam_bebas 	= $this->get_var('jam_bebas');

        $tgl_bebas2 = $this->get_var('tgl_bebas2');
        $bln_bebas2 = $this->get_var('bln_bebas2');
        $thn_bebas2 = $this->get_var('thn_bebas2');
        $jam_bebas2 = $this->get_var('jam_bebas2');
        
		$record['ptid'] = $this->get_var('ptid');
		$record['jmid'] = $this->get_var('jmid');
		$record['regpid'] = $this->get_var('regpid');
		$record['pid'] = $this->get_var('pid');
		$record['tgl_hemo'] = $this->get_var('tgl_tdk');
		$record['jam_hemo'] = $this->get_var('jam_tdk');

        $record['riwayat_alergi_obat'] = ($this->get_var('riwayat_alergi_obat') == '') ? 'f' : $this->get_var('riwayat_alergi_obat');
        $record['riwayat_alergi_obat_value'] = $this->get_var('riwayat_alergi_obat_value');
        $record['nyeri'] = ($this->get_var('nyeri') == '') ? 'f' : $this->get_var('nyeri');
		$record['nyeri_wong_baker'] = addslashes($this->get_var('nyeri_wong_baker'));
        $record['resiko_jatuh_getup_go'] = ($this->get_var('resiko_jatuh_getup_go') == '') ? 'f' : $this->get_var('resiko_jatuh_getup_go');
		$record['get_up1'] = ($this->get_var('get_up1') == '') ? 'f' : $this->get_var('get_up1');
		$record['get_up2'] = ($this->get_var('get_up2') == '') ? 'f' : $this->get_var('get_up2');
		$record['resiko_jatuh_resiko'] = $this->get_var('resiko_jatuh_value');
		$record['bb'] = addslashes($this->get_var('bb'));
		$record['tb'] = addslashes($this->get_var('tb'));
		$record['td'] = addslashes($this->get_var('td'));
		$record['nadi'] = addslashes($this->get_var('nadi'));
		$record['suhu'] = addslashes($this->get_var('suhu'));
		$record['rr'] = addslashes($this->get_var('rr'));
		$record['gcs_e'] = addslashes($this->get_var('gcs_e'));
		$record['gcs_m'] = addslashes($this->get_var('gcs_m'));
		$record['gcs_v'] = $this->get_var('gcs_v');

		$record['info_dari'] = $this->get_var('info_dari');
		$record['info_dari_nama'] = addslashes($this->get_var('info_dari_nama'));
		$record['info_dari_hubungan'] = addslashes($this->get_var('info_dari_hubungan'));
		$record['keluhan_utama'] = addslashes($this->get_var('keluhan_utama'));
		$record['riwayat_penyakit'] = addslashes($this->get_var('riwayat_penyakit'));
		$record['obat_dikonsumsi'] = addslashes($this->get_var('obat_dikonsumsi'));
		$record['psikologi'] = addslashes($this->get_var('psikologi'));
		$record['status_pernikahan'] = addslashes($this->get_var('status_pernikahan'));
		$record['hubungan_keluarga'] = addslashes($this->get_var('hubungan_keluarga'));
		$record['tempat_tinggal'] = ($this->get_var('tempat_tinggal') == 'lain') ? $this->get_var('tempat_tinggal_value') : $this->get_var('tempat_tinggal');
		$record['pekerjaan'] = addslashes($this->get_var('pekerjaan'));
		$record['hasil_penunjang'] = addslashes($this->get_var('hasil_penunjang'));
		$record['keadaan_umum'] = ($this->get_var('keadaan_umum') == 'lain') ? $this->get_var('keadaan_umum_value') : $this->get_var('keadaan_umum');
		$record['pemeriksaan'] = addslashes($this->get_var('pemeriksaan'));
		$record['akses_vaskular'] = addslashes($this->get_var('akses_vaskular'));
		$record['hd_katetter'] = ($this->get_var('hd_katetter') == 'lain') ? $this->get_var('hd_katetter_value') : $this->get_var('hd_katetter');
		$record['kelebihan_volume_cairan'] =($this->get_var('kelebihan_volume_cairan') == '') ? 'f' : $this->get_var('kelebihan_volume_cairan');
		$record['gangguan_keseimbangan_elektrolit'] = ($this->get_var('gangguan_keseimbangan_elektrolit') == '') ? 'f' : $this->get_var('gangguan_keseimbangan_elektrolit');
		$record['gangguan_pertukaran_gas'] = ($this->get_var('gangguan_pertukaran_gas') == '') ? 'f' : $this->get_var('gangguan_pertukaran_gas');
		$record['pola_nafas_tidak_efektif'] = ($this->get_var('pola_nafas_tidak_efektif') == '') ? 'f' : $this->get_var('pola_nafas_tidak_efektif');
		$record['penurunan_curah_jantung'] = ($this->get_var('penurunan_curah_jantung') == '') ? 'f' : $this->get_var('penurunan_curah_jantung');
		$record['tidak_patuh_diet'] = ($this->get_var('tidak_patuh_diet') == '') ? 'f' : $this->get_var('tidak_patuh_diet');

		$record['nutrisi_kurang'] = ($this->get_var('nutrisi_kurang') == '') ? 'f' : $this->get_var('nutrisi_kurang');
		$record['monitor_bb'] = ($this->get_var('monitor_bb') == '') ? 'f' : $this->get_var('monitor_bb');
		$record['monitor_intake_output'] = ($this->get_var('monitor_intake_output') == '') ? 'f' : $this->get_var('monitor_intake_output');
		$record['atur_posisi_pasien'] = ($this->get_var('atur_posisi_pasien') == '') ? 'f' : $this->get_var('atur_posisi_pasien');
		$record['monitor_vital_sign'] = ($this->get_var('monitor_vital_sign') == '') ? 'f' : $this->get_var('monitor_vital_sign');

		$record['o2'] = addslashes($this->get_var('o2_value'));
		$record['beri_cairan_sesuai_indikasi'] = ($this->get_var('beri_cairan_sesuai_indikasi') == '') ? 'f' : $this->get_var('beri_cairan_sesuai_indikasi');
		$record['hentikan_hd'] = ($this->get_var('hentikan_hd') == '') ? 'f' : $this->get_var('hentikan_hd');
		$record['kaji_kemampuan_pasien'] = ($this->get_var('kaji_kemampuan_pasien') == '') ? 'f' : $this->get_var('kaji_kemampuan_pasien');

		$record['penkes'] = $this->get_var('penkes_value');
		$record['instruksi_inisiasi'] = ($this->get_var('instruksi_inisiasi') == '') ? 'f' : $this->get_var('instruksi_inisiasi');
		$record['instruksi_akut'] = ($this->get_var('instruksi_akut') == '') ? 'f' : $this->get_var('instruksi_akut');
		$record['instruksi_rutin'] = ($this->get_var('instruksi_rutin') == '') ? 'f' : $this->get_var('instruksi_rutin');
		$record['instruksi_pre_op'] = ($this->get_var('instruksi_pre_op') == '') ? 'f' : $this->get_var('instruksi_pre_op');
		$record['instruksi_sled'] = $this->get_var('instruksi_sled_value');
		$record['instruksi_td'] = $this->get_var('instruksi_td_value');

		$record['qb'] = $this->get_var('qb_value');
		$record['qd'] = $this->get_var('qd_value');
		$record['uf_goal'] = $this->get_var('uf_goal_value');
		$record['na_concetrate'] = $this->get_var('na_concetrate_value');
		$record['start_na'] = $this->get_var('start_na_value');
		$record['uf'] = $this->get_var('uf_value');
		$record['asetat'] = ($this->get_var('asetat') == '') ? 'f' : $this->get_var('asetat');
		$record['bicarbonat'] = ($this->get_var('bicarbonat') == '') ? 'f' : $this->get_var('bicarbonat');
		$record['condactivity'] = $this->get_var('condactivity_value');
		$record['temperature'] = $this->get_var('temperature_value');
		$record['dosis_sirkulasi'] = $this->get_var('dosis_sirkulasi_value');
		$record['dosis_maintenance'] = $this->get_var('dosis_maintenance');
		$record['dosis_maintenance_continue'] = ($this->get_var('dosis_maintenance_continue') == '') ? 'f' : $this->get_var('dosis_maintenance_continue');
		$record['tanpa_heparin'] = $this->get_var('tanpa_heparin_value');
		$record['dosis_awal'] = $this->get_var('dosis_awal_kontinu');
		$record['intermitten'] = $this->get_var('intermitten_value');
		$record['program_bilas_nacl'] = ($this->get_var('program_bilas_nacl') == '') ? 'f' : $this->get_var('program_bilas_nacl');
		$record['apakah_pasien_kurus'] = ($this->get_var('apakah_pasien_kurus') == '') ? 'f' : $this->get_var('apakah_pasien_kurus');
		$record['apakah_ada_penurunan_bb'] = ($this->get_var('apakah_ada_penurunan_bb') == '') ? 'f' : $this->get_var('apakah_ada_penurunan_bb');
		$record['terdapat_salah_satu_kondisi'] = ($this->get_var('terdapat_salah_satu_kondisi') == '') ? 'f' : $this->get_var('terdapat_salah_satu_kondisi');
		$record['apakah_malnutrisi'] = ($this->get_var('apakah_malnutrisi') == '') ? 'f' : $this->get_var('apakah_malnutrisi');
		$record['beresiko_malnutrisi'] = ($this->get_var('beresiko_malnutrisi') == '') ? 'f' : $this->get_var('beresiko_malnutrisi');
		$record['doctor_pertama_id'] = ($this->get_var('doctor_pertama_id') == '0') ? NULL : $this->get_var('doctor_pertama_id');
		$record['perawat_pertama_id'] = ($this->get_var('perawat_pertama_id') == '0') ? NULL : $this->get_var('perawat_pertama_id');
		$record['jumlah_nacl'] = $this->get_var('jumlah_nacl');
		$record['jumlah_dext'] = $this->get_var('jumlah_dext');
		$record['jumlah_makan_minum'] = $this->get_var('jumlah_makan_minum');
		$record['jumlah_lain'] = $this->get_var('jumlah_lain');
		$record['total'] = $this->get_var('total');
		$record['balance'] = $this->get_var('balance');
		$record['catatan_tambahan'] = $this->get_var('catatan_tambahan');
		$record['doctor_kedua_id'] = ($this->get_var('doctor_kedua_id') == '0') ? NULL : $this->get_var('doctor_kedua_id');
		$record['perawat_kedua_id'] = ($this->get_var('perawat_kedua_id') == '0') ? NULL : $this->get_var('perawat_kedua_id');
		$record['tgl_bebas'] = $this->get_var('tgl_bebas');
		$record['bln_bebas'] = $this->get_var('bln_bebas');
		$record['thn_bebas'] = $this->get_var('thn_bebas');
		$record['jam_bebas'] = $this->get_var('jam_bebas');
		$record['tgl_bebas2'] = $this->get_var('tgl_bebas2');
		$record['bln_bebas2'] = $this->get_var('bln_bebas2');
		$record['thn_bebas2'] = $this->get_var('thn_bebas2');
		$record['jam_bebas2'] = $this->get_var('jam_bebas2');
        
        $record['bb_kering'] = addslashes($this->get_var('bb_kering'));
		$record['bb_yg_lalu'] = addslashes($this->get_var('bb_yg_lalu'));
		$record['bb_pos_hd'] = addslashes($this->get_var('bb_pos_hd'));
		$record['diagnosa'] = $this->get_var('diagnosa');
		$record['tdk_lanjut'] = $this->get_var('tdk_lanjut');

		$record['custom_chk'] = serialize($this->get_var('custom_chk'));
		$record['custom_field'] = serialize($this->get_var('custom_field'));

		$record['tdk_keperawatan'] = $this->get_var('tdk_keperawatan');
		$record['eval_keperawatan'] = $this->get_var('eval_keperawatan');
		$record['dischart_planning'] = $this->get_var('dischart_planning');
		$record['catatan_hd'] = $this->get_var('catatan_hd');
		$record['catatan_medis'] = $this->get_var('catatan_medis');

		$record['perawat_ketiga_id'] = $this->get_var('perawat_ketiga_id');
		//$record['monitor_gejala_sign'] = $this->get_var('monitor_gejala_sign');
		$record['monitor_gejala_sign'] = $this->get_var('monitor_gejala_sign') == "" ? "f" : "t";

		if($hemoid=='')
		{			
			$sql = "SELECT * FROM hemodialisa_new WHERE 2=1";
			$rs = $base->dbquery($sql);		
			$sqli[]= $base->db->getInsertSQL($rs,$record);

			$hemoid  = $base->dbGetOne("SELECT last_value FROM hemodialisa_new_hemoid_seq");

			if($hemoid > 1){
				$hemoid += 1;
			}

			if($this->get_var('pre_hd_jam')){
				foreach ($pre_hd_jam as $k=>$v) 
				{	
		    		$pre_hd['hemoid'] 				= $hemoid;
		    		$pre_hd['jam'] 					= $pre_hd_jam[$k].':'.$pre_hd_menit[$k];
		    		$pre_hd['qb'] 					= $pre_hd_qb[$k];
		    		$pre_hd['uf_rate'] 				= $pre_hd_uf[$k];
		    		$pre_hd['td'] 					= $pre_hd_td[$k];
		    		$pre_hd['hr'] 					= $pre_hd_hr[$k];
		    		$pre_hd['rr'] 					= $pre_hd_rr[$k];
		    		$pre_hd['suhu'] 				= $pre_hd_suhu[$k];
		    		$pre_hd['nacl'] 				= $pre_hd_nacl[$k];
		    		$pre_hd['dext']					= $pre_hd_dext[$k];
		    		$pre_hd['makan_minum'] 			= $pre_hd_makan[$k];
		    		$pre_hd['lain_lain'] 			= $pre_hd_lain[$k];
		    		$pre_hd['uf_goal'] 				= $pre_hd_uf_goal[$k];
		    		$pre_hd['keterangan_lain'] 		= $pre_hd_keterangan[$k];
		    		$pre_hd['nama_ttd'] 			= $pre_hd_nama[$k];
				}

				$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE 2=1";
				$rs_pre_hd = $base->dbquery($sql_pre_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_pre_hd,$pre_hd);
			}

			if($this->get_var('intra_hd_jam')){
				foreach ($intra_hd_jam as $k=>$v) 
				{	
		    		$intra_hd['hemoid'] 			= $hemoid;
		    		$intra_hd['jam'] 				= $intra_hd_jam[$k].':'.$intra_hd_menit[$k];
		    		$intra_hd['qb'] 				= $intra_hd_qb[$k];
		    		$intra_hd['uf_rate'] 			= $intra_hd_uf[$k];
		    		$intra_hd['td'] 				= $intra_hd_td[$k];
		    		$intra_hd['hr'] 				= $intra_hd_hr[$k];
		    		$intra_hd['rr'] 				= $intra_hd_rr[$k];
		    		$intra_hd['suhu'] 				= $intra_hd_suhu[$k];
		    		$intra_hd['nacl'] 				= $intra_hd_nacl[$k];
		    		$intra_hd['dext']				= $intra_hd_dext[$k];
		    		$intra_hd['makan_minum'] 		= $intra_hd_makan[$k];
		    		$intra_hd['lain_lain'] 			= $intra_hd_lain[$k];
		    		$intra_hd['uf_goal'] 			= $intra_hd_uf_goal[$k];
		    		$intra_hd['keterangan_lain'] 	= $intra_hd_keterangan[$k];
		    		$intra_hd['nama_ttd'] 			= $intra_hd_nama[$k];
				}

				$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE 2=1";
				$rs_intra_hd = $base->dbquery($sql_intra_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_intra_hd,$intra_hd);
			}

			if($this->get_var('post_hd_jam')){
				foreach ($post_hd_jam as $k=>$v) 
				{	
		    		$post_hd['hemoid'] 				= $hemoid;
		    		$post_hd['jam'] 				= $post_hd_jam[$k].':'.$post_hd_menit[$k];
		    		$post_hd['qb'] 					= $post_hd_qb[$k];
		    		$post_hd['uf_rate'] 			= $post_hd_uf[$k];
		    		$post_hd['td'] 					= $post_hd_td[$k];
		    		$post_hd['hr'] 					= $post_hd_hr[$k];
		    		$post_hd['rr'] 					= $post_hd_rr[$k];
		    		$post_hd['suhu'] 				= $post_hd_suhu[$k];
		    		$post_hd['nacl'] 				= $post_hd_nacl[$k];
		    		$post_hd['dext']				= $post_hd_dext[$k];
		    		$post_hd['makan_minum'] 		= $post_hd_makan[$k];
		    		$post_hd['lain_lain'] 			= $post_hd_lain[$k];
		    		$post_hd['uf_goal'] 			= $post_hd_uf_goal[$k];
		    		$post_hd['keterangan_lain'] 	= $post_hd_keterangan[$k];
		    		$post_hd['nama_ttd'] 			= $post_hd_nama[$k];
				}

				$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE 2=1";
				$rs_post_hd = $base->dbquery($sql_post_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_post_hd,$post_hd);
			}
		}
		else
		{			
		  
			$sql = "SELECT * FROM hemodialisa_new WHERE hemoid = ".$hemoid;
			$rs = $base->dbquery($sql);		
			$sqli[] = $base->db->getUpdateSQL($rs,$record);
            
			$sqlhapus1 = "DELETE FROM hemodialisa_pre_hd WHERE hemoid = ".$hemoid;
			$rshapus1 = $base->dbquery($sqlhapus1);	

			$sqlhapus2 = "DELETE FROM hemodialisa_intra_hd WHERE hemoid = ".$hemoid;
			$rshapus2 = $base->dbquery($sqlhapus2);	

			$sqlhapus3 = "DELETE FROM hemodialisa_post_hd WHERE hemoid = ".$hemoid;
			$rshapus3 = $base->dbquery($sqlhapus3);		

            if($this->get_var('pre_hd_jam')){
				foreach ($pre_hd_jam as $k=>$v) 
				{	
		    		$pre_hd['hemoid'] 				= $hemoid;
		    		$pre_hd['jam'] 					= $pre_hd_jam[$k].':'.$pre_hd_menit[$k];
		    		$pre_hd['qb'] 					= $pre_hd_qb[$k];
		    		$pre_hd['uf_rate'] 				= $pre_hd_uf[$k];
		    		$pre_hd['td'] 					= $pre_hd_td[$k];
		    		$pre_hd['hr'] 					= $pre_hd_hr[$k];
		    		$pre_hd['rr'] 					= $pre_hd_rr[$k];
		    		$pre_hd['suhu'] 				= $pre_hd_suhu[$k];
		    		$pre_hd['nacl'] 				= $pre_hd_nacl[$k];
		    		$pre_hd['dext']					= $pre_hd_dext[$k];
		    		$pre_hd['makan_minum'] 			= $pre_hd_makan[$k];
		    		$pre_hd['lain_lain'] 			= $pre_hd_lain[$k];
		    		$pre_hd['uf_goal'] 				= $pre_hd_uf_goal[$k];
		    		$pre_hd['keterangan_lain'] 		= $pre_hd_keterangan[$k];
		    		$pre_hd['nama_ttd'] 			= $pre_hd_nama[$k];

		    		$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE hemoid = ".$hemoid;
					$rs_pre_hd = $base->dbquery($sql_pre_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_pre_hd,$pre_hd);
				}
			}

			if($this->get_var('intra_hd_jam')){
				foreach ($intra_hd_jam as $k=>$v) 
				{	
		    		$intra_hd['hemoid'] 			= $hemoid;
		    		$intra_hd['jam'] 				= $intra_hd_jam[$k].':'.$intra_hd_menit[$k];
		    		$intra_hd['qb'] 				= $intra_hd_qb[$k];
		    		$intra_hd['uf_rate'] 			= $intra_hd_uf[$k];
		    		$intra_hd['td'] 				= $intra_hd_td[$k];
		    		$intra_hd['hr'] 				= $intra_hd_hr[$k];
		    		$intra_hd['rr'] 				= $intra_hd_rr[$k];
		    		$intra_hd['suhu'] 				= $intra_hd_suhu[$k];
		    		$intra_hd['nacl'] 				= $intra_hd_nacl[$k];
		    		$intra_hd['dext']				= $intra_hd_dext[$k];
		    		$intra_hd['makan_minum'] 		= $intra_hd_makan[$k];
		    		$intra_hd['lain_lain'] 			= $intra_hd_lain[$k];
		    		$intra_hd['uf_goal'] 			= $intra_hd_uf_goal[$k];
		    		$intra_hd['keterangan_lain'] 	= $intra_hd_keterangan[$k];
		    		$intra_hd['nama_ttd'] 			= $intra_hd_nama[$k];

		    		$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE hemoid = ".$hemoid;
					$rs_intra_hd = $base->dbquery($sql_intra_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_intra_hd,$intra_hd);
				}
			}

			if($this->get_var('post_hd_jam')){
				foreach ($post_hd_jam as $k=>$v) 
				{	
		    		$post_hd['hemoid'] 				= $hemoid;
		    		$post_hd['jam'] 				= $post_hd_jam[$k].':'.$post_hd_menit[$k];
		    		$post_hd['qb'] 					= $post_hd_qb[$k];
		    		$post_hd['uf_rate'] 			= $post_hd_uf[$k];
		    		$post_hd['td'] 					= $post_hd_td[$k];
		    		$post_hd['hr'] 					= $post_hd_hr[$k];
		    		$post_hd['rr'] 					= $post_hd_rr[$k];
		    		$post_hd['suhu'] 				= $post_hd_suhu[$k];
		    		$post_hd['nacl'] 				= $post_hd_nacl[$k];
		    		$post_hd['dext']				= $post_hd_dext[$k];
		    		$post_hd['makan_minum'] 		= $post_hd_makan[$k];
		    		$post_hd['lain_lain'] 			= $post_hd_lain[$k];
		    		$post_hd['uf_goal'] 			= $post_hd_uf_goal[$k];
		    		$post_hd['keterangan_lain'] 	= $post_hd_keterangan[$k];
		    		$post_hd['nama_ttd'] 			= $post_hd_nama[$k];

		    		$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE hemoid = ".$hemoid;
					$rs_post_hd = $base->dbquery($sql_post_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_post_hd,$post_hd);
				}
			}
		}

		$ok = $base->array_trans_execute($sqli,false);
		#die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=Print');</script>");
                //die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		if($this->get_var('from') == 'hemo'){
			//echo "hemo";
			die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=Print');</script>");
		}
        elseif($this->get_var('from') == 'pasien'){
        	//echo "pasien";
			die("<script>window.location.replace('?mod=ranap_pengkajian_hemodialisa&cmd=pengkajian_rawat_inap_hemodialisa&pid=".$pid."&regpid=".$regpid."');</script>");
		}  
	}/*}}}*/
    	
	function sub_lembar_skrinning_gizi ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('hemodialisa_lembar_skrinning_gizi.html');

		$is_print = $this->get_var('is_print');
		if ($is_print == 'yes')
			$tpl = $base->_get_tpl('hemodialisa_lembar_skrinning_gizi_prn.html');

		$dp = New DateParse;
		$pid = @intval($this->get_var('pid'));
		$regpid = @intval($this->get_var('regpid'));
		$jmid = @intval($this->get_var('jmid'));
		$ptid = @intval($this->get_var('ptid'));
		$mod = $this->get_var('mod');
		$is_print = $this->get_var('is_print');

		$hemoid = @intval($base->dbGetOne("SELECT hemoid FROM hemodialisa_new WHERE ptid = $ptid AND jmid = $jmid AND regpid = $regpid AND pid = $pid"));
		if ($hemoid == 0)
			$addSQL = "a.regpid = ".$regpid;
		else
			$addSQL = "a.hemoid = ".$hemoid;

		$sql = "SELECT *, AGE(c.date_birth) AS umur, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS jk
				FROM hemodialisa_skrinning_gizi a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
				WHERE ".$addSQL;
		$rs = $base->dbQuery($sql);

		$data_rec = unserialize($rs->fields['data']);
        $data = $data_rec['hemo_skrinning_gizi'];

        $umur = str_replace('mons', 'Bulan', $rs->fields['umur']);
    	$umur = str_replace('years', 'Tahun', $umur);
    	$umur = str_replace('days', 'Hari', $umur);
    	$umur = str_replace('mon', 'Bulan', $umur);
    	$umur = str_replace('year', 'Tahun', $umur);
    	$umur = str_replace('day', 'Hari', $umur);

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('LEMBAR SKRINNING GIZI (METODE SGA)'),
			'SUBTITLE'			=> $base->getLang('Diisi Oleh Ahli Gizi'),
			'VNAMA'				=> $rs->fields['name_real'].', '.$rs->fields['title'],
			'VRUANG'			=> $rs->fields['room_prefix'],
			'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
			'VCLASS'			=> $rs->fields['class_name'],
			'VTGL_LHR'			=> $dp->dbtstamp2stringina($rs->fields['date_birth']),
			'VUMUR'				=> $umur,
			'VTGL_MSK'			=> $dp->dbtstamp2stringina($rs->fields['reg_date']),
			'VJK'				=> $rs->fields['jk'],
			'VTIME'				=> date('H:i:s', strtotime($rs->fields['reg_date'])),
			'VMOD'				=> $mod == 'pengkajian_ranap_hemodialisa' ? 'ranap_pengkajian_hemodialisa' : 'hemodialisa_nomenu',
			'VCMD'				=> $mod == 'pengkajian_ranap_hemodialisa' ? 'pengkajian_rawat_inap_hemodialisa' : 'hemodialisa_catpernew',
			'VPID'				=> $pid,
			'VREGPID'			=> $regpid,
			'VPTID'				=> $ptid,
			'VJMID'				=> $jmid,
			'VHSG'				=> $rs->fields['hsg'],
			'VHEMOID'			=> $hemoid,

			'ringan_bb_las'		=> $data['ringan_bb_las'] != '' ? 'checked="checked"' : '',
			'ringan_bb_las2'	=> $data['ringan_bb_las'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_bb_las'		=> $data['sedang_bb_las'] != '' ? 'checked="checked"' : '',
			'sedang_bb_las2'	=> $data['sedang_bb_las'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_bb_las'		=> $data['berat_bb_las'] != '' ? 'checked="checked"' : '',
			'berat_bb_las2'		=> $data['berat_bb_las'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_rbw'		=> $data['ringan_rbw'] != '' ? 'checked="checked"' : '',
			'ringan_rbw2'		=> $data['ringan_rbw'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_rbw'		=> $data['sedang_rbw'] != '' ? 'checked="checked"' : '',
			'sedang_rbw2'		=> $data['sedang_rbw'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_rbw'			=> $data['berat_rbw'] != '' ? 'checked="checked"' : '',
			'berat_rbw2'		=> $data['berat_rbw'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_imt'		=> $data['ringan_imt'] != '' ? 'checked="checked"' : '',
			'ringan_imt2'		=> $data['ringan_imt'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_imt'		=> $data['sedang_imt'] != '' ? 'checked="checked"' : '',
			'sedang_imt2'		=> $data['sedang_imt'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_imt'			=> $data['berat_imt'] != '' ? 'checked="checked"' : '',
			'berat_imt2'		=> $data['berat_imt'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_muntah'		=> $data['ringan_muntah'] != '' ? 'checked="checked"' : '',
			'ringan_muntah2'	=> $data['ringan_muntah'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_muntah'		=> $data['sedang_muntah'] != '' ? 'checked="checked"' : '',
			'sedang_muntah2'	=> $data['sedang_muntah'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_muntah'		=> $data['berat_muntah'] != '' ? 'checked="checked"' : '',
			'berat_muntah2'		=> $data['berat_muntah'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_makan'		=> $data['ringan_makan'] != '' ? 'checked="checked"' : '',
			'ringan_makan2'		=> $data['ringan_makan'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_makan'		=> $data['sedang_makan'] != '' ? 'checked="checked"' : '',
			'sedang_makan2'		=> $data['sedang_makan'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_makan'		=> $data['berat_makan'] != '' ? 'checked="checked"' : '',
			'berat_makan2'		=> $data['berat_makan'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_dekub'		=> $data['ringan_dekub'] != '' ? 'checked="checked"' : '',
			'ringan_dekub2'		=> $data['ringan_dekub'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_dekub'		=> $data['sedang_dekub'] != '' ? 'checked="checked"' : '',
			'sedang_dekub2'		=> $data['sedang_dekub'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_dekub'		=> $data['berat_dekub'] != '' ? 'checked="checked"' : '',
			'berat_dekub2'		=> $data['berat_dekub'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_kanker'		=> $data['ringan_kanker'] != '' ? 'checked="checked"' : '',
			'ringan_kanker2'	=> $data['ringan_kanker'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_kanker'		=> $data['sedang_kanker'] != '' ? 'checked="checked"' : '',
			'sedang_kanker2'	=> $data['sedang_kanker'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_kanker'		=> $data['berat_kanker'] != '' ? 'checked="checked"' : '',
			'berat_kanker2'		=> $data['berat_kanker'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_operasi'	=> $data['ringan_operasi'] != '' ? 'checked="checked"' : '',
			'ringan_operasi2'	=> $data['ringan_operasi'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_operasi'	=> $data['sedang_operasi'] != '' ? 'checked="checked"' : '',
			'sedang_operasi2'	=> $data['sedang_operasi'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_operasi'		=> $data['berat_operasi'] != '' ? 'checked="checked"' : '',
			'berat_operasi2'	=> $data['berat_operasi'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_anemia'		=> $data['ringan_anemia'] != '' ? 'checked="checked"' : '',
			'ringan_anemia2'	=> $data['ringan_anemia'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_anemia'		=> $data['sedang_anemia'] != '' ? 'checked="checked"' : '',
			'sedang_anemia2'	=> $data['sedang_anemia'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_anemia'		=> $data['berat_anemia'] != '' ? 'checked="checked"' : '',
			'berat_anemia2'		=> $data['berat_anemia'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_ulkus'		=> $data['ringan_ulkus'] != '' ? 'checked="checked"' : '',
			'ringan_ulkus2'		=> $data['ringan_ulkus'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_ulkus'		=> $data['sedang_ulkus'] != '' ? 'checked="checked"' : '',
			'sedang_ulkus2'		=> $data['sedang_ulkus'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_ulkus'		=> $data['berat_ulkus'] != '' ? 'checked="checked"' : '',
			'berat_ulkus2'		=> $data['berat_ulkus'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_rest'		=> $data['ringan_rest'] != '' ? 'checked="checked"' : '',
			'ringan_rest2'		=> $data['ringan_rest'] != '' ? '<img src="images/ceklist.gif" />"' : '',
			'sedang_rest'		=> $data['sedang_rest'] != '' ? 'checked="checked"' : '',
			'sedang_rest2'		=> $data['sedang_rest'] != '' ? '<img src="images/ceklist.gif" />"' : '',
			'berat_rest'		=> $data['berat_rest'] != '' ? 'checked="checked"' : '',
			'berat_rest2'		=> $data['berat_rest'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_dehid'		=> $data['ringan_dehid'] != '' ? 'checked="checked"' : '',
			'ringan_dehid2'		=> $data['ringan_dehid'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_dehid'		=> $data['sedang_dehid'] != '' ? 'checked="checked"' : '',
			'sedang_dehid2'		=> $data['sedang_dehid'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_dehid'		=> $data['berat_dehid'] != '' ? 'checked="checked"' : '',
			'berat_dehid2'		=> $data['berat_dehid'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_albumin'	=> $data['ringan_albumin'] != '' ? 'checked="checked"' : '',
			'ringan_albumin2'	=> $data['ringan_albumin'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_albumin'	=> $data['sedang_albumin'] != '' ? 'checked="checked"' : '',
			'sedang_albumin2'	=> $data['sedang_albumin'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_albumin'		=> $data['berat_albumin'] != '' ? 'checked="checked"' : '',
			'berat_albumin2'	=> $data['berat_albumin'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_limfosit'	=> $data['ringan_limfosit'] != '' ? 'checked="checked"' : '',
			'ringan_limfosit2'	=> $data['ringan_limfosit'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_limfosit'	=> $data['sedang_limfosit'] != '' ? 'checked="checked"' : '',
			'sedang_limfosit2'	=> $data['sedang_limfosit'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_limfosit'	=> $data['berat_limfosit'] != '' ? 'checked="checked"' : '',
			'berat_limfosit2'	=> $data['berat_limfosit'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_depresi'	=> $data['ringan_depresi'] != '' ? 'checked="checked"' : '',
			'ringan_depresi2'	=> $data['ringan_depresi'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_depresi'	=> $data['sedang_depresi'] != '' ? 'checked="checked"' : '',
			'sedang_depresi2'	=> $data['sedang_depresi'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_depresi'		=> $data['berat_depresi'] != '' ? 'checked="checked"' : '',
			'berat_depresi2'	=> $data['berat_depresi'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'ringan_demam'		=> $data['ringan_demam'] != '' ? 'checked="checked"' : '',
			'ringan_demam2'		=> $data['ringan_demam'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'sedang_demam'		=> $data['sedang_demam'] != '' ? 'checked="checked"' : '',
			'sedang_demam2'		=> $data['sedang_demam'] != '' ? '<img src="images/ceklist.gif" />' : '',
			'berat_demam'		=> $data['berat_demam'] != '' ? 'checked="checked"' : '',
			'berat_demam2'		=> $data['berat_demam'] != '' ? '<img src="images/ceklist.gif" />' : '',

			'VTOT_RING'			=> @intval($data['total_ringan']),
			'VTOT_SED'			=> @intval($data['total_sedang']),
			'VTOT_BER'			=> @intval($data['total_berat']),

			'VKES'				=> $data['kesimpulan'],

			'SAVE'				=> $base->getLang('Simpan'),
			'SID'				=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_lembar_skrinning_gizi_act ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$mod = $this->get_var('mod_add');
		$cmd = $this->get_var('cmd_add');
		$hsg = @intval($this->get_var('hsg'));
		$jmid = @intval($this->get_var('jmid'));
		$pid = @intval($this->get_var('pid'));
		$regpid = @intval($this->get_var('regpid'));
		$ptid = @intval($this->get_var('ptid'));
		$hemoid = @intval($this->get_var('hemoid'));
		$userid = $_SESSION['userdata']->pid;

		$base->db->BeginTrans();

		$colom = array(
			'ringan_bb_las'		=> $this->get_var('ringan_bb_las'),
			'sedang_bb_las' 	=> $this->get_var('sedang_bb_las'),
			'berat_bb_las' 		=> $this->get_var('berat_bb_las'),

			'ringan_rbw' 		=> $this->get_var('ringan_rbw'),
			'sedang_rbw' 		=> $this->get_var('sedang_rbw'),
			'berat_rbw' 		=> $this->get_var('berat_rbw'),

			'ringan_imt' 		=> $this->get_var('ringan_imt'),
			'sedang_imt' 		=> $this->get_var('sedang_imt'),
			'berat_imt' 		=> $this->get_var('berat_imt'),

			'ringan_muntah' 	=> $this->get_var('ringan_muntah'),
			'sedang_muntah' 	=> $this->get_var('sedang_muntah'),
			'berat_muntah' 		=> $this->get_var('berat_muntah'),

			'ringan_makan' 		=> $this->get_var('ringan_makan'),
			'sedang_makan' 		=> $this->get_var('sedang_makan'),
			'berat_makan' 		=> $this->get_var('berat_makan'),

			'ringan_dekub' 		=> $this->get_var('ringan_dekub'),
			'sedang_dekub' 		=> $this->get_var('sedang_dekub'),
			'berat_dekub' 		=> $this->get_var('berat_dekub'),

			'ringan_kanker' 	=> $this->get_var('ringan_kanker'),
			'sedang_kanker' 	=> $this->get_var('sedang_kanker'),
			'berat_kanker' 		=> $this->get_var('berat_kanker'),

			'ringan_operasi' 	=> $this->get_var('ringan_operasi'),
			'sedang_operasi' 	=> $this->get_var('sedang_operasi'),
			'berat_operasi' 	=> $this->get_var('berat_operasi'),

			'ringan_anemia' 	=> $this->get_var('ringan_anemia'),
			'sedang_anemia' 	=> $this->get_var('sedang_anemia'),
			'berat_anemia' 		=> $this->get_var('berat_anemia'),

			'ringan_ulkus' 		=> $this->get_var('ringan_ulkus'),
			'sedang_ulkus' 		=> $this->get_var('sedang_ulkus'),
			'berat_ulkus' 		=> $this->get_var('berat_ulkus'),

			'ringan_rest' 		=> $this->get_var('ringan_rest'),
			'sedang_rest' 		=> $this->get_var('sedang_rest'),
			'berat_rest' 		=> $this->get_var('berat_rest'),

			'ringan_dehid' 		=> $this->get_var('ringan_dehid'),
			'sedang_dehid' 		=> $this->get_var('sedang_dehid'),
			'berat_dehid' 		=> $this->get_var('berat_dehid'),

			'ringan_albumin' 	=> $this->get_var('ringan_albumin'),
			'sedang_albumin'	=> $this->get_var('sedang_albumin'),
			'berat_albumin'		=> $this->get_var('berat_albumin'),

			'ringan_limfosit' 	=> $this->get_var('ringan_limfosit'),
			'sedang_limfosit' 	=> $this->get_var('sedang_limfosit'),
			'berat_limfosit' 	=> $this->get_var('berat_limfosit'),

			'ringan_depresi' 	=> $this->get_var('ringan_depresi'),
			'sedang_depresi' 	=> $this->get_var('sedang_depresi'),
			'berat_depresi' 	=> $this->get_var('berat_depresi'),

			'ringan_demam' 		=> $this->get_var('ringan_demam'),
			'sedang_demam' 		=> $this->get_var('sedang_demam'),
			'berat_demam' 		=> $this->get_var('berat_demam'),

			'total_ringan' 		=> $this->get_var('total_ringan'),
			'total_sedang' 		=> $this->get_var('total_sedang'),
			'total_berat' 		=> $this->get_var('total_berat'),

			'kesimpulan' 		=> $this->get_var('kesimpulan'),
		);

        $data_rec['hemo_skrinning_gizi'] = $colom;
        $data = serialize($data_rec);

		$record = array();
		$record['regpid'] 	= $regpid;
		$record['hemoid'] 	= $hemoid;
		$record['data'] 	= $data;
		$record['input_by']	= $record['create_id'] = $record['modify_id'] = $userid;

		$sql = $hsg == 0 ? "SELECT * FROM hemodialisa_skrinning_gizi WHERE 1 = 2" : "SELECT * FROM hemodialisa_skrinning_gizi WHERE hsg = ".$hsg;
        $rs = $base->dbQuery($sql);
        $newsql = $hsg == 0 ? $base->db->GetInsertSQL($rs, $record) : $base->db->GetUpdateSQL($rs, $record);
        $ok = $base->dbQuery($newsql);

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok) {
			$base->db->CommitTrans();
			die('<script language="javascript">
					window.alert(\'Data Berhasil Diproses !!!\');
					window.location.replace(\'?mod='.$mod.'&cmd='.$cmd.'&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$ptid.'&'.MYSID.'\');
				</script>');
		} else {
			$base->db->RollBackTrans();
			die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
		}
	} /*}}}*/
}
?>
