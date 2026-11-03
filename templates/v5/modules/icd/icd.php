<?php

  include(dirname(__FILE__)."/../tera.php");
	
	class icd extends tera
	{
		
		function __construct(&$base)
		{
      $this->tera($base);
		}

  	function run(&$base)
  	{
  		check_login($base);

      $base->dbsetMode(ADODB_FETCH_ASSOC);

			$submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
      {
        $func = "sub_{$submenu}";
        $this->$func($base);
      }
      else 
				die(json_encode(array('success'=>false)));
  	}

    function sub_apiGetIcd($base)
    {
      validate_token();

      # $base->db->debug = true;

      $param = strtolower($this->get_var('param'));

      $mdl = $this->get_var('mdl','ICD10'); # myTask : ICD 9 CM di Laporan Operasi

      $data = array();

      if ( $param )
      {
        # myTask : ICD 9 CM di Laporan Operasi
        if ( $mdl == 'ICD9' )
        {
          $q = "SELECT a.aui as id, COALESCE(a.code, '') || ' - ' || COALESCE(a.str, '') as value, snomedct_procedure_code as kode_procedure
                FROM icd9_rel a 
                  LEFT JOIN icd9 b ON (a.aui = b.paui)
                WHERE b.paui IS NULL --and substr(a.code,1,1) IN ('0','1','2','3','4','5','6','7','8','9')
                  AND (lower(a.str) LIKE lower('%".$param."%') OR lower(a.code) LIKE lower('%".$param."%')) AND a.is_aktif = 't' AND a.icd9_2010 = 't'";
        }
        else
        {
          $q = "SELECT icdid as id, kode || ' ' || nama as value
                FROM icd10
                WHERE 1 = 1 AND (LOWER(kode) LIKE '%$param%' OR LOWER(nama) LIKE '%$param%') AND is_aktif = 't' AND icd2010 = 't'";
        }
        
        $r = $base->db->Execute($q);

        while ( !$r->EOF )
        {
          $data[] = $r->fields;
          $r->moveNext();
        }

        die(json_encode($data));
      }
      else
      {
        die(json_encode(array('success'=>false)));
      }
    }
  }

  auto_exec(__FILE__);
