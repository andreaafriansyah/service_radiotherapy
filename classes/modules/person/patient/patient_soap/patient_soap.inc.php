<?php
/**
  * @author dadan
  * last: thur Sep 30 2004
*/
loadclass('dateparse');
class patient_soap extends Patient
{
  var $modname = 'Patient SOAP';
  var $errmsg = '';
	
  function patient_soap(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("person.patient.patient_soap: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("person.patient.patient_soap : no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_list_soap_all($base);
  }/*}}}*/

	function sub_list_soap_all($base)
	{
		$tpl = $base->_get_tpl('patient_soap.html');
		$tpl->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$dp = new dateparse();
		
		$sql = "select x.*
				from (
				(select a.diag_date::text as diag_date, 
						(CASE WHEN b.is_inpatient='t' THEN
							(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x 
							WHERE x.hbid=b.current_bed_nr)
							 ELSE
							(SELECT x.name_short FROM department x 
							WHERE x.did=b.current_dept_nr)
						END) AS location,
						c.name_real as dokter,
						d.name_real as user_entry,
						a.diagnosa, a.resep
				from ops_diagnosa a
					join regpatient b on b.regpid=a.regpid
					join person c on c.pid=a.doctor_id
					join person d on d.pid=a.create_id
				where b.pid={$pid} and a.is_perawat='f')
				union all
				(select a.tgl, 
						(CASE WHEN b.is_inpatient='t' THEN
							(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x 
							WHERE x.hbid=b.current_bed_nr)
							 ELSE
							(SELECT x.name_short FROM department x 
							WHERE x.did=b.current_dept_nr)
						END) AS location,
						a.nama as dokter,
						a.input_by,
						a.notes, '' as resep
				from v_visite a
					join regpatient b on b.regpid=a.regpid
				where a.regpid in (select x.regpid from regpatient x where x.pid={$pid}) and a.notes <> 'Entry to system for billing concern' )
				) x order by x.diag_date";
		$rs = $base->dbQuery($sql);	
		
		if($rs->EOF)
			$tpl->assign('row', $base->getLang('Tidak ada data'));
		else {
			while(!$rs->EOF)
			{
				$resep = "";
				if($rs->fields['resep']) 
				{
					$resep = '<u><b>RESEP : </b></u><br>';
					$resep .= nl2br($rs->fields['resep']);
				}
				$tpl->assignDynamic('row', array(
					'DATE' => $dp->dbtstamp2stringlong($rs->fields['diag_date']),
					'VDEPT' => $rs->fields['location'],
					'VDOC' => $rs->fields['dokter'],
					'VENTRY' => $rs->fields['user_entry'],
					'NOTE' => $rs->fields['diagnosa'],
					'VRESEP' => $resep,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
		$tpl->assign(array(
			'TITLE'=>$base->getLang('Informasi S.O.A.P'),
			'Tanggal'=>$base->getLang('Tanggal'),
			'CATATAN'=>$base->getLang('Catatan'),
			'Tutup'=>$base->getLang('Tutup'),
			
			'norm'=>$this->get_medical_record_id($pid),
			'nama'=>$this->_get_patient_name($base,$pid),
		));
		
		$this->tpl = $tpl;
	}

	function sub_list_verif_soap($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('list_verif_soap.html');

		$user_id = $_SESSION['userdata']->pid;
		if ($_SESSION['userdata']->pid == 1) $user_id = -11;

		$base->db->setFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT COALESCE(NULLIF(TRIM(y.nama_bebas), ''), z.name_real) AS nama_pasien, y.pid, format_rm(y.pid) AS norm,
				b.room_prefix, a.name_formal, y.no_reg, COALESCE(y.kode_reg, '')||'#'||y.no_reg AS no_registrasi, x.regpid,
				COALESCE((SUM(x.id) FILTER (WHERE x.src = 1))::INT, 0) AS jml,
				COALESCE((SUM(x.id) FILTER (WHERE x.src = 2))::INT, 0) AS jml_askep
			FROM (
				SELECT 1 AS src, a.regpid, count(a.odid) AS id FROM ops_diagnosa a
				WHERE COALESCE(a.is_verif, FALSE) IS NOT TRUE AND a.verif_by = $user_id
				GROUP BY a.regpid
				UNION ALL
				SELECT 1 AS src, a.regpid, count(a.odpid) AS id FROM ops_diagnosa_perawat a
				WHERE COALESCE(a.is_verif, FALSE) IS NOT TRUE AND a.verif_by = $user_id
				GROUP BY a.regpid
				UNION ALL
				SELECT 1 AS src, a.regpid, count(a.catperid) AS id FROM ops_catper a
				WHERE COALESCE(a.is_verif, FALSE) IS NOT TRUE AND a.verif_by = $user_id
				GROUP BY a.regpid
				UNION ALL
				SELECT 1 AS src, a.regpid, count(a.kdid) AS id FROM kunjungan_dokter a
				WHERE COALESCE(a.is_verif, FALSE) IS NOT TRUE AND a.verif_by = $user_id
				GROUP BY a.regpid
				UNION ALL
				SELECT 2 AS src, a.regpid, count(a.adlid) AS id FROM askep_data_list a
				INNER JOIN regpatient b ON a.regpid = b.regpid
				WHERE a.butuh_verif IS TRUE AND COALESCE(a.is_verif, FALSE) IS NOT TRUE AND b.doctor_id = $user_id
				GROUP BY a.regpid
			) x
			INNER JOIN regpatient y ON x.regpid = y.regpid
			LEFT JOIN person z ON y.pid = z.pid
			INNER JOIN department a ON y.current_dept_nr = a.did
			LEFT JOIN vhotel_allbed b ON y.current_bed_nr = b.hbid
			GROUP BY x.regpid, y.pid, y.nama_bebas, z.name_real,
				y.no_reg, COALESCE(y.kode_reg, '')||'#'||y.no_reg,
				b.room_prefix, a.name_formal";
		$rs = $base->dbQuery($sql);
		$base->db->setFetchMode(ADODB_FETCH_DEFAULT);

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="5">Data tidak ditemukan...</td></tr>');
		}

		$no = 1;
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'tab' => ($rs->fields['jml_askep'] > 0) ? 'tabAssesment' : 'tabCater',
			));
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$sql_dept = "SELECT name_formal, name_formal FROM department
			WHERE (did = 5 OR (dept_type = '0' AND admit_inpatient AND admit_outpatient))
			ORDER BY name_formal";
		$rs_dept = $base->dbquery($sql_dept);
		$cb_dept = $rs_dept->getMenu2('did-label', null, true, false, 0, 'id="did-label" class="textbox"');

		$sql_room = "SELECT DISTINCT room_prefix, room_prefix FROM hotel_room ORDER BY room_prefix";
		$rs_room = $base->dbquery($sql_room);
		$cb_room = $rs_room->getMenu2('room-label', null, true, false, 0, 'id="room-label" class="textbox"');

		$tpl->assign(array(
			'TITLE' => $base->getLang('Daftar Pasien Butuh Verifikasi SOAP'),
			'CB_DEPT' => $cb_dept,
			'CB_ROOM' => $cb_room,
		));

		$this->tpl = $tpl;
	} /*}}}*/

}
?>
