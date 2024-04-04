<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Paket_Rumah_Bersalin extends Modules
{
  var $tpl     = "";
  var $modname = "Paket_Rumah_Bersalin";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function Paket_Rumah_Bersalin(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Paket_Rumah_Bersalin: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Paket_Rumah_Bersalin: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/paket_rumah_bersalin_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/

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
		else return $this->sub_edit_paket($base);
	}/*}}}*/

	function sub_edit($base)/*{{{*/
	{
		//print_r($this->P);exit;
		$tgl = @intval($this->get_var('tgl'));
		$bln = @intval($this->get_var('bln'));
		$thn = @intval($this->get_var('thn'));
		$jams = @explode(':',$this->get_var('jam'));
		$jam  = @intval($jams[0]);
		$menit  = @intval($jams[1]);

		$rec = array();
		$rec['tgl_bersalin'] = "$thn-$bln-$tgl $jam:$menit";
		
		$rec['asisten_id'] = $this->get_var('asisten_id');
		$rec['biaya_asisten'] = $this->get_var('biaya_asisten',0);
		$rec['biaya_kamar'] = $this->get_var('biaya_kamar',0);
		$rec['biaya_alkes'] = $this->get_var('biaya_alkes',0);
		$rec['regpid'] = $this->get_var('regpid',0);
		$rec['note_before'] = $this->get_var('note_before',0);
		$rec['note_after'] = $this->get_var('note_after',0);

		//cek edit
		$sql = "SELECT COUNT(opbid) FROM ob_paket_bersalin WHERE regpid={$rec['regpid']}";
		$cek = $base->dbGetOne($sql);
		if (@intval($cek) >= 1) //edit
		{
			$sql = "SELECT * FROM ob_paket_bersalin WHERE regpid={$rec['regpid']}";
			$rs = $base->dbquery($sql);
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['modify_time'] = date('Y-m-d H:i:s',time());
			
			//cek apakah bill closed atau belum ...
			$_sqlc = "SELECT bpid FROM bill_patient_row WHERE bill_id={$rs->fields['opbid']} AND bphid=14 AND regpid={$rec['regpid']}";
			$cekbpid = $base->dbgetOne($_sqlc);
			if ($cekbpid != '') // sudah diclosed !!!
			{
				$this->tpl = $this->get_error_page_closed_bill($base);
				return;
			}
			
			$sqli = $base->db->getUpdateSQL($rs,$rec,true,false);
		}
		else //baru
		{
			$sql = "SELECT * FROM ob_paket_bersalin WHERE 1=2";
			$rs = $base->dbquery($sql);
			$rec['modify_id']   = $_SESSION['userdata']->pid;
			$rec['modify_time'] = date('Y-m-d H:i:s',time());
			$rec['create_id']   = $_SESSION['userdata']->pid;
			$rec['create_time'] = $rec['modify_time'];
			$sqli = $base->db->getInsertSQL($rs,$rec,true,false);
		}

		//delete data lama
		//$sqlc = "DELETE FROM ob_paket_bersalin WHERE regpid={$rec['regpid']}";

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		//$ok = $base->dbquery($sqlc);
		$ok = true;
		if ($ok) $ok = $base->dbquery($sqli);

		if ($ok)
		{
			$base->db->commitTrans();
		}
		else
		{
			echo "<script language=\"javascript\">alert ('error: ".addslashes(rtrim($base->db->errormsg()))."');</script>";
			$base->db->rollbackTrans();
		}
		return $this->sub_edit_paket($base);
	}/*}}}*/

	function sub_edit_paket($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid',0);
		$new=($base->dbGetOne("SELECT opbid FROM ob_paket_bersalin WHERE regpid=$regpid")=='')? TRUE : FALSE;
		$edit=($this->get_var('act')=='edit')? TRUE : FALSE;
		
		if($edit||$new)
		{
			$tpl = $base->_get_tpl('paket_rumah_bersalin.html');
		}else{
			$tpl = $base->_get_tpl('paket_rumah_bersalin_view.html');
		}
/*
		$tpl->assign(array(
			'SID' => MYSID,
			'REGPID' => $this->get_var('regpid'),
			'VJAM' =>         date('H').":".date('i'),
			'VBIAYA_KAMAR' => '400000',
			'VBIAYA_ASST'  => '150000',
			'VBIAYA_ALKES' => '1200000',
			'BEFORE' => '',
			'AFTER'  => '',
		));
*/
		$assisten_id = 0;
		//cek apakah udah ada
		$sql = "SELECT * FROM ob_paket_bersalin WHERE regpid=$regpid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF) //udah ada
		{
			$tgls = explode(' ',$rs->fields['tgl_bersalin']);
			$jams = explode(':',$tgls[1]);
			$jam = $jams[0];
			$menit = $jams[1];
			$tpl->assign(array(
				'SID' => MYSID,
				'REGPID' => $regpid,
				'VJAM' =>         "$jam:$menit",
				'VBIAYA_KAMAR' => round($rs->fields['biaya_kamar'],0),
				'VBIAYA_ASST'  => round($rs->fields['biaya_asisten'],0),
				'VBIAYA_ALKES' => round($rs->fields['biaya_alkes'],0),
				'BEFORE' => $rs->fields['note_before'],
				'AFTER'  => $rs->fields['note_after'],
			));

			$assisten_id = $rs->fields['asisten_id'];
		}
		else
		{
			$tgls = explode(' ',date('Y-m-d H:i:s',time()));
			$jams = explode(':',$tgls[1]);
			$jam = $jams[0];
			$menit = $jams[1];
			/*if(!$edit||!$new)
			{
				$tpl->assign(array(
					'SID' => MYSID,
					'REGPID' => $regpid,
					'VJAM' =>         "",
					'VBIAYA_KAMAR' => '',
					'VBIAYA_ASST'  => '',
					'VBIAYA_ALKES' => '',
					'BEFORE' => '',
					'AFTER'  => '',
				));
			}
			else
			{*/
		$tpl->assign(array(
			'SID' => MYSID,
			'REGPID' => $this->get_var('regpid'),
			'VJAM' =>         date('H').":".date('i'),
			'VBIAYA_KAMAR' => '400000',
			'VBIAYA_ASST'  => '150000',
			'VBIAYA_ALKES' => '1200000',
			'BEFORE' => '',
			'AFTER'  => '',
		));

			//}

		}


		$sql = "SELECT nama,pid FROM list_dokter_perawat";
		$rs = $base->dbquery($sql);
		$d=substr($tgls[0],8,2);
		$m=substr($tgls[0],5,2);
		$cury=substr($tgls[0],0,4);
    //$cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;
		
		if($edit||$new)
		{
			$tpl->assign(array(
				'DATENOW'  => dateparse::get_combo_option_date(date($d,time())),
				'MONTHNOW'  => dateparse::get_combo_option_month(date($m,time())),
				'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
				'VASST'=> $rs->getMenu2('asisten_id',$assisten_id,true,false,0,'class="textbox"'),
			));
		}else{
			$tpl->assign(array(
				'DATENOW'  => $d,
				'MONTHNOW'  => $m,
				'YEARNOW'  => $cury,
				'VASST' => $base->dbGetOne("SELECT nama FROM list_dokter_perawat WHERE pid='".$assisten_id."'"),
			));
		}


		
		$this->tpl = $tpl;
	}/*}}}*/



}

?>
