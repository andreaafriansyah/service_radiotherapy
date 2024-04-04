<?php
/**
 * @author : cv <icep@terakorp.com>
 * setup master membership 01 Juli 2015 10:24 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class mst_membership extends masterdata
{
    var $tpl     = "";
    var $modname = "mst_membership";
	var $errmsg  = "";

    //parameter 'base' is a caller class that extends base class
    function mst_membership(&$base,$submenu="")/*{{{*/
    {
        if (!defined("BASE_LOADED")) die("mst_membership : base class not loaded");
        
        //run parent's constructor
        $this->Modules();
        
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("mst_membership: no submenu '$submenu' function");
        return $this;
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
		else return $this->sub_list_member_mst($base);
	}/*}}}*/
    
    
    /**
     * function sub_list_member_mst
     * @author icep@terakorp.com 01 Juli 2015
     * fungsi untuk menampilkan list data master membership
    */  
	function sub_list_member_mst($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('list_member_mst.html');
        $tpl->defineDynamicBlock(array('row','search','print'));
        $excel = $this->get_var('xls');
        $prn = $this->get_var('prn');
        $memname = $this->get_var('memname');
        $code = $this->get_var('code');
        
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
        
        if($memname!='')
            $addSQL .= "AND rtrim(lower(a.member_name)) LIKE lower('%".trim($memname)."%') ";
        
        if($code!='')
            $addSQL .= "AND rtrim(lower(a.code)) LIKE lower('%".trim($code)."%') ";
            
            
        
        $sql = "SELECT * FROM membership a
                WHERE 1=1
                ".$addSQL."
                ORDER BY a.member_name";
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
            $detail = '<img style="border: 0; cursor: pointer;" src="images/icns/edit.gif" title="Edit" onclick="window.location.replace(\'?mod=mst_membership&cmd=detail_mst_member&mid='.$rs->fields['mid'].'&'.MYSID.'\');" /> &nbsp;';
            $hapus = '<img style="border: 0; cursor: pointer;" src="images/icns/delete.gif" title="Delete" onclick="if(confirm(\'Data member '.$rs->fields['nmember_name'].' akan dihapus ?\')) window.location.replace(\'?mod=mst_membership_nh&cmd=act_add_mst_member&mid='.$rs->fields['mid'].'&del=t&'.MYSID.'\');" />';
            $tpl->assignDynamic('row',array(
                  'VNO'         => ++$no,
                  'VMEMNAME'    => $rs->fields['member_name'],
                  'VCODE'       => $rs->fields['code'],
    			  'VNOTE'		=> $rs->fields['notes'],
    			  'VMINAGE'		=> $rs->fields['min_age'],
    			  'VMAXAGE'		=> $rs->fields['max_age'],
                  'VACTION'     => ($prn == 't' || $excel == 't')? '' : $detail." ".$hapus,
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $rs_ccid = $base->dbQuery("SELECT name, ccid FROM cost_center");
		$cb_ccid = $rs_ccid->getMenu2('ccid',$ccid,true,false,1,'id="ccid"');
        
        $tpl->assign(array(
        	'KEYMEMNAME'	=> $memname,
        	'KEYCODE'		=> $code,
            'listing'       => ($prn == 't' || $excel == 't')? 'print' : 'listing',
            'DISP_PRN'      => ($prn == 't' || $excel == 't')? 'none' : '',
            'Action'        => ($prn == 't' || $excel == 't')? '' : $base->getLang('Action'),
        	'ACTION'		=> '?mod=mst_membership&cmd=list_member_mst&'.MYSID,
            'mod_excel'     => '?mod=mst_membership_nh&cmd=list_member_mst&'.MYSID,
            'sid'           => MYSID,
       	));
        
        $this->tpl = $tpl;
	} /*}}}*/
	
    
    /**
     * function sub_detail_mst_member
     * @author icep@terakorp.com 02 Juli 2015
     * fungsi untuk tambah / edit data master member
    */ 
    function sub_detail_mst_member($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('detail_mst_member.html');
        
        $mid = $this->get_var('mid');
        
        if($mid!=''){
            $rs = $base->dbQuery('SELECT a.* FROM membership a WHERE a.mid='.$mid);
        }
                
        $tpl->assign(array(
              'TITLE'       => ($lid=='')?$base->getLang('Added Membership Master Data'):$base->getLang('Edit Membership Master Data'),
              'VMEMNAME'    => $rs->fields['member_name'],
              'VCODE'       => $rs->fields['code'],
              'VNOTE'       => $rs->fields['notes'],
              'VMINAGE'     => $rs->fields['min_age'],
              'VMAXAGE'     => $rs->fields['max_age'],
              'VMID'        => $mid
              ));
        $this->tpl = $tpl;
    }/*}}}*/
    
    /**
     * function sub_act_add_lokasi
     * @author icep@terakorp.com 07 Mei 2015
     * fungsi untuk proses tambah / edit / hapus data master member
    */ 
    function sub_act_add_mst_member($base) /*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $del = $this->get_var('del','');
        $mid = $this->get_var('mid');
        $memname = $this->get_var('memname');
        $code = $this->get_var('code');
        $note = $this->get_var('note');
        $min_age = $this->get_var('min_age');
        $max_age = $this->get_var('max_age');
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        
        if( ($memname=='' || $code=='' ) && $del==''){
            $base->db->rollBackTrans();
            die("ERROR...");
            return false;
        }
        
        
        if($mid!='' && $del==''){
            $ok = true;
            $record = array();
            $record['nmember_ame'] = $memname;
    		$record['code'] 	   = $code;
    		$record['notes']	   = $note;
            $record['min_age']	   = $min_age;
            $record['max_age']	   = $max_age;
    
    		$rsi = $base->dbquery("select * from membership where mid=".$mid);
    		if($ok){
                $sqli = $base->db->getUpdateSQL($rsi,$record);
                $ok = $base->dbquery($sqli);
            }
        }else if($mid!='' && $del=='t'){
            //cek dulu member nya udah digunakan belom
            $memberused = $base->db->getOne("SELECT count(mpid) FROM membership_person WHERE mid=".$mid);
            if($memberused < 1){
                $ok = $base->dbQuery("DELETE FROM membership where mid=".$mid);
            }else{
                $membername = $base->db->getOne("SELECT member_name FROM membership WHERE mid=".$mid);
                $base->db->rollbackTrans();
                die("<script type='text/javascript'>
                    alert('Masih ada pasien yang teregistrasi dengan member ".$membername." !');
                 window.location.replace('?mod=mst_membership&cmd=list_member_mst&".MYSID."');
                 </script>   
                ");
            }
        }else{
            $ok = true;
            $seqmid = @intval($base->dbgetone('SELECT MAX(mid) FROM membership')) + 1; 
            $record = array();
            $record['mid'] 	       = $seqmid;
            $record['member_name'] = $memname;
    		$record['code'] 	   = $code;
    		$record['notes']	   = $note;
            $record['min_age']	   = $min_age;
            $record['max_age']	   = $max_age;
    
    		$rsi = $base->dbquery("select * from membership where 1=2");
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
                 window.location.replace('?mod=mst_membership&cmd=list_member_mst&".MYSID."');
                 </script>   
                ";
        
    }/*}}}*/
    
}
?>
