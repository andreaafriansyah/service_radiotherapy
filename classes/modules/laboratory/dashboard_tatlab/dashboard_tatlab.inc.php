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
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('dashboard_tatlab.html');
		$d = new dateparse;

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT a.locid
				, d.single_antrian AS single_antrian
				, TO_CHAR(TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS'), 'HH24:MI') AS sampel_diterima
				, EXTRACT(EPOCH FROM TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS')) AS sampel_diterima_raw
				, TO_CHAR(TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS') + (MAX(c.estimasi)||' minutes')::interval, 'HH24:MI') AS estimasi_selesai
				, EXTRACT(EPOCH FROM (TO_TIMESTAMP(MIN(NULLIF(c.specimen_dt, '')), 'YYYYMMDDHH24MISS') + (MAX(c.estimasi)||' minutes')::interval)) AS estimasi_selesai_raw
				, (CASE WHEN MAX(NULLIF(c.authorize_dt, '')) IS NOT NULL THEN TO_CHAR(TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') ELSE NULL END) AS realisasi_hasil_selesai
				, EXTRACT(EPOCH FROM (CASE WHEN MAX(NULLIF(c.authorize_dt, '')) IS NOT NULL THEN TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS') ELSE NULL END)) AS realisasi_hasil_selesai_raw
				, COALESCE(
					(SUM((CASE
						WHEN NULLIF(c.authorize_dt, '') IS NOT NULL THEN 3
						WHEN NULLIF(c.validate_on, '') IS NOT NULL THEN 2
						WHEN NULLIF(c.specimen_dt, '') IS NOT NULL THEN 1
					END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0), 0) AS progress
				, b.id, c.sample_type
			FROM laboratory_order_chem a
			LEFT JOIN laboratory_bridging_order_chem b ON a.locid::text = b.ono
			LEFT JOIN laboratory_bridging_order_chem_detail c ON b.ono = c.ono
			LEFT JOIN regpatient d ON a.regpid = d.regpid
			WHERE 1=1
				AND date(a.order_date) = date(now())
				AND d.is_inpatient IS NOT TRUE
				AND estimasi ~ '^[[:digit:]]+(\\\\.[[:digit:]]+)?$'
				AND estimasi::numeric > 0
				AND d.single_antrian IS NOT NULL
				AND d.single_antrian <> ''
				AND d.current_dept_nr NOT IN (18,27)
			GROUP BY d.single_antrian, a.locid, b.id, c.sample_type
			HAVING 1=1
				AND MIN(c.specimen_dt) IS NOT NULL
				{|addHaving|}
			ORDER BY TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS') DESC, a.locid DESC";

		$addHaving = "AND COALESCE(
          (SUM((CASE
						WHEN NULLIF(c.authorize_dt, '') IS NOT NULL THEN 3
						WHEN NULLIF(c.validate_on, '') IS NOT NULL THEN 2
						WHEN NULLIF(c.specimen_dt, '') IS NOT NULL THEN 1
          END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0), 0) <> 100";
		$rs = $base->db->Execute(str_replace('{|addHaving|}', $addHaving, $sql));

		$row_card = array();
		while (!$rs->EOF) {
			$row_card[] = $rs->fields;
			$rs->moveNext();
		}

		$addHaving = "AND COALESCE(
          (SUM((CASE
						WHEN NULLIF(c.authorize_dt, '') IS NOT NULL THEN 3
						WHEN NULLIF(c.validate_on, '') IS NOT NULL THEN 2
						WHEN NULLIF(c.specimen_dt, '') IS NOT NULL THEN 1
          END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0), 0) = 100
        AND MAX(NULLIF(c.authorize_dt, '')) IS NOT NULL
        AND TO_TIMESTAMP(MAX(NULLIF(c.authorize_dt, '')), 'YYYYMMDDHH24MISS') + INTERVAL '15 minutes' >= NOW()";
		$rs = $base->db->Execute(str_replace('{|addHaving|}', $addHaving, $sql));

		$row = array();
		while (!$rs->EOF) {
			$row[] = $rs->fields;
			$rs->moveNext();
		}

		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
		
		if ($_SERVER['SERVER_ADDR'] == $base->kcfg['ip_tunneling']) $ipnodejs = '192.168.115.6:3000'; 
		
		$tpl->assign(array(
			'nama_plasma' => 'Laboratorium Patologi Klinik',
			'ipnodejs' => $ipnodejs,
			'VRTEXT' => 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Aliquid eos saepe voluptatibus. Repudiandae laboriosam quod veritatis, alias tempore rerum ipsum hic, ut corrupti asperiores fugiat ipsam. Laboriosam ab blanditiis debitis.',
			'VNOW' => $d->dayname[date('w')].', '.date('d').' '.$d->monthnamelong[date('n')].' '.date('Y'),
			'ROW_CARD' => json_encode($row_card),
			'ROW' => json_encode($row),
		));

		$this->tpl = $tpl;
	} /*}}}*/

}
