<?php
/**
 * cv <icep@terakorp.com>
 * setup master lokasi FA 07 Mei 2015 10:24 WIB
*/
loadClass('navbar.teranavbar');

class farmasi_lokasi_fa extends Farmasi
{
  var $tpl     = "";
  var $modname = "farmasi_lokasi_fa";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_lokasi_fa(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Lokasi FA : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Farmasi Lokasi FA: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
    /**
     * function sub_list_lokasi_fa
     * @author icep@terakorp.com 07 Mei 2015
     * fungsi untuk menampilkan list data master lokasi FA
    */  
	function sub_list_lokasi_fa($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('list_lokasi_fa.html');
        $tpl->defineDynamicBlock(array('row','search','print'));
        $excel = $this->get_var('xls');
        $prn = $this->get_var('prn');
        $name = $this->get_var('name');
        $floor = $this->get_var('floor');
        $ccid = $this->get_var('ccid');
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_lokasi_fa.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        else if($prn == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
        }else{
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
        }					
		
        $addSQL = "";
        
        if($name!='')
            $addSQL .= "AND rtrim(lower(a.name)) LIKE lower('%".trim($name)."%') ";
        
        if($floor!='')
            $addSQL .= "AND rtrim(lower(a.floor)) LIKE lower('%".trim($floor)."%') ";
            
        if($ccid!='')
            $addSQL .= "AND a.ccid='".trim($ccid)."' ";
            
        
        $sql = "SELECT a.lid,a.name,a.description,a.floor,a.asset_code,b.name as cost_c_name
                FROM location a, cost_center b
                WHERE a.ccid = b.ccid
                ".$addSQL."
                ORDER BY a.floor,a.asset_code,a.name";
        //$this->myPrint_r($sql);
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_lokasi_fa";
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        if ($excel == 't' || $prn == 't')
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
        
        if ($excel == 't' || $prn == 't')
            $tpl->assign('PREVNEXT','');
        
        if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
    
        
       while (!$rs->EOF)
        {
            $detail = '<img style="border: 0; cursor: pointer;" src="images/icns/edit.gif" title="Edit" onclick="window.location.replace(\'?mod=farmasi_lokasi_fa&cmd=detail_lokasi&lid='.$rs->fields['lid'].'&'.MYSID.'\');" /> &nbsp;';
            $hapus = '<img style="border: 0; cursor: pointer;" src="images/icns/delete.gif" title="Delete" onclick="if(confirm(\'Data lokasi '.$rs->fields['name'].' akan dihapus ?\')) window.location.replace(\'?mod=farmasi_lokasi_fa&cmd=act_add_lokasi&lid='.$rs->fields['lid'].'&del=t&'.MYSID.'\');" />';
            $tpl->assignDynamic('row',array(
                  'VNO'         => ++$no,
                  'VLOCNAME'    => $rs->fields['name'],
                  'VDESC'       => $rs->fields['description'],
    			  'VFLOOR'		=> $rs->fields['floor'],
    			  'VASODE'		=> $rs->fields['asset_code'],
    			  'VCC'			=> $rs->fields['cost_c_name'],
                  'VACTION'     => ($prn == 't' || $excel == 't')? '' : $detail." ".$hapus,
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $rs_ccid = $base->dbQuery("SELECT name, ccid FROM cost_center");
		$cb_ccid = $rs_ccid->getMenu2('ccid',$ccid,true,false,1,'id="ccid"');
        
        $tpl->assign(array(
        	'KEYNAME'		=> $this->get_var('name'),
        	'KEYFLOOR'		=> $this->get_var('floor'),
            'CB_CC'         => $cb_ccid,
            'listing'       => ($prn == 't' || $excel == 't')? 'print' : 'listing',
            'DISP_PRN'      => ($prn == 't' || $excel == 't')? 'none' : '',
            'Action'        => ($prn == 't' || $excel == 't')? '' : $base->getLang('Action'),
        	'ACTION'		=> '?mod=farmasi_lokasi_fa&cmd=list_lokasi_fa&'.MYSID,
            'mod_excel'     => '?mod=farmasi_lokasi_fa_nh&cmd=list_lokasi_fa&'.MYSID,
            'sid'           => MYSID,
       	));
        
        $this->tpl = $tpl;
	} /*}}}*/
	
    
    /**
     * function sub_detail_lokasi
     * @author icep@terakorp.com 07 Mei 2015
     * fungsi untuk tambah / edit data master lokasi FA
    */ 
    function sub_detail_lokasi($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('farmasi_detail_lokasi.html');
        
        $lid = $this->get_var('lid');
        
        if($lid!=''){
            $rs = $base->dbQuery('SELECT a.lid,a.name,a.description,a.floor,a.asset_code,a.ccid,b.name as cost_c_name
                                FROM location a, cost_center b
                                WHERE a.ccid = b.ccid AND a.lid='.$lid);
        }
        
        $rs_ccid = $base->dbQuery("SELECT name, ccid FROM cost_center");
		$cb_ccid = $rs_ccid->getMenu2('ccid',$rs->fields['ccid'],true,false,1,'id="ccid"');
        
        $tpl->assign(array(
              'TITLE'       => ($lid=='')?$base->getLang('Added location F/A'):$base->getLang('Edit location F/A'),
              'VLOCNAME'    => $rs->fields['name'],
              'VDESC'       => $rs->fields['description'],
              'VFLOOR'      => $rs->fields['floor'],
              'VASCODE'     => $rs->fields['asset_code'],
              'VCCID'       => $cb_ccid,
              'VLID'        => $lid
              ));
        $this->tpl = $tpl;
    }/*}}}*/
    
    /**
     * function sub_act_add_lokasi
     * @author icep@terakorp.com 07 Mei 2015
     * fungsi untuk proses tambah / edit / hapus data master lokasi FA
    */ 
    function sub_act_add_lokasi($base) /*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $del = $this->get_var('del','');
        $lid = $this->get_var('lid');
        $loc_name = $this->get_var('loc_name');
        $description = $this->get_var('description');
        $floor = $this->get_var('floor');
        $asset_code = $this->get_var('asset_code');
        $ccid = $this->get_var('ccid');
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        
        if(($loc_name=='' || $description=='' || $ccid=='' || $floor=='' || $asset_code=='' || strlen($floor) > 20 || strlen($asset_code) > 3) && $del==''){
            $base->db->rollBackTrans();
            die("ERROR...");
            return false;
        }
        
        
        if($lid!='' && $del==''){
            $ok = true;
            $record = array();
            $record['name'] 	    = $loc_name;
    		$record['description'] 	= $description;
    		$record['floor']		= $floor;
            $record['asset_code']	= $asset_code;
            $record['ccid']	        = $ccid;
    
    		$rsi = $base->dbquery("select * from location where lid=".$lid);
    		if($ok){
                $sqli = $base->db->getUpdateSQL($rsi,$record);
                $ok = $base->dbquery($sqli);
            }
        }else if($lid!='' && $del=='t'){
            $ok = $base->dbQuery("DELETE FROM location where lid=".$lid);
        }else{
            $ok = true;
            $seqlid = @intval($base->dbgetone('SELECT MAX(lid) FROM location')) + 1; 
            $record = array();
            $record['lid'] 	        = $seqlid;
            $record['name'] 	    = $loc_name;
    		$record['description'] 	= $description;
    		$record['floor']		= $floor;
            $record['asset_code']	= $asset_code;
            $record['ccid']	        = $ccid;
    
    		$rsi = $base->dbquery("select * from location where 1=2");
    		if($ok){
                $sqli = $base->db->getInsertSql($rsi,$record);
                $ok = $base->dbquery($sqli);
            }
        }
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CV...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            $msg = 'failed';
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
            $msg = 'successful';
		} 
        
        echo "<script type='text/javascript'>
                    alert('Process ".$msg." !');
                 window.location.replace('?mod=farmasi_lokasi_fa&cmd=list_lokasi_fa');
                 </script>   
                ";
        
    }/*}}}*/
    
}
?>
