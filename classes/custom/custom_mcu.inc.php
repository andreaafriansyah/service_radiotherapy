<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-02-25 05:58:03 PM
**/

class custom_mcu extends mcu
{
  var $tpl = '';

	function sub_mcu_act_edit_team($base)/*{{{*/
  {
	if($this->S['userdata']->pid == 2) $base->db->debug = true;
    $sqla=array();
    $mpaid=$this->get_var('mpaid');
    $regpid=$this->get_var('regpid');
    $doc=$this->get_var('dok');
    
    $data['doc_id']=$this->get_var('doc_id');
    $sql="SELECT * FROM mcu_pasien WHERE mpaid='{$mpaid}'";
    $rs=$base->dbquery($sql);
    $sqla[0] = $base->db->getUpdateSQL($rs,$data);
    
    if(is_array($doc))
    {
      $i=1;
            
      ksort($doc);
      reset($doc);
      foreach($doc as $k=>$v)
      {
        $mpdid=$base->dbGetOne("SELECT a.mpdid FROM mcu_paket_d a,mcu_paket b,mcu_pasien c 
            WHERE a.mpid=b.mpid AND b.mpid=c.mpid AND c.mpaid={$mpaid}  AND a.mmid='{$k}'"); 
						
				$data1['doctor_id']=$v;
				$data1['tester_id']=$v;
				$mmidfrom = $base->dbGetOne("SELECT mmid FROM mcu_paket_d WHERE mpdid=$mpdid");
				if($mmidfrom == 0) { # KEBIDANAN / OBGYN
					$sql="SELECT * FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$mpdid}'";
					$rs=$base->dbquery($sql);					
					$sqla[$i]=$base->db->getUpdateSQL($rs,$data1);
					$i++;
					
					$sql="SELECT doctor_id FROM patient_tindakan WHERE regpid='{$regpid}' AND mpaid='{$mpaid}'";					        	
				} elseif($mmidfrom == 8) { # LAB
					$sql_locid ="SELECT locid FROM laboratory_order_chem WHERE regpid='{$regpid}' AND locid IN 
												(SELECT DISTINCT x.locid FROM laboratory_order_chem_detail x WHERE x.mpaid = $mpaid AND lpid NOT IN(323))";				
					$locid=$base->dbGetOne($sql_locid);					
					
					$sql = "SELECT tester_id FROM laboratory_order_chem WHERE locid = $locid";
					#$sqla[$i]=$base->db->getUpdateSQL($rs,$data1);	
				} elseif($mmidfrom == 9) { # RAD
					#$sql_romid ="SELECT romid FROM radiologi_order_mst WHERE regpid='{$regpid}' AND romid = 
					#							(SELECT DISTINCT x.romid FROM radiologi_order x WHERE x.mpaid = $mpaid)";				
					#$romid=$base->dbGetOne($sql_romid);										
					#$sql = "SELECT tester_id FROM radiologi_order_mst WHERE romid = $romid";
				} else {
					$sql="SELECT * FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$mpdid}'";
				}
        $rs=$base->dbquery($sql);

        $sqla[$i]=$base->db->getUpdateSQL($rs,$data1);
        $i++;
      }
    }
    
    if($this->S['userdata']->pid == 2) $base->db->debug = false;
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $ok=true;
    
    foreach($sqla as $k=>$v)
    {
      if(!$ok)break;
      if($v!='')$ok = $base->dbquery($v);
    }
    
    if (!$ok || $base->db->debug)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
			die('DEBUG');
    }
    else
    {
      $base->db->commitTrans();
    }
    
    $base->kcfg['soft_error'] = false;    
    
    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
  }/*}}}*/


}
?>
