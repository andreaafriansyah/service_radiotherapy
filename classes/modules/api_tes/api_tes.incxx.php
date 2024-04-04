<?php

# function untuk testing api (webservice) sim rs ayani

class api_tes extends Modules
{
	
    var $modname = "api_tes";

	function api_tes ( &$base, $submenu="" ) {
		if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        };
	    
	    $this->modules();

	    if (method_exists($this,"sub_$submenu")) {
	    	$func = "sub_$submenu";
	    	$this->$func($base);
	    }

	    return $this;
	}

	function sub_api_tes($base){
		$tpl = $base->_get_tpl('api_tes.html');

		$dokter = $base->dbQuery("SELECT name_real, UPPER(name_real) FROM person WHERE is_doctor is true ORDER BY name_real");
		$cbdokter = $dokter->getMenu2('dokter', $this->get_var('dokter'), true, false, 0, 'class="form-control"');

		$poli = $base->dbQuery("SELECT name_short,UPPER(name_short) FROM department WHERE did NOT IN (384,43,374,323,376,377,378,375) GROUP BY name_short,did ORDER BY name_short");
		$cbpoli = $poli->getMenu2('klinik', $this->get_var('klinik'), true, false, 0, 'class="form-control"');
		
		$hari = $base->dbQuery("SELECT 'SENIN' as hari , 'SENIN' as id UNION ALL
								SELECT 'SELASA' as hari, 'SELASA' as id UNION ALL
								SELECT 'RABU' as hari, 'RABU' as id UNION ALL
								SELECT 'KAMIS' as hari , 'KAMIS' as id UNION ALL
								SELECT 'JUMAT' as hari, 'JUMAT' as id UNION ALL
								SELECT 'SABTU' as hari, 'SABTU' as id UNION ALL
								SELECT 'MINGGU' as hari, 'MINGGU' as id ");
		$cbhari = $hari->getMenu2('hari', $this->get_var('hari'), true, false, 0, 'class="form-control"');

		$tpl->assign(array(
			'cbdokter' => $cbdokter,
			'cbpoli' => $cbpoli,
			'cbhari' => $cbhari,
		));		
		
		$this->tpl = $tpl;
	}

}

?>
