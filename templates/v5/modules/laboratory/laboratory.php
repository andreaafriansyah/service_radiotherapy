<?php

  include(dirname(__FILE__)."/../tera.php");
	
	class laboratory extends tera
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

    function sub_apiGetParamLab($base)
    {
      # validate_token();
      $param = '%' . strtolower($this->get_var('param')) . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';
      $q = "SELECT b.lpid as id, COALESCE(a.lpgrname,'Undefined') || ' : ' || b.lpname as value
            FROM lab_paramgroup a
              INNER JOIN laboratory_param b ON b.lpgid = a.lpgid
            WHERE b.is_active IS TRUE AND (LOWER(a.lpgrname) LIKE ? OR LOWER(b.lpname) LIKE ?)";
      $r = $base->db->Execute($q, array($param, $param));

      $data = array();

      while( !$r->EOF )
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
