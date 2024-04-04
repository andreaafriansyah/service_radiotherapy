<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/
loadclass('dateparse');
class Tindakan_Dokter extends Patient
{
  var $modname = 'Tindakan Dokter';
  var $errmsg = '';
	
  function tindakan_dokter(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Tindakan_Dokter: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("tindakan_dokter: no submenu '$submenu' function");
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
    else return $this->sub_list_tindakan($base);
  }/*}}}*/

  function sub_list_tindakan($base)/*{{{*/
  {
    $d = new dateparse;
		$tpl = $base->_get_tpl('patient_tindakan_dokter.html');
		$tpl->defineDynamicBlock('row');


    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }

    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,c.name_real,c.name_marga,d.name_formal,
            (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
            (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

	 if ($regpid<$rs->fields['max_regpid'])
		 {
				$tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
		 }else{
				$tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
		 }


    $sql = "SELECT b.tdkname,b.ptiid
            FROM poly_tdk_sub a,poly_tdk_list b 
            WHERE a.ptsid=b.ptsid AND a.did='{$rs->fields['current_dept_nr']}'";
    $rs2 = $base->dbquery($sql);
    $tdk = $rs2->getMenu2('ptiid','',false,false,0,'class=textbox');

    $tpl->assign(array(
      'NOREG' => $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
      'NAME_UNIT' => $rs->fields['name_formal'],
      'NAME_REAL' => $rs->fields['name_real'],
      'NAME_FAMILY' => $rs->fields['name_marga'],
      'RUANG' => $rs->fields['namabed'],
      'DOCTOR_ID' => $rs->fields['doctor_id'],
      'TINDAK' => $tdk,
      'REGPID'=> $regpid,
      'PID'=> $this->get_var('pid'),
      'SID' => MYSID,
      'NAME_DOKTER' => $rs->fields['nama_dokter']));

    $sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname,b.jumlah
						FROM regpatient a,patient_tindakan b,person c,department d,poly_tdk_list e
						WHERE 
            (a.regpid={$regpid} AND a.regpid=b.regpid AND a.pid=c.pid 
             AND a.current_dept_nr=d.did AND b.ptiid=e.ptiid)
            ORDER BY b.tgl_tindakan";
    $rs = $base->dbquery($sql);
    $this->_fill_static_tindakan($base,$tpl);
		//list tindakan
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row',array(
					'KDID'    => $rs->fields['kdid'],					
					'REGPID'  => $regpid,
					'DATE' => $d->dbtstamp2string($rs->fields['tgl_tindakan']),
					'ACT'	=> '&nbsp;' . $rs->fields['tdkname'],
					'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'],
					'TIME'   => $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
					'JML'	=> $rs->fields['jumlah'],
					'SID'	=> MYSID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    $this->tpl = $tpl;
  }/*}}}*/

	//==============================private==================
  function _fill_static_tindakan($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

		$tpl->assign(array(
      'NO_REG'  => $base->getLang('No. Registrasi'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'NO_RM'  => $base->getLang('No. Rekam Medis'),
      'INFO'  => $base->getLang('Info Ruang Inap'),
      'UNIT'  => $base->getLang('Unit / Departemen'),
      'DOKTER'  => $base->getLang('Dokter Pemeriksa'),
      'TANGGAL'  => $base->getLang('Tanggal'),
      'WAKTU'  => $base->getLang('Waktu'),
      'TINDAKAN'  => $base->getLang('Tindakan'),
      'JUMLAH'  => $base->getLang('Jumlah'),
      'CATATAN'  => $base->getLang('Catatan'),
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'TITLE'   => $base->getLang('List Tindakan Dokter'),
      'SAVE'  => $base->getLang('Tambah'),
      'TUTUP'   => $base->getLang('Tutup'),
			'SID'	=> SID
    ));
  }/*}}}*/

  function sub_add_tindakan($base)/*{{{*/
  {
    $doctor_id = $this->get_var('doctor_id');
    $jumlah = @intval($this->get_var('jumlah'));
		if(trim($doctor_id)=='')$doctor_id = $_SESSION['userdata']->pid;

    $regpid = $this->get_var('regpid');
    $tm = $this->get_var('tgl').'-'.$this->get_var('bln').'-'. $this->get_var('thn') .' '.$this->get_var('waktu');
    
    $sql = "SELECT * FROM patient_tindakan WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

    $record = array();
    $record['tgl_tindakan'] = $tm;
    $record['ptiid'] = $this->get_var('ptiid');
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $doctor_id;
    $record['diagnosa'] = $this->get_var('diagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['modify_id'] = $_SESSION['userdata']->pid;
    $record['jumlah'] = $jumlah;

    //if($this->get_var('Submit'))
		//{
				$sql = $base->db->getInsertSQL($rs,$record);

				$base->kcfg['soft_error'] = TRUE;
				$base->dbquery($sql);
				$base->kcfg['soft_error'] = FALSE;

				if ($rs == false)
				{
					$this->errmsg = $base->getLang('Kesalahan Insert.');
				}
	//	}
    return $this->sub_list_tindakan($base);
  }/*}}}*/

}
?>
