<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
loadClass('modules.webservice');
class send_mapping extends Modules
{

    function sub_send_mapping($base){
	$hashh = new webservice($base);
    }


	function _send_mapping($url, $hashsignature, $uid, $timestmp,$data){
		$session = curl_init($url);
		$arrheader =  array(
			'X-cons-id: '.$uid,
			'X-timestamp: '.$timestmp,
			'X-signature: '.$hashsignature,
			'Content-type: Application/x-www-form-urlencoded'
			);
            
 curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
 curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
 curl_setopt($session, CURLOPT_POST, 1);
 curl_setopt($session, CURLOPT_POSTFIELDS, $data);
		$response = curl_exec($session);
		return $response;
	}


	function sub_kirim_mapping($base,$noreg,$sep){

		return 'OK';
		//DI TRUE KEUN SOALNA KE WEB ASTERIX KAGAK ADA MAPPING
		//return true;

		//$base->db->debug =true;
		$hashh = new webservice($base);
		$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
		$timestmp   = time();
		$str        = $uid."&".$timestmp;
		$method     = $this->get_var('method');
		$cari       = $this->get_var('cari');
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$completeurl = $uri."SEP/map/trans";
    
		$data = array (
							'request'  => array(
															't_map_sep'  => array(
																								'noSep'        		 => $sep,
																								'noTrans'          	 => $noreg,
																								'ppkPelayanan'       => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
																							)
														)
						);
		$data = json_encode($data);

		$response = $this->_send_mapping($completeurl, $hashh->HashBPJS($base), $uid, $timestmp,$data);		
		$decode 	= json_decode($response, true);
		$xresponse  =  $decode['response'];
		$xresponse  = $decode['metadata']['message'];
		
		// print_r($response);
		
		if ($xresponse=='OK'){
			$sqlupdate 		= $base->dbGetOne("update verifikasi_bpjs set is_mapping='t' where sep='".$sep."'");
		}
		return $xresponse;
			
	}

	function _xml_to_array($myxml) 
	{		
		$myxml = str_replace('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',"",$myxml);
		$xml = new DOMDocument();
		$xml->loadXML($myxml);	
		$xmlArray = $this->_xml_to_array_process($xml);
    //    
        $method = $this->get_var('method');
    
    if($method=='rujukan/tglrujuk'){
        $xmlArray  = $xmlArray['result']['response']['list']['rujukLanjut'];
    }else{
        $xmlArray  = $xmlArray['result']['response'];
    }
		return $xmlArray;
	}
	
	function _xml_to_array_process($root) 
	{
		$result = array();
	
		if ($root->hasAttributes()) {
			$attrs = $root->attributes;
			foreach ($attrs as $attr) {
				$result[$attr->name] = trim($attr->value);
			}
		}
	
		if ($root->hasChildNodes()) {
			$children = $root->childNodes;
			if ($children->length == 1) {
				$child = $children->item(0);
				if ($child->nodeType == XML_TEXT_NODE) {
					$result['_value'] = trim($child->nodeValue);
					return count($result) == 1 ? $result['_value'] : $result;
				}
			}
			$groups = array();
			foreach ($children as $child) {
				if (!isset($result[$child->nodeName])) 
				{						
					if($child->nodeName!='#text')
					{
						//$use_node = str_replace("ns1:","",$child->nodeName);
						$use_node = trim($child->nodeName);
						$result[$use_node] = $this->_xml_to_array_process($child);
					}
				} else {			
					//$use_node = str_replace("ns1:","",$child->nodeName);	
					$use_node = trim($child->nodeName);				
					if (!isset($groups[$use_node])) {
							$result[$use_node] = array($result[$use_node]);
							$groups[$use_node] = 1;
					}				
					$result[$use_node][] = $this->_xml_to_array_process($child);
				}
			}
		}
	
		return $result;
	}
    
    
}
?>
