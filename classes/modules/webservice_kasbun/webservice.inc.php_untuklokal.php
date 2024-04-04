<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
class webservice extends Modules
{

  var $mpi_server = "http://api.asterix.co.id/SepLokalRest";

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




	function HashBPJS(){
		$uid = "1660";
		$timestmp = time();
		$str = $uid."&".$timestmp;
		$secret = "rsshbt123";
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
    
    
    if($cari==''){
			die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
    }
    
    if($new=='t'){
                $tpl        = $base->_get_tpl("cari_pasien_bpjs_baru.html");
    }else{
                $tpl        = $base->_get_tpl("cari_pasien_bpjs.html");
                $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
                $rs_pasien  = $base->dbQuery($sqlpasien);
    }

    $SEP        = '';//$this->get_sep($base);
	$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
	$timestmp   = time();
	$str        = $uid."&".$timestmp;
    $method     = $this->get_var('method');
    $cari       = $this->get_var('cari');
	$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
	$completeurl = "$uri/SepLokalRest/".$method."/".$cari;
    
    

    if($method=='rujukan/tglrujuk'){
    $completeurl = $uri."/SepLokalRest/rujukan/tglrujuk/".$cari."/query?start=2&limit=10";
    }
	$response = $this->_send_request($completeurl, $this->HashBPJS(), $uid, $timestmp);

    if(!$response){
        die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
    }
    
	$sml = new SimpleXMLElement($response);
    $mylist     =   $this->_xml_to_array($response);


    if($method=='peserta/nik'){

            	$noKartu = $mylist['list']['peserta']['noKartu']; 
            	$namaPeserta = $mylist['list']['peserta']['nama'];
            	$nmJenisPeserta = $mylist['list']['peserta']['jenisPeserta']['nmJenisPeserta'];
            	$nmKelas = $mylist['list']['peserta']['kelasTanggungan']['nmKelas'];
            	$kdKelas = $mylist['list']['peserta']['kelasTanggungan']['kdKelas'];
            	$nik     = $mylist['list']['peserta']['nik'];
            	$sex     = $mylist['list']['peserta']['sex'];
            	$tglLahir = $mylist['list']['peserta']['tglLahir'];
            	$kdProvider = $mylist['list']['peserta']['provUmum']['kdProvider'];
            	$nmProvider = $mylist['list']['peserta']['provUmum']['nmProvider'];
                $tpl->Assign(array('VDIS'           => 'none'));          
        
    }else if($method=='rujukan'){
        
            	$noKartu = $mylist['rujukLanjut']['peserta']['noKartu']; 
            	$namaPeserta = $mylist['rujukLanjut']['peserta']['nama'];
            	$nmJenisPeserta = $mylist['rujukLanjut']['peserta']['jenisPeserta']['nmJenisPeserta'];
            	$nmKelas = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['nmKelas'];
            	$kdKelas = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['kdKelas'];
            	$nik     = $mylist['rujukLanjut']['peserta']['nik'];
            	$sex     = $mylist['rujukLanjut']['peserta']['sex'];
            	$tglLahir = $mylist['rujukLanjut']['peserta']['tglLahir'];
            	$kdProvider = $mylist['rujukLanjut']['peserta']['provUmum']['kdProvider'];
            	$nmProvider = $mylist['rujukLanjut']['peserta']['provUmum']['nmProvider'];
            	$nokunjungan   = $mylist['rujukLanjut']['noKunjungan'];
                $tglrujuk      = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
            	$diagnosa      = $mylist['rujukLanjut']['diagnosa']['kdDiag'];
            	$catatan       = $mylist['rujukLanjut']['catatan'];
                $readonlyruj   = "readonly=readonly";
                $tpl->Assign(array('VDIS'           => 'none'));          
                
    }else if($method=='rujukan/peserta'){
        
            	$noKartu = $mylist['rujukLanjut']['peserta']['noKartu']; 
            	$namaPeserta = $mylist['rujukLanjut']['peserta']['nama'];
            	$nmJenisPeserta = $mylist['rujukLanjut']['peserta']['jenisPeserta']['nmJenisPeserta'];
            	$nmKelas = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['nmKelas'];
            	$kdKelas = $mylist['rujukLanjut']['peserta']['kelasTanggungan']['kdKelas'];
            	$nik     = $mylist['rujukLanjut']['peserta']['nik'];
                //echo $nik;
            	$sex     = $mylist['rujukLanjut']['peserta']['sex'];
                
            	$tglLahir = $mylist['rujukLanjut']['peserta']['tglLahir'];
            	$kdProvider = $mylist['rujukLanjut']['peserta']['provUmum']['kdProvider'];
            	$nmProvider = $mylist['rujukLanjut']['peserta']['provUmum']['nmProvider'];
            	$nokunjungan   = $mylist['rujukLanjut']['noKunjungan'];
                $tglrujuk      = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
            	$diagnosa      = $mylist['rujukLanjut']['diagnosa']['kdDiag'];
            	$catatan       = $mylist['rujukLanjut']['catatan'];
                $readonlyruj   = "readonly=readonly";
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
	die("<script language='javascript'>alert('Tidak Ditemukan');window.history.back()</script>");
}
//die('kadieu : '.$mylist);
		if($mylist!='Data Not Found'){
            	$noKartu = $mylist['peserta']['noKartu']; 
            	$namaPeserta = $mylist['peserta']['nama'];
            	$nmJenisPeserta = $mylist['peserta']['jenisPeserta']['nmJenisPeserta'];
            	$nmKelas = $mylist['peserta']['kelasTanggungan']['nmKelas'];
            	$kdKelas = $mylist['peserta']['kelasTanggungan']['kdKelas'];
            	$nik     = $mylist['peserta']['nik'];
            	$sex     = $mylist['peserta']['sex'];
            	$tglLahir = $mylist['peserta']['tglLahir'];
            	$kdProvider = $mylist['peserta']['provUmum']['kdProvider'];
            	$nmProvider = $mylist['peserta']['provUmum']['nmProvider'];

                      
		}  else{
			echo "<script>alert('Data Tidak Ditemukan..!')</script>";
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

		$sql_cb = "select name_formal,bpjs_dept_code from department order by name_formal asc";
		$rs_cb = $base->dbquery($sql_cb);
		$cmb = $rs_cb->getmenu2('poly','',true,false,0,'class="textbox" id="poly"');				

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
          ));


        $this->tpl =& $tpl;
}
  

    function sub_cari_pasien($base){
        $tpl        = $base->_get_tpl("cari_pasien_bpjs.html");
        $cari       = $this->get_var('cari');
        $pid        = $this->get_var('pid');        
        $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
        $rs_pasien  = $base->dbQuery($sqlpasien);

if($this->get_var('tipe')==1){
    $dranap             = '';
    $drajal             = 'none';
}else{
    $dranap             = 'none';
    $drajal             = '';
}

		$sql_cb = "select name_formal,dept_code from department order by name_formal asc";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('poly','',true,false,0,'class="textbox" id="poly"');				
        $tpl->Assign(array(
          'CARI'              => $cari,
          'PID'               => $this->get_var('pid'),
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
          'TLAHIR'            => '-',
          'SEP'               => '-',
          'DISPLAY'           => 'none',
          'DISPLAY2'          => 'none',
          'VDISMAN'           => 'none',
          'TIPE'              => $this->get_var('tipe'),
          'DRANAP'            => $dranap,
          'DRAJAL'            => $drajal,
          'NORUJUK'           => $nokunjungan,
          'TGLRUJUK'          => $tglrujuk,
          'VDIAG'             => $diagnosa,
          'CATATAN'           => $catatan,
          'VREADRUJ'          => $readonlyruj,
          'VPOLY'             => $cmb,
          'VDIS'              => 'none'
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
        
		$uid = "1660";
		$timestmp = time();
		$str = $uid."&".$timestmp;
		$secret = "rsshbt123";
		$hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;



if($this->get_var('jp')==1){
    if($this->get_var('nmkelas') == 'Kelas I'){
        
        $kelasnya   = 1;
    }else if($this->get_var('nmkelas') == 'Kelas II'){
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
                    <ppkRujukan>".$base->dbGetOne("select data from configs_rs where confname='ppk_rujukan_bpjs'")."</ppkRujukan>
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
                    <tglSep>".date('Y-m-d')." 00:00:00</tglSep>
                    <tglRujukan>".$this->get_var('tgl_rujukan')." 00:00:00</tglRujukan>
                    <noRujukan>".$this->get_var('no_rujukan')."</noRujukan>
                    <ppkRujukan>".$base->dbGetOne("select data from configs_rs where confname='ppk_rujukan_bpjs'")."</ppkRujukan>
                    <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                    <jnsPelayanan>".$this->get_var('jp')."</jnsPelayanan>
                    <catatan>".$this->get_var('diagnosa')."</catatan>
                    <diagAwal>".$this->get_var('diagnosa')."</diagAwal>
                    <poliTujuan>".$this->get_var('poly')."</poliTujuan>
                    <klsRawat>".$kelasnya."</klsRawat>
                    <user>".$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid)."</user>
                    <noMr>".$this->get_var('pid')."</noMr>
                </t_sep>
            </data>
        </request>";


    $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");

    $response    = $this->_xrequestSEP($url, $this->HashBPJS(), $uid, $timestmp, $data);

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

    function sub_cari_diagnosa($base){
        $tpl        = $base->_get_tpl("cari_diagnosa.html");
        $tpl->defineDynamicBlock('row');
        $cari       = $this->get_var('cari');
        
        if($cari !=''){
            $addsql     = " WHERE upper(kode) LIKE UPPER('%".$cari."%') or  upper(nama) LIKE UPPER('%".$cari."%')";
        }
        
        $sql        = "SELECT * FROM ICD10 $addsql";

				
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
	$uid        = "1660";
	$timestmp   = time();
	$str        = $uid."&".$timestmp;
    $method     = $this->get_var('method');
    $cari       = $this->get_var('cari');
    
    
	$uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
	$completeurl = "$uri/SepLokalRest/".$method."/".$cari;
    
	$response = $this->_send_request($completeurl, $this->HashBPJS(), $uid, $timestmp);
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
				die("<script>alert('Update Berhasil');window.opener.location.reload();window.close();</script>");
            
        }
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

	$completeurl = "$uri/SepLokalRest/sep/updtglplg/";



 $data = "<request>
                <data>
                    <t_sep>
                        <noSep>".$sep."</noSep>
                        <tglPlg>".date('Y-m-d')." 00:00:00</tglPlg>
                        <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                    </t_sep>
                </data>
            </request>"; 

       $response    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);
       $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);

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

	$completeurl = "$uri/SepLokalRest/sep/updtglplg/";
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

       $response    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);
       $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);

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

	$completeurl = "$uri/SepLokalRest/sep/";

 $data = "<request>
                <data>
                    <t_sep>
                        <noSep>".$sep."</noSep>
                        <tglPlg>".date('Y-m-d')." 00:00:00</tglPlg>
                        <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                    </t_sep>
                </data>
            </request>"; 

       $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);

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

	$completeurl = "$uri/SepLokalRest/sep/";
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

       $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);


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

		$completeurl = "$uri/SepLokalRest/sepcbg/sep/".$sepnya;
		$response = $this->_send_request($completeurl, $this->HashBPJS(), $uid, $timestmp);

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

		$completeurl = "$uri/SepLokalRest/sep/updtglplg/";

		$data = "<request>
					<data>
						<t_sep>
							<noSep>".$sep."</noSep>
							<tglPlg>".$tglplg." 00:00:00</tglPlg>
							<ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
						</t_sep>
					</data>
				</request>"; 

		$response    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);
		$response2    = $this->_send_update_sep($completeurl, $this->HashBPJS(), $uid, $timestmp, $data);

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
		$sepnya        = $this->get_var('sepnya');
		$regpid        = $this->get_var('regpid');
		$pid        = $this->get_var('pid');
		$timestmp   = time();
		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
		$str        = $uid."&".$timestmp;
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");

		$completeurl = "$uri/SepLokalRest/sepcbg/sep/".$sepnya;
		$response = $this->_send_request($completeurl, $this->HashBPJS(), $uid, $timestmp);
		
		$sml = new SimpleXMLElement($response);
		$mylist     =   $this->_xml_to_array($response);
		
		$sep         = $sml->response;
		$codestatus  = $sml->metadata->code;
		$message  = $sml->metadata->message;

		
		if($codestatus==404){
			$result = '404|'.$message;
		}else{
			$mylist = $mylist['pesertasep'];
			if ($regpid != ''){
				$sql = "SELECT d.bpjs_dept_code, r.reg_date,p.nat_id_nr,r.is_inpatient
						FROM regpatient r
							LEFT JOIN department d ON (r.current_dept_nr=d.did)
							LEFT JOIN person p ON (r.pid=p.pid)
						WHERE r.regpid=$regpid";
				$rs = $base->dbQuery($sql);
				$mylist['poli_tujuan'] = $rs->fields['bpjs_dept_code'];
				$mylist['tgl_sep'] = $rs->fields['reg_date'];
				$mylist['nik'] = $rs->fields['nat_id_nr'];
				$mylist['jenis_pelayanan'] = $rs->fields['is_inpatient'];
			}
			$result = implode("|",$mylist);
		}
		// echo '<pre>';
		// print_r($mylist['pesertasep']);
		// echo '</pre>';
		// if array_filter()
		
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
		$completeurl = "$uri/SepLokalRest/peserta/".$no_kartu;
		$response = $this->_send_request($completeurl, $this->HashBPJS(), $uid, $timestmp);
		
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
        
		$uid = "1660";
		$timestmp = time();
		$str = $uid."&".$timestmp;
		$secret = "rsshbt123";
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

    $response    = $this->_xrequestSEPHARCODE($url, $this->HashBPJS(), $uid, $timestmp, $data);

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

}
?>
