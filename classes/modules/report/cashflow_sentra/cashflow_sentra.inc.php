<?php
/**
 * @author Nur Ihsan <nur.ihsan@teramedik.com>
*/
loadClass('dateparse');
class cashflow_sentra extends report
{
	var $tpl = "";
	var $modname = "Cashflow Sentra";
	var $errormsg ="";

	// parameter 'base' is a caller class that extends base class
	function cashflow_sentra(&$base,$submenu="") /*{{{*/
	{
		if (!defined("BASE_LOADED")) die("cashflow_sentra: base class not loaded");

		// run parent's constructor
		$this->modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("cashflow_sentra: no submenu '$submenu' function");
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

	function sub_setup_cashflow_sentra_header ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('setup_cashflow_sentra_header.html');
		$tpl->defineDynamicBlock(array('row'));

		$sql = "SELECT a.* FROM cashflow_sentra_header a ORDER BY a.cshid";
		$rs = $base->dbQuery($sql);

		$no = 1;
		if ($rs->EOF) {
			$tpl->assign('row', '');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $data);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'id' => $rs->fields['cshid'],
				'nama' => $rs->fields['cshname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign(array(
			'TITLE' => $base->GetLang('Header Cashflow Sentra'),
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_cashflow_sentra_header ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$act = $this->get_var('act', '', 'txt');
		$cshid = $this->get_var('cshid', -1, 'int');
		$cshname = $this->get_var('nama', '', 'txt');
		$user_id = $this->S['userdata']->pid;
		$base->db->beginTrans();

		$rs = $base->db->Execute("SELECT * FROM cashflow_sentra_header WHERE cshid = ?", array($cshid));

		if ($act == 'delete') {
			$sql = "DELETE FROM cashflow_sentra_header WHERE cshid = ?";
			$ok = $base->db->Execute($sql, array($cshid));
		} else {
			$record = array();
			$record['cshname'] = $cshname;

			if ($rs->EOF) {
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';
				$sql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->db->Execute($sql);
			} else {
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';
				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($cshid));
			}
		}

		if ($base->db->debug) {
			myprint_r($record);
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		}

		if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		));
		die();
	} /*}}}*/

	function sub_setup_cashflow_sentra_mapping ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('setup_cashflow_sentra_mapping.html');
		$tpl->defineDynamicBlock(array('row'));

		$sql = "SELECT a.cshname, a.cshid FROM cashflow_sentra_header a ORDER BY a.cshname";
		$rs = $base->dbQuery($sql);
		$cb_cshid = $rs->getMenu2('cshid', '', false, 0, false, 'id="cshid"');

		$sql = "SELECT b.cshid, b.cshname, a.* FROM cashflow_sentra_mapping a, cashflow_sentra_header b WHERE a.cshid = b.cshid ORDER BY a.csmid";
		$rs = $base->dbQuery($sql);

		$no = 1;
		if ($rs->EOF) {
			$tpl->assign('row', '');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $data);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'id' => $rs->fields['csmid'],
				'cshid' => $rs->fields['cshid'],
				'header' => $rs->fields['cshname'],
				'nama' => $rs->fields['csmname'],
				'data_json' => base64_encode(json_encode($rs->fields)),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign(array(
			'TITLE' => $base->GetLang('Mapping Cashflow Sentra'),
			'CB_CSHID' => $cb_cshid,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_cashflow_sentra_mapping ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$act = $this->get_var('act', '', 'txt');
		$cshid = $this->get_var('cshid', '', 'int');
		$csmid = $this->get_var('csmid', -1, 'int');
		$csmname = $this->get_var('nama', '', 'txt');
		$user_id = $this->S['userdata']->pid;
		$base->db->beginTrans();

		$rs = $base->db->Execute("SELECT * FROM cashflow_sentra_mapping WHERE csmid = ?", array($csmid));

		if ($act == 'delete') {
			if (!$csmid) {
				die('empty csmid!');
			}

			$sql = "DELETE FROM cashflow_sentra_mapping WHERE csmid = ?";
			$ok = $base->db->Execute($sql, array($csmid));
		} else {
			if (!$cshid) {
				die('empty cshid!');
			}

			$record = array();
			$record['cshid'] = $cshid;
			$record['csmname'] = $csmname;

			if ($rs->EOF) {
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';
				$sql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->db->Execute($sql);
			} else {
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';
				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($csmid));
			}
		}

		if ($base->db->debug) {
			myprint_r($record);
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		}

		if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		));
		die();
	} /*}}}*/

	function sub_setup_cashflow_sentra_assign ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('setup_cashflow_sentra_assign.html');
		$tpl->defineDynamicBlock(array('row'));

		$sql = "SELECT b.cshname||' - '||a.csmname, a.csmid FROM cashflow_sentra_mapping a, cashflow_sentra_header b WHERE a.cshid = b.cshid ORDER BY b.cshname||' - '||a.csmname";
		$rs = $base->dbQuery($sql);
		$cb_csmid = $rs->getMenu2('csmid', '', false, 0, false, 'id="csmid"');

		$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a ORDER BY a.coacode";
		$rs = $base->dbQuery($sql);
		$cb_coaid = $rs->getMenu2('coaid', '', false, 0, false, 'id="coaid"');

		$sql = "SELECT a.typename, a.gttid FROM gl_transtype a WHERE a.gttid <> 51
                        UNION ALL
                        SELECT 'Petty Cash - '||a.description AS typename, a.pccid FROM petty_cash_charge a WHERE a.pccid > 0
                        ORDER BY typename";
		$rs = $base->dbQuery($sql);
		$cb_gttid = $rs->getMenu2('gttid', '', false, 0, false, 'id="gttid"');

		$sql = "SELECT b.csmid, b.csmname, c.cshname, d.coacode, d.coaname, e.gttid, COALESCE(e.typename, 'Petty Cash - '||f.description) AS typename, a.csaid
                        FROM cashflow_sentra_assign a
                        INNER JOIN cashflow_sentra_mapping b ON a.csmid = b.csmid
                        INNER JOIN cashflow_sentra_header c ON b.cshid = c.cshid
                        INNER JOIN gl_coa d ON a.coaid = d.coaid
                        LEFT JOIN gl_transtype e ON a.gttid = e.gttid AND a.gttid < 1000000000
                        LEFT JOIN petty_cash_charge f ON a.gttid = f.pccid AND a.gttid > 1000000000
                        WHERE 1=1
                        ORDER BY a.csaid";
                $rs = $base->dbQuery($sql);	

		$no = 1;
		if ($rs->EOF) {
			$tpl->assign('row', '');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $data);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'id' => $rs->fields['csaid'],
				'mapping' => $rs->fields['cshname'] . ' - ' . $rs->fields['csmname'],
				'coa' => $rs->fields['coacode'] . ' - ' . $rs->fields['coaname'],
				'trans' => $rs->fields['typename'],
				'data_json' => base64_encode(json_encode($rs->fields)),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign(array(
			'TITLE' => $base->GetLang('Assign Cashflow Sentra'),
			'CB_CSMID' => $cb_csmid,
			'CB_COAID' => $cb_coaid,
			'CB_GTTID' => $cb_gttid,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_cashflow_sentra_assign ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$act = $this->get_var('act', '', 'txt');
		$csmid = $this->get_var('csmid', '', 'int');
		$csaid = $this->get_var('csaid', -1, 'int');
		$coaid = $this->get_var('coaid', '', 'int');
		$gttid = $this->get_var('gttid', '', 'int');
		$user_id = $this->S['userdata']->pid;
		$base->db->beginTrans();

		$rs = $base->db->Execute("SELECT * FROM cashflow_sentra_assign WHERE csaid = ?", array($csaid));

		if ($act == 'delete') {
			if (!$csaid) {
				die('empty csaid!');
			}

			$sql = "DELETE FROM cashflow_sentra_assign WHERE csaid = ?";
			$ok = $base->db->Execute($sql, array($csaid));
		} else {
			if (!$csmid) {
				die('empty csmid!');
			}

			$record = array();
			$record['csmid'] = $csmid;
			$record['coaid'] = $coaid;
			$record['gttid'] = $gttid;

			if ($rs->EOF) {
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';
				$sql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->db->Execute($sql);
			} else {
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';
				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($csaid));
			}
		}

		if ($base->db->debug) {
			myprint_r($record);
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		}

		if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		));
		die();
	} /*}}}*/

	function sub_setup_cashflow_sentra_report ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('setup_cashflow_sentra_report.html');
		$tpl->defineDynamicBlock(array('row'));
		$d = new dateparse;

		$tpl->assign(array(
			'TITLE' => $base->GetLang('Report Cashflow Sentra'),
			'CB_YEAR' => $d->get_combo_option_year(date('Y'), date('Y')-3, date('Y') + 1),
		));

		$this->tpl = $tpl;
	} /*}}}*/

		function sub_cashflow_sentra_report ($base) /*{{{*/
        {
			
			// add export excel
			$export_excel = $this->get_var('is_excel');
			$year = $this->get_var('year', '', 'int');
			if($export_excel == '1'){
			   header('content-type: application/vnd.ms-excel');
			   header('Content-Disposition: attachment; filename=cashflow_sentra_report.xls');
			   // disable format money
			   $this->no_format_money = true; 
			   $tpl= $base->_get_tpl('cashflow_sentra_report_xls.html');
			}else{
			   $tpl = $base->_get_tpl('cashflow_sentra_report.html');
			}
			// end export excel


			$d = new dateparse;
			$tpl->defineDynamicBlock(array('row_bln'));

			$this->info_rs($base, $tpl);

			for ($i = 1; $i <= 12; $i++) {
				$tpl->assignDynamic('row_bln', array( 'bln' => date('M-y', strtotime($year.'-'.$i.'-01')) ));
				$tpl->parseConcatDynamic('row_bln');
			}

			$tpl2 =& $tpl->defineDynamicBlock('row');
			$tpl3 =& $tpl2->defineDynamicBlock('row_data_bln');

			$tpl4 =& $tpl->defineDynamicBlock('row_start');
			$tpl5 =& $tpl4->defineDynamicBlock('row_start_data_bln');

			$sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_cash_coacode'";
			$sqlwhere = $base->dbGetOne($sql);
			if (rtrim($sqlwhere) == '') $sqlwhere = "coacode LIKE '111%'";
			//cari 3 huruf coa cash
			$sql = "SELECT SUBSTRING(coacode,1,3) FROM gl_coa WHERE $sqlwhere limit 1";
			$coacash = $base->dbGetOne($sql);

			//cari settingan cashflow
			$sql = "SELECT setup_value FROM global_setup WHERE setup_group='accounting' AND setup_name='cashflow_report_category'";
			$val = $base->dbGetOne($sql);
			if ($val == '')
			{
					$sql = "INSERT INTO global_setup (setup_group,setup_name,setup_value,modify_id,create_id) VALUES ('accounting','cashflow_report_category','invest=121-199&finance=300-399',1,1)";
					$base->dbquery($sql);
			}

			//filter coa cash
			$sql = "SELECT setup_value FROM global_setup WHERE setup_group = 'accounting' AND setup_name = 'cashflow_cash_coacode'";
			$filter_cash_coa = $base->dbGetOne($sql);

			if($year <= 2024){
				$sql = "SELECT SUM(COALESCE(b.debet, 0)) AS start_balance 
					FROM gl_trans a JOIN gl_transdetail b ON a.gltid = b.gltid
					WHERE b.coaid IN (6179, 4295, 5188, 5574, 6381, 5186, 5187, 5653, 5628, 5591, 5630, 5629, 5673) AND b.gttid = 24";
			}else{
				$sql = "SELECT SUM(COALESCE(b.credit, 0)-COALESCE(b.debet, 0)) AS start_balance
					FROM gl_trans a
					JOIN gl_transdetail b ON a.gltid = b.gltid
					JOIN cashflow_sentra_assign csa ON b.coaid = csa.coaid AND b.gttid = csa.gttid
					WHERE DATE(a.trans_date) < '{$year}-01-01'";
			}


			$begining_balance = $base->dbGetOne($sql);

			$begBalance = array();
			$begBalance = array_fill(1, 12, 0);

			$begBalance[1] = ($begining_balance) ? $begining_balance : 0;

			$sql = "SELECT a.cshid, a.cshname, b.csmid, b.csmname
							, COALESCE(SUM(ABS(CASE WHEN d.default_debet IS TRUE THEN f.debet - f.credit ELSE f.credit - f.debet END)), 0) AS amount
							, EXTRACT(MONTH FROM x.x::date) AS mon
					FROM cashflow_sentra_header a
					INNER JOIN cashflow_sentra_mapping b ON a.cshid = b.cshid
					INNER JOIN cashflow_sentra_assign c ON b.csmid = c.csmid
					INNER JOIN gl_coa d ON c.coaid = d.coaid
					CROSS JOIN generate_series('{$year}-01-01'::date, '{$year}-12-01', '1 month'::interval) x
					LEFT JOIN gl_trans e ON c.gttid = e.gttid AND EXTRACT(YEAR FROM e.trans_date) = '{$year}' AND EXTRACT(MONTH FROM e.trans_date) = EXTRACT(MONTH FROM x.x::date)
					LEFT JOIN gl_transdetail f ON e.gltid = f.gltid AND d.coaid = f.coaid
					GROUP BY a.cshid, b.csmid, EXTRACT(MONTH FROM x.x::date)
					ORDER BY a.cshid ASC, b.csmid, EXTRACT(MONTH FROM x.x::date)";
			$rs = $base->dbQuery($sql);

			$totals = array();
			$monthlyTotals = array();
			while (!$rs->EOF) {
				$cur_cshname = $rs->fields['cshname'];
				$cur_csmname = $rs->fields['csmname'];
				$mon = (int) $rs->fields['mon'];

				if (!isset($monthlyTotals[$cur_cshname])) {
					$monthlyTotals[$cur_cshname] = array();
				}

				if(!isset($monthlyTotals[$cur_cshname])){
					$monthlyTotals[$cur_cshname] = array_fill(1, 12, 0);
				}

				$header='';
				$total_cat='';

				if($rs->fields['cshname']!=$cshname){
					$header = "<tr style='background-color: #ccc;'><td colspan='13'>".$rs->fields['cshname']."</td></tr>";

					$total_cat = "<tr style='background-color: #ccc;'>
								<td>Total ".$cshname."</td>";
					for ($bulan = 1; $bulan <= 12; $bulan++) {
						$total_cat .= "<td align='right'>" .$this->format_money($base, $monthlyTotals[$cshname][$bulan]) . "</td>";
					}
					$total_cat .= "</tr>
						<tr>
							<td colspan='13'>&nbsp;</td>
						</tr>";

					if($cshname == ''){
						$total_cat = '';
					}

					$cshname = $rs->fields['cshname'];
					$total_amount = 0;
				}

				$tpl->assignDynamic('row', array(
					'VHEAD' => $header,
					'VSHEAD' => $total_cat,
					'nama' => $rs->fields['cshname'].' - '.$rs->fields['csmname'],
				));

				for ($j = 1; $j <= 12; $j++)
				{
						//$totals[$cur_cshname][$cur_csmname][$j] += $rs->fields['amount'];

						$monthlyTotals[$cur_cshname][$j] +=  $rs->fields['amount'];

						$tpl2->assignDynamic('row_data_bln', array(
								'data' => $this->format_money($base, $rs->fields['amount']),
						));
						$tpl2->parseConcatDynamic('row_data_bln');
						$rs->moveNext();
				}

				$tpl->parseConcatDynamic("row");

				if ($rs->fields['cshname'] == '') {
					$keys = array_keys($monthlyTotals);
					$lastKey = $keys[count($keys) - 1];
					$lastTotals = $monthlyTotals[$lastKey];

					$total_cat= "<tr style='background-color: #ccc;'>
									<td>Total ".$lastKey." </td>";
					for ($bulan = 1; $bulan <= 12; $bulan++) {
							$total_cat .= "<td align='right'>" . $this->format_money($base, $lastTotals[$bulan]) . "</td>";
					}
					$total_cat .= "</tr>
									<tr>
									<td colspan='13'>&nbsp;</td>
								</tr>";

					$tpl->assignDynamic('row', array(
						'VHEAD' => '',
						'tr_style' => 'style="display: none"',
						'VSHEAD' => $total_cat,
						'nama' => '',
					));

					$tpl->parseConcatDynamic("row");
				}

				$tpl3->emptyparsedpage();
			}

			$netBalance = $endBalance = array();
			$endBalance = array_fill(1, 12, 0);

			for ($j = 1; $j <= 12; $j++)
			{
				$in = isset($monthlyTotals['Cash Inflow'][$j]) ? $monthlyTotals['Cash Inflow'][$j] : 0;
				$out = isset($monthlyTotals['Cash Outflow'][$j]) ? $monthlyTotals['Cash Outflow'][$j] : 0;
				$fin_act = isset($monthlyTotals['Financing Activities'][$j]) ? $monthlyTotals['Financing Activities'][$j] : 0;
				$opening = isset($begBalance[$j]) ? $begBalance[$j] : 0;

				$netBalance[$j] = $in - $out - $fin_act;
				$end = $opening + $in - $out - $fin_act;

				$endBalance[$j] = $end;
				$begBalance[$j+1] = $end;
			}
				
			if($begBalance){
				$tpl->assignDynamic('row_start', array(
					'VHEAD' => '',
					'VSHEAD' => '',
					'nama' => 'Cash & Cash Equivalent Opening Balance',
					'tr_style' => "style='background-color: #ccc;'"
				));

				for ($j = 1; $j <= 12; $j++)
				{
					$tpl4->assignDynamic('row_start_data_bln', array(
						'data' => $this->format_money($base, $begBalance[$j]),
					));
					$tpl4->parseConcatDynamic('row_start_data_bln');
				}

				$tpl->parseConcatDynamic("row_start");
				$tpl5->emptyparsedpage();
			}

			if($netBalance){
				$tpl->assignDynamic('row', array(
					'VHEAD' => '',
					'VSHEAD' => '',
					'nama' => 'Net Operating Cash Balance',
					'tr_style' => "style='background-color: #ccc;'"
				));

				for ($j = 1; $j <= 12; $j++)
				{
					$tpl2->assignDynamic('row_data_bln', array(
						'data' => $this->format_money($base, $netBalance[$j]),
					));
					$tpl2->parseConcatDynamic('row_data_bln');
				}

				$tpl->parseConcatDynamic("row");
				$tpl3->emptyparsedpage();
			}

			if($endBalance){
				$tpl->assignDynamic('row', array(
					'VHEAD' => '',
					'VSHEAD' => '',
					'nama' => 'Cash Ending Balance',
					'tr_style' => "style='background-color: #ccc;'"
				));

				for ($j = 1; $j <= 12; $j++)
				{
					$tpl2->assignDynamic('row_data_bln', array(
						'data' => $this->format_money($base, $endBalance[$j]),
					));
					$tpl2->parseConcatDynamic('row_data_bln');
				}

				$tpl->parseConcatDynamic("row");
				$tpl3->emptyparsedpage();
			}
			
			$header_print = $this->temp_kop_surat($base);

			$header_excel = $this->temp_kop_excel($base);
			$tpl->assign(array(
				'header_print' => $header_print,
				'header_excel' => $header_excel,
				'TITLE' => $base->GetLang('Report Cashflow Sentra'),
				'CB_YEAR' => $d->get_combo_option_year(date('Y'), date('Y')-3, date('Y') + 1),
			));

			$this->tpl = $tpl;
        } /*}}}*/
}
