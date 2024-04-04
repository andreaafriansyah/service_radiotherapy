<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
class Pgmonitor extends Modules
{
  var $tpl     = "";
  var $modname = "Master Data";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function pgmonitor(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else die("Tidak Ada...");
  }/*}}}*/


  function sub_monitor ($base)/*{{{*/
  {
    //$base->db->debug =true;
    $tpl = $base->_get_tpl('one_var.html');
    $jeda = $this->get_var('jeda',7);
    $now = date('H:i:s');
    $top = array();$tops = '';
    $tops .= "==============================TOP RESULT (DB)============================\n";
    //luki: read remote
    $handle = fopen($base->kcfg['url']."/top.php", "rb");
    if (FALSE === $handle) {
          exit("Failed to open stream to URL");
    }

    while (!feof($handle)) {
          $tops .= fread($handle, 8192);
    }
    fclose($handle);

    //exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    foreach ($top as $k=>$v) $tops .= $v ."\n";

    $tops .= "\n==============================PS RESULT============================\n";
    $top = array();
    exec('ps -ax -k-pcpu -o pid,user,pcpu,%mem,cmd 2>/dev/null|head -n 40',$top);
    foreach ($top as $k=>$v) $tops .= substr($v,0,90) ."\n";
    //
    $top = array();
    $tops .= "\n==============================TOP RESULT (WEB)============================\n";
    exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    foreach ($top as $k=>$v) $tops .= $v ."\n";
    //
    $sql = "SELECT (NOW()-query_start) as waktu,query AS current_query,pid as procpid,* FROM pg_stat_activity a ORDER BY current_query  DESC,waktu DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="listing">
      <table border=1><tr><td>PID</td><td>CMD</td><td>IP</td><td>TIME</td><td>DB</td><td>QUERY</td></tr>';
    while (!$rs->EOF)
    {
      $stat .= "<tr><td>{$rs->fields['procpid']}</td><td><a href='?mod=pgmonitor&cmd=kill_pid&pid={$rs->fields['procpid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a></td><td>{$rs->fields['client_addr']}</td><td>{$rs->fields['waktu']}</td><td>{$rs->fields['datname']}</td><td><pre>".htmlentities($rs->fields['current_query'])."</pre></td></tr>\n";
      $rs->moveNext();
    }
    $stat .= "</table></div>";
    
    $sql = "SELECT blocked_locks.pid     AS blocked_pid,
         blocked_activity.usename  AS blocked_user,
         blocking_locks.pid     AS blocking_pid,
         blocking_activity.usename AS blocking_user,
         blocked_activity.query    AS blocked_statement,
         blocking_activity.query   AS current_statement_in_blocking_process
   FROM  pg_catalog.pg_locks         blocked_locks
    JOIN pg_catalog.pg_stat_activity blocked_activity  ON blocked_activity.pid = blocked_locks.pid
    JOIN pg_catalog.pg_locks         blocking_locks 
        ON blocking_locks.locktype = blocked_locks.locktype
        AND blocking_locks.DATABASE IS NOT DISTINCT FROM blocked_locks.DATABASE
        AND blocking_locks.relation IS NOT DISTINCT FROM blocked_locks.relation
        AND blocking_locks.page IS NOT DISTINCT FROM blocked_locks.page
        AND blocking_locks.tuple IS NOT DISTINCT FROM blocked_locks.tuple
        AND blocking_locks.virtualxid IS NOT DISTINCT FROM blocked_locks.virtualxid
        AND blocking_locks.transactionid IS NOT DISTINCT FROM blocked_locks.transactionid
        AND blocking_locks.classid IS NOT DISTINCT FROM blocked_locks.classid
        AND blocking_locks.objid IS NOT DISTINCT FROM blocked_locks.objid
        AND blocking_locks.objsubid IS NOT DISTINCT FROM blocked_locks.objsubid
        AND blocking_locks.pid != blocked_locks.pid
 
    JOIN pg_catalog.pg_stat_activity blocking_activity ON blocking_activity.pid = blocking_locks.pid
   WHERE NOT blocked_locks.GRANTED";
/*
    $sql = "SELECT blocked_locks.pid     AS blocked_pid,
         blocked_activity.usename  AS blocked_user,
         blocking_locks.pid     AS blocking_pid,
         blocking_activity.usename AS blocking_user,
         blocked_activity.state    AS blocked_statement,
         blocking_activity.state   AS current_statement_in_blocking_process
   FROM  pg_catalog.pg_locks         blocked_locks
    JOIN pg_catalog.pg_stat_activity blocked_activity  ON blocked_activity.pid = blocked_locks.pid
    JOIN pg_catalog.pg_locks         blocking_locks 
        ON blocking_locks.locktype = blocked_locks.locktype
        AND blocking_locks.DATABASE IS NOT DISTINCT FROM blocked_locks.DATABASE
        AND blocking_locks.relation IS NOT DISTINCT FROM blocked_locks.relation
        AND blocking_locks.page IS NOT DISTINCT FROM blocked_locks.page
        AND blocking_locks.tuple IS NOT DISTINCT FROM blocked_locks.tuple
        AND blocking_locks.virtualxid IS NOT DISTINCT FROM blocked_locks.virtualxid
        AND blocking_locks.transactionid IS NOT DISTINCT FROM blocked_locks.transactionid
        AND blocking_locks.classid IS NOT DISTINCT FROM blocked_locks.classid
        AND blocking_locks.objid IS NOT DISTINCT FROM blocked_locks.objid
        AND blocking_locks.objsubid IS NOT DISTINCT FROM blocked_locks.objsubid
        AND blocking_locks.pid != blocked_locks.pid
 
    JOIN pg_catalog.pg_stat_activity blocking_activity ON blocking_activity.pid = blocking_locks.pid
   WHERE NOT blocked_locks.GRANTED";*/
   $rs = $base->dbquery($sql);
   $locks = "<div class=\"listing\">
     <table border=1><tr><td>blocked_pid</td><td>blocking_pid</td><td>blocked_statement</td><td>current_statement_in_blocking_process</td></tr>\n";
   while (!$rs->EOF)
   {
     $locks .= "<tr><td>{$rs->fields['blocked_pid']}</td><td>{$rs->fields['blocking_pid']}</td><td>{$rs->fields['blocked_statement']}</td><td>{$rs->fields['current_statement_in_blocking_process']}</td></tr>\n";
     $rs->moveNext();
   }
   $locks .= "</table>\n</div>\n";

   $sql = "SELECT distinct on (a.query_start,pid) a.datname,l.GRANTED,a.query,a.query_start,age(now(), a.query_start) AS \"age\",a.pid FROM  pg_stat_activity a
     JOIN pg_locks         l ON l.pid = a.pid
     JOIN pg_class         c ON c.oid = l.relation
    ORDER BY a.query_start
  ";
   $rs = $base->dbquery($sql);
   $locks2 = "<div class=\"listing\">
     <table border=1><tr><td>datname</td><td>GRANTED</td><td>query</td><td>query_start</td><td>AGE</td><td>PID</td></tr>\n";
   while (!$rs->EOF)
   {
     $locks2 .= "<tr><td>{$rs->fields['datname']}</td><td>{$rs->fields['granted']}</td><td>{$rs->fields['query']}</td><td>{$rs->fields['query_start']}</td><td>{$rs->fields['age']}</td><td>{$rs->fields['pid']}</td></tr>\n";
     $rs->moveNext();
   }
   $locks2 .= "</table>\n</div>\n";


    $ref = "<META http-equiv=\"refresh\" content=\"$jeda;URL=?mod=pgmonitor&cmd=monitor&jeda=$jeda\">";
    if ($this->get_var('stop') != '') $ref = '';


    $tpl->Assign('ONE',"
        $ref
        <br>
        <form action='' method='GET'>
        <b>MONITORING</b> Time: $now<br>
        <input type=hidden name='mod' value='pgmonitor'>
        <input type=hidden name='cmd' value='monitor'>
        Interval: <input type=text name='jeda' value='$jeda'><br>
        <input type=submit name='submit' value='START & Update Interval'>
        <input type=submit name='stop' value='STOP'>
        </form>
        <br>
        <table border=1>
        <tr>
        <td valign=top>
        <pre>
        $tops
        </pre>
        </td>
        <td valign=top>$stat
  <br>
    $locks
    <br>
    $locks2
  </td>
        </tr>
        </table>

        ");
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_kill_pid ($base)/*{{{*/
  {
    $base->db->debug = true;
    $pid = $this->get_var('pid');
    $sql = "SELECT pg_cancel_backend($pid)";
    $base->dbquery($sql);
    die( "<script>alert('proses killed');window.close();</script>");
  }/*}}}*/

}
?>
