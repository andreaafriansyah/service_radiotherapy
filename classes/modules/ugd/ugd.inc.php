<?php
/**
 * @author M.Shandy 
 * lastupdated by Jaya <jaya_studiocs@yahoo.com> 24 Jan 2004 13:13 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class ugd extends Modules
{
	var $tpl = "";
	var $modname = "IGD";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function ugd(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("IGD: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("ugd: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	// {{{ sub_controller()

	/**
	 * Controller, sub command via HTTP GET/POST variables, for decrease xml
	 * tags, on the layout file.
	 *
	 * @param object $base An instance of Base object.
	 *
	 * @access public
	 */
	function sub_controller(&$base)
	{
			$submenu = $this->get_var('cmd');
			$function = 'sub_' . $submenu;
			if (method_exists($this, $function) &&
					(!eregi('controller', $submenu)))
			{
					$this->$function($base);
			} else {
					$this->sub_view_flow($base);
			}
	}

	// }}}

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG', 'instalasi gawat darurat');
		$this->info_rs($base,$tpl);

		$list_notif = 0;
//		if($this->S['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't') {
			$tpl->defineDynamicBlock('row_notif');

			// $notif_access = $_SESSION['userdata']->notif_access;
			// if ($notif_access == '') $notif_access = array();
			// if (in_array('upj_bpjs', $notif_access) || $_SESSION['userdata']->is_admin == 't')
			if (true)
			{
				$tgl1 = date('1-m-Y');
				$tgl2 = date('d-m-Y');
				$sql = "SELECT count(a.regpid) AS data 
					FROM regpatient a
					LEFT JOIN regpatient b ON a.regpid = b.referral_registration
					WHERE 1=1
						AND a.is_discharged IS NOT TRUE
						AND a.current_dept_nr = 18
						AND (EXTRACT(EPOCH FROM (now() - a.reg_date))::INTEGER / 3600) > 6
						AND b.regpid IS NULL";
				$jml = $base->dbGetOne($sql);

				if ($jml > 0) {
					$list_notif++;
					$href = '?mod=ugd_nh&cmd=pop_alert_tindak_lanjut_igd&'.MYSID;
					$msglink = '<br /><a href="'.$href.'" onclick="popFullScreen2(this.href);return false;">[ Lihat Data ]</a>';

					$tpl->assignDynamic('row_notif', array(
						'VNOTIF_MSG' 	=> $base->getLang('<font color="red" style="font-size: 10pt;" id="blink">Ada '.$jml.' pasien yang sudah teregistrasi lebih dari 6 jam dan belum discharge / lanjut rawat inap</font>'),
						'VNOTIF_GLINK'	=> $msglink,
					));
					$tpl->parseConcatDynamic('row_notif');
				}
			}
	//	}

		$tpl->assign(array(
			'LIST_NOTIF' => $list_notif,
		));

		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu ugd module **/
  function sub_ugd_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
							$base->getLang('Daftar Tunggu Pasien IGD') => array('daftar_tunggu_pasien_igd.png','?mod=ugd_wait&' . MYSID),
						//	$base->getLang('Daftar Tunggu Pasien IGD Ponek') => array('daftar_tunggu_pasien_igd.png','?mod=ugd_phonek_wait&' . MYSID),
							#$base->getLang('Data kunjungan')	=> array('data_kunjungan.png','?mod=report_igd2&'.MYSID),
							$base->getLang('Laporan')	=> array('laporan.png', array(
								$base->getLang('Data kunjungan Per Dokter') => '?mod=report_igd2&'.MYSID,
								$base->getLang('Data kunjungan Per Pasien') => '?mod=rekap_per_pasien_igd&'.MYSID,
							)),
							$base->getLang('Triase') => array('daftar_tunggu_pasien_igd.png','?mod=triase_igd&' . MYSID),
							//$base->getLang('Pemakaian Ambulan dan Pemulasaraan Jenazah')     => array('ambulan.png','?is_inp=f&is_bebas=f&is_lab=t&mod=ambulance_j_order&'.MYSID),
	 				 );
	$mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_ugd_menu_setup ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_igd.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' =>$base->getLang('Setup IGD')));
		$menus = array(
							$base->getLang('Tambah Tindakan IGD') => '?mod=ugd_assign&' . MYSID,
							$base->getLang('List Tindakan IGD')=> '?mod=ugd_list&' . MYSID
							
		 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
    //$this->tpl =& $tpl;
	}/*}}}*/


	/* Add Data Tindakan UGD*/
  function sub_ugd_assign($base)/*{{{*/
  {
	$d = new DateParse();
	$tpl = $base->_get_tpl('ugd_assign.html');
	$tpl->defineDynamicBlock('row');
	
  $sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
  $rs4 = $base->dbquery($sql4);
    
	$tpl->assign('SCURCOA', $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"'));
	
	$tpl->assign(array(
				 'TITLE_P' => $base->getLang('DATA TINDAKAN IGD'),
				 'TITLE'=> $base->getLang('FORM TINDAKAN IGD'),
				 'NAMA_TINDAKAN'=> $base->getLang('Nama Tindakan'),
				 'HARGA'=> $base->getLang('Harga Umum'),
				 'HARGA_P'=> $base->getLang('Harga Perusahaan'),
				 'EDIT'	=>$base->getLang('Edit'),
				 'SUBMIT' => $base->getLang('Simpan'),
				 'DELETE' => $base->getLang('Delete'),
				 'CANCEL' => $base->getLang('Batal'),
				 'PLUS'	=>	$base->getLang('Tambah Akun Baru'),
				 'CURCOA'	=>	$base->getLang('Kode Transaksi'),
				 'VNAMA_TINDAKAN'=>$this->get_var('nama_tindakan'),
				 'VHARGA'=>$this->get_var('harga'),
				 'VHARGA_P'=>$this->get_var('harga_p'),
             'VDSHARE' => '15',
             'VHSHARE' => '85',
				 'SEL'=>'',
				 'URL'	=>	'ugd_register',
				 'EDIT'	=>	'',
				 'URL_2'	=>	'ugd',
         'DSHARE' => $base->getLang('Share Dokter (%)'),
         'HSHARE' => $base->getLang('Share RS (%)'),
				 'VHARGA_KHUSUS'=>''
				 ));
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
		$this->tpl =& $tpl ;
  }/*}}}*/

  function sub_ugd_register($base)/*{{{*/
  {	
	$nama_tindakan=$this->P['nama_tindakan'];
	$harga=$this->P['harga'];
	$harga_p=$this->P['harga_p'];
	$gmtid=$this->get_var('gmtid');
	$ptiid=$this->get_var('ptiid');
	$act= $this->Q['act'];
	$doctor_share=$this->get_var('doctor_share');
	$hospital_share=$this->get_var('hospital_share');

	if($act == 'delete') // delete
	{
		$sql = "DELETE FROM poly_tdk_list WHERE ptiid=$ptiid";
		$base->dbquery($sql);
		return $this->sub_ugd_list($base);
	}
	$tdkcode = 'UGD.'.$base->dbGetOne("SELECT max(ptiid)+1 FROM poly_tdk_list WHERE tdkcode LIKE 'UGD%'");
	$sql = "INSERT INTO poly_tdk_list(ptsid,tdkname,tdkcode,tdkprice,tdkprice_p,gmtid,doctor_share,hospital_share) 
    VALUES (9,'{$nama_tindakan}','{$tdkcode}','{$harga}','{$harga_p}','{$gmtid}','$doctor_share','$hospital_share')";
	$rs = $base->dbquery($sql);
	$sql="SELECT MAX(ptiid) FROM poly_tdk_list";
	$rs = $base->dbquery($sql);
	$this->Q['ptiid'] = $rs->fields['max'];
	
	$this->sub_ugd_detail($base);
  }  /*}}}*/

    
  /*List Data Tindakan UGD*/
  //edited by Erik 9 Juni 2010
  function _fill_static_ugd($base,&$tpl)/*{{{*/
  {
        $keypost = $this->get_var('key','');
        $itarif  = "images/icon/rp.gif";
        $iedit   = "images/icon/waiting.gif";
        $idelete = "images/icon/cancel_admission.gif";
        
        $tpl->assign(array(
        'JUDUL'     => $base->getLang('DATA TINDAKAN IGD'),
        'ACARI'     => "?mod=ugd_list&".MYSID,
        'LCARI'     => $base->getLang('Cari Tindakan'),
        'BCARI'     => $base->getLang('CARI'),
        'KEYPOST'   => $keypost,
        
        'LEGEND'    => $base->getLang('Legend'),
        'LTARIF'    => $base->getLang('Lihat Harga'),
        'LEDIT'     => $base->getLang('Edit Tindakan'),
        'LDELETE'   => $base->getLang('Hapus Tindakan'),
        'ITARIF'    => $itarif,
        'IEDIT'     => $iedit,
        'IDELETE'   => $idelete,
        'TAMBAH'    => $base->getLang('TAMBAH'),
        'ATAMBAH'   => '?mod=ugd_assign&'.MYSID,
        
        'NTINDAKAN' => $base->getLang('Nama Tindakan'),
        'HARGA'     => $base->getLang('Harga Umum'),
        'HARGA_P'   => $base->getLang('Harga Perusahaan'),
        'FUNGSI'    => $base->getLang('Fungsi'),
		));
  }/*}}}*/
  
  function sub_ugd_list($base)/*{{{*/
  {
        $tpl = $base->_get_tpl('ugd_list.html');
        $this->_fill_static_ugd($base,$tpl);
        $tpl->defineDynamicBlock('row');
        
        $keypost = $this->get_var('key','');
        if($keypost==""){ $addsql=""; }else{ $addsql=" AND upper(a.tdkname) like upper('%$keypost%') "; }
        $sql = "SELECT a.* FROM poly_tdk_list a,poly_tdk_sub b,department c 
        WHERE a.ptsid=b.ptsid AND b.did=c.did AND c.dept_code='ugd' $addsql  
        ORDER BY a.tdkname,a.tdkprice";
        
        $rss = $base->db->Execute($sql);
		$count_row = $rss->RecordCount();

		$p  = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l  = "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum'])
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
    		$tpl->assign('row','<tr><td colspan=10>'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
    	}

    	$i=1;
        $itarif  = "images/icon/rp.gif";
        $iedit   = "images/icon/waiting.gif";
        $idelete = "images/icon/cancel_admission.gif";
    	
        while (!$rs->EOF)
    	{
    		($i==1)?($i=2):($i=1);
    		$tpl->assignDynamic('row',array(
    		'VNTIND'    => $rs->fields['tdkname'],
    		'VHARGA'    => $this->format_money($base,$rs->fields['tdkprice']),
    		'VHARGA_P'  => $this->format_money($base,$rs->fields['tdkprice_p']),
    		'ITARIF'    => $itarif,
            'ATARIF'    => '?mod=ugd_harga_khusus&ptiid='.$rs->fields['ptiid'].'&'.MYSID,
            'IEDIT'     => $iedit,
            'AEDIT'     => "?mod=ugd_detail&ptiid=".$rs->fields['ptiid']."&".MYSID,
            'IDELETE'   => $idelete,
            ));
    		$tpl->parseConcatDynamic('row');
    		$rs->MoveNext();
    	}

	$this->tpl = $tpl;
  }/*}}}*/

	/*View Detail Tindakan UGD*/
  function sub_ugd_detail($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('ugd_detail.html');
	$d = new DateParse;
	$ptiid=$this->get_var('ptiid');
	$tpl->assign(array(
				 'TITLE_P' => $base->getLang('DATA TINDAKAN IGD'),
				 'TITLE_DETAIL'=> $base->getLang('DETAIL TINDAKAN IGD'),
				 'NAMA_TINDAKAN'=> $base->getLang('Nama Tindakan'),
				 'PTIID'=>$this->get_var('ptiid'),				 
				 'HARGA'=> $base->getLang('Harga Umum'),
				 'HARGA_P'=> $base->getLang('Harga Perusahaan'),
				 'COANAME'=> $base->getLang('Kode Transaksi'),
				 'EDIT'	=>$base->getLang('Edit'),
				 'LIST'	=>$base->getLang('Daftar IGD'),
				 'DELETE' => $base->getLang('hapus'),
				 'Hapus Data Tindakan UGD'	=> $base->getLang('Hapus Data Tindakan UGD'),
				 'SID'=> MYSID
				 ));

	//$sql = "SELECT a.*,b.coaname FROM poly_tdk_list a,gl_coa b WHERE a.ptiid=$ptiid AND a.coaid=b.coaid";
	$sql = "SELECT a.*,(SELECT b.gmtcode||' '||b.gmtdesc FROM gl_master_trans b WHERE a.gmtid=b.gmtid) AS gmt FROM poly_tdk_list a WHERE a.ptiid=$ptiid";
	$rs = $base->dbquery($sql);
	$tpl->assign(array(
					   'VNAMA_TINDAKAN'=>$rs->fields['tdkname'],
					   'VHARGA'=>$this->format_money($base,$rs->fields['tdkprice']),
					   'VHARGA_P'=>$this->format_money($base,$rs->fields['tdkprice_p']),
					   'VPTIID'=>$rs->fields['ptiid'],
						 'VCOAID'=>$rs->fields['gmtid'],
						 'VCOANAME'	=>	$rs->fields['gmt'],
             'DSHARE' => $base->getLang('Share Dokter (%)'),
             'HSHARE' => $base->getLang('Share RS (%)'),
             'VDSHARE' => $rs->fields['doctor_share'],
             'VHSHARE' => $rs->fields['hospital_share'],
						 ));	
	
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_ugd_act_detail($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('ugd_assign.html');
		$d = new DateParse;
		$ptiid=$this->get_var('ptiid');
		
    $sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
    $rs4 = $base->dbquery($sql4);
		$gmtid=$base->dbGetOne("SELECT gmtid FROM poly_tdk_list WHERE ptiid=$ptiid");
		$tpl->assign('SCURCOA', $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"'));

		$harga_khusus = '<a href="?mod=ugd_harga_khusus&ptiid='.$ptiid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'jadwal\',\'550\',\'380\',\'no\');return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Harga Khusus').'" width="16" height="16" border="0" align="absmiddle"></a>';
    	
    $sql5="SELECT tdkprice,tdkprice_p FROM poly_tdk_list WHERE ptiid=$ptiid";
    $rs5=$base->dbquery($sql5);
    
		$tpl->assign(array(
				 'TITLE_P' => $base->getLang('DATA TINDAKAN IGD'),
				 'TITLE'=> $base->getLang('FORM TINDAKAN IGD'),
				 'NAMA_TINDAKAN'=> $base->getLang('Nama Tindakan'),
				 'HARGA'=> $base->getLang('Harga Umum'),
				 'HARGA_P'=> $base->getLang('Harga Perusahaan'),
				 'COAID'=> $base->getLang('Kode Transaksi'),
				 'EDIT'	=>$base->getLang('Edit'),
				 'SUBMIT' => $base->getLang('Simpan'),
				 'DELETE' => $base->getLang('Delete'),
				 'CANCEL' => $base->getLang('Batal'),
				 'CURCOA' => $base->getLang('Kode Transaksi'),
				 'PLUS'	=>	$base->getLang('Tambah Akun Baru'),
				 'VNAMA_TINDAKAN'=>$this->get_var('nm_tindakan'),
				 'VHARGA'=>number_format($rs5->fields['tdkprice'],0,',',''),
				 'VHARGA_P'=>number_format($rs5->fields['tdkprice_p'],0,',',''),
				 'URL'	=>	'ugd_update_detail',
				 'EDIT'	=>	'<input name="ptiid" type="hidden" value="'.$ptiid.'">',
				 'URL_2'	=>	'ugd_detail&ptiid='.$ptiid,
				 'VHARGA_KHUSUS'=>$harga_khusus,
         'DSHARE' => $base->getLang('Share Dokter (%)'),
         'HSHARE' => $base->getLang('Share RS (%)'),
         'VDSHARE' => $this->get_var('doctor_share'),
         'VHSHARE' => $this->get_var('hospital_share'),
				 ));
			
	if ($this->page_msg != "")
	{
		$tpl->assign('ERRORMSG', $this->page_msg);
	}
	else
	{
		$tpl->assign('ERRORMSG', '');
	}
	$this->tpl = $tpl;
  }/*}}}*/

  function sub_ugd_update_detail($base)/*{{{*/
  {
	$ptiid=$this->get_var('ptiid');
	$tdkname=$this->get_var('nama_tindakan');
	$tdkprice=$this->get_var('harga');
	$tdkprice_p=$this->get_var('harga_p');
	$gmtid=$this->get_var('gmtid');
	$hospital_share=$this->get_var('hospital_share');
	$doctor_share=$this->get_var('doctor_share');

	$sql="UPDATE poly_tdk_list SET tdkname='{$tdkname}',tdkprice='{$tdkprice}',tdkprice_p='{$tdkprice_p}',gmtid='{$gmtid}',
  doctor_share='$doctor_share',hospital_share='$hospital_share' WHERE ptiid=$ptiid";
	$rs=$base->dbquery($sql);

	$this->sub_ugd_detail($base);
  }/*}}}*/

    /*
     * fungsi sub_ugd_view_wait [new]
     * author icep@terakorp.com [100512]
     * di midifikasi dari sub_ugd_view_wait_old
    */
    	function sub_ugd_view_wait($base)/*{{{*/
	{
			//if($this->S['userdata']->pid == 1) $base->db->debug = true;

			$is_excel = $this->get_var('mode') == 'is_excel';
			$is_print = $this->get_var('mode') == 'is_print';
			if ($is_excel)
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=ugd_wait_list.xls');
				$tpl = $base->_get_tpl('ugd_wait_list_prn.html');

				$filename   = $base->kcfg['basedir']."/images/style.css";
				$fd         = fopen ($filename, "r");
				$css        = fread ($fd, filesize ($filename));
				fclose ($fd);

				$tpl->assign('STYLE.CSS', $css);
				$this->no_format_money = true;

				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign('XLSHIDE', '');
				$tpl->assign('XLSHIDE_2', '');

				$this->no_format_money = true;
			} elseif ($is_print) {
				$tpl = $base->_get_tpl('ugd_wait_list_prn.html');
				$this->info_rs($base, $tpl);
			} else {
				$tpl = $base->_get_tpl('ugd_wait_list.html');
			}

    	// $tpl = $base->_get_tpl("ugd_wait_list.html");
    	$tpl->defineDynamicBlock('row');
        $dp  = new dateparse;
        $nama = trim($this->get_var('srcnama',''));
        $pid = trim($this->get_var('srcrm',''));
		$start	= $this->get_var('tgl1',date('1-m-Y'));		
	    // $start	= $this->get_var('tgl1');		
	    $end	= $this->get_var('tgl2',date('d-m-Y'));	
    	
        $mypid = str_replace("9000-","",$pid); // hapus dulu karakter '9000-'
	$pid2  = preg_replace("/\D/","",$mypid); // hilangkan semua karakter, yg di ambil cuma 0-9
	$rsk = ($this->get_var('rsk','2'));
  // if (($rsk == 1) && ($start == '')) //kalau cari pasien sudah keluar maka harus ada start date biar cepet!
  // {
  //   $start = $base->dbGetOne("select to_char(date(NOW()-'1 day'::interval),'DD-MM-YYYY')"); //start sehari sebelum
  //   //$start = date('d-m-Y');
  // }

        if($pid2 > 2147483647)
            die('<script language="javascript">
		alert(\''.$base->getLang('Masukkan No. RM dengan benar !').'\');
		window.location.replace(\'?mod=ugd_wait&'.MYSID.'\');
	    </script>');
	$rs_keluar = $base->dbQuery("SELECT 'ALL' as ket, 0 as id UNION ALL SELECT 'Sudah Keluar' as ket, 1 as id UNIOn ALL SELECT 'Belum Keluar' as ket, 2 as id");
        $cb_keluar = $rs_keluar->GetMenu2('rsk', $rsk, true, false, 0, 'class="textbox" id="rsk"');

				$is_overtime = $this->get_var('is_overtime');
				$rs_overtime = $base->dbQuery("SELECT 'ALL' as ket, '' as id UNION ALL SELECT 'Ya' as ket, 't' as id UNIOn ALL SELECT 'Tidak' as ket, 'f' as id");
				$cb_overtime = $rs_overtime->GetMenu2('is_overtime', $is_overtime, false, false, 0, 'class="textbox" id="is_overtime"');

        $tpl->assign(array(
    		'MSG'   => $base->getLang("Daftar Tunggu Pasien IGD"),
            'NORED' => $base->getLang('No. Rekam Medis'),
            'NOREG' => $base->getLang('No. Kunjungan'),
            'NOPGL' => $base->getLang('No. Panggil'),
            'PNAME' => $base->getLang('Nama Pasien'),
            'DOCTOR' => $base->getLang('Dokter Pemeriksa'),
            'PJADWAL'=> $base->getLang('Jadwal'),
            'PTIME' => $base->getLang('Waktu pertemuan'),
    		'CARI' => $base->getLang('Cari'),
    		'FUNGSI' => $base->getLang('Fungsi'),
    		'VACT'	=> '?mod=ugd_wait&'.MYSID,
            //icep
            'Periode'   => $base->getLang('Periode'),
            'Nama'      => $base->getLang('Nama'),
            'RM'   => $base->getLang('No RM'),
            's/d'       => $base->getLang('s/d'),
            'srcnama'   => $nama,
            'srcrm'     => $pid,
            'tgl1' => $start,
            'tgl2' => $end,
	    'Registrasi_pasien_sebelum_hari_ini'=>$base->getlang('Registrasi pasien sebelum hari ini'),
	    'CBSTAT_KELUAR'             => $cb_keluar,
	    'CBIS_OVERTIME'             => $cb_overtime,
        	));
    	if($nama!='')
            $addSQL = " AND LOWER(c.name_real) LIKE LOWER('%".$nama."%') ";
        if($pid!='')
		$addSQL = " AND a.pid='".$pid2."'";  

	if($start != '') {
            $w_date = " AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'";
        } else {
            $w_date = " AND date(a.reg_date) <= '".$end."'";
	}

	if($rsk == '1'){
		$addSQL .= " AND a.is_discharged IS TRUE";
	}elseif($rsk == '2'){
		$addSQL .= " AND a.is_discharged IS NOT TRUE";
	}else{
		$addSQL .= "";
	}

	$is_overtime = $this->get_var('is_overtime');
	if ($is_overtime != '') {
		$addSQL .= " AND ".($is_overtime == 'f' ? 'NOT' : '')."(d.regpid IS NULL AND (EXTRACT(EPOCH FROM (now() - a.reg_date))::INTEGER / 3600) > 6)";
	}
            
    	$sql = "SELECT
                c.name_real,c.name_marga,a.pid,b.name_short,b.did,to_char(a.reg_date,'DD Mon YYYY HH24:MI:SS') AS reg_date,
                b.name_formal,c.sex,a.regpid,a.status AS nopanggil,
		e.name_real as nama_dokter, a.no_reg,
                (cast(cast(a.reg_date as text) as date) = current_date) as wkt,c.title
			, (rref.regpid IS NULL
        			AND (EXTRACT(EPOCH FROM (now() - a.reg_date)) / 3600) > 6
    			) AS is_overtime 
                FROM person c
			INNER JOIN regpatient a ON a.pid = c.pid
			INNER JOIN department b ON a.current_dept_nr = b.did AND b.dept_code='ugd'
			LEFT JOIN regpatient d ON d.referral_registration = a.regpid
			LEFT JOIN regpatient rref ON rref.referral_registration = a.regpid
			JOIN person e ON a.doctor_id = e.pid
                WHERE 1=1
			AND a.is_in_dept != 't' AND a.ugd_type=1	
		  $w_date
                  $addSQL
            	  ORDER BY a.reg_date DESC";
        //var_dump("<pre>".$sql."</pre>");

			if ($is_excel || $is_print) {
				$rs = $base->db->Execute($sql);
			} else {
				if(!empty($this->P))	$arr=$this->P;
				else if(!empty($this->Q))	$arr=$this->Q;

				foreach($arr as $k => $v){
					if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
				}  
				//var_dump($add_link);	
				$link .= $add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 

				$p = new TeraNavbar($base,'row');
				if ($rsk == 1) $p->show_page_num = false; //biar cepet kalau tampil semua pasien sdh pulang
				$maxnum = 20;
				$rs = $p->Execute($sql,$maxnum,$maxnum);
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}

    	if($rs->EOF)
    	{
    		$tpl->assign('row','tidak ada data');
    	}
    	$no = 1+$arr['row']*$maxnum;
    	
    	if($rs->EOF){
    		$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
    	} else {
            while (!$rs->EOF) {
                $nopanggil = intval($rs->fields['nopanggil']);
                if ($nopanggil == 0) $nopanggil = 1;
                $tpl->assignDynamic('row',array(
    		    'VBG'     => ($rs->fields['wkt']=='f')?'#cccccc':'#f5f5f5',
                    'NAME'    => $rs->fields['name_real'] . ($rs->fields['title'] ? ' ,'.$rs->fields['title'] : ''),
                    'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
                    'SEXIMG'  => $this->get_sex_image($rs->fields['sex']),
                    'NUM'     => "&nbsp;". $i,
                    'PID'     => $rs->fields['pid'],
                    'REGPID'  => $rs->fields['regpid'],
                    'NDOCTOR' => $rs->fields['nama_dokter'], 
                    'SID'     => MYSID,
                    'NOP'     => $nopanggil,
                    'SELECT'  => $base->getLang("Sudah Periksa"),
                    'SELESAI' => $base->getLang("Pasien Sudah Selesai"),
                    'REGID'   => "&nbsp;". $this->get_medical_record_id($rs->fields['pid']),
                    'NOKUNJ'  => "&nbsp;". $rs->fields['no_reg'],
                    'TIME'    => "&nbsp;". $rs->fields['reg_date'],
		    'COLOR_CLASS' => $rs->fields['is_overtime'] == 't' ? 'bg-color-redLight' : '',
		));

    		$tpl->parseConcatDynamic('row');
    		$rs->movenext();
                $no++;
    	    }
    	}
    	$this->tpl = $tpl;
      }/*}}}*/

  	/*
     * fungsi sub_ugd_view_wait [new]
     * author icep@terakorp.com [100512]
     * di midifikasi dari sub_ugd_view_wait_old
    */
    function sub_ugd_phonek_view_wait($base)/*{{{*/
  	{
		//$base->db->debug = true;
    	$tpl = $base->_get_tpl("ugd_wait_list.html");
    	$tpl->defineDynamicBlock('row');
        $dp  = new dateparse;
        $nama = trim($this->get_var('srcnama',''));
        $pid = trim($this->get_var('srcrm',''));
	    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	    $end	= $this->get_var('tgl2',date('d-m-Y'));	
    	
        $mypid = str_replace("9000-","",$pid); // hapus dulu karakter '9000-'
        $pid2  = preg_replace("/\D/","",$mypid); // hilangkan semua karakter, yg di ambil cuma 0-9
        if($pid2 > 2147483647)
            die('<script language="javascript">
							alert(\''.$base->getLang('Masukkan No. RM dengan benar !').'\');
							window.location.replace(\'?mod=ugd_phonek_wait&'.MYSID.'\');
						</script>');
        $tpl->assign(array(
    		'MSG'   => $base->getLang("Daftar Tunggu Pasien IGD Ponek"),
            'NORED' => $base->getLang('No. Rekam Medis'),
            'NOREG' => $base->getLang('No. Kunjungan'),
            'NOPGL' => $base->getLang('No. Panggil'),
            'PNAME' => $base->getLang('Nama Pasien'),
            'DOCTOR' => $base->getLang('Dokter Pemeriksa'),
            'PJADWAL'=> $base->getLang('Jadwal'),
            'PTIME' => $base->getLang('Waktu pertemuan'),
    		'CARI' => $base->getLang('Cari'),
    		'FUNGSI' => $base->getLang('Fungsi'),
    		'VACT'	=> '?mod=ugd_phonek_wait&'.MYSID,
            //icep
            'Periode'   => $base->getLang('Periode'),
            'Nama'      => $base->getLang('Nama'),
            'RM'   => $base->getLang('No RM'),
            's/d'       => $base->getLang('s/d'),
            'srcnama'   => $nama,
            'srcrm'     => $pid,
            'tgl1' => $start,
            'tgl2' => $end,
            'Registrasi_pasien_sebelum_hari_ini'=>$base->getlang('Registrasi pasien sebelum hari ini'),
        	));
    	if($nama!='')
            $addSQL = " AND LOWER(c.name_real) LIKE LOWER('%".$nama."%') ";
        if($pid!='')
            $addSQL = " AND a.pid='".$pid2."'";  
            
    	$sql = "SELECT
                c.name_real,c.name_marga,a.pid,b.name_short,b.did,to_char(a.reg_date,'DD Mon YYYY HH24:MI:SS') AS reg_date,
                b.name_formal,c.sex,a.regpid,a.status AS nopanggil,
                (SELECT d.nama FROM list_dokter d WHERE pid=a.doctor_id LIMIT 1) AS nama_dokter,
                (SELECT e.start_hour||'.00 - '||e.end_hour ||'.00'
                 FROM doctor_schedule e 
                 WHERE 
                  e.pid=a.doctor_id AND 
                          date_part('dow',a.reg_date)=e.weekday AND
                          date_part('hour',a.reg_date) >= e.start_hour AND
                          date_part('hour',a.reg_date) <= e.end_hour
                LIMIT 1) AS jadwal,(cast(cast(a.reg_date as text) as date) = current_date) as wkt
                FROM person c,  regpatient a, department b
                WHERE 
                  a.current_dept_nr=b.did AND a.pid=c.pid AND b.dept_code='ponek' 
            	  -- AND cast(cast(a.reg_date as text) as timestamp) > (NOW()- interval '7 days') 
            	  AND a.is_discharged='f' AND  a.is_in_dept != 't' AND a.ugd_type=2
                  AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."' 
                  $addSQL
            	  ORDER BY a.regpid
                ";
        //var_dump("<pre>".$sql."</pre>");
    	
    	if(!empty($this->P))	$arr=$this->P;
    	else if(!empty($this->Q))	$arr=$this->Q;
    	foreach($arr as $k => $v){
    		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	}  
    	//var_dump($add_link);	
    	$link .= $add_link;
    	global $QUERY_STRING;
    	$QUERY_STRING = $link; 
    		
    	$p = new TeraNavbar($base,'row');
    	$maxnum = 20;
    	$rs = $p->Execute($sql,$maxnum,$maxnum);
    	$l = "";
    	$links = $p->getlinks("all", "on");
    	for ($y = 0; $y < count($links); $y++)
    	{
    		$l .= $links[$y] . "&nbsp;&nbsp;";
    	}
    	$tpl->assign('PREVNEXT',$l);
    	if($rs->EOF)
    	{
    		$tpl->assign('row','tidak ada data');
    	}
    	$no = 1+$arr['row']*$maxnum;
    	
    	if($rs->EOF){
    			$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
    	} else {
            while (!$rs->EOF) {
                $nopanggil = intval($rs->fields['nopanggil']);
                if ($nopanggil == 0) $nopanggil = 1;
                $tpl->assignDynamic('row',array(
    				'VBG'     => ($rs->fields['wkt']=='f')?'#cccccc':'#f5f5f5',
                    'NAME'    => $rs->fields['name_real'] . ' , ' . $rs->fields['name_marga'],
                    'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
                    'SEXIMG'  => $this->get_sex_image($rs->fields['sex']),
                    'NUM'     => "&nbsp;". $i,
                    'PID'     => $rs->fields['pid'],
                    'REGPID'  => $rs->fields['regpid'],
                    'NDOCTOR' => $rs->fields['nama_dokter'],
                    'VJADWAL' => $rs->fields['jadwal'],
                    'SID'     => MYSID,
                    'NOP'     => $nopanggil,
                    'SELECT'  => $base->getLang("Sudah Periksa"),
                    'SELESAI' => $base->getLang("Pasien Sudah Selesai"),
                    'REGID'   => "&nbsp;". $this->get_medical_record_id($rs->fields['pid']),
                    'NOKUNJ'  => "&nbsp;". $this->get_admit_id($rs->fields['regpid']),
                    'TIME'    => "&nbsp;". $rs->fields['reg_date'],
    			));
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
                $no++;
    		}
    	}
    	$this->tpl = $tpl;
  	}/*}}}*/
    
    
  
  /** list daftar tunggu pasien */
  function sub_ugd_view_wait_old($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('ugd_wait_list.html');
	$tpl->defineDynamicBlock('row');
	$did = $this->get_var('did');
	$d= new DateParse;
	
	$dt = $this->fill_date_options($base,$tpl);

	$sql = "SELECT
    c.name_real,c.name_marga,a.pid,b.name_short,b.did,to_char(a.reg_date,'DD Mon YYYY HH12:MI:SS') AS reg_date,
    b.name_formal,c.sex,a.regpid,a.status AS nopanggil,
    (SELECT d.nama FROM list_dokter d WHERE pid=a.doctor_id) AS nama_dokter,
    (SELECT e.start_hour||'.00 - '||e.end_hour ||'.00'
     FROM doctor_schedule e 
     WHERE 
      e.pid=a.doctor_id AND 
              date_part('dow',a.reg_date)=e.weekday AND
              date_part('hour',a.reg_date) >= e.start_hour AND
              date_part('hour',a.reg_date) <= e.end_hour
    ) AS jadwal,(cast(cast(a.reg_date as text) as date) = current_date) as wkt
    FROM person c,  regpatient a, department b
    WHERE 
      a.current_dept_nr=b.did AND a.pid=c.pid AND b.dept_code='ugd' 
	  -- AND cast(cast(a.reg_date as text) as timestamp) > (NOW()- interval '7 days') 
	  AND a.is_discharged='f' AND  a.is_in_dept != 't' 
	  AND date(a.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."' 
	  ORDER BY a.regpid
    ";

	
	$tpl->assign(array(
        'MSG'   => $base->getLang("Daftar Tunggu Pasien IGD"),
        'NORED' => $base->getLang('No. Rekam Medis'),
        'NOREG' => $base->getLang('No. Kunjungan'),
        'NOPGL' => $base->getLang('No. Panggil'),
        'PNAME' => $base->getLang('Nama Pasien'),
        'DOCTOR' => $base->getLang('Dokter Pemeriksa'),
        'PJADWAL'=> $base->getLang('Jadwal'),
        'PTIME' => $base->getLang('Waktu pertemuan'),
		'CARI' => $base->getLang('Cari'),
		'FUNGSI' => $base->getLang('Fungsi'),
		'VACT'	=> '?mod=ugd_wait&'.MYSID,
        ));

	$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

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
      $tpl->Assign('row','');
    }

    $i = 0;
    while (!$rs->EOF)
    {
      $nopanggil = intval($rs->fields['nopanggil']);
      if ($nopanggil == 0) $nopanggil = 1;
      $tpl->assignDynamic('row', array(
            'VBG'     => ($rs->fields['wkt']=='f')?'#cccccc':'#f5f5f5',
            'NAME'    => $rs->fields['name_real'] . ' , ' . $rs->fields['name_marga'],
            'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
            'SEXIMG'  => $this->get_sex_image($rs->fields['sex']),
            'NUM'     => "&nbsp;". $i,
            'PID'     => $rs->fields['pid'],
            'REGPID'  => $rs->fields['regpid'],
            'NDOCTOR' => $rs->fields['nama_dokter'],
            'VJADWAL' => $rs->fields['jadwal'],
            'SID'     => MYSID,
            'NOP'     => $nopanggil,
            'SELECT'  => $base->getLang("Sudah Periksa"),
            'SELESAI' => $base->getLang("Pasien Sudah Selesai"),
            'REGID'   => "&nbsp;". $this->get_medical_record_id($rs->fields['pid']),
            'NOKUNJ'  => "&nbsp;". $this->get_admit_id($rs->fields['regpid']),
            'TIME'    => "&nbsp;". $rs->fields['reg_date'],
            //		'AHREF'   => "?mod=poly_wait_update&regpid={$rs->fields['regpid']}&did={$did}",
            //       'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>"
            ));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
			$i++;
    }


	$tpl->assign(array(
		'Registrasi_pasien_sebelum_hari_ini'=>$base->getlang('Registrasi pasien sebelum hari ini'),
		
		));

	$this->tpl = $tpl;
  }/*}}}*/
  
  // format tanggal
  function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    
    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));
		$a=date ("z", mktime (0,0,0,$m,$d,$y));
		$b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
		//$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
		//$week = intval(strftime("%U",$diff));
		
    if($y2!=$y)
			$c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
		else
			$c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j);
  }/*}}}*/
  
  
  function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
  
	function sub_rekap_per_pasien_igd ($base) /*{{{*/
    {
	//	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('rekap_per_pasien_igd.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=rekap_per_pasien_igd.xls');
            $tpl = $base->_get_tpl('rekap_per_pasien_igd_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('rekap_per_pasien_igd_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
	$did = $this->get_var('did');
        $doctor_id = $this->get_var('doctor_id');
	$reg_status = $this->get_var('reg_status');

        $addSQL = "";
	if ($did)
        	$addSQL .= ' AND a.current_dept_nr = '.$did;

        if ($doctor_id)
        	$addSQL .= " AND a.doctor_id = ".$doctor_id;

        if ($reg_status)
    {
          if ($reg_status == 'dead')
          {
            $addSQL .= " AND COALESCE(d.reg_status, a.reg_status) = 'dead'";
            $addSQL .= " AND COALESCE(d.keadaan_keluar, COALESCE(a.keadaan_keluar, '')) IN ('', '4', '5')";
            $addSQL .= " AND LOWER(COALESCE(d.js_kematian, COALESCE(a.js_kematian, 'dnr'))) = 'dnr'";
          }
          elseif ($reg_status == 'doa')
          {
            $addSQL .= " AND COALESCE(d.reg_status, a.reg_status) = 'dead'";
            $addSQL .= " AND LOWER(COALESCE(d.js_kematian, COALESCE(a.js_kematian, 'dnr'))) = 'doa'";
          }
          elseif ($reg_status == 'rawat')
            $addSQL .= " AND COALESCE(d.reg_status, a.reg_status) ISNULL";
          else
            $addSQL .= " AND COALESCE(d.reg_status, a.reg_status) = '$reg_status'";
        }

        $sql = "SELECT a.reg_date, a.pid, a.regpid,
              (SELECT (CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = a.pid AND x.is_inpatient != 't' AND x.regpid <= a.regpid) > 1 THEN
            1 ELSE 2 END)) AS status_pasien, a.pid, b.name_real AS nama_pasien, AGE(b.date_birth) AS umur,
                    get_department_name(a.current_dept_nr) AS department, get_doctor_name(a.doctor_id) AS nama_dokter,
                    -- COALESCE(d.reg_status, a.reg_status) AS reg_status
                    COALESCE(d.reg_status, 'IGD Note Belum Diisi') AS reg_status, LOWER(COALESCE(d.js_kematian, COALESCE(a.js_kematian, 'dnr'))) AS js_kematian,
                    COALESCE(d.keadaan_keluar, COALESCE(a.keadaan_keluar, '')) AS keadaan_keluar,a.no_reg
            FROM regpatient a
            INNER JOIN person b ON b.pid = a.pid
            INNER JOIN department c ON c.did = a.current_dept_nr
            LEFT JOIN igd_notes d ON a.regpid = d.regpid
	    WHERE c.dept_code IN ('ugd', 'ponek') AND a.is_inpatient = 'f' AND DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2' $addSQL
	                GROUP BY a.reg_date, a.pid, a.regpid,b.name_real,b.date_birth,d.reg_status,d.js_kematian,d.keadaan_keluar,a.no_reg
            ORDER BY a.reg_date DESC";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="13" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
			$freetext_soap = "";

			$umur = str_replace('mons', 'bln', str_replace('days', 'hr', str_replace('years', 'thn', str_replace('17:00', '', $rs->fields['umur']))));

        	$rsd = "SELECT (b.kode || ' ' || b.nama) AS diagnosa, b.kode, b.nama, a.is_utama
                    FROM patient_icd a, icd10 b
                    WHERE b.icdid = a.icdid AND a.regpid = ".$rs->fields['regpid']."
                    ORDER BY a.is_utama, diagnosa";
            $rsd = $base->dbQuery($rsd);

            $mulai = $br = $diag_kode = $diag_nama = '';
            while (!$rsd->EOF) {
    
		    if ($mulai) $br = "<br />";

                $is_utama = $rsd->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';
                $diag_kode .= $br.'- '.$rsd->fields['kode'];
                $diag_nama .= $br.'- '.$rsd->fields['nama'].' '.$is_utama;
                $mulai = true;

                $rsd->MoveNext();
            }

		


    		if ($rs->fields['reg_status'] == 'dead' && $rs->fields['js_kematian'] == 'doa')
    			$kepulangan = 'DOA';
    		elseif (($rs->fields['reg_status'] == 'dead' && $rs->fields['js_kematian'] == 'dnr') && ($rs->fields['keadaan_keluar'] == '' || $rs->fields['keadaan_keluar'] == '4' || $rs->fields['keadaan_keluar'] == '5'))
    			$kepulangan = 'Meninggal Di UGD';
    		elseif ($rs->fields['reg_status'] == 'sembuh' || $rs->fields['reg_status'] == 'normal')
    			$kepulangan = 'Sembuh';
    		elseif ($rs->fields['reg_status'] == 'rujuk')
    			$kepulangan = 'Dirujuk';
    		elseif ($rs->fields['reg_status'] == 'pulang_paksa')
    			$kepulangan = 'Pulang Paksa';
    		elseif ($rs->fields['reg_status'] == 'inpatient')
    			$kepulangan = 'Rawat Inap';
    		elseif ($rs->fields['reg_status'] == 'tidak_tahu')
    			$kepulangan = 'Tidak Tahu';
        elseif ($rs->fields['reg_status'] == 'aps')
          $kepulangan = 'Atas Permintaan Sendiri';
        elseif ($rs->fields['reg_status'] == 'berobat_jalan')
          $kepulangan = 'Berobat Jalan';
    		else
    			#$kepulangan = 'Masih Dirawat';
			$kepulangan = 'IGD Note Belum Diisi';

	    	$findLatestSOAP = $base->dbQuery("SELECT * FROM ops_diagnosa WHERE regpid = '{$rs->fields['regpid']}' ORDER BY create_time DESC");
    
	    if(!$findLatestSOAP->EOF) {
while(!$findLatestSOAP->EOF) {    
		    $a = getContents($findLatestSOAP->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]')[0];
				if($a != "") $freetext_soap .= '<br> - '.$a;
$findLatestSOAP->moveNext();
}
	    }

	        $tpl->assignDynamic('row',array(
	            'VNO'				=> $no++,
              'VPID'        => $rs->fields['pid'],
              'VREGPID'     => $rs->fields['regpid'],
	            'VTGL_REG'			=> $dp->dbtstamp2stringina($rs->fields['reg_date']),
	            'VJAM_REG'			=> date('H:i:s', strtotime($rs->fields['reg_date'])),
	            'VSTAT_PASIEN_N'	=> $rs->fields['status_pasien'] == 2 ? '<img src="images/ceklist.gif" />' : '',
	            'VSTAT_PASIEN_O'	=> $rs->fields['status_pasien'] == 1 ? '<img src="images/ceklist.gif" />' : '',
	            'VNO_RM'			=> $this->get_medical_record_id($rs->fields['pid']),
	            'VNAMA_PASIEN'		=> $rs->fields['nama_pasien'],
	            'VAGE'				=> $umur,
	            'VDEPT'				=> $rs->fields['department'],
		    'VDOK'				=> $rs->fields['nama_dokter'],
		    'VNO_REG'		=> $rs->fields['no_reg'],
	            'VDIAG_K'			=> $diag_kode,
	            'VDIAG_N'			=> $diag_nama,
	            'VKET_PULANG'		=> $kepulangan,
			'VDIAG_FREETEXT'	=> $freetext_soap
	    ));

        	$tpl->parseConcatDynamic('row');
        	$rs->MoveNext();
        }

	 $sqld = "SELECT name_formal, did FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal";
        $rsp = $base->dbQuery($sqld);

		$sqld = "SELECT a.nama, a.pid
				FROM list_dokter a, emp b, doctor_dept c, department d
				WHERE b.pid = a.pid AND c.empid = b.empid AND d.did = c.did AND d.dept_code IN ('ugd', 'ponek')
				GROUP BY a.nama, a.pid
				ORDER BY a.nama";
		$rsd = $base->dbQuery($sqld);

	$sqlkp = "SELECT 'Sembuh' AS name, 'sembuh' AS id UNION
				SELECT 'Dirujuk' AS name, 'rujuk' AS id UNION
				SELECT 'Meninggal Di UGD' AS name, 'dead' AS id UNION
				SELECT 'DOA' AS name, 'doa' AS id UNION
				SELECT 'Pulang Paksa' AS name, 'pulang_paksa' AS id UNION
				SELECT 'Rawat Inap' AS name, 'inpatient' AS id UNION
				SELECT 'Tidak Tahu' AS name, 'tidak_tahu' AS id UNION
        SELECT 'Atas Permintaan Sendiri' AS name, 'aps' AS id UNION
        SELECT 'Berobat Jalan' AS name, 'berobat_jalan' AS id UNION
				SELECT 'Masih Dirawat' AS name, 'rawat' AS id
				ORDER BY name";
        $rskp = $base->dbQuery($sqlkp);

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'         => $base->getLang('Rekapitulasi Pasien Per IGD'),
            'PERIODE'		=> $base->getLang('Periode'),
            'VTGL1'         => $tgl1,
            'VTG1'         	=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'         => $tgl2,
            'VTG2'         	=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
	    'CBDEPT'		=> $rsp->GetMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
            'VDEPT2'		=> $did ? $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$did) : "SEMUA",
            'DOK'         	=> $base->getLang('Dokter'),
            'CBDOK'         => $rsd->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox" id="doctor_id"'),
            'VDOKH'         => $doctor_id ? $this->_get_doctor_name($base, $doctor_id) : 'SEMUA',
	    'CBKET_PULANG'	=> $rskp->getMenu2('reg_status', $reg_status, true, false, 0, 'class="textbox" id="reg_status"'),
            'TGL_REG'       => $base->getLang('Tgl Reg'),
            'JAM_REG'       => $base->getLang('Jam Reg'),
            'STAT_PASIEN'	=> $base->getLang('Status Pasien'),
            'NO_RM'         => $base->getLang('No. RM'),
            'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
            'AGE'         	=> $base->getLang('Umur'),
            'DEPT'         	=> $base->getLang('Department'),
            'DIAG'         	=> $base->getLang('Diagnosa'),
            'KET_PULANG'	=> $base->getLang('Keterangan Pulang'),
            'NEW'         	=> $base->getLang('Baru'),
            'OLD'         	=> $base->getLang('Lama'),
            'KODE'         	=> $base->getLang('Kode'),
            'NAMA'         	=> $base->getLang('Nama'),
            'SID'           => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/  

		function sub_pop_alert_tindak_lanjut_igd($base) /*{{{*/
		{
			$is_excel = $this->get_var('mode') == 'is_excel';
			$is_print = $this->get_var('mode') == 'is_print';
			if ($is_excel)
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=list_tindak_lanjut_igd.xls');
				$tpl = $base->_get_tpl('pop_alert_tindak_lanjut_igd_prn.html');

				$filename   = $base->kcfg['basedir']."/images/style.css";
				$fd         = fopen ($filename, "r");
				$css        = fread ($fd, filesize ($filename));
				fclose ($fd);

				$tpl->assign('STYLE.CSS', $css);
				$this->no_format_money = true;

				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign('XLSHIDE', '');
				$tpl->assign('XLSHIDE_2', '');

				$this->no_format_money = true;
			} elseif ($is_print) {
				$tpl = $base->_get_tpl('pop_alert_tindak_lanjut_igd_prn.html');
			} else {
				$tpl = $base->_get_tpl('pop_alert_tindak_lanjut_igd.html');
			}

			$base->db->setFetchMode(ADODB_FETCH_ASSOC);
			$sql = "SELECT a.regpid, format_rm(a.pid) AS norm, a.no_reg, c.name_real AS nama_pasien,
					get_age_tera(c.date_birth) AS umur, get_name(a.doctor_id) AS dpjp,
					to_char(a.reg_date, 'DD-MM-YYYY HH:MI') AS reg_date,
					get_duration_tera(a.reg_date) AS reg_duration, a.pid
				FROM regpatient a
				LEFT JOIN regpatient b ON a.regpid = b.referral_registration
				LEFT JOIN person c ON a.pid = c.pid
				WHERE 1=1
					AND a.is_discharged IS NOT TRUE
					AND a.current_dept_nr = 18
					AND (EXTRACT(EPOCH FROM (now() - a.reg_date))::INTEGER / 3600) > 6
				GROUP BY a.regpid, c.pid
				HAVING COUNT(b.regpid) < 1
				ORDER BY a.regpid";
			$rs = $base->dbQuery($sql);
			$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

			$tpl->defineDynamicBlock(array('row'));

			if ($rs->EOF) {
				$tpl->assign('row', '<tr><td align="center" colspan="99">Tidak ada data untuk ditampilkan...</td></tr>');
			}

			$no = 1;
			while(!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'no' => $no++,
				));
				$tpl->assignDynamic('row', $rs->fields);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$tpl->assign(array(
				'TITLE' => 'List Pasien IGD Lebih Dari 6 Jam dan Belum Discharged / Lanjut Rawat Inap',
			));

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_triase_igd($base)
		{
			// Handle export modes
			$is_excel = $this->get_var('mode') == 'is_excel';
			$is_print = $this->get_var('mode') == 'is_print';
			
			if ($is_excel) {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=triase_list.xls');
				$tpl = $base->_get_tpl('triase_igd_prn.html');
				
				$filename = $base->kcfg['basedir']."/images/style.css";
				$fd = fopen($filename, "r");
				$css = fread($fd, filesize($filename));
				fclose($fd);
				
				$tpl->assign('STYLE.CSS', $css);
				$this->no_format_money = true;
				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign('XLSHIDE', '');
				$tpl->assign('XLSHIDE_2', '');
			} elseif ($is_print) {
				$tpl = $base->_get_tpl('triase_igd_prn.html');
				$this->info_rs($base, $tpl);
			} else {
				$tpl = $base->_get_tpl('triase_igd.html');
			}

			// Parse untuk dynamic blocks
			$tpl->defineDynamicBlock(array('row_belum_triase', 'row_sudah_triase'));
			
			$dp = new dateparse;
			
			// Get filter parameters
			$nama = trim($this->get_var('srcnama', ''));
			$pid = trim($this->get_var('srcrm', ''));
			$nik = trim($this->get_var('cari_nik', ''));
			$start = $this->get_var('tgl1', date('01-m-Y'));
			$end = $this->get_var('tgl2', date('d-m-Y'));
			$status_triase = $this->get_var('status_triase', ''); // belum, sudah, all
			$doctor_id = $this->get_var('doctor_id', '');
			
			// Parse RM
			$mypid = str_replace("9000-", "", $pid);
			$pid2 = preg_replace("/\D/", "", $mypid);
			
			if ($pid2 > 2147483647) {
				die('<script language="javascript">
					alert("'.$base->getLang('Masukkan No. RM dengan benar !').'");
					window.location.replace("?mod=triase_igd&'.MYSID.'");
				</script>');
			}

			// Build SQL conditions
			$addSQL = "";
			
			if ($nama != '') {
				$addSQL .= " AND LOWER(p.name_real) LIKE LOWER('%".$nama."%') ";
			}
			
			if ($pid != '') {
				$addSQL .= " AND r.pid = '".$pid2."'";
			}
			
			if ($nik != '') {
				$addSQL .= " AND pt.nik LIKE '%".$nik."%'";
			}
			
			if ($start != '') {
				$w_date = " AND DATE(pt.waktu_kedatangan) BETWEEN 
							TO_DATE('".$start."', 'DD-MM-YYYY') AND 
							TO_DATE('".$end."', 'DD-MM-YYYY')";
			} else {
				$w_date = " AND DATE(pt.waktu_kedatangan) <= TO_DATE('".$end."', 'DD-MM-YYYY')";
			}
			
			if ($doctor_id != '') {
				$addSQL .= " AND pt.doctor_id = '".$doctor_id."'";
			}

			// Get doctor list for dropdown
			/*$sql_doctors = "SELECT pid, name_real FROM person WHERE is_doctor IS TRUE ORDER BY name_real";
			$rs_doctors = $base->dbQuery($sql_doctors);
			$doctor_list = array();
			while (!$rs_doctors->EOF) {
				$doctor_list[$rs_doctors->fields['pid']] = $rs_doctors->fields['name_real'];
				$rs_doctors->movenext();
			}*/

			$sql_cb = "SELECT name_real, pid AS doc_id FROM person WHERE is_doctor IS TRUE ORDER BY name_real";
			$rs_cb = $base->dbQuery($sql_cb);

			// Parameter getmenu2: name, default_value, show_empty_option, multiple, size, extra_attributes
			$cmbdoc = $rs_cb->getmenu2('doctor_id', $doctor_id, true, false, 0, 'id="doctor_id" class="textbox" style="width:100%;"');

			$rs_cb2      = $base->dbQuery($sql_cb);
    		$cmbdoc_modal = $rs_cb2->getmenu2('modal_add_doctor_id', '', true, false, 0,'id="modal_add_doctor_id" class="textbox" style="width:100%;"');

			// Main SQL - Belum Triase
			$sql_belum = "SELECT 
							pt.ptrid, 
							pt.pid, 
							pt.regpid, 
							pt.triase_id,
							pt.nik,
							pt.name_real,
							pt.jenis_kelamin,
							pt.tahun_lahir,
							pt.umur,
							pt.waktu_kedatangan,
							COALESCE(p.name_real, pt.name_real) as nama_lengkap,
							COALESCE(d.name_real, '') as nama_dokter,
							pt.is_triase,
							pt.create_time,
							r.no_reg,
							r.status as status_regpid
						FROM patient_triase pt
						LEFT JOIN person p ON pt.pid = p.pid
						LEFT JOIN person d ON pt.doctor_id = d.pid
						LEFT JOIN regpatient r ON pt.regpid = r.regpid
						WHERE pt.is_triase = FALSE
						AND pt.tahun_lahir IS NOT NULL
						$w_date
						$addSQL
						ORDER BY pt.waktu_kedatangan DESC";

			// Main SQL - Sudah Triase

			$sql_sudah = "SELECT 
                pt.ptrid, 
                pt.pid, 
                pt.regpid, 
                pt.triase_id,
                pt.nik,
                pt.name_real,
                pt.jenis_kelamin,
                pt.tahun_lahir,
                pt.umur,
                pt.waktu_kedatangan,
                COALESCE(p.name_real, pt.name_real) as nama_lengkap,
                COALESCE(d.name_real, '') as nama_dokter,
                pt.is_triase,
                pt.create_time,
                pt.triase_label,
                pt.kategori_ats,
                r.no_reg,
                r.status as status_regpid
            FROM patient_triase pt
            LEFT JOIN person p ON pt.pid = p.pid
            LEFT JOIN person d ON pt.doctor_id = d.pid
            LEFT JOIN regpatient r ON pt.regpid = r.regpid
            WHERE pt.is_triase IS TRUE
            AND pt.tahun_lahir IS NOT NULL
            $w_date
            $addSQL
            ORDER BY pt.waktu_kedatangan DESC";

			$sql_sudah_old = "SELECT 
							pt.ptrid, 
							pt.pid, 
							pt.regpid, 
							pt.triase_id,
							pt.nik,
							pt.name_real,
							pt.jenis_kelamin,
							pt.tahun_lahir,
							pt.umur,
							pt.waktu_kedatangan,
							COALESCE(p.name_real, pt.name_real) as nama_lengkap,
							COALESCE(d.name_real, '') as nama_dokter,
							pt.is_triase,
							pt.create_time,
							r.no_reg,
							r.status as status_regpid
						FROM patient_triase pt
						LEFT JOIN person p ON pt.pid = p.pid
						LEFT JOIN person d ON pt.doctor_id = d.pid
						LEFT JOIN regpatient r ON pt.regpid = r.regpid
						WHERE pt.is_triase IS TRUE
						AND pt.tahun_lahir IS NOT NULL
						$w_date
						$addSQL
						ORDER BY pt.waktu_kedatangan DESC";

			// Execute queries
			//if ($is_excel || $is_print) {
				$rs_belum = $base->dbQuery($sql_belum);
				$rs_sudah = $base->dbQuery($sql_sudah);
			/*} else {
				// With pagination
				$p = new TeraNavbar($base, 'row');
				$maxnum = 20;
				$rs_belum = $p->Execute($sql_belum, $maxnum, $maxnum);
				$rs_sudah = $p->Execute($sql_sudah, $maxnum, $maxnum);
				
				$links = $p->getlinks("all", "on");
				$l = "";
				for ($y = 0; $y < count($links); $y++) {
					$l .= $links[$y];
				}
				$tpl->assign('PREVNEXT', $l);
			} */

			// Count totals
			$sql_count_all = "SELECT COUNT(*) as total FROM patient_triase pt WHERE pt.tahun_lahir IS NOT NULL";
			$sql_count_belum = "SELECT COUNT(*) as total FROM patient_triase pt WHERE pt.is_triase = FALSE AND pt.tahun_lahir IS NOT NULL";
			$sql_count_sudah = "SELECT COUNT(*) as total FROM patient_triase pt WHERE pt.is_triase = TRUE AND pt.tahun_lahir IS NOT NULL";
			
			$count_all = $base->dbGetOne($sql_count_all);
			$count_belum = $base->dbGetOne($sql_count_belum);
			$count_sudah = $base->dbGetOne($sql_count_sudah);

			// Assign template variables
			$tpl->assign(array(
				'MSG' => $base->getLang("Triase IGD"),
				'TOTAL_COUNT' => $count_all,
				'TOTAL_BELUM_TRIASE' => $count_belum,
				'TOTAL_SUDAH_TRIASE' => $count_sudah,
				'PERIODE' => $base->getLang('Periode'),
				'NAMA' => $base->getLang('Nama'),
				'NIK' => $base->getLang('NIK'),
				'RM' => $base->getLang('No RM'),
				'DOKTER' => $base->getLang('Petugas yang Menangani'),
				'CARI' => $base->getLang('Cari'),
				'RESET' => $base->getLang('Reset'),
				'BUAT_TRIASE' => $base->getLang('Buat Triase'),
				'EDIT' => $base->getLang('Edit'),
				'HAPUS' => $base->getLang('Hapus'),
				'VACT' => '?mod=triase_igd&'.MYSID,
				'srcnama' => $nama,
				'srcrm' => $pid,
				'cari_nik' => $nik,
				'tgl1' => $start,
				'tgl2' => $end,
				'DOKTER' => $base->getLang('Dokter'),
    			'CMBDOC' => $cmbdoc,
				'CMBDOC_MODAL' => $cmbdoc_modal,
				//'DOCTOR_LIST' => json_encode($doctor_list),
			));

			// Process Belum Triase rows
			$no = 1;
			if ($rs_belum->EOF) {
				$tpl->assign('row_belum_triase', '<tr><td colspan="6" class="text-center">Tidak ada data</td></tr>');
			} else {
				while (!$rs_belum->EOF) {
					$umur = !empty($rs_belum->fields['umur']) ? $rs_belum->fields['umur'] : '-';
					$label_color = 'secondary'; // Default
					$triase_text = $rs_sudah->fields['triase_label'] ? strtoupper($rs_sudah->fields['triase_label']) : '-';

					switch(strtolower($rs_sudah->fields['triase_label'])) {
						case 'merah':  $label_color = 'danger';  break;
						case 'kuning': $label_color = 'warning'; break;
						case 'hijau':  $label_color = 'success'; break;
						case 'hitam':  $label_color = 'dark';    break;
					}
					
					$tpl->assignDynamic('row_belum_triase', array(
						'NO' => $no,
						'WAKTU_KEDATANGAN' => date('d-m-Y H:i', strtotime($rs_belum->fields['waktu_kedatangan'])),
						'NAMA' => $rs_belum->fields['nama_lengkap'],
						'NIK' => $rs_belum->fields['nik'] ? $rs_belum->fields['nik'] : '-',
						'UMUR' => $umur,
						'TAHUN_LAHIR' => $rs_belum->fields['tahun_lahir'] ? $rs_belum->fields['tahun_lahir'] : '-',
						'DOKTER' => $rs_belum->fields['nama_dokter'] ? $rs_belum->fields['nama_dokter'] : '-',
						'PTRID' => $rs_belum->fields['ptrid'],
						'PID' => $rs_belum->fields['pid'] ? $rs_belum->fields['pid'] : '',
						'REGPID' => $rs_belum->fields['regpid'] ? $rs_belum->fields['regpid'] : '',
						'TRIASE_ID' => $rs_belum->fields['triase_id'],
						'SID' => MYSID,
					));
					
					$tpl->parseConcatDynamic('row_belum_triase');
					$rs_belum->movenext();
					$no++;
				}
			}

			// Process Sudah Triase rows
			$no = 1;
			if ($rs_sudah->EOF) {
				$tpl->assign('row_sudah_triase', '<tr><td colspan="7" class="text-center">Tidak ada data</td></tr>');
			} else {
				while (!$rs_sudah->EOF) {
					$umur        = !empty($rs_sudah->fields['umur']) ? $rs_sudah->fields['umur'] : '-';
					$label_color = 'secondary';
					$triase_text = $rs_sudah->fields['triase_label']
						? strtoupper($rs_sudah->fields['triase_label']) : '-';

					switch (strtolower($rs_sudah->fields['triase_label'])) {
						case 'merah':  $label_color = 'danger';  break;
						case 'kuning': $label_color = 'warning'; break;
						case 'hijau':  $label_color = 'success'; break;
						case 'hitam':  $label_color = 'dark';    break;
					}

					// BUG 6: Pasien DOA (hitam) → tombol edit dikunci
					$is_doa = (strtolower($rs_sudah->fields['triase_label']) === 'hitam');

					if ($is_doa) {
						$edit_btn = '<button class="btn-icon btn-edit" title="DOA — tidak dapat diedit"
										style="opacity:0.4;cursor:not-allowed;" disabled>
										<i class="fas fa-edit"></i>
									</button>';
					} else {
						$edit_btn = '<button class="btn-icon btn-edit" title="Edit"
										onclick="openModalTriase(' . $rs_sudah->fields['ptrid'] . ', null, null)">
										<i class="fas fa-edit"></i>
									</button>';
					}

					
					$tpl->assignDynamic('row_sudah_triase', array(
						'NO' => $no,
						'WAKTU_KEDATANGAN' => date('d-m-Y H:i', strtotime($rs_sudah->fields['waktu_kedatangan'])),
						'NAMA' => $rs_sudah->fields['nama_lengkap'],
						'NIK' => $rs_sudah->fields['nik'] ? $rs_sudah->fields['nik'] : '-',
						'UMUR' => $umur,
						'TAHUN_LAHIR' => $rs_sudah->fields['tahun_lahir'] ? $rs_sudah->fields['tahun_lahir'] : '-',
						'DOKTER' => $rs_sudah->fields['nama_dokter'] ? $rs_sudah->fields['nama_dokter'] : '-',
						'PTRID' => $rs_sudah->fields['ptrid'],
						'PID' => $rs_sudah->fields['pid'] ? $rs_sudah->fields['pid'] : '',
						'REGPID' => $rs_sudah->fields['regpid'] ? $rs_sudah->fields['regpid'] : '',
						'TRIASE_ID' => $rs_sudah->fields['triase_id'],
						'TRIASE_LABEL' => $rs_sudah->fields['triase_label'] ? strtoupper($rs_sudah->fields['triase_label']) : '-',
    					'KATEGORI_ATS' => $rs_sudah->fields['kategori_ats'] ? $rs_sudah->fields['kategori_ats'] : '-',
						'TRIASE_BADGE' => '<span class="badge-triase badge-'.$label_color.'"> </span>',
						'EDIT_BTN'        => $edit_btn,
						'SID' => MYSID,
					));
					
					$tpl->parseConcatDynamic('row_sudah_triase');
					$rs_sudah->movenext();
					$no++;
				}
			}

			$this->tpl = $tpl;
		}

		function sub_handle_triase_actions($base)
		{
			$action = $this->get_var('action', '');
			
			header('Content-Type: application/json');
			
			switch ($action) {
				case 'add_patient':
					return $this->handle_add_patient($base);
					break;
					
				case 'save_triase':
					return $this->handle_save_triase($base);
					break;
					
				case 'delete_patient':
					return $this->handle_delete_patient($base);
					break;
					
				case 'get_form':
					return $this->handle_get_form($base);
					break;
				
				case 'get_data':
					return $this->handle_get_data($base);
					break;
					
				default:
					echo json_encode(['success' => false, 'message' => 'Action tidak dikenali']);
					break;
			}
		}

		/**
		 * Handle Tambah Pasien Baru
		 */
		function handle_add_patient($base)
		{
			//$base->db->debug=true;
			$nama_pasien = $this->get_var('nama_pasien', '');
			$nik = $this->get_var('nik', '');
			$jenis_kelamin = $this->get_var('jenis_kelamin', '');
			$tahun_lahir = $this->get_var('tahun_lahir', '');
			$doctor_id = (int)$this->get_var('doctor_id', 0);
			$keterangan = $this->get_var('keterangan', '');
			
			// Validasi
			if (empty($nama_pasien)) {
				echo json_encode(['success' => false, 'message' => 'Nama pasien tidak boleh kosong']);
				return;
			}
			
			if (empty($nik)) {
				echo json_encode(['success' => false, 'message' => 'NIK tidak boleh kosong']);
				return;
			}
			
			if (empty($tahun_lahir)) {
				echo json_encode(['success' => false, 'message' => 'Tahun lahir tidak boleh kosong']);
				return;
			}
			
			// Generate triase_id
			$alid_triase = $base->dbGetOne("SELECT \"data\" FROM configs_rs WHERE confname='alid_triase' LIMIT 1");
			if (!$alid_triase) {
				$alid_triase = 561; // default
			}

			//cek apakah mempunyai RM
			$check_pid = $base->dbGetOne("SELECT pid FROM person WHERE nat_id_nr = '$nik' LIMIT 1");
			
			// Get next sequence
			$current_prefix = 'TRIASE-' . date('Ym') . '-';
			$sql_check = "SELECT MAX(triase_id) FROM patient_triase WHERE triase_id LIKE '$current_prefix%'";
			$last_id = $base->dbGetOne($sql_check);

			if ($last_id) {
				// Ambil 4 digit terakhir, ubah ke integer, lalu tambah 1
				$last_number = (int)substr($last_id, -4);
				$next_number = $last_number + 1;
			} else {
				$next_number = 1;
			}

			$triase_id = $current_prefix . str_pad($next_number, 4, '0', STR_PAD_LEFT);
			
			// Hitung umur
			$tahun_sekarang = date('Y');
			$umur = $tahun_sekarang - $tahun_lahir;

			if(empty($check_pid)) {
				$check_pid = "null";
			}
			
			// Insert ke patient_triase
			$sql = "INSERT INTO patient_triase (
						nik,
						pid,
						name_real,
						jenis_kelamin,
						tahun_lahir,
						umur,
						triase_id,
						doctor_id,
						waktu_kedatangan,
						is_triase,
						create_id,
						create_time
					) VALUES (
						'" . $nik . "',
						" . $check_pid . ",
						'" . $nama_pasien . "',
						'" . $jenis_kelamin . "',
						'" . $tahun_lahir . "',
						'" . $umur . "',
						'" . $triase_id . "',
						" . ($doctor_id ? $doctor_id : 0) . ",
						NOW(),
						FALSE,
						" . $_SESSION['userdata']->pid . ",
						NOW()
					)
					RETURNING ptrid";
			/*if ($base->db->debug=true) {
				myprint_r($doctor_id);
				die($sql);
			}*/
			
			$rs = $base->dbQuery($sql);
			
			if (!$rs->EOF) {
				$ptrid = $rs->fields['ptrid'];
				
				echo json_encode([
					'success' => true,
					'message' => 'Pasien berhasil ditambahkan',
					'ptrid' => $ptrid,
					'triase_id' => $triase_id,
					'pid' => $check_pid,
					'regpid' => null
				]);
			} else {
				echo json_encode(['success' => false, 'message' => 'Gagal menambahkan pasien']);
			}
			exit;
		}

		/**
		 * Handle Simpan Triase
		 */

		function handle_save_triase($base)
		{
			//$base->db->debug=true;
			$ptrid = $this->get_var('ptrid', '');
			$regpid = $this->get_var('regpid', '');
			$pid = $this->get_var('pid', '');
			
			$triase_kategori = (int)$this->get_var('triase_kategori', 0);
			$triase_label = $this->get_var('triase_label', 'unknown');
		
			// Handle undefined atau empty values
			$raw_regpid = $this->get_var('regpid', '');
			$raw_pid = $this->get_var('pid', '');
			
			$regpid = ($raw_regpid === 'undefined' || $raw_regpid === '') ? 'NULL' : (int)$raw_regpid;
			$pid = ($raw_pid === 'undefined' || $raw_pid === '') ? 'NULL' : (int)$raw_pid;
			
			// Tangkap data JSON
			$data_json = isset($_POST['data_json']) ? $_POST['data_json'] : '';
			
			// Tentukan ALID (ID Master Askep untuk Form Triase)
			$alid_triase = 478; // Sesuaikan dengan master data Anda
			
			// Validasi
			if (empty($ptrid) || empty($data_json)) {
				echo json_encode(['success' => false, 'message' => 'PTRID atau Data Form tidak boleh kosong']);
				return;
			}
			
			// Ambil vital signs dari form
			$bp_sistol  = $this->get_var('dewasa_bp',      '');  // TD Sistol
			$bp_diastol = $this->get_var('dewasa_bp_dias', '');  // TD Diastol
			$nadi       = $this->get_var('dewasa_pr',      '');  // Heart Rate / Nadi
			$respirasi  = $this->get_var('dewasa_rr',      '');  // Respiratory Rate
			$suhu       = $this->get_var('dewasa_suhu',    '');  // Temperature
			$spo2       = $this->get_var('dewasa_spo2',    '');  // SpO2
			
			// GCS (jika ada di form)
			$gcs_e = $this->get_var('gcs_e', '0');
			$gcs_v = $this->get_var('gcs_v', '0');
			$gcs_m = $this->get_var('gcs_m', '0');
			$gcs_total = (int)$gcs_e + (int)$gcs_v + (int)$gcs_m;
			
			// ═══════════════════════════════════════════════════════════
			// 1. Buat ADLID Baru dari Sequence PostgreSQL
			// ═══════════════════════════════════════════════════════════
			$adlid = $base->dbGetOne("SELECT nextval('askep_data_list_adlid_seq') as adlid");
			
			// ═══════════════════════════════════════════════════════════
			// 2. Insert Record ke askep_data_list
			// ═══════════════════════════════════════════════════════════
			$rs_askep = $base->dbQuery("SELECT * FROM askep_data_list WHERE 1 = 2");
			
			$rec_askep = array(
				'adlid'     => $adlid,
				'alid'      => $alid_triase,
				'regpid'    => $regpid === 'NULL' ? null : $regpid,
				'pid'       => $pid === 'NULL' ? null : $pid,
				'data_json' => $data_json,
				'tanggal'   => 'NOW()',
				'create_id' => $_SESSION['userdata']->pid,
				'is_final'  => 't'
			);
		
			$sql_askep = $base->db->GetInsertSQL($rs_askep, $rec_askep);
			$base->dbQuery($sql_askep);
			
			// ═══════════════════════════════════════════════════════════
			// 3. Cek & Insert Vital Signs (Sesuaikan dengan logic Anda)
			// ═══════════════════════════════════════════════════════════
			$sql_check_vital = "SELECT pvsid FROM patient_vital_signs 
								WHERE reff_triase_ptrid::int = '" . $ptrid . "'
								ORDER BY entry_time DESC LIMIT 1";
			$pvsid = $base->dbGetOne($sql_check_vital);
			
			if (!$pvsid) {
				// Pastikan nilai default bukan 'NULL' string
				$val_regpid = ($regpid === 'NULL' || empty($regpid)) ? 'NULL' : (int)$regpid;
				$val_pid = ($pid === 'NULL' || empty($pid)) ? 'NULL' : (int)$pid;
				
				$gcs = ($gcs_e ? (int)$gcs_e : 0) + ($gcs_v ? (int)$gcs_v : 0) + ($gcs_m ? (int)$gcs_m : 0);
                
                $sql_vital = "INSERT INTO patient_vital_signs (
								regpid,
								pid,
								bp,
								bp_diastolik,
								pr,
								rr,
								temperature,
								spo2,
								gcse,
								gcsv,
								gcsm,
								gcs,
								reff_triase_ptrid,
								entry_by,
								entry_time
							) VALUES (
								" . $val_regpid . ",
								" . $val_pid    . ",
								'" . $bp_sistol  . "',
								'" . $bp_diastol . "',
								'" . $nadi       . "',
								'" . $respirasi  . "',
								'" . $suhu       . "',
								'" . $spo2       . "',
								'" . $gcs_e      . "',
								'" . $gcs_v      . "',
								'" . $gcs_m      . "',
								'" . $gcs        . "',
								'" . $ptrid      . "',
								"  . $_SESSION['userdata']->pid . ",
								NOW()
							)";
				
				$base->dbQuery($sql_vital);
			}
			
			// Validasi
			$valid_labels = array('merah', 'kuning', 'hijau', 'hitam');
			if (!in_array($triase_label, $valid_labels)) {
				$triase_label = 'unknown';
			}

			// Tentukan kategori ATS text
			$kategori_ats_text = '';
			switch($triase_label) {
				case 'merah':
					$kategori_ats_text = 'RESUSITASI / EMERGENCY';
					break;
				case 'kuning':
					$kategori_ats_text = 'URGENT';
					break;
				case 'hijau':
					$kategori_ats_text = 'NON-URGENT';
					break;
				case 'hitam':
					$kategori_ats_text = 'DOA';
					break;
			}
			
			// UPDATE dengan tambahan kolom label
			$sql_update = "UPDATE patient_triase SET
							is_triase = TRUE,
							adlid = '" . $adlid . "',
							triase_label = '" . $triase_label . "',
							kategori_ats = '" . $kategori_ats_text . "',
							modify_id = " . $_SESSION['userdata']->pid . ",
							modify_time = NOW()
						WHERE ptrid = '" . $ptrid . "'";
			
			$base->dbQuery($sql_update);
			
			// ═══════════════════════════════════════════════════════════
			// 5. Response Success dengan info label
			// ═══════════════════════════════════════════════════════════
			echo json_encode([
				'success' => true,
				'message' => 'Triase berhasil disimpan',
				'ptrid' => $ptrid,
				'adlid' => $adlid,
				'label' => $triase_label,
				'label_display' => $label_display,
				'kategori_ats' => $kategori_ats
			]);
			exit;
		}

		function handle_save_triase_old($base)
		{
			//$base->db->debug=true;
			$ptrid = $this->get_var('ptrid', '');
			$regpid = $this->get_var('regpid', '');
			$pid = $this->get_var('pid', '');

			$regpid = ($raw_regpid === 'undefined' || $raw_regpid === '') ? 'NULL' : (int)$raw_regpid;
    		$pid = ($raw_pid === 'undefined' || $raw_pid === '') ? 'NULL' : (int)$raw_pid;
			
			// Tangkap data JSON (gunakan $_POST langsung jika fungsi get_var memfilter string JSON)
			$data_json = isset($_POST['data_json']) ? $_POST['data_json'] : '';
			
			// Tentukan ALID (ID Master Askep untuk Form Triase). 
			// Sesuaikan ID ini dengan master data di tabel askep_list milik Anda
			$alid_triase = 629; // Contoh ID, mohon disesuaikan
			
			// Validasi
			if (empty($ptrid) || empty($data_json)) {
				echo json_encode(['success' => false, 'message' => 'PTRID atau Data Form tidak boleh kosong']);
				return;
			}
			
			/* 
			* Blok pengambilan var satuan (jenis_kasus, jenis_triase, dll) 
			* tetap bisa dibiarkan di sini JIKA Anda masih memakainya 
			* untuk insert ke patient_vital_signs. 
			*/
			$tekanan_darah = $this->get_var('dewasa_bp', '') . '/' . $this->get_var('dewasa_bp_dias', '');
			$nadi = $this->get_var('dewasa_pr', '');
			$respirasi = $this->get_var('dewasa_rr', '');
			$suhu = $this->get_var('dewasa_suhu', '');
			$spo2 = $this->get_var('dewasa_spo2', '');
			$gcs_e = $this->get_var('gcs_e', ''); // Sesuaikan name input form
			$gcs_v = $this->get_var('gcs_v', '');
			$gcs_m = $this->get_var('gcs_m', '');
			$kesadaran = $this->get_var('kesadaran', '');
			
			// 1. Buat ADLID Baru dari Sequence PostgreSQL
			$adlid = $base->dbGetOne("SELECT nextval('askep_data_list_adlid_seq') as adlid");
			
			// 2. Insert Record ke askep_data_list
			$rs_askep = $base->dbQuery("SELECT * FROM askep_data_list WHERE 1 = 2");
    
			$rec_askep = array(
				'adlid'     => $adlid,
				'alid'      => $alid_triase,
				'regpid'    => $regpid === 'NULL' ? null : $regpid, // Pakai tipe data native null agar ADOdb paham
				'pid'       => $pid === 'NULL' ? null : $pid,
				'data_json' => $data_json,
				'tanggal'   => 'NOW()',
				'create_id' => $_SESSION['userdata']->pid,
				'is_final'  => 't'
			);

			// GetInsertSQL akan otomatis mengubah format array menjadi query INSERT yang aman dari error kutip
			$sql_askep = $base->db->GetInsertSQL($rs_askep, $rec_askep);
			$base->dbQuery($sql_askep);
					
			// 3. Cek & Insert Vital Signs (Menyesuaikan logic bawaan Anda)
			$sql_check_vital = "SELECT pvs.pvsid FROM patient_vital_signs pvs 
								INNER JOIN patient_triase pt ON pvs.reff_triase_ptrid::int = pt.ptrid
								WHERE pt.ptrid = '" . $ptrid . "'
								ORDER BY pvs.entry_time DESC LIMIT 1";
			$pvid = $base->dbGetOne($sql_check_vital);
			
			if (!$pvid) {
                // Pastikan nilai default regpid dan pid bukan 'NULL' string, tapi angka 0 jika kosong
                // (Sesuaikan dengan logic regpid/pid di aplikasi Anda)
                $val_regpid = ($regpid === 'NULL' || empty($regpid)) ? 'NULL' : (int)$regpid;
            	$val_pid = ($pid === 'NULL' || empty($pid)) ? 'NULL' : (int)$pid;

                $gcs = ($gcs_e ? (int)$gcs_e : 0) + ($gcs_v ? (int)$gcs_v : 0) + ($gcs_m ? (int)$gcs_m : 0);
                
                $sql_vital = "INSERT INTO patient_vital_signs (
                                regpid,
                                pid,
                                bp,
                                bp_diastolik,
                                pr,
                                rr,
                                temperature,
                                spo2,
                                gcse,
                                gcsv,
                                gcsm,
                                gcs,
                                reff_triase_ptrid,
                                entry_by,
                                entry_time
                            ) VALUES (
                                " . $val_regpid . ",
                                " . $val_pid . ",
                                '" . $this->get_var('dewasa_bp', '') . "',
                                '" . $this->get_var('dewasa_bp_dias', '') . "',
                                '" . $nadi . "',
                                '" . $respirasi . "',
                                '" . $suhu . "',
                                '" . $spo2 . "',
                                '" . $gcs_e . "',
                                '" . $gcs_v . "',
                                '" . $gcs_m . "',
                                '" . $gcs . "',
                                '" . $ptrid . "',
                                " . $_SESSION['userdata']->pid . ",
                                NOW()
                            )";
				
				$base->dbQuery($sql_vital);
			}
			
			// 4. Update patient_triase, selipkan adlid yang baru terbentuk
			$sql_update = "UPDATE patient_triase SET
							is_triase = TRUE,
							adlid = '" . $adlid . "',
							modify_id = " . $_SESSION['userdata']->pid . ",
							modify_time = NOW()
						WHERE ptrid = '" . $ptrid . "'";
			
			$base->dbQuery($sql_update);
			
			echo json_encode([
				'success' => true,
				'message' => 'Triase berhasil disimpan',
				'ptrid' => $ptrid,
				'adlid' => $adlid
			]);
			exit;
		}

		/**
		 * Handle Hapus Patient
		 */
		function handle_delete_patient($base)
		{
			//$base->db->debug=true;
			$ptrid = $this->get_var('ptrid', '');
			
			if (empty($ptrid)) {
				echo json_encode(['success' => false, 'message' => 'PTRID tidak boleh kosong']);
				return;
			}
			
			// Check apakah pasien sudah triase
			$is_triase = $base->dbGetOne("SELECT is_triase FROM patient_triase WHERE ptrid = '" . $ptrid . "' AND is_triase IS TRUE LIMIT 1");
			
			if ($is_triase) {
				echo json_encode(['success' => false, 'message' => 'Tidak dapat menghapus pasien yang sudah triase']);
				return;
			}
			
			// Delete vital signs yang terkait
			$base->dbQuery("DELETE FROM patient_vital_signs WHERE reff_triase_ptrid = '" . $ptrid . "'");
			
			// Delete patient_triase
			$sql = "DELETE FROM patient_triase WHERE ptrid = '" . $ptrid . "'";
			$result = $base->dbQuery($sql);
			
			if($result) {
				echo json_encode([
					'success' => true,
					'message' => 'Pasien berhasil dihapus'
				]);
			} else {
				echo json_encode(['success' => false, 'message' => 'Gagal menghapus dari database']);
			}
			exit;
		}

		/**
		 * Handle Get Form Triase
		 */
		function handle_get_form($base)
		{
			$ptrid = $this->get_var('ptrid', '');

			if (empty($ptrid)) {
				echo json_encode(['success' => false, 'message' => 'PTRID tidak boleh kosong']);
				return;
			}

			$tpl = $base->_get_tpl('form_triase.html');

			// 3. Ambil Data Pasien
			$sql = "SELECT 
						pt.*,
						COALESCE(d.name_real, '') AS nama_dokter_triase
					FROM patient_triase pt
					LEFT JOIN person d ON pt.doctor_id = d.pid
					WHERE pt.ptrid = '" . $ptrid . "'";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF) {
				echo '<p style="color: red;">Data pasien tidak ditemukan</p>';
				return;
			}

			$patient = $rs->fields;

			// 4. Ambil Vital Signs Terbaru
			$sql_vital = "SELECT * FROM patient_vital_signs 
						WHERE reff_triase_ptrid = '" . $ptrid . "' 
						ORDER BY entry_time DESC LIMIT 1";
			$rs_vital = $base->dbQuery($sql_vital);
			
			$vital = array();
			if (!$rs_vital->EOF) {
				$vital = $rs_vital->fields;
			}

			// 5. Ambil data tambahan (Contoh: Nama User dari Session)
			$user_id = $_SESSION['userid'];
			$nama_petugas = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . (int)$user_id);

			// 6. Mapping Data ke Template (Menggunakan Assign)
			$tpl->assign(array(
				'VPTRID'            => $ptrid,
				'VNAMA_PASIEN'      => $patient['name_real'],
				'VNIK'              => $patient['nik'],
				'VJK'               => ($patient['jenis_kelamin'] == 'L' ? 'Laki-Laki' : 'Perempuan'),
				'VTAHUN_LAHIR'      => $patient['tahun_lahir'],
				'VWAKTU_DATANG'     => date('d-m-Y H:i', strtotime($patient['waktu_kedatangan'])),
				'VUMUR'             => $patient['umur'],
				'VPETUGAS_TRIASE'   => $nama_petugas,
				'VWAKTU_TRIASE'     => date('d-m-Y H:i'),
				'VPID'              => $patient['pid'],

				'VDOCTOR_ID'        => $patient['doctor_id'] ? $patient['doctor_id'] : '',
        		'VNAMA_DOKTER'      => $patient['nama_dokter_triase'] ? $patient['nama_dokter_triase'] : '(Dokter tidak dipilih)',
				
				// Data Vital Signs (Jika ada)
				'VTD'               => isset($vital['sbp']) ? $vital['sbp'] : '',
				'VNADI'             => isset($vital['hr']) ? $vital['hr'] : '',
				'VRESPIRASI'        => isset($vital['rr']) ? $vital['rr'] : '',
				'VSUHU'             => isset($vital['temperature']) ? $vital['temperature'] : '',
				'VSPO2'             => isset($vital['spo2']) ? $vital['spo2'] : '',
				'VBB'               => isset($vital['berat_badan']) ? $vital['berat_badan'] : '',
				'VKESADARAN'        => isset($vital['kesadaran']) ? $vital['kesadaran'] : '',
			));

			// 7. Simpan objek template ke properti class (Standar Teramedik)
			$this->tpl = $tpl;
		}

		function handle_get_data($base)
		{
			$ptrid = $this->get_var('ptrid', '');

			if (empty($ptrid)) {
				echo json_encode(['success' => false, 'message' => 'PTRID tidak boleh kosong']);
				return;
			}

			// Ambil data triase + adlid
			$sql = "SELECT pt.*, adl.data_json, adl.adlid
					FROM patient_triase pt
					LEFT JOIN askep_data_list adl ON adl.adlid = pt.adlid::int
					WHERE pt.ptrid = '" . $ptrid . "'
					LIMIT 1";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF) {
				echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
				return;
			}

			$data = $rs->fields;

			// Decode data_json yang tersimpan
			$form_data = [];
			if (!empty($data['data_json'])) {
				$decoded = json_decode($data['data_json'], true);
				if (is_array($decoded)) {
					$form_data = $decoded;
				}
			}

			echo json_encode([
				'success'   => true,
				'ptrid'     => $data['ptrid'],
				'adlid'     => $data['adlid'],
				'is_triase' => $data['is_triase'],
				'form_data' => $form_data
			]);
			exit;
}

		/**
		 * Get User Name by ID
		 */
		function get_user_name($base, $user_id)
		{
			$sql = "SELECT name_real FROM person WHERE pid = '" . $user_id . "' LIMIT 1";
			$name = $base->dbGetOne($sql);
			echo $name ? $name : 'Unknown';
		}
}

function getContents($str, $startDelimiter, $endDelimiter)
  {
    $contents = array();
    $startDelimiterLength = strlen($startDelimiter);
    $endDelimiterLength = strlen($endDelimiter);
    $startFrom = $contentStart = $contentEnd = 0;

    while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
      $contentStart += $startDelimiterLength;
      $contentEnd = strpos($str, $endDelimiter, $contentStart);
      if (false === $contentEnd) {
        break;
      }
      $contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
      $startFrom = $contentEnd + $endDelimiterLength;
    }
    
    return $contents;
  }

?>
