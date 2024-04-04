<?php
/**
 * @author M. Shandy
 * TODO:
 * - 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class perkembangan_inap extends patient
{
	var $tpl = "";
	var $modname = "Patient";

	function patient_list_ops_select_catper($base)/*{{{*/
  {
		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
		$tpl = $base->_get_tpl('patient_form_catper_window.html');
		$tpl->defineDynamicBlock('row','row7');

	$sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
	$rs = $base->dbquery($sql);
	
	$tpl->assign('TITLE', $base->getLang('CATATAN KEPERAWATAN') );
	$tpl->assign('TANGGAL', $base->getLang('Tanggal') );
	$tpl->assign('WAKTU', $base->getLang('Waktu') );
	$tpl->assign('CATATAN_DOKTER', $base->getLang('Catatan Dokter') );
	$tpl->assign('CATATAN_PERAWAT', $base->getLang('Catatan Perawat') );
	$tpl->assign('DOKTER', $base->getLang('Dokter'));
	$tpl->assign('PERAWAT', $base->getLang('Perawat') );
	$tpl->assign('USE', $base->getLang('Gunakan Tanda Ini') );
	$tpl->assign('TUTUP', $base->getLang('Tutup') );
	$tpl->assign('SAVE', $base->getLang('Simpan') );

	$tpl->assign(array(
                 'VNOREG' => $this->get_admit_id($rs->fields('regpid')),
								'NAME_REAL' => $rs->fields('name_real'),
								'NAME_FAMILY' => $rs->fields['name_family'],
								'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
								'KELAS' => $rs->fields['roomprefix'],
								'RUANG' => $rs->fields['room_prefix'],
								'BED' => $rs->fields['bed_prefix'],
								'DATENOW' => date('d/m/Y',time()),
								'TIMENOW' => date('H:m',time()),
								'REGPID' => $rs->fields['regpid'],
								'PID' => $rs->fields['pid']
                             
                                ));
	$sql2 = "SELECT 
			catperid, regpid, perawat, catatan, obat, to_char(jam,'HH24:MI') as jam, tanggal, is_obat, is_catatan
			FROM ops_catper WHERE regpid='{$regpid}'";
	
	$rs2 = $base->dbquery($sql2);

    if ($rs2->EOF)
    {
      $tpl->Assign('row','');
    }

    $i = 0;
    while (!$rs2->EOF)
    {
      $i++;
      $tpl->assignDynamic('row', array(
						'DATE' => $d->dbtstamp2string($rs2->fields['tanggal']),
						'TIME' => $rs2->fields['jam'],
						'NOTE' => $rs2->fields['catatan'],
						'NURSE' => $rs2->fields['perawat'],
						'OBAT' => $rs2->fields['obat'],
						'CHECKED' => ($rs2->fields['is_obat']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'',
						'CHECKED2' => ($rs2->fields['is_catatan']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'' 
        
		));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
	}

	$sql7="SELECT y.short_id||'. '||z.name_real||' '||y.ir_code AS doctor FROM person z,emp y WHERE z.is_doctor='t' AND z.pid=y.pid";	
	$rs7=$base->dbquery($sql7);
	if ($rs7->EOF)
	{
		$tpl->assign('row7','');
	}
	while (!$rs->EOF)
	{
		$tpl->assignDynamic('row7',array(
			'DOCTER'=>$rs->fields['doctor']
		));
		$tpl->parseConcatDynamic('row7');
		$rs->MoveNext();
	}

	$this->tpl = $tpl;
    return;
  }/*}}}*/

}
?>
