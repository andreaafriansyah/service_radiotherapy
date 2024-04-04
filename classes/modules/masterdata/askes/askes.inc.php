<?php
/**
 * Author dadan <developer7@gmail.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class askes extends MasterData
{
	var $tpl = "";
	var $modname = "Askes";
	
	//parameter 'base' is a caller class that extends base class
	function askes(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Askes: base class not loaded");
		
		//run parent's constructor
		$this->MasterData($base,$submenu);
		
		return $this;
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/masterdata_flow.png');
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_askes_menu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->defineDynamicBlock('lst');
		
		$tpl->Assign('SUBMODULE',$base->getLang($this->modname));
		$menus = array(
			$base->getLang('test')	=> '?mod=askes_paket&' . SID,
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
	
	function sub_askes_paket_list($base)
	{
		$tpl = $base->_get_tpl('askes_paket_list.html');
		$tpl->defineDynamicBlock('row');
		
		$sql = "SELECT * FROM paket_askes ORDER BY nama_paket";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">'.$base->getLang('Tidak ada paket').'</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'			=> $no,
				'VPASID'		=> $rs->fields['pasid'],	
				'VNAMA_PAKET'	=> $rs->fields['nama_paket'],
				'VITEM_PAKET'	=> nl2br($rs->fields['description']),
				'VTARIF_KSPKT'	=> $this->format_money2($base, $rs->fields['tarif_kesepakatan']),
				'VTARIF_SKB'	=> $this->format_money2($base, $rs->fields['tarif_skb']),
				'VIUR_BAYAR'	=> $this->format_money2($base, $rs->fields['tarif_kesepakatan']-$rs->fields['tarif_skb']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
			$tpl->assign(array(
				'Daftar_Paket_ASKES'=>$base->getLang('Daftar paket askes'),
				'Nama_Paket'		=>$base->getLang('nama paket'),
				'Item_Paket'		=>$base->getLang('item paket'),
				'TARIF'				=>$base->getLang('tarif'),
				'SKB'				=>$base->getLang('SKB'),
				'Kesepakatan'		=>$base->getLang('kesepakatan'),
				'IUR_Bayar'			=>$base->getLang('IUR Bayar'),
				'Tambah'			=>$base->getLang('Tambah'),
				'Paket_Askes'		=>$base->getLang('paket askes'),
				));
		}
		$this->tpl = $tpl;
	}
	
	function sub_add_paket($base)
	{
		$tpl = $base->_get_tpl('askes_paket_add.html');
		$tpl->assign(array(
			'VNAMA_PAKET'	=> '',
			'VITEM_PAKET'	=> '',
			'VTARIF_KSPKT'	=> '',
			'VTARIF_SKB'	=> '',
			'ASKES'			=>$base->getLang('ASKES'),
			'Paket_Askes'	=>$base->getLang('Paket Askes'),
			'Nama_Paket'	=>$base->getLang('Nama Askes'),
			'Tarif_Paket'	=>$base->getLang('Tarif Askes'),
			'Kesepakatan'	=>$base->getLang('Kesepakatan'),
			'SKB'			=>$base->getLang('SKB'),
			'Keterangan/Detail_Paket'=>$base->getLang('Keterangan/Detil Askes'),
			'Simpan'		=>$base->getLang('simpan'),
			'Batal'			=>$base->getLang('batal'),
		));
		$this->tpl = $tpl;	
	}

	function sub_edit_paket($base)
	{
		$tpl = $base->_get_tpl('askes_paket_add.html');
		$pasid = $this->get_var('pasid');
		
		$sql = "SELECT * FROM paket_askes WHERE pasid=".$pasid;
		$rs  = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VNAMA_PAKET'	=> $rs->fields['nama_paket'],
			'VITEM_PAKET'	=> $rs->fields['description'],
			'VTARIF_KSPKT'	=> $rs->fields['tarif_kesepakatan'],
			'VTARIF_SKB'	=> $rs->fields['tarif_skb'],
		));
		$this->tpl = $tpl;	
	}
	
	function sub_act_add_askes_paket($base)
	{
		$sql = "SELECT * FROM paket_askes WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$record = $this->P;
		$record['gmtid'] = 28;
		$sqli = $base->db->getInsertSql($rs, $record);
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			die('Entry '.$base->getLang('Gagal').'');
		}
		
		die("<script language='javascript'>window.location.replace('?mod=askes_paket&cmd=askes_paket_list&".MYSID."');</script>");
		
	}
	
	function sub_form_upload($base)
	{
		$tpl = $base->_get_tpl('form_upload_tarif_askes.html');
		$tpl->assign(array(
			'SID'	=> MYSID,
			'untuk'=> $base->getLang('Untuk'),
			'Tarif_Askes'=> $base->getLang('Tarif Askes'),
			'Simpan'=> $base->getLang('simpan'),
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_act_upload($base)
	{
		loadClass('Bs_CsvUtil');
		$csv = new Bs_CsvUtil;
		
		//$arrCsv = $csv->csvFileToArray($fullPath, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		//$arrCsv = $csv->csvStringToArray($string, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		
		$data = $base->get_uploaded_files('file',array('csv','xls'),false);
		$stringData = $data[2]['content'];

		$arrCsv = $csv->csvStringToArray($stringData, ';', 'none', true, true, true);
		
		if(empty($arrCsv) && !is_array($arrCsv))
		{
			$info1 = 'Update Failed';
			$info2 = ''.$base->getLang('CSV bukan array atau kosong').'';
			return $this->sub_update_info($base, $info1, $info2);
		}
		
		$sqlu = array();
		foreach($arrCsv as $k => $v)
		{
			$v[0] = str_replace(".","",$v[0]);
			$sq = $sqlu[] = "UPDATE tarif_askes SET tarif_kesepakatan=". intval($v[4]).",tarif_skb=".intval($v[5]).",iur_biaya=".intval($v[6])." WHERE tasid=". $v[0] .";";
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		#$base->db->debug = true;
		
		if(empty($sqlu) || !is_array($sqlu))
		{
			$info1 = 'Update '.$base->getLang('Gagal').'';
			$info2 = ''.$base->getLang('SQL bukan array atau kosong').'';
			return $this->sub_update_info($base, $info1, $info2);
		}
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{	
				$base->db->rollBackTrans();
				$info1 = 'Update Gagal';
				$info2 = $v;
				return $this->sub_update_info($base, $info1, $info2);
				break;
			}
		}
		if($ok)
		{
			$info1 = "".$base->getLang('SUKSES')."";
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		$this->sub_update_info($base, $info1);
	}
	
	function sub_update_info($base, $info1='', $info2='')
	{
		$tpl = $base->_get_tpl('update_askes_message.html');
		$tpl->assign(array(
			'VMESSAGE1'	=> $info1,
			'VMESSAGE2'	=> $info2,
			'Kembali'=>$base->getLang('kembali'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	
}
?>
