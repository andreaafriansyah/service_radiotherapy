<?php
/**
 * Haekal Rakhim [haekalr@gmail.com]
 * setup farmasi.logistik
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_logistik extends farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data Logistik";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_logistik(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Data Logistik : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Data Logistik: no submenu '$submenu' function");
    return $this;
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
		else return $this->sub_logistik_list($base);
  	}/*}}}*/
	
	function sub_logistik_list($base)
	{
		$tpl = $base->_get_tpl('farmasi.daftar_logistik.html');
		$tpl->defineDynamicBlock('row');
		$kode_golongan = $this->get_var('kode_golongan');
		$keyword = $this->get_var('keyword');
		$act = $this->get_var('act');
		$row = $this->get_var('row');
		
		
		if($act!='') {
			$sql = "SELECT a.kode_brg,a.nama_brg,b.golongan,c.satuan,a.hna,d.nama_pabrik as principal 
					FROM mst_barang a, mst_golongan b, mst_satuan c, mst_pabrik d 
					WHERE a.kode_golbrg=b.kode_golongan AND a.kode_satuan=c.kode_satuan AND a.kode_pabrik=d.kode_pabrik AND a.is_logistik='t'"; 
			$sql .= $kode_golongan == '' ? "" : " AND b.kode_golongan='".$kode_golongan."'";
			$sql .= " AND upper(a.nama_brg) LIKE '%%".strtoupper($key_name)."%%' 
					ORDER BY UPPER(a.nama_brg)";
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
			
			$no = ($row * $base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {		
				$tpl->assignDynamic('row', array(
					'no'		=>	$no++,
					'kode'		=>	$rs->fields['kode_brg'],
					'nama'		=>	$rs->fields['nama_brg'],
					'gol'		=>	$rs->fields['golongan'],
					'sat'		=>	$rs->fields['satuan'],
					'hrgs'		=>	$rs->fields['hna'],
					'principal'	=>	$rs->fields['principal'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else {
				$tpl->assign(array(
					'none'		=>	'none',
				));
			}				
		} else 
			$tpl->assign(array(
					'none'		=>	'none',
					'PREVNEXT'	=>	'',
				));
		
		$sql_gol = "SELECT golongan, kode_golongan FROM mst_golongan ORDER BY UPPER(golongan)";
		$rs_gol = $base->dbQuery($sql_gol);
		$cgol = $rs_gol->getMenu2('kode_golongan', $kode_golongan, true, false, 0, 'id="kode_golongan" class="textbox"');
		
		$tpl->assign(array(
			'Data Logistik'		=>	$base->getLang('Data Logistik'),
			'Golongan Barang'	=>	$base->getLang('Golongan Barang'),
			'cgol'				=>	$cgol,
			'Keyword'			=>	$base->getLang('Nama Barang'),
			'key'				=>	$keyword,
			'CARI'				=>	$base->getLang('Cari'),
			'TAMBAH'			=>	$base->getLang('Tambah'),
			
			'Kode'					=>	$base->getLang('Kode'),
			'Nama Obat/Alkes'		=>	$base->getLang('Nama Obat/Alkes'),
			'Golongan Obat/Alkes'	=>	$base->getLang('Golongan Obat/Alkes'),
			'Satuan'				=>	$base->getLang('Satuan'),
			'Harga Standar'			=>	$base->getLang('Harga Standar'),
			'Principal'				=>	$base->getLang('Principal'),
			'MYSID'					=>	MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_logistik_add($base)
	{
		$tpl = $base->_get_tpl('farmasi.logistik_add.html');
		$kate_brg=$this->get_var('kate_brg');
		$dosis=$this->get_var('dosis');
		$signa=$this->get_var('signa');
		$signa_tamb=$this->get_var('signa_tamb');
		$expire=$this->get_var('expire');
		$peringatan=$this->get_var('peringatan');
		$kd_brg=$this->get_var('kd_brg');
		$nm_brg=$this->get_var('nm_brg');
		$sat_brg=$this->get_var('sat_brg');
		$hrg_dsr=$this->get_var('hrg_dsr');
		$hrg_bli=$this->get_var('hrg_bli');
		$hrg_stndr=$this->get_var('hrg_stndr');
		$hrg_stndr2=$this->get_var('hrg_stndr2');
		$ppn_ri=$this->get_var('ppn_ri'); 
		$ppn_ri2=$this->get_var('ppn_ri2'); 
		$ppn_rj=$this->get_var('ppn_rj'); 
		$ppn_rj2=$this->get_var('ppn_rj2'); 
		$mrgn_op=$this->get_var('mrgn_op');
		$mrgn_op2=$this->get_var('mrgn_op2');
		$mrgn_ip=$this->get_var('mrgn_ip');
		$mrgn_ip2=$this->get_var('mrgn_ip2'); 
		$sell_op=$this->get_var('sell_op2');
		$sell_ip=$this->get_var('sell_ip2');
		$avg_hrg=$this->get_var('avg_hrg');
		$stok_min=$this->get_var('stok_min');
		$reorder_level=$this->get_var('reorder_level');
		$ket=$this->get_var('ket');
		$komp=$this->get_var('komp');
		$cls_type=$this->get_var('cls_type');
		$aktif=$this->get_var('aktif');
		$kd_principal=$this->get_var('kd_principal');
		$nm_principal=$this->get_var('nm_principal');
		$user=$this->get_var('user');
		$datentime=$this->get_var('datentime');
		$lokasi=$this->get_var('lokasi');
		$gol=$this->get_var('gol');
		$act=$this->get_var('act');
		if($this->get_var('main')=='t'  && $this->get_var('act')=='1'){
		     if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If ($hrg_dsr == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Barang Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
		      else If ($sat_brg == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}
		      
		      if($msg_alert=="" && $focus==""){
		      	 $new_kode_barang=$base->dbGateOne('select max(kode_brg) from mst_barang')+1;
				if($new_kode_barang < 10) $new_kode_barang = "0000000" . $new_kode_barang;
				elseif($new_kode_barang < 100) $new_kode_barang =  "000000" . $new_kode_barang;
				elseif($new_kode_barang < 1000) $new_kode_barang = "00000" . $new_kode_barang;
				elseif($new_kode_barang < 10000) $new_kode_barang = "0000" . $new_kode_barang;
				elseif($new_kode_barang < 100000) $new_kode_barang = "000" . $new_kode_barang;
				elseif($new_kode_barang < 1000000) $new_kode_barang = "00" . $new_kode_barang;
				elseif($new_kode_barang < 10000000) $new_kode_barang = "0" . $new_kode_barang;
				else $new_kode_barang = $new_kode_barang;
		      	 
		      	 $sql="INSERT INTO 
		      	 mst_barang(Kode_BRG,kode_lokasi,KODE_PABRIK,KODE_SATUAN,KODE_GOLBRG,KEL_BRG,
		      	 NAMA_BRG,HARGA_DASAR,KETBRG,harga_jual,min_stok,harga_askes,harga_dasar_old,harga_jual_old,
		      	 komposisi,create_id,modify_id,kode_brg_asli,level,judul,persen,persen_jaminan,persenhna,hna,
		      	 signa,signa_tambahan,dosis,expire,peringatan,hargaratarata,persenop,persenip,marginop,marginip,
		      	 sellingop,sellingip,moving,minfm,discount,is_aktif) VALUES 
		      	 ('".$new_kode_barang."','".$lokasi."','".$kd_principal."','".$sat_brg."','".$gol."','".$kate_brg."',
		      	 '".$nm_brg."','".$hrg_dsr."','".$ket."','0','".$stok_min."','0','".$hrg_dsr."','0',
		      	 '".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."',
		      	 '".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."','".$sat_brg."',
		      	 )
			";
			echo $sql;
			die();
			}
			else
			{
				echo"<script language='javascript'>window.alert('".$msg_alert."'); </script>";
			}
		}
		
		//pemberian nilai default untuk rawat jalan dan rawat inap...........
		if($mrgn_ip=='') $mrgn_ip=$base->dbGetOne("select data from configs_rs where confname='margin_ip'");
		if($mrgn_op=='') $mrgn_op=$base->dbGetOne("select data from configs_rs where confname='margin_op'");
		if($ppn_rj=='') $ppn_rj=$base->dbGetOne("select data from configs_rs where confname='ppn_op'");
		if($ppn_ri=='') $ppn_ri=$base->dbGetOne("select data from configs_rs where confname='ppn_ip'");
		//.................................................................
		
		//-------------start set Combobox------------------------------
		//--0.golongan
		$sql_gol_obat = "select golongan as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f'  ORDER BY golongan";
		$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
    		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox" id="gol"');
		//--1.kategori barang
		$sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
		$rs_kate_brg=$base->dbQuery($sql_kate_brg); 
    		$comb_kate_brg=$rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,'class="textbox" id="kate_brg"');
    		//--2.Dosis
		$sql_dosis = "select sdesc,scode from signa where type='0' ORDER BY sdesc";
		$rs_dosis=$base->dbQuery($sql_dosis); 
    		$comb_dosis=$rs_dosis->getMenu2('dosis',$dosis,true,0,true,'class="textbox" id="dosis"');
    		//--2.Signa
		$sql_signa = "select sdesc,scode from signa where type='1' ORDER BY sdesc";
		$rs_signa=$base->dbQuery($sql_signa); 
    		$comb_signa=$rs_signa->getMenu2('signa',$signa,true,0,true,'class="textbox" id="signa"');
    		//--3.Signa tambahan
		$sql_signa_tamb = "select sdesc,scode from signa where type='2' ORDER BY sdesc";
		$rs_signa_tamb=$base->dbQuery($sql_signa_tamb); 
    		$comb_signa_tamb=$rs_signa_tamb->getMenu2('signa_tamb',$signa_tamb,true,0,true,'class="textbox" id="signa_tamb"');
    		//--4.Expire
		$sql_expire = "select sdesc,scode from signa where type='3' ORDER BY sdesc";
		$rs_expire=$base->dbQuery($sql_expire); 
    		$comb_expire=$rs_expire->getMenu2('expire',$expire,true,0,true,'class="textbox" id="expire"');
    		//--5.Peringatan
		$sql_pering = "select sdesc,scode from signa where type='4' ORDER BY sdesc";
		$rs_pering=$base->dbQuery($sql_pering); 
    		$comb_pering=$rs_pering->getMenu2('peringatan',$peringatan,true,0,true,'class="textbox" id="peringatan"');
    		//--6.Lokasi Barang
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan";
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
    		//---------end set combobox------------------------------------------------
    		
    		//set radio button
    		//----start--------------------
		$aktif_f=$aktif_t=$type_a=$type_b=$type_c='';
		if($aktif=='f') $aktif_f='checked="checked"';
		else $aktif_t='checked="checked"';
		if($cls_type=='B') $type_b='checked="checked"';
    		else if($cls_type=='C') $type_c='checked="checked"';
    		else $type_a='checked="checked"';
    		//-----end---------------------
		$tpl->assign(array(
			'Data Obat/Alkes'		=> $base->getLang('Data Obat/Alkes'),
			'COMB_GOL_BRG'  	=>$comb_gol, 
			'COMB_KEL_BRG'  	=>$comb_kate_brg, 
			'COMB_DOSIS'  	=>$comb_dosis,
			'COMB_SIGNA'  	=>$comb_signa,
			'COMB_SIGNA_ADD'  	=>$comb_signa_tamb,
			'COMB_EXPIRE'  	=>$comb_expire,
			'COMB_Peringatan'  	=>$comb_pering,
			'COMB_LOKASI_BRG'  	=>$comb_lokasi,
			'ACT'  	=>$act,
			'TAMBAH SATUAN'		=> $base->getLang('TAMBAH SATUAN'),
			'lokasi barang'		=> $base->getLang('Lokasi Barang'),
			'kode barang'		=> $base->getLang('Kode Barang'),
			'nama barang'		=> $base->getLang('Nama Barang'),
			'golongan barang'		=> $base->getLang('Golongan Barang'),
			'Input Satuan Barang Dari Yang Terkecil'		=> $base->getLang('Input Satuan Barang Dari Yang Terkecil'),
			'Satuan'		=> $base->getLang('Satuan'),
			'Isi'		=> $base->getLang('Isi'),
			'kecil'		=> $base->getLang('kecil'),
			'Simpan'		=> $base->getLang('SIMPAN'),
			'Batal'		=> $base->getLang('BATAL'),
			'Satuan Default Barang'		=> $base->getLang('Satuan Default Barang'),
			'Harga Beli'		=> $base->getLang('Harga Beli'), 
			'Harga Dasar'		=> $base->getLang('Harga Dasar'), 
			'Harga Standar'		=> $base->getLang('Harga Standar'), 
			'Margin RJ'		=> $base->getLang('Margin RJ'),
			'Margin RI'		=> $base->getLang('Margin RI'),
			'PPN RJ'		=> $base->getLang('PPN RJ'),
			'PPN RI'		=> $base->getLang('PPN RI'),
			'Harga Rata-Rata'		=> $base->getLang('Harga Rata-Rata'),
			'Dosis'		=> $base->getLang('Dosis'),
			'Signa'		=> $base->getLang('Signa'),
			'Signa Tambahan'		=> $base->getLang('Signa Tambahan'),
			'Expire'		=> $base->getLang('Expire'),
			'Peringatan'		=> $base->getLang('Peringatan'),
			'Aktif'		=> $base->getLang('Aktif'),
			'Ya'		=> $base->getLang('Ya'),
			'Tidak'		=> $base->getLang('Tidak'),
			'kategori barang'		=> $base->getLang('Kategori Barang'),
			'Stok Minimal'		=> $base->getLang('Stok Minimal'),
			'Reorder Level'		=> $base->getLang('Reorder Level'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Komposisi'		=> $base->getLang('Komposisi'),
			'Class Type'		=> $base->getLang('Tipe Kelas'),
			'Kode Principal'		=> $base->getLang('Kode Principal'),
			'Nama Principal'		=> $base->getLang('Nama Principal'),
			'LAst User Update'		=> $base->getLang('Last User Update'),
			'Tanggal dan Jam'		=> $base->getLang('Tanggal dan Jam'),
			'VKD_BRG'		=> $kd_brg, 
			'VNM_BRG'		=> $nm_brg, 
			'VSAT_BRG'		=> $sat_brg, 
			'VHRG_DSR'		=> $hrg_dsr, 
			'VHRG_STNDR'		=> $hrg_stndr, 
			'VHRG_STNDR2'		=> $hrg_stndr2, 
			'VHRG_BLI'		=> $hrg_bli, 
			'VSELL_OP2'		=> $sell_op, 
			'VSELL_IP2'		=> $sell_ip, 
			'VMRGN_OP'		=> $mrgn_op, 
			'VMRGN_OP2'		=> $mrgn_op2, 
			'VMRGN_IP'		=> $mrgn_ip, 
			'VMRGN_IP2'		=> $mrgn_ip2, 
			'VPPN_RI'		=> $ppn_ri, 
			'VPPN_RI2'		=> $ppn_ri2,
			'VPPN_RJ'		=> $ppn_rj, 
			'VPPN_RJ2'		=> $ppn_rj2,
			'VAVG_HRG'		=> $avg_hrg, 
			'VSTOK_MIN'		=> $stok_min, 
			'VREORDER_LEVEL'		=> $reorder_level, 
			'VKET'		=> $ket, 
			'VKOMP'		=> $komp, 
			'TYPE_A'		=> $type_a, 
			'TYPE_B'		=> $type_b, 
			'TYPE_C'		=> $type_c, 
			'AKTIF_F'		=> $aktif_f, 
			'AKTIF_T'		=> $aktif_t, 
			'VKD_PRINCIPAL'		=> $kd_principal, 
			'VNM_PRINCIPAL'		=> $nm_principal, 
			'VUSER'		=> $user, 
			'VDATENTIME'		=> $datentime,  
			'MYSID'				=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_logistik_act($base)
	
}
?>