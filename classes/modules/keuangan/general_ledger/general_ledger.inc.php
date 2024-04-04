<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2004-01-01
 * Edited: Firman Wandayandi <firman@php.net>, 2004/10/29 16:49:56
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class General_Ledger extends Keuangan
{
  var $tpl = "";
  var $modname = "General Ledger";
  var $errmsg = '';
  var $_objs = array();

  //parameter 'base' is a caller class that extends base class
  function general_ledger(&$base,$submenu="")/*{{{*/
  {
    set_time_limit(0);
    if (!defined("BASE_LOADED")) die("general_ledger: base class not loaded");

    //run parent's constructor
    $this->Keuangan($base,$submenu);

    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->tpl = $tpl;
	}/*}}}*/


  //------------------ start [Chart Of Account]----------------------
  
  function sub_general_ledger_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      $base->getLang('Manual Jurnal')=> '?mod=keuangan_gl&cmd=jurnal&' . MYSID,
			$base->getLang('Regular Posting')=> '?mod=keuangan_posting&cmd=regular_posting&' . MYSID,
      $base->getLang('Laporan') => '?mod=keuangan_report&cmd=keuangan_report_main&' . MYSID,
      $base->getLang('List C.O.A') => '?mod=keuangan_gl&cmd=coa&' . MYSID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_gl_coa_list.html');
		$tpl->defineDynamicBlock(array('row','colname'));
		
		$gctid = $this->get_var('gctid',1);
		//cari tipe gl COA
		$sql = "SELECT * FROM gl_coa_type ORDER BY gctid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$color  = "#FFFFFF";
			$strong = "FONT color='#7B7B7B'";
			if ($rs->fields['gctid'] == $gctid)
			{
				$color = "#FBEE88";
				$strong = "STRONG";
				$tpl->assignDynamic('row', array(
            'SPACE'   => '',
            'ONCLICK'   => '',
						'NAME' => '<STRONG>'. $this->format_coa($rs->fields['gctcode']) .' &nbsp; '. $base->getLang($rs->fields['gctname']) . '</STRONG>',
						'TYPE' => '<STRONG>Header</STRONG>',
            'ONC'  => '',
            'MYDIV'=> '',
            'COAID'=> '',
            'SN'=> '',
            'PCOAID'=> '',
						'BAL'     => '<STRONG>{AMO0}</STRONG>'));
				$tpl->parseConcatDynamic('row');
        $this->_objs[0] = new _internal_coa(0,-1);
			}
			$tpl->assignDynamic('colname', array(
						'COLNAME' => $base->getLang($rs->fields['gctname']),
						'GCTID' => $rs->fields['gctid'],
						'STRONG' => $strong,
						'CLR'     => $color));
			$tpl->parseConcatDynamic('colname');
			$rs->moveNext();
		}

    $dnow = date('j M Y',time());
		$tpl->Assign(array(
          'WHEN'       => $base->getLang('as of ').$dnow,
					'SID' => MYSID,
					'GCTID' => $gctid,
					'TITLE_NAME' => $base->getLang('Account Name'),
					'TITLE_TYPE' => $base->getLang('Type'),
					'TITLE_BAL' => $base->getLang('Balance')));
/*
		//select coa
		$sql = "SELECT * FROM gl_coa WHERE gctid='{$gctid}' 
						ORDER BY format_coa(coacode)";
		$rs = $base->dbquery($sql);



		$sp = "&nbsp;&nbsp;&nbsp;";
		$num = 1;
		$ofld = array();
    $pr   = array();
		while (!$rs->EOF)
		{
			$s = '';
			if ($rs->fields['parent_coaid'] == '')
			{
				$num = 1;
        $pr[$rs->fields['coaid']] = $num;
			}
			elseif ($rs->fields['parent_coaid'] == $ofld['coaid'])
			{
				$num++;
        $pr[$rs->fields['coaid']] = $num;
			}
			elseif (($rs->fields['parent_coaid'] != $ofld['parent_coaid']) && ($rs->fields['parent_coaid'] != $ofld['coaid']))
			{
				$num = $pr[$rs->fields['parent_coaid']] + 1;
			}
			
			for ($i=0;$i<$num; $i++)
			{
				$s .= $sp;
			}

			$acctype = 'Detail';
			$b = $b1 = "";
      $onclick = "return true;";
			if ($rs->fields['is_summary'] == 't')
			{
				$acctype = 'Header';
				$b = "<STRONG>";
				$b1= "</STRONG>";
        $onclick = "undisplay('pcoaid{$rs->fields['coaid']}');";
			}
			$tpl->assignDynamic('row', array(
						'NAME'  => $s . $b. $this->format_coa($rs->fields['coacode']) .' &nbsp; '. $base->getLang($rs->fields['coaname']) . $b1,
						'TYPE'    => $b. $acctype .$b1,
            'ONCLICK' => $onclick,
            'PCOAID'  => $rs->fields['parent_coaid'],
            'COAID'   => $rs->fields['coaid'],
						'BAL'     => 0));
			$tpl->parseConcatDynamic('row');
			$ofld = $rs->fields;
			$rs->moveNext();
		}
*/
    
//		$sql = "SELECT * FROM gl_coa WHERE gctid='{$gctid}' 
//						ORDER BY format_coa(coacode)";
//		$rs = $base->dbquery($sql);
    $level = 1;
    $this->_process_coalist($base,$gctid,'',$level,$tpl);
    

    $tpl = new Teratemplate($tpl->parsedPage(),'literal');
    $i = 0;
    $js = '';
    foreach ($this->_objs as $k=>$v)
    {
      $js .= "objs[$i]={$v->coaid};pars[{$i}]={$v->parent_obj};";
      $tpl->assign("AMO$k",$this->format_money($base,$v->balance));
      $i++;
    }
    $tpl->assign(array(
      'OBJS'   => $js,
      'NUMOBJ' => $i));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_edit_coa.html');
		
		$gctid = $this->get_var('gctid');
		$coaid = $this->get_var('coaid');

		$sql = "SELECT * FROM gl_coa_type WHERE gctid='{$gctid}'";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Tipe C.O.A tidak ada.'));
			return;
		}

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE is_summary='t' AND gctid='$gctid' ORDER BY coacode";
		$rs2 = $base->dbquery($sql);
		
		$tipe = $this->get_var('is_summary');
		if ($tipe == 'f' || $tipe == '') $tipes = array('selected','');
		else $tipes = array('','selected');
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Tambah C.O.A').' : ',
					'ACCTYPE' => $this->format_coa($rs->fields['gctcode']) .' '. $rs->fields['gctname'],
					'GCTID' => $gctid,
					'GCTCODE' => $this->format_coa($rs->fields['gctcode']),
					'COAID' => $coaid,
          'CMD'   => 'act_add_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'GLPOS' => $base->getLang('Posisi default account'),
          'DISPLAY'  => '',
					'VGLPOSF' => '',
					'VGLPOST' => '',
					'VGLTIPEF' => $tipes[0],
					'VGLTIPET' => $tipes[1],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $this->format_coa($this->get_var('coacode','0000000000')),
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $this->get_var('coaname'),
					'PARENT' => $base->getLang('Gabung ke Akun'),
					'VPARENT' => $rs2->getMenu2('parent_coaid',$this->get_var('parent_coaid'),true,false,0,'class="textbox" onChange="myparse(frm);"'),
					'SUBMIT' => $base->getLang('Tambah'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_add_coa($base)/*{{{*/
	{
		$gctid = $this->get_var('gctid');
		$coacode = str_replace('.','',$this->get_var('coacode'));
		$coaname = $this->get_var('coaname');
		$is_summary = $this->get_var('is_summary');
		$is_debet = $this->get_var('is_debet');
    if ($is_debet == '')
    {
      if ($is_summary == 't')
      {
        if ($gctid==4) $is_debet='f';
        elseif ($gctid==5) $is_debet='t';
        else $is_debet='t';
      }
      else
      {
        $is_debet='t';
      }
    }
		$parent_coaid = $this->get_var('parent_coaid');

		if ($gctid=='' || $coacode=='' || $coaname=='')
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_add_coa($base);
		}

    //$base->kcfg['debug_level'] = 2;
    if ($parent_coaid != '')
    {
      $sql = "SELECT coacode FROM gl_coa WHERE coaid=".intval($parent_coaid);
      $parent_coacode = trim($base->dbGetOne($sql));
      if (!$this->is_coacode_valid($base,'',$coacode,$parent_coacode))
      {
			  return $this->sub_add_coa($base);
      }
    }

		$record = array();
		$record['gctid'] = $gctid;
		$record['coaname'] = $coaname;
		if ($parent_coaid != '') $record['parent_coaid'] = $parent_coaid;

		$record['is_summary'] = $is_summary;
		$record['is_debet'] = $is_debet;
		$record['coacode'] = $coacode;

		$rs = $base->dbquery('SELECT * FROM gl_coa WHERE 1=2');
		$sql = $base->db->getInsertSQL($rs,$record);
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($sql);
		$base->kcfg['soft_error'] = false;
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_add_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/

	function sub_edit_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_edit_coa.html');
		
		$gctid = $this->get_var('gctid');
		$coaid = $this->get_var('coaid');

		$sql = "SELECT * FROM gl_coa_type WHERE gctid='{$gctid}'";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Tipe C.O.A tidak ada.'));
			return;
		}

    $sql = "SELECT *,format_coa(coacode) AS fcode FROM gl_coa WHERE coaid='$coaid'";
    $rs3 = $base->dbquery($sql);
    if ($rs3->EOF)
    {
			$this->tpl = $base->getMessagePage($base->getLang('Akun C.O.A tidak ada.'));
			return;
    }

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE is_summary='t' AND gctid='$gctid' ORDER BY coacode";
		$rs2 = $base->dbquery($sql);
		
		$tipe = $rs3->fields['is_summary'];
		if ($tipe == 'f' || $tipe == '') 
    {
      $tipes = array('selected','');
      $disp  = '';
    }
		else 
    {
      $tipes = array('','selected');
      $disp  = 'none';
    }
    $pos = $rs3->fields['is_debet'];
    if ($pos == 'f') $poss = array('selected','');
    else $poss = array('','selected');
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Edit C.O.A').' : ',
					'ACCTYPE' => $this->format_coa($rs->fields['gctcode']) .' '. $rs->fields['gctname'],
					'GCTID' => $gctid,
					'GCTCODE' => $this->format_coa($rs->fields['gctcode']),
					'COAID' => $coaid,
          'CMD'   => 'act_edit_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'GLPOS' => $base->getLang('Posisi default account'),
          'DISPLAY'  => $disp,
					'VGLTIPEF' => $tipes[0],
					'VGLTIPET' => $tipes[1],
					'VGLPOSF' => $poss[0],
					'VGLPOST' => $poss[1],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $rs3->fields['fcode'],
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $rs3->fields['coaname'],
					'PARENT' => $base->getLang('Gabung ke Akun'),
					'VPARENT' => $rs2->getMenu2('parent_coaid',$rs3->fields['parent_coaid'],true,false,0,'class="textbox"'),
					'SUBMIT' => $base->getLang('Simpan'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_coa($base)/*{{{*/
	{
		$gctid = $this->get_var('gctid');
		$coaid = $this->get_var('coaid');
		$coacode = str_replace('.','',$this->get_var('coacode'));
		$coaname = $this->get_var('coaname');
		$is_summary = $this->get_var('is_summary');
		$is_debet = $this->get_var('is_debet','t');
		$parent_coaid = $this->get_var('parent_coaid');

		if ($gctid=='' || $coacode=='' || $coaname=='')
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_edit_coa($base);
		}
    if ($parent_coaid == $coaid)
    {
			$this->errmsg = $base->getLang('Gabung ke Account harus berbeda dengan account ini.');
			return $this->sub_edit_coa($base);
    }
    $sql = "SELECT * FROM gl_coa WHERE coaid=$coaid";
    $rs  = $base->dbquery($sql);
    if ($rs->EOF)
    {
			$this->errmsg = $base->getLang('Data tidak ditemukan.');
			return $this->sub_edit_coa($base);
    }
    if (($rs->fields['is_summary'] != $is_summary) && ($is_summary == 't'))
    {
      //bila sudah ada transaksi tidak bisa dijadikan summary ...
      $sql = "SELECT COUNT(gltdid) FROM gl_trans_detail WHERE coaid=$coaid";
      $cnt = $base->dbGetOne($sql);
      if ($cnt > 0)
      {
			  $this->errmsg = $base->getLang('COA sudah melakukan transaksi, tidak dapat diubah menjadi Header.');
  			return $this->sub_edit_coa($base);
      }
    }

    if ($parent_coaid != '')
    {
      $sql = "SELECT coacode FROM gl_coa WHERE coaid=".intval($parent_coaid);
      $parent_coacode = trim($base->dbGetOne($sql));
      if (!$this->is_coacode_valid($base,'',$coacode,$parent_coacode))
      {
        return $this->sub_edit_coa($base);
      }
    }

		$record = array();
		$record['gctid'] = $gctid;
		$record['coaname'] = $coaname;
		if ($parent_coaid != '') $record['parent_coaid'] = $parent_coaid;
    else
    {
      define('ADODB_FORCE_NULLS',TRUE);
      $record['parent_coaid'] = NULL;
    }
		$record['is_summary'] = $is_summary;
		$record['is_debet'] = $is_debet;
		$record['coacode'] = $coacode;

		$rs = $base->dbquery("SELECT * FROM gl_coa WHERE coaid='$coaid'");
		$sql = $base->db->getUpdateSQL($rs,$record);
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($sql);
		$base->kcfg['soft_error'] = false;
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_edit_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/


  //------------------ end [Chart Of Account]----------------------
  
  //------------------ start [GL Jurnal]----------------------

  /** list jurnal transaction */
  function sub_jurnal($base)/*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl('keuangan_gl_list_jurnal.html');
    $tpl->defineDynamicBlock(array('row'));

    $dt = $this->fill_date_options($base,$tpl);

    //static vars
    $this->_fill_static_jurnal($base,$tpl);
    $tpl->assign(array(
      'LISTTITLE'   => $base->getLang('List Jurnal') .' : &nbsp; '.$dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
      'OPT'         => '&nbsp'
    ));

    $s = array('','','');
    $s[$this->get_var('status')] = 'selected';

    $asql = '';
    if ($this->get_var('status') == 0)
    {
      $asql .= " AND a.is_posted='f'";
    }
    elseif ($this->get_var('status') == 1)
    {
      $asql .= " AND a.is_posted='t'";
    }

    if (($this->get_var('mjurnal') != '') && ($this->get_var('ajurnal') != ''))
    {
      $vajurnal = $vmjurnal = 'checked';
    }
    elseif ($this->get_var('mjurnal') != '')
    {
      $asql .= " AND b.is_auto='f'";
      $vmjurnal = 'checked';
    }
    elseif ($this->get_var('ajurnal') != '')
    {
      $asql .= " AND b.is_auto='t'";
      $vajurnal = 'checked';
    }
    elseif (($this->get_var('mjurnal') == '') && ($this->get_var('ajurnal') == '')) //default to manual jurnal only
    {
      $asql .= " AND b.is_auto='f'";
      $vmjurnal = 'checked';
    }

    $tpl->assign(array(
      'OPT'         => '&nbsp',
      'S0'          => $s[0],
      'S1'          => $s[1],
      'S2'          => $s[2],
      'VAJURNAL'    => $vajurnal,
      'VMJURNAL'    => $vmjurnal
    ));

    //list
    $sql = "SELECT 
              a.*,b.glsrcname FROM gl_trans a,gl_source b
            WHERE 
              a.glsrcid=b.glsrcid AND
              date(a.trans_date) >= '{$dt['start']}' AND 
              date(a.trans_date) <= '{$dt['end']}' $asql
            ORDER BY a.trans_date,a.glsrcid";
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
      $tpl->assign('row','');
    }

    while (!$rs->EOF)
    {
			$jam = explode(' ',$rs->fields['trans_date']);
			$jam = explode('.',$jam[1]);
			$jam = explode(':',$jam[0]);
      $tpl->assignDynamic('row', array(
        'VTGL'  => $dp->dbtstamp2string($rs->fields['trans_date']) . " {$jam[0]}:{$jam[1]}",
        'VSRC'  => $rs->fields['glsrcname'],
        'GLTID' => $this->format_gljurnal($rs->fields['glsrcid'],$rs->fields['gltid']),
        'VDESC' => $rs->fields['description'],
        'SID'   => MYSID,
        'VGLTID'=> $rs->fields['gltid'],
        'VOPT'  => ''
      ));
      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }


    $this->tpl = $tpl;
  }/*}}}*/

  /** add jurnal from gl */
  function sub_add_jurnal($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_gl_add_jurnal.html');
    $tpl->defineDynamicBlock(array('row'));

    //static
    $this->_fill_static_jurnal($base,$tpl);
    $tgl = $this->_fill_combo_date($base,$tpl);

    $sql = "SELECT 
              coacode||' '||coaname,coaid 
            FROM gl_coa 
            WHERE is_summary='f'
            ORDER BY coacode";
    $rs = $base->dbquery($sql);
    
    $tpl->assign(array(
      'ADDJURNAL' => $base->getLang('Tambah Transaksi Jurnal Baru'),
      'RACCNAME'  => htmlentities($rs->fields[0]),
      'VDESC'     => htmlentities($this->get_var('description')),
      'VACC'      => $rs->getMenu2('coaid','',false,false,0,'class="textbox" onChange="accname.value=this.options[this.selectedIndex].text;return true;"')
    ));
      
    //lookup from session
    if (($this->get_var('doinsert') != '') || ($this->errmsg != '')) //insert atau error
    {
      $s = array();
      $s['coaid'] = $this->get_var('coaid');
      $s['accname'] = $this->get_var('accname');
      $s['debit'] = round(abs(@floatval($this->get_var('debit'))),2);
      $s['credit'] = round(abs(@floatval($this->get_var('credit'))),2);
      $tes1 = $s['debit'] + $s['credit'];
      $tes2 = abs($s['debit'] - $s['credit']);
      $trs = $_SESSION['trdata'];
      if (!is_array($trs)) $trs = array();
      if ((($s['debit'] > 0) || ($s['credit'] > 0)) && ($tes1 == $tes2))
      {
        $trs[] = $s;
      }
      $_SESSION['trdata'] = $trs;
    }
    elseif ($this->get_var('doadd') != '') //post
    {
      $this->errmsg = '';
      $trs = $_SESSION['trdata'];
      if ((!is_array($trs)) || (count($trs)<=0))
      {
        $this->errmsg = $base->getLang('Tidak ada data yang masuk');
      }
      /*
      if (!ereg('^.?[0-9]{4}-[0-9,0-9]-[0-9,0-9]',$tgl))
      {
        $this->errmsg = $base->getLang('Tanggal invalid '.$tgl);
      }
      */
      $desc = $this->get_var('description');
      if ($desc == '')
      {
        $this->errmsg = $base->getLang('Harap input deskripsi');
      }
			
			//cek amount balance
			$cek_debet  = 0;
			$cek_credit = 0;
			foreach ($trs as $k=>$v)
			{
				$cek_debet  += @floatval($v['debit']);
				$cek_credit += @floatval($v['credit']);
			}
			if ($cek_credit != $cek_debet)
			{
        $this->errmsg = $base->getLang('Error: Total Credit / Debet Tidak Seimbang');
			}
			
      if ($this->errmsg != '')
      {
        $this->P['doadd'] = '';
        $this->P['doinsert'] = '';
        $_SESSION['trdata'] = $trs;
        return $this->sub_add_jurnal($base);
      }
      //add trans
      $myid = $_SESSION['userdata']->pid;
      $sql = "INSERT INTO gl_trans (glsrcid,description,trans_date,modify_id,create_id) VALUES (1,'$desc','$tgl','$myid','$myid')";
      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $ok = $base->dbquery($sql);
      if ($ok)
      {
        $sql = "SELECT CURRVAL('gl_trans_gltid_seq')";
        $newid = $base->dbGetOne($sql);
        $sql = "SELECT b.*,c.glsrcname FROM gl_trans b,gl_source c WHERE b.glsrcid=c.glsrcid AND b.gltid=$newid;";
        $rs_src = $base->dbquery($sql);
        
        $tgls = explode('-',$tgl);
        $year = @intval($tgls[0]);
        $month = @intval($tgls[1]);

      }
      foreach ($trs as $k=>$v)
      {
        if (!$ok) break;
        //cari amount
        //if ($v['debit'] > 0) $amount = $v['debit'];
        //else $amount = $v['credit'] * -1;
        
        $debet = @round(@floatval($v['debit']),2);
        $credit = @round(@floatval($v['credit']),2);
        $sql = "INSERT INTO gl_trans_detail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ('$newid','{$v['coaid']}','$tgl',$myid,'$myid','$debet','$credit')";
        $ok = $base->dbquery($sql);

        //this is how to update gl_actual
        //$ok = general_ledger::update_glactual($base,$year,$v['coaid'],$month,$debet,$credit);
      }
      if ($ok)
      {
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;
        $_SESSION['trdata'] = '';
        return $this->sub_jurnal($base);
      }
      else
      {
        $this->errmsg = $base->getLang('Kesalahan input: '.$base->db->errormsg());
        $base->db->rollBackTrans();
        $base->kcfg['soft_error'] = false;
        $this->P['doadd'] = '';
        $this->P['doinsert'] = '';
        $_SESSION['trdata'] = $trs;
        return $this->sub_add_jurnal($base);
      }
    }
    elseif ($this->get_var('del') != '')
    {
      $del = $this->get_var('del');
      if (is_array($del))
      {
        $trs = $_SESSION['trdata'];
        if (!is_array($trs)) $trs = array();
        $dk = key($del);
        $ss = array();
        foreach($trs as $kk=>$vv)
        {
          if ($kk != $dk) $ss[] = $vv;
        }
        $trs = $ss;
        $_SESSION['trdata'] = $trs;
      }
    }
    else //just here, new page
    {
      $_SESSION['trdata'] = array();
      $trs = $_SESSION['trdata'];
    }

    $vd = $vk = 0;
    if (!is_array($trs) || (count($trs) <= 0))
    {
      $tpl->assign('row','');
    }
    else
    {
      $i = 0;
      foreach ($trs as $k=>$v)
      {
        $tpl->assignDynamic('row', array(
          'KK' => $i,
          'VACCNAME' => $v['accname'],
          'VDEBET'   => $this->format_money($base,$v['debit']),
          'VKREDIT'  => $this->format_money($base,$v['credit'])
        ));
        $vd += $v['debit'];
        $vk += $v['credit'];
        $tpl->parseConcatDynamic('row');
        $i++;
      }
    }

    $bal = abs(($vd - $vk));
    $tpl->assign(array(
      'NOTBAL'   => $base->getLang('Transaksi belum seimbang, sisa '),
      'BAL'      => $bal,
      'VTDEBIT'  => $this->format_money($base,$vd),
      'VTKREDIT' => $this->format_money($base,$vk)
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_detail_jurnal($base)/*{{{*/
  {
    $d = new dateparse();
    $tpl = $base->_get_tpl('keuangan_gl_detail_jurnal.html');
    $tpl->defineDynamicBlock(array('row'));

    $this->_fill_static_detail_jurnal($base,$tpl);

    $gltid = $this->get_var('gltid',0);
    $sql = "SELECT a.*,b.coaid,b.debet,b.credit,c.glsrcname,d.coaname,d.coacode,d.coaid 
            FROM gl_trans a,gl_trans_detail b,gl_source c,gl_coa d WHERE a.gltid=b.gltid AND a.glsrcid=c.glsrcid AND b.coaid=d.coaid AND a.gltid='$gltid'";

    $p  = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l  = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    $subtot_kredit = 0;
    $subtot_debet  = 0;
    $alldeb = $allkred = 0;
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    	$sql = "SELECT a.*,c.glsrcname
            FROM gl_trans a,gl_source c WHERE a.glsrcid=c.glsrcid AND a.gltid='$gltid'";
			$rs = $base->dbquery($sql);
      if ($rs->fields['is_posted'] == 't') $status = $base->getLang("SUDAH DIPOSTING");
      else $status = $base->getLang("BELUM POSTING");
      //$status = '';
      
			$jam = explode(' ',$rs->fields['trans_date']);
			$jam = explode('.',$jam[1]);
      $tpl->Assign(array(
        'VTGL'        => $d->dbtstamp2string($rs->fields['trans_date']) . " {$jam[0]}",
        'VSRCJURNAL'  => $rs->fields['glsrcname'],
        'VJURNALID'   => $this->format_gljurnal($rs->fields['glsrcid'],$rs->fields['gltid']),
        'VJURNALDESC' => $rs->fields['description'],
        'VSTATUS'     => $base->getLang($status)));

    }
    else
    {
      if ($rs->fields['is_posted'] == 't') $status = $base->getLang("SUDAH DIPOSTING");
      else $status = $base->getLang("BELUM POSTING");
      //$status = '';
      
			$jam = explode(' ',$rs->fields['trans_date']);
			$jam = explode('.',$jam[1]);
      $tpl->Assign(array(
        'VTGL'        => $d->dbtstamp2string($rs->fields['trans_date']) . " {$jam[0]}",
        'VSRCJURNAL'  => $rs->fields['glsrcname'],
        'VJURNALID'   => $this->format_gljurnal($rs->fields['glsrcid'],$rs->fields['gltid']),
        'VJURNALDESC' => $rs->fields['description'],
        'VSTATUS'     => $base->getLang($status)));

      while (!$rs->EOF)
      {
        $vdebet = $vkredit = 0;
        $vdebet = $rs->fields['debet'];
        $vkredit = $rs->fields['credit'];
        $tpl->assignDynamic('row', array(
          'VCOACODE' => $this->format_coa($rs->fields['coacode']),
          'VCOANAME' => $rs->fields['coaname'],
          'VDEBET'   => $this->format_money($base,$vdebet),
          'VKREDIT'  => $this->format_money($base,$vkredit)));
        $tpl->parseConcatDynamic('row');
        $subtot_kredit += $vkredit;
        $subtot_debet  += $vdebet;
        $rs->moveNext();
      }
/*      
      //cari jumlah total debet
      $sql = "SELECT SUM() FROM gl_trans_detail WHERE amount>0 AND gltid='$gltid'";
      $alldeb = $base->dbGetOne($sql);
      //cari jumlah total kredit
      $sql = "SELECT ABS(SUM(amount)) FROM gl_trans_detail WHERE amount<0 AND gltid='$gltid'";
      $allkred = $base->dbGetOne($sql);
*/
      $sql = "SELECT SUM(credit) AS allcre, SUM(debet) as alldeb FROM gl_trans_detail WHERE gltid='$gltid'";
      $rs = $base->dbquery($sql);
      $allkred = $rs->fields['allcre'];
      $alldeb = $rs->fields['alldeb'];
    }

    $tpl->assign(array(
      'VDEBETA'  => $this->format_money($base,$alldeb),
      'VKREDITA' => $this->format_money($base,$allkred),
      'VDEBETT'  => $this->format_money($base,$subtot_debet),
      'VKREDITT' => $this->format_money($base,$subtot_kredit)));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  //------------------ end [GL Jurnal]----------------------



  /** fill date range html options
    * @return array(start=>(isodate),end=>(isodate))
    */
  function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);

    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1);
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1);

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));

    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
  }/*}}}*/

  function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/



  
  //----------------PRIVATE-------------------

  function is_coacode_valid($base,$num_coacode,$coacode,$parent_coacode)/*{{{*/
  {
    $pnum_coacode = substr($parent_coacode,4,3);

    if (strlen($coacode) != 10)
    {
      $this->errmsg = "Kode COA belum valid. Harus ada 10 digit";
      return false;
    }
    elseif ($parent_coacode == '') //9 digit
    {
      if (substr($coacode,-8) != '00000000')
      {
        $this->errmsg = "Kode COA belum valid. 8 digit terakhir harus 0";
        return false;
      }
    }
    elseif (substr($parent_coacode,-8) == '00000000')
    {
      if (substr($coacode,-6) != '000000')
      {
        $this->errmsg = "Kode COA belum valid. 6 digit terakhir harus 0";
        return false;
      }
      if (substr($parent_coacode,0,2) != substr($coacode,0,2))
      {
        $this->errmsg = "Kode COA belum valid. 2 digit pertama harus sama dengan groupnya";
        return false;
      }
    }
    elseif (substr($parent_coacode,-6) == '000000')
    {
      if (substr($coacode,-4) != '0000')
      {
        $this->errmsg = "Kode COA belum valid. 4 digit terakhir harus 0";
        return false;
      }
      if (substr($parent_coacode,0,4) != substr($coacode,0,4))
      {
        $this->errmsg = "Kode COA belum valid. 4 digit pertama harus sama dengan groupnya";
        return false;
      }
    }
    elseif (substr($parent_coacode,-4) == '0000')
    {
      if (substr($coacode,-2) != '00')
      {
        $this->errmsg = "Kode COA belum valid. 2 digit terakhir harus 0";
        return false;
      }
      if (substr($parent_coacode,0,6) != substr($coacode,0,6))
      {
        $this->errmsg = "Kode COA belum valid. 6 digit pertama harus sama dengan groupnya";
        return false;
      }
    }
    elseif (substr($parent_coacode,-2) == '00')
    {
      if (substr($parent_coacode,0,8) != substr($coacode,0,8))
      {
        $this->errmsg = "Kode COA belum valid. 8 digit pertama harus sama dengan groupnya";
        return false;
      }
    }

    return true;
  }/*}}}*/

  function _fill_static_detail_jurnal($base,&$tpl)/*{{{*/
  {
    $tpl->Assign(array(
      'LISTTITLE' => $base->getLang('Detail Jurnal'),
      'COACODE'   => $base->getLang('Kode C.O.A'),
      'COANAME'   => $base->getLang('Nama'),
      'DEBET'     => $base->getLang('Debit'),
      'TANGGAL'   => $base->getLang('Tanggal'),
      'JURNAL'    => $base->getLang('ID'),
      'JURNALD'   => $base->getLang('Deskripsi'),
      'STATUS'    => $base->getLang('Status'),
      'SUMTHIS'    => $base->getLang('Total halaman ini'),
      'SUMALL'    => $base->getLang('Total Semua'),
      'KREDIT'    => $base->getLang('Kredit')));
  }/*}}}*/

  function _fill_static_jurnal($base,&$tpl)/*{{{*/
  {
    $tpl->assign(array(
      'LISTJURNAL'  => $base->getLang('Parameter Pencarian Manual Jurnal'),
      'PERIOD'      => $base->getLang('Perioda'),
      'GO'          => $base->getLang(' Cari '),
      'TGL'         => $base->getLang('Tanggal'),
      'SRC'         => $base->getLang('Asal'),
      'TRID'        => $base->getLang('ID Jurnal'),
      'DESC'        => $base->getLang('Deskripsi'),
      'ADD'         => $base->getLang('Tambah'),
      'SID'         => MYSID,
      'BACK'        => $base->getLang('Batal'),
      'ACC'         => $base->getLang('Nomor Akun'),
      'POST'        => $base->getLang('Tambah'),
      'DEBET'       => $base->getLang('Debit'),
      'KREDIT'      => $base->getLang('Kredit'),
      'MSG'         => $this->errmsg,
      'OPT'         => '&nbsp',
      'VAJURNAL'=> $this->get_var('ajurnal'),
      'VMJURNAL'=> $this->get_var('mjurnal'),
      'S0'      => '',
      'S1'      => '',
      'S2'      => ''
    ));

  }/*}}}*/

  function _fill_combo_date($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1);
    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty
    ));
    return "$y-$m-$d";
  }/*}}}*/

  function _process_coalist_bal($base,$gctid,$parent_coaid,&$level,&$tpl)/*{{{*/
  {
    $gctid = @intval($gctid);
    if ($parent_coaid)
    {
      $addp = "a.parent_coaid='$parent_coaid'";
    }
    else
    {
      $addp = "a.parent_coaid IS NULL";
    }

    $sql = "SELECT a.*,curr_coa_amount(a.gctid,a.coaid,date_part('year',NOW()),date_part('month',NOW())) AS cur_amount FROM gl_coa a WHERE a.gctid='$gctid' AND $addp ORDER BY a.coacode";
		$rs = $base->dbquery($sql);

		$sp = "&nbsp;&nbsp;&nbsp;";
    while (!$rs->EOF)
    {
      if ($parent_coaid)
      {
        $this->_objs[$rs->fields['coaid']] = new _internal_coa($rs->fields['coaid'],$parent_coaid);
        $this->_objs[$rs->fields['coaid']]->adjust_balance($this->_objs,$rs->fields['cur_amount']);
      }
      else
      {
        $this->_objs[$rs->fields['coaid']] = new _internal_coa($rs->fields['coaid'],0);
        $this->_objs[$rs->fields['coaid']]->adjust_balance($this->_objs,$rs->fields['cur_amount']);
      }

      $dat = $this->_process_coaheader($base,$rs);
      $s   = '';
			for ($i=0;$i<$level; $i++) $s .= $sp;

      if ($dat['acctype'] == 'Header')
      {
        $amo = '{AMO'.$rs->fields['coaid'].'}';
        $mydiv = '(-)';
      }
      else
      {
        $amo = $this->format_money($base,$rs->fields['cur_amount']);
        $mydiv = '';
      }
      
      $tpl->assignDynamic('row', array(
        'ONC'     => "NewWindow(this.href,'editcoa',600,400,'auto');",
        'SPACE'   => $s,
        'MYDIV'   => $mydiv,
 	  		'NAME'    => $dat['b']. $this->format_coa($rs->fields['coacode']) .' &nbsp; '. $base->getLang($rs->fields['coaname']) . $dat['b1'],
		  	'TYPE'    => $dat['b']. $dat['acctype'] .$dat['b1'],
        'ONCLICK' => $dat['onclick'],
        'PCOAID'  => $rs->fields['coaid'],
        'COAID'   => $rs->fields['coaid'],
		  	'BAL'     => $dat['b']. $amo . $dat['b1']));
  		$tpl->parseConcatDynamic('row');

      if ($dat['acctype'] == 'Header')
      {
        $level++;
        $this->_process_coalist($base,$gctid,$rs->fields['coaid'],$level,$tpl);
        $level--;
      }
      $rs->moveNext();
    }
     
  }/*}}}*/

  function _process_coalist($base,$gctid,$parent_coaid,&$level,&$tpl)/*{{{*/
  {
    $curlevel = @intval($this->get_var('level',2));
    if ($curlevel < $level) return;
    $gctid = @intval($gctid);
    if ($parent_coaid)
    {
      $addp = "a.parent_coaid='$parent_coaid'";
    }
    else
    {
      $addp = "a.parent_coaid IS NULL";
    }

    $sql = "SELECT a.*,-1 AS cur_amount FROM gl_coa a WHERE a.gctid='$gctid' AND $addp ORDER BY a.coacode";
    //$sql = "SELECT a.*,curr_coa_amount(a.gctid,a.coaid,date_part('year',NOW()),date_part('month',NOW())) AS cur_amount FROM gl_coa a WHERE a.gctid='$gctid' AND $addp ORDER BY a.coacode";
		$rs = $base->dbquery($sql);

		$sp = "&nbsp;&nbsp;&nbsp;";

    while (!$rs->EOF)
    {

      if ($parent_coaid)
      {
        $this->_objs[$rs->fields['coaid']] = new _internal_coa($rs->fields['coaid'],$parent_coaid);
        ///$this->_objs[$rs->fields['coaid']]->adjust_balance($this->_objs,$rs->fields['cur_amount']);
      }
      else
      {
        $this->_objs[$rs->fields['coaid']] = new _internal_coa($rs->fields['coaid'],0);
        ///$this->_objs[$rs->fields['coaid']]->adjust_balance($this->_objs,$rs->fields['cur_amount']);
      }


      $dat = $this->_process_coaheader($base,$rs);
      $s   = '';
			for ($i=0;$i<$level; $i++) $s .= $sp;

      if ($dat['acctype'] == 'Header')
      {
        $amo = '{AMO'.$rs->fields['coaid'].'}';
        $mydiv = '(-)';
				$sn = '';
      }
      else
      {
        $amo = $this->format_money($base,$rs->fields['cur_amount']);
        $mydiv = '';
				if ($rs->fields['is_debet'] == 't')
				{
					$sn = 'D';
				}
				else
				{
					$sn = 'K';
				}
      }
      


			
      $tpl->assignDynamic('row', array(
        'ONC'     => "NewWindow(this.href,'editcoa',600,400,'auto');",
        'SPACE'   => $s,
        'MYDIV'   => $mydiv,
 	  		'NAME'    => $dat['b']. $this->format_coa($rs->fields['coacode']) .' &nbsp; '. $base->getLang($rs->fields['coaname']) . $dat['b1'],
		  	'TYPE'    => $dat['b']. $dat['acctype'] .$dat['b1'],
        'ONCLICK' => $dat['onclick'],
        'PCOAID'  => $rs->fields['coaid'],
        'COAID'   => $rs->fields['coaid'],
        'SN'   => $sn,
		  	'BAL'     => $dat['b']. $amo . $dat['b1']));
  		$tpl->parseConcatDynamic('row');

      if ($dat['acctype'] == 'Header')
      {
        $level++;
        $this->_process_coalist($base,$gctid,$rs->fields['coaid'],$level,$tpl);
        $level--;
      }
      $rs->moveNext();
    }
     
  }/*}}}*/

  function _process_coaheader($base,$rs)/*{{{*/
  {
			$acctype = 'Detail';
			$b = $b1 = "";
      $onclick = "return true;";
			if ($rs->fields['is_summary'] == 't')
			{
				$acctype = 'Header';
				$b = "<STRONG>";
				$b1= "</STRONG>";
        $onclick = "shade('{$rs->fields['coaid']}');";
        //$onclick = "return true;";
			}
      return array(
        'acctype' => $acctype,
        'b'       => $b,
        'b1'      => $b1,
        'onclick' => $onclick
      );
  }/*}}}*/

  /** @return rs */
  function update_glactual($base,$glyear,$coaid,$glmonth,$debet,$credit,$gctid,$opbal=-1)/*{{{*/
  {
    $debet = @floatval($debet);
    $credit = @floatval($credit);
    if ($debet == '') $debet = 0;
    if ($credit == '') $credit = 0;
    //check if current row is exists
    $sql = "SELECT glaid,amount".$glmonth." as amount,(amount{$glmonth}_debet+{$debet}) AS amd,(amount{$glmonth}_credit+{$credit}) AS amc FROM gl_actual WHERE glyear=$glyear AND coaid=$coaid";
    $rs = $base->dbquery($sql);

    if ($rs->fields['glaid'] == '')
    {
      if ($gctid == 4 || $gctid == 5) $opbal = 0; //reset
      else $opbal = $opbal; //auto count
      return general_ledger::insert_glactual($base,$glyear,$coaid,$glmonth,$debet,$credit,$opbal);
    }
    $amount = general_ledger::process_coa_amount($base,$coaid,$rs->fields['amount'],$debet,$credit);
//    $sql = "UPDATE gl_actual SET amount".$glmonth." = {$amount},amount{$glmonth}_debet=amount{$glmonth}_debet+{$debet},amount{$glmonth}_credit=amount{$glmonth}_credit+{$credit} WHERE glyear=$glyear AND coaid=$coaid";
		///$amount = $rs->fields['amd'] - $rs->fields['amc'];
		///$amount = abs($rs->fields['amd'] - $rs->fields['amc']);
    $sql = "UPDATE gl_actual SET amount".$glmonth." = {$amount},amount{$glmonth}_debet=amount{$glmonth}_debet+{$debet},amount{$glmonth}_credit=amount{$glmonth}_credit+{$credit} WHERE glyear=$glyear AND coaid=$coaid";

    return $base->dbquery($sql);
  }/*}}}*/

  function insert_glactual($base,$glyear,$coaid,$glmonth,$debet,$credit,$opbal=-1)/*{{{*/
  {
    //search opbal in previous year
    if ($opbal == -1)
    {
      //select max gl_actual
      $sql = "SELECT MAX(glyear) FROM gl_actual WHERE coaid=$coaid";
      $maxy = $base->dbGetOne($sql);
      if ($maxy > 0)
      {
        $sql = "SELECT openingbal";
        for ($i=1; $i<13;$i++)
        {
          $sql .= " + amount$i";
        }
        $sql .= " FROM gl_actual WHERE glyear=$maxy AND coaid=$coaid";
        $opbal = $base->dbGetOne($sql);
      }
      else
      {
        $opbal = 0;
      }
    }
    $amount = general_ledger::process_coa_amount($base,$coaid,0,$debet,$credit);
    //$amount = $debet + $credit;
    $sql = "INSERT INTO gl_actual (glyear,coaid,openingbal,amount".$glmonth.",amount{$glmonth}_debet,amount{$glmonth}_credit) VALUES ($glyear,$coaid,$opbal,$amount,$debet,$credit)";
    return $base->dbquery($sql);
  }/*}}}*/

  function process_coa_amount($base,$coaid,$old_amount,$debet,$credit)/*{{{*/
  {
    //cari default pos
    $sql = "SELECT is_debet FROM gl_coa WHERE coaid=$coaid";
    $is_debet = $base->dbGetOne($sql);

//		die("TEST:  coaid=$coaid, is_debet= $is_debet, debet=$debet, credit=$credit, old_amount=$old_amount");

    if ($is_debet == 't')
    {
      return $old_amount + $debet - $credit;
    }
    else //default credit
    {
      return $old_amount - $debet + $credit;
    }

  }/*}}}*/


    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/10/29 16:40:48
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_view_coa_report($base);
        }
    }

    // }}}
    // {{{ sub_view_report()

    /**
     * View report for COA transactions.
     *
     * @param object $base An instance of base object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/10/29 16:37:23
     */
    function sub_view_coa_report(&$base)
    {
        #$base->kcfg['soft_error'] = true;
        #$base->db->debug = true;
        $tpl =& $base->_get_tpl('keuangan_coa_report.html');
        $tpl->defineDynamicBlock(array('row'));
        if ($this->get_var('cari') == '') {
            $tpl->defineDynamicBlock(array('raw'));
            $tpl->assign('raw','');
        }

        $sql = 'SELECT ' .
                 "format_coa(gctcode) || ' ' || gctname, gctid ".
               'FROM '.
                 'gl_coa_type '.
               'ORDER BY '.
                 'gctcode';
        $res = $base->dbQuery($sql);
        $vcmb_coa_type = $res->getMenu2('gctid', $this->get_var('gctid', ''), true, false, 0, 'class="textbox" onChange="this.form.submit();"');

        $gctid = $this->get_var('gctid');

        $sql = 'SELECT ' .
                 "format_coa(coacode) || ' ' || coaname, coaid " .
               'FROM ' .
                 'gl_coa ' .
               'WHERE ' .
                 "is_summary = 'f'";

        if (!empty($gctid)) {
            $sql .= " AND gctid = $gctid" ;
        }

        $sql .= 'ORDER BY ' .
                  'coacode';

        $res = $base->dbQuery($sql);
        $vcmb_coa = $res->getMenu2('coaid', $this->get_var('coaid', ''), true,
                                   false, 0, 'class="textbox"');
        $date = $this->_assignGetDateRangeOptions($base, $tpl);
        $coaid = $this->get_var('coaid', -1);

        $sql = '';
        $sql_sel = 'SELECT ' .
                     'a.gltid, date(a.trans_date) AS tdate, a.description, b.coaid, b.debet, b.credit, ' .
                     '(SELECT c.coaname FROM gl_coa c WHERE c.coaid = b.coaid) AS coaname ';
        $sql_from = 'FROM ' .
                      'gl_trans a, gl_trans_detail b, gl_source c ';
        $sql_where = 'WHERE ' .
                       'b.gltid = a.gltid AND a.glsrcid = c.glsrcid AND ' .
                       "date(a.trans_date) >= date('{$date['start']}') AND " .
                       "date(a.trans_date) <= date('{$date['end']}') AND " .
                       'b.coaid = ' . $coaid . ' ';

        $sql_order = 'ORDER BY '.
                       'tdate';

        if ($this->get_var('status') == 0) {
            $sql_where .= "AND a.is_posted='f' ";
        } elseif ($this->get_var('status') == 1) {
            $sql_where .= "AND a.is_posted='t' ";
        }

        $sql_man = $sql_sel . ', -1 AS gmtid ' .
                   $sql_from .
                   $sql_where . "AND c.is_auto = 'f' ";
                   $sql_auto .
                   $sql_order;

        $sql_auto = $sql_sel . ', a.gmtid ' .
                    $sql_from .
                    $sql_where . "AND c.is_auto = 't' ";
                    $sql_auto .
                    $sql_order;

        $vmjurnal = '';
        $vajurnal = '';
        if ($this->get_var('mjurnal') == $this->get_var('ajurnal')) {
            $vajurnal = $vmjurnal = 'checked';
            $sql = "SELECT * FROM (" .
                   $sql_man .
                   " UNION " .
                   $sql_auto .
                   $sql .= ") alltr ".
                   $sql .= "ORDER BY tdate, gmtid";
        } elseif ($this->get_var('mjurnal') != '') {
            $sql = $sql_man;
            $vmjurnal = 'checked';
        } elseif ($this->get_var('ajurnal') != '') {
            $sql = $sql_auto;
            $vajurnal = 'checked';
        }

        $nv  = new TeraNavbar($base);
        $res = $nv->Execute($sql, $base->kcfg['maxnum']+60, $base->kcfg['maxnum']+60);
        $links = $nv->getlinks("all", "on");
        $links_str = (is_array($links)) ? implode('&nbsp;&nbsp;', $links) : '';
        $tpl->assign('PREVNEXT',$links_str);

        $dp = new DateParse;
        $tpl->assign(array(
            'LISTTITLE' => $base->getLang('Daftar Transaksi') .' : &nbsp; '.$dp->isodate2string($date['start']).' - '.$dp->isodate2string($date['end']),
            'TGL'       => $base->getLang('Tanggal'),
            'DESC'      => $base->getLang('Deskripsi'),
            'DEBET'     => $base->getLang('Debet'),
            'KREDIT'    => $base->getLang('Kredit')
        ));

        if ($res->EOF) {
            $errmsg = 'Tidak ada transaksi.';
            if ($date['is_valid'] === false) {
                $errmsg = 'Perioda tanggal yang dipilih tidak valid.';
            }

            $tpl->assign(array(
                'row'           => '',
                'ROWEMPTY'      => '<tr bgcolor="#f5f5f5">'.
                                   '<td colspan="4" align="center">'.
                                   '<font color="red">'.
                                   "<strong>$errmsg</strong>".
                                   '</font>'.
                                   '</td>'.
                                   '</tr>' . "\n",
                'VTDEBET_PAGE'  => '',
                'VTCREDIT_PAGE' => '',
                'VTDEBET_ALL'   => '',
                'VTCREDIT_ALL'  => ''
            ));
        } else {
            $tdebet_page = $tcredit_page = 0;
            while($row = $res->fetchRow()) {
                $tpl->assignDynamic('row', array(
                    'VTGL'      => $dp->dbtstamp2string($row['tdate']),
                    'VNAMA'     => $row['coaname'],
                    'VDESC'     => $row['description'],
                    'VDEBET'    => Modules::format_money($base, $row['debet']),
                    'VKREDIT'   => Modules::format_money($base, $row['credit']),
                    'SID'       => MYSID,
                    'VGLTID'    => $row['gltid']
                ));

                $tpl->parseConcatDynamic('row');

                $tdebet_page += $row['debet'];
                $tcredit_page += $row['credit'];
            }

            $sql = ''; 

            $sqlauto_sum = 'SELECT ' .
                             'SUM(b.debet) AS tdebet, SUM(b.credit) AS tcredit ' .
                           $sql_from .
                           $sql_where . "AND c.is_auto = 't' ";

            $sqlman_sum = 'SELECT ' .
                             'SUM(b.debet) AS tdebet, SUM(b.credit) AS tcredit ' .
                          $sql_from .
                          $sql_where . "AND c.is_auto = 'f' ";

            if ($this->get_var('mjurnal') == $this->get_var('ajurnal')) {
                $sql = "SELECT SUM(tdebet) AS tdebet, SUM(tcredit) AS tcredit FROM (" .
                        $sqlauto_sum .
                       " UNION " .
                        $sqlman_sum .
                        $sql .= ") alltr ";
            } elseif ($this->get_var('mjurnal') != '') {
                $sql = $sqlman_sum;
            } elseif ($this->get_var('ajurnal') != '') {
                $sql = $sqlauto_sum ;
            }

            $res = $base->dbQuery($sql);
            $tdebet_all = $res->fields['tdebet'];
            $tcredit_all = $res->fields['tcredit'];

            $tpl->assign(array(
                'ROWEMPTY'      => '',
                'VTDEBET_PAGE'  => Modules::format_money($base, $tdebet_page),
                'VTCREDIT_PAGE' => Modules::format_money($base, $tcredit_page),
                'VTDEBET_ALL'   => Modules::format_money($base, $tdebet_all),
                'VTCREDIT_ALL'  => Modules::format_money($base, $tcredit_all)
            ));
        }

        $s = array('','','');
        $s[$this->get_var('status')] = 'selected';
        $tpl->assign(array(
            'LISTJURNAL'    => 'Parameter Pencarian Transaksi COA',
            'PERIOD'        => 'Perioda',
            'VCMB_COA'      => $vcmb_coa,
            'VCMB_COA_TYPE' => $vcmb_coa_type,
            'VMJURNAL'      => $vmjurnal,
            'VAJURNAL'      => $vajurnal,
            'VSTATUS'       => $this->get_var('status'),
            'S0'            => $s[0],
            'S1'            => $s[1],
            'S2'            => $s[2],
            'GO'            => '&nbsp;Cari&nbsp;'
        ));

        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ _assignGetDateRangeOptions()

    /**
     * Assign date into template variables, and get sent variables.
     *
     * @param object $base An instance of base object.
     * @param object $tpl An instance of TeraTemplate object.
     *
     * @return array An assoc array contains 3 key ('start', 'end' and 'is_valid').
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/10/29 16:40:13
     */
    function _assignGetDateRangeOptions(&$base, &$tpl) {
        $dp = new DateParse;
        $d_s = $this->get_var('d_s', date('d'));
        $m_s = $this->get_var('m_s', date('m'));
        $y_s = $this->get_var('y_s', date('Y'));
        $d_e = $this->get_var('d_e', date('d'));
        $m_e = $this->get_var('m_e', date('m'));
        $y_e = $this->get_var('y_e', date('Y'));

        $is_valid = false;
        $ts_s = mktime(0, 0, 0, $m_s, $d_s, $y_s);
        $ts_e = mktime(0, 0, 0, $m_e, $d_e, $y_e);
        if ($ts_s <= $ts_e) {
            $is_valid = true;
        }


        $opt_d_s = $dp->get_combo_option_date($d_s);
        $opt_m_s = $dp->get_combo_option_month($m_s);
        $opt_y_s = $dp->get_combo_option_year($y_s,date('Y')-5,date('Y'));
        $opt_d_e = $dp->get_combo_option_date($d_e);
        $opt_m_e = $dp->get_combo_option_month($m_e);
        $opt_y_e = $dp->get_combo_option_year($y_e,date('Y')-5,date('Y'));

        $tpl->assign(array(
            'D_S' => $opt_d_s,
            'M_S' => $opt_m_s,
            'Y_S' => $opt_y_s,
            'D_E' => $opt_d_e,
            'M_E' => $opt_m_e,
            'Y_E' => $opt_y_e
        ));

        return array(
            'start'     => "$y_s-$m_s-$d_s",
            'end'       => "$y_e-$m_e-$d_e",
            'is_valid'  => $is_valid
        );
    }

    // }}}
}

/** private helper class */
class _internal_coa
{
  var $coaid;
  var $parent_obj; //actually it is parent ID
  var $balance = 0;

  function _internal_coa($coaid,$parent_obj)/*{{{*/
  {
    $this->coaid = $coaid;
    $this->parent_obj = $parent_obj;
  }/*}}}*/

  function adjust_balance(&$objs,$amount)
  {
    $this->balance += $amount;
    if ((@intval($this->parent_obj) > 0) && (is_object($objs[$this->parent_obj])))
    {
      $objs[$this->parent_obj]->adjust_balance($objs,$amount);
    }
    elseif (@intval($this->parent_obj) > 0)
    {
      $sql = "SELECT parent_coaid FROM gl_coa WHERE coaid={$this->parent_obj}";
      $rsz = $base->dbquery($sql);
      $objs[$this->parent_obj] = new _internal_coa($this->parent_obj,$rsz->fields['parent_coaid']);
      $objs[$this->parent_obj]->adjust_balance($objs,$amount);
    }
  }
}
?>
