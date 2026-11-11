<?php
/**
 * @author Jaya <jaya_wm@jtk.polban.ac.id>
 * TODO :
 * - setup tarif jenis pemeriksaan
 * - list order assignment
 * @last edited by Adit (a_d_i_t@yahoo.com)
 * TODO : - sub_radiologi_list_order 1/27/2004 10:50
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
//loadClass('modules.person.patient.radiologi');
class radiologi extends modules
//class radiologi extends radiologi
{
	var $tpl 	 = "";
	var $modname = "Radiologi";
	var $pesan 	 = "";
	
	//parameter 'base' is a caller class that extends base class
	function radiologi(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("radiologi: base class not loaded");
    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("radiologi: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','radiologi');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_menu_radiologi ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu.html");

		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Pesan Baru')	=> array('pesan_baru.png', '?is_inp=f&is_bebas=f&is_lab=t&mod=radiologi_order&' . MYSID),
			$base->getLang('Isi Hasil')   	=> array('isi_hasil.png', '?mod=radiologi_list_order&' .MYSID),
			$base->getLang('Cari Hasil')   	=> array('cari_hasil.png', '?mod=radiologi_search_order&cmd=radiologi_search_order&' .MYSID),
			$base->getLang('Laporan ')   	=> array('laporan.png', array(
				$base->getLang('Laporan Harian')					=> '?mod=radiologi_report&cmd=daily_report&' .MYSID,
				$base->getLang('Pemeriksaan Per Item')				=> '?mod=radiologi_report&cmd=item_report&'.MYSID,
				$base->getLang('Lap. Dokter Pengirim') 				=> '?mod=radiologi2&cmd=lap_dokter_rujukan&'.MYSID,
				$base->getLang('Lap. Pasien Perusahaan') 			=> '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
				$base->getLang('Laporan Hapus Pemeriksaan')			=> '?mod=radiologi_report&cmd=report_delete_param&' .MYSID,
				$base->getLang('Laporan 10 Pemeriksaan Terbanyak')	=> '?mod=radiologi_report&cmd=report_10_pemeriksaan_terbanyak&' .MYSID,
				$base->getLang('Laporan Respon Time Radiologi')		=> '?mod=radiologi_report&cmd=respon_rad_report&' .MYSID,
				//$base->getLang('Lap. Penggunaan Film') => '?mod=radiologi_report&cmd=penggunaan_film&'.MYSID,

				$base->getLang('Laporan Pemeriksaan')	=> array('setup.png', array(
					$base->getLang('Laporan Pemeriksaan Per Kunjungan')	=> '?mod=radiologi_report&cmd=rekap_pemeriksaan&jenis_laporan=kunjungan&' .MYSID,
					$base->getLang('Laporan Pemeriksaan Per Item')		=> '?mod=radiologi_report&cmd=rekap_pemeriksaan&jenis_laporan=item&' .MYSID,
				)),

				$base->getLang('Laporan Kunjungan Pasien')	=> '?mod=radiologi_report&cmd=report_kunjungan_pasien&' .MYSID,
        		"<font style='color:red;'>".$base->getLang('Laporan Pemeriksaan (New)')."</font>"       => '?mod=radiologi_report&cmd=report_pemeriksaan_rad_new&' .MYSID, //wakwaw
        		"<font style='color:red;'>".$base->getLang('Lap. Detail Pemeriksaan')."</font>"       => '?mod=rad_report&cmd=detail_pemeriksaan&' .MYSID, //megaloman
        		"<font style='color:red;'>".$base->getLang('Lap. Jumlah Pemeriksaan Per Alat')."</font>"       => '?mod=rad_report&cmd=pemeriksaan_per_alat&' .MYSID, //megaloman
        		"<font style='color:red;'>".$base->getLang('Lap. Jumlah Pengirim')."</font>"       => '?mod=rad_report&cmd=pengirim&' .MYSID, //megaloman
			)),

			$base->getLang('Setup')	=>	array('setup.png', array(
				$base->getLang('Setup Kategori')	=> '?mod=radiologi2&cmd=setup_kategori&from=radiologi&' . MYSID,
				$base->getLang('Setup Parameter')	=> '?mod=radiologi_setup&from=radiologi&' . MYSID,
				$base->getLang('Tarif Radiologi')	=> '?mod=tarif_radiologi&' .MYSID,
				$base->getLang('Template Radiologi')	=> '?mod=formula_obat&tipe=rad&' . MYSID,
				$base->getlang('Simulasi Harga Rad') => '?mod=kalkulator_rad&cmd=list_depan&' . MYSID,
			)),
		);

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl); 

		$this->tpl =& $tpl;
	} /*}}}*/

	function sub_menu_radiologi13082020($base) /*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu.html");

		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Pesan Baru')	=> array('pesan_baru.png', '?is_inp=f&is_bebas=f&is_lab=t&mod=radiologi_order&' . MYSID),
			$base->getLang('Isi Hasil')   	=> array('isi_hasil.png', '?mod=radiologi_list_order&' .MYSID),
			$base->getLang('Cari Hasil')   	=> array('cari_hasil.png', '?mod=radiologi_search_order&cmd=radiologi_search_order&' .MYSID),
			$base->getLang('Laporan ')   	=> array('laporan.png', array(
				$base->getLang('Laporan Harian')					=> '?mod=radiologi_report&cmd=daily_report&' .MYSID,
				$base->getLang('Pemeriksaan Per Item')				=> '?mod=radiologi_report&cmd=item_report&'.MYSID,
				$base->getLang('Lap. Dokter Pengirim') 				=> '?mod=radiologi2&cmd=lap_dokter_rujukan&'.MYSID,
				$base->getLang('Lap. Pasien Perusahaan') 			=> '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
				$base->getLang('Laporan Hapus Pemeriksaan')			=> '?mod=radiologi_report&cmd=report_delete_param&' .MYSID,
				$base->getLang('Laporan 10 Pemeriksaan Terbanyak')	=> '?mod=radiologi_report&cmd=report_10_pemeriksaan_terbanyak&' .MYSID,
				$base->getLang('Laporan Respon Time Radiologi')		=> '?mod=radiologi_report&cmd=respon_rad_report&' .MYSID,
				//$base->getLang('Lap. Penggunaan Film') => '?mod=radiologi_report&cmd=penggunaan_film&'.MYSID,

				$base->getLang('Laporan Pemeriksaan')	=> array('setup.png', array(
					$base->getLang('Laporan Pemeriksaan Per Kunjungan')	=> '?mod=radiologi_report&cmd=rekap_pemeriksaan&jenis_laporan=kunjungan&' .MYSID,
					$base->getLang('Laporan Pemeriksaan Per Item')		=> '?mod=radiologi_report&cmd=rekap_pemeriksaan&jenis_laporan=item&' .MYSID,
				)),

				$base->getLang('Laporan Kunjungan Pasien')	=> '?mod=radiologi_report&cmd=report_kunjungan_pasien&' .MYSID,
        		"<font style='color:red;'>".$base->getLang('Laporan Pemeriksaan (New)')."</font>"       => '?mod=radiologi_report&cmd=report_pemeriksaan_rad_new&' .MYSID, //wakwaw
        		"<font style='color:red;'>".$base->getLang('Lap. Detail Pemeriksaan')."</font>"       => '?mod=rad_report&cmd=detail_pemeriksaan&' .MYSID, //megaloman
        		"<font style='color:red;'>".$base->getLang('Lap. Jumlah Pemeriksaan Per Alat')."</font>"       => '?mod=rad_report&cmd=pemeriksaan_per_alat&' .MYSID, //megaloman
        		"<font style='color:red;'>".$base->getLang('Lap. Jumlah Pengirim')."</font>"       => '?mod=rad_report&cmd=pengirim&' .MYSID, //megaloman
			)),

			$base->getLang('Setup')	=>	array('setup.png', array(
				$base->getLang('Setup Kategori')	=> '?mod=radiologi2&cmd=setup_kategori&from=radiologi&' . MYSID,
				$base->getLang('Setup Parameter')	=> '?mod=radiologi_setup&from=radiologi&' . MYSID,
				$base->getLang('Tarif Radiologi')	=> '?mod=tarif_radiologi&' .MYSID,
				$base->getLang('Template Hasil')	=> '?mod=formula_obat&tipe=rad&' . MYSID,
				$base->getlang('Simulasi Harga Rad') => '?mod=kalkulator_rad&cmd=list_depan&' . MYSID,
			)),
		);

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl); 

		$this->tpl =& $tpl;
	} /*}}}*/

	// ary 6/1/2004==
	function sub_menu_radiologi_report($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang('Laporan Radiologi '));
    $menus = array(
      $base->getLang('Laporan Harian')=> '?mod=radiologi_report&cmd=daily_report&' .MYSID,
      $base->getLang('Pemeriksaan Per Item')	=> '?mod=radiologi_report&cmd=item_report&' . MYSID,
	  	$base->getLang('Lap. Pasien Perusahaan') => '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
			);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/
	//=====
	/*----------------------Setup Radiologi----------------------*/
	function sub_setup_radiologi($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('list_pemeriksaan.html');
		$tpl->defineDynamicBlock('row1');
		$key = $this->get_var('key');
		$rgrid = $this->get_var('rgrid', 0);
		$from = $this->get_var('from');
		$modul = $this->get_var('mod');
		
		$sqg = "select rad_group_name, rgrid from radiologi_group order by rad_group_name";
		$rg = $base->dbQuery($sqg);		
		#$mkat = $rg->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" onChange="frm_search.submit();"');
		$mkat = $rg->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" onChange="frm_search.submit();"');
		
		$tpl->assign('kat', $mkat);
		$tpl->assign('key', $this->get_var('key'));
		$tpl->assign('SID', MYSID);
		//assign static

		$status = $this->get_var("status", 't');
		$rst = $base->dbQuery("SELECT 'All','x' UNION ALL SELECT 'Aktif','t' UNION ALL SELECT 'Nonaktif','f'");
		$CBSTATUS =  $rst->getMenu2('status',$status,false,false,0, 'id="status" class="textbox"');

		$tpl->assign(array(
		'CBSTATUS' => $CBSTATUS,
		'from'	=>	$from,
		'modul'	=>	$modul,
		'TITLE'	=>	$base->getLang('Setup Jenis Pemeriksaan Radiologi'),
		'ADD'	=>	$base->getLang('Tambah'),
		'NO'	=>	$base->getLang('No'),
		'JENIS'	=>	$base->getLang('Jenis'),
		'JML_FILM'	=>	$base->getLang('Jml. Film'),
		'TARIF_STD'	=>	$base->getLang('Tarif Std.'),
		'TARIF_PRSH'	=>	$base->getLang('Tarif Perusahaan'),
		'FUNGSI'	=>	$base->getLang('Fungsi'),
		'EDIT'	=>	$base->getLang('Edit Jenis Pemeriksaan'),
		'DELETE'	=>	'Delete '."".$base->getLang('Jenis Pemeriksaan')."",
		'TRF_KHS'	=>	$base->getLang('Lihat Harga Khusus'),
		'Kategori'=>$base->getLang('Kategori'),
		'Cari_Jenis_Pemeriksaan'=>$base->getLang('Pemeriksaan'),
		'Bahan_Kontras'=>$base->getLang('BAHAN KONTRAS'),
		'Anda yakin akan menghapus Data Radiologi ini'=>$base->getLang('Anda yakin akan menghapus Data Radiologi ini'),
		'IMG1'	=> "<img src=\"images/icon/rp.gif\" alt=\"".$base->getLang('Lihat Harga Khusus')."\" border=\"0\" align=\"absmiddle\">",
		'ALT1'	=>	$base->getLang('Lihat Harga Khusus'),
		'IMG2'	=> "<img src=\"images/icon/waiting.gif\" alt=\"".$base->getLang('Edit Jenis Pemeriksaan')."\" border=\"0\" align=\"absmiddle\">",
		'ALT2'	=>	$base->getLang('Edit Jenis Pemeriksaan'),
		'IMG3'	=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"Delete ".$base->getLang('Jenis Pemeriksaan')."\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">",
		'ALT3'=>	'Delete'." ".$base->getLang('Jenis Pemeriksaan')."",										
		'SID'	=>	MYSID
		));		
		
		$stat = ($status!='x')? " and a.is_active='".$status."'" : '';
		$kat = ($rgrid!=0)?" and a.rgrid=".$rgrid:"";
		$key = ($key!='')?" and lower(a.jenis_periksa) like '%%".strtolower($key)."%%' ":"";
		//sql select
		$sql = "SELECT a.rsid, a.rgrid, a.jenis_periksa, is_kontras, rad_group_name, jenis_periksa, a.is_active
						-- , (SELECT tarif_khusus FROM  radiologi_tarif rt WHERE rt.hcid=0 AND rt.rsid=a.rsid) as tarif_khusus
				FROM 	radiologi_setup a,radiologi_group b
				WHERE	a.rgrid=b.rgrid $kat $key $stat
				ORDER BY b.no_urut, b.rad_group_name, a.jenis_periksa";
		$rs = $base->dbquery($sql);

		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 20)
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
			$tpl->assign('row1','');
			$tpl->assign('KET',''.$base->getLang('Data Radiologi Masih Kosong').'!');
		}
		else
		{
			$tpl->assign('KET','');
		}
		$no = 1;
		$color[1]='#DEE0E0';
		$color[2]='#F3F3F8';
		$num =(@intval($this->Q['row']))*20;
		$n=1;
        
        $sql_one = $base->dbGetOne("SELECT fgid FROM firm_group LIMIT 1");    
		while (!$rs->EOF)
		{
			if($rs->fields['is_kontras']=='t') $kontras="".$base->getLang('Ya')."";
			else $kontras="".$base->getLang('Tidak')."";

			($n==1)?$n=2:$n=1;
			$dp = new dateparse;
			if($rs->fields['rsid'] !=''){
		          $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, radiologi_tarif b where a.pid=b.modify_id AND b.rsid=".$rs->fields['rsid']." ORDER BY b.modify_time DESC LIMIT 1");
		          $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
		          $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
		      }
			$tpl->assignDynamic('row1',array(
				'VNO'	=>	$no+$num,
				'BGCOLOR'	=>	$color[$n],
				'VGROUP'	=> $rs->fields['rad_group_name'],
				'VJNS'	=>	$rs->fields['jenis_periksa'],
				'VBHN_KON'	=> $kontras,
				//'VJML_FILM'	=>	$rs->fields['jml_film'],
				'VTARIF_STD'	=>	$this->format_money($base,$rs->fields['tarif_khusus']),
				// 'VTARIF_PRSH'	=>	$this->format_money($base,$rs->fields['stdprice_p']),
				'RSID'	=>	$rs->fields['rsid'],	
				'SID'	=>	MYSID,
				'FGID'      =>$sql_one,
				'OLDACTIVE'			=> $rs->fields['is_active'],
				'HAPUS'				=> ($rs->fields['is_active']=='t') ? $base->getLang('Non Aktifkan') : $base->getLang('Aktifkan'),
				'CLASSNONACTIVE'	=> ($rs->fields['is_active']=='t') ? '' : '#ee9595',
				'EDIT'				=> $base->getLang('Edit'),
				'TARIF'				=> $base->getLang('Tarif'),
				'VHISTORY_EDIT'   =>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
			));
			$tpl->parseConcatDynamic('row1');
			$rs->MoveNext();
			$no++;
		}		
		
		$this->tpl = $tpl;
	}/*}}}*/
	// iwenk:
	function sub_add_radiologi($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('tambah_radiologi.html');
		$tpl->defineDynamicBlock(array('item_list'));
    		$sql = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
		$rs  = $base->dbquery($sql);
		$vcoaid = $rs->getmenu2('gmtid',$gmtid,false,false,0,'class="textbox"');
		$act = "add";
		$button = "SUBMIT";
		if($this->get_var('action')=='')
			unset($_SESSION['input_brg']);
		// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$rs  = $base->dbquery($sql);
		$cb_rgrid = $rs->getmenu2('rgrid',$rgrid,false,false,0,'class="textbox"');

		$sqljf = "SELECT jenis_film, mjfid FROM mst_jenis_film ORDER BY mjfid";
		$rsjf = $base->dbQuery($sqljf);
		$cbjf = $rsjf->getMenu2('jml', $jml, true, false, 0, 'class="textbox" id="jml"');

		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Tambah Jenis Pemeriksaan'),
					'JNS_PERIKSA'	=>	$base->getLang('Jenis Pemeriksaan'),
					'VRAD_GROUP'	=> $cb_rgrid,
					'JML_FILM'	=>	$base->getLang('Jumlah Film'),
					'CBFILM'	=>	$cbjf,
					'TARIF_STD'	=>	$base->getLang('Tarif Standar'),
					'TARIF_PRSH'	=>	$base->getLang('Tarif Group Perusahaan'),
					'SIMPAN'	=>	$base->getLang('Simpan'),
					'ADD_ACCT'	=>	$base->getLang('Kode Transaksi'),
					'NEW_COA'	=>	$base->getLang('Account Baru'),
					'VCOAID'	=>	$vcoaid,
					'BATAL'		=>	$base->getLang('Batal'),
					'Sharing Dokter'=> $base->getLang('dokter')." sharing",
					'Kategori'	=> $base->getLang('Kategori'),
					'Bahan Kontras'=> $base->getLang('Bahan Kontras'),
					'Perjanjian'	=> $base->getLang('Perjanjian'),
					'Sharing Dokter Pagi'=>$base->getLang('Sharing Dokter Pagi'),
					'Sharing Dokter Sore'=> $base->getLang('Sharing Dokter Sore'),
					'Ya'		=> $base->getLang('Ya'),
					'Tidak'		=> $base->getLang('Tidak'),
					));
					
		$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
		$rs  = $base->dbquery($sql);
		$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
				
		$tpl->assign(array(
		      		'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
		      		'TGL'  => $base->getLang('Tanggal'),
		      		'DOK'  => $base->getLang('Dokter'),
		      		'RUANG'  => $base->getLang('Ruangan Pemesan'),
		      		'SID'  => MYSID,
		      		'NAMA_OBAT'  => $base->getLang('Nama Obat'),
		      		'KODE_OBAT'  => $base->getLang('Kode Obat'),
		      		'JUMLAH'  => $base->getLang('Jumlah'),
		      		'NAMA'  => $base->getLang('Nama Pasien'),
		      		'SAT'  => $base->getLang('Satuan'),
		      		'KET'  => $base->getLang('Keterangan'),
		      		'INSERT'  => $base->getLang('Insert To List'),
		      		'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
				//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
		      		'VKET'  => $this->get_var('keterangan'),
		      		'NORM'  => $base->getLang('No RM'),
		      		'ERR'   			=> $errmsg,
		      		'NUMVAL' 			=> $numitem,
		      		'GK'     			=> $base->getLang('Gudang Asal'),
			  	'KODE_PESAN'		=> 'Kode Pemesan',
			  	'VKODE_PESAN'		=> $this->get_var('kode_pesan'),
			  	'IS_FARMASI'		=> $base->getLang('Tujuan'),
			  	'NONE'			=> $none,
			  	'NS'				=> $ns,
			  	'IT'				=> $it,
			  	'IF'				=> $if,
			  	'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
			  	'Kode_Item'=>$base->getlang('Kode Item'),
			  	'Nama_Item'=>$base->getlang('Nama Item'),
			  	'Jumlah'=>$base->getlang('Jumlah'),
			  	'Satuan'=>$base->getlang('Satuan'),
			  	'Harga_Dasar'=>$base->getlang('Harga Dasar'),
			  	'Pesan Item'=>$base->getlang('Pesan Item'),
			  	'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
			  	'VKODE'			=> "",
			  	'VQTY'			=> "",
		));
		
		// list coa
    		$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode like '4%' and allow_post=true  ORDER BY coacode";
    		$rs4 = $base->dbquery($sql4);
    		$vcoarj = $rs4->getMenu2('coaid',$coaid,false,false,0, 'class="textbox"');
			$rs4->Movefirst();
			$vcoari = $rs4->getMenu2('coaid_inpatient',$coaid_inpatient,false,false,0, 'class="textbox"');
	
			$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode like '2%' and allow_post=true  ORDER BY coacode";
    		$rs4 = $base->dbquery($sql4);
    		$vcoaht = $rs4->getMenu2('coaid_provision',$coaid_provision,false,false,0, 'class="textbox"');
			
			$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode >= '500000' and allow_post=true  ORDER BY coacode";
    		$rs4 = $base->dbquery($sql4);
    		$vcoajs = $rs4->getMenu2('coaid_cost',$coaid_cost,false,false,0, 'class="textbox"');
			
			$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode >= '500000' and allow_post=true  ORDER BY coacode";
    		$rs4 = $base->dbquery($sql4);
    		$vcoajsri = $rs4->getMenu2('coaid_costri',$coaid_costri,false,false,0, 'class="textbox"');
			
		$tpl->assign(array(
			'Coa_pendapatan_rawat_jalan'=>$base->getLang('Coa Pendapatan Rawat Jalan'),	
			'Coa_pendapatan_rawat_inap'=>$base->getLang('Coa Pendapatan Rawat Inap'),	
			'Coa_hutang_jasa_dokter'=>$base->getLang('Coa Hutang Jasa Dokter'),	
			'Coa_beban_jasa_dokter'=>$base->getLang('Coa Beban Jasa Dokter'),
			'Coa_beban_jasa_dokter_ri'=>$base->getLang('Coa Beban Jasa Dokter Rawat Inap'),
			
			'COARJ'=>	$vcoarj,
			'COARI'=>	$vcoari,
			'COAHUTANG'=>$vcoaht,
			'COABEBAN'=>$vcoajs,
			'COABEBANRI'=>$vcoajsri,
		));
		
		$tpl->assign('TAMBAH',$base->getLang('Simpan'));
		$tpl->assign('VACTION',$act);
		$tpl->assign('FACTION',$act);
		//$base->db->debug = true;
		
		// CHECKING DATA  INPUT FOR SESSION DATA
	    	/*if(count($_SESSION['input_brg'])==0 && $this->get_var('kode_brg')=="" && $this->get_var(action)==''){	    	
	    		//print"KESINI";
	    		$sql = "SELECT group_kode_brg FROM radiologi_setup WHERE rsid ='".$this->get_var('rsid')."'";
	    		$code = $base->dbGetOne($sql);
	    		$code = unserialize($code);	    		
			if($code!=""){
		    		foreach($code AS $k => $v){
		    			$count = count($v);
		    			foreach($v AS $a => $cd){
		    				$kode_brg = $cd['kode_brg'];
		    				$qty 	  = $cd['qty'];
		    				$sql      = "SELECT nama_brg, kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'";
		    				$rs = $base->dbQuery($sql);	    				
		    				$data = array();
					       	$data['kode_brg'] = $kode_brg;
					       	$data['qty']      = $qty;				       	
					       	$data['nama_brg'] = $rs->fields['nama_brg'];
					       	$data['kode_satuan'] = $rs->fields['kode_satuan'];				       					       	
					       	$_SESSION['input_brg'][] = $data;
		    			}
		    		}	    			    		
		    	}else{
		    		$_SESSION['input_brg'] = array();
		    	}
	    	}*/
	    	
	    	/*if (($this->get_var('inp') == '') && ($this->get_var('pesan')=='')){
	    		echo"kesini 2";
	    		$_SESSION['input_brg'] = array();
      			$tpl->assign('row','');
    		}*/
    		
      		if ($this->get_var('inp') == 'remove'){
        		//$num = @intval($this->get_var('num'));
        		$num = $this->get_var('num');
        		if (is_array($_SESSION['input_brg'])){
          			$_SESSION['input_brg'][$num] = '';
          			unset($_SESSION['input_brg'][$num]);
        		}
	      	}
	      	
      		if ($this->get_var('pesan') == ''){
      			//echo"kesini 3";
      			//init new value to session
      			//print($this->get_var('kode_brg'));
	       		$data = array();
		       	$data['kode_brg'] = $this->get_var('kode_brg');
		       	$data['qty']      = @floatval($this->get_var('qty',0));
		       	
		       	//$base->db->debug = true;
		       	$data['nama_brg'] = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
		       	if ($data['nama_brg'] == '') {
	       			$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
	       		}	       		
	       		if ($data['qty'] <= 0) {
	       			$errmsg .= '\nError: Amount must be positive.';
	       		}
	       		
	       		$data['kode_satuan'] = $this->get_var('kode_satuan');	       		
	       		if ($errmsg == '') { //valid
	       			//print($this->get_var('kode_brg'));
         			//check if same regpid and kode_brg is exists
         			$found = false;         	
	         		//foreach ($_SESSION['input_brg'] as $k=>$v){
					// $i = 0;
           			// 	if (($v['kode_brg'] == $data['kode_brg'])){
					// 	$i++;
             		// 			$found = true;
             		// 			$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
             		// 			break;
           			// 	}
         			//}
					if (is_array($_SESSION['input_brg'])) {
						foreach ($_SESSION['input_brg'] as $k => $v) {
							if (($v['kode_brg'] == $data['kode_brg'])) {
								$found = true;
								$_SESSION['input_brg'][$k]['qty'] = $v['qty'] + $data['qty'];
								break;
							}
						}
					}
         			if (!$found){
           				//echo "add to session";
           				$_SESSION['input_brg'][] = $data;
 				} 	         			        		
       			}
	      		
	       
      			//loop through session data, 
      			$j = 0;
      			if(count($_SESSION['input_brg'])!=''){
	      			foreach ($_SESSION['input_brg'] as $k=>$v){
	      				//print("KODE BARANG = " . $v['kode_brg']);
	      				$j++;
		        		$numitem++;
	        			$VPAS = $VNORM = '';
	        			if ($v['pid']){
	          				$VNORM = $this->get_medical_record_id($v['pid']);
	          				$VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
	        			}
	        			$tpl->assignDynamic('item_list', array(
	          				'VNORM'   => $j,
	          				'VPAS'    => $VPAS,
	          				'VKODE'   => $v['kode_brg'],
	          				'VITEM'   => $v['nama_brg'],
	          				'VJUMLAH' => $v['qty'],
			        		'VNUM'    => $k,
			          		'VSAT'    => $v['kode_satuan'],
						'VSUP'	=> $v['nama_supp'],
						'KS'		=> $v['kode_supp'],
						'VHD'		=> $this->format_money($base,$v['harga_dasar']),
						'HD'		=> $v['harga_dasar'],
	        			));
	        			$tpl->parseConcatDynamic('item_list');
	      			}
	      		}
	      		else{
      			//if (count($_SESSION['input_brg']) == 0){
        			$tpl->assign('item_list','');
      			}
      		}
		$this->tpl = $tpl;
	}/*}}}*/
	// iwenk:
	function sub_act_new_radiologi($base)/*{{{*/
	{
		$base->db->debug = true; # DEBUG
		$arr_aui = $this->get_var('aui');
		$code = $this->get_var('code');
		$action = $this->get_var('action');
		//echo"ACTION = " . $this->get_var('action');
		$rec['jenis_periksa'] = $this->get_var('jenis');
		$rec['jml_film'] = $this->get_var('jml');
		
		//tambahan nirwan des 2008 coa2nya belum didefinisikan
		/*$rec['coaid'] = 4571;
		$rec['coaid_inpatient'] = 4572;
		$rec['coaid_provision'] = 4416;*/
		$rec['is_gross_net'] = $this->get_var('is_gross_net', 'f');	
		$rec['stdprice'] = $this->get_var('tarif');
		$rec['stdprice_p'] = $this->get_var('tarif_p');
		#$rec['gmtid'] = $this->get_var('gmtid');
		$rec['is_kontras'] = $this->get_var('is_kontras');
		$rec['is_reserve']= $this->get_var('is_janji');
		$rec['doctor_share']=$this->get_var('doctor_share');
		$rec['doctor_share_m']=$this->get_var('doctor_share_m');
		$rec['rgrid']=$this->get_var('rgrid');
		$rec['modify_id'] = $rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['service_code'] = $this->get_var('service_code');
		
		// SET COA ambil dari DEPARTMENT
		$coaid 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");
		$coaid_cost = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");		
		$coaid_in 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_in' AND did = 16");
		$coaid_cost_in 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_in' AND did = 16");		
		$coaid_prov = $base->dbgetone("SELECT MAX(coaid_provision) FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");
	
		if($coaid == '' || $coaid_cost == '' || $coaid_in == '' || $coaid_cost_in == '' || $coaid_prov == '')	
		{
			die("<script>alert('GAGAL. Pastikan settingan COA dan COGS pada master data departemen terisi. COA/COGS Treatment Inpatient, COA/COGS Treatment Outpatient, COA Provision');window.close();</script>");
		}
		
		$rec['coaid'] 				= $coaid;
		$rec['coaid_cost'] 			= $coaid_cost;		
		$rec['coaid_inpatient'] 	= $coaid_in;
		$rec['coaid_cost_inpatient'] = $coaid_cost_in;		
		$rec['coaid_provision'] 	= $coaid_prov;
		
		/*
		$rec['coaid'] = $this->get_var('coaid');
		$rec['coaid_inpatient'] = $this->get_var('coaid_inpatient');
		$rec['coaid_provision'] = $this->get_var('coaid_provision');
		$rec['coaid_cost'] = $this->get_var('coaid_cost');
		$rec['coaid_cost_inpatient'] = $this->get_var('coaid_costri');
		*/
		
		//$rec['group_kode_brg']  = ($this->P['group_kode_brg']=='')?'':implode(':', $this->P['group_kode_brg']);
		$action = $this->get_var('action');
		$jml = count($_SESSION['input_brg']);		
		$data2 = array();
		$i=0;
		for($i==0;$i<$jml;$i++){		
			$data2['input_brg'][$i]['kode_brg'] = $_SESSION['input_brg'][$i]['kode_brg'];
			//print("KODE BARANG = ".$data2['input_brg'][$i]['kode_brg']."<br>");
			$data2['input_brg'][$i]['qty'] = $_SESSION['input_brg'][$i]['qty'];
		}
		$rec['group_kode_brg'] = serialize($data2);
		
		/*
		die("<script language=JavaScript>alert('".$record['lpname']."');</script>");
		*/
		
		$jml_col = $this->get_var('jml_col');
		$jml_row = $this->get_var('jml_row');
			//print("ACTION = ". $action);
	
		if($action == 'add')  // add data 
		{
			$rec['create_id'] = $_SESSION['userdata']->pid ;						
			$sql = "select * from radiologi_setup where 1=2";
			$rs = $base->dbQuery($sql);
			//sql insert
			$sqli = $base->db->getInsertSql($rs, $rec);			
			$ok = $base->dbQuery($sqli);

			$rsId = $base->dbQuery("SELECT currval('radiologi_setup_rsid_seq') as rsid");
			$rsid = $rsId->fields['rsid'];
		}

		if(is_array($arr_aui)){
			$this->_insertIcd9_Mst($base, $code, $rsid, $arr_aui, 5);
		}
		
		unset($_SESSION['input_brg']);
		//die();
		/*
		$sql = "INSERT INTO radiologi_setup
      (jenis_periksa,jml_film,stdprice,modify_id,create_id,gmtid,is_kontras,is_reserve,stdprice_p,doctor_share,doctor_share_m,rgrid) 
      VALUES 
      ('{$jenis}',$jml,$tarif,$create_id,$create_id,$gmtid,'$kontras','$janji','$tarif_p','$doctor_share','$doctor_share_m','$rgrid')";	
		$rs = $base->dbquery($sql);
		*/
		die("<script language='javascript'>window.opener.location.replace('?mod=setup_jns_periksa&".SID."');window.close();</script>");
	}/*}}}*/

	function sub_del_radiologi($base)/*{{{*/
	{		
		// $base->db->debug=true;
		$rsid = $this->get_var('rsid');		
		$old_active = $this->get_var('old_active');
		
		if($old_active == 't')
			$new_active = 'f';
		else
			$new_active = 't';
			
		$sql = "UPDATE radiologi_setup SET is_active = '".$new_active."' WHERE rsid='$rsid'";
		$rs = $base->dbquery($sql);
		
		die("<script language='javascript'>alert('Status Berhasil dirubah');window.opener.location.reload();window.close();</script>");
	}/*}}}*/
	// iwenk:
	function sub_edit_radiologi($base)/*{{{*/
	{		
    		// $base->db->debug=true;
    		$rsid = $this->get_var('rsid');
		$tpl = $base->_get_tpl('edit_radiologi.html');
		$tpl->defineDynamicBlock('item_list');

		
		if($this->get_var('action')=='') unset($_SESSION['input_brg']);
		
		$act = "edit";
		$tpl->assign('TAMBAH',$base->getLang('Simpan'));
		$tpl->assign('VACTION',$act);
		$tpl->assign('FACTION',$act);
		if($this->get_var('rsid')){
			$sql = "SELECT * FROM radiologi_setup WHERE rsid=$rsid";
			$rs = $base->dbquery($sql);			
		}
				
		$dp = new dateparse;	
		
    		$check1=$check2='';
		if ($rs->fields['is_kontras']=='t') $check1='CHECKED';
		else $check2='CHECKED';	
		
		$checki1=$checki2='';
		if ($rs->fields['is_reserve']=='t') $checki1='CHECKED';
		else $checki2='CHECKED';	
		
		$gmtid = @intval($rs->fields['gmtid']);
		$rgrid = @intval($rs->fields['rgrid']);
		$jml = @intval($rs->fields['jml_film']);
		$coaid = @intval($rs->fields['coaid']);
		$coaid_inpatient = @intval($rs->fields['coaid_inpatient']);
		$coaid_provision = @intval($rs->fields['coaid_provision']);
		$coaid_cost = @intval($rs->fields['coaid_cost']);
		$coaid_costri = @intval($rs->fields['coaid_cost_inpatient']);
		
		
		// list coa
		$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans  ORDER BY gmtcode";
		$rs4 = $base->dbquery($sql4);
		$vcoaid = $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"');
	
		// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('rgrid',$rgrid,false,false,0,'class="textbox"');

		// Jumlah Film (Kecil, Sedang, Besar)
		$sqljf = "SELECT jenis_film, mjfid FROM mst_jenis_film ORDER BY mjfid";
		$rsjf = $base->dbQuery($sqljf);
		$cb_film = $rsjf->getMenu2('jml', $jml, true, false, 0, 'class="textbox" id="jml"');
	
		// list coa
		$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode like '4%' and allow_post=true  ORDER BY coacode";
		$rs4 = $base->dbquery($sql4);
		$vcoarj = $rs4->getMenu2('coaid',$coaid,false,false,0, 'class="textbox"');
		$rs4->Movefirst();
		$vcoari = $rs4->getMenu2('coaid_inpatient',$coaid_inpatient,false,false,0, 'class="textbox"');
	
		$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode like '2%' and allow_post=true  ORDER BY coacode";
		$rs4 = $base->dbquery($sql4);
		$vcoaht = $rs4->getMenu2('coaid_provision',$coaid_provision,false,false,0, 'class="textbox"');

		$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode >= '500000' and allow_post=true  ORDER BY coacode";
		$rs4 = $base->dbquery($sql4);
		$vcoajs = $rs4->getMenu2('coaid_cost',$coaid_cost,false,false,0, 'class="textbox"');

		$sql4 = "SELECT coacode||' '||coaname,coaid FROM gl_coa where coacode >= '500000' and allow_post=true  ORDER BY coacode";
		$rs4 = $base->dbquery($sql4);
		$vcoajsri = $rs4->getMenu2('coaid_costri',$coaid_costri,false,false,0, 'class="textbox"');
			
		$tpl->assign(array(
			'Coa_pendapatan_rawat_jalan'=>$base->getLang('Coa Pendapatan Rawat Jalan'),	
			'Coa_pendapatan_rawat_inap'=>$base->getLang('Coa Pendapatan Rawat Inap'),	
			'Coa_hutang_jasa_dokter'=>$base->getLang('Coa Hutang Jasa Dokter'),	
			'Coa_beban_jasa_dokter'=>$base->getLang('Coa Beban Jasa Dokter'),	
			'Coa_beban_jasa_dokter_ri'=>$base->getLang('Coa Beban Jasa Dokter Inpatient'),	
			'VMOD' => $this->get_var('mod'),
			'FROM' => $this->get_var('from'),
			'COARJ'=>	$vcoarj,
			'COARI'=>	$vcoari,
			'COAHUTANG'=>$vcoaht,
			'COABEBAN'=>$vcoajs,
			'COABEBANRI'=>$vcoajsri,
			'TITLE'	=>	$base->getLang('Edit Jenis Pemeriksaan'),
			'JNS_PERIKSA'	=>	$base->getLang('Jenis Pemeriksaan'),
			'VRAD_GROUP'	=> $cb_rgrid,
			'JML_FILM'	=>	$base->getLang('Jumlah Film'),
			'TARIF_STD'	=>	$base->getLang('Tarif Standart'),
			'TARIF_PRSH'	=>	$base->getLang('Tarif Group Perusahaan'),
			'SIMPAN'	=>	$base->getLang('Update'),
			'BATAL'	=>	$base->getLang('Batal'),
			'VJENIS'	=>	$rs->fields['jenis_periksa'],
			'VJML'	=>	$rs->fields['jml_film'],
			'CBFILM'	=> $cb_film,
			'ADD_ACCT'	=>	$base->getLang('Kode Transaksi'),
			'NEW_COA'	=>	$base->getLang('Account Baru'),
			'Bahan Kontras'=> $base->getLang('Bahan Kontras'),
			'Perjanjian'	=> $base->getLang('Perjanjian'),
			'Sharing Dokter Pagi'=> $base->getLang('Sharing Dokter Pagi'),
			'Sharing Dokter Sore'=> $base->getLang('Sharing Dokter Sore'),
			'Ya'		=> $base->getLang('Ya'),
			'Tidak'		=> $base->getLang('Tidak'),
			'VCOAID'=>$vcoaid,
			'checked1'=>$check1,
			'checked2'=>$check2,
			'checkedi1'=>$checki1,
			'checkedi2'=>$checki2,
			'VCHKGROSS'=> ($rs->fields['is_gross_net']=='t') ? 'checked' : '',
			'VTARIF'	=>	@intval($rs->fields['stdprice']),
			'VTARIF_P'	=>	@intval($rs->fields['stdprice_p']),
			'VRSID'		=>	$rs->fields['rsid'],
			'VDOK_SHARE'=>$rs->fields['doctor_share'],
  			'VDOK_SHARE_M'=>$rs->fields['doctor_share_m'],
			'VSERVICE'	  => $rs->fields['service_code'],
			'VMODALITY'		=>	$rs->fields['pacs_modality'],
			'pacs_modality'		=>	$rs->fields['pacs_modality'],
			'VSTUDYIUID'		=>	$rs->fields['pacs_studyiuid'],
			'CHK_USE_EQUIP_T'	=> $rs->fields['is_use_equip'] == 't' ? 'checked' : '',
			'CHK_USE_EQUIP_F'	=> $rs->fields['is_use_equip'] != 't' ? 'checked' : '',
			'kode_rad_loinc' => $rs->fields['kode_rad_loinc'],
			'nama_rad_loinc' => $rs->fields['nama_rad_loinc'],
			'group_rad_loinc' => $rs->fields['group_rad_loinc'],
			'display_rad_loinc' => $rs->fields['display_rad_loinc'],
			
			'VRSID'	=> $rs->fields['rsid'],
			'VRAD_GROUP_NAME'	=> $rs->fields['rad_group_name'],
			'IS_ACTIVE'	=> $rs->fields['is_active'],
			'VKODE_RAD_LOINC' => $rs->fields['kode_rad_loinc'],
			'VNAMA_RAD_LOINC' => $rs->fields['nama_rad_loinc'],
			'VGROUP_RAD_LOINC' => $rs->fields['group_rad_loinc'],
			'VDISPLAY_RAD_LOINC' => $rs->fields['display_rad_loinc'],
			'VLAST_CHANGE_DATE' => $dp->isodate2stringina(date('Y-m-d', strtotime($rs->fields['last_changed_date']))),
		));
		
		// Item			
		$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
	  $rs  = $base->dbquery($sql);
	  $tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
		$tpl->assign(array(
			'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
			'TGL'  => $base->getLang('Tanggal'),
			'SID'  => MYSID,
			'NAMA_OBAT'  => $base->getLang('Nama Obat'),
			'KODE_OBAT'  => $base->getLang('Kode Obat'),
			'JUMLAH'  => $base->getLang('Jumlah'),
			'NAMA'  => $base->getLang('Nama Pasien'),
			'SAT'  => $base->getLang('Satuan'),
			'KET'  => $base->getLang('Keterangan'),
			'INSERT'  => $base->getLang('Insert To List'),
			'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
			//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
			'VKET'  => $this->get_var('keterangan'),
			'NORM'  => $base->getLang('No RM'),
			'ERR'   			=> $errmsg,
			'NUMVAL' 			=> $numitem,
			'GK'     			=> $base->getLang('Gudang Asal'),
			'KODE_PESAN'		=> 'Kode Pemesan',
			'VKODE_PESAN'		=> $this->get_var('kode_pesan'),
			'IS_FARMASI'		=> $base->getLang('Tujuan'),
			'NONE'			=> $none,
			'NS'				=> $ns,
			'IT'				=> $it,
			'IF'				=> $if,
			'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
			'Kode_Item'=>$base->getlang('Kode Item'),
			'Nama_Item'=>$base->getlang('Nama Item'),
			'Jumlah'=>$base->getlang('Jumlah'),
			'Satuan'=>$base->getlang('Satuan'),
			'Harga_Dasar'=>$base->getlang('Harga Dasar'),
			'Pesan Item'=>$base->getlang('Pesan Item'),
			'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
			'VKODE'			=> "",
			'VQTY'			=> "",
		));
	    		    	
	    	
		// CHECKING DATA  INPUT FOR SESSION DATA
		// S: POSISI AWAL FORM (BELUM DIAPA2IN)
		if(count($_SESSION['input_brg'])==0 && $this->get_var('kode_brg')=="" && $this->get_var('action')=='')
		{	    		
  		$sql = "SELECT group_kode_brg FROM radiologi_setup WHERE rsid =".$this->get_var('rsid');
  		$code = $base->dbGetOne($sql);
  		$code = unserialize($code);	    		
			if($code!="")
			{
    		foreach($code AS $k => $v)
    		{
		    	$count = count($v);
		    	foreach($v AS $a => $cd)
		    	{
						$kode_brg = $cd['kode_brg'];
						$qty 	  = $cd['qty'];
						$sql      = "SELECT nama_brg, kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'";
						$rs = $base->dbQuery($sql);	    				
						$data = array();
						$data['kode_brg'] = $kode_brg;
						$data['qty']      = $qty;				       	
						$data['nama_brg'] = $rs->fields['nama_brg'];
						$data['kode_satuan'] = $rs->fields['kode_satuan'];				       					       	
						$_SESSION['input_brg'][] = $data;
		    	}
		    }	    			    		
    	}else{
    		$_SESSION['input_brg'] = array();
    	}
	  }
	  // E: POSISI AWAL FORM (BELUM DIAPA2IN)
	    	
  	/*if (($this->get_var('inp') == '') && ($this->get_var('pesan')=='')){
  		echo"kesini 2";
  		$_SESSION['input_brg'] = array();
  			$tpl->assign('row','');
		}*/
    		
		if ($this->get_var('inp') == 'remove')
		{
  		//$num = @intval($this->get_var('num'));
  		$num = $this->get_var('num');
  		if (is_array($_SESSION['input_brg']))
  		{
  			$_SESSION['input_brg'][$num] = '';
  			unset($_SESSION['input_brg'][$num]);
  		}
  	}
	      	
		if ($this->get_var('pesan') == '')
		{
			//echo"kesini 4";
			//init new value to session
			//print($this->get_var('kode_brg'));
   		$data = array();
     	$data['kode_brg'] = $this->get_var('kode_brg');
     	$data['qty']      = @floatval($this->get_var('qty',0));
		       	
     	//$base->db->debug = true;
     	$data['nama_brg'] = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
     	if ($data['nama_brg'] == '') {
   			$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
   		}	       		
   		if ($data['qty'] <= 0) {
   			$errmsg .= '\nError: Amount must be positive.';
   		}
	       		
			$data['kode_satuan'] = $this->get_var('kode_satuan');
	       		
   		if ($errmsg == '') 
   		{ 
   			//valid
   			//print($this->get_var('kode_brg'));
   			//check if same regpid and kode_brg is exists
   			$found = false;   			
				if($_SESSION['input_brg'] && count($_SESSION['input_brg']) > 0 && is_array($_SESSION['input_brg'])) foreach ($_SESSION['input_brg'] as $k=>$v)
				{
					$i = 0;
					if (($v['kode_brg'] == $data['kode_brg']))
					{
						$i++;
						$found = true;
						$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
						break;
   				}
 				}

				if (!$found){
					//add to session           			
					$_SESSION['input_brg'][] = $data;
				}         			
      }

			//: loop through session data, 
			$j = 0;
			if(count($_SESSION['input_brg'])!='')
			{
  			foreach ($_SESSION['input_brg'] as $k=>$v)
  			{
					//print("KODE BARANG = " . $v['kode_brg']);
					$j++;
	    		$numitem++;
	  			$VPAS = $VNORM = '';

    			if ($v['pid'])
    			{
    				$VNORM = $this->get_medical_record_id($v['pid']);
    				$VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
    			}

					$tpl->assignDynamic('item_list', array(
						'VNORM'   => $j,
						'VPAS'    => $VPAS,
						'VKODE'   => $v['kode_brg'],
						'VITEM'   => $v['nama_brg'],
						'VJUMLAH' => $v['qty'],
						'VNUM'    => $k,
						'VSAT'    => $v['kode_satuan'],
						'VSUP'	=> $v['nama_supp'],
						'KS'		=> $v['kode_supp'],
						'VHD'		=> $this->format_money($base,$v['harga_dasar']),
						'HD'		=> $v['harga_dasar'],
					));
	        
	        $tpl->parseConcatDynamic('item_list');
  			}
  		}
			else
			{
				//if (count($_SESSION['input_brg']) == 0){
				$tpl->assign('item_list','');
      }
    } // if ($this->get_var('pesan') == '')

    	$rsd = $this->_showDetailAlatPenunjang ($base, $tpl, 1, $rsid);
		$icd9 = $this->_showDetailIcd9_Mst ($base, $tpl, $rsid, 5);

		$this->tpl = $tpl;
	} /*}}}*/

	// iwenk:
	function sub_act_edit_radiologi ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->BeginTrans();

		$action = $this->get_var('action');
		$rsid = $this->get_var('rsid');
		$mapid = $this->get_var('mapid');
		$arr_aui = $this->get_var('aui');
		$code = $this->get_var('code');

		// SET COA ambil dari DEPARTMENT
		$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");
		$coaid_cost = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");
		$coaid_in = $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_in' AND did = 16");
		$coaid_cost_in = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_in' AND did = 16");
		$coaid_prov = $base->dbgetone("SELECT MAX(coaid_provision) FROM department_coa WHERE mytype = 'treatment_out' AND did = 16");

		if ($coaid == '' || $coaid_cost == '' || $coaid_in == '' || $coaid_cost_in == '' || $coaid_prov == '')
		{
			die("<script>
					alert('GAGAL. Pastikan settingan COA dan COGS pada master data departemen terisi. COA/COGS Treatment Inpatient, COA/COGS Treatment Outpatient, COA Provision');
					window.close();
				</script>");
		}

		$rec['jenis_periksa'] 			= $this->get_var('jenis');
		$rec['jml_film'] 				= $this->get_var('jml');
		$rec['is_kontras'] 				= $this->get_var('is_kontras');
		$rec['stdprice'] 				= $this->get_var('tarif');
		$rec['stdprice_p'] 				= $this->get_var('tarif_p');
		$rec['gmtid'] 					= $this->get_var('gmtid');
		$rec['is_reserve']				= $this->get_var('is_janji');
    	$rec['doctor_share'] 			= $this->get_var('doctor_share');
		$rec['doctor_share_m']			= $this->get_var('doctor_share_m');
		$rec['modify_id'] 				= $_SESSION['userdata']->pid;
		$rec['modify_time'] 			= 'NOW()';
		$rec['rgrid']					= $this->get_var('rgrid');
		$rec['is_gross_net']			= $this->get_var('is_gross_net', 'f');
		$rec['pacs_modality'] 			= $this->get_var('pacs_modality');
		$rec['pacs_studyiuid'] 			= $this->get_var('pacs_studyiuid');
		$rec['is_use_equip'] 			= $this->get_var('is_use_equip', 'f');
		$rec['coaid'] 					= $coaid;
		$rec['coaid_cost'] 				= $coaid_cost;
		$rec['coaid_inpatient'] 		= $coaid_in;
		$rec['coaid_cost_inpatient']	= $coaid_cost_in;
		$rec['coaid_provision'] 		= $coaid_prov;
		$rec['service_code']			= $this->get_var('service_code');
		/*
		$rec['coaid'] 					= $this->get_var('coaid');
		$rec['coaid_inpatient'] 		= $this->get_var('coaid_inpatient');
		$rec['coaid_provision'] 		= $this->get_var('coaid_provision');
		$rec['coaid_cost'] 				= $this->get_var('coaid_cost');
		$rec['coaid_cost_inpatient']	= $this->get_var('coaid_costri');
		*/

		// $rec['group_kode_brg']			= $this->P['group_kode_brg'] == '' ? '' : implode(':', $this->P['group_kode_brg']);

		$jml = count($_SESSION['input_brg']);
		$data2 = array();
		$i = 0;
		for ($i == 0; $i < $jml; $i++)
		{
			$data2['input_brg'][$i]['kode_brg']	= $_SESSION['input_brg'][$i]['kode_brg'];
			$data2['input_brg'][$i]['qty'] 		= $_SESSION['input_brg'][$i]['qty'];
		}

		$rec['group_kode_brg'] = serialize($data2);

		if ($action == 'edit') // edit data
		{
			$sql = "SELECT * FROM radiologi_setup WHERE rsid = ".$rsid;
			$rs = $base->dbQuery($sql);
			$sqlu = $base->db->GetUpdateSQL($rs, $rec);
			$ok = $base->dbQuery($sqlu);
		}

		$this->_insertIcd9_Mst($base, $code, $rsid, $arr_aui, 5);

		if (is_array($mapid) && $ok)
			$this->_insertDetailAlatPenunjang($base, 1, $rsid, $mapid);

		//echo $this->get_var('from');

		if ($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok) $base->db->commitTrans();
		else $base->db->rollBackTrans();

		unset($_SESSION['input_brg']);		

		echo "<script language='javascript'>alert('done.');window.close();</script>";
		if($this->get_var('from')=='master'){
			echo "<script language='javascript'>location.href='?mod=radiologi_setup_master&from=radiologi';</script>";
		}
		else{
			 echo "<script language='javascript'>location.href='?mod=radiologi_setup&from=radiologi';</script>";
		}
    	exit;
	} /*}}}*/

    function sub_tarif_khusus_radiologi($base)/*{{{*/
	{
        //$base->db->debug=true;
		$tpl = $base->_get_tpl('radiologi_harga_khusus_new.html');
		
        $fgid = $this->get_var("fgid");
        $rsid = $this->get_var('rsid');
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT jenis_periksa FROM radiologi_setup WHERE rsid=$rsid";
		$rs = $base->dbquery($sql);
        $mode = $this->get_var("mode");
        $from = $this->get_var("from");
		
		if($from == 'crm')
			$disp_crm = 'style="display:none;"';
		else
			$disp_crm = '';
			
        $sql2   = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
        $rs2    = $base->dbQuery($sql2);
    	$cbfgid =  $rs2->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');

		$chk_kat_param = $base->dbGetone("SELECT rgrid FROM radiologi_setup WHERE rsid=".$rsid);
		
    	if ($chk_kat_param==91 || $chk_kat_param==89) {
    		$disp_cd2 = '';
    		$kat_par = 'avbs';
    	}else{
    		$disp_cd2 = 'style="display:none;"';
    		$kat_par = '';
    	}
    
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));
		
		//assign static
		$tpl->assign(array(
			'DISPCRM'	 => $disp_crm,
			'TITLE' =>	$base->getLang('Tarif Radiologi'),
			'TDK_NAME' =>	$base->getLang('Nama Tindakan'), 
			'VTDK_NAME' => $rs->fields['jenis_periksa'],
			'FIRMGRUP'	=> $base->getLang('Tarif Group Perusahaan'),
			'CBFGID'    => $cbfgid,
			'NAMA_CLASS'	=>	$base->getLang('Nama Kelas'),
			
			'FGID'    => $fgid,
			'RSID'  => $rsid,
			'SID'     => MYSID,
			
			'AddEdit' => $base->getLang('Add/Edit'),
			'Tutup'		=> $base->getLang('tutup'),
			
			'Tarif Askes'=> $base->getLang('Tarif Askes'),
			
			'COSTDR'	=> $base->getLang('Tarif Dokter'),
			'SALESRS'	=> $base->getLang('Tarif RS'),
			'COSTJP'	=> $base->getLang('JP'),
			'BAHP'		=> $base->getLang('BAHP'),
			'COSTOTH'   => $base->getLang('OTHER'),
			'THARGA'	=> $base->getLang('Total Harga'),
			'SKB'  	    => $base->getLang('SKB'),
			'IURBAYAR'  => $base->getLang('Iurbayar'),
	
			'COSTDR2'	=> $base->getLang('Tarif Dokter Operator'),
			'KSO'		=> $base->getLang('KSO'),
			'KAT_PAR'	=> $kat_par,
			
			'PARAMACT'  => "mod=tarif_khusus_radiologi&".MYSID,
			'PARAM'     => str_replace("&mode=edit", "", $_SERVER["QUERY_STRING"])."&mode=edit",
			'PARAMF'    => str_replace("&fgid={$fgid}", "", $_SERVER["QUERY_STRING"]),
        ));
		
        //?mod=tarif_khusus_radiologi&rsid={RSID}&{SID}
        if ($mode=="edit")
        { 
            $batal = $base->getLang('Batal');
            $tpl->assign("SUBMIT", "<input type=\"submit\" name=\"submit\" value=\"submit\" class=\"btn btn-primary\" >");
            //$tpl->assign("BATAL", "<input type=\"button\" name=\"batal\" value=\"{$batal}\" id=\"batal\"  >");
        }
        else
        {
			if($from == 'crm')
	            $tpl->assign("SUBMIT", "");
	        else
            	$tpl->assign("SUBMIT", '<input class="btn btn-primary" type="button" name="submitBtn3" value="'.$base->getLang('Add/Edit').'" id="addedit" >');

            //$tpl->assign("BATAL", "");
        }
        
		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
		
		if($use_skb=='f')
		{
    		$tpl->assign(array( 'VIEWASKES'	=> "none", ));
    	}
		//sql select 
		$sql = "SELECT b.hcid, b.class_name, a.rtid, a.tarif_khusus, a.cost_jp,  a.sales_bahp,
						a.cost_dr, a.cost_other, a.sales_rs, a.skb, (a.tarif_khusus - a.skb) as iurbayar,
						a.kso, a.unit_cost
                FROM hotel_class b LEFT JOIN radiologi_tarif a 
                		ON (b.hcid=a.hcid AND a.rsid=$rsid AND a.fgid={$fgid} AND periode_id = {$periode_id}) 
                WHERE b.is_delete IS NOT TRUE 
                ORDER BY b.hcid";
                //echo $sql;
		$rs = $base->dbquery($sql);
        $width = "width: 90px";
	    $i     = 0;
		while (!$rs->EOF)
		{
			
	  		$salesrs_o  = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] -$rs->fields['sales_bahp'] -$rs->fields['cost_other'];
	  
            $klasname = $rs->fields['class_name'] ? $rs->fields['class_name'] : "0";
            $costdr   = $rs->fields['cost_dr'] ? $this->format_money2($base, $rs->fields['cost_dr']) : "0";
            $costjp   = $rs->fields['cost_jp'] ? $this->format_money2($base, $rs->fields['cost_jp']) : "0";
            $sales_bahp   = $rs->fields['sales_bahp'] ? $this->format_money2($base, $rs->fields['sales_bahp']) : "0";
            $costoth  = $rs->fields['cost_other'] ? $this->format_money2($base, $rs->fields['cost_other']) : "0";
            $salesrs  = $salesrs_o ? $this->format_money2($base, $salesrs_o) : "0";
            $rtid     = $rs->fields['rtid'];
            $hcid     = $rs->fields['hcid'];
            $total    = $this->format_money($base,$rs->fields['tarif_khusus']);
            $skb      = $rs->fields['skb'] ? $this->format_money2($base, $rs->fields['skb']) : "0";                    
            $iurbayar = $rs->fields['iurbayar'] ? $this->format_money2($base, $rs->fields['iurbayar']) : "0";
            $kso   = $rs->fields['kso'] ? $this->format_money2($base, $rs->fields['kso']) : "0";
			$unit_cost   = $rs->fields['unit_cost'] ? $this->format_money2($base, $rs->fields['unit_cost']) : "0";
            
            $i++;
            if ($mode=="edit")
            {     
                $hcid_text = "<input type=\"hidden\" name=\"hcid[]\" value=\"{$hcid}\" /> ";
                $rtid_text = "<input type=\"hidden\" name=\"rtid[]\" value=\"{$rtid}\" /> ";  
                
                $costdr   = $rs->fields['cost_dr'];
        		$costjp   = $rs->fields['cost_jp'];
        		$sales_bahp   = $rs->fields['sales_bahp'];
        		$costoth  = $rs->fields['cost_other'];
        		$salesrs  = $salesrs_o;
        		$total    = $rs->fields['tarif_khusus'];     
        		$skb      = $rs->fields['skb'];                  
        		$iurbayar = $rs->fields['iurbayar'];
        		$kso   = $rs->fields['kso'];
				$unit_cost   = $rs->fields['unit_cost'];
                          
                $costdr   = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr[]\"    value=\"".$costdr."\"   id=\"cost_dr".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $costjp   = "<input style=\"{$width}\" type=\"text\" name=\"cost_jp[]\"    value=\"".$costjp."\"   id=\"cost_jp".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $sales_bahp = "<input style=\"{$width}\" type=\"text\" name=\"sales_bahp[]\" value=\"".$sales_bahp."\" id=\"sales_bahp".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $costoth  = "<input style=\"{$width}\" type=\"text\" name=\"cost_other[]\" value=\"".$costoth."\"  id=\"cost_other".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $salesrs  = "<input style=\"{$width}\" type=\"text\" name=\"sales_rs[]\"   value=\"".$salesrs."\"  id=\"sales_rs".$i."\"   onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $total    = "<input style=\"{$width}\" type=\"text\" name=\"total[]\"      value=\"".$total."\"    id=\"total".$i."\"      readonly=\"readonly\" /> ";
        		$skb      = "<input style=\"{$width}\" type=\"text\" name=\"skb[]\"        value=\"".$skb."\"      id=\"skb".$i."\"        onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
        		$iurbayar = "<input style=\"{$width}\" type=\"text\" name=\"iurbayar[]\"   value=\"".$iurbayar."\" id=\"iurbayar".$i."\"   readonly=\"readonly\" /> ";
				$kso   	  = "<input style=\"{$width}\" type=\"text\" name=\"kso[]\" value=\"".$kso."\" id=\"kso".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$unit_cost   	  = "<input style=\"{$width}\" type=\"text\" name=\"unit_cost[]\" value=\"".$unit_cost."\" id=\"unit_cost".$i."\" onkeypress=\"return cek_angka(event);\" /> ";
				$bmhp	  = "<input style=\"{$width}\" type=\"text\" name=\"bmhp[]\" value=\"".$bmhp."\" id=\"bmhp".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
            }
              
			$tpl->assignDynamic('row',array(
				'VNAMA_CLASS'	=>	$klasname,
				'VCOSTDR'  		=> $hcid_text.$rtid_text.$costdr,
				'VCOSTJP'		=> $costjp,
				'VBAHP'			=> $sales_bahp,
				'VCOSTOTH'		=> $costoth,
				'VSALESRS'		=> $salesrs,
				'VTHARGA'		=> $total,
				'VSKB'			=> $skb,
				'VIURBAYAR'		=> $iurbayar,
				'VIURBAYAR'		=> $iurbayar,
				'VKSO'			=> $kso,
				'VUNIT_COST'	=> $unit_cost,
				'VBMHP'	 		=> $bmhp,
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_tarif_khusus_radiologi_act($base)/*{{{*/
    {
      //$base->db->debug = true;
      $rtid       = $this->get_var("rtid");
      $cost_dr    = $this->get_var("cost_dr");
      $cost_jp    = $this->get_var("cost_jp");
      $sales_bahp    = $this->get_var("sales_bahp");
      $cost_other = $this->get_var("cost_other");
      $sales_rs   = $this->get_var("sales_rs");  
      $skb        = $this->get_var("skb");
      $kso   = $this->get_var("kso",0);
	  $unit_cost   = $this->get_var("unit_cost",0);
      $bmhp   = $this->get_var("bmhp",0);
      
      $hcid = $this->get_var("hcid");  
      $fgid = $this->get_var("fgid");  
      $rsid = $this->get_var("rsid"); 
      $date = date("d-m-Y  H:i:s");
      $loginid = $_SESSION['userdata']->pid;
      
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
      $ok = true;      
      for ($i=0; $i<(count($rtid)); $i++)
      { 
        if (!$ok) break;
		$rec["cost_dr"]      = intval($cost_dr[$i]);
		$rec["cost_jp"]      = intval($cost_jp[$i]);
        $rec["sales_bahp"]    = intval($sales_bahp[$i]);
		$rec["cost_other"]   = intval($cost_other[$i]);
        $rec["sales_rs"]   = intval($sales_rs[$i] + $cost_jp[$i] + $sales_bahp[$i] + $cost_other[$i]);
		$rec["tarif_khusus"] = $rec["cost_dr"] + $rec["sales_rs"];
		$rec["skb"]          = intval($skb[$i]);
		$rec["kso"]          = intval($kso[$i]);
		$rec["unit_cost"]          = intval($unit_cost[$i]);
		$rec["bmhp"]          = intval($bmhp[$i]);
        
        if ($rtid[$i])
        {
            $rec["modify_time"] = $date;
            $rec["modify_id"] = $loginid;
            
            $sql = "SELECT * FROM radiologi_tarif WHERE rtid=".$rtid[$i];
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);         
        }
        else
        {
            $rec["hcid"] = $hcid[$i];
            $rec["fgid"] = $fgid;
            $rec["rsid"] = $rsid;
            $rec["periode_id"] = $periode_id;
			$rec["periode_start"] 	= $periode_start;
			$rec["is_active"]		= $is_active;
            
            $rec["modify_time"] = $rec["create_time"] = $date;
            $rec["modify_id"] = $rec["create_id"]  = $loginid;
            
            $sql = "SELECT * FROM radiologi_tarif WHERE 1=2";
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getInsertSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);
        }
        $rec = "";unset($rec);
      }

      if($ok)
      {
        $base->db->commitTrans();
        echo "<script>alert('data berhasil disimpan');";
        echo "window.location.replace('?mod=tarif_khusus_radiologi&rsid={$rsid}&fgid={$fgid}&&".MYSID."');";
        echo "</script>";
      }
      else
      {
        $base->db->rollBackTrans();
        echo "<script>alert('data gagal disimpan')";
        echo "window.location.replace('?mod=tarif_khusus_radiologi&rsid={$rsid}&fgid={$fgid}&&".MYSID."')";
        echo "</script>";
      }
  }/*}}}*/
  
  
	//function sub_tarif_khusus_radiologi_lama($base)/*{{{*/
	/*{

                #$base->db->debug=true;
                $rsid = $this->get_var('rsid');
		$tpl = $base->_get_tpl('radiologi_harga_khusus.html');
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT jenis_periksa FROM radiologi_setup WHERE rsid=$rsid";
		$rs = $base->dbquery($sql);
		//assign static
		$tpl->assign(array(
					'TITLE' =>	$base->getLang('Jenis Pemeriksaan').' : '.$rs->fields['jenis_periksa'],
					'NAMA_CLASS'	=>	$base->getLang('Nama Kelas'),
					'HARGA'	=>	$base->getLang('Tarif'),
					'HARGA_P'	=>	$base->getLang('Tarif Perusahaan'),
					'RSID'	=>	$this->get_var('rsid'),
					'ADD_BUTTON'=>(!$this->get_var('set'))?'<input type="submit" class="buttons" name="add" value="Add / Edit Data" >':'',
					'Tutup'		=> $base->getLang('tutup'),
					'Tarif Askes'=> $base->getLang('Tarif Askes'),
				));

		//sql select 
		$sql = "SELECT b.hcid,b.class_name,a.rtid,a.tarif_khusus,a.tarif_khusus_p FROM hotel_class b LEFT JOIN radiologi_tarif a ON (b.hcid=a.hcid AND a.rsid=$rsid) ORDER BY b.hcid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VNAMA_CLASS'	=>	$rs->fields['class_name'],
						'VHARGA'	=>	$this->format_money($base,$rs->fields['tarif_khusus']),
						'VHARGA_P'	=>	$this->format_money($base,$rs->fields['tarif_khusus_p']),
						'VDELETE'	=>	''
						));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_tarif_khusus_radiologi($base)/*{{{*/
	{
		$rsid = $this->get_var('rsid');
		$tpl = $base->_get_tpl('radiologi_harga_khusus_add.html');
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT jenis_periksa FROM radiologi_setup WHERE rsid=$rsid";
		$rs = $base->dbquery($sql);
		//assign static
		$tpl->assign(array(
					'TITLE_ADD'	=>	'Add/ Edit '."".$base->getLang('Radiologi')."".' : '.$rs->fields['jenis_periksa'],
					'NAMA_CLASS'	=>	$base->getLang('Nama Kelas'),
					'HARGA'	=>	$base->getLang('Tarif'),
					'HARGA_P'	=>	$base->getLang('Tarif Perusahaan'),
					'RSID'	=>	$this->get_var('rsid'),
					'Simpan'	=>	$base->getLang('Simpan'),
					'Batal'		=>	$base->getLang('Batal'),
					'SID'	=>	SID
				));

		//sql select 
		$sql = "SELECT b.hcid,b.class_name,a.rtid,a.tarif_khusus,a.tarif_khusus_p FROM hotel_class b LEFT JOIN radiologi_tarif a ON (b.hcid=a.hcid AND a.rsid=$rsid) ORDER BY b.hcid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VNAMA_CLASS'	=>	$rs->fields['class_name'],
						'VHARGA'	=>	@intval($rs->fields['tarif_khusus']),
						'VHARGA_P'	=>	@intval($rs->fields['tarif_khusus_p']),
						'VHCID'	=>	$rs->fields['hcid']
						));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_addtarif_khusus_radiologi($base)/*{{{*/
	{
		$rsid = $this->get_var('rsid');
		$create_id = $_SESSION['userdata']->pid;
		$tr = $this->get_var('tarif');
		$tr_p = $this->get_var('tarif_p');
		//sql check
		$sql = "SELECT hcid FROM hotel_class ORDER BY hcid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)			
		{			
			$hcid = $rs->fields['hcid'];
			$tarif=$tr[$hcid];
			$tarif_p=$tr_p[$hcid];
			//if ($tarif != '')
			//{
				//sql check radiologi_tarif			
				$sql = "SELECT rtid FROM radiologi_tarif WHERE rsid=$rsid AND hcid=$hcid";	
				$rs_check = $base->dbquery($sql);
				if ($rs_check->EOF) //belum ada di tabel
				{
					//sql insert
					$sql1 = "INSERT INTO radiologi_tarif(rsid,tarif_khusus,hcid,modify_id,create_id) VALUES($rsid,$tarif,$hcid,$create_id,$create_id)";
					$sql2 = "INSERT INTO radiologi_tarif(rsid,tarif_khusus_p,hcid,modify_id,create_id) VALUES($rsid,$tarif_p,$hcid,$create_id,$create_id)";										
					$sql3 = "INSERT INTO radiologi_tarif(rsid,tarif_khusus,tarif_khusus_p,hcid,modify_id,create_id) VALUES($rsid,$tarif,$tarif_p,$hcid,$create_id,$create_id)";										
					
					if($tarif!='' && $tarif_p=='') $sql = $sql1;
					if($tarif=='' && $tarif_p!='') $sql = $sql2;
					if($tarif!='' && $tarif_p!='') $sql = $sql3;
					
					$rs_ins = $base->dbquery($sql);
				}
				else	// sudah ada
				{
					$rtid = $rs_check->fields['rtid'];
					//define('ADODB_FORCE_NULLS',1);//sql update
					if($tarif!='')
					{
						$sql = "UPDATE radiologi_tarif SET tarif_khusus=$tarif WHERE rtid=$rtid";
						$rs_update = $base->dbquery($sql);
					}
					if($tarif_p!='')
					{
						
						$sql = "UPDATE radiologi_tarif SET tarif_khusus_p=$tarif_p WHERE rtid=$rtid";
						$rs_update = $base->dbquery($sql);
					}
				}
			//}
			$rs->MoveNext();
		}
		
		$this->sub_tarif_khusus_radiologi($base);
	}/*}}}*/

  function sub_radiologi_edit($base)/*{{{*/
  {
          $regpid = $this->get_var('regpid');
          $roid   = $this->get_var('roid');
		    $sql1 = "SELECT bpid
                 FROM bill_patient_row
                 WHERE bphid=5 AND regpid=$regpid AND bill_id=$roid";
        $cek_bpid = $base->dbgetOne($sql1);
        if ($cek_bpid != '') //sudah di closed bill nya ...
        {
          $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
          return;
        }

    $tpl = $base->_get_tpl('patient_radiologi_edit.html');
    $tpl->defineDynamicBlock('row');

    $tpl->Assign(array(
          'PID' =>  $this->get_var('pid'),
          'REGPID'  =>  $this->get_var('regpid'),
          'ROMID'  =>  $this->get_var('romid'),
          'ROID'  =>  $this->get_var('roid'),
		  'RADIOLOGI'	=> 'RADIOLOGY',
		  'Tutup'		=>$base->getLang('Tutup'),
		  'Simpan'		=>$base->getLang('Simpan'),
		  'Hapus item pemeriksaan'=>'Hapus Item pemeriksaan',
          ));
    //lab test group
    $sql = "SELECT rsid,jenis_periksa FROM radiologi_setup ORDER BY jenis_periksa";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
      $this->tpl = $tpl;
      return;
    }

    $tpl3 = $base->_get_tpl('patient_radiologi_group_edit.html');
    $tpl3->defineDynamicBlock('row');

    $regpid = @intval($this->get_var('regpid'));
    $pid = @intval($this->get_var('pid'));
    while (!$rs->EOF)
    {
      $sql_check="SELECT rsid FROM radiologi_order WHERE roid=".$this->get_var('roid')."";
      $rs_check = $base->dbquery($sql_check);
      while (!$rs_check->EOF)
      {
        if($rs_check->fields['rsid']==$rs->fields['rsid'])
        {
          $check="checked";
          $bg="#D8D8D8";
        }
        else 
        { 
          $check="";
          $bg="#F5F5F5";
        }
        $rs_check->moveNext();
      }
      $tpl3->assign('GROUP',$base->getLang('Nama Pemeriksaan Radiologi'));
      $tpl3->assignDynamic('row',array(
          'RADIO' =>  $rs->fields['jenis_periksa'],
          'RSID' => $rs->fields['rsid'],
          'CHECKED' => $check,
          'BG' => $bg
      ));
      $tpl3->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->assignDynamic('row','P',$tpl3->parsedPage());

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_radiologi_detail_edit($base)/*{{{*/
  {
    $pid = $this->get_var('pid');
    $roid = $this->get_var('roid');
    $romid = $this->get_var('romid');
    $regpid_parent = $this->get_var('regpid');
		

		    $sql1 = "SELECT bpid
                 FROM bill_patient_row
                 WHERE bphid=5 AND regpid=$regpid_parent AND bill_id=$roid";
        $cek_bpid = $base->dbgetOne($sql1);
        if ($cek_bpid != '') //sudah di closed bill nya ...
        {
          $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
          return;
        }

		
    $modify_id = $_SESSION['userdata']->pid;
    $modify_time=date("Y-m-d H:i:s");
    $rsid = $this->get_var('rsid');
    //foreach($rsid_arr as $rsid)
    //{
      //$sql = "INSERT INTO radiologi_order(regpid,tester_id,rsid,hcid,modify_id,create_id) VALUES('$regpid_parent',$doc_id,'$rsid',".$class_arr[0].",$create_id,$create_id)";
      $sql="UPDATE radiologi_order SET rsid='$rsid',modify_id='$modify_id',modify_time='$modify_time' WHERE roid=$roid";
      //die($sql);
      $rs = $base->dbquery($sql);
    //}
    die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order_edit&romid=$romid&pid=$pid&regpid=$regpid_parent&action=edit".MYSID."');
        window.close();
        </script>");
  }/*}}}*/ 

	function sub_radiologi_order_cancel($base)/*{{{*/
	{
		
 if($_SESSION['userdata']->pid==1) $base->db->debug=true;
		
    	$act_ref = $this->get_var('act_ref');
    	$regpid=@intval($this->get_var('regpid'));
		$pid=@intval($this->get_var('pid'));
		$romid=$this->get_var('romid');
		$tpl = $base->_get_tpl('patient_radiologi_cancel.html');        
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		
		$textarea_2=$this->get_var('textarea_2');
		$height_2=$this->get_var('height_2');
		$weight=$this->get_var('weight');
        //add icep
        $pid	= $_SESSION['userdata']->pid;
	    $date = date("Y-n-d H:m:s");
		
		
		$c_vr=$this->get_var('c_vr',0);
		
		if ($romid != 0){
				$sql_cek_mcu = "SELECT COUNT(roid) FROM radiologi_order WHERE is_mcu = 't' AND romid = $romid  ";
				$cek_mcu = $base->dbgetOne($sql_cek_mcu);
				if (($cek_mcu > 0)) //cek mcu ...
				{
					die('<script language="javascript">
					window.alert(\''.$base->getLang('Delete Order Gagal,harap menghubungi bagian MCU! ').'\');
					window.close();
					</script>');
				}
			}
		
        
		if($c_vr==0)
			$tpl->assign('VAR_P3',"window.close();");
		else
		{
			$tpl->assign('VAR_P3',"window.close();");
		
			/*
		
			$tpl->assign('VAR_P3',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".diagnosa_p."&height_2=".height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/	
		}
		
		
		//die();
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'height_2'=>$height_2,
			'weight'=>$weight,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			));
		
		$sql_check="SELECT a.*,b.name_real,b.pid,b.name_marga,c.doctor_id AS doctor_rain,
								c.current_dept_nr,c.is_inpatient,c.current_bed_nr
								FROM radiologi_order_mst a, person b,regpatient c
								WHERE a.regpid=c.regpid AND b.pid=c.pid  AND a.romid=$romid";
		$rs=$base->dbquery($sql_check);


		$sqlchk = "SELECT roid, pacs_status FROM radiologi_order WHERE romid=$romid";
		$rsc = $base->dbquery($sqlchk);
		while (!$rsc->EOF)
		{
		    $sql1 = "SELECT bpid FROM bill_patient_row WHERE bphid=5 AND regpid=$regpid AND bill_id={$rsc->fields['roid']}";
        	$cek_bpid = $base->dbgetOne($sql1);
        	
			if ($cek_bpid != '') //sudah di closed bill nya ...
        	{
          		$this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
          		return;
        	}
				$rsc->moveNext();
				
		} // END OF WHILE $rsc

		
		//pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      	if($rs->fields['is_inpatient']=='t')
      	{
        	$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        	$ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      	}
      	else
      	{
			$dept_nr = $rs->fields['current_dept_nr'];
			$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			$rs_d = $base->dbquery($sql_d);
				
			if(($rs_d->fields['dept_code'] == "rad") || ($rs_d->fields['dept_code'] == "odc") || ($rs_d->fields['dept_code'] == "lab") || ($rs_d->fields['dept_code'] == "mcu"))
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
			else
			{
				$dr_peminta =(!empty($rs->fields['doctor_rain']))?$this->_get_doctor_name($base,$rs->fields['doctor_rain']):'-';
				$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
			}
		}	
     
	 
	 // Cari Jenis pemeriksaan radiologi
      	$sql_rad="select b.jenis_periksa,a.diagnosa FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
      	$rs_rad = $base->dbquery($sql_rad);
      	$jns ="";
      	$jns_lkp ="";
      	while (!$rs_rad->EOF)
      	{
      		$jns.="&nbsp;".$rs_rad->fields['jenis_periksa']."<br>";
      		$rs_rad->moveNext();
      	}
			
		if($act_ref=="cancel")
		{
			$base->kcfg['soft_error'] = true;
			$base->db->BeginTrans();

			// s: delete pengurangan stok ostomatis
			$sqlcekitem = "SELECT a.rshid, b.kode_trans, c.romid FROM radiologi_stok_history a, transaksi_d b, radiologi_order c
											WHERE a.kode_trans_d=b.kode_trans_d AND a.roid=c.roid AND c.romid = {$romid}";
			$rscekitem = $base->dbQuery($sqlcekitem);
			if(!$rscekitem->EOF) { // hapus item
	      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
        $app = new inventory_transaction($base);
        $ok = $app->delete_resep($base, $regpid, $rscekitem->fields['kode_trans'], $this->S['userdata']->pid, 'boolean');

        if (!$ok)
        {            
            $base->db->RollBackTrans();
            die('<script language="javascript">
            			alert(\''.$app->errmsg.'\');
            			window.opener.location.reload(); 
            			window.close();
            		</script>');
        }
        else
            $data['status'] = 'success';
			}
			// e: delete pengurangan stok ostomatis


								$desc = $this->get_var('desc');
                $sqlmst = "INSERT INTO radiologi_order_mst_for_backup 
                           SELECT *,{$pid},'now()', '{$desc}' FROM radiologi_order_mst where romid=".$romid;
                $ok_backupmst  = $base->dbQuery($sqlmst);
                $sqlorder = "INSERT INTO radiologi_order_for_backup SELECT *,{$pid},'now()', '{$desc}' FROM radiologi_order where romid=".$romid;
                $ok_backuporder  = $base->dbQuery($sqlorder);
                //end icep
                $sql_delete_mst="DELETE FROM radiologi_order_mst WHERE romid='$romid'";
				$sql_delete="DELETE FROM radiologi_order WHERE romid='$romid'";
       			$sql_delete_note="DELETE FROM note_patient WHERE romid='$romid'";
				
  	  			$rss = $base->dbquery($sql_delete);
				$sql = $sql_delete;
    			if ($rss)
				{
  					$rss = $base->dbquery($sql_delete_mst);
					$sql = $sql_delete_mst;
					  $rss = $base->dbQuery($sql_delete_note);
					  $sql = $sql_delete_note;
				}
	    		
				if ($rss)
				{
					$base->db->CommitTrans();
					
					if($c_vr!=0)
					{
						die('<script language="javascript">
					window.opener.location.replace(\'?mod=radiologi_detail_inap_finish_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
					
						die("<script langueage='javascript'>document.location='?mod=patient_ops&cmd=select_diagnosa&c_vr=$c_vr&regpid=$regpid&pid=$pid&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&SID=".MYSID."');window.close();");
					}
					else
						die("<script language='javascript'>window.opener.location.reload(); window.close();</script>");
						
				}
				else
				{
					$sql = addslashes($sql);
					$errmsg = addslashes($base->db->errormsg());
					$base->db->RollBackTrans();
					die("ERR: $errmsg $sql");
					$error="<script language=\"javascript\">alert(\"".$base->getLang('Terjadi kesalahan penghapusan data').".\")</script>";
				}
			}
		  
/*
			//check pass
			$sql_c="SELECT create_id FROM radiologi_order WHERE romid=".$romid;
			$rs_c=$base->dbquery($sql_c);
			$create_id = $rs_c->fields['create_id'];
			if(!$create_id)
			{
			  $cek = true;
			}
			else
			{
			//$create_id = $base->dbGetOne("SELECT create_id FROM radiologi_order WHERE romid=".$romid);
				$create_pass = $base->dbGetOne("select login_pass from web_users where pid=".$create_id);// pass yg entry
				$upass = md5($this->P['pass']);
				$cek = false;
				if($upass != $create_pass)
				{
					if($_SESSION['userdata']->is_admin == 't')
					{
						$sql = "SELECT login_id FROM web_users
									WHERE is_admin='t' AND login_pass='$upass'";
						$ada = $base->dbGetOne($sql);				
						if($ada != '')$cek = true;
					}
				}
				else
				{
					$cek = true;
				}
			}
			
			if($cek)
			{
				//add icep 190412
                //die('cek');
                $sqlmst = "INSERT INTO radiologi_order_mst_for_backup SELECT *,{$pid},'now()' FROM radiologi_order_mst where romid=".$romid;
                $ok_backupmst  = $base->dbQuery($sqlmst);
                $sqlorder = "INSERT INTO radiologi_order_for_backup SELECT *,{$pid},'now()' FROM radiologi_order where romid=".$romid;
                $ok_backuporder  = $base->dbQuery($sqlorder);
                //end icep
                $sql_delete_mst="DELETE FROM radiologi_order_mst WHERE romid='$romid'";
				$sql_delete="DELETE FROM radiologi_order WHERE romid='$romid'";
       			$sql_delete_note="DELETE FROM note_patient WHERE romid='$romid'";
				$base->kcfg['soft_error'] = true;
				$base->db->BeginTrans();
  	  			$rss = $base->dbquery($sql_delete);
				$sql = $sql_delete;
    			if ($rss)
				{
  					$rss = $base->dbquery($sql_delete_mst);
					$sql = $sql_delete_mst;
					  $rss = $base->dbQuery($sql_delete_note);
					  $sql = $sql_delete_note;
				}
	    		
				if ($rss)
				{
					$base->db->CommitTrans();
					
					if($c_vr!=0)
					{
						die('<script language="javascript">
					window.opener.location.replace(\'?mod=radiologi_detail_inap_finish_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
					
						die("<script langueage='javascript'>document.location='?mod=patient_ops&cmd=select_diagnosa&c_vr=$c_vr&regpid=$regpid&pid=$pid&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&SID=".MYSID."');window.close();");
					}
					else
						die("<script language='javascript'>window.opener.location.reload(); window.close();</script>");
						
				}
				else
				{
					$sql = addslashes($sql);
					$errmsg = addslashes($base->db->errormsg());
					$base->db->RollBackTrans();
					die("ERR: $errmsg $sql");
					$error="<script language=\"javascript\">alert(\"".$base->getLang('Terjadi kesalahan penghapusan data').".\")</script>";
				}
			}
			else
			{
				$error="<script language=\"javascript\">alert(\"".$base->getLang('Password yang anda masukan salah').".\")</script>";	
			}
            
            */
		
		/*
			
		
		
		
		*/
		
		
		$tpl->assign(array(
						'PID' => $this->Q['pid'],
						'V_ROMID' => $romid,
						'REGPID' => $this->Q['regpid'] . '&'. MYSID,
						'TITLE' => $base->getLang('PEMBATALAN PEMESANAN'),
						'LOGIN' => $base->getLang('Batalkan Pesanan'),
						'REASON' => $base->getLang('Alasan Keluar'),
						'ENTER' => $base->getLang('Password Otorisasi'),
						'CLOSE' => $base->getLang('Tutup'),
						'PERHATIAN'	=>$base->getLang('PERHATIAN'),
						'AKSI INI AKAN MENGHAPUS DATA PESANAN RADIOLOGI DARI DATABASE'	=>$base->getLang('AKSI INI AKAN MENGHAPUS DATA PESANAN RADIOLOGI DARI DATABASE'),
						'Berikut_adalah_informasi_pesanan_yang_akan_anda_hapus'=>$base->getLang('Berikut adalah informasi pesanan yang akan anda hapus'),
						'No. Order'	=>$base->getLAng('No Order'),
						'Nama Pasien'	=>$base->getLang('Nama Pasien'),
						'Peminta'	=>$base->getLang('Peminta'),
						'Ruang'		=>$base->getLang('Ruang'),
						'Jenis Pemeriksaan'	=>$base->getLang('Jenis Pemeriksaan'),
						'Untuk_lebih_memastikan,_harap_konfirmasi_lagi_kepada_pihak_pemesan,_sebelum_Anda_melakukan_aksi_ini'	=>$base->getLang('Untuk lebih memastikan, harap konfirmasi lagi kepada pihak pemesan, sebelum Anda melakukan aksi ini'),
						'VACT_REF' =>$act_ref,
						'HREF' =>$href,
						'N_PASIEN' =>$rs->fields['name_real']." ".$rs->fields['name_marga'],
						'N_ORDER' =>$this->get_admit_id($romid),
						'PEMINTA' =>$dr_peminta,
						'RUANG' =>$ruang,
						'JNS_PERIKSA' =>$jns,
						'ERRMSG' => $error
					));
		$this->tpl = $tpl;
	}/*}}}*/

	  function sub_get_update_list_order($base)/*{{{*/
  	{
    $sql ="SELECT       a.romid,a.regpid,x.modify_time,now()- interval '5 minute'
            FROM        radiologi_order a LEFT JOIN person d ON a.create_id = d.pid,person b,regpatient c,bill_patient x
            WHERE       a.regpid=c.regpid
            AND         b.pid=c.pid
            AND (
            (c.current_dept_nr=(SELECT d.did FROM department d WHERE d.dept_code='rad')
                )
            OR (c.is_inpatient='t' AND c.is_discharged='f')
            OR (c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code='rad')
                AND c.current_dept_nr<>(SELECT d.did FROM department d WHERE d.dept_code= 'RI')
                )
            ) AND c.is_perjanjian='f' AND x.modify_time > now()- interval '5 second'
            AND x.regpid = c.regpid
            AND x.is_closed='t'
            ORDER BY a.tgl_order desc";
    $rs = $base->dbQuery($sql);
  //  echo "<pre>".$sql."</pre>";
    if(!$rs->EOF)
    {
      $ret = "-= Ada Order Radiologi Selsai =-";
    }

    echo $ret;
    exit();
  	}/*}}}*/

	
        function sub_radiologi_list_order($base) /*{{{*/
        {
            //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('radiologi_list_order.html');

            $tpl->defineDynamicBlock('row');
            $nop = $this->get_var('nop');
            $pid = preg_replace("/\D/", "", $this->get_var('pid'));
            $regpid = preg_replace("/\D/", "", $this->get_var('regpid')); // ambil regpid dari no_reg
            $regpid_ori = $regpid;
            $regpid = $this->get_reg_id($base, $regpid); // ketemu deh regpidnya
            $romid = preg_replace("/\D/", "", $this->get_var('romid'));
            $name_real = strtolower($this->get_var('name_real'));
            $stgl_order = $this->get_var('stanggal_order', date('d-m-Y', strtotime('-2 month')));
            $etgl_order = $this->get_var('etanggal_order', date('d-m-Y'));
            $rgrid = $this->get_var('rgrid');
            $did_ugd = $this->get_var('did_ugd');
            $is_inp = $this->get_var('is_inp');
            $room_id = $this->get_var('room_id');
            $is_finished = $this->get_var('is_finished');
            $status_bill = $this->get_var('status_bill', 'x');
            $is_valid = $this->get_var('is_valid', 'x');
			$group_rad = $this->get_var('group_rad', '' ,'txt');
            
            $fgid = $this->get_var('fgid');

            // cek regpid by icep
            if ($nop != '') {
                $data['no_photo'] = $this->get_var('no_photo');

                $sqr = "SELECT * FROM radiologi_order_mst WHERE romid = " . $romid;
                $rr = $base->dbQuery($sqr);
                $sqlu = $base->db->GetUpdateSQL($rr, $data);
                $ok = $base->dbQuery($sqlu);

                die('<script language="javascript">window.location.replace(\'?mod=radiologi_list_order&' . MYSID . '\');</script>');
            }

            if ($romid == '' || $is_finished != 't')
                $tpl->assign("JAVA", "");
            else {
                $tpl->assign("JAVA", "<script language=\"javascript\">if(confirm('" . $base->getLang('Print Hasil Pemeriksaan') . " ?')) popFullScreen('?mod=radiologi_result&romid=" . $romid . "&" . MYSID . "');</script>");
                $romid = '';
                $regpid = '';
            }

            $sql_kat = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
            $rs_kat = $base->dbQuery($sql_kat);
            $cbkat = $rs_kat->GetMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"');

            $sqlu = "SELECT name_formal, did FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal";
            $rsu = $base->dbQuery($sqlu);
            $cbugd = $rsu->GetMenu2('did_ugd', $did_ugd, true, false, 0, 'class="textbox" id="did_ugd"');

            $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                                        SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                                        SELECT 'IGD'  AS name, 'z' AS id UNION 
																				SELECT 'MCU' AS name, 'm' AS id 
                                        ORDER BY id";
            $rstp = $base->dbQuery($sqltp);
            $cbtypereg = $rstp->GetMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

            $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
            $rsr = $base->dbQuery($sqlr);
            $cbroom = $rsr->GetMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"');

            $sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
                                        SELECT 'Lunas' AS name, 't' AS id UNION
                                        SELECT 'Belum Lunas'  AS name, 'f' AS id
                                        ORDER BY id DESC";
            $rssb = $base->dbQuery($sqlsb);
            $cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

            $sqlk = "SELECT 'Semua' AS name, 'x' AS id UNION
                                        SELECT 'Konfirmasi' AS name, 't' AS id UNION
                                        SELECT 'Belum Konfirmasi'  AS name, 'f' AS id
                                        ORDER BY id DESC";
            $rsk = $base->dbQuery($sqlk);
            $cbkonf = $rsk->getMenu2('is_valid', $is_valid, false, false, 0, 'class="textbox" id="is_valid"');

            $sqlfg = "SELECT fgname,fgid from firm_group
                                        UNION SELECT 'UMUM' AS fgname,0 AS fgid order by fgid";
            $rsfg = $base->dbQuery($sqlfg);
            $cbfirm_gruop = $rsfg->getMenu2('fgid', $fgid, true, false, 0, 'class="textbox" id="fgid"');

			$sql_group = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
            $rsr = $base->dbQuery($sql_group);
            $cbgroup = $rsr->GetMenu2('group_rad', $group_rad, true, false, 0, 'class="textbox" id="group_rad"');

	    if ($this->S['userdata']->pid != '') {
		 $sql_dok = '';
                $is_dokter = $base->dbGetOne("SELECT true FROM list_dokter WHERE pid = {$this->S['userdata']->pid} LIMIT 1");
                if ($is_dokter == 't') {
                    $sql_dok= " AND a.tester_id = " . $this->S['userdata']->pid;

                    $stat_pacs = $this->get_var('status_pacs', 't');
                }else{
                    $stat_pacs = $this->get_var('status_pacs', 'x');
                }
            }

	    $sqlp = "SELECT 'Semua' AS name, 'x' as id UNION
                                SELECT 'Sudah Ada' as name, 't' as id UNION
                                SELECT 'Belum Ada' as name, 'f' as id
                                ORDER BY id DESC";
            $rspacs = $base->dbQuery($sqlp);
            $cbpacs = $rspacs->getMenu2('status_pacs', $stat_pacs, true, false, 0, 'class="textbox" id="status_pacs"');

            $tpl->assign(array(
                'TITLE_LIST_ORDER'                              => $base->getLang('List Order Test Radiologi'),
                'NO'                                                    => $base->getLang('No'),
                'NO_RM'                                                 => $base->getLang('No.RM'),
                'NO_REGISTRASI'                                 => $base->getLang('No.Registrasi'),
                'NM_PASIEN'                                             => $base->getLang('Nama Pasien'),
                'NO_ORDER'                                              => $base->getLang('No. Order / No. Foto'),
                'NOP'                                           => $base->getLang('No Photo'),
                'JNS_PASIEN'                                    => $base->getLang('Tipe kunjungan'),
                'TGL_ORDER'                                     => $base->getLang('Tgl.Order'),
                'EDIT'                                                  => $base->getLang('Isi Diagnosa'),
                'Penjamin'                                              => $base->getLang('Penjamin'),
                'Permintaan_Cito'                               => $base->getLang('Permintaan Cito'),
                'Tambah/Lihat Hasil Radiologi'  => $base->getLang('Tambah/Lihat Hasil Radiologi'),
                'IMG1'                                                  => "<img src=\"images/icon/note.gif\" alt=\"" . $base->getLang('Tambah\lihat Hasil Radiologi') . "\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'IMG2'                                                  => "<img src=\"images/icon/not_confirmed.gif\" alt=\"Not Confirm\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'IMG3'                                                  => "<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'IMG4'                                                  => "<img src=\"images/icon/data_medis.gif\" alt=\"" . $base->getLang('Laporan Laboratorium') . "\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'IMG5'                                                  => "<img src=\"images/icon/discharge.gif\" alt=\"" . $base->getLang('Pasien Keluar') . "\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'IMG6'                                                  => "<img src=\"images/icon/cancel_admission.gif\" alt=\"" . $base->getLang('Hapus Pesanan') . "\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
                'ALT1'                                                  => $base->getLang('Tambah\lihat Hasil Lab'),
                'ALT2'                                                  => "Not Confirm",
                'ALT3'                                                  => "Confirmed",
                'ALT4'                                                  => $base->getLang('Laporan Laboratorium'),
                'ALT5'                                                  => $base->getLang('Pasien Keluar'),
                'ALT6'                                                  => $base->getLang('Hapus Pesanan'),
                'cpid'                                                  => $base->getLang('No. RM'),
                'creg'                                                  => $base->getLang('No.Reg'),
                'cromid'                                                => $base->getLang('No. Order / No. Foto'),
                'cnama'                                                 => $base->getLang('Nama'),
                'ORDER'                                                 => $base->getLang('Order Oleh'),
                'CONF'                                                  => $base->getLang('Konfirmasi Oleh'),
                'pid'                                                   => $this->get_var('pid'),
                'regpid'                                                => $is_finished != 't' ? $regpid_ori : '',
                'romid'                                                 => $is_finished != 't' ? $romid : '',
                'name_real'                                             => $this->get_var('name_real'),
                'Cari'                                                  => $base->getLang('Cari'),
                'SCARI_TANGGAL'                                 => $base->getLang('Perioda Tgl Order'),
                'ECARI_TANGGAL'                                 => $base->getLang('s/d'),
                'VSCARI_TANGGAL'                                => $stgl_order,
                'VECARI_TANGGAL'                                => $etgl_order,
                'KATEGORI'                                              => $base->getLang('Kategori'),
                'CBKAT'                                                 => $cbkat,
                'CBUGD'                                                 => $cbugd,
                'TYPE_REG'                                              => $base->getLang('Jenis Registrasi'),
                'CBTYPE_REG'                                    => $cbtypereg,
                'ROOM'                                                  => $base->getLang('Ruangan'),
                'CBROOM'                                                => $cbroom,
                'CBSTATBILL'                                    => $cbstatbill,
                'CBCONF'                                                => $cbkonf,
                'CBFIRM_GROUP'                                  => $cbfirm_gruop,
                'CBSTAT_PACS'                                   => $cbpacs,
				'CB_GROUP_RAD'									=> $cbgroup,
                'SID'                                                   => MYSID
            ));

            $sql = "SELECT a.romid, a.regpid, a.status, a.is_valid, a.tgl_order, ro.roid, a.konfirm_id, b.name_real, b.pid, b.name_marga, c.nama_bebas, c.current_dept_nr, c.is_inpatient,
                                                DATE_PART('hour', a.tgl_order) || ':' || DATE_PART('minute', a.tgl_order) AS waktu, b.ifirm_id,
                                                c.ifirm_id AS penjamin, d.name_real AS confirm_by
                                                ,a.notes,a.tgl_sampling, x.is_closed as acknowledge_kasir,fg.fgname
						,(COALESCE(hr.room_prefix, '') || ' ' || COALESCE(hr.room_nr, '')) as nama_ruangan,hc.class_name AS nama_kelas,g.name_formal
						, (CASE WHEN COALESCE(bp.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill
    						, bp.is_closed, ro.is_cito as is_cito_1
						, rs.rgrid, rg.rad_group_name, ro.no_scan as no_foto, ro.pacs_status, ro.pacs_time
					FROM radiologi_order_mst a
					LEFT JOIN radiologi_order ro ON ro.romid = a.romid
                                        LEFT JOIN regpatient f ON (a.regpid = f.regpid)
                                        LEFT JOIN department g ON (f.current_dept_nr = g.did)
                                        LEFT JOIN note_patient x ON a.romid = x.romid AND a.regpid = x.regpid
					LEFT JOIN radiologi_setup rs ON rs.rsid = ro.rsid
      					LEFT JOIN radiologi_group rg ON rg.rgrid = rs.rgrid
					LEFT JOIN bill_patient_row bpr ON bpr.bill_id = ro.roid AND bpr.bphid = 5
					LEFT JOIN bill_patient bp ON bp.bpid = bpr.bpid
                                        LEFT JOIN person d ON a.confirmed_id = d.pid, person b, regpatient c
                                        LEFT JOIN insurance_firm ins ON ins.ifirm_id = c.ifirm_id
                                        LEFT JOIN firm_group fg ON ins.fgid = fg.fgid
					LEFT JOIN hotel_bed hb ON hb.hbid = c.current_bed_nr
      					LEFT JOIN hotel_room hr ON hr.hrid = hb.hrid
      					LEFT JOIN hotel_class hc ON hc.hcid = hr.hcid
                                WHERE a.regpid = c.regpid AND b.pid = c.pid
                                --AND c.is_perjanjian = 'f'
                                AND a.status = 'f' AND a.source IS NULL";

            if ($stgl_order == "") $stgl_order = "01-01-1970";

	    $name_real = strtolower($name_real);
	    $sql .= $sql_dok;
            if ($pid != '') $sql .= " AND b.pid = " . $pid;
            if ($regpid != '') $sql .= " AND c.regpid = " . $regpid;
            if ($romid != '') $sql .= " AND a.romid = " . $romid;
            if ($name_real != '') $sql .= " AND LOWER(TRIM(COALESCE(b.name_real, '') || COALESCE(c.nama_bebas, ''))) LIKE '%$name_real%'";
            if ($stgl_order != '' && $etgl_order != '') $sql .= " AND DATE(a.tgl_order) BETWEEN DATE('$stgl_order') AND DATE('$etgl_order')";
            if ($did_ugd) $sql .= " AND c.current_dept_nr = " . $did_ugd;
            // if ($is_inp) $sql .= " AND c.is_inpatient = '$is_inp'";
            if ($is_inp != '') {
                if ($is_inp == 'z')
                    $sql .= " AND c.current_dept_nr = 18";
                elseif ($is_inp == 't')
                    $sql .= " AND c.is_inpatient = 't'";
                elseif ($is_inp == 'f')
                    $sql .= " AND c.is_inpatient = 'f' AND c.current_dept_nr != 18";
								elseif ($is_inp == 'm')
										$sql .= "  AND c.current_dept_nr = 27";
            }

            if ($room_id) $sql .= " AND TRIM(e.room_prefix) = '$room_id'";
            if ($status_bill != 'x') $sql .= " AND COALESCE(bp.is_closed, 'f') = '$status_bill'";
            if ($is_valid != 'x') $sql .= " AND a.is_valid = '$is_valid'";
            if ($fgid == 0 && $fgid != '')
                $sql .= " AND (c.ifirm_id IS NULL OR c.ifirm_id = 0)";
            elseif ($fgid != '' && $fgid != 0)
                $sql .= " AND ins.fgid = " . $fgid; 

			if ($group_rad != '') $sql .= " AND rg.rgrid = $group_rad";

	    $sql .= " GROUP BY a.romid, a.regpid, a.status, a.is_valid, a.tgl_order, ro.roid, a.konfirm_id
	, b.name_real, b.pid, b.name_marga, c.nama_bebas, c.current_dept_nr, c.is_inpatient, waktu, b.ifirm_id
    , c.ifirm_id, d.name_real,a.notes,a.tgl_sampling,acknowledge_kasir, rs.rgrid, rg.rad_group_name, ro.no_scan, ro.pacs_status, ro.pacs_time,fg.fgname
    , nama_ruangan,hc.class_name,g.name_formal, status_bill, bp.is_closed, is_cito_1, bp.modify_time";
            $sql .= " ORDER BY a.romid ASC,ro.is_cito  DESC,bp.modify_time ASC";

            $rss = $base->db->Execute($sql);
            $data_all = [];

            while (!$rss->EOF) {
                $romid = $rss->fields['romid'];
                $do_include = true;

                if ($stat_pacs != 'x') {
                    $id = $this->get_admit_key($romid);
                    $curl = curl_init();
                    curl_setopt_array($curl, [
                        CURLOPT_PORT => "3101",
                        CURLOPT_URL => "http://localhost:3101/get-image-id?id=" . $id,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 10,
                        CURLOPT_HTTPHEADER => [
                            "Content-Type: application/json"
                        ],
                    ]);

                    $response = curl_exec($curl);
                    $err = curl_error($curl);
                    curl_close($curl);

                    if ($err) {
                        $do_include = false;
                    } else {
                        $data = json_decode($response, true);

                        if ($stat_pacs == 't') {
                            if (empty($data) && !isset($data[0])) {
                                $rss->MoveNext();
                                continue;
                            }
                        } else if ($stat_pacs == 'f') {
                            if (!empty($data) && isset($data[0])) {
                                $rss->MoveNext();
                                continue;
                            }
                        }
                    }

                    $data_all[] = $rss->fields; // simpan baris
		} else {
                    $data_all[] = $rss->fields;
                }
                $rss->MoveNext();
            }

            $total_rows = count($data_all);
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            if ($page < 1) $page = 1;

            $maxnum = $base->kcfg['maxnum'];
            $offset = ($page - 1) * $maxnum;
            $paginated_data = array_slice($data_all, $offset, $maxnum);

            // Jumlah halaman
            $total_pages = ceil($total_rows / $maxnum);
            $l = "";

            if ($total_rows > $maxnum) {
                $query = $_GET;

                // PERTAMA dan SEBELUM
                if ($page > 1) {
                    $query['page'] = 1;
                    $l .= "<a href=\"?" . http_build_query($query) . "\"><b>PERTAMA</b></a>&nbsp;";

                    $query['page'] = $page - 1;
                    $l .= "<a href=\"?" . http_build_query($query) . "\"><b>SEBELUM</b></a>&nbsp;";
                } else {
                    $l .= "<span style='color:#ccc'><b>PERTAMA</b></span>&nbsp;";
                    $l .= "<span style='color:#ccc'><b>SEBELUM</b></span>&nbsp;";
                }

                // Batas tampilan angka halaman (misalnya tampil 20 halaman di kiri-kanan)
                $display_range = 20;
                $start = max(1, $page - $display_range);
                $end = min($total_pages, $page + $display_range);

                for ($i = $start; $i <= $end; $i++) {
                    $query['page'] = $i;
                    if ($i == $page) {
                        $l .= "<b>[$i]</b>&nbsp;";
                    } else {
                        $l .= "<a href=\"?" . http_build_query($query) . "\">$i</a>&nbsp;";
                    }
                }

                if ($end < $total_pages) {
                    $l .= "...&nbsp;";
                }

                // SESUDAH dan TERAKHIR
                if ($page < $total_pages) {
                    $query['page'] = $page + 1;
                    $l .= "<a href=\"?" . http_build_query($query) . "\"><b>SESUDAH</b></a>&nbsp;";

                    $query['page'] = $total_pages;
                    $l .= "<a href=\"?" . http_build_query($query) . "\"><b>TERAKHIR</b></a>";
                } else {
                    $l .= "<span style='color:#ccc'><b>SESUDAH</b></span>&nbsp;";
                    $l .= "<span style='color:#ccc'><b>TERAKHIR</b></span>";
                }

                $tpl->assign('PREVNEXT', $l);
            } else {
                $tpl->assign('PREVNEXT', '');
            }


            $no = 1;
            $kosong = "<tr><td colspan=\"10\" align=\"center\"><font color=\"red\">" . $base->getLang('Tidak ada data baru') . " !</font></td></tr>";
            if (empty($paginated_data)) {
                $tpl->assign([
                    'row' => '',
                    'KOSONG' => $kosong
                ]);
            } else {
                $d = new DateParse;
                $tpl->assign('KOSONG', '');

                foreach ($paginated_data as $row) {
                    $romid = $row['romid'];
                    $regpid = $row['regpid'];
                    $status = $row['status'];
                    $discharge = $print = $img = '';
                    $img_cancel = "<a title=\"Hapus Order\" href=\"\" onclick=\"NewWindow('?mod=radiologi_cancel&regpid=$regpid&romid=$romid&authgid=5&" . MYSID . "','', 600, 400,'yes');return false;\">Hapus</a>";
                    $img_print = "<a href=\"#\" onclick=\"popFullScreen('?mod=radiologi_result&romid=$romid&" . MYSID . "');\"><img src=\"images/icon/data_medis.gif\" border=\"0\" alt=\"" . $base->getLang('Cetak Hasil Pemeriksaan') . "\" /></a>";
                    $img_out = "<a title=\"Pasien Keluar\" href=\"\" onclick=\"NewWindow('?mod=radiologi_discharge&act_ref=radiologi&regpid=$regpid&romid=$romid&" . MYSID . "','', 600, 400,'yes');return false;\">Pasien Keluar</a>";
                    $img_out_inap = "<a style=\"float: left;\" href=\"\" onClick=\"NewWindow('?mod=radiologi_discharge&act_ref=radiologi_inap&regpid=$regpid&romid=$romid&" . MYSID . "', 'kamar', '500', '300', 'yes');return false;\"><img src=\"images/icon/discharge.gif\" alt=\"" . $base->getLang('Pasien Keluar') . "\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" /></a>";

                    // Tampilkan / sembunyikan discharge/print
                    if ($status != 'f') {
                        $did_rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'rad'");
                        $discharge = ($row['is_inpatient'] == 't' || $row['current_dept_nr'] != $did_rad) ? $img_out_inap : $img_out;
                        $print = $img_print;
                    }

                    if ($status != 'f') {
                        $did_rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'rad'");
                        $discharge = ($row['is_inpatient'] == 't' || $row['current_dept_nr'] != $did_rad) ? $img_out_inap : $img_out;
                        $print = $img_print;
                    }

                    $bgcolor = ($row['is_cito_1'] == 't') ? 'pink' : '#EEEEEE';

                    // Tentukan jenis pasien
                    if ($row['is_inpatient'] == 't') {
                        $type_kun = "Rawat Inap - {$row['nama_kelas']} - {$row['nama_ruangan']}";
                    } else {
                        $dept_nr = $row['current_dept_nr'];
                        $tipe = $base->dbGetOne("SELECT dept_code FROM department WHERE did = '$dept_nr'");
                        if ($tipe == "ugd")
                            $type_kun = "I.G.D";
                        elseif ($tipe == "ponek")
                            $type_kun = "I.G.D Ponek";
                        elseif ($tipe == "rad")
                            $type_kun = "Rawat Jalan Radiologi";
                        elseif ($tipe == "mcu")
                            $type_kun = "Medical Check Up";
                        else
                            $type_kun = $rs->fields['name_formal'];
                    }

                    // Jika belum dikonfirmasi
                    if ($row['is_valid'] != 't') {
                        $img = '';
                    } else {
                        $img = ($status == 'f') ? '' : $print . $discharge;
                    }

                    // Jika sudah dibayar, hilangkan cancel
                    $didrad = 5;
                    $rb = $base->dbGetOne("SELECT COUNT(bpid)
                                        FROM bill_patient_row
                                        WHERE bpid IS NOT NULL AND regpid = $regpid AND bphid = $didrad
                                        AND bill_id IN (SELECT roid FROM radiologi_order WHERE romid = $romid)");
                    if ($rb > 0) $img_cancel = '';

                    // Jika acknowledge tapi belum bill
                    if ($row['status_bill'] == '' && $row['acknowledge_kasir'] == 't') {
                        $row['status_bill'] = '<font color=red><b>Acknowledge Kasir</b></font>';
                    }

                    // Ambil param pemeriksaan
                    $param_rs = $base->dbQuery("SELECT a.rsid, a.jenis_periksa FROM radiologi_setup a, radiologi_order b WHERE b.romid = $romid AND a.rsid = b.rsid");
                    $param = '<span>Pemeriksaan: </span>';
                    while (!$param_rs->EOF) {
                        $param .= "<span>&emsp; - " . $param_rs->fields['jenis_periksa'] . "</span>";
                        $param_rs->MoveNext();
                    }

                    $name_person = $row['name_real'] . ' ' . $row['name_marga'];
                    $name_bebas = $row['nama_bebas'];
                    $name_pasien = $row['pid'] > 0 ? $name_person : $name_bebas;

                    // User pemesan
                    $user_order = $base->dbGetOne("SELECT e.name_real AS order FROM radiologi_order d, person e WHERE d.create_id = e.pid AND d.romid = $romid LIMIT 1");
                    $tpl->assignDynamic('row', array(
                        'VPEN'               => $row['penjamin'] == '' ? '<font><b>UMUM</b></font>' : '<font><b>' . $row['fgname'] . '</b></font><br>' . $this->get_firm_name_by_reg($base, $regpid),
                        'VNO'                => $no + $num,
                        'VNO_RM'             => $row['pid'] == 0 ? "<em>Px Bebas</em>" : str_replace('-', '', $this->get_medical_record_id($row['pid'])),
                        'VNO_REGISTRASI'     => $this->get_admit_id($regpid),
                        'VNM_PASIEN'         => $name_pasien,
                        'VTGL_ORDER'         => $d->dbtstamp2string($row['tgl_order']) . " " . $row['waktu'],
                        'VTGL_SAM'           => $d->dbtstamp2string($row['tgl_sampling']),
                        'VNO_ORDER'          => $this->get_admit_key($romid),
                        'VNOP'               => $row['no_photo'],
                        'VPACS'              => $row['pacs_status'] == 'AVAILABLE' && $row['pacs_time'] != '' ? 'Sudah Kirim Gambar' : '',
                        'V_ROMID'            => $romid,
                        'V_ROID'             => $row['roid'],
                        'VPID'               => $row['pid'],
                        'VREGPID'            => $regpid,
                        'VORDER'             => $user_order,
                        'VCONF'              => $row['confirm_by'],
                        'VCONF_DATANG'       => ($row['konfirm_id']) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . $row['konfirm_id']) : '',
                        'VJNS_PASIEN'        => $type_kun,
                        'BGCOLOR'            => $bgcolor,
                        'IMG2'               => ($img_cancel != '') ? '<li>' . $img_cancel . '</li>' : '',
                        'IMG'                => ($img != '') ? '<li>' . $img . '</li>' : '',
                        'VKATEGORI'          => $row['rad_group_name'],
                        'VSTAT_BILL'         => $row['status_bill'],
                        'ISCITO'             => ($row['is_cito'] == 't') ? '<font style="color:red">Cito</font>' : '',
                        'ONCLICK'            => $row['status'] == 't' ? 'onclick="otorisasi(\'' . $regpid . '_' . $romid . '\');return false;"' : '',
                        'CAT_KLINIS'         => $row['notes'],
                        'VKONFIRMASI'        => ($row['is_valid'] == 't') ? '<font color="black">Confirmed</font>' : '<font color="red">Unconfirmed</font>',
                        'TDCONFIRM_STYLE'    => ($row['is_valid'] == 't') ? 'background: #83ff92' : 'background: #ff7e7e',
                        'PARAM'              => $param,
                    ));

                    $tpl->parseConcatDynamic('row');
                    $no++;
                }
            }


            $this->tpl = $tpl;
        } /*}}}*/


	/*---------------------Radiologi List Order--------------------*/
	function sub_radiologi_list_order_olddd ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        	$tpl = $base->_get_tpl('radiologi_list_order.html');

		$tpl ->defineDynamicBlock('row');
		$nop = $this->get_var('nop');
		$pid = preg_replace("/\D/", "", $this->get_var('pid'));
		$regpid = preg_replace("/\D/", "", $this->get_var('regpid')); // ambil regpid dari no_reg
		$regpid_ori = $regpid;
		$regpid = $this->get_reg_id($base, $regpid); // ketemu deh regpidnya
		$romid = preg_replace("/\D/", "", $this->get_var('romid'));
		$name_real = strtolower($this->get_var('name_real'));
		$stgl_order = $this->get_var('stanggal_order', date('d-m-Y', strtotime('-2 month')));
		$etgl_order = $this->get_var('etanggal_order', date('d-m-Y'));
		$rgrid = $this->get_var('rgrid');
		$did_ugd = $this->get_var('did_ugd');
		$is_inp = $this->get_var('is_inp');
		$room_id = $this->get_var('room_id');
		$is_finished = $this->get_var('is_finished');
		$status_bill = $this->get_var('status_bill', 'x');
		$is_valid = $this->get_var('is_valid', 'x');
		$stat_pacs = $this->get_var('status_pacs', 'x');
		$fgid = $this->get_var('fgid');

		// cek regpid by icep
		if ($nop != '')
		{
			$data['no_photo'] = $this->get_var('no_photo');

			$sqr = "SELECT * FROM radiologi_order_mst WHERE romid = ".$romid;
			$rr = $base->dbQuery($sqr);
			$sqlu = $base->db->GetUpdateSQL($rr, $data);
			$ok = $base->dbQuery($sqlu);

			die('<script language="javascript">window.location.replace(\'?mod=radiologi_list_order&'.MYSID.'\');</script>');
		}

		if ($romid == '' || $is_finished != 't')
			$tpl->assign("JAVA", "");
		else
		{
			$tpl->assign("JAVA", "<script language=\"javascript\">if(confirm('".$base->getLang('Print Hasil Pemeriksaan')." ?')) popFullScreen('?mod=radiologi_result&romid=".$romid."&".MYSID."');</script>");
			$romid = '';
			$regpid = '';
		}

		$sql_kat = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
		$rs_kat = $base->dbQuery($sql_kat);
		$cbkat = $rs_kat->GetMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"');

		$sqlu = "SELECT name_formal, did FROM department WHERE dept_code IN ('ugd', 'ponek') ORDER BY name_formal";
		$rsu = $base->dbQuery($sqlu);
		$cbugd = $rsu->GetMenu2('did_ugd', $did_ugd, true, false, 0, 'class="textbox" id="did_ugd"');

		$sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
				SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
				SELECT 'IGD'  AS name, 'z' AS id
				ORDER BY id";
		$rstp = $base->dbQuery($sqltp);
		$cbtypereg = $rstp->GetMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

		$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsr = $base->dbQuery($sqlr);
		$cbroom = $rsr->GetMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"');

		$sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
				SELECT 'Lunas' AS name, 't' AS id UNION
				SELECT 'Belum Lunas'  AS name, 'f' AS id
				ORDER BY id DESC";
		$rssb = $base->dbQuery($sqlsb);
		$cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

		$sqlk = "SELECT 'Semua' AS name, 'x' AS id UNION
				SELECT 'Konfirmasi' AS name, 't' AS id UNION
				SELECT 'Belum Konfirmasi'  AS name, 'f' AS id
				ORDER BY id DESC";
		$rsk = $base->dbQuery($sqlk);
		$cbkonf = $rsk->getMenu2('is_valid', $is_valid, false, false, 0, 'class="textbox" id="is_valid"');

		$sqlfg = "SELECT fgname,fgid from firm_group
				  UNION SELECT 'UMUM' AS fgname,0 AS fgid order by fgid";
		$rsfg = $base->dbQuery($sqlfg);
		$cbfirm_gruop = $rsfg->getMenu2('fgid', $fgid, true, false, 0, 'class="textbox" id="fgid"');

		$sqlp = "SELECT 'Semua' AS name, 'x' as id UNION
			SELECT 'Sudah Ada' as name, 't' as id UNION
			SELECT 'Belum Ada' as name, 'f' as id
			ORDER BY id DESC";
		$rspacs = $base->dbQuery($sqlp);
		$cbpacs = $rspacs->getMenu2('status_pacs', $stat_pacs, true, false, 0, 'class="textbox" id="status_pacs"');

		$tpl->assign(array(
			'TITLE_LIST_ORDER' 				=> $base->getLang('List Order Test Radiologi'),
			'NO'							=> $base->getLang('No'),
			'NO_RM'							=> $base->getLang('No.RM'),
			'NO_REGISTRASI'					=> $base->getLang('No.Registrasi'),
			'NM_PASIEN'						=> $base->getLang('Nama Pasien'),
			'NO_ORDER'						=> $base->getLang('No. Order / No. Foto'),
			'NOP'       					=> $base->getLang('No Photo'),
			'JNS_PASIEN'					=> $base->getLang('Tipe kunjungan'),
			'TGL_ORDER' 					=> $base->getLang('Tgl.Order'),
			'EDIT'							=> $base->getLang('Isi Diagnosa'),
			'Penjamin'						=> $base->getLang('Penjamin'),
			'Permintaan_Cito'				=> $base->getLang('Permintaan Cito'),
			'Tambah/Lihat Hasil Radiologi'	=> $base->getLang('Tambah/Lihat Hasil Radiologi'),
			'IMG1'							=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Tambah\lihat Hasil Radiologi')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'IMG2'							=> "<img src=\"images/icon/not_confirmed.gif\" alt=\"Not Confirm\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'IMG3'							=> "<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'IMG4'							=> "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Laporan Laboratorium')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'IMG5'							=> "<img src=\"images/icon/discharge.gif\" alt=\"".$base->getLang('Pasien Keluar')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'IMG6'							=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"".$base->getLang('Hapus Pesanan')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" />",
			'ALT1'							=> $base->getLang('Tambah\lihat Hasil Lab'),
			'ALT2'							=> "Not Confirm",
			'ALT3'							=> "Confirmed",
			'ALT4'							=> $base->getLang('Laporan Laboratorium'),
			'ALT5'							=> $base->getLang('Pasien Keluar'),
			'ALT6'							=> $base->getLang('Hapus Pesanan'),
			'cpid'							=> $base->getLang('No. RM'),
			'creg'							=> $base->getLang('No.Reg'),
			'cromid'						=> $base->getLang('No. Order / No. Foto'),
			'cnama'							=> $base->getLang('Nama'),
			'ORDER'							=> $base->getLang('Order Oleh'),
			'CONF'							=> $base->getLang('Konfirmasi Oleh'),
			'pid'							=> $this->get_var('pid'),
			'regpid'						=> $is_finished != 't' ? $regpid_ori : '',
			'romid'							=> $is_finished != 't' ? $romid : '',
			'name_real'						=> $this->get_var('name_real'),
			'Cari'							=> $base->getLang('Cari'),
			'SCARI_TANGGAL'					=> $base->getLang('Perioda Tgl Order'),
			'ECARI_TANGGAL'					=> $base->getLang('s/d'),
			'VSCARI_TANGGAL'				=> $stgl_order,
			'VECARI_TANGGAL'				=> $etgl_order,
			'KATEGORI'						=> $base->getLang('Kategori'),
			'CBKAT'							=> $cbkat,
			'CBUGD'							=> $cbugd,
			'TYPE_REG'						=> $base->getLang('Jenis Registrasi'),
			'CBTYPE_REG'					=> $cbtypereg,
			'ROOM'							=> $base->getLang('Ruangan'),
			'CBROOM'						=> $cbroom,
			'CBSTATBILL'					=> $cbstatbill,
			'CBCONF'						=> $cbkonf,
			'CBFIRM_GROUP'					=> $cbfirm_gruop,
			'CBSTAT_PACS'					=> $cbpacs,
			'SID'							=> MYSID
		));

		$sql = "SELECT a.*, b.name_real, b.pid, b.name_marga, c.nama_bebas, c.current_dept_nr, c.is_inpatient,
					DATE_PART('hour', a.tgl_order) || ':' || DATE_PART('minute', a.tgl_order) AS waktu, b.ifirm_id,
					c.ifirm_id AS penjamin, d.name_real AS confirm_by, bb.status_bill, bb.is_closed,bb.is_cito
					,a.notes,a.tgl_sampling, x.is_closed as acknowledge_kasir, aa.rgrid, aa.rad_group_name,aa.no_scan as no_foto, aa.pacs_status, aa.pacs_time,fg.fgname
					,(COALESCE(e.room_prefix, '') || ' ' || COALESCE(e.room_nr, '')) as nama_ruangan,e.class_name AS nama_kelas,g.name_formal
				FROM radiologi_order_mst a
				LEFT JOIN regpatient f ON (a.regpid = f.regpid)
        LEFT JOIN department g ON (f.current_dept_nr = g.did)
				LEFT JOIN note_patient x ON a.romid = x.romid AND a.regpid = x.regpid
				LEFT JOIN (SELECT d.no_scan, e.rgrid, d.romid, f.rad_group_name, d.pacs_status, d.pacs_time
                    FROM radiologi_order d, radiologi_setup e, radiologi_group f
                    WHERE e.rsid=d.rsid AND f.rgrid=e.rgrid
                    GROUP BY d.no_scan, e.rgrid, d.romid, f.rad_group_name, d.pacs_status, d.pacs_time) aa ON a.romid=aa.romid
				LEFT JOIN (SELECT a.romid, c.is_closed, (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill,a.is_cito,c.modify_time
										FROM radiologi_order a
										JOIN bill_patient_row b ON a.roid = b.bill_id AND b.bphid = 5
										LEFT JOIN bill_patient c ON b.bpid = c.bpid
										WHERE DATE(b.input_date) >= DATE('".$stgl_order."')
										GROUP BY a.romid, c.is_closed, status_bill,a.is_cito,c.modify_time) bb ON a.romid = bb.romid
				LEFT JOIN person d ON a.confirmed_id = d.pid, person b, regpatient c
				LEFT JOIN insurance_firm ins ON ins.ifirm_id = c.ifirm_id
				LEFT JOIN firm_group fg ON ins.fgid = fg.fgid
				LEFT JOIN vhotel_allbed e ON c.current_bed_nr = e.hbid
			WHERE a.regpid = c.regpid AND b.pid = c.pid 
			--AND c.is_perjanjian = 'f' 
			AND a.status = 'f'";
	
	if($stgl_order == "") $stgl_order = "01-01-1970";


		if ($pid != '') $sql .= " AND b.pid = ".$pid;
		if ($regpid != '') $sql .= " AND c.regpid = ".$regpid;
		if ($romid != '') $sql .= " AND a.romid = ".$romid;
		if ($name_real != '') $sql .= " AND LOWER(coalesce(b.name_real,'')||coalesce(c.nama_bebas,'')) LIKE LOWER('%$name_real%')";
		if ($stgl_order != '' && $etgl_order != '') $sql .= " AND DATE(a.tgl_order) BETWEEN DATE('$stgl_order') AND DATE('$etgl_order')";
		if ($did_ugd) $sql .= " AND c.current_dept_nr = ".$did_ugd;
		// if ($is_inp) $sql .= " AND c.is_inpatient = '$is_inp'";
		if ($is_inp !='')
		{
			if ($is_inp == 'z')
				$sql .= " AND c.current_dept_nr = 18";
			elseif ($is_inp == 't')
				$sql .= " AND c.is_inpatient = 't'";
			elseif ($is_inp == 'f')
				$sql .= " AND c.is_inpatient = 'f' AND c.current_dept_nr != 18";
		}
		if ($room_id) $sql .= " AND TRIM(e.room_prefix) = '$room_id'";
		if ($status_bill != 'x') $sql .= " AND COALESCE(bb.is_closed, 'f') = '$status_bill'";
		if ($is_valid != 'x') $sql .= " AND a.is_valid = '$is_valid'";
		if ($fgid == 0 && $fgid != '')
			$sql .= " AND (c.ifirm_id IS NULL OR c.ifirm_id = 0)";
		elseif ($fgid != '' && $fgid != 0) 
			$sql .= " AND ins.fgid = ".$fgid;

		if ($this->S['userdata']->pid != '') {
			$is_dokter = $base->dbGetOne("SELECT true FROM list_dokter WHERE pid = {$this->S['userdata']->pid} LIMIT 1");
			if ($is_dokter == 't' && $this->S['userdata']->pid != -63) {
				$sql .= " AND a.tester_id = ".$this->S['userdata']->pid;
			}
		}

		$sql .= " ORDER BY a.romid ASC,bb.is_cito  DESC,bb.modify_time ASC";
//		if($this->S['userdata']->pid==1)myprint_r($sql);die();
		$rs = $base->dbQuery($sql);
		$rss = $base->db->Execute($sql);
		$count_row = $rss->RecordCount();
		$p = New TeraNavbar($base);
		$maxnum = $base->kcfg['maxnum'];
		$rs = $p->Execute($sql, $maxnum, $maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");

		if ($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] ."&nbsp;&nbsp;";

			$tpl->assign('PREVNEXT', $l);
		}
		else
			$tpl->assign('PREVNEXT', '');

		$kosong = "<tr><td colspan=\"10\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
		if ($rs->EOF)
		{
			$tpl->assign(array(
				'row' 		=> '',
				'KOSONG'	=> $kosong
			));
		}
		else
		{
			$d = New DateParse;
			$tpl->assign('KOSONG', '');
		}

		$num = (@intval($this->Q['row'])) * 15;
		$no = 1;
		$regpid = '';
		$no_order = '';
		while (!$rs->EOF)
		{		
			if($this->S['userdata']->pid == 1){
			
			if($stat_pacs != 'x'){
				$curl = curl_init();
	                        curl_setopt_array($curl, [
        	                        CURLOPT_PORT => "3101",
                	                CURLOPT_URL => "http://localhost:3101/get-image-id?id=" . $this->get_admit_key($rs->fields['romid']),
                        	        CURLOPT_RETURNTRANSFER => true,
                                	CURLOPT_MAXREDIRS => 10,
                                	CURLOPT_TIMEOUT => 30,
                                	CURLOPT_CUSTOMREQUEST => "GET",
                                	CURLOPT_POSTFIELDS => "",
                                	CURLOPT_HTTPHEADER => [
                                        	"Content-Type: application/json"
                                	],
                        	]);

				$response = curl_exec($curl);
                        	$err = curl_error($curl);
                        	curl_close($curl);

				if ($err) {
                               		die("cURL Error #:" . $err);
                        	} else {
					$data = json_decode($response, true);
				
					if ($stat_pacs == 't') {
    if (empty($data) && !isset($data[0])) {
        
        $rs->MoveNext();
        
        continue;
    }
} else if ($stat_pacs == 'f') {
    if (!empty($data) && isset($data[0])) {
        
        $rs->MoveNext();
        
        continue;
    }
}	
					$this->myprint_r($data);
				}

			}
			
			}	

			$tgl_selesai = $rs->fields['tgl_selesai'];
			$status = $rs->fields['status'];

			// $img = "<a style=\"float: left;\" href=\"\" onClick=\"NewWindow('?mod=radiologi_discharge&act_ref=radiologi&regpid=".$rs->fields['regpid']."&romid=".$rs->fields['romid']."&".MYSID."', 'kamar', '500', '300', 'yes');return false;\"><img src=\"images/icon/discharge.gif\" alt=\"".$base->getLang('Pasien Keluar')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" /></a>";
			$img = "<a title=\"Pasien Keluar\" href=\"\" onclick=\"NewWindow('?mod=radiologi_discharge&act_ref=radiologi&regpid=".$rs->fields['regpid']."&romid=".$rs->fields['romid']."&".MYSID."','', 600, 400,'yes');return false;\">Pasien Keluar</a>";
			$img2 = "<a style=\"float: left;\" href=\"\" onClick=\"NewWindow('?mod=radiologi_discharge&act_ref=radiologi_inap&regpid=".$rs->fields['regpid']."&romid=".$rs->fields['romid']."&".MYSID."', 'kamar', '500', '300', 'yes');return false;\"><img src=\"images/icon/discharge.gif\" alt=\"".$base->getLang('Pasien Keluar')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" /></a>";
			$img_print = "<a href=\"#\" onclick=\"popFullScreen('?mod=radiologi_result&romid=".$rs->fields['romid']."&".MYSID."');\"><img src=\"images/icon/data_medis.gif\" border=\"0\" alt=\"".$base->getLang('Cetak Hasil Pemeriksaan')."\" /></a>";
			$img_cancel = "<a href=\"\" onClick=\"NewWindow('?mod=radiologi_cancel&regpid=".$rs->fields['regpid']."&romid=".$rs->fields['romid']."&authgid=5&".MYSID."', 'cancel', '500', '400', 'yes');return false;\"><img src=\"images/icon/cancel_admission.gif\" alt=\"".$base->getLang('Hapus Pesanan')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\" /></a>";
			$img_cancel = "<a title=\"Hapus Order\" href=\"\" onclick=\"NewWindow('?mod=radiologi_cancel&regpid=".$rs->fields['regpid']."&romid=".$rs->fields['romid']."&authgid=5&".MYSID."','', 600, 400,'yes');return false;\">Hapus</a>";

			// case for tgl_selesai
			if ($status == 'f')
			{
				$discharge = '';
				$print = '';
			}
			else
			{
				// $img_cancel = "";
				$did_rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'rad'");
				if ($rs->fields['is_inpatient'] == 't' || $rs->fields['current_dept_nr'] <> $did_rad) $discharge = $img2;
				else $discharge = $img;

				$print = $img_print;
			}
			// end case for tgl_selesai

           		//$ro = $rs->fields['romid'];
           		 //$citoz = $base->dbGetOne("SELECT is_cito FROM radiologi_order WHERE romid = ".$romid);

			if ($rs->fields['is_cito_1'] == 't')
			{
				// $bgcolor="#F4BBB5";
				$bgcolor = "#FFE9E9";
				$bgcolor = "pink";
			}
			else
				$bgcolor = "#EEEEEE";

			if ($rs->fields['is_inpatient'] == 't')
				$type_kun = "Rawat Inap - ".$rs->fields['nama_kelas'].' - '.$rs->fields['nama_ruangan'];
			else
			{
				// untuk melihat tipe kunjungan pasien
				$dept_nr = $rs->fields['current_dept_nr'];
				$tipe = $base->dbGetOne("SELECT dept_code FROM department WHERE did = '$dept_nr'");

				if ($tipe == "ugd")
					$type_kun = "I.G.D";
				elseif ($tipe == "ponek")
					$type_kun = "I.G.D Ponek";
				elseif ($tipe == "rad")
					$type_kun = "Rawat Jalan Radiologi";
				elseif ($tipe == "mcu")
					$type_kun = "Medical Check Up";
				else
					$type_kun = $rs->fields['name_formal'];
				// ---------------------
			}

			if ($rs->fields['is_valid'] == 'f' || $rs->fields['is_valid'] == '')
			{
				// $print = "not conf";
				// $discharge = '';
//				$img = "<img style=\"float: left;\" src=\"images/icon/not_confirmed.gif\" alt=\"not Confirm\" border=\"0\" align=\"absmiddle\" />";
			}
			else
			{
				if ($status == 'f')
				{
					// $print = "confirmed";
					// $discharge = '';
					//$img = "<img style=\"float: left;\" src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" border=\"0\" align=\"absmiddle\" />";
					$img = ""; // ngga usah dipake, karena sudah ada kolomnya
				}
				else
					$img = $print.$discharge;
			}

			$name_person = $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$name_bebas = $rs->fields['nama_bebas'];
			$name_pasien = $rs->fields['pid'] > 0 ? $name_person : $name_bebas;

			$user_order = $base->dbGetone("SELECT e.name_real AS order
										FROM radiologi_order d, person e
										WHERE d.create_id = e.pid AND d.romid = ".$rs->fields['romid']." LIMIT 1");

			// list roid
			// kalo udah bayar ga bisa hapus 
			// list roid
            		$didrad = 5;
			$rb = $base->dbGetOne("SELECT COUNT(bpid)
								FROM bill_patient_row
								WHERE bpid IS NOT NULL AND regpid = ".$rs->fields['regpid']." AND bphid = $didrad
									AND bill_id IN (SELECT roid FROM radiologi_order WHERE romid = ".$rs->fields['romid'].")");

    		if ($rb > 0) $img_cancel = '';

        		// check acknowledge_kasir
        		if($rs->fields['status_bill']=='' && $rs->fields['acknowledge_kasir']=='t')
        			$rs->fields['status_bill'] = '<font color=red><b>Acknowledge Kasir</b></font>';

      $param_rs = $base->dbQuery("SELECT a.rsid, a.jenis_periksa FROM radiologi_setup a, radiologi_order b 
      	WHERE b.romid = {$rs->fields['romid']} AND a.rsid = b.rsid");
      $param = '<span>Pemeriksaan: </span>';
      while (!$param_rs->EOF) {
      	$param .= "<span>&emsp; - ".$param_rs->fields['jenis_periksa']."</span>";
      	$param_rs->MoveNext();
      }

			$tpl->assignDynamic('row', array(
				'VPEN'  			=> $rs->fields['penjamin'] == '' ? '<font><b>UMUM</b></font>' : '<font><b>'.$rs->fields['fgname'].'</b></font><br>'.$this->get_firm_name_by_reg($base, $rs->fields['regpid']),
				'VNO' 				=> $no + $num,
				'VNO_RM' 			=> $rs->fields['pid'] == 0 ? "<em>Px Bebas</em>" : str_replace('-', '',$this->get_medical_record_id($rs->fields['pid'])),
				'VNO_REGISTRASI' 	=> $this->get_admit_id($rs->fields['regpid']),
				'VNM_PASIEN' 		=> $name_pasien,
				'VTGL_ORDER' 		=> $d->dbtstamp2string($rs->fields['tgl_order'])." ".$rs->fields['waktu'],
				'VTGL_SAM' 		=> $d->dbtstamp2string($rs->fields['tgl_sampling']),
				'VNO_ORDER' 		=> $this->get_admit_key($rs->fields['romid']),
				'VNOP'      		=> $rs->fields['no_photo'],
				'VPACS'                 => $rs->fields['pacs_status'] == 'AVAILABLE' && $rs->fields['pacs_time'] != '' ? 'Sudah Kirim Gambar' : '',
				'V_ROMID' 			=> $rs->fields['romid'],
				'V_ROID' 			=> $rs->fields['roid'],
        'VPID'        => $rs->fields['pid'],
				'VREGPID' 			=> $rs->fields['regpid'],
				'VORDER'			=> $user_order,
				'VCONF'				=> $rs->fields['confirm_by'],
				'VCONF_DATANG'       => ($rs->fields['konfirm_id']) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['konfirm_id']) : '',
				// 'VJNS_PASIEN'		=> $rs->fields['is_inpatient'] == 't' ? $base->getlang('Rawat Inap') : $base->getlang('Rawat Jalan'),
				'VJNS_PASIEN'		=> $type_kun,
				'BGCOLOR'			=> $bgcolor,
				//'PRT'				=> $print,
				'IMG2'				=> ($img_cancel!='') ? '<li>'.$img_cancel.'</li>' : '',
				'IMG'				=> ($img!='') ? '<li>'.$img.'</li>' : '',
				'VKATEGORI'			=> $rs->fields['rad_group_name'],
				'VSTAT_BILL'		=> $rs->fields['status_bill'],
				'ISCITO'			=>($rs->fields['is_cito']=='t') ? '<font style="color:red">Cito</font>' : '',
				'ONCLICK'	 		=> $rs->fields['status'] == 't' ? 'onclick="otorisasi(\''.$rs->fields['regpid'].'_'.$rs->fields['romid'].'\');return false;"' : '',
				'CAT_KLINIS'	 		=> $rs->fields['notes'],
				'VKONFIRMASI'			=> ($rs->fields['is_valid'] == 't') ? '<font color="black">Confirmed</font>' : '<font color="red">Unconfirmed</font>',
				'TDCONFIRM_STYLE'		=> ($rs->fields['is_valid'] == 't') ? 'background: #83ff92' : 'background: #ff7e7e',
				'PARAM'	=> $param,
			));

			$no++;

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

		function sub_act_confirm($base) /*{{{*/
		{
		    //$base->db->debug = true;
			//echo "<pre>";print_r($this->Q); echo "</pre>";
			$regpid     = $this->get_var('regpid');
			$pid        = $this->get_var('pid');
			$romid      = $this->get_var('romid');
			$doctor_id  = $this->get_var('doctor_id');
			$perujuk_id = $this->get_var('perujuk_id');
			
			$no_scan       = $this->get_var('no_scan');
			$pid_petugas   = $this->get_var('pid_petugas');
			$nama_petugas  = $this->get_var('nama_petugas');
			
			$status_satusehat_raw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'status_pengiriman_radiologi'"));
			$is_satusehat_enabled = in_array($status_satusehat_raw, array('t','true','1'), true);
			$router_as_mwl_raw = strtolower((string)$base->dbGetOne("select data from configs_rs where confname = 'radiologi_dicom_router_as_mwl'"));
			$use_dicom_router_mwl = in_array($router_as_mwl_raw, array('t','true','1'), true);
			$should_send_satusehat = false;
			$kirim_satusehat_submitted = strtolower((string)$this->get_var('kirim_satusehat_submitted', 'f', 'txt'));

			if(strlen($this->P['ms']) == 1)
			{
				$mounth = '0'.$this->P['ms'];
			}
			else
			{
				$mounth = $this->P['ms'];
			}
			
			if(strlen($this->P['ds']) == 1)
			{
				$date = '0'.$this->P['ds'];
			}
			else
			{
				$date = $this->P['ds'];
			}
			
			$tgl_waktu_ambil = $this->P['ys'].'-'.$mounth.'-'.$date.' '.$this->P['js'].':00';

			if ($regpid != ''){
			//die ('brhenti');
				$sql_cekk = $base->dbgetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid."");
				if ($sql_cekk == ''){
					$sqll_update = $base->dbQuery("UPDATE regpatient SET doctor_id = ".$doctor_id." WHERE regpid = ".$regpid."");
				}

				if ($is_satusehat_enabled) {
					$current_flag_raw = strtolower((string)$base->dbGetOne("SELECT satusehat FROM regpatient WHERE regpid = ".$regpid));
					$should_send_satusehat = in_array($current_flag_raw, array('t','true','1'), true);
					if (in_array($kirim_satusehat_submitted, array('1','t','true'), true)) {
						$kirim_satusehat_value = strtolower((string)$this->get_var('kirim_satusehat', 't', 'txt'));
						$new_flag = in_array($kirim_satusehat_value, array('t','true','1','on'), true) ? 't' : 'f';
						$base->dbQuery("UPDATE regpatient SET satusehat = '".$new_flag."' WHERE regpid = ".$regpid);
						$should_send_satusehat = ($new_flag === 't');
					}
				}
			}
				
			//$is_cito    = $this->get_var('is_cito'); di hide karena sekarang sudah per item bkn per header
			if($no_scan != '') $upd_scan = ", no_scan = '".$no_scan."' ";
			if(!empty($pid_petugas)) $upd_ppet = ", petugas_pid = '".serialize($pid_petugas)."' ";
			if(!empty($nama_petugas)) $upd_npet = ", petugas_nama = '".serialize($nama_petugas)."' ";
	
	
			if($perujuk_id != NULL) $addsql = ",perujuk_id='$perujuk_id'";
			else $addsql = "";
			$sql = "UPDATE radiologi_order_mst 
					SET is_valid='t',
						confirmed_id = ".$_SESSION['userdata']->pid.",
						confirmation_time = 'NOW()',
						tester_id='$doctor_id', 
						tgl_waktu_ambil='".$tgl_waktu_ambil."' 
						$addsql $upd_scan $upd_ppet  $upd_npet 
					WHERE romid='$romid' AND regpid='$regpid'";
			#die($sql);
			
			$base->kcfg['soft_error'] = false;
			$base->db->beginTrans();
			$ok  = $base->dbQuery($sql);
            
			$referrer_name = $this->get_var('referrer_name');	
			if(!empty($regpid) && !empty($referrer_name))
			{
				$sql_reff = "UPDATE regpatient SET 
							 referrer_name='".$referrer_name."' 
							 WHERE regpid=".$regpid." AND current_dept_nr=16"; // dept_nr 16 = radiology
			}
			if($sql_reff!='') $ok  = $base->dbQuery($sql_reff);
			
			
            $sql = 'UPDATE note_patient '.
                   'SET is_closed = \'t\' ' .
                   'WHERE regpid = ' . $regpid . ' AND ' .
                        'romid = ' . $romid;
            $base->dbQuery($sql);
			
			if($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG :)');
			}

			if(!$ok)
			{
				$base->db->rollbackTrans();
			}
			else
			{
				if ($is_satusehat_enabled && $should_send_satusehat) {
					require_once __DIR__ . '/../satusehat/satusehat.inc.php';
					loadclass('modules.pacs');
					$pacs = new pacs($base);
					$satusehatResult = $pacs->_send_satusehat_radencounter($base, $regpid);
					if (!$satusehatResult['success']) {
						if ($satusehatResult['status'] == 'error') {
							$errorMessage = !empty($satusehatResult['detail'])
								? $satusehatResult['detail']
								: 'Terjadi kesalahan saat mengirim data encounter radiologi ke SATUSEHAT. Konfirmasi dibatalkan.';
						} else {
							$errorMessage = !empty($satusehatResult['error'])
								? $satusehatResult['error']
								: 'Pengiriman encounter SATUSEHAT gagal. Konfirmasi dibatalkan.';
						}

						$errorMessage = addslashes($errorMessage);
						die('<script>alert("'.$errorMessage.'");window.history.back();</script>');
					}
				}


				$base->db->commitTrans();
			}
			$base->kfgc['soft_error'] = false;
			
			#die();	
			$tpl = $base->_get_tpl('one_var.html');
			$one = "<script language='javascript'>
						//popFullScreen('?mod=radiologi_rincian_biaya&romid=".$this->get_var('romid')."&".MYSID."','rad_rincian_biaya',600,700,'yes');
						//window.close();
						window.location.replace('?mod=radiologi_list_order_edit&regpid=".$this->get_var('regpid')."&romid=".$this->get_var('romid')."&action=edit&".MYSID."');
				</script>";
			$tpl->assign('ONE', $one);
			$this->tpl = $tpl;
			return;		
			die("<script language='javascript'>
						NewWindow('?mod=radiologi_rincian_biaya&romid=$romid&".MYSID."');
						window.location.replace('?mod=radiologi_list_order_edit&regpid=$regpid&romid=$romid&action=edit&".MYSID."');
				</script>");
		} /*}}}*/
		
		/* -- Haekal -- */
		function sub_radiologi_rincian_biaya($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('radiologi_rincian_biaya.html');
			$tpl->defineDynamicBlock(array('row','rowp'));
			$d = new DateParse;
			$romid = $this->get_var('romid');
			
			$sql = "
					SELECT 	to_char(current_timestamp, 'YYYY-MM-DD') as tgl_skrg
							, to_char(current_timestamp, 'HH24:MI') as jam_skrg
							, a.regpid,b.pid,myconcats(d.name_real, d.name_family) as nama
							, myconcats(d.addr_str, myconcats(d.addr_zip,d.addr_province)) as alamat
							, (select myconcats(f.name_real, f.name_family)
							  from person f where f.pid=e.perujuk_id) as dokter
							, (CASE WHEN b.ifirm_id is Null THEN ''
									ELSE (select g.ifirm_id || ':' || g.ifirm_name
										 from insurance_firm g
										 where g.ifirm_id=b.firm_member) END) as perusahaan
							, date(b.reg_date) as reg_date, AGE(d.date_birth) as age
							, c.jenis_periksa, e.is_cito
							, (CASE WHEN b.ifirm_id is Null THEN c.stdprice
								  WHEN b.ifirm_id is not Null THEN c.stdprice_p
									   ELSE c.stdprice END) as the_price
							,(SELECT get_askes_price[1]
							 FROM get_askes_price(5,a.rsid,NULL)) AS askes_price
							 
					FROM 	radiologi_order a,regpatient b,person d
						  ,radiologi_setup c,radiologi_order_mst e
					WHERE 	a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid
						   AND a.romid=".$romid." AND c.rsid=a.rsid
					ORDER BY a.roid
					";
			$rs = $base->dbQuery($sql);
			$rc = $base->dbQuery($sql);			
			
			if($rs->fields['is_cito'])
			if ($rs->fields['is_cito'] == 't') $x_cito = 1 + (25/100);
			else $x_cito = 1;
			
			$total = 0;
			if($rs->EOF) $tpl->assign('row', '');
			else {
				while(!$rs->EOF)
				{
					if($rs->fields['askes_price'] == 0) $harga = $rs->fields['the_price'];
					else $harga = $rs->fields['askes_price'];					
					$total += @intval($harga * $x_cito);
					$harga = $harga * $x_cito;
					
					$tpl->assignDynamic('row', array(
						'JENIS_PERIKSA'	=>	$rs->fields['jenis_periksa'],
						'HARGA'			=>	$this->format_money($base, $harga),
					));
					
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}

			if($rc->fields['ifirm_id'] = '') {
				$tpl->assign('rowp','');
				$perusahaan = explode(':',$rc->fields['perusahaan']);
				$perusahaan = $perusahaan[1];
				$perusahaan_id = $perusahaan[0];
				$none = '';
			} else {
				$perusahaan = '';
				$perusahaan_id = '';
				$none = 'none';
			}
			
			$ptgs = $base->dbGetOne('select myconcats(name_real, name_family) from person where pid='.$_SESSION['userdata']->pid);
			
			LoadClass('nominal');
			$nm = new nominal;
			$terbilang = $nm->money2string($total);
			$vumur = str_replace("years","THN",str_replace("mons","BLN",str_replace("days","HR",$rc->fields['age'])));			
			$tpl->assign(array(				
				'TANGGAL'	=>	$d->dbtstamp2string($rc->fields['tgl_skrg']),
				'JAM'		=>	$rc->fields['jam_skrg'],
				'NOURUT'	=>	'',
				'NOREG'		=>	$this->get_admit_id($rc->fields['regpid']),
				'NOPID'		=>	$this->get_medical_record_id($rc->fields['pid']),
				'NAMA'		=>	$rc->fields['nama'],
				'ADDR'		=>	$rc->fields['alamat'],
				'PAID_BY'		=>	'',	
				'DOKTER'		=>	$rc->fields['dokter'],
				'NONE'			=>	$none,
				'P_FIRMNAME'	=>	$perusahaan,
				'P_ASSURANCEID'	=>	$perusahaan_id,
				'REGDATE'		=>	$rc->fields['reg_date'],
				'VUMUR'			=>	$vumur,
				'TOTBAYAR'		=>  $this->format_money($base,$total),
				'NOMINAL'		=>	$terbilang,
				'DATENOW'		=>	$d->dbtstamp2string($rc->fields['tgl_skrg']),
				'PTGS'			=>	$ptgs,
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_radiologi_list_order_edit($base)/*{{{*/
		{	
			$base->kcfg['debug_level'] = 2;
			#$base->db->debug =true;			
			// RADIOLOGI PUSING
			$tpl = $base->_get_tpl('radiologi_list_order_edit.html');
			$d = new DateParse;			
			
			$regpid = @intval($this->get_var('regpid'));
			$romid = $this->get_var('romid');
			// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] START
			$romid_lock = intval($romid);
			$rs_lock = $base->dbquery("SELECT rg.no_reg
				, (CASE
					WHEN bool_and(ay.signer_status = 1) THEN 2
					WHEN bool_or(ay.signer_status = 1) THEN 1
					WHEN ax.edid IS NOT NULL THEN 0
					ELSE -1
				END) AS esign_status
				, COALESCE(wa.sudah_kirim,0) AS is_send_wa
				FROM radiologi_order_mst a
				INNER JOIN regpatient rg ON a.regpid = rg.regpid
				INNER JOIN esign_document ax ON a.romid = ax.reff_id AND ax.source = 'radiologi'
				LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
				LEFT JOIN (SELECT regpid, 1 AS sudah_kirim FROM radiologi_order_mst WHERE is_send_wa = 1 GROUP BY regpid) wa ON wa.regpid = a.regpid
				WHERE a.romid = {$romid_lock}
				GROUP BY rg.no_reg, ax.edid, wa.sudah_kirim");
			while (!$rs_lock->EOF)
			{
				if ($this->_is_hasil_edit_locked($base, $rs_lock->fields['no_reg'], $romid_lock, $rs_lock->fields['esign_status'], $rs_lock->fields['is_send_wa']))
				{
					die("<script language='javascript'>alert('Hasil radiologi tidak dapat diedit karena hasil pemeriksaan telah dikirimkan kepada pasien.');window.history.back();</script>");
				}
				$rs_lock->moveNext();
			}
			// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] END
			$tpl->defineDynamicBlock('row2');
			
			$is_askes = $this->check_patient_is_askes($base,$regpid);
			$is_valid =	$base->dbGetOne("SELECT is_valid FROM radiologi_order_mst WHERE romid='$romid'");
			$tgl_selesai = $base->dbGetOne("SELECT tgl_selesai FROM radiologi_order_mst WHERE romid='$romid'");
			
			//declare array ptiid yg tdk dijamin ERIK===========================
			/*$ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
			if(!empty($ifirm_id))
			{
				$sql_nj = "SELECT service_id from insurance_exception a where ifirm_id = $ifirm_id and a.bphid =5";
				$res_nj = $base->dbquery($sql_nj);
				while(!$res_nj->EOF)
				{
					$rsid_nj	=	$res_nj->fields['service_id'];
					$ar_rsid_nj[$rsid_nj] = $rsid_nj;
					$res_nj->moveNext();  
				}
			} // (^_^)V*/

			// tambahan dari elfan untuk status pembayatan radiologi

					$sql_status = "SELECT c.bpid,c.description
					   ,(SELECT 'lunas'::TEXT FROM bill_patient_payment x WHERE x.bpid=c.bpid LIMIT 1) AS status
				FROM   bill_patient_row c , radiologi_order_mst r
				where r.regpid=c.regpid and c.regpid='$regpid' AND c.bphid=5";
					   
		#------------------------------------------------------------------------------------------					   
		
		$sql_status2 =	"SELECT ax.status FROM (
				".$sql_status."
				)ax	WHERE LOWER(ax.status)='lunas' LIMIT 1";#echo $sql;
		$lunas = $base->dbGetOne($sql_status2);
		if(strtolower($lunas)=='lunas')
			$status_tes ='lunas';
		else
			$status_tes= 'belum bayar';
			//$tpl->assign(('VBILL_STATUS' =>$status_tes));
				
				
				
				$sql = "SELECT a.ifirm_id, a.ins_pay_type
						FROM   regpatient a, radiologi_order_mst b
						WHERE  a.regpid=b.regpid AND b.romid='".$romid."'";
				$rs  = $base->dbQuery($sql);
				$ifirm_id = intval($rs->fields['ifirm_id']);
				$ins_pay_type = $rs->fields['ins_pay_type'];
				if($ifirm_id > 0) {$status_tes ='company'; }
		
			//akhir tambahan

			$tpl->assign(array(
            'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
            'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
            'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
    
            'ALERT_AKOS'    => $base->getLang('Ahli Radiologi Yang Memeriksa harus dipilih'),
            'valid_nj'      => $base->getLang('\ntidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
            'confirm'       => $base->getLang('Konfirmasi ?'),
            'FUNGSI'	    => $base->getLang('Fungsi'),
			'TITLE_LIST_ORDER_DETAIL' 	=>	$base->getLang('List Order Test Radiologi Detail'),
			'NO_PID'		=>	$base->getLang('No. RM'),
			'NO_REGPID'		=>	$base->getLang('No Registrasi'),				
			'TGL_REGISTRASI' =>	$base->getLang('Tanggal Order'),
			'NAMA'			=>	$base->getLang('Nama Pasien'),
			'No.Reg'					=>	$base->getLang('Reg #'),
			'NO_RADIO'					=>	$base->getLang('No Order'),					
			'NAMA_RADIO'				=>	$base->getLang('Permintaan Radiologi'),
			'TGL_SELESAI'				=>	$base->getLang('Tanggal Selesai'),
			'CAT_RESULT'				=>	$base->getLang('Catatan Hasil Pemeriksaan'),
			'CANCEL'					=>	$base->getLang('Batal'),
			'SUBMIT'					=>	$base->getLang('Submit'),
			'Medicine Tools'			=>	$base->getLang('Medicine Tools'),
			//'CONF'						=> 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? $button_conf : "<font color=\"#FF0000\">Confirmed</font>",
			'DIS_SUBMIT'				=> 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? 'disabled' : '',
			'VREGPID'					=>	$regpid,
			'VROMID'					=> 	$romid,
			'OA'						=>	$base->getLang('Obat dan Alat Kesehatan'),
			'PERMINTAAN PEMERIKSAAN RADIOLOGI'	=>	$base->getLang('PERMINTAAN PEMERIKSAAN RADIOLOGI'),
			'DATA PASIEN'				=>	$base->getLang('DATA PASIEN'),
			'DATA PENJAMIN'				=>	$base->getLang('DATA PENJAMIN'),
			'Jenis Kelamin'				=>	$base->getLang('Jenis Kelamin'),
			'Umur'						=>	$base->getLang('Umur'),
			'Dokter Peminta'			=>	$base->getLang('Dokter Peminta'),
			'DATA PENJAMIN'				=>	$base->getLang('DATA PENJAMIN'),
			'Dokter Jaga'				=>	$base->getLang('Dokter Jaga'),
			'Ahli Radiologi Yang Memeriksa'	=>	$base->getLang('Ahli Radiologi Yang Memeriksa'),
			'Ruangan'					=>	$base->getLang('Ruangan'),
			'Diagnosa Klinik'			=>	$base->getLang('Diagnosa Klinik'),
			'PENCATATAN HASIL PEMERIKSAAN RADIOLOGI'	=>	$base->getLang('PENCATATAN HASIL PEMERIKSAAN RADIOLOGI'),
			'Nilai Normal'				=>$base->getLang('nilai normal'),
			'Tambah Parameter Pemeriksaan'=>$base->getLang('Tambah Parameter Pemeriksaan'),
			'Selesai'					=>$base->getLang('Save'),
			'Belum Selesai'					=>$base->getLang('Belum Diperiksa'),
			'Tambah'					=>$base->getLang('tambah'),
			'Ubah Order / tes'			=>$base->getLang('Ubah Order / tes'),
			'Tambah parameter baru'		=>$base->getLang('Tambah parameter baru'),
			'Data sudah benar'			=>$base->getLang('Data sudah benar'),
			'Harap memilih status pemeriksaan'=>$base->getLang('Harap memilih status pemeriksaan'),
			'Hapus item pemeriksaan'	=>$base->getLang('hapus item pemeriksaan'),
			'SID'						=>	MYSID,
			'Jumlah Film' => $base->getLang('Jumlah Film'),
			'Status Tagihan'	=> 'Status Tagihan',
			'VBILL_STATUS' =>$status_tes,
            //tambahan icep disabled
                'DSBCONF'       => 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? 'disabled':'',
			));

			$sql_header = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,
									(SELECT AGE(cast(cast(c.lahir_bebas as text) as timestamp))) as umur_bebas,
									d.pid,c.regpid,c.nama_bebas,a.romid,a.tester_id,a.is_cito,a.is_valid,
									d.name_real,d.name_marga,d.sex,a.tgl_order,a.tgl_selesai,a.diag_klinik,c.is_inpatient,c.current_dept_nr,
									c.doctor_id AS doctor_rain,c.current_bed_nr,c.referrer_dr,c.referrer_internal_dr,referrer_name,c.ifirm_id,
									CASE WHEN c.ifirm_id is not null THEN (SELECT e.ifirm_name from insurance_firm e WHERE e.ifirm_id=c.ifirm_id) ELSE null END as ifirm_name,
									c.firm_member,c.bagian,c.subgroup,c.nopeg,c.nama_pegawai,c.hub_pegawai 
									,a.perujuk_id, a.jaga_id, c.rdid, c.is_discharged  
							FROM 	radiologi_order_mst a,regpatient c,person d
							WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
			$rs = $base->dbquery($sql_header);			
			#echo '<pre>'.$sql_header.'</pre>';
	$is_discharged=$rs->fields['is_discharged'];
	// penjamin
	$is_perusahaan = false;
	if($rs->fields['ifirm_id']!='')
	{
		$id_penjamin = $rs->fields['ifirm_id'];
		$is_perusahaan = true;
		$nama_p 	= "".$base->getLang('Penjamin')."";
		$perusahaan	= "".$base->getLang('Perusahaan')."";
		$pegawai	= "".$base->getLang('Nama Pegawai')."";
		$nopeg		= "".$base->getLang('No Pegawai / No Polis')."";
		$bagian		= "".$base->getLang('Bagian')."";
		$group		= "Group";
		$hk			= "".$base->getLang('Hubungan Kerja')."";
		
		$vnama_p 	= ": ".$rs->fields['ifirm_name'];
		$vperusahaan = ($rs->fields['firm_member']!='')?": ".$base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id='".$rs->fields['firm_member']."'"):":";
		$vpegawai 	= ": ".$rs->fields['nama_pegawai'];
		$vnopeg 	= ": ".$rs->fields['nopeg'];
		$vbagian 	= ": ".$rs->fields['bagian'];
		$vgroup 	= ": ".$rs->fields['subgroup'];
		$vhk 		= ": ".$rs->fields['hub_pegawai'];	
	} 
	else 
	{
		$nama_p 	= "".$base->getLang('Penjamin')."";
		$perusahaan	= "".$base->getLang('Perusahaan')."";
		$pegawai	= "".$base->getLang('Nama Pegawai')."";
		$nopeg		= "".$base->getLang('No Pegawai / No Polis')."";
		$bagian		= "".$base->getLang('Bagian')."";
		$group		= "Group";
		$hk			= "".$base->getLang('Hubungan Kerja')."";
	}
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        //$dr_peminta = ($rs->fields['doctor_rain']!='') ? $this->_get_doctor_name($base,$rs->fields['doctor_rain']) : '';		
        $ruang = $base->dbgetOne("SELECT d.room_location||' '||d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
				//die($sql_d);				
			  	$rs_d = $base->dbquery($sql_d);
			  
				if(($rs_d->fields['dept_code'] == "rad") || ($rs_d->fields['dept_code'] == "lab") || ($rs_d->fields['dept_code'] == "odc")|| ($rs_d->fields['dept_code'] == "mcu"))
				{
					$ruang = '';
				}
				else
				{
					//$dr_peminta = ($rs->fields['doctor_rain']!='') ? $this->_get_doctor_name($base,$rs->fields['doctor_rain']) : '';
					$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
				}
      }
	  
	  	$vperujuk_id = $rs->fields['perujuk_id'];
	  	$sql = "SELECT nama,pid
					FROM   list_dokter
					WHERE  is_dead='f' AND is_discharged='f'";
		$rs_prjk = $base->dbQuery($sql);
		
		if($rs->fields['perujuk_id']==NULL) {
			//if($rs->fields['referrer_internal_dr']!=NULL) {
			if(($rs->fields['referrer_internal_dr']!=NULL)&&($rs->fields['referrer_internal_dr']!=0)) {
				$perujuk_id = $rs->fields['referrer_internal_dr'];	
				$dr_peminta = $rs_prjk->getMenu2('perujuk_id',$perujuk_id,false,false,$size=0, 'class="textbox"');
			} else
			#($rs->fields['rdid']!=NULL)	
			{
				$perujuk_id = $rs->fields['referrer_name'];
				$dr_peminta = '<input type="textbox" name="referrer_name" value="'.$perujuk_id.'">';
			}
		}
		else {
			$perujuk_id = $rs->fields['perujuk_id'];		
			$dr_peminta = $rs_prjk->getMenu2('perujuk_id',$perujuk_id,false,false,$size=0, 'class="textbox"');
		}
											
		if(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') { 
            $button_conf = "<input type=button value=Confirmation class=buttons id='confirmation'>";
			if($rs->fields['perujuk_id']==NULL) {
				//if($rs->fields['referrer_internal_dr']!=NULL) {
				if(($rs->fields['referrer_internal_dr']!=NULL)&&($rs->fields['referrer_internal_dr']!=0)) {
					$tipeconf = "referrer_internal_dr";
                } elseif($rs->fields['rdid']!=NULL)	{
					$tipeconf = "rdid";
                } else {
					$tipeconf = "perujuk_id_notnul";
                }
			}
			else {
				$tipeconf = "perujuk_id";
  			}
		} else {
			$button_conf = "<font color=\"#FF0000\">Confirmed</font>";
            $tipeconf = "else";          
		}
		        
		$tpl->assign('CONF', $button_conf);	
        $tpl->assign('tipeconf', $tipeconf);		
				
      // Tampilkan pilihan dokter pemeriksa radiologi
      $sql2 = "SELECT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
                FROM person a,emp b,doctor_dept c 
                WHERE a.is_doctor='t' AND b.is_discharged='f' AND a.is_dead='f' AND a.pid=b.pid AND b.empid=c.empid
                AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
														--OR  LOWER(dept_code)='jntng' 
														--OR  LOWER(dept_code)='gigi'
														--OR LOWER(dept_code)='obg'
														)
				ORDER BY a.name_real";
      $rs2 = $base->dbquery($sql2);
	
      $DOC_LIST    = $rs2->getMenu2('doctor_id',$rs->fields['tester_id'],true,false,0,'class="textbox" id="doctor_id"');
      $rs2->moveFirst();
	  // cito 
      /*if ($rs->fields['is_cito'] == 't')
      {
	  	$x_cito = 1 + (100/100);
	  	$is_cito = true;
        $cito1='';$cito2='checked';
      }
      else
      {
	  	$x_cito = 1;
	  	$is_cito = false;
        $cito1='SELECTED';$cito2='';
      }*/
      // cito 
      $percent_cito =  $base->dbGetone("SELECT a.data FROM configs_rs a WHERE a.confname='is_cito_rad'");
      if ($rs->fields['is_cito'] == 't')
      {
	  	//$x_cito = 1 + (100/100);
        $x_cito = 1 + intval($percent_cito); //edit icep 6-12-2011
  	$is_cito = true;
        $cito1='';$cito2='checked';
      }
      else
      {
  	$x_cito = 1;
  	$is_cito = false;
        $cito1='SELECTED';$cito2='';
      }
      $DOC_LIST .= "<input type=\"hidden\" name=\"old_cito\" value=\"{$rs->fields['is_cito']}\">";
      $DOC_LIST .= "<input type=\"hidden\" name=\"new_cito\" value=\"{$rs->fields['is_cito']}\">";
      $DOC_LIST .= "<input type=\"hidden\" name=\"ubah_cito\" value=\"no\">";

      
	  if($tgl_selesai=='') {
	  	$cito = "
				<select onChange=\"addform.new_cito.value=this.options[this.selectedIndex].value;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};return false;\" class=\"textbox\" name=\"is_cito\"><option value=\"t\" $cito2>".$base->getLang('Ya')."</option><option value=\"f\" $cito1>".$base->getLang('Tidak')."</option></select>
				";
		$cito = "
				<input type=\"radio\" name=\"is_cito\" value=\"t\" onClick=\"this.checked='checked';addform.new_cito.value=this.checked;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};\" $cito2>
				".$base->getLang('Ya')." 
				<input type=\"radio\" name=\"is_cito\" value=\"f\" onClick=\"this.checked='checked';addform.new_cito.value='f';ubah_cito.value='no';\" $cito1>
				".$base->getLang('Tidak');
	  
	  	$cito = "<select onChange=\"addform.new_cito.value=this.options[this.selectedIndex].value;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};return false;\" class=\"textbox\" name=\"is_cito\"><option value=\"t\" $cito2>YA</option><option value=\"f\" $cito1>TIDAK</option></select>";
	  
	  } else {
	  	$cito = ($rs->fields['is_cito']=='f')?$base->getLang('Tidak'):$base->getLang('Ya');
	  }

		$nama_dokter = ($rs->fields['tester_id']!='') ? 
							$base->dbGetOne("SELECT 
													--b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor
													a.name_real,a.pid 
													FROM person a, emp b
													WHERE a.pid ='".$rs->fields['tester_id']."'")
							."<input type=\"hidden\" name=\"doctor_id\" id=\"doctor_id\" value=\"".$rs->fields['tester_id']."\">" : '';
							#echo 		$rs->fields['tester_id'];				
    $sqj = "SELECT a.name_real || ' ' || b.ir_code AS doctor,a.pid
                FROM person a,emp b,doctor_dept c 
                WHERE a.is_doctor='t' AND b.is_discharged='f' AND a.is_dead='f' AND a.pid=b.pid AND b.empid=c.empid
                AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
														--OR  LOWER(dept_code)='jntng' 
														--OR  LOWER(dept_code)='gigi'
														--OR LOWER(dept_code)='obg'
														)
				ORDER BY a.name_real";
      $rj = $base->dbquery($sqj);
      $DOC_JAGA    = $rj->getMenu2('jaga_id',$rs->fields['jaga_id'],false,false,false,0,'class="textbox"');
    
    $dok_jaga = ($rs->fields['jaga_id']!='') ? 
							$base->dbGetOne("SELECT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid 
													FROM person a, emp b
													WHERE a.pid ='".$rs->fields['jaga_id']."'") : '';
	    
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'];
			/*luthfi Mawardi tampilkan umur*/
			 if ($rs->fields['pid']==0)
				{
          $umur = $rs->fields['umur_bebas'];
        } 
				else
				{
          $umur = $rs->fields['umurp'];
        } 
        $ifirm = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
        if(!$ifirm) $ifirm = "";
        $is_inp = $rs->fields['is_inpatient'];	
        $umur1=str_replace('year','thn.',str_replace('mon','bln',str_replace('mons','bln.',str_replace('day','hr.',str_replace('years','thn.',str_replace('17:00','',str_replace('days','hr.',$umur)))))));
				
				$sex = $rs->fields('sex');
				if($rs->fields['pid']==0) {			
					$sqSex = "SELECT sex_bebas FROM regpatient WHERE regpid = " . $rs->fields['regpid'];
					$sexBebas = $base->dbGetOne($sqSex);
					$sex = $sexBebas;			
				}
		
		$tpl->assign(array(
        'VPID'			=> $rs->fields['pid'],
        'DOKTER_PEMINTA'=> $dr_peminta,
        //'DOC_LIST'      =>$rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
        //'DOC_LIST'      =>(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? $DOC_LIST : $nama_dokter,
        'DOC_LIST'      =>($tgl_selesai=='') ? $DOC_LIST: $nama_dokter,
        'DOC_JAGA'      =>($tgl_selesai=='') ? $DOC_JAGA : $dok_jaga,
        'RUANGAN'       => $ruang,
        'VREGPID2'		=> $this->get_admit_id($rs->fields['regpid']),
        'VNO_PID'		=> $this->get_medical_record_id($rs->fields['pid']),
        'VNO_REGPID'	=> $this->get_admit_id($rs->fields['regpid']),
        //'V_ROMID'		  =>$this->get_admit_id($rs->fields['romid'])."HUHUY",
        'V_ROMID'		=> $romid,
        'SEX'		    => $base->getLang($this->get_sex($sex)),
        //'UMUR'		  =>(@intval($rs->fields['pid'])==0) ? $rs->fields['umur_bebas'] : $rs->fields['umurp'],
        'UMUR' 		    => $umur1,
        'VNO_ROMID'		=> $rs->fields['romid'],
        'VNAMA'			=> $vnama,
        'REF_NOTES'     => $rs->fields['diag_klinik'],
        'VTGL_REGISTRASI'=> $d->dbtstamp2string($rs->fields['tgl_order']),
        'VDISPLAY'		=> (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? '' : 'none',
        'NAMA_P'		=> $nama_p,
        'PERUSAHAAN'	=> $perusahaan,
        'PEGAWAI'		=> $pegawai, 
        'NOPEG'		    => $nopeg,
        'BAGIAN'		=> $bagian,
        'GROUP'		    => $group,
        'HK'			=> $hk,
        'VNAMA_P'		=> $vnama_p,
        'VPERUSAHAAN'	=> $vperusahaan,
        'VPEGAWAI'	    => $vpegawai, 
        'VNOPEG'		=> $vnopeg,
        'VBAGIAN'		=> $vbagian,
        'VGROUP'		=> $vgroup,
        'VHK'			=> $vhk,			 
        'CITO'		    => $base->getLang('CITO'),
        'VCITO'		    => $cito,
        'VIFIRM'        => $ifirm,
		'VTKUNJUNGAN'	=> $is_discharged=='t'?'- <b><font color="red">[Telah Tutup Kunjungan]</font></b>':'',
	    'nonePARAM' => $is_discharged=='t'?'none':'',
		));
		$start	= date('d-m-Y');		

	//$base->db->debug = true;			
	//$sql_jamin = ($is_perusahaan)?",(select 't' from insurance_exception f where f.bphid=5 AND f.ifirm_id='".$id_penjamin."' AND f.service_id=c.rsid ) as tak_dijamin":"";
	/*$sql_radio =
    "SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
            ,rsid,rsjml_film,rojml_film, pid,regpid,roid, jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
            ,group_kode_brg, (CASE WHEN the_price=0 THEN 1 ELSE 0 END) as tdk_dijamin
			,bill_id, tarif_bill,is_confirmed 
    FROM (
             SELECT (CASE WHEN b.req_hcid is Null THEN
               (select g.tarif_khusus from radiologi_tarif g
               where g.hcid=coalesce((select z.hcid from vhotel_allbed z where z.hbid = b.current_bed_nr),0) and 
                     g.rsid=a.rsid and g.fgid=1)
               ELSE
               (select g.tarif_khusus from radiologi_tarif g
                 where g.hcid=b.req_hcid and g.rsid=a.rsid and g.fgid=1)
               END) as the_price_s ,
             (CASE WHEN b.req_hcid is Null THEN
              (select g.tarif_khusus from radiologi_tarif g
               where g.hcid=coalesce((select z.hcid from vhotel_allbed z where z.hbid = b.current_bed_nr),0) and 
                      g.rsid=a.rsid and g.fgid=b.fgid)
             ELSE
               (select g.tarif_khusus from radiologi_tarif g
                 where g.hcid=b.req_hcid and g.rsid=a.rsid and g.fgid=b.fgid)
             END) as the_price 
            ,(SELECT get_askes_price[1] FROM get_askes_price(5,a.rsid,a.hcid)) AS askes_price
            ,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,
            c.jenis_periksa,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
            , c.group_kode_brg, b.req_hcid, b.current_bed_nr
			, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed
    FROM radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5)
	     ,regpatient b,person d,radiologi_setup c,radiologi_order_mst e 
    WHERE a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid  AND a.romid='$romid' AND c.rsid=a.rsid 
    ) x
    ORDER BY x.roid";*/
	$sql_radio =
    "SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
            ,rsid,rsjml_film,rojml_film, pid,regpid,roid, jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
            ,group_kode_brg, (CASE WHEN the_price=0 THEN 1 ELSE 0 END) as tdk_dijamin
			,bill_id, tarif_bill,is_confirmed,tclass, rad_group_name  , x.romid , x.is_cito 
    FROM (
             SELECT (select g.tarif_khusus from radiologi_tarif g where g.hcid=coalesce(a.hcid,0) and g.rsid=a.rsid and g.fgid=1) as the_price_s,
    				(select g.tarif_khusus from radiologi_tarif g where g.hcid=coalesce(a.hcid,0) and g.rsid=a.rsid and g.fgid=b.fgid) as the_price
	        ,(SELECT get_askes_price[1] FROM get_askes_price(5,a.rsid,a.hcid)) AS askes_price
            ,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,
            c.jenis_periksa,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
            , c.group_kode_brg, b.req_hcid, b.current_bed_nr, e.romid , e.is_cito 
			, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed,
			(SELECT class_name FROM hotel_class WHERE hcid=coalesce(a.hcid,0)) as tclass, 
			(SELECT x.rad_group_name FROM radiologi_group x WHERE x.rgrid = c.rgrid) as rad_group_name 
    FROM radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5)
	     ,regpatient b,person d,radiologi_setup c,radiologi_order_mst e 
    WHERE a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid  AND a.romid='$romid' AND c.rsid=a.rsid 
    ) x
    ORDER BY x.roid";	
								
			if($is_inp == 'f') {
      				/*$sql_radio = "
                    SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
                          ,rsid,rsjml_film,rojml_film, pid,regpid,roid,
                          jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
                          ,group_kode_brg, (CASE WHEN the_price=0 THEN 't' END) as tdk_dijamin
						  ,bill_id, tarif_bill,is_confirmed 
                    FROM (
						SELECT 	(CASE WHEN b.req_hcid is Null THEN
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=0 and f.rsid=a.rsid and f.fgid=1)
										ELSE
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=b.req_hcid and f.rsid=a.rsid and f.fgid=1)
								END) as the_price_s,
										(CASE WHEN b.req_hcid is Null THEN
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=0 and f.rsid=a.rsid and f.fgid=COALESCE(b.fgid,1))
										ELSE
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=b.req_hcid and f.rsid=a.rsid and f.fgid=COALESCE(b.fgid,1))
								END) as the_price
								,(SELECT get_askes_price[1]
								FROM get_askes_price(5,a.rsid,NULL)) AS askes_price
								,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,(f.rad_group_name || ' - ' || c.jenis_periksa) as jenis_periksa
								,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
								, c.group_kode_brg
								, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed 
						FROM  radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5) 
						      ,regpatient b,person d ,radiologi_setup c,radiologi_order_mst e, radiologi_group f
						WHERE 	a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid AND f.rgrid=c.rgrid 
						AND a.romid='$romid' AND c.rsid=a.rsid) x
                    ORDER BY x.roid";*/
					
					$sql_radio = "
                    SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
                          ,rsid,rsjml_film,rojml_film, pid,regpid,roid,
                          jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
                          ,group_kode_brg, (CASE WHEN the_price=0 THEN 't' END) as tdk_dijamin
						  ,bill_id, tarif_bill,is_confirmed, x.romid , x.is_cito 
						  ,tclass , mpaid, rad_group_name  
                    FROM (
						SELECT (select g.tarif_khusus from radiologi_tarif g where g.hcid=coalesce(a.hcid,0) and g.rsid=a.rsid and g.fgid=1) as the_price_s,
    							(select g.tarif_khusus from radiologi_tarif g where g.hcid=coalesce(a.hcid,0) and g.rsid=a.rsid and g.fgid=b.fgid) as the_price
								,(SELECT get_askes_price[1] FROM get_askes_price(5,a.rsid,NULL)) AS askes_price
								,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,(f.rad_group_name || ' - ' || c.jenis_periksa) as jenis_periksa
								,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
								, c.group_kode_brg
								, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed,
								(SELECT class_name FROM hotel_class WHERE hcid=coalesce(a.hcid,0)) as tclass 
								, a.mpaid , e.romid , e.is_cito 
								, (SELECT x.rad_group_name FROM radiologi_group x WHERE x.rgrid = c.rgrid) as rad_group_name  
						FROM  radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5) 
						      ,regpatient b,person d ,radiologi_setup c,radiologi_order_mst e, radiologi_group f
						WHERE 	a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid AND f.rgrid=c.rgrid 
						AND a.romid='$romid' AND c.rsid=a.rsid) x
                    ORDER BY x.roid";
    		
			}
			//if($_SESSION['userdata']->pid==1) echo "<pre>".$sql_radio."</pre><br>";			
			$rs = $base->dbquery($sql_radio);	
			if($rs->EOF)
			{
				$tpl->assign('row','');
			}
			$no_res = '0';
			$tpl->assign(array(
				'NAME' => $base->getLang('Nama'),
				'QTY'  => $base->getLang('Jumlah'),
				'UNIT' => $base->getLang('Satuan'),
				'RSID' => $rs->fields['rsid'],			
			));
			$no_res = 0;
			$tpl1 	= & $tpl->defineDynamicBlock('row');
			$tpl2 	= & $tpl1->defineDynamicBlock('row1');
			
			$no=1;
			$ptgl = 1;
			while(!$rs->EOF){				
				//echo "Jenis Periksa = ".$rs->fields['jenis_periksa'] ."<br>";	
				//echo "$no KODE =". $rs->fields['group_kode_brg']."<br>";	
				//print_r(unserialize($rs->fields['group_kode_brg']));
				$no++;
				$icon = '';
				if($is_perusahaan && $rs->fields['tak_dijamin']!='')
				{
					$icon = '<a title="Biaya test ini tidak dijamin Perusahaan/Asuransi"><img src="images/icon/rp.gif" border="0" align="absmiddle"></a>';
					$tagihan_pasien += $rs->fields['the_price'];
				}
				if($is_askes=='t')
					$the_price = $rs->fields['askes_price'];
				
				if($is_askes!='t' || $the_price==0) {					
					$the_price = $rs->fields['the_price'];
					
				}
				$total += @intval($the_price * $x_cito);
				$vprice = $the_price * $x_cito;
                
				if ($rs->fields["bill_id"])
				{
					$vprice = $rs->fields['tarif_bill'];
				}
				
				if($rs->fields["mpaid"]) {
					$sqlMCU = "SELECT b.tarif
											FROM mcu_pasien a, mcu_paket_d b
											WHERE a.mpid = b.mpid AND mmid = 26 AND a.mpaid = " . $rs->fields["mpaid"];
					$vprice = $base->dbGetOne($sqlMCU);
				}
				
				$vtclass = $rs->fields['tclass'];
                //cek no jamin
                /*$rsrsid = $rs->fields['rsid'];
                $hasil_nj = 0;
    		    if(!empty($ar_rsid_nj[$rsrsid])){
                    $hasil_nj = 1;		          	              
    		    }*/
                
                // jika jml_film di radiologi_order kosong, pakai yang dari radiologi setup
                $jml_film = ($rs->fields['rojml_film']=='')?$rs->fields['rsjml_film']:$rs->fields['rojml_film'];
           	    
				$tgl_selesai = $rs->fields['tgl_selesai'];
				if(($tgl_selesai=="")||($tgl_selesai==NULL))
				{
					$tgls_nya = $start;
				}
				else
				{
					$tgls_nya = date('d-m-Y',strtotime($tgl_selesai));
				}
				
				$tpl->assignDynamic('row',array(
				'VNO'			=>  $no_res+1,
				'VROMID'		    => $rs->fields['romid'], 
				'cito_val'		=>  ($rs->fields['is_cito']=='t')?'t':'f',
				'vchecked_cito'	=>  ($rs->fields['is_cito']=='t')?'checked':'',
				'VCLAS'			=>  ($rs->fields['is_cito']=='t')?'cito':'green',
				'VOR_CIT'		=>   ($rs->fields['is_cito']=='t')?'<font color="red"><b><i>&nbsp;&nbsp;&nbsp;[CITO]</i></b></font>':'',
				
				'VRSID'		    => $rs->fields['rsid'], 
				'VNJ_RADIO'		=> $rs->fields['tdk_dijamin'],               
				'VTGL_SELESAI'	=> $rs->fields['tgl_selesai'],
				'VNO_RADIO'		=> $rs->fields['roid'],
				'VNO_ROMID'		=> $romid,
				'VDISPLAY'		=> (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? '' : 'none',
				'VPID'		    => $rs->fields['pid'],
				'VREGPID'		=> $rs->fields['regpid'],
				'PRICE'		    => $base->getLang('Harga : Rp. '),
				'VPRICE'		=> $this->format_money($base,$vprice),
				'TCLAS'			=> $vtclass,
				'KCLAS'			=> $base->getLang('Tarif Kelas'),
				'VNM_RADIO'		=> $rs->fields['jenis_periksa'],
				'VNAMA_RADIO'	=> $rs->fields['rad_group_name'] . ' - ' . $rs->fields['jenis_periksa'].$icon,
				'tgl1'          => $tgls_nya,
				'ptgl'			=> $ptgl,
				'Nilai Normal'  => $base->getLang('Nilai Normal'),
				'VRESULT'		=> $rs->fields['diagnosa'],
				'VROID'			=> $rs->fields['roid'],
				'NAME'			=> $base->getLang('Nama'),
				'QTY'			=> $base->getLang('Qty'),
				'UNIT'			=> $base->getLang('Satuan'),
				'SID'			=> MYSID,
				'VJML'			=> $jml_film,
				'Jumlah Film'	=> $base->getLang('Jumlah Film'),	
				'Delete this item' => $base->getLang('Hapus Item Ini'),	
                //tambahan icep disabled
                'DSBCONF'       => 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? 'disabled':'',
                'DSPCONF1'     => 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? '':'none',
                'DSPCONF2'     => 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? 'none':'',							
				));
				$ptgl++;
				/* ---------- BEGIN : JANGIR ------------ */
				/*if($rs->fields['group_kode_brg']!='') {			
					$sql2add = " and kode_brg in ('".ereg_replace(':','\',\'', $rs->fields['group_kode_brg'])."')";
					$sql2 = "SELECT
					  a.kode_brg,a.kode_satuan,a.nama_brg,
					  SUM(banyak) AS banyak,
					  SUM(banyak_exp) AS banyak_exp
					FROM v_stok_gudang_kecil a
					WHERE kode_gk=16
						  ".$sql2add."
					GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
								ORDER BY a.nama_brg
								";						
					$rs2 = $base->dbQuery($sql2);				
					$bg = 0;
					if($rs2->EOF) {					
						$tpl1->assignDynamic('row1', array(
							'item'        => '',
							'jumlah'      => '',
							'bg'		  => '',
							'k_brg'       => '',
							'rsid'        => '',
						));
						//$tpl1->assign('row1','');
						//$tpl1->assign(array('row1'	=>	'Tidak Ada Stok'));					
					} else {
						while(!$rs2->EOF)
						{						
							$sqj = "select sum(log_jumlah) 
									from log_lab_rad 
									where romid=".$romid." and rsid=".$rs->fields['rsid']." 
											and kode_brg='".$rs2->fields['kode_brg']."'";						
							$log_jumlah = $base->dbGetOne($sqj);
													
							$tpl1->assignDynamic('row1', array(
								'item'        => $rs2->fields['nama_brg'],
								'jumlah'      => ($log_jumlah=='')?1:$log_jumlah,
								'bg'		  => ($bg++%2==1)?'#F5F5F5':'#FFFFFF',
								'k_brg'       => $rs2->fields['kode_brg'],
								'rsid'        => $rs->fields['rsid'],
							));
							
							$tpl1->parseConcatDynamic('row1');
							$rs2->moveNext(); 
						}
					}*/
				//echo"<pre>";
				//print_r(unserialize($rs->fields['group_kode_brg']));
				//echo"</pre>";				
				// ========================= END JANGIR ======================= //
								
				if($rs->fields['group_kode_brg']!='') 
				{				
					//$base->db->debug = true;	
					$kdbrg=unserialize($rs->fields['group_kode_brg']);
					$i=0;
					$jml=0;					
					
					if(empty($kdbrg))
					{
						$tpl1->assignDynamic('row1', array(
							'CHECKBOX'	=> '',
							'INPUTBOX'	=> '',
							'item'        => '',
							'jumlah'      => '',
							//'jumlah'      => $qty,
							'bg'	      => '',
							'k_brg'       => '',
							'unit'        => '',
							'rsid'        => '',
							'no'          => '',
							'lpid'        => '',
							'checked_brg' => '',
						));								
						$tpl1->parseConcatDynamic('row1');
					}
					
					foreach($kdbrg AS $k => $v)
					{	/*								
						foreach($v AS $i => $j)
						{							
							$kdbrg = $j['kode_brg'];
							$qty   = $j['qty'];							
							//print("<br>KODE BRG = " . $kdbrg."<br>");
							$sql2 = "SELECT a.kode_brg,
															a.kode_satuan,
															a.nama_brg,
															SUM(banyak) AS banyak,
															SUM(banyak_exp) AS banyak_exp
													FROM v_stok_gudang_kecil a
													WHERE kode_gk=16 AND kode_brg = '$kdbrg'
													GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
													ORDER BY a.nama_brg";
							$rs2 = $base->dbQuery($sql2);
							
							if(!$rs2->EOF) 
							{
								#echo $sql2.'<br>';
								$sqj = "select sum(log_jumlah) 
									FROM log_lab_rad 
									WHERE romid=".$romid."  
									AND kode_brg='".$rs2->fields['kode_brg']."' and rsid=".$rs->fields['roid'];
								$log_jumlah = $base->dbGetOne($sqj);
                //echo "HUY".$log_jumlah;
								$nama=ucfirst(strtolower($rs2->fields['nama_brg']));
								$checbox = "<input name=\"chk[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" type=\"checkbox\" id=\"chk[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" checked />";
								$log_jumlah==''?$log_jumlah=$qty:$log_jumlah=$log_jumlah;
								$inputbox="<input type=\"text\" name=\"jumlah[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" type=\"text\" id=\"jumlah[".$rs2->fields['roid']."][".$rs2->fields['kode_brg']."]\" value=\"".$log_jumlah."\" size=\"3\" class=\"textbox\">";
								
								$tpl1->assignDynamic('row1', array(
									'CHECKBOX'	=> $checbox,
									'INPUTBOX'	=> $inputbox,
									'item'        => $nama,
									'jumlah'      => ($log_jumlah=='')?$qty:$log_jumlah,
									//'jumlah'    => $qty,
									'bg'	      => ($bg++%2==1)?'#F5F5F5':'#FFFFFF',
									'k_brg'       => $rs2->fields['kode_brg'],
									'unit'        => $rs2->fields['kode_satuan'],
									'rsid'        => $rs->fields['rsid'],
									'no'          => $i,
									'lpid'        => $rs->fields['lpid,'],
									'checked_brg' => 'checked',
								));
								$tpl1->parseConcatDynamic('row1');
								$i++;
								$jml++;								
							} 
							else 
							{
								$tpl1->assignDynamic('row1', array(
									'CHECKBOX'	=> '',
									'INPUTBOX'	=> '',
									'item'        => '',
									'jumlah'      => '',
									//'jumlah'      => $qty,
									'bg'	      => '',
									'k_brg'       => '',
									'unit'        => '',
									'rsid'        => '',
									'no'          => '',
									'lpid'        => '',
									'checked_brg' => '',
								));								
								$tpl1->parseConcatDynamic('row1');
							}
						}*/					
					}				
					
					$tpl->assign('JML',$jml);
					$tpl1->assign('none','');
					$tpl1->assign('EMPT','');
				} 
				else 
				{
					//$tpl1->assign('none','none');
					$tpl1->assign('EMPT','Obat/Alkes Belum Di Entry');
					//$tpl1->assign('row1','');
					$tpl1->assignDynamic('row1', array(			
						'CHECKBOX'	=> '',			
						'INPUTBOX'	=> '',
						'item'        => '',
						'jumlah'      => '',
						//'jumlah'      => $qty,
						'bg'	      => '',
						'k_brg'       => '',
						'unit'        => '',
						'rsid'        => '',
						'no'          => '',
						'lpid'        => '',
						'checked_brg' => '',
					));			
					$tpl1->parseConcatDynamic('row1');		
				}
						/* ---------- END : JANGIR ------------ */
	
				$tpl->parseConcatDynamic('row');				
				$tpl2->emptyparsedpage();				
				$rs->moveNext();
				$no_res++;
			}

			$tpl->assign(array(
				'VTOTAL'		=> $this->format_money($base,$total),
				'MAX_ROW'		=> ($no_res*5),
				'NM_ROW'		=> $no_res,
				'VTAGPAS'		=> $this->format_money($base,$tagihan_pasien),
				'DISP_TAGPAS'	=> ($is_perusahaan)?"":"none",
				'STYLE'			=> ($is_perusahaan)?"kotak":"",									
			));

			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}


			///penambahan new parameter
			$sql = "SELECT a.jenis_periksa || '  ||  ' || c.rad_group_name,a.rsid 
					FROM radiologi_setup a, radiologi_group c
					WHERE a.rsid NOT IN(select rsid from radiologi_order where romid='".$romid."') 
					AND a.rgrid=c.rgrid
					ORDER BY a.jenis_periksa,c.rad_group_name
					--order by trim(lower(a.jenis_periksa))
					";
			$rs = $base->dbquery($sql);
			$tpl->Assign('RPARAM',$rs->getMenu2('new_rsid','',false,false,0,'class="textbox" id="new_rsid" '));
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_radiologi_list_order_edit_18jan2011($base)/*{{{*/
		{	
			$base->kcfg['debug_level'] = 2;
			#$base->db->debug =true;			
			// RADIOLOGI PUSING
			$tpl = $base->_get_tpl('radiologi_list_order_edit.html');
			$d = new DateParse;			
			
			$regpid = @intval($this->get_var('regpid'));
			$romid = $this->get_var('romid');
			$tpl->defineDynamicBlock('row2');
			
			$is_askes = $this->check_patient_is_askes($base,$regpid);
			$is_valid =	$base->dbGetOne("SELECT is_valid FROM radiologi_order_mst WHERE romid='$romid'");
			$tgl_selesai = $base->dbGetOne("SELECT tgl_selesai FROM radiologi_order_mst WHERE romid='$romid'");
			
			//declare array ptiid yg tdk dijamin ERIK===========================
			/*$ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
			if(!empty($ifirm_id))
			{
				$sql_nj = "SELECT service_id from insurance_exception a where ifirm_id = $ifirm_id and a.bphid =5";
				$res_nj = $base->dbquery($sql_nj);
				while(!$res_nj->EOF)
				{
					$rsid_nj	=	$res_nj->fields['service_id'];
					$ar_rsid_nj[$rsid_nj] = $rsid_nj;
					$res_nj->moveNext();  
				}
			} // (^_^)V*/

			// tambahan dari elfan untuk status pembayatan radiologi

					$sql_status = "SELECT c.bpid,c.description
					   ,(SELECT 'lunas'::TEXT FROM bill_patient_payment x WHERE x.bpid=c.bpid LIMIT 1) AS status
				FROM   bill_patient_row c , radiologi_order_mst r
				where r.regpid=c.regpid and c.regpid='$regpid' AND c.bphid=5";
					   
		#------------------------------------------------------------------------------------------					   
		
		$sql_status2 =	"SELECT ax.status FROM (
				".$sql_status."
				)ax	WHERE LOWER(ax.status)='lunas' LIMIT 1";#echo $sql;
		$lunas = $base->dbGetOne($sql_status2);
		if(strtolower($lunas)=='lunas')
			$status_tes ='lunas';
		else
			$status_tes= 'belum bayar';
			//$tpl->assign(('VBILL_STATUS' =>$status_tes));
				
				
				
				$sql = "SELECT a.ifirm_id, a.ins_pay_type
						FROM   regpatient a, radiologi_order_mst b
						WHERE  a.regpid=b.regpid AND b.romid='".$romid."'";
				$rs  = $base->dbQuery($sql);
				$ifirm_id = intval($rs->fields['ifirm_id']);
				$ins_pay_type = $rs->fields['ins_pay_type'];
				if($ifirm_id > 0) {$status_tes ='company'; }
		
			//akhir tambahan

			$tpl->assign(array(
            'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
            'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
            'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
    
            'ALERT_AKOS'    => $base->getLang('Ahli Radiologi Yang Memeriksa harus dipilih'),
            'valid_nj'      => $base->getLang('\ntidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
            'confirm'       => $base->getLang('Konfirmasi ?'),
            'FUNGSI'	    => $base->getLang('Fungsi'),
			'TITLE_LIST_ORDER_DETAIL' 	=>	$base->getLang('List Order Test Radiologi Detail'),
			'NO_PID'		=>	$base->getLang('No. RM'),
			'NO_REGPID'		=>	$base->getLang('No Registrasi'),				
			'TGL_REGISTRASI' =>	$base->getLang('Tanggal Order'),
			'NAMA'			=>	$base->getLang('Nama Pasien'),
			'No.Reg'					=>	$base->getLang('Reg #'),
			'NO_RADIO'					=>	$base->getLang('No Order'),					
			'NAMA_RADIO'				=>	$base->getLang('Permintaan Radiologi'),
			'TGL_SELESAI'				=>	$base->getLang('Tanggal Selesai'),
			'CAT_RESULT'				=>	$base->getLang('Catatan Hasil Pemeriksaan'),
			'CANCEL'					=>	$base->getLang('Batal'),
			'SUBMIT'					=>	$base->getLang('Submit'),
			'Medicine Tools'			=>	$base->getLang('Medicine Tools'),
			//'CONF'						=> 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? $button_conf : "<font color=\"#FF0000\">Confirmed</font>",
			'DIS_SUBMIT'				=> 	(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? 'disabled' : '',
			'VREGPID'					=>	$regpid,
			'VROMID'					=> 	$romid,
			'OA'						=>	$base->getLang('Obat dan Alat Kesehatan'),
			'PERMINTAAN PEMERIKSAAN RADIOLOGI'	=>	$base->getLang('PERMINTAAN PEMERIKSAAN RADIOLOGI'),
			'DATA PASIEN'				=>	$base->getLang('DATA PASIEN'),
			'DATA PENJAMIN'				=>	$base->getLang('DATA PENJAMIN'),
			'Jenis Kelamin'				=>	$base->getLang('Jenis Kelamin'),
			'Umur'						=>	$base->getLang('Umur'),
			'Dokter Peminta'			=>	$base->getLang('Dokter Peminta'),
			'DATA PENJAMIN'				=>	$base->getLang('DATA PENJAMIN'),
			'Dokter Jaga'				=>	$base->getLang('Dokter Jaga'),
			'Ahli Radiologi Yang Memeriksa'	=>	$base->getLang('Ahli Radiologi Yang Memeriksa'),
			'Ruangan'					=>	$base->getLang('Ruangan'),
			'Diagnosa Klinik'			=>	$base->getLang('Diagnosa Klinik'),
			'PENCATATAN HASIL PEMERIKSAAN RADIOLOGI'	=>	$base->getLang('PENCATATAN HASIL PEMERIKSAAN RADIOLOGI'),
			'Nilai Normal'				=>$base->getLang('nilai normal'),
			'Tambah Parameter Pemeriksaan'=>$base->getLang('Tambah Parameter Pemeriksaan'),
			'Selesai'					=>$base->getLang('Save'),
			'Belum Selesai'					=>$base->getLang('Belum Diperiksa'),
			'Tambah'					=>$base->getLang('tambah'),
			'Ubah Order / tes'			=>$base->getLang('Ubah Order / tes'),
			'Tambah parameter baru'		=>$base->getLang('Tambah parameter baru'),
			'Data sudah benar'			=>$base->getLang('Data sudah benar'),
			'Harap memilih status pemeriksaan'=>$base->getLang('Harap memilih status pemeriksaan'),
			'Hapus item pemeriksaan'	=>$base->getLang('hapus item pemeriksaan'),
			'SID'						=>	MYSID,
			'Jumlah Film' => $base->getLang('Jumlah Film'),
			'Status Tagihan'	=> 'Status Tagihan',
			'VBILL_STATUS' =>$status_tes,
			));

			$sql_header = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,
									(SELECT AGE(cast(cast(c.lahir_bebas as text) as timestamp))) as umur_bebas,
									d.pid,c.regpid,c.nama_bebas,a.romid,a.tester_id,a.is_cito,a.is_valid,
									d.name_real,d.name_marga,d.sex,a.tgl_order,a.tgl_selesai,a.diag_klinik,c.is_inpatient,c.current_dept_nr,
									c.doctor_id AS doctor_rain,c.current_bed_nr,c.referrer_dr,c.referrer_internal_dr,referrer_name,c.ifirm_id,
									CASE WHEN c.ifirm_id is not null THEN (SELECT e.ifirm_name from insurance_firm e WHERE e.ifirm_id=c.ifirm_id) ELSE null END as ifirm_name,
									c.firm_member,c.bagian,c.subgroup,c.nopeg,c.nama_pegawai,c.hub_pegawai 
									,a.perujuk_id, a.jaga_id, c.rdid 
							FROM 	radiologi_order_mst a,regpatient c,person d
							WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
			$rs = $base->dbquery($sql_header);			
			#echo '<pre>'.$sql_header.'</pre>';
	// penjamin
	$is_perusahaan = false;
	if($rs->fields['ifirm_id']!='')
	{
		$id_penjamin = $rs->fields['ifirm_id'];
		$is_perusahaan = true;
		$nama_p 	= "".$base->getLang('Penjamin')."";
		$perusahaan	= "".$base->getLang('Perusahaan')."";
		$pegawai	= "".$base->getLang('Nama Pegawai')."";
		$nopeg		= "".$base->getLang('No Pegawai / No Polis')."";
		$bagian		= "".$base->getLang('Bagian')."";
		$group		= "Group";
		$hk			= "".$base->getLang('Hubungan Kerja')."";
		
		$vnama_p 	= ": ".$rs->fields['ifirm_name'];
		$vperusahaan = ($rs->fields['firm_member']!='')?": ".$base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id='".$rs->fields['firm_member']."'"):":";
		$vpegawai 	= ": ".$rs->fields['nama_pegawai'];
		$vnopeg 	= ": ".$rs->fields['nopeg'];
		$vbagian 	= ": ".$rs->fields['bagian'];
		$vgroup 	= ": ".$rs->fields['subgroup'];
		$vhk 		= ": ".$rs->fields['hub_pegawai'];	
	} 
	else 
	{
		$nama_p 	= "".$base->getLang('Penjamin')."";
		$perusahaan	= "".$base->getLang('Perusahaan')."";
		$pegawai	= "".$base->getLang('Nama Pegawai')."";
		$nopeg		= "".$base->getLang('No Pegawai / No Polis')."";
		$bagian		= "".$base->getLang('Bagian')."";
		$group		= "Group";
		$hk			= "".$base->getLang('Hubungan Kerja')."";
	}
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        //$dr_peminta = ($rs->fields['doctor_rain']!='') ? $this->_get_doctor_name($base,$rs->fields['doctor_rain']) : '';		
        $ruang = $base->dbgetOne("SELECT d.room_location||' '||d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
				//die($sql_d);				
			  	$rs_d = $base->dbquery($sql_d);
			  
				if(($rs_d->fields['dept_code'] == "rad") || ($rs_d->fields['dept_code'] == "lab") || ($rs_d->fields['dept_code'] == "odc")|| ($rs_d->fields['dept_code'] == "mcu"))
				{
					$ruang = '';
				}
				else
				{
					//$dr_peminta = ($rs->fields['doctor_rain']!='') ? $this->_get_doctor_name($base,$rs->fields['doctor_rain']) : '';
					$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
				}
      }
	  
	  	$vperujuk_id = $rs->fields['perujuk_id'];
	  	$sql = "SELECT nama,pid
					FROM   list_dokter
					WHERE  is_dead='f' AND is_discharged='f'";
		$rs_prjk = $base->dbQuery($sql);
		
		if($rs->fields['perujuk_id']==NULL) {
			//if($rs->fields['referrer_internal_dr']!=NULL) {
			if(($rs->fields['referrer_internal_dr']!=NULL)&&($rs->fields['referrer_internal_dr']!=0)) {
				$perujuk_id = $rs->fields['referrer_internal_dr'];	
				$dr_peminta = $rs_prjk->getMenu2('perujuk_id',$perujuk_id,false,false,$size=0, 'class="textbox"');
			} else
			#($rs->fields['rdid']!=NULL)	
			{
				$perujuk_id = $rs->fields['referrer_name'];
				$dr_peminta = '<input type="textbox" name="referrer_name" value="'.$perujuk_id.'">';
			}
		}
		else {
			$perujuk_id = $rs->fields['perujuk_id'];		
			$dr_peminta = $rs_prjk->getMenu2('perujuk_id',$perujuk_id,false,false,$size=0, 'class="textbox"');
		}
											
		if(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') { 
            $button_conf = "<input type=button value=Confirmation class=buttons id='confirmation'>";
			if($rs->fields['perujuk_id']==NULL) {
				//if($rs->fields['referrer_internal_dr']!=NULL) {
				if(($rs->fields['referrer_internal_dr']!=NULL)&&($rs->fields['referrer_internal_dr']!=0)) {
					$tipeconf = "referrer_internal_dr";
                } elseif($rs->fields['rdid']!=NULL)	{
					$tipeconf = "rdid";
                } else {
					$tipeconf = "perujuk_id_notnul";
                }
			}
			else {
				$tipeconf = "perujuk_id";
  			}
		} else {
			$button_conf = "<font color=\"#FF0000\">Confirmed</font>";
            $tipeconf = "else";            
		}
		        
		$tpl->assign('CONF', $button_conf);	
        $tpl->assign('tipeconf', $tipeconf);		
				
      // Tampilkan pilihan dokter pemeriksa radiologi
      $sql2 = "SELECT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
                FROM person a,emp b,doctor_dept c 
                WHERE a.is_doctor='t' AND b.is_discharged='f' AND a.is_dead='f' AND a.pid=b.pid AND b.empid=c.empid
                AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
														--OR  LOWER(dept_code)='jntng' 
														--OR  LOWER(dept_code)='gigi'
														--OR LOWER(dept_code)='obg'
														)
				ORDER BY a.name_real";
      $rs2 = $base->dbquery($sql2);
	
      $DOC_LIST    = $rs2->getMenu2('doctor_id',$rs->fields['tester_id'],true,false,0,'class="textbox" id="doctor_id"');
      $rs2->moveFirst();
	  // cito 
      if ($rs->fields['is_cito'] == 't')
      {
	  	$x_cito = 1 + (100/100);
	  	$is_cito = true;
        $cito1='';$cito2='checked';
      }
      else
      {
	  	$x_cito = 1;
	  	$is_cito = false;
        $cito1='SELECTED';$cito2='';
      }
      $DOC_LIST .= "<input type=\"hidden\" name=\"old_cito\" value=\"{$rs->fields['is_cito']}\">";
      $DOC_LIST .= "<input type=\"hidden\" name=\"new_cito\" value=\"{$rs->fields['is_cito']}\">";
      $DOC_LIST .= "<input type=\"hidden\" name=\"ubah_cito\" value=\"no\">";

      
	  if($tgl_selesai=='') {
	  	$cito = "
				<select onChange=\"addform.new_cito.value=this.options[this.selectedIndex].value;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};return false;\" class=\"textbox\" name=\"is_cito\"><option value=\"t\" $cito2>".$base->getLang('Ya')."</option><option value=\"f\" $cito1>".$base->getLang('Tidak')."</option></select>
				";
		$cito = "
				<input type=\"radio\" name=\"is_cito\" value=\"t\" onClick=\"this.checked='checked';addform.new_cito.value=this.checked;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};\" $cito2>
				".$base->getLang('Ya')." 
				<input type=\"radio\" name=\"is_cito\" value=\"f\" onClick=\"this.checked='checked';addform.new_cito.value='f';ubah_cito.value='no';\" $cito1>
				".$base->getLang('Tidak');
	  
	  	$cito = "<select onChange=\"addform.new_cito.value=this.options[this.selectedIndex].value;if (old_cito.value != new_cito.value){ubah_cito.value='yes';}else{ubah_cito.value='no';};return false;\" class=\"textbox\" name=\"is_cito\"><option value=\"t\" $cito2>YA</option><option value=\"f\" $cito1>TIDAK</option></select>";
	  
	  } else {
	  	$cito = ($rs->fields['is_cito']=='f')?$base->getLang('Tidak'):$base->getLang('Ya');
	  }

		$nama_dokter = ($rs->fields['tester_id']!='') ? 
							$base->dbGetOne("SELECT 
													--b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor
													a.name_real,a.pid 
													FROM person a, emp b
													WHERE a.pid ='".$rs->fields['tester_id']."'")
							."<input type=\"hidden\" name=\"doctor_id\" id=\"doctor_id\" value=\"".$rs->fields['tester_id']."\">" : '';
							#echo 		$rs->fields['tester_id'];				
    $sqj = "SELECT a.name_real || ' ' || b.ir_code AS doctor,a.pid
                FROM person a,emp b,doctor_dept c 
                WHERE a.is_doctor='t' AND b.is_discharged='f' AND a.is_dead='f' AND a.pid=b.pid AND b.empid=c.empid
                AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
														--OR  LOWER(dept_code)='jntng' 
														--OR  LOWER(dept_code)='gigi'
														--OR LOWER(dept_code)='obg'
														)
				ORDER BY a.name_real";
      $rj = $base->dbquery($sqj);
      $DOC_JAGA    = $rj->getMenu2('jaga_id',$rs->fields['jaga_id'],false,false,false,0,'class="textbox"');
    
    $dok_jaga = ($rs->fields['jaga_id']!='') ? 
							$base->dbGetOne("SELECT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid 
													FROM person a, emp b
													WHERE a.pid ='".$rs->fields['jaga_id']."'") : '';
	    
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'];
			/*luthfi Mawardi tampilkan umur*/
			 if ($rs->fields['pid']==0)
				{
          $umur = $rs->fields['umur_bebas'];
        } 
				else
				{
          $umur = $rs->fields['umurp'];
        } 
        $ifirm = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
        if(!$ifirm) $ifirm = "";
        $is_inp = $rs->fields['is_inpatient'];	
        $umur1=str_replace('year','thn.',str_replace('mon','bln',str_replace('mons','bln.',str_replace('day','hr.',str_replace('years','thn.',str_replace('17:00','',str_replace('days','hr.',$umur)))))));
				
				$sex = $rs->fields('sex');
				if($rs->fields['pid']==0) {			
					$sqSex = "SELECT sex_bebas FROM regpatient WHERE regpid = " . $rs->fields['regpid'];
					$sexBebas = $base->dbGetOne($sqSex);
					$sex = $sexBebas;			
				}
				
		$tpl->assign(array(
        'VPID'			=> $rs->fields['pid'],
        'DOKTER_PEMINTA'=> $dr_peminta,
        //'DOC_LIST'      =>$rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
        //'DOC_LIST'      =>(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? $DOC_LIST : $nama_dokter,
        'DOC_LIST'      =>($tgl_selesai=='') ? $DOC_LIST: $nama_dokter,
        'DOC_JAGA'      =>($tgl_selesai=='') ? $DOC_JAGA : $dok_jaga,
        'RUANGAN'       => $ruang,
        'VREGPID2'		=> $this->get_admit_id($rs->fields['regpid']),
        'VNO_PID'		=> $this->get_medical_record_id($rs->fields['pid']),
        'VNO_REGPID'	=> $this->get_admit_id($rs->fields['regpid']),
        //'V_ROMID'		  =>$this->get_admit_id($rs->fields['romid'])."HUHUY",
        'V_ROMID'		=> $romid,
        'SEX'		    => $base->getLang($this->get_sex($sex)),
        //'UMUR'		  =>(@intval($rs->fields['pid'])==0) ? $rs->fields['umur_bebas'] : $rs->fields['umurp'],
        'UMUR' 		    => $umur1,
        'VNO_ROMID'		=> $rs->fields['romid'],
        'VNAMA'			=> $vnama,
        'REF_NOTES'     => $rs->fields['diag_klinik'],
        'VTGL_REGISTRASI'=> $d->dbtstamp2string($rs->fields['tgl_order']),
        'VDISPLAY'		=> (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? '' : 'none',
        'NAMA_P'		=> $nama_p,
        'PERUSAHAAN'	=> $perusahaan,
        'PEGAWAI'		=> $pegawai, 
        'NOPEG'		    => $nopeg,
        'BAGIAN'		=> $bagian,
        'GROUP'		    => $group,
        'HK'			=> $hk,
        'VNAMA_P'		=> $vnama_p,
        'VPERUSAHAAN'	=> $vperusahaan,
        'VPEGAWAI'	    => $vpegawai, 
        'VNOPEG'		=> $vnopeg,
        'VBAGIAN'		=> $vbagian,
        'VGROUP'		=> $vgroup,
        'VHK'			=> $vhk,			 
        'CITO'		    => $base->getLang('CITO'),
        'VCITO'		    => $cito,
        'VIFIRM'        => $ifirm,
		));
		$start	= date('d-m-Y');		

	//$base->db->debug = true;			
	//$sql_jamin = ($is_perusahaan)?",(select 't' from insurance_exception f where f.bphid=5 AND f.ifirm_id='".$id_penjamin."' AND f.service_id=c.rsid ) as tak_dijamin":"";
	$sql_radio =
    "SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
            ,rsid,rsjml_film,rojml_film, pid,regpid,roid, jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
            ,group_kode_brg, (CASE WHEN the_price=0 THEN 1 ELSE 0 END) as tdk_dijamin
			,bill_id, tarif_bill,is_confirmed 
    FROM (
             SELECT (CASE WHEN b.req_hcid is Null THEN
               (select g.tarif_khusus from radiologi_tarif g
               where g.hcid=coalesce((select z.hcid from vhotel_allbed z where z.hbid = b.current_bed_nr),0) and 
                     g.rsid=a.rsid and g.fgid=1)
               ELSE
               (select g.tarif_khusus from radiologi_tarif g
                 where g.hcid=b.req_hcid and g.rsid=a.rsid and g.fgid=1)
               END) as the_price_s ,
             (CASE WHEN b.req_hcid is Null THEN
              (select g.tarif_khusus from radiologi_tarif g
               where g.hcid=coalesce((select z.hcid from vhotel_allbed z where z.hbid = b.current_bed_nr),0) and 
                      g.rsid=a.rsid and g.fgid=b.fgid)
             ELSE
               (select g.tarif_khusus from radiologi_tarif g
                 where g.hcid=b.req_hcid and g.rsid=a.rsid and g.fgid=b.fgid)
             END) as the_price 
            ,(SELECT get_askes_price[1] FROM get_askes_price(5,a.rsid,a.hcid)) AS askes_price
            ,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,
            c.jenis_periksa,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
            , c.group_kode_brg, b.req_hcid, b.current_bed_nr
			, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed
    FROM radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5)
	     ,regpatient b,person d,radiologi_setup c,radiologi_order_mst e 
    WHERE a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid  AND a.romid='$romid' AND c.rsid=a.rsid 
    ) x
    ORDER BY x.roid";		
					
			if($is_inp == 'f') {
      				$sql_radio = "
                    SELECT (CASE WHEN the_price=0 THEN the_price_s ELSE the_price END) as the_price, askes_price
                          ,rsid,rsjml_film,rojml_film, pid,regpid,roid,
                          jenis_periksa,name_real,tgl_order,tgl_selesai,diagnosa
                          ,group_kode_brg, (CASE WHEN the_price=0 THEN 't' END) as tdk_dijamin
						  ,bill_id, tarif_bill,is_confirmed 
                    FROM (
						SELECT 	(CASE WHEN b.req_hcid is Null THEN
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=0 and f.rsid=a.rsid and f.fgid=1)
										ELSE
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=b.req_hcid and f.rsid=a.rsid and f.fgid=1)
								END) as the_price_s,
										(CASE WHEN b.req_hcid is Null THEN
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=0 and f.rsid=a.rsid and f.fgid=COALESCE(b.fgid,1))
										ELSE
										(select f.tarif_khusus from radiologi_tarif f
										where f.hcid=b.req_hcid and f.rsid=a.rsid and f.fgid=COALESCE(b.fgid,1))
								END) as the_price
								,(SELECT get_askes_price[1]
								FROM get_askes_price(5,a.rsid,NULL)) AS askes_price
								,a.rsid,c.jml_film as rsjml_film,a.jml_film as rojml_film,d.pid,b.regpid,a.roid,(f.rad_group_name || ' - ' || c.jenis_periksa) as jenis_periksa
								,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa
								, c.group_kode_brg
								, z.bill_id, z.amount + z.potongan + z.discount as tarif_bill, z.is_confirmed 
						FROM  radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5) 
						      ,regpatient b,person d ,radiologi_setup c,radiologi_order_mst e, radiologi_group f
						WHERE 	a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid AND f.rgrid=c.rgrid 
						AND a.romid='$romid' AND c.rsid=a.rsid) x
                    ORDER BY x.roid";
			}
			//if($_SESSION['userdata']->pid==2) echo "<pre>".$sql_radio."</pre><br>";			
			$rs = $base->dbquery($sql_radio);	
			if($rs->EOF)
			{
				$tpl->assign('row','');
			}
			$no_res = '0';
			$tpl->assign(array(
				'NAME' => $base->getLang('Nama'),
				'QTY'  => $base->getLang('Jumlah'),
				'UNIT' => $base->getLang('Satuan'),
				'RSID' => $rs->fields['rsid'],				
			));
			$no_res = 0;
			$tpl1 	= & $tpl->defineDynamicBlock('row');
			$tpl2 	= & $tpl1->defineDynamicBlock('row1');
			
			$no=1;
			$ptgl = 1;
			while(!$rs->EOF){				
				//echo "Jenis Periksa = ".$rs->fields['jenis_periksa'] ."<br>";	
				//echo "$no KODE =". $rs->fields['group_kode_brg']."<br>";	
				//print_r(unserialize($rs->fields['group_kode_brg']));
				$no++;
				$icon = '';
				if($is_perusahaan && $rs->fields['tak_dijamin']!='')
				{
					$icon = '<a title="Biaya test ini tidak dijamin Perusahaan/Asuransi"><img src="images/icon/rp.gif" border="0" align="absmiddle"></a>';
					$tagihan_pasien += $rs->fields['the_price'];
				}
				if($is_askes=='t')
					$the_price = $rs->fields['askes_price'];
				
				if($is_askes!='t' || $the_price==0) {					
					$the_price = $rs->fields['the_price'];
					
				}
				$total += @intval($the_price * $x_cito);
				$vprice = $the_price * $x_cito;
                
				if ($rs->fields["bill_id"])
				{
					$vprice = $rs->fields['tarif_bill'];
				}
				
                //cek no jamin
                /*$rsrsid = $rs->fields['rsid'];
                $hasil_nj = 0;
    		    if(!empty($ar_rsid_nj[$rsrsid])){
                    $hasil_nj = 1;		          	              
    		    }*/
                
                // jika jml_film di radiologi_order kosong, pakai yang dari radiologi setup
                $jml_film = ($rs->fields['rojml_film']=='')?$rs->fields['rsjml_film']:$rs->fields['rojml_film'];
           	    
				$tgl_selesai = $rs->fields['tgl_selesai'];
				if(($tgl_selesai=="")||($tgl_selesai==NULL))
				{
					$tgls_nya = $start;
				}
				else
				{
					$tgls_nya = date('d-m-Y',strtotime($tgl_selesai));
				}
				
				$tpl->assignDynamic('row',array(
				'VRSID'		    => $rs->fields['rsid'], 
				'VNJ_RADIO'		=> $rs->fields['tdk_dijamin'],               
				'VTGL_SELESAI'	=> $rs->fields['tgl_selesai'],
				'VNO_RADIO'		=> $rs->fields['roid'],
				'VNO_ROMID'		=> $romid,
				'VDISPLAY'		=> (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') ? '' : 'none',
				'VPID'		    => $rs->fields['pid'],
				'VREGPID'		=> $rs->fields['regpid'],
				'PRICE'		    => $base->getLang('Harga : Rp. '),
				'VPRICE'		=> $this->format_money($base,$vprice),
				'VNM_RADIO'		=> $rs->fields['jenis_periksa'],
				'VNAMA_RADIO'	=> $rs->fields['jenis_periksa'].$icon,
				'tgl1'          => $tgls_nya,
				'ptgl'			=> $ptgl,
				'Nilai Normal'  => $base->getLang('Nilai Normal'),
				'VRESULT'		=> $rs->fields['diagnosa'],
				'VROID'			=> $rs->fields['roid'],
				'NAME'			=> $base->getLang('Nama'),
				'QTY'			=> $base->getLang('Qty'),
				'UNIT'			=> $base->getLang('Satuan'),
				'SID'			=> MYSID,
				'VJML'			=> $jml_film,
				'Jumlah Film'	=> $base->getLang('Jumlah Film'),	
				'Delete this item' => $base->getLang('Hapus Item Ini'),									
				));
				$ptgl++;
				/* ---------- BEGIN : JANGIR ------------ */
				/*if($rs->fields['group_kode_brg']!='') {			
					$sql2add = " and kode_brg in ('".ereg_replace(':','\',\'', $rs->fields['group_kode_brg'])."')";
					$sql2 = "SELECT
					  a.kode_brg,a.kode_satuan,a.nama_brg,
					  SUM(banyak) AS banyak,
					  SUM(banyak_exp) AS banyak_exp
					FROM v_stok_gudang_kecil a
					WHERE kode_gk=16
						  ".$sql2add."
					GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
								ORDER BY a.nama_brg
								";						
					$rs2 = $base->dbQuery($sql2);				
					$bg = 0;
					if($rs2->EOF) {					
						$tpl1->assignDynamic('row1', array(
							'item'        => '',
							'jumlah'      => '',
							'bg'		  => '',
							'k_brg'       => '',
							'rsid'        => '',
						));
						//$tpl1->assign('row1','');
						//$tpl1->assign(array('row1'	=>	'Tidak Ada Stok'));					
					} else {
						while(!$rs2->EOF)
						{						
							$sqj = "select sum(log_jumlah) 
									from log_lab_rad 
									where romid=".$romid." and rsid=".$rs->fields['rsid']." 
											and kode_brg='".$rs2->fields['kode_brg']."'";						
							$log_jumlah = $base->dbGetOne($sqj);
													
							$tpl1->assignDynamic('row1', array(
								'item'        => $rs2->fields['nama_brg'],
								'jumlah'      => ($log_jumlah=='')?1:$log_jumlah,
								'bg'		  => ($bg++%2==1)?'#F5F5F5':'#FFFFFF',
								'k_brg'       => $rs2->fields['kode_brg'],
								'rsid'        => $rs->fields['rsid'],
							));
							
							$tpl1->parseConcatDynamic('row1');
							$rs2->moveNext(); 
						}
					}*/
				//echo"<pre>";
				//print_r(unserialize($rs->fields['group_kode_brg']));
				//echo"</pre>";				
				// ========================= END JANGIR ======================= //
								
				if($rs->fields['group_kode_brg']!='') 
				{				
					//$base->db->debug = true;	
					$kdbrg=unserialize($rs->fields['group_kode_brg']);
					$i=0;
					$jml=0;					
					
					if(empty($kdbrg))
					{
						$tpl1->assignDynamic('row1', array(
							'CHECKBOX'	=> '',
							'INPUTBOX'	=> '',
							'item'        => '',
							'jumlah'      => '',
							//'jumlah'      => $qty,
							'bg'	      => '',
							'k_brg'       => '',
							'unit'        => '',
							'rsid'        => '',
							'no'          => '',
							'lpid'        => '',
							'checked_brg' => '',
						));								
						$tpl1->parseConcatDynamic('row1');
					}
					
					foreach($kdbrg AS $k => $v)
					{	/*								
						foreach($v AS $i => $j)
						{							
							$kdbrg = $j['kode_brg'];
							$qty   = $j['qty'];							
							//print("<br>KODE BRG = " . $kdbrg."<br>");
							$sql2 = "SELECT a.kode_brg,
															a.kode_satuan,
															a.nama_brg,
															SUM(banyak) AS banyak,
															SUM(banyak_exp) AS banyak_exp
													FROM v_stok_gudang_kecil a
													WHERE kode_gk=16 AND kode_brg = '$kdbrg'
													GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
													ORDER BY a.nama_brg";
							$rs2 = $base->dbQuery($sql2);
							
							if(!$rs2->EOF) 
							{
								#echo $sql2.'<br>';
								$sqj = "select sum(log_jumlah) 
									FROM log_lab_rad 
									WHERE romid=".$romid."  
									AND kode_brg='".$rs2->fields['kode_brg']."' and rsid=".$rs->fields['roid'];
								$log_jumlah = $base->dbGetOne($sqj);
                //echo "HUY".$log_jumlah;
								$nama=ucfirst(strtolower($rs2->fields['nama_brg']));
								$checbox = "<input name=\"chk[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" type=\"checkbox\" id=\"chk[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" checked />";
								$log_jumlah==''?$log_jumlah=$qty:$log_jumlah=$log_jumlah;
								$inputbox="<input type=\"text\" name=\"jumlah[".$rs->fields['roid']."][".$rs2->fields['kode_brg']."]\" type=\"text\" id=\"jumlah[".$rs2->fields['roid']."][".$rs2->fields['kode_brg']."]\" value=\"".$log_jumlah."\" size=\"3\" class=\"textbox\">";
								
								$tpl1->assignDynamic('row1', array(
									'CHECKBOX'	=> $checbox,
									'INPUTBOX'	=> $inputbox,
									'item'        => $nama,
									'jumlah'      => ($log_jumlah=='')?$qty:$log_jumlah,
									//'jumlah'    => $qty,
									'bg'	      => ($bg++%2==1)?'#F5F5F5':'#FFFFFF',
									'k_brg'       => $rs2->fields['kode_brg'],
									'unit'        => $rs2->fields['kode_satuan'],
									'rsid'        => $rs->fields['rsid'],
									'no'          => $i,
									'lpid'        => $rs->fields['lpid,'],
									'checked_brg' => 'checked',
								));
								$tpl1->parseConcatDynamic('row1');
								$i++;
								$jml++;								
							} 
							else 
							{
								$tpl1->assignDynamic('row1', array(
									'CHECKBOX'	=> '',
									'INPUTBOX'	=> '',
									'item'        => '',
									'jumlah'      => '',
									//'jumlah'      => $qty,
									'bg'	      => '',
									'k_brg'       => '',
									'unit'        => '',
									'rsid'        => '',
									'no'          => '',
									'lpid'        => '',
									'checked_brg' => '',
								));								
								$tpl1->parseConcatDynamic('row1');
							}
						}*/					
					}				
					
					$tpl->assign('JML',$jml);
					$tpl1->assign('none','');
					$tpl1->assign('EMPT','');
				} 
				else 
				{
					//$tpl1->assign('none','none');
					$tpl1->assign('EMPT','Obat/Alkes Belum Di Entry');
					//$tpl1->assign('row1','');
					$tpl1->assignDynamic('row1', array(			
						'CHECKBOX'	=> '',			
						'INPUTBOX'	=> '',
						'item'        => '',
						'jumlah'      => '',
						//'jumlah'      => $qty,
						'bg'	      => '',
						'k_brg'       => '',
						'unit'        => '',
						'rsid'        => '',
						'no'          => '',
						'lpid'        => '',
						'checked_brg' => '',
					));			
					$tpl1->parseConcatDynamic('row1');		
				}
						/* ---------- END : JANGIR ------------ */
	
				$tpl->parseConcatDynamic('row');				
				$tpl2->emptyparsedpage();				
				$rs->moveNext();
				$no_res++;
			}

			$tpl->assign(array(
				'VTOTAL'		=> $this->format_money($base,$total),
				'MAX_ROW'		=> ($no_res*5),
				'NM_ROW'		=> $no_res,
				'VTAGPAS'		=> $this->format_money($base,$tagihan_pasien),
				'DISP_TAGPAS'	=> ($is_perusahaan)?"":"none",
				'STYLE'			=> ($is_perusahaan)?"kotak":"",									
			));

			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}


			///penambahan new parameter
			$sql = "SELECT a.jenis_periksa || '  ||  ' || c.rad_group_name,a.rsid 
					FROM radiologi_setup a, radiologi_group c
					WHERE a.rsid NOT IN(select rsid from radiologi_order where romid='".$romid."') 
					AND a.rgrid=c.rgrid
					ORDER BY a.jenis_periksa,c.rad_group_name
					--order by trim(lower(a.jenis_periksa))
					";
			$rs = $base->dbquery($sql);
			$tpl->Assign('RPARAM',$rs->getMenu2('new_rsid','',false,false,0,'class="textbox" id="new_rsid"'));
			$this->tpl = $tpl;
		}/*}}}*/
		
		// by kel
		function sub_radiologi_list_order_edit_auth($base)/*{{{*/
		{
			$print = $this->get_var('print');
			if($print=='yes') {
				$user = $this->get_var('user');
				$pass = $this->get_var('pass');
				$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
				$rs = $base->dbQuery($sql);
				if($rs->EOF) {
					die('<script language="javascript">
						alert(\'Password Salah\');
						window.location.replace(\'?mod=popup_confirm_auth_rad&locid='.$this->get_var('locid').'&'.MYSID.'\');					
					</script>');
				} else {
					$tpl = $base->_get_tpl('one_var.html');		
					$tpl->assign('ONE','<script language="javascript">													
										window.opener.document.addform.is_finished[0].checked="checked";									
										window.close();
										</script>
										');		
					$this->tpl = $tpl;
				}
			} else {			
				$tpl = $base->_get_tpl('radiologi_list_order_edit_auth.html');
				$dp = new dateparse;
				$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$tpl->assign(array(
					'HEADER'	=>	$base->getLang('Konfirmasi'),
					'TGL'		=>	$base->getLang('Tanggal'),
					'PETUGAS'	=>	$base->getLang('Petugas'),
					'PASSWORD'	=>	$base->getLang('Password'),
					'SUBMIT'	=>	$base->getLang('Submit'),
					'TUTUP'		=>	$base->getLang('Tutup'),
					'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
					'VPETUGAS'	=>	$name_real,
					'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
					'romid'		=>	$this->get_var('romid'),
				));
				
				$this->tpl = $tpl;
			}
		}/*}}}*/

		function sub_radiologi_list_order_approve($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('radiologi_list_order_edit_cek.html');
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			
			$jml_row = $this->get_var('jml_row');
			$regpid = $this->get_var('regpid');
			$romid = $this->get_var('romid');
			$doctor_id = $this->get_var('doctor_id');
			$perujuk_id = $this->get_var('perujuk_id');
      		$jaga_id = $this->get_var('jaga_id');
			$tgl_selesai = date("y-m-d H:i:s");
			$is_finished = $this->get_var('is_finished');
			
			//print $regpid;
			foreach($this->Q['result_note'] as $k => $v)
    		{
				$result.='<input type="hidden" name="result_note['.$k.']" value="'.$v.'">';	
    		}
			 
			$tpl->assign('VRESULT',$result);
	
			$tpl->assign(array(
				'HEADER'	=>	$base->getLang('Konfirmasi'),
				'TGL'		=>	$base->getLang('Tanggal'),
				'PETUGAS'	=>	$base->getLang('Petugas'),
				'PASSWORD'	=>	$base->getLang('Password'),
				'SUBMIT'	=>	$base->getLang('Submit'),
				'TUTUP'		=>	$base->getLang('Tutup'),
				'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
				'VPETUGAS'	=>	$name_real,
				'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
				'regpid'	=>	$regpid,
				'romid'		=>  $romid,
				'perujuk_id'=>  $perujuk_id,
				'va'		=>  't',
				'msg'		=>  '',
			));
			
			
			$this->tpl = $tpl;
			
			
		}/*}}}*/
        
    function sub_radiologi_list_order_act_old($base)/*{{{*/
	{	 
	    $base->db->debug = true;						
		$jml_row       = $this->get_var('jml_row');
		$regpid        = $this->get_var('regpid');
		$romid         = $this->get_var('romid');
		$rsid          = $this->get_var('rsid');
		$doctor_id     = $this->get_var('doctor_id');
		$perujuk_id    = $this->get_var('perujuk_id');
		$jaga_id       = $this->get_var('jaga_id');
		$tgl_selesai   = date("y-m-d H:i:s");
		$is_finished   = $this->get_var('is_finished');
		$pass          = $this->get_var('pass');	
		$referrer_name = $this->get_var('referrer_name');	
  	  	$jml_film      = $this->get_var('jml_film');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
  		if($is_finished == 't')
        {
			if($doctor_id != '')
				$upd_tester = ",tester_id=".$doctor_id;
			if($jaga_id != '')
    			$upd_jaga = ",jaga_id=".$jaga_id;
			if($perujuk_id != '')
				$upd_perujuk = " , perujuk_id=".$perujuk_id;
			else 
				$upd_perujuk = "";
			$sql_rom = "UPDATE radiologi_order_mst SET tgl_selesai='$tgl_selesai'".$upd_jaga.",status='".$is_finished."'".$upd_tester." $upd_perujuk WHERE romid=$romid";
			if(!empty($regpid) && !empty($referrer_name))
            {
			    $sql_reff = "UPDATE regpatient SET referrer_name='".$referrer_name."' WHERE regpid=".$regpid." AND current_dept_nr=16"; // dept_nr 16 = radiology
            }
    	}
		else
		{
			if($doctor_id != '')
    			$upd_tester = ", tester_id=".$doctor_id;
  			if($jaga_id != '')
    			$upd_jaga = ", jaga_id=".$jaga_id;
			if($perujuk_id != '')
				$upd_perujuk = " , perujuk_id=".$perujuk_id;
			else 
				$upd_perujuk = "";
			$sql_rom = "UPDATE radiologi_order_mst SET status='".$is_finished."'".$upd_tester."".$upd_jaga." WHERE romid=$romid";
		}	  		
        echo $sql_rom."<br/><br/>"; //->	
  	 	//->$ok = $base->dbQuery($sql_rom);	
		//->if($ok && $sql_reff!='') $base->dbQuery($sql_reff);
  		// checking group_kode_brg
		$sq1 = "select * from log_lab_rad where romid=".$romid;			
		$r1  = $base->dbQuery($sq1);
		if(!$r1_EOF)
        {
			while(!$r1->EOF)
            {
				//->if (!$ok) break;
				$sqi = "update stok_gudang_kecil set jumlah=jumlah + ".$r1->fields['log_jumlah']." where id_stok=".$r1->fields['id_stok'];
				echo $sqi."<br/><br/>"; //->	
                //->$ok = $base->dbQuery($sqi);
				$r1->moveNext();
			}			
			//->if (!$ok) break;
			$sqi = "delete from log_lab_rad where romid=".$romid;
            echo $sqi."<br/><br/>"; //->		
			//->$ok = $base->db->Query($sqi);			
		}	
		
  		if($this->P['chk']!='') 
		{	      			
      		if(is_array($this->P['chk'])) {
				foreach($this->P['chk'] as $k => $v) // $k => id = roid (radiologi_order)
				{								
					foreach($v as $y => $z)
					{														
						$sqs = "select sum(jumlah)
                        from stok_gudang_kecil
                        where kode_gk=16 and jumlah > 0  and kode_brg='".$y."' 
                        and stok_gudang_kecil.isold='f' 
                        and date(exp_date) > date(now())";			   			
						$tot = $base->dbGetOne($sqs);
						$sqc = "select id_stok, kode_brg, jumlah
                        from stok_gudang_kecil 
                        where kode_gk=16 and jumlah > 0  and kode_brg='".$y."' 
                        and stok_gudang_kecil.isold='f' 
                        and date(exp_date) > date(now())
                        order by id_stok limit 1";
						$rc = $base->dbQuery($sqc);
						while(!$rc->EOF)
                        {								
							$rec2['llrid']     = $base->dbGetOne("select nextval('log_lab_rad_llrid_seq')");		          		
							$rec2['rsid'] 	   = $k;
							$rec2['create_id'] = $_SESSION['userdata']->pid;
							$rec2['kode_gk']   = 16;
							$rec2['kode_brg']  = $rc->fields['kode_brg'];
							$rec2['id_stok']   = $rc->fields['id_stok'];
							$rec2['romid'] 	   = @intval($this->P['romid']);							
							$selisih  	       = $rc->fields['jumlah'] - $this->P['jumlah'][$k][$y];
							
							if($selisih < 0)
                            {	
								//if (!$ok) break;															
								$rec2['log_jumlah'] = $rc->fields['jumlah'];
								$sq2  = "select * from log_lab_rad where 1=2";
								$r2   = $base->dbQuery($sq2);
								$sqli = $base->db->getInsertSql($r2, $rec2);
								echo $sqli."<br><br>";
                                //->$ok   = $base->dbQuery($sqli);
								//echo"ADDING...";									
								$b    = abs($selisih);
								$rec['jumlah'] = 0;
								//echo"UPDATING...";
								$sqi  = "select * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri   = $base->dbQuery($sqi);
								//->if (!$ok) break;
								$sqli = $base->db->getUpdateSql($ri, $rec);
								echo $sqli."<br><br>";
                                //->$ok   = $base->dbQuery($sqli);
							} 
                            else 
                            {			
								//if (!$ok) break;													
								$rec2['log_jumlah'] = $this->P['jumlah'][$k][$y];
								$sq2  = "select * from log_lab_rad where 1=2";
								$r2   = $base->dbQuery($sq2);
								$sqli = $base->db->getInsertSql($r2, $rec2);
								echo $sqli."<br><br>";
                                //$ok   = $base->dbQuery($sqli);
								$rec['jumlah'] = $selisih;
								//echo"UPDATING...";
								$sqi  = "SELECT * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri   = $base->dbQuery($sqi);					
								//if (!$ok) break;
								$sqli = $base->db->getUpdateSql($ri, $rec);
								echo $sqli."<br><br>";
                                //$ok   = $base->dbQuery($sqli);
								$b    = 0;
							}
							$rc->moveNext();
						}
					}					
				}
			}
		}			
		/*if ($ok)
		{
			$base->kcfg['soft_error'] = false;
			//$base->db->commitTrans();
		}
		else
		{
			$base->kcfg['soft_error'] = false;
			$base->db->rollbackTrans();
			$this->sub_radiologi_list_order_edit($base);
		}*/
        //RE-ARRANGE result_note
        foreach($this->P['result_note'] as $k => $v)
        {
            $tmp[] = $v;
        }
        $this->P['result_note'] = $tmp;
		if($regpid)
		{
			$ubah_cito = $this->get_var('ubah_cito');
			$new_cito  = $this->get_var('new_cito');
			if (($new_cito != '') && ($ubah_cito == 'yes'))
			{
				//cek apakah bill is closed ...
				for($i=0;$i<$jml_row;$i++)
				{
					$roid = @intval($this->P['roid'][$i]);
					$sql  = "SELECT bpid FROM bill_patient_row WHERE bphid=5 AND bill_id=$roid AND regpid=$regpid";
					$cek_bpid = $base->dbGetOne($sql);
					if ($cek_bpid != '')
					{
      		            $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit STATUS CITO tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
                        return;
					}
				}
				//update mst
				$sql = "UPDATE radiologi_order_mst SET is_cito='$new_cito' WHERE romid=$romid";
				echo $sql."<br><br>";//$ok = $base->dbquery($sql);
			}
			$record_det['modify_id'] = $_SESSION['userdata']->pid;				
			$record_det['modify_time'] = date("Y-m-d H:i:s");
			for($i=0;$i<$jml_row;$i++)
			{
				$roid = $this->P['roid'][$i];
				$tgl_selesai = $this->P['y'][$i].'-'.$this->P['m'][$i].'-'.$this->P['d'][$i].' '.date("H:i:s");
				$record_det['tgl_selesai'] = $tgl_selesai;
				
				$record_det['diagnosa'] = $this->P['result_note'][$i];
				$record_det['tester_id'] = $doctor_id;
				$record_det['jml_film'] = $this->P['jml_film'][$i];
				$sql = "SELECT * FROM radiologi_order WHERE roid='$roid'";
				$rs_radiologi = $base->db->Execute($sql);
				$sql_edit = $base->db->GetUpdateSQL($rs_radiologi,$record_det);
				echo $sql_edit."<br><br>";
                if ($sql_edit != '')
    			{
					//$rs = $base->dbQuery($sql_edit);
					/*if(!$rs)
					{
						$this->page_msg = $base->getLang('Ada Kesalahan insert data result !') . $base->db->errormsg();
						$this->sub_radiologi_search_order_edit($base);
					}*/
    			}
			}
        }
		$base->db->RollBackTrans();
		//return $this->sub_radiologi_list_order($base);		
    }/*}}}*/
    
	function sub_radiologi_list_order_act($base)/*{{{*/
	{	  		
		//$base->db->debug = true;
		//echo "<pre>";print_r($this->P);echo "</pre>";die();
		$jml_row       = $this->get_var('jml_row');
		$regpid        = $this->get_var('regpid');
		$romid         = $this->get_var('romid');
		$rsid          = $this->get_var('rsid');
		$doctor_id     = $this->get_var('doctor_id');
		$perujuk_id    = $this->get_var('perujuk_id');
		$jaga_id       = $this->get_var('jaga_id');
		$tgl_selesai   = date("y-m-d H:i:s");
		$is_finished   = $this->get_var('is_finished');
		$pass          = $this->get_var('pass');	
		$referrer_name = $this->get_var('referrer_name');	
  	  	$jml_film      = $this->get_var('jml_film');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
  		if($is_finished == 't')
        {
			if($doctor_id != '')
				$upd_tester = ",tester_id=".$doctor_id;
			if($jaga_id != '')
    			$upd_jaga = ",jaga_id=".$jaga_id;
			if($perujuk_id != '')
				$upd_perujuk = " , perujuk_id=".$perujuk_id;
			else 
				$upd_perujuk = "";
			$sql_rom = "UPDATE radiologi_order_mst SET tgl_selesai='$tgl_selesai'".$upd_jaga.",status='".$is_finished."'".$upd_tester." $upd_perujuk WHERE romid=$romid";
			if(!empty($regpid) && !empty($referrer_name))
            {
			    $sql_reff = "UPDATE regpatient SET referrer_name='".$referrer_name."' WHERE regpid=".$regpid." AND current_dept_nr=16"; // dept_nr 16 = radiology
            }
    	}
		else
		{
			if($doctor_id != '')
    			$upd_tester = ", tester_id=".$doctor_id;
  			if($jaga_id != '')
    			$upd_jaga = ", jaga_id=".$jaga_id;
			if($perujuk_id != '')
				$upd_perujuk = " , perujuk_id=".$perujuk_id;
			else 
				$upd_perujuk = "";
			$sql_rom = "UPDATE radiologi_order_mst SET status='".$is_finished."'".$upd_tester."".$upd_jaga." WHERE romid=$romid";
		}	  			
  	 	$ok = $base->dbQuery($sql_rom);	
		if($ok && $sql_reff!='') $base->dbQuery($sql_reff);
  		// checking group_kode_brg
		$sq1 = "select * from log_lab_rad where romid=".$romid;			
		$r1  = $base->dbQuery($sq1);
        
		if(!$r1_EOF)
        {
			while(!$r1->EOF){
				if (!$ok) break;
				$sqi = "update stok_gudang_kecil set jumlah=jumlah + ".$r1->fields['log_jumlah']." where id_stok=".$r1->fields['id_stok'];
				$ok = $base->dbQuery($sqi);
				$r1->moveNext();
			}			
			if (!$ok) break;
			$sqi = "delete from log_lab_rad where romid=".$romid;	
			$ok = $base->db->Query($sqi);			
		}	
		
  		if($this->P['chk']!='') 
		{	      			
      		if(is_array($this->P['chk'])) {
				foreach($this->P['chk'] as $k => $v) // $k => id = roid (radiologi_order)
				{								
					foreach($v as $y => $z)
					{														
						$sqs = "select sum(jumlah)
                        from stok_gudang_kecil
                        where kode_gk=16 and jumlah > 0  and kode_brg='".$y."' 
                        and stok_gudang_kecil.isold='f' 
                        and date(exp_date) > date(now())";			   			
						$tot = $base->dbGetOne($sqs);
						
						// CHECKING STOCK IF STOCK < REQUEST 
						//if($tot < $this->P['jumlah'][$k][$y]) {  
							
							//$base->db->RollBackTrans();
							//$base->kcfg['soft_error'] = false;        
							//die('<script language="javascript">
							//		window.alert(\''.$base->getLang('Jumlah Stok Kurang').'\');
							//	window.location.replace(\'?mod=radiologi_list_order_edit&regpid='.$regpid.'&romid='.$romid.'&action=edit&'.MYSID.'\');
							/*</script>');*/
							
						//}
						// end : check jumlah stok						
						
						// ============================================= //
						$sqc = "select id_stok, kode_brg, jumlah
                        from stok_gudang_kecil 
                        where kode_gk=16 and jumlah > 0  and kode_brg='".$y."' 
                        and stok_gudang_kecil.isold='f' 
                        and date(exp_date) > date(now())
                        order by id_stok limit 1";
						$rc = $base->dbQuery($sqc);
						while(!$rc->EOF)
                        {								
							$rec2['llrid']     = $base->dbGetOne("select nextval('log_lab_rad_llrid_seq')");		          		
							$rec2['rsid'] 	   = $k;
							$rec2['create_id'] = $_SESSION['userdata']->pid;
							$rec2['kode_gk']   = 16;
							$rec2['kode_brg']  = $rc->fields['kode_brg'];
							$rec2['id_stok']   = $rc->fields['id_stok'];
							$rec2['romid'] 	   = @intval($this->P['romid']);							
							$selisih  	       = $rc->fields['jumlah'] - $this->P['jumlah'][$k][$y];
							
							if($selisih < 0)
                            {	
								if (!$ok) break;															
								$rec2['log_jumlah'] = $rc->fields['jumlah'];
								$sq2  = "select * from log_lab_rad where 1=2";
								$r2   = $base->dbQuery($sq2);
								$sqli = $base->db->getInsertSql($r2, $rec2);
								$ok   = $base->dbQuery($sqli);
								//echo"ADDING...";									
								$b    = abs($selisih);
								$rec['jumlah'] = 0;
								//echo"UPDATING...";
								$sqi  = "select * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri   = $base->dbQuery($sqi);
								if (!$ok) break;
								$sqli = $base->db->getUpdateSql($ri, $rec);
								$ok   = $base->dbQuery($sqli);
							} 
                            else 
                            {			
								if (!$ok) break;													
								$rec2['log_jumlah'] = $this->P['jumlah'][$k][$y];
								$sq2  = "select * from log_lab_rad where 1=2";
								$r2   = $base->dbQuery($sq2);
								$sqli = $base->db->getInsertSql($r2, $rec2);
								$ok   = $base->dbQuery($sqli);
								//if($rec2['log_jumlah']!=0) {
									//echo"ADDING...";
									#$base->dbQuery($sqli[]);
								//}
								$rec['jumlah'] = $selisih;
								//echo"UPDATING...";
								$sqi  = "SELECT * from stok_gudang_kecil where id_stok=".$rc->fields['id_stok'];
								$ri   = $base->dbQuery($sqi);					
								if (!$ok) break;
								$sqli = $base->db->getUpdateSql($ri, $rec);
								$ok   = $base->dbQuery($sqli);
								$b    = 0;
							} // endif ($selisih < 0)
							$rc->moveNext();
						}
						// ============================================= //
					}					
				}
			}
		} // endif ($this->P['jumlah']!='')
		//else{
			//die("<script language='javascript'>alert('Data Medicine and Medical tool belum diceklist atau belum ada, mohon dicek terlebih dahulu');window.location.replace('?mod=radiologi_list_order_edit&romid=$romid&regpid=$regpid&rsid=$rsid&action=edit".MYSID."');
			/*</script>");*/
		//}				
		if ($ok)
		{
			$base->kcfg['soft_error'] = false;
			//$base->db->commitTrans();
		}
		else
		{
			$base->kcfg['soft_error'] = false;
			$base->db->rollbackTrans();
			$this->sub_radiologi_list_order_edit($base);
		}
		#die();
        //FRO EXECUTE query ON $sqli[]
        //$base->kcfg['soft_error'] = true;
        //$base->db->beginTrans();		      
        //foreach($sqli as $k => $v)
        //{
        //	if($v!='')$ok = $base->dbQuery($v);
        //	if(!$ok) break;
        //}
        
        //if (!$ok) {	  	
        //$base->db->rollbackTrans();			
        //$this->sub_laboratorium_list_order_edit($base);
        //} else {
        //$base->db->commitTrans();
        //}
        //$base->kcfg['soft_error'] = false;
        #die();
        //RE-ARRANGE result_note
        foreach($this->P['result_note'] as $k => $v)
        {
			//buat htmlbox erik
            $tmp[] = str_replace("\\","", $v);
        }
        $this->P['result_note'] = $tmp;
		if($regpid)
		{
			$ubah_cito = $this->get_var('ubah_cito');
			$new_cito  = $this->get_var('new_cito');
			if (($new_cito != '') && ($ubah_cito == 'yes'))
			{
				//cek apakah bill is closed ...
				for($i=0;$i<$jml_row;$i++)
				{
					$roid = @intval($this->P['roid'][$i]);
					$sql  = "SELECT bpid FROM bill_patient_row WHERE bphid=5 AND bill_id=$roid AND regpid=$regpid";
					$cek_bpid = $base->dbGetOne($sql);
					if ($cek_bpid != '')
					{
      		            $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit STATUS CITO tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
                        return;
					}
				}
				//update mst
				$sql = "UPDATE radiologi_order_mst SET is_cito='$new_cito' WHERE romid=$romid";
				$ok = $base->dbquery($sql);
			}
			$record_det['modify_id'] = $_SESSION['userdata']->pid;				
			$record_det['modify_time'] = date("Y-m-d H:i:s");
			for($i=0;$i<$jml_row;$i++)
			{
				//die($this->P['result_note'][0]);
				//if ($this->P['result_note'][$i])
				//{
				$roid = $this->P['roid'][$i];
				//$tgl_selesai = $this->P['y'][$i].'-'.$this->P['m'][$i].'-'.$this->P['d'][$i].' '.date("H:i:s");
				$tgl_selesai = $this->P['tgl1'][$i].' '.date("H:i:s");
				$record_det['tgl_selesai'] = $tgl_selesai;
				
				$record_det['diagnosa'] = $this->P['result_note'][$i];
				$record_det['tester_id'] = $doctor_id;
				$record_det['jml_film'] = $this->P['jml_film'][$i];
				$sql = "SELECT * FROM radiologi_order WHERE roid='$roid'";
				$rs_radiologi = $base->db->Execute($sql);
				//die($sql);
				$sql_edit = $base->db->GetUpdateSQL($rs_radiologi,$record_det);
				//die($sql_edit);
				if ($sql_edit != '')
    			{
					$rs = $base->dbQuery($sql_edit);
					if(!$rs)
					{
						$this->page_msg = $base->getLang('Ada Kesalahan insert data result !') . $base->db->errormsg();
						$this->sub_radiologi_search_order_edit($base);
					}
    			}
				//}
			}
        }
		if($base->db->debug) {
			$base->db->rollbackTrans();
			die('TEST :)');
		}
		
		if ($rs)
		{
			$base->kcfg['soft_error'] = false;
			$base->db->commitTrans();
		}
		else
		{
			$base->db->rollbackTrans();
		}
		
		//$base->db->RollBackTrans();
		#$base->kcfg['soft_error'] = false;			
		//die();
		//return $this->sub_laboratorium_list_order($base,$locid2);
		//return $this->sub_radiologi_list_order($base);
		die("<script language='javascript'>window.location.replace('?mod=radiologi_search_order&cmd=radiologi_search_order&romid=".$romid."&".MYSID."');</script>");
    }/*}}}*/
	
	function sub_cek_radiologi_result_satu($base)/*{{{*/
	{
		$romid=$this->get_var('romid');
		$user_2=$_SESSION['userdata']->pid;
		$romid=$this->get_var('romid');
			
		$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2'";
	  	$hasil_2=$base->dbGetOne($sequel);	
	
		if($hasil_2=='')
		{
			$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
			$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
			$rec['romid'] = $romid;
			$rec['create_id'] = $user_2;
				
			$sql = "SELECT * FROM rad_print_history WHERE 1=2";
			$rd  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rd,$rec);
			$base->dbQuery($sqli);
		
			die('<script language="javascript">
					window.location.replace(\'?mod=radiologi_result&romid='.$this->get_var('romid').'&print=yes&'.MYSID.'\');
					window.close();
				</script>');
			
			
		}
		else
		{
			die('<script language="javascript">
					window.opener.location.reload(\'?mod=cek_radiologi_result&romid='.$romid.MYSID.'\');
					window.close();
				</script>');	
			
		}
	
	
	}/*}}}*/
	
	function sub_cek_halaman($base)/*{{{*/ // SABTU
	{
		$romid=$this->get_var('romid');
		$user_2=$_SESSION['userdata']->pid;
	
		$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2'";
	  	$hasil_2=$base->dbGetOne($sequel);	
		
		if($hasil_2!='')
			$this->sub_radiologi_result($base);
		else
		{
			/*
			$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
			$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
			$rec['romid'] = $this->get_var('romid');
			$rec['create_id'] = $user_2;
					
			$sql = "SELECT * FROM rad_print_history WHERE 1=2";
			$rd  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rd,$rec);
			
			$base->dbQuery($sqli);
	 		*/
			$this->sub_radiologi_result_hal_satu($base);
		}	

	}/*}}}*/
	
	function sub_radiologi_result_hal_satu($base)/*{{{*/
    {
	  $maxrow = 24;
	  $rowheader = 15;
	  $tpl = $base->_get_tpl('radiologi_result.html');
	  $tpl->defineDynamicBlock('row');
	  $this->info_rs($base, $tpl);
	  $user_2=$_SESSION['userdata']->pid;
	  $print=$this->get_var('print');
	  
	  $base->kcfg['debug_level'] = 2;
      $d = new DateParse;
      $regpid = $this->get_var('regpid');
      $romid = $this->get_var('romid');
	  $rgrid = $this->get_var('rgrid');
	  
	  $sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2'";
	  $hasil_2=$base->dbGetOne($sequel);	
	  if($hasil_2=='')
	  {
	  	 $rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
		 $rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
		 $rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
			$rec['romid'] = $this->get_var('romid');
			$rec['create_id'] = $user_2;
					
			$sql = "SELECT * FROM rad_print_history WHERE 1=2";
			$rd  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rd,$rec);
			
			$base->dbQuery($sqli);
	 
		 
		 $tpl->assign('PRINT_2','printPage();');
	  	 $tpl->assign('PRINT','');	
	  
	  }
	  else
	  {
	  	$tpl->assign('PRINT_2','');
	  	 $tpl->assign('PRINT','');	
	  
	  
	  } 
	  $tpl->assign('PRINT_2','printPage();');
	  $tpl->assign('PRINT','');	 
	 
	  	// SABTU	
	  
	  
	  $tpl->assign(array(
	  	'VROMID' => $romid,
		'SID'	 => MYSID,
		));
	  
	  
      $sql_header = "SELECT AGE(d.date_birth) as umurp,
	  				(SELECT AGE(c.lahir_bebas) ) as umur_bebas,
	  									d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,
										c.nama_bebas,c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,
										c.referrer_internal_dr,referrer_name,c.current_dept_nr 
							,(CASE WHEN c.referrer_internal_dr<>0 AND c.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(c.referrer_internal_dr))
							 WHEN c.referrer_name IS NOT NULL THEN
								  c.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim
							 , get_doctor_name(a.perujuk_id) AS dokter_peminta
										FROM radiologi_order_mst a,regpatient c,person d 
										WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
										#echo $sql_header;
		
      $rs = $base->dbquery($sql_header);
      $dr_peminta = $rs->fields['dokter_peminta'];
      if($rs->fields['is_inpatient']=='t')
      {
        #$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "rad") ||($rs_d->fields['dept_code'] == "odc")|| ($rs_d->fields['dept_code'] == "lab")|| ($rs_d->fields['dept_code'] == "mcu"))
				{
					
					$ruang = ""; 
				}
				else
				{
					#$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
					$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
				}
      }
	  $vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'] ;
      if ($rs->fields['pid']==0)
	  {$umur = $rs->fields['umur_bebas'];} 
	  else
	  {$umur = $rs->fields['umurp'];} 
	$pos  = strpos($umur,'years');
	$umur = substr_replace($umur,' tahun', $pos);
	
	// -- PAY STATUS --
	$sql = "SELECT a.is_closed
			FROM   bill_patient a, bill_patient_row b, radiologi_order c, radiologi_order_mst d
			WHERE  b.bpid=a.bpid
				   AND b.regpid=".$rs->fields['regpid']."
				   AND b.bill_id=c.roid
				   AND c.romid=d.romid
				   --AND bphid=4
				   AND d.romid=".$romid."
			LIMIT 1";
  $is_closed = $base->dbGetOne($sql);
  //print('<pre>');
  //print($sql);
  //print('</pre>');
	if($is_closed=='t')
		$pay_stat = "SB";
	else
		$pay_stat = "BB";
	
	
	  $tpl->assign(array(
              'VPID'      =>$rs->fields['pid'],
              'VREGPID'     =>$rs->fields['regpid'],
              'DOKTER_PEMINTA'     =>$dr_peminta,
              'RUANG'     =>$ruang,
              'DOCTOR_RAD'     =>$this->_get_doctor_name($base,$rs->fields['tester_id']),
              'VNO_PID'     =>$this->get_medical_record_id($rs->fields['pid']),
              'VNO_REGPID'  =>$this->get_admit_id($rs->fields['regpid']),
              'V_ROMID'     =>$this->get_admit_id($rs->fields['romid']),	
              'SEX'         =>$base->getLang($this->get_sex($rs->fields['sex'])),
              //'UMUR'    =>(@intval($rs->fields['pid'])==0)? $rs->fields['umur_bebas'] : $rs->fields['umurp'],
              'UMUR' =>$umur,
			  'VNO_ROMID'   =>$rs->fields['romid'],
              'VNO_ROID'    =>$rs->fields['roid'],
              'NAMA_PASIEN' =>$vnama,
              'REF_NOTES'=>$rs->fields['diag_klinik'],
              'TGL'=>$d->dbtstamp2string($rs->fields['tgl_order']),
			  'PAY_STAT'	=> $pay_stat,
              )); 
      
      // Cari Jenis pemeriksaan radiologi	  
      $sql_rad	= "	select b.jenis_periksa,a.diagnosa FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                	WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
	  $sql_rad .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $sql_rad .= "	ORDER BY a.rsid desc";
      #die($sql_rad);
      $rs_rad = $base->dbquery($sql_rad);
	  
	  $sqj = "select count(b.jenis_periksa) FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
              WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
	  $sqj .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $jum = $base->dbGetOne($sqj);     
	  $tpl->assign('MAX', $jum);
	  
      // jika tidak ada maka kosong
      if($rs_rad->EOF) {
        $tpl->assign('row','');
      }
        
      $jns ="";
      $jns_lkp ="";
	  $no = 1;
	  $count = 0;
      while (!$rs_rad->EOF)
      {
		  	$jns .= $rs_rad->fields['jenis_periksa']."<br>";
			$diagnose = nl2br(str_replace("  ","&nbsp;&nbsp;",$rs_rad->fields['diagnosa']));
			$jml_br = substr_count($diagnose,"<br />");
			$count += ($jml_br + 1);
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> ($jum<=1)?'':$no.'.',
				'ID'		=> $no,	
				'VTEST'		=> $rs_rad->fields['jenis_periksa'],
				'VDIAGNOSE'	=> $diagnose,
				//'VPBREAK'	=> ($count >= $maxrow)? '<br class="pbreak">' . str_repeat("<br>", $rowheader) :'',
				'VPBREAK'	=> '',
			));
						
			$tpl->parseConcatDynamic('row');
			$rs_rad->moveNext();
			$no++;
			
			if($count >= $maxrow)
				$count = 0;
			else
				$count++;
			#echo $count."<br>";
				
      }	  
	  	// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('rgrid',$rgrid,true,false,0,'class="textbox"');			 
	  $firm_name = $this->get_firm_name_by_reg($base,$rs->fields['regpid']);
	  if($firm_name!='')
	  {
	  	$penjamin = 'Penjamin :';
		  $vpenjamin = $firm_name;
	  }
	  
	  
      $tpl->assign(array(
      'JNS_PERIKSA'  => $jns,
		  'VGROUP'	=> $cb_rgrid,
		  'VNOW'	=> $d->isodate2string(date("Y-m-d")),
		  'PENJAMIN'	=> $penjamin,
		  'VPENJAMIN'	=> ($vpenjamin!='')?$vpenjamin:'-',
		  'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
          ));
	
  	
      $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_cek_radiologi_result($base)/*{{{*/
	{
//  if ($_SESSION['userdata']->pid == 1) $base->db->debug=true;
		$romid=$this->get_var('romid', '', 'txt');
		$user_2=$_SESSION['userdata']->pid;
		$roid=$this->get_var('roid','', 'int');
		$language = $this->get_var('language', '', 'txt');
	  	$nofoto = $this->get_var('nofoto', '', 'int');		
		$print = $this->get_var('print', '', 'txt');

		$view_gambar = $this->get_var('view_gambar', '', 'txt');
		$baseurl_pacs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'base_url_pacs'");
		$servername_pacs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'server_name_pacs'");

		if ($view_gambar == 'yes') {

			 $sql_pasien = "
				SELECT reg.pid
				FROM radiologi_order_mst rm
				JOIN regpatient reg ON (rm.regpid = reg.regpid)
				WHERE rm.romid = {$romid}
				LIMIT 1
			";
			$mrn = $base->dbGetOne($sql_pasien);

			 if (!empty($mrn)) {
				$no_order = $romid;

				// Ambil waktu selesai dari PACS Sentra
				//$waktu_selesai_pacs = $this->getWaktuSelesai($mrn, $no_order);
				$waktu_selesai_pacs = '';

				// Update hanya jika masih NULL
				if (!empty($waktu_selesai_pacs)) {
					$sql_update = "
						UPDATE radiologi_order_mst
						SET waktu_selesai_pacs = '$waktu_selesai_pacs'
						WHERE romid = {$romid}
						AND waktu_selesai_pacs IS NULL
					";
					$base->dbQuery($sql_update);
				}
			}
				

			// Mengeksekusi cURL untuk mendapatkan URL gambar dari PACS
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_PORT => "3101",
				CURLOPT_URL => "http://localhost:3101/get-image-id?id=" . $romid,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_CUSTOMREQUEST => "GET",
				CURLOPT_POSTFIELDS => "",
				CURLOPT_HTTPHEADER => [
					"Content-Type: application/json"
				],
			]);
	
			$response = curl_exec($curl);
			$err = curl_error($curl);
			
			curl_close($curl);
	
			if ($err) {
				die("cURL Error #:" . $err);
			} else {
				$data = json_decode($response, true); // decode JSON ke array PHP
		
				if (!empty($data) && isset($data[0])) {
					$patientID = $data[0]['patient_id'];
					$studyUID = $data[0]['study_iuid'];
					$seriesUID = $data[0]['series_iuid'];
					$serverName = $servername_pacs;

					$oviyamUrl = "$baseurl_pacs?patientID=$patientID&studyUID=$studyUID&seriesUID=$seriesUID&serverName=$serverName";
						header("Location: " . $oviyamUrl);
					exit();
				} else {
					die("Data tidak valid atau kosong.");
				}
			}
		}

		if($print=='yes') 
		{			
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) 
			{
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=cek_radiologi_result&romid='.$this->get_var('romid').'&'.MYSID.'\');
				</script>');
			} 
			else 
			{
				$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
				$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
				$rec['romid'] = $this->get_var('romid');
				$rec['created_id'] = $user_2;
				$rec['roid']=$roid;
				
				$sql = "SELECT * FROM rad_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
								
				if($nofoto){
          $ok = $base->dbQuery("UPDATE radiologi_order_mst SET no_foto = '".$nofoto."' WHERE romid = ".$this->get_var('romid'));
        }

	//		die('tes1');
				die('<script language="javascript">
					window.opener.location.replace(\'?mod=radiologi_result&roid='.$this->get_var('roid').'&romid='.$this->get_var('romid').'&language='.$this->get_var('language').'&print=yes&'.MYSID.'\');
					window.close();
				</script>');
			}
		} 
		else 
		{	
			if($roid=='')
				$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2' AND A.roid IS NULL";
	  		else
				$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2' AND A.roid='$roid'";
			
			$hasil_2=$base->dbGetOne($sequel);	
			if($hasil_2=='')
			{
				$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
				$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
				$rec['romid'] = $this->get_var('romid');
				$rec['created_id'] = $user_2;
				$rec['roid']=$roid;
				
				$sql = "SELECT * FROM rad_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);	
			
				if($nofoto){
					$ok = $base->dbQuery("UPDATE radiologi_order_mst SET no_foto = '".$nofoto."' WHERE romid = ".$this->get_var('romid'));
				}
//				die('tes2');
				die('<script language="javascript">
					window.opener.location.replace(\'?mod=radiologi_result&roid='.$this->get_var('roid').'&romid='.$this->get_var('romid').'&language='.$this->get_var('language').'&print=yes&'.MYSID.'\');
					window.close();
				</script>');
				
			}
			else
			{
				$tpl = $base->_get_tpl('radiologi_list_order_search_detail_print.html');
				  			
	  			$tpl->assign('PRINT','');
			
				$dp = new dateparse;
				$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			
				$tpl->assign(array(
					'HEADER'	=>	$base->getLang('Konfirmasi'),
					'TGL'		=>	$base->getLang('Tanggal'),
					'PETUGAS'	=>	$base->getLang('Petugas'),
					'PASSWORD'	=>	$base->getLang('Password'),
					'SUBMIT'	=>	$base->getLang('Submit'),
					'TUTUP'		=>	$base->getLang('Tutup'),
					'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
					'VPETUGAS'	=>	$name_real,
					'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
					'romid'		=>	$this->get_var('romid'),
					'roid'		=>  $this->get_var('roid'),
					'nofoto'    =>  $this->get_var('nofoto'),
				));
			
				$this->tpl = $tpl;
			}
			
		}
		
			
	}/*}}}*/

	// function sub_radiologi_ifram
	function sub_radiologi_result ($base) /*{{{*/
    {
    //	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	$thisFileName = substr(strtolower(basename($_SERVER['PHP_SELF'])),0,strlen(basename($_SERVER['PHP_SELF']))-4);
			$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
			if($thisFileName != "print") {
				header('location: '.str_replace('index.php','print.php', $current_url));
			}
    	$lang_sess = $_SESSION['language'];
		$language = $this->get_var('language', $lang_sess);
		$romid = $this->get_var('romid');
      	$cek_echo = $base->dbGetone("SELECT rsid FROM radiologi_order WHERE romid = ".$romid);
      	$rsid_echo = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'rsid_echo'");

        $arr_rsid_echo = explode(',', $rsid_echo);


        if (in_array($cek_echo, $arr_rsid_echo)){
        	$tpl = $this->_get_tpl('radiologi_result_echo.html', $language);
        }
        else{
        	$tpl = $this->_get_tpl('radiologi_result_new.html', $language);
        }
	//  	$tpl = $this->_get_tpl('radiologi_result_new.html', $language);

     $user_2 = $_SESSION['userdata']->pid == '' ? '-420' : $_SESSION['userdata']->pid;

    // PDF FOR MOBILE
    $from = $this->get_var('from');
    // PDF FOR MOBILE

	  	$tpl->defineDynamicBlock('row');
		$this->info_rs($base, $tpl);
		//$this->_infors($base, $tpl);

	  	$base->kcfg['debug_level'] = 2;
      	$d = new DateParse;
      	$regpid = $this->get_var('regpid');
      	$romid = $this->get_var('romid');
	  	$rgrid = $this->get_var('rgrid');
	  	// $roid = $this->get_var('roid', $base->dbGetOne("SELECT MIN(roid) FROM radiologi_order WHERE romid = {$romid}"));
	  	$roid = $this->get_var('roid', 0);
	  	$maxrow = 24;
	  	$rowheader = 15;
	  	$print = $this->get_var('print', 'no');
	  	

	  	if ($print == 'yes')
	  		$tpl->assign('PRINT', 'printPage()');
	  	else
	  		$tpl->assign('PRINT', '');

	  	$name_rs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ar_company_rek'");
	  	$tpl->assign('NAME_RS', $name_rs);

		$name_sql = "SELECT A.name_real FROM person A WHERE A.pid = ".$user_2;
	  	$nama_usr = $base->dbGetOne($name_sql);

	  	if ($roid == '')
	  		$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid IS NULL";
	  	else
	  		$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid='$roid'";

	  	$rq = $base->dbQuery($sq_print);

	  	$copy_2 = $rq->fields['jml'];
	  	$copy_2 += 1;

	  	if ($print == 'yes')
	  	{
	  		$copy_2 -= 1;
	  		$ket = $this->getLang('Print copy ke', $language).'-' . $copy_2 . ' '.$this->getLang('By', $language).' : ' . $nama_usr;
	  	}
	  	else
	  		$ket = $this->getLang('Print copy ke', $language).'-' . $copy_2 . ' '.$this->getLang('By', $language).' : ' . $nama_usr;

      	$sql_header = "SELECT emp.sip, AGE(d.date_birth) AS umurp, AGE(c.lahir_bebas) as umur_bebas, d.pid, c.regpid, a.romid,
      						d.name_real, d.name_marga, a.tgl_order, c.doctor_id AS doctor_rain, a.tgl_selesai,
      						a.diag_klinik, d.addr_str, d.addr_city, c.current_dept_nr, c.req_hcid, c.nama_bebas,
      						c.is_inpatient, c.current_bed_nr, a.tester_id, c.referrer_dr, c.referrer_internal_dr,
      						c.referrer_name, c.current_dept_nr,
      						(CASE WHEN c.referrer_internal_dr <> 0 AND c.referrer_internal_dr IS NOT NULL THEN
      							(SELECT get_doctor_name(c.referrer_internal_dr))
      						WHEN c.referrer_name IS NOT NULL THEN
      							c.referrer_name
      						ELSE
								'--'
							END) AS dokter_pengirim, get_doctor_name(a.perujuk_id) AS dokter_peminta, a.no_scan,
							-- (CASE WHEN c.pid = 0 THEN
							-- 	(CASE WHEN c.sex_bebas = 'm' THEN 'L' ELSE 'P' END)
							-- ELSE
							-- 	(CASE WHEN d.sex = 'm' THEN 'L' ELSE 'P' END)
							-- END) AS sex,
							(CASE WHEN LOWER(CASE WHEN c.pid = 0 THEN c.sex_bebas ELSE d.sex END) = 'm' THEN
								(CASE WHEN '$language' = 'en' THEN 'M' ELSE 'L' END)
							ELSE
								(CASE WHEN '$language' = 'en' THEN 'F' ELSE 'P' END)
							END) AS sex,
							(CASE WHEN c.pid = 0 THEN c.lahir_bebas ELSE d.date_birth END) AS tgl_lahir,
							(CASE WHEN c.is_inpatient = 't' THEN
								'RI'
							WHEN c.pid = 0 THEN
								'PASIEN LUAR'
							WHEN c.current_dept_nr = 18 THEN
								'IGD'
							WHEN c.current_dept_nr = 27 THEN
								'MCU'
							ELSE
								'RJ'
							END) AS jenis_kunjungan,
							(CASE WHEN c.is_inpatient = 't' THEN
								COALESCE(e.class_name, '') || ' - ' || COALESCE(e.room_prefix, '') || ' ' || COALESCE(e.room_nr, '') || ' - ' || COALESCE(e.bed_prefix, '')
							ELSE
								get_department_name(c.current_dept_nr)
							END) AS poliklinik,a.hasil,a.tipe_echo,a.no_foto,
							TO_CHAR(a.tgl_order, 'DD-MM-YYYY HH24:MI:SS') AS tgl_transaksi
							,TO_CHAR(a.tgl_konfirm, 'DD-MM-YYYY HH24:MI:SS') AS tgl_kedatangan
							, (CASE WHEN doc.pdf_location_final IS NOT NULL THEN TO_CHAR(doc.latest_upload_time, 'DD-MM-YYYY HH24:MI:SS') ELSE NULL END) AS tgl_esign
							, a.source
						FROM radiologi_order_mst a
						--, regpatient c
						--LEFT JOIN vhotel_allbed e ON c.current_bed_nr = e.hbid, person d,emp
						--LEFT JOIN esign_document doc ON 
						JOIN regpatient c ON c.regpid = a.regpid
						LEFT JOIN person d ON d.pid = c.pid
						LEFT JOIN emp ON emp.pid = a.tester_id
						LEFT JOIN vhotel_allbed e ON c.current_bed_nr = e.hbid
						LEFT JOIN esign_document doc ON a.romid = doc.reff_id AND doc.source = 'radiologi'
						WHERE 
						--c.regpid = a.regpid AND d.pid = c.pid AND emp.pid = a.tester_id AND 
						a.romid = ".$romid;
		$rs = $base->dbQuery($sql_header);

		$hasil_echo = unserialize($rs->fields['hasil']);

      	$dr_peminta = $rs->fields['dokter_peminta'] ? $rs->fields['dokter_peminta'] : $rs->fields['referrer_name'];
      	if ($rs->fields['is_inpatient'] == 't')
      		$ruang = $base->dbGetOne("SELECT d.room_prefix || ' ' || d.room_nr FROM hotel_room d, hotel_bed e WHERE d.hrid = e.hrid AND e.hbid = ".$rs->fields['current_bed_nr']);
      	else
      	{
      		$dept_nr = $rs->fields['current_dept_nr'];
      		$sql_d = "SELECT dept_code FROM department WHERE did = '$dept_nr'";
      		$rs_d = $base->dbQuery($sql_d);

      		if ($rs_d->fields['dept_code'] == "rad" || $rs_d->fields['dept_code'] == "odc" || $rs_d->fields['dept_code'] == "lab" || $rs_d->fields['dept_code'] == "mcu")
      			$ruang = "";
      		else
      			$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did = '$dept_nr'");
      	}

	  	if ($rs->fields['pid']==0)
	  	{
	  		$vnama = $rs->fields['nama_bebas'];
	  		$umur = $rs->fields['umur_bebas'];
	  	}
	  	else
	  	{
	  		$vnama = ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'];
	  		$umur = $rs->fields['umurp'];
	  	}

		$pos  = strpos($umur, 'years');
		$umur = substr_replace($umur,' tahun', $pos);
		if ($language == 'en') $umur = substr_replace($umur,' years', $pos);

		// -- PAY STATUS --
		$sql = "SELECT a.is_closed
				FROM bill_patient a, bill_patient_row b, radiologi_order c, radiologi_order_mst d
				WHERE  b.bpid = a.bpid
					AND b.regpid = ".$rs->fields['regpid']."
					AND b.bill_id = c.roid
					AND c.romid = d.romid
					--AND bphid = 4
					AND d.romid = $romid LIMIT 1";
		$is_closed = $base->dbGetOne($sql);

		if ($is_closed == 't') $pay_stat = "SB";
		else $pay_stat = "BB";

		// ================== BEGIN CEK POLI =================== //
		$id_poli = $rs->fields['current_dept_nr'];
		if ($id_poli == '16')
			$nm_poli = $this->getlang('Radiologi', $language);
		else
			$nm_poli = $base->dbGetOne("SELECT A.name_short FROM department A WHERE A.did = ".$id_poli);
		// ================== END CEK POLI ===================== //

		// ================== BEGIN CEK HOTEL CLASS ================//
		$id_hcid = $rs->fields['req_hcid'];
		if ($id_hcid == NULL || $id_hcid == 0)
			$nm_hotel = '';
		else
			$nm_hotel =  ' / ' . $base->dbGetOne("SELECT A.class_name FROM hotel_class A WHERE A.hcid = ".$id_hcid);
		// ================= END CEK HOTEL CLASS =================== //

	  	$addSQL = "";
	  	if ($roid)
	  		$addSQL .= 'AND a.roid = '.$roid;

      	// Cari Jenis pemeriksaan radiologi
				#tid=111530, tabah field , a.is_kritis

		if ($rs->fields['source'] == 'tindakan') {

			$sql_rad = "SELECT r.notes AS jenis_periksa, r.diag_klinik AS diagnosa, '' AS no_scan,
      					'' AS roid, pt.regpid, '' AS is_kritis
      				FROM patient_tindakan pt
					LEFT JOIN radiologi_order_mst r ON pt.ptid = r.no_photo AND r.source = 'tindakan'
      				WHERE r.romid = $romid";
		} else if ($rs->fields['source'] == 'cathlab') {
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
			// Cathlab: tidak punya baris detail radiologi_order, jenis pemeriksaan
			// diisi dari tindakan-tindakan yang diorder di or_order_rencana_tdk/or_tindakan
			/* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START */
			// field Pemeriksaan diambil dari Tindakan Operasi yang Dilakukan (realisasi, or_order_tdk), bukan dari rencana
			$sql_rad = "SELECT ot.tdkname AS jenis_periksa, r.diag_klinik AS diagnosa, '' AS no_scan,
      					'' AS roid, r.regpid, 'f' AS is_kritis
      				FROM radiologi_order_mst r
      				INNER JOIN or_order_tdk oot ON oot.ooid = r.no_photo
      				INNER JOIN or_tindakan ot ON ot.otdkid = oot.otdkid
      				WHERE r.romid = $romid
      				ORDER BY oot.ootid";
			/* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END */
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		} else {
      		$sql_rad = "SELECT (d.rad_group_name || ' - ' || b.jenis_periksa) AS jenis_periksa, a.diagnosa, a.no_scan,
      					a.roid, a.regpid, a.is_kritis
      				FROM radiologi_order a, radiologi_setup b, radiologi_order_mst c, radiologi_group d
      				WHERE a.rsid = b.rsid AND a.romid = c.romid AND c.romid = $romid AND d.rgrid = b.rgrid $addSQL
      				ORDER BY a.rsid DESC";
		}
      	$rs_rad = $base->dbQuery($sql_rad);

      	$addSQL2 = "";
	  	if ($rgrid)
	  		$addSQL2 .= 'AND b.rgrid = '.$rgrid;

	  	/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
	  	if ($rs->fields['source'] == 'cathlab')
	  	{
	  		/* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START */
	  		// jumlah mengikuti sumber field Pemeriksaan (realisasi, or_order_tdk) supaya penomoran sinkron
	  		$sqj = "SELECT COUNT(*)
	  				FROM radiologi_order_mst r
	  				INNER JOIN or_order_tdk oot ON oot.ooid = r.no_photo
	  				WHERE r.romid = $romid";
	  		/* PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END */
	  	}
	  	else
	  	{
	  	/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
	  	$sqj = "SELECT COUNT(b.jenis_periksa)
	  			FROM radiologi_order a, radiologi_setup b, radiologi_order_mst c
	  			WHERE a.rsid = b.rsid AND a.romid = c.romid AND c.romid = $romid $addSQL2";
	  	/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
	  	}
	  	/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
	  	$jum = $base->dbGetOne($sqj);

      	// jika tidak ada maka kosong
      	if ($rs_rad->EOF)
      		$tpl->assign('row', '');

      	$jns ="";
      	$jns_lkp ="";
	  	$no = 1;
	  	$count = 0;
	  	while (!$rs_rad->EOF)
	  	{
		  	$jns .= $rs_rad->fields['jenis_periksa']."<br>";
			$diagnose = str_replace('\"', '"', $rs_rad->fields['diagnosa']);
			$jml_br = substr_count($diagnose, "<br />");
			$count += ($jml_br + 1);
			
			$flag_kritis = ($rs_rad->fields['is_kritis'] == 't') ? "(KRITIS)" : "" ; #tid=111530

			$tpl->assignDynamic('row', array(
				'ID'		=> $no,
				'VNO'		=> $jum <= 1 ? '' : $no.'.',
				'VTEST'		=> $rs_rad->fields['jenis_periksa'],
				'VFLAG_KRITIS'		=> $flag_kritis, #tid=111530
				'VDIAGNOSE'	=> str_replace('<p>&nbsp;</p>', '', nl2br("<font size=\"90px;\">".$diagnose."</font>")),
				'VPBREAK'	=> '',
				'VNO_FOTO'	=> $rs_rad->fields['no_scan'],
                'vroid'     => $rs_rad->fields['roid'],
                'vromid'    => $romid,
                'vregpid'   => $rs_rad->fields['regpid'],
                'DISIMAGES' => $print == 'yes' ? 'none' : '',
			));

			$tpl->parseConcatDynamic('row');
			$rs_rad->MoveNext();

			$no++;

			if ($count >= $maxrow) $count = 0;
			else $count++;
		}

	  	// group radiologi
		$sql = "SELECT b.jenis_periksa, a.roid
				FROM radiologi_order a, radiologi_setup b, radiologi_order_mst c
				WHERE a.rsid = b.rsid AND a.romid = c.romid AND c.romid = $romid";
		$rsg = $base->dbQuery($sql);
		$cb_rgrid = $rsg->getmenu2('roid', $roid, true, false, 0, 'class="textbox"');

		$firm_name = $this->get_firm_name_by_reg($base, $rs->fields['regpid']);
		if ($firm_name != '')
		{
			$penjamin = $this->getlang('Penjamin', $language).' : ';
			$vpenjamin = $firm_name;
		}

				$rs_rad->moveFirst();
				if (!empty($roid)) $class_name = $base->dbGetOne("SELECT b.class_name 
					FROM bill_patient_row a, hotel_class b 
					WHERE a.hcid = b.hcid AND a.bphid = 5 AND a.bill_id = {$roid}");


		//Untuk get waktu selesai PACS
		$mrn = $rs->fields['pid'];
		$no_order = $this->get_admit_key($rs->fields['romid']);
		$id_cabang = 4;

		//	$waktu_selesai_api = $this->getWaktuSelesai($mrn, $no_order, $id_cabang);
		$waktu_selesai_api = '';


      	$tpl->assign(array(
					'VTEST'	=> $rs_rad->fields['jenis_periksa'],

      		'DISPNONMOBILE' => $from == 'mobile' ? 'none' : '',
					'DISPMERGE'	=> $this->get_var('is_merge') == 't' ? 'none' : '',
      		'DISPMOBILE' => $from == 'mobile' ? '' : 'none',
      		'No.Rekam_Medis'	=> $this->getlang('NO. REKAM MEDIS', $language),
      		'No_RM'				=> $this->getlang('RM', $language),
			'Nama'				=> $this->getlang('Nama', $language),
			'Tanggal'			=> $this->getlang('Tanggal', $language),
			'Jam'				=> $this->getlang('Jam', $language),
			'No.Order'			=> $this->getlang('No. Order', $language),
			'Usia'				=> $this->getlang('Umur', $language),
			'Poly / Ward'		=> $rs->fields['is_inpatient'] == 't' ? $this->getlang('Kelas', $language) : $this->getlang('Poliklinik', $language),
			'Alamat'			=> $this->getlang('Alamat', $language),
			'Penjamin'			=> $this->getlang('Penjamin', $language),
			'Masuk'				=> $this->getlang('Masuk', $language),
			'Keluar'			=> $this->getlang('Keluar', $language),
			'Dokter_Perujuk'	=> $this->getlang('Dokter Pengirim', $language),
			'No Photo' 			=> $this->getlang('No Photo', $language),
			'Tgl. Pemeriksaan'	=> $this->getlang('Tgl. Pemeriksaan', $language),
			'Tgl. Pemeriksa'	=> $this->getlang('Tgl. Periksa', $language),
			'JENIS_KELAMIN'		=> $this->getlang('Jenis Kelamin', $language),
			'TIPE'				=> $this->getlang('Tipe', $language),
			'VROMID' 			=> $romid,
			'ROMID' 			=> $rs->fields['romid'],
			'VROID'  			=> $roid,
			'printed_3'			=> $ket,
			'VPID'      		=> $rs->fields['pid'],
			'VREGPID'     		=> $rs->fields['regpid'],
			'DOKTER_PEMINTA'	=> $dr_peminta,
			'RUANG'     		=> $ruang,
			'DOCTOR_RAD'     	=> $this->_get_doctor_name($base, $rs->fields['tester_id']),
			'DOCTOR_SIP'     	=> $rs->fields['sip'],
			'VNO_PID'     		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNO_REGPID'  		=> $this->get_admit_id($rs->fields['regpid']),
			'V_ROMID'     		=> $this->get_admit_key($rs->fields['romid']),
			'SEX'         		=> $rs->fields['sex'],
			'JAM'				=> date('H:i:s'),
			'VALAMAT'			=> $rs->fields['addr_str'] . ' - ' . $rs->fields['addr_city'],
			'VTGL_LHR'			=> $language == 'en' ? date('d-m-Y', strtotime($rs->fields['tgl_lahir'])) : date('d-m-Y', strtotime($rs->fields['tgl_lahir'])),
			'VTGL_IN'			=> substr($d->dbtstamp2stringlong($rs->fields['tgl_order']), 0, -3),
			'VTGL_OUT'			=> substr($d->dbtstamp2stringlong($rs->fields['tgl_selesai']), 0, -3),
			// 'VTGL_PERIKSA'		=> $language == 'en' ? $d->dbtstamp2string_short($rs->fields['tgl_order']) : $d->dbtstamp2stringlong($rs->fields['tgl_order']),
			'VTGL_PERIKSA'			=> date('d-m-Y', strtotime($rs->fields['tgl_konfirm'])),
			'VPOLY'				=> $rs->fields['poliklinik'],
			// 'VPOLY'				=> $nm_poli,
			// 'VWARD'				=> $nm_hotel,
			'UMUR' 				=> $umur,
			'VNO_ROMID'   		=> $this->get_admit_key($rs->fields['romid']),
			
			'VNO_ROID'    		=> $rs->fields['roid'],
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
			// Cathlab: narasi "Radiologi" pada judul & label ruang rawat diganti "Cathlab"
			'JUDUL_HASIL'		=> ($rs->fields['source'] == 'cathlab') ? $this->getlang('Hasil Cathlab', $language) : $this->getlang('Hasil Radiologi', $language),
			'VRUANG_RAWAT'		=> ($rs->fields['source'] == 'cathlab') ? $this->getlang('Cathlab', $language) : $this->getlang('Radiologi', $language),
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
			'NAMA_PASIEN' 		=> $vnama,
			'REF_NOTES'			=> $rs->fields['diag_klinik'],
			'TGL'				=> $d->dbtstamp2string($rs->fields['tgl_order']),
			'PAY_STAT'			=> $pay_stat,
			'Photo' 			=> $rs->fields['no_scan'],
			'VNO_FOTO'       => $rs->fields['no_foto'],
      		'MAX'				=> $jum,
      		'JNS_PERIKSA'  		=> $jns,
      		'VGROUP'			=> $cb_rgrid,
      		'VNOW'				=> $d->isodate2string(date("Y-m-d")),
      		'PENJAMIN'			=> $penjamin,
      		'VPENJAMIN'			=> $vpenjamin != '' ? $vpenjamin : '-',
      		'VNORM'				=> $this->get_medical_record_id($rs->fields['pid']),
      		'COMBO_LANG'		=> $this->_get_combo_language($base, $language),
      		'VTIPE'				=> $rs->fields['jenis_kunjungan'],
      		'DISP_OTC'			=> $rs->fields['pid'] == 0 ? 'none' : '',
		'TTD_DOKTER'   => $base->dbGetone("SELECT ttd FROM emp WHERE pid = '".$rs->fields['tester_id']."'"),
		'SID'	 			=> MYSID,
		'KETMOBILE' => 'Approved on '.$d->dbtstamp2string($rs->fields['tgl_selesai']).' at '.date('H:i:s',strtotime($rs->fields['tgl_selesai'])).' by doctor '.$this->_get_patient_name($base,$rs->fields['tester_id']),
					'VCLASS' => $class_name,
		'VWAKTU_TRANSAKSI' => $rs->fields['tgl_transaksi'],
		'VWAKTU_PEMERIKSA' => $rs->fields['tgl_kedatangan'],
		'VWAKTU_ESIGN' => $rs->fields['tgl_esign'],
		'VWAKTU_SELESAI_PACS' => $waktu_selesai_api,

			// hasil echo

		'hasil1'  => $hasil_echo['hasil1'],
			'hasil2'  => $hasil_echo['hasil2'],
			'hasil3'  => $hasil_echo['hasil3'],
			'hasil4'  => $hasil_echo['hasil4'],
			'hasil5'  => $hasil_echo['hasil5'],
			'hasil6'  => $hasil_echo['hasil6'],
			'hasil7'  => $hasil_echo['hasil7'],
			'hasil8'  => $hasil_echo['hasil8'],
			'hasil9'  => $hasil_echo['hasil9'],
			'hasil10'  => $hasil_echo['hasil10'],
			'hasil11'  => $hasil_echo['hasil11'],
			'hasil12'  => $hasil_echo['hasil12'],
			'hasil13'  => $hasil_echo['hasil13'],
			'hasil14'  => $hasil_echo['hasil14'],
			'hasil15'  => $hasil_echo['hasil15'],
			'hasil16'  => $hasil_echo['hasil16'],
			'hasil17'  => $hasil_echo['hasil17'],
			'hasil18'  => $hasil_echo['hasil18'],
			'hasil19'  => $hasil_echo['hasil19'],
			'hasil20'  => $hasil_echo['hasil20'],
			'hasil21'  => $hasil_echo['hasil21'],
			'hasil22'  => $hasil_echo['hasil22'],
			'hasil23'  => $hasil_echo['hasil23'],
			'hasil24'  => $hasil_echo['hasil24'],
			'hasil25'  => $hasil_echo['hasil25'],
			'hasil26'  => $hasil_echo['hasil26'],
			'hasil27'  => $hasil_echo['hasil27'],
			'hasil28'  => $hasil_echo['hasil28'],
			'hasil29'  => $hasil_echo['hasil29'],
			'hasil30'  => $hasil_echo['hasil30'],
			'hasil31'  => $hasil_echo['hasil31'],
			'hasil32'  => $hasil_echo['hasil32'],
			'hasil33'  => $hasil_echo['hasil33'],
			'hasil34'  => $hasil_echo['hasil34'],
			'hasil35'  => $hasil_echo['hasil35'],
			'hasil36'  => $hasil_echo['hasil36'],
			'VDATA_ESIGN' => $rsh->fields['esign_status'].'|'.$rsh->fields['tester_id'].'|'.$rsh->fields['data_signer'],
			'DISP_CHILD'     =>$rs->fields['tipe_echo']==1?'':none,
            'DISP_OLD'     =>$rs->fields['tipe_echo']==2?'':none,
			'DISP_LOGO' => ($this->get_var('mod', '', 'txt') == 'radiologi_result_noauth') ? '' : 'none',
			'HIDE_LOGO' => ($this->get_var('mod', '', 'txt') == 'radiologi_result_noauth') ? 'none' : '',
      	));

		$this->tpl = $tpl;
    } /*}}}*/

    function sub_radiologi_result_orig($base)/*{{{*/
    {
	  $maxrow = 24;
	  $rowheader = 15;
	  //$tpl = $base->_get_tpl('radiologi_result.html');
	  $print=$this->get_var('print','no');
	  
	  $user_2=$_SESSION['userdata']->pid;
	  //$base->db->debug=true;
	  
	  if($print=='yes')
	  	$tpl=$base->_get_tpl('print_rad3.html');
	  else
	  	$tpl=$base->_get_tpl('print_rad3.html');
	  
	  $this->info_rs($base,$tpl);	  
	  
	  $tpl->defineDynamicBlock('row');
	  
	  /*
	  if($print=='no')
	  {
	  	$tpl->assign(array(
			'CSS_1'=>'<link href="images/tprint.css" rel="stylesheet" type="text/css">',
			'GBR'=>'<img src="images/logo-brawijaya-med.jpg" width="64" height="66">',
	  		'div_logomed'=>'<div class="logomed">',
			'div_hdrhosptitle'=>'<div class="hdrhosptitle">',
			'div_hdrhospaddress'=>'<div class="hdrhospaddress">',
			'div_contentprt'=>'<div id="contentprt">',
			'div_patientinfo'=>'<div class="patientinfo">',
			'div_raditem'=>'<div class="raditem">',
			'div_boundwrap'=>'<div id="boundwrap">',
			'div_headerprt'=>'<div id="headerprt">',
			'end_div'=>'</div>',
			'WI'=>'100%',
			'HEG'=>'',
			'Brawijaya Women and Children Hospital'=>'Brawijaya Women and Children Hospital',
			'JL. Taman Brawijaya NO. 1 Cipete Utara &nbsp;Phone/Fax : 021-7211337 021-7211364<br>Kebayoran Baru - Jakarta Selatan'=>'JL. Taman Brawijaya NO. 1 Cipete Utara &nbsp;Phone/Fax : 021-7211337 021-7211364<br>Kebayoran Baru - Jakarta Selatan',
			'RADIOLOGY RESULT'=>'RADIOLOGY RESULT',
			));
	  }
	  else
	  {
	  	$tpl->assign(array(
			'CSS_1'=>'',
	  		'div_logomed'=>'',
			'div_hdrhosptitle'=>'',
			'div_hdrhospaddress'=>'',
			'div_contentprt'=>'',
			'div_patientinfo'=>'',
			'div_raditem'=>'',
			'div_boundwrap'=>'',
			'div_headerprt'=>'',
			'end_div'=>'',
			'WI'=>'78%',
			'HEG'=>'96',
			'Brawijaya Women and Children Hospital'=>'',
			'JL. Taman Brawijaya NO. 1 Cipete Utara &nbsp;Phone/Fax : 021-7211337 021-7211364<br>Kebayoran Baru - Jakarta Selatan'=>'',
			'RADIOLOGY RESULT'=>'',
			'No.Rekam_Medis'=>'',
			'Nama'=>'',
			'Tanggal'=>'',
			'Jam','',
			'GBR'=>'',
			));
	  }
	  */
	  
	  $base->kcfg['debug_level'] = 2;
      $d = new DateParse;
      $regpid = $this->get_var('regpid');
      $romid = $this->get_var('romid');
	  $rgrid = $this->get_var('rgrid');
	  $roid = $this->get_var('roid');
	 
	  /*print 'ROID : ' . $roid . '<br>';
      print 'ROMID : ' . $romid . '<br>';
      print 'REGPID : ' . $regpid . '<br>';*/
	  	
	  if($print=='yes')
	  	$tpl->assign('PRINT','printPage()');
	  else
	  	$tpl->assign('PRINT','');
	  
	  /*
	  	$mytpl->assign(array(
				'No.Rekam_Medis'=>	$base->getLang('NO. REKAM MEDIS'),
				'Nama'			=>	$base->getLang('Nama'),
				'Tanggal'		=>	$base->getLang('Tanggal'),
				'Jam'			=>	$base->getLang('Jam'),
				'Alamat'		=>	$base->getLang('Alamat'),
				'No.Order'		=>	$base->getLang('No order'),
				'Usia'			=>	$base->getLang('Umur'),
				'Masuk'			=>	$base->getLang('Masuk'),
				'Keluar'			=>	$base->getLang('Keluar'),
				'Dokter_Perujuk'	=>	$base->getLang('Dokter Perujuk'),
				'HASIL_LABORATORIUM'=>	$base->getLang('HASIL laboratorium'),
				'PEMERIKSAAN'		=>	$base->getLang('Pemeriksaan'),		
				'NILAI_RUJUKAN'		=>	$base->getLang('NILAI RUJUKAN'),
				'CATATAN'			=>	$base->getLang('CATATAN'),
				'Penanggung_jawab'	=>	$base->getLang('Penanggung jawab'),
				'Tutup'				=>	$base->getLang('tutup'),
				'HASIL'				=>	$base->getLang('hasil'),
				'SATUAN'			=>	$base->getLang('satuan'),
				'Penjamin'			=>  $base->getLang('Penjamin'),
				'Poly / Ward'		=>  $base->getLang('Poly / Ward'),
				'SPESIALIS PATOLOGI KLINIK'	=>	$base->getLang('SPESIALIS PATOLOGI KLINIK'),
				'PRINTABLE'			=>	$printable,
				'LOCID'				=>	$locid,
				'SID'				=>	MYSID
				));
	  
	  
	  */	  
	  
	  $name_sql="SELECT A.name_real FROM person A WHERE A.pid='$user_2'";
	  $nama_usr=$base->dbGetOne($name_sql);
	  
	  if($roid=='')
	  {
	  	$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid IS NULL";
	  }
	  else
	  {
	  	$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid='$roid'";
	  }
	  
	  $rq=$base->dbquery($sq_print);
	  $copy_2=$rq->fields['jml'];
	  $copy_2+=1;
	  
	  if($print=='yes')
	  {
	  	$copy_2-=1;
		$ket='Print copy ke-' . $copy_2 . ' by : ' . $nama_usr;		
	  }
	  else
	  
	  	$ket='Print copy ke-' . $copy_2 . ' by : ' . $nama_usr;
	  
	  $tpl->assign('printed_3',$ket); 
	  	  
	  $tpl->assign(array(
	  	'VROMID' => $romid,
		'VROID'  =>$roid,
		'SID'	 => MYSID,
		));
	  
	  
      $sql_header = "SELECT AGE(d.date_birth) as umurp,
	  				(SELECT AGE(c.lahir_bebas) ) as umur_bebas,
	  									d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,d.addr_str,d.addr_city,c.current_dept_nr,c.req_hcid,
										c.nama_bebas,c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,
										c.referrer_internal_dr,referrer_name,c.current_dept_nr 
							,(CASE WHEN c.referrer_internal_dr<>0 AND c.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(c.referrer_internal_dr))
							 WHEN c.referrer_name IS NOT NULL THEN
								  c.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim
							 , get_doctor_name(a.perujuk_id) AS dokter_peminta, a.no_scan 
										FROM radiologi_order_mst a,regpatient c,person d 
										WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
										#echo $sql_header;
	  //print_r("<pre>$sql_header</pre>");	
      $rs = $base->dbquery($sql_header);
      $dr_peminta = $rs->fields['dokter_peminta'] . $rs->fields['referrer_name'];
      if($rs->fields['is_inpatient']=='t')
      {
        #$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "rad") ||($rs_d->fields['dept_code'] == "odc")|| ($rs_d->fields['dept_code'] == "lab")|| ($rs_d->fields['dept_code'] == "mcu"))
				{
					
					$ruang = ""; 
				}
				else
				{
					#$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
					$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
				}
      }
	  $vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'] ;
      if ($rs->fields['pid']==0)
	  {$umur = $rs->fields['umur_bebas'];} 
	  else
	  {$umur = $rs->fields['umurp'];} 
	$pos  = strpos($umur,'years');
	$umur = substr_replace($umur,' tahun', $pos);
	
	// -- PAY STATUS --
	$sql = "SELECT a.is_closed
			FROM   bill_patient a, bill_patient_row b, radiologi_order c, radiologi_order_mst d
			WHERE  b.bpid=a.bpid
				   AND b.regpid=".$rs->fields['regpid']."
				   AND b.bill_id=c.roid
				   AND c.romid=d.romid
				   --AND bphid=4
				   AND d.romid=".$romid."
			LIMIT 1";
  $is_closed = $base->dbGetOne($sql);
  
  
	if($is_closed=='t')
		$pay_stat = "SB";
	else
		$pay_stat = "BB";
	
	
	
	// ================== BEGIN CEK POLI =================== //
			
			$id_poli=$rs->fields['current_dept_nr'];
			if($id_poli=='16')
				$nm_poli='Radiologi';
			else
				$nm_poli=$base->dbGetOne("SELECT A.name_short FROM department A WHERE A.did='$id_poli'");	
			
			
			// ================== END CEK POLI ===================== //
			
			
			
			
			// ================== BEGIN CEK HOTEL CLASS ================//
			
			$id_hcid=$rs->fields['req_hcid'];	
			if($id_hcid==NULL or $id_hcid==0)
				$nm_hotel='';
			else
				$nm_hotel= ' / ' . $base->dbGetOne("SELECT A.class_name FROM hotel_class A WHERE A.hcid='$id_hcid'");
			
					
			// ================= END CEK HOTEL CLASS =================== //
	
	
	$tpl->assign(array(
	  	'No.Rekam_Medis'=>$base->getlang('NO. REKAM MEDIS'),
		'Nama'=>$base->getlang('Nama'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Jam'=>$base->getlang('Jam'),
		'No.Order'=>$base->getlang('No.Order'),
		'Usia'=>$base->getlang('Umur'),
		'Poly / Ward'=> ($rs->fields['is_inpatient']=='t') ? $base->getlang('Ruangan') : $base->getlang('Poliklinik'),
		'Alamat'=>$base->getlang('Alamat'),
		'Penjamin'=>$base->getlang('Penjamin'),
		'Masuk'=>$base->getlang('Masuk'),
		'Keluar'=>$base->getlang('Keluar'),
		'Dokter_Perujuk'=>$base->getlang('Dokter Pengirim'),
		'No Photo' => $base->getlang('No Photo'),
		'Tgl. Pemeriksaan' => $base->getlang('Tgl. Pemeriksaan'),
		));
	
	  $tpl->assign(array(
              'VPID'      =>$rs->fields['pid'],
              'VREGPID'     =>$rs->fields['regpid'],
              'DOKTER_PEMINTA'     =>$dr_peminta,
              'RUANG'     =>$ruang,
              'DOCTOR_RAD'     =>$this->_get_doctor_name($base,$rs->fields['tester_id']),
              'VNO_PID'     =>$this->get_medical_record_id($rs->fields['pid']),
              'VNO_REGPID'  =>$this->get_admit_id($rs->fields['regpid']),
              'V_ROMID'     =>$this->get_admit_key($rs->fields['romid']),	
              'SEX'         =>$base->getLang($this->get_sex($rs->fields['sex'])),
              'JAM'=>date('H:i:s'),
              'VALAMAT'	=> $rs->fields['addr_str'] . ' - ' . $rs->fields['addr_city'],
			  'VTGL_IN'=>$d->dbtstamp2string($rs->fields['tgl_order']),
			  'VTGL_OUT'=>$d->dbtstamp2string($rs->fields['tgl_selesai']),
			  'VTGL_PERIKSA'=>$d->dbtstamp2string($rs->fields['tgl_order']),
			  'VPOLY'=>$nm_poli,
			  'VWARD'=>$nm_hotel,
			  'UMUR' =>$umur,
			  'VNO_ROMID'   =>$rs->fields['romid'],
              'VNO_ROID'    =>$rs->fields['roid'],
              'NAMA_PASIEN' =>$vnama,
              'REF_NOTES'=>$rs->fields['diag_klinik'],
              'TGL'=>$d->dbtstamp2string($rs->fields['tgl_order']),
			  'PAY_STAT'	=> $pay_stat,
			  'Photo' => $rs->fields['no_scan'],
              )); 
      
	   
      // Cari Jenis pemeriksaan radiologi	  
      $sql_rad	= "	select (d.rad_group_name || ' - ' || b.jenis_periksa) as jenis_periksa,a.diagnosa 
                    ,a.no_scan,a.roid,a.regpid --add icep
                    FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c, radiologi_group d 
                	WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid' AND d.rgrid=b.rgrid";
	  //$sql_rad .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $sql_rad .= ($roid!='') ? ' AND a.roid='.$roid : '';
	  $sql_rad .= "	ORDER BY a.rsid desc";
      //
	  //print $sql_rad;
	  //echo "<pre>$sql_rad</pre>";
      $rs_rad = $base->dbquery($sql_rad);
	  
	  $sqj = "select count(b.jenis_periksa) FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
              WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
	  $sqj .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $jum = $base->dbGetOne($sqj);     
	  $tpl->assign('MAX', $jum);
	  
      // jika tidak ada maka kosong
      if($rs_rad->EOF) {
        $tpl->assign('row','');
      }	  
      $jns ="";
      $jns_lkp ="";
	  $no = 1;
	  $count = 0;
      while (!$rs_rad->EOF)
      {
		  	$jns .= $rs_rad->fields['jenis_periksa']."<br>";
			$diagnose = str_replace('\"','"',$rs_rad->fields['diagnosa']);

			$jml_br = substr_count($diagnose,"<br />");
			$count += ($jml_br + 1);
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> ($jum<=1)?'':$no.'.',
				'ID'		=> $no,	
				'VTEST'		=> $rs_rad->fields['jenis_periksa'],
				'VDIAGNOSE'	=> "<font size=\"100px;\">".$diagnose."</font>",
				'VPBREAK'	=> '',
				'VNO_FOTO'	=> $rs_rad->fields['no_scan'],
                //add icep
                'vroid'     => $rs_rad->fields['roid'],
                'vromid'    => $romid,
                'vregpid'   => $rs_rad->fields['regpid'],
                'DISIMAGES' => ($print=='yes')?'none':'',
			));
					
			$tpl->parseConcatDynamic('row');
			$rs_rad->moveNext();
			$no++;
			
			if($count >= $maxrow)
				$count = 0;
			else
				$count++;
			#echo $count."<br>";
				
      }	  
	  
	  	// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$sql = "select b.jenis_periksa,a.roid FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                	WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
		
		//print $sql;
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('roid',$roid,true,false,0,'class="textbox"');			 
	 
		$firm_name = $this->get_firm_name_by_reg($base,$rs->fields['regpid']);
		if($firm_name!='')
		{
			$penjamin = 'Penjamin :';
			$vpenjamin = $firm_name;
		}
	  
	  
      $tpl->assign(array(
          'JNS_PERIKSA'  => $jns,
		  'VGROUP'	=> $cb_rgrid,
		  //'VALAMAT' => $rs->
		  'VNOW'	=> $d->isodate2string(date("Y-m-d")),
		  'PENJAMIN'	=> $penjamin,
		  'VPENJAMIN'	=> ($vpenjamin!='')?$vpenjamin:'-',
		  'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
          ));
	
		$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

		$tpl->assign(array(
				'VLOGO' => $vlogo,
				'VCOMPANY' => $vcompanyname,
				'VADDRESS' => $vcompanyaddress,
				'VPHONE' => $vcompanyphone,
				'VFAX' => $vcompanyfax,
				'VCITY' => $vcompanycity,
				'VPROV' => $vcompanyprovinsi,
		));
  	
      $this->tpl = $tpl;
    }/*}}}*/

	function sub_cek_radiologi_result_usg($base)/*{{{*/
	{
		$romid=$this->get_var('romid');
		$user_2=$_SESSION['userdata']->pid;
		$roid=$this->get_var('roid','');
		$print = $this->get_var('print');
		
		//erik
		$temp_nomor = $this->get_var('nomor');
		$temp_diagnosa_klinis = $this->get_var('diagnosa_klinis');
		$sql_up = "UPDATE radiologi_order_mst SET 
		 			temp_nomor = '$temp_nomor', 
					temp_diagnosa_klinis = '$temp_diagnosa_klinis' 
					WHERE romid = '$romid'";
		$rs = $base->dbQuery($sql_up);
		
		if($print=='yes') 
		{	
			$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
			$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
			$rec['romid'] = $this->get_var('romid');
			$rec['created_id'] = $user_2;
			$rec['roid']=$roid;
			$sql = "SELECT * FROM rad_print_history WHERE 1=2";
			$rd  = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rd,$rec);
			$base->dbQuery($sqli);
		} 
		else 
		{	
			if($roid=='')
				$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2' AND A.roid IS NULL";
	  		else
				$sequel="SELECT A.rphid FROM rad_print_history A WHERE A.romid='$romid' AND A.created_id='$user_2' AND A.roid='$roid'";
			
			$hasil_2=$base->dbGetOne($sequel);	
			if($hasil_2=='')
			{
				$rec['rphid'] = $base->dbGetOne("SELECT nextval('rad_print_history_rphid_seq')");
				$rec['username'] = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
				$rec['ip_address'] = $_SERVER['REMOTE_ADDR'];
				$rec['romid'] = $this->get_var('romid');
				$rec['created_id'] = $user_2;
				$rec['roid']=$roid;
				$sql = "SELECT * FROM rad_print_history WHERE 1=2";
				$rd  = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rd,$rec);
				$base->dbQuery($sqli);
			}
		}
		//erik edited 5 jan 2011
		die('<script language="javascript">
			window.opener.location.replace(\'?mod=radiologi_result_usg&roid='.$this->get_var('roid').'&print=yes&romid='.$this->get_var('romid').'&'.MYSID.'\');
			window.close();
		</script>');
	}/*}}}*/

	function sub_radiologi_result_usg($base)/*{{{*/
    {
		$maxrow = 24;
		$rowheader = 15;
		$print=$this->get_var('print','no');
		if($print=='yes'){
			$tpl=$base->_get_tpl('print_usg.html');
		}else{
			$tpl=$base->_get_tpl('print_usg.html');
		}
		
		$tpl->defineDynamicBlock('row');
		
		$base->kcfg['debug_level'] = 2;
		$d = new DateParse;
		$regpid = $this->get_var('regpid');
		$romid = $this->get_var('romid');
		$rgrid = $this->get_var('rgrid');
		$roid = $this->get_var('roid');
		
		if($print=='yes')
			$tpl->assign('PRINT','printPage()');
		else
			$tpl->assign('PRINT','');
		
		//footer copy
		$user_2=$_SESSION['userdata']->pid;
		$name_sql="SELECT A.name_real FROM person A WHERE A.pid='$user_2'";
	  	$nama_usr=$base->dbGetOne($name_sql);
		if($roid==''){
			$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid IS NULL";
		}else{
			$sq_print="SELECT count(A.rphid) AS jml FROM rad_print_history A WHERE A.created_id='$user_2' AND A.romid='$romid' AND A.roid='$roid'";
		}
		$rq=$base->dbquery($sq_print);
		$copy_2=$rq->fields['jml'];
		$copy_2+=1;
		if($print=='yes'){
			$copy_2-=1;
			$ket='Print copy ke-' . $copy_2 . ' by : ' . $nama_usr;		
		}else{
			$ket='Print copy ke-' . $copy_2 . ' by : ' . $nama_usr;
		}
		$tpl->assign('printed_3',$ket); 
		
		$tpl->assign(array(
		'VROMID' => $romid,
		'VROID'  =>$roid,
		'SID'	 => MYSID,
		));
		
	  
      $sql_header = "SELECT AGE(d.date_birth) as umurp,
	  				(SELECT AGE(c.lahir_bebas) ) as umur_bebas,
	  									d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,d.addr_str,d.addr_city,c.current_dept_nr,c.req_hcid,
										c.nama_bebas,c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,
										c.referrer_internal_dr,referrer_name,c.current_dept_nr 
							,(CASE WHEN c.referrer_internal_dr<>0 AND c.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(c.referrer_internal_dr))
							 WHEN c.referrer_name IS NOT NULL THEN
								  c.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim
							 , get_doctor_name(a.perujuk_id) AS dokter_peminta
										FROM radiologi_order_mst a,regpatient c,person d 
										WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
										#echo $sql_header;
		
      $rs = $base->dbquery($sql_header);
      $dr_peminta = $rs->fields['dokter_peminta'] . $rs->fields['referrer_name'];
      if($rs->fields['is_inpatient']=='t')
      {
        #$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "rad") ||($rs_d->fields['dept_code'] == "odc")|| ($rs_d->fields['dept_code'] == "lab")|| ($rs_d->fields['dept_code'] == "mcu"))
				{
					
					$ruang = ""; 
				}
				else
				{
					#$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
					$ruang = $base->dbGetOne("SELECT name_formal FROM department WHERE did='$dept_nr'");
				}
      }
	  $vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'] ;
      if ($rs->fields['pid']==0)
	  {$umur = $rs->fields['umur_bebas'];} 
	  else
	  {$umur = $rs->fields['umurp'];} 
	$pos  = strpos($umur,'years');
	$umur = substr_replace($umur,' tahun', $pos);
	
	// -- PAY STATUS --
	$sql = "SELECT a.is_closed
			FROM   bill_patient a, bill_patient_row b, radiologi_order c, radiologi_order_mst d
			WHERE  b.bpid=a.bpid
				   AND b.regpid=".$rs->fields['regpid']."
				   AND b.bill_id=c.roid
				   AND c.romid=d.romid
				   --AND bphid=4
				   AND d.romid=".$romid."
			LIMIT 1";
  $is_closed = $base->dbGetOne($sql);
  
  
	if($is_closed=='t')
		$pay_stat = "SB";
	else
		$pay_stat = "BB";
	
	
	
	// ================== BEGIN CEK POLI =================== //
			
			$id_poli=$rs->fields['current_dept_nr'];
			if($id_poli=='16')
				$nm_poli='Radiologi';
			else
				$nm_poli=$base->dbGetOne("SELECT A.name_short FROM department A WHERE A.did='$id_poli'");	
			
			
			// ================== END CEK POLI ===================== //
			
			
			
			
			// ================== BEGIN CEK HOTEL CLASS ================//
			
			$id_hcid=$rs->fields['req_hcid'];	
			if($id_hcid==NULL or $id_hcid==0)
				$nm_hotel='';
			else
				$nm_hotel= ' / ' . $base->dbGetOne("SELECT A.class_name FROM hotel_class A WHERE A.hcid='$id_hcid'");
			
					
			// ================= END CEK HOTEL CLASS =================== //
	
		//header
		$tpl->assign(array(
		'norm'				=> $base->getlang('Nomor Rekam Medis'),
		'No.Rekam_Medis'	=> $base->getlang('NO. REKAM MEDIS'),
		'Nomor'				=> $base->getlang('Nomor'),
		'Nama'				=> $base->getlang('Nama'),
		'No.Order'			=> $base->getlang('No.Order'),
		'Usia'				=> $base->getlang('Umur'),
		'Masuk'				=> $base->getlang('Tanggal Pemeriksaan'),
		'Dokter_Perujuk'	=> $base->getlang('Dokter Pengirim'),
		'DDK'				=> $base->getlang('Diagnosa Klinis'),
		'DOKTER_PEMINTA'    => $dr_peminta,
		'VPID'      		=> $rs->fields['pid'],
		'VREGPID'     		=> $rs->fields['regpid'],
		'RUANG'     		=> $ruang,
	  	));
		
	  $tpl->assign(array(
	  'DOCTOR_RAD'     =>$this->_get_doctor_name($base,$rs->fields['tester_id']),
	  'VNO_PID'     =>$this->get_medical_record_id($rs->fields['pid']),
	  'VNO_REGPID'  =>$this->get_admit_id($rs->fields['regpid']),
	  'V_ROMID'     =>$this->get_admit_key($rs->fields['romid']),	
	  'SEX'         =>$base->getLang($this->get_sex($rs->fields['sex'])),
	  'JAM'=>date('H:i:s'),
	  'VALAMAT'	=> $rs->fields['addr_str'] . ' - ' . $rs->fields['addr_city'],
	  'VTGL_IN'=>$d->dbtstamp2string($rs->fields['tgl_order']),
	  'VPOLY'=>$nm_poli,
	  'VWARD'=>$nm_hotel,
	  'UMUR' =>$umur,
	  'VNO_ROMID'   =>$rs->fields['romid'],
	  'VNO_ROID'    =>$rs->fields['roid'],
	  'NAMA_PASIEN' =>$vnama,
	  'REF_NOTES'=>$rs->fields['diag_klinik'],
	  'TGL'=>$d->dbtstamp2string($rs->fields['tgl_order']),
	  'PAY_STAT'	=> $pay_stat,
	  ));
      
	   
      // Cari Jenis pemeriksaan radiologi	  
      $sql_rad	= "	select (d.rad_group_name || ' - ' || b.jenis_periksa) as jenis_periksa,a.diagnosa 
	  				FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c, radiologi_group d 
                	WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid' AND d.rgrid=b.rgrid";
	  //$sql_rad .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $sql_rad .= ($roid!='') ? ' AND a.roid='.$roid : '';
	  $sql_rad .= "	ORDER BY a.rsid desc";
      //
	  //print $sql_rad;
      $rs_rad = $base->dbquery($sql_rad);
	  
	  $sqj = "select count(b.jenis_periksa) FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
              WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
	  $sqj .= ($rgrid!='') ? ' AND b.rgrid='.$rgrid : '';
	  $jum = $base->dbGetOne($sqj);     
	  $tpl->assign('MAX', $jum);
	  
      // jika tidak ada maka kosong
      if($rs_rad->EOF) {
        $tpl->assign('row','');
      }
        
      $jns ="";
      $jns_lkp ="";
	  $no = 1;
	  $count = 0;
      while (!$rs_rad->EOF)
      {
		  	$jns .= $rs_rad->fields['jenis_periksa']."<br>";
			//$diagnose = str_replace("  ","&nbsp;&nbsp;",$rs_rad->fields['diagnosa']);
			$diagnose = $rs_rad->fields['diagnosa'];
			$jml_br = substr_count($diagnose,"<br />");
			$count += ($jml_br + 1);
			
			$tpl->assignDynamic('row',array(
			'VNO'		=> ($jum<=1)?'':$no.'.',
			'ID'		=> $no,	
			'VTEST'		=> $rs_rad->fields['jenis_periksa'],
			'VDIAGNOSE'	=> $diagnose,
			'VPBREAK'	=> '',
			));
						
			$tpl->parseConcatDynamic('row');
			$rs_rad->moveNext();
			$no++;
			
			if($count >= $maxrow)
				$count = 0;
			else
				$count++;
			#echo $count."<br>";
				
      }	  
	  
	  	// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$sql = "select b.jenis_periksa,a.roid FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                	WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
		
		//print $sql;
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('roid',$roid,true,false,0,'class="textbox"');			 
	 
		$firm_name = $this->get_firm_name_by_reg($base,$rs->fields['regpid']);
		if($firm_name!='')
		{
			$penjamin = 'Penjamin :';
			$vpenjamin = $firm_name;
		}
	  
	    $vnomor = $base->dbgetone("SELECT temp_nomor FROM radiologi_order_mst WHERE romid = '$romid' ");
		$vdiagnosa_klinis = $base->dbgetone("SELECT temp_diagnosa_klinis FROM radiologi_order_mst WHERE romid = '$romid' ");
		
		$tpl->assign(array(
		'vnomor'			=> $vnomor,
		'vdiagnosa_klinis'	=> $vdiagnosa_klinis,
		
		'JNS_PERIKSA'  => $jns,
		'VGROUP'	=> $cb_rgrid,
		'VNOW'		=> $d->isodate2stringina(date("Y-m-d")),
		'PENJAMIN'	=> $penjamin,
		'VPENJAMIN'	=> ($vpenjamin!='')?$vpenjamin:'-',
		'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
		));
		
		$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		
		$tpl->assign(array(
		'VLOGO' => $vlogo,
		'VCOMPANY' => $vcompanyname,
		'VADDRESS' => $vcompanyaddress,
		'VPHONE' => $vcompanyphone,
		'VFAX' => $vcompanyfax,
		'VCITY' => $vcompanycity,
		'VPROV' => $vcompanyprovinsi,
		));
		
		$this->tpl = $tpl;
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


    function sub_add_order_item($base)/*{{{*/
	{
		$rsid   = $this->get_var('rsid',0);
		$hcid   = $this->get_var('hcid',0);
		$is_cito   = $this->get_var('is_cito','f');
		$romid  = $this->get_var('romid',0);
		$regpid = $this->get_var('regpid',0);
        //jika can lunas atau tutup kunjungan bisa nambah, (nu luhur salah) erik 12 april 2012
		$url = "?mod=radiologi_list_order_edit&regpid=$regpid&romid=$romid&action=edit&".MYSID;
        $statusbill = $this->_statusBayar($base,$regpid,$romid);
		if($statusbill=='Lunas')
		{
			die("<script language=\"javascript\">alert('Order sudah dibayar, penambahan gagal');window.location.replace('$url');</script>");
		}
		$dat['regpid'] 	  = $regpid;
		$dat['romid']	  =	$romid;
		$dat['hcid']	  = $hcid;
		$dat['rsid']	  =	$rsid;
		$dat['is_cito']	  =	$is_cito;
		$dat['create_id'] =	$_SESSION['userdata']->pid;
		$dat['modify_id'] =	$_SESSION['userdata']->pid;
		$sql  = "SELECT * FROM radiologi_order WHERE 1=2";
		$rs   =  $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $dat);
		$base->kcfg['soft_error'] = true;
		$ok   = $base->dbquery($sqli);
         
		if ($ok)
		{
			die("<script language=\"javascript\">window.location.replace('$url');</script>");
		}
		else
		{
			htmldie('Error: ' . $base->db->errormsg());
		}
	}/*}}}*/
        
	function sub_del_order_item($base)/*{{{*/
	{
		
		$roid 	= $this->get_var('roid',0);
		$romid 	= $this->get_var('romid',0);
		$regpid = $this->get_var('regpid',0);
		$is_valid = $this->get_var('is_valid');
		$tgl_selesei = $this->get_var('tgl_selesei');
		//die($roid);
		//cek status kunjungan pasien dan general setup by rino
		$sql_discharged = "SELECT is_discharged FROM regpatient WHERE regpid = $regpid";
		$cek_discharged = $base->dbgetOne($sql_discharged);
		if ($cek_discharged == 't'){
			$sql_cek_general = "SELECT data FROM configs_rs WHERE confname = 'penambahan_tindakan'";
			$cek_general_setup = $base->dbgetOne($sql_cek_general);
			if ($cek_general_setup == 'f'){
				die('<script language="javascript">
				window.alert(\''.$base->getLang('Delete Gagal,status pasien sudah tutup kunjungan! Cek setingan di General Setup ').'\');
				window.location.replace(\'?mod=radiologi_list_order_edit&regpid='.$regpid.'&romid='.$romid.'&action=edit&'.MYSID.'\');
				</script>');
			}
		}
		
        //add icep
        $pid	= $_SESSION['userdata']->pid;
	    $date = date("Y-n-d H:m:s");
		
		$sql3 = "SELECT rom.is_valid
			 FROM radiologi_order_mst rom 
			 INNER JOIN regpatient r ON rom.regpid=r.regpid 
			 LEFT JOIN (SELECT pid, date_birth, name_real, sex FROM person) p ON p.pid=r.pid 
			 LEFT JOIN (SELECT did, name_formal, dept_code FROM department) d ON d.did=r.current_dept_nr 
			 LEFT JOIN (SELECT ifirm_id, ifirm_name FROM insurance_firm) if ON if.ifirm_id=r.firm_member 
			 LEFT JOIN (SELECT ifirm_id, ifirm_name FROM insurance_firm) ifr ON ifr.ifirm_id=r.ifirm_id 
			 WHERE rom.romid=$romid";
			 $cek_confirm = $base->dbgetOne($sql3);
			 
		$sql2 = "SELECT count (ro.romid) 
			FROM radiologi_order ro 
			INNER JOIN radiologi_setup rs ON ro.rsid = rs.rsid
			INNER JOIN (SELECT regpid,fgid,is_inpatient FROM regpatient) r ON ro.regpid = r.regpid 
			INNER JOIN (SELECT rgrid, rad_group_name 
						FROM radiologi_group) rg ON rg.rgrid = rs.rgrid
			-- tarif standarisasi
			INNER JOIN (SELECT tarif_khusus,hcid,rsid,fgid
						FROM radiologi_tarif) rts ON (rts.hcid=COALESCE(ro.hcid,0) AND rts.rsid=ro.rsid AND rts.fgid=1)
			-- tarif biasa
			INNER JOIN (SELECT tarif_khusus,hcid,rsid,fgid
						FROM radiologi_tarif) rtb ON (rtb.hcid=COALESCE(ro.hcid,0) AND rtb.rsid=ro.rsid AND rtb.fgid=r.fgid)
			-- tarif di billing
			LEFT JOIN (SELECT bill_id, regpid, bphid, bpid, (amount+potongan+discount) as totbil 
					   FROM bill_patient_row) bpr 
					   ON (bpr.bill_id=ro.roid AND bpr.regpid=ro.regpid AND bpr.bphid=5) 
			LEFT JOIN (SELECT hcid, class_name FROM hotel_class) hc ON hc.hcid = COALESCE(ro.hcid,0) 
			WHERE ro.romid = $romid";
			$cek_tindakan = $base->dbgetOne($sql2);
			
				
			if (($cek_tindakan == '1')) //cek tindakannya ...
			{
				die('<script language="javascript">
				window.alert(\''.$base->getLang('Hapus Tindakan Tidak bisa di lakukan! Bila tindakan kurang dari satu tindakan ').'\');
				window.location.replace(\'?mod=radiologi_list_order_edit&regpid='.$regpid.'&romid='.$romid.'&action=edit&'.MYSID.'\');
				</script>');
		  		
		  
			}
			
			// cek mcu by rino, cek worklist juga
            if ($roid > 0)
            {
                $sql_cek_mcu = "SELECT is_mcu, pacs_status FROM radiologi_order WHERE roid = ".$roid;
                $rscs = $base->dbQuery($sql_cek_mcu);

                $cek_mcu = $rscs->fields['is_mcu'];
                if ($cek_mcu == 't') // cek mcu ...
                {
                    $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Hapus Tindakan Tidak bisa di lakukan<br>Bila tindakan terdapat fasilitas MCU<br>Mohon Hubungi Bagian MCU</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
                    return;
                }

                if ($rscs->fields['pacs_status'] != '')
                {
                    $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Hapus Tindakan Tidak bisa di lakukan<br>Harap Hapus worklist dahulu!</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
                    return;
                }
            }			
			//cek status discharged by rino

		$sql1 = "SELECT bpid
				 FROM bill_patient_row
				 WHERE bphid=5 
				   AND regpid=$regpid 
				   AND bill_id=$roid";
		$cek_bpid = $base->dbgetOne($sql1);
		if ($cek_bpid != '') //sudah di closed bill nya ...
		{
		  $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
		  return;
		}
        //$sqlorder = "INSERT INTO radiologi_order_for_backup SELECT *,{$pid},'now()' FROM radiologi_order where roid=".$roid;

		// start transaction
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		//if($this->S['userdata']->pid==1) $base->db->debug = 1;

		// s: hapus data item, cek dulu jika ada item yg sudah dikurangi
		$sqlcekitem = "SELECT a.rshid, b.kode_trans FROM radiologi_stok_history a, transaksi_d b
									WHERE a.kode_trans_d=b.kode_trans_d AND a.roid = {$roid}";
		$rscekitem = $base->dbQuery($sqlcekitem);
		if(!$rscekitem->EOF) { // hapus item			
      //backup dan hapus
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
      $app = new inventory_transaction($base);
      $ok = $app->delete_resep($base, $regpid, $rscekitem->fields['kode_trans'], $_SESSION['userdata']->pid, 'boolean', 'u');
      if (!$ok)
      {
        $base->db->rollbackTrans();
        die("ERROR DELETE ITEM $regpid::$romid::$roid, {$rscekitem->fields['kode_trans']} : $app->errmsg");
      }

      // delete log item
      $sqluitem = "DELETE FROM radiologi_stok_history WHERE roid = {$roid}";
      $ok = $base->dbQuery($sqluitem);

      if (!$ok)
      {
        $base->db->rollbackTrans();
        die("ERROR DELETE ITEM HISTORY $regpid::$romid::$roid, {$rscekitem->fields['kode_trans']} : $app->errmsg");
      }
		}
		// e: hapus data item, cek dulu jika ada item yg sudah dikurangi

	//update icep
        $sqlorder = "INSERT INTO radiologi_order_for_backup SELECT 
								                roid, regpid, tgl_order, 
								                tgl_selesai, rsid, hcid,
								                tester_id, diagnosa, is_billed, 
								                status, history, modify_id, 
								                modify_time, create_id, create_time,
								                romid, is_mcu, tarif, 
								                jml_film, mpaid, persentase_pengurang_tarif, 
								                is_cito, no_scan, is_notread, 
								                doc_op, jenis_film, mapid,
								                1,'now()' 
								      FROM radiologi_order where roid = " . $roid;
        $ok_backuporder  = $base->dbQuery($sqlorder);
        if(!$ok_backuporder){
        		$base->db->rollbackTrans();
            die('<script language="javascript">
				window.alert(\''.$base->getLang('Backup data gagal ! ').'\');
				window.location.replace(\'?mod=radiologi_list_order_edit&regpid='.$regpid.'&romid='.$romid.'&action=edit&'.MYSID.'\');
			</script>');
        }

		$sql = "DELETE FROM radiologi_order WHERE roid='$roid'";		
		$ok = $base->dbquery($sql);

		if(!$ok) {
			$base->db->rollbackTrans();
			die("FAILED DELETE PARAMETER::$roid");
		}

		if($base->db->debug) {
			$base->db->rollbackTrans();
			die("DEBUG APP CODE");
		}

		$base->kcfg['soft_error'] = false;
		$base->kcfg['debug_level'] = 2;
		if ($ok)
    {
      $base->db->commitTrans();
			die("<script>window.location.replace('?mod=radiologi_list_order_edit&regpid=".$regpid."&romid=".$romid."&action=edit&".MYSID."');</script>");
    }
		else
			htmldie('Error: ' . $base->db->errormsg());
	}/*}}}*/

	function sub_radiologi_search_order ($base) /*{{{*/
	{
		#if($this->S['userdata']->pid=='1')$base ->db->debug = true;

		$stgl_order = $this->get_var('stanggal_order', date('d-m-Y', strtotime('-1 month')));
		$etgl_order = $this->get_var('etanggal_order', date('d-m-Y'));
		$rgrid = $this->get_var('rgrid');
		$status_bill = $this->get_var('status_bill', 'x');
		$is_inp = $this->get_var('is_inp');
		$fgid = $this->get_var('fgid');
		$stgl = $this->get_var('periode_tanggal', 't');
		$group_rad = $this->get_var('group_rad', '' ,'txt');

		$tpl = $base->_get_tpl('radiologi_list_order_search.html');

		$sql_kat = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
		$rs_kat = $base->dbQuery($sql_kat);
		$cbkat = $rs_kat->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"');

		$sqltgl = "SELECT 'Tanggal Order' AS name, 'x' AS id UNION
					SELECT 'Tanggal Periksa' AS name, 't' AS id
					ORDER BY id DESC";
		$rstgl = $base->dbQuery($sqltgl);
		$cbtgl = $rstgl->getMenu2('periode_tanggal', $stgl, false, false, 0, 'class="textbox" id="periode_tanggal"');

		$sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
				SELECT 'Lunas' AS name, 't' AS id UNION
				SELECT 'Belum Lunas'  AS name, 'f' AS id
				ORDER BY id DESC";
		$rssb = $base->dbQuery($sqlsb);
		$cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

		$sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
				SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
				SELECT 'IGD'  AS name, 'z' AS id UNION
				SELECT 'MCU' AS name, 'm' AS id
				ORDER BY id";
		$rstp = $base->dbQuery($sqltp);
		$cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

		$sqlfg = "SELECT fgname,fgid from firm_group
				  UNION SELECT 'UMUM' AS fgname,0 AS fgid order by fgid";
		$rsfg = $base->dbQuery($sqlfg);
		$cbfirm_gruop = $rsfg->getMenu2('fgid', $fgid, true, false, 0, 'class="textbox" id="fgid"');

		$doc_id = $this->get_var('doc_id');
		
		if($doc_id == ''){
			$selected = $this->S['userdata']->pid;
		}else if($doc_id == 'all'){
			$selected = 'all';
		}else{
			$selected = $doc_id;
		}


	// Hanya memunculkan doc radiologi
		$sql_doc = "SELECT doc.nama, doc.pid FROM list_dokter doc 
							LEFT JOIN doctor_dept dep ON doc.empid = dep.empid
							WHERE (doc.is_dead OR doc.is_discharged) IS FALSE AND dep.did = 16
							ORDER BY doc.nama";
		$rs_doc = $base->dbQuery($sql_doc);
		$cb_doc = $rs_doc->getMenu2('doc_id', $selected, true, false, 0, 'class="textbox" id="doc_id"');

		$sql_group = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
		$rsr = $base->dbQuery($sql_group);
		$cbgroup = $rsr->GetMenu2('group_rad', $group_rad, true, false, 0, 'class="textbox" id="group_rad"');

		$tpl->assign(array(
              'TITLE' =>$base->getLang('Pencarian Data Radiologi'),
			  'CARI_PID' =>$base->getLang('No.Rekam Medis'),
			  'VCARI_PID' =>$this->get_var('pid'),
              'CARI_RM' =>$base->getLang('No.Registrasi'),
              'VCARI_RM' =>$this->get_var('nm_rm'),
              'CARI_ROMID' =>$base->getLang('No. Order / No. Foto'),
              'VCARI_ROMID' =>$this->get_var('romid'),
              'CARI_NAMA' =>$base->getLang('Nama Pasien'),
              'VCARI_NAMA' =>$this->get_var('name_real'),
			  'CB_TANGGAL' => $cbtgl,	
              'HIDDEN' => "<input type=hidden name=\"mod\" value=\"radiologi_search_order\"><input type=\"hidden\" name=\"cmd\" value=\"act_radiologi_search_order\">",
              'FIND' =>$base->getLang('Cari'),'SCARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
				'ECARI_TANGGAL'		=> $base->getLang('s/d'),
				'VSCARI_TANGGAL'		=> $stgl_order,
				'VECARI_TANGGAL'		=> $etgl_order,
		'KATEGORI'			=> $base->getLang('Kategori'),
		'CBSTATBILL'		=> $cbstatbill,
		'CBKAT'				=> $cbkat,
			'TYPE_REG'			=> $base->getLang('Jenis Registrasi'),
			'CBTYPE_REG'		=> $cbtypereg,
			'CBFG'		=> $cbfirm_gruop,
			'CB_DOC' => $cb_doc,
			'CB_GROUP_RAD' => $cbgroup,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	       function sub_act_radiologi_search_order($base)/*{{{*/
			{
				//if($this->S['userdata']->pid == 1) $base->db->debug = true;
				$tpl = $base->_get_tpl('radiologi_list_order_search_result.html');

				$is_excel = $this->get_var('is_excel');
				$is_print = $this->get_var('is_print');
				$status_bill = $this->get_var('status_bill', 'x');
				$is_inp = $this->get_var('is_inp');
				$fgid = $this->get_var('fgid');
				$doc_id = $this->get_var('doc_id');
				$cari = $this->get_var('Submit', '');
				$stanggal = $this->get_var('periode_tanggal', 't');

				$doc_id = $this->get_var('doc_id');
				$group_rad = $this->get_var('group_rad', '' ,'txt');
			
				if ($is_excel == 1) 
				{
					header('content-type: application/vnd.ms-excel');
					header('Content-Disposition: attachment; filename=radiologi_list_order_search_result.xls');
					$tpl = $base->_get_tpl('radiologi_list_order_search_result_prn.html');

					$filename 	= $base->kcfg['basedir']."/images/style.css";
					$fd 		= fopen ($filename, "r");
					$css 		= fread ($fd, filesize ($filename));
					fclose ($fd);

					$tpl->assign('PARAM','');
					$tpl->assign('STYLE.CSS', $css);

					$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
				} elseif ($is_print == 1)
					$tpl = $base->_get_tpl('radiologi_list_order_search_result_prn.html');

				$d = new DateParse ;
				$tpl->defineDynamicBlock('row');
				//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

				$rs_perawat = $base->dbQuery("SELECT nama FROM list_perawat lp WHERE (is_dead OR is_discharged) IS NOT TRUE");
				$cb_perawat = $rs_perawat->GetMenu2('perawat_name', null, true, false, 0, 'class="textbox" id="perawat_name"');
				//static
				$tpl->assign(array(
				'TITLE_RESULT'  => $base->getLang('Hasil Pencarian Data Radiologi'),
				'NO'            => $base->getLang('No'),
				'NO_RM'         => $base->getLang('No.Registrasi'),
				'RM'            => $base->getLang('No.RM'),
				'NO_REGISTRASI' => $base->getLang('No. Order / No. Foto'),
				'NAMA_PASIEN'   => $base->getLang('Nama Pasien'),
				'TGL_ORDER'     => $base->getLang('Tgl.Order'),
				'ORDER'        => $base->getLang('Order Oleh'),
				'CONF'        => $base->getLang('Konfirmasi Oleh'),
				'STATUS'        => $base->getLang('Status'),
				'KATEGORI'        => $base->getLang('Kategori'),
				
				'IMG1'			=> "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">",
				'ALT1'			=> $base->getLang('Lihat Hasil Radiologi'),
				'IMG2'			=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">",
				'ALT2'			=> $base->getLang('Edit Hasil Radiologi'),
				'IMG3'			=> "<img src=\"images/print.gif\" alt=\"".$base->getLang('Print Rincian Biaya Radiologi')."\" border=\"0\" align=\"absmiddle\">",
				'ALT3'			=> $base->getLang('Print Rincian Biaya Radiologi'),
				'IMG4'			=> "<img src=\"images/icon/bubble-jet-printer-icon.png\" alt=\"".$base->getLang('Print Hasil Pemeriksaan Ultrasonografi')."\" border=\"0\" align=\"absmiddle\">",
				'ALT4'			=> $base->getLang('Print Hasil Pemeriksaan Ultrasonografi'),
				'STATUS_BILL'	=> $base->getLang('Status Tagihan'),

				'CB_PERAWAT' => $cb_perawat,

	      'RANDOM_ID' => uniqid('',true),

				'SID'           => MYSID
				  ));

		  $pid = preg_replace("/\D/","",$this->get_var('pid'));
		  $regpid = preg_replace("/\D/","",$this->get_var('nm_rm'));
		  $regpid = $this->get_reg_id($base,$regpid);
		  $stgl_order = $this->get_var('stanggal_order',date('d-m-Y', strtotime('-1 month')));
		  $etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
	      $romid =@intval($this->get_var('romid'));
	      $name_real =strtolower($this->get_var('name_real'));
		$rgrid = $this->get_var('rgrid');

	      $addSQL = "";

	      if ($pid != '')
	      {$addSQL .= " AND c.pid = {$pid}";}
	      if ($regpid != '')
	      {$addSQL .= " AND a.regpid = '{$regpid}'";}
	      if ($romid != '')
	      {$addSQL .= " AND a.romid = {$romid}";}
	      if ($name_real != '')
	      {$addSQL .= " AND (LOWER(c.name_real) LIKE '%%{$name_real}%%' OR LOWER(b.nama_bebas) LIKE '%%{$name_real}%%')";}
	    
	    if ($status_bill != 'x') $addSQL .= " AND COALESCE(bb.is_closed, 'f') = '$status_bill'";
	    if ($is_inp !='')
	    {
	      if ($is_inp == 'z')
		$addSQL .= " AND b.current_dept_nr = 18";
	      elseif ($is_inp == 't')
		$addSQL .= " AND b.is_inpatient = 't'";
	      elseif ($is_inp == 'f')
		$addSQL .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
				elseif ($is_inp == 'm')
		$addSQL .= " AND b.current_dept_nr = 27";
	    }
	    if ($fgid == 0 && $fgid != '')
	      $addSQL .= " AND (b.ifirm_id IS NULL OR b.ifirm_id = 0)";
	    elseif ($fgid != '' && $fgid != 0)
	      $addSQL .= " AND ins.fgid = ".$fgid;

	    if($doc_id == 'all' || $doc_id == '') {
                        $addSQL .= "";
                } else {
                        $addSQL .= " AND a.tester_id = {$doc_id}";
                } 

     // if ($doc_id != '') $addSQL .= " AND a.tester_id = {$doc_id}";

		if($stanggal == 'x'){
			$ptgl = 'a.tgl_order';	
		}else{
			$ptgl = 'a.tgl_selesai';
		}
		if (($stgl_order != '') and ($etgl_order != '')) { 
			$addSQL .= " AND DATE(".$ptgl.") BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
		}

		if ($group_rad != '') {
			$addSQL .= " AND rs.rgrid = $group_rad";
		}

		if($cari == ''){
                     $addSQL = " AND 1=2";
                 }

		$sql = "SELECT a.romid, a.regpid, a.tgl_order, a.tgl_selesai AS status, a.status AS statuss, c.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_px, 
					DATE_PART('hour',a.tgl_order) || ':' || DATE_PART('minute',a.tgl_order) AS waktu, a.is_cito, d.name_real AS confirm_by,
					bb.status_bill, bb.is_closed, c.notif_wa,a.is_send_wa,fg.fgname,b.ifirm_id,a.is_sent_to_patient,TO_CHAR(a.sent_to_patient_time,'DD-MM-YYYY HH24:MI:SS') as jam_kirim_pasien,get_name(a.sent_to_patient_user) as user_kirim_pasien, a.receiver_type, a.receiver_name,rs.jenis_periksa,per.name_real as pemeriksa,COALESCE(ins.ifirm_name,'UMUM') as penjamin
          , a.tester_id
          -- PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] START
          , b.no_reg
          -- PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] END
          , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
          , (CASE
            WHEN bool_and(ay.signer_status = 1) THEN 2
            WHEN bool_or(ay.signer_status = 1) THEN 1
            WHEN ax.edid IS NOT NULL THEN 0
            ELSE -1
          END) AS esign_status, COALESCE(wa.sudah_kirim,0) AS is_send_wa_reg
				FROM radiologi_order_mst a
				LEFT JOIN person per ON (a.tester_id = per.pid)
				LEFT JOIN (SELECT a.romid, c.is_closed, (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill,a.rsid
					FROM radiologi_order a
					JOIN bill_patient_row b ON a.roid = b.bill_id AND b.bphid = 5
					JOIN radiologi_order_mst d ON (a.romid = d.romid)
					LEFT JOIN bill_patient c ON b.bpid = c.bpid
					WHERE  d.is_valid='t' AND d.tgl_selesai IS NOT NULL
					AND DATE(d.tgl_order) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."') 
					GROUP BY a.romid,a.rsid, c.is_closed, status_bill) bb ON a.romid = bb.romid
				LEFT JOIN radiologi_setup rs ON (bb.rsid = rs.rsid)
				LEFT JOIN person d ON a.konfirm_id = d.pid
        INNER JOIN regpatient b ON a.regpid=b.regpid
        INNER JOIN person c ON b.pid=c.pid
        LEFT JOIN insurance_firm ins ON ins.ifirm_id = b.ifirm_id
        LEFT JOIN firm_group fg ON ins.fgid = fg.fgid
        LEFT JOIN esign_document ax ON a.romid = ax.reff_id AND ax.source = 'radiologi'
        LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
        LEFT JOIN person az ON ay.pid = az.pid
	LEFT JOIN (SELECT regpid, 1 AS sudah_kirim FROM radiologi_order_mst WHERE is_send_wa = 1 GROUP BY regpid) wa ON wa.regpid = a.regpid
				WHERE a.is_valid='t' AND a.tgl_selesai IS NOT NULL AND a.status = 't' {$addSQL}
        GROUP BY a.romid, per.pid, bb.status_bill, bb.is_closed, b.regpid, c.pid, d.pid, fg.fgid, rs.rsid, ins.ifirm_id, ax.edid, ins.ifirm_id, fg.fgid, wa.sudah_kirim";

      if($regpid == '0') $regpid = '';
      if($romid == '0') $romid = '';

      //$sql .= " ORDER BY a.regpid";
	  $sql .= " ORDER BY tgl_order DESC";
      $rs = $base->DbQuery($sql);
		
	  //echo "<pre>".$sql."</pre>";
	  	
      $rss= $base->db->Execute($sql);
      $count_row= $rss->RecordCount();

      $p = new TeraNavbar($base);
		if ($is_excel == 1 || $is_print == 1)
			$rs = $base->dbQuery($sql);
		else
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

      $kosong = "<tr bgcolor=\"#EEEEEE\"><td align=\"center\" colspan=\"20\">".$base->getLang('Tidak ada data')." <font color=\"red\">".$regpid." ".$romid." ".$name_real."</font>..</td></tr> ";
      if($rs->EOF)
      {
        $tpl->assign(array(
                  'row' => '',
                  'KOSONG' =>$kosong
                  ));
      }

      $num = ($this->Q['row'])*20;
      $no='1';
      loadClass('modules.e_sign');
      $e_s = new e_sign($base, '_dummy');

      // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
      $ifirm_bpjs_list = array_filter(array_map('intval', explode(',', $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"))));
      // Grup otorisasi kirim WA hasil penunjang (dicari lewat description, id bisa beda antar RS)
      $autgid_send_wa = $base->dbGetOne("SELECT autgid FROM auth_group WHERE description = 'Otorisasi Kirim WA Hasil Penunjang'");
      $tpl->assign('VAUTGID_WA', $autgid_send_wa);
      // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END

      while(!$rs->EOF)
      {
        $tpl->assign('KOSONG','');

        	$is_send_wa = $rs->fields['is_send_wa'];

		$checkbox = '';

		//$adminPids = [1];
		 $datauser = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_resend_wa_blast'");
                        $userpids = array_map('intval', explode(',', $datauser));
		// tampilkan checkbox hanya jika belum pernah dikirim, atau jika user tertentu
		if ($is_send_wa == 0 || in_array($this->S['userdata']->pid, $datauser)) {
			$checkbox = "<input type='checkbox' class='wa_kann' value='".$rs->fields['regpid']."' name='wa_kan[".$rs->fields['regpid']."]'/>";
		}

        if($rs->fields['statuss'] != 'f'){
          $img = "<img src=\"images/icon/data_medis.gif\" title=\"Lihat Hasil Radiologi\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">";
          $status = "".$base->getLang('Selesai')."" ;
          $checkbox = "<input type='checkbox' class='wa_kann' value='".$rs->fields['regpid']."' name='wa_kan[".$rs->fields['regpid']."]'/>";
        }else{
          $img = "<img src=\"images/icon/data_medis.gif\" title=\"Lihat Hasil Radiologi\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">";
          $status = "".$base->getLang('Belum Selesai')."" ;
        }
        $vnama = $rs->fields['nama_px'];
		
		
		$romid=$rs->fields['romid'];
		
				$rs_user = $base->dbquery("SELECT e.name_real  as order
											FROM radiologi_order d, person e 
											WHERE d.create_id = e.pid AND
												  d.romid = ".$rs->fields['romid']." 
											LIMIT 1");
				
				$user_order = $rs_user->fields['order'];
				
		if($rs->fields['is_cito']=='t') $cito = '<font color="red"><b>[ CITO ]</b></font>';
		else $cito = '';
		
		//kusus laporan usg oleh erik
		//1. cek usg
		$jml_tusg = $base->dbgetone("select count(a.rsid)  
                    FROM  radiologi_order a LEFT JOIN bill_patient_row z ON (z.bill_id = a.roid AND z.bphid=5) 
                          ,regpatient b,person d ,radiologi_setup c,radiologi_order_mst e, radiologi_group f
                    WHERE a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid AND f.rgrid=c.rgrid 
                      AND c.rsid=a.rsid AND (lower(f.rad_group_name) like '%usg%' OR lower(c.jenis_periksa) LIKE '%usg%') AND a.romid = ".$rs->fields['romid']);
		if($jml_tusg>0){
			//erik edited 5 jan 2011
			$img_usg = 
			"<img src=\"images/icon/bubble-jet-printer-icon.png\" title=\"Lihat Hasil USG\" alt=\"".$base->getLang('Lihat Hasil USG')."\" border=\"0\" align=\"absmiddle\" onClick=\"popFullScreen_dgn_menubar('?mod=radiologi_result_usg&romid=".$rs->fields['romid']."&".MYSID."');return false;\" style=\"cursor : pointer;\">";
		}else{
			$img_usg = '';
		}
        //--------- end

		$checkbox_real = '';
    $color_real = '';
    if ($rs->fields['notif_wa'] != '')
    {
            $data_notif_wa = unserialize($rs->fields['notif_wa']);

            if ($data_notif_wa['is_kirim']['rad'] == 't')
            {
                    $checkbox_real = $checkbox;
                    $color_real = '#CCFFCC !important';
            }
    }
    // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
    // Pasien penjamin BPJS: checkbox pindah ke kolom Pilih WA JKN.
    // Setiap checkbox diberi penanda jenis penjamin agar pengiriman lintas JKN / non JKN bisa dicegah di sisi JS.
    $checkbox_jkn = '';
    $color_jkn = '';
    $is_penjamin_jkn = in_array((int)$rs->fields['ifirm_id'], $ifirm_bpjs_list);
    $attr_penjamin = " data-jenis-penjamin='".($is_penjamin_jkn ? 'jkn' : 'non')."' onclick='cek_cross_penjamin(this)'";
    $checkbox_real = str_replace("class='wa_kann'", "class='wa_kann'".$attr_penjamin, $checkbox_real);
    if ($is_penjamin_jkn)
    {
            $checkbox_jkn = $checkbox_real;
            $color_jkn = $color_real;
            $checkbox_real = '';
            $color_real = '';
    }
    // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END

    if($rs->fields['is_send_wa'] == 1){
            $is_send_wa = '<img src="images/ceklist.gif" style="margin-left:25px">';
    }

    		$pidEsign = array(1, -1175, $rs->fields['tester_id']);
		$dispEsign = 'none';		

    		if(in_array($this->S['userdata']->pid, $pidEsign)){
			$dispEsign = '';
		}

		$jam_kirim_pasien = $rs->fields['jam_kirim_pasien'];
		$user_kirim_pasien= $rs->fields['user_kirim_pasien']  ;
		// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] START
		$onclick_edit = '';
		if ($this->_is_hasil_edit_locked($base, $rs->fields['no_reg'], $rs->fields['romid'], $rs->fields['esign_status'], $rs->fields['is_send_wa_reg']))
		{
			$onclick_edit = 'onclick="alert(\'Hasil radiologi tidak dapat diedit karena hasil pemeriksaan telah dikirimkan kepada pasien.\');return false;"';
		}
		// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] END
		$tpl->assignDynamic('row',array(
			'VCHECKBOX'     => $checkbox_real,
      'VCOLORREAL'    => $color_real,
      // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] START
      'VCHECKBOX_JKN'  => $checkbox_jkn,
      'VCOLORREAL_JKN' => $color_jkn,
      // PF-251329-TC109974-Pembuatan_autorisasi_pada_pengiriman_WA_portal_pasien_di_cari_hasil_penunjang_(lab_dan_rad)[AI] END
      'SUDAHSENDWA' 	=> ($rs->fields['is_send_wa'] != 1) ? '' : $is_send_wa,
		'VNO' 			=> 	$no+$num,
		'VNO_RM'    	=>	$this->get_admit_id($rs->fields['regpid']),
    'PID'       =>  $rs->fields['pid'],
		'REGPID' 		=>	$rs->fields['regpid'],
		'VNO_REGISTRASI'  => $this->get_admit_key($romid),//$this->get_admit_id($rs->fields['romid']),
		'VRM'    =>	$this->get_medical_record_id($rs->fields['pid']),
		'VNAMA_PASIEN'   =>	$vnama.' '.$cito,
		//'VTGL_ORDER'    =>	$d->dbtstamp2string($rs->fields['order_date']),						  
		'VTGL_ORDER'    =>	$d->dbtstamp2string($rs->fields['tgl_order'])." ".$rs->fields['waktu'],
		'VORDER'		=> $user_order ,
		'VPEMERIKSA'            => $rs->fields['pemeriksa'],
		'VCONF'			=> $rs->fields['confirm_by'],
		'IMG_DETAIL' 	=> $img,
		'IMG_EDIT' 		=> "<img src=\"images/icon/note.gif\" title=\"Edit Hasi Radiologi\" alt=\"Edit ".$base->getLang('Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">",
		'VSTATUS'   	=> $status.'<br>('.$d->dbtstamp2string(date('Y-m-d', strtotime($rs->fields['status']))).' '.date('H:i', strtotime($rs->fields['status'])).')',
		'VSTATUS_BILL'	=> $rs->fields['status_bill'],
		'IMG_PRINT'		=> "<img src=\"images/print.gif\" title=\"Rincian Biaya Radiologi\" alt=\"".$base->getLang('Rincian Biaya Radiologi')."\" border=\"0\" align=\"absmiddle\" width=\"16px\">",
		'lap_usg_only'	=> $img_usg,
		'VKATEGORI'		=> $rs->fields['rad_group_name'],
		'VPEMERIKSAAN'=> $rs->fields['jenis_periksa'],
		'V_ROMID'		=> $rs->fields['romid'],
		'V_ROID'		=> $rs->fields['roid'],
		'VREGPID'		=> $rs->fields['regpid'],
	//OTORISASINYA DIILANGIN KATANYA	'ONCLICK'		=> $rs->fields['statuss'] == 't' ? 'onclick="otorisasi(\''.$rs->fields['regpid'].'_'.$rs->fields['romid'].'\');return false;"' : '',
		'VDISPESIGN'		=> $dispEsign,
		// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] START
		'ONCLICK'		=> $onclick_edit,
		// PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] END
		'VPEN'  			=> $rs->fields['penjamin'],// == '' ? '<font><b>UMUM</b></font>' : '<font><b>'.$rs->fields['fgname'].'</b></font><br>'.$this->get_firm_name_by_reg($base, $rs->fields['regpid']),
		'DISPSENTTO_PATIENT'	=> ($rs->fields['is_sent_to_patient']=='t')?"style='display:none;'":'',	
		'VSTATUS_SENT'							=> ($rs->fields['is_sent_to_patient']=='t')
			? "Hasil Sudah Di Berikan Ke ({$rs->fields['receiver_type']}) {$rs->fields['receiver_name']} Pada $jam_kirim_pasien Oleh $user_kirim_pasien"
			: 'Hasil Belum Di Berikan Ke Pasien',
    'VSTATUS_ESIGN' => $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
    'VDATA_ESIGN' => $rs->fields['esign_status'].'|'.$rs->fields['tester_id'].'|'.$rs->fields['data_signer'],
    'VPID' => $rs->fields['pid'],
	));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $no++;
      }

			$tpl->assign(array(
				'VUSERID_ESIGN' => $this->S['userdata']->pid,
			));

      $this->tpl = $tpl;
		}/*}}}*/ 


	function sub_penggunaan_film($base)/*{{{*/
	{
		$this->sub_param_report2($base);
		$tpl = $base->_get_tpl('radiologi_penggunaan_film.html');
		$tpl->assign('PARAM',$this->tpl,'template');

		$tpl->defineDynamicBlock('row');
		
		$tpl->Assign(array(
			'TITLE_LIST_ORDER'  => $base->getLang('List Penggunaan Film'),
			'KOSONG'            => '',
			'NO_ORDER' => $base->getLang('No. Order'),
			'TGL_ORDER' => $base->getLang('Tgl.Order'),
			'NO_RM' => $base->getLang('No. RM'),
			'NM_PASIEN' => $base->getLang('Nama Pasien'),
			'JNS_PASIEN' => $base->getLang('Jenis Kedatangan'),
			'JNS_PE'=> $base->getLang('Jenis Pemeriksaan'),
			'RGN'		=> $base->getLang('Ruang'),
			'DRP'		=> $base->getLang('Dokter Pemeriksa'),
			'LIST_ORDER_RADIOLOGI_HARIAN'=> $base->getLang('LIST PENGGUNAAN FILM RADIOLOGI'),
			'LIHAT'=> $base->getLang('Lihat'),
			'KATEGORI'=> $base->getLang('KATEGORI'),
			'Dokter_Pengirim'=> $base->getLang('Dokter Pengirim'),
			'Perioda_Tanggal'=> $base->getLang('Perioda Tanggal'),
			'Kategori'=> $base->getLang('Kategori'),
			'Pemeriksaan'=> $base->getLang('Pemeriksaan'),
			'Lihat'		=>$base->getLang('lihat'),
			'Dengan Bahan Kontras'=> $base->getLang('Dengan Bahan Kontras'),
			'Tanpa Bahan Kontras'	=> $base->getLang('Tanpa Bahan Kontras'),
			'Jumlah Film'	=> $base->getLang('Jumlah Film'),
		));
			
	    $d = $this->get_var('d',date('d'));
  		$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
	    $d2 = $this->get_var('d2',date('d'));
  		$m2 = $this->get_var('m2',date('m'));
    	$y2 = $this->get_var('y2',date('Y'));
		$bhn= $this->get_var('bhn');
		$kontras[1] = 't';
		$kontras[2] = 'f';
		$rgrid = $this->get_var('rgrid');

			$sql = "SELECT 	a.*
							,CASE WHEN c.pid<>0 THEN c.name_real||' '||c.name_marga ELSE b.nama_bebas END as nama,
							c.pid,d.jenis_periksa
							,f.rad_group_name
							,(CASE WHEN b.referrer_internal_dr<>0 AND b.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(b.referrer_internal_dr))
							 WHEN b.referrer_name IS NOT NULL THEN
								  b.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim,d.jml_film as rsjml_film,e.jml_film as rojml_film
					FROM 	radiologi_order_mst a, regpatient b, person c,radiologi_setup d,radiologi_order e,radiologi_group f
					WHERE 	a.regpid=b.regpid AND b.pid=c.pid AND date(a.tgl_order)>=date('$y-$m-$d') AND date(a.tgl_order)<=date('$y2-$m2-$d2')
							AND a.romid=e.romid AND e.rsid=d.rsid AND d.rgrid=f.rgrid AND a.is_valid='t'";
			//$sql .= ($bhn!='')?" AND d.is_kontras='".$kontras[$bhn]."'" : '';
			//$sql .= ($rgrid!='') ? " AND d.rgrid=".$rgrid : '';
			$sql .=	" ORDER BY a.romid DESC";#echo $sql;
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
				$tpl->assign('row','');
			}

			$dp = new dateparse;
			$bgcol[0] = "#F1F1F1";
			$bgcol[1] = "#FFFFFF";
			$i = 1;
			$no = 1;
			$romid='';
			while (!$rs->EOF)
			{
				$i++;
				$col = $i%2;
				$jml_film = ($rs->fields['rojml_film']=='')?$rs->fields['rsjml_film']:$rs->fields['rojml_film'];
				if($romid!=$rs->fields['romid'])
				{
					$inap = $base->dbGetOne("SELECT b.name_short FROM regpatient a,department b WHERE a.current_dept_nr=b.did AND a.regpid={$rs->fields['regpid']}");

					$dok = ($rs->fields['tester_id']!='')?'Dr '.$base->dbGetOne("SELECT name_real||' '||name_marga as nama FROM person WHERE pid={$rs->fields['tester_id']}"):'';

					$tpl->assignDynamic('row', array(
						'VNO'		   => $no,
						'VNO_ORDER'    => $this->get_admit_key($rs->fields['romid']),
						'VTGL_ORDER'   => $dp->dbtstamp2stringlong($rs->fields['tgl_order']),
						'VNO_RM'       => $this->get_medical_record_id($rs->fields['pid']),
						'VNM_PASIEN'   => $rs->fields['nama'],
						'VGROUP'		=> $rs->fields['rad_group_name'],
						'VRGN'				 => $inap,
						'VDRP'				 => $dok,
						'PRT'          => '-'.$rs->fields['jenis_periksa'],
						'VPRJK'			=> $rs->fields['dokter_pengirim'],
						'VJML' 	=> $jml_film,
						'BGCOLOR'      => $bgcol[$col],
					));
					$no++;
				}else{
					$tpl->assignDynamic('row', array(
						'VNO'		   => '',
						'VNO_ORDER'    => '',
						'VTGL_ORDER'   => '',
						'VNO_RM'       => '',
						'VNM_PASIEN'   => '',
						'VGROUP'		=> '',
						'VRGN'		 	=> '',
						'VDRP'			=> '',
						'PRT'          => '-'.$rs->fields['jenis_periksa'],
						'BGCOLOR'      => $bgcol[$col],
					));
				}
				
				$romid=$rs->fields['romid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
			$this->tpl = $tpl;
	}/*}}}*/


	function sub_param_report2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('radiologi_param2.html');
		$dp= new dateparse;
		$d = $this->get_var('d',date('d'));
  		$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
		$d2 = $this->get_var('d2',date('d'));
  		$m2 = $this->get_var('m2',date('m'));
    	$y2 = $this->get_var('y2',date('Y'));
		
		// group radiologi
		$rgrid = $this->get_var('rgrid');
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('rgrid',$rgrid,true,false,0,'class="textbox"');
			
	    $tpl->Assign(array(
			'DAYS'   => $dp->get_combo_option_date($d),
			'MONTHS' => $dp->get_combo_option_month_long($m),
			'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'DAYS2'   => $dp->get_combo_option_date($d2),
			'MONTHS2' => $dp->get_combo_option_month_long($m2),
			'YEARS2'  => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'BHN'	  => $this->get_var('bhn',0),
			'VGROUP'	=> $cb_rgrid,
		));

		$this->tpl = $tpl;
	}/*}}}*/
		
		
	//mod radiologi_report, cmd=daily_report
	function sub_daily_report($base)/*{{{*/
	{	
	   //	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('is_excel');
		$is_print = $this->get_var('is_print');
		$mod = $this->get_var('mod');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=radiologi_lap_harian.xls');
			$tpl = $base->_get_tpl('radiologi_list_order_daily.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('PARAM','');
			$tpl->assign('STYLE.CSS'	, $css);
		} elseif ($is_print == 1) 
		{
			$tpl = $base->_get_tpl('radiologi_list_order_daily_prn.html');
		}else{
			$this->sub_param_report($base);
			$tpl = $base->_get_tpl('radiologi_list_order_daily.html');
			$tpl->assign('PARAM',$this->tpl,'template');
		}
		$tpl->defineDynamicBlock('row');
		
		#$link_excel = '?mod=radiologi_no_header&cmd=daily_report&dolist=yes&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&jam='.$this->get_var('jam').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&jam2='.$this->get_var('jam2').'&rgrid='.$this->get_var('rgrid').'&bhn='.$this->get_var('bhn');
		$link_excel = '?mod=radiologi_no_header&cmd=daily_report&dolist=yes&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&rgrid='.$this->get_var('rgrid').'&bhn='.$this->get_var('bhn');
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
		$tpl->assign(array(
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		));

		$ifirm_id = $this->get_var('ifirm_id');
		$sqlp = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsp = $base->dbQuery($sqlp);

		$hcid = $this->get_var('hcid');
		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_aktif, 'f') IS TRUE AND hcid <> 0 ORDER BY hcid";
		$rsc = $base->dbQuery($sqlc);

		$did = $this->get_var('did');
		$sql = "SELECT name_formal, did FROM department WHERE is_dept_list IN ('2', '3') AND is_del = FALSE AND is_inactive = FALSE ORDER BY name_formal";
		$rsd  = $base->dbQuery($sql);

		$room_id = $this->get_var('room_id');
		$sql = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE 1 = 1 $addSQL GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsr  = $base->dbQuery($sql);
		
		$addSql2 = '';
		$referrer_dr = $this->get_var('referrer_dr');
		$addSql2 .= ($referrer_dr!='') ? " and aa.dokter_pengirim ilike '$referrer_dr%'" : "" ;
		 
		$perujuk_txt = $this->get_var('perujuk_txt');
		$addSql2 .= ($perujuk_txt!='') ? " and aa.dokter_pengirim ilike '%$perujuk_txt%'" : "" ;

		// $jenis_id = $this->get_var('jenis_id');
		// $sql = "SELECT 'ALL' AS jenis , 0 AS jenis_id UNION ALL
		// 		SELECT 'Rawat Inap' AS jenis , 1 AS jenis_id UNION ALL 
		// 		SELECT 'Rawat Jalan' AS jenis, 2 AS jenis_id UNION ALL
		// 		SELECT 'OTC' AS jenis, 3 AS jenis_id
		// 		"
		// $rsj = $base->dbQuery($sql);
	  
		$tpl->Assign(array(
		'mod'				=> $mod,
		'TITLE_LIST_ORDER'  => $base->getLang('List Order Radiologi'),
		'KOSONG'            => '',
		'NO_ORDER' 			=> $base->getLang('No. Order / No. Foto'),
		'TGL_ORDER' 		=> $base->getLang('Tgl.Order'),
		'NO_RM' 			=> $base->getLang('No. RM'),
		'NM_PASIEN' 		=> $base->getLang('Nama Pasien'),
		'JNS_PASIEN' 		=> $base->getLang('Jenis Kedatangan'),
		'JNS_PE'			=> $base->getLang('Jenis Pemeriksaan'),
		'RGN'				=> $base->getLang('Ruang'),
		'DRP'				=> $base->getLang('Dokter Pemeriksa'),
		'LIST_ORDER_RADIOLOGI_HARIAN'=> $base->getLang('DAFTAR KUNJUNGAN HARIAN RADIOLOGI'),
		'LIHAT'				=> $base->getLang('Lihat'),
		'KATEGORI'			=> $base->getLang('KATEGORI'),
		'Dokter_Pengirim'	=> $base->getLang('Dokter Pengirim'),
		'Perioda_Tanggal'	=> $base->getLang('Periode Tanggal'),
		'Kategori'			=> $base->getLang('Kategori'),
		'Pemeriksaan'		=> $base->getLang('Pemeriksaan'),
		'BAHAN'				=> $base->getLang('Bahan'),
		'Lihat'				=>$base->getLang('lihat'),
		'Dengan Bahan Kontras'	=> $base->getLang('Dengan Bahan Kontras'),
		'Tanpa Bahan Kontras'	=> $base->getLang('Tanpa Bahan Kontras'),
		'Jml_Film' 			=> $base->getLang('Jumlah Film'),
		'PENJAMIN' 			=> $base->getLang('Penjamin'),
		'CBFIRM' 			=> $rsp->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
		'CLASS' 			=> $base->getLang('Kelas'),
		'CBCLASS' 			=> $rsc->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
		'DEPT' 				=> $base->getLang('Bagian'),
		'CBDEPT'			=> $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
		'ROOM' 				=> $base->getLang('Ruangan'),
		'CBROOM'			=> $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"'),
		'TOTAL'				=> $base->getLang('TOTAL'),
		// 'CBJENIS'			=> $rsj->getMenu2('jenis_id',$jenis_id,true,false,0,'class="textbox" id="jenis_id"'),
		));
			
	    $d  = $this->get_var('d',date('d'));
  		$m  = $this->get_var('m',date('m'));
    	$y  = $this->get_var('y',date('Y'));
	    $d2 = $this->get_var('d2',date('d'));
  		$m2 = $this->get_var('m2',date('m'));
    	$y2 = $this->get_var('y2',date('Y'));
		$bhn= $this->get_var('bhn');
		#$var_date = explode(':', $this->get_var('jam',date('H:i')));
		#$var_date2 = explode(':', $this->get_var('jam2',date('H:i')));
		$jam = $this->get_var('jam', date('H:i'));
		$jam2 = $this->get_var('jam2', date('H:i'));
		$kontras[1] = 't';
		$kontras[2] = 'f';
		$rgrid = $this->get_var('rgrid');
		$rsid = $this->get_var('rsid');

		$sql = "
		SELECT 	a.*
						,CASE WHEN c.pid<>0 THEN 
						COALESCE(c.name_real, '')||' '||COALESCE(c.name_marga, '') 
						ELSE b.nama_bebas END as nama,
						c.pid,
						(CASE WHEN c.pid<>0 THEN c.sex ELSE b.sex_bebas END) as jenis_kelamin, d.jenis_periksa
						,f.rad_group_name
						,(CASE 
							WHEN (select data from configs_rs where confname='ifirm_bpjs') = b.ifirm_id::TEXT THEN
								(select 'Faskes : '||' '||nmprovider from verifikasi_bpjs where regpid=b.regpid)
							WHEN b.referrer_internal_dr<>0 AND b.referrer_internal_dr IS NOT NULL THEN
								'Dalam RS : '||get_doctor_name(b.referrer_internal_dr)
							WHEN b.referrer_name IS NOT NULL AND b.referrer_name <> '' THEN
							  'Luar RS : '||b.referrer_name
							ELSE
							  'Keinginan Sendiri'
						 END 
						 ) AS dokter_pengirim,d.jml_film as rsjml_film,e.jml_film as rojml_film,e.jenis_film as jenis_film
						-- ,(select i.ifirm_name from insurance_firm i where i.ifirm_id=b.ifirm_id) as penjamin
						 , (CASE 
						 			WHEN b.ifirm_id IS NULL THEN 'UMUM' 
									 ELSE i.ifirm_name
						 		END) as penjamin
						--,(select i.ifirm_name from insurance_firm i where i.ifirm_id=g.ifirm_id) as penjamin
						, (g.amount+g.potongan) AS tagihan, a.status
						 ,b.is_inpatient, get_room_name(b.current_bed_nr) room_ranap
				FROM radiologi_order_mst a
				JOIN regpatient b ON a.regpid = b.regpid
			    LEFT JOIN vhotel_allbed h ON b.current_bed_nr = h.hbid
			    JOIN person c ON b.pid = c.pid
			    JOIN radiologi_order e ON a.romid = e.romid
			    JOIN radiologi_setup d ON e.rsid = d.rsid
			    JOIN radiologi_group f ON d.rgrid = f.rgrid
			    LEFT JOIN bill_patient_row g ON e.roid = g.bill_id AND g.bphid = 5
			    LEFT JOIN insurance_firm i ON b.ifirm_id = i.ifirm_id
				WHERE  
						-- AND date(a.tgl_order)>=date('$y-$m-$d') AND date(a.tgl_order)<=date('$y2-$m2-$d2')
						--AND to_char(a.tgl_order,'YYYY-MM-DD HH24:MI')::timestamp BETWEEN '$y-$m-$d $var_date[0]:$var_date[1]'::timestamp AND '$y2-$m2-$d2 $var_date2[0]:$var_date2[1]'::timestamp
						--AND to_char(a.tgl_order,'YYYY-MM-DD HH24:MI')::timestamp BETWEEN '$y-$m-$d $jam'::timestamp AND '$y2-$m2-$d2 $jam2'::timestamp
						DATE(a.tgl_order) BETWEEN '$y-$m-$d' AND '$y2-$m2-$d2'
						AND a.is_valid='t'";
		$sql .= ($bhn!='')?" AND d.is_kontras='".$kontras[$bhn]."'" : '';
		$sql .= ($rgrid!='') ? " AND d.rgrid=".$rgrid : '';
		$sql .= ($rsid!='') ? " AND e.rsid=".$rsid : '';
		#$sql .= ($ifirm_id) ? " AND b.ifirm_id = ".$ifirm_id : '';
		$sql .= ($ifirm_id) ? " AND g.ifirm_id = ".$ifirm_id : '';
		$sql .= ($hcid) ? " AND h.hcid = ".$hcid : '';
		$sql .= ($did) ? " AND b.current_dept_nr = ".$did : '';
		$sql .= ($room_id) ? " AND h.room_prefix = '$room_id'": '';
		$sql .=	" ORDER BY a.romid DESC";
		
		$sql = "select * from (
			    $sql
			)aa
			where 1=1
			    $addSql2";
		
		// echo '<pre>'.$sql.'</pre>';
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		if ($is_excel == 1 || $is_print == 1) 
		{
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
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
		}
		
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}

		$dp = new dateparse;
		$bgcol[0] = "#F1F1F1";
		$bgcol[1] = "#FFFFFF";
		$i = 1;
	
		$no = 1;
		$romid='';

	/*	$jumlah_pasien = $base->dbgetone("SELECT count(a.*) FROM radiologi_order_mst a JOIN regpatient b on a.regpid = b.regpid where date(a.tgl_order) between '$y-$m-$d' AND '$y2-$m2-$d2' and a.is_valid = 't'");

		$tpl->assign('VJUMLAH_PASIEN',$jumlah_pasien);
		*/
		/*$sqla = "SELECT count(a.*)
						
				FROM 	radiologi_order_mst a, regpatient b
				LEFT JOIN vhotel_allbed h ON (b.current_bed_nr = h.hbid), person c,radiologi_setup d,radiologi_order e
				LEFT JOIN bill_patient_row g ON (e.roid = g.bill_id AND g.bphid = 5), radiologi_group f
				WHERE 	a.regpid=b.regpid AND b.pid=c.pid 
						-- AND date(a.tgl_order)>=date('$y-$m-$d') AND date(a.tgl_order)<=date('$y2-$m2-$d2')
						--AND to_char(a.tgl_order,'YYYY-MM-DD HH24:MI')::timestamp BETWEEN '$y-$m-$d $var_date[0]:$var_date[1]'::timestamp AND '$y2-$m2-$d2 $var_date2[0]:$var_date2[1]'::timestamp
						--AND to_char(a.tgl_order,'YYYY-MM-DD HH24:MI')::timestamp BETWEEN '$y-$m-$d $jam'::timestamp AND '$y2-$m2-$d2 $jam2'::timestamp
						AND DATE(a.tgl_order) BETWEEN '$y-$m-$d' AND '$y2-$m2-$d2'
						AND a.romid=e.romid AND e.rsid=d.rsid AND d.rgrid=f.rgrid AND a.is_valid='t'";

		$sqla .= ($bhn!='')?" AND d.is_kontras='".$kontras[$bhn]."'" : '';
		$sqla .= ($rgrid!='') ? " AND d.rgrid=".$rgrid : '';
		$sqla .= ($rsid!='') ? " AND e.rsid=".$rsid : '';
		$sqla .= ($ifirm_id) ? " AND b.ifirm_id = ".$ifirm_id : '';
		$sqla .= ($hcid) ? " AND h.hcid = ".$hcid : '';
		$sqla .= ($did) ? " AND b.current_dept_nr = ".$did : '';
		$sqla .= ($room_id) ? " AND h.room_prefix = '$room_id'": '';*/

		$sqla = "SELECT COUNT(aa.jenis_periksa) AS jml
				FROM (SELECT * FROM ($sql) a) aa";
		$jumlah_pasien = $base->dbgetone($sqla);
		$tpl->assign('VJUMLAH_PASIEN',$jumlah_pasien);

		$sqlpd = "SELECT COUNT(x.patient_name) AS jml
				FROM (SELECT (a.nama || '-' || a.pid) AS patient_name, DATE(a.tgl_order) AS order_date
					FROM ($sql) a
					GROUP BY patient_name, order_date) x";
		$jumlah_pasien_per_day = $base->dbGetOne($sqlpd);
		$tpl->assign('VJUMLAH_PASIEN_PER_DAY', $jumlah_pasien_per_day);

		while (!$rs->EOF)
		{
			$i++;
			$col = $i%2;
			$jenis_film = $base->dbGetone("SELECT jenis_film FROM mst_jenis_film WHERE mjfid = ".@intval($rs->fields['jenis_film']));
			$jml_film = ($rs->fields['rojml_film'] == '') ? $rs->fields['rsjml_film'] : $rs->fields['rojml_film'];
			$jml_film = ($jenis_film == '') ? '' : $jenis_film.' : '.$jml_film;
			$jml_film = ($rs->fields['status'] == 't') ? $jml_film : '-';
			
			if($rs->fields['is_inpatient']=='t') {
				$ruang_ranap= "<br>(".$rs->fields['room_ranap'].")";
			} else {
				$ruang_ranap='';
			}

			if($romid!=$rs->fields['romid'])
			{
				$inap = $base->dbGetOne("SELECT b.name_short FROM regpatient a,department b WHERE a.current_dept_nr=b.did AND a.regpid={$rs->fields['regpid']}");
				$dok = ($rs->fields['tester_id']!='')?'Dr '.$base->dbGetOne("SELECT name_real as nama FROM person WHERE pid={$rs->fields['tester_id']}"):'';
                
				$tpl->assignDynamic('row', array(
				'VNO'		   => $no,
				'VNO_ORDER'    => $this->get_admit_key($rs->fields['romid']),
				'VTGL_ORDER'   => $dp->dbtstamp2stringlong($rs->fields['tgl_order']),
				'VNO_RM'       => $this->get_medical_record_id($rs->fields['pid']),
				'VNM_PASIEN'   => $rs->fields['nama'],
				'VGROUP'	   => $rs->fields['rad_group_name'],
				'VRGN'		   => $inap.$ruang_ranap,
				'VDRP'		   => $dok,
				'PRT'          => '-'.$rs->fields['jenis_periksa'],
				'VPRJK'		   => $rs->fields['dokter_pengirim'],
				'BGCOLOR'      => $bgcol[$col],
				'VJMLFILM'     => $jml_film,
				'VPENJAMIN'     => $rs->fields['penjamin'],
				'VTAG'    	   => $this->format_money($base, $rs->fields['tagihan'], false, 2),
				));
				$no++;
				$count_row = $count_row++;
			}else{
				$tpl->assignDynamic('row', array(
				'VNO'		   => '',
				'VNO_ORDER'    => '',
				'VTGL_ORDER'   => '',
				'VNO_RM'       => '',
				'VNM_PASIEN'   => '',
				'VGROUP'	   => '',
				'VRGN'		   => '',
				'VDRP'		   => '',
				'VPENJAMIN'	   => '',
				'PRT'          => '-'.$rs->fields['jenis_periksa'],
				'BGCOLOR'      => $bgcol[$col],
				'VJMLFILM'     => $jml_film,
				'VTAG'    	   => $this->format_money($base, $rs->fields['tagihan'], false, 2),
				));
				$count_row = $count_row--;
			}
			$romid=$rs->fields['romid'];

			$tot_amount += $rs->fields['tagihan'];

			$tpl->parseConcatDynamic('row');			
			$rs->moveNext();
		}

		$tpl->assign('VTOTAL', $this->format_money($base, $tot_amount, false, 2));
		
		//echo $count_row;			

		$this->tpl = $tpl;
	}/*}}}*/
/// ary 6/1/2004==
		function sub_param_report($base)/*{{{*/
		{
			$mod = $this->get_var('mod','radiologi_report');
			$tpl = $base->_get_tpl('rad_rep_daily.html');
			$dp= new dateparse;
			$d = $this->get_var('d',date('d'));
  			$m = $this->get_var('m',date('m'));
    		$y = $this->get_var('y',date('Y'));
			$d2 = $this->get_var('d2',date('d'));
  			$m2 = $this->get_var('m2',date('m'));
    		$y2 = $this->get_var('y2',date('Y'));
			$var_date = explode(':', $this->get_var('jam',date('H:i')));
			$var_date2 = explode(':', $this->get_var('jam2',date('H:i')));
			$referrer_dr = $this->get_var('referrer_dr');
			$perujuk_txt = $this->get_var('perujuk_txt');

			// group radiologi
			$rgrid = $this->get_var('rgrid');
			$sql = "SELECT rad_group_name,rgrid FROM radiologi_group order by rad_group_name";
			$rsg  = $base->dbquery($sql);
			$cb_rgrid = $rsg->getmenu2('rgrid',$rgrid,true,false,0,'class="textbox"');

			$rsid = $this->get_var('rsid');
			$sql = "SELECT jenis_periksa, rsid FROM radiologi_setup WHERE is_active = 't' ORDER BY jenis_periksa";
			$rsp  = $base->dbQuery($sql);
			$cb_rsid = $rsp->getMenu2('rsid', $rsid, true, false, 0, 'class="textbox" id="rsid"');
			
			$sql_perujuk = "select * from (
						SELECT 'Dalam RS' txt, 'Dalam RS' id UNION ALL
						SELECT 'Luar RS' txt, 'Luar RS' id UNION ALL
						SELECT 'Keinginan Sendiri' txt, 'Keinginan Sendiri' id UNION ALL
						SELECT 'Faskes' txt, 'Faskes' id 
					) aa";
			$rs_perujuk = $base->dbQuery($sql_perujuk);
			$cb_perujuk = $rs_perujuk->getMenu2('referrer_dr',$referrer_dr,true,false,0, 'id="referrer_dr" ');
			
			$tpl->Assign(array(
			'DAYS'   => $dp->get_combo_option_date($d),
			'MONTHS' => $dp->get_combo_option_month_long($m),
			'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'DAYS2'   => $dp->get_combo_option_date($d2),
			'MONTHS2' => $dp->get_combo_option_month_long($m2),
			'YEARS2'  => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'BHN'	  => $this->get_var('bhn',0),
			'VGROUP'	=> $cb_rgrid,
			'VTEST'	=> $cb_rsid,
			'VJAM'	    =>	($this->get_var('jam', ($var_date[0] . ':' . $var_date[1]))=='')?date("H:i"):$this->get_var('jam', ($var_date[0] . ':' . $var_date[1])),
			'VJAM2'	    =>	($this->get_var('jam2', ($var_date2[0] . ':' . $var_date2[1]))=='')?date("H:i"):$this->get_var('jam2', ($var_date2[0] . ':' . $var_date2[1])),		
			'CB_PERUJUK'	=> $cb_perujuk,
			'PERUJUK_TXT'	=> $perujuk_txt,	
			));

			$this->tpl = $tpl;
		}/*}}}*/

	function sub_item_report($base)/*{{{*/
	{
		//$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=radiologi_item_report_excel.xls');
			$tpl = $base->_get_tpl('radiologi_item_report_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('radiologi_item_report.html');
		}
		$tpl->defineDynamicBlock('row');
		$rgrid = $this->get_var('rgrid');
		$is_inpatient = $this->get_var('is_inpatient');

		$dp= new dateparse;
	    $d1 = $this->get_var('d',date('d'));
  		$m1 = $this->get_var('m',date('m'));
    	$y1 = $this->get_var('y',date('Y'));
	    $d2 = $this->get_var('d2',date('d'));
  		$m2 = $this->get_var('m2',date('m'));
    	$y2 = $this->get_var('y2',date('Y'));	

    	if($this->get_var('jenis_rsid') != '')
    	{
    		$add_sql = "AND a.rsid = '".$this->get_var('jenis_rsid')."'";
    	}

		$sql = "SELECT 	b.jenis_periksa,b.rsid,count(a.roid) as jml,a.tester_id
				FROM 	radiologi_order a,radiologi_setup b,regpatient c
				WHERE 	a.rsid=b.rsid
						AND date(a.tgl_order) BETWEEN '$y1-$m1-$d1' AND '$y2-$m2-$d2'
						$add_sql
						AND a.regpid=c.regpid";
		$sql .= ($rgrid!='')? " AND b.rgrid=".$rgrid : "";
		
		if($is_inpatient == '18')		
			$sql .= " AND c.current_dept_nr = 18 ";
		else
			$sql .= ($is_inpatient!='')? " AND c.current_dept_nr <> 18 AND c.is_inpatient='".$is_inpatient."'" : "";
		
		$sql .= " GROUP BY b.rsid,b.jenis_periksa,a.tester_id";



		
        //echo $sql;
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		$tgl=''.$base->getLang('Tanggal').' '.$d1.'-'.$m1.'-'.$y1.' '.$base->getLang('Sampai Tanggal').' '.$d2.'-'.$m2.'-'.$y2;
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=laporan_peminjaman&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
			$i = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while (!$rs->EOF)
			{
				 $cito=$base->dbGetOne("SELECT count(a.roid) as jml_cito
                            				FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                            				WHERE a.rsid=b.rsid AND a.romid=c.romid AND date(a.tgl_order)>='$y1-$m1-$d1' AND date(a.tgl_order)<='$y2-$m2-$d2' AND c.is_cito='t' AND b.rsid='{$rs->fields['rsid']}'
                            				GROUP BY b.rsid,b.jenis_periksa");
				$elec=$rs->fields['jml']-$cito;
				$cito=$rs->fields['jml']-$elec;
				$tpl->assignDynamic('row',array(
				'VNO'		=> $i+$num,
				'VBG'		=> (($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VJNS'		=> $rs->fields['jenis_periksa'],
				'VHRG'		=> $rs->fields['harga'],
				'VDOK'		=> ($rs->fields['tester_id']!='')?$this->_get_doctor_name($base,$rs->fields['tester_id']):'',
				'VJML'		=> $rs->fields['jml'], 
                'Harga'    => '0',
                'VRSID'		=> $rs->fields['rsid'],
                'TGL1'		=> $y1.'-'.$m1.'-'.$d1,
                'TGL2'		=> $y2.'-'.$m2.'-'.$d2,
                'VTESTER'  => $rs->fields['tester_id'],
                                                
				'VCI'		=> $cito,
				'VEL'		=> $elec,
				'VF2'		=> '',
				'VHARGA'	=> '',
				));
				$i++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		if($is_inpatient=='f') $select_f = 'SELECTED';
		if($is_inpatient=='t') $select_t = 'SELECTED';
		if($is_inpatient=='18') $select_18 = 'SELECTED';
		
		// group radiologi
		$sql = "SELECT rad_group_name,rgrid FROM radiologi_group";
		$rs  = $base->dbquery($sql);
		$cb_rgrid = $rs->getmenu2('rgrid',$rgrid,true,false,0,'class="textbox"');
		$mod = $this->get_var('mod','radiologi_report');
		
		$save_to_excel = '<input type="button" class="btn btn-default" value = "Simpan Ke Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&rgrid='.$this->get_var('rgrid').'&button=Lihat&is_excel=1&'.MYSID.'\');"  class="buttons">';
		

		$sql_jenis = "SELECT jenis_periksa,rsid from radiologi_setup where is_active = 't'";
		$rj = $base->dbQuery($sql_jenis);
		$combo_jenis = $rj->getMenu2('jenis_rsid',$this->get_var('jenis_rsid'),true,false,0,' class="textboxt"');

		$tpl->Assign(array(
		'mod'			=> $mod,
		'EXCEL'			=> $save_to_excel,
		'D'				=> $dp->get_combo_option_date($d1),
		'M'				=> $dp->get_combo_option_month_long($m1),
		'Y'				=> $dp->get_combo_option_year($y1,date('Y')-5,date('Y')+1),
		'D2'			=> $dp->get_combo_option_date($d2),
		'M2'			=> $dp->get_combo_option_month_long($m2),
		'Y2'			=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
		'DATE'			=> $tgl,
		'VRAD_GROUP'	=> $cb_rgrid,
		'COMBO_JENIS'	=> $combo_jenis,
		'VSELECT_F'		=> $select_f,
		'VSELECT_T'		=> $select_t,
		'VSELECT_18'	=> $select_18,
		'PEMERIKSAAN_PER_ITEM' => $base->getLang('PEMERIKSAAN PER ITEM'),
		'Perioda'		=> $base->getLang('PERIODE'),
		'Kategori'		=> $base->getLang('Kategori'),
		'Perawatan'		=> $base->getLang('Perawatan'),
		'Jenis_Pemeriksaan'	=> $base->getLang('Jenis Pemeriksaan'),
		'Laporan_Radiologi_Pemeriksaan_Per_Item' => $base->getLang('Laporan Radiologi Pemeriksaan Per Item'),
		'Dokter_Pemeriksa' => $base->getLang('Dokter Pemeriksa'),
		'Jumlah'		=> $base->getLang('Jumlah'),
		'Jalan'			=> $base->getLang('Rawat Jalan'),
		'Inap'			=> $base->getLang('Rawat Inap'),
		'UGD'			=> $base->getLang('UGD'),
		'Lihat'			=> $base->getLang('Lihat'),
		'SID'			=> MYSID,
		));
		$this->tpl = $tpl;
		}/*}}}*/
//===
  function sub_detail_pemeriksaan($base)
  {
  	 $rsid = $this->get_var('rsid');
  	 $tgl1 = $this->get_var('tgl1');
  	 $tgl2 = $this->get_var('tgl2');
  	 $tester_id = $this->get_var('tester');
  	 $tpl  = $base->_get_tpl('detail_pemeriksaan_radiologi.html');
  	 $tpl->defineDynamicBlock('row');

  	 $sql = "SELECT a.*,c.name_real,x.jenis_periksa from radiologi_order a JOIN regpatient b on a.regpid = b.regpid
  	 		 INNER JOIN person c on b.pid = c.pid INNER JOIN radiologi_setup x on a.rsid = x.rsid
  	 		 where a.rsid = '".$rsid."' AND a.tester_id = '".$tester_id."'
  	 		 AND date(a.tgl_order) BETWEEN '$tgl1' AND '$tgl2'";

  	 		//echo "<pre>".$sql."</pre>";
  	 $rs = $base->dbQuery($sql);

  	 $tpl->assign('JENIS_PEMERIKSAAN',$rs->fields['jenis_periksa']);

  	 if($rs->EOF)
  	 {

  	 }
  	 else
  	 {
  	 	$no=1;
  	 	while(!$rs->EOF)
  	 	{
  	 		$tpl->assignDynamic('row',array(
  	 			'VNO' => $no,
  	 			'VNAMA'=> $rs->fields['name_real'],
  	 			'VROMID'=> $rs->fields['romid'],
  	 			'IMG_DETAIL' => "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">",
  	 			));

  	 		$tpl->parseConcatDynamic('row');
  	 		$no++;
  	 		$rs->MoveNext();
  	 	}
  	 }


  	 $this->tpl = $tpl;
  }



	/*---------------luthfi test------------*/
  function sub_patient_search_result_rujukan($base)/*{{{*/
  {
	$d = new DateParse;
    $tpl = $base->_get_tpl('patient_list_rujukan.html');
    $tpl->defineDynamicBlock('row');

    $keyw = strtolower($this->Q['keyword']);
    $sql = "SELECT 	MAX(a.regpid) as regpid
					--,a.reg_date
					,a.pid,a.nama_bebas
					,b.name_real
					,b.name_marga,b.sex,b.date_birth,b.birth_place,b.addr_str,c.name_short
			FROM 	regpatient a, person b, department c
			WHERE 	a.pid<>0
					AND a.is_discharged='f'
					AND a.is_inpatient='f'
					AND a.pid=b.pid
					AND a.current_dept_nr=c.did
					AND b.name_real LIKE '%%".$keyw."%%'
			GROUP BY 
					--regpid,
					a.pid,a.nama_bebas
					--,reg_date
					,b.name_real
					,b.name_marga,b.sex,b.date_birth,b.birth_place,b.addr_str,c.name_short
			ORDER BY b.name_real";
			#echo $sql; 
	$rs  = $base->dbQuery($sql);
	$tpl->Assign(array(
		'TITLE'	=> $base->getLang('Hasil pencarian pasien'),
		'VTIT'  => '',
		));	
	// to get incoming url
	$link = "?";
    foreach($this->Q as $k => $v)
	{
		$link .= $k."=".$v."&";
	}
	 // for PREVNEXT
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

	if($rs->EOF)
	{
		$tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="4">
                     <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font></td></tr>');
		
	}
	
	while(!$rs->EOF)
	{    
	   	$hrefx = "?mod=radiologi_detail_inap&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&from=rad&".MYSID."";
		$onclick = "popFullScreen(this.href);return false;";
		$tpl->assignDynamic('row',array(
		'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
		'HREF'    => $hrefx,
		'VONCLICK'=>$onclick,
		'VSEX'    => $this->get_sex_image($rs->fields['sex']),
		'NAMA'     => ucwords($rs->fields['name_real']),
        'NAMA2'     => ucwords($rs->fields['name_marga']),
        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str'],
        'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
		'VDEPT'    => $rs->fields['name_short'],
		'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
        		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_radiologi_upload_img($base)/*{{{*/
  {
    #$base->db->debug =true;			
	$tpl = $base->_get_tpl('radiologi_list_order_editv2.html');
    $regpid	= $this->get_var('regpid'); if(!$regpid) die('Parsing value incomplete, contact Administrator');
	$romid	= $this->get_var('romid'); if(!$romid) die('Parsing value incomplete, contact Administrator');
    $roid	= $this->get_var('roid'); if(!$roid) die('Parsing value incomplete, contact Administrator');
    die($regpid.' '.$romid.' '.$roid);
    $this->tpl = $tpl;
  }
    
  /*}}}*/
 
  function sub_radiologi_list_order_edit_v2($base)/*{{{*/
  {	
	# if ($this->S['userdata']->pid == 1) $base->db->debug =true;		

  /*
	if($this->S['userdata']->pid==-207) {
    echo "<pre>";
    print_r($this->S['userdata']);
    echo "</pre>";
  }
  */ 

	$tpl = $base->_get_tpl('radiologi_list_order_editv2.html');
	$d = new DateParse;
	$tpl->defineDynamicBlock(array('row','rpetugas'));
	$regpid	= $this->get_var('regpid'); if(!$regpid) die('Parsing value incomplete, contact Administrator');
	$romid	= $this->get_var('romid'); if(!$regpid) die('Parsing value incomplete, contact Administrator');
	$fvmod = $this->get_var('fvmod', 'radiologi_list_order');

	$status_satusehat_raw = strtolower((string)$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'status_pengiriman_radiologi'"));
	$is_satusehat_feature_enabled = in_array($status_satusehat_raw, array('t','true','1'));
	$router_as_mwl_raw = strtolower((string)$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_dicom_router_as_mwl'"));
	$use_dicom_router_mwl = in_array($router_as_mwl_raw, array('t','true','1'));
	$should_send_satusehat = false;
        $kirim_satusehat_submitted = strtolower((string)$this->get_var('kirim_satusehat_submitted', 'f', 'txt'));

	// pacs
	$is_pacs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_pacs'");
	if($is_pacs == 't'){
	  loadclass('modules.pacs.irad');
	  $pacs = new irad($base);      
	  $pacs->_check_status_by_romid($base,$romid);
	}
  // end pacs
	
	// pacs
	/*loadclass('modules.pacs');
	$pacs = new pacs($base);			
	$pacs->_check_status_by_romid($base,$romid);*/
	// end pacs
	
	$ckode_gk = $base->dbGetone("SELECT kode_otoritas_d FROM mst_otoritas_d WHERE kode_gk_asli='RAD'"); // data item
	$cfgid = $this->get_patient_fgid($base,$regpid); // data item
  $chcid = $this->get_patient_default_hcid($base,$regpid); // data item
  $cperiode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()'); // data item
		//die ();
	//kalimat2

  	$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
	if($romid){
		$regpidnya = $base->dbGetone("SELECT regpid FROM radiologi_order_mst WHERE romid = $romid");
	}
	if($regpidnya){
		$ifirm_idnya = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = $regpidnya");
	}
	if($ifirm_idnya){
		$ada_konfirm = $base->dbGetOne("SELECT COALESCE(COUNT(c.confirm_pid),0) as ada_konfirm 
		FROM radiologi_order_mst a 
		JOIN radiologi_order b ON (a.romid = b.romid)
		JOIN bill_patient_row c ON (b.roid = c.bill_id)
		WHERE a.romid = $romid AND confirm_pid IS NOT NULL");	
	}else{
		$ada_konfirm = 1;
	}

	$tpl->assign(array(
	'ADA_KONFIRM' => $ada_konfirm,
	'PERMINTAAN PEMERIKSAAN RADIOLOGI' => $base->getLang('PERMINTAAN PEMERIKSAAN RADIOLOGI'),
	'DATA PASIEN'	=> $base->getLang('DATA PASIEN'),
	'DATA ORDER'	=> $base->getLang('DATA ORDER'),
	'DATA PENJAMIN'	=> $base->getLang('DATA PENJAMIN'),
	'NO_PID'		=> $base->getLang('No.RM'),
	'No.Reg'		=> $base->getLang('No.Registrasi'),
	'TGL_REGISTRASI'=> $base->getLang('Tgl Registrasi'),
	'NAMA'			=> $base->getLang('Nama Pasien'),
	'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
	'Umur'			=> $base->getLang('Umur'),
	'Ruangan'		=> $base->getLang('Ruangan'),
	'Diagnosa Klinik'=> $base->getLang('Diagnosa Klinik'),
	'RANDOM_ID' => uniqid('',true),	
	'NAMA_P'		=> $base->getLang('Penjamin'),
	'STAT'			=> $base->getLang('radiologi'),
	'PERUSAHAAN'	=> $base->getLang('Perusahaan'),
	'Selesai'		=> $base->getLang('Selesai'),
	'Belum Selesai'	=> $base->getLang('Belum Diperiksa'),
	'PEGAWAI'		=> $base->getLang('Nama Pegawai'),
	'NOPEG'			=> $base->getLang('No Pegawai / No Polis '),
	'BAGIAN'		=> $base->getLang('Bagian'),
	'GROUP'			=> $base->getLang('Group'),
	'HK'			=> $base->getLang('Hubungan Kerja'),
	
	'NO_RADIO'		=> $base->getLang('No. Order'),
	'VROMID'		=> $this->get_admit_key($romid),
	'REGPIDD'		=> $regpid,
	'Dokter Peminta'=> $base->getLang('Dokter Peminta'),
	'Dokter Radiologi'=> $base->getLang('Dokter Yang Memeriksa'),
	'CITO'			=> $base->getLang('Order CITO'),
	'NOSCAN'		=> $base->getLang('No Scan'),
	'Petugas Radiologi'=> $base->getLang('Petugas Radiologi'),
	'Status Tagihan'=> $base->getLang('Status Tagihan'),
	'Medicine Tools'=> $base->getLang('Pemakaian Obat dan Alkes'),
	'confirm'       => $base->getLang('Konfirmasi ?'),
	
	'PENCATATAN HASIL PEMERIKSAAN RADIOLOGI' => $base->getLang('PENCATATAN HASIL PEMERIKSAAN RADIOLOGI'),
    //add by icep
    'Upload Image'  => $base->getLang('Upload Image'),
    'vregpid'       => $regpid,
    'vromid'        => $romid,
	'FVMOD'			=> $fvmod,

    // disabled akses radiographer
    'disabled_radiographer' => (in_array('180',$this->S['userdata']->group)) ? 'disabled_radiographer' : '',
    // disabled akses dr. radiologi
    'disabled_dr_radiologi' => (in_array('95',$this->S['userdata']->group)) ? 'disabled_dr_radiologi' : '',
	'USE_DICOM_ROUTER_MWL' => $use_dicom_router_mwl ? '1' : '0',
	));
	
	//data2 header
	$regpid	= $this->get_var('regpid'); if(!$regpid) die('Parsing value incomplete, contact Administrator');
	$romid	= $this->get_var('romid'); if(!$regpid) die('Parsing value incomplete, contact Administrator');
	$action	= $this->get_var('action','edit'); 
	$sqlh = "SELECT
				r.pid, 
				r.no_reg, 
				DATE(r.reg_date) AS reg_date, 
				r.ifirm_id, 
				r.firm_member, 
				r.bagian, 
				r.subgroup, 
				r.nopeg, 
				r.regpid, 
				r.rdid, 
				r.is_discharged, 
				r.nama_pegawai, 
				r.hub_pegawai, 
				r.referrer_internal_dr, 
				r.referrer_name, 
				rom.tester_id, 
				ifr.ifirm_name, 
				if.ifirm_name AS iffirm_member, 
				r.is_inpatient, 
				rom.petugas_pid, 
				rom.petugas_nama,
				rom.diag_klinik, 
				rom.perujuk_id, 
				rom.jaga_id, 
				rom.is_cito, 
				rom.tgl_selesai, 
				rom.no_scan, 
				rom.is_valid,
				
				-- Umur
				CASE 
					WHEN r.pid = 0 THEN AGE(CAST(CAST(r.lahir_bebas AS TEXT) AS TIMESTAMP)) 
					ELSE AGE(CAST(CAST(p.date_birth AS TEXT) AS TIMESTAMP)) 
				END AS umur,

				-- Tanggal Lahir
				CASE 
					WHEN r.pid = 0 THEN r.lahir_bebas
					ELSE p.date_birth 
				END AS tanggal_lahir,

				-- Nama
				CASE 
					WHEN r.pid = 0 THEN r.nama_bebas 
					ELSE p.name_real 
				END AS nama,

				-- Jenis Kelamin
				CASE 
					WHEN r.pid = 0 THEN r.sex_bebas 
					ELSE p.sex 
				END AS sex,

				-- Nama Ruangan
				CASE 
					WHEN r.is_inpatient IS TRUE THEN 
						(SELECT d2.room_location || ' ' || d2.room_prefix 
						FROM hotel_room d2 
						JOIN hotel_bed e2 ON d2.hrid = e2.hrid 
						WHERE e2.hbid = r.current_bed_nr)
					ELSE 
						d.name_formal 
				END AS ruang,

				-- HCID
				CASE 
					WHEN r.is_inpatient IS TRUE THEN 
						(SELECT hr.hcid 
						FROM hotel_room hr 
						JOIN hotel_bed hb ON hb.hrid = hr.hrid 
						WHERE hb.hbid = r.current_bed_nr)
					ELSE 
						0 
				END AS hcid,

				-- Konfirmasi Penunjang
				konfirm_id,

				-- Status Radiologi
				rom.status,
				rom.hasil,
				rom.tipe_echo,
				rom.tgl_waktu_ambil,

				-- Data Signer (JSON Aggregated)
				JSON_AGG(
					JSON_BUILD_OBJECT(
						'signer_id', ay.pid,
						'signer_name_real', az.name_real,
						'sign_url', ay.sign_url
					)
				) AS data_signer,

				-- Status eSign
				CASE
					WHEN BOOL_AND(ay.signer_status = 1) THEN 2
					WHEN BOOL_OR(ay.signer_status = 1) THEN 1
					WHEN ax.edid IS NOT NULL THEN 0
					ELSE -1
				END AS esign_status,
				p.ihs_pasien,r.satusehat,lm.id_logsatusehat,lm.id_referensi

			FROM 
				radiologi_order_mst rom 
			INNER JOIN 
				regpatient r ON rom.regpid = r.regpid 
			LEFT JOIN 
				person p ON p.pid = r.pid 
			LEFT JOIN 
				department d ON d.did = r.current_dept_nr 
			LEFT JOIN 
				insurance_firm if ON if.ifirm_id = r.firm_member 
			LEFT JOIN 
				insurance_firm ifr ON ifr.ifirm_id = r.ifirm_id 
			LEFT JOIN 
				esign_document ax ON rom.romid = ax.reff_id AND ax.source = 'radiologi'
			LEFT JOIN 
				esign_document_signer ay ON ax.edid = ay.edid
			LEFT JOIN 
				person az ON ay.pid = az.pid 
			LEFT JOIN (SELECT MAX(id) as id_logsatusehat,regpid,MAX(id_referensi) as id_referensi
			 	FROM logsatusehat_manual
			 	WHERE regpid::INTEGER=$regpid
			 		AND api='ServiceRequest'
					AND status_code='200'
			 	GROUP BY regpid) lm ON lm.regpid::INTEGER=rom.regpid
			WHERE rom.romid='$romid'
			GROUP BY 
				r.pid, r.no_reg, r.reg_date, r.ifirm_id, r.firm_member, r.bagian, r.subgroup, 
				r.nopeg, r.regpid, r.rdid, r.is_discharged, r.nama_pegawai, r.hub_pegawai, 
				r.referrer_internal_dr, r.referrer_name, rom.tester_id, ifr.ifirm_name, 
				if.ifirm_name, r.is_inpatient, rom.petugas_pid, rom.petugas_nama, p.ihs_pasien,
				rom.diag_klinik, rom.perujuk_id, rom.jaga_id, rom.is_cito, rom.tgl_selesai, 
				rom.no_scan, rom.is_valid, r.lahir_bebas, p.date_birth, r.nama_bebas, 
				p.name_real, r.sex_bebas, p.sex, r.current_bed_nr, d.name_formal, 
				konfirm_id, rom.status, rom.hasil, rom.tipe_echo, rom.tgl_waktu_ambil, ax.edid, r.satusehat,lm.id_logsatusehat,lm.id_referensi";
	//echo "<pre>$sqlh</pre>";
	$rsh = $base->dbquery($sqlh);
//echo $this->_statusDrRad($base,$rsh->fields['regpid'],$romid,$rsh->fields['tester_id']);
//	'DOC_LIST'			=> $this->_statusDrRad($base,$rsh->fields['regpid'],$romid,$rsh->fields['tester_id']),
	//echo $rsh->fields['tester_id'];
	$id_logsatusehat = $rsh->fields['id_logsatusehat'];
	$hasil_echo = unserialize($rsh->fields['hasil']);
  	$rad_docs = $base->dbGetOne("SELECT array_to_json(array_agg(a.pid))
                               FROM person a 
                               INNER JOIN emp b ON a.pid=b.pid 
                               INNER JOIN doctor_dept c ON b.empid=c.empid
                               WHERE a.is_doctor='t' AND b.is_discharged='f' 
                                 AND a.is_dead='f'
                                 AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad')");

  /*if ( in_array($_SESSION['userdata']->pid, json_decode($rad_docs) ) ){
    $tester_id = $_SESSION['userdata']->pid;
  } else {
    $tester_id = $rsh->fields['tester_id'];
  }*/
		if($rsh->fields['tester_id']){
                $tester_id = $rsh->fields['tester_id'];
        }else{
                $tester_id = $_SESSION['userdata']->pid;
        }


	$tpl->assign(array(
		'tinyMCEDisabled' => '1',
		'_IS_ALLOW_EXPERTISE' => 'f',
		'_IS_ADMIN' => 'f',
	));
	if ($this->S['userdata']->pid == $tester_id) {
		$tpl->assign(array(
			'tinyMCEDisabled' => '0',
			'_IS_ALLOW_EXPERTISE' => 't',
		));
	}
	
	
	$tpl->assign(array(
			'tinyMCEDisabled' => '0',
			 '_IS_ALLOW_EXPERTISE' => 't',
			'_IS_ADMIN' => 't',
		));


	$statusbill = $this->_statusBayar($base,$regpid,$romid);

	$is_order_unconfirmed = (($rsh->fields['konfirm_id'] == null || $rsh->fields['konfirm_id'] == '') && $rsh->fields['tgl_selesai'] == '');
	$is_order_confirmed = !$is_order_unconfirmed;
	$current_satusehat_flag_raw = $rsh->fields['satusehat'];
	$current_satusehat_flag = strtolower((string)$current_satusehat_flag_raw);
	$is_satusehat_reg_enabled = in_array($current_satusehat_flag, array('t','true','1'));
	$has_satusehat_value = $is_order_confirmed && !is_null($current_satusehat_flag_raw) && $current_satusehat_flag !== '';
	$should_check_satusehat = $is_order_confirmed ? 'true' : '';//$is_satusehat_reg_enabled : true;
	$satusehat_note = '';
	if ($is_satusehat_feature_enabled) {
		$satusehat_note = $is_order_confirmed
			? 'Order radiologi telah dikonfirmasi. Status pengiriman ke SATUSEHAT tidak dapat diubah.'
			: 'Centang opsi ini untuk mengirim Radiologi ke SATUSEHAT. Proses konfirmasi akan dibatalkan bila pengiriman gagal.';
	}
	$satusehat_state_text = '';
	if ($is_satusehat_feature_enabled) {
		$satusehat_state_text = $is_order_confirmed
			? 'Status terkunci'
			: '';
	}

	$tpl->assign(array(
		'SATUSEHAT_SECTION_DISPLAY' => $is_satusehat_feature_enabled ? 'block' : 'none',
		'SATUSEHAT_SECTION_FLAG' => $is_satusehat_feature_enabled ? '1' : '0',
		'SATUSEHAT_FEATURE_ENABLED' => $is_satusehat_feature_enabled ? '1' : '0',
		'SATUSEHAT_CHECKED' => ($is_satusehat_feature_enabled && $should_check_satusehat) ? 'checked' : '',
		'SATUSEHAT_NOTE' => $satusehat_note,
		'SATUSEHAT_STATE_TEXT' => $satusehat_state_text,
		'SATUSEHAT_DISABLED_ATTR' => $is_order_confirmed || $id_logsatusehat ? 'disabled="disabled"' : '',
		'SATUSEHAT_TOGGLE_CLASS' => $is_order_confirmed || $id_logsatusehat ? ' satusehat-locked' : '',
		'SATUSEHAT_ORDER_CONFIRMED' => $is_order_confirmed ? 't' : 'f'
	));

	# s : myTask : konfirmasi kedatangan penunjang
	if ( $action == 'konfirm_datang' )
	{	
		if($rsh->fields['ifirm_id'] != ''){
			if($rsh->fields['is_valid'] == 'f'){
				die('3');	
			}
		}else{
			$konfirm_bill = $base->dbGetOne("SELECT COUNT(c.bpid) FROM radiologi_order_mst a
										INNER JOIN radiologi_order b ON a.romid = b.romid
										INNER JOIN bill_patient_row c ON c.bill_id = a.romid
										INNER JOIN bill_patient d ON c.bpid = d.bpid
										LEFT JOIN bill_patient_payment e ON e.bpid = d.bpid
										WHERE a.romid =" . $romid);
			if($konfirm_bill == 0){
				die('4');
			}
		}

		$roid = $this->get_var('roid', '', 'int');
		$mapid = $this->get_var('mapid', '', 'int');

		foreach ($roid as $k=>$v) {
			$roid = $v;
			$record_det['mapid'] = $mapid[$k];
			$sql = "SELECT * FROM radiologi_order WHERE roid = ".$roid;
			$rs_radiologi = $base->dbQuery($sql);
			$sql_edit = $base->db->GetUpdateSQL($rs_radiologi, $record_det);
			$ok_order = $base->dbQuery($sql_edit);

			//if ( !$ok_order ) { $base->db->debug = true; die('DEBUG ERROR UPDATE ALAT'); }
		}

		$q = "UPDATE radiologi_order_mst SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE romid = $romid";
		$ok = $base->dbQuery($q);
		if ( $ok ) die('1');
		else { $base->db->debug = true; die('DEBUG ERROR UPDATE STATUS KEDATANGAN'); }
	}
	$konfirm_datang = ' <text style="color:#3276B1">Confirmed</text> ';
	$konfirm_id = $rsh->fields['konfirm_id'];
	if ( intval($konfirm_id) == 0 )
	{
		$konfirm_datang = "<input type=\"button\" id='konfirm_datang' nama='konfirm_datang' value=\"Confirm\" class=\"buttons\" style=\"color:white;background:#3276B1;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
	}
	# e : myTask : konfirmasi kedatangan penunjang

	if($rsh->fields['tgl_waktu_ambil']) {
		$samp_date_arr = explode(' ', $rsh->fields['tgl_waktu_ambil']);
		$samp_date_tgl_arr = explode('-', $samp_date_arr[0]);
		$samp_date_tgl_arr[2] = ($samp_date_tgl_arr[2]) ? $samp_date_tgl_arr[2] : date('d'); # hari
		$samp_date_tgl_arr[1] = ($samp_date_tgl_arr[1]) ? $samp_date_tgl_arr[1] : date('m'); # bln
		$samp_date_tgl_arr[0] = ($samp_date_tgl_arr[0]) ? $samp_date_tgl_arr[0] : date('Y'); # thn
		
		$samp_date_jam_arr = explode(':', $samp_date_arr[1]);
		// $samp_date_jam_arr[1] = ($samp_date_jam_arr[1]) ? $samp_date_jam_arr[1] : date('i'); # mnt
		// $samp_date_jam_arr[0] = ($samp_date_jam_arr[0]) ? $samp_date_jam_arr[0] : date('H'); # jam
		/*TID : 109504 PERMINTAAN KANG REVA UNTUK JAM DAN MENIT DI DEFAULT KAN KE NOW()*/
		$samp_date_jam_arr[1] = date('i');# mnt
		$samp_date_jam_arr[0] = date('H');# jam
	} else {
		$samp_date_tgl_arr[2] = date('d');
		$samp_date_tgl_arr[1] = date('m');
		$samp_date_tgl_arr[0] = date('Y');
		$samp_date_jam_arr[1] = date('i');
		$samp_date_jam_arr[0] = date('H');
	}

	$tglsampling = "<select name=\"ds\">\r\n" .
						dateparse::get_combo_option_date($samp_date_tgl_arr[2]) .
					"</select>\r\n";
	$tglsampling .= "<select name=\"ms\">\r\n" .
						dateparse::get_combo_option_month($samp_date_tgl_arr[1]) .
					"</select>\r\n";
	$tglsampling .= "<select name=\"ys\">\r\n" .
						dateparse::get_combo_option_year($samp_date_tgl_arr[0],date('Y'),date('Y')+1) .
					"</select>\r\n";
	$tpl->Assign('VTGLSAMPLING',$tglsampling);
	$tpl->Assign('vjs', $samp_date_jam_arr[0] . ':' . $samp_date_jam_arr[1]);

	$pidEsign = array(1, -1175, $tester_id);
	
	$btnEsign = '';

	if(in_array($this->S['userdata']->pid, $pidEsign) && $rsh->fields['tgl_selesai'] != ''){
		$btnEsign = '<input class="btn btn-small btn-default esign-action" type="button" id="btnEsignRequest" data-esign-reff-id="'.$romid.'" data-esign-regpid="'.$regpid.'" data-esign-pid="'.$rsh->fields['pid'].'" title="Dengan menekan tombol e-sign ini, Anda telah menyetujui untuk menandatangani dokumen secara autosign melalui privy." value="E-Sign" >';
	}

	$tpl->assign(array(
		'chk_f'	=> $rsh->fields['status'] == 'f' ? 'checked' : '',
	'chk_t'	=> $rsh->fields['status'] == 't' ? 'checked' : '',
		'konfirm_datang' => $konfirm_datang, # myTask : konfirmasi kedatangan penunjang
	'VNO_PID'	=> $this->get_medical_record_id($rsh->fields['pid']),
	'VPID'		=> $rsh->fields['pid'],
	'VNOREG'	=> $rsh->fields['no_reg'],
	'VREGPID2'	=> $regpid,
	'VTGL_REGISTRASI' => $d->dbtstamp2string($rsh->fields['reg_date']),
	'VTANGGAL_LAHIR' => $d->dbtstamp2string($rsh->fields['tanggal_lahir']),
	'VNAMA' 	=> $rsh->fields['nama'],
	'VIHS_PASIEN'   => $rsh->fields['ihs_pasien'] == '' ? '<b><font color="red">IHS Pasien Belum Terisi</font></b>' : '<b><font color="green">'.$rsh->fields['ihs_pasien'].'</font></b>',
	'VTKUNJUNGAN' => ( $rsh->fields['is_discharged']=='t')? '- <b><font color="red">[Telah Tutup Kunjungan]</font></b>' : '' ,
	'UMUR'		=> str_replace('year','thn.',str_replace('mon','bln',
				   str_replace('mons','bln.',str_replace('day','hr.',
				   str_replace('years','thn.',str_replace('17:00','',
				   str_replace('days','hr.',$rsh->fields['umur'])
				   ))
				   ))
				   )),
	'SEX'		=> ($rsh->fields['sex']=='m')? 'Laki-laki' : 'Perempuan',
	'VRUANGAN' 	=> $rsh->fields['ruang'],
	'REF_NOTES'	=> $rsh->fields['diag_klinik'],
	
	'VNAMA_P'	=> $rsh->fields['ifirm_name'],
	'hideifumum' => ($rsh->fields['ifirm_id']=='')? ' style="display:none" ' : '',
	'VPERUSAHAAN' => $rs->fields['iffirm_member'],
	'VPEGAWAI'	=> $rsh->fields['nama_pegawai'],
	'VNOPEG'	=> $rsh->fields['nopeg'],
	'VBAGIAN'	=> $rsh->fields['bagian'],
	'VGROUP'	=> $rsh->fields['subgroup'],
	'VHK'		=> $rsh->fields['hub_pegawai'],
	'VIFIRM'	=> $rsh->fields['ifirm_id'],
	'VHCID'		=> $rsh->fields['hcid'],
	'SID'		=> MYSID,
	'V_ROMID'	=> $romid,
	'V_VALID'	=> $rsh->fields['is_valid'],
	'V_TANGGAL_SELESEI'	=> $rsh->fields['tgl_selesai'],
	'DOKTER_PEMINTA' 	=> $this->_statusDrPeminta($base,$rsh->fields['perujuk_id'],$rsh->fields['referrer_internal_dr'],$rsh->fields['referrer_name']),
	//'DOC_LIST'			=> $this->($base,$rsh->fields['tgl_selesai'],$rsh->fields['tester_id']),
  # 'DOC_LIST'      => $this->_statusDrRad($base,$rsh->fields['regpid'],$romid,$rsh->fields['tester_id']),
  'DOC_LIST'      => $this->_statusDrRad($base,$rsh->fields['regpid'],$romid,$tester_id),
	'VCITO'				=> $this->_statusOrderCito($base,$rsh->fields['tgl_selesai'],$rsh->fields['is_cito'],$statusbill),
	'VNOSCAN'			=> $this->_statusScan($base,$rsh->fields['tgl_selesai'],$rsh->fields['no_scan']),
	'PETUGAS_LIST' 		=> $rsh->fields['hub_pegawai'],
	'VBILL_STATUS' 		=> $statusbill,
	'HIDEAFTERBILL' 	=> ($statusbill=='Lunas')? ' style="display:none" ' : '',
	'CONF'				=> $this->_buttonConf($base,$rsh->fields['is_valid'],$rsh->fields['tgl_selesai']),
	'tipeconf'			=> $this->_tipeConf($base,$rsh->fields['is_valid'],$rsh->fields['tgl_selesai'],$rsh->fields['perujuk_id'],
											$rsh->fields['referrer_internal_dr'],$rsh->fields['rdid']),
	 'HIDEB4CONF'		=> $this->_hidebe4Conf($base,$rsh->fields['is_valid'],$rsh->fields['tgl_selesai']), # myTask : konfirmasi kedatangan penunjang
	'BTNESIGN'		=> $btnEsign,
	#'HIDEB4CONF'		=> (intval($konfirm_id) == 0 && $rsh->fields['tgl_selesai'] == '') ? ' style="display:none" ' : '', # myTask : konfirmasi kedatangan penunjang
	'HIDECONF'      	=> (($rsh->fields['is_valid']=='f' || $rsh->fields['is_valid']=='') && $rsh->fields['tgl_selesai']=='')? '' : ' style="display:none" ',
	'READONLYCONF'		=> (intval($konfirm_id) == 0) ? '' : 'readonly',
	'tipe_echo1' => $rsh->fields['tipe_echo']==1?'checked':'',
	'tipe_echo2' => $rsh->fields['tipe_echo']==2?'checked':'',
	'hasil1'  => $hasil_echo['hasil1'],
	'hasil2'  => $hasil_echo['hasil2'],
	'hasil3'  => $hasil_echo['hasil3'],
	'hasil4'  => $hasil_echo['hasil4'],
	'hasil5'  => $hasil_echo['hasil5'],
	'hasil6'  => $hasil_echo['hasil6'],
	'hasil7'  => $hasil_echo['hasil7'],
	'hasil8'  => $hasil_echo['hasil8'],
	'hasil9'  => $hasil_echo['hasil9'],
	'hasil10'  => $hasil_echo['hasil10'],
	'hasil11'  => $hasil_echo['hasil11'],
	'hasil12'  => $hasil_echo['hasil12'],
	'hasil13'  => $hasil_echo['hasil13'],
	'hasil14'  => $hasil_echo['hasil14'],
	'hasil15'  => $hasil_echo['hasil15'],
	'hasil16'  => $hasil_echo['hasil16'],
	'hasil17'  => $hasil_echo['hasil17'],
	'hasil18'  => $hasil_echo['hasil18'],
	'hasil19'  => $hasil_echo['hasil19'],
	'hasil20'  => $hasil_echo['hasil20'],
	'hasil21'  => $hasil_echo['hasil21'],
	'hasil22'  => $hasil_echo['hasil22'],
	'hasil23'  => $hasil_echo['hasil23'],
	'hasil24'  => $hasil_echo['hasil24'],
	'hasil25'  => $hasil_echo['hasil25'],
	'hasil26'  => $hasil_echo['hasil26'],
	'hasil27'  => $hasil_echo['hasil27'],
	'hasil28'  => $hasil_echo['hasil28'],
	'hasil29'  => $hasil_echo['hasil29'],
	'hasil30'  => $hasil_echo['hasil30'],
	'hasil31'  => $hasil_echo['hasil31'],
	'hasil32'  => $hasil_echo['hasil32'],
	'hasil33'  => $hasil_echo['hasil33'],
	'hasil34'  => $hasil_echo['hasil34'],
	'hasil35'  => $hasil_echo['hasil35'],
	'hasil36'  => $hasil_echo['hasil36'],
	'VDATA_ESIGN' => $rsh->fields['esign_status'].'|'.$rsh->fields['tester_id'].'|'.$rsh->fields['data_signer'],
	));

	# myTask : konfirmasi kedatangan penunjang
	# if (($rsh->fields['is_valid'] != 't' || $rsh->fields['is_valid'] == '' ) && ($rsh->fields['tgl_selesai'] == '')){
	if (intval($konfirm_id) == 0 && ($rsh->fields['tgl_selesai'] == '')){
		$bb = '';
		$aa = 'none';
	}else {
		$aa = '';
		$bb = 'none';
	}
	//buat petugas rad
	$petugas_pid	= $rsh->fields['petugas_pid'];
	$petugas_nama	= $rsh->fields['petugas_nama'];
	if(!empty($petugas_pid)){
		$ppid  = unserialize($petugas_pid);
		$pnama = unserialize($petugas_nama);
		foreach($ppid AS $k => $v){
			$tpl->assignDynamic('rpetugas',array(
			'pid'	=> $v,
			'nama'	=> $pnama[$k],
			));
			$tpl->parseConcatDynamic('rpetugas');
		}
	}else{
		$tpl->assign('rpetugas','');
	}

	// kalau ngambil tarif itu, kalau udah di konfirmasi cari ke bill patient_row , kalau belum cari ke master data, jangan lupa cek periode_tarif
	$sql = "SELECT ro.no_scan,ro.rsid,r.regpid, ro.roid, ro.romid, ro.jml_film as rojml_film, ro.is_cito, ro.tgl_order, ro.tgl_selesai, ro.diagnosa, ro.mpaid, 
				   rs.jenis_periksa, rs.jml_film as rsjml_film, rs.group_kode_brg, ro.diagnosa,
				   rg.rad_group_name, SUM(bpr.amount+bpr.potongan+bpr.discount) as tarif_bill, bpr.bpid, hc.class_name,
					ro.is_notread,ro.doc_op, rg.rgrid, COALESCE(sla.is_second_lock, 'f') AS is_second_lock,
					ro.hcid, r.fgid, ro.jenis_film, ro.mapid,
					ro.pacs_status,ro.pacs_study_link, ro.jml_cd
					, ro.is_kritis /*tid=111530*/
					,ro.pacs_status,ro.pacs_study_link, ro.jml_cd,
					rs.kode_rad_loinc, ro.kesimpulan
			FROM radiologi_order ro 
				INNER JOIN radiologi_setup rs ON ro.rsid = rs.rsid
				INNER JOIN regpatient r ON ro.regpid = r.regpid 
				INNER JOIN radiologi_group rg ON rg.rgrid = rs.rgrid
				LEFT JOIN bill_patient_row bpr ON (bpr.bill_id=ro.roid AND bpr.regpid=ro.regpid AND bpr.bphid=5)
				LEFT JOIN hotel_class hc ON hc.hcid = COALESCE(ro.hcid,0) 
				LEFT JOIN second_lock_abvs sla ON sla.roid=ro.roid
			WHERE ro.romid = '$romid'
			GROUP BY
				ro.no_scan,ro.rsid,r.regpid, ro.roid, ro.romid, ro.jml_film, ro.is_cito, ro.tgl_order, ro.tgl_selesai, ro.diagnosa, ro.mpaid, 
       				rs.jenis_periksa, rs.jml_film, rs.group_kode_brg, ro.diagnosa,
       				rg.rad_group_name, bpr.bpid, hc.class_name,
        			ro.is_notread,ro.doc_op, rg.rgrid, COALESCE(sla.is_second_lock, 'f'),
        			ro.hcid, r.fgid, ro.jenis_film, ro.mapid,
        			ro.pacs_status,ro.pacs_study_link, ro.jml_cd
        			, ro.is_kritis
        			,ro.pacs_status,ro.pacs_study_link, ro.jml_cd,
        			rs.kode_rad_loinc, ro.kesimpulan
			ORDER BY ro.roid";
	//echo "<pre>$sql</pre>";
	$rs = $base->dbquery($sql);	

	if($rs->EOF)
	{
		$tpl->assign('row','<tr><td colspan=9>Data tidak ada</td></tr>');
	}
	else
	{
		$no = 1;
		$start		= date('d-m-Y');
		$is_valid 	= $rsh->fields['is_valid'];
		$is_askes   = $this->check_patient_is_askes($base,$regpid);
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs->fields['tgl_order']);
		
		while(!$rs->EOF)
		{
			// ambil tarif di bill
			$vprice = $rs->fields['tarif_bill'];
			
			// jika bill masih kosong cek ke master tarif (berarti belum dikonfirmasi)
			if($vprice=='')
			{
				// cek tarif
				$the_price = $base->dbgetone("SELECT tarif_khusus 
												FROM radiologi_tarif 
												WHERE rsid = ".$rs->fields['rsid']." AND
														fgid =  ".$rs->fields['fgid']." AND
														hcid =  ".$rs->fields['hcid']." AND
														periode_start <=  '".$periode_date."' AND
														is_active ='t' AND 
														tarif_khusus > 0 
												ORDER BY periode_start DESC
												LIMIT 1");
				
				// kalau masih kosong coba cek umum
				if($the_price=='' || $the_price ==0)
				{
					$the_price = $base->dbgetone("SELECT tarif_khusus 
													FROM radiologi_tarif 
													WHERE rsid = ".$rs->fields['rsid']." AND
															fgid = 1 AND
															hcid =  ".$rs->fields['hcid']." AND
															periode_start <=  '".$periode_date."' AND
															is_active ='t' AND 
															tarif_khusus > 0 
													ORDER BY periode_start DESC
													LIMIT 1");
				}
				 
				if ($rs->fields['is_cito'] == 't'){
					$x_cito = 1 + 1 * ($base->dbgetone("SELECT coalesce(data,'0') FROM configs_rs WHERE confname = 'is_cito_rad'"));
				}else{
					$x_cito = 1;
				}
				
				$total += @intval($the_price * $x_cito);
				$vprice = $the_price * $x_cito;
				
				// kalau mcu ambil ke master mcu
				if($rs->fields["mpaid"]) 
				{
					$sqlMCU = "SELECT b.tarif
							   FROM mcu_pasien a, mcu_paket_d b
							   WHERE a.mpid = b.mpid AND mmid = 26 AND a.mpaid = " . $rs->fields["mpaid"];
					$vprice = $base->dbGetOne($sqlMCU);
				}
			}
			
			$jml_film = ($rs->fields['rojml_film']=='')? $rs->fields['rsjml_film'] : $rs->fields['rojml_film'];
			$jml_cd = $rs->fields['jml_cd'];
			$jenis_film = @intval($rs->fields['jenis_film']);
			$vscan    = ($rs->fields['no_scan']=='')? $rs->fields['no_scan'] : $rs->fields['no_scan'];
			
			$tgl_selesai = $rs->fields['tgl_selesai'];
			if(($tgl_selesai=="")||($tgl_selesai==NULL))
				$tgls_nya = $start;
			else
				$tgls_nya = date('d-m-Y',strtotime($tgl_selesai));
			
			$roidnyah		= $rs->fields['roid'];
			
			$diagnose = str_replace('\"','"',$rs->fields['diagnosa']);

			if($rsh->fields['id_logsatusehat']==''){
				$pacsActionsHtml = $this->_build_dicom_router_button_html($rs->fields, $is_order_confirmed);
			}else{
				$pacsActionsHtml = "<div>Service Request Sudah Terkirim Dengan ACSN ".$rsh->fields['id_referensi']."</div>";
			}	

			// jumlah film di masterkan
			$sqljf = "SELECT jenis_film, mjfid FROM mst_jenis_film ORDER BY mjfid";
			$rsjf = $base->dbQuery($sqljf);


			$data_mapid = $rs->fields['mapid'];

                    $cek_jumlah_alat = $base->dbGetone("SELECT count(*) FROM mst_penunjang_alat_detail WHERE penunjang_id = '".$rs->fields['rsid']."'");

                    if($cek_jumlah_alat > 0 AND $cek_jumlah_alat < 2 && $rs->fields['mapid']=='')
                    {
                    	$data_mapid = $base->dbGetone("SELECT mapid FROM mst_penunjang_alat_detail WHERE penunjang_id = '".$rs->fields['rsid']."'");
		    }

		    $rsid_echo = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'rsid_echo'");

            $arr_rsid_echo = explode(',', $rsid_echo);


            if (in_array($rs->fields['rsid'], $arr_rsid_echo)){
            	$disp_echo ='';
            }
            else{
            	$disp_echo ='none';
            }

             $echo_template = '<tr>
    <td colspan="7">
        <table width="100%" style="display: '.$disp_echo.'">
    <tr>
        <td></td>
        <td>pengukuran</td>
        <td>hasil</td>
        <td>normal</td>
        <td>pengukuran</td>
        <td>hasil</td>
        <td>normal</td>
    </tr>
    <tr>
        <td align="center">Aorta</td>
        <td align="center">Root Dimension</td>
        <td align="center"><input type="" name="hasil1" value="{hasil1}"></td>
        <td align="center">20-37 mm</td>
        <td align="center">LV EDD</td>
        <td align="center"><input type="" name="hasil2" value="{hasil2}"></td>
        <td align="center">35-52 mm</td>
    </tr>
    <tr>
        <td align="center">Atrium Kiri</td>
        <td align="center">Dimension</td>
        <td align="center"><input type="" name="hasil3" value="{hasil3}"></td>
        <td align="center">15-40 mm</td>
        <td align="center">ESD</td>
        <td align="center"><input type="" name="hasil4" value="{hasil4}"></td>
        <td align="center">26-36 mm</td>
    </tr>
    <tr>
        <td align="center"></td>
        <td align="center">LA/AO Ratio</td>
        <td align="center"><input type="" name="hasil5" value="{hasil5}"></td>
        <td align="center"><input type="" name="hasil6" value="{hasil6}"></td>
        <td align="center">IVSD</td>
        <td align="center"><input type="" name="hasil7" value="{hasil7}"></td>
        <td align="center">7-11 mm</td>
    </tr>
    <tr>
        <td align="center">Vertikel Kanan</td>
        <td align="center">Dimension</td>
        <td align="center"><input type="" name="hasil8" value="{hasil8}"></td>
        <td align="center">< 42 mm</td>
        <td align="center">IVSS</td>
        <td align="center"><input type="" name="hasil9" value="{hasil9}"></td>
        <td align="center"><input type="" name="hasil10" value="{hasil10}"></td>
    </tr>
    <tr>
        <td align="center">Fungsi Jantung</td>
        <td align="center">EF</td>
        <td align="center"><input type="" name="hasil11" value="{hasil11}"></td>
        <td align="center">53-77 %</td>
        <td align="center">PW dtl</td>
        <td align="center"><input type="" name="hasil12" value="{hasil12}"></td>
        <td align="center">7-11 mm</td>
    </tr>
    <tr>
        <td align="center">Katup Mitral</td>
        <td align="center">EPSS</td>
        <td align="center"><input type="" name="hasil13" value="{hasil13}"></td>
        <td align="center">< 10 mm</td>
        <td align="center">PW stl</td>
        <td align="center"><input type="" name="hasil14" value="{hasil14}"></td>
        <td align="center"><input type="" name="hasil15" value="{hasil15}"></td>
    </tr>
    <tr>
        <td align="center"></td>
        <td align="center">MVA</td>
        <td align="center"><input type="" name="hasil16" value="{hasil16}"></td>
        <td align="center">> 3cm2</td>
        <td align="center">PVaCT</td>
        <td align="center"><input type="" name="hasil17" value="{hasil17}"></td>
        <td align="center"><input type="" name="hasil18" value="{hasil18}"></td>
    </tr>
    <tr>
        <td colspan="7">
            <input type="radio" name="tipe_echo" value="1" {tipe_echo1}  onclick="show1();"> Anak
            <input type="radio" name="tipe_echo" value="2" {tipe_echo2}  onclick="show2();"> Dewasa
        </td>
    </tr>
</table>
<div id="div1" class="hide">
<table width="100%" id="dewasa" style="display: {DISP_OLD}">
    <tr>
        <td class="label" width="30%">Katup Mitral</td>
        <td width="70%"><input type="text" name="hasil19" value="{hasil19}" style="width: 100%"></td>
    </tr>
    <tr>
        <td class="label" width="30%">Katup Trikuspid</td>
        <td width="70%"><input type="text" name="hasil20" value="{hasil20}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Katup Plumonal</td>
        <td width="70%"><input type="text" name="hasil21" value="{hasil21}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Katup Aorta</td>
        <td width="70%"><input type="text" name="hasil22" value="{hasil22}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Penemuan Komentar</td>
        <td width="70%"><input type="text" name="hasil23" value="{hasil23}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Dim Ruang Jantung</td>
        <td width="70%"><input type="text" name="hasil24" value="{hasil24}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">LVH</td>
        <td width="70%"><input type="text" name="hasil25" value="{hasil25}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Kontraktilitas LV</td>
        <td width="70%"><input type="text" name="hasil26" value="{hasil26}" style="width: 80%">LVEF <input type="text" name="hasil27" value="{hasil27}"> %</td>
    </tr>
     <tr>
        <td class="label" width="30%">Analisa Segmental</td>
        <td width="70%"><input type="text" name="hasil28" value="{hasil28}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Katup-katup</td>
        <td width="70%"><input type="text" name="hasil29" value="{hasil29}" style="width: 100%"></td>
    </tr>
     <tr>
        <td class="label" width="30%">Doppler E/A Ratio</td>
        <td width="70%"><input type="text" name="hasil30" value="{hasil30}" style="width: 100%"></td>
    </tr>
    <tr>
        <td class="label" width="30%">Fungsi Distolik</td>
        <td width="70%"><input type="text" name="hasil31" value="{hasil31}" style="width: 100%"></td>
    </tr>
    <tr>
        <td class="label" width="30%">Fungsi RV</td>
        <td width="70%"><input type="text" name="hasil32" value="{hasil32}" style="width: 100%"></td>
    </tr>
    <tr>
        <td class="label" width="30%">Lain-lain</td>
        <td width="70%"><input type="text" name="hasil33" value="{hasil33}" style="width: 100%"></td>
    </tr>
    <tr>
        <td class="label" width="30%">Kesimpulan</td>
        <td width="70%"><textarea name="hasil34" style="width: 100%; height:100px">{hasil34}</textarea></td>
    </tr>
</table>
</div>
<div id="div2" class="hide">
<table width="100%" id="anak" style="display: {DISP_CHILD}">
    <tr>
        <td class="label" width="30%">Kesimpulan</td>
        <td><textarea name="hasil35" style="width: 100%; height:100px">{hasil35}</textarea></td>
    </tr>
    <tr>
        <td class="label" width="30%">Kesan</td>
        <td><textarea name="hasil36" style="width: 100%; height:100px">{hasil36}</textarea></td>
    </tr>
</table>
</div>
    </td>
</tr>';


	    $tpl->assignDynamic('row',array(
		    	'DISP_ECHO'		=> $disp_echo,
			'FORMAT_ECHO'	=> $echo_template,
			'VNO'			=> $no,
			'LOCATION'		=> "?mod=rad_order_edit&cmd=del_order_item&roid=".$rs->fields['roid']."&regpid=".$regpid."&romid=".$romid."&no_urut=".$rs->fields['nil_urut']."&".MYSID,
			'VROID'			=> $rs->fields['roid'],
			'VRSID'			=> $rs->fields['rsid'],
			'V_ROMID'		=> $romid,
			'AA'			=> $aa,
			'BB'			=> $bb,
			'VREGPID2'		=> $rs->fields['regpid'],
			'cito_val'		=> ($rs->fields['is_cito']=='t')?'t':'f',
			'vchecked_cito'	=> ($rs->fields['is_cito']=='t')?'checked':'',
			'kritis_val'		=> ($rs->fields['is_kritis']=='t')?'t':'f', #tid=111530
			'vchecked_kritis'	=> ($rs->fields['is_kritis']=='t')?'checked':'', #tid=111530
			'VCLAS'			=> ($rs->fields['is_cito']=='t')?'cito':'green',
			'VOR_CIT'		=> ($rs->fields['is_cito']=='t')?'<font color="red"><b><i>&nbsp;&nbsp;&nbsp;[CITO]</i></b></font>':'',
			'VNAMA_RADIO'	=> $rs->fields['rad_group_name'] . ' - ' . $rs->fields['jenis_periksa'],
			'VPRICE'		=> $this->format_money($base,$vprice),
			'TCLAS'			=> $rs->fields['class_name'],
			'CODE_LOINC'	=> $rs->fields['kode_rad_loinc'],
			// pacs
			'PACSSTATUS'			=> $rs->fields['pacs_status'],
			'PACSSTUDYLINK'			=> $rs->fields['pacs_study_link'],
			'PACSSTUDYLINKPOPUP'	=> $rs->fields['pacs_study_link'] == '' ? "alert('No Link Found');" : "NewWindow(this.href,'pacs_view_image','1000','600','yes');",
			
			'PACS_ACTIONS'          => $pacsActionsHtml,
			'SATUSEHAT_STATUS'		=> $this->_get_satusehat_radorder_status($base, $rs->fields['regpid']),
			'SATUSEHAT_RETRY_BTN'	=> $this->_get_satusehat_retry_button($base, $rs->fields['regpid'], $rs->fields['roid']),

			'VSCAN'			=> $vscan,
			'VNJ_RADIO'		=> $rs->fields['tdk_dijamin'],
			'VRESULT'		=> $diagnose,
			'VKESIMPULAN'	=> $rs->fields['kesimpulan'],
			'tgl1'          => $tgls_nya,
			'VJML'			=> $jml_film,
			'VJML_CD'			=> $jml_cd,
			'VDISPJF'		=> ($jenis_film == 0) ? 'display:none;' : '',
			'CBJF'			=> $rsjf->getMenu2('jenis_film[]', $jenis_film, true, false, 0, 'class="textbox" id="jenis_film['.$rs->fields['roid'].']" onChange="SetFilm(this.value, '.$rs->fields['roid'].');"'),
			'SID'			=> MYSID,
			#'HIDEDIS'       => (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='')? ' style="display:none" ':'', # myTask : konfirmasi kedatangan penunjang
			'HIDEDIS'       => (intval($konfirm_id) == 0 && $tgl_selesai=='')? ' style="display:none" ':'', # myTask : konfirmasi kedatangan penunjang
			'VDISPLAY'		=> ($rs->fields['bpid']==NULL || $rs->fields['bpid']=='')? '' : 'none',
			'VREADON'		=> ($rs->fields['bpid']==NULL || $rs->fields['bpid']=='')? '' : ' readonly="true" ',
			'HIDECONF'      => (($is_valid=='f' || $is_valid=='') && $tgl_selesai=='')? '' : ' style="display:none" ',
			'HIDEAFTERBILL' => ($statusbill=='Lunas')? ' style="display:none" ' : '',
			'vchecked_read'	=> ($rs->fields['is_notread']=='f')?'checked':'',
			'VSC'			=> ($rs->fields['rgrid']==91) ? '' : 'none',
			'CHKSC'			=> ($rs->fields['is_second_lock']=='t') ? 'checked' : '',
			'CB_ALAT'		=> $this->_get_combo_alat_penunjang($base, 1, $data_mapid, false, 2, $rs->fields['roid'], $rs->fields['rsid']),
			));

			// s: data item
			$data_item = ''; $ctgl	= date('Y-m-d');
			$unserialize_group_kode_brg = unserialize($rs->fields['group_kode_brg']);
			if($unserialize_group_kode_brg['input_brg'] && count($unserialize_group_kode_brg['input_brg']) > 0 && is_array($unserialize_group_kode_brg['input_brg'])) foreach($unserialize_group_kode_brg['input_brg'] as $k => $varritem) {			

				
				//$sql         = "select COALESCE( get_item_qty('".$kode_brg."',".$kode_gk.",'".$kode_satuan."','".$ctgl."',false),0) as qty";

				$sqlitem = "SELECT a.mbid, a.kode_brg, a.nama_brg, a.kode_satuan,
													 COALESCE( get_item_qty_new('".$varritem['kode_brg']."',".$ckode_gk.",a.kode_satuan,'".$ctgl."',false),0) as qty_stok,
													 COALESCE( get_item_qty_new('".$varritem['kode_brg']."',".$ckode_gk.",a.kode_satuan,'".$ctgl."',true),0) as qty_stok_rs, 
													 b.periode_id, b.selling AS harga, c.rshid
										FROM mst_barang a 
												LEFT JOIN (SELECT * 
																  FROM mst_harga_perusahaan 
																  WHERE kode_brg='".$varritem['kode_brg']."' AND hcid={$chcid} AND fgid={$cfgid}
																	  AND periode_start < '".$cperiode_date."'
																  ORDER BY periode_start DESC
																  LIMIT 1) b ON(a.kode_brg=b.kode_brg AND b.kode_brg='".$varritem['kode_brg']."' AND b.hcid=".$chcid." AND fgid=".$cfgid.")
												LEFT JOIN (SELECT x.rshid, y.kode_brg FROM radiologi_stok_history x, transaksi_d y 
																	WHERE y.kode_trans_d=x.kode_trans_d AND x.roid={$rs->fields['roid']}) c ON c.kode_brg=a.kode_brg												
										WHERE a.kode_brg='".$varritem['kode_brg']."'";
				$rsitem = $base->dbquery($sqlitem);

				$data_item .= '<tr class="'.(round($rsitem->fields['qty_stok'],2)==0 ? 'bg-color-orangeDark' : '').'">
												<td>
													<input type="checkbox" name="citem['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="citem['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['mbid'].'" '.((round($rsitem->fields['qty_stok'],2)==0 || $rsitem->fields['rshid'] > 0) ? 'disabled' : '').'>													
													<input type="hidden" name="ckode_brg['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="kode_brg['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['kode_brg'].'">
													<input type="hidden" name="cperiode_id['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="periode_id['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['periode_id'].'">
													<input type="hidden" name="cnama_brg['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="nama_brg['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['nama_brg'].'">
													<input type="hidden" name="cstok['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="cstok['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.round($rsitem->fields['qty_stok'],2).'">
													<input type="hidden" name="cstok_rs['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="cstok_rs['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.round($rsitem->fields['qty_stok_rs'],2).'">
													<input type="hidden" name="cjumlah['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="jumlah['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$varritem['qty'].'">
													<input type="hidden" name="charga['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="harga['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['harga'].'">
													<input type="hidden" name="ckode_satuan['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" id="kode_satuan['.$rs->fields['roid'].']['.$rsitem->fields['mbid'].']" value="'.$rsitem->fields['kode_satuan'].'">
												</td>
												<td>'.$rsitem->fields['kode_brg'].' '.$rsitem->fields['nama_brg'].'</td>
												<td>'.$varritem['qty'].'</td>
												<td>'.$rsitem->fields['kode_satuan'].'</td>
												<td '.($rsitem->fields['rshid'] > 0 ? 'class="bg-color-green"' : '').'>'.($rsitem->fields['rshid'] > 0 ? $base->getLang('Sudah dikurangi') : $base->getLang('Belum dikurangi')).'</td>
											 </tr>
											';
				
			}
			$tpl->assignDynamic('row',array(
				'data_item' => $data_item,
			));
			// e: data item
		
			$doc_op = $rs->fields['doc_op'];
			$ptgl++;		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
	}

	$sql_doc = "SELECT a.name_real AS doctor,a.pid
			 	FROM person a 
			 	INNER JOIN emp b ON a.pid=b.pid 
			 	INNER JOIN doctor_dept c ON b.empid=c.empid
			 	WHERE a.is_doctor='t' AND b.is_discharged='f' AND a.is_dead='f' AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad') 
			 	ORDER BY a.name_real";
	$rs_doc = $base->dbQuery($sql_doc);

	$tpl->assign(array(
	'VTOTAL'		=> $this->format_money($base,$total),
	'DOC_OP'		=> $rs_doc->getMenu2('doc_op', $doc_op, false, false, $size=0, 'class="textbox" id="doc_op" style="width:250px" '),
	'DISP_DOKTER'=> ($this->S['userdata']->is_admin || $this->S['userdata']->is_dokter) ? '' : 'style="display: none;',
	));

	/* if($this->S['userdata']->pid == 1) 
	{
		$tpl->assign('ADA_KONFIRM', 1);
	} */

	$this->tpl = $tpl;
  }/*}}}*/
  
  // PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] START
  public function _is_hasil_edit_locked($base, $no_reg, $romid, $esign_status, $sudah_kirim_reg = 0)/*{{{*/
  {
    if ($esign_status != 2 || $no_reg == '') return false;
    if (intval($sudah_kirim_reg) != 1) return false;
    return file_exists($base->kcfg['basedir'].'hasil_penunjang/RAD_'.$no_reg.'_'.intval($romid).'.pdf');
  }/*}}}*/
  // PF-247051-penyesuaian_blocking_edit_ekspertise_jika_hasil_sudah_dikirim_ke_portal_pasien[AI] END

  function _hidebe4Conf($base,$is_valid,$tgl_selesai)/*{{{*/
  {
  	if(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') { 
		$hide = ' style="display:none" ';
	}else{
		$hide = "";
	}
	return $hide;
  }/*}}}*/
  
  function _buttonConf($base,$is_valid,$tgl_selesai)/*{{{*/
  {
  	if(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') { 
		$button_conf = "<input type=button value=Confirm class='buttons' id='confirmation' style=\"color:white;background:#a90329;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
	}else{
		$button_conf = "<font <font style=\"color:#FF0000; font-family:Arial Black;\">Confirmed</font>";
	}
	return $button_conf;
  }/*}}}*/
  
  function _tipeConf($base,$is_valid,$tgl_selesai,$perujuk_id,$referrer_internal_dr,$rdid)/*{{{*/
  {
  	if(($is_valid=='f' || $is_valid=='') && $tgl_selesai=='') { 
		if($perujuk_id==NULL) {
			if(($referrer_internal_dr!=NULL)&&($referrer_internal_dr!=0)) {
				$tipeconf = "referrer_internal_dr";
            }elseif($rdid!=NULL)	{
				$tipeconf = "rdid";
            }else{
				$tipeconf = "perujuk_id_notnul";
            }
		}else{
			$tipeconf = "perujuk_id";
  		}
	}else{
		$tipeconf = "else";          
	}
	return $tipeconf;
  }/*}}}*/
  
  function _statusDrPeminta($base,$perujuk_id,$referrer_internal_dr,$referrer_name)/*{{{*/
  {
    //rujukan dokter
	$sql = "SELECT nama,pid
			FROM   list_dokter
			WHERE  is_dead='f' AND is_discharged='f'";
	$rs_prjk = $base->dbQuery($sql);
	if($perujuk_id==NULL) 
	{
		//dokter dalam rumah sakit
		if(($referrer_internal_dr!=NULL)&&($referrer_internal_dr!=0))
		{
			$dr_peminta = $rs_prjk->getMenu2('perujuk_id', $referrer_internal_dr, false, false, $size=0, 'class="textbox" id="perujuk_id" style="width:250px" ');
		}
		else
		{
		//dokter luar rumah sakit
			$dr_peminta = '<input type="textbox" name="referrer_name" id="referrer_name" value="'.$referrer_name.'" readonly="readonly"><span style="color:#f00; font-size:.7em;">bila ada perubahan, masuk ke modul registrasi pasien</span>';
		}
	}
	else
	{
		$dr_peminta = $rs_prjk->getMenu2('perujuk_id', $perujuk_id, false, false, $size=0, 'class="textbox" id="perujuk_id" style="width:250px" ');
	}
	return $dr_peminta;
  }/*}}}*/
  
	
  function _statusDrRad($base,$regpid,$romid,$tester_id)/*{{{*/
  {
	$bill_rad = $base->db->getOne("SELECT MAX (bpid)
					FROM bill_patient_row 
					WHERE regpid=$regpid AND bphid=5 AND 
					bill_id IN (SELECT roid FROM radiologi_order WHERE romid = $romid)");
	//var_dump($bill_rad);
    //echo "tester_id".$tester_id;
    //dokter radiologi
	if($bill_rad==NULL)
	{
		$sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a 
					 INNER JOIN emp b ON a.pid=b.pid 
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');
	}
	else
	{

		if($tester_id!='')
		{
		$sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a 
					 INNER JOIN emp b ON a.pid=b.pid 
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad'
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');

//			$DOC_LIST = $base->dbGetOne("SELECT a.name_real FROM person a WHERE a.pid = ".$tester_id);
	//		$DOC_LIST .= "<input type=\"hidden\" name=\"doctor_id\" id=\"doctor_id\" value=\"".$tester_id."\">";
		}
		else
		{
			//yahya temporary
			//$DOC_LIST = '-';
			$sql_drad = "SELECT DISTINCT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
					 FROM person a 
					 INNER JOIN emp b ON a.pid=b.pid 
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE true ---LOWER(dept_code)='rad' 
						--OR  LOWER(dept_code)='jntng' 
						--OR  LOWER(dept_code)='gigi'
						--OR LOWER(dept_code)='obg'
					   ) ORDER BY doctor";
			$rs_drad = $base->dbquery($sql_drad);
			$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');
		}
	}
	return $DOC_LIST;
  }/*}}}*/
					
  function _statusDrRad_old($base,$tgl_selesai,$tester_id)/*{{{*/
  {
    //dokter radiologi
	if($tgl_selesai=='')
	{
		$sql_drad = "SELECT b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
					 FROM person a 
					 INNER JOIN emp b ON a.pid=b.pid 
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
						--OR  LOWER(dept_code)='jntng' 
						--OR  LOWER(dept_code)='gigi'
						--OR LOWER(dept_code)='obg'
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');
	}
	else
	{
		if($tester_id!='')
		{
			$DOC_LIST = $base->dbGetOne("SELECT a.name_real FROM person a WHERE a.pid = ".$tester_id);
			$DOC_LIST .= "<input type=\"hidden\" name=\"doctor_id\" id=\"doctor_id\" value=\"".$tester_id."\">";
		}
		else
		{
			$DOC_LIST = '-';
		}
	}
	return $DOC_LIST;
  }/*}}}*/
  	
  function _statusOrderCito($base,$tgl_selesai,$is_cito,$statusbill)/*{{{*/
  {
 	//cito order
	if($tgl_selesai=='')
	{
		if($statusbill=='Lunas'){
			$cito = ($is_cito=='t')? $base->getLang('Ya'):$base->getLang('Tidak');
		}else{
			if($is_cito=="t") $arcito['t'] = " SELECTED "; else $arcito['f'] = " SELECTED ";
			$cito = "<select class=\"textbox\" name=\"is_cito\" name=\"is_cito\"> 
					 <option value=\"t\" ".$arcito['t'].">".$base->getLang('Ya')."</option>
					 <option value=\"f\" ".$arcito['f'].">".$base->getLang('Tidak')."</option>
					 </select>";
		}
	}
	else
	{
		$cito = ($is_cito=='t')? $base->getLang('Ya'):$base->getLang('Tidak');
	}
	return $cito;
  }/*}}}*/
  
  function _statusScan($base,$tgl_selesai,$isi)/*{{{*/
  {
  	//noscan
	//if($tgl_selesai==''){ 
		$no_scan = '<input type="text" name="no_scan" id="no_scan" value="'.$isi.'" />';
	/*}else{
		$no_scan = $isi;
	}*/
	return $no_scan;
  }/*}}}*/
  	
  function _statusBayar($base,$regpid,$romid)/*{{{*/
  {
	//status bayar
	$sql_ss = "SELECT (CASE WHEN count(bp.bpid)>0 THEN 'Lunas' ELSE 'Belum Bayar' END) as jml
			   FROM radiologi_order ro 
			   LEFT JOIN (SELECT bpid,bill_id FROM bill_patient_row WHERE regpid='$regpid' AND bphid=5) bp ON bp.bill_id = ro.roid 
			   WHERE ro.romid = $romid";
	$statustag = $base->dbGetOne($sql_ss);
	return $statustag;
  }/*}}}*/
  
  function sub_popup_tambah_petugas($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('select_petugas.html');
	$tpl->defineDynamicBlock(array('row'));
	$keyw = strtolower($this->get_var('keyw',''));
	$tpl->assign(array(
	'SID'  => MYSID,
	'KEYW' => $keyw,
	));
	
	if($keyw!='') $addsql = " AND lower(a.name_real) LIKE lower('%$keyw%') ";
	$sql = "SELECT a.name_real AS name, a.pid 
            FROM person a 
				INNER JOIN emp b ON a.pid=b.pid
				INNER JOIN doctor_dept c ON b.empid=c.empid
        WHERE --a.is_nurse='t' AND 
				  b.is_discharged='f' AND a.is_dead='f' AND
				  c.did = 16 AND a.is_doctor = 'f'
				  $addsql
			ORDER BY a.name_real";
	//echo '<pre>'.$sql.'</pre>';
	if(!empty($this->P))  
		$arr=$this->P;
	else if(!empty($this->Q)) 
		$arr=$this->Q;
	$p = new TeraNavbar($base,'row');
	$p->show_page_num = false;
	$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
	if($rs->EOF)
	{
	  $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
	}
	$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
	while (!$rs->EOF)
	{
		$tpl->AssignDynamic('row', array(
		'VNO'	   => $no++,
		'VTDKNAME' => $rs->fields['name'],
		'VPID'     => $rs->fields['pid'],
		));
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	}
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_tambah_tindakan($base)/*{{{*/
  {
	//  $base->db->debug = true;
	$tpl = $base->_get_tpl('select_tdkrad.html');
	$tpl->defineDynamicBlock(array('row'));
	
	//die();
	$keyw = strtolower($this->get_var('keyw',''));
	
	$rgrid = $this->get_var('rgrid');
	$regpid = $this->get_var('regpid');
	$romid = $this->get_var('romid',0);
	//cek penambahan tindakan (pasien tutup kunjungan) digeneral setup by rino 
	$sql_patient = "SELECT is_discharged FROM regpatient WHERE regpid = $regpid";
	$sql_patient_cek = $base->dbgetOne($sql_patient);
	if ($sql_patient_cek == 't'){
		$sql_general = "SELECT data FROM configs_rs WHERE confname = 'penambahan_tindakan'";
		$general_cek = $base->dbgetOne($sql_general);
		if ($general_cek == 'f'){
				die('<script language="javascript">
				window.alert(\''.$base->getLang('Tambah Tindakan Gagal,status pasien sudah tutup kunjungan! Cek setingan di General Setup. ').'\');
				window.close();
				</script>');
		}
	}
	$sqg = "select rad_group_name, rgrid from radiologi_group order by rad_group_name";
	$rg = $base->dbQuery($sqg);		
	$mkat = $rg->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox"');
	
	$hcid = $this->get_var('hcid',0);
	$sqc = "select class_name, hcid from hotel_class order by class_name";
	$rc = $base->dbQuery($sqc);		
	$VCLASS = $rc->getMenu2('hcid', $hcid, false, false, 0, 'class="textbox" id="hcid" ');
	//var_dump($regpid);
	$fgid=$base->dbGetOne("SELECT b.fgid FROM regpatient a LEFT JOIN insurance_firm b ON a.ifirm_id=b.ifirm_id WHERE a.regpid={$regpid}");
	if($fgid=='') $fgid=1;
	
	$tpl->assign(array(
		'SID'  => MYSID,
		'KEYW' => $keyw,
		'HCID' => $hcid,
		'GRP'  => $mkat,
		'REGPID'  => $regpid,
		'ROMID'	=> $romid,
		'VCLASS' => $VCLASS,
	));

	/*
	// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
	if ($fgid == 3) $addsql = " AND LOWER(rs.jenis_periksa) LIKE '%inhealth%'";
	else $addsql = " AND LOWER(rs.jenis_periksa) NOT LIKE '%inhealth%'";
	*/
	
	$kat = ($rgrid!=0)?" and rg.rgrid=".$rgrid : "";
	$key = ($keyw!='')?" and lower(rs.jenis_periksa) like '%%".strtolower($keyw)."%%' " : "";
	//sql select
	$sql = "SELECT rs.rsid, rs.jenis_periksa, rg.rgrid, rg.rad_group_name 
			FROM radiologi_setup rs 
				INNER JOIN radiologi_group rg ON rs.rgrid=rg.rgrid 
			WHERE rs.rsid NOT IN (SELECT rsid FROM radiologi_order WHERE romid = $romid) $key $kat {$addsql}
			ORDER BY rg.rad_group_name, rs.jenis_periksa";
	$rs = $base->dbquery($sql);
	
	$tgl_order = $base->dbgetone("SELECT tgl_order FROM radiologi_order_mst WHERE romid = ".$romid);
	$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_order);
	
	if(!empty($this->P))  
		$arr=$this->P;
	else if(!empty($this->Q)) 
		$arr=$this->Q;
	$p = new TeraNavbar($base,'row');
	$p->show_page_num = false;
	$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
	if($rs->EOF)
	{
	  $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
	}
	$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
	while (!$rs->EOF)
	{
		
		$tarif_khusus = $base->dbgetone("SELECT tarif_khusus
										 FROM radiologi_tarif 
										 WHERE hcid=".$hcid." AND 
										 		fgid=".$fgid." AND 
												rsid=".$rs->fields['rsid']." AND
												periode_start <= '".$periode_date."' AND 
												is_active ='t' AND 
												tarif_khusus > 0
										ORDER BY  periode_start DESC
										LIMIT 1");
		// kalau tarif kosong cek group umum
		if($tarif_khusus=='' || $tarif_khusus ==0)
		{
			$tarif_khusus = $base->dbgetone("SELECT tarif_khusus
											 FROM radiologi_tarif 
											 WHERE hcid=".$hcid." AND 
													fgid=1 AND 
													rsid=".$rs->fields['rsid']." AND
													periode_start <= '".$periode_date."' AND 
													is_active ='t' AND 
													tarif_khusus > 0
											ORDER BY  periode_start DESC
											LIMIT 1");
		}
		
		$tpl->AssignDynamic('row', array(
			'VNO'	    => $no++,
			'VKATEGORI' => $rs->fields['rad_group_name'],
			'VTDKNAME'  => $rs->fields['jenis_periksa'],
			'VTARIF'    => $this->format_money($base,$tarif_khusus),
			'VPID'      => $rs->fields['pid'],
			'VRSID'		=> $rs->fields['rsid'],
		));
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	}
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_updateCito($base)/*{{{*/
  {
  	//$base->db->debug = true;
	$roid  	 = $this->get_var('roid',0);
	$regpid  = $this->get_var('regpid',0);
	$romid   = $this->get_var('romid',0);
	$is_cito = $this->get_var('is_cito','f');
	
	$base->db->beginTrans();
	$sql1 = "SELECT bpid
			 FROM bill_patient_row
			 WHERE bphid=5 
			   AND regpid=$regpid 
			   AND bill_id=$roid";
	$cek_bpid = $base->dbgetOne($sql1);
	if ($cek_bpid != '') //sudah di closed bill nya ...
	{
	  $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Update cito tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
	  return;
	}
	$sql = "UPDATE radiologi_order SET is_cito = '$is_cito' WHERE roid='$roid'";
	$ok = $base->dbquery($sql);
	if($base->db->debug == true)
	{
		$base->db->rollbackTrans();
		die('DEBUG');
	}
	
	if ($ok){
		$base->db->commitTrans();
		die("<script>window.location.replace('?mod=radiologi_list_order_edit&regpid=".$regpid."&romid=".$romid."&action=edit&".MYSID."');</script>");
	}else{
		htmldie('Error: ' . $base->db->errormsg());
	}
  }/*}}}*/

  	// log
	function log_radiologi_order($base, $action, $romid, $docter_new ,$user_id = null) {
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans(); // Mulai transaksi
		try {
			// Ambil data dari radiologi_order_mst
			$sql = "SELECT * FROM radiologi_order_mst WHERE romid = " . intval($romid);
			$rs = $base->dbQuery($sql);

			if ($rs && !$rs->EOF) {
				$data = $rs->fields;

				$record = [
					'log_action' => $action,
					'log_time' => date('Y-m-d H:i:s'),
					'log_user_id' => $user_id,
					'log_doctor_id' => $docter_new
				];

				if (is_array($data)) {
					$record = array_merge($record, $data);

					$rsLog = $base->dbQuery("SELECT * FROM radiologi_order_mst_log WHERE 1=2");
					$sqlInsert = $base->db->getInsertSQL($rsLog, $record);

					if ($sqlInsert != '') {
						$base->dbQuery($sqlInsert);
					}
				}
			}

			$base->db->CommitTrans(); // Jika sukses
		} catch (Exception $e) {
			$base->db->RollbackTrans(); // Jika gagal
			echo "Log gagal disimpan: " . $e->getMessage();
		}
	}


	function sub_radiologi_list_order_act_v2 ($base) /*{{{*/
	{

		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;		
		$regpid        = $this->get_var('regpid');
		$romid         = $this->get_var('romid');
		$rsid          = $this->get_var('rsid');
		$doctor_id     = $this->get_var('doctor_id');
		$perujuk_id    = $this->get_var('perujuk_id');
		$jaga_id       = $this->get_var('jaga_id');
		$tgl_selesai   = date("Y-m-d H:i:s");
		$referrer_name = $this->get_var('referrer_name');
		$is_finished   = $this->get_var('is_finished');
		$roid      	   = $this->get_var('roid');
		$id_radio      = $this->get_var('id_radio');
		$nm_radio      = $this->get_var('nm_radio');
		$nj_radio      = $this->get_var('nj_radio');
		$tgl1      	   = $this->get_var('tgl1');
		$result_note   = $this->get_var('result_note');
		$kesimpulan		= $this->get_var('kesimpulan', '', 'txt');
		$cis_kritis    = $this->get_var('cis_kritis'); #tid=111530
		$jml_film      = $this->get_var('jml_film');
		$jml_cd      = $this->get_var('jml_cd');
		$mapid	   	   = $this->get_var('mapid');
		$jenis_film	   = $this->get_var('jenis_film');
		$noscan        = $this->get_var('noscan');
		$no_scan       = $this->get_var('no_scan');
		$pid_petugas   = $this->get_var('pid_petugas');
		$nama_petugas  = $this->get_var('nama_petugas');
		$doc_op        = $this->get_var('doc_op', 'NULL');
		$userid        = $_SESSION['userdata']->pid;
		
		if(strlen($this->P['ms']) == 1)
		{
			$mounth = '0'.$this->P['ms'];
		}
		else
		{
			$mounth = $this->P['ms'];
		}
		
		if(strlen($this->P['ds']) == 1)
		{
			$date = '0'.$this->P['ds'];
		}
		else
		{
			$date = $this->P['ds'];
		}
		
		$tgl_waktu_ambil = $this->P['ys'].'-'.$mounth.'-'.$date.' '.$this->P['js'].':00';

		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();

		$hasil['hasil1']=$this->get_var('hasil1');
		$hasil['hasil2']=$this->get_var('hasil2');
		$hasil['hasil3']=$this->get_var('hasil3');
		$hasil['hasil4']=$this->get_var('hasil4');
		$hasil['hasil5']=$this->get_var('hasil5');
		$hasil['hasil6']=$this->get_var('hasil6');
		$hasil['hasil7']=$this->get_var('hasil7');
		$hasil['hasil8']=$this->get_var('hasil8');
		$hasil['hasil9']=$this->get_var('hasil9');
		$hasil['hasil10']=$this->get_var('hasil10');
		$hasil['hasil11']=$this->get_var('hasil11');
		$hasil['hasil12']=$this->get_var('hasil12');
		$hasil['hasil13']=$this->get_var('hasil13');
		$hasil['hasil14']=$this->get_var('hasil14');
		$hasil['hasil15']=$this->get_var('hasil15');
		$hasil['hasil16']=$this->get_var('hasil16');
		$hasil['hasil17']=$this->get_var('hasil17');
		$hasil['hasil18']=$this->get_var('hasil18');
		$hasil['hasil19']=$this->get_var('hasil19');
		$hasil['hasil20']=$this->get_var('hasil20');
		$hasil['hasil21']=$this->get_var('hasil21');
		$hasil['hasil22']=$this->get_var('hasil22');
		$hasil['hasil23']=$this->get_var('hasil23');
		$hasil['hasil24']=$this->get_var('hasil24');
		$hasil['hasil25']=$this->get_var('hasil25');
		$hasil['hasil26']=$this->get_var('hasil26');
		$hasil['hasil27']=$this->get_var('hasil27');
		$hasil['hasil28']=$this->get_var('hasil28');
		$hasil['hasil29']=$this->get_var('hasil29');
		$hasil['hasil30']=$this->get_var('hasil30');
		$hasil['hasil31']=$this->get_var('hasil31');
		$hasil['hasil32']=$this->get_var('hasil32');
		$hasil['hasil33']=$this->get_var('hasil33');
		$hasil['hasil34']=$this->get_var('hasil34');
		$hasil['hasil35']=$this->get_var('hasil35');
		$hasil['hasil36']=$this->get_var('hasil36');

		// insert all log sebelum di edit
		$this->log_radiologi_order($base, 'UPDATE', $romid, $doctor_id ,$_SESSION['userdata']->pid);

		$ok = true;
		if ($is_finished == 't')
		{
			if ($doctor_id != '') $upd_tester = ", tester_id = ".$doctor_id;
			if ($jaga_id != '') $upd_jaga = ", jaga_id = ".$jaga_id;
			if ($perujuk_id != '') $upd_perujuk = ", perujuk_id = ".$perujuk_id;
			if ($no_scan != '') $upd_scan = ", no_scan = '".$no_scan."'";
			if (!empty($pid_petugas)) $upd_ppet = ", petugas_pid = '".serialize($pid_petugas)."'";
			if (!empty($nama_petugas)) $upd_npet = ", petugas_nama = '".serialize($nama_petugas)."'";
	
			$sql_rom = "UPDATE radiologi_order_mst
						SET tgl_selesai = '$tgl_selesai',
							status		= '$is_finished',
							tgl_waktu_ambil		= '$tgl_waktu_ambil',
							hasil = '".serialize($hasil)."',
							tipe_echo = '".$this->get_var('tipe_echo')."'
							$upd_tester
							$upd_jaga
							$upd_perujuk
							$upd_scan
							$upd_ppet
							$upd_npet
						WHERE romid = ".$romid;


			/* S : INSERT API LOG UNTUK KEBUTUHAN KIRIM KE ENDPOINT MOBILE */
			/* cek dulu apakah sudah ada data di tabel api_log nya */
			$cekLog = $base->dbGetOne("SELECT data FROM api_log WHERE tipe = 'rad' AND id_order = $romid");
			$configMobile = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'mobileapps_v2'");

			$pid_pas = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid={$regpid}");


			if ( $pid_pas && !$cekLog && $configMobile == 't' )
			{

				// SEND NOTIF WA
					$rs = $base->dbQuery("SELECT mobile_nr1 FROM person a WHERE a.pid = ".$pid_pas);
					$hp = $rs->fields['mobile_nr1'];
					if ($hp) {
						$msg = 'Hasil Radiologi untuk order *'.$romid.'* sudah ada. Anda dapat melihatnya langsung dari mobile apps.';
						$token = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'token_wablas'");
				    		$url_master = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'url_wablas'");
				    		$curl = curl_init();
				    		$data = array(
						        'phone'   => $hp,
						        'message' => $msg,
						    );
					    $api_method = 'send-message';
					    $arrheader =  array(
					      "Authorization: ".$token,
					    );

					    curl_setopt($curl, CURLOPT_HTTPHEADER, $arrheader);
					    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
					    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
					    curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
					    curl_setopt($curl, CURLOPT_URL, $url_master."api/".$api_method);
					    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
					    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

					    $result = curl_exec($curl);
					    curl_close($curl);
					    // $data_return = json_decode($result, true);
					    // if ($data_return['message'] == 'successfully sent text' || $data_return['message'] == 'successfully sent image message from local' || $data_return['status'] == 1)
					    //   echo "Pesan terkirim";
					    // else
					    //   echo "Pesan gagal terkirim";
						}
				// die();
				// SEND NOTIF WA

				$judul = 'Notifikasi Hasil Pemeriksaan';
				$pesan = 'Hasil Radiologi untuk order #'.$romid.' sudah ada Anda dapat melihat hasilnya langsung dari mobile apps. Untuk melihat detail hasil pemeriksaan, silahkan akses menu Hasil Pemeriksaan';

				$json_data = array(
					'pid' => $pid_pas,
					'judul' => $judul,
					'pesan' => $pesan,
					'tipe' => 'rad',
				);
				// $this->myprint_r($json_data);
				$modRequest	= $this->mobileRequest('/push/notification/pid', $json_data, false);
			}
			/* E : INSERT API LOG UNTUK KEBUTUHAN KIRIM KE ENDPOINT MOBILE */

			// perubahan dilakukan di modul registrasi pasien
			/*
			if (!empty($regpid) && !empty($referrer_name))
				$sql_reff = "UPDATE regpatient SET referrer_name = '$referrer_name' WHERE current_dept_nr = 16 AND regpid = ".$regpid;
			*/
		}
		else
		{
			if ($doctor_id != '') $upd_tester = ", tester_id = ".$doctor_id;
			if ($jaga_id != '') $upd_jaga = ", jaga_id = ".$jaga_id;
			if ($perujuk_id != '') $upd_perujuk = ", perujuk_id = ".$perujuk_id;
			if ($no_scan != '') $upd_scan = ", no_scan = '".$no_scan."'";
			if (!empty($pid_petugas)) $upd_ppet = ", petugas_pid = '".serialize($pid_petugas)."'";
			if (!empty($nama_petugas)) $upd_npet = ", petugas_nama = '".serialize($nama_petugas)."'";

			$sql_rom = "UPDATE radiologi_order_mst
						SET tgl_selesai = '$tgl_selesai',
							status		= '$is_finished',
							tgl_waktu_ambil		= '$tgl_waktu_ambil',
							hasil = '".serialize($hasil)."',
                                                        tipe_echo = '".$this->get_var('tipe_echo')."'
							$upd_tester
							$upd_jaga
							$upd_perujuk
							$upd_scan
							$upd_ppet
							$upd_npet
						WHERE romid = ".$romid;
		}

		/* ini untuk logging perubahan tester / dokter baca */
		if ( $romid && $doctor_id )
		{
			$e_tester_id = $base->dbGetOne("SELECT tester_id FROM radiologi_order_mst WHERE romid = $romid");

			/* jika dokter yg existing beda dengan dokter yg dikirim, maka insert log */
			if ( $e_tester_id != $doctor_id )
			{
				$datalog = array();
				$datalog['tipe'] 						= 'rad';
				$datalog['table_id'] 				= $romid;
				$datalog['field'] 					= 'tester_id';
				$datalog['old_value'] 			= $e_tester_id ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = $e_tester_id") : '';
				$datalog['old_value_id'] 		= $e_tester_id;
				$datalog['new_value'] 			= $doctor_id ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = $doctor_id") : '';
				$datalog['new_value_id'] 		= $doctor_id;
				$datalog['create_time'] 		= 'NOW()';
				$datalog['create_id'] 			= $this->S['userdata']->pid;

				$s_log = "SELECT * FROM changelog_lab_rad WHERE 1 = 2";
				$r_log = $base->dbQuery($s_log);
				$e_log = $base->db->GetInsertSQL($r_log, $datalog);
				$ok = $base->dbQuery($e_log);

				if( !$ok )
				{
					$base->db->RollbackTrans();
					die('ERROR WHILE LOGGING');
				}
			}
		}

		$ok = $base->dbQuery($sql_rom);
		// if ($ok && $sql_reff != '') $base->dbQuery($sql_reff);

		// checking group_kode_brg
		$sq1 = "SELECT * FROM log_lab_rad WHERE romid = ".$romid;
		$r1 = $base->dbQuery($sq1);

	    if (!$r1_EOF)
		{
			while (!$r1->EOF)
			{
				if (!$ok) break;

				$sqi = "UPDATE stok_gudang_kecil SET jumlah = jumlah + ".$r1->fields['log_jumlah']." WHERE id_stok = ".$r1->fields['id_stok'];
				$ok = $base->dbQuery($sqi);

				$r1->MoveNext();
			}

			if (!$ok) break;

			$sqi = "DELETE FROM log_lab_rad WHERE romid = ".$romid;
			$ok = $base->dbQuery($sqi);
	        }

		if ($ok)
		{
			$base->kcfg['soft_error'] = false;
			// $base->db->CommitTrans();
		}
		else
		{
			$base->kcfg['soft_error'] = false;
			$base->db->RollbackTrans();
			$this->sub_radiologi_list_order_edit_v2($base);
		}

		if (!empty($roid))
		{
			$read = $this->get_var('read');
			$second_lock = $this->get_var('second_lock');

			$record_det['modify_id'] 	= $userid;
			$record_det['modify_time']	= date("Y-m-d H:i:s");

			foreach ($roid as $k=>$v)
			{
				$roid = $v;
        			$is_notread_db = $base->dbGetone("SELECT is_notread FROM radiologi_order WHERE roid = ".$roid);
				
				$is_kritis = ($cis_kritis[$v] == 't') ? 't' : 'f'; #tid=111530

				$record_det['tgl_selesai'] 	= $tgl1[$k].' '.date("H:i:s");
				$record_det['diagnosa'] 	= $result_note[$v];
				$record_det['tester_id'] 	= $doctor_id;
				$record_det['jml_film'] 	= $jml_film[$k];
				$record_det['jml_cd'] 		= $jml_cd[$k];
				$record_det['mapid']		= $mapid[$k];
				$record_det['jenis_film']	= $jenis_film[$k];
				$record_det['no_scan'] 		= $noscan[$k];
				$record_det['doc_op'] 		= $doc_op;
				$record_det['is_kritis'] 		= $is_kritis; #tid=111530
				$record_det['kesimpulan'] 	= $result_note[$v];

				// icep,030114
	            // jika read = t maka is_notread = f, jika read = f maka is_notread = t, artinya cost_dr nya tidak di isi, saler_rs = amount + potongan
	            #$is_notread = $read[$v] == 't' ? 'f' : 't';
	            $is_notread = 'f';

	            $record_det['is_notread'] = $is_notread;

				$sql = "SELECT * FROM radiologi_order WHERE roid = ".$roid;
				$rs_radiologi = $base->dbQuery($sql);
				$sql_edit = $base->db->GetUpdateSQL($rs_radiologi, $record_det);

				if ($sql_edit != '')
				{
					$rs = $base->dbQuery($sql_edit);

					if (!$rs)
					{
						$this->page_msg = $base->getLang('Ada Kesalahan insert data result !') . $base->db->errormsg();
						$this->sub_radiologi_search_order_edit($base);
					}
				}

				// $doctor_bprow = $base->dbGetOne("SELECT doctor_id FROM bill_patient_row WHERE regpid = $regpid AND bill_id = ".$roid);
				$doctor_bprow = $base->dbGetOne("SELECT doctor_id FROM bill_patient_row WHERE bphid = 5 AND bill_id = ".$roid);
        if (($doctor_id != '' && $doctor_id != $doctor_bprow) || ($is_notread_db != $is_notread && $is_notread == 't'))
				{
					if ($doctor_bprow !='')
					{
						// $bpid = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid = $regpid AND bill_id = ".$roid);
						$bpid = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid = 5 AND bill_id = ".$roid);
						if ($bpid != '')
						{
							$sql2 = "SELECT bpid, amount, amount_paid FROM ap_medical_service WHERE bpid = $bpid AND pid IN (".intval($doctor_bprow) .",".$doctor_id.")";
							$rs_ap = $base->dbQuery($sql2);

				    		$ap_created = $rs_ap->fields['bpid'];
				    		if ($ap_created != '')
				    		{
				    			$base->db->RollbackTrans();

				    			if ($doctor_id != '' && $doctor_id != $doctor_bprow)
                    die('<script language="javascript">alert("AP DOKTER SUDAH DI AKUI!\nTIDAK BISA EDIT DOKTER PEMERIKSA"); window.history.back(-1);</script>');
                  elseif ($is_notread_db != $is_notread && $is_notread == 't')
                    die('<script language="javascript">alert("AP DOKTER SUDAH DI AKUI!\nTIDAK BISA EDIT FITUR BACA"); window.history.back(-1);</script>');
                  else
                    die('<script language="javascript">alert("AP DOKTER SUDAH DI AKUI!"); window.history.back(-1);</script>');
				    		}
						}
					}
				}

				$tester_name = $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$doctor_id);
				$nama_param = $base->dbGetone("SELECT b.jenis_periksa FROM radiologi_order a, radiologi_setup b WHERE b.rsid = a.rsid AND a.roid = ".$roid);
				$cek_cito = $base->dbGetone("SELECT is_cito FROM radiologi_order WHERE roid = ".$roid);
				$desc_bill = $cek_cito == 't' ? $nama_param.'[CITO]' : $nama_param;
				$desc_bill .= ' [ '.$tester_name.' ]';
				// $update_bill_patient_row = $base->dbQuery("UPDATE bill_patient_row SET doctor_id = $doctor_id, description = '$desc_bill' WHERE regpid = $regpid AND bill_id = ".$roid);
				$update_bill_patient_row = $base->dbQuery("UPDATE bill_patient_row SET doctor_id = $doctor_id, description = '$desc_bill' WHERE bphid = 5 AND bill_id = ".$roid);

				if ($rs)
				{
					$cek_rgrid = $base->dbGetone("SELECT rgrid FROM radiologi_setup WHERE rsid IN (SELECT rsid FROM radiologi_order WHERE roid = $roid)");
					$rs_sla = $base->dbQuery("SELECT pid, reg_date FROM regpatient WHERE regpid = ".$regpid);

					if ($cek_rgrid == 91)
					{
						$rec_sl['regpid'] 			= $regpid;
						$rec_sl['pid'] 				= $rs_sla->fields['pid'];
						$rec_sl['reg_date'] 		= $rs_sla->fields['reg_date'];
						$rec_sl['romid'] 			= @intval($this->P['romid']);
						$rec_sl['roid'] 			= $roid;
						$rec_sl['is_second_lock']	= $second_lock[$v] == '' ? 'f' : $second_lock[$v];
						$rec_sl['create_id'] 		= $rec_sl['modify_id'] = $userid;

						$chk_data = $base->dbGetone("SELECT 'ada' FROM second_lock_abvs WHERE roid = ".$roid);
						if ($chk_data == 'ada')
						{
							$sq2 = "SELECT * FROM second_lock_abvs WHERE roid = ".$roid;
							$r2 = $base->dbQuery($sq2);
							$sqli = $base->db->GetUpdateSQL($r2, $rec_sl);
						}
						else
						{
							$sq2 = "SELECT * FROM second_lock_abvs WHERE 1 = 2";
							$r2 = $base->dbQuery($sq2);
							$sqli = $base->db->GetInsertSQL($r2, $rec_sl);
						}

						$rs = $base->dbQuery($sqli);
					}
				}
			} // end perulangan
		} // jika ga mepti roid
		//

		$is_satusehat_enabled = 't';
                $kirim_satusehat_submitted = 't';
                $should_send_satusehat = false;

                if ($is_satusehat_enabled) {
                        $current_flag_raw = strtolower((string)$base->dbGetOne("SELECT satusehat FROM regpatient WHERE regpid = ".$regpid));
                        $should_send_satusehat = in_array($current_flag_raw, array('t','true','1'), true);
                        if (in_array($kirim_satusehat_submitted, array('1','t','true'), true)) {
                                $kirim_satusehat_value = 't'; 
                                $new_flag = in_array($kirim_satusehat_value, array('t','true','1','on'), true) ? 't' : 'f';
                                $base->dbQuery("UPDATE regpatient SET satusehat = '".$new_flag."' WHERE regpid = ".$regpid);
                                $should_send_satusehat = ($new_flag === 't');
                        }
                }

                if ($is_satusehat_enabled && $should_send_satusehat) {
                        require_once __DIR__ . '/../satusehat/satusehat.inc.php';
                        loadclass('modules.pacs');
                        $pacs = new pacs($base);
                        $logCheck = $base->dbQuery("SELECT status_kirim, status_code, resp_error, created_at
                                                        FROM logsatusehat_manual
                                                        WHERE regpid = '".intval($regpid)."'
                                                                AND tipe = 'Create Encounter'
                                                        ORDER BY created_at DESC
                                        LIMIT 1");

                        if($logCheck->EOF || $logCheck->fields['status_code'] != 200){
                                    $satusehatResult = $pacs->_send_satusehat_radencounter($base, $regpid);
                        }

                        $logCheck = $base->dbQuery("SELECT status_kirim, status_code, resp_error, created_at
                                                        FROM logsatusehat_manual
                                                        WHERE regpid = '".intval($regpid)."'
                                                                AND tipe = 'Create Radiology Service Request'
                                                        ORDER BY created_at DESC
                                        LIMIT 1");

                        if ($logCheck->EOF || $logCheck->fields['status_code'] != 200) {
                                $result = $pacs->_send_satusehat_radorder($base, $regpid);
                        }

		}

	  // s: data item
		$ret['err'] = 1;
		$citem = $this->get_var('citem');
		if($citem && count($citem) > 0 && is_array($citem)) 
		{
			loadClass('modules.penggunaan_obat');
			$po = new penggunaan_obat($base,'_dummy');
			$ret = $po->sub_act_resep_baru_not_billed($base);
		}

		if($ret['err']==2) {
			$base->db->RollbackTrans();
			die('Failed!' . $ret['msg']);
		}			
		// e: data item

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();
			die('TEST :)');
		}

		if ($rs)
		{
			$base->db->CommitTrans();
			if($is_finished == 't'){
	
				//$this->sub_radiologi_search_order_edit($base);
				die("<script language='javascript'>
                                        window.open('print.php?mod=radiologi_result&romid=".$romid."','Window1','menubar=no,,,toolbar=no');
                                        location.replace('?mod=radiologi_search_order&cmd=radiologi_search_order&Submit=Cari&romid=".$romid."&".MYSID."');
                                </script>");	
			}else{
				die("<script>
                                        //alert('Hasil Pemeriksaan Berhasil Disimpan!');
                                        window.open('print.php?mod=radiologi_result&romid=".$romid."','Window1','menubar=no,,,toolbar=no');
                                        location.replace('?mod=radiologi_list_order_edit&Submit=Cari&regpid=".$regpid."&romid=".$romid."&action=edit&".MYSID."');
                                </script>");
			}
		}
		else
		{
			$base->db->RollbackTrans();
			$this->page_msg = $base->getLang('Ada Kesalahan insert data result !') . $base->db->errormsg();
			$this->sub_radiologi_search_order_edit_v2($base);
		}
  	} /*}}}*/

   	// zuly
	function sub_searchRad($base) /*{{{*/
    {
			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
			/*
			$fgid = $this->get_var('fgid');
			if ($fgid == 3) $addsql = " AND LOWER(a.jenis_periksa) LIKE '%inhealth%'";
			else $addsql = " AND LOWER(a.jenis_periksa) NOT LIKE '%inhealth%'";
			*/

			$q   = $this->get_var('q');
    		$sql = "SELECT a.rsid, a.jenis_periksa  
					FROM radiologi_setup a,radiologi_group b 
					WHERE a.rgrid=b.rgrid AND lower(a.jenis_periksa) LIKE lower('%$q%')
							AND is_active = 't' {$addsql}
					ORDER BY a.jenis_periksa";
            $rs  = $base->dbQuery($sql);
    		while(!$rs->EOF)
    		{    
  				  echo ($rs->fields['jenis_periksa'].'|'.$rs->fields['rsid']."\n");				
    			$rs->moveNext();
    		}
            
            die();
    		
     }/*}}}*/
	 
	 function sub_getItem($base)/*{{{*/
	{
		$rsid = $this->get_var('rsid');
		$fgid = $this->get_var('fgid',1);
		
		/*$sql ="SELECT a.rsid,a.jenis_periksa,b.tarif_khusus 
				FROM radiologi_setup a 
					LEFT JOIN radiologi_tarif b ON (a.rsid=b.rsid AND b.hcid=0 AND b.fgid=1) 
				WHERE 1=1 AND a.rsid={$rsid}
				ORDER BY a.jenis_periksa";*/
				
		$sql ="SELECT a.rsid,a.jenis_periksa ,
						(SELECT b.tarif_khusus
						 FROM radiologi_tarif b 
						 WHERE a.rsid=b.rsid AND b.hcid=0 AND b.fgid={$fgid} AND
								b.periode_start <= now() AND b.is_active = 't' AND b.tarif_khusus > 0
						 ORDER BY b.periode_start DESC 
						 LIMIT 1) as tarif_khusus
				FROM radiologi_setup a 
				WHERE 1=1 AND a.rsid={$rsid} AND is_active = 't'
				ORDER BY a.jenis_periksa";
		$rs  = $base->dbQuery($sql);
		
		$dtJSON = array();
		if($rs->EOF)
		{
			$dtJSON[] = array('status'=>'0');
		}
		else
		{   
			$dtJSON[] = array('status'=>'1');
			while(!$rs->EOF)
			{
				$dtJSON[] = $rs->fields;
				$rs->movenext();
			}
		}
			
		die(json_encode($dtJSON));
	}/*}}}*/
	//end zuly
	
	function sub_lap_dokter_rujukan($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug=true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			//edit Icep 22 Juli 2011
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_dokter_rujuk2'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_dokter_rujuk_rad_excel.html');
			//$tpl=$base->_get_tpl('lap_dokter_rujuk2_excel.html');
			// CSS. dadan 2006-08-31
			/*$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose($fd);
			$tpl->assign('STYLE.CSS'	, $css);*/
		}
		else
		{
			$tpl=$base->_get_tpl('lap_dokter_rujuk_rad.html');
		}
		$tpl->defineDynamicBlock('row');
		
		$dp = new dateparse;
		
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y) $y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		
		$d2=$this->get_var('d2');
		if($d2) $m2=$this->get_var('m2');
		if(!$d2) $d2=date("d");
		if($m2) $y2=$this->get_var('y2');
		if(!$m2) $m2=date("m");
		if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
		if(!$y2)  $y2=date("Y");
		if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
		
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
		$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
		$tgl_key = date('Y-m-d',$tstamp);
		$tgl_key2=date('Y-m-d',$tstamp2);
		$tgl_key3=date('Y-m-d',$tstamp3);
		$doc_id = $this->get_var('doc_id');
		$rgrid = $this->get_var('rgrid');
		$rad_asal_dok = $this->get_var('rad_asal_dok','all');
		
		if($rad_asal_dok=='all')
		{
			$sql_dr = "(select name_real, pid, 'Dalam RS' from person where pid<0 AND is_doctor='t' order by lower(name_real)) 
						union all
						(select nama, plid, 'Luar RS' from perujuk_luar where is_del<>'t' order by lower(nama))";
			$list_dok = $base->dbQuery($sql_dr);
		} 
		elseif($rad_asal_dok=='in')
		{
			$list_dok = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid<0 AND is_doctor='t' ORDER BY lower(name_real)");
		} 
		else
		{
			$list_dok = $base->dbQuery("select nama, plid from perujuk_luar where is_del<>'t' order by lower(nama)");
		}
		
		$addSQL ="";
		$disable_doc_id = "";
		if($doc_id!='') 
		{
			if($doc_id<0)
				$addSQL =" AND c.pid=$doc_id";
			else
				$addSQL =" AND d.id_perujuk_luar=$doc_id";
		}
		if($rad_asal_dok=='in') {
			$addSQL .="AND  coalesce(a.perujuk_id,0) != 0";
		} elseif ($rad_asal_dok=='out') {
			$addSQL .="AND  coalesce(a.perujuk_id,0) = 0";
			//$disable_doc_id = "disabled='disabled'";
		} else { 
			$addSQL .=""; 
		}
	
		$addSQL2 = '';
		if ($rgrid)
			$addSQL2 = "AND z.rgrid = ".$rgrid;

		$sqlg = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
		$rsg = $base->dbQuery($sqlg);	
		//print $tgl_key3 . '--' . $tgl_key;
		$tpl->assign(array(
			// 'VMOD'		=> '?mod=lap_dokter_rujukan',
      'VMOD'    => $this->get_var('mod'),
			'D' 		=>  $dp->get_combo_option_date($d),
			'M' 		=>  $dp->get_combo_option_month_long($m),
			'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
			'D2'		=>  $dp->get_combo_option_date($d2),
			'M2'		=>  $dp->get_combo_option_month_long($m2),
			'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
			's/d'		=> 's/d',
			'CB_VDOK'   => $list_dok->getMenu3('doc_id',$doc_id,true,false,1,"id='doc_id' $disable_doc_id"),
			'CB_KAT'   	=> $rsg->getMenu3('rgrid', $rgrid, true, false, 0, "id='rgrid'"),
		));

		
		$sql = "SELECT (CASE WHEN coalesce(a.perujuk_id,0) = 0 THEN 
							(CASE WHEN (d.referrer_name != null OR d.referrer_name!='')THEN 
								d.referrer_name 
							ELSE 
								'Tanpa Dokter Pengirim' 
							END) 
						 ELSE 
							c.name_real 
						 END)  as nama_dok, 
						b.amount, CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien, a.romid,z.is_payment
						, TO_CHAR(a.tgl_order, 'DD Month YYYY') as tgl_order
						, format_rm(d.pid) as no_rm
						, (CASE WHEN d.is_inpatient = 't' THEN
							 	(SELECT v.class_name ||' - '|| v.room_location FROM vhotel_bed v WHERE v.hbid = d.current_bed_nr)
							 ELSE (SELECT xx.name_formal FROM department xx WHERE xx.did = d.current_dept_nr) END) as ruang
						, get_name(d.doctor_id) as dpjp
						, (CASE WHEN d.ifirm_id <> 0 THEN (SELECT z.ifirm_name FROM insurance_firm z WHERE z.ifirm_id = d.ifirm_id) ELSE 'Pribadi' END) as instansi
						, (CASE WHEN trim(d.referrer_dr) = 'Dari Luar' THEN d.referrer_name ELSE '-' END) as rs_dokter_pengirim
				FROM radiologi_order_mst a
				JOIN (SELECT x.romid, SUM(
						COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
					  FROM radiologi_order x, bill_patient_row y, radiologi_setup z
					  WHERE y.bphid=5 and x.roid=y.bill_id and z.rsid=x.rsid $addSQL2
					  GROUP BY x.romid) b ON a.romid=b.romid
				INNER JOIN person c ON c.pid=coalesce(a.perujuk_id,0)
				JOIN regpatient d ON(d.regpid=a.regpid)
				LEFT JOIN person e ON(d.pid=e.pid)
				LEFT JOIN payment_doc_lab_rad z ON (a.romid = z.romid)
				WHERE date(a.tgl_order) BETWEEN DATE('$tgl_key') AND DATE('$tgl_key2') $addSQL
				ORDER BY a.tgl_order DESC";
		
		//echo '<pre>'.$sql.'</pre>';
		//$sql="SELECT A.doctor_id,A.regpid FROM lab_order_chem A INNER JOIN regpatient B ON
		//A.regpid=B.regpid WHERE A.doctor_id IS NOT NULL 
		//ORDER BY A.regpid";
		//$rs=$base->dbquery($sql);
		//$count_row= $rs->RecordCount(); // '?mod=report_rl',{VMOD}
		$p  = new TeraNavbar($base);
		//$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
		if ($is_excel == 1) 
		{
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		if ($rs->EOF)
		{
			$tpl->assign(array(
			'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'  => '',
			));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			$total=0;
			$tot_komisi=0;
			$persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_rad'");
			while(!$rs->EOF)
			{			
				$nama=$rs->fields['nama_dok'];
				//$nama=$rs->fields['name_real'];
				$sql_param="SELECT c.jenis_periksa, d.rad_group_name FROM radiologi_order b,radiologi_setup c, radiologi_group d WHERE b.rsid=c.rsid AND d.rgrid=c.rgrid AND b.romid={$rs->fields['romid']}";

				if ($rgrid) $sql_param .= " AND c.rgrid = $rgrid ";

				$rs_param=$base->dbQuery($sql_param);
				
				$param=$param2="";
				while(!$rs_param->EOF)
				{
					if($param=='')
					{
						$param .= '- '.$rs_param->fields['jenis_periksa'];
						$param2 .= '- '.$rs_param->fields['rad_group_name'];
					}
					else
					{
						$param .= "<br />- ".$rs_param->fields['jenis_periksa'];
						$param2 .= "<br />- ".$rs_param->fields['rad_group_name'];
					}
					$rs_param->moveNext();
				}
				
				if($rs->fields['is_payment']=='t')
				{
					$status = '<font color="green">Paid</font>';
				}
				else
				{
					$status = '<font color="red">Not Pay</font>';
				}
				
				$jml=$rs->fields['jml'];
				$jml_rp=$rs->fields['jml_rp'];
				$jml_rp2=number_format($jml_rp,2,',','.');	// by icep		
				$tpl->assignDynamic('row',array(
					'VNO'			=> $no,
					'VNAMA_DOKTER'	=> $nama,
					'VJUMLAH'		=> $jml,
					'VJUMLAH_RP'    => ($is_excel == 1?$rs->fields['amount']:number_format($rs->fields['amount'],2,',','.')),
					'VNO_ORDER'     => $this->get_admit_key($rs->fields['romid']),
					'vtretament'	=> $param,
					'vkategori'		=> $param2,
					'VPASIEN'       => $rs->fields['nama_pasien'],
					'VSTATUS'		=> $status,
					'VKOMISI'       => ($is_excel == 1?$rs->fields['amount']*$persen_komisi_pengirim:number_format($rs->fields['amount']*$persen_komisi_pengirim,2,',','.')),

					'VTGL_TRX'       => $rs->fields['tgl_order'],
					'VNO_RM'       => $rs->fields['no_rm'],
					'VRUANG'       => $rs->fields['ruang'],
					'VDPJP'       => $rs->fields['dpjp'],
					'VINSTANSI'       => $rs->fields['instansi'],
					'VRS_DOKTER_PENGIRIM'       => $rs->fields['rs_dokter_pengirim'],
				));
				$tpl->parseConcatDynamic('row');
				$total+=$rs->fields['amount'];
				$tot_komisi = $tot_komisi + ($rs->fields['amount']*$persen_komisi_pengirim);
				$no++;
				$rs->MoveNext();
			}	
		}
		
		$mod = $this->get_var('mod');
		if($mod == 'lap_dokter_rujukan2') $this->Q['mod'] = 'lap_dokter_rujukan2_nh';

    $mod_excel = 'radiologi_no_header';
    if ($mod == 'lap_dokter_rujukan2') $mod_excel = 'lap_dokter_rujukan2_nh';

    if ($mod == 'report_radiologi') $mod_excel = 'report_radiologi';

		$save_to_excel = '<input type="button" class="btn btn-default" value = "Simpan ke Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$mod_excel.'&cmd='.$this->get_var('cmd').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&dolist=yes&is_excel=1&rgrid='.$this->get_Var('rgrid').'&doc_id='.$this->get_Var('doc_id').'&rad_asal_dok='.$this->get_Var('rad_asal_dok').'&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
			'mod'			=> $mod,
			'EXCEL'			=> $save_to_excel,
			'Laporan_Dokter_Rujukan' => $base->getlang('LAPORAN DOKTER PENGIRIM'),
			'Perioda_Tanggal' => $base->getlang('Perioda Tanggal'),
			'Lihat'			=> $base->getlang('Lihat'),
			'Sampai'		=> $base->getlang('Sampai'),
			'NO'			=> $base->getlang('NO'),
			'NAMA_DOKTER'	=> $base->getlang('NAMA DOKTER'),
			'JUMLAH'		=> $base->getlang('JUMLAH ORDER'),
			'JUMLAH_RP'		=> $base->getlang('JUMLAH RUPIAH'), //edit Icep 22 Juli 2011
			'Jumlah Pasien'	=> $base->getlang('Jumlah Pasien'),
			'ALL'			=> $base->getlang('Semua'),
			'IN'			=> $base->getlang('Dari Dalam RS'),
			'OUT'			=> $base->getlang('Dari Luar RS'),
			'VTOTAL_ORDER'  => ($is_excel == 1?$total:number_format($total,2,',','.')),
			'VTOTAL_KOMISI' => ($is_excel == 1?$tot_komisi:number_format($tot_komisi,2,',','.')),
			'CHECK_RAD_ASAL_DOK_ALL'	=> ($rad_asal_dok=='all') ? "checked='checked'" : "" ,
			'CHECK_RAD_ASAL_DOK_IN'		=> ($rad_asal_dok=='in') ? "checked='checked'" : "" ,
			'CHECK_RAD_ASAL_DOK_OUT'	=> ($rad_asal_dok=='out') ? "checked='checked'" : "" ,
		));
		
		//edit Icep 22 Juli 2011
		$add_link='?';
		  foreach($this->P as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  foreach($this->Q as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  /*$save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$add_link.'&is_excel=1\');">
							 ';*/
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
		//end edit Icep 22 Juli 2011	
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_print_radiologi_peritem ($base)
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		// $tpl = $base->_get_tpl('lap_radiologi_peritem.html');
		$tpl = $base->_get_tpl('lap_radiologi_peritem_new.html');

		$dp = New DateParse;
		$roid = $this->get_var('roid');
		$this->info_rs($base, $tpl);
		$this->_infors($base, $tpl);

		$sql = "SELECT
					(CASE WHEN d.is_inpatient = 't' THEN
						'RI'
					WHEN d.pid = 0 THEN
						'PASIEN LUAR'
					WHEN d.current_dept_nr = 18 THEN
						'IGD'
					WHEN d.current_dept_nr = 27 THEN
						'MCU'
					ELSE
						'RJ'
					END) AS jenis_kunjungan, d.is_inpatient, d.current_dept_nr, d.no_reg, d.pid,
					(CASE WHEN d.is_inpatient = 't' THEN
						COALESCE(f.class_name, '') || ' - ' || COALESCE(f.room_prefix, '') || ' ' || COALESCE(f.room_nr, '') || ' - ' || COALESCE(f.bed_prefix, '')
					ELSE
						get_department_name(d.current_dept_nr)
					END) AS poliklinik,
					(CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien,
					(CASE WHEN d.pid = 0 THEN
						(CASE WHEN d.sex_bebas = 'm' THEN 'L' ELSE 'P' END)
					ELSE
						(CASE WHEN e.sex = 'm' THEN 'L' ELSE 'P' END)
					END) AS jk,
					(CASE WHEN d.pid = 0 THEN
						DATE_PART('year', AGE(d.lahir_bebas))
					ELSE
						DATE_PART('year', AGE(e.date_birth))
					END) AS umur,
					(CASE WHEN COALESCE(b.perujuk_id, 0) = 0 THEN
						(CASE WHEN COALESCE(d.referrer_name, '') != '' THEN
							d.referrer_name
						ELSE
							'Tanpa Dokter Pengirim'
						END)
					ELSE
						get_doctor_name(b.perujuk_id)
					END) AS dr_pengirim,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir,
					a.roid, c.jenis_periksa, a.tgl_order, a.diagnosa, a.tgl_selesai,
					(CASE WHEN b.tester_id != 0 THEN get_doctor_name(b.tester_id) ELSE '' END) AS dr_periksa
				FROM radiologi_order a
				INNER JOIN radiologi_order_mst b ON b.romid = a.romid
				INNER JOIN radiologi_setup c ON c.rsid = a.rsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN person e ON e.pid = d.pid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				WHERE a.roid = ".$roid;
		$rs = $base->dbQuery($sql);

		$diagnose = str_replace('\"', '"', $rs->fields['diagnosa']);

		$tpl->assign(array(
			'DISP_OTC'		=> $rs->fields['pid'] == 0 ? 'none' : '',
			'VTIPE'			=> $rs->fields['jenis_kunjungan'],
			'VNORM'			=> $this->get_medical_record_id($rs->fields['pid']),
			'POLI'			=> $rs->fields['is_inpatient'] == 't' ? $base->getLang('Kelas') : $base->getLang('Poliklinik'),
			'VPOLI'			=> $rs->fields['poliklinik'],
			'VNOREG' 		=> $rs->fields['no_reg'],
			'VNAMA'			=> $rs->fields['nama_pasien'],
			'VJK' 			=> $rs->fields['jk'],
			'VUMUR'			=> $rs->fields['umur'].' Tahun',
			'VDRPERUJUK'	=> $rs->fields['dr_perujuk'],
			'VTGL_LHR'		=> $dp->dbtstamp2stringina($rs->fields['tgl_lahir']),
			'VNO_FOTO'		=> $this->get_admit_key($rs->fields['roid']),
			'VPARAM'		=> $rs->fields['jenis_periksa'],
			'VTGL_PERIKSA'	=> $dp->dbtstamp2stringina($rs->fields['tgl_order']),
			'VNOTES' 		=> $rs->fields['diagnosa'] == '' ? '<div style="clear: both; height: 450px;"></div>' : nl2br("<font size=\"90px;\">".$diagnose."</font>"),
			'VTGL_SELESAI' 	=> $dp->dbtstamp2string($rs->fields['tgl_selesai']),
			'VDRPERUJUK' 	=> $rs->fields['dr_pengirim'],
			'VDOCTOR_RAD'	=> $rs->fields['dr_periksa'],
		));

		$this->tpl = $tpl;
	}

	function sub_setup_kategori($base) /*{{{*/
	{
		$tpl = $base->_get_tpl("list_kategori_radiologi.html");
		$tpl->defineDynamicBlock('row');
		
		$kategori = trim($this->get_var('kategori'));
		$is_aktif = $this->get_var('is_aktif');
		
		$rs_aktif = $base->dbQuery("SELECT * FROM (
														select 'Aktif' as val, 't' as id union
														select 'Non Aktif' as val, 'f' as id
												  )aa"
												);
		$cb_aktif = $rs_aktif->getMenu2('is_aktif',$is_aktif,true,false,0," id='is_aktif' ");
		
		$addSql = '';
		$addSql .= ($kategori != '' ) ? " AND rad_group_name ILIKE '%$kategori%' " : "";
		$addSql .= ($is_aktif != '' ) ? " AND is_aktif='$is_aktif' " : "";
		
		$sql = "SELECT * FROM radiologi_group WHERE 1=1 $addSql ORDER BY no_urut ASC , rad_group_name ASC";
		
		$p = new TeraNavbar($base);   
		$max_row = 25;
		$max_page = 20;
		$rs = $rss = $p->Execute($sql,$max_row,$max_page);
		
		$l = "";
		$links = $p->getlinks("all", "on");
		$tot_page = 0;
		for ($y = 0; $y < count($links); $y++)
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		  $tot_page++;
		}		
		
		if ($rs->EOF) {
			$tpl->assign('PREVNEXT','');
			$tpl->assign('row',"<tr><td colspan='3' >tidak ada data.</td></tr>");
		} else {
			$tpl->assign('PREVNEXT',$l);
		
			$no = $this->get_var('row')*$max_row + 1;
			while(!$rs->EOF) {
				$tpl->assignDynamic('row',array(
					'VNO'				=> $no++,
					'VKATEGORI'	=> $rs->fields['rad_group_name'],
					'VNO_URUT'	=> $rs->fields['no_urut'],
					'VAKTIF'			=> ($rs->fields['is_aktif'] == 't' ) ? 'Non Aktifkan' : 'Aktifkan',
					'RGRID'				=> $rs->fields['rgrid'],
					'IS_AKTIF'			=> $rs->fields['is_aktif'],
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		}		
		
		$tpl->assign(array(
			'TITLE'			=> 'Setup Kategori Radiologi',
			'KATEGORI'	=> $kategori,
			'CB_AKTIF'	=> $cb_aktif,
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add_edit_kategori($base) /*{{{*/
	{
		$tpl = $base->_get_tpl("form_add_edit_kategori.html");
		
		$act = $this->get_var('act');
		$rgrid = $this->get_var('rgrid');
		
		if ($act=='2' && $rgrid!='') {
			$rs = $base->dbQuery("SELECT * FROM radiologi_group WHERE rgrid=$rgrid");
			$kategori = $rs->fields['rad_group_name'];
			$no_urut = $rs->fields['no_urut'];
		}
    else //new
    {
      $rs = $base->dbquery("SELECT * FROM radiologi_group WHERE 1=2");
    }


      //custom COA
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
    $coaout = $coa->getMenu2("coaid",$rs->fields['coaid'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coain = $coa->getMenu2("coaid_inpatient",$rs->fields['coaid_inpatient'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coajpin = $coa->getMenu2("coaid_cost_jp_in",$rs->fields['coaid_cost_jp_in'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coajpout = $coa->getMenu2("coaid_cost_jp_out",$rs->fields['coaid_cost_jp_out'],true,false,0,'class="textbox"');

    $coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '2%' AND allow_post=TRUE
                ORDER BY coacode");
    $coaprov = $coa_prov->getMenu2("coaid_provision",$rs->fields['coaid_provision'],true,false,0,'class="textbox"');
    // bahp
    $coa->movefirst();
    $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$rs->fields['coaid_sales_bahp_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
    $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$rs->fields['coaid_sales_bahp_out'],true,false,0,'class="textbox"');

    // other
    $coa->movefirst();
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$rs->fields['coaid_cost_other_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$rs->fields['coaid_cost_other_out'],true,false,0,'class="textbox"');

    // doctor
    $coa->movefirst();
        $coadoctorin = $coa->getMenu2("coaid_doctor_in",$rs->fields['coaid_doctor_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coadoctorout = $coa->getMenu2("coaid_doctor_out",$rs->fields['coaid_doctor_out'],true,false,0,'class="textbox"');


    $coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
    $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$rs->fields['coaid_cost_inpatient'],true,false,0,'class="textbox"');
    $coa_cinp->moveFirst();
    $coacost = $coa_cinp->getMenu2("coaid_cost",$rs->fields['coaid_cost'],true,false,0,'class="textbox"');
 

   $show_coa = '';
   if ((intval($rs->fields['coaid']) != 0) || (intval($rs->fields['coaid_inpatient']) != 0))
   {
     $show_coa = 'yes';
   }

   $tpl->assign(array(
          'SHOW_COA'  => $show_coa,
          'COAIDIN' =>  $base->getLang('COA INCOME INPATIENT'),
          'COAIDOUT'  =>  $base->getLang('COA INCOME OUTPATIENT'),
          'COAPROV' =>  $base->getLang('COA PROVISION'),
          'COACOSTOUT'  =>  $base->getLang('COA COST OUTPATIENT'),
          'COACOSTINP'  =>  $base->getLang('COA COST INPATIENT'),

          'COAJPIN'   =>  $base->getLang('COA JP INPATIENT'),
          'COAJPOUT'    =>  $base->getLang('COA JP OUTPATIENT'),
          'COABAHPIN'   =>  $base->getLang('COA BAHP INPATIENT'),
          'COABAHPOUT'  =>  $base->getLang('COA BAHP OUTPATIENT'),
          'COAOTHERIN'  =>  $base->getLang('COA OTHER INPATIENT'),
          'COAOTHEROUT' =>  $base->getLang('COA OTHER OUTPATIENT'),
          'COADOCTORIN'  =>  $base->getLang('COA DOCTOR INPATIENT'),
          'COADOCTOROUT' =>  $base->getLang('COA DOCTOR OUTPATIENT'),

          'VCOAIDIN'  =>  $coain,
          'VCOAIDOUT' =>  $coaout,
          'VCOAPROV'  =>  $coaprov,
          'VCOACOST'  =>  $coacost,
          'VCOACOSTINP' =>  $coacostinp,

          'VCOAJPIN'    =>  $coajpin,
          'VCOAJPOUT'   =>  $coajpout,
          'VCOABAHPIN'  =>  $coabahpin,
          'VCOABAHPOUT' =>  $coabahpout,
          'VCOAOTHERIN' =>  $coaotherin,
          'VCOAOTHEROUT'  =>  $coaotherout,
          'VCOADOCTORIN' =>  $coadoctorin,
          'VCOADOCTOROUT'=>  $coadoctorout,
  ));


   
		
		$tpl->assign(array(
			'TITLE'			=> (($act=='1') ? 'Tambah' : 'Edit' ) . ' Kategori Radiologi',
			'rgrid'				=> $rgrid,
			'act'				=> $act,
			'kategori'		=> $kategori,
			'no_urut'		=> $no_urut,
			'SID'				=> MYSID,
		));


		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_add_edit_kategori($base) /*{{{*/
	{
		$base->db->beginTrans();
		 //$base->db->debug = true;
		$base->kcfg['soft_error'] = true;
	
		$act = $this->get_var('act');
		$rgrid = intval($this->get_var('rgrid'));
		$kategori = $this->get_var('kategori');
		$no_urut = $this->get_var('no_urut');
		$is_aktif = $this->get_var('is_aktif');

    $rec = array(
      'rad_group_name' => $kategori,
      'no_urut' => $no_urut,
    );

    if ($this->get_var('show_coa')!='yes')
    {
      //custom coa, biar cepet
      foreach ($this->P as $k=>$v)
      {
        if (substr($k,0,5) == 'coaid')
        {
          $rec[$k] = null;
        }
      }
    }
    else
    {
      //custom coa, biar cepet
      foreach ($this->P as $k=>$v)
      {
        if (substr($k,0,5) == 'coaid')
        {
          $rec[$k] = $v;
        }
      }
    }

		
		if ($act=='1') {
			//$ok = $base->dbQuery("INSERT INTO radiologi_group (rad_group_name, no_urut) VALUES ('$kategori','$no_urut') ");
      $sql = "SELECT * FROM radiologi_group WHERE 1=2";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSql($rs, $rec);
      $ok = $base->dbquery($sql);
		} else if ($act=='2' && $rgrid!=0) {
			//$ok = $base->dbQuery("UPDATE radiologi_group SET rad_group_name='$kategori', no_urut= '$no_urut' WHERE rgrid=$rgrid ");
      $sql = "SELECT * FROM radiologi_group WHERE rgrid=$rgrid";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getUpdateSql($rs, $rec);
      if ($sql != '')
        $ok = $base->dbquery($sql);
      else
        $ok = true;
		} else if ($act=='3' && $rgrid!=0) {
			$ok = $base->dbQuery("UPDATE radiologi_group SET is_aktif='$is_aktif' WHERE rgrid=$rgrid ");
		}  
		
		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('DEBUG');
		}
		
		if ($ok) {
			$base->db->commitTrans();
			$ket_act = 'sukses.';
		} else {
			$emsg = $base->db->errormsg();
			$base->db->rollbackTrans();
			$ket_act = "gagal.";
		}
		
		if ($act=='3') {
			die("<script type='text/javascript'>alert('proses $ket_act ');window.location.replace('?mod=radiologi2&cmd=setup_kategori&from=radiologi&".MYSID."');</script>");
		} else {
			die("<script type='text/javascript'>alert('proses $ket_act ');window.opener.location.replace('?mod=radiologi2&cmd=setup_kategori&from=radiologi&".MYSID."');window.close();</script>");
		}
		
	} /*}}}*/
	
	function sub_report_delete_param ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_delete_param_radiologi.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_delete_param_radiologi.xls');
            $tpl = $base->_get_tpl('report_delete_param_radiologi_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_delete_param_radiologi_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $rgrid = $this->get_var('rgrid');
		$ifirm_id = $this->get_var('ifirm_id');
		$hcid = $this->get_var('hcid');
		$ftid = @intval($this->get_var('ftid'));

		$addSQL = " AND date(a.delete_time) BETWEEN date('$tgl1') AND date('$tgl2')";
		if ($rgrid)
			$addSQL .= " AND d.rgrid = ".$rgrid;

		if ($ifirm_id)
			$addSQL .= " AND b.ifirm_id = ".$ifirm_id;

		if ($hcid)
			$addSQL .= " AND g.hcid = ".$hcid;

		if ($ftid) {
			if ($ftid == -1) {
				$addSQL .=" AND b.ifirm_id IS NULL ";
			} else {
				$addSQL .=" AND i.ftid = {$ftid} ";
			}
		}

		$sql = "SELECT b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien, get_department_name(b.current_dept_nr) AS department, b.no_reg,
				    (CASE WHEN b.current_bed_nr IS NULL THEN
				    	'-'
				    ELSE
				    	g.class_name || ' / ' || g.room_prefix || ' ' || g.room_nr
				    END) AS class_room,
				    (CASE WHEN b.ifirm_id IS NULL THEN
				    	'UMUM'
				    ELSE
				    	f.ifirm_name
				    END) AS penjamin, a.romid, e.rad_group_name, d.jenis_periksa, get_name(a.delete_id::INTEGER) AS user_delete, a.delete_time
						, COALESCE(h.description, a.delete_desc) AS delete_desc
						, COALESCE(i.type_name, 'Pribadi') AS cara_bayar
						, (j.cost_dr + j.cost_jp + j.cost_other + j.sales_rs + j.sales_bahp) AS harga
				FROM radiologi_order_for_backup a
				INNER JOIN regpatient b ON (b.regpid = a.regpid)
				INNER JOIN person c ON (c.pid = b.pid)
				INNER JOIN radiologi_setup d ON (d.rsid = a.rsid)
				INNER JOIN radiologi_group e ON (e.rgrid = d.rgrid)
				LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
				LEFT JOIN vhotel_allbed g ON (b.current_bed_nr = g.hcid)
				LEFT JOIN auth_history h ON h.autgid = 5
					AND COALESCE(a.delete_desc, '') = ''
					AND a.delete_id = h.create_id
					AND a.delete_time BETWEEN h.create_time AND h.create_time + INTERVAL '10 seconds'
				LEFT JOIN firm_type i ON (f.ftid = i.ftid)
				LEFT JOIN radiologi_tarif j ON get_effective_hcid(g.hcid, b.regpid) = j.hcid
					AND j.periode_id = 1 AND COALESCE(f.fgid, 1) = j.fgid AND a.rsid = j.rsid
				WHERE 1 = 1 $addSQL
				ORDER BY a.romid DESC, DATE(a.delete_time), e.rad_group_name, d.jenis_periksa";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="12" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'VNO_RM'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'	=> $rs->fields['nama_pasien'],
				'VDEPT'			=> $rs->fields['department'],
				'VNO_REG'		=> $rs->fields['no_reg'],
				'VCLASS_ROOM'	=> $rs->fields['class_room'],
				'VFIRM'			=> $rs->fields['penjamin'],
				'VNO_ORDER'		=> $this->get_admit_key($rs->fields['romid']),
				'VKATE'			=> $rs->fields['rad_group_name'],
				'VPARAM'		=> $rs->fields['jenis_periksa'],
				'VUSER'			=> $rs->fields['user_delete'],
				'VUSER_TIME'	=> $dp->dbtstamp2stringina($rs->fields['delete_time']).' '.date('H:i:s', strtotime($rs->fields['delete_time'])),
				'VDESC'			=> $rs->fields['delete_desc'],
				'VCARA_BAYAR' => $rs->fields['cara_bayar'],
				'VHARGA' => $this->format_money($base, $rs->fields['harga']),
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$sqlk = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY rad_group_name";
		$rsk  = $base->dbquery($sqlk);

        $sqlp = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
        $rsp = $base->dbQuery($sqlp);

        $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_aktif, 'f') IS TRUE AND hcid <> 0 ORDER BY hcid";
        $rsc = $base->dbQuery($sqlc);

				$rs_ft = $base->dbquery("SELECT 'Pribadi', -1 UNION ALL
					SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
				$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'     	=> $base->getLang('Laporan Hapus Pemeriksaan Radiologi'),
            'PERIODE'     	=> $base->getLang('Periode Hapus'),
            'VTGL1'     	=> $tgl1,
            'VTG1'     		=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     	=> $tgl2,
            'VTG2'     		=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'KATE'     		=> $base->getLang('Kategori'),
            'CBKATE'		=> $rsk->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"'),
            'VKATEH'		=> ($rgrid == '') ? 'ALL' : $base->dbGetone("SELECT rad_group_name FROM radiologi_group WHERE rgrid = ".$rgrid),
            'FIRM'     		=> $base->getLang('Penjamin'),
            'CBFIRM'		=> $rsp->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'VFIRMH'		=> ($ifirm_id == '') ? 'ALL' : $base->dbGetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$ifirm_id),
            'CLASS'     	=> $base->getLang('Kelas'),
			'CBCLASS'		=> $rsc->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
			'VCLASS'		=> ($hcid == '') ? 'ALL' : $base->dbGetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid),
            'NO_RM'     	=> $base->getLang('No. RM'),
            'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
            'DEPT'     		=> $base->getLang('Department'),
            'NO_REG'     	=> $base->getLang('No. Registrasi'),
            'CLASS_ROOM'	=> $base->getLang('Kelas / Ruangan'),
            'NO_ORDER'		=> $base->getLang('No. Order / No. Foto'),
            'PARAM'     	=> $base->getLang('Jenis Pemeriksaan'),
            'USER'     		=> $base->getLang('User Delete'),
            'VIEW'     		=> $base->getLang('View'),
            'SID'       	=> MYSID,

						'CB_FT' => $cb_ft,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_10_pemeriksaan_terbanyak ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_10_pemeriksaan_terbanyak.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_10_pemeriksaan_terbanyak.xls');
            $tpl = $base->_get_tpl('report_10_pemeriksaan_terbanyak_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_10_pemeriksaan_terbanyak_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $rgrid = $this->get_var('rgrid');
        $is_inp = $this->get_var('is_inp');
        $ifirm_id = $this->get_var('ifirm_id');

        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

        $addSQL = "";

        if ($rgrid)
    		$addSQL .= " AND c.rgrid = ".$rgrid;

    	if ($is_inp)
    		$addSQL .= " AND d.is_inpatient = '$is_inp'";

    	if ($ifirm_id == 1)
    		$addSQL .= " AND COALESCE(d.ifirm_id, 0) = 0";
    	elseif ($ifirm_id == 2)
    		$addSQL .= " AND d.ifirm_id = ".$ifirm_bpjs;
    	elseif ($ifirm_id == 3)
    		$addSQL .= " AND COALESCE(d.ifirm_id, 0) != 0 AND d.ifirm_id != ".$ifirm_bpjs;

        $sql = "SELECT e.rad_group_name, c.jenis_periksa, COUNT(a.roid) AS jml
				FROM radiologi_order a
				INNER JOIN radiologi_order_mst b ON b.romid = a.romid
				INNER JOIN radiologi_setup c ON c.rsid = a.rsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN radiologi_group e ON e.rgrid = c.rgrid
				WHERE DATE(b.tgl_order) BETWEEN '$tgl1' AND '$tgl2' $addSQL
				GROUP BY e.rad_group_name, c.jenis_periksa
				ORDER BY jml DESC, c.jenis_periksa LIMIT 10";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'		=> $no++,
				'VKATE'		=> $rs->fields['rad_group_name'],
				'VPARAM'	=> $rs->fields['jenis_periksa'],
				'VJML'		=> $rs->fields['jml'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$sqlk = "SELECT rad_group_name, rgrid FROM radiologi_group WHERE is_aktif = 't' ORDER BY rad_group_name";
		$rsk  = $base->dbQuery($sqlk);

        $sqlt = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
        		SELECT 'Rawat Jalan' AS name, 'f' AS id
        		ORDER BY id";
        $rst = $base->dbQuery($sqlt);

        $sqlf = "SELECT 'UMUM' AS nama, 1 AS kode UNION
                SELECT 'JKN / BPJS' AS nama, 2 AS kode UNION
                SELECT 'Penjamin Dan Perusahaan' AS nama, 3 AS kode
                ORDER BY kode";
  		$rsf = $base->dbQuery($sqlf);

  		$jenis_registrasi['f'] = 'Rawat Jalan';
  		$jenis_registrasi['t'] = 'Rawat Inap';

  		$firm_name[1] = 'UMUM';
  		$firm_name[2] = 'JKN / BPJS';
  		$firm_name[3] = 'Penjamin Dan Perusahaan';

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'		=> $base->getLang('Laporan 10 Pemeriksaan Terbanyak'),
            'PERIODE'	=> $base->getLang('Periode'),
            'VTGL1'		=> $tgl1,
            'VTG1'     	=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'     	=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'KATE'     	=> $base->getLang('Kategori'),
            'CBKATE'	=> $rsk->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"'),
            'VKATE_H'	=> $rgrid ? $base->dbGetone("SELECT rad_group_name FROM radiologi_group WHERE rgrid = ".$rgrid) : 'ALL',
            'TYPE'     	=> $base->getLang('Type Registrasi'),
            'CBTYPE'	=> $rst->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"'),
            'VTYPE'		=> $is_inp ? $jenis_registrasi[$is_inp] : 'ALL',
            'FIRM'     	=> $base->getLang('Penjamin'),
            'CBFIRM'	=> $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'VFIRM'		=> $ifirm_id ? $firm_name[$ifirm_id] : 'ALL',
            'VIEW'     	=> $base->getLang('View'),
            'PARAM'		=> $base->getLang('Pemeriksaan'),
            'JML'     	=> $base->getLang('Jumlah'),
            'SID'       => MYSID,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_rekap_pemeriksaan ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('rekap_pemeriksaan.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=rekap_pemeriksaan.xls');
            $tpl = $base->_get_tpl('rekap_pemeriksaan_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('rekap_pemeriksaan_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('tgl');
        $jenis_laporan = $this->get_var('jenis_laporan');
        $rmonth = $this->get_var('rmonth', date('m'));
        $ryear = $this->get_var('ryear', date('Y'));
        $rgrid = $this->get_var('rgrid');
        $did = $this->get_var('did');
        $room_id = $this->get_var('room_id');
        $hcid = $this->get_var('hcid');
        $ifirm_id = $this->get_var('ifirm_id');
        $rujukan = $this->get_var('rujukan', 0);

        $colspan = $day = @intval(date('t', strtotime("01-".$rmonth."-".$ryear)));  
        for ($i = 1; $i <= $day; $i++) { 
            $tpl->assignDynamic('tgl', array(
                'VTGL'  => $i,
            ));

            $tpl->parseConcatDynamic('tgl');
        }

        $addSQL = "";
        if ($rgrid)
			$addSQL .= " AND c.rgrid = ".$rgrid;

		if ($did)
			$addSQL .= " AND d.current_dept_nr = ".$did;

		if ($room_id) {
			$addSQL = "AND f.room_prefix = '$room_id'";
			$addHCID = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$room_id')";
		}

		if ($hcid)
			$addSQL .= " AND f.hcid = ".$hcid;

        if ($ifirm_id != '') {
			if ($ifirm_id == -1) {
				$firm_name = 'UMUM';
				$addSQL .= " AND COALESCE(d.ifirm_id, 0) = 0";
			} else {
				$firm_name = $base->dbGetone("SELECT ifirm_name, ifirm_id FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
				$addSQL .= " AND d.ifirm_id = ".$ifirm_id;
			}
		} else
			$firm_name = 'ALL';

		if ($rujukan == 0)
			$rujukan_name = 'Semua';
		elseif ($rujukan == 1) {
			$rujukan_name = 'Dari Dalam RS';
			$addSQL .= " AND COALESCE(b.perujuk_id, 0) != 0";
		} elseif ($rujukan == 2) {
			$addSQL .= " AND COALESCE(b.perujuk_id, 0) = 0";
			$rujukan_name = 'Dari Luar RS';
		}

		$sql = "SELECT get_department_name(d.current_dept_nr) AS dept,
					(CASE WHEN d.is_inpatient = 't' THEN f.room_prefix ELSE 'RAWAT JALAN' END) AS ruangan,
				    (CASE WHEN d.is_inpatient = 't' THEN f.class_name ELSE 'RAWAT JALAN' END) AS kelas,
				    (CASE WHEN d.ifirm_id IS NULL THEN 'UMUM' ELSE g.ifirm_name END) AS penjamin,
				    e.rad_group_name, c.jenis_periksa, DATE_PART('DAY', b.tgl_order) AS tgl, COUNT(a.roid) AS jml,
				    (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE h.name_real END) AS nama_pasien,
				    DATE(b.tgl_order) AS order_date, d.no_reg
				FROM radiologi_order a
				INNER JOIN radiologi_order_mst b ON b.romid = a.romid
				INNER JOIN radiologi_setup c ON c.rsid = a.rsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN radiologi_group e ON e.rgrid = c.rgrid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				LEFT JOIN insurance_firm g ON d.ifirm_id = g.ifirm_id
				INNER JOIN person h ON h.pid = d.pid
				WHERE DATE_PART('MONTH', b.tgl_order) = $rmonth AND DATE_PART('YEAR', b.tgl_order) = $ryear
					$addSQL
				GROUP BY dept, ruangan, kelas, penjamin, e.rad_group_name, c.jenis_periksa, tgl, nama_pasien,
					order_date, d.no_reg
				ORDER BY e.rad_group_name, c.jenis_periksa";
		$rs = $base->dbQuery($sql);

	//	echo "<pre>".$sql."</pre>";
		$per_pasien = "";
		while (!$rs->EOF) {
			$data_pasien = $rs->fields['no_reg'].$rs->fields['order_date'].$rs->fields['jenis_periksa'];

			// Per Kunjungan
			if ($per_pasien != $data_pasien)
				$record['kunjungan'][$rs->fields['jenis_periksa']][$rs->fields['tgl']] += $rs->fields['jml'];

			//Per Item
			$record['item'][$rs->fields['jenis_periksa']][$rs->fields['tgl']] += $rs->fields['jml'];

			$per_pasien = $data_pasien;

			$rs->MoveNext();
		}

        $tpl->defineDynamicBlock('row');
        $colspan2 = $colspan + 3;
        $total_param = 0;
        $total_param_per_day = array();
        $total_per_day = "";
		if (is_array($record)) {
			$no = 1;
			if ($jenis_laporan == 'item')
				$data = $record['item'];
			elseif ($jenis_laporan == 'kunjungan')
				$data = $record['kunjungan'];

			foreach ($data as $param => $data) {
				$jmlbln = "";
				$jumlah_param = 0;

				for ($i = 1; $i <= $day; $i++) {
					$jumlah = $data[$i] ? $data[$i] : 0;
					$jmlbln .= '<td align="center">'.$jumlah.'</td>';
					$jumlah_param += $jumlah;

					$total_param_per_day[$i] += $jumlah;
				}

				$tpl->assignDynamic('row', array(
					'VNO'		=> $no++,
					'VPARAM'	=> $param,
					'TR_JML'	=> $jmlbln,
					'VJML'		=> $jumlah_param,
				));

				$total_param += $jumlah_param;

				$tpl->parseConcatDynamic('row');
			}
		} else
			$tpl->assign('row', '<tr><td align="center" colspan="'.$colspan2.'">Data Tidak Ditemukan</td></tr>');

        $sqlk = "SELECT rad_group_name, rgrid FROM radiologi_group WHERE is_aktif = 't' ORDER BY rad_group_name";
		$rsk  = $base->dbQuery($sqlk);

		$sqld = "SELECT name_formal, did FROM department WHERE is_dept_list IN ('2', '3') AND is_del = 'f' AND is_inactive = 'f' ORDER BY name_formal";
		$rsd  = $base->dbQuery($sqld);

		$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsr  = $base->dbQuery($sqlr);

		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_aktif, 'f') IS TRUE $addHCID AND hcid <> 0 ORDER BY hcid";
		$rsc = $base->dbQuery($sqlc);

		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
				SELECT ifirm_name, ifirm_id FROM insurance_firm
				ORDER BY ifirm_name";
		$rsf = $base->dbquery($sqlf);

		$monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");

		for ($i = 1; $i <= $day; $i++) {
			$tot_param = $total_param_per_day[$i] ? $total_param_per_day[$i] : 0;
			$total_per_day .= '<td align="center"><b>'.$tot_param.'</b></td>';
		}

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'			=> $base->getLang('Rekap Pemeriksaan Per ').$jenis_laporan,
            'VJENIS_LAP'	=> $jenis_laporan,
            'PERIODE'   	=> $base->getLang('Periode'),
            'CBBLN'     	=> '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
            'VBLN'     		=> $monthnamelong[@intval($rmonth)],
            'CBTHN'     	=> '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
            'VYEAR'     	=> $ryear,
            'KAT'     		=> $base->getLang('Kategori'),
            'CBKAT'			=> $rsk->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"'),
            'VKAT'			=> $rgrid ? $base->dbGetone("SELECT rad_group_name FROM radiologi_group WHERE rgrid = ".$rgrid) : 'Semua',
            'DEPT'     		=> $base->getLang('Department'),
            'CBDEPT'		=> $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
            'VDEPT'			=> $did ? $base->dbGetone("SELECT name_formal FROM department WHERE did = ".$did) : 'Semua',
            'ROOM'     		=> $base->getLang('Ruangan'),
            'CBROOM'		=> $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id" onchange="changeClass();"'),
            'VROOM'			=> $room_id ? $base->dbGetone("SELECT room_prefix FROM hotel_room WHERE room_prefix = '$room_id'") : 'Semua',
            'CLASS'     	=> $base->getLang('Kelas'),
            'CBCLASS'		=> $rsc->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
            'VCLASS'		=> $hcid ? $base->dbGetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid) : 'Semua',
            'FIRM'     		=> $base->getLang('Penjamin'),
            'CBFIRM'		=> $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'VFIRM'			=> $firm_name,
            'RUJUK'     	=> $base->getLang('Rujukan'),
            'ALL'			=> $base->getlang('Semua'),
			'CHECK_RUJUK1'	=> $rujukan == 0 ? 'checked="checked"' : '',
			'IN'			=> $base->getlang('Dari Dalam RS'),
			'CHECK_RUJUK2'	=> $rujukan == 1 ? 'checked="checked"' : '',
			'OUT'			=> $base->getlang('Dari Luar RS'),
			'CHECK_RUJUK3'	=> $rujukan == 2 ? 'checked="checked"' : '',
            'VRUJUK'		=> $rujukan_name,
            'PARAM'     	=> $base->getLang('Pemeriksaan'),
            'JML'     		=> $base->getLang('Jumlah'),
            'TGL'     		=> $base->getLang('Tanggal'),
            'VCOLS'     	=> $colspan,
            'TOT'     		=> $base->getLang('TOTAL'),
            'VTOT'     		=> $total_param,
            'TOT_PER_DAY'	=> $total_per_day,
            'SID'       	=> MYSID,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_kunjungan_pasien ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_kunjungan_pasien.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_kunjungan_pasien.xls');
            $tpl = $base->_get_tpl('report_kunjungan_pasien_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_kunjungan_pasien_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('tgl');
        $rmonth = $this->get_var('rmonth', date('m'));
        $ryear = $this->get_var('ryear', date('Y'));
        $rgrid = $this->get_var('rgrid');
        $did = $this->get_var('did');
        $room_id = $this->get_var('room_id');
        $hcid = $this->get_var('hcid');
        $ifirm_id = $this->get_var('ifirm_id');
        $rujukan = $this->get_var('rujukan', 0);

        $colspan = $day = @intval(date('t', strtotime("01-".$rmonth."-".$ryear)));  
        for ($i = 1; $i <= $day; $i++) { 
            $tpl->assignDynamic('tgl', array(
                'VTGL'  => $i,
            ));

            $tpl->parseConcatDynamic('tgl');
        }

        $addSQL = "";
        if ($rgrid)
			$addSQL .= " AND c.rgrid = ".$rgrid;

		if ($did)
			$addSQL .= " AND d.current_dept_nr = ".$did;

		if ($room_id) {
			$addSQL = "AND f.room_prefix = '$room_id'";
			$addHCID = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$room_id')";
		}

		if ($hcid)
			$addSQL .= " AND f.hcid = ".$hcid;

        if ($ifirm_id != '') {
			if ($ifirm_id == -1) {
				$firm_name = 'UMUM';
				$addSQL .= " AND COALESCE(d.ifirm_id, 0) = 0";
			} else {
				$firm_name = $base->dbGetone("SELECT ifirm_name, ifirm_id FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
				$addSQL .= " AND d.ifirm_id = ".$ifirm_id;
			}
		} else
			$firm_name = 'ALL';

		if ($rujukan == 0)
			$rujukan_name = 'Semua';
		elseif ($rujukan == 1) {
			$rujukan_name = 'Dari Dalam RS';
			$addSQL .= " AND COALESCE(b.perujuk_id, 0) != 0";
		} elseif ($rujukan == 2) {
			$addSQL .= " AND COALESCE(b.perujuk_id, 0) = 0";
			$rujukan_name = 'Dari Luar RS';
		}

		$sql = "SELECT DATE_PART('DAY', b.tgl_order) AS tgl, COUNT(a.roid) AS jml
				FROM radiologi_order a
				INNER JOIN radiologi_order_mst b ON b.romid = a.romid
				INNER JOIN radiologi_setup c ON c.rsid = a.rsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN radiologi_group e ON e.rgrid = c.rgrid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				LEFT JOIN insurance_firm g ON d.ifirm_id = g.ifirm_id
				INNER JOIN person h ON h.pid = d.pid
				WHERE DATE_PART('MONTH', b.tgl_order) = $rmonth AND DATE_PART('YEAR', b.tgl_order) = $ryear $addSQL
				GROUP BY tgl
				ORDER BY tgl";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF) {
			$record['order'][$rs->fields['tgl']] += $rs->fields['jml'];

			$rs->MoveNext();
		}

        $tpl->defineDynamicBlock('row');
        $colspan2 = $colspan + 1;
        $total_order_per_day = array();
        $total_per_day = "";
		if (is_array($record)) {
			$no = 1;
			foreach ($record as $order => $data) {
				$jmlbln = "";
				$jumlah_order = 0;

				for ($i = 1; $i <= $day; $i++) {
					$jumlah = $data[$i] ? $data[$i] : 0;
					$jmlbln .= '<td align="center">'.$jumlah.'</td>';
					$jumlah_order += $jumlah;

					$total_order_per_day[$i] += $jumlah;
				}

				$tpl->assignDynamic('row', array(
					'TR_JML'	=> $jmlbln,
					'VJML'		=> $jumlah_order,
				));

				$tpl->parseConcatDynamic('row');
			}
		} else
			$tpl->assign('row', '<tr><td align="center" colspan="'.$colspan2.'">Data Tidak Ditemukan</td></tr>');

        $sqlk = "SELECT rad_group_name, rgrid FROM radiologi_group WHERE is_aktif = 't' ORDER BY rad_group_name";
		$rsk  = $base->dbQuery($sqlk);

		$sqld = "SELECT name_formal, did FROM department WHERE is_dept_list IN ('2', '3') AND is_del = 'f' AND is_inactive = 'f' ORDER BY name_formal";
		$rsd  = $base->dbQuery($sqld);

		$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsr  = $base->dbQuery($sqlr);

		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_aktif, 'f') IS TRUE $addHCID AND hcid <> 0 ORDER BY hcid";
		$rsc = $base->dbQuery($sqlc);

		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
				SELECT ifirm_name, ifirm_id FROM insurance_firm
				ORDER BY ifirm_name";
		$rsf = $base->dbquery($sqlf);

		$monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");

		for ($i = 1; $i <= $day; $i++) {
			$tot_param = $total_param_per_day[$i] ? $total_param_per_day[$i] : 0;
			$total_per_day .= '<td align="center"><b>'.$tot_param.'</b></td>';
		}

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'			=> $base->getLang('Laporan Kunjungan Pasien'),
            'PERIODE'   	=> $base->getLang('Periode'),
            'CBBLN'     	=> '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
            'VBLN'     		=> $monthnamelong[@intval($rmonth)],
            'CBTHN'     	=> '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
            'VYEAR'     	=> $ryear,
            'KAT'     		=> $base->getLang('Kategori'),
            'CBKAT'			=> $rsk->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"'),
            'VKAT'			=> $rgrid ? $base->dbGetone("SELECT rad_group_name FROM radiologi_group WHERE rgrid = ".$rgrid) : 'Semua',
            'DEPT'     		=> $base->getLang('Department'),
            'CBDEPT'		=> $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
            'VDEPT'			=> $did ? $base->dbGetone("SELECT name_formal FROM department WHERE did = ".$did) : 'Semua',
            'ROOM'     		=> $base->getLang('Ruangan'),
            'CBROOM'		=> $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id" onchange="changeClass();"'),
            'VROOM'			=> $room_id ? $base->dbGetone("SELECT room_prefix FROM hotel_room WHERE room_prefix = '$room_id'") : 'Semua',
            'CLASS'     	=> $base->getLang('Kelas'),
            'CBCLASS'		=> $rsc->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
            'VCLASS'		=> $hcid ? $base->dbGetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid) : 'Semua',
            'FIRM'     		=> $base->getLang('Penjamin'),
            'CBFIRM'		=> $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'VFIRM'			=> $firm_name,
            'RUJUK'     	=> $base->getLang('Rujukan'),
            'ALL'			=> $base->getlang('Semua'),
			'CHECK_RUJUK1'	=> $rujukan == 0 ? 'checked="checked"' : '',
			'IN'			=> $base->getlang('Dari Dalam RS'),
			'CHECK_RUJUK2'	=> $rujukan == 1 ? 'checked="checked"' : '',
			'OUT'			=> $base->getlang('Dari Luar RS'),
			'CHECK_RUJUK3'	=> $rujukan == 2 ? 'checked="checked"' : '',
            'VRUJUK'		=> $rujukan_name,
            'JML'     		=> $base->getLang('Jumlah'),
            'TGL'     		=> $base->getLang('Tanggal'),
            'VCOLS'     	=> $colspan,
            'VCOLS2'     	=> $colspan2,
            'SID'       	=> MYSID,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_respon_rad_report($base)
	{
//	if ($this->S['userdata']->pid == 1) $base->db->debug=true;	
		if ($this->get_var('excel')=='t') 
		{
			$tpl = $base->_get_tpl("respon_rad_report_excel.html");
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=respon_rad_report.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			
		} else {
			$tpl = $base->_get_tpl("respon_rad_report.html");
		}

		$tipe_penjamin = $this->get_var('tipe_penjamin');
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$sql_tipe = "SELECT 'UMUM' as name, 0 as id UNION ALL SELECT 'BPJS' as name , 1000 as id UNION ALL SELECT 'PENJAMIN' as name, 9999 as id ORDER BY id ASC ";
        $rs_tipe = $base->dbQuery($sql_tipe);
        $cb_tipe =  $rs_tipe->getMenu2('tipe_penjamin',$tipe_penjamin,true,false,0, 'id="tipe_penjamin" class="textbox"');

		$tpl->assign(array(
			'MOD'		=> $this->get_var('mod'),
			'CMD'		=> $this->get_var('cmd'),
			'tgl1'		=> $tgl1,
			'tgl2'		=> $tgl2,
			'No'		=> $base->getLang('No'),
			'No. RM'		=> $base->getLang('No. RM'),
			'Nama Pasien'		=> $base->getLang('Nama Pasien'),
			'No. Registrasi'		=> $base->getLang('No. Registrasi'),
			'No. Order'			=> $base->getLang('No. Order'),
			'Departemen'		=> $base->getLang('Departemen'),
			'Pemeriksaan'		=> $base->getLang('Pemeriksaan'),
			'Waktu Konfirmasi'		=> $base->getLang('Konfirmasi Billing'), # myTask : response time
			'Waktu Kedatangan'		=> $base->getLang('Waktu Kedatangan'), # myTask : response time
			'Waktu Selesai'		=> $base->getLang('Waktu Selesai'),
			'Selisih Waktu'		=> $base->getLang('Selisih Waktu'),
			'(Selesai-Konfirmasi)'		=> $base->getLang('(Selesai-Konfirmasi)'),
			'(Selesai-Kedatangan)'		=> $base->getLang('(Selesai-Kedatangan)'), # myTask : response time
			'CB_PENJAMIN' => $cb_tipe,
		));

		$addsql = "";

	  if($tipe_penjamin != ''){
      if($tipe_penjamin == 0 || $tipe_penjamin == 1000){
        $addsql .= " AND COALESCE(b.ifirm_id,0)= ".$tipe_penjamin." ";
      }else{
        $addsql .= " AND COALESCE(b.ifirm_id,0) NOT IN (1000,0) ";
      }
    }


		$sql = "SELECT b.reg_date,a.regpid,a.romid,(CASE WHEN a.is_valid = 't' THEN a.confirmation_time ELSE NULL END) as confirmation_time, (CASE WHEN a.status = 't' THEN a.tgl_selesai ELSE NULL END) as finish_date , a.tgl_order as create_time, a.tgl_konfirm -- myTask : response time
		, (CASE WHEN COALESCE(b.ifirm_id,0) = 1000 THEN 'BPJS' WHEN COALESCE(b.ifirm_id,0) = 0 THEN 'UMUM' ELSE 'PENJAMIN' END) as penjamin

        , c.ifirm_name
	, (CASE WHEN e.pdf_location_final IS NOT NULL OR e.pdf_location_original IS NOT NULL THEN e.latest_upload_time ELSE NULL END) AS esign_time
	, a.waktu_selesai_pacs AS waktu_selesai_pacs
		,get_name(a.tester_id) AS nama_dokter,
        TO_CHAR(
            (
                EXTRACT(EPOCH FROM (a.tgl_selesai - a.tgl_konfirm)) || ' second'
            )::interval,
            'HH24:MI:SS'
        ) AS selisih_kedatangan,
        TO_CHAR(
            (
                EXTRACT(
                    EPOCH FROM (
                        a.tgl_selesai -
                        (CASE WHEN a.is_valid = 't' THEN a.confirmation_time ELSE NULL END)
                    )
                ) || ' second'
            )::interval,
            'HH24:MI:SS'
        ) AS selisih,
        (CASE 
                WHEN a.status = 't' THEN
                    TO_CHAR(
                        (
                            EXTRACT(
                                EPOCH FROM (
                                    e.latest_upload_time - a.tgl_konfirm
                                )
                            ) || ' second'
                        )::interval,
                        'HH24:MI:SS'
                    )
                ELSE NULL 
            END
        ) AS selisih_esign_kedatangan,
        (
            CASE 
                WHEN a.is_valid = 't' THEN
                    TO_CHAR(
                        (
                            EXTRACT(
                                EPOCH FROM (
                                    e.latest_upload_time - a.confirmation_time
                                )
                            ) || ' second'
                        )::interval,
                        'HH24:MI:SS'
                    )
                ELSE NULL 
            END
        ) AS selisih_esign_order
        , a.waktu_selesai_pacs AS waktu_selesai_pacs
          , TO_CHAR(
              (
                  EXTRACT(
                      EPOCH FROM (
                          a.waktu_selesai_pacs - a.tgl_konfirm
                      )
                  ) || ' second'
              )::interval,
              'HH24:MI:SS'
        ) AS selisih_pacs_selesai

		FROM radiologi_order_mst a
		LEFT JOIN regpatient b ON (a.regpid = b.regpid)
		LEFT JOIN insurance_firm c ON (c.ifirm_id = b.ifirm_id)
		LEFT JOIN esign_document e ON (a.romid = e.reff_id AND e.source = 'radiologi')
		WHERE 1=1 AND DATE(b.reg_date) BETWEEN date('".$tgl1."') AND date('".$tgl2."') AND a.source IS NULL $addsql
		GROUP BY b.reg_date,a.regpid,a.romid,a.confirmation_time,a.tgl_selesai, a.tgl_konfirm -- myTask : response time
		, b.ifirm_id, c.ifirm_name, e.pdf_location_final, e.latest_upload_time, e.pdf_location_original
		ORDER BY romid DESC
		";
		//echo "<pre>$sql</pre>";
		$p = new TeraNavbar($base,'row');
        $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('excel')=='t')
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

        if ($rs->EOF) {
        	$tpl->assign('row','');
        }
		
		$no = 1 + ($base->kcfg['maxnum']*$this->get_var('row',0));

		$sql_p = "SELECT a.*, b.jenis_periksa FROM radiologi_order a
					LEFT JOIN radiologi_setup b ON (a.rsid = b.rsid)";
		$rs_p = $base->dbQuery($sql_p);
		while (!$rs_p->EOF) {
			$pemeriksaan[$rs_p->fields['romid']] .= "  ".$rs_p->fields['jenis_periksa']."<br>";
			$rs_p->movenext();
		}

		while (!$rs->EOF) {
			/* 
			if($rs->fields['confirmation_time'] != '' && $rs->fields['finish_date'] != ''){
				if($rs->fields['finish_date'] > $rs->fields['confirmation_time'])
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['finish_date']))-date('H',strtotime($rs->fields['confirmation_time']))), (date('i',strtotime($rs->fields['finish_date']))-date('i',strtotime($rs->fields['confirmation_time']))), (date('s',strtotime($rs->fields['finish_date']))-date('s',strtotime($rs->fields['confirmation_time']))), (date('m',strtotime($rs->fields['finish_date']))-date('m',strtotime($rs->fields['confirmation_time']))), (date('d',strtotime($rs->fields['finish_date']))-date('d',strtotime($rs->fields['confirmation_time']))), (date('Y',strtotime($rs->fields['finish_date']))-date('Y',strtotime($rs->fields['confirmation_time']))) );
				else
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['confirmation_time']))-date('H',strtotime($rs->fields['finish_date']))), (date('i',strtotime($rs->fields['confirmation_time']))-date('i',strtotime($rs->fields['finish_date']))), (date('s',strtotime($rs->fields['confirmation_time']))-date('s',strtotime($rs->fields['finish_date']))), (date('m',strtotime($rs->fields['confirmation_time']))-date('m',strtotime($rs->fields['finish_date']))), (date('d',strtotime($rs->fields['confirmation_time']))-date('d',strtotime($rs->fields['finish_date']))), (date('Y',strtotime($rs->fields['confirmation_time']))-date('Y',strtotime($rs->fields['finish_date']))) );
				//echo $mk_selisih." - ".mktime(1,0,0,0,0,0)."<br>";
				$selisih = date('H:i:s', $mk_selisih);
			}else $selisih = " - ";

			# myTask : response time
			if($rs->fields['tgl_konfirm'] != '' && $rs->fields['finish_date'] != ''){
				if($rs->fields['finish_date'] > $rs->fields['tgl_konfirm'])
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['finish_date']))-date('H',strtotime($rs->fields['tgl_konfirm']))), (date('i',strtotime($rs->fields['finish_date']))-date('i',strtotime($rs->fields['tgl_konfirm']))), (date('s',strtotime($rs->fields['finish_date']))-date('s',strtotime($rs->fields['tgl_konfirm']))), (date('m',strtotime($rs->fields['finish_date']))-date('m',strtotime($rs->fields['tgl_konfirm']))), (date('d',strtotime($rs->fields['finish_date']))-date('d',strtotime($rs->fields['tgl_konfirm']))), (date('Y',strtotime($rs->fields['finish_date']))-date('Y',strtotime($rs->fields['tgl_konfirm']))) );
				else
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['tgl_konfirm']))-date('H',strtotime($rs->fields['finish_date']))), (date('i',strtotime($rs->fields['tgl_konfirm']))-date('i',strtotime($rs->fields['finish_date']))), (date('s',strtotime($rs->fields['tgl_konfirm']))-date('s',strtotime($rs->fields['finish_date']))), (date('m',strtotime($rs->fields['tgl_konfirm']))-date('m',strtotime($rs->fields['finish_date']))), (date('d',strtotime($rs->fields['tgl_konfirm']))-date('d',strtotime($rs->fields['finish_date']))), (date('Y',strtotime($rs->fields['tgl_konfirm']))-date('Y',strtotime($rs->fields['finish_date']))) );
				$selisih_kedatangan = date('H:i:s', $mk_selisih);
			}else $selisih_kedatangan = " - ";
			*/

			// ambil pid pasien
			/*$mrn = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields['regpid']." ");
			$no_order = $this->get_admit_key($rs->fields['romid']);
			$id_cabang = "4";

			// ambil waktu selesai PACS langsung dari fungsi API
			$waktu_selesai_pacs = $this->getWaktuSelesai($mrn, $no_order, $id_cabang);

			// hitung selisih dengan kedatangan pasien (tgl_konfirm)
			$selisih_pacs_kedatangan = "-";
			if (!empty($waktu_selesai_pacs) && !empty($rs->fields['tgl_konfirm'])) {
				$dt_start = new DateTime($rs->fields['tgl_konfirm']); // kedatangan
				$dt_end   = new DateTime($waktu_selesai_pacs);        // selesai PACS
				$interval = $dt_start->diff($dt_end);
				$selisih_pacs_kedatangan = $interval->format('%h jam %i menit %s detik');
			}*/

			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VNORM'		=> $this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ")),
				'VNAMAPASIEN'		=> $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')) == 0 ? $base->dbGetOne("SELECT nama_bebas FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ") : $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ")." "),
				'VNOREG'		=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$rs->fields['regpid']." "),
				'VDEPT'		=> $base->dbGetOne("SELECT name_formal FROM department WHERE did = (SELECT current_dept_nr FROM regpatient WHERE regpid = ".$rs->fields['regpid'].") "),
				'VPEMERIKSAAN'		=> $pemeriksaan[$rs->fields['romid']],
				'VWAKTUKONF'		=> $rs->fields['confirmation_time'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['confirmation_time'])),
				'VWAKTUEND'		=> $rs->fields['finish_date'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['finish_date'])),
				'VWAKTU_PESAN'		=> $rs->fields['create_time'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['create_time'])),
				'VREGDATE'		=> $rs->fields['reg_date'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['reg_date'])),
				// 'VSELWAKTU'		=> $selisih,
				'VSELWAKTU'	=> $rs->fields['selisih'] ?: '-',
				'VWAKTUKONF_KEDATANGAN'		=> $rs->fields['tgl_konfirm'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['tgl_konfirm'])), # myTask : response time
				// 'VSELWAKTU_KEDATANGAN'		=> $selisih_kedatangan, # myTask : response time
				'VSELWAKTU_KEDATANGAN' => $rs->fields['selisih_kedatangan'] ?: '-',
				'VTIPE_PENJAMIN' => $rs->fields['penjamin'],
				'VPENJAMIN' => $rs->fields['ifirm_name'],
				'VESIGN_TIME' => $rs->fields['esign_time'] ? date('d-m-Y H:i:s', strtotime($rs->fields['esign_time'])) : ' - ',
				'VSELISIH_ESIGN_KEDATANGAN' => $rs->fields['selisih_esign_kedatangan'] ?$rs->fields['selisih_esign_kedatangan'] : '-',
				'VSELISIH_ESIGN_ORDER' => $rs->fields['selisih_esign_order'] ?$rs->fields['selisih_esign_order'] : '-',
				'VWAKTU_SELESAI_PACS' =>  $rs->fields['waktu_selesai_pacs']? date('d-m-Y H:i:s', strtotime($rs->fields['waktu_selesai_pacs'])) : ' - ',
				'VSELISIH_PACS_KEDATANGAN' => $rs->fields['selisih_pacs_selesai'] ?: '-',
				'VNAMA_DOKTER' => $rs->fields['nama_dokter'],
				'VNO_ORDER'	=> $this->get_admit_key($rs->fields['romid']),
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rs->movenext();
		}

		$this->tpl = $tpl;
	}

  function sub_report_pemeriksaan_rad_new($base)
        {
                $tpl = $base->_get_tpl('report_pemeriksaan_rad_new.html');

                $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        $type_report = $this->get_var('type_report','daily');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_pemeriksaan_rad_new.xls');
            $tpl = $base->_get_tpl('report_pemeriksaan_rad_new_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_pemeriksaan_rad_new_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('tgl');
        $rmonth = $this->get_var('rmonth', date('m'));
        $ryear = $this->get_var('ryear', date('Y'));
        $rgrid = $this->get_var('rgrid');
        $did = $this->get_var('did');
        $room_id = $this->get_var('room_id');
        $hcid = $this->get_var('hcid');
        $ifirm_id = $this->get_var('ifirm_id');
        $rujukan = $this->get_var('rujukan', 0);

        $colspan = $day = @intval(date('t', strtotime("01-".$rmonth."-".$ryear)));

        $vth = '';
        if($type_report == 'daily'){
                for ($i=1; $i <= $day; $i++) {
                        $vth .= '<th>'.$i.'</th>';
                }
        }elseif($type_report == 'weekly'){
                for($x=1;$x<=5;$x++){
                                if($day < 29 && $x == 5) continue;
                                $vth .= '<th>Week - '.$x.'</th>';
                        }
        }else{
                for($x=1;$x<=12;$x++){
                                $vth .= '<th>'.date('M',strtotime('01-'.$x.'-'.$ryear)).' - '.$ryear.'</th>';
                        }
        }

        $addSQL = "";
        if ($rgrid)
                        $addSQL .= " AND d.rgrid = ".$rgrid;


                $sql = "SELECT
                        COUNT(a.roid) as jml
                        , SUM(CASE WHEN c.current_dept_nr NOT IN (18,5,16,27) THEN 1 ELSE 0 END) as jml_poli
                        , SUM(CASE WHEN c.current_dept_nr IN (5) THEN 1 ELSE 0 END) as jml_inap
                        , SUM(CASE WHEN c.current_dept_nr IN (18) THEN 1 ELSE 0 END) as jml_igd
                        , SUM(CASE WHEN c.current_dept_nr IN (16) THEN 1 ELSE 0 END) as jml_langsung
                        , SUM(CASE WHEN c.current_dept_nr IN (27) THEN 1 ELSE 0 END) as jml_mcu

                        , SUM(CASE WHEN c.ifirm_id IS NULL OR c.ifirm_id = 0 THEN 1 ELSE 0 END) as jml_reguler
                        , SUM(CASE WHEN c.ifirm_id::TEXT IN (SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs') THEN 1 ELSE 0 END) as jml_bpjs
                        , SUM(CASE WHEN c.ifirm_id IS NOT NULL AND c.ifirm_id > 0 AND c.ifirm_id::TEXT NOT IN (SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs') THEN 1 ELSE 0 END) as jml_inhealth

                        , DATE_PART('day',a.tgl_order) as hr
                        , DATE_PART('month',a.tgl_order) as bln
                        , DATE_PART('year',a.tgl_order) as thn
                        , d.rgrid
                        FROM radiologi_order a
                        INNER JOIN radiologi_order_mst b ON (a.romid = b.romid)
                        INNER JOIN regpatient c ON (b.regpid = c.regpid)
                        INNER JOIN radiologi_setup d ON (a.rsid = d.rsid)
                        WHERE DATE_PART('year',a.tgl_order) = {$ryear}
                        {$addSQL}
                        GROUP BY DATE_PART('day',a.tgl_order)
                        , DATE_PART('month',a.tgl_order)
                        , DATE_PART('year',a.tgl_order)
                        , d.rgrid
                        ORDER BY DATE_PART('year',a.tgl_order) , DATE_PART('month',a.tgl_order) , DATE_PART('day',a.tgl_order)";
                $rs = $base->dbQuery($sql);
                // echo "<pre>$sql</pre>";
                while (!$rs->EOF) {
                        $record_pemeriksaan['jml'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml'];
                        $record_pemeriksaan['jml_poli'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_poli'];
                        $record_pemeriksaan['jml_inap'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_inap'];
                        $record_pemeriksaan['jml_igd'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_igd'];
                        $record_pemeriksaan['jml_langsung'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_langsung'];
                        $record_pemeriksaan['jml_mcu'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_mcu'];

                        $record_pemeriksaan['jml_reguler'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_reguler'];
                        $record_pemeriksaan['jml_bpjs'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_bpjs'];
                        $record_pemeriksaan['jml_inhealth'][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml_inhealth'];

                        $record_param[$rs->fields['rgrid']][$rs->fields['thn']][$rs->fields['bln']][$rs->fields['hr']] += $rs->fields['jml'];

                        $rs->MoveNext();
                }

                // echo $this->myprint_r($record_param);

        $tpl->defineDynamicBlock('row');
        $td_poli = $td_igd = $td_inap = $td_langsung = $td_mcu = $td_reguler = $td_bpjs = $td_inhealth = $td_total_per_tglna1 = $td_total_per_tglna2 = $td_of_patient = '';
        $ytd_poli = $td_poli_total = $ytd_igd = $td_igd_total = $ytd_inap = $td_inap_total = $ytd_langsung = $td_langsung_total = $ytd_mcu = $td_mcu_total = $ytd_reguler = $td_reguler_total = $ytd_bpjs = $td_bpjs_total = $ytd_inhealth = $td_inhealth_total = $ytd_total_per_tglna1 = $td_total_per_tglna1_total = $ytd_total_per_tglna2 = $td_total_per_tglna2_total = $ytd_of_patient = $td_of_patient_total = 0;

                for ($bulan=1; $bulan <= $rmonth ; $bulan++) {
                        for ($hari=1; $hari <= 31 ; $hari++) {
                                $ytd_poli += $record_pemeriksaan['jml_poli'][$ryear][$bulan][$hari];
                                $ytd_igd += $record_pemeriksaan['jml_igd'][$ryear][$bulan][$hari];
                                $ytd_inap += $record_pemeriksaan['jml_inap'][$ryear][$bulan][$hari];
                                $ytd_langsung += $record_pemeriksaan['jml_langsung'][$ryear][$bulan][$hari];
                                $ytd_mcu += $record_pemeriksaan['jml_mcu'][$ryear][$bulan][$hari];

                                $ytd_reguler += $record_pemeriksaan['jml_reguler'][$ryear][$bulan][$hari];
                                $ytd_bpjs += $record_pemeriksaan['jml_bpjs'][$ryear][$bulan][$hari];
                                $ytd_inhealth += $record_pemeriksaan['jml_inhealth'][$ryear][$bulan][$hari];

                                $ytd_total_per_tglna1 += ($record_pemeriksaan['jml_poli'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_igd'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_inap'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_langsung'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_mcu'][$ryear][$bulan][$hari]);
                                $ytd_total_per_tglna2 += ($record_pemeriksaan['jml_reguler'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_bpjs'][$ryear][$bulan][$hari] + $record_pemeriksaan['jml_inhealth'][$ryear][$bulan][$hari]);

                                $ytd_of_patient += $record_pemeriksaan['jml'][$ryear][$bulan][$hari];
                        }
                }

                if($type_report == 'daily'){
                        for ($i=1; $i <= $day; $i++) {
                                $td_kosong .= '<td></td>';

                                $td_poli .= '<td>'.@intval($record_pemeriksaan['jml_poli'][$ryear][$rmonth][$i]).'</td>';
                                $td_poli_total += @intval($record_pemeriksaan['jml_poli'][$ryear][$rmonth][$i]);

                                $td_igd .= '<td>'.@intval($record_pemeriksaan['jml_igd'][$ryear][$rmonth][$i]).'</td>';
                                $td_igd_total += @intval($record_pemeriksaan['jml_igd'][$ryear][$rmonth][$i]);

                                $td_inap .= '<td>'.@intval($record_pemeriksaan['jml_inap'][$ryear][$rmonth][$i]).'</td>';
                                $td_inap_total += @intval($record_pemeriksaan['jml_inap'][$ryear][$rmonth][$i]);

                                $td_langsung .= '<td>'.@intval($record_pemeriksaan['jml_langsung'][$ryear][$rmonth][$i]).'</td>';
                                $td_langsung_total += @intval($record_pemeriksaan['jml_langsung'][$ryear][$rmonth][$i]);

                                $td_mcu .= '<td>'.@intval($record_pemeriksaan['jml_mcu'][$ryear][$rmonth][$i]).'</td>';
                                $td_mcu_total += @intval($record_pemeriksaan['jml_mcu'][$ryear][$rmonth][$i]);

                                $td_reguler .= '<td>'.@intval($record_pemeriksaan['jml_reguler'][$ryear][$rmonth][$i]).'</td>';
                                $td_reguler_total += @intval($record_pemeriksaan['jml_reguler'][$ryear][$rmonth][$i]);

                                $td_bpjs .= '<td>'.@intval($record_pemeriksaan['jml_bpjs'][$ryear][$rmonth][$i]).'</td>';
                                $td_bpjs_total += @intval($record_pemeriksaan['jml_bpjs'][$ryear][$rmonth][$i]);

                                $td_inhealth .= '<td>'.@intval($record_pemeriksaan['jml_inhealth'][$ryear][$rmonth][$i]).'</td>';
                                $td_inhealth_total += @intval($record_pemeriksaan['jml_inhealth'][$ryear][$rmonth][$i]);

                                $td_total_per_tglna1 .= '<td><b>'.(@intval($record_pemeriksaan['jml_poli'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_igd'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_inap'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_langsung'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_mcu'][$ryear][$rmonth][$i])).'</b></td>';
                                $td_total_per_tglna1_total += (@intval($record_pemeriksaan['jml_poli'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_igd'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_inap'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_langsung'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_mcu'][$ryear][$rmonth][$i]));

                                $td_total_per_tglna2 .= '<td><b>'.(@intval($record_pemeriksaan['jml_reguler'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_bpjs'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_inhealth'][$ryear][$rmonth][$i])).'</b></td>';
                                $td_total_per_tglna2_total += (@intval($record_pemeriksaan['jml_reguler'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_bpjs'][$ryear][$rmonth][$i])+@intval($record_pemeriksaan['jml_inhealth'][$ryear][$rmonth][$i]));

                                $td_of_patient .= '<td>'.@intval($record_pemeriksaan['jml'][$ryear][$rmonth][$i]).'</td>';
                                $td_of_patient_total += @intval($record_pemeriksaan['jml'][$ryear][$rmonth][$i]);
                        }
                }elseif ($type_report == 'weekly') {
                        for($x=1;$x<=5;$x++){
                                if($day < 29 && $x == 5) continue;

                                $td_kosong .= '<td></td>';

                                for ($i=1; $i <= 31; $i++) {
                                        if($i >= ((7*$x)-6) && $i <= (7*$x)){
                                                $record_week['jml'][$x] += $record_pemeriksaan['jml'][$ryear][$rmonth][$i];
                                                $record_week['jml_poli'][$x] += $record_pemeriksaan['jml_poli'][$ryear][$rmonth][$i];
                                                $record_week['jml_inap'][$x] += $record_pemeriksaan['jml_inap'][$ryear][$rmonth][$i];
                                                $record_week['jml_igd'][$x] += $record_pemeriksaan['jml_igd'][$ryear][$rmonth][$i];
                                                $record_week['jml_langsung'][$x] += $record_pemeriksaan['jml_langsung'][$ryear][$rmonth][$i];
                                                $record_week['jml_mcu'][$x] += $record_pemeriksaan['jml_mcu'][$ryear][$rmonth][$i];
                                                $record_week['jml_reguler'][$x] += $record_pemeriksaan['jml_reguler'][$ryear][$rmonth][$i];
                                                $record_week['jml_bpjs'][$x] += $record_pemeriksaan['jml_bpjs'][$ryear][$rmonth][$i];
                                                $record_week['jml_inhealth'][$x] += $record_pemeriksaan['jml_inhealth'][$ryear][$rmonth][$i];
                                        }
                                }

                                $td_poli .= '<td>'.@intval($record_week['jml_poli'][$x]).'</td>';
                                $td_poli_total += @intval($record_week['jml_poli'][$x]);

                                $td_igd .= '<td>'.@intval($record_week['jml_igd'][$x]).'</td>';
                                $td_igd_total += @intval($record_week['jml_igd'][$x]);

                                $td_inap .= '<td>'.@intval($record_week['jml_inap'][$x]).'</td>';
                                $td_inap_total += @intval($record_week['jml_inap'][$x]);

                                $td_langsung .= '<td>'.@intval($record_week['jml_langsung'][$x]).'</td>';
                                $td_langsung_total += @intval($record_week['jml_langsung'][$x]);

                                $td_mcu .= '<td>'.@intval($record_week['jml_mcu'][$x]).'</td>';
                                $td_mcu_total += @intval($record_week['jml_mcu'][$x]);

                                $td_reguler .= '<td>'.@intval($record_week['jml_reguler'][$x]).'</td>';
                                $td_reguler_total += @intval($record_week['jml_reguler'][$x]);

                                $td_bpjs .= '<td>'.@intval($record_week['jml_bpjs'][$x]).'</td>';
                                $td_bpjs_total += @intval($record_week['jml_bpjs'][$x]);

                                $td_inhealth .= '<td>'.@intval($record_week['jml_inhealth'][$x]).'</td>';
                                $td_inhealth_total += @intval($record_week['jml_inhealth'][$x]);

                                $td_total_per_tglna1 .= '<td><b>'.(@intval($record_week['jml_poli'][$x])+@intval($record_week['jml_igd'][$x])+@intval($record_week['jml_inap'][$x])+@intval($record_week['jml_langsung'][$x])+@intval($record_week['jml_mcu'][$x])).'</b></td>';
                                $td_total_per_tglna1_total += (@intval($record_week['jml_poli'][$x])+@intval($record_week['jml_igd'][$x])+@intval($record_week['jml_inap'][$x])+@intval($record_week['jml_langsung'][$x])+@intval($record_week['jml_mcu'][$x]));

                                $td_total_per_tglna2 .= '<td><b>'.(@intval($record_week['jml_reguler'][$x])+@intval($record_week['jml_bpjs'][$x])+@intval($record_week['jml_inhealth'][$x])).'</b></td>';
                                $td_total_per_tglna2_total += (@intval($record_week['jml_reguler'][$x])+@intval($record_week['jml_bpjs'][$x])+@intval($record_week['jml_inhealth'][$x]));

                                $td_of_patient .= '<td>'.@intval($record_week['jml'][$x]).'</td>';
                                $td_of_patient_total += @intval($record_week['jml'][$x]);
                        }
                }elseif ($type_report == 'monthly') {
                        for($x=1;$x<=12;$x++){
                                $td_kosong .= '<td></td>';


                                for ($hari=1; $hari <= 31 ; $hari++) {
                                        $record_month['jml'][$x] += $record_pemeriksaan['jml'][$ryear][$x][$hari];
                                        $record_month['jml_poli'][$x] += $record_pemeriksaan['jml_poli'][$ryear][$x][$hari];
                                        $record_month['jml_inap'][$x] += $record_pemeriksaan['jml_inap'][$ryear][$x][$hari];
                                        $record_month['jml_igd'][$x] += $record_pemeriksaan['jml_igd'][$ryear][$x][$hari];
                                        $record_month['jml_langsung'][$x] += $record_pemeriksaan['jml_langsung'][$ryear][$x][$hari];
                                        $record_month['jml_mcu'][$x] += $record_pemeriksaan['jml_mcu'][$ryear][$x][$hari];
                                        $record_month['jml_reguler'][$x] += $record_pemeriksaan['jml_reguler'][$ryear][$x][$hari];
                                        $record_month['jml_bpjs'][$x] += $record_pemeriksaan['jml_bpjs'][$ryear][$x][$hari];
                                        $record_month['jml_inhealth'][$x] += $record_pemeriksaan['jml_inhealth'][$ryear][$x][$hari];
                                }


                                $td_poli .= '<td>'.@intval($record_month['jml_poli'][$x]).'</td>';
                                $td_poli_total += @intval($record_month['jml_poli'][$x]);

                                $td_igd .= '<td>'.@intval($record_month['jml_igd'][$x]).'</td>';
                                $td_igd_total += @intval($record_month['jml_igd'][$x]);

                                $td_inap .= '<td>'.@intval($record_month['jml_inap'][$x]).'</td>';
                                $td_inap_total += @intval($record_month['jml_inap'][$x]);

                                $td_langsung .= '<td>'.@intval($record_month['jml_langsung'][$x]).'</td>';
                                $td_langsung_total += @intval($record_month['jml_langsung'][$x]);

                                $td_mcu .= '<td>'.@intval($record_month['jml_mcu'][$x]).'</td>';
                                $td_mcu_total += @intval($record_month['jml_mcu'][$x]);

                                $td_reguler .= '<td>'.@intval($record_month['jml_reguler'][$x]).'</td>';
                                $td_reguler_total += @intval($record_month['jml_reguler'][$x]);

                                $td_bpjs .= '<td>'.@intval($record_month['jml_bpjs'][$x]).'</td>';
                                $td_bpjs_total += @intval($record_month['jml_bpjs'][$x]);

                                $td_inhealth .= '<td>'.@intval($record_month['jml_inhealth'][$x]).'</td>';
                                $td_inhealth_total += @intval($record_month['jml_inhealth'][$x]);

                                $td_total_per_tglna1 .= '<td><b>'.(@intval($record_month['jml_poli'][$x])+@intval($record_month['jml_igd'][$x])+@intval($record_month['jml_inap'][$x])+@intval($record_month['jml_langsung'][$x])+@intval($record_month['jml_mcu'][$x])).'</b></td>';
                                $td_total_per_tglna1_total += (@intval($record_month['jml_poli'][$x])+@intval($record_month['jml_igd'][$x])+@intval($record_month['jml_inap'][$x])+@intval($record_month['jml_langsung'][$x])+@intval($record_month['jml_mcu'][$x]));

                                $td_total_per_tglna2 .= '<td><b>'.(@intval($record_month['jml_reguler'][$x])+@intval($record_month['jml_bpjs'][$x])+@intval($record_month['jml_inhealth'][$x])).'</b></td>';
                                $td_total_per_tglna2_total += (@intval($record_month['jml_reguler'][$x])+@intval($record_month['jml_bpjs'][$x])+@intval($record_month['jml_inhealth'][$x]));

                                $td_of_patient .= '<td>'.@intval($record_month['jml'][$x]).'</td>';
                                $td_of_patient_total += @intval($record_month['jml'][$x]);
                        }
                }

                $td_poli .= '<td>'.@intval($td_poli_total).'</td><td>'.@intval($ytd_poli).'</td>';
                $td_igd .= '<td>'.@intval($td_igd_total).'</td><td>'.@intval($ytd_igd).'</td>';
                $td_inap .= '<td>'.@intval($td_inap_total).'</td><td>'.@intval($ytd_inap).'</td>';
                $td_langsung .= '<td>'.@intval($td_langsung_total).'</td><td>'.@intval($ytd_langsung).'</td>';
                $td_mcu .= '<td>'.@intval($td_mcu_total).'</td><td>'.@intval($ytd_mcu).'</td>';

                $td_reguler .= '<td>'.@intval($td_reguler_total).'</td><td>'.@intval($ytd_reguler).'</td>';
                $td_bpjs .= '<td>'.@intval($td_bpjs_total).'</td><td>'.@intval($ytd_bpjs).'</td>';
                $td_inhealth .= '<td>'.@intval($td_inhealth_total).'</td><td>'.@intval($ytd_inhealth).'</td>';

                $td_total_per_tglna1 .= '<td><b>'.@intval($td_total_per_tglna1_total).'</b></td><td><b>'.@intval($ytd_total_per_tglna1).'</b></td>';
                $td_total_per_tglna2 .= '<td><b>'.@intval($td_total_per_tglna2_total).'</b></td><td><b>'.@intval($ytd_total_per_tglna2).'</b></td>';

                $td_of_patient .= '<td>'.@intval($td_of_patient_total).'</td><td>'.@intval($ytd_of_patient).'</td>';

        $sqlk = "SELECT rad_group_name, rgrid FROM radiologi_group WHERE is_aktif = 't' ORDER BY rad_group_name";
                $rsk  = $base->dbQuery($sqlk);


                $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");


        $this->_infors($base, $tpl);

        $rs_type_report = $base->dbQuery("SELECT 'Daily' as ket, 'daily' as id UNION ALL
                                                                                        SELECT 'Weekly' as ket, 'weekly' as id UNION ALL
                                                                                        SELECT 'Monthly' as ket, 'monthly' as id");
                $cb_type_report = $rs_type_report->getMenu2('type_report', $type_report, true, false, 0, 'class="textbox" id="type_report"');

                $sql = "SELECT a.rad_group_name
                        , a.rgrid
                        FROM radiologi_group a";
                $rs = $base->dbQuery($sql);

                while (!$rs->EOF) {
                        $vtd = '';

                        for ($bulan=1; $bulan <= $rmonth ; $bulan++) {
                                for ($hari=1; $hari <= 31 ; $hari++) {
                                        $ytd_param[$rs->fields['rgrid']] += $record_param[$rs->fields['rgrid']][$ryear][$bulan][$hari];
                                }
                        }

                        if($type_report == 'daily'){
                        for ($i=1; $i <= $day; $i++) {
                                $vtd .= '<td>'.@intval($record_param[$rs->fields['rgrid']][$ryear][$rmonth][$i]).'</td>';
                                $td_total[$rs->fields['rgrid']] += @intval($record_param[$rs->fields['rgrid']][$ryear][$rmonth][$i]);

                                $td_total_per_tglna3[$i] += @intval($record_param[$rs->fields['rgrid']][$ryear][$rmonth][$i]);
                        }
                }elseif($type_report == 'weekly'){
                        for($x=1;$x<=5;$x++){
                                        if($day < 29 && $x == 5) continue;
                                        for ($i=1; $i <= 31; $i++) {
                                                if($i >= ((7*$x)-6) && $i <= (7*$x)){
                                                        $record_week_param[$rs->fields['rgrid']][$x] += $record_param[$rs->fields['rgrid']][$ryear][$rmonth][$i];
                                                }
                                        }
                                        $vtd .= '<td>'.@intval($record_week_param[$rs->fields['rgrid']][$x]).'</td>';
                                $td_total[$rs->fields['rgrid']] += @intval($record_week_param[$rs->fields['rgrid']][$x]);

                                $td_total_per_tglna3[$x] += @intval($record_week_param[$rs->fields['rgrid']][$x]);
                                }
                }else{
                        for($x=1;$x<=12;$x++){
                                        for ($hari=1; $hari <= 31 ; $hari++) {
                                                $record_month_param[$rs->fields['rgrid']][$x] += $record_param[$rs->fields['rgrid']][$ryear][$x][$hari];
                                        }

                                        $vtd .= '<td>'.@intval($record_month_param[$rs->fields['rgrid']][$x]).'</td>';
                                $td_total[$rs->fields['rgrid']] += @intval($record_month_param[$rs->fields['rgrid']][$x]);

                                $td_total_per_tglna3[$x] += @intval($record_month_param[$rs->fields['rgrid']][$x]);
                                }
                }

                $vtd .= '<td>'.@intval($td_total[$rs->fields['rgrid']]).'</td><td>'.@intval($ytd_param[$rs->fields['rgrid']]).'</td>';
                $totot_param += @intval($td_total[$rs->fields['rgrid']]);
                $totot_ytd += @intval($ytd_param[$rs->fields['rgrid']]);

                        $tpl->assignDynamic('row',array(
                                'VRGNAME'                       => $rs->fields['rad_group_name'],
                                'VTD_RG'                        => $vtd,
                                'TDPERTGLNA3'
                        ));
                        $tpl->parseConcatDynamic('row');
                        $rs->moveNext();
                }


                if($type_report == 'daily'){
                for ($i=1; $i <= $day; $i++) {
                        $td_param_end .= '<td><b>'.$td_total_per_tglna3[$i].'</b></td>';
                }
        }elseif($type_report == 'weekly'){
                for($x=1;$x<=5;$x++){
                                if($day < 29 && $x == 5) continue;
                                $td_param_end .= '<td><b>'.$td_total_per_tglna3[$x].'</b></td>';
                        }
        }else{
                for($x=1;$x<=12;$x++){
                                $td_param_end .= '<td><b>'.$td_total_per_tglna3[$x].'</b></td>';
                        }
        }

                $td_param_end .= '<td><b>'.@intval($totot_param).'</b></td><td><b>'.@intval($totot_ytd).'</b></td>';

        $tpl->assign(array(
            'TITLE'                     => $base->getLang('Laporan Pemeriksaan Pasien [NEW]'),
            'PERIODE'           => $base->getLang('Periode'),
            'CBBLN'             => '<select name="rmonth" id="rmonth">'.$dp->get_combo_option_month_long($rmonth)."</select>",
            'VBLN'              => $monthnamelong[@intval($rmonth)],
            'CBTHN'             => '<select name="ryear" id="ryear">'.$dp->get_combo_option_year($ryear, 2016, date('Y')).'</select>',
            'VYEAR'             => $ryear,
            'KAT'               => $base->getLang('Kategori'),
            'CBKAT'                     => $rsk->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"'),
            'RUJUK'             => $base->getLang('Rujukan'),
            'ALL'                       => $base->getlang('Semua'),
                        'CHECK_RUJUK1'  => $rujukan == 0 ? 'checked="checked"' : '',
                        'IN'                    => $base->getlang('Dari Dalam RS'),
                        'CHECK_RUJUK2'  => $rujukan == 1 ? 'checked="checked"' : '',
                        'OUT'                   => $base->getlang('Dari Luar RS'),
                        'CHECK_RUJUK3'  => $rujukan == 2 ? 'checked="checked"' : '',
            'VRUJUK'            => $rujukan_name,
            'JML'               => $base->getLang('Jumlah'),
            'TGL'               => $base->getLang('Tanggal'),
            'VCOLS'             => $colspan,
            'VCOLS2'            => $colspan2,
            'CB_TYPE_REP'       => $cb_type_report,
            'YTD'                       => 'YTD '.$ryear,
            'VTH'                       => $vth,
            'TDPOLI'                    =>      $td_poli,
                        'TDEMER'                        =>      $td_igd,
                        'TDINP'                         =>      $td_inap,
                        'TDLANG'                        =>      $td_langsung,
                        'TDMCU'                 =>      $td_mcu,
                        'TDREGULER'                     =>      $td_reguler,
                        'TDBPJS'                        =>      $td_bpjs,
                        'TDINHEALTH'            =>      $td_inhealth,
                        'TDPERTGLNA1'           =>      $td_total_per_tglna1,
                        'TDPERTGLNA2'           =>      $td_total_per_tglna2,
                        'TDNOOFPATIENT'         =>      $td_of_patient,
                        'VTDKOSONG'                     => $td_kosong,
                        'TDPERTGLNA3'           => $td_param_end,
                        'VTYPE_REP'                     => strtoupper($type_report),
            'SID'               => MYSID,
        ));

                $this->tpl = $tpl;
  }

	function sub_searchRadParam($base) /*{{{*/
    {
			$q   = $this->get_var('q');
    		$sql = "SELECT a.rsid,(b.rad_group_name ||'-'|| a.jenis_periksa) as jenis_periksa
					FROM radiologi_setup a,radiologi_group b
					WHERE a.rgrid=b.rgrid AND is_active='t' AND lower(a.jenis_periksa) LIKE lower('%$q%')
					ORDER BY a.jenis_periksa";
            $rs  = $base->dbQuery($sql);
    		while(!$rs->EOF)
    		{
				echo ($rs->fields['jenis_periksa'].'|'.$rs->fields['rsid']."\n");
    			$rs->moveNext();
    		}

            die();

  }/*}}}*/

	function sub_pinjaman($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
  		$romid  = $this->get_var('romid');
        $tpl = $base->_get_tpl('radiologi_pinjam.html');

        $rs = $base->dbQuery("SELECT * FROM radiologi_order_mst WHERE romid = ".$romid);

        $tpl->assign(array(
  		'REGPID'	=> $regpid,
  		'ROMID'		=> $romid,
  		'pinjam'	=> $rs->fields['pinjam']==''?'':date('d-m-Y',strtotime($rs->fields['pinjam'])),
  		'ambil'	=> $rs->fields['ambil']==''?'':date('d-m-Y',strtotime($rs->fields['ambil'])),
  		'kembali'	=> $rs->fields['kembali']==''?'':date('d-m-Y',strtotime($rs->fields['kembali'])),
  		'nm_kembali'	=> $rs->fields['nm_kembali'],
  		'nm_pinjam'	=> $rs->fields['nm_pinjam'],
  		'nm_ambil'	=> $rs->fields['nm_ambil'],
  		));

        $this->tpl = $tpl;

    }

    function sub_act_pinjaman($base){
    	$regpid = $this->get_var('regpid');
  		$romid  = $this->get_var('romid');
  		$ambil      = $this->get_var('ambil');
	    $pinjam      = $this->get_var('pinjam');
	    $kembali      = $this->get_var('kembali');
	    $nm_ambil      = $this->get_var('nm_ambil');
	    $nm_pinjam      = $this->get_var('nm_pinjam');
	    $nm_kembali      = $this->get_var('nm_kembali');


		$rec['ambil']   = $ambil;
		$rec['pinjam']   = $pinjam;
		$rec['kembali']   = $kembali;
		$rec['nm_kembali']   = $nm_kembali;
		$rec['nm_pinjam']   = $nm_pinjam;
		$rec['nm_ambil']   = $nm_ambil;

		$sql  = "SELECT * from radiologi_order_mst where romid=".$romid."";
		$rs   = $base->dbQuery($sql);
		$sqli = $base->db->getUpdateSql($rs, $rec);
		$ok   = $base->dbQuery($sqli);

		if($ok){
			die("<script language='javascript'>alert('Data Berhasil Disimpan');window.close();window.opener.location.reload();</script>");
		}
		else{
			die("<script language='javascript'>alert('Data Gagal Disimpan');window.history.back(-1);</script>");
		}
    }

    function sub_send_result_to_patient($base){
    	// if($this->S['userdata']->pid == 1) $base->db->debug = true;
    	$regpid = $_POST['regpid'];
    	$romid  = $_POST['romid'];
    	$user   = $this->S['userdata']->pid;
    	$base->db->beginTrans();
    	$q = "UPDATE radiologi_order_mst SET is_sent_to_patient = TRUE,sent_to_patient_user =$user,sent_to_patient_time = 'now()', receiver_name = '{$_POST['receiver_name']}', receiver_type = '{$_POST['receiver_type']}' WHERE regpid = $regpid AND romid=$romid";
    	$ok = $base->dbQUery($q);

    	if(!$ok){
    		$base->db->rollBackTrans();
    		die(json_encode(array('success'=>false, 'msg'=>'Gagal Melakukan Perubahan Status')));
    	}
    	if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }
      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Proses Perubahan Status Kirim Ke Pasien Berhasil')));
    }

	function sub_update_status_esign($base){
	//$base->db->debug = true;
	$stgl_order      = $this->get_var('stanggal_order');	
	$etgl_order      = $this->get_var('etanggal_order');
	$stanggal = $this->get_var('periode', 't');

	if($stanggal == 'x'){
                $ptgl = 'a.tgl_order';
        }else{
                $ptgl = 'a.tgl_selesai';
	}

	$sql = "SELECT a.romid
			FROM radiologi_order_mst a
			LEFT JOIN esign_document ax ON a.romid = ax.reff_id AND ax.source = 'radiologi'
                        LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
                        WHERE a.is_valid='t' AND a.tgl_selesai IS NOT NULL AND a.status = 't'
			AND DATE(".$ptgl.") BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')
			AND ax.edid IS NOT NULL AND ay.signer_status = 0
			GROUP BY a.romid, ax.edid";

	loadClass('modules.e_sign');
        $e_s = new e_sign($base, '_dummy');
    
    	$rs = $base->dbQuery($sql);
	if($rs->EOF){
		die(json_encode([
        		'status' => '0',
        		'msg' => 'Gagal update status E-Sign'
    		]));
	}
	
	while(!$rs->EOF){
                $source = 'radiologi';
                $reff_id = $rs->fields['romid'];
                $from = 'rad_module';
		$es_status = $e_s->sub_apiCheckStatusDocument($base, $source, $reff_id, $from);

		$rs->moveNext();	
	}

	die(json_encode([
              'status' => '1',
              'msg' => 'Berhasil update status E-Sign'
        ]));

    }
	
    //Untuk mendapatkan token dari sentra untuk akses API
    function getSentraToken() {
	    $url = "https://viewer.sentramedikahospitals.com/auth/login";
	    $payload = json_encode([
		    "username" => "teramedik",
		    "password" => "mlr0fidf",
		    "validator" => "sentra-api"
	    ]);

	    $ch = curl_init($url);
	    curl_setopt($ch, CURLOPT_POST, true);
	    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
	    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	    curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json"
	    ]);
	    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

	    $result = curl_exec($ch);
	    if ($result === false) {
		    //       echo "DEBUG: cURL Error (login) -> " . curl_error($ch) . "<br>";
		    return null;
	    }
	    curl_close($ch);

	    $data = json_decode($result, true);

	    //    echo "DEBUG: RAW Login Response -> " . htmlspecialchars($result) . "<br>";

	    if (isset($data['data']['access_token'])) {
		    return $data['data']['access_token'];
	    } else {
		    return null;
	    }
    }


    	function sub_test_getwaktuselesai($base) {
		$mrn = $this->get_var('mrn', '', 'txt');
		$no_order = $this->get_var('no_order', '', 'txt');
		$id_cabang = $this->get_var('id_cabang', '4', 'txt');

		$hasil = $this->getWaktuSelesai($mrn, $no_order, $id_cabang);
				echo "MRN: " . $mrn . "<br>";
		echo "No Order: " . $no_order . "<br>";
		echo "ID Cabang: " . $id_cabang . "<br>";
		echo "Waktu Selesai DICOM: " . $hasil;
		exit;
	}

	function getWaktuSelesai($mrn, $no_order, $id_cabang = "4") {
		$token = $this->getSentraToken();
		if (empty($token)) {
			//echo "DEBUG: Token gagal didapat<br>";
			return null;
		}

		$url = "https://viewer.sentramedikahospitals.com/generateurl/get-date-dicom";

		$payload = json_encode(array(
			"mrn"       => strval($mrn),
			"id_cabang" => strval($id_cabang),
			"no_order"  => strval($no_order)
		));

//		echo "DEBUG: Payload -> " . $payload . "<br>";
//		echo "DEBUG: Token   -> " . $token . "<br>";

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			"Content-Type: application/json",
			"Authorization: Bearer " . $token
		));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$result = curl_exec($ch);
		if ($result === false) {
//			echo "DEBUG: cURL Error -> " . curl_error($ch) . "<br>";
		}
		curl_close($ch);

//		echo "DEBUG: RAW Response -> " . htmlspecialchars($result) . "<br>";

		$data = json_decode($result, true);

		if (!empty($data['data'])) {
			$times = array();
			foreach ($data['data'] as $row) {
				if (isset($row['created_time'])) {
					$times[] = $row['created_time'];
				}
			}
			if (!empty($times)) {
				rsort($times);
				return $times[0]; // ambil yang terbaru
			}
		}

//		echo "DEBUG: Data kosong atau tidak ada created_time<br>";
		return null;
	}

	protected function _build_pacs_actions_html($rowFields, $useDicomRouter, $isOrderConfirmed)
  {
    if ($useDicomRouter) {
      return $this->_build_dicom_router_button_html($rowFields, $isOrderConfirmed);
    }
    return $this->_build_default_pacs_actions_html($rowFields);
  }

  protected function _build_default_pacs_actions_html($rowFields)
  {
    $roid = intval($rowFields['roid']);
    $studyLink = $rowFields['pacs_study_link'];
    $studyLinkEsc = htmlspecialchars($studyLink, ENT_QUOTES);
    $sid = MYSID;
    $refresh = '<a href="" title="PACS : Refresh Status" onClick="window.location.reload(); return false;"><img src="images/refresh.png"></a>';
    $add = '<a href="?mod=pacs_popup&cmd=popup_add_worklist_by_roid&roid='.$roid.'&'.$sid.'" title="PACS : Add Worklist" onClick="if(confirm(\'Apakah anda yakin?\')) { NewWindow(this.href,\'pacs_change_status\',\'500\',\'300\',\'yes\'); } return false;"><img src="images/save.gif"></a>';
    $edit = '<a href="?mod=pacs_popup&cmd=change_status_popup&roid='.$roid.'&'.$sid.'" title="PACS : Edit Status" onClick="NewWindow(this.href,\'pacs_change_status\',\'500\',\'300\',\'yes\');return false;"><img src="images/edit.gif"></a>';
    $view = '<a href="'.$studyLinkEsc.'" title="PACS : View Image" target="_blank"><img src="images/mark5.gif"></a>';
    $remove = '<a href="?mod=pacs_popup&cmd=popup_remove_worklist_by_roid&roid='.$roid.'&'.$sid.'" title="PACS : Remove Worklist" onClick="if(confirm(\'Apakah anda yakin hapus worklist PACS?\')) { NewWindow(this.href,\'pacs_change_status\',\'500\',\'300\',\'yes\'); } return false;"><img src="images/mark1.gif"></a>';
    return $refresh.' '.$add.' '.$edit.' '.$view.' '.$remove;
  }

  protected function _build_dicom_router_button_html($rowFields, $isOrderConfirmed)
  {
    $roid = intval($rowFields['roid']);
    $regpid = intval($rowFields['regpid']);
    $disabledAttr = $isOrderConfirmed ? '' : ' disabled="disabled" ';
    $titleAttr = $isOrderConfirmed ? '' : ' title="Order belum dikonfirmasi." ';
    $lockedAttr = $isOrderConfirmed ? '' : ' data-locked="1" ';
    $button = '<button type="button" class="btn btn-small btn-default btn-dicom-router'.($isOrderConfirmed ? '' : ' disabled').'" data-roid="'.$roid.'" data-regpid="'.$regpid.'"'.$lockedAttr.$disabledAttr.$titleAttr.'>Send Service Request</button>'; 
    return $button;
  }

  function _get_satusehat_radorder_status($base, $regpid)
  {
    // Check if Satusehat integration is enabled
    $resultStatus = $base->dbGetOne("select data from configs_rs where confname = 'status_pengiriman_radiologi'");
    $isSatusehatEnabled = in_array(strtolower((string)$resultStatus), array('t', 'true', '1'), true);
    if (!$isSatusehatEnabled) {
      return '';
    }

    // Check logsatusehat table for the latest sendradorder status
    	$logCheckEncounter = $base->dbQuery("SELECT status_kirim, status_code
    			FROM logsatusehat_manual
    			WHERE regpid = '".$regpid."'
      				AND tipe = 'Create Encounter'
    			ORDER BY created_at DESC
			LIMIT 1");

	$logCheckSR = $base->dbQuery("SELECT status_kirim, status_code
    			FROM logsatusehat_manual
    			WHERE regpid = '".$regpid."'
      				AND tipe = 'Create Radiology Service Request'
    			ORDER BY created_at DESC
    			LIMIT 1");

	if ($logCheckEncounter->EOF || $logCheckSR->EOF) {
    		return '';
	}

	// helper untuk cek sukses
	$isSuccess = function ($status_kirim, $status_code) {
    		return in_array($status_kirim, [true, 't', '1'], true)
        	&& (string)$status_code === '200';
	};

	$successEn = $isSuccess(
    		$logCheckEncounter->fields['status_kirim'],
    		$logCheckEncounter->fields['status_code']
	);

	$successSR = $isSuccess(
 	   $logCheckSR->fields['status_kirim'],
    	   $logCheckSR->fields['status_code']
	);

	if ($successEn && $successSR) {
    		return '<span style="color: green;">✓ Berhasil</span>';
	} 
  }

  function _get_satusehat_retry_button($base, $regpid, $roid)
  {
    // Check if Satusehat integration is enabled
    $resultStatus = $base->dbGetOne("select data from configs_rs where confname = 'status_pengiriman_radiologi'");
    $isSatusehatEnabled = in_array(strtolower((string)$resultStatus), array('t', 'true', '1'), true);
    if (!$isSatusehatEnabled) {
      return '';
    }

	$logCheckEncounter = $base->dbQuery("SELECT status_kirim, status_code
                        FROM logsatusehat_manual
                        WHERE regpid = '".$regpid."'
                                AND tipe = 'Create Encounter'
                        ORDER BY created_at DESC
                        LIMIT 1");

        $logCheckSR = $base->dbQuery("SELECT status_kirim, status_code
                        FROM logsatusehat_manual
                        WHERE regpid = '".$regpid."'
                                AND tipe = 'Create Radiology Service Request'
                        ORDER BY created_at DESC
                        LIMIT 1");

        if ($logCheckEncounter->EOF || $logCheckSR->EOF) {
      // No log entry, show retry button
      		return '<a href="#" onclick="retrySatusehatRadorder('.$regpid.', '.$roid.'); return false;" title="Kirim ulang ke Satusehat" style="margin-left: 5px;"><img src="images/refresh.png" alt="Retry Satusehat"></a>';
    } 

        // helper untuk cek sukses
        $isSuccess = function ($status_kirim, $status_code) {
                return in_array($status_kirim, [true, 't', '1'], true)
                && (string)$status_code === '200';
        };

        $successEn = $isSuccess(
                $logCheckEncounter->fields['status_kirim'],
                $logCheckEncounter->fields['status_code']
        );

        $successSR = $isSuccess(
           $logCheckSR->fields['status_kirim'],
           $logCheckSR->fields['status_code']
	);

        if (!$successEn || !$successSR) {
               return '<a href="#" onclick="retrySatusehatRadorder('.$regpid.', '.$roid.'); return false;" title="Kirim ulang ke Satusehat" style="margin-left: 5px;"><img src="images/refresh.png" alt="Retry Satusehat"></a>'; 
        }
    return '';
  }

	function sub_radiologi_list_order_edit_tindakan($base) {
		$tpl = $base->_get_tpl('radiologi_list_order_edit_tindakan.html');
		$romid = $this->get_var('romid');
		$regpid = @intval($this->get_var('regpid'));

		// Ambil Header Utama
		$sql_header = "SELECT a.romid, a.diag_klinik, a.source, d.name_real, d.pid , a.notes as jenis_periksa, b.kode_rad_loinc, ad.mapid, pt.ptiid
					FROM radiologi_order_mst a
					LEFT JOIN patient_tindakan pt ON a.no_photo = pt.ptid AND a.source = 'tindakan'
					LEFT JOIN poly_tdk_list b ON pt.ptiid = b.ptiid
					LEFT JOIN regpatient c ON a.regpid=c.regpid
					LEFT JOIN person d ON c.pid=d.pid
					LEFT JOIN mst_penunjang_alat_detail ad ON pt.ptiid = ad.penunjang_id AND ad.maptid =1
					WHERE a.romid='$romid'";
		$rs_h = $base->dbquery($sql_header);

		$data_mapid = $rs_h->fields['mapid'];

		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		// Halaman ini dipakai bersama oleh radiologi biasa & cathlab, tipe template mengikuti source
		$tipe_template = ($rs_h->fields['source'] == 'cathlab') ? 'cathlab' : 'rad';
		$judul_page = ($rs_h->fields['source'] == 'cathlab') ? $base->getLang('PENCATATAN HASIL EKSPERTISE CATHLAB') : $base->getLang('PENCATATAN HASIL PEMERIKSAAN RADIOLOGI');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		$tpl->assign(array(
			'TITLE' => $judul_page,
			'VNAMA' => $rs_h->fields['name_real'],
			'VNO_PID' => $this->get_medical_record_id($rs_h->fields['pid']),
			'V_ROMID' => $this->get_admit_key($romid),
			'VREGPID' => $regpid,
			'VRESULT_MST' => $rs_h->fields['diag_klinik'], // Hasil expertise disimpan di sini
			'VNM_RADIO' => $rs_h->fields['jenis_periksa'],
			'CODE_LOINC' => $rs_h->fields['kode_rad_loinc'],
			'CB_ALAT'		=> $this->_get_combo_alat_penunjang($base, 1, $data_mapid, false, 2, $rs->fields['ptiid']),
			'SATUSEHAT_STATUS'		=> $this->_get_satusehat_radorder_status($base, $rs->fields['regpid']),
			'SATUSEHAT_RETRY_BTN'	=> $this->_get_satusehat_retry_button($base, $rs->fields['regpid'], $rs->fields['roid']),
			'TIPE_TEMPLATE' => $tipe_template, // FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]
			'SID'   => MYSID
		));

		// Ambil List Item Pemeriksaan
		$sql_radio = "SELECT pt.ptid, r.romid, r.notes as jenis_periksa FROM patient_tindakan pt
					LEFT JOIN radiologi_order_mst r ON pt.ptid = r.no_photo AND r.source = 'tindakan'
					WHERE pt.regpid ='$regpid'";
		$rs = $base->dbquery($sql_radio);

		/*$tpl->defineDynamicBlock('row');
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VPTID' => $rs->fields['ptid'],
				'VNM_RADIO' => $rs->fields['jenis_periksa']
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}*/
		$this->tpl = $tpl;
	}

	function sub_radiologi_list_order_act_tindakan($base) {
		$romid = $this->get_var('romid');
		$regpid = $this->get_var('regpid');
		$hasil_expertise = $this->get_var('result_expertise_master'); // Dari textarea

		$base->db->BeginTrans();

		$sql_update = "UPDATE radiologi_order_mst 
					SET diag_klinik = " . $base->db->qstr($hasil_expertise) . ", 
						tgl_selesai = NOW(),
						status = 't' 
					WHERE romid = " . $base->db->qstr($romid);
		
		$ok = $base->dbQuery($sql_update);

		if ($ok) {
			$base->db->CommitTrans();
			echo "<script>
					alert('Hasil Expertise Berhasil Disimpan!');
					location.replace('?mod=radiologi_list_order_edit_tindakan&regpid=$regpid&romid=$romid&" . MYSID . "');
				</script>";
		} else {
			$base->db->RollbackTrans();
			echo "Gagal menyimpan data: " . $base->db->ErrorMsg();
		}
	}

	// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] START
	// ===== Hasil Cathlab (ekspertise) dari viewer Sentra: GET /cathlab/files & /cathlab/stream =====

	/**
	 * Tombol "View Hasil" tab Cathlab di patient/ot_labor_record.
	 * URL: ?mod=radiologi_no_header&cmd=view_hasil_cathlab&romid=<romid>
	 * Menampilkan semua dokumen (non-gambar) hasil cathlab utk No. Order (romid 6 digit) dalam satu halaman.
	 */
	function sub_view_hasil_cathlab($base)
	{
		$noOrder = $this->get_admit_key($this->get_var('romid', '', 'int'));
		$title   = 'Hasil Ekspertise Cathlab';

		$token = $this->getSentraToken();
		if (empty($token)) {
			$this->_cathlabErrorPage($title, 'Gagal mendapatkan token akses viewer. Silakan coba lagi atau hubungi admin.');
			return;
		}

		$files = $this->_getCathlabFiles($base, $noOrder, $token);
		if ($files === null) {
			$this->_cathlabErrorPage($title, 'Gagal menghubungi server viewer hasil cathlab.');
			return;
		}

		$docs = array();
		foreach ($files as $f) {
			if (!$this->_isCathlabImage($f)) $docs[] = $f;
		}

		if (count($docs) == 0) {
			$this->_cathlabErrorPage($title, 'Belum ada dokumen hasil untuk No. Order '.$noOrder.'.');
			return;
		}

		$this->_renderCathlabViewer($noOrder, $docs, $title);
	}

	/**
	 * Proxy streaming 1 file dari viewer Sentra (dipanggil oleh <iframe> di halaman hasil cathlab).
	 * URL: ?mod=radiologi_no_header&cmd=stream_cathlab_file&noOrder=000830&fileName=000830.pdf
	 */
	function sub_stream_cathlab_file($base)
	{
		if (ob_get_level()) ob_end_clean();

		$noOrder  = $this->get_var('noOrder', '', 'txt');
		$fileName = basename($this->get_var('fileName', '', 'txt')); // cegah path traversal

		if ($noOrder == '' || $fileName == '') {
			header("HTTP/1.1 400 Bad Request");
			die('Parameter tidak lengkap.');
		}

		$token = $this->getSentraToken();
		if (empty($token)) {
			header("HTTP/1.1 502 Bad Gateway");
			die('Gagal mendapatkan token akses viewer.');
		}

		$stream = $this->_streamCathlabFile($base, $noOrder, $fileName, $token);
		if ($stream === null) {
			header("HTTP/1.1 404 Not Found");
			die('File tidak ditemukan.');
		}

		header('Content-Type: '.$stream['mime']);
		header('Content-Length: '.strlen($stream['body']));
		header('Content-Disposition: inline; filename="'.$fileName.'"');
		echo $stream['body'];
		exit();
	}

	// cabang = rsid dari configs_rs rsidmobile_v2
	private function _getCathlabCabang($base)
	{
		return $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rsidmobile_v2'");
	}

	/** GET /cathlab/files?cabang=&noOrder= -> list file [{name,type,size}], array() jika kosong, null jika gagal koneksi. */
	private function _getCathlabFiles($base, $noOrder, $token)
	{
		$url = "https://viewer.sentramedikahospitals.com/cathlab/files?cabang=".urlencode($this->_getCathlabCabang($base))."&noOrder=".urlencode($noOrder);

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			"Accept: application/json",
			"Authorization: Bearer ".$token
		));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$result = curl_exec($ch);
		curl_close($ch);
		if ($result === false) return null;

		$data = json_decode($result, true);
		if (is_array($data) && !empty($data['success']) && isset($data['data']) && is_array($data['data'])) {
			return $data['data'];
		}
		return array();
	}

	/** GET /cathlab/stream?cabang=&noOrder=&fileName= -> array('body'=>..., 'mime'=>...) atau null jika gagal. */
	private function _streamCathlabFile($base, $noOrder, $fileName, $token)
	{
		$url = "https://viewer.sentramedikahospitals.com/cathlab/stream?cabang=".urlencode($this->_getCathlabCabang($base))."&noOrder=".urlencode($noOrder)."&fileName=".urlencode($fileName);

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 60);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array("Authorization: Bearer ".$token));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$body = curl_exec($ch);
		$mime = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
		$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($body === false || $body === '' || $code >= 400) return null;

		$mime_parts = explode(';', $mime); // buang charset bila ada
		$mime = trim($mime_parts[0]);
		if ($mime == '') $mime = $this->_guessCathlabMime($fileName);
		return array('body' => $body, 'mime' => $mime);
	}

	private function _guessCathlabMime($fileName)
	{
		$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
		switch ($ext) {
			case 'jpg':
			case 'jpeg': return 'image/jpeg';
			case 'png':  return 'image/png';
			case 'gif':  return 'image/gif';
			case 'bmp':  return 'image/bmp';
			case 'pdf':  return 'application/pdf';
			default:     return 'application/octet-stream';
		}
	}

	private function _isCathlabImage($file)
	{
		$type = isset($file['type']) ? strtolower($file['type']) : '';
		if ($type == 'image') return true;
		if ($type == 'pdf' || $type == 'document' || $type == 'doc') return false;
		$mime = $this->_guessCathlabMime(isset($file['name']) ? $file['name'] : '');
		return (strpos($mime, 'image/') === 0);
	}

	/** Render dokumen hasil cathlab dalam satu halaman (iframe lewat proxy stream), lalu exit. */
	private function _renderCathlabViewer($noOrder, $files, $title)
	{
		$sid    = MYSID;
		$blocks = '';
		foreach ($files as $file) {
			$name = isset($file['name']) ? $file['name'] : '';
			if ($name == '') continue;

			$proxy   = '?mod=radiologi_no_header&cmd=stream_cathlab_file&noOrder='.urlencode($noOrder).'&fileName='.urlencode($name).'&'.$sid;
			$nameEsc = htmlspecialchars($name, ENT_QUOTES);

			$blocks .= '<div class="card"><div class="cap">'.$nameEsc
					 . ' <a class="dl" href="'.$proxy.'" target="_blank">Buka di tab baru</a></div>'
					 . '<iframe src="'.$proxy.'"></iframe></div>';
		}

		if ($blocks == '') {
			$this->_cathlabErrorPage($title, 'Tidak ada file yang dapat ditampilkan untuk No. Order '.$noOrder.'.');
			return;
		}

		header('Content-Type: text/html; charset=utf-8');
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'.htmlspecialchars($title).'</title>'
			.'<style>'
			.'body{font-family:Arial,Helvetica,sans-serif;margin:0;background:#f3f4f6;color:#222;}'
			.'header{background:#2b3a55;color:#fff;padding:10px 16px;font-size:15px;display:flex;justify-content:space-between;align-items:center;}'
			.'header .ord{font-weight:bold;}'
			.'header button{background:#fff;color:#2b3a55;border:0;border-radius:4px;padding:6px 12px;cursor:pointer;}'
			.'.wrap{padding:16px;display:flex;flex-direction:column;gap:16px;}'
			.'.card{background:#fff;border:1px solid #e0e0e0;border-radius:6px;overflow:hidden;}'
			.'.card .cap{padding:8px 12px;font-size:13px;background:#f7f7f7;border-bottom:1px solid #eee;}'
			.'.card iframe{display:block;width:100%;height:80vh;border:0;}'
			.'.card .dl{font-size:12px;}'
			.'</style></head><body>'
			.'<header><span class="ord">'.htmlspecialchars($title).' &mdash; No. Order '.htmlspecialchars($noOrder).'</span>'
			.'<button onclick="window.close()">Tutup</button></header>'
			.'<div class="wrap">'.$blocks.'</div>'
			.'</body></html>';
		exit();
	}

	private function _cathlabErrorPage($title, $msg)
	{
		header('Content-Type: text/html; charset=utf-8');
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'.htmlspecialchars($title).'</title>'
			.'<style>body{font-family:Arial,Helvetica,sans-serif;background:#f3f4f6;color:#222;display:flex;'
			.'min-height:100vh;align-items:center;justify-content:center;margin:0;}'
			.'.box{background:#fff;border:1px solid #e0e0e0;border-radius:8px;padding:28px 32px;text-align:center;max-width:420px;}'
			.'.box h3{margin:0 0 10px;color:#b00;font-size:16px;}.box p{margin:0 0 18px;font-size:14px;}'
			.'.box button{background:#2b3a55;color:#fff;border:0;border-radius:4px;padding:8px 18px;cursor:pointer;}'
			.'</style></head><body><div class="box"><h3>'.htmlspecialchars($title).'</h3>'
			.'<p>'.htmlspecialchars($msg).'</p><button onclick="window.close()">Tutup</button></div></body></html>';
		exit();
	}
	// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] END

}
?>
