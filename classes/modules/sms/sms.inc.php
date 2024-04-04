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
class sms extends Modules
{
    var $tpl = null;
    var $modname = "sms";
    var $errormsg = "";
	
    function sms(&$base, $submenu = '')/*{{{*/
    {
        if (!defined('BASE_LOADED')) 
		{
            die('Error in sms Module: base class not loaded');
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
            htmldie('Error in sms Module: undefined method ' . $func . '()');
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
    Function Name   : sub_send_sms
    Author          : rio@terakorp.com
    Create Date     : Mon Jun 30 16:12:07 WIT 2008 
    Description     : Fungsi untuk mengirim sms. Pembedaan jenis sms ditentukan oleh query string $type
  */
    function sub_send_sms($base)/*{{{*/
    {
//      	  $base->db->debug = true;
		  $rec = $this->P;
		  $sms_type				=$this->get_var('type');
		  $pilih          = $this->get_var('pilih');
		  $nohp           = $this->get_var('nohp');
		  $dok            = $this->get_var('dok');
		  $rb            	= $this->get_var('rb');
		  $tgl_janji      = $this->get_var('tgl_janji');
		  $jam_janji      = $this->get_var('jam_janji');
		  $msg_blast      = $this->get_var('message');
		  $regpid      	  = $this->get_var('regpid');
		  $update_id = $_SESSION['userdata']->pid;
          //echo "pilih=".$pilih;
		  //var_dump($this->P);
		  $sqli = array();
		  $qry = array();
				
		  $field = $rb == '1'?'msg_ina':'msg_en';

	      if($pilih==''  AND $sms_type!=3){
	      
                die("<script language>alert('Pilih Pasiennya Terlebih Dahulu Sebelum Mengirim SMS !');window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".MYSID."');</script>");
	      
          } 				
	
		  $base->kcfg['soft_error'] = true;
		  $base->db->beginTrans();
      
          //tambahan erik 29 april 2010
          $sql_rs="select data from configs where confname='company_name'";
	      $rs_name=$base->dbGetOne($sql_rs);
      

		  if($sms_type==3) //Freetype
		  {
				$sql = "SELECT name_real FROM person where pid = ".$_SESSION['userdata']->pid;
				$rsn = $base->dbQuery($sql);
				
				$nomor = str_replace(" ","",$this->get_var('nomor'));
				$pesan = $this->get_var('pesan');
				//$pesan = $pesan.' <Pengirim: '.trim($rsn->fields['name_real']).'>';
				$pesan = $pesan.' <Pengirim: Management of '.$rs_name.'>';
				
				$msg = $pesan;
				$refresh="<script language>window.location.replace('?mod=crm&cmd=add_sms&".MYSID."');</script>";
				
				$no_arr = explode(",", $nomor);
				
				foreach($no_arr as $k => $v)
				{
					$vnom = substr($v, 0, 1);
					$vnome = substr($v, 1);
				//	if($vnom == 0) $vnomor = '62'.$vnome;
				//	else $vnomor = $v;
					
					$nomer_hp = $this->_check_nohp($vnomor);
					//die($nomer_hp);
					$sql = "SELECT * FROM send_sms WHERE 1=2";
					$rs = $base->dbquery($sql);
					$rec['ssid'] = $base->dbGetOne("select nextval('send_sms_ssid_seq')");
					$rec['nohp']=$nomer_hp;
					$rec['msg']=$msg;
					$rec['pid']=$base->dbGetOne("select pid from person where mobile_nr='".$v."'");
					$rec['pid']=$rec['pid']?$rec['pid']:'-1';
					$rec['sms_type']=$sms_type;
					$rec['date_birth']=$birthday;
					$rec['create_id']=$update_id;
					$qinsert = "";

					$qinsert = $sqli[] = $base->db->getInsertSQL($rs,$rec);
					 	$ok = $base->dbQuery($qinsert);
                    // NEW send sms

                    $this->_new_sendsms($base,$v,$msg);

				 	 if(!$ok)
					{
						$base->db->rollBackTrans();
						die("Insert Failed...");
					}
					//Pengiriman sms
					if (strlen($rec['msg']) > 160)
					{
						$smslen = ceil(strlen($rec['msg'])/160);
						$f=0;
						$l=159;
						for($i=0; $i<$smslen; $i++)
						{
						  $message=substr($rec['msg'],$f,$l);
						  $qry[] = sprintf($base->kcfg["sms_url"],$nomer_hp,urlencode($message));
						  
						  $f+=159;
						}
					}
					else
					{
						$qry[] = sprintf($base->kcfg["sms_url"],$nomer_hp,urlencode($rec['msg']));
				 	}
				}
			}
			else
			{
				foreach($pilih as $k => $v)
				{
					if($sms_type==1) //Birthday
					{
						$birthday=$base->dbGetOne('SELECT date_birth FROm person WHERE pid='.$v.'');
						$sms_msg=$base->dbGetOne("SELECT ".$field." from sms_msg WHERE UPPER(keyword) = 'BIRTHDAY' order by smsid desc limit 1");
						//$msg = sprintf($base->kcfg['birthday_msg'],$base->dbGetOne('SELECT name_real FROM person WHERE pid='.$v.''));
						$msg = sprintf($sms_msg,$base->dbGetOne('SELECT name_real FROM person WHERE pid='.$v.''));
                      //  die('cek masuk type 1'.$msg);
						$refresh="<script language>window.location.replace('?mod=crm_home&".MYSID."');</script>";
					}
					
					elseif($sms_type==2)//Appointment reminder
					{
                    	$msg = $base->dbGetOne("SELECT ".$field." from sms_msg WHERE UPPER(keyword) = UPPER('Appointment') order by smsid desc limit 1")." ".$dok[$v]." ({$tgl_janji[$v]} {$jam_janji[$v]})";
                        $refresh="<script language>window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".MYSID."');</script>";
					}
					//--- tambahan untuk sms terima kasih
					elseif($sms_type==5) //Thanks
					{
						 $sms_msg=$base->dbGetOne("SELECT ".$field." from sms_msg WHERE UPPER(keyword) = 'THANKS' order by smsid desc limit 1");
						$msg = sprintf($sms_msg,$base->dbGetOne('SELECT name_real FROM person WHERE pid='.$v.''));
						$refresh="<script language>window.location.replace('?mod=crm&cmd=sms_thanks&".MYSID."');</script>";
					}
					//--- tambahan untuk sms blast
					elseif($sms_type==6) //blast
					{
						$msg = $msg_blast.'  <Pengirim: Management of '.$rs_name.'>';
						$refresh="<script language>window.location.replace('?mod=crm&cmd=sms_all_patient&".MYSID."');</script>";
					}
					//--- tambahan untuk sms Vaccine
					elseif($sms_type==7) //Vaccine
					{
						//$sms_msg=$base->dbGetOne("SELECT ".$field." from sms_msg WHERE UPPER(keyword) = 'Vacc' order by smsid desc limit 1");
						//$msg = sprintf($sms_msg,$base->dbGetOne('SELECT name_real FROM person WHERE pid='.$v.''));
						
						$msg=$base->dbGetOne("SELECT ".$field." from sms_msg WHERE UPPER(keyword) = 'VACC' order by smsid desc limit 1");
						$rec['keyword']	= $regpid  ;
						
						$refresh="<script language>window.location.replace('?mod=crm&cmd=sms_vacc&".MYSID."');</script>";
					}
					else
					{
						die("Wrong sms type parameter");
					}
					$nomer_hp = $this->_check_nohp($nohp[$v]);
					$sql = "SELECT * FROM send_sms WHERE 1=2";
					$rs = $base->dbquery($sql);
					$rec['ssid'] 		= $base->dbGetOne("select nextval('send_sms_ssid_seq')");
					$rec['nohp']		=$nomer_hp;
					$rec['msg']			=$msg;
					$rec['pid']			=$v;
					$rec['sms_type']	=$sms_type;
					$rec['date_birth']	=$birthday;
					$rec['create_id']	=$update_id;
					$qinsert = "";
					$qinsert = $sqli[] = $base->db->getInsertSQL($rs,$rec);
					$ok = $base->dbQuery($qinsert);
					if(!$ok)
					{
						$base->db->rollBackTrans();
						die("Insert Failed...");
					}
					//Pengiriman sms
					if (strlen($rec['msg']) > 160)
					{
						$smslen = ceil(strlen($rec['msg'])/160);
						$f=0;
						$l=159;
						for($i=0; $i<$smslen; $i++)
						{
							$message=substr($rec['msg'],$f,$l);
							$qry[] = sprintf($base->kcfg["sms_url"],$nomer_hp,urlencode($message));
							$f+=159;
						}
					}
					else
					{
						$qry[] = sprintf($base->kcfg["sms_url"],$nomer_hp,urlencode($rec['msg']));
					}
                    
                    // NEW send sms
                    $this->_new_sendsms($base,$nomer_hp,$msg);
				}
			}


if($base->db->debug==true){
    $base->db->rollBackTrans();
    die;
}

			  if($ok)
			  {
			     
                 
				$base->db->commitTrans();
				foreach($qry as $k => $v)
				{
				  //echo $v."<br>\r\n";
				  //exit;
				  /*
				  $f = fopen($v,"r");
				  if($f!=false && !feof($f)) fread($f, 1024);
				  if ($f) fclose($f);
				  */
				  $v = str_replace(array("\"","'","`"),array(" "," "," "),$v);
				  system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
				}
			  }
			  $base->kcfg['soft_error'] = false;
			    die("".$refresh."");
		}/*}}}*/  
		
	function sub_receive_sms_bak($base)/*{{{*/
	{
      //$base->db->debug = true;
      $rec = $this->P;
      $sms_type=$this->get_var('type');
      $nohp           = $this->get_var('msisdn');
      $sms            = $this->get_var('sms');
			$dest           = $this->get_var('dest');
      $ts      				= $this->get_var('ts');
      $smsc      			= $this->get_var('smsc');
			$qry = array();
      $output=$base->dbGetOne("select name_real from person where pid='".$sms."'");
      
			
			//Pengiriman sms
			$qry[] = sprintf($base->kcfg["sms_url"],$nohp,urlencode($output));
			
			foreach($qry as $k => $v)
			{
				$v = str_replace(array("\"","'","`"),array(" "," "," "),$v);
				system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
			}
			
			//$this->_httpPush($url);
			
    }/*}}}*/
		
		
		
	function sub_receive_sms_close($base)/*{{{*/
    {
      //$base->db->debug = true;
      $rec = $this->P;
      $msisdn         = $this->get_var('msisdn');
			$msisdn					=	urldecode(stripslashes($msisdn));
			$msisdn 				= str_replace("+","",$msisdn);
			$msisdn 				= str_replace(" ","",$msisdn);
      $sms            = $this->get_var('sms');
			$sms						=	urldecode(stripslashes($sms));
			$sms 						= strtolower($sms);
			$dest           = $this->get_var('dest');
      $ts      				= $this->get_var('ts');
			$ts							=	urldecode(stripslashes($ts));
      $smsc      			= $this->get_var('smsc');
			
			
			$pos=strpos($sms," ")+0;
			if ($pos == 0)
			{
				$keyword=$sms;
				$param="";
			}
			else
			{
				$keyword=$this->_cari_keyword($sms);
				$param=$this->_cari_param($sms);
			}
			
			$sql="SELECT sm.* FROM sms_module sm left join sms_auth sa ON sm.smid=sa.smid
						WHERE sm.keyword='$keyword' and sa.msisdn='$msisdn' LIMIT 1";
			$rs=$base->dbquery($sql);
			
			if ($rs->recordcount() > 0)
			{
				$url = $rs->fields[url];
			}
			else
			{
/*				$phone = substr($msisdn,6);
				$sql="SELECT * FROM person  WHERE mobile_nr1 like  '%$phone%' ";
				$rs=$base->dbquery($sql);
				if ($rs->recordcount() > 0)
				{
					 $keyword="patient";
					 $url = "?mod=keyword&cmd=patient";
				}
				else
				{
					$keyword="error";
					$url = "?mod=keyword&cmd=error";
				}*/
			}
			$sql = "INSERT INTO sms_inbox (tanggal, msisdn, keyword, sms) values (now(), '$msisdn', '$keyword', '$sms')";
			$base->dbquery($sql);
			
			$param=urlencode($param);
			$msisdn=urlencode($msisdn);
			$push=$base->kcfg["sms_receive_url"]."index.php".$url."&keyword=$keyword&component=$param&msisdn=$msisdn&type=4";
			$this->_httpPush($push);

			
    }/*}}}*/  
		
	function sub_send($base)/*{{{*/
    {
	 //$base->db->debug = true;
      $rec 						= $this->P;
      $sms_type				= $this->get_var('type');
			$keyword				= $this->get_var('keyword');
      $sms          	= $this->get_var('sms');
      $msisdn         = $this->get_var('msisdn');
      $sqli = array();
      $qry = array();
						

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
			
			$sql = "SELECT * FROM send_sms WHERE 1=2";
			$rs = $base->dbquery($sql);
			$rec['ssid'] = $base->dbGetOne("select nextval('send_sms_ssid_seq')");
			$rec['nohp']=$msisdn;
			$rec['msg']=$sms;
			$rec['sms_type']=$sms_type;
			$rec['keyword']=$keyword;
			$rec['pid']=-1;
			
			$qinsert = "";
			
			$qinsert = $sqli[] = $base->db->getInsertSQL($rs,$rec);
			$ok = $base->dbQuery($qinsert);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				die("Insert Failed...");
			}
			//Pengiriman sms
			$qry[] = sprintf($base->kcfg["sms_url"],$msisdn,urlencode($rec['msg']));
			
	    if($ok)
      {
        $base->db->commitTrans();
        foreach($qry as $k => $v)
        {
          $this->_httpPush($v);
        }
      }
      $base->kcfg['soft_error'] = false;
      
    }/*}}}*/ 
		
		
		
    
  /*
    Function Name   : _check_nohp
    Author          : rio@terakorp.com
    Create Date     : Tue Jun 24 13:42:54 WIT 2008
    Description     : Fungsi untuk validasi no hp, escape karakter alpha,spasi dan -
  */ 
  
	
  function sub_delivery_report($base)
  {
    $base->debug=true;
    $base->kcfg['soft_error'] = true;
    $a=$this->get_var('smsc');
    $b=$this->get_var('ts');
    $c=$this->get_var('status');
    $d=$this->get_var('src');
    $e=$this->get_var('dest');
    $sql="INSERT INTO status_sms VALUES ('{$a}','{$b}','{$c}','{$d}','{$e}')";
    //$sql="INSERT INTO statsus_sms VALUES ('aa','bb','cc','dd','ee','2','3')";
    $rs=$base->dbquery($sql);
    echo $sql;
  }


    function _new_sendsms($base,$notelp,$msg){


			$jumsms = ceil(strlen($msg)/160);

			$hitpecah = ceil(strlen($msg)/153);
			$pecah  = str_split($msg, 153);

			if($jumsms<>1)
			{

				for ($i=1; $i<=$jumsms; $i++)
				{

			 $msg = $pecah[$i-1];
			  $oksend     = $base->dbQuery('INSERT INTO outbox("DestinationNumber", "TextDecoded", "CreatorID")
			                VALUES (\''.$notelp.'\', \' '.$msg.'\', \'TERAKORP\')');

			   }
			}else{
			  $oksend     = $base->dbQuery('INSERT INTO outbox("DestinationNumber", "TextDecoded", "CreatorID")
			                VALUES (\''.$notelp.'\', \' '.$msg.'\', \'TERAKORP\')');
			}
    }


  function sub_selamat_ulang_tahun($base){
$base->db->debug =true;
  	$sql = "SELECT to_char(date_birth, 'DD Mon YYYY') as date,
				       name_real,
				       mobile_nr,
				       pid,
				       ph_nr,
				       (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid = person.pid AND
				        DATE_PART('year', z.tanggal) = DATE_PART('year', DATE ('2016-03-29'))
				         AND z.sms_type = '1') AS status,
				       (SELECT MAX(regpatient.reg_status) FROM regpatient WHERE regpatient.pid =
				        person.pid) as reg_status
				FROM person
				WHERE date_part('day', date_birth) = date_part('day', date ('".date('Y-m-d')."')) AND
				      date_part('month', date_birth) = date_part('month', date ('".date('Y-m-d')."')) 
				      AND COALESCE ((CASE WHEN mobile_nr ='-' THEN null  ELSE mobile_nr END),NULL) IS NOT NULL
				      AND pid > 0 AND vip = 't' 
				ORDER BY name_real";

	$rs 	= $base->dbQuery($sql);
    while (!$rs->EOF){

    	$notelp 	= $rs->fields['mobile_nr'];
	$msg		= "Selamat Ulang Tahun  ".$rs->fields['name_real']." semoga selalu sehat, sejahtera dan dalam lindungan Tuhan YME. \n Salam Manajemen RSU Kasih Bunda";
		$this->_new_sendsms($base,$notelp,$msg);

        $rs->moveNext();
    }


  }




}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>

