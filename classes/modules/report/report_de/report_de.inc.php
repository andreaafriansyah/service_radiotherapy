<?php
	/** 
  		* @author Rahmat <rahmat.hidayat@terakorp.com>
  		* August 2018
	*/

	loadClass('dateparse');
	class report_de extends report
	{
		var $tpl = "";
		var $modname = "Report Diagnostic Electromedic";
		var $errormsg = "";

		function report_de (&$base, $submenu = "") /*{{{*/
		{
			if (!defined("BASE_LOADED")) die("report_de: base class not loaded");

	    	// run parent's constructor
	    	$this->modules();

	    	if (method_exists($this, "sub_$submenu"))
	    	{
      			$func = "sub_$submenu";
      			$this->$func($base);
	    	}
	    	else htmldie("report: no submenu '$submenu' function");

	    	return $this;
		} /*}}}*/

	  	function sub_controller ($base) /*{{{*/
	  	{
	  		$submenu = $this->get_var('cmd');

	    	if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu)))
	    	{
		      	$func = "sub_$submenu";
		      	$this->$func($base);
	    	}
	    	else return $this->sub_daily_report($base);
		} /*}}}*/

		function sub_daily_report ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = 1;

			$tpl = $base->_get_tpl('de_daily_report.html');

			$dp = New DateParse;
			$xls = $this->get_var('xls');
			$tipe = $this->get_var('type', 'Daily');
			$m = $this->get_var('m', date('m'));
			$y = $this->get_var('y', date('Y'));
			$print = $this->get_var('print');
			$m = sprintf('%02d', $m);

			if ($xls)
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=de_daily_report_'.$tipe.'.xls');

				$tpl->assign(array(
					'filter'	=> '',
					'SHOWPRINT'	=> 'none',
				));
			}

			if ($print)
			{
				$tpl->assign(array(
					'filter'	=> '',
					'SHOWPRINT'	=> 'none',
					'PRINTYES'	=> '<script>window.print();window.close();</script>'
				));
			}
			else
				$tpl->assign('PRINTYES', '');

			$tpl->assign(array(
				'Daily Report'	=> $tipe == 'Daily' ? "Daily Report" : "Monthly Report",
				'cbm' 			=> $dp->get_combo_option_month_long($m),
				'cby' 			=> $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
				'vperiode' 		=> $tipe == 'Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
				'DSELECT'		=> $tipe == 'Daily' ? 'selected' : '',
				'MSELECT'		=> $tipe == 'Monthly' ? 'selected' : '',
				'SID' 			=> MYSID,
			));

			$jumhar = $tipe == 'Daily' ? cal_days_in_month(CAL_GREGORIAN, $m, $y) : 12;

			for ($i = 1; $i <= $jumhar; $i++)
			{
				$i = sprintf('%02d', $i);
				$tgl .= '<th>'.$i.'</th>';
				$arr_hari[$i] = $i;
			}

			$week[1] = ['1', '7'];
			$week[2] = ['8', '14'];
			$week[3] = ['15', '21'];
			$week[4] = ['22', '28'];

			if ($jumhar > 28) $week[5] = ['29', $jumhar];

			$jml_week = $tipe == 'Daily' ? count($week) : 0;

			foreach ($week as $id => $minggu)
			{
				$daily .= '<th>'.$minggu[0] .' - '. $minggu[1] .'</th>';
				$arr_week[$id] = $minggu;
			}

			$addSQL = $tipe == 'Daily' ? "TO_CHAR(a.tgl_tindakan, 'DD')" : "TO_CHAR(a.tgl_tindakan, 'MM')";
			$addSQL2 = $tipe == 'Daily' ? "AND TO_CHAR(a.tgl_tindakan, 'MM-YYYY') = '$m-$y'" : "AND TO_CHAR(a.tgl_tindakan, 'YYYY') = '$y'";

			$sql = "SELECT b.ptiid, b.tdkcode, b.tdkname, $addSQL AS tgl, COUNT(a.ptid) AS jml
					FROM patient_tindakan a
					INNER JOIN poly_tdk_list b ON b.ptiid = a.ptiid
					INNER JOIN poly_tdk_list_sub c ON c.ptiid = b.ptiid
					INNER JOIN poly_tdk_sub d ON d.ptsid = c.ptsid
					INNER JOIN department e ON e.did = d.did
					WHERE e.dept_code = 'ED' AND b.is_del = 'f' $addSQL2
					GROUP BY b.ptiid, b.tdkcode, b.tdkname, tgl
					ORDER BY b.tdkname";
			$rs = $base->dbQuery($sql);

			while (!$rs->EOF)
			{
				$tanggal = $rs->fields['tgl'];
				$tg = ltrim($tanggal,'0');

				$ritem[$rs->fields['ptiid']] = $rs->fields['tdkname'];
				$rqty[$rs->fields['ptiid']][$tanggal] = $rs->fields['jml'];

				foreach ($arr_week as $id => $mng)
				{
					if ($tg >= $mng[0] && $tg <= $mng[1])
					{
						$rweek[$rs->fields['ptiid']][$id] += $rs->fields['jml'];
						$rtotal['week'][$id] += $rs->fields['jml'];
					}
				}

				$rtotal_sub[$rs->fields['ptiid']] += $rs->fields['jml'];
				$rtotal['tgl'][$tanggal] += $rs->fields['jml'];
				$rtotalall += $rs->fields['jml'];

				$rs->MoveNext();
			}

			$row = '';
			$tr_total_akhir = '<tr><td colspan="2" align="right"><b>TOTAL</b></td>';
			if (is_array($ritem) && count($ritem) > 0) 
			{
				$no = 1;
				foreach ($ritem as $ptiid => $name)
				{
					$total = 0;
					$detail = '';
					foreach ($arr_hari as $hari)
					{
						$jumlah = $rqty[$ptiid][$hari] ? $rqty[$ptiid][$hari] : 0;
						$detail .= '<td align="center">'.$jumlah.'</td>';
					}

					$detail .= '<td align="center">'.$rtotal_sub[$ptiid].'</td>';

					if ($tipe == 'Daily')
					{
						foreach ($arr_week as $mg => $v)
						{
							$jumlah = $rweek[$ptiid][$mg] ? $rweek[$ptiid][$mg] : 0;
							$detail .= '<td align="center">'.$jumlah.'</td>';
						}
					}

					$row .= '<tr>
								<td align="center">'.$no++.'</td>
								<td>'.$name.'</td>
								'.$detail.'
							</tr>';
				}

				foreach ($rtotal as $id => $val)
				{
					$tr_total_tgl = '';
					foreach ($arr_hari as $hari)
					{
						$jumlah = $rtotal['tgl'][$hari] ? $rtotal['tgl'][$hari] : 0;
						$tr_total_tgl .= '<td align="center"><b>'.$jumlah.'</b></td>';
					}

					$tr_total_week = '';
					if ($tipe == 'Daily')
					{
						foreach ($arr_week as $mg => $v)
						{
							$jumlah = $rtotal['week'][$mg] ? $rtotal['week'][$mg] : 0;
							$tr_total_week .= '<td align="center"><b>'.$jumlah.'</b></td>';
						}
					}
				}

				$tr_total_akhir .= $tr_total_tgl;
				$tr_total_akhir .= '<td align="center"><b>'.$rtotalall.'</b></td>';
				$tr_total_akhir .= $tr_total_week;
			}
			else
			{
				$colspan_empty = $jumhar + $jml_week + 3;
				$row = '<tr>
							<td align="center" colspan="'.$colspan_empty.'">Data Kosong</td>
						</tr>';

				foreach ($arr_hari as $hari)
					$tr_total_akhir .= '<td align="center"><b></b></td>';

				$tr_total_akhir .= '<td align="center"><b></b></td>';

				if ($tipe == 'Daily')
				{
					foreach ($arr_week as $mg => $v)
						$tr_total_akhir .= '<td align="center"><b></b></td>';
				}
			}

			$tr_total_akhir .= '</tr>';

			$tpl->assign(array(
				'DAY'				=> $tipe == 'Daily' ? 'Tanggal' : 'Bulan',
				'ROW'				=> $row.$add,
				'LTGL'				=> $tgl,
				'LW'				=> $tipe == 'Daily' ? $daily : '',
				'Total'				=> $tipe == 'Daily' ? 'Total' : 'YTD '.$y,
				'colspan_weekly'	=> $jml_week,
				'colspan'			=> $jumhar,
				'display_daily'		=> $tipe == 'Daily' ? '' : 'none',
				'TR_TOTAL'			=> $tr_total_akhir,
			));

			$this->tpl = $tpl;
		} /*}}}*/
	}
?>