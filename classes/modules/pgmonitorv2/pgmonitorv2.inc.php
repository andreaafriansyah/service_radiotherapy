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
  var $superuser_user = "teramedik";
  var $superuser_pass = "DBpass%a85c1";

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
    $show_idle = $this->get_var('show_idle','no');
    $now = date('Y-m-d H:i:s');
    // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
    $top = array();
    $dbtop_raw = '';
    $dbtop_err = '';
    //luki: read remote
    $handle = fopen("http://".$base->kcfg['dbhost']."/top.php", "rb");
    $hasfail = false;
    $pids = array();
    if (FALSE === $handle) {
	  //ngga usah exit
          $dbtop_err = "Failed to open stream to URL: http://".$base->kcfg['dbhost']."/top.php";
          $hasfail = true;
    }

    if (!$hasfail) {
      $dbtop_raw = stream_get_contents($handle);
      fclose($handle);
      //cari pid postgres yg exists di top

      $pidlines = explode("\n", $dbtop_raw);
      foreach ($pidlines as $pk=>$pv)
      {
        $pid = preg_split('/ +/', $pv, null, PREG_SPLIT_NO_EMPTY);
        if ($pid[1] == 'postgres')
        {
          $pids[$pid[0]] = $pid[8];
        }
      }
    }

    //exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    //foreach ($top as $k=>$v) $tops .= $v ."\n";

    $ps_raw = '';
    $top = array();
    $num_apache = 0;
    $num_php = 0;
    $num_postgres = count($pids);
    exec('ps -ax -k-pcpu -o pid,user,pcpu,%mem,cmd 2>/dev/null',$top);
    foreach ($top as $k=>$v) {
      $ps_raw .= substr($v,0,90) ."\n";
      if (eregi('apache',$v)) $num_apache++;
      if (eregi('php',$v)) $num_php++;
    }
    //
    $top = array();
    $webtop_raw = '';
    exec('top -b -n 1 -d 0.5 | head -n 30',$top);
    foreach ($top as $k=>$v) $webtop_raw .= $v ."\n";

    //locks
    /*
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
	*/
    //

    $sql = "SELECT (NOW()-query_start) as waktu,query  AS current_query,pid as procpid,* FROM pg_stat_activity a ORDER BY (case when state='idle' then 1 else 0 end), waktu  DESC,current_query DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="pgm-tablewrap">
      <table class="pgm-table pgm-activity">
      <thead><tr><th style="width:70px;">PID</th><th style="width:110px;">STATUS</th><th style="width:110px;">TIME</th><th style="width:110px;">IP</th><th style="width:120px;">DB</th><th>QUERY</th><th style="width:60px;">AKSI</th></tr></thead>
      <tbody>';
    $num_idle = 0;
    $num_active = 0;
    $num_rows = 0;
    while (!$rs->EOF)
    {
      // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] END
      if ($rs->fields['state'] == 'idle') {
        $num_idle++;
        if ($show_idle != 'yes') {
          $rs->moveNext();
          continue;
        }
      } else if ($rs->fields['state'] == 'active') {
        $num_active++;
      }

      // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START

      $color = '';
      $color2 = '';
      $color3 = '';
      $color4 = '';
      if ($pids[$rs->fields['procpid']] != '') $color = 'lvl-run';
      $color2 = '';
      if (@intval($pids[$rs->fields['procpid']]) > 85) //CPU RESOURCE
      {
	$color2 = 'lvl-cpu'; //biasa
        $color = $color2;
      }
      //bila query berat / lamaa dlm detik
      $waktu = explode(':',$rs->fields['waktu']);
      $detik = (@intval($waktu[0])*60*60) + (@intval($waktu[1])*60) + (@intval($waktu[2])); 
      
      if (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) && ($blocking_pids[$rs->fields['procpid']] != '')) //lola & ngeblock pid lain
      {
	$color2 = 'lvl-slowblock'; //lola & ngeblock
        $color = $color2;
        $color3 = $color2;
        $color4 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($blocking_pids[$rs->fields['procpid']] != '')) //ngeblock pid lain
      {
	$color2 = 'lvl-block';
        $color = $color2;
        $color3 = $color2;
        $color4 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) && (@intval($pids[$rs->fields['procpid']]) > 15)) //lola dan > 15%
      {
	$color2 = 'lvl-slowres'; //lola
        $color = $color2;
        $color3 = $color2;
      }
      elseif (($pids[$rs->fields['procpid']] != '') && ($detik >= 10) && ($rs->fields['state'] == 'active') ) //lola saja
      {
	$color2 = 'lvl-plain'; //lola
        $color = 'lvl-slow';
        $color3 = $color2;
      }

      $num_rows++;
      $st = $rs->fields['state'];
      $stclass = 'st-other';
      if ($st == 'active') $stclass = 'st-active';
      elseif ($st == 'idle') $stclass = 'st-idle';
      elseif ($st == 'idle in transaction') $stclass = 'st-idletx';
      $cpupct = ($pids[$rs->fields['procpid']] != '') ? ' <span class="pgm-cpu" title="CPU %">'.htmlentities($pids[$rs->fields['procpid']]).'%</span>' : '';
      $ipval  = ($rs->fields['client_addr'] != '') ? htmlentities($rs->fields['client_addr']) : '<span class="pgm-muted">local</span>';
      $qtxt   = trim($rs->fields['current_query']);
      if ($qtxt == '') $qtxt = '-';

      if ($_SESSION['userdata']->pid == 1)
        $proses_kill = "<a href='?mod={$mod}&cmd=kill_pid&pid={$rs->fields['procpid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a>";
      else
        $proses_kill = "&nbsp;";

      $stat .= "<tr>"
             . "<td class=\"pgm-pid {$color}\"><b>{$rs->fields['procpid']}</b>{$cpupct}</td>"
             . "<td><span class=\"pgm-badge {$stclass}\">".htmlentities($st)."</span></td>"
             . "<td class=\"pgm-time {$color3}\">{$rs->fields['waktu']}</td>"
             . "<td class=\"pgm-ip\">{$ipval}</td>"
             . "<td>".htmlentities($rs->fields['datname'])."</td>"
             . "<td class=\"{$color2}\"><div class=\"pgm-qwrap\"><button type=\"button\" class=\"pgm-copybtn pgm-noprint\" onclick=\"pgmCopyQuery(this)\" title=\"Salin query\">Copy</button><pre class=\"pgm-query\">".htmlentities($qtxt)."</pre></div></td>"
             . "<td class=\"pgm-act pgm-noprint {$color4}\"><a class=\"pgm-kill\" href='?mod=pgmonitorv2&cmd=kill_pid&pid={$rs->fields['procpid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a></td>"
             . "</tr>\n";
      $rs->moveNext();
    }
    if ($num_rows == 0)
    {
      $stat .= "<tr><td colspan='7' class='pgm-empty'>Tidak ada koneksi yang ditampilkan.</td></tr>";
    }
    $stat .= "</tbody></table></div>";

    /*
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
   */

    $lockdata = $this->getPostgresqlLocks($base);
   $locks3 = $this->formatPostgresqlLockSection($lockdata);
   $webdata = $this->getWebConnectionStats();
   $cpu_core = $this->getCpuCoreCount(); // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI]
   $webtxt = "";
   foreach ($webdata['by_state'] as $state => $count) {
    if ($state == 'LISTEN') continue;
    if ($webtxt != "") $webtxt .= ", ";
     $webtxt  .= "$state = $count";
   }

    $ref = "<META http-equiv=\"refresh\" content=\"$jeda;URL=?mod={$mod}&cmd=monitor&jeda=$jeda\">";
    if ($this->get_var('stop') != '') $ref = '';

    if ($show_idle == 'yes') $cekyes = 'checked'; else $cekyes = '';

    // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
    $num_block = (isset($lockdata['blocking_chains']) && is_array($lockdata['blocking_chains'])) ? count($lockdata['blocking_chains']) : 0;
    $num_web   = isset($webdata['total']) ? $webdata['total'] : 0;
    if ($webtxt == '') $webtxt = '-';

    if ($ref == '') {
      $livepill = "<span class='pgm-pill pgm-pill-off'>&#9632; AUTO REFRESH OFF</span>";
    } else {
      $livepill = "<span class='pgm-pill pgm-pill-on'>&#9679; LIVE &middot; tiap {$jeda} detik</span>";
    }

    if ($num_block > 0) {
      $blockcard = "<div class='pgm-card pgm-card-danger'><div class='pgm-card-num'>{$num_block}</div><div class='pgm-card-lbl'>Blocking Chain</div><div class='pgm-card-sub'>perlu ditindak</div></div>";
    } else {
      $blockcard = "<div class='pgm-card pgm-card-ok'><div class='pgm-card-num'>0</div><div class='pgm-card-lbl'>Blocking Chain</div><div class='pgm-card-sub'>aman</div></div>";
    }

    if ($dbtop_err != '') {
      $dbtop_panel = "<div class='pgm-alert'>".htmlentities($dbtop_err)."</div>";
    } else {
      $dbtop_panel = $this->renderTopSection($dbtop_raw, null);
    }
    $webtop_panel = $this->renderTopSection($webtop_raw, $cpu_core);
    $ps_panel     = $this->renderPsSection($ps_raw);

    $cpucore_val = ($cpu_core > 0) ? $cpu_core : 'N/A';
    $cpucard = "<div class='pgm-card'><div class='pgm-card-num'>{$cpucore_val}</div><div class='pgm-card-lbl'>CPU Core (Web)</div><div class='pgm-card-sub'>acuan load average</div></div>";
    $cpuhint = ($cpu_core > 0)
      ? "<span class='pgm-hint'>CPU Core Web Server: <b>{$cpu_core}</b> &mdash; load average pada baris \"load average:\" di bawah idealnya di bawah angka ini</span>"
      : "<span class='pgm-hint'>Jumlah CPU core web server tidak terdeteksi</span>";

    $css = $this->pgmonitorStyle();

    $tpl->Assign('ONE',"
        $ref
        $css
        <div class='pgm'>

          <div class='pgm-head'>
            <div class='pgm-head-title'>
              <span class='pgm-h1'>PostgreSQL Monitor</span>
              <span class='pgm-ver'>v2</span>
              $livepill
            </div>
            <div class='pgm-clock'>$now</div>
          </div>

          <form action='' method='GET' class='pgm-toolbar'>
            <input type=hidden name='mod' value='pgmonitorv2'>
            <input type=hidden name='cmd' value='monitor'>
            <label class='pgm-lbl'>Interval refresh</label>
            <input type=text name='jeda' value='$jeda' class='pgm-input'>
            <span class='pgm-unit'>detik</span>
            <label class='pgm-check'><input type=checkbox name='show_idle' value='yes' {$cekyes}> Tampilkan koneksi idle</label>
            <span class='pgm-spacer'></span>
            <input type=submit name='submit' class='pgm-btn pgm-btn-primary' value='Start / Update'>
            <input type=submit name='stop' class='pgm-btn' value='Stop'>
            <input type=button class='pgm-btn pgm-btn-capture pgm-noprint' value='Capture (Print / Save PDF)' onclick='pgmCapture()'>
          </form>

          <div class='pgm-columns'>

            <div class='pgm-col-left'>
              <div class='pgm-panel'>
                <div class='pgm-panel-head'>Resource Server<br>$cpuhint</div>
                <div class='pgm-panel-body'>
                  <details class='pgm-acc' open>
                    <summary>TOP &mdash; Server Database</summary>
                    <div class='pgm-acc-body'>$dbtop_panel</div>
                  </details>
                  <details class='pgm-acc' open>
                    <summary>TOP &mdash; Server Web</summary>
                    <div class='pgm-acc-body'>$webtop_panel</div>
                  </details>
                  <details class='pgm-acc' open>
                    <summary>PS &mdash; Server Web <span class='pgm-hint'>( Apache: $num_apache &middot; PHP: $num_php &middot; Web: $webtxt )</span></summary>
                    <div class='pgm-acc-body'>$ps_panel</div>
                  </details>
                </div>
              </div>
            </div>

            <div class='pgm-col-right'>

              <div class='pgm-cards'>
                <div class='pgm-card'><div class='pgm-card-num'>$num_postgres</div><div class='pgm-card-lbl'>PostgreSQL Proses</div><div class='pgm-card-sub'>terdeteksi di server DB</div></div>
                <div class='pgm-card'><div class='pgm-card-num'>$num_active</div><div class='pgm-card-lbl'>Koneksi Active</div><div class='pgm-card-sub'>sedang eksekusi query</div></div>
                <div class='pgm-card'><div class='pgm-card-num'>$num_idle</div><div class='pgm-card-lbl'>Koneksi Idle</div><div class='pgm-card-sub'>menganggur</div></div>
                $blockcard
                <div class='pgm-card'><div class='pgm-card-num'>$num_apache</div><div class='pgm-card-lbl'>Proses Apache</div><div class='pgm-card-sub'>$num_web koneksi web</div></div>
                $cpucard
              </div>

              <div class='pgm-legend'>
                <span class='pgm-legend-title'>Keterangan warna:</span>
                <span class='pgm-chip lvl-run'>Query berjalan normal</span>
                <span class='pgm-chip lvl-cpu'>Normal, CPU &gt; 85%</span>
                <span class='pgm-chip lvl-slowres'>&gt; 10 detik &amp; resource &gt; 15%</span>
                <span class='pgm-chip lvl-slow'>&gt; 10 detik</span>
                <span class='pgm-chip lvl-block'>Memblokir query lain</span>
                <span class='pgm-chip lvl-slowblock'>&gt; 10 detik &amp; memblokir</span>
              </div>

              <div class='pgm-panel'>
                <div class='pgm-panel-head'>Aktivitas Koneksi PostgreSQL <span class='pgm-count'>$num_rows baris</span></div>
                <div class='pgm-panel-body pgm-panel-flush'>$stat</div>
              </div>

              $locks3

            </div>

          </div>

        </div>
        <script>
        function pgmCapture(){
          var accs = document.querySelectorAll('.pgm-acc');
          var prevOpen = [];
          accs.forEach(function(d){ prevOpen.push(d.open); d.open = true; });
          window.__pgmPrevAcc = prevOpen;
          window.print();
        }
        window.addEventListener('afterprint', function(){
          if (!window.__pgmPrevAcc) return;
          var accs = document.querySelectorAll('.pgm-acc');
          accs.forEach(function(d, i){ d.open = window.__pgmPrevAcc[i]; });
          window.__pgmPrevAcc = null;
        });

        function pgmFallbackCopy(text, onOk){
          var ta = document.createElement('textarea');
          ta.value = text;
          ta.style.position = 'fixed';
          ta.style.top = '-1000px';
          document.body.appendChild(ta);
          ta.focus(); ta.select();
          try { document.execCommand('copy'); onOk(); } catch (e) {}
          document.body.removeChild(ta);
        }
        function pgmCopyQuery(btn){
          var pre = btn.nextElementSibling;
          if (!pre) return;
          var text = pre.textContent;
          var label = btn.textContent;
          var onOk = function(){
            btn.textContent = 'Copied!';
            btn.classList.add('pgm-copied');
            setTimeout(function(){ btn.textContent = label; btn.classList.remove('pgm-copied'); }, 1200);
          };
          if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(onOk, function(){ pgmFallbackCopy(text, onOk); });
          } else {
            pgmFallbackCopy(text, onOk);
          }
        }
        </script>
        ");

    $this->tpl = $tpl;
  }/*}}}*/

  // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
  /**
   * Style khusus halaman monitoring (scoped ke .pgm)
   */
  private function pgmonitorStyle()/*{{{*/
  {
    return "<style>
.pgm { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; font-size: 12px; color: #24303c; padding: 4px 0 24px 0; }
.pgm * { box-sizing: border-box; }

.pgm-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
  background: #1f2d3d; color: #fff; padding: 12px 16px; border-radius: 6px 6px 0 0; }
.pgm-head-title { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.pgm-h1 { font-size: 17px; font-weight: 600; letter-spacing: .3px; }
.pgm-ver { background: rgba(255,255,255,.18); border-radius: 3px; padding: 1px 6px; font-size: 11px; }
.pgm-clock { font-family: Consolas, 'Courier New', monospace; font-size: 13px; color: #d6e2ee; }
.pgm-pill { font-size: 11px; padding: 3px 9px; border-radius: 12px; font-weight: 600; }
.pgm-pill-on { background: #1f8a48; color: #fff; }
.pgm-pill-off { background: #6b7785; color: #fff; }

.pgm-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin: 0;
  background: #eef2f6; border: 1px solid #d3dbe3; border-top: 0; padding: 10px 16px; border-radius: 0 0 6px 6px; }
.pgm-lbl { font-weight: 600; color: #46545f; }
.pgm-input { width: 60px; padding: 5px 7px; border: 1px solid #b9c4cf; border-radius: 3px; font-size: 12px; text-align: center; }
.pgm-unit { color: #6b7785; margin-right: 8px; }
.pgm-check { display: inline-flex; align-items: center; gap: 5px; cursor: pointer; color: #46545f; }
.pgm-spacer { flex: 1; }
.pgm-btn { padding: 6px 14px; border: 1px solid #b9c4cf; background: #fff; color: #35424e;
  border-radius: 3px; cursor: pointer; font-size: 12px; font-weight: 600; }
.pgm-btn:hover { background: #f4f7fa; }
.pgm-btn-primary { background: #2b6cb0; border-color: #2b6cb0; color: #fff; }
.pgm-btn-primary:hover { background: #245a94; }

.pgm-columns { display: flex; align-items: flex-start; gap: 14px; }
.pgm-col-left { flex: 0 0 480px; max-width: 520px; position: sticky; top: 10px; }
.pgm-col-right { flex: 1 1 auto; min-width: 0; }
@media (max-width: 980px) {
  .pgm-columns { flex-direction: column; }
  .pgm-col-left { flex-basis: auto; max-width: none; width: 100%; position: static; }
}

.pgm-cards { display: flex; flex-wrap: wrap; gap: 10px; margin: 14px 0; }
.pgm-card { flex: 1 1 150px; background: #fff; border: 1px solid #d8dee5; border-left: 4px solid #2b6cb0;
  border-radius: 4px; padding: 10px 14px; }
.pgm-card-num { font-size: 24px; font-weight: 700; line-height: 1.1; color: #1f2d3d; }
.pgm-card-lbl { font-size: 12px; font-weight: 600; color: #46545f; margin-top: 2px; }
.pgm-card-sub { font-size: 11px; color: #8a95a1; margin-top: 1px; }
.pgm-card-ok { border-left-color: #1f8a48; }
.pgm-card-ok .pgm-card-num { color: #1f8a48; }
.pgm-card-danger { border-left-color: #c0392b; background: #fdf3f2; }
.pgm-card-danger .pgm-card-num { color: #c0392b; }

.pgm-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 14px;
  background: #fff; border: 1px solid #d8dee5; border-radius: 4px; padding: 9px 12px; }
.pgm-legend-title { font-weight: 600; color: #46545f; margin-right: 4px; }
.pgm-chip { font-size: 11px; padding: 3px 9px; border-radius: 11px; border: 1px solid rgba(0,0,0,.08); }
.pgm-chip-neutral { background: #eef2f6; color: #46545f; border-color: #dbe3ea; }
.pgm-chip-ok      { background: #eef8f1; color: #1f6f3d; border-color: #bfe2cb; }
.pgm-chip-warn    { background: #fff3e0; color: #b3620a; border-color: #f0dcb8; }
.pgm-chip-bad     { background: #fdf3f2; color: #c0392b; border-color: #e3b4ae; }

.pgm-topstats { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 12px 0 12px; background: #fff; }
.pgm-topmeta { padding: 8px 12px 10px 12px; background: #fff; border-bottom: 1px solid #e6ebf0; }
.pgm-topmeta-line { font-size: 11px; color: #6b7785; font-family: Consolas, 'Courier New', monospace;
  padding: 1px 0; white-space: normal; word-break: break-word; }
.pgm-tablewrap-sm { max-height: 320px; }
.pgm-toptable td, .pgm-toptable th { white-space: nowrap; }
.pgm-toptable .pgm-cmd { white-space: normal; word-break: break-word; font-family: Consolas, 'Courier New', monospace; }
.pgm .st-zombie { background: #fdf3f2; color: #c0392b; }

.pgm-panel { background: #fff; border: 1px solid #d8dee5; border-radius: 4px; margin-bottom: 14px; }
.pgm-panel-head { background: #f4f7fa; border-bottom: 1px solid #d8dee5; padding: 9px 14px;
  font-weight: 600; color: #35424e; border-radius: 4px 4px 0 0; }
.pgm-panel-head .pgm-hint { display: inline-block; margin-top: 3px; font-weight: 400; }
.pgm-panel-body { padding: 12px 14px; }
.pgm-panel-flush { padding: 0; }
.pgm-count { float: right; font-weight: 400; font-size: 11px; color: #8a95a1; }
.pgm-hint { font-weight: 400; font-size: 11px; color: #8a95a1; }

.pgm-tablewrap { max-height: 520px; overflow: auto; }
.pgm-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.pgm-table th { position: sticky; top: 0; z-index: 2; background: #35424e; color: #fff;
  text-align: left; padding: 7px 9px; font-weight: 600; font-size: 11px; letter-spacing: .4px; }
.pgm-table td { border-bottom: 1px solid #e6ebf0; padding: 6px 9px; vertical-align: top; }
.pgm-table tbody tr:hover td:not([class*='lvl-']) { background: #f6f9fc; }
.pgm-empty { text-align: center; color: #8a95a1; padding: 22px 0 !important; }

.pgm-pid { font-family: Consolas, 'Courier New', monospace; white-space: nowrap; }
.pgm-cpu { display: inline-block; font-size: 10px; background: #e6ebf0; color: #46545f;
  border-radius: 8px; padding: 1px 5px; margin-left: 3px; }
.pgm-time { font-family: Consolas, 'Courier New', monospace; white-space: nowrap; }
.pgm-ip { font-family: Consolas, 'Courier New', monospace; }
.pgm-muted { color: #a5aeb8; }
.pgm-act { text-align: center; }
.pgm-badge { display: inline-block; font-size: 10px; font-weight: 700; letter-spacing: .3px;
  padding: 2px 7px; border-radius: 10px; white-space: nowrap; }
.pgm .st-active { background: #d6f0de; color: #1f6f3d; }
.pgm .st-idle   { background: #e6ebf0; color: #6b7785; }
.pgm .st-idletx { background: #ffe2c2; color: #a24d06; }
.pgm .st-other  { background: #e6ebf0; color: #46545f; }
.pgm-query { margin: 0; font-family: Consolas, 'Courier New', monospace; font-size: 11px;
  white-space: pre-wrap; word-break: break-word; max-height: 90px; overflow: auto; color: #24303c;
  padding-right: 44px; }
.pgm-qwrap { position: relative; }
.pgm-copybtn { position: absolute; top: 2px; right: 2px; z-index: 1; font-size: 10px; line-height: 1;
  padding: 3px 7px; border: 1px solid #d8dee5; background: #ffffffee; color: #46545f;
  border-radius: 3px; cursor: pointer; }
.pgm-copybtn:hover { background: #eef2f6; }
.pgm-copybtn.pgm-copied { background: #1f8a48; border-color: #1f8a48; color: #fff; }
.pgm-kill { display: inline-block; font-size: 11px; font-weight: 600; text-decoration: none;
  color: #c0392b; border: 1px solid #e3b4ae; background: #fdf3f2; border-radius: 3px; padding: 2px 9px; }
.pgm-kill:hover { background: #c0392b; color: #fff; border-color: #c0392b; }

.pgm .lvl-run       { background: #9e9edd; }
.pgm .lvl-cpu       { background: #55CF55; }
.pgm .lvl-slowres   { background: #CC8989; }
.pgm .lvl-slow      { background: #998989; color: #fff; }
.pgm .lvl-block     { background: #f57306; color: #fff; }
.pgm .lvl-slowblock { background: #CC4141; color: #fff; }
.pgm .lvl-plain     { background: #ffffff; }
.pgm-table tbody tr:hover td.lvl-run,
.pgm-table tbody tr:hover td.lvl-cpu,
.pgm-table tbody tr:hover td.lvl-slowres,
.pgm-table tbody tr:hover td.lvl-slow,
.pgm-table tbody tr:hover td.lvl-block,
.pgm-table tbody tr:hover td.lvl-slowblock,
.pgm-table tbody tr:hover td.lvl-plain { filter: brightness(1.06); }

.pgm-acc { border: 1px solid #e0e6ec; border-radius: 4px; margin-bottom: 8px; }
.pgm-acc > summary { cursor: pointer; padding: 8px 12px; background: #f4f7fa;
  font-weight: 600; color: #35424e; border-radius: 4px; list-style: none; }
.pgm-acc > summary::-webkit-details-marker { display: none; }
.pgm-acc > summary:before { content: '\\25B6'; font-size: 9px; margin-right: 7px; color: #8a95a1; }
.pgm-acc[open] > summary:before { content: '\\25BC'; }
.pgm-acc[open] > summary { border-bottom: 1px solid #e0e6ec; border-radius: 4px 4px 0 0; }
.pgm-acc-body { padding: 0; }
.pgm-pre { margin: 0; background: #1f2d3d; color: #d6e2ee; padding: 12px;
  font-family: Consolas, 'Courier New', monospace; font-size: 11px; line-height: 1.45;
  overflow: auto; max-height: 420px; border-radius: 0 0 4px 4px; }
.pgm-alert { margin: 0; background: #fdf3f2; border: 1px solid #e3b4ae; color: #c0392b;
  padding: 10px 12px; font-weight: 600; border-radius: 0 0 4px 4px; }

.pgm-note { padding: 9px 12px; border-radius: 4px; margin-bottom: 12px; border: 1px solid transparent; }
.pgm-note-ok  { background: #eef8f1; border-color: #bfe2cb; color: #1f6f3d; }
.pgm-note-bad { background: #fdf3f2; border-color: #e3b4ae; color: #a5281a; }
.pgm-subhead { font-weight: 600; color: #35424e; margin: 14px 0 7px 0;
  padding-bottom: 5px; border-bottom: 1px solid #e6ebf0; }
.pgm-grp { text-align: center !important; font-size: 11px; letter-spacing: .5px; }
.pgm-grp-blocker { background: #8e2f24 !important; }
.pgm-grp-blocked { background: #a15a10 !important; }
.pgm-sep { border-left: 2px solid #d8dee5; }
.pgm-mode { font-family: Consolas, 'Courier New', monospace; font-size: 11px; color: #46545f; }
.pgm-code { font-family: Consolas, 'Courier New', monospace; font-size: 11px;
  background: #f1f4f7; border: 1px solid #e0e6ec; border-radius: 3px; padding: 1px 4px;
  display: inline-block; max-width: 100%; word-break: break-word; }
.pgm-strong-bad  { color: #c0392b; font-weight: 700; }
.pgm-strong-warn { color: #b3620a; font-weight: 700; }
.pgm-bad-text  { color: #c0392b; }
.pgm-warn-text { color: #b3620a; }
.pgm-ok-text   { color: #1f6f3d; margin: 0; }
.pgm-row-wait td { background: #fdf3f2; }

.pgm-advice { margin-top: 16px; background: #fffaf0; border: 1px solid #f0dcb8;
  border-left: 4px solid #d98c1f; border-radius: 4px; padding: 12px 14px; }
.pgm-advice-head { font-weight: 700; color: #8a5a0b; margin-bottom: 8px; font-size: 13px; }
.pgm-advice-sub { font-weight: 600; color: #46545f; margin: 12px 0 4px 0; }
.pgm-advice ol, .pgm-advice ul { margin: 0 0 0 18px; padding: 0; }
.pgm-advice li { margin-bottom: 8px; line-height: 1.55; }

.pgm-btn-capture { background: #35424e; border-color: #35424e; color: #fff; }
.pgm-btn-capture:hover { background: #24303c; }

@page { size: landscape; }
@media print {
  .pgm-noprint { display: none !important; }
  .pgm-tablewrap, .pgm-acc-body, .pgm-pre, .pgm-query { max-height: none !important; overflow: visible !important; }
  .pgm-table th { position: static !important; }
  .pgm-acc > summary { cursor: default; }
  .pgm-panel, .pgm-acc { break-inside: avoid; }
  .pgm-columns { flex-direction: column-reverse; }
  .pgm-col-left { position: static; max-width: none; width: 100%; }
}
</style>";
  }/*}}}*/
  // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] END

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

  /**
     * Query PostgreSQL lock status: who blocks whom, full lock chains
     */
    private function getPostgresqlLocks($base) {
        $conn = $base->db->_connectionID;
        if (is_string($conn)) {
            return ['error' => $conn];
        }

        // Full blocking chain: blocker -> victim, with lock type and query for both sides
        $query = "
            SELECT
                bl.pid                          AS blocked_pid,
                bsa.usename                     AS blocked_user,
                bsa.application_name            AS blocked_app,
                bsa.state                       AS blocked_state,
                EXTRACT(EPOCH FROM (now() - bsa.query_start))::int AS blocked_duration_sec,
                bsa.query                       AS blocked_query,
                bl.relation::regclass::text     AS locked_relation,
                bl.locktype                     AS lock_type,
                bl.mode                         AS lock_mode_wanted,
                kl.pid                          AS blocker_pid,
                ksa.usename                     AS blocker_user,
                ksa.application_name            AS blocker_app,
                ksa.state                       AS blocker_state,
                EXTRACT(EPOCH FROM (now() - ksa.query_start))::int AS blocker_duration_sec,
                ksa.query                       AS blocker_query,
                kl.mode                         AS blocker_lock_mode_held
            FROM pg_catalog.pg_locks bl
            JOIN pg_catalog.pg_stat_activity bsa ON bsa.pid = bl.pid
            JOIN pg_catalog.pg_locks kl
                ON kl.transactionid = bl.transactionid
                AND kl.pid <> bl.pid
                AND kl.granted = true
            JOIN pg_catalog.pg_stat_activity ksa ON ksa.pid = kl.pid
            WHERE bl.granted = false
            ORDER BY blocker_duration_sec DESC, blocked_pid
        ";

        $result = pg_query($conn, $query);
        if (!$result) {
            $err = pg_last_error($conn);
            pg_close($conn);
            return ['error' => $err];
        }

        $locks = [];
        while ($row = pg_fetch_assoc($result)) {
            $locks[] = $row;
        }

        // Also fetch all currently held locks with relation info (for context)
        $query2 = "
            SELECT
                l.pid,
                sa.usename,
                sa.state,
                l.locktype,
                l.relation::regclass::text AS relation,
                l.mode,
                l.granted,
                EXTRACT(EPOCH FROM (now() - sa.query_start))::int AS duration_sec,
                sa.query
            FROM pg_catalog.pg_locks l
            JOIN pg_catalog.pg_stat_activity sa ON sa.pid = l.pid
            WHERE sa.pid <> pg_backend_pid()
              AND l.relation IS NOT NULL
            ORDER BY l.granted, duration_sec DESC
        ";

        $result2 = pg_query($conn, $query2);
        $allLocks = [];
        if ($result2) {
            while ($row = pg_fetch_assoc($result2)) {
                $allLocks[] = $row;
            }
        }

        // Wait graph: which PIDs are waiting on which PIDs (transactionid chain)
        $query3 = "
            SELECT
                blocked.pid     AS waiting_pid,
                blocker.pid     AS holding_pid,
                blocked_act.query AS waiting_query,
                blocker_act.query AS holding_query,
                blocked.locktype,
                blocked.mode AS mode_wanted,
                blocker.mode AS mode_held
            FROM pg_locks blocked
            JOIN pg_locks blocker
                ON (
                    (blocked.transactionid IS NOT NULL AND blocker.transactionid = blocked.transactionid)
                    OR (blocked.relation IS NOT NULL AND blocker.relation = blocked.relation
                        AND blocked.locktype = blocker.locktype)
                )
                AND blocker.granted = true
                AND blocker.pid <> blocked.pid
            JOIN pg_stat_activity blocked_act ON blocked_act.pid = blocked.pid
            JOIN pg_stat_activity blocker_act ON blocker_act.pid = blocker.pid
            WHERE blocked.granted = false
            ORDER BY holding_pid
        ";

        $result3 = pg_query($conn, $query3);
        $waitGraph = [];
        if ($result3) {
            while ($row = pg_fetch_assoc($result3)) {
                $waitGraph[] = $row;
            }
        }

        pg_close($conn);

        return [
            'blocking_chains' => $locks,
            //'all_locks'       => $allLocks, //terlalu gandeng
            'wait_graph'      => $waitGraph,
        ];
    }

    /**
     * Format PostgreSQL lock analysis section
     */
    private function formatPostgresqlLockSection($data) {
        // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
        $html = "<div class='pgm-panel'>\n";
        $html .= "<div class='pgm-panel-head'>Analisa Lock PostgreSQL</div>\n";
        $html .= "<div class='pgm-panel-body'>\n";

        if (isset($data['error'])) {
            $html .= "<div class='pgm-note pgm-note-bad'><strong>Error:</strong> " . htmlspecialchars($data['error']) . "</div>\n";
            $html .= "</div>\n</div>\n";
            return $html;
        }

        $chains   = $data['blocking_chains'];
        $allLocks = $data['all_locks'];
        $waitGraph = $data['wait_graph'];

        // --- Blocking Chains ---
        if (empty($chains)) {
            $html .= "<div class='pgm-note pgm-note-ok'><strong>Tidak ada blocking terdeteksi.</strong> Semua transaksi berjalan lancar.</div>\n";
        } else {
            $html .= "<div class='pgm-note pgm-note-bad'><strong>PERHATIAN: " . count($chains) . " hubungan blocking terdeteksi.</strong> Query di kolom <em>Blocker</em> menahan query di kolom <em>Blocked</em>.</div>\n";

            $html .= "<div class='pgm-subhead'>Rantai Blocking (Blocker &rarr; Blocked)</div>\n";
            $html .= "<div class='pgm-tablewrap'><table class='pgm-table'>\n";
            $html .= "<thead><tr>";
            $html .= "<th colspan='6' class='pgm-grp pgm-grp-blocker'>BLOCKER (penahan)</th>";
            $html .= "<th colspan='7' class='pgm-grp pgm-grp-blocked'>BLOCKED (tertahan)</th>";
            $html .= "</tr><tr>";
            $html .= "<th>PID</th><th>User</th><th>State</th><th>Durasi</th><th>Lock Held</th><th>Query</th>";
            $html .= "<th>PID</th><th>User</th><th>State</th><th>Durasi</th><th>Lock Wanted</th><th>Query</th><th>Relation</th>";
            $html .= "</tr></thead><tbody>\n";

            foreach ($chains as $row) {
                $blockerDur = $this->formatDuration($row['blocker_duration_sec']);
                $blockedDur = $this->formatDuration($row['blocked_duration_sec']);
                $html .= "<tr>";
                $html .= "<td class='pgm-pid pgm-strong-bad'>" . htmlspecialchars($row['blocker_pid']) . "</td>";
                $html .= "<td>" . htmlspecialchars($row['blocker_user']) . "</td>";
                $html .= "<td><span class='pgm-badge st-other'>" . htmlspecialchars($row['blocker_state']) . "</span></td>";
                $html .= "<td class='pgm-time'>" . $blockerDur . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['blocker_lock_mode_held']) . "</td>";
                $html .= "<td><code class='pgm-code'>" . htmlspecialchars(substr($row['blocker_query'], 0, 120)) . "</code></td>";
                $html .= "<td class='pgm-pid pgm-strong-warn pgm-sep'>" . htmlspecialchars($row['blocked_pid']) . "</td>";
                $html .= "<td>" . htmlspecialchars($row['blocked_user']) . "</td>";
                $html .= "<td><span class='pgm-badge st-other'>" . htmlspecialchars($row['blocked_state']) . "</span></td>";
                $html .= "<td class='pgm-time'>" . $blockedDur . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['lock_mode_wanted']) . "</td>";
                $html .= "<td><code class='pgm-code'>" . htmlspecialchars(substr($row['blocked_query'], 0, 120)) . "</code></td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['locked_relation']) . "</td>";
                $html .= "</tr>\n";
            }
            $html .= "</tbody></table></div>\n";
        }

        // --- Wait Graph Summary ---
        if (!empty($waitGraph)) {
            $html .= "<div class='pgm-subhead'>Grafik Ketergantungan Antrian (Wait Graph)</div>\n";
            $html .= "<div class='pgm-tablewrap'><table class='pgm-table'>\n";
            $html .= "<thead><tr>";
            $html .= "<th>Waiting PID</th><th>Waiting Query</th><th>Lock Wanted</th><th>Holding PID</th><th>Holding Query</th><th>Lock Held</th><th>Lock Type</th>";
            $html .= "</tr></thead><tbody>\n";

            foreach ($waitGraph as $row) {
                $html .= "<tr>";
                $html .= "<td class='pgm-pid pgm-strong-warn'>" . htmlspecialchars($row['waiting_pid']) . "</td>";
                $html .= "<td><code class='pgm-code'>" . htmlspecialchars(substr($row['waiting_query'], 0, 100)) . "</code></td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['mode_wanted']) . "</td>";
                $html .= "<td class='pgm-pid pgm-strong-bad'>" . htmlspecialchars($row['holding_pid']) . "</td>";
                $html .= "<td><code class='pgm-code'>" . htmlspecialchars(substr($row['holding_query'], 0, 100)) . "</code></td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['mode_held']) . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['locktype']) . "</td>";
                $html .= "</tr>\n";
            }
            $html .= "</tbody></table></div>\n";
        }

        // --- All Current Locks Table ---
        if (!empty($allLocks)) {
            $html .= "<div class='pgm-subhead'>Seluruh Lock pada Relation (Held / Waiting)</div>\n";
            $html .= "<div class='pgm-tablewrap'><table class='pgm-table'>\n";
            $html .= "<thead><tr>";
            $html .= "<th>PID</th><th>User</th><th>State</th><th>Relation</th><th>Lock Type</th><th>Mode</th><th>Granted</th><th>Durasi</th><th>Query</th>";
            $html .= "</tr></thead><tbody>\n";

            foreach ($allLocks as $row) {
                $granted = $row['granted'] === 't' ? "<span class='pgm-badge st-active'>GRANTED</span>" : "<span class='pgm-badge st-idletx'>WAITING</span>";
                $rowcls = $row['granted'] === 't' ? '' : " class='pgm-row-wait'";
                $html .= "<tr{$rowcls}>";
                $html .= "<td class='pgm-pid'>" . htmlspecialchars($row['pid']) . "</td>";
                $html .= "<td>" . htmlspecialchars($row['usename']) . "</td>";
                $html .= "<td>" . htmlspecialchars($row['state']) . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['relation']) . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['locktype']) . "</td>";
                $html .= "<td class='pgm-mode'>" . htmlspecialchars($row['mode']) . "</td>";
                $html .= "<td>" . $granted . "</td>";
                $html .= "<td class='pgm-time'>" . $this->formatDuration($row['duration_sec']) . "</td>";
                $html .= "<td><code class='pgm-code'>" . htmlspecialchars(substr($row['query'], 0, 100)) . "</code></td>";
                $html .= "</tr>\n";
            }
            $html .= "</tbody></table></div>\n";
        }

        // --- Analysis / Recommendations ---
        $html .= $this->analyzeLocks($chains, $allLocks);

        $html .= "</div>\n</div>\n";
        return $html;
        // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] END
    }

    /**
     * Analyze lock chains and give actionable conclusions
     */
    private function analyzeLocks($chains, $allLocks) {
        // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
        $html = "<div class='pgm-advice'>\n";
        $html .= "<div class='pgm-advice-head'>Kesimpulan &amp; Rekomendasi</div>\n";

        if (empty($chains)) {
            $html .= "<p class='pgm-ok-text'>Sistem bersih. Tidak ada perebutan lock saat ini.</p>\n";
            $html .= "</div>\n";
            return $html;
        }

        // Build blocker frequency map: how many PIDs each blocker is holding up
        $blockerVictims = [];
        foreach ($chains as $row) {
            $bpid = $row['blocker_pid'];
            if (!isset($blockerVictims[$bpid])) {
                $blockerVictims[$bpid] = [
                    'pid'      => $bpid,
                    'user'     => $row['blocker_user'],
                    'state'    => $row['blocker_state'],
                    'duration' => $row['blocker_duration_sec'],
                    'query'    => $row['blocker_query'],
                    'victims'  => [],
                ];
            }
            $blockerVictims[$bpid]['victims'][] = $row['blocked_pid'];
        }

        // Sort by victim count desc
        uasort($blockerVictims, function($a, $b) {
            return count($b['victims']) - count($a['victims']);
        });

        $html .= "<ol>\n";
        foreach ($blockerVictims as $bpid => $info) {
            $victimCount = count($info['victims']);
            $duration = $this->formatDuration($info['duration']);
            $html .= "<li>\n";
            $html .= "<strong class='pgm-strong-bad'>PID {$info['pid']}</strong> ({$info['user']}, state: {$info['state']}, berjalan {$duration}) ";
            $html .= "<strong>memblokir {$victimCount} transaksi lain</strong>: PID " . implode(', PID ', $info['victims']) . ".<br>\n";
            $html .= "<em>Query penahan:</em> <code class='pgm-code'>" . htmlspecialchars(substr($info['query'], 0, 200)) . "</code><br>\n";

            if ($info['state'] === 'idle in transaction') {
                $html .= "<span class='pgm-bad-text'>&#9888; Koneksi ini <strong>idle in transaction</strong> &mdash; menahan lock tapi tidak menjalankan query apapun. ";
                $html .= "Kemungkinan client membuka transaksi lalu menggantung. Pertimbangkan untuk menghentikan dengan: ";
                $html .= "<code class='pgm-code'>SELECT pg_terminate_backend({$info['pid']});</code></span>\n";
            } elseif ($info['state'] === 'active') {
                $html .= "<span class='pgm-warn-text'>&#9888; Ini query aktif yang berjalan lama sambil menahan lock. ";
                $html .= "Bila terlalu lambat, pertimbangkan: <code class='pgm-code'>SELECT pg_cancel_backend({$info['pid']});</code> (batal halus) ";
                $html .= "atau <code class='pgm-code'>SELECT pg_terminate_backend({$info['pid']});</code> (paksa putus).</span>\n";
            }

            $html .= "</li>\n";
        }
        $html .= "</ol>\n";

        // Detect lock mode conflicts summary
        $modeGroups = [];
        foreach ($chains as $row) {
            $key = $row['blocker_lock_mode_held'] . ' vs ' . $row['lock_mode_wanted'];
            $modeGroups[$key] = isset($modeGroups[$key]) ? $modeGroups[$key] + 1 : 1;
        }

        $html .= "<div class='pgm-advice-sub'>Konflik Mode Lock</div>\n<ul>\n";
        foreach ($modeGroups as $conflict => $cnt) {
            $html .= "<li><code class='pgm-code'>{$conflict}</code> &mdash; {$cnt} kejadian</li>\n";
        }
        $html .= "</ul>\n";

        $html .= "<div class='pgm-advice-sub'>Rekomendasi Umum</div>\n<ul>\n";
        $html .= "<li>Gunakan <code class='pgm-code'>SET lock_timeout = '5s';</code> pada query aplikasi agar tidak menunggu tanpa batas.</li>\n";
        $html .= "<li>Pastikan transaksi segera di-commit atau rollback &mdash; hindari kondisi <em>idle in transaction</em>.</li>\n";
        $html .= "<li>Tinjau connection pooling aplikasi (PgBouncer) untuk mengurangi koneksi idle yang menahan lock.</li>\n";
        $html .= "<li>Gunakan <code class='pgm-code'>SELECT ... FOR UPDATE NOWAIT</code> atau <code class='pgm-code'>SKIP LOCKED</code> bila sesuai, supaya tidak saling memblokir.</li>\n";
        $html .= "</ul>\n";

        $html .= "</div>\n";
        return $html;
        // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] END
    }
    /**
     * Format seconds into human-readable duration
     */
    private function formatDuration($seconds) {
        if ($seconds === null || $seconds === '') {
            return 'N/A';
        }
        $seconds = intval($seconds);
        if ($seconds < 60) {
            return "{$seconds}s";
        }
        $m = intval($seconds / 60);
        $s = $seconds % 60;
        if ($m < 60) {
            return "{$m}m {$s}s";
        }
        $h = intval($m / 60);
        $m = $m % 60;
        return "{$h}h {$m}m";
    }

/**
     * Count active TCP connections to port 80/443 (Apache/nginx), broken down by state
     */
    private function getWebConnectionStats() {
        $ssCheck = trim((string)shell_exec('command -v ss'));
        $stateIndex = $ssCheck !== '' ? 0 : 5;

        if ($ssCheck !== '') {
            $output = shell_exec("ss -ant 'sport = :80 or sport = :443' 2>/dev/null | tail -n +2");
        } else {
            $output = shell_exec("netstat -ant 2>/dev/null | awk '\$4 ~ /:80$/'");
        }

        $lines = array_filter(array_map('trim', explode("\n", (string)$output)));

        $byState = [];
        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', $line);
            $state = isset($parts[$stateIndex]) ? $parts[$stateIndex] : 'UNKNOWN';
            $byState[$state] = (isset($byState[$state]) ? $byState[$state] : 0) + 1;
        }

        return [
            'total' => count($lines),
            'by_state' => $byState,
        ];
    }

    // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] START
    /**
     * Count CPU cores on the web server, as reference for load average analysis
     */
    private function getCpuCoreCount() {
        $cores = trim((string)shell_exec('nproc 2>/dev/null'));
        if ($cores !== '' && ctype_digit($cores)) {
            return intval($cores);
        }
        $cpuinfo = @file_get_contents('/proc/cpuinfo');
        if ($cpuinfo !== false) {
            $count = preg_match_all('/^processor\s*:/mi', $cpuinfo);
            if ($count > 0) return $count;
        }
        return 0;
    }

    /**
     * Turn raw `top -b` text output into a readable stat-chip strip + process table.
     * Falls back to a plain <pre> block if the expected structure isn't found,
     * so an unexpected `top` format never breaks the page.
     */
    private function renderTopSection($raw, $cpu_core = null) {
        $raw = (string)$raw;
        if (trim($raw) === '') {
            return "<div class='pgm-alert'>Tidak ada data.</div>";
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw);

        $chipsHtml = '';
        if (preg_match('/load average:\s*([\d]+[.,]?\d*)\s*,\s*([\d]+[.,]?\d*)\s*,\s*([\d]+[.,]?\d*)/i', $raw, $lm)) {
            $l1 = $lm[1]; $l5 = $lm[2]; $l15 = $lm[3];
            $loadcls = 'pgm-chip-neutral';
            $corenote = '';
            if ($cpu_core > 0) {
                $l1n = floatval(str_replace(',', '.', $l1));
                if ($l1n >= $cpu_core) $loadcls = 'pgm-chip-bad';
                elseif ($l1n >= ($cpu_core * 0.7)) $loadcls = 'pgm-chip-warn';
                else $loadcls = 'pgm-chip-ok';
                $corenote = " / {$cpu_core} core";
            }
            $chipsHtml .= "<span class='pgm-chip {$loadcls}'>Load Average: ".htmlentities("{$l1}, {$l5}, {$l15}{$corenote}")."</span>";
        }

        $metaHtml = '';
        $headerIdx = null;
        foreach ($lines as $i => $line) {
            $trim = trim($line);
            if ($trim === '') continue;
            if (preg_match('/^PID\s+USER\b/i', $trim)) { $headerIdx = $i; break; }
            if (stripos($trim, 'top') === 0) continue; // banner line, load avg already handled
            $pos = strpos($trim, ':');
            if ($pos === false) continue;
            $metaHtml .= "<div class='pgm-topmeta-line'>".htmlentities($trim)."</div>";
        }

        $rowsHtml = '';
        if ($headerIdx !== null) {
            $headerCols = preg_split('/\s+/', trim($lines[$headerIdx]));
            $cpuColIdx = array_search('%CPU', $headerCols);
            $stateColIdx = array_search('S', $headerCols);
            $stmap = array('R' => 'st-active', 'S' => 'st-idle', 'D' => 'st-idletx', 'Z' => 'st-zombie', 'T' => 'st-zombie');

            $bodyRows = '';
            $rowCount = 0;
            for ($i = $headerIdx + 1; $i < count($lines); $i++) {
                $trim = trim($lines[$i]);
                if ($trim === '') continue;
                $cols = preg_split('/\s+/', $trim, count($headerCols));
                if (count($cols) < 3) continue;
                $rowCount++;
                $bodyRows .= "<tr>";
                foreach ($cols as $ci => $val) {
                    if ($ci === $stateColIdx && isset($stmap[$val])) {
                        $bodyRows .= "<td><span class='pgm-badge {$stmap[$val]}'>".htmlentities($val)."</span></td>";
                        continue;
                    }
                    $cls = ($ci === $cpuColIdx && is_numeric($val) && floatval($val) >= 50) ? " class=\"pgm-strong-warn\"" : '';
                    $bodyRows .= "<td{$cls}>".htmlentities($val)."</td>";
                }
                $bodyRows .= "</tr>\n";
            }

            if ($rowCount > 0) {
                $theadCols = '';
                foreach ($headerCols as $h) $theadCols .= "<th>".htmlentities($h)."</th>";
                $rowsHtml = "<div class='pgm-tablewrap pgm-tablewrap-sm'><table class='pgm-table pgm-toptable'>"
                          . "<thead><tr>{$theadCols}</tr></thead><tbody>{$bodyRows}</tbody></table></div>";
            }
        }

        $summaryHtml = '';
        if ($chipsHtml !== '') $summaryHtml .= "<div class='pgm-topstats'>{$chipsHtml}</div>";
        if ($metaHtml !== '') $summaryHtml .= "<div class='pgm-topmeta'>{$metaHtml}</div>";

        if ($rowsHtml === '') {
            // parsing gagal / format tidak dikenali -> fallback tampilan mentah
            return $summaryHtml."<pre class='pgm-pre'>".htmlentities($raw)."</pre>";
        }

        return $summaryHtml.$rowsHtml;
    }

    /**
     * Turn raw `ps` text output into a readable table. Falls back to <pre> on unexpected format.
     */
    private function renderPsSection($raw) {
        $raw = (string)$raw;
        if (trim($raw) === '') {
            return "<div class='pgm-alert'>Tidak ada data.</div>";
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $bodyRows = '';
        $rowCount = 0;
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') continue;
            if (preg_match('/^PID\s+USER\b/i', $trim)) continue; // header row dari `ps`, sudah ada thead sendiri

            $cols = preg_split('/\s+/', $trim, 5);
            if (count($cols) < 5) continue;
            list($pid, $user, $pcpu, $pmem, $cmd) = $cols;
            $rowCount++;
            $cpucls = (is_numeric($pcpu) && floatval($pcpu) >= 50) ? ' class="pgm-strong-warn"' : '';
            $bodyRows .= "<tr><td>".htmlentities($pid)."</td><td>".htmlentities($user)."</td>"
                       . "<td{$cpucls}>".htmlentities($pcpu)."</td><td>".htmlentities($pmem)."</td>"
                       . "<td class='pgm-cmd'>".htmlentities($cmd)."</td></tr>\n";
        }

        if ($rowCount === 0) {
            return "<pre class='pgm-pre'>".htmlentities($raw)."</pre>";
        }

        return "<div class='pgm-tablewrap pgm-tablewrap-sm'><table class='pgm-table pgm-toptable'>"
             . "<thead><tr><th>PID</th><th>USER</th><th>%CPU</th><th>%MEM</th><th>CMD</th></tr></thead>"
             . "<tbody>{$bodyRows}</tbody></table></div>";
    }
    // LL-225943-L3_Improve_Halaman_pgmonitor_new[AI] END

}
?>
