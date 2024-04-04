<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App currency_rate
 *
*/

class currency_rate extends modules
{
  var $tpl = "";
  var $modname = "Currency Rate";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function currency_rate(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("currency_rate: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("currency_rate: no submenu '$submenu' function");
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
    else return;
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_currency_rate_menu($base)/*{{{*/
  {
    loadclass('modules.keuangan');
    $app = new keuangan($base,'keuangan_menu');
    $this->tpl = $app->tpl;
    return;
    $menus = array(
      //$base->getLang('Work Order') => '?mod=currency_rate&cmd=list_wo&' . MYSID,
    );

    //urutan harus sama dengan menu di atas
    $submenus = array();
    $submenus[0] = array(
      //$base->getLang(' Search ') => "?mod=currency_rate&cmd=search_po_ss&".MYSID,
    );

    $this->generate_module_menu($base,$menus,$submenus);

  }/*}}}*/

  function sub_list($base){

    $tpl = $base->_get_tpl('curr_rate.html');
    $tpl->defineDynamicBlock(array('row')); 
	$mata		= strtoupper($this->get_var('curr'));
	
	if ($mata !=""){$curr		= "AND UPPER(gc.description) like '%$mata%'";}			

	
	$sql		= " SELECT gc.description,DATE(gcr.from_date) AS from_date,DATE(gcr.until_date) AS until_date,gcr.xrate,gcr.gcrid 
					 FROM gl_curr_rate gcr, gl_currency gc 
					 WHERE gcr.gcid=gc.gcid --and gc.gcid > 1
					 $curr
					 ORDER BY  gcr.gcrid desc
					 ";
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }
    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];


   while (!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'         			=> ++$no,
              'VCURR'         			=> $rs->fields['description'],
              'VFROM'         			=> date('d-m-Y',strtotime($rs->fields['from_date'])),
              'VUNTILL'        			=> date('d-m-Y',strtotime($rs->fields['until_date'])),
              'VRATE'         			=> $this->format_money($base,$rs->fields['xrate'],false,2),
			  'VEDIT'					=> "<a href='?mod=currency_rate&cmd=edit_curr&".MYSID."&gcrid=".$rs->fields['gcrid']."'><img src='images/edit_modify.gif' /></a>",
			 'VDELETE'					=> "<img src='images/mark1.gif' /></a>",
			 'LINKDEL'					=> "?mod=currency_rate&cmd=del_curr&".MYSID."&gcrid=".$rs->fields['gcrid']."",
			 			  
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $tpl->Assign(array(
        'TITLE'		=> $base->getLang('List Currency Rate'),
        'NO'  			=> "NO",
        'CURR' 			=> "CURRENCY",
        'FROM'  		=> "START DATE",
        'UNTILL'  		=> "END DATE",
        'RATE'  		=> "RATE",
        'CURRVALUE'		=> $this->get_var('curr'),
        'PERIODA'		=> $base->getLang('PERIODA'),
        'Tampil'		=> $base->getLang('Tampil'),
        'SID' 			=> MYSID,
        'ACTION'		=> "?mod=currency_rate&cmd=list&".MYSID,
        'aksitambah'	=> "?mod=currency_rate&cmd=edit_curr&".MYSID,
    ));

    $this->tpl = $tpl;

	    
  }

  function sub_edit_curr($base){
  	
    $tpl = $base->_get_tpl('curr_rate_edit.html');
	$gcrid	= $this->get_var('gcrid');
	
	if ($gcrid !=""){
	$sql		= " SELECT gc.description,DATE(gcr.from_date) AS from_date,DATE(gcr.until_date) AS until_date,gcr.xrate,gcr.gcrid,gc.gcid 
					 FROM gl_curr_rate gcr, gl_currency gc 
					 WHERE gcr.gcid=gc.gcid
					 AND gcrid = '$gcrid'
					 ";
      $rs = $base->dbquery($sql);
	 }
$sql_cb = "select description,gcid from gl_currency";
$rs_cb = $base->dbquery($sql_cb);
			
$cmb = $rs_cb->getmenu2('matauang',$rs->fields['gcid'],true,false,0,'class="textbox"');		  
    $tpl->Assign(array(
        'TITLE'			=> $base->getLang('Edit Currency Rate'),
        'MATA' 			=> $cmb,
        'FROM' 			=> $rs->fields['from_date'],
        'UNTILL' 		=> $rs->fields['until_date'],
        'RATE'  		=>  str_replace('.','',$this->format_money($base,$rs->fields['xrate'])),
        'GCRID'  		=> $rs->fields['gcrid'],
        'SID' 			=> MYSID,
        'ACTION'		=> "?mod=currency_rate&cmd=proses_edit&".MYSID,
    ));

    $this->tpl = $tpl;
  }

  function sub_list__ ($base)/*{{{*/
  {
  
    $tpl = $base->_get_tpl('one_var.html');
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'gl_curr_rate','list');
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_proses_edit($base){
  
  $pelaku	= $_SESSION['userdata']->pid;
  $date  	= date('Y-m-d h:i:s');
  
  
  
  $mata			= $this->get_var('matauang');
  $from			= $this->get_var('from_date');
  $untill		= $this->get_var('until_date');
  $xrate		= $this->get_var('xrate');
  $gcrid		= $this->get_var('gcrid');
  
  
  if ($gcrid !=""){
  $update		= "UPDATE gl_curr_rate 
  					SET gcid ='$mata', from_date='$from', 
					until_date = '$untill',xrate='$xrate',
					modify_id = '$pelaku', modify_time = '$date' 
					WHERE gcrid = '$gcrid'";

   $rsx			= $base->dbquery($update);
  	if ($rsx){
		echo "<script language='javascript'>alert('Update Berhasil');</script>";
		echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=list&".MYSID."';</script>";
		} 
 	}else{
	
	$masuk		= "INSERT INTO
					gl_curr_rate 
					(gcid,from_date,until_date,xrate,create_id,create_time,modify_id,modify_time)
					VALUES
					('$mata','$from','$untill','$xrate','$pelaku','$date','$pelaku','$date')";
   $rsx			= $base->dbquery($masuk);
  	if ($rsx){
		echo "<script language='javascript'>alert('Simpan Berhasil');</script>";
		echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=list&".MYSID."';</script>";
		} 
	
//	echo $mata."<br>".$from."<br>".$untill."<br>".$xrate."<br>".$gcrid."<br>";
	}
	
 
  }
  
  
  function sub_del_curr($base){
  
  $gcrid		= $this->get_var('gcrid');
  
  $sql		= "Delete FROM gl_curr_rate WHERE  gcrid = '$gcrid'";
  $rs		= $base->dbquery($sql);
  		  if ($rs){
				echo "<script language='javascript'>alert('Hapus Berhasil');</script>";
				echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=list&".MYSID."';</script>";
		  }
  }
  
  function sub_budget_coa($base){


    $tpl = $base->_get_tpl('budget_coa.html');
    $tpl->defineDynamicBlock(array('row')); 
	$coa		= trim(strtoupper($this->get_var('coa')));
	$year		= $this->get_var('year');
	
	if ($coa !=""){ $addcoa		= "AND UPPER(a.coacode||' '||a.coaname) like '%$coa%'";}			
	if ($year!="") { $addyear	= "AND b.byear = '$year'";}
	
	$sql		= " select a.coacode||' '||a.coaname AS coa,b.byear,b.bmonth,b.bval,b.bcid 
					FROM GL_COA a, budget_coa b
				    WHERE a.coaid=b.coaid 
					$addcoa $addyear
					ORDER BY b.byear DESC,b.bmonth DESC,a.coacode
					 ";
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=budget_coa";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }
    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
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

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];


   while (!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'VNO'         			=> ++$no,
              'VCOA'         			=> $rs->fields['coa'],
              'VYEAR'         			=> $rs->fields['byear'],
              'VMONTH'        			=> $rs->fields['bmonth'],
              'VBUDGET'        			=> $this->format_money($base,$rs->fields['bval']),
			  'VEDIT'					=> "<a href='?mod=currency_rate&cmd=edit_bud&".MYSID."&bcid=".$rs->fields['bcid']."'><img src='images/edit_modify.gif' /></a>",
			 'VDELETE'					=> "<img src='images/mark1.gif' /></a>",
			 'LINKDEL'					=> "?mod=currency_rate&cmd=del_bud&".MYSID."&bcid=".$rs->fields['bcid']."",
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $tpl->Assign(array(
        'TITLE'			=> $base->getLang('List Budget COA'),
        'NO'  			=> "NO",
        'COA' 			=> "COA",
        'YEAR'  		=> "YEAR",
        'BUDGET'  		=> "BUDGET",
        'MONTH'  		=> "MONTH",
        'COAVALUE'		=> $this->get_var('coa'),
        'YEARVALUE'		=> $this->get_var('year'),
        'Tampil'		=> $base->getLang('Tampil'),
        'SID' 			=> MYSID,
        'ACTION'		=> "?mod=currency_rate&cmd=budget_coa&".MYSID,
        'aksitambah'	=> "?mod=currency_rate&cmd=edit_bud&".MYSID,
    ));

    $this->tpl = $tpl;

  }
  
  function sub_del_bud($base){
  
  $bcid		= $this->get_var('bcid');
  
  $sql		= "Delete FROM budget_coa WHERE  bcid = '$bcid'";
  $rs		= $base->dbquery($sql);
  		  if ($rs){
				echo "<script language='javascript'>alert('Hapus Berhasil');</script>";
				echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=budget_coa&".MYSID."';</script>";
		  }
  }

  function sub_edit_bud ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('edit_budget_coa_new.html');

    $ynow  = $this->get_var('ryear', date('Y'));
    $coaid_sel  = $this->get_var('coaid_sel');

    $sql_cb = "SELECT coacode || ' ' || coaname AS coa, coaid FROM gl_coa WHERE allow_post is true and coatid >= 4 AND coacode <> '000000'  ORDER BY coacode";
    $rs_cb = $base->dbQuery($sql_cb);
    $cmb = $rs_cb->GetMenu2('coaid_sel', $coaid_sel, true, false, 0, 'class="textbox" id="coaid_sel"');

    $sql = "SELECT DISTINCT TO_CHAR(gpend,'YYYY') AS thn FROM gl_period ORDER BY thn";
    $rs  = $base->dbQuery($sql);

    $ryear = '<select name="ryear" id="ryear">';
    while (!$rs->EOF) {
      $sel = '';
      $i = $rs->fields['thn'];

      if ($i == $ynow) $sel = 'selected';

      $ryear .= "<option value='$i' $sel>$i</option>";

      $rs->moveNext();
    }
    $ryear .= "</select>";

    $tpl->defineDynamicBlock('row');
    $addSQL = "";
    if($coaid_sel != '')
      $addSQL = " AND a.coaid = '".$coaid_sel."'";
    if($this->get_var('act')=='yes'){
    $sql = "SELECT a.coacode || ' ' || a.coaname AS coa, a.coaid, a.level,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 1 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jan,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 2 AND byear = '$ynow' AND coaid = a.coaid), 0) AS feb,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 3 AND byear = '$ynow' AND coaid = a.coaid), 0) AS mar,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 4 AND byear = '$ynow' AND coaid = a.coaid), 0) AS apr,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 5 AND byear = '$ynow' AND coaid = a.coaid), 0) AS mei,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 6 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jun,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 7 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jul,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 8 AND byear = '$ynow' AND coaid = a.coaid), 0) AS ags,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 9 AND byear = '$ynow' AND coaid = a.coaid), 0) AS sep,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 10 AND byear = '$ynow' AND coaid = a.coaid), 0) AS okt,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 11 AND byear = '$ynow' AND coaid = a.coaid), 0) AS nov,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 12 AND byear = '$ynow' AND coaid = a.coaid), 0) AS des
            FROM gl_coa a
            WHERE allow_post is true and a.coatid >= 4 ".$addSQL." AND a.coacode <> '000000'
	    ORDER BY a.coacode";
      }
      $rs  = $base->dbQuery($sql);

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row',array(
          'VNO'     => $no + 1,
          'COA'     => ($rs->fields['level'] == 1) ? "<strong>".$rs->fields['coa']."</strong>" : $rs->fields['coa'],
          'PADDING' => ($rs->fields['level'] * 5),
          'COAID'   => $rs->fields['coaid'],
          'VJAN'    => $rs->fields['jan'],
          'VFEB'    => $rs->fields['feb'],
          'VMAR'    => $rs->fields['mar'],
          'VAPR'    => $rs->fields['apr'],
          'VMEI'    => $rs->fields['mei'],
          'VJUN'    => $rs->fields['jun'],
          'VJUL'    => $rs->fields['jul'],
          'VAGS'    => $rs->fields['ags'],
          'VSEP'    => $rs->fields['sep'],
          'VOKT'    => $rs->fields['okt'],
          'VNOV'    => $rs->fields['nov'],
          'VDES'    => $rs->fields['des'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

      $tpl->Assign(array(
        'CMB_COA'   => $cmb,
        'CMB_TAHUN' => $ryear,
        'VTAHUN'    => $ynow,
      ));

      $this->tpl = $tpl;
  } /*}}}*/

  function sub_proses_edit_budget_coa_new($base)
  {
    //$base->db->debug = true;

    $coaid             = $this->get_var('coaid');
    $tahun_budget      = $this->get_var('tahun_budget');
    $pelaku            = $_SESSION['userdata']->pid;
    $date              = date('Y-m-d h:i:s');

    foreach ($coaid as $k => $v) {
      for ($i = 1; $i <= 12; $i++) {          
        $val_budget = $this->get_var($i.'_');

        $bcid = $base->dbGetOne("SELECT bcid FROM budget_coa WHERE bmonth = '".$i."' AND byear='".$tahun_budget."' AND coaid = '".$coaid[$k]."'");

        if ($bcid != '') {
            $update  = "UPDATE budget_coa
                          SET coaid = '".$coaid[$k]."',
                          byear ='".$tahun_budget."',
                          bmonth ='".$i."',
                          bval = '".$val_budget[$k]."',
                          modify_id = '".$pelaku."',
                          modify_time = '".$date."'
                          WHERE bcid = '".$bcid."'";
                  
              $rsx     = $base->dbquery($update);
        }
        else
        {

        $masuk   = "INSERT INTO budget_coa(coaid,byear,bmonth,bval,create_id,create_time,modify_id,modify_time)
                         VALUES
                          ('".$k."','".$tahun_budget."','".$i."','".$val_budget[$k]."','".$pelaku."','".$date."','".$pelaku."','".$date."')";
             $rsx     = $base->dbquery($masuk);
        }

      }
    }

    /************* DEBUG ************/
    if ($base->db->debug) {
      $base->db->rollBackTrans();
      die('DEBUG');
    }
    /************* DEBUG ************/

    if (!$rsx) {
      $berhasil = "Data Gagal Disimpan !";
      $base->db->rollBackTrans();
    } else {
      $berhasil = "Data Berhasil Disimpan";
      $base->db->commitTrans();
    }

    $base->kcfg['soft_error'] = false;
    echo "<script language=\"javascript\">window.alert('" . $berhasil . "');window.location.replace('?mod=currency_rate&cmd=edit_bud');</script>";
  }

  function sub_edit_bud_old($base){
  
    $tpl = $base->_get_tpl('edit_budget_coa.html');
    $tpl->defineDynamicBlock(array('row')); 	
	$bcid	= $this->get_var('bcid');

	if ($bcid !=""){	
	$sql		= "select a.coacode||' '||a.coaname AS coa,b.bcid,a.coacode,b.byear,b.bmonth,b.bval,b.bcid,a.coaid 
					from GL_COA a, budget_coa b
					WHERE a.coaid=b.coaid  AND bcid = '$bcid'
					ORDER BY b.byear DESC,b.bmonth DESC,a.coacode";
	$rs = $base->dbquery($sql);
	}
	
	$sql_cb 	= "select coacode||' '|| coaname AS coa, coaid from gl_coa ORDER by coacode";
	$rs_cb 		= $base->dbquery($sql_cb);
	$cmb 		= $rs_cb->getmenu2('coaid',$rs->fields['coaid'],true,false,0,'class="textbox"');		  
    $tpl->Assign(array(
        'TITLE'			=> $base->getLang('Edit Budget COA'),
        'NO'  			=> "NO",
        'COA' 			=> "COA",
        'YEAR'  		=> "YEAR",
        'VBYEAR'  		=> $rs->fields['byear'],
        'VBMONTH'  		=> $rs->fields['bmonth'],
        'VBVAL' 		=> $rs->fields['bval'],
        'VBBCID'  		=> $rs->fields['bcid'],
        'BUDGET'  		=> "BUDGET",
        'MONTH'  		=> "MONTH",
		'CMB'			=> $cmb,
        'COAVALUE'		=> $this->get_var('coa'),
        'YEARVALUE'		=> $this->get_var('year'),
        'Tampil'		=> $base->getLang('Tampil'),
        'SID' 			=> MYSID,
        'ACTION'		=> "?mod=currency_rate&cmd=proses_edit_budget_coa&".MYSID,
    ));
	
    $this->tpl = $tpl;
  }
  

	function sub_proses_edit_budget_coa($base){

	  $coaid			= $this->get_var('coaid');
	  $byear			= $this->get_var('byear');
	  $bmonth			= $this->get_var('bmonth');
	  $bcid				= $this->get_var('bcid');
	  $bval				= $this->get_var('bval');
	  $pelaku			= $_SESSION['userdata']->pid;
	  $date  			= date('Y-m-d h:i:s');


	if ($bcid !=""){
		
		$update	 = "UPDATE budget_coa
					SET coaid = '$coaid',
					byear ='$byear',
					bmonth ='$bmonth',
					bval = '$bval',
					modify_id = '$pelaku',
					modify_time = '$date'
					WHERE bcid = '$bcid'";
	
		   $rsx			= $base->dbquery($update);
			if ($rsx){
				echo "<script language='javascript'>alert('Update Berhasil');</script>";
				echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=budget_coa&".MYSID."';</script>";
				} 
		}else{
	
	 $masuk		= "INSERT INTO budget_coa
	 				(coaid,byear,bmonth,bval,create_id,create_time,modify_id,modify_time)
				   VALUES
				    ('$coaid','$byear','$bmonth','$bval','$pelaku','$date','$pelaku','$date')
					";
		   $rsx			= $base->dbquery($masuk);
			if ($rsx){
				echo "<script language='javascript'>alert('Simpan Berhasil');</script>";
				echo "<script language='javascript'>window.location = '?mod=currency_rate&cmd=budget_coa&".MYSID."';</script>";
				} 
	
		
		}	
	
	}

  	# start add by isal - Penambahan upload / download budget coa
  # 6 januari 2021
  function sub_updol_budget($base){
    #if($this->S['userdata']->pid==1) $base->db->debug=true;
    $tpl = $base->_get_tpl('setup_budget_updol.html');

      $mode = $this->get_var('mode');
      $jenis_barang = $this->get_var('jenis_barang');
      $jenis_gudang = $this->get_var('jenis_gudang');
      $kate_brg = $this->get_var('kate_brg');
      $arr_jenis_barang = array();
      $arr_jenis_barang['f'] = 'Obat / Alkes';
      $arr_jenis_barang['t'] = 'Logistik';

      $ynow  = $this->get_var('ryear', date('Y'));

      $sql = "SELECT DISTINCT TO_CHAR(gpend,'YYYY') AS thn FROM gl_period ORDER BY thn";
      $rs  = $base->dbQuery($sql);

      $ryear = '<select name="ryear" id="ryear">';
      while (!$rs->EOF) {
        $sel = '';
        $i = $rs->fields['thn'];

        if ($i == $ynow) $sel = 'selected';

        $ryear .= "<option value='$i' $sel>$i</option>";

        $rs->moveNext();
      }
      $ryear .= "</select>";

      /*-- download : to file xls --*/
    if ($mode == 'download')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=form_upload_budget.xls');
      $tpl = $base->_get_tpl('form_upload_budget.html'); #update cv 070418, posisi min max di tuker

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('row');

      // $sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan,a.min_stok,a.max_stok
      //    FROM mst_barang a
      //    -- LEFT JOIN mst_barang_ss b ON a.kode_brg = b.kode_brg
      //    WHERE a.is_aktif = 't' AND a.is_logistik = '$jenis_barang'
      //    ORDER BY a.nama_brg";

      #update cv 070418, data di samakan dengan sub_farmasi_setup_minimal_stok

      $addsql = "";

      $sql = "SELECT a.coacode || ' ' || a.coaname AS coa, a.coaid, a.level,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 1 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jan,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 2 AND byear = '$ynow' AND coaid = a.coaid), 0) AS feb,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 3 AND byear = '$ynow' AND coaid = a.coaid), 0) AS mar,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 4 AND byear = '$ynow' AND coaid = a.coaid), 0) AS apr,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 5 AND byear = '$ynow' AND coaid = a.coaid), 0) AS mei,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 6 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jun,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 7 AND byear = '$ynow' AND coaid = a.coaid), 0) AS jul,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 8 AND byear = '$ynow' AND coaid = a.coaid), 0) AS ags,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 9 AND byear = '$ynow' AND coaid = a.coaid), 0) AS sep,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 10 AND byear = '$ynow' AND coaid = a.coaid), 0) AS okt,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 11 AND byear = '$ynow' AND coaid = a.coaid), 0) AS nov,
              COALESCE((SELECT COALESCE(bval, 0) AS bval FROM budget_coa WHERE bmonth = 12 AND byear = '$ynow' AND coaid = a.coaid), 0) AS des
            FROM gl_coa a
            WHERE allow_post is true and a.coatid >= 4 ".$addSQL." AND a.coacode <> '000000'
            ORDER BY a.coacode";
      $rs  = $base->dbQuery($sql);

      if ($rs->EOF)
          $tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {

        for ($i = 1; $i <= 12; $i++) {
          $nominal = $base->dbGetOne("SELECT COALESCE(bval, 0) as nominal FROM budget_coa where bmonth=".$i." AND byear=".$ynow." AND coaid=".$rs->fields['coaid']);
          $tpl->assignDynamic('row',array(
            'VNO'     => $no + 1,
            'COA'     => ($rs->fields['level'] == 1) ? "<strong>".$rs->fields['coa']."</strong>" : $rs->fields['coa'],
            'PADDING' => ($rs->fields['level'] * 5),
            'COAID'   => $rs->fields['coaid'],
            'VJAN'    => $rs->fields['jan'],
            'VFEB'    => $rs->fields['feb'],
            'VMAR'    => $rs->fields['mar'],
            'VAPR'    => $rs->fields['apr'],
            'VMEI'    => $rs->fields['mei'],
            'VJUN'    => $rs->fields['jun'],
            'VJUL'    => $rs->fields['jul'],
            'VAGS'    => $rs->fields['ags'],
            'VSEP'    => $rs->fields['sep'],
            'VOKT'    => $rs->fields['okt'],
            'VNOV'    => $rs->fields['nov'],
            'VDES'    => $rs->fields['des'],
            'VTAHUN'  => $ynow,
            'VBULAN'  => $i,
            'VNOMINAL'=> $nominal !='' ? $nominal : 0,
          ));

          $tpl->parseConcatDynamic('row');

        }
        $rs->MoveNext();
      }

    } elseif ($mode == 'upload') {
      #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $proses = false;
      $msgerror = '';
      $recbrg = '';
      $ok = true;
      $pelaku            = $_SESSION['userdata']->pid;
      $date              = date('Y-m-d h:i:s');
      $base->db->BeginTrans();

      foreach ($data as $key => $row) {
        if (!$ok) break;

        #echo "key=$key #kode_brg=".$row[2]." #stok_max=".$row[5]." #stok_min=".$row[6]." #kode_gk=".$row[7]."<br>";
        #if ($key > 2) {
        if ($key > 1) { #update cv 070418 key  itu header nya, data dimulai dari key 2
          if ($row[1] <> '') {
            $record = array();
            $record['coaid'] = $row[1] ? $row[1] : 'NULL';
            $record['byear'] = $row[3] ? $row[3] : 'NULL';
            $record['bmonth'] = $row[4] ? $row[4] : 'NULL';
            $record['bval'] = $row[5] ? $row[5] : 'NULL';

            $sql = "SELECT * FROM budget_coa WHERE bmonth = '".$record['bmonth']."' AND byear='".$record['byear']."' AND coaid = '".$record['coaid']."'";
            $rs = $base->dbQuery($sql);

            if ($rs->fields['bcid'] != '') {
             $record['coaid'] = $row[1] ? $row[1] : 'NULL';
            $record['byear'] = $row[3] ? $row[3] : 'NULL';
            $record['bmonth'] = $row[4] ? $row[4] : 'NULL';
            $record['bval'] = $row[5] ? $row[5] : 'NULL';
                  $record['modify_id'] = $pelaku;
                  $record['modify_time'] = 'NOW()';

                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
                } else {
                  // $record['eoq_first'] = $eoq;
                  $record['create_id'] = $record['modify_id'] = $pelaku;

                  $newsql = $base->db->GetInsertSQL($rs, $record);
                  $ok = $base->dbQuery($newsql);
                }
          }
        }
      }

      if ($base->db->debug) {
        $base->db->rollBackTrans();
        die('DEBUG');
      }

      if ($ok) {
        $base->db->CommitTrans();
        die("<script>
            alert('Upload Berhasil');
            window.close();
            window.opener.location.reload();
          </script>");
      } else {
        $base->db->RollBackTrans();
        die("<script>
            alert('Upload Gagal');
            window.location.replace('?mod=farmasi_setup_nh&cmd=updol_minmax&".MYSID."');
          </script>");
      }
    }

      $sqljb = "SELECT 'ALL' AS name, '' AS id UNION
          SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
          SELECT 'Logistik' AS name, 't' AS id
          ORDER BY name";
      $rsjb = $base->dbQuery($sqljb);

      $rsgb = $base->dbQuery("SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d");

      $sql_kate_brg = "SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg";
    $rs_kate_brg = $base->dbQuery($sql_kate_brg);
    $comb_kate_brg = $rs_kate_brg->GetMenu2('kate_brg', $kate_brg, ":ALL", 0, true, 'class="textbox" id="kate_brg"');

      $tpl->assign(array(
          'TITLE'     => $base->getLang('Upload / Download Budget COA'),
          'CMB_TAHUN' => $ryear,
          'CBJB'      => $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
          'CBGB'      => $rsgb->getMenu2('jenis_gudang', $jenis_gudang, false, false, 0, 'class="textbox" id="jenis_gudang"'),
          'KEB_BRG'   => $base->getLang('Kebutuhan Barang Per Tahun'),
          'COST_PESAN'  => $base->getLang('Biaya Pemesanan Per Sekali Pesan'),
          'COST_SAVE'   => $base->getLang('Biaya Penyimpanan Baran Per Unit'),

          'SID'     => MYSID,
      ));

      $this->tpl = $tpl;
  }
  # end add by isal - Penambahan upload / download budget coa
}



// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
