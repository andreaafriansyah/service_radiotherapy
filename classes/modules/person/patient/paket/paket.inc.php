<?php
/**
  * @author Haekal <haikal@terakorp.com>  
  * last: Wed Aug 08 10:21:44 WIB 2007
  * plasma ini pake sistem teranavbar
  * konsekuensi pake sistem teranavbar kalo ada penambahan dokter 
  * maka urutan dokter nya akan tidak pasti
*/
loadClass('dateparse');
class Paket extends Patient
{
  var $modname = 'Paket';
	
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
	} /*}}}*/
	
	function sub_paket($base)
	{
		$tpl = $base->getMessagePage($this->get_paket($base));
    	$this->tpl = $tpl;	
	}
	
	function get_paket($base)
	{
		$fgid = $this->get_var('fgid');
		$is_jalan = $this->get_var('is_jalan');
        $key = $this->get_var('key');
		
		$tpl = $base->_get_tpl('patient_paket.html');		
    	$tpl->defineDynamicBlock('row');
		#$base->db->debug = true;
		
        if($key) $sql_add .= " and upper(a.paket_nama) like upper('%{$key}%') ";
					
		$sql = "select a.prid,a.paket_nama, a.is_askes,a.is_sub_paket
						from paket_rawat a 
						where 1=1 ".$sql_add." AND DATE(now()) BETWEEN period_from AND period_to
						ORDER BY a.paket_nama";		
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign('row',$base->getLang('<tr><td colspan="2" align="center"><font color="red">Tidak Ada Data</font></td></tr>'));
		} else {
			while(!$rs->EOF) 
			{												
				$tpl->assignDynamic('row', array(
					'ptiid'		=>	$rs->fields['prid'],
					'VPaket'		=>	$rs->fields['paket_nama'],
				));
					
				$tpl->parseConcatDynamic('row');
				
				$lasttipe = $rs->fields['is_askes'];
				$rs->moveNext();
			}
		}
		
		$maxelement = $base->dbGetOne('select count(a.paket_id)	from paket_list a where a.is_delete = false');
		
		$tpl->assign(array(
			'Paket'	=>	$base->getlang('Pilih Paket'),
			'TUTUP'	=>	$base->getlang('Tutup'),
			'MAXELEMENT'	=>	$maxelement,
            'vkey' => $key,
            'Cari' => $base->getLang('Cari'),
            'Cari Paket' => $base->getLang('Cari Paket'),
		));
		
		return $tpl->parsedPage();
	}
	
	function get_paket_ORGMarch312009($base)
	{
		$tpl = $base->_get_tpl('patient_paket.html');		
    	$tpl->defineDynamicBlock('row');
		$sql = "
				select a.ptiid,a.tdkname
				from poly_tdk_list a 
					 inner join poly_tdk_sub b on (b.ptsid=a.ptsid)
				where b.did=0
				";		
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$tpl->assign('row',$base->getLang('Tidak Ada Data'));
		} else {
			while(!$rs->EOF) {								
				$tpl->assignDynamic('row', array(
					'ptiid'		=>	$rs->fields['ptiid'],
					'VPaket'		=>	$rs->fields['tdkname'],
				));
					
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$maxelement = $base->dbGetOne('select count(a.ptiid) 
		from poly_tdk_list a 
			 inner join poly_tdk_sub b on (b.ptsid=a.ptsid)
		where b.did=0');
		
		$tpl->assign(array(
			'Paket'	=>	$base->getlang('Paket'),
			'TUTUP'	=>	$base->getlang('Tutup'),
			'MAXELEMENT'	=>	$maxelement
		));
		
		return $tpl->parsedPage();
	}
	
}
?>
