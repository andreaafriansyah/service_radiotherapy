<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
class webservice extends Modules
{

  var $mpi_server = "http://api.asterix.co.id/SepRest";

    function webservice(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("webservice: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    #else htmldie("patient: no submenu '$submenu' function");
    return $this;
    }/*}}}*/


	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && $submenu!='controller')
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}else{
		  die('funsi tidak di temukan');
		 //return $this->sub_panggil($base);		  
		}
	}/*}}}*/




        function sub_cobahash($base){
            
        		$uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $data = $uid;
        		$secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
                $secretKey = $secret;
                date_default_timezone_set('UTC');
                $tStamp = strval(time()-strtotime('1970-01-01 00:00:00'));
                $signature = hash_hmac('sha256', $data."&".$tStamp, $secretKey, true);
                $encodedSignature = base64_encode($signature);
                echo "X-cons-id: " .$data ."<br>";
                echo "X-timestamp:" .$tStamp ."<br>";
                echo "X-signature: " .$encodedSignature;
        }
        
    
    	function HashBPJS($base){
    		$uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    		$timestmp = time();
    		$str = $uid."&".$timestmp;
    		$secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
    		$hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    		return $hasher; //array($uid, $timestmp, $hasher);
    	}
    
    	function HashBPJS2($base){
    		$uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    		$timestmp = time();
    		$str = $uid."&".$timestmp;
    		$secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
    		$hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    		return $hasher; //array($uid, $timestmp, $hasher);
    	}
        
    	function _send_request($url, $hashsignature, $uid, $timestmp){
    		$session = curl_init($url);
    		$arrheader =  array(
    			'X-cons-id: '.$uid,
    			'X-timestamp: '.$timestmp,
    			'X-signature: '.$hashsignature,
    			'Accept: application/xml'
    			);
                
    		curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    		curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);		
    		$response = curl_exec($session);
    		return $response;
    
    	}

    
    function sub_data_bpjs($base){
    //    $base->db->debug =true;
        $cari       = $this->get_var('cari');
        $pid        = $this->get_var('pid');        
        $new        = $this->get_var('new');        
        $tipe		= $this->get_var('tipe');
    
        
        if($cari==''){
    			//die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
    			die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=$pid&tipe=$tipe&".MYSID."');</script>");
        }
        
        if($new=='t'){
                    $tpl        = $base->_get_tpl("cari_pasien_bpjs_baru.html");
        }else{
                    $tpl        = $base->_get_tpl("cari_pasien_bpjs_new.html");
                    $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
                    $rs_pasien  = $base->dbQuery($sqlpasien);
        }
    	$tpl->defineDynamicBlock('last_row');
    
        $SEP        = '';//$this->get_sep($base);
    	$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    	$timestmp   = time();
    	$str        = $uid."&".$timestmp;
        $method     = $this->get_var('method');
        $cari       = $this->get_var('cari');
    	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    	$completeurl = "$uri".$method."/".$cari;
        
    
        if($method=='rujukan/tglrujuk'){
        $completeurl = $uri."rujukan/tglrujuk/".$cari."/query?start=2&limit=10";
        }
    	$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);

        if(!$response){
            die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
        }

        // if($_SESSION['userdata']->pid==1) {
			// $this->myprint_r($response);
			// die();
		// }
    	$sml = new SimpleXMLElement($response);
        $mylist     =   $this->_xml_to_array($response);
    
        if($mylist=='Gagal insert peserta!'){
    			 die("<script>
                            alert('Kartu Tidak Aktif');
                            window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$pid."&tipe=".$this->get_var('tipe')."');
                     </script>");
        }
    
    
        if($method=='peserta/nik'){
    
                	$noKartu           = $mylist['list']['peserta']['noKartu']; 
                	$namaPeserta       = $mylist['list']['peserta']['nama'];
                	$nmJenisPeserta    = $mylist['list']['peserta']['jenisPeserta']['nmJenisPeserta'];
                	$nmKelas           = $mylist['list']['peserta']['kelasTanggungan']['nmKelas'];
                	$kdKelas           = $mylist['list']['peserta']['kelasTanggungan']['kdKelas'];
                	$nik               = $mylist['list']['peserta']['nik'];
                	$sex               = $mylist['list']['peserta']['sex'];
                	$tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$mylist['list']['peserta']['tglLahir'])));
                	$tglcetak          = date('d-m-Y',strtotime(str_replace('00:00:00','',$mylist['list']['peserta']['tglCetakKartu'])));
                	$kdProvider        = $mylist['list']['peserta']['provUmum']['kdProvider'];
                	$nmProvider        = $mylist['list']['peserta']['provUmum']['nmProvider'];
                    $tpl->Assign(array('VDIS'           => 'none'));          
            
        }else if($method=='rujukan'){
            
                	$noKartu           = $mylist['rujukLanjut']['peserta']['noKartu']; 
                	$namaPeserta       = $mylist['rujukLanjut']['peserta']['nama'];
                	$nmJenisPeserta    = $mylist['rujukLanjut']['peserta']['jenisPeserta']['nmJenisPeserta'];
                	$nmKelas           = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['nmKelas'];
                	$kdKelas           = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['kdKelas'];
                	$nik               = $mylist['rujukLanjut']['peserta']['nik'];
                	$sex               = $mylist['rujukLanjut']['peserta']['sex'];
                	$tglLahir          = $mylist['rujukLanjut']['peserta']['tglLahir'];
                	$kdProvider        = $mylist['rujukLanjut']['peserta']['provUmum']['kdProvider'];
                	$nmProvider        = $mylist['rujukLanjut']['peserta']['provUmum']['nmProvider'];
                	$nokunjungan       = $mylist['rujukLanjut']['noKunjungan'];
                    $tglrujuk          = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
                	$diagnosa          = $mylist['rujukLanjut']['diagnosa']['kdDiag'];
                	$catatan           = $mylist['rujukLanjut']['catatan'];
                    $readonlyruj       = "readonly=readonly";
                    $tpl->Assign(array('VDIS'           => 'none'));          
                    
        }else if($method=='rujukan/peserta'){
            
                	$noKartu           = $mylist['rujukLanjut']['peserta']['noKartu']; 
                	$namaPeserta       = $mylist['rujukLanjut']['peserta']['nama'];
                	$nmJenisPeserta    = $mylist['rujukLanjut']['peserta']['jenisPeserta']['nmJenisPeserta'];
                	$nmKelas           = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['nmKelas'];
                	$kdKelas           = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['kdKelas'];
                	$nik               = $mylist['rujukLanjut']['peserta']['nik'];
                	$sex               = $mylist['rujukLanjut']['peserta']['sex'];
                	$tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$mylist['rujukLanjut']['peserta']['tglLahir'])));
                	$kdProvider        = $mylist['rujukLanjut']['peserta']['provUmum']['kdProvider'];
                	$nmProvider        = $mylist['rujukLanjut']['peserta']['provUmum']['nmProvider'];
                	$nokunjungan       = $mylist['rujukLanjut']['noKunjungan'];
                    $tglrujuk          = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
                	$diagnosa          = $mylist['rujukLanjut']['diagnosa']['kdDiag'];
                	$catatan           = $mylist['rujukLanjut']['catatan'];
                    $readonlyruj       = "readonly=readonly";
                    $tpl->Assign(array('VDIS'           => 'none'));          
    
        }else if($method=='rujukan/tglrujuk'){
    
                	$tpl->defineDynamicBlock('row');
                    $no     = 1;
                    foreach ($mylist as $i => $data ){
                    	$tpl->assignDynamic('row',array(
                            'VNO'                  => $no++,
                            'VNOKUNJUNGAN'         => $mylist[$i]['noKunjungan'],
                            'VTGLKUNJUNGAN'        => $mylist[$i]['tglKunjungan'],
                            'VNAMAP'               => $mylist[$i]['peserta']['nama'],
                            'VNOKAR'               => $mylist[$i]['peserta']['noKartu'],
                            'KELUHAN'              => $mylist[$i]['keluhan'],
                            'DIAGNOSE'             => '( '.$mylist[$i]['diagnosa']['kdDiag']. ') '. $mylist[$i]['diagnosa']['nmDiag'],
                            'CAT'                  => $mylist[$i]['catatan'],
                            'TORUJUK'              => $mylist[$i]['provRujukan']['nmProvider'],            
                            'TOPOLI'               => $mylist[$i]['poliRujukan']['nmPoli'],
                            
                    	));
                		$tpl->parseConcatDynamic('row');
            
        }
            $tpl->Assign(array('VDIS'           => '',));          
       
        }else{
    
    
                if($mylist=="404 Not Found"){
                			 die("<script>
                                        alert('Data Tidak Ditemukan..!');
                                        window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$pid."&tipe=".$this->get_var('tipe')."');
                                 </script>");
                }
				
				if($mylist == 'Consumer tidak dikenal') {
					die("<script>
							alert('Respon BPJS : Consumer tidak dikenal');
							window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$pid."&tipe=".$this->get_var('tipe')."');
					 </script>");
				}
				
				if($mylist == 'Expired Service') {
					die("<script>
							alert('Respon BPJS : Expired Service');
							window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$pid."&tipe=".$this->get_var('tipe')."');
					 </script>");
				}
				
    		if($mylist!='Data Not Found' && $mylist!='Not Found'){
    
                	$noKartu        = $mylist['peserta']['noKartu']; 
                	$namaPeserta    = $mylist['peserta']['nama'];
                	$nmJenisPeserta = $mylist['peserta']['jenisPeserta']['nmJenisPeserta'];
                	$nmKelas        = $mylist['peserta']['kelasTanggungan']['nmKelas'];
                	$kdKelas        = $mylist['peserta']['kelasTanggungan']['kdKelas'];
                	$nik            = $mylist['peserta']['nik'];
                	$sex            = $mylist['peserta']['sex'];
                	$tglcetak       = $mylist['peserta']['tglCetakKartu'];
                	$tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$mylist['peserta']['tglLahir'])));
                	$kdProvider     = $mylist['peserta']['provUmum']['kdProvider'];
                	$nmProvider     = $mylist['peserta']['provUmum']['nmProvider'];
    
                          
    		}  else{
    			 die("<script>
                            alert('Data Tidak Ditemukan..!');
                            window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$pid."&tipe=".$this->get_var('tipe')."');
                     </script>");
    		} 
    		$tpl->Assign(array('VDIS'           => 'none')); 
        }
    
    	//$codestatus = $sml->metadata->code;
    
    
    	$varsml =  print_r($sml,true);
        if($noKartu!=''){
            $display        = '';
            $display2       = '';
            $vdisman        = 'none';
        }else{
            $display        = 'none';
            $display2       = 'none';
            $vdisman        = '';
        }
        
        if($rs_pasien->fields['nat_id_nr'] == $nik ){
            $onclick    = "";
        }else if($nik==''){
            $onclick    = "";
        }else{
            $onclick    = "alert('Nomor KTP Tidak Sesuai');return false;";
        }
    
            if($this->get_var('tipe')=='1'){
                $didranap           = 'RAWAT INAP';
            }
    
    		$sql_cb = "SELECT name_formal,bpjs_dept_code from department WHERE bpjs_dept_code <> '' AND is_del <> 't' order by name_formal asc";
    		$rs_cb = $base->dbquery($sql_cb);
    		$cmb = $rs_cb->getmenu2('poly',$didranap,true,false,0,'class="textbox" id="poly"');				
    
            if($this->get_var('tipe')==1){
                $dranap             = '';
                $drajal             = 'disabled="disabled"';
            }else if ($this->get_var('tipe')==10){
				$dranap             = '';
				$drajal             = '';
			}else{
				$dranap             = 'disabled="disabled"';
				$drajal             = '';
            }

            $res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
            $cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'),
                                            true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
            $tpl->Assign(array(
            'VPERUJUK' =>$cbo_firm ));
    
            if($uri=='http://api.asterix.co.id/'){
                $uri = "api.asterix.co.id";
            }
            $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));
            $fp      = @fsockopen($host,$i,$errno,$errstr,10);
            if($fp)
            {
                $status_server  =  "BPJS SERVER Connected To " . $host . "\n";
                $colorr         = "#093";
                fclose($fp);
            }
            else
            {
                $status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
                $colorr         = "#F60";
            }


            flush();
            $tpl->Assign(array(
              'VSTATUSSERVER'     => $status_server,
              'COLORR'            => $colorr,
              'VPASIEN'           => $rs_pasien->fields['name_real'],
              'VKTP'              => $rs_pasien->fields['nat_id_nr'],
              'CARI'              => $cari,
              'PID'               => $this->get_var('pid'),
              'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
              'NAMAPESERTA'       => $namaPeserta,
              'NOKARTU'           => $noKartu,
              'NMJNSPESERTA'      => $nmJenisPeserta,
              'NMKELAS'           => $nmKelas,
              'KDKELAS'           => $kdKelas,
              'KDPROV'            => $kdProvider,
              'NMPROV'            => $nmProvider,
              'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
              'VALAMATPROV'       => '',
              'ALMPROVIDER'       => '',
              'VTGLLAHIR'         => $tglLahir,
              'NIK'               => $nik,
              'SEX'               => $sex,
              'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
              'TLAHIR'            => $tglLahir,
              'DISPLAY'           => $display,
              'DISPLAY2'          => $display2,
              'ONCLICK'           => $onclick,
              'VPOLY'             => $cmb,
              'VPENJAMIN'         => $cbo_firm,
              'VDISMAN'           => $vdisman,
              'TIPE'              => $this->get_var('tipe'),
              'DRANAP'            => $dranap,
              'DRAJAL'            => $drajal,
              'NORUJUK'           => $nokunjungan,
              'TGLRUJUK'          => $tglrujuk,
              'VDIAG'             => $diagnosa,
              'CATATAN'           => $catatan,
              'VREADRUJ'          => $readonlyruj,
              'IFIMBPJS'  => $base->dbGetOne("select data FROM configs_rs WHERE confname='ifirm_bpjs'"),
    			'SID'           => MYSID,
              'VTGLSEP'           =>date('Y-m-d'),
              'VDIS'                => '',
              ));
    
			if ($uri != 'http://api.asterix.co.id/SepWebRest/') {
				$timestmp   = time();
				$completeurl_last = "$uri"."sep/peserta/".$noKartu."/";
				$response_last = $this->_send_request($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
				$sml_last = new SimpleXMLElement($response_last);
				$mylist_last     =   $this->_xml_to_array_list_sep($response_last);  
					$no     = 1;


				if( !empty($mylist_last) && is_array($mylist_last) && count($mylist_last > 0 ) ) {
						foreach ($mylist_last as $i => $data ){
								if(strval(intval($i)) == strval($i)){
										$tgl_pulang     = $mylist_last[$i]['tglPulang'];
										$tgl_pulang     = date('Y',strtotime($tgl_pulang));
										$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$mylist_last[$i]['tglPulang']);
										
										$tpl->assignDynamic('last_row',array(
											'VNO'                  => $no++,
											'VJNSPELAYANAN'        => $mylist_last[$i]['jnsPelayanan'],
											'VSEP'                 => $mylist_last[$i]['noSep'],
											'KDPOLY'               => isset($mylist_last[$i]['poliTujuan']['kdPoli'])?($mylist_last[$i]['jnsPelayanan']=='Rawat Inap')?'RI':$mylist_last[$i]['poliTujuan']['kdPoli']:'',
											'NMPOLY'               => isset($mylist_last[$i]['poliTujuan']['nmPoli'])?($mylist_last[$i]['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$mylist_last[$i]['poliTujuan']['nmPoli']:'',
											'TGLPLG'               => $tgl_pulang,
											'TGLSEP'               => str_replace('00:00:00','',$mylist_last[$i]['tglSep']),            
										));
										$tpl->parseConcatDynamic('last_row');
										continue;
								
								}else{
										$tpl->assignDynamic('last_row',array(
											'VNO'                  => $no++,
											'VJNSPELAYANAN'        => $mylist_last['jnsPelayanan'],
											'VSEP'                 => $mylist_last['noSep'],
											'KDPOLY'               => ($mylist_last['jnsPelayanan']=='Rawat Inap')?'RI':$mylist_last['poliTujuan']['kdPoli'],
											'NMPOLY'               => ($mylist_last['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$mylist_last['poliTujuan']['nmPoli'],
											'TGLPLG'               => $tgl_pulang,
											'TGLSEP'               => str_replace('00:00:00','',$mylist_last['tglSep']),            
										));
										$tpl->parseConcatDynamic('last_row');
										break;
								}
						}
				 }else{
						$tpl->Assign('last_row','<tr><td align=center colspan=6>'.$base->getLang('Tidak Ada Data').'</td></tr>');
				 }
			 
			} else {                
                $tpl->Assign('last_row','<tr><td align=center colspan=6>'.$base->getLang('Tidak Ada Data (Hanya Ada Di Webservice Lokal) ').'</td></tr>');
			}
            $this->tpl =& $tpl;
            }
                      
        
            function sub_cari_pasien($base){
                $tpl        = $base->_get_tpl("cari_pasien_bpjs_new.html");
                $cari       = $this->get_var('cari');
                $pid        = $this->get_var('pid');        
                $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
                $rs_pasien  = $base->dbQuery($sqlpasien);
                $did        = $this->get_var('did');//add cv 
        
        
        
        
        		$res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
                $cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'),
                                                true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
        
                $tpl->Assign(array(
                  'VPERUJUK' =>$cbo_firm ));
        
        
        
                if($this->get_var('tipe')==1){
                    $dranap             = '';
                    $drajal             = 'none';
                }else{
                    $dranap             = 'none';
                    $drajal             = '';
                }
                
                if($did){
                    $poli = $base->dbgetone("SELECT dept_code FROM department WHERE did = ".$did);
                }
        
        		$sql_cb = "select name_formal,dept_code from department order by name_formal asc";
        		$rs_cb = $base->dbquery($sql_cb);
        		
        		$cmb = $rs_cb->getmenu2('poly',$poli,true,false,0,'class="textbox" id="poly"');			
            	$uri     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                if($uri=='http://api.asterix.co.id/'){
                    $uri = "api.asterix.co.id";
                }
                $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));
                $fp      = @fsockopen($host,$i,$errno,$errstr,10);
                if($fp)
                {
                    $status_server  =  "BPJS SERVER Connected To " . $host . "\n";
                    $colorr         = "#093";
                    fclose($fp);
                }
                else
                {
                    $status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
                    $colorr         = "#F60";
                }
                flush();
        
                $tpl->Assign(array(
                  'COLORR'            => $colorr,
                  'VSTATUSSERVER'     => $status_server,
                  'CARI'              => $cari,
                  'PID'               => $this->get_var('pid'),
                  'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
                  'VPASIEN'           => $rs_pasien->fields['name_real'],
                  'VKTP'              => $rs_pasien->fields['nat_id_nr'],
                  'KDPROV'            => $kdProvider,
                  'NMPROV'            => $nmProvider, 
                  'VTGLLAHIR'         => $tglLahir,
                  'NAMAPESERTA'       => '-',
                  'NOKARTU'           => '-',
                  'NMJNSPESERTA'      => '-',
                  'NMKELAS'           => '-',
                  'KDKELAS'           => '-',
                  'NIK'               => '',
                  'SEX'               => '-',
                  'SEX2'               => '-',
                  'TLAHIR'            => '-',
                  'SEP'               => '-',
                  'DISPLAY'           => 'none',
                  'DISPLAY2'          => 'none',
                  'VDISMAN'           => 'none',
                  'VTGLSEP'           => $this->get_var('tgl_sep',date('Y-m-d')),
                  'TIPE'              => $this->get_var('tipe'),
                  'DRANAP'            => $dranap,
                  'DRAJAL'            => $drajal,
                  'NORUJUK'           => $nokunjungan,
                  'TGLRUJUK'          => $tglrujuk,
                  'VDIAG'             => $diagnosa,
                  'CATATAN'           => $catatan,
                  'VREADRUJ'          => $readonlyruj,
                  'VPOLY'             => $cmb,
                  'VDIS'              => 'none',
        		  'SID'				  => MYSID
                  ));
        
                $this->tpl =& $tpl;
            }
        
        
         function _xrequestSEP($url, $hashsignature, $uid, $timestmp, $data){
         // Genarate SEP
         $session = curl_init($url);
         $arrheader =   array(
         'X-cons-id: '.$uid,
         'X-timestamp: '.$timestmp,
         'X-signature: '.$hashsignature,
         'Accept: application/xml',
         'Content-Type: text/xml',
         'Content-length: '.strlen($data)
         );
         
         curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
         curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
         curl_setopt($session, CURLOPT_POST, 1);
         curl_setopt($session, CURLOPT_POSTFIELDS, $data);
        
            $response = curl_exec($session);
            return $response;
         }
 
     function sub_get_sep($base){
        
		$uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
		$timestmp = time();
		$str = $uid."&".$timestmp;
		$secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
		$hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        
        if($this->get_var('jp')==1){
            if($this->get_var('nmkelas') == '1'){
                
                $kelasnya   = 1;
            }else if($this->get_var('nmkelas') == '2'){
                $kelasnya   = 2;
            }else{
                $kelasnya   = 3;
            }
            
        }else{
        	 $kelasnya		= 3;
        }


         $data = "<request>
                    <data>
                        <t_sep>
                            <noKartu>".$this->get_var('nokartu')."</noKartu >
                            <tglSep>".date('Y-m-d')." 00:00:00</tglSep>
                            <tglRujukan>".$this->get_var('tgl_rujukan')." 00:00:00</tglRujukan>
                            <noRujukan>".$this->get_var('no_rujukan')."</noRujukan>
                            <ppkRujukan>".$this->get_var('perujuk_rs')."</ppkRujukan>
                            <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            <jnsPelayanan>".$this->get_var('jp')."</jnsPelayanan>
                            <catatan>".$this->get_var('catatan')."</catatan>
                            <diagAwal>".$this->get_var('diagnosa')."</diagAwal>
                            <poliTujuan>".$this->get_var('poly')."</poliTujuan>
                            <klsRawat>".$kelasnya."</klsRawat>
                            <user>".$this->get_var('namapeserta')."</user>
                            <noMr>".$this->get_var('pid')."</noMr>
                        </t_sep>
                    </data>
                </request>";
        
         $data = "<request>
                    <data>
                        <t_sep>
                            <noKartu>".$this->get_var('nokartu')."</noKartu>
                            <tglSep>".$this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00</tglSep>
                            <tglRujukan>".$this->get_var('tgl_rujukan')." 00:00:00</tglRujukan>
                            <noRujukan>".$this->get_var('no_rujukan')."</noRujukan>
                            <ppkRujukan>".$this->get_var('perujuk_rs')."</ppkRujukan>
                            <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            <jnsPelayanan>".$this->get_var('jp')."</jnsPelayanan>
                            <catatan> bridging :: ".$this->get_var('catatan')."</catatan>
                            <diagAwal>".$this->get_var('diagnosa')."</diagAwal>
                            <poliTujuan>".$this->get_var('poly')."</poliTujuan>
                            <klsRawat>".$kelasnya."</klsRawat>
                            <user>".$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid)."</user>
                            <noMr>".$this->get_medical_record_id($this->get_var('pid'))."</noMr>
                        </t_sep>
                    </data>
                </request>";

                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
                $response    = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
            
            
                if($response==''){
                    die($response);
                }
            
            	$sml         = new SimpleXMLElement($response);
            
            	$sep         = $sml->response;
            	$codestatus  = $sml->metadata->code;

            	if($codestatus!=200){
            		die('gagal!! '.$sep);
            	}else{
            		die($sep);
            	}
        }

    
         function sub_get_sep_manual($base){
          $tanpa_verifikasi     = $this->get_var('tanpa_verifikasi');  
          $koders       = $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
          $bulan        = date('m');
          $tahun        = date('y');
          $sequence     = sprintf('%06s',$base->dbGetOne("select nextval('manual_sep')"));
          
          
          if($tanpa_verifikasi=='ya'){
          $sep          = $koders.$bulan.$tahun.'8'.$sequence;    
          }else{
          $sep          = $koders.$bulan.$tahun.'5'.$sequence;    
          }
    
          die($sep);
        }


            function sub_cari_perujuk_rs($base){
                $tpl        = $base->_get_tpl("cari_perujuk_bpjs.html");
                $tpl->defineDynamicBlock('row');
                $cari       = $this->get_var('cari');
                
                if($cari !=''){
                    $addsql     = " WHERE upper(nama_ppk) LIKE UPPER('%".$cari."%') or  upper(kode_ppk) LIKE UPPER('%".$cari."%')";
                }
                
                $sql        = "SELECT * FROM ppk_perujuk $addsql";
        
        				
            	foreach($this->P as $k => $v)
            	{
            		$add_link .= "&".$k."=".$v;
            	}	
            			
            	foreach($this->Q as $k => $v)
            	{
            		if($k!='row' && $k!='mod' && $k!='cmd')
            		$add_link .= "&".$k."=".$v;
            	}	
            			
            	$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
            	global $QUERY_STRING;
            	$QUERY_STRING = $link; 
            	$p = new TeraNavbar($base);
            	$p->show_page_num=false;
            	$rs = $p->Execute($sql,'25','25');
            	$l = "";
            	$links = $p->getlinks("all", "on");
            	for ($y = 0; $y < count($links); $y++)
            	{
            		 $l .= $links[$y] . "&nbsp;&nbsp;";
            	}
            	$tpl->assign('PREVNEXT',$l);
            
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  ));
        
        
            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }
        	while (!$rs->EOF)
            {
                if($rs->fields['alamat_ppk']!=''){
                    $alamat     = '<span style="font-size:.9em; margin-top:0; color:gray"> | '.$rs->fields['alamat_ppk'].'</span>';
                }else{
                    $alamat     = '';
                }
                 
              $tpl->assignDynamic('row', array(
                        'VKODE'             => str_replace('.','',$rs->fields['kode_ppk']),
                        'VNAMA'             => $rs->fields['nama_ppk'],
                        'VALAMAT'             => $alamat,
                        'KDKC'             => $rs->fields['kdkc'],
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }
        
        
                $this->tpl =& $tpl;
            }
        
        
            function sub_cari_diagnosa($base){
		//$base->db->debug=true;
                $tpl        = $base->_get_tpl("cari_diagnosa.html");
                $tpl->defineDynamicBlock('row');
                $cari       = $this->get_var('cari');
                
                if($cari !=''){
                    $addsql     = " AND upper(replace(kode,'.','')) LIKE UPPER('%".$cari."%') or  upper(nama) LIKE UPPER('%".$cari."%')";
                }
                
                $sql        = "SELECT * FROM ICD10 WHERE 1=1 AND  coalesce(header,FALSE) IS NOT TRUE  $addsql";
        
        				
            	foreach($this->P as $k => $v)
            	{
            		$add_link .= "&".$k."=".$v;
            	}	
            			
            	foreach($this->Q as $k => $v)
            	{
            		if($k!='row' && $k!='mod' && $k!='cmd')
            		$add_link .= "&".$k."=".$v;
            	}	
            			
            	$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
            	global $QUERY_STRING;
            	$QUERY_STRING = $link; 
            	$p = new TeraNavbar($base);
            	$p->show_page_num=false;
            	$rs = $p->Execute($sql,'25','25');
            	$l = "";
            	$links = $p->getlinks("all", "on");
            	for ($y = 0; $y < count($links); $y++)
            	{
            		 $l .= $links[$y] . "&nbsp;&nbsp;";
            	}
            	$tpl->assign('PREVNEXT',$l);
            
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  ));
        
        
            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }
        	while (!$rs->EOF)
            {
                 
              $tpl->assignDynamic('row', array(
                        'VKODE'             => str_replace('.','',$rs->fields['kode']),
                        'VNAMA'             => $rs->fields['nama'],
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }
        
        	if ($base->db->debug) {
		   die('debug');
		}
                $this->tpl =& $tpl;
            }
        
        
            function sub_cari_pasien_baru($base){
                $tpl        = $base->_get_tpl("cari_pasien_bpjs_baru.html");
                $cari       = $this->get_var('cari');
                $pid        = $this->get_var('pid');        
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  'NAMAPESERTA'       => '-',
                  'NOKARTU'           => '-',
                  'NMJNSPESERTA'      => '-',
                  'NMKELAS'           => '-',
                  'KDKELAS'           => '-',
                  'NIK'               => '-',
                  'SEX'               => '-',
                  'TLAHIR'            => '-',
                  'SEP'               => '-',
                  'DISPLAY'           => 'none',
                  'DISPLAY2'          => 'none',
                  ));
        
                $this->tpl =& $tpl;
        }
        
        function sub_data_bpjs_baru($base){
            
            $tpl        = $base->_get_tpl("cari_pasien_bpjs.html");
            $cari       = $this->get_var('cari');
            $pid        = $this->get_var('pid');        
            $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
            $rs_pasien  = $base->dbQuery($sqlpasien);
            $SEP        = ''.//$this->get_sep($base);
        	$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        	$timestmp   = time();
        	$str        = $uid."&".$timestmp;
            $method     = $this->get_var('method');
            $cari       = $this->get_var('cari');
            
            
        	$uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        	$completeurl = "$uri".$method."/".$cari;
            
        	$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
            if(!$response){
                die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
            }
            
        	$sml = new SimpleXMLElement($response);
            
            
            if($method=='peserta/nik'){
                    	$noKartu = $sml->response->list->peserta->noKartu;
                    	$namaPeserta = $sml->response->list->peserta->nama;
                    	$nmJenisPeserta = $sml->response->list->peserta->jenisPeserta->nmJenisPeserta;
                    	$nmKelas = $sml->response->list->peserta->kelasTanggungan->nmKelas;
                    	$kdKelas = $sml->response->list->peserta->kdKelas;
                    	$nik     = $sml->response->list->peserta->nik;
                    	$sex     = $sml->response->list->peserta->sex;
                    	$tglLahir = $sml->response->list->peserta->tglLahir;
                    	$kdProvider = $sml->response->list->peserta->provUmum->kdProvider;
                    	$nmProvider = $sml->response->list->peserta->provUmum->nmProvider;
            }else{
                    	$noKartu = $sml->response->peserta->noKartu;
                    	$namaPeserta = $sml->response->peserta->nama;
                    	$nmJenisPeserta = $sml->response->peserta->jenisPeserta->nmJenisPeserta;
                    	$nmKelas  = $sml->response->peserta->kelasTanggungan->nmKelas;
                    	$kdKelas  = $sml->response->peserta->kdKelas;
                    	$nik      = $sml->response->peserta->nik;
                    	$sex      = $sml->response->peserta->sex;
                    	$tglLahir = $sml->response->peserta->tglLahir;
                    	$kdProvider = $sml->response->peserta->provUmum->kdProvider;
                    	$nmProvider = $sml->response->peserta->provUmum->nmProvider;
            }
        	$codestatus = $sml->metadata->code;
        
        
        	$varsml =  print_r($sml,true);
        
        //echo '<pre>';
        //print_r($varsml);
        //echo '</pre>';
        
            if($noKartu!=''){
                $display        = '';
                $display2       = '';
            }else{
                $display        = 'none';
                $display2       = 'none';
            }
            
            if($rs_pasien->fields['nat_id_nr'] == $nik ){
                $onclick    = "";
            }else if($nik==''){
                $onclick    = "";
            }else{
                $onclick    = "alert('Nomor KTP Tidak Sesuai');return false;";
            }
        
        
        
        		$sql_cb = "select name_formal,bpjs_dept_code from department order by name_formal asc";
        		$rs_cb = $base->dbquery($sql_cb);
        		
        		$cmb = $rs_cb->getmenu2('poly','',true,false,0,'class="textbox" id="poly"');				
        
                $tpl->Assign(array(
                  'VPASIEN'           => $rs_pasien->fields['name_real'],
                  'VKTP'              => $rs_pasien->fields['nat_id_nr'],
                  'CARI'              => $cari,
                  'PID'               => $this->get_var('pid'),
                  'NAMAPESERTA'       => $namaPeserta,
                  'NOKARTU'           => $noKartu,
                  'NMJNSPESERTA'      => $nmJenisPeserta,
                  'NMKELAS'           => $nmKelas,
                  'KDKELAS'           => $kdKelas,
                  'KDPROV'            => $kdProvider,
                  'NMPROV'            => $nmProvider, 
                  'VTGLLAHIR'         => $tglLahir,
                  'NIK'               => $nik,
                  'SEX'               => $sex,
                  'TLAHIR'            => $tglLahir,
                  'DISPLAY'           => $display,
                  'DISPLAY2'          => $display2,
                  'ONCLICK'           => $onclick,
                  'VPOLY'             => $cmb,
                  'VPENJAMIN'         => $cbo_firm
                  ));
        
        
                $this->tpl =& $tpl;
        }

        function sub_update_ktp($base){
            $tpl        = $base->_get_tpl("update_ktp.html");
            $pid        = $this->get_var('pid');
            $tpl->Assign(array(
              'PID'               => $pid,
              'VNAMAPASIEN'       => $base->dbgetOne("SELECT name_real FROM person WHERE pid=".$pid),
              'VKTP'              => $base->dbgetOne("SELECT nat_id_nr FROM person WHERE pid=".$pid),
              ));
            $this->tpl =& $tpl;
        }
        
        function sub_update_ktp_act($base){
            $pid        = $this->get_var('pid');
            $ktp        = $this->get_var('ktp');
            
            $sql        = "UPDATE person SET nat_id_nr='".$ktp."' WHERE pid=".$pid;
            $ok         = $base->dbquery($sql);
            
            if($ok){
    				die("<script>
                    window.opener.document.getElementById('vktp').value='".$ktp."';
                    window.opener.document.getElementById('ktpnya').innerHTML='".$ktp."';
                    window.close();</script>");
                
            }
        }
    

        	function _xml_to_array_list_sep($myxml) 
        	{		
        		$myxml = str_replace('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',"",$myxml);
        		$xml = new DOMDocument();
        		$xml->loadXML($myxml);	
        		$xmlArray = $this->_xml_to_array_process($xml);
                $xmlArray  = $xmlArray['result']['response']['list']['sep'];
        
        		return $xmlArray;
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
            
            
      function sub_ttonline($base){
                    
    	header("Content-type: application/xml");
    
            $sql        = "SELECT a.kode_tt_online,a.hcid, 
            				a.class_name,
            				(SELECT COUNT(b.hrid) 
            					FROM hotel_room b 
            					WHERE b.hcid=a.hcid 
            					AND b.is_temporary_closed='f' 
            					AND b.is_del='f'
            				) AS jml_room,
            				(SELECT COUNT(c.hbid) 
            					FROM hotel_bed c,hotel_room d 
            					WHERE c.hrid=d.hrid 
            					AND d.hcid=a.hcid 
            					AND c.is_del='f'
            				) AS jml_bed,
            				a.description,
            				(b.dcccode || '  ' || b.dccname) as dccname ,
            				COALESCE((SELECT c.tarif FROM hotel_tarif c WHERE a.hcid=c.hcid and c.fgid=1  LIMIT 1),0) as tarif
            			FROM hotel_class a 
            			LEFT JOIN dept_cost_center b ON a.dccid=b.dccid
            			--WHERE a.is_temp_closed='f' 
            			WHERE a.hcid <> 79 AND a.kode_tt_online NOTNULL
            			ORDER BY a.hcid";
            $rs         = $base->dbQuery($sql);
    
        
            $data   = "";
        	while (!$rs->EOF)
            {
        
        
        $terpakai   = $base->dbGetOne("SELECT COUNT(regpid)
                                         FROM regpatient
                                         WHERE current_bed_nr IN (select hbid from vhotel_allbed where hcid = ".$rs->fields['hcid'].")
                                         AND is_discharged='f'");
         
        		$data .= '<data>
                            <kelas>'.$rs->fields['kode_tt_online'].'</kelas>
                            <typepasien>0000</typepasien>
                            <total>'.$rs->fields['jml_bed'].'</total>
                            <terpakai>'.$terpakai.'</terpakai>
                            <update>'.date('Y-m-d H:i:s').'</update>
        				  </data>';
              $rs->moveNext();
            }
        
        
        	$content = '<TempatTidurOnline xmlns="'.$kcfg['url'].'?mod=ttonline">
        						'.$data.'
        				</TempatTidurOnline>';		
            die($content);
            }


     function _send_update_sep($url, $hashsignature, $uid, $timestmp, $data){


         $session = curl_init($url);
         $arrheader =   array(
         'Content-Type:  application/xml',
         'X-cons-id: '.$uid,
         'X-timestamp: '.$timestmp,
         'X-signature: '.$hashsignature,
         //'Content-length: '.strlen($data)
         );

 
	    curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
 
        $response = curl_exec($session);
        if(!$response) {
            return false;
        }

      return $response;
     }
 
    
          function sub_update_sep($base,$sep){
            
        	$timestmp   = time();
        	$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        
        	$str        = $uid."&".$timestmp;
        	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        
        	$completeurl = "$uri/sep/updtglplg/";
        
        
        
         $data = "<request>
                        <data>
                            <t_sep>
                                <noSep>".$sep."</noSep>
                                <tglPlg>".date('Y-m-d')." 00:00:00</tglPlg>
                                <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            </t_sep>
                        </data>
                    </request>"; 
        
               $response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
               $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        
        //	$sml         = new SimpleXMLElement($response);
        
        
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
           echo '<pre>';
           print_r($data);
           print_r($response);
           echo '</pre>';
        return $xresponse;
          //      die('dikdik '.$completeurl);
          }  
  

          function sub_manual_update_sep($base){
            
        	$timestmp   = time();
        	$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        
        	$str        = $uid."&".$timestmp;
        	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        
        	$completeurl = "$uri/sep/updtglplg/";
        	$sep = $this->get_var('sep');
        	$tglplg = $this->get_var('tglplg');
        
        
         $data = "<request>
                        <data>
                            <t_sep>
                                <noSep>".$sep."</noSep>
                                <tglPlg>".$tglplg." 00:00:00</tglPlg>
                                <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            </t_sep>
                        </data>
                    </request>"; 
        
               $response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
               $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        
        //	$sml         = new SimpleXMLElement($response);
        
        
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        	   echo '<pre>';
        	   print_r($data);
        	   print_r($response);
        	   echo '</pre>';
        
        return $xresponse;
          //      die('dikdik '.$completeurl);
          }  

          function sub_hapus_sep($base,$sep){
         
           
        	$timestmp   = time();
        	$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        
        	$str        = $uid."&".$timestmp;
        	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        
        	$completeurl = "$uri/sep/";
             $data = "<request>
                            <data>
                                <t_sep>
                                    <noSep>".$sep."</noSep>
                                    <tglPlg>".date('Y-m-d')." 00:00:00</tglPlg>
                                    <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                                </t_sep>
                            </data>
                        </request>"; 
        
                $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
                $decode = json_decode($response, true);
                $xresponse  =  $decode['response'];
                return $xresponse;
        
                echo '<pre>';
                print_r($response);
                print_r($response2);
                echo '</pre>';
          }  


         function _send_hapus_sep($url, $hashsignature, $uid, $timestmp, $data){
    
             $session = curl_init($url);
             $arrheader =   array(
             'Content-Type:  application/xml',
             'X-cons-id: '.$uid,
             'X-timestamp: '.$timestmp,
             'X-signature: '.$hashsignature,
             //'Content-length: '.strlen($data)
             );
    
     
            curl_setopt($session, CURLOPT_VERBOSE, 0);
            curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
            curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
            curl_setopt($session , CURLOPT_CUSTOMREQUEST, "DELETE");
            curl_setopt($session , CURLOPT_POSTFIELDS,$data);
            
            $response = curl_exec($session);
            if(!$response) {
                return false;
            }
    
             return $response;
         }
    
      function sub_manual_hapus_sep_($base){
        
    	$timestmp   = time();
    	$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    
    	$str        = $uid."&".$timestmp;
    	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
    	$completeurl = "$uri/sep/";
        $sep         = $this->get_var('sep');
     $data = "<request>
                    <data>
                        <t_sep>
                            <noSep>".$sep."</noSep>
                            <tglPlg>".date('Y-m-d')." 00:00:00</tglPlg>
                            <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                        </t_sep>
                    </data>
                </request>"; 
    
           $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
    
    
        echo '<pre>';
        print_r($response);
        print_r($response2);
        echo '</pre>';
      }  
    
    	function sub_ceksep($base){    
    		$sepnya        = $this->get_var('sepnya');
    		$timestmp   = time();
    		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    		$str        = $uid."&".$timestmp;
    		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
    		$completeurl = "$uri/sepcbg/sep/".$sepnya;
    		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    
    		$sml = new SimpleXMLElement($response);
    		$mylist     =   $this->_xml_to_array($response);
    
    		$decode = json_decode($response, true);
    		$xresponse  =  $decode['response'];
    		
    		if ($mylist['pesertasep'] !='') {
    			echo("<center>
    					<table style='margin-top:25px;'>
    						<tr><td colspan='2'><b>DATA SEP DI BPJS<b></td></tr>
    						<tr><td width='100px'>SEP</td><td>: $sepnya</td>");
    			foreach ($mylist['pesertasep'] as $k => $v) {
    				echo("<tr><td width='100px'>$k</td><td>: $v</td>");
    			}
    			echo("	</table>
    				 </center>");
    		} else {
    			print_r('Data Not Found.');
    		}
    		// echo '<pre>';
    		// print_r($mylist['pesertasep']);
    		// echo '</pre>';
    	} 
    	
    	function sub_frm_update_tglplg($base) {
    
    		$pid = $this->get_var('pid');
    		$act = $this->get_var('act');
    	
    		$tpl = $base->_get_tpl("frm_update_tglplg.html");
    		
    		$tpl->assign(array(
    			'VNAMAPASIEN'	=> $base->dbGetOne("SELECT name_real FROM person WHERE pid=$pid"),
    			'VRM'	=> $this->get_medical_record_id($pid),
    			'PID'	=> $pid,
    		));
    		
    		if ($act=='2') {
    			$sep = $this->get_var('sep');
    			$tglplg = $this->get_var('tglplg');
    			$update = $this->_manual_update_tglplg($base,$sep,$tglplg);
    			echo($update);
    		}
    		
    		$this->tpl = $tpl;
    	}
    	
    	function _manual_update_tglplg($base,$sep,$tglplg){
    		$timestmp   = time();
    		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    
    		$str        = $uid."&".$timestmp;
    		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
    		$completeurl = "$uri/sep/updtglplg/";
    
    		$data = "<request>
    					<data>
    						<t_sep>
    							<noSep>".$sep."</noSep>
    							<tglPlg>".$tglplg." 00:00:00</tglPlg>
    							<ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
    						</t_sep>
    					</data>
    				</request>"; 
    
    		$response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
    		$response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
    //print_r($response);
    		//	$sml         = new SimpleXMLElement($response);
    
    
    		$decode = json_decode($response, true);
    		$xresponse  =  $decode['response'];
    		// echo '<pre>';
    		// print_r($data);
    		// print_r($response);
    		// echo '</pre>';
    
    		$xresponse = str_replace(";","",$xresponse);
    		die ("<script type='text/javascript'>alert('{$xresponse}');window.close();</script>");
    		//      die('dikdik '.$completeurl);
    	}
    
    	function sub_get_data_from_sep($base){    
    		$sepnya        = trim($this->get_var('sepnya'));
    		$regpid        = $this->get_var('regpid',0);
    		$pid        = $this->get_var('pid');
    		$timestmp   = time();
    		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    		$str        = $uid."&".$timestmp;
    		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
    		$completeurl = "$uri/sepcbg/sep/".$sepnya;
    		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			
			$completeurl2    = "$uri"."sep/".$sepnya;
    		$response2 = $this->_send_request($completeurl2, $this->HashBPJS($base), $uid, $timestmp);
    		
    		$sml2 = new SimpleXMLElement($response2);
    		$mylist2     =   $this->_xml_to_array($response2);					
			
    		$sml = new SimpleXMLElement($response);
    		$mylist     =   $this->_xml_to_array($response);
    		
    		$sep         = $sml->response;
    		$codestatus  = $sml->metadata->code;
    		$message  = $sml->metadata->message;
    
    		if($codestatus !=200){
    			$result = $codestatus.'|'.$message;
    		}else{
    			$mylist = $mylist['pesertasep'];
    			if ($regpid != '' or $regpid !=0){
    				$sql = "SELECT d.bpjs_dept_code, r.reg_date,p.nat_id_nr,r.is_inpatient
    						FROM regpatient r
    							LEFT JOIN department d ON (r.current_dept_nr=d.did)
    							LEFT JOIN person p ON (r.pid=p.pid)
    						WHERE r.regpid=$regpid";
    				$rs = $base->dbQuery($sql);
    				$mylist['poli_tujuan']     = $rs->fields['bpjs_dept_code'];
    				$mylist['tgl_sep']         = date('d-m-Y',strtotime($mylist['tglPelayanan'])); //$rs->fields['reg_date'];
    				$mylist['nik']             = $rs->fields['nat_id_nr'];
    				$mylist['jenis_pelayanan'] = $rs->fields['is_inpatient'];
    			}else{
    				$mylist['poli_tujuan']     = '';
    				$mylist['tgl_sep']         = date('d-m-Y',strtotime($mylist['tglPelayanan'])); //$rs->fields['reg_date'];
    				$mylist['nik']             = '';
    				$mylist['jenis_pelayanan'] = '';
    			} 				
				
    			$mylist['tglLahir'] = str_replace(" 00:00:00","",$mylist['tglLahir']);
    			$mylist['tglPelayanan'] = str_replace(" 00:00:00","",$mylist['tglPelayanan']);
				$mylist['nmjnspeserta'] = $mylist2['sep']['peserta']['jenisPeserta']['nmJenisPeserta'];
				$mylist['nmkelas'] = $mylist2['sep']['klsRawat']['nmKelas'];
				$mylist['nik'] = $mylist2['sep']['peserta']['nik'];
				$mylist['kdProvider'] = $mylist2['sep']['provRujukan']['kdProvider'];
                $mylist['nmProvider'] = $mylist2['sep']['provRujukan']['nmProvider'];
                $mylist['tgl_rujukan'] = str_replace(" 00:00:00","",$mylist2['sep']['tglRujukan']);
                $mylist['diagnosa_awal'] = $mylist2['sep']['diagAwal']['kdDiag'];
				
				
				$result = implode("|",$mylist);
    		}

   		 // $this->myprint_r($mylist);
		 // die();
//    		// if array_filter()
    		$this->myprint_r($mylist);
			$this->myprint_r($mylist2);
    		die($result);
    		// $decode = json_decode($response, true);
    		// $xresponse  =  $decode['response'];
    		// echo '<pre>';
    		// print_r($sml);
    		// echo '</pre>';
    	}
    	
    	function sub_get_data_kepesertan($base) {
    		$no_kartu = $this->get_var('no_kartu');
    		
    		$timestmp   = time();
    		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    		$completeurl = "$uri/peserta/".$no_kartu;
    		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
    		
    		$sml = new SimpleXMLElement($response);
    		$mylist     =   $this->_xml_to_array($response);
    		
    		$sep         = $sml->response;
    		$codestatus  = $sml->metadata->code;
    		$message  = $sml->metadata->message;
    		
    		if($codestatus==404){
    			$result = '404|'.$message;
    		} else {			
    			$mylist2[0] = $mylist['peserta']['jenisPeserta']['nmJenisPeserta'];
    			$mylist2[1] = $mylist['peserta']['kelasTanggungan']['nmKelas'];
    			$mylist2[2] = $mylist['peserta']['kelasTanggungan']['kdKelas'];
    			$mylist2[3] = $mylist['peserta']['nik'];
    			$mylist2[4] = $mylist['peserta']['provUmum']['kdProvider'];
    			$mylist2[5] = $mylist['peserta']['provUmum']['nmProvider'];
    			$mylist2[6] = date('Y-m-d');
    			$result = implode("|",$mylist2);
    		}
    		
    		die($result);
    	}
    
         function sub_sepharcode($base){
            
    		$uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    		$timestmp = time();
    		$str = $uid."&".$timestmp;
    		$secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
    		$hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    
            
            if($this->get_var('jp')==1){
                
                if($this->get_var('nmkelas') == 'Kelas I'){
                    
                    $kelasnya   = 1;
                }else if($this->get_var('nmkelas') == 'Kelas II'){
                    $kelasnya   = 2;
                }else{
                    $kelasnya   = 3;
                }
                
            }
            
             $data = "<request>
                        <data>
                            <t_sep>
                                <noKartu>0000114803717</noKartu >
                                <tglSep>".date('Y-m-d')." 00:00:00</tglSep>
                                <tglRujukan>".date('Y-m-d')." 00:00:00</tglRujukan>
                                <noRujukan>1234567890987654321</noRujukan>
                                <ppkRujukan>".$base->dbGetOne("select data from configs_rs where confname='ppk_rujukan_bpjs'")."</ppkRujukan>
                                <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                                <jnsPelayanan>2</jnsPelayanan>
                                <catatan>B010</catatan>
                                <diagAwal>B010</diagAwal>
                                <poliTujuan>SAR</poliTujuan>
                                <klsRawat>".$kelasnya."</klsRawat>
                                <user>TESTING</user>
                                <noMr>020202020</noMr>
                            </t_sep>
                        </data>
                    </request>";
                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
            
                $response    = $this->_xrequestSEPHARCODE($url, $this->HashBPJS($base), $uid, $timestmp, $data);
            
                if($response==''){
                    die($response);
                }
            
            	$sml         = new SimpleXMLElement($response);
            
            	$sep         = $sml->response;
            	$codestatus  = $sml->metadata->code;
            
            	if($codestatus==400){
            		die('gagal!! '.$sep);
            	}else{
            		die($sep);
            	}
             }
    
         function _xrequestSEPHARCODE($url, $hashsignature, $uid, $timestmp, $data){
         // Genarate SEP
             $session = curl_init($url);
             $arrheader =   array(
             'X-cons-id: '.$uid,
             'X-timestamp: '.$timestmp,
             'X-signature: '.$hashsignature,
             'Accept: application/xml',
             'Content-Type: text/xml',
             'Content-length: '.strlen($data)
             );
             
             curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
             curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
             curl_setopt($session, CURLOPT_POST, 1);
             curl_setopt($session, CURLOPT_POSTFIELDS, $data);
            
                $response = curl_exec($session);
                return $response;
         }
    
    
    
        function sub_last_sep($base){
                $tpl        = $base->_get_tpl("last_sep.html");
            	$tpl->defineDynamicBlock('last_row');
                $SEP        = '';//$this->get_sep($base);
            	$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
            	$timestmp   = time();
            	$str        = $uid."&".$timestmp;
                $method     = $this->get_var('method');
                $cari       = $this->get_var('cari');
            	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
            	$completeurl = "$uri"."sep/peserta/0000062375139/";
                
            	$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
                
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }
                
            	$sml = new SimpleXMLElement($response);
                $mylist     =   $this->_xml_to_array_list_sep($response);  
                $no     = 1;
                foreach ($mylist as $i => $data ){
                	$tpl->assignDynamic('last_row',array(
                        'VNO'                  => $no++,
                        'VJNSPELAYANAN'        => $mylist[$i]['jnsPelayanan'],
                        'VSEP'                 => $mylist[$i]['noSep'],
                        'KDPOLY'               => $mylist[$i]['poliTujuan']['kdPoli'],
                        'NMPOLY'               => $mylist[$i]['poliTujuan']['nmPoli'],
                        'TGLPLG'               => $mylist[$i]['tglPulang'],
                        'TGLSEP'               => $mylist[$i]['tglSep'],            
                	));
            		$tpl->parseConcatDynamic('last_row');
                    
                }
                
               $this->tpl =& $tpl;
        }
    
    	function sub_get_data_from_sep2($base){    
    		$sepnya        = trim($this->get_var('sepnya'));
    		$regpid        = $this->get_var('regpid',0);
    		$pid        = $this->get_var('pid');
    		$timestmp   = time();
    		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    		$str        = $uid."&".$timestmp;
    		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
    		$completeurl    = "$uri"."sep/".$sepnya;
    		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			
			$completeurl2 = $uri."sepcbg/sep/".$sepnya;
    		$response2 = $this->_send_request($completeurl2, $this->HashBPJS($base), $uid, $timestmp);
    		
    		if(!$response){
				die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
			}					
                
			$sml = new SimpleXMLElement($response);
			$mylist = $this->_xml_to_array($response);
                
			$sml2 = new SimpleXMLElement($response2);
			$mylist2 = $this->_xml_to_array($response2);
    		
    		$sep         = $sml->response;
    		$codestatus  = $sml->metadata->code;
    		$message  = $sml->metadata->message;
    
    		if($codestatus !=200){
    			$result = $codestatus.'|'.$message;
    		}else{
				
                $data['namapeserta']                           = $mylist['sep']['peserta']['nama'];
                $data['nmjnspeserta']                 = $mylist['sep']['peserta']['jenisPeserta']['nmJenisPeserta'];
                $data['nokartu']                        = $mylist['sep']['peserta']['noKartu'];
                $data['nmkelas']                        = $mylist['sep']['klsRawat']['nmKelas'];
                $data['nik']                            = $mylist['sep']['peserta']['nik'];
                $data['kdProvider']                     = $mylist['sep']['provRujukan']['kdProvider'];
                $data['nmProvider']                     = $mylist['sep']['provRujukan']['nmProvider'];
                $data['tlahir']                       = $mylist['sep']['peserta']['tglLahir'];
                $data['no_rujukan']                      = $mylist2['pesertasep']['noRujukan'];
                $data['tgl_rujukan']                     = $mylist['sep']['tglRujukan'];
                $data['jp']                   = $mylist['sep']['jnsPelayanan'];
                $data['diagnosa']                       = $mylist['sep']['diagAwal']['kdDiag'];
				$data['catatan']                        = $mylist['sep']['catatan'];
                $data['poly']                         = $mylist['sep']['poliTujuan']['kdPoli'];
                $data['tgl_sep']                         = $mylist['sep']['tglSep'];
                $data['nmDiag']                         = $mylist['sep']['diagAwal']['nmDiag'];
                $data['dirujukRs']                      = $mylist['sep']['dirujukRs'];
                $data['kdKelas']                        = $mylist['sep']['klsRawat']['kdKelas'];
                $data['kdJenisPeserta']                 = $mylist['sep']['peserta']['jenisPeserta']['kdJenisPeserta'];
                $data['kdkelasTanggungan']              = $mylist['sep']['peserta']['kelasTanggungan']['kdKelas'];
                $data['nmkelasTanggungan']              = $mylist['sep']['peserta']['kelasTanggungan']['nmKelas'];
                $data['pisa']                           = $mylist['sep']['peserta']['pisa'];
                $data['sex']                            = $mylist['sep']['peserta']['sex'];
                $data['tglCetakKartu']                  = $mylist['sep']['peserta']['tglCetakKartu'];
                $data['nmPoli']                         = $mylist['sep']['poliTujuan']['nmPoli'];
                $data['provPelayanankdProvider']        = $mylist['sep']['provPelayanan']['kdProvider'];
                $data['provPelayanannmProvider']        = $mylist['sep']['provPelayanan']['nmProvider'];
                $data['provRujukankdProvider']          = $mylist['sep']['provRujukan']['kdProvider'];
                $data['provRujukannmProvider']          = $mylist['sep']['provRujukan']['nmProvider'];
                $data['statSepkdStatSep']               = $mylist['sep']['statSep']['kdStatSep'];
                $data['statSepnmStatSep']               = $mylist['sep']['statSep']['nmStatSep'];
                $data['tglPulang']                      = $mylist['sep']['tglPulang'];
				
				$result = json_encode($data);
    		}
				// $this->myprint_r($data);
				// $this->myprint_r($completeurl);
				// $this->myprint_r($response);
				// echo("==================== <br>");
				// $this->myprint_r($completeurl2);
				$this->myprint_r($mylist);
				$this->myprint_r($mylist2);
				
				// die();
    		
    		die($result);
    	}
    
        function sub_detail_sep($base){
            $tpl            = $base->_get_tpl('print_bpjs.html');
            $pid            = $this->get_var('pid');
            $regpid         = $this->get_var('regpid');
        	$uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        	$timestmp       = time();
        	$str            = $uid."&".$timestmp;
            $method         = $this->get_var('method');
            $cari           = $this->get_var('cari');
        	$uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
            $sep            = $this->get_var('sep');
        	$completeurl    = "$uri"."sep/".$sep;
        	$response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
            
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }
                
            	$sml = new SimpleXMLElement($response);
                $mylist                         = $this->_xml_to_array($response);  



//                $base->db->debug = true;      
                $base->db->beginTrans();

                $catatan                        = $mylist['sep']['catatan'];
                $kdDiag                         = $mylist['sep']['diagAwal']['kdDiag'];
                $nmDiag                         = $mylist['sep']['diagAwal']['nmDiag'];
                $dirujukRs                      = $mylist['sep']['dirujukRs'];
                $jnsPelayanan                   = $mylist['sep']['jnsPelayanan'];
                $kdKelas                        = $mylist['sep']['klsRawat']['kdKelas'];
                $nmKelas                        = $mylist['sep']['klsRawat']['nmKelas'];
                $noRujukan                      = $mylist['sep']['klsRawat']['nmKelas'];
                $kdJenisPeserta                 = $mylist['sep']['peserta']['jenisPeserta']['kdJenisPeserta'];
                $nmJenisPeserta                 = $mylist['sep']['peserta']['jenisPeserta']['nmJenisPeserta'];
                $kdkelasTanggungan              = $mylist['sep']['peserta']['kelasTanggungan']['kdKelas'];
                $nmkelasTanggungan              = $mylist['sep']['peserta']['kelasTanggungan']['nmKelas'];
                $nama                           = $mylist['sep']['peserta']['nama'];
                $nik                            = $mylist['sep']['peserta']['nik'];
                $noKartu                        = $mylist['sep']['peserta']['noKartu'];
                $pisa                           = $mylist['sep']['peserta']['pisa'];
                $kdProvider                     = $mylist['sep']['peserta']['kdProvider'];
                $nmProvider                     = $mylist['sep']['peserta']['nmProvider'];
                $sex                            = $mylist['sep']['peserta']['sex'];
                $tglCetakKartu                  = $mylist['sep']['peserta']['tglCetakKartu'];
                $tglLahir                       = $mylist['sep']['peserta']['tglLahir'];
                $kdPoli                         = $mylist['sep']['poliTujuan']['kdPoli'];
                $nmPoli                         = $mylist['sep']['poliTujuan']['nmPoli'];
                $provPelayanankdProvider        = $mylist['sep']['provPelayanan']['kdProvider'];
                $provPelayanannmProvider        = $mylist['sep']['provPelayanan']['nmProvider'];
                $provRujukankdProvider          = $mylist['sep']['provRujukan']['kdProvider'];
                $provRujukannmProvider          = $mylist['sep']['provRujukan']['nmProvider'];
                $statSepkdStatSep               = $mylist['sep']['statSep']['kdStatSep'];
                $statSepnmStatSep               = $mylist['sep']['statSep']['nmStatSep'];
                $tglPulang                      = $mylist['sep']['tglPulang'];
                $tglRujukan                     = $mylist['sep']['tglRujukan'];
                $tglSep                         = $mylist['sep']['tglSep'];
/*
echo  $nmkelasTanggungan;
    echo '<pre>';
    print_r($sml);
    echo '</pre>';
*/

        $sql  = "SELECT 
                        nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,kdprovider,nmprovider,
                        tgl_lahir,tgl_rujukan,jenis_pelayanan,diagnosa_awal,catatan,
                        poli_tujuan,modify_id, modify_time
                        FROM verifikasi_bpjs WHERE regpid='".$regpid."' AND sep='".$sep."'";
        $rs = $base->dbquery($sql);
        $jenspesertadb      = $base->dbGetOne("select jenis_peserta from verifikasi_bpjs where regpid='".$regpid."' AND sep='".$sep."'");
        
        $record = array(
                    'nama_peserta'                  => $nama,
                    'jenis_peserta'                 => ($jenspesertadb)?$jenspesertadb:$kdJenisPeserta.' '.$nmJenisPeserta,
                    'no_kartu'                      => $noKartu,
                    'nama_kelas_jaminan'            => strtoupper($nmkelasTanggungan),
                    'nik'                           => $nik,
                    'kdprovider'                    => $provRujukankdProvider,
                    'nmprovider'                    => $provRujukannmProvider,
                    'tgl_lahir'                     => $tglLahir,
                    'tgl_rujukan'                   => $tglRujukan,
                    'jenis_pelayanan'               => ($jnsPelayanan=='Rawat Jalan')?'f':'t',
                    'diagnosa_awal'                 => $kdDiag,
                    'catatan'                       => $catatan,
                    'poli_tujuan'                   => $kdPoli.' '.$nmPoli,
                    'modify_id'                     => $_SESSION['userdata']->pid, 
                    'modify_time'                   => 'now()'
        );
        $sql_update_sep     = $base->db->getUpdateSQL($rs,$record);  
        $ok                 = $base->dbquery($sql_update_sep);
        if($ok)
            $ok2            = $base->dbGetOne("update regpatient set tgl_sep='".$tglSep."' where regpid=".$regpid);

        if($base->db->debug)
        {
            $base->db->rollBackTrans();
            die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
            
            
            $base->db->CommitTrans();      
            $dtJSON[] = array(
				'ok' => 'ok',
			);

		 	die(json_encode($dtJSON));
                die("<script language='javascript'>window.location.replace('index.php?mod=kasir_controller_popup&cmd=print_bpjs&regpid=".$regpid."')</script>");
            $error_msg = 'UPDATE SEP BERHASIL';
        }
        else
        {
            $base->db->rollBackTrans();     
            $error_msg = 'GAGAL UPDATE SEP';
        }
        
        
    	$sql            = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
                            (CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,b.*,
                            (CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
                            (CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
                            (CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
                            to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,a.current_bed_nr,a.is_inpatient
                            ,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd
                            FROM regpatient a 
                            LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
                            LEFT JOIN person c ON (a.pid=c.pid)
                            LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
                            LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
                           WHERE a.regpid='".$regpid."'"; 
        $rs             = $base->dbQuery($sql);
    	$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));

        $tpl->assign(array(
                        'VRS'                => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
                        'VNOSEP'             => $sep,
                        'VTGLSEP'            => $tglSep,
                        'VNOKARTU'           => $noKartu,
                        'VNOREG'             => $rs->fields['no_reg'],
                        'NMPESERTA'          => $nama,
                        'VLAHIR'             => date('d-m-Y',strtotime(str_replace('00:00:00','',$tglLahir))),
                        'VKELAMIN'           => ($sex)?'Perempuan':'Laki Laki',
                        'VPESERTA'           => $rs->fields['jenis_peserta'],
                        'VJNSRAWAT'          => $rs->fields['jenis_rawat'],
                        'VKRAWAT'            => $rs->fields['nama_kelas_jaminan'],
                        'VDIAG'              => $rs->fields['diagnosa_awal'].' '.$rs->fields['nama_icd'],
                        'VASAL'              => ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'],   
                        'VCATATAN'           => $rs->fields['catatan'],
                        'VTUJUAN'            => ($rs->fields['is_inpatient']=='f')?'Poli Tujuan':'Ruangan Tujuan',
                        'VPOLY'              => ($rs->fields['is_inpatient']=='f')?$base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr'])/*$rs->fields['name_formal']*/:$base->dbgetOne("select class_name ||' - '|| room_location from vhotel_allbed where hbid=".$rs->fields['current_bed_nr']),
                        'VNOPID'             => $this->get_medical_record_id($rs->fields['pid']),
                        'VOLDRM'             => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
                        'UMUR'               => $umur,
                        'VREGPID'            => $regpid,
                        'COUNTER_PRINT'      => $hasil_counter,
                        'VNOW'               => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
                        'VLOGIN'             => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$_SESSION['userdata']->pid."'"),
                    	'SID'	          	 => MYSID,
         ));
     
     $this->tpl = $tpl;
        }
		
		function sub_ceksep2($base){
                $sepnya        = $this->get_var('sepnya');
                $regpid        = $this->get_var('regpid');
                $pid        = $this->get_var('pid');
                $timestmp   = time();
                $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
                $str        = $uid."&".$timestmp;
                $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");

                //$completeurl = "$uri/SepLokalRest/sep/".$sepnya;
                $completeurl = "$uri/sep/".$sepnya;
                //$completeurl = "$uri/sepcbg/sep/".$sepnya;
                $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);

                $sml = new SimpleXMLElement($response);
                $mylist     =   $this->_xml_to_array($response);

                $sep         = $sml->response;
                $codestatus  = $sml->metadata->code;
                $message  = $sml->metadata->message;

                // $this->myprint_r($mylist);
                //var_dump($codestatus);
                $tgl_keluar = $base->dbGetOne("SELECT date(b.discharge_date) FROM verifikasi_bpjs a, regpatient b
                                                WHERE a.regpid=b.regpid AND b.is_discharged='t' AND a.sep='$sepnya'");
                if($codestatus==404){
                        $result['404'] = $message;
                }else{
                        //echo '<pre>';
                        //print_r($mylist['sep']);
                        //echo '</pre>';
                        $result['SEP'] = $sepnya;
                        $result['Tgl_Sep'] = $mylist['sep']['tglSep'];
                        $result['Nama'] = $mylist['sep']['peserta']['nama'];
                        $result['No_Kartu'] = $mylist['sep']['peserta']['noKartu'];
                        $result['NIK'] = $mylist['sep']['peserta']['nik'];
                        $result['Tgl_Lahir'] = $mylist['sep']['peserta']['tglLahir'];
                        $result['Jns_Kelamin'] = $mylist['sep']['peserta']['sex'];
                        $result['Kelas_Tanggungan'] = $mylist['sep']['peserta']['kelasTanggungan']['nmKelas'];
                        $result['Poli_Tujuan'] = $mylist['sep']['poliTujuan']['nmPoli'];
                        $result['Asal_Faskes'] = $mylist['sep']['peserta']['provUmum']['nmProvider']." (".$mylist['sep']['peserta']['provUmum']['kdProvider'].")";
                        $result['Diag_Awal'] = $mylist['sep']['diagAwal']['kdDiag'];
                        $result['Jns_Peserta'] = $mylist['sep']['peserta']['jenisPeserta']['nmJenisPeserta'];
                        $result['Jns_Rawat'] = $mylist['sep']['jnsPelayanan'];
                        $result['Tgl_Keluar'] = $tgl_keluar;
                        //$result['nama'] = $mylist['sep'][''][''];

                }

                echo("<center>
                        <table style='margin-top:25px;'>
                        <tr><td colspan='2' align='center'><b><u>DATA SEP DI BPJS</u><b></td></tr>");
                        foreach ($result as $k => $v) {
                                echo("<tr><td width='100px'>$k</td><td>: $v</td>");
                        }
                echo("  </table>
                     </center>");
        }

}
?>
