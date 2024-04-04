<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class harga_khusus_askes extends modules
{
 	var $tpl = "";
 	var $modname = "Harga Khusus Askes";

	//parameter 'base' is a caller class that extends base class
	function harga_khusus_askes(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("harga_khusus_askes: base class not loaded");
	
		//run parent's constructor
		$this->Modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("harga_khusus_askes: no submenu '$submenu' function");
		return $this;
    }/*}}}*/

	function sub_controller($base)
	{
		
		$func = $this->get_var('cmd');
		$submenu = 'sub_'.$func;
		if(method_exists($this,$submenu))
		{
			return $this->$submenu($base);
		}
		else
		{
			die("harga_khusus_askes : no function exist ( ".$submenu." )");
		}
	}

	//------------------------------- UNTUK POLY -------------------------------
	function sub_poly_harga_khusus_askes($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("ptiid");
		$data['bphid'] = 3;
		$data['title'] = "".$base->getLang('List Harga Khusus Askes Poliklinik')."";
		$data['title2'] = "".$base->getLang('Nama Tindakan')."";
		$data['nama_item'] = $base->dbgetOne("select tdkname from poly_tdk_list where ptiid='$bill_id'");
		$data['cmd_act'] = "poly_harga_khusus_askes_act";
		$data['cmd_add']="poly_harga_khusus_askes_add";
		$this->tpl = $this->harga_askes($base, $bill_id, $data);
	}/*}}}*/

	function sub_poly_harga_khusus_askes_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("bill_id");
		$data['title_add'] = 'Edit Harga Khusus Askes Poliklinik';
		$data['cmd_act'] = 'poly_harga_khusus_askes_act';
		$data['cmd_ask']="poly_harga_khusus_askes";
		$data['bill_id'] = 'ptiid';
		$this->tpl = $this->harga_askes_add($base, $bill_id, $data);
	}/*}}}*/
	function sub_poly_harga_khusus_askes_act($base)/*{{{*/
	{
		$bill_id = $this->get_var("bill_id");
		$data['bphid'] = 3;
		$data['bill_id'] = 'ptiid';
		$data['cmd_ask']="poly_harga_khusus_askes";
		$this->harga_askes_act($base, $bill_id, $data);
	}/*}}}*/
		
	// -------------------------------UNTUK RADIOLOGI-------------------------------
	function sub_radiologi_askes($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("rsid");
		$data['bphid'] = 5;
		$data['title'] = "List Harga Khusus Askes Radiologi";
		$data['title2'] = $base->getLang("Jenis Pemeriksaan");
		$data['nama_item'] = $base->dbgetOne("select jenis_periksa from radiologi_setup where rsid='$bill_id'");
		$data['cmd_act'] = "radiologi_askes_act";
		$data['cmd_add']="radiologi_askes_add";
		$this->tpl = $this->harga_askes($base, $bill_id, $data);
	}/*}}}*/
	function sub_radiologi_askes_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("bill_id");
		$data['title_add'] = 'Edit Harga Khusus Askes Radiologi';
		$data['cmd_act'] = 'radiologi_askes_act';
		$data['cmd_ask']="radiologi_askes";
		$data['bill_id'] = 'rsid';
		$this->tpl = $this->harga_askes_add($base, $bill_id, $data);
	}/*}}}*/

	function sub_radiologi_askes_act($base)/*{{{*/
	{
		$bill_id = $this->get_var("bill_id");
		$data['bphid'] = 5;
		$data['bill_id'] = 'rsid';
		$data['cmd_ask']="radiologi_askes";
		$this->harga_askes_act($base, $bill_id, $data);
	}/*}}}*/
		
	//-------------------------------UNTUK MASTERDATA EQUIPMENT-------------------------------
	function sub_masterdata_equipment_askes($base)/*{{{*/
		{
		#$base->db->debug = true;
		$bill_id = $this->get_var("eqid");
		$data['bphid'] = 2;
		$data['title'] = "List Harga Askes Peralatan Medis";
		$data['title2'] = $base->getLang("Nama Alat");

		$data['nama_item'] = $base->dbgetOne("select longname from equipment where eqid='$bill_id'");
		$data['cmd_act'] = 'masterdata_equipment_askes_act';
		$data['cmd_add']='masterdata_equipment_askes_add';
		$this->tpl = $this->harga_askes($base, $bill_id, $data);

		}/*}}}*/

	function sub_masterdata_equipment_askes_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("bill_id");
		$data['title_add'] = 'Edit Harga Askes Peralatan Medis';
		$data['cmd_act'] = 'masterdata_equipment_askes_act';
		$data['cmd_ask']='masterdata_equipment_askes';
		$data['bill_id'] = 'eqid';
		$this->tpl = $this->harga_askes_add($base, $bill_id, $data);
	}/*}}}*/
		
	function sub_masterdata_equipment_askes_act($base)/*{{{*/
	{
		$bill_id = $this->get_var("bill_id");
		$data['bphid'] = 2;
		$data['bill_id'] = 'eqid';
		$data['cmd_ask']='masterdata_equipment_askes';
		$this->harga_askes_act($base, $bill_id, $data);
	}/*}}}*/
	
	//-------------------------------UNTUK LABORATORIUM -------------------------------
	function sub_laboratorium_askes($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("ltpid");
		$data['bphid'] = 4;
		$data['title'] = "".$base->getLang('List Harga Khusus Askes Test Laboratorium')."";
		$data['title2'] = "".$base->getLang('Nama Tes')."";
		$data['nama_item'] = $base->dbgetOne("select a.lpname from lab_param a,lab_test_param b where a.lpid=b.lpid and b.ltpid='$bill_id'");
		$data['cmd_act'] = "laboratorium_askes_act";
		$data['cmd_add']="laboratorium_askes_add";
		$this->tpl = $this->harga_askes($base, $bill_id, $data);
	}/*}}}*/
	function sub_laboratorium_askes_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("bill_id");
		$data['title_add'] = 'Edit Harga Khusus Test Laboratorium';
		$data['cmd_act'] = 'laboratorium_askes_act';
		$data['cmd_ask']="laboratorium_askes";
		$data['bill_id'] = 'ltpid';
		$this->tpl = $this->harga_askes_add($base, $bill_id, $data);
	}/*}}}*/

	function sub_laboratorium_askes_act($base)/*{{{*/
	{
		$bill_id = $this->get_var("bill_id");
		$data['bphid'] = 4;
		$data['bill_id'] = 'ltpid';
		$data['cmd_ask']="laboratorium_askes";
		$this->harga_askes_act($base, $bill_id, $data);
	}/*}}}*/

		//-------------------------------UNTUK OPERASI-------------------------------
		function sub_operasi_askes($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("otdkid");
		$data['bphid'] = 9;
		$data['title'] = "List Harga Khusus Askes Tindakan Operasi";
		$data['title2'] = $base->getLang("Nama Tindakan Operasi");
		$data['nama_item'] = $base->dbgetOne("select tdkname from or_tindakan where otdkid='$bill_id'");
		$data['cmd_act'] = "operasi_askes_act";
		$data['cmd_add']="operasi_askes_add";
		$this->tpl = $this->harga_askes($base, $bill_id, $data);
	}/*}}}*/

	function sub_operasi_askes_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$bill_id = $this->get_var("bill_id");
		$data['title_add'] = 'Edit Harga Khusus Askes Tindakan Operasi';
		$data['cmd_act'] = 'operasi_askes_act';
		$data['cmd_ask']="operasi_askes";
		$data['bill_id'] = 'otdkid';
		$this->tpl = $this->harga_askes_add($base, $bill_id, $data);
	}/*}}}*/

	function sub_operasi_askes_act($base)/*{{{*/
	{
		$bill_id = $this->get_var("bill_id");
		$data['bphid'] = 9;
		$data['bill_id'] = 'otdkid';
		$data['cmd_ask']="operasi_askes";
		$this->harga_askes_act($base, $bill_id, $data);
	}/*}}}*/

}
?>
