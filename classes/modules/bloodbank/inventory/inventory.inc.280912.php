<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');


class inventory extends bloodbank
{

	var $tpl = "";
	var $modname = "Blood Bank";
	var $pesan = "";

	function inventory(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("Blood Bank: base class not loaded");

    //run parent's constructor
    	$this->modules();

    	if (method_exists($this,"sub_$submenu"))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else htmldie("Blood Bank: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/

	
	function sub_controller($base)/*{{{*/
  	{
    	$submenu = $this->get_var('cmd');
    	if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{
      		$func = "sub_$submenu";
      	$this->$func($base);
    	}
    		else return $this->sub_inventori($base);
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    	$tpl->assign('IMG','images/modul_mcu.png');
		$this->tpl =& $tpl;
	}/*}}}*/

  // retur 
  function sub_retur($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bloodbank_retur.html');
    $tpl->defineDynamicBlock('rowjs');
		$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

		
		$d =  $this->get_var('d',date('d'));	
		$m =  $this->get_var('m',date('m'));	
		$y =  $this->get_var('y',date('Y'));	
		
		$dp = new dateparse;
		$tpl->assign(array(
			'TITLE'  => $base->getLang('Retur Darah'),
			'VDD'		 => $dp->get_combo_option_date($d),
			'VMM'		 => $dp->get_combo_option_month_long($m),
			'VYY'		 => $dp->get_combo_option_year($y,$y-2,$y+1),
			'SID'	 => MYSID
					));
					
		$sql="SELECT * FROM bb_paramgroup
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.status='1')
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql);

	if($rs->EOF) 
	{
		$tpl->assign(array(
				'row1'		=>	'Tidak Ada Darah Yang Tersedia',
				'NONE'		=>	'none',
			));
	}
	else
	{
		$tpl->assign('NONE','');
	}
    while(!$rs->EOF)
    {
      $sql2="select * from bb_param a,bb_order_detail b
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.status='1'
        ORDER BY a.bbpid,b.bbodid";      
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
        $sql_b="
          SELECT 'Kadarluarsa' as al,1 as id UNION
          SELECT 'Bocor',2 UNION
          SELECT 'Kuning',3 UNION
          SELECT 'VDRL +',4 UNION
          SELECT 'HBsAg +',5 UNION
          SELECT 'HCV +',6 UNION
          SELECT 'HIV +',7 UNION
          SELECT 'Lain-lain',8
          ORDER BY id
          ";
        $rs_b=$base->dbquery($sql_b);
        $al=$rs_b->getmenu2('alasan['.$rs2->fields['bbodid'].']','',true,false,0,'class="textbox" disabled');
        $tpl1->assignDynamic('row1',array(
                'VPARAMID' => $rs2->fields['bbodid'],
                'VPARAM'  =>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VGOL'=> $rs2->fields['gol'],
                'VRH'=> $rs2->fields['resus'],
                'VCC'=> $rs2->fields['vol'],
                'VK'=> $rs2->fields['no_kantong'],
                'VALASAN'=>$al,
                ));
        $tpl1->parseConcatDynamic('row1');
        
        $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbodid']
              ));
          $tpl->parseConcatDynamic('rowjs');

        $rs2->MoveNext();
      }
      $tpl->assignDynamic('row',array(
          'VGROUP'  =>$rs->fields['bbpg_name'],
          ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $tpl2->emptyParsedPage();
    }			
	
		$this->tpl=$tpl;
		
		
	}/*}}}*/

  function sub_retur_act($base)/*{{{*/
  {
    $base->db->debug = false;
    $retur=$this->get_var('retur');
    $alasan=$this->get_var('alasan');
    if(empty($retur))
    {
      echo "<script language=\"javascript\">alert('Kesalahan Pengisian Data');</script>";
      return $this->sub_retur($base);
    }
    $rec  = array();
    $rec1 = array();
    $sqla = array();
    
    $rec['bboid']=$base->dbGetOne("SELECT nextval('bb_order_bboid_seq')");
    $bboid=$rec['bboid'];
    $rec['bb_type']=5;
    $rec['order_date']=$this->get_var('yy').'-'.$this->get_var('mm').'-'.$this->get_var('dd');
    $rec['order_diag']=($this->get_var('ket'));
    $rec['data_cross']=$this->get_var('no_terima');
    $rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;
    
    $sql = "SELECT * FROM bb_order WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $sqla[] = $base->db->getInsertSQL($rs,$rec);
    
    foreach ($retur as $k=>$v)
    {
      $sql="SELECT * FROM bb_order_detail WHERE bbodid='{$k}'";
      $rs=$base->dbquery($sql);
      $rec1['bboid']=$bboid;
      $rec1['bbpid']=$rs->fields['bbpid'];
      $rec1['parent_bbodid']=$v;
      $rec1['count']=1;
      $rec1['no_kantong']=$rs->fields['no_kantong'];
      $rec1['status']=8;
      $rec1['resus']=$rs->fields['resus'];
      $rec1['gol']=$rs->fields['gol'];
      $rec1['vol']=$rs->fields['vol'];
      $rec1['alasan']=$alasan[$k];
      $rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;
      
      $sql = "SELECT * FROM bb_order_detail WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sqla[] = $base->db->getInsertSQL($rs,$rec1);
      $sqla[] = "UPDATE bb_order_detail SET status=8 WHERE bbodid='{$v}'";
    }
    
    $base->kcfg['soft_error'] = true;
    $ok = true;
    foreach ($sqla as $k=>$v)$ok=$base->dbquery($v);			
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;
      //die();
    return $this->sub_list_retur($base);

  }/*}}}*/
  
  function sub_list_retur($base)/*{{{*/
  {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_list_retur.html');
		$tpl->defineDynamicBlock('row');
    
    $sql="SELECT * FROM bb_order c 
        WHERE c.bb_type='5' 
        ORDER BY c.bboid";
    //$rs=$base->dbquery($sql);
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    
    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
    $i=1+($this->get_var('row')*$base->kcfg['maxnum']);
    if($rs->EOF)$tpl->assign('row','');
    while(!$rs->EOF)
    {
      $img = 'data_medis';
      $vcmd = 'bb_retur_detail';
      
      $tpl->assignDynamic('row',array(
						'VNO'	=> $i,
            'VNOT'=> $rs->fields['data_cross'],
            'VTGLT'=> $d->dbtstamp2string($rs->fields['order_date']),
            'VKET'=> $rs->fields['order_diag'],
            'VBBOID' => $rs->fields['bboid'],
            'VCMD'  => $vcmd,
            'IMG'   => $img,
            'SID' => MYSID
            ));
      
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $i++;
    }
		$this->tpl = $tpl;
  }/*}}}*/
	
  function sub_bb_retur_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('bb_retur_detail.html');
    $tpl->defineDynamicBlock('rowjs');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');
    $B=$this->get_var('bboid');

    $A=$_SESSION['userdata']->pid;
    $sq="SELECT name_real from person where pid='$A'";
    $rf=$base->dbquery($sq);

    $qs="SELECT order_diag,data_cross FROM bb_order where bboid='$B'";
    $tg=$base->dbquery($qs);

    $sg="select *, date_part('day', order_date) as tgl from bb_order where bboid ='$B'";
    $rg = $base->dbQuery($sg);

    $arr1 = explode(' ', $rg->fields['order_date']);
    $arr2 = explode('-', $arr1[0]);
    $dp = new dateparse;
    $tpl->assign(array(
      'TITLE'  => $base->getLang('Retur Darah'),
      'V_NP'   => $rf->fields['name_real'],
      'V_NT'   => $tg->fields['data_cross'],
      'V_NAMA' => $base->getLang('PMI'),
      'V_TGL'  => $arr2[2],
      'V_BLN'  => $arr2[1],
      'V_THN'  => $arr2[0],
      'V_KET'  => $tg->fields['order_diag'],
      'VBBOID' => $B,
      'SID'    => MYSID,
          ));

    $sql="SELECT * FROM bb_paramgroup
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$B}')
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      $sql2="select * from bb_param a,bb_order_detail b
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$B}'
        ORDER BY a.bbpid,b.bbodid";      
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
        $sq3="select * from bb_order_detail where bbodid=".$rs2->fields['bbodid'];
        $r3=$base->dbQuery($sq3);
        
        $tpl1->assignDynamic('row1',array(
                'VPARAM'  =>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VGOL'=> $r3->fields['gol'],
                'VRH'=> $r3->fields['resus'],
                'VCC'=> $r3->fields['vol'],
                'VK'=> $r3->fields['no_kantong'],
                ));
        $tpl1->parseConcatDynamic('row1');

        $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbodid']
              ));
        $tpl->parseConcatDynamic('rowjs');
        $rs2->MoveNext();
      }
      $tpl->assignDynamic('row',array(
          'VGROUP'  =>$rs->fields['bbpg_name'],
          ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $tpl2->emptyParsedPage();
    }
    $this->tpl=$tpl;
  }/*}}}*/
  // retur

  // transfer 
  function sub_transfer($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bloodbank_transfer.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

		
		$d =  $this->get_var('d',date('d'));	
		$m =  $this->get_var('m',date('m'));	
		$y =  $this->get_var('y',date('Y'));	
		
		$dp = new dateparse;
		$tpl->assign(array(
			'TITLE'  => $base->getLang('Transfer Darah'),
			'VDD'		 => $dp->get_combo_option_date($d),
			'VMM'		 => $dp->get_combo_option_month_long($m),
			'VYY'		 => $dp->get_combo_option_year($y,$y-2,$y+1),
			'SID'	 => MYSID
					));
				
				
	  $sql="SELECT * FROM bb_paramgroup
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.status='1')
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql);
	if($rs->EOF)	$tpl->assign('NONE','none');
	else $tpl->assign('NONE','');
    while(!$rs->EOF)
    {
      $sql2="SELECT * FROM bb_param a,bb_order_detail b
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.status='1'
        ORDER BY a.bbpid,b.bbodid";  
		   
		
	  $rs2=$base->dbquery($sql2);
    while(!$rs2->EOF)
    {
      
      $sql3="SELECT A.bb_name||' ('||A.short_name||')',A.bbpid FROM bb_param A WHERE A.bbpid!='{$rs2->fields['bbpid']}' 
        ORDER BY A.bbpgid,A.bbpid"; 
      $rsg=$base->dbquery($sql3);
      $DC=$rsg->getmenu2('transfer['.$rs2->fields['bbodid'].']','',true,false,0,'class="textbox"');
      
      $tpl1->assignDynamic('row1',array(
            'VPARAMID' => $rs2->fields['bbodid'],
            'VPARAM'  =>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
            'VGOL'=> $rs2->fields['gol'],
            'VRH'=> $rs2->fields['resus'],
            'VCC'=> $rs2->fields['vol'],
            'VK'=> $rs2->fields['no_kantong'],
            'V_TRANS'=>$DC,
            ));
          
		
      $tpl1->parseConcatDynamic('row1');
      $rs2->MoveNext();
    }
    $tpl->assignDynamic('row',array(
        'VGROUP'  =>$rs->fields['bbpg_name'],
        ));
    $tpl->parseConcatDynamic('row');
    $rs->MoveNext();
    $tpl2->emptyParsedPage();
    }			
	
		$this->tpl=$tpl;
		
	}/*}}}*/

  function sub_transfer_act($base)/*{{{*/
  {
  	//$base->db->debug = true;
    $retur=$this->get_var('transfer');
    if(empty($retur))
    {
      echo "<script language=\"javascript\">alert('Kesalahan Pengisian Data');</script>";
      return $this->sub_transfer($base);
    }
    $rec  = array();
    $rec1 = array();
    $sqla = array();
    
    $rec['bboid']=$base->dbGetOne("SELECT nextval('bb_order_bboid_seq')");
    $bboid=$rec['bboid'];
    $rec['bb_type']=4;
    $rec['order_date']=$this->get_var('yy').'-'.$this->get_var('mm').'-'.$this->get_var('dd');
    $rec['order_diag']=($this->get_var('ket'));
    $rec['data_cross']=$this->get_var('no_terima');
    $rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;
    
    $sql = "SELECT * FROM bb_order WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $sqla[] = $base->db->getInsertSQL($rs,$rec);
    
    foreach ($retur as $k=>$v)
    {
      $sql="SELECT * FROM bb_order_detail WHERE bbodid='{$k}'";
      $rs=$base->dbquery($sql);
      $rec1['bboid']=$bboid;
      $rec1['bbpid']=$v;
      $rec1['parent_bbodid']=$k;
      $rec1['count']=1;
      $rec1['no_kantong']=$rs->fields['no_kantong'];
      $rec1['status']=1;
      $rec1['resus']=$rs->fields['resus'];
      $rec1['gol']=$rs->fields['gol'];
      $rec1['vol']=$rs->fields['vol'];
      $rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;
      
      $sql = "SELECT * FROM bb_order_detail WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sqla[] = $base->db->getInsertSQL($rs,$rec1);
	  if($v) $sqla[] = "UPDATE bb_order_detail SET status=7 WHERE bbodid='{$k}'";
    }
	
    $base->kcfg['soft_error'] = true;
    $ok = true;
    foreach ($sqla as $k=>$v)$ok=$base->dbquery($v);			
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;
      
    return $this->sub_list_transfer($base);

  }/*}}}*/
  
  function sub_list_transfer($base)/*{{{*/
  {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_list_transfer.html');
		$tpl->defineDynamicBlock('row');
    
    $sql="SELECT * FROM bb_order c 
        WHERE c.bb_type='4' 
        ORDER BY c.bboid";
    //$rs=$base->dbquery($sql);
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    
    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
    $i=1+($this->get_var('row')*$base->kcfg['maxnum']);
    if($rs->EOF)$tpl->assign('row','');
    while(!$rs->EOF)
    {
      $img = 'data_medis';
      $vcmd = 'bb_transfer_detail';
      
      $tpl->assignDynamic('row',array(
						'VNO'	=> $i,
            'VNOT'=> $rs->fields['data_cross'],
            'VTGLT'=> $d->dbtstamp2string($rs->fields['order_date']),
            'VKET'=> $rs->fields['order_diag'],
            'VBBOID' => $rs->fields['bboid'],
            'VCMD'  => $vcmd,
            'IMG'   => $img,
            'SID' => MYSID
            ));
      
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $i++;
    }
		$this->tpl = $tpl;
  }/*}}}*/
	
  function sub_bb_transfer_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('bb_transfer_detail.html');
    $tpl->defineDynamicBlock('rowjs');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');
    $B=$this->get_var('bboid');

    $A=$_SESSION['userdata']->pid;
    $sq="SELECT name_real from person where pid='$A'";
    $rf=$base->dbquery($sq);

    $qs="SELECT order_diag,data_cross FROM bb_order where bboid='$B'";
    $tg=$base->dbquery($qs);

    $sg="select *, date_part('day', order_date) as tgl from bb_order where bboid ='$B'";
    $rg = $base->dbQuery($sg);

    $arr1 = explode(' ', $rg->fields['order_date']);
    $arr2 = explode('-', $arr1[0]);
    $dp = new dateparse;
    $tpl->assign(array(
      'TITLE'  => $base->getLang('Transfer Darah'),
      'V_NP'   => $rf->fields['name_real'],
      'V_NT'   => $tg->fields['data_cross'],
      'V_NAMA' => $base->getLang('PMI'),
      'V_TGL'  => $arr2[2],
      'V_BLN'  => $arr2[1],
      'V_THN'  => $arr2[0],
      'V_KET'  => $tg->fields['order_diag'],
      'VBBOID' => $B,
      'SID'    => MYSID,
          ));

    $sql="SELECT * FROM bb_paramgroup
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$B}')
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      $sql2="select * from bb_param a,bb_order_detail b
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$B}'
        ORDER BY a.bbpid,b.bbodid";      
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
        $sq3="select * from bb_order_detail where bbodid=".$rs2->fields['bbodid'];
        $r3=$base->dbQuery($sq3);
        
        $sql_asal="SELECT a.bb_name||' ('||a.short_name||')' FROM bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND bbodid='{$r3->fields['parent_bbodid']}'";
        $tpl1->assignDynamic('row1',array(
                'VPARAM'  =>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VGOL'=> $r3->fields['gol'],
                'VRH'=> $r3->fields['resus'],
                'VCC'=> $r3->fields['vol'],
                'VK'=> $r3->fields['no_kantong'],
                'VASAL'=>$base->dbGetOne($sql_asal),
                ));
        $tpl1->parseConcatDynamic('row1');

        $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbodid']
              ));
        $tpl->parseConcatDynamic('rowjs');
        $rs2->MoveNext();
      }
      $tpl->assignDynamic('row',array(
          'VGROUP'  =>$rs->fields['bbpg_name'],
          ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $tpl2->emptyParsedPage();
    }
    $this->tpl=$tpl;
  }/*}}}*/
  // trasfer

	function sub_inventori($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bloodbank_inventori.html');
    $tpl->defineDynamicBlock('rowjs');
		$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

		$A=$_SESSION['userdata']->pid;
		$sq="SELECT name_real from person where pid='$A'";
		$rf=$base->dbquery($sq);
		
		if(empty($this->P))
		{
			$d = $d2 = date('d');	
			$m = $m2 = date('m');
			$y = $y2 = date('Y');
		}
		else
		{
			$d = $this->P['d'];		$d2 = $this->P['d2'];
			$m = $this->P['m'];		$m2 = $this->P['m2'];
			$y = $this->P['y'];		$y2 = $this->P['y2'];
		}
		
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		$tpl->assign(array(
			'TITLE'  => $base->getLang('Penerimaan Darah'),
			'V_NP'   => $rf->fields['name_real'],
			'V_NAMA' => $base->getLang('PMI'),
			'VDD'		 => $dp->get_combo_option_date($d),
			'VMM'		 => $dp->get_combo_option_month_long($m),
			'VYY'		 => $dp->get_combo_option_year($y,$y-2,$y+1),
			'MOD'	 => $this->get_var('mod'),
			'SID'	 => MYSID
					));
					
		
		$sql="SELECT * FROM bb_paramgroup ORDER BY bbpgid";
    	$rs=$base->dbquery($sql); 
		$jml = 0;
    	while(!$rs->EOF)
    	{
			
      		$sql2="select * from bb_param WHERE bbpgid={$rs->fields['bbpgid']} ORDER BY bbpid";
      		$rs2=$base->dbquery($sql2);
      		while(!$rs2->EOF)
      		{
				$jml++;
       			$tpl1->assignDynamic('row1',array(
						'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
            			'VPARAMID'  =>$rs2->fields['bbpid']
							));
					$tpl1->parseConcatDynamic('row1');
          $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbpid']
              ));
          $tpl->parseConcatDynamic('rowjs');

			  	$rs2->MoveNext();
		  	}
      			
				$tpl->assignDynamic('row',array(
						'VGROUP'	=>$rs->fields['bbpg_name'],
            				));
			
				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
      			$tpl2->emptyParsedPage();
    	}
		
		$tpl->assign('jml',$jml);
				
	
		$this->tpl=$tpl;
		
		
	}/*}}}*/
	
	function sub_view_stok($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('Inventory_Stok.html');
		$tpl->defineDynamicBlock('row');
		$d=new dateparse;
		$bbpgid = $this->get_var('bbpgid');
		
		$sql="SELECT ' -------   ALL   ------- ' as bbpg_name, -1 as bbpgid 
			  UNION 
			  SELECT bbpg_name,bbpgid 
			  FROM bb_paramgroup 
			  ORDER BY bbpgid";
		$rs=$base->dbquery($sql);
		$Jns=$rs->getmenu2('bbpgid',$bbpgid,false,false,0,'class="textbox"');
				
		$tpl->assign(array(
			'DAYS'		=>$d->get_combo_option_date(date("d")),
			'MONTHS'	=>$d->get_combo_option_month(date("m")),
			'YEARS'		=>$d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'DAYS2'		=>$d->get_combo_option_date(date("d")),
			'MONTHS2'	=>$d->get_combo_option_month(date("m")),
			'YEARS2'	=>$d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'V_JNS'		=>$Jns,
				));		
		
		$dl = $this->get_adv_list_form($base,$tpl);
		$tpl->Assign(array(
        		'TITLE_LIST_ORDER' => $base->getLang('List Hasil Pencarian Periode : '.$d->isodate2string($dl['start'])." &nbsp; - &nbsp; ".$d->isodate2string($dl['end'])),
      			));
				
		if($this->get_var('dolist') == 'yes') 
		{
			$sqladd = " and DATE(d.order_date) BETWEEN '{$dl['start']}' AND '{$dl['end']}'";
			$sqladd .= ($bbpgid!=-1)?" and a.bbpgid=".$bbpgid:'';
    
		$sq1 = "
				SELECT a.bbpgid,a.bbpg_name, b.bb_name, c.gol
					   , c.resus,c.tgl_ambil,c.tgl_expired,c.count,c.vol,c.no_kantong
				FROM bb_paramgroup a, bb_param b
					 , bb_order_detail c, bb_order d
				where a.bbpgid=b.bbpgid and b.bbpid=c.bbpid
					  and c.bboid=d.bboid and d.bb_type in(2,4) and c.status=1
					  $sqladd 
				ORDER BY a.bbpgid
				";
						
		$r1=$base->dbquery($sq1);
		$no = 1;
		if($r1->EOF) 
		{
			$tpl->assign('row','');
		}
		$bbpgid = '';
		while(!$r1->EOF)
		{								
			$tpl->assignDynamic('row', array(
				'NO'		=>	($r1->fields['bbpgid'] != $bbpgid)?$no++:'',
				'V_DARAH'	=>	($r1->fields['bbpgid'] != $bbpgid)?$r1->fields['bbpg_name']:'',
				'V_ND'		=>	($r1->fields['bb_name'] != $bbpgid)?$r1->fields['bb_name']:'',
				'V_GOL'		=>	$r1->fields['gol'],
				'V_RHES'	=>	$r1->fields['resus'],
				'V_AMBIL'	=>	($r1->fields['tgl_ambil']!='')?$d->dbtstamp2string($r1->fields['tgl_ambil']):'-',	
				'V_EXP'		=>	($r1->fields['tgl_expired']!='')?$d->dbtstamp2string($r1->fields['tgl_expired']):'-',
				'V_JML'		=>	$r1->fields['count'],
				'NK'		=>	$r1->fields['no_kantong'],
				'V_CC'		=>	$r1->fields['vol'],
			));
			$bbpgid = $r1->fields['bbpgid'];
			$tpl->parseConcatDynamic('row');			
			$r1->MoveNext();
		}
		
		}
		else 
		{
			$tpl->assign('row','');
		}
		
		
		$this->tpl = $tpl;
		
	}/*}}}*/
	
	
	function get_adv_list_form($base,&$tpl)/*{{{*/
  	{
    	$dp= new dateparse;
    	$d = $this->get_var('d',date('d'));
    	$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
    	$d2= $this->get_var('d2',date('d'));
    	$m2= $this->get_var('m2',date('m'));
    	$y2= $this->get_var('y2',date('Y'));

    	$tpl->Assign(array(
      		'DAYS'   => $dp->get_combo_option_date($d),
      		'MONTHS' => $dp->get_combo_option_month_long($m),
      		'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      		'DAYS2'  => $dp->get_combo_option_date($d2),
      		'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      		'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
    			));

    	return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
  	
	}/*}}}*/

 
  function sub_bloodbank_inventory_act($base)/*{{{*/
	{	
		$rec  = array();
    $eec1 = array();
    $sqla = array();
    
    $rec['bboid']=$base->dbGetOne("SELECT nextval('bb_order_bboid_seq')");
    $bboid=$rec['bboid'];
    $rec['bb_type']=2;
    $rec['order_date']=$this->get_var('yy').'-'.$this->get_var('mm').'-'.$this->get_var('dd');
    $rec['order_diag']=($this->get_var('ket'));
    $rec['data_cross']=$this->get_var('no_terima');
    $rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;
    
    
    $sql = "SELECT * FROM bb_order WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $sqla[] = $base->db->getInsertSQL($rs,$rec);
    
    $cc=$this->get_var('cc');
    $ktg=$this->get_var('ktg');
    if((empty($cc))||(empty($ktg)))die('Kesalahan Input!!!!!!!');
    foreach($cc as $k=>$v)
    {
      $rec1['bboid']=$rec['bboid'];
      $rec1['bbpid']=$k;
      $rec1['count']=1;
      $rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;
      $rec1['tgl_ambil']=$this->get_var('yy').'-'.$this->get_var('mm').'-'.$this->get_var('dd');
      
      for($i=1;$i<=$ktg[$k];$i++)
      {
        $sql = "SELECT * FROM bb_order_detail WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sqla[] = $base->db->getInsertSQL($rs,$rec1);
      }
    }
    
    $base->kcfg['soft_error'] = true;
    $ok = true;
    foreach ($sqla as $k=>$v)$ok=$base->dbquery($v);			
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;
   
    return $this->sub_list_terima($base);
    die("<script language=\"javascript\">window.location.replace('?mod=bloodbank_informasi&K=A&bboid=$bboid&');</script>");
		
	}//*}}}*/
    
  function sub_list_terima($base)/*{{{*/
  {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_list_terima.html');
		$tpl->defineDynamicBlock('row');
    
    $sql="SELECT *,
			   (select sum(d.count)
				from bb_order_detail d
				where c.bboid=d.bboid) as jml_terima 
		FROM bb_order c 
        WHERE c.bb_type='2' 
        ORDER BY c.bboid";
    //$rs=$base->dbquery($sql);
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    
    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
    $i=1+($this->get_var('row')*$base->kcfg['maxnum']);
    if($rs->EOF)$tpl->assign('row','');
    while(!$rs->EOF)
    {
      if($rs->fields['is_finish'] == 't')
      {
        $img = 'data_medis';
        $vcmd = 'bb_input_kantong_detail';
      } else {
        $img = 'note';
        $vcmd = 'bb_input_kantong';
      }
      
      $tpl->assignDynamic('row',array(
						'VNO'	=> $i,
            'VNOT'=> $rs->fields['data_cross'],
            'VTGLT'=> $d->dbtstamp2string($rs->fields['order_date']),
			'JT'	=> $rs->fields['jml_terima'],
            'VKET'=> $rs->fields['order_diag'],
            'VBBOID' => $rs->fields['bboid'],
            'VCMD'  => $vcmd,
            'IMG'   => $img,
            'SID' => MYSID
            ));
      
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $i++;
    }
		$this->tpl = $tpl;
  }/*}}}*/
	
  function sub_bb_input_kantong($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bb_input_kantong.html');
    $tpl->defineDynamicBlock('rowjs');
		$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');
		$B=$this->get_var('bboid');
    $dp = new dateparse;

		$A=$_SESSION['userdata']->pid;
		$sq="SELECT name_real from person where pid='$A'";
		$rf=$base->dbquery($sq);
		
		$qs="SELECT order_diag,data_cross FROM bb_order where bboid='$B'";
		$tg=$base->dbquery($qs);
		
		$sg="select *, date_part('day', order_date) as tgl from bb_order where bboid ='$B'"; 
		$rg = $base->dbQuery($sg);
		
		$arr1 = explode(' ', $rg->fields['order_date']);
		$arr2 = explode('-', $arr1[0]);
		$dp = new dateparse;
		$tpl->assign(array(
			'TITLE'  => $base->getLang('Penerimaan Darah'),
			'V_NP'   => $rf->fields['name_real'],
      'V_NT'   => $tg->fields['data_cross'],
			'V_NAMA' => $base->getLang('PMI'),
			'V_TGL'	 => $arr2[2],
			'V_BLN'	 => $arr2[1],
			'V_THN'  => $arr2[0],
			'V_KET'	 => $tg->fields['order_diag'],
      'VBBOID' => $B,
      'SID'    => MYSID,
					));
		
		$sql="SELECT * FROM bb_paramgroup 
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$B}') 
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql); 
    
    while(!$rs->EOF)
    {
      $sql2="select * from bb_param a,bb_order_detail b 
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$B}' 
        ORDER BY a.bbpid";
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
        
        $tpl1->assignDynamic('row1',array(
                'VPARAM'	=> $rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VPARAMID'=> $rs2->fields['bbodid'],
                'dx'     => $dp->get_combo_option_date(date("d")),
                'mx'     => $dp->get_combo_option_month(date("m")),
                'yx'     => $dp->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
                ));			  
        $tpl1->parseConcatDynamic('row1');
        
        $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbodid']
              ));
        $tpl->parseConcatDynamic('rowjs');
        $rs2->MoveNext();
      }
      $tpl->assignDynamic('row',array(
          'VGROUP'	=>$rs->fields['bbpg_name'],
          ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $tpl2->emptyParsedPage();
    }
		$this->tpl=$tpl;
	}/*}}}*/

  function sub_bb_input_kantong_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('bb_input_kantong_detail.html');
    $tpl->defineDynamicBlock('rowjs');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');
    $B=$this->get_var('bboid');

    $A=$_SESSION['userdata']->pid;
    $sq="SELECT name_real from person where pid='$A'";
    $rf=$base->dbquery($sq);

    $qs="SELECT order_diag,data_cross FROM bb_order where bboid='$B'";
    $tg=$base->dbquery($qs);

    $sg="select *, date_part('day', order_date) as tgl from bb_order where bboid ='$B'";
    $rg = $base->dbQuery($sg);

    $arr1 = explode(' ', $rg->fields['order_date']);
    $arr2 = explode('-', $arr1[0]);
    $dp = new dateparse;
    $tpl->assign(array(
      'TITLE'  => $base->getLang('Penerimaan Darah'),
      'V_NP'   => $rf->fields['name_real'],
      'V_NT'   => $tg->fields['data_cross'],
      'V_NAMA' => $base->getLang('PMI'),
      'V_TGL'  => $arr2[2],
      'V_BLN'  => $arr2[1],
      'V_THN'  => $arr2[0],
      'V_KET'  => $tg->fields['order_diag'],
      'VBBOID' => $B,
      'SID'    => MYSID,
          ));

    $sql="SELECT * FROM bb_paramgroup
      WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$B}')
      ORDER BY bbpgid";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      $sql2="select * from bb_param a,bb_order_detail b
        WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$B}'
        ORDER BY a.bbpid,b.bbodid";      
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
        $sq3="select * from bb_order_detail where bbodid=".$rs2->fields['bbodid'];
        $r3=$base->dbQuery($sq3);
        
        $tpl1->assignDynamic('row1',array(
                'VPARAM'  =>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VGOL'=> $r3->fields['gol'],
                'VRH'=> $r3->fields['resus'],
                'VCC'=> $r3->fields['vol'],
                'VK'=> $r3->fields['no_kantong'],
                ));
        $tpl1->parseConcatDynamic('row1');

        $tpl->assignDynamic('rowjs',array(
              'VPARAMID'=>$rs2->fields['bbodid']
              ));
        $tpl->parseConcatDynamic('rowjs');
        $rs2->MoveNext();
      }
      $tpl->assignDynamic('row',array(
          'VGROUP'  =>$rs->fields['bbpg_name'],
          ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $tpl2->emptyParsedPage();
    }
    $this->tpl=$tpl;
  }/*}}}*/
 
  function sub_bb_input_kantong_act($base)/*{{{*/
  {
    $bboid=$this->get_var('bboid');
    $bbodid=$this->get_var('bbodid');
    $gol=$this->get_var('gol');
    $rh=$this->get_var('rh');
    $cc=$this->get_var('cc');
    $ktg=$this->get_var('ktg');
    $dx = $this->get_var('dx');
    $mx = $this->get_var('mx');
    $yx = $this->get_var('yx');
    $rec=$sqla=array();
   
    //$base->db->debug=true;
    $base->kcfg['soft_error'] = true;
    $ok = true;
    $ok = $base->dbquery("UPDATE bb_order SET is_finish='t' WHERE bboid='{$bboid}'");
    foreach($bbodid as $k => $v)
    {
      if(!$ok)break;
      $rec['no_kantong']=$ktg[$k];
      $rec['resus']=$rh[$k];
      $rec['gol']=$gol[$k];
      $rec['vol']=$cc[$k];
	    // begin : haekal
	    $rec['status'] = 1;
	    // end : haekal
      $rec['modify_id']=$_SESSION['userdata']->pid;
      $rec['modify_time']='now()';
      $rec['tgl_expired'] = $yx[$k].'-'.$mx[$k].'-'.$dx[$k];

      $sql="SELECT * FROM bb_order_detail WHERE bbodid={$v}";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getUpdateSQL($rs,$rec);
      $ok = $base->dbquery($sql);
    }

    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
      die('error');
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;
    //die();
    return  $this->sub_list_terima($base);

  }/*}}}*/
 
  //ambil darah
  function sub_list_ambil_darah($base)/*{{{*/
  {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_list_ambil_darah.html');
		$tpl->defineDynamicBlock('row');
    
    $sql="SELECT * FROM regpatient b,bb_order c 
        WHERE b.regpid=c.regpid AND c.bb_type='3' AND c.is_finish='f'
        ORDER BY c.order_date";
    //$rs=$base->dbquery($sql);
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    
    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
    $i=1+($this->get_var('row')*$base->kcfg['maxnum']);
    if($rs->EOF)$tpl->Assign('row','');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
						'VNO'	=>$i,
            'VBBOID' => $rs->fields['bboid'],
            'VTGL_ORDER' => $d->dbtstamp2string($rs->fields['order_date']),
            'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA' => $this->_get_patient_name($base,@intval($rs->fields['pid'])),
            'VNO_REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
            'VREGPID'=> $rs->fields['regpid'],
            'VNO_ORDER' => $rs->fields['bboid'],
            'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
            'SID' => MYSID
            ));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $i++;
    }
		$this->tpl = $tpl;
  }/*}}}*/

  function sub_bloodbank_ambil($base)/*{{{*/
  {
    $d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_ambil.html');
    
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

    $tpla1 =& $tpl->defineDynamicBlock('rowa');
    $tpla2 =& $tpla1->defineDynamicBlock('rowa1');

    $regpid=$this->get_var('regpid');
    $bboid=$this->get_var('bboid');
    
    $sql="SELECT *,c.doctor_id FROM person a ,regpatient b,bb_order c
			  WHERE a.pid=b.pid AND b.regpid=c.regpid AND c.bboid='$bboid'";
		
		$rs=$base->dbquery($sql);
    
    $tpl->assign(array(
			'V_REG'			=>$this->get_admit_id($rs->fields['regpid']),
			'V_REK'			=>$this->get_medical_record_id($rs->fields['pid']),
			'V_BG'			=>($rs->fields['is_inpatient']=='f')?'Rawat Jalan':'Rawat Inap',
			'V_RM'			=>$base->getLang('RSHJ'),
			'V_DOC'			=>$this->_get_doctor_name($base,$rs->fields['doctor_id']),
			'V_OS'			=>$rs->fields['name_real'],
			'V_NAMA_SUAMI'	=>$rs->fields['sutri'],
			'V_TGL_LAHIR'	=> $d->dbtstamp2string($rs->fields['date_birth']),
			'V_ALAMAT'		=>$rs->fields['addr_str'],
      'V_TGLP'  => $d->dbtstamp2string($rs->fields['order_date']),
      'V_TGLD'  => $d->dbtstamp2string($rs->fields['use_date']),
      'VDD' => $d->get_combo_option_date(date("d")),
      'VMM' => $d->get_combo_option_month(date("m")),
      'VYY' => $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
      'VBBOID'=> $bboid,
      'VREGPID'=> $regpid,
      'SID' => MYSID
			));
      $a=unserialize($rs->fields['order_diag']);
      
      foreach($a as $k=>$v)$tpl->assign('VDIAG'.$k,$v);
      $tpl->assign(array(
            'VDIAG2'=>($a[2]=='y')?'Ya':'Tidak',
            'VDIAG7'=>($a[7]=='y')?'Ya':'Tidak',
            'VDIAG10'=>($a[10]=='y')?'Ya':'Tidak',
            ));
      
      $b=unserialize($rs->fields['data_cross']);
      foreach($b as $k=>$v)
      {
        $tpl->assign('VCO'.$k,$v);
      }
      
      $sql="SELECT * FROM bb_paramgroup 
        WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$bboid}') 
        ORDER BY bbpgid";
      $rs=$base->dbquery($sql); 
      while(!$rs->EOF)
      {
        $sql2="select COUNT(b.bbodid) AS jml,a.bb_name,a.short_name,b.vol_tot from bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$bboid}' 
          GROUP BY a.bbpid,a.bb_name,a.short_name,b.vol_tot
          ORDER BY a.bbpid";
        $rs2=$base->dbquery($sql2);
        while(!$rs2->EOF)
        {
          $tpl1->assignDynamic('row1',array(
                'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VCC'=>$rs2->fields['vol_tot'],
                'VKTG'=>$rs2->fields['jml'],
                ));			  
              $tpl1->parseConcatDynamic('row1');
        
          $rs2->MoveNext();
		    }
        $tpl->assignDynamic('row',array(
              'VGROUP'	=>$rs->fields['bbpg_name'],
              ));
			  $tpl->parseConcatDynamic('row');
			  $rs->MoveNext();
        $tpl2->emptyParsedPage();
      }
    
      //input kantong 
      $sql="SELECT * FROM bb_paramgroup 
        WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$bboid}') 
        ORDER BY bbpgid";
      $rs=$base->dbquery($sql); 
      $tmp=array();
      while(!$rs->EOF)
      {
        $sql2="SELECT * FROM bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$bboid}' 
          ORDER BY a.bbpid";
        $rs2=$base->dbquery($sql2);
        $i=0;
        while(!$rs2->EOF)
        {
          $vdisp=$vdisa=$vdisb=$vdisr='none';
          $vpambil=$vket='';
          switch($rs2->fields['status'])
          {
            case 2: $vdisp='';$vdisa='';$vdisb=''; break;
            case 3: $vdisr='';$vpambil=$rs2->fields['pengambil'];break;
            case 5: $vpambil=$rs2->fields['pengambil'];$vket='Batal Ambil';break;
            case 6: $vpambil=$rs2->fields['pengambil'];$vket='Retur';break;
          }
          
          $tpla1->assignDynamic('rowa1',array(
                'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VCC'=>$rs2->fields['vol_tot'],
                'VKTG'=>$rs2->fields['no_kantong'],
                'VBBODID'=>$rs2->fields['bbodid'],
                'VPBBODID'=>$rs2->fields['parent_bbodid'],
                'VTGLAMBIL'=>$d->dbtstamp2string($rs2->fields['tgl_ambil']),
                'VDIS_P'=>$vdisp,
                'VPAMBIL'=>$vpambil,
                'VDIS_A' =>$vdisa,
                'VDIS_B' =>$vdisb,
                'VDIS_R' =>$vdisr,
                'VKET'   =>$vket, 
                ));			  
           $tpla1->parseConcatDynamic('rowa1');
           $rs2->MoveNext();
           $i++;
		    }
        $tpl->assignDynamic('rowa',array(
              'VGROUP'	=>$rs->fields['bbpg_name'],
              ));
			  $tpl->parseConcatDynamic('rowa');
			  $rs->MoveNext();
        $tpla2->emptyParsedPage();
      }
      
		$this->tpl = $tpl;

  }/*}}}*/
 
  function sub_bloodbank_ambil_act($base)/*{{{*/
  {
    $act=$this->get_var('act');
    $bbodid=$this->get_var('id');
    $pbbodid=$this->get_var('p_id');
    $bboid=$this->get_var('bboid');
    $ambil=$this->get_var('ambil');
    if($act=='ambil')
    {
      $sql ="UPDATE bb_order_detail SET status=3,pengambil='{$ambil}' WHERE bbodid='{$bbodid}';";
      $sql.="UPDATE bb_order_detail SET status=3 WHERE bbodid='{$pbbodid}';";
    }
    elseif($act=='batal')
    {
      $sql ="UPDATE bb_order_detail SET status=5 WHERE bbodid='{$bbodid}';";
      $sql.="UPDATE bb_order_detail SET status=1 WHERE bbodid='{$pbbodid}';";
    }
    elseif($act=='retur')
    {
      $sql ="UPDATE bb_order_detail SET status=6 WHERE bbodid='{$bbodid}';";
      $sql.="UPDATE bb_order_detail SET status=1 WHERE bbodid='{$pbbodid}';";
    }
    $base->dbquery($sql);
    
    $sql="SELECT COUNT(bbodid) FROM bb_order_detail WHERE bboid='{$bboid}' AND status=2";
    if($base->dbGetOne($sql) < 1 )$base->dbquery("UPDATE bb_order SET is_finish='t' WHERE bboid='{$bboid}'");
    
    echo("<script language=\"javascript\">window.opener.location.reload();</script>");
    
    return  $this->sub_bloodbank_ambil($base);
    //print_r($this->Q);
    //die();
  }/*}}}*/
  //ambil darah
  
  /*
  * sub_permintaan_list
  * @author icep mulyana 260712
  * fungsi untuk menampilkan list permintaan darah
  */
  function sub_permintaan_list($base)/*{{{*/{
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('bloodbank_permintaan_list.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $VTGL_MINTA1     = $this->get_var('tgl_minta1',date('d-m-Y'));
	$VTGL_MINTA2     = $this->get_var('tgl_minta2',date('d-m-Y'));
	$tgl1_query      = date('Y-m-d',strtotime($VTGL_MINTA1)); 
	$tgl2_query      = date('Y-m-d',strtotime($VTGL_MINTA2));
    $no_minta        = $this->get_var('no_minta');
    $bb_gol          = $this->get_var('bb_gol');
    $bb_rh           = $this->get_var('bb_rh');
    
    if ($xls == 'yes')
    {
        $tpl->defineDynamicBlock(array('row','xlshide'));
        $tpl->Assign('xlshide','');
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=list_permintaan_darah.xls');
        
        $filename = $base->kcfg['basedir']."/images/style.css";
        $fd       = fopen ($filename, "r");
        $css      = fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/reset.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/frame.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $newtpl   = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
        $newtpl->parseConcat();
    }
    else
    {
        $tpl->defineDynamicBlock(array('row'));
    }
    
    $sql="SELECT ' -------   ALL   ------- ' as bbpg_name, -1 as bbpgid 
			  UNION 
			  SELECT bbpg_name,bbpgid 
			  FROM bb_paramgroup 
			  ORDER BY bbpgid";
	$rs=$base->dbquery($sql);
	$cb_js_darah = $rs->getmenu2('bbpgid',$bbpgid,false,false,0,'class="textbox" id="bbpgid"');
    
    $sql = "SELECT 'A' , 'A' AS bb_gol
            UNION
            SELECT 'B' , 'B' AS bb_gol
            UNION
            SELECT 'O' , 'O' AS bb_gol
            UNION
            SELECT 'AB' , 'AB' AS bb_gol";
    $rst = $base->dbquery($sql);
    $cb_gol_darah = $rst->getMenu2('bb_gol',$bb_gol,true,false,0,"class='textbox' id='bb_gol'");
        
    $sql = "SELECT 'Rh+' , 'Rh+' AS bb_rh
            UNION
            SELECT 'Rh-' , 'Rh-' AS bb_rh";
   	$rst = $base->dbquery($sql);
    $cb_rh = $rst->getMenu2('bb_rh',$bb_rh,true,false,0,"class='textbox' id='bb_rh'");
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('List Permintaan Darah'),
        'Tanggal_Awal'  => $base->getLang('Tanggal Awal'),
        'Tanggal_Akhir' => $base->getLang('Tanggal Akhir'),
        'No_Permintaan' => $base->getLang('No Permintaan'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        'Tgl_Minta'     => $base->getLang('Tanggal Permintaan'),
        'Jml'           => $base->getLang('Jumlah'),
        'Tgl_Beri'      => $base->getLang('Tanggal Diberikan'),
        'Ket'           => $base->getLang('Keterangan'),
        'CB_JENIS_DARAH'=> $cb_js_darah,
        'CB_GOL_DARAH'  => $cb_gol_darah,
        'CB_RHESUS'     => $cb_rh,
        'VNO_MINTA'     => $no_minta,
        
        'VTGL_MINTA1'	=> $VTGL_MINTA1,
		'VTGL_MINTA2'	=> $VTGL_MINTA2,
        
        'SID'           => MYSID,
    ));
    
    if($cari == 'Cari' || $xls == 'yes' ){
        echo "cari / xls";
    }
    
    if ($xls == 'yes')
    {
        $tpl->assign("PREVNEXT"," ");  
        $newtpl->assign("PREVNEXT"," ");  
        $newtpl->assign('ONE',$tpl,'template');
        $newtpl->parseConcat();
        $newtpl->assign('ONE','</body></html>');
        $newtpl->parseConcat();
        $newtpl->echoParsedPage();
        exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  /*
  *sub_permintaan_add
  * @author icep mulyana 260712
  * fungsi untuk order permintaan darah baru
  */
  function sub_permintaan_add($base)/*{{{*/{
    //$base->db->debug = true;
    //die('New Permintaan Darah');
    $tpl = $base->_get_tpl('bloodbank_permintaan_add.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $VTGL_MINTA      = $this->get_var('tgl_minta',date('d-m-Y'));
	$no_minta        = $this->get_var('no_minta');
    $ket             = $this->get_var('ket');
    
    $sql="SELECT '' as bbpg_name, -1 as bbpgid 
			  UNION 
			  SELECT bbpg_name,bbpgid 
			  FROM bb_paramgroup 
			  ORDER BY bbpgid";
	$rs=$base->dbquery($sql);
	//$cb_js_darah = $rs->getmenu2("bbpgid[]",$bbpgid,false,false,0,"class='textbox' id='bbpgid[]'");
    $cb_js_darah = '<select name="bbpgid[]" class="textbox" id="bbpgid[]">';
    while(!$rs->EOF){
        $cb_js_darah .= '<option value="'.$rs->fields['bbpgid'].'">'.$rs->fields['bbpg_name'].'</option>';
        $rs->movenext();
    }
    $cb_js_darah .= '</select>';
    
    $sql = "SELECT '' AS nama , '-' AS bb_gol
            UNION
            SELECT 'A' AS nama , 'A' AS bb_gol
            UNION
            SELECT 'B' AS nama , 'B' AS bb_gol
            UNION
            SELECT 'O' AS nama , 'O' AS bb_gol
            UNION
            SELECT 'AB' AS nama , 'AB' AS bb_gol ORDER BY nama";
    $rs = $base->dbquery($sql);
    //$cb_gol_darah = $rst->getMenu2('bb_gol[]',$bb_gol,true,false,0,"class='textbox' id='bb_gol[]'");
    $cb_gol_darah = '<select name="bb_gol[]" class="textbox" id="bb_gol[]">';
    while(!$rs->EOF){
        $cb_gol_darah .= '<option value="'.$rs->fields['bb_gol'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_gol_darah .= '</select>';
        
    $sql = "SELECT '' AS nama, '-' AS bb_rh
            UNION
            SELECT 'Rh+' AS nama, 'Rh+' AS bb_rh
            UNION
            SELECT 'Rh-' AS nama, 'Rh-' AS bb_rh ORDER BY nama";
   	$rs = $base->dbquery($sql);
    //$cb_rh = $rst->getMenu2('bb_rh[]',$bb_rh,true,false,0,"class='textbox' id='bb_rh[]'");
    $cb_rh = '<select name="bb_rh[]" class="textbox" id="bb_rh[]">';
    while(!$rs->EOF){
        $cb_rh .= '<option value="'.$rs->fields['bb_rh'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_rh .= '</select>';
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('New Permintaan Darah'),
        'Tgl_Minta'     => $base->getLang('Tanggal Permintaan'),
        'Petugas'       => $base->getLang('Petugas Peminta'),
        'No_Permintaan' => $base->getLang('No Permintaan'),
        'Petugas_Terima'=> $base->getLang('Petugas Penerima'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        'Jml'           => $base->getLang('Jumlah'),
        'Ket'           => $base->getLang('Keterangan'),
        'Action'        => $base->getLang('Action'),
        'Tambah'        => $base->getLang('Tambah Data'),
        'Proses'        => $base->getLang('Proses'),
        'Back'          => $base->getLang('Kembali'),
        'PRINT_PERMINTAAN'        => $base->getLang('Print Permintaan'),
        'CANCEL_PERMINTAAN'       => $base->getLang('Cancel Permintaan'),
        
        'VPETUGAS'		=> $_SESSION['userdata']->real_name,
        'CB_JENIS_DARAH'=> $cb_js_darah,
        'CB_GOL_DARAH'  => $cb_gol_darah,
        'CB_RHESUS'     => $cb_rh,
        
        'VTGL_MINTA'	=> $VTGL_MINTA,
        'VNO_MINTA'     => $no_minta,
        'VKET'          => $ket,
        'SHOWBTN_SAVE'  => ($this->get_var('act')=='1')? "" : "style='display: none;'",
        'SHOWBTN_PRINT' => ($this->get_var('act')=='1')? "style='display: none;'" : "",
        'SID'           => MYSID,
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  /*
  * sub_penerimaan_list
  * @author icep mulyana 270712
  * fungsi untuk menampilkan list penerimaan darah
  */
  function sub_penerimaan_list($base)/*{{{*/{
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('bloodbank_penerimaan_list.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $VTGL_TERIMA1    = $this->get_var('tgl_terima1',date('d-m-Y'));
	$VTGL_TERIMA2    = $this->get_var('tgl_terima2',date('d-m-Y'));
	$tgl1_query      = date('Y-m-d',strtotime($VTGL_TERIMA1)); 
	$tgl2_query      = date('Y-m-d',strtotime($VTGL_TERIMA2));
    $no_minta        = $this->get_var('no_minta');
    $no_terima       = $this->get_var('no_terima');
    $p_kirim         = $this->get_var('petugas_kirim');
    $p_terima        = $this->get_var('petugas_terima');
    
    if ($xls == 'yes')
    {
        $tpl->defineDynamicBlock(array('row','xlshide'));
        $tpl->Assign('xlshide','');
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=list_penerimaan_darah.xls');
        
        $filename = $base->kcfg['basedir']."/images/style.css";
        $fd       = fopen ($filename, "r");
        $css      = fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/reset.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/frame.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $newtpl   = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
        $newtpl->parseConcat();
    }
    else
    {
        $tpl->defineDynamicBlock(array('row'));
    }
    
    
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('List Penerimaan Darah'),
        'Tanggal_Awal'  => $base->getLang('Tanggal Awal'),
        'Tanggal_Akhir' => $base->getLang('Tanggal Akhir'),
        'No_Permintaan' => $base->getLang('No Permintaan'),
        'No_Pengiriman' => $base->getLang('No Pengiriman'),
        'Petugas_Pengirim'=> $base->getLang('Petugas Pengirim'),
        'Petugas_Penerima'=> $base->getLang('Petugas Penerima'),
        'Tgl_Terima'    => $base->getLang('Tanggal Penerimaan'),
        'Tgl_Kirim'     => $base->getLang('Tangal Pengiriman'),
        'Tgl_Minta'     => $base->getLang('Tangal Permintaan'),
        'No_Stok'       => $base->getLang('No Stok'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'Nat'           => $base->getLang('NAT'),
        'Tgl_Kad'       => $base->getLang('Tanggal Kadaluarsa'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        'Ket'           => $base->getLang('Keterangan'),
        
        'VNO_KIRIM'     => $no_kirim,
        'VNO_MINTA'     => $no_minta,
        'VTGL_TERIMA1'	=> $VTGL_TERIMA1,
		'VTGL_TERIMA2'	=> $VTGL_TERIMA2,
        'VP_KIRIM'      => $p_kirim,
        'VP_TERIMA'     => $p_terima,
        
        'SID'           => MYSID,
    ));
    
    if($cari == 'Cari' || $xls == 'yes' ){
        echo "cari / xls";
    }
    
    if ($xls == 'yes')
    {
        $tpl->assign("PREVNEXT"," ");  
        $newtpl->assign("PREVNEXT"," ");  
        $newtpl->assign('ONE',$tpl,'template');
        $newtpl->parseConcat();
        $newtpl->assign('ONE','</body></html>');
        $newtpl->parseConcat();
        $newtpl->echoParsedPage();
        exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  /*
  * sub_penerimaan_add
  * @author icep mulyana 260712
  * fungsi untuk penerimaan darah baru
  */
  function sub_penerimaan_add($base)/*{{{*/{
    //$base->db->debug = true;
    //die('New Permintaan Darah');
    $tpl = $base->_get_tpl('bloodbank_penerimaan_add.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $no_kirim        = $this->get_var('no_kirim');
    $no_minta        = $this->get_var('no_minta');
    $tgl_kirim       = $this->get_var('tgl_kirim',date('d-m-Y'));
    $tgl_terima      = $this->get_var('tgl_terima',date('d-m-Y'));
    $tgl_minta       = $this->get_var('tgl_minta');
    $p_kirim         = $this->get_var('p_kirim');
    $p_minta         = $this->get_var('p_minta');
    $ket             = $this->get_var('ket');
    
    $sql="SELECT '' as bbpg_name, -1 as bbpgid 
			  UNION 
			  SELECT bbpg_name,bbpgid 
			  FROM bb_paramgroup 
			  ORDER BY bbpgid";
	$rs=$base->dbquery($sql);
	//$cb_js_darah = $rs->getmenu2("bbpgid[]",$bbpgid,false,false,0,"class='textbox' id='bbpgid[]'");
    $cb_js_darah = '<select name="bbpgid[]" class="textbox" id="bbpgid[]">';
    while(!$rs->EOF){
        $cb_js_darah .= '<option value="'.$rs->fields['bbpgid'].'">'.$rs->fields['bbpg_name'].'</option>';
        $rs->movenext();
    }
    $cb_js_darah .= '</select>';
    
    $sql = "SELECT '' AS nama , '-' AS bb_gol
            UNION
            SELECT 'A' AS nama , 'A' AS bb_gol
            UNION
            SELECT 'B' AS nama , 'B' AS bb_gol
            UNION
            SELECT 'O' AS nama , 'O' AS bb_gol
            UNION
            SELECT 'AB' AS nama , 'AB' AS bb_gol ORDER BY nama";
    $rs = $base->dbquery($sql);
    //$cb_gol_darah = $rst->getMenu2('bb_gol[]',$bb_gol,true,false,0,"class='textbox' id='bb_gol[]'");
    $cb_gol_darah = '<select name="bb_gol[]" class="textbox" id="bb_gol[]">';
    while(!$rs->EOF){
        $cb_gol_darah .= '<option value="'.$rs->fields['bb_gol'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_gol_darah .= '</select>';
        
    $sql = "SELECT '' AS nama, '-' AS bb_rh
            UNION
            SELECT 'Rh+' AS nama, 'Rh+' AS bb_rh
            UNION
            SELECT 'Rh-' AS nama, 'Rh-' AS bb_rh ORDER BY nama";
   	$rs = $base->dbquery($sql);
    //$cb_rh = $rst->getMenu2('bb_rh[]',$bb_rh,true,false,0,"class='textbox' id='bb_rh[]'");
    $cb_rh = '<select name="bb_rh[]" class="textbox" id="bb_rh[]">';
    while(!$rs->EOF){
        $cb_rh .= '<option value="'.$rs->fields['bb_rh'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_rh .= '</select>';
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('New Penerimaan Darah'),
        'No_Pengiriman' => $base->getLang('No Pengiriman'),
        'No_Permintaan' => $base->getLang('No Permintaan'),
        'Tgl_Pengiriman'=> $base->getLang('Tanggal Pengiriman'),
        'Tgl_Penerimaan'=> $base->getLang('Tanggal Penerimaan'),
        'Tgl_Permintaan'=> $base->getLang('Tanggal Permintaan'),
        'P_Pengiriman'  => $base->getLang('Petugas Pengiriman'),
        'P_Penerimaan'  => $base->getLang('Petugas Penerimaan'),
        'P_Permintaan'  => $base->getLang('Petugas Permintaan'),
        'Ket'           => $base->getLang('Keterangan'),
        'No_Stok'       => $base->getLang('No Stok'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Nat'           => $base->getLang('Nat'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'Jml_Minta'     => $base->getLang('Jumlah Permintaan'),
        'Jml_Terima'    => $base->getLang('Jumlah Penerimaan'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        
        'Action'        => $base->getLang('Action'),
        'Tambah'        => $base->getLang('Tambah Data'),
        'Proses'        => $base->getLang('Proses'),
        'Back'          => $base->getLang('Kembali'),
        'PRINT_PENERIMAAN'        => $base->getLang('Print Permintaan'),
        'CANCEL_PENERIMAAN'       => $base->getLang('Cancel Permintaan'),
        
        'VNO_KIRIM'     => $no_kirim,
        'VNO_MINTA'     => $no_minta,
        'VTGL_KIRIM'    => $tgl_kirim,
        'VTGL_TERIMA'   => $tgl_terima,
        'VTGL_MINTA'    => $tgl_minta,
        'VP_KIRIM'      => $p_kirim,
        'VP_TERIMA'		=> $_SESSION['userdata']->real_name,
        'VP_MINTA'      => $p_minta,
        
        'VKET'          => $ket,
        'SHOWBTN_SAVE'  => ($this->get_var('act')=='1')? "" : "style='display: none;'",
        'SHOWBTN_PRINT' => ($this->get_var('act')=='1')? "style='display: none;'" : "",
        'SID'           => MYSID,
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  /*
  * sub_retur_list
  * @author icep mulyana 270712
  * fungsi untuk menampilkan list retur darah
  */
  function sub_retur_list($base)/*{{{*/{
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('bloodbank_retur_list.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $VTGL_TERIMA1    = $this->get_var('tgl_terima1',date('d-m-Y'));
	$VTGL_TERIMA2    = $this->get_var('tgl_terima2',date('d-m-Y'));
	$tgl1_query      = date('Y-m-d',strtotime($VTGL_TERIMA1)); 
	$tgl2_query      = date('Y-m-d',strtotime($VTGL_TERIMA2));
    $no_minta        = $this->get_var('no_minta');
    $no_terima       = $this->get_var('no_terima');
    $p_kirim         = $this->get_var('petugas_kirim');
    $p_terima        = $this->get_var('petugas_terima');
    
    if ($xls == 'yes')
    {
        $tpl->defineDynamicBlock(array('row','xlshide'));
        $tpl->Assign('xlshide','');
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=list_penerimaan_darah.xls');
        
        $filename = $base->kcfg['basedir']."/images/style.css";
        $fd       = fopen ($filename, "r");
        $css      = fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/reset.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename = $base->kcfg['basedir']."assets/styles/frame.css";
        $fd       = fopen ($filename, "r");
        $css     .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $newtpl   = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
        $newtpl->parseConcat();
    }
    else
    {
        $tpl->defineDynamicBlock(array('row'));
    }
    
    
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('List Retur Darah'),
        'Tanggal_Awal'  => $base->getLang('Tanggal Awal'),
        'Tanggal_Akhir' => $base->getLang('Tanggal Akhir'),
        'No_Permintaan' => $base->getLang('No Permintaan'),
        'No_Pengiriman' => $base->getLang('No Pengiriman'),
        'Petugas_Pengirim'=> $base->getLang('Petugas Pengirim'),
        'Petugas_Penerima'=> $base->getLang('Petugas Penerima'),
        'Tgl_Retur'     => $base->getLang('Tanggal Retur'),
        'Tgl_Kirim'     => $base->getLang('Tangal Pengiriman'),
        'Tgl_Minta'     => $base->getLang('Tangal Permintaan'),
        'No_Stok'       => $base->getLang('No Stok'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'Nat'           => $base->getLang('NAT'),
        'Tgl_Kad'       => $base->getLang('Tanggal Kadaluarsa'),
        'Alasan'        => $base->getLang('Alasan Pengembalian'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        'Ket'           => $base->getLang('Keterangan'),
        
        'VNO_KIRIM'     => $no_kirim,
        'VNO_MINTA'     => $no_minta,
        'VTGL_TERIMA1'	=> $VTGL_TERIMA1,
		'VTGL_TERIMA2'	=> $VTGL_TERIMA2,
        'VP_KIRIM'      => $p_kirim,
        'VP_TERIMA'     => $p_terima,
        
        'SID'           => MYSID,
    ));
    
    if($cari == 'Cari' || $xls == 'yes' ){
        echo "cari / xls";
    }
    
    if ($xls == 'yes')
    {
        $tpl->assign("PREVNEXT"," ");  
        $newtpl->assign("PREVNEXT"," ");  
        $newtpl->assign('ONE',$tpl,'template');
        $newtpl->parseConcat();
        $newtpl->assign('ONE','</body></html>');
        $newtpl->parseConcat();
        $newtpl->echoParsedPage();
        exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  /*
  * sub_retur_add
  * @author icep mulyana 260712
  * fungsi untuk retur darah baru
  */
  function sub_retur_add($base)/*{{{*/{
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('bloodbank_retur_add.html');
    $dp = new dateparse;
    
    $xls        	 = $this->get_var('xls');
    $cari            = $this->get_var('btn_search');
    $no_kirim        = $this->get_var('no_kirim');
    $no_terima       = $this->get_var('no_terima');
    $no_retur        = $this->get_var('no_retur');
    $tgl_kirim       = $this->get_var('tgl_kirim',date('d-m-Y'));
    $tgl_terima      = $this->get_var('tgl_terima',date('d-m-Y'));
    $tgl_minta       = $this->get_var('tgl_minta');
    $p_kirim         = $this->get_var('p_kirim');
    $p_minta         = $this->get_var('p_minta');
    $ket             = $this->get_var('ket');
    
    $sql="SELECT '' as bbpg_name, -1 as bbpgid 
			  UNION 
			  SELECT bbpg_name,bbpgid 
			  FROM bb_paramgroup 
			  ORDER BY bbpgid";
	$rs=$base->dbquery($sql);
	//$cb_js_darah = $rs->getmenu2("bbpgid[]",$bbpgid,false,false,0,"class='textbox' id='bbpgid[]'");
    $cb_js_darah = '<select name="bbpgid[]" class="textbox" id="bbpgid[]">';
    while(!$rs->EOF){
        $cb_js_darah .= '<option value="'.$rs->fields['bbpgid'].'">'.$rs->fields['bbpg_name'].'</option>';
        $rs->movenext();
    }
    $cb_js_darah .= '</select>';
    
    $sql = "SELECT '' AS nama , '-' AS bb_gol
            UNION
            SELECT 'A' AS nama , 'A' AS bb_gol
            UNION
            SELECT 'B' AS nama , 'B' AS bb_gol
            UNION
            SELECT 'O' AS nama , 'O' AS bb_gol
            UNION
            SELECT 'AB' AS nama , 'AB' AS bb_gol ORDER BY nama";
    $rs = $base->dbquery($sql);
    //$cb_gol_darah = $rst->getMenu2('bb_gol[]',$bb_gol,true,false,0,"class='textbox' id='bb_gol[]'");
    $cb_gol_darah = '<select name="bb_gol[]" class="textbox" id="bb_gol[]">';
    while(!$rs->EOF){
        $cb_gol_darah .= '<option value="'.$rs->fields['bb_gol'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_gol_darah .= '</select>';
        
    $sql = "SELECT '' AS nama, '-' AS bb_rh
            UNION
            SELECT 'Rh+' AS nama, 'Rh+' AS bb_rh
            UNION
            SELECT 'Rh-' AS nama, 'Rh-' AS bb_rh ORDER BY nama";
   	$rs = $base->dbquery($sql);
    //$cb_rh = $rst->getMenu2('bb_rh[]',$bb_rh,true,false,0,"class='textbox' id='bb_rh[]'");
    $cb_rh = '<select name="bb_rh[]" class="textbox" id="bb_rh[]">';
    while(!$rs->EOF){
        $cb_rh .= '<option value="'.$rs->fields['bb_rh'].'">'.$rs->fields['nama'].'</option>';
        $rs->movenext();
    }
    $cb_rh .= '</select>';
    
    $tpl->assign(array(
        'TITLE'         => $base->getLang('New Retur Darah'),
        'No_Retur'      => $base->getLang('No Retur'),
        'No_Penerimaan' => $base->getLang('No Penerimaan'),
        'Tgl_Pengiriman'=> $base->getLang('Tanggal Pengiriman'),
        'Tgl_Penerimaan'=> $base->getLang('Tanggal Penerimaan'),
        'Tgl_Permintaan'=> $base->getLang('Tanggal Permintaan'),
        'P_Pengiriman'  => $base->getLang('Petugas Pengiriman'),
        'P_Penerimaan'  => $base->getLang('Petugas Penerimaan'),
        'P_Permintaan'  => $base->getLang('Petugas Permintaan'),
        'Ket'           => $base->getLang('Keterangan'),
        'No_Stok'       => $base->getLang('No Stok'),
        'Jenis_Darah'   => $base->getLang('Jenis Darah'),
        'Gol_Darah'     => $base->getLang('Golongan Darah'),
        'Nat'           => $base->getLang('Nat'),
        'Rhesus'        => $base->getLang('Rhesus'),
        'Jml_Retur'     => $base->getLang('Jumlah Retur'),
        'Jml_Terima'    => $base->getLang('Jumlah Penerimaan'),
        'Alasan'        => $base->getLang('Alasan Pengembalian'),
        'SEARCH'        => $base->getLang('Cari'),
        'XLS'           => $base->getLang('Excel'),
        'NEW'           => $base->getLang('Baru'),
        
        'Action'        => $base->getLang('Action'),
        'Tambah'        => $base->getLang('Tambah Data'),
        'Proses'        => $base->getLang('Proses'),
        'Back'          => $base->getLang('Kembali'),
        'PRINT_PENERIMAAN'        => $base->getLang('Print Permintaan'),
        'CANCEL_PENERIMAAN'       => $base->getLang('Cancel Permintaan'),
        
        'VNO_KIRIM'     => $no_kirim,
        'VNO_TERIMA'    => $no_terima,
        'VNO_RETUR'     => $no_retur,
        'VTGL_KIRIM'    => $tgl_kirim,
        'VTGL_TERIMA'   => $tgl_terima,
        'VTGL_MINTA'    => $tgl_minta,
        'VP_KIRIM'      => $p_kirim,
        'VP_TERIMA'		=> $_SESSION['userdata']->real_name,
        'VP_MINTA'      => $p_minta,
        
        'VKET'          => $ket,
        'SHOWBTN_SAVE'  => ($this->get_var('act')=='1')? "" : "style='display: none;'",
        'SHOWBTN_PRINT' => ($this->get_var('act')=='1')? "style='display: none;'" : "",
        'SID'           => MYSID,
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  
}
?>
