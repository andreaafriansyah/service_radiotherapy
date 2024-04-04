<?php
  
class api_log extends modules
{
    var $tpl   = "";
    var $modname = "api_log";
    var $pesan   = "";
    var $msg     = '';

    function api_log(&$base, $submenu = "")
    {
        if (!defined("BASE_LOADED")) die("api_log: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else htmldie("access_logs: no submenu '$submenu' function");
        return $this;
    }

    function sub_controller($base)
    {
        $submenu = $this->get_var('cmd');
        
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
    }

    function sub_execute($base)
    {

      $limit = $this->get_var('limit', 50);

      $data = $base->dbQuery("SELECT * FROM api_log WHERE status = '0' ORDER BY created_at LIMIT $limit");

      while ( !$data->EOF )
      {
        $endpoint  = $data->fields['endpoint'];
        $json_data = $data->fields['data'];

        $ch = curl_init($endpoint);
          curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
          curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
          curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
          curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                  'Content-Type: application/json',
                  'Content-Length: ' . strlen($json_data))
          );
          $result_app = curl_exec($ch);
          $httpcode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
          curl_close($ch);

          $sql = "UPDATE api_log SET last_executed = 'NOW()', log_response = '$result_app' WHERE id = " . $data->fields['id'];

          if ( $httpcode == 200 )
          {
            $sql = "UPDATE api_log SET status = '1', last_executed = 'NOW()', log_response = '$result_app' WHERE id = " . $data->fields['id'];
          }

          $base->dbQuery($sql);

          $data->moveNext();
      }
    }
}
