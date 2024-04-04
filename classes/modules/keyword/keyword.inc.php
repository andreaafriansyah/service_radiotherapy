<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2008 Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | Lat Update: Rio R <rio@terakorp.com>	                                |
// +----------------------------------------------------------------------+
//


/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');
/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');
class keyword extends Modules
{
    var $tpl = null;
    var $modname = "keyword";
    var $errormsg = "";
	
    function keyword(&$base, $submenu = '')/*{{{*/
    {
        if (!defined('BASE_LOADED')) 
		{
            die('Error in keyword Module: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        if ($this->get_var('isDebug', 0) == 1) 
		{
            $this->_setDebug($base);
        }
	
        $function = 'sub_' . $submenu;
        if (method_exists($this, $function)) 
		{
            $this->$function($base);
        } 
		else 
		{
            htmldie('Error in keyword Module: undefined method ' . $func . '()');
        }
    }/*}}}*/

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     * @param object $base An instance of Base object.
     * @access public
     */
    function sub_controller(&$base) /*{{{*/
    {
        $submenu = $this->get_var('cmd');
        $function = 'sub_' . $submenu;
        
		if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } 
		else 
		{
            die("please add cmd to query the function");
     }
    } /*}}}*/

  /*
    Function Name   : sub_cash
    Author          : yahya@terakorp.com
  */
    function sub_cash($base)/*{{{*/
    {
      //$base->db->debug = true;
			$keyword		= $this->get_var('keyword');
			$msisdn			= $this->get_var('msisdn');
			$param			= $this->get_var('component');
			$param			=	urldecode(stripslashes($param));
			$sms_type		= $this->get_var('type');
			
			
			$c = $this->_jumlah_param($param);
			$p = $this->_explode_param($param);
			$tanggal = date("Y-m-d");
			
			$sms="Kas Anda hari ini 80.000.000";
			$sms=urlencode($sms);
			
			$push=$base->kcfg["sms_receive_url"]."index.php?mod=sms_noauth&cmd=send&keyword=$keyword&msisdn=$msisdn&sms=$sms&type=$sms_type";
			
			$this->_httpPush($push);
      }/*}}}*/  
		
	function sub_error($base)/*{{{*/
    {
      //$base->db->debug = true;
			$keyword		= $this->get_var('keyword');
			$msisdn			= $this->get_var('msisdn');
			$param			= $this->get_var('component');
			$param			=	urldecode(stripslashes($param));
			$sms_type		= $this->get_var('type');
			
			
			$c = $this->_jumlah_param($param);
			$p = $this->_explode_param($param);
			$tanggal = date("Y-m-d");
			
			$sms="SMS Anda Error, cek authorisasi / keyword ke admin";
			$sms=urlencode($sms);
			
			$push=$base->kcfg["sms_receive_url"]."index.php?mod=sms_noauth&cmd=send&keyword=$keyword&msisdn=$msisdn&sms=$sms&type=$sms_type";
			
			$this->_httpPush($push);
         
      
    }/*}}}*/  
	
	function sub_opd($base)/*{{{*/
    {
      		$keyword		= $this->get_var('keyword');
			$msisdn			= $this->get_var('msisdn');
			$param			= $this->get_var('component');
			$param			=	urldecode(stripslashes($param));
			$sms_type		= $this->get_var('type');
			
			$base->db->debug=true;
			$c = $this->_jumlah_param($param);
			$p = $this->_explode_param($param);
			$tanggal = date("Y-m-d");
			
			if($c > 1)
			{
				$department = array(0,8,10,52);
				$departmentname = array('',"Obgyn","Pediatric","Psicology");
				$dokter = array(0,-252,-236);
				$doktername = array(0,"Nugroho K. Prof. dr. SpOG (K)","Attila Dewanti, dr. SpA");
				
				$sqlpoli="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.reg_date)= date(now()) AND A.is_inpatient='f' and  A.current_dept_nr = ".$department[$p[0]] ." and A.doctor_id = " .$dokter[$p[1]];
				
				$jmlpoli=$base->dbGetOne($sqlpoli);
				
				$sms= "Jumlah Pasien ".$departmentname[$p[0]] ." untuk dokter ".$doktername[$p[1]] ."  sampai saat ini adalah " . $jmlpoli ." orang";
			}
			else
			{
				$sqlpoli="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.reg_date)= date(now()) AND A.is_inpatient='f'";
				
				$jmlpoli=$base->dbGetOne($sqlpoli);
				
				$sms= "Jumlah Pasien Rawat Jalan sampai saat ini adalah " . $jmlpoli ." orang";
			
			}
			$sms=urlencode($sms);
			
			$push=$base->kcfg["sms_receive_url"]."index.php?mod=sms_noauth&cmd=send&keyword=$keyword&msisdn=$msisdn&sms=$sms&type=$sms_type";
			
			$this->_httpPush($push);
         $base->db->debug=false;
      
    }/*}}}*/  
	
	function sub_ip($base)/*{{{*/
    {
       		$keyword		= $this->get_var('keyword');
			$msisdn			= $this->get_var('msisdn');
			$param			= $this->get_var('component');
			$param			=	urldecode(stripslashes($param));
			$sms_type		= $this->get_var('type');
			
			$base->db->debug=true;
			$c = $this->_jumlah_param($param);
			$p = $this->_explode_param($param);
			$tanggal = date("Y-m-d");
			
			 
			
 			if($c = 1)
			{
				$sqlclass = "select hcid,class_name from hotel_class where hcid in (SELECT c.hcid
							FROM   regpatient a,hotel_bed b,hotel_room c 
							WHERE  a.current_bed_nr = b.hbid AND b.hrid=c.hrid AND (DATE(a.discharge_date)>'".$tanggal ."' OR a.is_discharged='f') AND DATE(a.reg_date)<='".$tanggal ."' AND a.is_inpatient='t'
							 group by c.hcid)";
				$rsclass = $base->dbQuery($sqlclass);
				if(!$rsclass->EOF)
				{
					while(!$rsclass->EOF)
					{	
						$sql = "SELECT a.regpid 
								FROM   regpatient a,hotel_bed b,hotel_room c 
								WHERE  a.current_bed_nr = b.hbid AND b.hrid=c.hrid AND c.hcid = ".$rsclass->fields['hcid']." AND (DATE(a.discharge_date)>'".$tanggal ."' OR a.is_discharged='f')
											 AND DATE(a.reg_date)<='".$tanggal ."'
											 AND a.is_inpatient='t'
								 group by a.regpid";
						$rs = $base->dbQuery($sql);
						
						$classname = $rsclass->fields['class_name'];
						$total = $rs->RecordCount();
						$rsclass->MoveNext();
						
						if($rsclass->EOF)
						{
							$classmessage .=" Kelas ".$classname." berjumlah ".$total;
						}
						else
						{
							$classmessage .=" Kelas ".$classname." berjumlah ".$total.", ";
						}
						
					}
				}
			} 
			
/*			$sql = "SELECT  a.regpid 
								FROM   regpatient a 
								WHERE  (DATE(a.discharge_date)>'".$tanggal ."' OR a.is_discharged='f')
											 AND DATE(a.reg_date)<='".$tanggal ."'
											 AND a.is_inpatient='t'
								 group by a.regpid";
			$rs = $base->dbQuery($sql);
						
			$sms= " Sampai dengan tanggal ".$tanggal." Jumlah Pasien Rawat Inap semua kelas adalah ". $rs->RecordCount();;*/
			$sms= " Sampai dengan tanggal ".$tanggal.", Pasien Rawat Inap adalah :". $classmessage;
			
			if (strlen($sms) > 160)
			{
				$smslen = ceil(strlen($sms)/160);
				$f=0;
				$l=159;
				for($i=0; $i<$smslen; $i++)
				{ 
						$message=substr($sms,$f,$l);
						
						$sql = "SELECT * FROM send_sms WHERE 1=2";
						$rs = $base->dbquery($sql);
						$rec['ssid'] 	= $base->dbGetOne("select nextval('send_sms_ssid_seq')");
						$rec['nohp']	=$msisdn;
						$rec['msg']		=$message;
						$rec['sms_type']= '8';
						$rec['keyword']= 'ip';
						$rec['pid']=-1;
						
						$qinsert = "";
						
						$qinsert = $sqli[] = $base->db->getInsertSQL($rs,$rec);
						$ok = $base->dbQuery($qinsert);
						if(!$ok)
						{
							$base->db->rollBackTrans();
							die("Insert Failed...");
						}	
						else
						{	
							  $qry[] = sprintf($base->kcfg["sms_url"],$msisdn,urlencode($message));
							  $f+=159;
						 }
				}
			}
			else
			{
				$sql = "SELECT * FROM send_sms WHERE 1=2";
				$rs = $base->dbquery($sql);
				$rec['ssid'] = $base->dbGetOne("select nextval('send_sms_ssid_seq')");
				$rec['nohp']=$msisdn;
				$rec['msg']=$sms;
				$rec['sms_type']= '8';
				$rec['keyword']= 'ip';
				$rec['pid']=-1;
				
				$qinsert = "";
				
				$qinsert = $sqli[] = $base->db->getInsertSQL($rs,$rec);
				$ok = $base->dbQuery($qinsert);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					die("Insert Failed...");
				}
				else
				{
					$qry[] = sprintf($base->kcfg["sms_url"],$msisdn	,urlencode($sms));
				}
			}
					
			foreach($qry as $k => $v)
			{
				  $v = str_replace(array("\"","'","`"),array(" "," "," "),$v);
				  system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
				  //$this->_httpPush($v);
			}
 
		 $base->kcfg['soft_error'] = false;
      
    }/*}}}*/  
	
	function sub_it($base)/*{{{*/
    {
       		$keyword		= $this->get_var('keyword');
			$msisdn			= $this->get_var('msisdn');
			$param			= $this->get_var('component');
			$param			=	urldecode(stripslashes($param));
			$sms_type		= $this->get_var('type');
			
			//$base->db->debug=true;
			$c = $this->_jumlah_param($param);
			$p = $this->_explode_param($param);
			$tanggal = date("Y-m-d");
			
			 
			//if($c > 0)
			{
				$something = exec("bash /home/terakorp/backup/database_util.sh dump teramedik");
				echo "bash /home/terakorp/backup/database_util.sh  $p[0] $p[1]" ;
			}
				
		 $base->kcfg['soft_error'] = false;
      
    }/*}}}*/  
	
}

?>
