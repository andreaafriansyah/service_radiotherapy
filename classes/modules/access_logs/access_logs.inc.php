<?php

/**
 * @author gunab
 * @copyright 2012
 */


loadClass('dateparse');
class access_logs extends modules
{
    var $tpl = "";
    var $modname = "access_logs";
    var $pesan = "";
    
    var $msg = '';
    
    //parameter 'base' is a caller class that extends base class
    function access_logs(&$base,$submenu="")/*{{{*/
    {
        if (!defined("BASE_LOADED")) die("Accounting: base class not loaded");
        
        //run parent's constructor
        $this->modules();
        
        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else htmldie("access_logs: no submenu '$submenu' function");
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
        else return $this->sub_list($base);
    }/*}}}*/
    
    function sub_list($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('access_logs_list.html');
        $tpl->defineDynamicBlock('row');
        $sdate = $this->get_var('sdate');
        $edate = $this->get_var('edate');
        $ip_address = $this->get_var('ip_address');
        
        
        if($sdate != '' && $edate != '')
            $addsql = " AND DATE(a.create_date) BETWEEN '{$sdate}' AND  '{$edate}'";
        if($ip_address != '')
            $addsql .= " AND ip_address = '{$ip_address}'";
        
        $sql = "SELECT a.login_id, a.ip_address, b.login_name, COUNT(walid) as login_count
                , to_char( MAX(a.create_date), 'Day, DD Mon YYYY HH24:MI:SS') as last_login  
                FROM web_access_logs a, web_users b 
                WHERE a.login_id=b.login_id {$addsql}
                GROUP BY a.login_id, ip_address, b.login_name
                ORDER BY MAX(a.create_date) DESC";
        $rs = $base->dbQuery($sql);
        
        if($rs->EOF)
            $tpl->assign('row', '<tr><td colspan=5>No record found</td></tr>');
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row', $rs->fields);
            $tpl->parseConcatDynamic('row');    
            $rs->moveNext();
        }
        
        $tpl->assign(array(
            'sdate' => $sdate,
            'edate' => $edate,
            'ip_address' => $ip_address
        ));
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_detail($base)
    {
        $tpl = $base->_get_tpl('access_logs_detail.html');
        $tpl->defineDynamicBlock('row');
        $login_id = $this->get_var('login_id');
        
        $sql = "SELECT a.login_id, a.ip_address, b.login_name
                , to_char( a.create_date, 'Day, DD Mon YYYY HH24:MI:SS') as login_date  
                FROM web_access_logs a, web_users b 
                WHERE a.login_id=b.login_id {$addsql}
                GROUP BY a.login_id, ip_address, b.login_name
                ORDER BY MAX(a.create_date) DESC";
        $rs = $base->dbQuery($sql);
        
        if($rs->EOF)
            $tpl->assign('row', '<tr><td colspan=4>No record found</td></tr>');
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row', $rs->fields);
            $tpl->parseConcatDynamic('row');    
            $rs->moveNext();
        }
        
        $this->tpl = $tpl;
    }
  
}
?>