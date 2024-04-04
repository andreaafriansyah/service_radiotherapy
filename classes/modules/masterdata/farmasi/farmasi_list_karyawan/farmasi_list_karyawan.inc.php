<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup List Karyawan
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_list_karyawan extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi List Karyawan";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_list_karyawan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi List Karyawan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Farmasi List Karyawan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
	function sub_farmasi_list_karyawan($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_karyawan.html');
		$tpl->defineDynamicBlock('row');
		$name=$this->get_var('name');
		
		$tpl->assign(array(
			'CARI'		=> $base->getLang('  CARI  '),
			'Simpan'		=> $base->getLang('SIMPAN'),
			'Pilih'		=> $base->getLang('Pilih'),
			'List Karyawan Khusus'		=> $base->getLang('List Karyawan Khusus'),
			'Nama Karyawan'		=> $base->getLang('Nama Karyawan'),
			'VNAME'		=> $name,
			'ACT'		=> '1',
		));
		
		$sql = "select * from ((select a.pid,a.is_person_listed,a.name_real,a.modify_id_listed,a.modify_time_listed 
				from person a where a.pid < 0 ) Union All 
				(select b.pid,b.is_person_listed,b.name_real,b.modify_id_listed,b.modify_time_listed
				from person b where b.pid >= 0 and b.ifirm_id='354')
				) x Where lower(name_real) like '".$name."%' order by name_real
			";
			$rs  = $base->dbQuery($sql);
			//print_r($rs->fields);
		$no=1*$arr['row']*30;
		if($rs->EOF) {
			$tpl->assignDynamic('row',array(
				'VNAME'		=> '',
				'VCHECK'		=> '',
			));
			$tpl->parseConcatDynamic('row');
		}
		while(!$rs->EOF)
		{
			if($rs->fields['is_person_listed']=='t') $cek=' Checked="checked" ';
			else $cek='';
			$no++;
			$tpl->assignDynamic('row',array(
				'VNAME'		=> $rs->fields['name_real'],
				'VCHECK'		=> '<input '.$cek.' type="checkbox" id="data['.$no.']" name="data['.$no.']" value="'.$rs->fields['pid'].'">',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_list_karyawan_exec($base)/*{{{*/
	{
		$data=$this->get_var('data');
		$base->db->beginTrans();
		$ok=true;
		$false_listed="";
		foreach($data as $x =>$val){
			if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
				$false_listed=$false_listed.','.$val;
				$sql="Update person set is_person_listed='t' where pid='".$val."'";
				$rs=$base->dbQuery($sql);
				if(!$rs){
					$ok=false;
					break;
				}
			}
		}
		if($ok){
			$false_listed=substr($false_listed,1);
			$sql="Update person set is_person_listed='f' where pid not in (".$false_listed.")";
			$ok=$base->dbQuery($sql);
		}
		
		if(!$ok)
		{
			$res['status']='failed';
			$res['message']='Gagal Input Data...??';
			$base->db->rollBackTrans();
		}
		else
		{
			$res['status']='ok';
			$res['message']='Berhasil Input Data...??';
			$base->db->commitTrans();
		}
		echo json_encode($res);
		die();
	}/*}}}*/
	
}

?>
