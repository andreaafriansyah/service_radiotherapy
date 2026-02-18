<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

class materai extends masterdata
{
	var $tpl     = "";
	var $modname = "Materai";
	var $errmsg  = "";
	
	//parameter 'base' is a caller class that extends base class
	function materai(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else htmldie("masterdata materai: no submenu '$submenu' function");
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
		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_masterdata_materai($base)/*{{{*/
	{
        $tpl = $base->_get_tpl('materai.html');
		
        $tpl->defineDynamicBlock('row');
		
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

        $tpl->assign(array(
            'TITLE'  		=> $base->getLang('Tambah Biaya Materai'),
			'TITLELIST'		=> $base->getLang('List Biaya Materai'),
			'BiayaMaterai'	=> $base->getLang('Biaya Materai'),
			'SID'			=> MYSID,
        ));
		
		$act = $this->get_var('act');
		
		if($act == 'add')
		{
			$addmin = $this->get_var('addmin',0);
			$addmax = $this->get_var('addmax',0);
			$addbiaya = $this->get_var('addbiaya',0);
			$addunit_cost = $this->get_var('addunit_cost',0);
			$periode_id = $this->get_var('periode_id');
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

			$sql_ins = "INSERT INTO materai (biaya_min, biaya_max, biaya, unit_cost, periode_id, periode_start, is_active) 
						VALUES (".$addmin.",".$addmax.",".$addbiaya.",".$addunit_cost.",".$periode_id.",'".$periode_start."','".$is_active."')";
			$ok = $base->dbquery($sql_ins);
		}
		
		if($act == 'delete')
		{
			$matid = $this->get_var('matid',0);
			
			$sql_ins = "DELETE FROM materai WHERE matid = ".$matid;
			$ok = $base->dbquery($sql_ins);
		}
		
		if($act == 'update')
		{
			$min = $this->get_var('min',0);
			$max = $this->get_var('max',0);
			$biaya = $this->get_var('biaya',0);
			$unit_cost = $this->get_var('unit_cost',0);
			
			$base->db->beginTrans();
			
			if(is_array($min))
			{
				foreach($min as $matid => $val)
				{
					$sql_upd = "UPDATE materai 
								SET biaya_min = ".$min[$matid].", 
									biaya_max = ".$max[$matid].", 
									biaya = ".$biaya[$matid].",
									unit_cost = ".$unit_cost[$matid]."
								WHERE matid = ".$matid;
					$ok = $base->dbquery($sql_upd);
				}
			}
			
			if($ok)
			{
				$base->db->CommitTrans();		
			}
			else
			{
				$base->db->rollBackTrans();
			}
		}
		
		$sql = "SELECT a.*, b.periode_name||' [Start : '||to_char(b.periode_start,'dd-Mon-yyyy hh24:mi:ss')||']' as periode
				FROM materai a 
					 JOIN periode_tarif b ON a.periode_id = b.periode_id
				ORDER BY a.periode_id DESC, a.biaya_min";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
		{
			$tpl->assign('row', '<tr><td>Data Kosong</td></tr>');
		}
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'MATID'		=> $rs->fields['matid'],
				'VPeriode'	=> $rs->fields['periode'],
				'VMIN'		=> $rs->fields['biaya_min'],
				'VMAX'		=> $rs->fields['biaya_max'],
				'VBIAYA'	=> $rs->fields['biaya'],
				'VUNIT_COST' => $rs->fields['unit_cost'],
			));
			$tpl->parseConcatDynamic('row');
			
			$rs->moveNext();
		}
		
        $this->tpl = $tpl;
	} /*{{{*/
	
}

?>
