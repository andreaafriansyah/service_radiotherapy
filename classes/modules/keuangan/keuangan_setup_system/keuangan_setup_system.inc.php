<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2004-01-01
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('base.autoweb');
class keuangan_setup_system extends Keuangan
{
  var $tpl = "";
  var $modname = "Setup System Keuangan";
  var $errmsg = '';

  //parameter 'base' is a caller class that extends base class
  function keuangan_setup_system(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan_setup_system: base class not loaded");

    //run parent's constructor
    $this->Keuangan($base,$submenu);

    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_setup_system_flow.png');
    $this->tpl = $tpl;
	}/*}}}*/

  function sub_keuangan_setup_system_menu ($base)/*{{{*/
  {
    loadclass('modules.keuangan');
    $app = new keuangan($base,'setup_menu');
    $this->tpl = $app->tpl;
  }/*}}}*/
  
  function sub_keuangan_setup_system_menu_orig($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      //$base->getLang('C.O.A khusus')=> '?mod=keuangan_setup_system&cmd=list_system_coa&' . SID,
      $base->getLang('Transaksi khusus')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
      $base->getLang('Kode Transaksi') => '?mod=keuangan_setup_system&cmd=master_transaction&' . MYSID,
      $base->getLang('Kode Transaksi Departemen') => '?mod=dept_coaid&&' . MYSID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  //------------------ start [SYSTEM Chart Of Account]----------------------
  
	function sub_list_system_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_setup_system_coa_list.html');
		$tpl->defineDynamicBlock(array('row','colname'));
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'TITLE' => 'Setup C.O.A Khusus untuk System',
					'GCTID' => $gctid,
					'TITLE_NAME' => $base->getLang('Deskripsi System Akun'),
					'TITLE_TYPE' => $base->getLang('No. Akun'),
					'TITLE_BAL' => $base->getLang('Tipe Akun')));

		//select coa
		$sql = "SELECT a.*,b.coacode,b.coaname,c.gctname,c.gctcode 
            FROM system_coa a,gl_coa b,gl_coa_type c
            WHERE a.coaid=b.coaid AND a.gctid=c.gctid
						ORDER BY a.keyname";
		$rs = $base->dbquery($sql);

		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
						'TYPE'  => $s . $b. $this->format_coa($rs->fields['coacode']) .' &nbsp; '. $base->getLang($rs->fields['coaname']) . $b1,
						'NAME'    => $rs->fields['description'],
            'ONCLICK' => $onclick,
            'SYSCID'   => $rs->fields['syscid'],
						'BAL'     => $rs->fields['gctname']));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_edit_system_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_edit_system_coa.html');

		$syscid = $this->get_var('syscid',-1);

		$sql = "SELECT a.*,b.coacode,b.coaname,c.gctname,c.gctcode 
            FROM system_coa a,gl_coa b,gl_coa_type c
            WHERE a.coaid=b.coaid AND a.gctid=c.gctid AND a.syscid=$syscid
						ORDER BY a.keyname";
    $rs3 = $base->dbquery($sql);
    if ($rs3->EOF)
    {
			$this->tpl = $base->getMessagePage($base->getLang('Akun C.O.A tidak ada.'));
			return;
    }
    $gctid = $rs3->fields['gctid'];

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE allow_post='t' AND is_valid='t' AND gctid='$gctid' ORDER BY coacode";
		$rs2 = $base->dbquery($sql);
		
		$tpl->Assign(array(
					'SID' => SID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Edit C.O.A system').' : ',
					'ACCTYPE' => $rs3->fields['description'],
					'VSYSCID' => $syscid,
          'CMD'   => 'act_edit_system_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'VGLTIPE' => $this->format_coa($rs3->fields['gctcode']).' '.$rs3->fields['gctname'],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $rs3->fields['fcode'],
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $rs3->fields['coaname'],
					'PARENT' => $base->getLang('No. Akun'),
					'VPARENT' => $rs2->getMenu2('coaid',$rs3->fields['coaid'],true,false,0,'class="textbox"'),
					'SUBMIT' => $base->getLang('Simpan'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_system_coa($base)/*{{{*/
	{
		$syscid = @intval($this->get_var('syscid'));
		$coaid  = @intval($this->get_var('coaid'));

		if ($syscid=='' || $coaid=='' )
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_edit_system_coa($base);
		}

		$record = array();
		$record['syscid'] = $syscid;
		$record['coaid'] = $coaid;

		$rs = $base->dbquery("SELECT * FROM system_coa WHERE syscid='$syscid'");
		$sql = $base->db->getUpdateSQL($rs,$record);
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($sql);
		$base->kcfg['soft_error'] = false;
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_edit_system_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/

  //------------------ end [SYSTEM Chart Of Account]----------------------


  
  //------------------ start [master transaction code]----------------------

  function sub_master_transaction($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_setup_system_gmtcode_list.html');
    $tpl->defineDynamicBlock(array('row'));

    //static
    $tpl->assign(array(
      'TITLE'          => $base->getLang('Setup Kode Transaksi'),
      'T_CODE'         => $base->getLang('Kode Transaksi'),
      'T_DESC'         => $base->getLang('Deskripsi'),
      'T_COAID'        => $base->getLang('COA'),
      'SID'            => MYSID,
      'ADD'            => $base->getLang('Tambah Kode Transaksi'),
      'T_COAID_POS'    => $base->getLang('Posisi COA'),
      'T_BAL_COAID'    => $base->getLang('Linked COA'),
      'T_BAL_COAID_POS'=> $base->getLang('Posisi Linked COA')));
    
    $sql = "SELECT * FROM v_gl_master_trans ORDER BY gmtcode";

    $p  = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l  = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'GMTID'        => $rs->fields['gmtid'],
        'SID'          => MYSID,
        'GMTCODE'      => $rs->fields['gmtcode'],
        'GMTDESC'      => $rs->fields['gmtdesc'],
        'COAID'        => $this->format_coa($rs->fields['coacode']),
        'COANAME'      => $rs->fields['coaname'],
        'COAID_POS'    => $rs->fields['coaid_pos'],
        'BAL_COAID'    => $this->format_coa($rs->fields['bal_coacode']),
        'BAL_COANAME'  => $rs->fields['bal_coaname'],
        'BAL_COAID_POS'=> $rs->fields['bal_coaid_pos']));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_master_transaction($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_edit_gmt.html');
    $this->_fill_static_kode_transaksi($base,$tpl);

    $sql = "SELECT 
              format_coa(coacode)||' '||coaname,coaid 
            FROM gl_coa 
            WHERE allow_post='t' AND is_del<>'t' AND is_valid='t'
            ORDER BY coacode";
    $rs = $base->dbquery($sql);
    $vcoa = $rs->getMenu2('coaid','',false,false,0,'class="textbox"');
    $rs->moveFirst();
    $vbalcoa = $rs->getMenu2('bal_coaid','',false,false,0,'class="textbox"');
    $tpl->Assign(array(
      'CMD'       => 'act_add_master_transaction',
      'GMTID'     => '',
      'GMTCODE'   => '',
      'VCOA'      => $vcoa,
      'VBAL_COA'  => $vbalcoa,
      'VGMTCODE'  => $vgctcode,
      'VDESC'     => $vdesc,
      'VNOTE'     => $vnote,
      'SD'      => 'checked',
      'SK2'     => 'checked'
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_add_master_transaction($base)/*{{{*/
  {
    foreach ($this->P as $k=>$v)
    {
      $record[$k] = $v;
    }
    $sql = "SELECT * FROM gl_master_trans WHERE 1=2";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs,$record);
    $base->dbquery($sql);
    die("<script language='javascript'>window.opener.location.replace('?mod=keuangan_setup_system&cmd=master_transaction&".MYSID."');window.close();</script>");
    //die("<script language='javascript'>window.opener.reload;window.close();
  }/*}}}*/

  function sub_edit_system_gmt($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_edit_gmt.html');
    $this->_fill_static_kode_transaksi($base,$tpl);
    $gmtid = @intval($this->get_var('gmtid',-1));
    
    $sql = "SELECT a.* FROM gl_master_trans a WHERE gmtid='$gmtid'";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      die("<script language='javascript'>alert('Data not found');window.close();</script>");
    }

    $bal_coaid_pos = $rs->fields['bal_coaid_pos'];
    $coaid_pos = $rs->fields['bal_coaid_pos'];
    if ($bal_coaid_pos == 'K')
    {
      $tpl->assign(array('SK2'=>'checked','SD'=>'checked'));
    }
    else
    {
      $tpl->assign(array('SK'=>'checked','SD2'=>'checked'));
    }
    

    $sql = "SELECT 
              format_coa(coacode)||' '||coaname,coaid 
            FROM gl_coa 
            WHERE allow_post='t' AND is_valid='t'
            ORDER BY coacode";
    $rss = $base->dbquery($sql);
    $vcoa = $rss->getMenu2('coaid',$rs->fields['coaid'],false,false,0,'class="textbox"');
    $rss->moveFirst();
    $vbalcoa = $rss->getMenu2('bal_coaid',$rs->fields['bal_coaid'],false,false,0,'class="textbox"');


    $tpl->Assign(array(
      'CMD'       => 'act_edit_system_gmt',
      'GMTID'     => $gmtid,
      'GMTCODE'   => $rs->fields['gmtcode'],
      'VCOA'      => $vcoa,
      'VBAL_COA'  => $vbalcoa,
      'VGMTCODE'  => $rs->fields['gmtcode'],
      'VDESC'     => $rs->fields['gmtdesc'],
      'VNOTE'     => $rs->fields['mynote'],
      'OPS'     => $base->getLang('Edit Kode Transaksi')
    ));
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_act_edit_system_gmt($base)/*{{{*/
  {
    $gmtid = @intval($this->get_var('gmtid',-1));
    foreach ($this->P as $k=>$v)
    {
      $record[$k] = $v;
    }
    $sql = "SELECT * FROM gl_master_trans WHERE gmtid='{$gmtid}'";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getUpdateSQL($rs,$record);
    if ($sql != '')
      $base->dbquery($sql);
    die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
  }/*}}}*/
  
  //------------------ end [master transaction code]----------------------


  
  //------------------ start [Transaksi Khusus]----------------------

	function sub_list_special_trans($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_setup_system_special_trans.html');
		$tpl->defineDynamicBlock(array('row','colname'));
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'TITLE' => $base->getLang('Setup Transaksi Khusus untuk System'),
					'GCTID' => $gctid,
					'TITLE_NAME' => $base->getLang('Deskripsi Transaksi Khusus'),
					'TITLE_TYPE' => $base->getLang('Kode Transaksi'),
					'TITLE_BAL' => $base->getLang('Tipe Akun')
					));

    $sql = "SELECT a.*, b.gmtcode||' '||b.gmtdesc as gmtdesc
      FROM system_gmt a LEFT JOIN gl_master_trans b
      ON a.gmtid=b.gmtid ORDER BY a.keyname";
		$rs = $base->dbquery($sql);

		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
						'TYPE'  => $rs->fields['gmtdesc'],
						'NAME'    => $rs->fields['description'],
            'ONCLICK' => $onclick,
            'keyname'   => $rs->fields['keyname'],
						'BAL'     => $rs->fields['gctname']));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    
		$this->tpl = $tpl;
	}/*}}}*/

	function  sub_edit_special_trans($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_edit_special_gmt.html');

		$keyname = $this->get_var('keyname');
    if ($keyname == '')
    {
      $this->tpl = $base->getMessagePage('No Data.');
      return;
    }


		$sql = "SELECT a.*
            FROM system_gmt a
            WHERE a.keyname='$keyname'";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
			$this->tpl = $base->getMessagePage($base->getLang('Data tidak ada.'));
			return;
    }
    
    $sql = "SELECT b.gmtcode||' '||b.gmtdesc as gmtdesc,b.gmtid
      FROM gl_master_trans b ORDER BY gmtcode";
		$rs2 = $base->dbquery($sql);

		
		$tpl->Assign(array(
					'SID' => MYSID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Edit Transaksi Khusus').' : ',
					'ACCTYPE' => $rs3->fields['description'],
					'VSYSCID' => $keyname,
          'CMD'   => 'act_edit_special_gmt',
					'GLTIPE' => $base->getLang('Deskripsi'),
					'VGLTIPE' => $rs->fields['description'],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $rs3->fields['fcode'],
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $rs3->fields['gmtcode'],
					'PARENT' => $base->getLang('Kode Transaksi'),
					'VPARENT' => $rs2->getMenu2('gmtid',$rs->fields['gmtid'],false,false,0,'class="textbox"'),
					'SUBMIT' => $base->getLang('Simpan'),
					'BATAL' => $base->getLang('Batal')
					));
					
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_act_edit_special_gmt($base)/*{{{*/
  {
    $keyname = $this->get_var('syscid');
    $record['gmtid']       = @intval($this->get_var('gmtid'));
    $record['modify_id']   = $_SESSION['userdata']->pid;
    $record['modify_time'] = "'".$base->db->dbtimestamp(time()) ."'";
    $sql = "SELECT * FROM system_gmt WHERE keyname='{$keyname}'";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getUpdateSQL($rs,$record);
    if ($sql != '')
      $base->dbquery($sql);
    die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
  }/*}}}*/

  //------------------ end [Transaksi Khusus]----------------------



  //----------------PRIVATE-------------------

  function _fill_static_kode_transaksi($base,&$tpl)/*{{{*/
  {
    $tpl->Assign(array(
      'MSG'     => $this->page_msg,
      'OPS'     => $base->getLang('Tambah Kode Transaksi'),
      'COA'     => $base->getLang('COA'),
      'COAPOS'     => $base->getLang('Posisi COA'),
      'KODE'    => $base->getLang('Kode'),
      'BAL_COA' => $base->getLang('Linked COA'),
      'BAL_COAPOS' => $base->getLang('Posisi Linked COA'),
      'DESC'    => $base->getLang('Deskripsi'),
      'NOTE'    => $base->getLang('Keterangan'),
      'SUBMIT'  => $base->getLang('Simpan'),
      'BATAL'   => $base->getLang('Batal'),
	  'Kredit'	=> $base->getLang('Kredit'),
      'SID'     => MYSID,
      'SD'      => '',
      'SK'      => '',
      'SD2'     => '',
      'SK2'     => ''
    ));

  }/*}}}*/
}


?>
