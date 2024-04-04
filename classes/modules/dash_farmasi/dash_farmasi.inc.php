<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: 07 17 2012
*/
loadClass('dateparse');
class dash_farmasi extends Modules
{
	var $modname = 'dash_farmasi awal';
	function dash_farmasi(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("dash_farmasi: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if(method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("dash_farmasi: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	}/*}}}*/

	function sub_dashboard_farmasi($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('dashboard_farmasi.html');

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_cek_rm($base)/*{{{*/
	{
		$no_resep = $this->get_var('no_resep');

		$sql = "SELECT format_rm(a.norm::integer) as norm, a.nama_pasien, a.no_resep, TO_CHAR(a.tanggal,'DD-MM-YYYY') as tgl_resep, 
						(CASE WHEN COALESCE(a.dr_luar,'') = '' THEN d.name_real ELSE a.dr_luar END) as docname,
						c.ifirm_name
				FROM transaksi a 
					JOIN regpatient b ON b.regpid = a.noreg
					LEFT JOIN insurance_firm c ON c.ifirm_id = b.ifirm_id
					LEFT JOIN person d ON d.pid = a.kode_dr					
				WHERE a.no_resep = ?";
		$base->dbsetMode(ADODB_FETCH_ASSOC);
		$rs = $base->db->Execute($sql,array($no_resep));

		$dt = array();
		$dt = $rs->fields;
		header("Content-type:application/json");
		die(json_encode($dt));
	}/*}}}*/


}
?>
