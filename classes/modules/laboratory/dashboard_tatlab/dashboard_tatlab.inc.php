<?php
/**
 * @author Nur Ihsan <nur.ihsan@teramedik.com>
*/
loadClass('dateparse');
class dashboard_tatlab extends laboratory
{
  var $tpl = "";
  var $modname = "Cashflow Sentra";
  var $errormsg ="";

  // parameter 'base' is a caller class that extends base class
  function dashboard_tatlab(&$base,$submenu="") /*{{{*/
  {
    if (!defined("BASE_LOADED")) die("dashboard_tatlab: base class not loaded");

    // run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("dashboard_tatlab: no submenu '$submenu' function");
    return $this;
  } /*}}}*/


  function sub_controller($base) /*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  } /*}}}*/

	function sub_dashboard_tatlab ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('dashboard_tatlab.html');
		$d = new dateparse;
		$tpl->defineDynamicBlock(array('row'));

		$sql = "SELECT a.locid, TO_CHAR(TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS'), 'HH24:MI') AS sampel_diterima,
					TO_CHAR(TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS') + (MAX(c.estimasi)||' minutes')::interval, 'HH24:MI') AS estimasi_selesai,
				(CASE WHEN MAX(NULLIF(c.authorize_dt, '')) IS NOT NULL THEN TO_CHAR(TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') ELSE NULL END) AS realisasi_hasil_selesai, 
				COALESCE(
					(SUM((CASE
						WHEN c.authorize_dt IS NOT NULL THEN 3
						WHEN c.validate_on IS NOT NULL THEN 2
						WHEN c.specimen_dt IS NOT NULL THEN 1
					END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0), 0) AS progress, b.id
			FROM laboratory_order_chem a
			LEFT JOIN laboratory_bridging_order_chem b ON a.locid::text = b.ono
			LEFT JOIN laboratory_bridging_order_chem_detail c ON b.ono = c.ono
			WHERE 1=1
				AND date(a.order_date) = date(now())
				AND estimasi  ~ '^[[:digit:]]+(\\\\.[[:digit:]]+)?$'
			GROUP BY a.locid, b.id
			HAVING 1=1
				AND MIN(c.specimen_dt) IS NOT NULL
				AND (CASE WHEN MAX(c.authorize_dt) IS NOT NULL THEN TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS') < NOW() + INTERVAL '10 minutes' ELSE TRUE END)
			ORDER BY progress DESC, a.locid DESC";

		$rs = $base->db->Execute($sql);

		$mst_bar = array(
			'0-30' => 'early-bar',
			'31-50' => 'pending-bar',
			'51-70' => 'half-bar',
			'71-100' => 'done-bar',
		);
		for ($i = 0; $i < 10; $i++) {
			$bar_class = null;
			foreach ($mst_bar as $range => $mst_class) {
				$range = explode('-', $range);
				if ($rs->fields['progress'] >= $range[0] && $rs->fields['progress'] <= $range[1]) {
					$bar_class = $mst_class;
					break;
				}
			}

			$tpl->assignDynamic('row', array(
				'locid' => null,
				'single-queue' => 'X000',
				'start-time' => '00:00',
				'finish-time' => '00:00',
				'status' => 'Completed',
				'class-status' => 'delayed',
			));
			$tpl->parseConcatDynamic('row');
		}

		while (!$rs->EOF) {
			$bar_class = null;
			foreach ($mst_bar as $range => $mst_class) {
				$range = explode('-', $range);
				if ($rs->fields['progress'] >= $range[0] && $rs->fields['progress'] <= $range[1]) {
					$bar_class = $mst_class;
					break;
				}
			}

			$tpl->assignDynamic('row', array(
				'locid' => $rs->fields['locid'],
				'single-queue' => 'X000',
				'start-time' => $rs->fields['sampel_diterima'] ?: 'None',
				'finish-time' => $rs->fields['realisasi_hasil_selesai'] ?: 'None',
				'status' => 'Completed',
				'class-status' => 'delayed',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign(array(
			'nama_plasma' => 'Laboratorium Patologi Klinik',
			'ipnodejs' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'"),
			'VRTEXT' => 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Aliquid eos saepe voluptatibus. Repudiandae laboriosam quod veritatis, alias tempore rerum ipsum hic, ut corrupti asperiores fugiat ipsam. Laboriosam ab blanditiis debitis.',
			'VNOW' => $d->dayname[date('w')].', '.date('d').' '.$d->monthnamelong[date('n')].' '.date('Y'),
		));

		$this->tpl = $tpl;
	} /*}}}*/

}
