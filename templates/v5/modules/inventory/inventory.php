<?php

  // include(dirname(__FILE__)."/../tera.php");
  require_once(dirname(__FILE__)."/../tera.php");

  class inventory extends tera
  {

    function __construct(&$base)
    {
          $this->tera($base);
    }

      function sub_index (&$base)/*{{{*/
      {
        $tpl = $base->_get_tpl('modules/inventory/inventory.html');
        $tpl->echoParsedPage();
      }/*}}}*/

      function run(&$base)
      {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_{$submenu}") && (!eregi('controller',$submenu)))
        {
              $func = "sub_{$submenu}";
              $this->$func($base);
        }
        else
              $this->sub_index($base);
      }

      function sub_apiGetItemName(&$base)
      {
        validate_token();
        //$base->db->debug = true;
        $nama_kode= '%'.$this->get_var('nama_kode') . '%';
        $kel_brg = $this->get_var('kel_brg');
        if ($kel_brg == 'resep') //spesial
        {
          $addsql = " AND a.kel_brg IN ('OBAT','ALAT KESEHATAN')";
          $param = array($nama_kode);
        }
        elseif ($kel_brg != '')
        {
          $addsql = ' AND a.kel_brg=?';
          $param = array($nama_kode, $kel_brg);
        }
        else
        {
          $addsql = '';
          $param = array($nama_kode);
        }

        $sql = "SELECT a.kode_brg AS id, a.nama_brg AS value FROM mst_barang a
          WHERE lower(a.kode_brg||a.nama_brg) LIKE lower(?)
          $addsql
          ORDER BY nama_brg";
        //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rs = $base->db->Execute($sql, $param);
        $data = array();
        while (!$rs->EOF)
        {
          $data[] = $rs->fields;
          $rs->moveNext();
        }

        die(json_encode($data));
      }

  }

  auto_exec(__FILE__);

