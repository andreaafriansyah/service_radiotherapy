<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
class Pgmonitorv2 extends Modules
{
  var $tpl     = "";
  var $modname = "Master Data";
	var $errmsg  = "";
  //luki: ini untuk bisa nge kill, harus dibuat dulu superuser nya!!!
  var $superuser_user = "terakorp";
  var $superuser_pass = "c!k@rangDB#2024";

  //parameter 'base' is a caller class that extends base class
  function pgmonitorv2(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("pgmonitorv2: base class not loaded");

    //run parent's constructor
    $this->Modules();

    //only for admin
    if ($this->S['userdata']->is_admin != 't')
    {
      die('pgmonitorv2: Admin privs needed.');
    }


    //ganti user jadi superdb
    $orig_db = $base->db;
    $superdb = &ADONewConnection($base->kcfg['dbtype']);
      if ($base->kcfg['dbport']=='')
      {
        //$superdb->Connect($base->kcfg['dbhost'], $base->kcfg['dbuser'], $base->kcfg['dbpass'], $base->kcfg['dbname']);
	$superdb->Connect($base->kcfg['dbhost'], $this->superuser_user, $this->superuser_pass, $base->kcfg['dbname']);
      }
      else //special port ...
      {
        $superdb->Connect('host='.$base->kcfg['dbhost'].' port='.$base->kcfg['dbport'].' dbname='.$base->kcfg['dbname'].' user='.$this->superuser_user.' password='.$this->superuser_pass);
      }
    $base->db = $superdb;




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
//  	$base->db->debug =true;
    $tpl = $base->_get_tpl('one_var.html');
		$mod = $this->get_var('mod');
    $jeda = $this->get_var('jeda',11);
    $now = date('H:i:s');
    $top = array();$tops = '';
    $tops .= "==============================TOP RESULT (DB)============================\n";
    //luki: read remote
    $handle = fopen("http://".$base->kcfg['dbhost']."/top.php", "rb");
    if (FALSE === $handle) {
          exit("Failed to open stream to URL");
    }

    //while (!feof($handle)) {
    //      $tops .= fread($handle, 8192);
    //}
    $tops .= stream_get_contents($handle);
    fclose($handle);
    //cari pid postgres yg exists di top
    $pids = array();
    $pidlines = explode("\n", $tops);
    foreach ($pidlines as $pk=>$pv)
    {
      $pid = preg_split('/ +/', $pv, null, PREG_SPLIT_NO_EMPTY);
      if ($pid[1] == 'postgres')
      {
        $pids[$pid[0]] = $pid[8];
      }
    }

    //exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    //foreach ($top as $k=>$v) $tops .= $v ."\n";

    $tops .= "\n==============================PS RESULT============================\n";
    $top = array();
    exec('ps -ax -k-pcpu -o pid,user,pcpu,%mem,cmd 2>/dev/null|head -n 40',$top);
    foreach ($top as $k=>$v) $tops .= substr($v,0,90) ."\n";
    //
    $top = array();
    $tops .= "\n==============================TOP RESULT (WEB)============================\n";
    exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    foreach ($top as $k=>$v) $tops .= $v ."\n";

    //locks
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
     $rs = $base->dbquery($sql);
     $locks = "<div class=\"listing\">
       <table border=1><tr><td>blocked_pid</td><td>blocking_pid</td><td>blocked_statement</td><td>current_statement_in_blocking_process</td></tr>\n";
     $blocking_pids = array();
     while (!$rs->EOF)
     {
       $locks .= "<tr><td>{$rs->fields['blocked_pid']}</td><td>{$rs->fields['blocking_pid']}</td><td>{$rs->fields['blocked_statement']}</td><td>{$rs->fields['current_statement_in_blocking_process']}</td></tr>\n";
       $blocking_pids[$rs->fields['blocking_pid']] = 'yes';
       $rs->moveNext();
     }
     
     $locks .= "</table>\n</div>\n";

    //
    $sql = "SELECT (NOW()-query_start) as waktu,query  AS current_query,pid as procpid,* FROM pg_stat_activity a ORDER BY current_query  DESC,waktu DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="listing">
      <table border=1><tr><td>PID</td><td>CMD</td><td>IP</td><td>TIME</td><td>DB</td><td>USER</td><td>STATE</td><td>QUERY</td></tr>';
    while (!$rs->EOF)
    {
      $color = '';
      $color2 = '';
      $color3 = '';
      $color4 = '';
      if ($pids[$rs->fields['procpid']] != '') $color = 'bgcolor="#9e9edd"';
      $color2 = '';
      if (@intval($pids[$rs->fields['procpid']]) > 85) //CPU RESOURCE
      {
        $color2 = 'bgcolor="#55CF55"'; //biasa
        $color = $color2;
      }
      //bila query berat / lamaa dlm detik
      $waktu = explode(':',$rs->fields['waktu']);
      $detik = (@intval($waktu[0])*60*60) + (@intval($waktu[1])*60) + (@intval($waktu[2])); 
      
      if (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) && ($blocking_pids[$rs->fields['procpid']] != '')) //lola & ngeblock pid lain
      {
        $color2 = 'bgcolor="#CC4141"'; //lola & ngeblock
        $color = $color2;
        $color3 = $color2;
        $color4 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($blocking_pids[$rs->fields['procpid']] != '')) //ngeblock pid lain
      {
        $color2 = 'bgcolor="#f57306"';
        $color = $color2;
        $color3 = $color2;
        $color4 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) && (@intval($pids[$rs->fields['procpid']]) > 15)) //lola dan > 15%
      {
        $color2 = 'bgcolor="#CC8989"'; //lola
        $color = $color2;
        $color3 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) ) //lola saja
      {
        $color2 = 'bgcolor="#ffffff"'; //lola
        $color = 'bgcolor="#998989"';
        $color3 = $color2;
      }

      if ($_SESSION['userdata']->pid == 1)
        $proses_kill = "<a href='?mod={$mod}&cmd=kill_pid&pid={$rs->fields['procpid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a>";
      else
        $proses_kill = "&nbsp;";

      $stat .= "<tr><td $color>{$rs->fields['procpid']}</td><td $color4>$proses_kill</td><td>{$rs->fields['client_addr']}</td><td $color3 >{$rs->fields['waktu']}</td><td>{$rs->fields['datname']}</td><td>{$rs->fields['usename']}</td><td>{$rs->fields['state']}</td><td $color2><pre>".htmlentities($rs->fields['current_query'])."</pre></td></tr>\n";
      $rs->moveNext();
    }
    $stat .= "</table></div>";

   $sql = "
   select pid, usename, 
    age(now(), a.query_start) AS \"age\",
    wait_event, wait_event_type,
    pg_blocking_pids(pid) as blocked_by,
    a.query 
    from pg_stat_activity a
    where cardinality(pg_blocking_pids(pid)) > 0
    order by age(query_start, clock_timestamp())
	";
   $rs = $base->dbquery($sql);
   $locks2 = "<div class=\"listing\">
	   <table border=1><tr><td>pid</td><td>usename</td><td>Age</td><td>wait_event</td><td>wait_event_type</td><td>blocked by</td><td>query</td></tr>\n";
   while (!$rs->EOF)
   {
	   $locks2 .= "<tr><td>{$rs->fields['pid']}</td><td>{$rs->fields['usename']}</td><td>{$rs->fields['age']}</td><td>{$rs->fields['wait_event']}</td><td>{$rs->fields['wait_event_type']}</td><td>{$rs->fields['blocked_by']}</td><td>{$rs->fields['query']}</td></tr>\n";
	   $rs->moveNext();
   }
   $locks2 .= "</table>\n</div>\n";


    $ref = "<META http-equiv=\"refresh\" content=\"$jeda;URL=?mod={$mod}&cmd=monitor&jeda=$jeda\">";
    if ($this->get_var('stop') != '') $ref = '';


    $tpl->Assign('ONE',"
        $ref
        <br>
        <table>
        <tr>
        <td>
        <form action='' method='GET'>
        <b>MONITORINGv2 </b> Time: $now<br>
        <input type=hidden name='mod' value='{$mod}'>
        <input type=hidden name='cmd' value='monitor'>
        Interval: <input type=text name='jeda' value='$jeda'><br>
        <input type=submit name='submit' value='START & Update Interval'>
        <input type=submit name='stop' value='STOP'>
        </form>
        </td>
        <td>
        <table>
        <tr><td bgcolor=\"#9e9edd\">Query sedang berjalan normal</td></tr>
        <tr><td bgcolor=\"#55CF55\">Query sedang berjalan normal dgn CPU resource &gt; 85%</td></tr>
        <tr><td bgcolor=\"#CC8989\">Query berjalan lebih dari 10 detik dan resource > 15%</td></tr>
        <tr><td bgcolor=\"#998989\">Query berjalan lebih dari 10 detik</td></tr>
        <tr><td bgcolor=\"#f57306\">Query nge block query lainnya</td></tr>
        <tr><td bgcolor=\"#CC4141\">Query berjalan lebih dari 10 detik dan nge block query lainnya</td></tr>
        </table>
        </td>
        </tr>
        </table>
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
    $pid = intval($this->get_var('pid'));
    $sql = "SELECT pg_cancel_backend($pid) AS res";
    $rs = $base->dbquery($sql);
    //if ($rs->fields['res'] == 'f')
    if ('f' == 'f') // temporary
    {
      $sql = "SELECT pg_terminate_backend($pid) AS res";
      $rs = $base->dbquery($sql);
    }
    die( "<script>alert('proses killed');window.close();</script>");
  }/*}}}*/

  function sub_monitor_db_from_webserver ($base)/*{{{*/
  {
//  	$base->db->debug =true;
    //IP WHITELIST !!
    if ($_SERVER['REMOTE_ADDR'] != '127.0.0.1')
    {
      die('please use monitoring');
    }
    $tpl = $base->_get_tpl('one_var.html');
    $now = date('H:i:s');
    $top = array();$tops = '';
    //
    $sql = "SELECT (NOW()-query_start) as waktu,query  AS current_query,pid as procpid,* FROM pg_stat_activity a ORDER BY current_query  DESC,waktu DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="listing">
      <table border=1><tr><td>PID</td><td>CMD</td><td>IP</td><td>TIME</td><td>DB</td><td>QUERY</td></tr>';
    while (!$rs->EOF)
    {
      $stat .= "<tr><td>{$rs->fields['procpid']}</td><td><a href='?mod=pgmonitorv2&cmd=kill_pid&pid={$rs->fields['procpid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a></td><td>{$rs->fields['client_addr']}</td><td>{$rs->fields['waktu']}</td><td>{$rs->fields['datname']}</td><td><pre>".htmlentities($rs->fields['current_query'])."</pre></td></tr>\n";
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


   $tpl->Assign('ONE',"
        <b>MONITORING ".$_SERVER['REMOTE_ADDR']."</b> Time: $now<br>
        <br>
$stat
        <br>
		$locks
		<br>
		$locks2
        ");
    $tpl->echoParsedPage();exit;
    //$this->tpl = $tpl;
  }/*}}}*/


}
?>
