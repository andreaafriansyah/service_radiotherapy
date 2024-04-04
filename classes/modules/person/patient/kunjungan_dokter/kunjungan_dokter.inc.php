<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/

class Kunjungan_Dokter extends Patient
{
  var $modname = 'Kunjungan Dokter';
	
  function kunjungan_dokter(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("patient: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("kunjungan_dokter: no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

  function sub_cmd_kunjungan($base)/*{{{*/
  {
    $cmd = $this->get_var('cmd');
    $func = 'cmd_' . $cmd;
    if (method_exists($this,$func))
    {
      $this->$func($base);
    }
    else
    {
      $this->cmd_list_kunjungan($base);
    }
  }/*}}}*/

  function cmd_list_kunjungan($base)/*{{{*/
  {
    $d = new dateparse;
		$tpl = $base->_get_tpl('kunjungan_dokter_list.html');
		$tpl->defineDynamicBlock('row');
    //ilangin block 'other'
    $tpl->assign('other','');

    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $sql = "SELECT a.*,b.*,c.name_real,d.name_formal 
						FROM regpatient a,kunjungan_dokter b,person c,department d
						WHERE (a.regpid={$regpid} AND a.regpid=b.regpid AND b.pid=c.pid AND b.did=d.did)";
//echo "<pre>$sql</pre>";
    $rs = $base->dbquery($sql);
    /*if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      return;
    }*/
    $this->_fill_static_kunjungan($base,$tpl);
		//list kunjungan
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
					'VTGL' => $d->dbtstamp2string($rs->fields['tgl_kunjungan']),
					'VDEPT'	=> '&nbsp;' . $rs->fields['name_formal'],
					'VDOC'=> '&nbsp;' . $rs->fields['name_real'],
					'PILIH'   => $base->getLang('Pilih'),
					'SID'	=> SID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    //menu
    $med_menu = $this->_get_med_menu($base,$regpid);
    $tpl->assign('MED_MENU',$med_menu,'template');
    $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
    $tpl->assign('OPS_MENU',$ops_menu,'template');
		
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_view_diagnosa($base)/*{{{*/
  {
		$d = new dateparse;
		$tpl = $base->_get_tpl('patient_kunjungan_dokter_view.html');

		$regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $kdid  = @intval($this->get_var('kdid'));
		//info pasien
		$sql = "SELECT a.pid,a.name_real,a.name_family,c.tgl_kunjungan,(to_char(c.tgl_kunjungan,'HH24:MI')) as jam,c.diagnosa,d.nama,e.name_formal
            FROM person a,regpatient b,kunjungan_dokter c,list_dokter d,department e
						WHERE 
              b.regpid={$regpid} AND a.pid=b.pid AND b.regpid=c.regpid AND 
              c.kdid={$kdid} AND d.pid=c.pid AND c.did=e.did";
		$rs = $base->dbquery($sql);
		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Hasil Diagnosa'),
					'NO_REG'	=>	$base->getLang('No. REG'),
					'VNO_REG'	=>	$this->get_admit_id($regpid),
					'REGPID'	=>	$regpid,
					'PID'	=> $rs->fields['pid'],
          'NAME_DOKTER' => $rs->fields['nama'],
          'NM_DEPARTMENT' => $rs->fields['name_formal'],
          'DIAG' => nl2br(htmlentities($rs->fields['diagnosa'])),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'VNAME_PATIENT'	=>	$rs->fields['name_real']." ".$rs->fields['name_family'],
					'NO_RM'	=>	$base->getLang('No Rekam Medis'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'DEPARTMENT'	=>	$base->getLang('Department'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'TANGGAL'	=>	$base->getLang('Tanggal'),
					'WAKTU'	=>	$base->getLang('Waktu'),
					'CATATAN'	=>	$base->getLang('Diagnosa'),
					'SAVE'	=>	$base->getLang('Simpan'),
					'BATAL'	=>	$base->getLang('Tutup'),
					'DATENOW'	=>	$d->dbtstamp2string($rs->fields['tgl_kunjungan']),
					'TIMENOW'	=>	$rs->fields['jam']
					));

    $this->tpl = $tpl;
  }/*}}}*/

	//==============================private==================
  function _fill_static_kunjungan($base,&$tpl)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);
		$tpl->assign(array(
      'TITLE'   => $base->getLang('List Visite Dokter'),
      'TAMBAH'  => $base->getLang('Tambah'),
      'TUTUP'   => $base->getLang('Tutup'),
			'REGPID'  => $regpid,
			'SID'	=> SID
    ));
  }/*}}}*/
	
	//==================add diagnosa================
	function sub_add_diagnosa($base)/*{{{*/
	{
		$d = new dateparse;
		$tpl = $base->_get_tpl('add_kunjungan_dokter.html');
		$tpl->defineDynamicBlock(array('row1','row2'));
		
		$regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);
		//info pasien
		$sql = "SELECT a.pid,a.name_real,a.name_family,
              (SELECT c.hcid FROM hotel_class c,hotel_room d,hotel_bed e
               WHERE c.hcid=d.hcid AND d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as hcid
            FROM person a,regpatient b
						WHERE (b.regpid={$regpid} AND a.pid=b.pid)";
		$rs = $base->dbquery($sql);
    //kelas
    $sql = "SELECT class_name,hcid FROM hotel_class";
    $rs2 = $base->dbquery($sql);
    $kelas = $rs2->getMenu2('hcid',$rs->fields['hcid'],false,false,0,'class="textbox"');
		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Tambah Diagnosa'),
					'NO_REG'	=>	$base->getLang('No. REG'),
					'VNO_REG'	=>	$this->get_admit_id($regpid),
					'REGPID'	=>	$regpid,
					'PID'	=> $rs->fields['pid'],
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'VNAME_PATIENT'	=>	$rs->fields['name_real']." ".$rs->fields['name_family'],
					'NO_RM'	=>	$base->getLang('No Rekam Medis'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'KELAS'	=>	$base->getLang('Kelas Kamar'),
					'VKELAS'	=>	$kelas,
					'DEPARTMENT'	=>	$base->getLang('Department'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'TANGGAL'	=>	$base->getLang('Tanggal'),
					'WAKTU'	=>	$base->getLang('Waktu'),
					'CATATAN'	=>	$base->getLang('Diagnosa'),
					'SAVE'	=>	$base->getLang('Simpan'),
					'BATAL'	=>	$base->getLang('Batal'),
					'DATENOW'	=>	date("Y/m/d"),
					'TIMENOW'	=>	date("H:i")
					));
		//info department
		$sql = "SELECT did,name_formal FROM department ORDER BY name_formal";
		$rs = $base->dbquery($sql);
		//assign department
		if ($rs->EOF)	$tpl->assign('row1','');
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row1',array(
					'DID'	=>	$rs->fields['did'],
					'NM_DEPARTMENT'	=>	$rs->fields['name_formal']
					));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
		//info dokter		
		$sql = "SELECT pid,name_real FROM person WHERE is_doctor='t' ORDER BY name_real";
		$rs = $base->dbquery($sql);
		//assign department
		if ($rs->EOF)	$tpl->assign('row2','');
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row2',array(
					'PID_DOC'	=>	$rs->fields['pid'],
					'NAME_DOKTER'	=>	$rs->fields['name_real']
					));
			$tpl->parseConcatDynamic('row2');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_add_diagnosa($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);
		$pid = $this->get_var('pid');
    $pid = @intval($pid);
		$id_dok=@intval($this->get_var('id_dokter'));
		$did=@intval($this->get_var('did'));		
    $myid = $_SESSION['userdata']->pid;
		$hcid=@intval($this->get_var('hcid'));		
		//sql insert
		$sql = "INSERT INTO kunjungan_dokter(pid,did,regpid,diagnosa,create_id,modify_id,hcid) VALUES($id_dok,$did,'{$regpid}','{$this->P['diagnosa']}','{$myid}','{$myid}','{$hcid}')";
		$rs = $base->dbquery($sql);
		
		die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
		//die("<script language='javascript'>document.write('Diagnosa Saving to DataBase...');window.opener.location.replace('?mod=kunjungan_dokter&cmd=select_kunjungan&regpid=".$regpid."&pid=".$pid."&".SID."');window.close();</script>");
	
	}/*}}}*/


}
?>
