<?php

  include(dirname(__FILE__)."/../tera.php");
	
	class tindakan extends tera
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

    function sub_apiGetParamTdk(&$base)
    {
      //$base->db->debug = true;
      # validate_token();
      $param = '%' . $this->get_var('param') . '%';
      if ($param == '%%') $param = '%' . $this->get_var('q') . '%';
      $q = "SELECT a.ptiid as id, d.name_formal || ' - ' || a.tdkname as value
            FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b
              INNER JOIN department d ON d.did = b.did
            WHERE a.ptiid = aa.ptiid AND aa.ptsid = b.ptsid and b.did <> 81 AND a.is_del <> 't' AND LOWER(a.tdkname) LIKE ?
            ORDER BY LOWER(a.tdkname)";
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
