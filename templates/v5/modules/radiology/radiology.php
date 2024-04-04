<?php

  include(dirname(__FILE__)."/../tera.php");
	
	class radiology extends tera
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

    function sub_apiGetParamRad(&$base)
    {
      //$base->db->debug = true;
      # validate_token();
      $param = '%' . $this->get_var('param') . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';

      $q = "SELECT a.rsid as id, a.jenis_periksa as value
            FROM radiologi_setup a
            WHERE LOWER(jenis_periksa) LIKE lower(?)
            ORDER BY a.jenis_periksa";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $r = $base->db->Execute($q, array($param));
      $data = array();
      while( !$r->EOF)
      {
        $data[] = $r->fields;
        $r->moveNext();
      }

      if ($this->get_var('q') == '')
        die(json_encode($data));
      else //versi lama
      {
        foreach ($data as $k=>$v) 
        {
          echo $v['value'] . '|' . $v['id'] . "\n";
        }
        exit;
      }
    }
  }

  auto_exec(__FILE__);
