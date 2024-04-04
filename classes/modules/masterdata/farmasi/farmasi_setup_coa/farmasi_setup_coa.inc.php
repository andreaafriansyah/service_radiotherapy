<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi_setup_coa
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_setup_coa extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data PBF";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_setup_coa(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Setup COA: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Setup COA: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
  
	function sub_farmasi_setup_coa($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_setup_coa.html');
		$tpl->defineDynamicBlock('row');
		$kateg=$this->get_var('kateg');
        
		$tpl->assign(array(
			'CARI'		=> $base->getLang('  CARI  '),
			'Kategori'		=> $base->getLang('Kategori'),
			'COA ID INVENTORY'		=> $base->getLang('COA ID INVENTORY'),
			'COA ID INPATIENT'		=> $base->getLang('COA ID INPATIENT'),
			'COA ID OUTPATIENT'		=> $base->getLang('COA ID OUTPATIENT'),
			'COA ID ADJUSMENT'		=> $base->getLang("KCOA ID ADJUSMENT'ode"),
			'COA ID COGS'		=> $base->getLang('COA ID COGS'),
			'Nama'		=> $base->getLang('Nama'),
			'IS COST CENTER'		=> $base->getLang('Telepon'),
			'TAMBAH'		=> $base->getLang('TAMBAH'),
			'HandPhone'		=> $base->getLang('HandPhone'),
			'Coa Name'		=> $base->getLang('Coa Name'),
			'FAX'		=> $base->getLang('FAX'),
			'Limit Amount'		=> $base->getLang('Limit Amount'),
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VNAMA'		=> $name,
			'Valamat'		=> $alamat,
			'VKODE'		=> $kode,
		));
		$sql = "SELECT * from mst_supplier where upper(alamat_supp) LIKE '%%".strtoupper($alamat)."%%'
			AND upper(nama_supp) LIKE '%%".strtoupper($name)."%%'
			AND upper(kode_supp) LIKE '%%".strtoupper($kode)."%%'
			ORDER BY nama_supp";
		//$rs  = $base->dbQuery($sql);
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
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
		//select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
		
		$no=1*$arr['row']*30;
		$det=0;
		while(!$rs->EOF)
		{	
			$fungsi="<a href='#'><img border='0' src='../images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_pbf&id=".$rs->fields['kode_supp']."&act=2','2');\"></a>";
			$fungsi.=" &nbsp;<a href='#'><img border='0' src='../images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_pbf&id=".$rs->fields['kode_supp']."&act=3&main=t','3');\"></a>";
			$no++;
			$det++;
			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VDET'		=> $det,
				'VKODE'		=> $rs->fields['kode_supp'],
				'VNAME'		=> $rs->fields['nama_supp'],
				'VALAMAT'		=> $rs->fields['alamat_supp'],
				'VKOTA'		=> $rs->fields['kota_supp'],
				'VKODE_POS'		=> $rs->fields['kode_pos'],
				'VTELEPONE'		=> $rs->fields['tlp'],
				'FUNGSI'		=> $fungsi,
				'VKONTAK_PERSON'		=> $rs->fields['kontak_person'],
				'VHP'		=> $rs->fields['hp'],
				'VFAX'		=> $rs->fields['fax'],
				'VKETERANGAN'		=> $rs->fields['ket'],
				'VCOA_NAME'		=> $coa_name,
				'VLIMIT_AMOUNT'		=> $rs->fields['limitamount'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_add_data_pbf($base) /*{{{*/
	{
		
		$kode=$this->get_var('id');
		$nama=$this->get_var('nama');
		$alamat=$this->get_var('alamat');
		$kode_pos=$this->get_var('kode_pos');
		$kota=$this->get_var('kota');
		$tlpn=$this->get_var('tlpn'); 
		$fax=$this->get_var('fax'); 
		$hp=$this->get_var('hp'); 
		$ket=$this->get_var('ket'); 
		$limit=$this->get_var('limit'); 
		$coaid=$this->get_var('coaid');
		$kontak=$this->get_var('kontak');
		if($kode!=''  && $this->get_var('main')!='t'){
			$sq_load="SELECT * FROM mst_supplier where kode_supp='".$kode."'";
			$rs_load=$base->dbQuery($sq_load);
			$nama=$rs_load->fields['nama_supp'];
			$alamat=$rs_load->fields['alamat_supp'];
			$kode_pos=$rs_load->fields['kode_pos'];
			$kota=$rs_load->fields['kota_supp'];
			$tlpn=$rs_load->fields['tlp']; 
			$fax=$rs_load->fields['fax'];
			$hp=$rs_load->fields['hp'];
			$ket=$rs_load->fields['ket'];
			$limit=$rs_load->fields['limitamount'];
			$coaid=$rs_load->fields['coaid_ap'];
			$kontak=$rs_load->fields['kontak_person'];
		}
		$sql_coaid = "select myconcats(a.coacode,myconcats(' :: ',a.coaname)),a.coaid from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode";
		$rs_coaid=$base->dbQuery($sql_coaid); 
    		$combcoaid=$rs_coaid->getMenu2('coaid',$coaid,true,0,true,'class="textbox"');
		
		if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
			if( !function_exists('json_encode') ) {
		    function json_encode($data) {
		        $json = new Services_JSON();
		        return( $json->encode($data) );
		    }
		}
		
		// Future-friendly json_decode
		if( !function_exists('json_decode') ) {
		    function json_decode($data) {
		        $json = new Services_JSON();
		        return( $json->decode($data) );
		    }
		}
			if ($nama == "" ){
		          	$res['status']='failed';
				$res['message']='Nama Supplier Harus Di Isi !!!';
		      	}
			else if ($coaid == "" ){
		          	$res['status']='failed';
				$res['message']='COA ID MASIH KOSONG !!!';
		      	}
		      	else{
				$create_new_kode=$base->dbGetOne("select max(kode_supp) from mst_supplier")+1;
				if($create_new_kode < 10) $create_new_kode = "000" . $create_new_kode;
				elseif($create_new_kode < 100) $create_new_kode = "00" . $create_new_kode;
				elseif($create_new_kode < 1000) $create_new_kode = "0" . $create_new_kode;
				else $create_new_kode = $create_new_kode;
				$sql="insert into mst_supplier(kode_supp,nama_supp,alamat_supp,kode_pos,kota_supp,tlp,fax,hp,ket,limitamount,coaid_ap,kontak_person)
					values('".$create_new_kode."','".$nama."','".$alamat."','".$kode_pos."','".$kota."','".$tlpn."','".$fax."','".$hp."','".$ket."','".$limit."','".$coaid."','".$kontak."')
				";
				$rs=$base->dbQuery($sql);	
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil Disimpan';
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Input Data...??';
				}
			}
			echo json_encode($res);
			die();
		}
		if($this->get_var('main')=='t' && $this->get_var('act')=='2'){
			if ($nama == "" ){
		          	$res['status']='failed';
				$res['message']='Nama Supplier Harus Di Isi !!!';
		      	}
			else if ($coaid == "" ){
		          	$res['status']='failed';
				$res['message']='COA ID MASIH KOSONG !!!';
		      	}
		      	else{
				$sql="update mst_supplier set nama_supp='".$nama."',alamat_supp='".$alamat."'
					,kode_pos='".$kode_pos."',kota_supp='".$kota."',tlp='".$tlpn."',fax='".$fax."'
					,hp='".$hp."',ket='".$ket."',limitamount='".$limit."',coaid_ap='".$coaid."',kontak_person='".$kontak."'
					where kode_supp='".$kode."'
				";
				$rs=$base->dbQuery($sql);
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil Dirubah';
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Rubah Data...??';
				}
			}
			echo json_encode($res);
			die();
		}
		if($this->get_var('main')=='t' && $this->get_var('act')=='3'){
			$sql="delete from mst_supplier where kode_supp='".$kode."'";
			$rs=$base->dbQuery($sql);
			if($rs) {
				$res['status']='ok';
				$res['message']='Data Berhasil diHapus';
			}
			else {
				$res['status']='failed';
				$res['message']='Gagal Hapus Data...??';
			}
			echo json_encode($res);
			die();
		}
		$tpl = $base->_get_tpl('farmasi_add_data_pbf.html');
		$tpl->assign(array(
			'Data PBF'		=> $base->getLang('  Data PBF  '),
			'Nama PBF'		=> $base->getLang('Nama PBF'),
			'Alamat PBF'		=> $base->getLang('Alamat PBF'),
			'Kota'		=> $base->getLang('Kota'),
			'Kode Principal'		=> $base->getLang('Kode Principal'),
			'Kota'		=> $base->getLang('Kota'),
			'ID'		=> $kode,
			'Kode Pos'		=> $base->getLang('Kode Pos'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Batal'		=> $base->getLang('Batal'),
			'Simpan'		=> $base->getLang('Simpan'),
			'Limit Amount'		=> $base->getLang('Limit Amount'),
			'Tlp PBF'		=> $base->getLang('Tlp PBF'),
			'Fax'		=> $base->getLang('Fax'),
			'HandPhone'		=> $base->getLang('HandPhone'),
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VNAMA'		=> $nama,
			'VADDRESS'		=> $alamat,
			'VKOTA'		=> $kota,
			'VKODE_POS'		=> $kode_pos,
			'ACT'		=> $this->get_var('act'),
			'VKET'		=> $ket,
			'VKONTAK'		=> $kontak,
			'VCOAID'		=> $combcoaid,
			'VLIMIT'		=> $limit,
			'VTLPN'		=> $tlpn,
			'VFAX'		=> $fax,
			'VHP'		=> $hp,
		));
		$this->tpl = $tpl;
  } /*}}}*/
}
?>